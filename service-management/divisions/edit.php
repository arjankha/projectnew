<?php
/**
 * Edit Division
 */
$pageTitle = "Edit Division";
require_once '../../includes/initial.php';

// Check permission
if (!hasPermission('service_groups.access')) {
    header('Location: ../../403.php');
    exit();
}

$pdo = getDatabaseConnection();
$division_id = $_GET['id'] ?? 0;

// Fetch division data
$stmt = $pdo->prepare("SELECT * FROM divisions WHERE id = ?");
$stmt->execute([$division_id]);
$division = $stmt->fetch();

if (!$division) {
    $_SESSION['error_message'] = "Division not found.";
    header('Location: index.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $code = trim(strtoupper($_POST['code']));
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Name is required.";
    }
    
    if (empty($code)) {
        $errors[] = "Code is required.";
    }
    
    // Check for duplicate name (exclude current)
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM divisions WHERE name = ? AND id != ?");
    $check_stmt->execute([$name, $division_id]);
    if ($check_stmt->fetchColumn() > 0) {
        $errors[] = "A division with this name already exists.";
    }
    
    // Check for duplicate code (exclude current)
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM divisions WHERE code = ? AND id != ?");
    $check_stmt->execute([$code, $division_id]);
    if ($check_stmt->fetchColumn() > 0) {
        $errors[] = "A division with this code already exists.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE divisions SET name = ?, code = ?, description = ?, status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            if ($stmt->execute([$name, $code, $description, $status, $division_id])) {
                $_SESSION['success_message'] = "Division updated successfully!";
                header('Location: index.php');
                exit();
            } else {
                $error = "Error updating division.";
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = implode(' ', $errors);
    }
}

// Get service groups count for this division
$groups_count = $pdo->prepare("SELECT COUNT(*) FROM service_groups WHERE division_id = ?");
$groups_count->execute([$division_id]);
$groups_count = $groups_count->fetchColumn();
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Edit Division</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="../../admin/dashboard.php"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="../index.php">Service Management</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="index.php">Divisions</a></li>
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
                    <h4 class="card-title">Division Information</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" required 
                                       value="<?php echo htmlspecialchars($division['name']); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="form-label">Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="code" required 
                                       style="text-transform: uppercase" maxlength="10"
                                       value="<?php echo htmlspecialchars($division['code']); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select class="form-control" name="status">
                                    <option value="active" <?php echo ($division['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($division['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($division['description'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Division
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
                    <h4 class="card-title">Division Info</h4>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <td><strong>ID</strong></td>
                            <td><?php echo $division['id']; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Service Groups</strong></td>
                            <td>
                                <a href="../service-groups/index.php?division=<?php echo $division['id']; ?>" class="badge bg-info">
                                    <?php echo $groups_count; ?> groups
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Created</strong></td>
                            <td><?php echo date('M d, Y', strtotime($division['created_at'])); ?></td>
                        </tr>
                        <?php if ($division['updated_at']): ?>
                        <tr>
                            <td><strong>Updated</strong></td>
                            <td><?php echo date('M d, Y', strtotime($division['updated_at'])); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
$(document).ready(function() {
    // Make code uppercase
    $('input[name="code"]').on('input', function() {
        $(this).val($(this).val().toUpperCase());
    });
});
</script>
