<?php
session_start();
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!isset($_GET['building_id'])) {
    echo json_encode(['success' => false, 'message' => 'Building ID required']);
    exit;
}

$building_id = intval($_GET['building_id']);

try {
    $pdo = getDatabaseConnection();
    
    // Get floors for the building
    $stmt = $pdo->prepare("
        SELECT 
            f.id, 
            f.floor_name, 
            f.floor_number, 
            f.building_id
        FROM floors f
        WHERE f.building_id = ? AND f.is_active = 1
        ORDER BY 
            f.floor_number ASC,
            f.floor_name ASC
    ");
    
    $stmt->execute([$building_id]);
    $floors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'floors' => $floors
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
