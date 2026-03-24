<?php
/**
 * Login Page Design Showcase
 * Multiple login page designs using hospital logo and system components
 */

$pageTitle = "Login Page Designs";
$hideSidebar = true;
$hideNavbar = true;

// Get system settings
require_once '../config/config.php';
$pdo = getDatabaseConnection();

// Get hospital info
$stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name', 'hospital_logo', 'accent_color')");
$settings = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$hospital_name = $settings['hospital_name'] ?? 'MyMediQ Hospital';
$hospital_logo = $settings['hospital_logo'] ?? '';
$accent_color = $settings['accent_color'] ?? '#1572E8';

$logo_url = $hospital_logo ? '../' . $hospital_logo : '../assets/img/logo.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --accent-color: <?php echo $accent_color; ?>;
            --accent-dark: <?php echo $accent_color; ?>dd;
        }
        body {
            background: #f5f7fa;
        }
        .design-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
        }
        .design-label {
            position: absolute;
            top: 20px;
            left: 20px;
            background: var(--accent-color);
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-weight: 600;
            z-index: 10;
        }
        .nav-buttons {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            display: flex;
            gap: 10px;
        }
        .nav-buttons a {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--accent-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transition: transform 0.3s;
        }
        .nav-buttons a:hover {
            transform: scale(1.1);
            color: white;
        }
        
        /* Design 1 - Clean Centered */
        .design1 {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .design1 .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 50px 40px;
            width: 100%;
            max-width: 420px;
        }
        .design1 .logo-img {
            max-height: 80px;
            margin-bottom: 20px;
        }
        
        /* Design 2 - Split Screen */
        .design2 {
            background: #f0f4f8;
            padding: 0;
        }
        .design2 .split-container {
            display: flex;
            width: 100%;
            max-width: 1200px;
            min-height: 650px;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 80px rgba(0,0,0,0.15);
        }
        .design2 .brand-side {
            flex: 1;
            background: linear-gradient(135deg, var(--accent-color) 0%, #0d47a1 100%);
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }
        .design2 .brand-content {
            position: relative;
            z-index: 10;
        }
        .design2 .brand-side .logo-img {
            max-height: 100px;
            margin-bottom: 20px;
            filter: drop-shadow(0 4px 20px rgba(0,0,0,0.3));
        }
        .design2 .brand-side .hospital-logo {
            background: white;
            padding: 15px;
            border-radius: 20px;
        }
        .design2 .form-side {
            flex: 1;
            padding: 60px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: white;
        }
        .design2 .features-list {
            margin-top: 30px;
        }
        .design2 .feature-icon {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }
        .design2 .app-branding {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(0,0,0,0.2);
            padding: 12px 20px;
            border-radius: 30px;
            font-size: 14px;
            position: relative;
            z-index: 10;
        }
        .design2 .app-branding .app-logo {
            width: 24px;
            height: 24px;
        }
        
        /* Animated Background Elements */
        .animated-bg {
            position: absolute;
            inset: 0;
            overflow: hidden;
        }
        .animated-bg .circle {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
        }
        .circle-1 {
            width: 300px;
            height: 300px;
            top: -100px;
            right: -100px;
            animation: float 8s ease-in-out infinite;
        }
        .circle-2 {
            width: 200px;
            height: 200px;
            bottom: -50px;
            left: -50px;
            animation: float 6s ease-in-out infinite reverse;
        }
        .circle-3 {
            width: 150px;
            height: 150px;
            top: 50%;
            right: -30px;
            animation: float 10s ease-in-out infinite;
        }
        .circle-4 {
            width: 100px;
            height: 100px;
            top: 30%;
            left: 10%;
            animation: float 7s ease-in-out infinite reverse;
        }
        
        /* Floating Medical Icons */
        .floating-icon {
            position: absolute;
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: rgba(255,255,255,0.8);
            backdrop-filter: blur(5px);
        }
        .fi-1 {
            top: 15%;
            left: 10%;
            animation: floatIcon 5s ease-in-out infinite;
        }
        .fi-2 {
            top: 25%;
            right: 15%;
            animation: floatIcon 7s ease-in-out infinite 1s;
        }
        .fi-3 {
            bottom: 30%;
            left: 20%;
            animation: floatIcon 6s ease-in-out infinite 0.5s;
        }
        .fi-4 {
            bottom: 15%;
            right: 10%;
            animation: floatIcon 8s ease-in-out infinite 2s;
        }
        .fi-5 {
            top: 60%;
            left: 5%;
            animation: floatIcon 9s ease-in-out infinite 1.5s;
        }
        
        /* Pulse Ring Animation */
        .pulse-ring {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 200px;
            height: 200px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            animation: pulse 3s ease-out infinite;
        }
        .pulse-ring::before,
        .pulse-ring::after {
            content: '';
            position: absolute;
            inset: -20px;
            border: 2px solid rgba(255,255,255,0.2);
            border-radius: 50%;
            animation: pulse 3s ease-out infinite 1s;
        }
        .pulse-ring::after {
            inset: -40px;
            animation-delay: 2s;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(5deg); }
        }
        @keyframes floatIcon {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-15px) scale(1.1); }
        }
        @keyframes pulse {
            0% { transform: translate(-50%, -50%) scale(0.8); opacity: 1; }
            100% { transform: translate(-50%, -50%) scale(2); opacity: 0; }
        }
        
        /* Design 3 - Floating Card with Background */
        .design3 {
            background: url('https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?w=1920') center/cover;
            position: relative;
        }
        .design3::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,0.5);
        }
        .design3 .login-card {
            position: relative;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 50px 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 25px 80px rgba(0,0,0,0.4);
        }
        .design3 .logo-img {
            max-height: 70px;
            margin-bottom: 15px;
        }
        
        /* Design 4 - Minimalist */
        .design4 {
            background: #fafbfc;
        }
        .design4 .login-container {
            text-align: center;
            width: 100%;
            max-width: 380px;
        }
        .design4 .logo-img {
            max-height: 100px;
            margin-bottom: 40px;
        }
        .design4 .login-card {
            background: white;
            border: 1px solid #e1e4e8;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
        }
        .design4 .footer-links {
            background: white;
            border: 1px solid #e1e4e8;
            border-radius: 12px;
            padding: 15px;
        }
        
        /* Design 5 - Modern Gradient Side */
        .design5 {
            background: #0f0f23;
            padding: 0;
        }
        .design5 .login-wrapper {
            display: flex;
            width: 100%;
            max-width: 1000px;
            min-height: 550px;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 0 30px 100px rgba(0,0,0,0.5);
        }
        .design5 .gradient-side {
            flex: 1.2;
            background: linear-gradient(160deg, #0093E9 0%, #80D0C7 100%);
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: white;
        }
        .design5 .gradient-side .logo-img {
            max-height: 60px;
            filter: brightness(0) invert(1);
        }
        .design5 .form-side {
            flex: 1;
            background: white;
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        /* Design 6 - Full Background with Glass */
        .design6 {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
        }
        .design6 .glass-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 24px;
            padding: 50px 40px;
            width: 100%;
            max-width: 420px;
            color: white;
        }
        .design6 .logo-img {
            max-height: 80px;
            margin-bottom: 20px;
            filter: brightness(0) invert(1);
        }
        .design6 .form-control {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
        }
        .design6 .form-control::placeholder {
            color: rgba(255,255,255,0.6);
        }
        .design6 .form-control:focus {
            background: rgba(255,255,255,0.15);
            border-color: rgba(255,255,255,0.4);
            color: white;
            box-shadow: none;
        }
        
        /* Common Form Styles */
        .form-control {
            padding: 12px 15px;
            border-radius: 10px;
            border: 1px solid #e0e0e0;
        }
        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(21, 114, 232, 0.1);
        }
        .btn-login {
            background: var(--accent-color);
            border: none;
            padding: 14px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-login:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(21, 114, 232, 0.4);
        }
        .input-icon {
            position: relative;
        }
        .input-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
        }
        .input-icon .form-control {
            padding-left: 45px;
        }
        
        @media (max-width: 768px) {
            .design2 .split-container,
            .design5 .login-wrapper {
                flex-direction: column;
            }
            .design2 .brand-side,
            .design5 .gradient-side {
                padding: 30px;
                min-height: 200px;
            }
        }
    </style>
