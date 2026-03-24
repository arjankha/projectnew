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
    $roleId = $input['role_id'] ?? 0;
    $permissions = $input['permissions'] ?? [];
    
    if (!$roleId) {
        echo json_encode(['success' => false, 'message' => 'Role ID is required']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    // Begin transaction
    $pdo->beginTransaction();
    
    // Remove existing permissions for this role
    $deleteStmt = $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?");
    $deleteStmt->execute([$roleId]);
    
    // Insert new permissions
    if (!empty($permissions)) {
        $insertStmt = $pdo->prepare("
            INSERT INTO role_permissions (role_id, permission_id) 
            VALUES (?, ?)
        ");
        
        foreach ($permissions as $permissionId) {
            $insertStmt->execute([$roleId, $permissionId]);
        }
    }
    
    // Get role name for logging
    $roleStmt = $pdo->prepare("SELECT role_name FROM roles WHERE id = ?");
    $roleStmt->execute([$roleId]);
    $roleName = $roleStmt->fetchColumn();
    
    // Log the action (with error handling)
    try {
        $checkColumn = $pdo->query("SHOW COLUMNS FROM audit_logs LIKE 'details'");
        
        if ($checkColumn->rowCount() > 0) {
            $logStmt = $pdo->prepare("
                INSERT INTO audit_logs (user_id, action, table_name, record_id, details, ip_address) 
                VALUES (?, 'UPDATE', 'role_permissions', ?, ?, ?)
            ");
            $logStmt->execute([
                $_SESSION['user_id'] ?? null,
                $roleId,
                "Updated permissions for role: $roleName (" . count($permissions) . " permissions assigned)",
                $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
        } else {
            $logStmt = $pdo->prepare("
                INSERT INTO audit_logs (user_id, action, table_name, record_id) 
                VALUES (?, 'UPDATE', 'role_permissions', ?)
            ");
            $logStmt->execute([
                $_SESSION['user_id'] ?? null,
                $roleId
            ]);
        }
    } catch (Exception $logError) {
        error_log("Audit log failed: " . $logError->getMessage());
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Role permissions updated successfully'
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Error updating role permissions: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error updating permissions: ' . $e->getMessage()]);
}
?>