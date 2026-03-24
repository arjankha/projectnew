<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// For now, let's comment out permission check to test
// checkPagePermission('admin_permissions.view');

$pdo = getDatabaseConnection();

$message = '';
$messageType = '';

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $id = (int)$_GET['id'];
        
        // Check if permission is assigned to any roles
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM role_permissions WHERE permission_id = ?");
        $checkStmt->execute([$id]);
        $assignedCount = $checkStmt->fetchColumn();
        
        if ($assignedCount > 0) {
            $message = "Cannot delete permission: It is assigned to {$assignedCount} role(s). Remove from roles first.";
            $messageType = 'warning';
        } else {
            $stmt = $pdo->prepare("DELETE FROM permissions WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Permission deleted successfully!';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Error deleting permission: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Search functionality
$search = $_GET['search'] ?? '';
$moduleFilter = $_GET['module'] ?? '';

// Get all permissions with role count
try {
    $sql = "
        SELECT p.*, COUNT(rp.role_id) as role_count
        FROM permissions p
        LEFT JOIN role_permissions rp ON p.id = rp.permission_id
        WHERE 1=1
    ";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (p.name LIKE ? OR p.display_name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($moduleFilter)) {
        $sql .= " AND p.module = ?";
        $params[] = $moduleFilter;
    }
    
    $sql .= " GROUP BY p.id ORDER BY p.module, p.name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $permissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $permissions = [];
    $message = 'Error fetching permissions: ' . $e->getMessage();
    $messageType = 'danger';
}

// Get all modules for filter dropdown
$modulesStmt = $pdo->query("SELECT DISTINCT module FROM permissions WHERE module != '' ORDER BY module");
$allModules = $modulesStmt->fetchAll(PDO::FETCH_COLUMN);

// Group permissions by module
$permissionsByModule = [];
foreach ($permissions as $permission) {
    $module = $permission['module'] ?: 'general';
    if (!isset($permissionsByModule[$module])) {
        $permissionsByModule[$module] = [];
    }
    $permissionsByModule[$module][] = $permission;
}

// Sort modules alphabetically
ksort($permissionsByModule);

// Get statistics
$totalPermissions = count($permissions);
$totalModules = count($permissionsByModule);
$totalAssignments = array_sum(array_column($permissions, 'role_count'));
$unassignedCount = count(array_filter($permissions, fn($p) => $p['role_count'] == 0));

function getModuleIcon($module) {
    $icons = [
        'admin' => 'cogs',
        'administration' => 'building',
        'users' => 'users',
        'roles' => 'shield-alt',
        'medical_equipment' => 'stethoscope',
        'billing' => 'file-invoice-dollar',
        'pharmacy' => 'pills',
        'laboratory' => 'microscope',
        'radiology' => 'x-ray',
        'reports' => 'chart-bar',
        'settings' => 'sliders-h',
        'hr' => 'user-tie',
        'finance' => 'money-bill-wave',
        'queue_management' => 'list-ol',
        'website' => 'globe',
        'dashboard' => 'tachometer-alt',
        'profile' => 'user-circle',
        'accommodation' => 'bed',
        'electricity' => 'bolt',
        'assets' => 'box',
        'IT-assets' => 'laptop',
        'general' => 'cube'
    ];
    return $icons[$module] ?? 'cube';
}

function getModuleColor($module) {
    $colors = [
        'admin' => '#6366f1',
        'administration' => '#8b5cf6',
        'users' => '#3b82f6',
        'hr' => '#0ea5e9',
        'billing' => '#14b8a6',
        'medical_equipment' => '#22c55e',
        'queue_management' => '#84cc16',
        'website' => '#eab308',
        'dashboard' => '#f97316',
        'profile' => '#ef4444',
        'accommodation' => '#ec4899',
        'electricity' => '#f59e0b',
        'assets' => '#6b7280',
        'IT-assets' => '#374151',
        'general' => '#9ca3af'
    ];
    return $colors[$module] ?? '#6b7280';
}
?>

<style>
/* Clean Modern Design */
.perm-page { padding: 0; }

/* Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: transform 0.2s;
}
.stat-card:hover { transform: translateY(-2px); }
.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: #fff;
}
.stat-icon.blue { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
.stat-icon.green { background: linear-gradient(135deg, #22c55e, #16a34a); }
.stat-icon.purple { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }
.stat-icon.orange { background: linear-gradient(135deg, #f97316, #ea580c); }
.stat-info h3 { font-size: 24px; font-weight: 700; margin: 0; color: #1f2937; }
.stat-info p { font-size: 13px; color: #6b7280; margin: 0; }

/* Filter Bar */
.filter-bar {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}
.filter-bar .form-control,
.filter-bar .form-select {
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    padding: 10px 15px;
}
.filter-bar .form-control:focus,
.filter-bar .form-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
}

