<?php
/**
 * Centralized SEO Helper - Best Practices Implementation
 * Provides database-driven page titles, meta descriptions, and SEO tags
 * 
 * SEO Best Practices Implemented:
 * - Title: 50-60 characters optimal
 * - Meta Description: 150-160 characters optimal
 * - Open Graph tags for social sharing
 * - Twitter Card tags
 * - JSON-LD structured data (Schema.org)
 * - Canonical URLs
 * - Robots meta tags
 */

/**
 * Truncate text to optimal SEO length
 * @param string $text Text to truncate
 * @param int $maxLength Maximum length
 * @param bool $addEllipsis Add ... if truncated
 * @return string Truncated text
 */
function seoTruncate($text, $maxLength, $addEllipsis = true) {
    $text = strip_tags($text);
    $text = preg_replace('/\s+/', ' ', trim($text)); // Normalize whitespace
    
    if (strlen($text) <= $maxLength) {
        return $text;
    }
    
    // Truncate at word boundary
    $truncated = substr($text, 0, $maxLength);
    $lastSpace = strrpos($truncated, ' ');
    
    if ($lastSpace !== false) {
        $truncated = substr($truncated, 0, $lastSpace);
    }
    
    return $addEllipsis ? $truncated . '...' : $truncated;
}

/**
 * Get site-wide SEO defaults from database
 */
function getSiteDefaults() {
    static $defaults = null;
    
    if ($defaults === null) {
        $defaults = [
            'site_name' => getSetting('hospital_name', 'MediQ BNH Hospital'),
            'site_tagline' => getSetting('hospital_tagline', 'Excellence in Healthcare'),
            'site_description' => getSetting('hospital_description', 'Quality healthcare services with state-of-the-art facilities and experienced medical professionals.'),
            'site_keywords' => getSetting('seo_keywords', 'hospital, healthcare, medical services, doctors'),
            'site_logo' => getSetting('hospital_logo', ''),
            'site_favicon' => getSetting('hospital_favicon', ''),
            'site_url' => getSetting('hospital_website', ''),
            'site_email' => getSetting('hospital_email', ''),
            'site_phone' => getSetting('hospital_phone', ''),
            'site_address' => getSetting('hospital_address', ''),
            'social_facebook' => getSetting('social_facebook', ''),
            'social_twitter' => getSetting('social_twitter', ''),
            'social_instagram' => getSetting('social_instagram', ''),
            'social_linkedin' => getSetting('social_linkedin', ''),
            'social_youtube' => getSetting('social_youtube', ''),
        ];
    }
    
    return $defaults;
}

/**
 * Get page-specific SEO data from website_pages table
 * @param string $slug The page slug (e.g., 'about', 'contact-us')
 * @return array SEO data for the page
 */
if (!function_exists('getPageSEO')) {
function getPageSEO($slug) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("
            SELECT title, seo_title, seo_description, seo_keywords, featured_image, excerpt 
            FROM website_pages 
            WHERE slug = ? AND status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$slug]);
        $page = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($page) {
            return [
                'title' => $page['seo_title'] ?: $page['title'],
                'description' => $page['seo_description'] ?: $page['excerpt'],
                'keywords' => $page['seo_keywords'],
                'image' => $page['featured_image'],
                'page_title' => $page['title']
            ];
        }
    } catch (Exception $e) {
        error_log("Error fetching page SEO: " . $e->getMessage());
    }
    
    return null;
}
}

/**
 * Initialize page SEO - sets global variables for title, description, etc.
 * Call this at the top of each page or in route handler
 * 
 * @param string $page_slug The page slug (auto-detected if not provided)
 * @param array $custom_seo Optional custom SEO overrides
 */
