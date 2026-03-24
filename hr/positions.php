<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

$message = '';
$error = '';

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $stmt = $pdo->prepare("
                INSERT INTO positions (position_name, position_code, department_id, description, is_active) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['position_name'],
                $_POST['position_code'] ?: null,
                $_POST['department_id'] ?: null,
                $_POST['description'] ?: null,
                isset($_POST['is_active']) ? 1 : 0
            ]);
            $message = 'Position added successfully!';
        } elseif ($action === 'edit') {
            $stmt = $pdo->prepare("
                UPDATE positions 
                SET position_name = ?, position_code = ?, department_id = ?, description = ?, is_active = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['position_name'],
                $_POST['position_code'] ?: null,
                $_POST['department_id'] ?: null,
                $_POST['description'] ?: null,
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['position_id']
            ]);
            $message = 'Position updated successfully!';
        } elseif ($action === 'delete') {
            // Check if position is in use
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE position_id = ?");
            $stmt->execute([$_POST['position_id']]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'Cannot delete position - it is currently assigned to employees.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM positions WHERE id = ?");
                $stmt->execute([$_POST['position_id']]);
                $message = 'Position deleted successfully!';
            }
        }
    }
    
    // Get all positions with department info
    $positions_sql = "
        SELECT p.*, d.name as department_name,
               (SELECT COUNT(*) FROM employees e WHERE e.position_id = p.id) as employee_count
        FROM positions p
        LEFT JOIN departments d ON p.department_id = d.id
        ORDER BY p.position_name ASC
    ";
    $stmt = $pdo->query($positions_sql);
    $positions = $stmt->fetchAll();
    
    // Get all departments for the dropdown
    $stmt = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name");
    $departments = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $positions = [];
    $departments = [];
}
?>

<style>
    .position-code {
        font-family: monospace;
        background: #e9ecef;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 12px;
    }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3"><i class="fas fa-id-badge me-2"></i>Position Management</h3>
        <h6 class="op-7 mb-2">Manage job positions and titles for employees</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?php echo url('hr/index.php'); ?>" class="btn btn-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back to HR
        </a>
        <button type="button" class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addPositionModal">
            <i class="fa fa-plus me-2"></i>Add Position
        </button>
    </div>
</div>

<!-- Alert Messages -->
<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<!-- Statistics Cards (Split Design) -->
<div class="row mb-4">
    <div class="col-sm-6 col-md-4 col-lg-3 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-primary"><i class="fas fa-id-badge"></i></div>
            <div class="split-content">
                <p class="stat-label">Total</p>
                <h4 class="stat-value"><?php echo count($positions); ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-3 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-success"><i class="fas fa-check-circle"></i></div>
            <div class="split-content">
                <p class="stat-label">Active</p>
                <h4 class="stat-value"><?php echo count(array_filter($positions, fn($p) => $p['is_active'])); ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-3 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-secondary"><i class="fas fa-times-circle"></i></div>
            <div class="split-content">
                <p class="stat-label">Inactive</p>
                <h4 class="stat-value"><?php echo count(array_filter($positions, fn($p) => !$p['is_active'])); ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-3 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-info"><i class="fas fa-users"></i></div>
            <div class="split-content">
                <p class="stat-label">Employees</p>
                <h4 class="stat-value"><?php echo array_sum(array_column($positions, 'employee_count')); ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Positions Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="card-title mb-0"><i class="fas fa-list me-2"></i>All Positions</h4>
        <span class="badge bg-primary"><?php echo count($positions); ?> positions</span>
    </div>
    <div class="card-body">
        <?php if (empty($positions)): ?>
        <div class="text-center py-5">
            <i class="fas fa-id-badge fa-4x text-muted mb-3"></i>
            <p class="text-muted">No positions found. Click "Add Position" to create one.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover" id="positionsTable">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Position Name</th>
                        <th>Code</th>
                        <th>Department</th>
                        <th class="text-center">Employees</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($positions as $index => $pos): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($pos['position_name']); ?></strong>
                            <?php if ($pos['description']): ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars(substr($pos['description'], 0, 50)); ?><?php echo strlen($pos['description']) > 50 ? '...' : ''; ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($pos['position_code']): ?>
                            <span class="position-code"><?php echo htmlspecialchars($pos['position_code']); ?></span>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $pos['department_name'] ? htmlspecialchars($pos['department_name']) : '<span class="text-muted">All Departments</span>'; ?></td>
                        <td class="text-center">
                            <span class="badge bg-info"><?php echo $pos['employee_count']; ?></span>
                        </td>
                        <td class="text-center">
                            <?php if ($pos['is_active']): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-primary" title="Edit"
                                    onclick="editPosition(<?php echo htmlspecialchars(json_encode($pos)); ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" title="Delete"
                                    onclick="deletePosition(<?php echo $pos['id']; ?>, '<?php echo htmlspecialchars(addslashes($pos['position_name'])); ?>', <?php echo $pos['employee_count']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Position Modal -->
<div class="modal fade" id="addPositionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Position</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Position Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="position_name" required placeholder="e.g., Senior Nurse">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Position Code</label>
                        <input type="text" class="form-control" name="position_code" placeholder="e.g., SRN" maxlength="10">
                        <small class="text-muted">Short code for quick identification</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <select class="form-control" name="department_id">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Leave empty if position applies to all departments</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Brief description of the position..."></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="addIsActive" checked>
                        <label class="form-check-label" for="addIsActive">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Position</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Position Modal -->
<div class="modal fade" id="editPositionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Position</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="position_id" id="editPositionId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Position Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="position_name" id="editPositionName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Position Code</label>
                        <input type="text" class="form-control" name="position_code" id="editPositionCode" maxlength="10">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <select class="form-control" name="department_id" id="editDepartmentId">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="editDescription" rows="3"></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="editIsActive">
                        <label class="form-check-label" for="editIsActive">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Update Position</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Position Modal -->
<div class="modal fade" id="deletePositionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Delete Position</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="position_id" id="deletePositionId">
                <div class="modal-body">
                    <p>Are you sure you want to delete the position "<strong id="deletePositionName"></strong>"?</p>
                    <div class="alert alert-warning" id="deleteWarning" style="display: none;">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <span id="deleteWarningText"></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="confirmDeleteBtn"><i class="fas fa-trash me-2"></i>Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editPosition(pos) {
    document.getElementById('editPositionId').value = pos.id;
    document.getElementById('editPositionName').value = pos.position_name;
    document.getElementById('editPositionCode').value = pos.position_code || '';
    document.getElementById('editDepartmentId').value = pos.department_id || '';
    document.getElementById('editDescription').value = pos.description || '';
    document.getElementById('editIsActive').checked = pos.is_active == 1;
    
    new bootstrap.Modal(document.getElementById('editPositionModal')).show();
}

function deletePosition(id, name, employeeCount) {
    document.getElementById('deletePositionId').value = id;
    document.getElementById('deletePositionName').textContent = name;
    
    const warningDiv = document.getElementById('deleteWarning');
    const warningText = document.getElementById('deleteWarningText');
    const deleteBtn = document.getElementById('confirmDeleteBtn');
    
    if (employeeCount > 0) {
        warningDiv.style.display = 'block';
        warningText.textContent = `This position is currently assigned to ${employeeCount} employee(s). You cannot delete it until all employees are reassigned.`;
        deleteBtn.disabled = true;
    } else {
        warningDiv.style.display = 'none';
        deleteBtn.disabled = false;
    }
    
    new bootstrap.Modal(document.getElementById('deletePositionModal')).show();
}
</script>
