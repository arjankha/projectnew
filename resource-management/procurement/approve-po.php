<?php
/**
 * Approve Purchase Order
 * /resource-management/procurement/approve-po.php
 * Supports partial approval - can modify quantities, remove items, add remarks
 */
$title = "Approve Purchase Order";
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
$approval_limit = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT can_approve_po, po_approval_limit FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $can_approve = (bool)$user['can_approve_po'];
    $approval_limit = $user['po_approval_limit'];
}

if (!$can_approve) {
    $_SESSION['flash_error'] = "You don't have permission to approve purchase orders.";
    header('Location: view-po.php?id=' . $id);
    exit;
}

// Fetch PO
$stmt = $pdo->prepare("
    SELECT po.*,
           v.name as vendor_display_name,
           d.name as department_name,
           u.full_name as created_by_name
    FROM purchase_orders po
    LEFT JOIN companies v ON po.vendor_id = v.id
    LEFT JOIN departments d ON po.department_id = d.id
    LEFT JOIN users u ON po.created_by = u.id
    WHERE po.id = ? AND po.deleted_at IS NULL
");
$stmt->execute([$id]);
$po = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$po) {
    $_SESSION['flash_error'] = "Purchase Order not found.";
    header('Location: purchase-orders.php');
    exit;
}

if ($po['status'] !== 'pending_approval') {
    $_SESSION['flash_error'] = "This purchase order is not pending approval.";
    header('Location: view-po.php?id=' . $id);
    exit;
}

