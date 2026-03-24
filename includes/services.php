<?php
/**
 * Shared Services Layer
 * 
 * This file contains all business logic that can be used by:
 * - Web (Desktop) pages
 * - Mobile PWA pages  
 * - API endpoints
 * 
 * SINGLE SOURCE OF TRUTH - All logic changes happen here only!
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/settings_helper.php';

/**
 * Patient Service - All patient-related operations
 */
class PatientService {
    private $pdo;
    
    public function __construct($pdo = null) {
        $this->pdo = $pdo ?? getDatabaseConnection();
    }
    
    /**
     * Get patient by ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM patients WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get patient by patient_id code (e.g., MM-0001)
     */
    public function getByCode($code) {
        $stmt = $this->pdo->prepare("SELECT * FROM patients WHERE patient_id = ?");
        $stmt->execute([$code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Search patients
     */
    public function search($query, $limit = 20) {
        $search = "%{$query}%";
        $stmt = $this->pdo->prepare("
            SELECT id, patient_id, full_name, phone, email, date_of_birth, gender
            FROM patients 
            WHERE full_name LIKE ? OR phone LIKE ? OR patient_id LIKE ? OR email LIKE ?
            ORDER BY full_name ASC
            LIMIT ?
        ");
        $stmt->execute([$search, $search, $search, $search, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Create new patient with user account
     */
    public function create($data) {
        $this->pdo->beginTransaction();
        
        try {
            // Generate patient ID
            $prefix = getSetting('patient_prefix', 'MM');
            $stmt = $this->pdo->query("SELECT MAX(CAST(SUBSTRING(patient_id, LENGTH('$prefix-') + 1) AS UNSIGNED)) as max_num FROM patients WHERE patient_id LIKE '$prefix-%'");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $nextNum = ($result['max_num'] ?? 0) + 1;
            $patientId = $prefix . '-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
            
            // Insert patient
            $stmt = $this->pdo->prepare("
                INSERT INTO patients (patient_id, full_name, phone, email, date_of_birth, gender, address, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $patientId,
                $data['full_name'],
                $data['phone'],
                $data['email'] ?? null,
                $data['date_of_birth'] ?? null,
                $data['gender'] ?? null,
                $data['address'] ?? null
            ]);
            $patientDbId = $this->pdo->lastInsertId();
            
            // Create user account if password provided
            if (!empty($data['password'])) {
                // Get or create patient role
                $stmt = $this->pdo->prepare("SELECT id FROM roles WHERE name = 'patient'");
                $stmt->execute();
                $role = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$role) {
                    $stmt = $this->pdo->prepare("INSERT INTO roles (name, description, created_at) VALUES ('patient', 'Patient Portal User', NOW())");
                    $stmt->execute();
                    $roleId = $this->pdo->lastInsertId();
                } else {
                    $roleId = $role['id'];
                }
                
                // Create user
                $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $data['full_name'])[0])) . $patientDbId;
                $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
                
                $stmt = $this->pdo->prepare("
                    INSERT INTO users (username, password, full_name, email, phone, role_id, patient_id, is_active, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                ");
                $stmt->execute([
                    $username,
                    $hashedPassword,
                    $data['full_name'],
                    $data['email'] ?? null,
                    $data['phone'],
                    $roleId,
                    $patientDbId
                ]);
            }
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'patient_id' => $patientDbId,
                'patient_code' => $patientId
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("PatientService::create error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Update patient
     */
    public function update($id, $data) {
        $fields = [];
        $values = [];
        
        $allowedFields = ['full_name', 'phone', 'email', 'date_of_birth', 'gender', 'address', 'blood_group', 'emergency_contact'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            return ['success' => false, 'error' => 'No fields to update'];
        }
        
        $values[] = $id;
        
        $stmt = $this->pdo->prepare("UPDATE patients SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = ?");
        $stmt->execute($values);
        
        return ['success' => true];
    }
}

/**
 * Appointment Service - All appointment-related operations
 */
class AppointmentService {
    private $pdo;
    
    public function __construct($pdo = null) {
        $this->pdo = $pdo ?? getDatabaseConnection();
    }
    
    /**
     * Get appointments for a patient
     */
    public function getByPatient($patientId, $status = null, $limit = 50) {
        $sql = "
            SELECT a.*, 
                   d.name as doctor_name,
                   dep.name as department_name,
                   at.name as appointment_type
            FROM opd_appointments a
            LEFT JOIN doctors d ON a.doctor_id = d.id
            LEFT JOIN departments dep ON a.department_id = dep.id
            LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
            WHERE a.patient_id = ?
        ";
        
        $params = [$patientId];
        
        if ($status) {
            $sql .= " AND a.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT ?";
        $params[] = $limit;
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get upcoming appointments for a patient
     */
    public function getUpcoming($patientId, $limit = 5) {
        $stmt = $this->pdo->prepare("
            SELECT a.*, 
                   d.name as doctor_name,
                   dep.name as department_name
            FROM opd_appointments a
            LEFT JOIN doctors d ON a.doctor_id = d.id
            LEFT JOIN departments dep ON a.department_id = dep.id
            WHERE a.patient_id = ? 
              AND a.appointment_date >= CURDATE()
              AND a.status IN ('scheduled', 'confirmed')
            ORDER BY a.appointment_date ASC, a.appointment_time ASC
            LIMIT ?
        ");
        $stmt->execute([$patientId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get single appointment with details
     */
    public function getById($id, $patientId = null) {
        $sql = "
            SELECT a.*, 
                   d.name as doctor_name, d.qualification, d.specialization,
                   dep.name as department_name,
                   at.name as appointment_type,
                   p.full_name as patient_name, p.patient_id as patient_code, p.phone as patient_phone
            FROM opd_appointments a
            LEFT JOIN doctors d ON a.doctor_id = d.id
            LEFT JOIN departments dep ON a.department_id = dep.id
            LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
            LEFT JOIN patients p ON a.patient_id = p.id
            WHERE a.id = ?
        ";
        
        $params = [$id];
        
        // If patientId provided, ensure patient can only see their own
        if ($patientId) {
            $sql .= " AND a.patient_id = ?";
            $params[] = $patientId;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Create new appointment
     */
    public function create($data) {
        try {
            // Validate required fields
            $required = ['patient_id', 'doctor_id', 'department_id', 'appointment_date', 'appointment_time'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return ['success' => false, 'error' => "Missing required field: $field"];
                }
            }
            
            // Check for conflicts
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM opd_appointments 
                WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? 
                AND status NOT IN ('cancelled', 'no_show')
            ");
            $stmt->execute([$data['doctor_id'], $data['appointment_date'], $data['appointment_time']]);
            if ($stmt->fetchColumn() > 0) {
                return ['success' => false, 'error' => 'This time slot is already booked'];
            }
            
            // Generate token number
            $stmt = $this->pdo->prepare("
                SELECT COALESCE(MAX(token_number), 0) + 1 
                FROM opd_appointments 
                WHERE doctor_id = ? AND appointment_date = ?
            ");
            $stmt->execute([$data['doctor_id'], $data['appointment_date']]);
            $tokenNumber = $stmt->fetchColumn();
            
            // Insert appointment
            $stmt = $this->pdo->prepare("
                INSERT INTO opd_appointments 
                (patient_id, doctor_id, department_id, appointment_type_id, appointment_date, appointment_time, 
                 token_number, status, notes, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'scheduled', ?, NOW())
            ");
            $stmt->execute([
                $data['patient_id'],
                $data['doctor_id'],
                $data['department_id'],
                $data['appointment_type_id'] ?? null,
                $data['appointment_date'],
                $data['appointment_time'],
                $tokenNumber,
                $data['notes'] ?? null
            ]);
            
            $appointmentId = $this->pdo->lastInsertId();
            
            return [
                'success' => true,
                'appointment_id' => $appointmentId,
                'token_number' => $tokenNumber
            ];
            
        } catch (Exception $e) {
            error_log("AppointmentService::create error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to create appointment'];
        }
    }
    
    /**
     * Cancel appointment
     */
    public function cancel($id, $patientId = null, $reason = null) {
        $sql = "UPDATE opd_appointments SET status = 'cancelled', cancelled_at = NOW()";
        $params = [];
        
        if ($reason) {
            $sql .= ", cancellation_reason = ?";
            $params[] = $reason;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $id;
        
        if ($patientId) {
            $sql .= " AND patient_id = ?";
            $params[] = $patientId;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return ['success' => $stmt->rowCount() > 0];
    }
    
    /**
     * Get available time slots for a doctor on a date
     */
    public function getAvailableSlots($doctorId, $date) {
        // Get doctor's schedule for this day
        $dayOfWeek = strtolower(date('l', strtotime($date)));
        
        $stmt = $this->pdo->prepare("
            SELECT start_time, end_time, slot_duration
            FROM doctor_schedules 
            WHERE doctor_id = ? AND day_of_week = ? AND is_active = 1
        ");
        $stmt->execute([$doctorId, $dayOfWeek]);
        $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$schedule) {
            return ['available' => false, 'slots' => [], 'message' => 'Doctor not available on this day'];
        }
        
        // Generate time slots
        $slotDuration = $schedule['slot_duration'] ?? 15;
        $slots = [];
        $current = strtotime($schedule['start_time']);
        $end = strtotime($schedule['end_time']);
        
        while ($current < $end) {
            $slots[] = date('H:i:s', $current);
            $current += $slotDuration * 60;
        }
        
        // Get booked slots
        $stmt = $this->pdo->prepare("
            SELECT appointment_time FROM opd_appointments 
            WHERE doctor_id = ? AND appointment_date = ? AND status NOT IN ('cancelled', 'no_show')
        ");
        $stmt->execute([$doctorId, $date]);
        $booked = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Filter available slots
        $available = array_values(array_diff($slots, $booked));
        
        return [
            'available' => true,
            'slots' => $available,
            'booked' => $booked
        ];
    }
}

/**
 * Doctor Service
 */
class DoctorService {
    private $pdo;
    
    public function __construct($pdo = null) {
        $this->pdo = $pdo ?? getDatabaseConnection();
    }
    
    /**
     * Get all active doctors
     */
    public function getAll($departmentId = null) {
        $sql = "
            SELECT d.*, dep.name as department_name
            FROM doctors d
            LEFT JOIN departments dep ON d.department_id = dep.id
            WHERE d.is_active = 1
        ";
        
        $params = [];
        if ($departmentId) {
            $sql .= " AND d.department_id = ?";
            $params[] = $departmentId;
        }
        
        $sql .= " ORDER BY d.name ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get doctor by ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("
            SELECT d.*, dep.name as department_name
            FROM doctors d
            LEFT JOIN departments dep ON d.department_id = dep.id
            WHERE d.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get doctor's schedule
     */
    public function getSchedule($doctorId) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM doctor_schedules 
            WHERE doctor_id = ? AND is_active = 1
            ORDER BY FIELD(day_of_week, 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday')
        ");
        $stmt->execute([$doctorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

/**
 * Auth Service
 */
class AuthService {
    private $pdo;
    
    public function __construct($pdo = null) {
        $this->pdo = $pdo ?? getDatabaseConnection();
    }
    
    /**
     * Login patient
     */
    public function loginPatient($phone, $password) {
        $stmt = $this->pdo->prepare("
            SELECT u.*, r.name as role_name, p.id as patient_db_id, p.patient_id as patient_code,
                   p.full_name as patient_name, p.phone as patient_phone
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            LEFT JOIN patients p ON u.patient_id = p.id
            WHERE (u.username = ? OR u.phone = ?) AND u.is_active = 1
        ");
        $stmt->execute([$phone, $phone]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'error' => 'Invalid credentials'];
        }
        
        if ($user['role_name'] !== 'patient') {
            return ['success' => false, 'error' => 'Please use admin portal for staff login'];
        }
        
        // Update last login
        $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
        
        return [
            'success' => true,
            'user_id' => $user['id'],
            'patient_id' => $user['patient_db_id'],
            'patient_code' => $user['patient_code'],
            'patient_name' => $user['patient_name'] ?? $user['full_name'],
            'patient_phone' => $user['patient_phone'] ?? $user['phone'],
            'role' => 'patient'
        ];
    }
    
    /**
     * Login employee/staff
     */
    public function loginEmployee($username, $password) {
        $stmt = $this->pdo->prepare("
            SELECT u.*, r.name as role_name
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            WHERE (u.username = ? OR u.email = ?) AND u.is_active = 1
        ");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'error' => 'Invalid credentials'];
        }
        
        if ($user['role_name'] === 'patient') {
            return ['success' => false, 'error' => 'Please use patient portal'];
        }
        
        // Update last login
        $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
        
        return [
            'success' => true,
            'user_id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role_name'],
            'role_id' => $user['role_id']
        ];
    }
}

/**
 * Department Service
 */
class DepartmentService {
    private $pdo;
    
    public function __construct($pdo = null) {
        $this->pdo = $pdo ?? getDatabaseConnection();
    }
    
    /**
     * Get all active departments
     */
    public function getAll() {
        $stmt = $this->pdo->query("SELECT * FROM departments WHERE is_active = 1 ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get department by ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM departments WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

/**
 * Service/Package Service
 * Handles services and health packages for app booking
 */
class ServicePackageService {
    private $pdo;
    
    public function __construct($pdo = null) {
        $this->pdo = $pdo ?? getDatabaseConnection();
    }
    
    /**
     * Get packages available for app booking
     * Filters by patient gender and age if provided
     */
    public function getPackagesForApp($patientGender = null, $patientAge = null) {
        $sql = "
            SELECT s.id, s.name, s.code, s.description, s.fee_amount as price,
                   s.package_total_value,
                   (s.package_total_value - s.fee_amount) as savings,
                   s.target_gender, s.target_age_from, s.target_age_to,
                   s.is_featured, s.package_image,
                   sg.name as service_group, d.name as division,
                   (SELECT COUNT(*) FROM package_services ps WHERE ps.package_id = s.id) as test_count
            FROM services s
            LEFT JOIN service_groups sg ON s.service_group_id = sg.id
            LEFT JOIN divisions d ON sg.division_id = d.id
            WHERE s.is_package = 1 
              AND s.allow_app_booking = 1 
              AND s.status = 'active'
        ";
        
        $params = [];
        
        // Filter by gender
        if ($patientGender) {
            $sql .= " AND (s.target_gender = 'all' OR s.target_gender = ?)";
            $params[] = strtolower($patientGender);
        }
        
        // Filter by age
        if ($patientAge !== null) {
            $sql .= " AND (s.target_age_from IS NULL OR s.target_age_from <= ?)";
            $sql .= " AND (s.target_age_to IS NULL OR s.target_age_to >= ?)";
            $params[] = $patientAge;
            $params[] = $patientAge;
        }
        
        $sql .= " ORDER BY s.is_featured DESC, s.name ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get featured packages for app homepage
     */
    public function getFeaturedPackages($limit = 5) {
        $sql = "
            SELECT s.id, s.name, s.code, s.description, s.fee_amount as price,
                   s.package_total_value,
                   (s.package_total_value - s.fee_amount) as savings,
                   s.target_gender, s.target_age_from, s.target_age_to,
                   s.is_featured, s.package_image, sg.name as service_group,
                   (SELECT COUNT(*) FROM package_services ps WHERE ps.package_id = s.id) as test_count
            FROM services s
            LEFT JOIN service_groups sg ON s.service_group_id = sg.id
            WHERE s.is_package = 1 
              AND s.allow_app_booking = 1 
              AND s.status = 'active'
              AND s.is_featured = 1
            ORDER BY s.name ASC
            LIMIT ?
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get recommended packages for a patient (based on gender and age)
     */
    public function getRecommendedPackages($patientGender = null, $patientAge = null, $limit = 4) {
        $sql = "
            SELECT s.id, s.name, s.code, s.description, s.fee_amount as price,
                   s.package_total_value,
                   (s.package_total_value - s.fee_amount) as savings,
                   s.target_gender, s.target_age_from, s.target_age_to,
                   s.is_featured, s.package_image, sg.name as service_group,
                   (SELECT COUNT(*) FROM package_services ps WHERE ps.package_id = s.id) as test_count
            FROM services s
            LEFT JOIN service_groups sg ON s.service_group_id = sg.id
            WHERE s.is_package = 1 
              AND s.allow_app_booking = 1 
              AND s.status = 'active'
        ";
        
        $params = [];
        
        // Filter by gender
        if ($patientGender) {
            $sql .= " AND (s.target_gender = 'all' OR s.target_gender = ?)";
            $params[] = strtolower($patientGender);
        }
        
        // Filter by age
        if ($patientAge !== null) {
            $sql .= " AND (s.target_age_from IS NULL OR s.target_age_from <= ?)";
            $sql .= " AND (s.target_age_to IS NULL OR s.target_age_to >= ?)";
            $params[] = $patientAge;
            $params[] = $patientAge;
        }
        
        // Prioritize featured packages, then by name
        $sql .= " ORDER BY s.is_featured DESC, s.name ASC";
        $sql .= " LIMIT " . (int)$limit;
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get package details with included services
     */
    public function getPackageDetails($packageId) {
        // Get package info
        $stmt = $this->pdo->prepare("
            SELECT s.id, s.name, s.code, s.description, s.instructions, s.fee_amount as price,
                   s.package_total_value,
                   (s.package_total_value - s.fee_amount) as savings,
                   s.target_gender, s.target_age_from, s.target_age_to,
                   s.is_featured, s.package_image, s.allow_app_booking,
                   sg.name as service_group, d.name as division
            FROM services s
            LEFT JOIN service_groups sg ON s.service_group_id = sg.id
            LEFT JOIN divisions d ON sg.division_id = d.id
            WHERE s.id = ? AND s.is_package = 1
        ");
        $stmt->execute([$packageId]);
        $package = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$package) {
            return null;
        }
        
        // Get included services
        $servicesStmt = $this->pdo->prepare("
            SELECT ps.quantity, s.id, s.name, s.code, s.fee_amount as price,
                   s.instructions,
                   (ps.quantity * s.fee_amount) as subtotal,
                   sg.name as group_name
            FROM package_services ps
            JOIN services s ON ps.service_id = s.id
            LEFT JOIN service_groups sg ON s.service_group_id = sg.id
            WHERE ps.package_id = ?
            ORDER BY ps.display_order, s.name
        ");
        $servicesStmt->execute([$packageId]);
        $package['services'] = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $package;
    }
    
    /**
     * Get services available for app booking (non-packages)
     */
    public function getServicesForApp($serviceGroupId = null) {
        $sql = "
            SELECT s.id, s.name, s.code, s.description, s.fee_amount as price,
                   sg.name as service_group, d.name as division
            FROM services s
            LEFT JOIN service_groups sg ON s.service_group_id = sg.id
            LEFT JOIN divisions d ON sg.division_id = d.id
            WHERE s.is_package = 0 
              AND s.allow_app_booking = 1 
              AND s.status = 'active'
        ";
        
        $params = [];
        if ($serviceGroupId) {
            $sql .= " AND s.service_group_id = ?";
            $params[] = $serviceGroupId;
        }
        
        $sql .= " ORDER BY sg.name, s.name ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get service groups with service counts
     */
    public function getServiceGroups() {
        $stmt = $this->pdo->query("
            SELECT sg.id, sg.name, d.name as division,
                   COUNT(s.id) as service_count
            FROM service_groups sg
            LEFT JOIN divisions d ON sg.division_id = d.id
            LEFT JOIN services s ON s.service_group_id = sg.id 
                AND s.status = 'active' AND s.allow_app_booking = 1 AND s.is_package = 0
            WHERE sg.status = 'active'
            GROUP BY sg.id
            HAVING service_count > 0
            ORDER BY d.name, sg.name
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
