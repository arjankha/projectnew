<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Page-specific module (loaded after core files are available)
require_once '../includes/modules/dashboard.php';

// Get user info from session
$username = $_SESSION['username'] ?? 'Unknown';
$full_name = $_SESSION['full_name'] ?? 'Unknown User';
$position = $_SESSION['position'] ?? 'Staff';
$department = $_SESSION['department_name'] ?? 'General';

// Get dashboard data
$recentActivities = getRecentActivities(5);
$teamMembers = getTeamMembers(4);
$dashboardStats = getDashboardStats();
?>

<!-- Welcome Section -->
                    <div class="card card-primary">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h1 class="mb-2 text-white">Welcome back, <?php echo htmlspecialchars($full_name); ?>!</h1>
                                    <p class="mb-1 text-white-50">
                                        <i class="fas fa-user-tag me-2"></i><?php echo htmlspecialchars($position); ?> • 
                                        <i class="fas fa-building ms-3 me-2"></i><?php echo htmlspecialchars($department); ?>
                                    </p>
                                    <p class="mb-0 text-white-50">
                                        <i class="fas fa-clock me-2"></i><?php echo date('l, F j, Y - g:i A'); ?>
                                    </p>
                                </div>
                                <div class="col-md-4 text-end">
                                    <div class="h2 mb-0 text-white">
                                        <i class="fas fa-hospital"></i>
                                    </div>
                                    <p class="mb-1 text-white-50">MyMediQ HMIS</p>
                                    <p class="mb-0 text-white-50 small">v<?php echo APP_VERSION; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Primary Stats Row -->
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
                                                <p class="card-category">Total Patients</p>
                                                <h4 class="card-title"><?php echo number_format(getTotalPatients()); ?></h4>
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
                                                <i class="fas fa-calendar-check"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Today's Appointments</p>
                                                <h4 class="card-title"><?php echo getTodayAppointments(); ?></h4>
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
                                                <i class="fas fa-user-md"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Available Doctors</p>
                                                <h4 class="card-title"><?php echo getAvailableDoctors(); ?></h4>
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
                                                <i class="fas fa-bed"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Available Beds</p>
                                                <h4 class="card-title"><?php echo getAvailableBeds(); ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Secondary Stats Row -->
                    <div class="row">
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                                <i class="fas fa-dollar-sign"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Monthly Revenue</p>
                                                <h4 class="card-title">₨<?php echo number_format(getMonthlyRevenue()); ?></h4>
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
                                                <i class="fas fa-ambulance"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Emergency Cases</p>
                                                <h4 class="card-title"><?php echo getEmergencyCases(); ?></h4>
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
                                                <i class="fas fa-vials"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Lab Tests Today</p>
                                                <h4 class="card-title"><?php echo getLabTestsToday(); ?></h4>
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
                                                <i class="fas fa-procedures"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Active Admissions</p>
                                                <h4 class="card-title"><?php echo getActiveAdmissions(); ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Dashboard Content -->
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card card-round">
                                <div class="card-header">
                                    <div class="card-head-row">
                                        <div class="card-title">
                                            <i class="fas fa-activity me-2"></i>Today's Activities
                                        </div>
                                        <div class="card-tools">
                                            <button class="btn btn-primary btn-border btn-round btn-sm me-2">
                                                <span class="btn-label">
                                                    <i class="fa fa-refresh"></i>
                                                </span>
                                                Refresh
                                            </button>
                                            <a href="<?php echo url('appointments/index.php'); ?>" class="btn btn-info btn-border btn-round btn-sm">
                                                <span class="btn-label">
                                                    <i class="fa fa-eye"></i>
                                                </span>
                                                View All
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-head-bg-info">
                                            <thead>
                                                <tr>
                                                    <th scope="col"><i class="fas fa-clock me-2"></i>Time</th>
                                                    <th scope="col"><i class="fas fa-user me-2"></i>Patient</th>
                                                    <th scope="col"><i class="fas fa-stethoscope me-2"></i>Activity</th>
                                                    <th scope="col"><i class="fas fa-info-circle me-2"></i>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($recentActivities)): ?>
                                                <tr>
                                                    <td colspan="4" class="text-center py-4">
                                                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                                        <p class="text-muted">No activities scheduled for today</p>
                                                    </td>
                                                </tr>
                                                <?php else: ?>
                                                <?php foreach ($recentActivities as $activity): ?>
                                                <tr>
                                                    <td>
                                                        <span class="fw-bold text-primary"><?php echo htmlspecialchars($activity['time']); ?></span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar avatar-xs me-2">
                                                                <span class="avatar-title rounded-circle bg-primary text-white">
                                                                    <?php echo strtoupper(substr($activity['patient_name'], 0, 1)); ?>
                                                                </span>
                                                            </div>
                                                            <?php echo htmlspecialchars($activity['patient_name']); ?>
                                                        </div>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($activity['activity']); ?></td>
                                                    <td>
                                                        <?php 
                                                        $badgeClass = match(strtolower($activity['status'])) {
                                                            'completed' => 'badge-success',
                                                            'in progress' => 'badge-warning',
                                                            'scheduled' => 'badge-info',
                                                            'preparing' => 'badge-secondary',
                                                            'cancelled' => 'badge-danger',
                                                            default => 'badge-secondary'
                                                        };
                                                        $icon = match(strtolower($activity['status'])) {
                                                            'completed' => 'fas fa-check',
                                                            'in progress' => 'fas fa-spinner',
                                                            'scheduled' => 'fas fa-clock',
                                                            'preparing' => 'fas fa-tools',
                                                            'cancelled' => 'fas fa-times',
                                                            default => 'fas fa-info'
                                                        };
                                                        ?>
                                                        <span class="badge <?php echo $badgeClass; ?>">
                                                            <i class="<?php echo $icon; ?> me-1"></i>
                                                            <?php echo htmlspecialchars($activity['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <!-- Quick Actions -->
                            <div class="card card-round mb-3">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-bolt me-2"></i>Quick Actions
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6 mb-2">
                                            <a href="<?php echo url('patients/patient-form.php'); ?>" class="btn btn-primary btn-sm w-100">
                                                <i class="fas fa-user-plus mb-1"></i><br>
                                                <small>New Patient</small>
                                            </a>
                                        </div>
                                        <div class="col-6 mb-2">
                                            <a href="<?php echo url('appointments/index.php'); ?>" class="btn btn-info btn-sm w-100">
                                                <i class="fas fa-calendar-plus mb-1"></i><br>
                                                <small>Book Appointment</small>
                                            </a>
                                        </div>
                                        <div class="col-6 mb-2">
                                            <a href="<?php echo url('accommodation-management/booking-request.php'); ?>" class="btn btn-warning btn-sm w-100">
                                                <i class="fas fa-bed mb-1"></i><br>
                                                <small>Room Booking</small>
                                            </a>
                                        </div>
                                        <div class="col-6 mb-2">
                                            <a href="<?php echo url('billing/index.php'); ?>" class="btn btn-success btn-sm w-100">
                                                <i class="fas fa-file-invoice mb-1"></i><br>
                                                <small>Generate Bill</small>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Team Members -->
                            <div class="card card-round">
                                <div class="card-header">
                                    <div class="card-head-row">
                                        <div class="card-title">
                                            <i class="fas fa-users-cog me-2"></i>On-Duty Team
                                        </div>
                                        <div class="card-tools">
                                            <a href="<?php echo url('admin/users/index.php'); ?>" class="btn btn-link btn-sm">
                                                <small>View All</small>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <ul class="list-group list-group-flush">
                                        <?php if (empty($teamMembers)): ?>
                                        <li class="list-group-item text-center py-4">
                                            <i class="fas fa-user-times fa-2x text-muted mb-2"></i>
                                            <p class="text-muted mb-0">No team members on duty</p>
                                        </li>
                                        <?php else: ?>
                                        <?php foreach ($teamMembers as $member): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div class="d-flex align-items-center">
                                                <div class="avatar avatar-sm me-3">
                                                    <?php if (!empty($member['profile_photo'])): ?>
                                                    <img src="<?php echo asset('img/' . $member['profile_photo']); ?>" alt="..." class="avatar-img rounded-circle">
                                                    <?php else: ?>
                                                    <span class="avatar-title rounded-circle bg-primary">
                                                        <?php echo strtoupper(substr($member['name'], 0, 2)); ?>
                                                    </span>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($member['name']); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($member['position']); ?></small>
                                                </div>
                                            </div>
                                            <?php 
                                            $badgeClass = match(strtolower($member['position'])) {
                                                'cardiologist' => 'badge-danger',
                                                'neurologist' => 'badge-info',
                                                'pediatrician' => 'badge-success',
                                                'oncologist' => 'badge-warning',
                                                'surgeon' => 'badge-primary',
                                                default => 'badge-secondary'
                                            };
                                            ?>
                                            <span class="badge <?php echo $badgeClass; ?>">
                                                <i class="fas fa-circle me-1" style="font-size: 0.6em;"></i>
                                                Active
                                            </span>
                                        </li>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div> 