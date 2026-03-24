<?php
/**
 * Delete Keystore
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
    $keystorePath = __DIR__ . '/../../../app/keystore/android.keystore';
    
    if (!file_exists($keystorePath)) {
        throw new Exception('No keystore found to delete');
    }
    
    // Create backup before deleting
    $backupDir = __DIR__ . '/../../../backups/keystore';
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }
    
    $backupPath = $backupDir . '/android.keystore.' . date('YmdHis') . '.backup';
    copy($keystorePath, $backupPath);
    
    // Delete the keystore
    if (!unlink($keystorePath)) {
        throw new Exception('Failed to delete keystore');
    }
    
    // Log the deletion
    $logDir = __DIR__ . '/../../../logs';
    file_put_contents($logDir . '/keystore.log', 
        date('Y-m-d H:i:s') . " - Keystore deleted (backup: {$backupPath})\n", 
        FILE_APPEND
    );
    
    echo json_encode([
        'success' => true, 
        'message' => 'Keystore deleted (backup created)'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
