<?php
/**
 * Permission Check Helper
 * This file provides permission checking functionality for the medical equipment module
 */

// Only include permission middleware if functions don't already exist
if (!function_exists('requirePermission')) {
    require_once __DIR__ . '/permission_middleware.php';
}

if (!function_exists('checkPagePermission')) {
    function checkPagePermission($permission) {
        requirePermission($permission);
    }
}

if (!function_exists('checkUserPermission')) {
    function checkUserPermission($permission, $user_id = null) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    require_once __DIR__ . '/../admin/classes/PermissionManager.php';
    $pdo = getDatabaseConnection();
    $permissionManager = new PermissionManager($pdo);
    
    $user_id = $user_id ?? $_SESSION['user_id'];
    return $permissionManager->hasPermission($user_id, $permission);
    }
}
?>