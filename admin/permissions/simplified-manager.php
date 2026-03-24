<?php
// Load everything automatically
include '../../includes/initial.php';

$pdo = getDatabaseConnection();
$message = '';
$messageType = '';
$activeTab = $_GET['tab'] ?? 'overview';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Clean up unused permissions
    if ($action === 'cleanup_unused') {
        $stmt = $pdo->prepare("
            DELETE FROM permissions 
            WHERE id NOT IN (SELECT DISTINCT permission_id FROM role_permissions)
            AND id NOT IN (SELECT p.id FROM permissions p 
                           JOIN menu_items m ON m.permission_required = p.name)
        ");
        $stmt->execute();
        $deleted = $stmt->rowCount();
        $message = "Cleaned up $deleted unused permissions!";
        $messageType = 'success';
    }
    
    // Consolidate module permissions
    if ($action === 'consolidate_module') {
        $module = $_POST['module'];
        $keepAccess = isset($_POST['keep_access']);
        
        // Get all permissions for this module
        $stmt = $pdo->prepare("SELECT id, name FROM permissions WHERE module = ?");
        $stmt->execute([$module]);
        $modulePerms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Check if module.access exists, if not create it
        $accessName = $module . '.access';
        $stmt = $pdo->prepare("SELECT id FROM permissions WHERE name = ?");
        $stmt->execute([$accessName]);
        $accessPerm = $stmt->fetch();
        
        if (!$accessPerm) {
            $stmt = $pdo->prepare("INSERT INTO permissions (name, display_name, module, description) VALUES (?, ?, ?, ?)");
            $stmt->execute([$accessName, ucfirst(str_replace('_', ' ', $module)) . ' Access', $module, 'Full access to ' . $module . ' module']);
            $accessPermId = $pdo->lastInsertId();
        } else {
            $accessPermId = $accessPerm['id'];
        }
        
        // Get roles that have any permission in this module
        $permIds = array_column($modulePerms, 'id');
        if (!empty($permIds)) {
            $placeholders = implode(',', array_fill(0, count($permIds), '?'));
            $stmt = $pdo->prepare("SELECT DISTINCT role_id FROM role_permissions WHERE permission_id IN ($placeholders)");
            $stmt->execute($permIds);
            $roleIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Assign module.access to all these roles
            foreach ($roleIds as $roleId) {
                $stmt = $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
                $stmt->execute([$roleId, $accessPermId]);
            }
        }
        
        $message = "Module '$module' consolidated! " . count($roleIds ?? []) . " roles updated with $accessName permission.";
        $messageType = 'success';
    }
    
    // Bulk assign permissions to role
    if ($action === 'bulk_assign') {
        $roleId = (int)$_POST['role_id'];
        $permissionIds = $_POST['permission_ids'] ?? [];
        
        // Remove existing
        $stmt = $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?");
        $stmt->execute([$roleId]);
        
        // Add new
        $stmt = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
        foreach ($permissionIds as $permId) {
            $stmt->execute([$roleId, (int)$permId]);
        }
        
        $message = count($permissionIds) . " permissions assigned to role!";
        $messageType = 'success';
    }
    
    // Create module permission set
    if ($action === 'create_module_set') {
        $moduleName = preg_replace('/[^a-z0-9_]/', '', strtolower($_POST['module_name']));
        $displayName = trim($_POST['display_name']);
        $actions = $_POST['actions'] ?? ['view', 'create', 'edit', 'delete'];
        
        $created = 0;
        foreach ($actions as $act) {
            $permName = $moduleName . '.' . $act;
            $stmt = $pdo->prepare("SELECT id FROM permissions WHERE name = ?");
            $stmt->execute([$permName]);
            
            if (!$stmt->fetch()) {
                $stmt = $pdo->prepare("INSERT INTO permissions (name, display_name, module, description) VALUES (?, ?, ?, ?)");
                $displayAct = ucfirst($act) . ' ' . $displayName;
                $stmt->execute([$permName, $displayAct, $moduleName, "Permission to $act in $displayName module"]);
                $created++;
            }
        }
        
        $message = "Created $created permissions for '$moduleName' module!";
        $messageType = 'success';
    }
    
    // Delete all module permissions
    if ($action === 'delete_module') {
        $module = $_POST['module'];
        
        // First remove from role_permissions
        $stmt = $pdo->prepare("
            DELETE rp FROM role_permissions rp
            JOIN permissions p ON rp.permission_id = p.id
            WHERE p.module = ?
        ");
        $stmt->execute([$module]);
        
        // Then delete permissions
        $stmt = $pdo->prepare("DELETE FROM permissions WHERE module = ?");
        $stmt->execute([$module]);
        $deleted = $stmt->rowCount();
        
        $message = "Deleted $deleted permissions from '$module' module!";
        $messageType = 'success';
    }
}

// Get statistics
$stats = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM permissions) as total_permissions,
        (SELECT COUNT(DISTINCT module) FROM permissions WHERE module != '') as total_modules,
        (SELECT COUNT(*) FROM permissions WHERE id NOT IN (SELECT permission_id FROM role_permissions)) as unused_permissions,
        (SELECT COUNT(*) FROM roles) as total_roles
