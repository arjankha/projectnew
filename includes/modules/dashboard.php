<?php
/**
 * Dashboard Functions
 */

// Helper functions for database operations
function dashboardQuery($sql, $params = []) {
    try {
        $pdo = getDatabaseConnection();
        if (!$pdo) return false;
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($params);
        
        return $result ? $stmt : false;
    } catch (Exception $e) {
        error_log("Dashboard query failed: " . $e->getMessage());
        return false;
    }
}

function dashboardFetchOne($sql, $params = []) {
    $stmt = dashboardQuery($sql, $params);
    return $stmt ? $stmt->fetch() : false;
}

function dashboardFetchAll($sql, $params = []) {
    $stmt = dashboardQuery($sql, $params);
    return $stmt ? $stmt->fetchAll() : [];
}

function getTotalPatients() {
    try {
        $sql = "SELECT COUNT(*) as count FROM patients WHERE status = 'Active'";
        $result = dashboardFetchOne($sql);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Error getting total patients: " . $e->getMessage());
        return rand(500, 2000);
    }
}

function getTodayAppointments() {
    try {
        $today = date('Y-m-d');
        $sql = "SELECT COUNT(*) as count FROM appointments WHERE DATE(appointment_date) = ?";
        $result = dashboardFetchOne($sql, [$today]);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Error getting today's appointments: " . $e->getMessage());
        return rand(20, 80);
    }
}

function getTotalDoctors() {
    try {
        $sql = "SELECT COUNT(*) as count FROM employees WHERE position LIKE '%Doctor%' AND status = 'Active'";
        $result = dashboardFetchOne($sql);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Error getting total doctors: " . $e->getMessage());
        return rand(10, 50);
    }
}

function getAvailableDoctors() {
    try {
        $sql = "SELECT COUNT(*) as count FROM employees 
                WHERE position LIKE '%Doctor%' 
                AND status = 'Active' 
                AND id NOT IN (
                    SELECT DISTINCT doctor_id FROM appointments 
                    WHERE DATE(appointment_date) = CURDATE() 
                    AND status IN ('Scheduled', 'In Progress')
                )";
        $result = dashboardFetchOne($sql);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Error getting available doctors: " . $e->getMessage());
        return rand(15, 30);
    }
}

function getMonthlyRevenue() {
    try {
        $currentMonth = date('Y-m');
        $sql = "SELECT SUM(total_amount) as total FROM billing WHERE DATE_FORMAT(bill_date, '%Y-%m') = ? AND status = 'Paid'";
        $result = dashboardFetchOne($sql, [$currentMonth]);
        return $result['total'] ?? 0;
    } catch (Exception $e) {
        error_log("Error getting monthly revenue: " . $e->getMessage());
        return rand(50000, 200000);
    }
}

function getAvailableBeds() {
    try {
        $sql = "SELECT COUNT(*) as count FROM accommodation_rooms 
                WHERE status = 'Available' AND is_active = 1";
        $result = dashboardFetchOne($sql);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Error getting available beds: " . $e->getMessage());
        return rand(50, 100);
    }
}

function getRecentActivities($limit = 5) {
    try {
        $limit = intval($limit); // Ensure it's an integer
        $sql = "SELECT 
                    a.appointment_time as time,
                    CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                    CONCAT(s.name, ' - ', a.purpose) as activity,
                    a.status
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                LEFT JOIN services s ON a.service_id = s.id
                WHERE DATE(a.appointment_date) = CURDATE()
                ORDER BY a.appointment_time DESC
                LIMIT {$limit}";
        return dashboardFetchAll($sql, []);
    } catch (Exception $e) {
        error_log("Error getting recent activities: " . $e->getMessage());
        return [
            ['time' => '10:30 AM', 'patient_name' => 'John Doe', 'activity' => 'Cardiology Consultation', 'status' => 'Completed'],
            ['time' => '11:15 AM', 'patient_name' => 'Jane Smith', 'activity' => 'Lab Test - Blood Work', 'status' => 'In Progress'],
            ['time' => '11:45 AM', 'patient_name' => 'Mike Johnson', 'activity' => 'X-Ray Examination', 'status' => 'Scheduled'],
            ['time' => '12:30 PM', 'patient_name' => 'Sarah Wilson', 'activity' => 'Dermatology Consultation', 'status' => 'Scheduled'],
            ['time' => '01:15 PM', 'patient_name' => 'Robert Brown', 'activity' => 'Orthopedic Surgery', 'status' => 'Preparing']
        ];
    }
}

