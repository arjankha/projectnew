<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Validate user authentication
function validateAuth() {
    if (!isLoggedIn()) {
        // Store the current URL for redirect after login
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        if (!defined('BASE_URL')) {
            require_once __DIR__ . '/../config/config.php';
        }
        header('Location: ' . url('auth/login.php'));
        exit();
    }
}

// Validate user session
function validateSession() {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 3600)) {
        // Session expired after 1 hour of inactivity
        session_unset();
        session_destroy();
        if (!defined('BASE_URL')) {
            require_once __DIR__ . '/../config/config.php';
        }
        header('Location: ' . url('auth/login.php?msg=session_expired'));
        exit();
    }
    $_SESSION['last_activity'] = time();
}

// Check user role
function checkUserRole($requiredRole) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $requiredRole) {
        if (!defined('BASE_URL')) {
            require_once __DIR__ . '/../config/config.php';
        }
        header('Location: ' . url('access-denied.php'));
        exit();
    }
}

// Call validation functions
validateAuth();
validateSession();
?>
