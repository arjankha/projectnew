<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config first to get all constants and functions
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/permission_check.php';

// Set JSON response header
header('Content-Type: application/json');

// Simple authentication check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check permission to view booking details (allow view_occupancy or approve_bookings)
if (!checkUserPermission('accommodation.view_occupancy') && !checkUserPermission('accommodation.approve_bookings')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Check if booking ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Booking ID is required']);
    exit;
}

$booking_id = (int)$_GET['id'];

try {
    $pdo = getDatabaseConnection();
    
    // Get booking details
    $query = "
        SELECT b.*, 
               r.room_number, r.capacity,
               bl.name as building_name, f.floor_name, rt.name as type_name,
               CASE 
                   WHEN b.booking_type = 'employee' THEN u.full_name
                   WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', COALESCE(s.middle_name, ''), ' ', s.last_name)
                   WHEN b.booking_type = 'guest' THEN b.guest_name
               END as occupant_name,
               CASE 
                   WHEN b.booking_type = 'employee' THEN u.email
                   WHEN b.booking_type = 'student' THEN s.email
                   WHEN b.booking_type = 'guest' THEN CONCAT('Contact: ', b.guest_contact)
               END as occupant_contact,
               CASE 
                   WHEN b.booking_type = 'employee' THEN u.phone
                   WHEN b.booking_type = 'student' THEN s.phone
                   WHEN b.booking_type = 'guest' THEN COALESCE(b.guest_company, 'N/A')
               END as additional_info,
               creator.full_name as requested_by_name,
               approver.full_name as approved_by_name
        FROM accommodation_bookings b
        JOIN accommodation_rooms r ON b.room_id = r.id
        JOIN buildings bl ON r.building_id = bl.id
        JOIN floors f ON r.floor_id = f.id
        JOIN accommodation_categories rt ON r.category_id = rt.id
        LEFT JOIN employees u ON b.employee_id = u.id
        LEFT JOIN academic_students s ON b.student_id = s.id
        LEFT JOIN users creator ON b.created_by = creator.id
        LEFT JOIN users approver ON b.approved_by = approver.id
        WHERE b.id = ?
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'booking' => $booking
    ]);
    
} catch (Exception $e) {
    error_log('Error fetching booking details: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>