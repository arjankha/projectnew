<?php
/**
 * Fixed Assets Management
 * Manages all product_items with type filtering (Medical, IT, General)
 * /resource-management/fixed-assets/
 */
include '../../includes/initial.php';

try {
    $pdo = getDatabaseConnection();
} catch (PDOException $e) {
    die("Database connection failed");
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 25;
$offset = ($page - 1) * $per_page;

// Filters
$search = $_GET['search'] ?? '';
$filter_type = $_GET['type'] ?? '';
$filter_category = $_GET['category'] ?? '';
$filter_product = $_GET['product'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_department = $_GET['department'] ?? '';
$filter_condition = $_GET['condition'] ?? '';

// Build WHERE clause
$where = ["pi.deleted_at IS NULL"];
$params = [];

if ($search) {
    $where[] = "(pi.item_code LIKE ? OR p.name LIKE ? OR pi.serial_number LIKE ? OR pb.name LIKE ? OR p.model LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%", "%$search%"]);
}

if ($filter_type === 'medical') {
    $where[] = "p.is_medical = 1";
} elseif ($filter_type === 'it') {
    $where[] = "p.is_it = 1";
} elseif ($filter_type === 'general') {
    $where[] = "p.is_medical = 0 AND p.is_it = 0";
}

if ($filter_category) {
    $where[] = "p.category_id = ?";
    $params[] = $filter_category;
}

if ($filter_product) {
    $where[] = "pi.product_id = ?";
    $params[] = $filter_product;
}

if ($filter_status) {
    $where[] = "pi.status = ?";
    $params[] = $filter_status;
}

if ($filter_department) {
    $where[] = "pi.department_id = ?";
    $params[] = $filter_department;
}

if ($filter_condition) {
    $where[] = "pi.condition_status = ?";
    $params[] = $filter_condition;
}

$where_sql = implode(' AND ', $where);

// Get total count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM product_items pi LEFT JOIN products p ON pi.product_id = p.id LEFT JOIN product_brands pb ON COALESCE(pi.brand_id, p.brand_id) = pb.id WHERE $where_sql");
$stmt->execute($params);
$total_items = $stmt->fetchColumn();
$total_pages = ceil($total_items / $per_page);

