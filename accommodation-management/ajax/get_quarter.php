<?php
// Debug error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../includes/initialize.php';

try {
    // Check if ID is provided
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        throw new Exception('Invalid quarter ID');
    }

    $id = (int)$_GET['id'];
    
    // Prepare and execute the query using the global $db connection
    $query = "
        SELECT 
            q.*,
            t.type_name,
            t.description as type_description,
            t.max_occupancy
        FROM accommodation_quarters q
        LEFT JOIN accommodation_types t ON q.type_id = t.id
        WHERE q.id = ?
    ";
    
    if (!isset($db) || !$db) {
        throw new Exception('Database connection not available');
    }
    
    $stmt = $db->prepare($query);
    $stmt->execute([$id]);
    $quarter = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$quarter) {
        throw new Exception('Quarter not found');
    }
    
    // Clean the data for JSON output
    array_walk_recursive($quarter, function(&$item) {
        if (is_string($item)) {
            $item = htmlspecialchars_decode($item);
        }
    });
    
    // Set proper content type and return success response
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    echo json_encode([
        'success' => true,
        'data' => $quarter
    ]);
    
} catch (Exception $e) {
    // Log the error
    error_log('Quarter fetch error: ' . $e->getMessage());
    
    // Set proper headers
    header('Content-Type: application/json');
    header('HTTP/1.1 500 Internal Server Error');
    
    // Return error response
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
?>
