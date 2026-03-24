<?php
/**
 * Orphaned Appointment Cleanup Cron Job
 * 
 * This script cleans up abandoned appointments and releases their slots.
 * Run this script via cron job every 10-15 minutes:
 * star/10 star star star star /usr/bin/php /path/to/cron/cleanup_orphaned_appointments.php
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

// Configuration
$RESERVATION_TIMEOUT_MINUTES = 15;  // Appointments pending payment for > 15 min
$SLOT_RESERVATION_TIMEOUT_MINUTES = 12; // Slot reservations older than 12 min

// Simple logging
function cleanupLog($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logFile = __DIR__ . '/../logs/appointment_cleanup.log';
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
$lockFile = __DIR__ . '/../cache/appointment_cleanup.lock';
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
        cleanupLog("Removed stale lock file");
    } else {
        cleanupLog("Cleanup already running. Exiting.");
        exit(0);
    }
}

// Create lock file
file_put_contents($lockFile, date('Y-m-d H:i:s'));

try {
    cleanupLog("=== Orphaned Appointment Cleanup Started ===");
    
    $pdo = getDatabaseConnection();
    
    $stats = [
        'appointments_cancelled' => 0,
        'slots_released' => 0,
        'bills_cancelled' => 0,
        'reservations_released' => 0,
        'transactions_expired' => 0
    ];
    
    // ============================================================
    // 1. RELEASE EXPIRED SLOT RESERVATIONS (status = 'reserved')
    // ============================================================
    cleanupLog("--- Checking expired slot reservations ---");
    
    $stmt = $pdo->prepare("
        SELECT id, doctor_id, slot_date, slot_number, notes
        FROM appointment_slots
        WHERE status = 'reserved'
        AND updated_at < DATE_SUB(NOW(), INTERVAL ? MINUTE)
    ");
    $stmt->execute([$SLOT_RESERVATION_TIMEOUT_MINUTES]);
    $expired_reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($expired_reservations as $slot) {
        $release_stmt = $pdo->prepare("
            UPDATE appointment_slots
            SET status = 'available',
                patient_id = NULL,
                appointment_id = NULL,
                notes = NULL,
                updated_at = NOW()
            WHERE id = ? AND status = 'reserved'
        ");
        $release_stmt->execute([$slot['id']]);
        
        if ($release_stmt->rowCount() > 0) {
            $stats['reservations_released']++;
            cleanupLog("  Released reserved slot #{$slot['id']} (Doctor: {$slot['doctor_id']}, Date: {$slot['slot_date']}, Slot: {$slot['slot_number']})");
        }
    }
    
    // ============================================================
    // 2. CANCEL ORPHANED APPOINTMENTS (pending payment too long)
    // ============================================================
    cleanupLog("--- Checking orphaned appointments ---");
    
    // Find appointments that:
    // - Have payment_status = 'pending' or 'unpaid'
    // - Were created more than X minutes ago
    // - Are not already cancelled
    // - Have no successful fonepay transaction
    $stmt = $pdo->prepare("
        SELECT a.id, a.appointment_number, a.slot_id, a.doctor_id, a.appointment_date,
               a.created_at, a.patient_id
        FROM appointments a
        LEFT JOIN fonepay_transactions ft ON ft.appointment_id = a.id AND ft.status = 'success'
        WHERE a.payment_status IN ('pending', 'unpaid')
        AND a.status NOT IN ('cancelled', 'completed')
        AND a.created_at < DATE_SUB(NOW(), INTERVAL ? MINUTE)
        AND ft.id IS NULL
    ");
    $stmt->execute([$RESERVATION_TIMEOUT_MINUTES]);
    $orphaned_appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    cleanupLog("Found " . count($orphaned_appointments) . " orphaned appointments");
    
    foreach ($orphaned_appointments as $appt) {
        $pdo->beginTransaction();
        
        try {
            // Cancel the appointment
            $cancel_stmt = $pdo->prepare("
                UPDATE appointments
                SET status = 'cancelled',
                    cancellation_reason = 'Payment timeout - auto cancelled by system',
                    cancelled_at = NOW(),
                    updated_at = NOW()
                WHERE id = ? AND status NOT IN ('cancelled', 'completed')
            ");
            $cancel_stmt->execute([$appt['id']]);
            
            if ($cancel_stmt->rowCount() > 0) {
                $stats['appointments_cancelled']++;
                cleanupLog("  Cancelled appointment #{$appt['appointment_number']} (ID: {$appt['id']}, Created: {$appt['created_at']})");
            }
            
            // Release the slot if slot_id exists AND appointment_id matches (prevent releasing slots that were re-booked)
            if (!empty($appt['slot_id'])) {
                $release_slot_stmt = $pdo->prepare("
                    UPDATE appointment_slots
                    SET status = 'available',
                        patient_id = NULL,
                        appointment_id = NULL,
                        notes = NULL,
                        updated_at = NOW()
                    WHERE id = ? AND appointment_id = ? AND status IN ('booked', 'reserved')
                ");
                $release_slot_stmt->execute([$appt['slot_id'], $appt['id']]);
                
                if ($release_slot_stmt->rowCount() > 0) {
                    $stats['slots_released']++;
                    cleanupLog("    Released slot #{$appt['slot_id']}");
                }
            } else {
                // Try to find and release slot by appointment_id
                $release_by_appt = $pdo->prepare("
                    UPDATE appointment_slots
                    SET status = 'available',
                        patient_id = NULL,
                        appointment_id = NULL,
                        notes = NULL,
                        updated_at = NOW()
                    WHERE appointment_id = ? AND status IN ('booked', 'reserved')
                ");
                $release_by_appt->execute([$appt['id']]);
                
                if ($release_by_appt->rowCount() > 0) {
                    $stats['slots_released'] += $release_by_appt->rowCount();
                    cleanupLog("    Released slot(s) by appointment_id");
                }
            }
            
            // Cancel related bills
            $cancel_bill_stmt = $pdo->prepare("
                UPDATE bills
                SET status = 'cancelled',
                    payment_status = 'cancelled',
                    notes = CONCAT(IFNULL(notes, ''), ' [Auto-cancelled: payment timeout]'),
                    updated_at = NOW()
                WHERE appointment_id = ? AND payment_status IN ('unpaid', 'pending')
            ");
            $cancel_bill_stmt->execute([$appt['id']]);
            
            if ($cancel_bill_stmt->rowCount() > 0) {
                $stats['bills_cancelled'] += $cancel_bill_stmt->rowCount();
                cleanupLog("    Cancelled bill(s)");
            }
            
            // Mark related fonepay transactions as expired
            $expire_txn_stmt = $pdo->prepare("
                UPDATE fonepay_transactions
                SET status = 'expired',
                    updated_at = NOW(),
                    verification_source = 'cleanup_cron'
                WHERE appointment_id = ? AND status = 'pending'
            ");
            $expire_txn_stmt->execute([$appt['id']]);
            
            if ($expire_txn_stmt->rowCount() > 0) {
                $stats['transactions_expired'] += $expire_txn_stmt->rowCount();
                cleanupLog("    Expired transaction(s)");
            }
            
            $pdo->commit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            cleanupLog("  ERROR processing appointment #{$appt['id']}: " . $e->getMessage());
        }
    }
    
    // ============================================================
    // 3. RELEASE SLOTS STUCK IN 'BOOKED' WITHOUT VALID APPOINTMENT
    // ============================================================
    cleanupLog("--- Checking orphaned booked slots ---");
    
    $stmt = $pdo->prepare("
        SELECT s.id, s.doctor_id, s.slot_date, s.slot_number, s.appointment_id, a.status as appt_status
        FROM appointment_slots s
        LEFT JOIN appointments a ON a.id = s.appointment_id
        WHERE s.status = 'booked'
        AND s.updated_at < DATE_SUB(NOW(), INTERVAL ? MINUTE)
        AND (a.id IS NULL OR a.status = 'cancelled' OR (a.payment_status IN ('pending', 'unpaid') AND a.status != 'confirmed'))
    ");
    $stmt->execute([$RESERVATION_TIMEOUT_MINUTES]);
    $orphaned_slots = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($orphaned_slots as $slot) {
        $release_stmt = $pdo->prepare("
            UPDATE appointment_slots
            SET status = 'available',
                patient_id = NULL,
                appointment_id = NULL,
                notes = 'Released by cleanup cron',
                updated_at = NOW()
            WHERE id = ? AND status = 'booked'
        ");
        $release_stmt->execute([$slot['id']]);
        
        if ($release_stmt->rowCount() > 0) {
            $stats['slots_released']++;
            $reason = is_null($slot['appointment_id']) ? 'no appointment' : "appt status: {$slot['appt_status']}";
            cleanupLog("  Released orphaned booked slot #{$slot['id']} ($reason)");
        }
    }
    
    // ============================================================
    // SUMMARY
    // ============================================================
    cleanupLog("=== Cleanup Summary ===");
    cleanupLog("Reservations Released: {$stats['reservations_released']}");
    cleanupLog("Appointments Cancelled: {$stats['appointments_cancelled']}");
    cleanupLog("Slots Released: {$stats['slots_released']}");
    cleanupLog("Bills Cancelled: {$stats['bills_cancelled']}");
    cleanupLog("Transactions Expired: {$stats['transactions_expired']}");
    cleanupLog("=== Orphaned Appointment Cleanup Completed ===");
    
} catch (Exception $e) {
    cleanupLog("FATAL ERROR: " . $e->getMessage());
} finally {
    // Remove lock file
    if (file_exists($lockFile)) {
        unlink($lockFile);
    }
}

// Output for web access
if (!$is_cli) {
    echo "<h3>Orphaned Appointment Cleanup Complete</h3>";
    echo "<p>Check the log file for details: logs/appointment_cleanup.log</p>";
}
