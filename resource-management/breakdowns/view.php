<?php
/**
 * Resource Management - Breakdown Details
 */
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

// Check permission
if (!hasPermission('resource_management.access') && !hasPermission('admin.access')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    header('Location: index.php');
    exit;
}

$message = '';
$messageType = '';
$logged_in_user = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'System';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'update_status') {
            $stmt = $pdo->prepare("
                UPDATE product_breakdowns SET 
                    status = ?, 
                    resolution_notes = CONCAT(IFNULL(resolution_notes, ''), '\n[', NOW(), '] Status: ', ?, ' by ', ?),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$_POST['new_status'], $_POST['new_status'], $logged_in_user, $id]);
            
            if ($_POST['new_status'] === 'resolved') {
                $pdo->prepare("UPDATE product_breakdowns SET resolved_at = NOW() WHERE id = ?")->execute([$id]);
            }
            
            $message = "Status updated to: " . ucfirst($_POST['new_status']);
            $messageType = 'success';
        }
        
        if ($action === 'assign') {
            $stmt = $pdo->prepare("
                UPDATE product_breakdowns SET 
                    assigned_to = ?, 
                    status = 'in_progress', 
                    updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$_POST['assigned_to'], $id]);
            $message = 'Engineer assigned successfully!';
            $messageType = 'success';
        }
        
        if ($action === 'update_diagnosis') {
            $stmt = $pdo->prepare("
                UPDATE product_breakdowns SET 
                    initial_diagnosis = ?,
                    problem_type = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$_POST['initial_diagnosis'], $_POST['problem_type'], $id]);
            $message = 'Diagnosis updated!';
            $messageType = 'success';
        }
        
        if ($action === 'update_work') {
            $stmt = $pdo->prepare("
                UPDATE product_breakdowns SET 
                    work_done = ?,
                    spare_parts_used = ?,
                    spare_parts_required = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['work_done'],
                $_POST['spare_parts_used'],
                $_POST['spare_parts_required'],
                $id
            ]);
            $message = 'Work details updated!';
            $messageType = 'success';
        }
        
        if ($action === 'resolve') {
            $solution = "Work Done: " . ($_POST['work_done'] ?? 'N/A') . "\n";
            $solution .= "Spare Parts Used: " . ($_POST['spare_parts_used'] ?? 'N/A') . "\n";
            $solution .= "Resolution: " . ($_POST['resolution_notes'] ?? '');
            
            $stmt = $pdo->prepare("
                UPDATE product_breakdowns SET 
                    status = 'resolved',
                    work_done = ?,
                    spare_parts_used = ?,
                    resolution_notes = ?,
                    resolved_at = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['work_done'],
                $_POST['spare_parts_used'],
                $solution,
                $id
            ]);
            
            // Update item status
            $breakdown = $pdo->query("SELECT item_id FROM product_breakdowns WHERE id = $id")->fetch();
            if ($breakdown && $breakdown['item_id']) {
                $pdo->prepare("UPDATE product_items SET working_status = 'working', status = 'deployed' WHERE id = ?")
                    ->execute([$breakdown['item_id']]);
            }
            
            $message = 'Breakdown resolved successfully!';
            $messageType = 'success';
        }
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get breakdown details
$stmt = $pdo->prepare("
    SELECT pb.*, 
           pi.item_code, pi.serial_number, pi.location,
           p.name as item_name, 
           pb2.name as brand_name,
           d.name as item_department,
           u.full_name as assigned_name, u.email as assigned_email
    FROM product_breakdowns pb
    LEFT JOIN product_items pi ON pb.item_id = pi.id
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN product_brands pb2 ON COALESCE(pi.brand_id, p.brand_id) = pb2.id
    LEFT JOIN departments d ON pi.department_id = d.id
    LEFT JOIN users u ON pb.assigned_to = u.id
    WHERE pb.id = ?
");
$stmt->execute([$id]);
$breakdown = $stmt->fetch();

if (!$breakdown) {
    header('Location: index.php');
    exit;
}

// Get engineers/technicians for assignment
$engineers = $pdo->query("
    SELECT id, full_name, email 
    FROM users 
    WHERE deleted_at IS NULL 
    AND is_active = 1 
    ORDER BY full_name
")->fetchAll();

// Status color mapping
$statusColors = [
    'submitted' => 'warning',
    'in_progress' => 'info',
    'resolved' => 'success',
    'cancelled' => 'secondary'
];

// Priority color mapping
$priorityColors = [
    'critical' => 'danger',
    'high' => 'warning',
    'medium' => 'info',
    'low' => 'secondary'
];
?>

<style>
    .detail-card { background: white; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 1.5rem; }
    .detail-card .card-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 12px 12px 0 0; padding: 1rem 1.5rem; }
    .detail-row { padding: 0.75rem 0; border-bottom: 1px solid #f0f0f0; }
    .detail-row:last-child { border-bottom: none; }
    .detail-label { font-weight: 600; color: #666; }
    .status-timeline { position: relative; padding-left: 30px; }
    .status-timeline::before { content: ''; position: absolute; left: 10px; top: 0; bottom: 0; width: 2px; background: #e9ecef; }
    .timeline-item { position: relative; padding-bottom: 1.5rem; }
    .timeline-item::before { content: ''; position: absolute; left: -25px; top: 5px; width: 12px; height: 12px; border-radius: 50%; background: #667eea; border: 2px solid white; box-shadow: 0 0 0 2px #667eea; }
    .timeline-item.active::before { background: #28a745; box-shadow: 0 0 0 2px #28a745; }
    .timeline-item.pending::before { background: #ffc107; box-shadow: 0 0 0 2px #ffc107; }
    .action-section { background: #f8f9fa; border-radius: 10px; padding: 1.5rem; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1">
            <i class="fas fa-exclamation-triangle me-2 text-warning"></i>
            Breakdown Call #<?= htmlspecialchars($breakdown['call_number']) ?>
        </h3>
        <p class="text-muted mb-0">
            Reported <?= date('M d, Y \a\t h:i A', strtotime($breakdown['reported_at'])) ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to List
        </a>
        <?php if ($breakdown['item_id']): ?>
        <a href="../items/view.php?id=<?= $breakdown['item_id'] ?>" class="btn btn-outline-primary">
            <i class="fas fa-eye me-2"></i>View Asset
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <!-- Left Column - Details -->
    <div class="col-lg-8">
        <!-- Status & Priority -->
        <div class="detail-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Breakdown Information</h5>
                <div>
                    <span class="badge bg-<?= $priorityColors[$breakdown['priority']] ?? 'secondary' ?> me-2">
                        <?= ucfirst($breakdown['priority']) ?> Priority
                    </span>
                    <span class="badge bg-<?= $statusColors[$breakdown['status']] ?? 'secondary' ?>">
                        <?= ucfirst(str_replace('_', ' ', $breakdown['status'])) ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Call Number</div>
                            <div><?= htmlspecialchars($breakdown['call_number']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Asset Code</div>
                            <div><?= htmlspecialchars($breakdown['item_code'] ?? $breakdown['asset_tag'] ?? '-') ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Asset Name</div>
                            <div><?= htmlspecialchars($breakdown['item_name'] ?? $breakdown['asset_name'] ?? '-') ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Brand</div>
                            <div><?= htmlspecialchars($breakdown['brand_name'] ?? '-') ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Serial Number</div>
                            <div><?= htmlspecialchars($breakdown['serial_number'] ?? '-') ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Department</div>
                            <div><?= htmlspecialchars($breakdown['item_department'] ?? $breakdown['department'] ?? '-') ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Location</div>
                            <div><?= htmlspecialchars($breakdown['location'] ?? '-') ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Reported At</div>
                            <div><?= date('M d, Y h:i A', strtotime($breakdown['reported_at'])) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Problem Description -->
        <div class="detail-card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-clipboard me-2"></i>Problem Description</h5>
            </div>
            <div class="card-body">
                <p class="mb-0"><?= nl2br(htmlspecialchars($breakdown['problem_description'])) ?></p>
            </div>
        </div>

        <!-- Reporter Information -->
        <div class="detail-card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user me-2"></i>Reporter Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="detail-row">
                            <div class="detail-label">Name</div>
                            <div><?= htmlspecialchars($breakdown['reporter_name']) ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="detail-row">
                            <div class="detail-label">Email</div>
                            <div><a href="mailto:<?= htmlspecialchars($breakdown['reporter_email']) ?>"><?= htmlspecialchars($breakdown['reporter_email']) ?></a></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="detail-row">
                            <div class="detail-label">Department</div>
                            <div><?= htmlspecialchars($breakdown['department'] ?? '-') ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Diagnosis & Work Done -->
        <?php if ($breakdown['status'] !== 'submitted'): ?>
        <div class="detail-card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-tools me-2"></i>Diagnosis & Work Details</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Problem Type</div>
                            <div><?= htmlspecialchars($breakdown['problem_type'] ?? 'Not specified') ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Initial Diagnosis</div>
                            <div><?= nl2br(htmlspecialchars($breakdown['initial_diagnosis'] ?? 'Not specified')) ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-row">
                            <div class="detail-label">Work Done</div>
                            <div><?= nl2br(htmlspecialchars($breakdown['work_done'] ?? 'Not specified')) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Spare Parts Used</div>
                            <div><?= nl2br(htmlspecialchars($breakdown['spare_parts_used'] ?? 'None')) ?></div>
                        </div>
                    </div>
                </div>
                <?php if ($breakdown['spare_parts_required']): ?>
                <div class="detail-row">
                    <div class="detail-label">Spare Parts Required</div>
                    <div class="text-warning"><?= nl2br(htmlspecialchars($breakdown['spare_parts_required'])) ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Resolution Notes -->
        <?php if ($breakdown['resolution_notes']): ?>
        <div class="detail-card">
            <div class="card-header bg-success">
                <h5 class="mb-0"><i class="fas fa-check-circle me-2"></i>Resolution Notes</h5>
            </div>
            <div class="card-body">
                <pre class="mb-0" style="white-space: pre-wrap; font-family: inherit;"><?= htmlspecialchars($breakdown['resolution_notes']) ?></pre>
                <?php if ($breakdown['resolved_at']): ?>
                <div class="text-muted mt-2">
                    <small>Resolved at: <?= date('M d, Y h:i A', strtotime($breakdown['resolved_at'])) ?></small>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Right Column - Actions -->
    <div class="col-lg-4">
        <!-- Assignment -->
        <div class="detail-card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user-cog me-2"></i>Assignment</h5>
            </div>
            <div class="card-body">
                <?php if ($breakdown['assigned_to']): ?>
                <div class="d-flex align-items-center mb-3">
                    <div class="avatar avatar-lg bg-primary text-white rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <?= strtoupper(substr($breakdown['assigned_name'] ?? 'U', 0, 1)) ?>
                    </div>
                    <div>
                        <div class="fw-bold"><?= htmlspecialchars($breakdown['assigned_name'] ?? 'Unknown') ?></div>
                        <small class="text-muted"><?= htmlspecialchars($breakdown['assigned_email'] ?? '') ?></small>
                    </div>
                </div>
                <?php else: ?>
                <p class="text-muted mb-3">Not assigned yet</p>
                <?php endif; ?>

                <?php if ($breakdown['status'] !== 'resolved' && $breakdown['status'] !== 'cancelled'): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="assign">
                    <div class="mb-3">
                        <select name="assigned_to" class="form-select" required>
                            <option value="">Select Engineer...</option>
                            <?php foreach ($engineers as $eng): ?>
                            <option value="<?= $eng['id'] ?>" <?= $breakdown['assigned_to'] == $eng['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($eng['full_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fas fa-user-plus me-2"></i><?= $breakdown['assigned_to'] ? 'Reassign' : 'Assign' ?>
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <?php if ($breakdown['status'] !== 'resolved' && $breakdown['status'] !== 'cancelled'): ?>
        <div class="detail-card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <form method="POST" class="mb-3">
                    <input type="hidden" name="action" value="update_status">
                    <div class="d-flex gap-2">
                        <select name="new_status" class="form-select form-select-sm" required>
                            <option value="">Change Status...</option>
                            <option value="submitted">Submitted</option>
                            <option value="in_progress">In Progress</option>
                            <option value="cancelled">Cancel</option>
                        </select>
                        <button type="submit" class="btn btn-outline-primary btn-sm">Update</button>
                    </div>
                </form>
                
                <button type="button" class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#resolveModal">
                    <i class="fas fa-check-circle me-2"></i>Mark as Resolved
                </button>
            </div>
        </div>

        <!-- Update Work Details -->
        <div class="detail-card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-wrench me-2"></i>Update Work Details</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_work">
                    
                    <div class="mb-3">
                        <label class="form-label">Problem Type</label>
                        <select name="problem_type" class="form-select form-select-sm">
                            <option value="">Select...</option>
                            <option value="Hardware" <?= ($breakdown['problem_type'] ?? '') === 'Hardware' ? 'selected' : '' ?>>Hardware</option>
                            <option value="Software" <?= ($breakdown['problem_type'] ?? '') === 'Software' ? 'selected' : '' ?>>Software</option>
                            <option value="Electrical" <?= ($breakdown['problem_type'] ?? '') === 'Electrical' ? 'selected' : '' ?>>Electrical</option>
                            <option value="Mechanical" <?= ($breakdown['problem_type'] ?? '') === 'Mechanical' ? 'selected' : '' ?>>Mechanical</option>
                            <option value="Calibration" <?= ($breakdown['problem_type'] ?? '') === 'Calibration' ? 'selected' : '' ?>>Calibration</option>
                            <option value="Other" <?= ($breakdown['problem_type'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Work Done</label>
                        <textarea name="work_done" class="form-control form-control-sm" rows="2"><?= htmlspecialchars($breakdown['work_done'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Spare Parts Used</label>
                        <textarea name="spare_parts_used" class="form-control form-control-sm" rows="2"><?= htmlspecialchars($breakdown['spare_parts_used'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Spare Parts Required</label>
                        <textarea name="spare_parts_required" class="form-control form-control-sm" rows="2"><?= htmlspecialchars($breakdown['spare_parts_required'] ?? '') ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fas fa-save me-2"></i>Save Work Details
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Timeline -->
        <div class="detail-card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Timeline</h5>
            </div>
            <div class="card-body">
                <div class="status-timeline">
                    <div class="timeline-item <?= $breakdown['status'] === 'submitted' ? 'active' : '' ?>">
                        <strong>Reported</strong>
                        <div class="text-muted small"><?= date('M d, Y h:i A', strtotime($breakdown['reported_at'])) ?></div>
                    </div>
                    
                    <?php if ($breakdown['assigned_to']): ?>
                    <div class="timeline-item <?= $breakdown['status'] === 'in_progress' ? 'active' : '' ?>">
                        <strong>Assigned</strong>
                        <div class="text-muted small">To: <?= htmlspecialchars($breakdown['assigned_name'] ?? 'Unknown') ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($breakdown['status'] === 'resolved'): ?>
                    <div class="timeline-item active">
                        <strong>Resolved</strong>
                        <div class="text-muted small"><?= $breakdown['resolved_at'] ? date('M d, Y h:i A', strtotime($breakdown['resolved_at'])) : 'N/A' ?></div>
                    </div>
                    <?php elseif ($breakdown['status'] === 'cancelled'): ?>
                    <div class="timeline-item">
                        <strong>Cancelled</strong>
                        <div class="text-muted small"><?= date('M d, Y h:i A', strtotime($breakdown['updated_at'])) ?></div>
                    </div>
                    <?php else: ?>
                    <div class="timeline-item pending">
                        <strong>Pending Resolution</strong>
                        <div class="text-muted small">Awaiting completion</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Resolve Modal -->
<div class="modal fade" id="resolveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="resolve">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-check-circle me-2 text-success"></i>Resolve Breakdown</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Work Done <span class="text-danger">*</span></label>
                        <textarea name="work_done" class="form-control" rows="3" required><?= htmlspecialchars($breakdown['work_done'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Spare Parts Used</label>
                        <textarea name="spare_parts_used" class="form-control" rows="2"><?= htmlspecialchars($breakdown['spare_parts_used'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Resolution Notes</label>
                        <textarea name="resolution_notes" class="form-control" rows="3" placeholder="Additional notes about the resolution..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-2"></i>Mark as Resolved
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
