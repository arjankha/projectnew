<?php
/**
 * Patient Diet Assignment - Edit
 * Edit an existing diet assignment
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$diet_id = $_GET['id'] ?? 0;
$error_message = '';
$success_message = '';

if (!$diet_id) {
    $_SESSION['error_message'] = 'Invalid diet ID.';
    header('Location: index.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get current diet
    $stmt = $pdo->prepare("
        SELECT pd.*, 
               p.full_name, p.patient_id AS uhid,
               pa.ip_number, pa.admission_date,
               d.name AS ward_name, wb.bed_number
        FROM patient_diets pd
        JOIN patients p ON pd.patient_id = p.id
        LEFT JOIN patient_admissions pa ON pd.admission_id = pa.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        WHERE pd.id = ? AND pd.status = 'Active'
    ");
    $stmt->execute([$diet_id]);
    $diet = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$diet) {
        $_SESSION['error_message'] = 'Diet assignment not found or already stopped.';
        header('Location: index.php');
        exit;
    }
    
    // Get diet types
    $stmt = $pdo->query("SELECT * FROM diet_types WHERE status = 1 ORDER BY diet_name");
    $dietTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $diet_type_id = (int)$_POST['diet_type_id'];
        $start_date = $_POST['start_date'];
        $remarks = trim($_POST['remarks'] ?? '');
        
        if (!$diet_type_id) {
            throw new Exception('Please select a diet type.');
        }
        if (!$start_date) {
            throw new Exception('Start date is required.');
        }
        
        // Update diet
        $stmt = $pdo->prepare("
            UPDATE patient_diets 
            SET diet_type_id = ?, start_date = ?, remarks = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$diet_type_id, $start_date, $remarks ?: null, $diet_id]);
        
        $_SESSION['success_message'] = 'Diet updated successfully.';
        header('Location: index.php');
        exit;
    }
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
}

$pageTitle = 'Edit Patient Diet';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-edit me-2 text-primary"></i>Edit Patient Diet
        </h3>
        <h6 class="op-7 mb-2">Editing diet for: <?php echo htmlspecialchars($diet['full_name']); ?></h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fa fa-arrow-left me-2"></i>Back to List
        </a>
        <a href="view.php?id=<?php echo $diet_id; ?>" class="btn btn-info btn-round">
            <i class="fa fa-eye me-2"></i>View Details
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
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="fas fa-user me-2"></i>Patient Information</h5>
    </div>
    <div class="card-body bg-light">
        <div class="row">
            <div class="col-md-3">
                <strong>Patient:</strong><br>
                <?php echo htmlspecialchars($diet['full_name']); ?>
            </div>
            <div class="col-md-2">
                <strong>UHID:</strong><br>
                <?php echo htmlspecialchars($diet['uhid']); ?>
            </div>
            <div class="col-md-2">
                <strong>IP Number:</strong><br>
                <span class="badge bg-info"><?php echo htmlspecialchars($diet['ip_number']); ?></span>
            </div>
            <div class="col-md-3">
                <strong>Ward / Bed:</strong><br>
                <?php echo htmlspecialchars($diet['ward_name'] ?? 'N/A'); ?> / <?php echo htmlspecialchars($diet['bed_number'] ?? 'N/A'); ?>
            </div>
            <div class="col-md-2">
                <strong>Admitted:</strong><br>
                <?php echo $diet['admission_date'] ? date('d M Y', strtotime($diet['admission_date'])) : 'N/A'; ?>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-utensils me-2"></i>Diet Details</h5>
    </div>
    <div class="card-body">
        <form method="POST" id="editDietForm">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Diet Type <span class="text-danger">*</span></label>
                        <select name="diet_type_id" id="diet_type_id" class="form-select" required>
                            <option value="">Select diet type...</option>
                            <?php foreach ($dietTypes as $type): ?>
                            <option value="<?php echo $type['id']; ?>" <?php echo ($diet['diet_type_id'] == $type['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['diet_name']); ?>
                                <?php if ($type['is_chargeable']): ?>
                                (Rs. <?php echo number_format($type['charge_amount'], 2); ?>/day)
                                <?php else: ?>
                                (Free)
                                <?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" id="start_date" class="form-control" 
                               value="<?php echo htmlspecialchars($diet['start_date']); ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12">
                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" id="remarks" class="form-control" rows="3" 
                                  placeholder="Enter any special instructions or notes..."><?php echo htmlspecialchars($diet['remarks'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-between">
                <a href="index.php" class="btn btn-secondary">
                    <i class="fa fa-times me-1"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save me-1"></i> Update Diet
                </button>
            </div>
        </form>
    </div>
</div>
