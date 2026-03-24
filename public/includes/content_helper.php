<?php
// Enhanced content helper for modern template with database integration
// Note: config.php is loaded by initial.php

/**
 * Get content section by identifier with database integration
 * @param string $identifier - The content section identifier
 * @param string $default - Default content if not found
 * @return string - The content or default
 */
function getContent($identifier, $default = '') {
    try {
        $pdo = getDatabaseConnection();
        
        // First try website_content_sections with proper JOIN to check section status
        $stmt = $pdo->prepare("
            SELECT wcs.content 
            FROM website_content_sections wcs 
            LEFT JOIN website_sections ws ON wcs.section_id = ws.id 
            WHERE wcs.identifier = ? 
            AND wcs.status = 'active' 
            AND (ws.is_active = 1 OR ws.is_active IS NULL)
            LIMIT 1
        ");
        $stmt->execute([$identifier]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && !empty($result['content'])) {
            return $result['content'];
        }
        
        // If not found, try system_settings
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$identifier]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && !empty($result['setting_value'])) {
            return $result['setting_value'];
        }
        
        return $default;
    } catch (Exception $e) {
        error_log("Content Helper Error: " . $e->getMessage());
        return $default;
    }
}

/**
 * Get content section with HTML output formatting
 * @param string $identifier - The content section identifier  
 * @param string $default - Default content if not found
 * @param string $wrapper - HTML wrapper tag (e.g., 'h1', 'p', 'div')
 * @param string $classes - CSS classes to add
 * @return string - Formatted HTML content
 */
function getContentHTML($identifier, $default = '', $wrapper = '', $classes = '') {
    $content = getContent($identifier, $default);
    
    if (empty($content)) {
        return '';
    }
    
    if (!empty($wrapper)) {
        $class_attr = !empty($classes) ? ' class="' . htmlspecialchars($classes) . '"' : '';
        return "<{$wrapper}{$class_attr}>" . $content . "</{$wrapper}>";
    }
    
    return $content;
}

/**
 * Check if content exists for identifier
 * @param string $identifier - The content section identifier
 * @return bool - True if content exists
 */
function hasContent($identifier) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT id FROM website_content_sections WHERE identifier = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$identifier]);
        return $stmt->fetch() !== false;
    } catch (Exception $e) {
        error_log("Content Helper Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get multiple content sections at once
 * @param array $identifiers - Array of identifiers to fetch
 * @return array - Associative array of identifier => content
 */
function getMultipleContent($identifiers) {
    $content = [];
    
    try {
        $pdo = getDatabaseConnection();
        $placeholders = str_repeat('?,', count($identifiers) - 1) . '?';
        $stmt = $pdo->prepare("SELECT identifier, content FROM website_content_sections WHERE identifier IN ($placeholders) AND status = 'active'");
        $stmt->execute($identifiers);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $content[$row['identifier']] = $row['content'];
        }
        
        // Add empty values for missing identifiers
        foreach ($identifiers as $id) {
            if (!isset($content[$id])) {
                $content[$id] = '';
            }
        }
        
        return $content;
    } catch (Exception $e) {
        error_log("Content Helper Error: " . $e->getMessage());
        return array_fill_keys($identifiers, '');
    }
}

/**
 * Get content or use original text as fallback
 * This is useful for maintaining existing content while gradually adding CMS
 * @param string $identifier - The content section identifier
 * @param string $original - Original hardcoded content
 * @return string - Dynamic content only
 */
function getContentWithFallback($identifier, $original = '') {
    $dynamic_content = getContent($identifier);
    return $dynamic_content;
}

/**
 * Get SEO data for static pages from database configuration
 * @param string $page_identifier - Page identifier (e.g., 'about', 'contact')
 * @return array|null - SEO data or null if not found
 */
function getPageSEO($page_identifier) {
    try {
        $pdo = getDatabaseConnection();
        
        // Check if page SEO data exists in database - only use existing columns
        $stmt = $pdo->prepare("
            SELECT seo_title, seo_description, seo_keywords
            FROM website_pages 
            WHERE slug = ? AND status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$page_identifier]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            return $result;
        }
        
        // Fallback: Try to get from system settings for static pages
        $stmt = $pdo->prepare("
            SELECT setting_value 
            FROM system_settings 
            WHERE setting_key = ? 
            LIMIT 1
        ");
        
        $seo_data = [];
        $seo_fields = ['seo_title', 'seo_description', 'seo_keywords'];
        
        foreach ($seo_fields as $field) {
            $stmt->execute(["{$page_identifier}_{$field}"]);
            $value = $stmt->fetchColumn();
            if ($value) {
                $seo_data[$field] = $value;
            }
        }
        
        return !empty($seo_data) ? $seo_data : null;
        
    } catch (Exception $e) {
        error_log("SEO Helper Error: " . $e->getMessage());
        return null;
    }
}

/**
 * Generate complete page SEO for static pages
 * @param string $page_identifier - Page identifier
 * @return array - Complete SEO data
 */
function generatePageSEO($page_identifier) {
    $page_seo = getPageSEO($page_identifier);
    
    // Get hospital settings for defaults
    $site_name = getSystemSetting('hospital_name', 'hospital', 'Hospital');
    $site_tagline = getSystemSetting('hospital_tagline', 'hospital', 'Excellence in Healthcare');
    
    return [
        'title' => $page_seo['seo_title'] ?? ($site_name . ' - ' . $site_tagline),
        'description' => $page_seo['seo_description'] ?? getSystemSetting('default_seo_description', 'seo', 'Leading healthcare provider offering quality medical services.'),
        'keywords' => $page_seo['seo_keywords'] ?? getSystemSetting('default_seo_keywords', 'seo', 'hospital, healthcare, medical'),
        'canonical_url' => '', // Generate dynamically if needed
        'og_title' => $page_seo['seo_title'] ?? $site_name,
        'og_description' => $page_seo['seo_description'] ?? getSystemSetting('default_seo_description', 'seo', ''),
        'og_image' => getSystemSetting('default_og_image', 'seo', 'images/hospital-logo.jpg'),
        'robots_meta' => 'index,follow'
    ];
}
?>