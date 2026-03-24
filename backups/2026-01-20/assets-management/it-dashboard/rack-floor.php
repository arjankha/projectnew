
<?php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$rack_id = $_GET['rack_id'] ?? '';
if (!$rack_id) {
    header('Location: rack-status.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();

    // Get rack details
    $rack_stmt = $pdo->prepare("
        SELECT 
            nr.*,
            f.floor_name,
            f.building,
            f.floor_number,
            cs.name as core_switch_name,
            cs.asset_tag as core_switch_tag,
            na_cs.ip_address as core_switch_ip,
            na_cs.last_ping_status as core_switch_status,
            na_cs.last_ping_time as core_switch_last_ping,
            na_cs.uptime_percentage as core_switch_uptime
        FROM network_racks nr
        LEFT JOIN floors f ON nr.floor_id = f.id
        LEFT JOIN assets cs ON nr.core_switch_id = cs.id
        LEFT JOIN network_assets na_cs ON cs.id = na_cs.asset_id
        WHERE nr.id = ? AND nr.is_active = 1
    ");
    $rack_stmt->execute([$rack_id]);
    $rack = $rack_stmt->fetch();

    if (!$rack) {
        header('Location: rack-status.php');
        exit;
    }

    // Get all assets in this rack
    $assets_stmt = $pdo->prepare("
        SELECT 
            a.id, a.asset_tag, a.name, a.brand, a.model, a.status,
            na.ip_address, na.mac_address, na.port_number, na.rack_location,
            na.last_ping_status, na.last_ping_time, na.last_response_time,
            na.uptime_percentage, na.is_core_switch,
            at.name as asset_type,
            d.name as department_name
        FROM network_assets na
        JOIN assets a ON na.asset_id = a.id
        LEFT JOIN asset_types at ON a.type_id = at.id
        LEFT JOIN departments d ON a.department_id = d.id
        WHERE na.rack_id = ? AND a.deleted_at IS NULL
        ORDER BY na.is_core_switch DESC, na.port_number, a.name
    ");
    $assets_stmt->execute([$rack_id]);
    $assets = $assets_stmt->fetchAll();

    // Get rack statistics
    $rack_stats = [
        'total_assets' => count($assets),
        'online_assets' => 0,
        'offline_assets' => 0,
        'unknown_assets' => 0,
        'core_switches' => 0,
        'regular_switches' => 0,
        'other_devices' => 0
    ];

    foreach ($assets as $asset) {
        switch ($asset['last_ping_status']) {
            case 'Online':
                $rack_stats['online_assets']++;
                break;
            case 'Offline':
                $rack_stats['offline_assets']++;
                break;
            default:
                $rack_stats['unknown_assets']++;
        }

        if ($asset['is_core_switch']) {
            $rack_stats['core_switches']++;
        } elseif (stripos($asset['asset_type'], 'switch') !== false) {
            $rack_stats['regular_switches']++;
        } else {
            $rack_stats['other_devices']++;
        }
    }

} catch (Exception $e) {
    $error_message = "Error loading rack details: " . $e->getMessage();
    $rack = null;
    $assets = [];
    $rack_stats = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Rack Details - <?php echo htmlspecialchars($rack['rack_name'] ?? 'Unknown'); ?> - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <style>
        .rack-visual {
            background: #2c3e50;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            position: relative;
            min-height: 400px;
        }
        .rack-unit {
            height: 30px;
            border: 1px solid #34495e;
            margin: 2px 0;
            background: #34495e;
            display: flex;
            align-items: center;
            padding: 0 10px;
            color: #bdc3c7;
            font-size: 0.8rem;
            border-radius: 3px;
        }
        .rack-unit.occupied {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border-color: #2980b9;
        }
        .rack-unit.core-switch {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            border-color: #c0392b;
        }
        .rack-unit.online {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            border-color: #229954;
        }
        .rack-unit.offline {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            border-color: #c0392b;
        }
        .status-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        .status-online { background-color: #28a745; }
        .status-offline { background-color: #dc3545; }
        .status-unknown { background-color: #6c757d; }
        .asset-card {
            transition: all 0.3s ease;
            border-radius: 10px;
        }
        .asset-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .rack-info-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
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
                                <i class="fas fa-server me-2 text-primary"></i>
                                Rack: <?php echo htmlspecialchars($rack['rack_name']); ?>
                            </h3>
                            <h6 class="op-7 mb-2">
                                <?php echo htmlspecialchars($rack['floor_name']); ?>
                                <?php if ($rack['building']): ?>
                                - <?php echo htmlspecialchars($rack['building']); ?>
                                <?php endif; ?>
                            </h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="rack-status.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to Rack Status
                            </a>
                            <button class="btn btn-primary btn-round" onclick="refreshRackStatus()">
                                <i class="fas fa-sync-alt me-2"></i>Refresh Status
                            </button>
                        </div>
                    </div>

                    <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                    </div>
                    <?php endif; ?>

                    <div class="row">
                        <!-- Rack Information -->
                        <div class="col-md-4 mb-4">
                            <div class="card rack-info-card">
                                <div class="card-body p-4">
                                    <h5 class="mb-3"><i class="fas fa-info-circle me-2"></i>Rack Information</h5>
                                    
                                    <div class="mb-3">
                                        <strong>Rack Name:</strong><br>
                                        <span><?php echo htmlspecialchars($rack['rack_name']); ?></span>
                                    </div>
                                    
                                    <?php if ($rack['rack_location']): ?>
                                    <div class="mb-3">
                                        <strong>Location:</strong><br>
                                        <span><?php echo htmlspecialchars($rack['rack_location']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($rack['rack_capacity']): ?>
                                    <div class="mb-3">
                                        <strong>Capacity:</strong><br>
                                        <span><?php echo $rack['rack_capacity']; ?>U</span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($rack['core_switch_name']): ?>
                                    <div class="mb-3">
                                        <strong>Core Switch:</strong><br>
                                        <span class="status-indicator status-<?php echo strtolower($rack['core_switch_status'] ?? 'unknown'); ?>"></span>
                                        <?php echo htmlspecialchars($rack['core_switch_name']); ?><br>
                                        <small><?php echo htmlspecialchars($rack['core_switch_ip']); ?></small>
                                    </div>
                                    <?php else: ?>
                                    <div class="mb-3">
                                        <strong>Core Switch:</strong><br>
                                        <span class="badge bg-warning">Not Assigned</span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($rack['description']): ?>
                                    <div class="mb-3">
                                        <strong>Description:</strong><br>
                                        <span><?php echo htmlspecialchars($rack['description']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Rack Statistics -->
                            <div class="card mt-3">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Statistics</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-6 mb-2">
                                            <h4 class="text-primary"><?php echo $rack_stats['total_assets']; ?></h4>
                                            <small class="text-muted">Total Assets</small>
                                        </div>
                                        <div class="col-6 mb-2">
                                            <h4 class="text-success"><?php echo $rack_stats['online_assets']; ?></h4>
                                            <small class="text-muted">Online</small>
                                        </div>
                                        <div class="col-6 mb-2">
                                            <h4 class="text-danger"><?php echo $rack_stats['offline_assets']; ?></h4>
                                            <small class="text-muted">Offline</small>
                                        </div>
                                        <div class="col-6 mb-2">
                                            <h4 class="text-warning"><?php echo $rack_stats['regular_switches']; ?></h4>
                                            <small class="text-muted">Switches</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Assets List -->
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Network Assets in Rack</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($assets)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-server fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No assets assigned to this rack yet.</p>
                                        <a href="assign-ip-addresses.php" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i>Add Assets to Rack
                                        </a>
                                    </div>
                                    <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Asset</th>
                                                    <th>Type</th>
                                                    <th>IP Address</th>
                                                    <th>Port</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($assets as $asset): ?>
                                                <tr class="<?php echo $asset['is_core_switch'] ? 'table-warning' : ''; ?>">
                                                    <td>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($asset['name']); ?></strong>
                                                            <?php if ($asset['is_core_switch']): ?>
                                                            <span class="badge bg-danger ms-2">Core Switch</span>
                                                            <?php endif; ?>
                                                            <br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($asset['asset_tag']); ?></small>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($asset['asset_type'] ?? 'N/A'); ?><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($asset['brand'] . ' ' . $asset['model']); ?></small>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($asset['ip_address']); ?></strong><br>
                                                        <?php if ($asset['mac_address']): ?>
                                                        <small class="text-muted"><?php echo htmlspecialchars($asset['mac_address']); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($asset['port_number']): ?>
                                                        <span class="badge bg-info"><?php echo htmlspecialchars($asset['port_number']); ?></span>
                                                        <?php else: ?>
                                                        <span class="text-muted">N/A</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="status-indicator status-<?php echo strtolower($asset['last_ping_status'] ?? 'unknown'); ?>"></span>
                                                        <span class="badge bg-<?php echo $asset['last_ping_status'] === 'Online' ? 'success' : ($asset['last_ping_status'] === 'Offline' ? 'danger' : 'secondary'); ?>">
                                                            <?php echo $asset['last_ping_status'] ?? 'Unknown'; ?>
                                                        </span>
                                                        <?php if ($asset['last_response_time']): ?>
                                                        <br><small class="text-muted"><?php echo number_format($asset['last_response_time'], 1); ?>ms</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-sm btn-outline-primary me-1" onclick="pingAsset(<?php echo $asset['id']; ?>)">
                                                            <i class="fas fa-satellite-dish"></i>
                                                        </button>
                                                        <a href="../view-asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-sm btn-outline-info">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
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
        function pingAsset(assetId) {
            const btn = $(`button[onclick="pingAsset(${assetId})"]`);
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
                    alert('Error pinging asset');
                },
                complete: function() {
                    btn.html(originalHtml).prop('disabled', false);
                }
            });
        }

        function refreshRackStatus() {
            // Ping all assets in this rack
            $('button[onclick^="pingAsset"]').each(function() {
                const assetId = $(this).attr('onclick').match(/\d+/)[0];
                setTimeout(() => pingAsset(assetId), Math.random() * 2000);
            });
        }
    </script>
</body>
</html>
