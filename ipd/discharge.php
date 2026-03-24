<?php
/**
 * IPD - Discharge Patient Handler
 */
include '../includes/initial.php';

if (!hasPermission('ipd.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$admission_id = (int)($_POST['admission_id'] ?? 0);
$discharge_type = $_POST['discharge_type'] ?? 'Discharged';
$remarks = trim($_POST['remarks'] ?? '');

if (!$admission_id) {
    header('Location: index.php?error=' . urlencode('Invalid admission ID'));
    exit;
}

// Validate discharge type
$valid_types = ['Discharged', 'Transferred', 'LAMA', 'Expired'];
if (!in_array($discharge_type, $valid_types)) {
    $discharge_type = 'Discharged';
}

try {
    $pdo = getDatabaseConnection();
    
    // Get admission details
    $stmt = $pdo->prepare("SELECT * FROM patient_admissions WHERE id = ? AND admission_status = 'Admitted'");
    $stmt->execute([$admission_id]);
    $admission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admission) {
        throw new Exception('Admission not found or already discharged.');
    }
    
    $pdo->beginTransaction();
    
    // Update admission status
    $stmt = $pdo->prepare("
        UPDATE patient_admissions 
        SET admission_status = ?, 
            discharge_date = NOW(),
            remarks = CONCAT(IFNULL(remarks, ''), '\n\nDischarge Notes: ', ?)
        WHERE id = ?
    ");
    $stmt->execute([$discharge_type, $remarks, $admission_id]);
    
    // Free up the bed
    $stmt = $pdo->prepare("UPDATE ward_beds SET status = 'available' WHERE id = ?");
    $stmt->execute([$admission['bed_id']]);
    
    // Stop any active diets for this patient
    $stmt = $pdo->prepare("
        UPDATE patient_diets 
        SET status = 'Stopped', 
            end_date = CURDATE(),
            remarks = CONCAT(IFNULL(remarks, ''), ' [Auto-stopped on discharge]')
        WHERE admission_id = ? AND status = 'Active'
    ");
    $stmt->execute([$admission_id]);
    
    $pdo->commit();
    
    header('Location: index.php?success=' . urlencode('Patient discharged successfully.'));
    exit;
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit;
}
