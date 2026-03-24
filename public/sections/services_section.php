<?php
// Services Section - Clean Database-driven Design
require_once dirname(__DIR__) . '/includes/initial.php';

try {
    $pdo = getDatabaseConnection();
    
    // Get services from website_pages
    $stmt = $pdo->prepare("
        SELECT id, title, slug, excerpt, content, featured_image, seo_description
        FROM website_pages 
        WHERE page_type = 'service' AND status = 'active'
        ORDER BY sort_order ASC, created_at DESC
    ");
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get theme colors
    $theme_colors = getThemeColors();
    $primary_color = $theme_colors['primary_color'] ?? '#23458b';
    $secondary_color = $theme_colors['secondary_color'] ?? '#ca2027';
    $accent_color = $theme_colors['accent_color'] ?? '#1d9315';

} catch (Exception $e) {
    error_log("Services section error: " . $e->getMessage());
    $services = [];
    $primary_color = '#23458b';
    $secondary_color = '#ca2027';
    $accent_color = '#1d9315';
}
?>

<style>
/* Floating Elements Animation */
@keyframes float {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    25% { transform: translate(10px, -20px) rotate(5deg); }
    50% { transform: translate(-5px, -10px) rotate(-5deg); }
    75% { transform: translate(-15px, 5px) rotate(3deg); }
}

@keyframes floatReverse {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    25% { transform: translate(-10px, 20px) rotate(-5deg); }
    50% { transform: translate(5px, 10px) rotate(5deg); }
    75% { transform: translate(15px, -5px) rotate(-3deg); }
}

@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.05); opacity: 0.8; }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes shimmer {
    0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
    100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
}

/* Services Section Styles */
.services-section {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    position: relative;
    overflow: hidden;
    padding: 80px 0;
}

/* Floating Background Elements */
.floating-elements {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    overflow: hidden;
    pointer-events: none;
    z-index: 0;
}

.floating-shape {
    position: absolute;
    opacity: 0.1;
}

.floating-shape.circle {
    border-radius: 50%;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
}

.floating-shape.square {
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-radius: 20px;
}

.floating-shape.triangle {
    width: 0;
    height: 0;
    border-left: 50px solid transparent;
    border-right: 50px solid transparent;
    border-bottom: 86px solid <?php echo $accent_color; ?>;
    background: transparent;
}

.floating-shape.cross {
    background: <?php echo $primary_color; ?>;
    clip-path: polygon(40% 0%, 60% 0%, 60% 40%, 100% 40%, 100% 60%, 60% 60%, 60% 100%, 40% 100%, 40% 60%, 0% 60%, 0% 40%, 40% 40%);
}

.shape-1 { width: 100px; height: 100px; top: 10%; left: 5%; animation: float 20s infinite ease-in-out; }
.shape-2 { width: 80px; height: 80px; top: 60%; right: 8%; animation: floatReverse 15s infinite ease-in-out; }
.shape-3 { width: 60px; height: 60px; top: 30%; right: 15%; animation: float 18s infinite ease-in-out 2s; }
.shape-4 { width: 90px; height: 90px; bottom: 15%; left: 12%; animation: floatReverse 22s infinite ease-in-out 1s; }
.shape-5 { width: 70px; height: 70px; top: 50%; left: 40%; animation: pulse 10s infinite ease-in-out; }
.shape-6 { width: 100px; height: 100px; top: 20%; left: 60%; animation: float 25s infinite ease-in-out 3s; }
.shape-7 { width: 50px; height: 50px; bottom: 30%; right: 25%; animation: floatReverse 16s infinite ease-in-out 2s; }
.shape-8 { width: 85px; height: 85px; top: 70%; left: 30%; animation: float 20s infinite ease-in-out 4s; }

.services-content {
    position: relative;
    z-index: 2;
}

.section-header {
    text-align: center;
    margin-bottom: 60px;
    animation: fadeInUp 0.8s ease;
}

.section-header h2 {
    font-size: 3.5rem;
    font-weight: 900;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 20px;
    letter-spacing: -1px;
    position: relative;
    display: inline-block;
}

