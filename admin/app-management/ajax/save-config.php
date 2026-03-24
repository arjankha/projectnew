<?php
/**
 * Save App Configuration
 * Updates capacitor.config.json and related files
 */
session_start();
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/permissions.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get form data
    $appName = trim($_POST['app_name'] ?? '');
    $appId = trim($_POST['app_id'] ?? '');
    $serverUrl = trim($_POST['server_url'] ?? '');
    $appVersion = trim($_POST['app_version'] ?? '1.0.0');
    $appVersionCode = (int)($_POST['app_version_code'] ?? 1);
    $primaryColor = $_POST['primary_color'] ?? '#1b3062';
    $splashDuration = (int)($_POST['splash_duration'] ?? 2000);
    $statusBarStyle = $_POST['status_bar_style'] ?? 'LIGHT';
    
    // Validate
    if (empty($appName)) {
        throw new Exception('App name is required');
    }
    if (empty($appId) || !preg_match('/^[a-z][a-z0-9]*(\.[a-z][a-z0-9]*)+$/', $appId)) {
        throw new Exception('Invalid app ID format (e.g., com.example.app)');
    }
    if (empty($serverUrl) || !filter_var($serverUrl, FILTER_VALIDATE_URL)) {
        throw new Exception('Invalid server URL');
    }
    
    // Load current config
    $configPath = __DIR__ . '/../../../app/capacitor.config.json';
    $config = [];
    if (file_exists($configPath)) {
        $config = json_decode(file_get_contents($configPath), true) ?? [];
    }
    
    // Update config
    $config['appId'] = $appId;
    $config['appName'] = $appName;
    $config['webDir'] = 'www';
    $config['server'] = [
        'url' => $serverUrl,
        'cleartext' => strpos($serverUrl, 'http://') === 0
    ];
    $config['android'] = [
        'allowMixedContent' => true,
        'backgroundColor' => $primaryColor
    ];
    $config['plugins'] = [
        'SplashScreen' => [
            'launchShowDuration' => $splashDuration,
            'backgroundColor' => $primaryColor,
            'showSpinner' => false,
            'androidSpinnerStyle' => 'small',
            'spinnerColor' => '#ffffff'
        ],
        'StatusBar' => [
            'style' => $statusBarStyle,
            'backgroundColor' => $primaryColor
        ]
    ];
    
    // Save config
    file_put_contents($configPath, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    
    // Update Android strings.xml
    $stringsPath = __DIR__ . '/../../../app/android/app/src/main/res/values/strings.xml';
    if (file_exists($stringsPath)) {
        $stringsXml = <<<XML
<?xml version='1.0' encoding='utf-8'?>
<resources>
    <string name="app_name">{$appName}</string>
    <string name="title_activity_main">{$appName}</string>
    <string name="package_name">{$appId}</string>
    <string name="custom_url_scheme">{$appId}</string>
</resources>
XML;
        file_put_contents($stringsPath, $stringsXml);
    }
    
    // Update Android colors.xml
    $colorsPath = __DIR__ . '/../../../app/android/app/src/main/res/values/colors.xml';
    if (file_exists(dirname($colorsPath))) {
        // Calculate darker color
        $primaryDark = adjustBrightness($primaryColor, -30);
        
        $colorsXml = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<resources>
    <color name="colorPrimary">{$primaryColor}</color>
    <color name="colorPrimaryDark">{$primaryDark}</color>
    <color name="colorAccent">{$primaryColor}</color>
    <color name="splash_background">{$primaryColor}</color>
</resources>
XML;
        file_put_contents($colorsPath, $colorsXml);
    }
    
    // Save to database for version tracking (optional - may fail if table doesn't exist)
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                               ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute(['app_version', $appVersion]);
        $stmt->execute(['app_version_code', $appVersionCode]);
        $stmt->execute(['app_server_url', $serverUrl]);
        $stmt->execute(['app_name', $appName]);
        $stmt->execute(['app_id', $appId]);
    } catch (PDOException $e) {
        // Settings table may not exist - that's okay, config file is primary storage
    }
    
    echo json_encode(['success' => true, 'message' => 'Configuration saved']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * Adjust color brightness
 */
function adjustBrightness($hex, $steps) {
    $hex = ltrim($hex, '#');
    
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    $r = max(0, min(255, $r + $steps));
    $g = max(0, min(255, $g + $steps));
    $b = max(0, min(255, $b + $steps));
    
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}
