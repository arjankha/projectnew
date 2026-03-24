<?php
/**
 * Mobile App Install Page
 * Guides users to add the app to their home screen
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/settings_helper.php';

// Get hospital settings
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalLogo = getSetting('hospital_logo', '');
$primaryColor = getSetting('primary_color', '#23458b');

// Build the base URL dynamically
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptPath = dirname($_SERVER['SCRIPT_NAME']); // Gets /mymediq/app
$basePath = rtrim($scriptPath, '/'); // /mymediq/app
$rootPath = dirname($basePath); // /mymediq

$base_url = $protocol . $host . $rootPath;
$app_url = $protocol . $host . $basePath . '/patient/dashboard.php';
$manifest_url = $basePath . '/manifest.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($hospitalDisplayName) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="<?= $primaryColor ?>">
    <title>Install <?= htmlspecialchars($hospitalDisplayName) ?> App</title>
    <?php if ($hospitalLogo && file_exists(__DIR__ . '/../' . $hospitalLogo)): ?>
        <link rel="apple-touch-icon" href="<?= $base_url ?>/<?= $hospitalLogo ?>">
    <?php endif; ?>
    <link rel="manifest" href="<?= $manifest_url ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, <?= $primaryColor ?> 0%, #23a2e1 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .install-card {
            background: white;
            border-radius: 24px;
            padding: 40px 30px;
            max-width: 400px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .app-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, <?= $primaryColor ?>, #23a2e1);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 2.5rem;
            color: white;
        }
        
        h1 {
            font-size: 1.8rem;
            color: #1e293b;
            margin-bottom: 10px;
            font-weight: 800;
        }
        
        .subtitle {
            color: #64748b;
            font-size: 1rem;
            margin-bottom: 30px;
            line-height: 1.5;
        }
        
        .install-steps {
            text-align: left;
            margin-bottom: 30px;
        }
        
        .step {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 15px;
            background: #f8fafc;
            border-radius: 12px;
            margin-bottom: 12px;
        }
        
        .step-number {
            width: 28px;
            height: 28px;
            background: <?= $primaryColor ?>;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        
        .step-content {
            flex: 1;
        }
        
        .step-content strong {
            color: #1e293b;
            display: block;
            margin-bottom: 3px;
        }
        
        .step-content span {
            color: #64748b;
            font-size: 0.85rem;
        }
        
        .step-icon {
            font-size: 1.2rem;
            color: #23a2e1;
        }
        
        /* iOS specific instructions */
        .ios-instructions { display: none; }
        .android-instructions { display: none; }
        .desktop-instructions { display: none; }
        
        .ios .ios-instructions { display: block; }
        .android .android-instructions { display: block; }
        .desktop .desktop-instructions { display: block; }
        
        .open-app-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            background: linear-gradient(135deg, <?= $primaryColor ?> 0%, #23a2e1 100%);
            color: white;
            padding: 16px 40px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.1rem;
            width: 100%;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .open-app-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(14, 44, 93, 0.4);
        }
        
        .secondary-btn {
            display: block;
            margin-top: 15px;
            color: #64748b;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .secondary-btn:hover {
            color: <?= $primaryColor ?>;
        }
        
        .browser-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f0f9ff;
            color: <?= $primaryColor ?>;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            margin-bottom: 20px;
        }
        
        .features-mini {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }
        
        .feature-mini-item {
            text-align: center;
            color: #64748b;
            font-size: 0.75rem;
        }
        
        .feature-mini-item i {
            display: block;
            font-size: 1.3rem;
            color: #23a2e1;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="install-card">
        <div class="app-icon">
            <?php if ($hospitalLogo && file_exists(__DIR__ . '/../' . $hospitalLogo)): ?>
                <img src="<?= $base_url ?>/<?= $hospitalLogo ?>" alt="<?= htmlspecialchars($hospitalDisplayName) ?>" style="width: 60px; height: 60px; object-fit: contain;">
            <?php else: ?>
                <i class="bi bi-heart-pulse"></i>
            <?php endif; ?>
        </div>
        
        <h1>Install <?= htmlspecialchars($hospitalDisplayName) ?></h1>
        <p class="subtitle">Add our app to your home screen for quick access to all hospital services</p>
        
        <div class="browser-badge">
            <i class="bi bi-phone"></i>
            <span id="device-type">Detecting device...</span>
        </div>
        
        <!-- iOS Instructions -->
        <div class="ios-instructions install-steps">
            <div class="step">
                <div class="step-number">1</div>
                <div class="step-content">
                    <strong>Tap the Share button</strong>
                    <span>At the bottom of your Safari browser</span>
                </div>
                <i class="bi bi-box-arrow-up step-icon"></i>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                    <strong>Scroll and tap "Add to Home Screen"</strong>
                    <span>Find it in the share menu options</span>
                </div>
                <i class="bi bi-plus-square step-icon"></i>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-content">
                    <strong>Tap "Add" to confirm</strong>
                    <span>The app will appear on your home screen</span>
                </div>
                <i class="bi bi-check-circle step-icon"></i>
            </div>
        </div>
        
        <!-- Android Instructions -->
        <div class="android-instructions install-steps">
            <div class="step">
                <div class="step-number">1</div>
                <div class="step-content">
                    <strong>Tap the menu icon</strong>
                    <span>Three dots at the top right corner</span>
                </div>
                <i class="bi bi-three-dots-vertical step-icon"></i>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                    <strong>Tap "Add to Home screen"</strong>
                    <span>Or "Install app" if available</span>
                </div>
                <i class="bi bi-plus-square step-icon"></i>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-content">
                    <strong>Confirm by tapping "Add"</strong>
                    <span>The app icon will be on your home screen</span>
                </div>
                <i class="bi bi-check-circle step-icon"></i>
            </div>
        </div>
        
        <!-- Desktop Instructions -->
        <div class="desktop-instructions install-steps">
            <div class="step">
                <div class="step-number">1</div>
                <div class="step-content">
                    <strong>Use your mobile phone</strong>
                    <span>Scan the QR code on our website</span>
                </div>
                <i class="bi bi-qr-code step-icon"></i>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                    <strong>Or bookmark this page</strong>
                    <span>Press Ctrl+D (Cmd+D on Mac)</span>
                </div>
                <i class="bi bi-bookmark step-icon"></i>
            </div>
        </div>
        
        <a href="<?= $app_url ?>" class="open-app-btn">
            <i class="bi bi-box-arrow-in-right"></i>
            Open App Now
        </a>
        
        <a href="<?= $base_url ?>" class="secondary-btn">← Back to Website</a>
        
        <div class="features-mini">
            <div class="feature-mini-item">
                <i class="bi bi-calendar-check"></i>
                Appointments
            </div>
            <div class="feature-mini-item">
                <i class="bi bi-file-medical"></i>
                Records
            </div>
            <div class="feature-mini-item">
                <i class="bi bi-credit-card"></i>
                Payments
            </div>
            <div class="feature-mini-item">
                <i class="bi bi-bell"></i>
                Reminders
            </div>
        </div>
    </div>
    
    <script>
        // Detect device type
        function detectDevice() {
            const ua = navigator.userAgent;
            const deviceLabel = document.getElementById('device-type');
            
            if (/iPad|iPhone|iPod/.test(ua)) {
                document.body.classList.add('ios');
                deviceLabel.textContent = 'iPhone / iPad detected';
            } else if (/Android/.test(ua)) {
                document.body.classList.add('android');
                deviceLabel.textContent = 'Android device detected';
            } else {
                document.body.classList.add('desktop');
                deviceLabel.textContent = 'Desktop browser detected';
            }
        }
        
        detectDevice();
        
        // Check if already installed as PWA
        if (window.matchMedia('(display-mode: standalone)').matches) {
            window.location.href = '<?= $app_url ?>';
        }
    </script>
</body>
</html>
