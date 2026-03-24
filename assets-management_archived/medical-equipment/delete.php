<?php
session_start();
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$equipment_id = $_POST['id'] ?? null;

if (!$equipment_id) {
    echo json_encode(['success' => false, 'message' => 'Equipment ID required']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Soft delete equipment
    $stmt = $pdo->prepare("UPDATE equipments SET deleted_at = NOW() WHERE id = ?");
    $stmt->execute([$equipment_id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Equipment deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Equipment not found']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>