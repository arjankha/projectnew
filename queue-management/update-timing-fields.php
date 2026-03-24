<?php
/**
 * Script to update waiting_time and service_time for existing tokens
 * This updates any tokens that have timestamps but missing calculated times
 */

require_once '../config/database.php';

try {
    $pdo = getDatabaseConnection();
    
    echo "Starting timing fields update...\n";
    
    // Update waiting_time for tokens that have called_at but waiting_time = 0
    $update_waiting_stmt = $pdo->prepare("
        UPDATE queue_tokens 
        SET waiting_time = TIMESTAMPDIFF(MINUTE, issued_at, called_at)
        WHERE called_at IS NOT NULL 
        AND waiting_time = 0 
        AND status IN ('serving', 'completed', 'no_show')
    ");
    $update_waiting_stmt->execute();
    $waiting_updated = $update_waiting_stmt->rowCount();
    echo "Updated waiting_time for $waiting_updated tokens\n";
    
    // Update service_time for completed tokens that have completed_at but service_time = 0
    $update_service_stmt = $pdo->prepare("
        UPDATE queue_tokens 
        SET service_time = TIMESTAMPDIFF(MINUTE, called_at, completed_at)
        WHERE completed_at IS NOT NULL 
        AND called_at IS NOT NULL
        AND service_time = 0 
        AND status = 'completed'
    ");
    $update_service_stmt->execute();
    $service_updated = $update_service_stmt->rowCount();
    echo "Updated service_time for $service_updated tokens\n";
    
    // For tokens without completed_at but are completed, use current time
    $update_missing_completed_stmt = $pdo->prepare("
        UPDATE queue_tokens 
        SET completed_at = NOW(),
            service_time = TIMESTAMPDIFF(MINUTE, called_at, NOW())
        WHERE status = 'completed' 
        AND called_at IS NOT NULL
        AND completed_at IS NULL
    ");
    $update_missing_completed_stmt->execute();
    $missing_completed = $update_missing_completed_stmt->rowCount();
    echo "Updated completed_at and service_time for $missing_completed tokens\n";
    
    // Show some statistics
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_tokens,
            AVG(waiting_time) as avg_wait,
            AVG(service_time) as avg_service,
            COUNT(CASE WHEN waiting_time > 0 THEN 1 END) as tokens_with_wait_time,
            COUNT(CASE WHEN service_time > 0 THEN 1 END) as tokens_with_service_time
        FROM queue_tokens 
        WHERE DATE(issued_at) = CURDATE()
    ");
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "\n=== Today's Statistics ===\n";
    echo "Total tokens today: " . $stats['total_tokens'] . "\n";
    echo "Tokens with waiting time: " . $stats['tokens_with_wait_time'] . "\n";
    echo "Tokens with service time: " . $stats['tokens_with_service_time'] . "\n";
    echo "Average wait time: " . round($stats['avg_wait'], 1) . " minutes\n";
    echo "Average service time: " . round($stats['avg_service'], 1) . " minutes\n";
    
    echo "\nTiming fields update completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
