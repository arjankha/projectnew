<?php
session_start();
require_once '../../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$roleId = $_GET['role_id'] ?? 0;

if (!$roleId) {
    echo json_encode(['success' => false, 'message' => 'Role ID is required']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get role details
    $roleStmt = $pdo->prepare("SELECT * FROM roles WHERE id = ?");
    $roleStmt->execute([$roleId]);
    $role = $roleStmt->fetch();
    
    if (!$role) {
        echo json_encode(['success' => false, 'message' => 'Role not found']);
        exit;
    }
    
    // Get all permissions grouped by module
    $permStmt = $pdo->query("
        SELECT p.*, 
               CASE WHEN rp.permission_id IS NOT NULL THEN 1 ELSE 0 END as is_assigned
        FROM permissions p 
        LEFT JOIN role_permissions rp ON p.id = rp.permission_id AND rp.role_id = ?
        WHERE p.status = 'Active' 
        ORDER BY p.module, p.permission_name
    ");
    $permStmt->execute([$roleId]);
    $permissions = $permStmt->fetchAll();
    
    // Group permissions by module
    $permissionsByModule = [];
    foreach ($permissions as $perm) {
        $permissionsByModule[$perm['module']][] = $perm;
    }
    
    echo json_encode([
        'success' => true, 
        'role' => $role,
        'permissions' => $permissionsByModule
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching role permissions: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error fetching data: ' . $e->getMessage()]);
}
?>