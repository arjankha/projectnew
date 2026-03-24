<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission for website management
$hasAccess = false;

// Check if user has specific permission
if (hasPermission('website.access')) {
    $hasAccess = true;
}

// Fallback: Check if user is admin (role_id = 1 or username = 'admin')
if (!$hasAccess && isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    if ((isset($_SESSION['role_ids']) && in_array(1, $_SESSION['role_ids'])) || 
        (isset($_SESSION['username']) && $_SESSION['username'] === 'admin')) {
        $hasAccess = true;
    }
}

if (!$hasAccess) {
    header('Location: ' . url('403.php'));
    exit;
}

$pdo = getDatabaseConnection();

// Handle page creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_page') {
    // Check permission to create pages
    if (!hasPermission('website.access')) {
        $_SESSION['error_message'] = 'You do not have permission to create pages.';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO website_pages (title, slug, content, seo_title, seo_description, status, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([
            $_POST['title'],
            $_POST['slug'],
            $_POST['content'],
            $_POST['seo_title'],
            $_POST['seo_description'],
            $_POST['status']
        ]);
        $_SESSION['success_message'] = "Page created successfully!";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (Exception $e) {
        $error_message = "Error creating page: " . $e->getMessage();
    }
}

// Get all pages
try {
    $pages_stmt = $pdo->query("SELECT * FROM website_pages ORDER BY created_at DESC");
    $pages = $pages_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $pages = [];
    $error_message = "Error loading pages: " . $e->getMessage();
}

?>
                <div class="page-header">
                    <h3 class="fw-bold mb-3">
                        <i class="fas fa-globe me-2 text-primary"></i>Website Management
                    </h3>
                    <ul class="breadcrumbs mb-3">
                        <li class="nav-home">
                            <a href="<?php echo url(''); ?>">
                                <i class="icon-home"></i>
                            </a>
                        </li>
                        <li class="separator">
                            <i class="icon-arrow-right"></i>
                        </li>
                        <li class="nav-item">
                            <a href="#">Admin</a>
                        </li>
                        <li class="separator">
                            <i class="icon-arrow-right"></i>
                        </li>
                        <li class="nav-item">
                            <a href="#">Website</a>
                        </li>
                    </ul>
                </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Success!</strong> <?php echo htmlspecialchars($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Website Management Dashboard</h5>
                        
                        <!-- Navigation Pills -->
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="<?php echo url('public/'); ?>" target="_blank" class="btn btn-outline-primary">
                                        <i class="fas fa-eye me-2"></i>View Live Website
                                    </a>
                                    <?php if (hasPermission('website.access')): ?>
                                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createPageModal">
                                            <i class="fas fa-plus me-2"></i>New Page
                                        </button>
                                    <?php endif; ?>
                                    <?php if (hasPermission('website.access')): ?>
                                        <a href="menu-setup.php" class="btn btn-success">
                                            <i class="fas fa-bars me-2"></i>Menu Setup
                                        </a>
                                    <?php endif; ?>
                                    <a href="page-management.php" class="btn btn-primary">
                                        <i class="fas fa-file-edit me-2"></i>Page Editor
                                    </a>
                                    <a href="section-editor.php" class="btn btn-info">
                                        <i class="fas fa-edit me-2"></i>Content Sections
                                    </a>
                                    <a href="footer-management.php" class="btn btn-warning">
                                        <i class="fas fa-layer-group me-2"></i>Footer Setup
                                    </a>
                                    <a href="settings.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-cog me-2"></i>Settings
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Stats -->
                        <div class="row">
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4 class="text-primary"><?php echo count($pages); ?></h4>
                                    <small class="text-muted">Total Pages</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4 class="text-success">
                                        <?php 
                                        try {
                                            $menu_stmt = $pdo->query("SELECT COUNT(*) FROM website_menu_items WHERE status = 'active'");
                                            echo $menu_stmt->fetchColumn();
                                        } catch (Exception $e) {
                                            echo '0';
                                        }
                                        ?>
                                    </h4>
                                    <small class="text-muted">Menu Items</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4 class="text-info">
                                        <?php 
                                        try {
                                            $content_stmt = $pdo->query("SELECT COUNT(*) FROM website_content_sections WHERE status = 'active'");
                                            echo $content_stmt->fetchColumn();
                                        } catch (Exception $e) {
                                            echo '0';
                                        }
                                        ?>
                                    </h4>
                                    <small class="text-muted">Content Sections</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4 class="text-warning">
                                        <?php 
                                        $active_pages = array_filter($pages, function($page) {
                                            return $page['status'] === 'active';
                                        });
                                        echo count($active_pages);
                                        ?>
                                    </h4>
                                    <small class="text-muted">Published Pages</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Management Overview Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="card-subtitle mb-2 text-muted">Website Pages</h6>
                                <h3 class="card-title mb-0"><?php echo count($pages); ?></h3>
                                <small class="text-muted">Total pages created</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-file-alt fa-2x text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="card-subtitle mb-2 text-muted">Navigation Menus</h6>
                                <h3 class="card-title mb-0">
                                    <?php 
                                    try {
                                        $menu_stmt = $pdo->query("SELECT COUNT(*) FROM website_menu WHERE status = 'active'");
                                        echo $menu_stmt->fetchColumn();
                                    } catch (Exception $e) {
                                        echo '0';
                                    }
                                    ?>
                                </h3>
                                <small class="text-muted">Active navigation menus</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-bars fa-2x text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="card-subtitle mb-2 text-muted">Menu Items</h6>
                                <h3 class="card-title mb-0">
                                    <?php 
                                    try {
                                        $items_stmt = $pdo->query("SELECT COUNT(*) FROM website_menu_items WHERE status = 'active'");
                                        echo $items_stmt->fetchColumn();
                                    } catch (Exception $e) {
                                        echo '0';
                                    }
                                    ?>
                                </h3>
                                <small class="text-muted">Total menu items</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-list fa-2x text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pages List -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">
                            <i class="fas fa-file-alt me-2 text-primary"></i>Website Pages
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="pagesTable" class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Slug</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($pages)): ?>
                                        <?php foreach ($pages as $page): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($page['title']); ?></strong>
                                                    <?php if ($page['is_homepage']): ?>
                                                        <span class="badge bg-info ms-1">Homepage</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <code><?php echo htmlspecialchars($page['slug']); ?></code>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $page['status'] === 'active' ? 'success' : ($page['status'] === 'draft' ? 'warning' : 'secondary'); ?>">
                                                        <?php echo ucfirst($page['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($page['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="<?php echo url('public/page.php?page=' . urlencode($page['slug'])); ?>" 
                                                           target="_blank" class="btn btn-sm btn-outline-info" title="View">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <?php if (hasPermission('website.access')): ?>
                                                        <a href="edit_page.php?id=<?php echo $page['id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">
                                                No pages found. <a href="#" data-bs-toggle="modal" data-bs-target="#createPageModal">Create your first page</a>.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                </div>
            </div>

<!-- Create Page Modal -->
<div class="modal fade" id="createPageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Page</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create_page">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Page Title *</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">URL Slug *</label>
                                <input type="text" name="slug" class="form-control" required>
                                <small class="form-text text-muted">URL-friendly version (e.g., about-us)</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Page Content</label>
                        <textarea name="content" class="form-control" rows="8" placeholder="Enter your page content here..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Meta Title</label>
                                <input type="text" name="seo_title" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="active">Active</option>
                                    <option value="draft">Draft</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Meta Description</label>
                        <textarea name="seo_description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Page</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#pagesTable').DataTable({
        pageLength: 25,
        order: [[3, 'desc']],
        columnDefs: [
            { orderable: false, targets: [4] }
        ]
    });
});
</script>