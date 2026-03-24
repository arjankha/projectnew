<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

$pageTitle = "Outpatient Management";

// Check permission for this page
checkPagePermission('outpatient.view');

// Check if user has permission to view outpatient management
if (!hasPermission('outpatient.view')) {
    header('Location: ../403.php');
    exit();
}

try {
    $pdo = getDatabaseConnection();
    
    // Count total doctors
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM employees WHERE status = 'active' AND medical_license_type = 'doctor'");
    $total_doctors = $stmt->fetch()['total'] ?? 0;
    
    // Count clinical departments with doctors
    $stmt = $pdo->query("SELECT COUNT(DISTINCT department_id) as total FROM employees e 
                        JOIN departments d ON e.department_id = d.id 
                        WHERE e.status = 'active' AND e.medical_license_type = 'doctor' 
                        AND d.status = 'active' AND d.is_clinical = 1");
    $departments_with_doctors = $stmt->fetch()['total'] ?? 0;
    
    // Count specializations
    $stmt = $pdo->query("SELECT COUNT(DISTINCT medical_specialization) as total FROM employees WHERE status = 'active' AND medical_license_type = 'doctor' AND medical_specialization IS NOT NULL AND medical_specialization != ''");
    $specializations = $stmt->fetch()['total'] ?? 0;
    
    // Count doctors with fees set
    $stmt = $pdo->query("SELECT COUNT(DISTINCT doctor_id) as total FROM doctor_fees WHERE status = 'active'");
    $doctors_with_fees = $stmt->fetch()['total'] ?? 0;
    
} catch (Exception $e) {
    $total_doctors = 0;
    $departments_with_doctors = 0;
    $specializations = 0;
    $doctors_with_fees = 0;
}
?>

<style>
.feature-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    cursor: pointer;
    height: 100%;
    border: none;
    border-radius: 15px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}
.stats-card {
    border-radius: 15px;
    border: none;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
}
.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}
.page-header {
    background: linear-gradient(135deg, #1f8ef1 0%, #1572e8 100%);
    color: white;
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
}
</style>

    <!-- Page Header -->
                    <div class="page-header">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h1 class="mb-2">
                                    <i class="fas fa-user-md me-2"></i>
                                    Outpatient Management
                                </h1>
                                <p class="mb-0 opacity-75">Manage doctors, consultation fees, and outpatient services</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="d-flex justify-content-end align-items-center">
                                    <div class="me-3">
                                        <small class="opacity-75">Today</small>
                                        <div class="fw-bold"><?php echo date('M j, Y'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="row">
                        <div class="col-sm-6 col-md-3">
                            <div class="card stats-card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-user-md"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Total Doctors</p>
                                                <h4 class="card-title"><?php echo $total_doctors; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-sm-6 col-md-3">
                            <div class="card stats-card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                                <i class="fas fa-building"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Clinical Departments</p>
                                                <h4 class="card-title"><?php echo $departments_with_doctors; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-sm-6 col-md-3">
                            <div class="card stats-card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                                <i class="fas fa-stethoscope"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Specializations</p>
                                                <h4 class="card-title"><?php echo $specializations; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-sm-6 col-md-3">
                            <div class="card stats-card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-warning bubble-shadow-small">
                                                <i class="fas fa-dollar-sign"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Fee Plans</p>
                                                <h4 class="card-title"><?php echo $doctors_with_fees; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Features -->
                    <div class="row">
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card feature-card h-100" onclick="location.href='doctors.php'">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <i class="fas fa-user-md fa-3x text-primary"></i>
                                    </div>
                                    <h4 class="card-title">Doctors Management</h4>
                                    <p class="card-text text-muted">
                                        View and manage doctors, their specializations, departments, and consultation fees.
                                    </p>
                                    <div class="mt-auto">
                                        <span class="btn btn-primary btn-sm">
                                            <i class="fas fa-arrow-right me-1"></i>Manage Doctors
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card feature-card h-100" onclick="location.href='fee-structure.php'">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <i class="fas fa-dollar-sign fa-3x text-success"></i>
                                    </div>
                                    <h4 class="card-title">Fee Structure</h4>
                                    <p class="card-text text-muted">
                                        Configure consultation fees, follow-up charges, and special rates for different services.
                                    </p>
                                    <div class="mt-auto">
                                        <span class="btn btn-success btn-sm">
                                            <i class="fas fa-arrow-right me-1"></i>Manage Fees
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card feature-card h-100" onclick="location.href='consultations.php'">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <i class="fas fa-clipboard-list fa-3x text-info"></i>
                                    </div>
                                    <h4 class="card-title">Consultation History</h4>
                                    <p class="card-text text-muted">
                                        View consultation records, patient visits, and billing history for outpatient services.
                                    </p>
                                    <div class="mt-auto">
                                        <span class="btn btn-info btn-sm">
                                            <i class="fas fa-arrow-right me-1"></i>View History
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card feature-card h-100" onclick="location.href='reports.php'">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <i class="fas fa-chart-bar fa-3x text-warning"></i>
                                    </div>
                                    <h4 class="card-title">Reports & Analytics</h4>
                                    <p class="card-text text-muted">
                                        Generate reports on doctor performance, revenue analysis, and outpatient statistics.
                                    </p>
                                    <div class="mt-auto">
                                        <span class="btn btn-warning btn-sm">
                                            <i class="fas fa-arrow-right me-1"></i>View Reports
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card feature-card h-100" onclick="location.href='../appointments/'">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <i class="fas fa-calendar-alt fa-3x text-danger"></i>
                                    </div>
                                    <h4 class="card-title">Appointments</h4>
                                    <p class="card-text text-muted">
                                        Manage doctor availability, consultation timings, and appointment bookings.
                                    </p>
                                    <div class="mt-auto">
                                        <span class="btn btn-danger btn-sm">
                                            <i class="fas fa-arrow-right me-1"></i>Appointments
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card feature-card h-100" onclick="location.href='settings.php'">
                                <div class="card-body text-center p-4">
                                    <div class="mb-3">
                                        <i class="fas fa-cogs fa-3x text-secondary"></i>
                                    </div>
                                    <h4 class="card-title">Module Settings</h4>
                                    <p class="card-text text-muted">
                                        Configure outpatient module settings, default fees, and system preferences.
                                    </p>
                                    <div class="mt-auto">
                                        <span class="btn btn-secondary btn-sm">
                                            <i class="fas fa-arrow-right me-1"></i>Settings
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header">
                                    <h4 class="card-title">
                                        <i class="fas fa-clock me-2"></i>
                                        Recent Activity
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-2x mb-3"></i>
                                        <p>No recent activity to display.</p>
                                        <small>Start by managing doctors and setting up consultation fees.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

    <script>
        // Add click animations
        document.querySelectorAll('.feature-card').forEach(card => {
            card.addEventListener('click', function() {
                this.style.transform = 'scale(0.98)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });
    </script>
