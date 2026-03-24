<?php
/**
 * College Initial Setup File
 * Centralized setup for all college/academics pages
 * Separates college pages from hospital pages with their own branding
 * 
 * Usage: Include this instead of initial.php for college pages
 * <?php include_once __DIR__ . '/../includes/college-initial.php'; ?>
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include configuration and database connection
include_once __DIR__ . '/../../config/database.php';
include_once __DIR__ . '/../config/config.php';

// Include helpers
include_once __DIR__ . '/../../includes/settings_helper.php';
include_once __DIR__ . '/content_helper.php';
include_once __DIR__ . '/theme_helper.php';
include_once __DIR__ . '/seo_helper.php';

// Mark this as a college page
define('IS_COLLEGE_PAGE', true);

// Set default page variables
if (!isset($current_page)) {
    $current_page = basename($_SERVER['PHP_SELF'], '.php');
}

/**
 * College Pages Registry
 * All pages that belong to the college section
 */
$GLOBALS['college_pages'] = [
    'academics',
    'programs', 
    'program-details',
    'admissions',
    'faculty',
    'research',
    'student-life',
    'library',
    'academic-calendar',
    'scholarships',
    'placements',
    'alumni'
];

/**
 * Check if current page is a college page
 */
function isCollegePage($page = null) {
    $page = $page ?: $GLOBALS['current_page'] ?? '';
    return defined('IS_COLLEGE_PAGE') || in_array($page, $GLOBALS['college_pages']);
}

/**
 * Get all college settings as an array
 */
function getCollegeSettings() {
    static $settings = null;
    
    if ($settings === null) {
        $settings = [
            // Basic Info
            'name' => getSystemSetting('college_name', null, 'Medical College'),
            'short_name' => getSystemSetting('college_short_name', null, 'MC'),
            'tagline' => getSystemSetting('college_tagline', null, 'Excellence in Medical Education'),
            'about' => getSystemSetting('college_about', null, ''),
            'established_year' => getSystemSetting('college_established_year', null, ''),
            'affiliation' => getSystemSetting('college_affiliation', null, ''),
            'nmc_code' => getSystemSetting('college_nmc_code', null, ''),
            
            // Logos
            'logo' => getSystemSetting('college_logo', null, ''),
            'logo_white' => getSystemSetting('college_logo_white', null, ''),
            'favicon' => getSystemSetting('college_favicon', null, ''),
            
            // Contact Info (fallback to hospital settings)
            'phone' => getSystemSetting('college_phone', null, '') ?: getSystemSetting('hospital_phone', null, ''),
            'email' => getSystemSetting('college_email', null, '') ?: getSystemSetting('hospital_email', null, ''),
            'address' => getSystemSetting('college_address', null, '') ?: getSystemSetting('hospital_address', null, ''),
            'website' => getSystemSetting('college_website', null, ''),
            
            // Social Media
            'facebook' => getSystemSetting('college_facebook', null, ''),
            'instagram' => getSystemSetting('college_instagram', null, ''),
            'youtube' => getSystemSetting('college_youtube', null, ''),
            'twitter' => getSystemSetting('college_twitter', null, ''),
            'linkedin' => getSystemSetting('college_linkedin', null, ''),
        ];
    }
    
    return $settings;
}

/**
 * Get a specific college setting
 */
function getCollegeSetting($key, $default = '') {
    $settings = getCollegeSettings();
    return $settings[$key] ?? $default;
}

/**
 * Adjust brightness of a hex color
 * @param string $hex Hex color code
 * @param int $steps Positive = lighter, Negative = darker
 * @return string Adjusted hex color
 */
if (!function_exists('adjustBrightness')) {
    function adjustBrightness($hex, $steps) {
        // Remove # if present
        $hex = ltrim($hex, '#');
        
        // Convert to RGB
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        
        // Adjust brightness
        $r = max(0, min(255, $r + $steps));
        $g = max(0, min(255, $g + $steps));
        $b = max(0, min(255, $b + $steps));
        
        // Convert back to hex
        return '#' . sprintf('%02x%02x%02x', $r, $g, $b);
    }
}

// Load college settings into global scope for easy access
$college = getCollegeSettings();

// Set college-specific page defaults
$site_defaults = getSiteDefaults();

if (!isset($page_title)) {
    $page_title = $college['name'] . ' - ' . ($college['tagline'] ?: $site_defaults['site_tagline']);
}

if (!isset($page_description)) {
    $page_description = $college['about'] ?: $site_defaults['site_description'];
}

/**
 * College Navigation Menu Items
 */
function getCollegeNavigation() {
    return [
        ['url' => asset(''), 'label' => 'Home', 'icon' => 'fa-home'],
        ['url' => asset('pages/academics.php'), 'label' => 'Academics', 'icon' => 'fa-graduation-cap'],
        ['url' => asset('pages/programs.php'), 'label' => 'Programs', 'icon' => 'fa-book'],
        ['url' => asset('pages/admissions.php'), 'label' => 'Admissions', 'icon' => 'fa-user-plus'],
        ['url' => asset('pages/contact-us.php'), 'label' => 'Contact', 'icon' => 'fa-envelope'],
    ];
}

