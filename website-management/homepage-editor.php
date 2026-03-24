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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'save_section') {
            $section = $_POST['section'];
            $title = $_POST['title'] ?? '';
            $description = $_POST['description'] ?? '';
            $image = $_POST['image'] ?? '';
            $link = $_POST['link'] ?? '';
            
            // Handle image upload
            if (isset($_FILES['image_upload']) && $_FILES['image_upload']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/services/';
                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0777, true)) {
                        throw new Exception('Failed to create upload directory');
                    }
                }
                
                // Check if directory is writable
                if (!is_writable($upload_dir)) {
                    throw new Exception('Upload directory is not writable');
                }
                
                $file_extension = strtolower(pathinfo($_FILES['image_upload']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    // Check file size (max 5MB)
                    if ($_FILES['image_upload']['size'] > 5 * 1024 * 1024) {
                        throw new Exception('File size must be less than 5MB');
                    }
                    
                    $filename = $section . '_' . time() . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['image_upload']['tmp_name'], $filepath)) {
                        $image = 'uploads/services/' . $filename;
                    } else {
                        throw new Exception('Failed to upload image file');
                    }
                } else {
                    throw new Exception('Invalid file type. Please upload JPG, PNG, GIF, or WebP files only.');
                }
            }
            
            // Handle special sections with custom fields
            if ($section === 'opd') {
                // OPD section has different fields
                $fields = [
                    'opd_sunday_friday_hours' => $_POST['sunday_friday_hours'] ?? '',
                    'opd_saturday_hours' => $_POST['saturday_hours'] ?? ''
                ];
            } elseif ($section === 'appointment') {
                // Appointment section has different fields  
                $fields = [
                    'appointment_info' => $_POST['info'] ?? '',
                    'appointment_link' => $_POST['link'] ?? ''
                ];
            } elseif ($section === 'why_choose' && isset($_POST['point_number'])) {
                // Why Choose Us point processing
                $point_num = $_POST['point_number'];
                $fields = [
                    'why_choose_point' . $point_num . '_title' => $_POST['point' . $point_num . '_title'] ?? '',
                    'why_choose_point' . $point_num . '_description' => $_POST['point' . $point_num . '_description'] ?? ''
                ];
            } elseif ($section === 'how_it_works' && isset($_POST['step_number'])) {
                // How It Works step processing
                $step_num = $_POST['step_number'];
                $fields = [
                    'how_it_works_step' . $step_num . '_title' => $_POST['step' . $step_num . '_title'] ?? '',
                    'how_it_works_step' . $step_num . '_description' => $_POST['step' . $step_num . '_description'] ?? '',
                    'how_it_works_step' . $step_num . '_icon' => $_POST['step' . $step_num . '_icon'] ?? ''
                ];
            } else {
                // Regular sections (services, hero slides, etc.)
                $fields = [
                    $section . '_title' => $title,
                    $section . '_description' => $description,
                    $section . '_image' => $image,
                    $section . '_link' => $link
                ];
            }
            
            // Save each field to database
            
            foreach ($fields as $identifier => $content) {
                // Check if content exists
                $stmt = $pdo->prepare("SELECT id FROM website_content_sections WHERE identifier = ?");
                $stmt->execute([$identifier]);
                
                if ($stmt->fetch()) {
                    // Update existing
                    $stmt = $pdo->prepare("UPDATE website_content_sections SET content = ?, updated_at = NOW() WHERE identifier = ?");
                    $stmt->execute([$content, $identifier]);
                } else {
                    // Create new - ensure name field is always populated
                    $name = ucfirst(str_replace('_', ' ', $identifier));
                    if (empty($name)) {
                        $name = $identifier; // Fallback to identifier if name generation fails
                    }
                    $stmt = $pdo->prepare("INSERT INTO website_content_sections (identifier, name, content, content_type, status, created_at, updated_at) VALUES (?, ?, ?, 'text', 'active', NOW(), NOW())");
                    $stmt->execute([$identifier, $name, $content]);
                }
            }
            
            // Set appropriate success message based on section
            if ($section === 'opd') {
                $success_message = "OPD timings updated successfully!";
            } elseif ($section === 'appointment') {
                $success_message = "Appointment information updated successfully!";
            } elseif ($section === 'why_choose' && isset($_POST['point_number'])) {
                $point_num = $_POST['point_number'];
                $success_message = "Why Choose Us point $point_num updated successfully!";
            } elseif ($section === 'how_it_works' && isset($_POST['step_number'])) {
                $step_num = $_POST['step_number'];
                $success_message = "How It Works step $step_num updated successfully!";
            } elseif (strpos($section, 'service') === 0) {
                $service_num = substr($section, 7);
                $success_message = "Service $service_num updated successfully!";
            } else {
                $success_message = "Section updated successfully!";
            }
        } elseif ($action === 'save_achievements') {
            $title = $_POST['title'];
            $description = $_POST['description'];
            $background_image = $_POST['background_image'];
            
            // Handle background image upload
            if (isset($_FILES['background_image_upload']) && $_FILES['background_image_upload']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/sections/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['background_image_upload']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $filename = 'achievements_bg_' . time() . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['background_image_upload']['tmp_name'], $filepath)) {
                        $background_image = 'uploads/sections/' . $filename;
                    }
                }
            }
            
            // Prepare all achievement fields
            $fields = [
                'achievements_title' => $title,
                'achievements_description' => $description,
                'achievements_background_image' => $background_image,
                'achievements_stat1_number' => $_POST['stat1_number'],
                'achievements_stat1_label' => $_POST['stat1_label'],
                'achievements_stat2_number' => $_POST['stat2_number'],
                'achievements_stat2_label' => $_POST['stat2_label'],
                'achievements_stat3_number' => $_POST['stat3_number'],
                'achievements_stat3_label' => $_POST['stat3_label'],
                'achievements_stat4_number' => $_POST['stat4_number'],
                'achievements_stat4_label' => $_POST['stat4_label']
            ];
            
            // Save or update each field
            foreach ($fields as $identifier => $content) {
                // Check if record exists
                $stmt = $pdo->prepare("SELECT id FROM website_content_sections WHERE identifier = ?");
                $stmt->execute([$identifier]);
                $exists = $stmt->fetchColumn();
                
                if ($exists) {
                    $stmt = $pdo->prepare("UPDATE website_content_sections SET content = ?, updated_at = NOW() WHERE identifier = ?");
                    $stmt->execute([$content, $identifier]);
                } else {
                    // Create new - ensure name field is always populated
                    $name = ucfirst(str_replace('_', ' ', $identifier));
                    if (empty($name)) {
                        $name = $identifier; // Fallback to identifier if name generation fails
                    }
                    $stmt = $pdo->prepare("INSERT INTO website_content_sections (identifier, name, content, content_type, status, created_at, updated_at) VALUES (?, ?, ?, 'text', 'active', NOW(), NOW())");
                    $stmt->execute([$identifier, $name, $content]);
                }
            }
            
            $success_message = "Achievements section updated successfully!";
        } elseif ($action === 'save_hero_slide') {
            $slide_num = $_POST['slide_num'];
            $tag = $_POST['tag'];
            $title = $_POST['title'];
            $description = $_POST['description'];
            $image = $_POST['image'];
            $cta_text = $_POST['cta_text'];
            $cta_link = $_POST['cta_link'];
            $secondary_cta_text = $_POST['secondary_cta_text'];
            $secondary_cta_link = $_POST['secondary_cta_link'];
            
            $upload_errors = [];
            
            // Handle hero slide image upload with detailed error reporting
            if (isset($_FILES['hero_image_upload'])) {
                $upload_dir = '../uploads/hero/';
                
                // Check upload directory
                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0777, true)) {
                        $upload_errors[] = "Failed to create upload directory: $upload_dir";
                    }
                }
                
                // Check if directory is writable
                if (!is_writable($upload_dir)) {
                    $upload_errors[] = "Upload directory is not writable: $upload_dir";
                }
                
                // Check file upload error
                $file_error = $_FILES['hero_image_upload']['error'];
                switch ($file_error) {
                    case UPLOAD_ERR_OK:
                        // File uploaded successfully, continue processing
                        break;
                    case UPLOAD_ERR_INI_SIZE:
                        $upload_errors[] = "File too large (exceeds upload_max_filesize)";
                        break;
                    case UPLOAD_ERR_FORM_SIZE:
                        $upload_errors[] = "File too large (exceeds MAX_FILE_SIZE)";
                        break;
                    case UPLOAD_ERR_PARTIAL:
                        $upload_errors[] = "File was only partially uploaded";
                        break;
                    case UPLOAD_ERR_NO_FILE:
                        // No file uploaded - this is fine, keep existing image
                        break;
                    case UPLOAD_ERR_NO_TMP_DIR:
                        $upload_errors[] = "Missing temporary upload directory";
                        break;
                    case UPLOAD_ERR_CANT_WRITE:
                        $upload_errors[] = "Failed to write file to disk";
                        break;
                    case UPLOAD_ERR_EXTENSION:
                        $upload_errors[] = "File upload stopped by PHP extension";
                        break;
                    default:
                        $upload_errors[] = "Unknown upload error: $file_error";
                        break;
                }
                
                if ($file_error === UPLOAD_ERR_OK && empty($upload_errors)) {
                    $original_filename = $_FILES['hero_image_upload']['name'];
                    $tmp_name = $_FILES['hero_image_upload']['tmp_name'];
                    $file_size = $_FILES['hero_image_upload']['size'];
                    
                    // Validate file
                    if (empty($original_filename)) {
                        $upload_errors[] = "No filename provided";
                    } elseif ($file_size === 0) {
                        $upload_errors[] = "File is empty";
                    } elseif ($file_size > 10 * 1024 * 1024) { // 10MB limit
                        $upload_errors[] = "File too large (max 10MB)";
                    } else {
                        $file_extension = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
                        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                        
                        if (!in_array($file_extension, $allowed_extensions)) {
                            $upload_errors[] = "Invalid file type. Allowed: " . implode(', ', $allowed_extensions);
                        } else {
                            $new_filename = 'hero_slide' . $slide_num . '_' . time() . '.' . $file_extension;
                            $upload_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($tmp_name, $upload_path)) {
                                $image = 'uploads/hero/' . $new_filename;
                                $message = "Image uploaded successfully: $new_filename";
                            } else {
                                $upload_errors[] = "Failed to move uploaded file to: $upload_path";
                            }
                        }
                    }
                }
            }
            
            // If there were upload errors, add them to the message
            if (!empty($upload_errors)) {
                $error_message = "Upload errors: " . implode('; ', $upload_errors);
            }
            
            // Save hero slide fields
            $fields = [
                'hero_slide' . $slide_num . '_tag' => $tag,
                'hero_slide' . $slide_num . '_title' => $title,
                'hero_slide' . $slide_num . '_description' => $description,
                'hero_slide' . $slide_num . '_image' => $image,
                'hero_slide' . $slide_num . '_cta_text' => $cta_text,
                'hero_slide' . $slide_num . '_cta_link' => $cta_link,
                'hero_slide' . $slide_num . '_secondary_text' => $secondary_cta_text,
                'hero_slide' . $slide_num . '_secondary_link' => $secondary_cta_link
            ];
            
            foreach ($fields as $identifier => $content) {
                // Check if content exists
                $stmt = $pdo->prepare("SELECT id FROM website_content_sections WHERE identifier = ?");
                $stmt->execute([$identifier]);
                
                if ($stmt->fetch()) {
                    // Update existing
                    $stmt = $pdo->prepare("UPDATE website_content_sections SET content = ?, updated_at = NOW() WHERE identifier = ?");
                    $stmt->execute([$content, $identifier]);
                } else {
                    // Create new - ensure name field is always populated
                    $name = ucfirst(str_replace('_', ' ', $identifier));
                    if (empty($name)) {
                        $name = $identifier; // Fallback to identifier if name generation fails
                    }
                    $stmt = $pdo->prepare("INSERT INTO website_content_sections (identifier, name, content, content_type, status, created_at, updated_at) VALUES (?, ?, ?, 'text', 'active', NOW(), NOW())");
                    $stmt->execute([$identifier, $name, $content]);
                }
            }
            
            // Set success message if no errors
            if (empty($upload_errors) && !isset($error_message)) {
                $message = "Hero slide $slide_num updated successfully!";
            }
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get current content
function getSectionData($section, $pdo) {
    $data = [];
    $fields = ['title', 'description', 'image', 'link'];
    
    foreach ($fields as $field) {
        $identifier = $section . '_' . $field;
        $stmt = $pdo->prepare("SELECT content FROM website_content_sections WHERE identifier = ? AND status = 'active'");
        $stmt->execute([$identifier]);
        $result = $stmt->fetch();
        $data[$field] = $result ? $result['content'] : '';
    }
    
    return $data;
}

