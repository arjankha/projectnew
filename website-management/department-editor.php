<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';
include '../includes/dynamic_content_helper.php';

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
    // Debug: Log the submitted form data
    error_log("Form submitted with data: " . json_encode($_POST));
    
    try {
        // Handle image uploads (using working pattern from section-editor.php)
        $feature_image = $_POST['feature_image'] ?? '';
        $cover_image = $_POST['cover_image'] ?? '';
        
        if (isset($_FILES['images'])) {
            $upload_dir = '../uploads/departments/';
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
                            $relative_path = 'uploads/departments/' . $new_filename;
                            if ($identifier === 'feature_image') {
                                $feature_image = $relative_path;
                            } elseif ($identifier === 'cover_image') {
                                $cover_image = $relative_path;
                            } elseif (strpos($identifier, 'service_') === 0) {
                                // Extract service index from identifier like 'service_0'
                                $service_index = str_replace('service_', '', $identifier);
                                $_POST['service_images'][$service_index] = $relative_path;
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
            'dept_name' => $_POST['dept_name'] ?? '',
            'dept_description' => $_POST['dept_description'] ?? '',
            'department_contact' => $_POST['department_contact'] ?? '',
            'cover_image' => $cover_image,
            'services_subtitle' => $_POST['services_subtitle'] ?? '',
            'conditions_subtitle' => $_POST['conditions_subtitle'] ?? '',
            'conditions_list' => $_POST['conditions_list'] ?? '',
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
                template = 'department',
                page_type = 'department',
                updated_at = NOW() 
                WHERE id = ?");
            
            $stmt->execute([
                $_POST['dept_name'],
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
                // Skip empty values
                if ($field_value !== '' && $field_value !== null) {
                    $field_type = 'text';
                    if (in_array($field_name, ['dept_description', 'conditions_list'])) {
                        $field_type = 'textarea';
                    }
                    
                    $insert_stmt->execute([$page_id, $field_name, $field_value, $field_type]);
                }
            }
            
            // Handle array fields - Services (use JSON to preserve commas in content)
            if (!empty($_POST['service_names']) && is_array($_POST['service_names'])) {
                $service_names = array_values(array_filter($_POST['service_names']));
                $service_descriptions = array_values($_POST['service_descriptions'] ?? []);
                $service_images = array_values($_POST['service_images'] ?? []);
                
                if (!empty($service_names)) {
                    $insert_stmt->execute([$page_id, 'service_names', json_encode($service_names, JSON_UNESCAPED_UNICODE), 'json']);
                    $insert_stmt->execute([$page_id, 'service_descriptions', json_encode($service_descriptions, JSON_UNESCAPED_UNICODE), 'json']);
                    $insert_stmt->execute([$page_id, 'service_images', json_encode($service_images, JSON_UNESCAPED_UNICODE), 'json']);
                }
            }
            
            // Handle array fields - FAQs (use JSON to preserve commas in content)
            if (!empty($_POST['faq_questions']) && is_array($_POST['faq_questions'])) {
                $faq_questions = array_values(array_filter($_POST['faq_questions']));
                $faq_answers = array_values($_POST['faq_answers'] ?? []);
                
                if (!empty($faq_questions)) {
                    $insert_stmt->execute([$page_id, 'faq_questions', json_encode($faq_questions, JSON_UNESCAPED_UNICODE), 'json']);
                    $insert_stmt->execute([$page_id, 'faq_answers', json_encode($faq_answers, JSON_UNESCAPED_UNICODE), 'json']);
                }
            }
            
            // Commit transaction
            $pdo->commit();
            
            $success_message = "Department content saved successfully!";
            
            // Redirect to prevent form resubmission and force fresh data load
            header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $page_id . "&success=1");
            exit;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $pdo->rollBack();
            $error_message = "Error saving department: " . $e->getMessage();
        }
        
    } catch (Exception $e) {
        $error_message = "Error saving department: " . $e->getMessage();
    }
}

if ($page_id) {
    // Get existing page
    $stmt = $pdo->prepare("SELECT * FROM website_pages WHERE id = ?");
    $stmt->execute([$page_id]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$page) {
        header('Location: page-management.php?error=Page not found');
        exit;
    }
} else {
    header('Location: page-management.php?error=No page ID provided');
    exit;
}

