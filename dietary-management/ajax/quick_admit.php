<?php
/**
 * AJAX - Quick Admit Patient (for Dietary Module)
 * Supports both existing patients and creating new patients
 */

// Set flag to prevent shutdown function from adding HTML
$GLOBALS['AJAX_REQUEST'] = true;

include '../../includes/initial.php';

// Include patient ID helper for proper patient ID generation
require_once dirname(__DIR__, 2) . '/appointments/patient_id_helper.php';

// Clean all output buffers from initial.php and set JSON headers
while (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: application/json');

if (!hasPermission('dietary.manage') && !hasPermission('ipd.manage') && !hasPermission('admin.access')) {
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$patient_type = $_POST['patient_type'] ?? 'existing';
$ward_id = (int)($_POST['ward_id'] ?? 0);
$bed_id = (int)($_POST['bed_id'] ?? 0);
$admission_type = $_POST['admission_type'] ?? 'Elective';
$diagnosis = trim($_POST['diagnosis'] ?? '');

if (!$ward_id || !$bed_id) {
    echo json_encode(['success' => false, 'message' => 'Please select ward and bed.']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Check if bed is available
    $stmt = $pdo->prepare("SELECT status FROM ward_beds WHERE id = ?");
    $stmt->execute([$bed_id]);
    $bed = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$bed || $bed['status'] !== 'available') {
        echo json_encode(['success' => false, 'message' => 'Selected bed is not available.']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Determine patient_id
    if ($patient_type === 'new') {
        // Create new patient
        $first_name = trim($_POST['first_name'] ?? '');
        $middle_name = trim($_POST['middle_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $new_age = (int)($_POST['new_patient_age'] ?? 0);
        $new_gender = $_POST['new_patient_gender'] ?? '';
        $visitor_name = trim($_POST['visitor_name'] ?? '');
        $contact_number = trim($_POST['contact_number'] ?? '');
        
        if (!$first_name || !$last_name || !$new_age || !$new_gender || !$contact_number) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required patient details.']);
            exit;
        }
        
        // Build full name
        $full_name = $first_name;
        if ($middle_name) $full_name .= ' ' . $middle_name;
        $full_name .= ' ' . $last_name;
        
        // Generate patient_id using system settings (same as appointments/book.php)
        $patient_code = generatePatientId($pdo);
        
        // Calculate DOB from age
        $dob = date('Y-m-d', strtotime("-{$new_age} years"));
        
        // Insert new patient
        $stmt = $pdo->prepare("
            INSERT INTO patients (patient_id, first_name, middle_name, last_name, full_name, date_of_birth, age, gender, phone, emergency_contact_name, emergency_contact_phone)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $patient_code,
            $first_name,
            $middle_name ?: null,
            $last_name,
            $full_name,
            $dob,
            $new_age,
            $new_gender,
            $contact_number,
            $visitor_name ?: null,
            $contact_number
        ]);
        
        $patient_id = $pdo->lastInsertId();
        
    } else {
        // Existing patient
        $patient_id = (int)($_POST['patient_id'] ?? 0);
        
        if (!$patient_id) {
            echo json_encode(['success' => false, 'message' => 'Please select a patient.']);
            exit;
        }
        
        // Check if patient is already admitted
        $stmt = $pdo->prepare("SELECT id FROM patient_admissions WHERE patient_id = ? AND admission_status = 'Admitted'");
        $stmt->execute([$patient_id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'This patient is already admitted.']);
            exit;
        }
    }
    
    // Get IP number prefix from system settings
    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'ip_number_prefix'");
    $ip_prefix = $stmt->fetchColumn() ?: 'IP-';
    
    // Generate IP number
    $prefix_len = strlen($ip_prefix);
    $stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(ip_number, ?) AS UNSIGNED)) as max_num FROM patient_admissions WHERE ip_number LIKE CONCAT(?, '%')");
    $stmt->execute([$prefix_len + 1, $ip_prefix]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $next_num = ($result['max_num'] ?? 0) + 1;
    $ip_number = $ip_prefix . $next_num;
    
    // Insert admission
    $stmt = $pdo->prepare("
        INSERT INTO patient_admissions 
        (ip_number, patient_id, ward_id, bed_id, admission_date, admission_type, 
         diagnosis, admission_status, created_by)
        VALUES (?, ?, ?, ?, NOW(), ?, ?, 'Admitted', ?)
    ");
    $stmt->execute([
        $ip_number, $patient_id, $ward_id, $bed_id, $admission_type,
        $diagnosis ?: null, $_SESSION['user_id'] ?? 1
    ]);
    
    $admission_id = $pdo->lastInsertId();
    
    // Update bed status to occupied
    $stmt = $pdo->prepare("UPDATE ward_beds SET status = 'occupied' WHERE id = ?");
    $stmt->execute([$bed_id]);
    
    $pdo->commit();
    
    $message = 'Patient admitted successfully';
    if ($patient_type === 'new') {
        $message .= ' (' . $full_name . ' - ' . $patient_code . ')';
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'admission_id' => $admission_id,
        'ip_number' => $ip_number,
        'patient_id' => $patient_id
    ]);
    exit;
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
