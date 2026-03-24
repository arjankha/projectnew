<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Check permission for department management
checkPagePermission('admin.access');

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_department':
                    $is_clinical = isset($_POST['is_clinical']) ? 1 : 0;
                    $is_ward = isset($_POST['is_ward']) ? 1 : 0;
                    $stmt = $pdo->prepare("
                        INSERT INTO departments (name, short_name, email, parent_id, type, is_clinical, is_ward, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())
                    ");
                    $stmt->execute([
                        $_POST['name'], 
                        $_POST['short_name'],
                        $_POST['email'] ?: null, 
                        $_POST['parent_id'] ?: null, 
                        $_POST['type'],
                        $is_clinical,
                        $is_ward
                    ]);
                    $_SESSION['success_message'] = ucfirst($_POST['type']) . " added successfully!";
                    break;
                
                case 'update_department':
                    $is_clinical = isset($_POST['is_clinical']) ? 1 : 0;
                    $is_ward = isset($_POST['is_ward']) ? 1 : 0;
                    $stmt = $pdo->prepare("
                        UPDATE departments 
                        SET name = ?, short_name = ?, email = ?, parent_id = ?, type = ?, is_clinical = ?, is_ward = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $_POST['name'], 
                        $_POST['short_name'],
                        $_POST['email'] ?: null, 
                        $_POST['parent_id'] ?: null, 
                        $_POST['type'], 
                        $is_clinical,
                        $is_ward,
                        $_POST['department_id']
                    ]);
                    $_SESSION['success_message'] = "Department updated successfully!";
                    break;
                
                case 'delete_department':
                    $stmt = $pdo->prepare("UPDATE departments SET deleted_at = NOW() WHERE id = ?");
                    $stmt->execute([$_POST['department_id']]);
                    $_SESSION['success_message'] = "Department deleted successfully!";
                    break;
                
                case 'update_appointment_notes':
                    $appointment_notes = $_POST['appointment_notes'] ?? null;
                    $stmt = $pdo->prepare(
                        "UPDATE departments SET appointment_notes = ?, updated_at = NOW() WHERE id = ?"
                    );
                    $stmt->execute([$appointment_notes, $_POST['department_id']]);
                    $_SESSION['success_message'] = "Appointment notes updated successfully!";
                    break;
            }
        }
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header('Location: index.php');
        exit;
    }
}