// Parse existing department data from page_contents table
$dept_data = [];
if ($page_id) {
    $stmt = $pdo->prepare("SELECT field_name, field_value, field_type FROM page_contents WHERE page_id = ?");
    $stmt->execute([$page_id]);
    $page_contents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($page_contents as $content) {
        $field_name = $content['field_name'];
        $field_value = $content['field_value'];
        $field_type = $content['field_type'] ?? 'text';
        
        // Handle JSON or comma-separated array fields
        if (in_array($field_name, ['service_names', 'service_descriptions', 'service_images', 'condition_names', 'condition_descriptions', 'faq_questions', 'faq_answers'])) {
            // Try JSON decode first (new format), fall back to comma-separated (legacy)
            if ($field_type === 'json' || (substr($field_value, 0, 1) === '[')) {
                $decoded = json_decode($field_value, true);
                $dept_data[$field_name] = $decoded !== null ? $decoded : [];
            } else {
                // Legacy comma-separated format
                $dept_data[$field_name] = !empty($field_value) ? explode(',', $field_value) : [];
            }
        } else {
            $dept_data[$field_name] = $field_value;
        }
    }
}

// Check for success message after redirect
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success_message = "Department content saved successfully!";
}



// Helper function to get department field value
function getDeptValue($dept_data, $field, $default = '') {
    // Handle direct field access
    if (isset($dept_data[$field])) {
        return $dept_data[$field];
    }
    
    // Handle dot notation for backward compatibility
    $keys = explode('.', $field);
    $value = $dept_data;
    foreach ($keys as $key) {
        if (isset($value[$key])) {
            $value = $value[$key];
        } else {
            return $default;
        }
    }
    return $value;
}

$page_title = 'Department Editor - ' . htmlspecialchars($page['title']);
?>

