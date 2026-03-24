<?php
/**
 * Academic Programs Section - Public Website
 * Displays academic programs from database for medical college
 */

// Only include if not already included
if (!function_exists('getDatabaseConnection')) {
    require_once dirname(__DIR__) . '/includes/initial.php';
}

try {
    $pdo = getDatabaseConnection();
    
    // Get academic programs from database
    $stmt = $pdo->prepare("
        SELECT id, program_code, program_name, program_type, duration_years, 
               department, description, status
        FROM academic_programs 
        WHERE status = 'active' AND is_active = 1
        ORDER BY program_type ASC, program_name ASC
    ");
    $stmt->execute();
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group programs by type
    $grouped_programs = [];
    foreach ($programs as $program) {
        $type = $program['program_type'] ?? 'Other';
        if (!isset($grouped_programs[$type])) {
            $grouped_programs[$type] = [];
        }
        $grouped_programs[$type][] = $program;
    }
    
    // Get theme colors
    $theme_colors = getThemeColors();
    $primary_color = $theme_colors['primary_color'] ?? '#23458b';
    $secondary_color = $theme_colors['secondary_color'] ?? '#ca2027';
    $accent_color = $theme_colors['accent_color'] ?? '#1d9315';

} catch (Exception $e) {
    error_log("Academic programs section error: " . $e->getMessage());
    $programs = [];
    $grouped_programs = [];
    $primary_color = '#23458b';
    $secondary_color = '#ca2027';
    $accent_color = '#1d9315';
}

// Program type icons and colors
$program_type_config = [
    'MBBS' => ['icon' => 'fa-user-doctor', 'color' => '#e74c3c'],
    'BDS' => ['icon' => 'fa-tooth', 'color' => '#3498db'],
    'BSc Nursing' => ['icon' => 'fa-heart-pulse', 'color' => '#e91e63'],
    'BPH' => ['icon' => 'fa-shield-virus', 'color' => '#27ae60'],
    'MSc' => ['icon' => 'fa-flask', 'color' => '#9b59b6'],
    'MD' => ['icon' => 'fa-stethoscope', 'color' => '#f39c12'],
    'MS' => ['icon' => 'fa-syringe', 'color' => '#1abc9c'],
    'Certificate' => ['icon' => 'fa-certificate', 'color' => '#34495e'],
    'Diploma' => ['icon' => 'fa-award', 'color' => '#16a085'],
    'Other' => ['icon' => 'fa-graduation-cap', 'color' => '#7f8c8d']
];
?>

<style>
/* Academic Programs Section Styles */
.academics-section {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    position: relative;
    overflow: hidden;
    padding: 100px 0;
}

.academics-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    opacity: 0.3;
}

.academics-content {
    position: relative;
    z-index: 2;
}

.academics-header {
    text-align: center;
    margin-bottom: 60px;
}

.academics-header h2 {
    font-size: 3rem;
    font-weight: 800;
    color: #fff;
    margin-bottom: 20px;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
}

.academics-header h2 i {
    margin-right: 15px;
    color: #ffd700;
}

.academics-header p {
    font-size: 1.2rem;
    color: rgba(255,255,255,0.9);
    max-width: 700px;
    margin: 0 auto;
}

/* Program Type Tabs */
.program-tabs {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    margin-bottom: 40px;
}

.program-tab {
    background: rgba(255,255,255,0.15);
    border: 2px solid rgba(255,255,255,0.3);
    color: #fff;
    padding: 12px 25px;
    border-radius: 50px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 600;
    backdrop-filter: blur(10px);
}

.program-tab:hover,
.program-tab.active {
    background: #fff;
    color: #667eea;
    border-color: #fff;
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.program-tab i {
    margin-right: 8px;
}

/* Programs Grid */
.programs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 30px;
}

.program-card {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
}

.program-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 25px 60px rgba(0,0,0,0.25);
}

.program-card-header {
    padding: 25px;
    position: relative;
    overflow: hidden;
}

.program-card-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    opacity: 0.1;
    background: linear-gradient(135deg, currentColor 0%, transparent 100%);
}

.program-icon {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: #fff;
    margin-bottom: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

.program-code {
    display: inline-block;
    background: rgba(0,0,0,0.1);
    color: inherit;
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    margin-bottom: 10px;
}

.program-name {
    font-size: 1.4rem;
    font-weight: 700;
    color: #333;
    margin: 0;
    line-height: 1.3;
}

.program-card-body {
    padding: 25px;
    padding-top: 0;
}

.program-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 15px;
}

.program-meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    color: #666;
}

.program-meta-item i {
    color: <?php echo $primary_color; ?>;
    width: 20px;
}

