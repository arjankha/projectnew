<?php
/**
 * Dynamic Content Helper
 * Handles parsing and organization of dynamic department content
 */

class DynamicContentHelper {
    
    /**
     * Get all content for a page organized by type
     */
    public static function getPageContent($page_id) {
        $pdo = getDatabaseConnection();
        
        $content = [
            'basic' => [],
            'overview' => [],
            'services' => [],
            'conditions' => [],
            'faqs' => []
        ];
        
        $stmt = $pdo->prepare("SELECT field_name, field_value, field_type FROM page_contents WHERE page_id = ? ORDER BY field_name");
        $stmt->execute([$page_id]);
        $fields = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($fields as $field) {
            $name = $field['field_name'];
            $value = $field['field_value'];
            
            // Categorize fields
            if (self::isBasicField($name)) {
                $content['basic'][$name] = $value;
            } elseif (self::isOverviewField($name)) {
                $content['overview'][$name] = $value;
            } elseif (self::isServiceField($name)) {
                $content['services'][$name] = $value;
            } elseif (self::isConditionField($name)) {
                $content['conditions'][$name] = $value;
            } elseif (self::isFaqField($name)) {
                $content['faqs'][$name] = $value;
            }
        }
        
        // Parse array fields
        $content['services'] = self::parseArrayFields($content['services'], 'service');
        $content['conditions'] = self::parseArrayFields($content['conditions'], 'condition');
        $content['faqs'] = self::parseArrayFields($content['faqs'], 'faq');
        
        return $content;
    }
    
    /**
     * Parse comma-separated fields into structured arrays
     */
    private static function parseArrayFields($fields, $prefix) {
        $parsed = [];
        
        $names = isset($fields[$prefix . '_names']) ? explode(',', $fields[$prefix . '_names']) : [];
        $descriptions = isset($fields[$prefix . '_descriptions']) ? explode(',', $fields[$prefix . '_descriptions']) : [];
        $images = isset($fields[$prefix . '_images']) ? explode(',', $fields[$prefix . '_images']) : [];
        
        $count = max(count($names), count($descriptions), count($images));
        
        for ($i = 0; $i < $count; $i++) {
            $parsed[] = [
                'name' => trim($names[$i] ?? ''),
                'description' => trim($descriptions[$i] ?? ''),
                'image' => trim($images[$i] ?? ''),
                'id' => $prefix . '_' . ($i + 1)
            ];
        }
        
        return $parsed;
    }
    
    /**
     * Get overview sections organized
     */
    public static function getOverviewSections($content) {
        $sections = [];
        $overview = $content['overview'] ?? [];
        
        // Find all overview sections
        $i = 1;
        while (isset($overview["overview_title_$i"])) {
            $sections[] = [
                'icon' => $overview["overview_icon_$i"] ?? 'fas fa-medical',
                'title' => $overview["overview_title_$i"] ?? '',
                'content' => $overview["overview_content_$i"] ?? ''
            ];
            $i++;
        }
        
        return $sections;
    }
    
    // Field type detection methods
    private static function isBasicField($name) {
        return in_array($name, [
            'dept_name', 'dept_description', 'department_head', 
            'department_contact', 'department_email', 'location', 
            'timings', 'cover_image', 'overview_subtitle'
        ]);
    }
    
    private static function isOverviewField($name) {
        return preg_match('/^overview_(icon|title|content)_\d+$/', $name);
    }
    
    private static function isServiceField($name) {
        return strpos($name, 'service_') === 0;
    }
    
    private static function isConditionField($name) {
        return strpos($name, 'condition_') === 0;
    }
    
    private static function isFaqField($name) {
        return strpos($name, 'faq_') === 0;
    }
    
    /**
     * Save dynamic content arrays back to database
     */
    public static function saveArrayContent($page_id, $type, $names, $descriptions = [], $images = []) {
        $pdo = getDatabaseConnection();
        
        // Delete existing fields of this type
        $stmt = $pdo->prepare("DELETE FROM page_contents WHERE page_id = ? AND field_name LIKE ?");
        $stmt->execute([$page_id, $type . '_%']);
        
        // Save new content
        if (!empty($names)) {
            $fields = [
                $type . '_names' => implode(',', $names),
                $type . '_descriptions' => implode(',', $descriptions),
                $type . '_images' => implode(',', $images)
            ];
            
            foreach ($fields as $field_name => $field_value) {
                if (!empty($field_value)) {
                    $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, 'textarea')");
                    $stmt->execute([$page_id, $field_name, $field_value]);
                }
            }
        }
    }
}
?>