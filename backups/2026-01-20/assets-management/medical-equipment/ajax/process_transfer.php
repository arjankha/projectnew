<?php
session_start();
require_once '../../../config/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    $pdo->beginTransaction();
    
    $equipment_id = $_POST['equipment_id'] ?? '';
    $to_department = $_POST['to_department'] ?? '';
    $to_room = $_POST['to_room'] ?? null;
    $transfer_date = $_POST['transfer_date'] ?? '';
    $reason = $_POST['reason'] ?? '';
    $transferred_by_name = $_POST['transferred_by_name'] ?? '';
    $contact_number = $_POST['contact_number'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    // Validation
    if (empty($equipment_id) || empty($to_department) || empty($transfer_date) || empty($reason)) {
        throw new Exception('Required fields are missing');
    }
    
    // Get current equipment location
    $stmt = $pdo->prepare("SELECT department, room FROM equipments WHERE id = ?");
    $stmt->execute([$equipment_id]);
    $current = $stmt->fetch();
    
    if (!$current) {
        throw new Exception('Equipment not found');
    }
    
    // Insert transfer record
    $stmt = $pdo->prepare("
        INSERT INTO equipment_transfers (
            equipment_id, from_department, from_room, to_department, to_room,
            transfer_date, reason, transferred_by, transferred_by_name, contact_number, notes, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $equipment_id,
        $current['department'],
        $current['room'],
        $to_department,
        $to_room,
        $transfer_date,
        $reason,
        $_SESSION['user_id'],
        $transferred_by_name,
        $contact_number,
        $notes
    ]);
    
    // Update equipment location
    $stmt = $pdo->prepare("
        UPDATE equipments 
        SET department = ?, room = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$to_department, $to_room, $equipment_id]);
    
    $pdo->commit();
    
    $_SESSION['success_message'] = 'Equipment transferred successfully';
    echo json_encode(['success' => true, 'message' => 'Equipment transferred successfully']);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>