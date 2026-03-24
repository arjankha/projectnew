<?php
/**
 * Add Service Group
 */
$pageTitle = "Add Service Group";
require_once '../../includes/initial.php';

// Check permission
if (!hasPermission('service_groups.access')) {
    header('Location: ../../403.php');
    exit();
}

$pdo = getDatabaseConnection();

// Pre-select division if specified
$preselected_division = $_GET['division'] ?? '';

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
    
    // Check for duplicate name
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM service_groups WHERE name = ?");
    $check_stmt->execute([$name]);
    if ($check_stmt->fetchColumn() > 0) {
        $errors[] = "A service group with this name already exists.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO service_groups (name, description, division_id, status, is_registration, created_by, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            
            if ($stmt->execute([$name, $description, $division_id, $status, $is_registration, $_SESSION['user_id'] ?? null])) {
                $_SESSION['success_message'] = "Service group added successfully!";
                header('Location: index.php');
                exit();
            } else {
                $error = "Error adding service group.";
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
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Add Service Group</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="../../admin/dashboard.php"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="../index.php">Service Management</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="index.php">Service Groups</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Add</a></li>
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
                                       value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select class="form-control" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Division</label>
                        <select class="form-control select2" name="division_id">
                            <option value="">No Division</option>
                            <?php foreach ($divisions as $div): ?>
                                <option value="<?php echo $div['id']; ?>" 
                                    <?php echo (($_POST['division_id'] ?? $preselected_division) == $div['id']) ? 'selected' : ''; ?>>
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
                                <input class="form-check-input" type="checkbox" id="is_registration" name="is_registration" value="1">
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
                        <i class="fas fa-save"></i> Add Service Group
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
                    <h4 class="card-title">Help</h4>
                </div>
                <div class="card-body">
                    <h6><i class="fas fa-layer-group text-primary"></i> Service Groups</h6>
                    <p class="small text-muted">Service groups organize related services together. For example, "Laboratory Tests" or "Consultation Services".</p>
                    

                </div>
            </div>
        </div>
    </div>
</form>