// Check approval limit
if ($approval_limit !== null && $po['total_amount'] > $approval_limit) {
    $_SESSION['flash_error'] = "This PO amount (Rs. " . number_format($po['total_amount'], 2) . ") exceeds your approval limit (Rs. " . number_format($approval_limit, 2) . ").";
    header('Location: view-po.php?id=' . $id);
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

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['approval_action'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '');
    
    if (empty($remarks) && $action !== 'approve_all') {
        $error = "Remarks are required for partial approval or rejection.";
    } else {
        try {
            $pdo->beginTransaction();
            
            if ($action === 'reject') {
                // Reject entire PO
                $stmt = $pdo->prepare("
                    UPDATE purchase_orders SET 
                    status = 'rejected', 
                    updated_by = ?,
                    updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$_SESSION['user_id'], $id]);
                
                // Update all items
                $stmt = $pdo->prepare("UPDATE purchase_order_items SET status = 'rejected', rejection_reason = ? WHERE po_id = ?");
                $stmt->execute([$remarks, $id]);
                
                // Log approval
                $stmt = $pdo->prepare("
                    INSERT INTO purchase_order_approvals (po_id, approved_by, action, remarks, original_amount, approved_amount, created_at)
                    VALUES (?, ?, 'rejected', ?, ?, 0, NOW())
                ");
                $stmt->execute([$id, $_SESSION['user_id'], $remarks, $po['total_amount']]);
                
                $pdo->commit();
                $_SESSION['flash_success'] = "Purchase Order rejected.";
                header('Location: view-po.php?id=' . $id);
                exit;
                
            } else {
                // Process each item for approval
                $item_approvals = $_POST['items'] ?? [];
                $has_approved = false;
                $has_rejected = false;
                $new_subtotal = 0;
                
                foreach ($items as $item) {
                    $item_id = $item['id'];
                    $item_action = $item_approvals[$item_id]['action'] ?? 'approve';
                    $approved_qty = (int)($item_approvals[$item_id]['quantity'] ?? $item['quantity']);
                    $item_remarks = trim($item_approvals[$item_id]['remarks'] ?? '');
                    
                    if ($item_action === 'reject') {
                        // Reject item
                        $stmt = $pdo->prepare("
                            UPDATE purchase_order_items SET 
                            status = 'rejected',
                            approved_quantity = 0,
                            rejection_reason = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$item_remarks ?: $remarks, $item_id]);
                        $has_rejected = true;
                        
                        // Log item rejection
                        $stmt = $pdo->prepare("
                            INSERT INTO purchase_order_approvals 
                            (po_id, po_item_id, approved_by, action, original_quantity, approved_quantity, remarks, created_at)
                            VALUES (?, ?, ?, 'rejected', ?, 0, ?, NOW())
                        ");
                        $stmt->execute([$id, $item_id, $_SESSION['user_id'], $item['quantity'], $item_remarks ?: $remarks]);
                        
                    } else {
                        // Approve item (full or partial)
                        $approved_qty = min($approved_qty, $item['quantity']); // Can't approve more than requested
                        $approved_qty = max(0, $approved_qty); // Can't be negative
                        
                        if ($approved_qty == 0) {
                            // Treat as rejection
                            $stmt = $pdo->prepare("
                                UPDATE purchase_order_items SET 
                                status = 'rejected',
                                approved_quantity = 0,
                                rejection_reason = ?
                                WHERE id = ?
                            ");
                            $stmt->execute([$item_remarks ?: 'Quantity reduced to zero', $item_id]);
                            $has_rejected = true;
                        } else {
                            $new_line_total = $approved_qty * $item['unit_price'];
                            $new_subtotal += $new_line_total;
                            
                            $item_status = ($approved_qty < $item['quantity']) ? 'partially_approved' : 'approved';
                            
                            $stmt = $pdo->prepare("
                                UPDATE purchase_order_items SET 
                                status = ?,
                                approved_quantity = ?,
                                line_total = ?,
                                notes = CONCAT(IFNULL(notes, ''), ?)
                                WHERE id = ?
                            ");
                            $approval_note = $item_remarks ? "\n[Approval: $item_remarks]" : '';
                            $stmt->execute([$item_status, $approved_qty, $new_line_total, $approval_note, $item_id]);
                            $has_approved = true;
                            
                            // Log if quantity changed
                            if ($approved_qty != $item['quantity']) {
                                $stmt = $pdo->prepare("
                                    INSERT INTO purchase_order_approvals 
                                    (po_id, po_item_id, approved_by, action, original_quantity, approved_quantity, remarks, created_at)
                                    VALUES (?, ?, ?, 'partially_approved', ?, ?, ?, NOW())
                                ");
                                $stmt->execute([$id, $item_id, $_SESSION['user_id'], $item['quantity'], $approved_qty, $item_remarks ?: $remarks]);
                            }
                        }
                    }
                }
                
                // Determine overall PO status
                if (!$has_approved && $has_rejected) {
                    $po_status = 'rejected';
                } elseif ($has_approved && $has_rejected) {
                    $po_status = 'partially_approved';
                } else {
                    $po_status = 'approved';
                }
                
                // Recalculate totals
                $discount_amount = $new_subtotal * ($po['discount_percent'] / 100);
                $after_discount = $new_subtotal - $discount_amount;
                $tax_amount = $after_discount * ($po['tax_percent'] / 100);
                $new_total = $after_discount + $tax_amount + $po['shipping_cost'];
                
                // Update PO
                $stmt = $pdo->prepare("
                    UPDATE purchase_orders SET 
                    status = ?,
                    subtotal = ?,
                    discount_amount = ?,
                    tax_amount = ?,
                    total_amount = ?,
                    approved_at = NOW(),
                    final_approved_by = ?,
                    updated_by = ?,
                    updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([
                    $po_status, $new_subtotal, $discount_amount, $tax_amount, $new_total,
                    $_SESSION['user_id'], $_SESSION['user_id'], $id
                ]);
                
                // Log overall approval
                $stmt = $pdo->prepare("
                    INSERT INTO purchase_order_approvals 
                    (po_id, approved_by, action, original_amount, approved_amount, remarks, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$id, $_SESSION['user_id'], $po_status, $po['total_amount'], $new_total, $remarks]);
                
                $pdo->commit();
                $_SESSION['flash_success'] = "Purchase Order " . str_replace('_', ' ', $po_status) . " successfully!";
                header('Location: view-po.php?id=' . $id);
                exit;
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<style>
.po-summary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 12px; padding: 20px; }
.item-row { background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 10px; }
.item-row.rejected { background: #fff5f5; border-left: 4px solid #dc3545; }
.item-row.modified { background: #fffbeb; border-left: 4px solid #ffc107; }
.qty-input { width: 80px; text-align: center; }
.action-select { width: 120px; }
.original-qty { text-decoration: line-through; color: #6c757d; font-size: 0.85rem; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-check-double me-2 text-success"></i>Approve Purchase Order</h3>
        <p class="text-muted mb-0">Review and approve/reject items</p>
    </div>
    <a href="<?= url('resource-management/procurement/view-po.php?id=' . $id) ?>" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i>Back to PO
    </a>
</div>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- PO Summary -->
<div class="po-summary mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h4 class="mb-1"><?= htmlspecialchars($po['po_number']) ?></h4>
            <p class="mb-0 opacity-75">
                <i class="fas fa-store me-2"></i><?= htmlspecialchars($po['vendor_display_name'] ?: $po['vendor_name']) ?>
            </p>
        </div>
        <div class="col-md-6 text-md-end">
            <h3 class="mb-0">Rs. <?= number_format($po['total_amount'], 2) ?></h3>
            <small class="opacity-75"><?= count($items) ?> items | <?= date('M d, Y', strtotime($po['order_date'])) ?></small>
        </div>
    </div>
</div>

<form method="POST" id="approvalForm">
    <div class="row">
        <div class="col-lg-8">
            <!-- Items for Approval -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Items for Approval</h5>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="approveAll()">
                            <i class="fas fa-check-double me-1"></i>Approve All
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="rejectAll()">
                            <i class="fas fa-times me-1"></i>Reject All
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php foreach ($items as $i => $item): ?>
                    <div class="item-row" id="item-row-<?= $item['id'] ?>" data-item-id="<?= $item['id'] ?>">
                        <div class="row align-items-center">
                            <div class="col-md-5">
                                <strong><?= htmlspecialchars($item['item_name']) ?></strong>
                                <?php if ($item['brand'] || $item['model']): ?>
                                <br><small class="text-muted">
                                    <?= $item['brand'] ? htmlspecialchars($item['brand']) : '' ?>
                                    <?= $item['model'] ? ' / ' . htmlspecialchars($item['model']) : '' ?>
                                </small>
                                <?php endif; ?>
                                <div class="mt-1">
                                    <?php if ($item['is_fixed_asset']): ?><span class="badge bg-secondary me-1">Fixed</span><?php endif; ?>
                                    <?php if ($item['is_medical']): ?><span class="badge bg-danger me-1">Medical</span><?php endif; ?>
                                    <?php if ($item['is_it']): ?><span class="badge bg-info">IT</span><?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-2 text-center">
                                <label class="form-label small text-muted mb-1">Quantity</label>
                                <div>
                                    <span class="original-qty d-none" id="orig-qty-<?= $item['id'] ?>"><?= $item['quantity'] ?></span>
                                    <input type="number" 
                                           name="items[<?= $item['id'] ?>][quantity]" 
                                           class="form-control form-control-sm qty-input item-qty"
                                           data-original="<?= $item['quantity'] ?>"
                                           data-price="<?= $item['unit_price'] ?>"
                                           value="<?= $item['quantity'] ?>" 
                                           min="0" 
                                           max="<?= $item['quantity'] ?>">
                                </div>
                                <small class="text-muted"><?= $item['unit'] ?></small>
                            </div>
                            <div class="col-md-2 text-end">
                                <label class="form-label small text-muted mb-1">Unit Price</label>
                                <div>Rs. <?= number_format($item['unit_price'], 2) ?></div>
                                <small class="text-muted item-total">Total: Rs. <?= number_format($item['line_total'], 2) ?></small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted mb-1">Action</label>
                                <select name="items[<?= $item['id'] ?>][action]" class="form-select form-select-sm action-select item-action">
                                    <option value="approve">✓ Approve</option>
                                    <option value="reject">✗ Reject</option>
                                </select>
                                <input type="text" 
                                       name="items[<?= $item['id'] ?>][remarks]" 
                                       class="form-control form-control-sm mt-2 item-remarks" 
                                       placeholder="Item remarks (optional)">
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Approval Summary -->
            <div class="card sticky-top" style="top: 80px;">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-calculator me-2"></i>Approval Summary</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Original Total:</span>
                        <span class="text-muted">Rs. <?= number_format($po['total_amount'], 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Approved Subtotal:</span>
                        <strong id="approvedSubtotal">Rs. <?= number_format($po['subtotal'], 2) ?></strong>
                    </div>
                    <?php if ($po['discount_percent'] > 0): ?>
                    <div class="d-flex justify-content-between mb-2 text-muted">
                        <span>Discount (<?= $po['discount_percent'] ?>%):</span>
                        <span id="approvedDiscount">- Rs. <?= number_format($po['discount_amount'], 2) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($po['tax_percent'] > 0): ?>
                    <div class="d-flex justify-content-between mb-2 text-muted">
                        <span>Tax (<?= $po['tax_percent'] ?>%):</span>
                        <span id="approvedTax">Rs. <?= number_format($po['tax_amount'], 2) ?></span>
                    </div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Approved Total:</span>
                        <span class="text-primary" id="approvedTotal">Rs. <?= number_format($po['total_amount'], 2) ?></span>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <label class="form-label">Approval Remarks <span class="text-danger">*</span></label>
                        <textarea name="remarks" id="remarks" class="form-control" rows="3" placeholder="Enter your remarks for this approval..." required></textarea>
                        <small class="text-muted">Required for partial approval or rejection</small>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" name="approval_action" value="approve" class="btn btn-success">
                            <i class="fas fa-check me-2"></i>Approve PO
                        </button>
                        <button type="submit" name="approval_action" value="reject" class="btn btn-danger">
                            <i class="fas fa-times me-2"></i>Reject Entire PO
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
const discountPercent = <?= $po['discount_percent'] ?>;
const taxPercent = <?= $po['tax_percent'] ?>;
const shippingCost = <?= $po['shipping_cost'] ?>;

$(document).ready(function() {
    // Bind events
    $('.item-qty').on('input', updateItemRow);
    $('.item-action').on('change', updateItemRow);
    
    updateTotals();
});

function updateItemRow() {
    const row = $(this).closest('.item-row');
    const itemId = row.data('item-id');
    const action = row.find('.item-action').val();
    const qtyInput = row.find('.item-qty');
    const originalQty = parseInt(qtyInput.data('original'));
    const currentQty = parseInt(qtyInput.val()) || 0;
    const price = parseFloat(qtyInput.data('price'));
    
    // Update row styling
    row.removeClass('rejected modified');
    if (action === 'reject') {
        row.addClass('rejected');
        qtyInput.prop('disabled', true).val(0);
    } else {
        qtyInput.prop('disabled', false);
        if (currentQty < originalQty) {
            row.addClass('modified');
            $('#orig-qty-' + itemId).removeClass('d-none');
        } else {
            $('#orig-qty-' + itemId).addClass('d-none');
        }
    }
    
    // Update line total display
    const lineTotal = (action === 'reject') ? 0 : (currentQty * price);
    row.find('.item-total').text('Total: Rs. ' + lineTotal.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    
    updateTotals();
}

function updateTotals() {
    let subtotal = 0;
    
    $('.item-row').each(function() {
        const action = $(this).find('.item-action').val();
        if (action !== 'reject') {
            const qty = parseInt($(this).find('.item-qty').val()) || 0;
            const price = parseFloat($(this).find('.item-qty').data('price'));
            subtotal += (qty * price);
        }
    });
    
    const discountAmount = subtotal * (discountPercent / 100);
    const afterDiscount = subtotal - discountAmount;
    const taxAmount = afterDiscount * (taxPercent / 100);
    const total = afterDiscount + taxAmount + shippingCost;
    
    $('#approvedSubtotal').text('Rs. ' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    $('#approvedDiscount').text('- Rs. ' + discountAmount.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    $('#approvedTax').text('Rs. ' + taxAmount.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    $('#approvedTotal').text('Rs. ' + total.toLocaleString('en-IN', {minimumFractionDigits: 2}));
}

function approveAll() {
    $('.item-action').val('approve').trigger('change');
    $('.item-qty').each(function() {
        $(this).val($(this).data('original')).prop('disabled', false).trigger('input');
    });
}

function rejectAll() {
    $('.item-action').val('reject').trigger('change');
}

// Form validation
$('#approvalForm').on('submit', function(e) {
    const action = $(document.activeElement).val();
    const remarks = $('#remarks').val().trim();
    
    // Check if any modifications were made
    let hasModifications = false;
    let hasRejections = false;
    
    $('.item-row').each(function() {
        const itemAction = $(this).find('.item-action').val();
        const qty = parseInt($(this).find('.item-qty').val()) || 0;
        const originalQty = parseInt($(this).find('.item-qty').data('original'));
        
        if (itemAction === 'reject') hasRejections = true;
        if (qty < originalQty) hasModifications = true;
    });
    
    // Require remarks for partial approval or rejection
    if ((hasModifications || hasRejections || action === 'reject') && !remarks) {
        e.preventDefault();
        alert('Please provide remarks for partial approval or rejection.');
        $('#remarks').focus();
        return false;
    }
    
    return true;
});
</script>
