<?php
/**
 * Download APK
 * Serves the built APK file for download
 */
require_once __DIR__ . '/../../includes/initial.php';
requirePermission('manage_settings');

$buildType = $_GET['type'] ?? 'debug';

if (!in_array($buildType, ['debug', 'release'])) {
    http_response_code(400);
    die('Invalid build type');
}

$androidDir = __DIR__ . '/../../app/android';

// Check for APK
if ($buildType === 'debug') {
    $apkPath = $androidDir . '/app/build/outputs/apk/debug/app-debug.apk';
    $fileName = 'BMCTH-debug.apk';
} else {
    // Check for signed release first, then unsigned
    $signedPath = $androidDir . '/app/build/outputs/apk/release/app-release.apk';
    $unsignedPath = $androidDir . '/app/build/outputs/apk/release/app-release-unsigned.apk';
    
    if (file_exists($signedPath)) {
        $apkPath = $signedPath;
        $fileName = 'BMCTH-release.apk';
    } elseif (file_exists($unsignedPath)) {
        $apkPath = $unsignedPath;
        $fileName = 'BMCTH-release-unsigned.apk';
    } else {
        http_response_code(404);
        die('Release APK not found. Build the release version first.');
    }
}

if (!file_exists($apkPath)) {
    http_response_code(404);
    die('APK not found. Build the app first.');
}

// Get app name from config for filename
$configPath = __DIR__ . '/../../app/capacitor.config.json';
if (file_exists($configPath)) {
    $config = json_decode(file_get_contents($configPath), true);
    if (isset($config['appName'])) {
        $appName = preg_replace('/[^a-zA-Z0-9]/', '-', $config['appName']);
        $fileName = $appName . '-' . $buildType . '.apk';
    }
}

// Serve the file
header('Content-Type: application/vnd.android.package-archive');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . filesize($apkPath));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($apkPath);
exit;
