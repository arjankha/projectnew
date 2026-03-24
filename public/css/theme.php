<?php
// Include centralized setup
include_once '../includes/initial.php';

// Set content type to CSS
header('Content-Type: text/css');
header('Cache-Control: max-age=3600'); // Cache for 1 hour

// Get theme colors from database using the existing function
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#0f477c';
$secondary_color = $theme_colors['secondary_color'] ?? '#ca2027';
$accent_color = $theme_colors['accent_color'] ?? '#1d9315';
$theme_mode = $theme_colors['theme_mode'] ?? 'light';

// Generate CSS with dynamic colors that work with contact.php
?>
/* Legacy Theme CSS - Updated to use Database Settings */

:root {
    /* Legacy variables for older pages */
    --primary: <?php echo $primary_color; ?>;
    --secondary: <?php echo $secondary_color; ?>;
    --accent: <?php echo $accent_color; ?>;
    --gray: <?php echo $theme_mode === 'dark' ? '#cbd5e0' : '#6c757d'; ?>;
    --dark: <?php echo $theme_mode === 'dark' ? '#e2e8f0' : '#1a365d'; ?>;
    --emergency: #dc2626; 
    
    /* Compatibility with new system */
    --primary-color: <?php echo $primary_color; ?>;
    --secondary-color: <?php echo $secondary_color; ?>;
    --accent-color: <?php echo $accent_color; ?>;
    --emergency-color: #dc2626; 
    --primary-rgb: <?php echo implode(',', sscanf($primary_color, "#%02x%02x%02x")); ?>;
    --secondary-rgb: <?php echo implode(',', sscanf($secondary_color, "#%02x%02x%02x")); ?>;
    --accent-rgb: <?php echo implode(',', sscanf($accent_color, "#%02x%02x%02x")); ?>;
    --emergency-rgb: 220, 38, 38;
    
    /* Alias variables for modern-theme.css compatibility */
    --primary: <?php echo $primary_color; ?>;
    --secondary: <?php echo $secondary_color; ?>;
    --accent: <?php echo $accent_color; ?>;
    --emergency: var(--emergency-color);
}

/* Primary Color Overrides */
.btn-primary,
.bg-primary,
.text-primary,
.badge-primary {
    background-color: var(--primary-color) !important;
    color: white !important;
    border-color: var(--primary-color) !important;
}

.btn-primary:hover,
.btn-primary:focus,
.btn-primary:active {
    background-color: rgba(var(--primary-rgb), 0.8) !important;
    border-color: rgba(var(--primary-rgb), 0.8) !important;
}

.btn-outline-primary {
    color: var(--primary-color) !important;
    border-color: var(--primary-color) !important;
    background-color: transparent !important;
}

.btn-outline-primary:hover,
.btn-outline-primary:focus,
.btn-outline-primary:active {
    background-color: var(--primary-color) !important;
    border-color: var(--primary-color) !important;
    color: white !important;
}

.text-primary {
    color: var(--primary-color) !important;
}

.border-primary {
    border-color: var(--primary-color) !important;
}

/* Secondary Color Overrides */
.btn-secondary,
.bg-secondary,
.badge-secondary {
    background-color: var(--secondary-color) !important;
    color: white !important;
    border-color: var(--secondary-color) !important;
}

.btn-secondary:hover,
.btn-secondary:focus,
.btn-secondary:active {
    background-color: rgba(var(--secondary-rgb), 0.8) !important;
    border-color: rgba(var(--secondary-rgb), 0.8) !important;
}

.text-secondary {
    color: var(--secondary-color) !important;
}

/* Accent Color (Success/Green) Overrides */
.btn-success,
.bg-success,
.text-success,
.badge-success {
    background-color: var(--accent-color) !important;
    color: white !important;
    border-color: var(--accent-color) !important;
}

.btn-success:hover,
.btn-success:focus,
.btn-success:active {
    background-color: rgba(var(--accent-rgb), 0.8) !important;
    border-color: rgba(var(--accent-rgb), 0.8) !important;
}

.btn-outline-success {
    color: var(--accent-color) !important;
    border-color: var(--accent-color) !important;
    background-color: transparent !important;
}

