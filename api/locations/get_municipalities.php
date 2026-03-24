<?php
header('Content-Type: application/json');
require_once '../../config/config.php';

try {
    if (!isset($_GET['district_id']) || empty($_GET['district_id'])) {
        echo json_encode(['error' => 'District ID is required']);
        exit;
    }
    
    $districtId = (int)$_GET['district_id'];
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("SELECT municipality_id, municipality_name FROM municipalities WHERE district_id = ? ORDER BY municipality_name");
    $stmt->execute([$districtId]);
    
    $municipalities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($municipalities);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to fetch municipalities: ' . $e->getMessage()]);
}
?>