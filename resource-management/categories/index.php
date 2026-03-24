<?php
/**
 * Product Categories Management
 * /resource-management/categories/
 */
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $icon = trim($_POST['icon'] ?? 'fas fa-box');
            $color = trim($_POST['color'] ?? '#6c757d');
            
            if (empty($name)) {
                throw new Exception("Category name is required.");
            }
            
            $stmt = $pdo->prepare("INSERT INTO product_categories (name, description, icon, color, created_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $icon, $color, $_SESSION['user_id'] ?? null]);
            $_SESSION['success_message'] = "Category added successfully!";
            
        } elseif ($action === 'edit') {
            $id = (int)$_POST['id'];
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $icon = trim($_POST['icon'] ?? 'fas fa-box');
            $color = trim($_POST['color'] ?? '#6c757d');
            
            if (empty($name)) {
                throw new Exception("Category name is required.");
            }
            
            $stmt = $pdo->prepare("UPDATE product_categories SET name = ?, description = ?, icon = ?, color = ? WHERE id = ?");
            $stmt->execute([$name, $description, $icon, $color, $id]);
            $_SESSION['success_message'] = "Category updated successfully!";
            
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Cannot delete category that is in use.");
            }
            
            $stmt = $pdo->prepare("UPDATE product_categories SET deleted_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success_message'] = "Category deleted successfully!";
        }
        
        header('Location: index.php');
        exit;
        
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $_SESSION['error_message'] = "A category with this name already exists.";
        } else {
            $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        }
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        header('Location: index.php');
        exit;
    }
}

// Fetch all categories
$pdo = getDatabaseConnection();
$stmt = $pdo->query("
    SELECT pc.*, 
           (SELECT COUNT(*) FROM products p WHERE p.category_id = pc.id) as product_count
    FROM product_categories pc 
    WHERE pc.deleted_at IS NULL 
    ORDER BY pc.name
");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-folder-tree me-2 text-primary"></i>Product Categories
        </h3>
        <h6 class="op-7 mb-2">Manage product and asset categories</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="fa fa-plus me-2"></i>Add Category
        </button>
    </div>
</div>

<!-- Categories Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="card-title mb-0"><i class="fas fa-list me-2"></i>All Categories</h4>
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <select class="form-select form-select-sm" id="filterType" style="width: 140px;">
                    <option value="">All Types</option>
                    <option value="Medical">Medical</option>
                    <option value="IT">IT</option>
                    <option value="Fixed">Fixed Asset</option>
                </select>
                <select class="form-select form-select-sm" id="filterStatus" style="width: 130px;">
                    <option value="">All Status</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="categoriesTable">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th class="text-center">Products</th>
                        <th>Status</th>
                        <th class="text-center no-export">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td>
                            <span class="badge me-2" style="background-color: <?= htmlspecialchars($cat['color']) ?>">
                                <i class="<?= htmlspecialchars($cat['icon']) ?>"></i>
                            </span>
                            <strong><?= htmlspecialchars($cat['name']) ?></strong>
                            <?php if ($cat['description']): ?>
                            <br><small class="text-muted ms-4"><?= htmlspecialchars($cat['description']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-azure-lt"><?= $cat['product_count'] ?></span>
                        </td>
                        <td>
                            <?php if ($cat['is_active']): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-warning">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-primary" onclick="editCategory(<?= htmlspecialchars(json_encode($cat)) ?>)" data-bs-toggle="modal" data-bs-target="#editCategoryModal" title="Edit">
                                    <i class="fa fa-edit"></i>
                                </button>
                                <?php if ($cat['product_count'] == 0): ?>
                                <button class="btn btn-danger btn-delete" data-id="<?= $cat['id'] ?>" data-name="<?= htmlspecialchars($cat['name']) ?>" title="Delete">
                                    <i class="fa fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                            No categories found. <a href="#" data-bs-toggle="modal" data-bs-target="#addCategoryModal">Add your first category</a>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Hidden Delete Form -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delete_id">
</form>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="addCategoryForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="Enter category name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Optional description"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Icon (FontAwesome)</label>
                            <input type="text" name="icon" class="form-control" value="fas fa-box" placeholder="fas fa-box">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Color</label>
                            <input type="color" name="color" class="form-control form-control-color w-100" value="#6c757d">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Add Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editCategoryForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Icon</label>
                            <input type="text" name="icon" id="edit_icon" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Color</label>
                            <input type="color" name="color" id="edit_color" class="form-control form-control-color w-100">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function initWhenReady() {
        if (typeof jQuery === 'undefined') {
            setTimeout(initWhenReady, 50);
            return;
        }
        
        $(document).ready(function() {
            // Show toast notifications
            <?php if ($success_message): ?>
            $.notify({
                icon: 'fas fa-check-circle',
                message: '<?= addslashes($success_message) ?>'
            }, {
                type: 'success',
                placement: { from: 'top', align: 'right' },
                delay: 4000,
                timer: 1000,
                animate: { enter: 'animated fadeInRight', exit: 'animated fadeOutRight' }
            });
            <?php endif; ?>
            
            <?php if ($error_message): ?>
            $.notify({
                icon: 'fas fa-exclamation-circle',
                message: '<?= addslashes($error_message) ?>'
            }, {
                type: 'danger',
                placement: { from: 'top', align: 'right' },
                delay: 5000,
                timer: 1000,
                animate: { enter: 'animated fadeInRight', exit: 'animated fadeOutRight' }
            });
            <?php endif; ?>

            // Initialize DataTable
            var table = $('#categoriesTable').DataTable({
                pageLength: <?= (int)getSetting('records_per_page', 25) ?>,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                order: [[0, 'asc']],
                columnDefs: [
                    { targets: 4, orderable: false }
                ],
                language: {
                    search: "",
                    searchPlaceholder: "Search categories...",
                    lengthMenu: "_MENU_ per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ categories",
                    infoEmpty: "No categories found",
                    infoFiltered: "(filtered from _MAX_ total)"
                }
            });

            // Filter by Type
            $('#filterType').on('change', function() {
                table.column(1).search($(this).val()).draw();
            });

            // Filter by Status
            $('#filterStatus').on('change', function() {
                table.column(3).search($(this).val()).draw();
            });

            // Delete button handler with SweetAlert
            $(document).on('click', '.btn-delete', function(e) {
                e.preventDefault();
                var id = $(this).data('id');
                var name = $(this).data('name');
                
                swal({
                    title: 'Are you sure?',
                    text: 'You are about to delete category "' + name + '". This cannot be undone!',
                    icon: 'warning',
                    buttons: {
                        cancel: {
                            text: 'Cancel',
                            value: null,
                            visible: true,
                            className: 'btn btn-secondary'
                        },
                        confirm: {
                            text: 'Yes, delete it!',
                            value: true,
                            visible: true,
                            className: 'btn btn-danger'
                        }
                    },
                    dangerMode: true
                }).then(function(willDelete) {
                    if (willDelete) {
                        document.getElementById('delete_id').value = id;
                        document.getElementById('deleteForm').submit();
                    }
                });
            });

            // Reset add form when modal opens
            $('#addCategoryModal').on('show.bs.modal', function() {
                $('#addCategoryForm')[0].reset();
            });
        });
    }
    initWhenReady();
});

// Edit category function
function editCategory(cat) {
    document.getElementById('edit_id').value = cat.id;
    document.getElementById('edit_name').value = cat.name;
    document.getElementById('edit_description').value = cat.description || '';
    document.getElementById('edit_icon').value = cat.icon || 'fas fa-box';
    document.getElementById('edit_color').value = cat.color || '#6c757d';
}
</script>