function initPageSEO($page_slug = null, $custom_seo = []) {
    global $page_title, $page_description, $page_keywords, $page_image, $current_page;
    
    $defaults = getSiteDefaults();
    $site_name = $defaults['site_name'];
    $site_tagline = $defaults['site_tagline'];
    
    // Auto-detect page slug if not provided
    if ($page_slug === null) {
        $page_slug = basename($_SERVER['SCRIPT_NAME'], '.php');
        // Handle index as homepage
        if ($page_slug === 'index') {
            $page_slug = 'home';
        }
    }
    
    $current_page = $page_slug;
    
    // Try to get page-specific SEO from database
    $page_seo = getPageSEO($page_slug);
    
    // Set page title
    if (!empty($custom_seo['title'])) {
        $page_title = $custom_seo['title'] . ' | ' . $site_name;
    } elseif ($page_seo && !empty($page_seo['title'])) {
        $page_title = $page_seo['title'] . ' | ' . $site_name;
    } elseif ($page_slug === 'home' || $page_slug === 'index') {
        $page_title = $site_name . ' - ' . $site_tagline;
    } else {
        // Convert slug to title case
        $page_title = ucwords(str_replace(['-', '_'], ' ', $page_slug)) . ' | ' . $site_name;
    }
    
    // Set page description
    if (!empty($custom_seo['description'])) {
        $page_description = $custom_seo['description'];
    } elseif ($page_seo && !empty($page_seo['description'])) {
        $page_description = $page_seo['description'];
    } else {
        $page_description = $defaults['site_description'];
    }
    
    // Set page keywords
    if (!empty($custom_seo['keywords'])) {
        $page_keywords = $custom_seo['keywords'];
    } elseif ($page_seo && !empty($page_seo['keywords'])) {
        $page_keywords = $page_seo['keywords'];
    } else {
        $page_keywords = $defaults['site_keywords'];
    }
    
    // Set page image (for social sharing)
    if (!empty($custom_seo['image'])) {
        $page_image = $custom_seo['image'];
    } elseif ($page_seo && !empty($page_seo['image'])) {
        $page_image = $page_seo['image'];
    } else {
        $page_image = $defaults['site_logo'];
    }
    
    return [
        'title' => $page_title,
        'description' => $page_description,
        'keywords' => $page_keywords,
        'image' => $page_image
    ];
}

/**
 * Output complete SEO meta tags
 * Call this in the <head> section
 * 
 * Best Practices:
 * - Title: 50-60 chars (handled in title tag)
 * - Description: 150-160 chars
 * - Image: 1200x630px recommended for OG
 */
function outputSEOTags() {
    global $page_title, $page_description, $page_keywords, $page_image;
    
    $defaults = getSiteDefaults();
    $site_name = $defaults['site_name'];
    $site_url = $defaults['site_url'];
    
    // Build clean canonical URL (remove query strings for canonical, keep for actual URL)
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $uri = strtok($_SERVER['REQUEST_URI'], '?'); // Remove query string for canonical
    $current_url = $protocol . "://" . $host . $_SERVER['REQUEST_URI'];
    $canonical_url = $protocol . "://" . $host . $uri;
    
    // Truncate description to optimal length (150-160 chars)
    $seo_description = seoTruncate($page_description ?? $defaults['site_description'], 160);
    
    // Basic Meta Tags
    echo '<meta name="description" content="' . htmlspecialchars($seo_description) . '">' . "\n";
    
    if (!empty($page_keywords)) {
        echo '    <meta name="keywords" content="' . htmlspecialchars($page_keywords) . '">' . "\n";
    }
    
    echo '    <meta name="author" content="' . htmlspecialchars($site_name) . '">' . "\n";
    echo '    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">' . "\n";
    echo '    <meta name="googlebot" content="index, follow">' . "\n";
    
    // Language and locale
    echo '    <meta name="language" content="English">' . "\n";
    echo '    <meta property="og:locale" content="en_US">' . "\n";
    
    // Open Graph Tags (Facebook, LinkedIn)
    echo "\n    <!-- Open Graph / Facebook -->\n";
    echo '    <meta property="og:type" content="website">' . "\n";
    echo '    <meta property="og:url" content="' . htmlspecialchars($current_url) . '">' . "\n";
    echo '    <meta property="og:title" content="' . htmlspecialchars(seoTruncate($page_title ?? $site_name, 60, false)) . '">' . "\n";
    echo '    <meta property="og:description" content="' . htmlspecialchars($seo_description) . '">' . "\n";
    echo '    <meta property="og:site_name" content="' . htmlspecialchars($site_name) . '">' . "\n";
    
    // Content freshness - og:updated_time
    global $page_updated_at;
    $updated_time = !empty($page_updated_at) ? date('c', strtotime($page_updated_at)) : date('c');
    echo '    <meta property="og:updated_time" content="' . $updated_time . '">' . "\n";
    echo '    <meta property="article:modified_time" content="' . $updated_time . '">' . "\n";
    
    // OG Image - use page image or fallback to site logo
    $og_image = $page_image;
    if (empty($og_image)) {
        $og_image = $defaults['site_logo'] ?? '';
    }
    if (!empty($og_image)) {
        $image_url = strpos($og_image, 'http') === 0 ? $og_image : $site_url . '/' . ltrim($og_image, '/');
        echo '    <meta property="og:image" content="' . htmlspecialchars($image_url) . '">' . "\n";
        echo '    <meta property="og:image:width" content="1200">' . "\n";
        echo '    <meta property="og:image:height" content="630">' . "\n";
        echo '    <meta property="og:image:alt" content="' . htmlspecialchars($page_title ?? $site_name) . '">' . "\n";
        echo '    <meta property="og:image:type" content="image/jpeg">' . "\n";
    }
    
    // Twitter Card Tags
    echo "\n    <!-- Twitter Card -->\n";
    echo '    <meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '    <meta name="twitter:url" content="' . htmlspecialchars($current_url) . '">' . "\n";
    echo '    <meta name="twitter:title" content="' . htmlspecialchars(seoTruncate($page_title ?? $site_name, 60, false)) . '">' . "\n";
    echo '    <meta name="twitter:description" content="' . htmlspecialchars($seo_description) . '">' . "\n";
    
    if (!empty($og_image)) {
        echo '    <meta name="twitter:image" content="' . htmlspecialchars($image_url ?? '') . '">' . "\n";
        echo '    <meta name="twitter:image:alt" content="' . htmlspecialchars($page_title ?? $site_name) . '">' . "\n";
    }
    
    // Canonical URL (clean, without query strings)
    echo "\n    <!-- Canonical URL -->\n";
    echo '    <link rel="canonical" href="' . htmlspecialchars($canonical_url) . '">' . "\n";
}