.section-header h2::after {
    content: '';
    position: absolute;
    bottom: -15px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: linear-gradient(90deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    border-radius: 2px;
}

.section-header p {
    font-size: 1.3rem;
    color: #555;
    max-width: 700px;
    margin: 30px auto 0;
    line-height: 1.6;
}

/* 3-Column Grid */
.services-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 35px;
}

.service-card {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    animation: fadeInUp 0.6s ease backwards;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.service-card:nth-child(1) { animation-delay: 0.1s; }
.service-card:nth-child(2) { animation-delay: 0.2s; }
.service-card:nth-child(3) { animation-delay: 0.3s; }
.service-card:nth-child(4) { animation-delay: 0.4s; }
.service-card:nth-child(5) { animation-delay: 0.5s; }
.service-card:nth-child(6) { animation-delay: 0.6s; }
.service-card:nth-child(7) { animation-delay: 0.7s; }
.service-card:nth-child(8) { animation-delay: 0.8s; }
.service-card:nth-child(9) { animation-delay: 0.9s; }

.service-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: linear-gradient(90deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.4s ease;
}

.service-card:hover::before {
    transform: scaleX(1);
}

.service-card:hover {
    box-shadow: 0 25px 60px rgba(0,0,0,0.15);
    transform: translateY(-10px);
}

.service-image-container {
    width: 100%;
    height: 280px;
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, #f5f7fa, #c3cfe2);
}

.service-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    filter: grayscale(0%);
}

.service-card:hover .service-image {
    transform: scale(1.15) rotate(2deg);
    filter: brightness(1.1);
}

.service-image-placeholder {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 4rem;
    position: relative;
    overflow: hidden;
}

.service-image-placeholder::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
    transform: rotate(45deg);
    animation: shimmer 3s infinite;
}

.service-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(to top, rgba(15, 71, 124, 0.95) 0%, transparent 100%);
    opacity: 0;
    transition: all 0.4s ease;
    display: flex;
    align-items: flex-end;
    padding: 30px;
}

.service-card:hover .service-overlay {
    opacity: 1;
}

.overlay-content {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.overlay-title {
    color: white;
    font-size: 1.4rem;
    font-weight: 800;
    margin: 0;
    transform: translateY(20px);
    transition: transform 0.4s ease;
}

.service-card:hover .overlay-title {
    transform: translateY(0);
}

.service-body {
    padding: 35px;
    position: relative;
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.service-title {
    font-size: 1.5rem;
    font-weight: 800;
    color: #1a1a1a;
    margin: 0;
    line-height: 1.3;
    transition: color 0.3s ease;
}

.service-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: white;
    background: rgba(255, 255, 255, 0.2);
    padding: 10px 24px;
    border-radius: 30px;
    text-decoration: none;
    font-weight: 700;
    font-size: 0.85rem;
    transition: all 0.4s ease;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    align-self: flex-start;
    opacity: 0;
    transform: translateY(20px);
}

.service-card:hover .service-link {
    opacity: 1;
    transform: translateY(0);
}

.service-link:hover {
    gap: 12px;
    background: rgba(255, 255, 255, 0.3);
    color: white;
}

.service-link i {
    transition: transform 0.3s ease;
}

.service-link:hover i {
    transform: translateX(5px);
}

/* Decorative Elements */
.service-card::after {
    content: '';
    position: absolute;
    top: 20px;
    right: 20px;
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    opacity: 0.05;
    border-radius: 50%;
    transition: all 0.4s ease;
}

.service-card:hover::after {
    width: 100px;
    height: 100px;
    opacity: 0.1;
}

@media (max-width: 992px) {
    .services-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 25px;
    }
    .section-header h2 { font-size: 2.5rem; }
}

