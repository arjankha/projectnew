<?php
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

// Check permission
if (!hasPermission('admin.access')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$message = '';
$messageType = '';

// Get menu item ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Get menu item data
$stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ?");
$stmt->execute([$id]);
$menuItem = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$menuItem) {
    header('Location: index.php');
    exit;
}

// Get parent menus (excluding current item)
$stmt = $pdo->prepare("SELECT id, display_name FROM menu_items WHERE parent_id IS NULL AND id != ? ORDER BY sort_order");
$stmt->execute([$id]);
$parentMenus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get permissions
$permissions = $pdo->query("SELECT name, display_name FROM permissions ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($_POST['name'])));
    $display_name = trim($_POST['display_name']);
    $url = trim($_POST['url']) ?: '#';
    $icon = trim($_POST['icon']) ?: 'fas fa-circle';
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $permission_required = $_POST['permission_required'] ?: null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if (empty($name) || empty($display_name)) {
        $message = 'Name and Display Name are required.';
        $messageType = 'danger';
    } else {
        // Check unique name (excluding current)
        $stmt = $pdo->prepare("SELECT id FROM menu_items WHERE name = ? AND id != ?");
        $stmt->execute([$name, $id]);
        if ($stmt->fetch()) {
            $message = 'A menu item with this name already exists.';
            $messageType = 'danger';
        } else {
            $stmt = $pdo->prepare("UPDATE menu_items SET name = ?, display_name = ?, url = ?, icon = ?, parent_id = ?, sort_order = ?, permission_required = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$name, $display_name, $url, $icon, $parent_id, $sort_order, $permission_required, $is_active, $id]);
            
            $message = 'Menu item updated successfully!';
            $messageType = 'success';
            
            // Refresh data
            $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ?");
            $stmt->execute([$id]);
            $menuItem = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
}
?>

<div class="page-header">
    <h3 class="fw-bold mb-3"><i class="fas fa-edit me-2 text-primary"></i>Edit Menu Item</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="<?php echo url('admin/dashboard.php'); ?>"><i class="fas fa-home"></i></a></li>
        <li class="separator"><i class="fas fa-chevron-right"></i></li>
        <li class="nav-item"><a href="index.php">Menu Items</a></li>
        <li class="separator"><i class="fas fa-chevron-right"></i></li>
        <li class="nav-item">Edit</li>
    </ul>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
    <?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Menu Item Details</h4>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Back
                    </a>
                </div>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Name (code) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($menuItem['name']); ?>" required>
                            <small class="text-muted">Unique identifier (lowercase, no spaces)</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Display Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="display_name" value="<?php echo htmlspecialchars($menuItem['display_name']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">URL</label>
                            <input type="text" class="form-control" name="url" value="<?php echo htmlspecialchars($menuItem['url']); ?>" placeholder="#">
                            <small class="text-muted">Use # for parent menus without link</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Icon</label>
                            <div class="input-group">
                                <span class="input-group-text" id="icon-preview">
                                    <i class="<?php echo htmlspecialchars($menuItem['icon'] ?: 'fas fa-circle'); ?>"></i>
                                </span>
                                <input type="text" class="form-control" name="icon" id="icon-input" value="<?php echo htmlspecialchars($menuItem['icon']); ?>" placeholder="fas fa-home">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Parent Menu</label>
                            <select class="form-select" name="parent_id">
                                <option value="">None (Top Level)</option>
                                <?php foreach ($parentMenus as $parent): ?>
                                <option value="<?php echo $parent['id']; ?>" <?php echo $menuItem['parent_id'] == $parent['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($parent['display_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Sort Order</label>
                            <input type="number" class="form-control" name="sort_order" value="<?php echo $menuItem['sort_order']; ?>" min="0">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Permission Required</label>
                            <select class="form-select" name="permission_required">
                                <option value="">None</option>
                                <?php foreach ($permissions as $perm): ?>
                                <option value="<?php echo $perm['name']; ?>" <?php echo $menuItem['permission_required'] == $perm['name'] ? 'selected' : ''; ?>>
                                    <?php echo str_replace('.access', '', $perm['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?php echo $menuItem['is_active'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">Active</label>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    <div class="d-flex justify-content-between">
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Item Info</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr>
                        <td class="text-muted">ID</td>
                        <td><strong><?php echo $menuItem['id']; ?></strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Status</td>
                        <td>
                            <?php if ($menuItem['is_active']): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Created</td>
                        <td><?php echo $menuItem['created_at'] ? date('M j, Y', strtotime($menuItem['created_at'])) : '-'; ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Updated</td>
                        <td><?php echo $menuItem['updated_at'] ? date('M j, Y', strtotime($menuItem['updated_at'])) : '-'; ?></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="card-title mb-0">Preview</h5>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center p-3 bg-light rounded">
                    <div class="me-3" style="width:36px;height:36px;border-radius:8px;background:#3b82f6;display:flex;align-items:center;justify-content:center;">
                        <i class="<?php echo htmlspecialchars($menuItem['icon'] ?: 'fas fa-circle'); ?> text-white"></i>
                    </div>
                    <div>
                        <strong><?php echo htmlspecialchars($menuItem['display_name']); ?></strong>
                        <div class="small text-muted"><?php echo htmlspecialchars($menuItem['url']); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('icon-input').addEventListener('input', function() {
    document.querySelector('#icon-preview i').className = this.value || 'fas fa-circle';
});
</script>
