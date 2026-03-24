<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission to view occupancy status
if (!checkUserPermission('accommodation.view_occupancy')) {
    include '../403.php';
    exit;
}

// Get database connection
try {
    $pdo = getDatabaseConnection();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Initialize variables
$buildings = [];
$buildingStats = [];
$overallStats = [
    'total_rooms' => 0,
    'available' => 0,
    'occupied' => 0,
    'maintenance' => 0,
    'reserved' => 0
];
$overallOccupancyRate = 0;
$error_message = '';

try {
    // Fetch buildings with accommodation rooms
    $buildingsQuery = "
        SELECT DISTINCT b.id, b.name, b.image
        FROM buildings b
        INNER JOIN accommodation_rooms r ON b.id = r.building_id
        WHERE r.is_active = 1
        ORDER BY b.name
    ";
    $buildings = $pdo->query($buildingsQuery)->fetchAll(PDO::FETCH_ASSOC);
    
    // Get occupancy statistics for each building
    for ($i = 0; $i < count($buildings); $i++) {
        try {
        $statsQuery = "
            SELECT 
                COUNT(*) as total_rooms,
                SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
                SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) as occupied,
                SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
                SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) as reserved
            FROM accommodation_rooms 
            WHERE building_id = ? AND is_active = 1
        ";
        $stmt = $pdo->prepare($statsQuery);
        $stmt->execute([$buildings[$i]['id']]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $buildings[$i]['stats'] = $stats ?: [
            'total_rooms' => 0,
            'available' => 0,
            'occupied' => 0,
            'maintenance' => 0,
            'reserved' => 0
        ];
        $buildings[$i]['occupancy_rate'] = $buildings[$i]['stats']['total_rooms'] > 0 ? 
            round(($buildings[$i]['stats']['occupied'] / $buildings[$i]['stats']['total_rooms']) * 100, 1) : 0;
            
        } catch (Exception $e) {
            error_log("Error processing building " . $buildings[$i]['id'] . ": " . $e->getMessage());
            $buildings[$i]['stats'] = [
                'total_rooms' => 0,
                'available' => 0,
                'occupied' => 0,
                'maintenance' => 0,
                'reserved' => 0
            ];
            $buildings[$i]['occupancy_rate'] = 0;
        }
    }
    
    // Overall statistics
    $overallQuery = "
        SELECT 
            COUNT(*) as total_rooms,
            SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
            SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) as occupied,
            SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
            SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) as reserved
        FROM accommodation_rooms 
        WHERE is_active = 1
    ";
    $result = $pdo->query($overallQuery);
    $overallStats = $result ? $result->fetch(PDO::FETCH_ASSOC) : null;
    
    if (!$overallStats) {
        $overallStats = [
            'total_rooms' => 0,
            'available' => 0,
            'occupied' => 0,
            'maintenance' => 0,
            'reserved' => 0
        ];
    }
    
    $overallOccupancyRate = $overallStats['total_rooms'] > 0 ? 
        round(($overallStats['occupied'] / $overallStats['total_rooms']) * 100, 1) : 0;
    
    // Fetch current occupants (active bookings)
    $occupantsQuery = "
        SELECT 
            b.id as booking_id,
            b.booking_type,
            CASE 
                WHEN b.booking_type = 'employee' THEN e.full_name
                WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', COALESCE(s.last_name, ''))
                WHEN b.booking_type = 'guest' THEN b.guest_name
            END as occupant_name,
            b.employee_id,
            b.student_id,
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
    ";
    $currentOccupants = $pdo->query($occupantsQuery)->fetchAll(PDO::FETCH_ASSOC);
    
    // Get occupant statistics
    $occupantStatsQuery = $pdo->query("
        SELECT 
            COUNT(*) as total_occupants,
            SUM(CASE WHEN booking_type = 'student' THEN 1 ELSE 0 END) as students,
            SUM(CASE WHEN booking_type = 'staff' THEN 1 ELSE 0 END) as staff,
            SUM(CASE WHEN booking_type = 'guest' THEN 1 ELSE 0 END) as guests
        FROM accommodation_bookings
        WHERE booking_status = 'active'
    ");
    $occupantStats = $occupantStatsQuery->fetch(PDO::FETCH_ASSOC) ?: [
        'total_occupants' => 0,
        'students' => 0,
        'staff' => 0,
        'guests' => 0
    ];
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
    $currentOccupants = [];
    $occupantStats = ['total_occupants' => 0, 'students' => 0, 'staff' => 0, 'guests' => 0];
}

