<?php
include '../../includes/initial.php';

// Get employee ID from URL
$employee_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$employee_id) {
    header('Location: ' . url('hr/employees/index.php'));
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Fetch employee details with department and role information
    $stmt = $pdo->prepare("
        SELECT e.*, 
               d.name as department_name, 
               r.name as role_name, 
               u.username, u.is_active as user_active,
               TIMESTAMPDIFF(YEAR, e.date_of_birth, CURDATE()) as age,
               TIMESTAMPDIFF(YEAR, e.hire_date, CURDATE()) as years_employed,
               DATEDIFF(e.medical_license_expiry, CURDATE()) as license_days_remaining
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN roles r ON e.role_id = r.id
        LEFT JOIN users u ON e.user_id = u.id
        WHERE e.id = ?
    ");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch();
    
    if (!$employee) {
        header('Location: ' . url('hr/employees/index.php?error=Employee not found'));
        exit;
    }
    
    // Get employee education records
    $stmt = $pdo->prepare("SELECT * FROM employee_education WHERE employee_id = ? ORDER BY completion_year DESC");
    $stmt->execute([$employee_id]);
    $education_records = $stmt->fetchAll();
    
    // Get employee certifications
    $stmt = $pdo->prepare("SELECT * FROM employee_certifications WHERE employee_id = ? ORDER BY issue_date DESC");
    $stmt->execute([$employee_id]);
    $certifications = $stmt->fetchAll();
    
    // Get employee work history
    $stmt = $pdo->prepare("SELECT * FROM employee_work_history WHERE employee_id = ? ORDER BY start_date DESC");
    $stmt->execute([$employee_id]);
    $work_history = $stmt->fetchAll();
    
    // Get employee documents
    $stmt = $pdo->prepare("SELECT * FROM employee_documents WHERE employee_id = ? ORDER BY upload_date DESC");
    $stmt->execute([$employee_id]);
    $documents = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>

<style>
        .profile-card {
            border-radius: 20px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 5px solid white;
            margin: 0 auto 20px;
            object-fit: cover;
        }
        .info-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .info-section h5 {
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .info-row {
            margin-bottom: 15px;
        }
        .info-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
        }
        .info-value {
            color: #6c757d;
        }
        .status-badge {
            padding: 8px 16px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        .status-terminated { background: #d1ecf1; color: #0c5460; }
        .license-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 15px;
            margin: 15px 0;
        }
        .license-expired {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
        }
        .medical-info {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 5px solid #2196f3;
        }
        .nav-tabs .nav-link {
            border-radius: 10px 10px 0 0;
            margin-right: 5px;
        }
        .nav-tabs .nav-link.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
    </style>

<!-- Page Header -->
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">Employee Details</h3>
                            <h6 class="op-7 mb-2">Complete employee profile and information</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="<?php echo url('hr/employees/index.php'); ?>" class="btn btn-secondary btn-round me-2">
                                <i class="fa fa-arrow-left me-2"></i>Back to Employee List
                            </a>
                            <a href="<?php echo url('hr/employees/edit.php?id=' . $employee['id']); ?>" class="btn btn-warning btn-round me-2">
                                <i class="fa fa-edit me-2"></i>Edit Employee
                            </a>
                            <button class="btn btn-primary btn-round" onclick="window.print()">
                                <i class="fa fa-print me-2"></i>Print
                            </button>
                        </div>
                    </div>

                    <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                    </div>
                    <?php endif; ?>

                    <!-- Employee Profile Card -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card profile-card">
                                <div class="profile-header">
                                    <img src="<?php echo $employee['profile_picture'] ? url($employee['profile_picture']) : asset('img/profile.jpg'); ?>" 
                                         alt="Employee Photo" class="profile-avatar">
                                    <h4 class="mb-1"><?php echo htmlspecialchars(($employee['salutation'] ? $employee['salutation'] . ' ' : '') . $employee['full_name']); ?></h4>
                                    <p class="mb-2"><?php echo htmlspecialchars($employee['position'] ?: 'Staff Member'); ?></p>
                                    <span class="status-badge status-<?php echo $employee['status']; ?>">
                                        <?php echo ucfirst($employee['status']); ?>
                                    </span>
                                </div>
                                <div class="card-body">
                                    <div class="info-row">
                                        <div class="info-label">Employee ID</div>
                                        <div class="info-value"><?php echo htmlspecialchars($employee['employee_id']); ?></div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Department</div>
                                        <div class="info-value"><?php echo htmlspecialchars($employee['department_name'] ?: 'N/A'); ?></div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Role</div>
                                        <div class="info-value"><?php echo htmlspecialchars($employee['role_name'] ?: 'N/A'); ?></div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Hire Date</div>
                                        <div class="info-value"><?php echo date('M j, Y', strtotime($employee['hire_date'])); ?></div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Years Employed</div>
                                        <div class="info-value"><?php echo $employee['years_employed']; ?> years</div>
                                    </div>
                                    <?php if ($employee['user_id']): ?>
                                    <div class="info-row">
                                        <div class="info-label">System Access</div>
                                        <div class="info-value">
                                            <i class="fas fa-user text-success me-1"></i>
                                            <?php echo htmlspecialchars($employee['username']); ?>
                                            <?php if ($employee['user_active']): ?>
                                            <span class="badge badge-success badge-sm">Active</span>
                                            <?php else: ?>
                                            <span class="badge badge-danger badge-sm">Inactive</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <!-- Medical Professional Information -->
                            <?php if ($employee['medical_license_number']): ?>
                            <div class="info-section medical-info">
                                <h5><i class="fas fa-user-md me-2"></i>Medical Professional Information</h5>
                                
                                <?php if ($employee['license_days_remaining'] !== null): ?>
                                    <?php if ($employee['license_days_remaining'] < 0): ?>
                                    <div class="license-warning license-expired">
                                        <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                                        <strong>License Expired!</strong> This medical license expired <?php echo abs($employee['license_days_remaining']); ?> days ago.
                                    </div>
                                    <?php elseif ($employee['license_days_remaining'] <= 30): ?>
                                    <div class="license-warning">
                                        <i class="fas fa-clock text-warning me-2"></i>
                                        <strong>License Expiring Soon!</strong> This medical license will expire in <?php echo $employee['license_days_remaining']; ?> days.
                                    </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <div class="info-label">License Type</div>
                                            <div class="info-value"><?php echo ucfirst(str_replace('_', ' ', $employee['medical_license_type'])); ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <div class="info-label">License Number</div>
                                            <div class="info-value"><?php echo htmlspecialchars($employee['medical_license_number']); ?></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <div class="info-label">License Expiry</div>
                                            <div class="info-value">
                                                <?php echo $employee['medical_license_expiry'] ? date('M j, Y', strtotime($employee['medical_license_expiry'])) : 'N/A'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <div class="info-label">Years of Experience</div>
                                            <div class="info-value"><?php echo $employee['years_of_experience']; ?> years</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <div class="info-label">Primary Specialization</div>
                                            <div class="info-value"><?php echo htmlspecialchars($employee['medical_specialization'] ?: 'N/A'); ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <div class="info-label">Subspecialty</div>
                                            <div class="info-value"><?php echo htmlspecialchars($employee['medical_subspecialty'] ?: 'N/A'); ?></div>
                                        </div>
                                    </div>
                                </div>
                                <?php if ($employee['medical_council_registration'] || $employee['nursing_council_registration'] || $employee['pharmacy_council_registration']): ?>
                                <div class="row">
                                    <?php if ($employee['medical_council_registration']): ?>
                                    <div class="col-md-4">
                                        <div class="info-row">
                                            <div class="info-label">Medical Council</div>
                                            <div class="info-value"><?php echo htmlspecialchars($employee['medical_council_registration']); ?></div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($employee['nursing_council_registration']): ?>
                                    <div class="col-md-4">
                                        <div class="info-row">
                                            <div class="info-label">Nursing Council</div>
                                            <div class="info-value"><?php echo htmlspecialchars($employee['nursing_council_registration']); ?></div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($employee['pharmacy_council_registration']): ?>
                                    <div class="col-md-4">
                                        <div class="info-row">
                                            <div class="info-label">Pharmacy Council</div>
                                            <div class="info-value"><?php echo htmlspecialchars($employee['pharmacy_council_registration']); ?></div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($employee['highest_education']): ?>
                                <div class="info-row">
                                    <div class="info-label">Highest Education</div>
                                    <div class="info-value"><?php echo htmlspecialchars($employee['highest_education']); ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>

                            <!-- Tabbed Content -->
                            <div class="card">
                                <div class="card-body">
                                    <ul class="nav nav-tabs" id="employeeTabs" role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link active" id="personal-tab" data-bs-toggle="tab" data-bs-target="#personal" type="button" role="tab">
                                                <i class="fas fa-user me-1"></i>Personal Info
                                            </button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="employment-tab" data-bs-toggle="tab" data-bs-target="#employment" type="button" role="tab">
                                                <i class="fas fa-briefcase me-1"></i>Employment
                                            </button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contact" type="button" role="tab">
                                                <i class="fas fa-address-card me-1"></i>Contact & Emergency
                                            </button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="financial-tab" data-bs-toggle="tab" data-bs-target="#financial" type="button" role="tab">
                                                <i class="fas fa-money-bill-wave me-1"></i>Financial
                                            </button>
                                        </li>
                                    </ul>
                                    <div class="tab-content mt-3" id="employeeTabsContent">
                                        <!-- Personal Information Tab -->
                                        <div class="tab-pane fade show active" id="personal" role="tabpanel">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Salutation</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['salutation'] ?: '-'); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Full Name</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['full_name']); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Date of Birth</div>
                                                        <div class="info-value"><?php echo date('M j, Y', strtotime($employee['date_of_birth'])); ?> (Age: <?php echo $employee['age']; ?>)</div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Gender</div>
                                                        <div class="info-value"><?php echo ucfirst($employee['gender']); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Blood Group</div>
                                                        <div class="info-value"><?php echo $employee['blood_group'] ?: 'N/A'; ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Nationality</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['nationality']); ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Religion</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['religion'] ?: 'N/A'); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Marital Status</div>
                                                        <div class="info-value"><?php echo ucfirst(str_replace('_', ' ', $employee['marital_status'])); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Languages Spoken</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['languages_spoken'] ?: 'N/A'); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">National ID</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['national_id'] ?: 'N/A'); ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <h6 class="mt-4 mb-3">Address Information</h6>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Permanent Address</div>
                                                        <div class="info-value"><?php echo nl2br(htmlspecialchars($employee['permanent_address'] ?: 'N/A')); ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Current Address</div>
                                                        <div class="info-value"><?php echo nl2br(htmlspecialchars($employee['current_address'] ?: 'N/A')); ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <div class="info-row">
                                                        <div class="info-label">City</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['city'] ?: 'N/A'); ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="info-row">
                                                        <div class="info-label">State/Province</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['state_province'] ?: 'N/A'); ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="info-row">
                                                        <div class="info-label">Postal Code</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['postal_code'] ?: 'N/A'); ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="info-row">
                                                        <div class="info-label">Country</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['country']); ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Employment Information Tab -->
                                        <div class="tab-pane fade" id="employment" role="tabpanel">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Employment Type</div>
                                                        <div class="info-value"><?php echo ucfirst($employee['employment_type']); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Employment Status</div>
                                                        <div class="info-value"><?php echo ucfirst(str_replace('_', ' ', $employee['employment_status'])); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Work Schedule</div>
                                                        <div class="info-value"><?php echo ucfirst(str_replace('_', ' ', $employee['work_schedule'])); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Shift Pattern</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['shift_pattern'] ?: 'N/A'); ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Work Location</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['work_location'] ?: 'N/A'); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Grade Level</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['grade_level'] ?: 'N/A'); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Probation Period</div>
                                                        <div class="info-value"><?php echo $employee['probation_period_months']; ?> months</div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Notice Period</div>
                                                        <div class="info-value"><?php echo $employee['notice_period_days']; ?> days</div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <?php if ($employee['contract_start_date'] || $employee['contract_end_date']): ?>
                                            <h6 class="mt-4 mb-3">Contract Information</h6>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Contract Start Date</div>
                                                        <div class="info-value"><?php echo $employee['contract_start_date'] ? date('M j, Y', strtotime($employee['contract_start_date'])) : 'N/A'; ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Contract End Date</div>
                                                        <div class="info-value"><?php echo $employee['contract_end_date'] ? date('M j, Y', strtotime($employee['contract_end_date'])) : 'N/A'; ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Contact & Emergency Tab -->
                                        <div class="tab-pane fade" id="contact" role="tabpanel">
                                            <h6 class="mb-3">Contact Information</h6>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Primary Email</div>
                                                        <div class="info-value">
                                                            <a href="mailto:<?php echo $employee['email']; ?>"><?php echo htmlspecialchars($employee['email']); ?></a>
                                                        </div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Primary Phone</div>
                                                        <div class="info-value">
                                                            <a href="tel:<?php echo $employee['phone']; ?>"><?php echo htmlspecialchars($employee['phone']); ?></a>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Secondary Phone</div>
                                                        <div class="info-value">
                                                            <?php if ($employee['secondary_phone']): ?>
                                                            <a href="tel:<?php echo $employee['secondary_phone']; ?>"><?php echo htmlspecialchars($employee['secondary_phone']); ?></a>
                                                            <?php else: ?>
                                                            N/A
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <h6 class="mt-4 mb-3">Emergency Contact</h6>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Contact Name</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['emergency_contact_name'] ?: 'N/A'); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Relationship</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['emergency_contact_relationship'] ?: 'N/A'); ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Primary Phone</div>
                                                        <div class="info-value">
                                                            <?php if ($employee['emergency_contact_phone']): ?>
                                                            <a href="tel:<?php echo $employee['emergency_contact_phone']; ?>"><?php echo htmlspecialchars($employee['emergency_contact_phone']); ?></a>
                                                            <?php else: ?>
                                                            N/A
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Secondary Phone</div>
                                                        <div class="info-value">
                                                            <?php if ($employee['emergency_contact_phone2']): ?>
                                                            <a href="tel:<?php echo $employee['emergency_contact_phone2']; ?>"><?php echo htmlspecialchars($employee['emergency_contact_phone2']); ?></a>
                                                            <?php else: ?>
                                                            N/A
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php if ($employee['emergency_contact_address']): ?>
                                            <div class="info-row">
                                                <div class="info-label">Emergency Contact Address</div>
                                                <div class="info-value"><?php echo nl2br(htmlspecialchars($employee['emergency_contact_address'])); ?></div>
                                            </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Financial Information Tab -->
                                        <div class="tab-pane fade" id="financial" role="tabpanel">
                                            <h6 class="mb-3">Compensation</h6>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Basic Salary</div>
                                                        <div class="info-value">
                                                            <?php echo $employee['basic_salary'] ? number_format($employee['basic_salary'], 2) . ' ' . $employee['salary_currency'] : 'N/A'; ?>
                                                        </div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Gross Salary</div>
                                                        <div class="info-value">
                                                            <?php echo $employee['gross_salary'] ? number_format($employee['gross_salary'], 2) . ' ' . $employee['salary_currency'] : 'N/A'; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Pay Frequency</div>
                                                        <div class="info-value"><?php echo ucfirst($employee['pay_frequency']); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Hourly Rate</div>
                                                        <div class="info-value">
                                                            <?php echo $employee['hourly_rate'] ? number_format($employee['hourly_rate'], 2) . ' ' . $employee['salary_currency'] : 'N/A'; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <h6 class="mt-4 mb-3">Banking Information</h6>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Bank Name</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['bank_name'] ?: 'N/A'); ?></div>
                                                    </div>
                                                    <div class="info-row">
                                                        <div class="info-label">Account Number</div>
                                                        <div class="info-value">
                                                            <?php if ($employee['bank_account_number']): ?>
                                                            ****<?php echo substr($employee['bank_account_number'], -4); ?>
                                                            <?php else: ?>
                                                            N/A
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Bank Branch</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['bank_branch'] ?: 'N/A'); ?></div>
                                                    </div>
                                                </div>
                                            </div>

                                            <h6 class="mt-4 mb-3">Health Insurance</h6>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Insurance Provider</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['health_insurance_provider'] ?: 'N/A'); ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="info-row">
                                                        <div class="info-label">Insurance Number</div>
                                                        <div class="info-value"><?php echo htmlspecialchars($employee['health_insurance_number'] ?: 'N/A'); ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Notes -->
                    <?php if ($employee['notes']): ?>
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="info-section">
                                <h5><i class="fas fa-sticky-note me-2"></i>Additional Notes</h5>
                                <p><?php echo nl2br(htmlspecialchars($employee['notes'])); ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

