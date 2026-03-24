<?php
/**
 * Diet Orders - Simple List View
 * Shows patients with diets and order management
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.manage') && !hasPermission('dietary.access') && !hasPermission('kitchen.access') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$filter_date = $_GET['date'] ?? date('Y-m-d');
$filter_status = $_GET['status'] ?? '';
$filter_meal = $_GET['meal'] ?? '';
$active_tab = $_GET['tab'] ?? 'patients';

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
               d.id AS ward_id, d.name AS ward_name,
               wb.bed_number
        FROM patient_diets pd
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        JOIN patients p ON pd.patient_id = p.id
        LEFT JOIN patient_admissions pa ON pd.admission_id = pa.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        WHERE pd.status = 'Active'
        ORDER BY d.name, CAST(wb.bed_number AS UNSIGNED), p.full_name
    ");
    $activeDiets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get existing orders for selected date
    $stmt = $pdo->prepare("SELECT patient_diet_id, meal_type_id FROM diet_orders WHERE order_date = ?");
    $stmt->execute([$filter_date]);
    $existingOrders = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $existingOrders[$row['patient_diet_id'] . '_' . $row['meal_type_id']] = true;
    }
    
    // Get orders for today
    $sql = "
        SELECT do.*, 
               mt.meal_name, mt.meal_time,
               dt.diet_name,
               p.full_name, p.patient_id AS uhid,
               d.name AS ward_name,
               wb.bed_number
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
    
    $sql .= " ORDER BY mt.meal_time, d.name, wb.bed_number";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get counts by status
    $stmt = $pdo->prepare("SELECT preparation_status, COUNT(*) as count FROM diet_orders WHERE order_date = ? GROUP BY preparation_status");
    $stmt->execute([$filter_date]);
    $statusCounts = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $statusCounts[$row['preparation_status']] = $row['count'];
    }
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
    $orders = [];
    $mealTypes = [];
    $statusCounts = [];
    $activeDiets = [];
    $existingOrders = [];
}

$pageTitle = 'Diet Orders';
?>

<style>
/* Mobile Responsive Styles */
@media (max-width: 767px) {
    .btn-round { padding: 8px 12px; font-size: 13px; }
    .btn-round .me-2 { margin-right: 0.25rem !important; }
    .table th, .table td { padding: 8px 6px; font-size: 13px; }
    .table .btn-group-sm .btn { padding: 4px 6px; font-size: 11px; }
    .badge { font-size: 10px; padding: 3px 6px; }
    .card-body { padding: 12px; }
    
    /* Hide less important columns on mobile */
    .hide-mobile { display: none !important; }
    
    /* Compact status cards */
    .status-card .card-body { padding: 8px !important; }
    .status-card h5 { font-size: 18px; }
    .status-card small { font-size: 11px; }
    
    /* Date selection */
    .date-filter .form-control-sm { font-size: 13px; }
}

@media (max-width: 576px) {
    .nav-pills .nav-link { padding: 8px 12px; font-size: 13px; }
    .nav-pills .badge { font-size: 9px; padding: 2px 5px; }
}
</style>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-clipboard-list me-2 text-primary"></i>Diet Orders
        </h3>
        <h6 class="op-7 mb-2">Manage daily meal orders for patients</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="../index.php" class="btn btn-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back
        </a>
        <a href="create.php" class="btn btn-success btn-round">
            <i class="fa fa-plus me-2"></i>Create Order
        </a>
    </div>
</div>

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

