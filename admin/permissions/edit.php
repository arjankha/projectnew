<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/permission_check.php';

checkPagePermission('admin.access');

$pdo = getDatabaseConnection();

$message = '';
$messageType = '';
$permission = null;

// Get permission ID
$permissionId = $_GET['id'] ?? null;

if (!$permissionId || !is_numeric($permissionId)) {
    header('Location: index.php');
    exit;
}

// Get permission data
try {
    $stmt = $pdo->prepare("SELECT * FROM permissions WHERE id = ?");
    $stmt->execute([$permissionId]);
    $permission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$permission) {
        header('Location: index.php');
        exit;
    }
} catch (Exception $e) {
    header('Location: index.php');
    exit;
}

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
            // Check if permission name already exists for other records
            $checkStmt = $pdo->prepare("SELECT id FROM permissions WHERE name = ? AND id != ?");
            $checkStmt->execute([$name, $permissionId]);
            
            if ($checkStmt->fetch()) {
                $message = 'Permission with this name already exists.';
                $messageType = 'danger';
            } else {
                $stmt = $pdo->prepare("UPDATE permissions SET name = ?, display_name = ?, description = ?, module = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$name, $display_name, $description, $module, $permissionId]);
                
                $message = 'Permission updated successfully!';
                $messageType = 'success';
                
                // Refresh permission data
                $permission['name'] = $name;
                $permission['display_name'] = $display_name;
                $permission['description'] = $description;
                $permission['module'] = $module;
            }
        } catch (Exception $e) {
            $message = 'Error updating permission: ' . $e->getMessage();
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

// Get role assignments
try {
    $stmt = $pdo->prepare("
        SELECT r.id, r.display_name, r.name
        FROM roles r
        JOIN role_permissions rp ON r.id = rp.role_id
        WHERE rp.permission_id = ?
    ");
    $stmt->execute([$permissionId]);
    $assignedRoles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $assignedRoles = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Edit Permission - <?php echo APP_NAME; ?></title>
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
                            <i class="fas fa-edit me-2 text-primary"></i>Edit Permission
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
                                <a href="#">Edit</a>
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
                                    <h4 class="card-title">Edit Permission Information</h4>
                                </div>
                                <form method="POST">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="name">Permission Name *</label>
                                                    <input type="text" class="form-control" id="name" name="name" 
                                                           value="<?php echo htmlspecialchars($permission['name']); ?>" 
                                                           placeholder="e.g., admin_users.view" required>
                                                    <small class="form-text text-muted">Use format: module_section.action</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="display_name">Display Name *</label>
                                                    <input type="text" class="form-control" id="display_name" name="display_name" 
                                                           value="<?php echo htmlspecialchars($permission['display_name']); ?>" 
                                                           placeholder="e.g., View Users" required>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="module">Module *</label>
                                                    <input type="text" class="form-control" id="module" name="module" 
                                                           value="<?php echo htmlspecialchars($permission['module']); ?>" 
                                                           placeholder="e.g., admin" list="modulesList" required>
                                                    <datalist id="modulesList">
                                                        <?php foreach ($existingModules as $existingModule): ?>
                                                        <option value="<?php echo htmlspecialchars($existingModule); ?>">
                                                        <?php endforeach; ?>
                                                    </datalist>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="description">Description</label>
                                                    <input type="text" class="form-control" id="description" name="description" 
                                                           value="<?php echo htmlspecialchars($permission['description']); ?>" 
                                                           placeholder="Brief description of this permission">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Update Permission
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
                                    <h5 class="card-title">Permission Details</h5>
                                </div>
                                <div class="card-body">
                                    <p><strong>ID:</strong> <?php echo $permission['id']; ?></p>
                                    <p><strong>Created:</strong> <?php echo date('M j, Y g:i A', strtotime($permission['created_at'])); ?></p>
                                    <?php if ($permission['updated_at']): ?>
                                    <p><strong>Last Updated:</strong> <?php echo date('M j, Y g:i A', strtotime($permission['updated_at'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">
                                        <i class="fas fa-shield-alt me-2"></i>Assigned Roles
                                        <span class="badge bg-primary"><?php echo count($assignedRoles); ?></span>
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($assignedRoles)): ?>
                                        <p class="text-muted">This permission is not assigned to any roles.</p>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($assignedRoles as $role): ?>
                                            <div class="list-group-item px-0">
                                                <strong><?php echo htmlspecialchars($role['display_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($role['name']); ?></small>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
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
</body>
</html>