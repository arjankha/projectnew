<?php
/**
 * Upload Existing Keystore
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
    if (!isset($_FILES['keystore']) || $_FILES['keystore']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No keystore file uploaded or upload error');
    }
    
    $storePass = $_POST['store_pass'] ?? '';
    if (empty($storePass)) {
        throw new Exception('Keystore password is required');
    }
    
    $file = $_FILES['keystore'];
    $tmpPath = $file['tmp_name'];
    
    // Validate file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jks', 'keystore'])) {
        throw new Exception('Invalid file type. Only .jks or .keystore files are allowed.');
    }
    
    $keystoreDir = __DIR__ . '/../../../app/keystore';
    $keystorePath = $keystoreDir . '/android.keystore';
    
    // Check if keystore already exists
    if (file_exists($keystorePath)) {
        throw new Exception('Keystore already exists. Delete it first to upload a different one.');
    }
    
    // Create directory if needed
    if (!is_dir($keystoreDir)) {
        mkdir($keystoreDir, 0755, true);
    }
    
    // Get proper home directory
    $home = getenv('HOME');
    if (empty($home) || !is_dir($home)) {
        $home = posix_getpwuid(posix_getuid())['dir'] ?? '/Users/' . get_current_user();
    }
    $home = '/' . ltrim($home, '/ ');
    
    // Verify the keystore with keytool
    $jdkPath = $home . '/.bubblewrap/jdk21/Contents/Home';
    $altJdkPath = $home . '/.bubblewrap/jdk/jdk-17.0.11+9';
    
    if (is_dir($jdkPath)) {
        $keytool = $jdkPath . '/bin/keytool';
    } elseif (is_dir($altJdkPath)) {
        $keytool = $altJdkPath . '/bin/keytool';
    } else {
        $keytool = 'keytool';
    }
    
    // Verify keystore is valid
    $command = sprintf(
        '%s -list -keystore %s -storepass %s 2>&1',
        escapeshellcmd($keytool),
        escapeshellarg($tmpPath),
        escapeshellarg($storePass)
    );
    
    $output = [];
    $returnCode = 0;
    exec($command, $output, $returnCode);
    
    if ($returnCode !== 0) {
        throw new Exception('Invalid keystore or wrong password');
    }
    
    // Move the file
    if (!move_uploaded_file($tmpPath, $keystorePath)) {
        throw new Exception('Failed to save keystore file');
    }
    
    // Extract alias from keytool output
    $alias = '';
    foreach ($output as $line) {
        if (preg_match('/^([^,]+),/', $line, $matches)) {
            $alias = trim($matches[1]);
            break;
        }
    }
    
    // Save keystore info to database
    $pdo = getDatabaseConnection();
    $keystoreInfo = [
        'key_alias' => $alias,
        'uploaded' => date('Y-m-d H:i:s'),
        'original_filename' => $file['name']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                           ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute(['app_keystore_info', json_encode($keystoreInfo)]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Keystore uploaded successfully',
        'info' => [
            'alias' => $alias
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
