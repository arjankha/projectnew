<?php
/**
 * Meal Sticker Printing
 * Print 3x2 inch thermal label stickers for meals
 * Supports single or bulk printing
 * 
 * This is a standalone page - no layout/header/footer
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load only essential includes (no layout)
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/core/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/settings_helper.php';

// Check permission - Only Kitchen and Admin
if (!hasPermission('kitchen.access') && !hasPermission('dietary.manage') && !hasPermission('admin.access')) {
    die('Access denied. Only Kitchen and Admin staff can print stickers.');
}

// Get order IDs - support both single and bulk
$orderIds = [];
if (isset($_GET['order_ids'])) {
    $orderIds = array_map('intval', explode(',', $_GET['order_ids']));
    $orderIds = array_filter($orderIds);
} elseif (isset($_GET['order_id'])) {
    $orderIds = [(int)$_GET['order_id']];
}

if (empty($orderIds)) {
    die('No orders specified.');
}

try {
    $pdo = getDatabaseConnection();
    
    // Fetch order details for all orders
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = $pdo->prepare("
        SELECT 
            do.id AS order_id,
            do.order_date,
            do.prepared_at,
            do.preparation_status,
            do.special_instructions,
            p.full_name AS patient_name,
            p.patient_id AS uhid,
            d.name AS ward_name,
            d.short_name AS ward_short,
            wb.bed_number,
            dt.diet_name,
            mt.meal_name,
            mt.meal_time
        FROM diet_orders do
        JOIN patient_diets pd ON do.patient_diet_id = pd.id
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        JOIN patients p ON pd.patient_id = p.id
        JOIN meal_types mt ON do.meal_type_id = mt.id
        LEFT JOIN patient_admissions pa ON pd.admission_id = pa.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        WHERE do.id IN ($placeholders)
        ORDER BY d.name, CAST(wb.bed_number AS UNSIGNED)
    ");
    $stmt->execute($orderIds);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($orders)) {
        die('No orders found.');
    }
    
    // Get food items for each order
    $orderFoodItems = [];
    $itemPlaceholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = $pdo->prepare("
        SELECT doi.order_id, ci.item_name, ci.unit, doi.quantity
        FROM diet_order_items doi
        JOIN canteen_items ci ON doi.food_item_id = ci.id
        WHERE doi.order_id IN ($itemPlaceholders)
        ORDER BY ci.item_name
    ");
    $stmt->execute($orderIds);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $orderFoodItems[$row['order_id']][] = $row;
    }
    
    // Get hospital name
    $hospitalName = getSetting('hospital_name') ?? 'Hospital';
    
} catch (Exception $e) {
    die('Error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meal Stickers - <?php echo count($orders); ?> Labels</title>
    <style>
        /* Reset and Page Setup for 3x2 inch thermal label */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        @page {
            size: 3in 2in;
            margin: 0;
        }
        
        body {
            width: 3in;
            height: 2in;
            font-family: 'Arial', 'Helvetica', sans-serif;
            font-size: 9pt;
            line-height: 1.2;
            color: #000;
            background: #fff;
        }
        
        .sticker {
            width: 100%;
            height: 100%;
            padding: 0.1in;
            border: 1px solid #000;
        }
        
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 2px;
            margin-bottom: 3px;
        }
        
        .meal-info {
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .patient-section {
            margin-bottom: 2px;
            border-bottom: 1px dashed #999;
            padding-bottom: 2px;
        }
        
        .patient-name {
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .location-row {
            font-size: 8pt;
        }
        
        .food-section {
            border: 1px solid #000;
            padding: 4px 6px;
            margin-bottom: 3px;
            background: #f8f8f8;
            max-height: 0.8in;
            overflow: hidden;
        }
        
        .food-item {
            display: flex;
            justify-content: space-between;
            font-size: 9pt;
            line-height: 1.4;
            font-weight: 500;
        }
        
        .food-name {
            flex: 1;
        }
        
        .food-qty {
            font-weight: bold;
            text-align: right;
            min-width: 50px;
        }
        
        .footer {
            text-align: center;
            font-size: 7pt;
            border-top: 1px dashed #000;
            padding-top: 2px;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                width: auto;
                height: auto;
            }
            
            .sticker {
                page-break-inside: avoid;
            }
            
            .page-break {
                page-break-before: always;
            }
            
            .no-print {
                display: none !important;
            }
        }
        
        @media screen {
            body {
                margin: 20px auto;
                border: none;
                width: auto;
                height: auto;
            }
            
            .sticker {
                margin: 20px auto;
                border: 1px dashed #ccc;
            }
            
            .print-button {
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 10px 20px;
                background: #007bff;
                color: white;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 14px;
            }
            
            .print-button:hover {
                background: #0056b3;
            }
        }
    </style>
</head>
<body>
    <?php if (!isset($_GET['modal'])): ?>
    <button class="print-button no-print" onclick="window.print()">
        Print <?php echo count($orders); ?> Sticker<?php echo count($orders) > 1 ? 's' : ''; ?>
    </button>
    <?php endif; ?>
    
    <?php foreach ($orders as $index => $order): ?>
    <div class="sticker <?php echo $index > 0 ? 'page-break' : ''; ?>">
        <!-- Header Row: Meal & Diet Type -->
        <div class="header">
            <div class="meal-info">
                <?php echo htmlspecialchars($order['meal_name']); ?> | 
                <?php echo htmlspecialchars($order['diet_name']); ?>
            </div>
        </div>
        
        <!-- Patient Info & Location -->
        <div class="patient-section">
            <div class="patient-name"><?php echo htmlspecialchars($order['patient_name']); ?></div>
            <div class="location-row">
                <?php echo htmlspecialchars($order['ward_name'] ?? 'N/A'); ?> - Bed <?php echo htmlspecialchars($order['bed_number'] ?? 'N/A'); ?>
            </div>
        </div>
        
        <!-- Food Items -->
        <div class="food-section">
            <?php if (!empty($orderFoodItems[$order['order_id']])): ?>
                <?php foreach ($orderFoodItems[$order['order_id']] as $item): ?>
                <div class="food-item">
                    <span class="food-name"><?php echo htmlspecialchars($item['item_name']); ?></span>
                    <span class="food-qty"><?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit'] ?? ''); ?></span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="food-item"><em>Standard diet items</em></div>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <span>Prepared: <?php echo $order['prepared_at'] ? date('d/m/Y h:i A', strtotime($order['prepared_at'])) : 'Pending'; ?></span>
        </div>
    </div>
    <?php endforeach; ?>
    
    <script>
        // Only auto-print when auto parameter is set
        <?php if (isset($_GET['auto'])): ?>
        window.onload = function() {
            setTimeout(function() {
                window.print();
                setTimeout(function() {
                    window.close();
                }, 500);
            }, 200);
        };
        <?php endif; ?>
    </script>
</body>
</html>
