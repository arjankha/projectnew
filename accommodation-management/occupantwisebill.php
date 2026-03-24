<?php
include '../includes/initial.php';

// Check user permission
if (!checkUserPermission('accommodation.view_billing')) {
    header("Location: ../auth/login.php");
    exit;
}

// Get parameters
$person_type = $_GET['person_type'] ?? '';
$person_id = $_GET['person_id'] ?? '';
$person_name = $_GET['person_name'] ?? '';

if (empty($person_type) || empty($person_id)) {
    header("Location: monthly-billing.php");
    exit;
}

// Get database connection
try {
    $pdo = getDatabaseConnection();
} catch (Exception $e) {
    $_SESSION['error_message'] = "Database connection failed: " . $e->getMessage();
    header("Location: monthly-billing.php");
    exit;
}

// Get all bills for this person
try {
    $id_column = ($person_type === 'Employee') ? 'employee_id' : 'student_id';
    
    $sql = "SELECT 
                b.id,
                b.bill_number,
                b.billing_month,
                b.billing_year,
                b.total_amount,
                b.due_date,
                b.status,
                b.created_at,
                b.payment_date,
                COUNT(bi.id) as item_count
            FROM accommodation_bills b
            LEFT JOIN accommodation_bill_items bi ON b.id = bi.bill_id
            WHERE b.$id_column = ?
            GROUP BY b.id, b.bill_number, b.billing_month, b.billing_year, b.total_amount, b.due_date, b.status, b.created_at, b.payment_date
            ORDER BY b.created_at DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$person_id]);
    $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get person details
    if ($person_type === 'Employee') {
        $person_sql = "SELECT CONCAT(first_name, ' ', IFNULL(CONCAT(middle_name, ' '), ''), last_name) as name, email as contact FROM employees WHERE id = ?";
    } else {
        $person_sql = "SELECT CONCAT(first_name, ' ', IFNULL(CONCAT(middle_name, ' '), ''), last_name) as name, email as contact FROM academic_students WHERE id = ?";
    }
    $person_stmt = $pdo->prepare($person_sql);
    $person_stmt->execute([$person_id]);
    $person_details = $person_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$person_details && !$person_name) {
        throw new Exception("Person not found");
    }
    
    $person_name = $person_name ?: $person_details['name'];
    $person_contact = $person_details['contact'] ?? 'N/A';
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error loading bills: " . $e->getMessage();
    header("Location: monthly-billing.php");
    exit;
}
?>

                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Occupant Bills</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="../index.php">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="index.php">Accommodation</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="monthly-billing.php">Monthly Billing</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Occupant Bills</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Occupant Information -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">Bills for <?php echo htmlspecialchars($person_name); ?></h4>
                                        <a href="monthly-billing.php" class="btn btn-secondary btn-sm ms-auto">
                                            <i class="fa fa-arrow-left"></i> Back to Billing
                                        </a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <!-- Occupant Details Card -->
                                    <div class="row mb-4">
                                        <div class="col-md-4">
                                            <div class="card card-stats card-round">
                                                <div class="card-body">
                                                    <div class="row align-items-center">
                                                        <div class="col-icon">
                                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                                <i class="fas fa-user"></i>
                                                            </div>
                                                        </div>
                                                        <div class="col col-stats ms-3 ms-sm-0">
                                                            <div class="numbers">
                                                                <p class="card-category">Occupant Details</p>
                                                                <h4 class="card-title"><?php echo htmlspecialchars($person_name); ?></h4>
                                                                <p class="mb-1"><strong>Type:</strong> <?php echo htmlspecialchars($person_type); ?></p>
                                                                <p class="mb-1"><strong>ID:</strong> <?php echo htmlspecialchars($person_id); ?></p>
                                                                <p class="mb-0"><strong>Contact:</strong> <?php echo htmlspecialchars($person_contact); ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="card card-stats card-round">
                                                <div class="card-body">
                                                    <div class="row align-items-center">
                                                        <div class="col-icon">
                                                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                                                <i class="fas fa-file-invoice"></i>
                                                            </div>
                                                        </div>
                                                        <div class="col col-stats ms-3 ms-sm-0">
                                                            <div class="numbers">
                                                                <p class="card-category">Total Bills</p>
                                                                <h4 class="card-title"><?php echo count($bills); ?></h4>
                                                                <?php
                                                                $total_amount = array_sum(array_column($bills, 'total_amount'));
                                                                $pending_bills = array_filter($bills, fn($b) => $b['status'] === 'pending');
                                                                ?>
                                                                <p class="mb-1"><strong>Total Amount:</strong> Rs. <?php echo number_format($total_amount, 2); ?></p>
                                                                <p class="mb-0"><strong>Pending:</strong> <?php echo count($pending_bills); ?> bills</p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="card card-stats card-round">
                                                <div class="card-body">
                                                    <div class="row align-items-center">
                                                        <div class="col-icon">
                                                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                                                <i class="fas fa-calendar"></i>
                                                            </div>
                                                        </div>
                                                        <div class="col col-stats ms-3 ms-sm-0">
                                                            <div class="numbers">
                                                                <p class="card-category">Billing Period</p>
                                                                <?php if (!empty($bills)): ?>
                                                                    <?php
                                                                    $first_bill = end($bills); // Oldest bill
                                                                    $latest_bill = reset($bills); // Newest bill
                                                                    ?>
                                                                    <h4 class="card-title">
                                                                        <?php echo date('M Y', mktime(0, 0, 0, $first_bill['billing_month'], 1, $first_bill['billing_year'])); ?>
                                                                    </h4>
                                                                    <p class="mb-1"><strong>Latest:</strong> <?php echo date('M Y', mktime(0, 0, 0, $latest_bill['billing_month'], 1, $latest_bill['billing_year'])); ?></p>
                                                                    <p class="mb-0"><strong>Duration:</strong> <?php echo count($bills); ?> month(s)</p>
                                                                <?php else: ?>
                                                                    <h4 class="card-title">No Bills</h4>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bills Table -->
                                    <div class="table-responsive">
                                        <table class="table table-striped" id="billsTable">
                                            <thead>
                                                <tr>
                                                    <th>Bill Number</th>
                                                    <th>Billing Period</th>
                                                    <th>Rooms</th>
                                                    <th>Amount</th>
                                                    <th>Due Date</th>
                                                    <th>Status</th>
                                                    <th>Created</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($bills as $bill): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($bill['bill_number']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <?php echo date('F Y', mktime(0, 0, 0, $bill['billing_month'], 1, $bill['billing_year'])); ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-secondary"><?php echo $bill['item_count']; ?> room(s)</span>
                                                    </td>
                                                    <td>
                                                        <strong>Rs. <?php echo number_format($bill['total_amount'], 2); ?></strong>
                                                    </td>
                                                    <td>
                                                        <?php echo date('M d, Y', strtotime($bill['due_date'])); ?>
                                                        <?php if ($bill['status'] === 'pending' && strtotime($bill['due_date']) < time()): ?>
                                                            <br><small class="text-danger"><i class="fas fa-exclamation-triangle"></i> Overdue</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $status_class = [
                                                            'pending' => 'warning',
                                                            'paid' => 'success',
                                                            'overdue' => 'danger',
                                                            'cancelled' => 'secondary'
                                                        ];
                                                        $display_status = $bill['status'];
                                                        if ($bill['status'] === 'pending' && strtotime($bill['due_date']) < time()) {
                                                            $display_status = 'overdue';
                                                        }
                                                        ?>
                                                        <span class="badge badge-<?php echo $status_class[$display_status] ?? 'secondary'; ?>">
                                                            <?php echo ucfirst($display_status); ?>
                                                        </span>
                                                        <?php if ($bill['status'] === 'paid' && !empty($bill['payment_date'])): ?>
                                                            <br><small class="text-muted">Paid: <?php echo date('M d, Y', strtotime($bill['payment_date'])); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php echo date('M d, Y', strtotime($bill['created_at'])); ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button type="button" class="btn btn-sm btn-info" onclick="viewBillDetails(<?php echo $bill['id']; ?>)" title="View Details">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <?php if (checkUserPermission('accommodation.manage_billing') && $bill['status'] === 'pending'): ?>
                                                            <button type="button" class="btn btn-sm btn-success" onclick="markAsPaid(<?php echo $bill['id']; ?>)" title="Mark as Paid">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            <?php endif; ?>
                                                            <button type="button" class="btn btn-sm btn-primary" onclick="printBill(<?php echo $bill['id']; ?>)" title="Print Bill">
                                                                <i class="fas fa-print"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                        
                                        <?php if (empty($bills)): ?>
                                        <div class="text-center py-4">
                                            <div class="empty-state">
                                                <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                                                <h5 class="text-muted">No bills found</h5>
                                                <p class="text-muted">This occupant doesn't have any bills yet.</p>
                                                <a href="monthly-billing.php" class="btn btn-primary">Back to Billing</a>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mark as Paid Modal -->
    <div class="modal fade" id="markPaidModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Mark Bill as Paid</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to mark this bill as paid?</p>
                    <form id="markPaidForm">
                        <input type="hidden" id="paid_bill_id" name="bill_id">
                        <div class="mb-3">
                            <label for="payment_date" class="form-label">Payment Date</label>
                            <input type="date" class="form-control" id="payment_date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="payment_notes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="payment_notes" name="notes" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" onclick="confirmMarkPaid()">Mark as Paid</button>
                </div>
            </div>
        </div>
    </div>

<script>
// Initialize DataTable
$(document).ready(function() {
    $('#billsTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[6, 'desc']], // Sort by created date descending
        columnDefs: [
            { targets: [7], orderable: false } // Actions column not sortable
        ]
    });
});

function viewBillDetails(billId) {
    // Reuse the viewBillDetails function from monthly-billing.php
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
                            <p><strong>Total Amount:</strong> Rs. ${parseFloat(bill.total_amount).toFixed(2)}</p>
                        </div>
                    </div>
                `;
                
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
                
                $('#billDetailsModal').remove();
                $('body').append(modalHtml);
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

function markAsPaid(billId) {
    $('#paid_bill_id').val(billId);
    var markPaidModal = new bootstrap.Modal(document.getElementById('markPaidModal'));
    markPaidModal.show();
}

function confirmMarkPaid() {
    const formData = new FormData(document.getElementById('markPaidForm'));
    
    $.ajax({
        url: 'ajax/update_bill_status.php',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            const data = JSON.parse(response);
            if (data.success) {
                alert('Bill marked as paid successfully');
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to update bill status'));
            }
        },
        error: function() {
            alert('Network error occurred');
        }
    });
}

function printBill(billId) {
    window.open('print_bill.php?bill_id=' + billId, '_blank');
}
</script>