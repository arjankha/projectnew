<?php
/**
 * Service Page Template
 * Displays service pages with hero, sections, and subservices
 */

// Ensure we have page data
if (empty($page)) {
    http_response_code(404);
    include '404.php';
    exit;
}

// Get page content from database
$page_content = [];
$service_data = [];

if (isset($page['id'])) {
    try {
        $pdo = getDatabaseConnection();
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT field_name, field_value, field_type FROM page_contents WHERE page_id = ?");
            $stmt->execute([$page['id']]);
            $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($fields as $field) {
                if ($field['field_type'] === 'json') {
                    $service_data[$field['field_name']] = json_decode($field['field_value'], true) ?? [];
                } else {
                    $service_data[$field['field_name']] = $field['field_value'];
                }
            }
        }
    } catch (Exception $e) {
        error_log("Service page error: " . $e->getMessage());
    }
}

// Helper function
function getServiceVal($data, $key, $default = '') {
    return $data[$key] ?? $default;
}

// Set page variables for SEO
$current_page = $page['slug'] ?? 'service';
$hospital_name = getSetting('hospital_name', 'Hospital');

// Use SEO fields from website_pages if available, otherwise fallback to content
$page_title = !empty($page['seo_title']) ? $page['seo_title'] : 
    ((getServiceVal($service_data, 'service_name') ?: $page['title'] ?? 'Service') . ' | ' . $hospital_name);
$page_description = !empty($page['seo_description']) ? $page['seo_description'] : 
    (!empty($service_data['service_description']) ? substr(strip_tags($service_data['service_description']), 0, 160) : 'Professional medical services');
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

