<?php
// Ensure we have page data and render header with system theme
if (empty($page)) {
    http_response_code(404);
    include '404.php';
    exit;
}

// Get page content from database first to build proper title
$page_content = [];
$services = [];
$conditions = [];
$faqs = [];

if (isset($page['id'])) {
    try {
        $pdo = getDatabaseConnection();
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT field_name, field_value FROM page_contents WHERE page_id = ?");
            $stmt->execute([$page['id']]);
            $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($fields as $field) {
                $page_content[$field['field_name']] = $field['field_value'];
            }
        }
    } catch (Exception $e) {
        error_log("Department page error: " . $e->getMessage());
    }
}

// Set page variables for SEO BEFORE rendering header
$current_page = $page['slug'] ?? 'department';
$hospital_name = getSetting('hospital_name', 'MediQ BNH Hospital');

// Use SEO fields from website_pages if available, otherwise fallback to content
$page_title = !empty($page['seo_title']) ? $page['seo_title'] : 
    (($page_content['dept_name'] ?? $page['title'] ?? 'Department') . ' | ' . $hospital_name);
$page_description = !empty($page['seo_description']) ? $page['seo_description'] : 
    (!empty($page_content['dept_description']) ? substr(strip_tags($page_content['dept_description']), 0, 160) : 'Professional medical services and healthcare');
$page_keywords = $page['seo_keywords'] ?? '';

// Set page image for social sharing (use featured_image or fallback to site logo)
$page_image = !empty($page['featured_image']) ? $page['featured_image'] : getSetting('hospital_logo', '');

// Content freshness
$page_updated_at = $page['updated_at'] ?? date('Y-m-d H:i:s');

// Add department CSS to additional styles
$additional_css = '<link rel="stylesheet" href="' . asset('css/department.css') . '?v=' . time() . '">';

// Render header with system theme
renderHeader();

// Parse services with images (supports both JSON and legacy comma-separated format)
if (!empty($page_content['service_names'])) {
    // Try JSON decode first, fall back to comma-separated for legacy data
    $service_names = json_decode($page_content['service_names'], true);
    if ($service_names === null) {
        // Legacy format: comma-separated
        $service_names = array_filter(array_map('trim', explode(',', $page_content['service_names'])));
    }
    
    $service_descriptions = json_decode($page_content['service_descriptions'] ?? '[]', true);
    if ($service_descriptions === null) {
        $service_descriptions = array_filter(array_map('trim', explode(',', $page_content['service_descriptions'] ?? '')));
    }
    
    $service_images = json_decode($page_content['service_images'] ?? '[]', true);
    if ($service_images === null) {
        $service_images = array_filter(array_map('trim', explode(',', $page_content['service_images'] ?? '')));
    }
    
    foreach ($service_names as $index => $name) {
        if (!empty($name)) {
            $services[] = [
                'name' => $name,
                'description' => $service_descriptions[$index] ?? '',
                'image' => $service_images[$index] ?? ''
            ];
        }
    }
}

// Parse conditions - they are line-separated, not comma-separated
if (!empty($page_content['conditions_list'])) {
    $conditions = array_filter(array_map('trim', explode("\n", $page_content['conditions_list'])));
}

// Parse FAQs (supports both JSON and legacy comma-separated format)
if (!empty($page_content['faq_questions'])) {
    // Try JSON decode first, fall back to comma-separated for legacy data
    $faq_names = json_decode($page_content['faq_questions'], true);
    if ($faq_names === null) {
        $faq_names = array_filter(array_map('trim', explode(',', $page_content['faq_questions'])));
    }
    
    $faq_descriptions = json_decode($page_content['faq_answers'] ?? '[]', true);
    if ($faq_descriptions === null) {
        $faq_descriptions = array_filter(array_map('trim', explode(',', $page_content['faq_answers'] ?? '')));
    }
    
    foreach ($faq_names as $index => $question) {
        if (!empty($question)) {
            $faqs[] = [
                'question' => $question,
                'answer' => $faq_descriptions[$index] ?? ''
            ];
        }
    }
}
?>

