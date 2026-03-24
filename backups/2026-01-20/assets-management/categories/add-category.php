<?php
// assets-management/categories/add-category.php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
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
        
        // Check if category name already exists
        $check_stmt = $pdo->prepare("SELECT id FROM asset_categories WHERE name = ? AND deleted_at IS NULL");
        $check_stmt->execute([$name]);
        if ($check_stmt->fetch()) {
            throw new Exception('A category with this name already exists');
        }
        
        // Insert new category
        $stmt = $pdo->prepare("
            INSERT INTO asset_categories (name, description, icon, color, sort_order, is_active, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([
            $name,
            $description,
            $icon,
            $color,
            $sort_order,
            $is_active,
            $_SESSION['user_id'] ?? null
        ]);
        
        if ($result) {
            $_SESSION['success_message'] = 'Category added successfully!';
            header('Location: index.php');
            exit;
        } else {
            throw new Exception('Failed to add category');
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Get next sort order
try {
    $pdo = getDatabaseConnection();
    $sort_stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 as next_order FROM asset_categories WHERE deleted_at IS NULL");
    $sort_stmt->execute();
    $next_sort_order = $sort_stmt->fetchColumn();
} catch (Exception $e) {
    $next_sort_order = 1;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Add Asset Category - <?php echo APP_NAME; ?></title>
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
                                <i class="fas fa-plus me-2 text-primary"></i>Add Asset Category
                            </h3>
                            <h6 class="op-7 mb-2">Create a new asset category</h6>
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
                                                       value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                                       placeholder="e.g., IT Assets">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Sort Order</label>
                                                <input type="number" class="form-control" name="sort_order" 
                                                       value="<?php echo htmlspecialchars($_POST['sort_order'] ?? $next_sort_order); ?>"
                                                       min="0" placeholder="Display order">
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Description</label>
                                            <textarea class="form-control" name="description" rows="3" 
                                                      placeholder="Brief description of this category"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                                        </div>

                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Icon</label>
                                                <input type="hidden" name="icon" id="selected_icon" value="<?php echo htmlspecialchars($_POST['icon'] ?? 'fas fa-box'); ?>">
                                                <div class="icon-grid" id="icon_grid">
                                                    <!-- Icons will be populated by JavaScript -->
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Color</label>
                                                <input type="hidden" name="color" id="selected_color" value="<?php echo htmlspecialchars($_POST['color'] ?? '#007bff'); ?>">
                                                <div class="d-flex flex-wrap gap-2">
                                                    <div class="color-option" data-color="#007bff" style="background-color: #007bff;"></div>
                                                    <div class="color-option" data-color="#28a745" style="background-color: #28a745;"></div>
                                                    <div class="color-option" data-color="#ffc107" style="background-color: #ffc107;"></div>
                                                    <div class="color-option" data-color="#dc3545" style="background-color: #dc3545;"></div>
                                                    <div class="color-option" data-color="#17a2b8" style="background-color: #17a2b8;"></div>
                                                    <div class="color-option" data-color="#6c757d" style="background-color: #6c757d;"></div>
                                                    <div class="color-option" data-color="#e83e8c" style="background-color: #e83e8c;"></div>
                                                    <div class="color-option" data-color="#fd7e14" style="background-color: #fd7e14;"></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" 
                                                       <?php echo (!isset($_POST['is_active']) || $_POST['is_active']) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="is_active">
                                                    Active Category
                                                </label>
                                            </div>
                                        </div>

                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Save Category
                                            </button>
                                            <a href="index.php" class="btn btn-secondary">
                                                <i class="fas fa-times me-2"></i>Cancel
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Preview Column -->
                        <div class="col-md-4">
                            <div class="card preview-card" id="preview_card" style="border-left-color: #007bff;">
                                <div class="card-header">
                                    <h6 class="mb-0">Preview</h6>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="me-3">
                                            <div class="d-flex align-items-center justify-content-center" 
                                                 style="width: 50px; height: 50px; background-color: #007bff15; border-radius: 10px; color: #007bff;"
                                                 id="preview_icon_container">
                                                <i class="fas fa-box fa-lg" id="preview_icon"></i>
                                            </div>
                                        </div>
                                        <div>
                                            <h6 class="mb-0" id="preview_name">Category Name</h6>
                                            <small class="text-muted" id="preview_description">Description will appear here</small>
                                        </div>
                                    </div>
                                    <span class="badge bg-primary">0 Types</span>
                                    <span class="badge bg-success" id="preview_status">Active</span>
                                </div>
                            </div>
                        </div>
                    </div>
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
        // Icon options
        const icons = [
            'fas fa-laptop', 'fas fa-desktop', 'fas fa-server', 'fas fa-chair', 'fas fa-bed',
            'fas fa-cogs', 'fas fa-car', 'fas fa-building', 'fas fa-print', 'fas fa-phone',
            'fas fa-box', 'fas fa-home', 'fas fa-tools', 'fas fa-wrench', 'fas fa-hammer',
            'fas fa-tv', 'fas fa-camera', 'fas fa-microphone', 'fas fa-headphones', 'fas fa-keyboard'
        ];
        
        // Populate icon grid
        const iconGrid = $('#icon_grid');
        icons.forEach(function(icon) {
            const iconDiv = $('<div class="icon-option" data-icon="' + icon + '"><i class="' + icon + '"></i></div>');
            iconGrid.append(iconDiv);
        });
        
        // Set initial selection
        const currentIcon = $('#selected_icon').val();
        $(`.icon-option[data-icon="${currentIcon}"]`).addClass('selected');
        
        const currentColor = $('#selected_color').val();
        $(`.color-option[data-color="${currentColor}"]`).addClass('selected');
        
        // Icon selection
        $(document).on('click', '.icon-option', function() {
            $('.icon-option').removeClass('selected');
            $(this).addClass('selected');
            const selectedIcon = $(this).data('icon');
            $('#selected_icon').val(selectedIcon);
            updatePreview();
        });
        
        // Color selection
        $(document).on('click', '.color-option', function() {
            $('.color-option').removeClass('selected');
            $(this).addClass('selected');
            const selectedColor = $(this).data('color');
            $('#selected_color').val(selectedColor);
            updatePreview();
        });
        
        // Update preview on input changes
        $('input[name="name"], textarea[name="description"], input[name="is_active"]').on('input change', updatePreview);
        
        function updatePreview() {
            const name = $('input[name="name"]').val() || 'Category Name';
            const description = $('textarea[name="description"]').val() || 'Description will appear here';
            const icon = $('#selected_icon').val();
            const color = $('#selected_color').val();
            const isActive = $('input[name="is_active"]').is(':checked');
            
            $('#preview_name').text(name);
            $('#preview_description').text(description);
            $('#preview_icon').attr('class', icon + ' fa-lg');
            $('#preview_icon_container').css({
                'background-color': color + '15',
                'color': color
            });
            $('#preview_card').css('border-left-color', color);
            
            if (isActive) {
                $('#preview_status').removeClass('bg-secondary').addClass('bg-success').text('Active');
            } else {
                $('#preview_status').removeClass('bg-success').addClass('bg-secondary').text('Inactive');
            }
        }
        
        // Initial preview update
        updatePreview();
    });
    </script>

</body>
</html>