<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Check permission for this page
checkPagePermission('admin.access');

$pdo = getDatabaseConnection();

// Handle user actions
$message = '';
$messageType = '';

if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'deleted':
            $message = 'User deleted successfully!';
            $messageType = 'success';
            break;
        case 'added':
            $message = 'User added successfully!';
            $messageType = 'success';
            break;
        case 'updated':
            $message = 'User updated successfully!';
            $messageType = 'success';
            break;
        case 'error':
            $message = 'An error occurred. Please try again.';
            $messageType = 'danger';
            break;
    }
}

// Get all users with their roles and departments
try {
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.username,
            u.email,
            u.full_name,
            u.position,
            d.name as department_name,
            u.is_active,
            u.created_at,
            u.last_login,
            COALESCE(
                GROUP_CONCAT(DISTINCT r2.display_name SEPARATOR ', '),
                r1.display_name
            ) as roles,
            u.is_biomedical,
            u.is_it
        FROM users u
        LEFT JOIN departments d ON u.department_id = d.id
        LEFT JOIN roles r1 ON u.role_id = r1.id
        LEFT JOIN user_roles ur ON u.id = ur.user_id
        LEFT JOIN roles r2 ON ur.role_id = r2.id
        GROUP BY u.id, u.username, u.email, u.full_name, u.position, d.name, u.is_active, u.created_at, u.last_login, r1.display_name, u.is_biomedical, u.is_it
        ORDER BY u.created_at DESC
    ");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $users = [];
    $message = 'Error fetching users: ' . $e->getMessage();
    $messageType = 'danger';
}

// Get roles for the add user modal
try {
    $stmt = $pdo->prepare("SELECT id, name, display_name FROM roles ORDER BY display_name");
    $stmt->execute();
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $roles = [];
}

// Get departments for the add user modal
try {
    $stmt = $pdo->prepare("SELECT id, name FROM departments WHERE type = 'department' ORDER BY name");
    $stmt->execute();
    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $departments = [];
}
?>

