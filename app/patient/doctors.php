<?php
/**
 * Patient App - Find Doctors
 * Mobile-optimized doctor search with filters
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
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
$hospitalFavicon = getSetting('hospital_favicon', '');
$primaryColor = getSetting('primary_color', '#0f477c');

// Check for booking message
$bookingMessage = '';
if (!empty($_SESSION['booking_message'])) {
    $bookingMessage = $_SESSION['booking_message'];
    unset($_SESSION['booking_message']);
}

// Get filter data
$departments = [];
$specializations = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM departments WHERE is_clinical = 1 AND status = 'active' AND deleted_at IS NULL ORDER BY name");
    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("SELECT id, name FROM medical_specializations ORDER BY name");
    $specializations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Tables might not exist
}

// Handle filters
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$selected_dept = isset($_GET['department']) ? (int)$_GET['department'] : (isset($_GET['dept']) ? (int)$_GET['dept'] : 0);

// Fetch doctors
$doctors = [];
$where = ["e.employment_status IN ('active', 'probation')", "e.is_doctor = 1"];
$params = [];

if (!empty($search_query)) {
    $where[] = "(e.first_name LIKE ? OR e.last_name LIKE ? OR CONCAT(e.first_name, ' ', e.last_name) LIKE ?)";
    $params = array_merge($params, ["%{$search_query}%", "%{$search_query}%", "%{$search_query}%"]);
}
if ($selected_dept > 0) {
    $where[] = "e.department_id = ?";
    $params[] = $selected_dept;
}

$where_clause = implode(' AND ', $where);

try {
    $sql = "SELECT e.id, e.slug, e.salutation, e.first_name, e.last_name, e.full_name, e.position, 
                   e.profile_picture, e.phone, e.gender, e.medical_specialization,
                   d.name as department_name,
                   GROUP_CONCAT(DISTINCT ms.name SEPARATOR ', ') as specializations,
                   (SELECT COUNT(*) FROM doctor_schedules ds WHERE ds.doctor_id = e.id AND ds.status = 'active' AND ds.schedule_date >= CURDATE()) as has_schedule
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN medical_specializations ms ON FIND_IN_SET(ms.id, e.medical_specialization) > 0
            WHERE {$where_clause}
            GROUP BY e.id
            ORDER BY has_schedule DESC, e.first_name, e.last_name
            LIMIT 50";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Find doctors error: ' . $e->getMessage());
}

// Set page variables for includes
$pageTitle = "Find Doctors";
$activePage = "";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body>
    <!-- Header -->
    <header class="page-header">
        <div class="header-top">
            <a href="dashboard.php" class="header-back">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1 class="header-title">Find Doctors</h1>
            <div class="header-action" style="visibility: hidden;"><i class="bi bi-plus"></i></div>
        </div>
    </header>
    
    <!-- Content -->
    <div class="content-container">
        <?php if ($bookingMessage): ?>
        <div class="alert-message">
            <i class="bi bi-exclamation-circle"></i>
            <span><?= htmlspecialchars($bookingMessage) ?></span>
        </div>
        <?php endif; ?>
        
        <!-- Search Box -->
        <form class="search-box" method="GET">
            <i class="bi bi-search"></i>
            <input type="text" name="q" placeholder="Search doctors by name..." 
                   value="<?= htmlspecialchars($search_query) ?>">
            <?php if ($selected_dept): ?>
                <input type="hidden" name="department" value="<?= $selected_dept ?>">
            <?php endif; ?>
        </form>
        
        <!-- Department Filter Pills -->
        <div class="filter-pills">
            <a href="doctors.php<?= $search_query ? '?q=' . urlencode($search_query) : '' ?>" 
               class="filter-pill <?= $selected_dept == 0 ? 'active' : '' ?>">
                All
            </a>
            <?php foreach ($departments as $dept): ?>
                <a href="doctors.php?department=<?= $dept['id'] ?><?= $search_query ? '&q=' . urlencode($search_query) : '' ?>" 
                   class="filter-pill <?= $selected_dept == $dept['id'] ? 'active' : '' ?>">
                    <?= htmlspecialchars(ucwords(strtolower($dept['name']))) ?>
                </a>
            <?php endforeach; ?>
        </div>
        
        <!-- Results Count -->
        <p class="results-count"><?= count($doctors) ?> doctors found</p>
        
        <!-- Doctors List -->
        <?php if (count($doctors) > 0): ?>
            <?php foreach ($doctors as $doc): ?>
                <a href="doctor-details.php?id=<?= $doc['id'] ?>" class="doctor-card">
                    <div class="doctor-avatar">
                        <?php if (!empty($doc['profile_picture'])): ?>
                            <img src="../../<?= htmlspecialchars($doc['profile_picture']) ?>" alt="">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <i class="bi bi-person-fill"></i>
                            </div>
                        <?php endif; ?>
                        <?php if ($doc['has_schedule'] > 0): ?>
                            <div class="availability-badge available">
                                <i class="bi bi-circle-fill"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="doctor-info">
                        <div class="doctor-header">
                            <h3 class="doctor-name">
                                <?= htmlspecialchars(($doc['salutation'] ? $doc['salutation'] . ' ' : '') . ($doc['full_name'] ?: $doc['first_name'] . ' ' . $doc['last_name'])) ?>
                            </h3>
                        </div>
                        
                        <?php if ($doc['specializations']): ?>
                        <p class="doctor-specialty">
                            <i class="bi bi-award"></i>
                            <?= htmlspecialchars($doc['specializations']) ?>
                        </p>
                        <?php endif; ?>
                        
                        <div class="doctor-meta">
                            <div class="meta-item">
                                <i class="bi <?= getDepartmentIcon($doc['department_name'] ?? '') ?>"></i>
                                <span><?= htmlspecialchars($doc['department_name'] ?: 'General') ?></span>
                            </div>
                        </div>
                        
                        <div class="doctor-footer">
                            <?php if ($doc['has_schedule'] > 0): ?>
                                <span class="status-badge available">
                                    <i class="bi bi-calendar-check"></i>
                                    Available for booking
                                </span>
                            <?php else: ?>
                                <span class="status-badge unavailable">
                                    <i class="bi bi-calendar-x"></i>
                                    No schedule
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card-action">
                        <i class="bi bi-chevron-right"></i>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-results">
                <i class="bi bi-search"></i>
                <h3>No Doctors Found</h3>
                <p>Try adjusting your search or filters</p>
            </div>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>

    <script>
        // Auto-submit search on enter
        document.querySelector('.search-box input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
        
        // Auto-hide alert after 5 seconds
        const alertMsg = document.querySelector('.alert-message');
        if (alertMsg) {
            setTimeout(() => {
                alertMsg.style.opacity = '0';
                setTimeout(() => alertMsg.remove(), 300);
            }, 5000);
        }
    </script>
</body>
</html>
