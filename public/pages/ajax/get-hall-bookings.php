<?php
/**
 * AJAX endpoint to get existing bookings for a specific date/hall
 */

header('Content-Type: application/json');

include_once '../../includes/initial.php';

$date = $_GET['date'] ?? '';
$hall_id = $_GET['hall_id'] ?? null;

if (empty($date)) {
    echo json_encode(['success' => false, 'message' => 'Date is required']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    $sql = "SELECT hb.booking_reference, hb.event_title, hb.booker_name, hb.start_time, hb.end_time, 
                   hb.status, h.hall_name
            FROM accommodation_hall_bookings hb
            JOIN accommodation_halls h ON hb.hall_id = h.id
            WHERE hb.booking_date = ? 
            AND hb.status NOT IN ('cancelled', 'rejected')";
    
    $params = [$date];
    
    if ($hall_id) {
        $sql .= " AND hb.hall_id = ?";
        $params[] = $hall_id;
    }
    
    $sql .= " ORDER BY hb.start_time";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $formatted_date = date('F j, Y', strtotime($date));
    
    echo json_encode([
        'success' => true,
        'has_bookings' => count($bookings) > 0,
        'bookings' => $bookings,
        'formatted_date' => $formatted_date,
        'count' => count($bookings)
    ]);
    
} catch (Exception $e) {
    error_log('Error fetching date bookings: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error fetching bookings']);
}
