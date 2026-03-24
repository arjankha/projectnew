<?php
include '../../includes/initial.php';
require_once '../../includes/functions.php';

// Check if user has permission to add service groups
if (!hasPermission('service_groups.create')) {
    header('Location: ../../403.php');
    exit();
}

$errors = [];
$success_message = '';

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
    
    // Check if name already exists
    if (empty($errors)) {
        $check_stmt = $pdo->prepare("SELECT id FROM service_groups WHERE name = ?");
        $check_stmt->execute([$name]);
        if ($check_stmt->fetch()) {
            $errors[] = "A service group with this name already exists.";
        }
    }
    
    // Insert if no errors
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO service_groups (name, description, status, created_by) 
                VALUES (?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$name, $description, $status, $_SESSION['user_id']])) {
                $_SESSION['success_message'] = "Service group '$name' has been created successfully!";
                header('Location: index.php');
                exit();
            } else {
                $errors[] = "Error creating service group. Please try again.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Add Service Group</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../../admin/dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="index.php">Service Groups</a></li>
                        <li class="breadcrumb-item active">Add Service Group</li>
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
                            <h3 class="card-title">Service Group Information</h3>
                        </div>
                        
                        <form method="POST" class="needs-validation" novalidate>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Service Group Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                           required maxlength="100">
                                    <div class="invalid-feedback">
                                        Please provide a valid service group name.
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" 
                                              rows="4" placeholder="Enter service group description..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                                    <div class="form-text">Optional description of the service group.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="">Select Status</option>
                                        <option value="active" <?php echo (($_POST['status'] ?? '') == 'active') ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo (($_POST['status'] ?? '') == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                    <div class="invalid-feedback">
                                        Please select a status.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Create Service Group
                                </button>
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to List
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Help & Information</h3>
                        </div>
                        <div class="card-body">
                            <h6><i class="fas fa-info-circle text-info"></i> About Service Groups</h6>
                            <p class="text-muted small">Service groups help organize queue services into logical categories.</p>
                            
                            <h6><i class="fas fa-lightbulb text-warning"></i> Examples</h6>
                            <ul class="text-muted small">
                                <li>General Services</li>
                                <li>Medical Services</li>
                                <li>Diagnostic Services</li>
                                <li>Administrative Services</li>
                            </ul>
                            
                            <h6><i class="fas fa-check-circle text-success"></i> Best Practices</h6>
                            <ul class="text-muted small">
                                <li>Use clear, descriptive names</li>
                                <li>Group related services together</li>
                                <li>Keep descriptions concise</li>
                                <li>Start with 'Active' status</li>
                            </ul>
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