// Fetch all departments and sub departments in one query
$allItems = [];
try {
    $pdo = getDatabaseConnection();
    
    // Get all departments and sub departments with parent department info
    $stmt = $pdo->query("
        SELECT 
            d.id,
            d.name,
            d.short_name,
            d.email,
            d.type,
            d.is_clinical,
            d.is_ward,
            d.parent_id,
            d.status,
            d.created_at,
            d.appointment_notes,
            parent.name as parent_name,
            (SELECT COUNT(*) FROM departments r WHERE r.parent_id = d.id AND r.deleted_at IS NULL) as subdept_count
        FROM departments d
        LEFT JOIN departments parent ON d.parent_id = parent.id
        WHERE d.deleted_at IS NULL
        ORDER BY d.type DESC, COALESCE(parent.name, d.name), d.name
    ");
    $allItems = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
}
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-building me-2 text-primary"></i>Department Management
        </h3>
        <h6 class="op-7 mb-2">Manage hospital departments and sub departments</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
            <i class="fa fa-plus me-2"></i>Add Department
        </button>
    </div>
</div>

<!-- Unified Departments and Rooms Table -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h4 class="card-title mb-0">Departments & Sub Departments</h4>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <select class="form-select form-select-sm" id="filterType" style="width: 140px;">
                            <option value="">All Types</option>
                            <option value="Department">Departments</option>
                            <option value="Sub Dept">Sub Depts</option>
                        </select>
                        <select class="form-select form-select-sm" id="filterClinical" style="width: 130px;">
                            <option value="">Clinical/Non</option>
                            <option value="Clinical">Clinical</option>
                            <option value="Non-Clinical">Non-Clinical</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="itemsTable">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Name</th>
                                <th>Short Name</th>
                                <th>Email</th>
                                <th>Parent</th>
                                <th>Clinical</th>
                                <th>Ward</th>
                                <th>Sub Depts</th>
                                <th class="no-export">Notes</th>
                                <th class="no-export">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allItems as $item): ?>
                            <tr>
                                <td>
                                    <?php if ($item['type'] === 'department'): ?>
                                        <span class="badge bg-primary">Department</span>
                                    <?php else: ?>
                                        <span class="badge bg-info">Sub Dept</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['type'] === 'room'): ?>
                                        <span class="text-muted me-1">└</span>
                                    <?php endif; ?>
                                    <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                </td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($item['short_name']); ?></span></td>
                                <td>
                                    <?php if (!empty($item['email'])): ?>
                                        <a href="mailto:<?php echo htmlspecialchars($item['email']); ?>" class="text-decoration-none">
                                            <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($item['email']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['type'] === 'room' && $item['parent_name']): ?>
                                        <?php echo htmlspecialchars($item['parent_name']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['type'] === 'department'): ?>
                                        <?php if ($item['is_clinical']): ?>
                                            <span class="badge bg-success">Clinical</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Non-Clinical</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['type'] === 'department'): ?>
                                        <?php if ($item['is_ward']): ?>
                                            <span class="badge bg-info">Ward</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Non-Ward</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['type'] === 'department'): ?>
                                        <span class="badge bg-info"><?php echo $item['subdept_count']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['type'] === 'department' && !empty($item['appointment_notes'])): ?>
                                        <button class="btn btn-sm btn-outline-info" onclick="viewNotes('<?php echo htmlspecialchars($item['name']); ?>', '<?php echo htmlspecialchars(addslashes($item['appointment_notes'])); ?>')" data-bs-toggle="modal" data-bs-target="#viewNotesModal" title="View Notes">
                                            <i class="fas fa-sticky-note"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['type'] === 'department'): ?>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-primary" onclick="editDepartment(<?php echo htmlspecialchars(json_encode($item)); ?>)" data-bs-toggle="modal" data-bs-target="#editDepartmentModal" title="Edit">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <button class="btn btn-warning" onclick="manageNotes(<?php echo htmlspecialchars(json_encode($item)); ?>)" data-bs-toggle="modal" data-bs-target="#manageNotesModal" title="Notes">
                                                <i class="fas fa-sticky-note"></i>
                                            </button>
                                            <button class="btn btn-danger btn-delete" data-id="<?php echo $item['id']; ?>" data-name="<?php echo htmlspecialchars($item['name']); ?>" data-type="department" title="Delete">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-primary" onclick="editSubDept(<?php echo htmlspecialchars(json_encode($item)); ?>)" data-bs-toggle="modal" data-bs-target="#editSubDeptModal" title="Edit">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <button class="btn btn-danger btn-delete" data-id="<?php echo $item['id']; ?>" data-name="<?php echo htmlspecialchars($item['name']); ?>" data-type="sub department" title="Delete">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </div>
                                    <?php endif; ?>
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

