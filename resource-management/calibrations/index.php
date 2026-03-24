<?php
/**
 * Resource Management - Calibrations
 * Uses existing 'calibrations' table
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'add') {
            $stmt = $pdo->prepare("
                INSERT INTO calibrations (item_id, equip_id, date_of_calibration, due_date, certificate_no, company, 
                    contact_person, contact_person_no, engineer_no, traceability_certificate_no, calibration_certificate, user_id, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $_POST['item_id'] ?: null,
                $_POST['equip_id'] ?: null,
                $_POST['date_of_calibration'],
                $_POST['due_date'],
                $_POST['certificate_no'] ?? '',
                $_POST['company'] ?? '',
                $_POST['contact_person'] ?? '',
                $_POST['contact_person_no'] ?? '',
                $_POST['engineer_no'] ?? '',
                $_POST['traceability_certificate_no'] ?? '',
                $_POST['calibration_certificate'] ?? '',
                $_SESSION['user_id'] ?? null
            ]);
            
            // Update item's calibration dates
            if (!empty($_POST['item_id'])) {
                $pdo->prepare("UPDATE product_items SET last_calibration_date = ?, calibration_due_date = ? WHERE id = ?")
                    ->execute([$_POST['date_of_calibration'], $_POST['due_date'], $_POST['item_id']]);
            }
            
            $message = 'Calibration record added successfully!';
            $messageType = 'success';
        }
        
        if ($action === 'delete' && isset($_POST['id'])) {
            $stmt = $pdo->prepare("UPDATE calibrations SET deleted_at = NOW() WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $message = 'Calibration record deleted!';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get filters
$filter_status = $_GET['status'] ?? '';
$filter_item = $_GET['item_id'] ?? '';

// Build query
$where = "c.deleted_at IS NULL";
$params = [];

if ($filter_status === 'overdue') {
    $where .= " AND c.due_date < CURDATE()";
} elseif ($filter_status === 'due_soon') {
    $where .= " AND c.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
} elseif ($filter_status === 'current') {
    $where .= " AND c.due_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
}

if ($filter_item) {
    $where .= " AND c.item_id = ?";
    $params[] = $filter_item;
}

// Get calibrations with item info
$stmt = $pdo->prepare("
    SELECT c.*, 
           pi.item_code, p.name as item_name, pi.serial_number,
           e.name as equipment_name, e.unique_id as equipment_id,
           d.name as department_name,
           CASE 
               WHEN c.due_date < CURDATE() THEN 'overdue'
               WHEN c.due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'due_soon'
               ELSE 'current'
           END as calibration_status
    FROM calibrations c
    LEFT JOIN product_items pi ON c.item_id = pi.id
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN equipments e ON c.equip_id = e.id
    LEFT JOIN departments d ON pi.department_id = d.id OR e.department = d.id
    WHERE $where
    ORDER BY c.due_date ASC
");
$stmt->execute($params);
$calibrations = $stmt->fetchAll();

// Get statistics
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN due_date < CURDATE() THEN 1 ELSE 0 END) as overdue,
        SUM(CASE WHEN due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as due_soon,
        SUM(CASE WHEN due_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as current_ok
    FROM calibrations WHERE deleted_at IS NULL
")->fetch();

// Get items for dropdown (both product_items and equipments)
$items = $pdo->query("
    SELECT id, item_code, name, serial_number, 'product_item' as source FROM product_items WHERE deleted_at IS NULL
    UNION ALL
    SELECT id, unique_id as item_code, name, sr_no as serial_number, 'equipment' as source FROM equipments WHERE deleted_at IS NULL
    ORDER BY name
")->fetchAll();

// Get companies for dropdown
$companies = $pdo->query("SELECT id, name FROM companies WHERE deleted_at IS NULL ORDER BY name")->fetchAll();
?>

<style>
    .stat-card { border-radius: 12px; padding: 1.5rem; color: white; margin-bottom: 1rem; }
    .stat-card.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .stat-card.overdue { background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%); }
    .stat-card.due-soon { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
    .stat-card.current { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
    .stat-number { font-size: 2rem; font-weight: bold; }
    .status-badge { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.8rem; }
    .status-overdue { background: #dc3545; color: white; }
    .status-due_soon { background: #ffc107; color: #000; }
    .status-current { background: #28a745; color: white; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-microscope me-2 text-success"></i>Calibration Management</h3>
        <p class="text-muted mb-0">Track and manage equipment calibrations</p>
    </div>
    <div>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Add Calibration
        </a>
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
    <div class="col-md-3">
        <div class="stat-card total">
            <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
            <div>Total Calibrations</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card overdue">
            <div class="stat-number"><?php echo $stats['overdue'] ?? 0; ?></div>
            <div>Overdue</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card due-soon">
            <div class="stat-number"><?php echo $stats['due_soon'] ?? 0; ?></div>
            <div>Due in 30 Days</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card current">
            <div class="stat-number"><?php echo $stats['current_ok'] ?? 0; ?></div>
            <div>Current</div>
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
                    <option value="overdue" <?php echo $filter_status === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                    <option value="due_soon" <?php echo $filter_status === 'due_soon' ? 'selected' : ''; ?>>Due in 30 Days</option>
                    <option value="current" <?php echo $filter_status === 'current' ? 'selected' : ''; ?>>Current</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Item</label>
                <select name="item_id" class="form-select select2-search">
                    <option value="">All Items</option>
                    <?php foreach ($items as $item): ?>
                        <option value="<?php echo $item['id']; ?>" <?php echo $filter_item == $item['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($item['item_code'] . ' - ' . $item['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary me-2"><i class="fas fa-filter me-1"></i>Filter</button>
                <a href="?" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Calibrations Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="calibrationsTable">
                <thead>
                    <tr>
                        <th>Item/Equipment</th>
                        <th>Calibration Date</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Certificate No</th>
                        <th>Company</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($calibrations as $cal): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($cal['item_code'] ?? $cal['equipment_id'] ?? 'N/A'); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($cal['item_name'] ?? $cal['equipment_name'] ?? ''); ?></small>
                        </td>
                        <td><?php echo $cal['date_of_calibration'] ? date('d M Y', strtotime($cal['date_of_calibration'])) : '-'; ?></td>
                        <td><?php echo $cal['due_date'] ? date('d M Y', strtotime($cal['due_date'])) : '-'; ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $cal['calibration_status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $cal['calibration_status'])); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($cal['certificate_no'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($cal['company'] ?? '-'); ?></td>
                        <td>
                            <?php if ($cal['calibration_certificate']): ?>
                            <a href="../../uploads/calibrations/<?= htmlspecialchars($cal['calibration_certificate']) ?>" class="btn btn-sm btn-outline-secondary" title="Download Certificate" target="_blank"><i class="fas fa-file-download"></i></a>
                            <?php endif; ?>
                            <a href="edit.php?id=<?= $cal['id'] ?>" class="btn btn-sm btn-info" title="Edit"><i class="fas fa-edit"></i></a>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this record?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $cal['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Calibration Modal -->
<div class="modal fade" id="addCalibrationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-microscope me-2"></i>Add Calibration Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Select Item <span class="text-danger">*</span></label>
                            <select name="item_id" class="form-select modal-select2" required>
                                <option value="">-- Select Item --</option>
                                <?php foreach ($items as $item): ?>
                                    <?php if ($item['source'] === 'product_item'): ?>
                                    <option value="<?php echo $item['id']; ?>">
                                        <?php echo htmlspecialchars($item['item_code'] . ' - ' . $item['name']); ?>
                                    </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="equip_id" value="">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Certificate Number</label>
                            <input type="text" name="certificate_no" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Calibration Date <span class="text-danger">*</span></label>
                            <input type="date" name="date_of_calibration" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Due Date <span class="text-danger">*</span></label>
                            <input type="date" name="due_date" class="form-control" required value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Calibration Company</label>
                            <input type="text" name="company" class="form-control" list="companiesList">
                            <datalist id="companiesList">
                                <?php foreach ($companies as $c): ?>
                                    <option value="<?php echo htmlspecialchars($c['name']); ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contact Person</label>
                            <input type="text" name="contact_person" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contact Number</label>
                            <input type="text" name="contact_person_no" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Engineer Number</label>
                            <input type="text" name="engineer_no" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Traceability Certificate No</label>
                            <input type="text" name="traceability_certificate_no" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Calibration Certificate File</label>
                            <input type="text" name="calibration_certificate" class="form-control" placeholder="File path or URL">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Calibration</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Select2 CSS/JS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    // DataTable
    $('#calibrationsTable').DataTable({
        order: [[2, 'asc']],
        pageLength: 25
    });
    
    // Select2 for filters
    $('.select2-search').select2({
        theme: 'bootstrap-5',
        allowClear: true,
        placeholder: 'Select...'
    });
    
    // Select2 in modal
    var $modal = $('#addCalibrationModal');
    $modal.on('shown.bs.modal', function() {
        $modal.find('.modal-select2').select2({
            theme: 'bootstrap-5',
            dropdownParent: $modal.find('.modal-body'),
            allowClear: true,
            placeholder: 'Search items...',
            width: '100%'
        });
    });
});
</script>
