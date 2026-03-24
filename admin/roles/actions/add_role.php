<?php
session_start();
require_once '../../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    $role_name = trim($_POST['role_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'Active';
    $permissions = $_POST['permissions'] ?? [];
    
    // Validate input
    if (empty($role_name)) {
        echo json_encode(['success' => false, 'message' => 'Role name is required']);
        exit;
    }
    
    // Check if role name already exists
    $checkStmt = $pdo->prepare("SELECT id FROM roles WHERE role_name = ?");
    $checkStmt->execute([$role_name]);
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Role name already exists']);
        exit;
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    // Insert role
    $stmt = $pdo->prepare("
        INSERT INTO roles (role_name, description, status) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$role_name, $description, $status]);
    $roleId = $pdo->lastInsertId();
    
    // Insert role permissions
    if (!empty($permissions)) {
        $permStmt = $pdo->prepare("
            INSERT INTO role_permissions (role_id, permission_id) 
            VALUES (?, ?)
        ");
        
        foreach ($permissions as $permissionId) {
            $permStmt->execute([$roleId, $permissionId]);
        }
    }
    
    // Log the action
    $logStmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, table_name, record_id, details) 
        VALUES (?, 'CREATE', 'roles', ?, ?)
    ");
    $logStmt->execute([
        $_SESSION['user_id'],
        $roleId,
        "Created role: $role_name with " . count($permissions) . " permissions"
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Role created successfully',
        'role_id' => $roleId
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Error creating role: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error creating role: ' . $e->getMessage()]);
}
?>