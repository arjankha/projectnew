<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config first to get all constants and functions
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/permission_check.php';

// Simple authentication check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check permission to view occupancy status
if (!checkUserPermission('accommodation.view_occupancy')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Check if floor_id is provided
if (!isset($_GET['floor_id']) || !is_numeric($_GET['floor_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Floor ID is required']);
    exit;
}

$floor_id = (int)$_GET['floor_id'];

try {
    $pdo = getDatabaseConnection();
    
    // Get rooms for the floor with current occupancy
    $roomsQuery = "
        SELECT 
            r.id,
            r.room_number,
            r.capacity,
            r.status,
            c.name as category_name,
            c.icon as category_icon,
            c.color as category_color,
            COALESCE(current_bookings.occupied_count, 0) as current_occupancy,
            (r.capacity - COALESCE(current_bookings.occupied_count, 0)) as available_spots
        FROM accommodation_rooms r
        LEFT JOIN accommodation_categories c ON r.category_id = c.id
        LEFT JOIN (
            SELECT room_id, COUNT(*) as occupied_count
            FROM accommodation_bookings 
            WHERE booking_status IN ('approved', 'active')
            GROUP BY room_id
        ) current_bookings ON r.id = current_bookings.room_id
        WHERE r.floor_id = ? AND r.is_active = 1
        ORDER BY r.room_number ASC
    ";
    
    $stmt = $pdo->prepare($roomsQuery);
    $stmt->execute([$floor_id]);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get occupants for each room
    $occupantsQuery = "
        SELECT 
            b.room_id,
            b.booking_type,
            CASE 
                WHEN b.booking_type = 'employee' THEN e.full_name
                WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', COALESCE(s.last_name, ''))
                WHEN b.booking_type = 'guest' THEN b.guest_name
            END as occupant_name,
            b.guest_contact as occupant_phone
        FROM accommodation_bookings b
        INNER JOIN accommodation_rooms r ON b.room_id = r.id
        LEFT JOIN employees e ON b.booking_type = 'employee' AND b.employee_id = e.id
        LEFT JOIN academic_students s ON b.booking_type = 'student' AND b.student_id = s.id
        WHERE r.floor_id = ? AND b.booking_status = 'active'
    ";
    $stmt = $pdo->prepare($occupantsQuery);
    $stmt->execute([$floor_id]);
    $occupants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group occupants by room_id
    $roomOccupants = [];
    foreach ($occupants as $occ) {
        if (!isset($roomOccupants[$occ['room_id']])) {
            $roomOccupants[$occ['room_id']] = [];
        }
        $roomOccupants[$occ['room_id']][] = $occ;
    }
    
    // Add occupants to each room
    foreach ($rooms as &$room) {
        $room['occupants'] = $roomOccupants[$room['id']] ?? [];
    }
    unset($room);
    
    // Get floor statistics
    $statsQuery = "
        SELECT 
            COUNT(*) as total_rooms,
            SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
            SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) as occupied,
            SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
            SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) as reserved
        FROM accommodation_rooms
        WHERE floor_id = ? AND is_active = 1
    ";
    
    $stmt = $pdo->prepare($statsQuery);
    $stmt->execute([$floor_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Calculate occupancy rate
    $stats['occupancy_rate'] = $stats['total_rooms'] > 0 ? 
        round(($stats['occupied'] / $stats['total_rooms']) * 100, 1) : 0;
    
    echo json_encode([
        'success' => true,
        'rooms' => $rooms,
        'stats' => $stats
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error loading rooms: ' . $e->getMessage()
    ]);
}