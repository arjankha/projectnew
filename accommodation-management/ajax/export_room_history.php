<?php
/**
 * Export Room Occupancy History to Excel/CSV/PDF
 */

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
    die('Unauthorized');
}

// Check permission to view occupancy
if (!checkUserPermission('accommodation.view_occupancy')) {
    http_response_code(403);
    die('Forbidden');
}

$export_type = $_GET['export'] ?? 'excel';

try {
    $pdo = getDatabaseConnection();
    
    // Get filter values (same as the main page)
    $filter_building = $_GET['building'] ?? '';
    $filter_room = $_GET['room'] ?? '';
    $filter_status = $_GET['status'] ?? '';
    $filter_type = $_GET['type'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    $search = $_GET['search'] ?? '';
    
    // Main query to get room-wise booking history with billing info
    $query = "
        SELECT 
            r.room_number,
            bld.name as building_name,
            f.floor_name,
            c.name as category_name,
            CASE 
                WHEN b.booking_type = 'employee' THEN e.full_name
                WHEN b.booking_type = 'student' THEN CONCAT(s.first_name, ' ', COALESCE(s.last_name, ''))
                WHEN b.booking_type = 'guest' THEN b.guest_name
            END as occupant_name,
            b.booking_type,
            CASE 
                WHEN b.booking_type = 'employee' THEN e.phone
                WHEN b.booking_type = 'guest' THEN b.guest_contact
            END as occupant_phone,
            b.check_in_date,
            b.check_out_date,
            CASE 
                WHEN b.check_out_date IS NOT NULL THEN DATEDIFF(b.check_out_date, b.check_in_date)
                WHEN b.booking_status = 'active' THEN DATEDIFF(CURDATE(), b.check_in_date)
                ELSE DATEDIFF(CURDATE(), b.check_in_date)
            END as duration_days,
            b.booking_status,
            COALESCE(b.base_rate, c.base_rate, 0) as monthly_rate,
            b.notes
        FROM accommodation_bookings b
        INNER JOIN accommodation_rooms r ON b.room_id = r.id
        LEFT JOIN buildings bld ON r.building_id = bld.id
        LEFT JOIN floors f ON r.floor_id = f.id
        LEFT JOIN accommodation_categories c ON r.category_id = c.id
        LEFT JOIN employees e ON b.booking_type = 'employee' AND b.employee_id = e.id
        LEFT JOIN academic_students s ON b.booking_type = 'student' AND b.student_id = s.id
        WHERE r.is_active = 1
    ";
    
    $params = [];
    
    if ($filter_building) {
        $query .= " AND r.building_id = ?";
        $params[] = $filter_building;
    }
    
    if ($filter_room) {
        $query .= " AND r.id = ?";
        $params[] = $filter_room;
    }
    
    if ($filter_status) {
        $query .= " AND b.booking_status = ?";
        $params[] = $filter_status;
    }
    
    if ($filter_type) {
        $query .= " AND b.booking_type = ?";
        $params[] = $filter_type;
    }
    
    if ($date_from) {
        $query .= " AND b.check_in_date >= ?";
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $query .= " AND (b.check_out_date <= ? OR (b.check_out_date IS NULL AND b.check_in_date <= ?))";
        $params[] = $date_to;
        $params[] = $date_to;
    }
    
    if ($search) {
        $query .= " AND (
            e.full_name LIKE ? OR 
            CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR 
            b.guest_name LIKE ? OR 
            r.room_number LIKE ?
        )";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $query .= " ORDER BY r.room_number, b.check_in_date DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get billing info for each booking via a separate query
    // (For simplicity, we'll include monthly rate in export - detailed billing can be viewed in the UI)
    
    if ($export_type === 'excel' || $export_type === 'csv') {
        // Generate CSV (can be opened in Excel)
        $filename = 'room_occupancy_history_' . date('Y-m-d_His') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        $output = fopen('php://output', 'w');
        
        // Add BOM for Excel UTF-8 compatibility
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Header row
        fputcsv($output, [
            'Room Number',
            'Building',
            'Floor',
            'Category',
            'Occupant Name',
            'Type',
            'Phone',
            'Check-in Date',
            'Check-out Date',
            'Duration (Days)',
            'Status',
            'Monthly Rate (Rs.)',
            'Notes'
        ]);
        
        // Data rows
        foreach ($history as $row) {
            fputcsv($output, [
                $row['room_number'],
                $row['building_name'],
                $row['floor_name'],
                $row['category_name'] ?? 'N/A',
                $row['occupant_name'] ?? 'N/A',
                ucfirst($row['booking_type']),
                $row['occupant_phone'] ?? 'N/A',
                $row['check_in_date'] ? date('Y-m-d', strtotime($row['check_in_date'])) : '',
                $row['check_out_date'] ? date('Y-m-d', strtotime($row['check_out_date'])) : '',
                $row['duration_days'],
                ucfirst($row['booking_status']),
                number_format($row['monthly_rate'], 2),
                $row['notes'] ?? ''
            ]);
        }
        
        fclose($output);
        
    } elseif ($export_type === 'pdf') {
        // Generate a printable HTML page that can be saved as PDF
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Room Occupancy History - <?= date('Y-m-d') ?></title>
            <style>
                body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
                h1 { font-size: 18px; margin-bottom: 5px; }
                .subtitle { color: #666; margin-bottom: 20px; }
                table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f4f4f4; font-weight: bold; }
                tr:nth-child(even) { background-color: #f9f9f9; }
                .status-active { color: #28a745; font-weight: bold; }
                .status-completed { color: #6c757d; }
                .status-cancelled { color: #dc3545; }
                .text-right { text-align: right; }
                .footer { margin-top: 20px; font-size: 10px; color: #666; }
                @media print {
                    body { margin: 0; }
                    button { display: none; }
                }
            </style>
        </head>
        <body>
            <h1>Room Occupancy History Report</h1>
            <div class="subtitle">Generated on <?= date('F d, Y H:i:s') ?></div>
            
            <button onclick="window.print()" style="margin-bottom: 15px; padding: 8px 15px;">Print / Save as PDF</button>
            
            <table>
                <thead>
                    <tr>
                        <th>Room</th>
                        <th>Building</th>
                        <th>Occupant</th>
                        <th>Type</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Days</th>
                        <th>Status</th>
                        <th class="text-right">Rate/Month</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['room_number']) ?></td>
                        <td><?= htmlspecialchars($row['building_name']) ?><br><small><?= htmlspecialchars($row['floor_name']) ?></small></td>
                        <td><?= htmlspecialchars($row['occupant_name'] ?? 'N/A') ?></td>
                        <td><?= ucfirst($row['booking_type']) ?></td>
                        <td><?= $row['check_in_date'] ? date('M d, Y', strtotime($row['check_in_date'])) : '-' ?></td>
                        <td><?= $row['check_out_date'] ? date('M d, Y', strtotime($row['check_out_date'])) : '-' ?></td>
                        <td><?= $row['duration_days'] ?></td>
                        <td class="status-<?= $row['booking_status'] ?>"><?= ucfirst($row['booking_status']) ?></td>
                        <td class="text-right">Rs. <?= number_format($row['monthly_rate'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="footer">
                Total Records: <?= count($history) ?> | <?= APP_NAME ?? 'MyMediq HMIS' ?>
            </div>
        </body>
        </html>
        <?php
    }
    
} catch (Exception $e) {
    error_log('Error exporting room history: ' . $e->getMessage());
    die('Error generating export: ' . $e->getMessage());
}
?>