<!-- Date Selection -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="tab" value="<?php echo $active_tab; ?>">
            <div class="col-auto">
                <label class="form-label mb-0 fw-bold">Date:</label>
            </div>
            <div class="col-auto">
                <input type="date" name="date" class="form-control form-control-sm" value="<?php echo $filter_date; ?>" onchange="this.form.submit()">
            </div>
            <div class="col-auto">
                <span class="text-muted"><?php echo date('l, d M Y', strtotime($filter_date)); ?></span>
            </div>
            <?php if ($active_tab === 'orders'): ?>
            <div class="col-auto ms-3">
                <select name="meal" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Meals</option>
                    <?php foreach ($mealTypes as $meal): ?>
                    <option value="<?php echo $meal['id']; ?>" <?php echo $filter_meal == $meal['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($meal['meal_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="Pending" <?php echo $filter_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Prepared" <?php echo $filter_status === 'Prepared' ? 'selected' : ''; ?>>Prepared</option>
                    <option value="Delivered" <?php echo $filter_status === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="Cancelled" <?php echo $filter_status === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-pills mb-3">
    <li class="nav-item">
        <a class="nav-link <?php echo $active_tab === 'patients' ? 'active' : ''; ?>" href="?tab=patients&date=<?php echo $filter_date; ?>">
            <i class="fas fa-users me-1"></i>Patients
            <span class="badge bg-primary ms-1"><?php echo count($activeDiets); ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $active_tab === 'orders' ? 'active' : ''; ?>" href="?tab=orders&date=<?php echo $filter_date; ?>">
            <i class="fas fa-clipboard-list me-1"></i>Orders
            <span class="badge bg-success ms-1"><?php echo count($orders); ?></span>
        </a>
    </li>
</ul>

<?php if ($active_tab === 'patients'): ?>
<!-- PATIENTS TAB -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="patientsTable">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th class="hide-mobile">Ward / Bed</th>
                        <th>Diet Type</th>
                        <th class="hide-mobile">Today's Orders</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activeDiets as $diet): 
                        // Count ordered meals
                        $orderedMeals = [];
                        foreach ($mealTypes as $m) {
                            if (isset($existingOrders[$diet['patient_diet_id'] . '_' . $m['id']])) {
                                $orderedMeals[] = $m['meal_name'];
                            }
                        }
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($diet['full_name']); ?></strong><br>
                            <small class="text-muted">
                                <i class="fas fa-id-card me-1"></i><?php echo htmlspecialchars($diet['uhid']); ?>
                            </small>
                        </td>
                        <td class="hide-mobile">
                            <?php if ($diet['ward_name']): ?>
                            <i class="fas fa-building me-1"></i><?php echo htmlspecialchars($diet['ward_name']); ?><br>
                            <small class="text-muted">
                                <i class="fas fa-bed me-1"></i>Bed: <?php echo htmlspecialchars($diet['bed_number'] ?? 'N/A'); ?>
                            </small>
                            <?php else: ?>
                            <span class="text-muted">Not assigned</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-primary"><?php echo htmlspecialchars($diet['diet_name']); ?></span>
                        </td>
                        <td class="hide-mobile">
                            <?php if (empty($orderedMeals)): ?>
                            <span class="text-muted">No orders yet</span>
                            <?php else: ?>
                            <?php foreach ($orderedMeals as $meal): ?>
                            <span class="badge bg-success me-1"><?php echo $meal; ?></span>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="create.php?patient_diet_id=<?php echo $diet['patient_diet_id']; ?>&date=<?php echo $filter_date; ?>" 
                                   class="btn btn-success" title="Create Order">
                                    <i class="fas fa-utensils me-1"></i>Order
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($activeDiets)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-user-md fa-3x mb-3"></i>
                                <p>No patients with active diet assignments</p>
                                <a href="../patient-diets/create.php" class="btn btn-success">Assign Diet First</a>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    if ($('#patientsTable tbody tr').length > 0 && !$('#patientsTable tbody tr td[colspan]').length) {
        $('#patientsTable').DataTable({
            pageLength: <?php echo (int)getSetting('records_per_page', 25); ?>,
            order: [[1, 'asc']],
            columnDefs: [
                { orderable: false, targets: -1 }
            ]
        });
    }
});
</script>

<?php else: ?>
<!-- ORDERS TAB -->
<!-- Status Summary -->
<div class="row mb-3 g-2">
    <div class="col-6 col-md-3">
        <div class="card bg-warning bg-opacity-25 border-0 status-card">
            <div class="card-body text-center py-2">
                <h5 class="mb-0 text-warning"><?php echo $statusCounts['Pending'] ?? 0; ?></h5>
                <small>Pending</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card bg-info bg-opacity-25 border-0 status-card">
            <div class="card-body text-center py-2">
                <h5 class="mb-0 text-info"><?php echo $statusCounts['Prepared'] ?? 0; ?></h5>
                <small>Prepared</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card bg-success bg-opacity-25 border-0 status-card">
            <div class="card-body text-center py-2">
                <h5 class="mb-0 text-success"><?php echo $statusCounts['Delivered'] ?? 0; ?></h5>
                <small>Delivered</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card bg-danger bg-opacity-25 border-0 status-card">
            <div class="card-body text-center py-2">
                <h5 class="mb-0 text-danger"><?php echo $statusCounts['Cancelled'] ?? 0; ?></h5>
                <small>Cancelled</small>
            </div>
        </div>
    </div>
</div>

<!-- Orders Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="ordersTable">
                <thead>
                    <tr>
                        <th class="hide-mobile">#</th>
                        <th>Patient</th>
                        <th class="hide-mobile">Ward / Bed</th>
                        <th class="hide-mobile">Diet</th>
                        <th>Meal</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $index => $order): ?>
                    <tr>
                        <td class="hide-mobile"><?php echo $index + 1; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($order['full_name']); ?></strong><br>
                            <small class="text-muted"><?php echo $order['uhid']; ?></small>
                        </td>
                        <td class="hide-mobile">
                            <?php echo htmlspecialchars($order['ward_name'] ?? '-'); ?><br>
                            <small>Bed: <?php echo htmlspecialchars($order['bed_number'] ?? '-'); ?></small>
                        </td>
                        <td class="hide-mobile">
                            <span class="badge bg-primary"><?php echo htmlspecialchars($order['diet_name']); ?></span>
                        </td>
                        <td>
                            <i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($order['meal_name']); ?><br>
                            <small class="text-muted"><?php echo date('h:i A', strtotime($order['meal_time'])); ?></small>
                        </td>
                        <td>
                            <?php
                            $statusClass = [
                                'Pending' => 'warning',
                                'Prepared' => 'info',
                                'Delivered' => 'success',
                                'Cancelled' => 'danger'
                            ];
                            ?>
                            <span class="badge bg-<?php echo $statusClass[$order['preparation_status']] ?? 'secondary'; ?>">
                                <?php echo $order['preparation_status']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="view.php?id=<?php echo $order['id']; ?>" class="btn btn-info" title="View Details">
                                    <i class="fa fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-clipboard-list fa-3x mb-3"></i>
                                <p>No orders found for <?php echo date('d M Y', strtotime($filter_date)); ?></p>
                                <a href="create.php?date=<?php echo $filter_date; ?>" class="btn btn-success">Create Order</a>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    if ($('#ordersTable tbody tr').length > 0 && !$('#ordersTable tbody tr td[colspan]').length) {
        $('#ordersTable').DataTable({
            pageLength: 50,
            paging: false,
            order: []
        });
    }
});
</script>

<?php endif; ?>
