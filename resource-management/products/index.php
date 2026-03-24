<?php
/**
 * Product Master Management
 * /resource-management/products/
 * Type determination is inherited from product_categories table
 */
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$pdo = getDatabaseConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
            $description = trim($_POST['description'] ?? '');
            $specifications = trim($_POST['specifications'] ?? '');
            $unit_id = !empty($_POST['unit_id']) ? (int)$_POST['unit_id'] : null;
            
            if (empty($name)) {
                throw new Exception("Product name is required.");
            }
            if (empty($category_id)) {
                throw new Exception("Category is required.");
            }
            
            // Get checkbox values
            $is_medical = isset($_POST['is_medical']) ? 1 : 0;
            $is_it = isset($_POST['is_it']) ? 1 : 0;
            $is_fixed_asset = isset($_POST['is_fixed_asset']) ? 1 : 0;
            $requires_amc = isset($_POST['requires_amc']) ? 1 : 0;
            $requires_warranty = isset($_POST['requires_warranty']) ? 1 : 0;
            $requires_calibration = isset($_POST['requires_calibration']) ? 1 : 0;
            $is_consumable = isset($_POST['is_consumable']) ? 1 : 0;
            $is_depreciable = isset($_POST['is_depreciable']) ? 1 : 0;
            
            // Insert product first
            $stmt = $pdo->prepare("INSERT INTO products (category_id, is_medical, is_it, is_fixed_asset, name, description, specifications, unit_id, requires_amc, requires_warranty, requires_calibration, is_consumable, is_depreciable, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$category_id, $is_medical, $is_it, $is_fixed_asset, $name, $description, $specifications, $unit_id, $requires_amc, $requires_warranty, $requires_calibration, $is_consumable, $is_depreciable, $_SESSION['user_id'] ?? null]);
            
            $_SESSION['success_message'] = "Product added successfully!";
            
        } elseif ($action === 'edit') {
            $id = (int)$_POST['id'];
            $name = trim($_POST['name'] ?? '');
            $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
            $description = trim($_POST['description'] ?? '');
            $specifications = trim($_POST['specifications'] ?? '');
            $unit_id = !empty($_POST['unit_id']) ? (int)$_POST['unit_id'] : null;
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($name)) {
                throw new Exception("Product name is required.");
            }
            if (empty($category_id)) {
                throw new Exception("Category is required.");
            }
            
            // Get checkbox values
            $is_medical = isset($_POST['is_medical']) ? 1 : 0;
            $is_it = isset($_POST['is_it']) ? 1 : 0;
            $is_fixed_asset = isset($_POST['is_fixed_asset']) ? 1 : 0;
            $requires_amc = isset($_POST['requires_amc']) ? 1 : 0;
            $requires_warranty = isset($_POST['requires_warranty']) ? 1 : 0;
            $requires_calibration = isset($_POST['requires_calibration']) ? 1 : 0;
            $is_consumable = isset($_POST['is_consumable']) ? 1 : 0;
            $is_depreciable = isset($_POST['is_depreciable']) ? 1 : 0;
            
            $stmt = $pdo->prepare("UPDATE products SET category_id = ?, is_medical = ?, is_it = ?, is_fixed_asset = ?, name = ?, description = ?, specifications = ?, unit_id = ?, is_active = ?, requires_amc = ?, requires_warranty = ?, requires_calibration = ?, is_consumable = ?, is_depreciable = ? WHERE id = ?");
            $stmt->execute([$category_id, $is_medical, $is_it, $is_fixed_asset, $name, $description, $specifications, $unit_id, $is_active, $requires_amc, $requires_warranty, $requires_calibration, $is_consumable, $is_depreciable, $id]);
            $_SESSION['success_message'] = "Product updated successfully!";
            
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM product_items WHERE product_id = ? AND deleted_at IS NULL");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Cannot delete product that has items.");
            }
            
            $stmt = $pdo->prepare("UPDATE products SET deleted_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success_message'] = "Product deleted successfully!";
        }
        
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        header('Location: index.php');
        exit;
    }
}

// Get filter values
$filter_search = trim($_GET['search'] ?? '');
$filter_category = $_GET['category'] ?? '';
$filter_type = $_GET['type'] ?? '';
$filter_status = $_GET['status'] ?? '';

// Build WHERE clause
$where = ["p.deleted_at IS NULL"];
$params = [];

if ($filter_search !== '') {
    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR pc.name LIKE ?)";
    $search_param = "%$filter_search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

