<?php
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

require_once '../config/config.php';
require_once '../config/database.php';

// Function to send SSE data
function sendEvent($data) {
    echo "data: " . json_encode($data) . "\n\n";
    ob_flush();
    flush();
}

// Initialize last check timestamp
$lastCheck = time();
$serviceId = isset($_GET['service_id']) ? (int)$_GET['service_id'] : null;

while (true) {
    $pdo = getDatabaseConnection();
    
    try {
        // Check for new token calls or re-announcements
        $sql = "SELECT * FROM queue_logs WHERE action IN ('call', 'reannounce') AND created_at > FROM_UNIXTIME(?)";
        $params = [$lastCheck];
        
        if ($serviceId) {
            $sql .= " AND service_id = ?";
            $params[] = $serviceId;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            sendEvent([
                'type' => $row['action'] === 'call' ? 'token_call' : 'token_reannounce',
                'token' => $row['token_number'],
                'counter' => $row['counter_id'],
                'timestamp' => $row['created_at']
            ]);
        }
        
        $lastCheck = time();
    } catch (Exception $e) {
        error_log("Token events error: " . $e->getMessage());
        sendEvent(['type' => 'error', 'message' => 'Database error occurred']);
    }
    
    // Free the connection
    $pdo = null;
    
    // Sleep for a short time to prevent excessive CPU usage
    sleep(1);
}
