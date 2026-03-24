<?php
/**
 * Download Keystore
 * Securely download keystore file
 */
require_once __DIR__ . '/../../includes/initial.php';
requirePermission('manage_settings');

$keystorePath = __DIR__ . '/../../app/keystore/android.keystore';

if (!file_exists($keystorePath)) {
    http_response_code(404);
    die('Keystore not found');
}

// Get app name for filename
$configPath = __DIR__ . '/../../app/capacitor.config.json';
$appName = 'app';
if (file_exists($configPath)) {
    $config = json_decode(file_get_contents($configPath), true);
    if (isset($config['appName'])) {
        $appName = preg_replace('/[^a-zA-Z0-9]/', '-', strtolower($config['appName']));
    }
}

$fileName = $appName . '-' . date('Y-m-d') . '.keystore';

// Serve the file
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . filesize($keystorePath));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($keystorePath);
exit;
