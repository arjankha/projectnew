<?php
/**
 * Dispatch Ambulance for SOS Request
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
$pageTitle = "Dispatch Ambulance";

$request_id = $_GET['id'] ?? 0;

// Get request details
$stmt = $pdo->prepare("
    SELECT sr.*, 
           CASE WHEN sr.patient_id IS NOT NULL THEN CONCAT('Patient: ', p.first_name, ' ', p.last_name) 
                ELSE 'Non-Patient' END as patient_info
    FROM sos_requests sr
    LEFT JOIN patients p ON sr.patient_id = p.id
    WHERE sr.id = ?
");
$stmt->execute([$request_id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    header('Location: index.php');
    exit;
}

// Get available ambulances
$ambulances = $pdo->query("
    SELECT a.*, e.first_name, e.last_name, e.phone
    FROM ambulances a
    LEFT JOIN employees e ON a.driver_id = e.id
    WHERE a.status = 'available'
    ORDER BY a.vehicle_number
")->fetchAll(PDO::FETCH_ASSOC);

// Handle dispatch
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ambulance_id'])) {
    $ambulance_id = $_POST['ambulance_id'];
    $notes = $_POST['notes'] ?? '';
    
    // Update SOS request
    $stmt = $pdo->prepare("
        UPDATE sos_requests 
        SET status = 'dispatched', ambulance_id = ?, dispatched_at = NOW(), notes = ?
        WHERE id = ?
    ");
    $stmt->execute([$ambulance_id, $notes, $request_id]);
    
    // Update ambulance status
    $pdo->prepare("UPDATE ambulances SET status = 'on_route' WHERE id = ?")->execute([$ambulance_id]);
    
    $message = 'Ambulance dispatched successfully!';
    header('Location: index.php');
    exit;
}
?>

    <div class="page-header">
        <h4 class="page-title">Dispatch Ambulance - Request #<?= $request_id ?></h4>
        <ul class="breadcrumbs">
            <li class="nav-home"><a href="../index.php"><i class="flaticon-home"></i></a></li>
            <li class="separator"><i class="flaticon-right-arrow"></i></li>
            <li class="nav-item"><a href="index.php">Emergency Management</a></li>
            <li class="separator"><i class="flaticon-right-arrow"></i></li>
            <li class="nav-item"><a href="#">Dispatch</a></li>
        </ul>
    </div>

    <div class="row">
        <!-- Request Details -->
        <div class="col-md-6">
            <div class="card card-round">
                <div class="card-header">
                    <div class="card-head-row">
                        <div class="card-title"><i class="fas fa-exclamation-triangle text-danger me-2"></i>SOS Request Details</div>
                    </div>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th width="130">Caller:</th>
                            <td><strong><?= htmlspecialchars($request['caller_name']) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Phone:</th>
                            <td><a href="tel:<?= htmlspecialchars($request['caller_phone']) ?>"><?= htmlspecialchars($request['caller_phone']) ?></a></td>
                        </tr>
                        <tr>
                            <th>Type:</th>
                            <td><?= htmlspecialchars($request['patient_info']) ?></td>
                        </tr>
                        <tr>
                            <th>Location:</th>
                            <td>
                                <?= htmlspecialchars($request['location_address'] ?? 'No address provided') ?>
                                <?php if ($request['location_lat'] && $request['location_lng']): ?>
                                    <br><small class="text-muted">Lat: <?= $request['location_lat'] ?>, Lng: <?= $request['location_lng'] ?></small>
                                    <br><a href="https://maps.google.com/?q=<?= $request['location_lat'] ?>,<?= $request['location_lng'] ?>" target="_blank" class="btn btn-sm btn-outline-primary mt-1">
                                        <i class="fas fa-map-marker-alt"></i> View on Map
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Description:</th>
                            <td><?= nl2br(htmlspecialchars($request['description'] ?? 'None')) ?></td>
                        </tr>
                        <tr>
                            <th>Requested:</th>
                            <td><?= date('M d, Y h:i A', strtotime($request['created_at'])) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Dispatch Form -->
        <div class="col-md-6">
            <div class="card card-round">
                <div class="card-header">
                    <div class="card-head-row">
                        <div class="card-title"><i class="fas fa-truck-medical text-primary me-2"></i>Dispatch Ambulance</div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($ambulances)): ?>
                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i> No ambulances available at the moment.
                            <br><a href="ambulances.php" class="mt-2 d-inline-block">Manage Ambulances</a>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Select Ambulance *</label>
                                <select name="ambulance_id" class="form-select select2" required>
                                    <option value="">-- Choose Ambulance --</option>
                                    <?php foreach ($ambulances as $amb): ?>
                                        <option value="<?= $amb['id'] ?>">
                                            <?= htmlspecialchars($amb['vehicle_number']) ?>
                                            <?php if ($amb['first_name']): ?>
                                                - <?= htmlspecialchars($amb['first_name'] . ' ' . $amb['last_name']) ?>
                                                (<?= htmlspecialchars($amb['phone']) ?>)
                                            <?php else: ?>
                                                - No driver assigned
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Dispatch Notes</label>
                                <textarea name="notes" class="form-control" rows="4" placeholder="Any special instructions or notes..."></textarea>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-truck-medical me-2"></i>Dispatch Ambulance
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
