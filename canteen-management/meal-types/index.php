<?php
/**
 * Meal Types Management - List
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.manage') && !hasPermission('admin.access')) {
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
        
        // Check if meal type is in use
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM diet_orders WHERE meal_type_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $error_message = 'Cannot delete: Meal type is used in orders.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM meal_types WHERE id = ?");
            $stmt->execute([$id]);
            $success_message = 'Meal type deleted successfully.';
        }
    } catch (Exception $e) {
        $error_message = 'Error: ' . $e->getMessage();
    }
}

try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query("SELECT * FROM meal_types ORDER BY meal_time");
    $mealTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $mealTypes = [];
}

$pageTitle = 'Meal Types';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-clock me-2 text-info"></i>Meal Types
        </h3>
        <h6 class="op-7 mb-2">Manage meal schedules (Breakfast, Lunch, Dinner, etc.)</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="../index.php" class="btn btn-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back
        </a>
        <a href="create.php" class="btn btn-info btn-round">
            <i class="fa fa-plus me-2"></i>Add Meal Type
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
        <div class="table-responsive">
            <table class="table table-hover" id="mealTypesTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Meal Name</th>
                        <th>Scheduled Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mealTypes as $index => $meal): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td>
                            <i class="fas fa-utensils me-2 text-info"></i>
                            <strong><?php echo htmlspecialchars($meal['meal_name']); ?></strong>
                        </td>
                        <td>
                            <i class="far fa-clock me-1"></i>
                            <?php echo $meal['meal_time'] ? date('h:i A', strtotime($meal['meal_time'])) : '-'; ?>
                        </td>
                        <td>
                            <?php if ($meal['status']): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="edit.php?id=<?php echo $meal['id']; ?>" class="btn btn-primary" title="Edit">
                                    <i class="fa fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-danger" onclick="deleteMealType(<?php echo $meal['id']; ?>, '<?php echo htmlspecialchars(addslashes($meal['meal_name'])); ?>')" title="Delete">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($mealTypes)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-clock fa-3x mb-3"></i>
                                <p>No meal types found</p>
                                <a href="create.php" class="btn btn-info">Add First Meal Type</a>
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
function deleteMealType(id, name) {
    swal({
        title: 'Delete Meal Type?',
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
