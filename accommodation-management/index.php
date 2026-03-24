<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Simple authentication check
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Include permission check after config and database are ready
require_once __DIR__ . '/../includes/permission_check.php';

// Check permission to view accommodation management
if (!checkUserPermission('accommodation.view')) {
    include '../403.php';
    exit;
}

// Get database connection
try {
    $pdo = getDatabaseConnection();
    
    // Get overall statistics
    $stats = [];
    
    // Total rooms
    $total_rooms = $pdo->query("SELECT COUNT(*) FROM accommodation_rooms WHERE is_active = 1")->fetchColumn();
    $stats['total_rooms'] = $total_rooms;
    
    // Occupancy statistics
    $occupancy_stats = $pdo->query("
        SELECT 
            status,
            COUNT(*) as count
        FROM accommodation_rooms 
        WHERE is_active = 1 
        GROUP BY status
    ")->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $stats['available'] = $occupancy_stats['available'] ?? 0;
    $stats['occupied'] = $occupancy_stats['occupied'] ?? 0;
    $stats['maintenance'] = $occupancy_stats['maintenance'] ?? 0;
    $stats['reserved'] = $occupancy_stats['reserved'] ?? 0;
    $stats['occupancy_rate'] = $total_rooms > 0 ? round(($stats['occupied'] / $total_rooms) * 100, 1) : 0;
    
    // Booking statistics
    $booking_stats = $pdo->query("
        SELECT 
            booking_status,
            COUNT(*) as count
        FROM accommodation_bookings 
        GROUP BY booking_status
    ")->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $stats['pending_bookings'] = $booking_stats['pending'] ?? 0;
    $stats['active_bookings'] = $booking_stats['active'] ?? 0;
    $stats['total_bookings'] = array_sum($booking_stats);
    
    // Revenue statistics
    $revenue_stats = $pdo->query("
        SELECT 
            SUM(base_rate) as total_revenue,
            COUNT(*) as total_paid_bookings
        FROM accommodation_bookings 
        WHERE booking_status IN ('active', 'completed') 
        AND base_rate IS NOT NULL
    ")->fetch(PDO::FETCH_ASSOC);
    
    $stats['total_revenue'] = $revenue_stats['total_revenue'] ?? 0;
    $stats['avg_rate'] = $revenue_stats['total_paid_bookings'] > 0 ? 
        ($revenue_stats['total_revenue'] / $revenue_stats['total_paid_bookings']) : 0;
    
    // Hall bookings statistics
    $hall_booking_stats = $pdo->query("
        SELECT 
            status,
            COUNT(*) as count
        FROM accommodation_hall_bookings
        GROUP BY status
    ")->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $stats['pending_hall_bookings'] = $hall_booking_stats['pending'] ?? 0;
    $stats['confirmed_hall_bookings'] = $hall_booking_stats['confirmed'] ?? 0;
    $stats['total_hall_bookings'] = array_sum($hall_booking_stats ?? []);
    
    // Building statistics
    $building_stats = $pdo->query("
        SELECT 
            b.name as building_name,
            COUNT(r.id) as total_rooms,
            SUM(CASE WHEN r.status = 'occupied' THEN 1 ELSE 0 END) as occupied_rooms
        FROM buildings b
        LEFT JOIN accommodation_rooms r ON b.id = r.building_id AND r.is_active = 1
        GROUP BY b.id, b.name
        ORDER BY b.name
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Recent bookings
    $recent_bookings = $pdo->query("
        SELECT 
            b.*,
            r.room_number,
            bl.name as building_name,
            f.floor_name,
            CASE 
                WHEN b.booking_type = 'employee' THEN e.full_name
                WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', s.last_name)
                WHEN b.booking_type = 'guest' THEN b.guest_name
            END as occupant_name
        FROM accommodation_bookings b
        JOIN accommodation_rooms r ON b.room_id = r.id
        JOIN buildings bl ON r.building_id = bl.id
        JOIN floors f ON r.floor_id = f.id
        LEFT JOIN employees e ON b.employee_id = e.id
        LEFT JOIN academic_students s ON b.student_id = s.id
        ORDER BY b.created_at DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Set page title
$pageTitle = "Accommodation Management";
?>

    <div class="page-header">
        <h4 class="page-title">Accommodation Management</h4>
        <ul class="breadcrumbs">
            <li class="nav-home">
                <a href="../index.php">
                    <i class="flaticon-home"></i>
                </a>
            </li>
            <li class="separator">
                <i class="flaticon-right-arrow"></i>
            </li>
            <li class="nav-item">
                <a href="#">Accommodation Management</a>
            </li>
        </ul>
    </div>

    <div class="row">
        <!-- Quick Stats Cards -->
        <div class="col-sm-6 col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                <i class="fas fa-bed"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Total Rooms</p>
                                <h4 class="card-title"><?= $stats['total_rooms'] ?></h4>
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
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Occupancy Rate</p>
                                <h4 class="card-title"><?= $stats['occupancy_rate'] ?>%</h4>
                                <small class="text-muted"><?= $stats['occupied'] ?> of <?= $stats['total_rooms'] ?> occupied</small>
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
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Pending Bookings</p>
                                <h4 class="card-title"><?= $stats['pending_bookings'] ?></h4>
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
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Total Revenue</p>
                                <h4 class="card-title">NPR <?= number_format($stats['total_revenue'], 0) ?></h4>
                                <small class="text-muted">Avg: NPR <?= number_format($stats['avg_rate'], 0) ?></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Room Status Overview -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Room Status Overview</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <canvas id="roomStatusChart" width="200" height="200"></canvas>
                        </div>
                        <div class="col-md-6">
                            <div class="legend-stats">
                                <div class="legend-item mb-3">
                                    <span class="legend-color" style="background-color: #28a745;"></span>
                                    <span class="legend-label">Available: <?= $stats['available'] ?> rooms</span>
                                </div>
                                <div class="legend-item mb-3">
                                    <span class="legend-color" style="background-color: #ffc107;"></span>
                                    <span class="legend-label">Occupied: <?= $stats['occupied'] ?> rooms</span>
                                </div>
                                <div class="legend-item mb-3">
                                    <span class="legend-color" style="background-color: #dc3545;"></span>
                                    <span class="legend-label">Maintenance: <?= $stats['maintenance'] ?> rooms</span>
                                </div>
                                <div class="legend-item mb-3">
                                    <span class="legend-color" style="background-color: #17a2b8;"></span>
                                    <span class="legend-label">Reserved: <?= $stats['reserved'] ?> rooms</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Building Statistics -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Building Statistics</h4>
                </div>
                <div class="card-body" style="max-height: 350px; overflow-y: auto;">
                    <?php foreach ($building_stats as $building): ?>
                        <div class="mb-3 p-2 border-bottom">
                            <h6 class="mb-1"><?= htmlspecialchars($building['building_name']) ?></h6>
                            <div class="progress mb-1" style="height: 8px;">
                                <?php 
                                $occupancy_pct = $building['total_rooms'] > 0 ? 
                                    ($building['occupied_rooms'] / $building['total_rooms']) * 100 : 0;
                                ?>
                                <div class="progress-bar bg-primary" role="progressbar" 
                                     style="width: <?= $occupancy_pct ?>%" 
                                     aria-valuenow="<?= $occupancy_pct ?>" 
                                     aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <small class="text-muted">
                                <?= $building['occupied_rooms'] ?>/<?= $building['total_rooms'] ?> rooms 
                                (<?= round($occupancy_pct, 1) ?>%)
                            </small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Management Cards -->
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Accommodation Management</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Booking Request Card -->
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                                <i class="fas fa-plus"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Booking Request</p>
                                                <h4 class="card-title"><a href="booking-request.php">New Booking</a></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Booking Approval Card -->
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-warning bubble-shadow-small">
                                                <i class="fas fa-check"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Booking Approval</p>
                                                <?php if (checkUserPermission('accommodation.approve_bookings')): ?>
                                                <h4 class="card-title"><a href="booking-approval.php">Approve</a></h4>
                                                <small class="text-danger"><?= $stats['pending_bookings'] ?> pending</small>
                                                <?php else: ?>
                                                <h4 class="card-title">No Access</h4>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Categories Management Card -->
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-tags"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Categories</p>
                                                <?php if (checkUserPermission('accommodation.manage_categories')): ?>
                                                <h4 class="card-title"><a href="categories.php">Manage</a></h4>
                                                <?php else: ?>
                                                <h4 class="card-title">View Only</h4>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Rooms Setup Card -->
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                                <i class="fas fa-building"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Rooms Setup</p>
                                                <?php if (checkUserPermission('accommodation.manage_rooms')): ?>
                                                <h4 class="card-title"><a href="rooms-setup.php">Manage</a></h4>
                                                <?php else: ?>
                                                <h4 class="card-title">View Only</h4>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Occupancy Status Card -->
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                                <i class="fas fa-chart-bar"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Occupancy Status</p>
                                                <h4 class="card-title"><a href="occupancy-status.php">View Status</a></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Room History Card -->
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-dark bubble-shadow-small">
                                                <i class="fas fa-history"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Room History</p>
                                                <h4 class="card-title"><a href="room-history.php">View History</a></h4>
                                                <small class="text-muted">Past & Current Occupants</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Current Occupants Card -->
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                                <i class="fas fa-users"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Current Occupants</p>
                                                <h4 class="card-title"><a href="current-occupants.php">View</a></h4>
                                                <small class="text-muted"><?= $stats['active_bookings'] ?> active</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Hall Bookings Card -->
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                                <i class="fas fa-calendar-alt"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Hall Bookings</p>
                                                <?php if (checkUserPermission('accommodation.view')): ?>
                                                <h4 class="card-title"><a href="hall-bookings.php">Manage</a></h4>
                                                <small class="text-warning"><?= $stats['pending_hall_bookings'] ?? 0 ?> pending</small>
                                                <?php else: ?>
                                                <h4 class="card-title">No Access</h4>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Hall Management Card -->
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                                <i class="fas fa-building"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Hall Management</p>
                                                <?php if (checkUserPermission('accommodation.manage_rooms')): ?>
                                                <h4 class="card-title"><a href="hall-management.php">Manage</a></h4>
                                                <?php else: ?>
                                                <h4 class="card-title">View Only</h4>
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
        </div>
    </div>

    <div class="row">
        <!-- Recent Bookings -->
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Recent Bookings</h4>
                    <div class="card-tools">
                        <a href="booking-approval.php" class="btn btn-primary btn-sm">View All</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Occupant</th>
                                    <th>Type</th>
                                    <th>Room</th>
                                    <th>Status</th>
                                    <th>Rate</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_bookings as $booking): ?>
                                <tr>
                                    <td><strong>#<?= $booking['id'] ?></strong></td>
                                    <td><?= htmlspecialchars($booking['occupant_name'] ?? 'N/A') ?></td>
                                    <td><span class="badge bg-info"><?= ucfirst($booking['booking_type']) ?></span></td>
                                    <td>
                                        <?= htmlspecialchars($booking['building_name']) ?> - 
                                        <?= htmlspecialchars($booking['floor_name']) ?> - 
                                        Room <?= htmlspecialchars($booking['room_number']) ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusColors = [
                                            'pending' => 'warning',
                                            'active' => 'success',
                                            'rejected' => 'danger',
                                            'completed' => 'secondary',
                                            'cancelled' => 'dark'
                                        ];
                                        $color = $statusColors[$booking['booking_status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?= $color ?>"><?= ucfirst($booking['booking_status']) ?></span>
                                    </td>
                                    <td>NPR <?= number_format($booking['base_rate'] ?? 0, 0) ?></td>
                                    <td><small><?= date('M d, Y', strtotime($booking['created_at'])) ?></small></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<style>
.legend-color {
    display: inline-block;
    width: 15px;
    height: 15px;
    border-radius: 50%;
    margin-right: 8px;
}

.legend-item {
    display: flex;
    align-items: center;
}

.card-tools {
    margin-left: auto;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Room Status Pie Chart
const ctx = document.getElementById('roomStatusChart').getContext('2d');
const roomStatusChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Available', 'Occupied', 'Maintenance', 'Reserved'],
        datasets: [{
            data: [
                <?= $stats['available'] ?>,
                <?= $stats['occupied'] ?>,
                <?= $stats['maintenance'] ?>,
                <?= $stats['reserved'] ?>
            ],
            backgroundColor: [
                '#28a745',
                '#ffc107',
                '#dc3545',
                '#17a2b8'
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        }
    }
});
</script>
