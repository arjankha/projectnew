<?php
// Initialize all common requirements for pages

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define the application root path if not already defined
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

// Include essential files
require_once ROOT_PATH . '/config/config.php';
require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/includes/auth_validate.php';

// Common functions
function checkPagePermission($moduleName, $permissionType = 'view') {
    // Get current user's role ID from session
    $roleId = $_SESSION['role_id'] ?? null;
    
    if (!$roleId) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
    
    try {
        $db = getDatabaseConnection();
        
        $query = "
            SELECT COUNT(*) as has_permission 
            FROM role_permissions rp 
            JOIN permissions p ON p.id = rp.permission_id 
            WHERE rp.role_id = ? 
            AND p.module = ? 
            AND p.name LIKE ?
        ";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$roleId, $moduleName, "%$permissionType%"]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result['has_permission']) {
            // No permission - redirect to access denied page
            header('Location: ' . BASE_URL . '/access-denied.php');
            exit;
        }
        
        return true;
    } catch (Exception $e) {
        error_log('Permission check error: ' . $e->getMessage());
        header('Location: ' . BASE_URL . '/error.php');
        exit;
    }
}

// Function to get user data
function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    try {
        $db = getDatabaseConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log('Get user error: ' . $e->getMessage());
        return null;
    }
}

// Function to check if user has specific permission
function hasPermission($moduleName, $permissionType = 'view') {
    try {
        $db = getDatabaseConnection();
        
        $query = "
            SELECT COUNT(*) as has_permission 
            FROM role_permissions rp 
            JOIN permissions p ON p.id = rp.permission_id 
            WHERE rp.role_id = ? 
            AND p.module = ? 
            AND p.name LIKE ?
        ";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['role_id'], $moduleName, "%$permissionType%"]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return (bool)$result['has_permission'];
    } catch (Exception $e) {
        error_log('Permission check error: ' . $e->getMessage());
        return false;
    }
}

// Common response function for AJAX requests
function sendJsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Set default timezone
date_default_timezone_set('Asia/Kathmandu');

// Common database connection
$db = getDatabaseConnection();

// Get current user data
$currentUser = getCurrentUser();
?>
