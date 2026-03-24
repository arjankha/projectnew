<?php
// Handle AJAX status update BEFORE loading the layout (to prevent HTML output)
if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/json');
    
    // Include only database connection
    require_once '../../config/database.php';
    session_start();
    
    try {
        $pdo = getDatabaseConnection();
        $emp_id = (int)$_POST['employee_id'];
        $new_status = trim($_POST['status']);
        $notes = trim($_POST['notes'] ?? '');
        $valid_statuses = ['active', 'resigned', 'terminated'];
        
        if (!in_array($new_status, $valid_statuses)) {
            echo json_encode(['success' => false, 'message' => "Invalid status value: '$new_status'"]);
            exit;
        }
        
        // Build update query based on status
        $timestamp_field = null;
        $effective_date = !empty($_POST['effective_date']) ? $_POST['effective_date'] : date('Y-m-d');
        
        if ($new_status === 'resigned') {
            $timestamp_field = 'resigned_at';
        } elseif ($new_status === 'terminated') {
            $timestamp_field = 'terminated_at';
        }
        
        if ($timestamp_field) {
            $stmt = $pdo->prepare("UPDATE employees SET status = ?, {$timestamp_field} = ?, status_change_notes = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_status, $effective_date, $notes, $emp_id]);
        } else {
            // Setting back to active - clear the timestamps
            $stmt = $pdo->prepare("UPDATE employees SET status = ?, resigned_at = NULL, terminated_at = NULL, status_change_notes = NULL, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_status, $emp_id]);
        }
        
        // Clear stats cache
        @unlink(__DIR__ . '/../../cache/employee_stats.json');
        
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Get user info
$username = $_SESSION['username'] ?? 'Unknown';
$full_name = $_SESSION['full_name'] ?? 'Unknown User';
$position = $_SESSION['position'] ?? 'Staff';

try {
    $pdo = getDatabaseConnection();
    
    // Handle delete request
    if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
        $employee_id = $_GET['delete'];
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // First, get employee data to check if they have a user account
            $stmt = $pdo->prepare("SELECT user_id FROM employees WHERE id = ?");
            $stmt->execute([$employee_id]);
            $employee = $stmt->fetch();
            
            if ($employee && $employee['user_id']) {
                // Delete associated user account
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$employee['user_id']]);
            }
            
            // Delete employee record
            $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
            $stmt->execute([$employee_id]);
            
            $pdo->commit();
            $success_message = "Employee deleted successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "Error deleting employee: " . $e->getMessage();
        }
    }
    
    // Search and filter parameters
    $search = $_GET['search'] ?? '';
    $department_filter = $_GET['department'] ?? '';
    $position_filter = $_GET['position'] ?? '';
    $status_filter = $_GET['status'] ?? '';
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = (int)getSetting('records_per_page', 15);
    $offset = ($page - 1) * $limit;
    
    // Build WHERE clause
    $where_conditions = [];
    $params = [];
    
    if ($search) {
        // Use more efficient search - prefix matching where possible
        $where_conditions[] = "(e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ? OR e.email LIKE ?)";
        $search_term = "%{$search}%";
        $prefix_term = "{$search}%"; // For employee_id, prefix is faster
        $params = array_merge($params, [$search_term, $search_term, $prefix_term, $search_term]);
    }
    
    if ($department_filter) {
        $where_conditions[] = "e.department_id = ?";
        $params[] = $department_filter;
    }
    
    if ($position_filter) {
        $where_conditions[] = "e.position_id = ?";
        $params[] = $position_filter;
    }
    
    if ($status_filter !== '') {
        $where_conditions[] = "e.status = ?";
        $params[] = $status_filter;
    }
    
    $where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Get total count for pagination
    $count_sql = "SELECT COUNT(*) FROM employees e $where_clause";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_employees = $stmt->fetchColumn();
    $total_pages = ceil($total_employees / $limit);
    
    // Fetch employees - optimized query (removed slow GROUP_CONCAT with FIND_IN_SET)
    $sql = "
        SELECT e.id, e.employee_id, e.salutation, e.first_name, e.last_name, 
               e.email, e.phone, e.status, e.is_doctor, e.user_id, e.profile_picture,
               e.position_id, e.department_id,
               d.name as department_name, 
               p.position_name,
               u.username, u.is_active as user_active
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN positions p ON e.position_id = p.id
        LEFT JOIN users u ON e.user_id = u.id
        $where_clause
        ORDER BY e.created_at DESC
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $employees = $stmt->fetchAll();
    
    // Get departments for filter
    $stmt = $pdo->query("SELECT id, name as department_name FROM departments ORDER BY name");
    $departments = $stmt->fetchAll();
    
    // Get positions for filter
    $stmt = $pdo->query("SELECT id, position_name FROM positions WHERE is_active = 1 ORDER BY position_name");
    $positions_list = $stmt->fetchAll();
    
    // Get statistics - use cache if available (stats don't need real-time accuracy)
    $cache_key = 'employee_stats';
    $stats = null;
    
    // Simple file-based cache for stats (5 minute TTL)
    $cache_file = __DIR__ . '/../../cache/employee_stats.json';
    if (file_exists($cache_file) && (time() - filemtime($cache_file)) < 300) {
        $stats = json_decode(file_get_contents($cache_file), true);
    }
    
    if (!$stats) {
        $stats_sql = "
            SELECT 
                COUNT(*) as total,
                SUM(status = 'active') as active,
                SUM(status = 'resigned') as resigned,
                SUM(status = 'terminated') as `terminated`,
                SUM(user_id IS NOT NULL) as with_accounts,
                SUM(is_doctor = 1) as doctors
            FROM employees
        ";
        $stmt = $pdo->query($stats_sql);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Cache the stats
        @file_put_contents($cache_file, json_encode($stats));
    }
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
    $employees = [];
    $departments = [];
    $positions_list = [];
    $stats = ['total' => 0, 'active' => 0, 'resigned' => 0, 'terminated' => 0, 'with_accounts' => 0, 'doctors' => 0];
}
?>

