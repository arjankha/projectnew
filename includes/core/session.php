<?php
// Simple session management
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check for session timeout if SESSION_TIMEOUT is defined
if (defined('SESSION_TIMEOUT') && isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        session_start();
    }
}

// Update last activity time
$_SESSION['last_activity'] = time();
?>