<?php
/**
 * SMS Templates Management
 * Create, edit, and manage SMS message templates
 */

// ===== AJAX HANDLERS (must be before any HTML output) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    session_start();
    require_once '../../config/config.php';
    
    header('Content-Type: application/json');
    
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    try {
        $action = $_POST['ajax_action'];
        
        if ($action === 'save_template') {
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $type = trim($_POST['type'] ?? 'notification');
            $message = trim($_POST['content'] ?? ''); // form field is 'content', db column is 'message'
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($name) || empty($message)) {
                echo json_encode(['success' => false, 'error' => 'Name and message required']);
                exit;
            }
            
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $name));
            
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE sms_templates SET name=?, slug=?, type=?, message=?, is_active=?, updated_at=NOW() WHERE id=?");
                $stmt->execute([$name, $slug, $type, $message, $isActive, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO sms_templates (name, slug, type, message, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$name, $slug, $type, $message, $isActive]);
                $id = $pdo->lastInsertId();
            }
            
            echo json_encode(['success' => true, 'id' => $id]);
            exit;
        }
        
        if ($action === 'toggle_status') {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE sms_templates SET is_active = NOT is_active, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        }
        
        if ($action === 'toggle_queue') {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE sms_templates SET use_queue = NOT use_queue, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            // Get updated value to return
            $stmt = $pdo->prepare("SELECT use_queue FROM sms_templates WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            echo json_encode(['success' => true, 'use_queue' => (bool)$row['use_queue']]);
            exit;
        }
        
        if ($action === 'delete_template') {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM sms_templates WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        }
        
        if ($action === 'get_template') {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT id, name, slug, message as content, type, is_active, created_at, updated_at FROM sms_templates WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'template' => $stmt->fetch(PDO::FETCH_ASSOC)]);
            exit;
        }
        
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Load initial.php for full page
include '../../includes/initial.php';
require_once '../../includes/sms_helper.php';

// Check permission
if (!hasPermission('sms.settings') && !hasPermission('admin.access') && !isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    include '../../403.php';
    exit;
}

$pdo = getDatabaseConnection();

// Fetch templates (alias message as content for backward compatibility)
$templates = $pdo->query("SELECT id, name, slug, message as content, type, is_active, use_queue, created_at, updated_at FROM sms_templates ORDER BY type, name")->fetchAll(PDO::FETCH_ASSOC);

$templateTypes = [
    'otp' => ['label' => 'OTP / Verification', 'icon' => 'key', 'color' => 'primary'],
    'appointment' => ['label' => 'Appointments', 'icon' => 'calendar-check', 'color' => 'success'],
    'billing' => ['label' => 'Billing / Payments', 'icon' => 'receipt', 'color' => 'info'],
    'notification' => ['label' => 'Notifications', 'icon' => 'bell', 'color' => 'warning'],
    'marketing' => ['label' => 'Marketing', 'icon' => 'bullhorn', 'color' => 'secondary'],
    'emergency' => ['label' => 'Emergency', 'icon' => 'exclamation-triangle', 'color' => 'danger']
];

$variables = [
    '{patient_name}' => 'Patient name',
    '{phone}' => 'Phone number',
    '{otp}' => 'OTP code',
    '{date}' => 'Date',
    '{time}' => 'Time',
    '{doctor}' => 'Doctor name',
    '{department}' => 'Department',
    '{amount}' => 'Amount',
    '{bill_no}' => 'Bill number',
    '{token}' => 'Token number',
    '{hospital}' => 'Hospital display name',
    '{hospital_short}' => 'Hospital short name',
    '{hospital_phone}' => 'Hospital phone',
    '{hospital_emergency_phone}' => 'Emergency phone',
    '{hospital_appointment_phone}' => 'Appointment phone'
];

// Stats
$activeCount = count(array_filter($templates, fn($t) => $t['is_active']));
$inactiveCount = count($templates) - $activeCount;
$typeCount = count(array_unique(array_column($templates, 'type')));
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">SMS Templates</h3>
        <h6 class="op-7 mb-2">Create and manage SMS message templates</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?php echo url('admin/sms-management/index.php'); ?>" class="btn btn-label-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back
        </a>
        <a href="<?php echo url('admin/sms-management/queue.php'); ?>" class="btn btn-info btn-round me-2">
            <i class="fa fa-list-alt me-2"></i>Queue
        </a>
        <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#templateModal" onclick="resetForm()">
            <i class="fa fa-plus me-2"></i>Add Template
        </button>
    </div>
