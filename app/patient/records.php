<?php
/**
 * Patient App - Medical Records
 * Modern mobile-first records page using centralized CSS
 */
require_once __DIR__ . "/../includes/session-init.php";

if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';

$pdo = getDatabaseConnection();

// Get hospital settings
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalFavicon = getSetting('hospital_favicon', '');
$primaryColor = getSetting('primary_color', '#0f477c');

// Get patient
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
$stmt->execute([$_SESSION['patient_id']]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

// Get medical records - completed visits
$records = [];
try {
    $stmt = $pdo->prepare("
        SELECT 'visit' as type, a.appointment_date as date, 
               CONCAT(e.first_name, ' ', e.last_name) as doctor,
               d.name as department, a.notes as description
        FROM appointments a
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE a.patient_id = ? AND a.status = 'completed'
        ORDER BY a.appointment_date DESC
        LIMIT 20
    ");
    $stmt->execute([$_SESSION['patient_id']]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Table might not exist
}

// Set page variables for includes
$pageTitle = "Medical Records";
$activePage = "records";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body>
    <!-- Header -->
    <header class="page-header">
        <div class="header-top">
            <a href="dashboard.php" class="header-back">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1 class="header-title">Medical Records</h1>
            <div class="header-action" style="visibility: hidden;"><i class="bi bi-plus"></i></div>
        </div>
    </header>

    <!-- Content -->
    <div class="content-container">
        <!-- Patient Info -->
        <div class="patient-card">
            <div class="patient-avatar">
                <i class="bi bi-person-fill"></i>
            </div>
            <div class="patient-info">
                <h3><?= htmlspecialchars($patient['full_name'] ?? 'Patient') ?></h3>
                <p><?= htmlspecialchars($patient['patient_id'] ?? 'ID Not Set') ?> • <?= $patient['blood_group'] ?? 'Blood group not set' ?></p>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="bi bi-calendar-check"></i>
                </div>
                <div class="stat-value"><?= count($records) ?></div>
                <div class="stat-label">Past Visits</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
                <div class="stat-value">0</div>
                <div class="stat-label">Reports</div>
            </div>
        </div>

        <!-- Visit History -->
        <h2 class="section-title">Visit History</h2>
        
        <?php if (empty($records)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="bi bi-file-earmark-x"></i>
                </div>
                <h3>No Records Found</h3>
                <p>Your medical records will appear here</p>
            </div>
        <?php else: ?>
            <?php foreach ($records as $record): ?>
                <div class="visit-card">
                    <div class="visit-icon">
                        <i class="bi bi-clipboard2-pulse"></i>
                    </div>
                    <div class="visit-info">
                        <h4 class="visit-title"><?= htmlspecialchars($record['department'] ?? 'Consultation') ?></h4>
                        <p class="visit-doctor">Dr. <?= htmlspecialchars($record['doctor'] ?? 'Unknown') ?></p>
                    </div>
                    <span class="visit-date"><?= date('M j', strtotime($record['date'])) ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Categories -->
        <h2 class="section-title mt-lg">Categories</h2>
        <div class="categories-grid">
            <a href="#" class="category-card">
                <div class="category-icon danger">
                    <i class="bi bi-capsule"></i>
                </div>
                <span>Prescriptions</span>
            </a>
            <a href="#" class="category-card">
                <div class="category-icon info">
                    <i class="bi bi-droplet"></i>
                </div>
                <span>Lab Reports</span>
            </a>
            <a href="#" class="category-card">
                <div class="category-icon warning">
                    <i class="bi bi-images"></i>
                </div>
                <span>Imaging</span>
            </a>
            <a href="#" class="category-card">
                <div class="category-icon success">
                    <i class="bi bi-file-pdf"></i>
                </div>
                <span>Documents</span>
            </a>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
</body>
</html>
