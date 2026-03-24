<?php
/**
 * AJAX endpoint to check hall availability for a specific date and time
 */

header('Content-Type: application/json');

include_once '../../includes/initial.php';

$hall_id = $_GET['hall_id'] ?? '';
$date = $_GET['date'] ?? '';
$start_time = $_GET['start_time'] ?? '';
$end_time = $_GET['end_time'] ?? '';

if (empty($hall_id) || empty($date) || empty($start_time) || empty($end_time)) {
    echo json_encode(['available' => false, 'message' => 'All fields are required']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Check for overlapping bookings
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
        $date, 
        $end_time, $start_time,  // New booking overlaps existing
        $end_time, $end_time,    // New end time falls within existing
        $start_time, $end_time   // Existing booking is within new booking
    ]);
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['conflict_count'] > 0) {
        // Get conflicting bookings
        $sql = "SELECT booking_reference, event_title, start_time, end_time 
                FROM accommodation_hall_bookings 
                WHERE hall_id = ? 
                AND booking_date = ? 
                AND status NOT IN ('cancelled', 'rejected')
                AND (
                    (start_time < ? AND end_time > ?) 
                    OR (start_time < ? AND end_time > ?) 
                    OR (start_time >= ? AND end_time <= ?)
                )
                ORDER BY start_time";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $hall_id, 
            $date, 
            $end_time, $start_time,
            $end_time, $end_time,
            $start_time, $end_time
        ]);
        $conflicts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'available' => false, 
            'message' => 'This time slot conflicts with existing bookings',
            'conflicts' => $conflicts
        ]);
    } else {
        echo json_encode(['available' => true, 'message' => 'Time slot is available']);
    }
    
} catch (Exception $e) {
    error_log('Error checking availability: ' . $e->getMessage());
    echo json_encode(['available' => false, 'message' => 'Error checking availability']);
}
