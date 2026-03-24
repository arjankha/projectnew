<?php
/**
 * Services Management - List View
 */
$pageTitle = "Services Management";
require_once '../../includes/initial.php';

// Check permission
if (!hasPermission('service_groups.access')) {
    header('Location: ../../403.php');
    exit();
}

$pdo = getDatabaseConnection();

// Handle status toggle
if (isset($_POST['toggle_status'])) {
    $id = $_POST['service_id'];
    $current_status = $_POST['current_status'];
    $new_status = ($current_status == 'active') ? 'inactive' : 'active';
    
    $stmt = $pdo->prepare("UPDATE services SET status = ? WHERE id = ?");
    if ($stmt->execute([$new_status, $id])) {
        $message = "Service status updated successfully!";
    } else {
        $error = "Error updating service status.";
    }
}

// Handle delete
if (isset($_POST['delete_service'])) {
    $id = $_POST['service_id'];
    
    try {
        // Delete package services first
        $pdo->prepare("DELETE FROM package_services WHERE package_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM services WHERE id = ?")->execute([$id]);
        $message = "Service deleted successfully!";
    } catch (PDOException $e) {
        $error = "Error deleting service: " . $e->getMessage();
    }
}

// Filter parameters
$service_group_filter = $_GET['service_group'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];

if (!empty($service_group_filter)) {
    $where_conditions[] = "s.service_group_id = ?";
    $params[] = $service_group_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(s.name LIKE ? OR s.code LIKE ? OR s.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get default currency from system settings
$default_currency = getSetting('default_currency') ?: 'NPR';

// Fetch all services with service group and division info
$stmt = $pdo->prepare("
    SELECT s.id, s.name, s.code, s.description, s.service_group_id, s.fee_amount, 
           s.status, s.created_by, s.created_at, s.updated_at,
           s.is_package, s.allow_app_booking, s.is_featured,
           u.full_name as created_by_name,
           sg.name as service_group_name,
           d.name as division_name, d.code as division_code,
           (SELECT COUNT(*) FROM package_services WHERE package_id = s.id) as included_services_count
    FROM services s 
    LEFT JOIN users u ON s.created_by = u.id 
    LEFT JOIN service_groups sg ON s.service_group_id = sg.id
    LEFT JOIN divisions d ON sg.division_id = d.id
    $where_clause
    ORDER BY s.is_package DESC, s.name ASC
");
$stmt->execute($params);
$services = $stmt->fetchAll();

// Get service groups for filter dropdown
$service_groups = $pdo->query("
    SELECT sg.id, sg.name, d.name as division_name 
    FROM service_groups sg 
    LEFT JOIN divisions d ON sg.division_id = d.id
    WHERE sg.status = 'active' 
    ORDER BY d.name, sg.name
")->fetchAll();

// Stats
$total_services = count($services);
$active_services = count(array_filter($services, fn($s) => $s['status'] == 'active'));
$packages_count = count(array_filter($services, fn($s) => $s['is_package']));
$app_bookable = count(array_filter($services, fn($s) => $s['allow_app_booking']));
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Services Management</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="../../admin/dashboard.php"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="../index.php">Service Management</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Services</a></li>
    </ul>
</div>

<!-- Stats Cards -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-list"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total</p>
                            <h4 class="card-title"><?php echo $total_services; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Active</p>
                            <h4 class="card-title"><?php echo $active_services; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-box"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Packages</p>
                            <h4 class="card-title"><?php echo $packages_count; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">App Bookable</p>
                            <h4 class="card-title"><?php echo $app_bookable; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Actions Card -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="card-title">Services</h4>
            <a href="add.php" class="btn btn-primary btn-round">
                <i class="fas fa-plus"></i> Add Service
            </a>
        </div>
    </div>
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="mb-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <select name="service_group" class="form-control select2">
                        <option value="">All Service Groups</option>
                        <?php foreach ($service_groups as $group): ?>
                            <option value="<?php echo $group['id']; ?>" <?php echo ($service_group_filter == $group['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($group['name']); ?>
                                <?php if ($group['division_name']): ?>(<?php echo $group['division_name']; ?>)<?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search by name, code..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                    <a href="index.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
                </div>
            </div>
        </form>

        <!-- Services Table -->
        <div class="table-responsive">
            <table class="table table-hover datatable" id="servicesTable">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Group</th>
                        <th>Fee</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th width="120">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $service): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if ($service['is_package']): ?>
                                    <span class="avatar avatar-sm bg-success text-white me-2">
                                        <i class="fas fa-box"></i>
                                    </span>
                                <?php else: ?>
                                    <span class="avatar avatar-sm bg-primary text-white me-2">
                                        <i class="fas fa-stethoscope"></i>
                                    </span>
                                <?php endif; ?>
                                <div>
                                    <strong><?php echo htmlspecialchars($service['name']); ?></strong>
                                    <?php if ($service['is_featured']): ?>
                                        <i class="fas fa-star text-warning ms-1" title="Featured"></i>
                                    <?php endif; ?>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($service['code']); ?></small>
                                    <?php if ($service['is_package'] && $service['included_services_count'] > 0): ?>
                                        <span class="badge bg-light text-dark ms-1"><?php echo $service['included_services_count']; ?> services</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($service['service_group_name']): ?>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($service['service_group_name']); ?></span>
                                <?php if ($service['division_name']): ?>
                                    <br><small class="text-muted"><?php echo $service['division_name']; ?></small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo $default_currency; ?> <?php echo number_format($service['fee_amount'], 2); ?></strong>
                        </td>
                        <td>
                            <?php if ($service['is_package']): ?>
                                <span class="badge bg-success">Package</span>
                            <?php else: ?>
                                <span class="badge bg-info">Service</span>
                            <?php endif; ?>
                            <?php if ($service['allow_app_booking']): ?>
                                <br><span class="badge bg-primary mt-1"><i class="fas fa-mobile-alt"></i> App</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                <input type="hidden" name="current_status" value="<?php echo $service['status']; ?>">
                                <button type="submit" name="toggle_status" 
                                        class="btn btn-sm <?php echo ($service['status'] == 'active') ? 'btn-success' : 'btn-secondary'; ?>">
                                    <?php echo ucfirst($service['status']); ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <a href="edit.php?id=<?php echo $service['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this service?');">
                                <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                <button type="submit" name="delete_service" class="btn btn-sm btn-danger" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
