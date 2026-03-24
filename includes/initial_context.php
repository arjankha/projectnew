<?php
// Context-aware initialization system
// This determines the appropriate layout based on context

// Determine context based on the current path
$current_path = $_SERVER['REQUEST_URI'];
$script_path = $_SERVER['SCRIPT_NAME'];

// Extract context from path
if (strpos($script_path, '/public/') !== false) {
    $context = 'public';
} elseif (strpos($script_path, '/auth/') !== false) {
    $context = 'auth';
} else {
    $context = 'admin'; // Default for internal modules
}

// Load appropriate initialization based on context
switch ($context) {
    case 'public':
        include __DIR__ . '/initial_public.php';
        break;
    case 'auth':
        include __DIR__ . '/initial_auth.php';
        break;
    case 'admin':
    default:
        include __DIR__ . '/initial_admin.php';
        break;
}

// Set global context for other files to use
$GLOBALS['app_context'] = $context;
?>