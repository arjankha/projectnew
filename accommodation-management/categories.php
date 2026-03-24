<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission to manage categories
if (!checkUserPermission('accommodation.manage_categories')) {
    include '../403.php';
    exit;
}

// Get database connection
try {
    $pdo = getDatabaseConnection();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get default currency from system settings
$default_currency = getSetting('default_currency') ?: 'NPR';

// Handle form submissions
$success_message = '';
$error_message = '';

// Add/Update Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Check permission for category management actions
    if (!checkUserPermission('accommodation.manage_categories')) {
        $error_message = 'You do not have permission to manage categories.';
    } else {
        if ($_POST['action'] === 'add') {
            try {
            $stmt = $pdo->prepare("INSERT INTO accommodation_categories (name, description, icon, color, capacity_range, amenities, base_rate, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['name'],
                $_POST['description'],
                $_POST['icon'],
                $_POST['color'],
                $_POST['capacity_range'],
                $_POST['amenities'],
                $_POST['base_rate'],
                $_POST['status'],
                $_SESSION['user_id']
            ]);
            $success_message = "Category added successfully!";
        } catch (Exception $e) {
            $error_message = "Error adding category: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'edit') {
        try {
            $stmt = $pdo->prepare("UPDATE accommodation_categories SET name=?, description=?, icon=?, color=?, capacity_range=?, amenities=?, base_rate=?, status=?, updated_by=? WHERE id=?");
            $stmt->execute([
                $_POST['name'],
                $_POST['description'],
                $_POST['icon'],
                $_POST['color'],
                $_POST['capacity_range'],
                $_POST['amenities'],
                $_POST['base_rate'],
                $_POST['status'],
                $_SESSION['user_id'],
                $_POST['id']
            ]);
            $success_message = "Category updated successfully!";
        } catch (Exception $e) {
            $error_message = "Error updating category: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM accommodation_categories WHERE id=?");
            $stmt->execute([$_POST['id']]);
            $success_message = "Category deleted successfully!";
        } catch (Exception $e) {
            $error_message = "Error deleting category: " . $e->getMessage();
        }
    }
    } // Close the main 'else' block for permission check
}

