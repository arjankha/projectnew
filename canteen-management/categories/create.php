<?php
/**
 * Food Categories - Create
 */
include '../../includes/initial.php';

if (!hasPermission('canteen.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fas fa-tag');
        $color = trim($_POST['color'] ?? '#6c757d');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $status = isset($_POST['status']) ? 1 : 0;
        
        if (empty($name)) {
            throw new Exception('Category name is required.');
        }
        
        // Check for duplicate
        $stmt = $pdo->prepare("SELECT id FROM food_categories WHERE name = ?");
        $stmt->execute([$name]);
        if ($stmt->fetch()) {
            throw new Exception('A category with this name already exists.');
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO food_categories (name, description, icon, color, sort_order, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$name, $description ?: null, $icon, $color, $sort_order, $status]);
        
        $_SESSION['success_message'] = 'Category created successfully.';
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

$pageTitle = 'Add Category';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-plus-circle me-2 text-primary"></i>Add Category
        </h3>
        <h6 class="op-7 mb-2">Create a new food category</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fa fa-arrow-left me-2"></i>Back to List
        </a>
    </div>
</div>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" id="categoryForm">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required 
                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                               placeholder="e.g., Main Course, Dessert">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Icon Class</label>
                        <div class="input-group">
                            <span class="input-group-text" id="iconPreview"><i class="fas fa-tag"></i></span>
                            <input type="text" name="icon" id="iconInput" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['icon'] ?? 'fas fa-tag'); ?>"
                                   placeholder="fas fa-utensils">
                        </div>
                        <small class="text-muted">FontAwesome class</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Color</label>
                        <input type="color" name="color" class="form-control form-control-color w-100" 
                               value="<?php echo htmlspecialchars($_POST['color'] ?? '#6c757d'); ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" 
                                  placeholder="Brief description of this category"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['sort_order'] ?? '0'); ?>" min="0">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" name="status" id="status" checked>
                            <label class="form-check-label" for="status">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-end gap-2">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save me-2"></i>Save Category
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('iconInput').addEventListener('input', function() {
    var iconClass = this.value.trim() || 'fas fa-tag';
    document.getElementById('iconPreview').innerHTML = '<i class="' + iconClass + '"></i>';
});
</script>