/**
 * Output favicon tags
 */
function outputFavicon() {
    $defaults = getSiteDefaults();
    $favicon = $defaults['site_favicon'];
    
    // Get project root path (two levels up from public/includes)
    $project_root = dirname(dirname(__DIR__));
    $favicon_path = $project_root . '/' . $favicon;
    
    // Debug logging
    if (defined('ENABLE_QUERY_LOGGING') && ENABLE_QUERY_LOGGING) {
        error_log("Favicon check - Setting value: " . $favicon);
        error_log("Favicon check - Full path: " . $favicon_path);
        error_log("Favicon check - File exists: " . (file_exists($favicon_path) ? 'YES' : 'NO'));
    }
    
    if ($favicon && file_exists($favicon_path)) {
        $favicon_ext = strtolower(pathinfo($favicon, PATHINFO_EXTENSION));
        $favicon_type = match($favicon_ext) {
            'ico' => 'image/x-icon',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/png'
        };
        
        $favicon_url = url($favicon);
        echo '<link rel="icon" href="' . $favicon_url . '" type="' . $favicon_type . '">' . "\n";
        echo '    <link rel="shortcut icon" href="' . $favicon_url . '" type="' . $favicon_type . '">' . "\n";
        echo '    <link rel="apple-touch-icon" href="' . $favicon_url . '">' . "\n";
    } else {
        // Fallback to default favicon in public/images folder
        if (defined('ENABLE_QUERY_LOGGING') && ENABLE_QUERY_LOGGING) {
            error_log("Favicon fallback triggered - using default favicon.jpeg");
        }
        $fallback_url = asset('images/favicon.jpeg');
        echo '<link rel="icon" href="' . $fallback_url . '" type="image/jpeg">' . "\n";
        echo '    <link rel="shortcut icon" href="' . $fallback_url . '" type="image/jpeg">' . "\n";
        echo '    <link rel="apple-touch-icon" href="' . $fallback_url . '">' . "\n";
    }
}

/**
 * Get structured data (JSON-LD) for the page
 * @param string $type Type of structured data (organization, website, article, etc.)
 */
