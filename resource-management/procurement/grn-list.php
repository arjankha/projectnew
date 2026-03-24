<?php
$title = "Goods Received Notes";
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$db = getDatabaseConnection();

// Filter parameters
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where = ["1=1"];
$params = [];

if ($search) {
    $where[] = "(gr.grn_number LIKE ? OR gr.vendor_name LIKE ? OR gr.invoice_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status) {
    $where[] = "gr.status = ?";
    $params[] = $status;
}

$where_clause = implode(' AND ', $where);

// Count total
$count_sql = "SELECT COUNT(*) FROM goods_received gr WHERE $where_clause";
$stmt = $db->prepare($count_sql);
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_pages = ceil($total / $limit);

// Fetch GRNs
$sql = "SELECT gr.*, pr.request_number, u.name as received_by_name,
               (SELECT COUNT(*) FROM goods_received_items WHERE grn_id = gr.id) as item_count
        FROM goods_received gr
        LEFT JOIN purchase_requests pr ON gr.request_id = pr.id
        LEFT JOIN users u ON gr.received_by = u.id
        WHERE $where_clause
        ORDER BY gr.created_at DESC
        LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$grns = $stmt->fetchAll(PDO::FETCH_ASSOC);

$flash_success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> - MyMedIQ</title>
    <link rel="stylesheet" href="<?= asset('bundles/libscss.bundle.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/theme.min.css') ?>">
    <style>
        .status-badge { padding: 4px 10px; border-radius: 4px; font-size: 0.8rem; }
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
                    <li class="breadcrumb-item active">Goods Received Notes</li>
                </ol>
            </nav>

            <?php if ($flash_success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($flash_success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0"><i class="fas fa-truck me-2"></i>Goods Received Notes</h4>
                <div class="d-flex gap-2">
                    <a href="<?= url('resource-management/procurement/purchase-entry.php') ?>" class="btn btn-primary">
                        <i class="fas fa-cart-plus me-1"></i> Direct Purchase Entry
                    </a>
                    <a href="<?= url('resource-management/procurement/grn.php') ?>" class="btn btn-success">
                        <i class="fas fa-plus me-1"></i> New GRN
                    </a>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body py-3">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All Status</option>
                                <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" class="form-control" 
                                   placeholder="GRN #, Vendor, Invoice..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="col-md-auto">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i> Filter
                            </button>
                            <a href="<?= url('resource-management/procurement/grn-list.php') ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i> Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- GRN Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>GRN #</th>
                                    <th>Purchase Request</th>
                                    <th>Vendor</th>
                                    <th>Received Date</th>
                                    <th>Invoice #</th>
                                    <th class="text-end">Invoice Amt</th>
                                    <th class="text-center">Items</th>
                                    <th>Status</th>
                                    <th width="100">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($grns)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                        No goods received notes found
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($grns as $grn): ?>
                                <tr>
                                    <td>
                                        <a href="<?= url('resource-management/procurement/view-grn.php?id=' . $grn['id']) ?>" class="fw-bold">
                                            <?= htmlspecialchars($grn['grn_number']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($grn['request_number']): ?>
                                        <a href="<?= url('resource-management/procurement/view.php?id=' . $grn['request_id']) ?>">
                                            <?= htmlspecialchars($grn['request_number']) ?>
                                        </a>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($grn['vendor_name'] ?? '-') ?></td>
                                    <td><?= date('M j, Y', strtotime($grn['received_date'])) ?></td>
                                    <td><?= htmlspecialchars($grn['invoice_number'] ?? '-') ?></td>
                                    <td class="text-end">
                                        <?= $grn['invoice_amount'] ? 'Rs. ' . number_format($grn['invoice_amount'], 2) : '-' ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= $grn['item_count'] ?></span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $grn['status'] ?>">
                                            <?= ucfirst($grn['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?= url('resource-management/procurement/view-grn.php?id=' . $grn['id']) ?>" 
                                           class="btn btn-sm btn-outline-primary" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php if ($total_pages > 1): ?>
                <div class="card-footer">
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page - 1 ?>&status=<?= urlencode($status) ?>&search=<?= urlencode($search) ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&status=<?= urlencode($status) ?>&search=<?= urlencode($search) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page + 1 ?>&status=<?= urlencode($status) ?>&search=<?= urlencode($search) ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="<?= asset('bundles/libsjs.bundle.js') ?>"></script>
    <script src="<?= asset('js/theme.min.js') ?>"></script>
</body>
</html>
