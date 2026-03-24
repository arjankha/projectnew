<?php
// assets-management/categories/types.php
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

// Handle success/error messages
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

try {
    $pdo = getDatabaseConnection();
    
    // Get category details
    $category_stmt = $pdo->prepare("SELECT * FROM asset_categories WHERE id = ? AND deleted_at IS NULL");
    $category_stmt->execute([$category_id]);
    $category = $category_stmt->fetch();
    
    if (!$category) {
        $_SESSION['error_message'] = 'Category not found';
        header('Location: index.php');
        exit;
    }
    
    // Get all types for this category
    $types_stmt = $pdo->prepare("
        SELECT at.* 
        FROM asset_types at
        WHERE at.category_id = ? AND at.deleted_at IS NULL
        ORDER BY at.sort_order ASC, at.name ASC
    ");
    $types_stmt->execute([$category_id]);
    $types = $types_stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error loading types: " . $e->getMessage();
    $types = [];
    $category = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo htmlspecialchars($category['name'] ?? 'Category'); ?> Types - <?php echo APP_NAME; ?></title>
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
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .type-card {
            transition: all 0.3s ease;
            border-radius: 10px;
            border-left: 4px solid <?php echo $category['color'] ?? '#6c757d'; ?>;
        }
        .type-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <i class="<?php echo $category['icon']; ?> fa-3x me-3"></i>
                                <div>
                                    <h2 class="mb-1"><?php echo htmlspecialchars($category['name']); ?> Types</h2>
                                    <p class="mb-0 opacity-75"><?php echo htmlspecialchars($category['description']); ?></p>
                                </div>
                            </div>
                            <div>
                                <a href="index.php" class="btn btn-light btn-round me-2">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Categories
                                </a>
                                <a href="add-type.php?category_id=<?php echo $category['id']; ?>" class="btn btn-warning btn-round">
                                    <i class="fas fa-plus me-2"></i>Add Type
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Success/Error Messages -->
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Types List -->
                    <?php if (!empty($types)): ?>
                    <div class="row">
                        <?php foreach ($types as $type): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card type-card h-100">
                                <div class="card-body">
                                    <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($type['name']); ?></h5>
                                    <p class="text-muted small mb-3"><?php echo htmlspecialchars($type['description'] ?? 'No description'); ?></p>
                                    
                                    <div class="row text-center mb-3">
                                        <div class="col-6">
                                            <small class="text-muted">Depreciation</small>
                                            <div class="fw-bold"><?php echo $type['depreciation_years']; ?> years</div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Maintenance</small>
                                            <div class="fw-bold"><?php echo htmlspecialchars($type['maintenance_frequency'] ?? 'Not set'); ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <?php if ($type['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <a href="edit-type.php?id=<?php echo $type['id']; ?>" class="btn btn-outline-warning btn-sm flex-fill">
                                            <i class="fas fa-edit me-1"></i>Edit
                                        </a>
                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteType(<?php echo $type['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="card-footer bg-light">
                                    <small class="text-muted">
                                        Created on <?php echo date('M j, Y', strtotime($type['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <!-- No Types Found -->
                    <div class="card text-center p-5">
                        <div class="card-body">
                            <i class="fas fa-list fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No Types Found</h4>
                            <p class="text-muted">Start by creating your first asset type for this category.</p>
                            <a href="add-type.php?category_id=<?php echo $category['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add First Type
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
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

    <script>
    function deleteType(typeId) {
        if (confirm('Are you sure you want to delete this asset type? This may affect existing assets.')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'delete-type.php';
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'type_id';
            input.value = typeId;
            
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>

</body>
</html>