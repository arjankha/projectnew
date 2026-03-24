<?php
/**
 * Favicon Include
 * Common favicon link for all pages
 */

// Ensure config is loaded for asset function
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/config.php';
}

$asset_path = asset('img/mymediq/favicon.jpeg');
?>
<link rel="icon" href="<?php echo $asset_path; ?>" type="image/jpeg" />
