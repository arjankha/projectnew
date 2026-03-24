<?php
/**
 * Emergency & SOS Management Dashboard
 */
include '../includes/initial.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Check permission
require_once __DIR__ . '/../includes/permission_check.php';
if (!checkUserPermission('emergency.access')) {
    include '../403.php';
    exit;
}

$pdo = getDatabaseConnection();
$pageTitle = "Emergency & SOS Management";

// Get statistics
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'dispatched' THEN 1 ELSE 0 END) as dispatched,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today
    FROM sos_requests
")->fetch(PDO::FETCH_ASSOC);

$ambulance_stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
        SUM(CASE WHEN status = 'on_route' THEN 1 ELSE 0 END) as on_route,
        SUM(CASE WHEN status = 'busy' THEN 1 ELSE 0 END) as busy
    FROM ambulances
")->fetch(PDO::FETCH_ASSOC);

// Recent SOS requests
$recent_requests = $pdo->query("
    SELECT sr.*, a.vehicle_number, e.first_name, e.last_name
    FROM sos_requests sr
    LEFT JOIN ambulances a ON sr.ambulance_id = a.id
    LEFT JOIN employees e ON a.driver_id = e.id
    ORDER BY sr.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

    <div class="page-header">
        <h4 class="page-title">Emergency & SOS Management</h4>
        <ul class="breadcrumbs">
            <li class="nav-home"><a href="../index.php"><i class="flaticon-home"></i></a></li>
            <li class="separator"><i class="flaticon-right-arrow"></i></li>
            <li class="nav-item"><a href="#">Emergency Management</a></li>
        </ul>
    </div>

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-sm-6 col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-danger bubble-shadow-small">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                        </div>
                        <div class="col col-stats ms-3 ms-sm-0">
                            <div class="numbers">
                                <p class="card-category">Pending Requests</p>
                                <h4 class="card-title"><?= $stats['pending'] ?? 0 ?></h4>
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
                                <i class="fas fa-truck-medical"></i>
                            </div>
                        </div>
                        <div class="col col-stats ms-3 ms-sm-0">
                            <div class="numbers">
                                <p class="card-category">Dispatched</p>
                                <h4 class="card-title"><?= $stats['dispatched'] ?? 0 ?></h4>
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
                                <p class="card-category">Today's Requests</p>
                                <h4 class="card-title"><?= $stats['today'] ?? 0 ?></h4>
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
                                <i class="fas fa-ambulance"></i>
                            </div>
                        </div>
                        <div class="col col-stats ms-3 ms-sm-0">
                            <div class="numbers">
                                <p class="card-category">Available Ambulances</p>
                                <h4 class="card-title"><?= $ambulance_stats['available'] ?? 0 ?> / <?= $ambulance_stats['total'] ?? 0 ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="row">
        <div class="col-md-6">
            <div class="card card-round">
                <div class="card-body py-4 text-center">
                    <a href="ambulances.php" class="btn btn-primary btn-lg"><i class="fas fa-ambulance me-2"></i>Manage Ambulances</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-round">
                <div class="card-body py-4 text-center">
                    <a href="emergency-contacts.php" class="btn btn-info btn-lg"><i class="fas fa-phone-alt me-2"></i>Emergency Contacts</a>
                </div>
            </div>
        </div>
    </div>

    <!-- SOS Requests Table -->
    <div class="card card-round">
        <div class="card-header">
            <div class="card-head-row">
                <div class="card-title">SOS Requests</div>
                <div class="card-tools">
                    <span class="badge bg-danger"><?= $stats['pending'] ?? 0 ?> Pending</span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="sosRequestsTable" class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Caller</th>
                            <th>Phone</th>
                            <th>Location</th>
                            <th>Ambulance</th>
                            <th>Status</th>
                            <th>Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_requests as $req): ?>
                        <tr>
                            <td>#<?= $req['id'] ?></td>
                            <td><?= htmlspecialchars($req['caller_name']) ?></td>
                            <td><?= htmlspecialchars($req['caller_phone']) ?></td>
                            <td>
                                <?php if ($req['location_address']): ?>
                                    <?= htmlspecialchars(substr($req['location_address'], 0, 30)) ?>...
                                <?php else: ?>
                                    <span class="text-muted">No address</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($req['vehicle_number']): ?>
                                    <?= htmlspecialchars($req['vehicle_number']) ?>
                                    <?php if ($req['first_name']): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($req['first_name']) ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $badge_class = [
                                    'pending' => 'danger',
                                    'dispatched' => 'warning',
                                    'completed' => 'success',
                                    'cancelled' => 'secondary'
                                ];
                                $class = $badge_class[$req['status']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?= $class ?>"><?= ucfirst($req['status']) ?></span>
                            </td>
                            <td><?= date('M d, Y h:i A', strtotime($req['created_at'])) ?></td>
                            <td>
                                <a href="view-request.php?id=<?= $req['id'] ?>" class="btn btn-sm btn-info" title="View"><i class="fas fa-eye"></i></a>
                                <?php if ($req['status'] == 'pending'): ?>
                                <a href="dispatch.php?id=<?= $req['id'] ?>" class="btn btn-sm btn-primary" title="Dispatch"><i class="fas fa-truck-medical"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<script>
$(document).ready(function() {
    $('#sosRequestsTable').DataTable({
        responsive: true,
        pageLength: 10,
        order: [[0, 'desc']],
        language: {
            emptyTable: "No SOS requests yet"
        }
    });
});
</script>
