<?php
/**
 * Patient Profile Page - Using Centralized CSS
 */
require_once __DIR__ . "/../includes/session-init.php";

// Check authentication
if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';

$pdo = getDatabaseConnection();

// Get patient info
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
$stmt->execute([$_SESSION['patient_id']]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

// Get hospital settings
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalFavicon = getSetting('hospital_favicon', '');
$primaryColor = getSetting('primary_color', '#0f477c');

// Handle form submission
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        try {
            $stmt = $pdo->prepare("
                UPDATE patients SET 
                    title = ?,
                    first_name = ?,
                    middle_name = ?,
                    last_name = ?,
                    full_name = ?,
                    date_of_birth = ?,
                    gender = ?,
                    height = ?,
                    weight = ?,
                    blood_group = ?,
                    email = ?,
                    address = ?,
                    emergency_contact_name = ?,
                    emergency_contact_phone = ?
                WHERE id = ?
            ");
            
            $fullName = trim(($_POST['first_name'] ?? '') . ' ' . ($_POST['middle_name'] ?? '') . ' ' . ($_POST['last_name'] ?? ''));
            
            $stmt->execute([
                $_POST['title'] ?? 'Mr',
                $_POST['first_name'] ?? '',
                $_POST['middle_name'] ?? '',
                $_POST['last_name'] ?? '',
                $fullName,
                $_POST['date_of_birth'] ?? null,
                $_POST['gender'] ?? '',
                !empty($_POST['height']) ? $_POST['height'] : null,
                !empty($_POST['weight']) ? $_POST['weight'] : null,
                $_POST['blood_group'] ?? '',
                $_POST['email'] ?? '',
                $_POST['address'] ?? '',
                $_POST['emergency_contact_name'] ?? '',
                $_POST['emergency_contact_phone'] ?? '',
                $_SESSION['patient_id']
            ]);
            
            $message = 'Profile updated successfully!';
            $messageType = 'success';
            
            // Refresh patient data
            $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
            $stmt->execute([$_SESSION['patient_id']]);
            $patient = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $message = 'Failed to update profile';
            $messageType = 'danger';
        }
    }
    
    if ($action === 'upload_photo') {
        try {
            error_log("Upload photo request received for patient: " . $_SESSION['patient_id']);
            error_log("FILES: " . print_r($_FILES, true));
            
            if (!isset($_FILES['profile_photo'])) {
                throw new Exception('No file in request');
            }
            
            if ($_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
                $uploadErrors = [
                    UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
                    UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                    UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                    UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                    UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                    UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                    UPLOAD_ERR_EXTENSION => 'Upload stopped by extension'
                ];
                $errorCode = $_FILES['profile_photo']['error'];
                throw new Exception($uploadErrors[$errorCode] ?? 'Unknown upload error: ' . $errorCode);
            }
            
            $file = $_FILES['profile_photo'];
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            
            if (!in_array($file['type'], $allowedTypes)) {
                throw new Exception('Invalid file type: ' . $file['type'] . '. Only JPG, PNG, GIF, and WEBP allowed.');
            }
            
            if ($file['size'] > 5 * 1024 * 1024) { // 5MB
                throw new Exception('File too large: ' . round($file['size']/1024/1024, 2) . 'MB. Maximum size is 5MB.');
            }
            
            // Create upload directory if it doesn't exist
            $uploadDir = __DIR__ . '/../../uploads/patients/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
                error_log("Created upload directory: " . $uploadDir);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'patient_' . $_SESSION['patient_id'] . '_' . time() . '.' . $extension;
            $uploadPath = $uploadDir . $filename;
            $dbPath = 'uploads/patients/' . $filename;
            
            error_log("Attempting to upload to: " . $uploadPath);
            
            // Delete old profile picture if exists
            if (!empty($patient['profile_picture'])) {
                $oldFile = __DIR__ . '/../../' . $patient['profile_picture'];
                if (file_exists($oldFile)) {
                    unlink($oldFile);
                    error_log("Deleted old photo: " . $oldFile);
                }
            }
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                error_log("File uploaded successfully to: " . $uploadPath);
                
                // Update database
                $stmt = $pdo->prepare("UPDATE patients SET profile_picture = ? WHERE id = ?");
                $stmt->execute([$dbPath, $_SESSION['patient_id']]);
                
                error_log("Database updated with path: " . $dbPath);
                
                $message = 'Profile photo updated successfully!';
                $messageType = 'success';
                
                // Refresh patient data
                $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
                $stmt->execute([$_SESSION['patient_id']]);
                $patient = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                throw new Exception('Failed to move uploaded file from ' . $file['tmp_name'] . ' to ' . $uploadPath);
            }
        } catch (Exception $e) {
            error_log('Photo upload error: ' . $e->getMessage());
            $message = 'Failed to upload photo: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
    
    if ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if ($newPassword !== $confirmPassword) {
            $message = 'New passwords do not match';
            $messageType = 'danger';
        } elseif (strlen($newPassword) < 6) {
            $message = 'Password must be at least 6 characters';
            $messageType = 'danger';
        } else {
            // Verify current password from users table
            $stmt = $pdo->prepare("SELECT password FROM users WHERE patient_id = ?");
            $stmt->execute([$_SESSION['patient_id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($currentPassword, $result['password'] ?? '')) {
                // Update password in users table
                $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE patient_id = ?");
                $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $_SESSION['patient_id']]);
                
                $message = 'Password changed successfully!';
                $messageType = 'success';
            } else {
                $message = 'Current password is incorrect';
                $messageType = 'danger';
            }
        }
    }
}

