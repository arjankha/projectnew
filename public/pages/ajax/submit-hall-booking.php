<?php
/**
 * AJAX endpoint to submit a hall booking request
 */

header('Content-Type: application/json');

include_once '../../includes/initial.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get POST data
$hall_id = $_POST['hall_id'] ?? '';
$booking_date = $_POST['booking_date'] ?? '';
$start_time = $_POST['start_time'] ?? '';
$end_time = $_POST['end_time'] ?? '';
$event_title = trim($_POST['event_title'] ?? '');
$booker_name = trim($_POST['booker_name'] ?? '');
$booker_email = trim($_POST['booker_email'] ?? '');
$booker_phone = trim($_POST['booker_phone'] ?? '');
$booker_department = trim($_POST['booker_department'] ?? '');
$attendees = intval($_POST['attendees'] ?? 0);
$requirements = trim($_POST['requirements'] ?? '');

// Validation
$errors = [];

if (empty($hall_id)) $errors[] = 'Please select a hall';
if (empty($booking_date)) $errors[] = 'Please select a date';
if (empty($start_time)) $errors[] = 'Please select start time';
if (empty($end_time)) $errors[] = 'Please select end time';
if (empty($event_title)) $errors[] = 'Please enter event title';
if (empty($booker_name)) $errors[] = 'Please enter your name';
if (empty($booker_email)) $errors[] = 'Please enter your email';
if (empty($booker_phone)) $errors[] = 'Please enter your phone number';

if (!filter_var($booker_email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address';
}

if ($start_time >= $end_time) {
    $errors[] = 'End time must be after start time';
}

// Check if date is not in the past
if (strtotime($booking_date) < strtotime(date('Y-m-d'))) {
    $errors[] = 'Cannot book for past dates';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Check availability again before inserting
    $sql = "SELECT COUNT(*) as conflict_count 
            FROM accommodation_hall_bookings 
            WHERE hall_id = ? 
            AND booking_date = ? 
            AND status NOT IN ('cancelled', 'rejected')
            AND (
                (start_time < ? AND end_time > ?) 
                OR (start_time < ? AND end_time > ?) 
                OR (start_time >= ? AND end_time <= ?)
            )";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $hall_id, 
        $booking_date, 
        $end_time, $start_time,
        $end_time, $end_time,
        $start_time, $end_time
    ]);
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['conflict_count'] > 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Sorry, this time slot is no longer available. Please select a different time.'
        ]);
        exit;
    }
    
    // Generate booking reference
    $booking_reference = 'HB' . date('Ymd') . strtoupper(substr(uniqid(), -6));
    
    // Insert booking
    $sql = "INSERT INTO accommodation_hall_bookings 
            (hall_id, booking_reference, booking_date, start_time, end_time, 
             event_title, booker_name, booker_email, booker_phone, booker_department,
             expected_attendees, special_requirements, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $hall_id, $booking_reference, $booking_date, $start_time, $end_time,
        $event_title, $booker_name, $booker_email, $booker_phone, $booker_department,
        $attendees, $requirements
    ]);
    
    // Get hall name for confirmation
    $stmt = $pdo->prepare("SELECT hall_name FROM accommodation_halls WHERE id = ?");
    $stmt->execute([$hall_id]);
    $hall = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $formatted_date = date('F j, Y', strtotime($booking_date));
    $formatted_start = date('g:i A', strtotime($start_time));
    $formatted_end = date('g:i A', strtotime($end_time));
    
    echo json_encode([
        'success' => true,
        'message' => 'Your booking request has been submitted successfully!',
        'booking_reference' => $booking_reference,
        'details' => [
            'hall_name' => $hall['hall_name'] ?? 'Hall',
            'date' => $formatted_date,
            'time' => $formatted_start . ' - ' . $formatted_end,
            'event' => $event_title
        ]
    ]);
    
} catch (Exception $e) {
    error_log('Error submitting hall booking: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while processing your request. Please try again.']);
}
