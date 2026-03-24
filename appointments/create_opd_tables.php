<?php
session_start();
require_once '../config/config.php';

echo "<h1>🏥 OPD Table Structure Analysis & Creation</h1>";

try {
    $pdo = getDatabaseConnection();
    
    // Check current appointment-related tables
    echo "<h2>1. Current Appointment Tables</h2>";
    $stmt = $pdo->query("SHOW TABLES LIKE '%appointment%' OR SHOW TABLES LIKE '%opd%'");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>✅ $table</li>";
        
        // Show table structure
        $stmt = $pdo->query("DESCRIBE $table");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<ul>";
        foreach ($columns as $col) {
            echo "<li style='font-size: 12px; color: #666;'>{$col['Field']} - {$col['Type']} {$col['Null']} {$col['Key']}</li>";
        }
        echo "</ul>";
    }
    echo "</ul>";
    
    // Check if we have employees table for doctors
    echo "<h2>2. Doctor/Employee Tables</h2>";
    $stmt = $pdo->query("SHOW TABLES LIKE '%employee%' OR SHOW TABLES LIKE '%doctor%' OR SHOW TABLES LIKE '%staff%'");
    $doctorTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($doctorTables as $table) {
        echo "<p>✅ Table: <strong>$table</strong></p>";
        $stmt = $pdo->query("DESCRIBE $table");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<ul>";
        foreach ($columns as $col) {
            echo "<li style='font-size: 12px;'>{$col['Field']} - {$col['Type']}</li>";
        }
        echo "</ul>";
    }
    
    // Now create enhanced OPD tables
    echo "<h2>3. Creating Enhanced OPD Tables</h2>";
    
    // 1. OPD Departments Table
    $sql = "
    CREATE TABLE IF NOT EXISTS opd_departments (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($pdo->exec($sql)) {
        echo "<p>✅ Created opd_departments table</p>";
    }
    
    // Insert default OPD departments
    $departments = [
        ['General Medicine', 'General medical consultation'],
        ['Cardiology', 'Heart and cardiovascular care'],
        ['Dermatology', 'Skin and dermatological treatment'],
        ['Orthopedics', 'Bone and joint care'],
        ['Pediatrics', 'Child healthcare'],
        ['Gynecology', 'Women\'s health'],
        ['ENT', 'Ear, Nose, and Throat'],
        ['Ophthalmology', 'Eye care'],
        ['Psychiatry', 'Mental health care'],
        ['Emergency', 'Emergency medical care']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO opd_departments (name, description) VALUES (?, ?)");
    foreach ($departments as $dept) {
        $stmt->execute($dept);
    }
    echo "<p>✅ Inserted default OPD departments</p>";
    
    // 2. OPD Doctors Table (enhanced)
    $sql = "
    CREATE TABLE IF NOT EXISTS opd_doctors (
        id INT PRIMARY KEY AUTO_INCREMENT,
        employee_id INT,
        name VARCHAR(100) NOT NULL,
        specialization VARCHAR(100),
        department_id INT,
        qualification VARCHAR(200),
        experience_years INT DEFAULT 0,
        consultation_fee DECIMAL(10,2) DEFAULT 0.00,
        phone VARCHAR(20),
        email VARCHAR(100),
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (department_id) REFERENCES opd_departments(id),
        INDEX idx_employee (employee_id),
        INDEX idx_department (department_id)
    )";
    
    if ($pdo->exec($sql)) {
        echo "<p>✅ Created opd_doctors table</p>";
    }
    
    // Insert sample doctors
    $doctors = [
        ['Dr. Rajesh Kumar', 'General Medicine', 1, 'MBBS, MD', 15, 500.00, '9876543210', 'rajesh@mymediq.com'],
        ['Dr. Priya Sharma', 'Cardiology', 2, 'MBBS, DM Cardiology', 12, 800.00, '9876543211', 'priya@mymediq.com'],
        ['Dr. Amit Singh', 'Orthopedics', 4, 'MBBS, MS Orthopedics', 10, 600.00, '9876543212', 'amit@mymediq.com'],
        ['Dr. Sunita Verma', 'Pediatrics', 5, 'MBBS, DCH', 8, 450.00, '9876543213', 'sunita@mymediq.com'],
        ['Dr. Ravi Patel', 'ENT', 7, 'MBBS, MS ENT', 7, 550.00, '9876543214', 'ravi@mymediq.com']
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO opd_doctors (name, specialization, department_id, qualification, experience_years, consultation_fee, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($doctors as $doctor) {
        $stmt->execute($doctor);
    }
    echo "<p>✅ Inserted sample doctors</p>";
    
    // 3. OPD Schedule Templates (for regular weekly schedules)
    $sql = "
    CREATE TABLE IF NOT EXISTS opd_schedule_templates (
        id INT PRIMARY KEY AUTO_INCREMENT,
        doctor_id INT NOT NULL,
        day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        slot_duration INT DEFAULT 15 COMMENT 'Duration in minutes',
        max_patients INT DEFAULT 20,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (doctor_id) REFERENCES opd_doctors(id) ON DELETE CASCADE,
        UNIQUE KEY unique_doctor_day_time (doctor_id, day_of_week, start_time, end_time)
    )";
    
    if ($pdo->exec($sql)) {
        echo "<p>✅ Created opd_schedule_templates table</p>";
    }
    
    // Insert sample schedules
    $schedules = [
        [1, 'Monday', '09:00:00', '13:00:00', 15, 20],
        [1, 'Tuesday', '09:00:00', '13:00:00', 15, 20],
        [1, 'Wednesday', '09:00:00', '13:00:00', 15, 20],
        [1, 'Thursday', '09:00:00', '13:00:00', 15, 20],
        [1, 'Friday', '09:00:00', '13:00:00', 15, 20],
        [2, 'Monday', '10:00:00', '14:00:00', 20, 15],
        [2, 'Wednesday', '10:00:00', '14:00:00', 20, 15],
        [2, 'Friday', '10:00:00', '14:00:00', 20, 15],
        [3, 'Tuesday', '08:00:00', '12:00:00', 15, 25],
        [3, 'Thursday', '08:00:00', '12:00:00', 15, 25],
        [4, 'Monday', '14:00:00', '18:00:00', 15, 20],
        [4, 'Wednesday', '14:00:00', '18:00:00', 15, 20],
        [4, 'Friday', '14:00:00', '18:00:00', 15, 20]
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO opd_schedule_templates (doctor_id, day_of_week, start_time, end_time, slot_duration, max_patients) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($schedules as $schedule) {
        $stmt->execute($schedule);
    }
    echo "<p>✅ Inserted sample schedules</p>";
    
    // 4. OPD Daily Schedules (for specific dates)
    $sql = "
    CREATE TABLE IF NOT EXISTS opd_daily_schedules (
        id INT PRIMARY KEY AUTO_INCREMENT,
        doctor_id INT NOT NULL,
        schedule_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        slot_duration INT DEFAULT 15,
        max_patients INT DEFAULT 20,
        current_patients INT DEFAULT 0,
        status ENUM('scheduled','active','completed','cancelled') DEFAULT 'scheduled',
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (doctor_id) REFERENCES opd_doctors(id) ON DELETE CASCADE,
        UNIQUE KEY unique_doctor_date_time (doctor_id, schedule_date, start_time),
        INDEX idx_date (schedule_date),
        INDEX idx_doctor_date (doctor_id, schedule_date)
    )";
    
    if ($pdo->exec($sql)) {
        echo "<p>✅ Created opd_daily_schedules table</p>";
    }
    
    // Generate schedules for next 30 days based on templates
    echo "<p>🔄 Generating daily schedules for next 30 days...</p>";
    
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO opd_daily_schedules (doctor_id, schedule_date, start_time, end_time, slot_duration, max_patients)
        SELECT 
            doctor_id,
            ? as schedule_date,
            start_time,
            end_time,
            slot_duration,
            max_patients
        FROM opd_schedule_templates 
        WHERE day_of_week = ? AND is_active = 1
    ");
    
    for ($i = 0; $i < 30; $i++) {
        $date = date('Y-m-d', strtotime("+$i days"));
        $dayName = date('l', strtotime($date));
        $stmt->execute([$date, $dayName]);
    }
    echo "<p>✅ Generated daily schedules for 30 days</p>";
    
    // 5. OPD Appointments (enhanced)
    $sql = "
    CREATE TABLE IF NOT EXISTS opd_appointments (
        id INT PRIMARY KEY AUTO_INCREMENT,
        appointment_number VARCHAR(20) UNIQUE NOT NULL,
        patient_id INT NOT NULL,
        doctor_id INT NOT NULL,
        daily_schedule_id INT NOT NULL,
        appointment_date DATE NOT NULL,
        appointment_time TIME NOT NULL,
        token_number INT,
        status ENUM('scheduled','confirmed','in_progress','completed','cancelled','no_show') DEFAULT 'scheduled',
        appointment_type ENUM('new','follow_up','emergency') DEFAULT 'new',
        chief_complaint TEXT,
        consultation_fee DECIMAL(10,2) DEFAULT 0.00,
        payment_status ENUM('pending','paid','refunded') DEFAULT 'pending',
        notes TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
        FOREIGN KEY (doctor_id) REFERENCES opd_doctors(id) ON DELETE CASCADE,
        FOREIGN KEY (daily_schedule_id) REFERENCES opd_daily_schedules(id) ON DELETE CASCADE,
        INDEX idx_patient (patient_id),
        INDEX idx_doctor (doctor_id),
        INDEX idx_date (appointment_date),
        INDEX idx_token (token_number),
        INDEX idx_status (status)
    )";
    
    if ($pdo->exec($sql)) {
        echo "<p>✅ Created opd_appointments table</p>";
    }
    
    // 6. OPD Time Slots (for detailed slot management)
    $sql = "
    CREATE TABLE IF NOT EXISTS opd_time_slots (
        id INT PRIMARY KEY AUTO_INCREMENT,
        daily_schedule_id INT NOT NULL,
        slot_time TIME NOT NULL,
        is_booked TINYINT(1) DEFAULT 0,
        appointment_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (daily_schedule_id) REFERENCES opd_daily_schedules(id) ON DELETE CASCADE,
        FOREIGN KEY (appointment_id) REFERENCES opd_appointments(id) ON DELETE SET NULL,
        UNIQUE KEY unique_schedule_slot (daily_schedule_id, slot_time)
    )";
    
    if ($pdo->exec($sql)) {
        echo "<p>✅ Created opd_time_slots table</p>";
    }
    
    // Generate time slots for existing daily schedules
    echo "<p>🔄 Generating time slots...</p>";
    
    $stmt = $pdo->query("
        SELECT id, start_time, end_time, slot_duration 
        FROM opd_daily_schedules 
        WHERE schedule_date >= CURDATE()
    ");
    $dailySchedules = $stmt->fetchAll();
    
    $slotStmt = $pdo->prepare("INSERT IGNORE INTO opd_time_slots (daily_schedule_id, slot_time) VALUES (?, ?)");
    
    foreach ($dailySchedules as $schedule) {
        $startTime = new DateTime($schedule['start_time']);
        $endTime = new DateTime($schedule['end_time']);
        $slotDuration = $schedule['slot_duration'];
        
        while ($startTime < $endTime) {
            $slotStmt->execute([$schedule['id'], $startTime->format('H:i:s')]);
            $startTime->add(new DateInterval("PT{$slotDuration}M"));
        }
    }
    echo "<p>✅ Generated time slots for daily schedules</p>";
    
    // Final verification
    echo "<h2>4. Final Table Structure</h2>";
    $opdTables = ['opd_departments', 'opd_doctors', 'opd_schedule_templates', 'opd_daily_schedules', 'opd_appointments', 'opd_time_slots'];
    
    foreach ($opdTables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
        $count = $stmt->fetchColumn();
        echo "<p>✅ <strong>$table</strong>: $count records</p>";
    }
    
    echo "<h2>5. Sample Data Verification</h2>";
    
    // Show doctors
    echo "<h3>👨‍⚕️ Doctors</h3>";
    $stmt = $pdo->query("
        SELECT d.name, d.specialization, dept.name as department, d.consultation_fee 
        FROM opd_doctors d 
        LEFT JOIN opd_departments dept ON d.department_id = dept.id 
        WHERE d.is_active = 1
    ");
    $doctors = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Doctor</th><th>Specialization</th><th>Department</th><th>Fee</th></tr>";
    foreach ($doctors as $doctor) {
        echo "<tr>";
        echo "<td>{$doctor['name']}</td>";
        echo "<td>{$doctor['specialization']}</td>";
        echo "<td>{$doctor['department']}</td>";
        echo "<td>₹{$doctor['consultation_fee']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Show schedules for today
    echo "<h3>📅 Today's Schedules</h3>";
    $stmt = $pdo->query("
        SELECT d.name as doctor_name, ds.start_time, ds.end_time, ds.max_patients, ds.current_patients
        FROM opd_daily_schedules ds
        JOIN opd_doctors d ON ds.doctor_id = d.id
        WHERE ds.schedule_date = CURDATE()
        ORDER BY ds.start_time
    ");
    $todaySchedules = $stmt->fetchAll();
    
    if (count($todaySchedules) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Doctor</th><th>Start Time</th><th>End Time</th><th>Max Patients</th><th>Current</th></tr>";
        foreach ($todaySchedules as $schedule) {
            echo "<tr>";
            echo "<td>{$schedule['doctor_name']}</td>";
            echo "<td>{$schedule['start_time']}</td>";
            echo "<td>{$schedule['end_time']}</td>";
            echo "<td>{$schedule['max_patients']}</td>";
            echo "<td>{$schedule['current_patients']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No schedules for today. Schedules start from tomorrow.</p>";
    }
    
    echo "<div style='background: #d4edda; padding: 15px; margin: 20px 0; border: 1px solid #c3e6cb; border-radius: 5px;'>";
    echo "<h3 style='color: #155724; margin: 0;'>✅ OPD Table Structure Complete!</h3>";
    echo "<ul style='color: #155724; margin: 10px 0;'>";
    echo "<li>✅ 6 OPD tables created with proper relationships</li>";
    echo "<li>✅ Sample doctors and departments added</li>";
    echo "<li>✅ Weekly schedule templates created</li>";
    echo "<li>✅ Daily schedules generated for 30 days</li>";
    echo "<li>✅ Time slots auto-generated</li>";
    echo "<li>✅ Ready for date-wise and doctor-specific scheduling</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.4; }
h1, h2, h3 { color: #333; }
h1 { border-bottom: 3px solid #007bff; padding-bottom: 10px; }
h2 { border-bottom: 2px solid #28a745; padding-bottom: 5px; margin-top: 25px; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
th { background-color: #f8f9fa; font-weight: bold; }
</style>
