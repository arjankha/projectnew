<?php
$title = "View GRN";
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$db = getDatabaseConnection();
$id = intval($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . url('resource-management/procurement/'));
    exit;
}

// Fetch GRN
$stmt = $db->prepare("SELECT gr.*, u.name as received_by_name, pr.request_number, pr.title as request_title
                      FROM goods_received gr
                      LEFT JOIN users u ON gr.received_by = u.id
                      LEFT JOIN purchase_requests pr ON gr.request_id = pr.id
                      WHERE gr.id = ?");
$stmt->execute([$id]);
$grn = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$grn) {
    $_SESSION['flash_error'] = "GRN not found";
    header('Location: ' . url('resource-management/procurement/'));
    exit;
}

// Fetch items with created assets
$stmt = $db->prepare("SELECT gri.*, p.name as product_name, pc.name as category_name
                      FROM goods_received_items gri
                      LEFT JOIN products p ON gri.product_id = p.id
                      LEFT JOIN product_categories pc ON p.category_id = pc.id
                      WHERE gri.grn_id = ?
                      ORDER BY gri.id");
$stmt->execute([$id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch created assets for this GRN (based on purchase date matching received date)
$stmt = $db->prepare("SELECT pi.*, p.name as product_name, d.name as department_name, f.name as floor_name
                      FROM product_items pi
                      LEFT JOIN products p ON pi.product_id = p.id
                      LEFT JOIN departments d ON pi.department_id = d.id
                      LEFT JOIN floors f ON pi.floor_id = f.id
                      WHERE pi.purchase_date = ?
                      AND pi.product_id IN (SELECT product_id FROM goods_received_items WHERE grn_id = ?)
                      ORDER BY pi.asset_tag");
$stmt->execute([$grn['received_date'], $id]);
$assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

$flash_success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($grn['grn_number']) ?> - <?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="<?= asset('bundles/libscss.bundle.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/theme.min.css') ?>">
    <style>
        .info-label { color: #6c757d; font-size: 0.85rem; margin-bottom: 2px; }
        .info-value { font-weight: 500; }
        .status-badge { padding: 6px 12px; border-radius: 6px; font-size: 0.85rem; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #d4edda; color: #155724; }
    </style>
</head>
<body class="font-montserrat">
    <div id="main_content">
        <?php include '../../includes/header.php'; ?>
        <?php include '../../includes/top_navbar.php'; ?>
        
        <div class="container-fluid py-4">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= url('resource-management/') ?>">Resource Management</a></li>
                    <li class="breadcrumb-item"><a href="<?= url('resource-management/procurement/') ?>">Procurement</a></li>
                    <li class="breadcrumb-item active"><?= htmlspecialchars($grn['grn_number']) ?></li>
                </ol>
            </nav>

            <?php if ($flash_success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($flash_success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Header -->
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h4 class="mb-1">
                        <i class="fas fa-truck me-2"></i>
                        <?= htmlspecialchars($grn['grn_number']) ?>
                    </h4>
                    <p class="text-muted mb-0">Goods Received Note</p>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="status-badge status-<?= $grn['status'] ?>">
                        <?= ucfirst($grn['status']) ?>
                    </span>
                    <a href="<?= url('resource-management/procurement/') ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>

            <div class="row">
                <!-- Left Column - GRN Details -->
                <div class="col-lg-4">
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>GRN Details</h6>
                        </div>
                        <div class="card-body">
                            <?php if ($grn['request_number']): ?>
                            <div class="mb-3">
                                <div class="info-label">Purchase Request</div>
                                <div class="info-value">
                                    <a href="<?= url('resource-management/procurement/view.php?id=' . $grn['request_id']) ?>">
                                        <?= htmlspecialchars($grn['request_number']) ?>
                                    </a>
                                    <br><small class="text-muted"><?= htmlspecialchars($grn['request_title']) ?></small>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <div class="info-label">Vendor/Supplier</div>
                                <div class="info-value"><?= htmlspecialchars($grn['vendor_name'] ?: '-') ?></div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="info-label">Received Date</div>
                                <div class="info-value"><?= date('M j, Y', strtotime($grn['received_date'])) ?></div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="info-label">Received By</div>
                                <div class="info-value"><?= htmlspecialchars($grn['received_by_name'] ?? '-') ?></div>
                            </div>
                            
                            <?php if ($grn['invoice_number']): ?>
                            <div class="mb-3">
                                <div class="info-label">Invoice Number</div>
                                <div class="info-value"><?= htmlspecialchars($grn['invoice_number']) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($grn['invoice_date']): ?>
                            <div class="mb-3">
                                <div class="info-label">Invoice Date</div>
                                <div class="info-value"><?= date('M j, Y', strtotime($grn['invoice_date'])) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($grn['invoice_amount']): ?>
                            <div class="mb-3">
                                <div class="info-label">Invoice Amount</div>
                                <div class="info-value">Rs. <?= number_format($grn['invoice_amount'], 2) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($grn['notes']): ?>
                            <div>
                                <div class="info-label">Notes</div>
                                <div class="info-value"><?= nl2br(htmlspecialchars($grn['notes'])) ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Summary Card -->
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h6 class="text-white-50 mb-3">Receipt Summary</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Products Received:</span>
                                <strong><?= count($items) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Quantity:</span>
                                <strong><?= array_sum(array_column($items, 'quantity_received')) ?></strong>
                            </div>
                            <hr class="border-light">
                            <div class="d-flex justify-content-between">
                                <span>Assets Created:</span>
                                <strong><?= count($assets) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="col-lg-8">
                    <!-- Items Received -->
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <h6 class="mb-0"><i class="fas fa-boxes me-2"></i>Items Received</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Product</th>
                                            <th>Category</th>
                                            <th class="text-center">Qty</th>
                                            <th class="text-end">Unit Price</th>
                                            <th>Warranty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                                <?php if ($item['serial_numbers']): ?>
                                                <br><small class="text-info">S/N: <?= htmlspecialchars($item['serial_numbers']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($item['category_name'] ?? '-') ?></td>
                                            <td class="text-center"><?= $item['quantity_received'] ?></td>
                                            <td class="text-end">
                                                <?= $item['unit_price'] ? 'Rs. ' . number_format($item['unit_price'], 2) : '-' ?>
                                            </td>
                                            <td>
                                                <?= $item['warranty_months'] ? $item['warranty_months'] . ' months' : '-' ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Created Assets -->
                    <?php if (!empty($assets)): ?>
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="fas fa-barcode me-2"></i>Created Assets</h6>
                            <span class="badge bg-success"><?= count($assets) ?> assets</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Asset Tag</th>
                                            <th>Product</th>
                                            <th>Serial #</th>
                                            <th>Department</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($assets as $asset): ?>
                                        <tr>
                                            <td>
                                                <a href="<?= url('resource-management/fixed-assets/view.php?id=' . $asset['id']) ?>">
                                                    <strong><?= htmlspecialchars($asset['asset_tag']) ?></strong>
                                                </a>
                                            </td>
                                            <td><?= htmlspecialchars($asset['product_name'] ?? $asset['name']) ?></td>
                                            <td><?= htmlspecialchars($asset['serial_number'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($asset['department_name'] ?? '-') ?></td>
                                            <td>
                                                <span class="badge bg-<?= $asset['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                    <?= ucfirst($asset['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="<?= url('resource-management/fixed-assets/view.php?id=' . $asset['id']) ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="<?= url('resource-management/fixed-assets/qrcode.php?id=' . $asset['id']) ?>" 
                                                   class="btn btn-sm btn-outline-secondary" target="_blank">
                                                    <i class="fas fa-qrcode"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= asset('bundles/libsjs.bundle.js') ?>"></script>
    <script src="<?= asset('js/theme.min.js') ?>"></script>
</body>
</html>
