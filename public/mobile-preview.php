<?php
/**
 * Mobile App Preview - Patient Portal Mockup
 * Quick visualization of how a patient mobile app could look
 * Uses hospital theme, colors, and branding from system settings
 * Displays REAL data from the database
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/settings_helper.php';

// Get database connection
$pdo = getDatabaseConnection();

// Get hospital settings
$hospitalName = getSetting('hospital_name', 'MyMediq Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalLogo = getSetting('hospital_logo', '');
$hospitalLogoWhite = getSetting('hospital_logo_white', $hospitalLogo);
$primaryColor = getSetting('primary_color', '#0f477c');
$secondaryColor = getSetting('secondary_color', '#1a73e8');
$patientPrefix = getSetting('patient_prefix', 'PAT');

// ========== FETCH REAL DATA ==========

// Get a sample patient (first patient with appointments)
$samplePatient = null;
try {
    $stmt = $pdo->query("
        SELECT p.*, CONCAT(p.first_name, ' ', COALESCE(p.middle_name, ''), ' ', p.last_name) as full_name
        FROM patients p 
        WHERE p.id IN (SELECT DISTINCT patient_id FROM appointments)
        ORDER BY p.id DESC 
        LIMIT 1
    ");
    $samplePatient = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Fallback to any patient
    $stmt = $pdo->query("SELECT *, CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as full_name FROM patients ORDER BY id DESC LIMIT 1");
    $samplePatient = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get upcoming appointments (from today onwards)
$upcomingAppointments = [];
try {
    $stmt = $pdo->query("
        SELECT a.*, 
               CONCAT(p.first_name, ' ', p.last_name) as patient_name,
               CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
               d.name as department_name,
               DATE_FORMAT(a.appointment_date, '%d') as day,
               DATE_FORMAT(a.appointment_date, '%b') as month,
               TIME_FORMAT(a.appointment_time, '%h:%i %p') as time_formatted
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
        WHERE a.appointment_date >= CURDATE() AND a.status IN ('scheduled', 'confirmed')
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 3
    ");
    $upcomingAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Empty array on error
}

// Get doctors with their departments
$doctors = [];
try {
    $stmt = $pdo->query("
        SELECT e.id, CONCAT(e.first_name, ' ', e.last_name) as name, 
               d.name as department_name,
               (SELECT COUNT(*) FROM appointments WHERE doctor_id = e.id) as appointment_count
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE e.is_doctor = 1 AND e.status = 'active'
        ORDER BY appointment_count DESC
        LIMIT 4
    ");
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Empty array on error
}

// Get departments count
$totalDepartments = 0;
$totalDoctors = 0;
$totalPatients = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM departments WHERE status = 'active'");
    $totalDepartments = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM employees WHERE is_doctor = 1 AND status = 'active'");
    $totalDoctors = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM patients");
    $totalPatients = $stmt->fetchColumn();
} catch (Exception $e) {
    // Defaults on error
}

// Generate color variations
function adjustBrightness($hex, $percent) {
    $hex = str_replace('#', '', $hex);
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    if ($percent > 0) {
        $r = $r + (255 - $r) * ($percent / 100);
        $g = $g + (255 - $g) * ($percent / 100);
        $b = $b + (255 - $b) * ($percent / 100);
    } else {
        $r = $r * (1 + $percent / 100);
        $g = $g * (1 + $percent / 100);
        $b = $b * (1 + $percent / 100);
    }
    $r = max(0, min(255, round($r)));
    $g = max(0, min(255, round($g)));
    $b = max(0, min(255, round($b)));
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

$primaryDark = adjustBrightness($primaryColor, -20);
$primaryLight = adjustBrightness($primaryColor, 30);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($hospitalDisplayName); ?> - Patient Mobile App Preview</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: <?php echo $primaryColor; ?>;
            --primary-dark: <?php echo $primaryDark; ?>;
            --primary-light: <?php echo $primaryLight; ?>;
            --secondary-color: <?php echo $secondaryColor; ?>;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .phone-container {
            max-width: 375px;
            margin: 0 auto;
            perspective: 1000px;
        }
        
        .phone-frame {
            background: #1a1a1a;
            border-radius: 45px;
            padding: 12px;
            box-shadow: 0 50px 100px rgba(0,0,0,0.4), 0 0 0 2px #333;
            position: relative;
        }
        
        .phone-notch {
            position: absolute;
            top: 12px;
            left: 50%;
            transform: translateX(-50%);
            width: 150px;
            height: 30px;
            background: #1a1a1a;
            border-radius: 0 0 20px 20px;
            z-index: 10;
        }
        
        .phone-screen {
            background: #f8f9fa;
            border-radius: 35px;
            overflow: hidden;
            height: 750px;
            position: relative;
        }
        
        /* Screen Tabs */
        .screen-tabs {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .screen-tab {
            padding: 8px 16px;
            border-radius: 20px;
            border: none;
            background: rgba(255,255,255,0.2);
            color: white;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .screen-tab.active {
            background: white;
            color: var(--primary-color);
        }
        
        .app-screen {
            display: none;
            height: 100%;
            overflow-y: auto;
        }
        
        .app-screen.active {
            display: block;
        }
        
        /* Status Bar */
        .status-bar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 35px 20px 10px;
            display: flex;
            justify-content: space-between;
            font-size: 12px;
        }
        
        /* App Header */
        .app-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 15px 20px 25px;
            border-radius: 0 0 25px 25px;
        }
        
        .app-header h1 {
            font-size: 22px;
            margin: 0;
        }
        
        .app-header p {
            font-size: 13px;
            opacity: 0.9;
            margin: 5px 0 0;
        }
        
        .user-avatar {
            width: 45px;
            height: 45px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            padding: 20px;
            margin-top: -15px;
        }
        
        .quick-action {
            text-align: center;
            text-decoration: none;
        }
        
        .quick-action-icon {
            width: 55px;
            height: 55px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px;
            font-size: 22px;
            color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }
        
        .quick-action span {
            font-size: 11px;
            color: #333;
            font-weight: 500;
        }
        
        /* Cards */
        .app-card {
            background: white;
            border-radius: 15px;
            padding: 15px;
            margin: 0 15px 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .app-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        
        .app-card-title {
            font-size: 14px;
            font-weight: 600;
            color: #333;
            margin: 0;
        }
        
        .see-all {
            font-size: 12px;
            color: var(--primary-color);
            text-decoration: none;
        }
        
        /* Appointment Card */
        .appointment-item {
            display: flex;
            align-items: center;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 12px;
            margin-bottom: 10px;
        }
        
        .appointment-date {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 10px;
            border-radius: 10px;
            text-align: center;
            min-width: 50px;
        }
        
        .appointment-date .day {
            font-size: 18px;
            font-weight: bold;
            line-height: 1;
        }
        
        .appointment-date .month {
            font-size: 10px;
            text-transform: uppercase;
        }
        
        .appointment-info {
            margin-left: 12px;
            flex: 1;
        }
        
        .appointment-info h4 {
            font-size: 14px;
            margin: 0 0 3px;
            color: #333;
        }
        
        .appointment-info p {
            font-size: 11px;
            color: #666;
            margin: 0;
        }
        
        .appointment-time {
            font-size: 11px;
            color: var(--primary-color);
            font-weight: 500;
        }
        
        /* Doctor Card */
        .doctor-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .doctor-item:last-child {
            border-bottom: none;
        }
        
        .doctor-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }
        
        .doctor-info {
            margin-left: 12px;
            flex: 1;
        }
        
        .doctor-info h4 {
            font-size: 13px;
            margin: 0 0 2px;
            color: #333;
        }
        
        .doctor-info p {
            font-size: 11px;
            color: #666;
            margin: 0;
        }
        
        .doctor-rating {
            color: #ffc107;
            font-size: 12px;
        }
        
        /* Bottom Navigation */
        .bottom-nav {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            display: flex;
            justify-content: space-around;
            padding: 12px 0 25px;
            border-top: 1px solid #eee;
        }
        
        .nav-item {
            text-align: center;
            color: #999;
            text-decoration: none;
            font-size: 10px;
        }
        
        .nav-item.active {
            color: var(--primary-color);
        }
        
        .nav-item i {
            font-size: 20px;
            display: block;
            margin-bottom: 4px;
        }
        
        /* Health Stats */
        .health-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }
        
        .health-stat {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 12px;
            text-align: center;
        }
        
        .health-stat i {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .health-stat .value {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        
        .health-stat .label {
            font-size: 10px;
            color: #666;
        }
        
        /* Screen 2 - Appointments */
        .search-bar {
            background: white;
            margin: 15px;
            padding: 12px 15px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .search-bar input {
            border: none;
            outline: none;
            flex: 1;
            margin-left: 10px;
            font-size: 14px;
        }
        
        .filter-tabs {
            display: flex;
            gap: 10px;
            padding: 0 15px;
            margin-bottom: 15px;
            overflow-x: auto;
        }
        
        .filter-tab {
            padding: 8px 16px;
            border-radius: 20px;
            border: none;
            background: white;
            font-size: 12px;
            white-space: nowrap;
            color: #666;
        }
        
        .filter-tab.active {
            background: var(--primary-color);
            color: white;
        }
        
        /* Screen 3 - Profile */
        .profile-header {
            text-align: center;
            padding: 20px;
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: white;
        }
        
        .profile-name {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }
        
        .profile-id {
            font-size: 12px;
            color: #666;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            padding: 15px;
            background: white;
            margin: 0 15px 10px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .menu-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: white;
        }
        
        .menu-text {
            margin-left: 12px;
            flex: 1;
        }
        
        .menu-text h4 {
            font-size: 14px;
            margin: 0;
            color: #333;
        }
        
        .menu-text p {
            font-size: 11px;
            color: #666;
            margin: 0;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .app-card, .appointment-item, .menu-item {
            animation: fadeIn 0.5s ease forwards;
        }
        
        /* Title outside phone */
        .preview-title {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }
        
        .preview-title h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .preview-title p {
            opacity: 0.9;
        }
        
        .feature-list {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .feature-badge {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
        }
        
        .feature-badge i {
            margin-right: 6px;
        }
    </style>
</head>
<body>
    <div class="preview-title">
        <?php if ($hospitalLogoWhite): ?>
            <img src="<?php echo htmlspecialchars('../' . $hospitalLogoWhite); ?>" alt="<?php echo htmlspecialchars($hospitalName); ?>" style="height: 60px; margin-bottom: 15px;">
        <?php endif; ?>
        <h1><i class="fas fa-mobile-alt me-2"></i><?php echo htmlspecialchars($hospitalDisplayName); ?> Patient App</h1>
        <p>Preview of mobile app concept for patients</p>
    </div>
    
    <!-- Screen Tabs -->
    <div class="screen-tabs">
        <button class="screen-tab active" onclick="showScreen('home')">Home</button>
        <button class="screen-tab" onclick="showScreen('appointments')">Appointments</button>
        <button class="screen-tab" onclick="showScreen('profile')">Profile</button>
    </div>
    
    <div class="phone-container">
        <div class="phone-frame">
            <div class="phone-notch"></div>
            <div class="phone-screen">
                
                <!-- Screen 1: Home -->
                <div class="app-screen active" id="screen-home">
                    <div class="status-bar">
                        <span>9:41</span>
                        <span><i class="fas fa-signal me-1"></i><i class="fas fa-wifi me-1"></i><i class="fas fa-battery-full"></i></span>
                    </div>
                    
                    <div class="app-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="mb-0" style="font-size: 12px; opacity: 0.8;"><?php echo date('H') < 12 ? 'Good Morning' : (date('H') < 17 ? 'Good Afternoon' : 'Good Evening'); ?></p>
                                <h1><?php echo $samplePatient ? htmlspecialchars(trim($samplePatient['full_name'])) : 'Guest User'; ?></h1>
                            </div>
                            <div class="user-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="quick-actions">
                        <a href="#" class="quick-action">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, #ff6b6b, #ee5a5a);">
                                <i class="fas fa-calendar-plus"></i>
                            </div>
                            <span>Book</span>
                        </a>
                        <a href="#" class="quick-action">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, #4ecdc4, #44b3ab);">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <span>Doctors</span>
                        </a>
                        <a href="#" class="quick-action">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, #a29bfe, #8c7ae6);">
                                <i class="fas fa-file-medical"></i>
                            </div>
                            <span>Records</span>
                        </a>
                        <a href="#" class="quick-action">
                            <div class="quick-action-icon" style="background: linear-gradient(135deg, #ffeaa7, #fdcb6e);">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <span>Bills</span>
                        </a>
                    </div>
                    
                    <div class="app-card">
                        <div class="app-card-header">
                            <h3 class="app-card-title">Upcoming Appointments</h3>
                            <a href="#" class="see-all">See All</a>
                        </div>
                        <?php if (empty($upcomingAppointments)): ?>
                            <div class="text-center py-3 text-muted">
                                <i class="fas fa-calendar-check fa-2x mb-2"></i>
                                <p class="mb-0" style="font-size: 12px;">No upcoming appointments</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($upcomingAppointments as $apt): ?>
                            <div class="appointment-item">
                                <div class="appointment-date">
                                    <div class="day"><?php echo $apt['day']; ?></div>
                                    <div class="month"><?php echo $apt['month']; ?></div>
                                </div>
                                <div class="appointment-info">
                                    <h4>Dr. <?php echo htmlspecialchars($apt['doctor_name'] ?: 'TBD'); ?></h4>
                                    <p><?php echo htmlspecialchars($apt['department_name'] ?: 'General'); ?></p>
                                </div>
                                <div class="appointment-time"><?php echo $apt['time_formatted'] ?: '--:--'; ?></div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="app-card">
                        <div class="app-card-header">
                            <h3 class="app-card-title">Hospital Info</h3>
                        </div>
                        <div class="health-stats">
                            <div class="health-stat">
                                <i class="fas fa-user-md" style="color: var(--primary-color);"></i>
                                <div class="value"><?php echo $totalDoctors; ?></div>
                                <div class="label">Doctors</div>
                            </div>
                            <div class="health-stat">
                                <i class="fas fa-building text-info"></i>
                                <div class="value"><?php echo $totalDepartments; ?></div>
                                <div class="label">Departments</div>
                            </div>
                            <div class="health-stat">
                                <i class="fas fa-users text-success"></i>
                                <div class="value"><?php echo number_format($totalPatients); ?></div>
                                <div class="label">Patients</div>
                            </div>
                            <div class="health-stat">
                                <i class="fas fa-clock text-warning"></i>
                                <div class="value">24/7</div>
                                <div class="label">Emergency</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bottom-nav">
                        <a href="#" class="nav-item active">
                            <i class="fas fa-home"></i>
                            Home
                        </a>
                        <a href="#" class="nav-item">
                            <i class="fas fa-calendar-alt"></i>
                            Appointments
                        </a>
                        <a href="#" class="nav-item">
                            <i class="fas fa-pills"></i>
                            Pharmacy
                        </a>
                        <a href="#" class="nav-item">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                    </div>
                </div>
                
                <!-- Screen 2: Appointments -->
                <div class="app-screen" id="screen-appointments">
                    <div class="status-bar">
                        <span>9:41</span>
                        <span><i class="fas fa-signal me-1"></i><i class="fas fa-wifi me-1"></i><i class="fas fa-battery-full"></i></span>
                    </div>
                    
                    <div class="app-header">
                        <h1 style="font-size: 20px;">Find Doctors</h1>
                        <p style="font-size: 12px; margin-top: 5px;">Book appointments with specialists</p>
                    </div>
                    
                    <div class="search-bar">
                        <i class="fas fa-search text-muted"></i>
                        <input type="text" placeholder="Search doctors, specialties...">
                    </div>
                    
                    <div class="filter-tabs">
                        <button class="filter-tab active">All</button>
                        <button class="filter-tab">General</button>
                        <button class="filter-tab">Cardiology</button>
                        <button class="filter-tab">Pediatrics</button>
                        <button class="filter-tab">Orthopedics</button>
                    </div>
                    
                    <div class="app-card">
                        <div class="app-card-header">
                            <h3 class="app-card-title">Available Doctors (<?php echo count($doctors); ?>)</h3>
                        </div>
                        <?php if (empty($doctors)): ?>
                            <div class="text-center py-3 text-muted">
                                <i class="fas fa-user-md fa-2x mb-2"></i>
                                <p class="mb-0" style="font-size: 12px;">No doctors found</p>
                            </div>
                        <?php else: ?>
                            <?php 
                            $doctorColors = [
                                'linear-gradient(135deg, var(--primary-color), var(--primary-dark))',
                                'linear-gradient(135deg, #ff6b6b, #ee5a5a)',
                                'linear-gradient(135deg, #4ecdc4, #44b3ab)',
                                'linear-gradient(135deg, #a29bfe, #8c7ae6)'
                            ];
                            $doctorIcons = ['fa-user-md', 'fa-stethoscope', 'fa-heartbeat', 'fa-hospital-user'];
                            foreach ($doctors as $index => $doctor): 
                                $colorIndex = $index % count($doctorColors);
                            ?>
                            <div class="doctor-item">
                                <div class="doctor-avatar" style="background: <?php echo $doctorColors[$colorIndex]; ?>;">
                                    <i class="fas <?php echo $doctorIcons[$colorIndex]; ?>"></i>
                                </div>
                                <div class="doctor-info">
                                    <h4>Dr. <?php echo htmlspecialchars($doctor['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($doctor['department_name'] ?: 'General'); ?></p>
                                </div>
                                <div class="doctor-rating">
                                    <i class="fas fa-calendar-check text-success"></i> <?php echo $doctor['appointment_count']; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="bottom-nav">
                        <a href="#" class="nav-item">
                            <i class="fas fa-home"></i>
                            Home
                        </a>
                        <a href="#" class="nav-item active">
                            <i class="fas fa-calendar-alt"></i>
                            Appointments
                        </a>
                        <a href="#" class="nav-item">
                            <i class="fas fa-pills"></i>
                            Pharmacy
                        </a>
                        <a href="#" class="nav-item">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                    </div>
                </div>
                
                <!-- Screen 3: Profile -->
                <div class="app-screen" id="screen-profile">
                    <div class="status-bar">
                        <span>9:41</span>
                        <span><i class="fas fa-signal me-1"></i><i class="fas fa-wifi me-1"></i><i class="fas fa-battery-full"></i></span>
                    </div>
                    
                    <div class="app-header" style="border-radius: 0;">
                        <div class="profile-header">
                            <div class="profile-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <h2 class="profile-name" style="color: white;"><?php echo $samplePatient ? htmlspecialchars(trim($samplePatient['full_name'])) : 'Guest User'; ?></h2>
                            <p class="profile-id" style="color: rgba(255,255,255,0.8);">Patient ID: <?php echo $samplePatient ? htmlspecialchars($samplePatient['patient_id'] ?? $patientPrefix . '-0000') : $patientPrefix . '-0000'; ?></p>
                        </div>
                    </div>
                    
                    <div style="padding-top: 15px;">
                        <div class="menu-item">
                            <div class="menu-icon" style="background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));">
                                <i class="fas fa-user-edit"></i>
                            </div>
                            <div class="menu-text">
                                <h4>Edit Profile</h4>
                                <p>Update your personal information</p>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </div>
                        
                        <div class="menu-item">
                            <div class="menu-icon" style="background: linear-gradient(135deg, #ff6b6b, #ee5a5a);">
                                <i class="fas fa-file-medical-alt"></i>
                            </div>
                            <div class="menu-text">
                                <h4>Medical Records</h4>
                                <p>View your health history</p>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </div>
                        
                        <div class="menu-item">
                            <div class="menu-icon" style="background: linear-gradient(135deg, #4ecdc4, #44b3ab);">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <div class="menu-text">
                                <h4>Billing & Payments</h4>
                                <p>View invoices and payment history</p>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </div>
                        
                        <div class="menu-item">
                            <div class="menu-icon" style="background: linear-gradient(135deg, #ffeaa7, #fdcb6e);">
                                <i class="fas fa-pills"></i>
                            </div>
                            <div class="menu-text">
                                <h4>Prescriptions</h4>
                                <p>View and refill medications</p>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </div>
                        
                        <div class="menu-item">
                            <div class="menu-icon" style="background: linear-gradient(135deg, #a29bfe, #8c7ae6);">
                                <i class="fas fa-bell"></i>
                            </div>
                            <div class="menu-text">
                                <h4>Notifications</h4>
                                <p>Manage alerts and reminders</p>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </div>
                        
                        <div class="menu-item">
                            <div class="menu-icon" style="background: linear-gradient(135deg, #636e72, #2d3436);">
                                <i class="fas fa-sign-out-alt"></i>
                            </div>
                            <div class="menu-text">
                                <h4>Logout</h4>
                                <p>Sign out of your account</p>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </div>
                    </div>
                    
                    <div class="bottom-nav">
                        <a href="#" class="nav-item">
                            <i class="fas fa-home"></i>
                            Home
                        </a>
                        <a href="#" class="nav-item">
                            <i class="fas fa-calendar-alt"></i>
                            Appointments
                        </a>
                        <a href="#" class="nav-item">
                            <i class="fas fa-pills"></i>
                            Pharmacy
                        </a>
                        <a href="#" class="nav-item active">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
    
    <div class="feature-list">
        <div class="feature-badge"><i class="fas fa-calendar-check"></i>Book Appointments</div>
        <div class="feature-badge"><i class="fas fa-user-md"></i>Find Doctors</div>
        <div class="feature-badge"><i class="fas fa-file-medical"></i>Medical Records</div>
        <div class="feature-badge"><i class="fas fa-pills"></i>Pharmacy Orders</div>
        <div class="feature-badge"><i class="fas fa-receipt"></i>View Bills</div>
        <div class="feature-badge"><i class="fas fa-bell"></i>Reminders</div>
        <div class="feature-badge"><i class="fas fa-ambulance"></i>Emergency</div>
        <div class="feature-badge"><i class="fas fa-comments"></i>Chat Support</div>
    </div>
    
    <script>
        function showScreen(screenName) {
            // Hide all screens
            document.querySelectorAll('.app-screen').forEach(screen => {
                screen.classList.remove('active');
            });
            
            // Remove active from all tabs
            document.querySelectorAll('.screen-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected screen
            document.getElementById('screen-' + screenName).classList.add('active');
            
            // Activate tab
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