@media (max-width: 768px) {
    .services-section {
        padding: 50px 0;
    }
    
    .services-content .container {
        padding: 0 15px;
    }
    
    .section-header {
        margin-bottom: 40px;
    }
    
    .section-header h2 {
        font-size: 1.75rem;
    }
    
    .section-header p {
        font-size: 0.95rem;
    }
    
    .services-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .service-card {
        padding: 25px 20px;
    }
    
    .service-icon-wrapper {
        width: 60px;
        height: 60px;
        font-size: 1.5rem;
        margin-bottom: 15px;
    }
    
    .service-name {
        font-size: 1.1rem;
    }
    
    .service-description {
        font-size: 0.9rem;
        -webkit-line-clamp: 3;
    }
    
    .service-stats {
        flex-direction: row;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .service-stat {
        flex: 1 1 45%;
        min-width: 0;
    }
    
    .service-stat span:first-child {
        font-size: 1.1rem;
    }
    
    .service-stat span:last-child {
        font-size: 0.75rem;
    }
    
    .service-link {
        font-size: 0.9rem;
        padding: 10px 20px;
    }
    
    .floating-shape { display: none; }
}

@media (max-width: 480px) {
    .services-section {
        padding: 40px 0;
    }
    
    .section-header h2 {
        font-size: 1.5rem;
    }
    
    .service-card {
        padding: 20px 15px;
    }
    
    .service-icon-wrapper {
        width: 55px;
        height: 55px;
        font-size: 1.3rem;
    }
    
    .service-name {
        font-size: 1rem;
    }
    
    .service-stat {
        flex: 1 1 100%;
    }
}

</style>

<div class="services-section">
    <!-- Floating Background Elements -->
    <div class="floating-elements">
        <div class="floating-shape circle shape-1"></div>
        <div class="floating-shape square shape-2"></div>
        <div class="floating-shape circle shape-3"></div>
        <div class="floating-shape triangle shape-4"></div>
        <div class="floating-shape cross shape-5"></div>
        <div class="floating-shape square shape-6"></div>
        <div class="floating-shape circle shape-7"></div>
        <div class="floating-shape cross shape-8"></div>
    </div>
    
    <div class="services-content">
        <div class="container">
            <div class="section-header">
                <h2>Our Medical Services</h2>
                <p>Comprehensive healthcare solutions with cutting-edge technology and compassionate care</p>
            </div>
            
            <div class="services-grid">
                <?php if (!empty($services)): ?>
                    <?php 
                    // Define icons for different services
                    $service_icons = [
                        'emergency' => 'fas fa-ambulance',
                        'outpatient' => 'fas fa-user-md',
                        'inpatient' => 'fas fa-bed',
                        'operation' => 'fas fa-procedures',
                        'physiotherapy' => 'fas fa-dumbbell',
                        'laboratory' => 'fas fa-flask',
                        'cardiology' => 'fas fa-heartbeat',
                        'pediatric' => 'fas fa-baby',
                        'orthopedic' => 'fas fa-bone',
                        'neurology' => 'fas fa-brain',
                        'radiology' => 'fas fa-x-ray',
                        'pharmacy' => 'fas fa-pills',
                        'default' => 'fas fa-stethoscope'
                    ];
                    
                    foreach ($services as $index => $service): 
                        // Determine icon based on service title
                        $icon_class = $service_icons['default'];
                        $title_lower = strtolower($service['title']);
                        foreach ($service_icons as $key => $icon) {
                            if ($key !== 'default' && strpos($title_lower, $key) !== false) {
                                $icon_class = $icon;
                                break;
                            }
                        }
                        
                        // Get description
                        $description = '';
                        if (!empty($service['excerpt'])) {
                            $description = $service['excerpt'];
                        } elseif (!empty($service['seo_description'])) {
                            $description = $service['seo_description'];
                        } else {
                            $description = substr(strip_tags($service['content']), 0, 120) . '...';
                        }
                    ?>
                    <div class="service-card">
                        <div class="service-image-container">
                            <?php if (!empty($service['featured_image'])): ?>
                                <img src="<?php echo asset($service['featured_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($service['title']); ?>" 
                                     class="service-image">
                            <?php else: ?>
                                <div class="service-image-placeholder">
                                    <i class="<?php echo $icon_class; ?>"></i>
                                </div>
                            <?php endif; ?>
                            <div class="service-overlay">
                                <div class="overlay-content">
                                    <h3 class="overlay-title"><?php echo htmlspecialchars($service['title']); ?></h3>
                                    <a href="<?php echo url($service['slug']); ?>" class="service-link">
                                        View Service <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="service-body">
                            <h2 class="service-title"><?php echo htmlspecialchars($service['title']); ?></h2>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>