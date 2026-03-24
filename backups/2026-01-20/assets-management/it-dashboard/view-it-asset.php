<?php
// assets-management/it-dashboard/index.php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$success_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Search and filter parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$department_filter = $_GET['department'] ?? '';

try {
    $pdo = getDatabaseConnection();

    // Check what columns exist in the users table
    try {
        $user_columns = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_COLUMN);
        $user_name_field = in_array('name', $user_columns) ? 'u.name' : 
                          (in_array('full_name', $user_columns) ? 'u.full_name' : 
                          (in_array('username', $user_columns) ? 'u.username' : 
                          (in_array('first_name', $user_columns) ? "CONCAT(u.first_name, ' ', COALESCE(u.last_name, ''))" : 'NULL')));
    } catch (Exception $e) {
        $user_name_field = 'NULL';
    }

    // Build WHERE clause for filters - only IT assets
    $where_conditions = ["a.deleted_at IS NULL", "a.is_it_assets = 1"];
    $params = [];

    if (!empty($search)) {
        $where_conditions[] = "(a.asset_tag LIKE ? OR a.name LIKE ? OR a.brand LIKE ? OR a.model LIKE ?)";
        $search_param = '%' . $search . '%';
        $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    }

    if (!empty($category_filter)) {
        $where_conditions[] = "a.category_id = ?";
        $params[] = $category_filter;
    }

    if (!empty($type_filter)) {
        $where_conditions[] = "a.type_id = ?";
        $params[] = $type_filter;
    }

    if (!empty($status_filter)) {
        $where_conditions[] = "a.status = ?";
        $params[] = $status_filter;
    }

    if (!empty($department_filter)) {
        $where_conditions[] = "a.department_id = ?";
        $params[] = $department_filter;
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Get total count for pagination
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM assets a
        WHERE $where_clause
    ");
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $per_page);

    // Get IT assets with pagination - including network assets data
    $assets_stmt = $pdo->prepare("
        SELECT a.id, a.asset_tag, a.name, a.brand, a.model, a.serial_number,
               a.status, a.condition_status, a.room_no, a.location, a.created_at, 
               a.department_id, a.room_no,
               ac.name as category_name, ac.color as category_color,
               at.name as asset_type,
               d.name as department_name,
               r.name as room_name,
               na.ip_address, na.mac_address, na.rack_location, na.port_number, 
               na.network_segment, na.last_ping_status, na.last_ping_time, 
               na.last_response_time, na.uptime_percentage, na.rack_id, na.is_core_switch,
               $user_name_field as assigned_user_name
        FROM assets a
        LEFT JOIN asset_categories ac ON a.category_id = ac.id
        LEFT JOIN asset_types at ON a.type_id = at.id
        LEFT JOIN departments d ON a.department_id = d.id AND d.type = 'department'
        LEFT JOIN departments r ON a.room_no = r.id AND r.type = 'room'
        LEFT JOIN users u ON a.assigned_to = u.id
        LEFT JOIN network_assets na ON a.id = na.asset_id
        WHERE $where_clause
        ORDER BY a.created_at DESC
        LIMIT $per_page OFFSET $offset
    ");
    $assets_stmt->execute($params);
    $assets = $assets_stmt->fetchAll();

    // Get filter options from asset_categories
    $categories_stmt = $pdo->prepare("SELECT id, name FROM asset_categories WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name");
    $categories_stmt->execute();
    $categories = $categories_stmt->fetchAll();

    // Get asset types
    $types_stmt = $pdo->prepare("SELECT id, name FROM asset_types WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name");
    $types_stmt->execute();
    $asset_types = $types_stmt->fetchAll();

    // Get departments with type='department'
    $departments_stmt = $pdo->prepare("SELECT id, name FROM departments WHERE type = 'department' AND deleted_at IS NULL ORDER BY name");
    $departments_stmt->execute();
    $departments = $departments_stmt->fetchAll();

    // Get IT asset statistics
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_assets,
            SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active_assets,
            SUM(CASE WHEN status = 'Inactive' THEN 1 ELSE 0 END) as inactive_assets,
            SUM(CASE WHEN status = 'Under Maintenance' THEN 1 ELSE 0 END) as maintenance_assets,
            SUM(CASE WHEN status = 'Retired' THEN 1 ELSE 0 END) as retired_assets
        FROM assets 
        WHERE deleted_at IS NULL AND is_it_assets = 1
    ");
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch();

    // Get network statistics for IT assets
    $network_stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_network_assets,
            SUM(CASE WHEN na.last_ping_status = 'Online' THEN 1 ELSE 0 END) as online_count,
            SUM(CASE WHEN na.last_ping_status = 'Offline' THEN 1 ELSE 0 END) as offline_count,
            SUM(CASE WHEN na.last_ping_status = 'Unknown' OR na.last_ping_status IS NULL THEN 1 ELSE 0 END) as unknown_count,
            AVG(na.uptime_percentage) as avg_uptime
        FROM network_assets na
        JOIN assets a ON na.asset_id = a.id
        WHERE a.deleted_at IS NULL AND a.is_it_assets = 1
    ");
    $network_stats_stmt->execute();
    $network_stats = $network_stats_stmt->fetch();

    // Get racks
    $racks_stmt = $pdo->prepare("SELECT id, name FROM departments WHERE type = 'rack' AND deleted_at IS NULL ORDER BY name");
    $racks_stmt->execute();
    $racks = $racks_stmt->fetchAll();

} catch (Exception $e) {
    $error_message = "Error loading IT assets: " . $e->getMessage();
    $assets = [];
    $categories = [];
    $asset_types = [];
    $departments = [];
    $stats = [
        'total_assets' => 0,
        'active_assets' => 0,
        'inactive_assets' => 0,
        'maintenance_assets' => 0,
        'retired_assets' => 0
    ];
    $network_stats = [
        'total_network_assets' => 0,
        'online_count' => 0,
        'offline_count' => 0,
        'unknown_count' => 0,
        'avg_uptime' => 0
    ];
    $total_pages = 0;
	$racks = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();

        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_network_details':
                    $asset_id = $_POST['asset_id'];
                    $ip_address = trim($_POST['ip_address']);
                    $mac_address = trim($_POST['mac_address']);
                    $rack_location = trim($_POST['rack_location']);
                    $port_number = trim($_POST['port_number']);
                    $network_segment = trim($_POST['network_segment']);
                    $ping_enabled = isset($_POST['ping_enabled']) ? 1 : 0;
                    $rack_id = $_POST['rack_id'] ?: null;
                    $is_core_switch = isset($_POST['is_core_switch']) ? 1 : 0;

                    // Check if network details already exist for this asset
                    $check_stmt = $pdo->prepare("SELECT id FROM network_assets WHERE asset_id = ?");
                    $check_stmt->execute([$asset_id]);

                    if ($check_stmt->fetch()) {
                        // Update existing record
                        $stmt = $pdo->prepare("
                            UPDATE network_assets 
                            SET ip_address = ?, mac_address = ?, rack_location = ?, port_number = ?, 
                                network_segment = ?, ping_enabled = ?, rack_id = ?, is_core_switch = ?, 
                                updated_at = NOW()
                            WHERE asset_id = ?
                        ");
                        $stmt->execute([
                            $ip_address, $mac_address, $rack_location, $port_number, 
                            $network_segment, $ping_enabled, $rack_id, $is_core_switch, $asset_id
                        ]);
                        $_SESSION['success_message'] = "Network details updated successfully!";
                    } else {
                        // Insert new record
                        $stmt = $pdo->prepare("
                            INSERT INTO network_assets 
                            (asset_id, ip_address, mac_address, rack_location, port_number, 
                             network_segment, ping_enabled, last_ping_status, rack_id, is_core_switch, created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, 'Unknown', ?, ?, NOW(), NOW())
                        ");
                        $stmt->execute([
                            $asset_id, $ip_address, $mac_address, $rack_location, $port_number, 
                            $network_segment, $ping_enabled, $rack_id, $is_core_switch
                        ]);
                        $_SESSION['success_message'] = "Network details added successfully!";
                    }
                    break;
            }
        }
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header('Location: index.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>IT Assets Dashboard - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

    <style>
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            transition: transform 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .network-card {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
            border-radius: 15px;
            transition: transform 0.3s ease;
        }
        .network-card:hover {
            transform: translateY(-5px);
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
        }
        .category-badge {
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            border-radius: 8px;
            color: white;
        }
        .search-filters {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .action-buttons .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .add-asset-btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            border-radius: 25px;
            padding: 0.75rem 2rem;
            color: white;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .add-asset-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
            color: white;
        }
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
        }
        .location-info {
            font-size: 0.9rem;
        }
        .location-info .text-muted {
            font-size: 0.8rem;
        }
        .network-status {
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            border-radius: 8px;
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
                                <i class="fas fa-laptop-code me-2 text-primary"></i>IT Assets Dashboard
                            </h3>
                            <h6 class="op-7 mb-2">Manage and monitor IT infrastructure assets</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="rack-status.php" class="btn btn-info btn-round me-2">
                                <i class="fas fa-server me-2"></i>Rack Status
                            </a>
                            <a href="../floors/index.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-building me-2"></i>Manage Floors
                            </a>
                            <a href="../add-asset.php" class="btn add-asset-btn">
                                <i class="fas fa-plus me-2"></i>Add IT Asset
                            </a>
                        </div>
                    </div>

                    <!-- Success Message -->
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Error Message -->
                    <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- IT Asset Statistics -->
                    <div class="row mb-4">
                        <div class="col-sm-6 col-md-3">
                            <div class="card stats-card p-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-laptop fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1"><?php echo number_format($stats['total_assets'] ?? 0); ?></h4>
                                        <p class="mb-0 small">Total IT Assets</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card text-white p-3" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-check-circle fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1"><?php echo number_format($stats['active_assets'] ?? 0); ?></h4>
                                        <p class="mb-0 small">Active</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card text-white p-3" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-tools fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1"><?php echo number_format($stats['maintenance_assets'] ?? 0); ?></h4>
                                        <p class="mb-0 small">Maintenance</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card network-card p-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-network-wired fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1"><?php echo number_format($network_stats['online_count'] ?? 0); ?></h4>
                                        <p class="mb-0 small">Online</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Network Status Summary -->
                    <?php if ($network_stats['total_network_assets'] > 0): ?>
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-wifi me-2"></i>Network Status Overview</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-md-3">
                                            <div class="mb-2">
                                                <h4 class="text-success"><?php echo $network_stats['online_count']; ?></h4>
                                                <small class="text-muted">Online</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="mb-2">
                                                <h4 class="text-danger"><?php echo $network_stats['offline_count']; ?></h4>
                                                <small class="text-muted">Offline</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="mb-2">
                                                <h4 class="text-secondary"><?php echo $network_stats['unknown_count']; ?></h4>
                                                <small class="text-muted">Unknown</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="mb-2">
                                                <h4 class="text-info"><?php echo number_format($network_stats['avg_uptime'] ?? 0, 1); ?>%</h4>
                                                <small class="text-muted">Avg Uptime</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Search and Filters -->
                    <div class="search-filters">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="search" class="form-label">Search IT Assets</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       placeholder="Asset tag, name, brand..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="category" class="form-label">Category</label>
                                <select class="form-select select2" id="category" name="category" data-placeholder="All Categories">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                            <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="type" class="form-label">Asset Type</label>
                                <select class="form-select select2" id="type" name="type" data-placeholder="All Types">
                                    <option value="">All Types</option>
                                    <?php foreach ($asset_types as $type): ?>
                                    <option value="<?php echo $type['id']; ?>" 
                                            <?php echo $type_filter == $type['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select select2" id="status" name="status" data-placeholder="All Status">
                                    <option value="">All Status</option>
                                    <option value="Active" <?php echo $status_filter == 'Active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="Inactive" <?php echo $status_filter == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="Under Maintenance" <?php echo $status_filter == 'Under Maintenance' ? 'selected' : ''; ?>>Under Maintenance</option>
                                    <option value="Retired" <?php echo $status_filter == 'Retired' ? 'selected' : ''; ?>>Retired</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="department" class="form-label">Department</label>
                                <select class="form-select select2" id="department" name="department" data-placeholder="All Departments">
                                    <option value="">All Departments</option>
                                    <?php foreach ($departments as $department): ?>
                                    <option value="<?php echo $department['id']; ?>" 
                                            <?php echo $department_filter == $department['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($department['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        </form>
                    </div>

                    <!-- IT Assets Table -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <h4 class="card-title mb-0">
                                    <i class="fas fa-list me-2"></i>IT Assets List
                                </h4>
                                <div class="ms-auto d-flex align-items-center gap-2">
                                    <a href="../export-assets.php?search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&department=<?php echo $department_filter; ?>&is_it_assets=1" class="btn btn-success btn-sm">
                                        <i class="fas fa-file-excel me-1"></i>Export Excel
                                    </a>
                                    <span class="badge bg-primary"><?php echo number_format($total_records); ?> IT assets found</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Asset Tag</th>
                                            <th>Name</th>
                                            <th>Category</th>
                                            <th>Network Info</th>
                                            <th>Location</th>
                                            <th>Status</th>
                                            <th>Assigned To</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($assets)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <i class="fas fa-laptop fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No IT assets found matching your criteria.</p>
                                                <a href="../add-asset.php" class="btn btn-primary">
                                                    <i class="fas fa-plus me-2"></i>Add Your First IT Asset
                                                </a>
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                        <?php foreach ($assets as $asset): ?>
                                        <tr>
                                            <td>
                                                <strong class="text-primary"><?php echo htmlspecialchars($asset['asset_tag']); ?></strong>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($asset['name']); ?></strong>
                                                    <?php if ($asset['brand'] || $asset['model']): ?>
                                                    <br><small class="text-muted">
                                                        <?php echo htmlspecialchars(trim($asset['brand'] . ' ' . $asset['model'])); ?>
                                                    </small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($asset['category_name']): ?>
                                                <span class="category-badge" style="background-color: <?php echo $asset['category_color']; ?>;">
                                                    <?php echo htmlspecialchars($asset['category_name']); ?>
                                                </span>
                                                <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($asset['ip_address']): ?>
                                                <div class="small">
                                                    <div>
                                                        <span class="status-indicator status-<?php echo strtolower($asset['last_ping_status'] ?? 'unknown'); ?>"></span>
                                                        <strong><?php echo htmlspecialchars($asset['ip_address']); ?></strong>
                                                    </div>
                                                    <?php if ($asset['rack_location']): ?>
                                                    <div class="text-muted">
                                                        <i class="fas fa-server me-1"></i><?php echo htmlspecialchars($asset['rack_location']); ?>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if ($asset['last_ping_status']): ?>
                                                    <span class="network-status badge bg-<?php echo $asset['last_ping_status'] === 'Online' ? 'success' : ($asset['last_ping_status'] === 'Offline' ? 'danger' : 'secondary'); ?>">
                                                        <?php echo $asset['last_ping_status']; ?>
                                                    </span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php else: ?>
                                                <span class="text-muted small">No network config</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="location-info">
                                                    <?php if ($asset['department_name']): ?>
                                                    <div><strong><?php echo htmlspecialchars($asset['department_name']); ?></strong></div>
                                                    <?php endif; ?>

                                                    <?php 
                                                    $location_parts = [];
                                                    if ($asset['room_name']) $location_parts[] = $asset['room_name'];
                                                    if ($asset['room_no']) $location_parts[] = 'Room ' . $asset['room_no'];
                                                    if ($asset['location']) $location_parts[] = $asset['location'];

                                                    if (!empty($location_parts)): ?>
                                                    <small class="text-muted">
                                                        <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars(implode(' • ', $location_parts)); ?>
                                                    </small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php
                                                $status_colors = [
                                                    'Active' => 'success',
                                                    'Inactive' => 'secondary',
                                                    'Under Maintenance' => 'warning',
                                                    'Retired' => 'danger'
                                                ];
                                                $status_color = $status_colors[$asset['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $status_color; ?> status-badge">
                                                    <?php echo htmlspecialchars($asset['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($asset['assigned_user_name'] ?? 'Not Assigned'); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="../view-asset.php?id=<?php echo $asset['id']; ?>" 
                                                       class="btn btn-info btn-sm" title="View Asset">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="../edit-asset.php?id=<?php echo $asset['id']; ?>" 
                                                       class="btn btn-warning btn-sm" title="Edit Asset">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <?php if ($asset['ip_address']): ?>
                                                    <button class="btn btn-success btn-sm" title="Ping Asset" 
                                                            onclick="pingAsset(<?php echo $asset['id']; ?>)">
                                                        <i class="fas fa-satellite-dish"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                    <a href="../qrcode-asset.php?id=<?php echo $asset['id']; ?>" 
                                                       class="btn btn-secondary btn-sm" title="QR Code">
                                                        <i class="fas fa-qrcode"></i>
                                                    </a>
                                                    <button class="btn btn-primary btn-sm" title="Add Network Details" 
                                                            data-bs-toggle="modal" data-bs-target="#networkDetailsModal"
                                                            onclick="loadNetworkDetails(<?php echo $asset['id']; ?>)">
                                                        <i class="fas fa-network-wired"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                            <nav aria-label="IT Assets pagination" class="mt-4">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&department=<?php echo $department_filter; ?>">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                    <?php endif; ?>

                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);

                                    for ($i = $start_page; $i <= $end_page; $i++):
                                    ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&department=<?php echo $department_filter; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                    <?php endfor; ?>

                                    <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&department=<?php echo $department_filter; ?>">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Network Details Modal -->
    <div class="modal fade" id="networkDetailsModal" tabindex="-1" aria-labelledby="networkDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="networkDetailsModalLabel">Add/Edit Network Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="networkDetailsForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_network_details">
                        <input type="hidden" name="asset_id" id="assetId">

                        <div class="mb-3">
                            <label for="ip_address" class="form-label">IP Address</label>
                            <input type="text" class="form-control" id="ip_address" name="ip_address">
                        </div>
                        <div class="mb-3">
                            <label for="mac_address" class="form-label">MAC Address</label>
                            <input type="text" class="form-control" id="mac_address" name="mac_address">
                        </div>
                        <div class="mb-3">
                            <label for="rack_location" class="form-label">Rack Location</label>
                            <input type="text" class="form-control" id="rack_location" name="rack_location">
                        </div>
                        <div class="mb-3">
                            <label for="port_number" class="form-label">Port Number</label>
                            <input type="text" class="form-control" id="port_number" name="port_number">
                        </div>
                        <div class="mb-3">
                            <label for="network_segment" class="form-label">Network Segment</label>
                            <input type="text" class="form-control" id="network_segment" name="network_segment">
                        </div>
                        <div class="mb-3">
                            <label for="rack_id" class="form-label">Rack</label>
                            <select class="form-select select2-modal" id="rack_id" name="rack_id" data-placeholder="Select Rack">
                                <option value="">Select Rack</option>
                                <?php foreach ($racks as $rack): ?>
                                    <option value="<?php echo $rack['id']; ?>"><?php echo htmlspecialchars($rack['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="ping_enabled" name="ping_enabled">
                                <label class="form-check-label" for="ping_enabled">
                                    Enable Ping Monitoring
                                </label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_core_switch" name="is_core_switch">
                                <label class="form-check-label" for="is_core_switch">
                                    Is Core Switch
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save changes</button>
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

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%',
                allowClear: true
            });

             // Initialize Select2 for modal
            $('.select2-modal').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#networkDetailsModal'), // Attach to modal for proper display
                width: '100%',
                allowClear: true
            });
        });

        function pingAsset(assetId) {
            const btn = $(`button[onclick="pingAsset(${assetId})"]`);
            const originalHtml = btn.html();

            // Show loading state
            btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

            $.ajax({
                url: 'ajax/ping-asset.php',
                method: 'POST',
                data: { asset_id: assetId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Refresh the page to show updated status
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

        function loadNetworkDetails(assetId) {
            $('#assetId').val(assetId); // Set asset_id in the hidden field

            $.ajax({
                url: 'ajax/get-network-details.php',
                method: 'GET',
                data: { asset_id: assetId },
                dataType: 'json',
                success: function(data) {
                    if (data) {
                        $('#ip_address').val(data.ip_address);
                        $('#mac_address').val(data.mac_address);
                        $('#rack_location').val(data.rack_location);
                        $('#port_number').val(data.port_number);
                        $('#network_segment').val(data.network_segment);
						$('#rack_id').val(data.rack_id).trigger('change');
                        $('#ping_enabled').prop('checked', data.ping_enabled == 1);
                        $('#is_core_switch').prop('checked', data.is_core_switch == 1);
                    } else {
                        // Clear the form if no data is found
                        $('#networkDetailsForm')[0].reset();
						$('#rack_id').val('').trigger('change');
                    }
                },
                error: function() {
                    alert('Error loading network details');
                }
            });
        }

    </script>
</body>
</html>