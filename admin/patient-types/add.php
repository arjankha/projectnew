<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

$pageTitle = 'Add Patient Type';
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $color = trim($_POST['color'] ?? '#007bff');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($name)) {
        $error_message = 'Patient type name is required.';
    } else {
        try {
            $pdo = getDatabaseConnection();
            $stmt = $pdo->prepare('INSERT INTO patient_types (name, description, color, is_active, created_by) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $description, $color, $is_active, $_SESSION['user_id'] ?? 1]);
            
            $success_message = 'Patient type added successfully!';
            header('Location: index.php?success=' . urlencode($success_message));
            exit;
        } catch (Exception $e) {
            if ($e->getCode() == 23000) {
                $error_message = 'Patient type name already exists.';
            } else {
                $error_message = 'Database error: ' . $e->getMessage();
            }
        }
    }
}
?>
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-user-plus me-2 text-primary"></i>Add Patient Type
                            </h3>
                            <h6 class="op-7 mb-2">Create a new patient type</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="index.php" class="btn btn-secondary btn-round">
                                <i class="fa fa-arrow-left me-2"></i>Back to List
                            </a>
                        </div>
                    </div>

                    <!-- Messages -->
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong>Success!</strong> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Patient Type Information</div>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="name" class="form-label">Patient Type Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="name" name="name" 
                                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                                   placeholder="Enter patient type name" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="color" class="form-label">Color</label>
                                            <input type="color" class="form-control form-control-color" id="color" name="color" 
                                                   value="<?php echo htmlspecialchars($_POST['color'] ?? '#007bff'); ?>" 
                                                   title="Choose color for this patient type">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3" 
                                              placeholder="Enter description for this patient type"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                               <?php echo (isset($_POST['is_active']) || !isset($_POST['name'])) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_active">
                                            Active
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="card-action">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fa fa-check me-2"></i>Save Patient Type
                                    </button>
                                    <a href="index.php" class="btn btn-secondary">
                                        <i class="fa fa-times me-2"></i>Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
</div>