/**
 * College Footer Quick Links
 */
function getCollegeFooterLinks() {
    return [
        'quick_links' => [
            ['url' => asset('pages/admissions.php'), 'label' => 'Admissions'],
            ['url' => '#', 'label' => 'Academic Calendar'],
            ['url' => '#', 'label' => 'Student Portal'],
            ['url' => '#', 'label' => 'Library Resources'],
            ['url' => '#', 'label' => 'Faculty Directory'],
        ],
        'resources' => [
            ['url' => '#', 'label' => 'Downloads'],
            ['url' => '#', 'label' => 'Notices'],
            ['url' => '#', 'label' => 'Results'],
            ['url' => '#', 'label' => 'Events'],
        ]
    ];
}

/**
 * Start college page layout
 * Outputs the HTML head and header
 */
function startCollegeLayout($options = []) {
    global $page_title, $page_description, $page_keywords, $current_page;
    global $canonical_url, $og_title, $og_description, $og_image, $robots_meta;
    
    $college = getCollegeSettings();
    $theme_colors = getThemeColors();
    $primary_color = $theme_colors['primary_color'] ?? '#0056A3';
    $secondary_color = $theme_colors['secondary_color'] ?? '#00A89D';
    
    // Split college name for styling
    $name_parts = explode(' ', $college['name']);
    $first_part = $name_parts[0] ?? 'Medical';
    $rest_part = implode(' ', array_slice($name_parts, 1)) ?: 'College';
    
    $nav_items = getCollegeNavigation();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'Academics - ' . $college['name']); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($page_description ?? ''); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($page_keywords ?? ''); ?>">
    <?php if (!empty($robots_meta)): ?>
    <meta name="robots" content="<?php echo htmlspecialchars($robots_meta); ?>">
    <?php endif; ?>
    <?php if (!empty($canonical_url)): ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">
    <?php endif; ?>
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo htmlspecialchars($og_title ?? $page_title ?? 'Academics'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($og_description ?? $page_description ?? ''); ?>">
    <?php if (!empty($og_image)): ?>
    <meta property="og:image" content="<?php echo htmlspecialchars($og_image); ?>">
    <?php endif; ?>
    <meta property="og:type" content="website">
    
    <!-- College Favicon -->
    <?php if (!empty($college['favicon'])): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo url($college['favicon']); ?>">
    <link rel="shortcut icon" href="<?php echo url($college['favicon']); ?>">
    <?php endif; ?>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- College/Academics CSS -->
    <link rel="stylesheet" href="<?php echo asset('css/academics.css'); ?>?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo asset('css/academics-theme.php'); ?>?v=<?php echo time(); ?>">
    
    <!-- AOS Animation Library -->
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css">
    
    <style>
        :root {
            --theme-primary: <?php echo htmlspecialchars($primary_color); ?>;
            --theme-secondary: <?php echo htmlspecialchars($secondary_color); ?>;
        }
        /* Critical overflow fix */
        html, body { overflow-x: hidden; max-width: 100vw; }
        .college-main-content { overflow-x: hidden; }
    </style>
    
    <?php if (isset($options['extra_css'])): ?>
    <?php echo $options['extra_css']; ?>
    <?php endif; ?>
</head>
<body class="academics-page college-page <?php echo htmlspecialchars($current_page); ?>-page">

<!-- College Header -->
<header class="acad-header">
    <div class="container acad-header-container">
        <a href="<?php echo asset('pages/academics.php'); ?>" class="acad-logo">
            <?php if (!empty($college['logo'])): ?>
            <img src="<?php echo url($college['logo']); ?>" alt="<?php echo htmlspecialchars($college['name']); ?>" class="acad-logo-img" style="height: 50px; width: auto;">
            <?php else: ?>
            <div class="acad-logo-icon"><i class="fas fa-graduation-cap"></i></div>
            <div class="acad-logo-text"><?php echo htmlspecialchars($first_part); ?><span><?php echo htmlspecialchars($rest_part); ?></span></div>
            <?php endif; ?>
        </a>
        
        <button class="acad-mobile-menu-btn" id="acadMobileMenuBtn" type="button" onclick="toggleMobileMenu()"><i class="fas fa-bars"></i></button>
        
        <ul class="acad-nav-menu" id="acadNavMenu">
            <?php foreach ($nav_items as $item): ?>
            <li><a href="<?php echo $item['url']; ?>" <?php echo ($current_page === strtolower(str_replace(' ', '-', $item['label']))) ? 'class="active"' : ''; ?>><?php echo htmlspecialchars($item['label']); ?></a></li>
            <?php endforeach; ?>
        </ul>
        
        <div class="acad-header-actions">
            <a href="<?php echo asset('pages/admissions.php'); ?>" class="acad-btn acad-btn-outline">Apply Now</a>
        </div>
    </div>
</header>

<main class="college-main-content">
<?php
}

/**
 * End college page layout
 * Outputs the footer and closing tags
 */
