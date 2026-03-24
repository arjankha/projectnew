<?php
// Load everything automatically
include '../includes/initial.php';

// Check permission
if (!hasPermission('website.access')) {
    header('HTTP/1.1 403 Forbidden');
    include '../403.php';
    exit;
}

$pdo = getDatabaseConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        $id = $_POST['id'] ?? null;
        $title = trim($_POST['title'] ?? '');
        $button_text = trim($_POST['button_text'] ?? '');
        $button_url = trim($_POST['button_url'] ?? '');
        $start_date = $_POST['start_date'] ?: null;
        $end_date = $_POST['end_date'] ?: null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Handle image upload
        $image_path = $_POST['existing_image'] ?? null;
        if (isset($_FILES['popup_image']) && $_FILES['popup_image']['error'] === UPLOAD_ERR_OK && $_FILES['popup_image']['size'] > 0) {
            $upload_dir = dirname(__DIR__) . '/uploads/popups/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $ext = strtolower(pathinfo($_FILES['popup_image']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($ext, $allowed_ext)) {
                $filename = 'popup_' . time() . '_' . uniqid() . '.' . $ext;
                $destination = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['popup_image']['tmp_name'], $destination)) {
                    $image_path = 'uploads/popups/' . $filename;
                }
            }
        }
        
        if ($action === 'create') {
            $stmt = $pdo->prepare("INSERT INTO website_popups (title, image_path, button_text, button_url, start_date, end_date, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $image_path, $button_text, $button_url, $start_date, $end_date, $is_active]);
            header("Location: popup-management.php?success=Popup created successfully!");
        } else {
            $stmt = $pdo->prepare("UPDATE website_popups SET title=?, image_path=?, button_text=?, button_url=?, start_date=?, end_date=?, is_active=?, updated_at=NOW() WHERE id=?");
            $stmt->execute([$title, $image_path, $button_text, $button_url, $start_date, $end_date, $is_active, $id]);
            header("Location: popup-management.php?success=Popup updated successfully!");
        }
        exit;
    }
    
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM website_popups WHERE id = ?")->execute([$id]);
        header("Location: popup-management.php?success=Popup deleted!");
        exit;
    }
    
    if ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $pdo->prepare("UPDATE website_popups SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
        header("Location: popup-management.php?success=Status updated!");
        exit;
    }
}

// Get all popups
$popups = $pdo->query("SELECT * FROM website_popups ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get popup for editing
$edit_popup = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM website_popups WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_popup = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<div class="page-header">
    <h3 class="fw-bold mb-3"><i class="fas fa-window-restore me-2 text-primary"></i>Popup Management</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="<?php echo url('admin/dashboard.php'); ?>"><i class="fas fa-home"></i></a></li>
        <li class="separator"><i class="fas fa-chevron-right"></i></li>
        <li class="nav-item"><a href="<?php echo url('website-management/'); ?>">Website Management</a></li>
        <li class="separator"><i class="fas fa-chevron-right"></i></li>
        <li class="nav-item"><a href="#">Popup Management</a></li>
    </ul>
</div>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_GET['success']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <!-- Add/Edit Form -->
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?php echo $edit_popup ? 'Edit Popup' : 'Add New Popup'; ?></h4>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?php echo $edit_popup ? 'update' : 'create'; ?>">
                    <?php if ($edit_popup): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_popup['id']; ?>">
                    <input type="hidden" name="existing_image" value="<?php echo $edit_popup['image_path']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required value="<?php echo htmlspecialchars($edit_popup['title'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Popup Image</label>
                        <input type="file" name="popup_image" class="form-control" accept="image/*">
                        <?php if ($edit_popup && $edit_popup['image_path']): ?>
                        <div class="mt-2">
                            <img src="<?php echo url($edit_popup['image_path']); ?>" class="img-thumbnail" style="max-height: 100px;">
                            <small class="d-block text-muted">Current image</small>
                        </div>
                        <?php endif; ?>
                        <small class="text-muted">Recommended size: 600x400px</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Button Text</label>
                            <input type="text" name="button_text" class="form-control" placeholder="e.g., Learn More" value="<?php echo htmlspecialchars($edit_popup['button_text'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Button URL</label>
                            <input type="url" name="button_url" class="form-control" placeholder="https://..." value="<?php echo htmlspecialchars($edit_popup['button_url'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control" value="<?php echo $edit_popup['start_date'] ?? ''; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" class="form-control" value="<?php echo $edit_popup['end_date'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?php echo (!$edit_popup || $edit_popup['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i><?php echo $edit_popup ? 'Update' : 'Create'; ?> Popup
                        </button>
                        <?php if ($edit_popup): ?>
                        <a href="popup-management.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Popups List -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">All Popups</h4>
            </div>
            <div class="card-body">
                <?php if (empty($popups)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-window-restore fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No popups created yet</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Date Range</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($popups as $popup): ?>
                            <tr>
                                <td>
                                    <?php if ($popup['image_path']): ?>
                                    <img src="<?php echo url($popup['image_path']); ?>" class="rounded" style="width: 60px; height: 40px; object-fit: cover;">
                                    <?php else: ?>
                                    <span class="text-muted">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($popup['title']); ?></strong>
                                    <?php if ($popup['button_text']): ?>
                                    <br><small class="text-muted">Button: <?php echo htmlspecialchars($popup['button_text']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($popup['start_date'] || $popup['end_date']): ?>
                                    <small>
                                        <?php echo $popup['start_date'] ? date('M j', strtotime($popup['start_date'])) : 'Any'; ?>
                                        - 
                                        <?php echo $popup['end_date'] ? date('M j, Y', strtotime($popup['end_date'])) : 'Ongoing'; ?>
                                    </small>
                                    <?php else: ?>
                                    <small class="text-muted">Always</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?php echo $popup['id']; ?>">
                                        <button type="submit" class="btn btn-sm <?php echo $popup['is_active'] ? 'btn-success' : 'btn-secondary'; ?>">
                                            <?php echo $popup['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <a href="?edit=<?php echo $popup['id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this popup?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $popup['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