<!-- Department Page Content -->
<script>
// Add department class to body for specific styling
document.body.classList.add('<?php echo getBodyClasses(); ?>');
</script>

<?php
// Include hero component
include_once __DIR__ . '/../../../includes/components/page_hero.php';

// Render Hero using shared component
renderPageHero([
    'title' => $page_content['dept_name'] ?? $page['title'] ?? 'Department',
    'badge' => 'Medical Department',
    'badge_icon' => 'fas fa-hospital',
    'cover_image' => $page['cover_image'] ?? null,
    'breadcrumb' => [
        ['title' => 'Home', 'url' => '/', 'icon' => 'fas fa-home'],
        ['title' => 'Departments', 'url' => '/departments'],
        ['title' => $page_content['dept_name'] ?? $page['title'] ?? 'Department']
    ]
]);
?>

<!-- About Section with Featured Image -->
<?php if (!empty($page['featured_image']) || !empty($page_content['dept_description']) || !empty($page_content['dept_name'])): ?>
<section class="department-about-section">
    <div class="container">
        <div class="about-content-wrapper">
            <div class="about-text-content">
                <div class="section-header">
                    <h2 class="about-title">About <?php echo htmlspecialchars($page_content['dept_name'] ?? $page['title'] ?? 'Our Department'); ?></h2>
                </div>
                <?php if (!empty($page_content['dept_description'])): ?>
                    <div class="about-description">
                        <p><?php echo nl2br(htmlspecialchars($page_content['dept_description'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <!-- Additional content can be added here -->
                <div class="about-features">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Expert Medical Team</h4>
                            <p>Highly qualified specialists with years of experience</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Patient-Centered Care</h4>
                            <p>Personalized treatment plans for optimal outcomes</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($page['featured_image'])): ?>
            <div class="about-image-content">
                <div class="about-image-wrapper">
                    <img src="<?php echo asset($page['featured_image']); ?>" 
                         alt="<?php echo htmlspecialchars($page['title']); ?> - Department" 
                         class="about-featured-image">
                    <div class="image-overlay-decoration"></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Services Section -->
<?php if (!empty($services)): ?>
<section class="department-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Our Services</h2>
            <p class="section-subtitle"><?php echo htmlspecialchars($page_content['services_subtitle'] ?? 'Comprehensive medical services tailored to your needs with cutting-edge technology and expert care'); ?></p>
        </div>
        
        <div class="services-grid">
            <?php foreach ($services as $index => $service): ?>
                <?php if (!empty($service['name'])): ?>
                <div class="service-card">
                    <?php if (!empty($service['image'])): ?>
                    <div class="service-image" style="background-image: url('<?php echo asset($service['image']); ?>');">
                        <div class="service-overlay"></div>
                        <div class="service-number"><?php echo $index + 1; ?></div>
                    </div>
                    <?php endif; ?>
                    <div class="service-content">
                        <?php if (empty($service['image'])): ?>
                        <div class="service-icon">
                            <i class="fas fa-medical-kit"></i>
                        </div>
                        <?php endif; ?>
                        <h3 class="service-title"><?php echo htmlspecialchars($service['name']); ?></h3>
                        <?php if (!empty($service['description'])): ?>
                            <p class="service-description"><?php echo htmlspecialchars($service['description']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Conditions Section -->
<?php if (!empty($conditions)): ?>
<section class="department-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Conditions We Treat</h2>
            <p class="section-subtitle"><?php echo htmlspecialchars($page_content['conditions_subtitle'] ?? 'Expert care for a wide range of medical conditions with personalized treatment approaches'); ?></p>
        </div>
        
        <div class="conditions-container">
            <!-- Conditions organized in columns -->
            <div class="conditions-columns">
                <div class="conditions-column">
                    <?php 
                    $half = ceil(count($conditions) / 2);
                    for ($i = 0; $i < $half; $i++): 
                        if (isset($conditions[$i]) && !empty($conditions[$i])):
                    ?>
                    <div class="condition-item">
                        <div class="condition-marker"></div>
                        <span class="condition-text"><?php echo htmlspecialchars($conditions[$i]); ?></span>
                    </div>
                    <?php endif; endfor; ?>
                </div>
                
                <div class="conditions-column">
                    <?php 
                    for ($i = $half; $i < count($conditions); $i++): 
                        if (isset($conditions[$i]) && !empty($conditions[$i])):
                    ?>
                    <div class="condition-item">
                        <div class="condition-marker"></div>
                        <span class="condition-text"><?php echo htmlspecialchars($conditions[$i]); ?></span>
                    </div>
                    <?php endif; endfor; ?>
                </div>
            </div>
            
            <!-- Show all button for departments with many conditions -->
            <?php if (count($conditions) > 10): ?>
            <div class="conditions-toggle">
                <button class="toggle-btn" onclick="toggleAllConditions()">
                    <span class="toggle-text">View All Conditions</span>
                    <i class="fas fa-chevron-down toggle-icon"></i>
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
function toggleAllConditions() {
    const toggleBtn = document.querySelector('.toggle-btn');
    const toggleText = document.querySelector('.toggle-text');
    const conditionsContainer = document.querySelector('.conditions-columns');
    
    if (toggleBtn.classList.contains('expanded')) {
        conditionsContainer.style.maxHeight = '600px';
        conditionsContainer.style.overflow = 'hidden';
        toggleText.textContent = 'View All Conditions';
        toggleBtn.classList.remove('expanded');
    } else {
        conditionsContainer.style.maxHeight = 'none';
        conditionsContainer.style.overflow = 'visible';
        toggleText.textContent = 'Show Less';
        toggleBtn.classList.add('expanded');
    }
}

// Initialize collapsed state for departments with many conditions
document.addEventListener('DOMContentLoaded', function() {
    const conditionsContainer = document.querySelector('.conditions-columns');
    const toggleBtn = document.querySelector('.toggle-btn');
    
    if (toggleBtn && conditionsContainer) {
        conditionsContainer.style.maxHeight = '600px';
        conditionsContainer.style.overflow = 'hidden';
    }
});
</script>

<!-- FAQ Section -->
<?php if (!empty($faqs)): ?>
<section class="department-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Frequently Asked Questions</h2>
            <p class="section-subtitle"><?php echo htmlspecialchars($page_content['faq_subtitle'] ?? 'Common questions about our department and services answered by our expert medical team'); ?></p>
        </div>
        
        <div class="faq-container">
            <?php foreach ($faqs as $faq): ?>
                <?php if (!empty($faq['question']) && !empty($faq['answer'])): ?>
                <div class="faq-item">
                    <div class="faq-question">
                        <span><?php echo htmlspecialchars($faq['question']); ?></span>
                        <div class="faq-toggle">+</div>
                    </div>
                    <div class="faq-answer">
                        <p><?php echo htmlspecialchars($faq['answer']); ?></p>
                    </div>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Contact Section -->
<section class="contact-cta">
    <div class="container">
        <div class="cta-content">
            <h2 class="cta-title">Ready to Get Started?</h2>
            <p class="cta-subtitle">Schedule your consultation today and take the first step towards better health with our expert medical team</p>
            
            <div class="cta-buttons">
                <a href="<?php echo url('find-doctors'); ?>" class="cta-btn primary">
                    <span>Book Appointment</span>
                </a>
                <a href="<?php echo url('contact-us'); ?>" class="cta-btn secondary">
                    <span>Contact Us</span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Department FAQ JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add department page class to body
    document.body.classList.add('department-page');
    
    // FAQ functionality
    const faqQuestions = document.querySelectorAll('.faq-question');
    faqQuestions.forEach(question => {
        question.addEventListener('click', function() {
            const faqItem = this.parentElement;
            const isActive = faqItem.classList.contains('active');
            
            // Close all other FAQs
            document.querySelectorAll('.faq-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Toggle current FAQ
            if (!isActive) {
                faqItem.classList.add('active');
            }
        });
    });
});
</script>

<?php
// Render footer
renderFooter();
?>