<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

$errors = [];
$success = '';

// Handle service creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_service'])) {
    try {
        $name = trim($_POST['service_name']);
        $description = trim($_POST['service_description'] ?? '');
        $scroll_text = trim($_POST['scroll_text'] ?? '');
        $service_code = strtoupper(trim($_POST['service_code']));
        $service_group_id = !empty($_POST['service_group_id']) ? $_POST['service_group_id'] : null;
        $department_id = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
        $token_prefix = strtoupper(trim($_POST['token_prefix']));
        $estimated_time = !empty($_POST['estimated_time']) ? $_POST['estimated_time'] : 5;
        $max_tokens_per_day = !empty($_POST['max_tokens_per_day']) ? intval($_POST['max_tokens_per_day']) : null;
        $service_color = trim($_POST['service_color'] ?? '#1572e8');
        
        // Check for duplicates
        $check = $pdo->prepare("SELECT id FROM queue_services WHERE name = ? OR service_code = ?");
        $check->execute([$name, $service_code]);
        if ($check->fetch()) {
            $_SESSION['error'] = "Service name or code already exists! Please use different values.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO queue_services (name, description, scroll_text, service_code, service_group_id, department_id, token_prefix, estimated_time, max_tokens_per_day, service_color, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            if ($stmt->execute([$name, $description, $scroll_text, $service_code, $service_group_id, $department_id, $token_prefix, $estimated_time, $max_tokens_per_day, $service_color, $_SESSION['user_id']])) {
                $_SESSION['success'] = "Service '$name' added successfully!";
                header('Location: index.php');
                exit;
            } else {
                $_SESSION['error'] = "Failed to add service. Please try again.";
            }
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
}

