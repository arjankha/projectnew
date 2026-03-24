<?php
/**
 * Academics Section Editor
 * Manage content for the academics landing page sections
 * Follows the same structure as section-editor.php
 */

// Load everything automatically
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

// Helper function to get all sections for academics page
function getAcademicsSections() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM website_sections WHERE page = 'academics' AND is_active = 1 ORDER BY display_order, name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

// Helper function to get content for a section - organized by item number
function getSectionContent($section_id) {
    global $pdo;
    try {
        // Order by: 1) Extract number from identifier, 2) Field type priority
        $stmt = $pdo->prepare("SELECT * FROM website_content_sections WHERE section_id = ? AND status = 'active' ORDER BY 
            CAST(REGEXP_SUBSTR(identifier, '[0-9]+') AS UNSIGNED),
            CASE 
                WHEN identifier LIKE '%_title' OR identifier LIKE '%_name' OR identifier LIKE '%_question' THEN 1
                WHEN identifier LIKE '%_subtitle' OR identifier LIKE '%_short' OR identifier LIKE '%_batch' THEN 2
                WHEN identifier LIKE '%_description' OR identifier LIKE '%_answer' OR identifier LIKE '%_quote' OR identifier LIKE '%_message' THEN 3
                WHEN identifier LIKE '%_icon' THEN 4
                WHEN identifier LIKE '%_highlight' OR identifier LIKE '%_position' OR identifier LIKE '%_rating' THEN 5
                WHEN identifier LIKE '%_image' OR identifier LIKE '%_logo' OR identifier LIKE '%_video' THEN 6
                WHEN identifier LIKE '%_link' OR identifier LIKE '%_cta%' THEN 7
                ELSE 8
            END, identifier");
        $stmt->execute([$section_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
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
                                $content_data[$identifier] = '/mymediqhmis/uploads/sections/' . $new_filename;
                            }
                        }
                    }
                }
            }
            
            foreach ($content_data as $identifier => $content) {
                // Skip empty image fields that don't have uploads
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
                    $name = ucwords(str_replace(['_', '-'], ' ', str_replace('academics_', '', $identifier)));
                    $content_type = (strpos($identifier, 'image') !== false || strpos($identifier, 'video') !== false) ? 'image' : 'text';
                    $stmt = $pdo->prepare("INSERT INTO website_content_sections (identifier, name, content, section_id, content_type, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 'active', NOW(), NOW())");
                    $stmt->execute([$identifier, $name, $content, $section_id, $content_type]);
                }
            }
            
            $success_message = "Section content updated successfully!";
        } elseif ($action === 'save_section') {
            $section_data = [
                'name' => $_POST['name'],
                'identifier' => $_POST['identifier'],
                'page' => 'academics',
                'description' => $_POST['description'],
                'display_order' => $_POST['display_order'],
                'is_active' => isset($_POST['is_active']) ? 1 : 0
            ];
            
            if (isset($_POST['section_id']) && !empty($_POST['section_id'])) {
                $stmt = $pdo->prepare("UPDATE website_sections SET name = ?, identifier = ?, description = ?, display_order = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$section_data['name'], $section_data['identifier'], $section_data['description'], $section_data['display_order'], $section_data['is_active'], $_POST['section_id']]);
                $success_message = "Section updated successfully!";
            } else {
                $stmt = $pdo->prepare("INSERT INTO website_sections (name, identifier, page, description, display_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$section_data['name'], $section_data['identifier'], $section_data['page'], $section_data['description'], $section_data['display_order'], $section_data['is_active']]);
                $success_message = "Section created successfully!";
            }
        } elseif ($action === 'add_content_field') {
            $section_id = $_POST['section_id'];
            $identifier = $_POST['field_identifier'];
            $name = $_POST['field_name'];
            $content_type = $_POST['field_type'];
            
            $stmt = $pdo->prepare("INSERT INTO website_content_sections (identifier, name, content, section_id, content_type, status, created_at, updated_at) VALUES (?, ?, '', ?, ?, 'active', NOW(), NOW())");
            $stmt->execute([$identifier, $name, $section_id, $content_type]);
            $success_message = "Content field added successfully!";
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

$sections = getAcademicsSections();
$current_section_id = $_GET['section_id'] ?? ($sections[0]['id'] ?? null);
$current_section = null;
$section_content = [];

if ($current_section_id) {
    foreach ($sections as $section) {
        if ($section['id'] == $current_section_id) {
            $current_section = $section;
            break;
        }
    }
    $section_content = getSectionContent($current_section_id);
}

// Function to render content field based on type
function renderContentField($content) {
    $identifier = htmlspecialchars($content['identifier']);
    $name = htmlspecialchars($content['name']);
    $value = htmlspecialchars($content['content']);
    $is_image = strpos($identifier, 'image') !== false || strpos($identifier, 'video') !== false || $content['content_type'] === 'image';
    $is_textarea = $content['content_type'] === 'textarea' || strlen($content['content']) > 100 || strpos($identifier, 'description') !== false || strpos($identifier, 'content') !== false || strpos($identifier, 'message') !== false;
    $is_icon = strpos($identifier, 'icon') !== false;
    
    $output = '<div class="mb-3 p-3 border-start border-primary border-3 bg-light rounded">';
    $output .= '<label class="form-label fw-bold text-dark">';
    $output .= $name;
    $output .= '<span class="badge bg-secondary ms-2 small">' . $identifier . '</span>';
    $output .= '</label>';
    
    if ($is_image) {
        $output .= '<div class="row">';
        $output .= '<div class="col-md-8">';
        $output .= '<div class="input-group mb-2">';
        $output .= '<input type="text" class="form-control" name="content[' . $identifier . ']" id="' . $identifier . '" value="' . $value . '" placeholder="Image URL">';
        $output .= '<button type="button" class="btn btn-outline-primary" onclick="openUniversalMediaLibrary(\'' . $identifier . '\')">';
        $output .= '<i class="fas fa-images me-1"></i>Choose';
        $output .= '</button>';
        $output .= '</div>';
        $output .= '<input type="file" class="form-control form-control-sm" name="images[' . $identifier . ']" accept="image/*">';
        $output .= '</div>';
        $output .= '<div class="col-md-4 text-center">';
        if (!empty($content['content'])) {
            $img_src = strpos($content['content'], '/') === 0 ? $content['content'] : '../' . $content['content'];
            $output .= '<img src="' . $img_src . '" alt="Preview" class="img-thumbnail" style="max-width: 120px; max-height: 80px;">';
        } else {
            $output .= '<div class="text-muted small"><i class="fas fa-image fa-2x mb-1"></i><br>No image</div>';
        }
        $output .= '</div>';
        $output .= '</div>';
    } elseif ($is_icon) {
        $output .= '<div class="input-group">';
        $output .= '<span class="input-group-text"><i class="' . $value . '"></i></span>';
        $output .= '<input type="text" class="form-control" name="content[' . $identifier . ']" value="' . $value . '" placeholder="fas fa-icon-name">';
        $output .= '</div>';
        $output .= '<small class="form-text text-muted">Enter Font Awesome icon class (e.g., fas fa-graduation-cap)</small>';
    } elseif ($is_textarea) {
        $output .= '<textarea class="form-control" name="content[' . $identifier . ']" rows="3">' . $value . '</textarea>';
    } else {
        $output .= '<input type="text" class="form-control" name="content[' . $identifier . ']" value="' . $value . '">';
    }
    
    $output .= '</div>';
    return $output;
}

$page_title = 'Academics Section Editor';
?>

<div class="page-inner">
    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
        <div>
            <h3 class="fw-bold mb-3">
                <i class="fas fa-graduation-cap me-2"></i>
                Academics Section Editor
            </h3>
            <h6 class="op-7 mb-2">Manage all academics page sections and their content</h6>
        </div>
        <div class="ms-md-auto py-2 py-md-0">
            <a href="academics-data-manager.php" class="btn btn-info me-2">
                <i class="fas fa-database me-2"></i>Data Manager
            </a>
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
                <div class="card-header bg-primary text-white">
                    <h6 class="card-title mb-0"><i class="fas fa-list me-2"></i>Academics Sections</h6>
                </div>
                <div class="card-body p-2" style="max-height: 70vh; overflow-y: auto;">
                    <?php if (empty($sections)): ?>
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-folder-open fa-2x mb-2"></i>
                            <p class="mb-0">No sections found</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($sections as $section): ?>
                            <a href="?section_id=<?= $section['id'] ?>" 
                               class="d-block p-2 mb-2 rounded text-decoration-none <?= $section['id'] == $current_section_id ? 'bg-primary text-white' : 'bg-light text-dark border' ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="small"><?= htmlspecialchars($section['name']) ?></strong>
                                    <span class="badge <?= $section['id'] == $current_section_id ? 'bg-white text-primary' : 'bg-secondary' ?>"><?= $section['display_order'] ?></span>
                                </div>
                                <small class="<?= $section['id'] == $current_section_id ? 'text-white-50' : 'text-muted' ?>"><?= htmlspecialchars($section['description']) ?></small>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="card-title mb-0"><i class="fas fa-external-link-alt me-2"></i>Quick Links</h6>
                </div>
                <div class="card-body p-2">
                    <a href="/mymediqhmis/academics" target="_blank" class="btn btn-outline-success btn-sm w-100 mb-2">
                        <i class="fas fa-eye me-2"></i>View Live Page
                    </a>
                    <a href="section-editor.php" class="btn btn-outline-secondary btn-sm w-100">
                        <i class="fas fa-globe me-2"></i>Homepage Sections
                    </a>
                </div>
            </div>
        </div>

        <!-- Content Editor -->
        <div class="col-md-9">
            <?php if ($current_section): ?>
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="card-title mb-1">
                                <i class="fas fa-edit me-2"></i><?= htmlspecialchars($current_section['name']) ?>
                            </h5>
                            <p class="card-text text-muted mb-1"><?= htmlspecialchars($current_section['description']) ?></p>
                            <small class="text-info">
                                <i class="fas fa-code me-1"></i>
                                Section ID: <code><?= $current_section['identifier'] ?></code>
                            </small>
                        </div>
                        <div>
                            <button class="btn btn-outline-primary btn-sm me-1" data-bs-toggle="modal" data-bs-target="#addFieldModal">
                                <i class="fas fa-plus me-1"></i>Add Field
                            </button>
                            <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#editSectionModal">
                                <i class="fas fa-cog me-1"></i>Settings
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="save_content">
                            <input type="hidden" name="section_id" value="<?= $current_section['id'] ?>">

                            <?php if (empty($section_content)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No content fields found for this section. 
                                    <button type="button" class="btn btn-sm btn-primary ms-2" data-bs-toggle="modal" data-bs-target="#addFieldModal">
                                        <i class="fas fa-plus me-1"></i>Add Content Field
                                    </button>
                                </div>
                            <?php else: ?>
                                <?php
                                // Group content by item number for better organization
                                $current_item = null;
                                $item_count = 0;
                                ?>
                                <div class="row">
                                    <?php foreach ($section_content as $content): 
                                        // Extract item number from identifier (e.g., academics_feature1_title -> 1)
                                        preg_match('/(\d+)/', $content['identifier'], $matches);
                                        $item_num = $matches[1] ?? null;
                                        
                                        // If new item number, show separator
                                        if ($item_num !== null && $item_num !== $current_item):
                                            $current_item = $item_num;
                                            $item_count++;
                                    ?>
                                        <div class="col-12">
                                            <div class="d-flex align-items-center my-3 <?= $item_count > 1 ? 'border-top pt-4' : '' ?>">
                                                <span class="badge bg-primary rounded-circle me-2" style="width: 28px; height: 28px; line-height: 20px;"><?= $item_num ?></span>
                                                <h6 class="mb-0 text-primary">Item <?= $item_num ?></h6>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                        <div class="col-12">
                                            <?= renderContentField($content) ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                <div>
                                    <span class="text-muted small">
                                        <i class="fas fa-info-circle me-1"></i>
                                        <?= count($section_content) ?> field(s) in this section
                                    </span>
                                </div>
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-hand-pointer fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">Select a Section</h4>
                        <p class="text-muted">Choose a section from the left sidebar to edit its content</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newSectionModal">
                            <i class="fas fa-plus me-2"></i>Create New Section
                        </button>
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
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Create New Section</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Section Name</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g., Academics Hero">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Identifier</label>
                        <input type="text" name="identifier" class="form-control" required placeholder="e.g., academics_hero">
                        <small class="text-muted">Unique identifier, lowercase with underscores</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Brief description of this section"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Display Order</label>
                                <input type="number" name="display_order" class="form-control" value="<?= count($sections) + 1 ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <div class="form-check mt-2">
                                    <input type="checkbox" name="is_active" class="form-check-input" id="is_active" checked>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Create Section</button>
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
                    <h5 class="modal-title"><i class="fas fa-cog me-2"></i>Edit Section Settings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Section Name</label>
                        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($current_section['name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Identifier</label>
                        <input type="text" name="identifier" class="form-control" required value="<?= htmlspecialchars($current_section['identifier']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($current_section['description']) ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Display Order</label>
                                <input type="number" name="display_order" class="form-control" value="<?= $current_section['display_order'] ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <div class="form-check mt-2">
                                    <input type="checkbox" name="is_active" class="form-check-input" id="edit_is_active" <?= $current_section['is_active'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="edit_is_active">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Add Field Modal -->
<?php if ($current_section): ?>
<div class="modal fade" id="addFieldModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add_content_field">
                <input type="hidden" name="section_id" value="<?= $current_section['id'] ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add Content Field</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Field Name</label>
                        <input type="text" name="field_name" class="form-control" required placeholder="e.g., Hero Title">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Field Identifier</label>
                        <div class="input-group">
                            <span class="input-group-text"><?= $current_section['identifier'] ?>_</span>
                            <input type="text" name="field_identifier_suffix" class="form-control" required placeholder="title" id="fieldSuffix">
                        </div>
                        <input type="hidden" name="field_identifier" id="fullIdentifier">
                        <small class="text-muted">Lowercase with underscores, e.g., title, description, image</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Field Type</label>
                        <select name="field_type" class="form-select">
                            <option value="text">Text (Short)</option>
                            <option value="textarea">Textarea (Long)</option>
                            <option value="image">Image/Video URL</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Field</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Wait for jQuery
(function waitForjQuery() {
    if (typeof jQuery !== 'undefined') {
        $(document).ready(function() {
            // Auto-generate full identifier when suffix is entered
            $('#fieldSuffix').on('input', function() {
                var prefix = '<?= $current_section['identifier'] ?? '' ?>_';
                var suffix = $(this).val().toLowerCase().replace(/[^a-z0-9_]/g, '_');
                $('#fullIdentifier').val(prefix + suffix);
            });
            
            // Submit handler to set the full identifier
            $('#addFieldModal form').on('submit', function() {
                var prefix = '<?= $current_section['identifier'] ?? '' ?>_';
                var suffix = $('#fieldSuffix').val().toLowerCase().replace(/[^a-z0-9_]/g, '_');
                $('#fullIdentifier').val(prefix + suffix);
            });
        });
    } else {
        setTimeout(waitForjQuery, 50);
    }
})();
</script>

<?php 
// Include the universal media library modal
include __DIR__ . '/media-library-modal.php'; 
?>
