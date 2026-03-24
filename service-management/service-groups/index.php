<?php
/**
 * Service Groups Management - List View
 */
$pageTitle = "Service Groups";
require_once '../../includes/initial.php';

// Check permission
if (!hasPermission('service_groups.access')) {
    header('Location: ../../403.php');
    exit();
}

$pdo = getDatabaseConnection();

// Handle status toggle
if (isset($_POST['toggle_status'])) {
    $id = $_POST['service_group_id'];
    $current_status = $_POST['current_status'];
    $new_status = ($current_status == 'active') ? 'inactive' : 'active';
    
    $stmt = $pdo->prepare("UPDATE service_groups SET status = ?, updated_at = NOW() WHERE id = ?");
    if ($stmt->execute([$new_status, $id])) {
        $message = "Service group status updated successfully!";
    } else {
        $error = "Error updating service group status.";
    }
}

// Handle delete
if (isset($_POST['delete_service_group'])) {
    $id = $_POST['service_group_id'];
    
    try {
        // Check if service group is used in services
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM services WHERE service_group_id = ?");
        $check_stmt->execute([$id]);
        $services_count = $check_stmt->fetchColumn();
        
        if ($services_count > 0) {
            $error = "Cannot delete service group. It has $services_count service(s) assigned.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM service_groups WHERE id = ?");
            if ($stmt->execute([$id])) {
                $message = "Service group deleted successfully!";
            } else {
                $error = "Error deleting service group.";
            }
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Filter parameters
$division_filter = $_GET['division'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where_conditions = [];
$params = [];

if (!empty($division_filter)) {
    $where_conditions[] = "sg.division_id = ?";
    $params[] = $division_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(sg.name LIKE ? OR sg.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Fetch all service groups
$stmt = $pdo->prepare("
    SELECT sg.*, 
           d.name as division_name, d.code as division_code,
           u.full_name as created_by_name,
           (SELECT COUNT(*) FROM services WHERE service_group_id = sg.id) as services_count
    FROM service_groups sg 
    LEFT JOIN divisions d ON sg.division_id = d.id
    LEFT JOIN users u ON sg.created_by = u.id
    $where_clause
    ORDER BY d.name, sg.name
");
$stmt->execute($params);
$service_groups = $stmt->fetchAll();

// Get divisions for filter dropdown
$divisions = $pdo->query("SELECT id, name, code FROM divisions WHERE status = 'active' ORDER BY name")->fetchAll();

// Stats
$total_groups = count($service_groups);
$active_groups = count(array_filter($service_groups, fn($g) => $g['status'] == 'active'));

?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Service Groups</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="../../admin/dashboard.php"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="../index.php">Service Management</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Service Groups</a></li>
    </ul>
</div>

<!-- Stats Cards -->
<div class="row">
    <div class="col-sm-6 col-md-4">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-layer-group"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Groups</p>
                            <h4 class="card-title"><?php echo $total_groups; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4">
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
                            <h4 class="card-title"><?php echo $active_groups; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Main Card -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="card-title">Service Groups</h4>
            <a href="add.php" class="btn btn-primary btn-round">
                <i class="fas fa-plus"></i> Add Service Group
            </a>
        </div>
    </div>
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="mb-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <select name="division" class="form-control select2">
                        <option value="">All Divisions</option>
                        <?php foreach ($divisions as $div): ?>
                            <option value="<?php echo $div['id']; ?>" <?php echo ($division_filter == $div['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($div['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                    <a href="index.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
                </div>
            </div>
        </form>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>Service Group</th>
                        <th>Division</th>
                        <th>Services</th>

                        <th>Status</th>
                        <th width="120">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($service_groups as $group): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($group['name']); ?></strong>
                            <?php if ($group['description']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($group['description'], 0, 50)); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($group['division_name']): ?>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($group['division_name']); ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="../services/index.php?service_group=<?php echo $group['id']; ?>" class="badge bg-info">
                                <?php echo $group['services_count']; ?> services
                            </a>
                        </td>

                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="service_group_id" value="<?php echo $group['id']; ?>">
                                <input type="hidden" name="current_status" value="<?php echo $group['status']; ?>">
                                <button type="submit" name="toggle_status" 
                                        class="btn btn-sm <?php echo ($group['status'] == 'active') ? 'btn-success' : 'btn-secondary'; ?>">
                                    <?php echo ucfirst($group['status']); ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <a href="edit.php?id=<?php echo $group['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this service group?');">
                                <input type="hidden" name="service_group_id" value="<?php echo $group['id']; ?>">
                                <button type="submit" name="delete_service_group" class="btn btn-sm btn-danger" title="Delete">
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


