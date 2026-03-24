<?php
/**
 * View Asset Details
 * /resource-management/fixed-assets/view.php
 */
include '../../includes/initial.php';

$page_title = "View Asset";

try {
    $pdo = getDatabaseConnection();
} catch (PDOException $e) {
    die("Database connection failed");
}

$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: " . url('resource-management/fixed-assets/'));
    exit;
}

// Fetch item with related data
$stmt = $pdo->prepare("
    SELECT pi.*, 
           p.name as product_name,
           pc.name as category_name,
           d.name as department_name,
           f.name as floor_name,
           u.username as created_by_name
    FROM product_items pi
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    LEFT JOIN departments d ON pi.department_id = d.id
    LEFT JOIN floors f ON pi.floor_id = f.id
    LEFT JOIN users u ON pi.created_by = u.id
    WHERE pi.id = ? AND pi.deleted_at IS NULL
");
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    $_SESSION['error_message'] = "Asset not found";
    header("Location: " . url('resource-management/fixed-assets/'));
    exit;
}

// Fetch loan history
$stmt = $pdo->prepare("
    SELECT pl.*, d.name as department_name
    FROM product_loans pl
    LEFT JOIN departments d ON pl.department_id = d.id
    WHERE pl.item_id = ?
    ORDER BY pl.loan_date DESC
    LIMIT 10
");
$stmt->execute([$id]);
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch maintenance history
$stmt = $pdo->prepare("
    SELECT * FROM maintenance_cost
    WHERE equipment_id = ?
    ORDER BY maintenance_date DESC
    LIMIT 10
");
$stmt->execute([$id]);
$maintenance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Status and condition colors
$status_colors = ['in_stock' => 'secondary', 'deployed' => 'success', 'maintenance' => 'warning', 'repair' => 'orange', 'disposed' => 'danger', 'lost' => 'dark'];
$cond_colors = ['excellent' => 'success', 'good' => 'primary', 'fair' => 'warning', 'poor' => 'orange', 'damaged' => 'danger'];
?>

<!-- Page Header -->
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h2 class="page-title">
                <i class="fas fa-cube me-2"></i><?= htmlspecialchars($item['item_code']) ?>
            </h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('admin/dashboard.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= url('resource-management/') ?>">Resource Management</a></li>
                <li class="breadcrumb-item"><a href="<?= url('resource-management/fixed-assets/') ?>">Fixed Assets</a></li>
                <li class="breadcrumb-item active">View</li>
            </ol>
        </div>
        <div class="col-auto btn-list">
            <a href="<?= url('resource-management/fixed-assets/edit.php?id=' . $id) ?>" class="btn btn-warning">
                <i class="fas fa-edit me-1"></i>Edit
            </a>
            <a href="<?= url('resource-management/fixed-assets/qrcode.php?id=' . $id) ?>" class="btn btn-outline-primary">
                <i class="fas fa-qrcode me-1"></i>QR Code
            </a>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="fas fa-ellipsis-v me-1"></i>More
                </button>
                <div class="dropdown-menu dropdown-menu-end">
                    <a class="dropdown-item" href="<?= url('resource-management/fixed-assets/transfer.php?id=' . $id) ?>">
                        <i class="fas fa-exchange-alt me-2"></i>Transfer
                    </a>
                    <a class="dropdown-item" href="<?= url('resource-management/maintenance/schedule.php?item=' . $id) ?>">
                        <i class="fas fa-wrench me-2"></i>Schedule Maintenance
                    </a>
                    <?php if ($item['is_medical']): ?>
                    <a class="dropdown-item" href="<?= url('resource-management/maintenance/calibration.php?item=' . $id) ?>">
                        <i class="fas fa-sliders-h me-2"></i>Calibration
                    </a>
                    <?php endif; ?>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item text-danger" href="#" onclick="if(confirm('Delete this asset?')) window.location='delete.php?id=<?= $id ?>'">
                        <i class="fas fa-trash me-2"></i>Delete
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Main Details -->
    <div class="col-lg-8">
        <!-- Asset Info Card -->
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-info-circle me-2"></i>Asset Information</h4>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="datagrid">
                            <div class="datagrid-item">
                                <div class="datagrid-title">Asset Name</div>
                                <div class="datagrid-content"><strong><?= htmlspecialchars($item['name']) ?></strong></div>
                            </div>
                            <?php if ($item['product_name']): ?>
                            <div class="datagrid-item">
                                <div class="datagrid-title">Product</div>
                                <div class="datagrid-content"><?= htmlspecialchars($item['product_name']) ?></div>
                            </div>
                            <?php endif; ?>
                            <div class="datagrid-item">
                                <div class="datagrid-title">Category</div>
                                <div class="datagrid-content"><?= htmlspecialchars($item['category_name'] ?: '-') ?></div>
                            </div>
                            <div class="datagrid-item">
                                <div class="datagrid-title">Serial Number</div>
                                <div class="datagrid-content"><?= htmlspecialchars($item['serial_number'] ?: '-') ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="datagrid">
                            <div class="datagrid-item">
                                <div class="datagrid-title">Brand</div>
                                <div class="datagrid-content"><?= htmlspecialchars($item['brand'] ?: '-') ?></div>
                            </div>
                            <div class="datagrid-item">
                                <div class="datagrid-title">Model</div>
                                <div class="datagrid-content"><?= htmlspecialchars($item['model'] ?: '-') ?></div>
                            </div>
                            <div class="datagrid-item">
                                <div class="datagrid-title">Description</div>
                                <div class="datagrid-content"><?= nl2br(htmlspecialchars($item['description'] ?: '-')) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Purchase & Warranty -->
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-shopping-cart me-2"></i>Purchase & Warranty</h4>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="datagrid">
                            <div class="datagrid-item">
                                <div class="datagrid-title">Purchase Date</div>
                                <div class="datagrid-content"><?= $item['purchase_date'] ? date('M d, Y', strtotime($item['purchase_date'])) : '-' ?></div>
                            </div>
                            <div class="datagrid-item">
                                <div class="datagrid-title">Purchase Price</div>
                                <div class="datagrid-content"><?= $item['purchase_price'] ? 'NPR ' . number_format($item['purchase_price'], 2) : '-' ?></div>
                            </div>
                            <div class="datagrid-item">
                                <div class="datagrid-title">Vendor</div>
                                <div class="datagrid-content"><?= htmlspecialchars($item['vendor'] ?: '-') ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="datagrid">
                            <div class="datagrid-item">
                                <div class="datagrid-title">Warranty Period</div>
                                <div class="datagrid-content"><?= $item['warranty_months'] ? $item['warranty_months'] . ' months' : '-' ?></div>
                            </div>
                            <div class="datagrid-item">
                                <div class="datagrid-title">Warranty Expiry</div>
                                <div class="datagrid-content">
                                    <?php if ($item['warranty_expiry']): ?>
                                        <?php 
                                        $exp = strtotime($item['warranty_expiry']);
                                        $expired = $exp < time();
                                        ?>
                                        <span class="<?= $expired ? 'text-danger' : '' ?>"><?= date('M d, Y', $exp) ?></span>
                                        <?php if ($expired): ?>
                                        <span class="badge bg-danger ms-1">Expired</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Location -->
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-map-marker-alt me-2"></i>Current Location</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="datagrid-item">
                            <div class="datagrid-title">Department</div>
                            <div class="datagrid-content"><?= htmlspecialchars($item['department_name'] ?: '-') ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="datagrid-item">
                            <div class="datagrid-title">Floor</div>
                            <div class="datagrid-content"><?= htmlspecialchars($item['floor_name'] ?: '-') ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="datagrid-item">
                            <div class="datagrid-title">Room/Location</div>
                            <div class="datagrid-content"><?= htmlspecialchars($item['room_location'] ?: '-') ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Loan History -->
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-exchange-alt me-2"></i>Transfer / Loan History</h4>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Department</th>
                            <th>Borrowed By</th>
                            <th>Status</th>
                            <th>Return Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loans as $loan): ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($loan['loan_date'])) ?></td>
                            <td><?= htmlspecialchars($loan['department_name'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($loan['borrowed_by'] ?: '-') ?></td>
                            <td>
                                <span class="badge bg-<?= $loan['status'] === 'returned' ? 'success' : 'warning' ?>">
                                    <?= ucfirst($loan['status']) ?>
                                </span>
                            </td>
                            <td><?= $loan['return_date'] ? date('M d, Y', strtotime($loan['return_date'])) : '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($loans)): ?>
                        <tr><td colspan="5" class="text-center text-muted">No loan history</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Maintenance History -->
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-wrench me-2"></i>Maintenance History</h4>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Cost</th>
                            <th>Performed By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($maintenance as $m): ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($m['maintenance_date'])) ?></td>
                            <td><?= ucfirst(htmlspecialchars($m['maintenance_type'] ?? 'General')) ?></td>
                            <td><?= htmlspecialchars($m['description'] ?? '-') ?></td>
                            <td><?= $m['cost'] ? 'NPR ' . number_format($m['cost'], 2) : '-' ?></td>
                            <td><?= htmlspecialchars($m['performed_by'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($maintenance)): ?>
                        <tr><td colspan="5" class="text-center text-muted">No maintenance records</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Status Card -->
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="text-muted small mb-1">Status</div>
                        <span class="badge bg-<?= $status_colors[$item['status']] ?? 'secondary' ?> fs-5">
                            <?= ucfirst(str_replace('_', ' ', $item['status'])) ?>
                        </span>
                    </div>
                    <div class="col-6">
                        <div class="text-muted small mb-1">Condition</div>
                        <span class="badge bg-<?= $cond_colors[$item['condition_status']] ?? 'secondary' ?>-lt fs-5">
                            <?= ucfirst($item['condition_status']) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Asset Type -->
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-tags me-2"></i>Asset Type</h4>
            </div>
            <div class="card-body">
                <div class="d-flex gap-2 flex-wrap">
                    <?php if ($item['is_medical']): ?>
                    <span class="badge bg-danger"><i class="fas fa-heartbeat me-1"></i>Medical Equipment</span>
                    <?php endif; ?>
                    <?php if ($item['is_it']): ?>
                    <span class="badge bg-info"><i class="fas fa-laptop me-1"></i>IT Equipment</span>
                    <?php endif; ?>
                    <?php if ($item['is_fixed_asset']): ?>
                    <span class="badge bg-secondary"><i class="fas fa-building me-1"></i>Fixed Asset</span>
                    <?php endif; ?>
                    <?php if (!$item['is_medical'] && !$item['is_it'] && !$item['is_fixed_asset']): ?>
                    <span class="badge bg-secondary">General</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- QR Code Preview -->
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-qrcode me-2"></i>QR Code</h4>
            </div>
            <div class="card-body text-center">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?= urlencode($item['item_code']) ?>" 
                     alt="QR Code" class="img-fluid mb-2" style="max-width: 150px;">
                <div class="text-muted small"><?= htmlspecialchars($item['item_code']) ?></div>
                <a href="<?= url('resource-management/fixed-assets/qrcode.php?id=' . $id) ?>" class="btn btn-sm btn-outline-primary mt-2">
                    <i class="fas fa-print me-1"></i>Print QR Label
                </a>
            </div>
        </div>

        <!-- Notes -->
        <?php if ($item['notes']): ?>
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-sticky-note me-2"></i>Notes</h4>
            </div>
            <div class="card-body">
                <?= nl2br(htmlspecialchars($item['notes'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Record Info -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-history me-2"></i>Record Info</h4>
            </div>
            <div class="card-body">
                <div class="datagrid">
                    <div class="datagrid-item">
                        <div class="datagrid-title">Created</div>
                        <div class="datagrid-content"><?= $item['created_at'] ? date('M d, Y H:i', strtotime($item['created_at'])) : '-' ?></div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">Created By</div>
                        <div class="datagrid-content"><?= htmlspecialchars($item['created_by_name'] ?: '-') ?></div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">Last Updated</div>
                        <div class="datagrid-content"><?= $item['updated_at'] ? date('M d, Y H:i', strtotime($item['updated_at'])) : '-' ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


