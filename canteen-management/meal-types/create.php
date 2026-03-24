<?php
/**
 * Meal Types - Create
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        $meal_name = trim($_POST['meal_name'] ?? '');
        $meal_time = $_POST['meal_time'] ?? null;
        $status = isset($_POST['status']) ? 1 : 0;
        
        if (empty($meal_name)) {
            throw new Exception('Meal name is required.');
        }
        
        // Check for duplicate
        $stmt = $pdo->prepare("SELECT id FROM meal_types WHERE meal_name = ?");
        $stmt->execute([$meal_name]);
        if ($stmt->fetch()) {
            throw new Exception('A meal type with this name already exists.');
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO meal_types (meal_name, meal_time, status)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            $meal_name,
            $meal_time ?: null,
            $status
        ]);
        
        $_SESSION['success_message'] = 'Meal type created successfully.';
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

$pageTitle = 'Add Meal Type';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-plus-circle me-2 text-info"></i>Add Meal Type
        </h3>
        <h6 class="op-7 mb-2">Create a new meal schedule</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fa fa-arrow-left me-2"></i>Back to List
        </a>
    </div>
</div>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" id="mealTypeForm">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Meal Name <span class="text-danger">*</span></label>
                        <input type="text" name="meal_name" class="form-control" required 
                               value="<?php echo htmlspecialchars($_POST['meal_name'] ?? ''); ?>"
                               placeholder="e.g., Breakfast, Lunch, Dinner">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Scheduled Time</label>
                        <input type="time" name="meal_time" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['meal_time'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" name="status" id="status" checked>
                            <label class="form-check-label" for="status">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-end gap-2">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-info">
                    <i class="fa fa-save me-2"></i>Save Meal Type
                </button>
            </div>
        </form>
    </div>
</div>
