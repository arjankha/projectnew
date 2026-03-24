<?php
// assets-management/categories/index.php
include '../../includes/initial.php';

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
    
    // First, check what columns exist in users table
    $user_columns = [];
    try {
        $user_check = $pdo->query("SHOW COLUMNS FROM users");
        while ($row = $user_check->fetch()) {
            $user_columns[] = $row['Field'];
        }
    } catch (Exception $e) {
        // Users table might not exist
        $user_columns = [];
    }
    
    // Determine the correct name column
    $name_column = 'created_by';
    if (in_array('name', $user_columns)) {
        $name_column = 'u.name';
    } elseif (in_array('username', $user_columns)) {
        $name_column = 'u.username';
    } elseif (in_array('full_name', $user_columns)) {
        $name_column = 'u.full_name';
    } elseif (in_array('first_name', $user_columns)) {
        $name_column = 'CONCAT(u.first_name, " ", COALESCE(u.last_name, ""))';
    } else {
        $name_column = 'CAST(ac.created_by AS CHAR)';
    }
    
    // Get all categories with type counts
    if (!empty($user_columns)) {
        // Join with users table if it exists
        $categories_stmt = $pdo->prepare("
            SELECT ac.*, COUNT(at.id) as type_count,
                   $name_column as created_by_name
            FROM asset_categories ac
            LEFT JOIN asset_types at ON ac.id = at.category_id AND at.deleted_at IS NULL
            LEFT JOIN users u ON ac.created_by = u.id
            WHERE ac.deleted_at IS NULL
            GROUP BY ac.id
            ORDER BY ac.sort_order ASC, ac.name ASC
        ");
    } else {
        // No users table, skip the join
        $categories_stmt = $pdo->prepare("
            SELECT ac.*, COUNT(at.id) as type_count,
                   'System' as created_by_name
            FROM asset_categories ac
            LEFT JOIN asset_types at ON ac.id = at.category_id AND at.deleted_at IS NULL
            WHERE ac.deleted_at IS NULL
            GROUP BY ac.id
            ORDER BY ac.sort_order ASC, ac.name ASC
        ");
    }
    
    $categories_stmt->execute();
    $categories = $categories_stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error loading categories: " . $e->getMessage();
    $categories = [];
}
?>

<style>
        .category-card {
            transition: all 0.3s ease;
            border-radius: 15px;
            overflow: hidden;
            border-left: 5px solid;
        }
        .category-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .category-icon {
            font-size: 2rem;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            margin-right: 1rem;
        }
        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
        }
        .btn-group-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        @media (max-width: 768px) {
            .btn-group-actions {
                flex-direction: column;
            }
        }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-tags me-2 text-primary"></i>Asset Categories
                            </h3>
                            <h6 class="op-7 mb-2">Manage asset categories and types</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="../index.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to Assets
                            </a>
                            <a href="add-category.php" class="btn btn-primary btn-round">
                                <i class="fas fa-plus me-2"></i>Add Category
                            </a>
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

                    <!-- Categories Grid -->
                    <div class="row">
                        <?php foreach ($categories as $category): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card category-card h-100" style="border-left-color: <?php echo $category['color']; ?>;">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-start mb-3">
                                        <div class="category-icon" style="background-color: <?php echo $category['color']; ?>15; color: <?php echo $category['color']; ?>;">
                                            <i class="<?php echo $category['icon']; ?>"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($category['name']); ?></h5>
                                            <p class="text-muted small mb-0"><?php echo htmlspecialchars($category['description'] ?? 'No description'); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="row">
                                            <div class="col-6">
                                                <span class="badge bg-primary"><?php echo $category['type_count']; ?> Types</span>
                                            </div>
                                            <div class="col-6 text-end">
                                                <?php if ($category['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="btn-group-actions">
                                        <a href="types.php?category_id=<?php echo $category['id']; ?>" 
                                           class="btn btn-outline-primary btn-sm flex-fill" 
                                           title="View Types">
                                            <i class="fas fa-list me-1"></i>Types (<?php echo $category['type_count']; ?>)
                                        </a>
                                        <a href="edit-category.php?id=<?php echo $category['id']; ?>" 
                                           class="btn btn-outline-warning btn-sm" 
                                           title="Edit Category">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" 
                                                class="btn btn-outline-danger btn-sm" 
                                                onclick="deleteCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name'], ENT_QUOTES); ?>')"
                                                title="Delete Category">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="card-footer bg-light">
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($category['created_by_name'] ?? 'System'); ?> 
                                        • 
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M j, Y', strtotime($category['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($categories)): ?>
                        <div class="col-12">
                            <div class="card text-center p-5">
                                <div class="card-body">
                                    <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No Categories Found</h4>
                                    <p class="text-muted">Start by creating your first asset category.</p>
                                    <a href="add-category.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Add First Category
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Quick Setup Guide -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Quick Setup Guide</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <h6><i class="fas fa-tags text-primary me-2"></i>1. Categories</h6>
                                            <p class="small text-muted">Create main asset categories like IT Assets, Furniture, etc.</p>
                                        </div>
                                        <div class="col-md-4">
                                            <h6><i class="fas fa-list text-success me-2"></i>2. Types</h6>
                                            <p class="small text-muted">Add specific types under each category (e.g., Laptop, Desktop under IT).</p>
                                        </div>
                                        <div class="col-md-4">
                                            <h6><i class="fas fa-box text-warning me-2"></i>3. Assets</h6>
                                            <p class="small text-muted">Start adding your actual assets using the categories and types.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions Card -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3 mb-2">
                                            <a href="add-category.php" class="btn btn-outline-primary w-100">
                                                <i class="fas fa-plus me-2"></i>Add Category
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <a href="setup-default-types.php" class="btn btn-outline-success w-100">
                                                <i class="fas fa-magic me-2"></i>Setup Default Types
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <a href="export-categories.php" class="btn btn-outline-info w-100">
                                                <i class="fas fa-download me-2"></i>Export Categories
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <a href="../add-asset.php" class="btn btn-outline-warning w-100">
                                                <i class="fas fa-box me-2"></i>Add Asset
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

<script>
    function deleteCategory(categoryId, categoryName) {
        // Show confirmation dialog with category name
        if (confirm(`Are you sure you want to delete the category "${categoryName}"?\n\nThis will also delete all associated types and may affect existing assets.\n\nThis action cannot be undone.`)) {
            // Show loading state
            const button = event.target.closest('button');
            const originalContent = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            button.disabled = true;
            
            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'delete-category.php';
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'category_id';
            input.value = categoryId;
            
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    }

    // Add smooth animations
    $(document).ready(function() {
        // Animate cards on load
        $('.category-card').each(function(index) {
            $(this).delay(index * 100).animate({
                opacity: 1
            }, 300);
        });
        
        // Add tooltips to buttons
        $('[title]').tooltip();
        
        // Add hover effects
        $('.category-card').hover(
            function() {
                $(this).find('.category-icon').animate({
                    transform: 'scale(1.1)'
                }, 200);
            },
            function() {
                $(this).find('.category-icon').animate({
                    transform: 'scale(1)'
                }, 200);
            }
        );
    });
    </script>