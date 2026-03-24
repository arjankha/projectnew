<?php
/**
 * Dynamic Page Router
 * Routes database-driven pages with SEO data and dynamic content
 */

include_once 'includes/initial.php';

// Get slug
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    header('Location: ' . asset('index.php'));
    exit;
}

// Handle career details route: careers/123
if (preg_match('/^careers\/(\d+)$/', $slug, $matches)) {
    $_GET['id'] = $matches[1];
    chdir('pages');
    include "career-details.php";
    exit;
}

// Handle doctor profile route: doctor/slug-name or doctor/123 (legacy)
if (preg_match('/^doctor\/(.+)$/', $slug, $matches)) {
    $_GET['doctor_slug'] = $matches[1];
    chdir('pages');
    include "doctor-profile.php";
    exit;
}

// Handle blog details route: blog/123
if (preg_match('/^blog\/(\d+)$/', $slug, $matches)) {
    $_GET['id'] = $matches[1];
    chdir('pages');
    include "blogs-details.php";
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get page data from database FIRST (prioritize database entries)
    $stmt = $pdo->prepare("
        SELECT * FROM website_pages 
        WHERE slug = ? AND status = 'active'
        LIMIT 1
    ");
    $stmt->execute([$slug]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($page) {
        // Page found in database
        $current_page = $slug;
        $page_title = !empty($page['seo_title']) ? $page['seo_title'] : $page['title'];
        $page_description = !empty($page['seo_description']) ? $page['seo_description'] : substr(strip_tags($page['content'] ?? ''), 0, 160);
        $page_keywords = $page['seo_keywords'] ?? '';
        $canonical_url = $page['canonical_url'] ?? '';
        $og_title = $page['og_title'] ?? $page_title;
        $og_description = $page['og_description'] ?? $page_description;
        $og_image = $page['og_image'] ?? '';
        $robots_meta = $page['robots_meta'] ?? 'index,follow';
        
        // Check if this is a department page
        if (isset($page['page_type']) && $page['page_type'] === 'department') {
            // Use department template
            $template_file = "pages/templates/department.php";
            if (file_exists($template_file)) {
                include $template_file;
                exit;
            }
        }
        
        // Check if this is a service page
        if (isset($page['page_type']) && $page['page_type'] === 'service') {
            // Use service template
            $template_file = "pages/templates/service.php";
            if (file_exists($template_file)) {
                include $template_file;
                exit;
            }
        }
        
        // Check if this is a generic page - first check for dedicated static file
        if (isset($page['page_type']) && $page['page_type'] === 'page') {
            // First, check if there's a dedicated static page file
            $static_file = "pages/$slug.php";
            if (file_exists($static_file)) {
                // Change to pages directory for proper relative paths
                chdir('pages');
                include "$slug.php";
                exit;
            }
            
            // Otherwise use generic page template
            $template_file = "pages/templates/page.php";
            if (file_exists($template_file)) {
                include $template_file;
                exit;
            }
        }
        
        // Check if this page should use a static template or database content
        if (!empty($page['template']) && $page['template'] !== 'default') {
            // Use specified template
            $template_file = "pages/templates/{$page['template']}.php";
            if (file_exists($template_file)) {
                include $template_file;
                exit;
            }
        }
    
        // Check if content indicates static file management
        if (!empty($page['content']) && strpos($page['content'], '/public/pages/') !== false && strpos($page['content'], '.php file') !== false) {
            // Static file management - include the file directly
            $static_file = "pages/$slug.php";
            if (file_exists($static_file)) {
                // Change to pages directory for proper relative paths
                chdir('pages');
                include "$slug.php";
                exit;
            }
        }
    
        // Use database content with default template
        include_once 'includes/header.php';
        
    } else {
        // Page not found in database - check for static page files
        $static_pages = [
            'about', 'services', 'departments', 'doctors', 'find-doctors', 
            'contact-us', 'get-in-touch', 'blogs', 'careers',
            'available-slots', 'booking-form', 'booking-payment', 'booking-confirmation',
            'fonepay-qr', 'fonepay-verify', 'fonepay-callback', 'verify-payment',
            'doctor-profile'
        ];
        
        if (in_array($slug, $static_pages)) {
            $static_file = "pages/$slug.php";
            if (file_exists($static_file)) {
                // Change to pages directory for proper relative paths
                chdir('pages');
                include "$slug.php";
                exit;
            }
        }
        
        // Page not found - show 404
        http_response_code(404);
        include __DIR__ . '/404.php';
        exit;
    }

} catch (Exception $e) {
    error_log("Route error: " . $e->getMessage());
    http_response_code(500);
    include __DIR__ . '/500.php';
    exit;
}
?>

<!-- Dynamic Page Content -->
<div class="container" style="margin-top: 100px; padding: 50px 0;">
    <div class="row">
        <div class="col-12">
            <?php if (!empty($page['featured_image'])): ?>
                <img src="<?php echo asset($page['featured_image']); ?>" 
                     alt="<?php echo htmlspecialchars($page['title']); ?>" 
                     class="img-fluid mb-4">
            <?php endif; ?>
            
            <h1><?php echo htmlspecialchars($page['title']); ?></h1>
            
            <?php if (!empty($page['excerpt'])): ?>
                <p class="lead"><?php echo htmlspecialchars($page['excerpt']); ?></p>
            <?php endif; ?>
            
            <div class="page-content">
                <?php echo $page['content']; ?>
            </div>
            
            <?php if (!empty($page['custom_css'])): ?>
                <style><?php echo $page['custom_css']; ?></style>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($page['custom_js'])): ?>
    <script><?php echo $page['custom_js']; ?></script>
<?php endif; ?>

<?php
// Include footer
include_once 'includes/footer.php';
?>