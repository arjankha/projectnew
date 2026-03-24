<?php
/**
 * Purchase Orders List
 * /resource-management/procurement/purchase-orders.php
 */
$title = "Purchase Orders";
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$pdo = getDatabaseConnection();

// Get settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('po_prefix', 'po_number_length', 'require_po_approval')");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Check if user can approve
$can_approve = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT can_approve_po FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $can_approve = (bool)$stmt->fetchColumn();
}

// Filter parameters
$status_filter = $_GET['status'] ?? '';
$vendor_filter = $_GET['vendor'] ?? '';
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$where = ["po.deleted_at IS NULL"];
$params = [];

if ($status_filter) {
    $where[] = "po.status = ?";
    $params[] = $status_filter;
}

if ($vendor_filter) {
    $where[] = "po.vendor_id = ?";
    $params[] = $vendor_filter;
}

if ($search) {
    $where[] = "(po.po_number LIKE ? OR po.vendor_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($date_from) {
    $where[] = "po.order_date >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where[] = "po.order_date <= ?";
    $params[] = $date_to;
}

$where_sql = implode(' AND ', $where);

// Fetch POs
$stmt = $pdo->prepare("
    SELECT po.*,
           v.name as vendor_display_name,
           d.name as department_name,
           u.full_name as created_by_name,
           (SELECT COUNT(*) FROM purchase_order_items WHERE po_id = po.id) as item_count
    FROM purchase_orders po
    LEFT JOIN companies v ON po.vendor_id = v.id
    LEFT JOIN departments d ON po.department_id = d.id
    LEFT JOIN users u ON po.created_by = u.id
    WHERE $where_sql
    ORDER BY po.created_at DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get stats
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
        SUM(CASE WHEN status = 'pending_approval' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'ordered' THEN 1 ELSE 0 END) as ordered,
        SUM(CASE WHEN status IN ('partially_received', 'received') THEN 1 ELSE 0 END) as received,
        SUM(total_amount) as total_value
    FROM purchase_orders WHERE deleted_at IS NULL
")->fetch(PDO::FETCH_ASSOC);

// Get vendors for filter
$vendors = $pdo->query("SELECT id, name FROM companies WHERE type IN ('vendor', 'supplier') AND deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
/* Stat Cards */
.stat-card { border-radius: 12px; padding: 1.25rem; color: white; margin-bottom: 1rem; }
.stat-card.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.stat-card.warning { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
.stat-card.success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
.stat-card.info { background: linear-gradient(135deg, #17a2b8 0%, #6610f2 100%); }
.stat-number { font-size: 1.75rem; font-weight: bold; }

/* Status badges */
.po-status { padding: 0.3rem 0.6rem; border-radius: 15px; font-size: 0.75rem; font-weight: 500; }
.status-draft { background: #e9ecef; color: #495057; }
.status-pending_approval { background: #fff3cd; color: #856404; }
.status-approved { background: #d4edda; color: #155724; }
.status-partially_approved { background: #d1ecf1; color: #0c5460; }
.status-rejected { background: #f8d7da; color: #721c24; }
.status-ordered { background: #cce5ff; color: #004085; }
.status-partially_received { background: #e2e3e5; color: #383d41; }
.status-received { background: #c3e6cb; color: #155724; }
.status-closed { background: #6c757d; color: white; }
.status-cancelled { background: #dc3545; color: white; }

/* Priority badges */
.priority-badge { font-size: 0.65rem; padding: 0.15rem 0.4rem; border-radius: 8px; }
.priority-low { background: #e9ecef; color: #6c757d; }
.priority-normal { background: #d1ecf1; color: #0c5460; }
.priority-high { background: #fff3cd; color: #856404; }
.priority-urgent { background: #f8d7da; color: #721c24; }

/* Filter tabs */
.filter-tabs { border-bottom: 2px solid #e9ecef; margin-bottom: 1rem; }
.filter-tabs .nav-link { color: #6c757d; border: none; padding: 0.75rem 1.25rem; margin-bottom: -2px; }
.filter-tabs .nav-link.active { color: #0d6efd; border-bottom: 2px solid #0d6efd; background: transparent; font-weight: 500; }
.filter-tabs .badge { font-size: 0.7rem; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-file-invoice me-2 text-primary"></i>Purchase Orders</h3>
        <p class="text-muted mb-0">Manage purchase orders and approvals</p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($settings['require_po_approval'] == '0'): ?>
        <a href="<?= url('resource-management/procurement/purchase-entry.php') ?>" class="btn btn-success">
            <i class="fas fa-cart-plus me-1"></i>Direct Purchase
        </a>
        <?php endif; ?>
        <a href="<?= url('resource-management/procurement/create-po.php') ?>" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>New Purchase Order
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card primary">
            <div class="stat-number"><?= number_format($stats['total'] ?? 0) ?></div>
            <div>Total POs</div>
            <small>Rs. <?= number_format($stats['total_value'] ?? 0, 2) ?></small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card warning">
            <div class="stat-number"><?= number_format($stats['pending'] ?? 0) ?></div>
            <div>Pending Approval</div>
            <small><?= $stats['draft'] ?? 0 ?> drafts</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card success">
            <div class="stat-number"><?= number_format($stats['approved'] ?? 0) ?></div>
            <div>Approved</div>
            <small><?= $stats['ordered'] ?? 0 ?> ordered</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card info">
            <div class="stat-number"><?= number_format($stats['received'] ?? 0) ?></div>
            <div>Received</div>
            <small>Goods received</small>
        </div>
    </div>
</div>

<!-- Status Tabs -->
<ul class="nav filter-tabs">
    <li class="nav-item">
        <a class="nav-link <?= !$status_filter ? 'active' : '' ?>" href="?">
            All <span class="badge bg-secondary"><?= count($orders) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $status_filter === 'draft' ? 'active' : '' ?>" href="?status=draft">
            <i class="fas fa-file me-1"></i>Draft
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $status_filter === 'pending_approval' ? 'active' : '' ?>" href="?status=pending_approval">
            <i class="fas fa-clock me-1"></i>Pending Approval
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $status_filter === 'approved' ? 'active' : '' ?>" href="?status=approved">
            <i class="fas fa-check me-1"></i>Approved
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $status_filter === 'ordered' ? 'active' : '' ?>" href="?status=ordered">
            <i class="fas fa-paper-plane me-1"></i>Ordered
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $status_filter === 'received' ? 'active' : '' ?>" href="?status=received">
            <i class="fas fa-truck-loading me-1"></i>Received
        </a>
    </li>
</ul>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <?php if ($status_filter): ?><input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>"><?php endif; ?>
            <div class="col-md-3">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search PO#, Vendor..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <select name="vendor" class="form-select form-select-sm">
                    <option value="">All Vendors</option>
                    <?php foreach ($vendors as $v): ?>
                    <option value="<?= $v['id'] ?>" <?= $vendor_filter == $v['id'] ? 'selected' : '' ?>><?= htmlspecialchars($v['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm" placeholder="From" value="<?= htmlspecialchars($date_from) ?>">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm" placeholder="To" value="<?= htmlspecialchars($date_to) ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter me-1"></i>Filter</button>
                <a href="?<?= $status_filter ? 'status='.$status_filter : '' ?>" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Orders Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="poTable">
                <thead>
                    <tr>
                        <th>PO Number</th>
                        <th>Vendor</th>
                        <th>Items</th>
                        <th>Amount</th>
                        <th>Order Date</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $po): ?>
                    <tr>
                        <td>
                            <a href="view-po.php?id=<?= $po['id'] ?>" class="fw-bold text-primary"><?= htmlspecialchars($po['po_number']) ?></a>
                            <?php if ($po['priority'] !== 'normal'): ?>
                            <br><span class="priority-badge priority-<?= $po['priority'] ?>"><?= strtoupper($po['priority']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($po['vendor_display_name'] ?: $po['vendor_name'] ?: 'N/A') ?></strong>
                            <?php if ($po['department_name']): ?>
                            <br><small class="text-muted"><i class="fas fa-building me-1"></i><?= htmlspecialchars($po['department_name']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-secondary"><?= $po['item_count'] ?> items</span>
                        </td>
                        <td>
                            <strong>Rs. <?= number_format($po['total_amount'], 2) ?></strong>
                        </td>
                        <td>
                            <?= date('M d, Y', strtotime($po['order_date'])) ?>
                            <?php if ($po['expected_delivery_date']): ?>
                            <br><small class="text-muted">ETA: <?= date('M d', strtotime($po['expected_delivery_date'])) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="po-status status-<?= $po['status'] ?>"><?= ucwords(str_replace('_', ' ', $po['status'])) ?></span>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="view-po.php?id=<?= $po['id'] ?>" class="btn btn-info" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if (in_array($po['status'], ['draft'])): ?>
                                <a href="edit-po.php?id=<?= $po['id'] ?>" class="btn btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php endif; ?>
                                <?php if ($po['status'] === 'pending_approval' && $can_approve): ?>
                                <a href="approve-po.php?id=<?= $po['id'] ?>" class="btn btn-success" title="Approve">
                                    <i class="fas fa-check"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (in_array($po['status'], ['approved', 'ordered', 'partially_received'])): ?>
                                <a href="grn.php?po_id=<?= $po['id'] ?>" class="btn btn-primary" title="Receive Goods">
                                    <i class="fas fa-truck-loading"></i>
                                </a>
                                <?php endif; ?>
                                <a href="print-po.php?id=<?= $po['id'] ?>" class="btn btn-secondary" title="Print" target="_blank">
                                    <i class="fas fa-print"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="fas fa-inbox fa-4x mb-3 d-block"></i>
                            <h5>No Purchase Orders Found</h5>
                            <p>Create your first purchase order to get started.</p>
                            <a href="create-po.php" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>New Purchase Order
                            </a>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#poTable').DataTable({
        pageLength: 25,
        order: [[4, 'desc']],
        columnDefs: [{ targets: 6, orderable: false }],
        language: { search: "", searchPlaceholder: "Search..." }
    });
});
</script>
