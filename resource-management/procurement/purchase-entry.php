<?php
/**
 * Direct Purchase Entry
 * /resource-management/procurement/purchase-entry.php
 * Record purchases directly without request workflow
 * Creates product items automatically on save
 */
$title = "Purchase Entry";
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$pdo = getDatabaseConnection();
$message = '';
$error = '';

// Check if direct purchase is allowed
$require_po = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'require_po_approval'")->fetchColumn();
if ($require_po == '1') {
    $_SESSION['flash_error'] = "Direct purchase is disabled. Please create a Purchase Order first.";
    header('Location: ' . url('resource-management/procurement/purchase-orders.php'));
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_purchase') {
        try {
            $pdo->beginTransaction();
            
            // Purchase details
            $vendor_id = !empty($_POST['vendor_id']) ? (int)$_POST['vendor_id'] : null;
            $invoice_number = trim($_POST['invoice_number'] ?? '');
            $invoice_date = !empty($_POST['invoice_date']) ? $_POST['invoice_date'] : date('Y-m-d');
            $purchase_date = !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : date('Y-m-d');
            $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
            $notes = trim($_POST['notes'] ?? '');
            
            // Generate GRN number
            $year = date('Y');
            $month = date('m');
            $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING_INDEX(grn_number, '/', -1) AS UNSIGNED)) as max_num FROM goods_received WHERE grn_number LIKE 'GRN/{$year}/{$month}/%'");
            $max_num = $stmt->fetchColumn() ?: 0;
            $grn_number = "GRN/{$year}/{$month}/" . str_pad($max_num + 1, 4, '0', STR_PAD_LEFT);
            
            // Get vendor name
            $vendor_name = '';
            if ($vendor_id) {
                $stmt = $pdo->prepare("SELECT name FROM companies WHERE id = ?");
                $stmt->execute([$vendor_id]);
                $vendor_name = $stmt->fetchColumn();
            }
            
            // Insert GRN
            $stmt = $pdo->prepare("
                INSERT INTO goods_received 
                (grn_number, request_id, vendor_name, received_date, received_by, invoice_number, invoice_date, notes, status, created_at) 
                VALUES (?, NULL, ?, ?, ?, ?, ?, ?, 'completed', NOW())
            ");
            $stmt->execute([
                $grn_number, $vendor_name, $purchase_date, $_SESSION['user_id'] ?? null,
                $invoice_number, $invoice_date, $notes
            ]);
            $grn_id = $pdo->lastInsertId();
            
            // Process items
            $items = $_POST['items'] ?? [];
            $total_amount = 0;
            $created_items = [];
            
            foreach ($items as $index => $item) {
                $product_id = !empty($item['product_id']) ? (int)$item['product_id'] : null;
                $item_name = trim($item['name'] ?? '');
                $brand = trim($item['brand'] ?? '');
                $model = trim($item['model'] ?? '');
                $serial_number = trim($item['serial_number'] ?? '');
                $quantity = max(1, (int)($item['quantity'] ?? 1));
                $unit_price = (float)($item['unit_price'] ?? 0);
                $warranty_months = (int)($item['warranty_months'] ?? 0);
                $category_id = !empty($item['category_id']) ? (int)$item['category_id'] : null;
                $is_fixed_asset = isset($item['is_fixed_asset']) ? 1 : 0;
                $is_medical = isset($item['is_medical']) ? 1 : 0;
                $is_it = isset($item['is_it']) ? 1 : 0;
                
                if (empty($item_name) && !$product_id) continue;
                
                // Calculate warranty end date
                $warranty_end_date = null;
                if ($warranty_months > 0) {
                    $warranty_end_date = date('Y-m-d', strtotime("+{$warranty_months} months", strtotime($purchase_date)));
                }
                
                // Insert GRN item
                $stmt = $pdo->prepare("
                    INSERT INTO goods_received_items 
                    (grn_id, product_id, quantity_received, unit_price, serial_numbers, warranty_months, condition_notes, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $grn_id, $product_id ?: 0, $quantity, $unit_price, $serial_number, $warranty_months, ''
                ]);
                
                $total_amount += ($unit_price * $quantity);
                
                // Create product items for each quantity
                for ($i = 0; $i < $quantity; $i++) {
                    // Generate item code based on type
                    if ($is_medical) {
                        $prefix = 'MED';
                    } elseif ($is_it) {
                        $prefix = 'IT';
                    } elseif ($is_fixed_asset) {
                        $prefix = 'FA';
                    } else {
                        $prefix = 'ITM';
                    }
                    
                    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING_INDEX(item_code, '/', -1) AS UNSIGNED)) as max_num FROM product_items WHERE item_code LIKE '{$prefix}/{$year}/%'");
                    $max_item_num = $stmt->fetchColumn() ?: 0;
                    $item_code = $prefix . '/' . $year . '/' . str_pad($max_item_num + 1, 4, '0', STR_PAD_LEFT);
                    
                    // Use serial number for first item, append sequence for others
                    $item_serial = $serial_number;
                    if ($quantity > 1 && $i > 0) {
                        $item_serial = $serial_number ? $serial_number . '-' . ($i + 1) : '';
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO product_items 
                        (item_code, product_id, name, brand, model, serial_number, 
                         vendor_id, supplier_id, purchase_date, purchase_price, invoice_number,
                         warranty_end_date, department_id, status, working_status,
                         is_fixed_asset, is_medical, is_it, 
                         qr_code, barcode, unique_id, grn_id, created_by, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'in_stock', 'working', ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $item_code, $product_id, $item_name, $brand, $model, $item_serial,
                        $vendor_id, $vendor_id, $purchase_date, $unit_price, $invoice_number,
                        $warranty_end_date, $department_id,
                        $is_fixed_asset, $is_medical, $is_it,
                        $item_code, $item_code, $item_code, $grn_id, $_SESSION['user_id'] ?? null
                    ]);
                    
                    $created_items[] = $item_code;
                }
            }
            
            // Update GRN total
            $stmt = $pdo->prepare("UPDATE goods_received SET invoice_amount = ? WHERE id = ?");
            $stmt->execute([$total_amount, $grn_id]);
            
            $pdo->commit();
            
            $message = "Purchase recorded successfully! GRN: $grn_number. Created " . count($created_items) . " asset(s).";
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Fetch data for dropdowns
$vendors = $pdo->query("
    SELECT id, name, type FROM companies 
    WHERE type IN ('vendor', 'supplier', 'manufacturer') AND deleted_at IS NULL 
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

$products = $pdo->query("
    SELECT p.id, p.name, p.model, pc.name as category_name, pc.is_medical, pc.is_it, pc.is_fixed_asset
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

// Recent purchases
$recent_grns = $pdo->query("
    SELECT gr.*, 
           (SELECT COUNT(*) FROM goods_received_items WHERE grn_id = gr.id) as item_count,
           (SELECT SUM(quantity_received) FROM goods_received_items WHERE grn_id = gr.id) as total_items
    FROM goods_received gr
    ORDER BY gr.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
/* Stats Cards */
.stat-card { border-radius: 12px; padding: 1.5rem; color: white; margin-bottom: 1rem; }
.stat-card.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.stat-card.success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
.stat-card.info { background: linear-gradient(135deg, #17a2b8 0%, #6610f2 100%); }

/* Item row */
.item-row { background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 10px; position: relative; }
.item-row:hover { background: #e9ecef; }
.remove-item { position: absolute; top: 10px; right: 10px; }

/* Type checkboxes */
.type-check { display: inline-block; margin-right: 15px; }
.type-check label { font-size: 0.85rem; }

/* Summary panel */
.summary-panel { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 12px; padding: 20px; position: sticky; top: 80px; }
.summary-panel h5 { border-bottom: 1px solid rgba(255,255,255,0.3); padding-bottom: 10px; }
.summary-item { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.1); }
.summary-total { font-size: 1.5rem; font-weight: bold; margin-top: 15px; padding-top: 15px; border-top: 2px solid rgba(255,255,255,0.3); }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-cart-plus me-2 text-primary"></i>Purchase Entry</h3>
        <p class="text-muted mb-0">Record direct purchases and create asset records</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('resource-management/procurement/') ?>" class="btn btn-outline-secondary">
            <i class="fas fa-file-alt me-1"></i>Purchase Requests
        </a>
        <a href="<?= url('resource-management/procurement/grn-list.php') ?>" class="btn btn-outline-primary">
            <i class="fas fa-list me-1"></i>View All GRNs
        </a>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form method="POST" id="purchaseForm">
    <input type="hidden" name="action" value="save_purchase">
    
    <div class="row">
        <!-- Main Form -->
        <div class="col-lg-8">
            <!-- Vendor & Invoice Info -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-store me-2"></i>Vendor & Invoice Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Vendor / Supplier <span class="text-danger">*</span></label>
                            <select name="vendor_id" id="vendor_id" class="form-select select2" required>
                                <option value="">— Select Vendor —</option>
                                <?php foreach ($vendors as $v): ?>
                                <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['name']) ?> (<?= ucfirst($v['type']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">
                                <a href="<?= url('admin/companies/?type=vendor') ?>" target="_blank">+ Add new vendor</a>
                            </small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department (for all items)</label>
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
                            <label class="form-label">Invoice Number</label>
                            <input type="text" name="invoice_number" class="form-control" placeholder="INV-001">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Invoice Date</label>
                            <input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" name="purchase_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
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
                    <h5 class="mb-0"><i class="fas fa-boxes me-2"></i>Purchase Items</h5>
                    <button type="button" class="btn btn-success btn-sm" id="addItemBtn">
                        <i class="fas fa-plus me-1"></i>Add Item
                    </button>
                </div>
                <div class="card-body" id="itemsContainer">
                    <!-- Item rows will be added here -->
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
                <h5><i class="fas fa-receipt me-2"></i>Purchase Summary</h5>
                <div id="summaryContent">
                    <div class="summary-item">
                        <span>Items:</span>
                        <span id="summaryItemCount">0</span>
                    </div>
                    <div class="summary-item">
                        <span>Total Quantity:</span>
                        <span id="summaryQuantity">0</span>
                    </div>
                    <div class="summary-total">
                        <div class="d-flex justify-content-between">
                            <span>Total Amount:</span>
                            <span id="summaryTotal">Rs. 0.00</span>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-light btn-lg w-100" id="submitBtn" disabled>
                        <i class="fas fa-save me-2"></i>Record Purchase
                    </button>
                </div>
            </div>
            
            <!-- Recent Purchases -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-history me-2"></i>Recent Purchases</h6>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_grns as $grn): ?>
                        <a href="view-grn.php?id=<?= $grn['id'] ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong class="text-primary"><?= htmlspecialchars($grn['grn_number']) ?></strong>
                                    <br><small class="text-muted"><?= htmlspecialchars($grn['vendor_name'] ?: 'No vendor') ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-secondary"><?= $grn['total_items'] ?? 0 ?> items</span>
                                    <br><small class="text-muted"><?= date('M d, Y', strtotime($grn['received_date'])) ?></small>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                        <?php if (empty($recent_grns)): ?>
                        <div class="text-center text-muted py-3">No recent purchases</div>
                        <?php endif; ?>
                    </div>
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
            <div class="col-md-6 mb-3">
                <label class="form-label">Item Name <span class="text-danger">*</span></label>
                <input type="text" name="items[__INDEX__][name]" class="form-control item-name" required placeholder="Enter item name">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Category</label>
                <select name="items[__INDEX__][category_id]" class="form-select item-category">
                    <option value="">— Select —</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" 
                            data-medical="<?= $cat['is_medical'] ?>" 
                            data-it="<?= $cat['is_it'] ?>" 
                            data-fixed="<?= $cat['is_fixed_asset'] ?>">
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Link to Product</label>
                <select name="items[__INDEX__][product_id]" class="form-select item-product">
                    <option value="">— Optional —</option>
                    <?php foreach ($products as $prod): ?>
                    <option value="<?= $prod['id'] ?>"><?= htmlspecialchars($prod['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="form-label">Brand</label>
                <input type="text" name="items[__INDEX__][brand]" class="form-control" placeholder="e.g., Dell, HP">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Model</label>
                <input type="text" name="items[__INDEX__][model]" class="form-control" placeholder="Model number">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Serial Number</label>
                <input type="text" name="items[__INDEX__][serial_number]" class="form-control" placeholder="SN123456">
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
            <div class="col-md-3 mb-3">
                <label class="form-label">Unit Price (Rs.)</label>
                <input type="number" name="items[__INDEX__][unit_price]" class="form-control item-price" step="0.01" min="0" value="0">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Line Total</label>
                <input type="text" class="form-control item-total" readonly value="Rs. 0.00">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Asset Type</label>
                <div class="d-flex gap-3 pt-2">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input type-fixed" name="items[__INDEX__][is_fixed_asset]" id="fixed___INDEX__">
                        <label class="form-check-label" for="fixed___INDEX__">Fixed Asset</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input type-medical" name="items[__INDEX__][is_medical]" id="medical___INDEX__">
                        <label class="form-check-label" for="medical___INDEX__">Medical</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input type-it" name="items[__INDEX__][is_it]" id="it___INDEX__">
                        <label class="form-check-label" for="it___INDEX__">IT</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
let itemIndex = 0;

$(document).ready(function() {
    // Initialize Select2
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%',
        allowClear: true
    });
    
    // Add first item automatically
    addItem();
});

// Add new item row
$('#addItemBtn').on('click', addItem);

function addItem() {
    $('#noItemsMessage').hide();
    
    let template = $('#itemTemplate').html();
    template = template.replace(/__INDEX__/g, itemIndex);
    
    $('#itemsContainer').append(template);
    
    // Bind events for new row
    bindItemEvents(itemIndex);
    
    itemIndex++;
    updateSummary();
    updateSubmitButton();
}

function removeItem(btn) {
    $(btn).closest('.item-row').remove();
    
    if ($('.item-row').length === 0) {
        $('#noItemsMessage').show();
    }
    
    updateSummary();
    updateSubmitButton();
}

function bindItemEvents(index) {
    const row = $(`.item-row[data-index="${index}"]`);
    
    // Calculate line total on qty/price change
    row.find('.item-qty, .item-price').on('input', function() {
        calculateLineTotal(row);
        updateSummary();
    });
    
    // Auto-set type checkboxes based on category
    row.find('.item-category').on('change', function() {
        const option = $(this).find('option:selected');
        row.find('.type-medical').prop('checked', option.data('medical') == 1);
        row.find('.type-it').prop('checked', option.data('it') == 1);
        row.find('.type-fixed').prop('checked', option.data('fixed') == 1);
    });
    
    // Validate item name
    row.find('.item-name').on('input', updateSubmitButton);
}

function calculateLineTotal(row) {
    const qty = parseFloat(row.find('.item-qty').val()) || 0;
    const price = parseFloat(row.find('.item-price').val()) || 0;
    const total = qty * price;
    row.find('.item-total').val('Rs. ' + total.toLocaleString('en-IN', {minimumFractionDigits: 2}));
}

function updateSummary() {
    let itemCount = 0;
    let totalQty = 0;
    let totalAmount = 0;
    
    $('.item-row').each(function() {
        itemCount++;
        const qty = parseFloat($(this).find('.item-qty').val()) || 0;
        const price = parseFloat($(this).find('.item-price').val()) || 0;
        totalQty += qty;
        totalAmount += (qty * price);
    });
    
    $('#summaryItemCount').text(itemCount);
    $('#summaryQuantity').text(totalQty);
    $('#summaryTotal').text('Rs. ' + totalAmount.toLocaleString('en-IN', {minimumFractionDigits: 2}));
}

function updateSubmitButton() {
    let hasItems = false;
    let allValid = true;
    
    $('.item-row').each(function() {
        hasItems = true;
        const name = $(this).find('.item-name').val().trim();
        if (!name) allValid = false;
    });
    
    $('#submitBtn').prop('disabled', !hasItems || !allValid);
}

// Form validation
$('#purchaseForm').on('submit', function(e) {
    if ($('.item-row').length === 0) {
        e.preventDefault();
        alert('Please add at least one item.');
        return false;
    }
    
    let valid = true;
    $('.item-row').each(function() {
        const name = $(this).find('.item-name').val().trim();
        if (!name) {
            $(this).find('.item-name').addClass('is-invalid');
            valid = false;
        } else {
            $(this).find('.item-name').removeClass('is-invalid');
        }
    });
    
    if (!valid) {
        e.preventDefault();
        alert('Please fill in all required fields.');
        return false;
    }
    
    return true;
});
</script>
