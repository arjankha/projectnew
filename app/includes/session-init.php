<?php
/**
 * Session Initialization for Mobile App
 * Include this BEFORE session_start() to ensure proper cookie persistence
 */

// Only configure if session not already started
if (session_status() === PHP_SESSION_NONE) {
    // Session lifetime: 30 days (for mobile app persistence)
    $sessionLifetime = 2592000; // 30 days in seconds
    
    // Set session cookie parameters BEFORE session_start()
    session_set_cookie_params([
        'lifetime' => $sessionLifetime,
        'path' => '/',
        'domain' => '', // Current domain
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    // Set session garbage collection
    ini_set('session.gc_maxlifetime', $sessionLifetime);
    ini_set('session.cookie_lifetime', $sessionLifetime);
    
    // Start session
    session_start();
    
    // Refresh session cookie on each request to extend expiry
    if (isset($_COOKIE[session_name()])) {
        setcookie(
            session_name(),
            session_id(),
            time() + $sessionLifetime,
            '/',
            '',
            isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            true
        );
    }
}
