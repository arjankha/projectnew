<?php
/**
 * Resource Management Dashboard
 * Unified management for Medical Equipment, IT Assets, and Fixed Assets
 * Assets go through procurement process before being added
 */
include '../includes/initial.php';

// Check permission for resource management
if (!hasPermission('resource_management.access')) {
    // If no specific permission, check for any related permissions
    if (!hasPermission('assets.view') && !hasPermission('medical_equipment.view') && !hasPermission('it_assets.view')) {
        header('Location: ' . url('403.php'));
        exit;
    }
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

try {
    $pdo = getDatabaseConnection();
    
    // Get statistics
    $stats = [];
    
    // Products count
    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE deleted_at IS NULL");
    $stats['products'] = $stmt->fetchColumn();
    
    // Categories count
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_categories WHERE deleted_at IS NULL");
    $stats['categories'] = $stmt->fetchColumn();
    
    // Total items
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_items WHERE deleted_at IS NULL");
    $stats['total_items'] = $stmt->fetchColumn();
    
    // Medical equipment
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_items WHERE is_medical = 1 AND deleted_at IS NULL");
    $stats['medical'] = $stmt->fetchColumn();
    
    // IT equipment
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_items WHERE is_it = 1 AND deleted_at IS NULL");
    $stats['it'] = $stmt->fetchColumn();
    
    // Fixed assets
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_items WHERE is_fixed_asset = 1 AND deleted_at IS NULL");
    $stats['fixed_assets'] = $stmt->fetchColumn();
    
    // Items by status
    $stmt = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM product_items 
        WHERE deleted_at IS NULL 
        GROUP BY status
    ");
    $status_stats = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $status_stats[$row['status']] = $row['count'];
    }
    
    // Recent items
    $stmt = $pdo->query("
        SELECT pi.*, p.name as product_name, d.name as department_name
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.deleted_at IS NULL
        ORDER BY pi.created_at DESC
        LIMIT 10
    ");
    $recent_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Active loans
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_loans WHERE loan_status IN ('requested', 'approved')");
    $stats['active_loans'] = $stmt->fetchColumn();
    
    // Pending maintenance
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_items WHERE status = 'maintenance' AND deleted_at IS NULL");
    $stats['pending_maintenance'] = $stmt->fetchColumn();
    
    // Warranty expiring (within 30 days)
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM product_items 
        WHERE warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) 
        AND deleted_at IS NULL
    ");
    $stats['warranty_expiring'] = $stmt->fetchColumn();
    
    // Purchase requests pending
    $stmt = $pdo->query("SELECT COUNT(*) FROM purchase_requests WHERE status = 'pending'");
    $stats['pending_purchases'] = $stmt->fetchColumn() ?: 0;
    
    // Department-wise asset count
    $stmt = $pdo->query("
        SELECT d.name as department_name, d.short_name,
               COUNT(pi.id) as total_count,
               SUM(CASE WHEN p.is_medical = 1 THEN 1 ELSE 0 END) as medical_count,
               SUM(CASE WHEN p.is_it = 1 THEN 1 ELSE 0 END) as it_count
        FROM departments d
        LEFT JOIN product_items pi ON d.id = pi.department_id AND pi.deleted_at IS NULL
        LEFT JOIN products p ON pi.product_id = p.id
        WHERE d.deleted_at IS NULL AND d.type = 'department'
        GROUP BY d.id, d.name, d.short_name
        HAVING total_count > 0
        ORDER BY total_count DESC
        LIMIT 10
    ");
    $department_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $stats = ['products' => 0, 'categories' => 0, 'total_items' => 0, 'medical' => 0, 'it' => 0, 'fixed_assets' => 0, 'active_loans' => 0, 'pending_maintenance' => 0, 'warranty_expiring' => 0, 'pending_purchases' => 0];
    $recent_items = [];
    $department_stats = [];
    $status_stats = [];
}
?>

<style>
    .stats-card {
        border-radius: 15px;
        transition: all 0.3s ease;
        border: none;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    }
    .stats-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    }
    .module-card {
        transition: all 0.3s ease;
        border-radius: 12px;
        border: 1px solid #eee;
    }
    .module-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        border-color: #007bff;
    }
    .icon-circle {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    .section-divider {
        border-bottom: 2px solid #f0f0f0;
        padding-bottom: 0.5rem;
        margin-bottom: 1.5rem;
    }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-warehouse me-2 text-primary"></i>Resource Management
        </h3>
        <h6 class="op-7 mb-2">Unified management for Medical Equipment, IT Assets, and Fixed Assets</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?= url('admin/dashboard.php') ?>" class="btn btn-secondary btn-round me-2">
            <i class="fas fa-arrow-left me-2"></i>Dashboard
        </a>
        <a href="<?= url('resource-management/procurement/request.php') ?>" class="btn btn-primary btn-round">
            <i class="fas fa-shopping-cart me-2"></i>New Purchase Request
        </a>
    </div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?= $success_message ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= $error_message ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Quick Stats -->
<div class="row mb-4">
    <div class="col-sm-6 col-md-4 col-xl-2 mb-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="icon-circle bg-primary text-white me-3">
                        <i class="fas fa-cubes"></i>
                    </div>
                    <div>
                        <h3 class="mb-0 fw-bold"><?= number_format($stats['total_items']) ?></h3>
                        <small class="text-muted">Total Items</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-xl-2 mb-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="icon-circle bg-danger text-white me-3">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <div>
                        <h3 class="mb-0 fw-bold"><?= number_format($stats['medical']) ?></h3>
                        <small class="text-muted">Medical</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-xl-2 mb-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="icon-circle bg-info text-white me-3">
                        <i class="fas fa-laptop"></i>
                    </div>
                    <div>
                        <h3 class="mb-0 fw-bold"><?= number_format($stats['it']) ?></h3>
                        <small class="text-muted">IT Equipment</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-xl-2 mb-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="icon-circle bg-secondary text-white me-3">
                        <i class="fas fa-building"></i>
                    </div>
                    <div>
                        <h3 class="mb-0 fw-bold"><?= number_format($stats['fixed_assets']) ?></h3>
                        <small class="text-muted">Fixed Assets</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-xl-2 mb-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="icon-circle bg-warning text-dark me-3">
                        <i class="fas fa-tools"></i>
                    </div>
                    <div>
                        <h3 class="mb-0 fw-bold"><?= number_format($stats['pending_maintenance']) ?></h3>
                        <small class="text-muted">Maintenance</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-xl-2 mb-3">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="icon-circle text-white me-3" style="background: #fd7e14;">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div>
                        <h3 class="mb-0 fw-bold"><?= number_format($stats['warranty_expiring']) ?></h3>
                        <small class="text-muted">Warranty Alert</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Module Cards -->
<div class="row">
    <!-- Setup Section -->
    <div class="col-12 mb-3">
        <h5 class="section-divider"><i class="fas fa-cog me-2 text-muted"></i>Setup & Configuration</h5>
    </div>
    
    <div class="col-sm-6 col-lg-3 mb-4">
        <a href="<?= url('resource-management/categories/') ?>" class="text-decoration-none">
            <div class="card module-card h-100">
                <div class="card-body text-center py-4">
                    <div class="icon-circle bg-success-light text-success mx-auto mb-3" style="background: #d1e7dd;">
                        <i class="fas fa-folder-tree"></i>
                    </div>
                    <h5 class="card-title mb-1">Categories</h5>
                    <p class="text-muted small mb-0"><?= $stats['categories'] ?> categories</p>
                </div>
            </div>
        </a>
    </div>
    
    <div class="col-sm-6 col-lg-3 mb-4">
        <a href="<?= url('resource-management/products/') ?>" class="text-decoration-none">
            <div class="card module-card h-100">
                <div class="card-body text-center py-4">
                    <div class="icon-circle bg-primary-light text-primary mx-auto mb-3" style="background: #cfe2ff;">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <h5 class="card-title mb-1">Product Master</h5>
                    <p class="text-muted small mb-0"><?= $stats['products'] ?> products</p>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row">
    <!-- Operations Section -->
    <div class="col-12 mb-3">
        <h5 class="section-divider"><i class="fas fa-tasks me-2 text-muted"></i>Asset Management</h5>
    </div>
    
    <div class="col-sm-6 col-lg-3 mb-4">
        <a href="<?= url('resource-management/fixed-assets/') ?>" class="text-decoration-none">
            <div class="card module-card h-100 border-primary">
                <div class="card-body text-center py-4">
                    <div class="icon-circle bg-primary text-white mx-auto mb-3">
                        <i class="fas fa-building"></i>
                    </div>
                    <h5 class="card-title mb-1">Fixed Assets</h5>
                    <p class="text-muted small mb-2"><?= $stats['total_items'] ?> items</p>
                    <span class="badge bg-primary">Main Asset View</span>
                </div>
            </div>
        </a>
    </div>
    
    <div class="col-sm-6 col-lg-3 mb-4">
        <a href="<?= url('resource-management/fixed-assets/?type=medical') ?>" class="text-decoration-none">
            <div class="card module-card h-100">
                <div class="card-body text-center py-4">
                    <div class="icon-circle bg-danger text-white mx-auto mb-3">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <h5 class="card-title mb-1">Medical Equipment</h5>
                    <p class="text-muted small mb-0"><?= $stats['medical'] ?> items</p>
                </div>
            </div>
        </a>
    </div>
    
    <div class="col-sm-6 col-lg-3 mb-4">
        <a href="<?= url('resource-management/fixed-assets/?type=it') ?>" class="text-decoration-none">
            <div class="card module-card h-100">
                <div class="card-body text-center py-4">
                    <div class="icon-circle bg-info text-white mx-auto mb-3">
                        <i class="fas fa-laptop"></i>
                    </div>
                    <h5 class="card-title mb-1">IT Equipment</h5>
                    <p class="text-muted small mb-0"><?= $stats['it'] ?> items</p>
                </div>
            </div>
        </a>
    </div>
    
    <div class="col-sm-6 col-lg-3 mb-4">
        <a href="<?= url('resource-management/loans-transfers/') ?>" class="text-decoration-none">
            <div class="card module-card h-100">
                <div class="card-body text-center py-4">
                    <div class="icon-circle bg-warning text-dark mx-auto mb-3">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <h5 class="card-title mb-1">Loans & Transfers</h5>
                    <p class="text-muted small mb-0"><?= $stats['active_loans'] ?> active</p>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row">
    <!-- Procurement Section -->
    <div class="col-12 mb-3">
        <h5 class="section-divider"><i class="fas fa-shopping-cart me-2 text-muted"></i>Procurement & Maintenance</h5>
    </div>
    
    <div class="col-sm-6 col-lg-3 mb-4">
        <a href="<?= url('resource-management/procurement/') ?>" class="text-decoration-none">
            <div class="card module-card h-100">
                <div class="card-body text-center py-4">
                    <div class="icon-circle text-white mx-auto mb-3" style="background: #198754;">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h5 class="card-title mb-1">Procurement</h5>
                    <p class="text-muted small mb-0">
                        <?php if ($stats['pending_purchases'] > 0): ?>
                        <span class="badge bg-warning"><?= $stats['pending_purchases'] ?> pending</span>
                        <?php else: ?>
                        Purchase Orders
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </a>
    </div>
    
    <div class="col-sm-6 col-lg-3 mb-4">
        <a href="<?= url('resource-management/maintenance/') ?>" class="text-decoration-none">
            <div class="card module-card h-100">
                <div class="card-body text-center py-4">
                    <div class="icon-circle text-white mx-auto mb-3" style="background: #fd7e14;">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h5 class="card-title mb-1">Maintenance</h5>
                    <p class="text-muted small mb-0"><?= $stats['pending_maintenance'] ?> in maintenance</p>
                </div>
            </div>
        </a>
    </div>
    
    <div class="col-sm-6 col-lg-3 mb-4">
        <a href="<?= url('resource-management/inventory/') ?>" class="text-decoration-none">
            <div class="card module-card h-100">
                <div class="card-body text-center py-4">
                    <div class="icon-circle text-white mx-auto mb-3" style="background: #0dcaf0;">
                        <i class="fas fa-warehouse"></i>
                    </div>
                    <h5 class="card-title mb-1">Inventory</h5>
                    <p class="text-muted small mb-0">Stock Management</p>
                </div>
            </div>
        </a>
    </div>
    
    <div class="col-sm-6 col-lg-3 mb-4">
        <a href="<?= url('resource-management/reports/') ?>" class="text-decoration-none">
            <div class="card module-card h-100">
                <div class="card-body text-center py-4">
                    <div class="icon-circle bg-secondary text-white mx-auto mb-3">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h5 class="card-title mb-1">Reports</h5>
                    <p class="text-muted small mb-0">Analytics & Reports</p>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Recent Items & Department Stats -->
<div class="row mt-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0"><i class="fas fa-clock me-2"></i>Recent Items</h4>
                    <a href="<?= url('resource-management/fixed-assets/') ?>" class="btn btn-sm btn-primary">View All</a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Item Code</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th class="text-center">Type</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_items as $item): ?>
                            <tr>
                                <td>
                                    <a href="<?= url('resource-management/fixed-assets/view.php?id=' . $item['id']) ?>">
                                        <code><?= htmlspecialchars($item['item_code']) ?></code>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($item['name'] ?: $item['product_name']) ?></td>
                                <td><?= htmlspecialchars($item['department_name'] ?: '-') ?></td>
                                <td class="text-center">
                                    <?php if ($item['is_medical']): ?>
                                    <span class="badge bg-danger" title="Medical"><i class="fas fa-heartbeat"></i></span>
                                    <?php elseif ($item['is_it']): ?>
                                    <span class="badge bg-info" title="IT"><i class="fas fa-laptop"></i></span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary" title="General"><i class="fas fa-building"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php
                                    $status_colors = ['in_stock' => 'secondary', 'deployed' => 'success', 'maintenance' => 'warning', 'repair' => 'orange', 'disposed' => 'danger', 'lost' => 'dark'];
                                    $status_color = $status_colors[$item['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $status_color ?>"><?= ucfirst(str_replace('_', ' ', $item['status'])) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_items)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No items found. <a href="<?= url('resource-management/procurement/request.php') ?>">Create a purchase request</a>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0"><i class="fas fa-building me-2"></i>By Department</h4>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($department_stats as $dept): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong><?= htmlspecialchars($dept['department_name']) ?></strong>
                            <?php if ($dept['short_name']): ?>
                            <small class="text-muted">(<?= htmlspecialchars($dept['short_name']) ?>)</small>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="badge bg-primary"><?= $dept['total_count'] ?></span>
                            <?php if ($dept['medical_count'] > 0): ?>
                            <span class="badge bg-danger" title="Medical"><?= $dept['medical_count'] ?></span>
                            <?php endif; ?>
                            <?php if ($dept['it_count'] > 0): ?>
                            <span class="badge bg-info" title="IT"><?= $dept['it_count'] ?></span>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                    <?php if (empty($department_stats)): ?>
                    <li class="list-group-item text-center text-muted py-4">
                        No department data
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        
        <!-- Status Breakdown -->
        <div class="card mt-3">
            <div class="card-header">
                <h4 class="card-title mb-0"><i class="fas fa-chart-pie me-2"></i>Status Overview</h4>
            </div>
            <div class="card-body">
                <?php 
                $status_labels = [
                    'in_stock' => ['In Stock', 'secondary'],
                    'deployed' => ['Deployed', 'success'],
                    'maintenance' => ['Maintenance', 'warning'],
                    'repair' => ['Under Repair', 'orange'],
                    'disposed' => ['Disposed', 'danger'],
                    'lost' => ['Lost', 'dark']
                ];
                ?>
                <?php foreach ($status_labels as $key => $info): ?>
                <?php $count = $status_stats[$key] ?? 0; ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span><i class="fas fa-circle text-<?= $info[1] ?> me-2" style="font-size: 8px;"></i><?= $info[0] ?></span>
                    <span class="badge bg-<?= $info[1] ?>"><?= $count ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
