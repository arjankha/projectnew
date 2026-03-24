<?php
header('Content-Type: application/json');

$doctors = array(
    array('id' => 1, 'name' => 'Dr. John Smith', 'department_id' => 1, 'specialty' => 'Cardiologist'),
    array('id' => 2, 'name' => 'Dr. Sarah Johnson', 'department_id' => 2, 'specialty' => 'Neurologist'),
    array('id' => 3, 'name' => 'Dr. Michael Brown', 'department_id' => 1, 'specialty' => 'Heart Surgeon'),
    array('id' => 4, 'name' => 'Dr. Emily Davis', 'department_id' => 3, 'specialty' => 'Orthopedic Surgeon'),
    array('id' => 5, 'name' => 'Dr. David Wilson', 'department_id' => 4, 'specialty' => 'Emergency Medicine'),
    array('id' => 6, 'name' => 'Dr. Lisa Anderson', 'department_id' => 5, 'specialty' => 'Pediatrician'),
    array('id' => 7, 'name' => 'Dr. James Taylor', 'department_id' => 6, 'specialty' => 'Radiologist'),
    array('id' => 8, 'name' => 'Dr. Maria Garcia', 'department_id' => 1, 'specialty' => 'Interventional Cardiologist'),
    array('id' => 9, 'name' => 'Dr. Robert Martinez', 'department_id' => 2, 'specialty' => 'Neuronsurgeon'),
    array('id' => 10, 'name' => 'Dr. Jennifer Lee', 'department_id' => 3, 'specialty' => 'Sports Medicine')
);

// Get parameters
$department_id = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;
$search = isset($_GET['search']) ? strtolower(trim($_GET['search'])) : '';

// Filter doctors by department
$results = array();
foreach ($doctors as $doctor) {
    if ($department_id == 0 || $doctor['department_id'] == $department_id) {
        $searchText = strtolower($doctor['name'] . ' ' . $doctor['specialty']);
        if (empty($search) || strpos($searchText, $search) !== false) {
            $results[] = array(
                'id' => $doctor['id'],
                'text' => $doctor['name'] . ' - ' . $doctor['specialty']
            );
        }
    }
}

echo json_encode(array(
    'results' => $results,
    'pagination' => array('more' => false)
));
?>