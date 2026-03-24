<?php
/**
 * Academics Landing Page - Medical College
 * Fully database-driven with dynamic content and system colors
 * Version: 3.0 - Using centralized college layout
 */

// Include centralized college setup (handles all college settings, helpers, etc.)
include_once __DIR__ . '/../includes/college-initial.php';

// Page specific variables
$current_page = 'academics';

// Get SEO data from database
$page_seo = generatePageSEO('academics');
$page_title = $page_seo['title'] ?: 'Academics - ' . $college['name'];
$page_description = $page_seo['description'] ?: 'Explore our comprehensive medical education programs including MBBS, Nursing, Physiotherapy, and more.';
$page_keywords = $page_seo['keywords'] ?: 'medical college, MBBS, nursing, healthcare education, medical programs';
$canonical_url = $page_seo['canonical_url'];
$og_title = $page_seo['og_title'];
$og_description = $page_seo['og_description'];
$og_image = $page_seo['og_image'];
$robots_meta = $page_seo['robots_meta'];

// Get theme colors from database
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#1b3062';
$secondary_color = $theme_colors['secondary_color'] ?? '#1b3062';
$accent_color = $theme_colors['accent_color'] ?? '#1b3164';

try {
    $pdo = getDatabaseConnection();
    
    // Get academic programs
    $stmt = $pdo->prepare("
        SELECT id, program_code, program_name, program_type, duration_years, 
               department, description, status
        FROM academic_programs 
        WHERE status = 'active' AND is_active = 1
        ORDER BY 
            CASE program_type 
                WHEN 'undergraduate' THEN 1 
                WHEN 'postgraduate' THEN 2 
                WHEN 'diploma' THEN 3
                WHEN 'certificate' THEN 4
                ELSE 5 
            END,
            program_name ASC
    ");
    $stmt->execute();
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group programs by type
    $grouped_programs = [];
    foreach ($programs as $program) {
        $type = $program['program_type'] ?? 'other';
        if (!isset($grouped_programs[$type])) {
            $grouped_programs[$type] = [];
        }
        $grouped_programs[$type][] = $program;
    }
    
    // Get clinical departments for display
    $stmt_dept = $pdo->prepare("
        SELECT id, name, short_name, is_clinical, is_ward 
        FROM departments 
        WHERE type = 'department' AND status = 'active' 
        ORDER BY 
            CASE WHEN is_clinical = 1 THEN 1 ELSE 2 END,
            name ASC
        LIMIT 24
    ");
    $stmt_dept->execute();
    $db_departments_data = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
    
    // Use centralized college settings (already loaded by college-initial.php)
    $college_name = $college['name'];
    $college_tagline = $college['tagline'];
    $hospital_name = getSystemSetting('hospital_name', null, 'Teaching Hospital');
    
    // Site config uses college settings
    $site_config = [
        'phone' => $college['phone'],
        'email' => $college['email'],
        'address' => $college['address'],
        'social_facebook' => $college['facebook'] ?: getSystemSetting('social_facebook', 'social', ''),
        'social_twitter' => getSystemSetting('social_twitter', 'social', ''),
        'social_instagram' => $college['instagram'] ?: getSystemSetting('social_instagram', 'social', ''),
        'social_linkedin' => getSystemSetting('social_linkedin', 'social', ''),
        'social_youtube' => $college['youtube'] ?: getSystemSetting('social_youtube', 'social', ''),
    ];
    
} catch (Exception $e) {
    error_log("Academics page error: " . $e->getMessage());
    $programs = [];
    $grouped_programs = [];
    $db_departments_data = [];
}

// Section content - can be managed from CMS
$section_content = [
    'hero_title' => 'Shape the Future of Healthcare',
    'hero_description' => 'Join our world-class medical education programs and become a leader in healthcare. Our comprehensive curriculum combines rigorous academics with hands-on clinical experience.',
    'hero_image' => ''
];

// Define getAcademicsContent globally so all sections can use it
if (!function_exists('getAcademicsContent')) {
    function getAcademicsContent($identifier, $default = '') {
        global $pdo;
        static $cache = [];
        if (!isset($cache[$identifier])) {
            try {
                $db = $pdo ?: getDatabaseConnection();
                $stmt = $db->prepare("SELECT content FROM website_content_sections WHERE identifier = ? AND status = 'active'");
                $stmt->execute([$identifier]);
                $result = $stmt->fetch();
                $cache[$identifier] = $result ? $result['content'] : $default;
            } catch (Exception $e) {
                $cache[$identifier] = $default;
            }
        }
        return $cache[$identifier] ?: $default;
    }
}

// Start college layout (outputs HTML head and header)
startCollegeLayout();

// ============================================
// ENHANCED ACADEMICS LANDING PAGE SECTIONS
// Reordered for optimal medical college landing page flow
// ============================================

// 1. Admission Notice Banner (urgent, sticky at top)
include __DIR__ . '/../sections/academics/admission-notice.php';

// 2. Hero Section - College name prominent, DB-driven stats, no placeholder video
include __DIR__ . '/../sections/academics/hero.php';

// 3. Welcome/About Section - Introduction with image collage
include __DIR__ . '/../sections/academics/welcome.php';

// 4. Dean/Principal's Message - Builds credibility
include __DIR__ . '/../sections/academics/deans-message.php';

// 5. Programs Section - Database-driven program cards with tabs
include __DIR__ . '/../sections/academics/programs.php';

// 6. Features Section - Why choose us with 6 cards
include __DIR__ . '/../sections/academics/features.php';

// 7. Campus Facilities Section - Modern infrastructure showcase
include __DIR__ . '/../sections/academics/facilities.php';

// 8. Statistics Section - Animated counters (DB-driven)
include __DIR__ . '/../sections/academics/stats.php';

// 9. Placements & Career Outcomes - Where alumni work
include __DIR__ . '/../sections/academics/placements.php';

// 10. Testimonials Section - Alumni success stories carousel
include __DIR__ . '/../sections/academics/testimonials.php';

// 11. Notice Board & Downloads - Notices, circulars, prospectus
include __DIR__ . '/../sections/academics/notice-board.php';

// 12. News & Events Section - Latest updates with sidebar
include __DIR__ . '/../sections/academics/news-events.php';

// 13. Affiliations Section - Accreditations and partners
include __DIR__ . '/../sections/academics/affiliations.php';

// 14. FAQ Section - Common questions accordion
include __DIR__ . '/../sections/academics/faq.php';

// 15. Admission CTA Section - Final call to action
include __DIR__ . '/../sections/academics/admission-cta.php';

// 16. Floating Quick Enquiry Form - Lead capture
include __DIR__ . '/../sections/academics/enquiry-form.php';

// End college layout (outputs footer and closing tags)
endCollegeLayout();
?>
