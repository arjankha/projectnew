<?php
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

// Check permission
if (!hasPermission('admin.access')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

// Get role ID
$roleId = $_GET['role_id'] ?? null;
if (!$roleId || !is_numeric($roleId)) {
    header('Location: index.php');
    exit;
}

// Get role
$stmt = $pdo->prepare("SELECT * FROM roles WHERE id = ?");
$stmt->execute([$roleId]);
$role = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$role) {
    header('Location: index.php');
    exit;
}

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Remove all existing permissions
    $stmt = $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?");
    $stmt->execute([$roleId]);
    
    // Add selected permissions
    if (!empty($_POST['permissions'])) {
        $stmt = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
        foreach ($_POST['permissions'] as $permId) {
            $stmt->execute([$roleId, $permId]);
        }
    }
    
    $message = 'Permissions updated successfully!';
    $messageType = 'success';
}

// Get role's current permissions
$stmt = $pdo->prepare("SELECT permission_id FROM role_permissions WHERE role_id = ?");
$stmt->execute([$roleId]);
$rolePermissions = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get all permissions
$permissions = $pdo->query("SELECT * FROM permissions ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Count users with this role
$stmt = $pdo->prepare("SELECT COUNT(*) FROM user_roles WHERE role_id = ?");
$stmt->execute([$roleId]);
$userCount = $stmt->fetchColumn();

// Module icons
$moduleIcons = [
    'admin' => 'cogs',
    'dashboard' => 'tachometer-alt',
    'medical_equipment' => 'stethoscope',
    'queue_management' => 'list-ol',
    'hr' => 'users',
    'billing' => 'file-invoice-dollar',
    'electricity' => 'bolt',
    'accommodation' => 'bed',
    'website' => 'globe',
    'assets' => 'boxes',
    'profile' => 'user',
    'service_groups' => 'layer-group',
    'administration' => 'shield-alt',
    'IT-assets' => 'server'
];
?>

<div class="page-header">
    <h3 class="fw-bold mb-3"><i class="fas fa-key me-2 text-primary"></i>Role Permissions</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="<?php echo url('admin/dashboard.php'); ?>"><i class="fas fa-home"></i></a></li>
        <li class="separator"><i class="fas fa-chevron-right"></i></li>
        <li class="nav-item"><a href="index.php">Roles</a></li>
        <li class="separator"><i class="fas fa-chevron-right"></i></li>
        <li class="nav-item">Permissions</li>
    </ul>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <!-- Role Info -->
    <div class="col-lg-4 mb-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="me-3" style="width:50px;height:50px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-shield-alt fa-lg"></i>
                    </div>
                    <div>
                        <h4 class="mb-0"><?php echo htmlspecialchars($role['display_name']); ?></h4>
                        <small class="opacity-75"><?php echo htmlspecialchars($role['name']); ?></small>
                    </div>
                </div>
                <p class="mb-3 opacity-75"><?php echo htmlspecialchars($role['description'] ?: 'No description'); ?></p>
                <div class="d-flex gap-4">
                    <div><i class="fas fa-users me-2"></i><?php echo $userCount; ?> users</div>
                    <div><i class="fas fa-key me-2"></i><span id="perm-count"><?php echo count($rolePermissions); ?></span> modules</div>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="selectAll()">
                        <i class="fas fa-check-double me-2"></i>Select All
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="deselectAll()">
                        <i class="fas fa-times me-2"></i>Deselect All
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i>Back to Roles
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Permissions -->
    <div class="col-lg-8">
        <form method="POST">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0"><i class="fas fa-cubes me-2"></i>Module Access</h4>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Permissions
                    </button>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-4">
                        Select which modules this role can access. Each module permission grants full access to that module's features.
                    </p>
                    
                    <div class="row g-3">
                        <?php foreach ($permissions as $perm): 
                            $moduleName = str_replace('.access', '', $perm['name']);
                            $icon = $moduleIcons[$moduleName] ?? 'cube';
                            $isChecked = in_array($perm['id'], $rolePermissions);
                        ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="permission-module <?php echo $isChecked ? 'active' : ''; ?>" onclick="toggleModule(this)">
                                <input type="checkbox" name="permissions[]" value="<?php echo $perm['id']; ?>" 
                                       <?php echo $isChecked ? 'checked' : ''; ?> class="perm-check d-none">
                                <div class="d-flex align-items-center">
                                    <div class="module-icon-sm me-3">
                                        <i class="fas fa-<?php echo $icon; ?>"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold"><?php echo ucwords(str_replace(['_', '-'], ' ', $moduleName)); ?></div>
                                        <small class="text-muted"><?php echo $perm['name']; ?></small>
                                    </div>
                                    <div class="check-icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Permissions
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
.permission-module {
    background: #f8f9fa;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    padding: 15px;
    cursor: pointer;
    transition: all 0.2s;
}
.permission-module:hover {
    border-color: #3b82f6;
    background: #f0f7ff;
}
.permission-module.active {
    border-color: #22c55e;
    background: #f0fdf4;
}
.permission-module .check-icon {
    color: #d1d5db;
    font-size: 20px;
    transition: all 0.2s;
}
.permission-module.active .check-icon {
    color: #22c55e;
}
.module-icon-sm {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
}
.permission-module.active .module-icon-sm {
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
}
</style>

<script>
function toggleModule(el) {
    const checkbox = el.querySelector('.perm-check');
    checkbox.checked = !checkbox.checked;
    el.classList.toggle('active', checkbox.checked);
    updateCount();
}

function selectAll() {
    document.querySelectorAll('.permission-module').forEach(el => {
        el.querySelector('.perm-check').checked = true;
        el.classList.add('active');
    });
    updateCount();
}

function deselectAll() {
    document.querySelectorAll('.permission-module').forEach(el => {
        el.querySelector('.perm-check').checked = false;
        el.classList.remove('active');
    });
    updateCount();
}

function updateCount() {
    const count = document.querySelectorAll('.perm-check:checked').length;
    document.getElementById('perm-count').textContent = count;
}
</script>