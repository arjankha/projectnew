<?php
/**
 * Room-wise Occupancy History
 * Complete history of who stayed in each room with duration and billing details
 */
include '../includes/initial.php';

// Check permission to view occupancy
if (!checkUserPermission('accommodation.view_occupancy')) {
    include '../403.php';
    exit;
}

$error_message = '';
$rooms = [];
$buildings = [];
$history = [];
$stats = [
    'total_bookings' => 0,
    'completed' => 0,
    'cancelled' => 0,
    'active' => 0,
    'total_billed' => 0,
    'total_collected' => 0
];

try {
    $pdo = getDatabaseConnection();
    
    // Get filter values
    $filter_building = $_GET['building'] ?? '';
    $filter_room = $_GET['room'] ?? '';
    $filter_status = $_GET['status'] ?? '';
    $filter_type = $_GET['type'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    $search = $_GET['search'] ?? '';
    
    // Fetch buildings for filter
    $buildings = $pdo->query("
        SELECT DISTINCT b.id, b.name 
        FROM buildings b
        INNER JOIN accommodation_rooms r ON b.id = r.building_id
        WHERE r.is_active = 1
        ORDER BY b.name
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch rooms for filter
    $roomsQuery = "
        SELECT r.id, r.room_number, bld.name as building_name
        FROM accommodation_rooms r
        LEFT JOIN buildings bld ON r.building_id = bld.id
        WHERE r.is_active = 1
    ";
    if ($filter_building) {
        $roomsQuery .= " AND r.building_id = " . intval($filter_building);
    }
    $roomsQuery .= " ORDER BY bld.name, r.room_number";
    $rooms = $pdo->query($roomsQuery)->fetchAll(PDO::FETCH_ASSOC);
    
    // Main query to get room-wise booking history with billing info
    $query = "
        SELECT 
            b.id as booking_id,
            b.booking_type,
            b.check_in_date,
            b.check_out_date,
            b.booking_status,
            b.base_rate,
            b.notes,
            b.created_at as booking_created,
            b.employee_id,
            b.student_id,
            b.guest_name,
            b.guest_contact,
            r.id as room_id,
            r.room_number,
            r.capacity,
            bld.name as building_name,
            f.floor_name,
            c.name as category_name,
            c.base_rate as category_rate,
            CASE 
                WHEN b.booking_type = 'employee' THEN e.full_name
                WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', COALESCE(s.last_name, ''))
                WHEN b.booking_type = 'guest' THEN b.guest_name
            END as occupant_name,
            CASE 
                WHEN b.booking_type = 'employee' THEN e.phone
                WHEN b.booking_type = 'guest' THEN b.guest_contact
            END as occupant_phone,
            CASE 
                WHEN b.booking_type = 'employee' THEN e.email
            END as occupant_email,
            CASE 
                WHEN b.check_out_date IS NOT NULL THEN DATEDIFF(b.check_out_date, b.check_in_date)
                WHEN b.booking_status = 'active' THEN DATEDIFF(CURDATE(), b.check_in_date)
                ELSE DATEDIFF(CURDATE(), b.check_in_date)
            END as duration_days,
            creator.name as created_by_name,
            approver.name as approved_by_name,
            b.approved_date
        FROM accommodation_bookings b
        INNER JOIN accommodation_rooms r ON b.room_id = r.id
        LEFT JOIN buildings bld ON r.building_id = bld.id
        LEFT JOIN floors f ON r.floor_id = f.id
        LEFT JOIN accommodation_categories c ON r.category_id = c.id
        LEFT JOIN employees e ON b.booking_type = 'employee' AND b.employee_id = e.id
        LEFT JOIN academic_students s ON b.booking_type = 'student' AND b.student_id = s.id
        LEFT JOIN users creator ON b.created_by = creator.id
        LEFT JOIN users approver ON b.approved_by = approver.id
        WHERE r.is_active = 1
    ";
    
    $params = [];
    
    if ($filter_building) {
        $query .= " AND r.building_id = ?";
        $params[] = $filter_building;
    }
    
    if ($filter_room) {
        $query .= " AND r.id = ?";
        $params[] = $filter_room;
    }
    
    if ($filter_status) {
        $query .= " AND b.booking_status = ?";
        $params[] = $filter_status;
    }
    
    if ($filter_type) {
        $query .= " AND b.booking_type = ?";
        $params[] = $filter_type;
    }
    
    if ($date_from) {
        $query .= " AND b.check_in_date >= ?";
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $query .= " AND (b.check_out_date <= ? OR (b.check_out_date IS NULL AND b.check_in_date <= ?))";
        $params[] = $date_to;
        $params[] = $date_to;
    }
    
    if ($search) {
        $query .= " AND (
            e.full_name LIKE ? OR 
            CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR 
            b.guest_name LIKE ? OR 
            r.room_number LIKE ?
        )";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $query .= " ORDER BY r.room_number, b.check_in_date DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch billing info for each booking
    foreach ($history as &$booking) {
        // Get billing summary for this booking
        $billQuery = "
            SELECT 
                ab.id as bill_id,
                ab.bill_number,
                ab.total_amount,
                ab.status as bill_status,
                ab.billing_month,
                ab.billing_year,
                abi.amount as item_amount
            FROM accommodation_bills ab
            JOIN accommodation_bill_items abi ON ab.id = abi.bill_id
            WHERE abi.booking_id = ?
            ORDER BY ab.billing_year DESC, ab.billing_month DESC
        ";
        $billStmt = $pdo->prepare($billQuery);
        $billStmt->execute([$booking['booking_id']]);
        $booking['bills'] = $billStmt->fetchAll(PDO::FETCH_ASSOC);
        
        $booking['total_billed'] = 0;
        $booking['total_paid'] = 0;
        foreach ($booking['bills'] as $bill) {
            $booking['total_billed'] += floatval($bill['item_amount']);
            if ($bill['bill_status'] === 'paid') {
                $booking['total_paid'] += floatval($bill['item_amount']);
            }
        }
    }
    unset($booking);
    
    // Calculate statistics
    $statsQuery = $pdo->query("
        SELECT 
            COUNT(*) as total_bookings,
            SUM(CASE WHEN booking_status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
            SUM(CASE WHEN booking_status = 'active' THEN 1 ELSE 0 END) as active
        FROM accommodation_bookings
    ");
    $stats = $statsQuery->fetch(PDO::FETCH_ASSOC) ?: $stats;
    
    // Get total billing
    $billingStats = $pdo->query("
        SELECT 
            COALESCE(SUM(total_amount), 0) as total_billed,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN total_amount ELSE 0 END), 0) as total_collected
        FROM accommodation_bills
    ")->fetch(PDO::FETCH_ASSOC);
    $stats['total_billed'] = $billingStats['total_billed'];
    $stats['total_collected'] = $billingStats['total_collected'];
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
}

$pageTitle = "Room Occupancy History";
?>

<style>
    .stat-card {
        border-radius: 10px;
        transition: transform 0.3s ease;
    }
    .stat-card:hover {
        transform: translateY(-5px);
    }
    .stat-card.bg-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important; }
    .stat-card.bg-success { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%) !important; }
    .stat-card.bg-info { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%) !important; }
    .stat-card.bg-warning { background: linear-gradient(135deg, #f5af19 0%, #f12711 100%) !important; }
    .stat-card.bg-secondary { background: linear-gradient(135deg, #757F9A 0%, #D7DDE8 100%) !important; }
    
    .badge-employee { background-color: #17a2b8; }
    .badge-student { background-color: #28a745; }
    .badge-guest { background-color: #ffc107; color: #212529; }
    
    .status-active { background-color: #28a745; }
    .status-completed { background-color: #6c757d; }
    .status-cancelled { background-color: #dc3545; }
    .status-pending { background-color: #ffc107; color: #212529; }
    .status-approved { background-color: #007bff; }
    
    .room-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 8px 15px;
        border-radius: 8px;
        margin-bottom: 10px;
    }
    
    .billing-badge {
        font-size: 0.75rem;
        padding: 3px 8px;
    }
    
    .history-row {
        border-left: 4px solid #e0e0e0;
        transition: all 0.3s ease;
    }
    .history-row:hover {
        border-left-color: #667eea;
        background-color: #f8f9fa;
    }
    .history-row.status-row-active { border-left-color: #28a745; }
    .history-row.status-row-completed { border-left-color: #6c757d; }
    .history-row.status-row-cancelled { border-left-color: #dc3545; }
    
    .bill-item {
        background: #f8f9fa;
        border-radius: 4px;
        padding: 5px 10px;
        margin: 2px 0;
        font-size: 0.85rem;
    }
    .bill-item.paid { border-left: 3px solid #28a745; }
    .bill-item.pending { border-left: 3px solid #ffc107; }
    
    .duration-badge {
        font-size: 0.8rem;
    }
    
    @media print {
        .no-print { display: none !important; }
        .card { border: 1px solid #dee2e6 !important; }
    }
</style>

<div class="page-header">
    <h3 class="fw-bold mb-3">Room Occupancy History</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home">
            <a href="<?php echo url('index.php'); ?>"><i class="icon-home"></i></a>
        </li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="index.php">Accommodation</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item">Room History</li>
    </ul>
</div>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($error_message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="card stat-card bg-primary text-white">
            <div class="card-body text-center py-3">
                <i class="fas fa-history fa-2x mb-2"></i>
                <h3 class="mb-0"><?= number_format($stats['total_bookings']) ?></h3>
                <small>Total Bookings</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="card stat-card bg-success text-white">
            <div class="card-body text-center py-3">
                <i class="fas fa-user-check fa-2x mb-2"></i>
                <h3 class="mb-0"><?= number_format($stats['active']) ?></h3>
                <small>Active</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="card stat-card bg-secondary text-white">
            <div class="card-body text-center py-3">
                <i class="fas fa-check-circle fa-2x mb-2"></i>
                <h3 class="mb-0"><?= number_format($stats['completed']) ?></h3>
                <small>Completed</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="card stat-card bg-warning text-white">
            <div class="card-body text-center py-3">
                <i class="fas fa-times-circle fa-2x mb-2"></i>
                <h3 class="mb-0"><?= number_format($stats['cancelled']) ?></h3>
                <small>Cancelled</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="card stat-card bg-info text-white">
            <div class="card-body text-center py-3">
                <i class="fas fa-file-invoice-dollar fa-2x mb-2"></i>
                <h3 class="mb-0">Rs.<?= number_format($stats['total_billed']) ?></h3>
                <small>Total Billed</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-6 mb-3">
        <div class="card stat-card bg-success text-white">
            <div class="card-body text-center py-3">
                <i class="fas fa-money-bill-wave fa-2x mb-2"></i>
                <h3 class="mb-0">Rs.<?= number_format($stats['total_collected']) ?></h3>
                <small>Collected</small>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4 no-print">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filter History</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">Building</label>
                <select name="building" class="form-select" id="buildingFilter" onchange="updateRoomFilter()">
                    <option value="">All Buildings</option>
                    <?php foreach ($buildings as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= $filter_building == $b['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Room</label>
                <select name="room" class="form-select" id="roomFilter">
                    <option value="">All Rooms</option>
                    <?php foreach ($rooms as $room): ?>
                    <option value="<?= $room['id'] ?>" <?= $filter_room == $room['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($room['room_number']) ?> (<?= htmlspecialchars($room['building_name']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?= $filter_status == 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="completed" <?= $filter_status == 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $filter_status == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    <option value="pending" <?= $filter_status == 'pending' ? 'selected' : '' ?>>Pending</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Occupant Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="employee" <?= $filter_type == 'employee' ? 'selected' : '' ?>>Employee</option>
                    <option value="student" <?= $filter_type == 'student' ? 'selected' : '' ?>>Student</option>
                    <option value="guest" <?= $filter_type == 'guest' ? 'selected' : '' ?>>Guest</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Date From</label>
                <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($date_from) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Date To</label>
                <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($date_to) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Name, Room Number..." 
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2"><i class="fas fa-search"></i> Filter</button>
                <a href="room-history.php" class="btn btn-secondary"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- History Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0"><i class="fas fa-history me-2"></i>Occupancy History (<?= count($history) ?> records)</h5>
        <div class="no-print">
            <button class="btn btn-sm btn-outline-success" onclick="exportToExcel()">
                <i class="fas fa-file-excel me-1"></i>Export Excel
            </button>
            <button class="btn btn-sm btn-outline-danger" onclick="exportToPDF()">
                <i class="fas fa-file-pdf me-1"></i>Export PDF
            </button>
            <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="fas fa-print me-1"></i>Print
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($history)): ?>
        <div class="text-center py-5">
            <i class="fas fa-history fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No History Found</h5>
            <p class="text-muted">No booking records match your filters.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table id="historyTable" class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Room</th>
                        <th>Building / Floor</th>
                        <th>Occupant</th>
                        <th>Type</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Billing</th>
                        <th class="no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                    <tr class="history-row status-row-<?= $h['booking_status'] ?>">
                        <td>
                            <strong class="text-primary"><?= htmlspecialchars($h['room_number']) ?></strong>
                            <br><small class="text-muted"><?= htmlspecialchars($h['category_name'] ?? 'N/A') ?></small>
                        </td>
                        <td>
                            <?= htmlspecialchars($h['building_name']) ?>
                            <br><small class="text-muted"><?= htmlspecialchars($h['floor_name']) ?></small>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($h['occupant_name'] ?: 'N/A') ?></strong>
                            <?php if ($h['occupant_phone']): ?>
                            <br><small class="text-muted"><i class="fas fa-phone me-1"></i><?= htmlspecialchars($h['occupant_phone']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?= $h['booking_type'] ?>">
                                <?= ucfirst($h['booking_type']) ?>
                            </span>
                        </td>
                        <td>
                            <?= date('M d, Y', strtotime($h['check_in_date'])) ?>
                        </td>
                        <td>
                            <?php if ($h['check_out_date']): ?>
                                <?= date('M d, Y', strtotime($h['check_out_date'])) ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-info duration-badge">
                                <?= $h['duration_days'] ?> day<?= $h['duration_days'] != 1 ? 's' : '' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge status-<?= $h['booking_status'] ?>">
                                <?= ucfirst($h['booking_status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($h['bills'])): ?>
                                <div class="d-flex flex-column gap-1">
                                    <?php foreach ($h['bills'] as $bill): ?>
                                    <div class="bill-item <?= $bill['bill_status'] ?>">
                                        <small>
                                            <?= date('M Y', mktime(0, 0, 0, $bill['billing_month'], 1, $bill['billing_year'])) ?>: 
                                            <strong>Rs.<?= number_format($bill['item_amount'], 2) ?></strong>
                                            <span class="badge billing-badge <?= $bill['bill_status'] == 'paid' ? 'bg-success' : 'bg-warning' ?>">
                                                <?= ucfirst($bill['bill_status']) ?>
                                            </span>
                                        </small>
                                    </div>
                                    <?php endforeach; ?>
                                    <small class="text-muted mt-1">
                                        Total: Rs.<?= number_format($h['total_billed'], 2) ?>
                                        <?php if ($h['total_paid'] < $h['total_billed']): ?>
                                        | <span class="text-danger">Due: Rs.<?= number_format($h['total_billed'] - $h['total_paid'], 2) ?></span>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            <?php else: ?>
                                <span class="text-muted">No bills</span>
                                <?php 
                                // Calculate estimated amount based on duration and rate
                                $rate = $h['base_rate'] ?: ($h['category_rate'] ?: 0);
                                if ($rate > 0 && $h['duration_days'] > 0): 
                                    $estimated = $rate; // Monthly rate
                                ?>
                                <br><small class="text-info">Rate: Rs.<?= number_format($rate, 2) ?>/mo</small>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="no-print">
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" onclick="viewDetails(<?= $h['booking_id'] ?>)" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if (checkUserPermission('accommodation.view_billing') && !empty($h['bills'])): ?>
                                <button class="btn btn-outline-info" onclick="viewBillingDetails(<?= $h['booking_id'] ?>)" title="Billing Details">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Booking Details Modal -->
<div class="modal fade" id="detailsModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-info-circle me-2"></i>Booking Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Loading...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Billing Details Modal -->
<div class="modal fade" id="billingModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-file-invoice-dollar me-2"></i>Billing Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="billingContent">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Loading...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var checkJQuery = setInterval(function() {
        if (typeof jQuery !== 'undefined') {
            clearInterval(checkJQuery);
            initPage();
        }
    }, 50);
});

function initPage() {
    var $ = jQuery;
    
    $('#historyTable').DataTable({
        pageLength: 25,
        order: [[4, 'desc']], // Sort by check-in date descending
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Quick search..."
        },
        columnDefs: [
            { targets: [9], orderable: false } // Actions column
        ]
    });
}

function viewDetails(bookingId) {
    var modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    modal.show();
    
    fetch('ajax/get_booking_details.php?id=' + bookingId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                var b = data.booking;
                var html = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2"><i class="fas fa-user me-2"></i>Occupant Information</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th width="40%">Name</th><td>${b.occupant_name || b.guest_name || 'N/A'}</td></tr>
                                <tr><th>Type</th><td><span class="badge badge-${b.booking_type}">${b.booking_type}</span></td></tr>
                                <tr><th>Phone</th><td>${b.occupant_phone || b.guest_contact || 'N/A'}</td></tr>
                                <tr><th>Email</th><td>${b.occupant_email || 'N/A'}</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2"><i class="fas fa-door-open me-2"></i>Room Information</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th width="40%">Room</th><td><strong>${b.room_number}</strong></td></tr>
                                <tr><th>Building</th><td>${b.building_name}</td></tr>
                                <tr><th>Floor</th><td>${b.floor_name}</td></tr>
                                <tr><th>Category</th><td>${b.category_name || 'N/A'}</td></tr>
                            </table>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2"><i class="fas fa-calendar me-2"></i>Stay Details</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th width="40%">Check-in</th><td>${b.check_in_date}</td></tr>
                                <tr><th>Check-out</th><td>${b.check_out_date || '<span class="text-muted">Not specified</span>'}</td></tr>
                                <tr><th>Duration</th><td>${b.days_stayed || 0} days</td></tr>
                                <tr><th>Status</th><td><span class="badge status-${b.booking_status}">${b.booking_status}</span></td></tr>
                                <tr><th>Base Rate</th><td>Rs. ${parseFloat(b.base_rate || 0).toLocaleString()}/month</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2"><i class="fas fa-info-circle me-2"></i>Additional Info</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th width="40%">Created</th><td>${b.created_at || 'N/A'}</td></tr>
                                <tr><th>Created By</th><td>${b.created_by_name || 'N/A'}</td></tr>
                                <tr><th>Approved By</th><td>${b.approved_by_name || 'N/A'}</td></tr>
                                <tr><th>Approved On</th><td>${b.approved_date || 'N/A'}</td></tr>
                            </table>
                            ${b.notes ? `<div class="alert alert-light mt-2"><strong>Notes:</strong> ${b.notes}</div>` : ''}
                        </div>
                    </div>
                `;
                document.getElementById('detailsContent').innerHTML = html;
            } else {
                document.getElementById('detailsContent').innerHTML = '<div class="alert alert-danger">Error loading details</div>';
            }
        })
        .catch(error => {
            document.getElementById('detailsContent').innerHTML = '<div class="alert alert-danger">Error loading details</div>';
        });
}

function viewBillingDetails(bookingId) {
    var modal = new bootstrap.Modal(document.getElementById('billingModal'));
    modal.show();
    
    fetch('ajax/get_booking_bills.php?booking_id=' + bookingId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                var bills = data.bills;
                var html = '<div class="table-responsive"><table class="table table-bordered">';
                html += '<thead class="table-light"><tr><th>Bill #</th><th>Period</th><th>Room</th><th>Amount</th><th>Status</th><th>Due Date</th></tr></thead><tbody>';
                
                var totalAmount = 0;
                var totalPaid = 0;
                
                if (bills.length === 0) {
                    html += '<tr><td colspan="6" class="text-center text-muted">No billing records found</td></tr>';
                } else {
                    bills.forEach(function(bill) {
                        totalAmount += parseFloat(bill.item_amount || 0);
                        if (bill.bill_status === 'paid') totalPaid += parseFloat(bill.item_amount || 0);
                        
                        var statusClass = bill.bill_status === 'paid' ? 'success' : (bill.bill_status === 'overdue' ? 'danger' : 'warning');
                        html += '<tr>';
                        html += '<td><strong>' + bill.bill_number + '</strong></td>';
                        html += '<td>' + bill.billing_period + '</td>';
                        html += '<td>' + bill.room_name + '</td>';
                        html += '<td>Rs. ' + parseFloat(bill.item_amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2}) + '</td>';
                        html += '<td><span class="badge bg-' + statusClass + '">' + bill.bill_status.charAt(0).toUpperCase() + bill.bill_status.slice(1) + '</span></td>';
                        html += '<td>' + (bill.due_date || '-') + '</td>';
                        html += '</tr>';
                    });
                }
                
                html += '</tbody></table></div>';
                
                // Summary
                if (bills.length > 0) {
                    html += '<div class="row mt-3">';
                    html += '<div class="col-md-6"></div>';
                    html += '<div class="col-md-6">';
                    html += '<table class="table table-sm">';
                    html += '<tr><th>Total Billed:</th><td class="text-end"><strong>Rs. ' + totalAmount.toLocaleString(undefined, {minimumFractionDigits: 2}) + '</strong></td></tr>';
                    html += '<tr><th>Total Paid:</th><td class="text-end text-success">Rs. ' + totalPaid.toLocaleString(undefined, {minimumFractionDigits: 2}) + '</td></tr>';
                    if (totalAmount > totalPaid) {
                        html += '<tr class="table-warning"><th>Balance Due:</th><td class="text-end text-danger"><strong>Rs. ' + (totalAmount - totalPaid).toLocaleString(undefined, {minimumFractionDigits: 2}) + '</strong></td></tr>';
                    }
                    html += '</table>';
                    html += '</div></div>';
                }
                
                document.getElementById('billingContent').innerHTML = html;
            } else {
                document.getElementById('billingContent').innerHTML = '<div class="alert alert-danger">Error loading billing details</div>';
            }
        })
        .catch(error => {
            document.getElementById('billingContent').innerHTML = '<div class="alert alert-danger">Error loading billing details</div>';
        });
}

function exportToExcel() {
    var params = new URLSearchParams(window.location.search);
    params.set('export', 'excel');
    window.location.href = 'ajax/export_room_history.php?' + params.toString();
}

function exportToPDF() {
    var params = new URLSearchParams(window.location.search);
    params.set('export', 'pdf');
    window.location.href = 'ajax/export_room_history.php?' + params.toString();
}

function updateRoomFilter() {
    var buildingId = document.getElementById('buildingFilter').value;
    var roomSelect = document.getElementById('roomFilter');
    
    if (!buildingId) {
        // If no building selected, keep showing all rooms
        return;
    }
    
    // Filter room options based on building
    fetch('ajax/get_rooms_by_building.php?building_id=' + buildingId)
        .then(response => response.json())
        .then(data => {
            roomSelect.innerHTML = '<option value="">All Rooms</option>';
            data.rooms.forEach(function(room) {
                roomSelect.innerHTML += '<option value="' + room.id + '">' + room.room_number + '</option>';
            });
        });
}
</script>
