<?php
/**
 * IPD - Inpatient Department
 * Admissions Management Dashboard
 */
include '../includes/initial.php';

if (!hasPermission('ipd.access') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$error_message = '';
$success_message = $_GET['success'] ?? '';

try {
    $pdo = getDatabaseConnection();
    
    // Stats
    $stmt = $pdo->query("SELECT COUNT(*) FROM patient_admissions WHERE admission_status = 'Admitted'");
    $totalAdmitted = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM patient_admissions WHERE DATE(admission_date) = CURDATE()");
    $todayAdmissions = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM patient_admissions WHERE DATE(discharge_date) = CURDATE()");
    $todayDischarges = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM ward_beds WHERE status = 'available' AND is_active = 1");
    $availableBeds = $stmt->fetchColumn() ?: 0;
    
    // Get current admissions
    $status_filter = $_GET['status'] ?? 'Admitted';
    $ward_filter = $_GET['ward'] ?? '';
    
    $sql = "
        SELECT 
            pa.id,
            pa.ip_number,
            pa.admission_date,
            pa.discharge_date,
            pa.admission_type,
            pa.admission_status,
            pa.diagnosis,
            p.full_name AS patient_name,
            p.patient_id AS uhid,
            p.phone,
            d.name AS ward_name,
            wb.bed_number,
            wb.room_number,
            doc.full_name AS doctor_name
        FROM patient_admissions pa
        JOIN patients p ON pa.patient_id = p.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        LEFT JOIN users doc ON pa.attending_doctor_id = doc.id
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($status_filter) {
        $sql .= " AND pa.admission_status = ?";
        $params[] = $status_filter;
    }
    
    if ($ward_filter) {
        $sql .= " AND pa.ward_id = ?";
        $params[] = $ward_filter;
    }
    
    $sql .= " ORDER BY pa.admission_date DESC LIMIT 100";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $admissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get wards for filter
    $stmt = $pdo->query("SELECT id, name FROM departments WHERE is_ward = 1 AND status = 1 ORDER BY name");
    $wards = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $admissions = [];
    $wards = [];
}

$pageTitle = 'IPD - Admissions';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-hospital-user me-2 text-primary"></i>Inpatient Department
        </h3>
        <h6 class="op-7 mb-2">Manage patient admissions and discharges</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <?php if (hasPermission('ipd.manage') || hasPermission('admin.access')): ?>
        <a href="admit.php" class="btn btn-primary btn-round">
            <i class="fa fa-plus me-2"></i>New Admission
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-procedures"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Admitted</p>
                            <h4 class="card-title"><?php echo number_format($totalAdmitted); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-user-plus"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Today Admissions</p>
                            <h4 class="card-title"><?php echo number_format($todayAdmissions); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-sign-out-alt"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Today Discharges</p>
                            <h4 class="card-title"><?php echo number_format($todayDischarges); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-bed"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Available Beds</p>
                            <h4 class="card-title"><?php echo number_format($availableBeds); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="Admitted" <?php echo $status_filter === 'Admitted' ? 'selected' : ''; ?>>Admitted</option>
                    <option value="Discharged" <?php echo $status_filter === 'Discharged' ? 'selected' : ''; ?>>Discharged</option>
                    <option value="Transferred" <?php echo $status_filter === 'Transferred' ? 'selected' : ''; ?>>Transferred</option>
                    <option value="LAMA" <?php echo $status_filter === 'LAMA' ? 'selected' : ''; ?>>LAMA</option>
                    <option value="Expired" <?php echo $status_filter === 'Expired' ? 'selected' : ''; ?>>Expired</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Ward</label>
                <select name="ward" class="form-select">
                    <option value="">All Wards</option>
                    <?php foreach ($wards as $ward): ?>
                    <option value="<?php echo $ward['id']; ?>" <?php echo $ward_filter == $ward['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($ward['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-filter me-1"></i>Filter
                </button>
                <a href="index.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Admissions Table -->
<div class="card">
    <div class="card-header">
        <h4 class="card-title">Patient Admissions</h4>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="admissionsTable">
                <thead>
                    <tr>
                        <th>Admission #</th>
                        <th>Patient</th>
                        <th>UHID</th>
                        <th>Ward / Bed</th>
                        <th>Doctor</th>
                        <th>Admission Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admissions as $admission): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($admission['ip_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($admission['patient_name']); ?></td>
                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($admission['uhid']); ?></span></td>
                        <td>
                            <?php echo htmlspecialchars($admission['ward_name'] ?? 'N/A'); ?>
                            <?php if ($admission['bed_number']): ?>
                            <br><small class="text-muted">Bed: <?php echo htmlspecialchars($admission['bed_number']); ?>
                            <?php if ($admission['room_number']): ?> / Room: <?php echo htmlspecialchars($admission['room_number']); ?><?php endif; ?>
                            </small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($admission['doctor_name'] ?? 'N/A'); ?></td>
                        <td>
                            <?php echo date('d M Y', strtotime($admission['admission_date'])); ?>
                            <br><small class="text-muted"><?php echo date('h:i A', strtotime($admission['admission_date'])); ?></small>
                        </td>
                        <td>
                            <?php
                            $statusClass = [
                                'Admitted' => 'bg-success',
                                'Discharged' => 'bg-secondary',
                                'Transferred' => 'bg-info',
                                'LAMA' => 'bg-warning',
                                'Expired' => 'bg-dark'
                            ];
                            ?>
                            <span class="badge <?php echo $statusClass[$admission['admission_status']] ?? 'bg-secondary'; ?>">
                                <?php echo $admission['admission_status']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="view.php?id=<?php echo $admission['id']; ?>" class="btn btn-outline-info" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if ($admission['admission_status'] === 'Admitted' && (hasPermission('ipd.manage') || hasPermission('admin.access'))): ?>
                                <button type="button" class="btn btn-outline-warning btn-discharge" 
                                        data-id="<?php echo $admission['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($admission['patient_name']); ?>"
                                        title="Discharge">
                                    <i class="fas fa-sign-out-alt"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($admissions)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No admissions found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Discharge Modal -->
<div class="modal fade" id="dischargeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="discharge.php">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-sign-out-alt me-2"></i>Discharge Patient</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="admission_id" id="discharge_admission_id">
                    <p>Discharging: <strong id="discharge_patient_name"></strong></p>
                    
                    <div class="mb-3">
                        <label class="form-label">Discharge Type <span class="text-danger">*</span></label>
                        <select name="discharge_type" class="form-select" required>
                            <option value="Discharged">Normal Discharge</option>
                            <option value="Transferred">Transferred</option>
                            <option value="LAMA">LAMA (Left Against Medical Advice)</option>
                            <option value="Expired">Expired</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Discharge Summary</label>
                        <textarea name="remarks" class="form-control" rows="3" placeholder="Enter discharge summary/notes"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Discharge Patient</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#admissionsTable').DataTable({
        pageLength: 25,
        order: [[5, 'desc']]
    });
    
    // Discharge modal
    $('.btn-discharge').click(function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        $('#discharge_admission_id').val(id);
        $('#discharge_patient_name').text(name);
        $('#dischargeModal').modal('show');
    });
});
</script>
