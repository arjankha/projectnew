<?php
// assets-management/it-dashboard/index.php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get network assets with current status
    $network_assets_stmt = $pdo->prepare("
        SELECT a.id, a.asset_tag, a.name, a.brand, a.model, a.department_id, a.room_no, a.location,
               d.name as department_name,
               na.ip_address, na.mac_address, na.rack_location, na.port_number, na.network_segment,
               na.last_ping_status, na.last_ping_time, na.last_response_time, na.uptime_percentage,
               at.name as asset_type
        FROM assets a
        JOIN network_assets na ON a.id = na.asset_id
        JOIN departments d ON a.department_id = d.id
        LEFT JOIN asset_types at ON a.type_id = at.id
        WHERE a.deleted_at IS NULL AND a.category_id = 1
        ORDER BY na.network_segment, na.rack_location, a.name
    ");
    $network_assets_stmt->execute();
    $network_assets = $network_assets_stmt->fetchAll();
    
    // Group assets by network segment
    $segments = [];
    foreach ($network_assets as $asset) {
        $segment = $asset['network_segment'] ?: 'Unassigned';
        if (!isset($segments[$segment])) {
            $segments[$segment] = [];
        }
        $segments[$segment][] = $asset;
    }
    
    // Get network statistics
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_assets,
            SUM(CASE WHEN last_ping_status = 'Online' THEN 1 ELSE 0 END) as online_count,
            SUM(CASE WHEN last_ping_status = 'Offline' THEN 1 ELSE 0 END) as offline_count,
            SUM(CASE WHEN last_ping_status = 'Unknown' THEN 1 ELSE 0 END) as unknown_count,
            AVG(uptime_percentage) as avg_uptime
        FROM network_assets na
        JOIN assets a ON na.asset_id = a.id
        WHERE a.deleted_at IS NULL
    ");
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch();
    
    // Get recent ping events
    $recent_events_stmt = $pdo->prepare("
        SELECT pl.ping_time, pl.status, pl.response_time, a.asset_tag, a.name, na.ip_address
        FROM ping_logs pl
        JOIN network_assets na ON pl.network_asset_id = na.id
        JOIN assets a ON na.asset_id = a.id
        WHERE a.deleted_at IS NULL
        ORDER BY pl.ping_time DESC
        LIMIT 50
    ");
    $recent_events_stmt->execute();
    $recent_events = $recent_events_stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error loading network dashboard: " . $e->getMessage();
    $network_assets = [];
    $segments = [];
    $stats = [];
    $recent_events = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>IT Network Dashboard - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .network-card {
            transition: all 0.3s ease;
            border-radius: 10px;
            border-left: 4px solid;
        }
        .network-card.online {
            border-left-color: #28a745;
            background: linear-gradient(135deg, #d4edda 0%, #f8f9fa 100%);
        }
        .network-card.offline {
            border-left-color: #dc3545;
            background: linear-gradient(135deg, #f8d7da 0%, #f8f9fa 100%);
        }
        .network-card.unknown {
            border-left-color: #6c757d;
            background: linear-gradient(135deg, #e2e3e5 0%, #f8f9fa 100%);
        }
        .network-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
        
        .segment-header {
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #007bff;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .ping-indicator {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
        }
        
        .auto-refresh {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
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
                    <!-- Auto Refresh Button -->
                    <div class="auto-refresh">
                        <button class="btn btn-primary btn-sm" id="autoRefreshBtn" onclick="toggleAutoRefresh()">
                            <i class="fas fa-sync-alt me-1"></i>Auto Refresh: OFF
                        </button>
                    </div>

                    <!-- Page Header -->
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-network-wired me-2 text-primary"></i>IT Network Dashboard
                            </h3>
                            <h6 class="op-7 mb-2">Real-time network asset monitoring</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <button class="btn btn-warning btn-round me-2" onclick="refreshAll()">
                                <i class="fas fa-sync-alt me-2"></i>Refresh All
                            </button>
                            <a href="../add-asset.php" class="btn btn-primary btn-round">
                                <i class="fas fa-plus me-2"></i>Add Network Asset
                            </a>
                        </div>
                    </div>

                    <!-- Network Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stats-card p-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-server fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1"><?php echo $stats['total_assets'] ?? 0; ?></h4>
                                        <p class="mb-0">Total Assets</p>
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
                                            <h4 class="mb-1"><?php echo $stats['online_count'] ?? 0; ?></h4>
                                            <p class="mb-0">Online</p>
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
                                            <i class="fas fa-times-circle fa-2x"></i>
                                        </div>
                                        <div>
                                            <h4 class="mb-1"><?php echo $stats['offline_count'] ?? 0; ?></h4>
                                            <p class="mb-0">Offline</p>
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
                                            <i class="fas fa-chart-line fa-2x"></i>
                                        </div>
                                        <div>
                                            <h4 class="mb-1"><?php echo round($stats['avg_uptime'] ?? 0, 1); ?>%</h4>
                                            <p class="mb-0">Avg Uptime</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Network Segments -->
                    <?php foreach ($segments as $segment_name => $assets): ?>
                    <div class="segment-header">
                        <h5 class="mb-2">
                            <i class="fas fa-sitemap me-2"></i><?php echo htmlspecialchars($segment_name); ?> Network
                            <span class="badge bg-primary ms-2"><?php echo count($assets); ?> assets</span>
                        </h5>
                    </div>

                    <div class="row mb-4">
                        <?php foreach ($assets as $asset): ?>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card network-card <?php echo strtolower($asset['last_ping_status'] ?? 'unknown'); ?>" 
                                 data-asset-id="<?php echo $asset['id']; ?>" 
                                 data-ip="<?php echo $asset['ip_address']; ?>">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-start justify-content-between mb-2">
                                        <div class="flex-grow-1">
                                            <h6 class="fw-bold mb-1">
                                                <?php echo htmlspecialchars($asset['name']); ?>
                                                <span class="status-indicator status-<?php echo strtolower($asset['last_ping_status'] ?? 'unknown'); ?>"></span>
                                            </h6>
                                            <p class="text-muted small mb-1"><?php echo htmlspecialchars($asset['asset_tag']); ?></p>
                                        </div>
                                        <div class="text-end">
                                            <span class="ping-indicator badge bg-<?php echo $asset['last_ping_status'] === 'Online' ? 'success' : ($asset['last_ping_status'] === 'Offline' ? 'danger' : 'secondary'); ?>">
                                                <?php echo $asset['last_ping_status'] ?? 'Unknown'; ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="row text-center mb-2">
                                        <div class="col-6">
                                            <small class="text-muted">IP Address</small>
                                            <div class="fw-bold small"><?php echo htmlspecialchars($asset['ip_address']); ?></div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Response Time</small>
                                            <div class="fw-bold small">
                                                <?php echo $asset['last_response_time'] ? number_format($asset['last_response_time'], 1) . 'ms' : 'N/A'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row text-center mb-2">
                                        <div class="col-6">
                                            <small class="text-muted">Location</small>
                                            <div class="fw-bold small"><?php echo htmlspecialchars($asset['rack_location'] ?: 'Not specified'); ?></div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Uptime</small>
                                            <div class="fw-bold small"><?php echo number_format($asset['uptime_percentage'], 1); ?>%</div>
                                        </div>
                                    </div>
                                    
                                    <?php if ($asset['port_number']): ?>
                                    <div class="mb-2">
                                        <small class="text-muted">Port: </small>
                                        <span class="fw-bold small"><?php echo htmlspecialchars($asset['port_number']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <?php if ($asset['last_ping_time']): ?>
                                            Last check: <?php echo date('H:i:s', strtotime($asset['last_ping_time'])); ?>
                                            <?php else: ?>
                                            Never checked
                                            <?php endif; ?>
                                        </small>
                                        <div>
                                            <button class="btn btn-outline-primary btn-sm" onclick="pingAsset(<?php echo $asset['id']; ?>)">
                                                <i class="fas fa-satellite-dish"></i>
                                            </button>
                                            <button class="btn btn-outline-info btn-sm" onclick="viewDetails(<?php echo $asset['id']; ?>)">
                                                <i class="fas fa-info"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>

                    <!-- Recent Events -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Network Events</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Time</th>
                                            <th>Asset</th>
                                            <th>IP Address</th>
                                            <th>Status</th>
                                            <th>Response Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($recent_events, 0, 20) as $event): ?>
                                        <tr>
                                            <td><?php echo date('Y-m-d H:i:s', strtotime($event['ping_time'])); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($event['name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($event['asset_tag']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($event['ip_address']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $event['status'] === 'Online' ? 'success' : 'danger'; ?>">
                                                    <?php echo $event['status']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $event['response_time'] ? number_format($event['response_time'], 1) . 'ms' : 'N/A'; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
    let autoRefreshInterval = null;
    let autoRefreshEnabled = false;
    
    $(document).ready(function() {
        // Load page and start initial checks
        console.log('IT Dashboard loaded');
    });
    
    function toggleAutoRefresh() {
        const btn = $('#autoRefreshBtn');
        
        if (autoRefreshEnabled) {
            clearInterval(autoRefreshInterval);
            autoRefreshEnabled = false;
            btn.html('<i class="fas fa-sync-alt me-1"></i>Auto Refresh: OFF');
            btn.removeClass('btn-success').addClass('btn-primary');
        } else {
            autoRefreshInterval = setInterval(refreshAll, 30000); // 30 seconds
            autoRefreshEnabled = true;
            btn.html('<i class="fas fa-sync-alt me-1"></i>Auto Refresh: ON');
            btn.removeClass('btn-primary').addClass('btn-success');
        }
    }
    
    function refreshAll() {
        console.log('Refreshing all network assets...');
        
        // Show loading state
        $('.network-card').each(function() {
            $(this).find('.ping-indicator').html('<i class="fas fa-spinner fa-spin"></i>');
        });
        
        // Refresh the entire page for now (you can make this AJAX-based later)
        location.reload();
    }
    
    function pingAsset(assetId) {
        const card = $(`.network-card[data-asset-id="${assetId}"]`);
        const btn = card.find('.btn-outline-primary');
        
        // Show loading state
        btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);
        
        $.ajax({
            url: 'ajax/ping-asset.php',
            method: 'POST',
            data: { asset_id: assetId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Update card status
                    updateAssetCard(card, response.status, response.response_time);
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('Error pinging asset');
            },
            complete: function() {
                btn.html('<i class="fas fa-satellite-dish"></i>').prop('disabled', false);
            }
        });
    }
    
    function updateAssetCard(card, status, responseTime) {
        // Update status indicator
        const indicator = card.find('.status-indicator');
        indicator.removeClass('status-online status-offline status-unknown')
                 .addClass('status-' + status.toLowerCase());
        
        // Update ping indicator
        const pingBadge = card.find('.ping-indicator');
        pingBadge.removeClass('bg-success bg-danger bg-secondary')
                 .addClass('bg-' + (status === 'Online' ? 'success' : 'danger'))
                 .text(status);
        
        // Update response time
        card.find('.row:nth-child(2) .col-6:nth-child(2) .fw-bold').text(
            responseTime ? responseTime + 'ms' : 'N/A'
        );
        
        // Update card class
        card.removeClass('online offline unknown').addClass(status.toLowerCase());
        
        // Update last check time
        card.find('small:contains("Last check")').text('Last check: ' + new Date().toLocaleTimeString());
    }
    
    function viewDetails(assetId) {
        // Open asset details modal or navigate to details page
        window.open(`../view-asset.php?id=${assetId}`, '_blank');
    }
    </script>

</body>
</html>