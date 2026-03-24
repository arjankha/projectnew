<?php
/**
 * Add a family member
 * Links an existing patient or creates a new one as family member
 */
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/settings_helper.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['patient_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$action = $_POST['action'] ?? 'add_new';

try {
    $pdo = getDatabaseConnection();
    $currentPatientId = $_SESSION['patient_id'];
    
    // Get current patient to determine head of family
    $stmt = $pdo->prepare("SELECT id, primary_patient_id FROM patients WHERE id = ?");
    $stmt->execute([$currentPatientId]);
    $currentPatient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$currentPatient) {
        echo json_encode(['success' => false, 'message' => 'Patient not found']);
        exit;
    }
    
    // Head of family ID - current patient becomes head if not already a member
    $headId = $currentPatient['primary_patient_id'] ?: $currentPatient['id'];
    
    if ($action === 'link_existing') {
        // Link an existing patient by patient_id code
        $patientCode = trim($_POST['patient_code'] ?? '');
        $relationship = $_POST['relationship'] ?? 'other';
        $relationshipNote = trim($_POST['relationship_note'] ?? '');
        
        if (empty($patientCode)) {
            echo json_encode(['success' => false, 'message' => 'Please enter patient ID']);
            exit;
        }
        
        // Find the patient
        $stmt = $pdo->prepare("SELECT id, patient_id, full_name, first_name, last_name, primary_patient_id FROM patients WHERE patient_id = ?");
        $stmt->execute([$patientCode]);
        $targetPatient = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$targetPatient) {
            echo json_encode(['success' => false, 'message' => 'Patient not found with ID: ' . $patientCode]);
            exit;
        }
        
        // Check if already linked
        if ($targetPatient['primary_patient_id'] == $headId || $targetPatient['id'] == $headId) {
            echo json_encode(['success' => false, 'message' => 'This patient is already in your family']);
            exit;
        }
        
        // Check if patient is already head of another family
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE primary_patient_id = ?");
        $stmt->execute([$targetPatient['id']]);
        if ($stmt->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'This patient is already head of another family']);
            exit;
        }
        
        // Link the patient to this family
        $stmt = $pdo->prepare("UPDATE patients SET primary_patient_id = ?, relationship = ?, relationship_note = ? WHERE id = ?");
        $stmt->execute([$headId, $relationship, $relationshipNote, $targetPatient['id']]);
        
        $name = $targetPatient['full_name'] ?: trim($targetPatient['first_name'] . ' ' . $targetPatient['last_name']);
        
        echo json_encode([
            'success' => true,
            'message' => $name . ' has been added to your family',
            'patient' => [
                'id' => (int)$targetPatient['id'],
                'code' => $targetPatient['patient_id'],
                'name' => $name
            ]
        ]);
        
    } elseif ($action === 'add_new') {
        // Create a new patient as family member
        $firstName = trim($_POST['first_name'] ?? '');
        $middleName = trim($_POST['middle_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $dob = $_POST['dob'] ?? '';
        $relationship = $_POST['relationship'] ?? 'other';
        $relationshipNote = trim($_POST['relationship_note'] ?? '');
        
        // Validation
        if (empty($firstName) || empty($lastName)) {
            echo json_encode(['success' => false, 'message' => 'First name and last name are required']);
            exit;
        }
        
        // Generate patient ID
        $patientPrefix = getSetting('patient_prefix', 'PAT');
        $numberLength = (int)getSetting('patient_number_length', 6);
        
        $stmt = $pdo->prepare("SELECT patient_id FROM patients WHERE patient_id LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$patientPrefix . '%']);
        $lastId = $stmt->fetchColumn();
        
        if ($lastId) {
            $numPart = preg_replace('/[^0-9]/', '', substr($lastId, strlen($patientPrefix)));
            $num = (int)$numPart + 1;
        } else {
            $num = 1;
        }
        
        $patientCode = $patientPrefix . str_pad($num, $numberLength, '0', STR_PAD_LEFT);
        $fullName = trim($firstName . ' ' . $middleName . ' ' . $lastName);
        
        // Insert new patient
        $stmt = $pdo->prepare("
            INSERT INTO patients (patient_id, first_name, middle_name, last_name, full_name, 
                                phone, email, date_of_birth, gender, 
                                primary_patient_id, relationship, relationship_note,
                                status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
        ");
        $stmt->execute([
            $patientCode, $firstName, $middleName, $lastName, $fullName,
            $phone ?: null, $email ?: null, $dob ?: null, $gender ?: null,
            $headId, $relationship, $relationshipNote
        ]);
        
        $newPatientId = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => $fullName . ' has been added to your family',
            'patient' => [
                'id' => (int)$newPatientId,
                'code' => $patientCode,
                'name' => $fullName
            ]
        ]);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    error_log("Add family member error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to add family member']);
}
