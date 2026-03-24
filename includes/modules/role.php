<?php
/**
 * Role and Permission Management Functions
 */

function getAllRoles() {
    try {
        $sql = "SELECT * FROM roles WHERE is_active = 1 ORDER BY display_name";
        return fetchAll($sql);
    } catch (Exception $e) {
        error_log("Error getting roles: " . $e->getMessage());
        return [];
    }
}

function getRoleById($id) {
    $sql = "SELECT * FROM roles WHERE id = ?";
    return fetchOne($sql, [$id]);
}

function getAllPermissions() {
    try {
        $sql = "SELECT * FROM permissions WHERE is_active = 1 ORDER BY module, display_name";
        return fetchAll($sql);
    } catch (Exception $e) {
        error_log("Error getting permissions: " . $e->getMessage());
        return [];
    }
}

function getRolePermissions($roleId) {
    $sql = "
        SELECT p.*
        FROM role_permissions rp
        JOIN permissions p ON rp.permission_id = p.id
        WHERE rp.role_id = ? AND p.is_active = 1
    ";
    return fetchAll($sql, [$roleId]);
}

function assignRoleToUser($userId, $roleId) {
    requirePermission('users.assign_roles');
    
    try {
        $sql = "
            INSERT INTO user_roles (user_id, role_id, assigned_by)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE assigned_by = ?, assigned_at = NOW()
        ";
        
        $result = executeQuery($sql, [$userId, $roleId, $_SESSION['user_id'], $_SESSION['user_id']]);
        
        return $result ? 
            ['success' => true, 'message' => 'Role assigned successfully'] :
            ['success' => false, 'message' => 'Failed to assign role'];
        
    } catch (Exception $e) {
        error_log("Error assigning role: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}
?>