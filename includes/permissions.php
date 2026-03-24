<?php
/**
 * Permission Helper Functions for Fixed Assets Management
 * Note: hasPermission() is defined in includes/core/auth.php
 */

function hasAnyPermission($permissions, $user_id = null) {
    foreach ($permissions as $permission) {
        if (hasPermission($permission, $user_id)) {
            return true;
        }
    }
    return false;
}

function hasAllPermissions($permissions, $user_id = null) {
    foreach ($permissions as $permission) {
        if (!hasPermission($permission, $user_id)) {
            return false;
        }
    }
    return true;
}

function checkPermissionOrRedirect($permission_name, $redirect_url = null) {
    if (!hasPermission($permission_name)) {
        if ($redirect_url === null) {
            $redirect_url = url('admin/dashboard.php?error=insufficient_permissions');
        }
        header('Location: ' . $redirect_url);
        exit;
    }
}

function getUserPermissions($user_id = null) {
    global $pdo;
    
    if ($user_id === null && isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }
    
    if (!$user_id) {
        return [];
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.permission_name, p.module, p.description
            FROM users u
            JOIN roles r ON u.role_id = r.id
            JOIN role_permissions rp ON r.id = rp.role_id
            JOIN permissions p ON rp.permission_id = p.id
            WHERE u.id = ? AND p.status = 'Active'
            ORDER BY p.module, p.permission_name
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Get user permissions error: " . $e->getMessage());
        return [];
    }
}

// Fixed Assets specific permission helpers
function canViewEquipment($user_id = null) {
    return hasPermission('equipment_view', $user_id);
}

function canManageEquipment($user_id = null) {
    return hasAnyPermission(['equipment_create', 'equipment_edit', 'equipment_delete'], $user_id);
}

function canApproveTransfers($user_id = null) {
    return hasPermission('asset_transfer_approve', $user_id);
}

function canManageLoans($user_id = null) {
    return hasAnyPermission(['asset_loan_create', 'asset_loan_edit', 'asset_loan_return'], $user_id);
}

function canAccessScanner($user_id = null) {
    return hasPermission('asset_scanner_access', $user_id);
}

function canViewReports($user_id = null) {
    return hasPermission('reports_view', $user_id);
}

function canManageMaintenance($user_id = null) {
    return hasAnyPermission(['maintenance_schedule', 'maintenance_perform'], $user_id);
}

function isFixedAssetsAdmin($user_id = null) {
    return hasPermission('fixed_assets_admin', $user_id);
}
?>