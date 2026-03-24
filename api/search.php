<?php
header('Content-Type: application/json');

// Include database connection for dynamic searches
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Get search parameters
$search = isset($_GET['search']) ? strtolower(trim($_GET['search'])) : '';
$q = isset($_GET['q']) ? strtolower(trim($_GET['q'])) : '';
$searchTerm = !empty($q) ? $q : $search;
$type = isset($_GET['type']) ? $_GET['type'] : 'departments';

// Handle patients search from database
if ($type === 'patients') {
    try {
        $pdo = getDatabaseConnection();
        
        if (empty($searchTerm)) {
            $stmt = $pdo->query("SELECT id, patient_id, full_name, phone FROM patients ORDER BY full_name LIMIT 20");
        } else {
            $stmt = $pdo->prepare("
                SELECT id, patient_id, full_name, phone 
                FROM patients 
                WHERE full_name LIKE ? OR patient_id LIKE ? OR phone LIKE ?
                ORDER BY full_name 
                LIMIT 20
            ");
            $searchPattern = '%' . $searchTerm . '%';
            $stmt->execute([$searchPattern, $searchPattern, $searchPattern]);
        }
        
        $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Return array directly for the custom processResults function
        echo json_encode($patients);
        exit;
    } catch (Exception $e) {
        echo json_encode([]);
        exit;
    }
}

// Sample data arrays for static searches
$departments = array(
    array('id' => 1, 'name' => 'Cardiology'),
    array('id' => 2, 'name' => 'Neurology'),
    array('id' => 3, 'name' => 'Orthopedics'),
    array('id' => 4, 'name' => 'Emergency'),
    array('id' => 5, 'name' => 'Pediatrics'),
    array('id' => 6, 'name' => 'Radiology'),
    array('id' => 7, 'name' => 'Laboratory'),
    array('id' => 8, 'name' => 'Pharmacy'),
    array('id' => 9, 'name' => 'Surgery'),
    array('id' => 10, 'name' => 'Oncology')
);

$companies = array(
    array('id' => 1, 'name' => 'Acme Medical Supplies'),
    array('id' => 2, 'name' => 'Global Healthcare Inc'),
    array('id' => 3, 'name' => 'MedTech Solutions'),
    array('id' => 4, 'name' => 'Advanced Medical Equipment'),
    array('id' => 5, 'name' => 'Healthcare Innovations Ltd'),
    array('id' => 6, 'name' => 'Premier Medical Devices'),
    array('id' => 7, 'name' => 'Medical Supply World'),
    array('id' => 8, 'name' => 'Elite Healthcare Systems'),
    array('id' => 9, 'name' => 'Professional Medical Corp'),
    array('id' => 10, 'name' => 'International Medical Solutions')
);

$users = array(
    array('id' => 1, 'name' => 'Admin User', 'role' => 'Administrator'),
    array('id' => 2, 'name' => 'Dr. Jane Doe', 'role' => 'Doctor'),
    array('id' => 3, 'name' => 'Nurse Mary Johnson', 'role' => 'Nurse'),
    array('id' => 4, 'name' => 'Tech Support Wilson', 'role' => 'IT Support'),
    array('id' => 5, 'name' => 'Reception Staff Sarah', 'role' => 'Receptionist'),
    array('id' => 6, 'name' => 'Dr. Michael Smith', 'role' => 'Doctor'),
    array('id' => 7, 'name' => 'Nurse Linda Brown', 'role' => 'Nurse'),
    array('id' => 8, 'name' => 'Pharmacist John Davis', 'role' => 'Pharmacist'),
    array('id' => 9, 'name' => 'Lab Technician Emma', 'role' => 'Lab Tech'),
    array('id' => 10, 'name' => 'Dr. Robert Taylor', 'role' => 'Doctor')
);

// Get search parameters
$search = isset($_GET['search']) ? strtolower(trim($_GET['search'])) : '';
$type = isset($_GET['type']) ? $_GET['type'] : 'departments';

// Select data source based on type
switch($type) {
    case 'companies':
        $data = $companies;
        break;
    case 'users':
        $data = $users;
        break;
    default:
        $data = $departments;
}

// Filter results based on search term
$results = array();
if (empty($search)) {
    // Return first 10 results if no search term
    $results = array_slice($data, 0, 10);
} else {
    // Search through the data
    foreach ($data as $item) {
        $searchText = strtolower($item['name']);
        if (isset($item['role'])) {
            $searchText .= ' ' . strtolower($item['role']);
        }
        
        if (strpos($searchText, $search) !== false) {
            $results[] = $item;
        }
    }
}

// Format for Select2
$select2Results = array();
foreach ($results as $item) {
    $text = $item['name'];
    if (isset($item['role'])) {
        $text .= ' (' . $item['role'] . ')';
    }
    
    $select2Results[] = array(
        'id' => $item['id'],
        'text' => $text
    );
}

// Return JSON response
echo json_encode(array(
    'results' => $select2Results,
    'pagination' => array('more' => false)
));
?>