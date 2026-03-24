<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/permission_check.php';

// Check permission
checkPagePermission('payment_methods.edit');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Validate required fields
    if (empty($_POST['method_id']) || empty($_POST['name'])) {
        echo json_encode(['success' => false, 'message' => 'Payment method ID and name are required']);
        exit;
    }
    
    // Check if another payment method has the same name
    $check_stmt = $pdo->prepare("SELECT id FROM payment_methods WHERE name = ? AND id != ?");
    $check_stmt->execute([trim($_POST['name']), $_POST['method_id']]);
    
    if ($check_stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'Another payment method with this name already exists']);
        exit;
    }
    
    // Get current payment method data (for logo handling)
    $current_stmt = $pdo->prepare("SELECT logo FROM payment_methods WHERE id = ?");
    $current_stmt->execute([$_POST['method_id']]);
    $current_method = $current_stmt->fetch(PDO::FETCH_ASSOC);
    $current_logo = $current_method ? $current_method['logo'] : null;
    
    $upload_dir = ROOT_PATH . '/uploads/payment-methods/';
    $logo_filename = $current_logo;
    
    // Handle logo removal
    if (isset($_POST['existing_logo']) && $_POST['existing_logo'] === '__remove__') {
        // Delete existing logo file
        if ($current_logo && file_exists($upload_dir . $current_logo)) {
            unlink($upload_dir . $current_logo);
        }
        $logo_filename = null;
    }
    
    // Handle new logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        $file_type = $_FILES['logo']['type'];
        $file_size = $_FILES['logo']['size'];
        
        if (!in_array($file_type, $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.']);
            exit;
        }
        
        if ($file_size > $max_size) {
            echo json_encode(['success' => false, 'message' => 'File size must be less than 2MB.']);
            exit;
        }
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
            chmod($upload_dir, 0777);
        }
        
        // Delete old logo if exists
        if ($current_logo && file_exists($upload_dir . $current_logo)) {
            unlink($upload_dir . $current_logo);
        }
        
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $logo_filename = 'payment_' . time() . '_' . uniqid() . '.' . $ext;
        $upload_path = $upload_dir . $logo_filename;
        
        if (!move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
            error_log("Logo upload failed. Tmp: " . $_FILES['logo']['tmp_name'] . " | Dest: " . $upload_path . " | Error: " . $_FILES['logo']['error']);
            echo json_encode(['success' => false, 'message' => 'Failed to upload logo. Check directory permissions.']);
            exit;
        }
        // Make the file readable
        chmod($upload_path, 0644);
    }
    
    // Update payment method
    $stmt = $pdo->prepare("
        UPDATE payment_methods 
        SET name = ?, description = ?, logo = ?, is_active = ?, requires_reference = ?, is_default = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    
    $result = $stmt->execute([
        trim($_POST['name']), 
        trim($_POST['description']) ?: null,
        $logo_filename,
        isset($_POST['is_active']) ? 1 : 0,
        isset($_POST['requires_reference']) ? 1 : 0,
        isset($_POST['is_default']) ? 1 : 0,
        $_POST['method_id']
    ]);
    
    if ($result) {
        // If this is set as default, unset other defaults
        if (isset($_POST['is_default'])) {
            $update_stmt = $pdo->prepare("UPDATE payment_methods SET is_default = 0 WHERE id != ?");
            $update_stmt->execute([$_POST['method_id']]);
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Payment method updated successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update payment method']);
    }
    
} catch (Exception $e) {
    error_log("Payment Method Update Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
