<?php
$title = "View Purchase Request";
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

// Fetch request
$stmt = $db->prepare("SELECT pr.*, d.name as department_name, u.name as requested_by_name
                      FROM purchase_requests pr
                      LEFT JOIN departments d ON pr.department_id = d.id
                      LEFT JOIN users u ON pr.requested_by = u.id
                      WHERE pr.id = ?");
$stmt->execute([$id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    $_SESSION['flash_error'] = "Purchase request not found";
    header('Location: ' . url('resource-management/procurement/'));
    exit;
}

// Fetch items
$stmt = $db->prepare("SELECT pri.*, p.name as product_name, p.brand, pc.name as category_name
                      FROM purchase_request_items pri
                      LEFT JOIN products p ON pri.product_id = p.id
                      LEFT JOIN product_categories pc ON p.category_id = pc.id
                      WHERE pri.request_id = ?
                      ORDER BY pri.id");
$stmt->execute([$id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch related GRNs
$stmt = $db->prepare("SELECT * FROM goods_received WHERE request_id = ? ORDER BY created_at DESC");
$stmt->execute([$id]);
$grns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $new_status = null;
    
    switch ($action) {
        case 'submit':
            if ($request['status'] === 'draft') $new_status = 'pending';
            break;
        case 'approve':
            if ($request['status'] === 'pending') $new_status = 'approved';
            break;
        case 'reject':
            if ($request['status'] === 'pending') $new_status = 'rejected';
            break;
        case 'cancel':
            if (in_array($request['status'], ['draft', 'pending'])) $new_status = 'cancelled';
            break;
    }
    
    if ($new_status) {
        $stmt = $db->prepare("UPDATE purchase_requests SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$new_status, $id]);
        $_SESSION['flash_success'] = "Request status updated to " . ucfirst($new_status);
        header('Location: ' . url('resource-management/procurement/view.php?id=' . $id));
        exit;
    }
}

// Flash messages
$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($request['request_number']) ?> - <?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="<?= asset('bundles/libscss.bundle.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/theme.min.css') ?>">
    <style>
        .status-badge {
            font-size: 0.85rem;
            padding: 6px 14px;
            border-radius: 6px;
            font-weight: 500;
        }
        .status-draft { background: #e9ecef; color: #495057; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        .status-ordered { background: #cce5ff; color: #004085; }
        .status-received { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f5c6cb; color: #721c24; }
        .priority-badge { padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; }
        .priority-low { background: #e9ecef; color: #6c757d; }
        .priority-medium { background: #fff3cd; color: #856404; }
        .priority-high { background: #ffe0b2; color: #e65100; }
        .priority-urgent { background: #ffcdd2; color: #c62828; }
        .info-label { color: #6c757d; font-size: 0.85rem; margin-bottom: 2px; }
        .info-value { font-weight: 500; }
        .timeline { position: relative; padding-left: 30px; }
        .timeline::before { content: ''; position: absolute; left: 10px; top: 0; bottom: 0; width: 2px; background: #e9ecef; }
        .timeline-item { position: relative; margin-bottom: 20px; }
        .timeline-item::before { content: ''; position: absolute; left: -24px; width: 10px; height: 10px; border-radius: 50%; background: #2196f3; border: 2px solid #fff; }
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
                    <li class="breadcrumb-item"><a href="<?= url('resource-management/procurement/') ?>">Purchase Requests</a></li>
                    <li class="breadcrumb-item active"><?= htmlspecialchars($request['request_number']) ?></li>
                </ol>
            </nav>

            <?php if ($flash_success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($flash_success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($flash_error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($flash_error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Header -->
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h4 class="mb-1">
                        <i class="fas fa-file-invoice me-2"></i>
                        <?= htmlspecialchars($request['request_number']) ?>
                    </h4>
                    <p class="text-muted mb-0"><?= htmlspecialchars($request['title']) ?></p>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="status-badge status-<?= $request['status'] ?>">
                        <?= ucfirst($request['status']) ?>
                    </span>
                    
                    <!-- Action Buttons -->
                    <div class="btn-group">
                        <?php if ($request['status'] === 'draft'): ?>
                        <form method="POST" class="d-inline">
                            <button type="submit" name="action" value="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-1"></i> Submit
                            </button>
                        </form>
                        <a href="<?= url('resource-management/procurement/edit.php?id=' . $id) ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-edit me-1"></i> Edit
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($request['status'] === 'pending'): ?>
                        <form method="POST" class="d-inline">
                            <button type="submit" name="action" value="approve" class="btn btn-success">
                                <i class="fas fa-check me-1"></i> Approve
                            </button>
                        </form>
                        <form method="POST" class="d-inline">
                            <button type="submit" name="action" value="reject" class="btn btn-danger">
                                <i class="fas fa-times me-1"></i> Reject
                            </button>
                        </form>
                        <?php endif; ?>
                        
                        <?php if ($request['status'] === 'approved'): ?>
                        <a href="<?= url('resource-management/procurement/grn.php?request_id=' . $id) ?>" class="btn btn-success">
                            <i class="fas fa-truck me-1"></i> Create GRN
                        </a>
                        <?php endif; ?>
                        
                        <?php if (in_array($request['status'], ['draft', 'pending'])): ?>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Cancel this request?')">
                            <button type="submit" name="action" value="cancel" class="btn btn-outline-danger">
                                <i class="fas fa-ban me-1"></i> Cancel
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Left Column - Details -->
                <div class="col-lg-4">
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Request Details</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="info-label">Department</div>
                                <div class="info-value"><?= htmlspecialchars($request['department_name'] ?? '-') ?></div>
                            </div>
                            <div class="mb-3">
                                <div class="info-label">Requested By</div>
                                <div class="info-value"><?= htmlspecialchars($request['requested_by_name'] ?? '-') ?></div>
                            </div>
                            <div class="mb-3">
                                <div class="info-label">Priority</div>
                                <div>
                                    <span class="priority-badge priority-<?= $request['priority'] ?>">
                                        <?= ucfirst($request['priority']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="info-label">Created Date</div>
                                <div class="info-value"><?= date('M j, Y g:i A', strtotime($request['created_at'])) ?></div>
                            </div>
                            <?php if ($request['updated_at'] != $request['created_at']): ?>
                            <div class="mb-3">
                                <div class="info-label">Last Updated</div>
                                <div class="info-value"><?= date('M j, Y g:i A', strtotime($request['updated_at'])) ?></div>
                            </div>
                            <?php endif; ?>
                            <?php if ($request['description']): ?>
                            <div class="mb-3">
                                <div class="info-label">Description</div>
                                <div class="info-value"><?= nl2br(htmlspecialchars($request['description'])) ?></div>
                            </div>
                            <?php endif; ?>
                            <?php if ($request['notes']): ?>
                            <div>
                                <div class="info-label">Notes</div>
                                <div class="info-value"><?= nl2br(htmlspecialchars($request['notes'])) ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Summary Card -->
                    <div class="card bg-primary text-white mb-4">
                        <div class="card-body">
                            <h6 class="text-white-50 mb-3">Request Summary</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Items:</span>
                                <strong><?= count($items) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Quantity:</span>
                                <strong><?= array_sum(array_column($items, 'quantity')) ?></strong>
                            </div>
                            <hr class="border-light">
                            <div class="d-flex justify-content-between">
                                <span>Estimated Total:</span>
                                <strong>Rs. <?= number_format($request['total_estimated'] ?? 0, 2) ?></strong>
                            </div>
                        </div>
                    </div>

                    <!-- Related GRNs -->
                    <?php if (!empty($grns)): ?>
                    <div class="card">
                        <div class="card-header bg-white">
                            <h6 class="mb-0"><i class="fas fa-truck me-2"></i>Related GRNs</h6>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <?php foreach ($grns as $grn): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <a href="<?= url('resource-management/procurement/view-grn.php?id=' . $grn['id']) ?>">
                                            <?= htmlspecialchars($grn['grn_number']) ?>
                                        </a>
                                        <br>
                                        <small class="text-muted"><?= date('M j, Y', strtotime($grn['received_date'])) ?></small>
                                    </div>
                                    <span class="badge bg-<?= $grn['status'] === 'completed' ? 'success' : 'warning' ?>">
                                        <?= ucfirst($grn['status']) ?>
                                    </span>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Right Column - Items -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h6 class="mb-0"><i class="fas fa-boxes me-2"></i>Request Items</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Product</th>
                                            <th>Category</th>
                                            <th class="text-center">Qty</th>
                                            <th class="text-end">Unit Price</th>
                                            <th class="text-end">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $line = 1; foreach ($items as $item): ?>
                                        <tr>
                                            <td><?= $line++ ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                                <?php if ($item['specifications']): ?>
                                                <br><small class="text-info"><?= htmlspecialchars($item['specifications']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($item['category_name'] ?? '-') ?></td>
                                            <td class="text-center"><?= $item['quantity'] ?></td>
                                            <td class="text-end">
                                                <?php if ($item['estimated_unit_price']): ?>
                                                Rs. <?= number_format($item['estimated_unit_price'], 2) ?>
                                                <?php else: ?>
                                                <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <?php if ($item['estimated_unit_price']): ?>
                                                Rs. <?= number_format($item['quantity'] * $item['estimated_unit_price'], 2) ?>
                                                <?php else: ?>
                                                <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <th colspan="3">Total</th>
                                            <th class="text-center"><?= array_sum(array_column($items, 'quantity')) ?></th>
                                            <th></th>
                                            <th class="text-end">Rs. <?= number_format($request['total_estimated'] ?? 0, 2) ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= asset('bundles/libsjs.bundle.js') ?>"></script>
    <script src="<?= asset('js/theme.min.js') ?>"></script>
</body>
</html>