</head>
<body>

<!-- Navigation Buttons -->
<div class="nav-buttons">
    <a href="#design1" title="Design 1"><i class="fas fa-1"></i></a>
    <a href="#design2" title="Design 2"><i class="fas fa-2"></i></a>
    <a href="#design3" title="Design 3"><i class="fas fa-3"></i></a>
    <a href="#design4" title="Design 4"><i class="fas fa-4"></i></a>
    <a href="#design5" title="Design 5"><i class="fas fa-5"></i></a>
    <a href="#design6" title="Design 6"><i class="fas fa-6"></i></a>
</div>

<!-- Design 1: Clean Centered -->
<section id="design1" class="design-section design1">
    <span class="design-label">Design 1 - Clean Centered</span>
    <div class="login-card text-center">
        <img src="<?php echo $logo_url; ?>" alt="Logo" class="logo-img">
        <h4 class="mb-1"><?php echo htmlspecialchars($hospital_name); ?></h4>
        <p class="text-muted mb-4">Hospital Management System</p>
        
        <form>
            <div class="mb-3 input-icon text-start">
                <i class="fas fa-user"></i>
                <input type="text" class="form-control" placeholder="Username">
            </div>
            <div class="mb-3 input-icon text-start">
                <i class="fas fa-lock"></i>
                <input type="password" class="form-control" placeholder="Password">
            </div>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="remember1">
                    <label class="form-check-label" for="remember1">Remember me</label>
                </div>
                <a href="#" class="text-decoration-none" style="color: var(--accent-color);">Forgot password?</a>
            </div>
            <button type="submit" class="btn btn-login btn-primary w-100 text-white">Sign In</button>
        </form>
    </div>
