
<?php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        $pdo = getDatabaseConnection();

        if ($action === 'assign_ip') {
            $asset_id = $_POST['asset_id'] ?? '';
            $ip_address = trim($_POST['ip_address'] ?? '');
            $mac_address = trim($_POST['mac_address'] ?? '');
            $port_number = trim($_POST['port_number'] ?? '');
            $rack_id = $_POST['rack_id'] ?? null;

            if (empty($asset_id) || empty($ip_address)) {
                throw new Exception('Asset and IP address are required');
            }

            // Validate IP address format
            if (!filter_var($ip_address, FILTER_VALIDATE_IP)) {
                throw new Exception('Invalid IP address format');
            }

            // Check if IP address is already assigned
            $ip_check_stmt = $pdo->prepare("
                SELECT a.name, a.asset_tag 
                FROM network_assets na 
                JOIN assets a ON na.asset_id = a.id 
                WHERE na.ip_address = ? AND na.asset_id != ?
            ");
            $ip_check_stmt->execute([$ip_address, $asset_id]);
            $existing_ip = $ip_check_stmt->fetch();

            if ($existing_ip) {
                throw new Exception('IP address already assigned to: ' . $existing_ip['name'] . ' (' . $existing_ip['asset_tag'] . ')');
            }

            // Check if network_assets record exists
            $na_check_stmt = $pdo->prepare("SELECT id FROM network_assets WHERE asset_id = ?");
            $na_check_stmt->execute([$asset_id]);
            $na_exists = $na_check_stmt->fetch();

            if ($na_exists) {
                // Update existing record
                $update_stmt = $pdo->prepare("
                    UPDATE network_assets 
                    SET ip_address = ?, mac_address = ?, port_number = ?, rack_id = ?, updated_at = NOW()
                    WHERE asset_id = ?
                ");
                $update_stmt->execute([$ip_address, $mac_address, $port_number, $rack_id, $asset_id]);
            } else {
                // Create new record
                $insert_stmt = $pdo->prepare("
                    INSERT INTO network_assets (asset_id, ip_address, mac_address, port_number, rack_id, created_at) 
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $insert_stmt->execute([$asset_id, $ip_address, $mac_address, $port_number, $rack_id]);
            }

            $success_message = 'IP address assigned successfully!';

        } elseif ($action === 'remove_ip') {
            $asset_id = $_POST['asset_id'] ?? '';

            if (empty($asset_id)) {
                throw new Exception('Asset ID is required');
            }

            $stmt = $pdo->prepare("
                UPDATE network_assets 
                SET ip_address = NULL, mac_address = NULL, port_number = NULL, updated_at = NOW()
                WHERE asset_id = ?
            ");
            $stmt->execute([$asset_id]);

            $success_message = 'IP address removed successfully!';

        } elseif ($action === 'toggle_core_switch') {
            $asset_id = $_POST['asset_id'] ?? '';
            $is_core_switch = $_POST['is_core_switch'] ?? 0;

            if (empty($asset_id)) {
                throw new Exception('Asset ID is required');
            }

            // Check if network_assets record exists
            $na_check_stmt = $pdo->prepare("SELECT id FROM network_assets WHERE asset_id = ?");
            $na_check_stmt->execute([$asset_id]);
            $na_exists = $na_check_stmt->fetch();

            if ($na_exists) {
                // Update existing record
                $update_stmt = $pdo->prepare("
                    UPDATE network_assets 
                    SET is_core_switch = ?, updated_at = NOW()
                    WHERE asset_id = ?
                ");
                $update_stmt->execute([$is_core_switch, $asset_id]);
            } else {
                // Create new record
                $insert_stmt = $pdo->prepare("
                    INSERT INTO network_assets (asset_id, is_core_switch, ping_enabled, last_ping_status, created_at) 
                    VALUES (?, ?, 1, 'Unknown', NOW())
                ");
                $insert_stmt->execute([$asset_id, $is_core_switch]);
            }

            $status_text = $is_core_switch ? 'marked as' : 'removed as';
            $success_message = "Switch successfully {$status_text} core switch!";
        }

    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Load data
try {
    $pdo = getDatabaseConnection();

    // Handle search and filters
    $search_query = trim($_GET['search'] ?? '');
    $status_filter = $_GET['status_filter'] ?? '';
    $rack_filter = $_GET['rack_filter'] ?? '';
    $ip_status_filter = $_GET['ip_status_filter'] ?? '';
    $core_switch_filter = $_GET['core_switch_filter'] ?? '';

    // Build WHERE conditions
    $where_conditions = ["a.is_switch = 1", "a.deleted_at IS NULL"];
    $params = [];

    if (!empty($search_query)) {
        $where_conditions[] = "(a.name LIKE ? OR a.asset_tag LIKE ? OR a.brand LIKE ? OR a.model LIKE ?)";
        $search_term = "%{$search_query}%";
        $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    }

    if (!empty($status_filter)) {
        $where_conditions[] = "a.status = ?";
        $params[] = $status_filter;
    }

    if (!empty($rack_filter)) {
        $where_conditions[] = "na.rack_id = ?";
        $params[] = $rack_filter;
    }

    if (!empty($ip_status_filter)) {
        if ($ip_status_filter === 'assigned') {
            $where_conditions[] = "na.ip_address IS NOT NULL";
        } elseif ($ip_status_filter === 'unassigned') {
            $where_conditions[] = "na.ip_address IS NULL";
        }
    }

    if (!empty($core_switch_filter)) {
        if ($core_switch_filter === 'core') {
            $where_conditions[] = "na.is_core_switch = 1";
        } elseif ($core_switch_filter === 'regular') {
            $where_conditions[] = "(na.is_core_switch IS NULL OR na.is_core_switch = 0)";
        }
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Get switch assets that can have network configuration
    $assets_stmt = $pdo->prepare("
        SELECT 
            a.id, a.asset_tag, a.name, a.brand, a.model, a.status,
            na.ip_address, na.mac_address, na.port_number, na.rack_id, na.is_core_switch,
            nr.rack_name,
            at.name as asset_type,
            d.name as department_name
        FROM assets a
        LEFT JOIN network_assets na ON a.id = na.asset_id
        LEFT JOIN network_racks nr ON na.rack_id = nr.id
        LEFT JOIN asset_types at ON a.type_id = at.id
        LEFT JOIN departments d ON a.department_id = d.id
        WHERE {$where_clause}
        ORDER BY a.name
    ");
    $assets_stmt->execute($params);
    $assets = $assets_stmt->fetchAll();

    // Get filter options
    $status_options_stmt = $pdo->prepare("
        SELECT DISTINCT status FROM assets 
        WHERE is_switch = 1 AND deleted_at IS NULL 
        ORDER BY status
    ");
    $status_options_stmt->execute();
    $status_options = $status_options_stmt->fetchAll();

    // Get available racks
    $racks_stmt = $pdo->prepare("
        SELECT nr.id, nr.rack_name, f.floor_name, f.building
        FROM network_racks nr
        LEFT JOIN floors f ON nr.floor_id = f.id
        WHERE nr.is_active = 1
        ORDER BY f.floor_name, nr.rack_name
    ");
    $racks_stmt->execute();
    $racks = $racks_stmt->fetchAll();

} catch (Exception $e) {
    $error_message = "Error loading data: " . $e->getMessage();
    $assets = [];
    $racks = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Assign IP Addresses - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <style>
        .asset-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .asset-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .ip-status {
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            font-size: 0.875rem;
        }
        .ip-assigned { background-color: #d1e7dd; color: #0f5132; }
        .ip-unassigned { background-color: #f8d7da; color: #842029; }
        .core-switch-badge {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            font-size: 0.75rem;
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
                                <i class="fas fa-network-wired me-2 text-primary"></i>Manage Network Switches
                            </h3>
                            <h6 class="op-7 mb-2">Manage IP address assignments for network switches</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="rack-status.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-server me-2"></i>Rack Status
                            </a>
                            <a href="manage-floors.php" class="btn btn-primary btn-round">
                                <i class="fas fa-cog me-2"></i>Manage Racks
                            </a>
                        </div>
                    </div>

                    <!-- Messages -->
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Search and Filters -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Search</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="search" 
                                               value="<?php echo htmlspecialchars($search_query); ?>" 
                                               placeholder="Search by name, tag, brand, or model">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Status</label>
                                    <select class="form-select" name="status_filter">
                                        <option value="">All Status</option>
                                        <?php foreach ($status_options as $status): ?>
                                        <option value="<?php echo htmlspecialchars($status['status']); ?>" 
                                                <?php echo $status_filter === $status['status'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($status['status']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Rack</label>
                                    <select class="form-select" name="rack_filter">
                                        <option value="">All Racks</option>
                                        <?php foreach ($racks as $rack): ?>
                                        <option value="<?php echo $rack['id']; ?>" 
                                                <?php echo $rack_filter == $rack['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($rack['rack_name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">IP Status</label>
                                    <select class="form-select" name="ip_status_filter">
                                        <option value="">All</option>
                                        <option value="assigned" <?php echo $ip_status_filter === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                                        <option value="unassigned" <?php echo $ip_status_filter === 'unassigned' ? 'selected' : ''; ?>>Unassigned</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Core Switch</label>
                                    <select class="form-select" name="core_switch_filter">
                                        <option value="">All Switches</option>
                                        <option value="core" <?php echo ($_GET['core_switch_filter'] ?? '') === 'core' ? 'selected' : ''; ?>>Core Switches</option>
                                        <option value="regular" <?php echo ($_GET['core_switch_filter'] ?? '') === 'regular' ? 'selected' : ''; ?>>Regular Switches</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <a href="assign-ip-addresses.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-times me-1"></i>Clear
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Assets List -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Network Switches</h5>
                            <span class="badge bg-primary"><?php echo count($assets); ?> switches found</span>
                        </div>
                        <div class="card-body">
                            <?php if (empty($assets)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-network-wired fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No network switches found. Add assets and mark them as "Network Switch" to manage their configuration.</p>
                                <a href="../add-asset.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add Network Switch
                                </a>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Asset</th>
                                            <th>Type</th>
                                            <th>IP Configuration</th>
                                            <th>Rack Assignment</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($assets as $asset): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($asset['name']); ?></strong>
                                                    <?php if ($asset['is_core_switch']): ?>
                                                    <span class="core-switch-badge ms-2">Core Switch</span>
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
                                                <?php if ($asset['ip_address']): ?>
                                                <span class="ip-status ip-assigned">
                                                    <i class="fas fa-check-circle me-1"></i>
                                                    <?php echo htmlspecialchars($asset['ip_address']); ?>
                                                </span>
                                                <?php if ($asset['mac_address']): ?>
                                                <br><small class="text-muted">MAC: <?php echo htmlspecialchars($asset['mac_address']); ?></small>
                                                <?php endif; ?>
                                                <?php else: ?>
                                                <span class="ip-status ip-unassigned">
                                                    <i class="fas fa-times-circle me-1"></i>No IP Assigned
                                                </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($asset['rack_name']): ?>
                                                <span class="badge bg-info"><?php echo htmlspecialchars($asset['rack_name']); ?></span>
                                                <?php if ($asset['port_number']): ?>
                                                <br><small class="text-muted">Port: <?php echo htmlspecialchars($asset['port_number']); ?></small>
                                                <?php endif; ?>
                                                <?php else: ?>
                                                <span class="text-muted">Not assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-primary me-1" 
                                                        onclick="editNetworkConfig(<?php echo htmlspecialchars(json_encode($asset)); ?>)"
                                                        title="Edit Network Config">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                
                                                <?php if ($asset['is_core_switch']): ?>
                                                <button class="btn btn-sm btn-warning me-1" 
                                                        onclick="toggleCoreSwitch(<?php echo $asset['id']; ?>, 0, '<?php echo htmlspecialchars($asset['name']); ?>')"
                                                        title="Remove Core Switch">
                                                    <i class="fas fa-star"></i>
                                                </button>
                                                <?php else: ?>
                                                <button class="btn btn-sm btn-outline-warning me-1" 
                                                        onclick="toggleCoreSwitch(<?php echo $asset['id']; ?>, 1, '<?php echo htmlspecialchars($asset['name']); ?>')"
                                                        title="Mark as Core Switch">
                                                    <i class="far fa-star"></i>
                                                </button>
                                                <?php endif; ?>
                                                
                                                <?php if ($asset['ip_address']): ?>
                                                <button class="btn btn-sm btn-outline-danger" 
                                                        onclick="removeIpAddress(<?php echo $asset['id']; ?>, '<?php echo htmlspecialchars($asset['name']); ?>')"
                                                        title="Remove IP Address">
                                                    <i class="fas fa-times"></i>
                                                </button>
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
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Network Configuration Modal -->
    <div class="modal fade" id="editNetworkModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="editNetworkForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Network Configuration</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="assign_ip">
                        <input type="hidden" name="asset_id" id="editAssetId">

                        <div class="mb-3">
                            <label class="form-label">Asset</label>
                            <input type="text" class="form-control" id="editAssetName" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">IP Address <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="ip_address" id="editIpAddress" 
                                   placeholder="192.168.1.100" pattern="^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$" required>
                            <div class="form-text">Enter a valid IPv4 address</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">MAC Address</label>
                            <input type="text" class="form-control" name="mac_address" id="editMacAddress" 
                                   placeholder="00:11:22:33:44:55">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Rack Assignment</label>
                            <select class="form-select" name="rack_id" id="editRackId">
                                <option value="">Select Rack</option>
                                <?php foreach ($racks as $rack): ?>
                                <option value="<?php echo $rack['id']; ?>">
                                    <?php echo htmlspecialchars($rack['rack_name']); ?>
                                    <?php if ($rack['floor_name']): ?>
                                    - <?php echo htmlspecialchars($rack['floor_name']); ?>
                                    <?php endif; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Port Number</label>
                            <input type="text" class="form-control" name="port_number" id="editPortNumber" 
                                   placeholder="1, 2, 3, etc.">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Configuration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Remove IP Address Modal -->
    <div class="modal fade" id="removeIpModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="removeIpForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Remove IP Address</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="remove_ip">
                        <input type="hidden" name="asset_id" id="removeAssetId">
                        
                        <p>Are you sure you want to remove the IP address assignment from asset: <strong id="removeAssetName"></strong>?</p>
                        <p class="text-warning"><i class="fas fa-exclamation-triangle me-2"></i>This will clear all network configuration for this asset.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Remove IP Address</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Toggle Core Switch Modal -->
    <div class="modal fade" id="toggleCoreSwitchModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="toggleCoreSwitchForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="toggleCoreSwitchTitle">Toggle Core Switch</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="toggle_core_switch">
                        <input type="hidden" name="asset_id" id="toggleAssetId">
                        <input type="hidden" name="is_core_switch" id="toggleIsCoreSwitch">
                        
                        <p id="toggleCoreSwitchMessage"></p>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <span id="toggleCoreSwitchInfo"></span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="toggleCoreSwitchBtn">Confirm</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
        function editNetworkConfig(asset) {
            $('#editAssetId').val(asset.id);
            $('#editAssetName').val(asset.name + ' (' + asset.asset_tag + ')');
            $('#editIpAddress').val(asset.ip_address || '');
            $('#editMacAddress').val(asset.mac_address || '');
            $('#editRackId').val(asset.rack_id || '');
            $('#editPortNumber').val(asset.port_number || '');
            
            $('#editNetworkModal').modal('show');
        }

        function removeIpAddress(assetId, assetName) {
            $('#removeAssetId').val(assetId);
            $('#removeAssetName').text(assetName);
            $('#removeIpModal').modal('show');
        }

        function toggleCoreSwitch(assetId, isCoreSwitch, assetName) {
            $('#toggleAssetId').val(assetId);
            $('#toggleIsCoreSwitch').val(isCoreSwitch);
            
            if (isCoreSwitch == 1) {
                $('#toggleCoreSwitchTitle').text('Mark as Core Switch');
                $('#toggleCoreSwitchMessage').html('Are you sure you want to mark <strong>' + assetName + '</strong> as a core switch?');
                $('#toggleCoreSwitchInfo').text('Core switches are primary network devices that control network traffic and determine rack status.');
                $('#toggleCoreSwitchBtn').text('Mark as Core Switch').removeClass('btn-warning').addClass('btn-primary');
            } else {
                $('#toggleCoreSwitchTitle').text('Remove Core Switch Status');
                $('#toggleCoreSwitchMessage').html('Are you sure you want to remove core switch status from <strong>' + assetName + '</strong>?');
                $('#toggleCoreSwitchInfo').text('This switch will no longer be considered a core network device.');
                $('#toggleCoreSwitchBtn').text('Remove Core Status').removeClass('btn-primary').addClass('btn-warning');
            }
            
            $('#toggleCoreSwitchModal').modal('show');
        }

        // IP address validation
        $('#editIpAddress').on('input', function() {
            const ip = $(this).val();
            const isValid = /^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$/.test(ip);
            
            if (ip && !isValid) {
                $(this).addClass('is-invalid');
            } else {
                $(this).removeClass('is-invalid');
            }
        });
    </script>
</body>
</html>