// Fetch all categories
$stmt = $pdo->query("SELECT * FROM accommodation_categories ORDER BY display_order, name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch buildings for dropdown
$stmt = $pdo->query("SELECT * FROM buildings ORDER BY name");
$buildings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch floors for dropdown
$stmt = $pdo->query("SELECT f.*, b.name as building_name 
                     FROM floors f 
                     LEFT JOIN buildings b ON f.building_id = b.id 
                     WHERE f.is_active = 1
                     ORDER BY b.name, f.floor_number");
$floors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set page title
$pageTitle = "Accommodation Categories";
?>
                    <div class="page-header">
                        <h4 class="page-title">Accommodation Categories</h4>
                        <ul class="breadcrumbs">
                            <li class="nav-home">
                                <a href="../index.php">
                                    <i class="flaticon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="flaticon-right-arrow"></i>
                            </li>
                            <li class="nav-item">
                                <a href="index.php">Accommodation Management</a>
                            </li>
                            <li class="separator">
                                <i class="flaticon-right-arrow"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Categories</a>
                            </li>
                        </ul>
                    </div>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">Manage Categories</h4>
                                        <?php if (checkUserPermission('accommodation.manage_categories')): ?>
                                        <button class="btn btn-primary btn-round ml-auto" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                                            <i class="fa fa-plus"></i>
                                            Add Category
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="categoriesTable" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Icon</th>
                                                    <th>Name</th>
                                                    <th>Capacity</th>
                                                    <th>Base Rate</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($categories as $category): ?>
                                                <tr>
                                                    <td>
                                                        <div class="avatar avatar-sm" style="background-color: <?php echo htmlspecialchars($category['color']); ?>;">
                                                            <i class="fas <?php echo htmlspecialchars($category['icon']); ?> text-white"></i>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                                                        <?php if ($category['description']): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($category['description']); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($category['capacity_range']); ?></td>
                                                    <td><?php echo htmlspecialchars($default_currency); ?> <?php echo number_format($category['base_rate'], 2); ?></td>
                                                    <td>
                                                        <?php if ($category['status'] === 'active'): ?>
                                                            <span class="badge badge-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-secondary">Inactive</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if (checkUserPermission('accommodation.manage_categories')): ?>
                                                        <div class="form-button-action">
                                                            <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                                    onclick="editCategory(<?php echo htmlspecialchars(json_encode($category)); ?>)"
                                                                    data-toggle="tooltip" title="Edit">
                                                                <i class="fa fa-edit"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-link btn-danger" 
                                                                    onclick="deleteCategory(<?php echo $category['id']; ?>)"
                                                                    data-toggle="tooltip" title="Delete">
                                                                <i class="fa fa-times"></i>
                                                            </button>
                                                        </div>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add Category Modal -->
            <div class="modal fade" id="addCategoryModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Add New Category</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="action" value="add">
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Category Name *</label>
                                            <input type="text" name="name" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Capacity</label>
                                            <input type="number" name="capacity_range" class="form-control" min="1" placeholder="e.g., 1">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea name="description" class="form-control" rows="3"></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Icon</label>
                                            <select name="icon" class="form-control">
                                                <option value="fa-home">Home</option>
                                                <option value="fa-bed">Bed</option>
                                                <option value="fa-building">Building</option>
                                                <option value="fa-users">Users</option>
                                                <option value="fa-star">Star</option>
                                                <option value="fa-door-open">Door</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Color</label>
                                            <input type="color" name="color" class="form-control" value="#007bff">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Base Rate (<?php echo htmlspecialchars($default_currency); ?>)</label>
                                            <input type="number" name="base_rate" class="form-control" step="0.01" value="0">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Amenities</label>
                                    <textarea name="amenities" class="form-control" rows="2" placeholder="List amenities separated by commas"></textarea>
                                </div>
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary">Save Category</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Edit Category Modal -->
            <div class="modal fade" id="editCategoryModal" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Category</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="POST" id="editCategoryForm">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="id" id="edit_id">
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Category Name *</label>
                                            <input type="text" name="name" id="edit_name" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Capacity</label>
                                            <input type="number" name="capacity_range" id="edit_capacity_range" class="form-control" min="1">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Icon</label>
                                            <select name="icon" id="edit_icon" class="form-control">
                                                <option value="fa-home">Home</option>
                                                <option value="fa-bed">Bed</option>
                                                <option value="fa-building">Building</option>
                                                <option value="fa-users">Users</option>
                                                <option value="fa-star">Star</option>
                                                <option value="fa-door-open">Door</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Color</label>
                                            <input type="color" name="color" id="edit_color" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Base Rate (<?php echo htmlspecialchars($default_currency); ?>)</label>
                                            <input type="number" name="base_rate" id="edit_base_rate" class="form-control" step="0.01">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Amenities</label>
                                    <textarea name="amenities" id="edit_amenities" class="form-control" rows="2"></textarea>
                                </div>
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" id="edit_status" class="form-control">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary">Update Category</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

    <script>
    $(document).ready(function() {
        $('#categoriesTable').DataTable({
            "pageLength": 10,
            "order": [[1, 'asc']]
        });
    });

    function editCategory(category) {
        $('#edit_id').val(category.id);
        $('#edit_name').val(category.name);
        $('#edit_description').val(category.description);
        $('#edit_icon').val(category.icon);
        $('#edit_color').val(category.color);
        $('#edit_capacity_range').val(category.capacity_range);
        $('#edit_amenities').val(category.amenities);
        $('#edit_base_rate').val(category.base_rate);
        $('#edit_status').val(category.status);
        
        var editModal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
        editModal.show();
    }

    function deleteCategory(id) {
        if (confirm('Are you sure you want to delete this category?')) {
            var form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>
