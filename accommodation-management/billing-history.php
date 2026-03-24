<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Include permission check after config
require_once __DIR__ . '/../includes/permission_check.php';

// Check user permission
if (!checkUserPermission('accommodation.view_billing')) {
    header("Location: ../auth/login.php");
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get all bills with person details
    $sql = "SELECT 
                ab.*,
                CASE 
                    WHEN ab.employee_id IS NOT NULL THEN CONCAT(e.first_name, ' ', e.last_name)
                    WHEN ab.student_id IS NOT NULL THEN CONCAT(s.first_name, ' ', s.last_name)
                END as person_name,
                CASE 
                    WHEN ab.employee_id IS NOT NULL THEN 'Employee'
                    WHEN ab.student_id IS NOT NULL THEN 'Student'
                END as person_type,
                COUNT(abi.id) as item_count
            FROM accommodation_bills ab
            LEFT JOIN employees e ON ab.employee_id = e.id
            LEFT JOIN academic_students s ON ab.student_id = s.student_id
            LEFT JOIN accommodation_bill_items abi ON ab.id = abi.bill_id
            GROUP BY ab.id
            ORDER BY ab.created_at DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $bills = [];
}

// Set page title
$pageTitle = "Billing History - " . APP_NAME;
?>
                    <div class="page-header d-flex align-items-center justify-content-between">
                        <h3 class="fw-bold mb-3">All Billing History</h3>
                        <a href="monthly-billing.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Back to Billing
                        </a>
                    </div>

                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title mb-0"><i class="fas fa-history me-2"></i>All Generated Bills</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="billingHistoryTable" class="table table-bordered align-middle table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Bill Number</th>
                                            <th>Person</th>
                                            <th>Type</th>
                                            <th>Period</th>
                                            <th>Items</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Created Date</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bills as $bill): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($bill['bill_number']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($bill['person_name']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $bill['person_type'] === 'Employee' ? 'primary' : 'info'; ?>">
                                                    <?php echo $bill['person_type']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('F Y', mktime(0, 0, 0, $bill['billing_month'], 1, $bill['billing_year'])); ?></td>
                                            <td>
                                                <span class="badge badge-secondary"><?php echo $bill['item_count']; ?> room(s)</span>
                                            </td>
                                            <td><strong>Rs. <?php echo number_format($bill['total_amount'], 2); ?></strong></td>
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
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($bill['created_at'])); ?></td>
                                            <td>
                                                <a href="occupantwisebill.php?person_type=<?php echo urlencode($bill['person_type']); ?>&person_id=<?php echo urlencode($bill['employee_id'] ?? $bill['student_id']); ?>&person_name=<?php echo urlencode($bill['person_name']); ?>" class="btn btn-info btn-sm">
                                                    <i class="fas fa-user me-1"></i>View Person Bills
                                                </a>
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
                                        <p class="text-muted">No bills have been generated yet.</p>
                                        <a href="monthly-billing.php" class="btn btn-primary">Back to Billing</a>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

<script>
$(document).ready(function() {
    $('#billingHistoryTable').DataTable({
        responsive: true,
        pageLength: 50,
        order: [[7, 'desc']], // Sort by created date descending
        columnDefs: [
            { targets: [8], orderable: false } // Actions column not sortable
        ],
        language: {
            search: "Search bills:",
            lengthMenu: "Show _MENU_ bills per page",
            info: "Showing _START_ to _END_ of _TOTAL_ bills"
        }
    });
});
</script>