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
            $upload_dir = '../uploads/pages/';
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
                            $relative_path = 'uploads/pages/' . $new_filename;
                            if ($identifier === 'feature_image') {
                                $feature_image = $relative_path;
                            } elseif ($identifier === 'cover_image') {
                                $cover_image = $relative_path;
                            } elseif (strpos($identifier, 'section_') === 0) {
                                $section_index = str_replace('section_', '', $identifier);
                                $_POST['section_images'][$section_index] = $relative_path;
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
        
        // Start database transaction
        $pdo->beginTransaction();
        
        try {
            // Update main page record
            $stmt = $pdo->prepare("UPDATE website_pages SET 
                title = ?, 
                featured_image = ?,
                cover_image = ?,
                content = ?,
                seo_title = ?,
                seo_description = ?,
                seo_keywords = ?,
                updated_at = NOW() 
                WHERE id = ?");
            
            $stmt->execute([
                $_POST['page_title'],
                $feature_image,
                $cover_image,
                $_POST['page_content'] ?? '',
                $_POST['seo_title'] ?? '',
                $_POST['seo_description'] ?? '',
                $_POST['seo_keywords'] ?? '',
                $page_id
            ]);
            
            // Delete existing page content fields for this page
            $delete_stmt = $pdo->prepare("DELETE FROM page_contents WHERE page_id = ?");
            $delete_stmt->execute([$page_id]);
            
            // Insert page contents
            $insert_stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?)");
            
            // Save page subtitle
            if (!empty($_POST['page_subtitle'])) {
                $insert_stmt->execute([$page_id, 'page_subtitle', $_POST['page_subtitle'], 'text']);
            }
            
            // Handle Dynamic Sections
            if (!empty($_POST['section_titles']) && is_array($_POST['section_titles'])) {
                $section_titles = array_filter($_POST['section_titles']);
                $section_descriptions = $_POST['section_descriptions'] ?? [];
                $section_images = $_POST['section_images'] ?? [];
                
                if (!empty($section_titles)) {
                    $insert_stmt->execute([$page_id, 'section_titles', json_encode(array_values($section_titles)), 'json']);
                    $insert_stmt->execute([$page_id, 'section_descriptions', json_encode(array_values($section_descriptions)), 'json']);
                    $insert_stmt->execute([$page_id, 'section_images', json_encode(array_values($section_images)), 'json']);
                }
            }
            
            // Commit transaction
            $pdo->commit();
            
            header("Location: page-editor.php?id=" . $page_id . "&success=1");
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
    $stmt = $pdo->prepare("SELECT * FROM website_pages WHERE id = ?");
    $stmt->execute([$page_id]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$page) {
        header("Location: page-management.php?error=" . urlencode("Page not found"));
        exit;
    }
} else {
    header("Location: page-management.php?error=" . urlencode("No page ID specified"));
    exit;
}

// Load page contents
$page_data = [];
$stmt = $pdo->prepare("SELECT field_name, field_value, field_type FROM page_contents WHERE page_id = ?");
$stmt->execute([$page_id]);
$contents = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($contents as $content) {
    $value = $content['field_value'];
    if ($content['field_type'] === 'json') {
        $decoded = json_decode($value, true);
        $page_data[$content['field_name']] = $decoded !== null ? $decoded : $value;
    } else {
        $page_data[$content['field_name']] = $value;
    }
}

// Check for success message
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success_message = "Page content saved successfully!";
}

// Helper function to get page field value
function getPageValue($data, $field, $default = '') {
    if (isset($data[$field])) {
        return $data[$field];
    }
    return $default;
}

