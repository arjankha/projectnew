<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Get logged-in user information
$logged_in_user = '';
if (isset($_SESSION['user_id'])) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        $logged_in_user = $user['username'] ?? 'Unknown User';
    } catch (Exception $e) {
        $logged_in_user = 'System User';
    }
} else {
    $logged_in_user = 'System User';
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Handle loan actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        if (isset($_POST['approve_loan'])) {
            $stmt = $pdo->prepare("
                UPDATE equipment_loans SET 
                    loan_status = 'approved', approved_by = ?, approved_date = NOW(),
                    notes = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $logged_in_user,
                $_POST['notes'],
                $_POST['loan_id']
            ]);
            $_SESSION['success_message'] = "Loan request approved successfully.";
        }
        
        if (isset($_POST['reject_loan'])) {
            $stmt = $pdo->prepare("
                UPDATE equipment_loans SET 
                    loan_status = 'rejected', approved_by = ?, approved_date = NOW(),
                    notes = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $logged_in_user,
                $_POST['notes'],
                $_POST['loan_id']
            ]);
            $_SESSION['success_message'] = "Loan request rejected.";
        }
        
        if (isset($_POST['mark_returned'])) {
            $stmt = $pdo->prepare("
                UPDATE equipment_loans SET 
                    loan_status = 'returned', actual_return_date = NOW(),
                    notes = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['notes'],
                $_POST['loan_id']
            ]);
            $_SESSION['success_message'] = "Equipment marked as returned.";
        }
        
        header('Location: loan.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = "Error processing loan: " . $e->getMessage();
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-d');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Get loan requests
try {
    $pdo = getDatabaseConnection();
    
    $where_conditions = ["DATE(timestamp) BETWEEN ? AND ?"];
    $params = [$date_from, $date_to];
    
    if ($status_filter) {
        $where_conditions[] = "loan_status = ?";
        $params[] = $status_filter;
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    $stmt = $pdo->prepare("
        SELECT * FROM equipment_loans 
        $where_clause
        ORDER BY 
            CASE loan_status
                WHEN 'requested' THEN 1
                WHEN 'approved' THEN 2
                WHEN 'returned' THEN 3
                WHEN 'rejected' THEN 4
            END,
            timestamp DESC
        LIMIT 100
    ");
    
    $stmt->execute($params);
    $loan_requests = $stmt->fetchAll();
    
    // Get total count
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM equipment_loans $where_clause");
    $count_stmt->execute($params);
    $total_loans = $count_stmt->fetch()['total'];
    
} catch (Exception $e) {
    $error_message = "Error loading loan requests: " . $e->getMessage();
    $loan_requests = [];
    $total_loans = 0;
}

// Page title for initial.php
$page_title = 'Loan Management';
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-handshake me-2 text-success"></i>Equipment Loan Management
        </h3>
        <h6 class="op-7 mb-2">Manage equipment loan requests and approvals</h6>
    </div>
</div>

<!-- Filters -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Date From</label>
                                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date To</label>
                                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-control" name="status">
                                        <option value="">All Status</option>
                                        <option value="requested" <?php echo $status_filter === 'requested' ? 'selected' : ''; ?>>Requested</option>
                                        <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                        <option value="returned" <?php echo $status_filter === 'returned' ? 'selected' : ''; ?>>Returned</option>
                                        <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-filter me-1"></i>Filter
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Quick Status Filter -->
                    <div class="mb-3">
                        <div class="btn-group">
                            <a href="?date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-outline-primary <?php echo empty($status_filter) ? 'active' : ''; ?>">All (<?php echo $total_loans; ?>)</a>
                            <a href="?status=requested&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-outline-warning <?php echo $status_filter === 'requested' ? 'active' : ''; ?>">Pending</a>
                            <a href="?status=approved&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-outline-success <?php echo $status_filter === 'approved' ? 'active' : ''; ?>">Approved</a>
                            <a href="?status=returned&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-outline-info <?php echo $status_filter === 'returned' ? 'active' : ''; ?>">Returned</a>
                        </div>
                    </div>

                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Results Info -->
                    <div class="mb-3">
                        <small class="text-muted">
                            Showing <?php echo count($loan_requests); ?> of <?php echo $total_loans; ?> loan requests 
                            <?php if ($total_loans > 100): ?>
                            (limited to 100 results - use filters to narrow down)
                            <?php endif; ?>
                        </small>
                    </div>

                    <!-- Loan Requests List -->
                    <div class="row">
                        <?php if (empty($loan_requests)): ?>
                        <div class="col-12">
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle me-2"></i>
                                No loan requests found for the selected criteria.
                            </div>
                        </div>
                        <?php else: ?>
                        <?php foreach ($loan_requests as $loan): ?>
                        <div class="col-md-6 col-xl-4 mb-4">
                            <div class="card h-100 border-left-<?php 
                                echo match($loan['loan_status']) {
                                    'requested' => 'warning',
                                    'approved' => 'success',
                                    'returned' => 'info',
                                    'rejected' => 'danger',
                                    default => 'secondary'
                                };
                            ?> shadow-sm">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="card-title mb-0"><?php echo htmlspecialchars($loan['loan_number']); ?></h6>
                                        <span class="badge bg-<?php 
                                            echo match($loan['loan_status']) {
                                                'requested' => 'warning',
                                                'approved' => 'success',
                                                'returned' => 'info',
                                                'rejected' => 'danger',
                                                default => 'secondary'
                                            };
                                        ?>">
                                            <?php echo ucfirst($loan['loan_status']); ?>
                                        </span>
                                    </div>
                                    
                                    <!-- Equipment Details -->
                                    <div class="equipment-details mb-3 p-2 bg-light rounded">
                                        <h6 class="mb-2 text-primary">
                                            <i class="fas fa-stethoscope me-1"></i>Equipment Information
                                        </h6>
                                        <div class="row">
                                            <div class="col-12 mb-1">
                                                <strong><?php echo htmlspecialchars($loan['equipment_name']); ?></strong>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-barcode me-1"></i>
                                                    ID: <?php echo htmlspecialchars($loan['equipment_id']); ?>
                                                </small>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-building me-1"></i>
                                                    From: <?php echo htmlspecialchars($loan['department']); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Loan Details -->
                                    <div class="loan-details mb-3">
                                        <h6 class="mb-2 text-info">
                                            <i class="fas fa-exchange-alt me-1"></i>Loan Information
                                        </h6>
                                        
                                        <div class="mb-2">
                                            <small class="text-muted d-block">
                                                <i class="fas fa-user me-1"></i>
                                                <strong>Requested by:</strong> <?php echo htmlspecialchars($loan['requested_by']); ?>
                                            </small>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <small class="text-muted d-block">
                                                <i class="fas fa-user-plus me-1"></i>
                                                <strong>Loan by:</strong> <?php echo htmlspecialchars($loan['loan_by']); ?>
                                            </small>
                                        </div>
                                        
                                        <div class="mb-2 p-2 bg-warning bg-opacity-10 rounded">
                                            <small class="text-dark d-block">
                                                <i class="fas fa-arrow-right me-1 text-success"></i>
                                                <strong>Loan to Person:</strong> <?php echo htmlspecialchars($loan['loan_to_person']); ?>
                                            </small>
                                            <small class="text-dark d-block mt-1">
                                                <i class="fas fa-building me-1 text-success"></i>
                                                <strong>Loan to Department:</strong> <?php echo htmlspecialchars($loan['loan_to_department']); ?>
                                            </small>
                                        </div>
                                    </div>
                                    
                                    <!-- Timeline Information -->
                                    <div class="timeline-info mb-3">
                                        <h6 class="mb-2 text-secondary">
                                            <i class="fas fa-clock me-1"></i>Timeline
                                        </h6>
                                        
                                        <div class="mb-2">
                                            <small class="text-muted d-block">
                                                <i class="fas fa-plus-circle me-1 text-warning"></i>
                                                <strong>Requested:</strong> <?php echo date('M d, Y H:i', strtotime($loan['timestamp'] ?? $loan['created_at'])); ?>
                                            </small>
                                        </div>
                                        
                                        <?php if ($loan['expected_return_date']): ?>
                                        <div class="mb-2">
                                            <small class="text-muted d-block">
                                                <i class="fas fa-calendar-alt me-1 text-info"></i>
                                                <strong>Expected Return:</strong> <?php echo date('M d, Y', strtotime($loan['expected_return_date'])); ?>
                                                <?php 
                                                $days_until_return = floor((strtotime($loan['expected_return_date']) - time()) / (60 * 60 * 24));
                                                if ($loan['loan_status'] === 'approved' || $loan['loan_status'] === 'requested') {
                                                    if ($days_until_return < 0) {
                                                        echo '<span class="badge bg-danger ms-1">Overdue by ' . abs($days_until_return) . ' days</span>';
                                                    } elseif ($days_until_return <= 3) {
                                                        echo '<span class="badge bg-warning ms-1">Due in ' . $days_until_return . ' days</span>';
                                                    } else {
                                                        echo '<span class="badge bg-success ms-1">' . $days_until_return . ' days remaining</span>';
                                                    }
                                                }
                                                ?>
                                            </small>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($loan['approved_date']): ?>
                                        <div class="mb-2">
                                            <small class="text-muted d-block">
                                                <i class="fas fa-check-circle me-1 text-success"></i>
                                                <strong><?php echo ucfirst($loan['loan_status']); ?> Date:</strong> <?php echo date('M d, Y H:i', strtotime($loan['approved_date'])); ?>
                                            </small>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($loan['actual_return_date']): ?>
                                        <div class="mb-2">
                                            <small class="text-muted d-block">
                                                <i class="fas fa-undo me-1 text-primary"></i>
                                                <strong>Actual Return:</strong> <?php echo date('M d, Y H:i', strtotime($loan['actual_return_date'])); ?>
                                            </small>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Purpose -->
                                    <div class="purpose-info mb-3">
                                        <h6 class="mb-2 text-success">
                                            <i class="fas fa-comment-alt me-1"></i>Purpose of Loan
                                        </h6>
                                        <div class="p-2 bg-light rounded">
                                            <small class="text-dark">
                                                <?php echo nl2br(htmlspecialchars($loan['purpose_of_loan'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    
                                    <!-- Admin Notes -->
                                    <?php if (!empty($loan['notes'])): ?>
                                    <div class="notes-info mb-3">
                                        <h6 class="mb-2 text-danger">
                                            <i class="fas fa-sticky-note me-1"></i>Admin Notes
                                        </h6>
                                        <div class="p-2 bg-light rounded">
                                            <small class="text-dark">
                                                <?php echo nl2br(htmlspecialchars($loan['notes'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <!-- Approval Information -->
                                    <?php if ($loan['approved_by']): ?>
                                    <div class="approval-info mb-3">
                                        <h6 class="mb-2 text-<?php echo $loan['loan_status'] === 'approved' ? 'success' : 'danger'; ?>">
                                            <i class="fas fa-user-check me-1"></i>Approval Information
                                        </h6>
                                        <div class="p-2 bg-<?php echo $loan['loan_status'] === 'approved' ? 'success' : 'danger'; ?> bg-opacity-10 rounded">
                                            <small class="text-dark d-block">
                                                <strong>Status:</strong> 
                                                <span class="badge bg-<?php echo $loan['loan_status'] === 'approved' ? 'success' : 'danger'; ?>">
                                                    <?php echo ucfirst($loan['loan_status']); ?>
                                                </span>
                                            </small>
                                            <small class="text-dark d-block mt-1">
                                                <strong><?php echo $loan['loan_status'] === 'approved' ? 'Approved' : 'Rejected'; ?> by:</strong> 
                                                <?php echo htmlspecialchars($loan['approved_by']); ?>
                                            </small>
                                            <?php if ($loan['approved_date']): ?>
                                            <small class="text-dark d-block mt-1">
                                                <strong>Date:</strong> <?php echo date('M d, Y H:i', strtotime($loan['approved_date'])); ?>
                                            </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <!-- Action Buttons -->
                                    <div class="mt-auto pt-2">
                                        <?php if ($loan['loan_status'] === 'requested'): ?>
                                        <div class="d-grid gap-2">
                                            <button class="btn btn-success btn-sm" onclick="openActionModal(<?php echo htmlspecialchars(json_encode($loan)); ?>, 'approve')">
                                                <i class="fas fa-check me-1"></i>Approve Loan
                                            </button>
                                            <button class="btn btn-danger btn-sm" onclick="openActionModal(<?php echo htmlspecialchars(json_encode($loan)); ?>, 'reject')">
                                                <i class="fas fa-times me-1"></i>Reject Loan
                                            </button>
                                        </div>
                                        <?php elseif ($loan['loan_status'] === 'approved'): ?>
                                        <div class="d-grid">
                                            <button class="btn btn-info btn-sm" onclick="openActionModal(<?php echo htmlspecialchars(json_encode($loan)); ?>, 'return')">
                                                <i class="fas fa-undo me-1"></i>Mark as Returned
                                            </button>
                                        </div>
                                        <?php else: ?>
                                        <div class="text-center">
                                            <span class="badge bg-<?php 
                                                echo match($loan['loan_status']) {
                                                    'returned' => 'info',
                                                    'rejected' => 'danger',
                                                    default => 'secondary'
                                                };
                                            ?> p-2">
                                                <i class="fas fa-<?php 
                                                    echo match($loan['loan_status']) {
                                                        'returned' => 'check-circle',
                                                        'rejected' => 'times-circle',
                                                        default => 'circle'
                                                    };
                                                ?> me-1"></i>
                                                <?php echo ucfirst($loan['loan_status']); ?>
                                            </span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

<!-- Action Modal -->
<div class="modal fade" id="actionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="actionModalTitle">Loan Action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="actionForm">
                <div class="modal-body">
                    <input type="hidden" name="loan_id" id="loan_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="3" placeholder="Additional notes or comments"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="actionButton">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openActionModal(loan, action) {
        $('#loan_id').val(loan.id);
        
        // Clear previous form data
        $('#actionForm')[0].reset();
        $('#loan_id').val(loan.id);
        
        if (action === 'approve') {
            $('#actionModalTitle').text('Approve Loan Request');
            $('#actionButton').removeClass().addClass('btn btn-success').text('Approve').attr('name', 'approve_loan');
        } else if (action === 'reject') {
            $('#actionModalTitle').text('Reject Loan Request');
            $('#actionButton').removeClass().addClass('btn btn-danger').text('Reject').attr('name', 'reject_loan');
        } else if (action === 'return') {
            $('#actionModalTitle').text('Mark Equipment as Returned');
            $('#actionButton').removeClass().addClass('btn btn-info').text('Mark Returned').attr('name', 'mark_returned');
        }
        
        $('#actionModal').modal('show');
    }
</script>