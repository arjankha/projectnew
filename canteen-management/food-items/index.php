<?php
/**
 * Food Items Management - List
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
        
        // Check if food item is in use in orders
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM diet_order_items WHERE food_item_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $error_message = 'Cannot delete: Food item is used in diet orders.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM canteen_items WHERE id = ?");
            $stmt->execute([$id]);
            $success_message = 'Food item deleted successfully.';
        }
    } catch (Exception $e) {
        $error_message = 'Error: ' . $e->getMessage();
    }
}

try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query("
        SELECT ci.*, fc.name AS category_name, fc.icon AS category_icon, fc.color AS category_color 
        FROM canteen_items ci 
        LEFT JOIN food_categories fc ON ci.category_id = fc.id 
        ORDER BY ci.item_name
    ");
    $foodItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $foodItems = [];
}

$pageTitle = 'Food Items';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-carrot me-2 text-warning"></i>Food Items
        </h3>
        <h6 class="op-7 mb-2">Manage food items available for diets</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="../index.php" class="btn btn-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back
        </a>
        <a href="create.php" class="btn btn-warning btn-round">
            <i class="fa fa-plus me-2"></i>Add Food Item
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

<style>
.food-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; }
.food-thumb-placeholder { width: 50px; height: 50px; border-radius: 6px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; }
</style>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="foodItemsTable">
                <thead>
                    <tr>
                        <th width="60">Image</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>Calories/Unit</th>
                        <th>Cost/Unit</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($foodItems as $index => $item): ?>
                    <tr>
                        <td>
                            <?php if (!empty($item['image'])): ?>
                            <img src="<?php echo url($item['image']); ?>" class="food-thumb" alt="">
                            <?php else: ?>
                            <div class="food-thumb-placeholder"><i class="fas fa-utensils"></i></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                            <?php if ($item['is_vegetarian']): ?>
                            <span class="badge bg-success ms-1">V</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item['category_name']): ?>
                            <span class="badge" style="background-color: <?php echo htmlspecialchars($item['category_color'] ?? '#6c757d'); ?>;">
                                <i class="<?php echo htmlspecialchars($item['category_icon'] ?? 'fas fa-tag'); ?> me-1"></i>
                                <?php echo htmlspecialchars($item['category_name']); ?>
                            </span>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($item['unit'] ?? '-'); ?></td>
                        <td>
                            <?php if ($item['calories_per_unit']): ?>
                            <?php echo number_format($item['calories_per_unit'], 2); ?> cal
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item['cost_per_unit']): ?>
                            Rs. <?php echo number_format($item['cost_per_unit'], 2); ?>
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item['status']): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="edit.php?id=<?php echo $item['id']; ?>" class="btn btn-primary" title="Edit">
                                    <i class="fa fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-danger" onclick="deleteFoodItem(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars(addslashes($item['item_name'])); ?>')" title="Delete">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($foodItems)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-carrot fa-3x mb-3"></i>
                                <p>No food items found</p>
                                <a href="create.php" class="btn btn-warning">Add First Food Item</a>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<script>
$(document).ready(function() {
    if ($('#foodItemsTable tbody tr').length > 0 && !$('#foodItemsTable tbody tr td[colspan]').length) {
        $('#foodItemsTable').DataTable({
            pageLength: <?php echo (int)getSetting('records_per_page', 25); ?>,
            order: [[1, 'asc']],
            columnDefs: [
                { orderable: false, targets: -1 }
            ]
        });
    }
});

function deleteFoodItem(id, name) {
    swal({
        title: 'Delete Food Item?',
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
