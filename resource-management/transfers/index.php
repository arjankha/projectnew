<?php
/**
 * Resource Management - Transfers
 * Uses existing 'transfer_history' table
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
        if ($action === 'transfer') {
            // Get current item details
            $item = $pdo->query("SELECT * FROM product_items WHERE id = " . intval($_POST['item_id']))->fetch();
            
            if (!$item) {
                throw new Exception('Item not found');
            }
            
            // Insert transfer record
            $stmt = $pdo->prepare("
                INSERT INTO transfer_history (item_id, equipment_id, equipment_unique_id, 
                    old_dept_id, new_dept_id, old_room, new_room, old_room_no, new_room_no,
                    transfer_date, transfer_reason, transferred_by, notes, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $_POST['item_id'],
                null,
                $item['item_code'] ?? $item['unique_id'],
                $item['department_id'],
                $_POST['new_department_id'] ?: null,
                $item['location_details'],
                $_POST['new_location'] ?? '',
                $item['room_no'],
                $_POST['new_room_no'] ?? '',
                $_POST['transfer_date'],
                $_POST['transfer_reason'] ?? '',
                $logged_in_user,
                $_POST['notes'] ?? '',
                $_SESSION['user_id'] ?? null
            ]);
            
            // Update item
            $pdo->prepare("
                UPDATE product_items SET 
                    department_id = ?, room_no = ?, location_details = ?, 
                    assigned_to = ?, updated_at = NOW()
                WHERE id = ?
            ")->execute([
                $_POST['new_department_id'] ?: null,
                $_POST['new_room_no'] ?? '',
                $_POST['new_location'] ?? '',
                $_POST['assigned_to'] ?: null,
                $_POST['item_id']
            ]);
            
            $message = 'Item transferred successfully!';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get transfer history
$transfers = $pdo->query("
    SELECT th.*, 
           pi.item_code, p.name as item_name,
           e.name as equipment_name, e.unique_id,
           od.name as old_department, nd.name as new_department
    FROM transfer_history th
    LEFT JOIN product_items pi ON th.item_id = pi.id
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN equipments e ON th.equipment_id = e.id
    LEFT JOIN departments od ON th.old_dept_id = od.id
    LEFT JOIN departments nd ON th.new_dept_id = nd.id
    ORDER BY th.transfer_date DESC, th.created_at DESC
    LIMIT 200
")->fetchAll();

// Get items and departments for form
$items = $pdo->query("
    SELECT pi.id, pi.item_code, p.name, pi.serial_number, d.name as department_name 
    FROM product_items pi
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN departments d ON pi.department_id = d.id
    WHERE pi.deleted_at IS NULL 
    ORDER BY p.name
")->fetchAll();

$departments = $pdo->query("SELECT id, name FROM departments WHERE deleted_at IS NULL AND type = 'department' ORDER BY name")->fetchAll();
$users = $pdo->query("SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name")->fetchAll();

// Stats
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_transfers,
        COUNT(DISTINCT item_id) as items_transferred,
        COUNT(DISTINCT new_dept_id) as departments_involved
    FROM transfer_history
    WHERE transfer_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
")->fetch();
?>

<style>
    .stat-card { border-radius: 12px; padding: 1.5rem; color: white; margin-bottom: 1rem; }
    .stat-card.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .stat-card.info { background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); }
    .stat-card.success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
    .stat-number { font-size: 2rem; font-weight: bold; }
    .timeline { position: relative; padding-left: 30px; }
    .timeline::before { content: ''; position: absolute; left: 10px; top: 0; bottom: 0; width: 2px; background: #dee2e6; }
    .timeline-item { position: relative; margin-bottom: 1.5rem; }
    .timeline-item::before { content: ''; position: absolute; left: -25px; top: 5px; width: 12px; height: 12px; border-radius: 50%; background: #667eea; border: 2px solid white; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-exchange-alt me-2 text-secondary"></i>Transfer Management</h3>
        <p class="text-muted mb-0">Track item transfers between departments and locations</p>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#transferModal">
            <i class="fas fa-exchange-alt me-1"></i>New Transfer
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
    <div class="col-md-4">
        <div class="stat-card primary">
            <div class="stat-number"><?php echo $stats['total_transfers'] ?? 0; ?></div>
            <div>Transfers (Last 30 Days)</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card info">
            <div class="stat-number"><?php echo $stats['items_transferred'] ?? 0; ?></div>
            <div>Items Transferred</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card success">
            <div class="stat-number"><?php echo $stats['departments_involved'] ?? 0; ?></div>
            <div>Departments Involved</div>
        </div>
    </div>
</div>

<!-- Transfer History Table -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">Transfer History</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="transfersTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Item</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Reason</th>
                        <th>Transferred By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transfers as $t): ?>
                    <tr>
                        <td><?php echo $t['transfer_date'] ? date('d M Y', strtotime($t['transfer_date'])) : '-'; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($t['item_code'] ?? $t['equipment_unique_id'] ?? 'N/A'); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($t['item_name'] ?? $t['equipment_name'] ?? ''); ?></small>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($t['old_department'] ?? 'N/A'); ?>
                            <?php if ($t['old_room_no']): ?><br><small class="text-muted">Room: <?php echo htmlspecialchars($t['old_room_no']); ?></small><?php endif; ?>
                        </td>
                        <td>
                            <i class="fas fa-arrow-right text-primary me-1"></i>
                            <?php echo htmlspecialchars($t['new_department'] ?? 'N/A'); ?>
                            <?php if ($t['new_room_no']): ?><br><small class="text-muted">Room: <?php echo htmlspecialchars($t['new_room_no']); ?></small><?php endif; ?>
                        </td>
                        <td><small><?php echo htmlspecialchars(substr($t['transfer_reason'] ?? '-', 0, 50)); ?></small></td>
                        <td><?php echo htmlspecialchars($t['transferred_by'] ?? '-'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Transfer Modal -->
<div class="modal fade" id="transferModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="transfer">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-exchange-alt me-2"></i>Transfer Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Select Item to Transfer <span class="text-danger">*</span></label>
                            <select name="item_id" class="form-select modal-select2" required id="transferItemSelect">
                                <option value="">-- Select Item --</option>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?php echo $item['id']; ?>" data-department="<?php echo htmlspecialchars($item['department_name'] ?? ''); ?>">
                                        <?php echo htmlspecialchars($item['item_code'] . ' - ' . $item['name']); ?>
                                        <?php if ($item['department_name']): ?>(<?php echo $item['department_name']; ?>)<?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Current Department</label>
                            <input type="text" id="currentDepartment" class="form-control" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Department <span class="text-danger">*</span></label>
                            <select name="new_department_id" class="form-select" required>
                                <option value="">-- Select Department --</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Room No</label>
                            <input type="text" name="new_room_no" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Location Details</label>
                            <input type="text" name="new_location" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Assign To</label>
                            <select name="assigned_to" class="form-select">
                                <option value="">-- Not Assigned --</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Transfer Date <span class="text-danger">*</span></label>
                            <input type="date" name="transfer_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Transfer Reason <span class="text-danger">*</span></label>
                            <textarea name="transfer_reason" class="form-control" rows="2" required></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-exchange-alt me-1"></i>Transfer Item</button>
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
    $('#transfersTable').DataTable({ order: [[0, 'desc']], pageLength: 25 });
    
    var $modal = $('#transferModal');
    $modal.on('shown.bs.modal', function() {
        $modal.find('.modal-select2').select2({
            theme: 'bootstrap-5',
            dropdownParent: $modal.find('.modal-body'),
            allowClear: true,
            placeholder: 'Search items...',
            width: '100%'
        });
    });
    
    // Update current department when item is selected
    $('#transferItemSelect').on('change', function() {
        var dept = $(this).find(':selected').data('department');
        $('#currentDepartment').val(dept || 'Not assigned');
    });
});
</script>
