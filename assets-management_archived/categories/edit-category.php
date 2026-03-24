<?php
// assets-management/categories/edit-category.php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$category_id = $_GET['id'] ?? '';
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
        $icon = $_POST['icon'] ?? 'fas fa-box';
        $color = $_POST['color'] ?? '#6c757d';
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validate required fields
        if (empty($name)) {
            throw new Exception('Category name is required');
        }
        
        $pdo = getDatabaseConnection();
        
        // Check if category name already exists (excluding current record)
        $check_stmt = $pdo->prepare("SELECT id FROM asset_categories WHERE name = ? AND id != ? AND deleted_at IS NULL");
        $check_stmt->execute([$name, $category_id]);
        if ($check_stmt->fetch()) {
            throw new Exception('A category with this name already exists');
        }
        
        // Update category
        $stmt = $pdo->prepare("
            UPDATE asset_categories 
            SET name = ?, description = ?, icon = ?, color = ?, sort_order = ?, is_active = ?, updated_at = NOW()
            WHERE id = ? AND deleted_at IS NULL
        ");
        
        $result = $stmt->execute([
            $name,
            $description,
            $icon,
            $color,
            $sort_order,
            $is_active,
            $category_id
        ]);
        
        if ($result && $stmt->rowCount() > 0) {
            $_SESSION['success_message'] = 'Category updated successfully!';
            header('Location: index.php');
            exit;
        } else {
            throw new Exception('Failed to update category or no changes made');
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
    
} catch (Exception $e) {
    $error_message = "Error loading category: " . $e->getMessage();
    $category = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Edit Asset Category - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .icon-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(60px, 1fr));
            gap: 10px;
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
        }
        .icon-option {
            padding: 10px;
            text-align: center;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .icon-option:hover {
            background-color: #f8f9fa;
            border-color: #007bff;
        }
        .icon-option.selected {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
        .color-option {
            width: 40px;
            height: 40px;
            border-radius: 5px;
            border: 2px solid #dee2e6;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .color-option:hover,
        .color-option.selected {
            border-color: #333;
            transform: scale(1.1);
        }
        .preview-card {
            border-left: 5px solid;
            background: #f8f9fa;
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
                    <!-- Page Header -->
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-edit me-2 text-primary"></i>Edit Asset Category
                            </h3>
                            <h6 class="op-7 mb-2">Update category information</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="index.php" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Categories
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

                    <?php if ($category): ?>
                    <div class="row">
                        <!-- Form Column -->
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Category Information</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Category Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="name" required 
                                                       value="<?php echo htmlspecialchars($category['name']); ?>"
                                                       placeholder="e.g., IT Assets">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Sort Order</label>
                                                <input type="number" class="form-control" name="sort_order" 
                                                       value="<?php echo htmlspecialchars($category['sort_order']); ?>"
                                                       min="0" placeholder="Display order">
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Description</label>
                                            <textarea class="form-control" name="description" rows="3" 
                                                      placeholder="Brief description of this category"><?php echo htmlspecialchars($category['description']); ?></textarea>
                                        </div>

                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Icon</label>
                                                <input type="hidden" name="icon" id="selected_icon" value="<?php echo htmlspecialchars($category['icon']); ?>">
                                                <div class="icon-grid" id="icon_grid">
                                                    <!-- Icons will be populated by JavaScript -->
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Color</label>
                                                <input type="hidden" name="color" id="selected_color" value="<?php echo htmlspecialchars($category['color']); ?>">
                                                <div class="d-flex flex-wrap gap-2">
                                                    <div class="color-option" data-color="#007bff" style="background-color: #007bff;"></div>
                                                    <div class="color-option" data-color="#28a745" style="background-color: #28a745;"></div>
                                                    <div class="color-option" data-color="#ffc107" style="background-color: #ffc107;"></div>
                                                    <div class="color-option" data-color="#dc3545" style="background-color: #dc3545;"></div>
                                                    <div class="color-option" data-color="#17a2b8" style="background-color: #17a2b8;"></div>
                                                    <div class="color-option" data-color="#6c757d" style="background-color: #6c757d;"></div>
                                                    <div class="color-option" data-color="#6f42c1" style="background-color: #6f42c1;"></div>
                                                    <div class="color-option" data-color="#fd7e14" style="background-color: #fd7e14;"></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" 
                                                       <?php echo $category['is_active'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="is_active">
                                                    Active Category
                                                </label>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end gap-2">
                                            <a href="index.php" class="btn btn-secondary">
                                                <i class="fas fa-times me-2"></i>Cancel
                                            </a>
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Update Category
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Preview Column -->
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Preview</h5>
                                </div>
                                <div class="card-body">
                                    <div class="preview-card card p-3" id="preview_card" style="border-left-color: <?php echo $category['color']; ?>;">
                                        <div class="d-flex align-items-start mb-2">
                                            <div class="me-3" id="preview_icon" style="color: <?php echo $category['color']; ?>;">
                                                <i class="<?php echo $category['icon']; ?> fa-2x"></i>
                                            </div>
                                            <div>
                                                <h6 class="fw-bold mb-1" id="preview_name"><?php echo htmlspecialchars($category['name']); ?></h6>
                                                <p class="small text-muted mb-0" id="preview_description"><?php echo htmlspecialchars($category['description']); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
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

    <script>
    $(document).ready(function() {
        // Available icons
        const icons = [
            'fas fa-laptop', 'fas fa-chair', 'fas fa-cogs', 'fas fa-car', 'fas fa-building', 'fas fa-print',
            'fas fa-desktop', 'fas fa-server', 'fas fa-wifi', 'fas fa-phone', 'fas fa-tablet',
            'fas fa-box', 'fas fa-tools', 'fas fa-hammer', 'fas fa-wrench', 'fas fa-fire-extinguisher'
        ];
        
        // Populate icon grid
        const iconGrid = $('#icon_grid');
        const selectedIcon = $('#selected_icon').val();
        
        icons.forEach(function(icon) {
            const iconDiv = $(`<div class="icon-option ${icon === selectedIcon ? 'selected' : ''}" data-icon="${icon}"><i class="${icon}"></i></div>`);
            iconGrid.append(iconDiv);
        });
        
        // Handle icon selection
        $('.icon-option').on('click', function() {
            $('.icon-option').removeClass('selected');
            $(this).addClass('selected');
            const selectedIcon = $(this).data('icon');
            $('#selected_icon').val(selectedIcon);
            updatePreview();
        });
        
        // Handle color selection
        const selectedColor = $('#selected_color').val();
        $(`.color-option[data-color="${selectedColor}"]`).addClass('selected');
        
        $('.color-option').on('click', function() {
            $('.color-option').removeClass('selected');
            $(this).addClass('selected');
            const selectedColor = $(this).data('color');
            $('#selected_color').val(selectedColor);
            updatePreview();
        });
        
        // Update preview when form fields change
        $('input[name="name"], textarea[name="description"]').on('input', function() {
            updatePreview();
        });
        
        function updatePreview() {
            const name = $('input[name="name"]').val() || 'Category Name';
            const description = $('textarea[name="description"]').val() || 'Category description';
            const icon = $('#selected_icon').val();
            const color = $('#selected_color').val();
            
            $('#preview_name').text(name);
            $('#preview_description').text(description);
            $('#preview_icon').html(`<i class="${icon} fa-2x"></i>`).css('color', color);
            $('#preview_card').css('border-left-color', color);
        }
    });
    </script>

</body>
</html>