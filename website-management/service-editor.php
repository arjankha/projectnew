<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check specific permission for page management
if (!hasPermission('website.access')) {
    header('HTTP/1.1 403 Forbidden');
    include '../403.php';
    exit;
}

// Get database connection
$pdo = getDatabaseConnection();

// Get page ID to edit
$page_id = $_GET['id'] ?? null;
$page = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page_id) {
    try {
        // Handle image uploads
        $feature_image = $_POST['feature_image'] ?? '';
        $cover_image = $_POST['cover_image'] ?? '';
        
        if (isset($_FILES['images'])) {
            $upload_dir = '../uploads/services/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Initialize arrays to track uploaded images
            if (!isset($_POST['uploaded_subservice_images'])) {
                $_POST['uploaded_subservice_images'] = [];
            }
            if (!isset($_POST['uploaded_section_images'])) {
                $_POST['uploaded_section_images'] = [];
            }
            
            foreach ($_FILES['images']['name'] as $identifier => $filename) {
                if ($_FILES['images']['error'][$identifier] === UPLOAD_ERR_OK && !empty($filename)) {
                    $file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    
                    if (in_array($file_extension, $allowed_extensions)) {
                        $new_filename = $identifier . '_' . time() . '.' . $file_extension;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['images']['tmp_name'][$identifier], $upload_path)) {
                            $relative_path = 'uploads/services/' . $new_filename;
                            if ($identifier === 'feature_image') {
                                $feature_image = $relative_path;
                            } elseif ($identifier === 'cover_image') {
                                $cover_image = $relative_path;
                            } elseif (strpos($identifier, 'section_') === 0) {
                                $section_index = (int)str_replace('section_', '', $identifier);
                                $_POST['uploaded_section_images'][$section_index] = $relative_path;
                            } elseif (strpos($identifier, 'subservice_') === 0) {
                                $subservice_index = (int)str_replace('subservice_', '', $identifier);
                                $_POST['uploaded_subservice_images'][$subservice_index] = $relative_path;
                            }
                        }
                    }
                }
            }
        }
        
        // Clean empty image values
        $feature_image = !empty($feature_image) ? trim($feature_image) : null;
        $cover_image = !empty($cover_image) ? trim($cover_image) : null;
        
        // Check if page is static before allowing updates
        $check_stmt = $pdo->prepare("SELECT static, title FROM website_pages WHERE id = ?");
        $check_stmt->execute([$page_id]);
        $existing_page = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing_page && $existing_page['static'] == 1) {
            throw new Exception("Cannot edit static page '" . $existing_page['title'] . "'. Static pages are protected from modification.");
        }
        
        // Define all form fields that should be saved
        $form_fields = [
            'service_name' => $_POST['service_name'] ?? '',
            'service_description' => $_POST['service_description'] ?? '',
            'cover_image' => $cover_image,
            'services_intro_subtitle' => $_POST['services_intro_subtitle'] ?? '',
            'faq_subtitle' => $_POST['faq_subtitle'] ?? ''
        ];
        
        // Start database transaction
        $pdo->beginTransaction();
        
        try {
            // Update main page record
            $stmt = $pdo->prepare("UPDATE website_pages SET 
                title = ?, 
                featured_image = ?,
                cover_image = ?,
                template = 'service',
                page_type = 'service',
                updated_at = NOW() 
                WHERE id = ?");
            
            $stmt->execute([
                $_POST['service_name'],
                $feature_image,
                $cover_image,
                $page_id
            ]);
            
            // Delete existing page content fields for this page
            $delete_stmt = $pdo->prepare("DELETE FROM page_contents WHERE page_id = ?");
            $delete_stmt->execute([$page_id]);
            
            // Insert all form fields into page_contents table
            $insert_stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?)");
            
            foreach ($form_fields as $field_name => $field_value) {
                if ($field_value !== '' && $field_value !== null) {
                    $field_type = 'text';
                    if (in_array($field_name, ['service_description'])) {
                        $field_type = 'textarea';
                    }
                    $insert_stmt->execute([$page_id, $field_name, $field_value, $field_type]);
                }
            }
            
            // Handle Dynamic Sections
            if (!empty($_POST['section_titles']) && is_array($_POST['section_titles'])) {
                $section_titles = array_filter($_POST['section_titles']);
                $section_descriptions = $_POST['section_descriptions'] ?? [];
                $section_images = $_POST['section_images'] ?? [];
                
                // Merge uploaded section images - uploaded images override existing ones
                if (isset($_POST['uploaded_section_images']) && is_array($_POST['uploaded_section_images'])) {
                    foreach ($_POST['uploaded_section_images'] as $idx => $path) {
                        if (!empty($path)) {
                            $section_images[$idx] = $path;
                        }
                    }
                }
                
                if (!empty($section_titles)) {
                    $insert_stmt->execute([$page_id, 'section_titles', json_encode(array_values($section_titles)), 'json']);
                    $insert_stmt->execute([$page_id, 'section_descriptions', json_encode(array_values($section_descriptions)), 'json']);
                    $insert_stmt->execute([$page_id, 'section_images', json_encode(array_values($section_images)), 'json']);
                }
            }
            
            // Handle Sub-services List
            if (!empty($_POST['subservice_names']) && is_array($_POST['subservice_names'])) {
                $subservice_names = array_filter($_POST['subservice_names']);
                $subservice_descriptions = $_POST['subservice_descriptions'] ?? [];
                $subservice_images = $_POST['subservice_images'] ?? [];
                
                // Merge uploaded images - uploaded images override existing ones
                if (isset($_POST['uploaded_subservice_images']) && is_array($_POST['uploaded_subservice_images'])) {
                    foreach ($_POST['uploaded_subservice_images'] as $idx => $path) {
                        if (!empty($path)) {
                            $subservice_images[$idx] = $path;
                        }
                    }
                }
                
                if (!empty($subservice_names)) {
                    $insert_stmt->execute([$page_id, 'subservice_names', json_encode(array_values($subservice_names)), 'json']);
                    $insert_stmt->execute([$page_id, 'subservice_descriptions', json_encode(array_values($subservice_descriptions)), 'json']);
                    $insert_stmt->execute([$page_id, 'subservice_images', json_encode(array_values($subservice_images)), 'json']);
                }
            }
            
            // Handle FAQs
            if (!empty($_POST['faq_questions']) && is_array($_POST['faq_questions'])) {
                $faq_questions = array_filter($_POST['faq_questions']);
                $faq_answers = $_POST['faq_answers'] ?? [];
                
                if (!empty($faq_questions)) {
                    $insert_stmt->execute([$page_id, 'faq_questions', json_encode(array_values($faq_questions)), 'json']);
                    $insert_stmt->execute([$page_id, 'faq_answers', json_encode(array_values($faq_answers)), 'json']);
                }
            }
            
            // Commit transaction
            $pdo->commit();
            
            header("Location: service-editor.php?id=" . $page_id . "&success=1");
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
    } catch (Exception $e) {
        $error_message = "Error saving: " . $e->getMessage();
    }
}

