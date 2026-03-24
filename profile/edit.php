<?php
session_start();
require_once '../config/config.php';

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['update_profile'])) {
            // Update personal information (only editable fields)
            $full_name = trim($_POST['full_name']);
            $email = trim($_POST['email']);
            $position = trim($_POST['position']);
            
            // Validate required fields
            if (empty($full_name) || empty($email)) {
                $error = 'Full name and email are required.';
            } else {
                // Check if email is already taken by another user
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $user_id]);
                if ($stmt->fetch()) {
                    $error = 'Email address is already in use by another user.';
                } else {
                    // Update user profile (only allowed fields)
                    $stmt = $pdo->prepare("
                        UPDATE users SET 
                            full_name = ?, 
                            email = ?, 
                            position = ?, 
                            updated_at = CURRENT_TIMESTAMP()
                        WHERE id = ?
                    ");
                    
                    if ($stmt->execute([$full_name, $email, $position, $user_id])) {
                        // Update session data
                        $_SESSION['full_name'] = $full_name;
                        $_SESSION['email'] = $email;
                        $message = 'Profile updated successfully!';
                    } else {
                        $error = 'Failed to update profile. Please try again.';
                    }
                }
            }
        } elseif (isset($_POST['change_password'])) {
            // Handle password change
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $error = 'All password fields are required.';
            } elseif ($new_password !== $confirm_password) {
                $error = 'New passwords do not match.';
            } elseif (strlen($new_password) < 6) {
                $error = 'New password must be at least 6 characters long.';
            } else {
                // Verify current password
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user_password = $stmt->fetch();
                
                if ($user_password && password_verify($current_password, $user_password['password'])) {
                    // Update password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP() WHERE id = ?");
                    
                    if ($stmt->execute([$hashed_password, $user_id])) {
                        $message = 'Password changed successfully!';
                    } else {
                        $error = 'Failed to change password. Please try again.';
                    }
                } else {
                    $error = 'Current password is incorrect.';
                }
            }
        }
    }
    
    // Fetch current user data with department info
    $stmt = $pdo->prepare("
        SELECT u.*, d.name as department_name 
        FROM users u 
        LEFT JOIN departments d ON u.department_id = d.id 
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: ' . url('auth/login.php'));
        exit;
    }
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Load everything automatically - CSS, JS, layout, authentication
include '../includes/initial.php';
?>

<!-- Profile Header -->
<div class="profile-header">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h2 class="mb-2">Edit Profile</h2>
            <p class="mb-0 opacity-75">Update your personal information and account settings</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?php echo url('index.php'); ?>" class="btn btn-light btn-round">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>
    </div>
</div>

<div class="row">
                        <!-- Profile Information -->
                        <div class="col-md-8">
                            <div class="card profile-card">
                                <div class="card-header">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-user me-2"></i>Personal Information
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <!-- Basic Information -->
                                        <div class="form-section">
                                            <h5 class="section-title">
                                                <i class="fas fa-id-card me-2"></i>Editable Information
                                            </h5>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" id="full_name" name="full_name" 
                                                               value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                                        <input type="email" class="form-control" id="email" name="email" 
                                                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="position" class="form-label">Position/Job Title</label>
                                                        <input type="text" class="form-control" id="position" name="position" 
                                                               value="<?php echo htmlspecialchars($user['position'] ?? ''); ?>" 
                                                               placeholder="Enter your position or job title">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Read-only Information -->
                                        <div class="form-section">
                                            <h5 class="section-title">
                                                <i class="fas fa-lock me-2"></i>System Information (Read-only)
                                            </h5>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="username" class="form-label">Username</label>
                                                        <input type="text" class="form-control" id="username" 
                                                               value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                                        <small class="text-muted">Username cannot be changed</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="department" class="form-label">Department</label>
                                                        <input type="text" class="form-control" id="department" 
                                                               value="<?php echo htmlspecialchars($user['department_name'] ?? 'No department assigned'); ?>" disabled>
                                                        <small class="text-muted">Department can only be changed by administrators</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="text-end">
                                            <button type="submit" name="update_profile" class="btn btn-update">
                                                <i class="fas fa-save me-2"></i>Update Profile
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Password Change Section -->
                            <div class="card profile-card">
                                <div class="card-header">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-lock me-2"></i>Change Password
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="password-section">
                                        <form method="POST" action="">
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="form-group">
                                                        <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                                                        <input type="password" class="form-control" id="new_password" name="new_password" 
                                                               minlength="6" required>
                                                        <small class="text-muted">Minimum 6 characters</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                               minlength="6" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <button type="submit" name="change_password" class="btn btn-warning">
                                                    <i class="fas fa-key me-2"></i>Change Password
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Profile Summary -->
                        <div class="col-md-4">
                            <div class="card profile-card">
                                <div class="card-body">
                                    <div class="avatar-section">
                                        <div class="avatar-img">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($user['full_name'] ?? 'No Name'); ?></h5>
                                        <p class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></p>
                                        <div class="mb-2">
                                            <span class="badge status-badge <?php echo $user['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                                <i class="fas fa-circle me-1"></i><?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card profile-card">
                                <div class="card-header">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-info-circle me-2"></i>Account Information
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="readonly-info">
                                        <div class="info-item">
                                            <div class="info-label">User ID</div>
                                            <div class="info-value"><?php echo $user['id']; ?></div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-label">Position</div>
                                            <div class="info-value">
                                                <?php if (!empty($user['position'])): ?>
                                                    <span class="badge badge-info"><?php echo htmlspecialchars($user['position']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">No position set</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-label">Department</div>
                                            <div class="info-value">
                                                <?php if ($user['department_name']): ?>
                                                    <span class="badge badge-success"><?php echo htmlspecialchars($user['department_name']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">No department assigned</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-label">Account Status</div>
                                            <div class="info-value">
                                                <span class="badge <?php echo $user['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-label">Account Created</div>
                                            <div class="info-value"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-label">Last Updated</div>
                                            <div class="info-value"><?php echo date('F j, Y g:i A', strtotime($user['updated_at'])); ?></div>
                                        </div>
                                        <?php if ($user['last_login']): ?>
                                        <div class="info-item">
                                            <div class="info-label">Last Login</div>
                                            <div class="info-value"><?php echo date('F j, Y g:i A', strtotime($user['last_login'])); ?></div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        System fields (username, department, status) can only be changed by administrators.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>