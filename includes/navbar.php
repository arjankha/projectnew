<?php
// Get user information from session or database
$current_user_id = $_SESSION['user_id'] ?? null;
$current_user_name = $_SESSION['full_name'] ?? 'User';
$current_user_email = $_SESSION['email'] ?? '';

// Get user role information
if ($current_user_id) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("
            SELECT u.*, d.name as department_name,
                   GROUP_CONCAT(r.display_name) as roles
            FROM users u 
            LEFT JOIN departments d ON u.department_id = d.id 
            LEFT JOIN user_roles ur ON u.id = ur.user_id
            LEFT JOIN roles r ON ur.role_id = r.id 
            WHERE u.id = ?
            GROUP BY u.id
        ");
        $stmt->execute([$current_user_id]);
        $user_info = $stmt->fetch();
        
        if ($user_info) {
            $current_user_name = $user_info['full_name'] ?? $current_user_name;
            $current_user_role = $user_info['roles'] ?? 'User';
            $current_user_position = $user_info['position'] ?? '';
        }
        
        // Get breakdown notifications
        $breakdown_stmt = $pdo->prepare("
            SELECT COUNT(*) as breakdown_count
            FROM medical_equipment 
            WHERE status = 'broken' OR status = 'maintenance'
        ");
        $breakdown_stmt->execute();
        $breakdown_data = $breakdown_stmt->fetch();
        $breakdown_count = $breakdown_data['breakdown_count'] ?? 0;
        
        // Get recent breakdowns for notifications
        $recent_breakdowns_stmt = $pdo->prepare("
            SELECT e.*, m.model, m.brand 
            FROM medical_equipment e
            LEFT JOIN medical_equipment_models m ON e.model_id = m.id
            WHERE e.status IN ('broken', 'maintenance')
            ORDER BY e.updated_at DESC
            LIMIT 5
        ");
        $recent_breakdowns_stmt->execute();
        $recent_breakdowns = $recent_breakdowns_stmt->fetchAll();
        
    } catch (Exception $e) {
        $current_user_role = 'User';
        $breakdown_count = 0;
        $recent_breakdowns = [];
    }
}

// Get user initials for avatar
if (!function_exists('getUserInitials')) {
    function getUserInitials($name) {
        $words = explode(' ', trim($name));
        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        } else {
            return strtoupper(substr($name, 0, 2));
        }
    }
}

// Calculate total notifications
$total_notifications = $breakdown_count + 2; // +2 for other system notifications
?>