/* Module Accordion */
.module-accordion { margin-bottom: 20px; }
.module-card {
    background: #fff;
    border-radius: 12px;
    margin-bottom: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    overflow: hidden;
}
.module-header {
    padding: 16px 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-left: 4px solid;
    transition: background 0.2s;
}
.module-header:hover { background: #f9fafb; }
.module-header-left {
    display: flex;
    align-items: center;
    gap: 12px;
}
.module-icon-sm {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 14px;
}
.module-title { font-weight: 600; font-size: 15px; color: #1f2937; margin: 0; }
.module-count { font-size: 12px; color: #6b7280; }
.module-header-right { display: flex; align-items: center; gap: 10px; }
.module-badge {
    background: #f3f4f6;
    color: #374151;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
}
.chevron-icon { transition: transform 0.2s; color: #9ca3af; }
.module-card.open .chevron-icon { transform: rotate(180deg); }

/* Permission List */
.perm-list { display: none; border-top: 1px solid #f3f4f6; }
.module-card.open .perm-list { display: block; }
.perm-item {
    padding: 14px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid #f9fafb;
    transition: background 0.15s;
}
.perm-item:last-child { border-bottom: none; }
.perm-item:hover { background: #fafafa; }
.perm-info { flex: 1; }
.perm-name {
    font-weight: 500;
    font-size: 14px;
    color: #1f2937;
    margin-bottom: 2px;
}
.perm-code {
    font-family: 'SF Mono', 'Monaco', monospace;
    font-size: 11px;
    color: #6b7280;
    background: #f3f4f6;
    padding: 2px 6px;
    border-radius: 4px;
}
.perm-roles {
    font-size: 12px;
    color: #6b7280;
    margin-right: 20px;
}
.perm-roles i { margin-right: 4px; }
.perm-actions { display: flex; gap: 6px; }
.perm-actions .btn {
    width: 32px;
    height: 32px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    font-size: 13px;
}

/* Quick Add Section */
.quick-add-bar {
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    border-radius: 12px;
    padding: 20px 25px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: #fff;
}
.quick-add-bar h5 { margin: 0; font-weight: 600; }
.quick-add-bar p { margin: 0; opacity: 0.9; font-size: 14px; }

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 12px;
}
.empty-state i { font-size: 48px; color: #d1d5db; margin-bottom: 15px; }
.empty-state h5 { color: #374151; margin-bottom: 8px; }
.empty-state p { color: #6b7280; margin-bottom: 20px; }

/* Responsive */
@media (max-width: 768px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .perm-item { flex-wrap: wrap; gap: 10px; }
    .perm-roles { margin: 0; width: 100%; }
}
</style>

<div class="perm-page">
    <!-- Page Header -->
    <div class="page-header">
        <h3 class="fw-bold mb-3">
            <i class="fas fa-key me-2 text-primary"></i>Permissions Management
        </h3>
        <ul class="breadcrumbs mb-3">
            <li class="nav-home"><a href="<?php echo url('admin/dashboard.php'); ?>"><i class="fas fa-home"></i></a></li>
            <li class="separator"><i class="fas fa-chevron-right"></i></li>
            <li class="nav-item"><a href="#">Administration</a></li>
            <li class="separator"><i class="fas fa-chevron-right"></i></li>
            <li class="nav-item"><a href="#">Permissions</a></li>
        </ul>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : ($messageType === 'warning' ? 'exclamation-triangle' : 'times-circle'); ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-key"></i></div>
            <div class="stat-info">
                <h3><?php echo $totalPermissions; ?></h3>
                <p>Total Permissions</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-cubes"></i></div>
            <div class="stat-info">
                <h3><?php echo $totalModules; ?></h3>
                <p>Modules</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-link"></i></div>
            <div class="stat-info">
                <h3><?php echo $totalAssignments; ?></h3>
                <p>Role Assignments</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fas fa-unlink"></i></div>
            <div class="stat-info">
                <h3><?php echo $unassignedCount; ?></h3>
                <p>Unassigned</p>
            </div>
        </div>
    </div>

    <!-- Quick Add Bar -->
    <div class="quick-add-bar">
        <div>
            <h5><i class="fas fa-plus-circle me-2"></i>Manage Permissions</h5>
            <p>Create custom permissions or use the simplified manager</p>
        </div>
        <div>
            <a href="simplified-manager.php" class="btn btn-warning btn-lg me-2">
                <i class="fas fa-magic me-2"></i>Simplified Manager
            </a>
            <a href="add.php" class="btn btn-light btn-lg">
                <i class="fas fa-plus me-2"></i>Add Permission
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label fw-semibold">Search</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by name, code or description..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Module</label>
                <select name="module" class="form-select">
                    <option value="">All Modules</option>
                    <?php foreach ($allModules as $mod): ?>
                    <option value="<?php echo htmlspecialchars($mod); ?>" <?php echo $moduleFilter === $mod ? 'selected' : ''; ?>>
                        <?php echo ucfirst(str_replace('_', ' ', $mod)); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i> Clear
                </a>
                <button type="button" class="btn btn-outline-primary ms-2" id="expandAllBtn">
                    <i class="fas fa-expand-alt me-1"></i> Expand All
                </button>
            </div>
        </form>
    </div>

    <!-- Permissions by Module -->
    <?php if (empty($permissionsByModule)): ?>
    <div class="empty-state">
        <i class="fas fa-key"></i>
        <h5>No Permissions Found</h5>
        <p>No permissions match your search criteria.</p>
        <a href="add.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Create Permission</a>
    </div>
    <?php else: ?>
    <div class="module-accordion">
        <?php foreach ($permissionsByModule as $module => $modulePermissions): 
            $moduleColor = getModuleColor($module);
            $roleSum = array_sum(array_column($modulePermissions, 'role_count'));
        ?>
        <div class="module-card" data-module="<?php echo htmlspecialchars($module); ?>">
            <div class="module-header" style="border-color: <?php echo $moduleColor; ?>;" onclick="toggleModule(this)">
                <div class="module-header-left">
                    <div class="module-icon-sm" style="background: <?php echo $moduleColor; ?>;">
                        <i class="fas fa-<?php echo getModuleIcon($module); ?>"></i>
                    </div>
                    <div>
                        <h6 class="module-title"><?php echo ucfirst(str_replace('_', ' ', $module)); ?></h6>
                        <span class="module-count"><?php echo count($modulePermissions); ?> permission<?php echo count($modulePermissions) > 1 ? 's' : ''; ?></span>
                    </div>
                </div>
                <div class="module-header-right">
                    <span class="module-badge"><i class="fas fa-users me-1"></i><?php echo $roleSum; ?> assigned</span>
                    <i class="fas fa-chevron-down chevron-icon"></i>
                </div>
            </div>
            <div class="perm-list">
                <?php foreach ($modulePermissions as $permission): ?>
                <div class="perm-item">
                    <div class="perm-info">
                        <div class="perm-name"><?php echo htmlspecialchars($permission['display_name'] ?: $permission['name']); ?></div>
                        <span class="perm-code"><?php echo htmlspecialchars($permission['name']); ?></span>
                    </div>
                    <div class="perm-roles">
                        <i class="fas fa-user-shield"></i>
                        <?php echo $permission['role_count']; ?> role<?php echo $permission['role_count'] != 1 ? 's' : ''; ?>
                    </div>
                    <div class="perm-actions">
                        <a href="edit.php?id=<?php echo $permission['id']; ?>" class="btn btn-outline-primary" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="?action=delete&id=<?php echo $permission['id']; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?><?php echo $moduleFilter ? '&module='.urlencode($moduleFilter) : ''; ?>" 
                           class="btn btn-outline-danger" 
                           title="Delete"
                           onclick="return confirm('Delete this permission?\n\n<?php echo htmlspecialchars($permission['name']); ?>')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
// Toggle individual module
function toggleModule(header) {
    const card = header.closest('.module-card');
    card.classList.toggle('open');
}

// Expand/Collapse All
document.getElementById('expandAllBtn')?.addEventListener('click', function() {
    const cards = document.querySelectorAll('.module-card');
    const allOpen = Array.from(cards).every(c => c.classList.contains('open'));
    
    cards.forEach(card => {
        if (allOpen) {
            card.classList.remove('open');
        } else {
            card.classList.add('open');
        }
    });
    
    this.innerHTML = allOpen 
        ? '<i class="fas fa-expand-alt me-1"></i> Expand All'
        : '<i class="fas fa-compress-alt me-1"></i> Collapse All';
});

// Auto-open module if search is active
<?php if (!empty($search) || !empty($moduleFilter)): ?>
document.querySelectorAll('.module-card').forEach(card => card.classList.add('open'));
<?php endif; ?>
</script>