// Get specific field value from a section
function getSectionFieldValue($section, $field) {
    global $pdo;
    $identifier = $section . '_' . $field;
    $stmt = $pdo->prepare("SELECT content FROM website_content_sections WHERE identifier = ? AND status = 'active'");
    $stmt->execute([$identifier]);
    $result = $stmt->fetch();
    return $result ? $result['content'] : '';
}

$hero_data = getSectionData('hero', $pdo);
$services_data = getSectionData('services', $pdo);
$why_choose_data = getSectionData('why_choose', $pdo);
$how_it_works_data = getSectionData('how_it_works', $pdo);

$page_title = 'Homepage Editor';
?>

<style>
.section-editor {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
}
.section-editor h5 {
    color: #495057;
    border-bottom: 2px solid #dee2e6;
    padding-bottom: 10px;
    margin-bottom: 20px;
}
.preview-image {
    max-width: 100px;
    max-height: 60px;
    border-radius: 5px;
}
</style>

<div class="page-inner">
    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
        <div>
            <h3 class="fw-bold mb-3">
                <i class="fas fa-home me-2"></i>
                Homepage Content Editor
            </h3>
            <h6 class="op-7 mb-2">Edit the main sections of your homepage</h6>
        </div>
    </div>

    <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?= $success_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($message)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?= $error_message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Hero Slider Section -->
    <div class="section-editor">
        <h5><i class="fas fa-images me-2"></i>Hero Slider (3 Slides)</h5>
        
        <div class="accordion" id="heroSlidesAccordion">
            <?php for ($i = 1; $i <= 3; $i++): ?>
                <?php
                // Get slide data
                $slide_data = [
                    'tag' => getContentFromDB('hero_slide' . $i . '_tag'),
                    'title' => getContentFromDB('hero_slide' . $i . '_title'),
                    'description' => getContentFromDB('hero_slide' . $i . '_description'),
                    'image' => getContentFromDB('hero_slide' . $i . '_image'),
                    'cta_text' => getContentFromDB('hero_slide' . $i . '_cta_text'),
                    'cta_link' => getContentFromDB('hero_slide' . $i . '_cta_link'),
                    'secondary_text' => getContentFromDB('hero_slide' . $i . '_secondary_text'),
                    'secondary_link' => getContentFromDB('hero_slide' . $i . '_secondary_link')
                ];
                ?>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="heading<?= $i ?>">
                        <button class="accordion-button <?= $i == 1 ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#slide<?= $i ?>" aria-expanded="<?= $i == 1 ? 'true' : 'false' ?>">
                            Slide <?= $i ?> - <?= !empty($slide_data['title']) ? htmlspecialchars($slide_data['title']) : 'Untitled Slide' ?>
                        </button>
                    </h2>
                    <div id="slide<?= $i ?>" class="accordion-collapse collapse <?= $i == 1 ? 'show' : '' ?>" data-bs-parent="#heroSlidesAccordion">
                        <div class="accordion-body">
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="save_hero_slide">
                                <input type="hidden" name="slide_num" value="<?= $i ?>">
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Tag</label>
                                            <input type="text" class="form-control" name="tag" value="<?= htmlspecialchars($slide_data['tag']) ?>" placeholder="24/7 Emergency">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Title</label>
                                            <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($slide_data['title']) ?>" placeholder="Slide title">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Background Image</label>
                                            
                                            <?php if (!empty($slide_data['image'])): ?>
                                                <div class="mb-2">
                                                    <div class="small text-success mb-2">✅ Current: <?= basename($slide_data['image']) ?></div>
                                                    <img src="../<?= htmlspecialchars($slide_data['image']) ?>" 
                                                         alt="Background preview" 
                                                         class="img-thumbnail" 
                                                         style="max-width: 250px; max-height: 150px; object-fit: cover; border-radius: 8px;">
                                                </div>
                                            <?php else: ?>
                                                <div class="mb-2 text-muted">
                                                    <div class="small">❌ No background image set</div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <input type="file" class="form-control" name="hero_image_upload" accept="image/*">
                                            <small class="text-muted">Upload JPG, PNG, GIF, or WEBP images</small>
                                            <input type="hidden" name="image" value="<?= htmlspecialchars($slide_data['image']) ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" rows="3" placeholder="Slide description"><?= htmlspecialchars($slide_data['description']) ?></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Primary Button Text</label>
                                            <input type="text" class="form-control" name="cta_text" value="<?= htmlspecialchars($slide_data['cta_text']) ?>" placeholder="Book Appointment">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label">Primary Button Link</label>
                                            <input type="text" class="form-control" name="cta_link" value="<?= htmlspecialchars($slide_data['cta_link']) ?>" placeholder="appointments/book.php">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Secondary Button Text</label>
                                            <input type="text" class="form-control" name="secondary_cta_text" value="<?= htmlspecialchars($slide_data['secondary_text']) ?>" placeholder="Our Services">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label class="form-label">Secondary Button Link</label>
                                            <input type="text" class="form-control" name="secondary_cta_link" value="<?= htmlspecialchars($slide_data['secondary_link']) ?>" placeholder="services.php">
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($slide_data['image'])): ?>
                                    <div class="mb-3">
                                        <label class="form-label">Image Preview</label><br>
                                        <img src="<?= htmlspecialchars($slide_data['image']) ?>" alt="Slide <?= $i ?> background" class="preview-image" style="max-width: 200px; max-height: 100px; object-fit: cover;">
                                    </div>
                                <?php endif; ?>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Slide <?= $i ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- Quick Access Cards Section -->
    <div class="section-editor">
        <h5><i class="fas fa-th-large me-2"></i>Quick Access Cards</h5>
        
        <div class="row">
            <!-- Emergency Card -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-ambulance me-1"></i>Emergency Card</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="save_section">
                            <input type="hidden" name="section" value="emergency">
                            
                            <div class="form-group mb-2">
                                <label class="form-label">Status</label>
                                <input type="text" class="form-control" name="status" value="<?= htmlspecialchars(getSectionFieldValue('emergency', 'status')) ?>" placeholder="Available 24/7">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Title</label>
                                <input type="text" class="form-control" name="title" value="<?= htmlspecialchars(getSectionFieldValue('emergency', 'title')) ?>" placeholder="Emergency Care">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="2" placeholder="Immediate medical attention"><?= htmlspecialchars(getSectionFieldValue('emergency', 'description')) ?></textarea>
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Contact Number</label>
                                <input type="text" class="form-control" name="contact" value="<?= htmlspecialchars(getSectionFieldValue('emergency', 'contact')) ?>" placeholder="Emergency phone number">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-save me-1"></i>Save Emergency Card
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- OPD Card -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-clock me-1"></i>OPD Card</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="save_section">
                            <input type="hidden" name="section" value="opd">
                            
                            <div class="form-group mb-2">
                                <label class="form-label">Status</label>
                                <input type="text" class="form-control" name="status" value="<?= htmlspecialchars(getSectionFieldValue('opd', 'status')) ?>" placeholder="Now Open">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Title</label>
                                <input type="text" class="form-control" name="title" value="<?= htmlspecialchars(getSectionFieldValue('opd', 'title')) ?>" placeholder="OPD Timings">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="2" placeholder="Outpatient Department hours"><?= htmlspecialchars(getSectionFieldValue('opd', 'description')) ?></textarea>
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Weekdays Label</label>
                                <input type="text" class="form-control" name="weekdays_label" value="<?= htmlspecialchars(getSectionFieldValue('opd', 'weekdays_label')) ?>" placeholder="Mon - Fri">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Weekdays Time</label>
                                <input type="text" class="form-control" name="weekdays_time" value="<?= htmlspecialchars(getSectionFieldValue('opd', 'weekdays_time')) ?>" placeholder="9:00 AM - 5:00 PM">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Weekend Label</label>
                                <input type="text" class="form-control" name="weekend_label" value="<?= htmlspecialchars(getSectionFieldValue('opd', 'weekend_label')) ?>" placeholder="Saturday">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Weekend Time</label>
                                <input type="text" class="form-control" name="weekend_time" value="<?= htmlspecialchars(getSectionFieldValue('opd', 'weekend_time')) ?>" placeholder="9:00 AM - 2:00 PM">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Info Text</label>
                                <input type="text" class="form-control" name="info" value="<?= htmlspecialchars(getSectionFieldValue('opd', 'info')) ?>" placeholder="Walk-ins welcome">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-save me-1"></i>Save OPD Card
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Appointment Card -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-calendar-plus me-1"></i>Appointment Card</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="save_section">
                            <input type="hidden" name="section" value="appointment">
                            
                            <div class="form-group mb-2">
                                <label class="form-label">Status</label>
                                <input type="text" class="form-control" name="status" value="<?= htmlspecialchars(getSectionFieldValue('appointment', 'status')) ?>" placeholder="Available Online">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Title</label>
                                <input type="text" class="form-control" name="title" value="<?= htmlspecialchars(getSectionFieldValue('appointment', 'title')) ?>" placeholder="Book Appointment">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="2" placeholder="Schedule your consultation"><?= htmlspecialchars(getSectionFieldValue('appointment', 'description')) ?></textarea>
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Feature 1</label>
                                <input type="text" class="form-control" name="feature1" value="<?= htmlspecialchars(getSectionFieldValue('appointment', 'feature1')) ?>" placeholder="Expert Doctors">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Feature 2</label>
                                <input type="text" class="form-control" name="feature2" value="<?= htmlspecialchars(getSectionFieldValue('appointment', 'feature2')) ?>" placeholder="Flexible Timings">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Link</label>
                                <input type="text" class="form-control" name="link" value="<?= htmlspecialchars(getSectionFieldValue('appointment', 'link')) ?>" placeholder="appointments/book.php">
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label">Button Text</label>
                                <input type="text" class="form-control" name="button_text" value="<?= htmlspecialchars(getSectionFieldValue('appointment', 'button_text')) ?>" placeholder="Schedule Now">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-save me-1"></i>Save Appointment Card
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- About Section -->
    <div class="section-editor">
        <h5><i class="fas fa-info-circle me-2"></i>About Section</h5>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save_section">
            <input type="hidden" name="section" value="about">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" value="<?= htmlspecialchars(getSectionFieldValue('about', 'title')) ?>" placeholder="About MediQ BNH Hospital">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Subtitle</label>
                        <input type="text" class="form-control" name="subtitle" value="<?= htmlspecialchars(getSectionFieldValue('about', 'subtitle')) ?>" placeholder="Leading Healthcare Provider Since 1995">
                    </div>
                </div>
            </div>
            
            <div class="form-group mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3" placeholder="We are a leading healthcare institution..."><?= htmlspecialchars(getSectionFieldValue('about', 'description')) ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Content 1</label>
                        <textarea class="form-control" name="content1" rows="3" placeholder="First paragraph about the hospital"><?= htmlspecialchars(getSectionFieldValue('about', 'content1')) ?></textarea>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Content 2</label>
                        <textarea class="form-control" name="content2" rows="3" placeholder="Second paragraph about the hospital"><?= htmlspecialchars(getSectionFieldValue('about', 'content2')) ?></textarea>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group mb-3">
                        <label class="form-label">About Image Upload</label>
                        <input type="file" class="form-control" name="image_upload" accept="image/*">
                        <small class="text-muted">Choose a new image or leave empty to keep current</small>
                        <input type="hidden" name="image" value="<?= htmlspecialchars(getSectionFieldValue('about', 'image')) ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <?php if (getSectionFieldValue('about', 'image')): ?>
                        <label class="form-label">Current Image</label><br>
                        <img src="<?= '../' . htmlspecialchars(getSectionFieldValue('about', 'image')) ?>" alt="About image" class="preview-image">
                    <?php endif; ?>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-2"></i>Save About Section
            </button>
        </form>
    </div>

    <!-- Services Section -->
    <div class="section-editor">
        <h5><i class="fas fa-hospital me-2"></i>Services Section</h5>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save_section">
            <input type="hidden" name="section" value="services">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($services_data['title']) ?>" placeholder="Our Services">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Link to Services Page</label>
                        <input type="text" class="form-control" name="link" value="<?= htmlspecialchars($services_data['link']) ?>" placeholder="e.g., /services">
                    </div>
                </div>
            </div>
            
            <div class="form-group mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3" placeholder="Services description"><?= htmlspecialchars($services_data['description']) ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group mb-3">
                        <label class="form-label">Section Image Upload</label>
                        <input type="file" class="form-control" name="image_upload" accept="image/*">
                        <small class="text-muted">Choose a new image or leave empty to keep current</small>
                        <input type="hidden" name="image" value="<?= htmlspecialchars($services_data['image']) ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <?php if (!empty($services_data['image'])): ?>
                        <label class="form-label">Current Image</label><br>
                        <img src="<?= '../' . htmlspecialchars($services_data['image']) ?>" alt="Services image" class="preview-image">
                    <?php endif; ?>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-2"></i>Save Services Section
            </button>
        </form>
    </div>

    <!-- Individual Services Section -->
    <div class="section-editor">
        <h5><i class="fas fa-th-large me-2"></i>Service Items (6 Services)</h5>
        <?php for ($i = 1; $i <= 6; $i++): ?>
            <?php
            $service_data = [
                'title' => getSectionFieldValue('service' . $i, 'title'),
                'description' => getSectionFieldValue('service' . $i, 'description'),
                'image' => getSectionFieldValue('service' . $i, 'image'),
                'link' => getSectionFieldValue('service' . $i, 'link')
            ];
            ?>
            <div class="card mb-3">
                <div class="card-header">
                    <h6 class="mb-0">Service <?= $i ?></h6>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="save_section">
                        <input type="hidden" name="section" value="service<?= $i ?>">
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group mb-3">
                                    <label class="form-label">Service Title</label>
                                    <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($service_data['title']) ?>" placeholder="e.g., General Medicine">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Service Description</label>
                            <textarea class="form-control" name="description" rows="2" placeholder="Brief description of the service"><?= htmlspecialchars($service_data['description']) ?></textarea>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Service URL/Link</label>
                            <input type="text" class="form-control" name="link" value="<?= htmlspecialchars($service_data['link']) ?>" placeholder="public/emergency.php or https://example.com/service-details">
                            <small class="text-muted">Link to service details page or booking page (relative path or full URL)</small>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group mb-3">
                                    <label class="form-label">Service Image Upload</label>
                                    <input type="file" class="form-control" name="image_upload" accept="image/*">
                                    <small class="text-muted">Choose a service icon/image or leave empty to keep current (Max: 5MB)</small>
                                    <input type="hidden" name="image" value="<?= htmlspecialchars($service_data['image']) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <?php if (!empty($service_data['image'])): ?>
                                    <label class="form-label">Current Image</label><br>
                                    <img src="<?= '../' . htmlspecialchars($service_data['image']) ?>" alt="Service <?= $i ?> image" class="preview-image">
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-save me-2"></i>Save Service <?= $i ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php endfor; ?>
    </div>

    <!-- OPD Timings & Appointment Info Section -->
    <div class="section-editor">
        <h5><i class="fas fa-clock me-2"></i>OPD Timings & Appointment Info</h5>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">OPD Timings</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="save_section">
                            <input type="hidden" name="section" value="opd">
                            
                            <div class="form-group mb-3">
                                <label class="form-label">Sunday - Friday</label>
                                <input type="text" class="form-control" name="sunday_friday_hours" value="<?= htmlspecialchars(getSectionFieldValue('opd', 'sunday_friday_hours')) ?>" placeholder="9:00 AM - 6:00 PM">
                            </div>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">Saturday</label>
                                <input type="text" class="form-control" name="saturday_hours" value="<?= htmlspecialchars(getSectionFieldValue('opd', 'saturday_hours')) ?>" placeholder="9:00 AM - 4:00 PM">
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-save me-2"></i>Save OPD Timings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Appointment Information</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="save_section">
                            <input type="hidden" name="section" value="appointment">
                            
                            <div class="form-group mb-3">
                                <label class="form-label">Appointment Information Text</label>
                                <textarea class="form-control" name="info" rows="3" placeholder="Schedule your visit with our healthcare professionals..."><?= htmlspecialchars(getSectionFieldValue('appointment', 'info')) ?></textarea>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">Appointment Link/Page</label>
                                <input type="text" class="form-control" name="link" value="<?= htmlspecialchars(getSectionFieldValue('appointment', 'link')) ?>" placeholder="appointments/book.php">
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-save me-2"></i>Save Appointment Info
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Achievements Section -->
    <div class="section-editor">
        <h5><i class="fas fa-trophy me-2"></i>Achievements & Statistics</h5>
        <?php
        $achievements_data = [
            'title' => getSectionFieldValue('achievements', 'title'),
            'description' => getSectionFieldValue('achievements', 'description'),
            'background_image' => getSectionFieldValue('achievements', 'background_image'),
            'stat1_number' => getSectionFieldValue('achievements', 'stat1_number'),
            'stat1_label' => getSectionFieldValue('achievements', 'stat1_label'),
            'stat2_number' => getSectionFieldValue('achievements', 'stat2_number'),
            'stat2_label' => getSectionFieldValue('achievements', 'stat2_label'),
            'stat3_number' => getSectionFieldValue('achievements', 'stat3_number'),
            'stat3_label' => getSectionFieldValue('achievements', 'stat3_label'),
            'stat4_number' => getSectionFieldValue('achievements', 'stat4_number'),
            'stat4_label' => getSectionFieldValue('achievements', 'stat4_label')
        ];
        ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save_achievements">
            
            <div class="row">
                <div class="col-md-12">
                    <div class="form-group mb-3">
                        <label class="form-label">Section Title</label>
                        <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($achievements_data['title']) ?>" placeholder="Our Achievements">
                    </div>
                </div>
            </div>
            
            <div class="form-group mb-3">
                <label class="form-label">Section Description</label>
                <textarea class="form-control" name="description" rows="2" placeholder="Years of dedicated service to the community..."><?= htmlspecialchars($achievements_data['description']) ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group mb-3">
                        <label class="form-label">Background Image Upload</label>
                        <input type="file" class="form-control" name="background_image_upload" accept="image/*">
                        <small class="text-muted">Choose a new background image or leave empty to keep current</small>
                        <input type="hidden" name="background_image" value="<?= htmlspecialchars($achievements_data['background_image']) ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <?php if (!empty($achievements_data['background_image'])): ?>
                        <label class="form-label">Current Background</label><br>
                        <img src="<?= '../' . htmlspecialchars($achievements_data['background_image']) ?>" alt="Achievements background" class="preview-image">
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="row">
                <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Statistic <?= $i ?></h6>
                        </div>
                        <div class="card-body">
                            <div class="form-group mb-2">
                                <label class="form-label">Number</label>
                                <input type="number" class="form-control" name="stat<?= $i ?>_number" value="<?= htmlspecialchars($achievements_data['stat' . $i . '_number']) ?>" placeholder="25">
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label">Label</label>
                                <input type="text" class="form-control" name="stat<?= $i ?>_label" value="<?= htmlspecialchars($achievements_data['stat' . $i . '_label']) ?>" placeholder="Years of Experience">
                            </div>
                        </div>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-2"></i>Save Achievements Section
            </button>
        </form>
    </div>

    <!-- Why Choose Us Section -->
    <div class="section-editor">
        <h5><i class="fas fa-thumbs-up me-2"></i>Why Choose Us</h5>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save_section">
            <input type="hidden" name="section" value="why_choose">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($why_choose_data['title']) ?>" placeholder="Why Choose Us">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Link to About Page</label>
                        <input type="text" class="form-control" name="link" value="<?= htmlspecialchars($why_choose_data['link']) ?>" placeholder="e.g., /about">
                    </div>
                </div>
            </div>
            
            <div class="form-group mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3" placeholder="Why choose description"><?= htmlspecialchars($why_choose_data['description']) ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group mb-3">
                        <label class="form-label">Section Image Upload</label>
                        <input type="file" class="form-control" name="image_upload" accept="image/*">
                        <small class="text-muted">Choose a new image or leave empty to keep current</small>
                        <input type="hidden" name="image" value="<?= htmlspecialchars($why_choose_data['image']) ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <?php if (!empty($why_choose_data['image'])): ?>
                        <label class="form-label">Current Image</label><br>
                        <img src="<?= '../' . htmlspecialchars($why_choose_data['image']) ?>" alt="Why choose image" class="preview-image">
                    <?php endif; ?>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-2"></i>Save Why Choose Section
            </button>
        </form>
        
        <!-- Why Choose Us Points -->
        <div class="mt-4">
            <h6>Why Choose Us Points</h6>
            <?php for ($i = 1; $i <= 3; $i++): ?>
                <?php
                $point_data = [
                    'title' => getSectionFieldValue('why_choose', 'point' . $i . '_title'),
                    'description' => getSectionFieldValue('why_choose', 'point' . $i . '_description')
                ];
                ?>
                <div class="card mb-2">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="save_section">
                            <input type="hidden" name="section" value="why_choose">
                            <input type="hidden" name="point_number" value="<?= $i ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-2">
                                        <label class="form-label">Point <?= $i ?> Title</label>
                                        <input type="text" class="form-control" name="point<?= $i ?>_title" value="<?= htmlspecialchars($point_data['title']) ?>" placeholder="e.g., Experienced Medical Staff">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-2">
                                        <label class="form-label">Point <?= $i ?> Description</label>
                                        <input type="text" class="form-control" name="point<?= $i ?>_description" value="<?= htmlspecialchars($point_data['description']) ?>" placeholder="Brief description">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-save me-1"></i>Save Point <?= $i ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- How It Works Section -->
    <div class="section-editor">
        <h5><i class="fas fa-list-ol me-2"></i>How It Works</h5>
        <?php
        $how_it_works_data = getSectionData('how_it_works', $pdo);
        ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save_section">
            <input type="hidden" name="section" value="how_it_works">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($how_it_works_data['title']) ?>" placeholder="How It Works">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label">Link to Process Page</label>
                        <input type="text" class="form-control" name="link" value="<?= htmlspecialchars($how_it_works_data['link'] ?? '') ?>" placeholder="e.g., /patient-guide">
                    </div>
                </div>
            </div>
            
            <div class="form-group mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3" placeholder="How it works description"><?= htmlspecialchars($how_it_works_data['description']) ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group mb-3">
                        <label class="form-label">Section Image Upload</label>
                        <input type="file" class="form-control" name="image_upload" accept="image/*">
                        <small class="text-muted">Choose a new image or leave empty to keep current</small>
                        <input type="hidden" name="image" value="<?= htmlspecialchars($how_it_works_data['image']) ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <?php if (!empty($how_it_works_data['image'])): ?>
                        <label class="form-label">Current Image</label><br>
                        <img src="<?= '../' . htmlspecialchars($how_it_works_data['image']) ?>" alt="How it works image" class="preview-image">
                    <?php endif; ?>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-2"></i>Save How It Works Section
            </button>
        </form>
        
        <!-- How It Works Steps -->
        <div class="mt-4">
            <h6>How It Works Steps</h6>
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <?php
                $step_data = [
                    'title' => getSectionFieldValue('how_it_works', 'step' . $i . '_title'),
                    'description' => getSectionFieldValue('how_it_works', 'step' . $i . '_description'),
                    'icon' => getSectionFieldValue('how_it_works', 'step' . $i . '_icon')
                ];
                ?>
                <div class="card mb-2">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="save_section">
                            <input type="hidden" name="section" value="how_it_works">
                            <input type="hidden" name="step_number" value="<?= $i ?>">
                            
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group mb-2">
                                        <label class="form-label">Step <?= $i ?> Title</label>
                                        <input type="text" class="form-control" name="step<?= $i ?>_title" value="<?= htmlspecialchars($step_data['title']) ?>" placeholder="e.g., Book Appointment">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-2">
                                        <label class="form-label">Step <?= $i ?> Description</label>
                                        <input type="text" class="form-control" name="step<?= $i ?>_description" value="<?= htmlspecialchars($step_data['description']) ?>" placeholder="Brief description">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-2">
                                        <label class="form-label">Icon Class</label>
                                        <input type="text" class="form-control" name="step<?= $i ?>_icon" value="<?= htmlspecialchars($step_data['icon']) ?>" placeholder="fas fa-calendar">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-save me-1"></i>Save Step <?= $i ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>

</div>