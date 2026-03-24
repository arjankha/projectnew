<?php
/**
 * Switch to a different family member patient
 * Updates session to use the selected patient
 */
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['patient_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$targetPatientId = (int)($_POST['patient_id'] ?? 0);

if (!$targetPatientId) {
    echo json_encode(['success' => false, 'message' => 'Invalid patient ID']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    $currentPatientId = $_SESSION['patient_id'];
    
    // Get current patient's info
    $stmt = $pdo->prepare("SELECT id, primary_patient_id FROM patients WHERE id = ?");
    $stmt->execute([$currentPatientId]);
    $currentPatient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$currentPatient) {
        echo json_encode(['success' => false, 'message' => 'Current patient not found']);
        exit;
    }
    
    // Determine head of family
    $headId = $currentPatient['primary_patient_id'] ?: $currentPatient['id'];
    
    // Verify target patient is in the same family (via primary_patient_id relationship)
    $stmt = $pdo->prepare("
        SELECT p.id, p.patient_id as code, p.full_name, p.first_name, p.last_name, p.phone, p.primary_patient_id
        FROM patients p
        WHERE p.id = ?
          AND (p.id = ? OR p.primary_patient_id = ?)
    ");
    $stmt->execute([$targetPatientId, $headId, $headId]);
    $targetPatient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$targetPatient) {
        echo json_encode(['success' => false, 'message' => 'Access denied. Patient not in your family.']);
        exit;
    }
    
    // Update session to use the target patient
    $_SESSION['patient_id'] = $targetPatient['id'];
    $_SESSION['patient_code'] = $targetPatient['code'];
    $_SESSION['patient_name'] = $targetPatient['full_name'] ?: trim($targetPatient['first_name'] . ' ' . $targetPatient['last_name']);
    $_SESSION['patient_phone'] = $targetPatient['phone'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Switched to ' . $_SESSION['patient_name'],
        'patient' => [
            'id' => (int)$targetPatient['id'],
            'code' => $targetPatient['code'],
            'name' => $_SESSION['patient_name'],
            'phone' => $targetPatient['phone']
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Switch patient error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to switch patient']);
}
