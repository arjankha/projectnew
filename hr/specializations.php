<?php
/**
 * Medical Specializations Management
 * Manage doctor/medical staff specializations
 */

// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission
if (!hasPermission('hr.access')) {
    header('HTTP/1.1 403 Forbidden');
    include '../403.php';
    exit;
}

$message = '';
$error = '';

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            // Check if name already exists
            $check = $pdo->prepare("SELECT id FROM medical_specializations WHERE name = ?");
            $check->execute([$_POST['name']]);
            if ($check->fetch()) {
                $error = 'A specialization with this name already exists.';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO medical_specializations (name, code, description, status) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    trim($_POST['name']),
                    !empty($_POST['code']) ? strtoupper(trim($_POST['code'])) : null,
                    $_POST['description'] ?: null,
                    $_POST['status'] ?? 'active'
                ]);
                $message = 'Specialization added successfully!';
            }
        } elseif ($action === 'edit') {
            // Check if name already exists for another record
            $check = $pdo->prepare("SELECT id FROM medical_specializations WHERE name = ? AND id != ?");
            $check->execute([$_POST['name'], $_POST['specialization_id']]);
            if ($check->fetch()) {
                $error = 'A specialization with this name already exists.';
            } else {
                $stmt = $pdo->prepare("
                    UPDATE medical_specializations 
                    SET name = ?, code = ?, description = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    trim($_POST['name']),
                    !empty($_POST['code']) ? strtoupper(trim($_POST['code'])) : null,
                    $_POST['description'] ?: null,
                    $_POST['status'] ?? 'active',
                    $_POST['specialization_id']
                ]);
                $message = 'Specialization updated successfully!';
            }
        } elseif ($action === 'delete') {
            // Check if specialization is in use by employees
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM employee_specializations WHERE specialization_id = ?");
            $stmt->execute([$_POST['specialization_id']]);
            $in_use_count = $stmt->fetchColumn();
            
            // Also check employees table by name match
            $name_stmt = $pdo->prepare("SELECT name FROM medical_specializations WHERE id = ?");
            $name_stmt->execute([$_POST['specialization_id']]);
            $spec_name = $name_stmt->fetchColumn();
            
            $check_employees = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE medical_specialization = ?");
            $check_employees->execute([$spec_name]);
            $employee_count = $check_employees->fetchColumn();
            
            if ($in_use_count > 0 || $employee_count > 0) {
                $total_use = $in_use_count + $employee_count;
                $error = "Cannot delete - this specialization is assigned to $total_use employee(s).";
            } else {
                $stmt = $pdo->prepare("DELETE FROM medical_specializations WHERE id = ?");
                $stmt->execute([$_POST['specialization_id']]);
                $message = 'Specialization deleted successfully!';
            }
        } elseif ($action === 'toggle_status') {
            $stmt = $pdo->prepare("
                UPDATE medical_specializations 
                SET status = IF(status = 'active', 'inactive', 'active')
                WHERE id = ?
            ");
            $stmt->execute([$_POST['specialization_id']]);
            $message = 'Status updated successfully!';
        }
    }
    
    // Get filter
    $status_filter = $_GET['status'] ?? '';
    $search = $_GET['search'] ?? '';
    
    // Build query
    $where_conditions = ["1=1"];
    $params = [];
    
    if (!empty($status_filter)) {
        $where_conditions[] = "ms.status = ?";
        $params[] = $status_filter;
    }
    if (!empty($search)) {
        $where_conditions[] = "(ms.name LIKE ? OR ms.code LIKE ? OR ms.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get all specializations with usage count
    $specializations_sql = "
        SELECT ms.*,
               (SELECT COUNT(*) FROM employee_specializations es WHERE es.specialization_id = ms.id) as employee_count,
               (SELECT COUNT(*) FROM employees e WHERE e.medical_specialization = ms.name) as direct_employee_count
        FROM medical_specializations ms
        WHERE $where_clause
        ORDER BY ms.name ASC
    ";
    $stmt = $pdo->prepare($specializations_sql);
    $stmt->execute($params);
    $specializations = $stmt->fetchAll();
    
    // Get statistics
    $stats_sql = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive
        FROM medical_specializations
    ";
    $stats = $pdo->query($stats_sql)->fetch();
    
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $specializations = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0];
}
?>

