<?php
/**
 * Canteen Management - Dashboard
 */
include '../includes/initial.php';

if (!hasPermission('canteen.access') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get stats
    $totalFoodItems = $pdo->query("SELECT COUNT(*) FROM canteen_items WHERE status = 1")->fetchColumn();
    $totalDietTypes = $pdo->query("SELECT COUNT(*) FROM diet_types WHERE status = 1")->fetchColumn();
    $totalMealTypes = $pdo->query("SELECT COUNT(*) FROM meal_types WHERE status = 1")->fetchColumn();
    $vegItems = $pdo->query("SELECT COUNT(*) FROM canteen_items WHERE is_vegetarian = 1 AND status = 1")->fetchColumn();
    
    // Get categories count from food_categories table
    $categories = $pdo->query("
        SELECT fc.name AS category_name, fc.icon, fc.color, COUNT(ci.id) as cnt 
        FROM food_categories fc 
        LEFT JOIN canteen_items ci ON ci.category_id = fc.id AND ci.status = 1
        WHERE fc.status = 1 
        GROUP BY fc.id, fc.name, fc.icon, fc.color 
        ORDER BY cnt DESC 
        LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Recent food items
    $recentItems = $pdo->query("SELECT * FROM canteen_items ORDER BY created_at DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $totalFoodItems = $totalDietTypes = $totalMealTypes = $vegItems = 0;
    $categories = [];
    $recentItems = [];
}

$pageTitle = 'Canteen Management';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-store me-2 text-info"></i>Canteen Management
        </h3>
        <h6 class="op-7 mb-2">Manage food items, diet types, and meal schedules</h6>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-0"><?php echo number_format($totalFoodItems); ?></h2>
                        <small>Food Items</small>
                    </div>
                    <i class="fas fa-utensils fa-2x opacity-50"></i>
                </div>
            </div>
            <a href="food-items/index.php" class="card-footer text-white text-decoration-none d-flex justify-content-between align-items-center py-2">
                <span>Manage</span>
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-0"><?php echo number_format($totalDietTypes); ?></h2>
                        <small>Diet Types</small>
                    </div>
                    <i class="fas fa-leaf fa-2x opacity-50"></i>
                </div>
            </div>
            <a href="diet-types/index.php" class="card-footer text-white text-decoration-none d-flex justify-content-between align-items-center py-2">
                <span>Manage</span>
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-0"><?php echo number_format($totalMealTypes); ?></h2>
                        <small>Meal Types</small>
                    </div>
                    <i class="fas fa-clock fa-2x opacity-50"></i>
                </div>
            </div>
            <a href="meal-types/index.php" class="card-footer text-white text-decoration-none d-flex justify-content-between align-items-center py-2">
                <span>Manage</span>
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-0"><?php echo number_format($vegItems); ?></h2>
                        <small>Vegetarian Items</small>
                    </div>
                    <i class="fas fa-seedling fa-2x opacity-50"></i>
                </div>
            </div>
            <a href="food-items/index.php" class="card-footer text-white text-decoration-none d-flex justify-content-between align-items-center py-2">
                <span>View All</span>
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<div class="row">
    <!-- Quick Actions -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="food-items/create.php" class="btn btn-outline-info">
                        <i class="fas fa-plus me-2"></i>Add Food Item
                    </a>
                    <a href="diet-types/create.php" class="btn btn-outline-success">
                        <i class="fas fa-plus me-2"></i>Add Diet Type
                    </a>
                    <a href="meal-types/create.php" class="btn btn-outline-warning">
                        <i class="fas fa-plus me-2"></i>Add Meal Type
                    </a>
                </div>
                
                <hr>
                
                <h6 class="text-muted mb-3">Related Modules</h6>
                <div class="d-grid gap-2">
                    <a href="../dietary-management/index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-heartbeat me-2"></i>Patient Diet Management
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Categories Overview -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0"><i class="fas fa-tags me-2"></i>Food Categories</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($categories)): ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($categories as $cat): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>
                            <i class="<?php echo htmlspecialchars($cat['icon'] ?? 'fas fa-tag'); ?> me-2" style="color: <?php echo htmlspecialchars($cat['color'] ?? '#6c757d'); ?>"></i>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </span>
                        <span class="badge bg-info rounded-pill"><?php echo $cat['cnt']; ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p class="text-muted text-center py-4">No categories yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Food Items -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="fas fa-history me-2"></i>Recent Items</h5>
                <a href="food-items/index.php" class="btn btn-sm btn-info">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($recentItems)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentItems as $item): ?>
                    <div class="list-group-item d-flex align-items-center">
                        <?php if (!empty($item['image'])): ?>
                        <img src="<?php echo url($item['image']); ?>" class="rounded me-3" style="width: 40px; height: 40px; object-fit: cover;">
                        <?php else: ?>
                        <div class="rounded me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                            <i class="fas fa-utensils text-white"></i>
                        </div>
                        <?php endif; ?>
                        <div class="flex-grow-1">
                            <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                            <?php if ($item['is_vegetarian']): ?>
                            <span class="badge bg-success badge-sm ms-1">V</span>
                            <?php endif; ?>
                            <br>
                            <small class="text-muted"><?php echo $item['calories_per_unit'] ? number_format($item['calories_per_unit'], 1) . ' cal/' . $item['unit'] : '-'; ?></small>
                        </div>
                        <a href="food-items/edit.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit"></i>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-muted text-center py-4">No food items yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
