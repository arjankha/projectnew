<?php
/**
 * Test Page - Academic Programs Section
 * Preview how the academics section will look on the public website
 */
require_once __DIR__ . '/includes/initial.php';

// Set page meta
$page_title = "Academic Programs - Test Page";
$page_description = "Preview of academic programs section";

// Render header
renderHeader();
?>

<!-- Include the academics programs section -->
<?php include __DIR__ . '/sections/academics_programs_section.php'; ?>

<!-- Test Navigation -->
<div style="background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #ddd;">
    <h5>🧪 Test Page Controls</h5>
    <p class="text-muted mb-3">This is a test page to preview the academics section before adding to production.</p>
    <a href="<?php echo asset(''); ?>" class="btn btn-outline-primary me-2">← Back to Homepage</a>
    <a href="<?php echo url('admin/'); ?>" class="btn btn-outline-secondary">Admin Panel →</a>
</div>

<?php
// Render footer
renderFooter();
?>
