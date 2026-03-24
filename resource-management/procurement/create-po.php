<?php
/**
 * Create Purchase Order
 * /resource-management/procurement/create-po.php
 */
$title = "Create Purchase Order";
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$pdo = getDatabaseConnection();
$message = '';
$error = '';

// Get settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('po_prefix', 'po_number_length', 'require_po_approval')");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if (in_array($action, ['save_draft', 'submit_approval'])) {
        try {
            $pdo->beginTransaction();
            
            // Generate PO Number
            $prefix = $settings['po_prefix'] ?? 'PO-';
            $length = (int)($settings['po_number_length'] ?? 5);
            $year = date('Y');
            $month = date('m');
            
            $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING_INDEX(po_number, '-', -1) AS UNSIGNED)) as max_num FROM purchase_orders WHERE po_number LIKE '{$prefix}{$year}{$month}-%'");
            $max_num = $stmt->fetchColumn() ?: 0;
            $po_number = $prefix . $year . $month . '-' . str_pad($max_num + 1, $length, '0', STR_PAD_LEFT);
            
            // PO details
            $vendor_id = !empty($_POST['vendor_id']) ? (int)$_POST['vendor_id'] : null;
            $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
            $order_date = !empty($_POST['order_date']) ? $_POST['order_date'] : date('Y-m-d');
            $expected_delivery_date = !empty($_POST['expected_delivery_date']) ? $_POST['expected_delivery_date'] : null;
            $priority = $_POST['priority'] ?? 'normal';
            $payment_terms = trim($_POST['payment_terms'] ?? '');
            $delivery_terms = trim($_POST['delivery_terms'] ?? '');
            $notes = trim($_POST['notes'] ?? '');
            $delivery_address = trim($_POST['delivery_address'] ?? '');
            
            // Get vendor info
            $vendor_name = '';
            $vendor_contact = '';
            $vendor_address = '';
            if ($vendor_id) {
                $stmt = $pdo->prepare("SELECT name, phone, address FROM companies WHERE id = ?");
                $stmt->execute([$vendor_id]);
                $vendor = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($vendor) {
                    $vendor_name = $vendor['name'];
                    $vendor_contact = $vendor['phone'];
                    $vendor_address = $vendor['address'];
                }
            }
            
            // Set status
            $status = ($action === 'submit_approval') ? 'pending_approval' : 'draft';
            $submitted_at = ($action === 'submit_approval') ? date('Y-m-d H:i:s') : null;
            
            // Insert PO
            $stmt = $pdo->prepare("
                INSERT INTO purchase_orders 
                (po_number, vendor_id, vendor_name, vendor_contact, vendor_address,
                 order_date, expected_delivery_date, delivery_address, department_id,
                 priority, payment_terms, delivery_terms, notes, status,
                 created_by, submitted_at, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $po_number, $vendor_id, $vendor_name, $vendor_contact, $vendor_address,
                $order_date, $expected_delivery_date, $delivery_address, $department_id,
                $priority, $payment_terms, $delivery_terms, $notes, $status,
                $_SESSION['user_id'] ?? null, $submitted_at
            ]);
            $po_id = $pdo->lastInsertId();
            
            // Process items
            $items = $_POST['items'] ?? [];
            $subtotal = 0;
            
            foreach ($items as $item) {
                $item_name = trim($item['name'] ?? '');
                if (empty($item_name)) continue;
                
                $product_id = !empty($item['product_id']) ? (int)$item['product_id'] : null;
                $category_id = !empty($item['category_id']) ? (int)$item['category_id'] : null;
                $brand = trim($item['brand'] ?? '');
                $model = trim($item['model'] ?? '');
                $specifications = trim($item['specifications'] ?? '');
                $quantity = max(1, (int)($item['quantity'] ?? 1));
                $unit = trim($item['unit'] ?? 'pcs');
                $unit_price = (float)($item['unit_price'] ?? 0);
                $line_total = $quantity * $unit_price;
                $warranty_months = (int)($item['warranty_months'] ?? 0);
                $is_fixed_asset = isset($item['is_fixed_asset']) ? 1 : 0;
                $is_medical = isset($item['is_medical']) ? 1 : 0;
                $is_it = isset($item['is_it']) ? 1 : 0;
                $item_notes = trim($item['notes'] ?? '');
                
                $stmt = $pdo->prepare("
                    INSERT INTO purchase_order_items 
                    (po_id, product_id, category_id, item_name, item_description, specifications,
                     brand, model, quantity, requested_quantity, unit, unit_price, line_total,
                     warranty_months, is_fixed_asset, is_medical, is_it, notes, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
                ");
                $stmt->execute([
                    $po_id, $product_id, $category_id, $item_name, $specifications, $specifications,
                    $brand, $model, $quantity, $quantity, $unit, $unit_price, $line_total,
                    $warranty_months, $is_fixed_asset, $is_medical, $is_it, $item_notes
                ]);
                
                $subtotal += $line_total;
            }
            
            // Calculate totals
            $discount_percent = (float)($_POST['discount_percent'] ?? 0);
            $discount_amount = $subtotal * ($discount_percent / 100);
            $tax_percent = (float)($_POST['tax_percent'] ?? 0);
            $after_discount = $subtotal - $discount_amount;
            $tax_amount = $after_discount * ($tax_percent / 100);
            $shipping_cost = (float)($_POST['shipping_cost'] ?? 0);
            $total_amount = $after_discount + $tax_amount + $shipping_cost;
            
            // Update PO totals
            $stmt = $pdo->prepare("
                UPDATE purchase_orders SET 
                subtotal = ?, discount_percent = ?, discount_amount = ?,
                tax_percent = ?, tax_amount = ?, shipping_cost = ?, total_amount = ?
                WHERE id = ?
            ");
            $stmt->execute([$subtotal, $discount_percent, $discount_amount, $tax_percent, $tax_amount, $shipping_cost, $total_amount, $po_id]);
            
            // Log approval submission if submitted
            if ($action === 'submit_approval') {
                $stmt = $pdo->prepare("
                    INSERT INTO purchase_order_approvals (po_id, approved_by, action, remarks, created_at)
                    VALUES (?, ?, 'submitted', 'Purchase order submitted for approval', NOW())
                ");
                $stmt->execute([$po_id, $_SESSION['user_id'] ?? null]);
            }
            
            $pdo->commit();
            
            $_SESSION['flash_success'] = "Purchase Order $po_number created successfully!";
            header('Location: view-po.php?id=' . $po_id);
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Fetch dropdown data
$vendors = $pdo->query("
    SELECT id, name, phone, address, type FROM companies 
    WHERE type IN ('vendor', 'supplier', 'manufacturer') AND deleted_at IS NULL 
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

$products = $pdo->query("
    SELECT p.id, p.name, p.model, p.unit, pc.name as category_name, pc.is_medical, pc.is_it, pc.is_fixed_asset
    FROM products p
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    WHERE p.deleted_at IS NULL AND p.is_active = 1
    ORDER BY p.name
")->fetchAll(PDO::FETCH_ASSOC);

$categories = $pdo->query("
    SELECT id, name, icon, color, is_medical, is_it, is_fixed_asset 
    FROM product_categories 
    WHERE deleted_at IS NULL AND is_active = 1 
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

$departments = $pdo->query("
    SELECT id, name, short_name FROM departments 
    WHERE type = 'department' AND deleted_at IS NULL 
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.item-row { background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 10px; position: relative; }
.item-row:hover { background: #e9ecef; }
.remove-item { position: absolute; top: 10px; right: 10px; }
.summary-panel { background: #f8f9fa; border-radius: 12px; padding: 20px; position: sticky; top: 80px; }
.summary-item { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #dee2e6; }
.summary-total { font-size: 1.25rem; font-weight: bold; margin-top: 10px; padding-top: 10px; border-top: 2px solid #0d6efd; }
.vendor-info { background: #e3f2fd; border-radius: 8px; padding: 15px; margin-top: 10px; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-file-invoice me-2 text-primary"></i>Create Purchase Order</h3>
        <p class="text-muted mb-0">Create a new purchase order for vendor</p>
    </div>
    <a href="<?= url('resource-management/procurement/purchase-orders.php') ?>" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i>Back to List
    </a>
</div>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form method="POST" id="poForm">
    <div class="row">
        <!-- Main Form -->
        <div class="col-lg-8">
            <!-- Vendor & Order Details -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-store me-2"></i>Vendor & Order Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vendor / Supplier <span class="text-danger">*</span></label>
                            <select name="vendor_id" id="vendor_id" class="form-select select2" required>
                                <option value="">— Select Vendor —</option>
                                <?php foreach ($vendors as $v): ?>
                                <option value="<?= $v['id'] ?>" 
                                        data-phone="<?= htmlspecialchars($v['phone'] ?? '') ?>"
                                        data-address="<?= htmlspecialchars($v['address'] ?? '') ?>">
                                    <?= htmlspecialchars($v['name']) ?> (<?= ucfirst($v['type']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="vendorInfo" class="vendor-info d-none">
                                <small class="text-muted">
                                    <i class="fas fa-phone me-1"></i><span id="vendorPhone"></span><br>
                                    <i class="fas fa-map-marker-alt me-1"></i><span id="vendorAddress"></span>
                                </small>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <select name="department_id" id="department_id" class="form-select select2">
                                <option value="">— Select Department —</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Order Date <span class="text-danger">*</span></label>
                            <input type="date" name="order_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Expected Delivery</label>
                            <input type="date" name="expected_delivery_date" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select">
                                <option value="low">Low</option>
                                <option value="normal" selected>Normal</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Terms</label>
                            <input type="text" name="payment_terms" class="form-control" placeholder="e.g., Net 30, COD">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Delivery Terms</label>
                            <input type="text" name="delivery_terms" class="form-control" placeholder="e.g., FOB, CIF">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Delivery Address</label>
                        <textarea name="delivery_address" class="form-control" rows="2" placeholder="Delivery location address"></textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Items -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-boxes me-2"></i>Order Items</h5>
                    <button type="button" class="btn btn-success btn-sm" id="addItemBtn">
                        <i class="fas fa-plus me-1"></i>Add Item
                    </button>
                </div>
                <div class="card-body" id="itemsContainer">
                    <div class="text-center text-muted py-4" id="noItemsMessage">
                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                        <p>No items added yet. Click "Add Item" to start.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Summary Panel -->
        <div class="col-lg-4">
            <div class="summary-panel">
                <h5><i class="fas fa-calculator me-2"></i>Order Summary</h5>
                
                <div class="summary-item">
                    <span>Subtotal:</span>
                    <span id="summarySubtotal">Rs. 0.00</span>
                </div>
                
                <div class="row mb-2 mt-3">
                    <div class="col-6">
                        <label class="form-label small">Discount %</label>
                        <input type="number" name="discount_percent" id="discountPercent" class="form-control form-control-sm" value="0" min="0" max="100" step="0.01">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Discount Amount</label>
                        <input type="text" id="discountAmount" class="form-control form-control-sm" readonly value="Rs. 0.00">
                    </div>
                </div>
                
                <div class="row mb-2">
                    <div class="col-6">
                        <label class="form-label small">Tax %</label>
                        <input type="number" name="tax_percent" id="taxPercent" class="form-control form-control-sm" value="0" min="0" max="100" step="0.01">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Tax Amount</label>
                        <input type="text" id="taxAmount" class="form-control form-control-sm" readonly value="Rs. 0.00">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label small">Shipping Cost</label>
                    <input type="number" name="shipping_cost" id="shippingCost" class="form-control form-control-sm" value="0" min="0" step="0.01">
                </div>
                
                <div class="summary-total d-flex justify-content-between">
                    <span>Total:</span>
                    <span id="summaryTotal">Rs. 0.00</span>
                </div>
                
                <div class="mt-4">
                    <button type="submit" name="action" value="save_draft" class="btn btn-secondary w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Save as Draft
                    </button>
                    <button type="submit" name="action" value="submit_approval" class="btn btn-primary w-100">
                        <i class="fas fa-paper-plane me-2"></i>Submit for Approval
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Item Template -->
<template id="itemTemplate">
    <div class="item-row" data-index="__INDEX__">
        <button type="button" class="btn btn-sm btn-danger remove-item" onclick="removeItem(this)">
            <i class="fas fa-times"></i>
        </button>
        
        <div class="row">
            <div class="col-md-5 mb-3">
                <label class="form-label">Item Name <span class="text-danger">*</span></label>
                <input type="text" name="items[__INDEX__][name]" class="form-control item-name" required placeholder="Enter item name">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Link to Product</label>
                <select name="items[__INDEX__][product_id]" class="form-select item-product">
                    <option value="">— Optional —</option>
                    <?php foreach ($products as $prod): ?>
                    <option value="<?= $prod['id'] ?>" 
                            data-unit="<?= htmlspecialchars($prod['unit'] ?? 'pcs') ?>"
                            data-medical="<?= $prod['is_medical'] ?>" 
                            data-it="<?= $prod['is_it'] ?>" 
                            data-fixed="<?= $prod['is_fixed_asset'] ?>">
                        <?= htmlspecialchars($prod['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Category</label>
                <select name="items[__INDEX__][category_id]" class="form-select item-category">
                    <option value="">— Select —</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="form-label">Brand</label>
                <input type="text" name="items[__INDEX__][brand]" class="form-control" placeholder="Brand">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Model</label>
                <input type="text" name="items[__INDEX__][model]" class="form-control" placeholder="Model">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Specifications</label>
                <input type="text" name="items[__INDEX__][specifications]" class="form-control" placeholder="Specs">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Warranty (months)</label>
                <input type="number" name="items[__INDEX__][warranty_months]" class="form-control" value="12" min="0">
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-2 mb-3">
                <label class="form-label">Quantity</label>
                <input type="number" name="items[__INDEX__][quantity]" class="form-control item-qty" value="1" min="1" required>
            </div>
            <div class="col-md-2 mb-3">
                <label class="form-label">Unit</label>
                <input type="text" name="items[__INDEX__][unit]" class="form-control item-unit" value="pcs">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Unit Price (Rs.)</label>
                <input type="number" name="items[__INDEX__][unit_price]" class="form-control item-price" step="0.01" min="0" value="0">
            </div>
            <div class="col-md-2 mb-3">
                <label class="form-label">Line Total</label>
                <input type="text" class="form-control item-total" readonly value="Rs. 0.00">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Asset Type</label>
                <div class="d-flex gap-2 pt-2">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="items[__INDEX__][is_fixed_asset]" id="fixed___INDEX__">
                        <label class="form-check-label small" for="fixed___INDEX__">Fixed</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="items[__INDEX__][is_medical]" id="medical___INDEX__">
                        <label class="form-check-label small" for="medical___INDEX__">Medical</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="items[__INDEX__][is_it]" id="it___INDEX__">
                        <label class="form-check-label small" for="it___INDEX__">IT</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<!-- Select2 -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
let itemIndex = 0;

$(document).ready(function() {
    $('.select2').select2({ theme: 'bootstrap-5', width: '100%', allowClear: true });
    
    // Vendor info display
    $('#vendor_id').on('change', function() {
        const option = $(this).find('option:selected');
        const phone = option.data('phone');
        const address = option.data('address');
        
        if (phone || address) {
            $('#vendorPhone').text(phone || 'N/A');
            $('#vendorAddress').text(address || 'N/A');
            $('#vendorInfo').removeClass('d-none');
        } else {
            $('#vendorInfo').addClass('d-none');
        }
    });
    
    // Add first item
    addItem();
    
    // Summary calculations
    $('#discountPercent, #taxPercent, #shippingCost').on('input', updateSummary);
});

$('#addItemBtn').on('click', addItem);

function addItem() {
    $('#noItemsMessage').hide();
    
    let template = $('#itemTemplate').html();
    template = template.replace(/__INDEX__/g, itemIndex);
    
    $('#itemsContainer').append(template);
    bindItemEvents(itemIndex);
    
    itemIndex++;
    updateSummary();
}

function removeItem(btn) {
    $(btn).closest('.item-row').remove();
    if ($('.item-row').length === 0) $('#noItemsMessage').show();
    updateSummary();
}

function bindItemEvents(index) {
    const row = $(`.item-row[data-index="${index}"]`);
    
    row.find('.item-qty, .item-price').on('input', function() {
        calculateLineTotal(row);
        updateSummary();
    });
    
    row.find('.item-product').on('change', function() {
        const option = $(this).find('option:selected');
        const unit = option.data('unit');
        if (unit) row.find('.item-unit').val(unit);
    });
}

function calculateLineTotal(row) {
    const qty = parseFloat(row.find('.item-qty').val()) || 0;
    const price = parseFloat(row.find('.item-price').val()) || 0;
    row.find('.item-total').val('Rs. ' + (qty * price).toLocaleString('en-IN', {minimumFractionDigits: 2}));
}

function updateSummary() {
    let subtotal = 0;
    
    $('.item-row').each(function() {
        const qty = parseFloat($(this).find('.item-qty').val()) || 0;
        const price = parseFloat($(this).find('.item-price').val()) || 0;
        subtotal += (qty * price);
    });
    
    const discountPercent = parseFloat($('#discountPercent').val()) || 0;
    const discountAmount = subtotal * (discountPercent / 100);
    const afterDiscount = subtotal - discountAmount;
    
    const taxPercent = parseFloat($('#taxPercent').val()) || 0;
    const taxAmount = afterDiscount * (taxPercent / 100);
    
    const shippingCost = parseFloat($('#shippingCost').val()) || 0;
    const total = afterDiscount + taxAmount + shippingCost;
    
    $('#summarySubtotal').text('Rs. ' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    $('#discountAmount').val('Rs. ' + discountAmount.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    $('#taxAmount').val('Rs. ' + taxAmount.toLocaleString('en-IN', {minimumFractionDigits: 2}));
    $('#summaryTotal').text('Rs. ' + total.toLocaleString('en-IN', {minimumFractionDigits: 2}));
}

$('#poForm').on('submit', function(e) {
    if ($('.item-row').length === 0) {
        e.preventDefault();
        alert('Please add at least one item.');
        return false;
    }
});
</script>
