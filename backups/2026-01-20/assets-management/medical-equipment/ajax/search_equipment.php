<?php
session_start();
require_once '../../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        // Search by unique_id or name
        if (isset($_POST['unique_id'])) {
            $search_term = $_POST['unique_id'];
            
            // Search in equipments table - using ONLY existing columns
            $stmt = $pdo->prepare("
                SELECT e.id, e.unique_id, e.name, e.department, e.company, e.model, 
                        d.name as department_name
                FROM equipments e
                LEFT JOIN departments d ON e.department = d.id
                WHERE (e.unique_id LIKE ? OR e.name LIKE ?) AND e.deleted_at IS NULL
                ORDER BY 
                    CASE 
                        WHEN e.unique_id = ? THEN 1
                        WHEN e.name = ? THEN 2
                        WHEN e.unique_id LIKE ? THEN 3
                        WHEN e.name LIKE ? THEN 4
                        ELSE 5
                    END
                LIMIT 10
            ");
            
            $search_pattern = '%' . $search_term . '%';
            $stmt->execute([
                $search_pattern, $search_pattern, 
                $search_term, $search_term,
                $search_term . '%', $search_term . '%'
            ]);
            $equipment_list = $stmt->fetchAll();
            
            if ($equipment_list) {
                if (count($equipment_list) == 1) {
                    echo json_encode([
                        'success' => true,
                        'equipment' => $equipment_list[0]
                    ]);
                } else {
                    echo json_encode([
                        'success' => true,
                        'multiple' => true,
                        'equipment_list' => $equipment_list
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'No equipment found matching: ' . $search_term . '. Please check the unique ID or equipment name.'
                ]);
            }
        }
        // Search by equipment_id
        elseif (isset($_POST['equipment_id'])) {
            $stmt = $pdo->prepare("
                SELECT e.id, e.unique_id, e.name, e.department, e.company, e.model,
                        d.name as department_name
                FROM equipments e
                LEFT JOIN departments d ON e.department = d.id
                WHERE e.id = ? AND e.deleted_at IS NULL
            ");
            $stmt->execute([$_POST['equipment_id']]);
            $equipment = $stmt->fetch();
            
            if ($equipment) {
                echo json_encode([
                    'success' => true,
                    'equipment' => $equipment
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Equipment not found'
                ]);
            }
        }
        else {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid search parameters'
            ]);
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}
?>