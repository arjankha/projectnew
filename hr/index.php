<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Get user info
$username = $_SESSION['username'] ?? 'Unknown';
$full_name = $_SESSION['full_name'] ?? 'Unknown User';
$position = $_SESSION['position'] ?? 'Staff';

try {
    $pdo = getDatabaseConnection();
    
    // Get comprehensive employee statistics
    $stats_sql = "
        SELECT 
            COUNT(*) as total_employees,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_employees,
            SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_employees,
            SUM(CASE WHEN status = 'terminated' THEN 1 ELSE 0 END) as terminated_employees,
            SUM(CASE WHEN status = 'on_leave' THEN 1 ELSE 0 END) as on_leave_employees,
            SUM(CASE WHEN user_id IS NOT NULL THEN 1 ELSE 0 END) as employees_with_accounts,
            SUM(CASE WHEN DATE(hire_date) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_hires_30_days,
            SUM(CASE WHEN gender = 'male' AND status = 'active' THEN 1 ELSE 0 END) as male_employees,
            SUM(CASE WHEN gender = 'female' AND status = 'active' THEN 1 ELSE 0 END) as female_employees,
            SUM(CASE WHEN employment_type = 'permanent' AND status = 'active' THEN 1 ELSE 0 END) as permanent_employees,
            SUM(CASE WHEN employment_type = 'contract' AND status = 'active' THEN 1 ELSE 0 END) as contract_employees,
            SUM(CASE WHEN employment_type = 'temporary' AND status = 'active' THEN 1 ELSE 0 END) as temporary_employees,
            SUM(CASE WHEN employment_status = 'probation' AND status = 'active' THEN 1 ELSE 0 END) as probation_employees,
            SUM(CASE WHEN employment_status = 'confirmed' AND status = 'active' THEN 1 ELSE 0 END) as confirmed_employees,
            SUM(CASE WHEN is_doctor = 1 AND status = 'active' THEN 1 ELSE 0 END) as doctor_count,
            COALESCE(AVG(CASE WHEN status = 'active' AND hire_date IS NOT NULL THEN TIMESTAMPDIFF(YEAR, hire_date, CURDATE()) END), 0) as avg_experience
        FROM employees
    ";
    $stmt = $pdo->query($stats_sql);
    $stats = $stmt->fetch();
    
    // Get vacancy statistics
    $vacancy_stats_sql = "
        SELECT 
            COUNT(*) as total_vacancies,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as open_vacancies,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as closed_vacancies,
            SUM(CASE WHEN priority = 'urgent' AND is_active = 1 THEN 1 ELSE 0 END) as urgent_vacancies,
            SUM(CASE WHEN priority = 'high' AND is_active = 1 THEN 1 ELSE 0 END) as high_priority_vacancies,
            SUM(CASE WHEN application_deadline < CURDATE() AND is_active = 1 THEN 1 ELSE 0 END) as expired_deadlines
        FROM vacancies
    ";
    $stmt = $pdo->query($vacancy_stats_sql);
    $vacancy_stats = $stmt->fetch();
    
    // Get job applications statistics
    $app_stats_sql = "
        SELECT 
            COUNT(*) as total_applications,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_applications,
            SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed_applications,
            SUM(CASE WHEN status = 'shortlisted' THEN 1 ELSE 0 END) as shortlisted_applications,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_applications,
            SUM(CASE WHEN status = 'hired' THEN 1 ELSE 0 END) as hired_applications,
            SUM(CASE WHEN DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as new_applications_7_days,
            SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_applications
        FROM job_applications
    ";
    $stmt = $pdo->query($app_stats_sql);
    $app_stats = $stmt->fetch();
    
    // Get recent applications
    $recent_apps_sql = "
        SELECT ja.*, v.title as vacancy_title, d.name as department_name
        FROM job_applications ja
        LEFT JOIN vacancies v ON ja.vacancy_id = v.id
        LEFT JOIN departments d ON v.department_id = d.id
        ORDER BY ja.created_at DESC
        LIMIT 5
    ";
    $stmt = $pdo->query($recent_apps_sql);
    $recent_applications = $stmt->fetchAll();
    
    // Get department wise employee count (only departments with employees)
    $dept_sql = "
        SELECT d.name as department_name, COUNT(e.id) as employee_count
        FROM departments d
        INNER JOIN employees e ON d.id = e.department_id AND e.status = 'active'
        GROUP BY d.id, d.name
        ORDER BY employee_count DESC
        LIMIT 8
    ";
    $stmt = $pdo->query($dept_sql);
    $dept_stats = $stmt->fetchAll();
    
    // Get recent hires (last 30 days)
    $recent_hires_sql = "
        SELECT e.id, e.first_name, e.last_name, e.hire_date, e.position, e.employment_type,
               e.profile_picture, d.name as department_name, r.display_name as role_name
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN roles r ON e.role_id = r.id
        WHERE DATE(e.hire_date) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ORDER BY e.hire_date DESC
        LIMIT 5
    ";
    $stmt = $pdo->query($recent_hires_sql);
    $recent_hires = $stmt->fetchAll();
    
    // Get employees with upcoming birthdays (next 30 days)
    $birthday_sql = "
        SELECT e.id, e.first_name, e.last_name, e.date_of_birth, e.profile_picture, 
               d.name as department_name,
               DATEDIFF(
                   DATE_ADD(
                       DATE(CONCAT(YEAR(CURDATE()), '-', MONTH(e.date_of_birth), '-', DAY(e.date_of_birth))),
                       INTERVAL IF(DATE(CONCAT(YEAR(CURDATE()), '-', MONTH(e.date_of_birth), '-', DAY(e.date_of_birth))) < CURDATE(), 1, 0) YEAR
                   ),
                   CURDATE()
               ) as days_until_birthday
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE e.status = 'active'
        HAVING days_until_birthday <= 30
        ORDER BY days_until_birthday ASC
        LIMIT 5
    ";
    $stmt = $pdo->query($birthday_sql);
    $upcoming_birthdays = $stmt->fetchAll();
    
    // Get active vacancies list
    $active_vacancies_sql = "
        SELECT v.*, d.name as department_name,
               (SELECT COUNT(*) FROM job_applications ja WHERE ja.vacancy_id = v.id) as application_count
        FROM vacancies v
        LEFT JOIN departments d ON v.department_id = d.id
        WHERE v.is_active = 1
        ORDER BY v.priority DESC, v.created_at DESC
        LIMIT 5
    ";
    $stmt = $pdo->query($active_vacancies_sql);
    $active_vacancies = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
    $stats = ['total_employees' => 0, 'active_employees' => 0, 'inactive_employees' => 0, 'terminated_employees' => 0, 
              'on_leave_employees' => 0, 'employees_with_accounts' => 0, 'new_hires_30_days' => 0,
              'male_employees' => 0, 'female_employees' => 0, 'permanent_employees' => 0, 'contract_employees' => 0,
              'temporary_employees' => 0, 'probation_employees' => 0, 'confirmed_employees' => 0, 'doctor_count' => 0, 'avg_experience' => 0];
    $vacancy_stats = ['total_vacancies' => 0, 'open_vacancies' => 0, 'closed_vacancies' => 0, 'urgent_vacancies' => 0, 
                      'high_priority_vacancies' => 0, 'expired_deadlines' => 0];
    $app_stats = ['total_applications' => 0, 'pending_applications' => 0, 'reviewed_applications' => 0, 
                  'shortlisted_applications' => 0, 'rejected_applications' => 0, 'hired_applications' => 0,
                  'new_applications_7_days' => 0, 'today_applications' => 0];
    $recent_applications = [];
    $dept_stats = [];
    $recent_hires = [];
    $upcoming_birthdays = [];
    $active_vacancies = [];
}
?>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong>Database Error:</strong> <?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">HR Dashboard</h3>
        <h6 class="op-7 mb-2">Human Resources Management Overview</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?php echo url('hr/vacancies.php'); ?>" class="btn btn-label-secondary btn-round me-2">
            <i class="fa fa-briefcase me-2"></i>Vacancies
        </a>
        <a href="<?php echo url('hr/applications.php'); ?>" class="btn btn-label-info btn-round me-2">
            <i class="fa fa-file-alt me-2"></i>Applications
            <?php if ($app_stats['pending_applications'] > 0): ?>
            <span class="badge bg-danger ms-1"><?php echo $app_stats['pending_applications']; ?></span>
            <?php endif; ?>
        </a>
        <a href="<?php echo url('hr/employees/index.php'); ?>" class="btn btn-primary btn-round me-2">
            <i class="fa fa-users me-2"></i>Employees
        </a>
        <a href="<?php echo url('hr/employees/add.php'); ?>" class="btn btn-success btn-round">
            <i class="fa fa-plus me-2"></i>Add Employee
        </a>
    </div>
</div>

<!-- Row 1: Employee Overview Stats -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Employees</p>
                            <h4 class="card-title"><?php echo $stats['total_employees']; ?></h4>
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
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Active</p>
                            <h4 class="card-title"><?php echo $stats['active_employees']; ?></h4>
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
                            <i class="fas fa-user-plus"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">New Hires (30d)</p>
                            <h4 class="card-title"><?php echo $stats['new_hires_30_days']; ?></h4>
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
                            <i class="fas fa-user-md"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Doctors</p>
                            <h4 class="card-title"><?php echo $stats['doctor_count']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Recruitment Stats -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-secondary bubble-shadow-small">
                            <i class="fas fa-briefcase"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Open Positions</p>
                            <h4 class="card-title"><?php echo $vacancy_stats['open_vacancies'] ?? 0; ?></h4>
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
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-fire"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Urgent Hiring</p>
                            <h4 class="card-title"><?php echo $vacancy_stats['urgent_vacancies'] ?? 0; ?></h4>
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
                            <i class="fas fa-file-alt"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Applications</p>
                            <h4 class="card-title"><?php echo $app_stats['total_applications'] ?? 0; ?></h4>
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
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Pending Review</p>
                            <h4 class="card-title"><?php echo $app_stats['pending_applications'] ?? 0; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Recent Hires, Recent Applications, Active Vacancies -->
<div class="row">
    <!-- Recent Hires -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-user-plus text-success me-2"></i>Recent Hires
                    </div>
                    <div class="card-tools">
                        <a href="<?php echo url('hr/employees/index.php'); ?>" class="btn btn-label-primary btn-sm btn-round">View All</a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recent_hires)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-user-plus fa-3x mb-3 opacity-50"></i>
                    <p class="mb-0">No recent hires in 30 days</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <tbody>
                            <?php foreach ($recent_hires as $hire): ?>
                            <tr>
                                <td style="width: 50px;">
                                    <div class="avatar avatar-sm">
                                        <?php if (!empty($hire['profile_picture'])): ?>
                                        <img src="<?php echo url($hire['profile_picture']); ?>" alt="" class="avatar-img rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                                        <?php else: ?>
                                        <span class="avatar-title rounded-circle bg-primary">
                                            <?php echo strtoupper(substr($hire['first_name'], 0, 1) . substr($hire['last_name'], 0, 1)); ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <a href="<?php echo url('hr/employees/view.php?id=' . $hire['id']); ?>" class="fw-bold text-dark">
                                        <?php echo htmlspecialchars($hire['first_name'] . ' ' . $hire['last_name']); ?>
                                    </a>
                                    <p class="text-muted mb-0 small"><?php echo htmlspecialchars($hire['department_name'] ?? 'No Dept'); ?></p>
                                </td>
                                <td class="text-end">
                                    <span class="badge badge-success"><?php echo date('M j', strtotime($hire['hire_date'])); ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Applications -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-file-alt text-info me-2"></i>Recent Applications
                    </div>
                    <div class="card-tools">
                        <a href="<?php echo url('hr/applications.php'); ?>" class="btn btn-label-info btn-sm btn-round">View All</a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recent_applications)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                    <p class="mb-0">No applications yet</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <tbody>
                            <?php foreach ($recent_applications as $app): ?>
                            <tr>
                                <td style="width: 50px;">
                                    <div class="avatar avatar-sm">
                                        <span class="avatar-title rounded-circle bg-info">
                                            <?php echo strtoupper(substr($app['full_name'], 0, 2)); ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-bold"><?php echo htmlspecialchars($app['full_name']); ?></span>
                                    <p class="text-muted mb-0 small"><?php echo htmlspecialchars($app['vacancy_title'] ?? 'Unknown'); ?></p>
                                </td>
                                <td class="text-end">
                                    <?php
                                    $status_class = match($app['status']) {
                                        'pending' => 'badge-warning',
                                        'reviewed' => 'badge-info',
                                        'shortlisted' => 'badge-success',
                                        'rejected' => 'badge-danger',
                                        'hired' => 'badge-primary',
                                        default => 'badge-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($app['status']); ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Active Vacancies -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-briefcase text-secondary me-2"></i>Active Vacancies
                    </div>
                    <div class="card-tools">
                        <a href="<?php echo url('hr/vacancies.php'); ?>" class="btn btn-label-secondary btn-sm btn-round">View All</a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($active_vacancies)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-briefcase fa-3x mb-3 opacity-50"></i>
                    <p class="mb-0">No active vacancies</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <tbody>
                            <?php foreach ($active_vacancies as $vacancy): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold"><?php echo htmlspecialchars($vacancy['title']); ?></span>
                                    <p class="text-muted mb-0 small"><?php echo htmlspecialchars($vacancy['department_name'] ?? 'No Dept'); ?></p>
                                </td>
                                <td class="text-center" style="width: 60px;">
                                    <span class="badge badge-info"><?php echo $vacancy['application_count']; ?> apps</span>
                                </td>
                                <td class="text-end" style="width: 70px;">
                                    <?php
                                    $priority_class = match($vacancy['priority']) {
                                        'urgent' => 'badge-danger',
                                        'high' => 'badge-warning',
                                        'normal' => 'badge-info',
                                        'low' => 'badge-secondary',
                                        default => 'badge-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $priority_class; ?>"><?php echo ucfirst($vacancy['priority']); ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Row 4: Department Distribution, Employee Breakdown, Upcoming Birthdays -->
<div class="row">
    <!-- Department Distribution -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-building text-primary me-2"></i>Department Distribution
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($dept_stats)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-building fa-3x mb-3 opacity-50"></i>
                    <p class="mb-0">No department data</p>
                </div>
                <?php else: ?>
                <?php foreach ($dept_stats as $dept): ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small"><?php echo htmlspecialchars($dept['department_name']); ?></span>
                        <span class="fw-bold small"><?php echo $dept['employee_count']; ?></span>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-primary" style="width: <?php echo $stats['active_employees'] > 0 ? ($dept['employee_count'] / $stats['active_employees']) * 100 : 0; ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Employee Breakdown -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-chart-pie text-secondary me-2"></i>Employee Breakdown
                </div>
            </div>
            <div class="card-body">
                <!-- Gender Distribution -->
                <h6 class="small text-muted text-uppercase mb-2">By Gender</h6>
                <div class="row text-center mb-3">
                    <div class="col-6">
                        <div class="d-flex align-items-center justify-content-center">
                            <i class="fas fa-male text-primary me-2"></i>
                            <div>
                                <h5 class="mb-0"><?php echo $stats['male_employees']; ?></h5>
                                <small class="text-muted">Male</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center justify-content-center">
                            <i class="fas fa-female text-danger me-2"></i>
                            <div>
                                <h5 class="mb-0"><?php echo $stats['female_employees']; ?></h5>
                                <small class="text-muted">Female</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="separator-dashed my-3"></div>
                
                <!-- Employment Type -->
                <h6 class="small text-muted text-uppercase mb-2">By Employment Type</h6>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge badge-primary"><?php echo $stats['permanent_employees']; ?> Permanent</span>
                    <span class="badge badge-info"><?php echo $stats['contract_employees']; ?> Contract</span>
                    <span class="badge badge-warning"><?php echo $stats['temporary_employees']; ?> Temporary</span>
                </div>
                
                <div class="separator-dashed my-3"></div>
                
                <!-- Employment Status -->
                <h6 class="small text-muted text-uppercase mb-2">By Status</h6>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge badge-secondary"><?php echo $stats['probation_employees']; ?> Probation</span>
                    <span class="badge badge-success"><?php echo $stats['confirmed_employees']; ?> Confirmed</span>
                    <span class="badge badge-warning"><?php echo $stats['on_leave_employees']; ?> On Leave</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Birthdays -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-birthday-cake text-danger me-2"></i>Upcoming Birthdays
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($upcoming_birthdays)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-birthday-cake fa-3x mb-3 opacity-50"></i>
                    <p class="mb-0">No birthdays in next 30 days</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <tbody>
                            <?php foreach ($upcoming_birthdays as $birthday): ?>
                            <tr>
                                <td style="width: 50px;">
                                    <div class="avatar avatar-sm">
                                        <?php if (!empty($birthday['profile_picture'])): ?>
                                        <img src="<?php echo url($birthday['profile_picture']); ?>" alt="" class="avatar-img rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                                        <?php else: ?>
                                        <span class="avatar-title rounded-circle bg-danger">
                                            <?php echo strtoupper(substr($birthday['first_name'], 0, 1) . substr($birthday['last_name'], 0, 1)); ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-bold"><?php echo htmlspecialchars($birthday['first_name'] . ' ' . $birthday['last_name']); ?></span>
                                    <p class="text-muted mb-0 small"><?php echo htmlspecialchars($birthday['department_name'] ?? 'No Dept'); ?></p>
                                </td>
                                <td class="text-end">
                                    <?php if ($birthday['days_until_birthday'] == 0): ?>
                                        <span class="badge badge-danger">🎉 Today!</span>
                                    <?php elseif ($birthday['days_until_birthday'] == 1): ?>
                                        <span class="badge badge-warning">Tomorrow</span>
                                    <?php else: ?>
                                        <span class="badge badge-info"><?php echo $birthday['days_until_birthday']; ?> days</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Row 5: Application Pipeline -->
<div class="row">
    <!-- Application Pipeline -->
    <div class="col-md-12">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-funnel-dollar text-info me-2"></i>Application Pipeline
                    </div>
                    <div class="card-tools">
                        <span class="badge badge-info"><?php echo $app_stats['new_applications_7_days']; ?> new this week</span>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col">
                        <div class="py-3 border-end">
                            <h3 class="text-warning mb-1"><?php echo $app_stats['pending_applications']; ?></h3>
                            <small class="text-muted">Pending</small>
                        </div>
                    </div>
                    <div class="col">
                        <div class="py-3 border-end">
                            <h3 class="text-info mb-1"><?php echo $app_stats['reviewed_applications']; ?></h3>
                            <small class="text-muted">Reviewed</small>
                        </div>
                    </div>
                    <div class="col">
                        <div class="py-3 border-end">
                            <h3 class="text-primary mb-1"><?php echo $app_stats['shortlisted_applications']; ?></h3>
                            <small class="text-muted">Shortlisted</small>
                        </div>
                    </div>
                    <div class="col">
                        <div class="py-3 border-end">
                            <h3 class="text-danger mb-1"><?php echo $app_stats['rejected_applications']; ?></h3>
                            <small class="text-muted">Rejected</small>
                        </div>
                    </div>
                    <div class="col">
                        <div class="py-3">
                            <h3 class="text-success mb-1"><?php echo $app_stats['hired_applications']; ?></h3>
                            <small class="text-muted">Hired</small>
                        </div>
                    </div>
                </div>
                <?php if ($app_stats['total_applications'] > 0): ?>
                <div class="progress mt-3" style="height: 10px;">
                    <div class="progress-bar bg-warning" style="width: <?php echo ($app_stats['pending_applications'] / $app_stats['total_applications']) * 100; ?>%" title="Pending"></div>
                    <div class="progress-bar bg-info" style="width: <?php echo ($app_stats['reviewed_applications'] / $app_stats['total_applications']) * 100; ?>%" title="Reviewed"></div>
                    <div class="progress-bar bg-primary" style="width: <?php echo ($app_stats['shortlisted_applications'] / $app_stats['total_applications']) * 100; ?>%" title="Shortlisted"></div>
                    <div class="progress-bar bg-danger" style="width: <?php echo ($app_stats['rejected_applications'] / $app_stats['total_applications']) * 100; ?>%" title="Rejected"></div>
                    <div class="progress-bar bg-success" style="width: <?php echo ($app_stats['hired_applications'] / $app_stats['total_applications']) * 100; ?>%" title="Hired"></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
