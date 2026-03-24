<?php
// Get system settings for hospital information
$hospital_settings = getSystemSettings();
$site_config = [
    'site_name' => getSystemSetting('hospital_name', null, 'MediQ BNH Hospital'),
    'site_tagline' => getSystemSetting('hospital_tagline', null, 'Excellence in Healthcare'),
    'site_description' => 'Quality healthcare services with state-of-the-art facilities and experienced medical professionals.',
    'hospital_logo' => getSystemSetting('hospital_logo', null, ''),
    'hospital_logo_white' => getSystemSetting('hospital_logo_white', null, ''),
    'website_url' => getSystemSetting('website_url', null, ''),
    'emergency_number' => getSystemSetting('emergency_number', null, ''),
    'hospital_email' => getSystemSetting('hospital_email', null, 'info@mediqbnh.com'),
    'hospital_address' => getSystemSetting('hospital_address', null, ''),
    'social_facebook' => getSystemSetting('social_facebook', 'social', ''),
    'social_twitter' => getSystemSetting('social_twitter', 'social', ''),
    'social_instagram' => getSystemSetting('social_instagram', 'social', ''),
    'social_linkedin' => getSystemSetting('social_linkedin', 'social', ''),
    'social_youtube' => getSystemSetting('social_youtube', 'social', ''),
    'custom_buttons' => getSystemSetting('custom_buttons', null, '')
];

// Get menu items for header (using main website menu with menu_id = 3)
$header_menu_items = getMenuItems(3);

// Debug: Check if we're getting menu items
if (empty($header_menu_items)) {
    // Get all menu items if specific menu_id doesn't work
    $header_menu_items = getMenuItems();
}

// Organize menu items into hierarchical structure
function organizeMenuHierarchy($menu_items) {
    $organized = [];
    $items_by_id = [];
    
    // First, index all items by their ID
    foreach ($menu_items as $item) {
        $items_by_id[$item['id']] = $item;
        $items_by_id[$item['id']]['children'] = [];
    }
    
    // Then, build the hierarchy
    foreach ($menu_items as $item) {
        if (empty($item['parent_id']) || $item['parent_id'] == 0 || is_null($item['parent_id'])) {
            // Top level item
            $organized[] = &$items_by_id[$item['id']];
        } else {
            // Child item - add to parent's children
            if (isset($items_by_id[$item['parent_id']])) {
                $items_by_id[$item['parent_id']]['children'][] = &$items_by_id[$item['id']];
            }
        }
    }
    
    return $organized;
}

// Helper function to get menu icons
function getMenuIcon($title) {
    $title = strtolower($title);
    $icons = [
        'home' => 'home',
        'about' => 'info-circle',
        'services' => 'stethoscope',
        'doctors' => 'user-md',
        'departments' => 'building',
        'appointments' => 'calendar-check',
        'contact' => 'phone',
        'emergency' => 'ambulance',
        'patients' => 'users',
        'pharmacy' => 'pills',
        'lab' => 'flask',
        'radiology' => 'x-ray',
        'surgery' => 'cut',
        'icu' => 'heartbeat',
        'opd' => 'clinic-medical',
        'billing' => 'file-invoice-dollar',
        'reports' => 'chart-line',
        'settings' => 'cog',
        'gallery' => 'images',
        'news' => 'newspaper',
        'careers' => 'briefcase'
    ];
    
    foreach ($icons as $key => $icon) {
        if (strpos($title, $key) !== false) {
            return $icon;
        }
    }
    
    return 'chevron-right'; // default icon
}

$menu_hierarchy = organizeMenuHierarchy($header_menu_items);

// Get site defaults for SEO
$seo_defaults = getSiteDefaults();

