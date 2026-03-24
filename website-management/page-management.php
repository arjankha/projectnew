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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        $title = trim($_POST['title']);
        $slug = trim($_POST['slug']);
        $page_type = $_POST['page_type'];
        $content = $_POST['content'];
        $status = $_POST['status'];
        $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        
        if ($action === 'create') {
            $stmt = $pdo->prepare("
                INSERT INTO website_pages (title, slug, page_type, content, status, parent_id, created_by, static)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$title, $slug, $page_type, $content, $status, $parent_id, $_SESSION['user_id'], (int)($_POST['static'] ?? 0)]);
            $page_id = $pdo->lastInsertId();
            $message = "Page created successfully!";
        } else {
            $page_id = (int)$_POST['page_id'];
            
            // Check if page is static - prevent editing
            $check_stmt = $pdo->prepare("SELECT static FROM website_pages WHERE id = ?");
            $check_stmt->execute([$page_id]);
            $existing_page = $check_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing_page && $existing_page['static'] == 1) {
                throw new Exception("Cannot edit static pages. Static pages are protected from modification.");
            }
            
            $stmt = $pdo->prepare("
                UPDATE website_pages 
                SET title=?, slug=?, page_type=?, content=?, status=?, parent_id=?, static=?, updated_at=NOW()
                WHERE id=?
            ");
            $stmt->execute([$title, $slug, $page_type, $content, $status, $parent_id, (int)($_POST['static'] ?? 0), $page_id]);
            
            // Auto-update related menu items when page is updated
            $menu_update_stmt = $pdo->prepare("
                UPDATE website_menu_items 
                SET title = ?, url = ? 
                WHERE page_id = ?
            ");
            $menu_update_stmt->execute([$title, $slug, $page_id]);
            
            $message = "Page updated successfully!";
        }
        
        // Handle meta fields
        if (isset($_POST['meta_keys']) && is_array($_POST['meta_keys'])) {
            // Delete existing meta
            $stmt = $pdo->prepare("DELETE FROM website_page_meta WHERE page_id = ?");
            $stmt->execute([$page_id]);
            
            // Insert new meta
            $meta_stmt = $pdo->prepare("INSERT INTO website_page_meta (page_id, meta_key, meta_value) VALUES (?, ?, ?)");
            foreach ($_POST['meta_keys'] as $index => $meta_key) {
                $meta_value = $_POST['meta_values'][$index] ?? '';
                if (!empty($meta_key) && !empty($meta_value)) {
                    $meta_stmt->execute([$page_id, $meta_key, $meta_value]);
                }
            }
        }
        
        header("Location: page-management.php?success=" . urlencode($message));
        exit;
    }
    
    if ($action === 'update_content') {
        $page_id = (int)$_POST['page_id'];
        $content = $_POST['content'] ?? '';
        
        // Check if page is static - prevent editing
        $check_stmt = $pdo->prepare("SELECT static, title FROM website_pages WHERE id = ?");
        $check_stmt->execute([$page_id]);
        $existing_page = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing_page && $existing_page['static'] == 1) {
            throw new Exception("Cannot edit content of static page '" . $existing_page['title'] . "'. Static pages are protected.");
        }
        
        // Update only the content
        $stmt = $pdo->prepare("UPDATE website_pages SET content = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$content, $page_id]);
        
        header("Location: page-management.php?success=" . urlencode("Page content updated successfully!"));
        exit;
    }
    
    if ($action === 'delete') {
        $page_id = (int)$_POST['page_id'];
        
        // Check if page is static - prevent deletion
        $check_stmt = $pdo->prepare("SELECT static, title FROM website_pages WHERE id = ?");
        $check_stmt->execute([$page_id]);
        $page_to_delete = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($page_to_delete && $page_to_delete['static'] == 1) {
            header("Location: page-management.php?error=" . urlencode("Cannot delete static page '" . $page_to_delete['title'] . "'. Static pages are protected."));
        } else {
            $stmt = $pdo->prepare("DELETE FROM website_pages WHERE id = ?");
            $stmt->execute([$page_id]);
            header("Location: page-management.php?success=Page deleted successfully!");
        }
        exit;
    }
    
    // Handle import static pages
    if ($action === 'import_static_pages') {
        $imported = 0;
        $skipped = 0;
        $errors = [];
        
        $selected_files = $_POST['import_files'] ?? [];
        
        if (empty($selected_files)) {
            header("Location: page-management.php?error=" . urlencode("No files selected for import."));
            exit;
        }
        
        foreach ($selected_files as $file) {
            // Sanitize filename
            $file = basename($file);
            $file_path = __DIR__ . '/../public/pages/' . $file;
            
            if (!file_exists($file_path) || pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
                $errors[] = "Invalid file: $file";
                continue;
            }
            
            // Generate slug from filename (remove .php extension)
            $slug = pathinfo($file, PATHINFO_FILENAME);
            
            // Check if page with this slug already exists
            $check = $pdo->prepare("SELECT id FROM website_pages WHERE slug = ?");
            $check->execute([$slug]);
            if ($check->fetch()) {
                $skipped++;
                continue; // Skip existing
            }
            
            // Generate title from slug
            $title = ucwords(str_replace(['-', '_'], ' ', $slug));
            
            // Determine page type based on filename
            $page_type = 'page';
            if (strpos($slug, 'department') !== false || in_array($slug, ['departments'])) {
                $page_type = 'department';
            } elseif (strpos($slug, 'service') !== false || in_array($slug, ['services'])) {
                $page_type = 'service';
            } elseif (strpos($slug, 'doctor') !== false || in_array($slug, ['doctors', 'find-doctors'])) {
                $page_type = 'doctor';
            } elseif (strpos($slug, 'blog') !== false || strpos($slug, 'news') !== false) {
                $page_type = 'post';
            }
            
            // Insert into database
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO website_pages (title, slug, page_type, content, status, static, created_by, created_at)
                    VALUES (?, ?, ?, ?, 'active', 1, ?, NOW())
                ");
                $content = "<!-- Static page managed via /public/pages/{$file} file -->\nThis page content is managed through the static PHP file located at /public/pages/{$file}";
                $stmt->execute([$title, $slug, $page_type, $content, $_SESSION['user_id']]);
                $imported++;
            } catch (Exception $e) {
                $errors[] = "Failed to import $file: " . $e->getMessage();
            }
        }
        
        $message = "Imported $imported page(s)";
        if ($skipped > 0) {
            $message .= ", skipped $skipped (already exist)";
        }
        if (!empty($errors)) {
            $message .= ". Errors: " . implode(', ', array_slice($errors, 0, 3));
        }
        
        header("Location: page-management.php?success=" . urlencode($message));
        exit;
    }
}

