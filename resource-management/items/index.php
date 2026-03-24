<?php
/**
 * Asset Items Management  
 * /resource-management/items/
 * Individual asset instances
 */
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$pdo = getDatabaseConnection();
$message = '';
$error = '';

// Get system settings
$settings_stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name', 'asset_prefix', 'currency_symbol')");
$system_settings = [];
while ($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
    $system_settings[$row['setting_key']] = $row['setting_value'];
}
$asset_prefix = rtrim($system_settings['asset_prefix'] ?? 'AST-', '-');
$currency = $system_settings['currency_symbol'] ?? 'Rs.';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        try {
            $product_id = (int)$_POST['product_id'];
            $serial_number = trim($_POST['serial_number'] ?? '');
            $brand_id = !empty($_POST['brand_id']) ? (int)$_POST['brand_id'] : null;
            $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
            $purchase_date = !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : null;
            $purchase_price = !empty($_POST['purchase_price']) ? (float)$_POST['purchase_price'] : null;
            $invoice_number = trim($_POST['invoice_number'] ?? '');
            $warranty_end_date = !empty($_POST['warranty_end_date']) ? $_POST['warranty_end_date'] : null;
            $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
            $location_details = trim($_POST['location_details'] ?? '');
            $status = $_POST['status'] ?? 'in_stock';
            $is_critical = isset($_POST['is_critical']) ? 1 : 0;
            
            // Get product info
            $stmt = $pdo->prepare("SELECT name, brand_id FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$product) {
                throw new Exception('Product not found');
            }
            
            // Generate item code using asset prefix
            $prefix_len = strlen($asset_prefix) + 1;
            $stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(item_code, ?) AS UNSIGNED)) as max_num FROM product_items WHERE item_code LIKE ?");
            $stmt->execute([$prefix_len + 1, $asset_prefix . '-%']);
            $max_num = $stmt->fetchColumn() ?: 0;
            $item_code = $asset_prefix . '-' . str_pad($max_num + 1, 6, '0', STR_PAD_LEFT);
            
            $stmt = $pdo->prepare("
                INSERT INTO product_items 
                (item_code, product_id, brand_id, supplier_id, name, serial_number, purchase_date, purchase_price, invoice_number, warranty_end_date, department_id, location_details, status, is_critical, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $item_code, $product_id, $brand_id, $supplier_id, $product['name'], 
                $serial_number, $purchase_date, $purchase_price, $invoice_number, 
                $warranty_end_date, $department_id, $location_details, $status, $is_critical,
                $_SESSION['user_id'] ?? null
            ]);
            
            $message = "Asset added successfully. Code: $item_code";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
    
    if ($action === 'edit') {
        try {
            $item_id = (int)$_POST['item_id'];
            $product_id = (int)$_POST['product_id'];
            $serial_number = trim($_POST['serial_number'] ?? '');
            $brand_id = !empty($_POST['brand_id']) ? (int)$_POST['brand_id'] : null;
            $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
            $purchase_date = !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : null;
            $purchase_price = !empty($_POST['purchase_price']) ? (float)$_POST['purchase_price'] : null;
            $invoice_number = trim($_POST['invoice_number'] ?? '');
            $warranty_end_date = !empty($_POST['warranty_end_date']) ? $_POST['warranty_end_date'] : null;
            $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
            $location_details = trim($_POST['location_details'] ?? '');
            $status = $_POST['status'] ?? 'in_stock';
            $is_critical = isset($_POST['is_critical']) ? 1 : 0;
            
            // Get product info for name
            $stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $stmt = $pdo->prepare("
                UPDATE product_items SET
                    product_id = ?, brand_id = ?, supplier_id = ?, name = ?,
                    serial_number = ?, purchase_date = ?, purchase_price = ?,
                    invoice_number = ?, warranty_end_date = ?, department_id = ?,
                    location_details = ?, status = ?, is_critical = ?,
                    updated_at = NOW()
                WHERE id = ? AND deleted_at IS NULL
            ");
            $stmt->execute([
                $product_id, $brand_id, $supplier_id, $product['name'] ?? '',
                $serial_number, $purchase_date, $purchase_price,
                $invoice_number, $warranty_end_date, $department_id,
                $location_details, $status, $is_critical,
                $item_id
            ]);
            
            $message = "Asset updated successfully.";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Get statistics
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'in_stock' THEN 1 ELSE 0 END) as in_stock,
        SUM(CASE WHEN status = 'deployed' THEN 1 ELSE 0 END) as deployed,
        SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
        SUM(CASE WHEN status = 'repair' THEN 1 ELSE 0 END) as repair,
        SUM(CASE WHEN status = 'disposed' THEN 1 ELSE 0 END) as disposed,
        SUM(COALESCE(purchase_price, 0)) as total_value
    FROM product_items WHERE deleted_at IS NULL
")->fetch(PDO::FETCH_ASSOC);

// Get category breakdown
$category_stats = $pdo->query("
    SELECT pc.id, pc.name, pc.icon, pc.color, COUNT(pi.id) as item_count
    FROM product_categories pc
    LEFT JOIN products p ON p.category_id = pc.id AND p.deleted_at IS NULL
    LEFT JOIN product_items pi ON pi.product_id = p.id AND pi.deleted_at IS NULL
    WHERE pc.deleted_at IS NULL
    GROUP BY pc.id, pc.name, pc.icon, pc.color
    HAVING item_count > 0
    ORDER BY item_count DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch items with product and location info
$filter_category = $_GET['category'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_department = $_GET['department'] ?? '';
$filter_brand = $_GET['brand'] ?? '';
$filter_supplier = $_GET['supplier'] ?? '';
$filter_critical = $_GET['critical'] ?? '';
$search = $_GET['search'] ?? '';

$where = ["pi.deleted_at IS NULL"];
$params = [];

if ($filter_category) {
    $where[] = "p.category_id = ?";
    $params[] = $filter_category;
}

if ($filter_status) {
    $where[] = "pi.status = ?";
    $params[] = $filter_status;
}

if ($filter_department) {
    $where[] = "pi.department_id = ?";
    $params[] = $filter_department;
}

if ($filter_brand) {
    $where[] = "(pi.brand_id = ? OR p.brand_id = ?)";
    $params[] = $filter_brand;
    $params[] = $filter_brand;
}

if ($filter_supplier) {
    $where[] = "pi.supplier_id = ?";
    $params[] = $filter_supplier;
}

if ($filter_critical !== '') {
    $where[] = "pi.is_critical = ?";
    $params[] = $filter_critical;
}

if ($search) {
    $where[] = "(pi.item_code LIKE ? OR pi.serial_number LIKE ? OR p.name LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

$where_sql = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT pi.*,
           p.name as product_name, p.model as product_model,
           pc.name as category_name, pc.icon as category_icon, pc.color as category_color,
           COALESCE(pb.name, pb2.name) as brand_name,
           s.name as supplier_name,
           d.name as department_name, d.short_name as department_short
    FROM product_items pi
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    LEFT JOIN product_brands pb ON pi.brand_id = pb.id
    LEFT JOIN product_brands pb2 ON p.brand_id = pb2.id
    LEFT JOIN companies s ON pi.supplier_id = s.id
    LEFT JOIN departments d ON pi.department_id = d.id
    WHERE $where_sql
    ORDER BY pi.created_at DESC
");
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch data for dropdowns
$products = $pdo->query("
    SELECT p.id, p.name, pc.name as category_name, pb.name as brand_name
    FROM products p
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    LEFT JOIN product_brands pb ON p.brand_id = pb.id
    WHERE p.deleted_at IS NULL AND p.is_active = 1
    ORDER BY p.name
")->fetchAll(PDO::FETCH_ASSOC);

$categories = $pdo->query("SELECT id, name, icon, color FROM product_categories WHERE deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$brands = $pdo->query("SELECT id, name FROM product_brands WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$suppliers = $pdo->query("SELECT id, name FROM companies WHERE type = 'supplier' AND deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$departments = $pdo->query("SELECT id, name FROM departments WHERE type = 'department' AND deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Page Header -->
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h2 class="page-title">
                <i class="fas fa-boxes me-2"></i>Asset Management
            </h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('admin/dashboard.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= url('resource-management/') ?>">Resource Management</a></li>
                <li class="breadcrumb-item active">Assets</li>
            </ol>
        </div>
        <div class="col-auto">
            <div class="btn-group">
                <a href="<?= url('resource-management/items/scan/') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-qrcode me-1"></i> Scan
                </a>
                <a href="<?= url('resource-management/items/export.php') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-download me-1"></i> Export
                </a>
                <a href="<?= url('resource-management/products/') ?>" class="btn btn-outline-primary">
                    <i class="fas fa-cube me-1"></i> Products
                </a>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                    <i class="fas fa-plus me-1"></i> Add Asset
                </button>
            </div>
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
        <div class="stat-card-split" style="cursor:pointer" onclick="filterByStatus('in_stock')">
            <div class="split-icon bg-info"><i class="fas fa-warehouse"></i></div>
            <div class="split-content">
                <p class="stat-label">In Stock</p>
                <h4 class="stat-value"><?= number_format($stats['in_stock'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split" style="cursor:pointer" onclick="filterByStatus('deployed')">
            <div class="split-icon bg-success"><i class="fas fa-check-circle"></i></div>
            <div class="split-content">
                <p class="stat-label">Deployed</p>
                <h4 class="stat-value"><?= number_format($stats['deployed'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split" style="cursor:pointer" onclick="filterByStatus('maintenance')">
            <div class="split-icon bg-warning"><i class="fas fa-tools"></i></div>
            <div class="split-content">
                <p class="stat-label">Maintenance</p>
                <h4 class="stat-value"><?= number_format(($stats['maintenance'] ?? 0) + ($stats['repair'] ?? 0)) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split" style="cursor:pointer" onclick="filterByStatus('disposed')">
            <div class="split-icon bg-secondary"><i class="fas fa-trash-alt"></i></div>
            <div class="split-content">
                <p class="stat-label">Disposed</p>
                <h4 class="stat-value"><?= number_format($stats['disposed'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-success"><i class="fas fa-rupee-sign"></i></div>
            <div class="split-content">
                <p class="stat-label">Total Value</p>
                <h4 class="stat-value"><?= $currency ?><?= number_format($stats['total_value'] ?? 0, 0) ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Category Quick Filters -->
<?php if (!empty($category_stats)): ?>
<div class="row g-2 mb-4">
    <?php foreach ($category_stats as $cat): ?>
    <div class="col-auto">
        <a href="?category=<?= $cat['id'] ?>" class="btn btn-sm <?= $filter_category == $cat['id'] ? 'btn-primary' : 'btn-outline-secondary' ?>">
            <i class="<?= htmlspecialchars($cat['icon'] ?? 'fas fa-box') ?> me-1"></i>
            <?= htmlspecialchars($cat['name']) ?>
            <span class="badge bg-white text-dark ms-1"><?= $cat['item_count'] ?></span>
        </a>
    </div>
    <?php endforeach; ?>
    <?php if ($filter_category): ?>
    <div class="col-auto">
        <a href="?" class="btn btn-sm btn-outline-danger">
            <i class="fas fa-times me-1"></i>Clear Filter
        </a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Assets Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="card-title mb-0">
                <i class="fas fa-list me-2"></i>Assets 
                <span class="badge bg-primary"><?= count($items) ?></span>
            </h4>
            <div class="d-flex gap-2 align-items-center">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#filterPanel">
                    <i class="fas fa-filter me-1"></i>Filters
                    <?php 
                    $active_filters = array_filter([$filter_status, $filter_category, $filter_department, $filter_brand, $filter_supplier, $filter_critical !== '' ? '1' : '', $search]);
                    if (count($active_filters)): ?>
                    <span class="badge bg-danger"><?= count($active_filters) ?></span>
                    <?php endif; ?>
                </button>
                <?php if (count($active_filters)): ?>
                <a href="?" class="btn btn-sm btn-outline-danger" title="Clear All Filters">
                    <i class="fas fa-times"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Filter Panel -->
        <div class="collapse <?= count($active_filters) ? 'show' : '' ?> mt-3" id="filterPanel">
            <form method="GET" id="filterForm">
                <div class="row g-2">
                    <div class="col-md-2">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Asset Code / Serial..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select form-select-sm" id="filterStatus">
                            <option value="">All Status</option>
                            <option value="in_stock" <?= $filter_status == 'in_stock' ? 'selected' : '' ?>>In Stock</option>
                            <option value="deployed" <?= $filter_status == 'deployed' ? 'selected' : '' ?>>Deployed</option>
                            <option value="maintenance" <?= $filter_status == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                            <option value="repair" <?= $filter_status == 'repair' ? 'selected' : '' ?>>Repair</option>
                            <option value="disposed" <?= $filter_status == 'disposed' ? 'selected' : '' ?>>Disposed</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="category" class="form-select form-select-sm" id="filterCategory">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $filter_category == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="department" class="form-select form-select-sm" id="filterDepartment">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['id'] ?>" <?= $filter_department == $dept['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dept['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="brand" class="form-select form-select-sm" id="filterBrand">
                            <option value="">All Brands</option>
                            <?php foreach ($brands as $brand): ?>
                            <option value="<?= $brand['id'] ?>" <?= $filter_brand == $brand['id'] ? 'selected' : '' ?>><?= htmlspecialchars($brand['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="supplier" class="form-select form-select-sm" id="filterSupplier">
                            <option value="">All Suppliers</option>
                            <?php foreach ($suppliers as $sup): ?>
                            <option value="<?= $sup['id'] ?>" <?= $filter_supplier == $sup['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sup['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mt-1">
                    <div class="col-md-2">
                        <select name="critical" class="form-select form-select-sm" id="filterCritical">
                            <option value="">All Assets</option>
                            <option value="1" <?= $filter_critical === '1' ? 'selected' : '' ?>>Critical Only</option>
                            <option value="0" <?= $filter_critical === '0' ? 'selected' : '' ?>>Non-Critical Only</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="fas fa-search me-1"></i>Apply
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="itemsTable">
                <thead>
                    <tr>
                        <th>Asset Code</th>
                        <th>Asset Name</th>
                        <th>Category</th>
                        <th>Department</th>
                        <th>Purchase</th>
                        <th>Status</th>
                        <th class="text-center no-export">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <code class="fs-6 fw-bold"><?= htmlspecialchars($item['item_code']) ?></code>
                            <?php if ($item['serial_number']): ?>
                            <br><small class="text-muted">SN: <?= htmlspecialchars($item['serial_number']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($item['product_name'] ?: $item['name']) ?></strong>
                            <?php if ($item['brand_name'] || $item['product_model']): ?>
                            <br><small class="text-muted">
                                <?= $item['brand_name'] ? htmlspecialchars($item['brand_name']) : '' ?>
                                <?= $item['product_model'] ? ' ' . htmlspecialchars($item['product_model']) : '' ?>
                            </small>
                            <?php endif; ?>

                        </td>
                        <td>
                            <?php if ($item['category_name']): ?>
                            <span class="badge" style="background-color: <?= htmlspecialchars($item['category_color'] ?? '#6c757d') ?>">
                                <i class="<?= htmlspecialchars($item['category_icon'] ?? 'fas fa-box') ?> me-1"></i>
                                <?= htmlspecialchars($item['category_name']) ?>
                            </span>
                            <?php else: ?>
                            <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item['department_name']): ?>
                            <span class="badge bg-secondary-lt text-dark">
                                <?= htmlspecialchars($item['department_short'] ?: $item['department_name']) ?>
                            </span>
                            <?php else: ?>
                            <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item['purchase_date']): ?>
                            <small><?= date('M Y', strtotime($item['purchase_date'])) ?></small>
                            <?php endif; ?>
                            <?php if ($item['purchase_price']): ?>
                            <br><strong class="text-success"><?= $currency ?><?= number_format($item['purchase_price'], 0) ?></strong>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $status_config = [
                                'in_stock' => ['bg-info', 'In Stock'],
                                'deployed' => ['bg-success', 'Deployed'],
                                'maintenance' => ['bg-warning', 'Maintenance'],
                                'repair' => ['bg-danger', 'Repair'],
                                'disposed' => ['bg-secondary', 'Disposed'],
                            ];
                            $status_info = $status_config[$item['status']] ?? ['bg-secondary', ucfirst($item['status'])];
                            ?>
                            <span class="badge <?= $status_info[0] ?>"><?= $status_info[1] ?></span>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= url('resource-management/items/view.php?id=' . $item['id']) ?>" class="btn btn-outline-primary" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button type="button" class="btn btn-outline-info btn-edit-item" title="Edit" data-item-id="<?= $item['id'] ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-outline-dark" title="QR Code"
                                        data-bs-toggle="modal" data-bs-target="#qrModal"
                                        data-qr-url="ajax/qr-print.php?id=<?= $item['id'] ?>">
                                    <i class="fas fa-qrcode"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                            No assets found. <a href="#" data-bs-toggle="modal" data-bs-target="#addItemModal">Add your first asset</a>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" data-bs-focus="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Asset</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2">
                        <i class="fas fa-info-circle me-2"></i>
                        Asset Code: <strong><?= $asset_prefix ?>-XXXXXX</strong> (auto-generated)
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="add_product_id" class="form-select select2-modal" required>
                            <option value="">— Select Product —</option>
                            <?php foreach ($products as $prod): ?>
                            <option value="<?= $prod['id'] ?>">
                                <?= htmlspecialchars($prod['name']) ?>
                                <?= $prod['category_name'] ? ' (' . htmlspecialchars($prod['category_name']) . ')' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Product not listed? <a href="<?= url('resource-management/products/') ?>" target="_blank">Add product first</a></small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" class="form-control" placeholder="e.g., SN123456789">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="in_stock" selected>In Stock</option>
                                <option value="deployed">Deployed</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="repair">Repair</option>
                                <option value="disposed">Disposed</option>
                            </select>
                        </div>
                    </div>

                    <hr class="my-3">
                    <h6 class="mb-3"><i class="fas fa-shopping-cart me-2"></i>Purchase Information</h6>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Brand</label>
                            <select name="brand_id" id="add_brand_id" class="form-select select2-modal">
                                <option value="">— Select Brand —</option>
                                <?php foreach ($brands as $brand): ?>
                                <option value="<?= $brand['id'] ?>"><?= htmlspecialchars($brand['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Supplier</label>
                            <select name="supplier_id" id="add_supplier_id" class="form-select select2-modal">
                                <option value="">— Select Supplier —</option>
                                <?php foreach ($suppliers as $sup): ?>
                                <option value="<?= $sup['id'] ?>"><?= htmlspecialchars($sup['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" name="purchase_date" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Purchase Price (<?= $currency ?>)</label>
                            <input type="number" name="purchase_price" class="form-control" step="0.01" placeholder="0.00">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Invoice No.</label>
                            <input type="text" name="invoice_number" class="form-control">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Warranty End Date</label>
                        <input type="date" name="warranty_end_date" class="form-control">
                    </div>

                    <hr class="my-3">
                    <h6 class="mb-3"><i class="fas fa-map-marker-alt me-2"></i>Location</h6>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <select name="department_id" id="add_department_id" class="form-select select2-modal">
                                <option value="">— Select Department —</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Location Details</label>
                            <input type="text" name="location_details" class="form-control" placeholder="Room 101, 2nd Floor">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="is_critical" id="add_is_critical" value="1">
                            <label class="form-check-label" for="add_is_critical">
                                <i class="fas fa-star text-danger me-1"></i> Critical Asset
                                <small class="text-muted d-block">Mark if this asset is essential for operations</small>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Item Modal -->
<div class="modal fade" id="editItemModal" data-bs-focus="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" id="editItemForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="item_id" id="edit_item_id">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Asset</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-secondary py-2 mb-3">
                        <i class="fas fa-barcode me-2"></i>
                        Asset Code: <strong id="edit_item_code">-</strong>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="edit_product_id" class="form-select select2-modal" required>
                            <option value="">— Select Product —</option>
                            <?php foreach ($products as $prod): ?>
                            <option value="<?= $prod['id'] ?>">
                                <?= htmlspecialchars($prod['name']) ?>
                                <?= $prod['category_name'] ? ' (' . htmlspecialchars($prod['category_name']) . ')' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" id="edit_serial_number" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select">
                                <option value="in_stock">In Stock</option>
                                <option value="deployed">Deployed</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="repair">Repair</option>
                                <option value="disposed">Disposed</option>
                            </select>
                        </div>
                    </div>

                    <hr class="my-3">
                    <h6 class="mb-3"><i class="fas fa-shopping-cart me-2"></i>Purchase Information</h6>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Brand</label>
                            <select name="brand_id" id="edit_brand_id" class="form-select select2-modal">
                                <option value="">— Select Brand —</option>
                                <?php foreach ($brands as $brand): ?>
                                <option value="<?= $brand['id'] ?>"><?= htmlspecialchars($brand['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Supplier</label>
                            <select name="supplier_id" id="edit_supplier_id" class="form-select select2-modal">
                                <option value="">— Select Supplier —</option>
                                <?php foreach ($suppliers as $sup): ?>
                                <option value="<?= $sup['id'] ?>"><?= htmlspecialchars($sup['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" name="purchase_date" id="edit_purchase_date" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Purchase Price (<?= $currency ?>)</label>
                            <input type="number" name="purchase_price" id="edit_purchase_price" class="form-control" step="0.01">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Invoice No.</label>
                            <input type="text" name="invoice_number" id="edit_invoice_number" class="form-control">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Warranty End Date</label>
                        <input type="date" name="warranty_end_date" id="edit_warranty_end_date" class="form-control">
                    </div>

                    <hr class="my-3">
                    <h6 class="mb-3"><i class="fas fa-map-marker-alt me-2"></i>Location</h6>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <select name="department_id" id="edit_department_id" class="form-select select2-modal">
                                <option value="">— Select Department —</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Location Details</label>
                            <input type="text" name="location_details" id="edit_location_details" class="form-control">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="is_critical" id="edit_is_critical" value="1">
                            <label class="form-check-label" for="edit_is_critical">
                                <i class="fas fa-star text-danger me-1"></i> Critical Asset
                                <small class="text-muted d-block">Mark if this asset is essential for operations</small>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info"><i class="fas fa-save me-1"></i>Update Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    var checkJQuery = setInterval(function() {
        if (typeof jQuery !== 'undefined') {
            clearInterval(checkJQuery);
            initPage();
        }
    }, 50);
});

function filterByStatus(status) {
    window.location.href = '?status=' + status;
}

function initPage() {
    var $ = jQuery;
    
    // Initialize DataTable
    var table = $('#itemsTable').DataTable({
        pageLength: 25,
        order: [[0, 'desc']],
        language: {
            search: "",
            searchPlaceholder: "Quick search..."
        },
        dom: '<"row"<"col-md-6"l><"col-md-6"f>>rtip',
        columnDefs: [
            { targets: 'no-export', orderable: false }
        ]
    });

    // Auto-submit filter form on change
    $('#filterForm select').on('change', function() {
        $('#filterForm').submit();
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

    initSelect2InModal('addItemModal');
    initSelect2InModal('editItemModal');

    // Edit Item - load data when button clicked
    $('.btn-edit-item').on('click', function() {
        var itemId = $(this).data('item-id');
        var modal = $('#editItemModal');
        
        // Show loading state
        modal.find('form')[0].reset();
        modal.find('#edit_item_code').text('Loading...');
        
        // Open modal
        var bsModal = new bootstrap.Modal(modal);
        bsModal.show();
        
        // Load item data
        $.get('ajax/get-item.php?id=' + itemId, function(response) {
            if (response.success) {
                var d = response.data;
                $('#edit_item_id').val(d.id);
                $('#edit_item_code').text(d.item_code || 'N/A');
                $('#edit_product_id').val(d.product_id).trigger('change');
                $('#edit_serial_number').val(d.serial_number || '');
                $('#edit_status').val(d.status || 'in_stock');
                $('#edit_brand_id').val(d.brand_id || '').trigger('change');
                $('#edit_supplier_id').val(d.supplier_id || '').trigger('change');
                $('#edit_purchase_date').val(d.purchase_date || '');
                $('#edit_purchase_price').val(d.purchase_price || '');
                $('#edit_invoice_number').val(d.invoice_number || '');
                $('#edit_warranty_end_date').val(d.warranty_end_date || '');
                $('#edit_department_id').val(d.department_id || '').trigger('change');
                $('#edit_location_details').val(d.location_details || '');
                $('#edit_is_critical').prop('checked', d.is_critical == 1);
            } else {
                alert('Error loading item: ' + (response.message || 'Unknown error'));
            }
        }).fail(function() {
            alert('Failed to load item data');
        });
    });

    // QR Modal - load content when shown
    var qrModalEl = document.getElementById('qrModal');
    if (qrModalEl) {
        qrModalEl.addEventListener('show.bs.modal', function(e) {
            var btn = e.relatedTarget;
            if (btn && btn.getAttribute('data-qr-url')) {
                document.getElementById('qrModalFrame').src = btn.getAttribute('data-qr-url');
            }
        });
        qrModalEl.addEventListener('hidden.bs.modal', function() {
            document.getElementById('qrModalFrame').src = 'about:blank';
        });
    }
}
</script>

<!-- QR Code Modal -->
<div class="modal fade" id="qrModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-qrcode me-2"></i>QR Code Sticker</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="qrModalFrame" src="about:blank" style="width:100%; height:400px; border:none;"></iframe>
            </div>
        </div>
    </div>
</div>
