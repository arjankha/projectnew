<?php
/**
 * Assets Management - Main List
 * Uses unified products & product_items tables
 */
include '../includes/initial.php';

$success_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
$offset = ($page - 1) * $per_page;

// Search and filter parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$department_filter = $_GET['department'] ?? '';
$condition_filter = $_GET['condition'] ?? '';
$working_filter = $_GET['working'] ?? '';
$sort_by = $_GET['sort'] ?? 'created_at';
$sort_order = $_GET['order'] ?? 'DESC';

// Validate sort options
$allowed_sorts = ['item_code', 'name', 'created_at', 'status', 'department_name', 'purchase_price'];
if (!in_array($sort_by, $allowed_sorts)) $sort_by = 'created_at';
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

try {
    $pdo = getDatabaseConnection();
    
    // Build WHERE clause for filters
    $where_conditions = ["pi.deleted_at IS NULL"];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(pi.item_code LIKE ? OR pi.name LIKE ? OR pi.brand LIKE ? OR pi.model LIKE ? OR pi.serial_number LIKE ?)";
        $search_param = '%' . $search . '%';
        $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
    }
    
    if (!empty($category_filter)) {
        $where_conditions[] = "p.category_id = ?";
        $params[] = $category_filter;
    }
    
    // Type filter
    if ($type_filter === 'medical') {
        $where_conditions[] = "pi.is_medical = 1";
    } elseif ($type_filter === 'it') {
        $where_conditions[] = "pi.is_it = 1";
    } elseif ($type_filter === 'general') {
        $where_conditions[] = "pi.is_medical = 0 AND pi.is_it = 0";
    }
    
    if (!empty($status_filter)) {
        $where_conditions[] = "pi.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($department_filter)) {
        $where_conditions[] = "pi.department_id = ?";
        $params[] = $department_filter;
    }
    
    if (!empty($condition_filter)) {
        $where_conditions[] = "pi.condition_status = ?";
        $params[] = $condition_filter;
    }
    
    if (!empty($working_filter)) {
        $where_conditions[] = "pi.working_status = ?";
        $params[] = $working_filter;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count for pagination
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        WHERE $where_clause
    ");
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $per_page);
    
    // Build sort clause
    $sort_column = $sort_by;
    if ($sort_by === 'department_name') $sort_column = 'd.name';
    elseif ($sort_by === 'name') $sort_column = 'pi.name';
    
    // Get assets with pagination
    $assets_stmt = $pdo->prepare("
        SELECT pi.id, pi.item_code, pi.name, pi.brand, pi.model, pi.serial_number,
               pi.status, pi.condition_status, pi.working_status, pi.room_no, pi.location_details, 
               pi.created_at, pi.purchase_date, pi.purchase_price, pi.barcode_printed,
               pi.department_id, pi.is_medical, pi.is_it, pi.is_fixed_asset, pi.is_critical,
               pi.warranty_end_date, pi.calibration_due_date, pi.amc_end_date,
               p.name as product_name, p.product_code,
               pc.name as category_name, pc.color as category_color,
               d.name as department_name, d.short_name as dept_short,
               f.floor_name,
               u.full_name as assigned_user_name
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        LEFT JOIN departments d ON pi.department_id = d.id
        LEFT JOIN floors f ON pi.floor_id = f.id
        LEFT JOIN users u ON pi.assigned_to = u.id
        WHERE $where_clause
        ORDER BY $sort_column $sort_order
        LIMIT $per_page OFFSET $offset
    ");
    $assets_stmt->execute($params);
    $assets = $assets_stmt->fetchAll();
    
    // Get filter options
    $categories = $pdo->query("SELECT id, name, color FROM product_categories WHERE deleted_at IS NULL ORDER BY name")->fetchAll();
    $departments = $pdo->query("SELECT id, name, short_name FROM departments WHERE deleted_at IS NULL ORDER BY name")->fetchAll();
    
    // Get statistics
    $stats = $pdo->query("
        SELECT 
            COUNT(*) as total_assets,
            SUM(CASE WHEN status = 'working' THEN 1 ELSE 0 END) as working,
            SUM(CASE WHEN status = 'idle' THEN 1 ELSE 0 END) as idle,
            SUM(CASE WHEN status = 'out_of_service' THEN 1 ELSE 0 END) as out_of_service,
            SUM(CASE WHEN status = 'disposed' THEN 1 ELSE 0 END) as disposed,
            SUM(CASE WHEN is_medical = 1 THEN 1 ELSE 0 END) as medical,
            SUM(CASE WHEN is_it = 1 THEN 1 ELSE 0 END) as it_assets,
            SUM(purchase_price) as total_value
        FROM product_items WHERE deleted_at IS NULL
    ")->fetch();
    
} catch (Exception $e) {
    $error_message = "Error loading assets: " . $e->getMessage();
    $assets = [];
    $categories = [];
    $departments = [];
    $stats = ['total_assets' => 0, 'working' => 0, 'idle' => 0, 'out_of_service' => 0, 'disposed' => 0, 'medical' => 0, 'it_assets' => 0, 'total_value' => 0];
    $total_pages = 0;
    $total_records = 0;
}

// Helper for sort links
function sortLink($column, $label, $currentSort, $currentOrder) {
    $newOrder = ($currentSort === $column && $currentOrder === 'ASC') ? 'DESC' : 'ASC';
    $icon = '';
    if ($currentSort === $column) {
        $icon = $currentOrder === 'ASC' ? '<i class="fas fa-sort-up ms-1"></i>' : '<i class="fas fa-sort-down ms-1"></i>';
    }
    $params = array_merge($_GET, ['sort' => $column, 'order' => $newOrder]);
    return '<a href="?' . http_build_query($params) . '" class="text-decoration-none text-dark">' . $label . $icon . '</a>';
}
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">Assets Management</h3>
        <h6 class="op-7 mb-2">Unified management for all organizational assets</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="dashboard.php" class="btn btn-secondary btn-round me-2">
            <i class="fas fa-chart-pie me-2"></i>Dashboard
        </a>
        <a href="export-assets.php?<?= http_build_query($_GET) ?>" class="btn btn-success btn-round me-2">
            <i class="fas fa-file-excel me-2"></i>Export
        </a>
        <a href="add-asset.php" class="btn btn-primary btn-round">
            <i class="fas fa-plus me-2"></i>Add Asset
        </a>
    </div>
</div>

<!-- Alerts -->
<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error_message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row">
    <div class="col-sm-6 col-lg-3 col-xl">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-boxes"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Assets</p>
                            <h4 class="card-title"><?= number_format($stats['total_assets']) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3 col-xl">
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
                            <p class="card-category">Working</p>
                            <h4 class="card-title"><?= number_format($stats['working']) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3 col-xl">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-pause-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Idle / Available</p>
                            <h4 class="card-title"><?= number_format($stats['idle']) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3 col-xl">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Out of Service</p>
                            <h4 class="card-title"><?= number_format($stats['out_of_service']) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3 col-xl">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-secondary bubble-shadow-small">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Value</p>
                            <h4 class="card-title">₨<?= number_format($stats['total_value']) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Type Filter Tabs -->
<div class="row mb-3">
    <div class="col-12">
        <ul class="nav nav-pills nav-secondary">
            <li class="nav-item">
                <a class="nav-link <?= empty($type_filter) ? 'active' : '' ?>" href="?<?= http_build_query(array_diff_key($_GET, ['type' => '', 'page' => ''])) ?>">
                    <i class="fas fa-th-list me-1"></i>All Assets <span class="badge bg-white text-dark ms-1"><?= number_format($stats['total_assets']) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $type_filter === 'medical' ? 'active' : '' ?>" href="?<?= http_build_query(array_merge($_GET, ['type' => 'medical', 'page' => 1])) ?>">
                    <i class="fas fa-heartbeat me-1"></i>Medical <span class="badge bg-white text-dark ms-1"><?= number_format($stats['medical']) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $type_filter === 'it' ? 'active' : '' ?>" href="?<?= http_build_query(array_merge($_GET, ['type' => 'it', 'page' => 1])) ?>">
                    <i class="fas fa-laptop me-1"></i>IT <span class="badge bg-white text-dark ms-1"><?= number_format($stats['it_assets']) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $type_filter === 'general' ? 'active' : '' ?>" href="?<?= http_build_query(array_merge($_GET, ['type' => 'general', 'page' => 1])) ?>">
                    <i class="fas fa-building me-1"></i>General
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Search and Filters -->
<div class="card card-round mb-4">
    <div class="card-header">
        <div class="card-head-row">
            <div class="card-title"><i class="fas fa-filter me-2"></i>Filters</div>
            <div class="card-tools">
                <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times me-1"></i>Clear All</a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" id="filterForm">
            <?php if ($type_filter): ?><input type="hidden" name="type" value="<?= htmlspecialchars($type_filter) ?>"><?php endif; ?>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Code, name, serial, brand..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Category</label>
                    <select class="form-select select2" name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category_filter == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Status</label>
                    <select class="form-select" name="status">
                        <option value="">All Status</option>
                        <option value="working" <?= $status_filter === 'working' ? 'selected' : '' ?>>Working</option>
                        <option value="idle" <?= $status_filter === 'idle' ? 'selected' : '' ?>>Idle / Available</option>
                        <option value="out_of_service" <?= $status_filter === 'out_of_service' ? 'selected' : '' ?>>Out of Service</option>
                        <option value="disposed" <?= $status_filter === 'disposed' ? 'selected' : '' ?>>Disposed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Department</label>
                    <select class="form-select select2" name="department">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?= $dept['id'] ?>" <?= $department_filter == $dept['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dept['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Working Status</label>
                    <select class="form-select" name="working">
                        <option value="">All</option>
                        <option value="working" <?= $working_filter === 'working' ? 'selected' : '' ?>>Working</option>
                        <option value="not_working" <?= $working_filter === 'not_working' ? 'selected' : '' ?>>Not Working</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Assets Table -->
<div class="card card-round">
    <div class="card-header">
        <div class="card-head-row card-tools-still-right">
            <div class="card-title">
                <i class="fas fa-list me-2"></i>Assets List
                <span class="badge bg-primary ms-2"><?= number_format($total_records) ?> records</span>
            </div>
            <div class="card-tools">
                <div class="dropdown d-inline-block me-2">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-th-list me-1"></i><?= $per_page ?> per page
                    </button>
                    <ul class="dropdown-menu">
                        <?php foreach ([10, 25, 50, 100] as $pp): ?>
                        <li><a class="dropdown-item <?= $per_page == $pp ? 'active' : '' ?>" href="?<?= http_build_query(array_merge($_GET, ['per_page' => $pp, 'page' => 1])) ?>"><?= $pp ?> per page</a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <a href="scan/index.php" class="btn btn-sm btn-info">
                    <i class="fas fa-qrcode me-1"></i>Scan QR
                </a>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="thead-light">
                    <tr>
                        <th style="width: 40px;">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="selectAll">
                            </div>
                        </th>
                        <th><?= sortLink('item_code', 'Asset Code', $sort_by, $sort_order) ?></th>
                        <th><?= sortLink('name', 'Name / Details', $sort_by, $sort_order) ?></th>
                        <th>Type</th>
                        <th>Category</th>
                        <th><?= sortLink('department_name', 'Department', $sort_by, $sort_order) ?></th>
                        <th><?= sortLink('status', 'Status', $sort_by, $sort_order) ?></th>
                        <th>Condition</th>
                        <th class="text-center" style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assets)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-5">
                            <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                            <p class="text-muted mb-0">No assets found matching your criteria</p>
                            <a href="add-asset.php" class="btn btn-primary btn-sm mt-3"><i class="fas fa-plus me-1"></i>Add New Asset</a>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($assets as $asset): ?>
                    <tr>
                        <td>
                            <div class="form-check">
                                <input class="form-check-input asset-checkbox" type="checkbox" value="<?= $asset['id'] ?>">
                            </div>
                        </td>
                        <td>
                            <a href="view-asset.php?id=<?= $asset['id'] ?>" class="fw-bold text-primary">
                                <?= htmlspecialchars($asset['item_code']) ?>
                            </a>
                            <?php if ($asset['barcode_printed']): ?>
                            <span class="badge bg-success ms-1" title="QR Printed"><i class="fas fa-print"></i></span>
                            <?php endif; ?>
                            <?php if ($asset['is_critical']): ?>
                            <span class="badge bg-danger ms-1" title="Critical Asset"><i class="fas fa-star"></i></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($asset['name'] ?: $asset['product_name']) ?></div>
                            <?php if ($asset['brand'] || $asset['model']): ?>
                            <small class="text-muted"><?= htmlspecialchars(trim($asset['brand'] . ' ' . $asset['model'])) ?></small>
                            <?php endif; ?>
                            <?php if ($asset['serial_number']): ?>
                            <br><small class="text-muted"><i class="fas fa-barcode me-1"></i><?= htmlspecialchars($asset['serial_number']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($asset['is_medical']): ?>
                            <span class="badge bg-danger"><i class="fas fa-heartbeat me-1"></i>Medical</span>
                            <?php elseif ($asset['is_it']): ?>
                            <span class="badge bg-info"><i class="fas fa-laptop me-1"></i>IT</span>
                            <?php else: ?>
                            <span class="badge bg-secondary"><i class="fas fa-building me-1"></i>General</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($asset['category_name']): ?>
                            <span class="badge" style="background-color: <?= $asset['category_color'] ?: '#6c757d' ?>; color: white;">
                                <?= htmlspecialchars($asset['category_name']) ?>
                            </span>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div><?= htmlspecialchars($asset['dept_short'] ?: $asset['department_name'] ?: '-') ?></div>
                            <?php if ($asset['floor_name'] || $asset['room_no']): ?>
                            <small class="text-muted">
                                <?= $asset['floor_name'] ? htmlspecialchars($asset['floor_name']) : '' ?>
                                <?= $asset['room_no'] ? ' / Room ' . htmlspecialchars($asset['room_no']) : '' ?>
                            </small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $status_badges = [
                                'working' => 'success',
                                'idle' => 'info',
                                'out_of_service' => 'warning',
                                'disposed' => 'danger'
                            ];
                            $status_labels = [
                                'working' => 'Working',
                                'idle' => 'Idle / Available',
                                'out_of_service' => 'Out of Service',
                                'disposed' => 'Disposed'
                            ];
                            $badge_class = $status_badges[$asset['status']] ?? 'secondary';
                            $status_label = $status_labels[$asset['status']] ?? ucfirst(str_replace('_', ' ', $asset['status']));
                            ?>
                            <span class="badge bg-<?= $badge_class ?>"><?= $status_label ?></span>
                            <?php if ($asset['working_status'] === 'not_working'): ?>
                            <br><span class="badge bg-danger mt-1"><i class="fas fa-times-circle me-1"></i>Not Working</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $cond_badges = ['excellent' => 'success', 'good' => 'primary', 'fair' => 'warning', 'poor' => 'danger', 'damaged' => 'dark'];
                            $cond_class = $cond_badges[$asset['condition_status']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $cond_class ?>"><?= ucfirst($asset['condition_status'] ?? 'N/A') ?></span>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="view-asset.php?id=<?= $asset['id'] ?>" class="btn btn-info btn-round" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit-asset.php?id=<?= $asset['id'] ?>" class="btn btn-warning btn-round" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-secondary btn-round" title="QR Code"
                                        data-bs-toggle="modal" data-bs-target="#qrModal"
                                        data-qr-url="ajax/qr-print.php?id=<?= $asset['id'] ?>">
                                    <i class="fas fa-qrcode"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php if ($total_pages > 0): ?>
    <div class="card-footer">
        <div class="row align-items-center">
            <div class="col-md-6">
                <p class="text-muted mb-0">
                    Showing <?= number_format(($page - 1) * $per_page + 1) ?> to <?= number_format(min($page * $per_page, $total_records)) ?> of <?= number_format($total_records) ?> assets
                </p>
            </div>
            <div class="col-md-6">
                <?php if ($total_pages > 1): ?>
                <nav>
                    <ul class="pagination pagination-primary justify-content-end mb-0">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" title="First">
                                <i class="fas fa-angle-double-left"></i>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                <i class="fas fa-angle-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                <i class="fas fa-angle-right"></i>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" title="Last">
                                <i class="fas fa-angle-double-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Bulk Actions Bar (Hidden by default) -->
<div class="fixed-bottom bg-dark text-white p-3 d-none" id="bulkActionsBar">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-auto">
                <span id="selectedCount">0</span> items selected
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-sm" onclick="bulkPrintQR()">
                    <i class="fas fa-print me-1"></i>Print QR Stickers
                </button>
            </div>
            <div class="col-auto ms-auto">
                <button class="btn btn-outline-light btn-sm" onclick="clearSelection()">
                    <i class="fas fa-times me-1"></i>Clear
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Wait for DOM and jQuery to be ready
document.addEventListener('DOMContentLoaded', function() {
    // Check if jQuery is loaded, if not wait for it
    var checkJQuery = setInterval(function() {
        if (typeof jQuery !== 'undefined') {
            clearInterval(checkJQuery);
            initAssetPage();
        }
    }, 50);
});

function initAssetPage() {
    var $ = jQuery;
    
    // Select All functionality
    $('#selectAll').on('change', function() {
        $('.asset-checkbox').prop('checked', this.checked);
        updateBulkActionsBar();
    });
    
    $('.asset-checkbox').on('change', function() {
        updateBulkActionsBar();
        $('#selectAll').prop('checked', $('.asset-checkbox:checked').length === $('.asset-checkbox').length);
    });
    
    // Initialize Select2
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true
        });
    }
}

