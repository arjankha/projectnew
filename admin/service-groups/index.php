<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

$pageTitle = "Service Groups Management";

// Check permission for this page
checkPagePermission('service_groups.view');

// Check if user has permission to view service groups
if (!hasPermission('service_groups.view')) {
    header('Location: ../../403.php');
    exit();
}

// Handle status toggle
if (isset($_POST['toggle_status'])) {
    $id = $_POST['service_group_id'];
    $current_status = $_POST['current_status'];
    $new_status = ($current_status == 'active') ? 'inactive' : 'active';
    
    $stmt = $pdo->prepare("UPDATE service_groups SET status = ? WHERE id = ?");
    if ($stmt->execute([$new_status, $id])) {
        $success_message = "Service group status updated successfully!";
    } else {
        $error_message = "Error updating service group status.";
    }
}

// Handle delete
if (isset($_POST['delete_service_group'])) {
    $id = $_POST['service_group_id'];
    
    try {
        // Check if service group is used in queue services
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_services WHERE service_group_id = ?");
        $check_stmt->execute([$id]);
        $usage_count = $check_stmt->fetchColumn();
        
        if ($usage_count > 0) {
            $error_message = "Cannot delete service group. It is being used by $usage_count queue service(s).";
        } else {
            $stmt = $pdo->prepare("DELETE FROM service_groups WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success_message = "Service group deleted successfully!";
            } else {
                $error_message = "Error deleting service group.";
            }
        }
    } catch (PDOException $e) {
        $error_message = "Error deleting service group: " . $e->getMessage();
    }
}

// Fetch all service groups
$stmt = $pdo->prepare("
    SELECT sg.*, u.full_name as created_by_name,
           (SELECT COUNT(*) FROM queue_services WHERE service_group_id = sg.id) as services_count
    FROM service_groups sg 
    LEFT JOIN users u ON sg.created_by = u.id 
    ORDER BY sg.name ASC
");
$stmt->execute();
$service_groups = $stmt->fetchAll();
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Service Groups Management</h3>
    <ul class="breadcrumbs">
        <li class="nav-home">
            <a href="../../admin/dashboard.php">
                <i class="icon-home"></i>
            </a>
        </li>
        <li class="separator">
            <i class="icon-arrow-right"></i>
        </li>
        <li class="nav-item">
            <a>Service Groups</a>
        </li>
    </ul>
</div>

<?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Service Groups</h3>
                    <?php if (hasPermission('add_service_group')): ?>
                        <a href="add.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Service Group
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="card-body">
                    <?php if (empty($service_groups)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Service Groups Found</h5>
                            <p class="text-muted">Start by adding your first service group.</p>
                            <?php if (hasPermission('add_service_group')): ?>
                                <a href="add.php" class="btn btn-primary">Add Service Group</a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Services Count</th>
                                        <th>Status</th>
                                        <th>Created By</th>
                                        <th>Created Date</th>
                                        <th width="200">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($service_groups as $group): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($group['name']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($group['description'] ?? 'No description'); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $group['services_count']; ?> services</span>
                                            </td>
                                            <td>
                                                <?php if ($group['status'] == 'active'): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($group['created_by_name'] ?? 'Unknown'); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($group['created_at'])); ?></td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <?php if (hasPermission('view_service_group')): ?>
                                                        <a href="view.php?id=<?php echo $group['id']; ?>" 
                                                           class="btn btn-sm btn-info" 
                                                           title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (hasPermission('edit_service_group')): ?>
                                                        <a href="edit.php?id=<?php echo $group['id']; ?>" 
                                                           class="btn btn-sm btn-warning" 
                                                           title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (hasPermission('toggle_service_group_status')): ?>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="service_group_id" value="<?php echo $group['id']; ?>">
                                                            <input type="hidden" name="current_status" value="<?php echo $group['status']; ?>">
                                                            <button type="submit" name="toggle_status" 
                                                                    class="btn btn-sm <?php echo $group['status'] == 'active' ? 'btn-secondary' : 'btn-success'; ?>" 
                                                                    title="<?php echo $group['status'] == 'active' ? 'Deactivate' : 'Activate'; ?>"
                                                                    onclick="return confirm('Are you sure you want to <?php echo $group['status'] == 'active' ? 'deactivate' : 'activate'; ?> this service group?')">
                                                                <i class="fas fa-<?php echo $group['status'] == 'active' ? 'ban' : 'check'; ?>"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (hasPermission('delete_service_group') && $group['services_count'] == 0): ?>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="service_group_id" value="<?php echo $group['id']; ?>">
                                                            <button type="submit" name="delete_service_group" 
                                                                    class="btn btn-sm btn-danger" 
                                                                    title="Delete"
                                                                    onclick="return confirm('Are you sure you want to delete this service group? This action cannot be undone.')">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
