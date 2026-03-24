<?php
$title = "Goods Received Note";
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$db = getDatabaseConnection();
$request_id = intval($_GET['request_id'] ?? 0);
$errors = [];

// If coming from a request, fetch its details
$request = null;
$request_items = [];
if ($request_id) {
    $stmt = $db->prepare("SELECT pr.*, d.name as department_name 
                          FROM purchase_requests pr
                          LEFT JOIN departments d ON pr.department_id = d.id
                          WHERE pr.id = ? AND pr.status IN ('approved', 'ordered')");
    $stmt->execute([$request_id]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($request) {
        $stmt = $db->prepare("SELECT pri.*, p.name as product_name, p.brand, 
                                     pc.name as category_name, p.is_medical, p.is_it_asset
                              FROM purchase_request_items pri
                              LEFT JOIN products p ON pri.product_id = p.id
                              LEFT JOIN product_categories pc ON p.category_id = pc.id
                              WHERE pri.request_id = ?");
        $stmt->execute([$request_id]);
        $request_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Get products for adding items manually
$products = $db->query("SELECT p.*, pc.name as category_name 
                        FROM products p 
                        LEFT JOIN product_categories pc ON p.category_id = pc.id 
                        WHERE p.status = 'active' 
                        ORDER BY p.name")->fetchAll(PDO::FETCH_ASSOC);

// Get departments and floors for asset assignment
$departments = $db->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$floors = $db->query("SELECT id, name FROM floors ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vendor_name = trim($_POST['vendor_name'] ?? '');
    $received_date = $_POST['received_date'] ?? date('Y-m-d');
    $invoice_number = trim($_POST['invoice_number'] ?? '');
    $invoice_date = $_POST['invoice_date'] ?: null;
    $invoice_amount = floatval($_POST['invoice_amount'] ?? 0) ?: null;
    $notes = trim($_POST['notes'] ?? '');
    $items = $_POST['items'] ?? [];

    // Validation
    if (empty($received_date)) {
        $errors[] = "Received date is required";
    }

    if (empty($items)) {
        $errors[] = "Please add at least one item";
    }

    // Validate items
    $valid_items = [];
    foreach ($items as $item) {
        if (!empty($item['product_id']) && !empty($item['quantity']) && $item['quantity'] > 0) {
            $valid_items[] = $item;
        }
    }

    if (empty($valid_items)) {
        $errors[] = "Please add at least one valid item with quantity";
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Generate GRN number: GRN-YYYYMM-XXXX
            $year_month = date('Ym');
            $stmt = $db->prepare("SELECT COUNT(*) + 1 as next_num FROM goods_received WHERE grn_number LIKE ?");
            $stmt->execute(["GRN-$year_month-%"]);
            $next_num = $stmt->fetchColumn();
            $grn_number = sprintf("GRN-%s-%04d", $year_month, $next_num);

            // Insert GRN
            $stmt = $db->prepare("INSERT INTO goods_received 
                                  (grn_number, request_id, vendor_name, received_date, received_by, invoice_number, invoice_date, invoice_amount, notes, status) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([
                $grn_number,
                $request_id ?: null,
                $vendor_name ?: null,
                $received_date,
                $_SESSION['user_id'] ?? null,
                $invoice_number ?: null,
                $invoice_date,
                $invoice_amount,
                $notes ?: null
            ]);
            $grn_id = $db->lastInsertId();

            // Prepare statements for inserting items and product_items (assets)
            $stmt_grn_item = $db->prepare("INSERT INTO goods_received_items 
                                           (grn_id, product_id, quantity_received, unit_price, serial_numbers, warranty_months, condition_notes, product_item_id) 
                                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt_asset = $db->prepare("INSERT INTO product_items 
                                        (product_id, asset_tag, serial_number, name, purchase_date, purchase_price, warranty_expiry, 
                                         department_id, floor_id, condition_status, status, is_medical, is_it_asset, created_at) 
                                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'good', 'active', ?, ?, NOW())");
            
            // Get product details for is_medical and is_it_asset flags
            $product_details = [];
            foreach ($products as $p) {
                $product_details[$p['id']] = $p;
            }

            // Process each item
            foreach ($valid_items as $item) {
                $product_id = $item['product_id'];
                $quantity = intval($item['quantity']);
                $unit_price = floatval($item['unit_price'] ?? 0) ?: null;
                $serial_numbers = trim($item['serial_numbers'] ?? '');
                $warranty_months = intval($item['warranty_months'] ?? 0) ?: null;
                $condition_notes = trim($item['condition_notes'] ?? '');
                $department_id = $item['department_id'] ?: null;
                $floor_id = $item['floor_id'] ?: null;
                
                $product = $product_details[$product_id] ?? null;
                $product_name = $product['name'] ?? 'Unknown Product';
                $is_medical = $product['is_medical'] ?? 0;
                $is_it_asset = $product['is_it_asset'] ?? 0;
                
                // Calculate warranty expiry
                $warranty_expiry = null;
                if ($warranty_months) {
                    $warranty_expiry = date('Y-m-d', strtotime("+$warranty_months months", strtotime($received_date)));
                }

                // Parse serial numbers (comma or newline separated)
                $serials = [];
                if ($serial_numbers) {
                    $serials = preg_split('/[\s,]+/', $serial_numbers, -1, PREG_SPLIT_NO_EMPTY);
                }

                // Create individual assets for each unit
                $created_asset_ids = [];
                for ($i = 0; $i < $quantity; $i++) {
                    // Generate asset tag: AST-YYYYMM-XXXXX
                    $stmt = $db->prepare("SELECT COUNT(*) + 1 as next_num FROM product_items WHERE asset_tag LIKE ?");
                    $stmt->execute(["AST-$year_month-%"]);
                    $asset_num = $stmt->fetchColumn();
                    $asset_tag = sprintf("AST-%s-%05d", $year_month, $asset_num);
                    
                    $serial = $serials[$i] ?? null;
                    
                    $stmt_asset->execute([
                        $product_id,
                        $asset_tag,
                        $serial,
                        $product_name,
                        $received_date,
                        $unit_price,
                        $warranty_expiry,
                        $department_id,
                        $floor_id,
                        $is_medical,
                        $is_it_asset
                    ]);
                    $created_asset_ids[] = $db->lastInsertId();
                }
                
                // Insert GRN item (link first created asset for reference)
                $stmt_grn_item->execute([
                    $grn_id,
                    $product_id,
                    $quantity,
                    $unit_price,
                    $serial_numbers ?: null,
                    $warranty_months,
                    $condition_notes ?: null,
                    $created_asset_ids[0] ?? null
                ]);
            }

            // Update purchase request status if linked
            if ($request_id) {
                $stmt = $db->prepare("UPDATE purchase_requests SET status = 'received', updated_at = NOW() WHERE id = ?");
                $stmt->execute([$request_id]);
            }

            // Mark GRN as completed
            $stmt = $db->prepare("UPDATE goods_received SET status = 'completed' WHERE id = ?");
            $stmt->execute([$grn_id]);

            $db->commit();

            $total_assets = array_sum(array_column($valid_items, 'quantity'));
            $_SESSION['flash_success'] = "GRN $grn_number created successfully! $total_assets assets have been added to inventory.";
            header('Location: ' . url('resource-management/procurement/view-grn.php?id=' . $grn_id));
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "Error creating GRN: " . $e->getMessage();
        }
    }
}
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
        .grn-item { 
            border: 1px solid #e9ecef; 
            border-radius: 8px; 
            padding: 15px; 
            margin-bottom: 15px;
            background: #fafafa;
        }
        .grn-item:hover { background: #fff; border-color: #28a745; }
        .info-box { background: #e3f2fd; border-radius: 8px; padding: 15px; }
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
                    <li class="breadcrumb-item active">Goods Received Note</li>
                </ol>
            </nav>

            <h4 class="mb-4">
                <i class="fas fa-truck me-2"></i>
                <?= $request ? 'Receive Goods for ' . htmlspecialchars($request['request_number']) : 'New Goods Received Note' ?>
            </h4>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if ($request): ?>
            <div class="info-box mb-4">
                <div class="row">
                    <div class="col-md-3">
                        <small class="text-muted">Purchase Request</small>
                        <div class="fw-bold"><?= htmlspecialchars($request['request_number']) ?></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Title</small>
                        <div class="fw-bold"><?= htmlspecialchars($request['title']) ?></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Department</small>
                        <div class="fw-bold"><?= htmlspecialchars($request['department_name'] ?? '-') ?></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Est. Amount</small>
                        <div class="fw-bold">Rs. <?= number_format($request['total_estimated'] ?? 0, 2) ?></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <form method="POST" id="grn-form">
                <div class="row">
                    <!-- Left Column - GRN Details -->
                    <div class="col-lg-4">
                        <div class="card mb-4">
                            <div class="card-header bg-white">
                                <h6 class="mb-0"><i class="fas fa-file-invoice me-2"></i>GRN Details</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Vendor/Supplier</label>
                                    <input type="text" name="vendor_name" class="form-control" 
                                           value="<?= htmlspecialchars($_POST['vendor_name'] ?? '') ?>"
                                           placeholder="Supplier name">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Received Date <span class="text-danger">*</span></label>
                                    <input type="date" name="received_date" class="form-control" required
                                           value="<?= htmlspecialchars($_POST['received_date'] ?? date('Y-m-d')) ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Invoice Number</label>
                                    <input type="text" name="invoice_number" class="form-control" 
                                           value="<?= htmlspecialchars($_POST['invoice_number'] ?? '') ?>"
                                           placeholder="Vendor invoice #">
                                </div>

                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Invoice Date</label>
                                        <input type="date" name="invoice_date" class="form-control" 
                                               value="<?= htmlspecialchars($_POST['invoice_date'] ?? '') ?>">
                                    </div>
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Invoice Amount</label>
                                        <input type="number" name="invoice_amount" class="form-control" step="0.01" 
                                               value="<?= htmlspecialchars($_POST['invoice_amount'] ?? '') ?>"
                                               placeholder="0.00">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" class="form-control" rows="2"
                                              placeholder="Receiving notes..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Asset Assignment Defaults -->
                        <div class="card">
                            <div class="card-header bg-white">
                                <h6 class="mb-0"><i class="fas fa-cog me-2"></i>Default Assignment</h6>
                            </div>
                            <div class="card-body">
                                <small class="text-muted d-block mb-3">These defaults can be overridden per item</small>
                                <div class="mb-3">
                                    <label class="form-label">Department</label>
                                    <select id="default-department" class="form-select">
                                        <option value="">Select Department</option>
                                        <?php foreach ($departments as $d): ?>
                                        <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Floor/Location</label>
                                    <select id="default-floor" class="form-select">
                                        <option value="">Select Floor</option>
                                        <?php foreach ($floors as $f): ?>
                                        <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="applyDefaults()">
                                    Apply to All Items
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column - Items -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h6 class="mb-0"><i class="fas fa-boxes me-2"></i>Items Received</h6>
                                <?php if (!$request): ?>
                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#product-modal">
                                    <i class="fas fa-plus me-1"></i> Add Product
                                </button>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <div id="items-container">
                                    <?php if ($request_items): ?>
                                    <?php $idx = 0; foreach ($request_items as $item): ?>
                                    <div class="grn-item" data-product-id="<?= $item['product_id'] ?>">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                                <br><small class="text-muted"><?= htmlspecialchars($item['category_name'] ?? 'Uncategorized') ?></small>
                                                <?php if ($item['is_medical']): ?><span class="badge bg-info ms-2">Medical</span><?php endif; ?>
                                                <?php if ($item['is_it_asset']): ?><span class="badge bg-primary ms-2">IT</span><?php endif; ?>
                                            </div>
                                            <span class="badge bg-secondary">Ordered: <?= $item['quantity'] ?></span>
                                        </div>
                                        <input type="hidden" name="items[<?= $idx ?>][product_id]" value="<?= $item['product_id'] ?>">
                                        <div class="row">
                                            <div class="col-md-2 mb-2">
                                                <label class="form-label small">Qty Received <span class="text-danger">*</span></label>
                                                <input type="number" name="items[<?= $idx ?>][quantity]" class="form-control item-qty" 
                                                       value="<?= $item['quantity'] ?>" min="0" required>
                                            </div>
                                            <div class="col-md-2 mb-2">
                                                <label class="form-label small">Unit Price</label>
                                                <input type="number" name="items[<?= $idx ?>][unit_price]" class="form-control" 
                                                       step="0.01" min="0" value="<?= $item['estimated_unit_price'] ?? '' ?>">
                                            </div>
                                            <div class="col-md-2 mb-2">
                                                <label class="form-label small">Warranty (mo)</label>
                                                <input type="number" name="items[<?= $idx ?>][warranty_months]" class="form-control" 
                                                       min="0" placeholder="12">
                                            </div>
                                            <div class="col-md-3 mb-2">
                                                <label class="form-label small">Department</label>
                                                <select name="items[<?= $idx ?>][department_id]" class="form-select item-department">
                                                    <option value="">Select</option>
                                                    <?php foreach ($departments as $d): ?>
                                                    <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-3 mb-2">
                                                <label class="form-label small">Floor</label>
                                                <select name="items[<?= $idx ?>][floor_id]" class="form-select item-floor">
                                                    <option value="">Select</option>
                                                    <?php foreach ($floors as $f): ?>
                                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-2">
                                                <label class="form-label small">Serial Numbers <small class="text-muted">(comma separated)</small></label>
                                                <input type="text" name="items[<?= $idx ?>][serial_numbers]" class="form-control" 
                                                       placeholder="SN001, SN002, SN003...">
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <label class="form-label small">Condition Notes</label>
                                                <input type="text" name="items[<?= $idx ?>][condition_notes]" class="form-control" 
                                                       placeholder="Any damage or notes">
                                            </div>
                                        </div>
                                    </div>
                                    <?php $idx++; endforeach; ?>
                                    <?php else: ?>
                                    <div class="text-center text-muted py-5" id="no-items-message">
                                        <i class="fas fa-box-open fa-3x mb-3 d-block"></i>
                                        <p>No items added yet</p>
                                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#product-modal">
                                            <i class="fas fa-plus me-1"></i> Add Product
                                        </button>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Important Notice -->
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> After processing this GRN, individual assets will be automatically created 
                            in the Fixed Assets inventory with unique asset tags. Each unit will become a separate trackable asset.
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-end mt-4 gap-2">
                            <a href="<?= url('resource-management/procurement/') ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check me-1"></i> Process GRN & Create Assets
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Product Selection Modal (only for manual GRN without PR) -->
    <?php if (!$request): ?>
    <div class="modal fade" id="product-modal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-search me-2"></i>Add Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="text" id="product-search" class="form-control mb-3" placeholder="Search products...">
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($products as $p): ?>
                        <div class="product-option p-2 border-bottom" style="cursor: pointer;"
                             data-id="<?= $p['id'] ?>" 
                             data-name="<?= htmlspecialchars($p['name']) ?>"
                             data-category="<?= htmlspecialchars($p['category_name'] ?? '') ?>"
                             data-medical="<?= $p['is_medical'] ?>"
                             data-it="<?= $p['is_it_asset'] ?>">
                            <strong><?= htmlspecialchars($p['name']) ?></strong>
                            <br><small class="text-muted"><?= htmlspecialchars($p['category_name'] ?? 'Uncategorized') ?></small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="<?= asset('bundles/libsjs.bundle.js') ?>"></script>
    <script src="<?= asset('js/theme.min.js') ?>"></script>
    <script>
    let itemIndex = <?= isset($idx) ? $idx : 0 ?>;
    const addedProducts = new Set();

    // Initialize added products
    document.querySelectorAll('.grn-item').forEach(item => {
        addedProducts.add(item.dataset.productId);
    });

    <?php if (!$request): ?>
    // Product search
    document.getElementById('product-search').addEventListener('input', function() {
        const search = this.value.toLowerCase();
        document.querySelectorAll('.product-option').forEach(opt => {
            const text = opt.textContent.toLowerCase();
            opt.style.display = text.includes(search) ? '' : 'none';
        });
    });

    // Add product click
    document.querySelectorAll('.product-option').forEach(opt => {
        opt.addEventListener('click', function() {
            const data = this.dataset;
            if (addedProducts.has(data.id)) {
                alert('Product already added');
                return;
            }
            addGrnItem(data);
            bootstrap.Modal.getInstance(document.getElementById('product-modal')).hide();
        });
    });

    function addGrnItem(data) {
        addedProducts.add(data.id);
        
        const container = document.getElementById('items-container');
        document.getElementById('no-items-message')?.remove();

        const departments = <?= json_encode($departments) ?>;
        const floors = <?= json_encode($floors) ?>;

        let deptOptions = '<option value="">Select</option>';
        departments.forEach(d => { deptOptions += `<option value="${d.id}">${d.name}</option>`; });

        let floorOptions = '<option value="">Select</option>';
        floors.forEach(f => { floorOptions += `<option value="${f.id}">${f.name}</option>`; });

        const html = `
            <div class="grn-item" data-product-id="${data.id}">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <strong>${data.name}</strong>
                        ${data.code ? `<span class="text-muted">(${data.code})</span>` : ''}
                        <br><small class="text-muted">${data.category || 'Uncategorized'}</small>
                        ${data.medical == 1 ? '<span class="badge bg-info ms-2">Medical</span>' : ''}
                        ${data.it == 1 ? '<span class="badge bg-primary ms-2">IT</span>' : ''}
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeGrnItem(this, '${data.id}')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <input type="hidden" name="items[${itemIndex}][product_id]" value="${data.id}">
                <div class="row">
                    <div class="col-md-2 mb-2">
                        <label class="form-label small">Qty Received <span class="text-danger">*</span></label>
                        <input type="number" name="items[${itemIndex}][quantity]" class="form-control item-qty" value="1" min="1" required>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="form-label small">Unit Price</label>
                        <input type="number" name="items[${itemIndex}][unit_price]" class="form-control" step="0.01" min="0">
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="form-label small">Warranty (mo)</label>
                        <input type="number" name="items[${itemIndex}][warranty_months]" class="form-control" min="0" placeholder="12">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label small">Department</label>
                        <select name="items[${itemIndex}][department_id]" class="form-select item-department">${deptOptions}</select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label small">Floor</label>
                        <select name="items[${itemIndex}][floor_id]" class="form-select item-floor">${floorOptions}</select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label small">Serial Numbers <small class="text-muted">(comma separated)</small></label>
                        <input type="text" name="items[${itemIndex}][serial_numbers]" class="form-control" placeholder="SN001, SN002...">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label small">Condition Notes</label>
                        <input type="text" name="items[${itemIndex}][condition_notes]" class="form-control" placeholder="Any damage or notes">
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        itemIndex++;
    }

    function removeGrnItem(btn, productId) {
        btn.closest('.grn-item').remove();
        addedProducts.delete(productId);
    }
    <?php endif; ?>

    function applyDefaults() {
        const dept = document.getElementById('default-department').value;
        const floor = document.getElementById('default-floor').value;
        
        document.querySelectorAll('.item-department').forEach(sel => { if (dept) sel.value = dept; });
        document.querySelectorAll('.item-floor').forEach(sel => { if (floor) sel.value = floor; });
    }

    // Form validation
    document.getElementById('grn-form').addEventListener('submit', function(e) {
        const items = document.querySelectorAll('.grn-item');
        if (items.length === 0) {
            e.preventDefault();
            alert('Please add at least one item');
            return;
        }
        
        let hasValidItem = false;
        items.forEach(item => {
            const qty = item.querySelector('.item-qty').value;
            if (qty > 0) hasValidItem = true;
        });
        
        if (!hasValidItem) {
            e.preventDefault();
            alert('Please enter quantity for at least one item');
        }
    });
    </script>
</body>
</html>
