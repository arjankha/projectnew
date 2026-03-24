<?php
/**
 * Manual Payment Verification Tool
 * Use this to manually verify and update payment status
 */

require_once '../config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prn = $_POST['prn'] ?? '';
    $action = $_POST['action'] ?? '';
    
    if ($prn && $action === 'mark_paid') {
        try {
            $pdo = getDatabaseConnection();
            
            // Update payment to completed
            $stmt = $pdo->prepare("
                UPDATE fonepay_transactions 
                SET status = 'success',
                    paid_amount = amount,
                    fonepay_trace_id = CONCAT('MANUAL_', UNIX_TIMESTAMP()),
                    bank_code = 'MANUAL_VERIFICATION',
                    verified_at = NOW(),
                    payment_completed_at = NOW()
                WHERE transaction_id = ? AND status = 'pending'
            ");
            
            $result = $stmt->execute([$prn]);
            
            if ($stmt->rowCount() > 0) {
                $success_message = "Payment $prn marked as PAID successfully!";
                
                // Update appointment status to confirmed
                $pdo->prepare("
                    UPDATE appointments a
                    JOIN fonepay_transactions ft ON a.id = ft.appointment_id
                    SET a.status = 'confirmed'
                    WHERE ft.transaction_id = ?
                ")->execute([$prn]);
                
            } else {
                $error_message = "No pending payment found with PRN: $prn";
            }
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual Payment Verification</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Manual Payment Verification</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($success_message)): ?>
                            <div class="alert alert-success"><?php echo $success_message; ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($error_message)): ?>
                            <div class="alert alert-danger"><?php echo $error_message; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="prn" class="form-label">PRN (Payment Reference Number)</label>
                                <input type="text" class="form-control" id="prn" name="prn" 
                                       placeholder="PRN202512111200443" required>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="action" value="mark_paid" class="btn btn-success">
                                    Mark as PAID
                                </button>
                            </div>
                        </form>
                        
                        <hr>
                        
                        <h6>Quick Actions:</h6>
                        <div class="d-grid gap-2">
                            <button class="btn btn-outline-primary btn-sm" onclick="document.getElementById('prn').value='PRN202512111200443'">
                                Use PRN202512111200443
                            </button>
                            <button class="btn btn-outline-primary btn-sm" onclick="document.getElementById('prn').value='PRN202512111200162'">
                                Use PRN202512111200162
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>