<div class="page-inner">
    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
        <div>
            <h3 class="fw-bold mb-3">
                <i class="fas fa-hospital me-2"></i>
                Department Content Editor
            </h3>
            <h6 class="op-7 mb-2">Create/Edit Department Page</h6>
        </div>
        <div class="ms-md-auto py-2 py-md-0">
            <a href="page-management.php" class="btn btn-secondary btn-round me-2">
                <i class="fas fa-arrow-left"></i> Back to Pages
            </a>
            <button type="button" class="btn btn-outline-primary btn-round me-2" onclick="previewDepartment()">
                <i class="fas fa-eye"></i> Preview
            </button>
            <button type="submit" form="pageForm" class="btn btn-primary btn-round">
                <i class="fas fa-save"></i> Save Department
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
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-hospital me-2"></i>
                        Department Content Editor
                    </h4>
                </div>
                <div class="card-body">
                    <!-- Enhanced Page Header -->
                    <div class="page-header-modern mb-4">
                        <h2><i class="fas fa-hospital me-3"></i>Department Content Editor</h2>
                        <p>Create and manage comprehensive department information with structured content sections</p>
                    </div>
                    
                    <form id="pageForm" method="POST" enctype="multipart/form-data">

                        
                        <script>
                        document.getElementById('pageForm').addEventListener('submit', function(e) {
                            console.log('Form submitting...');
                        });
                        </script>
                        <!-- Basic Information Section -->
                        <div class="section-card">
                            <div class="section-header">
                                <h5 class="section-title">
                                    <span class="icon-circle icon-basic text-white">
                                        <i class="fas fa-info-circle"></i>
                                    </span>
                                    Basic Information
                                    <i class="fas fa-chevron-up section-toggle"></i>
                                </h5>
                                <p class="text-muted mb-0 small">Essential department details and contact information</p>
                            </div>
                            <div class="section-body">
                                <div class="row mb-4">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label fw-bold">Department Name *</label>
                                        <input type="text" class="form-control form-control-lg" name="dept_name" 
                                               id="deptName" placeholder="e.g., Cardiology Department" 
                                               value="<?= htmlspecialchars(getDeptValue($dept_data, 'dept_name', $page['title'])) ?>" required>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label fw-bold">Description *</label>
                                        <textarea class="form-control" name="dept_description" rows="4" 
                                                 placeholder="Provide a comprehensive description of the department, its mission, and key features..." required><?= htmlspecialchars(getDeptValue($dept_data, 'dept_description', '')) ?></textarea>
                                        <small class="form-text text-muted">This will be displayed as the main description on the department page</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Department Contact Number</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                            <input type="text" class="form-control" name="department_contact" 
                                                   id="deptContact" placeholder="+977-1-4567890"
                                                   value="<?= htmlspecialchars(getDeptValue($dept_data, 'department_contact')) ?>">
                                        </div>
                                        <small class="form-text text-muted">Primary contact number for this department</small>
                                    </div>
                                    
                                    <!-- Feature Image -->
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Feature Image</label>
                                        <div class="row">
                                            <div class="col-md-8">
                                                <input type="file" class="form-control mb-2" name="images[feature_image]" accept="image/*">
                                                <input type="text" class="form-control" name="feature_image" 
                                                       value="<?= htmlspecialchars($page['featured_image'] ?? '') ?>" 
                                                       placeholder="Or enter image path manually">
                                            </div>
                                            <div class="col-md-4">
                                                <?php if (!empty($page['featured_image'])): ?>
                                                    <img src="../<?= htmlspecialchars($page['featured_image']) ?>" 
                                                         alt="Current Featured Image" 
                                                         class="img-thumbnail" 
                                                         style="max-width: 120px; max-height: 80px;">
                                                    <small class="text-muted d-block">Current</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Cover Image -->
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Cover Image</label>
                                        <div class="row">
                                            <div class="col-md-8">
                                                <input type="file" class="form-control mb-2" name="images[cover_image]" accept="image/*">
                                                <input type="text" class="form-control" name="cover_image" 
                                                       value="<?= htmlspecialchars($page['cover_image'] ?? '') ?>" 
                                                       placeholder="Or enter image path manually">
                                            </div>
                                            <div class="col-md-4">
                                                <?php if (!empty($page['cover_image'])): ?>
                                                    <img src="../<?= htmlspecialchars($page['cover_image']) ?>" 
                                                         alt="Current Cover Image" 
                                                         class="img-thumbnail" 
                                                         style="max-width: 120px; max-height: 80px;">
                                                    <small class="text-muted d-block">Current</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Department Services Section -->
                        <div class="section-card">
                            <div class="section-header">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="section-title">
                                            <span class="icon-circle icon-services text-white">
                                                <i class="fas fa-stethoscope"></i>
                                            </span>
                                            Department Services
                                            <i class="fas fa-chevron-up section-toggle"></i>
                                        </h5>
                                        <p class="text-muted mb-0 small">List all services and treatments offered by your department</p>
                                    </div>
                                    <button type="button" class="btn btn-add-modern" onclick="addService()">
                                        <i class="fas fa-plus me-1"></i> Add Service
                                    </button>
                                </div>
                            </div>
                            <div class="section-body">
                                <div class="form-subsection">
                                    <h6><i class="fas fa-info-circle me-2"></i>Services Introduction</h6>
                                    <label class="form-label fw-bold">Services Subtitle</label>
                                    <textarea class="form-control" name="services_subtitle" rows="2" 
                                             placeholder="e.g., 'We provide comprehensive cardiac care with state-of-the-art technology'"><?= htmlspecialchars(getDeptValue($dept_data, 'services_subtitle')) ?></textarea>
                                    <small class="form-text text-muted">This text appears below the "Our Services" heading</small>
                                </div>

                                <div class="form-subsection">
                                    <h6 class="mb-3"><i class="fas fa-list me-2"></i>Services List</h6>
                                    
                                    <div id="servicesContainer">
                                        <?php 
                                        $service_names = getDeptValue($dept_data, 'service_names', []);
                                        $service_descriptions = getDeptValue($dept_data, 'service_descriptions', []);
                                        $service_images = getDeptValue($dept_data, 'service_images', []);
                                        
                                        // Ensure arrays (handle case where data might be strings)
                                        if (!is_array($service_names)) {
                                            $service_names = !empty($service_names) ? explode(',', $service_names) : [];
                                        }
                                        if (!is_array($service_descriptions)) {
                                            $service_descriptions = !empty($service_descriptions) ? explode(',', $service_descriptions) : [];
                                        }
                                        if (!is_array($service_images)) {
                                            $service_images = !empty($service_images) ? explode(',', $service_images) : [];
                                        }
                                        
                                        if (empty($service_names)) {
                                            $service_names = [''];
                                            $service_descriptions = [''];
                                            $service_images = [''];
                                        }
                                        
                                        foreach ($service_names as $index => $service_name): 
                                        ?>
                                        <div class="service-item bg-light border rounded mb-3 p-4">
                                            <div class="dynamic-item-header">
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <h6 class="mb-0 fw-bold text-primary">
                                                        <i class="fas fa-medical-kit me-2"></i>Service #<?= $index + 1 ?>
                                                    </h6>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeService(this)">
                                                        <i class="fas fa-trash"></i> Remove
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="dynamic-item-body">
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-bold">Service Name *</label>
                                                        <input type="text" class="form-control" name="service_names[]" 
                                                               placeholder="e.g., Angioplasty" value="<?= htmlspecialchars($service_name) ?>" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-bold">Service Image</label>
                                                        <div class="row">
                                                            <div class="col-md-8">
                                                                <input type="file" class="form-control mb-2" name="images[service_<?= $index ?>]" accept="image/*">
                                                                <input type="text" class="form-control" name="service_images[]" 
                                                                       value="<?= htmlspecialchars($service_images[$index] ?? '') ?>" 
                                                                       placeholder="Or enter image path">
                                                            </div>
                                                            <div class="col-md-4">
                                                                <?php if (!empty($service_images[$index])): ?>
                                                                    <img src="../<?= htmlspecialchars($service_images[$index]) ?>" alt="Service Image" 
                                                                         class="img-thumbnail" style="max-height: 60px;" 
                                                                         onerror="this.style.display='none';">
                                                                    <small class="text-muted d-block">Current</small>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <label class="form-label fw-bold">Service Description</label>
                                                        <textarea class="form-control" name="service_descriptions[]" rows="3" 
                                                                 placeholder="Provide detailed description of this service, benefits, procedures, etc..."><?= htmlspecialchars($service_descriptions[$index] ?? '') ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <!-- Add Service button at bottom -->
                                    <div class="text-center mt-3">
                                        <button type="button" class="btn btn-outline-primary" onclick="addService()">
                                            <i class="fas fa-plus me-1"></i> Add Another Service
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 5: Conditions We Treat -->
                        <div class="section-card mb-4">
                            <div class="section-header">
                                <h5 class="section-title">
                                    <i class="fas fa-list-medical text-danger me-2"></i>
                                    Conditions We Treat
                                </h5>
                                <p class="text-muted mb-3">List all medical conditions and ailments your department specializes in treating</p>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Conditions Subtitle</label>
                                <textarea class="form-control mb-3" name="conditions_subtitle" rows="2" 
                                         placeholder="e.g., 'Expert care for a wide range of medical conditions'"><?= htmlspecialchars(getDeptValue($dept_data, 'conditions_subtitle')) ?></textarea>
                                <small class="form-text text-muted">This text appears below the "Conditions We Treat" heading</small>
                            </div>
                            
                            <div class="conditions-input-container">
                                <label class="form-label fw-bold">Medical Conditions <small class="text-muted">(One condition per line)</small></label>
                                <textarea class="form-control" name="conditions_list" rows="8" 
                                         placeholder="Heart Disease&#10;Hypertension&#10;Arrhythmia&#10;Heart Failure&#10;Coronary Artery Disease&#10;Valve Disorders&#10;..."><?= htmlspecialchars(getDeptValue($dept_data, 'conditions_list')) ?></textarea>
                                <small class="text-muted">Enter each condition on a new line. This will be displayed as a neat grid on the department page.</small>
                            </div>
                        </div>



                        <!-- Frequently Asked Questions Section -->
                        <div class="section-card">
                            <div class="section-header">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="section-title">
                                            <span class="icon-circle icon-faq text-white">
                                                <i class="fas fa-question-circle"></i>
                                            </span>
                                            Frequently Asked Questions
                                            <i class="fas fa-chevron-up section-toggle"></i>
                                        </h5>
                                        <p class="text-muted mb-0 small">Address common patient concerns and provide helpful information</p>
                                    </div>
                                    <button type="button" class="btn btn-add-modern" onclick="addFaq()">
                                        <i class="fas fa-plus me-1"></i> Add FAQ
                                    </button>
                                </div>
                            </div>
                            <div class="section-body">
                                <div class="form-subsection">
                                    <h6><i class="fas fa-info-circle me-2"></i>FAQ Introduction</h6>
                                    <label class="form-label fw-bold">FAQ Subtitle</label>
                                    <textarea class="form-control" name="faq_subtitle" rows="2" 
                                             placeholder="e.g., 'Get answers to commonly asked questions about our department'"><?= htmlspecialchars(getDeptValue($dept_data, 'faq_subtitle')) ?></textarea>
                                    <small class="form-text text-muted">This text appears below the "Frequently Asked Questions" heading</small>
                                </div>

                                <div class="form-subsection">
                                    <h6 class="mb-3"><i class="fas fa-list-ul me-2"></i>Questions & Answers</h6>
                                    
                                    <div id="faqContainer">
                                        <?php 
                                        $faq_questions = getDeptValue($dept_data, 'faq_questions', []);
                                        $faq_answers = getDeptValue($dept_data, 'faq_answers', []);
                                        
                                        // Ensure arrays (handle case where data might be strings)
                                        if (!is_array($faq_questions)) {
                                            $faq_questions = !empty($faq_questions) ? explode(',', $faq_questions) : [];
                                        }
                                        if (!is_array($faq_answers)) {
                                            $faq_answers = !empty($faq_answers) ? explode(',', $faq_answers) : [];
                                        }
                                        
                                        if (empty($faq_questions)) {
                                            $faq_questions = [''];
                                            $faq_answers = [''];
                                        }
                                        
                                        foreach ($faq_questions as $index => $faq_question): 
                                        ?>
                                        <div class="faq-item bg-light border rounded mb-3">
                                            <div class="dynamic-item-header">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <h6 class="mb-0 fw-bold text-info">
                                                        <i class="fas fa-question-circle me-2"></i>FAQ #<?= $index + 1 ?>
                                                    </h6>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFaq(this)">
                                                        <i class="fas fa-trash"></i> Remove
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="dynamic-item-body">
                                                <div class="row">
                                                    <div class="col-md-5">
                                                        <label class="form-label small text-muted">Question</label>
                                                        <input type="text" class="form-control" name="faq_questions[]" 
                                                               placeholder="e.g., What are the visiting hours?" 
                                                               value="<?= htmlspecialchars($faq_question) ?>">
                                                    </div>
                                                    <div class="col-md-7">
                                                        <label class="form-label small text-muted">Answer</label>
                                                        <textarea class="form-control" name="faq_answers[]" rows="3" 
                                                                 placeholder="Detailed answer to the question..."><?= htmlspecialchars($faq_answers[$index] ?? '') ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <!-- Add FAQ button at bottom -->
                                    <div class="text-center mt-3">
                                        <button type="button" class="btn btn-outline-info" onclick="addFaq()">
                                            <i class="fas fa-plus me-1"></i> Add Another FAQ
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="action-buttons">
                            <div class="btn-group-modern">
                                <button type="submit" class="btn btn-action">
                                    <i class="fas fa-save me-2"></i>Save Department
                                </button>
                                <button type="button" class="btn btn-outline-info" onclick="previewDepartment()">
                                    <i class="fas fa-eye me-2"></i>Preview
                                </button>
                                <a href="page-management.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Pages
                                </a>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Upload Modal -->
