<?php
/**
 * Patient Management Functions
 */

function generatePatientID() {
    return generateUniqueId('PAT', 'patients', 'patient_id', 4);
}

function getAllPatients($filters = []) {
    requirePermission('patients.view');
    
    $sql = "SELECT * FROM patients WHERE 1=1";
    $params = [];
    
    if (!empty($filters['status'])) {
        $sql .= " AND status = ?";
        $params[] = $filters['status'];
    }
    
    if (!empty($filters['search'])) {
        $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR patient_id LIKE ?)";
        $searchTerm = '%' . $filters['search'] . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY registration_date DESC";
    
    return fetchAll($sql, $params);
}

function getPatientById($id) {
    requirePermission('patients.view');
    
    $sql = "SELECT * FROM patients WHERE id = ?";
    return fetchOne($sql, [$id]);
}

function createPatient($data) {
    requirePermission('patients.create');
    
    try {
        $patientId = generatePatientID();
        
        $sql = "
            INSERT INTO patients (
                patient_id, first_name, last_name, middle_name, date_of_birth, gender,
                blood_type, email, phone, emergency_contact_name, emergency_contact_phone,
                address, city, state, postal_code, allergies, medical_history,
                current_medications, insurance_provider, insurance_number, registered_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        
        $result = executeQuery($sql, [
            $patientId,
            $data['first_name'],
            $data['last_name'],
            $data['middle_name'] ?? null,
            $data['date_of_birth'],
            $data['gender'],
            $data['blood_type'] ?? null,
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['emergency_contact_name'] ?? null,
            $data['emergency_contact_phone'] ?? null,
            $data['address'] ?? null,
            $data['city'] ?? null,
            $data['state'] ?? null,
            $data['postal_code'] ?? null,
            $data['allergies'] ?? null,
            $data['medical_history'] ?? null,
            $data['current_medications'] ?? null,
            $data['insurance_provider'] ?? null,
            $data['insurance_number'] ?? null,
            $_SESSION['user_id']
        ]);
        
        return $result ? 
            ['success' => true, 'message' => 'Patient registered successfully', 'patient_id' => $patientId] :
            ['success' => false, 'message' => 'Failed to register patient'];
        
    } catch (Exception $e) {
        error_log("Error creating patient: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}
?>