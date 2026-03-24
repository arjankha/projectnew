<?php
function getSetting($key, $default = '') {
    static $settings = null;
    
    if ($settings === null) {
        try {
            $pdo = getDatabaseConnection();
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
            $settings = [];
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            error_log("Error loading settings: " . $e->getMessage());
            return $default;
        }
    }
    
    return $settings[$key] ?? $default;
}

function updateSetting($key, $value) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("
            INSERT INTO system_settings (setting_key, setting_value, updated_at) 
            VALUES (?, ?, NOW()) 
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
        ");
        return $stmt->execute([$key, $value]);
    } catch (Exception $e) {
        error_log("Error updating setting: " . $e->getMessage());
        return false;
    }
}

/**
 * Adjust color brightness by percentage
 * @param string $hex Hex color code (e.g., "#1e5b9a")
 * @param int $percent Percentage to adjust (-100 to 100)
 * @return string Adjusted hex color
 */
function adjustColorBrightness($hex, $percent) {
    // Remove # if present
    $hex = str_replace('#', '', $hex);
    
    // Convert to RGB
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    // Adjust brightness
    if ($percent > 0) {
        // Lighten
        $r = $r + (255 - $r) * ($percent / 100);
        $g = $g + (255 - $g) * ($percent / 100);
        $b = $b + (255 - $b) * ($percent / 100);
    } else {
        // Darken
        $r = $r * (1 + $percent / 100);
        $g = $g * (1 + $percent / 100);
        $b = $b * (1 + $percent / 100);
    }
    
    // Ensure values are in valid range
    $r = max(0, min(255, round($r)));
    $g = max(0, min(255, round($g)));
    $b = max(0, min(255, round($b)));
    
    // Convert back to hex
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}
