<?php
// assets-management/ajax/get-rooms.php
session_start();
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $department_id = $_GET['department_id'] ?? '';
    
    if (empty($department_id)) {
        echo json_encode(['success' => false, 'message' => 'Department ID is required']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    // Get rooms where type='room' and parent_id is the selected department
    $stmt = $pdo->prepare("
        SELECT id, name, short_name 
        FROM departments 
        WHERE parent_id = ? AND type = 'room' AND deleted_at IS NULL 
        ORDER BY name ASC
    ");
    $stmt->execute([$department_id]);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $rooms
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>