<div class="main-header">
    <div class="main-header-logo">
        <!-- Logo Header -->
        <div class="logo-header" data-background-color="dark">
            <a href="<?php echo url('admin/dashboard.php'); ?>" class="logo">
                <img src="<?php echo asset('img/mymediq/mymediqwhite.png'); ?>" alt="MyMediQ HMIS" class="navbar-brand" height="25" style="max-width: 120px;" />
            </a>
            <div class="nav-toggle">
                <button class="btn btn-toggle toggle-sidebar" style="padding: 12px 18px; font-size: 20px; min-width: 50px; min-height: 45px; border-radius: 6px; background-color: red !important; color: white !important;">
                    <i class="fas fa-chevron-double-left"></i>
                </button>
                <button class="btn btn-toggle sidenav-toggler" style="padding: 10px 15px; font-size: 16px; min-width: 45px; min-height: 40px;">
                    <i class="fas fa-chevron-left"></i>
                </button>
            </div>
            <button class="topbar-toggler more">
                <i class="gg-more-vertical-alt"></i>
            </button>
        </div>
        <!-- End Logo Header -->
    </div>

    <!-- Navbar Header -->
    <nav class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
        <div class="container-fluid">
            <nav class="navbar navbar-header-left navbar-expand-lg navbar-form nav-search p-0 d-none d-lg-flex">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <button type="submit" class="btn btn-search pe-1">
                            <i class="fa fa-search search-icon"></i>
                        </button>
                    </div>
                    <input type="text" placeholder="Search patients, appointments..." class="form-control" />
                </div>
            </nav>

            <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                <li class="nav-item topbar-icon dropdown hidden-caret d-flex d-lg-none">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false">
                        <i class="fa fa-search"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-search animated fadeIn">
                        <form class="navbar-left navbar-form nav-search">
                            <div class="input-group">
                                <input type="text" placeholder="Search ..." class="form-control" />
                            </div>
                        </form>
                    </ul>
                </li>

                <!-- Notifications Dropdown -->
                <li class="nav-item topbar-icon dropdown hidden-caret">
                    <a class="nav-link dropdown-toggle" href="#" id="notifDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="cursor: pointer;">
                        <i class="fa fa-bell"></i>
                        <?php if ($total_notifications > 0): ?>
                        <span class="notification"><?php echo $total_notifications; ?></span>
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu notif-box animated fadeIn" aria-labelledby="notifDropdown">
                        <li>
                            <div class="dropdown-title">
                                <?php if ($total_notifications > 0): ?>
                                    You have <?php echo $total_notifications; ?> new notifications
                                <?php else: ?>
                                    No new notifications
                                <?php endif; ?>
                            </div>
                        </li>
                        <li>
                            <div class="notif-scroll scrollbar-outer">
                                <div class="notif-center">
                                    <?php if (!empty($recent_breakdowns)): ?>
                                        <?php foreach ($recent_breakdowns as $breakdown): ?>
                                        <a href="<?php echo url('breakdown.php?equipment_id=' . $breakdown['id']); ?>">
                                            <div class="notif-icon notif-danger">
                                                <i class="fa fa-exclamation-triangle"></i>
                                            </div>
                                            <div class="notif-content">
                                                <span class="block">
                                                    Equipment Breakdown: <?php echo htmlspecialchars($breakdown['brand'] . ' ' . $breakdown['model']); ?>
                                                </span>
                                                <span class="subject">Status: <?php echo ucfirst($breakdown['status']); ?></span>
                                                <span class="time"><?php echo date('M j, g:i A', strtotime($breakdown['updated_at'])); ?></span>
                                            </div>
                                        </a>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    
                                    <a href="#">
                                        <div class="notif-icon notif-primary">
                                            <i class="fa fa-user-plus"></i>
                                        </div>
                                        <div class="notif-content">
                                            <span class="block">New patient registered</span>
                                            <span class="time">5 minutes ago</span>
                                        </div>
                                    </a>
                                    <a href="#">
                                        <div class="notif-icon notif-success">
                                            <i class="fa fa-calendar-check"></i>
                                        </div>
                                        <div class="notif-content">
                                            <span class="block">Appointment confirmed</span>
                                            <span class="time">12 minutes ago</span>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </li>
                        <li>
                            <a class="see-all" href="<?php echo url('breakdown.php'); ?>">See all notifications<i class="fa fa-angle-right"></i></a>
                        </li>
                    </ul>
                </li>

                <!-- Quick Actions -->
                <li class="nav-item topbar-icon dropdown hidden-caret">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" aria-expanded="false" style="cursor: pointer;">
                        <i class="fas fa-layer-group"></i>
                    </a>
                    <div class="dropdown-menu quick-actions animated fadeIn">
                        <div class="quick-actions-header">
                            <span class="title mb-1">Quick Actions</span>
                            <span class="subtitle op-7">Shortcuts</span>
                        </div>
                        <div class="quick-actions-scroll scrollbar-outer">
                            <div class="quick-actions-items">
                                <div class="row m-0">
                                    <a class="col-6 col-md-4 p-0" href="<?php echo url('appointments/create.php'); ?>">
                                        <div class="quick-actions-item">
                                            <div class="avatar-item bg-danger rounded-circle">
                                                <i class="far fa-calendar-plus"></i>
                                            </div>
                                            <span class="text">New Appointment</span>
                                        </div>
                                    </a>
                                    <a class="col-6 col-md-4 p-0" href="<?php echo url('patients/create.php'); ?>">
                                        <div class="quick-actions-item">
                                            <div class="avatar-item bg-warning rounded-circle">
                                                <i class="fas fa-user-plus"></i>
                                            </div>
                                            <span class="text">Add Patient</span>
                                        </div>
                                    </a>
                                    <a class="col-6 col-md-4 p-0" href="<?php echo url('medical_equipment/index.php'); ?>">
                                        <div class="quick-actions-item">
                                            <div class="avatar-item bg-success rounded-circle">
                                                <i class="fas fa-stethoscope"></i>
                                            </div>
                                            <span class="text">Equipment</span>
                                        </div>
                                    </a>
                                    <a class="col-6 col-md-4 p-0" href="<?php echo url('breakdown.php'); ?>">
                                        <div class="quick-actions-item">
                                            <div class="avatar-item bg-danger rounded-circle">
                                                <i class="fas fa-exclamation-triangle"></i>
                                            </div>
                                            <span class="text">Breakdowns</span>
                                        </div>
                                    </a>
                                    <a class="col-6 col-md-4 p-0" href="<?php echo url('billing/index.php'); ?>">
                                        <div class="quick-actions-item">
                                            <div class="avatar-item bg-primary rounded-circle">
                                                <i class="fas fa-file-invoice-dollar"></i>
                                            </div>
                                            <span class="text">Billing</span>
                                        </div>
                                    </a>
                                    <a class="col-6 col-md-4 p-0" href="<?php echo url('pharmacy/index.php'); ?>">
                                        <div class="quick-actions-item">
                                            <div class="avatar-item bg-info rounded-circle">
                                                <i class="fas fa-pills"></i>
                                            </div>
                                            <span class="text">Pharmacy</span>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>

                <!-- User Profile Dropdown -->
                <li class="nav-item topbar-user dropdown hidden-caret">
                    <a class="dropdown-toggle profile-pic" data-bs-toggle="dropdown" href="#" aria-expanded="false" style="cursor: pointer;">
                        <div class="avatar-sm">
                            <div class="avatar avatar-sm bg-primary rounded-circle d-flex align-items-center justify-content-center text-white fw-bold">
                                <?php echo getUserInitials($current_user_name); ?>
                            </div>
                        </div>
                        <span class="profile-username">
                            <span class="op-7">Hi,</span>
                            <span class="fw-bold"><?php echo htmlspecialchars(explode(' ', $current_user_name)[0]); ?></span>
                        </span>
                    </a>
                    <ul class="dropdown-menu dropdown-user animated fadeIn">
                        <div class="dropdown-user-scroll scrollbar-outer">
                            <li>
                                <div class="user-box">
                                    <div class="avatar-lg">
                                        <div class="avatar avatar-lg bg-primary rounded-circle d-flex align-items-center justify-content-center text-white fw-bold">
                                            <?php echo getUserInitials($current_user_name); ?>
                                        </div>
                                    </div>
                                    <div class="u-text">
                                        <h4><?php echo htmlspecialchars($current_user_name); ?></h4>
                                        <p class="text-muted"><?php echo htmlspecialchars($current_user_role ?? 'User'); ?></p>
                                        <?php if (!empty($current_user_position)): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($current_user_position); ?></small>
                                        <?php endif; ?>
                                        <a href="<?php echo url('profile/edit.php'); ?>" class="btn btn-xs btn-secondary btn-sm">View Profile</a>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="<?php echo url('profile/edit.php'); ?>">
                                    <i class="fas fa-user me-2"></i> My Profile
                                </a>
                                <a class="dropdown-item" href="<?php echo url('profile/edit.php'); ?>">
                                    <i class="fas fa-key me-2"></i> Change Password
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="<?php echo url('help/index.php'); ?>">
                                    <i class="fas fa-question-circle me-2"></i> Help & Support
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-danger" href="<?php echo url('auth/logout.php'); ?>" onclick="return confirm('Are you sure you want to logout?')">
                                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                                </a>
                            </li>
                        </div>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>
    <!-- End Navbar -->
</div>