<!-- Add Department Modal -->
<div class="modal fade" id="addDepartmentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add Department</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="addDepartmentForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_department">
                    <input type="hidden" name="type" id="add_dept_type" value="department">
                    
                    <div class="mb-3">
                        <label class="form-label">Department Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required placeholder="Enter department name">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Short Name/Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="short_name" required placeholder="e.g., OPD, ICU">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Department Email</label>
                        <input type="email" class="form-control" name="email" placeholder="e.g., dept@hospital.com">
                        <small class="form-text text-muted">Optional - Email for this department</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Parent Department</label>
                        <select class="form-select" name="parent_id" id="add_parent_id">
                            <option value="">-- None (Main Department) --</option>
                            <?php foreach ($allItems as $item): ?>
                                <?php if ($item['type'] === 'department'): ?>
                                    <option value="<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['name']); ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Select a parent to create a sub department</small>
                    </div>
                    
                    <div id="mainDeptOptions">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" name="is_clinical" id="is_clinical" value="1">
                                    <label class="form-check-label" for="is_clinical">
                                        <i class="fas fa-stethoscope me-1 text-success"></i>Clinical
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" name="is_ward" id="is_ward" value="1">
                                    <label class="form-check-label" for="is_ward">
                                        <i class="fas fa-bed me-1 text-info"></i>Ward
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Add Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Department Modal -->
<div class="modal fade" id="editDepartmentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Department</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editDepartmentForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_department">
                    <input type="hidden" name="type" value="department">
                    <input type="hidden" name="department_id" id="edit_department_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Department Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="edit_department_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Short Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="short_name" id="edit_department_short_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Department Email</label>
                        <input type="email" class="form-control" name="email" id="edit_department_email" placeholder="e.g., dept@hospital.com">
                        <small class="form-text text-muted">Optional - Email for this department</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_clinical" id="edit_is_clinical" value="1">
                                <label class="form-check-label" for="edit_is_clinical">
                                    <i class="fas fa-stethoscope me-1 text-success"></i>Clinical
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_ward" id="edit_is_ward" value="1">
                                <label class="form-check-label" for="edit_is_ward">
                                    <i class="fas fa-bed me-1 text-info"></i>Ward
                                </label>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="parent_id" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Sub Department Modal -->
<div class="modal fade" id="editSubDeptModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Sub Department</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editSubDeptForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_department">
                    <input type="hidden" name="type" value="room">
                    <input type="hidden" name="department_id" id="edit_subdept_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Sub Department Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="edit_subdept_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Short Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="short_name" id="edit_subdept_short_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" id="edit_subdept_email" placeholder="e.g., subdept@hospital.com">
                        <small class="form-text text-muted">Optional - Email for this sub department</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Parent Department <span class="text-danger">*</span></label>
                        <select class="form-select" name="parent_id" id="edit_subdept_parent_id" required>
                            <option value="">Select Parent Department</option>
                            <?php foreach ($allItems as $item): ?>
                                <?php if ($item['type'] === 'department'): ?>
                                    <option value="<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['name']); ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden delete form -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete_department">
    <input type="hidden" name="department_id" id="delete_department_id">
</form>

<!-- Select2 Modal Fix CSS -->
<style>
/* Fix Select2 dropdown z-index inside Bootstrap 5 modals */
.select2-container--open {
    z-index: 1060 !important;
}
/* Ensure search field is visible and clickable */
.select2-container--bootstrap-5 .select2-dropdown .select2-search .select2-search__field {
    padding: 0.375rem 0.75rem !important;
    border: 1px solid #ced4da !important;
}
</style>