// Get pages
$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$source_filter = $_GET['source'] ?? ''; // static or dynamic
$sort_by = $_GET['sort'] ?? 'title';
$sort_order = $_GET['order'] ?? 'asc';

$where_conditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(p.title LIKE ? OR p.slug LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($type_filter)) {
    $where_conditions[] = "p.page_type = ?";
    $params[] = $type_filter;
}

if (!empty($status_filter)) {
    $where_conditions[] = "p.status = ?";
    $params[] = $status_filter;
}

if ($source_filter !== '') {
    $where_conditions[] = "p.static = ?";
    $params[] = ($source_filter === 'static') ? 1 : 0;
}

$where_clause = implode(' AND ', $where_conditions);

// Build ORDER BY clause
$valid_sort_columns = ['title', 'slug', 'page_type', 'status', 'created_at', 'updated_at'];
$sort_column = in_array($sort_by, $valid_sort_columns) ? $sort_by : 'title';
$sort_direction = strtolower($sort_order) === 'desc' ? 'DESC' : 'ASC';

$stmt = $pdo->prepare("
    SELECT p.*, u.username as created_by_name, parent.title as parent_title,
           (SELECT COUNT(*) FROM website_pages child WHERE child.parent_id = p.id) as children_count
    FROM website_pages p
    LEFT JOIN users u ON p.created_by = u.id
    LEFT JOIN website_pages parent ON p.parent_id = parent.id
    WHERE $where_clause
    ORDER BY 
        CASE WHEN p.parent_id IS NULL THEN p.id ELSE p.parent_id END,
        CASE WHEN p.parent_id IS NULL THEN 0 ELSE 1 END,
        p.{$sort_column} {$sort_direction}
");
$stmt->execute($params);
$all_pages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get counts for quick filters
$counts_stmt = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_count,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_count,
        SUM(CASE WHEN static = 1 THEN 1 ELSE 0 END) as static_count,
        SUM(CASE WHEN static = 0 THEN 1 ELSE 0 END) as dynamic_count,
        SUM(CASE WHEN page_type = 'page' THEN 1 ELSE 0 END) as page_count,
        SUM(CASE WHEN page_type = 'department' THEN 1 ELSE 0 END) as department_count,
        SUM(CASE WHEN page_type = 'service' THEN 1 ELSE 0 END) as service_count,
        SUM(CASE WHEN page_type = 'doctor' THEN 1 ELSE 0 END) as doctor_count,
        SUM(CASE WHEN page_type = 'post' THEN 1 ELSE 0 END) as post_count
    FROM website_pages
");
$counts = $counts_stmt->fetch(PDO::FETCH_ASSOC);

// Organize pages hierarchically
function organizePages($pages) {
    $organized = [];
    $children = [];
    
    // First, separate parent pages and children
    foreach ($pages as $page) {
        if ($page['parent_id'] === null) {
            $organized[$page['id']] = $page;
            $organized[$page['id']]['children'] = [];
        } else {
            $children[] = $page;
        }
    }
    
    // Then, assign children to their parents
    foreach ($children as $child) {
        if (isset($organized[$child['parent_id']])) {
            $organized[$child['parent_id']]['children'][] = $child;
        } else {
            // Orphaned child - add as top level
            $organized[$child['id']] = $child;
            $organized[$child['id']]['children'] = [];
        }
    }
    
    return array_values($organized);
}

$pages = organizePages($all_pages);

// Get page for editing
$edit_page = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM website_pages WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_page = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get meta fields
    if ($edit_page) {
        $stmt = $pdo->prepare("SELECT * FROM website_page_meta WHERE page_id = ? ORDER BY meta_key");
        $stmt->execute([$edit_id]);
        $edit_page['meta'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<style>
.page-type-badge {
    font-size: 0.75em;
}
.meta-field {
    margin-bottom: 10px;
}
.url-preview {
    background: #f8f9fa;
    padding: 8px;
    border-radius: 4px;
    font-family: monospace;
    margin-top: 5px;
}

/* Enhanced Visual Styling */
.badge-static { 
    background: linear-gradient(135deg, #007bff, #0056b3); 
    color: white;
}
.badge-dynamic { 
    background: linear-gradient(135deg, #28a745, #1e7e34); 
    color: white;
}
.badge-blog { 
    background: linear-gradient(135deg, #ffc107, #d39e00); 
    color: white;
}

.page-type {
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.5px;
}

.info-panel {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
}

.filter-btn {
    transition: all 0.2s ease;
}

.table th {
    border-top: none;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.5px;
    color: #495057;
}
</style>

<!-- WordPress-Style Page Management -->
<div class="page-inner">
    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
        <div>
            <h3 class="fw-bold mb-3">Page Management</h3>
            <h6 class="op-7 mb-2">WordPress-Style Content Management System</h6>
            <div class="mb-2">
                <span class="badge badge-secondary me-2"><i class="fas fa-file-alt"></i> Static Pages</span> 
                <span class="badge badge-primary me-2"><i class="fas fa-database"></i> Dynamic Pages</span>
                <span class="badge badge-info"><i class="fas fa-newspaper"></i> News/Blog</span>
            </div>
        </div>
        <div class="ms-md-auto py-2 py-md-0">
            <button class="btn btn-success btn-round me-2" data-bs-toggle="modal" data-bs-target="#importModal">
                <i class="fas fa-file-import"></i> Import Static Pages
            </button>
            <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#pageModal">
                <i class="fas fa-plus"></i> Add New Page
            </button>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <span data-notify="icon" class="fas fa-check"></span>
                    <span data-notify="message"><?= htmlspecialchars($_GET['success']) ?></span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <span data-notify="icon" class="fas fa-exclamation-triangle"></span>
                    <span data-notify="message"><?= htmlspecialchars($_GET['error']) ?></span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-filter"></i> Filters</h5>
                        <div>
                            <span class="badge bg-secondary me-1"><?= $counts['total'] ?? 0 ?> Total</span>
                            <span class="badge bg-success me-1"><?= $counts['active_count'] ?? 0 ?> Active</span>
                            <span class="badge bg-warning text-dark"><?= $counts['draft_count'] ?? 0 ?> Draft</span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <form method="GET" action="page-management.php" class="row g-3" id="filterForm">
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Search</label>
                            <input type="text" class="form-control" name="search" placeholder="Search title or slug..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted">Page Type</label>
                            <select name="type" class="form-select">
                                <option value="">All Types</option>
                                <option value="page" <?= $type_filter === 'page' ? 'selected' : '' ?>>Page (<?= $counts['page_count'] ?? 0 ?>)</option>
                                <option value="department" <?= $type_filter === 'department' ? 'selected' : '' ?>>Department (<?= $counts['department_count'] ?? 0 ?>)</option>
                                <option value="service" <?= $type_filter === 'service' ? 'selected' : '' ?>>Service (<?= $counts['service_count'] ?? 0 ?>)</option>
                                <option value="doctor" <?= $type_filter === 'doctor' ? 'selected' : '' ?>>Doctor (<?= $counts['doctor_count'] ?? 0 ?>)</option>
                                <option value="post" <?= $type_filter === 'post' ? 'selected' : '' ?>>Post (<?= $counts['post_count'] ?? 0 ?>)</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Status</option>
                                <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                <option value="draft" <?= $status_filter === 'draft' ? 'selected' : '' ?>>Draft</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted">Source</label>
                            <select name="source" class="form-select">
                                <option value="">All Sources</option>
                                <option value="static" <?= $source_filter === 'static' ? 'selected' : '' ?>>Static (<?= $counts['static_count'] ?? 0 ?>)</option>
                                <option value="dynamic" <?= $source_filter === 'dynamic' ? 'selected' : '' ?>>Dynamic (<?= $counts['dynamic_count'] ?? 0 ?>)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Search
                                </button>
                                <a href="page-management.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Clear
                                </a>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (!empty($search) || !empty($type_filter) || !empty($status_filter) || !empty($source_filter)): ?>
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-filter"></i> Active filters: 
                            <?php if (!empty($search)): ?><span class="badge bg-primary">Search: <?= htmlspecialchars($search) ?></span> <?php endif; ?>
                            <?php if (!empty($type_filter)): ?><span class="badge bg-info">Type: <?= htmlspecialchars($type_filter) ?></span> <?php endif; ?>
                            <?php if (!empty($status_filter)): ?><span class="badge bg-success">Status: <?= htmlspecialchars($status_filter) ?></span> <?php endif; ?>
                            <?php if (!empty($source_filter)): ?><span class="badge bg-secondary">Source: <?= htmlspecialchars($source_filter) ?></span> <?php endif; ?>
                            - Showing <?= count($all_pages) ?> result(s)
                        </small>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pages List -->
            <div class="card">
                <div class="card-header">
                    <div class="card-title">All Pages</div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-file-alt"></i> Title & Hierarchy</th>
                                    <th><i class="fas fa-layer-group"></i> Type & Source</th>
                                    <th><i class="fas fa-link"></i> URL</th>
                                    <th><i class="fas fa-toggle-on"></i> Status</th>
                                    <th><i class="fas fa-user"></i> Created By</th>
                                    <th width="120"><i class="fas fa-cogs"></i> Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                function displayPage($page, $level = 0) {
                                    $indent = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $level);
                                    $parentIcon = $level > 0 ? '<i class="fas fa-arrow-turn-up fa-rotate-90 text-muted me-1"></i>' : '';
                                    if ($level > 0) $parentIcon = '<i class="fas fa-level-up-alt fa-rotate-90 text-muted me-1"></i>';
                                ?>
                                    <tr>
                                        <td>
                                            <?= $indent . $parentIcon ?>
                                            <strong><?= htmlspecialchars($page['title']) ?></strong>
                                            <?php if (isset($page['children']) && count($page['children']) > 0): ?>
                                                <br><?= $indent ?><small class="text-muted"><i class="fas fa-sitemap"></i> <?= count($page['children']) ?> child pages</small>
                                            <?php endif; ?>
                                            <?php if ($level > 0 && !empty($page['parent_title'])): ?>
                                                <br><?= $indent ?><small class="text-info"><i class="fas fa-arrow-up"></i> Parent: <?= htmlspecialchars($page['parent_title']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $typeInfo = [
                                                'page' => ['label' => 'General Page', 'icon' => 'fas fa-file-alt', 'color' => 'secondary'],
                                                'post' => ['label' => 'News/Blog', 'icon' => 'fas fa-newspaper', 'color' => 'info'],
                                                'department' => ['label' => 'Department', 'icon' => 'fas fa-hospital', 'color' => 'primary'],
                                                'service' => ['label' => 'Service', 'icon' => 'fas fa-stethoscope', 'color' => 'primary'],
                                                'doctor' => ['label' => 'Doctor Profile', 'icon' => 'fas fa-user-md', 'color' => 'primary']
                                            ];
                                            $info = $typeInfo[$page['page_type']] ?? ['label' => ucfirst($page['page_type']), 'icon' => 'fas fa-file', 'color' => 'secondary'];
                                            
                                            $sourceInfo = $page['static'] == 1 ? 
                                                ['label' => 'Static (Protected)', 'icon' => 'fas fa-lock', 'color' => 'warning'] : 
                                                ['label' => 'Dynamic (Editable)', 'icon' => 'fas fa-edit', 'color' => 'success'];
                                            ?>
                                            <div class="d-flex flex-column">
                                                <span class="badge badge-<?= $info['color'] ?> page-type-badge mb-1">
                                                    <i class="<?= $info['icon'] ?>"></i> <?= $info['label'] ?>
                                                </span>
                                                <small class="badge badge-<?= $sourceInfo['color'] ?>" style="font-size: 0.65em;">
                                                    <i class="<?= $sourceInfo['icon'] ?>"></i> <?= $sourceInfo['label'] ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="<?= url($page['slug']) ?>" target="_blank" class="text-decoration-none">
                                                /<?= htmlspecialchars($page['slug']) ?>
                                                <i class="fas fa-external-link-alt ms-1" style="font-size: 0.8em;"></i>
                                            </a>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?= $page['status'] === 'active' ? 'success' : ($page['status'] === 'draft' ? 'warning' : 'danger') ?>">
                                                <?= ucfirst($page['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($page['created_by_name']) ?></td>
                                        <td>
                                            <div class="form-button-action">
                                                <?php if ($page['static'] == 1): ?>
                                                    <span class="btn btn-link btn-secondary btn-lg disabled" title="Static pages cannot be edited">
                                                        <i class="fa fa-lock"></i>
                                                    </span>
                                                    <span class="btn btn-link btn-secondary disabled" title="Static pages are protected">
                                                        <i class="fa fa-shield-alt"></i>
                                                    </span>
                                                    <span class="btn btn-link btn-secondary disabled" title="Static pages cannot be deleted">
                                                        <i class="fa fa-ban"></i>
                                                    </span>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-link btn-primary btn-lg" title="Edit Page" onclick="smartEdit(<?= $page['id'] ?>, '<?= $page['page_type'] ?>')">
                                                        <i class="fa fa-edit"></i>
                                                    </button>

                                                    <button type="button" class="btn btn-link btn-info btn-lg" title="Quick Edit" onclick="editPage(<?= $page['id'] ?>)">
                                                        <i class="fa fa-cog"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-link btn-danger" title="Delete Page" onclick="deletePage(<?= $page['id'] ?>)">
                                                        <i class="fa fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php
                                    // Display child pages recursively
                                    if (isset($page['children']) && !empty($page['children'])) {
                                        foreach ($page['children'] as $child) {
                                            displayPage($child, $level + 1);
                                        }
                                    }
                                }
                                
                                // Display all pages hierarchically
                                foreach ($pages as $page) {
                                    displayPage($page);
                                }
                                
                                if (empty($pages)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No pages found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Page Inner -->

<!-- Page Modal -->
<div class="modal fade" id="pageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="pageForm">
                <div class="modal-header">
                    <h4 class="modal-title" id="pageModalTitle">Add New Page</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="page_id" id="pageId">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="title" id="pageTitle" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Parent Page</label>
                                <select class="form-select" name="parent_id" id="parentId">
                                    <option value="">No Parent (Top Level)</option>
                                </select>
                                <small class="form-text text-muted">Select a parent page to create hierarchical structure</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Page Type <span class="text-danger">*</span></label>
                                <select class="form-select" name="page_type" id="pageType" required>
                                    <optgroup label="Content Pages">
                                        <option value="page">General Page (About, Contact, etc.)</option>
                                        <option value="post">News/Blog Post</option>
                                    </optgroup>
                                    <optgroup label="System-Linked Content">
                                        <option value="department">Department</option>
                                        <option value="service">Service</option>
                                        <option value="doctor">Doctor Profile</option>
                                    </optgroup>
                                </select>
                                <small class="form-text text-muted">
                                    <strong>General:</strong> Regular content pages (About, Contact, etc.)<br>
                                    <strong>Dynamic:</strong> Content linked to system modules (Departments, Services, Doctors)<br>
                                    <strong>Blog:</strong> News and time-sensitive content
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Slug <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="slug" id="pageSlug" required>
                                <div class="url-preview" id="urlPreview">/</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" id="pageStatus">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="draft">Draft</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Page Source</label>
                                <select class="form-select" name="static" id="pageStatic">
                                    <option value="0">Dynamic (Editable)</option>
                                    <option value="1">Static (Protected)</option>
                                </select>
                                <small class="form-text text-muted">Static pages cannot be edited through admin</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Page
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Content Edit Modal -->
<div class="modal fade" id="contentModal" tabindex="-1" role="dialog" aria-labelledby="contentModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="contentModalTitle">Edit Page Content</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" id="contentForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_content">
                    <input type="hidden" name="page_id" id="contentPageId">
                    
                    <div class="form-group mb-3">
                        <label class="form-label"><strong>Page:</strong> <span id="contentPageTitle"></span></label>
                    </div>
                    
                    <div class="form-group">
                        <label for="pageContentEdit" class="form-label">Page Content</label>
                        <textarea class="form-control" name="content" id="pageContentEdit" rows="20" placeholder="Enter page content..."></textarea>
                        <small class="form-text text-muted">You can use HTML tags for formatting.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Update Content
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Import Static Pages Modal -->
<div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="importModalTitle">
                    <i class="fas fa-file-import"></i> Import Static Pages
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="importForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="import_static_pages">
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        <strong>About Static Page Import:</strong><br>
                        This will scan the <code>/public/pages/</code> folder for PHP files and allow you to register them in the database. 
                        Static pages will be marked as protected and their content will be managed via the PHP file.
                    </div>
                    
                    <?php
                    // Scan static pages folder
                    $static_pages_dir = __DIR__ . '/../public/pages/';
                    $static_files = [];
                    $existing_slugs = [];
                    
                    // Get existing slugs from database
                    $existing_stmt = $pdo->query("SELECT slug FROM website_pages");
                    while ($row = $existing_stmt->fetch(PDO::FETCH_ASSOC)) {
                        $existing_slugs[] = $row['slug'];
                    }
                    
                    if (is_dir($static_pages_dir)) {
                        $files = scandir($static_pages_dir);
                        foreach ($files as $file) {
                            if ($file === '.' || $file === '..' || is_dir($static_pages_dir . $file)) {
                                continue;
                            }
                            if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
                                $slug = pathinfo($file, PATHINFO_FILENAME);
                                $static_files[] = [
                                    'file' => $file,
                                    'slug' => $slug,
                                    'title' => ucwords(str_replace(['-', '_'], ' ', $slug)),
                                    'exists' => in_array($slug, $existing_slugs)
                                ];
                            }
                        }
                    }
                    ?>
                    
                    <?php if (empty($static_files)): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-folder-open"></i> No PHP files found in <code>/public/pages/</code> folder.
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted">Found <?= count($static_files) ?> file(s)</span>
                                <div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllImport(true)">
                                        <i class="fas fa-check-square"></i> Select All
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="selectAllImport(false)">
                                        <i class="fas fa-square"></i> Deselect All
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th width="40"><input type="checkbox" id="selectAllCheck" onchange="selectAllImport(this.checked)"></th>
                                        <th>File</th>
                                        <th>Generated Title</th>
                                        <th>Slug</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($static_files as $sf): ?>
                                    <tr class="<?= $sf['exists'] ? 'table-secondary' : '' ?>">
                                        <td>
                                            <?php if (!$sf['exists']): ?>
                                                <input type="checkbox" name="import_files[]" value="<?= htmlspecialchars($sf['file']) ?>" class="import-checkbox">
                                            <?php else: ?>
                                                <i class="fas fa-check text-success" title="Already exists"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <i class="fas fa-file-code text-primary"></i>
                                            <code><?= htmlspecialchars($sf['file']) ?></code>
                                        </td>
                                        <td><?= htmlspecialchars($sf['title']) ?></td>
                                        <td><code>/<?= htmlspecialchars($sf['slug']) ?></code></td>
                                        <td>
                                            <?php if ($sf['exists']): ?>
                                                <span class="badge bg-success"><i class="fas fa-check"></i> Already Imported</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Ready to Import</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="alert alert-secondary mt-3">
                            <i class="fas fa-lightbulb"></i> <strong>Note:</strong> 
                            <ul class="mb-0 mt-2">
                                <li>Files already imported will be skipped automatically</li>
                                <li>Page type will be auto-detected based on filename (departments, services, doctors, etc.)</li>
                                <li>Imported pages will be marked as "Static (Protected)" - content is managed via the PHP file</li>
                                <li>You can edit SEO settings after import</li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <?php if (!empty($static_files)): ?>
                        <button type="submit" class="btn btn-success" id="importBtn">
                            <i class="fas fa-file-import"></i> Import Selected Pages
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Generate slug from title
document.getElementById('pageTitle').addEventListener('input', function() {
    const title = this.value;
    const slug = title.toLowerCase()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/\s+/g, '-')
        .replace(/^-+|-+$/g, '');
    document.getElementById('pageSlug').value = slug;
    updateUrlPreview();
});

document.getElementById('pageSlug').addEventListener('input', updateUrlPreview);

function updateUrlPreview() {
    const slug = document.getElementById('pageSlug').value;
    document.getElementById('urlPreview').textContent = '/' + slug;
}

function addMetaField() {
    const metaFields = document.getElementById('metaFields');
    const newField = document.createElement('div');
    newField.className = 'meta-field';
    newField.innerHTML = `
        <div class="row">
            <div class="col-md-4">
                <input type="text" class="form-control" name="meta_keys[]" placeholder="Field Name">
            </div>
            <div class="col-md-7">
                <input type="text" class="form-control" name="meta_values[]" placeholder="Field Value">
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.meta-field').remove()">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>
    `;
    metaFields.appendChild(newField);
}

// Populate parent pages dropdown
function populateParentPages(excludeId = null) {
    const parentSelect = document.getElementById('parentId');
    
    if (!parentSelect) {
        console.error('Parent select element not found');
        return;
    }
    
    // Clear existing options except the first one
    while (parentSelect.children.length > 1) {
        parentSelect.removeChild(parentSelect.lastChild);
    }
    
    console.log('Fetching pages for parent dropdown...');
    
    fetch('ajax/page-handler.php?action=get_all_pages')
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                console.log('Adding', data.pages.length, 'pages to dropdown');
                data.pages.forEach(page => {
                    if (!excludeId || page.id != excludeId) {
                        const option = document.createElement('option');
                        option.value = page.id;
                        option.textContent = `${page.title} (/${page.slug})`;
                        parentSelect.appendChild(option);
                    }
                });
                console.log('Parent dropdown populated successfully');
            } else {
                console.error('API error:', data.message);
            }
        })
        .catch(error => {
            console.error('Error loading pages:', error);
        });
}

// Enhanced form population for editing
function populateEditForm(page) {
    console.log('Populating form with page data:', page);
    
    try {
        document.getElementById('formAction').value = 'update';
        document.getElementById('pageId').value = page.id || '';
        document.getElementById('pageTitle').value = page.title || '';
        document.getElementById('pageSlug').value = page.slug || '';
        document.getElementById('pageType').value = page.page_type || 'page';
        document.getElementById('pageStatus').value = page.status || 'active';
        document.getElementById('pageStatic').value = page.static || 0;
        
        // Set content if available
        const contentField = document.getElementById('pageContent');
        if (contentField) {
            contentField.value = page.content || '';
        }
        
        // Populate parent pages and set current parent
        populateParentPages(page.id);
        setTimeout(() => {
            const parentSelect = document.getElementById('parentId');
            if (parentSelect && page.parent_id) {
                parentSelect.value = page.parent_id;
            } else if (parentSelect) {
                parentSelect.value = '';
            }
        }, 200);
        
        updateUrlPreview();
        console.log('Form populated successfully');
    } catch (error) {
        console.error('Error populating form:', error);
        alert('Error populating form data');
    }
}

function smartEdit(pageId, pageType) {
    switch(pageType) {
        case 'department':
            window.location.href = `department-editor.php?id=${pageId}`;
            break;
        case 'service':
            window.location.href = `service-editor.php?id=${pageId}`;
            break;
        case 'doctor':
            // Future: window.location.href = `doctor-editor.php?id=${pageId}`;
            alert('Doctor editor coming soon. Use content editor for now.');
            editContent(pageId);
            break;
        case 'page':
            window.location.href = `page-editor.php?id=${pageId}`;
            break;
        case 'post':
        default:
            editContent(pageId);
            break;
    }
}

function editPage(pageId) {
    console.log('Editing page:', pageId);
    
    fetch(`ajax/page-handler.php?action=get_page&id=${pageId}`)
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Page data received:', data);
            if (data.success) {
                document.getElementById('pageModalTitle').textContent = 'Edit Page';
                populateEditForm(data.page);
                
                const modal = new bootstrap.Modal(document.getElementById('pageModal'));
                modal.show();
            } else {
                console.error('API error:', data.message);
                alert('Error loading page data: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            alert('Error loading page data: ' + error.message);
        });
}

function editContent(pageId) {
    // Fetch page data
    fetch(`ajax/page-handler.php?action=get_page&id=${pageId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('contentPageId').value = pageId;
                document.getElementById('contentPageTitle').textContent = data.page.title;
                document.getElementById('pageContentEdit').value = data.page.content;
                
                const modal = new bootstrap.Modal(document.getElementById('contentModal'));
                modal.show();
            } else {
                alert('Error loading page data: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading page data');
        });
}

function deletePage(pageId) {
    swal({
        title: "Are you sure?",
        text: "You won't be able to revert this!",
        type: "warning",
        buttons: {
            cancel: {
                visible: true,
                text: "No, cancel!",
                className: "btn btn-danger"
            },
            confirm: {
                text: "Yes, delete it!",
                className: "btn btn-success"
            }
        }
    }).then((willDelete) => {
        if (willDelete) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="page_id" value="${pageId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

<?php if ($edit_page): ?>
    // Populate edit form
    document.addEventListener('DOMContentLoaded', function() {
        const modal = new bootstrap.Modal(document.getElementById('pageModal'));
        document.getElementById('pageModalTitle').textContent = 'Edit Page';
        document.getElementById('formAction').value = 'update';
        document.getElementById('pageId').value = '<?= $edit_page['id'] ?>';
        document.getElementById('pageTitle').value = '<?= htmlspecialchars($edit_page['title'], ENT_QUOTES) ?>';
        document.getElementById('pageSlug').value = '<?= htmlspecialchars($edit_page['slug'], ENT_QUOTES) ?>';
        document.getElementById('pageType').value = '<?= $edit_page['page_type'] ?>';
        document.getElementById('pageStatic').value = '<?= $edit_page['static'] ?? 0 ?>';
        document.getElementById('pageContent').value = `<?= htmlspecialchars($edit_page['content'], ENT_QUOTES) ?>`;
        document.getElementById('pageStatus').value = '<?= $edit_page['status'] ?>';
        
        // Disable form if static page
        <?php if ($edit_page['static'] == 1): ?>
            document.getElementById('pageTitle').readOnly = true;
            document.getElementById('pageSlug').readOnly = true;
            document.getElementById('pageType').disabled = true;
            document.getElementById('pageStatic').disabled = true;
            document.getElementById('pageContent').readOnly = true;
            document.getElementById('pageStatus').disabled = true;
            
            // Hide submit button and show warning
            const submitBtn = document.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.style.display = 'none';
            
            const modalBody = document.querySelector('.modal-body');
            if (modalBody) {
                modalBody.insertAdjacentHTML('afterbegin', `
                    <div class="alert alert-warning">
                        <i class="fas fa-lock"></i> <strong>Static Page Protection:</strong> 
                        This page is marked as static and cannot be edited through the admin panel.
                    </div>
                `);
            }
        <?php endif; ?>
        
        // Clear existing meta fields and add edit data
        const metaFields = document.getElementById('metaFields');
        metaFields.innerHTML = '';
        
        <?php if (!empty($edit_page['meta'])): ?>
            <?php foreach ($edit_page['meta'] as $meta): ?>
                addMetaFieldWithData('<?= htmlspecialchars($meta['meta_key'], ENT_QUOTES) ?>', '<?= htmlspecialchars($meta['meta_value'], ENT_QUOTES) ?>');
            <?php endforeach; ?>
        <?php else: ?>
            addMetaField();
        <?php endif; ?>
        
        updateUrlPreview();
        modal.show();
    });
<?php endif; ?>

function addMetaFieldWithData(key, value) {
    const metaFields = document.getElementById('metaFields');
    const newField = document.createElement('div');
    newField.className = 'meta-field';
    newField.innerHTML = `
        <div class="row">
            <div class="col-md-4">
                <input type="text" class="form-control" name="meta_keys[]" placeholder="Field Name" value="${key}">
            </div>
            <div class="col-md-7">
                <input type="text" class="form-control" name="meta_values[]" placeholder="Field Value" value="${value}">
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.meta-field').remove()">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>
    `;
    metaFields.appendChild(newField);
}

// Quick add functionality
function quickAddPage(type) {
    // Open the modal
    const modal = new bootstrap.Modal(document.getElementById('pageModal'));
    
    // Clear the form
    document.getElementById('pageForm').reset();
    document.getElementById('pageId').value = '';
    document.getElementById('formAction').value = 'create';
    document.getElementById('pageModalTitle').textContent = 'Add New ' + 
        (type === 'page' ? 'Static Page' : 
         type === 'department' ? 'Department' : 
         type === 'post' ? 'News/Blog Post' : 'Page');
    
    // Set the page type
    document.getElementById('pageType').value = type;
    
    // Populate parent pages dropdown
    populateParentPages();
    
    // Set suggested titles based on type
    const titleSuggestions = {
        'page': ['About Us', 'Privacy Policy', 'Terms of Service', 'Our Mission'],
        'department': ['Cardiology', 'Orthopedics', 'Pediatrics', 'Emergency Medicine'],
        'post': ['Hospital News', 'Health Tips', 'Medical Update', 'Announcement']
    };
    
    if (titleSuggestions[type]) {
        const title = document.getElementById('pageTitle');
        title.placeholder = 'e.g., ' + titleSuggestions[type].join(', ');
    }
    
    modal.show();
}

// Filter functionality
function filterPages(type) {
    const rows = document.querySelectorAll('#pagesTable tbody tr');
    
    rows.forEach(row => {
        if (type === 'all') {
            row.style.display = '';
        } else {
            const pageType = row.querySelector('.page-type').textContent.trim();
            if (pageType.toLowerCase().includes(type.toLowerCase())) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });
    
    // Update button states
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-outline-primary');
    });
    
    event.target.classList.remove('btn-outline-primary');
    event.target.classList.add('btn-primary');
}

// Initialize page on load
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page management loaded, populating parent pages...');
    // Populate parent pages on page load
    populateParentPages();
    
    // Also populate when modal is shown
    const pageModal = document.getElementById('pageModal');
    if (pageModal) {
        pageModal.addEventListener('show.bs.modal', function() {
            console.log('Modal shown, populating parent pages...');
            setTimeout(() => populateParentPages(), 100);
        });
    }
});

// Select/Deselect all import checkboxes
function selectAllImport(checked) {
    const checkboxes = document.querySelectorAll('.import-checkbox');
    const selectAllCheck = document.getElementById('selectAllCheck');
    
    checkboxes.forEach(cb => {
        cb.checked = checked;
    });
    
    if (selectAllCheck) {
        selectAllCheck.checked = checked;
    }
    
    updateImportButtonState();
}

// Update import button state based on selections
function updateImportButtonState() {
    const checkboxes = document.querySelectorAll('.import-checkbox:checked');
    const importBtn = document.getElementById('importBtn');
    
    if (importBtn) {
        if (checkboxes.length > 0) {
            importBtn.disabled = false;
            importBtn.innerHTML = `<i class="fas fa-file-import"></i> Import ${checkboxes.length} Page(s)`;
        } else {
            importBtn.disabled = true;
            importBtn.innerHTML = '<i class="fas fa-file-import"></i> Import Selected Pages';
        }
    }
}

// Initialize import checkbox listeners
document.addEventListener('DOMContentLoaded', function() {
    const importCheckboxes = document.querySelectorAll('.import-checkbox');
    importCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateImportButtonState);
    });
    
    // Initial state
    updateImportButtonState();
});

</script>