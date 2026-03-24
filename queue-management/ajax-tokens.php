<?php
header('Content-Type: application/json');
header('Cache-Control: no-cache');

require_once '../config/database.php';

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', dirname(__FILE__) . '/token_errors.log');

// Log request info
error_log("Token request received at " . date('Y-m-d H:i:s'));

$service_id = isset($_GET['service_id']) ? (int)$_GET['service_id'] : 11;
error_log("Service ID: " . $service_id);

try {
    $pdo = getDatabaseConnection();
    
    // Get serving tokens with counter names
    $serving_stmt = $pdo->prepare("
        SELECT qt.id, qt.token_number, qt.counter_id, qt.called_at, qt.patient_name,
               COALESCE(sc.counter_name, CONCAT('Counter ', qt.counter_id)) as counter_name
        FROM queue_tokens qt
        LEFT JOIN service_counters sc ON qt.counter_id = sc.id
        WHERE qt.service_id = ? AND qt.status = 'serving' 
        AND DATE(qt.issued_at) = CURDATE()
        ORDER BY qt.called_at DESC
    ");
    $serving_stmt->execute([$service_id]);
    $serving = $serving_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get waiting tokens
    $waiting_stmt = $pdo->prepare("
        SELECT id, token_number, issued_at
        FROM queue_tokens 
        WHERE service_id = ? AND status = 'waiting' 
        AND DATE(issued_at) = CURDATE()
        ORDER BY id ASC
    ");
    $waiting_stmt->execute([$service_id]);
    $waiting = $waiting_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total tokens issued today
    $total_stmt = $pdo->prepare("
        SELECT COUNT(*) as total_tokens
        FROM queue_tokens 
        WHERE service_id = ? AND DATE(issued_at) = CURDATE()
    ");
    $total_stmt->execute([$service_id]);
    $total_result = $total_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get recently called tokens (last 6)
    $recent_stmt = $pdo->prepare("
        SELECT qt.token_number, qt.called_at,
               COALESCE(sc.counter_name, CONCAT('Counter ', qt.counter_id)) as counter_name
        FROM queue_tokens qt
        LEFT JOIN service_counters sc ON qt.counter_id = sc.id
        WHERE qt.service_id = ? AND qt.status IN ('serving', 'completed') 
        AND DATE(qt.issued_at) = CURDATE() AND qt.called_at IS NOT NULL
        ORDER BY qt.called_at DESC
        LIMIT 6
    ");
    $recent_stmt->execute([$service_id]);
    $recent_calls = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get completed tokens today
    $completed_stmt = $pdo->prepare("
        SELECT COUNT(*) as completed_tokens
        FROM queue_tokens 
        WHERE service_id = ? AND status = 'completed' 
        AND DATE(issued_at) = CURDATE()
    ");
    $completed_stmt->execute([$service_id]);
    $completed_result = $completed_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get average wait time (consistent with dashboard method)
    $avg_wait_stmt = $pdo->prepare("
        SELECT AVG(COALESCE(waiting_time, TIMESTAMPDIFF(MINUTE, issued_at, called_at))) as avg_wait_time
        FROM queue_tokens 
        WHERE service_id = ? AND DATE(issued_at) = CURDATE() AND called_at IS NOT NULL
    ");
    $avg_wait_stmt->execute([$service_id]);
    $avg_wait_result = $avg_wait_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get active counters (counters currently serving tokens)
    $active_counters_stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT counter_id) as active_counters
        FROM queue_tokens 
        WHERE service_id = ? AND status = 'serving' AND counter_id IS NOT NULL
    ");
    $active_counters_stmt->execute([$service_id]);
    $active_counters_result = $active_counters_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get estimated wait time for new tokens (based on waiting tokens and avg service time - consistent with dashboard)
    $estimated_wait_stmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN status = 'waiting' THEN 1 END) as waiting_count,
            AVG(COALESCE(service_time, TIMESTAMPDIFF(MINUTE, called_at, completed_at))) as avg_service_time
        FROM queue_tokens 
        WHERE service_id = ? AND DATE(issued_at) = CURDATE() AND completed_at IS NOT NULL
    ");
    $estimated_wait_stmt->execute([$service_id]);
    $estimated_wait_result = $estimated_wait_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Calculate estimated wait time for new tokens
    $estimated_wait_time = 0;
    if ($estimated_wait_result['waiting_count'] > 0 && $estimated_wait_result['avg_service_time'] > 0) {
        $estimated_wait_time = round($estimated_wait_result['waiting_count'] * $estimated_wait_result['avg_service_time']);
    }
    
    echo json_encode([
        'success' => true,
        'serving' => $serving,
        'waiting' => $waiting,
        'recent_calls' => $recent_calls,
        'timestamp' => time(),
        'serving_count' => count($serving),
        'waiting_count' => count($waiting),
        'total_tokens' => (int)$total_result['total_tokens'],
        'completed_tokens' => (int)$completed_result['completed_tokens'],
        'avg_wait_time' => $avg_wait_result['avg_wait_time'] ? (float)$avg_wait_result['avg_wait_time'] : 0,
        'active_counters' => (int)$active_counters_result['active_counters'],
        'estimated_wait_new' => $estimated_wait_time,
        'avg_service_time' => $estimated_wait_result['avg_service_time'] ? round($estimated_wait_result['avg_service_time'], 1) : 0
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => time()
    ]);
}
?>