<script>
// Wait for jQuery to be loaded (footer.php loads it)
document.addEventListener('DOMContentLoaded', function() {
    // Check if jQuery is available, if not wait for it
    function initWhenReady() {
        if (typeof jQuery === 'undefined') {
            setTimeout(initWhenReady, 50);
            return;
        }
        
        // Now jQuery is ready
        $(document).ready(function() {
            // Show toast notifications for success/error messages
            <?php if ($success_message): ?>
            $.notify({
                icon: 'fas fa-check-circle',
                message: '<?php echo addslashes($success_message); ?>'
            }, {
                type: 'success',
                placement: { from: 'top', align: 'right' },
                delay: 4000,
                timer: 1000,
                animate: { enter: 'animated fadeInRight', exit: 'animated fadeOutRight' }
            });
            <?php endif; ?>
    
    <?php if ($error_message): ?>
    $.notify({
        icon: 'fas fa-exclamation-circle',
        message: '<?php echo addslashes($error_message); ?>'
    }, {
        type: 'danger',
        placement: { from: 'top', align: 'right' },
        delay: 5000,
        timer: 1000,
        animate: { enter: 'animated fadeInRight', exit: 'animated fadeOutRight' }
    });
    <?php endif; ?>

    // Initialize DataTable
    var table = $('#itemsTable').DataTable({
        pageLength: <?php echo (int)getSetting('records_per_page', 25); ?>,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [[0, 'asc'], [1, 'asc']],
        columnDefs: [
            { targets: [8, 9], orderable: false } // Notes and Actions columns
        ],
        language: {
            search: "",
            searchPlaceholder: "Search...",
            lengthMenu: "_MENU_ per page"
        }
    });

    // Custom column filtering
    $('#filterType').on('change', function() {
        var val = $(this).val();
        table.column(0).search(val).draw();
    });

    $('#filterClinical').on('change', function() {
        var val = $(this).val();
        table.column(4).search(val).draw();
    });

    // Fix: Bootstrap 5 modal focus trap blocks Select2 search input
    // This allows typing in Select2 search when inside a modal
    $(document).on('select2:open', function() {
        setTimeout(function() {
            var searchField = document.querySelector('.select2-container--open .select2-search__field');
            if (searchField) {
                searchField.focus();
            }
        }, 0);
    });

    // Initialize Select2 for Add Department Modal
    $('#addDepartmentModal').on('shown.bs.modal', function() {
        var $modal = $(this);
        // Remove tabindex to prevent Bootstrap focus trap
        $modal.removeAttr('tabindex');
        
        // Destroy if already initialized
        if ($('#add_parent_id').hasClass('select2-hidden-accessible')) {
            $('#add_parent_id').select2('destroy');
        }
        $('#add_parent_id').select2({
            theme: 'bootstrap-5',
            placeholder: 'Select parent department...',
            allowClear: true,
            dropdownParent: $modal.find('.modal-body'),
            width: '100%'
        });
    });
    
    // Initialize Select2 for Edit Sub Dept Modal
    $('#editSubDeptModal').on('shown.bs.modal', function() {
        var $modal = $(this);
        // Remove tabindex to prevent Bootstrap focus trap
        $modal.removeAttr('tabindex');
        
        // Destroy if already initialized
        if ($('#edit_subdept_parent_id').hasClass('select2-hidden-accessible')) {
            $('#edit_subdept_parent_id').select2('destroy');
        }
        $('#edit_subdept_parent_id').select2({
            theme: 'bootstrap-5',
            placeholder: 'Select parent department...',
            allowClear: true,
            dropdownParent: $modal.find('.modal-body'),
            width: '100%'
        });
    });
    
    // Handle parent selection change for toggling dept type
    $('#add_parent_id').on('change', function() {
        toggleDeptType(this);
    });

    // Reset form when modal opens
    $('#addDepartmentModal').on('show.bs.modal', function() {
        $('#addDepartmentForm')[0].reset();
        $('#add_parent_id').val('').trigger('change');
        document.getElementById('add_dept_type').value = 'department';
        document.getElementById('mainDeptOptions').style.display = 'block';
    });

    // Delete button handler with SweetAlert (using SweetAlert 1 syntax)
    $(document).on('click', '.btn-delete', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var name = $(this).data('name');
        var type = $(this).data('type');
        
        swal({
            title: 'Are you sure?',
            text: 'You are about to delete ' + type + ' "' + name + '". This cannot be undone!',
            icon: 'warning',
            buttons: {
                cancel: {
                    text: 'Cancel',
                    value: null,
                    visible: true,
                    className: 'btn btn-secondary'
                },
                confirm: {
                    text: 'Yes, delete it!',
                    value: true,
                    visible: true,
                    className: 'btn btn-danger'
                }
            },
            dangerMode: true
        }).then(function(willDelete) {
            if (willDelete) {
                document.getElementById('delete_department_id').value = id;
                document.getElementById('deleteForm').submit();
            }
        });
    });
        }); // End $(document).ready
    } // End initWhenReady
    initWhenReady();
}); // End DOMContentLoaded

