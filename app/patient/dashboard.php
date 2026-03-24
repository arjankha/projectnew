<?php
/**
 * Patient App - Dashboard
 * Modern home screen with real patient data
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
require_once __DIR__ . '/../../includes/services.php';
require_once __DIR__ . '/../includes/department-icons.php';

// Check if logged in
if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$pdo = getDatabaseConnection();

// Get hospital settings
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalLogo = getSetting('hospital_logo', '');
$hospitalFavicon = getSetting('hospital_favicon', '');
$primaryColor = getSetting('primary_color', '#0f477c');

// Get patient data
$patientId = $_SESSION['patient_id'];
$patientName = $_SESSION['patient_name'] ?? 'Patient';
$bloodType = '-';
$patient = null;

// Get patient details
try {
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->execute([$patientId]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($patient) {
        // Get name from full_name, or construct from first_name + last_name
        if (!empty($patient['full_name'])) {
            $patientName = $patient['full_name'];
        } elseif (!empty($patient['first_name'])) {
            $patientName = trim($patient['first_name'] . ' ' . ($patient['last_name'] ?? ''));
        }
        $bloodType = $patient['blood_group'] ?: '-';
    }
} catch (PDOException $e) {
    error_log('Dashboard error: ' . $e->getMessage());
}

// Get upcoming appointments
$upcomingAppointments = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               CONCAT(e.first_name, ' ', e.last_name) as doctor_name, 
               dep.name as department_name,
               at.name as appointment_type
        FROM appointments a
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments dep ON a.department_id = dep.id
        LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
        WHERE a.patient_id = ? 
        AND a.appointment_date >= CURDATE()
        AND a.status IN ('scheduled', 'confirmed', 'pending')
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 3
    ");
    $stmt->execute([$patientId]);
    $upcomingAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Appointments error: ' . $e->getMessage());
}

// Get visit count
$visitCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
    $stmt->execute([$patientId]);
    $visitCount = $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log('Visit count error: ' . $e->getMessage());
}

// Get clinical departments
$clinicalDepartments = [];
try {
    $stmt = $pdo->query("
        SELECT id, name, short_name 
        FROM departments 
        WHERE is_clinical = 1 AND status = 'active' 
        ORDER BY name 
        LIMIT 12
    ");
    $clinicalDepartments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Departments error: ' . $e->getMessage());
}

// Get recommended health packages (based on patient profile)
$recommendedPackages = [];
try {
    $servicePackage = new ServicePackageService($pdo);
    // Calculate patient age
    $patientAge = null;
    if (!empty($patient['date_of_birth'])) {
        $dob = new DateTime($patient['date_of_birth']);
        $now = new DateTime();
        $patientAge = $now->diff($dob)->y;
    }
    $patientGender = $patient['gender'] ?? null;
    $recommendedPackages = $servicePackage->getRecommendedPackages($patientGender, $patientAge, 4);
} catch (PDOException $e) {
    error_log('Packages error: ' . $e->getMessage());
}

// Get time-based greeting
$hour = date('H');
if ($hour < 12) {
    $greeting = 'Good Morning';
    $emoji = '☀️';
} elseif ($hour < 17) {
    $greeting = 'Good Afternoon';
    $emoji = '🌤️';
} else {
    $greeting = 'Good Evening';
    $emoji = '🌙';
}

// Get first name (remove title prefixes like Mr, Mrs, Ms, Dr)
$nameParts = explode(' ', $patientName);
$titles = ['Mr', 'Mrs', 'Ms', 'Miss', 'Dr', 'Prof', 'Master'];
$firstName = $nameParts[0];
// If first part is a title, use second part
if (in_array($firstName, $titles) && isset($nameParts[1])) {
    $firstName = $nameParts[1];
}
// Capitalize properly
$firstName = ucfirst(strtolower($firstName));

// Set page variables for includes
$pageTitle = "Home";
$activePage = "home";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body>
    <header class="app-header">
        <div class="header-pattern"></div>
        
        <!-- Single Row: Logo + Greeting + Actions -->
        <div class="header-row">
            <div class="header-left">
                <div class="user-avatar">
                    <?php if (!empty($patient['profile_picture']) && file_exists(__DIR__ . '/../../' . $patient['profile_picture'])): ?>
                        <img src="../../<?= htmlspecialchars($patient['profile_picture']) ?>" alt="<?= htmlspecialchars($firstName) ?>">
                    <?php else: ?>
                        <i class="bi bi-person-fill"></i>
                    <?php endif; ?>
                </div>
                <div class="greeting-content">
                    <p class="greeting-text"><?= $greeting ?> <?= $emoji ?></p>
                    <h2 class="patient-name"><?= htmlspecialchars($firstName) ?></h2>
                    <p class="hospital-name-badge"><?= htmlspecialchars($hospitalDisplayName) ?></p>
                </div>
            </div>
            <div class="header-actions">
                <button class="header-btn btn-sos" onclick="location.href='sos.php'" title="Emergency SOS">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </button>
                <button class="header-btn" onclick="location.href='notifications.php'">
                    <i class="bi bi-bell"></i>
                    <span class="badge"></span>
                </button>
            </div>
        </div>

        <div class="search-bar">
            <input type="text" class="search-input" placeholder="Search doctors, services..." id="searchInput">
            <i class="bi bi-search search-icon"></i>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <!-- My Health - Moved to Top -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">My Health</h3>
                <a href="profile.php" class="card-link">Edit</a>
            </div>
            
            <div class="health-info-grid">
                <div class="health-info-item">
                    <div class="health-info-icon" style="background: #fef2f2; color: #ef4444;">
                        <i class="bi bi-droplet-fill"></i>
                    </div>
                    <div class="health-info-content">
                        <div class="health-info-label">Blood Type</div>
                        <div class="health-info-value"><?= htmlspecialchars($bloodType ?? '-') ?></div>
                    </div>
                </div>
                
                <div class="health-info-item">
                    <div class="health-info-icon" style="background: #fef2f2; color: #ef4444;">
                        <i class="bi bi-gender-ambiguous"></i>
                    </div>
                    <div class="health-info-content">
                        <div class="health-info-label">Gender</div>
                        <div class="health-info-value"><?= htmlspecialchars(ucfirst($patient['gender'] ?? '-')) ?></div>
                    </div>
                </div>
                
                <div class="health-info-item">
                    <div class="health-info-icon" style="background: #fefce8; color: #eab308;">
                        <i class="bi bi-cake2"></i>
                    </div>
                    <div class="health-info-content">
                        <div class="health-info-label">Age</div>
                        <div class="health-info-value">
                            <?php
                            if (!empty($patient['date_of_birth'])) {
                                $dob = new DateTime($patient['date_of_birth']);
                                $now = new DateTime();
                                echo $now->diff($dob)->y . ' yrs';
                            } else {
                                echo '-';
                            }
                            ?>
                        </div>
                    </div>
                </div>
                
                <div class="health-info-item">
                    <div class="health-info-icon" style="background: #f0fdf4; color: #10b981;">
                        <i class="bi bi-arrows-expand"></i>
                    </div>
                    <div class="health-info-content">
                        <div class="health-info-label">Height</div>
                        <div class="health-info-value">
                            <?= !empty($patient['height']) ? number_format($patient['height'], 1) . ' ft' : '-' ?>
                        </div>
                    </div>
                </div>
                
                <div class="health-info-item">
                    <div class="health-info-icon" style="background: #fef3c7; color: #f59e0b;">
                        <i class="bi bi-speedometer2"></i>
                    </div>
                    <div class="health-info-content">
                        <div class="health-info-label">Weight</div>
                        <div class="health-info-value">
                            <?= !empty($patient['weight']) ? number_format($patient['weight'], 1) . ' kg' : '-' ?>
                        </div>
                    </div>
                </div>
                
                <div class="health-info-item">
                    <div class="health-info-icon" style="background: #f5f3ff; color: #8b5cf6;">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div class="health-info-content">
                        <div class="health-info-label">Visits</div>
                        <div class="health-info-value"><?= $visitCount ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Upcoming Appointments -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Upcoming Appointments</h3>
                <a href="appointments.php" class="card-link">See All</a>
            </div>
            
            <?php if (count($upcomingAppointments) > 0): ?>
                <?php foreach ($upcomingAppointments as $apt): ?>
                    <div class="appointment-item">
                        <div class="appointment-date">
                            <div class="day"><?= date('d', strtotime($apt['appointment_date'])) ?></div>
                            <div class="month"><?= date('M', strtotime($apt['appointment_date'])) ?></div>
                        </div>
                        <div class="appointment-info">
                            <h4 class="appointment-title"><?= htmlspecialchars($apt['appointment_type'] ?? 'Consultation') ?></h4>
                            <p class="appointment-doctor">
                                <?= htmlspecialchars($apt['doctor_name'] ?? 'Doctor') ?> 
                                • <?= htmlspecialchars($apt['department_name'] ?? '') ?>
                            </p>
                            <span class="appointment-time">
                                <i class="bi bi-clock"></i>
                                <?= date('h:i A', strtotime($apt['appointment_time'])) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-appointments">
                    <i class="bi bi-calendar-x"></i>
                    <p>No upcoming appointments</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recommended Health Packages -->
        <?php if (!empty($recommendedPackages)): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Recommended for You</h3>
                <a href="packages.php" class="card-link">View All</a>
            </div>
            <div class="recommended-scroll">
                <?php foreach ($recommendedPackages as $pkg): ?>
                <a href="package-details.php?id=<?= $pkg['id'] ?>" class="recommend-item">
                    <div class="recommend-icon">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div class="recommend-name"><?= htmlspecialchars($pkg['name']) ?></div>
                    <div class="recommend-tests"><?= $pkg['test_count'] ?? 0 ?> Tests</div>
                    <div class="recommend-price">NPR <?= number_format($pkg['price']) ?></div>
                    <?php if ($pkg['package_total_value'] > $pkg['price']): ?>
                    <div class="recommend-save">Save <?= number_format($pkg['package_total_value'] - $pkg['price']) ?></div>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Quick Actions</h3>
            </div>
            <div class="quick-actions">
                <a href="doctors.php" class="action-item">
                    <div class="action-icon blue">
                        <i class="bi bi-calendar-plus"></i>
                    </div>
                    <span class="action-label">Book</span>
                </a>
                <a href="packages.php" class="action-item">
                    <div class="action-icon green">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <span class="action-label">Packages</span>
                </a>
                <a href="records.php" class="action-item">
                    <div class="action-icon purple">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <span class="action-label">History</span>
                </a>
                <a href="doctors.php" class="action-item">
                    <div class="action-icon orange">
                        <i class="bi bi-people"></i>
                    </div>
                    <span class="action-label">Doctors</span>
                </a>
            </div>
        </div>

        <!-- Clinical Departments -->
        <?php if (!empty($clinicalDepartments)): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Departments</h3>
                <a href="departments.php" class="card-link">View All</a>
            </div>
            <div class="departments-scroll">
                <?php foreach ($clinicalDepartments as $dept): ?>
                <a href="doctors.php?department=<?= $dept['id'] ?>" class="dept-item">
                    <div class="dept-icon">
                        <i class="bi <?= getDepartmentIcon($dept['name']) ?>"></i>
                    </div>
                    <div class="dept-name"><?= htmlspecialchars(ucwords(strtolower($dept['name']))) ?></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Services -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Services</h3>
            </div>
            <div class="services-grid">
                <a href="records.php" class="service-card">
                    <div class="service-icon medical">
                        <i class="bi bi-file-medical"></i>
                    </div>
                    <h4 class="service-title">Medical Records</h4>
                    <p class="service-desc">View your health history</p>
                </a>
                <a href="pharmacy.php" class="service-card">
                    <div class="service-icon pharmacy">
                        <i class="bi bi-capsule"></i>
                    </div>
                    <h4 class="service-title">Pharmacy</h4>
                    <p class="service-desc">Order medicines</p>
                </a>
                <a href="packages.php" class="service-card">
                    <div class="service-icon lab">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <h4 class="service-title">Health Packages</h4>
                    <p class="service-desc">Book health checkups</p>
                </a>
                <a href="billing.php" class="service-card">
                    <div class="service-icon billing">
                        <i class="bi bi-credit-card"></i>
                    </div>
                    <h4 class="service-title">Billing</h4>
                    <p class="service-desc">View & pay bills</p>
                </a>
                <a href="reports.php" class="service-card">
                    <div class="service-icon medical">
                        <i class="bi bi-clipboard-data"></i>
                    </div>
                    <h4 class="service-title">Reports</h4>
                    <p class="service-desc">Download reports</p>
                </a>
                <a href="prescriptions.php" class="service-card">
                    <div class="service-icon pharmacy">
                        <i class="bi bi-file-earmark-medical"></i>
                    </div>
                    <h4 class="service-title">Prescriptions</h4>
                    <p class="service-desc">View prescriptions</p>
                </a>
            </div>
        </div>
        
        <!-- Health Tips -->
        <div class="card" style="margin-top: 24px;">
            <div class="card-header">
                <h3 class="card-title">Health Tips</h3>
                <a href="tips.php" class="card-link">More</a>
            </div>
            <div style="padding: 0 16px 16px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                            padding: 20px; border-radius: 16px; color: white;">
                    <div style="display: flex; align-items: start; gap: 16px;">
                        <div style="font-size: 2.5rem;">💡</div>
                        <div>
                            <h4 style="margin: 0 0 8px 0; font-size: 1.1rem; font-weight: 700;">Stay Hydrated</h4>
                            <p style="margin: 0; font-size: 0.9rem; opacity: 0.95; line-height: 1.5;">
                                Drink at least 8 glasses of water daily to keep your body functioning optimally.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>

    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const query = this.value.trim();
                if (query) {
                    window.location.href = 'doctors.php?q=' + encodeURIComponent(query);
                }
            }
        });

        // QR Scanner
        function openQRScanner() {
            window.location.href = 'scan.php';
        }

        // Register service worker with auto-update
        if ('serviceWorker' in navigator) {
            // Path is relative to patient folder
            navigator.serviceWorker.register('../sw.js')
                .then(registration => {
                    console.log('[App] SW registered, checking for updates...');
                    
                    // Check for updates immediately
                    registration.update();
                    
                    // Check for updates every 5 minutes
                    setInterval(() => {
                        console.log('[App] Checking for SW updates...');
                        registration.update();
                    }, 5 * 60 * 1000);
                    
                    // Listen for new service worker
                    registration.addEventListener('updatefound', () => {
                        const newWorker = registration.installing;
                        console.log('[App] New SW found, installing...');
                        
                        newWorker.addEventListener('statechange', () => {
                            if (newWorker.state === 'installed') {
                                if (navigator.serviceWorker.controller) {
                                    console.log('[App] New version ready!');
                                    showUpdateToast();
                                } else {
                                    console.log('[App] First install complete');
                                }
                            }
                        });
                    });
                })
                .catch(err => console.log('[App] SW registration failed:', err));
            
            // Listen for update messages from SW
            navigator.serviceWorker.addEventListener('message', event => {
                if (event.data.type === 'APP_UPDATED') {
                    console.log('[App] SW says updated to:', event.data.version);
                    if (event.data.forceReload) {
                        showUpdateToast();
                    }
                }
            });
            
            // Handle controller change (new SW took over)
            navigator.serviceWorker.addEventListener('controllerchange', () => {
                console.log('[App] New SW took control, reloading...');
                window.location.reload();
            });
        }
        
        // Show update toast
        function showUpdateToast() {
            // Prevent duplicate toasts
            if (document.getElementById('updateToast')) return;
            
            const toast = document.createElement('div');
            toast.id = 'updateToast';
            toast.innerHTML = `
                <div style="position:fixed;bottom:calc(100px + env(safe-area-inset-bottom));left:50%;transform:translateX(-50%);
                            background:#0f477c;color:white;padding:12px 20px;border-radius:12px;
                            display:flex;align-items:center;gap:12px;box-shadow:0 4px 20px rgba(0,0,0,0.3);
                            z-index:9998;font-size:14px;font-family:inherit;">
                    <i class="bi bi-arrow-repeat"></i>
                    <span>Update available</span>
                    <button onclick="location.reload()" style="background:white;color:#0f477c;border:none;
                            padding:6px 12px;border-radius:8px;font-weight:600;cursor:pointer;">
                        Refresh
                    </button>
                </div>
            `;
            document.body.appendChild(toast);
        }
    </script>
    
    <?php include __DIR__ . '/../includes/install-prompt.php'; ?>
</body>
</html>
