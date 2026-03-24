<?php
require_once '../../includes/session.php';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/functions.php';

// Check if user has permission to edit service groups
if (!hasPermission('edit_service_group')) {
    header('Location: ../../403.php');
    exit();
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: index.php');
    exit();
}

// Fetch service group details
$stmt = $pdo->prepare("SELECT * FROM service_groups WHERE id = ?");
$stmt->execute([$id]);
$service_group = $stmt->fetch();

if (!$service_group) {
    $_SESSION['error_message'] = "Service group not found.";
    header('Location: index.php');
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    
    // Validation
    if (empty($name)) {
        $errors[] = "Service group name is required.";
    } elseif (strlen($name) > 100) {
        $errors[] = "Service group name must be less than 100 characters.";
    }
    
    if (!in_array($status, ['active', 'inactive'])) {
        $errors[] = "Invalid status selected.";
    }
    
    // Check if name already exists (excluding current record)
    if (empty($errors)) {
        $check_stmt = $pdo->prepare("SELECT id FROM service_groups WHERE name = ? AND id != ?");
        $check_stmt->execute([$name, $id]);
        if ($check_stmt->fetch()) {
            $errors[] = "A service group with this name already exists.";
        }
    }
    
    // Update if no errors
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE service_groups 
                SET name = ?, description = ?, status = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            
            if ($stmt->execute([$name, $description, $status, $id])) {
                $_SESSION['success_message'] = "Service group '$name' has been updated successfully!";
                header('Location: index.php');
                exit();
            } else {
                $errors[] = "Error updating service group. Please try again.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// Use POST data if available, otherwise use database data
$current_name = $_POST['name'] ?? $service_group['name'];
$current_description = $_POST['description'] ?? $service_group['description'];
$current_status = $_POST['status'] ?? $service_group['status'];
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Edit Service Group</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../../admin/dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="index.php">Service Groups</a></li>
                        <li class="breadcrumb-item active">Edit Service Group</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Please correct the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Edit Service Group Information</h3>
                        </div>
                        
                        <form method="POST" class="needs-validation" novalidate>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Service Group Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo htmlspecialchars($current_name); ?>" 
                                           required maxlength="100">
                                    <div class="invalid-feedback">
                                        Please provide a valid service group name.
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" 
                                              rows="4" placeholder="Enter service group description..."><?php echo htmlspecialchars($current_description); ?></textarea>
                                    <div class="form-text">Optional description of the service group.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="">Select Status</option>
                                        <option value="active" <?php echo ($current_status == 'active') ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo ($current_status == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                    <div class="invalid-feedback">
                                        Please select a status.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Service Group
                                </button>
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to List
                                </a>
                                <a href="view.php?id=<?php echo $service_group['id']; ?>" class="btn btn-info">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Service Group Information</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm">
                                <tr>
                                    <th>ID:</th>
                                    <td><?php echo $service_group['id']; ?></td>
                                </tr>
                                <tr>
                                    <th>Created:</th>
                                    <td><?php echo date('M d, Y g:i A', strtotime($service_group['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Last Updated:</th>
                                    <td><?php echo date('M d, Y g:i A', strtotime($service_group['updated_at'])); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Usage Information</h3>
                        </div>
                        <div class="card-body">
                            <?php
                            // Get usage count
                            $usage_stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_services WHERE service_group_id = ?");
                            $usage_stmt->execute([$id]);
                            $usage_count = $usage_stmt->fetchColumn();
                            ?>
                            <p class="text-muted">
                                This service group is currently used by <strong><?php echo $usage_count; ?></strong> queue service(s).
                            </p>
                            
                            <?php if ($usage_count > 0): ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>Note:</strong> This service group cannot be deleted while it's being used by queue services.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
// Bootstrap form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();
</script>

<?php require_once '../../includes/footer.php'; ?>
