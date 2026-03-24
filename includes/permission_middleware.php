<?php
function requirePermission($permission) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . url('auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'])));
        exit;
    }
    
    require_once __DIR__ . '/../admin/classes/PermissionManager.php';
    $pdo = getDatabaseConnection();
    $permissionManager = new PermissionManager($pdo);
    
    if (!$permissionManager->hasPermission($_SESSION['user_id'], $permission)) {
        http_response_code(403);
        include __DIR__ . '/../403.php';
        exit;
    }
}

function canAccess($permission) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    require_once __DIR__ . '/../admin/classes/PermissionManager.php';
    $pdo = getDatabaseConnection();
    $permissionManager = new PermissionManager($pdo);
    
    return $permissionManager->hasPermission($_SESSION['user_id'], $permission);
}

// Alias for hasPermission
function hasPermission($permission) {
    return canAccess($permission);
}
?>