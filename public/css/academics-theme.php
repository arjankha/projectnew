<?php
/**
 * Dynamic Academics Theme CSS
 * Generates CSS variables from database system settings
 */

// Include required files
include_once __DIR__ . '/../includes/initial.php';

// Set content type to CSS
header('Content-Type: text/css; charset=utf-8');
header('Cache-Control: max-age=1800'); // Cache for 30 minutes

// Get theme colors from database
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#1b3062';
$secondary_color = $theme_colors['secondary_color'] ?? '#1b3062';
$accent_color = $theme_colors['accent_color'] ?? '#1b3164';

// Function to extract RGB components
function hexToRgbComponents($hex) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) == 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    return [
        hexdec(substr($hex, 0, 2)),
        hexdec(substr($hex, 2, 2)),
        hexdec(substr($hex, 4, 2))
    ];
}

// Function to adjust color brightness
function adjustBrightness($hex, $percent) {
    $hex = ltrim($hex, '#');
    $rgb = hexToRgbComponents('#' . $hex);
    
    foreach ($rgb as &$color) {
        $color = max(0, min(255, $color + ($color * $percent / 100)));
    }
    
    return sprintf("#%02x%02x%02x", $rgb[0], $rgb[1], $rgb[2]);
}

// Generate color variants
$primary_light = adjustBrightness($primary_color, 30);
$primary_dark = adjustBrightness($primary_color, -20);
$secondary_light = adjustBrightness($secondary_color, 30);
$secondary_dark = adjustBrightness($secondary_color, -20);
$accent_light = adjustBrightness($accent_color, 30);
$accent_dark = adjustBrightness($accent_color, -20);

// RGB components for transparency
$primary_rgb = implode(',', hexToRgbComponents($primary_color));
$secondary_rgb = implode(',', hexToRgbComponents($secondary_color));
$accent_rgb = implode(',', hexToRgbComponents($accent_color));

?>
/**
 * Academics Dynamic Theme
 * Auto-generated from database settings
 * Generated: <?php echo date('Y-m-d H:i:s'); ?>
 */

:root {
    /* Primary Colors from Database */
    --acad-primary: <?php echo $primary_color; ?>;
    --acad-primary-light: <?php echo $primary_light; ?>;
    --acad-primary-dark: <?php echo $primary_dark; ?>;
    --acad-primary-rgb: <?php echo $primary_rgb; ?>;
    
    /* Secondary Colors from Database */
    --acad-secondary: <?php echo $secondary_color; ?>;
    --acad-secondary-light: <?php echo $secondary_light; ?>;
    --acad-secondary-dark: <?php echo $secondary_dark; ?>;
    --acad-secondary-rgb: <?php echo $secondary_rgb; ?>;
    
    /* Accent Colors from Database */
    --acad-accent: <?php echo $accent_color; ?>;
    --acad-accent-light: <?php echo $accent_light; ?>;
    --acad-accent-dark: <?php echo $accent_dark; ?>;
    --acad-accent-rgb: <?php echo $accent_rgb; ?>;
    
    /* Color Transparency Variants */
    --acad-primary-alpha-10: rgba(<?php echo $primary_rgb; ?>, 0.1);
    --acad-primary-alpha-20: rgba(<?php echo $primary_rgb; ?>, 0.2);
    --acad-primary-alpha-50: rgba(<?php echo $primary_rgb; ?>, 0.5);
    --acad-secondary-alpha-10: rgba(<?php echo $secondary_rgb; ?>, 0.1);
    --acad-secondary-alpha-20: rgba(<?php echo $secondary_rgb; ?>, 0.2);
    --acad-accent-alpha-10: rgba(<?php echo $accent_rgb; ?>, 0.1);
    --acad-accent-alpha-20: rgba(<?php echo $accent_rgb; ?>, 0.2);
}

/* Override static academics.css colors with database colors */
.acad-hero {
    background-image: linear-gradient(
        rgba(<?php echo $primary_rgb; ?>, 0.90), 
        rgba(<?php echo $secondary_rgb; ?>, 0.85)
    ), var(--hero-bg-image, url('https://images.unsplash.com/photo-1579684385127-1ef15d508118?ixlib=rb-4.0.3&auto=format&fit=crop&w=1600&q=80'));
}

.acad-section-title h2::after {
    background-color: var(--acad-secondary);
}

.acad-btn-primary {
    background-color: var(--acad-primary);
}

.acad-btn-primary:hover {
    background-color: var(--acad-primary-dark);
}

.acad-btn-outline {
    border-color: var(--acad-primary);
    color: var(--acad-primary);
}

.acad-btn-outline:hover {
    background-color: var(--acad-primary);
}

.acad-nav-card-icon {
    background: linear-gradient(135deg, var(--acad-primary), var(--acad-secondary));
}

.acad-card-link {
    color: var(--acad-primary);
}

.acad-card-link:hover {
    color: var(--acad-primary-dark);
}

.acad-filter-btn.active,
.acad-filter-btn:hover {
    background-color: var(--acad-primary);
}

.acad-dept-icon {
    background: linear-gradient(135deg, var(--acad-primary), var(--acad-secondary));
}

.acad-stats {
    background: linear-gradient(135deg, var(--acad-primary), var(--acad-secondary));
}

.acad-event-date {
    background: linear-gradient(135deg, var(--acad-primary), var(--acad-secondary));
}

.acad-event-btn {
    color: var(--acad-primary);
    border-color: var(--acad-primary);
}

.acad-event-btn:hover {
    background-color: var(--acad-primary);
}

.acad-footer {
    background-color: var(--acad-primary-dark);
}

.acad-section-title h2 {
    color: var(--acad-primary);
}

/* Program Cards with Theme Colors */
.acad-program-card {
    border-left: 4px solid var(--acad-primary);
}

.acad-program-card:hover {
    border-left-color: var(--acad-secondary);
}

.acad-program-type-badge {
    background-color: var(--acad-primary-alpha-10);
    color: var(--acad-primary);
}

/* Department Card Hover */
.acad-dept-card:hover .acad-dept-icon {
    transform: scale(1.1);
    box-shadow: 0 8px 25px rgba(<?php echo $primary_rgb; ?>, 0.3);
}

/* Interactive Elements */
.acad-tab-btn.active {
    background-color: var(--acad-primary);
    color: white;
}

.acad-tab-btn:hover:not(.active) {
    background-color: var(--acad-primary-alpha-10);
}

/* Faculty Cards */
.acad-faculty-card .acad-faculty-role {
    color: var(--acad-secondary);
}

/* Timeline Colors */
.acad-timeline-item::before {
    background: linear-gradient(135deg, var(--acad-primary), var(--acad-secondary));
}

.acad-timeline-year {
    background-color: var(--acad-primary);
}

/* Admission Banner */
.acad-admission-banner {
    background: linear-gradient(135deg, var(--acad-primary), var(--acad-primary-dark));
}

/* Quick Facts */
.acad-fact-icon {
    color: var(--acad-primary);
}

/* Feature Highlights */
.acad-feature-icon {
    background: linear-gradient(135deg, var(--acad-primary), var(--acad-secondary));
}

/* Testimonial Section */
.acad-testimonial-quote::before {
    color: var(--acad-primary-alpha-20);
}
