<?php
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

// Check permission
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
    
    if ($action === 'add') {
        $name = preg_replace('/[^a-z0-9_]/', '', strtolower($_POST['name']));
        $display_name = trim($_POST['display_name']);
        $description = trim($_POST['description'] ?? '');
        
        $stmt = $pdo->prepare("INSERT INTO roles (name, display_name, description) VALUES (?, ?, ?)");
        $stmt->execute([$name, $display_name, $description]);
        $message = "Role '$display_name' created!";
        $messageType = 'success';
    }
    
    if ($action === 'update' && isset($_POST['role_id'])) {
        $stmt = $pdo->prepare("UPDATE roles SET name = ?, display_name = ?, description = ? WHERE id = ?");
        $stmt->execute([
            preg_replace('/[^a-z0-9_]/', '', strtolower($_POST['name'])),
            trim($_POST['display_name']),
            trim($_POST['description'] ?? ''),
            $_POST['role_id']
        ]);
        $message = 'Role updated!';
        $messageType = 'success';
    }
    
    if ($action === 'delete' && isset($_POST['role_id']) && $_POST['role_id'] != 1) {
        $stmt = $pdo->prepare("DELETE FROM roles WHERE id = ? AND id != 1");
        $stmt->execute([$_POST['role_id']]);
        $message = 'Role deleted!';
        $messageType = 'success';
    }
}

// Get roles with user count and permission count
$roles = $pdo->query("
    SELECT r.*, 
           COUNT(DISTINCT ur.user_id) as user_count,
           COUNT(DISTINCT rp.permission_id) as permission_count
    FROM roles r
    LEFT JOIN user_roles ur ON r.id = ur.role_id
    LEFT JOIN role_permissions rp ON r.id = rp.role_id
    GROUP BY r.id
    ORDER BY r.id
")->fetchAll(PDO::FETCH_ASSOC);

// Get all permissions for assignment
$permissions = $pdo->query("SELECT id, name, display_name FROM permissions ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Stats
$totalRoles = count($roles);
$totalUsers = array_sum(array_column($roles, 'user_count'));
?>

<div class="page-header">
    <h3 class="fw-bold mb-3"><i class="fas fa-user-shield me-2 text-primary"></i>Roles Management</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="<?php echo url('admin/dashboard.php'); ?>"><i class="fas fa-home"></i></a></li>
        <li class="separator"><i class="fas fa-chevron-right"></i></li>
        <li class="nav-item"><a href="#">Administration</a></li>
        <li class="separator"><i class="fas fa-chevron-right"></i></li>
        <li class="nav-item">Roles</li>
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
<div class="stats-grid mb-4">
    <div class="stat-box">
        <h3><?php echo $totalRoles; ?></h3>
        <p>Total Roles</p>
    </div>
    <div class="stat-box">
        <h3><?php echo $totalUsers; ?></h3>
        <p>Users Assigned</p>
    </div>
    <div class="stat-box">
        <h3><?php echo count($permissions); ?></h3>
        <p>Module Permissions</p>
    </div>
</div>

<!-- Roles Grid -->
<div class="row">
    <?php foreach ($roles as $role): ?>
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-start mb-3">
                    <div class="role-icon me-3">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h5 class="mb-1"><?php echo htmlspecialchars($role['display_name']); ?></h5>
                        <code class="small"><?php echo htmlspecialchars($role['name']); ?></code>
                    </div>
                    <?php if ($role['id'] == 1): ?>
                    <span class="badge bg-warning">System</span>
                    <?php endif; ?>
                </div>
                
                <p class="text-muted small mb-3">
                    <?php echo htmlspecialchars($role['description'] ?: 'No description'); ?>
                </p>
                
                <div class="d-flex gap-3 mb-3">
                    <div class="text-center">
                        <div class="fw-bold text-primary"><?php echo $role['user_count']; ?></div>
                        <small class="text-muted">Users</small>
                    </div>
                    <div class="text-center">
                        <div class="fw-bold text-success"><?php echo $role['permission_count']; ?></div>
                        <small class="text-muted">Modules</small>
                    </div>
                </div>
                
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary flex-grow-1" onclick="editRole(<?php echo htmlspecialchars(json_encode($role)); ?>)">
                        <i class="fas fa-edit me-1"></i>Edit
                    </button>
                    <a href="permissions.php?role_id=<?php echo $role['id']; ?>" class="btn btn-sm btn-outline-success flex-grow-1">
                        <i class="fas fa-key me-1"></i>Permissions
                    </a>
                    <?php if ($role['id'] != 1): ?>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteRole(<?php echo $role['id']; ?>, '<?php echo htmlspecialchars($role['display_name']); ?>')">
                        <i class="fas fa-trash"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    
    <!-- Add New Role Card -->
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card h-100 border-dashed" style="border-style: dashed !important; cursor: pointer;" data-bs-toggle="modal" data-bs-target="#addModal">
            <div class="card-body d-flex flex-column align-items-center justify-content-center text-muted">
                <i class="fas fa-plus-circle fa-3x mb-3"></i>
                <h5>Add New Role</h5>
                <p class="small text-center">Create a new role with custom permissions</p>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Role Name (code) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required placeholder="e.g., doctor">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Display Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="display_name" required placeholder="e.g., Doctor">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="2" placeholder="Role description..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Create Role</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="role_id" id="edit_role_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Role Name (code) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="edit_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Display Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="display_name" id="edit_display_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteForm" method="POST" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="role_id" id="delete_role_id">
</form>

<style>
.role-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 20px;
}
.border-dashed:hover {
    border-color: #3b82f6 !important;
    color: #3b82f6;
}
</style>

<script>
function editRole(role) {
    document.getElementById('edit_role_id').value = role.id;
    document.getElementById('edit_name').value = role.name;
    document.getElementById('edit_display_name').value = role.display_name;
    document.getElementById('edit_description').value = role.description || '';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

function deleteRole(id, name) {
    if (confirm('Delete role "' + name + '"?\n\nUsers with this role will lose their permissions.')) {
        document.getElementById('delete_role_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>