<?php
/**
 * Dynamic Theme Helper
 * Loads theme colors from system_settings table and generates CSS variables
 */

/**
 * Get theme colors from database
 * @return array Theme colors
 */
function getThemeColors() {
    try {
        $pdo = getDatabaseConnection();
        
        $sql = "SELECT setting_key, setting_value 
                FROM system_settings 
                WHERE setting_key IN ('primary_color', 'secondary_color', 'accent_color', 'theme_mode')
                AND setting_value IS NOT NULL";
        
        $stmt = $pdo->query($sql);
        $colors = [];
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $colors[$row['setting_key']] = $row['setting_value'];
        }
        
        return $colors;
        
    } catch (Exception $e) {
        error_log("Theme Colors Error: " . $e->getMessage());
        // Return default colors if database fails
        return [
            'primary_color' => '#23458b',
            'secondary_color' => '#ca2027', 
            'accent_color' => '#1d9315',
            'theme_mode' => 'light'
        ];
    }
}

/**
 * Generate CSS custom properties from theme colors
 * @return string CSS variables
 */
function generateThemeCSS() {
    $colors = getThemeColors();
    
    $primary = $colors['primary_color'] ?? '#23458b';
    $secondary = $colors['secondary_color'] ?? '#ca2027';
    $accent = $colors['accent_color'] ?? '#1d9315';
    $mode = $colors['theme_mode'] ?? 'light';
    
    // Generate lighter and darker variants
    $primaryLight = adjustColorBrightness($primary, 20);
    $primaryDark = adjustColorBrightness($primary, -20);
    $secondaryLight = adjustColorBrightness($secondary, 20);
    $secondaryDark = adjustColorBrightness($secondary, -20);
    $accentLight = adjustColorBrightness($accent, 20);
    $accentDark = adjustColorBrightness($accent, -20);
    
    // Generate CSS with custom properties
    $css = ":root {\n";
    $css .= "  /* Database Theme Colors */\n";
    $css .= "  --db-primary: {$primary};\n";
    $css .= "  --db-primary-light: {$primaryLight};\n";
    $css .= "  --db-primary-dark: {$primaryDark};\n";
    $css .= "  --db-secondary: {$secondary};\n";
    $css .= "  --db-secondary-light: {$secondaryLight};\n";
    $css .= "  --db-secondary-dark: {$secondaryDark};\n";
    $css .= "  --db-accent: {$accent};\n";
    $css .= "  --db-accent-light: {$accentLight};\n";
    $css .= "  --db-accent-dark: {$accentDark};\n";
    $css .= "  --db-theme-mode: '{$mode}';\n";
    
    // Override Bootstrap/existing variables
    $css .= "\n  /* Override Default Theme */\n";
    $css .= "  --primary: {$primary};\n";
    $css .= "  --secondary: {$secondary};\n";
    $css .= "  --primary-color: {$primary};\n";
    $css .= "  --secondary-color: {$secondary};\n";
    $css .= "  --accent-color: {$accent};\n";
    
    // Medical colors with transparency
    $css .= "\n  /* Medical Theme Variants */\n";
    $css .= "  --primary-rgb: " . hexToRgb($primary) . ";\n";
    $css .= "  --secondary-rgb: " . hexToRgb($secondary) . ";\n";
    $css .= "  --accent-rgb: " . hexToRgb($accent) . ";\n";
    $css .= "  --primary-alpha-10: rgba(var(--primary-rgb), 0.1);\n";
    $css .= "  --primary-alpha-20: rgba(var(--primary-rgb), 0.2);\n";
    $css .= "  --primary-alpha-50: rgba(var(--primary-rgb), 0.5);\n";
    $css .= "}\n";
    
    return $css;
}

/**
 * Adjust color brightness
 * @param string $hex Hex color
 * @param int $percent Brightness adjustment (-100 to 100)
 * @return string Adjusted hex color
 */
if (!function_exists('adjustColorBrightness')) {
function adjustColorBrightness($hex, $percent) {
    // Remove # if present
    $hex = ltrim($hex, '#');
    
    // Convert to RGB
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    // Adjust brightness
    $r = max(0, min(255, $r + ($r * $percent / 100)));
    $g = max(0, min(255, $g + ($g * $percent / 100)));
    $b = max(0, min(255, $b + ($b * $percent / 100)));
    
    // Convert back to hex
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}
} // end function_exists check

/**
 * Convert hex to RGB values
 * @param string $hex Hex color
 * @return string RGB values (e.g., "35, 69, 139")
 */
function hexToRgb($hex) {
    $hex = ltrim($hex, '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return "$r, $g, $b";
}

/**
 * Output theme CSS as inline style
 */
function outputThemeCSS() {
    echo '<style id="dynamic-theme">' . "\n";
    echo generateThemeCSS();
    echo '</style>' . "\n";
}

