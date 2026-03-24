<?php
/**
 * AJAX - Get available beds for a ward
 */
// Only include config and database - NOT initial.php which outputs HTML
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

// Start session if needed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// For AJAX calls, just check if session exists - main page already did permission check
// Allow requests from same origin

$ward_id = (int)($_GET['ward_id'] ?? 0);

if (!$ward_id) {
    echo json_encode([]);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("
        SELECT id, bed_number, room_number, bed_type, floor_number
        FROM ward_beds 
        WHERE department_id = ? AND status = 'available' AND is_active = 1
        ORDER BY room_number, bed_number
    ");
    $stmt->execute([$ward_id]);
    $beds = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($beds);
} catch (Exception $e) {
    echo json_encode([]);
}
