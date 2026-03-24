<?php
/**
 * Resource Management - Maintenance (AMC/CMC & Preventive)
 * Uses existing 'maintenance_costs' and 'preventive_maintenance' tables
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
$activeTab = $_GET['tab'] ?? 'contracts';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'add_contract') {
            $stmt = $pdo->prepare("
                INSERT INTO maintenance_costs (company_id, type, cost_by, start_date, end_date, total_cost, notes, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $_POST['company_id'] ?: null,
                $_POST['type'],
                $_POST['cost_by'],
                $_POST['start_date'],
                $_POST['end_date'],
                $_POST['total_cost'],
                $_POST['notes'] ?? ''
            ]);
            
            // Update items covered if any
            $contract_id = $pdo->lastInsertId();
            if (!empty($_POST['item_ids'])) {
                // Store in a linking table or update items directly
                foreach ($_POST['item_ids'] as $item_id) {
                    $pdo->prepare("UPDATE product_items SET amc_status = 'active', amc_end_date = ? WHERE id = ?")
                        ->execute([$_POST['end_date'], $item_id]);
                }
            }
            
            $message = 'Maintenance contract added successfully!';
            $messageType = 'success';
        }
        
        if ($action === 'add_preventive') {
            $stmt = $pdo->prepare("
                INSERT INTO preventive_maintenance (item_id, equipment_id, user_id, maintenance_date, next_maintenance_date, 
                    maintenance_description, call_type, contact_person, contact_number, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $_POST['item_id'] ?: null,
                $_POST['equipment_id'] ?: null,
                $_SESSION['user_id'] ?? null,
                $_POST['maintenance_date'],
                $_POST['next_maintenance_date'],
                $_POST['maintenance_description'],
                $_POST['call_type'],
                $_POST['contact_person'] ?? '',
                $_POST['contact_number'] ?? ''
            ]);
            $message = 'Preventive maintenance record added!';
            $messageType = 'success';
            $activeTab = 'preventive';
        }
        
        if ($action === 'delete_contract' && isset($_POST['id'])) {
            $pdo->prepare("DELETE FROM maintenance_costs WHERE id = ?")->execute([$_POST['id']]);
            $message = 'Contract deleted!';
            $messageType = 'success';
        }
        
        if ($action === 'delete_pm' && isset($_POST['id'])) {
            $pdo->prepare("UPDATE preventive_maintenance SET deleted_at = NOW() WHERE id = ?")->execute([$_POST['id']]);
            $message = 'PM record deleted!';
            $messageType = 'success';
            $activeTab = 'preventive';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get AMC/CMC Contracts
$contracts = $pdo->query("
    SELECT mc.*, c.name as company_name,
           CASE 
               WHEN mc.end_date < CURDATE() THEN 'expired'
               WHEN mc.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'expiring'
               ELSE 'active'
           END as contract_status
    FROM maintenance_costs mc
    LEFT JOIN companies c ON mc.company_id = c.id
    ORDER BY mc.end_date ASC
")->fetchAll();

// Get Preventive Maintenance
$pm_records = $pdo->query("
    SELECT pm.*, 
           pi.item_code, p.name as item_name,
           e.name as equipment_name, e.unique_id,
           CASE 
               WHEN pm.next_maintenance_date < CURDATE() THEN 'overdue'
               WHEN pm.next_maintenance_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'due_soon'
               ELSE 'current'
           END as pm_status
    FROM preventive_maintenance pm
    LEFT JOIN product_items pi ON pm.item_id = pi.id
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN equipments e ON pm.equipment_id = e.id
    WHERE pm.deleted_at IS NULL
    ORDER BY pm.next_maintenance_date ASC
")->fetchAll();

// Statistics
$contractStats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN end_date < CURDATE() THEN 1 ELSE 0 END) as expired,
        SUM(CASE WHEN end_date >= CURDATE() THEN 1 ELSE 0 END) as active,
        SUM(total_cost) as total_cost
    FROM maintenance_costs
")->fetch();

$pmStats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN next_maintenance_date < CURDATE() THEN 1 ELSE 0 END) as overdue,
        SUM(CASE WHEN next_maintenance_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as due_soon
    FROM preventive_maintenance WHERE deleted_at IS NULL
")->fetch();

// Get items and companies for dropdowns
$items = $pdo->query("SELECT id, item_code, name FROM product_items WHERE deleted_at IS NULL ORDER BY name")->fetchAll();
$companies = $pdo->query("SELECT id, name FROM companies WHERE deleted_at IS NULL ORDER BY name")->fetchAll();
?>

<style>
    .stat-card { border-radius: 12px; padding: 1.5rem; color: white; margin-bottom: 1rem; }
    .stat-card.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .stat-card.success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
    .stat-card.warning { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
    .stat-card.danger { background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%); }
    .stat-number { font-size: 2rem; font-weight: bold; }
    .nav-tabs .nav-link { font-weight: 500; }
    .nav-tabs .nav-link.active { background: #667eea; color: white; border-color: #667eea; }
    .status-badge { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.8rem; }
    .status-active { background: #28a745; color: white; }
    .status-expired, .status-overdue { background: #dc3545; color: white; }
    .status-expiring, .status-due_soon { background: #ffc107; color: #000; }
    .status-current { background: #28a745; color: white; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-wrench me-2 text-warning"></i>Maintenance Management</h3>
        <p class="text-muted mb-0">AMC/CMC contracts and preventive maintenance</p>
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
        <div class="stat-card primary">
            <div class="stat-number"><?php echo $contractStats['total'] ?? 0; ?></div>
            <div>Total Contracts</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card success">
            <div class="stat-number"><?php echo $contractStats['active'] ?? 0; ?></div>
            <div>Active Contracts</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card warning">
            <div class="stat-number"><?php echo $pmStats['due_soon'] ?? 0; ?></div>
            <div>PM Due Soon</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card danger">
            <div class="stat-number"><?php echo $pmStats['overdue'] ?? 0; ?></div>
            <div>PM Overdue</div>
        </div>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item">
        <a class="nav-link <?php echo $activeTab === 'contracts' ? 'active' : ''; ?>" href="?tab=contracts">
            <i class="fas fa-file-contract me-1"></i>AMC/CMC Contracts
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $activeTab === 'preventive' ? 'active' : ''; ?>" href="?tab=preventive">
            <i class="fas fa-tools me-1"></i>Preventive Maintenance
        </a>
    </li>
</ul>

<?php if ($activeTab === 'contracts'): ?>
<!-- AMC/CMC Contracts Tab -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">AMC/CMC Contracts</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addContractModal">
            <i class="fas fa-plus me-1"></i>Add Contract
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="contractsTable">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Company</th>
                        <th>Cost By</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Total Cost</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contracts as $c): ?>
                    <tr>
                        <td><span class="badge bg-<?php echo $c['type'] === 'AMC' ? 'primary' : 'info'; ?>"><?php echo $c['type']; ?></span></td>
                        <td><?php echo htmlspecialchars($c['company_name'] ?? '-'); ?></td>
                        <td><?php echo $c['cost_by']; ?></td>
                        <td><?php echo date('d M Y', strtotime($c['start_date'])); ?></td>
                        <td><?php echo date('d M Y', strtotime($c['end_date'])); ?></td>
                        <td>Rs. <?php echo number_format($c['total_cost'], 2); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $c['contract_status']; ?>">
                                <?php echo ucfirst($c['contract_status']); ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this contract?')">
                                <input type="hidden" name="action" value="delete_contract">
                                <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Preventive Maintenance Tab -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Preventive Maintenance Records</h5>
        <a href="create.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i>Add PM Record
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="pmTable">
                <thead>
                    <tr>
                        <th>Item/Equipment</th>
                        <th>Last Maintenance</th>
                        <th>Next Due</th>
                        <th>Status</th>
                        <th>Type</th>
                        <th>Contact</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pm_records as $pm): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($pm['item_code'] ?? $pm['unique_id'] ?? 'N/A'); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($pm['item_name'] ?? $pm['equipment_name'] ?? ''); ?></small>
                        </td>
                        <td><?php echo $pm['maintenance_date'] ? date('d M Y', strtotime($pm['maintenance_date'])) : '-'; ?></td>
                        <td><?php echo $pm['next_maintenance_date'] ? date('d M Y', strtotime($pm['next_maintenance_date'])) : '-'; ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $pm['pm_status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $pm['pm_status'])); ?>
                            </span>
                        </td>
                        <td><?php echo ucfirst($pm['call_type'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($pm['contact_person'] ?? '-'); ?></td>
                        <td>
                            <a href="edit.php?id=<?= $pm['id'] ?>" class="btn btn-sm btn-info" title="Edit"><i class="fas fa-edit"></i></a>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this record?')">
                                <input type="hidden" name="action" value="delete_pm">
                                <input type="hidden" name="id" value="<?php echo $pm['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Add Contract Modal -->
<div class="modal fade" id="addContractModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add_contract">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-contract me-2"></i>Add AMC/CMC Contract</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Contract Type <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required>
                                <option value="AMC">AMC (Annual Maintenance Contract)</option>
                                <option value="CMC">CMC (Comprehensive Maintenance Contract)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Cost By <span class="text-danger">*</span></label>
                            <select name="cost_by" class="form-select" required>
                                <option value="Own Company">Own Company</option>
                                <option value="Third Party">Third Party</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Company</label>
                            <select name="company_id" class="form-select modal-select2">
                                <option value="">-- Select Company --</option>
                                <?php foreach ($companies as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Total Cost (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" name="total_cost" class="form-control" step="0.01" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Date <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" class="form-control" required value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Items Covered</label>
                            <select name="item_ids[]" class="form-select modal-select2" multiple>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?php echo $item['id']; ?>">
                                        <?php echo htmlspecialchars($item['item_code'] . ' - ' . $item['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Contract</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add PM Modal -->
<div class="modal fade" id="addPMModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add_preventive">
                <input type="hidden" name="equipment_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-tools me-2"></i>Add Preventive Maintenance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Select Item <span class="text-danger">*</span></label>
                            <select name="item_id" class="form-select modal-select2-pm" required>
                                <option value="">-- Select Item --</option>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?php echo $item['id']; ?>">
                                        <?php echo htmlspecialchars($item['item_code'] . ' - ' . $item['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Call Type <span class="text-danger">*</span></label>
                            <select name="call_type" class="form-select" required>
                                <option value="internal">Internal</option>
                                <option value="external">External</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Maintenance Date <span class="text-danger">*</span></label>
                            <input type="date" name="maintenance_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Next Maintenance Date <span class="text-danger">*</span></label>
                            <input type="date" name="next_maintenance_date" class="form-control" required value="<?php echo date('Y-m-d', strtotime('+3 months')); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contact Person</label>
                            <input type="text" name="contact_person" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contact Number</label>
                            <input type="text" name="contact_number" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Maintenance Description <span class="text-danger">*</span></label>
                            <textarea name="maintenance_description" class="form-control" rows="3" required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Record</button>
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
    $('#contractsTable, #pmTable').DataTable({ order: [[4, 'asc']], pageLength: 25 });
    
    // Contract Modal Select2
    var $contractModal = $('#addContractModal');
    $contractModal.on('shown.bs.modal', function() {
        $contractModal.find('.modal-select2').select2({
            theme: 'bootstrap-5',
            dropdownParent: $contractModal.find('.modal-body'),
            allowClear: true,
            placeholder: 'Search...',
            width: '100%'
        });
    });
    
    // PM Modal Select2
    var $pmModal = $('#addPMModal');
    $pmModal.on('shown.bs.modal', function() {
        $pmModal.find('.modal-select2-pm').select2({
            theme: 'bootstrap-5',
            dropdownParent: $pmModal.find('.modal-body'),
            allowClear: true,
            placeholder: 'Search items...',
            width: '100%'
        });
    });
});
</script>
