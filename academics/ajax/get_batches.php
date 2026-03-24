<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/permission_check.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

// Check if user has permission to view academics
if (!hasPermission('academics.view')) {
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$program_id = $_GET['program_id'] ?? null;

try {
    $pdo = getDatabaseConnection();
    
    if ($program_id) {
        $stmt = $pdo->prepare("SELECT id, batch_name FROM academic_batches WHERE program_id = ? AND is_active = 1 ORDER BY batch_name");
        $stmt->execute([$program_id]);
        $batches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $batches = [];
    }
    
    echo json_encode(['success' => true, 'batches' => $batches]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