// Toggle department type based on parent selection
function toggleDeptType(select) {
    if (typeof jQuery === 'undefined') return;
    var hasParent = $(select).val() !== '';
    var typeField = document.getElementById('add_dept_type');
    var mainDeptOptions = document.getElementById('mainDeptOptions');
    
    if (hasParent) {
        typeField.value = 'room';
        mainDeptOptions.style.display = 'none';
    } else {
        typeField.value = 'department';
        mainDeptOptions.style.display = 'block';
    }
}

function editDepartment(department) {
    document.getElementById('edit_department_id').value = department.id;
    document.getElementById('edit_department_name').value = department.name;
    document.getElementById('edit_department_short_name').value = department.short_name;
    document.getElementById('edit_department_email').value = department.email || '';
    document.getElementById('edit_is_clinical').checked = department.is_clinical == '1';
    document.getElementById('edit_is_ward').checked = department.is_ward == '1';
}

function manageNotes(department) {
    document.getElementById('notes_department_id').value = department.id;
    document.getElementById('notes_department_title').textContent = department.name;
    document.getElementById('manage_appointment_notes').value = department.appointment_notes || '';
    // Trigger preview update
    var previewDiv = document.getElementById('notes_preview');
    if (previewDiv) {
        var text = department.appointment_notes || '';
        previewDiv.innerHTML = text ? text.replace(/\n/g, '<br>') : '<em class="text-muted">Start typing to see preview...</em>';
    }
}

function editSubDept(subDept) {
    document.getElementById('edit_subdept_id').value = subDept.id;
    document.getElementById('edit_subdept_name').value = subDept.name;
    document.getElementById('edit_subdept_short_name').value = subDept.short_name;
    document.getElementById('edit_subdept_email').value = subDept.email || '';
    document.getElementById('edit_subdept_parent_id').value = subDept.parent_id || '';
}

function viewNotes(departmentName, notes) {
    document.getElementById('notes_department_name').textContent = departmentName;
    document.getElementById('notes_content').textContent = notes || 'No appointment notes available.';
}

// Live preview for appointment notes
document.addEventListener('DOMContentLoaded', function() {
    const notesTextarea = document.getElementById('manage_appointment_notes');
    const previewDiv = document.getElementById('notes_preview');
    
    if (notesTextarea && previewDiv) {
        notesTextarea.addEventListener('input', function() {
            const text = this.value.trim();
            if (text) {
                previewDiv.innerHTML = text.replace(/\n/g, '<br>');
            } else {
                previewDiv.innerHTML = '<em class="text-muted">Start typing to see preview...</em>';
            }
        });
    }
});
</script>

<!-- Manage Appointment Notes Modal -->
<div class="modal fade" id="manageNotesModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">
                    <i class="fas fa-sticky-note me-2"></i>Appointment Instructions - <span id="notes_department_title"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_appointment_notes">
                    <input type="hidden" name="department_id" id="notes_department_id">
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        These instructions will be displayed on appointment confirmation slips.
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-edit me-1"></i>Appointment Instructions</label>
                        <textarea class="form-control" name="appointment_notes" id="manage_appointment_notes" rows="6" 
                                  placeholder="Enter specific instructions for patients..."></textarea>
                    </div>
                    
                    <div class="card bg-light">
                        <div class="card-body py-2">
                            <h6 class="card-title mb-2"><i class="fas fa-eye me-1"></i>Preview:</h6>
                            <div id="notes_preview" style="white-space: pre-line; min-height: 40px; background: white; padding: 10px; border: 1px solid #dee2e6; border-radius: 4px;">
                                <em class="text-muted">Start typing to see preview...</em>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Instructions</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Appointment Notes Modal -->
<div class="modal fade" id="viewNotesModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-sticky-note me-2"></i><span id="notes_department_name"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <pre id="notes_content" style="white-space: pre-wrap; font-family: inherit; background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 0;"></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>