</section>

<!-- Design 2: Split Screen -->
<section id="design2" class="design-section design2">
    <span class="design-label">Design 2 - Split Screen</span>
    <div class="split-container">
        <div class="brand-side">
            <!-- Animated Background Elements -->
            <div class="animated-bg">
                <div class="circle circle-1"></div>
                <div class="circle circle-2"></div>
                <div class="circle circle-3"></div>
                <div class="circle circle-4"></div>
                <div class="floating-icon fi-1"><i class="fas fa-heartbeat"></i></div>
                <div class="floating-icon fi-2"><i class="fas fa-stethoscope"></i></div>
                <div class="floating-icon fi-3"><i class="fas fa-pills"></i></div>
                <div class="floating-icon fi-4"><i class="fas fa-hospital"></i></div>
                <div class="floating-icon fi-5"><i class="fas fa-user-md"></i></div>
                <div class="pulse-ring"></div>
            </div>
            
            <div class="text-center brand-content">
                <img src="<?php echo $logo_url; ?>" alt="Hospital Logo" class="logo-img hospital-logo">
                <h2 class="mb-2"><?php echo htmlspecialchars($hospital_name); ?></h2>
                <p class="opacity-75 mb-4">Complete Hospital Management Solution</p>
                
                <div class="features-list text-start">
                    <div class="d-flex align-items-center mb-3">
                        <div class="feature-icon"><i class="fas fa-user-injured"></i></div>
                        <span>Patient Management</span>
                    </div>
                    <div class="d-flex align-items-center mb-3">
                        <div class="feature-icon"><i class="fas fa-calendar-check"></i></div>
                        <span>Appointment Scheduling</span>
                    </div>
                    <div class="d-flex align-items-center mb-3">
                        <div class="feature-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                        <span>Billing & Pharmacy</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="feature-icon"><i class="fas fa-chart-line"></i></div>
                        <span>Reports & Analytics</span>
                    </div>
                </div>
            </div>
            
            <!-- App Branding at Bottom -->
            <div class="app-branding">
                <img src="../assets/img/mymediq/favicon.jpeg" alt="MyMediQ" class="app-logo">
                <span>Powered by <strong>MyMediQ</strong> HMIS</span>
            </div>
        </div>
        <div class="form-side">
            <div class="form-header">
                <h3 class="mb-1">Welcome Back!</h3>
                <p class="text-muted mb-4">Sign in to continue to your dashboard</p>
            </div>
            
            <form>
                <div class="mb-3">
                    <label class="form-label">Email or Username</label>
                    <div class="input-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" class="form-control" placeholder="Enter your email or username">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" placeholder="Enter your password">
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember2">
                        <label class="form-check-label" for="remember2">Remember me</label>
                    </div>
                    <a href="#" class="text-decoration-none" style="color: var(--accent-color);">Forgot password?</a>
                </div>
                <button type="submit" class="btn btn-login btn-primary w-100 text-white mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Sign In
                </button>
            </form>
            
            <div class="form-footer text-center mt-4">
                <p class="text-muted small mb-0">
                    © <?php echo date('Y'); ?> <?php echo htmlspecialchars($hospital_name); ?>. All rights reserved.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Design 3: Floating Card with Hospital Background -->