.program-description {
    color: #555;
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: 20px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.program-actions {
    display: flex;
    gap: 10px;
}

.btn-program {
    flex: 1;
    padding: 12px 20px;
    border-radius: 10px;
    font-weight: 600;
    text-align: center;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-program-primary {
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    color: #fff;
}

.btn-program-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    color: #fff;
}

.btn-program-outline {
    background: transparent;
    border: 2px solid <?php echo $primary_color; ?>;
    color: <?php echo $primary_color; ?>;
}

.btn-program-outline:hover {
    background: <?php echo $primary_color; ?>;
    color: #fff;
}

/* No Programs Message */
.no-programs {
    text-align: center;
    padding: 60px 20px;
    background: rgba(255,255,255,0.1);
    border-radius: 20px;
    backdrop-filter: blur(10px);
}

.no-programs i {
    font-size: 4rem;
    color: rgba(255,255,255,0.5);
    margin-bottom: 20px;
}

.no-programs h4 {
    color: #fff;
    margin-bottom: 10px;
}

.no-programs p {
    color: rgba(255,255,255,0.7);
}

/* View All Button */
.view-all-programs {
    text-align: center;
    margin-top: 50px;
}

.btn-view-all {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 18px 40px;
    background: #fff;
    color: #667eea;
    border-radius: 50px;
    font-weight: 700;
    font-size: 1.1rem;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.btn-view-all:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 50px rgba(0,0,0,0.3);
    color: #667eea;
}

.btn-view-all i {
    transition: transform 0.3s ease;
}

.btn-view-all:hover i {
    transform: translateX(5px);
}

/* Responsive */
@media (max-width: 768px) {
    .academics-section {
        padding: 60px 0;
    }
    
    .academics-header h2 {
        font-size: 2rem;
    }
    
    .programs-grid {
        grid-template-columns: 1fr;
    }
    
    .program-tabs {
        gap: 8px;
    }
    
    .program-tab {
        padding: 10px 18px;
        font-size: 0.9rem;
    }
}
</style>

<section class="academics-section" id="academics">
    <div class="container">
        <div class="academics-content">
            <!-- Section Header -->
            <div class="academics-header" data-aos="fade-up">
                <h2><i class="fas fa-graduation-cap"></i>Academic Programs</h2>
                <p>Explore our comprehensive range of medical and healthcare education programs designed to shape the future of healthcare professionals.</p>
            </div>
            
            <?php if (!empty($programs)): ?>
                <!-- Program Type Tabs -->
                <?php if (count($grouped_programs) > 1): ?>
                <div class="program-tabs" data-aos="fade-up" data-aos-delay="100">
                    <button class="program-tab active" data-filter="all">
                        <i class="fas fa-th-large"></i>All Programs
                    </button>
                    <?php foreach ($grouped_programs as $type => $type_programs): 
                        $config = $program_type_config[$type] ?? $program_type_config['Other'];
                    ?>
                    <button class="program-tab" data-filter="<?php echo htmlspecialchars(strtolower(str_replace(' ', '-', $type))); ?>">
                        <i class="fas <?php echo $config['icon']; ?>"></i><?php echo htmlspecialchars($type); ?>
                        <span class="badge bg-light text-dark ms-1"><?php echo count($type_programs); ?></span>
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Programs Grid -->
                <div class="programs-grid">
                    <?php foreach ($programs as $index => $program): 
                        $type = $program['program_type'] ?? 'Other';
                        $config = $program_type_config[$type] ?? $program_type_config['Other'];
                        $filter_class = strtolower(str_replace(' ', '-', $type));
                    ?>
                    <div class="program-card" 
                         data-type="<?php echo $filter_class; ?>"
                         data-aos="fade-up" 
                         data-aos-delay="<?php echo ($index % 6) * 100; ?>">
                        
                        <div class="program-card-header" style="color: <?php echo $config['color']; ?>">
                            <div class="program-icon" style="background: <?php echo $config['color']; ?>">
                                <i class="fas <?php echo $config['icon']; ?>"></i>
                            </div>
                            <span class="program-code"><?php echo htmlspecialchars($program['program_code']); ?></span>
                            <h3 class="program-name"><?php echo htmlspecialchars($program['program_name']); ?></h3>
                        </div>
                        
                        <div class="program-card-body">
                            <div class="program-meta">
                                <div class="program-meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?php echo htmlspecialchars($program['duration_years']); ?> Years</span>
                                </div>
                                <?php if (!empty($program['department'])): ?>
                                <div class="program-meta-item">
                                    <i class="fas fa-building"></i>
                                    <span><?php echo htmlspecialchars($program['department']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($program['description'])): ?>
                            <p class="program-description">
                                <?php echo htmlspecialchars($program['description']); ?>
                            </p>
                            <?php endif; ?>
                            
                            <div class="program-actions">
                                <a href="<?php echo asset('program/' . $program['id']); ?>" class="btn-program btn-program-primary">
                                    <i class="fas fa-info-circle me-1"></i>Learn More
                                </a>
                                <a href="<?php echo asset('apply?program=' . $program['id']); ?>" class="btn-program btn-program-outline">
                                    Apply Now
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- View All Button -->
                <div class="view-all-programs" data-aos="fade-up">
                    <a href="<?php echo asset('programs'); ?>" class="btn-view-all">
                        View All Programs <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
            <?php else: ?>
                <!-- No Programs Found -->
                <div class="no-programs" data-aos="fade-up">
                    <i class="fas fa-book-open"></i>
                    <h4>No Programs Available</h4>
                    <p>Academic programs will be displayed here once they are added to the system.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Program type filter functionality
    const tabs = document.querySelectorAll('.program-tab');
    const cards = document.querySelectorAll('.program-card');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active from all tabs
            tabs.forEach(t => t.classList.remove('active'));
            // Add active to clicked tab
            this.classList.add('active');
            
            const filter = this.dataset.filter;
            
            cards.forEach(card => {
                if (filter === 'all' || card.dataset.type === filter) {
                    card.style.display = 'block';
                    card.style.animation = 'fadeInUp 0.5s ease forwards';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });
});
</script>
