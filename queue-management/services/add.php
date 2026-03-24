<?php
session_start();
require_once '../../config/config.php';
require_once '../../config/database.php';

// Get database connection
$pdo = getDatabaseConnection();

// Temporary session setup
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['full_name'] = 'Administrator';
}

$errors = [];
$success_message = '';

// Get service groups
$groups_stmt = $pdo->prepare("SELECT id, name FROM service_groups ORDER BY name");
$groups_stmt->execute();
$service_groups = $groups_stmt->fetchAll();

// Get departments
$depts_stmt = $pdo->prepare("SELECT id, name FROM departments WHERE is_clinical = 1 ORDER BY name");
$depts_stmt->execute();
$departments = $depts_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $service_code = trim(strtoupper($_POST['service_code']));
    $service_group_id = $_POST['service_group_id'] ?: null;
    $department_id = $_POST['department_id'] ?: null;
    $description = trim($_POST['description']);
    $scroll_text = trim($_POST['scroll_text']);
    $token_prefix = trim(strtoupper($_POST['token_prefix']));
    $estimated_time = (int)$_POST['estimated_time'];
    
    // Use text field value if provided, otherwise use color picker value
    $service_color = trim($_POST['service_color_text'] ?? $_POST['service_color'] ?? '#1572e8');
    if (!preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $service_color)) {
        $service_color = '#1572e8'; // Reset to default if invalid
    }
    
    $max_tokens_per_day = $_POST['max_tokens_per_day'] ?: null;
    $status = $_POST['status'] ?? 'active';
    
    // Validation
    if (empty($name)) {
        $errors[] = "Service name is required.";
    }
    
    if (empty($service_code)) {
        $errors[] = "Service code is required.";
    } elseif (!preg_match('/^[A-Z0-9]{2,10}$/', $service_code)) {
        $errors[] = "Service code must be 2-10 uppercase letters/numbers.";
    }
    
    if (empty($token_prefix)) {
        $errors[] = "Token prefix is required.";
    } elseif (!preg_match('/^[A-Z\-]{1,5}$/', $token_prefix)) {
        $errors[] = "Token prefix must be 1-5 uppercase letters and/or hyphens.";
    }
    
    if ($estimated_time < 1 || $estimated_time > 120) {
        $errors[] = "Estimated time must be between 1-120 minutes.";
    }
    
    // Check for duplicates
    if (empty($errors)) {
        try {
            $check_stmt = $pdo->prepare("SELECT id FROM queue_services WHERE name = ? OR service_code = ? OR token_prefix = ?");
            $check_stmt->execute([$name, $service_code, $token_prefix]);
            
            if ($check_stmt->fetch()) {
                $errors[] = "Service name, code, or token prefix already exists.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
    
    // Insert if no errors
    if (empty($errors)) {
        try {
            $insert_stmt = $pdo->prepare("
                INSERT INTO queue_services (
                    name, service_code, service_group_id, department_id, description, 
                    scroll_text, token_prefix, estimated_time, service_color, 
                    max_tokens_per_day, status, created_by, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            if ($insert_stmt->execute([
                $name, $service_code, $service_group_id, $department_id, $description,
                $scroll_text, $token_prefix, $estimated_time, $service_color,
                $max_tokens_per_day, $status, $_SESSION['user_id']
            ])) {
                $_SESSION['success'] = "Queue service '$name' has been created successfully!";
                header('Location: index.php');
                exit();
            } else {
                $errors[] = "Error creating queue service. Please try again.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Add Service - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/jpeg" />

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
    
    <style>
        .select2-container--default .select2-dropdown {
            z-index: 9999;
        }
        .select2-container .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
        
        /* Color input validation styles */
        .color-input-valid {
            border-color: #28a745 !important;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25) !important;
        }
        
        .color-input-invalid {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include '../../includes/sidebar.php'; ?>

        <!-- Main Panel -->
        <div class="main-panel">
            <!-- Navbar -->
            <?php include '../../includes/navbar.php'; ?>

            <!-- Main Content -->
            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Add New Service</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="../../index.php">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="../index.php">Queue Management</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="index.php">Services</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Add Service</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Add Service Form -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">Service Information</div>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($errors)): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <strong>Error!</strong>
                                            <ul class="mb-0">
                                                <?php foreach ($errors as $error): ?>
                                                    <li><?php echo htmlspecialchars($error); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($success_message)): ?>
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <form method="POST" action="add.php" class="needs-validation" novalidate>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="name" class="form-label">Service Name <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="name" name="name" 
                                                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                                           required maxlength="100">
                                                    <div class="form-text">Enter the full name of the service</div>
                                                    <div class="invalid-feedback">Please provide a service name.</div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="service_code" class="form-label">Service Code <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="service_code" name="service_code" 
                                                           value="<?php echo htmlspecialchars($_POST['service_code'] ?? ''); ?>" 
                                                           required maxlength="10" pattern="[A-Z0-9]{2,10}" style="text-transform: uppercase;">
                                                    <div class="form-text">2-10 uppercase letters/numbers (e.g., REG, OPD01)</div>
                                                    <div class="invalid-feedback">Please provide a valid service code.</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="description" class="form-label">Description</label>
                                                    <textarea class="form-control" id="description" name="description" rows="3" 
                                                              maxlength="500"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                                                    <div class="form-text">Brief description of the service (optional)</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="scroll_text" class="form-label">Scroll Text</label>
                                                    <textarea class="form-control" id="scroll_text" name="scroll_text" rows="2" 
                                                              maxlength="500" placeholder="Custom scrolling text for display screen (leave empty for default)"><?php echo htmlspecialchars($_POST['scroll_text'] ?? ''); ?></textarea>
                                                    <div class="form-text">Custom text to display on the scrolling banner (optional)</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="service_group_id" class="form-label">Service Group</label>
                                                    <select class="form-control select2" id="service_group_id" name="service_group_id">
                                                        <option value="">Select Service Group</option>
                                                        <?php foreach ($service_groups as $group): ?>
                                                            <option value="<?php echo $group['id']; ?>" 
                                                                    <?php echo (isset($_POST['service_group_id']) && $_POST['service_group_id'] == $group['id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($group['name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <div class="form-text">Optional: Assign to a service group</div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="department_id" class="form-label">Department</label>
                                                    <select class="form-control select2" id="department_id" name="department_id">
                                                        <option value="">Select Department</option>
                                                        <?php foreach ($departments as $dept): ?>
                                                            <option value="<?php echo $dept['id']; ?>" 
                                                                    <?php echo (isset($_POST['department_id']) && $_POST['department_id'] == $dept['id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($dept['name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <div class="form-text">Optional: Assign to a department</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="token_prefix" class="form-label">Token Prefix <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="token_prefix" name="token_prefix" 
                                                           value="<?php echo htmlspecialchars($_POST['token_prefix'] ?? ''); ?>" 
                                                           required maxlength="5" pattern="[A-Z\-]{1,5}" style="text-transform: uppercase;">
                                                    <div class="form-text">1-5 uppercase letters and/or hyphens (e.g., R, O, L-, XR-)</div>
                                                    <div class="invalid-feedback">Please provide a valid token prefix.</div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="service_color" class="form-label">Service Color <span class="text-danger">*</span></label>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <input type="color" class="form-control form-control-color" id="service_color" name="service_color" 
                                                               value="<?php echo htmlspecialchars($_POST['service_color'] ?? '#1572e8'); ?>" 
                                                               style="width: 50px; height: 38px;">
                                                        <input type="text" class="form-control" id="service_color_text" name="service_color_text"
                                                               value="<?php echo htmlspecialchars($_POST['service_color'] ?? '#1572e8'); ?>" 
                                                               placeholder="#1572e8" maxlength="7" style="font-family: monospace;">
                                                    </div>
                                                    <div class="form-text">Color for service display and branding</div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="estimated_time" class="form-label">Estimated Time (minutes) <span class="text-danger">*</span></label>
                                                    <input type="number" class="form-control" id="estimated_time" name="estimated_time" 
                                                           value="<?php echo htmlspecialchars($_POST['estimated_time'] ?? '5'); ?>" 
                                                           required min="1" max="120">
                                                    <div class="form-text">Average time to serve one patient</div>
                                                    <div class="invalid-feedback">Please provide estimated time (1-120 minutes).</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="max_tokens_per_day" class="form-label">Max Tokens Per Day</label>
                                                    <input type="number" class="form-control" id="max_tokens_per_day" name="max_tokens_per_day" 
                                                           value="<?php echo htmlspecialchars($_POST['max_tokens_per_day'] ?? ''); ?>" 
                                                           min="1">
                                                    <div class="form-text">Maximum tokens that can be issued per day (leave empty for unlimited)</div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                                    <select class="form-control" id="status" name="status" required>
                                                        <option value="active" <?php echo (isset($_POST['status']) && $_POST['status'] == 'active') ? 'selected' : 'selected'; ?>>Active</option>
                                                        <option value="inactive" <?php echo (isset($_POST['status']) && $_POST['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                                    </select>
                                                    <div class="form-text">Service availability status</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa fa-save"></i> Create Service
                                            </button>
                                            <a href="index.php" class="btn btn-secondary">
                                                <i class="fa fa-times"></i> Cancel
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!--   Core JS Files   -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>

    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    <!-- Select2 -->
    <script src="<?php echo asset('js/plugin/select2/select2.full.min.js'); ?>"></script>

    <!-- Bootstrap Notify -->
    <script src="<?php echo asset('js/plugin/bootstrap-notify/bootstrap-notify.min.js'); ?>"></script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('.select2').select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: function(){
                    return $(this).data('placeholder');
                },
                allowClear: true
            });

            // Color picker synchronization
            const colorPicker = document.getElementById('service_color');
            const colorText = document.getElementById('service_color_text');

            colorPicker.addEventListener('input', function() {
                colorText.value = this.value;
            });

            colorText.addEventListener('input', function() {
                // Remove any whitespace and ensure it starts with #
                let value = this.value.trim();
                if (value && !value.startsWith('#')) {
                    value = '#' + value;
                    this.value = value;
                }
                
                // Validate hex format and update color picker
                if (/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(value)) {
                    colorPicker.value = value;
                    this.classList.remove('color-input-invalid');
                    this.classList.add('color-input-valid');
                } else if (value === '') {
                    // If empty, reset to default
                    this.value = '#1572e8';
                    colorPicker.value = '#1572e8';
                    this.classList.remove('color-input-invalid', 'color-input-valid');
                } else {
                    // Invalid format
                    this.classList.remove('color-input-valid');
                    this.classList.add('color-input-invalid');
                }
            });
            
            // Remove validation classes on focus
            colorText.addEventListener('focus', function() {
                this.classList.remove('color-input-invalid', 'color-input-valid');
            });

            // Auto-generate code and prefix from name
            document.getElementById('name').addEventListener('input', function() {
                const name = this.value.trim();
                const codeField = document.getElementById('service_code');
                const prefixField = document.getElementById('token_prefix');
                
                if (name && !codeField.value) {
                    // Generate code from first letters of words
                    const words = name.split(' ');
                    let code = '';
                    if (words.length === 1) {
                        code = words[0].substring(0, 5).toUpperCase();
                    } else {
                        words.forEach(word => {
                            if (word.length > 0) {
                                code += word.charAt(0);
                            }
                        });
                        code = code.substring(0, 10).toUpperCase();
                    }
                    codeField.value = code;
                }
                
                if (name && !prefixField.value) {
                    // Generate prefix based on service name pattern
                    const words = name.split(' ');
                    let prefix = '';
                    
                    if (words.length === 1) {
                        // Single word: use first 2-3 letters + hyphen
                        prefix = words[0].substring(0, Math.min(3, words[0].length)).toUpperCase();
                        if (prefix.length >= 2) {
                            prefix += '-';
                        }
                    } else {
                        // Multiple words: use first letter of each word + hyphen
                        words.forEach(word => {
                            if (word.length > 0) {
                                prefix += word.charAt(0).toUpperCase();
                            }
                        });
                        if (prefix.length >= 2) {
                            prefix += '-';
                        }
                    }
                    
                    // Ensure it's within 5 character limit
                    if (prefix.length > 5) {
                        prefix = prefix.substring(0, 4) + '-';
                    }
                    
                    prefixField.value = prefix;
                }
            });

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
        });
    </script>
</body>
</html>