")->fetch(PDO::FETCH_ASSOC);

// Get modules with their permission counts
$modules = $pdo->query("
    SELECT 
        COALESCE(NULLIF(module, ''), 'uncategorized') as module_name,
        COUNT(*) as perm_count,
        SUM(CASE WHEN id IN (SELECT permission_id FROM role_permissions) THEN 1 ELSE 0 END) as used_count
    FROM permissions 
    GROUP BY module_name
    ORDER BY perm_count DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get all roles with permission counts
$roles = $pdo->query("
    SELECT r.*, COUNT(rp.permission_id) as perm_count
    FROM roles r
    LEFT JOIN role_permissions rp ON r.id = rp.role_id
    GROUP BY r.id
    ORDER BY r.name
")->fetchAll(PDO::FETCH_ASSOC);

// Get unused permissions
$unusedPerms = $pdo->query("
    SELECT p.* FROM permissions p
    WHERE p.id NOT IN (SELECT permission_id FROM role_permissions)
    ORDER BY p.module, p.name
")->fetchAll(PDO::FETCH_ASSOC);

// Get all permissions grouped by module for bulk assignment
$allPermissions = $pdo->query("
    SELECT * FROM permissions ORDER BY module, name
")->fetchAll(PDO::FETCH_ASSOC);

$permsByModule = [];
foreach ($allPermissions as $p) {
    $mod = $p['module'] ?: 'uncategorized';
    if (!isset($permsByModule[$mod])) $permsByModule[$mod] = [];
    $permsByModule[$mod][] = $p;
}
ksort($permsByModule);
?>

<style>
.simplified-perm { padding: 0; }

/* Tab Navigation */
.perm-tabs {
    display: flex;
    gap: 5px;
    background: #fff;
    padding: 10px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.perm-tab {
    padding: 12px 24px;
    border-radius: 8px;
    color: #6b7280;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    gap: 8px;
}
.perm-tab:hover { background: #f3f4f6; color: #374151; }
.perm-tab.active { background: #3b82f6; color: #fff; }

/* Stats */
.stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}
.stat-box {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.stat-box h2 { font-size: 32px; margin: 0; color: #1f2937; }
.stat-box p { margin: 5px 0 0; color: #6b7280; font-size: 14px; }
.stat-box.warning { border-left: 4px solid #f59e0b; }
.stat-box.danger { border-left: 4px solid #ef4444; }
.stat-box.success { border-left: 4px solid #22c55e; }
.stat-box.info { border-left: 4px solid #3b82f6; }

/* Card */
.perm-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.perm-card h4 { margin: 0 0 20px; display: flex; align-items: center; gap: 10px; }
.perm-card h4 i { color: #3b82f6; }

/* Module List */
.module-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 15px; }
.module-item {
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.2s;
}
.module-item:hover { border-color: #3b82f6; background: #f8fafc; }
.module-name { font-weight: 600; color: #1f2937; }
.module-stats { font-size: 13px; color: #6b7280; }
.module-badge {
    background: #e0e7ff;
    color: #4338ca;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
}
.module-badge.unused { background: #fef3c7; color: #d97706; }

/* Unused Permissions */
.unused-list { max-height: 400px; overflow-y: auto; }
.unused-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 15px;
    border-bottom: 1px solid #f3f4f6;
}
.unused-item:last-child { border-bottom: none; }
.unused-item code { font-size: 12px; color: #6b7280; }

/* Bulk Assignment */
.role-select-card {
    border: 2px solid #e5e7eb;
    border-radius: 10px;
    padding: 15px;
    cursor: pointer;
    transition: all 0.2s;
}
.role-select-card:hover { border-color: #3b82f6; }
.role-select-card.selected { border-color: #3b82f6; background: #eff6ff; }
.role-select-card h5 { margin: 0; font-size: 15px; }
.role-select-card p { margin: 5px 0 0; font-size: 13px; color: #6b7280; }

.perm-checklist {
    max-height: 500px;
    overflow-y: auto;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
}
.perm-module-group { border-bottom: 1px solid #e5e7eb; }
.perm-module-group:last-child { border-bottom: none; }
.perm-module-header {
    background: #f9fafb;
    padding: 12px 15px;
    font-weight: 600;
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
}
.perm-module-header:hover { background: #f3f4f6; }
.perm-module-items { padding: 10px 15px; display: none; }
.perm-module-group.open .perm-module-items { display: block; }
.perm-check-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px solid #f9fafb;
}
.perm-check-item:last-child { border-bottom: none; }
.perm-check-item label { flex: 1; cursor: pointer; }
.perm-check-item code { font-size: 11px; color: #9ca3af; }

/* Quick Actions */
.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}
.quick-action-btn {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    background: #fff;
    cursor: pointer;
    transition: all 0.2s;
    text-align: left;
}
.quick-action-btn:hover { border-color: #3b82f6; transform: translateY(-2px); }
.quick-action-btn i { font-size: 24px; color: #3b82f6; }
.quick-action-btn h5 { margin: 0; font-size: 15px; }
.quick-action-btn p { margin: 4px 0 0; font-size: 13px; color: #6b7280; }

@media (max-width: 768px) {
    .stats-row { grid-template-columns: repeat(2, 1fr); }
    .perm-tabs { flex-wrap: wrap; }
}
</style>

<div class="simplified-perm">
    <!-- Page Header -->
    <div class="page-header">
        <h3 class="fw-bold mb-3">
            <i class="fas fa-magic me-2 text-primary"></i>Simplified Permission Manager
        </h3>
        <ul class="breadcrumbs mb-3">
            <li class="nav-home"><a href="<?php echo url('admin/dashboard.php'); ?>"><i class="fas fa-home"></i></a></li>
            <li class="separator"><i class="fas fa-chevron-right"></i></li>
            <li class="nav-item"><a href="index.php">Permissions</a></li>
            <li class="separator"><i class="fas fa-chevron-right"></i></li>
            <li class="nav-item">Simplified Manager</li>
        </ul>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Tab Navigation -->
    <div class="perm-tabs">
        <a href="?tab=overview" class="perm-tab <?php echo $activeTab === 'overview' ? 'active' : ''; ?>">
            <i class="fas fa-chart-pie"></i> Overview
        </a>
        <a href="?tab=cleanup" class="perm-tab <?php echo $activeTab === 'cleanup' ? 'active' : ''; ?>">
            <i class="fas fa-broom"></i> Cleanup
            <?php if ($stats['unused_permissions'] > 0): ?>
            <span class="badge bg-warning text-dark"><?php echo $stats['unused_permissions']; ?></span>
            <?php endif; ?>
        </a>
        <a href="?tab=modules" class="perm-tab <?php echo $activeTab === 'modules' ? 'active' : ''; ?>">
            <i class="fas fa-cubes"></i> Modules
        </a>
        <a href="?tab=bulk" class="perm-tab <?php echo $activeTab === 'bulk' ? 'active' : ''; ?>">
            <i class="fas fa-tasks"></i> Bulk Assign
        </a>
        <a href="?tab=create" class="perm-tab <?php echo $activeTab === 'create' ? 'active' : ''; ?>">
            <i class="fas fa-plus-circle"></i> Create Set
        </a>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
        <div class="stat-box info">
            <h2><?php echo $stats['total_permissions']; ?></h2>
            <p>Total Permissions</p>
        </div>
        <div class="stat-box success">
            <h2><?php echo $stats['total_modules']; ?></h2>
            <p>Modules</p>
        </div>
        <div class="stat-box <?php echo $stats['unused_permissions'] > 10 ? 'danger' : 'warning'; ?>">
            <h2><?php echo $stats['unused_permissions']; ?></h2>
            <p>Unused Permissions</p>
        </div>
        <div class="stat-box info">
            <h2><?php echo $stats['total_roles']; ?></h2>
            <p>Roles</p>
        </div>
    </div>

    <!-- TAB: Overview -->
    <?php if ($activeTab === 'overview'): ?>
    <div class="perm-card">
        <h4><i class="fas fa-lightbulb"></i> Quick Actions</h4>
        <div class="quick-actions">
            <form method="POST" onsubmit="return confirm('This will delete all permissions not assigned to any role. Continue?');">
                <input type="hidden" name="action" value="cleanup_unused">
                <button type="submit" class="quick-action-btn">
                    <i class="fas fa-broom"></i>
                    <div>
                        <h5>Clean Unused Permissions</h5>
                        <p>Remove <?php echo $stats['unused_permissions']; ?> orphan permissions</p>
                    </div>
                </button>
            </form>
            
            <a href="?tab=bulk" class="quick-action-btn">
                <i class="fas fa-user-shield"></i>
                <div>
                    <h5>Bulk Role Assignment</h5>
                    <p>Assign multiple permissions to a role at once</p>
                </div>
            </a>
            
            <a href="?tab=create" class="quick-action-btn">
                <i class="fas fa-folder-plus"></i>
                <div>
                    <h5>Create Module Set</h5>
                    <p>Generate CRUD permissions for a new module</p>
                </div>
            </a>
            
            <a href="index.php" class="quick-action-btn">
                <i class="fas fa-list"></i>
                <div>
                    <h5>View All Permissions</h5>
                    <p>Traditional permission list view</p>
                </div>
            </a>
        </div>
    </div>

    <div class="perm-card">
        <h4><i class="fas fa-cubes"></i> Modules Overview</h4>
        <div class="module-list">
            <?php foreach ($modules as $mod): ?>
            <div class="module-item">
                <div>
                    <div class="module-name"><?php echo ucfirst(str_replace('_', ' ', $mod['module_name'])); ?></div>
                    <div class="module-stats">
                        <?php echo $mod['used_count']; ?>/<?php echo $mod['perm_count']; ?> permissions used
                    </div>
                </div>
                <span class="module-badge <?php echo ($mod['perm_count'] - $mod['used_count']) > 0 ? 'unused' : ''; ?>">
                    <?php echo $mod['perm_count']; ?>
                </span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB: Cleanup -->
    <?php if ($activeTab === 'cleanup'): ?>
    <div class="perm-card">
        <h4><i class="fas fa-broom"></i> Unused Permissions (<?php echo count($unusedPerms); ?>)</h4>
        <p class="text-muted mb-3">These permissions are not assigned to any role and can be safely removed.</p>
        
        <?php if (count($unusedPerms) > 0): ?>
        <form method="POST" onsubmit="return confirm('Delete ALL unused permissions? This cannot be undone!');">
            <input type="hidden" name="action" value="cleanup_unused">
            <button type="submit" class="btn btn-danger mb-3">
                <i class="fas fa-trash me-2"></i>Delete All Unused (<?php echo count($unusedPerms); ?>)
            </button>
        </form>
        
        <div class="unused-list">
            <?php 
            $currentMod = '';
            foreach ($unusedPerms as $perm): 
                $mod = $perm['module'] ?: 'uncategorized';
                if ($mod !== $currentMod):
                    $currentMod = $mod;
            ?>
            <div class="bg-light p-2 fw-bold"><?php echo ucfirst(str_replace('_', ' ', $mod)); ?></div>
            <?php endif; ?>
            <div class="unused-item">
                <div>
                    <span><?php echo htmlspecialchars($perm['display_name'] ?: $perm['name']); ?></span>
                    <code class="ms-2"><?php echo htmlspecialchars($perm['name']); ?></code>
                </div>
                <a href="../permissions/index.php?action=delete&id=<?php echo $perm['id']; ?>" 
                   class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Delete this permission?');">
                    <i class="fas fa-trash"></i>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-4">
            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
            <h5>All Clean!</h5>
            <p class="text-muted">No unused permissions found.</p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- TAB: Modules -->
    <?php if ($activeTab === 'modules'): ?>
    <div class="perm-card">
        <h4><i class="fas fa-cubes"></i> Module Management</h4>
        <p class="text-muted mb-4">Consolidate granular permissions into module-level access or delete entire modules.</p>
        
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Module</th>
                        <th>Permissions</th>
                        <th>Used</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($modules as $mod): ?>
                    <tr>
                        <td>
                            <strong><?php echo ucfirst(str_replace('_', ' ', $mod['module_name'])); ?></strong>
                        </td>
                        <td><?php echo $mod['perm_count']; ?></td>
                        <td>
                            <span class="badge <?php echo $mod['used_count'] == $mod['perm_count'] ? 'bg-success' : 'bg-warning'; ?>">
                                <?php echo $mod['used_count']; ?>/<?php echo $mod['perm_count']; ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" class="d-inline" onsubmit="return confirm('This will create a single module.access permission and assign it to all roles that have any permission in this module. Continue?');">
                                <input type="hidden" name="action" value="consolidate_module">
                                <input type="hidden" name="module" value="<?php echo htmlspecialchars($mod['module_name']); ?>">
                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Consolidate into single access permission">
                                    <i class="fas fa-compress-alt"></i> Consolidate
                                </button>
                            </form>
                            <form method="POST" class="d-inline" onsubmit="return confirm('DELETE ALL permissions in this module? This cannot be undone!');">
                                <input type="hidden" name="action" value="delete_module">
                                <input type="hidden" name="module" value="<?php echo htmlspecialchars($mod['module_name']); ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete all module permissions">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB: Bulk Assignment -->
    <?php if ($activeTab === 'bulk'): ?>
    <form method="POST" id="bulkAssignForm">
        <input type="hidden" name="action" value="bulk_assign">
        
        <div class="row">
            <div class="col-md-4">
                <div class="perm-card">
                    <h4><i class="fas fa-user-shield"></i> Select Role</h4>
                    <div class="d-grid gap-2">
                        <?php foreach ($roles as $role): ?>
                        <label class="role-select-card" data-role="<?php echo $role['id']; ?>">
                            <input type="radio" name="role_id" value="<?php echo $role['id']; ?>" class="d-none" required>
                            <h5><?php echo htmlspecialchars($role['display_name']); ?></h5>
                            <p><?php echo $role['perm_count']; ?> permissions assigned</p>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="perm-card">
                    <h4><i class="fas fa-check-square"></i> Select Permissions</h4>
                    <div class="mb-3">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAll()">Select All</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAll()">Deselect All</button>
                    </div>
                    
                    <div class="perm-checklist">
                        <?php foreach ($permsByModule as $modName => $perms): ?>
                        <div class="perm-module-group">
                            <div class="perm-module-header" onclick="toggleModuleGroup(this)">
                                <span>
                                    <i class="fas fa-folder me-2"></i>
                                    <?php echo ucfirst(str_replace('_', ' ', $modName)); ?>
                                    <span class="badge bg-secondary ms-2"><?php echo count($perms); ?></span>
                                </span>
                                <div>
                                    <button type="button" class="btn btn-sm btn-link" onclick="event.stopPropagation(); selectModule('<?php echo $modName; ?>')">Select All</button>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                            <div class="perm-module-items" data-module="<?php echo $modName; ?>">
                                <?php foreach ($perms as $perm): ?>
                                <div class="perm-check-item">
                                    <input type="checkbox" name="permission_ids[]" value="<?php echo $perm['id']; ?>" 
                                           id="perm_<?php echo $perm['id']; ?>" class="form-check-input">
                                    <label for="perm_<?php echo $perm['id']; ?>">
                                        <?php echo htmlspecialchars($perm['display_name'] ?: $perm['name']); ?>
                                    </label>
                                    <code><?php echo htmlspecialchars($perm['name']); ?></code>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i>Save Role Permissions
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <?php endif; ?>

    <!-- TAB: Create Module Set -->
    <?php if ($activeTab === 'create'): ?>
    <div class="perm-card">
        <h4><i class="fas fa-folder-plus"></i> Create Permission Set for New Module</h4>
        <p class="text-muted mb-4">Quickly generate standard CRUD permissions for a new module.</p>
        
        <form method="POST" class="row g-3">
            <input type="hidden" name="action" value="create_module_set">
            
            <div class="col-md-4">
                <label class="form-label">Module Name (code)</label>
                <input type="text" name="module_name" class="form-control" placeholder="e.g., inventory" required
                       pattern="[a-z0-9_]+" title="Lowercase letters, numbers, and underscores only">
                <small class="text-muted">Lowercase, no spaces (e.g., inventory, patient_records)</small>
            </div>
            
            <div class="col-md-4">
                <label class="form-label">Display Name</label>
                <input type="text" name="display_name" class="form-control" placeholder="e.g., Inventory Management" required>
            </div>
            
            <div class="col-md-4">
                <label class="form-label">Permissions to Create</label>
                <div class="d-flex flex-wrap gap-2">
                    <label class="form-check-inline">
                        <input type="checkbox" name="actions[]" value="view" class="form-check-input" checked> View
                    </label>
                    <label class="form-check-inline">
                        <input type="checkbox" name="actions[]" value="create" class="form-check-input" checked> Create
                    </label>
                    <label class="form-check-inline">
                        <input type="checkbox" name="actions[]" value="edit" class="form-check-input" checked> Edit
                    </label>
                    <label class="form-check-inline">
                        <input type="checkbox" name="actions[]" value="delete" class="form-check-input" checked> Delete
                    </label>
                    <label class="form-check-inline">
                        <input type="checkbox" name="actions[]" value="access" class="form-check-input"> Access (Full)
                    </label>
                    <label class="form-check-inline">
                        <input type="checkbox" name="actions[]" value="export" class="form-check-input"> Export
                    </label>
                    <label class="form-check-inline">
                        <input type="checkbox" name="actions[]" value="import" class="form-check-input"> Import
                    </label>
                </div>
            </div>
            
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Create Permission Set
                </button>
            </div>
        </form>
        
        <hr class="my-4">
        
        <h5>Preview</h5>
        <p class="text-muted">For module "inventory" with View, Create, Edit, Delete:</p>
        <div class="bg-light p-3 rounded">
            <code>inventory.view</code> - View Inventory Management<br>
            <code>inventory.create</code> - Create Inventory Management<br>
            <code>inventory.edit</code> - Edit Inventory Management<br>
            <code>inventory.delete</code> - Delete Inventory Management
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Role selection
document.querySelectorAll('.role-select-card').forEach(card => {
    card.addEventListener('click', function() {
        document.querySelectorAll('.role-select-card').forEach(c => c.classList.remove('selected'));
        this.classList.add('selected');
        this.querySelector('input').checked = true;
        
        // Load existing permissions for this role
        loadRolePermissions(this.dataset.role);
    });
});

function loadRolePermissions(roleId) {
    // AJAX call to get role's current permissions
    fetch('get-role-permissions.php?role_id=' + roleId)
        .then(r => r.json())
        .then(permIds => {
            document.querySelectorAll('input[name="permission_ids[]"]').forEach(cb => {
                cb.checked = permIds.includes(parseInt(cb.value));
            });
        })
        .catch(() => {
            // If AJAX fails, just uncheck all
            deselectAll();
        });
}

function toggleModuleGroup(header) {
    header.closest('.perm-module-group').classList.toggle('open');
}

function selectAll() {
    document.querySelectorAll('input[name="permission_ids[]"]').forEach(cb => cb.checked = true);
}

function deselectAll() {
    document.querySelectorAll('input[name="permission_ids[]"]').forEach(cb => cb.checked = false);
}

function selectModule(modName) {
    document.querySelectorAll(`[data-module="${modName}"] input`).forEach(cb => cb.checked = true);
}
</script>
