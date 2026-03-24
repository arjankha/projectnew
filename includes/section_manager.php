<?php
/**
 * Section Management Helper
 * Provides dynamic section rendering with optional comments
 */

class SectionManager {
    
    /**
     * Render a section with optional developer comments
     */
    public static function renderSection($sectionId, $contentFields = [], $showComments = true) {
        $sectionConfig = self::getSectionConfig($sectionId);
        
        if ($showComments && $sectionConfig['comment']) {
            echo "<!-- {$sectionConfig['comment']} -->\n";
        }
        
        echo "<section class=\"{$sectionConfig['class']}\" id=\"{$sectionId}\">\n";
        
        // Render content based on fields
        foreach ($contentFields as $field) {
            $content = getContent($field);
            if ($content) {
                echo "    <div class=\"{$field}\">{$content}</div>\n";
            }
        }
        
        echo "</section>\n";
    }
    
    /**
     * Section configurations
     */
    private static function getSectionConfig($sectionId) {
        $configs = [
            'about-hero' => [
                'comment' => 'About Hero Section',
                'class' => 'hero-slider',
                'template' => 'hero'
            ],
            'about-content' => [
                'comment' => 'About Content Section',
                'class' => 'about',
                'template' => 'content'
            ],
            'mission-vision' => [
                'comment' => 'Mission, Vision & Values Section',
                'class' => 'mission-vision',
                'template' => 'mission-vision'
            ]
        ];
        
        return $configs[$sectionId] ?? [
            'comment' => ucfirst(str_replace('-', ' ', $sectionId)) . ' Section',
            'class' => $sectionId,
            'template' => 'default'
        ];
    }
    
    /**
     * Check if section should be displayed based on content availability
     */
    public static function shouldDisplaySection($requiredFields) {
        foreach ($requiredFields as $field) {
            if (getContent($field)) {
                return true;
            }
        }
        return false;
    }
}
?>