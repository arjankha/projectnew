<?php
/**
 * Patient App - Auth Pages Header Include
 * Centralized header for auth pages (splash, welcome, login, signup, forgot-password)
 * 
 * Required: $pageTitle (optional - defaults to hospital name)
 * Sets: $hospitalName, $hospitalDisplayName, $hospitalLogo, $hospitalFavicon, $primaryColor
 */

// Ensure settings helper is loaded
if (!function_exists('getSetting')) {
    require_once __DIR__ . '/../../includes/settings_helper.php';
}

// Helper function to darken/lighten a hex color
if (!function_exists('adjustBrightness')) {
    function adjustBrightness($hex, $percent) {
        $hex = ltrim($hex, '#');
        if (strlen($hex) == 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $r = max(0, min(255, hexdec(substr($hex, 0, 2)) + $percent));
        $g = max(0, min(255, hexdec(substr($hex, 2, 2)) + $percent));
        $b = max(0, min(255, hexdec(substr($hex, 4, 2)) + $percent));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }
}

// Get hospital settings (only if not already loaded)
if (!isset($hospitalName)) {
    $hospitalName = getSetting('hospital_name', 'Hospital');
}
if (!isset($hospitalDisplayName)) {
    $hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
}
if (!isset($hospitalLogo)) {
    $hospitalLogo = getSetting('hospital_logo', '');
}
if (!isset($hospitalFavicon)) {
    $hospitalFavicon = getSetting('hospital_favicon', '');
}
if (!isset($primaryColor)) {
    $primaryColor = getSetting('primary_color', '#0f477c');
}
if (!isset($hospitalTagline)) {
    $hospitalTagline = getSetting('hospital_tagline', 'Your Health, Our Priority');
}

// Default page title
$pageTitle = $pageTitle ?? $hospitalDisplayName;
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="<?= htmlspecialchars($primaryColor) ?>">
    <!-- Android PWA -->
    <meta name="mobile-web-app-capable" content="yes">
    <!-- iOS PWA -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($hospitalDisplayName) ?>">
    
    <title><?= htmlspecialchars($pageTitle) ?></title>
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="../manifest.php">
    
    <!-- Favicon -->
    <?php if ($hospitalFavicon && file_exists(__DIR__ . '/../../' . $hospitalFavicon)): ?>
        <link rel="icon" href="<?= htmlspecialchars('../../' . $hospitalFavicon) ?>" type="image/<?= pathinfo($hospitalFavicon, PATHINFO_EXTENSION) ?>">
        <link rel="apple-touch-icon" href="<?= htmlspecialchars('../../' . $hospitalFavicon) ?>">
    <?php else: ?>
        <link rel="icon" href="../../assets/img/favicon.ico" type="image/x-icon">
    <?php endif; ?>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Base app CSS first, then auth-specific styles -->
    <link rel="stylesheet" href="../css/app.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../css/auth.css?v=<?= time() ?>">
    
    <!-- CSS Variables Override -->
    <style>
        :root {
            --primary: <?= htmlspecialchars($primaryColor) ?>;
            --primary-light: <?= htmlspecialchars($primaryColor) ?>15;
            --primary-dark: <?= htmlspecialchars(adjustBrightness($primaryColor, -30)) ?>;
        }
    </style>
    
    <!-- Touch Handler for Mobile (loads first) -->
    <script src="../js/touch-handler.js?v=<?= time() ?>"></script>
    
    <!-- Capacitor Native Bridge (for Android/iOS app) -->
    <script src="../js/capacitor-native.js"></script>
</head>
