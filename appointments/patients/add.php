<?php
session_start();
require_once '../../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Ensure user_id is set for permissions system
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default admin user
}

$pageTitle = "Add Patient";
$error_message = '';
$success_message = '';

try {
    $pdo = getDatabaseConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Sanitization functions
        function sanitizeInput($input) {
            return $input ? trim(htmlspecialchars($input)) : null;
        }
        
        function sanitizeDate($date) {
            if (!$date) return null;
            $dateObj = DateTime::createFromFormat('Y-m-d', $date);
            return $dateObj ? $dateObj->format('Y-m-d') : null;
        }
        
        // Calculate accurate age from date of birth
        function calculateAgeFromDOB($dateOfBirth) {
            if (!$dateOfBirth) return null;
            $dob = new DateTime($dateOfBirth);
            $today = new DateTime();
            return $today->diff($dob)->y;
        }
        
        // Calculate approximate DOB from age
        function calculateDOBFromAge($age) {
            if (!$age || $age < 0 || $age > 150) return null;
            $today = new DateTime();
            $dob = clone $today;
            $dob->sub(new DateInterval('P' . $age . 'Y'));
            return $dob->format('Y-m-d');
        }
        
        // Validate required fields
        $required_fields = ['first_name', 'last_name', 'phone', 'date_of_birth', 'gender'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = ucwords(str_replace('_', ' ', $field));
            }
        }
        
        if (!empty($missing_fields)) {
            $error_message = "Please fill in the following required fields: " . implode(', ', $missing_fields);
        } else {
            // Check if phone number already exists
            $stmt = $pdo->prepare("SELECT id FROM patients WHERE phone = ?");
            $stmt->execute([sanitizeInput($_POST['phone'])]);
            
            if ($stmt->fetch()) {
                $error_message = "A patient with this phone number already exists.";
            } else {
                // Insert new patient  
                $sql = "INSERT INTO patients (
                    title, first_name, last_name, middle_name, email, phone, secondary_phone,
                    date_of_birth, age, gender, nationality, marital_status,
                    current_address, city, state_province,
                    postal_code, country, registration_date, status, created_by
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                )";
                
                $stmt = $pdo->prepare($sql);
                
                // Calculate age and DOB with proper validation
                $age = null;
                $dateOfBirth = sanitizeDate($_POST['date_of_birth']);
                
                if (!empty($_POST['age']) && is_numeric($_POST['age'])) {
                    $inputAge = (int)$_POST['age'];
                    if ($inputAge >= 0 && $inputAge <= 150) {
                        $age = $inputAge;
                        // If DOB is not provided, calculate it from age
                        if (!$dateOfBirth) {
                            $dateOfBirth = calculateDOBFromAge($age);
                        }
                    }
                }
                
                // If age is not provided but DOB is, calculate age
                if (!$age && $dateOfBirth) {
                    $age = calculateAgeFromDOB($dateOfBirth);
                }
                
                $result = $stmt->execute([
                    sanitizeInput($_POST['title']) ?: 'Mr',
                    sanitizeInput($_POST['first_name']),
                    sanitizeInput($_POST['last_name']),
                    sanitizeInput($_POST['middle_name']),
                    sanitizeInput($_POST['email']),
                    sanitizeInput($_POST['phone']),
                    sanitizeInput($_POST['secondary_phone']),
                    $dateOfBirth,
                    $age,
                    sanitizeInput($_POST['gender']),
                    sanitizeInput($_POST['nationality']) ?: 'Nepali',
                    sanitizeInput($_POST['marital_status']),
                    sanitizeInput($_POST['current_address']),
                    sanitizeInput($_POST['city']),
                    sanitizeInput($_POST['state_province']),
                    sanitizeInput($_POST['postal_code']),
                    sanitizeInput($_POST['country']) ?: 'Nepal',
                    date('Y-m-d'),
                    'active',
                    $_SESSION['user_id']
                ]);
                
                if ($result) {
                    $patient_id = $pdo->lastInsertId();
                    
                    // Get the auto-generated patient_id
                    $stmt = $pdo->prepare("SELECT patient_id FROM patients WHERE id = ?");
                    $stmt->execute([$patient_id]);
                    $generated_patient_id = $stmt->fetchColumn();
                    
                    $success_message = "Patient registered successfully! Patient ID: " . $generated_patient_id;
                    
                    // Clear form data
                    $_POST = [];
                } else {
                    $error_message = "Error registering patient. Please try again.";
                }
            }
        }
    }
} catch (Exception $e) {
    error_log("Error in add patient: " . $e->getMessage());
    $error_message = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- Fonts and icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
    <script>
        WebFont.load({
            google: { families: ["Public Sans:300,400,500,600,700"] },
            custom: {
                families: ["Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"],
                urls: ["<?php echo asset('css/fonts.min.css'); ?>"],
            },
            active: function () {
                sessionStorage.fonts = true;
            },
        });
    </script>

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>

<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">
                            <i class="fas fa-user-plus me-2 text-primary"></i><?php echo $pageTitle; ?>
                        </h3>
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
                                <a href="<?php echo url('appointments/index.php'); ?>">Appointments</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="list.php">Patients</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item active">
                                Add Patient
                            </li>
                        </ul>
                    </div>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Patient Registration Form -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">Patient Registration Form</h4>
                                        <a href="list.php" class="btn btn-outline-primary ms-auto">
                                            <i class="fas fa-list me-1"></i>View All Patients
                                        </a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <form method="POST" class="needs-validation" novalidate>
                                        
                                        <!-- Personal Information -->
                                        <div class="row">
                                            <div class="col-12">
                                                <h5 class="text-primary border-bottom pb-2 mb-3">
                                                    <i class="fas fa-user me-2"></i>Personal Information
                                                </h5>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label for="title" class="form-label">Title</label>
                                                    <select class="form-select" id="title" name="title">
                                                        <option value="Mr" <?php echo (isset($_POST['title']) && $_POST['title'] == 'Mr') ? 'selected' : ''; ?>>Mr</option>
                                                        <option value="Mrs" <?php echo (isset($_POST['title']) && $_POST['title'] == 'Mrs') ? 'selected' : ''; ?>>Mrs</option>
                                                        <option value="Ms" <?php echo (isset($_POST['title']) && $_POST['title'] == 'Ms') ? 'selected' : ''; ?>>Ms</option>
                                                        <option value="Dr" <?php echo (isset($_POST['title']) && $_POST['title'] == 'Dr') ? 'selected' : ''; ?>>Dr</option>
                                                        <option value="Prof" <?php echo (isset($_POST['title']) && $_POST['title'] == 'Prof') ? 'selected' : ''; ?>>Prof</option>
                                                        <option value="Master" <?php echo (isset($_POST['title']) && $_POST['title'] == 'Master') ? 'selected' : ''; ?>>Master</option>
                                                        <option value="Miss" <?php echo (isset($_POST['title']) && $_POST['title'] == 'Miss') ? 'selected' : ''; ?>>Miss</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                                           value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                                                    <div class="invalid-feedback">First name is required.</div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="middle_name" class="form-label">Middle Name</label>
                                                    <input type="text" class="form-control" id="middle_name" name="middle_name" 
                                                           value="<?php echo htmlspecialchars($_POST['middle_name'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                                           value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                                                    <div class="invalid-feedback">Last name is required.</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="email" class="form-label">Email Address</label>
                                                    <input type="email" class="form-control" id="email" name="email" 
                                                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                                                    <div class="invalid-feedback">Phone number is required.</div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="secondary_phone" class="form-label">Secondary Phone</label>
                                                    <input type="tel" class="form-control" id="secondary_phone" name="secondary_phone" 
                                                           value="<?php echo htmlspecialchars($_POST['secondary_phone'] ?? ''); ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="date_of_birth" class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                                           value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>" required>
                                                    <div class="invalid-feedback">Date of birth is required.</div>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label for="age" class="form-label">Age</label>
                                                    <input type="number" class="form-control" id="age" name="age" min="0" max="150"
                                                           value="<?php echo htmlspecialchars($_POST['age'] ?? ''); ?>" 
                                                           placeholder="Years">
                                                    <small class="form-text text-muted">Auto-calculated from DOB</small>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="gender" name="gender" required>
                                                        <option value="">Select Gender</option>
                                                        <option value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                                                        <option value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                                                        <option value="other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                                    </select>
                                                    <div class="invalid-feedback">Gender is required.</div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="blood_group" class="form-label">Blood Group</label>
                                                    <select class="form-select" id="blood_group" name="blood_group">
                                                        <option value="Unknown">Unknown</option>
                                                        <option value="A+" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'A+') ? 'selected' : ''; ?>>A+</option>
                                                        <option value="A-" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'A-') ? 'selected' : ''; ?>>A-</option>
                                                        <option value="B+" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'B+') ? 'selected' : ''; ?>>B+</option>
                                                        <option value="B-" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'B-') ? 'selected' : ''; ?>>B-</option>
                                                        <option value="AB+" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'AB+') ? 'selected' : ''; ?>>AB+</option>
                                                        <option value="AB-" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'AB-') ? 'selected' : ''; ?>>AB-</option>
                                                        <option value="O+" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'O+') ? 'selected' : ''; ?>>O+</option>
                                                        <option value="O-" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'O-') ? 'selected' : ''; ?>>O-</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="marital_status" class="form-label">Marital Status</label>
                                                    <select class="form-select" id="marital_status" name="marital_status">
                                                        <option value="single" <?php echo (isset($_POST['marital_status']) && $_POST['marital_status'] == 'single') ? 'selected' : ''; ?>>Single</option>
                                                        <option value="married" <?php echo (isset($_POST['marital_status']) && $_POST['marital_status'] == 'married') ? 'selected' : ''; ?>>Married</option>
                                                        <option value="divorced" <?php echo (isset($_POST['marital_status']) && $_POST['marital_status'] == 'divorced') ? 'selected' : ''; ?>>Divorced</option>
                                                        <option value="widowed" <?php echo (isset($_POST['marital_status']) && $_POST['marital_status'] == 'widowed') ? 'selected' : ''; ?>>Widowed</option>
                                                        <option value="separated" <?php echo (isset($_POST['marital_status']) && $_POST['marital_status'] == 'separated') ? 'selected' : ''; ?>>Separated</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Address Information -->
                                        <div class="row mt-4">
                                            <div class="col-12">
                                                <h5 class="text-primary border-bottom pb-2 mb-3">
                                                    <i class="fas fa-map-marker-alt me-2"></i>Address Information
                                                </h5>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="current_address" class="form-label">Address</label>
                                                    <textarea class="form-control" id="current_address" name="current_address" rows="2"><?php echo htmlspecialchars($_POST['current_address'] ?? ''); ?></textarea>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="city" class="form-label">City</label>
                                                    <input type="text" class="form-control" id="city" name="city" 
                                                           value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="state_province" class="form-label">State/Province</label>
                                                    <input type="text" class="form-control" id="state_province" name="state_province" 
                                                           value="<?php echo htmlspecialchars($_POST['state_province'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="postal_code" class="form-label">Postal Code</label>
                                                    <input type="text" class="form-control" id="postal_code" name="postal_code" 
                                                           value="<?php echo htmlspecialchars($_POST['postal_code'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label for="country" class="form-label">Country</label>
                                                    <input type="text" class="form-control" id="country" name="country" 
                                                           value="<?php echo htmlspecialchars($_POST['country'] ?? 'Nepal'); ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Form Actions -->
                                        <div class="row mt-4">
                                            <div class="col-12">
                                                <div class="d-flex justify-content-between">
                                                    <a href="list.php" class="btn btn-secondary">
                                                        <i class="fas fa-times me-2"></i>Cancel
                                                    </a>
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fas fa-save me-2"></i>Register Patient
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Additional JS after footer -->
    <script>
        // Bootstrap form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // Age and Date of Birth calculation functions
        function calculateAge(birthDate) {
            const today = new Date();
            const birth = new Date(birthDate);
            let age = today.getFullYear() - birth.getFullYear();
            const monthDiff = today.getMonth() - birth.getMonth();
            
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
                age--;
            }
            
            return age;
        }
        
        function calculateDOBFromAge(age) {
            const today = new Date();
            const calculatedDOB = new Date(today);
            calculatedDOB.setFullYear(today.getFullYear() - age);
            return calculatedDOB.toISOString().split('T')[0];
        }

        // Auto-calculate age when date of birth changes
        $('#date_of_birth').on('change', function() {
            const dobValue = $(this).val();
            if (dobValue) {
                const age = calculateAge(dobValue);
                if (age >= 0 && age <= 150) {
                    $('#age').val(age);
                } else {
                    $('#age').val('');
                    if (age < 0) {
                        alert('Date of birth cannot be in the future.');
                        $(this).val('');
                    }
                }
            } else {
                $('#age').val('');
            }
        });

        // Auto-calculate DOB when age changes
        $('#age').on('input', function() {
            const ageValue = parseInt($(this).val());
            const dobField = $('#date_of_birth');
            
            if (ageValue >= 0 && ageValue <= 150) {
                const calculatedDOB = calculateDOBFromAge(ageValue);
                dobField.val(calculatedDOB);
                dobField.data('calculated-from-age', true);
            } else if (!ageValue) {
                // If age is cleared and DOB was calculated from age, clear DOB too
                if (dobField.data('calculated-from-age')) {
                    dobField.val('');
                    dobField.removeData('calculated-from-age');
                }
            }
        });
        
        // Track manual DOB changes to distinguish from calculated ones
        $('#date_of_birth').on('input change', function() {
            if (!$(this).data('calculated-from-age')) {
                $(this).data('manually-set', true);
            }
            $(this).removeData('calculated-from-age');
        });

        // Copy current address to permanent address
        $('#current_address').on('input', function() {
            if ($('#permanent_address').val() === '') {
                $('#permanent_address').val($(this).val());
            }
        });

        // Auto-format phone numbers
        $('input[type="tel"]').on('input', function() {
            let value = $(this).val().replace(/\D/g, '');
            if (value.length === 10) {
                $(this).val(value.replace(/(\d{3})(\d{3})(\d{4})/, '$1-$2-$3'));
            }
        });

        // Date validation - don't allow future dates for DOB
        $('#date_of_birth').attr('max', new Date().toISOString().split('T')[0]);
        
        // Age validation
        $('#age').on('input', function() {
            const age = parseInt($(this).val());
            if (age < 0 || age > 150) {
                $(this).addClass('is-invalid');
                if (!$(this).siblings('.invalid-feedback').length) {
                    $(this).after('<div class="invalid-feedback">Age must be between 0 and 150.</div>');
                }
            } else {
                $(this).removeClass('is-invalid');
                $(this).siblings('.invalid-feedback').remove();
            }
        });
    </script>
</body>
</html>
