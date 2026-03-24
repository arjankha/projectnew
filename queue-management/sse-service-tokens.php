<?php
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Disable Nginx buffering

// Prevent timeout
set_time_limit(0);
ini_set('max_execution_time', 0);

require_once '../config/database.php';

$service_id = isset($_GET['service_id']) ? (int)$_GET['service_id'] : 0;
$last_id = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

if (!$service_id) {
    echo "data: " . json_encode(['error' => 'Invalid service ID']) . "\n\n";
    flush();
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Function to get current tokens
    function getCurrentTokens($pdo, $service_id, $last_id) {
        // Get serving tokens (without counter join since table might not exist)
        $serving_stmt = $pdo->prepare("
            SELECT qt.id, qt.token_number, qt.counter_id, qt.called_at, qt.patient_name
            FROM queue_tokens qt
            WHERE qt.service_id = ? AND qt.status = 'serving'
            ORDER BY qt.called_at ASC
            LIMIT 6
        ");
        $serving_stmt->execute([$service_id]);
        $serving_tokens = $serving_stmt->fetchAll(PDO::FETCH_ASSOC);

        // Add counter_name as fallback
        foreach ($serving_tokens as &$token) {
            $token['counter_name'] = 'Counter ' . $token['counter_id'];
        }

        // Get waiting tokens
        $waiting_stmt = $pdo->prepare("
            SELECT qt.id, qt.token_number, qt.issued_at
            FROM queue_tokens qt
            WHERE qt.service_id = ? AND qt.status = 'waiting'
            ORDER BY qt.id ASC
            LIMIT 20
        ");
        $waiting_stmt->execute([$service_id]);
        $waiting_tokens = $waiting_stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'serving' => $serving_tokens,
            'waiting' => $waiting_tokens,
            'timestamp' => time()
        ];
    }

    $start_time = time();
    $timeout = 300; // 5 minutes timeout

    while (time() - $start_time < $timeout) {
        $data = getCurrentTokens($pdo, $service_id, $last_id);
        
        // Send data
        echo "data: " . json_encode($data) . "\n\n";
        flush();

        // Wait before next check
        sleep(2);

        // Check if connection is still alive
        if (connection_aborted()) {
            break;
        }
    }

    // Send stop event when timeout is reached
    echo "event: stop\n";
    echo "data: timeout\n\n";
    flush();

} catch (Exception $e) {
    echo "data: " . json_encode(['error' => $e->getMessage()]) . "\n\n";
    flush();
}
?>
