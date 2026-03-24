<?php
/**
 * PO Approvals Dashboard
 * /resource-management/procurement/approvals.php
 */
$title = "PO Approvals";
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$pdo = getDatabaseConnection();

// Check if user can approve
$can_approve = false;
$approval_limit = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT can_approve_po, po_approval_limit FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $can_approve = (bool)$user['can_approve_po'];
    $approval_limit = $user['po_approval_limit'];
}

// Fetch pending POs
$pending_sql = "
    SELECT po.*,
           v.name as vendor_display_name,
           d.name as department_name,
           u.full_name as created_by_name,
           (SELECT COUNT(*) FROM purchase_order_items WHERE po_id = po.id) as item_count
    FROM purchase_orders po
    LEFT JOIN companies v ON po.vendor_id = v.id
    LEFT JOIN departments d ON po.department_id = d.id
    LEFT JOIN users u ON po.created_by = u.id
    WHERE po.status = 'pending_approval' AND po.deleted_at IS NULL
";

// If user has approval limit, filter by amount
if ($can_approve && $approval_limit !== null) {
    $pending_sql .= " AND po.total_amount <= " . (float)$approval_limit;
}

$pending_sql .= " ORDER BY 
    CASE po.priority 
        WHEN 'urgent' THEN 1 
        WHEN 'high' THEN 2 
        WHEN 'normal' THEN 3 
        ELSE 4 
    END, po.submitted_at ASC";

$pending_orders = $pdo->query($pending_sql)->fetchAll(PDO::FETCH_ASSOC);

