<?php
// Include configuration
include_once 'config/config.php';
include_once '../config/database.php';
session_start();

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Get form data - updated to match new form structure
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$date = trim($_POST['date'] ?? '');
$time = trim($_POST['time'] ?? '');
$doctor = trim($_POST['doctor'] ?? '');
$message = trim($_POST['message'] ?? '');

// Basic validation
$errors = [];
if (empty($name)) $errors[] = 'Full name is required';
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
if (empty($phone)) $errors[] = 'Phone number is required';
if (empty($date)) $errors[] = 'Appointment date is required';
if (empty($time)) $errors[] = 'Appointment time is required';

if (!empty($errors)) {
    $_SESSION['appointment_errors'] = $errors;
    $_SESSION['appointment_data'] = $_POST;
    header('Location: pages/doctors.php#appointment');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Check if appointments table exists, if not use a simple log approach
    $check_table = $pdo->query("SHOW TABLES LIKE 'website_appointments'");
    
    if ($check_table->rowCount() == 0) {
        // Create appointments table if it doesn't exist - updated structure
        $create_table = "
        CREATE TABLE website_appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            preferred_doctor VARCHAR(255),
            appointment_date DATE NOT NULL,
            appointment_time TIME NOT NULL,
            message TEXT,
            status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        $pdo->exec($create_table);
    }
    
    // Insert appointment - updated to match new structure
    $stmt = $pdo->prepare("
        INSERT INTO website_appointments 
        (patient_name, email, phone, preferred_doctor, appointment_date, appointment_time, message) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $name,
        $email,
        $phone,
        $doctor,
        $date,
        $time,
        $message
    ]);
    
    $appointment_id = $pdo->lastInsertId();
    
    // Set success message
    $_SESSION['appointment_success'] = "Thank you! Your appointment request has been submitted successfully. We will contact you shortly to confirm your appointment. Reference ID: #" . str_pad($appointment_id, 6, '0', STR_PAD_LEFT);
    
    header('Location: pages/doctors.php#appointment');
    exit;
    
} catch (PDOException $e) {
    $_SESSION['appointment_error'] = "Sorry, there was an error submitting your appointment. Please try again or call us directly.";
    header('Location: pages/doctors.php#appointment');
    exit;
}
?>