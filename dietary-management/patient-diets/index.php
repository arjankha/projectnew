<?php
/**
 * Patient Diet Assignment - List
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.manage') && !hasPermission('dietary.access') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$filter_status = $_GET['status'] ?? 'Active';

try {
    $pdo = getDatabaseConnection();
    
    // Handle stop diet action
    if (isset($_POST['action']) && $_POST['action'] === 'stop_diet') {
        $stmt = $pdo->prepare("UPDATE patient_diets SET status = 'Stopped', end_date = CURDATE() WHERE id = ?");
        $stmt->execute([$_POST['diet_id']]);
        $_SESSION['success_message'] = 'Diet stopped successfully.';
        header('Location: index.php');
        exit;
    }
    
    // Handle change diet action (stop current + create new)
    if (isset($_POST['action']) && $_POST['action'] === 'change_diet') {
        $pdo->beginTransaction();
        try {
            // Get current diet details
            $stmt = $pdo->prepare("SELECT patient_id, admission_id, start_date FROM patient_diets WHERE id = ?");
            $stmt->execute([$_POST['diet_id']]);
            $currentDiet = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Stop current diet today
            $stmt = $pdo->prepare("UPDATE patient_diets SET status = 'Stopped', end_date = CURDATE() WHERE id = ?");
            $stmt->execute([$_POST['diet_id']]);
            
            // Create new diet starting tomorrow to avoid double charging today
            $stmt = $pdo->prepare("
                INSERT INTO patient_diets (patient_id, admission_id, diet_type_id, start_date, status, remarks, assigned_by, created_at)
                VALUES (?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Active', ?, ?, NOW())
            ");
            $stmt->execute([
                $currentDiet['patient_id'],
                $currentDiet['admission_id'],
                $_POST['new_diet_type_id'],
                $_POST['change_remarks'] ?? 'Diet changed',
                $_SESSION['user_id']
            ]);
            
            $pdo->commit();
            $_SESSION['success_message'] = 'Diet changed successfully. New diet starts tomorrow.';
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = 'Failed to change diet: ' . $e->getMessage();
        }
        header('Location: index.php');
        exit;
    }
    
    // Get diet types for change diet modal
    $dietTypes = $pdo->query("SELECT id, diet_name, charge_amount, is_chargeable FROM diet_types WHERE status = 1 ORDER BY diet_name")->fetchAll(PDO::FETCH_ASSOC);
    
    // Get patient diets with details
    $sql = "
        SELECT pd.*, 
               dt.diet_name, dt.is_chargeable, dt.charge_amount,
               p.full_name, p.patient_id AS uhid, p.phone,
               pa.ip_number, 
               d.name AS ward_name,
               wb.bed_number,
               u.full_name AS assigned_by_name
        FROM patient_diets pd
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        JOIN patients p ON pd.patient_id = p.id
        LEFT JOIN patient_admissions pa ON pd.admission_id = pa.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        LEFT JOIN users u ON pd.assigned_by = u.id
        WHERE pd.status = ?
        ORDER BY pd.created_at DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$filter_status]);
    $patientDiets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get counts
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM patient_diets GROUP BY status");
    $statusCounts = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $statusCounts[$row['status']] = $row['count'];
    }
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $patientDiets = [];
    $statusCounts = [];
}

$pageTitle = 'Patient Diets';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-user-md me-2 text-primary"></i>Patient Diet Assignment
        </h3>
        <h6 class="op-7 mb-2">Manage diet assignments for admitted patients</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="../index.php" class="btn btn-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back
        </a>
        <a href="create.php" class="btn btn-success btn-round">
            <i class="fa fa-plus me-2"></i>Assign Diet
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

<!-- Status Filter Tabs -->
<ul class="nav nav-pills mb-3">
    <li class="nav-item">
        <a class="nav-link <?php echo $filter_status === 'Active' ? 'active' : ''; ?>" href="?status=Active">
            <i class="fas fa-check-circle me-1"></i>Active
            <span class="badge bg-success ms-1"><?php echo $statusCounts['Active'] ?? 0; ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filter_status === 'Stopped' ? 'active' : ''; ?>" href="?status=Stopped">
            <i class="fas fa-stop-circle me-1"></i>Stopped
            <span class="badge bg-secondary ms-1"><?php echo $statusCounts['Stopped'] ?? 0; ?></span>
        </a>
    </li>
</ul>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="patientDietsTable">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Ward / Bed</th>
                        <th>Diet Type</th>
                        <th>Start Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patientDiets as $diet): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($diet['full_name']); ?></strong><br>
                            <small class="text-muted">
                                <i class="fas fa-id-card me-1"></i><?php echo htmlspecialchars($diet['uhid']); ?>
                            </small>
                        </td>
                        <td>
                            <?php if ($diet['ward_name']): ?>
                            <i class="fas fa-building me-1"></i><?php echo htmlspecialchars($diet['ward_name']); ?><br>
                            <small class="text-muted">
                                <i class="fas fa-bed me-1"></i>Bed: <?php echo htmlspecialchars($diet['bed_number'] ?? 'N/A'); ?>
                            </small>
                            <?php else: ?>
                            <span class="text-muted">Not admitted</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-primary"><?php echo htmlspecialchars($diet['diet_name']); ?></span>
                            <?php if ($diet['is_chargeable']): ?>
                            <br><small class="text-success">Rs. <?php echo number_format($diet['charge_amount'], 2); ?>/day</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo date('d M Y', strtotime($diet['start_date'])); ?>
                            <?php if ($diet['end_date']): ?>
                            <br><small class="text-muted">to <?php echo date('d M Y', strtotime($diet['end_date'])); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($diet['status'] === 'Active'): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Stopped</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="view.php?id=<?php echo $diet['id']; ?>" class="btn btn-info" title="View Details">
                                    <i class="fa fa-eye"></i>
                                </a>
                                <?php if ($diet['status'] === 'Active'): ?>
                                <a href="edit.php?id=<?php echo $diet['id']; ?>" class="btn btn-primary" title="Edit">
                                    <i class="fa fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-warning" onclick="stopDiet(<?php echo $diet['id']; ?>, '<?php echo htmlspecialchars(addslashes($diet['full_name'])); ?>')" title="Stop Diet">
                                    <i class="fa fa-stop"></i>
                                </button>
                                <button type="button" class="btn btn-success" onclick="changeDiet(<?php echo $diet['id']; ?>, '<?php echo htmlspecialchars(addslashes($diet['full_name'])); ?>', <?php echo $diet['diet_type_id']; ?>)" title="Change Diet">
                                    <i class="fa fa-exchange-alt"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($patientDiets)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-user-md fa-3x mb-3"></i>
                                <p>No <?php echo strtolower($filter_status); ?> diet assignments found</p>
                                <?php if ($filter_status === 'Active'): ?>
                                <a href="create.php" class="btn btn-success">Assign First Diet</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Stop Diet Form -->
<form id="stopDietForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="stop_diet">
    <input type="hidden" name="diet_id" id="stopDietId">
</form>

<!-- Change Diet Modal -->
<div class="modal fade" id="changeDietModal" tabindex="-1" aria-labelledby="changeDietModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="">
            <input type="hidden" name="action" value="change_diet">
            <input type="hidden" name="diet_id" id="changeDietId">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="changeDietModalLabel"><i class="fa fa-exchange-alt me-2"></i>Change Diet</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">Changing diet for: <strong id="changeDietPatientName"></strong></p>
                    <div class="mb-3">
                        <label for="new_diet_type_id" class="form-label">New Diet Type <span class="text-danger">*</span></label>
                        <select name="new_diet_type_id" id="new_diet_type_id" class="form-select" required>
                            <option value="">-- Select New Diet --</option>
                            <?php foreach ($dietTypes as $type): ?>
                            <option value="<?php echo $type['id']; ?>" data-charge="<?php echo $type['charge_amount']; ?>">
                                <?php echo htmlspecialchars($type['diet_name']); ?>
                                <?php if ($type['is_chargeable']): ?> (Rs. <?php echo number_format($type['charge_amount'], 2); ?>/day)<?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="change_remarks" class="form-label">Reason for Change</label>
                        <textarea name="change_remarks" id="change_remarks" class="form-control" rows="2" placeholder="Enter reason for diet change..."></textarea>
                    </div>
                    <div class="alert alert-info small mb-0">
                        <i class="fa fa-info-circle me-1"></i> Current diet will be stopped today and the new diet will start from <strong>tomorrow</strong> to avoid double billing.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fa fa-check me-1"></i>Change Diet</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    if ($('#patientDietsTable tbody tr').length > 0 && !$('#patientDietsTable tbody tr td[colspan]').length) {
        $('#patientDietsTable').DataTable({
            pageLength: <?php echo (int)getSetting('records_per_page', 25); ?>,
            order: [[3, 'desc']],
            columnDefs: [
                { orderable: false, targets: -1 }
            ]
        });
    }
});

function stopDiet(id, patientName) {
    swal({
        title: 'Stop Diet?',
        text: 'Are you sure you want to stop the diet for "' + patientName + '"?',
        icon: 'warning',
        buttons: {
            cancel: { text: 'Cancel', value: null, visible: true, className: 'btn btn-secondary' },
            confirm: { text: 'Yes, stop it!', value: true, visible: true, className: 'btn btn-warning' }
        },
        dangerMode: true
    }).then(function(willStop) {
        if (willStop) {
            document.getElementById('stopDietId').value = id;
            document.getElementById('stopDietForm').submit();
        }
    });
}

function changeDiet(id, patientName, currentDietTypeId) {
    document.getElementById('changeDietId').value = id;
    document.getElementById('changeDietPatientName').textContent = patientName;
    document.getElementById('new_diet_type_id').value = '';
    document.getElementById('change_remarks').value = '';
    
    // Disable current diet type option
    var select = document.getElementById('new_diet_type_id');
    for (var i = 0; i < select.options.length; i++) {
        if (select.options[i].value == currentDietTypeId) {
            select.options[i].disabled = true;
            select.options[i].text += ' (current)';
        } else {
            select.options[i].disabled = false;
            select.options[i].text = select.options[i].text.replace(' (current)', '');
        }
    }
    
    var modal = new bootstrap.Modal(document.getElementById('changeDietModal'));
    modal.show();
}
</script>