// Get stats
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM appointments WHERE patient_id = ?");
$stmt->execute([$_SESSION['patient_id']]);
$totalAppointments = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

// Set page variables for includes
$pageTitle = "Profile";
$activePage = "profile";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body>
    <!-- Photo Options Overlay -->
    <div class="family-dropdown-overlay" id="photoOptionsOverlay"></div>
    
    <!-- Photo Options Modal -->
    <div class="photo-options-modal" id="photoOptionsModal">
        <div class="photo-options-header">
            <h4>Update Profile Photo</h4>
        </div>
        <button class="photo-option-btn" onclick="triggerCamera()">
            <div class="photo-option-icon">
                <i class="bi bi-camera-fill"></i>
            </div>
            <div class="photo-option-text">
                <div class="photo-option-title">Take Photo</div>
                <div class="photo-option-subtitle">Use your camera</div>
            </div>
        </button>
        <button class="photo-option-btn" onclick="triggerFileUpload()">
            <div class="photo-option-icon">
                <i class="bi bi-image-fill"></i>
            </div>
            <div class="photo-option-text">
                <div class="photo-option-title">Choose from Gallery</div>
                <div class="photo-option-subtitle">Select existing photo</div>
            </div>
        </button>
        <button class="photo-cancel-btn" onclick="closePhotoOptions()">Cancel</button>
    </div>
    
    <!-- Upload Progress Overlay -->
    <div class="upload-overlay" id="uploadOverlay">
        <div class="upload-spinner"></div>
        <div class="upload-text">Uploading photo...</div>
    </div>
    
    <!-- Hidden file input -->
    <input type="file" id="photoFileInput" accept="image/*" style="display: none;">
    
    <!-- Hidden upload form -->
    <form id="photoUploadForm" method="POST" enctype="multipart/form-data" style="display: none;">
        <input type="hidden" name="action" value="upload_photo">
        <input type="file" name="profile_photo" id="photoFileInputReal" accept="image/*">
    </form>
    
    <!-- Family Dropdown Overlay -->
    <div class="family-dropdown-overlay" id="familyDropdownOverlay" onclick="closeFamilyDropdown()"></div>
    
    <!-- Family Dropdown -->
    <div class="family-dropdown" id="familyDropdown">
        <div class="family-dropdown-header">
            <h4><i class="bi bi-people-fill"></i> Switch Patient</h4>
            <button class="family-dropdown-close" onclick="closeFamilyDropdown()">
                <i class="bi bi-x"></i>
            </button>
        </div>
        <div class="family-list" id="familyList">
            <!-- Populated via JavaScript -->
        </div>
        <div class="family-dropdown-footer">
            <button class="add-family-btn" onclick="openAddFamilyModal()">
                <i class="bi bi-plus-circle"></i>
                Add Family Member
            </button>
        </div>
    </div>
    
    <!-- Header -->
    <header class="page-header profile-header">
        <div class="header-top">
            <a href="dashboard.php" class="header-back">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1 class="header-title">Profile</h1>
            <div class="header-action" style="visibility: hidden;"><i class="bi bi-plus"></i></div>
        </div>
    </header>
    
    <!-- Content -->
    <div class="content-container profile-content">
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?>">
                <i class="bi bi-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <!-- Profile Card -->
        <div class="profile-card">
            <div class="profile-avatar" id="profileAvatar">
                <?php if (!empty($patient['profile_picture'])): ?>
                    <img src="../../<?= htmlspecialchars($patient['profile_picture']) ?>" alt="" id="avatarImage">
                <?php else: ?>
                    <i class="bi bi-person-fill" id="avatarIcon"></i>
                <?php endif; ?>
                <button class="profile-camera-btn" id="cameraBtn" type="button" aria-label="Change profile photo">
                    <i class="bi bi-camera-fill"></i>
                </button>
            </div>
            <div class="profile-name-wrapper">
                <h2 class="profile-name"><?= htmlspecialchars($patient['full_name'] ?? $_SESSION['patient_name'] ?? 'Patient') ?></h2>
            </div>
            <p class="profile-id"><?= htmlspecialchars($patient['patient_id'] ?? $_SESSION['patient_code'] ?? '') ?></p>
            
            <!-- Switch Patient Button -->
            <button class="switch-patient-text-btn" id="switchPatientBtn" type="button">
                <i class="bi bi-people"></i>
                <span>Family Members</span>
            </button>
            
            <div class="profile-stats">
                <div class="profile-stat">
                    <div class="profile-stat-value"><?= $totalAppointments ?></div>
                    <div class="profile-stat-label">Visits</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-value"><?= $patient['blood_group'] ?? '-' ?></div>
                    <div class="profile-stat-label">Blood</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-value">
                        <?php
                        if (!empty($patient['date_of_birth'])) {
                            $dob = new DateTime($patient['date_of_birth']);
                            $now = new DateTime();
                            echo $now->diff($dob)->y;
                        } else {
                            echo '-';
                        }
                        ?>
                    </div>
                    <div class="profile-stat-label">Age</div>
                </div>
            </div>
        </div>
        
        <!-- Menu Section 1 -->
        <div class="menu-section">
            <a href="#" class="menu-item" onclick="openEditProfileModal(); return false;">
                <div class="menu-icon primary">
                    <i class="bi bi-person"></i>
                </div>
                <div class="menu-text">
                    <div class="menu-title">Edit Profile</div>
                    <div class="menu-subtitle">Update your personal information</div>
                </div>
                <i class="bi bi-chevron-right menu-arrow"></i>
            </a>
            
            <a href="#" class="menu-item" onclick="openChangePasswordModal(); return false;">
                <div class="menu-icon primary">
                    <i class="bi bi-shield-lock"></i>
                </div>
                <div class="menu-text">
                    <div class="menu-title">Change Password</div>
                    <div class="menu-subtitle">Update your account password</div>
                </div>
                <i class="bi bi-chevron-right menu-arrow"></i>
            </a>
        </div>
        
        <!-- Menu Section 2 -->
        <div class="menu-section">
            <a href="records.php" class="menu-item">
                <div class="menu-icon info">
                    <i class="bi bi-file-medical"></i>
                </div>
                <div class="menu-text">
                    <div class="menu-title">Medical Records</div>
                    <div class="menu-subtitle">View your medical history</div>
                </div>
                <i class="bi bi-chevron-right menu-arrow"></i>
            </a>
            
            <a href="billing.php" class="menu-item">
                <div class="menu-icon danger">
                    <i class="bi bi-credit-card"></i>
                </div>
                <div class="menu-text">
                    <div class="menu-title">Billing & Payments</div>
                    <div class="menu-subtitle">View invoices and payment history</div>
                </div>
                <i class="bi bi-chevron-right menu-arrow"></i>
            </a>
        </div>
        
        <!-- Menu Section 3 -->
        <div class="menu-section">
            <a href="help.php" class="menu-item">
                <div class="menu-icon gray">
                    <i class="bi bi-question-circle"></i>
                </div>
                <div class="menu-text">
                    <div class="menu-title">Help & Support</div>
                    <div class="menu-subtitle">FAQs and contact support</div>
                </div>
                <i class="bi bi-chevron-right menu-arrow"></i>
            </a>
            
            <a href="about.php" class="menu-item">
                <div class="menu-icon gray">
                    <i class="bi bi-info-circle"></i>
                </div>
                <div class="menu-text">
                    <div class="menu-title">About</div>
                    <div class="menu-subtitle">App version and information</div>
                </div>
                <i class="bi bi-chevron-right menu-arrow"></i>
            </a>
        </div>
        
        <a href="../auth/logout.php" class="btn-logout">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>
        
        <p class="version-text">Version <span id="appVersion">1.2.0</span></p>
    </div>
    
    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
    
    <!-- Add Family Member Modal -->
    <div class="family-modal-overlay" id="addFamilyModal">
        <div class="family-modal-content">
            <div class="family-modal-header">
                <h3><i class="bi bi-person-plus-fill"></i> Add Family Member</h3>
                <button class="family-modal-close" onclick="closeAddFamilyModal()">
                    <i class="bi bi-x"></i>
                </button>
            </div>
            <div class="family-modal-body">
                <div class="family-modal-tabs">
                    <button class="family-modal-tab active" onclick="switchFamilyTab('new')">
                        <i class="bi bi-person-plus"></i>
                        Add New
                    </button>
                    <button class="family-modal-tab" onclick="switchFamilyTab('existing')">
                        <i class="bi bi-link-45deg"></i>
                        Link Existing
                    </button>
                </div>

                <!-- Add New Patient Tab -->
                <div class="family-tab-content active" id="tabNew">
                    <form id="addNewForm">
                        <div class="family-form-row">
                            <div class="family-form-group">
                                <label class="family-form-label">First Name <span class="required">*</span></label>
                                <input type="text" class="family-form-input" name="first_name" required placeholder="First name">
                            </div>
                            <div class="family-form-group">
                                <label class="family-form-label">Last Name <span class="required">*</span></label>
                                <input type="text" class="family-form-input" name="last_name" required placeholder="Last name">
                            </div>
                        </div>
                        <div class="family-form-row">
                            <div class="family-form-group">
                                <label class="family-form-label">Phone</label>
                                <input type="tel" class="family-form-input" name="phone" placeholder="Phone" pattern="[0-9]{10}" maxlength="10" title="Please enter a valid 10-digit mobile number">
                            </div>
                            <div class="family-form-group">
                                <label class="family-form-label">Gender</label>
                                <select class="family-form-input" name="gender">
                                    <option value="">Select</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>
                        <div class="family-form-group">
                            <label class="family-form-label">Relationship <span class="required">*</span></label>
                            <div class="relationship-grid">
                                <div class="relationship-option" data-value="spouse" onclick="selectRelationship(this, 'new')">
                                    <i class="bi bi-heart"></i>
                                    Spouse
                                </div>
                                <div class="relationship-option" data-value="child" onclick="selectRelationship(this, 'new')">
                                    <i class="bi bi-emoji-smile"></i>
                                    Child
                                </div>
                                <div class="relationship-option" data-value="parent" onclick="selectRelationship(this, 'new')">
                                    <i class="bi bi-person"></i>
                                    Parent
                                </div>
                                <div class="relationship-option" data-value="sibling" onclick="selectRelationship(this, 'new')">
                                    <i class="bi bi-people"></i>
                                    Sibling
                                </div>
                            </div>
                            <input type="hidden" name="relationship" id="newRelationship" value="other">
                        </div>
                        <div class="family-form-group">
                            <label class="family-form-label">Relationship Note</label>
                            <input type="text" class="family-form-input" name="relationship_note" placeholder="e.g., Son, Daughter, Wife...">
                        </div>
                    </form>
                </div>

                <!-- Link Existing Patient Tab -->
                <div class="family-tab-content" id="tabExisting">
                    <form id="linkExistingForm">
                        <div class="family-form-group">
                            <label class="family-form-label">Patient ID <span class="required">*</span></label>
                            <input type="text" class="family-form-input" name="patient_code" required placeholder="e.g., MM-0003">
                            <p style="font-size: 12px; color: var(--text-muted); margin-top: 6px;">
                                Enter the patient ID of the family member you want to link
                            </p>
                        </div>
                        <div class="family-form-group">
                            <label class="family-form-label">Relationship <span class="required">*</span></label>
                            <div class="relationship-grid">
                                <div class="relationship-option" data-value="spouse" onclick="selectRelationship(this, 'existing')">
                                    <i class="bi bi-heart"></i>
                                    Spouse
                                </div>
                                <div class="relationship-option" data-value="child" onclick="selectRelationship(this, 'existing')">
                                    <i class="bi bi-emoji-smile"></i>
                                    Child
                                </div>
                                <div class="relationship-option" data-value="parent" onclick="selectRelationship(this, 'existing')">
                                    <i class="bi bi-person"></i>
                                    Parent
                                </div>
                                <div class="relationship-option" data-value="sibling" onclick="selectRelationship(this, 'existing')">
                                    <i class="bi bi-people"></i>
                                    Sibling
                                </div>
                            </div>
                            <input type="hidden" name="relationship" id="existingRelationship" value="other">
                        </div>
                        <div class="family-form-group">
                            <label class="family-form-label">Relationship Note</label>
                            <input type="text" class="family-form-input" name="relationship_note" placeholder="e.g., Son, Daughter, Wife...">
                        </div>
                    </form>
                </div>
            </div>
            <div class="family-modal-footer">
                <button class="family-btn-cancel" onclick="closeAddFamilyModal()">Cancel</button>
                <button class="family-btn-submit" id="submitFamilyBtn" onclick="submitAddFamily()">
                    <i class="bi bi-plus-circle"></i> Add Member
                </button>
            </div>
        </div>
    </div>
    
    <!-- Edit Profile Modal -->
    <div class="app-modal-overlay" id="editProfileModal">
        <div class="app-modal">
            <div class="app-modal-header">
                <h3><i class="bi bi-person"></i> Edit Profile</h3>
                <button class="app-modal-close" onclick="closeEditProfileModal()">
                    <i class="bi bi-x"></i>
                </button>
            </div>
            <form method="POST" id="editProfileForm">
                <input type="hidden" name="action" value="update_profile">
                <div class="app-modal-body">
                    <!-- Personal Information -->
                    <div class="form-section-title">Personal Information</div>
                    
                    <div class="app-form-group">
                        <label class="app-form-label">Title *</label>
                        <select name="title" class="app-form-select" required>
                            <option value="Mr" <?= ($patient['title'] ?? 'Mr') === 'Mr' ? 'selected' : '' ?>>Mr</option>
                            <option value="Mrs" <?= ($patient['title'] ?? '') === 'Mrs' ? 'selected' : '' ?>>Mrs</option>
                            <option value="Ms" <?= ($patient['title'] ?? '') === 'Ms' ? 'selected' : '' ?>>Ms</option>
                            <option value="Dr" <?= ($patient['title'] ?? '') === 'Dr' ? 'selected' : '' ?>>Dr</option>
                            <option value="Prof" <?= ($patient['title'] ?? '') === 'Prof' ? 'selected' : '' ?>>Prof</option>
                            <option value="Master" <?= ($patient['title'] ?? '') === 'Master' ? 'selected' : '' ?>>Master</option>
                            <option value="Miss" <?= ($patient['title'] ?? '') === 'Miss' ? 'selected' : '' ?>>Miss</option>
                        </select>
                    </div>
                    
                    <div class="app-form-row">
                        <div class="app-form-group">
                            <label class="app-form-label">First Name *</label>
                            <input type="text" name="first_name" class="app-form-input" required
                                   value="<?= htmlspecialchars($patient['first_name'] ?? '') ?>">
                        </div>
                        <div class="app-form-group">
                            <label class="app-form-label">Middle Name</label>
                            <input type="text" name="middle_name" class="app-form-input"
                                   value="<?= htmlspecialchars($patient['middle_name'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="app-form-group">
                        <label class="app-form-label">Last Name *</label>
                        <input type="text" name="last_name" class="app-form-input" required
                               value="<?= htmlspecialchars($patient['last_name'] ?? '') ?>">
                    </div>
                    
                    <div class="app-form-row">
                        <div class="app-form-group">
                            <label class="app-form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="app-form-input"
                                   value="<?= htmlspecialchars($patient['date_of_birth'] ?? '') ?>">
                        </div>
                        <div class="app-form-group">
                            <label class="app-form-label">Gender *</label>
                            <select name="gender" class="app-form-select" required>
                                <option value="">Select</option>
                                <option value="male" <?= ($patient['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                <option value="female" <?= ($patient['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                <option value="other" <?= ($patient['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Health Information -->
                    <div class="form-section-title">Health Information</div>
                    
                    <div class="app-form-row">
                        <div class="app-form-group">
                            <label class="app-form-label">Height (feet)</label>
                            <input type="number" name="height" class="app-form-input" step="0.01" min="0" max="10"
                                   placeholder="e.g., 5.8"
                                   value="<?= htmlspecialchars($patient['height'] ?? '') ?>">
                        </div>
                        <div class="app-form-group">
                            <label class="app-form-label">Weight (kg)</label>
                            <input type="number" name="weight" class="app-form-input" step="0.1" min="0" max="500"
                                   placeholder="e.g., 65.5"
                                   value="<?= htmlspecialchars($patient['weight'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="app-form-group">
                        <label class="app-form-label">Blood Group</label>
                        <select name="blood_group" class="app-form-select">
                            <option value="">Select</option>
                            <?php foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg): ?>
                                <option value="<?= $bg ?>" <?= ($patient['blood_group'] ?? '') === $bg ? 'selected' : '' ?>><?= $bg ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Contact Information -->
                    <div class="form-section-title">Contact Information</div>
                    
                    <div class="app-form-group">
                        <label class="app-form-label">Email</label>
                        <input type="email" name="email" class="app-form-input" autocomplete="email"
                               value="<?= htmlspecialchars($patient['email'] ?? '') ?>">
                    </div>
                    
                    <div class="app-form-group">
                        <label class="app-form-label">Address</label>
                        <textarea name="address" class="app-form-textarea" rows="2" autocomplete="street-address"><?= htmlspecialchars($patient['address'] ?? '') ?></textarea>
                    </div>
                    
                    <!-- Emergency Contact -->
                    <div class="form-section-title">Emergency Contact</div>
                    
                    <div class="app-form-group">
                        <label class="app-form-label">Emergency Contact Name</label>
                        <input type="text" name="emergency_contact_name" class="app-form-input" autocomplete="name"
                               value="<?= htmlspecialchars($patient['emergency_contact_name'] ?? '') ?>">
                    </div>
                    <div class="app-form-group">
                        <label class="app-form-label">Emergency Contact Phone</label>
                        <input type="tel" name="emergency_contact_phone" class="app-form-input" autocomplete="tel"
                               value="<?= htmlspecialchars($patient['emergency_contact_phone'] ?? '') ?>" pattern="[0-9]{10}" maxlength="10" title="Please enter a valid 10-digit mobile number">
                    </div>
                </div>
                <div class="app-modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeEditProfileModal()">Cancel</button>
                    <button type="submit" class="btn-submit">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Change Password Modal -->
    <div class="app-modal-overlay" id="changePasswordModal">
        <div class="app-modal">
            <div class="app-modal-header">
                <h3><i class="bi bi-shield-lock"></i> Change Password</h3>
                <button class="app-modal-close" onclick="closeChangePasswordModal()">
                    <i class="bi bi-x"></i>
                </button>
            </div>
            <form method="POST" id="changePasswordForm">
                <input type="hidden" name="action" value="change_password">
                <div class="app-modal-body">
                    <div class="app-form-group">
                        <label class="app-form-label">Current Password</label>
                        <input type="password" name="current_password" class="app-form-input" required autocomplete="current-password">
                    </div>
                    <div class="app-form-group">
                        <label class="app-form-label">New Password</label>
                        <input type="password" name="new_password" class="app-form-input" required minlength="6" autocomplete="new-password">
                    </div>
                    <div class="app-form-group">
                        <label class="app-form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="app-form-input" required minlength="6" autocomplete="new-password">
                    </div>
                </div>
                <div class="app-modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeChangePasswordModal()">Cancel</button>
                    <button type="submit" class="btn-submit">Change Password</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        /* Notification feature - disabled for now
        // Check notification permission status
        async function checkNotificationStatus() {
            const toggle = document.getElementById('notificationToggle');
            const status = document.getElementById('notificationStatus');
            
            if (!toggle || !status) return;
            
            if (!('Notification' in window)) {
                status.textContent = 'Not supported on this device';
                toggle.disabled = true;
                return;
            }
            
            if (Notification.permission === 'granted') {
                toggle.checked = true;
                status.textContent = 'Notifications enabled';
            } else if (Notification.permission === 'denied') {
                toggle.checked = false;
                toggle.disabled = true;
                status.textContent = 'Notifications blocked';
            }
        }
        */
        
        /* Notification toggle function - disabled
        async function toggleNotifications() {
            const toggle = document.getElementById('notificationToggle');
            const status = document.getElementById('notificationStatus');
            
            if (!('Notification' in window) || !('serviceWorker' in navigator)) {
                alert('Push notifications are not supported on this device');
                return;
            }
            
            if (Notification.permission === 'denied') {
                alert('Notifications are blocked. Please enable them in your browser settings.');
                return;
            }
            
            if (!toggle.checked) {
                // Request permission
                const permission = await Notification.requestPermission();
                if (permission === 'granted') {
                    toggle.checked = true;
                    status.textContent = 'Notifications enabled';
                    
                    // Subscribe to push
                    const registration = await navigator.serviceWorker.ready;
                    // Note: You need VAPID keys for actual push subscriptions
                }
            } else {
                toggle.checked = false;
                status.textContent = 'Notifications disabled';
            }
        }
        */
        
        // Initialize - disabled
        // checkNotificationStatus();
        
        // ========== Edit Profile Modal Functions ==========
        function openEditProfileModal() {
            document.getElementById('editProfileModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        
        function closeEditProfileModal() {
            document.getElementById('editProfileModal').classList.remove('show');
            document.body.style.overflow = '';
        }
        
        // Close on overlay click
        document.getElementById('editProfileModal').addEventListener('click', function(e) {
            if (e.target === this) closeEditProfileModal();
        });
        
        // ========== Change Password Modal Functions ==========
        function openChangePasswordModal() {
            document.getElementById('changePasswordModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        
        function closeChangePasswordModal() {
            document.getElementById('changePasswordModal').classList.remove('show');
            document.body.style.overflow = '';
            document.getElementById('changePasswordForm').reset();
        }
        
        // Close on overlay click
        document.getElementById('changePasswordModal').addEventListener('click', function(e) {
            if (e.target === this) closeChangePasswordModal();
        });
        
        // Close modals on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (document.getElementById('editProfileModal').classList.contains('show')) {
                    closeEditProfileModal();
                }
                if (document.getElementById('changePasswordModal').classList.contains('show')) {
                    closeChangePasswordModal();
                }
            }
        });
        
        // ========== Family Members Functions ==========
        let familyMembers = [];
        let currentFamilyTab = 'new';
        
        // Load family members on page load
        loadFamilyMembers();
        
        async function loadFamilyMembers() {
            try {
                const response = await fetch('../ajax/patient/get-family-members.php');
                const data = await response.json();
                
                if (data.success && data.family_members) {
                    familyMembers = data.family_members;
                    
                    // Always show switch button (even if no family members, to allow adding)
                    document.getElementById('switchPatientBtn').classList.add('show');
                    
                    renderFamilyList();
                }
            } catch (e) {
                console.error('Failed to load family members:', e);
                // Still show button even on error, to allow adding
                document.getElementById('switchPatientBtn').classList.add('show');
            }
        }
        
        function renderFamilyList() {
            const container = document.getElementById('familyList');
            container.innerHTML = '';
            
            familyMembers.forEach(member => {
                const isCurrent = member.is_current;
                const avatarClass = member.gender === 'female' ? 'member-avatar female' : 'member-avatar';
                const relationText = member.relationship_note || (member.relationship === 'self' ? 'Primary' : member.relationship);
                
                const item = document.createElement('div');
                item.className = 'family-member-item' + (isCurrent ? ' active' : '');
                item.setAttribute('role', 'button');
                item.setAttribute('tabindex', '0');
                item.setAttribute('data-member-id', member.id);
                item.setAttribute('onclick', `switchPatient(${member.id})`);
                
                item.innerHTML = `
                    <div class="${avatarClass}">${member.initials}</div>
                    <div class="member-info">
                        <div class="member-name">
                            ${member.name}
                            ${member.is_head ? '<span class="head-badge">HEAD</span>' : ''}
                        </div>
                        <div class="member-relation">${relationText} • ${member.code}</div>
                    </div>
                    ${isCurrent ? '<i class="bi bi-check-circle-fill member-check"></i>' : ''}
                `;
                
                container.appendChild(item);
            });
        }
        
        function openFamilyDropdown() {
            document.getElementById('familyDropdown').classList.add('show');
            document.getElementById('familyDropdownOverlay').classList.add('show');
        }
        
        function closeFamilyDropdown() {
            document.getElementById('familyDropdown').classList.remove('show');
            document.getElementById('familyDropdownOverlay').classList.remove('show');
        }
        
        async function switchPatient(patientId) {
            closeFamilyDropdown();
            try {
                const formData = new FormData();
                formData.append('patient_id', patientId);
                
                const response = await fetch('../ajax/patient/switch-patient.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Failed to switch patient');
                }
            } catch (e) {
                console.error('Switch patient error:', e);
                alert('Failed to switch patient');
            }
        }
        
        function openAddFamilyModal() {
            closeFamilyDropdown();
            document.getElementById('addFamilyModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        
        function closeAddFamilyModal() {
            document.getElementById('addFamilyModal').classList.remove('show');
            document.body.style.overflow = '';
            // Reset forms
            document.getElementById('addNewForm').reset();
            document.getElementById('linkExistingForm').reset();
            // Reset relationship selections
            document.querySelectorAll('.relationship-option').forEach(opt => opt.classList.remove('selected'));
            document.getElementById('newRelationship').value = 'other';
            document.getElementById('existingRelationship').value = 'other';
        }
        
        function switchFamilyTab(tab) {
            currentFamilyTab = tab;
            document.querySelectorAll('.family-modal-tab').forEach(t => t.classList.remove('active'));
            event.target.closest('.family-modal-tab').classList.add('active');
            document.querySelectorAll('.family-tab-content').forEach(c => c.classList.remove('active'));
            document.getElementById(tab === 'new' ? 'tabNew' : 'tabExisting').classList.add('active');
        }
        
        function selectRelationship(element, formType) {
            element.parentNode.querySelectorAll('.relationship-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            element.classList.add('selected');
            const value = element.dataset.value;
            document.getElementById(formType === 'new' ? 'newRelationship' : 'existingRelationship').value = value;
        }
        
        async function submitAddFamily() {
            const btn = document.getElementById('submitFamilyBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Adding...';
            btn.disabled = true;
            
            try {
                const formData = new FormData();
                
                if (currentFamilyTab === 'new') {
                    formData.append('action', 'add_new');
                    const form = document.getElementById('addNewForm');
                    for (const [key, value] of new FormData(form)) {
                        formData.append(key, value);
                    }
                } else {
                    formData.append('action', 'link_existing');
                    const form = document.getElementById('linkExistingForm');
                    for (const [key, value] of new FormData(form)) {
                        formData.append(key, value);
                    }
                }
                
                const response = await fetch('../ajax/patient/add-family-member.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    closeAddFamilyModal();
                    showToast(data.message, 'success');
                    loadFamilyMembers();
                } else {
                    showToast(data.message || 'Failed to add family member', 'error');
                }
            } catch (e) {
                console.error('Add family member error:', e);
                showToast('Failed to add family member', 'error');
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }
        
        // Close modal on overlay click
        document.getElementById('addFamilyModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddFamilyModal();
            }
        });
        
        // ========== Profile Photo Functions ==========
        function openPhotoOptions() {
            document.getElementById('photoOptionsModal').classList.add('show');
            document.getElementById('photoOptionsOverlay').classList.add('show');
        }
        
        function closePhotoOptions() {
            document.getElementById('photoOptionsModal').classList.remove('show');
            document.getElementById('photoOptionsOverlay').classList.remove('show');
        }
        
        function triggerFileUpload() {
            document.getElementById('photoFileInputReal').click();
            closePhotoOptions();
        }
        
        function triggerCamera() {
            const input = document.getElementById('photoFileInputReal');
            input.setAttribute('capture', 'environment');
            input.click();
            closePhotoOptions();
        }
        
        // Handle file selection - auto submit form
        document.getElementById('photoFileInputReal').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;
            
            // Validate file type
            if (!file.type.startsWith('image/')) {
                showToast('Please select an image file', 'error');
                e.target.value = '';
                return;
            }
            
            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                showToast('Image size must be less than 5MB', 'error');
                e.target.value = '';
                return;
            }
            
            // Show upload overlay
            document.getElementById('uploadOverlay').classList.add('show');
            
            // Submit the form
            document.getElementById('photoUploadForm').submit();
        });
        
        function updateAvatarDisplay(imageUrl) {
            const avatar = document.getElementById('profileAvatar');
            const existingImg = avatar.querySelector('img');
            const existingIcon = avatar.querySelector('i');
            
            if (existingImg) {
                existingImg.src = imageUrl;
            } else if (existingIcon) {
                existingIcon.remove();
                const img = document.createElement('img');
                img.src = imageUrl;
                img.id = 'avatarImage';
                avatar.insertBefore(img, avatar.querySelector('.profile-camera-btn'));
            }
        }
        
        // Close photo options on overlay click
        document.getElementById('photoOptionsOverlay').addEventListener('click', closePhotoOptions);
        
        // Add event listeners for buttons after DOM content loaded
        document.addEventListener('DOMContentLoaded', function() {
            const cameraBtn = document.getElementById('cameraBtn');
            const switchBtn = document.getElementById('switchPatientBtn');
            
            if (cameraBtn) {
                console.log('[Profile] Camera button found');
                // Touch handler will handle the events
                // Just set up the onclick function
                cameraBtn.onclick = function(e) {
                    e.preventDefault();
                    console.log('[Profile] Camera button clicked');
                    openPhotoOptions();
                    return false;
                };
            }
            
            if (switchBtn) {
                console.log('[Profile] Switch patient button found');
                // Touch handler will handle the events
                // Just set up the onclick function
                switchBtn.onclick = function(e) {
                    e.preventDefault();
                    console.log('[Profile] Switch patient button clicked');
                    openFamilyDropdown();
                    return false;
                };
            }
        });
    </script>
</body>
</html>
