<?php
/**
 * Edit Service Group
 */
$pageTitle = "Edit Service Group";
require_once '../../includes/initial.php';

// Check permission
if (!hasPermission('service_groups.access')) {
    header('Location: ../../403.php');
    exit();
}

$pdo = getDatabaseConnection();
$service_group_id = $_GET['id'] ?? 0;

// Fetch service group data
$stmt = $pdo->prepare("SELECT * FROM service_groups WHERE id = ?");
$stmt->execute([$service_group_id]);
$service_group = $stmt->fetch();

if (!$service_group) {
    $_SESSION['error_message'] = "Service group not found.";
    header('Location: index.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $division_id = !empty($_POST['division_id']) ? $_POST['division_id'] : null;
    $status = $_POST['status'];
    $is_registration = isset($_POST['is_registration']) ? 1 : 0;
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Name is required.";
    }
    
    // Check for duplicate name (exclude current)
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM service_groups WHERE name = ? AND id != ?");
    $check_stmt->execute([$name, $service_group_id]);
    if ($check_stmt->fetchColumn() > 0) {
        $errors[] = "A service group with this name already exists.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE service_groups SET 
                    name = ?, description = ?, division_id = ?, status = ?, 
                    is_registration = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            if ($stmt->execute([$name, $description, $division_id, $status, $is_registration, $service_group_id])) {
                $_SESSION['success_message'] = "Service group updated successfully!";
                header('Location: index.php');
                exit();
            } else {
                $error = "Error updating service group.";
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = implode(' ', $errors);
    }
}

// Get divisions for dropdown
$divisions = $pdo->query("SELECT id, name, code FROM divisions WHERE status = 'active' ORDER BY name")->fetchAll();

// Get services count for this group
$services_count = $pdo->prepare("SELECT COUNT(*) FROM services WHERE service_group_id = ?");
$services_count->execute([$service_group_id]);
$services_count = $services_count->fetchColumn();
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Edit Service Group</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="../../admin/dashboard.php"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="../index.php">Service Management</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="index.php">Service Groups</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Edit</a></li>
    </ul>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Service Group Information</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label class="form-label">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" required 
                                       value="<?php echo htmlspecialchars($service_group['name']); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select class="form-control" name="status">
                                    <option value="active" <?php echo ($service_group['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($service_group['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($service_group['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Division</label>
                        <select class="form-control select2" name="division_id">
                            <option value="">No Division</option>
                            <?php foreach ($divisions as $div): ?>
                                <option value="<?php echo $div['id']; ?>" 
                                    <?php echo ($service_group['division_id'] == $div['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($div['name']); ?>
                                    (<?php echo $div['code']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Options</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="is_registration" name="is_registration" value="1"
                                       <?php echo $service_group['is_registration'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_registration">
                                    <strong>Registration Group</strong>
                                </label>
                                <small class="d-block text-muted">Used for patient registration</small>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Service Group
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Group Info</h4>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <td><strong>ID</strong></td>
                            <td><?php echo $service_group['id']; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Services</strong></td>
                            <td>
                                <a href="../services/index.php?service_group=<?php echo $service_group['id']; ?>" class="badge bg-info">
                                    <?php echo $services_count; ?> services
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Created</strong></td>
                            <td><?php echo date('M d, Y', strtotime($service_group['created_at'])); ?></td>
                        </tr>
                        <?php if ($service_group['updated_at']): ?>
                        <tr>
                            <td><strong>Updated</strong></td>
                            <td><?php echo date('M d, Y', strtotime($service_group['updated_at'])); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Help</h4>
                </div>
                <div class="card-body">

                </div>
            </div>
        </div>
    </div>
</form>