// Set page title
$pageTitle = "Occupancy Status";
?>
    <style>
        .table tbody tr {
            cursor: pointer;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        .progress {
            background-color: rgba(0,0,0,0.1);
        }
        .breadcrumb {
            margin-bottom: 0;
        }
    </style>

                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Occupancy Status</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="<?php echo url('index.php'); ?>"><i class="icon-home"></i></a>
                            </li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">
                                <a href="index.php">Accommodation</a>
                            </li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">Occupancy Status</li>
                        </ul>
                    </div>

                    <?php if (!empty($error_message)): ?>
                    <!-- Error Alert -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-danger" role="alert">
                                <strong>Error:</strong> <?= htmlspecialchars($error_message) ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Debug Info (remove in production) -->
                    <?php if (isset($_GET['debug'])): ?>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-info">
                                <strong>Debug Info:</strong><br>
                                Buildings count: <?= count($buildings) ?><br>
                                Overall stats: <?= json_encode($overallStats) ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Overall Statistics Cards -->
                    <div class="row" id="overallStatsView">
                        <div class="col-sm-6 col-md-4 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-door-open"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Total Rooms</p>
                                                <h4 class="card-title"><?php echo $overallStats['total_rooms']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Available</p>
                                                <h4 class="card-title"><?php echo $overallStats['available']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-warning bubble-shadow-small">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Occupied</p>
                                                <h4 class="card-title"><?php echo $overallStats['occupied']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-danger bubble-shadow-small">
                                                <i class="fas fa-tools"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Maintenance</p>
                                                <h4 class="card-title"><?php echo $overallStats['maintenance']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                                <i class="fas fa-bookmark"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Reserved</p>
                                                <h4 class="card-title"><?php echo $overallStats['reserved']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                                <i class="fas fa-chart-pie"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Occupancy Rate</p>
                                                <h4 class="card-title"><?php echo $overallOccupancyRate; ?>%</h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                            <!-- Buildings Grid -->
                            <div class="row" id="buildingsGrid">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h4 class="card-title">Buildings</h4>
                                        </div>
                                        <div class="card-body p-0">
                                            <div class="table-responsive">
                                                <table id="buildingsTable" class="table table-hover mb-0">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>Building</th>
                                                            <th class="text-center">Total</th>
                                                            <th class="text-center">Available</th>
                                                            <th class="text-center">Occupied</th>
                                                            <th class="text-center">Maintenance</th>
                                                            <th style="width: 200px;">Occupancy</th>
                                                            <th class="text-center">Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($buildings as $building): ?>
                                                        <?php 
                                                            $totalRooms = $building['stats']['total_rooms'] ?? 0;
                                                            $availPct = $totalRooms > 0 ? round(($building['stats']['available'] / $totalRooms) * 100) : 0;
                                                            $occPct = $totalRooms > 0 ? round(($building['stats']['occupied'] / $totalRooms) * 100) : 0;
                                                            $maintPct = $totalRooms > 0 ? round(($building['stats']['maintenance'] / $totalRooms) * 100) : 0;
                                                            $resvPct = $totalRooms > 0 ? round((($building['stats']['reserved'] ?? 0) / $totalRooms) * 100) : 0;
                                                        ?>
                                                        <tr style="cursor: pointer;" onclick="viewBuildingFloors(<?php echo $building['id']; ?>, '<?php echo htmlspecialchars($building['name']); ?>')">
                                                            <td>
                                                                <i class="fas fa-building text-primary me-2"></i>
                                                                <strong><?php echo htmlspecialchars($building['name']); ?></strong>
                                                            </td>
                                                            <td class="text-center"><span class="badge bg-secondary"><?php echo $totalRooms; ?></span></td>
                                                            <td class="text-center"><span class="badge bg-success"><?php echo $building['stats']['available'] ?? 0; ?></span></td>
                                                            <td class="text-center"><span class="badge bg-warning text-dark"><?php echo $building['stats']['occupied'] ?? 0; ?></span></td>
                                                            <td class="text-center"><span class="badge bg-danger"><?php echo $building['stats']['maintenance'] ?? 0; ?></span></td>
                                                            <td>
                                                                <div class="d-flex align-items-center">
                                                                    <div class="progress flex-grow-1" style="height: 6px;">
                                                                        <div class="progress-bar bg-success" style="width: <?php echo $availPct; ?>%"></div>
                                                                        <div class="progress-bar bg-warning" style="width: <?php echo $occPct; ?>%"></div>
                                                                        <div class="progress-bar bg-danger" style="width: <?php echo $maintPct; ?>%"></div>
                                                                        <div class="progress-bar bg-info" style="width: <?php echo $resvPct; ?>%"></div>
                                                                    </div>
                                                                    <small class="ms-2 text-muted"><?php echo $building['occupancy_rate'] ?? 0; ?>%</small>
                                                                </div>
                                                            </td>
                                                            <td class="text-center">
                                                                <button class="btn btn-sm btn-outline-primary">
                                                                    <i class="fas fa-eye"></i> View
                                                                </button>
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

                            <!-- Floors View -->
                            <div class="row" id="floorsView" style="display: none;">
                                <div class="col-md-12">
                                    <!-- Breadcrumb Navigation -->
                                    <nav aria-label="breadcrumb" class="mb-3">
                                        <ol class="breadcrumb bg-light rounded p-2 px-3">
                                            <li class="breadcrumb-item">
                                                <a href="#" onclick="backToBuildingsView(); return false;" class="text-decoration-none">
                                                    <i class="fas fa-building me-1"></i>All Buildings
                                                </a>
                                            </li>
                                            <li class="breadcrumb-item active" aria-current="page">
                                                <i class="fas fa-layer-group me-1"></i><span id="breadcrumbBuilding">Building</span>
                                            </li>
                                        </ol>
                                    </nav>
                                    <div class="card">
                                        <div class="card-header">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h4 class="card-title mb-0" id="buildingTitle">Floors</h4>
                                                <span class="badge bg-secondary" id="floorsCount">0 Floors</span>
                                            </div>
                                        </div>
                                        <div class="card-body p-0" id="floorsGrid">
                                            <!-- Floors will be loaded here -->
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Rooms View -->
                            <div class="row" id="roomsView" style="display: none;">
                                <div class="col-md-12">
                                    <!-- Breadcrumb Navigation -->
                                    <nav aria-label="breadcrumb" class="mb-3">
                                        <ol class="breadcrumb bg-light rounded p-2 px-3">
                                            <li class="breadcrumb-item">
                                                <a href="#" onclick="backToBuildingsView(); return false;" class="text-decoration-none">
                                                    <i class="fas fa-building me-1"></i>All Buildings
                                                </a>
                                            </li>
                                            <li class="breadcrumb-item">
                                                <a href="#" onclick="backToFloorsView(); return false;" class="text-decoration-none">
                                                    <i class="fas fa-layer-group me-1"></i><span id="breadcrumbBuilding2">Building</span>
                                                </a>
                                            </li>
                                            <li class="breadcrumb-item active" aria-current="page">
                                                <i class="fas fa-door-open me-1"></i><span id="breadcrumbFloor">Floor</span>
                                            </li>
                                        </ol>
                                    </nav>
                                    <div class="card">
                                        <div class="card-header">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h4 class="card-title mb-0" id="floorTitle">Rooms</h4>
                                                <span class="badge bg-secondary" id="roomsCount">0 Rooms</span>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <!-- Room Stats Summary -->
                                            <div class="d-flex flex-wrap gap-4 mb-3 pb-3 border-bottom" id="roomsStats">
                                                <!-- Room statistics will be loaded here -->
                                            </div>
                                            <div id="roomsGrid">
                                                <!-- Rooms will be loaded here -->
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                </div>
            </div>

    <script>
    let currentBuildingId = null;
    let currentFloorId = null;
    let currentBuildingName = '';

    function viewBuildingFloors(buildingId, buildingName) {
        currentBuildingId = buildingId;
        currentBuildingName = buildingName;
        
        $('#buildingTitle').text(buildingName + ' - Floors');
        $('#breadcrumbBuilding').text(buildingName);
        $('#breadcrumbBuilding2').text(buildingName);
        $('#buildingsGrid').hide();
        $('#overallStatsView').hide();
        $('#roomsView').hide();
        $('#floorsView').show();
        
        // Load floors for the building
        $.ajax({
            url: 'ajax/get_building_floors.php',
            method: 'GET',
            data: { building_id: buildingId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#floorsCount').text(response.floors.length + ' Floor' + (response.floors.length !== 1 ? 's' : ''));
                    displayFloors(response.floors);
                } else {
                    $('#floorsCount').text('0 Floors');
                    $('#floorsGrid').html('<div class="col-12"><div class="alert alert-warning">No floors found for this building.</div></div>');
                }
            },
            error: function() {
                $('#floorsGrid').html('<div class="col-12"><div class="alert alert-danger">Error loading floors.</div></div>');
            }
        });
    }

    function displayFloors(floors) {
        // Destroy existing DataTable if it exists
        if ($.fn.DataTable.isDataTable('#floorsTable')) {
            $('#floorsTable').DataTable().destroy();
        }
        
        let html = `
            <div class="table-responsive">
                <table id="floorsTable" class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Floor</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Available</th>
                            <th class="text-center">Occupied</th>
                            <th class="text-center">Maintenance</th>
                            <th style="width: 200px;">Occupancy</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        floors.forEach(function(floor) {
            let occupancyRate = floor.total_rooms > 0 ? ((floor.occupied / floor.total_rooms) * 100).toFixed(0) : 0;
            let availablePercent = floor.total_rooms > 0 ? ((floor.available / floor.total_rooms) * 100).toFixed(0) : 0;
            let occupiedPercent = floor.total_rooms > 0 ? ((floor.occupied / floor.total_rooms) * 100).toFixed(0) : 0;
            let maintenancePercent = floor.total_rooms > 0 ? ((floor.maintenance / floor.total_rooms) * 100).toFixed(0) : 0;
            let reservedPercent = floor.total_rooms > 0 ? (((floor.reserved || 0) / floor.total_rooms) * 100).toFixed(0) : 0;
            
            html += `
                <tr style="cursor: pointer;" onclick="viewFloorRooms(${floor.id}, '${floor.floor_name}')">
                    <td>
                        <i class="fas fa-layer-group text-secondary me-2"></i>
                        <strong>${floor.floor_name}</strong>
                    </td>
                    <td class="text-center"><span class="badge bg-secondary">${floor.total_rooms}</span></td>
                    <td class="text-center"><span class="badge bg-success">${floor.available}</span></td>
                    <td class="text-center"><span class="badge bg-warning text-dark">${floor.occupied}</span></td>
                    <td class="text-center"><span class="badge bg-danger">${floor.maintenance}</span></td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="progress flex-grow-1" style="height: 6px;">
                                <div class="progress-bar bg-success" style="width: ${availablePercent}%"></div>
                                <div class="progress-bar bg-warning" style="width: ${occupiedPercent}%"></div>
                                <div class="progress-bar bg-danger" style="width: ${maintenancePercent}%"></div>
                                <div class="progress-bar bg-info" style="width: ${reservedPercent}%"></div>
                            </div>
                            <small class="ms-2 text-muted">${occupancyRate}%</small>
                        </div>
                    </td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-eye"></i> View
                        </button>
                    </td>
                </tr>
            `;
        });
        
        html += `
                    </tbody>
                </table>
            </div>
        `;
        
        $('#floorsGrid').html(html);
        
        // Initialize DataTable for floors
        $('#floorsTable').DataTable({
            order: [[0, 'asc']],
            pageLength: 25,
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip'
        });
    }

    function viewFloorRooms(floorId, floorName) {
        currentFloorId = floorId;
        
        $('#floorTitle').text(floorName + ' - Rooms');
        $('#breadcrumbFloor').text(floorName);
        $('#floorsView').hide();
        $('#roomsView').show();
        
        // Load rooms for the floor
        $.ajax({
            url: 'ajax/get_floor_rooms.php',
            method: 'GET',
            data: { floor_id: floorId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#roomsCount').text(response.rooms.length + ' Room' + (response.rooms.length !== 1 ? 's' : ''));
                    displayRooms(response.rooms, response.stats);
                } else {
                    $('#roomsCount').text('0 Rooms');
                    $('#roomsGrid').html('<div class="col-12"><div class="alert alert-warning">No rooms found for this floor.</div></div>');
                }
            },
            error: function() {
                $('#roomsGrid').html('<div class="col-12"><div class="alert alert-danger">Error loading rooms.</div></div>');
            }
        });
    }

    function displayRooms(rooms, stats) {
        // Destroy existing DataTable if it exists
        if ($.fn.DataTable.isDataTable('#roomsTable')) {
            $('#roomsTable').DataTable().destroy();
        }
        
        // Display floor statistics - simple inline stats
        let occupancyRate = stats.total_rooms > 0 ? Math.round((stats.occupied / stats.total_rooms) * 100) : 0;
        let statsHtml = `
            <span class="me-4"><strong class="text-primary">${stats.total_rooms}</strong> Total</span>
            <span class="me-4"><span class="badge bg-success">${stats.available}</span> Available</span>
            <span class="me-4"><span class="badge bg-warning text-dark">${stats.occupied}</span> Occupied</span>
            <span class="me-4"><span class="badge bg-danger">${stats.maintenance}</span> Maintenance</span>
            <span class="me-4"><span class="badge bg-info">${stats.reserved}</span> Reserved</span>
            <span><strong>${occupancyRate}%</strong> Occupancy</span>
        `;
        $('#roomsStats').html(statsHtml);
        
        // Display rooms as table
        let roomsHtml = `
            <div class="table-responsive">
                <table id="roomsTable" class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Room</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th class="text-center">Capacity</th>
                            <th>Occupants</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        rooms.forEach(function(room) {
            // Determine actual status based on occupancy
            let actualStatus = room.status;
            if (room.status !== 'maintenance') {
                if (room.current_occupancy >= room.capacity) {
                    actualStatus = 'occupied';
                } else if (room.current_occupancy > 0) {
                    actualStatus = 'occupied';
                } else {
                    actualStatus = room.status;
                }
            }
            
            let statusBadge = 'secondary';
            let statusLabel = actualStatus.charAt(0).toUpperCase() + actualStatus.slice(1);
            
            switch(actualStatus) {
                case 'available':
                    statusBadge = 'success';
                    break;
                case 'occupied':
                    statusBadge = 'warning';
                    if (room.current_occupancy < room.capacity) {
                        statusLabel = 'Partial';
                    }
                    break;
                case 'maintenance':
                    statusBadge = 'danger';
                    break;
                case 'reserved':
                    statusBadge = 'info';
                    break;
            }
            
            // Build occupant names
            let occupantNames = '-';
            if (room.occupants && room.occupants.length > 0) {
                occupantNames = room.occupants.map(occ => occ.occupant_name || 'Unknown').join(', ');
            }
            
            roomsHtml += `
                <tr>
                    <td><strong>${room.room_number}</strong></td>
                    <td><small class="text-muted">${room.category_name || '-'}</small></td>
                    <td><span class="badge bg-${statusBadge}">${statusLabel}</span></td>
                    <td class="text-center">${room.current_occupancy}/${room.capacity}</td>
                    <td><small>${occupantNames}</small></td>
                </tr>
            `;
        });
        
        roomsHtml += `
                    </tbody>
                </table>
            </div>
        `;
        
        $('#roomsGrid').html(roomsHtml);
        
        // Initialize DataTable for rooms
        $('#roomsTable').DataTable({
            order: [[0, 'asc']],
            pageLength: 25,
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip'
        });
    }

    function backToBuildingsView() {
        $('#floorsView').hide();
        $('#roomsView').hide();
        $('#overallStatsView').show();
        $('#buildingsGrid').show();
        currentBuildingId = null;
        currentFloorId = null;
    }

    function backToFloorsView() {
        $('#roomsView').hide();
        $('#floorsView').show();
        currentFloorId = null;
    }

    // Initialize DataTable for buildings on page load
    $(document).ready(function() {
        $('#buildingsTable').DataTable({
            order: [[0, 'asc']],
            pageLength: 25,
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip'
        });
    });

    </script>