// Handle service updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_service'])) {
    try {
        $id = $_POST['service_id'];
        $name = trim($_POST['service_name']);
        $description = trim($_POST['service_description'] ?? '');
        $scroll_text = trim($_POST['scroll_text'] ?? '');
        $service_code = strtoupper(trim($_POST['service_code']));
        $service_group_id = !empty($_POST['service_group_id']) ? $_POST['service_group_id'] : null;
        $department_id = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
        $token_prefix = strtoupper(trim($_POST['token_prefix']));
        $estimated_time = !empty($_POST['estimated_time']) ? $_POST['estimated_time'] : 5;
        $max_tokens_per_day = !empty($_POST['max_tokens_per_day']) ? intval($_POST['max_tokens_per_day']) : null;
        
        // Use text field value if provided, otherwise use color picker value
        $service_color = trim($_POST['service_color_text'] ?? $_POST['service_color'] ?? '#1572e8');
        if (!preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $service_color)) {
            $service_color = '#1572e8'; // Reset to default if invalid
        }
        
        // Check for duplicates (excluding current record)
        $check = $pdo->prepare("SELECT id FROM queue_services WHERE (name = ? OR service_code = ?) AND id != ?");
        $check->execute([$name, $service_code, $id]);
        if ($check->fetch()) {
            $_SESSION['error'] = "Service name or code already exists! Please use different values.";
        } else {
            $stmt = $pdo->prepare("UPDATE queue_services SET name = ?, description = ?, scroll_text = ?, service_code = ?, service_group_id = ?, department_id = ?, token_prefix = ?, estimated_time = ?, max_tokens_per_day = ?, service_color = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt->execute([$name, $description, $scroll_text, $service_code, $service_group_id, $department_id, $token_prefix, $estimated_time, $max_tokens_per_day, $service_color, $id])) {
                $_SESSION['success'] = "Service '$name' updated successfully!";
            } else {
                $_SESSION['error'] = "Failed to update service. Please try again.";
            }
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['service_id'])) {
    $service_id = $_POST['service_id'];
    $action = $_POST['action'];
    
    try {
        if ($action === 'toggle_status') {
            $current_status = $pdo->prepare("SELECT status FROM queue_services WHERE id = ?");
            $current_status->execute([$service_id]);
            $status = $current_status->fetchColumn();
            $new_status = ($status === 'active') ? 'inactive' : 'active';
            
            $stmt = $pdo->prepare("UPDATE queue_services SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $service_id]);
            
            echo json_encode(['success' => true, 'new_status' => $new_status]);
            exit;
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM queue_services WHERE id = ?");
            $stmt->execute([$service_id]);
            
            echo json_encode(['success' => true]);
            exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Fetch services with related data
$services_query = "
    SELECT qs.*, 
           sg.name as service_group_name,
           d.name as department_name
    FROM queue_services qs 
    LEFT JOIN service_groups sg ON qs.service_group_id = sg.id
    LEFT JOIN departments d ON qs.department_id = d.id
    ORDER BY qs.created_at DESC
";
$services = $pdo->query($services_query)->fetchAll();

// Fetch service groups for dropdowns
$service_groups = $pdo->query("SELECT * FROM service_groups ORDER BY name")->fetchAll();

// Fetch departments for dropdowns
$departments = $pdo->query("SELECT * FROM departments WHERE is_clinical = 1 ORDER BY name")->fetchAll();

// Statistics
$total_services = $pdo->query("SELECT COUNT(*) FROM queue_services")->fetchColumn();
$active_services = $pdo->query("SELECT COUNT(*) FROM queue_services WHERE status = 'active'")->fetchColumn();
$inactive_services = $pdo->query("SELECT COUNT(*) FROM queue_services WHERE status = 'inactive'")->fetchColumn();
$services_with_groups = $pdo->query("SELECT COUNT(*) FROM queue_services WHERE service_group_id IS NOT NULL")->fetchColumn();
?>

<style>
        .select2-container--default .select2-dropdown {
            z-index: 9999;
        }
        .select2-container .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
        
        /* Color input validation styles */
        .color-input-valid {
            border-color: #28a745 !important;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25) !important;
        }
        
        .color-input-invalid {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
        }
    </style>

<!-- Page Header -->
<div class="page-header">
    <h3 class="fw-bold mb-3">Service Management</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home">
            <a href="../../index.php">
                <i class="icon-home"></i>
            </a>
        </li>
        <li class="separator">
            <i class="icon-arrow-right"></i>
        </li>
        <li class="nav-item">
            <a href="../index.php">Queue Management</a>
        </li>
        <li class="separator">
            <i class="icon-arrow-right"></i>
        </li>
        <li class="nav-item">
            <a href="#">Services</a>
        </li>
    </ul>
</div>

<!-- Statistics Cards -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-list"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Total Services</p>
                                                <h4 class="card-title"><?php echo $total_services; ?></h4>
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
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Active Services</p>
                                                <h4 class="card-title"><?php echo $active_services; ?></h4>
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
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Inactive Services</p>
                                                <h4 class="card-title"><?php echo $inactive_services; ?></h4>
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
                                                <i class="fas fa-layer-group"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">With Groups</p>
                                                <h4 class="card-title"><?php echo $services_with_groups; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Services Table -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">Service Management</h4>
                                        <a href="add.php" class="btn btn-primary btn-round ml-auto">
                                            <i class="fa fa-plus"></i>
                                            Add Service
                                        </a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <?php if (isset($_SESSION['error'])): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <strong>Error!</strong> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($_SESSION['success'])): ?>
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <strong>Success!</strong> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <div class="table-responsive">
                                        <table id="add-row" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Color</th>
                                                    <th>Service Name</th>
                                                    <th>Code</th>
                                                    <th>Prefix</th>
                                                    <th>Group</th>
                                                    <th>Department</th>
                                                    <th>Est. Time</th>
                                                    <th>Status</th>
                                                    <th style="width: 10%">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($services as $service): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="service-color-box" style="background-color: <?php echo htmlspecialchars($service['service_color'] ?? '#1572e8'); ?>;"></div>
                                                        </td>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($service['name']); ?></strong>
                                                            <?php if (!empty($service['description'])): ?>
                                                                <br><small class="text-muted"><?php echo htmlspecialchars($service['description']); ?></small>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><span class="badge badge-secondary"><?php echo htmlspecialchars($service['service_code']); ?></span></td>
                                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($service['token_prefix']); ?></span></td>
                                                        <td><?php echo htmlspecialchars($service['service_group_name'] ?? 'N/A'); ?></td>
                                                        <td><?php echo htmlspecialchars($service['department_name'] ?? 'N/A'); ?></td>
                                                        <td><?php echo $service['estimated_time']; ?> min</td>
                                                        <td>
                                                            <span class="badge badge-<?php echo $service['status'] === 'active' ? 'success' : 'warning'; ?>">
                                                                <?php echo ucfirst($service['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="form-button-action">
                                                                <button type="button" data-toggle="tooltip" title="Edit Service" class="btn btn-link btn-primary btn-lg"
                                                                        onclick="editService(<?php echo $service['id']; ?>, '<?php echo addslashes($service['name']); ?>', '<?php echo addslashes($service['description'] ?? ''); ?>', '<?php echo addslashes($service['scroll_text'] ?? ''); ?>', '<?php echo addslashes($service['service_code']); ?>', <?php echo $service['service_group_id'] ?? 'null'; ?>, <?php echo $service['department_id'] ?? 'null'; ?>, '<?php echo addslashes($service['token_prefix']); ?>', <?php echo $service['estimated_time']; ?>, <?php echo $service['max_tokens_per_day'] ?? 'null'; ?>, '<?php echo addslashes($service['service_color'] ?? '#1572e8'); ?>')">
                                                                    <i class="fa fa-edit"></i>
                                                                </button>
                                                                <button type="button" data-toggle="tooltip" title="<?php echo $service['status'] === 'active' ? 'Deactivate' : 'Activate'; ?> Service" class="btn btn-link btn-<?php echo $service['status'] === 'active' ? 'warning' : 'success'; ?>" 
                                                                        onclick="toggleStatus(<?php echo $service['id']; ?>)">
                                                                    <i class="fa fa-<?php echo $service['status'] === 'active' ? 'ban' : 'check'; ?>"></i>
                                                                </button>
                                                                <button type="button" data-toggle="tooltip" title="Delete Service" class="btn btn-link btn-danger" 
                                                                        onclick="deleteService(<?php echo $service['id']; ?>, '<?php echo addslashes($service['name']); ?>')">
                                                                    <i class="fa fa-times"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- Edit Service Modal -->
<div class="modal fade" id="editServiceModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Service</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="update_service" value="1">
                    <input type="hidden" name="service_id" id="editServiceId">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="editServiceName">Service Name *</label>
                                <input type="text" class="form-control" id="editServiceName" name="service_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="editServiceCode">Service Code *</label>
                                <input type="text" class="form-control" id="editServiceCode" name="service_code" maxlength="10" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="editServiceDescription">Description</label>
                                <textarea class="form-control" id="editServiceDescription" name="service_description" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="editScrollText">Scroll Text</label>
                                <textarea class="form-control" id="editScrollText" name="scroll_text" rows="2" maxlength="500" placeholder="Custom scrolling text for this service display (leave empty for default)"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="editServiceGroupId">Service Group</label>
                                <select class="form-control select2-edit" id="editServiceGroupId" name="service_group_id">
                                    <option value="">Select Service Group</option>
                                    <?php foreach ($service_groups as $group): ?>
                                        <option value="<?php echo $group['id']; ?>"><?php echo htmlspecialchars($group['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="editDepartmentId">Department</label>
                                <select class="form-control select2-edit" id="editDepartmentId" name="department_id">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="editTokenPrefix">Token Prefix *</label>
                                <input type="text" class="form-control" id="editTokenPrefix" name="token_prefix" maxlength="5" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="editServiceColor">Service Color *</label>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="color" class="form-control form-control-color" id="editServiceColor" name="service_color" style="width: 50px; height: 38px;">
                                    <input type="text" class="form-control" id="editServiceColorText" name="service_color_text" placeholder="#1572e8" maxlength="7" style="font-family: monospace;">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="editEstimatedTime">Estimated Time (minutes) *</label>
                                <input type="number" class="form-control" id="editEstimatedTime" name="estimated_time" min="1" max="120" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="editMaxTokens">Max Tokens Per Day</label>
                                <input type="number" class="form-control" id="editMaxTokens" name="max_tokens_per_day" min="1">
                                <small class="form-text text-muted">Leave empty for unlimited</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Service</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Edit service function
function editService(id, name, description, scroll_text, service_code, service_group_id, department_id, token_prefix, estimated_time, max_tokens_per_day, service_color) {
    $('#editServiceId').val(id);
    $('#editServiceName').val(name);
    $('#editServiceDescription').val(description);
    $('#editScrollText').val(scroll_text);
    $('#editServiceCode').val(service_code);
    $('#editServiceGroupId').val(service_group_id);
    $('#editDepartmentId').val(department_id);
    $('#editTokenPrefix').val(token_prefix);
    $('#editEstimatedTime').val(estimated_time);
    $('#editMaxTokens').val(max_tokens_per_day);
    $('#editServiceColor').val(service_color || '#1572e8');
    $('#editServiceColorText').val(service_color || '#1572e8');
    
    $('#editServiceModal').modal('show');
}

// Color picker synchronization for edit modal
$(document).ready(function() {
    $('#editServiceColor').on('input', function() {
        $('#editServiceColorText').val(this.value);
    });
    
    $('#editServiceColorText').on('input', function() {
        // Remove any whitespace and ensure it starts with #
        let value = this.value.trim();
        if (value && !value.startsWith('#')) {
            value = '#' + value;
            this.value = value;
        }
        
        // Validate hex format and update color picker
        if (/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(value)) {
            $('#editServiceColor').val(value);
            $(this).removeClass('color-input-invalid').addClass('color-input-valid');
        } else if (value === '') {
            // If empty, reset to default
            this.value = '#1572e8';
            $('#editServiceColor').val('#1572e8');
            $(this).removeClass('color-input-invalid color-input-valid');
        } else {
            // Invalid format
            $(this).removeClass('color-input-valid').addClass('color-input-invalid');
        }
    });
    
    // Remove validation classes on focus
    $('#editServiceColorText').on('focus', function() {
        $(this).removeClass('color-input-invalid color-input-valid');
    });
});

// Toggle service status
function toggleStatus(serviceId) {
    if (confirm('Are you sure you want to change the service status?')) {
        $.post('index.php', {
            action: 'toggle_status',
            service_id: serviceId
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Unknown error'));
            }
        }, 'json');
    }
}

// Delete service
function deleteService(serviceId, serviceName) {
    if (confirm('Are you sure you want to delete "' + serviceName + '"? This action cannot be undone.')) {
        $.post('index.php', {
            action: 'delete',
            service_id: serviceId
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Error: ' + (response.error || 'Unknown error'));
            }
        }, 'json');
    }
}

// Bootstrap form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();
</script>

    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#add-row').DataTable({
                pageLength: 25,
                responsive: true,
                order: [[ 1, 'asc' ]] // Sort by service name
            });
            
            // Initialize Select2 for edit modal when modal is shown
            $('#editServiceModal').on('shown.bs.modal', function () {
                $('.select2-edit').select2({
                    theme: 'bootstrap4',
                    width: '100%',
                    dropdownParent: $('#editServiceModal'),
                    allowClear: true
                });
            });
            
            // Destroy Select2 when modal is hidden to prevent issues
            $('#editServiceModal').on('hidden.bs.modal', function () {
                $('.select2-edit').select2('destroy');
            });
        });
    </script>
