<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/settings_helper.php';

// Get database connection
$pdo = getDatabaseConnection();

$response = [
    'results' => [],
    'pagination' => ['more' => false]
];

try {
    $search = isset($_GET['q']) ? $_GET['q'] : '';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = (int)getSetting('records_per_page', 20);
    $offset = ($page - 1) * $limit;
    
    // If load_all parameter is set, load all services without pagination
    if (isset($_GET['load_all']) && $_GET['load_all'] == 1) {
        $sql = "SELECT id, name, service_code, description, token_prefix 
                FROM queue_services 
                WHERE status = 'active' 
                ORDER BY name ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    } else {
        // Build query with search
        $sql = "SELECT id, name, service_code, description, token_prefix 
                FROM queue_services 
                WHERE status = 'active'";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " AND (name LIKE ? OR service_code LIKE ? OR description LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params = [$searchTerm, $searchTerm, $searchTerm];
        }
        
        $sql .= " ORDER BY name ASC LIMIT ? OFFSET ?";
        $params[] = $limit + 1; // Get one extra to check if there are more
        $params[] = $offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }
    
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if there are more results
    if (!isset($_GET['load_all'])) {
        $hasMore = count($services) > $limit;
        if ($hasMore) {
            array_pop($services); // Remove the extra record
        }
        $response['pagination']['more'] = $hasMore;
    }
    
    // Format results for Select2
    foreach ($services as $service) {
        $response['results'][] = [
            'id' => $service['id'],
            'text' => $service['name'],
            'name' => $service['name'],
            'service_code' => $service['service_code'],
            'description' => $service['description'],
            'token_prefix' => $service['token_prefix']
        ];
    }
    
} catch (Exception $e) {
    http_response_code(500);
    $response = [
        'error' => 'Database error: ' . $e->getMessage(),
        'results' => [],
        'pagination' => ['more' => false]
    ];
}

echo json_encode($response);
?>
