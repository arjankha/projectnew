<?php
/**
 * FonePay Payment Verification Cron Job
 * 
 * This script verifies pending FonePay transactions with the FonePay API
 * and updates the database accordingly.
 * 
 * Run this script via cron job every 5 minutes:
 * star/5 star star star star /usr/bin/php /path/to/cron/verify_fonepay_payments.php
 * 
 * @author System
 * @version 1.0
 */

// Allow CLI execution only (unless in development)
$is_cli = php_sapi_name() === 'cli';
$is_localhost = isset($_SERVER['HTTP_HOST']) && (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false);

if (!$is_cli && !$is_localhost) {
    die('This script can only be run from command line or localhost.');
}

// Set time limit for long-running process
set_time_limit(300);

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/fonepay/FonePayAPI.php';

// Simple logging
function cronLog($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logFile = __DIR__ . '/../logs/fonepay_cron.log';
    $logDir = dirname($logFile);
    
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
    
    // Also echo for CLI
    if (php_sapi_name() === 'cli') {
        echo "[$timestamp] $message\n";
    }
}

// Lock file to prevent concurrent runs
$lockFile = __DIR__ . '/../cache/fonepay_verify.lock';
$lockDir = dirname($lockFile);

if (!file_exists($lockDir)) {
    mkdir($lockDir, 0755, true);
}

// Check for existing lock
if (file_exists($lockFile)) {
    $lockTime = filemtime($lockFile);
    // If lock is older than 10 minutes, remove it (stale lock)
    if (time() - $lockTime > 600) {
        unlink($lockFile);
        cronLog("Removed stale lock file");
    } else {
        cronLog("Verification already running. Exiting.");
        exit(0);
    }
}

// Create lock file
file_put_contents($lockFile, date('Y-m-d H:i:s'));

