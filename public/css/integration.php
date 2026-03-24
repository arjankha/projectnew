<?php
// Integration CSS for existing styles with system colors
include_once '../includes/initial.php';

header('Content-Type: text/css');

// Get theme colors from system settings
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#177dff';
$secondary_color = $theme_colors['secondary_color'] ?? '#716aca';
$accent_color = $theme_colors['accent_color'] ?? '#ffa534';
?>

/* Integration of existing styles with system colors */

/* Override primary colors in existing CSS */
.advanced-hospital-slider .btn-primary,
.home-slider .btn-primary {
    background-color: <?php echo $primary_color; ?> !important;
    border-color: <?php echo $primary_color; ?> !important;
}

.advanced-hospital-slider .btn-primary:hover,
.home-slider .btn-primary:hover {
    background-color: <?php echo $secondary_color; ?> !important;
    border-color: <?php echo $secondary_color; ?> !important;
}

.advanced-hospital-slider .btn-secondary {
    color: <?php echo $primary_color; ?> !important;
    border-color: <?php echo $primary_color; ?> !important;
}

.advanced-hospital-slider .btn-secondary:hover {
    background-color: <?php echo $primary_color; ?> !important;
    color: #ffffff !important;
}

/* Slider indicators */
.advanced-indicators {
    position: absolute;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 10px;
    z-index: 10;
}

.advanced-indicator {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid rgba(255, 255, 255, 0.5);
    background: transparent;
    cursor: pointer;
    transition: all 0.3s ease;
}

.advanced-indicator.active,
.advanced-indicator:hover {
    background: <?php echo $primary_color; ?>;
    border-color: <?php echo $primary_color; ?>;
    transform: scale(1.2);
}

/* Section titles using system colors */
.section-title h2,
.mission-vision h2,
.about h2 {
    color: <?php echo $primary_color; ?> !important;
}

/* Accent color overrides */
.advanced-slide-tag,
.section-title h2::after {
    color: <?php echo $accent_color; ?> !important;
    background: <?php echo $accent_color; ?> !important;
}

/* Mission vision card enhancements */
.mission-vision .card {
    border-left: 4px solid <?php echo $primary_color; ?>;
    transition: all 0.3s ease;
}

.mission-vision .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.1);
}

.mission-vision .card-title {
    color: <?php echo $primary_color; ?> !important;
}

/* About feature cards */
.about-feature {
    border-left-color: <?php echo $primary_color; ?> !important;
}

.about-feature i,
.about-feature h4 {
    color: <?php echo $primary_color; ?> !important;
}

/* Button enhancements */
.btn-enhanced {
    background: <?php echo $primary_color; ?> !important;
    border-color: <?php echo $primary_color; ?> !important;
}

.btn-enhanced:hover {
    background: <?php echo $secondary_color; ?> !important;
    border-color: <?php echo $secondary_color; ?> !important;
}

/* Responsive enhancements */
@media (max-width: 768px) {
    .advanced-nav-arrow {
        width: 40px;
        height: 40px;
    }
    
    .advanced-nav-prev {
        left: 20px;
    }
    
    .advanced-nav-next {
        right: 20px;
    }
    
    .advanced-indicators {
        bottom: 20px;
    }
    
    .advanced-indicator {
        width: 10px;
        height: 10px;
    }
}