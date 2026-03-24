<?php
/**
 * Academics Header Component
 * Clean professional header for academics/college pages
 * Uses college-specific settings from system_settings
 */

// Get college system settings
$college_name = getSystemSetting('college_name', null, 'Medical College');
$college_short_name = getSystemSetting('college_short_name', null, 'MC');
$college_tagline = getSystemSetting('college_tagline', null, 'Excellence in Medical Education');
$college_logo = getSystemSetting('college_logo', null, '');
$college_favicon = getSystemSetting('college_favicon', null, '');

// College contact info (with fallback to hospital settings)
$college_phone = getSystemSetting('college_phone', null, '') ?: getSystemSetting('hospital_phone', null, '+977-1-1234567');
$college_email = getSystemSetting('college_email', null, '') ?: getSystemSetting('hospital_email', null, 'info@medicalcollege.edu.np');
$college_address = getSystemSetting('college_address', null, '') ?: getSystemSetting('hospital_address', null, 'Kathmandu, Nepal');
$college_website = getSystemSetting('college_website', null, '');

// College social media
$college_facebook = getSystemSetting('college_facebook', null, '');
$college_instagram = getSystemSetting('college_instagram', null, '');
$college_youtube = getSystemSetting('college_youtube', null, '');

// Get theme colors
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#0056A3';
$secondary_color = $theme_colors['secondary_color'] ?? '#00A89D';

// Split college name for styling
$name_parts = explode(' ', $college_name);
$first_part = $name_parts[0] ?? 'Medical';
$rest_part = implode(' ', array_slice($name_parts, 1)) ?: 'College';

// Get site config - use college settings
$site_config = [
    'phone' => $college_phone,
    'email' => $college_email,
    'address' => $college_address,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'Academics - ' . $college_name); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($page_description ?? 'Explore our comprehensive medical education programs.'); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($page_keywords ?? 'medical college, MBBS, BDS, nursing, healthcare education'); ?>">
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
    
    <!-- Favicon - College Favicon -->
    <?php if (!empty($college_favicon)): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo url($college_favicon); ?>">
    <link rel="shortcut icon" href="<?php echo url($college_favicon); ?>">
    <?php endif; ?>
    
    <!-- Google Fonts for Academics -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Academics CSS -->
    <link rel="stylesheet" href="<?php echo asset('css/academics.css'); ?>?v=<?php echo time(); ?>">
    
    <!-- Dynamic Theme Colors from Database -->
    <link rel="stylesheet" href="<?php echo asset('css/academics-theme.php'); ?>?v=<?php echo time(); ?>">
    
    <!-- AOS Animation Library -->
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css">
    
    <style>
        /* Dynamic Theme Variables Override */
        :root {
            --theme-primary: <?php echo htmlspecialchars($primary_color); ?>;
            --theme-secondary: <?php echo htmlspecialchars($secondary_color); ?>;
        }
    </style>
</head>
<body class="academics-page">

<!-- Academics Header -->
<header class="acad-header">
    <div class="container acad-header-container">
        <a href="<?php echo asset('pages/academics.php'); ?>" class="acad-logo">
            <?php if (!empty($college_logo)): ?>
            <img src="<?php echo url($college_logo); ?>" alt="<?php echo htmlspecialchars($college_name); ?>" class="acad-logo-img">
            <?php else: ?>
            <div class="acad-logo-icon"><i class="fas fa-graduation-cap"></i></div>
            <div class="acad-logo-text"><?php echo htmlspecialchars($first_part); ?><span><?php echo htmlspecialchars($rest_part); ?></span></div>
            <?php endif; ?>
        </a>
        
        <button class="acad-mobile-menu-btn" id="acadMobileMenuBtn" aria-label="Toggle menu">
            <i class="fas fa-bars"></i>
        </button>
        
        <nav>
            <ul class="acad-nav-menu" id="acadNavMenu">
                <li><a href="<?php echo asset(''); ?>">Home</a></li>
                <li><a href="<?php echo asset('pages/academics.php'); ?>" class="<?php echo ($current_page ?? '') === 'academics' ? 'active' : ''; ?>">Academics</a></li>
                <li><a href="<?php echo asset('pages/programs.php'); ?>" class="<?php echo ($current_page ?? '') === 'programs' ? 'active' : ''; ?>">Programs</a></li>
                <li><a href="<?php echo asset('pages/admissions.php'); ?>" class="<?php echo ($current_page ?? '') === 'admissions' ? 'active' : ''; ?>">Admissions</a></li>
                <li><a href="<?php echo asset('pages/contact-us.php'); ?>" class="<?php echo ($current_page ?? '') === 'contact-us' ? 'active' : ''; ?>">Contact</a></li>
                <li class="acad-mobile-cta">
                    <a href="<?php echo asset('pages/admissions.php'); ?>" class="acad-btn acad-btn-primary">Apply Now</a>
                </li>
            </ul>
        </nav>
        
        <div class="acad-header-actions">
            <a href="<?php echo asset('pages/admissions.php'); ?>" class="acad-btn acad-btn-primary">Apply Now</a>
        </div>
    </div>
</header>