<div class="modal fade" id="imageModal" tabindex="-1" role="dialog" aria-labelledby="imageModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imageModalTitle">Insert Image</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Upload New Image</h6>
                        <div class="form-group">
                            <input type="file" class="form-control" id="modalImageUpload" accept="image/*">
                        </div>
                        <div id="uploadProgress" class="d-none">
                            <div class="progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6>Image Settings</h6>
                        <div class="form-group mb-2">
                            <label class="form-label">Alt Text</label>
                            <input type="text" class="form-control" id="imageAlt" placeholder="Describe this image">
                        </div>
                        <div class="form-group mb-2">
                            <label class="form-label">Width</label>
                            <input type="number" class="form-control" id="imageWidth" placeholder="Auto">
                        </div>
                        <div class="form-group mb-2">
                            <label class="form-label">Alignment</label>
                            <select class="form-select" id="imageAlign">
                                <option value="">None</option>
                                <option value="left">Left</option>
                                <option value="center">Center</option>
                                <option value="right">Right</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row mt-3" id="imagePreview" style="display: none;">
                    <div class="col-12">
                        <h6>Preview</h6>
                        <div class="text-center">
                            <img id="previewImg" src="" alt="Preview" style="max-width: 100%; max-height: 200px;">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="insertImageBtn" onclick="insertSelectedImage()">Insert Image</button>
            </div>
        </div>
    </div>
