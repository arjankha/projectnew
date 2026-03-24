<?php
/**
 * IPD - View Admission Details
 */
include '../includes/initial.php';

if (!hasPermission('ipd.access') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("
        SELECT 
            pa.*,
            p.full_name AS patient_name,
            p.patient_id AS uhid,
            p.phone,
            p.email,
            p.gender,
            p.dob,
            d.name AS ward_name,
            wb.bed_number,
            wb.room_number,
            wb.bed_type,
            doc.full_name AS doctor_name,
            creator.full_name AS created_by_name
        FROM patient_admissions pa
        JOIN patients p ON pa.patient_id = p.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        LEFT JOIN users doc ON pa.attending_doctor_id = doc.id
        LEFT JOIN users creator ON pa.created_by = creator.id
        WHERE pa.id = ?
    ");
    $stmt->execute([$id]);
    $admission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admission) {
        header('Location: index.php?error=' . urlencode('Admission not found'));
        exit;
    }
    
    // Get diet info
    $stmt = $pdo->prepare("
        SELECT pd.*, dt.diet_name
        FROM patient_diets pd
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        WHERE pd.admission_id = ?
        ORDER BY pd.start_date DESC
    ");
    $stmt->execute([$id]);
    $diets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    header('Location: index.php?error=' . urlencode('Database error'));
    exit;
}

$pageTitle = 'Admission Details';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-file-medical me-2 text-info"></i>Admission Details
        </h3>
        <h6 class="op-7 mb-2"><?php echo htmlspecialchars($admission['ip_number']); ?></h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fa fa-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-user me-2"></i>Patient Information</h4>
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <th width="40%">Name</th>
                        <td><?php echo htmlspecialchars($admission['patient_name']); ?></td>
                    </tr>
                    <tr>
                        <th>UHID</th>
                        <td><span class="badge bg-primary"><?php echo htmlspecialchars($admission['uhid']); ?></span></td>
                    </tr>
                    <tr>
                        <th>Phone</th>
                        <td><?php echo htmlspecialchars($admission['phone'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Gender</th>
                        <td><?php echo ucfirst($admission['gender'] ?? 'N/A'); ?></td>
                    </tr>
                    <?php if ($admission['dob']): ?>
                    <tr>
                        <th>Date of Birth</th>
                        <td><?php echo date('d M Y', strtotime($admission['dob'])); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-hospital me-2"></i>Admission Information</h4>
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <th width="40%">IP #</th>
                        <td><strong><?php echo htmlspecialchars($admission['ip_number']); ?></strong></td>
                    </tr>
                    <tr>
                        <th>Status</th>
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
                    </tr>
                    <tr>
                        <th>Admission Type</th>
                        <td><?php echo htmlspecialchars($admission['admission_type']); ?></td>
                    </tr>
                    <tr>
                        <th>Admission Date</th>
                        <td><?php echo date('d M Y, h:i A', strtotime($admission['admission_date'])); ?></td>
                    </tr>
                    <?php if ($admission['discharge_date']): ?>
                    <tr>
                        <th>Discharge Date</th>
                        <td><?php echo date('d M Y, h:i A', strtotime($admission['discharge_date'])); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th>Ward</th>
                        <td><?php echo htmlspecialchars($admission['ward_name'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Bed</th>
                        <td>
                            <?php if ($admission['bed_number']): ?>
                            Bed <?php echo htmlspecialchars($admission['bed_number']); ?>
                            <?php if ($admission['room_number']): ?> (Room <?php echo htmlspecialchars($admission['room_number']); ?>)<?php endif; ?>
                            - <?php echo ucfirst($admission['bed_type']); ?>
                            <?php else: ?>
                            N/A
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Attending Doctor</th>
                        <td><?php echo htmlspecialchars($admission['doctor_name'] ?? 'Not Assigned'); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-stethoscope me-2"></i>Clinical Information</h4>
            </div>
            <div class="card-body">
                <h6>Provisional Diagnosis</h6>
                <p class="text-muted"><?php echo nl2br(htmlspecialchars($admission['diagnosis'] ?? 'Not specified')); ?></p>
                
                <?php if ($admission['remarks']): ?>
                <hr>
                <h6>Remarks / Notes</h6>
                <p class="text-muted"><?php echo nl2br(htmlspecialchars($admission['remarks'])); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-utensils me-2"></i>Diet Information</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($diets)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Diet Type</th>
                                <th>Start Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($diets as $diet): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($diet['diet_name']); ?></td>
                                <td><?php echo date('d M Y', strtotime($diet['start_date'])); ?></td>
                                <td>
                                    <span class="badge <?php echo $diet['status'] === 'Active' ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo $diet['status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">No diet assigned</p>
                <?php endif; ?>
                
                <?php if ($admission['admission_status'] === 'Admitted'): ?>
                <a href="<?php echo url('dietary-management/patient-diets/create.php?patient_id=' . $admission['patient_id']); ?>" class="btn btn-sm btn-outline-primary mt-2">
                    <i class="fas fa-plus me-1"></i>Assign Diet
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="mt-4">
    <small class="text-muted">
        Created by: <?php echo htmlspecialchars($admission['created_by_name'] ?? 'System'); ?> | 
        <?php echo date('d M Y, h:i A', strtotime($admission['created_at'])); ?>
    </small>
</div>
