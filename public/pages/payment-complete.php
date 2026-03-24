<?php
/**
 * Payment Complete - Simple page for in-app browser
 * Shows success/failure and provides close button
 * No authentication required - just displays status
 */

$status = isset($_GET['status']) ? $_GET['status'] : 'unknown';
$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;
$prn = isset($_GET['prn']) ? htmlspecialchars($_GET['prn']) : '';

$is_success = ($status === 'success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Payment <?= $is_success ? 'Successful' : 'Status' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: <?= $is_success ? 'linear-gradient(135deg, #10b981 0%, #059669 100%)' : 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)' ?>;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: white;
            text-align: center;
        }
        .status-icon {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        .status-icon i {
            font-size: 48px;
        }
        h1 {
            font-size: 24px;
            margin-bottom: 12px;
        }
        p {
            font-size: 16px;
            opacity: 0.9;
            margin-bottom: 32px;
            max-width: 280px;
        }
        .close-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 16px 32px;
            background: white;
            color: <?= $is_success ? '#059669' : '#dc2626' ?>;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .close-btn:active {
            transform: scale(0.98);
        }
        .auto-close {
            margin-top: 24px;
            font-size: 14px;
            opacity: 0.8;
        }
        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 8px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="status-icon">
        <i class="bi bi-<?= $is_success ? 'check-lg' : 'x-lg' ?>"></i>
    </div>
    
    <h1><?= $is_success ? 'Payment Successful!' : 'Payment ' . ucfirst($status) ?></h1>
    <p>
        <?php if ($is_success): ?>
            Your appointment has been confirmed. You can close this window now.
        <?php else: ?>
            Please close this window and try again.
        <?php endif; ?>
    </p>
    
    <button class="close-btn" onclick="closeWindow()">
        <i class="bi bi-x-circle"></i>
        Close Window
    </button>
    
    <div class="auto-close" id="autoCloseMsg">
        <span class="spinner"></span>
        Closing automatically...
    </div>
    
    <script>
        function closeWindow() {
            // Try multiple methods to close
            try {
                // Method 1: window.close()
                window.close();
            } catch(e) {}
            
            try {
                // Method 2: Android WebView
                if (window.Android && window.Android.closeWindow) {
                    window.Android.closeWindow();
                }
            } catch(e) {}
            
            try {
                // Method 3: Capacitor Browser plugin
                if (window.Capacitor && window.Capacitor.Plugins && window.Capacitor.Plugins.Browser) {
                    window.Capacitor.Plugins.Browser.close();
                }
            } catch(e) {}
            
            // If none worked, hide auto-close message
            setTimeout(function() {
                document.getElementById('autoCloseMsg').innerHTML = 'Please tap the X button to close';
            }, 2000);
        }
        
        // Auto-close after 3 seconds
        <?php if ($is_success): ?>
        setTimeout(closeWindow, 3000);
        <?php endif; ?>
    </script>
</body>
</html>