// Access global page variables set by route.php or page templates
global $page_title, $page_description, $page_keywords, $page_image, $canonical_url;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : ($seo_defaults['site_name'] . ' - ' . $seo_defaults['site_tagline']); ?></title>
    
    <?php 
    // Output centralized SEO meta tags (description, keywords, OG tags, Twitter cards)
    outputSEOTags();
    ?>
    
    <?php if (!empty($canonical_url)): ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>" />
    <?php endif; ?>
    
    <?php 
    // Output favicon from database
    outputFavicon();
    ?>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Nunito:300,400,600,700,800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome 6 CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo asset('css/modern-theme.php'); ?>?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo asset('css/doctor-card.css'); ?>?v=<?php echo time(); ?>">
    <?php if ($current_page === 'index'): ?>
    <link rel="stylesheet" href="<?php echo asset('css/aos.css'); ?>?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo asset('css/integration.php'); ?>?v=<?php echo time(); ?>">
    <?php endif; ?>
    
    <?php
    // Output dynamic theme colors from database
    outputThemeCSS();
    ?>
    
    <!-- Header Styles -->
    <link rel="stylesheet" href="<?php echo asset('css/header.css'); ?>?v=<?php echo time(); ?>">
    
    <?php
    // Include page-specific CSS if it exists
    global $current_page, $additional_css;
    if ($current_page && file_exists(__DIR__ . "/../css/{$current_page}.css")) {
        echo "<link rel=\"stylesheet\" href=\"" . asset("css/{$current_page}.css") . "?v=" . time() . "\">\n    ";
    }
    
    // Include additional CSS if specified
    if (!empty($additional_css)) {
        echo $additional_css . "\n    ";
    }
    ?>
    
    <style>
        /* Base Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Nunito', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            /* Top bar (42px) + Main header (65px) = 107px */
            padding-top: 107px;
        }
        
        /* Homepage - hero slider goes full height, behind header */
        body.homepage {
            padding-top: 0;
        }

        /* Remove margins from first elements after header */
        .advanced-hospital-slider,
        .modern-hero-slider,
        section:first-of-type,
        .hero-section,
        .homepage-section:first-child,
        main > *:first-child {
            margin-top: 0 !important;
            padding-top: 0 !important;
        }
        
        /* Ensure hero sections start at top */
        body.homepage .homepage-section:first-child {
            margin-top: 0 !important;
        }
        
        /* Hero slider should be full viewport height */
        .modern-hero-slider,
        .hero-slide {
            min-height: 100vh;
        }
    </style>
    
    <?php 
    // Output structured data (JSON-LD) for better SEO
    outputStructuredData('hospital');
    ?>
</head>
<?php
// Detect if this is the homepage
$isHomepage = (basename($_SERVER['SCRIPT_NAME']) === 'index.php' && 
              (empty($_SERVER['PATH_INFO']) || $_SERVER['PATH_INFO'] === '/') &&
              (empty($_GET['page']) || $_GET['page'] === 'home'));

