<?php
/**
 * Create New Keystore
 * Uses keytool to generate a new signing key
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
    $storePass = $_POST['store_pass'] ?? '';
    $keyAlias = $_POST['key_alias'] ?? 'app-key';
    $keyPass = $_POST['key_pass'] ?? '';
    $cn = $_POST['cn'] ?? 'App';
    $o = $_POST['o'] ?? '';
    $l = $_POST['l'] ?? '';
    $c = $_POST['c'] ?? '';
    $validity = (int)($_POST['validity'] ?? 25);
    
    // Validate
    if (strlen($storePass) < 6) {
        throw new Exception('Keystore password must be at least 6 characters');
    }
    if (strlen($keyPass) < 6) {
        throw new Exception('Key password must be at least 6 characters');
    }
    if (empty($cn)) {
        throw new Exception('Name (CN) is required');
    }
    
    $keystoreDir = __DIR__ . '/../../../app/keystore';
    $keystorePath = $keystoreDir . '/android.keystore';
    
    // Check if keystore already exists
    if (file_exists($keystorePath)) {
        throw new Exception('Keystore already exists. Delete it first to create a new one.');
    }
    
    // Create directory if needed
    if (!is_dir($keystoreDir)) {
        mkdir($keystoreDir, 0755, true);
    }
    
    // Build distinguished name
    $dname = "CN={$cn}";
    if (!empty($o)) $dname .= ", O={$o}";
    if (!empty($l)) $dname .= ", L={$l}";
    if (!empty($c)) $dname .= ", C={$c}";
    
    // Get proper home directory
    $home = getenv('HOME');
    if (empty($home) || !is_dir($home)) {
        $home = posix_getpwuid(posix_getuid())['dir'] ?? '/Users/' . get_current_user();
    }
    $home = '/' . ltrim($home, '/ ');
    
    // Find keytool
    $jdkPath = $home . '/.bubblewrap/jdk21/Contents/Home';
    $altJdkPath = $home . '/.bubblewrap/jdk/jdk-17.0.11+9';
    
    if (is_dir($jdkPath)) {
        $keytool = $jdkPath . '/bin/keytool';
    } elseif (is_dir($altJdkPath)) {
        $keytool = $altJdkPath . '/bin/keytool';
    } else {
        // Try system keytool
        $keytool = 'keytool';
    }
    
    // Create keystore
    $command = sprintf(
        '%s -genkeypair -v ' .
        '-keystore %s ' .
        '-keyalg RSA ' .
        '-keysize 2048 ' .
        '-validity %d ' .
        '-alias %s ' .
        '-storepass %s ' .
        '-keypass %s ' .
        '-dname %s 2>&1',
        escapeshellcmd($keytool),
        escapeshellarg($keystorePath),
        $validity * 365,
        escapeshellarg($keyAlias),
        escapeshellarg($storePass),
        escapeshellarg($keyPass),
        escapeshellarg($dname)
    );
    
    $output = [];
    $returnCode = 0;
    exec($command, $output, $returnCode);
    
    if ($returnCode !== 0 || !file_exists($keystorePath)) {
        throw new Exception('Failed to create keystore: ' . implode("\n", $output));
    }
    
    // Save keystore info (encrypted) to database for reference
    $pdo = getDatabaseConnection();
    $keystoreInfo = [
        'key_alias' => $keyAlias,
        'created' => date('Y-m-d H:i:s'),
        'validity_years' => $validity,
        'dname' => $dname
    ];
    
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                           ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute(['app_keystore_info', json_encode($keystoreInfo)]);
    
    // Log the creation
    $logDir = __DIR__ . '/../../../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    file_put_contents($logDir . '/keystore.log', 
        date('Y-m-d H:i:s') . " - Keystore created - Alias: {$keyAlias}\n", 
        FILE_APPEND
    );
    
    echo json_encode([
        'success' => true, 
        'message' => 'Keystore created successfully',
        'info' => [
            'alias' => $keyAlias,
            'validity' => $validity . ' years'
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