// Get recent approvals by current user
$my_approvals = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("
        SELECT poa.*, po.po_number, po.vendor_name, po.total_amount
        FROM purchase_order_approvals poa
        JOIN purchase_orders po ON poa.po_id = po.id
        WHERE poa.approved_by = ?
        ORDER BY poa.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $my_approvals = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Stats
$stats = $pdo->query("
    SELECT 
        SUM(CASE WHEN status = 'pending_approval' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'pending_approval' AND priority = 'urgent' THEN 1 ELSE 0 END) as urgent,
        SUM(CASE WHEN status = 'pending_approval' THEN total_amount ELSE 0 END) as pending_value
    FROM purchase_orders WHERE deleted_at IS NULL
")->fetch(PDO::FETCH_ASSOC);
?>

<style>
.stat-card { border-radius: 12px; padding: 1.25rem; color: white; margin-bottom: 1rem; }
.stat-card.warning { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
.stat-card.danger { background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%); }
.stat-card.info { background: linear-gradient(135deg, #17a2b8 0%, #6610f2 100%); }
.stat-number { font-size: 2rem; font-weight: bold; }

.priority-badge { font-size: 0.65rem; padding: 0.15rem 0.4rem; border-radius: 8px; }
.priority-urgent { background: #dc3545; color: white; animation: pulse 1s infinite; }
.priority-high { background: #fd7e14; color: white; }

.approval-card { border-left: 4px solid #6c757d; transition: all 0.2s; }
.approval-card:hover { border-left-color: #0d6efd; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
.approval-card.urgent { border-left-color: #dc3545; }
.approval-card.high { border-left-color: #fd7e14; }

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.6; }
}
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-check-double me-2 text-success"></i>PO Approvals</h3>
        <p class="text-muted mb-0">Review and approve pending purchase orders</p>
    </div>
    <a href="<?= url('resource-management/procurement/purchase-orders.php') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-list me-1"></i>All Purchase Orders
    </a>
</div>

<?php if (!$can_approve): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle me-2"></i>
    <strong>Note:</strong> You don't have permission to approve purchase orders. Contact your administrator to enable this feature.
</div>
<?php endif; ?>

<!-- Stats -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-card warning">
            <div class="stat-number"><?= number_format($stats['pending'] ?? 0) ?></div>
            <div>Pending Approval</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card danger">
            <div class="stat-number"><?= number_format($stats['urgent'] ?? 0) ?></div>
            <div>Urgent POs</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card info">
            <div class="stat-number">Rs. <?= number_format($stats['pending_value'] ?? 0, 0) ?></div>
            <div>Pending Value</div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Pending POs -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-clock me-2 text-warning"></i>Pending Purchase Orders</h5>
            </div>
            <div class="card-body">
                <?php if (empty($pending_orders)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-check-circle fa-4x mb-3 text-success d-block"></i>
                    <h5>All Caught Up!</h5>
                    <p>No pending purchase orders to approve.</p>
                </div>
                <?php else: ?>
                <?php foreach ($pending_orders as $po): ?>
                <div class="card approval-card mb-3 <?= $po['priority'] ?>">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-5">
                                <h5 class="mb-1">
                                    <a href="view-po.php?id=<?= $po['id'] ?>" class="text-decoration-none">
                                        <?= htmlspecialchars($po['po_number']) ?>
                                    </a>
                                    <?php if ($po['priority'] === 'urgent'): ?>
                                    <span class="priority-badge priority-urgent ms-2">URGENT</span>
                                    <?php elseif ($po['priority'] === 'high'): ?>
                                    <span class="priority-badge priority-high ms-2">HIGH</span>
                                    <?php endif; ?>
                                </h5>
                                <p class="mb-1 text-muted">
                                    <i class="fas fa-store me-1"></i><?= htmlspecialchars($po['vendor_display_name'] ?: $po['vendor_name'] ?: 'No Vendor') ?>
                                </p>
                                <?php if ($po['department_name']): ?>
                                <small class="text-muted"><i class="fas fa-building me-1"></i><?= htmlspecialchars($po['department_name']) ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-3 text-center">
                                <span class="badge bg-secondary"><?= $po['item_count'] ?> items</span>
                                <br><small class="text-muted">Submitted: <?= date('M d, Y', strtotime($po['submitted_at'] ?: $po['created_at'])) ?></small>
                            </div>
                            <div class="col-md-2 text-end">
                                <h4 class="mb-0 text-primary">Rs. <?= number_format($po['total_amount'], 0) ?></h4>
                            </div>
                            <div class="col-md-2 text-end">
                                <?php if ($can_approve): ?>
                                <a href="approve-po.php?id=<?= $po['id'] ?>" class="btn btn-success btn-sm">
                                    <i class="fas fa-check me-1"></i>Review
                                </a>
                                <?php else: ?>
                                <a href="view-po.php?id=<?= $po['id'] ?>" class="btn btn-info btn-sm">
                                    <i class="fas fa-eye me-1"></i>View
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- My Recent Approvals -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-history me-2"></i>My Recent Actions</h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($my_approvals)): ?>
                <div class="text-center text-muted py-4">
                    <p class="mb-0">No approval history yet.</p>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($my_approvals as $approval): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?= htmlspecialchars($approval['po_number']) ?></strong>
                                <br><small class="text-muted"><?= htmlspecialchars($approval['vendor_name'] ?: 'N/A') ?></small>
                            </div>
                            <div class="text-end">
                                <?php
                                $action_class = 'secondary';
                                if ($approval['action'] === 'approved') $action_class = 'success';
                                elseif ($approval['action'] === 'rejected') $action_class = 'danger';
                                elseif ($approval['action'] === 'partially_approved') $action_class = 'warning';
                                ?>
                                <span class="badge bg-<?= $action_class ?>"><?= ucfirst(str_replace('_', ' ', $approval['action'])) ?></span>
                                <br><small class="text-muted"><?= date('M d, H:i', strtotime($approval['created_at'])) ?></small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($can_approve): ?>
        <div class="card mt-4">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Your Approval Status</h6>
            </div>
            <div class="card-body">
                <p class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>You can approve purchase orders</p>
                <?php if ($approval_limit !== null): ?>
                <p class="mb-0"><i class="fas fa-rupee-sign me-2"></i>Limit: Rs. <?= number_format($approval_limit, 2) ?></p>
                <?php else: ?>
                <p class="mb-0"><i class="fas fa-infinity me-2"></i>No amount limit</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
