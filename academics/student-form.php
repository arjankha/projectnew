<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check permission for this page
checkPagePermission('academics.edit_students');

// Check if user has permission to edit students
if (!hasPermission('academics.edit_students')) {
    header('Location: ' . url('403.php'));
    exit;
}

$student_id = $_GET['id'] ?? null;
$is_edit = isset($_GET['edit']) || $student_id;
$student = null;
$programs = [];
$batches = [];
$settings = [];
$countries = [];
$generated_student_id = '';
$auto_increment_enabled = false;
$error_message = '';

try {
    $pdo = getDatabaseConnection();
    
    // Load settings
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'save_student') {
            if ($_POST['student_db_id']) {
                // Update existing student
                $stmt = $pdo->prepare("
                    UPDATE academic_students 
                    SET student_id = ?, exam_roll_number = ?, rank = ?, first_name = ?, middle_name = ?, last_name = ?, email = ?, blood_group = ?, phone = ?, 
                        date_of_birth = ?, gender = ?, nationality = ?, country_id = ?, address = ?, program_id = ?, batch_id = ?, 
                        enrollment_date = ?, father_name = ?, mother_name = ?, parents_phone = ?, parents_email = ?,
                        guardian_name = ?, guardian_phone = ?, local_guardian_name = ?, local_guardian_phone = ?,
                        local_guardian_address = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $_POST['student_id'],
                    $_POST['exam_roll_number'],
                    $_POST['rank'] ?: null,
                    $_POST['first_name'],
                    $_POST['middle_name'] ?: null,
                    $_POST['last_name'],
                    $_POST['email'],
                    $_POST['blood_group'],
                    $_POST['phone'],
                    $_POST['date_of_birth'],
                    $_POST['gender'],
                    $_POST['nationality'],
                    $_POST['country_id'] ?: null,
                    $_POST['address'],
                    $_POST['program_id'],
                    $_POST['batch_id'],
                    $_POST['enrollment_date'],
                    $_POST['father_name'],
                    $_POST['mother_name'],
                    $_POST['parents_phone'],
                    $_POST['parents_email'],
                    $_POST['guardian_name'],
                    $_POST['guardian_phone'],
                    $_POST['local_guardian_name'],
                    $_POST['local_guardian_phone'],
                    $_POST['local_guardian_address'],
                    $_POST['status'],
                    $_POST['student_db_id']
                ]);
                $_SESSION['success_message'] = 'Student updated successfully!';
                    } else {
                        // Add new student
                        $stmt = $pdo->prepare("
                            INSERT INTO academic_students 
                            (student_id, exam_roll_number, rank, first_name, middle_name, last_name, email, blood_group, phone, date_of_birth, gender, nationality, country_id,
                             address, program_id, batch_id, enrollment_date, father_name, mother_name, parents_phone, 
                             parents_email, guardian_name, guardian_phone, local_guardian_name, local_guardian_phone, 
                             local_guardian_address, status, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
                        ");
                        $stmt->execute([
                            $_POST['student_id'],
                            $_POST['exam_roll_number'],
                            $_POST['rank'] ?: null,
                            $_POST['first_name'],
                            $_POST['middle_name'] ?: null,
                            $_POST['last_name'],
                            $_POST['email'],
                            $_POST['blood_group'],
                            $_POST['phone'],
                            $_POST['date_of_birth'],
                            $_POST['gender'],
                            $_POST['nationality'],
                            $_POST['country_id'] ?: null,
                            $_POST['address'],
                            $_POST['program_id'],
                            $_POST['batch_id'],
                            $_POST['enrollment_date'],
                            $_POST['father_name'],
                            $_POST['mother_name'],
                            $_POST['parents_phone'],
                            $_POST['parents_email'],
                            $_POST['guardian_name'],
                            $_POST['guardian_phone'],
                            $_POST['local_guardian_name'],
                            $_POST['local_guardian_phone'],
                            $_POST['local_guardian_address']
                        ]);
                        
                        $student_db_id = $pdo->lastInsertId();
                        
                        // Create user account for student
                        $student_role_id = $pdo->query("SELECT id FROM roles WHERE name = 'student'")->fetchColumn();
                        
                        if ($student_role_id) {
                            // Generate username from student ID
                            $username = strtolower($_POST['student_id']);
                            // Default password is student ID
                            $default_password = $_POST['student_id'];
                            $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
                            
                            // Create full name
                            $full_name = trim($_POST['first_name'] . ' ' . ($_POST['middle_name'] ?? '') . ' ' . $_POST['last_name']);
                            
                            // Insert user
                            $user_stmt = $pdo->prepare("
                                INSERT INTO users (username, password, full_name, email, phone, role_id, is_active, created_at)
                                VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
                            ");
                            $user_stmt->execute([
                                $username,
                                $hashed_password,
                                $full_name,
                                $_POST['email'],
                                $_POST['phone'],
                                $student_role_id
                            ]);
                        }
                        
                        // Update batch student count
                        $pdo->prepare("UPDATE academic_batches SET total_students = total_students + 1 WHERE id = ?")->execute([$_POST['batch_id']]);
                
                $_SESSION['success_message'] = 'Student added successfully!';
            }
            
            header('Location: students.php');
            exit;
        }
    }
    
    // Fetch student data if editing
    if ($student_id) {
        $stmt = $pdo->prepare("
            SELECT s.*, p.program_name, b.batch_name
            FROM academic_students s
            LEFT JOIN academic_programs p ON s.program_id = p.id
            LEFT JOIN academic_batches b ON s.batch_id = b.id
            WHERE s.id = ? AND s.is_active = 1
        ");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
        
        if (!$student) {
            $_SESSION['error_message'] = 'Student not found';
            header('Location: students.php');
            exit;
        }
    }
    
    // Fetch programs and batches
    $programs = $pdo->query("SELECT id, program_name FROM academic_programs WHERE is_active = 1 ORDER BY program_name")->fetchAll();
    $batches = $pdo->query("SELECT id, batch_name, program_id FROM academic_batches WHERE is_active = 1 ORDER BY batch_name")->fetchAll();
    
    // Fetch countries for nationality dropdown
    $countries = $pdo->query("SELECT id, name, nationality_name FROM countries WHERE is_active = 1 ORDER BY name")->fetchAll();
    
    // Generate student ID if adding new
    $generated_student_id = '';
    $auto_increment_enabled = getSetting('auto_increment_student', '0') == '1';
    
    if (!$student) {
        if ($auto_increment_enabled) {
            // Auto-generate ID
            $generated_student_id = generateStudentId($pdo);
        } else {
            // Get next suggested ID based on prefix
            $prefix = getSetting('student_prefix', 'STU');
            $length = getSetting('student_number_length', '6');
            
            // Get last student ID to suggest next
            $stmt = $pdo->query("SELECT student_id FROM academic_students ORDER BY id DESC LIMIT 1");
            $last = $stmt->fetch();
            
            if ($last && preg_match('/' . preg_quote($prefix, '/') . '(\d+)/', $last['student_id'], $matches)) {
                $next_number = intval($matches[1]) + 1;
                $padding = max(2, intval($length));
                $generated_student_id = $prefix . str_pad($next_number, $padding, '0', STR_PAD_LEFT);
            } else {
                $padding = max(2, intval($length));
                $generated_student_id = $prefix . str_pad(1, $padding, '0', STR_PAD_LEFT);
            }
        }
    }
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
    error_log("Student form error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
}

$page_title = $student ? ($is_edit ? 'Edit Student' : 'Student Details') : 'Add New Student';
$is_readonly = $student && !isset($_GET['edit']);
$pageTitle = $page_title . ' - ' . APP_NAME;
?>
                    <div class="page-header">
                        <h3 class="fw-bold mb-3"><?php echo $page_title; ?></h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home"><a href="<?php echo url('index.php'); ?>"><i class="icon-home"></i></a></li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">Academics</li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item"><a href="students.php">Students</a></li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item"><?php echo $student ? ($is_edit ? 'Edit' : 'View') : 'Add'; ?></li>
                        </ul>
                    </div>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <h4 class="card-title mb-0"><?php echo $page_title; ?></h4>
                                        <div>
                                            <?php if ($student && $is_readonly): ?>
                                                <a href="?id=<?php echo $student['id']; ?>&edit=1" class="btn btn-warning btn-sm">
                                                    <i class="fa fa-edit"></i> Edit
                                                </a>
                                            <?php endif; ?>
                                            <a href="students.php" class="btn btn-secondary btn-sm">
                                                <i class="fa fa-arrow-left"></i> Back to List
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="save_student">
                                        <input type="hidden" name="student_db_id" value="<?php echo $student['id'] ?? ''; ?>">
                                        
                                        <h5 class="mb-3">Personal Information</h5>
                                        
                                        <?php if (!$student && $auto_increment_enabled): ?>
                                            <!-- Hidden field for auto-generated ID -->
                                            <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($generated_student_id); ?>">
                                            <div class="alert alert-info mb-3">
                                                <i class="fas fa-info-circle"></i> Student ID will be auto-generated: <strong><?php echo htmlspecialchars($generated_student_id); ?></strong>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="row">
                                            <?php if ($student || !$auto_increment_enabled): ?>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Student ID <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="student_id" id="student_id"
                                                       value="<?php echo htmlspecialchars($student['student_id'] ?? $generated_student_id); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : 'required'; ?>
                                                       placeholder="<?php echo getSetting('student_prefix', 'STU'); ?>01">
                                                <div class="small text-muted">Suggested: <?php echo htmlspecialchars($generated_student_id); ?></div>
                                            </div>
                                            <?php endif; ?>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">First Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="first_name" 
                                                       value="<?php echo htmlspecialchars($student['first_name'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : 'required'; ?>>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Middle Name</label>
                                                <input type="text" class="form-control" name="middle_name" 
                                                       value="<?php echo htmlspecialchars($student['middle_name'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="last_name" 
                                                       value="<?php echo htmlspecialchars($student['last_name'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : 'required'; ?>>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Exam Roll Number</label>
                                                <input type="text" class="form-control" name="exam_roll_number" 
                                                       value="<?php echo htmlspecialchars($student['exam_roll_number'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>
                                                       placeholder="Enter exam roll number">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Rank</label>
                                                <input type="number" class="form-control" name="rank" 
                                                       value="<?php echo htmlspecialchars($student['rank'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>
                                                       placeholder="Enter rank" min="1">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Student Email</label>
                                                <input type="email" class="form-control" name="email" 
                                                       value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Contact No</label>
                                                <input type="text" class="form-control" name="phone" 
                                                       value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Blood Group</label>
                                                <select name="blood_group" class="form-select" <?php echo $is_readonly ? 'disabled' : ''; ?>>
                                                    <option value="">-- Select --</option>
                                                    <option value="A+" <?php echo ($student['blood_group'] ?? '') === 'A+' ? 'selected' : ''; ?>>A+</option>
                                                    <option value="A-" <?php echo ($student['blood_group'] ?? '') === 'A-' ? 'selected' : ''; ?>>A-</option>
                                                    <option value="B+" <?php echo ($student['blood_group'] ?? '') === 'B+' ? 'selected' : ''; ?>>B+</option>
                                                    <option value="B-" <?php echo ($student['blood_group'] ?? '') === 'B-' ? 'selected' : ''; ?>>B-</option>
                                                    <option value="O+" <?php echo ($student['blood_group'] ?? '') === 'O+' ? 'selected' : ''; ?>>O+</option>
                                                    <option value="O-" <?php echo ($student['blood_group'] ?? '') === 'O-' ? 'selected' : ''; ?>>O-</option>
                                                    <option value="AB+" <?php echo ($student['blood_group'] ?? '') === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                                    <option value="AB-" <?php echo ($student['blood_group'] ?? '') === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Date of Birth</label>
                                                <input type="date" class="form-control" name="date_of_birth" 
                                                       value="<?php echo $student['date_of_birth'] ?? ''; ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Nationality</label>
                                                <select name="nationality" id="nationality" class="form-select select2" <?php echo $is_readonly ? 'disabled' : ''; ?>>
                                                    <option value="">-- Select Nationality --</option>
                                                    <?php foreach ($countries as $country): ?>
                                                        <option value="<?= htmlspecialchars($country['nationality_name']) ?>" 
                                                                data-country-id="<?= $country['id'] ?>"
                                                                <?php echo ($student['nationality'] ?? '') === $country['nationality_name'] ? 'selected' : ''; ?>>
                                                            <?= htmlspecialchars($country['nationality_name']) ?> (<?= htmlspecialchars($country['name']) ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <input type="hidden" name="country_id" id="country_id" value="<?php echo $student['country_id'] ?? ''; ?>">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Address</label>
                                                <input type="text" class="form-control" name="address" 
                                                       value="<?php echo htmlspecialchars($student['address'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-12 mb-3">
                                                <label class="form-label">Gender</label>
                                                <select name="gender" class="form-select" <?php echo $is_readonly ? 'disabled' : ''; ?>>
                                                    <option value="">-- Select --</option>
                                                    <option value="male" <?php echo ($student['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                                    <option value="female" <?php echo ($student['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                                    <option value="other" <?php echo ($student['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <hr class="my-4">
                                        <h5 class="mb-3">Academic Information</h5>
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Program <span class="text-danger">*</span></label>
                                                <select name="program_id" id="program_id" class="form-select select2" 
                                                        <?php echo $is_readonly ? 'disabled' : 'required'; ?> 
                                                        onchange="filterBatches()">
                                                    <option value="">-- Select Program --</option>
                                                    <?php foreach ($programs as $prog): ?>
                                                        <option value="<?= $prog['id'] ?>" <?php echo ($student['program_id'] ?? '') == $prog['id'] ? 'selected' : ''; ?>>
                                                            <?= htmlspecialchars($prog['program_name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Batch <span class="text-danger">*</span></label>
                                                <select name="batch_id" id="batch_id" class="form-select select2" 
                                                        <?php echo $is_readonly ? 'disabled' : 'required'; ?>
                                                        data-selected="<?php echo $student['batch_id'] ?? ''; ?>">
                                                    <option value="">-- Select Program First --</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Enrollment Date <span class="text-danger">*</span></label>
                                                <input type="date" class="form-control" name="enrollment_date" 
                                                       value="<?php echo $student['enrollment_date'] ?? ''; ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : 'required'; ?>>
                                            </div>
                                        </div>
                                        
                                        <?php if ($student): ?>
                                        <div class="row">
                                            <div class="col-md-12 mb-3">
                                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                                <select name="status" class="form-select" <?php echo $is_readonly ? 'disabled' : 'required'; ?>>
                                                    <option value="active" <?php echo ($student['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="graduated" <?php echo ($student['status'] ?? '') === 'graduated' ? 'selected' : ''; ?>>Graduated</option>
                                                    <option value="dropped" <?php echo ($student['status'] ?? '') === 'dropped' ? 'selected' : ''; ?>>Dropped</option>
                                                    <option value="suspended" <?php echo ($student['status'] ?? '') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                                </select>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <hr class="my-4">
                                        <h5 class="mb-3">Parent/Guardian Information</h5>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Father's Name</label>
                                                <input type="text" class="form-control" name="father_name" 
                                                       value="<?php echo htmlspecialchars($student['father_name'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Mother's Name</label>
                                                <input type="text" class="form-control" name="mother_name" 
                                                       value="<?php echo htmlspecialchars($student['mother_name'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Parents Number</label>
                                                <input type="text" class="form-control" name="parents_phone" 
                                                       value="<?php echo htmlspecialchars($student['parents_phone'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Parents Email</label>
                                                <input type="email" class="form-control" name="parents_email" 
                                                       value="<?php echo htmlspecialchars($student['parents_email'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Guardian Name</label>
                                                <input type="text" class="form-control" name="guardian_name" 
                                                       value="<?php echo htmlspecialchars($student['guardian_name'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-12 mb-3">
                                                <label class="form-label">Guardian Phone</label>
                                                <input type="text" class="form-control" name="guardian_phone" 
                                                       value="<?php echo htmlspecialchars($student['guardian_phone'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                        </div>
                                        
                                        <hr class="my-4">
                                        <h5 class="mb-3">Local Guardian Information</h5>
                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Local Guardian Name</label>
                                                <input type="text" class="form-control" name="local_guardian_name" 
                                                       value="<?php echo htmlspecialchars($student['local_guardian_name'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Local Guardian Contact Number</label>
                                                <input type="text" class="form-control" name="local_guardian_phone" 
                                                       value="<?php echo htmlspecialchars($student['local_guardian_phone'] ?? ''); ?>" 
                                                       <?php echo $is_readonly ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Local Guardian Address</label>
                                                <textarea class="form-control" name="local_guardian_address" rows="1" 
                                                          <?php echo $is_readonly ? 'readonly' : ''; ?>><?php echo htmlspecialchars($student['local_guardian_address'] ?? ''); ?></textarea>
                                            </div>
                                        </div>
                                        
                                        <?php if (!$is_readonly): ?>
                                        <div class="row mt-4">
                                            <div class="col-md-12">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fa fa-save"></i> <?php echo $student ? 'Update' : 'Save'; ?> Student
                                                </button>
                                                <a href="students.php" class="btn btn-secondary">
                                                    <i class="fa fa-times"></i> Cancel
                                                </a>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
    // Initialize Select2
    $(document).ready(function() {
        $('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: function() {
                return $(this).find('option:first').text();
            },
            allowClear: true
        });
        
        // Update country_id when nationality is selected
        $('#nationality').on('change', function() {
            var selectedOption = $(this).find('option:selected');
            var countryId = selectedOption.data('country-id');
            $('#country_id').val(countryId || '');
        });
        
        // Load batches on page load if editing
        <?php if ($student && $student['program_id']): ?>
        setTimeout(function() {
            loadBatches(<?php echo $student['program_id']; ?>);
        }, 100);
        <?php endif; ?>
    });
    
    // Handle program change - load batches via AJAX
    $('#program_id').on('change', function() {
        // Close the program dropdown
        $(this).select2('close');
        loadBatches($(this).val());
    });
    
    function loadBatches(programId) {
        var batchSelect = $('#batch_id');
        var selectedBatch = batchSelect.data('selected') || batchSelect.val();
        
        // Destroy Select2 before updating options
        if (batchSelect.data('select2')) {
            batchSelect.select2('destroy');
        }
        
        if (!programId) {
            // No program selected - clear batches
            batchSelect.html('<option value="">-- Select Program First --</option>');
            batchSelect.select2({
                theme: 'bootstrap-5',
                width: '100%',
                allowClear: true
            });
            return;
        }
        
        // Show loading state
        batchSelect.html('<option value="">Loading...</option>');
        
        // Fetch batches via AJAX
        $.ajax({
            url: 'ajax/get_batches.php',
            method: 'GET',
            data: { program_id: programId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    var options = '<option value="">-- Select Batch --</option>';
                    
                    if (response.batches.length === 0) {
                        options = '<option value="">-- No Batches Available --</option>';
                    } else {
                        response.batches.forEach(function(batch) {
                            var selected = (selectedBatch == batch.id) ? 'selected' : '';
                            options += '<option value="' + batch.id + '" ' + selected + '>' + batch.batch_name + '</option>';
                        });
                    }
                    
                    batchSelect.html(options);
                    
                    // Reinitialize Select2
                    batchSelect.select2({
                        theme: 'bootstrap-5',
                        width: '100%',
                        allowClear: true
                    });
                } else {
                    alert('Error loading batches: ' + response.message);
                    batchSelect.html('<option value="">-- Error Loading Batches --</option>');
                }
            },
            error: function() {
                alert('Error connecting to server');
                batchSelect.html('<option value="">-- Error Loading Batches --</option>');
            }
        });
    }
    </script>