<!-- Service Page Styles -->
<style>
/* Hero styles - Uses system theme colors from modern-theme.php */
.hero-parallax {
    position: relative;
    min-height: 380px;
    background-attachment: fixed;
    background-size: cover;
    background-position: center;
    display: flex;
    align-items: center;
    padding: 100px 0 60px;
    background-color: var(--medical-primary, #0f477c);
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

/* ========================================
   About Section - Design 1 Classic Style
   ======================================== */
.about-section {
    padding: 80px 0;
}

.about-section .section-image {
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
}

.about-section .section-image img {
    width: 100%;
    height: auto;
}

.about-section .section-title {
    font-size: 2rem;
    font-weight: 700;
    color: #1a1a2e;
    margin-bottom: 20px;
    position: relative;
    padding-bottom: 15px;
}

.about-section .section-title::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 60px;
    height: 4px;
    background: linear-gradient(90deg, #0f477c, #23a2e1);
    border-radius: 2px;
}

.about-section .about-description {
    font-size: 1.1rem;
    line-height: 1.8;
    color: #4a5568;
}

/* ========================================
   Key Information - Vertical Tabs Design
   ======================================== */
.key-info-section {
    padding: 80px 0;
    background: #f8f9fa;
}

/* Vertical Tabs Layout */
.vertical-tabs-container {
    background: white;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 15px 50px rgba(0,0,0,0.1);
}

.tabs-wrapper {
    display: flex;
    min-height: 600px;
}

/* Sidebar Navigation */
.tabs-sidebar {
    width: 320px;
    background: linear-gradient(180deg, #0F477C 0%, #1e5a9e 100%);
    padding: 30px 0;
    border-radius: 24px 0 0 24px;
}

.tabs-sidebar h3 {
    color: white;
    font-size: 1.3rem;
    font-weight: 800;
    padding: 0 30px 20px;
    margin-bottom: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.15);
}

.vertical-tab-btn {
    display: flex;
    align-items: center;
    gap: 15px;
    width: 100%;
    padding: 18px 30px;
    background: transparent;
    border: none;
    color: rgba(255,255,255,0.7);
    font-size: 0.95rem;
    font-weight: 600;
    text-align: left;
    cursor: pointer;
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}

.vertical-tab-btn:hover {
    background: rgba(255,255,255,0.05);
    color: white;
}

.vertical-tab-btn.active {
    background: rgba(255,255,255,0.1);
    color: white;
    border-left-color: #23a2e1;
}

.vertical-tab-btn i {
    width: 24px;
    font-size: 1.2rem;
    text-align: center;
}

/* Content Area */
.tabs-content-area {
    flex: 1;
    padding: 50px;
    background: white;
}

.vertical-tab-content {
    display: none;
    animation: slideIn 0.4s ease;
}

.vertical-tab-content.active {
    display: block;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.content-header {
    display: flex;
    align-items: start;
    gap: 25px;
    margin-bottom: 35px;
}

.content-icon {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, #0F477C, #23a2e1);
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 2rem;
    flex-shrink: 0;
}

.content-title-group h3 {
    font-size: 2rem;
    font-weight: 800;
    color: #1a1a1a;
    margin-bottom: 10px;
}

.content-badge {
    display: inline-block;
    background: #e0f2fe;
    color: #0369a1;
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
}

.content-image {
    width: 100%;
    height: 300px;
    border-radius: 16px;
    overflow: hidden;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.content-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.content-description {
    font-size: 1.1rem;
    line-height: 1.9;
    color: #555;
    margin-bottom: 30px;
}

.content-features {
    background: #f8f9fa;
    border-radius: 16px;
    padding: 30px;
}

.content-features h4 {
    font-size: 1.2rem;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 20px;
}

.feature-list {
    display: grid;
    gap: 15px;
}

.feature-item {
    display: flex;
    align-items: start;
    gap: 12px;
}

.feature-item i {
    color: #0F477C;
    font-size: 1.1rem;
    margin-top: 3px;
}

.feature-item span {
    font-size: 1rem;
    color: #555;
    line-height: 1.6;
}

@media (max-width: 992px) {
    .tabs-wrapper {
        flex-direction: column;
    }
    
    .tabs-sidebar {
        width: 100%;
        border-radius: 24px 24px 0 0;
    }
    
    .vertical-tab-btn {
        border-left: none;
        border-bottom: 3px solid transparent;
    }
    
    .vertical-tab-btn.active {
        border-left: none;
        border-bottom-color: #23a2e1;
    }
    
    .tabs-content-area {
        padding: 30px;
    }
}

/* ========================================
   Our Services - Design 1 Grid Cards
   ======================================== */
.services-grid-section {
    padding: 80px 0;
    background: #f8f9fa;
}

.services-grid-section .section-header {
    text-align: center;
    margin-bottom: 50px;
}

.services-grid-section .section-title {
    font-size: 2rem;
    font-weight: 700;
    color: #1a1a2e;
    display: inline-block;
    position: relative;
    padding-bottom: 15px;
}

.services-grid-section .section-title::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 4px;
    background: linear-gradient(90deg, #0f477c, #23a2e1);
    border-radius: 2px;
}

.service-card {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
    height: 100%;
}

.service-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.12);
}

.service-card-image {
    height: 180px;
    overflow: hidden;
    background: linear-gradient(135deg, #0f477c, #23a2e1);
    display: flex;
    align-items: center;
    justify-content: center;
}

.service-card-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.service-card-image .no-image-icon {
    font-size: 3rem;
    color: rgba(255,255,255,0.5);
}

.service-card-body {
    padding: 24px;
}

.service-card-title {
    font-size: 1.15rem;
    font-weight: 600;
    color: #1a1a2e;
    margin-bottom: 10px;
}

.service-card-text {
    color: #6c757d;
    font-size: 0.95rem;
    line-height: 1.6;
}

/* ========================================
   FAQ Section Styles
   ======================================== */
.faq-section {
    padding: 80px 0;
    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
}

.faq-section .section-header {
    text-align: center;
    margin-bottom: 50px;
}

.faq-section .section-title {
    font-size: 2.2rem;
    font-weight: 700;
    color: #1a1a2e;
    margin-bottom: 15px;
}

.faq-section .section-subtitle {
    color: #64748b;
    font-size: 1.1rem;
    max-width: 600px;
    margin: 0 auto;
}

.faq-accordion {
    max-width: 900px;
    margin: 0 auto;
}

.faq-item {
    background: white;
    border-radius: 12px;
    margin-bottom: 16px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    overflow: hidden;
}

.faq-question {
    padding: 20px 25px;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 600;
    color: #1a1a2e;
    transition: all 0.3s ease;
}

.faq-question:hover {
    background: #f8fafc;
}

.faq-question i {
    color: #0f477c;
    transition: transform 0.3s ease;
}

.faq-item.active .faq-question i {
    transform: rotate(180deg);
}

.faq-answer {
    padding: 0 25px 20px;
    color: #64748b;
    line-height: 1.7;
    display: none;
}

.faq-item.active .faq-answer {
    display: block;
}
</style>

<?php
// Render Hero
renderPageHero([
    'title' => getServiceVal($service_data, 'service_name') ?: $page['title'] ?? 'Service',
    'badge' => 'Medical Service',
    'badge_icon' => 'fas fa-stethoscope',
    'cover_image' => $page['cover_image'] ?? null,
    'breadcrumb' => [
        ['title' => 'Home', 'url' => '/', 'icon' => 'fas fa-home'],
        ['title' => 'Services', 'url' => '/services'],
        ['title' => getServiceVal($service_data, 'service_name') ?: $page['title'] ?? 'Service']
    ]
]);
?>

<!-- About Service Section - Design 1 Classic Style -->
<?php if (!empty($service_data['service_description'])): ?>
<section class="about-section">
    <div class="container">
        <div class="row align-items-center">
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
                <h2 class="section-title">About <?php echo htmlspecialchars(getServiceVal($service_data, 'service_name') ?: $page['title']); ?></h2>
                <p class="about-description"><?php echo nl2br(htmlspecialchars($service_data['service_description'])); ?></p>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Key Information Section - Vertical Tabs Design -->
<?php 
$section_titles = getServiceVal($service_data, 'section_titles', []);
$section_descriptions = getServiceVal($service_data, 'section_descriptions', []);
$section_images = getServiceVal($service_data, 'section_images', []);

if (!empty($section_titles) && is_array($section_titles)):
    // Check if there's at least one non-empty title
    $has_content = false;
    foreach ($section_titles as $title) {
        if (!empty($title)) {
            $has_content = true;
            break;
        }
    }
    
    if ($has_content):
?>
<section class="key-info-section">
    <div class="container">
        <div class="vertical-tabs-container">
            <div class="tabs-wrapper">
                <!-- Sidebar Navigation -->
                <div class="tabs-sidebar">
                    <h3>Key Information</h3>
                    <?php foreach ($section_titles as $index => $title):
                        if (empty($title)) continue;
                    ?>
                    <button class="vertical-tab-btn <?php echo $index === 0 ? 'active' : ''; ?>" 
                            onclick="switchVerticalTab(<?php echo $index; ?>)">
                        <span><?php echo htmlspecialchars($title); ?></span>
                    </button>
                    <?php endforeach; ?>
                </div>
                
                <!-- Content Area -->
                <div class="tabs-content-area">
                    <?php foreach ($section_titles as $index => $title):
                        if (empty($title)) continue;
                        $description = $section_descriptions[$index] ?? '';
                        $image = $section_images[$index] ?? '';
                    ?>
                    <div class="vertical-tab-content <?php echo $index === 0 ? 'active' : ''; ?>" id="vtab-<?php echo $index; ?>">
                        <div class="content-header">
                            <h3><?php echo htmlspecialchars($title); ?></h3>
                        </div>
                        
                        <?php if (!empty($image)): ?>
                        <div class="content-image">
                            <img src="<?php echo asset($image); ?>" alt="<?php echo htmlspecialchars($title); ?>">
                        </div>
                        <?php endif; ?>
                        
                        <p class="content-description"><?php echo nl2br(htmlspecialchars($description)); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function switchVerticalTab(tabIndex) {
    // Hide all content
    document.querySelectorAll('.vertical-tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    // Remove active from all buttons
    document.querySelectorAll('.vertical-tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected content
    document.getElementById('vtab-' + tabIndex).classList.add('active');
    
    // Activate button
    document.querySelectorAll('.vertical-tab-btn')[tabIndex].classList.add('active');
}
</script>
<?php 
    endif;
endif;
?>

<!-- Our Services Grid - Design 1 Classic Cards -->
<?php 
$subservice_names = getServiceVal($service_data, 'subservice_names', []);
$subservice_descriptions = getServiceVal($service_data, 'subservice_descriptions', []);
$subservice_images = getServiceVal($service_data, 'subservice_images', []);

if (!empty($subservice_names) && is_array($subservice_names)):
    // Check if there's at least one non-empty name
    $has_services = false;
    foreach ($subservice_names as $name) {
        if (!empty($name)) {
            $has_services = true;
            break;
        }
    }
    
    if ($has_services):
?>
<section class="services-grid-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Our Services</h2>
        </div>
        
        <div class="row g-4">
            <?php foreach ($subservice_names as $index => $name): 
                if (empty($name)) continue;
                $description = $subservice_descriptions[$index] ?? '';
                $image = $subservice_images[$index] ?? '';
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="service-card">
                    <div class="service-card-image">
                        <?php if (!empty($image)): ?>
                            <img src="<?php echo asset($image); ?>" alt="<?php echo htmlspecialchars($name); ?>">
                        <?php else: ?>
                            <i class="fas fa-hand-holding-medical no-image-icon"></i>
                        <?php endif; ?>
                    </div>
                    <div class="service-card-body">
                        <h5 class="service-card-title"><?php echo htmlspecialchars($name); ?></h5>
                        <?php if (!empty($description)): ?>
                        <p class="service-card-text"><?php echo htmlspecialchars($description); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php 
    endif;
endif;
?>

<!-- FAQ Section -->
<?php 
$faq_questions = getServiceVal($service_data, 'faq_questions', []);
$faq_answers = getServiceVal($service_data, 'faq_answers', []);
$faq_subtitle = getServiceVal($service_data, 'faq_subtitle', '');

if (!empty($faq_questions) && is_array($faq_questions)):
    // Check if there's at least one non-empty question
    $has_faqs = false;
    foreach ($faq_questions as $question) {
        if (!empty($question)) {
            $has_faqs = true;
            break;
        }
    }
    
    if ($has_faqs):
?>
<section class="faq-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Frequently Asked Questions</h2>
            <?php if (!empty($faq_subtitle)): ?>
            <p class="section-subtitle"><?php echo htmlspecialchars($faq_subtitle); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="faq-accordion">
            <?php foreach ($faq_questions as $index => $question): 
                if (empty($question)) continue;
                $answer = $faq_answers[$index] ?? '';
            ?>
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span><?php echo htmlspecialchars($question); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <?php echo nl2br(htmlspecialchars($answer)); ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
function toggleFaq(element) {
    const faqItem = element.parentElement;
    faqItem.classList.toggle('active');
}
</script>
<?php 
    endif;
endif;
?>

<?php renderFooter(); ?>
