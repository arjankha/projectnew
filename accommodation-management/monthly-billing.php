<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Include permission check after config
require_once __DIR__ . '/../includes/permission_check.php';

// Check permission to view accommodation billing
if (!checkUserPermission('accommodation.view_billing')) {
    include '../403.php';
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

try {
    $pdo = getDatabaseConnection();
    
    // Function to generate bill number
    function generateBillNumber($personType, $personId, $month, $year) {
        $prefix = ($personType === 'employee') ? 'EMP' : 'STU';
        return 'ACCOM-' . $prefix . '-' . $year . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($personId, 4, '0', STR_PAD_LEFT);
    }
    
    // Handle billing actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'generate_bills') {
            // Check permission to generate bills
            if (!checkUserPermission('accommodation.manage_billing')) {
                $_SESSION['error_message'] = 'You do not have permission to generate bills.';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
            }
            
            $billing_month = $_POST['billing_month'];
            $billing_year = $_POST['billing_year'];
            
            // Generate person-wise bills for active bookings
            $pdo->beginTransaction();
            try {
                $bills_created = 0;
                $monthStart = "$billing_year-" . str_pad($billing_month, 2, '0', STR_PAD_LEFT) . "-01";
                $monthEnd = date('Y-m-t', strtotime($monthStart));
                
                // Get all persons (employees and students) with active bookings in the month
                $persons_query = "
                    SELECT DISTINCT 
                        b.booking_type,
                        b.employee_id,
                        b.student_id,
                        CASE 
                            WHEN b.booking_type = 'employee' THEN e.id
                            WHEN b.booking_type = 'student' THEN b.student_id
                        END as person_id,
                        CASE 
                            WHEN b.booking_type = 'employee' THEN CONCAT(e.first_name, ' ', e.last_name)
                            WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', s.last_name)
                        END as person_name
                    FROM accommodation_bookings b
                    LEFT JOIN employees e ON b.employee_id = e.id
                    LEFT JOIN academic_students s ON b.student_id = s.student_id
                    WHERE b.booking_status IN ('approved', 'active')
                    AND (
                        (b.check_in_date <= ?)
                        AND (b.check_out_date IS NULL OR b.check_out_date >= ?)
                    )
                    AND b.booking_type IN ('employee', 'student')
                ";
                
                $persons_stmt = $pdo->prepare($persons_query);
                $persons_stmt->execute([$monthEnd, $monthStart]);
                $persons = $persons_stmt->fetchAll();
                
                foreach ($persons as $person) {
                    // Check if bill already exists for this person and month
                    $existing_bill_query = "
                        SELECT id FROM accommodation_bills 
                        WHERE billing_month = ? AND billing_year = ?
                        AND " . ($person['booking_type'] === 'employee' ? 'employee_id = ?' : 'student_id = ?');
                    
                    $existing_bill_stmt = $pdo->prepare($existing_bill_query);
                    $existing_bill_stmt->execute([$billing_month, $billing_year, $person['person_id']]);
                    
                    if (!$existing_bill_stmt->fetch()) {
                            // Get all bookings for this person in the month
                            $bookings_query = "
                                SELECT b.*, r.room_number as room_name, COALESCE(b.base_rate, c.base_rate) as base_rate
                                FROM accommodation_bookings b
                                JOIN accommodation_rooms r ON b.room_id = r.id
                                JOIN accommodation_categories c ON r.category_id = c.id
                                WHERE b.booking_status IN ('approved', 'active')
                                AND (
                                    (b.check_in_date <= ?)
                                    AND (b.check_out_date IS NULL OR b.check_out_date >= ?)
                                )
                                AND " . ($person['booking_type'] === 'employee' ? 'b.employee_id = ?' : 'b.student_id = ?');                        $bookings_stmt = $pdo->prepare($bookings_query);
                        $bookings_stmt->execute([$monthEnd, $monthStart, $person['person_id']]);
                        $bookings = $bookings_stmt->fetchAll();
                        
                        if (!empty($bookings)) {
                            // Create consolidated bill
                            $bill_number = generateBillNumber($person['booking_type'], $person['person_id'], $billing_month, $billing_year);
                            $due_date = date('Y-m-d', strtotime($monthEnd . ' +7 days'));
                            
                            $insert_bill = "
                                INSERT INTO accommodation_bills (
                                    bill_number, employee_id, student_id, billing_month, billing_year,
                                    subtotal, service_charges, total_amount, due_date, status, created_by, created_at
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
                            ";
                            
                            $bill_stmt = $pdo->prepare($insert_bill);
                            $bill_stmt->execute([
                                $bill_number,
                                ($person['booking_type'] === 'employee' ? $person['person_id'] : null),
                                ($person['booking_type'] === 'student' ? $person['person_id'] : null),
                                $billing_month,
                                $billing_year,
                                0, 0, 0, // Will be updated after calculating totals
                                $due_date,
                                $_SESSION['user_id']
                            ]);
                            
                            $bill_id = $pdo->lastInsertId();
                            $subtotal = 0;
                            
                            // Calculate total amount (no service charges, monthly rate)
                            foreach ($bookings as $booking) {
                                // For monthly billing, use full monthly rate regardless of partial month
                                $amount = $booking['base_rate']; // Monthly rate, not daily
                                $subtotal += $amount;
                                
                                $insert_item = "
                                    INSERT INTO accommodation_bill_items (
                                        bill_id, booking_id, room_name, monthly_rate, billing_period, amount, description
                                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                                ";
                                
                                $billing_period_text = date('F Y', strtotime($monthStart));
                                $item_stmt = $pdo->prepare($insert_item);
                                $item_stmt->execute([
                                    $bill_id, $booking['id'], $booking['room_name'],
                                    $booking['base_rate'], $billing_period_text, // Monthly rate and period
                                    $amount, 'Monthly accommodation charges for ' . $billing_period_text
                                ]);
                            }
                            
                            // Update bill totals (no service charges)
                            $total_amount = $subtotal; // No service charges
                            
                            $update_bill = "
                                UPDATE accommodation_bills 
                                SET subtotal = ?, service_charges = 0, total_amount = ?
                                WHERE id = ?
                            ";
                            $update_stmt = $pdo->prepare($update_bill);
                            $update_stmt->execute([$subtotal, $total_amount, $bill_id]);
                            
                            $bills_created++;
                        }
                    }
                }
                
                $pdo->commit();
                $_SESSION['success_message'] = "Successfully generated $bills_created consolidated bills for $billing_month/$billing_year";
                
            } catch (Exception $e) {
                $pdo->rollback();
                $_SESSION['error_message'] = 'Error generating bills: ' . $e->getMessage();
            }
            
        } elseif ($_POST['action'] === 'mark_paid') {
            // Check permission to manage billing
            if (!checkUserPermission('accommodation.manage_billing')) {
                $_SESSION['error_message'] = 'You do not have permission to manage billing.';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
            }
            
            $bill_id = $_POST['bill_id'];
            $payment_method = $_POST['payment_method'];
            $payment_reference = $_POST['payment_reference'];
            
            $stmt = $pdo->prepare("
                UPDATE accommodation_bills 
                SET status = 'paid', 
                    payment_date = NOW(),
                    payment_method = ?,
                    payment_reference = ?,
                    updated_by = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$payment_method, $payment_reference, $_SESSION['user_id'], $bill_id]);
            
            $_SESSION['success_message'] = 'Bill marked as paid successfully!';
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    
    // Get filter parameters
    $status_filter = $_GET['status'] ?? 'all';
    $month_filter = $_GET['month'] ?? 'all';
    $year_filter = $_GET['year'] ?? 'all';
    $person_filter = $_GET['person'] ?? 'all';
    
    // Fetch bills with filters
    $bills_query = "
        SELECT ab.*, 
               CASE 
                   WHEN ab.employee_id IS NOT NULL THEN CONCAT(e.first_name, ' ', e.last_name)
                   WHEN ab.student_id IS NOT NULL THEN CONCAT(s.first_name, ' ', s.last_name)
               END as person_name,
               CASE 
                   WHEN ab.employee_id IS NOT NULL THEN e.email
                   WHEN ab.student_id IS NOT NULL THEN s.email
               END as person_contact,
               CASE 
                   WHEN ab.employee_id IS NOT NULL THEN 'Employee'
                   WHEN ab.student_id IS NOT NULL THEN 'Student'
               END as person_type,
               (SELECT COUNT(*) FROM accommodation_bill_items abi WHERE abi.bill_id = ab.id) as item_count
        FROM accommodation_bills ab
        LEFT JOIN employees e ON ab.employee_id = e.id
        LEFT JOIN academic_students s ON ab.student_id = s.student_id
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($status_filter !== 'all') {
        $bills_query .= " AND ab.status = ?";
        $params[] = $status_filter;
    }
    
    if ($month_filter !== 'all') {
        $bills_query .= " AND ab.billing_month = ?";
        $params[] = $month_filter;
    }
    
    if ($year_filter !== 'all') {
        $bills_query .= " AND ab.billing_year = ?";
        $params[] = $year_filter;
    }
    
    if ($person_filter !== 'all') {
        if ($person_filter === 'employee') {
            $bills_query .= " AND ab.employee_id IS NOT NULL";
        } elseif ($person_filter === 'student') {
            $bills_query .= " AND ab.student_id IS NOT NULL";
        }
    }
    
    $bills_query .= " ORDER BY ab.created_at DESC";
    
    $stmt = $pdo->prepare($bills_query);
    $stmt->execute($params);
    $bills = $stmt->fetchAll();
    
    // Group bills by person for occupant-wise display
    $occupants = [];
    foreach ($bills as $bill) {
        $key = $bill['person_type'] . '_' . ($bill['employee_id'] ?? $bill['student_id']);
        if (!isset($occupants[$key])) {
            $occupants[$key] = [
                'person_name' => $bill['person_name'],
                'person_type' => $bill['person_type'],
                'person_id' => $bill['employee_id'] ?? $bill['student_id'],
                'bills' => [],
                'total_rooms' => 0,
                'total_amount' => 0,
                'latest_status' => 'pending',
                'latest_bill_id' => null,
                'latest_date' => null
            ];
        }
        $occupants[$key]['bills'][] = $bill;
        $occupants[$key]['total_rooms'] += $bill['item_count'] ?? 1;
        $occupants[$key]['total_amount'] += $bill['total_amount'];
        
        // Track latest bill
        if (!$occupants[$key]['latest_date'] || $bill['created_at'] > $occupants[$key]['latest_date']) {
            $occupants[$key]['latest_status'] = $bill['status'];
            $occupants[$key]['latest_bill_id'] = $bill['id'];
            $occupants[$key]['latest_date'] = $bill['created_at'];
        }
    }
    
    // Get billing statistics
    $stats_query = "
        SELECT 
            COUNT(*) as total_bills,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_bills,
            SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_bills,
            SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_bills,
            SUM(total_amount) as total_amount,
            SUM(CASE WHEN status = 'paid' THEN total_amount ELSE 0 END) as paid_amount,
            SUM(CASE WHEN status = 'pending' THEN total_amount ELSE 0 END) as pending_amount
        FROM accommodation_bills
        WHERE 1=1
    ";
    
    $stats_params = [];
    
    if ($month_filter !== 'all') {
        $stats_query .= " AND billing_month = ?";
        $stats_params[] = $month_filter;
    }
    
    if ($year_filter !== 'all') {
        $stats_query .= " AND billing_year = ?";
        $stats_params[] = $year_filter;
    }
    
    if ($status_filter !== 'all') {
        $stats_query .= " AND status = ?";
        $stats_params[] = $status_filter;
    }
    
    if ($person_filter !== 'all') {
        if ($person_filter === 'employee') {
            $stats_query .= " AND employee_id IS NOT NULL";
        } elseif ($person_filter === 'student') {
            $stats_query .= " AND student_id IS NOT NULL";
        }
    }
    
    $stats_stmt = $pdo->prepare($stats_query);
    $stats_stmt->execute($stats_params);
    $stats = $stats_stmt->fetch();
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $bills = [];
    $stats = ['total_bills' => 0, 'pending_bills' => 0, 'paid_bills' => 0, 'overdue_bills' => 0, 
              'total_amount' => 0, 'paid_amount' => 0, 'pending_amount' => 0];
}

// Set page title
$pageTitle = "Monthly Accommodation Billing - " . APP_NAME;
?>
                    <div class="page-header d-flex align-items-center justify-content-between">
                        <h3 class="fw-bold mb-3">Accommodation Monthly Billing</h3>
                        <div class="btn-group">
                            <button type="button" class="btn btn-primary" onclick="showGenerateModal()">
                                <i class="fas fa-file-invoice me-1"></i>Generate Bills
                            </button>
                            <a href="billing-history.php" class="btn btn-info">
                                <i class="fas fa-history me-1"></i>Billing History
                            </a>
                        </div>
                    </div>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Stats Cards -->
                    <div class="row mb-4">
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-file-invoice"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Total Bills</p>
                                                <h4 class="card-title"><?php echo $stats['total_bills'] ?? 0; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-warning bubble-shadow-small">
                                                <i class="fas fa-clock"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Pending Bills</p>
                                                <h4 class="card-title"><?php echo $stats['pending_bills'] ?? 0; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Paid Bills</p>
                                                <h4 class="card-title"><?php echo $stats['paid_bills'] ?? 0; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                                <i class="fas fa-rupee-sign"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Total Amount</p>
                                                <h4 class="card-title">Rs. <?php echo number_format($stats['total_amount'] ?? 0, 2); ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h4 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filters</h4>
                        </div>
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-2">
                                    <label for="month" class="form-label">Month</label>
                                    <select class="form-control" id="month" name="month">
                                        <option value="all">All Months</option>
                                        <?php for($m = 1; $m <= 12; $m++): ?>
                                            <option value="<?php echo $m; ?>" <?php echo ($m == $month_filter) ? 'selected' : ''; ?>>
                                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="year" class="form-label">Year</label>
                                    <select class="form-control" id="year" name="year">
                                        <option value="all">All Years</option>
                                        <?php 
                                        $currentYear = date('Y');
                                        for($y = $currentYear - 2; $y <= $currentYear + 1; $y++): ?>
                                            <option value="<?php echo $y; ?>" <?php echo ($y == $year_filter) ? 'selected' : ''; ?>>
                                                <?php echo $y; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="person_type" class="form-label">Person Type</label>
                                    <select class="form-control" id="person_type" name="person">
                                        <option value="all">All Types</option>
                                        <option value="employee" <?php echo ($person_filter === 'employee') ? 'selected' : ''; ?>>Employee</option>
                                        <option value="student" <?php echo ($person_filter === 'student') ? 'selected' : ''; ?>>Student</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-control" id="status" name="status">
                                        <option value="all">All Status</option>
                                        <option value="pending" <?php echo ($status_filter === 'pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="paid" <?php echo ($status_filter === 'paid') ? 'selected' : ''; ?>>Paid</option>
                                        <option value="overdue" <?php echo ($status_filter === 'overdue') ? 'selected' : ''; ?>>Overdue</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary form-control">
                                        <i class="fas fa-search me-1"></i>Apply Filters
                                    </button>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <a href="monthly-billing.php" class="btn btn-secondary form-control">
                                        <i class="fas fa-refresh me-1"></i>Reset
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    
                    <!-- Occupants Table -->
                    <div class="table-responsive">
                        <table class="table table-striped" id="occupantsTable">
                            <thead>
                                <tr>
                                    <th>Occupant Name</th>
                                    <th>Type</th>
                                    <th>Active Rooms</th>
                                    <th>Monthly Rate</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                        <?php foreach ($occupants as $occupant): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($occupant['person_name']); ?></strong><br>
                                                <small class="text-muted">ID: <?php echo htmlspecialchars($occupant['person_id']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?php echo $occupant['person_type'] === 'Employee' ? 'primary' : 'info'; ?>">
                                                    <?php echo $occupant['person_type']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary"><?php echo $occupant['total_rooms']; ?> room(s)</span>
                                            </td>
                                            <td>Rs. <?php echo number_format($occupant['total_amount'] / max(1, count($occupant['bills'])), 2); ?>/month</td>
                                            <td>
                                                <a href="occupantwisebill.php?person_type=<?php echo urlencode($occupant['person_type']); ?>&person_id=<?php echo urlencode($occupant['person_id']); ?>&person_name=<?php echo urlencode($occupant['person_name']); ?>" class="btn btn-info btn-sm">
                                                    <i class="fas fa-history me-1"></i>Billing History
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Generate Bills Modal -->
<?php if (checkUserPermission('accommodation.manage_billing')): ?>
<div class="modal fade" id="generateBillsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Generate Monthly Bills</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="generate_bills">
                    <div class="form-group">
                        <label for="billing_month">Billing Month:</label>
                        <select class="form-control" id="billing_month" name="billing_month" required>
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $i == date('n') ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="billing_year">Billing Year:</label>
                        <select class="form-control" id="billing_year" name="billing_year" required>
                            <?php for ($y = date('Y') - 1; $y <= date('Y') + 1; $y++): ?>
                            <option value="<?php echo $y; ?>" <?php echo $y == date('Y') ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="alert alert-info">
                        <strong>Note:</strong> This will generate consolidated bills for each person (employee/student) 
                        who had active accommodation bookings during the selected month. Each person will receive 
                        one bill with line items for all their room bookings.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Generate Bills</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Mark as Paid Modal -->
<div class="modal fade" id="markPaidModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" id="markPaidForm">
                <div class="modal-header">
                    <h5 class="modal-title">Mark Bill as Paid</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="mark_paid">
                    <input type="hidden" name="bill_id" id="paid_bill_id">
                    <div class="form-group">
                        <label for="payment_method">Payment Method:</label>
                        <select class="form-control" id="payment_method" name="payment_method" required>
                            <option value="">Select Payment Method</option>
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="card">Card Payment</option>
                            <option value="cheque">Cheque</option>
                            <option value="online">Online Payment</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="payment_reference">Payment Reference:</label>
                        <input type="text" class="form-control" id="payment_reference" name="payment_reference" 
                               placeholder="Transaction ID, Cheque Number, etc.">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Mark as Paid</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#occupantsTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[0, 'asc']], // Sort by occupant name
        columnDefs: [
            { orderable: false, targets: [4] } // Actions column not sortable
        ],
        language: {
            search: "Search occupants:",
            lengthMenu: "Show _MENU_ occupants per page",
            info: "Showing _START_ to _END_ of _TOTAL_ occupants"
        }
    });

    // Handle sidebar toggle for responsive layout
    $('.sidenav-toggler').on('click', function() {
        setTimeout(function() {
            $($.fn.dataTable.tables(true)).DataTable().columns.adjust().responsive.recalc();
        }, 300);
    });

    // Handle window resize
    $(window).resize(function() {
        $($.fn.dataTable.tables(true)).DataTable().columns.adjust();
    });
});

