<?php
include '../../includes/initial.php';

// Check if employee ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: ' . url('hr/employees/index.php'));
    exit;
}

$employee_id = $_GET['id'];

// Get user info
$username = $_SESSION['username'] ?? 'Unknown';
$full_name = $_SESSION['full_name'] ?? 'Unknown User';
$position = $_SESSION['position'] ?? 'Staff';

try {
    $pdo = getDatabaseConnection();
    
    // Fetch employee data
    $stmt = $pdo->prepare("
        SELECT e.*, u.username, u.email as user_email, u.is_active as user_active
        FROM employees e 
        LEFT JOIN users u ON e.user_id = u.id 
        WHERE e.id = ?
    ");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch();
    
    if (!$employee) {
        header('Location: ' . url('hr/employees/index.php'));
        exit;
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Validate required fields
            $required_fields = ['first_name', 'last_name', 'email', 'phone', 'department_id', 'role_id'];
            foreach ($required_fields as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Please fill in all required fields.");
                }
            }
            
            // Validate email format
            if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Please enter a valid email address.");
            }
            
            // Check if email is already taken by another employee
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ? AND id != ?");
            $stmt->execute([$_POST['email'], $employee_id]);
            if ($stmt->fetch()) {
                throw new Exception("An employee with this email already exists.");
            }
            
            // Handle file upload for profile picture
            $profile_picture = $employee['profile_picture'];
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../../uploads/employees/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $new_filename = 'employee_' . $employee_id . '_' . time() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                        // Delete old profile picture if it exists
                        if ($profile_picture && file_exists('../../' . $profile_picture)) {
                            unlink('../../' . $profile_picture);
                        }
                        $profile_picture = 'uploads/employees/' . $new_filename;
                    }
                }
            }
            
            // Process medical specializations
            $medical_specializations = '';
            if (isset($_POST['medical_specializations']) && is_array($_POST['medical_specializations'])) {
                $medical_specializations = implode(',', $_POST['medical_specializations']);
            }
            
            // Generate slug from salutation, first name, middle name, last name
            $slug_parts = array_filter([
                str_replace('.', '', trim($_POST['salutation'] ?? '')),
                trim($_POST['first_name'] ?? ''),
                trim($_POST['middle_name'] ?? ''),
                trim($_POST['last_name'] ?? '')
            ]);
            $employee_slug = strtolower(implode('-', $slug_parts));
            $employee_slug = preg_replace('/[^a-z0-9-]/', '-', $employee_slug);
            $employee_slug = preg_replace('/-+/', '-', $employee_slug);
            $employee_slug = trim($employee_slug, '-');
            
            // Ensure slug is unique (excluding current employee)
            $base_slug = $employee_slug;
            $counter = 1;
            while (true) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE slug = ? AND id != ?");
                $stmt->execute([$employee_slug, $employee_id]);
                if ($stmt->fetchColumn() == 0) break;
                $employee_slug = $base_slug . '-' . $counter++;
            }
            
            // Update employee record
            $sql = "UPDATE employees SET 
                device_id = ?, salutation = ?, first_name = ?, middle_name = ?, last_name = ?, slug = ?, email = ?, phone = ?, 
                emergency_contact_name = ?, emergency_contact_phone = ?, emergency_contact_relationship = ?,
                date_of_birth = ?, gender = ?, marital_status = ?, nationality = ?, religion = ?,
                permanent_address = ?, current_address = ?, city = ?, postal_code = ?,
                municipality_id = ?, district_id = ?, province_id = ?, ward_no = ?,
                department_id = ?, sub_department_id = ?, role_id = ?, position_id = ?, hire_date = ?, employment_type = ?, work_schedule = ?,
                basic_salary = ?, salary_currency = ?, bank_name = ?, bank_account_number = ?, 
                tax_id_number = ?, social_security_number = ?,
                blood_group = ?,
                medical_license_number = ?, medical_license_expiry = ?,
                medical_specialization = ?, medical_subspecialty = ?,
                is_doctor = ?, highest_education = ?,
                profile_picture = ?, notes = ?, status = ?, updated_at = NOW()
                WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $_POST['device_id'] ?? null,
                $_POST['salutation'] ?: null,
                $_POST['first_name'], $_POST['middle_name'] ?? null, $_POST['last_name'], $employee_slug, $_POST['email'], $_POST['phone'],
                $_POST['emergency_contact_name'] ?? null, $_POST['emergency_contact_phone'] ?? null, $_POST['emergency_contact_relationship'] ?? null,
                $_POST['date_of_birth'] ?: null, $_POST['gender'] ?? null, $_POST['marital_status'] ?? null, $_POST['nationality'] ?? null, $_POST['religion'] ?? null,
                $_POST['permanent_address'] ?? null, $_POST['current_address'] ?? null, $_POST['city'] ?? null, $_POST['postal_code'] ?? null,
                $_POST['location_municipality'] ?: null, $_POST['location_district'] ?: null, $_POST['location_province'] ?: null, $_POST['ward_no'] ?? null,
                $_POST['department_id'], $_POST['sub_department_id'] ?: null, $_POST['role_id'], $_POST['position_id'] ?: null, $_POST['hire_date'] ?: null, $_POST['employment_type'] ?? null, $_POST['work_schedule'] ?? null,
                $_POST['basic_salary'] ?: null, $_POST['salary_currency'] ?? 'NPR', $_POST['bank_name'] ?? null, $_POST['bank_account_number'] ?? null,
                $_POST['tax_id_number'] ?? null, $_POST['social_security_number'] ?? null,
                $_POST['blood_group'] ?? null,
                $_POST['medical_license_number'] ?? null, $_POST['medical_license_expiry'] ?: null,
                $medical_specializations, $_POST['medical_subspecialty'] ?? null,
                isset($_POST['is_doctor']) ? 1 : 0, $_POST['highest_education'] ?? null,
                $profile_picture, $_POST['notes'] ?? null, $_POST['status'] ?? 'active',
                $employee_id
            ]);
            
            // Update user account if exists
            if ($employee['user_id']) {
                $stmt = $pdo->prepare("UPDATE users SET email = ?, full_name = ?, is_active = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['email'],
                    $_POST['first_name'] . ' ' . $_POST['last_name'],
                    $_POST['status'] === 'active' ? 1 : 0,
                    $employee['user_id']
                ]);
            }
            
            // Handle Education Data
            if (isset($_POST['education_program']) && is_array($_POST['education_program'])) {
                // Delete existing education records
                $stmt = $pdo->prepare("DELETE FROM employee_education WHERE employee_id = ?");
                $stmt->execute([$employee_id]);
                
                // Insert new education records
                $stmt = $pdo->prepare("
                    INSERT INTO employee_education 
                    (employee_id, program_name, degree_name, degree_type, institution_name, additional_info, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                
                foreach ($_POST['education_program'] as $index => $program) {
                    $institution = $_POST['education_institution'][$index] ?? '';
                    $additional = $_POST['education_additional'][$index] ?? '';
                    
                    // Only insert if both program and institution are provided
                    if (!empty(trim($program)) && !empty(trim($institution))) {
                        $stmt->execute([
                            $employee_id,
                            trim($program),              // program_name
                            trim($program),              // degree_name (use program name)
                            'other',                     // degree_type (default to 'other')
                            trim($institution),
                            trim($additional)
                        ]);
                    }
                }
            }
            
            // Handle Employment History Data
            if (isset($_POST['prev_hospital']) && is_array($_POST['prev_hospital'])) {
                // Delete existing employment history records
                $stmt = $pdo->prepare("DELETE FROM employee_employment_history WHERE employee_id = ?");
                $stmt->execute([$employee_id]);
                
                // Insert new employment history records
                $stmt = $pdo->prepare("
                    INSERT INTO employee_employment_history 
                    (employee_id, hospital_institution, position, start_date, end_date, reference_name, reference_contact, reference_relationship, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                foreach ($_POST['prev_hospital'] as $index => $hospital) {
                    $position = $_POST['prev_position'][$index] ?? '';
                    $start_date = $_POST['prev_start_date'][$index] ?? null;
                    $end_date = $_POST['prev_end_date'][$index] ?? null;
                    $ref_name = $_POST['ref_name'][$index] ?? '';
                    $ref_contact = $_POST['ref_contact'][$index] ?? '';
                    $ref_relationship = $_POST['ref_relationship'][$index] ?? '';
                    
                    // Only insert if hospital name is provided
                    if (!empty(trim($hospital))) {
                        $stmt->execute([
                            $employee_id,
                            trim($hospital),
                            trim($position),
                            !empty($start_date) ? $start_date : null,
                            !empty($end_date) ? $end_date : null,
                            trim($ref_name),
                            trim($ref_contact),
                            trim($ref_relationship)
                        ]);
                    }
                }
            }
            
            $pdo->commit();
            $success_message = "Employee updated successfully!";
            
            // Refresh employee data
            $stmt = $pdo->prepare("
                SELECT e.*, u.username, u.email as user_email, u.is_active as user_active
                FROM employees e 
                LEFT JOIN users u ON e.user_id = u.id 
                WHERE e.id = ?
            ");
            $stmt->execute([$employee_id]);
            $employee = $stmt->fetch();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "Error updating employee: " . $e->getMessage();
        }
    }
    
    // Fetch parent departments only (main departments, not sub-departments/rooms)
    $stmt = $pdo->query("SELECT id, name, short_name FROM departments WHERE parent_id IS NULL AND status = 'active' AND deleted_at IS NULL ORDER BY name");
    $departments = $stmt->fetchAll();
    
    // Fetch sub-departments for the current employee's department
    $sub_departments = [];
    if (!empty($employee['department_id'])) {
        $stmt = $pdo->prepare("SELECT id, name, short_name FROM departments WHERE parent_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY name");
        $stmt->execute([$employee['department_id']]);
        $sub_departments = $stmt->fetchAll();
    }
    
    // Fetch roles
    $stmt = $pdo->query("SELECT id, name FROM roles ORDER BY name");
    $roles = $stmt->fetchAll();
    
    // Fetch positions for dropdown
    $stmt = $pdo->query("SELECT id, position_name FROM positions WHERE is_active = 1 ORDER BY position_name");
    $positions_list = $stmt->fetchAll();
    
    // Fetch medical specializations
    $stmt = $pdo->query("SELECT * FROM medical_specializations ORDER BY name");
    $specializations = $stmt->fetchAll();
    
    // Fetch employee education records
    $stmt = $pdo->prepare("SELECT * FROM employee_education WHERE employee_id = ? ORDER BY id");
    $stmt->execute([$employee_id]);
    $education_records = $stmt->fetchAll();
    
    // Fetch employee employment history
    $stmt = $pdo->prepare("SELECT * FROM employee_employment_history WHERE employee_id = ? ORDER BY id");
    $stmt->execute([$employee_id]);
    $employment_records = $stmt->fetchAll();
    
    // Fetch countries from database for location dropdowns
    $stmt = $pdo->query("SELECT id, name FROM countries ORDER BY name");
    $db_countries = $stmt->fetchAll();
    
    // Convert employee's medical specializations to array
    $selected_specializations = [];
    if ($employee['medical_specialization']) {
        $selected_specializations = explode(',', $employee['medical_specialization']);
    }
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
    $departments = [];
    $roles = [];
    $specializations = [];
}
?>

<style>
        .form-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            border-left: 4px solid #007bff;
        }
        .section-title {
            color: #495057;
            font-weight: 600;
            margin-bottom: 20px;
            font-size: 1.1rem;
        }
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
        .specialization-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .form-check-input:checked {
            background-color: #007bff;
            border-color: #007bff;
        }
        .profile-preview {
            max-width: 150px;
            max-height: 150px;
            border-radius: 10px;
            object-fit: cover;
            border: 3px solid #e9ecef;
        }
    </style>

<!-- Page Header -->
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">Edit Employee</h3>
                            <h6 class="op-7 mb-2">Update employee information and medical credentials</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="<?php echo url('hr/employees/index.php'); ?>" class="btn btn-secondary btn-round me-2">
                                <i class="fa fa-arrow-left me-2"></i>Back to Employee List
                            </a>
                            <a href="<?php echo url('hr/employees/view.php?id=' . $employee_id); ?>" class="btn btn-info btn-round">
                                <i class="fa fa-eye me-2"></i>View Employee
                            </a>
                        </div>
                    </div>

                    <!-- Alert Messages -->
                    <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Employee Form -->
                    <form method="POST" action="" enctype="multipart/form-data" id="employeeForm">
                        <div class="row">
                            <div class="col-md-8">
                                <!-- Personal Information -->
                                <div class="form-section">
                                    <h5 class="section-title"><i class="fas fa-user me-2"></i>Personal Information</h5>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="salutation" class="form-label">Salutation</label>
                                                <select class="form-control" id="salutation" name="salutation">
                                                    <option value="">Select</option>
                                                    <option value="Mr." <?php echo ($employee['salutation'] ?? '') === 'Mr.' ? 'selected' : ''; ?>>Mr.</option>
                                                    <option value="Mrs." <?php echo ($employee['salutation'] ?? '') === 'Mrs.' ? 'selected' : ''; ?>>Mrs.</option>
                                                    <option value="Ms." <?php echo ($employee['salutation'] ?? '') === 'Ms.' ? 'selected' : ''; ?>>Ms.</option>
                                                    <option value="Dr." <?php echo ($employee['salutation'] ?? '') === 'Dr.' ? 'selected' : ''; ?>>Dr.</option>
                                                    <option value="Dt." <?php echo ($employee['salutation'] ?? '') === 'Dt.' ? 'selected' : ''; ?>>Dt.</option>
                                                    <option value="PT" <?php echo ($employee['salutation'] ?? '') === 'PT' ? 'selected' : ''; ?>>PT</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="first_name" class="form-label required-field">First Name</label>
                                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                                       value="<?php echo htmlspecialchars($employee['first_name']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="middle_name" class="form-label">Middle Name</label>
                                                <input type="text" class="form-control" id="middle_name" name="middle_name" 
                                                       value="<?php echo htmlspecialchars($employee['middle_name'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="last_name" class="form-label required-field">Last Name</label>
                                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                                       value="<?php echo htmlspecialchars($employee['last_name']); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="email" class="form-label required-field">Email Address</label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?php echo htmlspecialchars($employee['email']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="phone" class="form-label required-field">Phone Number</label>
                                                <input type="tel" class="form-control" id="phone" name="phone" 
                                                       value="<?php echo htmlspecialchars($employee['phone']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="device_id" class="form-label">Device ID</label>
                                                <input type="text" class="form-control" id="device_id" name="device_id" 
                                                       value="<?php echo htmlspecialchars($employee['device_id'] ?? ''); ?>"
                                                       placeholder="Biometric/Attendance ID">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="date_of_birth" class="form-label">Date of Birth</label>
                                                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                                       value="<?php echo $employee['date_of_birth']; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="gender" class="form-label">Gender</label>
                                                <select class="form-control" id="gender" name="gender">
                                                    <option value="">Select Gender</option>
                                                    <option value="male" <?php echo $employee['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                                    <option value="female" <?php echo $employee['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                                    <option value="other" <?php echo $employee['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="marital_status" class="form-label">Marital Status</label>
                                                <select class="form-control" id="marital_status" name="marital_status">
                                                    <option value="">Select Status</option>
                                                    <option value="single" <?php echo $employee['marital_status'] === 'single' ? 'selected' : ''; ?>>Single</option>
                                                    <option value="married" <?php echo $employee['marital_status'] === 'married' ? 'selected' : ''; ?>>Married</option>
                                                    <option value="divorced" <?php echo $employee['marital_status'] === 'divorced' ? 'selected' : ''; ?>>Divorced</option>
                                                    <option value="widowed" <?php echo $employee['marital_status'] === 'widowed' ? 'selected' : ''; ?>>Widowed</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="nationality" class="form-label">Nationality</label>
                                                <select class="form-control" id="nationality" name="nationality">
                                                    <option value="">Select Nationality</option>
                                                    <?php foreach ($countries as $country): ?>
                                                    <option value="<?php echo $country; ?>" <?php echo $employee['nationality'] === $country ? 'selected' : ''; ?>>
                                                        <?php echo $country; ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="religion" class="form-label">Religion</label>
                                                <input type="text" class="form-control" id="religion" name="religion" 
                                                       value="<?php echo htmlspecialchars($employee['religion']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Address Information -->
                                <div class="form-section">
                                    <h5 class="section-title"><i class="fas fa-map-marker-alt me-2"></i>Address Information</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="permanent_address" class="form-label">Permanent Address</label>
                                                <textarea class="form-control" id="permanent_address" name="permanent_address" rows="3"><?php echo htmlspecialchars($employee['permanent_address']); ?></textarea>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="current_address" class="form-label">Current Address</label>
                                                <textarea class="form-control" id="current_address" name="current_address" rows="3"><?php echo htmlspecialchars($employee['current_address']); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="location_country" class="form-label">Country</label>
                                                <select class="form-control location-country" id="location_country" name="location_country">
                                                    <option value="">Select Country</option>
                                                    <?php foreach ($db_countries as $c): ?>
                                                    <option value="<?php echo $c['id']; ?>" <?php echo ($employee['country'] == $c['name'] || (empty($employee['country']) && $c['name'] == 'Nepal')) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($c['name']); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="location_municipality" class="form-label">Municipality</label>
                                                <select class="form-control location-municipality" id="location_municipality" name="location_municipality">
                                                    <option value="">Select Municipality</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="ward_no" class="form-label">Ward No.</label>
                                                <input type="text" class="form-control" id="ward_no" name="ward_no" 
                                                       value="<?php echo htmlspecialchars($employee['ward_no'] ?? ''); ?>"
                                                       placeholder="Ward number">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="location_province" class="form-label">Province/State</label>
                                                <select class="form-control location-province" id="location_province" name="location_province">
                                                    <option value="">Select Province</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="location_district" class="form-label">District</label>
                                                <select class="form-control location-district" id="location_district" name="location_district">
                                                    <option value="">Select District</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="city" class="form-label">City/Town/Village</label>
                                                <input type="text" class="form-control" id="city" name="city" 
                                                       value="<?php echo htmlspecialchars($employee['city']); ?>"
                                                       placeholder="Enter city, town or village name">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="postal_code" class="form-label">Postal Code</label>
                                                <input type="text" class="form-control" id="postal_code" name="postal_code" 
                                                       value="<?php echo htmlspecialchars($employee['postal_code']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Emergency Contact -->
                                <div class="form-section">
                                    <h5 class="section-title"><i class="fas fa-phone-alt me-2"></i>Emergency Contact</h5>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="emergency_contact_name" class="form-label">Contact Name</label>
                                                <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name" 
                                                       value="<?php echo htmlspecialchars($employee['emergency_contact_name']); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="emergency_contact_phone" class="form-label">Contact Phone</label>
                                                <input type="tel" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" 
                                                       value="<?php echo htmlspecialchars($employee['emergency_contact_phone']); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="emergency_contact_relationship" class="form-label">Relationship</label>
                                                <input type="text" class="form-control" id="emergency_contact_relationship" name="emergency_contact_relationship" 
                                                       value="<?php echo htmlspecialchars($employee['emergency_contact_relationship']); ?>" 
                                                       placeholder="e.g., Spouse, Parent, Sibling">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Employment Information -->
                                <div class="form-section">
                                    <h5 class="section-title"><i class="fas fa-briefcase me-2"></i>Employment Information</h5>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="department_id" class="form-label required-field">Department</label>
                                                <select class="form-control select2-department" id="department_id" name="department_id" required>
                                                    <option value="">Select Department</option>
                                                    <?php foreach ($departments as $dept): ?>
                                                    <option value="<?php echo $dept['id']; ?>" 
                                                            <?php echo $employee['department_id'] == $dept['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($dept['name']); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="sub_department_id" class="form-label">Sub Department / Unit</label>
                                                <select class="form-control" id="sub_department_id" name="sub_department_id">
                                                    <option value="">Select Sub Department</option>
                                                    <?php foreach ($sub_departments as $sub_dept): ?>
                                                    <option value="<?php echo $sub_dept['id']; ?>" 
                                                            <?php echo ($employee['sub_department_id'] ?? '') == $sub_dept['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($sub_dept['name']); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="role_id" class="form-label required-field">User Role</label>
                                                <select class="form-control select2-role" id="role_id" name="role_id" required>
                                                    <option value="">Select User Role</option>
                                                    <?php foreach ($roles as $role): ?>
                                                    <option value="<?php echo $role['id']; ?>" 
                                                            <?php echo $employee['role_id'] == $role['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($role['name']); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="position_id" class="form-label">Position</label>
                                                <select class="form-control select2-position" id="position_id" name="position_id">
                                                    <option value="">Select Position</option>
                                                    <?php foreach ($positions_list as $pos): ?>
                                                    <option value="<?php echo $pos['id']; ?>" 
                                                            <?php echo ($employee['position_id'] ?? '') == $pos['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($pos['position_name']); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="hire_date" class="form-label">Hire Date</label>
                                                <input type="date" class="form-control" id="hire_date" name="hire_date" 
                                                       value="<?php echo $employee['hire_date']; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="employment_type" class="form-label">Employment Type</label>
                                                <select class="form-control" id="employment_type" name="employment_type">
                                                    <option value="">Select Type</option>
                                                    <option value="permanent" <?php echo $employee['employment_type'] === 'permanent' ? 'selected' : ''; ?>>Permanent</option>
                                                    <option value="contract" <?php echo $employee['employment_type'] === 'contract' ? 'selected' : ''; ?>>Contract</option>
                                                    <option value="temporary" <?php echo $employee['employment_type'] === 'temporary' ? 'selected' : ''; ?>>Temporary</option>
                                                    <option value="intern" <?php echo $employee['employment_type'] === 'intern' ? 'selected' : ''; ?>>Intern</option>
                                                    <option value="consultant" <?php echo $employee['employment_type'] === 'consultant' ? 'selected' : ''; ?>>Consultant</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="work_schedule" class="form-label">Work Schedule</label>
                                                <select class="form-control" id="work_schedule" name="work_schedule">
                                                    <option value="">Select Schedule</option>
                                                    <option value="full_time" <?php echo $employee['work_schedule'] === 'full_time' ? 'selected' : ''; ?>>Full Time</option>
                                                    <option value="part_time" <?php echo $employee['work_schedule'] === 'part_time' ? 'selected' : ''; ?>>Part Time</option>
                                                    <option value="flexible" <?php echo $employee['work_schedule'] === 'flexible' ? 'selected' : ''; ?>>Flexible</option>
                                                    <option value="shift_based" <?php echo $employee['work_schedule'] === 'shift_based' ? 'selected' : ''; ?>>Shift Based</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="basic_salary" class="form-label">Basic Salary</label>
                                                <input type="number" class="form-control" id="basic_salary" name="basic_salary" 
                                                       value="<?php echo $employee['basic_salary']; ?>" step="0.01" min="0">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="salary_currency" class="form-label">Currency</label>
                                                <select class="form-control" id="salary_currency" name="salary_currency">
                                                    <option value="NPR" <?php echo $employee['salary_currency'] === 'NPR' ? 'selected' : ''; ?>>NPR (Nepalese Rupee)</option>
                                                    <option value="USD" <?php echo $employee['salary_currency'] === 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                                                    <option value="EUR" <?php echo $employee['salary_currency'] === 'EUR' ? 'selected' : ''; ?>>EUR (Euro)</option>
                                                    <option value="GBP" <?php echo $employee['salary_currency'] === 'GBP' ? 'selected' : ''; ?>>GBP (British Pound)</option>
                                                    <option value="INR" <?php echo $employee['salary_currency'] === 'INR' ? 'selected' : ''; ?>>INR (Indian Rupee)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Medical Professional Information -->
                                <div class="form-section">
                                    <h5 class="section-title"><i class="fas fa-stethoscope me-2"></i>Medical Professional Information</h5>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        Fill this section only for medical professionals (doctors, nurses, technicians, etc.)
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="is_doctor" name="is_doctor" value="1" 
                                                           <?php echo ($employee['is_doctor'] == 1) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="is_doctor">
                                                        <strong>Mark as Doctor</strong>
                                                        <small class="d-block text-muted">Enable this to show this employee in the doctor listing for appointment bookings</small>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="medical_license_number" class="form-label">Medical License Number</label>
                                                <input type="text" class="form-control" id="medical_license_number" name="medical_license_number" 
                                                       value="<?php echo htmlspecialchars($employee['medical_license_number']); ?>">
                                                <small class="text-muted">For doctors, enter NMC Registration Number</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="medical_license_expiry" class="form-label">Medical License Expiry Date</label>
                                                <input type="date" class="form-control" id="medical_license_expiry" name="medical_license_expiry" 
                                                       value="<?php echo $employee['medical_license_expiry']; ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Medical Specializations</label>
                                        <select class="form-control select2-specialization" id="medical_specializations" name="medical_specializations[]" multiple>
                                            <?php 
                                            $emp_specs = $employee['medical_specialization'] ? explode(',', $employee['medical_specialization']) : [];
                                            foreach ($specializations as $spec): 
                                                $selected = in_array($spec['id'], $selected_specializations) || in_array($spec['name'], $emp_specs) ? 'selected' : '';
                                            ?>
                                            <option value="<?php echo $spec['id']; ?>" <?php echo $selected; ?>>
                                                <?php echo htmlspecialchars($spec['name']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="form-text text-muted">Search and select multiple specializations</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="medical_subspecialty" class="form-label">Subspecialty (if any)</label>
                                        <input type="text" class="form-control" id="medical_subspecialty" name="medical_subspecialty" 
                                               value="<?php echo htmlspecialchars($employee['medical_subspecialty'] ?? ''); ?>"
                                               placeholder="e.g., DM Pulmonology Critical Care & Sleep Medicine">
                                        <small class="form-text text-muted">Enter specific subspecialty or advanced specialization</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="highest_education" class="form-label">Highest Medical Education</label>
                                        <input type="text" class="form-control" id="highest_education" name="highest_education" 
                                               value="<?php echo htmlspecialchars($employee['highest_education'] ?? ''); ?>"
                                               placeholder="e.g., MBBS, MD, MS, PhD in Medicine">
                                        <small class="form-text text-muted">Primary qualification displayed on doctor profile</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="other_certifications" class="form-label">Other Certifications</label>
                                        <textarea class="form-control" id="other_certifications" name="other_certifications" rows="3"><?php echo htmlspecialchars($employee['other_certifications'] ?? ''); ?></textarea>
                                    </div>
                                </div>

                                <!-- Education & Qualifications -->
                                <div class="form-section">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="section-title mb-0"><i class="fas fa-graduation-cap me-2"></i>Education & Qualifications</h5>
                                        <button type="button" class="btn btn-sm btn-primary" onclick="addEducationRow()">
                                            <i class="fas fa-plus me-1"></i>Add Another
                                        </button>
                                    </div>
                                    <div id="educationContainer">
                                        <?php if (empty($education_records)): ?>
                                        <!-- Default empty entry -->
                                        <div class="education-entry mb-3 p-3 border rounded">
                                            <div class="row">
                                                <div class="col-md-5">
                                                    <div class="form-group">
                                                        <label class="form-label">Program Name <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="education_program[]" 
                                                               placeholder="e.g., MBBS, MD, Bachelor in Nursing" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-5">
                                                    <div class="form-group">
                                                        <label class="form-label">Institution Name <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="education_institution[]" 
                                                               placeholder="e.g., Tribhuvan University" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2 d-flex align-items-end">
                                                    <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeEducationRow(this)" style="display:none;">
                                                        <i class="fas fa-trash"></i> Remove
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="row mt-2">
                                                <div class="col-md-12">
                                                    <div class="form-group">
                                                        <label class="form-label">Additional Information</label>
                                                        <textarea class="form-control" name="education_additional[]" rows="2" 
                                                                  placeholder="Year of completion, specialization, honors, etc."></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php else: ?>
                                        <!-- Existing education records -->
                                        <?php foreach ($education_records as $index => $edu): ?>
                                        <div class="education-entry mb-3 p-3 border rounded">
                                            <div class="row">
                                                <div class="col-md-5">
                                                    <div class="form-group">
                                                        <label class="form-label">Program Name <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="education_program[]" 
                                                               value="<?php echo htmlspecialchars($edu['program_name']); ?>"
                                                               placeholder="e.g., MBBS, MD, Bachelor in Nursing" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-5">
                                                    <div class="form-group">
                                                        <label class="form-label">Institution Name <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="education_institution[]" 
                                                               value="<?php echo htmlspecialchars($edu['institution_name']); ?>"
                                                               placeholder="e.g., Tribhuvan University" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2 d-flex align-items-end">
                                                    <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeEducationRow(this)" 
                                                            style="display:<?php echo $index === 0 && count($education_records) === 1 ? 'none' : 'block'; ?>;">
                                                        <i class="fas fa-trash"></i> Remove
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="row mt-2">
                                                <div class="col-md-12">
                                                    <div class="form-group">
                                                        <label class="form-label">Additional Information</label>
                                                        <textarea class="form-control" name="education_additional[]" rows="2" 
                                                                  placeholder="Year of completion, specialization, honors, etc."><?php echo htmlspecialchars($edu['additional_info']); ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Previous Employment & References -->
                                <div class="form-section">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="section-title mb-0"><i class="fas fa-history me-2"></i>Previous Employment & References</h5>
                                        <button type="button" class="btn btn-sm btn-primary" onclick="addEmploymentRow()">
                                            <i class="fas fa-plus me-1"></i>Add Another
                                        </button>
                                    </div>
                                    <div id="employmentContainer">
                                    <?php if (!empty($employment_records)): ?>
                                        <?php foreach ($employment_records as $index => $record): ?>
                                        <div class="employment-row mb-3 p-3 border rounded">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="mb-0">Previous Employment #<?php echo $index + 1; ?></h6>
                                                <button type="button" class="btn btn-sm btn-danger" onclick="removeEmploymentRow(this)" <?php echo $index === 0 ? 'style="display:none;"' : ''; ?>>
                                                    <i class="fas fa-times"></i> Remove
                                                </button>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Hospital/Institution</label>
                                                        <input type="text" class="form-control" name="prev_hospital[]" 
                                                               value="<?php echo htmlspecialchars($record['hospital_institution']); ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Position</label>
                                                        <input type="text" class="form-control" name="prev_position[]" 
                                                               value="<?php echo htmlspecialchars($record['position']); ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Start Date</label>
                                                        <input type="date" class="form-control" name="prev_start_date[]" 
                                                               value="<?php echo $record['start_date']; ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">End Date</label>
                                                        <input type="date" class="form-control" name="prev_end_date[]" 
                                                               value="<?php echo $record['end_date']; ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Reference Name</label>
                                                        <input type="text" class="form-control" name="ref_name[]" 
                                                               value="<?php echo htmlspecialchars($record['reference_name']); ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Reference Contact</label>
                                                        <input type="text" class="form-control" name="ref_contact[]" 
                                                               value="<?php echo htmlspecialchars($record['reference_contact']); ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Reference Relationship</label>
                                                        <input type="text" class="form-control" name="ref_relationship[]" 
                                                               value="<?php echo htmlspecialchars($record['reference_relationship']); ?>" 
                                                               placeholder="e.g., Former Supervisor">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="employment-row mb-3 p-3 border rounded">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="mb-0">Previous Employment #1</h6>
                                                <button type="button" class="btn btn-sm btn-danger" onclick="removeEmploymentRow(this)" style="display:none;">
                                                    <i class="fas fa-times"></i> Remove
                                                </button>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Hospital/Institution</label>
                                                        <input type="text" class="form-control" name="prev_hospital[]">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Position</label>
                                                        <input type="text" class="form-control" name="prev_position[]">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Start Date</label>
                                                        <input type="date" class="form-control" name="prev_start_date[]">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">End Date</label>
                                                        <input type="date" class="form-control" name="prev_end_date[]">
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Reference Name</label>
                                                        <input type="text" class="form-control" name="ref_name[]">
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Reference Contact</label>
                                                        <input type="text" class="form-control" name="ref_contact[]">
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Reference Relationship</label>
                                                        <input type="text" class="form-control" name="ref_relationship[]" 
                                                               placeholder="e.g., Former Supervisor">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Health & Medical Information -->
                                <div class="form-section">
                                    <h5 class="section-title"><i class="fas fa-heartbeat me-2"></i>Health Information</h5>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="blood_group" class="form-label">Blood Group</label>
                                                <select class="form-control" id="blood_group" name="blood_group">
                                                    <option value="">Select Blood Group</option>
                                                    <option value="A+" <?php echo $employee['blood_group'] === 'A+' ? 'selected' : ''; ?>>A+</option>
                                                    <option value="A-" <?php echo $employee['blood_group'] === 'A-' ? 'selected' : ''; ?>>A-</option>
                                                    <option value="B+" <?php echo $employee['blood_group'] === 'B+' ? 'selected' : ''; ?>>B+</option>
                                                    <option value="B-" <?php echo $employee['blood_group'] === 'B-' ? 'selected' : ''; ?>>B-</option>
                                                    <option value="AB+" <?php echo $employee['blood_group'] === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                                    <option value="AB-" <?php echo $employee['blood_group'] === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                                    <option value="O+" <?php echo $employee['blood_group'] === 'O+' ? 'selected' : ''; ?>>O+</option>
                                                    <option value="O-" <?php echo $employee['blood_group'] === 'O-' ? 'selected' : ''; ?>>O-</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="allergies" class="form-label">Known Allergies</label>
                                                <input type="text" class="form-control" id="allergies" name="allergies" 
                                                       value="<?php echo htmlspecialchars($employee['allergies'] ?? ''); ?>" 
                                                       placeholder="e.g., Penicillin, Peanuts">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="medical_conditions" class="form-label">Medical Conditions</label>
                                                <input type="text" class="form-control" id="medical_conditions" name="medical_conditions" 
                                                       value="<?php echo htmlspecialchars($employee['medical_conditions'] ?? ''); ?>" 
                                                       placeholder="Chronic conditions, if any">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Financial Information -->
                                <div class="form-section">
                                    <h5 class="section-title"><i class="fas fa-dollar-sign me-2"></i>Financial Information</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="bank_name" class="form-label">Bank Name</label>
                                                <input type="text" class="form-control" id="bank_name" name="bank_name" 
                                                       value="<?php echo htmlspecialchars($employee['bank_name']); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="bank_account_number" class="form-label">Bank Account Number</label>
                                                <input type="text" class="form-control" id="bank_account_number" name="bank_account_number" 
                                                       value="<?php echo htmlspecialchars($employee['bank_account_number']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="tax_id_number" class="form-label">Tax ID Number</label>
                                                <input type="text" class="form-control" id="tax_id_number" name="tax_id_number" 
                                                       value="<?php echo htmlspecialchars($employee['tax_id_number']); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="social_security_number" class="form-label">Social Security Number</label>
                                                <input type="text" class="form-control" id="social_security_number" name="social_security_number" 
                                                       value="<?php echo htmlspecialchars($employee['social_security_number']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Additional Notes -->
                                <div class="form-section">
                                    <h5 class="section-title"><i class="fas fa-sticky-note me-2"></i>Additional Notes</h5>
                                    <div class="form-group">
                                        <label for="notes" class="form-label">Notes</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="4" 
                                                  placeholder="Any additional information about the employee..."><?php echo htmlspecialchars($employee['notes']); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Sidebar -->
                            <div class="col-md-4">
                                <!-- Profile Picture -->
                                <div class="form-section">
                                    <h5 class="section-title"><i class="fas fa-camera me-2"></i>Profile Picture</h5>
                                    <?php if ($employee['profile_picture']): ?>
                                    <div class="text-center mb-3">
                                        <img src="<?php echo url($employee['profile_picture']); ?>" alt="Current Profile" class="profile-preview">
                                        <div class="mt-2">
                                            <small class="text-muted">Current Picture</small>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <div class="form-group">
                                        <label for="profile_picture" class="form-label">Upload New Picture</label>
                                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" 
                                               accept="image/*">
                                        <small class="form-text text-muted">Supported formats: JPG, PNG, GIF. Max size: 5MB</small>
                                    </div>
                                </div>

                                <!-- Employee Information Summary -->
                                <div class="form-section">
                                    <h5 class="section-title"><i class="fas fa-info me-2"></i>Employee Info</h5>
                                    <div class="mb-2">
                                        <strong>Employee ID:</strong> <?php echo htmlspecialchars($employee['employee_id']); ?>
                                    </div>
                                    <div class="mb-2">
                                        <strong>Created:</strong> <?php echo date('M j, Y', strtotime($employee['created_at'])); ?>
                                    </div>
                                    <?php if ($employee['updated_at']): ?>
                                    <div class="mb-2">
                                        <strong>Last Updated:</strong> <?php echo date('M j, Y g:i A', strtotime($employee['updated_at'])); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Action Buttons -->
                                <div class="form-section">
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="fas fa-save me-2"></i>Update Employee
                                        </button>
                                        <a href="<?php echo url('hr/employees/view.php?id=' . $employee_id); ?>" class="btn btn-outline-info">
                                            <i class="fas fa-eye me-2"></i>View Employee Details
                                        </a>
                                        <a href="<?php echo url('hr/employees/index.php'); ?>" class="btn btn-outline-secondary">
                                            <i class="fas fa-list me-2"></i>Back to Employee List
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

<script>
    // Wrap all initialization in a function that will be called after jQuery/Select2 are loaded
    function initEmployeeEditForm() {
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);

        // Form validation
        document.getElementById('employeeForm').addEventListener('submit', function(e) {
            const requiredFields = document.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                } else {
                    field.classList.remove('is-invalid');
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });

        // Medical license validation (removed non-existent fields)
        document.getElementById('medical_license_number').addEventListener('input', function() {
            const licenseNumber = this.value.trim();
            const expiryDate = document.getElementById('medical_license_expiry');

            if (licenseNumber) {
                expiryDate.setAttribute('required', 'required');
            } else {
                expiryDate.removeAttribute('required');
            }
        });

        // Initialize Select2 for searchable dropdowns
        $(document).ready(function() {
            $('.select2-department').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search and select department',
                allowClear: true
            });
            
            // Initialize sub-department select2
            $('#sub_department_id').select2({
                theme: 'bootstrap-5',
                placeholder: 'Select Sub Department',
                allowClear: true
            });
            
            // Load sub-departments when department changes
            $('#department_id').on('change', function() {
                var departmentId = $(this).val();
                var $subDept = $('#sub_department_id');
                
                // Clear current options
                $subDept.empty().append('<option value="">Select Sub Department</option>');
                
                if (departmentId) {
                    // Fetch sub-departments via AJAX
                    $.ajax({
                        url: '<?php echo url("hr/employees/ajax/get_sub_departments.php"); ?>',
                        type: 'GET',
                        data: { parent_id: departmentId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success && response.data.length > 0) {
                                $.each(response.data, function(index, dept) {
                                    $subDept.append(
                                        $('<option></option>').val(dept.id).text(dept.name)
                                    );
                                });
                            }
                            $subDept.trigger('change');
                        },
                        error: function() {
                            console.error('Error loading sub-departments');
                        }
                    });
                }
            });
            
            $('.select2-role').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search and select user role',
                allowClear: true
            });
            
            $('.select2-position').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search and select position',
                allowClear: true
            });
            
            $('.select2-specialization').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search and select specializations',
                allowClear: true
            });
            
            // Initialize Select2 for location dropdowns
            $('#location_country').select2({
                theme: 'bootstrap-5',
                placeholder: 'Select Country',
                allowClear: true,
                width: '100%'
            });
            
            $('#location_municipality').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search Municipality...',
                allowClear: true,
                width: '100%'
            });
            
            $('#location_province').select2({
                theme: 'bootstrap-5',
                placeholder: 'Select Province',
                allowClear: true,
                width: '100%'
            });
            
            $('#location_district').select2({
                theme: 'bootstrap-5',
                placeholder: 'Select District',
                allowClear: true,
                width: '100%'
            });
            
            // Re-initialize Select2 helper function
            function reinitializeSelect2(selector, placeholder) {
                if ($(selector).hasClass('select2-hidden-accessible')) {
                    $(selector).select2('destroy');
                }
                $(selector).next('.select2-container').remove();
                $(selector).select2({
                    theme: 'bootstrap-5',
                    placeholder: placeholder,
                    allowClear: true,
                    width: '100%'
                });
            }
            
            // Country change handler - Municipality-first approach
            $('#location_country').on('change', function() {
                var countryId = $(this).val();
                
                // Clear all dependent dropdowns
                $('#location_municipality, #location_province, #location_district').html('<option value="">Loading...</option>');
                reinitializeSelect2('#location_municipality', 'Search Municipality...');
                reinitializeSelect2('#location_province', 'Select Province');
                reinitializeSelect2('#location_district', 'Select District');
                
                if (countryId) {
                    // Load provinces and municipalities for the country
                    $.when(
                        $.ajax({
                            url: '<?php echo url("api/locations/get_provinces.php"); ?>',
                            type: 'GET',
                            data: { country_id: countryId },
                            dataType: 'json'
                        }),
                        $.ajax({
                            url: '<?php echo url("api/locations/get_municipalities_by_country.php"); ?>',
                            type: 'GET',
                            data: { country_id: countryId },
                            dataType: 'json'
                        })
                    ).done(function(provinceResponse, municipalityResponse) {
                        var provinces = provinceResponse[0];
                        var municipalities = municipalityResponse[0];
                        
                        // Populate provinces dropdown
                        var provinceOptions = '<option value="">Select Province</option>';
                        if (Array.isArray(provinces)) {
                            $.each(provinces, function(i, province) {
                                provinceOptions += '<option value="' + province.province_id + '">' + province.province_name + '</option>';
                            });
                        }
                        $('#location_province').html(provinceOptions);
                        reinitializeSelect2('#location_province', 'Select Province');
                        
                        // Populate municipalities dropdown with location data attributes
                        var municipalityOptions = '<option value="">Select Municipality</option>';
                        if (Array.isArray(municipalities)) {
                            $.each(municipalities, function(i, m) {
                                municipalityOptions += '<option value="' + m.municipality_id + '" ' +
                                    'data-district-id="' + m.district_id + '" ' +
                                    'data-district-name="' + m.district_name + '" ' +
                                    'data-province-id="' + m.province_id + '" ' +
                                    'data-province-name="' + m.province_name + '">' + m.municipality_name + '</option>';
                            });
                        }
                        $('#location_municipality').html(municipalityOptions);
                        reinitializeSelect2('#location_municipality', 'Search Municipality...');
                        
                        // Clear districts initially
                        $('#location_district').html('<option value="">Select District</option>');
                        reinitializeSelect2('#location_district', 'Select District');
                        
                    }).fail(function() {
                        $('#location_municipality').html('<option value="">Error loading municipalities</option>');
                        $('#location_province').html('<option value="">Error loading provinces</option>');
                        $('#location_district').html('<option value="">Select District</option>');
                        reinitializeSelect2('#location_municipality', 'Search Municipality...');
                        reinitializeSelect2('#location_province', 'Select Province');
                        reinitializeSelect2('#location_district', 'Select District');
                    });
                } else {
                    $('#location_municipality').html('<option value="">Select Municipality</option>');
                    $('#location_province').html('<option value="">Select Province</option>');
                    $('#location_district').html('<option value="">Select District</option>');
                    reinitializeSelect2('#location_municipality', 'Search Municipality...');
                    reinitializeSelect2('#location_province', 'Select Province');
                    reinitializeSelect2('#location_district', 'Select District');
                }
            });
            
            // Municipality change handler - auto-fills province and district
            $('#location_municipality').on('change', function() {
                var selectedOption = $(this).find('option:selected');
                var municipalityId = $(this).val();
                
                if (municipalityId && selectedOption.length) {
                    var districtId = selectedOption.data('district-id');
                    var provinceId = selectedOption.data('province-id');
                    
                    // Auto-select province
                    if (provinceId) {
                        $('#location_province').val(provinceId).trigger('change.select2');
                        
                        // Load districts for the province and auto-select the correct district
                        $.ajax({
                            url: '<?php echo url("api/locations/get_districts.php"); ?>',
                            type: 'GET',
                            data: { province_id: provinceId },
                            dataType: 'json',
                            success: function(data) {
                                var options = '<option value="">Select District</option>';
                                if (Array.isArray(data)) {
                                    $.each(data, function(i, district) {
                                        var selected = district.district_id == districtId ? 'selected' : '';
                                        options += '<option value="' + district.district_id + '" ' + selected + '>' + district.district_name + '</option>';
                                    });
                                }
                                $('#location_district').html(options);
                                reinitializeSelect2('#location_district', 'Select District');
                            },
                            error: function() {
                                $('#location_district').html('<option value="">Error loading districts</option>');
                                reinitializeSelect2('#location_district', 'Select District');
                            }
                        });
                    }
                } else {
                    // Clear province and district if no municipality selected
                    $('#location_province').val('').trigger('change.select2');
                    $('#location_district').html('<option value="">Select District</option>');
                    reinitializeSelect2('#location_district', 'Select District');
                }
            });
            
            // Province change handler - loads districts for selected province
            $('#location_province').on('change', function() {
                var provinceId = $(this).val();
                
                // Only load districts if change wasn't triggered by municipality selection
                if (!$('#location_municipality').val()) {
                    $('#location_district').html('<option value="">Loading...</option>');
                    reinitializeSelect2('#location_district', 'Select District');
                    
                    if (provinceId) {
                        $.ajax({
                            url: '<?php echo url("api/locations/get_districts.php"); ?>',
                            type: 'GET',
                            data: { province_id: provinceId },
                            dataType: 'json',
                            success: function(data) {
                                var options = '<option value="">Select District</option>';
                                if (Array.isArray(data)) {
                                    $.each(data, function(i, district) {
                                        options += '<option value="' + district.district_id + '">' + district.district_name + '</option>';
                                    });
                                }
                                $('#location_district').html(options);
                                reinitializeSelect2('#location_district', 'Select District');
                            },
                            error: function() {
                                $('#location_district').html('<option value="">Error loading districts</option>');
                                reinitializeSelect2('#location_district', 'Select District');
                            }
                        });
                    } else {
                        $('#location_district').html('<option value="">Select District</option>');
                        reinitializeSelect2('#location_district', 'Select District');
                    }
                }
            });
            
            // Load initial data if country is pre-selected (Nepal is default)
            var savedMunicipalityId = <?php echo json_encode($employee['municipality_id'] ?? null); ?>;
            var savedProvinceId = <?php echo json_encode($employee['province_id'] ?? null); ?>;
            var savedDistrictId = <?php echo json_encode($employee['district_id'] ?? null); ?>;
            
            if ($('#location_country').val()) {
                var countryId = $('#location_country').val();
                
                // Load data and pre-select saved values
                $.when(
                    $.ajax({
                        url: '<?php echo url("api/locations/get_provinces.php"); ?>',
                        type: 'GET',
                        data: { country_id: countryId },
                        dataType: 'json'
                    }),
                    $.ajax({
                        url: '<?php echo url("api/locations/get_municipalities_by_country.php"); ?>',
                        type: 'GET',
                        data: { country_id: countryId },
                        dataType: 'json'
                    })
                ).done(function(provinceResponse, municipalityResponse) {
                    var provinces = provinceResponse[0];
                    var municipalities = municipalityResponse[0];
                    
                    // Populate provinces dropdown with saved selection
                    var provinceOptions = '<option value="">Select Province</option>';
                    if (Array.isArray(provinces)) {
                        $.each(provinces, function(i, province) {
                            var selected = province.province_id == savedProvinceId ? 'selected' : '';
                            provinceOptions += '<option value="' + province.province_id + '" ' + selected + '>' + province.province_name + '</option>';
                        });
                    }
                    $('#location_province').html(provinceOptions);
                    reinitializeSelect2('#location_province', 'Select Province');
                    
                    // Populate municipalities dropdown with saved selection
                    var municipalityOptions = '<option value="">Select Municipality</option>';
                    if (Array.isArray(municipalities)) {
                        $.each(municipalities, function(i, m) {
                            var selected = m.municipality_id == savedMunicipalityId ? 'selected' : '';
                            municipalityOptions += '<option value="' + m.municipality_id + '" ' + selected + ' ' +
                                'data-district-id="' + m.district_id + '" ' +
                                'data-district-name="' + m.district_name + '" ' +
                                'data-province-id="' + m.province_id + '" ' +
                                'data-province-name="' + m.province_name + '">' + m.municipality_name + '</option>';
                        });
                    }
                    $('#location_municipality').html(municipalityOptions);
                    reinitializeSelect2('#location_municipality', 'Search Municipality...');
                    
                    // Load districts for saved province and pre-select saved district
                    if (savedProvinceId) {
                        $.ajax({
                            url: '<?php echo url("api/locations/get_districts.php"); ?>',
                            type: 'GET',
                            data: { province_id: savedProvinceId },
                            dataType: 'json',
                            success: function(data) {
                                var options = '<option value="">Select District</option>';
                                if (Array.isArray(data)) {
                                    $.each(data, function(i, district) {
                                        var selected = district.district_id == savedDistrictId ? 'selected' : '';
                                        options += '<option value="' + district.district_id + '" ' + selected + '>' + district.district_name + '</option>';
                                    });
                                }
                                $('#location_district').html(options);
                                reinitializeSelect2('#location_district', 'Select District');
                            }
                        });
                    } else {
                        $('#location_district').html('<option value="">Select District</option>');
                        reinitializeSelect2('#location_district', 'Select District');
                    }
                });
            }
        });
    }

    // Add another education row - Must be global for onclick handlers
    let educationCount = 1;
    function addEducationRow() {
        const container = document.getElementById('educationContainer');
        const newRow = document.createElement('div');
        newRow.className = 'education-entry mb-3 p-3 border rounded';
        newRow.innerHTML = `
            <div class="row">
                <div class="col-md-5">
                    <div class="form-group">
                        <label class="form-label">Program Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="education_program[]" 
                               placeholder="e.g., MBBS, MD, Bachelor in Nursing" required>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="form-group">
                        <label class="form-label">Institution Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="education_institution[]" 
                               placeholder="e.g., Tribhuvan University" required>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeEducationRow(this)">
                        <i class="fas fa-trash"></i> Remove
                    </button>
                </div>
            </div>
            <div class="row mt-2">
                <div class="col-md-12">
                    <div class="form-group">
                        <label class="form-label">Additional Information</label>
                        <textarea class="form-control" name="education_additional[]" rows="2" 
                                  placeholder="Year of completion, specialization, honors, etc."></textarea>
                    </div>
                </div>
            </div>
        `;
        container.appendChild(newRow);
        
        // Show remove button on first entry if there are now multiple entries
        const allEntries = container.querySelectorAll('.education-entry');
        if (allEntries.length > 1) {
            allEntries[0].querySelector('button[onclick*="removeEducationRow"]').style.display = 'block';
        }
    }
    
    function removeEducationRow(button) {
        const container = document.getElementById('educationContainer');
        const entry = button.closest('.education-entry');
        entry.remove();
        
        // Hide remove button on first entry if only one remains
        const allEntries = container.querySelectorAll('.education-entry');
        if (allEntries.length === 1) {
            allEntries[0].querySelector('button[onclick*="removeEducationRow"]').style.display = 'none';
        }
    }

    // Add another employment row - Must be global for onclick handlers
    let employmentCount = 1;
    function addEmploymentRow() {
        const container = document.getElementById('employmentContainer');
        const currentCount = container.querySelectorAll('.employment-row').length + 1;
        const newRow = document.createElement('div');
        newRow.className = 'employment-row mb-3 p-3 border rounded';
        newRow.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Previous Employment #${currentCount}</h6>
                <button type="button" class="btn btn-sm btn-danger" onclick="removeEmploymentRow(this)">
                    <i class="fas fa-times"></i> Remove
                </button>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Hospital/Institution</label>
                        <input type="text" class="form-control" name="prev_hospital[]">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Position</label>
                        <input type="text" class="form-control" name="prev_position[]">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Start Date</label>
                        <input type="date" class="form-control" name="prev_start_date[]">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">End Date</label>
                        <input type="date" class="form-control" name="prev_end_date[]">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Reference Name</label>
                        <input type="text" class="form-control" name="ref_name[]">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Reference Contact</label>
                        <input type="text" class="form-control" name="ref_contact[]">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Reference Relationship</label>
                        <input type="text" class="form-control" name="ref_relationship[]" placeholder="e.g., Former Supervisor">
                    </div>
                </div>
            </div>
        `;
        container.appendChild(newRow);
    }
    
    function removeEmploymentRow(button) {
        const container = document.getElementById('employmentContainer');
        const rows = container.querySelectorAll('.employment-row');
        
        // Don't remove if it's the only row
        if (rows.length > 1) {
            button.closest('.employment-row').remove();
            
            // Show first row's remove button if there's more than one row left
            if (rows.length === 2) {
                const firstRemoveBtn = container.querySelector('.employment-row .btn-danger');
                if (firstRemoveBtn) firstRemoveBtn.style.display = 'none';
            }
        }
    }
    
    // Defer initialization until jQuery and Select2 are loaded
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
        initEmployeeEditForm();
    } else {
        document.addEventListener('DOMContentLoaded', function() {
            var checkInterval = setInterval(function() {
                if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
                    clearInterval(checkInterval);
                    initEmployeeEditForm();
                }
            }, 50);
            setTimeout(function() { clearInterval(checkInterval); }, 5000);
        });
    }
    </script>
