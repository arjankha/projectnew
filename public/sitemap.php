<?php
/**
 * Dynamic XML Sitemap Generator
 * Generates sitemap from database pages
 */

// Include necessary files
include_once __DIR__ . '/includes/initial.php';

// Set XML header
header('Content-Type: application/xml; charset=UTF-8');

// Get base URL
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
$base_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']);
$base_url = rtrim($base_url, '/');

// Start XML
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

try {
    $pdo = getDatabaseConnection();
    
    // Add homepage
    echo '  <url>' . "\n";
    echo '    <loc>' . htmlspecialchars($base_url . '/') . '</loc>' . "\n";
    echo '    <lastmod>' . date('Y-m-d') . '</lastmod>' . "\n";
    echo '    <changefreq>daily</changefreq>' . "\n";
    echo '    <priority>1.0</priority>' . "\n";
    echo '  </url>' . "\n";
    
    // Get all active pages from database
    $stmt = $pdo->query("
        SELECT slug, page_type, updated_at 
        FROM website_pages 
        WHERE status = 'active' 
        ORDER BY page_type, slug
    ");
    $pages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($pages as $page) {
        $url = $base_url . '/' . $page['slug'];
        $lastmod = date('Y-m-d', strtotime($page['updated_at']));
        
        // Set priority based on page type
        $priority = match($page['page_type']) {
            'page' => '0.8',
            'department' => '0.7',
            'service' => '0.7',
            'doctor' => '0.6',
            'post' => '0.5',
            default => '0.5'
        };
        
        // Set change frequency based on page type
        $changefreq = match($page['page_type']) {
            'page' => 'weekly',
            'department' => 'weekly',
            'service' => 'weekly',
            'doctor' => 'monthly',
            'post' => 'monthly',
            default => 'monthly'
        };
        
        echo '  <url>' . "\n";
        echo '    <loc>' . htmlspecialchars($url) . '</loc>' . "\n";
        echo '    <lastmod>' . $lastmod . '</lastmod>' . "\n";
        echo '    <changefreq>' . $changefreq . '</changefreq>' . "\n";
        echo '    <priority>' . $priority . '</priority>' . "\n";
        echo '  </url>' . "\n";
    }
    
    // Add doctors
    $stmt = $pdo->query("
        SELECT slug, updated_at 
        FROM employees 
        WHERE is_doctor = 1 AND status = 'active' AND slug IS NOT NULL AND slug != ''
        ORDER BY slug
    ");
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($doctors as $doctor) {
        $url = $base_url . '/doctor/' . $doctor['slug'];
        $lastmod = date('Y-m-d', strtotime($doctor['updated_at']));
        
        echo '  <url>' . "\n";
        echo '    <loc>' . htmlspecialchars($url) . '</loc>' . "\n";
        echo '    <lastmod>' . $lastmod . '</lastmod>' . "\n";
        echo '    <changefreq>monthly</changefreq>' . "\n";
        echo '    <priority>0.6</priority>' . "\n";
        echo '  </url>' . "\n";
    }
    
} catch (Exception $e) {
    error_log("Sitemap generation error: " . $e->getMessage());
}

echo '</urlset>';
