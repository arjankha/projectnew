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
    $input = json_decode(file_get_contents('php://input'), true);
    $roleId = $input['id'] ?? 0;
    
    if (!$roleId) {
        echo json_encode(['success' => false, 'message' => 'Role ID is required']);
        exit;
    }
    
    if ($roleId == 1) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete the admin role']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    // Check if role is assigned to any users
    $userCheckStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role_id = ?");
    $userCheckStmt->execute([$roleId]);
    $userCount = $userCheckStmt->fetchColumn();
    
    if ($userCount > 0) {
        echo json_encode(['success' => false, 'message' => "Cannot delete role. It is assigned to $userCount user(s)."]);
        exit;
    }
    
    // Get role name for logging
    $roleStmt = $pdo->prepare("SELECT role_name FROM roles WHERE id = ?");
    $roleStmt->execute([$roleId]);
    $roleName = $roleStmt->fetchColumn();
    
    if (!$roleName) {
        echo json_encode(['success' => false, 'message' => 'Role not found']);
        exit;
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    // Delete role permissions first (foreign key constraint)
    $deletePermStmt = $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?");
    $deletePermStmt->execute([$roleId]);
    
    // Delete role
    $deleteRoleStmt = $pdo->prepare("DELETE FROM roles WHERE id = ?");
    $deleteRoleStmt->execute([$roleId]);
    
    // Log the action
    $logStmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, table_name, record_id, details) 
        VALUES (?, 'DELETE', 'roles', ?, ?)
    ");
    $logStmt->execute([
        $_SESSION['user_id'],
        $roleId,
        "Deleted role: $roleName"
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Role deleted successfully'
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Error deleting role: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error deleting role: ' . $e->getMessage()]);
}
?>