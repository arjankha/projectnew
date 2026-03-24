<?php
/**
 * Helper Functions
 */

function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

function formatDate($date, $format = 'M j, Y') {
    return date($format, strtotime($date));
}

function formatDateTime($datetime, $format = 'M j, Y g:i A') {
    return date($format, strtotime($datetime));
}

function getAge($birthdate) {
    return date_diff(date_create($birthdate), date_create('today'))->y;
}

function setAlert($type, $message) {
    $_SESSION['alert'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        return $alert;
    }
    return null;
}

function showAlert() {
    $alert = getAlert();
    if ($alert) {
        $alertClass = '';
        switch ($alert['type']) {
            case 'success': $alertClass = 'alert-success'; break;
            case 'error': $alertClass = 'alert-danger'; break;
            case 'warning': $alertClass = 'alert-warning'; break;
            case 'info': $alertClass = 'alert-info'; break;
            default: $alertClass = 'alert-info';
        }
        
        echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($alert['message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    }
}

function redirect($url, $message = null, $type = 'info') {
    if ($message) {
        setAlert($type, $message);
    }
    header('Location: ' . $url);
    exit;
}

function generateUniqueId($prefix, $table, $column, $length = 4) {
    $pdo = getDatabaseConnection();
    if (!$pdo) return $prefix . str_pad(rand(1, 9999), $length, '0', STR_PAD_LEFT);
    
    $prefixLength = strlen($prefix);
    $sql = "SELECT MAX(CAST(SUBSTRING($column, " . ($prefixLength + 1) . ") AS UNSIGNED)) as max_id FROM $table WHERE $column LIKE '$prefix%'";
    $result = fetchOne($sql);
    $nextId = ($result['max_id'] ?? 0) + 1;
    
    return $prefix . str_pad($nextId, $length, '0', STR_PAD_LEFT);
}

/**
 * Safe HTML escape function that handles null values
 * Prevents PHP 8.2 deprecation warnings
 */
function e($string, $flags = ENT_QUOTES, $encoding = 'UTF-8') {
    return htmlspecialchars($string ?? '', $flags, $encoding);
}

/**
 * Safe attribute escape function
 */
function attr($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>