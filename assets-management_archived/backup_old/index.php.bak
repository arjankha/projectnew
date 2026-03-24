<?php
// assets-management/index.php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

$success_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Search and filter parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$department_filter = $_GET['department'] ?? '';

try {
    $pdo = getDatabaseConnection();
    
    // Check what columns exist in the users table
    try {
        $user_columns = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_COLUMN);
        $user_name_field = in_array('name', $user_columns) ? 'u.name' : 
                          (in_array('full_name', $user_columns) ? 'u.full_name' : 
                          (in_array('username', $user_columns) ? 'u.username' : 
                          (in_array('first_name', $user_columns) ? "CONCAT(u.first_name, ' ', COALESCE(u.last_name, ''))" : 'NULL')));
    } catch (Exception $e) {
        $user_name_field = 'NULL';
    }
    
    // Build WHERE clause for filters
    $where_conditions = ["a.deleted_at IS NULL"];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(a.asset_tag LIKE ? OR a.name LIKE ? OR a.brand LIKE ? OR a.model LIKE ?)";
        $search_param = '%' . $search . '%';
        $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    }
    
    if (!empty($category_filter)) {
        $where_conditions[] = "a.category_id = ?";
        $params[] = $category_filter;
    }
    
    if (!empty($type_filter)) {
        $where_conditions[] = "a.type_id = ?";
        $params[] = $type_filter;
    }
    
    if (!empty($status_filter)) {
        $where_conditions[] = "a.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($department_filter)) {
        $where_conditions[] = "a.department_id = ?";
        $params[] = $department_filter;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count for pagination
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM assets a
        WHERE $where_clause
    ");
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $per_page);
    
    // Get assets with pagination - combining location data
    $assets_stmt = $pdo->prepare("
        SELECT a.id, a.asset_tag, a.name, a.brand, a.model, a.serial_number,
               a.status, a.condition_status, a.room_no, a.location, a.created_at, 
               a.department_id, a.room_no,
               ac.name as category_name, ac.color as category_color,
               at.name as asset_type,
               d.name as department_name,
               r.name as room_name,
               $user_name_field as assigned_user_name
        FROM assets a
        LEFT JOIN asset_categories ac ON a.category_id = ac.id
        LEFT JOIN asset_types at ON a.type_id = at.id
        LEFT JOIN departments d ON a.department_id = d.id AND d.type = 'department'
        LEFT JOIN departments r ON a.room_no = r.id AND r.type = 'room'
        LEFT JOIN users u ON a.assigned_to = u.id
        WHERE $where_clause
        ORDER BY a.created_at DESC
        LIMIT $per_page OFFSET $offset
    ");
    $assets_stmt->execute($params);
    $assets = $assets_stmt->fetchAll();
    
    // Get filter options from asset_categories
    $categories_stmt = $pdo->prepare("SELECT id, name FROM asset_categories WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name");
    $categories_stmt->execute();
    $categories = $categories_stmt->fetchAll();
    
    // Get asset types
    $types_stmt = $pdo->prepare("SELECT id, name FROM asset_types WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name");
    $types_stmt->execute();
    $asset_types = $types_stmt->fetchAll();
    
    // Get departments with type='department'
    $departments_stmt = $pdo->prepare("SELECT id, name FROM departments WHERE type = 'department' AND deleted_at IS NULL ORDER BY name");
    $departments_stmt->execute();
    $departments = $departments_stmt->fetchAll();
    
    // Get asset statistics
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_assets,
            SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active_assets,
            SUM(CASE WHEN status = 'Inactive' THEN 1 ELSE 0 END) as inactive_assets,
            SUM(CASE WHEN status = 'Under Maintenance' THEN 1 ELSE 0 END) as maintenance_assets,
            SUM(CASE WHEN status = 'Retired' THEN 1 ELSE 0 END) as retired_assets
        FROM assets 
        WHERE deleted_at IS NULL
    ");
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch();
    
} catch (Exception $e) {
    $error_message = "Error loading assets: " . $e->getMessage();
    $assets = [];
    $categories = [];
    $asset_types = [];
    $departments = [];
    $stats = [
        'total_assets' => 0,
        'active_assets' => 0,
        'inactive_assets' => 0,
        'maintenance_assets' => 0,
        'retired_assets' => 0
    ];
    $total_pages = 0;
}
?>

