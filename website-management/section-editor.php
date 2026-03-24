<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check specific permission for content management
if (!hasPermission('website.access')) {
    header('HTTP/1.1 403 Forbidden');
    include '../403.php';
    exit;
}

// Get database connection
$pdo = getDatabaseConnection();

// Helper function to get content from database
function getContentFromDB($identifier) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT content FROM website_content_sections WHERE identifier = ? AND status = 'active'");
        $stmt->execute([$identifier]);
        $result = $stmt->fetch();
        return $result ? $result['content'] : '';
    } catch (Exception $e) {
        return '';
    }
}

// Helper function to get all sections for homepage only
function getAllSections() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM website_sections WHERE page = 'home' AND is_active = 1 ORDER BY display_order, name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

// Helper function to get content for a section
function getSectionContent($section_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM website_content_sections WHERE section_id = ? AND status = 'active' ORDER BY 
            CASE 
                WHEN identifier LIKE '%title%' THEN 1
                WHEN identifier LIKE '%description%' THEN 2
                WHEN identifier LIKE '%subtitle%' THEN 3
                WHEN identifier LIKE '%image%' THEN 4
                WHEN identifier LIKE '%cta%' THEN 5
                WHEN identifier LIKE '%link%' THEN 6
                ELSE 7
            END, identifier");
        $stmt->execute([$section_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

// Helper function to organize content by type
function organizeContentByType($content) {
    $organized = [
        'basic' => [],
        'hero_slides' => [],
        'cards' => [],
        'features' => [],
        'stats' => [],
        'missions' => [],
        'visions' => [],
        'values' => [],
        'services' => [],
        'steps' => [],
        'points' => [],
        'testimonials' => [],
        'other' => []
    ];
    
    foreach ($content as $item) {
        $id = $item['identifier'];
        
        // Hero Slides
        if (strpos($id, 'hero_slide') === 0) {
            $slide_num = preg_replace('/.*hero_slide(\d+).*/', '$1', $id);
            $field = preg_replace('/hero_slide\d+_/', '', $id);
            $organized['hero_slides'][$slide_num][$field] = $item;
        }
        // Quick Access Cards (Emergency, OPD, Appointment)
        elseif (strpos($id, 'emergency_') === 0 || strpos($id, 'opd_') === 0 || strpos($id, 'appointment_') === 0) {
            $card_type = explode('_', $id)[0];
            $field = str_replace($card_type . '_', '', $id);
            $organized['cards'][$card_type][$field] = $item;
        }
        // Services
        elseif (strpos($id, 'service') === 0 && preg_match('/service(\d+)_(.+)/', $id, $matches)) {
            $service_num = $matches[1];
            $field = $matches[2];
            $organized['services'][$service_num][$field] = $item;
        }
        // How It Works Steps
        elseif (strpos($id, 'how_it_works_step') === 0) {
            $step_num = preg_replace('/.*step(\d+).*/', '$1', $id);
            $field = preg_replace('/how_it_works_step\d+_/', '', $id);
            $organized['steps'][$step_num][$field] = $item;
        }
        // Why Choose Points
        elseif (strpos($id, 'why_choose_point') === 0) {
            $point_num = preg_replace('/.*point(\d+).*/', '$1', $id);
            $field = preg_replace('/why_choose_point\d+_/', '', $id);
            $organized['points'][$point_num][$field] = $item;
        }
        // Statistics (but not mission stats)
        elseif (strpos($id, 'stat') !== false && strpos($id, 'missionvission') === false && preg_match('/stat(\d+)_(.+)/', $id, $matches)) {
            $stat_num = $matches[1];
            $field = $matches[2];
            $organized['stats'][$stat_num][$field] = $item;
        }
        // Mission fields
        elseif (strpos($id, 'missionvission_mission') === 0 && strpos($id, '_vision') === false) {
            if ($id === 'missionvission_mission_content') {
                $mission_num = '1';
                $field = 'content';
            } elseif (preg_match('/missionvission_mission(\d+)_(.+)/', $id, $matches)) {
                $mission_num = $matches[1];
                $field = $matches[2];
            } else {
                $mission_num = '1';
                $field = str_replace('missionvission_mission_', '', $id);
            }
            $organized['missions'][$mission_num][$field] = $item;
        }
        // Vision fields
        elseif (strpos($id, 'missionvission_vision') === 0) {
            if ($id === 'missionvission_vision_content') {
                $vision_num = '1';
                $field = 'content';
            } elseif (preg_match('/missionvission_vision(\d+)_(.+)/', $id, $matches)) {
                $vision_num = $matches[1];
                $field = $matches[2];
            } else {
                $vision_num = '1';
                $field = str_replace('missionvission_vision_', '', $id);
            }
            $organized['visions'][$vision_num][$field] = $item;
        }
        // Core Values
        elseif (strpos($id, 'missionvission_value') === 0) {
            $value_num = preg_replace('/.*value(\d+).*/', '$1', $id);
            $field = preg_replace('/missionvission_value\d+_/', '', $id);
            $organized['values'][$value_num][$field] = $item;
        }
        // Testimonials
        elseif (strpos($id, 'testimonial') === 0 && preg_match('/testimonial(\d+)_(.+)/', $id, $matches)) {
            $testimonial_num = $matches[1];
            $field = $matches[2];
            $organized['testimonials'][$testimonial_num][$field] = $item;
        }
        // Basic section headers and content
        elseif (in_array($id, [
            'about_title', 'about_description', 'about_subtitle', 'about_content1', 'about_content2', 'about_image',
            'services_title', 'services_description', 'services_subtitle', 'services_content',
            'achievements_title', 'achievements_description', 'achievements_background_image',
            'missionvission_title', 'missionvission_subtitle', 'missionvission_intro_text', 'missionvission_values_title',
            'why_choose_title', 'why_choose_description', 'why_choose_subtitle',
            'how_it_works_title', 'how_it_works_description', 'how_it_works_image', 'how_it_works_link',
            'testimonials_title', 'testimonials_subtitle', 'testimonials_description'
        ])) {
            $organized['basic'][] = $item;
        }
        // Everything else
        else {
            $organized['other'][] = $item;
        }
    }
    
    return $organized;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'save_content') {
            $section_id = $_POST['section_id'];
            $content_data = $_POST['content'] ?? [];
            
            // Handle image uploads
            if (isset($_FILES['images'])) {
                $upload_dir = '../uploads/sections/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                foreach ($_FILES['images']['name'] as $identifier => $filename) {
                    if ($_FILES['images']['error'][$identifier] === UPLOAD_ERR_OK && !empty($filename)) {
                        $file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                        
                        if (in_array($file_extension, $allowed_extensions)) {
                            $new_filename = $identifier . '_' . time() . '.' . $file_extension;
                            $upload_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['images']['tmp_name'][$identifier], $upload_path)) {
                                $content_data[$identifier] = 'uploads/sections/' . $new_filename;
                            }
                        }
                    }
                }
            }
            
            foreach ($content_data as $identifier => $content) {
                // Allow empty content updates (to clear fields) unless it's an image field without upload
                $skip_update = false;
                if (empty($content) && strpos($identifier, 'image') !== false && !isset($_FILES['images']['name'][$identifier])) {
                    $skip_update = true;
                }
                if ($skip_update) continue;
                
                // Check if content exists
                $stmt = $pdo->prepare("SELECT id FROM website_content_sections WHERE identifier = ?");
                $stmt->execute([$identifier]);
                
                if ($stmt->fetch()) {
                    // Update existing
                    $stmt = $pdo->prepare("UPDATE website_content_sections SET content = ?, updated_at = NOW() WHERE identifier = ?");
                    $stmt->execute([$content, $identifier]);
                } else {
                    // Create new
                    $name = ucfirst(str_replace(['_', '-'], ' ', $identifier));
                    $content_type = (strpos($identifier, 'image') !== false) ? 'image' : 'text';
                    $stmt = $pdo->prepare("INSERT INTO website_content_sections (identifier, name, content, section_id, content_type, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 'active', NOW(), NOW())");
                    $stmt->execute([$identifier, $name, $content, $section_id, $content_type]);
                }
            }
            
            $success_message = "Section content updated successfully!";
        } elseif ($action === 'save_section') {
            $section_data = [
                'name' => $_POST['name'],
                'identifier' => $_POST['identifier'],
                'page' => $_POST['page'],
                'description' => $_POST['description'],
                'display_order' => $_POST['display_order'],
                'is_active' => isset($_POST['is_active']) ? 1 : 0
            ];
            
            if (isset($_POST['section_id']) && !empty($_POST['section_id'])) {
                // Update existing section
                $stmt = $pdo->prepare("UPDATE website_sections SET name = ?, identifier = ?, page = ?, description = ?, display_order = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$section_data['name'], $section_data['identifier'], $section_data['page'], $section_data['description'], $section_data['display_order'], $section_data['is_active'], $_POST['section_id']]);
                $success_message = "Section updated successfully!";
            } else {
                // Create new section
                $stmt = $pdo->prepare("INSERT INTO website_sections (name, identifier, page, description, display_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$section_data['name'], $section_data['identifier'], $section_data['page'], $section_data['description'], $section_data['display_order'], $section_data['is_active']]);
                $success_message = "Section created successfully!";
            }
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

$sections = getAllSections();
$current_section_id = $_GET['section_id'] ?? ($sections[0]['id'] ?? null);
$current_section = null;
$section_content = [];
$organized_content = [];

if ($current_section_id) {
    foreach ($sections as $section) {
        if ($section['id'] == $current_section_id) {
            $current_section = $section;
            break;
        }
    }
    $section_content = getSectionContent($current_section_id);
    $organized_content = organizeContentByType($section_content);
}

// Function to render content field based on type
function renderContentField($content) {
    $identifier = htmlspecialchars($content['identifier']);
    $name = htmlspecialchars($content['name']);
    $value = htmlspecialchars($content['content']);
    $is_image = strpos($identifier, 'image') !== false || $content['content_type'] === 'image';
    $is_textarea = $content['content_type'] === 'textarea' || strlen($content['content']) > 100 || strpos($identifier, 'description') !== false || strpos($identifier, 'content') !== false;
    $is_icon = strpos($identifier, 'icon') !== false;
    
    $output = '<div class="mb-3 p-3 border-start border-primary border-3 bg-light rounded">';
    $output .= '<label class="form-label fw-bold text-dark">';
    $output .= $name;
    $output .= '<span class="badge bg-secondary ms-2 small">' . $identifier . '</span>';
    $output .= '</label>';
    
    if ($is_image) {
        $output .= '<div class="row">';
        $output .= '<div class="col-md-8">';
        $output .= '<input type="file" class="form-control mb-2" name="images[' . $identifier . ']" accept="image/*">';
        $output .= '<input type="text" class="form-control" name="content[' . $identifier . ']" value="' . $value . '" placeholder="Or enter image URL">';
        $output .= '</div>';
        $output .= '<div class="col-md-4">';
        if (!empty($content['content'])) {
            $output .= '<img src="../' . $value . '" alt="Current image" class="img-thumbnail" style="max-width: 120px; max-height: 80px;">';
        }
        $output .= '</div>';
        $output .= '</div>';
    } elseif ($is_icon) {
        $output .= '<div class="input-group">';
        $output .= '<span class="input-group-text"><i class="' . $value . '"></i></span>';
        $output .= '<input type="text" class="form-control" name="content[' . $identifier . ']" value="' . $value . '" placeholder="fas fa-icon-name">';
        $output .= '</div>';
        $output .= '<small class="form-text text-muted">Enter Font Awesome icon class (e.g., fas fa-heart)</small>';
    } elseif ($is_textarea) {
        $output .= '<textarea class="form-control" name="content[' . $identifier . ']" rows="3">' . $value . '</textarea>';
    } else {
        $output .= '<input type="text" class="form-control" name="content[' . $identifier . ']" value="' . $value . '">';
    }
    
    $output .= '</div>';
    return $output;
}

$page_title = 'Website Section Editor';
?>

<div class="page-inner">
    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
        <div>
            <h3 class="fw-bold mb-3">
                <i class="fas fa-layer-group me-2"></i>
                Website Section Editor
            </h3>
            <h6 class="op-7 mb-2">Manage all website sections and their content</h6>
        </div>
        <div class="ms-md-auto py-2 py-md-0">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newSectionModal">
                <i class="fas fa-plus me-2"></i>New Section
            </button>
        </div>
    </div>

    <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?= $success_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?= $error_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Section Navigation -->
        <div class="col-md-3">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0"><i class="fas fa-list me-2"></i>Sections</h6>
                </div>
                <div class="card-body p-2">
                    <?php foreach ($sections as $section): ?>
                        <a href="?section_id=<?= $section['id'] ?>" 
                           class="btn btn-sm w-100 mb-2 text-start <?= $section['id'] == $current_section_id ? 'btn-primary' : 'btn-outline-secondary' ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong><?= htmlspecialchars($section['name']) ?></strong>
                                    <span class="badge badge-light ms-1"><?= htmlspecialchars($section['page']) ?></span>
                                    <?php if ($section['display_order'] > 0): ?>
                                        <span class="badge badge-info ms-1"><?= $section['display_order'] ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!$section['is_active']): ?>
                                    <span class="badge badge-secondary">Inactive</span>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted"><?= htmlspecialchars($section['description']) ?></small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Content Editor -->
        <div class="col-md-9">
            <?php if ($current_section): ?>
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="card-title mb-1"><i class="fas fa-edit me-2"></i><?= htmlspecialchars($current_section['name']) ?></h5>
                            <p class="card-text text-muted mb-1"><?= htmlspecialchars($current_section['description']) ?></p>
                            <small class="text-info">
                                <i class="fas fa-code me-1"></i>
                                Section ID: <?= $current_section['identifier'] ?>
                            </small>
                        </div>
                        <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#editSectionModal">
                            <i class="fas fa-cog me-1"></i>Edit Section
                        </button>
                    </div>

                    <div class="card-body">

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="save_content">
                        <input type="hidden" name="section_id" value="<?= $current_section['id'] ?>">

                        <?php if (empty($section_content)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No content fields found for this section. You can add content fields by creating content with identifiers that match this section.
                            </div>
                        <?php else: ?>
                            
                            <?php if (!empty($organized_content['basic'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
                                </div>
                                <div class="card-body">
                                    <?php foreach ($organized_content['basic'] as $content): ?>
                                        <?php echo renderContentField($content); ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['hero_slides'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-images me-2"></i>Hero Slides</h6>
                                </div>
                                <div class="card-body">
                                    <?php foreach ($organized_content['hero_slides'] as $slide_num => $slide_fields): ?>
                                        <div class="border border-success rounded p-3 mb-3 bg-light">
                                            <h6 class="text-success mb-3"><i class="fas fa-image me-2"></i>Slide <?= $slide_num ?></h6>
                                            <?php
                                            $field_order = ['tag', 'title', 'description', 'image', 'cta_text', 'cta_link', 'secondary_text', 'secondary_link'];
                                            foreach ($field_order as $field) {
                                                if (isset($slide_fields[$field])) {
                                                    echo renderContentField($slide_fields[$field]);
                                                }
                                            }
                                            ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['cards'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-th-large me-2"></i>Quick Access Cards</h6>
                                </div>
                                <div class="card-body">
                                    <?php foreach ($organized_content['cards'] as $card_type => $card_fields): ?>
                                        <div class="border border-info rounded p-3 mb-3 bg-light">
                                            <h6 class="text-info mb-3">
                                                <i class="fas fa-<?= $card_type === 'emergency' ? 'ambulance' : ($card_type === 'opd' ? 'clock' : 'calendar-plus') ?> me-2"></i>
                                                <?= ucfirst(str_replace('_', ' ', $card_type)) ?> Card
                                            </h6>
                                            <?php
                                            $field_order = ['status', 'title', 'description', 'contact', 'weekdays_label', 'weekdays_time', 'weekend_label', 'weekend_time', 'info', 'feature1', 'feature2', 'link', 'button_text'];
                                            foreach ($field_order as $field) {
                                                if (isset($card_fields[$field])) {
                                                    echo renderContentField($card_fields[$field]);
                                                }
                                            }
                                            ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['stats'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-chart-bar me-2"></i>Statistics</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach ($organized_content['stats'] as $stat_num => $stat_fields): ?>
                                            <div class="col-md-6">
                                                <div class="border border-warning rounded p-3 mb-3 bg-light">
                                                    <h6 class="text-warning mb-3"><i class="fas fa-hashtag me-2"></i>Statistic <?= $stat_num ?></h6>
                                                    <?php
                                                    foreach (['number', 'label'] as $field) {
                                                        if (isset($stat_fields[$field])) {
                                                            echo renderContentField($stat_fields[$field]);
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['features'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-star me-2"></i>Features & Points</h6>
                                </div>
                                <div class="card-body">
                                    <?php foreach ($organized_content['features'] as $feature_type => $feature_groups): ?>
                                        <h6 class="text-primary mt-3 mb-3">
                                            <i class="fas fa-<?= $feature_type === 'why_choose' ? 'check-circle' : 'list-ol' ?> me-2"></i>
                                            <?= ucfirst(str_replace('_', ' ', $feature_type)) ?>
                                        </h6>
                                        <div class="row">
                                            <?php foreach ($feature_groups as $point_num => $point_fields): ?>
                                                <div class="col-md-6">
                                                    <div class="border border-primary rounded p-3 mb-3 bg-light">
                                                        <h6 class="text-primary mb-3">
                                                            <i class="fas fa-<?= $feature_type === 'why_choose' ? 'thumbs-up' : 'step-forward' ?> me-2"></i>
                                                            <?= $feature_type === 'why_choose' ? 'Point' : 'Step' ?> <?= $point_num ?>
                                                        </h6>
                                                        <?php
                                                        foreach (['title', 'description', 'icon'] as $field) {
                                                            if (isset($point_fields[$field])) {
                                                                echo renderContentField($point_fields[$field]);
                                                            }
                                                        }
                                                        ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['missions'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-heartbeat me-2"></i>Missions</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php 
                                        ksort($organized_content['missions']); // Sort by mission number
                                        foreach ($organized_content['missions'] as $mission_num => $mission_fields): 
                                        ?>
                                            <div class="col-md-6">
                                                <div class="border border-success rounded p-3 mb-3 bg-light">
                                                    <h6 class="text-success mb-3">
                                                        <i class="fas fa-heartbeat me-2"></i>Mission <?= $mission_num ?>
                                                    </h6>
                                                    <?php
                                                    $field_order = ['content'];
                                                    foreach ($field_order as $field) {
                                                        if (isset($mission_fields[$field])) {
                                                            echo renderContentField($mission_fields[$field]);
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['visions'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-eye me-2"></i>Visions</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php 
                                        ksort($organized_content['visions']); // Sort by vision number
                                        foreach ($organized_content['visions'] as $vision_num => $vision_fields): 
                                        ?>
                                            <div class="col-md-6">
                                                <div class="border border-info rounded p-3 mb-3 bg-light">
                                                    <h6 class="text-info mb-3">
                                                        <i class="fas fa-eye me-2"></i>Vision <?= $vision_num ?>
                                                    </h6>
                                                    <?php
                                                    $field_order = ['content', 'goal1', 'goal2'];
                                                    foreach ($field_order as $field) {
                                                        if (isset($vision_fields[$field])) {
                                                            echo renderContentField($vision_fields[$field]);
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['values'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-heart me-2"></i>Core Values</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php 
                                        ksort($organized_content['values']); // Sort by value number
                                        foreach ($organized_content['values'] as $value_num => $value_fields): 
                                        ?>
                                            <div class="col-md-4">
                                                <div class="border border-warning rounded p-3 mb-3 bg-light">
                                                    <h6 class="text-warning mb-3">
                                                        <i class="fas fa-heart me-2"></i>Value <?= $value_num ?>
                                                    </h6>
                                                    <?php
                                                    $field_order = ['icon', 'title', 'description'];
                                                    foreach ($field_order as $field) {
                                                        if (isset($value_fields[$field])) {
                                                            echo renderContentField($value_fields[$field]);
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['services'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-stethoscope me-2"></i>Services</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php 
                                        ksort($organized_content['services']);
                                        foreach ($organized_content['services'] as $service_num => $service_fields): 
                                        ?>
                                            <div class="col-md-6">
                                                <div class="border border-primary rounded p-3 mb-3 bg-light">
                                                    <h6 class="text-primary mb-3">
                                                        <i class="fas fa-medical-cross me-2"></i>Service <?= $service_num ?>
                                                    </h6>
                                                    <?php
                                                    $field_order = ['icon', 'title', 'description', 'image', 'link'];
                                                    foreach ($field_order as $field) {
                                                        if (isset($service_fields[$field])) {
                                                            echo renderContentField($service_fields[$field]);
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['steps'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-list-ol me-2"></i>How It Works Steps</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php 
                                        ksort($organized_content['steps']);
                                        foreach ($organized_content['steps'] as $step_num => $step_fields): 
                                        ?>
                                            <div class="col-md-4">
                                                <div class="border border-info rounded p-3 mb-3 bg-light">
                                                    <h6 class="text-info mb-3">
                                                        <i class="fas fa-step-forward me-2"></i>Step <?= $step_num ?>
                                                    </h6>
                                                    <?php
                                                    $field_order = ['icon', 'title', 'description'];
                                                    foreach ($field_order as $field) {
                                                        if (isset($step_fields[$field])) {
                                                            echo renderContentField($step_fields[$field]);
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['points'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-check-circle me-2"></i>Why Choose Us Points</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php 
                                        ksort($organized_content['points']);
                                        foreach ($organized_content['points'] as $point_num => $point_fields): 
                                        ?>
                                            <div class="col-md-6">
                                                <div class="border border-success rounded p-3 mb-3 bg-light">
                                                    <h6 class="text-success mb-3">
                                                        <i class="fas fa-thumbs-up me-2"></i>Point <?= $point_num ?>
                                                    </h6>
                                                    <?php
                                                    $field_order = ['icon', 'title', 'description'];
                                                    foreach ($field_order as $field) {
                                                        if (isset($point_fields[$field])) {
                                                            echo renderContentField($point_fields[$field]);
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['testimonials'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-quote-left me-2"></i>Testimonials</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php 
                                        ksort($organized_content['testimonials']);
                                        foreach ($organized_content['testimonials'] as $testimonial_num => $testimonial_fields): 
                                        ?>
                                            <div class="col-md-6">
                                                <div class="border border-warning rounded p-3 mb-3 bg-light">
                                                    <h6 class="text-warning mb-3">
                                                        <i class="fas fa-user me-2"></i>Testimonial <?= $testimonial_num ?>
                                                    </h6>
                                                    <?php
                                                    $field_order = ['name', 'designation', 'rating', 'content', 'image'];
                                                    foreach ($field_order as $field) {
                                                        if (isset($testimonial_fields[$field])) {
                                                            echo renderContentField($testimonial_fields[$field]);
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($organized_content['other'])): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-ellipsis-h me-2"></i>Other Content</h6>
                                </div>
                                <div class="card-body">
                                    <?php foreach ($organized_content['other'] as $content): ?>
                                        <?php echo renderContentField($content); ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i>Save All Section Content
                                </button>
                            </div>
                        <?php endif; ?>
                    </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-layer-group fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Section Selected</h5>
                        <p class="text-muted">Select a section from the navigation to start editing its content.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- New Section Modal -->
<div class="modal fade" id="newSectionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="save_section">
                
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus me-2"></i>Create New Section
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Section Name *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Identifier *</label>
                        <input type="text" class="form-control" name="identifier" required>
                        <small class="text-muted">Unique identifier for this section (no spaces, lowercase)</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Page</label>
                        <select class="form-control" name="page">
                            <option value="home" selected>Homepage</option>
                        </select>
                        <small class="text-muted">Sections created here are for the homepage. Use Academics Editor for academics page.</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Display Order</label>
                        <input type="number" class="form-control" name="display_order" value="0">
                    </div>
                    
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="is_active" checked>
                        <label class="form-check-label">Active</label>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Create Section
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Section Modal -->
<?php if ($current_section): ?>
<div class="modal fade" id="editSectionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="save_section">
                <input type="hidden" name="section_id" value="<?= $current_section['id'] ?>">
                
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2"></i>Edit Section
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Section Name *</label>
                        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($current_section['name']) ?>" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Identifier *</label>
                        <input type="text" class="form-control" name="identifier" value="<?= htmlspecialchars($current_section['identifier']) ?>" required>
                        <small class="text-muted">Unique identifier for this section (no spaces, lowercase)</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Page</label>
                        <input type="hidden" name="page" value="home">
                        <input type="text" class="form-control" value="Homepage" disabled>
                        <small class="text-muted">This editor is for homepage sections only.</small>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($current_section['description']) ?></textarea>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label class="form-label">Display Order</label>
                        <input type="number" class="form-control" name="display_order" value="<?= $current_section['display_order'] ?>">
                    </div>
                    
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="is_active" <?= $current_section['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label">Active</label>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update Section
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/final.php'; ?>