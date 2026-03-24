<?php
/**
 * Test Page - Display Buildings, Floors, Rooms & Occupants Data
 * This page shows raw data from the database for debugging/verification
 */

// Load everything automatically
include '../includes/initial.php';

// Get database connection
try {
    $pdo = getDatabaseConnection();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Fetch all buildings
$buildings = $pdo->query("SELECT * FROM buildings ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all floors with building names
$floors = $pdo->query("
    SELECT f.*, b.name as building_name 
    FROM floors f 
    LEFT JOIN buildings b ON f.building_id = b.id 
    ORDER BY b.name, f.floor_number
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all accommodation rooms with related data
$rooms = $pdo->query("
    SELECT 
        r.*,
        b.name as building_name,
        f.floor_name,
        c.name as category_name
    FROM accommodation_rooms r
    LEFT JOIN buildings b ON r.building_id = b.id
    LEFT JOIN floors f ON r.floor_id = f.id
    LEFT JOIN accommodation_categories c ON r.category_id = c.id
    ORDER BY b.name, f.floor_number, r.room_number
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch accommodation categories
$categories = $pdo->query("SELECT * FROM accommodation_categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch current occupants (active bookings) - same as occupancy-status.php
$currentOccupants = $pdo->query("
    SELECT 
        b.id as booking_id,
        b.room_id,
        b.booking_type,
        CASE 
            WHEN b.booking_type = 'employee' THEN e.full_name
            WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', COALESCE(s.last_name, ''))
            WHEN b.booking_type = 'guest' THEN b.guest_name
        END as occupant_name,
        b.employee_id,
        b.student_id,
        b.guest_name,
        b.guest_contact,
        b.check_in_date,
        b.check_out_date,
        b.booking_status,
        b.notes,
        r.room_number,
        r.capacity,
        bld.name as building_name,
        f.floor_name,
        c.name as category_name,
        DATEDIFF(CURDATE(), b.check_in_date) as days_stayed
    FROM accommodation_bookings b
    INNER JOIN accommodation_rooms r ON b.room_id = r.id
    LEFT JOIN buildings bld ON r.building_id = bld.id
    LEFT JOIN floors f ON r.floor_id = f.id
    LEFT JOIN accommodation_categories c ON r.category_id = c.id
    LEFT JOIN employees e ON b.booking_type = 'employee' AND b.employee_id = e.id
    LEFT JOIN academic_students s ON b.booking_type = 'student' AND b.student_id = s.id
    WHERE b.booking_status = 'active'
    AND r.is_active = 1
    ORDER BY bld.name, f.floor_number, r.room_number
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch ALL bookings (including history)
$allBookings = $pdo->query("
    SELECT 
        b.*,
        CASE 
            WHEN b.booking_type = 'employee' THEN e.full_name
            WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', COALESCE(s.last_name, ''))
            WHEN b.booking_type = 'guest' THEN b.guest_name
        END as occupant_name,
        r.room_number,
        bld.name as building_name,
        f.floor_name
    FROM accommodation_bookings b
    LEFT JOIN accommodation_rooms r ON b.room_id = r.id
    LEFT JOIN buildings bld ON r.building_id = bld.id
    LEFT JOIN floors f ON r.floor_id = f.id
    LEFT JOIN employees e ON b.booking_type = 'employee' AND b.employee_id = e.id
    LEFT JOIN academic_students s ON b.booking_type = 'student' AND b.student_id = s.id
    ORDER BY b.check_in_date DESC
    LIMIT 100
")->fetchAll(PDO::FETCH_ASSOC);

// Get occupant statistics
$occupantStats = $pdo->query("
    SELECT 
        COUNT(*) as total_occupants,
        SUM(CASE WHEN booking_type = 'student' THEN 1 ELSE 0 END) as students,
        SUM(CASE WHEN booking_type = 'employee' THEN 1 ELSE 0 END) as employees,
        SUM(CASE WHEN booking_type = 'guest' THEN 1 ELSE 0 END) as guests
    FROM accommodation_bookings
    WHERE booking_status = 'active'
")->fetch(PDO::FETCH_ASSOC) ?: ['total_occupants' => 0, 'students' => 0, 'employees' => 0, 'guests' => 0];

// Get summary counts
$summary = [
    'buildings' => count($buildings),
    'floors' => count($floors),
    'rooms' => count($rooms),
    'categories' => count($categories),
    'rooms_available' => 0,
    'rooms_occupied' => 0,
    'rooms_maintenance' => 0,
    'rooms_reserved' => 0,
    'active_occupants' => count($currentOccupants),
    'total_bookings' => count($allBookings)
];

foreach ($rooms as $room) {
    if ($room['status'] == 'available') $summary['rooms_available']++;
    if ($room['status'] == 'occupied') $summary['rooms_occupied']++;
    if ($room['status'] == 'maintenance') $summary['rooms_maintenance']++;
    if ($room['status'] == 'reserved') $summary['rooms_reserved']++;
}

$pageTitle = "Test Data - Buildings, Floors, Rooms & Occupants";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; padding: 20px; }
        .card { border-radius: 12px; margin-bottom: 20px; }
        .card-header { font-weight: 600; }
        .table th { background: #f1f1f1; }
        .status-available { color: #28a745; font-weight: 600; }
        .status-occupied { color: #ffc107; font-weight: 600; }
        .status-maintenance { color: #dc3545; font-weight: 600; }
        .status-reserved { color: #17a2b8; font-weight: 600; }
        .summary-card { text-align: center; padding: 20px; }
        .summary-card h2 { font-size: 2.5rem; font-weight: 700; margin: 0; }
        .summary-card small { color: #6c757d; }
        .badge-count { font-size: 0.9rem; }
        pre { background: #f1f1f1; padding: 10px; border-radius: 8px; font-size: 0.8rem; max-height: 300px; overflow: auto; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-database me-2"></i>Accommodation Data Test Page</h2>
        <div>
            <a href="occupancy-status.php" class="btn btn-primary me-2"><i class="fas fa-chart-pie me-2"></i>Occupancy Status</a>
            <a href="index.php" class="btn btn-secondary"><i class="fas fa-home me-2"></i>Accommodation Home</a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-xl-2 col-lg-4 col-md-4 col-6 mb-3">
            <div class="card bg-primary text-white">
                <div class="summary-card">
                    <h2><?php echo $summary['buildings']; ?></h2>
                    <small>Buildings</small>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-4 col-md-4 col-6 mb-3">
            <div class="card bg-secondary text-white">
                <div class="summary-card">
                    <h2><?php echo $summary['floors']; ?></h2>
                    <small>Floors</small>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-4 col-md-4 col-6 mb-3">
            <div class="card bg-info text-white">
                <div class="summary-card">
                    <h2><?php echo $summary['rooms']; ?></h2>
                    <small>Total Rooms</small>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-4 col-md-4 col-6 mb-3">
            <div class="card bg-success text-white">
                <div class="summary-card">
                    <h2><?php echo $summary['rooms_available']; ?></h2>
                    <small>Available</small>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-4 col-md-4 col-6 mb-3">
            <div class="card bg-warning text-dark">
                <div class="summary-card">
                    <h2><?php echo $summary['rooms_occupied']; ?></h2>
                    <small>Occupied</small>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-4 col-md-4 col-6 mb-3">
            <div class="card bg-danger text-white">
                <div class="summary-card">
                    <h2><?php echo $summary['active_occupants']; ?></h2>
                    <small>Active Occupants</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Occupant Stats Cards -->
    <div class="row mb-4">
        <div class="col-12">
            <h5 class="mb-3"><i class="fas fa-users me-2"></i>Occupant Breakdown</h5>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                <div class="card-body text-white text-center py-3">
                    <h3 class="mb-1"><?php echo $occupantStats['total_occupants']; ?></h3>
                    <small>Total Occupants</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #11998e, #38ef7d);">
                <div class="card-body text-white text-center py-3">
                    <h3 class="mb-1"><?php echo $occupantStats['students']; ?></h3>
                    <small>Students</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                <div class="card-body text-white text-center py-3">
                    <h3 class="mb-1"><?php echo $occupantStats['employees']; ?></h3>
                    <small>Employees</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                <div class="card-body text-white text-center py-3">
                    <h3 class="mb-1"><?php echo $occupantStats['guests']; ?></h3>
                    <small>Guests</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Current Active Occupants Table -->
    <div class="card">
        <div class="card-header bg-success text-white">
            <i class="fas fa-user-check me-2"></i>Current Active Occupants (<?php echo count($currentOccupants); ?>)
        </div>
        <div class="card-body">
            <?php if (empty($currentOccupants)): ?>
                <div class="alert alert-info">No active occupants found.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Occupant Name</th>
                                <th>Type</th>
                                <th>Building</th>
                                <th>Floor</th>
                                <th>Room</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Days Stayed</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($currentOccupants as $occupant): ?>
                            <tr>
                                <td><strong>#<?php echo $occupant['booking_id']; ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($occupant['occupant_name'] ?? 'N/A'); ?></strong>
                                    <?php if ($occupant['employee_id']): ?>
                                        <small class="text-muted d-block">Emp ID: <?php echo $occupant['employee_id']; ?></small>
                                    <?php elseif ($occupant['student_id']): ?>
                                        <small class="text-muted d-block">Student ID: <?php echo $occupant['student_id']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    $typeColors = ['student' => 'success', 'employee' => 'info', 'guest' => 'warning'];
                                    $typeColor = $typeColors[$occupant['booking_type']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $typeColor; ?>"><?php echo ucfirst($occupant['booking_type']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($occupant['building_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($occupant['floor_name'] ?? 'N/A'); ?></td>
                                <td><strong><?php echo htmlspecialchars($occupant['room_number']); ?></strong></td>
                                <td><?php echo $occupant['check_in_date'] ? date('M d, Y', strtotime($occupant['check_in_date'])) : '-'; ?></td>
                                <td><?php echo $occupant['check_out_date'] ? date('M d, Y', strtotime($occupant['check_out_date'])) : '-'; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $occupant['days_stayed'] > 30 ? 'warning' : 'secondary'; ?>">
                                        <?php echo $occupant['days_stayed']; ?> days
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($occupant['guest_contact'] ?? '-'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- All Bookings History Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <i class="fas fa-history me-2"></i>All Bookings History (Last 100)
        </div>
        <div class="card-body">
            <?php if (empty($allBookings)): ?>
                <div class="alert alert-info">No bookings found.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-sm">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Occupant</th>
                                <th>Type</th>
                                <th>Building</th>
                                <th>Room</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allBookings as $booking): ?>
                            <tr>
                                <td><?php echo $booking['id']; ?></td>
                                <td><?php echo htmlspecialchars($booking['occupant_name'] ?? $booking['guest_name'] ?? 'N/A'); ?></td>
                                <td><span class="badge bg-secondary"><?php echo ucfirst($booking['booking_type']); ?></span></td>
                                <td><?php echo htmlspecialchars($booking['building_name'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($booking['room_number'] ?? '-'); ?></td>
                                <td><?php echo $booking['check_in_date'] ? date('M d, Y', strtotime($booking['check_in_date'])) : '-'; ?></td>
                                <td><?php echo $booking['check_out_date'] ? date('M d, Y', strtotime($booking['check_out_date'])) : '-'; ?></td>
                                <td>
                                    <?php 
                                    $statusColors = ['active' => 'success', 'completed' => 'secondary', 'cancelled' => 'danger', 'pending' => 'warning'];
                                    $statusColor = $statusColors[$booking['booking_status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $statusColor; ?>"><?php echo ucfirst($booking['booking_status']); ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Buildings Table -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-building me-2"></i>Buildings (<?php echo count($buildings); ?>)
        </div>
        <div class="card-body">
            <?php if (empty($buildings)): ?>
                <div class="alert alert-warning">No buildings found in database.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Image</th>
                                <th>Floors Count</th>
                                <th>Rooms Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($buildings as $building): 
                                $floorCount = count(array_filter($floors, fn($f) => $f['building_id'] == $building['id']));
                                $roomCount = count(array_filter($rooms, fn($r) => $r['building_id'] == $building['id']));
                            ?>
                            <tr>
                                <td><strong><?php echo $building['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($building['name']); ?></td>
                                <td>
                                    <?php if (!empty($building['image'])): ?>
                                        <img src="../<?php echo htmlspecialchars($building['image']); ?>" alt="" style="height: 40px; border-radius: 4px;">
                                        <small class="text-muted d-block"><?php echo htmlspecialchars($building['image']); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-secondary badge-count"><?php echo $floorCount; ?></span></td>
                                <td><span class="badge bg-info badge-count"><?php echo $roomCount; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Floors Table -->
    <div class="card">
        <div class="card-header bg-secondary text-white">
            <i class="fas fa-layer-group me-2"></i>Floors (<?php echo count($floors); ?>)
        </div>
        <div class="card-body">
            <?php if (empty($floors)): ?>
                <div class="alert alert-warning">No floors found in database.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Building</th>
                                <th>Floor Name</th>
                                <th>Floor Number</th>
                                <th>Is Active</th>
                                <th>Rooms Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($floors as $floor): 
                                $roomCount = count(array_filter($rooms, fn($r) => $r['floor_id'] == $floor['id']));
                            ?>
                            <tr>
                                <td><strong><?php echo $floor['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($floor['building_name'] ?? 'N/A'); ?> <small class="text-muted">(ID: <?php echo $floor['building_id']; ?>)</small></td>
                                <td><?php echo htmlspecialchars($floor['floor_name']); ?></td>
                                <td><?php echo $floor['floor_number']; ?></td>
                                <td>
                                    <?php if (isset($floor['is_active']) && $floor['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-info badge-count"><?php echo $roomCount; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Categories Table -->
    <div class="card">
        <div class="card-header bg-purple text-white" style="background: #6f42c1;">
            <i class="fas fa-tags me-2"></i>Accommodation Categories (<?php echo count($categories); ?>)
        </div>
        <div class="card-body">
            <?php if (empty($categories)): ?>
                <div class="alert alert-warning">No categories found in database.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Capacity Range</th>
                                <th>Icon</th>
                                <th>Color</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><strong><?php echo $cat['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($cat['name']); ?></td>
                                <td><?php echo htmlspecialchars($cat['capacity_range'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($cat['icon'] ?? '-'); ?></td>
                                <td>
                                    <?php if (!empty($cat['color'])): ?>
                                        <span class="badge" style="background: <?php echo htmlspecialchars($cat['color']); ?>;"><?php echo htmlspecialchars($cat['color']); ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (isset($cat['status']) && $cat['status'] == 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($cat['status'] ?? 'N/A'); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Rooms Table -->
    <div class="card">
        <div class="card-header bg-info text-white">
            <i class="fas fa-door-open me-2"></i>Accommodation Rooms (<?php echo count($rooms); ?>)
        </div>
        <div class="card-body">
            <?php if (empty($rooms)): ?>
                <div class="alert alert-warning">No rooms found in database.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Room #</th>
                                <th>Building</th>
                                <th>Floor</th>
                                <th>Category</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Is Active</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room): ?>
                            <tr>
                                <td><strong><?php echo $room['id']; ?></strong></td>
                                <td><strong><?php echo htmlspecialchars($room['room_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($room['building_name'] ?? 'N/A'); ?> <small class="text-muted">(ID: <?php echo $room['building_id']; ?>)</small></td>
                                <td><?php echo htmlspecialchars($room['floor_name'] ?? 'N/A'); ?> <small class="text-muted">(ID: <?php echo $room['floor_id']; ?>)</small></td>
                                <td><?php echo htmlspecialchars($room['category_name'] ?? 'N/A'); ?></td>
                                <td><span class="badge bg-secondary"><?php echo $room['capacity']; ?></span></td>
                                <td>
                                    <span class="status-<?php echo $room['status']; ?>">
                                        <?php echo ucfirst($room['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($room['is_active']): ?>
                                        <span class="badge bg-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">No</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Raw Data (JSON) -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <i class="fas fa-code me-2"></i>Raw JSON Data (for debugging)
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <h6>Buildings</h6>
                    <pre><?php echo json_encode($buildings, JSON_PRETTY_PRINT); ?></pre>
                </div>
                <div class="col-md-3">
                    <h6>Floors</h6>
                    <pre><?php echo json_encode($floors, JSON_PRETTY_PRINT); ?></pre>
                </div>
                <div class="col-md-3">
                    <h6>Categories</h6>
                    <pre><?php echo json_encode($categories, JSON_PRETTY_PRINT); ?></pre>
                </div>
                <div class="col-md-3">
                    <h6>Active Occupants</h6>
                    <pre><?php echo json_encode($currentOccupants, JSON_PRETTY_PRINT); ?></pre>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
