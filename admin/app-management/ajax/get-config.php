<?php
/**
 * Get Current App Configuration
 * Returns the current capacitor.config.json and related settings
 */
session_start();
require_once __DIR__ . '/../../../config/database.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    $configPath = __DIR__ . '/../../../app/capacitor.config.json';
    $androidProjectPath = __DIR__ . '/../../../app/android';
    
    $response = [
        'config' => null,
        'hasAndroidProject' => is_dir($androidProjectPath),
        'hasNodeModules' => is_dir(__DIR__ . '/../../../app/node_modules'),
        'lastBuild' => null,
        'icons' => [],
        'splash' => null
    ];
    
    // Load Capacitor config
    if (file_exists($configPath)) {
        $response['config'] = json_decode(file_get_contents($configPath), true);
    }
    
    // Check for build APKs
    $debugApk = $androidProjectPath . '/app/build/outputs/apk/debug/app-debug.apk';
    $releaseApk = $androidProjectPath . '/app/build/outputs/apk/release/app-release.apk';
    
    if (file_exists($debugApk)) {
        $response['lastBuild'] = [
            'type' => 'debug',
            'date' => date('Y-m-d H:i:s', filemtime($debugApk)),
            'size' => round(filesize($debugApk) / 1024 / 1024, 2) . ' MB'
        ];
    }
    
    if (file_exists($releaseApk)) {
        $response['lastBuild'] = [
            'type' => 'release',
            'date' => date('Y-m-d H:i:s', filemtime($releaseApk)),
            'size' => round(filesize($releaseApk) / 1024 / 1024, 2) . ' MB'
        ];
    }
    
    // Check for icons
    $iconPath = $androidProjectPath . '/app/src/main/res/mipmap-xxxhdpi/ic_launcher.png';
    if (file_exists($iconPath)) {
        $response['icons']['xxxhdpi'] = true;
    }
    
    // Check for splash
    $splashPath = $androidProjectPath . '/app/src/main/res/drawable/splash.png';
    if (file_exists($splashPath)) {
        $response['splash'] = true;
    }
    
    // Get settings from database
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'app_%'");
    $settings = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    $response['settings'] = $settings;
    
    echo json_encode(['success' => true, 'data' => $response]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