// Fetch items
$stmt = $pdo->prepare("
    SELECT pi.*, 
           p.name as product_name, p.model,
           pc.name as category_name,
           d.name as department_name,
           f.name as floor_name,
           pb.name as brand_name
    FROM product_items pi
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    LEFT JOIN departments d ON pi.department_id = d.id
    LEFT JOIN floors f ON pi.floor_id = f.id
    LEFT JOIN product_brands pb ON COALESCE(pi.brand_id, p.brand_id) = pb.id
    WHERE $where_sql
    ORDER BY pi.created_at DESC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch filter options
$categories = $pdo->query("SELECT * FROM product_categories WHERE deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query("SELECT id, name FROM products WHERE deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Status and condition options
$statuses = ['in_stock', 'deployed', 'maintenance', 'repair', 'disposed', 'lost'];
$conditions = ['excellent', 'good', 'fair', 'poor', 'damaged'];
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-building me-2 text-primary"></i>Fixed Assets
        </h3>
        <h6 class="op-7 mb-2">Manage all assets (Medical Equipment, IT Equipment, General)</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?= url('resource-management/fixed-assets/dashboard.php') ?>" class="btn btn-outline-primary btn-round me-2">
            <i class="fas fa-chart-pie me-2"></i>Dashboard
        </a>
        <a href="<?= url('resource-management/fixed-assets/add.php') ?>" class="btn btn-primary btn-round">
            <i class="fa fa-plus me-2"></i>Add Asset
        </a>
    </div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?= $success_message ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= $error_message ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Quick Type Tabs -->
<div class="row mb-3">
    <div class="col-12">
        <div class="btn-group" role="group">
            <a href="?<?= http_build_query(array_merge($_GET, ['type' => '', 'page' => 1])) ?>" class="btn <?= empty($filter_type) ? 'btn-primary' : 'btn-outline-primary' ?>">
                <i class="fas fa-th-list me-1"></i>All Assets <span class="badge bg-white text-primary ms-1"><?= $total_items ?></span>
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'medical', 'page' => 1])) ?>" class="btn <?= $filter_type === 'medical' ? 'btn-danger' : 'btn-outline-danger' ?>">
                <i class="fas fa-heartbeat me-1"></i>Medical
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'it', 'page' => 1])) ?>" class="btn <?= $filter_type === 'it' ? 'btn-info' : 'btn-outline-info' ?>">
                <i class="fas fa-laptop me-1"></i>IT
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'general', 'page' => 1])) ?>" class="btn <?= $filter_type === 'general' ? 'btn-secondary' : 'btn-outline-secondary' ?>">
                <i class="fas fa-chair me-1"></i>General
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h4 class="card-title mb-0">Asset List</h4>
                    <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
                        <input type="hidden" name="type" value="<?= htmlspecialchars($filter_type) ?>">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="<?= htmlspecialchars($search) ?>" style="width: 150px;">
                        <select name="category" class="form-select form-select-sm" style="width: 130px;">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $filter_category == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="status" class="form-select form-select-sm" style="width: 120px;">
                            <option value="">All Status</option>
                            <?php foreach ($statuses as $s): ?>
                            <option value="<?= $s ?>" <?= $filter_status === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="department" class="form-select form-select-sm" style="width: 130px;">
                            <option value="">All Depts</option>
                            <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['id'] ?>" <?= $filter_department == $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i></button>
                        <a href="?type=<?= htmlspecialchars($filter_type) ?>" class="btn btn-sm btn-secondary"><i class="fas fa-times"></i></a>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="assetsTable">
                        <thead>
                            <tr>
                                <th>Item Code</th>
                                <th>Name / Product</th>
                                <th>Brand / Model</th>
                                <th>Department</th>
                                <th class="text-center">Type</th>
                                <th class="text-center">Condition</th>
                                <th class="text-center">Status</th>
                                <th class="text-center no-export">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <a href="<?= url('resource-management/fixed-assets/view.php?id=' . $item['id']) ?>">
                                        <code><?= htmlspecialchars($item['item_code']) ?></code>
                                    </a>
                                    <?php if ($item['serial_number']): ?>
                                    <br><small class="text-muted">SN: <?= htmlspecialchars($item['serial_number']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($item['name'] ?: $item['product_name']) ?></strong>
                                    <?php if ($item['product_name'] && $item['name'] !== $item['product_name']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($item['product_name']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($item['brand'] ?: '-') ?>
                                    <?php if ($item['model']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($item['model']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($item['department_name'] ?: '-') ?>
                                    <?php if ($item['floor_name']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($item['floor_name']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($item['is_medical']): ?>
                                    <span class="badge bg-danger" title="Medical"><i class="fas fa-heartbeat"></i></span>
                                    <?php elseif ($item['is_it']): ?>
                                    <span class="badge bg-info" title="IT"><i class="fas fa-laptop"></i></span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary" title="General"><i class="fas fa-building"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php
                                    $cond_colors = ['excellent' => 'success', 'good' => 'primary', 'fair' => 'warning', 'poor' => 'orange', 'damaged' => 'danger'];
                                    $cond_color = $cond_colors[$item['condition_status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $cond_color ?>"><?= ucfirst($item['condition_status'] ?: 'N/A') ?></span>
                                </td>
                                <td class="text-center">
                                    <?php
                                    $status_colors = ['in_stock' => 'secondary', 'deployed' => 'success', 'maintenance' => 'warning', 'repair' => 'orange', 'disposed' => 'danger', 'lost' => 'dark'];
                                    $status_color = $status_colors[$item['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $status_color ?>"><?= ucfirst(str_replace('_', ' ', $item['status'])) ?></span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a href="<?= url('resource-management/fixed-assets/view.php?id=' . $item['id']) ?>" class="btn btn-sm btn-outline-primary" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="<?= url('resource-management/fixed-assets/edit.php?id=' . $item['id']) ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                <a class="dropdown-item" href="<?= url('resource-management/fixed-assets/qrcode.php?id=' . $item['id']) ?>">
                                                    <i class="fas fa-qrcode me-2"></i>Print QR Code
                                                </a>
                                                <div class="dropdown-divider"></div>
                                                <a class="dropdown-item text-danger" href="#" onclick="deleteItem(<?= $item['id'] ?>, '<?= htmlspecialchars($item['item_code']) ?>')">
                                                    <i class="fas fa-trash me-2"></i>Delete
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                    No assets found. <a href="<?= url('resource-management/fixed-assets/add.php') ?>">Add your first asset</a>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($total_pages > 1): ?>
                <div class="d-flex align-items-center justify-content-between mt-3">
                    <p class="m-0 text-muted">Showing <?= $offset + 1 ?> to <?= min($offset + $per_page, $total_items) ?> of <?= $total_items ?> items</p>
                    <ul class="pagination mb-0">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST" action="<?= url('resource-management/fixed-assets/delete.php') ?>">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Delete Asset</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p>Are you sure you want to delete <strong id="delete_code"></strong>?</p>
                    <p class="text-muted small mb-0">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-trash me-1"></i>Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function deleteItem(id, code) {
    document.getElementById('delete_id').value = id;
    document.getElementById('delete_code').textContent = code;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>
