<?php
// assets-management/it-dashboard/rack-status.php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get rack status based on core switches
    $racks_stmt = $pdo->prepare("
        SELECT 
            f.floor_name, f.building,
            nr.id as rack_id, nr.rack_name, nr.room_no,
            cs.asset_tag as core_switch_tag, cs.name as core_switch_name,
            cna.ip_address as core_switch_ip, cna.last_ping_status as core_switch_status,
            cna.last_ping_time, cna.uptime_percentage,
            COUNT(a.id) as total_switches,
            SUM(CASE WHEN na.last_ping_status = 'Online' THEN 1 ELSE 0 END) as online_switches,
            SUM(CASE WHEN na.last_ping_status = 'Offline' THEN 1 ELSE 0 END) as offline_switches
        FROM floors f
        JOIN network_racks nr ON f.id = nr.floor_id
        LEFT JOIN assets cs ON nr.core_switch_id = cs.id AND cs.deleted_at IS NULL
        LEFT JOIN network_assets cna ON cs.id = cna.asset_id
        LEFT JOIN network_assets na ON nr.id = na.rack_id
        LEFT JOIN assets a ON na.asset_id = a.id AND a.deleted_at IS NULL
        WHERE nr.is_active = 1
        GROUP BY f.id, nr.id
        ORDER BY f.floor_number, nr.rack_name
    ");
    $racks_stmt->execute();
    $racks = $racks_stmt->fetchAll();
    
    // Get all switches in each rack
    foreach ($racks as &$rack) {
        $switches_stmt = $pdo->prepare("
            SELECT a.id, a.asset_tag, a.name, a.brand, a.model,
                   na.ip_address, na.mac_address, na.is_core_switch,
                   na.last_ping_status, na.last_ping_time, na.last_response_time,
                   at.name as asset_type
            FROM assets a
            JOIN network_assets na ON a.id = na.asset_id
            LEFT JOIN asset_types at ON a.type_id = at.id
            WHERE na.rack_id = ? AND a.deleted_at IS NULL
            ORDER BY na.is_core_switch DESC, a.name
        ");
        $switches_stmt->execute([$rack['rack_id']]);
        $rack['switches'] = $switches_stmt->fetchAll();
        
        // Determine rack status based on core switch
        $rack['rack_status'] = 'Unknown';
        if ($rack['core_switch_status']) {
            $rack['rack_status'] = $rack['core_switch_status'];
        }
    }
    
} catch (Exception $e) {
    $error_message = "Error loading rack status: " . $e->getMessage();
    $racks = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Rack Status - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../includes/favicon.php'; ?>

    <!-- Fonts and icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .rack-card {
            border-radius: 10px;
            border-left: 5px solid;
            transition: all 0.3s ease;
        }
        .rack-card.online { border-left-color: #28a745; background: linear-gradient(135deg, #d4edda 0%, #f8f9fa 100%); }
        .rack-card.offline { border-left-color: #dc3545; background: linear-gradient(135deg, #f8d7da 0%, #f8f9fa 100%); }
        .rack-card.unknown { border-left-color: #6c757d; background: linear-gradient(135deg, #e2e3e5 0%, #f8f9fa 100%); }
        
        .rack-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .switch-item {
            background: #f8f9fa;
            border-radius: 6px;
            padding: 0.5rem;
            margin-bottom: 0.25rem;
            border-left: 3px solid;
        }
        .switch-item.core { background: #fff3cd; border-left-color: #ffc107; font-weight: bold; }
        .switch-item.online { border-left-color: #28a745; }
        .switch-item.offline { border-left-color: #dc3545; }
        .switch-item.unknown { border-left-color: #6c757d; }
        
        .status-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
            animation: pulse 2s infinite;
        }
        .status-online { background-color: #28a745; }
        .status-offline { background-color: #dc3545; }
        .status-unknown { background-color: #6c757d; }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .floor-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-server me-2 text-primary"></i>Network Rack Status
                            </h3>
                            <h6 class="op-7 mb-2">Monitor network racks and switch status</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <button class="btn btn-warning btn-round me-2" onclick="refreshAll()">
                                <i class="fas fa-sync-alt me-2"></i>Refresh All
                            </button>
                            <a href="../add-asset.php" class="btn btn-primary btn-round">
                                <i class="fas fa-plus me-2"></i>Add Switch
                            </a>
                        </div>
                    </div>

                    <!-- Network Racks by Floor -->
                    <?php
                    $current_floor = '';
                    foreach ($racks as $rack):
                        $floor_identifier = $rack['floor_name'] . ' - ' . $rack['building'];
                        if ($current_floor != $floor_identifier):
                            $current_floor = $floor_identifier;
                    ?>
                    <div class="floor-header">
                        <h5 class="mb-0"><i class="fas fa-building me-2"></i><?php echo htmlspecialchars($current_floor); ?></h5>
                    </div>
                    <?php endif; ?>

                    <div class="row mb-3">
                        <div class="col-lg-6 col-xl-4">
                            <div class="card rack-card <?php echo strtolower($rack['rack_status']); ?>">
                                <div class="card-body">
                                    <!-- Rack Header -->
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <h6 class="fw-bold mb-1">
                                                <i class="fas fa-server me-2"></i>
                                                <?php echo htmlspecialchars($rack['rack_name']); ?>
                                            </h6>
                                            <?php if ($rack['room_no']): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($rack['room_no']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <span class="badge bg-<?php echo $rack['rack_status'] === 'Online' ? 'success' : ($rack['rack_status'] === 'Offline' ? 'danger' : 'secondary'); ?>">
                                            <?php echo $rack['rack_status']; ?>
                                        </span>
                                    </div>

                                    <!-- Core Switch Info -->
                                    <?php if ($rack['core_switch_tag']): ?>
                                    <div class="mb-3 p-2" style="background: #e3f2fd; border-radius: 6px;">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><i class="fas fa-crown me-1 text-warning"></i>Core Switch</strong>
                                                <div class="small"><?php echo htmlspecialchars($rack['core_switch_tag']); ?></div>
                                                <div class="small text-muted"><?php echo htmlspecialchars($rack['core_switch_ip']); ?></div>
                                            </div>
                                            <span class="status-indicator status-<?php echo strtolower($rack['core_switch_status'] ?? 'unknown'); ?>"></span>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Switch Statistics -->
                                    <div class="row text-center mb-3">
                                        <div class="col-4">
                                            <div class="fw-bold text-primary"><?php echo $rack['total_switches']; ?></div>
                                            <small class="text-muted">Total</small>
                                        </div>
                                        <div class="col-4">
                                            <div class="fw-bold text-success"><?php echo $rack['online_switches']; ?></div>
                                            <small class="text-muted">Online</small>
                                        </div>
                                        <div class="col-4">
                                            <div class="fw-bold text-danger"><?php echo $rack['offline_switches']; ?></div>
                                            <small class="text-muted">Offline</small>
                                        </div>
                                    </div>

                                    <!-- Switches List -->
                                    <div class="switches-list">
                                        <h6 class="small fw-bold mb-2">Switches in Rack:</h6>
                                        <?php if (empty($rack['switches'])): ?>
                                        <div class="text-muted small">No switches assigned</div>
                                        <?php else: ?>
                                        <?php foreach ($rack['switches'] as $switch): ?>
                                        <div class="switch-item <?php echo $switch['is_core_switch'] ? 'core' : strtolower($switch['last_ping_status'] ?? 'unknown'); ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <div class="small fw-bold">
                                                        <?php if ($switch['is_core_switch']): ?>
                                                        <i class="fas fa-crown me-1 text-warning"></i>
                                                        <?php endif; ?>
                                                        <?php echo htmlspecialchars($switch['asset_tag']); ?>
                                                    </div>
                                                    <div class="small text-muted"><?php echo htmlspecialchars($switch['ip_address']); ?></div>
                                                </div>
                                                <div class="text-end">
                                                    <span class="status-indicator status-<?php echo strtolower($switch['last_ping_status'] ?? 'unknown'); ?>"></span>
                                                    <?php if ($switch['last_response_time']): ?>
                                                    <div class="small"><?php echo number_format($switch['last_response_time'], 1); ?>ms</div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Actions -->
                                    <div class="mt-3 d-flex gap-2">
                                        <button class="btn btn-outline-primary btn-sm" onclick="pingRack(<?php echo $rack['rack_id']; ?>)">
                                            <i class="fas fa-wifi me-1"></i>Ping All
                                        </button>
                                        <button class="btn btn-outline-info btn-sm" onclick="viewRackDetails(<?php echo $rack['rack_id']; ?>)">
                                            <i class="fas fa-eye me-1"></i>Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php endforeach; ?>

                    <?php if (empty($racks)): ?>
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle me-2"></i>No Network Racks Found</h5>
                        <p class="mb-0">Start by adding network switches and assigning them to racks.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Footer -->
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Include centralized JS functionality -->
    <?php include '../includes/footer-js.php'; ?>

    <script>
    function refreshAll() {
        location.reload();
    }
    
    function pingRack(rackId) {
        // Implement rack ping functionality
        $.ajax({
            url: '../ajax/ping-rack.php',
            method: 'POST',
            data: { rack_id: rackId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error pinging rack: ' + response.message);
                }
            }
        });
    }
    
    function viewRackDetails(rackId) {
        window.open('rack-details.php?id=' + rackId, '_blank');
    }
    
    // Auto refresh every 30 seconds
    setInterval(function() {
        refreshAll();
    }, 30000);
    </script>

</body>
</html>