try {
    cronLog("=== FonePay Payment Verification Started ===");
    
    $pdo = getDatabaseConnection();
    $fonepay = getFonePayAPI();
    
    if (!$fonepay->isConfigured()) {
        cronLog("ERROR: FonePay is not configured properly");
        unlink($lockFile);
        exit(1);
    }
    
    // Get pending AND failed transactions for verification
    // Check pending: older than 2 minutes but less than 24 hours
    // Check failed: from last 7 days (could be false failures from QR status check)
    $stmt = $pdo->prepare("
        SELECT ft.*, a.payment_status as appointment_payment_status, a.patient_id, a.status as appointment_status
        FROM fonepay_transactions ft
        LEFT JOIN appointments a ON ft.appointment_id = a.id
        WHERE (
            (ft.status = 'pending' 
             AND ft.created_at < DATE_SUB(NOW(), INTERVAL 2 MINUTE)
             AND ft.created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR))
            OR
            (ft.status = 'failed' 
             AND ft.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
             AND ft.verified_at IS NULL)
        )
        ORDER BY ft.created_at ASC
        LIMIT 100
    ");
    $stmt->execute();
    $pending_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total = count($pending_transactions);
    cronLog("Found $total transactions to verify (pending + unverified failed)");
    
    if ($total === 0) {
        cronLog("No pending transactions to process");
        unlink($lockFile);
        exit(0);
    }
    
    $verified = 0;
    $failed = 0;
    $still_pending = 0;
    $errors = 0;
    
    foreach ($pending_transactions as $transaction) {
        $prn = $transaction['transaction_id'];
        cronLog("Checking PRN: $prn (created: {$transaction['created_at']})");
        
        try {
            // Check status with FonePay API
            $status_result = $fonepay->checkQRStatus($prn);
            
            if ($status_result['success']) {
                $payment_status = $status_result['payment_status'];
                cronLog("  FonePay returned status: $payment_status");
                
                if ($payment_status === 'paid' || $payment_status === 'success' || $payment_status === 'completed') {
                    // Payment successful! Update everything
                    $pdo->beginTransaction();
                    
                    try {
                        // Update transaction
                        $update_trans = $pdo->prepare("
                            UPDATE fonepay_transactions 
                            SET status = 'success',
                                fonepay_trace_id = ?,
                                paid_amount = ?,
                                payment_completed_at = NOW(),
                                updated_at = NOW(),
                                verification_source = 'cron'
                            WHERE transaction_id = ?
                        ");
                        $update_trans->execute([
                            $status_result['fonepay_trace_id'] ?? '',
                            $transaction['amount'],
                            $prn
                        ]);
                        
                        // Update appointment - confirm if scheduled or pending
                        if ($transaction['appointment_id']) {
                            $update_appt = $pdo->prepare("
                                UPDATE appointments 
                                SET payment_status = 'paid', 
                                    payment_method = 'online',
                                    status = CASE WHEN status IN ('pending', 'scheduled') THEN 'confirmed' ELSE status END,
                                    updated_at = NOW() 
                                WHERE id = ?
                            ");
                            $update_appt->execute([$transaction['appointment_id']]);
                            
                            // Update bills
                            $update_bills = $pdo->prepare("
                                UPDATE bills 
                                SET payment_status = 'paid',
                                    status = 'paid',
                                    paid_amount = total_amount,
                                    balance_amount = 0.00,
                                    payment_reference = ?,
                                    updated_at = NOW()
                                WHERE appointment_id = ?
                            ");
                            $update_bills->execute([$prn, $transaction['appointment_id']]);
                        }
                        
                        $pdo->commit();
                        $verified++;
                        cronLog("  SUCCESS: Payment verified and updated for PRN: $prn");
                        
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        throw $e;
                    }
                    
                } elseif ($payment_status === 'failed' || $payment_status === 'expired' || $payment_status === 'cancelled') {
                    // Payment failed/expired - mark accordingly AND release slot
                    $pdo->beginTransaction();
                    
                    try {
                        // Update transaction status
                        $update_trans = $pdo->prepare("
                            UPDATE fonepay_transactions 
                            SET status = ?,
                                updated_at = NOW(),
                                verification_source = 'cron'
                            WHERE transaction_id = ?
                        ");
                        $update_trans->execute([$payment_status, $prn]);
                        
                        // Cancel appointment and release slot
                        if ($transaction['appointment_id']) {
                            // Cancel the appointment
                            $cancel_appt = $pdo->prepare("
                                UPDATE appointments 
                                SET status = 'cancelled',
                                    cancellation_reason = 'Payment ' . $payment_status . ' - auto cancelled',
                                    cancelled_at = NOW(),
                                    updated_at = NOW()
                                WHERE id = ? AND status NOT IN ('confirmed', 'completed', 'cancelled')
                            ");
                            $cancel_appt->execute([$transaction['appointment_id']]);
                            
                            // Release the slot
                            $release_slot = $pdo->prepare("
                                UPDATE appointment_slots 
                                SET status = 'available',
                                    patient_id = NULL,
                                    appointment_id = NULL,
                                    notes = NULL,
                                    updated_at = NOW()
                                WHERE appointment_id = ? AND status IN ('booked', 'reserved')
                            ");
                            $release_slot->execute([$transaction['appointment_id']]);
                            
                            // Cancel unpaid bills
                            $cancel_bills = $pdo->prepare("
                                UPDATE bills 
                                SET status = 'cancelled',
                                    payment_status = 'cancelled',
                                    updated_at = NOW()
                                WHERE appointment_id = ? AND payment_status IN ('unpaid', 'pending')
                            ");
                            $cancel_bills->execute([$transaction['appointment_id']]);
                            
                            cronLog("    Cancelled appointment and released slot for failed payment");
                        }
                        
                        $pdo->commit();
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        cronLog("    ERROR releasing slot: " . $e->getMessage());
                    }
                    
                    $failed++;
                    cronLog("  FAILED: Payment marked as $payment_status for PRN: $prn");
                    
                } else {
                    // Still pending at FonePay
                    $still_pending++;
                    cronLog("  PENDING: Payment still pending at FonePay for PRN: $prn");
                }
                
            } else {
                // API call failed
                $errors++;
                cronLog("  ERROR: API call failed for PRN: $prn - " . ($status_result['message'] ?? 'Unknown error'));
            }
            
        } catch (Exception $e) {
            $errors++;
            cronLog("  EXCEPTION for PRN $prn: " . $e->getMessage());
        }
        
        // Small delay to avoid overwhelming FonePay API
        usleep(500000); // 0.5 second delay between requests
    }
    
    cronLog("=== Verification Summary ===");
    cronLog("Total Checked: $total");
    cronLog("Verified (Paid): $verified");
    cronLog("Failed/Expired: $failed");
    cronLog("Still Pending: $still_pending");
    cronLog("Errors: $errors");
    cronLog("=== FonePay Payment Verification Completed ===");
    
    // Clean up old pending transactions (older than 24 hours) AND release their slots
    cronLog("--- Cleaning up old pending transactions ---");
    
    // First, get the transactions to expire (so we can release their slots)
    $get_old_pending = $pdo->prepare("
        SELECT ft.id, ft.transaction_id, ft.appointment_id
        FROM fonepay_transactions ft
        WHERE ft.status = 'pending'
        AND ft.created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ");
    $get_old_pending->execute();
    $old_pending = $get_old_pending->fetchAll(PDO::FETCH_ASSOC);
    
    $expired_count = 0;
    $slots_released = 0;
    
    foreach ($old_pending as $txn) {
        $pdo->beginTransaction();
        try {
            // Expire the transaction
            $expire_stmt = $pdo->prepare("
                UPDATE fonepay_transactions 
                SET status = 'expired',
                    updated_at = NOW(),
                    verification_source = 'cron_cleanup'
                WHERE id = ?
            ");
            $expire_stmt->execute([$txn['id']]);
            $expired_count++;
            
            // Release slot and cancel appointment if exists
            if ($txn['appointment_id']) {
                // Cancel appointment
                $cancel_appt = $pdo->prepare("
                    UPDATE appointments 
                    SET status = 'cancelled',
                        cancellation_reason = 'Payment expired (24h timeout)',
                        cancelled_at = NOW(),
                        updated_at = NOW()
                    WHERE id = ? AND status NOT IN ('confirmed', 'completed', 'cancelled')
                ");
                $cancel_appt->execute([$txn['appointment_id']]);
                
                // Release slot
                $release_slot = $pdo->prepare("
                    UPDATE appointment_slots 
                    SET status = 'available',
                        patient_id = NULL,
                        appointment_id = NULL,
                        notes = NULL,
                        updated_at = NOW()
                    WHERE appointment_id = ? AND status IN ('booked', 'reserved')
                ");
                $release_slot->execute([$txn['appointment_id']]);
                if ($release_slot->rowCount() > 0) {
                    $slots_released++;
                }
                
                // Cancel bills
                $cancel_bills = $pdo->prepare("
                    UPDATE bills 
                    SET status = 'cancelled', payment_status = 'cancelled', updated_at = NOW()
                    WHERE appointment_id = ? AND payment_status IN ('unpaid', 'pending')
                ");
                $cancel_bills->execute([$txn['appointment_id']]);
            }
            
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            cronLog("ERROR expiring transaction {$txn['transaction_id']}: " . $e->getMessage());
        }
    }
    
    if ($expired_count > 0) {
        cronLog("Expired $expired_count old pending transactions, released $slots_released slots");
    }
    
} catch (Exception $e) {
    cronLog("FATAL ERROR: " . $e->getMessage());
} finally {
    // Remove lock file
    if (file_exists($lockFile)) {
        unlink($lockFile);
    }
}

// Output for web access
if (!$is_cli) {
    echo "<h3>FonePay Payment Verification Complete</h3>";
    echo "<p>Check the log file for details: logs/fonepay_cron.log</p>";
}