<section id="design3" class="design-section design3">
    <span class="design-label">Design 3 - Hospital Background</span>
    <div class="login-card text-center">
        <img src="<?php echo $logo_url; ?>" alt="Logo" class="logo-img">
        <h4 class="mb-1"><?php echo htmlspecialchars($hospital_name); ?></h4>
        <p class="text-muted small mb-4">Hospital Management System</p>
        
        <form>
            <div class="mb-3 input-icon text-start">
                <i class="fas fa-envelope"></i>
                <input type="email" class="form-control" placeholder="Email Address">
            </div>
            <div class="mb-3 input-icon text-start">
                <i class="fas fa-key"></i>
                <input type="password" class="form-control" placeholder="Password">
            </div>
            <button type="submit" class="btn btn-login btn-primary w-100 text-white mb-3">Login to Dashboard</button>
            <div class="d-flex justify-content-between">
                <a href="#" class="text-decoration-none small" style="color: var(--accent-color);">Forgot password?</a>
                <a href="#" class="text-decoration-none small" style="color: var(--accent-color);">Need help?</a>
            </div>
        </form>
    </div>
</section>

<!-- Design 4: Minimalist (GitHub Style) -->
<section id="design4" class="design-section design4">
    <span class="design-label">Design 4 - Minimalist</span>
    <div class="login-container">
        <img src="<?php echo $logo_url; ?>" alt="Logo" class="logo-img">
        <h5 class="mb-4">Sign in to <?php echo htmlspecialchars($hospital_name); ?></h5>
        
        <div class="login-card text-start">
            <form>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username or email address</label>
                    <input type="text" class="form-control">
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <label class="form-label small fw-semibold">Password</label>
                        <a href="#" class="small text-decoration-none" style="color: var(--accent-color);">Forgot password?</a>
                    </div>
                    <input type="password" class="form-control">
                </div>
                <button type="submit" class="btn btn-success w-100">Sign in</button>
            </form>
        </div>
        
        <div class="footer-links">
            <span class="small">New to the system? <a href="#" style="color: var(--accent-color);">Contact Admin</a></span>
        </div>
    </div>
</section>

<!-- Design 5: Modern Gradient Side -->
<section id="design5" class="design-section design5">
    <span class="design-label" style="color: #0f0f23;">Design 5 - Modern Gradient</span>
    <div class="login-wrapper">
        <div class="gradient-side">
            <div>
                <img src="<?php echo $logo_url; ?>" alt="Logo" class="logo-img">
            </div>
            <div>
                <h2 class="mb-3">Welcome to<br><?php echo htmlspecialchars($hospital_name); ?></h2>
                <p class="opacity-75 mb-0">Your complete healthcare management solution. Access patient records, appointments, billing and more.</p>
            </div>
            <div>
                <small class="opacity-50">© 2026 All Rights Reserved</small>
            </div>
        </div>
        <div class="form-side">
            <h4 class="mb-1">Sign In</h4>
            <p class="text-muted mb-4">Enter your credentials to access your account</p>
            
            <form>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username</label>
                    <div class="input-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" class="form-control" placeholder="Enter username">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold">Password</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" placeholder="Enter password">
                    </div>
                </div>
                <div class="form-check mb-4">
                    <input type="checkbox" class="form-check-input" id="remember5">
                    <label class="form-check-label" for="remember5">Keep me signed in</label>
                </div>
                <button type="submit" class="btn btn-login btn-primary w-100 text-white">Sign In</button>
            </form>
        </div>
    </div>
</section>

<!-- Design 6: Glass Morphism Dark -->
<section id="design6" class="design-section design6">
    <span class="design-label">Design 6 - Glass Dark</span>
    <div class="glass-card text-center">
        <img src="<?php echo $logo_url; ?>" alt="Logo" class="logo-img">
        <h4 class="mb-1"><?php echo htmlspecialchars($hospital_name); ?></h4>
        <p class="opacity-50 mb-4">Hospital Management System</p>
        
        <form>
            <div class="mb-3 input-icon text-start">
                <i class="fas fa-user" style="color: rgba(255,255,255,0.5);"></i>
                <input type="text" class="form-control" placeholder="Username">
            </div>
            <div class="mb-3 input-icon text-start">
                <i class="fas fa-lock" style="color: rgba(255,255,255,0.5);"></i>
                <input type="password" class="form-control" placeholder="Password">
            </div>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="remember6">
                    <label class="form-check-label opacity-75" for="remember6">Remember me</label>
                </div>
                <a href="#" class="text-decoration-none opacity-75">Forgot password?</a>
            </div>
            <button type="submit" class="btn w-100 text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 14px; border-radius: 10px; font-weight: 600;">Sign In</button>
            <p class="mt-4 mb-0 opacity-50 small">Powered by MyMediQ HMIS</p>
        </form>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Smooth scroll for navigation
document.querySelectorAll('.nav-buttons a').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href')).scrollIntoView({
            behavior: 'smooth'
        });
    });
});
</script>
</body>
</html>
