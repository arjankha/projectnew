<?php
// assets-management/categories/edit-type.php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$type_id = $_GET['id'] ?? '';
if (empty($type_id)) {
    $_SESSION['error_message'] = 'Type ID is required';
    header('Location: index.php');
    exit;
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $depreciation_years = (int)($_POST['depreciation_years'] ?? 5);
        $maintenance_frequency = $_POST['maintenance_frequency'] ?? '';
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validate required fields
        if (empty($name)) {
            throw new Exception('Type name is required');
        }
        
        if ($depreciation_years <= 0) {
            throw new Exception('Depreciation years must be greater than 0');
        }
        
        $pdo = getDatabaseConnection();
        
        // Get current type info
        $current_stmt = $pdo->prepare("SELECT category_id FROM asset_types WHERE id = ? AND deleted_at IS NULL");
        $current_stmt->execute([$type_id]);
        $current_type = $current_stmt->fetch();
        
        if (!$current_type) {
            throw new Exception('Asset type not found');
        }
        
        // Check if type name already exists in this category (excluding current record)
        $check_stmt = $pdo->prepare("
            SELECT id FROM asset_types 
            WHERE name = ? AND category_id = ? AND id != ? AND deleted_at IS NULL
        ");
        $check_stmt->execute([$name, $current_type['category_id'], $type_id]);
        if ($check_stmt->fetch()) {
            throw new Exception('A type with this name already exists in this category');
        }
        
        // Update type
        $stmt = $pdo->prepare("
            UPDATE asset_types 
            SET name = ?, description = ?, depreciation_years = ?, maintenance_frequency = ?, 
                sort_order = ?, is_active = ?, updated_at = NOW()
            WHERE id = ? AND deleted_at IS NULL
        ");
        
        $result = $stmt->execute([
            $name,
            $description,
            $depreciation_years,
            $maintenance_frequency,
            $sort_order,
            $is_active,
            $type_id
        ]);
        
        if ($result && $stmt->rowCount() > 0) {
            $_SESSION['success_message'] = 'Asset type updated successfully!';
            header('Location: types.php?category_id=' . $current_type['category_id']);
            exit;
        } else {
            throw new Exception('Failed to update asset type or no changes made');
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Load type data
try {
    $pdo = getDatabaseConnection();
    $type_stmt = $pdo->prepare("
        SELECT at.*, ac.name as category_name, ac.color as category_color, ac.icon as category_icon
        FROM asset_types at
        JOIN asset_categories ac ON at.category_id = ac.id
        WHERE at.id = ? AND at.deleted_at IS NULL
    ");
    $type_stmt->execute([$type_id]);
    $type = $type_stmt->fetch();
    
    if (!$type) {
        $_SESSION['error_message'] = 'Asset type not found';
        header('Location: index.php');
        exit;
    }
    
} catch (Exception $e) {
    $error_message = "Error loading asset type: " . $e->getMessage();
    $type = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Edit Asset Type - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .category-header {
            background: linear-gradient(135deg, <?php echo $type['category_color'] ?? '#6c757d'; ?> 0%, <?php echo $type['category_color'] ?? '#6c757d'; ?>80 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .form-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid <?php echo $type['category_color'] ?? '#6c757d'; ?>;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <?php if ($type): ?>
                    <!-- Category Header -->
                    <div class="category-header">
                        <div class="d-flex align-items-center">
                            <i class="<?php echo $type['category_icon']; ?> fa-2x me-3"></i>
                            <div>
                                <h4 class="mb-1">Edit Asset Type</h4>
                                <p class="mb-0 opacity-75"><?php echo htmlspecialchars($type['category_name']); ?> > <?php echo htmlspecialchars($type['name']); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h5 class="fw-bold mb-1">Update Type Information</h5>
                            <p class="text-muted mb-0">Modify the asset type details</p>
                        </div>
                        <div>
                            <a href="types.php?category_id=<?php echo $type['category_id']; ?>" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Types
                            </a>
                        </div>
                    </div>

                    <!-- Error Message -->
                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Edit Form -->
                    <div class="card">
                        <div class="card-body">
                            <form method="POST">
                                <div class="form-section">
                                    <h6 class="mb-3">Basic Information</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Type Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="name" required 
                                                   value="<?php echo htmlspecialchars($type['name']); ?>"
                                                   placeholder="e.g., Desktop Computer">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Sort Order</label>
                                            <input type="number" class="form-control" name="sort_order" 
                                                   value="<?php echo htmlspecialchars($type['sort_order']); ?>"
                                                   min="0" placeholder="Display order">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Description</label>
                                        <textarea class="form-control" name="description" rows="3" 
                                                  placeholder="Brief description of this asset type"><?php echo htmlspecialchars($type['description'] ?? ''); ?></textarea>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h6 class="mb-3">Asset Management Settings</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Depreciation Period (Years) <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control" name="depreciation_years" required 
                                                   value="<?php echo htmlspecialchars($type['depreciation_years']); ?>"
                                                   min="1" max="50" placeholder="5">
                                            <div class="form-text">Expected useful life for depreciation calculation</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Maintenance Frequency</label>
                                            <select class="form-select" name="maintenance_frequency">
                                                <option value="">Select Frequency</option>
                                                <option value="Weekly" <?php echo $type['maintenance_frequency'] === 'Weekly' ? 'selected' : ''; ?>>Weekly</option>
                                                <option value="Monthly" <?php echo $type['maintenance_frequency'] === 'Monthly' ? 'selected' : ''; ?>>Monthly</option>
                                                <option value="Quarterly" <?php echo $type['maintenance_frequency'] === 'Quarterly' ? 'selected' : ''; ?>>Quarterly</option>
                                                <option value="Semi-Annually" <?php echo $type['maintenance_frequency'] === 'Semi-Annually' ? 'selected' : ''; ?>>Semi-Annually</option>
                                                <option value="Annually" <?php echo $type['maintenance_frequency'] === 'Annually' ? 'selected' : ''; ?>>Annually</option>
                                                <option value="As Needed" <?php echo $type['maintenance_frequency'] === 'As Needed' ? 'selected' : ''; ?>>As Needed</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h6 class="mb-3">Status</h6>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" 
                                               <?php echo $type['is_active'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_active">
                                            Active Type
                                        </label>
                                        <div class="form-text">Inactive types won't be available when adding new assets</div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2">
                                    <a href="types.php?category_id=<?php echo $type['category_id']; ?>" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Update Type
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Footer -->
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