function updateBulkActionsBar() {
    var checkboxes = document.querySelectorAll('.asset-checkbox:checked');
    var count = checkboxes.length;
    document.getElementById('selectedCount').textContent = count;
    var bar = document.getElementById('bulkActionsBar');
    if (count > 0) {
        bar.classList.remove('d-none');
    } else {
        bar.classList.add('d-none');
    }
}

function clearSelection() {
    document.querySelectorAll('.asset-checkbox, #selectAll').forEach(function(el) {
        el.checked = false;
    });
    document.getElementById('bulkActionsBar').classList.add('d-none');
}

function getSelectedIds() {
    var ids = [];
    document.querySelectorAll('.asset-checkbox:checked').forEach(function(el) {
        ids.push(el.value);
    });
    return ids;
}

function bulkPrintQR() {
    var ids = getSelectedIds();
    if (ids.length > 0) {
        document.getElementById('qrModalFrame').src = 'ajax/qr-print.php?ids=' + ids.join(',');
        var modal = new bootstrap.Modal(document.getElementById('qrModal'));
        modal.show();
    }
}

// QR Modal - load content when shown
document.addEventListener('DOMContentLoaded', function() {
    var qrModalEl = document.getElementById('qrModal');
    if (qrModalEl) {
        qrModalEl.addEventListener('show.bs.modal', function(e) {
            var btn = e.relatedTarget;
            if (btn && btn.getAttribute('data-qr-url')) {
                document.getElementById('qrModalFrame').src = btn.getAttribute('data-qr-url');
            }
        });
        qrModalEl.addEventListener('hidden.bs.modal', function() {
            document.getElementById('qrModalFrame').src = 'about:blank';
        });
    }
});
</script>

<!-- QR Code Modal -->
<div class="modal fade" id="qrModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-qrcode me-2"></i>QR Code Sticker</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="qrModalFrame" src="about:blank" style="width:100%; height:400px; border:none;"></iframe>
            </div>
        </div>
    </div>
</div>