if ($filter_category) {
    $where[] = "p.category_id = ?";
    $params[] = $filter_category;
}

if ($filter_type === 'medical') {
    $where[] = "p.is_medical = 1";
} elseif ($filter_type === 'it') {
    $where[] = "p.is_it = 1";
} elseif ($filter_type === 'fixed') {
    $where[] = "p.is_fixed_asset = 1";
}

if ($filter_status === 'active') {
    $where[] = "p.is_active = 1";
} elseif ($filter_status === 'inactive') {
    $where[] = "p.is_active = 0";
}

$where_sql = implode(' AND ', $where);

// Get products with filters
$stmt = $pdo->prepare("
    SELECT p.*, 
           pc.name as category_name, pc.icon as category_icon, pc.color as category_color,
           u.name as unit_name, u.abbreviation as unit_abbr,
           (SELECT COUNT(*) FROM product_items pi WHERE pi.product_id = p.id AND pi.deleted_at IS NULL) as item_count
    FROM products p
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    LEFT JOIN units u ON p.unit_id = u.id
    WHERE $where_sql
    ORDER BY p.name ASC
");
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get stats
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive,
        SUM(CASE WHEN is_medical = 1 THEN 1 ELSE 0 END) as medical,
        SUM(CASE WHEN is_it = 1 THEN 1 ELSE 0 END) as it_products,
        SUM(CASE WHEN is_fixed_asset = 1 THEN 1 ELSE 0 END) as fixed_assets
    FROM products
    WHERE deleted_at IS NULL
")->fetch(PDO::FETCH_ASSOC);

// Get categories for dropdown
$categories = $pdo->query("
    SELECT * FROM product_categories 
    WHERE deleted_at IS NULL AND is_active = 1
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

// Get units for dropdown
$units = $pdo->query("
    SELECT * FROM units 
    WHERE is_active = 1
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- Page Header -->
<div class="page-header">
    <h3 class="fw-bold mb-3">
        <i class="fas fa-boxes me-2 text-primary"></i>Product Master
    </h3>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-primary"><i class="fas fa-boxes"></i></div>
            <div class="split-content">
                <p class="stat-label">Total</p>
                <h4 class="stat-value"><?= number_format($stats['total'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-success"><i class="fas fa-check-circle"></i></div>
            <div class="split-content">
                <p class="stat-label">Active</p>
                <h4 class="stat-value"><?= number_format($stats['active'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-warning"><i class="fas fa-pause-circle"></i></div>
            <div class="split-content">
                <p class="stat-label">Inactive</p>
                <h4 class="stat-value"><?= number_format($stats['inactive'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-danger"><i class="fas fa-heartbeat"></i></div>
            <div class="split-content">
                <p class="stat-label">Medical</p>
                <h4 class="stat-value"><?= number_format($stats['medical'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-info"><i class="fas fa-laptop"></i></div>
            <div class="split-content">
                <p class="stat-label">IT</p>
                <h4 class="stat-value"><?= number_format($stats['it_products'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-secondary"><i class="fas fa-building"></i></div>
            <div class="split-content">
                <p class="stat-label">Fixed Assets</p>
                <h4 class="stat-value"><?= number_format($stats['fixed_assets'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Filters Card -->
<div class="card mb-4">
    <div class="card-header">
        <h4 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filters</h4>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($filter_search) ?>" placeholder="Product name, description...">
            </div>
            
            <div class="col-md-2">
                <label class="form-label">Category</label>
                <select id="filter_category" class="form-select select2-filter" name="category" data-placeholder="All Categories">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $filter_category == $cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">Type</label>
                <select id="filter_type" class="form-select select2-filter" name="type" data-placeholder="All Types">
                    <option value="">All Types</option>
                    <option value="medical" <?= $filter_type === 'medical' ? 'selected' : '' ?>>Medical</option>
                    <option value="it" <?= $filter_type === 'it' ? 'selected' : '' ?>>IT</option>
                    <option value="fixed" <?= $filter_type === 'fixed' ? 'selected' : '' ?>>Fixed Asset</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select id="filter_status" class="form-select select2-filter" name="status" data-placeholder="All Status">
                    <option value="">All Status</option>
                    <option value="active" <?= $filter_status === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $filter_status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search me-1"></i>Search
                </button>
                <a href="<?= url('resource-management/products/') ?>" class="btn btn-secondary">
                    <i class="fas fa-times me-1"></i>Reset
                </a>
                <button type="button" class="btn btn-success ms-auto" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="fas fa-plus me-1"></i>Add Product
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="card-title mb-0">
                <i class="fas fa-list me-2"></i>Products List
                <span class="badge bg-primary ms-2"><?= count($products) ?> records</span>
            </h4>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="productsTable" class="table table-striped table-hover" style="width:100%">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th class="text-center">Type</th>
                        <th class="text-center">Unit</th>
                        <th class="text-center">Settings</th>
                        <th class="text-center">Status</th>
                        <th class="text-center no-export">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($product['name']) ?></strong>
                            <?php if (!empty($product['description'])): ?>
                            <br><small class="text-muted"><?= htmlspecialchars(substr($product['description'], 0, 50)) ?><?= strlen($product['description']) > 50 ? '...' : '' ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($product['category_name']): ?>
                            <span class="badge me-1" style="background-color: <?= htmlspecialchars($product['category_color'] ?? '#6c757d') ?>">
                                <i class="<?= htmlspecialchars($product['category_icon'] ?? 'fas fa-box') ?>"></i>
                            </span>
                            <?= htmlspecialchars($product['category_name']) ?>
                            <?php else: ?>
                            <span class="text-muted">Uncategorized</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($product['is_medical']): ?>
                            <span class="badge bg-danger me-1" title="Medical"><i class="fas fa-heartbeat"></i></span>
                            <?php endif; ?>
                            <?php if ($product['is_it']): ?>
                            <span class="badge bg-info me-1" title="IT"><i class="fas fa-laptop"></i></span>
                            <?php endif; ?>
                            <?php if ($product['is_fixed_asset']): ?>
                            <span class="badge bg-secondary" title="Fixed Asset"><i class="fas fa-building"></i></span>
                            <?php endif; ?>
                            <?php if (!$product['is_medical'] && !$product['is_it'] && !$product['is_fixed_asset']): ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if (!empty($product['unit_abbr'])): ?>
                            <span class="badge bg-light text-dark" title="<?= htmlspecialchars($product['unit_name']) ?>"><?= htmlspecialchars($product['unit_abbr']) ?></span>
                            <?php elseif (!empty($product['unit'])): ?>
                            <span class="badge bg-light text-dark"><?= htmlspecialchars($product['unit']) ?></span>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($product['requires_amc']): ?><span class="badge bg-info me-1" title="Requires AMC"><i class="fas fa-file-contract"></i></span><?php endif; ?>
                            <?php if ($product['requires_warranty']): ?><span class="badge bg-success me-1" title="Requires Warranty"><i class="fas fa-shield-alt"></i></span><?php endif; ?>
                            <?php if ($product['requires_calibration']): ?><span class="badge bg-warning me-1" title="Requires Calibration"><i class="fas fa-sliders-h"></i></span><?php endif; ?>
                            <?php if ($product['is_consumable']): ?><span class="badge bg-secondary me-1" title="Consumable"><i class="fas fa-recycle"></i></span><?php endif; ?>
                            <?php if ($product['is_depreciable']): ?><span class="badge bg-danger" title="Depreciable"><i class="fas fa-chart-line"></i></span><?php endif; ?>
                            <?php if (!$product['requires_amc'] && !$product['requires_warranty'] && !$product['requires_calibration'] && !$product['is_consumable'] && !$product['is_depreciable']): ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($product['is_active']): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-warning">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-primary" onclick='editProduct(<?= json_encode($product) ?>)' title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($product['item_count'] == 0): ?>
                                <button type="button" class="btn btn-danger btn-delete" data-id="<?= $product['id'] ?>" data-name="<?= htmlspecialchars($product['name']) ?>" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                            No products found. <a href="#" data-bs-toggle="modal" data-bs-target="#addProductModal">Add your first product</a>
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

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="Enter product name">
                    </div>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" id="add_category_id" class="form-select select2-modal" required data-placeholder="Search category...">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" data-icon="<?= htmlspecialchars($cat['icon'] ?? 'fas fa-box') ?>" data-color="<?= htmlspecialchars($cat['color'] ?? '#6c757d') ?>">
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Unit</label>
                            <select name="unit_id" id="add_unit_id" class="form-select select2-modal" data-placeholder="Select unit...">
                                <option value="">Select Unit</option>
                                <?php foreach ($units as $unit): ?>
                                <option value="<?= $unit['id'] ?>">
                                    <?= htmlspecialchars($unit['name']) ?> (<?= htmlspecialchars($unit['abbreviation']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Product Type -->
                    <div class="card bg-light mb-3">
                        <div class="card-header py-2">
                            <strong><i class="fas fa-tags me-2"></i>Product Type</strong>
                        </div>
                        <div class="card-body py-2">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_medical" id="add_is_medical" value="1">
                                        <label class="form-check-label" for="add_is_medical"><i class="fas fa-heartbeat me-1 text-danger"></i>Medical</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_it" id="add_is_it" value="1">
                                        <label class="form-check-label" for="add_is_it"><i class="fas fa-laptop me-1 text-info"></i>IT</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_fixed_asset" id="add_is_fixed_asset" value="1" checked>
                                        <label class="form-check-label" for="add_is_fixed_asset"><i class="fas fa-building me-1 text-secondary"></i>Fixed Asset</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Product description..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Specifications</label>
                        <textarea name="specifications" class="form-control" rows="2" placeholder="Technical specifications..."></textarea>
                    </div>
                    
                    <!-- Product Settings -->
                    <div class="card bg-light mb-3">
                        <div class="card-header py-2">
                            <strong><i class="fas fa-cog me-2"></i>Product Settings</strong>
                        </div>
                        <div class="card-body py-2">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="requires_amc" id="add_requires_amc" value="1">
                                        <label class="form-check-label" for="add_requires_amc"><i class="fas fa-file-contract me-1 text-info"></i>Requires AMC</label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="requires_warranty" id="add_requires_warranty" value="1">
                                        <label class="form-check-label" for="add_requires_warranty"><i class="fas fa-shield-alt me-1 text-success"></i>Requires Warranty</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="requires_calibration" id="add_requires_calibration" value="1">
                                        <label class="form-check-label" for="add_requires_calibration"><i class="fas fa-sliders-h me-1 text-warning"></i>Requires Calibration</label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="is_depreciable" id="add_is_depreciable" value="1">
                                        <label class="form-check-label" for="add_is_depreciable"><i class="fas fa-chart-line me-1 text-danger"></i>Depreciable</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="is_consumable" id="add_is_consumable" value="1">
                                        <label class="form-check-label" for="add_is_consumable"><i class="fas fa-recycle me-1 text-secondary"></i>Is Consumable</label>
                                    </div>
                                </div>
                            </div>
                        </div>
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

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required placeholder="Enter product name">
                    </div>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" id="edit_category_id" class="form-select select2-modal" required data-placeholder="Search category...">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>">
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Unit</label>
                            <select name="unit_id" id="edit_unit_id" class="form-select select2-modal" data-placeholder="Select unit...">
                                <option value="">Select Unit</option>
                                <?php foreach ($units as $unit): ?>
                                <option value="<?= $unit['id'] ?>">
                                    <?= htmlspecialchars($unit['name']) ?> (<?= htmlspecialchars($unit['abbreviation']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Product Type -->
                    <div class="card bg-light mb-3">
                        <div class="card-header py-2">
                            <strong><i class="fas fa-tags me-2"></i>Product Type</strong>
                        </div>
                        <div class="card-body py-2">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_medical" id="edit_is_medical" value="1">
                                        <label class="form-check-label" for="edit_is_medical"><i class="fas fa-heartbeat me-1 text-danger"></i>Medical</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_it" id="edit_is_it" value="1">
                                        <label class="form-check-label" for="edit_is_it"><i class="fas fa-laptop me-1 text-info"></i>IT</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_fixed_asset" id="edit_is_fixed_asset" value="1">
                                        <label class="form-check-label" for="edit_is_fixed_asset"><i class="fas fa-building me-1 text-secondary"></i>Fixed Asset</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2" placeholder="Product description..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Specifications</label>
                        <textarea name="specifications" id="edit_specifications" class="form-control" rows="2" placeholder="Technical specifications..."></textarea>
                    </div>
                    
                    <!-- Product Settings -->
                    <div class="card bg-light mb-3">
                        <div class="card-header py-2">
                            <strong><i class="fas fa-cog me-2"></i>Product Settings</strong>
                        </div>
                        <div class="card-body py-2">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="requires_amc" id="edit_requires_amc" value="1">
                                        <label class="form-check-label" for="edit_requires_amc"><i class="fas fa-file-contract me-1 text-info"></i>Requires AMC</label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="requires_warranty" id="edit_requires_warranty" value="1">
                                        <label class="form-check-label" for="edit_requires_warranty"><i class="fas fa-shield-alt me-1 text-success"></i>Requires Warranty</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="requires_calibration" id="edit_requires_calibration" value="1">
                                        <label class="form-check-label" for="edit_requires_calibration"><i class="fas fa-sliders-h me-1 text-warning"></i>Requires Calibration</label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="is_depreciable" id="edit_is_depreciable" value="1">
                                        <label class="form-check-label" for="edit_is_depreciable"><i class="fas fa-chart-line me-1 text-danger"></i>Depreciable</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="is_consumable" id="edit_is_consumable" value="1">
                                        <label class="form-check-label" for="edit_is_consumable"><i class="fas fa-recycle me-1 text-secondary"></i>Is Consumable</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="edit_is_active" value="1">
                        <label class="form-check-label" for="edit_is_active"><strong>Active</strong></label>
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

<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
// Edit product function
function editProduct(product) {
    document.getElementById('edit_id').value = product.id;
    document.getElementById('edit_name').value = product.name;
    document.getElementById('edit_description').value = product.description || '';
    document.getElementById('edit_specifications').value = product.specifications || '';
    document.getElementById('edit_is_active').checked = product.is_active == 1;
    
    // Set checkbox values
    document.getElementById('edit_is_medical').checked = product.is_medical == 1;
    document.getElementById('edit_is_it').checked = product.is_it == 1;
    document.getElementById('edit_is_fixed_asset').checked = product.is_fixed_asset == 1;
    document.getElementById('edit_requires_amc').checked = product.requires_amc == 1;
    document.getElementById('edit_requires_warranty').checked = product.requires_warranty == 1;
    document.getElementById('edit_requires_calibration').checked = product.requires_calibration == 1;
    document.getElementById('edit_is_consumable').checked = product.is_consumable == 1;
    document.getElementById('edit_is_depreciable').checked = product.is_depreciable == 1;
    
    // Set category with Select2
    $('#edit_category_id').val(product.category_id || '').trigger('change');
    
    // Set unit with Select2
    $('#edit_unit_id').val(product.unit_id || '').trigger('change');
    
    new bootstrap.Modal(document.getElementById('editProductModal')).show();
}

function initWhenReady() {
    if (typeof $ === 'undefined' || typeof $.fn.DataTable === 'undefined' || typeof $.fn.select2 === 'undefined') {
        setTimeout(initWhenReady, 50);
        return;
    }
    
    // Show toast notifications
    <?php if ($success_message): ?>
    $.notify({
        icon: 'fas fa-check-circle',
        message: '<?= addslashes($success_message) ?>'
    }, {
        type: 'success',
        placement: { from: 'top', align: 'right' },
        delay: 3000
    });
    <?php endif; ?>
    
    <?php if ($error_message): ?>
    $.notify({
        icon: 'fas fa-exclamation-circle',
        message: '<?= addslashes($error_message) ?>'
    }, {
        type: 'danger',
        placement: { from: 'top', align: 'right' },
        delay: 5000
    });
    <?php endif; ?>
    
    // Initialize Select2 for filter dropdowns
    $('.select2-filter').select2({
        theme: 'bootstrap-5',
        allowClear: true,
        width: '100%'
    });
    
    // Initialize DataTable
    var table = $('#productsTable').DataTable({
        pageLength: 25,
        order: [[0, 'asc']],
        language: {
            search: "",
            searchPlaceholder: "Quick search..."
        },
        dom: '<"row"<"col-md-6"l><"col-md-6"f>>rtip',
        columnDefs: [
            { targets: 'no-export', orderable: false }
        ]
    });
    
    // Initialize Select2 for modals
    function initSelect2InModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.addEventListener('shown.bs.modal', function() {
            $(this).find('.select2-modal').each(function() {
                $(this).select2({
                    theme: 'bootstrap-5',
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $(modal)
                });
            });
        });
        modal.addEventListener('hidden.bs.modal', function() {
            $(this).find('.select2-modal').each(function() {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2('destroy');
                }
            });
        });
    }
    
    initSelect2InModal('addProductModal');
    initSelect2InModal('editProductModal');
    
    // Delete button with SweetAlert
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.name;
            
            swal({
                title: 'Delete Product?',
                text: 'Are you sure you want to delete "' + name + '"?',
                icon: 'warning',
                buttons: {
                    cancel: {
                        text: 'Cancel',
                        visible: true,
                        className: 'btn btn-secondary'
                    },
                    confirm: {
                        text: 'Delete',
                        className: 'btn btn-danger'
                    }
                },
                dangerMode: true
            }).then((willDelete) => {
                if (willDelete) {
                    document.getElementById('delete_id').value = id;
                    document.getElementById('deleteForm').submit();
                }
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', initWhenReady);
</script>
