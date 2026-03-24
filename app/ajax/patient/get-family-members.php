<?php
/**
 * Get family members for the logged-in user
 * Returns all patients linked via primary_patient_id relationship
 */
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../../config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['patient_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    $currentPatientId = $_SESSION['patient_id'];
    
    // Get current patient's info
    $stmt = $pdo->prepare("SELECT id, patient_id, primary_patient_id FROM patients WHERE id = ?");
    $stmt->execute([$currentPatientId]);
    $currentPatient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$currentPatient) {
        echo json_encode(['success' => false, 'message' => 'Patient not found']);
        exit;
    }
    
    // Determine the "head of family" ID
    // If current patient has primary_patient_id, that's the head
    // Otherwise, current patient is the head
    $headId = $currentPatient['primary_patient_id'] ?: $currentPatient['id'];
    
    // Get all family members:
    // 1. The head of family (id = headId)
    // 2. Anyone with primary_patient_id = headId (family members of the head)
    // 3. If current user is a member (not head), also get siblings (same primary_patient_id)
    $stmt = $pdo->prepare("
        SELECT DISTINCT p.id, p.patient_id as code, p.first_name, p.middle_name, p.last_name, 
               p.full_name, p.phone, p.email, p.date_of_birth, p.gender,
               p.relationship, p.relationship_note, p.primary_patient_id,
               CASE 
                   WHEN p.id = ? THEN 1 
                   ELSE 0 
               END as is_current
        FROM patients p
        WHERE p.id = ?
           OR p.primary_patient_id = ?
        ORDER BY 
            CASE WHEN p.primary_patient_id IS NULL THEN 0 ELSE 1 END,
            p.first_name
    ");
    $stmt->execute([$currentPatientId, $headId, $headId]);
    $familyMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format response
    $members = [];
    foreach ($familyMembers as $member) {
        $members[] = [
            'id' => (int)$member['id'],
            'code' => $member['code'],
            'name' => $member['full_name'] ?: trim($member['first_name'] . ' ' . $member['last_name']),
            'first_name' => $member['first_name'],
            'last_name' => $member['last_name'],
            'phone' => $member['phone'],
            'email' => $member['email'],
            'gender' => $member['gender'],
            'relationship' => $member['relationship'] ?: 'self',
            'relationship_note' => $member['relationship_note'],
            'is_current' => (bool)$member['is_current'],
            'is_head' => empty($member['primary_patient_id']),
            'initials' => strtoupper(substr($member['first_name'], 0, 1) . substr($member['last_name'], 0, 1))
        ];
    }
    
    echo json_encode([
        'success' => true,
        'current_patient_id' => (int)$currentPatientId,
        'head_id' => (int)$headId,
        'family_members' => $members,
        'count' => count($members)
    ]);
    
} catch (Exception $e) {
    error_log("Get family members error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load family members']);
}
