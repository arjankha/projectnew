<?php
/**
 * Generic Page Template
 * Displays general pages with hero, content sections
 */

// Ensure we have page data
if (empty($page)) {
    http_response_code(404);
    include '404.php';
    exit;
}

// Get page content from database
$page_content = [];

if (isset($page['id'])) {
    try {
        $pdo = getDatabaseConnection();
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT field_name, field_value, field_type FROM page_contents WHERE page_id = ?");
            $stmt->execute([$page['id']]);
            $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($fields as $field) {
                if ($field['field_type'] === 'json') {
                    $page_content[$field['field_name']] = json_decode($field['field_value'], true) ?? [];
                } else {
                    $page_content[$field['field_name']] = $field['field_value'];
                }
            }
        }
    } catch (Exception $e) {
        error_log("Page error: " . $e->getMessage());
    }
}

// Helper function
function getPageVal($data, $key, $default = '') {
    return $data[$key] ?? $default;
}

// Set page variables for SEO
$current_page = $page['slug'] ?? 'page';
$hospital_name = getSetting('hospital_name', 'Hospital');

// Use SEO fields from website_pages if available, otherwise fallback to content
$page_title = !empty($page['seo_title']) ? $page['seo_title'] : 
    (($page['title'] ?? 'Page') . ' | ' . $hospital_name);
$page_description = !empty($page['seo_description']) ? $page['seo_description'] : 
    (!empty($page_content['main_content']) ? substr(strip_tags($page_content['main_content']), 0, 160) : '');
$page_keywords = $page['seo_keywords'] ?? '';

// Set page image for social sharing (use featured_image or fallback to site logo)
$page_image = !empty($page['featured_image']) ? $page['featured_image'] : getSetting('hospital_logo', '');

// Content freshness
$page_updated_at = $page['updated_at'] ?? date('Y-m-d H:i:s');

// Render header
renderHeader();

// Include hero component
include_once __DIR__ . '/../../../includes/components/page_hero.php';
?>

<!-- Page Styles -->
<style>
/* Smooth Scroll & Base */
html {
    scroll-behavior: smooth;
}