// Load page data
if ($page_id) {
    $stmt = $pdo->prepare("SELECT * FROM website_pages WHERE id = ? AND page_type = 'service'");
    $stmt->execute([$page_id]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$page) {
        header("Location: page-management.php?error=" . urlencode("Service page not found"));
        exit;
    }
} else {
    header("Location: page-management.php?error=" . urlencode("No page ID specified"));
    exit;
}

// Load page contents
$service_data = [];
$stmt = $pdo->prepare("SELECT field_name, field_value, field_type FROM page_contents WHERE page_id = ?");
$stmt->execute([$page_id]);
$contents = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($contents as $content) {
    $value = $content['field_value'];
    if ($content['field_type'] === 'json') {
        $decoded = json_decode($value, true);
        $service_data[$content['field_name']] = $decoded !== null ? $decoded : $value;
    } else {
        $service_data[$content['field_name']] = $value;
    }
}

// Check for success message
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success_message = "Service content saved successfully!";
}

// Helper function to get service field value
function getServiceValue($data, $field, $default = '') {
    if (isset($data[$field])) {
        return $data[$field];
    }
    return $default;
}

$page_title = 'Service Editor - ' . htmlspecialchars($page['title']);
?>

<style>
.section-card {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    overflow: hidden;
}
.section-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 16px 20px;
    border-bottom: 1px solid #e9ecef;
    cursor: pointer;
}
.section-header:hover {
    background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
}
.section-title {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 12px;
}
.section-toggle {
    margin-left: auto;
    transition: transform 0.3s ease;
}
.section-card.collapsed .section-toggle {
    transform: rotate(180deg);
}
.section-card.collapsed .section-body {
    display: none;
}
.section-body {
    padding: 20px;
}
.icon-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}
.icon-basic { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.icon-sections { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
.icon-services { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
.icon-faq { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }

.dynamic-item {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 12px;
    position: relative;
}
.dynamic-item .item-header {
    display: flex;
    align-items: center;
    margin-bottom: 12px;
}
.dynamic-item .item-number {
    background: #667eea;
    color: white;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 600;
    margin-right: 12px;
}
.dynamic-item .remove-btn {
    position: absolute;
    top: 10px;
    right: 10px;
}
.add-item-btn {
    border: 2px dashed #dee2e6;
    background: transparent;
    color: #6c757d;
    padding: 12px 24px;
    border-radius: 8px;
    transition: all 0.3s ease;
}
.add-item-btn:hover {
    border-color: #667eea;
    color: #667eea;
    background: rgba(102, 126, 234, 0.05);
}
.image-preview {
    max-width: 120px;
    max-height: 80px;
    border-radius: 8px;
    object-fit: cover;
}
</style>

<div class="page-inner">
    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
        <div>
            <h3 class="fw-bold mb-3">
                <i class="fas fa-concierge-bell me-2"></i>
                Service Content Editor
            </h3>
            <h6 class="op-7 mb-2">Editing: <?= htmlspecialchars($page['title']) ?></h6>
        </div>
        <div class="ms-md-auto py-2 py-md-0">
            <a href="page-management.php" class="btn btn-secondary btn-round me-2">
                <i class="fas fa-arrow-left"></i> Back to Pages
            </a>
            <a href="../public/page.php?page=<?= urlencode($page['slug']) ?>" target="_blank" class="btn btn-outline-primary btn-round me-2">
                <i class="fas fa-eye"></i> Preview
            </a>
            <button type="submit" form="serviceForm" class="btn btn-primary btn-round">
                <i class="fas fa-save"></i> Save Service
            </button>
        </div>
    </div>

    <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i>
            <?= $success_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= $error_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-12">
            <form id="serviceForm" method="POST" enctype="multipart/form-data">
                
                <!-- Basic Information Section -->
                <div class="section-card">
                    <div class="section-header" onclick="toggleSection(this)">
                        <h5 class="section-title">
                            <span class="icon-circle icon-basic text-white">
                                <i class="fas fa-info-circle"></i>
                            </span>
                            Basic Information
                            <i class="fas fa-chevron-up section-toggle"></i>
                        </h5>
                    </div>
                    <div class="section-body">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-bold">Service Name *</label>
                                <input type="text" class="form-control form-control-lg" name="service_name" 
                                       placeholder="e.g., Outpatient Department (OPD)" 
                                       value="<?= htmlspecialchars(getServiceValue($service_data, 'service_name', $page['title'])) ?>" required>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-bold">Description *</label>
                                <textarea class="form-control" name="service_description" rows="4" 
                                         placeholder="Provide a comprehensive description of this service..." required><?= htmlspecialchars(getServiceValue($service_data, 'service_description', '')) ?></textarea>
                                <small class="form-text text-muted">This will be displayed as the main description on the service page</small>
                            </div>
                            
                            <!-- Feature Image -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Feature Image</label>
                                <div class="row align-items-end">
                                    <div class="col-md-8">
                                        <input type="file" class="form-control mb-2" name="images[feature_image]" accept="image/*">
                                        <input type="text" class="form-control" name="feature_image" 
                                               value="<?= htmlspecialchars($page['featured_image'] ?? '') ?>" 
                                               placeholder="Or enter image URL">
                                    </div>
                                    <div class="col-md-4">
                                        <?php if (!empty($page['featured_image'])): ?>
                                            <img src="../<?= htmlspecialchars($page['featured_image']) ?>" 
                                                 alt="Feature Image" class="image-preview">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Cover Image -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Cover Image</label>
                                <div class="row align-items-end">
                                    <div class="col-md-8">
                                        <input type="file" class="form-control mb-2" name="images[cover_image]" accept="image/*">
                                        <input type="text" class="form-control" name="cover_image" 
                                               value="<?= htmlspecialchars($page['cover_image'] ?? '') ?>" 
                                               placeholder="Or enter image URL">
                                    </div>
                                    <div class="col-md-4">
                                        <?php if (!empty($page['cover_image'])): ?>
                                            <img src="../<?= htmlspecialchars($page['cover_image']) ?>" 
                                                 alt="Cover Image" class="image-preview">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dynamic Sections -->
                <div class="section-card">
                    <div class="section-header" onclick="toggleSection(this)">
                        <h5 class="section-title">
                            <span class="icon-circle icon-sections text-white">
                                <i class="fas fa-layer-group"></i>
                            </span>
                            Content Sections
                            <i class="fas fa-chevron-up section-toggle"></i>
                        </h5>
                    </div>
                    <div class="section-body">
                        <p class="text-muted mb-3">Add custom content sections to describe different aspects of this service</p>
                        
                        <div id="sectionsContainer">
                            <?php 
                            $section_titles = getServiceValue($service_data, 'section_titles', []);
                            $section_descriptions = getServiceValue($service_data, 'section_descriptions', []);
                            $section_images = getServiceValue($service_data, 'section_images', []);
                            
                            if (!empty($section_titles) && is_array($section_titles)):
                                foreach ($section_titles as $index => $title):
                            ?>
                            <div class="dynamic-item" data-type="section">
                                <div class="item-header">
                                    <span class="item-number"><?= $index + 1 ?></span>
                                    <strong>Section</strong>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger remove-btn" onclick="removeItem(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <div class="row">
                                    <div class="col-md-12 mb-2">
                                        <label class="form-label">Section Title *</label>
                                        <input type="text" class="form-control" name="section_titles[]" 
                                               value="<?= htmlspecialchars($title) ?>" placeholder="Section Title" required>
                                    </div>
                                    <div class="col-md-12 mb-2">
                                        <label class="form-label">Section Description</label>
                                        <textarea class="form-control" name="section_descriptions[]" rows="3" 
                                                  placeholder="Section content..."><?= htmlspecialchars($section_descriptions[$index] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Section Image</label>
                                        <input type="file" class="form-control mb-2" name="images[section_<?= $index ?>]" accept="image/*">
                                        <input type="text" class="form-control" name="section_images[]" 
                                               value="<?= htmlspecialchars($section_images[$index] ?? '') ?>" placeholder="Or enter image URL">
                                    </div>
                                    <div class="col-md-6">
                                        <?php if (!empty($section_images[$index])): ?>
                                            <img src="../<?= htmlspecialchars($section_images[$index]) ?>" alt="Section Image" class="image-preview mt-4">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php 
                                endforeach;
                            endif;
                            ?>
                        </div>
                        
                        <button type="button" class="btn add-item-btn" onclick="addSection()">
                            <i class="fas fa-plus me-2"></i> Add New Section
                        </button>
                    </div>
                </div>

                <!-- Services List Section -->
                <div class="section-card">
                    <div class="section-header" onclick="toggleSection(this)">
                        <h5 class="section-title">
                            <span class="icon-circle icon-services text-white">
                                <i class="fas fa-list"></i>
                            </span>
                            Services List
                            <i class="fas fa-chevron-up section-toggle"></i>
                        </h5>
                    </div>
                    <div class="section-body">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Services Introduction Subtitle</label>
                            <textarea class="form-control" name="services_intro_subtitle" rows="2" 
                                      placeholder="Brief introduction to services offered..."><?= htmlspecialchars(getServiceValue($service_data, 'services_intro_subtitle', '')) ?></textarea>
                        </div>
                        
                        <h6 class="mb-3"><i class="fas fa-list-ul me-2"></i>Individual Services</h6>
                        
                        <div id="subservicesContainer">
                            <?php 
                            $subservice_names = getServiceValue($service_data, 'subservice_names', []);
                            $subservice_descriptions = getServiceValue($service_data, 'subservice_descriptions', []);
                            $subservice_images = getServiceValue($service_data, 'subservice_images', []);
                            
                            if (!empty($subservice_names) && is_array($subservice_names)):
                                foreach ($subservice_names as $index => $name):
                            ?>
                            <div class="dynamic-item" data-type="subservice">
                                <div class="item-header">
                                    <span class="item-number"><?= $index + 1 ?></span>
                                    <strong>Service Item</strong>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger remove-btn" onclick="removeItem(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <div class="row">
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label">Service Name *</label>
                                        <input type="text" class="form-control" name="subservice_names[]" 
                                               value="<?= htmlspecialchars($name) ?>" placeholder="Service Name" required>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label">Service Image</label>
                                        <input type="file" class="form-control" name="images[subservice_<?= $index ?>]" accept="image/*">
                                        <input type="hidden" name="subservice_images[]" value="<?= htmlspecialchars($subservice_images[$index] ?? '') ?>">
                                        <?php if (!empty($subservice_images[$index])): ?>
                                            <img src="../<?= htmlspecialchars($subservice_images[$index]) ?>" alt="Service Image" class="image-preview mt-2" style="max-height: 80px;">
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-12 mb-2">
                                        <label class="form-label">Service Description</label>
                                        <textarea class="form-control" name="subservice_descriptions[]" rows="2" 
                                                  placeholder="Brief description..."><?= htmlspecialchars($subservice_descriptions[$index] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <?php 
                                endforeach;
                            endif;
                            ?>
                        </div>
                        
                        <button type="button" class="btn add-item-btn" onclick="addSubservice()">
                            <i class="fas fa-plus me-2"></i> Add New Service
                        </button>
                    </div>
                </div>

                <!-- FAQ Section -->
                <div class="section-card">
                    <div class="section-header" onclick="toggleSection(this)">
                        <h5 class="section-title">
                            <span class="icon-circle icon-faq text-white">
                                <i class="fas fa-question-circle"></i>
                            </span>
                            Frequently Asked Questions
                            <i class="fas fa-chevron-up section-toggle"></i>
                        </h5>
                    </div>
                    <div class="section-body">
                        <div class="mb-4">
                            <label class="form-label fw-bold">FAQ Introduction Subtitle</label>
                            <textarea class="form-control" name="faq_subtitle" rows="2" 
                                      placeholder="e.g., Get answers to commonly asked questions about our service..."><?= htmlspecialchars(getServiceValue($service_data, 'faq_subtitle', '')) ?></textarea>
                        </div>
                        
                        <h6 class="mb-3"><i class="fas fa-list-ul me-2"></i>Questions & Answers</h6>
                        
                        <div id="faqContainer">
                            <?php 
                            $faq_questions = getServiceValue($service_data, 'faq_questions', []);
                            $faq_answers = getServiceValue($service_data, 'faq_answers', []);
                            
                            // Ensure arrays
                            if (!is_array($faq_questions)) {
                                $faq_questions = !empty($faq_questions) ? [$faq_questions] : [];
                            }
                            if (!is_array($faq_answers)) {
                                $faq_answers = !empty($faq_answers) ? [$faq_answers] : [];
                            }
                            
                            if (!empty($faq_questions)):
                                foreach ($faq_questions as $index => $question):
                            ?>
                            <div class="dynamic-item" data-type="faq">
                                <div class="item-header">
                                    <span class="item-number" style="background: #f59e0b;"><?= $index + 1 ?></span>
                                    <strong>FAQ Item</strong>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger remove-btn" onclick="removeItem(this)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <div class="row">
                                    <div class="col-md-5 mb-2">
                                        <label class="form-label">Question *</label>
                                        <input type="text" class="form-control" name="faq_questions[]" 
                                               value="<?= htmlspecialchars($question) ?>" 
                                               placeholder="e.g., What are your opening hours?" required>
                                    </div>
                                    <div class="col-md-7 mb-2">
                                        <label class="form-label">Answer *</label>
                                        <textarea class="form-control" name="faq_answers[]" rows="3" 
                                                  placeholder="Detailed answer to the question..." required><?= htmlspecialchars($faq_answers[$index] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <?php 
                                endforeach;
                            endif;
                            ?>
                        </div>
                        
                        <button type="button" class="btn add-item-btn" onclick="addFaq()">
                            <i class="fas fa-plus me-2"></i> Add New FAQ
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="text-end mb-4">
                    <a href="page-management.php" class="btn btn-secondary btn-lg me-2">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Save Service
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let sectionCount = <?= count($section_titles ?? []) ?>;
let subserviceCount = <?= count($subservice_names ?? []) ?>;
let faqCount = <?= count($faq_questions ?? []) ?>;

// Fix file input names before form submission to match array indexes
document.getElementById('serviceForm').addEventListener('submit', function(e) {
    // Update section file input names
    document.querySelectorAll('#sectionsContainer .dynamic-item').forEach((item, index) => {
        const fileInput = item.querySelector('input[type="file"]');
        if (fileInput) {
            fileInput.name = 'images[section_' + index + ']';
        }
    });
    
    // Update subservice file input names
    document.querySelectorAll('#subservicesContainer .dynamic-item').forEach((item, index) => {
        const fileInput = item.querySelector('input[type="file"]');
        if (fileInput) {
            fileInput.name = 'images[subservice_' + index + ']';
        }
    });
});

function toggleSection(header) {
    header.closest('.section-card').classList.toggle('collapsed');
}

function addSection() {
    const container = document.getElementById('sectionsContainer');
    const html = `
        <div class="dynamic-item" data-type="section">
            <div class="item-header">
                <span class="item-number">${sectionCount + 1}</span>
                <strong>Section</strong>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger remove-btn" onclick="removeItem(this)">
                <i class="fas fa-times"></i>
            </button>
            <div class="row">
                <div class="col-md-12 mb-2">
                    <label class="form-label">Section Title *</label>
                    <input type="text" class="form-control" name="section_titles[]" placeholder="Section Title" required>
                </div>
                <div class="col-md-12 mb-2">
                    <label class="form-label">Section Description</label>
                    <textarea class="form-control" name="section_descriptions[]" rows="3" placeholder="Section content..."></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Section Image</label>
                    <input type="file" class="form-control mb-2" name="images[section_${sectionCount}]" accept="image/*">
                    <input type="text" class="form-control" name="section_images[]" placeholder="Or enter image URL">
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    sectionCount++;
    updateItemNumbers();
}

function addSubservice() {
    const container = document.getElementById('subservicesContainer');
    const html = `
        <div class="dynamic-item" data-type="subservice">
            <div class="item-header">
                <span class="item-number">${subserviceCount + 1}</span>
                <strong>Service Item</strong>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger remove-btn" onclick="removeItem(this)">
                <i class="fas fa-times"></i>
            </button>
            <div class="row">
                <div class="col-md-6 mb-2">
                    <label class="form-label">Service Name *</label>
                    <input type="text" class="form-control" name="subservice_names[]" placeholder="Service Name" required>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label">Service Image</label>
                    <input type="file" class="form-control" name="images[subservice_${subserviceCount}]" accept="image/*">
                    <input type="hidden" name="subservice_images[]" value="">
                </div>
                <div class="col-md-12 mb-2">
                    <label class="form-label">Service Description</label>
                    <textarea class="form-control" name="subservice_descriptions[]" rows="2" placeholder="Brief description..."></textarea>
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    subserviceCount++;
    updateItemNumbers();
}

function addFaq() {
    const container = document.getElementById('faqContainer');
    const html = `
        <div class="dynamic-item" data-type="faq">
            <div class="item-header">
                <span class="item-number" style="background: #f59e0b;">${faqCount + 1}</span>
                <strong>FAQ Item</strong>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger remove-btn" onclick="removeItem(this)">
                <i class="fas fa-times"></i>
            </button>
            <div class="row">
                <div class="col-md-5 mb-2">
                    <label class="form-label">Question *</label>
                    <input type="text" class="form-control" name="faq_questions[]" 
                           placeholder="e.g., What are your opening hours?" required>
                </div>
                <div class="col-md-7 mb-2">
                    <label class="form-label">Answer *</label>
                    <textarea class="form-control" name="faq_answers[]" rows="3" 
                              placeholder="Detailed answer to the question..." required></textarea>
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    faqCount++;
    updateItemNumbers();
}

function removeItem(btn) {
    if (confirm('Are you sure you want to remove this item?')) {
        btn.closest('.dynamic-item').remove();
        updateItemNumbers();
    }
}

function updateItemNumbers() {
    // Update section numbers
    document.querySelectorAll('#sectionsContainer .dynamic-item').forEach((item, index) => {
        item.querySelector('.item-number').textContent = index + 1;
    });
    
    // Update subservice numbers
    document.querySelectorAll('#subservicesContainer .dynamic-item').forEach((item, index) => {
        item.querySelector('.item-number').textContent = index + 1;
    });
    
    // Update FAQ numbers
    document.querySelectorAll('#faqContainer .dynamic-item').forEach((item, index) => {
        item.querySelector('.item-number').textContent = index + 1;
    });
}

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 5000);
</script>