.btn-outline-success:hover,
.btn-outline-success:focus,
.btn-outline-success:active {
    background-color: var(--accent-color) !important;
    border-color: var(--accent-color) !important;
    color: white !important;
}

.text-success {
    color: var(--accent-color) !important;
}

/* Header and Navigation */
.navbar-brand {
    color: var(--primary-color) !important;
}

.navbar-brand:hover {
    color: rgba(var(--primary-rgb), 0.8) !important;
}

.navbar-nav .nav-link {
    color: var(--primary-color) !important;
}

.navbar-nav .nav-link:hover,
.navbar-nav .nav-link:focus {
    color: rgba(var(--primary-rgb), 0.8) !important;
}

.navbar-nav .nav-link.active {
    color: var(--primary-color) !important;
    font-weight: 600;
}

/* Custom Hospital Sections */
.section-header {
    background: linear-gradient(45deg, var(--primary-color), rgba(var(--primary-rgb), 0.8)) !important;
}

.icon-circle {
    background-color: var(--primary-color) !important;
}

.emergency-contact a,
.emergency-contact-big a {
    color: var(--secondary-color) !important;
}

.emergency-contact a:hover,
.emergency-contact-big a:hover {
    color: rgba(var(--secondary-rgb), 0.8) !important;
}

/* Service Cards */
.media.block-6.services .icon {
    background: linear-gradient(45deg, var(--primary-color), rgba(var(--primary-rgb), 0.8));
}

.media.block-6.services:hover .icon {
    background: linear-gradient(45deg, var(--accent-color), rgba(var(--accent-rgb), 0.8));
}

/* Info Cards */
.info-card:hover {
    border-left: 4px solid var(--primary-color) !important;
}

/* Form Elements */
.form-control:focus {
    border-color: var(--primary-color) !important;
    box-shadow: 0 0 0 0.2rem rgba(var(--primary-rgb), 0.25) !important;
}

/* Links */
a {
    color: var(--primary-color);
}

a:hover {
    color: rgba(var(--primary-rgb), 0.8);
}

/* Buttons - Additional Variants */
.btn-danger {
    background-color: var(--secondary-color) !important;
    border-color: var(--secondary-color) !important;
}

.btn-danger:hover,
.btn-danger:focus,
.btn-danger:active {
    background-color: rgba(var(--secondary-rgb), 0.8) !important;
    border-color: rgba(var(--secondary-rgb), 0.8) !important;
}

.btn-outline-danger {
    color: var(--secondary-color) !important;
    border-color: var(--secondary-color) !important;
}

.btn-outline-danger:hover,
.btn-outline-danger:focus,
.btn-outline-danger:active {
    background-color: var(--secondary-color) !important;
    border-color: var(--secondary-color) !important;
    color: white !important;
}

/* Emergency Section Special Styling */
.emergency-icon {
    color: var(--secondary-color) !important;
}

/* Statistics and Counters */
.number {
    color: var(--primary-color) !important;
}

/* Footer */
.ftco-footer {
    background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.05), rgba(var(--accent-rgb), 0.05));
}

.ftco-footer .ftco-heading-2 {
    color: var(--primary-color);
}

/* Special Color Classes */
.color-1 {
    background: linear-gradient(45deg, var(--secondary-color), rgba(var(--secondary-rgb), 0.8)) !important;
}

.color-2 {
    background: linear-gradient(45deg, var(--primary-color), rgba(var(--primary-rgb), 0.8)) !important;
}

.color-3 {
    background: linear-gradient(45deg, var(--accent-color), rgba(var(--accent-rgb), 0.8)) !important;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .emergency-contact-big h1 {
        font-size: 2rem !important;
    }
    
    .hero-actions .btn {
        margin-bottom: 0.5rem;
    }
}

/* Animation Effects */
.btn {
    transition: all 0.3s ease-in-out;
}

.info-card,
.section-card {
    transition: all 0.3s ease-in-out;
}

/* Print Styles */
@media print {
    .btn,
    .navbar,
    .emergency-callout {
        display: none !important;
    }
    
    body {
        color: #000 !important;
        background: #fff !important;
    }
}