<?php
/**
 * View SOS Request Details
 */
include '../includes/initial.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

require_once __DIR__ . '/../includes/permission_check.php';
if (!checkUserPermission('emergency.access')) {
    include '../403.php';
    exit;
}

$pdo = getDatabaseConnection();
$pageTitle = "SOS Request Details";

$request_id = $_GET['id'] ?? 0;

// Get request details
$stmt = $pdo->prepare("
    SELECT sr.*, 
           a.vehicle_number,
           e.first_name as driver_first_name,
           e.last_name as driver_last_name,
           e.phone as driver_phone,
           p.first_name as patient_first_name,
           p.last_name as patient_last_name
    FROM sos_requests sr
    LEFT JOIN ambulances a ON sr.ambulance_id = a.id
    LEFT JOIN employees e ON a.driver_id = e.id
    LEFT JOIN patients p ON sr.patient_id = p.id
    WHERE sr.id = ?
");
$stmt->execute([$request_id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    header('Location: index.php');
    exit;
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'complete') {
        $pdo->prepare("UPDATE sos_requests SET status = 'completed', completed_at = NOW() WHERE id = ?")->execute([$request_id]);
        if ($request['ambulance_id']) {
            $pdo->prepare("UPDATE ambulances SET status = 'available' WHERE id = ?")->execute([$request['ambulance_id']]);
        }
        header('Location: view-request.php?id=' . $request_id);
        exit;
    } elseif ($action === 'cancel') {
        $pdo->prepare("UPDATE sos_requests SET status = 'cancelled' WHERE id = ?")->execute([$request_id]);
        if ($request['ambulance_id']) {
            $pdo->prepare("UPDATE ambulances SET status = 'available' WHERE id = ?")->execute([$request['ambulance_id']]);
        }
        header('Location: view-request.php?id=' . $request_id);
        exit;
    }
}

$status_badges = [
    'pending' => 'danger',
    'dispatched' => 'warning',
    'completed' => 'success',
    'cancelled' => 'secondary'
];
?>

    <div class="page-header">
        <h4 class="page-title">SOS Request #<?= $request_id ?></h4>
        <ul class="breadcrumbs">
            <li class="nav-home"><a href="../index.php"><i class="flaticon-home"></i></a></li>
            <li class="separator"><i class="flaticon-right-arrow"></i></li>
            <li class="nav-item"><a href="index.php">Emergency Management</a></li>
            <li class="separator"><i class="flaticon-right-arrow"></i></li>
            <li class="nav-item"><a href="#">Request #<?= $request_id ?></a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card card-round">
                <div class="card-header">
                    <div class="card-head-row">
                        <div class="card-title">Request Information</div>
                        <div class="card-tools">
                            <span class="badge bg-<?= $status_badges[$request['status']] ?? 'secondary' ?> fs-6">
                                <?= ucfirst($request['status']) ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-2"><i class="fas fa-user me-1"></i> Caller Information</h6>
                            <p class="mb-1"><strong>Name:</strong> <?= htmlspecialchars($request['caller_name']) ?></p>
                            <p class="mb-1"><strong>Phone:</strong> <a href="tel:<?= htmlspecialchars($request['caller_phone']) ?>"><?= htmlspecialchars($request['caller_phone']) ?></a></p>
                            <p class="mb-1">
                                <strong>Type:</strong> 
                                <?php if ($request['patient_id']): ?>
                                    <span class="badge bg-info">Registered Patient</span>
                                    <br><?= htmlspecialchars($request['patient_first_name'] . ' ' . $request['patient_last_name']) ?>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Non-Patient</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="text-muted mb-2"><i class="fas fa-map-marker-alt me-1"></i> Location</h6>
                            <?php if ($request['location_address']): ?>
                                <p class="mb-1"><?= nl2br(htmlspecialchars($request['location_address'])) ?></p>
                            <?php endif; ?>
                            <?php if ($request['location_lat'] && $request['location_lng']): ?>
                                <p class="mb-1">
                                    <small class="text-muted">
                                        Coordinates: <?= $request['location_lat'] ?>, <?= $request['location_lng'] ?>
                                    </small>
                                </p>
                                <a href="https://maps.google.com/?q=<?= $request['location_lat'] ?>,<?= $request['location_lng'] ?>" 
                                   target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-map-marker-alt"></i> Open in Google Maps
                                </a>
                            <?php else: ?>
                                <p class="text-muted">No location data available</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($request['description']): ?>
                    <div class="mb-3">
                        <h6 class="text-muted"><i class="fas fa-comment me-1"></i> Description</h6>
                        <p><?= nl2br(htmlspecialchars($request['description'])) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ($request['ambulance_id']): ?>
                    <div class="mb-3">
                        <h6 class="text-muted"><i class="fas fa-ambulance me-1"></i> Assigned Ambulance</h6>
                        <p class="mb-1"><strong>Vehicle:</strong> <?= htmlspecialchars($request['vehicle_number']) ?></p>
                        <?php if ($request['driver_first_name']): ?>
                            <p class="mb-1">
                                <strong>Driver:</strong> 
                                <?= htmlspecialchars($request['driver_first_name'] . ' ' . $request['driver_last_name']) ?>
                                (<a href="tel:<?= htmlspecialchars($request['driver_phone']) ?>"><?= htmlspecialchars($request['driver_phone']) ?></a>)
                            </p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($request['notes']): ?>
                    <div class="mb-0">
                        <h6 class="text-muted"><i class="fas fa-sticky-note me-1"></i> Notes</h6>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($request['notes'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-round">
                <div class="card-header">
                    <div class="card-title">Timeline</div>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-icon bg-danger"><i class="fas fa-phone-alt"></i></div>
                            <div class="timeline-content">
                                <h6>Request Received</h6>
                                <small><?= date('M d, Y h:i A', strtotime($request['created_at'])) ?></small>
                            </div>
                        </div>

                        <?php if ($request['dispatched_at']): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon bg-warning"><i class="fas fa-truck-medical"></i></div>
                            <div class="timeline-content">
                                <h6>Ambulance Dispatched</h6>
                                <small><?= date('M d, Y h:i A', strtotime($request['dispatched_at'])) ?></small>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($request['completed_at']): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon bg-success"><i class="fas fa-check-circle"></i></div>
                            <div class="timeline-content">
                                <h6>Completed</h6>
                                <small><?= date('M d, Y h:i A', strtotime($request['completed_at'])) ?></small>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($request['status'] === 'pending'): ?>
            <div class="card card-round mt-3">
                <div class="card-header">
                    <div class="card-title">Actions</div>
                </div>
                <div class="card-body">
                    <a href="dispatch.php?id=<?= $request_id ?>" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-truck-medical me-2"></i>Dispatch Ambulance
                    </a>
                    <form method="POST" onsubmit="return confirm('Cancel this request?')">
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="fas fa-times me-2"></i>Cancel Request
                        </button>
                    </form>
                </div>
            </div>
            <?php elseif ($request['status'] === 'dispatched'): ?>
            <div class="card card-round mt-3">
                <div class="card-header">
                    <div class="card-title">Actions</div>
                </div>
                <div class="card-body">
                    <form method="POST" onsubmit="return confirm('Mark this request as completed?')">
                        <input type="hidden" name="action" value="complete">
                        <button type="submit" class="btn btn-success w-100 mb-2">
                            <i class="fas fa-check me-2"></i>Mark as Completed
                        </button>
                    </form>
                    <form method="POST" onsubmit="return confirm('Cancel this request?')">
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="fas fa-times me-2"></i>Cancel Request
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

<style>
.timeline {
    position: relative;
    padding-left: 40px;
}
.timeline-item {
    position: relative;
    padding-bottom: 20px;
}
.timeline-icon {
    position: absolute;
    left: -40px;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 12px;
}
.timeline-item:not(:last-child):before {
    content: '';
    position: absolute;
    left: -25px;
    top: 30px;
    height: calc(100% - 10px);
    width: 2px;
    background: #ddd;
}
.timeline-content h6 {
    margin: 0;
    font-size: 14px;
}
.timeline-content small {
    color: #666;
}
</style>
