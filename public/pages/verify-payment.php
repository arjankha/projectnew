<?php
/**
 * Manual Payment Verification Tool
 * One-click payment status verification and update
 * For cases where automatic callback didn't work
 */

session_start();
require_once '../../config/config.php';
require_once '../../includes/functions.php';

$pdo = getDatabaseConnection();

// Get parameters
$prn = $_GET['prn'] ?? '';
$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : null;
$action = $_GET['action'] ?? '';

// Include header
$pageTitle = "Verify Payment";
include_once '../includes/header.php';
?>

<style>
.verify-container {
    max-width: 600px;
    margin: 40px auto;
    padding: 0 15px;
}
.verify-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    overflow: hidden;
}
.verify-header {
    background: var(--db-primary);
    color: white;
    padding: 25px;
}
.verify-body {
    padding: 30px;
}
.info-table {
    width: 100%;
    margin-bottom: 20px;
}
.info-table td {
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}
.info-table td:first-child {
    font-weight: 600;
    color: #6c757d;
    width: 40%;
}
.status-badge {
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
}
.status-pending { background: #fff3cd; color: #856404; }
.status-success { background: #d4edda; color: #155724; }
.status-failed { background: #f8d7da; color: #721c24; }
.btn-verify {
    background: #28a745;
    color: white;
    padding: 14px 30px;
    border-radius: 12px;
    font-weight: 600;
    border: none;
    transition: all 0.3s;
}
.btn-verify:hover {
    background: #218838;
    color: white;
    transform: translateY(-2px);
}
.btn-back {
    background: transparent;
    color: var(--db-primary, #23458b);
    border: 2px solid var(--db-primary, #23458b);
    padding: 12px 25px;
    border-radius: 12px;
    font-weight: 600;
    transition: all 0.3s;
}
.btn-back:hover {
    background: var(--db-primary, #23458b);
    color: white;
}

@media (max-width: 768px) {
    .verify-container {
        margin: 20px auto;
    }
    
    .verify-header {
        padding: 20px 15px;
    }
    
    .verify-header h4 {
        font-size: 1.1rem;
    }
    
    .verify-body {
        padding: 20px 15px;
    }
    
    .info-table td {
        padding: 10px 0;
        font-size: 0.9rem;
    }
    
    .info-table td:first-child {
        width: 50%;
    }
    
    .btn-verify, .btn-back {
        width: 100%;
        padding: 12px 20px;
        margin-top: 10px;
    }
    
    .form-control-lg {
        font-size: 1rem;
        padding: 12px;
    }
}

@media (max-width: 480px) {
    .verify-header h4 {
        font-size: 1rem;
    }
    
    .info-table td {
        font-size: 0.85rem;
        padding: 8px 0;
    }
    
    .status-badge {
        font-size: 11px;
        padding: 4px 12px;
    }
}
</style>

<div class="verify-container">
    <div class="verify-card">
        <div class="verify-header">
            <h4 class="mb-0"><i class="fas fa-credit-card me-2"></i>Payment Verification</h4>
        </div>
        <div class="verify-body">
            
            <?php if (!$prn && !$appointment_id): ?>
                <div class="text-center py-4">
                    <i class="fas fa-search fa-4x text-muted mb-3"></i>
                    <h5>Enter Payment Details</h5>
                    <p class="text-muted">Enter your transaction reference or appointment ID to verify payment status.</p>
                    
                    <form action="" method="GET" class="mt-4">
                        <div class="mb-3">
                            <input type="text" name="prn" class="form-control form-control-lg" 
                                   placeholder="Transaction Reference (PRN)">
                        </div>
                        <div class="text-muted mb-3">- or -</div>
                        <div class="mb-3">
                            <input type="number" name="appointment_id" class="form-control form-control-lg" 
                                   placeholder="Appointment ID">
                        </div>
                        <button type="submit" class="btn btn-verify btn-lg">
                            <i class="fas fa-search me-2"></i>Check Status
                        </button>
                    </form>
                </div>
                
            <?php else: ?>
                
                <?php
                try {
                    $payment = null;
                    $appointment = null;
                    
                    // Get payment/appointment information
                    if ($prn) {
                        $payment_stmt = $pdo->prepare("
                            SELECT ft.*, a.appointment_number, a.status as appt_status, a.payment_status as appt_payment_status,
                                   CONCAT(e.first_name, COALESCE(CONCAT(' ', e.middle_name), ''), ' ', e.last_name) as doctor_name,
                                   e.salutation as doctor_salutation,
                                   d.name as department_name
                            FROM fonepay_transactions ft
                            LEFT JOIN appointments a ON ft.appointment_id = a.id
                            LEFT JOIN employees e ON a.doctor_id = e.id
                            LEFT JOIN departments d ON a.department_id = d.id
                            WHERE ft.transaction_id = ?
                        ");
                        $payment_stmt->execute([$prn]);
                        $payment = $payment_stmt->fetch(PDO::FETCH_ASSOC);
                    } elseif ($appointment_id) {
                        $payment_stmt = $pdo->prepare("
                            SELECT ft.*, a.appointment_number, a.status as appt_status, a.payment_status as appt_payment_status,
                                   CONCAT(e.first_name, COALESCE(CONCAT(' ', e.middle_name), ''), ' ', e.last_name) as doctor_name,
                                   e.salutation as doctor_salutation,
                                   d.name as department_name
                            FROM fonepay_transactions ft
                            LEFT JOIN appointments a ON ft.appointment_id = a.id
                            LEFT JOIN employees e ON a.doctor_id = e.id
                            LEFT JOIN departments d ON a.department_id = d.id
                            WHERE ft.appointment_id = ?
                            ORDER BY ft.created_at DESC
                            LIMIT 1
                        ");
                        $payment_stmt->execute([$appointment_id]);
                        $payment = $payment_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if (!$payment) {
                            // Get appointment without transaction
                            $appt_stmt = $pdo->prepare("
                                SELECT a.*, CONCAT(e.first_name, COALESCE(CONCAT(' ', e.middle_name), ''), ' ', e.last_name) as doctor_name,
                                       e.salutation as doctor_salutation,
                                       d.name as department_name
                                FROM appointments a
                                LEFT JOIN employees e ON a.doctor_id = e.id
                                LEFT JOIN departments d ON a.department_id = d.id
                                WHERE a.id = ?
                            ");
                            $appt_stmt->execute([$appointment_id]);
                            $appointment = $appt_stmt->fetch(PDO::FETCH_ASSOC);
                        }
                    }
                    
                    if (!$payment && !$appointment) {
                        throw new Exception("Payment record not found.");
                    }
                    
                    // Handle verify action
                    if ($action === 'verify' && $payment && $payment['status'] === 'pending') {
                        $pdo->beginTransaction();
                        
                        // Update payment to completed
                        $update_payment = $pdo->prepare("
                            UPDATE fonepay_transactions 
                            SET status = 'success',
                                fonepay_trace_id = 'MANUAL_VERIFIED',
                                bank_code = 'MANUAL_VERIFY',
                                paid_amount = amount,
                                verified_at = NOW(),
                                payment_completed_at = NOW()
                            WHERE transaction_id = ?
                        ");
                        $update_payment->execute([$payment['transaction_id']]);
                        
                        // Update appointment status
                        $update_appt = $pdo->prepare("
                            UPDATE appointments 
                            SET status = 'confirmed', 
                                payment_status = 'paid',
                                payment_method = 'online',
                                updated_at = NOW()
                            WHERE id = ?
                        ");
                        $update_appt->execute([$payment['appointment_id']]);
                        
                        // Update bills table - mark as paid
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
                        $update_bills->execute([$payment['transaction_id'], $payment['appointment_id']]);
                        
                        // Synchronize slots if needed
                        $appt_stmt = $pdo->prepare("SELECT doctor_id, appointment_date FROM appointments WHERE id = ?");
                        $appt_stmt->execute([$payment['appointment_id']]);
                        $appt_data = $appt_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($appt_data && function_exists('synchronizeSlotAvailability')) {
                            synchronizeSlotAvailability(
                                $appt_data['doctor_id'], 
                                $appt_data['appointment_date'], 
                                $pdo
                            );
                        }
                        
                        $pdo->commit();
                        
                        // Refresh payment data
                        $payment_stmt->execute([$prn ?: $appointment_id]);
                        $payment = $payment_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        echo '<div class="alert alert-success mb-4">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Payment Verified Successfully!</strong> 
                                Your appointment has been confirmed.
                              </div>';
                    }
                    
                    // Display payment information
                    if ($payment):
                ?>
                
                <h5 class="mb-4">Payment Information</h5>
                <table class="info-table">
                    <tr>
                        <td>Transaction ID</td>
                        <td><strong><?php echo htmlspecialchars($payment['transaction_id']); ?></strong></td>
                    </tr>
                    <?php if (!empty($payment['appointment_number'])): ?>
                    <tr>
                        <td>Appointment #</td>
                        <td><?php echo htmlspecialchars($payment['appointment_number']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td>Amount</td>
                        <td><strong>Rs. <?php echo number_format($payment['amount'], 2); ?></strong></td>
                    </tr>
                    <?php if (!empty($payment['doctor_name'])): ?>
                    <tr>
                        <td>Doctor</td>
                        <td><?php echo ($payment['doctor_salutation'] ?? 'Dr.') . ' ' . htmlspecialchars($payment['doctor_name']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td>Payment Status</td>
                        <td>
                            <?php 
                            $status = $payment['status'] ?? 'pending';
                            $status_class = 'status-pending';
                            if ($status === 'success' || $status === 'completed') $status_class = 'status-success';
                            elseif ($status === 'failed') $status_class = 'status-failed';
                            ?>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <?php echo strtoupper($status); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td>Created</td>
                        <td><?php echo date('M j, Y g:i A', strtotime($payment['created_at'])); ?></td>
                    </tr>
                    <?php if (!empty($payment['verified_at'])): ?>
                    <tr>
                        <td>Verified</td>
                        <td><?php echo date('M j, Y g:i A', strtotime($payment['verified_at'])); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
                
                <div class="mt-4 pt-3 border-top">
                    <?php if ($payment['status'] === 'pending'): ?>
                        <a href="?<?php echo $prn ? 'prn=' . urlencode($prn) : 'appointment_id=' . $appointment_id; ?>&action=verify" 
                           class="btn btn-verify btn-lg w-100 mb-3"
                           onclick="return confirm('Are you sure you want to verify this payment? This will confirm the appointment.');">
                            <i class="fas fa-check-circle me-2"></i>Verify Payment Manually
                        </a>
                        <p class="text-muted text-center small">
                            <i class="fas fa-info-circle me-1"></i>
                            Click this button if you've confirmed the payment was successful externally.
                        </p>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Payment has already been processed.
                        </div>
                        
                        <?php if (!empty($payment['appointment_id'])): ?>
                        <a href="<?php echo url('booking-confirmation?appointment_id=' . $payment['appointment_id']); ?>" 
                           class="btn btn-verify w-100 mb-3">
                            <i class="fas fa-file-alt me-2"></i>View Appointment Confirmation
                        </a>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <a href="<?php echo url('find-doctors'); ?>" class="btn btn-back w-100">
                        <i class="fas fa-arrow-left me-2"></i>Back to Home
                    </a>
                </div>
                
                <?php elseif ($appointment): ?>
                
                <h5 class="mb-4">Appointment Information</h5>
                <table class="info-table">
                    <tr>
                        <td>Appointment #</td>
                        <td><strong><?php echo htmlspecialchars($appointment['appointment_number']); ?></strong></td>
                    </tr>
                    <tr>
                        <td>Doctor</td>
                        <td><?php echo ($appointment['doctor_salutation'] ?? 'Dr.') . ' ' . htmlspecialchars($appointment['doctor_name']); ?></td>
                    </tr>
                    <tr>
                        <td>Payment Status</td>
                        <td>
                            <span class="status-badge status-<?php echo $appointment['payment_status'] === 'paid' ? 'success' : 'pending'; ?>">
                                <?php echo strtoupper($appointment['payment_status'] ?? 'PENDING'); ?>
                            </span>
                        </td>
                    </tr>
                </table>
                
                <div class="alert alert-warning mt-4">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    No FonePay transaction found for this appointment.
                </div>
                
                <a href="<?php echo url('booking-payment?appointment_id=' . $appointment_id); ?>" 
                   class="btn btn-verify w-100 mb-3">
                    <i class="fas fa-credit-card me-2"></i>Proceed to Payment
                </a>
                
                <a href="<?php echo url('find-doctors'); ?>" class="btn btn-back w-100">
                    <i class="fas fa-arrow-left me-2"></i>Back to Home
                </a>
                
                <?php endif; ?>
                
                <?php
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            ' . htmlspecialchars($e->getMessage()) . '
                          </div>';
                    echo '<a href="' . url('find-doctors') . '" class="btn btn-back">
                            <i class="fas fa-arrow-left me-2"></i>Back to Home
                          </a>';
                }
                ?>
                
            <?php endif; ?>
            
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
