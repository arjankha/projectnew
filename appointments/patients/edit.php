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

$pageTitle = "Edit Patient";
$error_message = '';
$success_message = '';
$patient_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$patient_id) {
    header('Location: list.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $full_name = trim($_POST['full_name']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        $date_of_birth = $_POST['date_of_birth'];
        $gender = $_POST['gender'];
        $blood_group = $_POST['blood_group'];
        $address = trim($_POST['address']);
        $emergency_contact_name = trim($_POST['emergency_contact_name']);
        $emergency_contact_relationship = trim($_POST['emergency_contact_relationship']);
        $emergency_contact_phone = trim($_POST['emergency_contact_phone']);
        $medical_history = trim($_POST['medical_history']);
        $allergies = trim($_POST['allergies']);
        $current_medications = trim($_POST['current_medications']);
        $status = $_POST['status'];
        
        // Validation
        if (empty($full_name) || empty($phone)) {
            $error_message = "Full name and phone are required.";
        } else {
            $stmt = $pdo->prepare("
                UPDATE patients SET 
                    full_name = ?, phone = ?, email = ?, date_of_birth = ?, 
                    gender = ?, blood_group = ?, current_address = ?, 
                    emergency_contact_name = ?, emergency_contact_relationship = ?, 
                    emergency_contact_phone = ?, medical_history = ?, allergies = ?, 
                    current_medications = ?, status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            if ($stmt->execute([$full_name, $phone, $email, $date_of_birth, $gender, 
                               $blood_group, $address, $emergency_contact_name, 
                               $emergency_contact_relationship, $emergency_contact_phone, 
                               $medical_history, $allergies, $current_medications, 
                               $status, $patient_id])) {
                $success_message = "Patient information updated successfully!";
            } else {
                $error_message = "Error updating patient information.";
            }
        }
    }
    
    // Get patient details
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch();
    
    if (!$patient) {
        header('Location: list.php');
        exit;
    }
    
} catch (Exception $e) {
    error_log("Error in edit patient: " . $e->getMessage());
    $error_message = "An error occurred while loading patient data.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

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
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-edit me-2 text-primary"></i><?php echo $pageTitle; ?>
                            </h3>
                            <h6 class="op-7 mb-2">Edit patient information</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="list.php" class="btn btn-secondary me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to List
                            </a>
                            <a href="view.php?id=<?php echo $patient_id; ?>" class="btn btn-info">
                                <i class="fas fa-eye me-2"></i>View Patient
                            </a>
                        </div>
                    </div>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Patient Information</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="full_name">Full Name *</label>
                                                    <input type="text" class="form-control" id="full_name" name="full_name" 
                                                           value="<?php echo htmlspecialchars($patient['full_name']); ?>" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="phone">Phone *</label>
                                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                                           value="<?php echo htmlspecialchars($patient['phone']); ?>" required>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="email">Email</label>
                                                    <input type="email" class="form-control" id="email" name="email" 
                                                           value="<?php echo htmlspecialchars($patient['email'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="date_of_birth">Date of Birth</label>
                                                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                                           value="<?php echo $patient['date_of_birth']; ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="gender">Gender</label>
                                                    <select class="form-select" id="gender" name="gender">
                                                        <option value="">Select Gender</option>
                                                        <option value="male" <?php echo ($patient['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                                                        <option value="female" <?php echo ($patient['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                                                        <option value="other" <?php echo ($patient['gender'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="blood_group">Blood Group</label>
                                                    <select class="form-select" id="blood_group" name="blood_group">
                                                        <option value="">Select Blood Group</option>
                                                        <option value="A+" <?php echo ($patient['blood_group'] == 'A+') ? 'selected' : ''; ?>>A+</option>
                                                        <option value="A-" <?php echo ($patient['blood_group'] == 'A-') ? 'selected' : ''; ?>>A-</option>
                                                        <option value="B+" <?php echo ($patient['blood_group'] == 'B+') ? 'selected' : ''; ?>>B+</option>
                                                        <option value="B-" <?php echo ($patient['blood_group'] == 'B-') ? 'selected' : ''; ?>>B-</option>
                                                        <option value="AB+" <?php echo ($patient['blood_group'] == 'AB+') ? 'selected' : ''; ?>>AB+</option>
                                                        <option value="AB-" <?php echo ($patient['blood_group'] == 'AB-') ? 'selected' : ''; ?>>AB-</option>
                                                        <option value="O+" <?php echo ($patient['blood_group'] == 'O+') ? 'selected' : ''; ?>>O+</option>
                                                        <option value="O-" <?php echo ($patient['blood_group'] == 'O-') ? 'selected' : ''; ?>>O-</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="status">Status</label>
                                                    <select class="form-select" id="status" name="status">
                                                        <option value="active" <?php echo ($patient['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                                        <option value="inactive" <?php echo ($patient['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="address">Address</label>
                                            <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($patient['current_address'] ?? ''); ?></textarea>
                                        </div>

                                        <h5 class="mt-4 mb-3">Emergency Contact</h5>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="emergency_contact_name">Contact Name</label>
                                                    <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name" 
                                                           value="<?php echo htmlspecialchars($patient['emergency_contact_name'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="emergency_contact_relationship">Relationship</label>
                                                    <input type="text" class="form-control" id="emergency_contact_relationship" name="emergency_contact_relationship" 
                                                           value="<?php echo htmlspecialchars($patient['emergency_contact_relationship'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="emergency_contact_phone">Contact Phone</label>
                                                    <input type="tel" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" 
                                                           value="<?php echo htmlspecialchars($patient['emergency_contact_phone'] ?? ''); ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <h5 class="mt-4 mb-3">Medical Information</h5>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="medical_history">Medical History</label>
                                                    <textarea class="form-control" id="medical_history" name="medical_history" rows="3"><?php echo htmlspecialchars($patient['medical_history'] ?? ''); ?></textarea>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="allergies">Allergies</label>
                                                    <textarea class="form-control" id="allergies" name="allergies" rows="3"><?php echo htmlspecialchars($patient['allergies'] ?? ''); ?></textarea>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label for="current_medications">Current Medications</label>
                                                    <textarea class="form-control" id="current_medications" name="current_medications" rows="3"><?php echo htmlspecialchars($patient['current_medications'] ?? ''); ?></textarea>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group mt-4">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Update Patient
                                            </button>
                                            <a href="view.php?id=<?php echo $patient_id; ?>" class="btn btn-secondary">
                                                <i class="fas fa-times me-2"></i>Cancel
                                            </a>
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

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
</body>
</html>