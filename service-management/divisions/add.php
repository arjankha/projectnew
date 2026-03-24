<?php
/**
 * Add Division
 */
$pageTitle = "Add Division";
require_once '../../includes/initial.php';

// Check permission
if (!hasPermission('service_groups.access')) {
    header('Location: ../../403.php');
    exit();
}

$pdo = getDatabaseConnection();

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
    
    // Check for duplicate name
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM divisions WHERE name = ?");
    $check_stmt->execute([$name]);
    if ($check_stmt->fetchColumn() > 0) {
        $errors[] = "A division with this name already exists.";
    }
    
    // Check for duplicate code
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM divisions WHERE code = ?");
    $check_stmt->execute([$code]);
    if ($check_stmt->fetchColumn() > 0) {
        $errors[] = "A division with this code already exists.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO divisions (name, code, description, status, created_by, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
            ");
            
            if ($stmt->execute([$name, $code, $description, $status, $_SESSION['user_id'] ?? null])) {
                $_SESSION['success_message'] = "Division added successfully!";
                header('Location: index.php');
                exit();
            } else {
                $error = "Error adding division.";
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = implode(' ', $errors);
    }
}
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Add Division</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="../../admin/dashboard.php"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="../index.php">Service Management</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="index.php">Divisions</a></li>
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
                    <h4 class="card-title">Division Information</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" id="name" required 
                                       value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="form-label">Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="code" id="code" required 
                                       style="text-transform: uppercase" maxlength="10"
                                       value="<?php echo htmlspecialchars($_POST['code'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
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
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Division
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
                    <h6><i class="fas fa-building text-primary"></i> Divisions</h6>
                    <p class="small text-muted">Divisions represent major departments like Laboratory, Radiology, Blood Bank, etc. Service groups are organized under divisions.</p>
                    
                    <h6><i class="fas fa-code text-info"></i> Code</h6>
                    <p class="small text-muted">A short unique identifier for the division (e.g., LAB, RAD, BB).</p>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
$(document).ready(function() {
    // Auto-generate code from name
    $('#name').on('input', function() {
        if ($('#code').val() === '') {
            let code = $(this).val().toUpperCase()
                .replace(/[^A-Z0-9\s]/g, '')
                .replace(/\s+/g, '')
                .substring(0, 5);
            $('#code').val(code);
        }
    });
    
    // Make code uppercase
    $('#code').on('input', function() {
        $(this).val($(this).val().toUpperCase());
    });
});
</script>
