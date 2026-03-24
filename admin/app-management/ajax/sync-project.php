<?php
/**
 * Sync Capacitor Project
 * Runs npx cap sync android to update the native project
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
    $appDir = realpath(__DIR__ . '/../../../app');
    
    if (!$appDir || !is_dir($appDir)) {
        throw new Exception('App directory not found');
    }
    
    // Check if node_modules exists
    if (!is_dir($appDir . '/node_modules')) {
        throw new Exception('Node modules not installed. Run "npm install" in the app directory first.');
    }
    
    // Check if Capacitor is installed
    if (!is_dir($appDir . '/node_modules/@capacitor')) {
        throw new Exception('Capacitor not installed. Run "npm install @capacitor/core @capacitor/cli @capacitor/android" first.');
    }
    
    // Run capacitor sync
    $command = "cd " . escapeshellarg($appDir) . " && npx cap sync android 2>&1";
    
    $output = [];
    $returnCode = 0;
    exec($command, $output, $returnCode);
    
    $outputText = implode("\n", $output);
    
    if ($returnCode !== 0) {
        throw new Exception('Sync failed: ' . $outputText);
    }
    
    // Log the sync
    $logDir = __DIR__ . '/../../../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " - Capacitor sync completed\n" . $outputText . "\n\n";
    file_put_contents($logDir . '/app-sync.log', $logEntry, FILE_APPEND);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Project synced successfully',
        'output' => $outputText
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
