<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission to approve bookings
if (!checkUserPermission('accommodation.approve_bookings')) {
    include '../403.php';
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

try {
    $pdo = getDatabaseConnection();
    
    // Handle approval/rejection actions
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        // Check permission for booking approval actions
        if (!checkUserPermission('accommodation.approve_bookings')) {
            $_SESSION['error_message'] = 'You do not have permission to approve/reject bookings.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
        
        if ($_POST['action'] === 'approve') {
            // Check room capacity before approval
            $booking_check = $pdo->prepare("SELECT room_id FROM accommodation_bookings WHERE id = ?");
            $booking_check->execute([$_POST['booking_id']]);
            $booking_data = $booking_check->fetch(PDO::FETCH_ASSOC);
            
            if ($booking_data) {
                $capacity_check = $pdo->prepare("
                    SELECT r.capacity, 
                           COALESCE(current_bookings.occupied_count, 0) as current_occupancy,
                           (r.capacity - COALESCE(current_bookings.occupied_count, 0)) as available_spots
                    FROM accommodation_rooms r
                    LEFT JOIN (
                        SELECT room_id, COUNT(*) as occupied_count
                        FROM accommodation_bookings 
                        WHERE booking_status IN ('approved', 'active') AND room_id = ?
                        GROUP BY room_id
                    ) current_bookings ON r.id = current_bookings.room_id
                    WHERE r.id = ?
                ");
                $capacity_check->execute([$booking_data['room_id'], $booking_data['room_id']]);
                $room_capacity = $capacity_check->fetch(PDO::FETCH_ASSOC);
                
                if (!$room_capacity || $room_capacity['available_spots'] <= 0) {
                    $_SESSION['error_message'] = 'Cannot approve booking: Room is at full capacity.';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit;
                }
            }
            
            // Approve booking and update room status based on capacity
            $pdo->beginTransaction();
            try {
                // Get room ID from booking
                $room_query = $pdo->prepare("SELECT room_id FROM accommodation_bookings WHERE id = ?");
                $room_query->execute([$_POST['booking_id']]);
                $room_id = $room_query->fetchColumn();
                
                // Update booking status to active (approved and occupied)
                $stmt = $pdo->prepare("
                    UPDATE accommodation_bookings 
                    SET booking_status = 'active',
                        approved_by = ?,
                        approved_date = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$_SESSION['user_id'], $_POST['booking_id']]);
                
                // Check if room is now at full capacity after this approval
                $capacity_check = $pdo->prepare("
                    SELECT 
                        r.capacity, 
                        COALESCE(current_bookings.occupied_count, 0) as current_occupancy,
                        (r.capacity - COALESCE(current_bookings.occupied_count, 0)) as remaining_spots
                    FROM accommodation_rooms r
                    LEFT JOIN (
                        SELECT room_id, COUNT(*) as occupied_count
                        FROM accommodation_bookings 
                        WHERE booking_status IN ('active', 'approved')
                        GROUP BY room_id
                    ) current_bookings ON r.id = current_bookings.room_id
                    WHERE r.id = ?
                ");
                $capacity_check->execute([$room_id]);
                $room_status_data = $capacity_check->fetch(PDO::FETCH_ASSOC);
                
                // Update room status based on occupancy
                if ($room_status_data['remaining_spots'] <= 0) {
                    // Room is at full capacity - mark as occupied
                    $pdo->prepare("UPDATE accommodation_rooms SET status = 'occupied' WHERE id = ?")
                        ->execute([$room_id]);
                    $status_message = 'Booking approved and room marked as fully occupied!';
                } else {
                    // Room still has available spots - keep as available
                    $pdo->prepare("UPDATE accommodation_rooms SET status = 'available' WHERE id = ?")
                        ->execute([$room_id]);
                    $status_message = 'Booking approved! Room still has ' . $room_status_data['remaining_spots'] . ' spot(s) available.';
                }
                
                $pdo->commit();
                $_SESSION['success_message'] = $status_message;
            } catch (Exception $e) {
                $pdo->rollback();
                $_SESSION['error_message'] = 'Error approving booking: ' . $e->getMessage();
            }
            
        } elseif ($_POST['action'] === 'reject') {
            $stmt = $pdo->prepare("
                UPDATE accommodation_bookings 
                SET booking_status = 'rejected',
                    approved_by = ?,
                    approved_date = NOW(),
                    rejection_reason = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $_POST['rejection_reason'], $_POST['booking_id']]);
            $_SESSION['success_message'] = 'Booking rejected successfully!';
            
        } elseif ($_POST['action'] === 'activate') {
            // Update booking status and room status
            $pdo->beginTransaction();
            try {
                // Get room ID from booking
                $room_query = $pdo->prepare("SELECT room_id FROM accommodation_bookings WHERE id = ?");
                $room_query->execute([$_POST['booking_id']]);
                $room_id = $room_query->fetchColumn();
                
                // Update booking status
                $stmt = $pdo->prepare("
                    UPDATE accommodation_bookings 
                    SET booking_status = 'active'
                    WHERE id = ?
                ");
                $stmt->execute([$_POST['booking_id']]);
                
                // Check if room should be marked as occupied
                $occupancy_check = $pdo->prepare("
                    SELECT COUNT(*) as active_bookings
                    FROM accommodation_bookings 
                    WHERE room_id = ? AND booking_status = 'active'
                ");
                $occupancy_check->execute([$room_id]);
                $active_count = $occupancy_check->fetchColumn();
                
                // Update room status if needed
                if ($active_count > 0) {
                    $pdo->prepare("UPDATE accommodation_rooms SET status = 'occupied' WHERE id = ?")
                        ->execute([$room_id]);
                }
                
                $pdo->commit();
                $_SESSION['success_message'] = 'Booking activated successfully!';
            } catch (Exception $e) {
                $pdo->rollback();
                $_SESSION['error_message'] = 'Error activating booking: ' . $e->getMessage();
            }
            
        } elseif ($_POST['action'] === 'complete') {
            // End booking and update room status based on remaining capacity
            $pdo->beginTransaction();
            try {
                // Get room ID from booking
                $room_query = $pdo->prepare("SELECT room_id FROM accommodation_bookings WHERE id = ?");
                $room_query->execute([$_POST['booking_id']]);
                $room_id = $room_query->fetchColumn();
                
                // Update booking status to completed
                $stmt = $pdo->prepare("
                    UPDATE accommodation_bookings 
                    SET booking_status = 'completed',
                        checkout_date = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$_POST['booking_id']]);
                
                // Check remaining capacity after this booking ends
                $capacity_check = $pdo->prepare("
                    SELECT 
                        r.capacity, 
                        COALESCE(current_bookings.active_count, 0) as current_occupancy,
                        (r.capacity - COALESCE(current_bookings.active_count, 0)) as available_spots
                    FROM accommodation_rooms r
                    LEFT JOIN (
                        SELECT room_id, COUNT(*) as active_count
                        FROM accommodation_bookings 
                        WHERE booking_status IN ('active', 'approved')
                        GROUP BY room_id
                    ) current_bookings ON r.id = current_bookings.room_id
                    WHERE r.id = ?
                ");
                $capacity_check->execute([$room_id]);
                $room_status_data = $capacity_check->fetch(PDO::FETCH_ASSOC);
                
                // Update room status based on remaining occupancy
                if ($room_status_data['current_occupancy'] <= 0) {
                    // No more active bookings - room is available
                    $pdo->prepare("UPDATE accommodation_rooms SET status = 'available' WHERE id = ?")
                        ->execute([$room_id]);
                    $status_message = 'Booking completed and room is now available!';
                } else {
                    // Still has active bookings but now has available spots
                    $pdo->prepare("UPDATE accommodation_rooms SET status = 'available' WHERE id = ?")
                        ->execute([$room_id]);
                    $status_message = 'Booking completed! Room now has ' . $room_status_data['available_spots'] . ' available spot(s).';
                }
                
                $pdo->commit();
                $_SESSION['success_message'] = $status_message;
            } catch (Exception $e) {
                $pdo->rollback();
                $_SESSION['error_message'] = 'Error completing booking: ' . $e->getMessage();
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    
    // Fetch all bookings with filters
    $status_filter = $_GET['status'] ?? 'pending';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    // Set default date range (last 30 days) if not specified and not pending
    if (empty($date_from) && empty($date_to) && $status_filter !== 'pending') {
        $date_from = date('Y-m-d', strtotime('-30 days'));
        $date_to = date('Y-m-d');
    }
    
    $query = "
        SELECT b.*, 
               r.room_number, 
               bl.name as building_name, f.floor_name, rt.name as type_name,
               CASE 
                   WHEN b.booking_type = 'employee' THEN u.full_name
                   WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', COALESCE(s.middle_name, ''), ' ', s.last_name)
                   WHEN b.booking_type = 'guest' THEN b.guest_name
               END as occupant_name,
               CASE 
                   WHEN b.booking_type = 'employee' THEN u.email
                   WHEN b.booking_type = 'student' THEN s.email
                   WHEN b.booking_type = 'guest' THEN CONCAT('Company: ', COALESCE(b.guest_company, 'N/A'))
               END as occupant_email,
               CASE 
                   WHEN b.booking_type = 'employee' THEN u.phone
                   WHEN b.booking_type = 'student' THEN s.phone
                   WHEN b.booking_type = 'guest' THEN b.guest_contact
               END as occupant_phone,
               creator.full_name as requested_by_name,
               approver.full_name as approved_by_name
        FROM accommodation_bookings b
        JOIN accommodation_rooms r ON b.room_id = r.id
        JOIN buildings bl ON r.building_id = bl.id
        JOIN floors f ON r.floor_id = f.id
        JOIN accommodation_categories rt ON r.category_id = rt.id
        LEFT JOIN employees u ON b.employee_id = u.id
        LEFT JOIN academic_students s ON b.student_id = s.id
        LEFT JOIN users creator ON b.created_by = creator.id
        LEFT JOIN users approver ON b.approved_by = approver.id
    ";
    
    // Build WHERE clause
    $where_conditions = [];
    $params = [];
    
    if ($status_filter !== 'all') {
        $where_conditions[] = "b.booking_status = :status";
        $params[':status'] = $status_filter;
    }
    
    if (!empty($date_from)) {
        $where_conditions[] = "DATE(b.created_at) >= :date_from";
        $params[':date_from'] = $date_from;
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "DATE(b.created_at) <= :date_to";
        $params[':date_to'] = $date_to;
    }
    
    if (!empty($where_conditions)) {
        $query .= " WHERE " . implode(" AND ", $where_conditions);
    }
    
    $query .= " ORDER BY b.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $bookings = $stmt->fetchAll();
    
    // Count bookings by status
    $status_counts = $pdo->query("
        SELECT booking_status, COUNT(*) as count
        FROM accommodation_bookings
        GROUP BY booking_status
    ")->fetchAll(PDO::FETCH_KEY_PAIR);
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
    $bookings = [];
    $status_counts = [];
}
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Booking Approval Management</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="<?php echo url('index.php'); ?>"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item">Accommodation</li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item">Booking Approval</li>
    </ul>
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

<!-- Status Overview Cards -->
<div class="row mb-4">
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
                            <p class="card-category">Pending</p>
                            <h4 class="card-title"><?= $status_counts['pending'] ?? 0 ?></h4>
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
                            <i class="fas fa-check"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Approved</p>
                            <h4 class="card-title"><?= $status_counts['approved'] ?? 0 ?></h4>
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
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Active</p>
                            <h4 class="card-title"><?= $status_counts['active'] ?? 0 ?></h4>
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
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-times"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Rejected</p>
                            <h4 class="card-title"><?= $status_counts['rejected'] ?? 0 ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bookings Table -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between">
                    <h4 class="card-title"><i class="fas fa-list-check me-2"></i>All Booking Requests</h4>
                    <div class="d-flex gap-2 align-items-center">
                        <div class="d-flex gap-2">
                            <input type="date" id="dateFrom" class="form-control form-control-sm" 
                                   value="<?= htmlspecialchars($date_from) ?>" placeholder="From Date" style="width: 140px;">
                            <input type="date" id="dateTo" class="form-control form-control-sm" 
                                   value="<?= htmlspecialchars($date_to) ?>" placeholder="To Date" style="width: 140px;">
                        </div>
                        <select id="statusFilter" class="form-select form-select-sm" style="width: 150px;">
                            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Status</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                        <button type="button" id="filterBtn" class="btn btn-primary btn-sm">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <button type="button" id="clearBtn" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-times"></i> Clear
                        </button>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($date_from) || !empty($date_to) || $status_filter !== 'pending'): ?>
            <div class="card-body border-bottom py-2">
                <div class="d-flex align-items-center text-muted small">
                    <i class="fas fa-info-circle me-1"></i>
                    <span>
                        Showing: <strong><?= ucfirst($status_filter) ?></strong> bookings
                        <?php if (!empty($date_from) || !empty($date_to)): ?>
                            from <strong><?= $date_from ?: 'beginning' ?></strong> 
                            to <strong><?= $date_to ?: 'now' ?></strong>
                        <?php endif; ?>
                        (<?= count($bookings) ?> results)
                    </span>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="card-body">
                <div class="table-responsive">
                    <table id="bookingsTable" class="display table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Type</th>
                                <th>Occupant Details</th>
                                <th>Room Details</th>
                                <th>Base Rate (NPR)</th>
                                <th>Duration</th>
                                <th>Requested By</th>
                                <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($bookings as $booking): ?>
                                                <tr>
                                                    <td><strong>#<?= $booking['id'] ?></strong></td>
                                                    <td><span class="badge bg-info"><?= ucfirst($booking['booking_type']) ?></span></td>
                                                    <td>
                                                        <strong><?= htmlspecialchars($booking['occupant_name']) ?></strong><br>
                                                        <small class="text-muted">
                                                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($booking['occupant_email']) ?><br>
                                                            <?php if ($booking['occupant_phone']): ?>
                                                                <i class="fas fa-phone"></i> <?= htmlspecialchars($booking['occupant_phone']) ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <strong><?= htmlspecialchars($booking['building_name']) ?></strong><br>
                                                        <small class="text-muted">
                                                            <?= htmlspecialchars($booking['floor_name']) ?> - 
                                                            Room <?= htmlspecialchars($booking['room_number']) ?><br>
                                                            Type: <?= htmlspecialchars($booking['type_name']) ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <strong>NPR <?= number_format($booking['base_rate'] ?? 0, 2) ?></strong>
                                                        <?php if ($booking['base_rate']): ?>
                                                            <br><small class="text-muted">Per booking</small>
                                                        <?php else: ?>
                                                            <br><small class="text-muted">Not set</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <strong>In:</strong> <?= date('M d, Y', strtotime($booking['check_in_date'])) ?><br>
                                                        <strong>Out:</strong> <?= $booking['check_out_date'] ? date('M d, Y', strtotime($booking['check_out_date'])) : '<em>Indefinite</em>' ?>
                                                    </td>
                                                    <td>
                                                        <?= htmlspecialchars($booking['requested_by_name']) ?><br>
                                                        <small class="text-muted"><?= date('M d, Y H:i', strtotime($booking['created_at'])) ?></small>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusColors = [
                                                            'pending' => 'warning',
                                                            'approved' => 'success',
                                                            'rejected' => 'danger',
                                                            'active' => 'primary',
                                                            'completed' => 'secondary',
                                                            'cancelled' => 'dark'
                                                        ];
                                                        $color = $statusColors[$booking['booking_status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?= $color ?>"><?= ucfirst($booking['booking_status']) ?></span>
                                                        <?php if ($booking['booking_status'] === 'approved' && $booking['approved_by_name']): ?>
                                                            <br><small class="text-muted">By: <?= htmlspecialchars($booking['approved_by_name']) ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm" role="group">
                                                            <?php if (checkUserPermission('accommodation.approve_bookings')): ?>
                                                                <?php if ($booking['booking_status'] === 'pending'): ?>
                                                                    <button type="button" class="btn btn-success btn-sm" onclick="approveBooking(<?= $booking['id'] ?>)" title="Approve & Occupy">
                                                                        <i class="fas fa-check"></i> Approve
                                                                    </button>
                                                                    <button type="button" class="btn btn-danger btn-sm" onclick="showRejectModal(<?= $booking['id'] ?>)" title="Reject">
                                                                        <i class="fas fa-times"></i> Reject
                                                                    </button>
                                                                <?php elseif ($booking['booking_status'] === 'active'): ?>
                                                                    <button type="button" class="btn btn-secondary btn-sm" onclick="completeBooking(<?= $booking['id'] ?>)" title="Complete">
                                                                        <i class="fas fa-check-double"></i> Complete
                                                                    </button>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                            <?php if (checkUserPermission('accommodation.view_bookings')): ?>
                                                            <button type="button" class="btn btn-info btn-sm" onclick="viewDetails(<?= $booking['id'] ?>)" title="View Details">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

<!-- Reject Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="booking_id" id="reject_booking_id">
                    <div class="modal-header">
                        <h5 class="modal-title">Reject Booking</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Reason for Rejection <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="rejection_reason" rows="4" required placeholder="Please provide a reason for rejection..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Reject Booking</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Hidden forms for actions -->
    <form id="approveForm" method="POST" action="" style="display: none;">
        <input type="hidden" name="action" value="approve">
        <input type="hidden" name="booking_id" id="approve_booking_id">
    </form>

    <form id="completeForm" method="POST" action="" style="display: none;">
        <input type="hidden" name="action" value="complete">
        <input type="hidden" name="booking_id" id="complete_booking_id">
    </form>

    <script>
    // Wait for jQuery to be loaded (footer.php handles core scripts)
    document.addEventListener('DOMContentLoaded', function() {
        var checkJQuery = setInterval(function() {
            if (typeof jQuery !== 'undefined') {
                clearInterval(checkJQuery);
                initBookingApproval();
            }
        }, 50);
    });
    
    function initBookingApproval() {
        var $ = jQuery;
        
        $('#bookingsTable').DataTable({
            order: [[0, 'desc']],
            pageLength: 25
        });

        // Handle filter button click
        $('#filterBtn').on('click', function() {
            applyFilters();
        });

        // Handle clear button click
        $('#clearBtn').on('click', function() {
            $('#dateFrom').val('');
            $('#dateTo').val('');
            $('#statusFilter').val('pending');
            applyFilters();
        });

        // Handle status filter change
        $('#statusFilter').on('change', function() {
            applyFilters();
        });

        // Handle Enter key in date fields
        $('#dateFrom, #dateTo').on('keypress', function(e) {
            if (e.which === 13) {
                applyFilters();
            }
        });
    }

    function applyFilters() {
        var $ = jQuery;
        const status = $('#statusFilter').val();
        const dateFrom = $('#dateFrom').val();
        const dateTo = $('#dateTo').val();
        
        let url = '?status=' + status;
        if (dateFrom) url += '&date_from=' + dateFrom;
        if (dateTo) url += '&date_to=' + dateTo;
        
        window.location.href = url;
    }

    function approveBooking(bookingId) {
        var $ = jQuery;
        if (confirm('Are you sure you want to approve this booking? The room will be automatically marked as occupied.')) {
            $('#approve_booking_id').val(bookingId);
            $('#approveForm').submit();
        }
    }

    function showRejectModal(bookingId) {
        var $ = jQuery;
        $('#reject_booking_id').val(bookingId);
        new bootstrap.Modal(document.getElementById('rejectModal')).show();
    }

    function completeBooking(bookingId) {
        var $ = jQuery;
        if (confirm('Are you sure you want to mark this booking as completed?')) {
            $('#complete_booking_id').val(bookingId);
            $('#completeForm').submit();
        }
    }

    function viewDetails(bookingId) {
        // Fetch booking details via AJAX and show in modal
        fetch('ajax/get_booking_details.php?id=' + bookingId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Create and show details modal
                    showBookingDetailsModal(data.booking);
                } else {
                    alert('Error loading booking details: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error loading booking details');
            });
    }
    
    function showBookingDetailsModal(booking) {
        const modal = new bootstrap.Modal(document.createElement('div'));
        // For now, show a simple alert with details
        let details = `Booking Details:\n`;
        details += `ID: ${booking.id}\n`;
        details += `Type: ${booking.booking_type}\n`;
        details += `Occupant: ${booking.occupant_name}\n`;
        details += `Room: ${booking.building_name} - ${booking.floor_name} - Room ${booking.room_number}\n`;
        details += `Status: ${booking.booking_status}\n`;
        details += `Check-in: ${booking.check_in_date}\n`;
        details += `Check-out: ${booking.check_out_date || 'Not specified'}\n`;
        if (booking.notes) details += `Notes: ${booking.notes}\n`;
        
        alert(details);
    }
    </script>
