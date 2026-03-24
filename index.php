<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/settings_helper.php';

// Detect the base path dynamically (e.g., /mymediqhmis)
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
$basePath = ($scriptDir === '/' || $scriptDir === '\\') ? '' : $scriptDir;

$type = strtolower(getSetting('website_type', 'hospital'));
if ($type === 'college') {
    header('Location: ' . $basePath . '/academics.php');
    exit();
} else {
    header('Location: ' . $basePath . '/auth/login.php');
    exit();
}
?>
