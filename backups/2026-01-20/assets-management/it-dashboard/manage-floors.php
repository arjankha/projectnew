
<?php
// assets-management/it-dashboard/manage-floors.php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        $pdo = getDatabaseConnection();
        $pdo->beginTransaction();

        if ($action === 'add_rack') {
            $rack_name = trim($_POST['rack_name'] ?? '');
            $floor_id = $_POST['floor_id'] ?? '';
            $room_no = trim($_POST['room_no'] ?? '');

            if (empty($rack_name) || empty($floor_id)) {
                throw new Exception('Rack name and floor are required');
            }

            // Check if rack name already exists on this floor
            $check_stmt = $pdo->prepare("
                SELECT COUNT(*) FROM network_racks 
                WHERE rack_name = ? AND floor_id = ? AND is_active = 1
            ");
            $check_stmt->execute([$rack_name, $floor_id]);
            if ($check_stmt->fetchColumn() > 0) {
                throw new Exception('A rack with this name already exists on the selected floor');
            }

            $stmt = $pdo->prepare("
                INSERT INTO network_racks (rack_name, floor_id, room_no, is_active, created_at)
                VALUES (?, ?, ?, 1, NOW())
            ");
            $stmt->execute([$rack_name, $floor_id, $room_no]);

            $pdo->commit();
            $success_message = 'Network rack added successfully!';

        } elseif ($action === 'assign_core_switch') {
            $rack_id = $_POST['rack_id'] ?? '';
            $core_switch_id = $_POST['core_switch_id'] ?? '';

            if (empty($rack_id) || empty($core_switch_id)) {
                throw new Exception('Rack and core switch are required');
            }

            // Check if this switch is already assigned as core switch elsewhere
            $check_core_stmt = $pdo->prepare("
                SELECT r.rack_name FROM network_racks r 
                WHERE r.core_switch_id = ? AND r.id != ? AND r.is_active = 1
            ");
            $check_core_stmt->execute([$core_switch_id, $rack_id]);
            $existing_rack = $check_core_stmt->fetch();
            if ($existing_rack) {
                throw new Exception('This switch is already assigned as core switch to rack: ' . $existing_rack['rack_name']);
            }

            // Update rack with core switch
            $stmt = $pdo->prepare("UPDATE network_racks SET core_switch_id = ? WHERE id = ?");
            $stmt->execute([$core_switch_id, $rack_id]);

            // Update network_assets to mark as core switch and assign to rack
            $update_na_stmt = $pdo->prepare("
                UPDATE network_assets 
                SET is_core_switch = 1, rack_id = ? 
                WHERE asset_id = ?
            ");
            $update_na_stmt->execute([$rack_id, $core_switch_id]);

            $pdo->commit();
            $success_message = 'Core switch assigned successfully!';

        } elseif ($action === 'remove_core_switch') {
            $rack_id = $_POST['rack_id'] ?? '';

            if (empty($rack_id)) {
                throw new Exception('Rack ID is required');
            }

            // Get current core switch
            $get_core_stmt = $pdo->prepare("SELECT core_switch_id FROM network_racks WHERE id = ?");
            $get_core_stmt->execute([$rack_id]);
            $core_switch_id = $get_core_stmt->fetchColumn();

            if ($core_switch_id) {
                // Remove core switch from rack
                $stmt = $pdo->prepare("UPDATE network_racks SET core_switch_id = NULL WHERE id = ?");
                $stmt->execute([$rack_id]);

                // Update network asset to remove core switch designation and rack assignment
                $update_na_stmt = $pdo->prepare("
                    UPDATE network_assets 
                    SET is_core_switch = 0, rack_id = NULL 
                    WHERE asset_id = ?
                ");
                $update_na_stmt->execute([$core_switch_id]);
            }

            $pdo->commit();
            $success_message = 'Core switch removed successfully!';

        } elseif ($action === 'assign_assets_to_rack') {
            $rack_id = $_POST['rack_id'] ?? '';
            $asset_ids = $_POST['asset_ids'] ?? [];

            if (empty($rack_id) || empty($asset_ids)) {
                throw new Exception('Rack and at least one asset are required');
            }

            // Update network assets to assign to rack
            $placeholders = str_repeat('?,', count($asset_ids) - 1) . '?';
            $stmt = $pdo->prepare("
                UPDATE network_assets na
                JOIN assets a ON na.asset_id = a.id
                SET na.rack_id = ?
                WHERE na.asset_id IN ($placeholders) 
                AND a.is_it_assets = 1 
                AND a.deleted_at IS NULL
                AND na.is_core_switch = 0
            ");

            $params = array_merge([$rack_id], $asset_ids);
            $stmt->execute($params);

            $pdo->commit();
            $success_message = 'Assets assigned to rack successfully!';
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

// Load data
try {
    $pdo = getDatabaseConnection();

    // Get floors with proper column names
    $floors_stmt = $pdo->prepare("
        SELECT 
            f.id,
            f.floor_name,
            f.floor_number,
            f.building,
            f.is_active,
            f.created_at,
            COUNT(nr.id) as rack_count
        FROM floors f
        LEFT JOIN network_racks nr ON f.id = nr.floor_id AND nr.is_active = 1
        WHERE f.is_active = 1
        GROUP BY f.id, f.floor_name, f.floor_number, f.building, f.is_active, f.created_at
        ORDER BY f.floor_number ASC, f.floor_name ASC
    ");
    $floors_stmt->execute();
    $floors = $floors_stmt->fetchAll();

    // Get racks with floor and core switch info using proper joins
    $racks_stmt = $pdo->prepare("
        SELECT 
            nr.id,
            nr.rack_name,
            nr.floor_id,
            nr.room_no,
            nr.core_switch_id,
            nr.rack_status,
            nr.created_at,
            f.floor_name,
            f.floor_number,
            f.building,
            a.name as core_switch_name,
            a.asset_tag as core_switch_tag,
            na.ip_address as core_switch_ip,
            na.last_ping_status as core_switch_status,
            COUNT(na_all.asset_id) as total_assets
        FROM network_racks nr
        LEFT JOIN floors f ON nr.floor_id = f.id
        LEFT JOIN assets a ON nr.core_switch_id = a.id AND a.deleted_at IS NULL
        LEFT JOIN network_assets na ON a.id = na.asset_id
        LEFT JOIN network_assets na_all ON nr.id = na_all.rack_id
        WHERE nr.is_active = 1
        GROUP BY nr.id, nr.rack_name, nr.floor_id, nr.room_no, 
                 nr.core_switch_id, nr.rack_status, nr.created_at, f.floor_name, 
                 f.floor_number, f.building, a.name, a.asset_tag, na.ip_address, na.last_ping_status
        ORDER BY f.floor_number ASC, f.floor_name ASC, nr.rack_name ASC
    ");
    $racks_stmt->execute();
    $racks = $racks_stmt->fetchAll();

    // Get available core switches (Switch type assets that aren't already assigned as core switches)
    $switches_stmt = $pdo->prepare("
        SELECT 
            a.id, 
            a.name, 
            a.asset_tag, 
            a.brand,
            a.model,
            na.ip_address, 
            na.mac_address,
            na.last_ping_status,
            at.name as asset_type
        FROM assets a
        JOIN asset_types at ON a.type_id = at.id
        LEFT JOIN network_assets na ON a.id = na.asset_id
        LEFT JOIN network_racks nr ON a.id = nr.core_switch_id AND nr.is_active = 1
        WHERE a.is_switch = 1
        AND a.status = 'Active' 
        AND a.is_it_assets = 1
        AND a.deleted_at IS NULL
        AND nr.core_switch_id IS NULL
        ORDER BY a.name ASC
    ");
    $switches_stmt->execute();
    $core_switches = $switches_stmt->fetchAll();

    // Get asset statistics for dashboard
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT nr.id) as total_racks,
            COUNT(DISTINCT CASE WHEN nr.core_switch_id IS NOT NULL THEN nr.id END) as racks_with_core,
            COUNT(DISTINCT na.asset_id) as total_network_assets,
            COUNT(DISTINCT CASE WHEN na.last_ping_status = 'Online' THEN na.asset_id END) as online_assets
        FROM network_racks nr
        LEFT JOIN network_assets na ON nr.id = na.rack_id
        WHERE nr.is_active = 1
    ");
    $stats_stmt->execute();
    $dashboard_stats = $stats_stmt->fetch();

} catch (Exception $e) {
    $error_message = "Error loading data: " . $e->getMessage();
    $floors = [];
    $racks = [];
    $core_switches = [];
    $dashboard_stats = [
        'total_racks' => 0,
        'racks_with_core' => 0,
        'total_network_assets' => 0,
        'online_assets' => 0
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Manage Network Racks - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <style>
        .management-card {
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .management-card:hover {
            transform: translateY(-2px);
        }
        .floor-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #007bff;
        }
        .rack-item {
            background: #e3f2fd;
            border-radius: 6px;
            padding: 0.75rem;
            margin: 0.5rem 0;
            border-left: 3px solid #2196f3;
        }
        .core-switch-badge {
            background: #28a745;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
        }
        .no-switch-badge {
            background: #ffc107;
            color: #212529;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
        }
        .rack-actions {
            display: flex;
            gap: 5px;
        }
        .rack-details {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 0.25rem;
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
                                <i class="fas fa-server me-2 text-primary"></i>Manage Network Racks
                            </h3>
                            <h6 class="op-7 mb-2">Configure network infrastructure and rack assignments</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="assign-ip-addresses.php" class="btn btn-info btn-round me-2">
                                <i class="fas fa-network-wired me-2"></i>Assign IPs
                            </a>
                            <a href="rack-status.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-server me-2"></i>Rack Status
                            </a>
                            <a href="../index.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to Assets
                            </a>
                        </div>
                    </div>

                    <!-- Dashboard Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card stats-card">
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-3">
                                            <h3 class="mb-1"><?php echo $dashboard_stats['total_racks']; ?></h3>
                                            <small>Total Racks</small>
                                        </div>
                                        <div class="col-3">
                                            <h3 class="mb-1"><?php echo $dashboard_stats['racks_with_core']; ?></h3>
                                            <small>With Core Switch</small>
                                        </div>
                                        <div class="col-3">
                                            <h3 class="mb-1"><?php echo $dashboard_stats['total_network_assets']; ?></h3>
                                            <small>Network Assets</small>
                                        </div>
                                        <div class="col-3">
                                            <h3 class="mb-1"><?php echo $dashboard_stats['online_assets']; ?></h3>
                                            <small>Online Assets</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Success/Error Messages -->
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

                    <div class="row">
                        <!-- Add Rack Form -->
                        <div class="col-md-8 mb-4 mx-auto">
                            <div class="card management-card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Add Network Rack</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="add_rack">
                                        <div class="mb-3">
                                            <label class="form-label">Rack Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="rack_name" required
                                                   placeholder="e.g., Rack-A1, Network-Rack-01">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Floor <span class="text-danger">*</span></label>
                                            <select class="form-select" name="floor_id" required>
                                                <option value="">Select Floor</option>
                                                <?php foreach ($floors as $floor): ?>
                                                <option value="<?php echo $floor['id']; ?>">
                                                    <?php echo htmlspecialchars($floor['floor_name']); ?>
                                                    <?php if ($floor['building']): ?>
                                                    - <?php echo htmlspecialchars($floor['building']); ?>
                                                    <?php endif; ?>
                                                    <?php if ($floor['floor_number']): ?>
                                                    (Floor <?php echo $floor['floor_number']; ?>)
                                                    <?php endif; ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Room Number</label>
                                            <input type="text" class="form-control" name="room_no"
                                                   placeholder="e.g., Room 101, Server Room A">
                                        </div>
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-plus me-2"></i>Add Rack
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Floors and Racks List -->
                    <div class="card management-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Network Racks by Floor</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($floors)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No floors configured yet. Please contact administrator to add floors.</p>
                                <a href="../../admin/floors/" class="btn btn-primary">
                                    <i class="fas fa-building me-2"></i>Manage Floors
                                </a>
                            </div>
                            <?php else: ?>
                            <?php foreach ($floors as $floor): ?>
                            <div class="floor-item">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="mb-0">
                                        <i class="fas fa-building me-2"></i>
                                        <?php echo htmlspecialchars($floor['floor_name']); ?>
                                        <?php if ($floor['building']): ?>
                                        <small class="text-muted">- <?php echo htmlspecialchars($floor['building']); ?></small>
                                        <?php endif; ?>
                                        <?php if ($floor['floor_number']): ?>
                                        <small class="text-muted">(Floor <?php echo $floor['floor_number']; ?>)</small>
                                        <?php endif; ?>
                                    </h6>
                                    <span class="badge bg-primary"><?php echo $floor['rack_count']; ?> Racks</span>
                                </div>

                                <!-- Racks for this floor -->
                                <?php 
                                $floor_racks = array_filter($racks, function($rack) use ($floor) {
                                    return $rack['floor_id'] == $floor['id'];
                                });
                                ?>

                                <?php if (empty($floor_racks)): ?>
                                <div class="rack-item">
                                    <p class="text-muted mb-0"><em>No network racks on this floor</em></p>
                                </div>
                                <?php else: ?>
                                <?php foreach ($floor_racks as $rack): ?>
                                <div class="rack-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center mb-1">
                                                <strong><?php echo htmlspecialchars($rack['rack_name']); ?></strong>
                                                <?php if ($rack['room_no']): ?>
                                                <small class="text-muted ms-2">- <?php echo htmlspecialchars($rack['room_no']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="rack-details">
                                                <i class="fas fa-server me-1"></i>Status: <?php echo ucfirst($rack['rack_status'] ?? 'Active'); ?>
                                                | <i class="fas fa-network-wired me-1"></i>Assets: <?php echo $rack['total_assets']; ?>
                                                | <i class="fas fa-calendar me-1"></i>Added: <?php echo date('M j, Y', strtotime($rack['created_at'])); ?>
                                                <?php if ($rack['room_no']): ?>
                                                | <i class="fas fa-door-open me-1"></i>Room: <?php echo htmlspecialchars($rack['room_no']); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($rack['core_switch_id']): ?>
                                            <div class="core-switch-info text-end mb-2">
                                                <span class="core-switch-badge" title="Core Switch: <?php echo htmlspecialchars($rack['core_switch_name']); ?>">
                                                    <i class="fas fa-network-wired me-1"></i>
                                                    <?php echo htmlspecialchars($rack['core_switch_name']); ?>
                                                    <?php 
                                                    $status_color = 'secondary';
                                                    if ($rack['core_switch_status'] === 'Online') $status_color = 'success';
                                                    elseif ($rack['core_switch_status'] === 'Offline') $status_color = 'danger';
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_color; ?> ms-1"><?php echo $rack['core_switch_status'] ?? 'Unknown'; ?></span>
                                                </span>
                                                <?php if ($rack['core_switch_ip']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($rack['core_switch_ip']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                            <?php else: ?>
                                            <div class="text-end mb-2">
                                                <span class="no-switch-badge">
                                                    <i class="fas fa-exclamation-triangle me-1"></i>No Core Switch
                                                </span>
                                            </div>
                                            <?php endif; ?>
                                            <div class="rack-actions">
                                                <?php if ($rack['core_switch_id']): ?>
                                                <button class="btn btn-sm btn-outline-warning me-1" 
                                                        onclick="pingCoreSwitch(<?php echo $rack['core_switch_id']; ?>)"
                                                        title="Ping Core Switch">
                                                    <i class="fas fa-satellite-dish"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-outline-primary me-1" 
                                                        onclick="assignCoreSwitch(<?php echo $rack['id']; ?>, '<?php echo htmlspecialchars($rack['rack_name'], ENT_QUOTES); ?>')"
                                                        title="<?php echo $rack['core_switch_id'] ? 'Change' : 'Assign'; ?> Core Switch">
                                                    <i class="fas fa-<?php echo $rack['core_switch_id'] ? 'edit' : 'cog'; ?>"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-info me-1"
                                                        onclick="assignAssetsToRack(<?php echo $rack['id']; ?>, '<?php echo htmlspecialchars($rack['rack_name'], ENT_QUOTES); ?>')"
                                                        title="Assign Assets">
                                                    <i class="fas fa-server"></i>
                                                </button>
                                                <a href="rack-floor.php?rack_id=<?php echo $rack['id']; ?>" 
                                                   class="btn btn-sm btn-outline-success me-1"
                                                   title="View Rack Details"
                                                   target="_blank">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($rack['core_switch_id']): ?>
                                                <button class="btn btn-sm btn-outline-danger"
                                                        onclick="removeCoreSwitch(<?php echo $rack['id']; ?>, '<?php echo htmlspecialchars($rack['rack_name'], ENT_QUOTES); ?>')"
                                                        title="Remove Core Switch">
                                                    <i class="fas fa-unlink"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Assign Core Switch Modal -->
                    <div class="modal fade" id="assignCoreSwitchModal" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" id="assignCoreSwitchForm">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Assign Core Switch</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="action" value="assign_core_switch">
                                        <input type="hidden" name="rack_id" id="rackId">

                                        <p>Assign a core switch to rack: <strong id="rackNameDisplay"></strong></p>

                                        <div class="mb-3">
                                            <label class="form-label">Core Switch <span class="text-danger">*</span></label>
                                            <select class="form-select" name="core_switch_id" required>
                                                <option value="">Select Core Switch</option>
                                                <?php foreach ($core_switches as $switch): ?>
                                                <option value="<?php echo $switch['id']; ?>">
                                                    <?php echo htmlspecialchars($switch['name']) . ' (' . htmlspecialchars($switch['asset_tag']) . ')'; ?>
                                                    <?php if ($switch['ip_address']): ?>
                                                    - <?php echo htmlspecialchars($switch['ip_address']); ?>
                                                    <?php if ($switch['last_ping_status']): ?>
                                                    (<?php echo $switch['last_ping_status']; ?>)
                                                    <?php endif; ?>
                                                    <?php endif; ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <?php if (empty($core_switches)): ?>
                                            <small class="text-muted">No available switches found. Make sure you have Switch assets marked as is_switch=1 in the system.</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Assign Core Switch</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Remove Core Switch Modal -->
                    <div class="modal fade" id="removeCoreSwitchModal" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" id="removeCoreSwitchForm">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Remove Core Switch</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="action" value="remove_core_switch">
                                        <input type="hidden" name="rack_id" id="removeRackId">

                                        <p>Are you sure you want to remove the core switch from rack: <strong id="removeRackNameDisplay"></strong>?</p>
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            This will unassign the core switch and mark it as available for other racks.
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-danger">Remove Core Switch</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Assign Assets to Rack Modal -->
                    <div class="modal fade" id="assignAssetsModal" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <form method="POST" id="assignAssetsForm">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Assign Assets to Rack</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="action" value="assign_assets_to_rack">
                                        <input type="hidden" name="rack_id" id="assetsRackId">

                                        <p>Assign network assets to rack: <strong id="assetsRackNameDisplay"></strong></p>

                                        <div class="mb-3">
                                            <label class="form-label">Available Network Assets</label>
                                            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                                <table class="table table-sm table-hover">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th width="50">
                                                                <input type="checkbox" id="selectAllAssets">
                                                            </th>
                                                            <th>Asset</th>
                                                            <th>Type</th>
                                                            <th>IP Address</th>
                                                            <th>Status</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="availableAssetsList">
                                                        <!-- Will be populated by JavaScript -->
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-success">Assign Selected Assets</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.6.0.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
        function assignCoreSwitch(rackId, rackName) {
            $('#rackId').val(rackId);
            $('#rackNameDisplay').text(rackName);
            $('#assignCoreSwitchModal').modal('show');
        }

        function removeCoreSwitch(rackId, rackName) {
            $('#removeRackId').val(rackId);
            $('#removeRackNameDisplay').text(rackName);
            $('#removeCoreSwitchModal').modal('show');
        }

        function assignAssetsToRack(rackId, rackName) {
            $('#assetsRackId').val(rackId);
            $('#assetsRackNameDisplay').text(rackName);

            // Load available assets
            loadAvailableAssets(rackId);

            $('#assignAssetsModal').modal('show');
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
                        // Show success message and reload page to update status
                        showAlert('success', 'Ping successful: ' + response.message);
                        setTimeout(() => location.reload(), 2000);
                    } else {
                        showAlert('danger', 'Ping failed: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Ping error:', error);
                    showAlert('danger', 'Error pinging core switch: ' + error);
                },
                complete: function() {
                    btn.html(originalHtml).prop('disabled', false);
                }
            });
        }

        function loadAvailableAssets(rackId) {
            const tbody = $('#availableAssetsList');
            tbody.html('<tr><td colspan="5" class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>');

            $.ajax({
                url: 'ajax/get-available-assets.php',
                method: 'GET',
                data: { rack_id: rackId },
                dataType: 'json',
                success: function(response) {
                    tbody.empty();

                    if (response.error) {
                        tbody.html(`<tr><td colspan="5" class="text-center text-danger">Error: ${response.error}</td></tr>`);
                        return;
                    }

                    if (response.length === 0) {
                        tbody.html('<tr><td colspan="5" class="text-center text-muted">No available assets found</td></tr>');
                        return;
                    }

                    response.forEach(function(asset) {
                        const statusBadge = asset.last_ping_status ? 
                            `<span class="badge bg-${asset.last_ping_status === 'Online' ? 'success' : (asset.last_ping_status === 'Offline' ? 'danger' : 'secondary')} badge-sm">${asset.last_ping_status}</span>` : 
                            '<span class="badge bg-secondary badge-sm">Unknown</span>';

                        const isCurrentlyAssigned = asset.rack_id == rackId ? ' (Currently assigned)' : '';

                        const row = `
                            <tr>
                                <td>
                                    <input type="checkbox" name="asset_ids[]" value="${asset.id}" class="asset-checkbox">
                                </td>
                                <td>
                                    <strong>${escapeHtml(asset.name)}</strong>${isCurrentlyAssigned}<br>
                                    <small class="text-muted">${escapeHtml(asset.asset_tag)}</small>
                                </td>
                                <td>
                                    ${escapeHtml(asset.asset_type || 'N/A')}<br>
                                    <small class="text-muted">${escapeHtml((asset.brand || '') + ' ' + (asset.model || ''))}</small>
                                </td>
                                <td>${escapeHtml(asset.ip_address || 'N/A')}</td>
                                <td>${statusBadge}</td>
                            </tr>
                        `;
                        tbody.append(row);
                    });
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error:', error);
                    tbody.html('<tr><td colspan="5" class="text-center text-danger">Error loading assets</td></tr>');
                }
            });
        }

        function showAlert(type, message) {
            const alertHtml = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    <strong><i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>${type === 'success' ? 'Success!' : 'Error!'}</strong> ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            $('.page-inner').prepend(alertHtml);
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Select all assets checkbox
        $(document).on('change', '#selectAllAssets', function() {
            $('.asset-checkbox').prop('checked', this.checked);
        });

        // Update select all when individual checkboxes change
        $(document).on('change', '.asset-checkbox', function() {
            const totalCheckboxes = $('.asset-checkbox').length;
            const checkedCheckboxes = $('.asset-checkbox:checked').length;
            $('#selectAllAssets').prop('checked', totalCheckboxes === checkedCheckboxes);
        });

        // Validate asset assignment form
        $('#assignAssetsForm').on('submit', function(e) {
            const checkedAssets = $('.asset-checkbox:checked').length;
            if (checkedAssets === 0) {
                e.preventDefault();
                showAlert('warning', 'Please select at least one asset to assign.');
                return false;
            }
        });

        // Form validation for assign core switch
        $('#assignCoreSwitchForm').on('submit', function(e) {
            const coreSwitchId = $('select[name="core_switch_id"]').val();
            if (!coreSwitchId) {
                e.preventDefault();
                showAlert('warning', 'Please select a core switch.');
                return false;
            }
        });

        // Auto-refresh page after successful form submission
        <?php if ($success_message): ?>
        setTimeout(function() {
            $('.alert-success').fadeOut();
        }, 5000);
        <?php endif; ?>

        // Initialize tooltips
        $(document).ready(function() {
            $('[title]').tooltip();
        });
    </script>
</body>
</html>
