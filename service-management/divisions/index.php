<?php
/**
 * Divisions Management - List View
 */
$pageTitle = "Divisions";
require_once '../../includes/initial.php';

// Check permission
if (!hasPermission('service_groups.access')) {
    header('Location: ../../403.php');
    exit();
}

$pdo = getDatabaseConnection();

// Handle status toggle
if (isset($_POST['toggle_status'])) {
    $id = $_POST['division_id'];
    $current_status = $_POST['current_status'];
    $new_status = ($current_status == 'active') ? 'inactive' : 'active';
    
    $stmt = $pdo->prepare("UPDATE divisions SET status = ? WHERE id = ?");
    if ($stmt->execute([$new_status, $id])) {
        $message = "Division status updated successfully!";
    } else {
        $error = "Error updating division status.";
    }
}

// Handle delete
if (isset($_POST['delete_division'])) {
    $id = $_POST['division_id'];
    
    try {
        // Check if division is used in service_groups
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM service_groups WHERE division_id = ?");
        $check_stmt->execute([$id]);
        $usage_count = $check_stmt->fetchColumn();
        
        if ($usage_count > 0) {
            $error = "Cannot delete division. It has $usage_count service group(s) assigned.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM divisions WHERE id = ?");
            if ($stmt->execute([$id])) {
                $message = "Division deleted successfully!";
            } else {
                $error = "Error deleting division.";
            }
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch all divisions
$divisions = $pdo->query("
    SELECT d.*, 
           u.full_name as created_by_name,
           (SELECT COUNT(*) FROM service_groups WHERE division_id = d.id) as groups_count
    FROM divisions d 
    LEFT JOIN users u ON d.created_by = u.id 
    ORDER BY d.name ASC
")->fetchAll();

// Stats
$total = count($divisions);
$active = count(array_filter($divisions, fn($d) => $d['status'] == 'active'));
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Divisions</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="../../admin/dashboard.php"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="../index.php">Service Management</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Divisions</a></li>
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
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Divisions</p>
                            <h4 class="card-title"><?php echo $total; ?></h4>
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
                            <h4 class="card-title"><?php echo $active; ?></h4>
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
            <h4 class="card-title">Divisions</h4>
            <a href="add.php" class="btn btn-primary btn-round">
                <i class="fas fa-plus"></i> Add Division
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>Division</th>
                        <th>Code</th>
                        <th>Service Groups</th>
                        <th>Status</th>
                        <th width="120">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($divisions as $div): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($div['name']); ?></strong>
                            <?php if ($div['description']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($div['description'], 0, 50)); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($div['code']); ?></span>
                        </td>
                        <td>
                            <a href="../service-groups/index.php?division=<?php echo $div['id']; ?>" class="badge bg-info">
                                <?php echo $div['groups_count']; ?> groups
                            </a>
                        </td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="division_id" value="<?php echo $div['id']; ?>">
                                <input type="hidden" name="current_status" value="<?php echo $div['status']; ?>">
                                <button type="submit" name="toggle_status" 
                                        class="btn btn-sm <?php echo ($div['status'] == 'active') ? 'btn-success' : 'btn-secondary'; ?>">
                                    <?php echo ucfirst($div['status']); ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <a href="edit.php?id=<?php echo $div['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this division?');">
                                <input type="hidden" name="division_id" value="<?php echo $div['id']; ?>">
                                <button type="submit" name="delete_division" class="btn btn-sm btn-danger" title="Delete">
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
