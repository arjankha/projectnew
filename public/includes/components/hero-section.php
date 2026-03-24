<?php
/**
 * Reusable Hero Section Component
 * A consistent hero banner for all static pages
 * 
 * Usage:
 * $hero_config = [
 *     'badge_icon' => 'fas fa-user-md',
 *     'badge_text' => '50+ Doctors Available',
 *     'title' => 'Find Your Doctor',
 *     'subtitle' => 'Search our network of qualified healthcare professionals.',
 *     'show_cta' => true,
 *     'cta_text' => 'Explore Now',
 *     'cta_link' => '#content',
 *     'cta_icon' => 'fas fa-arrow-down'
 * ];
 * include 'includes/components/hero-section.php';
 */

// Default configuration
$hero_defaults = [
    'badge_icon' => 'fas fa-hospital',
    'badge_text' => '',
    'title' => 'Welcome',
    'subtitle' => '',
    'show_cta' => false,
    'cta_text' => 'Learn More',
    'cta_link' => '#',
    'cta_icon' => 'fas fa-arrow-right'
];

// Merge with provided config
$hero = array_merge($hero_defaults, $hero_config ?? []);
?>

<style>
/* Unified Hero Section - System Theme Colors */
.page-hero {
    background: var(--db-primary, var(--primary-color, #1e3c72));
    padding: 60px 0 50px;
    color: white;
    position: relative;
    overflow: hidden;
}
.page-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 600px;
    height: 600px;
    background: rgba(255,255,255,0.05);
    border-radius: 50%;
}
.page-hero::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: -10%;
    width: 400px;
    height: 400px;
    background: rgba(255,255,255,0.03);
    border-radius: 50%;
}
.page-hero .container {
    position: relative;
    z-index: 1;
}
.page-hero h2 {
    font-size: 3rem;
    font-weight: 800;
    margin-bottom: 20px;
    line-height: 1.2;
    color: #ffffff !important;
    text-shadow: 0 2px 4px rgba(0,0,0,0.2);
}
.page-hero .hero-subtitle {
    font-size: 1.2rem;
    max-width: 700px;
    margin-bottom: 30px;
    line-height: 1.8;
    color: rgba(255,255,255,0.95) !important;
}
.page-hero .hero-badge {
    display: inline-block;
    background: rgba(255,255,255,0.15) !important;
    color: #ffffff !important;
    padding: 8px 20px;
    border-radius: 25px;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 20px;
    backdrop-filter: blur(5px);
    text-decoration: none;
    box-shadow: none !important;
    animation: none !important;
}
.page-hero .hero-badge,
.page-hero .hero-badge:hover,
.page-hero .hero-badge:focus,
.page-hero .hero-badge:active,
.page-hero .hero-badge:visited {
    color: #ffffff !important;
}
.page-hero .hero-badge * {
    color: #ffffff !important;
    text-decoration: none !important;
}
.page-hero .hero-badge i {
    margin-right: 8px;
    color: #ffffff !important;
}
.page-hero .btn-hero-cta {
    background: #fff;
    color: var(--db-primary, var(--primary-color, #1e3c72));
    padding: 14px 35px;
    border-radius: 50px;
    font-weight: 600;
    font-size: 16px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    margin-top: 20px;
}
.page-hero .btn-hero-cta:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    color: var(--db-primary, var(--primary-color, #1e3c72));
}

/* Responsive - Tablet */
@media (max-width: 991px) {
    .page-hero { padding: 50px 0 40px; }
    .page-hero h1 { font-size: 2.5rem; }
    .page-hero .hero-subtitle { max-width: 100%; }
}

/* Responsive - Mobile */
@media (max-width: 767px) {
    .page-hero { 
        padding: 35px 15px 30px; 
        text-align: center;
    }
    .page-hero::before {
        width: 300px;
        height: 300px;
        top: -30%;
        right: -15%;
    }
    .page-hero::after {
        width: 200px;
        height: 200px;
        bottom: -20%;
        left: -10%;
    }
    .page-hero .container {
        padding: 0 10px;
    }
    .page-hero h1 { 
        font-size: 1.75rem; 
        margin-bottom: 15px;
        line-height: 1.3;
    }
    .page-hero .hero-badge {
        padding: 6px 16px;
        font-size: 12px;
        margin-bottom: 15px;
    }
    .page-hero .hero-subtitle { 
        font-size: 0.95rem; 
        line-height: 1.6;
        margin-bottom: 20px;
        max-width: 100%;
    }
    .page-hero .btn-hero-cta {
        padding: 12px 25px;
        font-size: 14px;
        width: 100%;
        justify-content: center;
        margin-top: 15px;
    }
}

/* Responsive - Small Mobile */
@media (max-width: 480px) {
    .page-hero { 
        padding: 30px 10px 25px; 
    }
    .page-hero h1 { 
        font-size: 1.5rem; 
    }
    .page-hero .hero-subtitle { 
        font-size: 0.9rem; 
    }
}
</style>

<!-- Hero Section -->
<section class="page-hero">
    <div class="container">
        <div class="row">
            <div class="col-lg-10 col-xl-8">
                <?php if (!empty($hero['badge_text'])): ?>
                <span class="hero-badge">
                    <i class="<?php echo htmlspecialchars($hero['badge_icon']); ?>"></i>
                    <?php echo htmlspecialchars($hero['badge_text']); ?>
                </span>
                <?php endif; ?>
                
                <h2><?php echo htmlspecialchars($hero['title']); ?></h2>
                
                <?php if (!empty($hero['subtitle'])): ?>
                <p class="hero-subtitle"><?php echo htmlspecialchars($hero['subtitle']); ?></p>
                <?php endif; ?>
                
                <?php if ($hero['show_cta']): ?>
                <a href="<?php echo htmlspecialchars($hero['cta_link']); ?>" class="btn-hero-cta">
                    <i class="<?php echo htmlspecialchars($hero['cta_icon']); ?>"></i>
                    <?php echo htmlspecialchars($hero['cta_text']); ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
