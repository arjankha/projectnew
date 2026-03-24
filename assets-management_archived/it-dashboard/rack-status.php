
<?php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

try {
    $pdo = getDatabaseConnection();

    // Get all network racks with their details
    $racks_stmt = $pdo->prepare("
        SELECT 
            nr.*,
            f.floor_name,
            f.building,
            f.floor_number,
            cs.name as core_switch_name,
            cs.asset_tag as core_switch_tag,
            na_cs.ip_address as core_switch_ip,
            na_cs.last_ping_status as core_switch_status,
            COUNT(DISTINCT a.id) as total_assets,
            COUNT(DISTINCT CASE WHEN na.last_ping_status = 'Online' THEN a.id END) as online_assets,
            COUNT(DISTINCT CASE WHEN na.last_ping_status = 'Offline' THEN a.id END) as offline_assets
        FROM network_racks nr
        LEFT JOIN floors f ON nr.floor_id = f.id
        LEFT JOIN assets cs ON nr.core_switch_id = cs.id
        LEFT JOIN network_assets na_cs ON cs.id = na_cs.asset_id
        LEFT JOIN network_assets na ON na.rack_id = nr.id
        LEFT JOIN assets a ON na.asset_id = a.id AND a.deleted_at IS NULL
        WHERE nr.is_active = 1
        GROUP BY nr.id
        ORDER BY f.floor_number, f.floor_name, nr.rack_name
    ");
    $racks_stmt->execute();
    $racks = $racks_stmt->fetchAll();

    // Get overall statistics
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT nr.id) as total_racks,
            COUNT(DISTINCT CASE WHEN nr.core_switch_id IS NOT NULL THEN nr.id END) as racks_with_core_switch,
            COUNT(DISTINCT a.id) as total_network_assets,
            COUNT(DISTINCT CASE WHEN na.last_ping_status = 'Online' THEN a.id END) as online_assets,
            COUNT(DISTINCT CASE WHEN na.last_ping_status = 'Offline' THEN a.id END) as offline_assets
        FROM network_racks nr
        LEFT JOIN network_assets na ON na.rack_id = nr.id
        LEFT JOIN assets a ON na.asset_id = a.id AND a.deleted_at IS NULL
        WHERE nr.is_active = 1
    ");
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch();

    // Group racks by floor
    $floors = [];
    foreach ($racks as $rack) {
        $floor_key = $rack['floor_id'] ?: 'unassigned';
        if (!isset($floors[$floor_key])) {
            $floors[$floor_key] = [
                'floor_name' => $rack['floor_name'] ?: 'Unassigned',
                'building' => $rack['building'] ?: '',
                'floor_number' => $rack['floor_number'] ?: '',
                'racks' => []
            ];
        }
        $floors[$floor_key]['racks'][] = $rack;
    }

} catch (Exception $e) {
    $error_message = "Error loading rack status: " . $e->getMessage();
    $racks = [];
    $floors = [];
    $stats = [
        'total_racks' => 0,
        'racks_with_core_switch' => 0,
        'total_network_assets' => 0,
        'online_assets' => 0,
        'offline_assets' => 0
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Network Rack Status - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <style>
        .rack-card {
            border-radius: 15px;
            transition: all 0.3s ease;
            border-left: 5px solid;
        }
        .rack-card.online {
            border-left-color: #28a745;
            background: linear-gradient(135deg, #d4edda 0%, #f8f9fa 100%);
        }
        .rack-card.offline {
            border-left-color: #dc3545;
            background: linear-gradient(135deg, #f8d7da 0%, #f8f9fa 100%);
        }
        .rack-card.mixed {
            border-left-color: #ffc107;
            background: linear-gradient(135deg, #fff3cd 0%, #f8f9fa 100%);
        }
        .rack-card.no-switch {
            border-left-color: #6c757d;
            background: linear-gradient(135deg, #e2e3e5 0%, #f8f9fa 100%);
        }
        .rack-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .floor-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 4px solid #007bff;
        }
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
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
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
        }
        .rack-status-summary {
            font-size: 0.85rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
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
                            <h6 class="op-7 mb-2">Monitor network rack health and core switch status</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="manage-floors.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-cog me-2"></i>Manage Racks
                            </a>
                            <a href="networkdashboard.php" class="btn btn-primary btn-round">
                                <i class="fas fa-network-wired me-2"></i>Network Dashboard
                            </a>
                        </div>
                    </div>

                    <!-- Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stats-card p-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-server fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1"><?php echo $stats['total_racks']; ?></h4>
                                        <p class="mb-0">Total Racks</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card text-white" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3">
                                            <i class="fas fa-check-circle fa-2x"></i>
                                        </div>
                                        <div>
                                            <h4 class="mb-1"><?php echo $stats['racks_with_core_switch']; ?></h4>
                                            <p class="mb-0">With Core Switch</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card text-white" style="background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3">
                                            <i class="fas fa-network-wired fa-2x"></i>
                                        </div>
                                        <div>
                                            <h4 class="mb-1"><?php echo $stats['online_assets']; ?></h4>
                                            <p class="mb-0">Online Assets</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card text-white" style="background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3">
                                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                                        </div>
                                        <div>
                                            <h4 class="mb-1"><?php echo $stats['offline_assets']; ?></h4>
                                            <p class="mb-0">Offline Assets</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Floors and Racks -->
                    <?php foreach ($floors as $floor_data): ?>
                    <div class="floor-section">
                        <h5 class="mb-3">
                            <i class="fas fa-building me-2"></i>
                            <?php echo htmlspecialchars($floor_data['floor_name']); ?>
                            <?php if ($floor_data['building']): ?>
                            <small class="text-muted">- <?php echo htmlspecialchars($floor_data['building']); ?></small>
                            <?php endif; ?>
                            <span class="badge bg-primary ms-2"><?php echo count($floor_data['racks']); ?> racks</span>
                        </h5>
                        
                        <div class="row">
                            <?php foreach ($floor_data['racks'] as $rack): ?>
                            <?php
                            // Determine rack status
                            $rack_status = 'no-switch';
                            if ($rack['core_switch_id']) {
                                if ($rack['total_assets'] == 0) {
                                    $rack_status = 'online'; // Core switch present but no other assets
                                } elseif ($rack['offline_assets'] == 0) {
                                    $rack_status = 'online'; // All assets online
                                } elseif ($rack['online_assets'] == 0) {
                                    $rack_status = 'offline'; // All assets offline
                                } else {
                                    $rack_status = 'mixed'; // Mix of online/offline assets
                                }
                            }
                            ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card rack-card <?php echo $rack_status; ?>">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($rack['rack_name']); ?></h6>
                                                <?php if ($rack['rack_location']): ?>
                                                <small class="text-muted"><?php echo htmlspecialchars($rack['rack_location']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-end">
                                                <?php if ($rack['core_switch_id']): ?>
                                                <span class="status-indicator status-<?php echo strtolower($rack['core_switch_status'] ?? 'unknown'); ?>"></span>
                                                <?php else: ?>
                                                <span class="badge bg-warning">No Core Switch</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if ($rack['core_switch_id']): ?>
                                        <div class="mb-2">
                                            <small class="text-muted">Core Switch:</small>
                                            <div class="fw-bold small"><?php echo htmlspecialchars($rack['core_switch_name']); ?></div>
                                            <?php if ($rack['core_switch_ip']): ?>
                                            <div class="small text-muted"><?php echo htmlspecialchars($rack['core_switch_ip']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>

                                        <div class="row text-center mb-2">
                                            <div class="col-4">
                                                <div class="small text-muted">Total</div>
                                                <div class="fw-bold"><?php echo $rack['total_assets']; ?></div>
                                            </div>
                                            <div class="col-4">
                                                <div class="small text-muted">Online</div>
                                                <div class="fw-bold text-success"><?php echo $rack['online_assets']; ?></div>
                                            </div>
                                            <div class="col-4">
                                                <div class="small text-muted">Offline</div>
                                                <div class="fw-bold text-danger"><?php echo $rack['offline_assets']; ?></div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center">
                                            <?php if ($rack['rack_capacity']): ?>
                                            <small class="text-muted">Capacity: <?php echo $rack['rack_capacity']; ?>U</small>
                                            <?php else: ?>
                                            <small class="text-muted">Capacity: Not specified</small>
                                            <?php endif; ?>
                                            
                                            <div>
                                                <button class="btn btn-outline-primary btn-sm" onclick="viewRackDetails(<?php echo $rack['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($rack['core_switch_id'] && $rack['core_switch_ip']): ?>
                                                <button class="btn btn-outline-success btn-sm" onclick="pingCoreSwitch(<?php echo $rack['core_switch_id']; ?>)">
                                                    <i class="fas fa-satellite-dish"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php if (empty($floors)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-server fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Network Racks Found</h5>
                            <p class="text-muted">Start by adding floors and network racks to your infrastructure.</p>
                            <a href="manage-floors.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add Network Racks
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
        function viewRackDetails(rackId) {
            // You can implement a modal or redirect to detailed view
            window.open(`rack-floor.php?rack_id=${rackId}`, '_blank');
        }

        function pingCoreSwitch(assetId) {
            const btn = $(`button[onclick="pingCoreSwitch(${assetId})"]`);
            const originalHtml = btn.html();

            btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

            $.ajax({
                url: 'ajax/ping-asset.php',
                method: 'POST',
                data: { asset_id: assetId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function() {
                    alert('Error pinging core switch');
                },
                complete: function() {
                    btn.html(originalHtml).prop('disabled', false);
                }
            });
        }
    </script>
</body>
</html>
