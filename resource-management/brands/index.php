<?php
/**
 * Product Brands Management
 * /resource-management/brands/
 */
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$pdo = getDatabaseConnection();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $manufacturer_id = !empty($_POST['manufacturer_id']) ? (int)$_POST['manufacturer_id'] : null;
        $website = trim($_POST['website'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($name)) {
            $error = "Brand name is required.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO product_brands (name, manufacturer_id, website, country, description, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $manufacturer_id, $website, $country, $description, $_SESSION['user_id'] ?? null]);
                $message = "Brand added successfully.";
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "A brand with this name already exists.";
                } else {
                    $error = "Error adding brand: " . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name'] ?? '');
        $manufacturer_id = !empty($_POST['manufacturer_id']) ? (int)$_POST['manufacturer_id'] : null;
        $website = trim($_POST['website'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($name)) {
            $error = "Brand name is required.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE product_brands SET name = ?, manufacturer_id = ?, website = ?, country = ?, description = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$name, $manufacturer_id, $website, $country, $description, $is_active, $id]);
                $message = "Brand updated successfully.";
            } catch (PDOException $e) {
                $error = "Error updating brand: " . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE brand_id = ? AND deleted_at IS NULL");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $error = "Cannot delete brand that is in use.";
        } else {
            $stmt = $pdo->prepare("UPDATE product_brands SET deleted_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Brand deleted successfully.";
        }
    }
}

// Fetch brands with manufacturer info
$stmt = $pdo->query("
    SELECT 
        pb.*,
        c.name as manufacturer_name,
        (SELECT COUNT(*) FROM products p WHERE p.brand_id = pb.id AND p.deleted_at IS NULL) as product_count
    FROM product_brands pb
    LEFT JOIN companies c ON pb.manufacturer_id = c.id
    WHERE pb.deleted_at IS NULL
    ORDER BY pb.name
");
$brands = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch manufacturers (companies with type manufacturer or supplier)
$stmt = $pdo->query("
    SELECT id, name, type 
    FROM companies 
    WHERE type IN ('manufacturer', 'supplier', 'vendor') 
    AND deleted_at IS NULL 
    AND status = 'active'
    ORDER BY name
");
$manufacturers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Page Header -->
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h2 class="page-title">
                <i class="fas fa-copyright me-2"></i>Product Brands
            </h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('admin/dashboard.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= url('resource-management/') ?>">Resource Management</a></li>
                <li class="breadcrumb-item active">Brands</li>
            </ol>
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBrandModal">
                <i class="fas fa-plus me-1"></i> Add Brand
            </button>
        </div>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Brands Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="card-title mb-0">All Brands</h4>
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <select class="form-select form-select-sm" id="filterStatus" style="width: 120px;">
                    <option value="">All Status</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="brandsTable">
                <thead>
                    <tr>
                        <th>Brand Name</th>
                        <th>Manufacturer</th>
                        <th>Country</th>
                        <th>Website</th>
                        <th class="text-center">Products</th>
                        <th>Status</th>
                        <th class="text-center no-export">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($brands as $brand): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($brand['name']) ?></strong>
                            <?php if ($brand['description']): ?>
                            <br><small class="text-muted"><?= htmlspecialchars($brand['description']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($brand['manufacturer_name']): ?>
                                <span class="badge bg-info-lt"><?= htmlspecialchars($brand['manufacturer_name']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $brand['country'] ? htmlspecialchars($brand['country']) : '<span class="text-muted">—</span>' ?></td>
                        <td>
                            <?php if ($brand['website']): ?>
                                <a href="<?= htmlspecialchars($brand['website']) ?>" target="_blank" class="text-decoration-none">
                                    <i class="fas fa-external-link-alt me-1"></i>Visit
                                </a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-azure-lt"><?= $brand['product_count'] ?></span>
                        </td>
                        <td>
                            <?php if ($brand['is_active']): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-warning">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-primary" 
                                        onclick="editBrand(<?= htmlspecialchars(json_encode($brand)) ?>)" 
                                        data-bs-toggle="modal" data-bs-target="#editBrandModal"
                                        title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($brand['product_count'] == 0): ?>
                                <button type="button" class="btn btn-outline-danger"
                                        onclick="deleteBrand(<?= $brand['id'] ?>, '<?= htmlspecialchars($brand['name'], ENT_QUOTES) ?>')" 
                                        data-bs-toggle="modal" data-bs-target="#deleteBrandModal"
                                        title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($brands)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                            No brands found. <a href="#" data-bs-toggle="modal" data-bs-target="#addBrandModal">Add your first brand</a>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Brand Modal -->
<div class="modal fade" id="addBrandModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Brand</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Brand Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Manufacturer/Supplier</label>
                        <select name="manufacturer_id" id="add_manufacturer_id" class="form-select">
                            <option value="">— Select Manufacturer —</option>
                            <?php foreach ($manufacturers as $mfr): ?>
                            <option value="<?= $mfr['id'] ?>"><?= htmlspecialchars($mfr['name']) ?> (<?= ucfirst($mfr['type']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Country</label>
                            <input type="text" name="country" class="form-control" placeholder="USA, Japan, Germany...">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Website</label>
                            <input type="url" name="website" class="form-control" placeholder="https://...">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Brand Modal -->
<div class="modal fade" id="editBrandModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Brand</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Brand Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Manufacturer/Supplier</label>
                        <select name="manufacturer_id" id="edit_manufacturer_id" class="form-select">
                            <option value="">— Select Manufacturer —</option>
                            <?php foreach ($manufacturers as $mfr): ?>
                            <option value="<?= $mfr['id'] ?>"><?= htmlspecialchars($mfr['name']) ?> (<?= ucfirst($mfr['type']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Country</label>
                            <input type="text" name="country" id="edit_country" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Website</label>
                            <input type="url" name="website" id="edit_website" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="edit_is_active" value="1" checked>
                            <label class="form-check-label" for="edit_is_active">Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteBrandModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-status bg-danger"></div>
                <div class="modal-body text-center py-4">
                    <i class="fas fa-exclamation-triangle text-danger fa-3x mb-3"></i>
                    <h3>Delete Brand?</h3>
                    <p class="text-muted">Are you sure you want to delete <strong id="delete_name"></strong>?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary w-100" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger w-100"><i class="fas fa-trash me-1"></i>Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Initialize DataTable
var table = $('#brandsTable').DataTable({
    pageLength: 25,
    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
    order: [[0, 'asc']],
    columnDefs: [
        { targets: 6, orderable: false, className: 'no-export' }
    ],
    language: {
        search: "",
        searchPlaceholder: "Search brands...",
        lengthMenu: "_MENU_ per page"
    }
});

// Filter by Status
$('#filterStatus').on('change', function() {
    var val = $(this).val();
    table.column(5).search(val).draw();
});

// Initialize Select2 for Add Modal
$('#addBrandModal').on('shown.bs.modal', function() {
    var $modal = $(this);
    $modal.removeAttr('tabindex');
    
    if ($('#add_manufacturer_id').hasClass('select2-hidden-accessible')) {
        $('#add_manufacturer_id').select2('destroy');
    }
    $('#add_manufacturer_id').select2({
        theme: 'bootstrap-5',
        placeholder: 'Select manufacturer...',
        allowClear: true,
        dropdownParent: $modal.find('.modal-body'),
        width: '100%'
    });
});

// Initialize Select2 for Edit Modal
$('#editBrandModal').on('shown.bs.modal', function() {
    var $modal = $(this);
    $modal.removeAttr('tabindex');
    
    if ($('#edit_manufacturer_id').hasClass('select2-hidden-accessible')) {
        $('#edit_manufacturer_id').select2('destroy');
    }
    $('#edit_manufacturer_id').select2({
        theme: 'bootstrap-5',
        placeholder: 'Select manufacturer...',
        allowClear: true,
        dropdownParent: $modal.find('.modal-body'),
        width: '100%'
    });
});

// Edit brand function
function editBrand(brand) {
    document.getElementById('edit_id').value = brand.id;
    document.getElementById('edit_name').value = brand.name;
    document.getElementById('edit_country').value = brand.country || '';
    document.getElementById('edit_website').value = brand.website || '';
    document.getElementById('edit_description').value = brand.description || '';
    document.getElementById('edit_is_active').checked = brand.is_active == 1;
    
    setTimeout(function() {
        $('#edit_manufacturer_id').val(brand.manufacturer_id || '').trigger('change');
    }, 100);
}

// Delete brand function
function deleteBrand(id, name) {
    document.getElementById('delete_id').value = id;
    document.getElementById('delete_name').textContent = name;
}
</script>