</div>

<style>
.editor-content {
    font-size: 14px;
    line-height: 1.6;
}

.editor-content h2 {
    color: #2c3e50;
    border-bottom: 2px solid #3498db;
    padding-bottom: 5px;
}

.editor-content h3 {
    color: #34495e;
    margin-top: 20px;
}

.editor-toolbar {
    background: #f8f9fa;
    padding: 10px;
    border: 1px solid #e9ecef;
    border-radius: 5px;
}
</style>

<style>
/* Enhanced Department Editor Styles */
.section-card {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 24px;
    transition: all 0.3s ease;
}

.section-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border-color: #0f477c;
}

.section-header {
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #e9ecef;
}

.section-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
}

.section-title i {
    font-size: 1.1rem;
}

.stat-input-group {
    background: white;
    padding: 15px;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    transition: border-color 0.3s ease;
}

.stat-input-group:hover {
    border-color: #0f477c;
}

.overview-card {
    background: white;
    transition: all 0.3s ease;
}

.overview-card:hover {
    border-color: #0f477c !important;
    box-shadow: 0 2px 8px rgba(15,71,124,0.1);
}

.service-item {
    transition: all 0.3s ease;
}

.service-item:hover {
    border-color: #28a745 !important;
    background-color: #f8f9fa !important;
}