function markAsPaid(billId) {
    $('#paid_bill_id').val(billId);
    var markPaidModal = new bootstrap.Modal(document.getElementById('markPaidModal'));
    markPaidModal.show();
}

function viewBillDetails(billId) {
    // Create a simple popup to show bill details with line items
    $.ajax({
        url: 'ajax/get_bill_details.php',
        method: 'GET',
        data: { bill_id: billId },
        success: function(response) {
            const data = JSON.parse(response);
            if (data.success) {
                let itemsHtml = '<table class="table table-sm"><thead><tr><th>Room</th><th>Billing Period</th><th>Monthly Rate</th><th>Amount</th></tr></thead><tbody>';
                data.items.forEach(function(item) {
                    itemsHtml += `<tr>
                        <td>${item.room_name}</td>
                        <td>${item.billing_period || 'Monthly'}</td>
                        <td>Rs. ${parseFloat(item.monthly_rate || item.daily_rate || 0).toFixed(2)}/month</td>
                        <td>Rs. ${parseFloat(item.amount).toFixed(2)}</td>
                    </tr>`;
                });
                itemsHtml += '</tbody></table>';
                
                const bill = data.bill;
                const content = `
                    <div class="bill-details">
                        <h5>Bill Details</h5>
                        <p><strong>Bill Number:</strong> ${bill.bill_number}</p>
                        <p><strong>Person:</strong> ${bill.person_name}</p>
                        <p><strong>Period:</strong> ${bill.period}</p>
                        <p><strong>Status:</strong> ${bill.status}</p>
                        
                        <h6>Line Items:</h6>
                        ${itemsHtml}
                        
                        <div class="text-right mt-3">
                            <p><strong>Subtotal:</strong> Rs. ${parseFloat(bill.subtotal).toFixed(2)}</p>
                            <p><strong>Service Charges:</strong> Rs. ${parseFloat(bill.service_charges).toFixed(2)}</p>
                            <p><strong>Total Amount:</strong> Rs. ${parseFloat(bill.total_amount).toFixed(2)}</p>
                        </div>
                    </div>
                `;
                
                // Show in a modal or alert
                var modalHtml = `<div class="modal fade" id="billDetailsModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Bill Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">${content}</div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>`;
                
                // Remove existing modal if any
                $('#billDetailsModal').remove();
                
                // Add new modal to body
                $('body').append(modalHtml);
                
                // Show the modal
                var billModal = new bootstrap.Modal(document.getElementById('billDetailsModal'));
                billModal.show();
            } else {
                alert('Error loading bill details: ' + data.message);
            }
        },
        error: function() {
            alert('Error loading bill details');
        }
    });
}