function outputStructuredData($type = 'organization') {
    $defaults = getSiteDefaults();
    
    $data = [];
    
    switch ($type) {
        case 'organization':
        case 'hospital':
            $data = [
                '@context' => 'https://schema.org',
                '@type' => 'Hospital',
                '@id' => $defaults['site_url'] . '#organization',
                'name' => $defaults['site_name'],
                'description' => seoTruncate($defaults['site_description'], 160),
                'url' => $defaults['site_url'],
                'telephone' => $defaults['site_phone'],
                'email' => $defaults['site_email'],
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $defaults['site_address'],
                    'addressCountry' => 'NP'
                ],
                'medicalSpecialty' => [
                    'General Medicine',
                    'Surgery',
                    'Emergency Medicine',
                    'Pediatrics'
                ],
                'availableService' => [
                    '@type' => 'MedicalProcedure',
                    'name' => 'Medical Consultation'
                ]
            ];
            
            if (!empty($defaults['site_logo'])) {
                $data['logo'] = [
                    '@type' => 'ImageObject',
                    'url' => url($defaults['site_logo']),
                    'width' => 600,
                    'height' => 60
                ];
                $data['image'] = url($defaults['site_logo']);
            }
            
            // Add social profiles (only valid URLs)
            $social = [];
            if (!empty($defaults['social_facebook']) && filter_var($defaults['social_facebook'], FILTER_VALIDATE_URL)) {
                $social[] = $defaults['social_facebook'];
            }
            if (!empty($defaults['social_twitter']) && filter_var($defaults['social_twitter'], FILTER_VALIDATE_URL)) {
                $social[] = $defaults['social_twitter'];
            }
            if (!empty($defaults['social_instagram']) && filter_var($defaults['social_instagram'], FILTER_VALIDATE_URL)) {
                $social[] = $defaults['social_instagram'];
            }
            if (!empty($defaults['social_linkedin']) && filter_var($defaults['social_linkedin'], FILTER_VALIDATE_URL)) {
                $social[] = $defaults['social_linkedin'];
            }
            if (!empty($defaults['social_youtube']) && filter_var($defaults['social_youtube'], FILTER_VALIDATE_URL)) {
                $social[] = $defaults['social_youtube'];
            }
            
            if (!empty($social)) {
                $data['sameAs'] = $social;
            }
            break;
            
        case 'website':
            $data = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                '@id' => $defaults['site_url'] . '#website',
                'name' => $defaults['site_name'],
                'url' => $defaults['site_url'],
                'publisher' => [
                    '@id' => $defaults['site_url'] . '#organization'
                ],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => $defaults['site_url'] . '/search?q={search_term_string}'
                    ],
                    'query-input' => 'required name=search_term_string'
                ]
            ];
            break;
            
        case 'medicalwebpage':
            global $page_title, $page_description;
            $current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";
            $data = [
                '@context' => 'https://schema.org',
                '@type' => 'MedicalWebPage',
                'name' => $page_title ?? $defaults['site_name'],
                'description' => seoTruncate($page_description ?? $defaults['site_description'], 160),
                'url' => $current_url,
                'isPartOf' => [
                    '@id' => $defaults['site_url'] . '#website'
                ],
                'about' => [
                    '@id' => $defaults['site_url'] . '#organization'
                ],
                'audience' => [
                    '@type' => 'MedicalAudience',
                    'audienceType' => 'Patient'
                ]
            ];
            break;
    }
    
    if (!empty($data)) {
        echo '<script type="application/ld+json">' . "\n";
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        echo "\n</script>\n";
    }
}

/**
 * Output breadcrumb structured data
 * @param array $breadcrumbs Array of ['name' => 'Title', 'url' => '/path']
 */
function outputBreadcrumbSchema($breadcrumbs = []) {
    if (empty($breadcrumbs)) {
        return;
    }
    
    $defaults = getSiteDefaults();
    $items = [];
    $position = 1;
    
    // Always start with home
    $items[] = [
        '@type' => 'ListItem',
        'position' => $position++,
        'name' => 'Home',
        'item' => $defaults['site_url'] ?: url('')
    ];
    
    foreach ($breadcrumbs as $crumb) {
        $item = [
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => $crumb['name']
        ];
        
        if (!empty($crumb['url'])) {
            $item['item'] = strpos($crumb['url'], 'http') === 0 ? $crumb['url'] : url($crumb['url']);
        }
        
        $items[] = $item;
    }
    
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $items
    ];
    
    echo '<script type="application/ld+json">' . "\n";
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    echo "\n</script>\n";
}