function endCollegeLayout($options = []) {
    global $current_page;
    
    $college = getCollegeSettings();
    $footer_links = getCollegeFooterLinks();
    
    // Get programs for footer
    $footer_programs = [];
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("
            SELECT id, program_code FROM academic_programs 
            WHERE status = 'active' AND is_active = 1 
            ORDER BY program_type ASC LIMIT 5
        ");
        $stmt->execute();
        $footer_programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $footer_programs = [];
    }
?>
</main>

<!-- College Footer -->
<footer class="acad-footer">
    <div class="container">
        <div class="acad-footer-container">
            <div class="acad-footer-col">
                <?php if (!empty($college['logo_white'])): ?>
                <a href="<?php echo asset('pages/academics.php'); ?>" class="acad-footer-logo mb-3 d-block">
                    <img src="<?php echo url($college['logo_white']); ?>" alt="<?php echo htmlspecialchars($college['name']); ?>" style="max-height: 60px; width: auto;">
                </a>
                <?php else: ?>
                <h4><?php echo htmlspecialchars($college['name']); ?></h4>
                <?php endif; ?>
                <p><?php echo htmlspecialchars($college['about'] ?: 'Shaping the future of healthcare through excellence in medical education, research, and patient care.'); ?></p>
                
                <?php if (!empty($college['facebook']) || !empty($college['instagram']) || !empty($college['youtube'])): ?>
                <div class="acad-social-links mt-3">
                    <?php if (!empty($college['facebook'])): ?>
                    <a href="<?php echo htmlspecialchars($college['facebook']); ?>" target="_blank" rel="noopener" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($college['instagram'])): ?>
                    <a href="<?php echo htmlspecialchars($college['instagram']); ?>" target="_blank" rel="noopener" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($college['youtube'])): ?>
                    <a href="<?php echo htmlspecialchars($college['youtube']); ?>" target="_blank" rel="noopener" title="YouTube"><i class="fab fa-youtube"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="acad-footer-col">
                <h4>Quick Links</h4>
                <ul class="acad-footer-links">
                    <?php foreach ($footer_links['quick_links'] as $link): ?>
                    <li><a href="<?php echo $link['url']; ?>"><?php echo htmlspecialchars($link['label']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <div class="acad-footer-col">
                <h4>Programs</h4>
                <ul class="acad-footer-links">
                    <?php if (!empty($footer_programs)): ?>
                        <?php foreach ($footer_programs as $prog): ?>
                        <li><a href="<?php echo asset('pages/program-details.php?id=' . $prog['id']); ?>"><?php echo htmlspecialchars($prog['program_code']); ?></a></li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li><a href="#">MBBS Program</a></li>
                        <li><a href="#">Nursing Programs</a></li>
                        <li><a href="#">Postgraduate</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="acad-footer-col">
                <h4>Contact Us</h4>
                <ul class="acad-footer-links acad-footer-contact">
                    <?php if (!empty($college['address'])): ?>
                    <li><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($college['address']); ?></li>
                    <?php endif; ?>
                    <?php if (!empty($college['phone'])): ?>
                    <li><i class="fas fa-phone"></i> <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $college['phone']); ?>"><?php echo htmlspecialchars($college['phone']); ?></a></li>
                    <?php endif; ?>
                    <?php if (!empty($college['email'])): ?>
                    <li><i class="fas fa-envelope"></i> <a href="mailto:<?php echo htmlspecialchars($college['email']); ?>"><?php echo htmlspecialchars($college['email']); ?></a></li>
                    <?php endif; ?>
                    <?php if (!empty($college['website'])): ?>
                    <li><i class="fas fa-globe"></i> <a href="<?php echo htmlspecialchars($college['website']); ?>" target="_blank"><?php echo htmlspecialchars(str_replace(['https://', 'http://'], '', $college['website'])); ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        
        <div class="acad-copyright">
            <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($college['name']); ?>. All Rights Reserved.</p>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script>
// Global mobile menu toggle function
function toggleMobileMenu() {
    const navMenu = document.getElementById('acadNavMenu');
    const mobileBtn = document.getElementById('acadMobileMenuBtn');
    if (navMenu) {
        navMenu.classList.toggle('active');
        if (mobileBtn) {
            const icon = mobileBtn.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-bars');
                icon.classList.toggle('fa-times');
            }
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize AOS animations
    AOS.init({
        duration: 800,
        easing: 'ease-out-cubic',
        once: true,
        offset: 50
    });
    
    // Close mobile menu when clicking on a link
    const navLinks = document.querySelectorAll('#acadNavMenu a');
    navLinks.forEach(function(link) {
        link.addEventListener('click', function() {
            const navMenu = document.getElementById('acadNavMenu');
            const mobileBtn = document.getElementById('acadMobileMenuBtn');
            if (navMenu) {
                navMenu.classList.remove('active');
                if (mobileBtn) {
                    const icon = mobileBtn.querySelector('i');
                    if (icon) {
                        icon.classList.add('fa-bars');
                        icon.classList.remove('fa-times');
                    }
                }
            }
        });
    });
});
</script>

<?php if (isset($options['extra_js'])): ?>
<?php echo $options['extra_js']; ?>
<?php endif; ?>

</body>
</html>
<?php
}
?>