.faq-item {
    transition: all 0.3s ease;
}

.faq-item:hover {
    border-color: #6c757d !important;
    background-color: #f8f9fa !important;
}

.conditions-input-container {
    background: white;
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.form-control:focus {
    border-color: #0f477c;
    box-shadow: 0 0 0 0.2rem rgba(15,71,124,0.25);
}

.btn-outline-primary:hover,
.btn-outline-secondary:hover,
.btn-outline-danger:hover {
    transform: translateY(-1px);
}

/* Progress indicator */
.form-progress {
    background: #e9ecef;
    height: 4px;
    border-radius: 2px;
    margin-bottom: 20px;
    overflow: hidden;
}

.form-progress-bar {
    background: linear-gradient(90deg, #0f477c, #28a745);
    height: 100%;
    width: 0%;
    transition: width 0.3s ease;
}

/* Enhanced Organization Styles */
.section-card {
    box-shadow: 0 2px 8px rgba(0,0,0,0.08) !important;
    border: 1px solid #e3e8f0 !important;
    border-radius: 12px !important;
}

.section-header {
    cursor: pointer;
    user-select: none;
    position: relative;
}

.section-toggle {
    transition: transform 0.3s ease;
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    opacity: 0.7;
}

.section-header:hover .section-toggle {
    opacity: 1;
}

.section-body {
    transition: all 0.3s ease;
}

.form-subsection {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 15px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.05);
}

.form-subsection h6 {
    color: #2c3e50;
    font-weight: 600;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 2px solid #e9ecef;
    font-size: 1.1rem;
}

.dynamic-item-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 8px 8px 0 0;
    padding: 10px 15px;
    margin-bottom: 15px;
    border: 1px solid #dee2e6;
    border-bottom: none;
}

.dynamic-item-body {
    border: 1px solid #dee2e6;
    border-top: none;
    border-radius: 0 0 8px 8px;
    padding: 15px;
    background: #fdfdfe;
}

.btn-add-modern {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    border: none;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
    box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3);
}