<style>
    .table-hover tbody tr:hover {
        background-color: rgba(0,0,0,0.03);
    }
    .search-box {
        border-radius: 25px;
        padding-left: 40px;
        border: 2px solid #e0e0e0;
    }
    .search-box:focus {
        border-color: var(--primary-color, #3f51b5);
        box-shadow: 0 0 0 0.2rem rgba(63,81,181,0.15);
    }
    .search-icon {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #9e9e9e;
    }
</style>

<!-- Page Header -->
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h3 class="fw-bold mb-3">
                <i class="fas fa-user-md me-2 text-primary"></i>Medical Specializations
            </h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home">
                    <a href="<?php echo url('admin/dashboard.php'); ?>"><i class="fas fa-home"></i></a>
                </li>
                <li class="separator"><i class="fas fa-chevron-right"></i></li>
                <li class="nav-item"><a href="<?php echo url('hr/'); ?>">HR</a></li>
                <li class="separator"><i class="fas fa-chevron-right"></i></li>
                <li class="nav-item"><a href="#">Specializations</a></li>
            </ul>
        </div>
        <div>
            <button type="button" class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fas fa-plus me-1"></i> Add Specialization
            </button>
        </div>
    </div>
</div>

<!-- Messages -->
<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-sm-6 col-md-4">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-stethoscope"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total</p>
                            <h4 class="card-title"><?php echo number_format($stats['total']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Active</p>
                            <h4 class="card-title"><?php echo number_format($stats['active']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Inactive</p>
                            <h4 class="card-title"><?php echo number_format($stats['inactive']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Search</label>
                <div class="position-relative">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="search" class="form-control search-box" 
                           placeholder="Search specializations..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i> Filter</button>
                <a href="specializations.php" class="btn btn-secondary"><i class="fas fa-times me-1"></i> Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Specializations Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="card-title mb-0">Specializations List</h4>
            <span class="badge bg-secondary"><?php echo count($specializations); ?> records</span>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="specializationsTable">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Description</th>
                        <th class="text-center">Employees</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" style="width: 150px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($specializations as $spec): 
                        $total_employees = ($spec['employee_count'] ?? 0) + ($spec['direct_employee_count'] ?? 0);
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($spec['name']); ?></strong>
                        </td>
                        <td>
                            <?php if (!empty($spec['code'])): ?>
                            <code><?php echo htmlspecialchars($spec['code']); ?></code>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($spec['description'])): ?>
                            <small class="text-muted"><?php echo htmlspecialchars(substr($spec['description'], 0, 60)); ?><?php echo strlen($spec['description']) > 60 ? '...' : ''; ?></small>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($total_employees > 0): ?>
                            <span class="badge bg-primary"><?php echo $total_employees; ?></span>
                            <?php else: ?>
                            <span class="text-muted">0</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-<?php echo $spec['status'] === 'active' ? 'success' : 'danger'; ?>">
                                <?php echo ucfirst($spec['status']); ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-primary" 
                                    onclick="editSpecialization(<?php echo htmlspecialchars(json_encode($spec)); ?>)"
                                    title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Toggle status for this specialization?');">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="specialization_id" value="<?php echo $spec['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-<?php echo $spec['status'] === 'active' ? 'warning' : 'success'; ?>" title="Toggle Status">
                                    <i class="fas fa-<?php echo $spec['status'] === 'active' ? 'ban' : 'check'; ?>"></i>
                                </button>
                            </form>
                            <?php if ($total_employees == 0): ?>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this specialization?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="specialization_id" value="<?php echo $spec['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($specializations)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <i class="fas fa-stethoscope fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No specializations found</p>
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                                <i class="fas fa-plus me-1"></i> Add First Specialization
                            </button>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Specialization</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Specialization Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g., Cardiology, Orthopedics">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Code</label>
                            <input type="text" name="code" class="form-control" placeholder="e.g., CARD" maxlength="20">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Brief description of this specialization..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Specialization</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="specialization_id" id="edit_id">
                
                <div class="modal-header bg-warning">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Specialization</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Specialization Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Code</label>
                            <input type="text" name="code" id="edit_code" class="form-control" maxlength="20">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning"><i class="fas fa-save me-1"></i> Update Specialization</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editSpecialization(spec) {
    document.getElementById('edit_id').value = spec.id;
    document.getElementById('edit_name').value = spec.name;
    document.getElementById('edit_code').value = spec.code || '';
    document.getElementById('edit_status').value = spec.status || 'active';
    document.getElementById('edit_description').value = spec.description || '';
    
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

// Initialize DataTable if available
document.addEventListener('DOMContentLoaded', function() {
    if (typeof $.fn.DataTable !== 'undefined' && document.getElementById('specializationsTable')) {
        $('#specializationsTable').DataTable({
            pageLength: 25,
            order: [[0, 'asc']],
            columnDefs: [
                { orderable: false, targets: [5] }
            ]
        });
    }
});
</script>


