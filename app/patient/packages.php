<?php
/**
 * Patient App - Health Packages
 * Browse and book health checkup packages
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
require_once __DIR__ . '/../../includes/services.php';

// Check if logged in
if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$pdo = getDatabaseConnection();
$servicePackage = new ServicePackageService($pdo);

// Get hospital settings
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalFavicon = getSetting('hospital_favicon', '');
$primaryColor = getSetting('primary_color', '#0f477c');

// Get patient info for filtering
$patientId = $_SESSION['patient_id'];
$patient = null;
try {
    $stmt = $pdo->prepare("SELECT gender, dob FROM patients WHERE id = ?");
    $stmt->execute([$patientId]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Continue without patient filter
}

// Calculate age if DOB exists
$patientGender = $patient['gender'] ?? null;
$patientAge = null;
if (!empty($patient['dob'])) {
    $dob = new DateTime($patient['dob']);
    $now = new DateTime();
    $patientAge = $now->diff($dob)->y;
}

// Get featured packages sorted by display order (ascending)
$packages = [];
$pageTitle = 'Health Packages';

try {
    $stmt = $pdo->query("
        SELECT sp.*, 
               sp.total_value as package_total_value,
               (SELECT COUNT(*) FROM service_package_items WHERE package_id = sp.id) as test_count
        FROM service_packages sp
        WHERE sp.is_active = 1 AND sp.is_featured = 1
        ORDER BY sp.display_order ASC, sp.name ASC
    ");
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $packages = [];
}

// Set active page for bottom nav
$activePage = '';
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<link href="../css/pages/packages.css?v=<?= time() ?>" rel="stylesheet">
<body>
    <!-- Page Header -->
    <header class="page-header">
        <a href="dashboard.php" class="back-btn">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
    </header>
    
    <!-- Packages List -->
    <main class="content-container">
        <?php if (empty($packages)): ?>
            <div class="no-results">
                <i class="bi bi-box-seam"></i>
                <h3>No Packages Found</h3>
                <p>Check back later for new health packages</p>
            </div>
        <?php else: ?>
            <div class="packages-grid">
                <?php foreach ($packages as $pkg): ?>
                    <?php 
                    $savings = $pkg['package_total_value'] - $pkg['price'];
                    $testCount = $pkg['test_count'] ?? 0;
                    
                    // Age display
                    $ageText = '';
                    if ($pkg['target_age_from'] || $pkg['target_age_to']) {
                        if ($pkg['target_age_from'] && $pkg['target_age_to']) {
                            $ageText = $pkg['target_age_from'] . '-' . $pkg['target_age_to'] . ' yrs';
                        } elseif ($pkg['target_age_from']) {
                            $ageText = $pkg['target_age_from'] . '+ yrs';
                        } else {
                            $ageText = '≤' . $pkg['target_age_to'] . ' yrs';
                        }
                    }
                    
                    // Gender display
                    $genderIcon = '';
                    $genderText = '';
                    switch ($pkg['target_gender']) {
                        case 'male':
                            $genderIcon = 'bi-gender-male';
                            $genderText = 'Men';
                            break;
                        case 'female':
                            $genderIcon = 'bi-gender-female';
                            $genderText = 'Women';
                            break;
                        default:
                            $genderIcon = 'bi-people';
                            $genderText = 'All';
                    }
                    ?>
                    <a href="package-details.php?id=<?= $pkg['id'] ?>" class="package-card">
                        <div class="package-header">
                            <?php if ($pkg['is_featured']): ?>
                                <span class="package-badge"><i class="bi bi-star-fill"></i> Featured</span>
                            <?php endif; ?>
                            
                            <h3 class="package-name"><?= htmlspecialchars($pkg['name']) ?></h3>
                            
                            <div class="package-meta">
                                <span><i class="<?= $genderIcon ?>"></i> <?= $genderText ?></span>
                                <?php if ($ageText): ?>
                                    <span><i class="bi bi-person"></i> <?= $ageText ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="package-body">
                            <?php if (!empty($pkg['description'])): ?>
                                <p class="package-description"><?= htmlspecialchars($pkg['description']) ?></p>
                            <?php endif; ?>
                            
                            <div class="package-price-row">
                                <div>
                                    <div class="package-price">
                                        NPR <?= number_format($pkg['price']) ?>
                                    </div>
                                    <?php if ($pkg['package_total_value'] > $pkg['price']): ?>
                                        <div class="package-total">
                                            Worth NPR <?= number_format($pkg['package_total_value']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($savings > 0): ?>
                                    <span class="package-savings">
                                        Save NPR <?= number_format($savings) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="package-tests">
                                <span class="tests-count">
                                    <i class="bi bi-clipboard2-pulse"></i>
                                    <?= $testCount ?> Tests
                                </span>
                                <span class="view-details">
                                    View <i class="bi bi-chevron-right"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
</body>
</html>
