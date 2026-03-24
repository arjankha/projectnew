<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

$message = '';
$error = '';

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Validate required fields
        $required_fields = ['first_name', 'last_name', 'email', 'phone', 'date_of_birth', 'hire_date', 'department_id', 'role_id'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = str_replace('_', ' ', ucfirst($field));
            }
        }
        
        // If marked as doctor, validate medical professional fields
        if (isset($_POST['is_doctor']) && $_POST['is_doctor'] == '1') {
            $medical_required_fields = ['medical_license_type', 'medical_license_number'];
            foreach ($medical_required_fields as $field) {
                if (empty($_POST[$field])) {
                    $missing_fields[] = str_replace('_', ' ', ucfirst($field));
                }
            }
            // Check medical specializations array
            if (empty($_POST['medical_specializations']) || !is_array($_POST['medical_specializations'])) {
                $missing_fields[] = 'Medical specialization';
            }
        }
        
        // Email validation
        if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else if (!empty($missing_fields)) {
            $error = 'Please fill in all required fields: ' . implode(', ', $missing_fields);
        } else {
            // Check if email already exists in employees table
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ?");
            $stmt->execute([$_POST['email']]);
            if ($stmt->fetch()) {
                $error = 'Email address already exists in the employee system.';
            } else {
                // Check if email already exists in users table
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$_POST['email']]);
                if ($stmt->fetch()) {
                    $error = 'Email address already exists in the user system.';
                } else {
                        // Generate employee ID - get max existing ID and increment
                        $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(employee_id, 4) AS UNSIGNED)) as max_num FROM employees WHERE employee_id LIKE 'EMP%'");
                        $max_num = $stmt->fetchColumn();
                        $next_id = ($max_num ? $max_num : 0) + 1;
                        $employee_id = 'EMP' . str_pad($next_id, 4, '0', STR_PAD_LEFT);
                        
                        // Helper function to convert empty strings to null for decimal fields
                        function sanitizeDecimal($value) {
                            if (is_null($value) || $value === '' || trim($value) === '') {
                                return null;
                            }
                            return $value;
                        }
                        
                        // Helper function to convert empty strings to null for integer fields
                        function sanitizeInteger($value, $default = null) {
                            if (is_null($value) || $value === '' || trim($value) === '') {
                                return $default;
                            }
                            return (int)$value;
                        }
                        
                        // Helper function to convert empty strings to null for date fields
                        function sanitizeDate($value) {
                            if (is_null($value) || $value === '' || trim($value) === '') {
                                return null;
                            }
                            return $value;
                        }
                        
                        // Handle profile picture upload
                        $profile_picture_path = null;
                        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                            $upload_dir = '../../uploads/employees/';
                            if (!is_dir($upload_dir)) {
                                mkdir($upload_dir, 0755, true);
                            }
                            
                            // Validate file type
                            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                            $file_type = $_FILES['profile_image']['type'];
                            
                            if (in_array($file_type, $allowed_types)) {
                                // Validate file size (max 2MB)
                                if ($_FILES['profile_image']['size'] <= 2 * 1024 * 1024) {
                                    $file_ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                                    $filename = 'emp_' . time() . '_' . uniqid() . '.' . $file_ext;
                                    if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_dir . $filename)) {
                                        $profile_picture_path = 'uploads/employees/' . $filename;
                                    }
                                }
                            }
                        }
                        
                        // Start transaction
                    $pdo->beginTransaction();
                    
                    try {
                        $user_id = null;
                        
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
                        
                        // Ensure slug is unique
                        $base_slug = $employee_slug;
                        $counter = 1;
                        while (true) {
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE slug = ?");
                            $stmt->execute([$employee_slug]);
                            if ($stmt->fetchColumn() == 0) break;
                            $employee_slug = $base_slug . '-' . $counter++;
                        }
                        
                        // Create user account if requested
                        if (isset($_POST['create_user_account']) && $_POST['create_user_account'] == '1') {
                            // Generate username from first and last name
                            $username = strtolower($_POST['first_name'] . '.' . $_POST['last_name']);
                            
                            // Check if username exists, if so add number
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username LIKE ?");
                            $stmt->execute([$username . '%']);
                            $count = $stmt->fetchColumn();
                            if ($count > 0) {
                                $username = $username . ($count + 1);
                            }
                            
                            // Default password (should be changed on first login)
                            $default_password = 'Password123!';
                            $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
                            
                            // Insert user record
                            $stmt = $pdo->prepare("
                                INSERT INTO users (
                                    username, password, email, full_name, position,
                                    department_id, role_id, is_active
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                            ");
                            
                            $full_name = $_POST['first_name'] . ' ' . $_POST['last_name'];
                            $stmt->execute([
                                $username,
                                $hashed_password,
                                $_POST['email'],
                                $full_name,
                                $_POST['position'] ?? '',
                                $_POST['department_id'],
                                $_POST['role_id']
                            ]);
                            
                            $user_id = $pdo->lastInsertId();
                        }
                        
                        // Insert employee record with comprehensive fields
                        $stmt = $pdo->prepare("
                            INSERT INTO employees (
                                employee_id, device_id, user_id, slug, salutation, first_name, last_name, middle_name, email, phone, secondary_phone,
                                date_of_birth, gender, blood_group, nationality, religion, marital_status,
                                permanent_address, temporary_address, city, state_province, postal_code, country,
                                municipality_id, district_id, province_id, ward_no,
                                national_id, passport_number, driving_license, pan_number,
                                medical_license_number, medical_license_type, medical_license_expiry, 
                                medical_specialization, medical_subspecialty,
                                is_doctor, highest_education, languages_spoken,
                                hire_date, employment_type, employment_status, department_id, sub_department_id, role_id, 
                                position, position_id, grade_level, work_location, work_schedule, shift_pattern,
                                basic_salary, gross_salary, hourly_rate, pay_frequency,
                                contract_start_date, contract_end_date, probation_period_months, notice_period_days,
                                emergency_contact_name, emergency_contact_relationship, emergency_contact_phone, 
                                emergency_contact_phone2, emergency_contact_address,
                                health_conditions, health_insurance_number, health_insurance_provider,
                                bank_name, bank_account_number, bank_branch,
                                profile_picture, status, notes, created_by
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        
                        $stmt->execute([
                            $employee_id,
                            $_POST['device_id'] ?? null,
                            $user_id,
                            $employee_slug,
                            $_POST['salutation'] ?: null,
                            $_POST['first_name'],
                            $_POST['last_name'],
                            $_POST['middle_name'] ?? null,
                            $_POST['email'],
                            $_POST['phone'],
                            $_POST['secondary_phone'] ?? null,
                            sanitizeDate($_POST['date_of_birth'] ?? null),
                            $_POST['gender'] ?? 'other',
                            $_POST['blood_group'] ?? null,
                            $_POST['nationality'] ?? 'Nepali',
                            $_POST['religion'] ?? null,
                            $_POST['marital_status'] ?? 'single',
                            $_POST['permanent_address'] ?? null,
                            $_POST['current_address'] ?? null, // This maps to temporary_address column
                            $_POST['city'] ?? null,
                            $_POST['state_province'] ?? null,
                            $_POST['postal_code'] ?? null,
                            $_POST['country'] ?? 'Nepal',
                            sanitizeInteger($_POST['location_municipality'] ?? null),
                            sanitizeInteger($_POST['location_district'] ?? null),
                            sanitizeInteger($_POST['location_province'] ?? null),
                            $_POST['ward_no'] ?? null,
                            $_POST['national_id'] ?? null,
                            $_POST['passport_number'] ?? null,
                            $_POST['driving_license'] ?? null,
                            $_POST['pan_number'] ?? null,
                            $_POST['medical_license_number'] ?? null,
                            $_POST['medical_license_type'] ?? null,
                            sanitizeDate($_POST['medical_license_expiry'] ?? null),
                            isset($_POST['medical_specializations']) && is_array($_POST['medical_specializations']) ? implode(',', $_POST['medical_specializations']) : null,
                            $_POST['medical_subspecialty'] ?? null,
                            isset($_POST['is_doctor']) ? 1 : 0,
                            $_POST['highest_education'] ?? null,
                            $_POST['languages_spoken'] ?? null,
                            $_POST['hire_date'],
                            $_POST['employment_type'] ?? 'permanent',
                            $_POST['employment_status'] ?? 'probation',
                            $_POST['department_id'],
                            $_POST['sub_department_id'] ?: null,
                            $_POST['role_id'],
                            $_POST['position'] ?? null,
                            $_POST['position_id'] ?: null,
                            $_POST['grade_level'] ?? null,
                            $_POST['work_location'] ?? null,
                            $_POST['work_schedule'] ?? 'full_time',
                            $_POST['shift_pattern'] ?? null,
                            sanitizeDecimal($_POST['basic_salary'] ?? null),
                            sanitizeDecimal($_POST['gross_salary'] ?? null),
                            sanitizeDecimal($_POST['hourly_rate'] ?? null),
                            $_POST['pay_frequency'] ?? 'monthly',
                            sanitizeDate($_POST['contract_start_date'] ?? null),
                            sanitizeDate($_POST['contract_end_date'] ?? null),
                            sanitizeInteger($_POST['probation_period_months'] ?? null, 6),
                            sanitizeInteger($_POST['notice_period_days'] ?? null, 30),
                            $_POST['emergency_contact_name'] ?? null,
                            $_POST['emergency_contact_relationship'] ?? null,
                            $_POST['emergency_contact_phone'] ?? null,
                            $_POST['emergency_contact_phone2'] ?? null,
                            $_POST['emergency_contact_address'] ?? null,
                            $_POST['health_conditions'] ?? null,
                            $_POST['health_insurance_number'] ?? null,
                            $_POST['health_insurance_provider'] ?? null,
                            $_POST['bank_name'] ?? null,
                            $_POST['bank_account_number'] ?? null,
                            $_POST['bank_branch'] ?? null,
                            $profile_picture_path,
                            $_POST['status'] ?? 'active',
                            $_POST['notes'] ?? null,
                            $_SESSION['user_id'] ?? 1
                        ]);
                        
                        $new_employee_id = $pdo->lastInsertId();
                        
                        // Handle Education Data
                        if (isset($_POST['education_program']) && is_array($_POST['education_program'])) {
                            $stmt = $pdo->prepare("
                                INSERT INTO employee_education 
                                (employee_id, program_name, degree_name, degree_type, institution_name, additional_info, created_at) 
                                VALUES (?, ?, ?, ?, ?, ?, NOW())
                            ");
                            
                            foreach ($_POST['education_program'] as $index => $program) {
                                $institution = $_POST['education_institution'][$index] ?? '';
                                $additional = $_POST['education_additional'][$index] ?? '';
                                
                                if (!empty(trim($program)) && !empty(trim($institution))) {
                                    $stmt->execute([
                                        $new_employee_id,
                                        trim($program),
                                        trim($program),
                                        'other',
                                        trim($institution),
                                        trim($additional)
                                    ]);
                                }
                            }
                        }
                        
                        // Handle Employment History Data
                        if (isset($_POST['prev_hospital']) && is_array($_POST['prev_hospital'])) {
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
                                
                                if (!empty(trim($hospital))) {
                                    $stmt->execute([
                                        $new_employee_id,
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
                        
                        $success_message = 'Employee added successfully!';
                        if ($user_id) {
                            $success_message .= ' User account created with username: ' . $username . ' and default password: ' . $default_password;
                        }
                        
                        // Redirect to employee list after successful creation
                        header('Location: ' . url('hr/employees/index.php?success=' . urlencode($success_message)));
                        exit;
                        
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error = 'Error adding employee: ' . $e->getMessage();
                    }
                }
            }
        }
    }
    
    // Fetch parent departments only (main departments, not sub-departments/rooms)
    $stmt = $pdo->query("SELECT id, name as department_name FROM departments WHERE parent_id IS NULL AND status = 'active' AND deleted_at IS NULL ORDER BY name");
    $departments = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT id, name as role_name FROM roles ORDER BY name");
    $roles = $stmt->fetchAll();
    
    // Fetch positions for dropdown
    $stmt = $pdo->query("SELECT id, position_name FROM positions WHERE is_active = 1 ORDER BY position_name");
    $positions_list = $stmt->fetchAll();
    
    // Fetch medical specializations for dropdown
    $stmt = $pdo->query("SELECT * FROM medical_specializations ORDER BY name");
    $specializations = $stmt->fetchAll();
    
    // Fetch countries from database for location dropdowns
    $stmt = $pdo->query("SELECT id, name FROM countries ORDER BY name");
    $db_countries = $stmt->fetchAll();
    
    // Define countries and nationalities
    $countries = [
        'Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola', 'Argentina', 'Armenia', 'Australia', 
        'Austria', 'Azerbaijan', 'Bahamas', 'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgium',
        'Belize', 'Benin', 'Bhutan', 'Bolivia', 'Bosnia and Herzegovina', 'Botswana', 'Brazil', 'Brunei',
        'Bulgaria', 'Burkina Faso', 'Burundi', 'Cambodia', 'Cameroon', 'Canada', 'Cape Verde', 'Chad',
        'Chile', 'China', 'Colombia', 'Comoros', 'Congo', 'Costa Rica', 'Croatia', 'Cuba', 'Cyprus',
        'Czech Republic', 'Denmark', 'Djibouti', 'Dominica', 'Dominican Republic', 'Ecuador', 'Egypt',
        'El Salvador', 'Equatorial Guinea', 'Eritrea', 'Estonia', 'Ethiopia', 'Fiji', 'Finland', 'France',
        'Gabon', 'Gambia', 'Georgia', 'Germany', 'Ghana', 'Greece', 'Grenada', 'Guatemala', 'Guinea',
        'Guinea-Bissau', 'Guyana', 'Haiti', 'Honduras', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran',
        'Iraq', 'Ireland', 'Israel', 'Italy', 'Jamaica', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kuwait',
        'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon', 'Lesotho', 'Liberia', 'Libya', 'Lithuania', 'Luxembourg',
        'Madagascar', 'Malawi', 'Malaysia', 'Maldives', 'Mali', 'Malta', 'Mauritania', 'Mauritius', 'Mexico',
        'Moldova', 'Monaco', 'Mongolia', 'Montenegro', 'Morocco', 'Mozambique', 'Myanmar', 'Namibia', 'Nepal',
        'Netherlands', 'New Zealand', 'Nicaragua', 'Niger', 'Nigeria', 'North Korea', 'North Macedonia', 'Norway',
        'Oman', 'Pakistan', 'Palestine', 'Panama', 'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines', 'Poland',
        'Portugal', 'Qatar', 'Romania', 'Russia', 'Rwanda', 'Saudi Arabia', 'Senegal', 'Serbia', 'Sierra Leone',
        'Singapore', 'Slovakia', 'Slovenia', 'Somalia', 'South Africa', 'South Korea', 'South Sudan', 'Spain',
        'Sri Lanka', 'Sudan', 'Suriname', 'Sweden', 'Switzerland', 'Syria', 'Taiwan', 'Tajikistan', 'Tanzania',
        'Thailand', 'Togo', 'Trinidad and Tobago', 'Tunisia', 'Turkey', 'Turkmenistan', 'Uganda', 'Ukraine',
        'United Arab Emirates', 'United Kingdom', 'United States', 'Uruguay', 'Uzbekistan', 'Venezuela', 'Vietnam',
        'Yemen', 'Zambia', 'Zimbabwe'
    ];
    
    $nationalities = [
        'Afghan', 'Albanian', 'Algerian', 'American', 'Andorran', 'Angolan', 'Argentine', 'Armenian', 'Australian',
        'Austrian', 'Azerbaijani', 'Bahamian', 'Bahraini', 'Bangladeshi', 'Barbadian', 'Belarusian', 'Belgian',
        'Belizean', 'Beninese', 'Bhutanese', 'Bolivian', 'Bosnian', 'Brazilian', 'British', 'Bruneian', 'Bulgarian',
        'Burkinabe', 'Burmese', 'Burundian', 'Cambodian', 'Cameroonian', 'Canadian', 'Cape Verdean', 'Chadian',
        'Chilean', 'Chinese', 'Colombian', 'Comorian', 'Congolese', 'Costa Rican', 'Croatian', 'Cuban', 'Cypriot',
        'Czech', 'Danish', 'Djiboutian', 'Dominican', 'Dutch', 'Ecuadorian', 'Egyptian', 'Emirati', 'English',
        'Eritrean', 'Estonian', 'Ethiopian', 'Fijian', 'Filipino', 'Finnish', 'French', 'Gabonese', 'Gambian',
        'Georgian', 'German', 'Ghanaian', 'Greek', 'Grenadian', 'Guatemalan', 'Guinean', 'Guyanese', 'Haitian',
        'Honduran', 'Hungarian', 'Icelandic', 'Indian', 'Indonesian', 'Iranian', 'Iraqi', 'Irish', 'Israeli',
        'Italian', 'Jamaican', 'Japanese', 'Jordanian', 'Kazakh', 'Kenyan', 'Korean', 'Kuwaiti', 'Kyrgyz', 'Lao',
        'Latvian', 'Lebanese', 'Liberian', 'Libyan', 'Lithuanian', 'Luxembourgish', 'Macedonian', 'Malagasy',
        'Malawian', 'Malaysian', 'Maldivian', 'Malian', 'Maltese', 'Mauritanian', 'Mauritian', 'Mexican', 'Moldovan',
        'Mongolian', 'Montenegrin', 'Moroccan', 'Mozambican', 'Namibian', 'Nepalese', 'New Zealander', 'Nicaraguan',
        'Nigerian', 'Norwegian', 'Omani', 'Pakistani', 'Palestinian', 'Panamanian', 'Paraguayan', 'Peruvian',
        'Polish', 'Portuguese', 'Qatari', 'Romanian', 'Russian', 'Rwandan', 'Saudi', 'Scottish', 'Senegalese',
        'Serbian', 'Sierra Leonean', 'Singaporean', 'Slovak', 'Slovenian', 'Somali', 'South African', 'Spanish',
        'Sri Lankan', 'Sudanese', 'Surinamese', 'Swedish', 'Swiss', 'Syrian', 'Taiwanese', 'Tajik', 'Tanzanian',
        'Thai', 'Togolese', 'Trinidadian', 'Tunisian', 'Turkish', 'Turkmen', 'Ugandan', 'Ukrainian', 'Uruguayan',
        'Uzbek', 'Venezuelan', 'Vietnamese', 'Welsh', 'Yemeni', 'Zambian', 'Zimbabwean'
    ];
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
    $departments = [];
    $roles = [];
}
?>

<!-- Custom Styles for Add Employee Form -->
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
    .required {
        color: #e74c3c;
    }
    .user-account-section {
        background: #e8f5e8;
        border: 1px solid #c3e6cb;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 30px;
        border-left: 4px solid #28a745;
    }
    .profile-preview {
        max-width: 150px;
        max-height: 150px;
        border-radius: 10px;
        object-fit: cover;
        border: 3px solid #e9ecef;
    }
    .sidebar-section {
        background: #fff;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">Add New Employee</h3>
        <h6 class="op-7 mb-2">Register a new staff member to the hospital system</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?php echo url('hr/employees/index.php'); ?>" class="btn btn-secondary btn-round">
            <i class="fa fa-arrow-left me-2"></i>Back to Employee List
        </a>
    </div>
</div>

<!-- Alert Messages -->
<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Add Employee Form -->
<form method="POST" action="" enctype="multipart/form-data" id="employeeForm">
    <div class="row">
        <!-- Main Form Column (Left) -->
        <div class="col-md-8">
            <!-- Personal Information -->
            <div class="form-section">
                <h5 class="section-title"><i class="fas fa-user me-2"></i>Personal Information</h5>
                <div class="row">
                    <div class="col-md-2">
                        <div class="form-group">
                            <label for="salutation" class="form-label">Salutation</label>
                            <select class="form-control" id="salutation" name="salutation">
                                <option value="">Select</option>
                                <option value="Mr." <?php echo ($_POST['salutation'] ?? '') === 'Mr.' ? 'selected' : ''; ?>>Mr.</option>
                                <option value="Mrs." <?php echo ($_POST['salutation'] ?? '') === 'Mrs.' ? 'selected' : ''; ?>>Mrs.</option>
                                <option value="Ms." <?php echo ($_POST['salutation'] ?? '') === 'Ms.' ? 'selected' : ''; ?>>Ms.</option>
                                <option value="Dr." <?php echo ($_POST['salutation'] ?? '') === 'Dr.' ? 'selected' : ''; ?>>Dr.</option>
                                <option value="Dt." <?php echo ($_POST['salutation'] ?? '') === 'Dt.' ? 'selected' : ''; ?>>Dt.</option>
                                <option value="PT" <?php echo ($_POST['salutation'] ?? '') === 'PT' ? 'selected' : ''; ?>>PT</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="first_name" class="form-label required-field">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                   value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="middle_name" class="form-label">Middle Name</label>
                            <input type="text" class="form-control" id="middle_name" name="middle_name" 
                                   value="<?php echo htmlspecialchars($_POST['middle_name'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="last_name" class="form-label required-field">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                   value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="email" class="form-label required-field">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="phone" class="form-label required-field">Primary Phone</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="secondary_phone" class="form-label">Secondary Phone</label>
                            <input type="tel" class="form-control" id="secondary_phone" name="secondary_phone" 
                                   value="<?php echo htmlspecialchars($_POST['secondary_phone'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="device_id" class="form-label">Device ID</label>
                            <input type="text" class="form-control" id="device_id" name="device_id" 
                                   value="<?php echo htmlspecialchars($_POST['device_id'] ?? ''); ?>"
                                   placeholder="Biometric/Attendance Device ID">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="date_of_birth" class="form-label required-field">Date of Birth</label>
                            <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                   value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="gender" class="form-label">Gender</label>
                            <select class="form-control" id="gender" name="gender">
                                <option value="other" <?php echo ($_POST['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Prefer not to say</option>
                                <option value="male" <?php echo ($_POST['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo ($_POST['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="blood_group" class="form-label">Blood Group</label>
                            <select class="form-control" id="blood_group" name="blood_group">
                                <option value="">Select Blood Group</option>
                                <option value="A+" <?php echo ($_POST['blood_group'] ?? '') === 'A+' ? 'selected' : ''; ?>>A+</option>
                                <option value="A-" <?php echo ($_POST['blood_group'] ?? '') === 'A-' ? 'selected' : ''; ?>>A-</option>
                                <option value="B+" <?php echo ($_POST['blood_group'] ?? '') === 'B+' ? 'selected' : ''; ?>>B+</option>
                                <option value="B-" <?php echo ($_POST['blood_group'] ?? '') === 'B-' ? 'selected' : ''; ?>>B-</option>
                                <option value="AB+" <?php echo ($_POST['blood_group'] ?? '') === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                <option value="AB-" <?php echo ($_POST['blood_group'] ?? '') === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                <option value="O+" <?php echo ($_POST['blood_group'] ?? '') === 'O+' ? 'selected' : ''; ?>>O+</option>
                                <option value="O-" <?php echo ($_POST['blood_group'] ?? '') === 'O-' ? 'selected' : ''; ?>>O-</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="marital_status" class="form-label">Marital Status</label>
                            <select class="form-control" id="marital_status" name="marital_status">
                                <option value="single" <?php echo ($_POST['marital_status'] ?? 'single') === 'single' ? 'selected' : ''; ?>>Single</option>
                                <option value="married" <?php echo ($_POST['marital_status'] ?? '') === 'married' ? 'selected' : ''; ?>>Married</option>
                                <option value="divorced" <?php echo ($_POST['marital_status'] ?? '') === 'divorced' ? 'selected' : ''; ?>>Divorced</option>
                                <option value="widowed" <?php echo ($_POST['marital_status'] ?? '') === 'widowed' ? 'selected' : ''; ?>>Widowed</option>
                                <option value="separated" <?php echo ($_POST['marital_status'] ?? '') === 'separated' ? 'selected' : ''; ?>>Separated</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="nationality" class="form-label">Nationality</label>
                            <select class="form-control" id="nationality" name="nationality">
                                <option value="">Select Nationality</option>
                                <?php foreach ($nationalities as $nat): ?>
                                <option value="<?php echo $nat; ?>" <?php echo ($_POST['nationality'] ?? 'Nepalese') === $nat ? 'selected' : ''; ?>>
                                    <?php echo $nat; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="religion" class="form-label">Religion</label>
                            <input type="text" class="form-control" id="religion" name="religion" 
                                   value="<?php echo htmlspecialchars($_POST['religion'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="languages_spoken" class="form-label">Languages Spoken</label>
                            <input type="text" class="form-control" id="languages_spoken" name="languages_spoken" 
                                   value="<?php echo htmlspecialchars($_POST['languages_spoken'] ?? ''); ?>"
                                   placeholder="e.g., Nepali, English, Hindi">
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
                            <textarea class="form-control" id="permanent_address" name="permanent_address" rows="3"><?php echo htmlspecialchars($_POST['permanent_address'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="current_address" class="form-label">Current Address</label>
                            <textarea class="form-control" id="current_address" name="current_address" rows="3"><?php echo htmlspecialchars($_POST['current_address'] ?? ''); ?></textarea>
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
                                <option value="<?php echo $c['id']; ?>" <?php echo (($_POST['location_country'] ?? '') == $c['id']) || (empty($_POST['location_country']) && $c['name'] == 'Nepal') ? 'selected' : ''; ?>>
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
                                   value="<?php echo htmlspecialchars($_POST['ward_no'] ?? ''); ?>"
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
                                   value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>"
                                   placeholder="Enter city, town or village name">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="postal_code" class="form-label">Postal Code</label>
                            <input type="text" class="form-control" id="postal_code" name="postal_code" 
                                   value="<?php echo htmlspecialchars($_POST['postal_code'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Identification Documents -->
            <div class="form-section">
                <h5 class="section-title"><i class="fas fa-id-badge me-2"></i>Identification Documents</h5>
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="national_id" class="form-label">National ID/Citizenship</label>
                            <input type="text" class="form-control" id="national_id" name="national_id" 
                                   value="<?php echo htmlspecialchars($_POST['national_id'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="passport_number" class="form-label">Passport Number</label>
                            <input type="text" class="form-control" id="passport_number" name="passport_number" 
                                   value="<?php echo htmlspecialchars($_POST['passport_number'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="driving_license" class="form-label">Driving License</label>
                            <input type="text" class="form-control" id="driving_license" name="driving_license" 
                                   value="<?php echo htmlspecialchars($_POST['driving_license'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="pan_number" class="form-label">PAN Number</label>
                            <input type="text" class="form-control" id="pan_number" name="pan_number" 
                                   value="<?php echo htmlspecialchars($_POST['pan_number'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Medical Professional Information -->
            <div class="form-section" style="background: #f0f8ff; border-left: 4px solid #1572e8;">
                <h5 class="section-title" style="color: #1572e8;">
                    <i class="fas fa-user-md me-2"></i>Medical Professional Information
                </h5>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>For Medical Professionals:</strong> Please fill out this section if the employee is a doctor, nurse, pharmacist, or other licensed healthcare professional.
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_doctor" name="is_doctor" value="1" 
                                       <?php echo (($_POST['is_doctor'] ?? '') == '1') ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_doctor">
                                    <strong>Mark as Doctor</strong>
                                    <small class="d-block text-muted">Enable this to show this employee in the doctor listing for appointment bookings</small>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="medical_license_type" class="form-label">License Type <span class="required doctor-required" style="display:none;">*</span></label>
                            <select class="form-control" id="medical_license_type" name="medical_license_type">
                                <option value="">Select License Type</option>
                                <option value="doctor" <?php echo ($_POST['medical_license_type'] ?? '') === 'doctor' ? 'selected' : ''; ?>>Medical Doctor (MD/MBBS)</option>
                                <option value="nurse" <?php echo ($_POST['medical_license_type'] ?? '') === 'nurse' ? 'selected' : ''; ?>>Registered Nurse (RN)</option>
                                <option value="pharmacist" <?php echo ($_POST['medical_license_type'] ?? '') === 'pharmacist' ? 'selected' : ''; ?>>Licensed Pharmacist</option>
                                <option value="technician" <?php echo ($_POST['medical_license_type'] ?? '') === 'technician' ? 'selected' : ''; ?>>Medical Technician</option>
                                <option value="therapist" <?php echo ($_POST['medical_license_type'] ?? '') === 'therapist' ? 'selected' : ''; ?>>Therapist</option>
                                <option value="other" <?php echo ($_POST['medical_license_type'] ?? '') === 'other' ? 'selected' : ''; ?>>Other Healthcare Professional</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="medical_license_number" class="form-label">License/Registration Number <span class="required doctor-required" style="display:none;">*</span></label>
                            <input type="text" class="form-control" id="medical_license_number" name="medical_license_number" 
                                   value="<?php echo htmlspecialchars($_POST['medical_license_number'] ?? ''); ?>"
                                   placeholder="NMC/Council License Number">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="medical_license_expiry" class="form-label">License Expiry Date</label>
                            <input type="date" class="form-control" id="medical_license_expiry" name="medical_license_expiry" 
                                   value="<?php echo htmlspecialchars($_POST['medical_license_expiry'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="medical_specializations" class="form-label">Medical Specializations <span class="required doctor-required" style="display:none;">*</span></label>
                            <select class="form-control select2-specialization" id="medical_specializations" name="medical_specializations[]" multiple>
                                <?php 
                                $selected_specs = $_POST['medical_specializations'] ?? [];
                                foreach ($specializations as $spec): 
                                    $selected = in_array($spec['id'], $selected_specs) ? 'selected' : '';
                                ?>
                                <option value="<?php echo $spec['id']; ?>" <?php echo $selected; ?>>
                                    <?php echo htmlspecialchars($spec['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Search and select multiple specializations</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="medical_subspecialty" class="form-label">Subspecialty (if any)</label>
                            <input type="text" class="form-control" id="medical_subspecialty" name="medical_subspecialty" 
                                   value="<?php echo htmlspecialchars($_POST['medical_subspecialty'] ?? ''); ?>"
                                   placeholder="e.g., Interventional Cardiology">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="highest_education" class="form-label">Highest Medical Education</label>
                            <input type="text" class="form-control" id="highest_education" name="highest_education" 
                                   value="<?php echo htmlspecialchars($_POST['highest_education'] ?? ''); ?>"
                                   placeholder="e.g., MBBS, MD, MS, PhD in Medicine">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Emergency Contact -->
            <div class="form-section">
                <h5 class="section-title"><i class="fas fa-phone me-2"></i>Emergency Contact</h5>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="emergency_contact_name" class="form-label">Emergency Contact Name</label>
                            <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name" 
                                   value="<?php echo htmlspecialchars($_POST['emergency_contact_name'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="emergency_contact_relationship" class="form-label">Relationship</label>
                            <input type="text" class="form-control" id="emergency_contact_relationship" name="emergency_contact_relationship" 
                                   value="<?php echo htmlspecialchars($_POST['emergency_contact_relationship'] ?? ''); ?>"
                                   placeholder="e.g., Spouse, Parent, Sibling">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="emergency_contact_phone" class="form-label">Primary Phone</label>
                            <input type="tel" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" 
                                   value="<?php echo htmlspecialchars($_POST['emergency_contact_phone'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="emergency_contact_phone2" class="form-label">Secondary Phone</label>
                            <input type="tel" class="form-control" id="emergency_contact_phone2" name="emergency_contact_phone2" 
                                   value="<?php echo htmlspecialchars($_POST['emergency_contact_phone2'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="emergency_contact_address" class="form-label">Emergency Contact Address</label>
                            <textarea class="form-control" id="emergency_contact_address" name="emergency_contact_address" rows="2"><?php echo htmlspecialchars($_POST['emergency_contact_address'] ?? ''); ?></textarea>
                        </div>
                    </div>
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
                    <div class="education-entry mb-3 p-3 border rounded">
                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label class="form-label">Program Name</label>
                                    <input type="text" class="form-control" name="education_program[]" 
                                           placeholder="e.g., MBBS, MD, Bachelor in Nursing">
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label class="form-label">Institution Name</label>
                                    <input type="text" class="form-control" name="education_institution[]" 
                                           placeholder="e.g., Tribhuvan University">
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
                </div>
            </div>

            <!-- Employment Information -->
            <div class="form-section">
                <h5 class="section-title"><i class="fas fa-briefcase me-2"></i>Employment Information</h5>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="hire_date" class="form-label required-field">Hire Date</label>
                            <input type="date" class="form-control" id="hire_date" name="hire_date" 
                                   value="<?php echo htmlspecialchars($_POST['hire_date'] ?? date('Y-m-d')); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="employment_type" class="form-label">Employment Type</label>
                            <select class="form-control" id="employment_type" name="employment_type">
                                <option value="permanent" <?php echo ($_POST['employment_type'] ?? 'permanent') === 'permanent' ? 'selected' : ''; ?>>Permanent</option>
                                <option value="contract" <?php echo ($_POST['employment_type'] ?? '') === 'contract' ? 'selected' : ''; ?>>Contract</option>
                                <option value="temporary" <?php echo ($_POST['employment_type'] ?? '') === 'temporary' ? 'selected' : ''; ?>>Temporary</option>
                                <option value="intern" <?php echo ($_POST['employment_type'] ?? '') === 'intern' ? 'selected' : ''; ?>>Intern</option>
                                <option value="consultant" <?php echo ($_POST['employment_type'] ?? '') === 'consultant' ? 'selected' : ''; ?>>Consultant</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="employment_status" class="form-label">Employment Status</label>
                            <select class="form-control" id="employment_status" name="employment_status">
                                <option value="probation" <?php echo ($_POST['employment_status'] ?? 'probation') === 'probation' ? 'selected' : ''; ?>>Probation</option>
                                <option value="confirmed" <?php echo ($_POST['employment_status'] ?? '') === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="notice_period" <?php echo ($_POST['employment_status'] ?? '') === 'notice_period' ? 'selected' : ''; ?>>Notice Period</option>
                                <option value="terminated" <?php echo ($_POST['employment_status'] ?? '') === 'terminated' ? 'selected' : ''; ?>>Terminated</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="department_id" class="form-label required-field">Department</label>
                            <select class="form-control" id="department_id" name="department_id" required>
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>" 
                                        <?php echo ($_POST['department_id'] ?? '') == $dept['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['department_name']); ?>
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
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="role_id" class="form-label required-field">User Role</label>
                            <select class="form-control" id="role_id" name="role_id" required>
                                <option value="">Select User Role</option>
                                <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>" 
                                        <?php echo ($_POST['role_id'] ?? '') == $role['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role['role_name']); ?>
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
                            <select class="form-control" id="position_id" name="position_id">
                                <option value="">Select Position</option>
                                <?php foreach ($positions_list as $pos): ?>
                                <option value="<?php echo $pos['id']; ?>" 
                                        <?php echo ($_POST['position_id'] ?? '') == $pos['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pos['position_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">
                                <a href="<?php echo url('hr/positions.php'); ?>" target="_blank" class="text-primary">
                                    <i class="fas fa-plus-circle"></i> Manage Positions
                                </a>
                            </small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="grade_level" class="form-label">Grade Level</label>
                            <input type="text" class="form-control" id="grade_level" name="grade_level" 
                                   value="<?php echo htmlspecialchars($_POST['grade_level'] ?? ''); ?>"
                                   placeholder="e.g., Level 1, Senior, Junior">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="work_location" class="form-label">Work Location</label>
                            <input type="text" class="form-control" id="work_location" name="work_location" 
                                   value="<?php echo htmlspecialchars($_POST['work_location'] ?? ''); ?>"
                                   placeholder="e.g., Main Hospital, ICU, OPD">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="work_schedule" class="form-label">Work Schedule</label>
                            <select class="form-control" id="work_schedule" name="work_schedule">
                                <option value="full_time" <?php echo ($_POST['work_schedule'] ?? 'full_time') === 'full_time' ? 'selected' : ''; ?>>Full Time</option>
                                <option value="part_time" <?php echo ($_POST['work_schedule'] ?? '') === 'part_time' ? 'selected' : ''; ?>>Part Time</option>
                                <option value="flexible" <?php echo ($_POST['work_schedule'] ?? '') === 'flexible' ? 'selected' : ''; ?>>Flexible</option>
                                <option value="shift_based" <?php echo ($_POST['work_schedule'] ?? '') === 'shift_based' ? 'selected' : ''; ?>>Shift Based</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="shift_pattern" class="form-label">Shift Pattern</label>
                            <input type="text" class="form-control" id="shift_pattern" name="shift_pattern" 
                                   value="<?php echo htmlspecialchars($_POST['shift_pattern'] ?? ''); ?>"
                                   placeholder="e.g., Morning, Evening, Night, Rotating">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Health & Banking Information -->
            <div class="form-section">
                <h5 class="section-title"><i class="fas fa-heartbeat me-2"></i>Health & Banking Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="health_conditions" class="form-label">Health Conditions/Allergies</label>
                            <textarea class="form-control" id="health_conditions" name="health_conditions" rows="3"
                                      placeholder="Any medical conditions or allergies to be aware of..."><?php echo htmlspecialchars($_POST['health_conditions'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="health_insurance_provider" class="form-label">Health Insurance Provider</label>
                            <input type="text" class="form-control" id="health_insurance_provider" name="health_insurance_provider" 
                                   value="<?php echo htmlspecialchars($_POST['health_insurance_provider'] ?? ''); ?>"
                                   placeholder="Insurance company name">
                        </div>
                        <div class="form-group mt-3">
                            <label for="health_insurance_number" class="form-label">Health Insurance Number</label>
                            <input type="text" class="form-control" id="health_insurance_number" name="health_insurance_number" 
                                   value="<?php echo htmlspecialchars($_POST['health_insurance_number'] ?? ''); ?>"
                                   placeholder="Insurance policy number">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="bank_name" class="form-label">Bank Name</label>
                            <input type="text" class="form-control" id="bank_name" name="bank_name" 
                                   value="<?php echo htmlspecialchars($_POST['bank_name'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="bank_account_number" class="form-label">Account Number</label>
                            <input type="text" class="form-control" id="bank_account_number" name="bank_account_number" 
                                   value="<?php echo htmlspecialchars($_POST['bank_account_number'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="bank_branch" class="form-label">Bank Branch</label>
                            <input type="text" class="form-control" id="bank_branch" name="bank_branch" 
                                   value="<?php echo htmlspecialchars($_POST['bank_branch'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Notes -->
            <div class="form-section">
                <h5 class="section-title"><i class="fas fa-sticky-note me-2"></i>Additional Information</h5>
                <div class="form-group">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="4"
                              placeholder="Any additional notes or comments about the employee..."><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                </div>
            </div>

        </div><!-- /.col-md-8 -->

        <!-- Sidebar Column (Right) -->
        <div class="col-md-4">
            <!-- Profile Picture -->
            <div class="sidebar-section">
                <h5 class="section-title"><i class="fas fa-camera me-2"></i>Profile Picture</h5>
                <div class="text-center mb-3">
                    <img src="<?php echo url('assets/img/default-avatar.png'); ?>" alt="Profile Preview" 
                         class="profile-preview mb-3" id="profile_preview">
                </div>
                <div class="form-group">
                    <label for="profile_image" class="form-label">Upload Photo</label>
                    <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*">
                    <small class="text-muted">Accepted formats: JPG, PNG, GIF (Max 2MB)</small>
                </div>
            </div>

            <!-- System Access -->
            <div class="user-account-section">
                <h5 class="section-title"><i class="fas fa-user-cog me-2"></i>System Access</h5>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="create_user_account" name="create_user_account" value="1" 
                           <?php echo (($_POST['create_user_account'] ?? '') == '1') ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="create_user_account">
                        <strong>Create User Account</strong>
                        <br><small class="text-muted">Allow this employee to access the system with login credentials</small>
                    </label>
                </div>
                <div id="user-account-details" style="display: none;">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Account Details:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Username: <code>firstname.lastname</code></li>
                            <li>Password: <code>Password123!</code></li>
                            <li>Must change password on first login</li>
                            <li>Permissions based on selected role</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Quick Info -->
            <div class="sidebar-section">
                <h5 class="section-title"><i class="fas fa-info-circle me-2"></i>Quick Info</h5>
                <div class="mb-3">
                    <label class="form-label text-muted small">Employee ID</label>
                    <p class="mb-0"><strong>Auto-generated upon saving</strong></p>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small">Creation Date</label>
                    <p class="mb-0"><strong><?php echo date('F j, Y'); ?></strong></p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="sidebar-section">
                <h5 class="section-title"><i class="fas fa-tasks me-2"></i>Actions</h5>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Save Employee
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="window.history.back()">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                </div>
            </div>
        </div><!-- /.col-md-4 -->
    </div><!-- /.row -->
</form>

<script>
    // Wait for jQuery and Select2 to be loaded (they are in footer.php which loads after this content)
    function initEmployeeForm() {
        // Profile image preview
        document.getElementById('profile_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profile_preview').src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        // Initialize Select2
        $(document).ready(function() {
        // Department dropdown with Select2
            $('#department_id').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search Department...',
                allowClear: true,
                width: '100%'
            });
            
            // Sub-department dropdown with Select2
            $('#sub_department_id').select2({
                theme: 'bootstrap-5',
                placeholder: 'Select Sub Department',
                allowClear: true,
                width: '100%'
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
            
            // Role dropdown with Select2
            $('#role_id').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search User Role...',
                allowClear: true,
                width: '100%'
            });
            
            // Nationality dropdown with Select2
            $('#nationality').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search Nationality...',
                allowClear: true,
                width: '100%'
            });
            
            // Position dropdown with Select2
            $('#position_id').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search Position...',
                allowClear: true,
                width: '100%'
            });
            
            // Medical Specializations dropdown with Select2
            $('#medical_specializations').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search and select specializations...',
                allowClear: true,
                width: '100%'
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
            if ($('#location_country').val()) {
                $('#location_country').trigger('change');
            }
        });
        
        // Toggle user account creation details
        document.getElementById('create_user_account').addEventListener('change', function() {
            const details = document.getElementById('user-account-details');
            if (this.checked) {
                details.style.display = 'block';
            } else {
                details.style.display = 'none';
            }
        });

        // Show details if checkbox is already checked on page load
        if (document.getElementById('create_user_account').checked) {
            document.getElementById('user-account-details').style.display = 'block';
        }

        // Toggle required indicators for medical fields when is_doctor is checked
        function toggleMedicalRequired() {
            const isDoctorChecked = document.getElementById('is_doctor').checked;
            const requiredIndicators = document.querySelectorAll('.doctor-required');
            requiredIndicators.forEach(function(indicator) {
                indicator.style.display = isDoctorChecked ? 'inline' : 'none';
            });
        }
        
        // Add event listener for is_doctor checkbox
        document.getElementById('is_doctor').addEventListener('change', toggleMedicalRequired);
        
        // Check initial state on page load
        toggleMedicalRequired();

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const requiredFields = ['first_name', 'last_name', 'email', 'phone', 'hire_date', 'department_id', 'role_id'];
            let hasErrors = false;

            requiredFields.forEach(function(fieldName) {
                const field = document.querySelector(`[name="${fieldName}"]`);
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    hasErrors = true;
                } else {
                    field.classList.remove('is-invalid');
                }
            });

            // Validate email format
            const emailField = document.querySelector('[name="email"]');
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (emailField.value && !emailPattern.test(emailField.value)) {
                emailField.classList.add('is-invalid');
                hasErrors = true;
            }

            // Clean up decimal fields - remove empty values to prevent database errors
            const decimalFields = ['basic_salary', 'gross_salary', 'hourly_rate'];
            decimalFields.forEach(function(fieldName) {
                const field = document.querySelector(`[name="${fieldName}"]`);
                if (field && field.value.trim() === '') {
                    field.value = '';
                }
            });

            // Clean up integer fields
            const integerFields = ['probation_period_months', 'notice_period_days'];
            integerFields.forEach(function(fieldName) {
                const field = document.querySelector(`[name="${fieldName}"]`);
                if (field && field.value.trim() === '') {
                    field.value = '';
                }
            });

            // Clean up date fields
            const dateFields = ['medical_license_expiry', 'contract_start_date', 'contract_end_date'];
            dateFields.forEach(function(fieldName) {
                const field = document.querySelector(`[name="${fieldName}"]`);
                if (field && field.value.trim() === '') {
                    field.value = '';
                }
            });

            // Validate medical professional fields if is_doctor is checked
            const isDoctorChecked = document.getElementById('is_doctor').checked;
            if (isDoctorChecked) {
                const medicalRequiredFields = ['medical_license_type', 'medical_license_number', 'medical_specialization'];
                medicalRequiredFields.forEach(function(fieldName) {
                    const field = document.querySelector(`[name="${fieldName}"]`);
                    if (field && !field.value.trim()) {
                        field.classList.add('is-invalid');
                        hasErrors = true;
                    } else if (field) {
                        field.classList.remove('is-invalid');
                    }
                });
            }

            if (hasErrors) {
                e.preventDefault();
                alert('Please fill in all required fields marked with * and correct any validation errors.');
                // Scroll to first error
                const firstError = document.querySelector('.is-invalid');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
            }
        });

        // Copy permanent address to current address
        document.getElementById('permanent_address').addEventListener('blur', function() {
            const currentAddress = document.getElementById('current_address');
            if (!currentAddress.value && this.value) {
                if (confirm('Copy permanent address to current address?')) {
                    currentAddress.value = this.value;
                }
            }
        });

        // Real-time email validation
        document.getElementById('email').addEventListener('blur', function() {
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (this.value && !emailPattern.test(this.value)) {
                this.classList.add('is-invalid');
                this.insertAdjacentHTML('afterend', '<div class="invalid-feedback">Please enter a valid email address.</div>');
            } else {
                this.classList.remove('is-invalid');
                const feedback = this.parentNode.querySelector('.invalid-feedback');
                if (feedback) feedback.remove();
            }
        });

        // Phone number formatting (basic)
        document.querySelectorAll('input[type="tel"]').forEach(function(phoneField) {
            phoneField.addEventListener('input', function() {
                // Remove any non-digit characters except +, -, (, ), and spaces
                this.value = this.value.replace(/[^\d\+\-\(\)\s]/g, '');
            });
        });

        // Decimal field validation
        document.querySelectorAll('input[type="number"][step]').forEach(function(decimalField) {
            decimalField.addEventListener('blur', function() {
                if (this.value && this.value.trim() !== '') {
                    const value = parseFloat(this.value);
                    if (isNaN(value) || value < 0) {
                        this.classList.add('is-invalid');
                        this.insertAdjacentHTML('afterend', '<div class="invalid-feedback">Please enter a valid positive number.</div>');
                    } else {
                        this.classList.remove('is-invalid');
                        const feedback = this.parentNode.querySelector('.invalid-feedback');
                        if (feedback) feedback.remove();
                    }
                }
            });
        });

        // Integer field validation
        document.querySelectorAll('input[type="number"]:not([step])').forEach(function(integerField) {
            integerField.addEventListener('blur', function() {
                if (this.value && this.value.trim() !== '') {
                    const value = parseInt(this.value);
                    if (isNaN(value) || value < 0) {
                        this.classList.add('is-invalid');
                        this.insertAdjacentHTML('afterend', '<div class="invalid-feedback">Please enter a valid positive integer.</div>');
                    } else {
                        this.classList.remove('is-invalid');
                        const feedback = this.parentNode.querySelector('.invalid-feedback');
                        if (feedback) feedback.remove();
                    }
                }
            });
        });
    }
    
    // Education row functions - Must be global for onclick handlers
    function addEducationRow() {
        const container = document.getElementById('educationContainer');
        const newEntry = document.createElement('div');
        newEntry.className = 'education-entry mb-3 p-3 border rounded';
        newEntry.innerHTML = `
            <div class="row">
                <div class="col-md-5">
                    <div class="form-group">
                        <label class="form-label">Program Name</label>
                        <input type="text" class="form-control" name="education_program[]" 
                               placeholder="e.g., MBBS, MD, Bachelor in Nursing">
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="form-group">
                        <label class="form-label">Institution Name</label>
                        <input type="text" class="form-control" name="education_institution[]" 
                               placeholder="e.g., Tribhuvan University">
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
        container.appendChild(newEntry);
        
        // Show remove button on first entry if there's more than one
        const entries = container.querySelectorAll('.education-entry');
        if (entries.length > 1) {
            entries[0].querySelector('.btn-danger').style.display = 'block';
        }
    }
    
    function removeEducationRow(button) {
        const container = document.getElementById('educationContainer');
        const entries = container.querySelectorAll('.education-entry');
        
        if (entries.length > 1) {
            button.closest('.education-entry').remove();
            
            // Hide first remove button if only one entry left
            const remainingEntries = container.querySelectorAll('.education-entry');
            if (remainingEntries.length === 1) {
                remainingEntries[0].querySelector('.btn-danger').style.display = 'none';
            }
        }
    }
    
    // Employment history row functions - Must be global for onclick handlers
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
                        <input type="text" class="form-control" name="ref_relationship[]" 
                               placeholder="e.g., Former Supervisor">
                    </div>
                </div>
            </div>
        `;
        container.appendChild(newRow);
        
        // Show remove button on first entry if there's more than one
        const rows = container.querySelectorAll('.employment-row');
        if (rows.length > 1) {
            rows[0].querySelector('.btn-danger').style.display = 'inline-block';
        }
    }
    
    function removeEmploymentRow(button) {
        const container = document.getElementById('employmentContainer');
        const rows = container.querySelectorAll('.employment-row');
        
        if (rows.length > 1) {
            button.closest('.employment-row').remove();
            
            // Hide first remove button if only one row left
            const remainingRows = container.querySelectorAll('.employment-row');
            if (remainingRows.length === 1) {
                remainingRows[0].querySelector('.btn-danger').style.display = 'none';
            }
        }
    }
    
    // Defer initialization until jQuery and Select2 are loaded
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
        initEmployeeForm();
    } else {
        // Scripts not yet loaded, wait for DOMContentLoaded and then check again
        document.addEventListener('DOMContentLoaded', function() {
            // Use a small delay to ensure all scripts are parsed
            var checkInterval = setInterval(function() {
                if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
                    clearInterval(checkInterval);
                    initEmployeeForm();
                }
            }, 50);
            
            // Timeout after 5 seconds to prevent infinite loop
            setTimeout(function() { clearInterval(checkInterval); }, 5000);
        });
    }
    </script>