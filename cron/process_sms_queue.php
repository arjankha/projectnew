<?php
/**
 * SMS Queue Processor - Cron Job
 * 
 * Processes pending SMS messages from the queue
 * Run this every minute via cron:
 * * * * * * php /path/to/mymediq/cron/process_sms_queue.php
 * 
 * Or for XAMPP on macOS, use launchd or run manually
 */

// Prevent web access
if (php_sapi_name() !== 'cli' && !defined('CRON_RUN')) {
    die('This script can only be run from command line');
}

// Set execution limits for cron
set_time_limit(300); // 5 minutes max
ini_set('memory_limit', '256M');

// Load configuration
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/sms_helper.php';

// Lock file to prevent overlapping runs
$lockFile = dirname(__DIR__) . '/cache/sms_queue.lock';

// Check if already running
if (file_exists($lockFile)) {
    $lockTime = filemtime($lockFile);
    // If lock is older than 10 minutes, assume stale lock
    if (time() - $lockTime < 600) {
        logCron('SMS queue processor already running');
        exit(0);
    }
    // Stale lock, remove it
    unlink($lockFile);
}

// Create lock
file_put_contents($lockFile, date('Y-m-d H:i:s'));

try {
    logCron('Starting SMS queue processing...');
    
    // Check if SMS is enabled
    $settings = getSMSSettings();
    if (!isset($settings['enabled']) || $settings['enabled'] != '1') {
        logCron('SMS service is disabled, skipping');
        cleanup();
        exit(0);
    }
    
    // Check if queue is enabled
    if (!isset($settings['queue_enabled']) || $settings['queue_enabled'] != '1') {
        logCron('SMS queue is disabled, skipping');
        cleanup();
        exit(0);
    }
    
    // Process queue (50 messages per run)
    $result = processSMSQueue(50);
    
    logCron("Queue processed: {$result['message']}");
    
    // Log to database
    logQueueRun($result);
    
} catch (Exception $e) {
    logCron('Error: ' . $e->getMessage());
}

cleanup();

// ===== Helper Functions =====

function cleanup() {
    global $lockFile;
    if (file_exists($lockFile)) {
        unlink($lockFile);
    }
}

function logCron($message) {
    $logFile = dirname(__DIR__) . '/logs/sms_queue_' . date('Y-m') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message\n";
    
    // Create logs directory if needed
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    
    // Also echo for CLI output
    if (php_sapi_name() === 'cli') {
        echo $logMessage;
    }
}

function logQueueRun($result) {
    try {
        $pdo = getDatabaseConnection();
        
        // Check if cron_logs table exists
        $tables = $pdo->query("SHOW TABLES LIKE 'cron_logs'")->fetchColumn();
        
        if ($tables) {
            $stmt = $pdo->prepare("
                INSERT INTO cron_logs (job_name, status, message, details, created_at)
                VALUES ('sms_queue', ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $result['success'] ? 'success' : 'error',
                $result['message'],
                json_encode($result)
            ]);
        }
    } catch (Exception $e) {
        logCron('Could not log to database: ' . $e->getMessage());
    }
}
