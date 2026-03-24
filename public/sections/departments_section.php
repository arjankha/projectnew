<?php
/**
 * Departments Section - Horizontal Scroll Cards (Full Width)
 * Displays departments from website_pages where page_type = 'department'
 */

// Get theme colors
try {
    $theme_colors = getThemeColors();
    $primary_color = $theme_colors['primary_color'] ?? '#23458b';
    $secondary_color = $theme_colors['secondary_color'] ?? '#ca2027';
    $accent_color = $theme_colors['accent_color'] ?? '#23a2e1';
} catch (Exception $e) {
    $primary_color = '#23458b';
    $secondary_color = '#ca2027';
    $accent_color = '#23a2e1';
}

// Get departments from database
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("
        SELECT id, title, slug, excerpt, content, featured_image, seo_description
        FROM website_pages 
        WHERE page_type = 'department' AND status = 'active'
        ORDER BY sort_order ASC, title ASC
    ");
    $stmt->execute();
    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $departments = [];
}

// Skip if no departments
if (empty($departments)) {
    return;
}

// Department icons mapping
$dept_icons = [
    'general-medicine' => 'fa-stethoscope',
    'general-surgery' => 'fa-cut',
    'obstetrics-gynecology-ob-gyn' => 'fa-baby',
    'pediatrics' => 'fa-child',
    'orthopedics' => 'fa-bone',
    'anesthesiology' => 'fa-syringe',
    'emergency-medicine' => 'fa-ambulance',
    'critical-care-icu-hdu' => 'fa-heartbeat',
    'cardiology' => 'fa-heart',
    'neurology' => 'fa-brain',
    'dermatology' => 'fa-allergies',
    'ent' => 'fa-deaf',
    'ophthalmology' => 'fa-eye',
    'urology' => 'fa-kidneys',
    'gastroenterology' => 'fa-stomach',
    'pulmonology' => 'fa-lungs',
    'nephrology' => 'fa-flask',
    'radiology' => 'fa-x-ray',
    'pathology' => 'fa-microscope',
    'psychiatry' => 'fa-brain',
    'dentistry' => 'fa-tooth',
];

function getDeptIconClass($slug, $icons) {
    return $icons[$slug] ?? 'fa-hospital';
}
?>

<style>
/* ===== Departments Section - Horizontal Scroll Cards ===== */
.depts-section {
    padding: 80px 0;
    background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    overflow: hidden;
}

.depts-wrapper {
    max-width: 100%;
}

/* Header */
.depts-header {
    max-width: 1200px;
    margin: 0 auto 40px;
    padding: 0 20px;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 20px;
    flex-wrap: wrap;
}

.depts-header-text {
    flex: 1;
    min-width: 280px;
}

.depts-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(35, 69, 139, 0.1);
    color: <?php echo $primary_color; ?>;
    padding: 8px 18px;
    border-radius: 25px;
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 15px;
}

.depts-header h2 {
    font-size: 2.5rem;
    font-weight: 800;
    color: #1e293b;
    margin: 0 0 10px 0;
}

.depts-header p {
    color: #64748b;
    font-size: 1.05rem;
    margin: 0;
    max-width: 500px;
}

/* Navigation */
.depts-nav {
    display: flex;
    gap: 12px;
}

.depts-nav button {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    border: 2px solid <?php echo $primary_color; ?>;
    background: transparent;
    color: <?php echo $primary_color; ?>;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
}

.depts-nav button:hover {
    background: <?php echo $primary_color; ?>;
    color: white;
}

/* Scroll Container */
.depts-scroll {
    display: flex;
    gap: 24px;
    overflow-x: auto;
    scroll-behavior: smooth;
    padding: 20px 0 30px 20px;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
    -ms-overflow-style: none;
}

.depts-scroll::-webkit-scrollbar {
    display: none;
}

/* Add padding to last card for right edge */
.depts-scroll::after {
    content: '';
    flex: 0 0 20px;
}

/* Department Card */
.dept-card-item {
    flex: 0 0 300px;
    height: 340px;
    border-radius: 24px;
    overflow: hidden;
    position: relative;
    text-decoration: none;
    background: linear-gradient(135deg, <?php echo $primary_color; ?> 0%, #0f172a 100%);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    transition: all 0.4s ease;
}

.dept-card-item:hover {
    transform: translateY(-10px);
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2);
}

.dept-card-bg {
    position: absolute;
    inset: 0;
    opacity: 0.35;
    transition: all 0.5s ease;
}

.dept-card-item:hover .dept-card-bg {
    opacity: 0.5;
    transform: scale(1.1);
}

.dept-card-bg img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.dept-card-body {
    position: relative;
    z-index: 1;
    height: 100%;
    padding: 30px;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    color: white;
}

.dept-card-item h3 {
    font-size: 1.35rem;
    font-weight: 700;
    margin: 0 0 12px 0;
    line-height: 1.3;
    color: white;
}

.dept-view-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.95rem;
    font-weight: 500;
    color: white;
    opacity: 0;
    transform: translateY(15px);
    transition: all 0.4s ease;
}

