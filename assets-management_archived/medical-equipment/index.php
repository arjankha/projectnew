<?php
/**
 * Medical Equipment List
 * Uses unified products & product_items tables (is_medical = 1)
 * Redirects to dashboard for comprehensive view
 */
include '../../includes/initial.php';

// Redirect to dashboard which has the full functionality
header('Location: dashboard.php');
exit;
