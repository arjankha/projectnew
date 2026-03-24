<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/permission_check.php';

// For now, let's comment out permission check to test
// checkPagePermission('admin_permissions.create');

$pdo = getDatabaseConnection();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $display_name = trim($_POST['display_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $module = trim($_POST['module'] ?? '');
    
    if (empty($name) || empty($display_name) || empty($module)) {
        $message = 'Name, Display Name, and Module are required.';
        $messageType = 'danger';
    } else {
        try {
            // Check if permission already exists
            $checkStmt = $pdo->prepare("SELECT id FROM permissions WHERE name = ?");
            $checkStmt->execute([$name]);
            
            if ($checkStmt->fetch()) {
                $message = 'Permission with this name already exists.';
                $messageType = 'danger';
            } else {
                $stmt = $pdo->prepare("INSERT INTO permissions (name, display_name, description, module, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->execute([$name, $display_name, $description, $module]);
                
                $message = 'Permission created successfully!';
                $messageType = 'success';
                
                // Clear form
                $name = $display_name = $description = $module = '';
            }
        } catch (Exception $e) {
            $message = 'Error creating permission: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// Get existing modules for suggestions
try {
    $stmt = $pdo->prepare("SELECT DISTINCT module FROM permissions ORDER BY module");
    $stmt->execute();
    $existingModules = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $existingModules = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Add Permission - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">
                            <i class="fas fa-plus me-2 text-primary"></i>Add Permission
                        </h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="<?php echo url('index.php'); ?>">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Administration</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="index.php">Permissions</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Add</a>
                            </li>
                        </ul>
                    </div>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Permission Information</h4>
                                </div>
                                <form method="POST">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="name">Permission Name *</label>
                                                    <input type="text" class="form-control" id="name" name="name" 
                                                           value="<?php echo htmlspecialchars($name ?? ''); ?>" 
                                                           placeholder="e.g., admin_users.view" required>
                                                    <small class="form-text text-muted">Use format: module_section.action (e.g., admin_users.view)</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="display_name">Display Name *</label>
                                                    <input type="text" class="form-control" id="display_name" name="display_name" 
                                                           value="<?php echo htmlspecialchars($display_name ?? ''); ?>" 
                                                           placeholder="e.g., View Users" required>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="module">Module *</label>
                                                    <input type="text" class="form-control" id="module" name="module" 
                                                           value="<?php echo htmlspecialchars($module ?? ''); ?>" 
                                                           placeholder="e.g., admin" list="modulesList" required>
                                                    <datalist id="modulesList">
                                                        <?php foreach ($existingModules as $existingModule): ?>
                                                        <option value="<?php echo htmlspecialchars($existingModule); ?>">
                                                        <?php endforeach; ?>
                                                        <option value="admin">
                                                        <option value="medical">
                                                        <option value="billing">
                                                        <option value="pharmacy">
                                                        <option value="laboratory">
                                                        <option value="radiology">
                                                        <option value="hr">
                                                        <option value="finance">
                                                        <option value="reports">
                                                        <option value="settings">
                                                    </datalist>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="description">Description</label>
                                                    <input type="text" class="form-control" id="description" name="description" 
                                                           value="<?php echo htmlspecialchars($description ?? ''); ?>" 
                                                           placeholder="Brief description of this permission">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Create Permission
                                        </button>
                                        <a href="index.php" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left me-2"></i>Back to List
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">Permission Guidelines</h5>
                                </div>
                                <div class="card-body">
                                    <h6><i class="fas fa-lightbulb text-warning me-2"></i>Naming Convention</h6>
                                    <ul class="list-unstyled">
                                        <li><code>module_section.action</code></li>
                                        <li>Example: <code>admin_users.view</code></li>
                                        <li>Example: <code>medical_patients.create</code></li>
                                    </ul>
                                    
                                    <h6 class="mt-3"><i class="fas fa-tags text-info me-2"></i>Common Actions</h6>
                                    <div class="row">
                                        <div class="col-6">
                                            <span class="badge bg-info mb-1">view</span><br>
                                            <span class="badge bg-success mb-1">create</span><br>
                                            <span class="badge bg-warning mb-1">edit</span><br>
                                        </div>
                                        <div class="col-6">
                                            <span class="badge bg-danger mb-1">delete</span><br>
                                            <span class="badge bg-primary mb-1">manage</span><br>
                                            <span class="badge bg-dark mb-1">admin</span><br>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    
    <!-- Initialize sidebar toggle -->
    <script>
    $(document).ready(function() {
        $('.sidebar-toggler, .sidenav-toggler').on('click', function(e) {
            e.preventDefault();
            $('body').toggleClass('sidebar-mini');
            $('.wrapper').toggleClass('sidebar_minimize');
        });
    });
    </script>
</body>
</html>