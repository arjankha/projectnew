<?php
/**
 * Food Categories - List
 */
include '../../includes/initial.php';

if (!hasPermission('canteen.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Handle delete action
if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
    try {
        $pdo = getDatabaseConnection();
        $id = (int)$_POST['id'];
        
        // Check if category is in use
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM canteen_items WHERE category_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $error_message = 'Cannot delete: Category is assigned to food items.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM food_categories WHERE id = ?");
            $stmt->execute([$id]);
            $success_message = 'Category deleted successfully.';
        }
    } catch (Exception $e) {
        $error_message = 'Error: ' . $e->getMessage();
    }
}

try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query("
        SELECT fc.*, COUNT(ci.id) AS item_count 
        FROM food_categories fc 
        LEFT JOIN canteen_items ci ON fc.id = ci.category_id
        GROUP BY fc.id
        ORDER BY fc.sort_order, fc.name
    ");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $categories = [];
}

$pageTitle = 'Food Categories';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-tags me-2 text-primary"></i>Food Categories
        </h3>
        <h6 class="op-7 mb-2">Manage food item categories</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="../index.php" class="btn btn-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back
        </a>
        <a href="create.php" class="btn btn-primary btn-round">
            <i class="fa fa-plus me-2"></i>Add Category
        </a>
    </div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
            <div class="col-sm-6 col-md-4 col-lg-3">
                <div class="card h-100 border">
                    <div class="card-body text-center">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                             style="width: 60px; height: 60px; background: <?php echo htmlspecialchars($cat['color'] ?? '#6c757d'); ?>20;">
                            <i class="<?php echo htmlspecialchars($cat['icon'] ?? 'fas fa-tag'); ?> fa-2x" 
                               style="color: <?php echo htmlspecialchars($cat['color'] ?? '#6c757d'); ?>;"></i>
                        </div>
                        <h5 class="card-title mb-1"><?php echo htmlspecialchars($cat['name']); ?></h5>
                        <p class="text-muted small mb-2"><?php echo htmlspecialchars($cat['description'] ?? ''); ?></p>
                        <span class="badge bg-info"><?php echo $cat['item_count']; ?> items</span>
                        <?php if (!$cat['status']): ?>
                        <span class="badge bg-danger">Inactive</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-light text-center">
                        <a href="edit.php?id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-primary">
                            <i class="fas fa-edit"></i>
                        </a>
                        <button type="button" class="btn btn-sm btn-danger" 
                                onclick="deleteCategory(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars(addslashes($cat['name'])); ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($categories)): ?>
            <div class="col-12 text-center py-5">
                <i class="fas fa-tags fa-4x text-muted mb-3"></i>
                <p class="text-muted">No categories found</p>
                <a href="create.php" class="btn btn-primary">Add First Category</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<script>
function deleteCategory(id, name) {
    swal({
        title: 'Delete Category?',
        text: 'Are you sure you want to delete "' + name + '"?',
        icon: 'warning',
        buttons: {
            cancel: { text: 'Cancel', value: null, visible: true, className: 'btn btn-secondary' },
            confirm: { text: 'Yes, delete it!', value: true, visible: true, className: 'btn btn-danger' }
        },
        dangerMode: true
    }).then(function(willDelete) {
        if (willDelete) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteForm').submit();
        }
    });
}
</script>
