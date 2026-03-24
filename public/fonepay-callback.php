<?php
/**
 * Fonepay Callback Redirect
 * Redirects to the main callback handler in pages directory
 */

// Forward all parameters to the main callback handler
$params = $_GET + $_POST;
$query_string = http_build_query($params);

// Include the actual callback handler
include_once __DIR__ . '/pages/fonepay-callback.php';
