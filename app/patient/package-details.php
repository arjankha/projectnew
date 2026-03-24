<?php
/**
 * Patient App - Package Details
 * View package details and included tests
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

// Get package ID
$packageId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$packageId) {
    header('Location: packages.php');
    exit;
}

// Get package details
$package = $servicePackage->getPackageDetails($packageId);

if (!$package) {
    header('Location: packages.php');
    exit;
}

// Calculate savings
$savings = $package['package_total_value'] - $package['price'];

// Age display
$ageText = '';
if ($package['target_age_from'] || $package['target_age_to']) {
    if ($package['target_age_from'] && $package['target_age_to']) {
        $ageText = $package['target_age_from'] . '-' . $package['target_age_to'] . ' years';
    } elseif ($package['target_age_from']) {
        $ageText = $package['target_age_from'] . '+ years';
    } else {
        $ageText = 'Up to ' . $package['target_age_to'] . ' years';
    }
}

// Gender display
$genderIcon = '';
$genderText = '';
switch ($package['target_gender']) {
    case 'male':
        $genderIcon = 'bi-gender-male';
        $genderText = 'For Men';
        break;
    case 'female':
        $genderIcon = 'bi-gender-female';
        $genderText = 'For Women';
        break;
    default:
        $genderIcon = 'bi-people';
        $genderText = 'For Everyone';
}

// Set active page for bottom nav
$activePage = '';
$pageTitle = $package['name'];
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<link href="../css/pages/package-details.css?v=<?= time() ?>" rel="stylesheet">
<body>
    <!-- Header -->
    <header class="detail-header">
        <div class="header-nav">
            <a href="packages.php" class="back-btn">
                <i class="bi bi-arrow-left"></i>
            </a>
            <button class="share-btn" onclick="sharePackage()">
                <i class="bi bi-share"></i>
            </button>
        </div>
        
        <div class="package-header-content">
            <?php if ($package['is_featured']): ?>
                <span class="package-badge"><i class="bi bi-star-fill"></i> Featured</span>
            <?php endif; ?>
            
            <h1 class="package-title"><?= htmlspecialchars($package['name']) ?></h1>
            
            <div class="package-meta">
                <span><i class="<?= $genderIcon ?>"></i> <?= $genderText ?></span>
                <?php if ($ageText): ?>
                    <span><i class="bi bi-person"></i> <?= $ageText ?></span>
                <?php endif; ?>
            </div>
        </div>
    </header>
    
    <!-- Price Card -->
    <div class="price-card">
        <div class="price-row">
            <div class="price-main">
                NPR <?= number_format($package['price']) ?>
            </div>
            <?php if ($savings > 0): ?>
                <span class="savings-badge">Save NPR <?= number_format($savings) ?></span>
            <?php endif; ?>
        </div>
        
        <?php if ($package['package_total_value'] > 0): ?>
        <div class="price-details">
            <span>Total Value: <span class="original">NPR <?= number_format($package['package_total_value']) ?></span></span>
            <span><?= count($package['services']) ?> Tests</span>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Content -->
    <div class="detail-content">
        <?php if (!empty($package['description'])): ?>
        <div class="description-card">
            <p class="description-text"><?= nl2br(htmlspecialchars($package['description'])) ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Included Tests -->
        <h3 class="section-title">
            <i class="bi bi-clipboard2-pulse"></i>
            Tests Included
        </h3>
        
        <div class="tests-card">
            <div class="tests-header">
                <span class="tests-count"><?= count($package['services']) ?> Tests in this Package</span>
            </div>
            
            <?php foreach ($package['services'] as $service): ?>
            <div class="test-item">
                <div class="test-icon">
                    <i class="bi bi-droplet"></i>
                </div>
                <div class="test-info">
                    <div class="test-name"><?= htmlspecialchars($service['name']) ?></div>
                    <?php if (!empty($service['group_name'])): ?>
                    <div class="test-category"><?= htmlspecialchars($service['group_name']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="test-price">
                    NPR <?= number_format($service['price']) ?>
                    <?php if ($service['quantity'] > 1): ?>
                    <span class="test-qty">×<?= $service['quantity'] ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Preparation Tips -->
        <?php 
        // Collect unique instructions from services
        $serviceInstructions = array_filter(array_column($package['services'], 'instructions'));
        $serviceInstructions = array_unique($serviceInstructions);
        ?>
        <?php if (!empty($serviceInstructions) || !empty($package['instructions'])): ?>
        <div class="tips-card">
            <div class="tips-title">
                <i class="bi bi-lightbulb"></i>
                Preparation Guidelines
            </div>
            <ul class="tips-list">
                <?php if (!empty($package['instructions'])): ?>
                <li><strong><?= htmlspecialchars($package['instructions']) ?></strong></li>
                <?php endif; ?>
                <?php foreach ($serviceInstructions as $instruction): ?>
                <li><?= htmlspecialchars($instruction) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php else: ?>
        <div class="tips-card">
            <div class="tips-title">
                <i class="bi bi-lightbulb"></i>
                General Guidelines
            </div>
            <ul class="tips-list">
                <li>12 hours fasting may be required for accurate results</li>
                <li>Drink plenty of water before blood collection</li>
                <li>Avoid alcohol for at least 24 hours before the test</li>
                <li>Inform about any medications you are taking</li>
                <li>Bring valid ID and appointment confirmation</li>
            </ul>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Book Button -->
    <div class="book-footer">
        <button class="book-btn" onclick="bookPackage(<?= $package['id'] ?>)">
            <i class="bi bi-calendar-check"></i>
            Book This Package
        </button>
    </div>

    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
    
    <script>
        function sharePackage() {
            if (navigator.share) {
                navigator.share({
                    title: '<?= addslashes($package['name']) ?>',
                    text: 'Check out this health package at <?= addslashes($hospitalDisplayName) ?>!',
                    url: window.location.href
                });
            } else {
                navigator.clipboard.writeText(window.location.href);
                alert('Link copied to clipboard!');
            }
        }
        
        function bookPackage(packageId) {
            window.location.href = 'book-package.php?package=' + packageId;
        }
    </script>
</body>
</html>
