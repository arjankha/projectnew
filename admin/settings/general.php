<?php
include '../../includes/initial.php';

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Debug: Log POST data
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    error_log("General Settings POST received: " . print_r($_POST, true));
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        // Debug log colors specifically
        error_log("Color values from POST: primary=" . ($_POST['primary_color'] ?? 'NOT SET') . 
                  ", secondary=" . ($_POST['secondary_color'] ?? 'NOT SET') .
                  ", accent=" . ($_POST['accent_color'] ?? 'NOT SET') .
                  ", text=" . ($_POST['text_color'] ?? 'NOT SET'));
        
        // Get current logo path
        $current_logo = getSetting('hospital_logo'); // Get current logo path
        $logo_path = $current_logo; // Initialize with current logo
        $upload_file = null;
        $new_upload = false;
        $include_logo_in_settings = false; // Flag to track if we should update logo
        
        error_log("Current logo path before processing: " . $current_logo);
        
        // Check main upload field first, then fallback field
        if (isset($_FILES['hospital_logo']) && $_FILES['hospital_logo']['error'] == UPLOAD_ERR_OK) {
            $upload_file = $_FILES['hospital_logo'];
            $new_upload = true;
            error_log("Using main upload field");
        } elseif (isset($_FILES['hospital_logo_fallback']) && $_FILES['hospital_logo_fallback']['error'] == UPLOAD_ERR_OK) {
            $upload_file = $_FILES['hospital_logo_fallback'];
            $new_upload = true;
            error_log("Using fallback upload field");
        } else {
            error_log("No new logo uploaded, keeping existing logo: " . $current_logo);
            // Ensure we keep the existing logo path
            $logo_path = $current_logo;
        }
        
        // Check for upload errors
        if (isset($_FILES['hospital_logo']) && $_FILES['hospital_logo']['error'] != UPLOAD_ERR_NO_FILE) {
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive in php.ini',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive in HTML form',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
            ];
            
            if ($_FILES['hospital_logo']['error'] != UPLOAD_ERR_OK) {
                $error_msg = isset($upload_errors[$_FILES['hospital_logo']['error']]) 
                    ? $upload_errors[$_FILES['hospital_logo']['error']] 
                    : 'Unknown upload error';
                throw new Exception("Upload error: " . $error_msg);
            }
        }
        
        if ($upload_file && $new_upload) {
            // Use absolute path for upload directory  
            $upload_dir = realpath(__DIR__ . '/../../uploads/hospital/');
            if (!$upload_dir) {
                // Try to create the directory
                $upload_dir = __DIR__ . '/../../uploads/hospital/';
                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0755, true)) {
                        throw new Exception("Failed to create upload directory: " . $upload_dir);
                    }
                }
                $upload_dir = realpath($upload_dir);
            }
            error_log("Processing new logo upload in directory: " . $upload_dir);
            
            error_log("Upload directory: " . $upload_dir);
            
            // Ensure directory ends with slash
            $upload_dir = rtrim($upload_dir, '/') . '/';
            
            // Check if directory is writable
            if (!is_writable($upload_dir)) {
                throw new Exception("Upload directory is not writable: " . $upload_dir);
            }
            
            $file_extension = strtolower(pathinfo($upload_file['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                // Check file size (max 2MB)
                if ($upload_file['size'] > 2 * 1024 * 1024) {
                    throw new Exception("File size must be less than 2MB.");
                }
                
                $new_filename = 'hospital_logo_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                error_log("Attempting to move file from " . $upload_file['tmp_name'] . " to " . $upload_path);
                
                // Attempt to move uploaded file
                if (move_uploaded_file($upload_file['tmp_name'], $upload_path)) {
                    error_log("File uploaded successfully to: " . $upload_path);
                    
                    // Delete old logo if exists
                    $old_logo = getSetting('hospital_logo');
                    if ($old_logo) {
                        $old_logo_path = realpath(__DIR__ . '/../../' . $old_logo);
                        if ($old_logo_path && file_exists($old_logo_path)) {
                            unlink($old_logo_path);
                            error_log("Deleted old logo: " . $old_logo_path);
                        }
                    }
                    $logo_path = 'uploads/hospital/' . $new_filename;
                    $include_logo_in_settings = true; // Set flag to include logo in settings
                } else {
                    // Get more specific error information
                    $error_msg = "Failed to upload logo file.";
                    if (!is_uploaded_file($upload_file['tmp_name'])) {
                        $error_msg .= " File was not uploaded properly.";
                    } elseif (!is_writable($upload_dir)) {
                        $error_msg .= " Upload directory is not writable.";
                    } else {
                        $error_msg .= " Unknown error occurred during file move.";
                    }
                    error_log("Upload failed: " . $error_msg);
                    throw new Exception($error_msg);
                }
            } else {
                throw new Exception("Invalid file type. Please upload JPG, PNG, GIF, or SVG files only.");
            }
        }
        
        error_log("Final logo path before saving: " . $logo_path);
        
        // Handle White Logo Upload
        $current_white_logo = getSetting('hospital_logo_white');
        $white_logo_path = $current_white_logo;
        $include_white_logo_in_settings = false;
        
        if (isset($_FILES['hospital_logo_white']) && $_FILES['hospital_logo_white']['error'] == UPLOAD_ERR_OK) {
            $white_logo_file = $_FILES['hospital_logo_white'];
            
            // Use absolute path for upload directory
            $upload_dir = realpath(__DIR__ . '/../../uploads/hospital/');
            if (!$upload_dir) {
                $upload_dir = __DIR__ . '/../../uploads/hospital/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $upload_dir = realpath($upload_dir);
            }
            $upload_dir = rtrim($upload_dir, '/') . '/';
            
            $white_logo_extension = strtolower(pathinfo($white_logo_file['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
            
            if (in_array($white_logo_extension, $allowed_extensions)) {
                // Check file size (max 2MB)
                if ($white_logo_file['size'] > 2 * 1024 * 1024) {
                    throw new Exception("White logo file size must be less than 2MB.");
                }
                
                $white_logo_filename = 'hospital_logo_white_' . time() . '.' . $white_logo_extension;
                $white_logo_upload_path = $upload_dir . $white_logo_filename;
                
                if (move_uploaded_file($white_logo_file['tmp_name'], $white_logo_upload_path)) {
                    // Delete old white logo if exists
                    if ($current_white_logo) {
                        $old_white_logo_path = realpath(__DIR__ . '/../../' . $current_white_logo);
                        if ($old_white_logo_path && file_exists($old_white_logo_path)) {
                            unlink($old_white_logo_path);
                        }
                    }
                    $white_logo_path = 'uploads/hospital/' . $white_logo_filename;
                    $include_white_logo_in_settings = true;
                } else {
                    throw new Exception("Failed to upload white logo file.");
                }
            } else {
                throw new Exception("Invalid white logo file type. Please upload JPG, PNG, GIF, or SVG files only.");
            }
        }
        
        // Handle Favicon Upload
        $current_favicon = getSetting('hospital_favicon');
        $favicon_path = $current_favicon;
        $include_favicon_in_settings = false;
        
        if (isset($_FILES['hospital_favicon']) && $_FILES['hospital_favicon']['error'] == UPLOAD_ERR_OK) {
            $favicon_file = $_FILES['hospital_favicon'];
            
            // Use absolute path for upload directory
            $upload_dir = realpath(__DIR__ . '/../../uploads/hospital/');
            if (!$upload_dir) {
                $upload_dir = __DIR__ . '/../../uploads/hospital/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $upload_dir = realpath($upload_dir);
            }
            $upload_dir = rtrim($upload_dir, '/') . '/';
            
            $favicon_extension = strtolower(pathinfo($favicon_file['name'], PATHINFO_EXTENSION));
            $allowed_favicon_ext = ['ico', 'png', 'jpg', 'jpeg', 'svg'];
            
            if (in_array($favicon_extension, $allowed_favicon_ext)) {
                // Check file size (max 500KB for favicon)
                if ($favicon_file['size'] > 500 * 1024) {
                    throw new Exception("Favicon file size must be less than 500KB.");
                }
                
                $favicon_filename = 'hospital_favicon_' . time() . '.' . $favicon_extension;
                $favicon_upload_path = $upload_dir . $favicon_filename;
                
                if (move_uploaded_file($favicon_file['tmp_name'], $favicon_upload_path)) {
                    // Delete old favicon if exists
                    if ($current_favicon) {
                        $old_favicon_path = realpath(__DIR__ . '/../../' . $current_favicon);
                        if ($old_favicon_path && file_exists($old_favicon_path)) {
                            unlink($old_favicon_path);
                        }
                    }
                    $favicon_path = 'uploads/hospital/' . $favicon_filename;
                    $include_favicon_in_settings = true;
                } else {
                    throw new Exception("Failed to upload favicon file.");
                }
            } else {
                throw new Exception("Invalid favicon file type. Please upload ICO, PNG, JPG, or SVG files only.");
            }
        }
        
        // Handle College Logo Upload
        $current_college_logo = getSetting('college_logo');
        $college_logo_path = $current_college_logo;
        $include_college_logo_in_settings = false;
        
        if (isset($_FILES['college_logo']) && $_FILES['college_logo']['error'] == UPLOAD_ERR_OK) {
            $college_logo_file = $_FILES['college_logo'];
            
            // Use absolute path for upload directory
            $upload_dir = realpath(__DIR__ . '/../../uploads/hospital/');
            if (!$upload_dir) {
                // Try to create the directory
                $upload_dir = __DIR__ . '/../../uploads/hospital/';
                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0755, true)) {
                        throw new Exception("Failed to create upload directory for college logo.");
                    }
                }
                $upload_dir = realpath($upload_dir);
            }
            $upload_dir = rtrim($upload_dir, '/') . '/';
            
            // Check if directory is writable
            if (!is_writable($upload_dir)) {
                throw new Exception("Upload directory is not writable for college logo: " . $upload_dir);
            }
            
            $college_logo_extension = strtolower(pathinfo($college_logo_file['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
            
            if (in_array($college_logo_extension, $allowed_extensions)) {
                if ($college_logo_file['size'] > 2 * 1024 * 1024) {
                    throw new Exception("College logo file size must be less than 2MB.");
                }
                
                $college_logo_filename = 'college_logo_' . time() . '.' . $college_logo_extension;
                $college_logo_upload_path = $upload_dir . $college_logo_filename;
                
                error_log("Attempting to upload college logo to: " . $college_logo_upload_path);
                
                if (move_uploaded_file($college_logo_file['tmp_name'], $college_logo_upload_path)) {
                    error_log("College logo uploaded successfully");
                    if ($current_college_logo) {
                        $old_path = realpath(__DIR__ . '/../../' . $current_college_logo);
                        if ($old_path && file_exists($old_path)) {
                            unlink($old_path);
                        }
                    }
                    $college_logo_path = 'uploads/hospital/' . $college_logo_filename;
                    $include_college_logo_in_settings = true;
                } else {
                    // Get more specific error information
                    $error_msg = "Failed to upload college logo file.";
                    if (!is_uploaded_file($college_logo_file['tmp_name'])) {
                        $error_msg .= " File was not uploaded properly.";
                    } elseif (!is_writable($upload_dir)) {
                        $error_msg .= " Upload directory is not writable.";
                    } else {
                        $error_msg .= " Unknown error occurred. tmp_name: " . $college_logo_file['tmp_name'] . " dest: " . $college_logo_upload_path;
                    }
                    error_log("College logo upload failed: " . $error_msg);
                    throw new Exception($error_msg);
                }
            } else {
                throw new Exception("Invalid college logo file type. Please upload JPG, PNG, GIF, or SVG files only.");
            }
        }
        
        // Handle College White Logo Upload
        $current_college_logo_white = getSetting('college_logo_white');
        $college_logo_white_path = $current_college_logo_white;
        $include_college_logo_white_in_settings = false;
        
        if (isset($_FILES['college_logo_white']) && $_FILES['college_logo_white']['error'] == UPLOAD_ERR_OK) {
            $college_logo_white_file = $_FILES['college_logo_white'];
            
            // Use absolute path for upload directory
            $upload_dir = realpath(__DIR__ . '/../../uploads/hospital/');
            if (!$upload_dir) {
                $upload_dir = __DIR__ . '/../../uploads/hospital/';
                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0755, true)) {
                        throw new Exception("Failed to create upload directory for college white logo.");
                    }
                }
                $upload_dir = realpath($upload_dir);
            }
            $upload_dir = rtrim($upload_dir, '/') . '/';
            
            // Check if directory is writable
            if (!is_writable($upload_dir)) {
                throw new Exception("Upload directory is not writable for college white logo.");
            }
            
            $college_logo_white_extension = strtolower(pathinfo($college_logo_white_file['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
            
            if (in_array($college_logo_white_extension, $allowed_extensions)) {
                if ($college_logo_white_file['size'] > 2 * 1024 * 1024) {
                    throw new Exception("College white logo file size must be less than 2MB.");
                }
                
                $college_logo_white_filename = 'college_logo_white_' . time() . '.' . $college_logo_white_extension;
                $college_logo_white_upload_path = $upload_dir . $college_logo_white_filename;
                
                error_log("Attempting to upload college white logo to: " . $college_logo_white_upload_path);
                
                if (move_uploaded_file($college_logo_white_file['tmp_name'], $college_logo_white_upload_path)) {
                    error_log("College white logo uploaded successfully");
                    if ($current_college_logo_white) {
                        $old_path = realpath(__DIR__ . '/../../' . $current_college_logo_white);
                        if ($old_path && file_exists($old_path)) {
                            unlink($old_path);
                        }
                    }
                    $college_logo_white_path = 'uploads/hospital/' . $college_logo_white_filename;
                    $include_college_logo_white_in_settings = true;
                } else {
                    $error_msg = "Failed to upload college white logo file.";
                    if (!is_uploaded_file($college_logo_white_file['tmp_name'])) {
                        $error_msg .= " File was not uploaded properly.";
                    }
                    error_log("College white logo upload failed: " . $error_msg);
                    throw new Exception($error_msg);
                }
            } else {
                throw new Exception("Invalid college white logo file type. Please upload JPG, PNG, GIF, or SVG files only.");
            }
        }
        
        // Handle College Favicon Upload
        $current_college_favicon = getSetting('college_favicon');
        $college_favicon_path = $current_college_favicon;
        $include_college_favicon_in_settings = false;
        
        if (isset($_FILES['college_favicon']) && $_FILES['college_favicon']['error'] == UPLOAD_ERR_OK) {
            $college_favicon_file = $_FILES['college_favicon'];
            
            $upload_dir = realpath(__DIR__ . '/../../uploads/hospital/');
            if (!$upload_dir) {
                $upload_dir = __DIR__ . '/../../uploads/hospital/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $upload_dir = realpath($upload_dir);
            }
            $upload_dir = rtrim($upload_dir, '/') . '/';
            
            $college_favicon_extension = strtolower(pathinfo($college_favicon_file['name'], PATHINFO_EXTENSION));
            $allowed_favicon_ext = ['ico', 'png', 'jpg', 'jpeg', 'svg'];
            
            if (in_array($college_favicon_extension, $allowed_favicon_ext)) {
                if ($college_favicon_file['size'] > 500 * 1024) {
                    throw new Exception("College favicon file size must be less than 500KB.");
                }
                
                $college_favicon_filename = 'college_favicon_' . time() . '.' . $college_favicon_extension;
                $college_favicon_upload_path = $upload_dir . $college_favicon_filename;
                
                if (move_uploaded_file($college_favicon_file['tmp_name'], $college_favicon_upload_path)) {
                    if ($current_college_favicon) {
                        $old_path = realpath(__DIR__ . '/../../' . $current_college_favicon);
                        if ($old_path && file_exists($old_path)) {
                            unlink($old_path);
                        }
                    }
                    $college_favicon_path = 'uploads/hospital/' . $college_favicon_filename;
                    $include_college_favicon_in_settings = true;
                } else {
                    throw new Exception("Failed to upload college favicon file.");
                }
            } else {
                throw new Exception("Invalid college favicon file type. Please upload ICO, PNG, JPG, or SVG files only.");
            }
        }
        
        // Only include hospital_logo in settings if a new file was uploaded
        // Add website_type to settings
        $website_type = $_POST['website_type'] ?? 'hospital';
        $settings = [
            'website_type' => $website_type,
            'hospital_name' => $_POST['hospital_name'] ?? '',
            'hospital_display_name' => $_POST['hospital_display_name'] ?? '',
            'hospital_address' => $_POST['hospital_address'] ?? '',
            'google_map_embed' => $_POST['google_map_embed'] ?? '',
            'hospital_phone' => $_POST['hospital_phone'] ?? '',
            'hospital_email' => $_POST['hospital_email'] ?? '',
            'hospital_website' => $_POST['hospital_website'] ?? '',
            'hospital_license' => $_POST['hospital_license'] ?? '',
            'hospital_emergency_phone' => $_POST['hospital_emergency_phone'] ?? '',
            'hospital_general_phone' => $_POST['hospital_general_phone'] ?? '',
            'hospital_appointment_phone' => $_POST['hospital_appointment_phone'] ?? '',
            'hospital_emergency_hours' => $_POST['hospital_emergency_hours'] ?? '',
            'hospital_opd_hours' => $_POST['hospital_opd_hours'] ?? '',
            'hospital_lab_hours' => $_POST['hospital_lab_hours'] ?? '',
            'asset_prefix' => $_POST['asset_prefix'] ?? 'AST',
            'equipment_prefix' => $_POST['equipment_prefix'] ?? 'BNH',
            'patient_prefix' => $_POST['patient_prefix'] ?? 'PAT',
            'invoice_prefix' => $_POST['invoice_prefix'] ?? 'INV',
            'appointment_prefix' => $_POST['appointment_prefix'] ?? 'APT',
            'prescription_prefix' => $_POST['prescription_prefix'] ?? 'RX',
            'call_entry_prefix' => $_POST['call_entry_prefix'] ?? 'CE',
            'calibration_prefix' => $_POST['calibration_prefix'] ?? 'CAL',
            'loan_prefix' => $_POST['loan_prefix'] ?? 'LN',
            'user_prefix' => $_POST['user_prefix'] ?? 'USR',
            'department_prefix' => $_POST['department_prefix'] ?? 'DPT',
            'supplier_prefix' => $_POST['supplier_prefix'] ?? 'SUP',
            'student_prefix' => $_POST['student_prefix'] ?? 'STU',
            'program_prefix' => $_POST['program_prefix'] ?? 'PRG',
            'batch_prefix' => $_POST['batch_prefix'] ?? 'BAT',
            'equipment_number_length' => $_POST['equipment_number_length'] ?? '6',
            'patient_number_length' => $_POST['patient_number_length'] ?? '6',
            'invoice_number_length' => $_POST['invoice_number_length'] ?? '6',
            'student_number_length' => $_POST['student_number_length'] ?? '6',
            'auto_increment_equipment' => isset($_POST['auto_increment_equipment']) ? '1' : '0',
            'auto_increment_patient' => isset($_POST['auto_increment_patient']) ? '1' : '0',
            'auto_increment_invoice' => isset($_POST['auto_increment_invoice']) ? '1' : '0',
            'auto_increment_student' => isset($_POST['auto_increment_student']) ? '1' : '0',
            'academic_year_format' => $_POST['academic_year_format'] ?? 'YYYY/YYYY',
            'current_academic_year' => $_POST['current_academic_year'] ?? '',
            'default_semester_duration' => $_POST['default_semester_duration'] ?? '6',
            'default_timezone' => $_POST['default_timezone'] ?? 'Asia/Kathmandu',
            'date_format' => $_POST['date_format'] ?? 'Y-m-d',
            'time_format' => $_POST['time_format'] ?? 'H:i',
            'warranty_alert_days' => $_POST['warranty_alert_days'] ?? '30',
            'calibration_alert_days' => $_POST['calibration_alert_days'] ?? '30',
            'maintenance_alert_days' => $_POST['maintenance_alert_days'] ?? '30',
            'appointment_reminder_hours' => $_POST['appointment_reminder_hours'] ?? '24',
            'default_currency' => $_POST['default_currency'] ?? 'NPR',
            'default_language' => $_POST['default_language'] ?? 'en',
            'queue_language' => $_POST['queue_language'] ?? 'en',
            'queue_announcement_language' => $_POST['queue_announcement_language'] ?? 'en',
            'records_per_page' => $_POST['records_per_page'] ?? '25',
            'session_timeout_minutes' => $_POST['session_timeout_minutes'] ?? '30',
            'password_min_length' => $_POST['password_min_length'] ?? '8',
            'login_attempts_limit' => $_POST['login_attempts_limit'] ?? '5',
            'lockout_duration_minutes' => $_POST['lockout_duration_minutes'] ?? '15',
            'smtp_from_name' => $_POST['smtp_from_name'] ?? '',
            'smtp_enabled' => isset($_POST['smtp_enabled']) ? '1' : '0',
            'primary_color' => $_POST['primary_color'] ?? '#0f477c',
            'secondary_color' => $_POST['secondary_color'] ?? '#ca2027',
            'accent_color' => $_POST['accent_color'] ?? '#1d9315',
            'text_color' => $_POST['text_color'] ?? '#333333',
            'background_color' => $_POST['background_color'] ?? '#ffffff',
            'header_bg_color' => $_POST['header_bg_color'] ?? '#ffffff',
            'footer_bg_color' => $_POST['footer_bg_color'] ?? '#1a1a2e',
            'link_color' => $_POST['link_color'] ?? '#0f477c',
            'border_color' => $_POST['border_color'] ?? '#dee2e6',
            'theme_mode' => $_POST['theme_mode'] ?? 'light',
            'social_facebook' => $_POST['social_facebook'] ?? '',
            'social_instagram' => $_POST['social_instagram'] ?? '',
            'social_twitter' => $_POST['social_twitter'] ?? '',
            'social_linkedin' => $_POST['social_linkedin'] ?? '',
            'social_youtube' => $_POST['social_youtube'] ?? '',
            'social_tiktok' => $_POST['social_tiktok'] ?? '',
            // College Settings
            'college_name' => $_POST['college_name'] ?? '',
            'college_short_name' => $_POST['college_short_name'] ?? '',
            'college_tagline' => $_POST['college_tagline'] ?? '',
            'college_established_year' => $_POST['college_established_year'] ?? '',
            'college_affiliation' => $_POST['college_affiliation'] ?? '',
            'college_address' => $_POST['college_address'] ?? '',
            'college_phone' => $_POST['college_phone'] ?? '',
            'college_email' => $_POST['college_email'] ?? '',
            'college_website' => $_POST['college_website'] ?? '',
            'college_nmc_code' => $_POST['college_nmc_code'] ?? '',
            'college_about' => $_POST['college_about'] ?? '',
            'college_facebook' => $_POST['college_facebook'] ?? '',
            'college_instagram' => $_POST['college_instagram'] ?? '',
            'college_youtube' => $_POST['college_youtube'] ?? ''
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO system_settings (setting_key, setting_value, updated_at) 
            VALUES (?, ?, NOW()) 
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
        ");
        
        // Only add logo to settings if a new one was uploaded
        if ($include_logo_in_settings) {
            $settings['hospital_logo'] = $logo_path;
        }
        
        // Only add white logo to settings if a new one was uploaded
        if ($include_white_logo_in_settings) {
            $settings['hospital_logo_white'] = $white_logo_path;
        }
        
        // Only add favicon to settings if a new one was uploaded
        if ($include_favicon_in_settings) {
            $settings['hospital_favicon'] = $favicon_path;
        }
        
        // Only add college logo to settings if a new one was uploaded
        if ($include_college_logo_in_settings) {
            $settings['college_logo'] = $college_logo_path;
        }
        
        // Only add college white logo to settings if a new one was uploaded
        if ($include_college_logo_white_in_settings) {
            $settings['college_logo_white'] = $college_logo_white_path;
        }
        
        // Only add college favicon to settings if a new one was uploaded
        if ($include_college_favicon_in_settings) {
            $settings['college_favicon'] = $college_favicon_path;
        }

        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value]);
        }
        
        $_SESSION['success_message'] = "General settings updated successfully!";
        header('Location: general.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Page-specific styles
?>
<style>
    .settings-section {
        background: #f8f9fa;
        border-left: 4px solid #007bff;
        padding: 1.5rem;
        margin-bottom: 2rem;
        border-radius: 0 8px 8px 0;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .settings-section h5 {
        color: #007bff;
        margin-bottom: 1.5rem;
        font-weight: 600;
    }
    .form-label {
        font-weight: 600;
            color: #495057;
            margin-bottom: 0.5rem;
        }
        .prefix-input { max-width: 150px; }
        .number-input { max-width: 120px; }
        .section-tabs {
            border-bottom: 2px solid #dee2e6;
            margin-bottom: 2rem;
        }
        .section-tabs .nav-link {
            border: none;
            border-bottom: 3px solid transparent;
            color: #6c757d;
            font-weight: 500;
            padding: 1rem 1.5rem;
        }
        .section-tabs .nav-link.active {
            color: #007bff;
            border-bottom-color: #007bff;
            background: none;
        }
        .logo-preview {
            max-width: 150px;
            max-height: 100px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            padding: 10px;
            background: #f8f9fa;
        }
        .logo-upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            background: #f8f9fa;
            transition: border-color 0.3s ease;
            cursor: pointer;
            user-select: none;
        }
        .logo-upload-area:hover {
            border-color: #007bff;
            background: #f0f8ff;
        }
        .logo-upload-area.dragover {
            border-color: #007bff;
            background: #e3f2fd;
        }
        .small-help {
            font-size: 0.875rem;
            color: #6c757d;
            margin-top: 0.25rem;
        }
    </style>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-cogs me-2 text-primary"></i>General Settings
        </h3>
        <h6 class="op-7 mb-2">Configure system-wide settings, preferences, and ID prefixes</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <button type="button" class="btn btn-success btn-round" onclick="document.getElementById('settingsForm').submit();">
            <i class="fas fa-save me-2"></i>Save All Settings
        </button>
    </div>
</div>

                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <ul class="nav nav-tabs section-tabs" id="settingsTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="hospital-tab" data-bs-toggle="tab" data-bs-target="#hospital" type="button" role="tab">
                                <i class="fas fa-hospital me-2"></i>Hospital Info
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="prefixes-tab" data-bs-toggle="tab" data-bs-target="#prefixes" type="button" role="tab">
                                <i class="fas fa-tag me-2"></i>ID Prefixes
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="formatting-tab" data-bs-toggle="tab" data-bs-target="#formatting" type="button" role="tab">
                                <i class="fas fa-sort-numeric-up me-2"></i>Number Format
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="alerts-tab" data-bs-toggle="tab" data-bs-target="#alerts" type="button" role="tab">
                                <i class="fas fa-bell me-2"></i>Alerts
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="theme-tab" data-bs-toggle="tab" data-bs-target="#theme" type="button" role="tab">
                                <i class="fas fa-palette me-2"></i>Theme Colors
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
                                <i class="fas fa-sliders-h me-2"></i>General
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">
                                <i class="fas fa-shield-alt me-2"></i>Security
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="college-tab" data-bs-toggle="tab" data-bs-target="#college" type="button" role="tab">
                                <i class="fas fa-university me-2"></i>College
                            </button>
                        </li>
                    </ul>

                    <form method="POST" id="settingsForm" enctype="multipart/form-data">
                        <div class="tab-content" id="settingsTabContent">
                            
                            <!-- Hospital Information Tab -->
                            <div class="tab-pane fade show active" id="hospital" role="tabpanel">
                                <div class="settings-section">
                                    <h5><i class="fas fa-hospital me-2"></i>Hospital Information</h5>
                                    
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="hospital_name" class="form-label">Hospital Name</label>
                                                        <input type="text" class="form-control" id="hospital_name" name="hospital_name" 
                                                               value="<?php echo htmlspecialchars(getSetting('hospital_name')); ?>" required>
                                                        <div class="small-help">Official registered name of the hospital</div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="hospital_display_name" class="form-label">Display Name <span class="text-muted">(Optional)</span></label>
                                                        <input type="text" class="form-control" id="hospital_display_name" name="hospital_display_name" 
                                                               value="<?php echo htmlspecialchars(getSetting('hospital_display_name')); ?>">
                                                        <div class="small-help">Alternative name shown in tokens and branding</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <label for="hospital_license" class="form-label">License Number</label>
                                                        <input type="text" class="form-control" id="hospital_license" name="hospital_license" 
                                                               value="<?php echo htmlspecialchars(getSetting('hospital_license')); ?>">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_logo" class="form-label">Hospital Logo</label>
                                                <?php if (getSetting('hospital_logo')): ?>
                                                    <div class="mb-2">
                                                        <img src="<?php echo url(getSetting('hospital_logo')); ?>" 
                                                             alt="Current Logo" class="logo-preview">
                                                        <div class="small text-muted mt-1">Current Logo</div>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <!-- Fallback: Regular file input (visible as backup) -->
                                                <div class="mb-2">
                                                    <label class="form-label small">Alternative Upload Method:</label>
                                                    <input type="file" class="form-control form-control-sm" name="hospital_logo_fallback" 
                                                           accept="image/*" id="logoFallback">
                                                </div>
                                                
                                                <!-- Main upload area -->
                                                <div class="logo-upload-area" id="logoUploadArea">
                                                    <input type="file" class="form-control" id="hospital_logo" name="hospital_logo" 
                                                           accept="image/*" style="display: none;">
                                                    <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                                                    <h6 class="mb-2 text-primary">Upload Hospital Logo</h6>
                                                    <p class="mb-1"><strong>Click here</strong> to select a file</p>
                                                    <p class="mb-0">or drag and drop an image</p>
                                                    <small class="text-muted mt-2 d-block">Supported: JPG, PNG, GIF, SVG (Max: 2MB)</small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Favicon Upload -->
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_favicon" class="form-label">Website Favicon</label>
                                                <?php if (getSetting('hospital_favicon')): ?>
                                                    <div class="mb-2">
                                                        <img src="<?php echo url(getSetting('hospital_favicon')); ?>" 
                                                             alt="Current Favicon" class="border p-1" style="width: 32px; height: 32px; object-fit: contain;">
                                                        <span class="ms-2 small text-muted">Current Favicon</span>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <!-- Direct file input for favicon -->
                                                <input type="file" class="form-control form-control-sm mb-2" name="hospital_favicon" id="hospital_favicon"
                                                       accept=".ico,.png,.jpg,.jpeg,.svg">
                                                <small class="text-muted d-block">ICO, PNG, JPG, SVG (Max: 500KB)</small>
                                                <small class="text-muted">Recommended: 32x32 or 64x64 pixels</small>
                                                
                                                <!-- Preview area -->
                                                <div id="faviconPreview" class="mt-2"></div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- White Logo Upload - New Row -->
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="hospital_logo_white" class="form-label">
                                                    Hospital White Logo 
                                                    <small class="text-muted">(For dark backgrounds)</small>
                                                </label>
                                                <?php if (getSetting('hospital_logo_white')): ?>
                                                    <div class="mb-2 p-3 rounded" style="background: #333;">
                                                        <img src="<?php echo url(getSetting('hospital_logo_white')); ?>" 
                                                             alt="Current White Logo" class="logo-preview" style="max-height: 60px;">
                                                        <div class="small text-light mt-1">Current White Logo (shown on dark background)</div>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <!-- File input for white logo -->
                                                <input type="file" class="form-control form-control-sm mb-2" name="hospital_logo_white" id="hospital_logo_white"
                                                       accept="image/*">
                                                <small class="text-muted d-block">JPG, PNG, GIF, SVG (Max: 2MB)</small>
                                                <small class="text-muted">Use a white/light colored logo for footer, dark headers, etc.</small>
                                                
                                                <!-- Preview area -->
                                                <div id="whiteLogoPreview" class="mt-2 p-2 rounded" style="background: #333; display: none;"></div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="hospital_address" class="form-label">Hospital Address</label>
                                        <textarea class="form-control" id="hospital_address" name="hospital_address" rows="3"><?php echo htmlspecialchars(getSetting('hospital_address')); ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="google_map_embed" class="form-label">Google Map Embed Code</label>
                                        <textarea class="form-control" id="google_map_embed" name="google_map_embed" rows="4" placeholder="Paste your Google Maps embed iframe code here..."><?php echo htmlspecialchars(getSetting('google_map_embed')); ?></textarea>
                                        <small class="text-muted">Go to Google Maps → Share → Embed a map → Copy the iframe code</small>
                                    </div>
                                    
                                    <?php if (getSetting('google_map_embed')): ?>
                                    <div class="mb-3">
                                        <label class="form-label">Map Preview</label>
                                        <div class="border rounded p-2" style="max-height: 300px; overflow: hidden;">
                                            <?php echo getSetting('google_map_embed'); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_phone" class="form-label">Phone Number</label>
                                                <input type="text" class="form-control" id="hospital_phone" name="hospital_phone" 
                                                       value="<?php echo htmlspecialchars(getSetting('hospital_phone')); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_email" class="form-label">Email Address</label>
                                                <input type="email" class="form-control" id="hospital_email" name="hospital_email" 
                                                       value="<?php echo htmlspecialchars(getSetting('hospital_email')); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_website" class="form-label">Website</label>
                                                <input type="url" class="form-control" id="hospital_website" name="hospital_website" 
                                                       value="<?php echo htmlspecialchars(getSetting('hospital_website')); ?>">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Social Media Links -->
                                    <h6 class="text-muted mb-3 mt-4"><i class="fas fa-share-alt me-2"></i>Social Media Links</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="social_facebook" class="form-label"><i class="fab fa-facebook text-primary me-1"></i>Facebook</label>
                                                <input type="text" class="form-control" id="social_facebook" name="social_facebook" 
                                                       value="<?php echo htmlspecialchars(getSetting('social_facebook')); ?>"
                                                       placeholder="https://facebook.com/yourpage">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="social_instagram" class="form-label"><i class="fab fa-instagram text-danger me-1"></i>Instagram</label>
                                                <input type="text" class="form-control" id="social_instagram" name="social_instagram" 
                                                       value="<?php echo htmlspecialchars(getSetting('social_instagram')); ?>"
                                                       placeholder="https://instagram.com/yourprofile">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="social_twitter" class="form-label"><i class="fab fa-twitter text-info me-1"></i>Twitter / X</label>
                                                <input type="text" class="form-control" id="social_twitter" name="social_twitter" 
                                                       value="<?php echo htmlspecialchars(getSetting('social_twitter')); ?>"
                                                       placeholder="https://twitter.com/yourhandle">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="social_linkedin" class="form-label"><i class="fab fa-linkedin text-primary me-1"></i>LinkedIn</label>
                                                <input type="text" class="form-control" id="social_linkedin" name="social_linkedin" 
                                                       value="<?php echo htmlspecialchars(getSetting('social_linkedin')); ?>"
                                                       placeholder="https://linkedin.com/company/yourcompany">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="social_youtube" class="form-label"><i class="fab fa-youtube text-danger me-1"></i>YouTube</label>
                                                <input type="text" class="form-control" id="social_youtube" name="social_youtube" 
                                                       value="<?php echo htmlspecialchars(getSetting('social_youtube')); ?>"
                                                       placeholder="https://youtube.com/@yourchannel">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="social_tiktok" class="form-label"><i class="fab fa-tiktok me-1"></i>TikTok</label>
                                                <input type="text" class="form-control" id="social_tiktok" name="social_tiktok" 
                                                       value="<?php echo htmlspecialchars(getSetting('social_tiktok')); ?>"
                                                       placeholder="https://tiktok.com/@yourprofile">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Additional Contact Information -->
                                    <h6 class="text-muted mb-3 mt-4"><i class="fas fa-phone-alt me-2"></i>Additional Contact Numbers</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_emergency_phone" class="form-label">Emergency Phone</label>
                                                <input type="text" class="form-control" id="hospital_emergency_phone" name="hospital_emergency_phone" 
                                                       value="<?php echo htmlspecialchars(getSetting('hospital_emergency_phone')); ?>"
                                                       placeholder="+977-1-4444444">
                                                <div class="small-help">24/7 emergency contact number</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_general_phone" class="form-label">General Inquiries</label>
                                                <input type="text" class="form-control" id="hospital_general_phone" name="hospital_general_phone" 
                                                       value="<?php echo htmlspecialchars(getSetting('hospital_general_phone')); ?>"
                                                       placeholder="+977-1-4444445">
                                                <div class="small-help">General information and inquiries</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_appointment_phone" class="form-label">Appointments Phone</label>
                                                <input type="text" class="form-control" id="hospital_appointment_phone" name="hospital_appointment_phone" 
                                                       value="<?php echo htmlspecialchars(getSetting('hospital_appointment_phone')); ?>"
                                                       placeholder="+977-1-4444446">
                                                <div class="small-help">Dedicated line for booking appointments</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Operating Hours -->
                                    <h6 class="text-muted mb-3 mt-4"><i class="fas fa-clock me-2"></i>Operating Hours</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_emergency_hours" class="form-label">Emergency Hours</label>
                                                <input type="text" class="form-control" id="hospital_emergency_hours" name="hospital_emergency_hours" 
                                                       value="<?php echo htmlspecialchars(getSetting('hospital_emergency_hours')); ?>"
                                                       placeholder="24/7">
                                                <div class="small-help">Emergency department availability</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_opd_hours" class="form-label">OPD Hours</label>
                                                <input type="text" class="form-control" id="hospital_opd_hours" name="hospital_opd_hours" 
                                                       value="<?php echo htmlspecialchars(getSetting('hospital_opd_hours')); ?>"
                                                       placeholder="8:00 AM - 6:00 PM">
                                                <div class="small-help">Outpatient department hours</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="hospital_lab_hours" class="form-label">Laboratory Hours</label>
                                                <input type="text" class="form-control" id="hospital_lab_hours" name="hospital_lab_hours" 
                                                       value="<?php echo htmlspecialchars(getSetting('hospital_lab_hours')); ?>"
                                                       placeholder="7:00 AM - 8:00 PM">
                                                <div class="small-help">Laboratory services hours</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ID Prefixes Tab -->
                            <div class="tab-pane fade" id="prefixes" role="tabpanel">
                                <div class="settings-section">
                                    <h5><i class="fas fa-tag me-2"></i>ID Prefix Settings</h5>
                                    <p class="text-muted mb-4">Configure prefixes for automatic ID generation throughout the system</p>
                                    
                                    <div class="row">

                                    <div class="col-md-4">
    <div class="mb-3">
        <label for="asset_prefix" class="form-label">Asset Prefix</label>
        <input type="text" class="form-control prefix-input" id="asset_prefix" name="asset_prefix" 
               value="<?php echo htmlspecialchars(getSetting('asset_prefix', 'AST')); ?>" 
               maxlength="10" placeholder="AST">
        <div class="small-help">Prefix for asset</div>
    </div>
</div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="equipment_prefix" class="form-label">Equipment ID Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="equipment_prefix" name="equipment_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('equipment_prefix', 'BNH')); ?>">
                                                <div class="small-help">Example: BNH/2024/001/01</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="patient_prefix" class="form-label">Patient ID Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="patient_prefix" name="patient_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('patient_prefix', 'PAT')); ?>">
                                                <div class="small-help">Example: PAT-000001</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="invoice_prefix" class="form-label">Invoice Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="invoice_prefix" name="invoice_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('invoice_prefix', 'INV')); ?>">
                                                <div class="small-help">Example: INV-2024-00001</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="appointment_prefix" class="form-label">Appointment Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="appointment_prefix" name="appointment_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('appointment_prefix', 'APT')); ?>">
                                                <div class="small-help">Example: APT-000001</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="prescription_prefix" class="form-label">Prescription Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="prescription_prefix" name="prescription_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('prescription_prefix', 'RX')); ?>">
                                                <div class="small-help">Example: RX-000001</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="call_entry_prefix" class="form-label">Call Entry Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="call_entry_prefix" name="call_entry_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('call_entry_prefix', 'CE')); ?>">
                                                <div class="small-help">Example: CE-000001</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="calibration_prefix" class="form-label">Calibration Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="calibration_prefix" name="calibration_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('calibration_prefix', 'CAL')); ?>">
                                                <div class="small-help">Example: CAL-000001</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="loan_prefix" class="form-label">Equipment Loan Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="loan_prefix" name="loan_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('loan_prefix', 'LOAN')); ?>">
                                                <div class="small-help">Example: LOAN-000001</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="user_prefix" class="form-label">User ID Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="user_prefix" name="user_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('user_prefix', 'USR')); ?>">
                                                <div class="small-help">Example: USR-000001</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="department_prefix" class="form-label">Department Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="department_prefix" name="department_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('department_prefix', 'DEPT')); ?>">
                                                <div class="small-help">Example: DEPT-001</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="supplier_prefix" class="form-label">Supplier Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="supplier_prefix" name="supplier_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('supplier_prefix', 'SUP')); ?>">
                                                <div class="small-help">Example: SUP-000001</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <h6 class="mt-4 mb-3 text-primary"><i class="fas fa-graduation-cap me-2"></i>Academic Module Prefixes</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="student_prefix" class="form-label">Student ID Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="student_prefix" name="student_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('student_prefix', 'STU')); ?>">
                                                <div class="small-help">Example: STU-000001</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="program_prefix" class="form-label">Program Code Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="program_prefix" name="program_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('program_prefix', 'PRG')); ?>">
                                                <div class="small-help">Example: PRG-001</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="batch_prefix" class="form-label">Batch Code Prefix</label>
                                                <input type="text" class="form-control prefix-input" id="batch_prefix" name="batch_prefix" 
                                                       value="<?php echo htmlspecialchars(getSetting('batch_prefix', 'BATCH')); ?>">
                                                <div class="small-help">Example: BATCH-2024-01</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Number Formatting Tab -->
                            <div class="tab-pane fade" id="formatting" role="tabpanel">
                                <div class="settings-section">
                                    <h5><i class="fas fa-sort-numeric-up me-2"></i>Number Formatting</h5>
                                    <p class="text-muted mb-4">Configure number length and auto-increment settings</p>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="equipment_number_length" class="form-label">Equipment Number Length</label>
                                                <input type="number" class="form-control number-input" id="equipment_number_length" name="equipment_number_length" 
                                                       value="<?php echo getSetting('equipment_number_length', '4'); ?>" min="3" max="10">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="patient_number_length" class="form-label">Patient Number Length</label>
                                                <input type="number" class="form-control number-input" id="patient_number_length" name="patient_number_length" 
                                                       value="<?php echo getSetting('patient_number_length', '6'); ?>" min="4" max="10">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="invoice_number_length" class="form-label">Invoice Number Length</label>
                                                <input type="number" class="form-control number-input" id="invoice_number_length" name="invoice_number_length" 
                                                       value="<?php echo getSetting('invoice_number_length', '5'); ?>" min="4" max="10">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="student_number_length" class="form-label">Student Number Length</label>
                                                <input type="number" class="form-control number-input" id="student_number_length" name="student_number_length" 
                                                       value="<?php echo getSetting('student_number_length', '6'); ?>" min="4" max="10">
                                                <div class="small-help">For auto-generated student IDs</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="auto_increment_equipment" name="auto_increment_equipment" 
                                                       <?php echo getSetting('auto_increment_equipment') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="auto_increment_equipment">
                                                    Auto-increment Equipment IDs
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="auto_increment_patient" name="auto_increment_patient" 
                                                       <?php echo getSetting('auto_increment_patient') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="auto_increment_patient">
                                                    Auto-increment Patient IDs
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="auto_increment_invoice" name="auto_increment_invoice" 
                                                       <?php echo getSetting('auto_increment_invoice') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="auto_increment_invoice">
                                                    Auto-increment Invoice Numbers
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mt-3">
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="auto_increment_student" name="auto_increment_student" 
                                                       <?php echo getSetting('auto_increment_student') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="auto_increment_student">
                                                    Auto-increment Student IDs
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <h6 class="mt-4 mb-3 text-primary"><i class="fas fa-graduation-cap me-2"></i>Academic Year Settings</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="academic_year_format" class="form-label">Academic Year Format</label>
                                                <select class="form-select" id="academic_year_format" name="academic_year_format">
                                                    <option value="YYYY-YY" <?php echo getSetting('academic_year_format', 'YYYY-YY') === 'YYYY-YY' ? 'selected' : ''; ?>>2024-25</option>
                                                    <option value="YYYY-YYYY" <?php echo getSetting('academic_year_format', 'YYYY-YY') === 'YYYY-YYYY' ? 'selected' : ''; ?>>2024-2025</option>
                                                    <option value="YYYY" <?php echo getSetting('academic_year_format', 'YYYY-YY') === 'YYYY' ? 'selected' : ''; ?>>2024</option>
                                                </select>
                                                <div class="small-help">Display format for academic years</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="current_academic_year" class="form-label">Current Academic Year</label>
                                                <input type="text" class="form-control" id="current_academic_year" name="current_academic_year" 
                                                       value="<?php echo htmlspecialchars(getSetting('current_academic_year', '2024-25')); ?>" 
                                                       placeholder="2024-25">
                                                <div class="small-help">Active academic year</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="default_semester_duration" class="form-label">Default Semester Duration (Months)</label>
                                                <input type="number" class="form-control number-input" id="default_semester_duration" name="default_semester_duration" 
                                                       value="<?php echo getSetting('default_semester_duration', '6'); ?>" min="1" max="12">
                                                <div class="small-help">Standard semester length</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Alerts Tab -->
                            <div class="tab-pane fade" id="alerts" role="tabpanel">
                                <div class="settings-section">
                                    <h5><i class="fas fa-bell me-2"></i>Alert Settings</h5>
                                    <p class="text-muted mb-4">Configure system alert thresholds and notifications</p>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="warranty_alert_days" class="form-label">Warranty Alert (Days Before)</label>
                                                <input type="number" class="form-control number-input" id="warranty_alert_days" name="warranty_alert_days" 
                                                       value="<?php echo getSetting('warranty_alert_days', '30'); ?>" min="1" max="365">
                                                <div class="small-help">Alert before equipment warranty expires</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="calibration_alert_days" class="form-label">Calibration Alert (Days Before)</label>
                                                <input type="number" class="form-control number-input" id="calibration_alert_days" name="calibration_alert_days" 
                                                       value="<?php echo getSetting('calibration_alert_days', '15'); ?>" min="1" max="90">
                                                <div class="small-help">Alert before calibration due date</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="maintenance_alert_days" class="form-label">Maintenance Alert (Days Before)</label>
                                                <input type="number" class="form-control number-input" id="maintenance_alert_days" name="maintenance_alert_days" 
                                                       value="<?php echo getSetting('maintenance_alert_days', '7'); ?>" min="1" max="90">
                                                <div class="small-help">Alert before maintenance due date</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="appointment_reminder_hours" class="form-label">Appointment Reminder (Hours Before)</label>
                                                <input type="number" class="form-control number-input" id="appointment_reminder_hours" name="appointment_reminder_hours" 
                                                       value="<?php echo getSetting('appointment_reminder_hours', '24'); ?>" min="1" max="168">
                                                <div class="small-help">Send appointment reminders</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Theme Colors Tab -->
                            <div class="tab-pane fade" id="theme" role="tabpanel">
                                <div class="settings-section">
                                    <h5><i class="fas fa-palette me-2"></i>Theme Color Settings</h5>
                                    <p class="text-muted mb-4">Customize your system's color scheme and theme</p>
                                    
                                    <div class="row">
                                        <!-- Primary Colors Column -->
                                        <div class="col-md-4">
                                            <h6 class="mb-3 text-primary"><i class="fas fa-star me-2"></i>Primary Colors</h6>
                                            
                                            <div class="mb-3">
                                                <label for="primary_color" class="form-label fw-bold">
                                                    <i class="fas fa-circle me-2" style="color: <?php echo getSetting('primary_color', '#0f477c'); ?>"></i>Primary Color
                                                </label>
                                                <div class="d-flex align-items-center">
                                                    <input type="color" class="form-control form-control-color me-2" id="primary_color" name="primary_color" 
                                                           value="<?php echo getSetting('primary_color', '#0f477c'); ?>" title="Choose primary color">
                                                    <input type="text" class="form-control form-control-sm color-text-input" id="primary_color_text" data-target="primary_color"
                                                           value="<?php echo getSetting('primary_color', '#0f477c'); ?>" style="width: 90px;" placeholder="#0f477c">
                                                </div>
                                                <small class="form-text text-muted">Main brand color for buttons, links</small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="secondary_color" class="form-label fw-bold">
                                                    <i class="fas fa-circle me-2" style="color: <?php echo getSetting('secondary_color', '#ca2027'); ?>"></i>Secondary Color
                                                </label>
                                                <div class="d-flex align-items-center">
                                                    <input type="color" class="form-control form-control-color me-2" id="secondary_color" name="secondary_color" 
                                                           value="<?php echo getSetting('secondary_color', '#ca2027'); ?>" title="Choose secondary color">
                                                    <input type="text" class="form-control form-control-sm" id="secondary_color_text" 
                                                           value="<?php echo getSetting('secondary_color', '#ca2027'); ?>" style="width: 90px;">
                                                </div>
                                                <small class="form-text text-muted">Secondary color for highlights</small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="accent_color" class="form-label fw-bold">
                                                    <i class="fas fa-circle me-2" style="color: <?php echo getSetting('accent_color', '#1d9315'); ?>"></i>Accent Color
                                                </label>
                                                <div class="d-flex align-items-center">
                                                    <input type="color" class="form-control form-control-color me-2" id="accent_color" name="accent_color" 
                                                           value="<?php echo getSetting('accent_color', '#1d9315'); ?>" title="Choose accent color">
                                                    <input type="text" class="form-control form-control-sm" id="accent_color_text" 
                                                           value="<?php echo getSetting('accent_color', '#1d9315'); ?>" style="width: 90px;">
                                                </div>
                                                <small class="form-text text-muted">Accent for success states, CTAs</small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="link_color" class="form-label fw-bold">
                                                    <i class="fas fa-link me-2" style="color: <?php echo getSetting('link_color', '#0f477c'); ?>"></i>Link Color
                                                </label>
                                                <div class="d-flex align-items-center">
                                                    <input type="color" class="form-control form-control-color me-2" id="link_color" name="link_color" 
                                                           value="<?php echo getSetting('link_color', '#0f477c'); ?>" title="Choose link color">
                                                    <input type="text" class="form-control form-control-sm" id="link_color_text" 
                                                           value="<?php echo getSetting('link_color', '#0f477c'); ?>" style="width: 90px;">
                                                </div>
                                                <small class="form-text text-muted">Color for text links</small>
                                            </div>
                                        </div>
                                        
                                        <!-- Background Colors Column -->
                                        <div class="col-md-4">
                                            <h6 class="mb-3 text-info"><i class="fas fa-fill-drip me-2"></i>Background Colors</h6>
                                            
                                            <div class="mb-3">
                                                <label for="background_color" class="form-label fw-bold">
                                                    <i class="fas fa-square me-2" style="color: <?php echo getSetting('background_color', '#ffffff'); ?>; border: 1px solid #ccc;"></i>Page Background
                                                </label>
                                                <div class="d-flex align-items-center">
                                                    <input type="color" class="form-control form-control-color me-2" id="background_color" name="background_color" 
                                                           value="<?php echo getSetting('background_color', '#ffffff'); ?>" title="Choose background color">
                                                    <input type="text" class="form-control form-control-sm" id="background_color_text" 
                                                           value="<?php echo getSetting('background_color', '#ffffff'); ?>" style="width: 90px;">
                                                </div>
                                                <small class="form-text text-muted">Main page background color</small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="header_bg_color" class="form-label fw-bold">
                                                    <i class="fas fa-heading me-2" style="color: <?php echo getSetting('header_bg_color', '#ffffff'); ?>; border: 1px solid #ccc;"></i>Header Background
                                                </label>
                                                <div class="d-flex align-items-center">
                                                    <input type="color" class="form-control form-control-color me-2" id="header_bg_color" name="header_bg_color" 
                                                           value="<?php echo getSetting('header_bg_color', '#ffffff'); ?>" title="Choose header background">
                                                    <input type="text" class="form-control form-control-sm" id="header_bg_color_text" 
                                                           value="<?php echo getSetting('header_bg_color', '#ffffff'); ?>" style="width: 90px;">
                                                </div>
                                                <small class="form-text text-muted">Header/navigation background</small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="footer_bg_color" class="form-label fw-bold">
                                                    <i class="fas fa-shoe-prints me-2" style="color: <?php echo getSetting('footer_bg_color', '#1a1a2e'); ?>;"></i>Footer Background
                                                </label>
                                                <div class="d-flex align-items-center">
                                                    <input type="color" class="form-control form-control-color me-2" id="footer_bg_color" name="footer_bg_color" 
                                                           value="<?php echo getSetting('footer_bg_color', '#1a1a2e'); ?>" title="Choose footer background">
                                                    <input type="text" class="form-control form-control-sm" id="footer_bg_color_text" 
                                                           value="<?php echo getSetting('footer_bg_color', '#1a1a2e'); ?>" style="width: 90px;">
                                                </div>
                                                <small class="form-text text-muted">Footer section background</small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="border_color" class="form-label fw-bold">
                                                    <i class="fas fa-border-style me-2" style="color: <?php echo getSetting('border_color', '#dee2e6'); ?>;"></i>Border Color
                                                </label>
                                                <div class="d-flex align-items-center">
                                                    <input type="color" class="form-control form-control-color me-2" id="border_color" name="border_color" 
                                                           value="<?php echo getSetting('border_color', '#dee2e6'); ?>" title="Choose border color">
                                                    <input type="text" class="form-control form-control-sm" id="border_color_text" 
                                                           value="<?php echo getSetting('border_color', '#dee2e6'); ?>" style="width: 90px;">
                                                </div>
                                                <small class="form-text text-muted">Default border color</small>
                                            </div>
                                        </div>
                                        
                                        <!-- Text & Theme Mode Column -->
                                        <div class="col-md-4">
                                            <h6 class="mb-3 text-secondary"><i class="fas fa-font me-2"></i>Text & Theme</h6>
                                            
                                            <div class="mb-3">
                                                <label for="text_color" class="form-label fw-bold">
                                                    <i class="fas fa-font me-2" style="color: <?php echo getSetting('text_color', '#333333'); ?>;"></i>Text Color
                                                </label>
                                                <div class="d-flex align-items-center">
                                                    <input type="color" class="form-control form-control-color me-2" id="text_color" name="text_color" 
                                                           value="<?php echo getSetting('text_color', '#333333'); ?>" title="Choose text color">
                                                    <input type="text" class="form-control form-control-sm" id="text_color_text" 
                                                           value="<?php echo getSetting('text_color', '#333333'); ?>" style="width: 90px;">
                                                </div>
                                                <small class="form-text text-muted">Default body text color</small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="theme_mode" class="form-label fw-bold">
                                                    <i class="fas fa-adjust text-info me-2"></i>Theme Mode
                                                </label>
                                                <select class="form-select" id="theme_mode" name="theme_mode">
                                                    <option value="light" <?php echo getSetting('theme_mode', 'light') === 'light' ? 'selected' : ''; ?>>
                                                        Light Mode
                                                    </option>
                                                    <option value="dark" <?php echo getSetting('theme_mode', 'light') === 'dark' ? 'selected' : ''; ?>>
                                                        Dark Mode
                                                    </option>
                                                </select>
                                                <small class="form-text text-muted">Choose between light and dark theme</small>
                                            </div>
                                            
                                            <!-- Theme Preview Card -->
                                            <div class="card mt-3">
                                                <div class="card-header py-2">
                                                    <h6 class="mb-0 small"><i class="fas fa-eye me-2"></i>Quick Preview</h6>
                                                </div>
                                                <div class="card-body p-2" id="preview-body" style="background-color: <?php echo getSetting('background_color', '#ffffff'); ?>;">
                                                    <div class="theme-preview">
                                                        <div class="mb-2">
                                                            <button type="button" class="btn btn-sm me-1" id="preview-primary" 
                                                                    style="background-color: <?php echo getSetting('primary_color', '#0f477c'); ?>; border-color: <?php echo getSetting('primary_color', '#0f477c'); ?>; color: white; font-size: 11px;">
                                                                Primary
                                                            </button>
                                                            <button type="button" class="btn btn-sm" id="preview-secondary" 
                                                                    style="background-color: <?php echo getSetting('secondary_color', '#ca2027'); ?>; border-color: <?php echo getSetting('secondary_color', '#ca2027'); ?>; color: white; font-size: 11px;">
                                                                Secondary
                                                            </button>
                                                        </div>
                                                        <div class="mb-2">
                                                            <span class="badge me-1" id="preview-accent" style="background-color: <?php echo getSetting('accent_color', '#1d9315'); ?>; font-size: 10px;">Accent</span>
                                                            <a href="#" id="preview-link" style="color: <?php echo getSetting('link_color', '#0f477c'); ?>; font-size: 11px;">Sample Link</a>
                                                        </div>
                                                        <p id="preview-text" style="color: <?php echo getSetting('text_color', '#333333'); ?>; font-size: 11px; margin: 0;">Sample Text</p>
                                                        <div class="progress mt-2" style="height: 6px;">
                                                            <div class="progress-bar" role="progressbar" style="width: 65%; background-color: <?php echo getSetting('primary_color', '#0f477c'); ?>;"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mt-4">
                                        <div class="col-md-6">
                                            <h6 class="mb-3"><i class="fas fa-info-circle me-2 text-info"></i>Color Tips</h6>
                                            <ul class="small text-muted">
                                                <li><strong>Primary Color:</strong> Use your hospital's main brand color</li>
                                                <li><strong>Secondary Color:</strong> Should complement the primary color</li>
                                                <li><strong>Accent Color:</strong> Use for success messages and important CTAs</li>
                                                <li><strong>Text Color:</strong> Ensure good contrast with background</li>
                                                <li><strong>Header/Footer:</strong> Should contrast well with text and logo</li>
                                            </ul>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="d-flex justify-content-start mt-3">
                                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetToDefaults()">
                                                    <i class="fas fa-undo me-2"></i>Reset to Defaults
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Theme colors will be saved with all other settings using the "Save All Settings" button below.
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <!-- General Tab -->
                            <div class="tab-pane fade" id="general" role="tabpanel">
                                <div class="settings-section">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="website_type" class="form-label">Website Type <span class="text-danger">*</span></label>
                                                <select class="form-select" id="website_type" name="website_type" required>
                                                    <option value="hospital" <?php echo getSetting('website_type', 'hospital') == 'hospital' ? 'selected' : ''; ?>>Hospital</option>
                                                    <option value="college" <?php echo getSetting('website_type', 'hospital') == 'college' ? 'selected' : ''; ?>>College</option>
                                                </select>
                                                <div class="small-help">Determines the default landing page and branding for the website.</div>
                                            </div>
                                        </div>
                                    </div>
                                    <h5><i class="fas fa-sliders-h me-2"></i>General Settings</h5>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="default_timezone" class="form-label">Default Timezone</label>
                                                <select class="form-select" id="default_timezone" name="default_timezone">
                                                    <option value="Asia/Kathmandu" <?php echo getSetting('default_timezone') == 'Asia/Kathmandu' ? 'selected' : ''; ?>>Asia/Kathmandu</option>
                                                    <option value="UTC" <?php echo getSetting('default_timezone') == 'UTC' ? 'selected' : ''; ?>>UTC</option>
                                                    <option value="Asia/Kolkata" <?php echo getSetting('default_timezone') == 'Asia/Kolkata' ? 'selected' : ''; ?>>Asia/Kolkata</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="date_format" class="form-label">Date Format</label>
                                                <select class="form-select" id="date_format" name="date_format">
                                                    <option value="Y-m-d" <?php echo getSetting('date_format') == 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD</option>
                                                    <option value="d/m/Y" <?php echo getSetting('date_format') == 'd/m/Y' ? 'selected' : ''; ?>>DD/MM/YYYY</option>
                                                    <option value="m/d/Y" <?php echo getSetting('date_format') == 'm/d/Y' ? 'selected' : ''; ?>>MM/DD/YYYY</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="time_format" class="form-label">Time Format</label>
                                                <select class="form-select" id="time_format" name="time_format">
                                                    <option value="H:i" <?php echo getSetting('time_format') == 'H:i' ? 'selected' : ''; ?>>24 Hour (HH:MM)</option>
                                                    <option value="h:i A" <?php echo getSetting('time_format') == 'h:i A' ? 'selected' : ''; ?>>12 Hour (HH:MM AM/PM)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="default_currency" class="form-label">Default Currency</label>
                                                <select class="form-select" id="default_currency" name="default_currency">
                                                    <option value="NPR" <?php echo getSetting('default_currency') == 'NPR' ? 'selected' : ''; ?>>NPR (Nepalese Rupee)</option>
                                                    <option value="USD" <?php echo getSetting('default_currency') == 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                                                    <option value="INR" <?php echo getSetting('default_currency') == 'INR' ? 'selected' : ''; ?>>INR (Indian Rupee)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="default_language" class="form-label">Default Language</label>
                                                <select class="form-select" id="default_language" name="default_language">
                                                    <option value="en" <?php echo getSetting('default_language') == 'en' ? 'selected' : ''; ?>>English</option>
                                                    <option value="ne" <?php echo getSetting('default_language') == 'ne' ? 'selected' : ''; ?>>Nepali</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label for="queue_language" class="form-label">Queue Display Language</label>
                                                <select class="form-select" id="queue_language" name="queue_language">
                                                    <option value="en" <?php echo getSetting('queue_language', 'en') == 'en' ? 'selected' : ''; ?>>English</option>
                                                    <option value="ne" <?php echo getSetting('queue_language') == 'ne' ? 'selected' : ''; ?>>Nepali</option>
                                                </select>
                                                <div class="small-help">Language for queue display interface</div>
                                            </div>
                                            <div class="mb-3">
                                                <label for="queue_announcement_language" class="form-label">Queue Announcement Sound</label>
                                                <select class="form-select" id="queue_announcement_language" name="queue_announcement_language">
                                                    <option value="en" <?php echo getSetting('queue_announcement_language', 'en') == 'en' ? 'selected' : ''; ?>>English</option>
                                                    <option value="ne" <?php echo getSetting('queue_announcement_language') == 'ne' ? 'selected' : ''; ?>>Nepali</option>
                                                </select>
                                                <div class="small-help">Language for automated voice announcements</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="records_per_page" class="form-label">Records Per Page</label>
                                                <select class="form-select" id="records_per_page" name="records_per_page">
                                                    <option value="10" <?php echo getSetting('records_per_page') == '10' ? 'selected' : ''; ?>>10</option>
                                                    <option value="25" <?php echo getSetting('records_per_page') == '25' ? 'selected' : ''; ?>>25</option>
                                                    <option value="50" <?php echo getSetting('records_per_page') == '50' ? 'selected' : ''; ?>>50</option>
                                                    <option value="100" <?php echo getSetting('records_per_page') == '100' ? 'selected' : ''; ?>>100</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Security Tab -->
                            <div class="tab-pane fade" id="security" role="tabpanel">
                                <div class="settings-section">
                                    <h5><i class="fas fa-shield-alt me-2"></i>Security Settings</h5>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="session_timeout_minutes" class="form-label">Session Timeout (Minutes)</label>
                                                <input type="number" class="form-control number-input" id="session_timeout_minutes" name="session_timeout_minutes" 
                                                       value="<?php echo getSetting('session_timeout_minutes', '30'); ?>" min="5" max="480">
                                                <div class="small-help">Auto logout after inactivity</div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="password_min_length" class="form-label">Minimum Password Length</label>
                                                <input type="number" class="form-control number-input" id="password_min_length" name="password_min_length" 
                                                       value="<?php echo getSetting('password_min_length', '8'); ?>" min="6" max="20">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="login_attempts_limit" class="form-label">Login Attempts Limit</label>
                                                <input type="number" class="form-control number-input" id="login_attempts_limit" name="login_attempts_limit" 
                                                       value="<?php echo getSetting('login_attempts_limit', '5'); ?>" min="3" max="10">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="lockout_duration_minutes" class="form-label">Lockout Duration (Minutes)</label>
                                                <input type="number" class="form-control number-input" id="lockout_duration_minutes" name="lockout_duration_minutes" 
                                                       value="<?php echo getSetting('lockout_duration_minutes', '15'); ?>" min="5" max="60">
                                                <div class="small-help">Lockout time after failed attempts</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- College Tab -->
                            <div class="tab-pane fade" id="college" role="tabpanel">
                                <div class="settings-section">
                                    <h5><i class="fas fa-university me-2"></i>Medical College Information</h5>
                                    
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="college_name" class="form-label">College Name</label>
                                                        <input type="text" class="form-control" id="college_name" name="college_name" 
                                                               value="<?php echo htmlspecialchars(getSetting('college_name', '')); ?>">
                                                        <div class="small-help">Full name of the medical college</div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="college_short_name" class="form-label">Short Name / Abbreviation</label>
                                                        <input type="text" class="form-control" id="college_short_name" name="college_short_name" 
                                                               value="<?php echo htmlspecialchars(getSetting('college_short_name', '')); ?>">
                                                        <div class="small-help">E.g., NMMC, KIST, etc.</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <label for="college_tagline" class="form-label">College Tagline / Motto</label>
                                                        <input type="text" class="form-control" id="college_tagline" name="college_tagline" 
                                                               value="<?php echo htmlspecialchars(getSetting('college_tagline', '')); ?>">
                                                        <div class="small-help">E.g., "Excellence in Medical Education"</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="college_established_year" class="form-label">Established Year</label>
                                                        <input type="number" class="form-control" id="college_established_year" name="college_established_year" 
                                                               value="<?php echo htmlspecialchars(getSetting('college_established_year', '')); ?>" min="1900" max="2100">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="college_affiliation" class="form-label">University Affiliation</label>
                                                        <input type="text" class="form-control" id="college_affiliation" name="college_affiliation" 
                                                               value="<?php echo htmlspecialchars(getSetting('college_affiliation', '')); ?>">
                                                        <div class="small-help">E.g., Tribhuvan University, Kathmandu University</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <label for="college_address" class="form-label">College Address</label>
                                                        <textarea class="form-control" id="college_address" name="college_address" rows="2"><?php echo htmlspecialchars(getSetting('college_address', '')); ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="college_phone" class="form-label">Phone Number</label>
                                                        <input type="text" class="form-control" id="college_phone" name="college_phone" 
                                                               value="<?php echo htmlspecialchars(getSetting('college_phone', '')); ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="college_email" class="form-label">Email Address</label>
                                                        <input type="email" class="form-control" id="college_email" name="college_email" 
                                                               value="<?php echo htmlspecialchars(getSetting('college_email', '')); ?>">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="college_website" class="form-label">College Website</label>
                                                        <input type="url" class="form-control" id="college_website" name="college_website" 
                                                               value="<?php echo htmlspecialchars(getSetting('college_website', '')); ?>" placeholder="https://">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="college_nmc_code" class="form-label">NMC Registration Code</label>
                                                        <input type="text" class="form-control" id="college_nmc_code" name="college_nmc_code" 
                                                               value="<?php echo htmlspecialchars(getSetting('college_nmc_code', '')); ?>">
                                                        <div class="small-help">Nepal Medical Council registration number</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- College Logo Upload -->
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">College Logo</label>
                                                <?php 
                                                $college_logo = getSetting('college_logo');
                                                if ($college_logo && file_exists(__DIR__ . '/../../' . $college_logo)): 
                                                ?>
                                                    <div class="mb-2">
                                                        <img src="<?php echo url($college_logo); ?>" alt="College Logo" class="img-fluid border p-1" style="max-height: 80px;">
                                                        <span class="ms-2 small text-muted">Current Logo</span>
                                                    </div>
                                                <?php endif; ?>
                                                <input type="file" class="form-control form-control-sm mb-2" name="college_logo" id="college_logo" accept=".png,.jpg,.jpeg,.svg,.gif">
                                                <small class="text-muted d-block">PNG, JPG, SVG, GIF (Max: 2MB)</small>
                                                <div id="collegeLogoPreview" class="mt-2"></div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">College Logo (White Version)</label>
                                                <?php 
                                                $college_logo_white = getSetting('college_logo_white');
                                                if ($college_logo_white && file_exists(__DIR__ . '/../../' . $college_logo_white)): 
                                                ?>
                                                    <div class="mb-2 p-2 rounded" style="background: #333;">
                                                        <img src="<?php echo url($college_logo_white); ?>" alt="College Logo White" class="img-fluid" style="max-height: 60px;">
                                                        <span class="ms-2 small text-light">Current White Logo</span>
                                                    </div>
                                                <?php endif; ?>
                                                <input type="file" class="form-control form-control-sm mb-2" name="college_logo_white" id="college_logo_white" accept=".png,.jpg,.jpeg,.svg,.gif">
                                                <small class="text-muted d-block">PNG, JPG, SVG, GIF (Max: 2MB)</small>
                                                <small class="text-muted">White/light colored logo for dark backgrounds</small>
                                                <div id="collegeLogoWhitePreview" class="mt-2"></div>
                                            </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">College Favicon</label>
                                                <?php 
                                                $college_favicon = getSetting('college_favicon');
                                                if ($college_favicon && file_exists(__DIR__ . '/../../' . $college_favicon)): 
                                                ?>
                                                    <div class="mb-2">
                                                        <img src="<?php echo url($college_favicon); ?>" alt="College Favicon" class="border p-1" style="width: 32px; height: 32px; object-fit: contain;">
                                                        <span class="ms-2 small text-muted">Current Favicon</span>
                                                    </div>
                                                <?php endif; ?>
                                                <input type="file" class="form-control form-control-sm mb-2" name="college_favicon" id="college_favicon" accept=".ico,.png,.jpg,.jpeg,.svg">
                                                <small class="text-muted d-block">ICO, PNG, JPG, SVG (Max: 500KB)</small>
                                                <small class="text-muted">Recommended: 32x32 or 64x64 pixels</small>
                                                <div id="collegeFaviconPreview" class="mt-2"></div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="mb-3">
                                                <label for="college_about" class="form-label">About College (Short Description)</label>
                                                <textarea class="form-control" id="college_about" name="college_about" rows="4" 
                                                          placeholder="Brief description about the college for the website..."><?php echo htmlspecialchars(getSetting('college_about', '')); ?></textarea>
                                                <div class="small-help">This will appear on the public website</div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <hr class="my-4">
                                    <h5><i class="fas fa-share-alt me-2"></i>College Social Media</h5>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="college_facebook" class="form-label"><i class="fab fa-facebook text-primary me-2"></i>Facebook Page</label>
                                                <input type="url" class="form-control" id="college_facebook" name="college_facebook" 
                                                       value="<?php echo htmlspecialchars(getSetting('college_facebook', '')); ?>" placeholder="https://facebook.com/...">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="college_instagram" class="form-label"><i class="fab fa-instagram text-danger me-2"></i>Instagram</label>
                                                <input type="url" class="form-control" id="college_instagram" name="college_instagram" 
                                                       value="<?php echo htmlspecialchars(getSetting('college_instagram', '')); ?>" placeholder="https://instagram.com/...">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label for="college_youtube" class="form-label"><i class="fab fa-youtube text-danger me-2"></i>YouTube Channel</label>
                                                <input type="url" class="form-control" id="college_youtube" name="college_youtube" 
                                                       value="<?php echo htmlspecialchars(getSetting('college_youtube', '')); ?>" placeholder="https://youtube.com/...">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Submit Button inside form -->
                        <div class="text-end mt-4 mb-3">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-save me-2"></i>Save All Settings
                            </button>
                        </div>
                    </form>

<script>
$(document).ready(function() {
    console.log('DOM ready, initializing logo upload functionality...');
            
            // Logo upload functionality
            $('#logoUploadArea').on('click', function(e) {
                console.log('Upload area clicked');
                e.preventDefault();
                $('#hospital_logo').click();
            });
            
            // Also handle click on any element within the upload area
            $('#logoUploadArea').on('click', '*', function(e) {
                e.stopPropagation();
                console.log('Child element clicked, triggering file input');
                $('#hospital_logo').click();
            });
            
            $('#hospital_logo').on('change', function() {
                console.log('File input changed');
                const file = this.files[0];
                if (file) {
                    console.log('File selected:', file.name, 'Size:', file.size);
                    
                    // Validate file size (2MB max)
                    if (file.size > 2 * 1024 * 1024) {
                        alert('File size must be less than 2MB');
                        this.value = '';
                        return;
                    }
                    
                    // Validate file type
                    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/svg+xml'];
                    if (!allowedTypes.includes(file.type)) {
                        alert('Please select a valid image file (JPG, PNG, GIF, SVG)');
                        this.value = '';
                        return;
                    }
                    
                    // Show preview
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        console.log('File loaded for preview');
                        const preview = `
                            <div class="mb-2">
                                <img src="${e.target.result}" alt="Logo Preview" class="logo-preview">
                            </div>
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <p class="mb-0 text-success"><strong>Logo selected:</strong> ${file.name}</p>
                            <small class="text-muted">Click to change or drag and drop a new file</small>
                        `;
                        $('#logoUploadArea').html(preview);
                    };
                    reader.readAsDataURL(file);
                } else {
                    console.log('No file selected');
                }
            });
            
            // Drag and drop functionality
            $('#logoUploadArea').on('dragover', function(e) {
                e.preventDefault();
                $(this).addClass('dragover');
                console.log('Drag over');
            });
            
            $('#logoUploadArea').on('dragleave', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
                console.log('Drag leave');
            });
            
            $('#logoUploadArea').on('drop', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
                console.log('File dropped');
                
                const files = e.originalEvent.dataTransfer.files;
                if (files.length > 0) {
                    const file = files[0];
                    console.log('Dropped file:', file.name, 'Type:', file.type);
                    if (file.type.startsWith('image/')) {
                        $('#hospital_logo')[0].files = files;
                        $('#hospital_logo').trigger('change');
                    } else {
                        alert('Please select an image file');
                    }
                }
            });
            
            // Sync fallback input with main upload area
            $('#logoFallback').on('change', function() {
                const file = this.files[0];
                if (file) {
                    console.log('Fallback file selected:', file.name);
                    // Copy the file to the main input
                    $('#hospital_logo')[0].files = this.files;
                    $('#hospital_logo').trigger('change');
                }
            });
            
            // Debug: Check if jQuery and elements are properly loaded
            console.log('Upload area element found:', $('#logoUploadArea').length > 0);
            
            // Theme color preview functionality
            function updateThemePreview() {
                const primaryColor = $('#primary_color').val();
                const secondaryColor = $('#secondary_color').val();
                const accentColor = $('#accent_color').val();
                const textColor = $('#text_color').val();
                const backgroundColor = $('#background_color').val();
                const linkColor = $('#link_color').val();
                
                // Update preview elements
                $('#preview-primary').css({
                    'background-color': primaryColor,
                    'border-color': primaryColor
                });
                
                $('#preview-secondary').css({
                    'background-color': secondaryColor,
                    'border-color': secondaryColor
                });
                
                $('#preview-accent').css('background-color', accentColor);
                $('#preview-link').css('color', linkColor);
                $('#preview-text').css('color', textColor);
                $('#preview-body').css('background-color', backgroundColor);
                
                // Update progress bar
                $('.progress-bar').css('background-color', primaryColor);
            }
            
            // Sync color picker with text input
            function syncColorInputs() {
                const colorIds = ['primary_color', 'secondary_color', 'accent_color', 'text_color', 
                                  'background_color', 'header_bg_color', 'footer_bg_color', 'link_color', 'border_color'];
                
                colorIds.forEach(function(id) {
                    // Color picker to text
                    $('#' + id).on('input change', function() {
                        $('#' + id + '_text').val($(this).val());
                        updateThemePreview();
                    });
                    
                    // Text to color picker - improved handling
                    $('#' + id + '_text').on('input change blur', function() {
                        let val = $(this).val().trim();
                        // Add # if missing
                        if (val && !val.startsWith('#')) {
                            val = '#' + val;
                            $(this).val(val);
                        }
                        // Validate and sync
                        if (/^#[0-9A-Fa-f]{6}$/i.test(val)) {
                            $('#' + id).val(val);
                            updateThemePreview();
                        }
                    });
                });
            }
            
            // Sync all text inputs to color pickers before form submit
            $('#settingsForm').on('submit', function() {
                const colorIds = ['primary_color', 'secondary_color', 'accent_color', 'text_color', 
                                  'background_color', 'header_bg_color', 'footer_bg_color', 'link_color', 'border_color'];
                colorIds.forEach(function(id) {
                    let val = $('#' + id + '_text').val().trim();
                    if (val && !val.startsWith('#')) {
                        val = '#' + val;
                    }
                    if (/^#[0-9A-Fa-f]{6}$/i.test(val)) {
                        $('#' + id).val(val);
                    }
                });
                console.log('Form submitting with primary_color:', $('#primary_color').val());
            });
            
            // Bind color input change events
            syncColorInputs();
            
            // Reset to defaults function
            window.resetToDefaults = function() {
                if (confirm('Are you sure you want to reset theme colors to defaults?')) {
                    const defaults = {
                        'primary_color': '#0f477c',
                        'secondary_color': '#ca2027',
                        'accent_color': '#1d9315',
                        'text_color': '#333333',
                        'background_color': '#ffffff',
                        'header_bg_color': '#ffffff',
                        'footer_bg_color': '#1a1a2e',
                        'link_color': '#0f477c',
                        'border_color': '#dee2e6'
                    };
                    
                    Object.keys(defaults).forEach(function(key) {
                        $('#' + key).val(defaults[key]);
                        $('#' + key + '_text').val(defaults[key]);
                    });
                    
                    updateThemePreview();
                }
            };
            
            // Favicon upload - show preview when file selected
            $('#hospital_favicon').on('change', function() {
                const file = this.files[0];
                if (file) {
                    // Validate file size (500KB max for favicon)
                    if (file.size > 500 * 1024) {
                        alert('Favicon file size must be less than 500KB');
                        this.value = '';
                        $('#faviconPreview').html('');
                        return;
                    }
                    
                    // Show preview
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = `
                            <div class="d-flex align-items-center">
                                <img src="${e.target.result}" alt="Favicon Preview" class="border p-1" style="width: 32px; height: 32px; object-fit: contain;">
                                <i class="fas fa-check-circle text-success ms-2"></i>
                                <span class="ms-2 small text-success">${file.name}</span>
                            </div>
                        `;
                        $('#faviconPreview').html(preview);
                    };
                    reader.readAsDataURL(file);
                } else {
                    $('#faviconPreview').html('');
                }
            });
            
            // White Logo upload - show preview when file selected
            $('#hospital_logo_white').on('change', function() {
                const file = this.files[0];
                if (file) {
                    // Validate file size (2MB max)
                    if (file.size > 2 * 1024 * 1024) {
                        alert('White logo file size must be less than 2MB');
                        this.value = '';
                        $('#whiteLogoPreview').hide().html('');
                        return;
                    }
                    
                    // Show preview on dark background
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = `
                            <div class="d-flex align-items-center">
                                <img src="${e.target.result}" alt="White Logo Preview" style="max-height: 50px; max-width: 150px;">
                                <div class="ms-2">
                                    <i class="fas fa-check-circle text-success"></i>
                                    <span class="small text-light ms-1">${file.name}</span>
                                </div>
                            </div>
                        `;
                        $('#whiteLogoPreview').html(preview).show();
                    };
                    reader.readAsDataURL(file);
                } else {
                    $('#whiteLogoPreview').hide().html('');
                }
            });
            
            // Initialize theme preview on page load
            updateThemePreview();
            console.log('File input element found:', $('#hospital_logo').length > 0);
            
            // College Logo upload - show preview when file selected
            $('#college_logo').on('change', function() {
                const file = this.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        alert('College logo file size must be less than 2MB');
                        this.value = '';
                        $('#collegeLogoPreview').html('');
                        return;
                    }
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = `
                            <div class="d-flex align-items-center">
                                <img src="${e.target.result}" alt="College Logo Preview" class="border p-1" style="max-height: 60px;">
                                <i class="fas fa-check-circle text-success ms-2"></i>
                                <span class="ms-2 small text-success">${file.name}</span>
                            </div>
                        `;
                        $('#collegeLogoPreview').html(preview);
                    };
                    reader.readAsDataURL(file);
                } else {
                    $('#collegeLogoPreview').html('');
                }
            });
            
            // College White Logo upload - show preview when file selected
            $('#college_logo_white').on('change', function() {
                const file = this.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        alert('College white logo file size must be less than 2MB');
                        this.value = '';
                        $('#collegeLogoWhitePreview').html('');
                        return;
                    }
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = `
                            <div class="d-flex align-items-center p-2 rounded" style="background: #333;">
                                <img src="${e.target.result}" alt="College White Logo Preview" style="max-height: 50px;">
                                <i class="fas fa-check-circle text-success ms-2"></i>
                                <span class="ms-2 small text-light">${file.name}</span>
                            </div>
                        `;
                        $('#collegeLogoWhitePreview').html(preview);
                    };
                    reader.readAsDataURL(file);
                } else {
                    $('#collegeLogoWhitePreview').html('');
                }
            });
            
            // College Favicon upload - show preview when file selected
            $('#college_favicon').on('change', function() {
                const file = this.files[0];
                if (file) {
                    if (file.size > 500 * 1024) {
                        alert('College favicon file size must be less than 500KB');
                        this.value = '';
                        $('#collegeFaviconPreview').html('');
                        return;
                    }
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const preview = `
                            <div class="d-flex align-items-center">
                                <img src="${e.target.result}" alt="College Favicon Preview" class="border p-1" style="width: 32px; height: 32px; object-fit: contain;">
                                <i class="fas fa-check-circle text-success ms-2"></i>
                                <span class="ms-2 small text-success">${file.name}</span>
                            </div>
                        `;
                        $('#collegeFaviconPreview').html(preview);
                    };
                    reader.readAsDataURL(file);
                } else {
                    $('#collegeFaviconPreview').html('');
                }
            });
        });
</script>