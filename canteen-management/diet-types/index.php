<?php
/**
 * Diet Types Management - List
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
        
        // Check if diet type is in use
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_diets WHERE diet_type_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $error_message = 'Cannot delete: Diet type is assigned to patients.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM diet_types WHERE id = ?");
            $stmt->execute([$id]);
            $success_message = 'Diet type deleted successfully.';
        }
    } catch (Exception $e) {
        $error_message = 'Error: ' . $e->getMessage();
    }
}

try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query("SELECT * FROM diet_types ORDER BY diet_name");
    $dietTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $dietTypes = [];
}

$pageTitle = 'Diet Types';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-salad me-2 text-success"></i>Diet Types
        </h3>
        <h6 class="op-7 mb-2">Manage different diet types for patients</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="../index.php" class="btn btn-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back
        </a>
        <a href="create.php" class="btn btn-success btn-round">
            <i class="fa fa-plus me-2"></i>Add Diet Type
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
            <table class="table table-hover" id="dietTypesTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Diet Name</th>
                        <th>Description</th>
                        <th>Chargeable</th>
                        <th>Charge Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dietTypes as $index => $diet): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($diet['diet_name']); ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars($diet['description'] ?? ''); ?></td>
                        <td>
                            <?php if ($diet['is_chargeable']): ?>
                            <span class="badge bg-success">Yes</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">No</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($diet['is_chargeable']): ?>
                            Rs. <?php echo number_format($diet['charge_amount'], 2); ?>
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($diet['status']): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="edit.php?id=<?php echo $diet['id']; ?>" class="btn btn-primary" title="Edit">
                                    <i class="fa fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-danger" onclick="deleteDietType(<?php echo $diet['id']; ?>, '<?php echo htmlspecialchars(addslashes($diet['diet_name'])); ?>')" title="Delete">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($dietTypes)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-salad fa-3x mb-3"></i>
                                <p>No diet types found</p>
                                <a href="create.php" class="btn btn-success">Add First Diet Type</a>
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
    if ($('#dietTypesTable tbody tr').length > 0 && !$('#dietTypesTable tbody tr td[colspan]').length) {
        $('#dietTypesTable').DataTable({
            pageLength: <?php echo (int)getSetting('records_per_page', 25); ?>,
            order: [[1, 'asc']],
            columnDefs: [
                { orderable: false, targets: -1 }
            ]
        });
    }
});

function deleteDietType(id, name) {
    swal({
        title: 'Delete Diet Type?',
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
