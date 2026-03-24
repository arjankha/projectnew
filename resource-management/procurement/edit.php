<?php
$title = "Edit Purchase Request";
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$db = getDatabaseConnection();
$id = intval($_GET['id'] ?? 0);
$errors = [];

if (!$id) {
    header('Location: ' . url('resource-management/procurement/'));
    exit;
}

// Fetch existing request
$stmt = $db->prepare("SELECT * FROM purchase_requests WHERE id = ? AND status IN ('draft', 'pending')");
$stmt->execute([$id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    $_SESSION['flash_error'] = "Request not found or cannot be edited";
    header('Location: ' . url('resource-management/procurement/'));
    exit;
}

// Fetch existing items
$stmt = $db->prepare("SELECT pri.*, p.name as product_name, pc.name as category_name
                      FROM purchase_request_items pri
                      LEFT JOIN products p ON pri.product_id = p.id
                      LEFT JOIN product_categories pc ON p.category_id = pc.id
                      WHERE pri.request_id = ?");
$stmt->execute([$id]);
$existing_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get products for selection
$products = $db->query("SELECT p.*, pc.name as category_name 
                        FROM products p 
                        LEFT JOIN product_categories pc ON p.category_id = pc.id 
                        WHERE p.status = 'active' 
                        ORDER BY pc.name, p.name")->fetchAll(PDO::FETCH_ASSOC);

// Get departments
$departments = $db->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filtering
$categories = $db->query("SELECT id, name FROM product_categories WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title_input = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $department_id = $_POST['department_id'] ?: null;
    $priority = $_POST['priority'] ?? 'medium';
    $notes = trim($_POST['notes'] ?? '');
    $items = $_POST['items'] ?? [];
    $submit_action = $_POST['submit_action'] ?? 'save';

    // Validation
    if (empty($title_input)) {
        $errors[] = "Request title is required";
    }

    if (empty($items)) {
        $errors[] = "Please add at least one item to the request";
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

            // Calculate total estimated
            $total_estimated = 0;
            foreach ($valid_items as $item) {
                $total_estimated += ($item['quantity'] * ($item['estimated_unit_price'] ?? 0));
            }

            // Determine status
            $status = $request['status'];
            if ($submit_action === 'submit' && $status === 'draft') {
                $status = 'pending';
            }

            // Update request
            $stmt = $db->prepare("UPDATE purchase_requests 
                                  SET title = ?, description = ?, department_id = ?, priority = ?, 
                                      status = ?, total_estimated = ?, notes = ?, updated_at = NOW()
                                  WHERE id = ?");
            $stmt->execute([
                $title_input,
                $description,
                $department_id,
                $priority,
                $status,
                $total_estimated ?: null,
                $notes,
                $id
            ]);

            // Delete old items and insert new ones
            $stmt = $db->prepare("DELETE FROM purchase_request_items WHERE request_id = ?");
            $stmt->execute([$id]);

            $stmt = $db->prepare("INSERT INTO purchase_request_items 
                                  (request_id, product_id, quantity, estimated_unit_price, specifications) 
                                  VALUES (?, ?, ?, ?, ?)");
            foreach ($valid_items as $item) {
                $stmt->execute([
                    $id,
                    $item['product_id'],
                    $item['quantity'],
                    $item['estimated_unit_price'] ?: null,
                    $item['specifications'] ?? null
                ]);
            }

            $db->commit();
            
            $_SESSION['flash_success'] = "Purchase request updated successfully!";
            header('Location: ' . url('resource-management/procurement/view.php?id=' . $id));
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "Error updating request: " . $e->getMessage();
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
        .product-item { 
            border: 1px solid #e9ecef; 
            border-radius: 8px; 
            padding: 15px; 
            margin-bottom: 15px;
            background: #fafafa;
        }
        .product-item:hover { background: #fff; border-color: #2196f3; }
        .remove-item { cursor: pointer; }
        .product-search { max-height: 400px; overflow-y: auto; }
        .product-option {
            padding: 10px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }
        .product-option:hover { background: #f5f5f5; }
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
                    <li class="breadcrumb-item"><a href="<?= url('resource-management/procurement/view.php?id=' . $id) ?>"><?= htmlspecialchars($request['request_number']) ?></a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </nav>

            <h4 class="mb-4"><i class="fas fa-edit me-2"></i>Edit Purchase Request: <?= htmlspecialchars($request['request_number']) ?></h4>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST" id="purchase-form">
                <div class="row">
                    <!-- Left Column - Request Details -->
                    <div class="col-lg-5">
                        <div class="card mb-4">
                            <div class="card-header bg-white">
                                <h6 class="mb-0"><i class="fas fa-file-alt me-2"></i>Request Details</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Request Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" required
                                           value="<?= htmlspecialchars($_POST['title'] ?? $request['title']) ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($_POST['description'] ?? $request['description']) ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Department</label>
                                        <select name="department_id" class="form-select">
                                            <option value="">Select Department</option>
                                            <?php foreach ($departments as $d): ?>
                                            <option value="<?= $d['id'] ?>" <?= ($_POST['department_id'] ?? $request['department_id']) == $d['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($d['name']) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Priority</label>
                                        <select name="priority" class="form-select">
                                            <option value="low" <?= ($_POST['priority'] ?? $request['priority']) == 'low' ? 'selected' : '' ?>>Low</option>
                                            <option value="medium" <?= ($_POST['priority'] ?? $request['priority']) == 'medium' ? 'selected' : '' ?>>Medium</option>
                                            <option value="high" <?= ($_POST['priority'] ?? $request['priority']) == 'high' ? 'selected' : '' ?>>High</option>
                                            <option value="urgent" <?= ($_POST['priority'] ?? $request['priority']) == 'urgent' ? 'selected' : '' ?>>Urgent</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($_POST['notes'] ?? $request['notes']) ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Summary Card -->
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="mb-3">Request Summary</h6>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Total Items:</span>
                                    <strong id="summary-items"><?= count($existing_items) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Total Quantity:</span>
                                    <strong id="summary-quantity"><?= array_sum(array_column($existing_items, 'quantity')) ?></strong>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <span>Estimated Total:</span>
                                    <strong id="summary-total">Rs. <?= number_format($request['total_estimated'] ?? 0, 2) ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column - Items -->
                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h6 class="mb-0"><i class="fas fa-boxes me-2"></i>Request Items</h6>
                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#product-modal">
                                    <i class="fas fa-plus me-1"></i> Add Product
                                </button>
                            </div>
                            <div class="card-body">
                                <div id="items-container">
                                    <?php $idx = 0; foreach ($existing_items as $item): ?>
                                    <div class="product-item" data-product-id="<?= $item['product_id'] ?>">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                                <br><small class="text-muted"><?= htmlspecialchars($item['category_name'] ?? 'Uncategorized') ?></small>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-item" onclick="removeItem(this, '<?= $item['product_id'] ?>')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                        <input type="hidden" name="items[<?= $idx ?>][product_id]" value="<?= $item['product_id'] ?>">
                                        <div class="row">
                                            <div class="col-md-3 mb-2">
                                                <label class="form-label small">Quantity <span class="text-danger">*</span></label>
                                                <input type="number" name="items[<?= $idx ?>][quantity]" class="form-control item-quantity" 
                                                       value="<?= $item['quantity'] ?>" min="1" required onchange="updateSummary()">
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <label class="form-label small">Est. Unit Price</label>
                                                <input type="number" name="items[<?= $idx ?>][estimated_unit_price]" class="form-control item-price" 
                                                       step="0.01" min="0" value="<?= $item['estimated_unit_price'] ?>" onchange="updateSummary()">
                                            </div>
                                            <div class="col-md-5 mb-2">
                                                <label class="form-label small">Specifications</label>
                                                <input type="text" name="items[<?= $idx ?>][specifications]" class="form-control" 
                                                       value="<?= htmlspecialchars($item['specifications'] ?? '') ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <?php $idx++; endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-end mt-4 gap-2">
                            <a href="<?= url('resource-management/procurement/view.php?id=' . $id) ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i> Cancel
                            </a>
                            <button type="submit" name="submit_action" value="save" class="btn btn-secondary">
                                <i class="fas fa-save me-1"></i> Save Changes
                            </button>
                            <?php if ($request['status'] === 'draft'): ?>
                            <button type="submit" name="submit_action" value="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-1"></i> Submit for Approval
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Product Selection Modal -->
    <div class="modal fade" id="product-modal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-search me-2"></i>Select Product from Catalog</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <input type="text" id="product-search" class="form-control" placeholder="Search products...">
                        </div>
                        <div class="col-md-6">
                            <select id="category-filter" class="form-select">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="product-search">
                        <?php foreach ($products as $p): ?>
                        <div class="product-option" data-id="<?= $p['id'] ?>" 
                             data-name="<?= htmlspecialchars($p['name']) ?>"
                             data-category="<?= $p['category_id'] ?>"
                             data-category-name="<?= htmlspecialchars($p['category_name'] ?? '') ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong><?= htmlspecialchars($p['name']) ?></strong>
                                    <br><small class="text-muted"><?= htmlspecialchars($p['category_name'] ?? 'Uncategorized') ?></small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary add-product-btn">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= asset('bundles/libsjs.bundle.js') ?>"></script>
    <script src="<?= asset('js/theme.min.js') ?>"></script>
    <script>
    let itemIndex = <?= $idx ?>;
    const addedProducts = new Set();

    // Initialize already added products
    document.querySelectorAll('.product-item').forEach(item => {
        addedProducts.add(item.dataset.productId);
    });

    // Product search filter
    document.getElementById('product-search').addEventListener('input', filterProducts);
    document.getElementById('category-filter').addEventListener('change', filterProducts);

    function filterProducts() {
        const search = document.getElementById('product-search').value.toLowerCase();
        const category = document.getElementById('category-filter').value;
        
        document.querySelectorAll('.product-option').forEach(option => {
            const name = option.dataset.name.toLowerCase();
            const code = option.dataset.code.toLowerCase();
            const catId = option.dataset.category;
            
            const matchSearch = name.includes(search) || code.includes(search);
            const matchCategory = !category || catId === category;
            
            option.style.display = (matchSearch && matchCategory) ? '' : 'none';
        });
    }

    document.querySelectorAll('.add-product-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const option = this.closest('.product-option');
            addProductItem(option.dataset);
        });
    });

    document.querySelectorAll('.product-option').forEach(option => {
        option.addEventListener('click', function() {
            addProductItem(this.dataset);
        });
    });

    function addProductItem(data) {
        if (addedProducts.has(data.id)) {
            alert('This product is already added');
            return;
        }

        addedProducts.add(data.id);
        const container = document.getElementById('items-container');

        const html = `
            <div class="product-item" data-product-id="${data.id}">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <strong>${data.name}</strong>
                        ${data.code ? `<span class="text-muted">(${data.code})</span>` : ''}
                        <br><small class="text-muted">${data.categoryName || 'Uncategorized'}</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-item" onclick="removeItem(this, '${data.id}')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <input type="hidden" name="items[${itemIndex}][product_id]" value="${data.id}">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <label class="form-label small">Quantity <span class="text-danger">*</span></label>
                        <input type="number" name="items[${itemIndex}][quantity]" class="form-control item-quantity" 
                               value="1" min="1" required onchange="updateSummary()">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label small">Est. Unit Price</label>
                        <input type="number" name="items[${itemIndex}][estimated_unit_price]" class="form-control item-price" 
                               step="0.01" min="0" placeholder="0.00" onchange="updateSummary()">
                    </div>
                    <div class="col-md-5 mb-2">
                        <label class="form-label small">Specifications</label>
                        <input type="text" name="items[${itemIndex}][specifications]" class="form-control" 
                               placeholder="e.g., Color, Size, Model">
                    </div>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', html);
        itemIndex++;
        updateSummary();
        bootstrap.Modal.getInstance(document.getElementById('product-modal')).hide();
    }

    function removeItem(btn, productId) {
        btn.closest('.product-item').remove();
        addedProducts.delete(productId);
        updateSummary();
    }

    function updateSummary() {
        const items = document.querySelectorAll('.product-item');
        let totalItems = items.length;
        let totalQuantity = 0;
        let totalAmount = 0;

        items.forEach(item => {
            const qty = parseInt(item.querySelector('.item-quantity').value) || 0;
            const price = parseFloat(item.querySelector('.item-price').value) || 0;
            totalQuantity += qty;
            totalAmount += qty * price;
        });

        document.getElementById('summary-items').textContent = totalItems;
        document.getElementById('summary-quantity').textContent = totalQuantity;
        document.getElementById('summary-total').textContent = 'Rs. ' + totalAmount.toLocaleString('en-US', {minimumFractionDigits: 2});
    }

    document.getElementById('purchase-form').addEventListener('submit', function(e) {
        const items = document.querySelectorAll('.product-item');
        if (items.length === 0) {
            e.preventDefault();
            alert('Please add at least one product');
        }
    });
    </script>
</body>
</html>