</div>

<!-- Stats Row -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-file-alt"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Templates</p>
                            <h4 class="card-title"><?php echo count($templates); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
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
                            <h4 class="card-title"><?php echo $activeCount; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-pause-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Inactive</p>
                            <h4 class="card-title"><?php echo $inactiveCount; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-tags"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Categories</p>
                            <h4 class="card-title"><?php echo $typeCount; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Templates Table -->
<div class="card card-round">
    <div class="card-header">
        <div class="card-head-row">
            <div class="card-title">All Templates</div>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($templates)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-file-alt fa-3x mb-3 op-5"></i>
            <p class="mb-3">No templates yet</p>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#templateModal" onclick="resetForm()">
                <i class="fas fa-plus me-2"></i>Create First Template
            </button>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:25%">Name</th>
                        <th style="width:12%">Type</th>
                        <th style="width:28%">Content Preview</th>
                        <th style="width:12%">Send Mode</th>
                        <th style="width:10%">Status</th>
                        <th style="width:13%" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($templates as $tpl): 
                        $type = $templateTypes[$tpl['type']] ?? $templateTypes['notification'];
                    ?>
                    <tr id="row_<?php echo $tpl['id']; ?>">
                        <td>
                            <strong><?php echo htmlspecialchars($tpl['name']); ?></strong>
                            <br><code class="small text-muted"><?php echo htmlspecialchars($tpl['slug']); ?></code>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $type['color']; ?>">
                                <i class="fas fa-<?php echo $type['icon']; ?> me-1"></i><?php echo $type['label']; ?>
                            </span>
                        </td>
                        <td>
                            <span class="text-muted small"><?php $content = $tpl['content'] ?? ''; echo htmlspecialchars(substr($content, 0, 50)) . (strlen($content) > 50 ? '...' : ''); ?></span>
                        </td>
                        <td>
                            <div class="form-check form-switch">
                                <input class="form-check-input queue-toggle" type="checkbox" 
                                       data-id="<?php echo $tpl['id']; ?>" <?php echo ($tpl['use_queue'] ?? 1) ? 'checked' : ''; ?>
                                       title="<?php echo ($tpl['use_queue'] ?? 1) ? 'Using Queue' : 'Direct Send'; ?>">
                                <label class="form-check-label small <?php echo ($tpl['use_queue'] ?? 1) ? 'text-info' : 'text-success'; ?>">
                                    <?php echo ($tpl['use_queue'] ?? 1) ? 'Queue' : 'Direct'; ?>
                                </label>
                            </div>
                        </td>
                        <td>
                            <div class="form-check form-switch">
                                <input class="form-check-input status-toggle" type="checkbox" 
                                       data-id="<?php echo $tpl['id']; ?>" <?php echo $tpl['is_active'] ? 'checked' : ''; ?>>
                            </div>
                        </td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-link text-info" onclick="viewTemplate(<?php echo $tpl['id']; ?>)" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-link text-primary" onclick="editTemplate(<?php echo $tpl['id']; ?>)" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-link text-danger" onclick="deleteTemplate(<?php echo $tpl['id']; ?>, '<?php echo htmlspecialchars(addslashes($tpl['name'])); ?>')" title="Delete">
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

