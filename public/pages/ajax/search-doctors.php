<?php
/**
 * AJAX endpoint for doctor search
 * Returns JSON with filtered doctors
 */

header('Content-Type: application/json');

include_once '../../includes/initial.php';

try {
    $pdo = getDatabaseConnection();
    
    // Get filters from request
    $search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
    $selected_departments = isset($_GET['dept']) ? (array)$_GET['dept'] : [];
    $selected_specializations = isset($_GET['spec']) ? (array)$_GET['spec'] : [];
    $gender = isset($_GET['gender']) ? trim($_GET['gender']) : '';
    $page_num = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $per_page = 9;
    $offset = ($page_num - 1) * $per_page;
    
    // Sanitize arrays
    $selected_departments = array_filter(array_map('intval', $selected_departments));
    $selected_specializations = array_filter(array_map('intval', $selected_specializations));
    
    // Build query
    $where = ["e.status = 'active'", "e.is_doctor = 1"];
    $params = [];
    
    if (!empty($search_query)) {
        $where[] = "(e.first_name LIKE ? OR e.last_name LIKE ? OR CONCAT(e.first_name, ' ', e.last_name) LIKE ?)";
        $params = array_merge($params, ["%{$search_query}%", "%{$search_query}%", "%{$search_query}%"]);
    }
    if (!empty($selected_departments)) {
        $placeholders = implode(',', array_fill(0, count($selected_departments), '?'));
        $where[] = "e.department_id IN ({$placeholders})";
        $params = array_merge($params, $selected_departments);
    }
    if (!empty($selected_specializations)) {
        $spec_conditions = [];
        foreach ($selected_specializations as $spec_id) {
            $spec_conditions[] = "FIND_IN_SET(?, e.medical_specialization) > 0";
            $params[] = $spec_id;
        }
        $where[] = "(" . implode(' OR ', $spec_conditions) . ")";
    }
    if (!empty($gender) && in_array($gender, ['male', 'female'])) {
        $where[] = "e.gender = ?";
        $params[] = $gender;
    }
    
    $where_clause = implode(' AND ', $where);
    
    // Count total
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees e WHERE {$where_clause}");
    $stmt->execute($params);
    $total_doctors = $stmt->fetchColumn();
    $total_pages = ceil($total_doctors / $per_page);
    
    // Fetch doctors
    $sql = "SELECT e.id, e.slug, e.salutation, e.first_name, e.middle_name, e.last_name, e.full_name, e.position, e.profile_picture, 
                   e.email, e.phone, e.gender, e.medical_license_number, e.highest_education,
                   d.name as department_name,
                   GROUP_CONCAT(DISTINCT ms.name SEPARATOR ', ') as specializations
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN medical_specializations ms ON FIND_IN_SET(ms.id, e.medical_specialization) > 0
            WHERE {$where_clause}
            GROUP BY e.id
            ORDER BY e.first_name, e.last_name
            LIMIT {$per_page} OFFSET {$offset}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Process doctors for JSON response
    $doctorsData = [];
    foreach ($doctors as $doctor) {
        $profile_image = !empty($doctor['profile_picture']) ? asset($doctor['profile_picture']) : '';
        $specialties = !empty($doctor['specializations']) ? explode(', ', $doctor['specializations']) : [];
        $salutation = !empty($doctor['salutation']) ? $doctor['salutation'] . ' ' : '';
        $full_name = $salutation . ($doctor['full_name'] ?? trim($doctor['first_name'] . ' ' . ($doctor['middle_name'] ?? '') . ' ' . $doctor['last_name']));
        
        $doctorsData[] = [
            'id' => $doctor['id'],
            'name' => $full_name,
            'position' => $doctor['position'] ?? '',
            'department' => $doctor['department_name'] ?? '',
            'highest_education' => $doctor['highest_education'] ?? '',
            'specialties' => $specialties,
            'profile_image' => $profile_image,
            'book_url' => url('available-slots?doctor_id=' . $doctor['id']),
            'profile_url' => url('doctor/' . (!empty($doctor['slug']) ? $doctor['slug'] : $doctor['id']))
        ];
    }
    
    echo json_encode([
        'success' => true,
        'doctors' => $doctorsData,
        'total' => (int)$total_doctors,
        'total_pages' => (int)$total_pages,
        'current_page' => (int)$page_num
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch doctors',
        'doctors' => [],
        'total' => 0
    ]);
}