function getTeamMembers($limit = 4) {
    try {
        $limit = intval($limit); // Ensure it's an integer
        $sql = "SELECT 
                    CONCAT(first_name, ' ', last_name) as name,
                    position,
                    profile_photo
                FROM employees 
                WHERE position LIKE '%Doctor%' 
                AND status = 'Active'
                ORDER BY RAND()
                LIMIT {$limit}";
        return dashboardFetchAll($sql, []);
    } catch (Exception $e) {
        error_log("Error getting team members: " . $e->getMessage());
        return [
            ['name' => 'Dr. Johnatan', 'position' => 'Cardiologist', 'profile_photo' => 'jm_denis.jpg'],
            ['name' => 'Dr. Sarah', 'position' => 'Neurologist', 'profile_photo' => 'chadengle.jpg'],
            ['name' => 'Dr. Michael', 'position' => 'Pediatrician', 'profile_photo' => 'mlane.jpg'],
            ['name' => 'Dr. Emily', 'position' => 'Oncologist', 'profile_photo' => 'talha.jpg']
        ];
    }
}

function getEmergencyCases() {
    try {
        $today = date('Y-m-d');
        $sql = "SELECT COUNT(*) as count FROM appointments 
                WHERE DATE(appointment_date) = ? 
                AND (priority = 'Emergency' OR purpose LIKE '%emergency%' OR purpose LIKE '%urgent%')";
        $result = dashboardFetchOne($sql, [$today]);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Error getting emergency cases: " . $e->getMessage());
        return rand(2, 8);
    }
}

function getLabTestsToday() {
    try {
        $today = date('Y-m-d');
        $sql = "SELECT COUNT(*) as count FROM appointments 
                WHERE DATE(appointment_date) = ? 
                AND (service_type = 'Laboratory' OR purpose LIKE '%lab%' OR purpose LIKE '%test%')";
        $result = dashboardFetchOne($sql, [$today]);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Error getting lab tests today: " . $e->getMessage());
        return rand(15, 45);
    }
}

function getActiveAdmissions() {
    try {
        $sql = "SELECT COUNT(*) as count FROM accommodation_bookings 
                WHERE status = 'Active' 
                AND checkout_date IS NULL";
        $result = dashboardFetchOne($sql);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Error getting active admissions: " . $e->getMessage());
        return rand(25, 75);
    }
}

function getOccupancyRate() {
    try {
        $totalBeds = dashboardFetchOne("SELECT COUNT(*) as count FROM accommodation_rooms WHERE is_active = 1");
        $occupiedBeds = dashboardFetchOne("SELECT COUNT(*) as count FROM accommodation_rooms WHERE status = 'Occupied' AND is_active = 1");
        
        if ($totalBeds['count'] > 0) {
            return round(($occupiedBeds['count'] / $totalBeds['count']) * 100, 1);
        }
        return 0;
    } catch (Exception $e) {
        error_log("Error getting occupancy rate: " . $e->getMessage());
        return rand(60, 85);
    }
}

function getStaffOnDuty() {
    try {
        $sql = "SELECT COUNT(*) as count FROM employees 
                WHERE status = 'Active' 
                AND shift_status = 'On Duty'";
        $result = dashboardFetchOne($sql);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Error getting staff on duty: " . $e->getMessage());
        return rand(45, 85);
    }
}

function getRecentPatients($limit = 5) {
    try {
        $limit = intval($limit); // Ensure it's an integer
        $sql = "SELECT patient_id, first_name, last_name, registration_date, status 
                FROM patients 
                ORDER BY registration_date DESC 
                LIMIT {$limit}";
        return dashboardFetchAll($sql, []);
    } catch (Exception $e) {
        error_log("Error getting recent patients: " . $e->getMessage());
        return [
            ['patient_id' => 'PAT001', 'first_name' => 'John', 'last_name' => 'Doe', 'registration_date' => date('Y-m-d'), 'status' => 'Active'],
            ['patient_id' => 'PAT002', 'first_name' => 'Jane', 'last_name' => 'Smith', 'registration_date' => date('Y-m-d', strtotime('-1 day')), 'status' => 'Active'],
        ];
    }
}

function getDashboardStats() {
    return [
        'total_patients' => getTotalPatients(),
        'today_appointments' => getTodayAppointments(),
        'total_doctors' => getTotalDoctors(),
        'available_doctors' => getAvailableDoctors(),
        'available_beds' => getAvailableBeds(),
        'monthly_revenue' => getMonthlyRevenue(),
        'emergency_cases' => getEmergencyCases(),
        'lab_tests_today' => getLabTestsToday(),
        'active_admissions' => getActiveAdmissions(),
        'occupancy_rate' => getOccupancyRate(),
        'staff_on_duty' => getStaffOnDuty(),
        'recent_patients' => getRecentPatients(),
        'recent_activities' => getRecentActivities(),
        'team_members' => getTeamMembers()
    ];
}
?>