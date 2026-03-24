<?php
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

// Check permission - now uses module.access
if (!hasPermission('admin.access')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$message = '';
$messageType = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete' && isset($_POST['menu_id'])) {
        // Check if has children
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE parent_id = ?");
        $stmt->execute([$_POST['menu_id']]);
        if ($stmt->fetchColumn() > 0) {
            $message = 'Cannot delete: This menu has child items. Delete children first.';
            $messageType = 'warning';
        } else {
            $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
            $stmt->execute([$_POST['menu_id']]);
            $message = 'Menu item deleted successfully!';
            $messageType = 'success';
        }
    }
    
    if ($action === 'toggle_status' && isset($_POST['menu_id'])) {
        $stmt = $pdo->prepare("UPDATE menu_items SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$_POST['menu_id']]);
        $message = 'Status updated!';
        $messageType = 'success';
    }
    
    if ($action === 'quick_add') {
        $name = preg_replace('/[^a-z0-9_]/', '', strtolower($_POST['name']));
        $display_name = trim($_POST['display_name']);
        $url = trim($_POST['url']) ?: '#';
        $icon = trim($_POST['icon']) ?: 'fas fa-circle';
        $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        $permission = $_POST['permission_required'] ?: null;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        // Check if name already exists
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE name = ?");
        $checkStmt->execute([$name]);
        if ($checkStmt->fetchColumn() > 0) {
            $message = "Menu item with name '$name' already exists!";
            $messageType = 'warning';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO menu_items (name, display_name, url, icon, parent_id, permission_required, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$name, $display_name, $url, $icon, $parent_id, $permission, $sort_order]);
                $message = "Menu item '$display_name' added!";
                $messageType = 'success';
            } catch (PDOException $e) {
                $message = "Error adding menu item: " . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
    
    if ($action === 'update_order') {
        $orders = json_decode($_POST['orders'], true);
        $stmt = $pdo->prepare("UPDATE menu_items SET sort_order = ? WHERE id = ?");
        foreach ($orders as $id => $order) {
            $stmt->execute([$order, $id]);
        }
        echo json_encode(['success' => true]);
        exit;
    }
}

// Get menu items organized as tree
$stmt = $pdo->query("SELECT * FROM menu_items ORDER BY parent_id IS NULL DESC, parent_id, sort_order");
$allItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize into tree structure
$parentItems = [];
$childItems = [];
foreach ($allItems as $item) {
    if ($item['parent_id'] === null) {
        $parentItems[$item['id']] = $item;
        $parentItems[$item['id']]['children'] = [];
    } else {
        $childItems[] = $item;
    }
}
foreach ($childItems as $child) {
    if (isset($parentItems[$child['parent_id']])) {
        $parentItems[$child['parent_id']]['children'][] = $child;
    }
}

// Get permissions for dropdown
$permissions = $pdo->query("SELECT name, display_name FROM permissions ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Stats
$totalItems = count($allItems);
$activeItems = count(array_filter($allItems, fn($i) => $i['is_active']));
$parentCount = count($parentItems);
?>

<div class="menu-manager">
    <!-- Page Header -->
    <div class="page-header">
        <h3 class="fw-bold mb-3"><i class="fas fa-bars me-2 text-primary"></i>Menu Management</h3>
        <ul class="breadcrumbs mb-3">
            <li class="nav-home"><a href="<?php echo url('admin/dashboard.php'); ?>"><i class="fas fa-home"></i></a></li>
            <li class="separator"><i class="fas fa-chevron-right"></i></li>
            <li class="nav-item"><a href="#">Administration</a></li>
            <li class="separator"><i class="fas fa-chevron-right"></i></li>
            <li class="nav-item">Menu Items</li>
        </ul>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="menu-stats">
        <div class="stat-box">
            <h3><?php echo $totalItems; ?></h3>
            <p>Total Items</p>
        </div>
        <div class="stat-box">
            <h3><?php echo $parentCount; ?></h3>
            <p>Parent Menus</p>
        </div>
        <div class="stat-box">
            <h3><?php echo $activeItems; ?></h3>
            <p>Active Items</p>
        </div>
        <div class="stat-box">
            <h3><?php echo count($permissions); ?></h3>
            <p>Permissions</p>
        </div>
    </div>

    <!-- Quick Add -->
    <div class="quick-add-card">
        <h5><i class="fas fa-plus-circle me-2"></i>Quick Add Menu Item</h5>
        <form method="POST" class="row g-3">
            <input type="hidden" name="action" value="quick_add">
            <div class="col-md-2">
                <label>Name (code)</label>
                <input type="text" name="name" class="form-control" placeholder="dashboard" required>
            </div>
            <div class="col-md-2">
                <label>Display Name</label>
                <input type="text" name="display_name" class="form-control" placeholder="Dashboard" required>
            </div>
            <div class="col-md-2">
                <label>URL</label>
                <input type="text" name="url" class="form-control" placeholder="admin/dashboard.php">
            </div>
            <div class="col-md-1">
                <label>Icon</label>
                <input type="text" name="icon" class="form-control" placeholder="fas fa-home">
            </div>
            <div class="col-md-2">
                <label>Parent</label>
                <select name="parent_id" class="form-select">
                    <option value="">None (Top Level)</option>
                    <?php foreach ($parentItems as $p): ?>
                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['display_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label>Permission</label>
                <select name="permission_required" class="form-select">
                    <option value="">None</option>
                    <?php foreach ($permissions as $perm): ?>
                    <option value="<?php echo $perm['name']; ?>"><?php echo str_replace('.access', '', $perm['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <label>&nbsp;</label>
                <button type="submit" class="btn btn-light w-100"><i class="fas fa-plus"></i></button>
            </div>
        </form>
    </div>

    <!-- Menu Tree -->
    <div class="menu-tree-card">
        <div class="menu-tree-header">
            <h4><i class="fas fa-sitemap me-2"></i>Menu Structure</h4>
            <div>
                <button class="btn btn-sm btn-outline-primary" onclick="expandAll()">
                    <i class="fas fa-expand-alt me-1"></i>Expand All
                </button>
                <button class="btn btn-sm btn-outline-secondary ms-2" onclick="collapseAll()">
                    <i class="fas fa-compress-alt me-1"></i>Collapse All
                </button>
            </div>
        </div>
        
        <div class="menu-tree">
            <?php if (empty($parentItems)): ?>
            <div class="empty-menu">
                <i class="fas fa-bars"></i>
                <p>No menu items yet. Add your first menu item above!</p>
            </div>
            <?php else: ?>
            <?php foreach ($parentItems as $parent): ?>
            <div class="menu-parent" data-id="<?php echo $parent['id']; ?>">
                <div class="menu-item parent-item">
                    <?php if (!empty($parent['children'])): ?>
                    <button class="expand-toggle expanded" onclick="toggleChildren(this)">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                    <?php else: ?>
                    <span class="no-children"></span>
                    <?php endif; ?>
                    
                    <div class="menu-icon parent">
                        <i class="<?php echo $parent['icon'] ?: 'fas fa-folder'; ?>"></i>
                    </div>
                    
                    <div class="menu-info">
                        <div class="menu-name"><?php echo htmlspecialchars($parent['display_name']); ?></div>
                        <div class="menu-url"><?php echo htmlspecialchars($parent['url'] ?: '#'); ?></div>
                    </div>
                    
                    <div class="menu-meta">
                        <?php if ($parent['permission_required']): ?>
                        <span class="menu-permission"><?php echo str_replace('.access', '', $parent['permission_required']); ?></span>
                        <?php endif; ?>
                        <span class="menu-order"><?php echo $parent['sort_order']; ?></span>
                        <span class="menu-status <?php echo $parent['is_active'] ? 'active' : 'inactive'; ?>" 
                              title="<?php echo $parent['is_active'] ? 'Active' : 'Inactive'; ?>"></span>
                    </div>
                    
                    <div class="menu-actions">
                        <a href="edit.php?id=<?php echo $parent['id']; ?>" class="btn btn-outline-primary" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="menu_id" value="<?php echo $parent['id']; ?>">
                            <button type="submit" class="btn btn-outline-<?php echo $parent['is_active'] ? 'warning' : 'success'; ?>" title="Toggle Status">
                                <i class="fas fa-<?php echo $parent['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                            </button>
                        </form>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this menu item?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="menu_id" value="<?php echo $parent['id']; ?>">
                            <button type="submit" class="btn btn-outline-danger" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                
                <?php if (!empty($parent['children'])): ?>
                <div class="menu-children">
                    <?php foreach ($parent['children'] as $child): ?>
                    <div class="menu-item child-item" data-id="<?php echo $child['id']; ?>">
                        <span class="no-children"></span>
                        
                        <div class="menu-icon child">
                            <i class="<?php echo $child['icon'] ?: 'fas fa-file'; ?>"></i>
                        </div>
                        
                        <div class="menu-info">
                            <div class="menu-name"><?php echo htmlspecialchars($child['display_name']); ?></div>
                            <div class="menu-url"><?php echo htmlspecialchars($child['url'] ?: '#'); ?></div>
                        </div>
                        
                        <div class="menu-meta">
                            <?php if ($child['permission_required']): ?>
                            <span class="menu-permission"><?php echo str_replace('.access', '', $child['permission_required']); ?></span>
                            <?php endif; ?>
                            <span class="menu-order"><?php echo $child['sort_order']; ?></span>
                            <span class="menu-status <?php echo $child['is_active'] ? 'active' : 'inactive'; ?>"></span>
                        </div>
                        
                        <div class="menu-actions">
                            <a href="edit.php?id=<?php echo $child['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="menu_id" value="<?php echo $child['id']; ?>">
                                <button type="submit" class="btn btn-outline-<?php echo $child['is_active'] ? 'warning' : 'success'; ?>" title="Toggle Status">
                                    <i class="fas fa-<?php echo $child['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                </button>
                            </form>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this menu item?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="menu_id" value="<?php echo $child['id']; ?>">
                                <button type="submit" class="btn btn-outline-danger" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function toggleChildren(btn) {
    btn.classList.toggle('expanded');
    const parent = btn.closest('.menu-parent');
    const children = parent.querySelector('.menu-children');
    if (children) {
        children.style.display = children.style.display === 'none' ? 'block' : 'none';
    }
}

function expandAll() {
    document.querySelectorAll('.expand-toggle').forEach(btn => {
        btn.classList.add('expanded');
    });
    document.querySelectorAll('.menu-children').forEach(el => {
        el.style.display = 'block';
    });
}

function collapseAll() {
    document.querySelectorAll('.expand-toggle').forEach(btn => {
        btn.classList.remove('expanded');
    });
    document.querySelectorAll('.menu-children').forEach(el => {
        el.style.display = 'none';
    });
}
</script>
