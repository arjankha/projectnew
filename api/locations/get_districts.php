<?php
header('Content-Type: application/json');
require_once '../../config/config.php';

try {
    if (!isset($_GET['province_id']) || empty($_GET['province_id'])) {
        echo json_encode(['error' => 'Province ID is required']);
        exit;
    }
    
    $provinceId = (int)$_GET['province_id'];
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("SELECT district_id, district_name FROM districts WHERE province_id = ? ORDER BY district_name");
    $stmt->execute([$provinceId]);
    
    $districts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($districts);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to fetch districts: ' . $e->getMessage()]);
}
?>