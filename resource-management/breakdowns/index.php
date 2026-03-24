<?php
/**
 * Resource Management - Breakdowns
 * Uses existing 'product_breakdowns' table
 */
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

// Check permission
if (!hasPermission('resource_management.access') && !hasPermission('admin.access')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$message = '';
$messageType = '';
$logged_in_user = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'System';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'report') {
            $call_number = 'BD-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            
            // Get item details
            $item = $pdo->query("SELECT id, item_code, name FROM product_items WHERE id = " . intval($_POST['item_id']))->fetch();
            
            $stmt = $pdo->prepare("
                INSERT INTO product_breakdowns (call_number, item_id, asset_id, asset_tag, asset_name, 
                    reporter_name, reporter_email, department, location, priority, 
                    problem_description, status, reported_at, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted', NOW(), NOW())
            ");
            $stmt->execute([
                $call_number,
                $_POST['item_id'],
                $_POST['item_id'], // using item_id as asset_id
                $item['item_code'] ?? '',
                $item['name'] ?? $_POST['asset_name'] ?? '',
                $_POST['reporter_name'],
                $_POST['reporter_email'],
                $_POST['department'] ?? '',
                $_POST['location'] ?? '',
                $_POST['priority'],
                $_POST['problem_description']
            ]);
            
            // Update item status
            $pdo->prepare("UPDATE product_items SET working_status = 'not_working', status = 'repair' WHERE id = ?")
                ->execute([$_POST['item_id']]);
            
            $message = "Breakdown reported! Call Number: $call_number";
            $messageType = 'success';
        }
        
        if ($action === 'update_status' && isset($_POST['breakdown_id'])) {
            $new_status = $_POST['new_status'];
            $stmt = $pdo->prepare("UPDATE product_breakdowns SET status = ?, resolution_notes = CONCAT(IFNULL(resolution_notes, ''), '\n[', NOW(), '] Status: ', ?, ' by ', ?), updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_status, $new_status, $logged_in_user, $_POST['breakdown_id']]);
            
            if ($new_status === 'resolved') {
                $pdo->prepare("UPDATE product_breakdowns SET resolved_at = NOW() WHERE id = ?")->execute([$_POST['breakdown_id']]);
                // Update item status back to working
                $breakdown = $pdo->query("SELECT item_id FROM product_breakdowns WHERE id = " . intval($_POST['breakdown_id']))->fetch();
                if ($breakdown && $breakdown['item_id']) {
                    $pdo->prepare("UPDATE product_items SET working_status = 'working', status = 'deployed' WHERE id = ?")
                        ->execute([$breakdown['item_id']]);
                }
            }
            
            $message = "Status updated to: " . ucfirst($new_status);
            $messageType = 'success';
        }
        
        if ($action === 'assign' && isset($_POST['breakdown_id'])) {
            $pdo->prepare("UPDATE product_breakdowns SET assigned_to = ?, status = 'in_progress', updated_at = NOW() WHERE id = ?")
                ->execute([$_POST['assigned_to'], $_POST['breakdown_id']]);
            $message = 'Breakdown assigned!';
            $messageType = 'success';
        }
        
        if ($action === 'resolve' && isset($_POST['breakdown_id'])) {
            $pdo->prepare("UPDATE product_breakdowns SET status = 'resolved', resolution_notes = ?, resolved_at = NOW(), updated_at = NOW() WHERE id = ?")
                ->execute([$_POST['resolution_notes'], $_POST['breakdown_id']]);
            
            // Update item
            $breakdown = $pdo->query("SELECT item_id FROM product_breakdowns WHERE id = " . intval($_POST['breakdown_id']))->fetch();
            if ($breakdown && $breakdown['item_id']) {
                $pdo->prepare("UPDATE product_items SET working_status = 'working', status = 'deployed' WHERE id = ?")
                    ->execute([$breakdown['item_id']]);
            }
            
            $message = 'Breakdown resolved!';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get filter
$filter_status = $_GET['status'] ?? '';
$filter_priority = $_GET['priority'] ?? '';

// Build query
$where = "1=1";
$params = [];
if ($filter_status) {
    $where .= " AND pb.status = ?";
    $params[] = $filter_status;
}
if ($filter_priority) {
    $where .= " AND pb.priority = ?";
    $params[] = $filter_priority;
}

// Get breakdowns
$stmt = $pdo->prepare("
    SELECT pb.*, pi.item_code, p.name as item_name, u.full_name as assigned_name
    FROM product_breakdowns pb
    LEFT JOIN product_items pi ON pb.item_id = pi.id
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN users u ON pb.assigned_to = u.id
    WHERE $where
    ORDER BY 
        FIELD(pb.status, 'submitted', 'in_progress', 'resolved', 'cancelled'),
        FIELD(pb.priority, 'critical', 'high', 'medium', 'low'),
        pb.reported_at DESC
");
$stmt->execute($params);
$breakdowns = $stmt->fetchAll();

// Statistics
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN priority = 'critical' AND status NOT IN ('resolved', 'cancelled') THEN 1 ELSE 0 END) as critical_open
    FROM product_breakdowns
")->fetch();

// Get items for dropdown
$items = $pdo->query("
    SELECT pi.id, pi.item_code, p.name, d.name as department_name 
    FROM product_items pi
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN departments d ON pi.department_id = d.id
    WHERE pi.deleted_at IS NULL 
    ORDER BY p.name
")->fetchAll();

$users = $pdo->query("SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name")->fetchAll();
$departments = $pdo->query("SELECT id, name FROM departments WHERE deleted_at IS NULL AND type = 'department' ORDER BY name")->fetchAll();
?>

<style>
    .stat-card { border-radius: 12px; padding: 1.5rem; color: white; margin-bottom: 1rem; }
    .stat-card.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .stat-card.warning { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
    .stat-card.info { background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); }
    .stat-card.success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
    .stat-card.danger { background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%); }
    .stat-number { font-size: 2rem; font-weight: bold; }
    .priority-badge { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
    .priority-critical { background: #dc3545; color: white; animation: pulse 2s infinite; }
    .priority-high { background: #fd7e14; color: white; }
    .priority-medium { background: #ffc107; color: #000; }
    .priority-low { background: #6c757d; color: white; }
    .status-badge { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.8rem; }
    .status-submitted { background: #ffc107; color: #000; }
    .status-in_progress { background: #17a2b8; color: white; }
    .status-resolved { background: #28a745; color: white; }
    .status-cancelled { background: #6c757d; color: white; }
    @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.7; } }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-2 text-danger"></i>Breakdown Management</h3>
        <p class="text-muted mb-0">Report and track equipment breakdowns and issues</p>
    </div>
    <div>
        <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#reportBreakdownModal">
            <i class="fas fa-plus me-1"></i>Report Breakdown
        </button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
    <?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="row mb-4">
    <div class="col">
        <div class="stat-card primary">
            <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
            <div>Total Reports</div>
        </div>
    </div>
    <div class="col">
        <div class="stat-card warning">
            <div class="stat-number"><?php echo $stats['submitted'] ?? 0; ?></div>
            <div>New/Submitted</div>
        </div>
    </div>
    <div class="col">
        <div class="stat-card info">
            <div class="stat-number"><?php echo $stats['in_progress'] ?? 0; ?></div>
            <div>In Progress</div>
        </div>
    </div>
    <div class="col">
        <div class="stat-card success">
            <div class="stat-number"><?php echo $stats['resolved'] ?? 0; ?></div>
            <div>Resolved</div>
        </div>
    </div>
    <div class="col">
        <div class="stat-card danger">
            <div class="stat-number"><?php echo $stats['critical_open'] ?? 0; ?></div>
            <div>Critical Open</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="submitted" <?php echo $filter_status === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                    <option value="in_progress" <?php echo $filter_status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="resolved" <?php echo $filter_status === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    <option value="cancelled" <?php echo $filter_status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-select">
                    <option value="">All Priorities</option>
                    <option value="critical" <?php echo $filter_priority === 'critical' ? 'selected' : ''; ?>>Critical</option>
                    <option value="high" <?php echo $filter_priority === 'high' ? 'selected' : ''; ?>>High</option>
                    <option value="medium" <?php echo $filter_priority === 'medium' ? 'selected' : ''; ?>>Medium</option>
                    <option value="low" <?php echo $filter_priority === 'low' ? 'selected' : ''; ?>>Low</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary me-2"><i class="fas fa-filter me-1"></i>Filter</button>
                <a href="?" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Breakdowns Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="breakdownsTable">
                <thead>
                    <tr>
                        <th>Call #</th>
                        <th>Item</th>
                        <th>Problem</th>
                        <th>Priority</th>
                        <th>Reported</th>
                        <th>Status</th>
                        <th>Assigned To</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($breakdowns as $bd): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($bd['call_number']); ?></code></td>
                        <td>
                            <strong><?php echo htmlspecialchars($bd['item_code'] ?? $bd['asset_tag'] ?? 'N/A'); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($bd['item_name'] ?? $bd['asset_name']); ?></small>
                        </td>
                        <td>
                            <small><?php echo htmlspecialchars(substr($bd['problem_description'], 0, 60)); ?>...</small>
                            <br><small class="text-muted"><?php echo htmlspecialchars($bd['department']); ?></small>
                        </td>
                        <td><span class="priority-badge priority-<?php echo $bd['priority']; ?>"><?php echo ucfirst($bd['priority']); ?></span></td>
                        <td>
                            <?php echo $bd['reported_at'] ? date('d M Y', strtotime($bd['reported_at'])) : '-'; ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($bd['reporter_name']); ?></small>
                        </td>
                        <td><span class="status-badge status-<?php echo $bd['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $bd['status'])); ?></span></td>
                        <td><?php echo htmlspecialchars($bd['assigned_name'] ?? '-'); ?></td>
                        <td>
                            <?php if ($bd['status'] === 'submitted'): ?>
                                <button class="btn btn-sm btn-info" onclick="assignBreakdown(<?php echo $bd['id']; ?>)" title="Assign">
                                    <i class="fas fa-user-plus"></i>
                                </button>
                            <?php endif; ?>
                            <?php if ($bd['status'] !== 'resolved' && $bd['status'] !== 'cancelled'): ?>
                                <button class="btn btn-sm btn-success" onclick="resolveBreakdown(<?php echo $bd['id']; ?>)" title="Resolve">
                                    <i class="fas fa-check"></i>
                                </button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-secondary" onclick="viewDetails(<?php echo $bd['id']; ?>)" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Report Breakdown Modal -->
<div class="modal fade" id="reportBreakdownModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="report">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Report Equipment Breakdown</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Select Item <span class="text-danger">*</span></label>
                            <select name="item_id" class="form-select modal-select2" required id="breakdownItemSelect">
                                <option value="">-- Select Item --</option>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?php echo $item['id']; ?>" data-department="<?php echo htmlspecialchars($item['department_name'] ?? ''); ?>">
                                        <?php echo htmlspecialchars($item['item_code'] . ' - ' . $item['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Priority <span class="text-danger">*</span></label>
                            <select name="priority" class="form-select" required>
                                <option value="low">Low - Can wait</option>
                                <option value="medium" selected>Medium - Needs attention</option>
                                <option value="high">High - Urgent</option>
                                <option value="critical">Critical - Immediate action needed</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department</label>
                            <input type="text" name="department" id="breakdownDepartment" class="form-control" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Location</label>
                            <input type="text" name="location" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Reporter Name <span class="text-danger">*</span></label>
                            <input type="text" name="reporter_name" class="form-control" required value="<?php echo htmlspecialchars($logged_in_user); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Reporter Email <span class="text-danger">*</span></label>
                            <input type="email" name="reporter_email" class="form-control" required value="<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Problem Description <span class="text-danger">*</span></label>
                            <textarea name="problem_description" class="form-control" rows="4" required placeholder="Describe the problem in detail..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-paper-plane me-1"></i>Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="assign">
                <input type="hidden" name="breakdown_id" id="assignBreakdownId">
                <div class="modal-header">
                    <h5 class="modal-title">Assign Breakdown</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Assign To <span class="text-danger">*</span></label>
                    <select name="assigned_to" class="form-select" required>
                        <option value="">-- Select User --</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Resolve Modal -->
<div class="modal fade" id="resolveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="resolve">
                <input type="hidden" name="breakdown_id" id="resolveBreakdownId">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Resolve Breakdown</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Resolution Notes <span class="text-danger">*</span></label>
                    <textarea name="resolution_notes" class="form-control" rows="4" required placeholder="Describe how the issue was resolved..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-check me-1"></i>Mark Resolved</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Select2 -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('#breakdownsTable').DataTable({ order: [[4, 'desc']], pageLength: 25 });
    
    var $modal = $('#reportBreakdownModal');
    $modal.on('shown.bs.modal', function() {
        $modal.find('.modal-select2').select2({
            theme: 'bootstrap-5',
            dropdownParent: $modal.find('.modal-body'),
            allowClear: true,
            placeholder: 'Search items...',
            width: '100%'
        });
    });
    
    $('#breakdownItemSelect').on('change', function() {
        var dept = $(this).find(':selected').data('department');
        $('#breakdownDepartment').val(dept || '');
    });
});

function assignBreakdown(id) {
    $('#assignBreakdownId').val(id);
    $('#assignModal').modal('show');
}

function resolveBreakdown(id) {
    $('#resolveBreakdownId').val(id);
    $('#resolveModal').modal('show');
}

function viewDetails(id) {
    window.location.href = 'view.php?id=' + id;
}
</script>