<!-- Template Modal -->
<div class="modal fade" id="templateModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle"><i class="fas fa-file-alt me-2"></i>Add Template</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="templateForm">
                <input type="hidden" name="id" id="templateId">
                <input type="hidden" name="ajax_action" value="save_template">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-bold">Template Name</label>
                            <input type="text" class="form-control" name="name" id="templateName" required placeholder="e.g., Appointment Confirmation">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Type</label>
                            <select class="form-select" name="type" id="templateType">
                                <?php foreach ($templateTypes as $key => $info): ?>
                                <option value="<?php echo $key; ?>"><?php echo $info['label']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Message Content</label>
                        <textarea class="form-control" name="content" id="templateContent" rows="4" required placeholder="Enter your SMS message..."></textarea>
                        <div class="d-flex justify-content-between mt-1">
                            <small class="text-muted">Use variables like {patient_name}, {otp}</small>
                            <small class="text-muted"><span id="charCount">0</span>/160 chars</small>
                        </div>
                    </div>
                    
                    <!-- Variables -->
                    <div class="bg-light p-3 rounded mb-3">
                        <label class="form-label fw-bold small mb-2">Click to insert variable:</label>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($variables as $var => $desc): ?>
                            <button type="button" class="btn btn-sm btn-secondary var-btn" data-var="<?php echo $var; ?>" title="<?php echo $desc; ?>">
                                <?php echo $var; ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" id="templateActive" checked>
                        <label class="form-check-label" for="templateActive">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveTemplateBtn">
                        <i class="fas fa-save me-2"></i>Save Template
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Template Modal -->
<div class="modal fade" id="viewTemplateModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title"><i class="fas fa-eye me-2 text-info"></i>View Template</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="form-label text-muted small mb-1">Template Name</label>
                        <h5 id="viewTemplateName" class="mb-0"></h5>
                    </div>
                    <div class="col-md-4 text-end">
                        <span id="viewTemplateType" class="badge"></span>
                        <span id="viewTemplateStatus" class="badge ms-1"></span>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small mb-1">Slug</label>
                    <code id="viewTemplateSlug" class="d-block"></code>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small mb-1">Message Content</label>
                    <div id="viewTemplateContent" class="bg-light p-3 rounded border" style="white-space: pre-wrap; font-family: monospace;"></div>
                </div>
                <div class="row text-muted small">
                    <div class="col-md-6">
                        <i class="fas fa-text-width me-1"></i>Characters: <span id="viewCharCount" class="fw-bold"></span>
                        <span id="viewSmsCount" class="ms-2"></span>
                    </div>
                    <div class="col-md-6 text-end">
                        <span id="viewCreatedAt"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="viewToEditBtn">
                    <i class="fas fa-edit me-2"></i>Edit Template
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Character counter
document.getElementById('templateContent').addEventListener('input', function() {
    document.getElementById('charCount').textContent = this.value.length;
});

// Variable insertion
document.querySelectorAll('.var-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const textarea = document.getElementById('templateContent');
        const pos = textarea.selectionStart;
        const text = this.dataset.var;
        textarea.value = textarea.value.slice(0, pos) + text + textarea.value.slice(pos);
        textarea.focus();
        textarea.selectionStart = textarea.selectionEnd = pos + text.length;
        document.getElementById('charCount').textContent = textarea.value.length;
    });
});

function resetForm() {
    document.getElementById('templateForm').reset();
    document.getElementById('templateId').value = '';
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-file-alt me-2"></i>Add Template';
    document.getElementById('charCount').textContent = '0';
}

// View template function
let currentViewId = null;
const templateTypes = {
    'notification': { label: 'Notification', color: 'primary', icon: 'bell' },
    'appointment': { label: 'Appointment', color: 'success', icon: 'calendar-check' },
    'billing': { label: 'Billing', color: 'warning', icon: 'file-invoice-dollar' },
    'emergency': { label: 'Emergency', color: 'danger', icon: 'exclamation-triangle' },
    'reminder': { label: 'Reminder', color: 'info', icon: 'clock' },
    'verification': { label: 'Verification', color: 'secondary', icon: 'shield-alt' },
    'promotional': { label: 'Promotional', color: 'purple', icon: 'bullhorn' }
};

