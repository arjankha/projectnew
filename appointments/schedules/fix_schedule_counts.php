<?php
require_once '../../config/config.php';

echo "<h1>🔧 Schedule Counts Accuracy Fix</h1>";
echo "<p>This tool will update all doctor_schedules records to have accurate total_slots and available_slots based on actual appointment_slots data.</p>";

try {
    $pdo = getDatabaseConnection();
    
    echo "<h2>📊 Current Status Analysis</h2>";
    
    // Get all schedules and compare with actual slot data
    $analysis_query = "
        SELECT 
            ds.id as schedule_id,
            CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
            d.name as department_name,
            ds.schedule_date,
            -- Current values in doctor_schedules table  
            ds.total_slots as old_total_slots,
            ds.available_slots as old_available_slots,
            -- Actual counts from appointment_slots table
            COUNT(slots.id) as actual_total_slots,
            SUM(CASE WHEN slots.status = 'available' THEN 1 ELSE 0 END) as actual_available_slots,
            SUM(CASE WHEN slots.status = 'booked' THEN 1 ELSE 0 END) as actual_booked_slots,
            SUM(CASE WHEN slots.status = 'blocked' THEN 1 ELSE 0 END) as actual_blocked_slots,
            -- Identify discrepancies
            (ds.total_slots != COUNT(slots.id)) as total_mismatch,
            (ds.available_slots != SUM(CASE WHEN slots.status = 'available' THEN 1 ELSE 0 END)) as available_mismatch
        FROM doctor_schedules ds
        LEFT JOIN employees e ON ds.doctor_id = e.id
        LEFT JOIN departments d ON ds.department_id = d.id
        LEFT JOIN appointment_slots slots ON ds.id = slots.schedule_id
        GROUP BY ds.id, ds.doctor_id, ds.department_id, ds.schedule_date, ds.total_slots, ds.available_slots, e.first_name, e.last_name, d.name
        ORDER BY ds.schedule_date DESC
    ";
    
    $analysis_stmt = $pdo->query($analysis_query);
    $schedules = $analysis_stmt->fetchAll();
    
    $total_schedules = count($schedules);
    $mismatched_schedules = 0;
    $updates_needed = [];
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 2rem;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>Schedule ID</th><th>Doctor</th><th>Date</th><th>Old Total</th><th>Actual Total</th><th>Old Available</th><th>Actual Available</th><th>Status</th>";
    echo "</tr>";
    
    foreach ($schedules as $schedule) {
        $has_mismatch = $schedule['total_mismatch'] || $schedule['available_mismatch'];
        if ($has_mismatch) {
            $mismatched_schedules++;
            $updates_needed[] = $schedule;
        }
        
        $row_class = $has_mismatch ? 'background: #ffebee;' : 'background: #e8f5e8;';
        $status = $has_mismatch ? '❌ MISMATCH' : '✅ ACCURATE';
        
        echo "<tr style='$row_class'>";
        echo "<td>{$schedule['schedule_id']}</td>";
        echo "<td>{$schedule['doctor_name']}</td>";
        echo "<td>{$schedule['schedule_date']}</td>";
        echo "<td>{$schedule['old_total_slots']}</td>";
        echo "<td>{$schedule['actual_total_slots']}</td>";
        echo "<td>{$schedule['old_available_slots']}</td>";
        echo "<td>{$schedule['actual_available_slots']}</td>";
        echo "<td>$status</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>📈 Summary</h3>";
    echo "<ul>";
    echo "<li><strong>Total schedules:</strong> $total_schedules</li>";
    echo "<li><strong>Accurate schedules:</strong> " . ($total_schedules - $mismatched_schedules) . "</li>";
    echo "<li><strong>Mismatched schedules:</strong> $mismatched_schedules</li>";
    echo "<li><strong>Accuracy rate:</strong> " . round((($total_schedules - $mismatched_schedules) / $total_schedules) * 100, 1) . "%</li>";
    echo "</ul>";
    
    if ($mismatched_schedules > 0) {
        echo "<h2>🔄 Fixing Mismatched Records</h2>";
        
        $update_stmt = $pdo->prepare("
            UPDATE doctor_schedules 
            SET total_slots = ?, available_slots = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $fixed_count = 0;
        foreach ($updates_needed as $schedule) {
            try {
                $success = $update_stmt->execute([
                    $schedule['actual_total_slots'],
                    $schedule['actual_available_slots'],
                    $schedule['schedule_id']
                ]);
                
                if ($success) {
                    echo "<p>✅ Fixed schedule #{$schedule['schedule_id']} - {$schedule['doctor_name']} ({$schedule['schedule_date']})</p>";
                    $fixed_count++;
                } else {
                    echo "<p>❌ Failed to fix schedule #{$schedule['schedule_id']}</p>";
                }
            } catch (Exception $e) {
                echo "<p>❌ Error fixing schedule #{$schedule['schedule_id']}: {$e->getMessage()}</p>";
            }
        }
        
        echo "<h3>✨ Fix Results</h3>";
        echo "<p><strong>Successfully fixed:</strong> $fixed_count out of $mismatched_schedules mismatched records</p>";
        
        if ($fixed_count == $mismatched_schedules) {
            echo "<div style='background: #e8f5e8; padding: 1rem; border-radius: 5px; color: green;'>";
            echo "<strong>🎉 All schedule counts have been fixed!</strong><br>";
            echo "The schedule cards should now display 100% accurate slot counts.";
            echo "</div>";
        }
    } else {
        echo "<div style='background: #e8f5e8; padding: 1rem; border-radius: 5px; color: green;'>";
        echo "<strong>🎉 All schedules are already accurate!</strong><br>";
        echo "No fixes needed. Your schedule counts are perfect.";
        echo "</div>";
    }
    
    echo "<h2>🔧 Preventive Maintenance</h2>";
    echo "<p>To prevent future mismatches, we recommend:</p>";
    echo "<ul>";
    echo "<li>Using the updated AJAX system that calculates counts dynamically</li>";
    echo "<li>Removing redundant available_slots updates from booking process</li>";
    echo "<li>Running this fix tool periodically if needed</li>";
    echo "</ul>";
    
    echo "<div style='margin-top: 2rem; padding: 1rem; background: #f0f8ff; border-radius: 5px;'>";
    echo "<strong>✅ Schedule accuracy verification complete!</strong><br>";
    echo "<a href='index.php' class='btn btn-primary' style='color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 5px; background: #007bff; display: inline-block; margin-top: 0.5rem;'>← Back to Schedules</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #ffebee; color: red; padding: 1rem; border-radius: 5px;'>";
    echo "<strong>❌ Database Error:</strong> " . $e->getMessage();
    echo "</div>";
}
?>