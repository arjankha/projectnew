<?php
/**
 * Advanced Template Section Manager
 * For complex dynamic page management
 */

class AdvancedSectionManager {
    
    private static $developmentMode = true; // Set to false in production
    
    /**
     * Render section with template approach
     */
    public static function section($sectionData) {
        // Extract section configuration
        $id = $sectionData['id'];
        $title = $sectionData['title'] ?? ucfirst(str_replace('-', ' ', $id));
        $template = $sectionData['template'] ?? 'default';
        $requiredFields = $sectionData['required_fields'] ?? [];
        $optionalFields = $sectionData['optional_fields'] ?? [];
        $cssClass = $sectionData['css_class'] ?? $id;
        $showComment = $sectionData['show_comment'] ?? self::$developmentMode;
        
        // Check if section should be displayed
        if (!self::hasRequiredContent($requiredFields)) {
            if ($showComment) {
                echo "<!-- {$title} - Hidden (Missing Required Content) -->\n";
            }
            return false;
        }
        
        // Render section comment
        if ($showComment) {
            echo "<!-- {$title} -->\n";
        }
        
        // Conditional section wrapper
        $hasContent = self::hasAnyContent(array_merge($requiredFields, $optionalFields));
        
        if ($hasContent) {
            echo "<?php if (" . self::generateContentCheck($requiredFields) . "): ?>\n";
            echo "<section class=\"{$cssClass}\" id=\"{$id}\">\n";
            
            // Include template if exists
            $templatePath = "templates/sections/{$template}.php";
            if (file_exists($templatePath)) {
                include $templatePath;
            } else {
                // Default template structure
                self::renderDefaultTemplate($requiredFields, $optionalFields);
            }
            
            echo "</section>\n";
            echo "<?php endif; ?>\n";
        }
        
        return true;
    }
    
    /**
     * Check if required content exists
     */
    private static function hasRequiredContent($fields) {
        foreach ($fields as $field) {
            if (!getContent($field)) {
                return false;
            }
        }
        return !empty($fields); // Return true if fields exist and all have content
    }
    
    /**
     * Check if any content exists
     */
    private static function hasAnyContent($fields) {
        foreach ($fields as $field) {
            if (getContent($field)) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Generate PHP content check string
     */
    private static function generateContentCheck($fields) {
        if (empty($fields)) {
            return 'true';
        }
        
        $checks = [];
        foreach ($fields as $field) {
            $checks[] = "getContent('{$field}')";
        }
        
        return implode(' || ', $checks);
    }
    
    /**
     * Render default template
     */
    private static function renderDefaultTemplate($requiredFields, $optionalFields) {
        echo "    <div class=\"container\">\n";
        echo "        <div class=\"section-title\">\n";
        
        foreach (array_merge($requiredFields, $optionalFields) as $field) {
            echo "            <?php if (getContent('{$field}')): ?>\n";
            
            if (strpos($field, 'title') !== false) {
                echo "            <h2><?php echo getContent('{$field}'); ?></h2>\n";
            } elseif (strpos($field, 'description') !== false) {
                echo "            <p><?php echo getContent('{$field}'); ?></p>\n";
            } else {
                echo "            <div class=\"{$field}\"><?php echo getContent('{$field}'); ?></div>\n";
            }
            
            echo "            <?php endif; ?>\n";
        }
        
        echo "        </div>\n";
        echo "    </div>\n";
    }
}
?>