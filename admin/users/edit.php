<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Check permission for this page
checkPagePermission('admin.access');

$pdo = getDatabaseConnection();

// Get user ID from URL
$userId = $_GET['id'] ?? null;

if (!$userId || !is_numeric($userId)) {
    header('Location: index.php?action=error');
    exit;
}

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        if (empty($_POST['username'])) {
            throw new Exception('Username is required');
        }
        
        if (empty($_POST['email'])) {
            throw new Exception('Email is required');
        }
        
        // Check if username already exists for other users
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$_POST['username'], $userId]);
        if ($stmt->fetch()) {
            throw new Exception('Username already exists');
        }
        
        // Check if email already exists for other users
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$_POST['email'], $userId]);
        if ($stmt->fetch()) {
            throw new Exception('Email already exists');
        }
        
        // Prepare user data
        $userData = [
            'username' => $_POST['username'],
            'email' => $_POST['email'],
            'full_name' => $_POST['full_name'] ?? null,
            'position' => $_POST['position'] ?? null,
            'department_id' => !empty($_POST['department_id']) ? $_POST['department_id'] : null,
            'is_biomedical' => isset($_POST['is_biomedical']) ? 1 : 0,
            'is_it' => isset($_POST['is_it']) ? 1 : 0,
            'is_active' => $_POST['is_active'] ?? 1
        ];
        
        // Update user
        $stmt = $pdo->prepare("
            UPDATE users 
            SET username = ?, email = ?, full_name = ?, position = ?, department_id = ?, is_biomedical = ?, is_it = ?, is_active = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->execute([
            $userData['username'],
            $userData['email'],
            $userData['full_name'],
            $userData['position'],
            $userData['department_id'],
            $userData['is_biomedical'],
            $userData['is_it'],
            $userData['is_active'],
            $userId
        ]);
        
        // Update password if provided
        if (!empty($_POST['password'])) {
            $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);
        }
        
        // Update user roles
        // First, remove all existing roles
        $stmt = $pdo->prepare("DELETE FROM user_roles WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Then add selected roles
        if (!empty($_POST['roles']) && is_array($_POST['roles'])) {
            $stmt = $pdo->prepare("INSERT INTO user_roles (user_id, role_id, created_at) VALUES (?, ?, NOW())");
            foreach ($_POST['roles'] as $roleId) {
                $stmt->execute([$userId, $roleId]);
            }
        }
        
        $message = 'User updated successfully!';
        $messageType = 'success';
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get user data
try {
    $stmt = $pdo->prepare("
        SELECT 
            u.*,
            d.name as department_name
        FROM users u
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header('Location: index.php?action=error');
        exit;
    }
} catch (Exception $e) {
    header('Location: index.php?action=error');
    exit;
}

// Get user's current roles
try {
    $stmt = $pdo->prepare("SELECT role_id FROM user_roles WHERE user_id = ?");
    $stmt->execute([$userId]);
    $userRoles = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $userRoles = [];
}

// Get all roles
try {
    $stmt = $pdo->prepare("SELECT id, name, display_name FROM roles ORDER BY display_name");
    $stmt->execute();
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $roles = [];
}

// Get all departments
try {
    $stmt = $pdo->prepare("SELECT id, name FROM departments WHERE type = 'department' ORDER BY name");
    $stmt->execute();
    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $departments = [];
}
?>
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<style>
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #007bff;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 24px;
            margin: 0 auto 20px;
        }
        .role-checkbox {
            margin-bottom: 10px;
        }
        .role-checkbox label {
            font-weight: normal;
            margin-left: 8px;
        }
        /* Enhanced Select2 styling */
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
        .select2-container--bootstrap-5 .select2-selection--single {
            height: 38px !important;
        }
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            line-height: 28px !important;
            padding-left: 0 !important;
            color: #495057;
        }
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
            right: 8px !important;
        }
        .select2-dropdown {
            border: 1px solid #ced4da !important;
            border-radius: 0.375rem !important;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        .select2-search--dropdown .select2-search__field {
            border: 1px solid #ced4da !important;
            border-radius: 0.375rem !important;
            padding: 8px 12px !important;
            font-size: 14px;
        }
        .select2-results__option {
            padding: 8px 12px;
        }
        .select2-results__option--highlighted[aria-selected] {
            background-color: #0d6efd !important;
        }
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__placeholder {
            color: #6c757d;
        }
        .select2-container--open .select2-selection {
            border-color: #86b7fe !important;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25) !important;
        }
</style>

<div class="page-header">
                        <h3 class="fw-bold mb-3">Edit User</h3>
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
                                <a href="index.php">User Management</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Edit User</a>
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
                        <div class="col-md-4">
                            <!-- User Profile Card -->
                            <div class="card">
                                <div class="card-body text-center">
                                    <div class="user-avatar">
                                        <?php echo strtoupper(substr($user['full_name'] ?: $user['username'], 0, 2)); ?>
                                    </div>
                                    <h4><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></h4>
                                    <p class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></p>
                                    <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                                    
                                    <div class="row text-center">
                                        <div class="col-6">
                                            <div class="border-right">
                                                <h5><?php echo count($userRoles); ?></h5>
                                                <small class="text-muted">Roles</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <h5><?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?></h5>
                                            <small class="text-muted">Status</small>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-2"></i>
                                            Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                                        </small>
                                    </div>
                                    
                                    <?php if ($user['department_name']): ?>
                                    <div class="mt-2">
                                        <span class="badge bg-info">
                                            <i class="fas fa-building me-1"></i>
                                            <?php echo htmlspecialchars($user['department_name']); ?>
                                        </span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-8">
                            <!-- Edit User Form -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">
                                        <i class="fas fa-user-edit me-2"></i>User Information
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="username">Username *</label>
                                                    <input type="text" class="form-control" id="username" name="username" 
                                                           value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="email">Email *</label>
                                                    <input type="email" class="form-control" id="email" name="email" 
                                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="full_name">Full Name</label>
                                                    <input type="text" class="form-control" id="full_name" name="full_name" 
                                                           value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="position">Position</label>
                                                    <input type="text" class="form-control" id="position" name="position" 
                                                           value="<?php echo htmlspecialchars($user['position'] ?? ''); ?>"
                                                           placeholder="e.g., Doctor, Nurse, Administrator">
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="department_id">Department</label>
                                                    <select class="form-select" id="department_id" name="department_id">
                                                        <option value="">Select Department...</option>
                                                        <?php foreach ($departments as $department): ?>
                                                        <option value="<?php echo htmlspecialchars($department['id']); ?>"
                                                                <?php echo ($user['department_id'] == $department['id']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($department['name']); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="form-text text-muted">
                                                        <i class="fas fa-search me-1"></i>
                                                        Type to search departments
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="is_active">Status</label>
                                                    <select class="form-select" id="is_active" name="is_active">
                                                        <option value="1" <?php echo $user['is_active'] ? 'selected' : ''; ?>>Active</option>
                                                        <option value="0" <?php echo !$user['is_active'] ? 'selected' : ''; ?>>Inactive</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="password">New Password</label>
                                                    <input type="password" class="form-control" id="password" name="password" 
                                                           placeholder="Leave blank to keep current password">
                                                    <small class="form-text text-muted">Only fill this if you want to change the password</small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>User Roles</label>
                                            <div class="card">
                                                <div class="card-body">
                                                    <div class="row">
                                                        <?php foreach ($roles as $role): ?>
                                                        <div class="col-md-6">
                                                            <div class="form-check role-checkbox">
                                                                <input class="form-check-input" type="checkbox" 
                                                                       id="role_<?php echo $role['id']; ?>" 
                                                                       name="roles[]" 
                                                                       value="<?php echo $role['id']; ?>"
                                                                       <?php echo in_array($role['id'], $userRoles) ? 'checked' : ''; ?>>
                                                                <label class="form-check-label" for="role_<?php echo $role['id']; ?>">
                                                                    <strong><?php echo htmlspecialchars($role['display_name']); ?></strong>
                                                                    <br><small class="text-muted"><?php echo htmlspecialchars($role['name']); ?></small>
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" id="is_biomedical" name="is_biomedical" value="1" <?php echo $user['is_biomedical'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_biomedical">Biomedical Staff</label>
                                        </div>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="is_it" name="is_it" value="1" <?php echo $user['is_it'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_it">IT Staff</label>
                                        </div>
                                        <div class="form-group mt-4">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Update User
                                            </button>
                                            <a href="index.php" class="btn btn-secondary ms-2">
                                                <i class="fas fa-arrow-left me-2"></i>Back to Users
                                            </a>
                                            
                                            <?php if (hasPermission('admin_users.delete') && $user['id'] != $_SESSION['user_id']): ?>
                                            <button type="button" class="btn btn-danger ms-2" 
                                                    onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                                <i class="fas fa-trash me-2"></i>Delete User
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
<!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="fas fa-exclamation-triangle me-2 text-danger"></i>Confirm Delete
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete user <strong id="deleteUserName"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone and will remove all user data and permissions.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form id="deleteForm" method="POST" style="display: inline;">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-2"></i>Delete User
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
    $(document).ready(function() {
        // Initialize Select2 for department dropdown with full search capability
        $('#department_id').select2({
            theme: 'bootstrap-5',
            placeholder: {
                id: '', 
                text: 'Type to search departments...'
            },
            allowClear: true,
            width: '100%',
            minimumInputLength: 0,
            searchInputPlaceholder: 'Search departments...',
            language: {
                noResults: function() {
                    return "No departments found";
                },
                searching: function() {
                    return "Searching departments...";
                },
                inputTooShort: function() {
                    return "Type to search departments";
                }
            },
            escapeMarkup: function (markup) {
                return markup;
            },
            templateResult: function(option) {
                if (option.loading) {
                    return '<i class="fas fa-spinner fa-spin me-2"></i>Searching...';
                }
                if (!option.id) {
                    return option.text;
                }
                return $('<div class="d-flex align-items-center">' +
                    '<i class="fas fa-building me-2 text-primary"></i>' +
                    '<span>' + option.text + '</span>' +
                    '</div>');
            },
            templateSelection: function(option) {
                if (!option.id) {
                    return option.text;
                }
                return $('<span><i class="fas fa-building me-2 text-primary"></i>' + option.text + '</span>');
            }
        });

        // Auto-open search when clicking on Select2
        $('#department_id').on('select2:open', function (e) {
            setTimeout(function() {
                $('.select2-search__field').focus();
            }, 100);
        });

        // Initialize tooltips
        $('[data-bs-toggle="tooltip"]').tooltip();

        // Enhanced role checkbox styling
        $('.role-checkbox input[type="checkbox"]').change(function() {
            const label = $(this).closest('.role-checkbox');
            if ($(this).is(':checked')) {
                label.addClass('border border-primary rounded p-2 bg-light shadow-sm');
                label.find('strong').addClass('text-primary');
            } else {
                label.removeClass('border border-primary rounded p-2 bg-light shadow-sm');
                label.find('strong').removeClass('text-primary');
            }
        });

        // Initialize checked roles styling
        $('.role-checkbox input[type="checkbox"]:checked').each(function() {
            const label = $(this).closest('.role-checkbox');
            label.addClass('border border-primary rounded p-2 bg-light shadow-sm');
            label.find('strong').addClass('text-primary');
        });

        // Form validation
        $('form').on('submit', function(e) {
            const username = $('#username').val().trim();
            const email = $('#email').val().trim();
            
            if (!username) {
                e.preventDefault();
                alert('Username is required');
                $('#username').focus();
                return false;
            }
            
            if (!email) {
                e.preventDefault();
                alert('Email is required');
                $('#email').focus();
                return false;
            }
            
            // Show loading state
            const submitBtn = $(this).find('button[type="submit"]');
            const originalText = submitBtn.html();
            submitBtn.html('<i class="fas fa-spinner fa-spin me-2"></i>Updating...').prop('disabled', true);
            
            // Re-enable after a delay in case of form errors
            setTimeout(function() {
                submitBtn.html(originalText).prop('disabled', false);
            }, 5000);
        });
    });

    function deleteUser(userId, username) {
        $('#deleteUserName').text(username);
        $('#deleteForm').attr('action', 'actions/delete_user.php?id=' + userId);
        $('#deleteModal').modal('show');
    }
</script>