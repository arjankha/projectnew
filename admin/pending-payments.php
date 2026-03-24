<?php
session_start();
require_once '../config/config.php';

// Simple admin check (you can add proper authentication later)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$pdo = getDatabaseConnection();

// Get pending payments
$stmt = $pdo->query("
    SELECT ft.id, ft.transaction_id, ft.appointment_id, ft.amount, 
           ft.status, ft.created_at,
           a.appointment_number, p.full_name as patient_name,
           e.full_name as doctor_name
    FROM fonepay_transactions ft
    LEFT JOIN appointments a ON ft.appointment_id = a.id
    LEFT JOIN patients p ON ft.patient_id = p.id  
    LEFT JOIN employees e ON a.doctor_id = e.id
    WHERE ft.status = 'pending'
    ORDER BY ft.created_at DESC
    LIMIT 20
");
$pending_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../public/includes/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-credit-card"></i> Pending Payments</h4>
                    <small class="text-muted">Manual payment confirmation for development</small>
                </div>
                
                <div class="card-body">
                    <?php if (empty($pending_payments)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No pending payments found.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Transaction ID</th>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Amount</th>
                                        <th>Created</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pending_payments as $payment): ?>
                                    <tr>
                                        <td>
                                            <code><?php echo htmlspecialchars($payment['transaction_id']); ?></code>
                                            <?php if ($payment['appointment_number']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($payment['appointment_number']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($payment['patient_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($payment['doctor_name'] ?? 'N/A'); ?></td>
                                        <td>NPR <?php echo number_format($payment['amount'], 2); ?></td>
                                        <td><?php echo date('M j, H:i', strtotime($payment['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-success btn-sm" 
                                                    onclick="confirmPayment('<?php echo $payment['transaction_id']; ?>', <?php echo $payment['appointment_id']; ?>)">
                                                <i class="fas fa-check"></i> Confirm Payment
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function confirmPayment(transactionId, appointmentId) {
    if (confirm('Confirm this payment as successful?')) {
        fetch('../public/ajax/simple_confirm.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `transaction_id=${transactionId}&appointment_id=${appointmentId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Payment confirmed!');
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }
}
</script>

<?php require_once '../public/includes/footer.php'; ?>