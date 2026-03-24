<?php
// Simple public-folder only setup
require_once 'includes/initial.php';

// Function to get section content from database
function getSectionContent($identifier) {
    $pdo = getDatabaseConnection(); // Get fresh connection
    
    try {
        // Get the section
        $stmt = $pdo->prepare("SELECT id FROM website_sections WHERE identifier = ? AND page = 'home' AND is_active = 1");
        $stmt->execute([$identifier]);
        $section = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$section) {
            return [];
        }
        
        // Get all content for this section
        $stmt = $pdo->prepare("
            SELECT identifier, content, content_type 
            FROM website_content_sections 
            WHERE section_id = ? AND status = 'active'
            ORDER BY id ASC
        ");
        $stmt->execute([$section['id']]);
        $content_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $content = [];
        foreach ($content_items as $item) {
            $content[$item['identifier']] = $item['content'];
        }
        
        return $content;
    } catch (Exception $e) {
        error_log("Error fetching section content for $identifier: " . $e->getMessage());
        return [];
    }
}

// Get SEO data from database (hospital-specific)
$page_seo = generatePageSEO('home');

// Set page meta using centralized function
setPageMeta(
    $page_seo['title'],
    $page_seo['description'],
    $page_seo['keywords'],
    'home'
);

// Set additional SEO variables
$canonical_url = $page_seo['canonical_url'];
$og_title = $page_seo['og_title'];
$og_description = $page_seo['og_description'];
$og_image = $page_seo['og_image'];
$robots_meta = $page_seo['robots_meta'];

// Render header
// Render header
renderHeader();

// Get all active homepage sections in display order
$sections = []; // Initialize as empty array
try {
    // Get database connection
    $pdo = getDatabaseConnection();
    
    echo "<!-- DEBUG: PDO connection established -->";
    
    $stmt = $pdo->prepare("
        SELECT id, identifier, name
        FROM website_sections 
        WHERE page = 'home' AND is_active = 1 
        ORDER BY display_order ASC
    ");
    $stmt->execute();
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<!-- DEBUG: Query executed successfully, found " . count($sections) . " sections -->";
    
    // Debug: Log section count
    error_log("DEBUG: Found " . count($sections) . " homepage sections");
    foreach ($sections as $section) {
        error_log("DEBUG: Section found - " . $section['identifier']);
    }
} catch (Exception $e) {
    error_log("Error fetching homepage sections: " . $e->getMessage());
    echo "<!-- ERROR: " . $e->getMessage() . " -->";
    $sections = [];
}
?>

<!-- Dynamic CSS -->
<link rel="stylesheet" href="<?php echo asset('css/sections.php'); ?>?v=<?php echo time(); ?>">

<!-- Homepage Content Sections -->
<?php 
// Debug: Show section count
echo "<!-- DEBUG: Found " . count($sections) . " sections -->";
foreach ($sections as $section): 
    echo "<!-- DEBUG: Processing section: " . $section['identifier'] . " -->";
    echo "<!-- DEBUG: Section ID: " . (isset($section['id']) ? $section['id'] : 'NOT SET') . " -->";
?>
    <div class="homepage-section" id="<?php echo $section['identifier']; ?>">
        <?php
        // Load section content from database
        try {
            $content_pdo = getDatabaseConnection();
            $stmt = $content_pdo->prepare("
                SELECT identifier, content_type, content
                FROM website_content_sections 
                WHERE section_id = ? 
                ORDER BY id ASC
            ");
            $stmt->execute([$section['id']]);
            $section_content = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Organize content by identifier for easy access
            $section['content'] = [];
            foreach ($section_content as $content_item) {
                $section['content'][$content_item['identifier']] = $content_item;
            }
            
            echo "<!-- DEBUG: Loaded " . count($section_content) . " content items for section " . $section['identifier'] . " -->";
        } catch (Exception $e) {
            error_log("Error loading content for section " . $section['identifier'] . ": " . $e->getMessage());
            $section['content'] = [];
            echo "<!-- ERROR: Could not load content for section " . $section['identifier'] . " -->";
        }
        
        // Include the appropriate section template
        $template_file = __DIR__ . '/sections/' . $section['identifier'] . '.php';
        
        echo "<!-- DEBUG: Template file: " . $template_file . " -->";
        echo "<!-- DEBUG: File exists: " . (file_exists($template_file) ? 'YES' : 'NO') . " -->";
        
        if (file_exists($template_file)) {
            include $template_file;
        } else {
            // Fallback to generic section template
            echo "<!-- DEBUG: Using generic template -->";
            include __DIR__ . '/sections/generic-section.php';
        }
        ?>
    </div>
<?php endforeach; ?>

<!-- Initialize JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add homepage class to body
    document.body.classList.add('<?php echo getBodyClasses(); ?>');
    
    // Initialize AOS (Animate On Scroll)
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            offset: 100
        });
    }
    
    // Counter animation for achievements section
    function animateCounters() {
        const counters = document.querySelectorAll('.counter');
        counters.forEach(counter => {
            const target = parseInt(counter.getAttribute('data-count'));
            const count = +counter.innerText;
            const increment = target / 200;
            
            if (count < target) {
                counter.innerText = Math.ceil(count + increment);
                setTimeout(() => animateCounters(), 1);
            } else {
                counter.innerText = target;
            }
        });
    }
    
    // Trigger counter animation when section is in view
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px 0px -100px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting && entry.target.classList.contains('achievements-stats')) {
                animateCounters();
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    const statsSection = document.querySelector('.achievements-stats');
    if (statsSection) {
        observer.observe(statsSection);
    }
});
</script>

<?php
// Render footer
renderFooter();
?>