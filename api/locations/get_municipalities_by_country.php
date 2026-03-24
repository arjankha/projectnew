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
    
    // Get all municipalities for a country through the province->district->municipality chain
    $stmt = $pdo->prepare("
        SELECT DISTINCT m.municipality_id, m.municipality_name, m.district_id,
               d.district_name, d.province_id, p.province_name
        FROM municipalities m
        JOIN districts d ON m.district_id = d.district_id
        JOIN provinces p ON d.province_id = p.province_id
        WHERE p.country_id = ?
        ORDER BY m.municipality_name
    ");
    $stmt->execute([$countryId]);
    
    $municipalities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($municipalities);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to fetch municipalities: ' . $e->getMessage()]);
}
?>