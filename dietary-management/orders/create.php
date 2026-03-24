<?php
/**
 * Diet Orders - Create (Manual Order)
 * Create meal orders for a patient with active diet
 * Flow: Select Patient → Select Meal Type → Select Food Items → Place Order
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.manage') && !hasPermission('dietary.access') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
$error_message = '';

// Pre-selection from GET parameters
$preselect_patient = isset($_GET['patient_diet_id']) ? (int)$_GET['patient_diet_id'] : 0;
$preselect_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

try {
    $pdo = getDatabaseConnection();
    
    // Get meal types
    $stmt = $pdo->query("SELECT * FROM meal_types WHERE status = 1 ORDER BY meal_time");
    $mealTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get patients with active diets
    $stmt = $pdo->query("
        SELECT pd.id AS patient_diet_id, pd.diet_type_id, pd.start_date,
               dt.diet_name, dt.is_chargeable,
               p.id AS patient_id, p.full_name, p.patient_id AS uhid,
               d.name AS ward_name,
               wb.bed_number
        FROM patient_diets pd
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        JOIN patients p ON pd.patient_id = p.id
        LEFT JOIN patient_admissions pa ON pd.admission_id = pa.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        WHERE pd.status = 'Active'
        ORDER BY d.name, wb.bed_number, p.full_name
    ");
    $activeDiets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all food items with category info
    $stmt = $pdo->query("
        SELECT ci.*, fc.name AS category_name, fc.icon AS category_icon, fc.color AS category_color 
        FROM canteen_items ci 
        LEFT JOIN food_categories fc ON ci.category_id = fc.id 
        WHERE ci.status = 1 
        ORDER BY ci.item_name
    ");
    $foodItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $patient_diet_id = (int)$_POST['patient_diet_id'];
        $meal_type_id = (int)$_POST['meal_type_id'];
        $order_date = $_POST['order_date'];
        $selected_items = $_POST['food_items'] ?? [];
        $special_instructions = trim($_POST['special_instructions'] ?? '');
        
        if (!$patient_diet_id) {
            throw new Exception('Please select a patient.');
        }
        if (!$meal_type_id) {
            throw new Exception('Please select a meal type.');
        }
        if (!$order_date) {
            throw new Exception('Order date is required.');
        }
        if (empty($selected_items)) {
            throw new Exception('Please select at least one food item.');
        }
        
        // Check if order already exists
        $stmt = $pdo->prepare("
            SELECT id FROM diet_orders 
            WHERE patient_diet_id = ? AND order_date = ? AND meal_type_id = ?
        ");
        $stmt->execute([$patient_diet_id, $order_date, $meal_type_id]);
        
        if ($stmt->fetch()) {
            throw new Exception('An order already exists for this patient, date, and meal type.');
        }
        
        // Create order
        $stmt = $pdo->prepare("
            INSERT INTO diet_orders (patient_diet_id, meal_type_id, order_date, special_instructions, preparation_status, created_by, created_at)
            VALUES (?, ?, ?, ?, 'Pending', ?, NOW())
        ");
        $stmt->execute([
            $patient_diet_id,
            $meal_type_id,
            $order_date,
            $special_instructions ?: null,
            $_SESSION['user_id'] ?? 1
        ]);
        
        $order_id = $pdo->lastInsertId();
        
        // Insert order items with quantities
        $quantities = $_POST['quantities'] ?? [];
        $stmtItem = $pdo->prepare("
            INSERT INTO diet_order_items (order_id, food_item_id, quantity) VALUES (?, ?, ?)
        ");
        foreach ($selected_items as $food_item_id) {
            $qty = isset($quantities[$food_item_id]) ? (float)$quantities[$food_item_id] : 1;
            if ($qty > 0) {
                $stmtItem->execute([$order_id, (int)$food_item_id, $qty]);
            }
        }
        
        $_SESSION['success_message'] = 'Diet order created successfully!';
        header('Location: index.php?date=' . $order_date);
        exit;
    }
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
}

$pageTitle = 'Create Diet Order';

// Convert food items to JSON for JavaScript
$foodItemsJson = json_encode(array_map(function($item) {
    return [
        'id' => $item['id'],
        'name' => $item['item_name'],
        'image' => $item['image'] ?? null,
        'category' => $item['category_name'] ?? '',
        'unit' => $item['unit'] ?? 'unit',
        'calories' => floatval($item['calories_per_unit'] ?? 0),
        'cost' => floatval($item['cost_per_unit'] ?? 0),
        'is_veg' => $item['is_vegetarian'] ?? 0
    ];
}, $foodItems));
?>

<style>
.pos-container { display: flex; gap: 15px; height: calc(100vh - 220px); min-height: 500px; }
.food-grid { flex: 1; overflow-y: auto; }
.cart-panel { width: 380px; display: flex; flex-direction: column; }

/* Square Food Cards */
.food-grid-item { padding: 6px; }
.food-card { 
    cursor: pointer; 
    transition: all 0.2s; 
    border: 2px solid #e9ecef; 
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
    position: relative;
}
.food-card:hover { 
    border-color: #28a745; 
    transform: translateY(-3px); 
    box-shadow: 0 6px 20px rgba(40,167,69,0.2); 
}
.food-card.in-cart { 
    border-color: #28a745; 
    background: linear-gradient(180deg, #f0fff4 0%, #fff 100%); 
}
.food-card.in-cart::after {
    content: '✓';
    position: absolute;
    top: 8px;
    left: 8px;
    width: 22px;
    height: 22px;
    background: #28a745;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: bold;
    z-index: 2;
}

/* Square Image Container */
.food-img-wrapper {
    position: relative;
    width: 100%;
    padding-bottom: 100%; /* 1:1 Aspect Ratio */
    overflow: hidden;
    background: #f8f9fa;
}
.food-img { 
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.food-img-placeholder { 
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    color: white; 
    font-size: 28px; 
}

/* Cart Styling */
.cart-items { flex: 1; overflow-y: auto; }
.cart-item { display: flex; align-items: center; padding: 10px; border-bottom: 1px solid #eee; }
.cart-item:hover { background: #f8f9fa; }
.cart-qty { width: 70px; }

/* Badges */
.veg-badge { 
    position: absolute; 
    top: 8px; 
    right: 8px; 
    z-index: 2;
    font-size: 10px;
    padding: 3px 6px;
    border-radius: 4px;
}
.qty-badge {
    position: absolute;
    top: 8px;
    left: 8px;
    background: #28a745;
    color: white;
    font-size: 11px;
    padding: 2px 8px;
    border-radius: 10px;
    z-index: 2;
}

/* Category Filter */
.category-filter { 
    display: flex; 
    gap: 8px; 
    flex-wrap: wrap; 
    margin-bottom: 15px; 
    padding-bottom: 12px;
    border-bottom: 1px solid #eee;
}
.category-btn { 
    padding: 6px 14px; 
    border-radius: 20px; 
    font-size: 12px; 
    border: 1px solid #ddd; 
    background: white; 
    cursor: pointer;
    transition: all 0.2s;
}
.category-btn:hover { 
    background: #f8f9fa; 
    border-color: #28a745;
}
.category-btn.active { 
    background: #28a745; 
    color: white; 
    border-color: #28a745; 
}

/* Food Card Body */
.food-card-body {
    padding: 8px 10px;
    text-align: center;
    background: #fff;
}
.food-card-body .food-name {
    font-size: 12px;
    font-weight: 600;
    color: #333;
    line-height: 1.3;
    height: 32px;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}
.food-card-body .food-meta {
    font-size: 10px;
    color: #6c757d;
    margin-top: 4px;
}
.food-card-body .food-price {
    font-size: 12px;
    font-weight: 600;
    color: #28a745;
    margin-top: 4px;
}

.total-section { background: #f8f9fa; padding: 15px; border-top: 2px solid #28a745; }
.empty-cart { text-align: center; padding: 40px 20px; color: #6c757d; }

/* Responsive Grid */
#foodItemsGrid { 
    display: grid; 
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); 
    gap: 10px; 
}
.food-grid-item { width: 100%; }

/* Mobile First - Small Screens */
@media (max-width: 767px) {
    .pos-container { 
        flex-direction: column; 
        height: auto; 
        min-height: auto;
    }
    .food-grid { 
        flex: none; 
        max-height: 50vh; 
        overflow-y: auto;
    }
    .cart-panel { 
        width: 100%; 
        margin-top: 15px;
    }
    .cart-items { 
        max-height: 150px; 
        overflow-y: auto;
    }
    #foodItemsGrid { 
        grid-template-columns: repeat(3, 1fr); 
        gap: 6px;
    }
    .food-card-body { padding: 6px; }
    .food-card-body .food-name { font-size: 10px; height: 26px; }
    .food-card-body .food-meta { font-size: 9px; }
    .food-card-body .food-price { font-size: 10px; }
    .category-filter { gap: 5px; padding-bottom: 8px; }
    .category-btn { padding: 4px 10px; font-size: 11px; }
    .veg-badge { font-size: 8px; padding: 2px 4px; top: 4px; right: 4px; }
    .food-card.in-cart::after { width: 18px; height: 18px; font-size: 10px; top: 4px; left: 4px; }
    .cart-item { padding: 8px; font-size: 12px; }
    .cart-qty { width: 55px; }
    .total-section { padding: 10px; }
    #placeOrderBtn { padding: 10px; font-size: 14px; }
}

/* Medium Screens */
@media (min-width: 768px) and (max-width: 991px) {
    .pos-container { 
        flex-direction: column; 
        height: auto;
    }
    .cart-panel { 
        width: 100%; 
        margin-top: 15px;
    }
    .cart-items { max-height: 200px; }
    #foodItemsGrid { grid-template-columns: repeat(4, 1fr); }
}

@media (min-width: 992px) {
    #foodItemsGrid { grid-template-columns: repeat(5, 1fr); }
}
@media (min-width: 1200px) {
    #foodItemsGrid { grid-template-columns: repeat(6, 1fr); }
}

/* Floating Cart Button for Mobile */
.mobile-cart-toggle {
    display: none;
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: #28a745;
    color: white;
    border: none;
    box-shadow: 0 4px 15px rgba(40,167,69,0.4);
    z-index: 1000;
    font-size: 20px;
}
.mobile-cart-toggle .badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #dc3545;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
}

@media (max-width: 767px) {
    .cart-panel.mobile-hidden { display: none; }
    .cart-panel.mobile-visible { 
        display: flex;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        z-index: 999;
        max-height: 60vh;
        background: white;
        box-shadow: 0 -5px 20px rgba(0,0,0,0.15);
        border-radius: 15px 15px 0 0;
    }
    .mobile-cart-toggle { display: flex; align-items: center; justify-content: center; }
}
</style>

<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (empty($activeDiets)): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle me-2"></i>
    No patients with active diets found. Please assign diets to patients first.
    <a href="../patient-diets/create.php" class="btn btn-sm btn-warning ms-2">Assign Diet</a>
</div>
<?php else: ?>

<form method="POST" id="createOrderForm">
<!-- Header: Patient & Meal Selection -->
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="row align-items-end g-2">
            <div class="col-12 col-md-4">
                <label class="form-label mb-1 small">Patient <span class="text-danger">*</span></label>
                <select name="patient_diet_id" id="patient_diet_id" class="form-select form-select-sm select2" required>
                    <option value="">Select patient...</option>
                    <?php foreach ($activeDiets as $diet): ?>
                    <option value="<?php echo $diet['patient_diet_id']; ?>"
                            data-diet-name="<?php echo htmlspecialchars($diet['diet_name']); ?>"
                            data-ward="<?php echo htmlspecialchars($diet['ward_name'] ?? ''); ?>"
                            data-bed="<?php echo htmlspecialchars($diet['bed_number'] ?? ''); ?>"
                            <?php echo $preselect_patient == $diet['patient_diet_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($diet['full_name']); ?> (<?php echo $diet['uhid']; ?>) - 
                        <?php echo htmlspecialchars($diet['ward_name'] ?? 'N/A'); ?>/Bed <?php echo htmlspecialchars($diet['bed_number'] ?? '-'); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label mb-1 small">Date <span class="text-danger">*</span></label>
                <input type="date" name="order_date" id="order_date" class="form-control form-control-sm" 
                       value="<?php echo htmlspecialchars($preselect_date); ?>" required>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label mb-1 small">Meal <span class="text-danger">*</span></label>
                <select name="meal_type_id" id="meal_type_id" class="form-select form-select-sm" required>
                    <option value="">Select...</option>
                    <?php foreach ($mealTypes as $meal): ?>
                    <option value="<?php echo $meal['id']; ?>">
                        <?php echo htmlspecialchars($meal['meal_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-10 col-md-3">
                <label class="form-label mb-1 small">Special Instructions</label>
                <input type="text" name="special_instructions" class="form-control form-control-sm" placeholder="Any notes...">
            </div>
            <div class="col-2 col-md-1">
                <a href="index.php" class="btn btn-outline-secondary btn-sm w-100" title="Back">
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- POS Layout -->
<div class="pos-container">
    <!-- Food Items Grid -->
    <div class="food-grid">
        <div class="card h-100">
            <div class="card-header py-2">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="fas fa-utensils me-2"></i>Food Items</h6>
                    <input type="text" id="foodSearch" class="form-control form-control-sm" style="width: 200px;" placeholder="Search...">
                </div>
            </div>
            <div class="card-body py-2">
                <!-- Category Filter -->
                <div class="category-filter">
                    <button type="button" class="category-btn active" data-category="all">All</button>
                    <?php 
                    $categories = array_unique(array_filter(array_column($foodItems, 'category_name')));
                    foreach ($categories as $cat): ?>
                    <button type="button" class="category-btn" data-category="<?php echo strtolower($cat); ?>"><?php echo htmlspecialchars($cat); ?></button>
                    <?php endforeach; ?>
                </div>
                
                <!-- Food Grid -->
                <div id="foodItemsGrid">
                    <?php foreach ($foodItems as $item): ?>
                    <div class="food-grid-item" 
                         data-id="<?php echo $item['id']; ?>"
                         data-name="<?php echo strtolower($item['item_name']); ?>"
                         data-category="<?php echo strtolower($item['category_name'] ?? ''); ?>">
                        <div class="food-card" onclick="addToCart(<?php echo $item['id']; ?>)">
                            <div class="food-img-wrapper">
                                <?php if (!empty($item['image'])): ?>
                                <img src="<?php echo url($item['image']); ?>" class="food-img" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                                <?php else: ?>
                                <div class="food-img-placeholder">
                                    <i class="fas fa-utensils"></i>
                                </div>
                                <?php endif; ?>
                                <?php if ($item['is_vegetarian']): ?>
                                <span class="badge bg-success veg-badge">VEG</span>
                                <?php endif; ?>
                            </div>
                            <div class="food-card-body">
                                <div class="food-name"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                <div class="food-meta"><?php echo number_format($item['calories_per_unit'] ?? 0, 0); ?> cal / <?php echo $item['unit'] ?? 'unit'; ?></div>
                                <?php if (!empty($item['cost_per_unit'])): ?>
                                <div class="food-price">Rs. <?php echo number_format($item['cost_per_unit'], 0); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cart Panel -->
    <div class="cart-panel mobile-hidden" id="cartPanel">
        <div class="card h-100">
            <div class="card-header bg-success text-white py-2 d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Order Cart <span class="badge bg-light text-dark ms-2" id="cartCount">0</span></h6>
                <button type="button" class="btn btn-sm btn-light d-md-none" onclick="toggleMobileCart()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="cart-items" id="cartItems">
                <div class="empty-cart" id="emptyCart">
                    <i class="fas fa-shopping-basket fa-3x mb-3 text-muted"></i>
                    <p>Click on food items to add to order</p>
                </div>
            </div>
            <div class="total-section">
                <div class="d-flex justify-content-between mb-2">
                    <span>Total Items:</span>
                    <strong><span id="totalItems">0</span></strong>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span>Total Calories:</span>
                    <strong><span id="totalCalories">0</span> cal</strong>
                </div>
                <button type="submit" class="btn btn-success btn-lg w-100" id="placeOrderBtn" disabled>
                    <i class="fas fa-paper-plane me-2"></i>Place Order
                </button>
            </div>
            
            <!-- Hidden inputs for form submission -->
            <div id="hiddenInputs"></div>
        </div>
    </div>
</div>

</form>

<!-- Mobile Cart Toggle Button -->
<button type="button" class="mobile-cart-toggle" id="mobileCartBtn" onclick="toggleMobileCart()">
    <i class="fas fa-shopping-cart"></i>
    <span class="badge" id="mobileCartCount">0</span>
</button>

<?php endif; ?>

<script>
var foodItemsData = <?php echo $foodItemsJson; ?>;
var cart = {};

(function waitForJQuery() {
    if (typeof window.jQuery !== 'undefined') {
        initPOS();
    } else {
        setTimeout(waitForJQuery, 50);
    }
})();

function initPOS() {
    var $ = window.jQuery;
    
    $(document).ready(function() {
        // Initialize Select2
        $('#patient_diet_id').select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'Select patient...'
        });
        
        // Food search
        $('#foodSearch').on('keyup', function() {
            var search = $(this).val().toLowerCase();
            $('.food-grid-item').each(function() {
                var name = $(this).data('name');
                $(this).toggle(name.indexOf(search) !== -1);
            });
        });
        
        // Category filter
        $('.category-btn').on('click', function() {
            $('.category-btn').removeClass('active');
            $(this).addClass('active');
            var cat = $(this).data('category');
            
            if (cat === 'all') {
                $('.food-grid-item').show();
            } else {
                $('.food-grid-item').each(function() {
                    $(this).toggle($(this).data('category') === cat);
                });
            }
        });
        
        // Form submit validation
        $('#createOrderForm').on('submit', function(e) {
            // Update hidden inputs FIRST
            updateHiddenInputs();
            
            if (Object.keys(cart).length === 0) {
                e.preventDefault();
                swal({
                    icon: 'warning',
                    title: 'Empty Cart',
                    text: 'Please add at least one food item to the order.'
                });
                return false;
            }
            return true;
        });
    });
}

function addToCart(foodId) {
    var food = foodItemsData.find(function(f) { return f.id == foodId; });
    if (!food) return;
    
    if (cart[foodId]) {
        cart[foodId].qty += 1;
    } else {
        cart[foodId] = {
            id: food.id,
            name: food.name,
            unit: food.unit,
            calories: food.calories,
            qty: 1
        };
    }
    
    // Mark card as in-cart
    document.querySelector('.food-grid-item[data-id="' + foodId + '"] .food-card').classList.add('in-cart');
    
    renderCart();
}

function updateQty(foodId, qty) {
    qty = parseFloat(qty) || 0;
    if (qty <= 0) {
        removeFromCart(foodId);
    } else {
        cart[foodId].qty = qty;
        renderCart();
    }
}

function removeFromCart(foodId) {
    delete cart[foodId];
    document.querySelector('.food-grid-item[data-id="' + foodId + '"] .food-card').classList.remove('in-cart');
    renderCart();
}

function renderCart() {
    var cartHtml = '';
    var totalItems = 0;
    var totalCalories = 0;
    
    for (var id in cart) {
        var item = cart[id];
        var itemCal = item.qty * item.calories;
        totalItems++;
        totalCalories += itemCal;
        
        cartHtml += '<div class="cart-item">' +
            '<div class="flex-grow-1">' +
                '<strong>' + item.name + '</strong><br>' +
                '<small class="text-muted">' + item.calories + ' cal/' + item.unit + ' = <span class="text-success">' + itemCal.toFixed(1) + ' cal</span></small>' +
            '</div>' +
            '<input type="number" class="form-control form-control-sm cart-qty" value="' + item.qty + '" ' +
                'min="0.1" step="0.1" onchange="updateQty(' + id + ', this.value)">' +
            '<span class="ms-1 text-muted">' + item.unit + '</span>' +
            '<button type="button" class="btn btn-sm btn-link text-danger ms-2" onclick="removeFromCart(' + id + ')">' +
                '<i class="fas fa-trash"></i>' +
            '</button>' +
        '</div>';
    }
    
    document.getElementById('cartItems').innerHTML = cartHtml || '<div class="empty-cart" id="emptyCart"><i class="fas fa-shopping-basket fa-3x mb-3 text-muted"></i><p>Click on food items to add to order</p></div>';
    document.getElementById('cartCount').textContent = totalItems;
    document.getElementById('totalItems').textContent = totalItems;
    document.getElementById('totalCalories').textContent = totalCalories.toFixed(1);
    document.getElementById('placeOrderBtn').disabled = (totalItems === 0);
    
    // Update mobile cart count
    var mobileCountEl = document.getElementById('mobileCartCount');
    if (mobileCountEl) {
        mobileCountEl.textContent = totalItems;
        mobileCountEl.style.display = totalItems > 0 ? 'flex' : 'none';
    }
    
    updateHiddenInputs();
}

function updateHiddenInputs() {
    var html = '';
    for (var id in cart) {
        html += '<input type="hidden" name="food_items[]" value="' + id + '">';
        html += '<input type="hidden" name="quantities[' + id + ']" value="' + cart[id].qty + '">';
    }
    document.getElementById('hiddenInputs').innerHTML = html;
}

// Mobile cart toggle
function toggleMobileCart() {
    var panel = document.getElementById('cartPanel');
    if (panel.classList.contains('mobile-hidden')) {
        panel.classList.remove('mobile-hidden');
        panel.classList.add('mobile-visible');
    } else {
        panel.classList.remove('mobile-visible');
        panel.classList.add('mobile-hidden');
    }
}
</script>
