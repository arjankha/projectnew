<?php
// config/config.php

// Set default timezone (adjust to your location)
date_default_timezone_set('Asia/Kathmandu'); // Nepal timezone

// Define ROOT_PATH - The absolute path to the project root on the filesystem.
define('ROOT_PATH', dirname(__DIR__));

// Define application constants
define('APP_NAME', 'MyMediQ');
define('APP_VERSION', '2.0.0');
define('APP_ENV', 'production'); // Change to 'development' for dev environment
define('ASSET_VERSION', '1.0.0'); // For cache busting

// Session configuration
define('SESSION_TIMEOUT', 2592000); // 30 days for mobile app (was 1 hour)

// Set session cookie parameters for persistence (only if session not already active)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_lifetime', 2592000); // 30 days
    ini_set('session.gc_maxlifetime', 2592000);  // 30 days
}

// Performance settings
define('ENABLE_QUERY_LOGGING', true); // Set to true for debugging
define('ENABLE_PERFORMANCE_MONITORING', false); // Set to true for monitoring

// =========================================================================
//  Dynamic Base URL & Path Configuration
//  This allows the application to be moved between localhost and a live
//  server without changing any code.
// =========================================================================

// Check if we're running in CLI mode or web context
if (php_sapi_name() === 'cli' || !isset($_SERVER['HTTP_HOST'])) {
    // CLI mode - use default values (can be overridden with environment variable)
    define('BASE_URL', getenv('APP_BASE_URL') ?: 'http://localhost');
} else {
    // Web context - use dynamic detection
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || 
                (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];

    // This new logic correctly determines the base URL even when using aliases.
    // It compares the URL path of the script with its physical path on the server.
    $script_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $physical_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME']));
    $project_root = str_replace('\\', '/', ROOT_PATH);
    $relative_path = str_replace($project_root, '', $physical_path);

    // Check if relative path is empty to avoid substr errors
    $base_path = $script_path;
    if (!empty($relative_path) && str_ends_with($script_path, $relative_path)) {
        $base_path = substr($script_path, 0, -strlen($relative_path));
    }
    $base_path = rtrim($base_path, '/');

    define('BASE_URL', $protocol . '://' . $host . $base_path);
}
// =========================================================================


// Define other path constants
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('CONFIG_PATH', ROOT_PATH . '/config');

// Helper functions for URL generation
function url($path = '') {
    // Ensure there's no double slash between base url and path
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function assets($path = '') {
    // Ensure there's no double slash
    return rtrim(BASE_URL, '/') . '/assets/' . ltrim($path, '/');
}

// Alias for backward compatibility
if (!function_exists('asset')) {
    function asset($path = '') {
        return assets($path);
    }
}

function admin_url($path = '') {
    // Ensure there's no double slash
    return rtrim(BASE_URL, '/') . '/admin/' . ltrim($path, '/');
}

/**
 * Get clean URL from database mapping
 * This function checks the url_mappings table for clean URL equivalents
 */
function getCleanUrl($oldUrl) {
    static $urlMappings = null;
    
    if ($urlMappings === null) {
        try {
            $pdo = getDatabaseConnection();
            $stmt = $pdo->query("SELECT old_url, clean_url FROM url_mappings WHERE is_active = 1");
            $urlMappings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            $urlMappings = [];
        }
    }
    
    // Clean the old URL
    $cleanOldUrl = ltrim($oldUrl, '/');
    
    // Check direct mapping
    if (isset($urlMappings[$cleanOldUrl])) {
        return $urlMappings[$cleanOldUrl];
    }
    
    // Check without public/ prefix
    $withoutPublic = str_replace('public/', '', $cleanOldUrl);
    if (isset($urlMappings[$withoutPublic])) {
        return $urlMappings[$withoutPublic];
    }
    
    return null;
}

// Include database configuration
require_once __DIR__ . '/database.php';