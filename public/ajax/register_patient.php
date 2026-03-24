<?php
/**
 * Register Patient AJAX Endpoint
 * Creates a new patient record for appointment booking
 */

session_start();
header('Content-Type: application/json');
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/core/security.php';

try {
    $pdo = getDatabaseConnection();
    
    // Verify CSRF token
    $csrf_token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!validateCSRFToken($csrf_token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
        exit;
    }
    
    // Get form data
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    $middle_name = isset($_POST['middle_name']) ? trim($_POST['middle_name']) : '';
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone_number']) ? trim($_POST['phone_number']) : '';
    $age = isset($_POST['age']) ? (int)$_POST['age'] : 0;
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    
    // Validation
    if (empty($first_name)) {
        echo json_encode(['success' => false, 'message' => 'First name is required']);
        exit;
    }
    
    if (empty($last_name)) {
        echo json_encode(['success' => false, 'message' => 'Last name is required']);
        exit;
    }
    
    if (empty($phone)) {
        echo json_encode(['success' => false, 'message' => 'Phone number is required']);
        exit;
    }
    
    if ($age <= 0 || $age > 150) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid age']);
        exit;
    }
    
    if (empty($gender)) {
        echo json_encode(['success' => false, 'message' => 'Gender is required']);
        exit;
    }
    
    // Calculate date of birth from age
    $dob = date('Y-m-d', strtotime("-{$age} years"));
    
    // Get patient ID settings from system_settings
    $prefix_stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'patient_prefix'");
    $patient_prefix = $prefix_stmt->fetchColumn();
    if (!$patient_prefix) {
        $patient_prefix = 'PAT-';
    }
    
    $length_stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'patient_number_length'");
    $number_length = (int)$length_stmt->fetchColumn();
    if ($number_length <= 0) {
        $number_length = 6;
    }
    
    // Get the last patient ID with this prefix
    $stmt = $pdo->prepare("SELECT patient_id FROM patients WHERE patient_id LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$patient_prefix . '%']);
    $last_id = $stmt->fetchColumn();
    
    if ($last_id) {
        // Extract the number and increment
        $num_part = preg_replace('/[^0-9]/', '', substr($last_id, strlen($patient_prefix)));
        $num = (int)$num_part + 1;
    } else {
        $num = 1;
    }
    
    $patient_id = $patient_prefix . str_pad($num, $number_length, '0', STR_PAD_LEFT);
    
    // Insert patient (no full_name column in table - it's computed from title + first + middle + last)
    $stmt = $pdo->prepare("
        INSERT INTO patients (
            patient_id, title, first_name, middle_name, last_name,
            email, phone, date_of_birth, age, gender, address,
            registration_date, status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), 'active', NOW())
    ");
    
    $stmt->execute([
        $patient_id,
        $title,
        $first_name,
        $middle_name,
        $last_name,
        $email,
        $phone,
        $dob,
        $age,
        $gender,
        $address
    ]);
    
    $id = $pdo->lastInsertId();
    
    // Store patient ID in session for booking flow (used to check for pending appointments)
    $_SESSION['last_patient_id'] = $id;
    
    echo json_encode([
        'success' => true,
        'message' => 'Patient registered successfully',
        'patient_id' => $id,
        'patient_code' => $patient_id
    ]);
    
} catch (Exception $e) {
    error_log("Patient registration error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred during registration: ' . $e->getMessage()]);
}
