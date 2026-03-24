<?php
/**
 * WordPress-style Page Handler
 * Handles all page types with clean URLs
 */

// Include necessary files
require_once 'config/config.php';
require_once 'includes/functions.php';

class PageHandler {
    private $pdo;
    private $page;
    
    public function __construct() {
        $this->pdo = getDatabaseConnection();
    }
    
    /**
     * Route URL to appropriate page (like WordPress routing)
     */
    public function handleRequest() {
        $uri = trim($_SERVER['REQUEST_URI'], '/');
        $path = explode('/', $uri);
        
        // Remove query string
        $slug = strtok($path[0], '?');
        
        // Handle different URL patterns
        if (empty($slug) || $slug === 'index.php') {
            $this->loadHomePage();
        } elseif (count($path) === 1) {
            // Single page: /about-us, /cardiology
            $this->loadPageBySlug($slug);
        } elseif (count($path) === 2) {
            // Nested pages: /departments/cardiology, /doctors/dr-smith
            $this->loadNestedPage($path[0], $path[1]);
        } else {
            $this->show404();
        }
    }
    
    /**
     * Load page by slug (like WordPress get_page_by_path)
     */
    public function loadPageBySlug($slug) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM website_pages 
            WHERE slug = ? AND status = 'published'
        ");
        $stmt->execute([$slug]);
        $this->page = $stmt->fetch();
        
        if ($this->page) {
            $this->renderPage();
        } else {
            $this->show404();
        }
    }
    
    /**
     * Handle nested URLs like WordPress hierarchical pages
     */
    public function loadNestedPage($parent_slug, $child_slug) {
        // First try direct slug match
        $this->loadPageBySlug($child_slug);
        
        if (!$this->page) {
            // Try hierarchical lookup
            $stmt = $this->pdo->prepare("
                SELECT c.* FROM website_pages c
                JOIN website_pages p ON c.parent_id = p.id
                WHERE p.slug = ? AND c.slug = ? AND c.status = 'published'
            ");
            $stmt->execute([$parent_slug, $child_slug]);
            $this->page = $stmt->fetch();
            
            if ($this->page) {
                $this->renderPage();
            } else {
                $this->show404();
            }
        }
    }
    
    /**
     * Load page metadata (like WordPress get_post_meta)
     */
    public function getPageMeta($page_id, $meta_key = null) {
        if ($meta_key) {
            $stmt = $this->pdo->prepare("
                SELECT meta_value FROM website_page_meta 
                WHERE page_id = ? AND meta_key = ?
            ");
            $stmt->execute([$page_id, $meta_key]);
            return $stmt->fetchColumn();
        } else {
            $stmt = $this->pdo->prepare("
                SELECT meta_key, meta_value FROM website_page_meta 
                WHERE page_id = ?
            ");
            $stmt->execute([$page_id]);
            $meta = [];
            while ($row = $stmt->fetch()) {
                $meta[$row['meta_key']] = $row['meta_value'];
            }
            return $meta;
        }
    }
    
    /**
     * Render page using appropriate template
     */
    public function renderPage() {
        // Set SEO meta tags
        $this->setSEOHeaders();
        
        // Load appropriate template based on page type
        $template = $this->getTemplate();
        
        if (file_exists($template)) {
            include $template;
        } else {
            include 'templates/default.php';
        }
    }
    
    /**
     * Get template file (like WordPress template hierarchy)
     */
    private function getTemplate() {
        $page_type = $this->page['page_type'];
        $slug = $this->page['slug'];
        $custom_template = $this->page['template'];
        
        // WordPress-style template hierarchy
        $templates = [
            "templates/page-{$slug}.php",           // page-about-us.php
            "templates/{$page_type}-{$slug}.php",   // department-cardiology.php
            "templates/{$page_type}.php",           // department.php
            "templates/{$custom_template}.php",     // custom template
            "templates/page.php",                   // fallback
            "templates/default.php"                 // final fallback
        ];
        
        foreach ($templates as $template) {
            if (file_exists($template)) {
                return $template;
            }
        }
        
        return 'templates/default.php';
    }
    
    /**
     * Set SEO headers (like WordPress wp_head)
     */
    private function setSEOHeaders() {
        $title = $this->page['seo_title'] ?: $this->page['title'] . ' | MyMediQ Hospital';
        $description = $this->page['seo_description'] ?: $this->page['excerpt'];
        $canonical = $this->page['canonical_url'] ?: "https://{$_SERVER['HTTP_HOST']}/{$this->page['slug']}/";
        
        // Set dynamic variables for template use
        $GLOBALS['page_title'] = $title;
        $GLOBALS['meta_description'] = $description;
        $GLOBALS['canonical_url'] = $canonical;
        $GLOBALS['current_page'] = $this->page;
    }
    
    public function loadHomePage() {
        $this->loadPageBySlug('home');
    }
    
    public function show404() {
        header('HTTP/1.0 404 Not Found');
        include 'templates/404.php';
        exit;
    }
}

// WordPress-style functions
function get_page_meta($key, $page_id = null) {
    global $current_page;
    $id = $page_id ?: $current_page['id'];
    $handler = new PageHandler();
    return $handler->getPageMeta($id, $key);
}

function the_title() {
    global $current_page;
    echo htmlspecialchars($current_page['title']);
}

function the_content() {
    global $current_page;
    echo $current_page['content'];
}

function the_excerpt() {
    global $current_page;
    echo $current_page['excerpt'];
}
?>