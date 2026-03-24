<?php
// Public website initialization
// For /public/ directory files

// Basic configuration
require_once __DIR__ . '/../config/config.php';

// Public-specific functions and helpers
require_once __DIR__ . '/settings_helper.php';

// No authentication required for public pages
// Public pages use different layout from includes/public/

$isPublicPage = true;
$isSimplePage = false;

// Start output buffering for consistent layout
ob_start();

// Register shutdown function for public layout
register_shutdown_function('closePublicLayout');

function closePublicLayout() {
    // Get buffered content
    $content = ob_get_clean();
    
    // Public pages handle their own layout via public/includes/
    echo $content;
}

// Public header would be handled by individual pages
// via public/includes/header.php
?>