function viewAllBills(personType, personId, personName) {
    // Navigate to the occupant-wise bill page
}
</script>

                </div>
            </div>
        </div>
    </div>

    <!-- Generate Bills Modal -->
    <div class="modal fade" id="generateBillsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Generate Monthly Bills</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="generateBillForm">
                    <input type="hidden" name="action" value="generate_bills">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="billing_month" class="form-label">Billing Month</label>
                            <select class="form-control" id="billing_month" name="billing_month" required>
                                <?php for($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?php echo $m; ?>" <?php echo ($m == date('n')) ? 'selected' : ''; ?>>
                                        <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="billing_year" class="form-label">Billing Year</label>
                            <select class="form-control" id="billing_year" name="billing_year" required>
                                <?php 
                                $currentYear = date('Y');
                                for($y = $currentYear - 1; $y <= $currentYear + 1; $y++): ?>
                                    <option value="<?php echo $y; ?>" <?php echo ($y == $currentYear) ? 'selected' : ''; ?>>
                                        <?php echo $y; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-cogs me-1"></i>Generate Bills
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>


function showGenerateModal() {
    var generateModal = new bootstrap.Modal(document.getElementById('generateBillsModal'));
    generateModal.show();
}

// Handle generate bills form submission
document.getElementById('generateBillForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        // Close modal
        var generateModal = bootstrap.Modal.getInstance(document.getElementById('generateBillsModal'));
        generateModal.hide();
        
        // Show success message and reload
        alert('Bills generated successfully!');
        location.reload();
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error generating bills. Please try again.');
    });
});
</script>