async function viewTemplate(id) {
    currentViewId = id;
    const formData = new FormData();
    formData.append('ajax_action', 'get_template');
    formData.append('id', id);
    
    try {
        const response = await fetch('templates.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.success && result.template) {
            const t = result.template;
            const typeInfo = templateTypes[t.type] || templateTypes['notification'];
            const content = t.content || '';
            
            document.getElementById('viewTemplateName').textContent = t.name || '';
            document.getElementById('viewTemplateSlug').textContent = t.slug || '';
            document.getElementById('viewTemplateContent').textContent = content;
            document.getElementById('viewCharCount').textContent = content.length;
            
            // SMS count (160 chars = 1 SMS, 153 chars per segment after that)
            const len = content.length;
            const smsCount = len <= 160 ? 1 : Math.ceil(len / 153);
            document.getElementById('viewSmsCount').innerHTML = '(<span class="fw-bold">' + smsCount + '</span> SMS)';
            
            // Type badge
            document.getElementById('viewTemplateType').innerHTML = '<i class="fas fa-' + typeInfo.icon + ' me-1"></i>' + typeInfo.label;
            document.getElementById('viewTemplateType').className = 'badge bg-' + typeInfo.color;
            
            // Status badge
            if (t.is_active == 1) {
                document.getElementById('viewTemplateStatus').innerHTML = '<i class="fas fa-check me-1"></i>Active';
                document.getElementById('viewTemplateStatus').className = 'badge bg-success ms-1';
            } else {
                document.getElementById('viewTemplateStatus').innerHTML = '<i class="fas fa-pause me-1"></i>Inactive';
                document.getElementById('viewTemplateStatus').className = 'badge bg-secondary ms-1';
            }
            
            // Created date
            if (t.created_at) {
                const date = new Date(t.created_at);
                document.getElementById('viewCreatedAt').innerHTML = '<i class="fas fa-calendar-alt me-1"></i>Created: ' + date.toLocaleDateString();
            }
            
            new bootstrap.Modal(document.getElementById('viewTemplateModal')).show();
        } else {
            showNotification('error', result.error || 'Failed to load template');
        }
    } catch (err) {
        showNotification('error', 'Error: ' + err.message);
    }
}

// Edit from view modal
document.getElementById('viewToEditBtn').addEventListener('click', function() {
    bootstrap.Modal.getInstance(document.getElementById('viewTemplateModal')).hide();
    editTemplate(currentViewId);
});

async function editTemplate(id) {
    const formData = new FormData();
    formData.append('ajax_action', 'get_template');
    formData.append('id', id);
    
    try {
        const response = await fetch('templates.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.success && result.template) {
            const t = result.template;
            document.getElementById('templateId').value = t.id;
            document.getElementById('templateName').value = t.name;
            document.getElementById('templateType').value = t.type;
            document.getElementById('templateContent').value = t.content;
            document.getElementById('templateActive').checked = t.is_active == 1;
            document.getElementById('charCount').textContent = t.content.length;
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Template';
            new bootstrap.Modal(document.getElementById('templateModal')).show();
        }
    } catch (err) {
        showNotification('error', 'Failed to load template');
    }
}

document.getElementById('templateForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('saveTemplateBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
    
    try {
        const response = await fetch('templates.php', { method: 'POST', body: new FormData(this) });
        const result = await response.json();
        
        if (result.success) {
            showNotification('success', 'Template saved');
            location.reload();
        } else {
            showNotification('error', result.error || 'Failed to save');
        }
    } catch (err) {
        showNotification('error', 'Error: ' + err.message);
    }
    
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-save me-2"></i>Save Template';
});

// Toggle status
document.querySelectorAll('.status-toggle').forEach(toggle => {
    toggle.addEventListener('change', async function() {
        const formData = new FormData();
        formData.append('ajax_action', 'toggle_status');
        formData.append('id', this.dataset.id);
        
        try {
            await fetch('templates.php', { method: 'POST', body: formData });
        } catch (err) {
            showNotification('error', 'Error updating status');
        }
    });
});

// Toggle queue mode
document.querySelectorAll('.queue-toggle').forEach(toggle => {
    toggle.addEventListener('change', async function() {
        const formData = new FormData();
        formData.append('ajax_action', 'toggle_queue');
        formData.append('id', this.dataset.id);
        
        try {
            const response = await fetch('templates.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                const label = this.nextElementSibling;
                label.innerHTML = result.use_queue ? 
                    '<i class="fas fa-clock text-info"></i> Queue' : 
                    '<i class="fas fa-bolt text-warning"></i> Direct';
            }
        } catch (err) {
            showNotification('error', 'Error updating queue mode');
        }
    });
});

async function deleteTemplate(id, name) {
    if (!confirm('Delete template "' + name + '"?')) return;
    
    const formData = new FormData();
    formData.append('ajax_action', 'delete_template');
    formData.append('id', id);
    
    try {
        const response = await fetch('templates.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('row_' + id).remove();
            showNotification('success', 'Template deleted');
        }
    } catch (err) {
        showNotification('error', 'Error: ' + err.message);
    }
}

function showNotification(type, message) {
    if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else if (typeof $.notify !== 'undefined') {
        $.notify({ message: message }, { type: type === 'error' ? 'danger' : type });
    }
}
</script>
