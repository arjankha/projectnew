<?php
/**
 * Unified API - v1
 * 
 * SHARED BACKEND for both Web and Mobile PWA
 * Uses the services layer for all business logic
 * 
 * This API is the SINGLE SOURCE OF TRUTH for:
 * - Patient App (Mobile PWA)
 * - Admin Web Portal
 * - Staff Web Portal
 * 
 * Any business logic changes happen in /includes/services.php
 * Both web pages and this API use those same services
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

session_start();
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/settings_helper.php';
require_once __DIR__ . '/../../../includes/services.php';

$pdo = getDatabaseConnection();

// Initialize services (SAME services used by web pages!)
$patientService = new PatientService($pdo);
$appointmentService = new AppointmentService($pdo);
$doctorService = new DoctorService($pdo);
$authService = new AuthService($pdo);
$departmentService = new DepartmentService($pdo);
$servicePackageService = new ServicePackageService($pdo);

// Get request info
$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);

// Extract endpoint: /mymediq/app/api/v1/appointments/123 -> appointments, 123
preg_match('/\/api\/v1\/([a-zA-Z_-]+)(?:\/(\d+))?(?:\/([a-zA-Z_-]+))?/', $path, $matches);
$endpoint = $matches[1] ?? '';
$id = $matches[2] ?? null;
$action = $matches[3] ?? $_GET['action'] ?? null;

// Public endpoints (no auth required)
$publicEndpoints = ['auth', 'settings', 'departments', 'doctors', 'packages', 'services', 'service-groups'];

// Get current user from session
$currentUser = null;
$userType = null;

if (isset($_SESSION['patient_id'])) {
    $userType = 'patient';
    $currentUser = [
        'id' => $_SESSION['user_id'] ?? null,
        'patient_id' => $_SESSION['patient_id'],
        'type' => 'patient'
    ];
} elseif (isset($_SESSION['user_id']) && isset($_SESSION['logged_in'])) {
    $userType = 'staff';
    $currentUser = [
        'id' => $_SESSION['user_id'],
        'role_id' => $_SESSION['role_id'] ?? null,
        'type' => 'staff'
    ];
}

// Check auth for protected endpoints
if (!in_array($endpoint, $publicEndpoints) && !$currentUser) {
    respond(['error' => true, 'message' => 'Unauthorized. Please login.'], 401);
}

// Response helpers
function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

function success($data = null, $message = 'Success') {
    respond(['success' => true, 'message' => $message, 'data' => $data]);
}

function error($message, $code = 400) {
    respond(['success' => false, 'error' => true, 'message' => $message], $code);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

// ===========================================
// ROUTING - Uses shared services
// ===========================================

switch ($endpoint) {
    
    // -------------------------------------------
    // AUTH - Uses AuthService
    // -------------------------------------------
    case 'auth':
        if ($method === 'POST') {
            $loginAction = $action ?? $input['action'] ?? 'login';
            
            if ($loginAction === 'login') {
                $phone = $input['phone'] ?? $input['username'] ?? '';
                $password = $input['password'] ?? '';
                $type = $input['type'] ?? 'patient';
                
                if (empty($phone) || empty($password)) {
                    error('Phone/username and password are required');
                }
                
                if ($type === 'patient') {
                    $result = $authService->loginPatient($phone, $password);
                } else {
                    $result = $authService->loginEmployee($phone, $password);
                }
                
                if ($result['success']) {
                    // Set session
                    if ($type === 'patient') {
                        $_SESSION['user_id'] = $result['user_id'];
                        $_SESSION['patient_id'] = $result['patient_id'];
                        $_SESSION['patient_code'] = $result['patient_code'];
                        $_SESSION['patient_name'] = $result['patient_name'];
                        $_SESSION['user_role'] = 'patient';
                    } else {
                        $_SESSION['user_id'] = $result['user_id'];
                        $_SESSION['username'] = $result['username'];
                        $_SESSION['full_name'] = $result['full_name'];
                        $_SESSION['role_id'] = $result['role_id'];
                        $_SESSION['logged_in'] = true;
                    }
                    success($result, 'Login successful');
                } else {
                    error($result['error'], 401);
                }
            }
            
            if ($loginAction === 'logout') {
                session_destroy();
                success(null, 'Logged out successfully');
            }
        }
        
        if ($method === 'GET') {
            if ($currentUser) {
                if ($userType === 'patient') {
                    $patient = $patientService->getById($currentUser['patient_id']);
                    success(['logged_in' => true, 'type' => 'patient', 'patient' => $patient]);
                } else {
                    success(['logged_in' => true, 'type' => 'staff', 'user_id' => $currentUser['id']]);
                }
            } else {
                success(['logged_in' => false]);
            }
        }
        break;
    
    // -------------------------------------------
    // PATIENTS - Uses PatientService
    // -------------------------------------------
    case 'patients':
        if ($userType === 'patient') {
            $allowedId = $currentUser['patient_id'];
            if ($id && $id != $allowedId) {
                error('Access denied', 403);
            }
            $id = $allowedId;
        }
        
        if ($method === 'GET') {
            if ($id) {
                $patient = $patientService->getById($id);
                $patient ? success($patient) : error('Patient not found', 404);
            } else {
                if ($userType !== 'staff') error('Access denied', 403);
                $patients = $patientService->search($_GET['search'] ?? '');
                success($patients);
            }
        }
        
        if ($method === 'POST') {
            $result = $patientService->create($input);
            $result['success'] ? success($result, 'Patient created') : error($result['error']);
        }
        
        if ($method === 'PUT' && $id) {
            $result = $patientService->update($id, $input);
            $result['success'] ? success(null, 'Patient updated') : error($result['error']);
        }
        break;
    
    // -------------------------------------------
    // APPOINTMENTS - Uses AppointmentService
    // -------------------------------------------
    case 'appointments':
        if ($method === 'GET') {
            if ($id) {
                $patientId = ($userType === 'patient') ? $currentUser['patient_id'] : null;
                $appt = $appointmentService->getById($id, $patientId);
                $appt ? success($appt) : error('Appointment not found', 404);
            } else {
                if ($userType === 'patient') {
                    $appointments = ($action === 'upcoming') 
                        ? $appointmentService->getUpcoming($currentUser['patient_id'])
                        : $appointmentService->getByPatient($currentUser['patient_id'], $_GET['status'] ?? null);
                    success($appointments);
                } else {
                    $patientId = $_GET['patient_id'] ?? null;
                    $patientId ? success($appointmentService->getByPatient($patientId)) : error('patient_id required');
                }
            }
        }
        
        if ($method === 'POST') {
            if ($userType === 'patient') $input['patient_id'] = $currentUser['patient_id'];
            $result = $appointmentService->create($input);
            $result['success'] ? success($result, 'Appointment booked') : error($result['error']);
        }
        
        if ($method === 'DELETE' && $id) {
            $patientId = ($userType === 'patient') ? $currentUser['patient_id'] : null;
            $result = $appointmentService->cancel($id, $patientId, $input['reason'] ?? null);
            $result['success'] ? success(null, 'Appointment cancelled') : error('Failed to cancel');
        }
        break;
    
    // -------------------------------------------
    // SLOTS - Uses AppointmentService
    // -------------------------------------------
    case 'slots':
        if ($method === 'GET') {
            $doctorId = $_GET['doctor_id'] ?? $id;
            if (!$doctorId) error('doctor_id required');
            $slots = $appointmentService->getAvailableSlots($doctorId, $_GET['date'] ?? date('Y-m-d'));
            success($slots);
        }
        break;
    
    // -------------------------------------------
    // DOCTORS - Uses DoctorService
    // -------------------------------------------
    case 'doctors':
        if ($method === 'GET') {
            if ($id) {
                $doctor = $doctorService->getById($id);
                if ($doctor && isset($_GET['include_schedule'])) {
                    $doctor['schedule'] = $doctorService->getSchedule($id);
                }
                $doctor ? success($doctor) : error('Doctor not found', 404);
            } else {
                success($doctorService->getAll($_GET['department_id'] ?? null));
            }
        }
        break;
    
    // -------------------------------------------
    // DEPARTMENTS - Uses DepartmentService
    // -------------------------------------------
    case 'departments':
        if ($method === 'GET') {
            $id ? success($departmentService->getById($id)) : success($departmentService->getAll());
        }
        break;
    
    // -------------------------------------------
    // SETTINGS (Public)
    // -------------------------------------------
    case 'settings':
        if ($method === 'GET') {
            success([
                'hospital_name' => getSetting('hospital_name', 'Hospital'),
                'hospital_display_name' => getSetting('hospital_display_name', getSetting('hospital_name', 'Hospital')),
                'hospital_logo' => getSetting('hospital_logo', ''),
                'hospital_favicon' => getSetting('hospital_favicon', ''),
                'hospital_address' => getSetting('hospital_address', ''),
                'hospital_phone' => getSetting('hospital_phone', ''),
                'hospital_email' => getSetting('hospital_email', ''),
                'primary_color' => getSetting('primary_color', '#0f477c'),
            ]);
        }
        break;
    
    // -------------------------------------------
    // EMERGENCY SOS - Create SOS requests
    // -------------------------------------------
    case 'sos':
        if ($method === 'GET') {
            // Get patient's SOS requests history
            if ($userType === 'patient') {
                $stmt = $pdo->prepare("
                    SELECT sr.*, a.vehicle_number, 
                           CONCAT(e.first_name, ' ', e.last_name) as driver_name,
                           e.phone as driver_phone
                    FROM sos_requests sr
                    LEFT JOIN ambulances a ON sr.ambulance_id = a.id
                    LEFT JOIN employees e ON a.driver_id = e.id
                    WHERE sr.patient_id = ?
                    ORDER BY sr.created_at DESC
                    LIMIT 10
                ");
                $stmt->execute([$currentUser['patient_id']]);
                success($stmt->fetchAll(PDO::FETCH_ASSOC));
            } elseif ($id) {
                // Get specific SOS request
                $stmt = $pdo->prepare("SELECT * FROM sos_requests WHERE id = ?");
                $stmt->execute([$id]);
                $request = $stmt->fetch(PDO::FETCH_ASSOC);
                $request ? success($request) : error('SOS request not found', 404);
            }
        }
        
        if ($method === 'POST') {
            // Create new SOS request
            $callerName = $input['caller_name'] ?? ($patientName ?? 'Unknown');
            $callerPhone = $input['caller_phone'] ?? '';
            $locationLat = $input['location_lat'] ?? null;
            $locationLng = $input['location_lng'] ?? null;
            $locationAddress = $input['location_address'] ?? null;
            $description = $input['description'] ?? 'Emergency SOS Request';
            $patientId = ($userType === 'patient') ? $currentUser['patient_id'] : ($input['patient_id'] ?? null);
            
            // Get patient info if logged in
            if ($patientId) {
                $stmt = $pdo->prepare("SELECT COALESCE(full_name, CONCAT(first_name, ' ', last_name)) as name, phone FROM patients WHERE id = ?");
                $stmt->execute([$patientId]);
                $patientInfo = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($patientInfo) {
                    $callerName = $callerName ?: $patientInfo['name'];
                    $callerPhone = $callerPhone ?: $patientInfo['phone'];
                }
            }
            
            if (empty($callerPhone)) {
                error('Phone number is required');
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO sos_requests (patient_id, caller_name, caller_phone, location_lat, location_lng, location_address, description, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$patientId, $callerName, $callerPhone, $locationLat, $locationLng, $locationAddress, $description]);
            $sosId = $pdo->lastInsertId();
            
            // Send SMS alerts to emergency contacts
            require_once __DIR__ . '/../../../includes/sms_helper.php';
            if (isSMSEnabled()) {
                // Format location for SMS
                $location = $locationAddress ?: ($locationLat && $locationLng ? "GPS: {$locationLat}, {$locationLng}" : 'Unknown location');
                
                // Get emergency contacts to notify
                $emergencyStmt = $pdo->query("
                    SELECT phone FROM emergency_contacts 
                    WHERE is_active = 1 AND notify_on_sos = 1 AND phone IS NOT NULL AND phone != ''
                    UNION
                    SELECT value as phone FROM settings WHERE `key` = 'emergency_sms_number' AND value != ''
                ");
                $emergencyNumbers = $emergencyStmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Send SOS alert to each emergency contact
                foreach ($emergencyNumbers as $emergencyPhone) {
                    sendSOSAlert($emergencyPhone, $callerName, $callerPhone, $location);
                }
                
                // Also send confirmation to the caller
                sendSMS($callerPhone, "EMERGENCY SOS RECEIVED - Your emergency request #$sosId has been received. Help is being dispatched. Stay calm and keep your phone accessible.", 'sos');
            }
            
            success([
                'sos_id' => $sosId,
                'status' => 'pending',
                'message' => 'SOS request sent. Help is on the way!'
            ], 'Emergency request submitted successfully');
        }
        break;
    
    // -------------------------------------------
    // EMERGENCY CONTACTS - Public emergency numbers
    // -------------------------------------------
    case 'emergency-contacts':
        if ($method === 'GET') {
            $stmt = $pdo->query("
                SELECT id, name, phone, type, description 
                FROM emergency_contacts 
                WHERE is_active = 1 
                ORDER BY display_order, type, name
            ");
            success($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        break;
    
    // -------------------------------------------
    // AMBULANCES - Get available ambulances (staff only)
    // -------------------------------------------
    case 'ambulances':
        if ($method === 'GET') {
            $status = $_GET['status'] ?? null;
            $sql = "SELECT a.*, CONCAT(e.first_name, ' ', e.last_name) as driver_name, e.phone as driver_phone
                    FROM ambulances a
                    LEFT JOIN employees e ON a.driver_id = e.id";
            if ($status) {
                $sql .= " WHERE a.status = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$status]);
            } else {
                $stmt = $pdo->query($sql);
            }
            success($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        break;
    
    // -------------------------------------------
    // PACKAGES - Health packages for app booking
    // -------------------------------------------
    case 'packages':
        if ($method === 'GET') {
            if ($id) {
                // Get single package with included services
                $package = $servicePackageService->getPackageDetails($id);
                $package ? success($package) : error('Package not found', 404);
            } else {
                // List packages - optionally filter by patient profile
                $gender = $_GET['gender'] ?? null;
                $age = isset($_GET['age']) ? intval($_GET['age']) : null;
                $featured = isset($_GET['featured']) && $_GET['featured'] == '1';
                
                if ($featured) {
                    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
                    $packages = $servicePackageService->getFeaturedPackages($limit);
                } else {
                    $packages = $servicePackageService->getPackagesForApp($gender, $age);
                }
                success($packages);
            }
        }
        break;
    
    // -------------------------------------------
    // SERVICES - Individual services for app booking
    // -------------------------------------------
    case 'services':
        if ($method === 'GET') {
            $groupId = $_GET['group_id'] ?? null;
            $services = $servicePackageService->getServicesForApp($groupId);
            success($services);
        }
        break;
    
    // -------------------------------------------
    // SERVICE GROUPS - Categories of services
    // -------------------------------------------
    case 'service-groups':
        if ($method === 'GET') {
            $groups = $servicePackageService->getServiceGroups();
            success($groups);
        }
        break;
    
    default:
        error('Endpoint not found: ' . $endpoint, 404);
}
