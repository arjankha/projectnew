<?php
/**
 * Patient App - Offline Page
 * Shown when user is offline and page isn't cached
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/settings_helper.php';

$hospitalName = getSetting('hospital_name', 'Hospital');
$primaryColor = getSetting('primary_color', '#0f477c');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="<?php echo $primaryColor; ?>">
    <title>Offline - <?php echo htmlspecialchars($hospitalName); ?></title>
    <link rel="manifest" href="manifest.php">
    <style>
        :root {
            --primary-color: <?php echo $primaryColor; ?>;
        }
        
        * {
            box-sizing: border-box;
        }
        
        body {
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f6fa;
            text-align: center;
        }
        
        .offline-icon {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--primary-color), #1a1a2e);
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px;
        }
        
        .offline-icon svg {
            width: 60px;
            height: 60px;
            fill: white;
        }
        
        h1 {
            font-size: 24px;
            color: #333;
            margin: 0 0 12px;
        }
        
        p {
            font-size: 16px;
            color: #666;
            margin: 0 0 30px;
            max-width: 300px;
            line-height: 1.5;
        }
        
        .retry-btn {
            padding: 14px 32px;
            font-size: 16px;
            font-weight: 600;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
        }
        
        .retry-btn:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body>
    <div class="offline-icon">
        <svg viewBox="0 0 24 24">
            <path d="M23.64 7c-.45-.34-4.93-4-11.64-4-1.5 0-2.89.19-4.15.48L18.18 13.8 23.64 7zm-6.6 8.22L3.27 1.44 2 2.72l2.05 2.06C1.91 5.76.59 6.82.36 7l10.08 12.56c.8 1 2.32 1 3.12 0l1.76-2.2 4.96 4.96 1.27-1.27-4.51-4.83z"/>
        </svg>
    </div>
    
    <h1>You're Offline</h1>
    <p>Please check your internet connection and try again.</p>
    
    <button class="retry-btn" onclick="location.reload()">
        Try Again
    </button>
    
    <script>
        // Auto retry when back online
        window.addEventListener('online', () => {
            location.reload();
        });
    </script>
</body>
</html>
