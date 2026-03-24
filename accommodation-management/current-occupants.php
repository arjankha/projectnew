<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission to view occupants
if (!checkUserPermission('accommodation.view_occupancy')) {
    include '../403.php';
    exit;
}

$error_message = '';
$occupants = [];
$buildings = [];
$stats = [
    'total_occupants' => 0,
    'students' => 0,
    'staff' => 0,
    'guests' => 0
];

try {
    $pdo = getDatabaseConnection();
    
    // Get filter values
    $filter_building = $_GET['building'] ?? '';
    $filter_type = $_GET['type'] ?? '';
    $search = $_GET['search'] ?? '';
    
    // Fetch buildings for filter
    $buildings = $pdo->query("
        SELECT DISTINCT b.id, b.name 
        FROM buildings b
        INNER JOIN accommodation_rooms r ON b.id = r.building_id
        WHERE r.is_active = 1
        ORDER BY b.name
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Build query for current occupants (active bookings)
    $query = "
        SELECT 
            b.id as booking_id,
            b.booking_type,
            b.occupant_name,
            b.occupant_id,
            b.occupant_phone,
            b.occupant_email,
            b.check_in_date,
            b.check_out_date,
            b.booking_status,
            b.notes,
            r.id as room_id,
            r.room_number,
            r.capacity,
            bld.name as building_name,
            f.floor_name,
            c.name as category_name,
            b.occupant_name as full_name,
            b.occupant_phone as phone,
            b.occupant_email as email,
            b.occupant_id as id_number,
            DATEDIFF(CURDATE(), b.check_in_date) as days_stayed
        FROM accommodation_bookings b
        INNER JOIN accommodation_rooms r ON b.room_id = r.id
        LEFT JOIN buildings bld ON r.building_id = bld.id
        LEFT JOIN floors f ON r.floor_id = f.id
        LEFT JOIN accommodation_categories c ON r.category_id = c.id
        WHERE b.booking_status = 'active'
        AND r.is_active = 1
    ";
    
    $params = [];
    
    if ($filter_building) {
        $query .= " AND r.building_id = ?";
        $params[] = $filter_building;
    }
    
    if ($filter_type) {
        $query .= " AND b.booking_type = ?";
        $params[] = $filter_type;
    }
    
    if ($search) {
        $query .= " AND (b.occupant_name LIKE ? OR r.room_number LIKE ? OR b.occupant_phone LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $query .= " ORDER BY bld.name, f.floor_number, r.room_number";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $occupants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $statsQuery = $pdo->query("
        SELECT 
            COUNT(*) as total_occupants,
            SUM(CASE WHEN booking_type = 'student' THEN 1 ELSE 0 END) as students,
            SUM(CASE WHEN booking_type = 'staff' THEN 1 ELSE 0 END) as staff,
            SUM(CASE WHEN booking_type = 'guest' THEN 1 ELSE 0 END) as guests
        FROM accommodation_bookings
        WHERE booking_status = 'active'
    ");
    $stats = $statsQuery->fetch(PDO::FETCH_ASSOC) ?: $stats;
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
}

$pageTitle = "Current Occupants";
?>

<style>
    .occupant-card {
        border-left: 4px solid #007bff;
        transition: all 0.3s ease;
    }
    .occupant-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    .occupant-card.type-student { border-left-color: #28a745; }
    .occupant-card.type-staff { border-left-color: #17a2b8; }
    .occupant-card.type-guest { border-left-color: #ffc107; }
    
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
    .stat-card.bg-warning { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%) !important; }
    
    .badge-student { background-color: #28a745; }
    .badge-staff { background-color: #17a2b8; }
    .badge-guest { background-color: #ffc107; color: #212529; }
    
    .room-info {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 10px;
    }
    
    .contact-info a {
        color: #007bff;
        text-decoration: none;
    }
    .contact-info a:hover {
        text-decoration: underline;
    }
</style>

<div class="page-header">
    <h3 class="fw-bold mb-3">Current Occupants</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home">
            <a href="<?php echo url('index.php'); ?>"><i class="icon-home"></i></a>
        </li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="index.php">Accommodation</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item">Current Occupants</li>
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
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card stat-card bg-primary text-white">
            <div class="card-body text-center py-4">
                <i class="fas fa-users fa-2x mb-2"></i>
                <h2 class="mb-0"><?= $stats['total_occupants'] ?></h2>
                <small>Total Occupants</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card stat-card bg-success text-white">
            <div class="card-body text-center py-4">
                <i class="fas fa-user-graduate fa-2x mb-2"></i>
                <h2 class="mb-0"><?= $stats['students'] ?></h2>
                <small>Students</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card stat-card bg-info text-white">
            <div class="card-body text-center py-4">
                <i class="fas fa-user-tie fa-2x mb-2"></i>
                <h2 class="mb-0"><?= $stats['staff'] ?></h2>
                <small>Staff</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card stat-card bg-warning text-white">
            <div class="card-body text-center py-4">
                <i class="fas fa-user fa-2x mb-2"></i>
                <h2 class="mb-0"><?= $stats['guests'] ?></h2>
                <small>Guests</small>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filter Occupants</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Building</label>
                <select name="building" class="form-select">
                    <option value="">All Buildings</option>
                    <?php foreach ($buildings as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= $filter_building == $b['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Occupant Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="student" <?= $filter_type == 'student' ? 'selected' : '' ?>>Students</option>
                    <option value="staff" <?= $filter_type == 'staff' ? 'selected' : '' ?>>Staff</option>
                    <option value="guest" <?= $filter_type == 'guest' ? 'selected' : '' ?>>Guests</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Name, Room, Phone..." 
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2"><i class="fas fa-search"></i> Search</button>
                <a href="current-occupants.php" class="btn btn-secondary"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Occupants Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0"><i class="fas fa-bed me-2"></i>Current Occupants (<?= count($occupants) ?>)</h5>
        <div>
            <button class="btn btn-sm btn-outline-success" onclick="exportToExcel()">
                <i class="fas fa-file-excel me-1"></i>Export
            </button>
            <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                <i class="fas fa-print me-1"></i>Print
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($occupants)): ?>
        <div class="text-center py-5">
            <i class="fas fa-bed fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No Current Occupants</h5>
            <p class="text-muted">There are no active bookings at the moment.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table id="occupantsTable" class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Room</th>
                        <th>Building / Floor</th>
                        <th>Occupant</th>
                        <th>Type</th>
                        <th>Contact</th>
                        <th>Check-in</th>
                        <th>Duration</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($occupants as $occ): ?>
                    <tr>
                        <td>
                            <strong class="text-primary"><?= htmlspecialchars($occ['room_number']) ?></strong>
                            <br><small class="text-muted"><?= htmlspecialchars($occ['category_name'] ?? 'N/A') ?></small>
                        </td>
                        <td>
                            <?= htmlspecialchars($occ['building_name']) ?>
                            <br><small class="text-muted"><?= htmlspecialchars($occ['floor_name']) ?></small>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($occ['full_name'] ?: $occ['occupant_name']) ?></strong>
                            <?php if ($occ['id_number']): ?>
                            <br><small class="text-muted">ID: <?= htmlspecialchars($occ['id_number']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?= $occ['booking_type'] ?>">
                                <?= ucfirst($occ['booking_type']) ?>
                            </span>
                        </td>
                        <td class="contact-info">
                            <?php if ($occ['phone']): ?>
                            <a href="tel:<?= htmlspecialchars($occ['phone']) ?>">
                                <i class="fas fa-phone me-1"></i><?= htmlspecialchars($occ['phone']) ?>
                            </a><br>
                            <?php endif; ?>
                            <?php if ($occ['email']): ?>
                            <small><a href="mailto:<?= htmlspecialchars($occ['email']) ?>">
                                <i class="fas fa-envelope me-1"></i><?= htmlspecialchars($occ['email']) ?>
                            </a></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= date('M d, Y', strtotime($occ['check_in_date'])) ?>
                            <?php if ($occ['check_out_date']): ?>
                            <br><small class="text-muted">Expected: <?= date('M d, Y', strtotime($occ['check_out_date'])) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-secondary"><?= $occ['days_stayed'] ?> days</span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" onclick="viewDetails(<?= $occ['booking_id'] ?>)" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if (checkUserPermission('accommodation.approve_bookings')): ?>
                                <a href="booking-approval.php?checkout=<?= $occ['booking_id'] ?>" class="btn btn-outline-warning" title="Check Out">
                                    <i class="fas fa-sign-out-alt"></i>
                                </a>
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

<!-- Details Modal -->
<div class="modal fade" id="detailsModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user me-2"></i>Occupant Details</h5>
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
    
    $('#occupantsTable').DataTable({
        pageLength: 25,
        order: [[1, 'asc'], [0, 'asc']],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Quick search..."
        }
    });
}

function viewDetails(bookingId) {
    var $ = jQuery;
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
                            <h6 class="text-primary"><i class="fas fa-user me-2"></i>Occupant Information</h6>
                            <table class="table table-sm">
                                <tr><th width="40%">Name</th><td>${b.occupant_name || 'N/A'}</td></tr>
                                <tr><th>Type</th><td><span class="badge badge-${b.booking_type}">${b.booking_type}</span></td></tr>
                                <tr><th>Phone</th><td>${b.occupant_phone || 'N/A'}</td></tr>
                                <tr><th>Email</th><td>${b.occupant_email || 'N/A'}</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="fas fa-door-open me-2"></i>Room Information</h6>
                            <table class="table table-sm">
                                <tr><th width="40%">Room</th><td>${b.room_number}</td></tr>
                                <tr><th>Building</th><td>${b.building_name}</td></tr>
                                <tr><th>Floor</th><td>${b.floor_name}</td></tr>
                                <tr><th>Category</th><td>${b.category_name || 'N/A'}</td></tr>
                            </table>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="fas fa-calendar me-2"></i>Booking Dates</h6>
                            <table class="table table-sm">
                                <tr><th width="40%">Check-in</th><td>${b.check_in_date}</td></tr>
                                <tr><th>Check-out</th><td>${b.check_out_date || 'Not specified'}</td></tr>
                                <tr><th>Status</th><td><span class="badge bg-success">${b.booking_status}</span></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            ${b.notes ? `<h6 class="text-primary"><i class="fas fa-sticky-note me-2"></i>Notes</h6><p>${b.notes}</p>` : ''}
                        </div>
                    </div>
                `;
                $('#detailsContent').html(html);
            } else {
                $('#detailsContent').html('<div class="alert alert-danger">Error loading details</div>');
            }
        })
        .catch(error => {
            $('#detailsContent').html('<div class="alert alert-danger">Error loading details</div>');
        });
}

function exportToExcel() {
    window.location.href = 'ajax/export_occupants.php?' + window.location.search.substring(1);
}
</script>
