<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../../../config/config.php';
header('Content-Type: application/json');
$company_id = isset($_GET['company_id']) ? intval($_GET['company_id']) : 0;
if ($company_id) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT id, company_id, meter_number, price_per_unit, last_reading_unit, updated_at FROM customer_meters WHERE company_id = ?");
        $stmt->execute([$company_id]);
        $meters = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($meters);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode([]);
}
