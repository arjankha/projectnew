<?php
/**
 * AJAX endpoint to validate signup fields
 * Checks for duplicate phone and email before form submission
 * Also returns existing patient data if found (without user account)
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';

$response = ['valid' => true, 'errors' => [], 'existingPatient' => null];

try {
    $pdo = getDatabaseConnection();
    
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    // Validate phone - check if USER exists (not just patient)
    if (!empty($phone)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ? OR username = ?");
        $stmt->execute([$phone, $phone]);
        if ($stmt->fetch()) {
            $response['valid'] = false;
            $response['errors']['phone'] = 'Phone number already registered. Please login instead.';
        }
    }
    
    // Validate email - check if USER exists (not just patient)
    if (!empty($email)) {
        // Validate format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response['valid'] = false;
            $response['errors']['email'] = 'Please enter a valid email address.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $response['valid'] = false;
                $response['errors']['email'] = 'Email address already registered. Please login or use a different email.';
            }
        }
    }
    
    // If valid so far, check if patient record exists WITHOUT a user account
    // This means they were registered via web/reception and need to create login
    if ($response['valid'] && (!empty($phone) || !empty($email))) {
        // Check for patient by phone
        $patientByPhone = null;
        if (!empty($phone)) {
            $stmt = $pdo->prepare("
                SELECT p.id, p.patient_id, p.first_name, p.middle_name, p.last_name, p.full_name,
                       p.phone, p.email, p.date_of_birth, p.gender, p.address
                FROM patients p
                LEFT JOIN users u ON u.patient_id = p.id
                WHERE p.phone = ? AND u.id IS NULL
                LIMIT 1
            ");
            $stmt->execute([$phone]);
            $patientByPhone = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        // Check for patient by email
        $patientByEmail = null;
        if (!empty($email)) {
            $stmt = $pdo->prepare("
                SELECT p.id, p.patient_id, p.first_name, p.middle_name, p.last_name, p.full_name,
                       p.phone, p.email, p.date_of_birth, p.gender, p.address
                FROM patients p
                LEFT JOIN users u ON u.patient_id = p.id
                WHERE p.email = ? AND u.id IS NULL
                LIMIT 1
            ");
            $stmt->execute([$email]);
            $patientByEmail = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        // Determine the result based on matches
        if ($patientByPhone && $patientByEmail) {
            // Both phone and email match - must be the SAME patient
            if ($patientByPhone['id'] === $patientByEmail['id']) {
                // Perfect match - same patient
                $existingPatient = $patientByPhone;
            } else {
                // Different patients! This is a conflict
                $response['valid'] = false;
                $response['errors']['email'] = 'This email belongs to a different patient record. Please use the email registered with your phone number, or contact the hospital.';
            }
        } elseif ($patientByPhone && !$patientByEmail) {
            // Only phone matches - check if email belongs to another patient (WITH user account this time)
            $stmt = $pdo->prepare("SELECT id, full_name FROM patients WHERE email = ? AND id != ?");
            $stmt->execute([$email, $patientByPhone['id']]);
            $otherPatient = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($otherPatient) {
                $response['valid'] = false;
                $response['errors']['email'] = 'This email is already registered with another patient. Please use a different email.';
            } else {
                // Email is free or matches the same patient - use phone match
                $existingPatient = $patientByPhone;
            }
        } elseif (!$patientByPhone && $patientByEmail) {
            // Only email matches - check if phone belongs to another patient
            $stmt = $pdo->prepare("SELECT id, full_name FROM patients WHERE phone = ? AND id != ?");
            $stmt->execute([$phone, $patientByEmail['id']]);
            $otherPatient = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($otherPatient) {
                $response['valid'] = false;
                $response['errors']['phone'] = 'This phone number is already registered with another patient. Please use a different phone.';
            } else {
                // Phone is free or matches the same patient - use email match
                $existingPatient = $patientByEmail;
            }
        }
        
        // If we found a valid existing patient, add to response
        if (isset($existingPatient) && $existingPatient && $response['valid']) {
            $response['existingPatient'] = [
                'id' => $existingPatient['id'],
                'patient_id' => $existingPatient['patient_id'],
                'first_name' => $existingPatient['first_name'],
                'middle_name' => $existingPatient['middle_name'] ?? '',
                'last_name' => $existingPatient['last_name'],
                'full_name' => $existingPatient['full_name'],
                'phone' => $existingPatient['phone'],
                'email' => $existingPatient['email'],
                'dob' => $existingPatient['date_of_birth'],
                'gender' => $existingPatient['gender'],
                'address' => $existingPatient['address']
            ];
            $response['message'] = 'We found your existing patient record! Your information has been pre-filled.';
        }
    }
    
} catch (Exception $e) {
    error_log("Signup validation error: " . $e->getMessage());
    $response['valid'] = true; // Allow form to proceed, server will catch on submit
}

echo json_encode($response);