.btn-add-modern:hover {
    background: linear-gradient(135deg, #138496 0%, #117a8b 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(23, 162, 184, 0.4);
    color: white;
}

.icon-circle {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    margin-right: 10px;
}

.icon-basic { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.icon-stats { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
.icon-overview { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
.icon-services { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
.icon-conditions { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
.icon-faq { background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); }

.page-header-modern {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 30px;
    border-radius: 15px;
    margin-bottom: 30px;
    text-align: center;
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
}

.page-header-modern h2 {
    margin: 0;
    font-weight: 700;
    font-size: 2rem;
}

.page-header-modern p {
    margin: 10px 0 0 0;
    opacity: 0.9;
    font-size: 1.1rem;
}

.action-buttons {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 12px;
    margin: 30px 0;
    text-align: center;
    border: 1px solid #e9ecef;
}

.btn-group-modern .btn {
    margin: 0 8px;
    padding: 12px 24px;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

@media (max-width: 768px) {
    .section-card {
        padding: 16px;
    }
    
    .form-subsection {
        padding: 15px;
    }
    
    .btn-group-modern .btn {
        margin: 5px;
        padding: 10px 20px;
        font-size: 14px;
    }
}

/* Service Image Upload Styles */
.service-image-upload {
    position: relative;
}

.service-image-upload .current-image {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 10px;
    text-align: center;
}

.service-image-upload .current-image img {
    border-radius: 4px;
    border: 1px solid #dee2e6;
}

.service-image-upload .upload-controls input[type="file"] {
    border: 2px dashed #dee2e6;
    border-radius: 8px;
    padding: 12px;
    background: #f8f9fa;
    transition: all 0.3s ease;
}

.service-image-upload .upload-controls input[type="file"]:hover {
    border-color: #0f477c;
    background: #e7f1ff;
}

.service-image-upload .upload-controls input[type="file"]:focus {
    outline: none;
    border-color: #0f477c;
    box-shadow: 0 0 0 0.2rem rgba(15, 71, 124, 0.25);
}

.dynamic-item-body {
    background: white;
    border-radius: 8px;
    padding: 20px;
    margin-top: 15px;
}
</style>


<script>
// Simple JavaScript for department editor
function addService() {
    const container = document.getElementById('servicesContainer');
    const serviceCount = container.children.length;
    const serviceItem = document.createElement('div');
    serviceItem.className = 'service-item bg-light border rounded mb-3 p-4';
    serviceItem.innerHTML = `
        <div class="dynamic-item-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0 fw-bold text-primary">
                    <i class="fas fa-medical-kit me-2"></i>Service #${serviceCount + 1}
                </h6>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeService(this)">
                    <i class="fas fa-trash"></i> Remove
                </button>
            </div>
        </div>
        <div class="dynamic-item-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Service Name *</label>
                    <input type="text" class="form-control" name="service_names[]" placeholder="e.g., Angioplasty" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Service Image</label>
                    <div class="row">
                        <div class="col-md-8">
                            <input type="file" class="form-control mb-2" name="images[service_${serviceCount}]" accept="image/*">
                            <input type="text" class="form-control" name="service_images[]" placeholder="Or enter image path">
                        </div>
                        <div class="col-md-4">
                            <!-- Image preview will appear here -->
                        </div>
                    </div>
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-bold">Service Description</label>
                    <textarea class="form-control" name="service_descriptions[]" rows="3" placeholder="Detailed description..."></textarea>
                </div>
            </div>
        </div>
    `;
    container.appendChild(serviceItem);
}

function removeService(button) {
    button.closest('.service-item').remove();
}

function addFaq() {
    const container = document.getElementById('faqContainer');
    const faqCount = container.children.length;
    const faqItem = document.createElement('div');
    faqItem.className = 'faq-item bg-light border rounded mb-3';
    faqItem.innerHTML = `
        <div class="dynamic-item-header">
            <div class="d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-info">
                    <i class="fas fa-question-circle me-2"></i>FAQ #${faqCount + 1}
                </h6>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFaq(this)">
                    <i class="fas fa-trash"></i> Remove
                </button>
            </div>
        </div>
        <div class="dynamic-item-body">
            <div class="row">
                <div class="col-md-5">
                    <label class="form-label small text-muted">Question</label>
                    <input type="text" class="form-control" name="faq_questions[]" placeholder="e.g., What are the visiting hours?">
                </div>
                <div class="col-md-7">
                    <label class="form-label small text-muted">Answer</label>
                    <textarea class="form-control" name="faq_answers[]" rows="3" placeholder="Detailed answer..."></textarea>
                </div>
            </div>
        </div>
    `;
    container.appendChild(faqItem);
}

function removeFaq(button) {
    button.closest('.faq-item').remove();
}

function previewDepartment() {
    window.open('../public/pages/department.php', '_blank');
}
</script>