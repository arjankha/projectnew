<?php
/**
 * Central initial setup file for all public pages
 * Centralizes common includes, configurations, and components
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include configuration and database connection
include_once __DIR__ . '/../../config/database.php'; // Database config
include_once __DIR__ . '/../config/config.php';      // Public website config with URL helpers

// Include settings helper for getSetting() function
include_once __DIR__ . '/../../includes/settings_helper.php';

// Include content and theme helpers for dynamic content and theming
include_once __DIR__ . '/content_helper.php';
include_once __DIR__ . '/theme_helper.php';

// Include SEO helper for centralized SEO management
include_once __DIR__ . '/seo_helper.php';

// Set default page variables if not already set
if (!isset($current_page)) {
    $current_page = basename($_SERVER['PHP_SELF'], '.php');
}

// Initialize SEO with database-driven defaults
$site_defaults = getSiteDefaults();

if (!isset($page_title)) {
    $page_title = $site_defaults['site_name'] . ' - ' . $site_defaults['site_tagline'];
}

if (!isset($page_description)) {
    $page_description = $site_defaults['site_description'];
}

if (!isset($page_keywords)) {
    $page_keywords = $site_defaults['site_keywords'];
}

/**
 * Render the page header with navigation
 * Call this function instead of including header.php directly
 */
function renderHeader() {
    include __DIR__ . '/header.php';
}

/**
 * Render the page footer
 * Call this function instead of including footer.php directly
 */
function renderFooter() {
    include __DIR__ . '/footer.php';
}

/**
 * Include common CSS files
 * Call this function to load standard stylesheets
 */
function includeCommonCSS() {
    global $current_page;
    
    // Get dynamic base URL
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $script_name = dirname($_SERVER['SCRIPT_NAME']);
    $base_url = $protocol . $host . $script_name;
    
    // Remove '/public' from base URL if present
    $base_url = str_replace('/public', '', $base_url);
    $public_url = $base_url . '/public';
    ?>
    <!-- Common CSS Files -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $public_url; ?>/css/modern-theme.php?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo $public_url; ?>/css/theme.php?v=<?php echo time(); ?>">
    
    <?php
    // Include page-specific CSS if it exists
    $cssFile = __DIR__ . "/../css/{$current_page}.css";
    if (file_exists($cssFile)) {
        echo "<link rel=\"stylesheet\" href=\"{$public_url}/css/{$current_page}.css?v=" . time() . "\">\n";
    }
}

/**
 * Include common JavaScript files
 * Call this function to load standard scripts
 */
function includeCommonJS() {
    global $current_page;
    
    // Get dynamic base URL
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $script_name = dirname($_SERVER['SCRIPT_NAME']);
    $base_url = $protocol . $host . $script_name;
    
    // Remove '/public' from base URL if present
    $base_url = str_replace('/public', '', $base_url);
    $public_url = $base_url . '/public';
    ?>
    <!-- Common JavaScript Files -->
    <?php
    // Include common.js if it exists
    $commonJS = __DIR__ . "/../js/common.js";
    if (file_exists($commonJS)) {
        echo "<script src=\"{$public_url}/js/common.js?v=" . time() . "\" defer></script>\n";
    }
    
    // Include page-specific JS if it exists
    $jsFile = __DIR__ . "/../js/{$current_page}.js";
    if (file_exists($jsFile)) {
        echo "<script src=\"{$public_url}/js/{$current_page}.js?v=" . time() . "\" defer></script>\n";
    }
}

/**
 * Set page-specific meta data and variables
 */
function setPageMeta($title = null, $description = null, $keywords = null, $current = null) {
    global $page_title, $page_description, $page_keywords, $current_page;
    
    if ($title) $page_title = $title;
    if ($description) $page_description = $description;
    if ($keywords) $page_keywords = $keywords;
    if ($current) $current_page = $current;
}

/**
 * Initialize page body classes
 */
function addBodyClass($class) {
    global $body_classes;
    if (!isset($body_classes)) {
        $body_classes = [];
    }
    $body_classes[] = $class;
}

/**
 * Get body classes as string
 */
function getBodyClasses() {
    global $body_classes, $current_page;
    $classes = [];
    
    // Add current page class
    if ($current_page) {
        $classes[] = $current_page . '-page';
    }
    
    // Add additional classes if set
    if (isset($body_classes) && is_array($body_classes)) {
        $classes = array_merge($classes, $body_classes);
    }
    
    // Remove duplicates and return
    return implode(' ', array_unique($classes));
}

?>