<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<style>
    .status-active {
        background: #28a745;
        color: white;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 12px;
    }
    .status-inactive {
        background: #dc3545;
        color: white;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 12px;
    }
    .btn-action {
        margin: 2px;
    }
    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        margin-right: 10px;
    }
    .form-group {
        margin-bottom: 1rem;
    }
    .form-group label {
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    .select2-container {
        width: 100% !important;
    }
    .select2-container--bootstrap-5 .select2-selection {
        min-height: 38px !important;
        padding: 4px 12px !important;
        font-size: 14px;
        border: 1px solid #ced4da !important;
        border-radius: 0.375rem !important;
    }
    .select2-dropdown {
        z-index: 9999 !important;
    }
</style>

<div class="page-header">
    <h3 class="fw-bold mb-3">User Management</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home">
            <a href="<?php echo url('index.php'); ?>">
                <i class="icon-home"></i>
            </a>
        </li>
        <li class="separator">
            <i class="icon-arrow-right"></i>
        </li>
        <li class="nav-item">
            <a href="#">Administration</a>
        </li>
        <li class="separator">
            <i class="icon-arrow-right"></i>
        </li>
        <li class="nav-item">
            <a href="#">User Management</a>
        </li>
    </ul>
</div>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">System Users</h4>
                                        <?php if (hasPermission('admin_users.create')): ?>
                                        <button class="btn btn-primary btn-round ms-auto" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                            <i class="fa fa-plus"></i>
                                            Add User
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="usersTable" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>User</th>
                                                    <th>Email</th>
                                                    <th>Position</th>
                                                    <th>Department</th>
                                                    <th>Biomedical</th>
                                                    <th>IT Staff</th>
                                                    <th>Roles</th>
                                                    <th>Status</th>
                                                    <th>Last Login</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($users as $user): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="user-avatar">
                                                                <?php echo strtoupper(substr($user['full_name'] ?: $user['username'], 0, 2)); ?>
                                                            </div>
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></strong>
                                                                <br><small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($user['position'] ?: 'Not specified'); ?></td>
                                                    <td><?php echo htmlspecialchars($user['department_name'] ?: 'Not assigned'); ?></td>
                                                    <td>
                                                        <?php if ($user['is_biomedical']): ?>
                                                            <span class="badge bg-success">Yes</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-light text-muted">No</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($user['is_it']): ?>
                                                            <span class="badge bg-info">Yes</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-light text-muted">No</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($user['roles']): ?>
                                                            <span class="badge bg-primary"><?php echo htmlspecialchars($user['roles']); ?></span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">No roles</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="status-<?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                                            <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($user['last_login']): ?>
                                                            <?php echo date('M j, Y g:i A', strtotime($user['last_login'])); ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">Never</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <?php if (hasPermission('admin_users.view')): ?>
                                                            
                                                            <?php endif; ?>
                                                            <?php if (hasPermission('admin_users.edit')): ?>
                                                            <a href="edit.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning btn-action" title="Edit User">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <?php endif; ?>
                                                            <?php if (hasPermission('admin_users.delete') && $user['id'] != $_SESSION['user_id']): ?>
                                                            <a href="delete.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger btn-action" 
                                                               onclick="return confirm('Are you sure you want to delete this user?')" title="Delete User">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                            <?php endif; ?>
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

    <!-- Add User Modal -->
    <?php if (hasPermission('admin_users.create')): ?>
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addUserForm" method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="username">Username <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="full_name">Full Name</label>
                                    <input type="text" class="form-control" id="full_name" name="full_name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="position">Position</label>
                                    <input type="text" class="form-control" id="position" name="position">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="department_id">Department</label>
                                    <select class="form-select" id="department_id" name="department_id">
                                        <option value="">Select Department</option>
                                        <?php foreach ($departments as $department): ?>
                                            <option value="<?php echo $department['id']; ?>">
                                                <?php echo htmlspecialchars($department['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="roles">Roles</label>
                                    <select class="form-select" id="roles" name="roles[]" multiple>
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?php echo $role['id']; ?>">
                                                <?php echo htmlspecialchars($role['display_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="password">Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="password" name="password" required minlength="6">
                                    <small class="text-muted">Minimum 6 characters</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="confirm_password">Confirm Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                                </div>
                            </div>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="is_active">
                                Active User
                            </label>
                        </div>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="is_biomedical" name="is_biomedical" value="1">
                            <label class="form-check-label" for="is_biomedical">
                                Biomedical Staff
                            </label>
                        </div>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="is_it" name="is_it" value="1">
                            <label class="form-check-label" for="is_it">
                                IT Staff
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#usersTable').DataTable({
                pageLength: 25,
                responsive: true,
                order: [[0, 'asc']],
                columnDefs: [
                    { orderable: false, targets: [7] } // Actions column
                ]
            });

            // Initialize Select2
            $('#roles').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Select roles...',
                allowClear: true,
                dropdownParent: $('#addUserModal')
            });

            $('#department_id').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Select department...',
                allowClear: true,
                dropdownParent: $('#addUserModal')
            });

            // Password confirmation validation
            $('#confirm_password').on('input', function() {
                const password = $('#password').val();
                const confirmPassword = $(this).val();
                
                if (password !== confirmPassword) {
                    this.setCustomValidity('Passwords do not match');
                } else {
                    this.setCustomValidity('');
                }
            });

            // Form validation
            $('form').on('submit', function(e) {
                const password = $('#password').val();
                const confirmPassword = $('#confirm_password').val();
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match');
                    return false;
                }
            });

            // Handle Add User Form Submission
            $('#addUserForm').on('submit', function(e) {
                e.preventDefault();
                
                const password = $('#password').val();
                const confirmPassword = $('#confirm_password').val();
                
                if (password !== confirmPassword) {
                    alert('Passwords do not match');
                    return false;
                }
                
                // Get form data
                const formData = new FormData(this);
                
                // Show loading state
                const submitBtn = $(this).find('button[type="submit"]');
                const originalText = submitBtn.html();
                submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Creating...').prop('disabled', true);
                
                // Submit via AJAX
                $.ajax({
                    url: 'actions/add_user.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Close modal
                            $('#addUserModal').modal('hide');
                            
                            // Show success message
                            $('body').prepend(`
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="fas fa-check-circle me-2"></i>
                                    ${response.message}
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            `);
                            
                            // Reload page to show new user
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            // Show error message
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        alert('An error occurred while creating the user. Please try again.');
                    },
                    complete: function() {
                        // Restore button state
                        submitBtn.html(originalText).prop('disabled', false);
                    }
                });
            });

            // Reset form when modal is closed
            $('#addUserModal').on('hidden.bs.modal', function() {
                $('#addUserForm')[0].reset();
                $('#roles').val(null).trigger('change');
                $('#department_id').val(null).trigger('change');
            });
        });
    </script>