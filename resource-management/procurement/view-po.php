<?php
/**
 * View Purchase Order
 * /resource-management/procurement/view-po.php
 */
$title = "View Purchase Order";
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$pdo = getDatabaseConnection();
$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: purchase-orders.php');
    exit;
}

// Check if user can approve
$can_approve = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT can_approve_po FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $can_approve = (bool)$stmt->fetchColumn();
}

// Fetch PO
$stmt = $pdo->prepare("
    SELECT po.*,
           v.name as vendor_display_name, v.phone as vendor_phone, v.email as vendor_email,
           d.name as department_name,
           u.full_name as created_by_name,
           approver.full_name as approved_by_name
    FROM purchase_orders po
    LEFT JOIN companies v ON po.vendor_id = v.id
    LEFT JOIN departments d ON po.department_id = d.id
    LEFT JOIN users u ON po.created_by = u.id
    LEFT JOIN users approver ON po.final_approved_by = approver.id
    WHERE po.id = ? AND po.deleted_at IS NULL
");
$stmt->execute([$id]);
$po = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$po) {
    $_SESSION['flash_error'] = "Purchase Order not found.";
    header('Location: purchase-orders.php');
    exit;
}

// Fetch items
$stmt = $pdo->prepare("
    SELECT poi.*,
           p.name as product_name
    FROM purchase_order_items poi
    LEFT JOIN products p ON poi.product_id = p.id
    WHERE poi.po_id = ?
    ORDER BY poi.sort_order, poi.id
");
$stmt->execute([$id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch approval history
$stmt = $pdo->prepare("
    SELECT poa.*, u.full_name as approver_name
    FROM purchase_order_approvals poa
    LEFT JOIN users u ON poa.approved_by = u.id
    WHERE poa.po_id = ?
    ORDER BY poa.created_at DESC
");
$stmt->execute([$id]);
$approvals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Flash messages
$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<style>
.po-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 12px; padding: 25px; margin-bottom: 25px; }
.po-status { padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.85rem; font-weight: 500; }
.status-draft { background: rgba(255,255,255,0.2); }
.status-pending_approval { background: #ffc107; color: #000; }
.status-approved { background: #28a745; color: white; }
.status-rejected { background: #dc3545; color: white; }
.status-ordered { background: #17a2b8; color: white; }
.status-received { background: #20c997; color: white; }

.info-card { background: #f8f9fa; border-radius: 10px; padding: 20px; margin-bottom: 20px; }
.info-card h6 { color: #6c757d; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px; }

.item-status { padding: 0.2rem 0.5rem; border-radius: 10px; font-size: 0.7rem; }
.item-pending { background: #fff3cd; color: #856404; }
.item-approved { background: #d4edda; color: #155724; }
.item-rejected { background: #f8d7da; color: #721c24; }

.timeline { position: relative; padding-left: 30px; }
.timeline::before { content: ''; position: absolute; left: 10px; top: 0; bottom: 0; width: 2px; background: #dee2e6; }
.timeline-item { position: relative; padding-bottom: 20px; }
.timeline-item::before { content: ''; position: absolute; left: -24px; top: 5px; width: 10px; height: 10px; border-radius: 50%; background: #6c757d; }
.timeline-item.approved::before { background: #28a745; }
.timeline-item.rejected::before { background: #dc3545; }
.timeline-item.submitted::before { background: #17a2b8; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-3">
    <a href="<?= url('resource-management/procurement/purchase-orders.php') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i>Back to List
    </a>
    <div class="d-flex gap-2">
        <?php if ($po['status'] === 'draft'): ?>
        <a href="edit-po.php?id=<?= $id ?>" class="btn btn-warning btn-sm">
            <i class="fas fa-edit me-1"></i>Edit
        </a>
        <?php endif; ?>
        <?php if ($po['status'] === 'pending_approval' && $can_approve): ?>
        <a href="approve-po.php?id=<?= $id ?>" class="btn btn-success btn-sm">
            <i class="fas fa-check me-1"></i>Approve
        </a>
        <?php endif; ?>
        <?php if (in_array($po['status'], ['approved', 'ordered', 'partially_received'])): ?>
        <a href="grn.php?po_id=<?= $id ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-truck-loading me-1"></i>Receive Goods
        </a>
        <?php endif; ?>
        <a href="print-po.php?id=<?= $id ?>" class="btn btn-secondary btn-sm" target="_blank">
            <i class="fas fa-print me-1"></i>Print
        </a>
    </div>
</div>

<?php if ($flash_success): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($flash_success) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($flash_error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($flash_error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- PO Header -->
<div class="po-header">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h2 class="mb-2"><?= htmlspecialchars($po['po_number']) ?></h2>
            <p class="mb-0 opacity-75">
                <i class="fas fa-store me-2"></i><?= htmlspecialchars($po['vendor_display_name'] ?: $po['vendor_name'] ?: 'No Vendor') ?>
                <?php if ($po['department_name']): ?>
                <span class="mx-2">|</span>
                <i class="fas fa-building me-1"></i><?= htmlspecialchars($po['department_name']) ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="col-md-4 text-md-end">
            <span class="po-status status-<?= $po['status'] ?>"><?= ucwords(str_replace('_', ' ', $po['status'])) ?></span>
            <div class="mt-2 opacity-75">
                <small>Order Date: <?= date('M d, Y', strtotime($po['order_date'])) ?></small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Main Content -->
    <div class="col-lg-8">
        <!-- Items -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-boxes me-2"></i>Order Items</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Total</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($item['item_name']) ?></strong>
                                    <?php if ($item['brand'] || $item['model']): ?>
                                    <br><small class="text-muted">
                                        <?= $item['brand'] ? htmlspecialchars($item['brand']) : '' ?>
                                        <?= $item['model'] ? ' / ' . htmlspecialchars($item['model']) : '' ?>
                                    </small>
                                    <?php endif; ?>
                                    <?php if ($item['specifications']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($item['specifications']) ?></small>
                                    <?php endif; ?>
                                    <div class="mt-1">
                                        <?php if ($item['is_fixed_asset']): ?><span class="badge bg-secondary me-1">Fixed Asset</span><?php endif; ?>
                                        <?php if ($item['is_medical']): ?><span class="badge bg-danger me-1">Medical</span><?php endif; ?>
                                        <?php if ($item['is_it']): ?><span class="badge bg-info">IT</span><?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php if ($item['approved_quantity'] !== null && $item['approved_quantity'] != $item['requested_quantity']): ?>
                                    <span class="text-decoration-line-through text-muted"><?= $item['requested_quantity'] ?></span>
                                    <strong class="text-success"><?= $item['approved_quantity'] ?></strong>
                                    <?php else: ?>
                                    <?= $item['quantity'] ?>
                                    <?php endif; ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($item['unit']) ?></small>
                                    <?php if ($item['received_quantity'] > 0): ?>
                                    <br><small class="text-success"><i class="fas fa-check me-1"></i><?= $item['received_quantity'] ?> received</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">Rs. <?= number_format($item['unit_price'], 2) ?></td>
                                <td class="text-end"><strong>Rs. <?= number_format($item['line_total'], 2) ?></strong></td>
                                <td class="text-center">
                                    <span class="item-status item-<?= $item['status'] ?>"><?= ucfirst($item['status']) ?></span>
                                    <?php if ($item['rejection_reason']): ?>
                                    <br><small class="text-danger"><?= htmlspecialchars($item['rejection_reason']) ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="4" class="text-end"><strong>Subtotal:</strong></td>
                                <td class="text-end"><strong>Rs. <?= number_format($po['subtotal'], 2) ?></strong></td>
                                <td></td>
                            </tr>
                            <?php if ($po['discount_amount'] > 0): ?>
                            <tr>
                                <td colspan="4" class="text-end">Discount (<?= $po['discount_percent'] ?>%):</td>
                                <td class="text-end text-danger">- Rs. <?= number_format($po['discount_amount'], 2) ?></td>
                                <td></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($po['tax_amount'] > 0): ?>
                            <tr>
                                <td colspan="4" class="text-end">Tax (<?= $po['tax_percent'] ?>%):</td>
                                <td class="text-end">Rs. <?= number_format($po['tax_amount'], 2) ?></td>
                                <td></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($po['shipping_cost'] > 0): ?>
                            <tr>
                                <td colspan="4" class="text-end">Shipping:</td>
                                <td class="text-end">Rs. <?= number_format($po['shipping_cost'], 2) ?></td>
                                <td></td>
                            </tr>
                            <?php endif; ?>
                            <tr class="fw-bold">
                                <td colspan="4" class="text-end">Total:</td>
                                <td class="text-end text-primary fs-5">Rs. <?= number_format($po['total_amount'], 2) ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Notes -->
        <?php if ($po['notes'] || $po['internal_notes']): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-sticky-note me-2"></i>Notes</h5>
            </div>
            <div class="card-body">
                <?php if ($po['notes']): ?>
                <p class="mb-2"><?= nl2br(htmlspecialchars($po['notes'])) ?></p>
                <?php endif; ?>
                <?php if ($po['internal_notes']): ?>
                <div class="alert alert-warning mb-0">
                    <strong>Internal Notes:</strong><br>
                    <?= nl2br(htmlspecialchars($po['internal_notes'])) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Vendor Info -->
        <div class="info-card">
            <h6><i class="fas fa-store me-2"></i>Vendor Information</h6>
            <p class="mb-1"><strong><?= htmlspecialchars($po['vendor_display_name'] ?: $po['vendor_name'] ?: 'N/A') ?></strong></p>
            <?php if ($po['vendor_contact'] || $po['vendor_phone']): ?>
            <p class="mb-1"><i class="fas fa-phone me-2 text-muted"></i><?= htmlspecialchars($po['vendor_contact'] ?: $po['vendor_phone']) ?></p>
            <?php endif; ?>
            <?php if ($po['vendor_email']): ?>
            <p class="mb-1"><i class="fas fa-envelope me-2 text-muted"></i><?= htmlspecialchars($po['vendor_email']) ?></p>
            <?php endif; ?>
            <?php if ($po['vendor_address']): ?>
            <p class="mb-0"><i class="fas fa-map-marker-alt me-2 text-muted"></i><?= htmlspecialchars($po['vendor_address']) ?></p>
            <?php endif; ?>
        </div>
        
        <!-- Order Info -->
        <div class="info-card">
            <h6><i class="fas fa-info-circle me-2"></i>Order Details</h6>
            <div class="row">
                <div class="col-6 mb-2">
                    <small class="text-muted">Priority</small>
                    <p class="mb-0"><strong><?= ucfirst($po['priority']) ?></strong></p>
                </div>
                <div class="col-6 mb-2">
                    <small class="text-muted">Expected Delivery</small>
                    <p class="mb-0"><strong><?= $po['expected_delivery_date'] ? date('M d, Y', strtotime($po['expected_delivery_date'])) : 'N/A' ?></strong></p>
                </div>
                <?php if ($po['payment_terms']): ?>
                <div class="col-6 mb-2">
                    <small class="text-muted">Payment Terms</small>
                    <p class="mb-0"><?= htmlspecialchars($po['payment_terms']) ?></p>
                </div>
                <?php endif; ?>
                <?php if ($po['delivery_terms']): ?>
                <div class="col-6 mb-2">
                    <small class="text-muted">Delivery Terms</small>
                    <p class="mb-0"><?= htmlspecialchars($po['delivery_terms']) ?></p>
                </div>
                <?php endif; ?>
            </div>
            <?php if ($po['delivery_address']): ?>
            <div class="mt-2">
                <small class="text-muted">Delivery Address</small>
                <p class="mb-0"><?= nl2br(htmlspecialchars($po['delivery_address'])) ?></p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Approval History -->
        <div class="info-card">
            <h6><i class="fas fa-history me-2"></i>Approval History</h6>
            <?php if (empty($approvals)): ?>
            <p class="text-muted mb-0">No approval history yet.</p>
            <?php else: ?>
            <div class="timeline">
                <?php foreach ($approvals as $approval): ?>
                <div class="timeline-item <?= $approval['action'] ?>">
                    <strong><?= ucfirst($approval['action']) ?></strong>
                    <br><small class="text-muted"><?= htmlspecialchars($approval['approver_name'] ?? 'System') ?></small>
                    <br><small class="text-muted"><?= date('M d, Y H:i', strtotime($approval['created_at'])) ?></small>
                    <?php if ($approval['remarks']): ?>
                    <p class="mb-0 mt-1 small"><?= htmlspecialchars($approval['remarks']) ?></p>
                    <?php endif; ?>
                    <?php if ($approval['original_quantity'] && $approval['approved_quantity']): ?>
                    <small class="text-info">Qty: <?= $approval['original_quantity'] ?> → <?= $approval['approved_quantity'] ?></small>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Created Info -->
        <div class="info-card">
            <h6><i class="fas fa-user me-2"></i>Created By</h6>
            <p class="mb-1"><strong><?= htmlspecialchars($po['created_by_name'] ?? 'N/A') ?></strong></p>
            <small class="text-muted"><?= date('M d, Y H:i', strtotime($po['created_at'])) ?></small>
            <?php if ($po['approved_by_name']): ?>
            <hr>
            <h6><i class="fas fa-check-circle me-2"></i>Approved By</h6>
            <p class="mb-1"><strong><?= htmlspecialchars($po['approved_by_name']) ?></strong></p>
            <small class="text-muted"><?= date('M d, Y H:i', strtotime($po['approved_at'])) ?></small>
            <?php endif; ?>
        </div>
    </div>
</div>
