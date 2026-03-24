<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo '<div class="alert alert-danger">Not authenticated</div>';
    exit;
}

$appointment_id = $_GET['id'] ?? null;
if (!$appointment_id) {
    echo '<div class="alert alert-danger">No appointment ID provided</div>';
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Fetch appointment details (same query as appointment_slip.php)
    $stmt = $pdo->prepare("
        SELECT 
            a.*,
            p.patient_id, p.first_name as patient_first_name, p.last_name as patient_last_name,
            p.phone as patient_phone, p.email as patient_email, p.date_of_birth, p.age as patient_age, p.gender as patient_gender,
            CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
            e.medical_specialization, e.position as doctor_position,
            d.name as department_name,
            at.name as appointment_type_name, at.color as appointment_type_color,
            b.bill_number, b.total_amount, b.payment_status, b.status as bill_status, b.created_at as bill_created_at,
            pm.name as payment_method_name,
            u.username as booked_by_username
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
        LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
        LEFT JOIN bills b ON a.id = b.appointment_id
        LEFT JOIN payment_methods pm ON b.payment_method_id = pm.id
        LEFT JOIN users u ON a.created_by = u.id
        WHERE a.id = ?
    ");
    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch();
    
    if (!$appointment) {
        echo '<div class="alert alert-danger">Appointment not found</div>';
        exit;
    }
    
    // Fetch Fonepay transactions for this appointment
    $fonepay_stmt = $pdo->prepare("
        SELECT 
            id, transaction_id, amount, paid_amount, status, 
            payment_completed_at, verified_at, fonepay_trace_id, 
            bank_code, created_at
        FROM fonepay_transactions 
        WHERE appointment_id = ?
        ORDER BY created_at DESC
    ");
    $fonepay_stmt->execute([$appointment_id]);
    $fonepay_transactions = $fonepay_stmt->fetchAll();

    // Get hospital settings
    $settings_stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name','hospital_address','hospital_phone','hospital_email')");
    $hospital_settings = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

} catch (Exception $e) {
    echo '<div class="alert alert-danger">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}
?>

<div class="container-fluid">
    <!-- Header Info -->
    <div class="row mb-3">
        <div class="col-md-6">
            <h6 class="text-primary"><i class="fas fa-info-circle me-2"></i>Appointment Information</h6>
            <p><strong>Appointment ID:</strong> <?php echo htmlspecialchars($appointment['appointment_id']); ?></p>
            <p><strong>Booked By:</strong> <?php echo htmlspecialchars($appointment['booked_by_username']); ?></p>
            <p><strong>Status:</strong> 
                <?php
                $status_class = [
                    'scheduled' => 'badge-info',
                    'confirmed' => 'badge-primary',
                    'in_progress' => 'badge-warning',
                    'completed' => 'badge-success',
                    'cancelled' => 'badge-danger',
                    'no_show' => 'badge-warning',
                    'rescheduled' => 'badge-secondary',
                    'no_arrived' => 'badge-warning' // legacy support
                ];
                $class = $status_class[$appointment['status']] ?? 'badge-secondary';
                ?>
                <span class="badge <?php echo $class; ?>"><?php echo ucfirst(str_replace('_', ' ', $appointment['status'])); ?></span>
            </p>
        </div>
        <div class="col-md-6 text-end">
            <?php if ($appointment['bill_number']): ?>
                <p><strong>Bill No:</strong> <?php echo htmlspecialchars($appointment['bill_number']); ?></p>
                <p><strong>Bill Date:</strong> <?php echo date('F j, Y g:i A', strtotime($appointment['bill_created_at'])); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <!-- Patient Information -->
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-user-injured me-2"></i>Patient Information</h6>
                </div>
                <div class="card-body">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($appointment['patient_first_name'] . ' ' . $appointment['patient_last_name']); ?></p>
                    <p><strong>Patient ID:</strong> <?php echo htmlspecialchars($appointment['patient_id']); ?></p>
                    <p><strong>Age / Gender:</strong> <?php echo htmlspecialchars($appointment['patient_age'] ?? 'N/A'); ?> / <?php echo htmlspecialchars(ucfirst($appointment['patient_gender'] ?? 'N/A')); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($appointment['patient_phone']); ?></p>
                    <?php if($appointment['patient_email']): ?>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($appointment['patient_email']); ?></p>
                    <?php endif; ?>
                    <?php if($appointment['date_of_birth']): ?>
                        <p><strong>Date of Birth:</strong> <?php echo date('F j, Y', strtotime($appointment['date_of_birth'])); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Doctor Information -->
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="fas fa-user-md me-2"></i>Doctor Information</h6>
                </div>
                <div class="card-body">
                    <p><strong>Doctor:</strong> Dr. <?php echo htmlspecialchars($appointment['doctor_name']); ?></p>
                    <p><strong>Department:</strong> <?php echo htmlspecialchars($appointment['department_name']); ?></p>
                    <?php if($appointment['doctor_position']): ?>
                        <p><strong>Designation:</strong> <?php echo htmlspecialchars($appointment['doctor_position']); ?></p>
                    <?php endif; ?>
                    <?php if($appointment['medical_specialization']): ?>
                        <p><strong>Specialization:</strong> <?php echo htmlspecialchars($appointment['medical_specialization']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Appointment Schedule -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-info text-white text-center">
                    <h6 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Appointment Schedule</h6>
                </div>
                <div class="card-body text-center">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="text-primary"><?php echo date('l, F j, Y', strtotime($appointment['appointment_date'])); ?></h5>
                        </div>
                        <div class="col-md-6">
                            <h4 class="text-success"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></h4>
                        </div>
                    </div>
                    <?php if ($appointment['appointment_type_name']): ?>
                        <div class="mt-2">
                            <span class="badge" style="background-color: <?php echo $appointment['appointment_type_color'] ?: '#6c757d'; ?>; font-size: 0.9em;">
                                <?php echo htmlspecialchars($appointment['appointment_type_name']); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Billing Details -->
        <div class="col-md-8 mb-3">
            <div class="card h-100">
                <div class="card-header bg-warning text-dark">
                    <h6 class="mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>Billing Details</h6>
                </div>
                <div class="card-body">
                    <?php if ($appointment['bill_number'] || !empty($fonepay_transactions)): ?>
                        <?php if ($appointment['bill_number']): ?>
                            <p><strong>Bill Number:</strong> <?php echo htmlspecialchars($appointment['bill_number']); ?></p>
                            <p><strong>Total Amount:</strong> रू <?php echo number_format($appointment['total_amount'], 2); ?></p>
                            <p><strong>Payment Status:</strong> 
                                <span class="badge bg-<?php echo $appointment['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($appointment['payment_status']); ?>
                                </span>
                            </p>
                            <?php if ($appointment['payment_method_name']): ?>
                                <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($appointment['payment_method_name']); ?></p>
                            <?php endif; ?>
                            <p><strong>Bill Status:</strong> 
                                <span class="badge bg-<?php echo $appointment['bill_status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($appointment['bill_status']); ?>
                                </span>
                            </p>
                        <?php endif; ?>
                        
                        <?php if (!empty($fonepay_transactions)): ?>
                            <hr>
                            <h6><i class="fas fa-mobile-alt me-2"></i>Fonepay Transactions</h6>
                            <?php foreach ($fonepay_transactions as $tx): ?>
                                <div class="border rounded p-3 mb-2">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p class="mb-1"><strong>Transaction ID:</strong> <?php echo htmlspecialchars($tx['transaction_id']); ?></p>
                                            <p class="mb-1"><strong>Amount:</strong> रू <?php echo number_format($tx['amount'], 2); ?></p>
                                            <?php if ($tx['paid_amount'] && $tx['paid_amount'] != $tx['amount']): ?>
                                                <p class="mb-1"><strong>Paid Amount:</strong> रू <?php echo number_format($tx['paid_amount'], 2); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-6">
                                            <p class="mb-1"><strong>Status:</strong> 
                                                <span class="badge bg-<?php 
                                                    echo $tx['status'] === 'success' ? 'success' : 
                                                        ($tx['status'] === 'verified' ? 'info' : 
                                                        ($tx['status'] === 'failed' ? 'danger' : 'warning')); 
                                                ?>">
                                                    <?php echo ucfirst($tx['status']); ?>
                                                </span>
                                            </p>
                                            <?php if ($tx['fonepay_trace_id']): ?>
                                                <p class="mb-1"><strong>Trace ID:</strong> <?php echo htmlspecialchars($tx['fonepay_trace_id']); ?></p>
                                            <?php endif; ?>
                                            <?php if ($tx['bank_code']): ?>
                                                <p class="mb-1"><strong>Bank:</strong> <?php echo htmlspecialchars($tx['bank_code']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-12">
                                            <small class="text-muted">
                                                Created: <?php echo date('M d, Y g:i A', strtotime($tx['created_at'])); ?>
                                                <?php if ($tx['payment_completed_at']): ?>
                                                    | Completed: <?php echo date('M d, Y g:i A', strtotime($tx['payment_completed_at'])); ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>No bill generated for this appointment.</strong>
                                    <br><small class="text-muted">Billing will be created after appointment completion or when charges are applied.</small>
                                </div>
                                <a href="../billing/create.php?appointment_id=<?php echo $appointment_id; ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-file-invoice me-1"></i>Create Bill
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- QR Code -->
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header bg-secondary text-white text-center">
                    <h6 class="mb-0"><i class="fas fa-qrcode me-2"></i>Patient QR Code</h6>
                </div>
                <div class="card-body text-center">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=<?php echo urlencode($appointment['patient_id']); ?>" 
                         alt="QR Code" class="img-fluid" style="max-width: 120px;">
                    <p class="mt-2 mb-0"><small>Scan for Patient ID</small></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Notes -->
    <?php if ($appointment['notes']): ?>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h6 class="mb-0"><i class="fas fa-sticky-note me-2"></i>Notes</h6>
                </div>
                <div class="card-body">
                    <p><?php echo nl2br(htmlspecialchars($appointment['notes'])); ?></p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>