<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<style>
    .status-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .status-active { background: #d4edda; color: #155724; }
    .status-resigned { background: #fff3cd; color: #856404; }
    .status-terminated { background: #f8d7da; color: #721c24; }
    
    .employee-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        object-fit: cover;
    }
    .filter-card {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .select2-container--bootstrap-5 .select2-selection {
        min-height: 38px;
    }
    .dropdown-menu .dropdown-item {
        font-size: 0.875rem;
    }
    .dropdown-menu .dropdown-item i {
        width: 20px;
    }
    .action-dropdown .btn {
        padding: 0.25rem 0.5rem;
    }
    /* Fix dropdown inside table-responsive */
    .table-responsive {
        overflow: visible !important;
    }
    .btn-group .dropdown-menu {
        z-index: 1050;
    }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3"><i class="fas fa-users me-2"></i>Employee Management</h3>
        <h6 class="op-7 mb-2">Manage hospital staff and human resources</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?php echo url('hr/index.php'); ?>" class="btn btn-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back to HR
        </a>
        <a href="<?php echo url('hr/employees/add.php'); ?>" class="btn btn-primary btn-round">
            <i class="fa fa-plus me-2"></i>Add Employee
        </a>
    </div>
</div>

<!-- Alert Messages -->
<?php if (isset($success_message)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistics Cards (Split Design) -->
<div class="row mb-4">
    <div class="col-6 col-md-4 col-xl mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-primary"><i class="fas fa-users"></i></div>
            <div class="split-content">
                <p class="stat-label">Total</p>
                <h4 class="stat-value"><?php echo $stats['total']; ?></h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-success"><i class="fas fa-user-check"></i></div>
            <div class="split-content">
                <p class="stat-label">Active</p>
                <h4 class="stat-value"><?php echo $stats['active']; ?></h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-warning"><i class="fas fa-user-minus"></i></div>
            <div class="split-content">
                <p class="stat-label">Resigned</p>
                <h4 class="stat-value"><?php echo $stats['resigned']; ?></h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-danger"><i class="fas fa-user-times"></i></div>
            <div class="split-content">
                <p class="stat-label">Terminated</p>
                <h4 class="stat-value"><?php echo $stats['terminated']; ?></h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-purple"><i class="fas fa-user-md"></i></div>
            <div class="split-content">
                <p class="stat-label">Doctors</p>
                <h4 class="stat-value"><?php echo $stats['doctors']; ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Search and Filters -->
<div class="card filter-card mb-4">
    <div class="card-body py-3">
        <form method="GET" action="" id="filterForm">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label small fw-bold">Search</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Name, ID, Email, Phone...">
                </div>
                <div class="col-md-2">
                    <label for="department" class="form-label small fw-bold">Department</label>
                    <select class="form-select select2-filter" id="department" name="department">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>" <?php echo $department_filter == $dept['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['department_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="position" class="form-label small fw-bold">Position</label>
                    <select class="form-select select2-filter" id="position" name="position">
                        <option value="">All Positions</option>
                        <?php foreach ($positions_list as $pos): ?>
                        <option value="<?php echo $pos['id']; ?>" <?php echo $position_filter == $pos['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($pos['position_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="status" class="form-label small fw-bold">Status</label>
                    <select class="form-select select2-filter" id="status" name="status">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="resigned" <?php echo $status_filter === 'resigned' ? 'selected' : ''; ?>>Resigned</option>
                        <option value="terminated" <?php echo $status_filter === 'terminated' ? 'selected' : ''; ?>>Terminated</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="fas fa-search me-1"></i>Filter
                        </button>
                        <a href="<?php echo url('hr/employees/index.php'); ?>" class="btn btn-outline-secondary" title="Clear Filters">
                            <i class="fas fa-times"></i>
                        </a>
                        <a href="<?php echo url('hr/employees/export.php'); ?>" class="btn btn-success" title="Export">
                            <i class="fas fa-file-excel"></i>
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Employees Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="card-title mb-0"><i class="fas fa-list me-2"></i>Employee List</h4>
        <span class="badge bg-primary"><?php echo $total_employees; ?> employees</span>
    </div>
    <div class="card-body">
        <?php if (empty($employees)): ?>
        <div class="text-center py-5">
            <i class="fas fa-users fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No employees found</h5>
            <p class="text-muted">Start by adding your first employee or adjust your filters.</p>
            <a href="<?php echo url('hr/employees/add.php'); ?>" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Add Employee
            </a>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover" id="employeesTable">
                <thead>
                    <tr>
                        <th style="width: 250px;">Employee</th>
                        <th>Position</th>
                        <th>Department</th>
                        <th>Contact</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Account</th>
                        <th class="text-center" style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $employee): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="<?php echo $employee['profile_picture'] ? url($employee['profile_picture']) : asset('img/profile.jpg'); ?>" 
                                     alt="Employee" class="employee-avatar me-3">
                                <div>
                                    <strong><?php echo htmlspecialchars(($employee['salutation'] ? $employee['salutation'] . ' ' : '') . $employee['first_name'] . ' ' . $employee['last_name']); ?></strong>
                                    <br><small class="text-muted">ID: <?php echo htmlspecialchars($employee['employee_id']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($employee['position_name']): ?>
                            <span class="fw-medium"><?php echo htmlspecialchars($employee['position_name']); ?></span>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($employee['department_name'] ?: '-'); ?></td>
                        <td>
                            <small>
                                <i class="fas fa-envelope me-1 text-primary"></i><?php echo htmlspecialchars($employee['email'] ?: '-'); ?>
                                <br>
                                <i class="fas fa-phone me-1 text-success"></i><?php echo htmlspecialchars($employee['phone'] ?: '-'); ?>
                            </small>
                        </td>
                        <td class="text-center">
                            <span class="status-badge status-<?php echo $employee['status']; ?>">
                                <?php echo str_replace('_', ' ', ucfirst($employee['status'])); ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <?php if ($employee['user_id']): ?>
                            <span class="badge bg-<?php echo $employee['user_active'] ? 'success' : 'secondary'; ?>">
                                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($employee['username']); ?>
                            </span>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center" style="white-space: nowrap; position: relative;">
                            <div class="btn-group" role="group">
                                <a href="<?php echo url('hr/employees/view.php?id=' . $employee['id']); ?>" class="btn btn-sm btn-info" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?php echo url('hr/employees/edit.php?id=' . $employee['id']); ?>" class="btn btn-sm btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button class="btn btn-sm btn-secondary action-dropdown-btn" type="button" title="More Actions">
                                    <i class="fas fa-cog"></i>
                                </button>
                            </div>
                            <ul class="dropdown-menu dropdown-menu-end" style="min-width: 180px;">
                                <li><h6 class="dropdown-header">Change Status</h6></li>
                                <?php if ($employee['status'] !== 'active'): ?>
                                <li><a class="dropdown-item status-change" href="#" data-id="<?php echo $employee['id']; ?>" data-status="active" data-name="<?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>">
                                    <i class="fas fa-user-check text-success me-2"></i>Set Active
                                </a></li>
                                <?php endif; ?>
                                <?php if ($employee['status'] !== 'resigned'): ?>
                                <li><a class="dropdown-item status-change" href="#" data-id="<?php echo $employee['id']; ?>" data-status="resigned" data-name="<?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>">
                                    <i class="fas fa-user-minus text-warning me-2"></i>Mark as Resigned
                                </a></li>
                                <?php endif; ?>
                                <?php if ($employee['status'] !== 'terminated'): ?>
                                <li><a class="dropdown-item status-change" href="#" data-id="<?php echo $employee['id']; ?>" data-status="terminated" data-name="<?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>">
                                    <i class="fas fa-user-times text-danger me-2"></i>Terminate
                                </a></li>
                                <?php endif; ?>
                            </ul>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Employee pagination" class="mt-4">
            <ul class="pagination justify-content-center mb-0">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&department=<?php echo $department_filter; ?>&position=<?php echo $position_filter; ?>&status=<?php echo $status_filter; ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&department=<?php echo $department_filter; ?>&position=<?php echo $position_filter; ?>&status=<?php echo $status_filter; ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&department=<?php echo $department_filter; ?>&position=<?php echo $position_filter; ?>&status=<?php echo $status_filter; ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Status Change Modal -->
<div class="modal fade" id="statusChangeModal" tabindex="-1" aria-labelledby="statusChangeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="statusChangeModalLabel">Change Employee Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>You are about to <strong id="statusChangeAction"></strong> employee: <strong id="statusChangeEmployeeName"></strong></p>
                <input type="hidden" id="statusChangeEmployeeId">
                <input type="hidden" id="statusChangeStatus">
                <div class="mb-3">
                    <label for="statusChangeDate" class="form-label">Effective Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="statusChangeDate" required>
                </div>
                <div class="mb-3">
                    <label for="statusChangeNotes" class="form-label">Reason / Notes <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="statusChangeNotes" rows="3" placeholder="Please provide a reason for this status change..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmStatusChange">Confirm Change</button>
            </div>
        </div>
    </div>
</div>

<script>
// Wait for page to fully load
window.addEventListener('load', function() {
    
    // Dropdown toggle for action buttons
    document.querySelectorAll('.action-dropdown-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            var td = this.closest('td');
            var menu = td.querySelector('.dropdown-menu');
            
            // Close all other dropdowns first
            document.querySelectorAll('.dropdown-menu.show').forEach(function(m) {
                if (m !== menu) m.classList.remove('show');
            });
            
            // Toggle this dropdown
            menu.classList.toggle('show');
            
            // Position the menu
            if (menu.classList.contains('show')) {
                menu.style.position = 'absolute';
                menu.style.top = '100%';
                menu.style.right = '0';
                menu.style.zIndex = '1050';
            }
        });
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.action-dropdown-btn') && !e.target.closest('.dropdown-menu')) {
            document.querySelectorAll('.dropdown-menu.show').forEach(function(m) {
                m.classList.remove('show');
            });
        }
    });
    
    // Delete employee handler
    document.querySelectorAll('.delete-employee').forEach(function(el) {
        el.addEventListener('click', function(e) {
            e.preventDefault();
            var id = this.getAttribute('data-id');
            var name = this.getAttribute('data-name');
            if (confirm('Are you sure you want to delete employee "' + name + '"?\n\nThis will also delete their user account if they have one.')) {
                window.location.href = '?delete=' + id;
            }
        });
    });

    // Initialize Select2
    if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
        jQuery('.select2-filter').select2({
            theme: 'bootstrap-5',
            allowClear: true
        });
    }
    
    // Modal and status change handler
    var statusModalEl = document.getElementById('statusChangeModal');
    var statusModal = null;
    if (typeof bootstrap !== 'undefined' && statusModalEl) {
        statusModal = new bootstrap.Modal(statusModalEl);
    }
    
    // Status change click handler
    document.querySelectorAll('.status-change').forEach(function(el) {
        el.addEventListener('click', function(e) {
            e.preventDefault();
            var id = this.getAttribute('data-id');
            var status = this.getAttribute('data-status');
            var name = this.getAttribute('data-name');
            
            var statusLabels = {
                'active': 'reactivate',
                'resigned': 'mark as resigned',
                'terminated': 'terminate'
            };
            
            // Close dropdown
            var menu = this.closest('.dropdown-menu');
            if (menu) menu.classList.remove('show');
            
            if (status === 'resigned' || status === 'terminated') {
                document.getElementById('statusChangeEmployeeId').value = id;
                document.getElementById('statusChangeStatus').value = status;
                document.getElementById('statusChangeEmployeeName').textContent = name;
                document.getElementById('statusChangeAction').textContent = statusLabels[status];
                document.getElementById('statusChangeDate').value = new Date().toISOString().split('T')[0]; // Today's date
                document.getElementById('statusChangeNotes').value = '';
                if (statusModal) {
                    statusModal.show();
                } else {
                    alert('Modal not initialized. Please refresh the page.');
                }
            } else {
                if (confirm('Are you sure you want to ' + statusLabels[status] + ' "' + name + '"?')) {
                    updateEmployeeStatus(id, status, '');
                }
            }
        });
    });
    
    // Confirm status change button
    var confirmBtn = document.getElementById('confirmStatusChange');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            var id = document.getElementById('statusChangeEmployeeId').value;
            var status = document.getElementById('statusChangeStatus').value;
            var effectiveDate = document.getElementById('statusChangeDate').value;
            var notes = document.getElementById('statusChangeNotes').value;
            
            if (!effectiveDate) {
                alert('Please select an effective date.');
                return;
            }
            
            if (!notes.trim()) {
                alert('Please provide a reason/notes for this status change.');
                return;
            }
            
            updateEmployeeStatus(id, status, effectiveDate, notes);
            if (statusModal) statusModal.hide();
        });
    }
    
    function updateEmployeeStatus(id, status, effectiveDate, notes) {
        console.log('Sending status update:', {id: id, status: status, effectiveDate: effectiveDate, notes: notes});
        var xhr = new XMLHttpRequest();
        xhr.open('POST', window.location.href, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            $.notify({
                                icon: 'fa fa-check',
                                title: 'Success!',
                                message: response.message
                            }, {
                                type: 'success',
                                placement: {
                                    from: 'top',
                                    align: 'right'
                                },
                                delay: 2000,
                                timer: 1000
                            });
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            $.notify({
                                icon: 'fa fa-exclamation-triangle',
                                title: 'Error!',
                                message: response.message
                            }, {
                                type: 'danger',
                                placement: {
                                    from: 'top',
                                    align: 'right'
                                },
                                delay: 4000,
                                timer: 1000
                            });
                        }
                    } catch(e) {
                        console.error('Response:', xhr.responseText);
                        $.notify({
                            icon: 'fa fa-exclamation-triangle',
                            title: 'Error!',
                            message: 'Error processing response'
                        }, {
                            type: 'danger',
                            placement: {
                                from: 'top',
                                align: 'right'
                            },
                            delay: 4000
                        });
                    }
                } else {
                    $.notify({
                        icon: 'fa fa-exclamation-triangle',
                        title: 'Error!',
                        message: 'An error occurred while updating status'
                    }, {
                        type: 'danger',
                        placement: {
                            from: 'top',
                            align: 'right'
                        },
                        delay: 4000
                    });
                }
            }
        };
        var postData = 'action=update_status&employee_id=' + id + '&status=' + encodeURIComponent(status) + '&effective_date=' + effectiveDate + '&notes=' + encodeURIComponent(notes);
        console.log('POST data:', postData);
        xhr.send(postData);
    }
    
    // Auto-hide alerts
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() { alert.remove(); }, 500);
        });
    }, 5000);
});
</script>