<style>
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            transition: transform 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
        }
        .category-badge {
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            border-radius: 8px;
            color: white;
        }
        .search-filters {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .action-buttons .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .add-asset-btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            border-radius: 25px;
            padding: 0.75rem 2rem;
            color: white;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .add-asset-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
            color: white;
        }
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
        }
        .location-info {
            font-size: 0.9rem;
        }
        .location-info .text-muted {
            font-size: 0.8rem;
        }
    </style>

                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-boxes me-2 text-primary"></i>Assets Management
                            </h3>
                            <h6 class="op-7 mb-2">Manage and track all organizational assets</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="it-dashboard/rack-status.php" class="btn btn-info btn-round me-2">
                                <i class="fas fa-network-wired me-2"></i>IT Dashboard
                            </a>
                            <a href="add-asset.php" class="btn add-asset-btn">
                                <i class="fas fa-plus me-2"></i>Add Asset
                            </a>
                        </div>
                    </div>

                    <!-- Success Message -->
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Error Message -->
                    <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Asset Statistics -->
                    <div class="row mb-4">
                        <div class="col-sm-6 col-md-3">
                            <div class="card stats-card p-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-boxes fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1"><?php echo number_format($stats['total_assets'] ?? 0); ?></h4>
                                        <p class="mb-0 small">Total Assets</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card text-white p-3" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-check-circle fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1"><?php echo number_format($stats['active_assets'] ?? 0); ?></h4>
                                        <p class="mb-0 small">Active</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card text-white p-3" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-tools fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1"><?php echo number_format($stats['maintenance_assets'] ?? 0); ?></h4>
                                        <p class="mb-0 small">Maintenance</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card text-white p-3" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-times-circle fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-1"><?php echo number_format($stats['retired_assets'] ?? 0); ?></h4>
                                        <p class="mb-0 small">Retired</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filters -->
                    <div class="search-filters">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="search" class="form-label">Search Assets</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       placeholder="Asset tag, name, brand..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="category" class="form-label">Category</label>
                                <select class="form-select select2" id="category" name="category" data-placeholder="All Categories">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                            <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="type" class="form-label">Asset Type</label>
                                <select class="form-select select2" id="type" name="type" data-placeholder="All Types">
                                    <option value="">All Types</option>
                                    <?php foreach ($asset_types as $type): ?>
                                    <option value="<?php echo $type['id']; ?>" 
                                            <?php echo $type_filter == $type['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select select2" id="status" name="status" data-placeholder="All Status">
                                    <option value="">All Status</option>
                                    <option value="Active" <?php echo $status_filter == 'Active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="Inactive" <?php echo $status_filter == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="Under Maintenance" <?php echo $status_filter == 'Under Maintenance' ? 'selected' : ''; ?>>Under Maintenance</option>
                                    <option value="Retired" <?php echo $status_filter == 'Retired' ? 'selected' : ''; ?>>Retired</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="department" class="form-label">Department</label>
                                <select class="form-select select2" id="department" name="department" data-placeholder="All Departments">
                                    <option value="">All Departments</option>
                                    <?php foreach ($departments as $department): ?>
                                    <option value="<?php echo $department['id']; ?>" 
                                            <?php echo $department_filter == $department['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($department['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        </form>
                    </div>

                    <!-- Assets Table -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <h4 class="card-title mb-0">
                                    <i class="fas fa-list me-2"></i>Assets List
                                </h4>
                                <div class="ms-auto d-flex align-items-center gap-2">
                                    <a href="export-assets.php?search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&department=<?php echo $department_filter; ?>" class="btn btn-success btn-sm">
                                        <i class="fas fa-file-excel me-1"></i>Export Excel
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Asset Tag</th>
                                            <th>Name</th>
                                            <th>Category</th>
                                            <th>Type</th>
                                            <th>Location</th>
                                            <th>Status</th>
                                            <th>Assigned To</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($assets)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No assets found matching your criteria.</p>
                                                <a href="add-asset.php" class="btn btn-primary">
                                                    <i class="fas fa-plus me-2"></i>Add Your First Asset
                                                </a>
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                        <?php foreach ($assets as $asset): ?>
                                        <tr>
                                            <td>
                                                <strong class="text-primary"><?php echo htmlspecialchars($asset['asset_tag']); ?></strong>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($asset['name']); ?></strong>
                                                    <?php if ($asset['brand'] || $asset['model']): ?>
                                                    <br><small class="text-muted">
                                                        <?php echo htmlspecialchars(trim($asset['brand'] . ' ' . $asset['model'])); ?>
                                                    </small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($asset['category_name']): ?>
                                                <span class="category-badge" style="background-color: <?php echo $asset['category_color']; ?>;">
                                                    <?php echo htmlspecialchars($asset['category_name']); ?>
                                                </span>
                                                <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($asset['asset_type'] ?? 'N/A'); ?>
                                            </td>
                                            <td>
                                                <div class="location-info">
                                                    <?php if ($asset['department_name']): ?>
                                                    <div><strong><?php echo htmlspecialchars($asset['department_name']); ?></strong></div>
                                                    <?php endif; ?>
                                                    
                                                    <?php 
                                                    $location_parts = [];
                                                    if ($asset['room_name']) $location_parts[] = $asset['room_name'];
                                                    if ($asset['room_no']) $location_parts[] = 'Room ' . $asset['room_no'];
                                                    if ($asset['location']) $location_parts[] = $asset['location'];
                                                    
                                                    if (!empty($location_parts)): ?>
                                                    <small class="text-muted">
                                                        <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars(implode(' • ', $location_parts)); ?>
                                                    </small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php
                                                $status_colors = [
                                                    'Active' => 'success',
                                                    'Inactive' => 'secondary',
                                                    'Under Maintenance' => 'warning',
                                                    'Retired' => 'danger'
                                                ];
                                                $status_color = $status_colors[$asset['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $status_color; ?> status-badge">
                                                    <?php echo htmlspecialchars($asset['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($asset['assigned_user_name'] ?? 'Not Assigned'); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="view-asset.php?id=<?php echo $asset['id']; ?>" 
                                                       class="btn btn-info btn-sm" title="View Asset">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="edit-asset.php?id=<?php echo $asset['id']; ?>" 
                                                       class="btn btn-warning btn-sm" title="Edit Asset">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="qrcode-asset.php?id=<?php echo $asset['id']; ?>" 
                                                       class="btn btn-secondary btn-sm" title="QR Code">
                                                        <i class="fas fa-qrcode"></i>
                                                    </a>
                                                    <a href="transfer-asset.php?id=<?php echo $asset['id']; ?>" 
                                                       class="btn btn-primary btn-sm" title="Transfer Asset">
                                                        <i class="fas fa-exchange-alt"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                            <nav aria-label="Assets pagination" class="mt-4">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&department=<?php echo $department_filter; ?>">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                    <?php endif; ?>

                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);
                                    
                                    for ($i = $start_page; $i <= $end_page; $i++):
                                    ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&department=<?php echo $department_filter; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                    <?php endfor; ?>

                                    <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&type=<?php echo $type_filter; ?>&status=<?php echo $status_filter; ?>&department=<?php echo $department_filter; ?>">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