/* Quick Navigation Sidebar */
.quick-nav {
    position: fixed;
    right: 30px;
    top: 50%;
    transform: translateY(-50%);
    background: white;
    padding: 20px 15px;
    border-radius: 16px;
    box-shadow: var(--shadow-lg, 0 10px 40px rgba(0,0,0,0.1));
    z-index: 100;
    max-width: 200px;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.quick-nav.visible {
    opacity: 1;
    visibility: visible;
}

.quick-nav-title {
    font-size: 0.75rem;
    font-weight: 700;
    color: var(--text-secondary, #666);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 15px;
}

.quick-nav-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.quick-nav-item {
    margin-bottom: 12px;
}

.quick-nav-link {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.85rem;
    color: var(--text-secondary, #666);
    text-decoration: none;
    transition: all 0.2s ease;
    padding: 5px 0;
    position: relative;
}

.quick-nav-link::before {
    content: '';
    width: 20px;
    height: 2px;
    background: var(--border-light, #e5e7eb);
    transition: all 0.3s ease;
}

.quick-nav-link:hover,
.quick-nav-link.active {
    color: var(--medical-primary, #0f477c);
}

.quick-nav-link:hover::before,
.quick-nav-link.active::before {
    width: 30px;
    background: var(--medical-primary, #0f477c);
}

/* Back to Top Button */
.back-to-top {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--medical-primary, #0f477c), var(--medical-accent, #23a2e1));
    color: white;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    box-shadow: 0 8px 20px rgba(var(--medical-primary-rgb, 15, 71, 124), 0.3);
    opacity: 0;
    visibility: hidden;
    transform: translateY(20px);
    transition: all 0.3s ease;
    z-index: 99;
}

.back-to-top.visible {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.back-to-top:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(var(--medical-primary-rgb, 15, 71, 124), 0.4);
}

/* Print Styles */
@media print {
    .quick-nav,
    .back-to-top,
    .hero-parallax,
    nav,
    footer {
        display: none !important;
    }
    
    .page-content,
    .content-section {
        page-break-inside: avoid;
    }
    
    .section-image {
        box-shadow: none !important;
    }
}

/* Hero styles */
.hero-parallax {
    position: relative;
    min-height: 380px;
    background-attachment: fixed;
    background-size: cover;
    background-position: center;
    display: flex;
    align-items: center;
    padding: 100px 0 60px;
    background: linear-gradient(135deg, #0f477c 0%, #1e3a8a 50%, #23a2e1 100%);
}

.hero-parallax::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, 
        rgba(15, 71, 124, 0.85) 0%, 
        rgba(30, 58, 138, 0.8) 50%,
        rgba(35, 162, 225, 0.75) 100%);
}

.hero-parallax .container {
    position: relative;
    z-index: 1;
}

.hero-parallax .hero-content {
    color: white;
}

.hero-badge-pill {
    display: inline-block;
    background: rgba(255, 255, 255, 0.2);
    color: white;
    padding: 10px 24px;
    border-radius: 30px;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 20px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.hero-parallax .hero-title {
    font-size: 3rem;
    font-weight: 800;
    margin: 0 0 20px 0;
    text-shadow: 0 2px 20px rgba(0, 0, 0, 0.3);
    line-height: 1.15;
}

.hero-breadcrumb .breadcrumb {
    margin: 0;
    padding: 0;
    background: none;
}

.hero-breadcrumb .breadcrumb-item a {
    color: rgba(255, 255, 255, 0.85);
    text-decoration: none;
}

.hero-breadcrumb .breadcrumb-item a:hover {
    color: white;
}

.hero-breadcrumb .breadcrumb-item.active {
    color: rgba(255, 255, 255, 0.7);
}

.hero-breadcrumb .breadcrumb-item + .breadcrumb-item::before {
    color: rgba(255, 255, 255, 0.5);
    content: "/";
}

@media (max-width: 991px) {
    .hero-parallax {
        background-attachment: scroll;
        min-height: 320px;
    }
    .hero-parallax .hero-title {
        font-size: 2.5rem;
    }
}

@media (max-width: 576px) {
    .hero-parallax {
        min-height: 280px;
        padding: 80px 0 50px;
    }
    .hero-parallax .hero-title {
        font-size: 2rem;
    }
}

/* Page Content Styles - Enhanced Professional Design */
.page-section {
    padding: 80px 0;
    background: var(--background-surface, white);
}

.page-section:nth-child(even) {
    background: var(--background-subtle, #f8fafb);
}

.content-section {
    padding: 80px 0;
    position: relative;
}

.content-section:nth-child(even) {
    background: var(--background-subtle, #f8fafb);
}

.content-section:nth-child(odd) {
    background: var(--background-surface, white);
}

/* Section Number Badge */
.content-section::before {
    content: counter(section);
    counter-increment: section;
    position: absolute;
    top: 40px;
    right: 40px;
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, var(--medical-primary, #0f477c), var(--medical-accent, #23a2e1));
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    font-weight: 800;
    box-shadow: 0 8px 25px rgba(var(--medical-primary-rgb, 15, 71, 124), 0.25);
    opacity: 0.15;
    pointer-events: none;
}

body {
    counter-reset: section;
}

.section-title {
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--medical-primary, #0f477c);
    margin-bottom: 30px;
    position: relative;
    padding-bottom: 20px;
    line-height: 1.3;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 80px;
    height: 5px;
    background: linear-gradient(90deg, var(--medical-primary, #0f477c), var(--medical-accent, #23a2e1));
    border-radius: 3px;
}

.section-title.text-center::after {
    left: 50%;
    transform: translateX(-50%);
}

.section-image {
    border-radius: 20px;
    overflow: hidden;
    box-shadow: var(--shadow-lg, 0 10px 40px rgba(0,0,0,0.1));
    transition: all 0.4s ease;
    position: relative;
}

.section-image::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, 
        rgba(var(--medical-primary-rgb, 15, 71, 124), 0.05) 0%, 
        rgba(var(--medical-accent-rgb, 35, 162, 225), 0.08) 100%);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.section-image:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-xl, 0 20px 60px rgba(0,0,0,0.15));
}

.section-image:hover::after {
    opacity: 1;
}

.section-image img {
    width: 100%;
    height: auto;
    display: block;
    transition: transform 0.4s ease;
}

.section-image:hover img {
    transform: scale(1.05);
}

.page-content {
    font-size: 1.05rem;
    line-height: 1.9;
    color: var(--text-secondary, #4a5568);
}

.page-content p {
    margin-bottom: 1.5rem;
}

/* Enhanced Lists with Icons */
.page-content ul {
    margin: 2rem 0;
    padding: 0;
    list-style: none;
}

.page-content ul li {
    padding: 15px 15px 15px 50px;
    margin-bottom: 12px;
    position: relative;
    background: var(--background-subtle, #f8fafb);
    border-radius: 12px;
    border-left: 4px solid var(--medical-primary, #0f477c);
    transition: all 0.3s ease;
    line-height: 1.8;
}

.page-content ul li:hover {
    background: white;
    box-shadow: 0 4px 15px rgba(var(--medical-primary-rgb, 15, 71, 124), 0.1);
    transform: translateX(5px);
}

.page-content ul li::before {
    content: '\f00c';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    position: absolute;
    left: 18px;
    top: 15px;
    color: var(--medical-primary, #0f477c);
    font-size: 1.1rem;
}

.page-content ol {
    margin: 2rem 0;
    padding: 0;
    list-style: none;
    counter-reset: list-counter;
}

.page-content ol li {
    padding: 15px 15px 15px 60px;
    margin-bottom: 12px;
    position: relative;
    background: var(--background-subtle, #f8fafb);
    border-radius: 12px;
    border-left: 4px solid var(--medical-accent, #23a2e1);
    transition: all 0.3s ease;
    line-height: 1.8;
    counter-increment: list-counter;
}

.page-content ol li:hover {
    background: white;
    box-shadow: 0 4px 15px rgba(var(--medical-accent-rgb, 35, 162, 225), 0.1);
    transform: translateX(5px);
}

.page-content ol li::before {
    content: counter(list-counter);
    position: absolute;
    left: 18px;
    top: 15px;
    width: 28px;
    height: 28px;
    background: linear-gradient(135deg, var(--medical-primary, #0f477c), var(--medical-accent, #23a2e1));
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.9rem;
}

.page-content h3 {
    color: var(--medical-primary, #0f477c);
    font-weight: 700;
    font-size: 1.6rem;
    margin-top: 3rem;
    margin-bottom: 1.2rem;
    position: relative;
    padding-left: 20px;
}

.page-content h3::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 6px;
    height: 60%;
    background: linear-gradient(180deg, var(--medical-primary, #0f477c), var(--medical-accent, #23a2e1));
    border-radius: 3px;
}

.page-content h4 {
    color: var(--text-primary, #1a202c);
    font-weight: 600;
    font-size: 1.3rem;
    margin-top: 2rem;
    margin-bottom: 1rem;
}

@media (max-width: 992px) {
    .page-section,
    .content-section {
        padding: 60px 0;
    }
    
    .section-title {
        font-size: 1.9rem;
    }
    
    .content-section::before {
        top: 20px;
        right: 20px;
        width: 50px;
        height: 50px;
        font-size: 1.5rem;
    }
    
    .quick-nav {
        display: none;
    }
}

@media (max-width: 768px) {
    .page-section,
    .content-section {
        padding: 50px 0;
    }
    
    .section-title {
        font-size: 1.7rem;
    }
    
    .page-content {
        font-size: 1rem;
    }
    
    .content-section::before {
        display: none;
    }
    
    .page-content ul li,
    .page-content ol li {
        padding: 12px 12px 12px 45px;
    }
    
    .back-to-top {
        bottom: 20px;
        right: 20px;
        width: 45px;
        height: 45px;
        font-size: 1rem;
    }
}
</style>

<?php
// Add page-hero CSS
$additional_css = '<link rel="stylesheet" href="' . asset('css/page-hero.css') . '?v=' . time() . '">';

// Determine badge based on page type or slug
$badge_text = 'Information';
$badge_icon = 'fas fa-info-circle';

$slug = strtolower($page['slug'] ?? '');
if (strpos($slug, 'about') !== false) {
    $badge_text = 'About Us';
    $badge_icon = 'fas fa-hospital';
} elseif (strpos($slug, 'contact') !== false) {
    $badge_text = 'Contact';
    $badge_icon = 'fas fa-phone-alt';
} elseif (strpos($slug, 'career') !== false || strpos($slug, 'job') !== false) {
    $badge_text = 'Careers';
    $badge_icon = 'fas fa-briefcase';
} elseif (strpos($slug, 'news') !== false || strpos($slug, 'blog') !== false) {
    $badge_text = 'News & Updates';
    $badge_icon = 'fas fa-newspaper';
} elseif (strpos($slug, 'gallery') !== false) {
    $badge_text = 'Gallery';
    $badge_icon = 'fas fa-images';
} elseif (strpos($slug, 'patient-rights') !== false) {
    $badge_text = 'Patient Information';
    $badge_icon = 'fas fa-user-shield';
} elseif (strpos($slug, 'faq') !== false) {
    $badge_text = 'FAQ';
    $badge_icon = 'fas fa-question-circle';
}

// Render Hero
renderPageHero([
    'title' => $page['title'] ?? 'Page',
    'badge' => $badge_text,
    'badge_icon' => $badge_icon,
    'cover_image' => $page['cover_image'] ?? null,
    'breadcrumb' => [
        ['title' => 'Home', 'url' => '/', 'icon' => 'fas fa-home'],
        ['title' => $page['title'] ?? 'Page']
    ]
]);
?>

<!-- Main Content Section -->
<?php 
$main_content = $page_content['main_content'] ?? $page['content'] ?? '';
if (!empty($main_content) || !empty($page['featured_image'])): 
?>
<section class="page-section">
    <div class="container">
        <div class="row align-items-start">
            <?php if (!empty($page['featured_image'])): ?>
            <div class="col-lg-5 mb-4 mb-lg-0">
                <div class="section-image">
                    <img src="<?php echo asset($page['featured_image']); ?>" alt="<?php echo htmlspecialchars($page['title']); ?>">
                </div>
            </div>
            <div class="col-lg-7">
            <?php else: ?>
            <div class="col-lg-12">
            <?php endif; ?>
                <?php if (!empty($main_content)): ?>
                <div class="page-content">
                    <?php 
                    // Check if content contains HTML tags
                    if (strip_tags($main_content) != $main_content) {
                        // Content has HTML, render it directly
                        echo $main_content;
                    } else {
                        // Plain text, use nl2br and escape
                        echo nl2br(htmlspecialchars($main_content));
                    }
                    ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Dynamic Content Sections -->
<?php 
$section_titles = getPageVal($page_content, 'section_titles', []);
$section_descriptions = getPageVal($page_content, 'section_descriptions', []);
$section_images = getPageVal($page_content, 'section_images', []);

if (!empty($section_titles) && is_array($section_titles)):
    foreach ($section_titles as $index => $title):
        if (empty($title)) continue;
        $description = $section_descriptions[$index] ?? '';
        $image = $section_images[$index] ?? '';
        $is_even = $index % 2 === 0;
        $section_id = 'section-' . ($index + 1);
?>
<section class="content-section" id="<?php echo $section_id; ?>">
    <div class="container">
        <div class="row align-items-center <?php echo !$is_even ? 'flex-row-reverse' : ''; ?>">
            <?php if (!empty($image)): ?>
            <div class="col-lg-5 mb-4 mb-lg-0">
                <div class="section-image">
                    <img src="<?php echo asset($image); ?>" alt="<?php echo htmlspecialchars($title); ?>">
                </div>
            </div>
            <div class="col-lg-7">
            <?php else: ?>
            <div class="col-lg-12">
            <?php endif; ?>
                <h2 class="section-title"><?php echo htmlspecialchars($title); ?></h2>
                <div class="page-content">
                    <?php 
                    // Check if content contains HTML tags
                    if (strip_tags($description) != $description) {
                        // Content has HTML, render it directly
                        echo $description;
                    } else {
                        // Plain text, use nl2br and escape
                        echo nl2br(htmlspecialchars($description));
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php 
    endforeach;
endif;
?>

<!-- Quick Navigation -->
<?php if (!empty($section_titles) && is_array($section_titles) && count($section_titles) > 2): ?>
<div class="quick-nav" id="quickNav">
    <div class="quick-nav-header">Quick Navigation</div>
    <?php foreach ($section_titles as $index => $title):
        if (empty($title)) continue;
        $section_id = 'section-' . ($index + 1);
    ?>
    <a href="#<?php echo $section_id; ?>" class="quick-nav-item" data-section="<?php echo $section_id; ?>">
        <?php echo htmlspecialchars($title); ?>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Back to Top Button -->
<button class="back-to-top" id="backToTop" aria-label="Back to top">
    <i class="fas fa-arrow-up"></i>
</button>

<script>
// Quick Navigation Functionality
document.addEventListener('DOMContentLoaded', function() {
    const quickNav = document.getElementById('quickNav');
    const backToTop = document.getElementById('backToTop');
    const sections = [];
    
    // Build sections array
    <?php if (!empty($section_titles) && is_array($section_titles)): ?>
    <?php foreach ($section_titles as $index => $title):
        if (empty($title)) continue;
    ?>
    sections.push({
        id: 'section-<?php echo $index + 1; ?>',
        element: null
    });
    <?php endforeach; ?>
    <?php endif; ?>
    
    // Get section elements
    sections.forEach(section => {
        section.element = document.getElementById(section.id);
    });
    
    // Show/hide quick nav and back to top on scroll
    let lastScrollTop = 0;
    window.addEventListener('scroll', function() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        
        // Show/hide back to top button
        if (scrollTop > 300) {
            backToTop.classList.add('visible');
        } else {
            backToTop.classList.remove('visible');
        }
        
        // Update active section in quick nav
        if (quickNav) {
            let currentSection = '';
            sections.forEach(section => {
                if (section.element) {
                    const rect = section.element.getBoundingClientRect();
                    if (rect.top <= 150 && rect.bottom >= 150) {
                        currentSection = section.id;
                    }
                }
            });
            
            // Update active state
            const navItems = quickNav.querySelectorAll('.quick-nav-item');
            navItems.forEach(item => {
                if (item.getAttribute('data-section') === currentSection) {
                    item.classList.add('active');
                } else {
                    item.classList.remove('active');
                }
            });
        }
        
        lastScrollTop = scrollTop;
    });
    
    // Back to top click
    if (backToTop) {
        backToTop.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
    
    // Quick nav click
    if (quickNav) {
        const navItems = quickNav.querySelectorAll('.quick-nav-item');
        navItems.forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href').substring(1);
                const targetElement = document.getElementById(targetId);
                if (targetElement) {
                    const offsetTop = targetElement.offsetTop - 100;
                    window.scrollTo({
                        top: offsetTop,
                        behavior: 'smooth'
                    });
                }
            });
        });
    }
});
</script>

<?php renderFooter(); ?>
