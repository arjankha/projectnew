<?php
/**
 * Session Management
 */

require_once __DIR__ . '/../config/config.php';

// Configure session settings BEFORE starting session
if (session_status() === PHP_SESSION_NONE) {
    // Set session configuration
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
    ini_set('session.cookie_samesite', 'Strict');
    
    // Start the session
    session_start();
    
    // Set session timeout
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (defined('SESSION_TIMEOUT') && time() - $_SESSION['created'] > SESSION_TIMEOUT) {
        // Session expired
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['created'] = time();
    }
}
?>