<?php
// Modern Hospital Website Configuration

// ================================================
// URL Configuration - Set to true to hide /public/ from URLs
// Only set to true if you have root .htaccess redirecting to public folder
// For local XAMPP development, set to false
// ================================================
define('HIDE_PUBLIC_FOLDER', true);

// Include main database configuration
include_once __DIR__ . '/../../config/database.php';

// Helper function to get database connection (only if not already defined)
if (!function_exists('getDatabaseConnection')) {
    function getDatabaseConnection() {
        try {
            return new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_DATABASE,
                DB_USERNAME,
                DB_PASSWORD,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                ]
            );
        } catch (PDOException $e) {
            error_log("Database connection error: " . $e->getMessage());
            throw new Exception("Unable to connect to database");
        }
    }
}

// Get system settings from database
function getSystemSettings() {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT setting_key, setting_value, setting_group FROM system_settings");
        $stmt->execute();
        $settings = [];
        while ($row = $stmt->fetch()) {
            if ($row['setting_group']) {
                $settings[$row['setting_group']][$row['setting_key']] = $row['setting_value'];
            } else {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
        return $settings;
    } catch (Exception $e) {
        error_log("Error fetching system settings: " . $e->getMessage());
        return [];
    }
}

// Get specific system setting
function getSystemSetting($key, $group = null, $default = '') {
    try {
        $pdo = getDatabaseConnection();
        if ($group) {
            $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? AND setting_group = ?");
            $stmt->execute([$key, $group]);
        } else {
            $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
        }
        $result = $stmt->fetch();
        return $result ? $result['setting_value'] : $default;
    } catch (Exception $e) {
        error_log("Error fetching system setting: " . $e->getMessage());
        return $default;
    }
}

// Get website menu items from database
function getMenuItems($menu_id = null) {
    try {
        $pdo = getDatabaseConnection();
        if ($menu_id === null) {
            // Get all menu items if no specific menu_id
            $stmt = $pdo->prepare("
                SELECT id, title, url, parent_id, sort_order, status 
                FROM website_menu_items 
                WHERE status = 'active' 
                ORDER BY parent_id, sort_order
            ");
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("
                SELECT id, title, url, parent_id, sort_order, status 
                FROM website_menu_items 
                WHERE menu_id = ? AND status = 'active' 
                ORDER BY parent_id, sort_order
            ");
            $stmt->execute([$menu_id]);
        }
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error fetching menu items: " . $e->getMessage());
        return [];
    }
}

$system_settings = getSystemSettings();

// Site configuration - Use system_settings from database with fallbacks
$site_config = [
    'site_name' => $system_settings['hospital_name'] ?? 'MediQ BNH Hospital',
    'site_tagline' => $system_settings['hospital_tagline'] ?? 'Excellence in Healthcare',
    'site_description' => $system_settings['hospital_description'] ?? 'Leading hospital providing quality healthcare services with experienced doctors, modern facilities and compassionate care.',
    'logo' => $system_settings['hospital_logo'] ?? 'assets/img/logo.png',
    'logo_white' => $system_settings['hospital_logo_white'] ?? ($system_settings['hospital_logo'] ?? 'assets/img/logo.png'),
    
    'phone' => $system_settings['hospital_phone'] ?? '+977-1-6614488',
    'emergency_number' => $system_settings['emergency_phone'] ?? '+977-1-6614489',
    'email' => $system_settings['hospital_email'] ?? 'info@mediqbnh.com',
    'address' => $system_settings['hospital_address'] ?? 'Bhaktapur, Nepal',
    'website' => $system_settings['hospital_website'] ?? 'https://mediqbnh.com',
    'google_maps_link' => $system_settings['google_maps_link'] ?? 'https://maps.google.com',
    
    'social' => [
        'facebook' => $system_settings['facebook_url'] ?? 'https://facebook.com/mediqbnh',
        'twitter' => $system_settings['twitter_url'] ?? 'https://twitter.com/mediqbnh',
        'instagram' => $system_settings['instagram_url'] ?? 'https://instagram.com/mediqbnh',
        'linkedin' => $system_settings['linkedin_url'] ?? 'https://linkedin.com/company/mediqbnh',
        'youtube' => $system_settings['youtube_url'] ?? 'https://youtube.com/@mediqbnh'
    ],
    
    'business_hours' => [
        'monday' => $system_settings['monday_hours'] ?? '9:00 AM - 6:00 PM',
        'tuesday' => $system_settings['tuesday_hours'] ?? '9:00 AM - 6:00 PM',
        'wednesday' => $system_settings['wednesday_hours'] ?? '9:00 AM - 6:00 PM',
        'thursday' => $system_settings['thursday_hours'] ?? '9:00 AM - 6:00 PM',
        'friday' => $system_settings['friday_hours'] ?? '9:00 AM - 6:00 PM',
        'saturday' => $system_settings['saturday_hours'] ?? '9:00 AM - 4:00 PM',
        'sunday' => $system_settings['sunday_hours'] ?? '10:00 AM - 2:00 PM'
    ]
];

// Helper function to get asset path
function asset($path) {
    // Return simple path for CLI mode or if $_SERVER is not available
    if (!isset($_SERVER['REQUEST_SCHEME']) || !isset($_SERVER['HTTP_HOST'])) {
        return $path;
    }
    
    // Handle different path types
    if (strpos($path, 'http') === 0) {
        // Already a full URL
        return $path;
    }
    
    // Get the correct base URL for the project
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    
    // Dynamically detect project folder from script path
    $script_dir = dirname($_SERVER['SCRIPT_NAME']);
    $path_parts = array_filter(explode('/', trim($script_dir, '/')));
    
    // Check if we're at root (production) or in a subfolder (local dev)
    // Production: path_parts might be empty or just ['public']
    // Local: path_parts might be ['mymediqbnh', 'public'] or ['mymediqbnh']
    $is_root_deployment = empty($path_parts) || 
                          (count($path_parts) === 1 && $path_parts[0] === 'public') ||
                          !isset($path_parts[0]) ||
                          $path_parts[0] === '';
    
    if ($is_root_deployment) {
        $project_base = '';
    } else {
        $project_folder = array_values($path_parts)[0];
        $project_base = '/' . $project_folder;
    }
    
    // Check if we should hide /public/ from URLs
    $hidePublic = defined('HIDE_PUBLIC_FOLDER') && HIDE_PUBLIC_FOLDER === true;
    
    if (strpos($path, 'uploads/') === 0) {
        // Uploads path - construct full URL to uploads directory
        return $protocol . '://' . $host . $project_base . '/' . $path;
    } else {
        // Regular asset path relative to public directory
        if ($hidePublic) {
            // When hiding public, assets are served from root
            return $protocol . '://' . $host . $project_base . '/' . ltrim($path, '/');
        } else {
            return $protocol . '://' . $host . $project_base . '/public/' . ltrim($path, '/');
        }
    }
}

// Helper function for safe output
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Simple error handling
function handleError($message) {
    error_log($message);
    if (defined('DEBUG') && DEBUG) {
        echo '<div style="background: #ff6b6b; color: white; padding: 10px; margin: 10px; border-radius: 5px;">' . e($message) . '</div>';
    }
}

// URL helper function for public pages
function url($path = '') {
    // Return simple path for CLI mode or if $_SERVER is not available
    if (!isset($_SERVER['HTTP_HOST'])) {
        return '/' . ltrim($path, '/');
    }
    
    // Get the correct base URL for the project
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    
    // Dynamically detect project folder from script path
    $script_dir = dirname($_SERVER['SCRIPT_NAME']);
    $path_parts = array_filter(explode('/', trim($script_dir, '/')));
    
    // Check if we're at root (production) or in a subfolder (local dev)
    $is_root_deployment = empty($path_parts) || 
                          (count($path_parts) === 1 && array_values($path_parts)[0] === 'public') ||
                          !isset($path_parts[0]);
    
    if ($is_root_deployment) {
        $base_url = '';
    } else {
        $project_folder = array_values($path_parts)[0];
        // Check if we should hide /public/ from URLs
        if (defined('HIDE_PUBLIC_FOLDER') && HIDE_PUBLIC_FOLDER === true) {
            $base_url = '/' . $project_folder;
        } else {
            $base_url = '/' . $project_folder . '/public';
        }
    }
    
    if (empty($path)) {
        return $protocol . '://' . $host . $base_url . '/';
    }
    
    return $protocol . '://' . $host . $base_url . '/' . ltrim($path, '/');
}

// Generate proper menu URL based on menu item type
function generateMenuUrl($menuItem) {
    // If it's an external URL (starts with http/https)
    if (strpos($menuItem['url'], 'http') === 0) {
        return $menuItem['url'];
    }
    
    // If URL is empty or just slash, go to homepage
    if (empty($menuItem['url']) || $menuItem['url'] === '/' || $menuItem['url'] === './') {
        return url('');
    }
    
    // Clean the URL - remove /page/ prefix if exists
    $clean_url = str_replace('/page/', '/', $menuItem['url']);
    $clean_url = ltrim($clean_url, '/');
    
    // When HIDE_PUBLIC_FOLDER is true, use clean URLs (slugs only)
    // The root .htaccess will route these through public/route.php
    if (defined('HIDE_PUBLIC_FOLDER') && HIDE_PUBLIC_FOLDER === true) {
        // Return clean slug URL - root .htaccess handles routing
        return url($clean_url);
    }
    
    // When HIDE_PUBLIC_FOLDER is false, check database first for dynamic pages
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT id FROM website_pages WHERE slug = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$clean_url]);
        $db_page = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // If page exists in database, route through route.php
        if ($db_page) {
            return url($clean_url);
        }
    } catch (Exception $e) {
        // Continue to static mapping if database check fails
        error_log("Menu URL database check failed: " . $e->getMessage());
    }
    
    // Map static pages to their PHP files (only if not in database)
    $static_pages = [
        'about' => 'pages/about.php',
        'about-us' => 'pages/about.php',
        'contact' => 'pages/contact.php',
        'contact-us' => 'pages/contact.php',
        'get-in-touch' => 'pages/get-in-touch.php',
        'find-doctors' => 'pages/find-doctors.php',
        'doctors' => 'pages/doctors.php',
        'departments' => 'pages/departments.php',
        'blogs' => 'pages/blogs.php',
        'careers' => 'pages/careers.php',
    ];
    
    if (isset($static_pages[$clean_url])) {
        return url($static_pages[$clean_url]);
    }
    
    // If URL already starts with pages/, treat as direct page reference
    if (strpos($clean_url, 'pages/') === 0) {
        return url($clean_url);
    }
    
    // For other pages, assume it's a slug that should be routed through route.php
    return url($clean_url);
}

// Function to get home URL
function getHomeUrl() {
    return url('');
}

// Helper function to get active CSS class
function getActiveClass($currentPage) {
    $current_file = basename($_SERVER['PHP_SELF']);
    if ($currentPage === $current_file) {
        return 'active';
    }
    return '';
}

// Set timezone
date_default_timezone_set('Asia/Kathmandu');
?>