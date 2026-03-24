<?php
session_start();
require_once '../config/config.php';

// Add asset() function for this standalone page
if (!function_exists('asset')) {
    function asset($path = '') {
        return assets($path);
    }
}

// If already logged in, redirect
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    header('Location: ' . url('admin/dashboard.php'));
    exit;
}

$error = '';
$success = '';

// Check for logout message
if (isset($_GET['logged_out']) && $_GET['logged_out'] == '1') {
    $success = 'You have been successfully logged out.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $pdo = getDatabaseConnection();
            
            // First, get user basic info
            $stmt = $pdo->prepare("
                SELECT u.*, d.name as department_name
                FROM users u
                LEFT JOIN departments d ON u.department_id = d.id
                WHERE u.username = ? AND u.is_active = 1
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Check if user is also a patient
                $patientStmt = $pdo->prepare("
                    SELECT p.id as patient_db_id, p.patient_id as patient_code, 
                           p.full_name as patient_name, p.phone as patient_phone,
                           p.first_name, p.last_name
                    FROM patients p
                    WHERE p.email = ? OR p.phone = ?
                ");
                $patientStmt->execute([$user['email'], $user['username']]);
                $patientRecord = $patientStmt->fetch(PDO::FETCH_ASSOC);
                
                // If user has both staff and patient roles
                if ($patientRecord) {
                    // Store user data in temporary session for portal selection
                    $_SESSION['dual_role_user'] = array_merge($user, $patientRecord);
                    header('Location: select-portal.php');
                    exit;
                }
                
                // Get user roles separately
                $roleStmt = $pdo->prepare("
                    SELECT r.id, r.display_name
                    FROM roles r
                    JOIN user_roles ur ON r.id = ur.role_id
                    WHERE ur.user_id = ?
                ");
                $roleStmt->execute([$user['id']]);
                $roles = $roleStmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get user permissions based on direct role_id relationship
                $permStmt = $pdo->prepare("
                    SELECT p.name
                    FROM users u
                    JOIN roles r ON u.role_id = r.id
                    JOIN role_permissions rp ON r.id = rp.role_id
                    JOIN permissions p ON rp.permission_id = p.id
                    WHERE u.id = ?
                ");
                $permStmt->execute([$user['id']]);
                $permissions = $permStmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Set session variables
                $_SESSION['logged_in'] = true;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['position'] = $user['position'];
                $_SESSION['department_name'] = $user['department_name'] ?? 'N/A';
                $_SESSION['role_ids'] = array_column($roles, 'id');
                $_SESSION['role_names'] = implode(', ', array_column($roles, 'display_name'));
                $_SESSION['user_permissions'] = $permissions;
                $_SESSION['login_time'] = time();
                
                // Update last login time
                $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $updateStmt->execute([$user['id']]);
                
                // Redirect to admin dashboard
                header('Location: ' . url('admin/dashboard.php'));
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (Exception $e) {
            $error = 'Login system error. Please try again.';
            error_log("Login error: " . $e->getMessage());
        }
    }
}

// Get system settings for branding
$pdo = getDatabaseConnection();
$stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name', 'hospital_logo', 'accent_color')");
$settings = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$hospital_name = $settings['hospital_name'] ?? 'Hospital';
$hospital_logo = $settings['hospital_logo'] ?? '';
$accent_color = $settings['accent_color'] ?? '#1572E8';
$logo_url = $hospital_logo ? '../' . $hospital_logo : asset('img/logo.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/jpeg" />
    
    <!-- System CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --accent-color: <?php echo $accent_color; ?>;
            --accent-dark: <?php echo $accent_color; ?>dd;
            --mymediq-blue: #1572E8;
            --mymediq-dark: #0d47a1;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Public Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #e8f0fe 0%, #f0f4f8 50%, #e3edf7 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        
        /* Page Background Elements */
        .page-bg {
            position: fixed;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }
        
        /* Gradient Mesh Background */
        .bg-mesh {
            position: absolute;
            inset: 0;
            background: 
                radial-gradient(ellipse at 0% 0%, rgba(21, 114, 232, 0.12) 0%, transparent 50%),
                radial-gradient(ellipse at 100% 0%, rgba(99, 102, 241, 0.08) 0%, transparent 50%),
                radial-gradient(ellipse at 100% 100%, rgba(21, 114, 232, 0.1) 0%, transparent 50%),
                radial-gradient(ellipse at 0% 100%, rgba(14, 165, 233, 0.08) 0%, transparent 50%);
        }
        
        /* Grid Pattern */
        .bg-grid {
            position: absolute;
            inset: 0;
            background-image: 
                linear-gradient(rgba(21, 114, 232, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(21, 114, 232, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
        }
        
        /* Floating Blob Shapes */
        .bg-blob {
            position: absolute;
            filter: blur(60px);
            opacity: 0.6;
        }
        
        .bg-blob-1 {
            width: 500px;
            height: 500px;
            background: linear-gradient(135deg, rgba(21, 114, 232, 0.15) 0%, rgba(99, 102, 241, 0.1) 100%);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            top: -150px;
            left: -150px;
            animation: blobMorph 20s ease-in-out infinite, bgDrift 25s ease-in-out infinite;
        }
        
        .bg-blob-2 {
            width: 400px;
            height: 400px;
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.12) 0%, rgba(21, 114, 232, 0.08) 100%);
            border-radius: 70% 30% 30% 70% / 70% 70% 30% 30%;
            bottom: -100px;
            right: -100px;
            animation: blobMorph 18s ease-in-out infinite reverse, bgDrift 22s ease-in-out infinite reverse;
        }
        
        .bg-blob-3 {
            width: 300px;
            height: 300px;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(21, 114, 232, 0.05) 100%);
            border-radius: 50% 50% 30% 70% / 40% 60% 40% 60%;
            top: 40%;
            right: 5%;
            animation: blobMorph 15s ease-in-out infinite 2s, bgDrift 20s ease-in-out infinite 2s;
        }
        
        /* Geometric Shapes */
        .bg-shape {
            position: absolute;
            opacity: 0.15;
        }
        
        .bg-hexagon {
            width: 80px;
            height: 46px;
            background: var(--mymediq-blue);
            position: absolute;
            clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
        }
        
        .bg-hexagon-1 { top: 10%; left: 5%; animation: bgFloat 12s ease-in-out infinite, bgRotate 30s linear infinite; }
        .bg-hexagon-2 { top: 70%; left: 8%; animation: bgFloat 15s ease-in-out infinite 1s, bgRotate 25s linear infinite reverse; }
        .bg-hexagon-3 { top: 15%; right: 8%; animation: bgFloat 10s ease-in-out infinite 2s, bgRotate 35s linear infinite; }
        .bg-hexagon-4 { bottom: 20%; right: 5%; animation: bgFloat 14s ease-in-out infinite 0.5s, bgRotate 28s linear infinite reverse; }
        
        .bg-ring {
            position: absolute;
            border: 3px solid rgba(21, 114, 232, 0.1);
            border-radius: 50%;
        }
        
        .bg-ring-1 { width: 150px; height: 150px; top: 20%; left: 15%; animation: bgPulse 8s ease-in-out infinite, bgFloat 20s ease-in-out infinite; }
        .bg-ring-2 { width: 100px; height: 100px; bottom: 30%; left: 25%; animation: bgPulse 6s ease-in-out infinite 1s, bgFloat 18s ease-in-out infinite 1s; }
        .bg-ring-3 { width: 120px; height: 120px; top: 35%; right: 15%; animation: bgPulse 7s ease-in-out infinite 2s, bgFloat 22s ease-in-out infinite 2s; }
        .bg-ring-4 { width: 80px; height: 80px; bottom: 15%; right: 25%; animation: bgPulse 5s ease-in-out infinite 0.5s, bgFloat 15s ease-in-out infinite 0.5s; }
        
        /* Medical Crosses */
        .bg-cross {
            position: absolute;
            width: 40px;
            height: 40px;
            opacity: 0.12;
        }
        
        .bg-cross::before,
        .bg-cross::after {
            content: '';
            position: absolute;
            background: var(--mymediq-blue);
            border-radius: 3px;
        }
        
        .bg-cross::before {
            width: 100%;
            height: 10px;
            top: 50%;
            transform: translateY(-50%);
        }
        
        .bg-cross::after {
            width: 10px;
            height: 100%;
            left: 50%;
            transform: translateX(-50%);
        }
        
        .bg-cross-1 { top: 8%; left: 30%; animation: bgFloat 10s ease-in-out infinite, bgRotate 40s linear infinite; }
        .bg-cross-2 { top: 50%; left: 2%; animation: bgFloat 14s ease-in-out infinite 1s, bgRotate 35s linear infinite reverse; }
        .bg-cross-3 { bottom: 10%; left: 40%; animation: bgFloat 12s ease-in-out infinite 2s, bgRotate 45s linear infinite; }
        .bg-cross-4 { top: 25%; right: 3%; animation: bgFloat 16s ease-in-out infinite 0.5s, bgRotate 38s linear infinite reverse; }
        .bg-cross-5 { bottom: 35%; right: 12%; animation: bgFloat 11s ease-in-out infinite 1.5s, bgRotate 42s linear infinite; }
        
        /* Floating Dots */
        .bg-dots-group {
            position: absolute;
        }
        
        .bg-dot {
            position: absolute;
            background: var(--mymediq-blue);
            border-radius: 50%;
            opacity: 0.15;
        }
        
        .bg-dots-1 { top: 15%; left: 45%; }
        .bg-dots-1 .bg-dot:nth-child(1) { width: 6px; height: 6px; top: 0; left: 0; animation: bgFloat 6s ease-in-out infinite; }
        .bg-dots-1 .bg-dot:nth-child(2) { width: 4px; height: 4px; top: 15px; left: 20px; animation: bgFloat 8s ease-in-out infinite 0.5s; }
        .bg-dots-1 .bg-dot:nth-child(3) { width: 8px; height: 8px; top: -10px; left: 35px; animation: bgFloat 7s ease-in-out infinite 1s; }
        
        .bg-dots-2 { bottom: 25%; left: 50%; }
        .bg-dots-2 .bg-dot:nth-child(1) { width: 5px; height: 5px; top: 0; left: 0; animation: bgFloat 7s ease-in-out infinite; }
        .bg-dots-2 .bg-dot:nth-child(2) { width: 7px; height: 7px; top: 20px; left: -15px; animation: bgFloat 9s ease-in-out infinite 0.5s; }
        .bg-dots-2 .bg-dot:nth-child(3) { width: 4px; height: 4px; top: 10px; left: 25px; animation: bgFloat 6s ease-in-out infinite 1s; }
        
        /* Wavy Lines */
        .bg-wave {
            position: absolute;
            width: 200px;
            height: 50px;
            opacity: 0.08;
        }
        
        .bg-wave svg {
            width: 100%;
            height: 100%;
        }
        
        .bg-wave-1 { top: 5%; right: 20%; animation: bgFloat 15s ease-in-out infinite; }
        .bg-wave-2 { bottom: 8%; left: 10%; animation: bgFloat 18s ease-in-out infinite 2s; transform: rotate(180deg); }
        
        @keyframes bgFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-25px); }
        }
        
        @keyframes bgDrift {
            0%, 100% { transform: translate(0, 0); }
            25% { transform: translate(30px, -20px); }
            50% { transform: translate(-20px, 30px); }
            75% { transform: translate(-30px, -10px); }
        }
        
        @keyframes bgRotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes bgPulse {
            0%, 100% { transform: scale(1); opacity: 0.1; }
            50% { transform: scale(1.1); opacity: 0.2; }
        }
        
        @keyframes blobMorph {
            0%, 100% { border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%; }
            25% { border-radius: 58% 42% 75% 25% / 76% 46% 54% 24%; }
            50% { border-radius: 50% 50% 33% 67% / 55% 27% 73% 45%; }
            75% { border-radius: 33% 67% 58% 42% / 63% 68% 32% 37%; }
        }
        
        .login-container {
            display: flex;
            width: 100%;
            max-width: 1100px;
            min-height: 620px;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 80px rgba(0,0,0,0.15);
            position: relative;
            z-index: 1;
        }
        
        /* ============================================
           LEFT SIDE - MyMediQ App Branding
           ============================================ */
        .app-side {
            flex: 1;
            background: linear-gradient(135deg, var(--mymediq-blue) 0%, var(--mymediq-dark) 100%);
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 50px 40px;
            position: relative;
            overflow: hidden;
        }
        
        .app-content {
            position: relative;
            z-index: 10;
            text-align: center;
        }
        
        .mymediq-logo {
            max-height: 70px;
            margin-bottom: 25px;
            filter: drop-shadow(0 4px 15px rgba(0,0,0,0.2));
        }
        
        .app-side h2 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }
        
        .app-side .tagline {
            opacity: 0.85;
            font-size: 16px;
            margin-bottom: 40px;
            font-weight: 400;
        }
        
        .features-list {
            width: 100%;
            max-width: 340px;
            margin-top: 20px;
        }
        
        .feature-item {
            display: flex;
            align-items: flex-start;
            padding: 16px;
            background: rgba(255,255,255,0.08);
            border-radius: 14px;
            margin-bottom: 14px;
            transition: all 0.3s ease;
        }
        
        .feature-item:hover {
            background: rgba(255,255,255,0.14);
            transform: translateX(5px);
        }
        
        .feature-icon {
            width: 44px;
            height: 44px;
            min-width: 44px;
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 14px;
            font-size: 18px;
        }
        
        .feature-text h4 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 4px;
            text-align: left;
        }
        
        .feature-text p {
            font-size: 12px;
            opacity: 0.75;
            line-height: 1.4;
            margin: 0;
            text-align: left;
        }
        
        .version-badge {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0,0,0,0.2);
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 12px;
            opacity: 0.9;
        }
        
        /* Animated Background Elements */
        .animated-bg {
            position: absolute;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
        }
        
        .circle {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.06);
        }
        
        .circle-1 {
            width: 350px;
            height: 350px;
            top: -120px;
            right: -100px;
            animation: float 8s ease-in-out infinite;
        }
        
        .circle-2 {
            width: 250px;
            height: 250px;
            bottom: -80px;
            left: -80px;
            animation: float 6s ease-in-out infinite reverse;
        }
        
        .circle-3 {
            width: 150px;
            height: 150px;
            top: 40%;
            right: -40px;
            animation: float 10s ease-in-out infinite;
        }
        
        .floating-icon {
            position: absolute;
            width: 48px;
            height: 48px;
            background: rgba(255,255,255,0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: rgba(255,255,255,0.6);
        }
        
        .fi-1 { top: 10%; left: 8%; animation: floatIcon 5s ease-in-out infinite; }
        .fi-2 { top: 18%; right: 10%; animation: floatIcon 7s ease-in-out infinite 1s; }
        .fi-3 { bottom: 25%; left: 12%; animation: floatIcon 6s ease-in-out infinite 0.5s; }
        .fi-4 { bottom: 10%; right: 8%; animation: floatIcon 8s ease-in-out infinite 2s; }
        .fi-5 { top: 50%; left: 3%; animation: floatIcon 9s ease-in-out infinite 1.5s; }
        
        .pulse-ring {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 200px;
            height: 200px;
            border: 2px solid rgba(255,255,255,0.15);
            border-radius: 50%;
            animation: pulse 3s ease-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(3deg); }
        }
        
        @keyframes floatIcon {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-15px) scale(1.05); }
        }
        
        @keyframes pulse {
            0% { transform: translate(-50%, -50%) scale(0.8); opacity: 1; }
            100% { transform: translate(-50%, -50%) scale(2); opacity: 0; }
        }
        
        /* ============================================
           RIGHT SIDE - Login Form with Hospital Branding
           ============================================ */
        .form-side {
            flex: 1;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 50%, #f1f5f9 100%);
            padding: 50px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        /* Background pattern */
        .form-side::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(21, 114, 232, 0.08) 0%, transparent 50%);
            pointer-events: none;
        }
        
        .form-side::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -30%;
            width: 80%;
            height: 80%;
            background: radial-gradient(circle, rgba(21, 114, 232, 0.06) 0%, transparent 50%);
            pointer-events: none;
        }
        
        /* Dot pattern overlay */
        .form-side .bg-pattern {
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(21, 114, 232, 0.03) 1px, transparent 1px);
            background-size: 20px 20px;
            pointer-events: none;
        }
        
        .form-content {
            position: relative;
            z-index: 5;
        }
        
        /* Hospital Branding Header */
        .hospital-header {
            text-align: center;
            margin-bottom: 35px;
        }
        
        .hospital-logo {
            max-height: 80px;
            margin-bottom: 15px;
            border-radius: 12px;
        }
        
        .hospital-header h3 {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 5px;
        }
        
        .hospital-header .subtitle {
            color: #6c757d;
            font-size: 14px;
        }
        
        /* Login Form */
        .login-form-title {
            font-size: 20px;
            font-weight: 600;
            color: #1a1a2e;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .login-form-title i {
            color: var(--accent-color);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #444;
            margin-bottom: 8px;
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
            font-size: 16px;
            transition: color 0.3s;
        }
        
        .input-wrapper:focus-within i {
            color: var(--accent-color);
        }
        
        .form-control {
            width: 100%;
            padding: 14px 15px 14px 48px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            outline: none;
            background: white;
        }
        
        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 4px rgba(21, 114, 232, 0.1);
        }
        
        .form-control::placeholder {
            color: #adb5bd;
        }
        
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .form-check {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-check-input {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--accent-color);
        }
        
        .form-check-label {
            font-size: 14px;
            color: #666;
            cursor: pointer;
        }
        
        .forgot-link {
            font-size: 14px;
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .forgot-link:hover {
            text-decoration: underline;
        }
        
        .btn-login {
            width: 100%;
            padding: 15px;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-login:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(21, 114, 232, 0.35);
        }
        
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        
        .public-access {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #e9ecef;
            text-align: center;
        }
        
        .public-access p {
            font-size: 13px;
            color: #999;
            margin-bottom: 12px;
        }
        
        .btn-outline {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border: 2px solid #dee2e6;
            color: #666;
            background: transparent;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .btn-outline:hover {
            background: var(--accent-color);
            border-color: var(--accent-color);
            color: white;
        }
        
        .form-footer {
            margin-top: 25px;
            text-align: center;
            font-size: 12px;
            color: #aaa;
        }
        
        /* ============================================
           Responsive Design
           ============================================ */
        @media (max-width: 900px) {
            .login-container {
                flex-direction: column;
                max-width: 500px;
            }
            
            .app-side {
                padding: 40px 30px;
                min-height: auto;
            }
            
            .features-list {
                display: none;
            }
            
            .mymediq-logo {
                max-height: 50px;
            }
            
            .app-side .tagline {
                margin-bottom: 0;
            }
            
            .version-badge {
                display: none;
            }
            
            .form-side {
                padding: 35px 30px;
            }
            
            .hospital-logo {
                max-height: 60px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .login-container {
                border-radius: 16px;
            }
            
            .app-side {
                padding: 30px 20px;
            }
            
            .form-side {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Page Background Elements -->
    <div class="page-bg">
        <!-- Gradient Mesh -->
        <div class="bg-mesh"></div>
        
        <!-- Grid Pattern -->
        <div class="bg-grid"></div>
        
        <!-- Morphing Blobs -->
        <div class="bg-blob bg-blob-1"></div>
        <div class="bg-blob bg-blob-2"></div>
        <div class="bg-blob bg-blob-3"></div>
        
        <!-- Hexagons -->
        <div class="bg-hexagon bg-hexagon-1"></div>
        <div class="bg-hexagon bg-hexagon-2"></div>
        <div class="bg-hexagon bg-hexagon-3"></div>
        <div class="bg-hexagon bg-hexagon-4"></div>
        
        <!-- Rings -->
        <div class="bg-ring bg-ring-1"></div>
        <div class="bg-ring bg-ring-2"></div>
        <div class="bg-ring bg-ring-3"></div>
        <div class="bg-ring bg-ring-4"></div>
        
        <!-- Medical Crosses -->
        <div class="bg-cross bg-cross-1"></div>
        <div class="bg-cross bg-cross-2"></div>
        <div class="bg-cross bg-cross-3"></div>
        <div class="bg-cross bg-cross-4"></div>
        <div class="bg-cross bg-cross-5"></div>
        
        <!-- Dot Groups -->
        <div class="bg-dots-group bg-dots-1">
            <div class="bg-dot"></div>
            <div class="bg-dot"></div>
            <div class="bg-dot"></div>
        </div>
        <div class="bg-dots-group bg-dots-2">
            <div class="bg-dot"></div>
            <div class="bg-dot"></div>
            <div class="bg-dot"></div>
        </div>
        
        <!-- Wavy Lines -->
        <div class="bg-wave bg-wave-1">
            <svg viewBox="0 0 200 50" fill="none">
                <path d="M0 25C20 25 20 10 40 10C60 10 60 40 80 40C100 40 100 10 120 10C140 10 140 40 160 40C180 40 180 25 200 25" stroke="#1572E8" stroke-width="3" fill="none"/>
            </svg>
        </div>
        <div class="bg-wave bg-wave-2">
            <svg viewBox="0 0 200 50" fill="none">
                <path d="M0 25C20 25 20 10 40 10C60 10 60 40 80 40C100 40 100 10 120 10C140 10 140 40 160 40C180 40 180 25 200 25" stroke="#1572E8" stroke-width="3" fill="none"/>
            </svg>
        </div>
    </div>
    
    <div class="login-container">
        <!-- LEFT SIDE - MyMediQ App Branding -->
        <div class="app-side">
            <div class="animated-bg">
                <div class="circle circle-1"></div>
                <div class="circle circle-2"></div>
                <div class="circle circle-3"></div>
                <div class="floating-icon fi-1"><i class="fas fa-heartbeat"></i></div>
                <div class="floating-icon fi-2"><i class="fas fa-stethoscope"></i></div>
                <div class="floating-icon fi-3"><i class="fas fa-pills"></i></div>
                <div class="floating-icon fi-4"><i class="fas fa-hospital"></i></div>
                <div class="floating-icon fi-5"><i class="fas fa-user-md"></i></div>
                <div class="pulse-ring"></div>
            </div>
            
            <div class="app-content">
                <img src="<?php echo asset('img/mymediq/mymediqwhite.png'); ?>" alt="MyMediQ" class="mymediq-logo">
                <p class="tagline">Hospital Management Information System</p>
                
                <div class="features-list">
                    <div class="feature-item">
                        <div class="feature-icon"><i class="fas fa-hospital-alt"></i></div>
                        <div class="feature-text">
                            <h4>Comprehensive HMIS</h4>
                            <p>End-to-end hospital management covering all departments</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><i class="fas fa-chart-pie"></i></div>
                        <div class="feature-text">
                            <h4>Analytics & Insights</h4>
                            <p>Real-time dashboards with actionable business intelligence</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><i class="fas fa-robot"></i></div>
                        <div class="feature-text">
                            <h4>AI-Powered Automation</h4>
                            <p>Smart workflows and intelligent decision support</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                        <div class="feature-text">
                            <h4>Enterprise Security</h4>
                            <p>Role-based access with complete audit trails</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="version-badge">
                <i class="fas fa-code-branch me-1"></i> Version 2.0
            </div>
        </div>
        
        <!-- RIGHT SIDE - Login Form with Hospital Branding -->
        <div class="form-side">
            <div class="bg-pattern"></div>
            <div class="form-content">
                <!-- Hospital Header -->
                <div class="hospital-header">
                    <img src="<?php echo $logo_url; ?>" alt="<?php echo htmlspecialchars($hospital_name); ?>" class="hospital-logo">
                </div>
                
                <div class="login-form-title">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign in to your account
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Username</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" name="username" class="form-control" placeholder="Enter your username" required autofocus>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                        </div>
                    </div>
                    
                    <div class="form-options">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="remember">
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>
                        <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
                    </div>
                    
                    <button type="submit" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>
                
                <div class="public-access">
                    <p>Public Access</p>
                    <a href="../queue-management/service-selection.php" class="btn-outline" target="_blank">
                        <i class="fas fa-tv"></i>Queue Display Screen
                    </a>
                </div>
                
                <div class="form-footer">
                    © <?php echo date('Y'); ?> <?php echo htmlspecialchars($hospital_name); ?>. All rights reserved.
                </div>
            </div>
        </div>
    </div>

    <!-- System JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script>
        $(document).ready(function() {
            $('input[name="username"]').focus();
        });
    </script>
</body>
</html>
