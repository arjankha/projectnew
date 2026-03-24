<?php
// assets-management/categories/add-type.php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$category_id = $_GET['category_id'] ?? '';
if (empty($category_id)) {
    $_SESSION['error_message'] = 'Category ID is required';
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
        
        // Check if type name already exists in this category
        $check_stmt = $pdo->prepare("
            SELECT id FROM asset_types 
            WHERE name = ? AND category_id = ? AND deleted_at IS NULL
        ");
        $check_stmt->execute([$name, $category_id]);
        if ($check_stmt->fetch()) {
            throw new Exception('A type with this name already exists in this category');
        }
        
        // Insert new type
        $stmt = $pdo->prepare("
            INSERT INTO asset_types (category_id, name, description, depreciation_years, maintenance_frequency, sort_order, is_active, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([
            $category_id,
            $name,
            $description,
            $depreciation_years,
            $maintenance_frequency,
            $sort_order,
            $is_active,
            $_SESSION['user_id'] ?? null
        ]);
        
        if ($result) {
            $_SESSION['success_message'] = 'Asset type added successfully!';
            header('Location: types.php?category_id=' . $category_id);
            exit;
        } else {
            throw new Exception('Failed to add asset type');
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Load category data
try {
    $pdo = getDatabaseConnection();
    $category_stmt = $pdo->prepare("SELECT * FROM asset_categories WHERE id = ? AND deleted_at IS NULL");
    $category_stmt->execute([$category_id]);
    $category = $category_stmt->fetch();
    
    if (!$category) {
        $_SESSION['error_message'] = 'Category not found';
        header('Location: index.php');
        exit;
    }
    
    // Get next sort order
    $sort_stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 as next_order FROM asset_types WHERE category_id = ? AND deleted_at IS NULL");
    $sort_stmt->execute([$category_id]);
    $next_sort_order = $sort_stmt->fetchColumn();
    
} catch (Exception $e) {
    $error_message = "Error loading category: " . $e->getMessage();
    $category = null;
    $next_sort_order = 1;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Add Asset Type - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .category-header {
            background: linear-gradient(135deg, <?php echo $category['color'] ?? '#6c757d'; ?> 0%, <?php echo $category['color'] ?? '#6c757d'; ?>80 100%);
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
            border-left: 4px solid <?php echo $category['color'] ?? '#6c757d'; ?>;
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
                    <?php if ($category): ?>
                    <!-- Category Header -->
                    <div class="category-header">
                        <div class="d-flex align-items-center">
                            <i class="<?php echo $category['icon']; ?> fa-2x me-3"></i>
                            <div>
                                <h4 class="mb-1">Add Asset Type</h4>
                                <p class="mb-0 opacity-75"><?php echo htmlspecialchars($category['name']); ?> > New Type</p>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h5 class="fw-bold mb-1">Create New Asset Type</h5>
                            <p class="text-muted mb-0">Add a new type under <?php echo htmlspecialchars($category['name']); ?></p>
                        </div>
                        <div>
                            <a href="types.php?category_id=<?php echo $category['id']; ?>" class="btn btn-secondary btn-round">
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

                    <!-- Add Form -->
                    <div class="card">
                        <div class="card-body">
                            <form method="POST">
                                <div class="form-section">
                                    <h6 class="mb-3">Basic Information</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Type Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="name" required 
                                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                                   placeholder="e.g., Desktop Computer">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Sort Order</label>
                                            <input type="number" class="form-control" name="sort_order" 
                                                   value="<?php echo htmlspecialchars($_POST['sort_order'] ?? $next_sort_order); ?>"
                                                   min="0" placeholder="Display order">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Description</label>
                                        <textarea class="form-control" name="description" rows="3" 
                                                  placeholder="Brief description of this asset type"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h6 class="mb-3">Asset Management Settings</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Depreciation Period (Years) <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control" name="depreciation_years" required 
                                                   value="<?php echo htmlspecialchars($_POST['depreciation_years'] ?? '5'); ?>"
                                                   min="1" max="50" placeholder="5">
                                            <div class="form-text">Expected useful life for depreciation calculation</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Maintenance Frequency</label>
                                            <select class="form-select" name="maintenance_frequency">
                                                <option value="">Select Frequency</option>
                                                <option value="Weekly" <?php echo ($_POST['maintenance_frequency'] ?? '') === 'Weekly' ? 'selected' : ''; ?>>Weekly</option>
                                                <option value="Monthly" <?php echo ($_POST['maintenance_frequency'] ?? '') === 'Monthly' ? 'selected' : ''; ?>>Monthly</option>
                                                <option value="Quarterly" <?php echo ($_POST['maintenance_frequency'] ?? '') === 'Quarterly' ? 'selected' : ''; ?>>Quarterly</option>
                                                <option value="Semi-Annually" <?php echo ($_POST['maintenance_frequency'] ?? '') === 'Semi-Annually' ? 'selected' : ''; ?>>Semi-Annually</option>
                                                <option value="Annually" <?php echo ($_POST['maintenance_frequency'] ?? '') === 'Annually' ? 'selected' : ''; ?>>Annually</option>
                                                <option value="As Needed" <?php echo ($_POST['maintenance_frequency'] ?? '') === 'As Needed' ? 'selected' : ''; ?>>As Needed</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h6 class="mb-3">Status</h6>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" 
                                               <?php echo isset($_POST['is_active']) || !$_SERVER['REQUEST_METHOD'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_active">
                                            Active Type
                                        </label>
                                        <div class="form-text">Inactive types won't be available when adding new assets</div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end gap-2">
                                    <a href="types.php?category_id=<?php echo $category['id']; ?>" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Add Type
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