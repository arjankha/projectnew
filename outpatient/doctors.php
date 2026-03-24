<?php
require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/permission_check.php';
require_once '../includes/settings_helper.php';

$pageTitle = "Doctors Management";

// Check permission for this page
checkPagePermission('outpatient.doctors.view');

// Check if user has permission to view doctors
if (!hasPermission('outpatient.doctors.view')) {
    header('Location: ../403.php');
    exit();
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        $pdo = getDatabaseConnection();
        
        if ($_POST['action'] === 'update_fee') {
            $doctor_id = $_POST['doctor_id'];
            $fee_type = $_POST['fee_type'];
            $amount = $_POST['amount'];
            
            // Insert or update doctor fee
            $stmt = $pdo->prepare("
                INSERT INTO doctor_fees (doctor_id, fee_type, amount, updated_by, updated_at) 
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                amount = VALUES(amount), 
                updated_by = VALUES(updated_by), 
                updated_at = VALUES(updated_at)
            ");
            
            $stmt->execute([$doctor_id, $fee_type, $amount, $_SESSION['user_id']]);
            
            echo json_encode(['success' => true, 'message' => 'Fee updated successfully']);
            exit();
        }
        
        if ($_POST['action'] === 'update_service_fee') {
            $doctor_id = $_POST['doctor_id'];
            $service_id = $_POST['service_id'];
            $consultation_fee = $_POST['consultation_fee'] ?? 0;
            $follow_up_fee = $_POST['follow_up_fee'] ?? 0;
            $emergency_fee = $_POST['emergency_fee'] ?? 0;
            
            // Insert or update doctor service fee
            $stmt = $pdo->prepare("
                INSERT INTO doctor_service_fees (doctor_id, service_id, consultation_fee, follow_up_fee, emergency_fee, updated_by, updated_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                consultation_fee = VALUES(consultation_fee), 
                follow_up_fee = VALUES(follow_up_fee), 
                emergency_fee = VALUES(emergency_fee),
                updated_by = VALUES(updated_by), 
                updated_at = VALUES(updated_at)
            ");
            
            $stmt->execute([$doctor_id, $service_id, $consultation_fee, $follow_up_fee, $emergency_fee, $_SESSION['user_id']]);
            
            echo json_encode(['success' => true, 'message' => 'Service fee updated successfully']);
            exit();
        }
        
        if ($_POST['action'] === 'get_doctors_by_department') {
            $department_id = $_POST['department_id'] ?? null;
            
            if (!$department_id) {
                echo json_encode(['success' => false, 'message' => 'Department ID is required']);
                exit();
            }
            
            // Get doctors from specific department
            $stmt = $pdo->prepare("
                SELECT 
                    e.id,
                    e.employee_id,
                    e.first_name,
                    e.last_name,
                    e.email,
                    e.phone,
                    e.medical_specialization,
                    e.medical_subspecialty,
                    e.medical_license_number,
                    e.status,
                    d.name as department_name,
                    d.short_name as department_short
                FROM employees e
                LEFT JOIN departments d ON e.department_id = d.id
                WHERE e.status = 'active' 
                AND e.department_id = ?
                AND (e.medical_license_type = 'doctor' OR e.position LIKE '%doctor%' OR e.position LIKE '%physician%')
                ORDER BY e.first_name, e.last_name
            ");
            $stmt->execute([$department_id]);
            $doctors = $stmt->fetchAll();
            
            // Get existing doctor fees for these doctors
            if (!empty($doctors)) {
                $doctor_ids = array_column($doctors, 'id');
                $placeholders = str_repeat('?,', count($doctor_ids) - 1) . '?';
                
                $fee_stmt = $pdo->prepare("
                    SELECT doctor_id, fee_type, amount
                    FROM doctor_fees 
                    WHERE doctor_id IN ($placeholders) AND status = 'active'
                ");
                $fee_stmt->execute($doctor_ids);
                
                $doctor_fees = [];
                while ($fee = $fee_stmt->fetch()) {
                    if (!isset($doctor_fees[$fee['doctor_id']])) {
                        $doctor_fees[$fee['doctor_id']] = [
                            'booking' => 0,
                            'consultation' => 0,
                            'followup' => 0,
                            'emergency' => 0
                        ];
                    }
                    $doctor_fees[$fee['doctor_id']][$fee['fee_type']] = $fee['amount'];
                }
            } else {
                $doctor_fees = [];
            }
            
            echo json_encode([
                'success' => true, 
                'doctors' => $doctors,
                'doctor_fees' => $doctor_fees
            ]);
            exit();
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

try {
    $pdo = getDatabaseConnection();
    
    // Get system currency
    $currency_stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'default_currency'");
    $currency = $currency_stmt->fetchColumn() ?: 'NPR';
    
    // Currency symbol mapping
    $currency_symbols = [
        'NPR' => 'रू',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'INR' => '₹',
        'JPY' => '¥'
    ];
    $currency_symbol = $currency_symbols[$currency] ?? $currency;
    
    // Check if required tables exist
    $tables_exist = $pdo->query("SHOW TABLES LIKE 'departments'")->rowCount() > 0 && 
                   $pdo->query("SHOW TABLES LIKE 'employees'")->rowCount() > 0;
    
    if (!$tables_exist) {
        // Create minimal test structure
        $pdo->exec("CREATE TABLE IF NOT EXISTS departments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            short_name VARCHAR(20),
            status ENUM('active', 'inactive') DEFAULT 'active'
        )");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS employees (
            id INT PRIMARY KEY AUTO_INCREMENT,
            employee_id VARCHAR(50),
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            email VARCHAR(100),
            phone VARCHAR(20),
            department_id INT,
            position VARCHAR(100),
            medical_specialization VARCHAR(100),
            years_of_experience INT,
            medical_license_number VARCHAR(50),
            medical_license_type VARCHAR(50),
            status ENUM('active', 'inactive') DEFAULT 'active'
        )");
        
        // Insert sample data if tables are empty
        $dept_count = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
        if ($dept_count == 0) {
            $pdo->exec("INSERT INTO departments (name, short_name) VALUES 
                ('Cardiology', 'CARD'),
                ('Neurology', 'NEURO'),
                ('Emergency Medicine', 'ER')");
            
            $pdo->exec("INSERT INTO employees (employee_id, first_name, last_name, department_id, position, medical_specialization, years_of_experience, medical_license_number, medical_license_type, status) VALUES
                ('DOC001', 'Dr. Rajesh', 'Sharma', 1, 'Senior Cardiologist', 'Interventional Cardiology', 15, 'NMC12345', 'doctor', 'active'),
                ('DOC002', 'Dr. Priya', 'Gurung', 2, 'Neurologist', 'Stroke Medicine', 10, 'NMC12346', 'doctor', 'active'),
                ('DOC003', 'Dr. Suman', 'Thapa', 3, 'Emergency Physician', 'Emergency Medicine', 8, 'NMC12347', 'doctor', 'active')");
        }
    }
    
    // Get departments that have doctors
    $dept_stmt = $pdo->query("
        SELECT DISTINCT d.id, d.name, d.short_name,
               COUNT(e.id) as doctor_count
        FROM departments d
        INNER JOIN employees e ON d.id = e.department_id
        WHERE e.status = 'active' 
        AND (e.medical_license_type = 'doctor' OR e.position LIKE '%doctor%' OR e.position LIKE '%physician%')
        GROUP BY d.id, d.name, d.short_name
        ORDER BY d.name
    ");
    $departments = $dept_stmt->fetchAll();
    
    // Initialize doctors as empty - will be loaded via AJAX when department is selected
    $doctors = [];
    $existing_fees = [];
    $doctor_service_fees = [];
    
    // Get existing fees for all doctors (for the general fee section)
    $fee_stmt = $pdo->query("
        SELECT doctor_id, fee_type, amount 
        FROM doctor_fees 
        WHERE status = 'active'
    ");
    $existing_fees = [];
    while ($fee = $fee_stmt->fetch()) {
        $existing_fees[$fee['doctor_id']][$fee['fee_type']] = $fee['amount'];
    }
    
    // Get registration services
    $service_stmt = $pdo->query("
        SELECT s.id, s.name, s.code, s.fee_amount, sg.name as group_name
        FROM services s
        LEFT JOIN service_groups sg ON s.service_group_id = sg.id
        WHERE s.is_registration_service = 1 AND s.status = 'active'
        ORDER BY s.name
    ");
    $registration_services = $service_stmt->fetchAll();
    
    // Get existing doctor-service fees
    $doctor_service_fees_stmt = $pdo->query("
        SELECT doctor_id, service_id, consultation_fee, follow_up_fee, emergency_fee
        FROM doctor_service_fees 
        WHERE status = 'active'
    ");
    $doctor_service_fees = [];
    while ($dsf = $doctor_service_fees_stmt->fetch()) {
        $doctor_service_fees[$dsf['doctor_id']][$dsf['service_id']] = [
            'consultation_fee' => $dsf['consultation_fee'],
            'follow_up_fee' => $dsf['follow_up_fee'],
            'emergency_fee' => $dsf['emergency_fee']
        ];
    }
    
} catch (Exception $e) {
    $departments = [];
    $doctors = [];
    $existing_fees = [];
    $registration_services = [];
    $doctor_service_fees = [];
    $currency = 'NPR';
    $currency_symbol = 'रू';
    $error_message = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once '../includes/header.php'; ?>

<style>
    .doctor-card {
        transition: all 0.3s ease;
        border-radius: 15px;
        border: none;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .doctor-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    }
    .fee-input {
        max-width: 120px;
    }
    .fee-input:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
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
    .department-filter-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 15px;
        margin-bottom: 2rem;
    }
    .department-filter-card .form-control,
    .department-filter-card .form-select {
        border-radius: 10px;
    }
</style>

<body>
    <div class="wrapper">
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">
                            <i class="fas fa-user-md me-2"></i>Doctor Fee Management
                        </h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="../admin/dashboard.php">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="../outpatient/">Outpatient</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a>Doctor Fees</a>
                            </li>
                        </ul>
                    </div>

                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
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
                                                <p class="card-category">Loaded Doctors</p>
                                                <h4 class="card-title" id="total_loaded_doctors">0</h4>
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
                                                <i class="fas fa-building"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Departments</p>
                                                <h4 class="card-title" id="loaded_departments_count">0</h4>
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
                                                <i class="fas fa-stethoscope"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Active Services</p>
                                                <h4 class="card-title"><?php echo count($registration_services); ?></h4>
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
                                                <i class="fas fa-rupee-sign"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Currency</p>
                                                <h4 class="card-title"><?php echo $currency; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Department Selection & Filters -->
                    <div class="card department-filter-card mb-4">
                        <div class="card-body">
                            <h5 class="text-white mb-3">
                                <i class="fas fa-filter me-2"></i>Filter Doctors
                            </h5>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="department_select" class="form-label text-white">
                                        <i class="fas fa-building me-1"></i>Department
                                    </label>
                                    <select class="form-select" id="department_select" onchange="loadDoctorsByDepartment()">
                                        <option value="">-- Select Department --</option>
                                        <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo $dept['id']; ?>">
                                            <?php echo htmlspecialchars($dept['name']); ?> (<?php echo $dept['doctor_count']; ?> doctors)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="doctor_search" class="form-label text-white">
                                        <i class="fas fa-search me-1"></i>Search Doctor
                                    </label>
                                    <input type="text" class="form-control" id="doctor_search" 
                                           placeholder="Type doctor name..." 
                                           onkeyup="filterDoctorTable()">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-white d-block">
                                        <i class="fas fa-cog me-1"></i>Actions
                                    </label>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-light btn-sm" onclick="clearSearchFilter()">
                                            <i class="fas fa-eraser me-1"></i>Clear Search
                                        </button>
                                        <button type="button" class="btn btn-outline-light btn-sm" onclick="clearAllDoctors()">
                                            <i class="fas fa-trash me-1"></i>Reset All
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-3" id="loaded_departments_list" style="display: none;">
                                <div class="col-12">
                                    <div class="alert alert-light mb-0">
                                        <small>
                                            <i class="fas fa-info-circle me-1"></i>
                                            <strong>Loaded Departments:</strong> <span id="dept_list_text"></span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Doctors Loading Indicator -->
                    <div id="doctors_loading" style="display: none;">
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <div class="spinner-border text-primary mb-3" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <h5 class="text-muted">Loading doctors...</h5>
                                <p class="text-muted">Please wait while we fetch doctor information</p>
                            </div>
                        </div>
                    </div>

                    <!-- Doctors Content -->
                    <div id="doctors_content" style="display: none;">
                        <!-- Doctors List & Fee Management -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">
                                        <i class="fas fa-list me-2"></i>Doctors List & Fee Management
                                    </h5>
                                    <div class="badge bg-primary">
                                        <span id="filtered_count">0</span> doctors loaded
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div id="doctors_table_container">
                                    <div class="text-center text-muted py-5">
                                        <i class="fas fa-user-md fa-4x mb-3 opacity-50"></i>
                                        <h5>Select a Department</h5>
                                        <p>Please select a department above to view doctors and manage their fees.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Registration Service Fees -->
                        <div id="registration_services_container"></div>
                    </div>

                    <!-- Fee Type Definitions -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-info-circle me-2"></i>Fee Type Definitions
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                <div class="col-md-4">
                                    <div class="text-center p-4 border rounded">
                                        <div class="icon-big text-center mx-auto mb-3" style="width: 60px; height: 60px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 15px;">
                                            <i class="fas fa-user-md fa-2x text-white"></i>
                                        </div>
                                        <h6 class="fw-bold">Consultation Fee</h6>
                                        <p class="text-muted small mb-0">Standard first-time consultation charge</p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-center p-4 border rounded">
                                        <div class="icon-big text-center mx-auto mb-3" style="width: 60px; height: 60px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%); border-radius: 15px;">
                                            <i class="fas fa-redo fa-2x text-white"></i>
                                        </div>
                                        <h6 class="fw-bold">Follow-up Fee</h6>
                                        <p class="text-muted small mb-0">Subsequent visit within 30 days</p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-center p-4 border rounded">
                                        <div class="icon-big text-center mx-auto mb-3" style="width: 60px; height: 60px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #f43f5e 0%, #e11d48 100%); border-radius: 15px;">
                                            <i class="fas fa-exclamation-triangle fa-2x text-white"></i>
                                        </div>
                                        <h6 class="fw-bold">Emergency Fee</h6>
                                        <p class="text-muted small mb-0">Urgent consultation outside normal hours</p>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($registration_services)): ?>
                            <hr class="my-4">
                            <div class="alert alert-info mb-0">
                                <h6 class="alert-heading">
                                    <i class="fas fa-stethoscope me-2"></i>Registration Service Integration
                                </h6>
                                <p class="mb-2">
                                    Doctor-specific fees can be set for registration services. 
                                    If no doctor-specific fee is set, the base service fee will be used.
                                </p>
                                <ul class="mb-0 small">
                                    <li><strong>Placeholder values:</strong> Show suggested amounts based on the base service fee</li>
                                    <li><strong>Auto-save:</strong> Fees are saved when you click outside the input field</li>
                                    <li><strong>Registration services:</strong> Configured in Service Management module</li>
                                </ul>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
            
            <?php include '../includes/footer.php'; ?>
    <!-- JavaScript for Doctor Fee Management -->
    <script>
        // Global variable to store current currency symbol
        window.currencySymbol = '<?php echo $currency_symbol; ?>';
        
        // Global variables to store accumulated data
        window.allDoctors = {};  // Store doctors by department_id
        window.allDoctorServiceFees = {};  // Store doctor service fees
        
        function loadDoctorsByDepartment() {
            const departmentId = $('#department_select').val();
            
            if (!departmentId) {
                $('#doctors_content').hide();
                return;
            }
            
            // Check if this department is already loaded
            if (window.allDoctors[departmentId]) {
                rebuildTableWithAccumulatedData();
                const deptName = $('#department_select option:selected').text().split('(')[0].trim();
                showNotification(`Displaying cached data for ${deptName}`, 'info');
                return;
            }
            
            // Show loading indicator
            $('#doctors_loading').show();
            $('#doctors_content').hide();
            
            $.post('doctors.php', {
                action: 'get_doctors_by_department',
                department_id: departmentId
            }, function(response) {
                $('#doctors_loading').hide();
                
                if (response.success) {
                    // Store doctors and fees for this department
                    window.allDoctors[departmentId] = response.doctors;
                    
                    if (!window.allDoctorServiceFees[departmentId]) {
                        window.allDoctorServiceFees[departmentId] = {};
                    }
                    window.allDoctorServiceFees[departmentId] = response.doctor_fees;
                    
                    // Rebuild table with accumulated data
                    rebuildTableWithAccumulatedData();
                    
                    // Show content
                    $('#doctors_content').show();
                    
                    // Update department indicators
                    updateDepartmentIndicators();
                    
                    // Show success notification
                    const deptName = $('#department_select option:selected').text().split('(')[0].trim();
                    showNotification(`Loaded ${response.doctors.length} doctors from ${deptName}`, 'success');
                    
                    // Initialize DataTable
                    if ($.fn.DataTable.isDataTable('#doctorsTable')) {
                        $('#doctorsTable').DataTable().destroy();
                    }
                    $('#doctorsTable').DataTable({
                        pageLength: 25,
                        responsive: true,
                        order: [[0, 'asc']],
                        columnDefs: [
                            { orderable: false, targets: [2, 3, 4, 5] }
                        ]
                    });
                    
                    // Reinitialize event handlers
                    initializeFeeInputHandlers();
                    
                } else {
                    showNotification('Error loading doctors: ' + response.message, 'error');
                }
            }, 'json').fail(function() {
                $('#doctors_loading').hide();
                showNotification('Network error occurred', 'error');
            });
        }
        
        function rebuildTableWithAccumulatedData() {
            // Combine all doctors from all loaded departments
            let combinedDoctors = [];
            let combinedFees = {};
            
            for (let deptId in window.allDoctors) {
                combinedDoctors = combinedDoctors.concat(window.allDoctors[deptId]);
                Object.assign(combinedFees, window.allDoctorServiceFees[deptId]);
            }
            
            // Build doctors table
            buildDoctorsTable(combinedDoctors, combinedFees);
            
            // Build registration services section
            buildRegistrationServicesSection(combinedDoctors, combinedFees);
            
            // Show content
            $('#doctors_content').show();
            
            // Update department indicators
            updateDepartmentIndicators();
        }
        
        function clearAllDoctors() {
            if (Object.keys(window.allDoctors).length === 0) {
                showNotification('No data to clear', 'info');
                return;
            }
            
            // Clear all accumulated data
            window.allDoctors = {};
            window.allDoctorServiceFees = {};
            
            // Reset department selection
            $('#department_select').val('');
            
            // Clear the table
            $('#doctors_content').hide();
            $('#registration_services_container').empty();
            
            // Reset counts
            $('#total_loaded_doctors').text('0');
            $('#loaded_departments_count').text('0');
            $('#filtered_count').text('0');
            $('#loaded_departments_list').hide();
            
            showNotification('All doctor records cleared', 'success');
        }
        
        function updateDepartmentIndicators() {
            const loadedDeptCount = Object.keys(window.allDoctors).length;
            $('#loaded_departments_count').text(loadedDeptCount);
            
            // Calculate total doctors count
            let totalDoctors = 0;
            let deptNames = [];
            for (let deptId in window.allDoctors) {
                const doctorCount = window.allDoctors[deptId].length;
                totalDoctors += doctorCount;
                const deptName = $('#department_select option[value="' + deptId + '"]').text().split('(')[0].trim();
                deptNames.push(`${deptName} (${doctorCount})`);
            }
            
            // Update total doctors count
            $('#total_loaded_doctors').text(totalDoctors);
            $('#filtered_count').text(totalDoctors);
            
            // Show department list if there are loaded departments
            if (deptNames.length > 0) {
                $('#dept_list_text').html(deptNames.join(', '));
                $('#loaded_departments_list').show();
            } else {
                $('#loaded_departments_list').hide();
            }
        }
        
        function filterDoctorTable() {
            const searchValue = $('#doctor_search').val().toLowerCase();
            
            if (!$.fn.DataTable.isDataTable('#doctorsTable')) {
                return;
            }
            
            $('#doctorsTable').DataTable().search(searchValue).draw();
        }
        
        function clearSearchFilter() {
            $('#doctor_search').val('');
            
            if ($.fn.DataTable.isDataTable('#doctorsTable')) {
                $('#doctorsTable').DataTable().search('').draw();
            }
            
            showNotification('Search filter cleared', 'info');
        }

        function buildDoctorsTable(doctors, doctorServiceFees) {
            let tableHtml = '';
            
            if (doctors.length === 0) {
                tableHtml = `
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-user-md fa-4x mb-3 opacity-50"></i>
                        <h5>No Doctors Found</h5>
                        <p>No active doctors found in the selected department(s).</p>
                    </div>
                `;
            } else {
                tableHtml = `
                    <div class="table-responsive">
                        <table id="doctorsTable" class="table table-hover table-striped">
                            <thead class="table-light">
                                <tr>
                                    <th><i class="fas fa-user-md me-1"></i>Doctor</th>
                                    <th><i class="fas fa-building me-1"></i>Department</th>
                                    <th><i class="fas fa-rupee-sign me-1"></i>Booking Fee</th>
                                    <th><i class="fas fa-rupee-sign me-1"></i>Consultation Fee</th>
                                    <th><i class="fas fa-rupee-sign me-1"></i>Follow-up Fee</th>
                                    <th><i class="fas fa-rupee-sign me-1"></i>Emergency Fee</th>
                                    <th class="text-center"><i class="fas fa-cog me-1"></i>Actions</th>
                                </tr>
                            </thead>
                            <tbody>`;
                
                doctors.forEach(doctor => {
                    const initials = doctor.first_name.charAt(0) + doctor.last_name.charAt(0);
                    const doctorFees = doctorServiceFees[doctor.id] || {};
                    
                    tableHtml += `
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar bg-primary text-white rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; font-weight: 600;">
                                        ${initials.toUpperCase()}
                                    </div>
                                    <div>
                                        <div class="fw-bold">${doctor.first_name} ${doctor.last_name}</div>
                                        <small class="text-muted"><i class="fas fa-id-badge me-1"></i>${doctor.employee_id}</small>
                                        ${doctor.medical_specialization ? `<br><small class="text-info"><i class="fas fa-stethoscope me-1"></i>${doctor.medical_specialization}</small>` : ''}
                                    </div>
                                </div>
                            </td>
                            <td>
                                ${doctor.department_name ? 
                                    `<span class="badge bg-gradient-primary">${doctor.department_name}</span>` : 
                                    '<span class="text-muted">—</span>'}
                            </td>
                            <td>
                                <div class="input-group input-group-sm" style="max-width: 150px;">
                                    <span class="input-group-text">${window.currencySymbol}</span>
                                    <input type="number" class="form-control fee-input" 
                                           data-doctor-id="${doctor.id}" data-fee-type="booking"
                                           value="${doctorFees.booking || ''}"
                                           placeholder="0.00" min="0" step="0.01">
                                </div>
                            </td>
                            <td>
                                <div class="input-group input-group-sm" style="max-width: 150px;">
                                    <span class="input-group-text">${window.currencySymbol}</span>
                                    <input type="number" class="form-control fee-input" 
                                           data-doctor-id="${doctor.id}" data-fee-type="consultation"
                                           value="${doctorFees.consultation || ''}"
                                           placeholder="0.00" min="0" step="0.01">
                                </div>
                            </td>
                            <td>
                                <div class="input-group input-group-sm" style="max-width: 150px;">
                                    <span class="input-group-text">${window.currencySymbol}</span>
                                    <input type="number" class="form-control fee-input" 
                                           data-doctor-id="${doctor.id}" data-fee-type="followup"
                                           value="${doctorFees.followup || ''}"
                                           placeholder="0.00" min="0" step="0.01">
                                </div>
                            </td>
                            <td>
                                <div class="input-group input-group-sm" style="max-width: 150px;">
                                    <span class="input-group-text">${window.currencySymbol}</span>
                                    <input type="number" class="form-control fee-input" 
                                           data-doctor-id="${doctor.id}" data-fee-type="emergency"
                                           value="${doctorFees.emergency || ''}"
                                           placeholder="0.00" min="0" step="0.01">
                                </div>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-success" onclick="saveDoctorFees(${doctor.id})" title="Save all fees for this doctor">
                                    <i class="fas fa-save me-1"></i>Save
                                </button>
                            </td>
                        </tr>`;
                });
                
                tableHtml += `
                            </tbody>
                        </table>
                    </div>
                `;
            }
            
            $('#doctors_table_container').html(tableHtml);
        }

        function buildRegistrationServicesSection(doctors, doctorServiceFees) {
            $('#registration_services_container').html(`
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-stethoscope me-2"></i>Registration Service Fees
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            Registration service fees will be configured here when available.
                        </div>
                    </div>
                </div>
            `);
        }

        function initializeFeeInputHandlers() {
            // Auto-save on blur for regular fees
            $('.fee-input').off('blur').on('blur', function() {
                const input = $(this);
                const doctorId = input.data('doctor-id');
                const feeType = input.data('fee-type');
                const amount = input.val();
                
                if (amount && amount > 0) {
                    updateFee(doctorId, feeType, amount);
                }
            });

            // Auto-save service fees on blur
            $('.service-fee-input').off('blur').on('blur', function() {
                const input = $(this);
                const doctorId = input.data('doctor-id');
                const serviceId = input.data('service-id');
                
                if (input.val() && input.val() > 0) {
                    saveServiceFee(doctorId, serviceId);
                }
            });
        }

        function updateFee(doctorId, feeType, amount) {
            $.post('doctors.php', {
                action: 'update_fee',
                doctor_id: doctorId,
                fee_type: feeType,
                amount: amount
            }, function(response) {
                if (response.success) {
                    showNotification('Fee updated successfully', 'success');
                } else {
                    showNotification('Error: ' + response.message, 'error');
                }
            }, 'json').fail(function() {
                showNotification('Network error occurred', 'error');
            });
        }

        function saveDoctorFees(doctorId) {
            const feeInputs = $(`input[data-doctor-id="${doctorId}"].fee-input`);
            let hasErrors = false;
            let savedCount = 0;
            
            feeInputs.each(function() {
                const input = $(this);
                const feeType = input.data('fee-type');
                const amount = input.val();
                
                if (amount && amount > 0) {
                    $.post('doctors.php', {
                        action: 'update_fee',
                        doctor_id: doctorId,
                        fee_type: feeType,
                        amount: amount
                    }, function(response) {
                        if (response.success) {
                            savedCount++;
                        } else {
                            hasErrors = true;
                            showNotification('Error updating ' + feeType + ' fee', 'error');
                        }
                    }, 'json').fail(function() {
                        hasErrors = true;
                    });
                }
            });
            
            setTimeout(() => {
                if (!hasErrors && savedCount > 0) {
                    showNotification(`${savedCount} fees saved successfully`, 'success');
                } else if (savedCount === 0) {
                    showNotification('No fees to save', 'info');
                }
            }, 500);
        }

        function saveServiceFee(doctorId, serviceId) {
            const consultationFee = $(`.service-fee-input[data-doctor-id="${doctorId}"][data-service-id="${serviceId}"][data-fee-type="consultation_fee"]`).val() || 0;
            const followUpFee = $(`.service-fee-input[data-doctor-id="${doctorId}"][data-service-id="${serviceId}"][data-fee-type="follow_up_fee"]`).val() || 0;
            const emergencyFee = $(`.service-fee-input[data-doctor-id="${doctorId}"][data-service-id="${serviceId}"][data-fee-type="emergency_fee"]`).val() || 0;
            
            $.post('doctors.php', {
                action: 'update_service_fee',
                doctor_id: doctorId,
                service_id: serviceId,
                consultation_fee: consultationFee,
                follow_up_fee: followUpFee,
                emergency_fee: emergencyFee
            }, function(response) {
                if (response.success) {
                    showNotification('Service fees updated successfully', 'success');
                } else {
                    showNotification('Error: ' + response.message, 'error');
                }
            }, 'json').fail(function() {
                showNotification('Network error occurred', 'error');
            });
        }
        
        function showNotification(message, type) {
            const alertClass = type === 'success' ? 'alert-success' : 
                             type === 'error' ? 'alert-danger' : 'alert-info';
            const icon = type === 'success' ? 'fa-check-circle' : 
                        type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
            
            const notification = $(`
                <div class="alert ${alertClass} alert-dismissible fade show position-fixed shadow-lg" 
                     style="top: 20px; right: 20px; z-index: 9999; min-width: 300px; max-width: 400px;">
                    <i class="fas ${icon} me-2"></i>${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            
            $('body').append(notification);
            
            setTimeout(() => {
                notification.alert('close');
            }, 3000);
        }
    </script>
</body>
</html>