.dept-card-item:hover .dept-view-link {
    opacity: 1;
    transform: translateY(0);
}

/* View All */
.depts-viewall {
    text-align: center;
    margin-top: 40px;
    padding: 0 20px;
}

.depts-viewall-btn {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: transparent;
    color: <?php echo $primary_color; ?>;
    border: 2px solid <?php echo $primary_color; ?>;
    padding: 15px 35px;
    border-radius: 50px;
    font-size: 1rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
}

.depts-viewall-btn:hover {
    background: <?php echo $primary_color; ?>;
    color: white;
}

/* Responsive */
@media (max-width: 768px) {
    .depts-section {
        padding: 60px 0;
    }
    
    .depts-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .depts-header h2 {
        font-size: 2rem;
    }
    
    .depts-nav {
        margin-top: 20px;
    }
    
    .depts-scroll {
        margin-left: 20px;
    }
    
    .dept-card-item {
        flex: 0 0 260px;
        height: 300px;
    }
}

@media (max-width: 480px) {
    .dept-card-item {
        flex: 0 0 240px;
        height: 280px;
    }
    
    .dept-card-body {
        padding: 25px;
    }
    
    .dept-card-item h3 {
        font-size: 1.2rem;
    }
}
</style>

<section class="depts-section" id="departments">
    <div class="depts-wrapper">
        <!-- Header -->
        <div class="depts-header">
            <div class="depts-header-text">
                <span class="depts-label">
                    <i class="fas fa-hospital-alt"></i>
                    Medical Specialties
                </span>
                <h2>Our Departments</h2>
                <p>Expert care across all medical specializations with dedicated teams of specialists</p>
            </div>
            <div class="depts-nav">
                <button type="button" id="deptPrevBtn" aria-label="Previous">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button type="button" id="deptNextBtn" aria-label="Next">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
        
        <!-- Scrollable Cards -->
        <div class="depts-scroll" id="deptsScroll">
            <?php foreach ($departments as $dept): ?>
            <a href="<?php echo url($dept['slug']); ?>" class="dept-card-item">
                <div class="dept-card-bg">
                    <?php if (!empty($dept['featured_image'])): ?>
                    <img src="<?php echo asset($dept['featured_image']); ?>" alt="<?php echo htmlspecialchars($dept['title']); ?>">
                    <?php endif; ?>
                </div>
                <div class="dept-card-body">
                    <h3><?php echo htmlspecialchars($dept['title']); ?></h3>
                    <span class="dept-view-link">View Department →</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        
        <!-- View All -->
        <div class="depts-viewall">
            <a href="<?php echo url('departments'); ?>" class="depts-viewall-btn">
                View All Departments
            </a>
        </div>
    </div>
</section>

<script>
(function() {
    // Wait for DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDeptScroll);
    } else {
        initDeptScroll();
    }
    
    function initDeptScroll() {
        var scrollContainer = document.getElementById('deptsScroll');
        var prevBtn = document.getElementById('deptPrevBtn');
        var nextBtn = document.getElementById('deptNextBtn');
        
        if (!scrollContainer || !prevBtn || !nextBtn) return;
        
        var scrollAmount = 324; // card width + gap
        var autoSlideInterval = null;
        var autoSlideDelay = 3000; // 3 seconds between slides
        
        // Manual navigation
        prevBtn.addEventListener('click', function() {
            scrollContainer.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
            resetAutoSlide();
        });
        
        nextBtn.addEventListener('click', function() {
            scrollContainer.scrollBy({ left: scrollAmount, behavior: 'smooth' });
            resetAutoSlide();
        });
        
        // Auto-slide function
        function autoSlide() {
            var maxScroll = scrollContainer.scrollWidth - scrollContainer.clientWidth;
            
            // If at end, scroll back to start
            if (scrollContainer.scrollLeft >= maxScroll - 10) {
                scrollContainer.scrollTo({ left: 0, behavior: 'smooth' });
            } else {
                scrollContainer.scrollBy({ left: scrollAmount, behavior: 'smooth' });
            }
        }
        
        // Start auto-slide
        function startAutoSlide() {
            if (!autoSlideInterval) {
                autoSlideInterval = setInterval(autoSlide, autoSlideDelay);
            }
        }
        
        // Stop auto-slide
        function stopAutoSlide() {
            if (autoSlideInterval) {
                clearInterval(autoSlideInterval);
                autoSlideInterval = null;
            }
        }
        
        // Reset auto-slide (after manual interaction)
        function resetAutoSlide() {
            stopAutoSlide();
            startAutoSlide();
        }
        
        // Pause on hover
        scrollContainer.addEventListener('mouseenter', stopAutoSlide);
        scrollContainer.addEventListener('mouseleave', startAutoSlide);
        
        // Pause on button hover too
        prevBtn.addEventListener('mouseenter', stopAutoSlide);
        prevBtn.addEventListener('mouseleave', startAutoSlide);
        nextBtn.addEventListener('mouseenter', stopAutoSlide);
        nextBtn.addEventListener('mouseleave', startAutoSlide);
        
        // Start auto-slide on load
        startAutoSlide();
    }
})();
</script>