// Also check if REQUEST_URI is the base path
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if ($requestUri === $basePath || $requestUri === $basePath . '/' || $requestUri === '/') {
    $isHomepage = true;
}
?>
<body class="<?php echo $isHomepage ? 'homepage' : ''; ?>">
    <!-- Top Contact Bar -->
    <div class="top-contact-bar" style="display: none;">
        <div class="top-contact-content" style="display: flex !important; flex-direction: row !important; flex-wrap: nowrap !important; justify-content: space-between !important; align-items: center !important;">
            <div class="contact-info" style="display: flex !important; flex-direction: row !important; flex-wrap: nowrap !important; align-items: center !important; gap: 20px;">
                <div class="contact-item" style="display: inline-flex !important; flex-direction: row !important; align-items: center !important; gap: 6px;">
                    <i class="fas fa-phone-alt"></i>
                    <span><?php echo $site_config['emergency_number']; ?></span>
                </div>
                <?php if ($site_config['hospital_email']): ?>
                <div class="contact-item" style="display: inline-flex !important; flex-direction: row !important; align-items: center !important; gap: 6px;">
                    <i class="fas fa-envelope"></i>
                    <a href="mailto:<?php echo $site_config['hospital_email']; ?>"><?php echo $site_config['hospital_email']; ?></a>
                </div>
                <?php endif; ?>
                <?php if ($site_config['hospital_address']): ?>
                <div class="contact-item" style="display: inline-flex !important; flex-direction: row !important; align-items: center !important; gap: 6px;">
                    <i class="fas fa-map-marker-alt"></i>
                    <span><?php echo $site_config['hospital_address']; ?></span>
                </div>
                <?php endif; ?>
                <div class="contact-item" style="display: inline-flex !important; flex-direction: row !important; align-items: center !important; gap: 6px;">
                    <i class="fas fa-clock"></i>
                    <span>24/7 Service</span>
                </div>
            </div>
            
            <div class="right-section" style="display: flex !important; flex-direction: row !important; flex-wrap: nowrap !important; align-items: center !important; gap: 15px;">
                <!-- Custom Buttons Section -->
                <?php if (!empty($site_config['custom_buttons'])): ?>
                <div class="custom-buttons-section" style="display: inline-flex !important; flex-direction: row !important; flex-wrap: nowrap !important; align-items: center !important; gap: 8px;">
                    <?php
                    $customButtons = json_decode($site_config['custom_buttons'], true);
                    if (is_array($customButtons) && !empty($customButtons)):
                        foreach ($customButtons as $button):
                            if (!empty($button['text']) && !empty($button['url'])):
                    ?>
                    <a href="<?php echo htmlspecialchars($button['url']); ?>" 
                       target="<?php echo isset($button['target']) ? htmlspecialchars($button['target']) : '_self'; ?>"
                       class="custom-button btn-<?php echo isset($button['style']) ? htmlspecialchars($button['style']) : 'primary'; ?>">
                        <?php if (!empty($button['icon'])): ?>
                        <i class="<?php echo htmlspecialchars($button['icon']); ?>"></i>
                        <?php endif; ?>
                        <span><?php echo htmlspecialchars($button['text']); ?></span>
                    </a>
                    <?php 
                            endif;
                        endforeach;
                    endif;
                    ?>
                </div>
                <?php endif; ?>
                
                <!-- Social Links -->
                <div class="social-links" style="display: inline-flex !important; flex-direction: row !important; flex-wrap: nowrap !important; align-items: center !important; gap: 6px; margin-left: 10px; padding-left: 12px; border-left: 1px solid rgba(255,255,255,0.3);">
                    <?php if ($site_config['social_facebook']): ?>
                    <a href="<?php echo $site_config['social_facebook']; ?>" target="_blank" title="Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($site_config['social_twitter']): ?>
                    <a href="<?php echo $site_config['social_twitter']; ?>" target="_blank" title="Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($site_config['social_instagram']): ?>
                    <a href="<?php echo $site_config['social_instagram']; ?>" target="_blank" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($site_config['social_youtube']): ?>
                    <a href="<?php echo $site_config['social_youtube']; ?>" target="_blank" title="YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($site_config['social_linkedin']): ?>
                    <a href="<?php echo $site_config['social_linkedin']; ?>" target="_blank" title="LinkedIn">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Hospital Header -->
    <header class="hospital-header">
        <!-- Main Header -->
        <div class="header-main">
            <div class="header-main-content">
                <!-- Logo -->
                <a href="<?php echo getHomeUrl(); ?>" class="logo">
                    <div class="logo-icon">
                        <img src="<?php echo asset($site_config['hospital_logo']); ?>" alt="<?php echo $site_config['site_name']; ?>">
                    </div>
                </a>
                
                <!-- Navigation -->
                <div class="nav-container">
                <!-- Desktop Navigation -->
                <ul class="nav-menu">
                    <?php foreach ($menu_hierarchy as $item): ?>
                    <li class="nav-item">
                        <a href="<?php echo generateMenuUrl($item); ?>" class="nav-link <?php echo getActiveClass(basename($item['url'])); ?>">
                            <?php echo htmlspecialchars($item['title']); ?>
                            <?php if (!empty($item['children'])): ?>
                                <i class="fas fa-chevron-down"></i>
                            <?php endif; ?>
                        </a>
                        <?php if (!empty($item['children'])): ?>
                        <?php 
                        // Check if this is a mega menu (has children with children)
                        $hasMegaMenu = false;
                        foreach ($item['children'] as $child) {
                            if (!empty($child['children'])) {
                                $hasMegaMenu = true;
                                break;
                            }
                        }
                        
                        // Count children for simple dropdown layout
                        $childCount = count($item['children']);
                        $dropdownClass = '';
                        if (!$hasMegaMenu) {
                            if ($childCount > 15) {
                                $dropdownClass = 'simple three-columns';
                            } elseif ($childCount > 8) {
                                $dropdownClass = 'simple two-columns';
                            } else {
                                $dropdownClass = 'simple';
                            }
                        }
                        ?>
                        <div class="dropdown <?php echo $dropdownClass; ?>">
                            
                            <?php if ($hasMegaMenu): ?>
                            <!-- Mega Menu Layout -->
                            <div class="mega-menu-columns">
                                <?php foreach ($item['children'] as $child): ?>
                                    <?php if (!empty($child['children'])): ?>
                                    <div class="mega-menu-column">
                                        <a href="<?php echo generateMenuUrl($child); ?>" class="mega-menu-column-title">
                                            <?php echo htmlspecialchars($child['title']); ?>
                                        </a>
                                        <?php foreach ($child['children'] as $grandchild): ?>
                                        <a href="<?php echo generateMenuUrl($grandchild); ?>" class="dropdown-item">
                                            <?php echo htmlspecialchars($grandchild['title']); ?>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php else: ?>
                                    <!-- Single column items -->
                                    <div class="mega-menu-column">
                                        <a href="<?php echo $child['url'] ? ((strpos($child['url'], 'http') === 0) ? htmlspecialchars($child['url']) : htmlspecialchars(url($child['url']))) : '#'; ?>" class="dropdown-item">
                                            <?php echo htmlspecialchars($child['title']); ?>
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <!-- Simple Dropdown -->
                            <div class="dropdown-items-grid">
                            <?php foreach ($item['children'] as $child): ?>
                                <a href="<?php echo $child['url'] ? ((strpos($child['url'], 'http') === 0) ? htmlspecialchars($child['url']) : htmlspecialchars(url($child['url']))) : '#'; ?>" class="dropdown-item">
                                    <?php echo htmlspecialchars($child['title']); ?>
                                </a>
                            <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
                </div>
                
                <!-- Action Buttons -->
                <div class="header-actions">
                    <a href="<?php echo url('find-doctors'); ?>" class="btn btn-appointment" style="display: flex; align-items: center; gap: 8px; padding: 10px 20px; background: var(--primary-color) !important; color: white !important; border-radius: 25px; font-weight: 600; box-shadow: 0 4px 15px rgba(15, 71, 124, 0.3); transition: all 0.3s ease; margin-right: 10px;" onmouseover="this.style.filter='brightness(0.85)'" onmouseout="this.style.filter='brightness(1)'">
                        <i class="fas fa-calendar-check" style="color: white !important; filter: none !important; font-size: 16px;"></i>
                        <span class="btn-text">Appointment</span>
                    </a>
                    <a href="tel:<?php echo $site_config['emergency_number']; ?>" class="btn btn-emergency" title="Emergency: <?php echo $site_config['emergency_number']; ?>" style="display: flex; align-items: center; gap: 8px; padding: 10px 20px; background: #FF0000 !important; color: white !important; border-radius: 25px; font-weight: 600; box-shadow: 0 4px 15px rgba(255, 0, 0, 0.4); transition: all 0.3s ease;" onmouseover="this.style.background='#CC0000 !important'" onmouseout="this.style.background='#FF0000 !important'">
                        <i class="fas fa-ambulance" style="color: white !important; filter: none !important; font-size: 16px;"></i>
                        <span class="btn-text">Emergency</span>
                    </a>
                </div>
                
                <!-- Mobile Menu Button (outside nav-container so it shows on mobile) -->
                <button class="mobile-menu-btn" id="mobileMenuBtn">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="mobile-menu-header">
            <?php 
            // Use white logo for dark mobile menu background
            $mobile_logo = !empty($site_config['hospital_logo_white']) ? $site_config['hospital_logo_white'] : $site_config['hospital_logo'];
            if (!empty($mobile_logo)): ?>
            <img src="<?php echo asset($mobile_logo); ?>" alt="<?php echo $site_config['site_name']; ?>" class="mobile-logo">
            <?php else: ?>
            <div class="menu-title">
                <?php echo $site_config['site_name']; ?>
            </div>
            <?php endif; ?>
            <button class="mobile-menu-close" id="mobileMenuClose">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <ul class="mobile-nav">
            <?php foreach ($menu_hierarchy as $item): ?>
            <li class="mobile-nav-item">
                <?php if (!empty($item['children'])): ?>
                <a href="#" class="mobile-nav-link" data-dropdown="menu<?php echo $item['id']; ?>">
                    <span><?php echo htmlspecialchars($item['title']); ?></span>
                    <i class="fas fa-chevron-down mobile-chevron"></i>
                </a>
                <div class="mobile-dropdown" id="menu<?php echo $item['id']; ?>Dropdown">
                    <?php foreach ($item['children'] as $child): ?>
                        <?php if (!empty($child['children'])): ?>
                        <a href="#" class="mobile-dropdown-item has-sub" data-subdropdown="submenu<?php echo $child['id']; ?>">
                            <span><?php echo htmlspecialchars($child['title']); ?></span>
                            <i class="fas fa-chevron-right mobile-chevron-sub"></i>
                        </a>
                        <div class="mobile-sub-dropdown" id="submenu<?php echo $child['id']; ?>Dropdown">
                            <?php foreach ($child['children'] as $grandchild): ?>
                            <a href="<?php echo generateMenuUrl($grandchild); ?>" class="mobile-dropdown-item sub-item">
                                <?php echo htmlspecialchars($grandchild['title']); ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <a href="<?php echo generateMenuUrl($child); ?>" class="mobile-dropdown-item">
                            <?php echo htmlspecialchars($child['title']); ?>
                        </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <a href="<?php echo generateMenuUrl($item); ?>" class="mobile-nav-link <?php echo getActiveClass(basename($item['url'])); ?>">
                    <span><?php echo htmlspecialchars($item['title']); ?></span>
                </a>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        
        <div class="mobile-actions">
            <a href="<?php echo url('find-doctors'); ?>" class="btn btn-appointment">
                <i class="fas fa-calendar-check"></i>
                <span>Book Appointment</span>
            </a>
            <a href="tel:<?php echo $site_config['emergency_number']; ?>" class="btn btn-emergency">
                <i class="fas fa-ambulance"></i>
                <span>Emergency: <?php echo $site_config['emergency_number']; ?></span>
            </a>
        </div>
        
        <!-- Quick Contact -->
        <div class="mobile-contact-info">
            <?php if ($site_config['emergency_number']): ?>
            <a href="tel:<?php echo $site_config['emergency_number']; ?>">
                <i class="fas fa-phone-alt"></i> <?php echo $site_config['emergency_number']; ?>
            </a>
            <?php endif; ?>
            <?php if ($site_config['hospital_email']): ?>
            <a href="mailto:<?php echo $site_config['hospital_email']; ?>">
                <i class="fas fa-envelope"></i> <?php echo $site_config['hospital_email']; ?>
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>

    <script>
        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileMenuClose = document.getElementById('mobileMenuClose');
        const mobileOverlay = document.getElementById('mobileOverlay');
        
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileMenu.classList.add('active');
                mobileOverlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
        }
        
        if (mobileMenuClose) {
            mobileMenuClose.addEventListener('click', closeMobileMenu);
        }
        if (mobileOverlay) {
            mobileOverlay.addEventListener('click', closeMobileMenu);
        }
        
        function closeMobileMenu() {
            mobileMenu.classList.remove('active');
            mobileOverlay.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        // Desktop Mega Menu Functionality
        function initializeDesktopMenu() {
            const navItems = document.querySelectorAll('.nav-item');
            
            // Function to check and adjust dropdown position
            function adjustDropdownPosition(dropdown, navItem) {
                if (!dropdown) return;
                
                // Reset any previous adjustments
                dropdown.classList.remove('align-left', 'align-right');
                dropdown.style.left = '';
                dropdown.style.right = '';
                
                // Get dropdown dimensions after it becomes visible
                const dropdownRect = dropdown.getBoundingClientRect();
                const viewportWidth = window.innerWidth;
                const navItemRect = navItem.getBoundingClientRect();
                
                // Check if dropdown goes off right edge
                if (dropdownRect.right > viewportWidth - 20) {
                    dropdown.classList.add('align-right');
                }
                // Check if dropdown goes off left edge
                else if (dropdownRect.left < 20) {
                    dropdown.classList.add('align-left');
                }
            }
            
            navItems.forEach(item => {
                const dropdown = item.querySelector('.dropdown');
                
                if (dropdown) {
                    let hoverTimeout;
                    
                    // Mouse enter
                    item.addEventListener('mouseenter', () => {
                        clearTimeout(hoverTimeout);
                        // Hide all other dropdowns
                        document.querySelectorAll('.dropdown').forEach(d => {
                            if (d !== dropdown) {
                                d.style.opacity = '0';
                                d.style.visibility = 'hidden';
                                d.style.transform = 'translateY(20px)';
                            }
                        });
                        
                        // Show current dropdown
                        dropdown.style.opacity = '1';
                        dropdown.style.visibility = 'visible';
                        dropdown.style.transform = 'translateY(0)';
                        item.classList.add('dropdown-active');
                        
                        // Adjust position if going off-screen
                        setTimeout(() => adjustDropdownPosition(dropdown, item), 10);
                    });
                    
                    // Mouse leave
                    item.addEventListener('mouseleave', () => {
                        hoverTimeout = setTimeout(() => {
                            dropdown.style.opacity = '0';
                            dropdown.style.visibility = 'hidden';
                            dropdown.style.transform = 'translateY(20px)';
                            item.classList.remove('dropdown-active');
                        }, 300);
                    });
                    
                    // Handle sub-dropdown items
                    const dropdownItems = item.querySelectorAll('.dropdown-item.has-children');
                    dropdownItems.forEach(dropdownItem => {
                        const subDropdown = dropdownItem.querySelector('.sub-dropdown');
                        
                        if (subDropdown) {
                            dropdownItem.addEventListener('mouseenter', () => {
                                subDropdown.style.opacity = '1';
                                subDropdown.style.visibility = 'visible';
                                subDropdown.style.transform = 'translateX(0)';
                            });
                            
                            dropdownItem.addEventListener('mouseleave', () => {
                                subDropdown.style.opacity = '0';
                                subDropdown.style.visibility = 'hidden';
                                subDropdown.style.transform = 'translateX(-20px)';
                            });
                        }
                    });
                }
            });
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.nav-container')) {
                    document.querySelectorAll('.dropdown').forEach(dropdown => {
                        dropdown.style.opacity = '0';
                        dropdown.style.visibility = 'hidden';
                        dropdown.style.transform = 'translateY(20px)';
                    });
                    document.querySelectorAll('.nav-item').forEach(item => {
                        item.classList.remove('dropdown-active');
                    });
                }
            });
        }
        
        // Mobile Dropdown Toggle (Accordion behavior - only one open at a time)
        const mobileNavLinks = document.querySelectorAll('.mobile-nav-link[data-dropdown]');
        
        mobileNavLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const dropdownId = this.getAttribute('data-dropdown');
                const dropdown = document.getElementById(dropdownId + 'Dropdown');
                const isActive = dropdown.classList.contains('active');
                
                // Close all dropdowns first
                document.querySelectorAll('.mobile-dropdown').forEach(d => {
                    d.classList.remove('active');
                });
                document.querySelectorAll('.mobile-chevron').forEach(icon => {
                    icon.classList.remove('rotated');
                });
                // Close all sub-dropdowns too
                document.querySelectorAll('.mobile-sub-dropdown').forEach(sd => {
                    sd.classList.remove('active');
                });
                document.querySelectorAll('.mobile-chevron-sub').forEach(icon => {
                    icon.classList.remove('rotated');
                });
                
                // If it wasn't active, open it
                if (!isActive && dropdown) {
                    dropdown.classList.add('active');
                    const icon = this.querySelector('.mobile-chevron');
                    if (icon) {
                        icon.classList.add('rotated');
                    }
                }
            });
        });

        // Mobile Sub-dropdown Toggle
        const mobileSubLinks = document.querySelectorAll('[data-subdropdown]');
        
        mobileSubLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const subDropdownId = this.getAttribute('data-subdropdown');
                const subDropdown = document.getElementById(subDropdownId + 'Dropdown');
                const icon = this.querySelector('.mobile-chevron-sub');
                
                if (subDropdown) {
                    const isActive = subDropdown.classList.contains('active');
                    
                    // Close all sub-dropdowns in this parent
                    const parentDropdown = this.closest('.mobile-dropdown');
                    if (parentDropdown) {
                        parentDropdown.querySelectorAll('.mobile-sub-dropdown').forEach(sd => {
                            sd.classList.remove('active');
                        });
                        parentDropdown.querySelectorAll('.mobile-chevron-sub').forEach(i => {
                            i.classList.remove('rotated');
                        });
                    }
                    
                    // Toggle current
                    if (!isActive) {
                        subDropdown.classList.add('active');
                        if (icon) icon.classList.add('rotated');
                    }
                }
            });
        });
        
        // Sticky header on scroll
        window.addEventListener('scroll', function() {
            const header = document.querySelector('.hospital-header');
            if (header) {
                if (window.scrollY > 100) {
                    header.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.1)';
                } else {
                    header.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.08)';
                }
            }
        });
        
        // Initialize everything when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded - Initializing menu');
            initializeDesktopMenu();
            
            // Debug: Check if nav items exist
            const navItems = document.querySelectorAll('.nav-item');
            console.log('Found nav items:', navItems.length);
            
            navItems.forEach((item, index) => {
                const dropdown = item.querySelector('.dropdown');
                if (dropdown) {
                    console.log(`Nav item ${index} has dropdown`);
                }
            });
        });
    </script>