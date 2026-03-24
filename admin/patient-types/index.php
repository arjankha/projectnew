<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

$pageTitle = 'Patient Types Management';
$error_message = $_GET['error'] ?? '';
$success_message = $_GET['success'] ?? '';

try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query('SELECT * FROM patient_types ORDER BY id ASC');
    $patient_types = $stmt->fetchAll();
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $patient_types = [];
}
?>

<!-- DataTables CSS -->
<link rel="stylesheet" href="<?php echo asset('js/plugin/datatables/datatables.min.css'); ?>" />

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-user-tag me-2 text-primary"></i>Patient Types
        </h3>
        <h6 class="op-7 mb-2">Manage different types of patients</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="add.php" class="btn btn-primary btn-round">
            <i class="fa fa-plus me-2"></i>Add Patient Type
        </a>
    </div>
</div>

<!-- Messages -->
<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <div class="d-flex align-items-center">
            <h4 class="card-title">Patient Types List</h4>
            <div class="ms-auto">
                <span class="badge badge-info"><?php echo count($patient_types); ?> types</span>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped" id="patientTypesTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Color</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patient_types as $type): ?>
                    <tr>
                        <td><?php echo $type['id']; ?></td>
                        <td>
                            <div class="fw-bold"><?php echo htmlspecialchars($type['name']); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($type['description'] ?: 'No description'); ?></td>
                        <td>
                            <span class="badge" style="background-color: <?php echo htmlspecialchars($type['color']); ?>; color: white;">
                                <?php echo htmlspecialchars($type['color']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($type['is_active']): ?>
                                <span class="badge badge-success">Active</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small class="text-muted">
                                <?php echo date('M d, Y', strtotime($type['created_at'])); ?>
                            </small>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="edit.php?id=<?php echo $type['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                    <i class="fa fa-edit"></i>
                                </a>
                                <button class="btn btn-sm btn-danger" onclick="deletePatientType(<?php echo $type['id']; ?>, '<?php echo htmlspecialchars($type['name'], ENT_QUOTES); ?>')" title="Delete">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($patient_types)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-user-tag fa-3x mb-3"></i>
                                <p>No patient types found</p>
                                <a href="add.php" class="btn btn-primary">Add First Patient Type</a>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function deletePatientType(id, name) {
    if (confirm('Are you sure you want to delete the patient type "' + name + '"?')) {
        window.location.href = 'delete.php?id=' + id;
    }
}

// Initialize DataTable
$(document).ready(function() {
    if ($('#patientTypesTable tbody tr').length > 0 && !$('#patientTypesTable tbody tr td[colspan]').length) {
        $('#patientTypesTable').DataTable({
            "pageLength": 25,
            "ordering": true,
            "searching": true,
            "paging": true,
            "info": true,
            "columnDefs": [
                { "orderable": false, "targets": [6] }, // Actions column not orderable
                { "searchable": false, "targets": [6] }  // Actions column not searchable
            ],
            "order": [[0, "asc"]], // Sort by ID ascending
            "responsive": true
        });
    }
});
</script>