$page_title = 'Page Editor - ' . htmlspecialchars($page['title']);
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
.icon-content { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.icon-sections { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
.icon-seo { background: linear-gradient(135deg, #fc4a1a 0%, #f7b733 100%); }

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
                <i class="fas fa-file-alt me-2"></i>
                Page Editor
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
            <button type="submit" form="pageForm" class="btn btn-primary btn-round">
                <i class="fas fa-save"></i> Save Page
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
            <form id="pageForm" method="POST" enctype="multipart/form-data">
                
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
                                <label class="form-label fw-bold">Page Title *</label>
                                <input type="text" class="form-control form-control-lg" name="page_title" 
                                       placeholder="Enter page title" 
                                       value="<?= htmlspecialchars($page['title']) ?>" required>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-bold">Subtitle</label>
                                <input type="text" class="form-control" name="page_subtitle" 
                                       placeholder="Optional subtitle or tagline" 
                                       value="<?= htmlspecialchars(getPageValue($page_data, 'page_subtitle', '')) ?>">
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

                <!-- Main Content Section -->
                <div class="section-card">
                    <div class="section-header" onclick="toggleSection(this)">
                        <h5 class="section-title">
                            <span class="icon-circle icon-content text-white">
                                <i class="fas fa-edit"></i>
                            </span>
                            Main Content
                            <i class="fas fa-chevron-up section-toggle"></i>
                        </h5>
                    </div>
                    <div class="section-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Page Content</label>
                            <textarea class="form-control" name="page_content" rows="12" id="pageContent"
                                      placeholder="Enter the main content of your page. You can use HTML for formatting."><?= htmlspecialchars($page['content'] ?? '') ?></textarea>
                            <small class="form-text text-muted">You can use HTML tags for formatting. Basic tags like &lt;p&gt;, &lt;h2&gt;, &lt;ul&gt;, &lt;strong&gt; are supported.</small>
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
                            Additional Sections
                            <i class="fas fa-chevron-up section-toggle"></i>
                        </h5>
                    </div>
                    <div class="section-body">
                        <p class="text-muted mb-3">Add additional content sections with images</p>
                        
                        <div id="sectionsContainer">
                            <?php 
                            $section_titles = getPageValue($page_data, 'section_titles', []);
                            $section_descriptions = getPageValue($page_data, 'section_descriptions', []);
                            $section_images = getPageValue($page_data, 'section_images', []);
                            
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
                                        <label class="form-label">Section Title</label>
                                        <input type="text" class="form-control" name="section_titles[]" 
                                               value="<?= htmlspecialchars($title) ?>" placeholder="Section Title">
                                    </div>
                                    <div class="col-md-12 mb-2">
                                        <label class="form-label">Section Content</label>
                                        <textarea class="form-control" name="section_descriptions[]" rows="4" 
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

                <!-- SEO Section -->
                <div class="section-card">
                    <div class="section-header" onclick="toggleSection(this)">
                        <h5 class="section-title">
                            <span class="icon-circle icon-seo text-white">
                                <i class="fas fa-search"></i>
                            </span>
                            SEO Settings
                            <i class="fas fa-chevron-up section-toggle"></i>
                        </h5>
                    </div>
                    <div class="section-body">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-bold">SEO Title</label>
                                <input type="text" class="form-control" name="seo_title" 
                                       value="<?= htmlspecialchars($page['seo_title'] ?? '') ?>" 
                                       placeholder="SEO optimized title (50-60 characters recommended)">
                                <small class="form-text text-muted">Leave empty to use page title</small>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-bold">Meta Description</label>
                                <textarea class="form-control" name="seo_description" rows="3" 
                                          placeholder="Brief description for search engines (150-160 characters recommended)"><?= htmlspecialchars($page['seo_description'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-bold">Keywords</label>
                                <input type="text" class="form-control" name="seo_keywords" 
                                       value="<?= htmlspecialchars($page['seo_keywords'] ?? '') ?>" 
                                       placeholder="keyword1, keyword2, keyword3">
                                <small class="form-text text-muted">Comma-separated keywords</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="text-end mb-4">
                    <a href="page-management.php" class="btn btn-secondary btn-lg me-2">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Save Page
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let sectionCount = <?= count($section_titles ?? []) ?>;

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
                    <label class="form-label">Section Title</label>
                    <input type="text" class="form-control" name="section_titles[]" placeholder="Section Title">
                </div>
                <div class="col-md-12 mb-2">
                    <label class="form-label">Section Content</label>
                    <textarea class="form-control" name="section_descriptions[]" rows="4" placeholder="Section content..."></textarea>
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

function removeItem(btn) {
    if (confirm('Are you sure you want to remove this section?')) {
        btn.closest('.dynamic-item').remove();
        updateItemNumbers();
    }
}

function updateItemNumbers() {
    document.querySelectorAll('#sectionsContainer .dynamic-item').forEach((item, index) => {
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
