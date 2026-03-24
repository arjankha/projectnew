<?php
/**
 * Email Queue Processor
 * Run this script via cron job every minute to process pending emails
 * 
 * Cron example: * * * * * php /path/to/mymediqbnh/cron/process_email_queue.php
 */

// Prevent web access
if (php_sapi_name() !== 'cli' && !defined('CRON_ALLOWED')) {
    die('This script can only be run from command line or cron.');
}

// Set time limit for long-running process
set_time_limit(300); // 5 minutes max

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/email_helper.php';

// Lock file to prevent multiple instances
$lockFile = __DIR__ . '/../cache/email_queue.lock';
$lockDir = dirname($lockFile);

if (!is_dir($lockDir)) {
    mkdir($lockDir, 0755, true);
}

// Check for lock
if (file_exists($lockFile)) {
    $lockTime = filemtime($lockFile);
    // If lock is older than 10 minutes, remove it (stale lock)
    if (time() - $lockTime > 600) {
        unlink($lockFile);
    } else {
        echo "Queue processor already running. Exiting.\n";
        exit(0);
    }
}

// Create lock
file_put_contents($lockFile, getmypid());

// Register shutdown function to remove lock
register_shutdown_function(function() use ($lockFile) {
    if (file_exists($lockFile)) {
        unlink($lockFile);
    }
});

try {
    $pdo = getDatabaseConnection();
    
    // Get batch size from settings or use default
    $batchSize = 10;
    $processed = 0;
    $sent = 0;
    $failed = 0;
    
    // Get pending emails
    $stmt = $pdo->prepare("
        SELECT * FROM email_queue 
        WHERE status = 'pending' 
          AND attempts < max_attempts
          AND (scheduled_at IS NULL OR scheduled_at <= NOW())
        ORDER BY priority ASC, created_at ASC
        LIMIT " . (int)$batchSize . "
    ");
    $stmt->execute();
    $emails = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($emails)) {
        echo "No pending emails in queue.\n";
        exit(0);
    }
    
    echo "Processing " . count($emails) . " emails...\n";
    
    foreach ($emails as $email) {
        $processed++;
        
        // Mark as processing
        $updateStmt = $pdo->prepare("
            UPDATE email_queue 
            SET status = 'processing', last_attempt_at = NOW(), attempts = attempts + 1 
            WHERE id = ?
        ");
        $updateStmt->execute([$email['id']]);
        
        try {
            // Parse attachments if any
            $attachments = [];
            if (!empty($email['attachments'])) {
                $attachments = json_decode($email['attachments'], true) ?: [];
            }
            
            // Send the email using the direct send function (not queue)
            $result = sendEmailDirect(
                $email['to_email'],
                $email['to_name'],
                $email['subject'],
                $email['body'],
                $email['text_body'] ?? '',
                $attachments
            );
            
            if ($result['success']) {
                // Mark as sent
                $updateStmt = $pdo->prepare("
                    UPDATE email_queue 
                    SET status = 'sent', sent_at = NOW(), error_message = NULL 
                    WHERE id = ?
                ");
                $updateStmt->execute([$email['id']]);
                $sent++;
                echo "✅ Sent email #{$email['id']} to {$email['to_email']}\n";
            } else {
                throw new Exception($result['message']);
            }
            
        } catch (Exception $e) {
            // Mark as failed or pending for retry
            $newStatus = ($email['attempts'] + 1 >= $email['max_attempts']) ? 'failed' : 'pending';
            
            $updateStmt = $pdo->prepare("
                UPDATE email_queue 
                SET status = ?, error_message = ? 
                WHERE id = ?
            ");
            $updateStmt->execute([$newStatus, $e->getMessage(), $email['id']]);
            $failed++;
            echo "❌ Failed email #{$email['id']}: " . $e->getMessage() . "\n";
        }
        
        // Small delay between emails to avoid rate limiting
        usleep(100000); // 0.1 second
    }
    
    echo "\n📊 Summary: Processed=$processed, Sent=$sent, Failed=$failed\n";
    
    // Cleanup old sent emails (older than 30 days)
    $pdo->exec("DELETE FROM email_queue WHERE status = 'sent' AND sent_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    error_log("Email queue processor error: " . $e->getMessage());
    exit(1);
}
