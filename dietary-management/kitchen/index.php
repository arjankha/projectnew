<?php
/**
 * Kitchen View - Food Preparation & Dispatch
 * Streamlined workflow: Orders → Prepare → Print Label → Dispatch
 */
include '../../includes/initial.php';

if (!hasPermission('kitchen.access') && !hasPermission('dietary.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$filter_date = $_GET['date'] ?? date('Y-m-d');
$filter_meal = $_GET['meal'] ?? '';
$filter_status = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

try {
    $pdo = getDatabaseConnection();
    
    // Handle actions
    if (isset($_POST['action'])) {
        $order_id = (int)$_POST['order_id'];
        
        if ($_POST['action'] === 'mark_prepared') {
            $stmt = $pdo->prepare("
                UPDATE diet_orders 
                SET preparation_status = 'Prepared', prepared_by = ?, prepared_at = NOW(), updated_by = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'] ?? 1, $_SESSION['user_id'] ?? 1, $order_id]);
            $_SESSION['success_message'] = 'Order marked as prepared.';
        }
        
        if ($_POST['action'] === 'mark_delivered') {
            $stmt = $pdo->prepare("
                UPDATE diet_orders 
                SET preparation_status = 'Delivered', delivered_by = ?, delivered_at = NOW(), updated_by = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'] ?? 1, $_SESSION['user_id'] ?? 1, $order_id]);
            $_SESSION['success_message'] = 'Order dispatched successfully.';
        }
        
        if ($_POST['action'] === 'cancel_order') {
            $cancel_reason = trim($_POST['cancel_reason'] ?? 'Cancelled from kitchen');
            $stmt = $pdo->prepare("
                UPDATE diet_orders 
                SET preparation_status = 'Cancelled', cancelled_by = ?, cancelled_at = NOW(), cancel_reason = ?, updated_by = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'] ?? 1, $cancel_reason, $_SESSION['user_id'] ?? 1, $order_id]);
            $_SESSION['success_message'] = 'Order cancelled.';
        }
        
        // Bulk actions
        if ($_POST['action'] === 'bulk_prepare' && !empty($_POST['order_ids'])) {
            $ids = array_map('intval', $_POST['order_ids']);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("
                UPDATE diet_orders 
                SET preparation_status = 'Prepared', prepared_by = ?, prepared_at = NOW()
                WHERE id IN ($placeholders) AND preparation_status = 'Pending'
            ");
            $stmt->execute(array_merge([$_SESSION['user_id'] ?? 1], $ids));
            $_SESSION['success_message'] = count($ids) . ' orders marked as prepared.';
        }
        
        if ($_POST['action'] === 'bulk_deliver' && !empty($_POST['order_ids'])) {
            $ids = array_map('intval', $_POST['order_ids']);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("
                UPDATE diet_orders 
                SET preparation_status = 'Delivered', delivered_by = ?, delivered_at = NOW()
                WHERE id IN ($placeholders) AND preparation_status = 'Prepared'
            ");
            $stmt->execute(array_merge([$_SESSION['user_id'] ?? 1], $ids));
            $_SESSION['success_message'] = count($ids) . ' orders dispatched.';
        }
        
        header('Location: index.php?date=' . $filter_date . '&meal=' . $filter_meal . '&status=' . $filter_status . '&search=' . urlencode($search));
        exit;
    }
    
    // Get meal types
    $stmt = $pdo->query("SELECT * FROM meal_types WHERE status = 1 ORDER BY meal_time");
    $mealTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Build query
    $sql = "
        SELECT 
            do.id AS order_id,
            do.order_date,
            do.preparation_status,
            do.special_instructions,
            do.prepared_at,
            do.delivered_at,
            do.created_at AS order_created_at,
            p.full_name AS patient_name,
            p.patient_id AS uhid,
            d.name AS ward_name,
            wb.bed_number,
            dt.diet_name,
            mt.meal_name,
            mt.meal_time,
            mt.id AS meal_type_id
        FROM diet_orders do
        JOIN patient_diets pd ON do.patient_diet_id = pd.id
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        JOIN patients p ON pd.patient_id = p.id
        JOIN meal_types mt ON do.meal_type_id = mt.id
        LEFT JOIN patient_admissions pa ON pd.admission_id = pa.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        WHERE do.order_date = ?
    ";
    
    $params = [$filter_date];
    
    if ($filter_status) {
        $sql .= " AND do.preparation_status = ?";
        $params[] = $filter_status;
    }
    
    if ($filter_meal) {
        $sql .= " AND do.meal_type_id = ?";
        $params[] = $filter_meal;
    }
    
    if ($search) {
        $sql .= " AND (p.full_name LIKE ? OR p.patient_id LIKE ? OR d.name LIKE ? OR wb.bed_number LIKE ?)";
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY do.created_at ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get food items for each order
    $orderFoodItems = [];
    if (!empty($orders)) {
        $orderIds = array_column($orders, 'order_id');
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = $pdo->prepare("
            SELECT doi.order_id, ci.item_name, ci.unit, doi.quantity
            FROM diet_order_items doi
            JOIN canteen_items ci ON doi.food_item_id = ci.id
            WHERE doi.order_id IN ($placeholders)
            ORDER BY ci.item_name
        ");
        $stmt->execute($orderIds);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $orderFoodItems[$row['order_id']][] = $row;
        }
    }
    
    // Summary counts (without search filter to show totals)
    $stmt = $pdo->prepare("
        SELECT preparation_status, COUNT(*) as count 
        FROM diet_orders 
        WHERE order_date = ? 
        GROUP BY preparation_status
    ");
    $stmt->execute([$filter_date]);
    $statusCounts = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $statusCounts[$row['preparation_status']] = $row['count'];
    }
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $orders = [];
    $mealTypes = [];
    $statusCounts = [];
    $orderFoodItems = [];
}

$pageTitle = 'Kitchen';
?>

<style>
/* Order Cards */
.order-card { 
    transition: all 0.2s; 
    border-radius: 12px;
    border: 2px solid #e0e0e0;
    overflow: hidden;
}
.order-card:hover { 
    transform: translateY(-3px); 
    box-shadow: 0 8px 25px rgba(0,0,0,0.15); 
}
.order-card .card-header {
    font-size: 14px;
    padding: 10px 15px;
    border-bottom: 2px solid rgba(0,0,0,0.1);
}
.order-card .card-body {
    padding: 12px 15px;
}
.order-card .card-footer {
    padding: 10px 15px;
    background: #f8f9fa;
}
.food-list { font-size: 13px; max-height: 120px; overflow-y: auto; }
.food-list li { padding: 3px 0; border-bottom: 1px dashed #eee; }
.food-list li:last-child { border-bottom: none; }

/* Status Tabs - Large & Clear */
.status-tabs-container {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}
.status-tab-item {
    flex: 1;
    min-width: 150px;
    padding: 15px 20px;
    border-radius: 12px;
    text-align: center;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s;
    border: 3px solid transparent;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
}
.status-tab-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}
.status-tab-item .count {
    font-size: 28px;
    font-weight: 700;
    line-height: 1;
}
.status-tab-item .label {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Tab Colors */
.tab-all { background: #f0f0f0; color: #333; border-color: #ccc; }
.tab-all.active, .tab-all:hover { background: #333; color: white; border-color: #333; }

.tab-pending { background: #fff8e1; color: #f57c00; border-color: #ffcc80; }
.tab-pending.active, .tab-pending:hover { background: #ff9800; color: white; border-color: #ff9800; }

.tab-ready { background: #e3f2fd; color: #1976d2; border-color: #90caf9; }
.tab-ready.active, .tab-ready:hover { background: #2196f3; color: white; border-color: #2196f3; }

.tab-dispatched { background: #e8f5e9; color: #388e3c; border-color: #a5d6a7; }
.tab-dispatched.active, .tab-dispatched:hover { background: #4caf50; color: white; border-color: #4caf50; }

.tab-cancelled { background: #ffebee; color: #d32f2f; border-color: #ef9a9a; }
.tab-cancelled.active, .tab-cancelled:hover { background: #f44336; color: white; border-color: #f44336; }

/* Card Status Colors */
.card-pending { border-left: 5px solid #ff9800 !important; }
.card-ready { border-left: 5px solid #2196f3 !important; }
.card-dispatched { border-left: 5px solid #4caf50 !important; }
.card-cancelled { border-left: 5px solid #f44336 !important; }

/* Timer Styles */
.order-timer {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 15px;
    background: #f0f0f0;
}
.order-timer.timer-ok { background: #e8f5e9; color: #388e3c; }
.order-timer.timer-warning { background: #fff8e1; color: #f57c00; }
.order-timer.timer-danger { background: #ffebee; color: #d32f2f; animation: timer-pulse 1s infinite; }
@keyframes timer-pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.6; } }

.badge-count { font-size: 11px; padding: 2px 6px; }
@media print { .no-print { display: none !important; } }

/* Dashboard Mode Styles */
.dashboard-header { background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); color: white; padding: 15px 20px; border-radius: 12px; margin-bottom: 15px; }
.dashboard-header h3 { margin: 0; }
.dashboard-clock { font-size: 1.5rem; font-weight: bold; }
.refresh-indicator { display: inline-block; width: 10px; height: 10px; background: #28a745; border-radius: 50%; margin-right: 5px; animation: pulse 2s infinite; }
@keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
.auto-refresh-status { font-size: 12px; color: #aaa; }
.pending-alert { animation: highlight 1s ease-in-out; }
@keyframes highlight { 0%, 100% { background-color: inherit; } 50% { background-color: #fff3cd; } }

/* Responsive */
@media (max-width: 768px) {
    .status-tab-item { min-width: 100px; padding: 10px; }
    .status-tab-item .count { font-size: 22px; }
}

/* Fullscreen mode */
:fullscreen { background: #f8f9fa; overflow: auto; }
:fullscreen .main-navigation, :fullscreen .breadcrumb-container { display: none !important; }
:fullscreen .container-fluid { padding-top: 0 !important; max-width: 100% !important; }
:fullscreen .order-card { font-size: 1.05rem; }
:fullscreen .status-tab-item .count { font-size: 36px; }
:fullscreen .dashboard-header { border-radius: 0; margin: 0 -12px 15px -12px; padding: 15px 20px; }
#fullscreenBtn .fa-compress { display: none; }
:fullscreen #fullscreenBtn .fa-expand { display: none; }
:fullscreen #fullscreenBtn .fa-compress { display: inline; }
</style>

<div class="dashboard-header d-flex align-items-center justify-content-between no-print">
    <div>
        <h3 class="fw-bold mb-0">
            <i class="fas fa-fire me-2 text-danger"></i>Kitchen Dashboard
        </h3>
        <small class="text-light">
            <span class="refresh-indicator"></span>
            Status: <span id="refreshCountdown">Live</span>
            <span class="ms-3">| <?php echo date('l, d M Y'); ?></span>
            <span class="ms-2 text-warning" style="font-size: 10px;">New orders auto-refresh</span>
        </small>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="dashboard-clock" id="liveClock"><?php echo date('h:i:s A'); ?></div>
        <div class="btn-group">
            <button class="btn btn-outline-light btn-sm" onclick="toggleFullscreen()" id="fullscreenBtn" title="Fullscreen">
                <i class="fas fa-expand"></i><i class="fas fa-compress"></i>
            </button>
            <button class="btn btn-outline-light btn-sm" onclick="toggleAutoRefresh()" id="autoRefreshBtn">
                <i class="fas fa-sync-alt me-1"></i>Live
            </button>
            <button class="btn btn-outline-light btn-sm" onclick="location.reload()">
                <i class="fas fa-redo"></i>
            </button>
            <a href="../index.php" class="btn btn-outline-light btn-sm">
                <i class="fa fa-arrow-left"></i>
            </a>
        </div>
    </div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show py-2 no-print">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show py-2 no-print">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-3 no-print">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-auto">
                <input type="date" name="date" class="form-control form-control-sm" value="<?php echo $filter_date; ?>" onchange="this.form.submit()">
            </div>
            <div class="col-auto">
                <select name="meal" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Meals</option>
                    <?php foreach ($mealTypes as $meal): ?>
                    <option value="<?php echo $meal['id']; ?>" <?php echo $filter_meal == $meal['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($meal['meal_name']); ?> (<?php echo date('h:i A', strtotime($meal['meal_time'])); ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <input type="hidden" name="status" value="<?php echo $filter_status; ?>">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Patient, Ward, Bed..." 
                           value="<?php echo htmlspecialchars($search); ?>" style="width: 180px;">
                    <?php if ($search): ?>
                    <a href="?date=<?php echo $filter_date; ?>&meal=<?php echo $filter_meal; ?>&status=<?php echo $filter_status; ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-auto ms-auto">
                <span class="text-muted"><?php echo date('l, d M Y', strtotime($filter_date)); ?></span>
            </div>
        </form>
    </div>
</div>

<!-- Status Tabs - Large Cards -->
<div class="status-tabs-container no-print">
    <a href="?date=<?php echo $filter_date; ?>&meal=<?php echo $filter_meal; ?>&status=&search=<?php echo urlencode($search); ?>" 
       class="status-tab-item tab-all <?php echo $filter_status === '' ? 'active' : ''; ?>">
        <span class="count"><?php echo array_sum($statusCounts); ?></span>
        <span class="label"><i class="fas fa-list me-1"></i>All Orders</span>
    </a>
    <a href="?date=<?php echo $filter_date; ?>&meal=<?php echo $filter_meal; ?>&status=Pending&search=<?php echo urlencode($search); ?>" 
       class="status-tab-item tab-pending <?php echo $filter_status === 'Pending' ? 'active' : ''; ?>">
        <span class="count"><?php echo $statusCounts['Pending'] ?? 0; ?></span>
        <span class="label"><i class="fas fa-clock me-1"></i>Pending</span>
    </a>
    <a href="?date=<?php echo $filter_date; ?>&meal=<?php echo $filter_meal; ?>&status=Prepared&search=<?php echo urlencode($search); ?>" 
       class="status-tab-item tab-ready <?php echo $filter_status === 'Prepared' ? 'active' : ''; ?>">
        <span class="count"><?php echo $statusCounts['Prepared'] ?? 0; ?></span>
        <span class="label"><i class="fas fa-fire me-1"></i>Ready to Dispatch</span>
    </a>
    <a href="?date=<?php echo $filter_date; ?>&meal=<?php echo $filter_meal; ?>&status=Delivered&search=<?php echo urlencode($search); ?>" 
       class="status-tab-item tab-dispatched <?php echo $filter_status === 'Delivered' ? 'active' : ''; ?>">
        <span class="count"><?php echo $statusCounts['Delivered'] ?? 0; ?></span>
        <span class="label"><i class="fas fa-check me-1"></i>Dispatched</span>
    </a>
    <a href="?date=<?php echo $filter_date; ?>&meal=<?php echo $filter_meal; ?>&status=Cancelled&search=<?php echo urlencode($search); ?>" 
       class="status-tab-item tab-cancelled <?php echo $filter_status === 'Cancelled' ? 'active' : ''; ?>">
        <span class="count"><?php echo $statusCounts['Cancelled'] ?? 0; ?></span>
        <span class="label"><i class="fas fa-times me-1"></i>Cancelled</span>
    </a>
</div>



<!-- Orders Grid -->
<?php if (empty($orders)): ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="fas fa-clipboard-check fa-4x text-muted mb-4"></i>
        <h5>No <?php echo strtolower($filter_status ?: ''); ?> Orders</h5>
        <p class="text-muted mb-0">
            <?php if ($search): ?>
            No results for "<?php echo htmlspecialchars($search); ?>"
            <?php else: ?>
            No <?php echo strtolower($filter_status ?: 'orders'); ?> for <?php echo date('d M Y', strtotime($filter_date)); ?>
            <?php endif; ?>
        </p>
    </div>
</div>
<?php else: ?>

<form id="bulkForm" method="POST">
    <input type="hidden" name="action" id="bulkAction" value="">
    
    <div class="row">
        <?php foreach ($orders as $order): 
            $cardClass = match($order['preparation_status']) {
                'Pending' => 'card-pending',
                'Prepared' => 'card-ready',
                'Delivered' => 'card-dispatched',
                'Cancelled' => 'card-cancelled',
                default => ''
            };
            $headerBg = match($order['preparation_status']) {
                'Pending' => 'bg-warning bg-opacity-25',
                'Prepared' => 'bg-info bg-opacity-25',
                'Delivered' => 'bg-success bg-opacity-25',
                'Cancelled' => 'bg-danger bg-opacity-25',
                default => ''
            };
            
            // Calculate elapsed time
            $timerText = '';
            $timerClass = 'timer-ok';
            $timerLabel = '';
            
            if ($order['preparation_status'] === 'Pending') {
                $orderTime = strtotime($order['order_created_at']);
                $elapsed = time() - $orderTime;
                $timerLabel = 'Waiting';
            } elseif ($order['preparation_status'] === 'Prepared') {
                $orderTime = strtotime($order['prepared_at']);
                $elapsed = time() - $orderTime;
                $timerLabel = 'Ready';
            } else {
                $elapsed = 0;
            }
            
            if ($elapsed > 0) {
                $hours = floor($elapsed / 3600);
                $mins = floor(($elapsed % 3600) / 60);
                
                if ($hours > 0) {
                    $timerText = $hours . 'h ' . $mins . 'm';
                } else {
                    $timerText = $mins . 'm';
                }
                
                // Color coding: ok < 30min, warning 30-60min, danger > 60min
                if ($elapsed > 3600) {
                    $timerClass = 'timer-danger';
                } elseif ($elapsed > 1800) {
                    $timerClass = 'timer-warning';
                }
            }
        ?>
        <div class="col-md-6 col-lg-4 mb-3">
            <div class="card order-card h-100 <?php echo $cardClass; ?>" data-order-id="<?php echo $order['order_id']; ?>" 
                 data-created="<?php echo strtotime($order['order_created_at']); ?>"
                 data-prepared="<?php echo $order['prepared_at'] ? strtotime($order['prepared_at']) : ''; ?>"
                 data-status="<?php echo $order['preparation_status']; ?>">
                <div class="card-header d-flex justify-content-between align-items-center <?php echo $headerBg; ?>">
                    <div>
                        <strong>
                            <i class="fas fa-bed me-1"></i>
                            <?php echo htmlspecialchars($order['ward_name'] ?? 'N/A'); ?> - 
                            Bed <?php echo htmlspecialchars($order['bed_number'] ?? 'N/A'); ?>
                        </strong>
                        <?php if ($timerText && in_array($order['preparation_status'], ['Pending', 'Prepared'])): ?>
                        <span class="order-timer <?php echo $timerClass; ?> ms-2" data-timer="<?php echo $order['order_id']; ?>">
                            <i class="fas fa-clock"></i>
                            <span class="timer-label"><?php echo $timerLabel; ?>:</span>
                            <span class="timer-value"><?php echo $timerText; ?></span>
                        </span>
                        <?php endif; ?>
                    </div>
                    <span class="badge bg-primary"><?php echo $order['meal_name']; ?></span>
                </div>
                <div class="card-body">
                    <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($order['patient_name']); ?></h6>
                    <p class="text-muted small mb-2">
                        <i class="fas fa-id-card me-1"></i><?php echo $order['uhid']; ?> | 
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($order['diet_name']); ?></span>
                    </p>
                    
                    <!-- Food Items -->
                    <?php if (!empty($orderFoodItems[$order['order_id']])): ?>
                    <ul class="list-unstyled food-list mb-2">
                        <?php foreach ($orderFoodItems[$order['order_id']] as $item): ?>
                        <li>
                            <i class="fas fa-circle text-success me-1" style="font-size: 6px; vertical-align: middle;"></i>
                            <?php echo htmlspecialchars($item['item_name']); ?> - 
                            <strong><?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit'] ?? ''); ?></strong>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <p class="text-muted small mb-2"><i class="fas fa-info-circle me-1"></i>Standard diet items</p>
                    <?php endif; ?>
                    
                    <?php if ($order['special_instructions']): ?>
                    <div class="alert alert-warning py-1 px-2 mb-0 small">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <?php echo htmlspecialchars($order['special_instructions']); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer no-print">
                    <?php if ($order['preparation_status'] === 'Pending'): ?>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-warning btn-sm flex-fill"
                                onclick="confirmPrepare(<?php echo $order['order_id']; ?>, '<?php echo htmlspecialchars(addslashes($order['patient_name'])); ?>')">
                            <i class="fas fa-fire me-1"></i>Prepare
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="printLabel(<?php echo $order['order_id']; ?>)">
                            <i class="fas fa-print"></i>
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="cancelOrder(<?php echo $order['order_id']; ?>)">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <?php elseif ($order['preparation_status'] === 'Prepared'): ?>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-dark btn-sm" onclick="printLabel(<?php echo $order['order_id']; ?>)">
                            <i class="fas fa-print me-1"></i>Label
                        </button>
                        <button type="button" class="btn btn-success btn-sm flex-fill"
                                onclick="confirmDispatch(<?php echo $order['order_id']; ?>, '<?php echo htmlspecialchars(addslashes($order['patient_name'])); ?>')">
                            <i class="fas fa-truck me-1"></i>Dispatch
                        </button>
                    </div>
                    
                    <?php elseif ($order['preparation_status'] === 'Delivered'): ?>
                    <span class="text-success small">
                        <i class="fas fa-check-circle me-1"></i>
                        Dispatched at <?php echo date('h:i A', strtotime($order['delivered_at'])); ?>
                    </span>
                    
                    <?php else: ?>
                    <span class="text-danger small">
                        <i class="fas fa-times-circle me-1"></i>Cancelled
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <input type="hidden" name="order_id" value="">
    <input type="hidden" name="cancel_reason" id="cancelReason" value="">
</form>

<?php endif; ?>

<!-- Cancel Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-times-circle text-danger me-2"></i>Cancel Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Reason for cancellation</label>
                    <textarea id="cancelReasonInput" class="form-control" rows="2" placeholder="Enter reason..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Back</button>
                <button type="button" class="btn btn-danger" onclick="confirmCancel()">Cancel Order</button>
            </div>
        </div>
    </div>
</div>

<!-- Confirm Prepare Modal -->
<div class="modal fade" id="prepareModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-fire text-info me-2"></i>Confirm Prepare</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Mark order for <strong id="preparePatientName"></strong> as Prepared?</p>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">No</button>
                <button type="button" class="btn btn-info btn-sm" onclick="submitPrepare()">Yes, Prepare</button>
            </div>
        </div>
    </div>
</div>

<!-- Confirm Dispatch Modal -->
<div class="modal fade" id="dispatchModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-truck text-success me-2"></i>Confirm Dispatch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Mark order for <strong id="dispatchPatientName"></strong> as Dispatched?</p>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">No</button>
                <button type="button" class="btn btn-success btn-sm" onclick="submitDispatch()">Yes, Dispatch</button>
            </div>
        </div>
    </div>
</div>

<!-- Print Label Modal -->
<div class="modal fade" id="printLabelModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-print text-primary me-2"></i>Print Label</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2 text-center">
                <iframe id="labelFrame" style="width: 3.2in; height: 2.2in; border: 1px dashed #ccc; background: #fff;"></iframe>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="doPrintLabel()">
                    <i class="fas fa-print me-1"></i>Print
                </button>
            </div>
        </div>
    </div>
</div>



<script>
var cancelOrderId = null;
var prepareOrderId = null;
var dispatchOrderId = null;

function cancelOrder(orderId) {
    cancelOrderId = orderId;
    document.getElementById('cancelReasonInput').value = '';
    new bootstrap.Modal(document.getElementById('cancelModal')).show();
}

function confirmCancel() {
    var reason = document.getElementById('cancelReasonInput').value || 'Cancelled from kitchen';
    document.querySelector('input[name=order_id]').value = cancelOrderId;
    document.getElementById('cancelReason').value = reason;
    
    var form = document.getElementById('bulkForm');
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'action';
    input.value = 'cancel_order';
    form.appendChild(input);
    form.submit();
}

function confirmPrepare(orderId, patientName) {
    prepareOrderId = orderId;
    document.getElementById('preparePatientName').textContent = patientName;
    new bootstrap.Modal(document.getElementById('prepareModal')).show();
}

function submitPrepare() {
    document.querySelector('input[name=order_id]').value = prepareOrderId;
    var form = document.getElementById('bulkForm');
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'action';
    input.value = 'mark_prepared';
    form.appendChild(input);
    form.submit();
}

function confirmDispatch(orderId, patientName) {
    dispatchOrderId = orderId;
    document.getElementById('dispatchPatientName').textContent = patientName;
    new bootstrap.Modal(document.getElementById('dispatchModal')).show();
}

function submitDispatch() {
    document.querySelector('input[name=order_id]').value = dispatchOrderId;
    var form = document.getElementById('bulkForm');
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'action';
    input.value = 'mark_delivered';
    form.appendChild(input);
    form.submit();
}

function printLabel(orderId) {
    var iframe = document.getElementById('labelFrame');
    iframe.src = 'print_sticker.php?order_id=' + orderId + '&modal=1';
    new bootstrap.Modal(document.getElementById('printLabelModal')).show();
}

function doPrintLabel() {
    var iframe = document.getElementById('labelFrame');
    iframe.contentWindow.print();
}

// ========== KITCHEN DASHBOARD SMART REFRESH ==========
var autoRefreshEnabled = true;
var checkInterval = 10; // check every 10 seconds
var pollTimer = null;
var currentCounts = {
    Pending: <?php echo $statusCounts['Pending'] ?? 0; ?>,
    Prepared: <?php echo $statusCounts['Prepared'] ?? 0; ?>,
    Delivered: <?php echo $statusCounts['Delivered'] ?? 0; ?>,
    total: <?php echo array_sum($statusCounts); ?>
};
var filterDate = '<?php echo $filter_date; ?>';

// Live Clock
function updateClock() {
    var now = new Date();
    var hours = now.getHours();
    var minutes = now.getMinutes();
    var seconds = now.getSeconds();
    var ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12;
    hours = hours ? hours : 12;
    var timeStr = String(hours).padStart(2, '0') + ':' + 
                  String(minutes).padStart(2, '0') + ':' + 
                  String(seconds).padStart(2, '0') + ' ' + ampm;
    document.getElementById('liveClock').textContent = timeStr;
}
setInterval(updateClock, 1000);

// Update order timers every minute
function updateOrderTimers() {
    var now = Math.floor(Date.now() / 1000);
    
    document.querySelectorAll('.order-card').forEach(function(card) {
        var status = card.dataset.status;
        var timerEl = card.querySelector('.order-timer');
        
        if (!timerEl || (status !== 'Pending' && status !== 'Prepared')) return;
        
        var timestamp = status === 'Pending' ? parseInt(card.dataset.created) : parseInt(card.dataset.prepared);
        if (!timestamp) return;
        
        var elapsed = now - timestamp;
        var hours = Math.floor(elapsed / 3600);
        var mins = Math.floor((elapsed % 3600) / 60);
        
        var timerText = hours > 0 ? hours + 'h ' + mins + 'm' : mins + 'm';
        timerEl.querySelector('.timer-value').textContent = timerText;
        
        // Update color class
        timerEl.classList.remove('timer-ok', 'timer-warning', 'timer-danger');
        if (elapsed > 3600) {
            timerEl.classList.add('timer-danger');
        } else if (elapsed > 1800) {
            timerEl.classList.add('timer-warning');
        } else {
            timerEl.classList.add('timer-ok');
        }
    });
}
setInterval(updateOrderTimers, 60000); // Update every minute

// Smart Refresh - only reload when counts change
function checkForUpdates() {
    fetch('ajax/check_orders.php?date=' + filterDate)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                var newCounts = data.counts;
                var hasChanges = false;
                
                // Check if any count changed
                if (newCounts.Pending !== currentCounts.Pending ||
                    newCounts.Prepared !== currentCounts.Prepared ||
                    newCounts.Delivered !== currentCounts.Delivered ||
                    newCounts.total !== currentCounts.total) {
                    hasChanges = true;
                }
                
                // If new pending orders, play sound and refresh to pending
                if (newCounts.Pending > currentCounts.Pending) {
                    playNotificationSound();
                    // Redirect to pending page
                    window.location.href = 'index.php?date=' + filterDate + '&status=Pending';
                } else if (hasChanges) {
                    // Other changes - just reload current page
                    location.reload();
                }
                
                // Update countdown display
                document.getElementById('refreshCountdown').textContent = 'Live';
            }
        })
        .catch(err => {
            console.log('Poll error:', err);
        });
}

function startAutoRefresh() {
    document.getElementById('refreshCountdown').textContent = 'Live';
    pollTimer = setInterval(checkForUpdates, checkInterval * 1000);
}

function stopAutoRefresh() {
    clearInterval(pollTimer);
}

function toggleAutoRefresh() {
    autoRefreshEnabled = !autoRefreshEnabled;
    var btn = document.getElementById('autoRefreshBtn');
    
    if (autoRefreshEnabled) {
        btn.innerHTML = '<i class="fas fa-sync-alt me-1"></i>Live';
        btn.classList.remove('btn-danger');
        btn.classList.add('btn-outline-light');
        startAutoRefresh();
    } else {
        btn.innerHTML = '<i class="fas fa-pause me-1"></i>Paused';
        btn.classList.remove('btn-outline-light');
        btn.classList.add('btn-danger');
        stopAutoRefresh();
        document.getElementById('refreshCountdown').textContent = 'Off';
    }
}

// Sound notification for new orders
function playNotificationSound() {
    try {
        var audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2teleQAAAES04fOzhE0PMH/i/PzojEYAEGHC9f/8wpJIOSRiqNv/8seCRzYsTJLH8/HWm19AMSlYl8n08tmcXUY2J1SWw+/u05NXQjYrWmq/');
        audio.volume = 0.5;
        audio.play();
    } catch(e) {}
}

// Fullscreen toggle
function toggleFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(err => {
            alert('Fullscreen not supported: ' + err.message);
        });
    } else {
        document.exitFullscreen();
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    startAutoRefresh();
});

// Pause auto-refresh when modal is open
document.addEventListener('show.bs.modal', function() {
    if (autoRefreshEnabled) {
        stopAutoRefresh();
    }
});

document.addEventListener('hidden.bs.modal', function() {
    if (autoRefreshEnabled) {
        startAutoRefresh();
    }
});
</script>
