<?php
header('Content-Type: application/json');
require_once '../../config/config.php';

try {
    if (!isset($_GET['country_id']) || empty($_GET['country_id'])) {
        echo json_encode(['error' => 'Country ID is required']);
        exit;
    }
    
    $countryId = (int)$_GET['country_id'];
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("SELECT province_id, province_name FROM provinces WHERE country_id = ? ORDER BY province_name");
    $stmt->execute([$countryId]);
    
    $provinces = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($provinces);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to fetch provinces: ' . $e->getMessage()]);
}
?>