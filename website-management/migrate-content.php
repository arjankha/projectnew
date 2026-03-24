<?php
// Migration script to move JSON content to page_contents table
include '../includes/initial.php';

// Get database connection
$pdo = getDatabaseConnection();

try {
    // Get all pages with content
    $stmt = $pdo->query("SELECT id, content FROM website_pages WHERE content IS NOT NULL AND content != ''");
    $pages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $pdo->beginTransaction();
    
    foreach ($pages as $page) {
        $page_id = $page['id'];
        $content = json_decode($page['content'], true);
        
        if (!$content) continue;
        
        echo "Migrating page ID: $page_id\n";
        
        // Function to flatten nested arrays and save to page_contents
        function saveFieldsRecursive($pdo, $page_id, $data, $prefix = '') {
            foreach ($data as $key => $value) {
                $field_name = $prefix ? $prefix . '_' . $key : $key;
                
                if (is_array($value)) {
                    // Handle specific array structures
                    if ($key === 'cards' || $key === 'list') {
                        // For cards or list arrays, save each item with numbered keys
                        foreach ($value as $index => $item) {
                            if (is_array($item)) {
                                foreach ($item as $sub_key => $sub_value) {
                                    $sub_field_name = $prefix . '_' . $sub_key . '_' . ($index + 1);
                                    if (!empty($sub_value)) {
                                        $field_type = is_array($sub_value) ? 'json_array' : (strlen($sub_value) > 255 ? 'textarea' : 'text');
                                        $field_value = is_array($sub_value) ? json_encode($sub_value) : $sub_value;
                                        
                                        $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value), field_type = VALUES(field_type)");
                                        $stmt->execute([$page_id, $sub_field_name, $field_value, $field_type]);
                                    }
                                }
                            }
                        }
                    } elseif ($key === 'statistics') {
                        // Skip statistics as we've removed them
                        continue;
                    } else {
                        // Recursive call for nested objects
                        saveFieldsRecursive($pdo, $page_id, $value, $field_name);
                    }
                } else {
                    // Save simple fields
                    if (!empty($value)) {
                        $field_type = strlen($value) > 255 ? 'textarea' : 'text';
                        
                        $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value), field_type = VALUES(field_type)");
                        $stmt->execute([$page_id, $field_name, $value, $field_type]);
                    }
                }
            }
        }
        
        // Special handling for department data structure
        if (isset($content['dept_name'])) {
            $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
            $stmt->execute([$page_id, 'dept_name', $content['dept_name'], 'text']);
        }
        
        if (isset($content['description'])) {
            $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
            $stmt->execute([$page_id, 'dept_description', $content['description'], 'textarea']);
        }
        
        if (isset($content['department_contact'])) {
            $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
            $stmt->execute([$page_id, 'department_contact', $content['department_contact'], 'text']);
        }
        
        // Handle overview section
        if (isset($content['overview'])) {
            $overview = $content['overview'];
            
            if (isset($overview['subtitle'])) {
                $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
                $stmt->execute([$page_id, 'overview_subtitle', $overview['subtitle'], 'textarea']);
            }
            
            if (isset($overview['cards'])) {
                foreach ($overview['cards'] as $index => $card) {
                    $card_num = $index + 1;
                    if (isset($card['icon'])) {
                        $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
                        $stmt->execute([$page_id, "overview_icon_$card_num", $card['icon'], 'text']);
                    }
                    if (isset($card['title'])) {
                        $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
                        $stmt->execute([$page_id, "overview_title_$card_num", $card['title'], 'text']);
                    }
                    if (isset($card['content'])) {
                        $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
                        $stmt->execute([$page_id, "overview_content_$card_num", $card['content'], 'textarea']);
                    }
                }
            }
        }
        
        // Handle services section
        if (isset($content['services'])) {
            $services = $content['services'];
            
            if (isset($services['subtitle'])) {
                $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
                $stmt->execute([$page_id, 'services_subtitle', $services['subtitle'], 'textarea']);
            }
            
            if (isset($services['list']) && is_array($services['list'])) {
                $service_names = [];
                $service_descriptions = [];
                $service_images = [];
                
                foreach ($services['list'] as $service) {
                    $service_names[] = $service['name'] ?? '';
                    $service_descriptions[] = $service['description'] ?? '';
                    $service_images[] = $service['image'] ?? '';
                }
                
                $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
                $stmt->execute([$page_id, 'service_names', json_encode($service_names), 'json_array']);
                $stmt->execute([$page_id, 'service_descriptions', json_encode($service_descriptions), 'json_array']);
                $stmt->execute([$page_id, 'service_images', json_encode($service_images), 'json_array']);
            }
        }
        
        // Handle conditions section
        if (isset($content['conditions'])) {
            $conditions = $content['conditions'];
            
            if (isset($conditions['subtitle'])) {
                $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
                $stmt->execute([$page_id, 'conditions_subtitle', $conditions['subtitle'], 'textarea']);
            }
            
            if (isset($conditions['list']) && is_array($conditions['list'])) {
                $conditions_text = implode("\n", $conditions['list']);
                $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
                $stmt->execute([$page_id, 'conditions_list', $conditions_text, 'textarea']);
            }
        }
        
        // Handle FAQs section
        if (isset($content['faqs'])) {
            $faqs = $content['faqs'];
            
            if (isset($faqs['subtitle'])) {
                $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
                $stmt->execute([$page_id, 'faq_subtitle', $faqs['subtitle'], 'textarea']);
            }
            
            if (isset($faqs['list']) && is_array($faqs['list'])) {
                $faq_questions = [];
                $faq_answers = [];
                
                foreach ($faqs['list'] as $faq) {
                    $faq_questions[] = $faq['question'] ?? '';
                    $faq_answers[] = $faq['answer'] ?? '';
                }
                
                $stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)");
                $stmt->execute([$page_id, 'faq_questions', json_encode($faq_questions), 'json_array']);
                $stmt->execute([$page_id, 'faq_answers', json_encode($faq_answers), 'json_array']);
            }
        }
    }
    
    $pdo->commit();
    echo "Migration completed successfully!\n";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>