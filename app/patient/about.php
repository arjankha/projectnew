<?php
/**
 * Patient App - About Page
 */
require_once __DIR__ . "/../includes/session-init.php";

// Check authentication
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
$hospitalAddress = getSetting('hospital_address', '');
$hospitalPhone = getSetting('hospital_phone', '');
$hospitalEmail = getSetting('hospital_email', '');
$hospitalWebsite = getSetting('hospital_website', '');

// Set page variables for includes
$pageTitle = "About";
$activePage = "about";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<style>
    .about-section {
        background: white;
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 16px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    }
    
    .about-section h2 {
        font-size: 18px;
        font-weight: 700;
        color: var(--text-dark);
        margin: 0 0 16px 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .about-section h2 i {
        color: var(--primary);
        font-size: 20px;
    }
    
    .about-section p {
        color: var(--text-muted);
        line-height: 1.6;
        margin: 0 0 12px 0;
    }
    
    .about-section p:last-child {
        margin-bottom: 0;
    }
    
    .info-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid var(--border);
    }
    
    .info-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    
    .info-item:first-child {
        padding-top: 0;
    }
    
    .info-icon {
        width: 40px;
        height: 40px;
        background: var(--primary-light);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 18px;
        flex-shrink: 0;
    }
    
    .info-content {
        flex: 1;
        min-width: 0;
    }
    
    .info-label {
        font-size: 12px;
        color: var(--text-muted);
        margin-bottom: 4px;
    }
    
    .info-value {
        font-size: 14px;
        color: var(--text-dark);
        font-weight: 500;
        word-break: break-word;
    }
    
    .info-value a {
        color: var(--primary);
        text-decoration: none;
    }
    
    .feature-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
        margin-top: 16px;
    }
    
    .feature-item {
        background: var(--gray-50);
        border-radius: 12px;
        padding: 16px;
        text-align: center;
    }
    
    .feature-item i {
        font-size: 24px;
        color: var(--primary);
        margin-bottom: 8px;
        display: block;
    }
    
    .feature-item .feature-title {
        font-size: 13px;
        font-weight: 600;
        color: var(--text-dark);
    }
    
    .app-version {
        text-align: center;
        padding: 20px;
        color: var(--text-muted);
        font-size: 13px;
    }
    
    .app-logo {
        width: 80px;
        height: 80px;
        margin: 0 auto 16px;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 32px;
    }
</style>
<body>
    <!-- Header -->
    <header class="page-header">
        <div class="header-top">
            <a href="dashboard.php" class="header-back">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1 class="header-title">About</h1>
            <div class="header-action" style="visibility: hidden;"><i class="bi bi-plus"></i></div>
        </div>
    </header>
    
    <!-- Content -->
    <div class="content-container">
        <!-- Hospital Logo/Name -->
        <div class="about-section" style="text-align: center;">
            <div class="app-logo">
                <?php if ($hospitalFavicon): ?>
                    <img src="../../<?= htmlspecialchars($hospitalFavicon) ?>" alt="<?= htmlspecialchars($hospitalDisplayName) ?>" style="width: 100%; height: 100%; object-fit: contain; border-radius: 20px;">
                <?php else: ?>
                    <i class="bi bi-hospital"></i>
                <?php endif; ?>
            </div>
            <h2 style="font-size: 24px; margin-bottom: 8px; justify-content: center;">
                <?= htmlspecialchars($hospitalDisplayName) ?>
            </h2>
            <p style="font-size: 14px; color: var(--text-muted);">Patient Portal App</p>
        </div>
        
        <!-- About Hospital -->
        <div class="about-section">
            <h2><i class="bi bi-building"></i> About Hospital</h2>
            <p>
                <?= htmlspecialchars($hospitalDisplayName) ?> is committed to providing exceptional healthcare services 
                with compassion and excellence. Our patient portal app makes it easy to manage your healthcare 
                needs anytime, anywhere.
            </p>
        </div>
        
        <!-- Contact Information -->
        <div class="about-section">
            <h2><i class="bi bi-telephone"></i> Contact Information</h2>
            
            <?php if ($hospitalAddress): ?>
            <div class="info-item">
                <div class="info-icon">
                    <i class="bi bi-geo-alt"></i>
                </div>
                <div class="info-content">
                    <div class="info-label">Address</div>
                    <div class="info-value"><?= nl2br(htmlspecialchars($hospitalAddress)) ?></div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($hospitalPhone): ?>
            <div class="info-item">
                <div class="info-icon">
                    <i class="bi bi-telephone"></i>
                </div>
                <div class="info-content">
                    <div class="info-label">Phone</div>
                    <div class="info-value">
                        <a href="tel:<?= htmlspecialchars($hospitalPhone) ?>"><?= htmlspecialchars($hospitalPhone) ?></a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($hospitalEmail): ?>
            <div class="info-item">
                <div class="info-icon">
                    <i class="bi bi-envelope"></i>
                </div>
                <div class="info-content">
                    <div class="info-label">Email</div>
                    <div class="info-value">
                        <a href="mailto:<?= htmlspecialchars($hospitalEmail) ?>"><?= htmlspecialchars($hospitalEmail) ?></a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($hospitalWebsite): ?>
            <div class="info-item">
                <div class="info-icon">
                    <i class="bi bi-globe"></i>
                </div>
                <div class="info-content">
                    <div class="info-label">Website</div>
                    <div class="info-value">
                        <a href="<?= htmlspecialchars($hospitalWebsite) ?>" target="_blank"><?= htmlspecialchars($hospitalWebsite) ?></a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- App Features -->
        <div class="about-section">
            <h2><i class="bi bi-stars"></i> App Features</h2>
            <div class="feature-grid">
                <div class="feature-item">
                    <i class="bi bi-calendar-check"></i>
                    <div class="feature-title">Book Appointments</div>
                </div>
                <div class="feature-item">
                    <i class="bi bi-people"></i>
                    <div class="feature-title">Family Members</div>
                </div>
                <div class="feature-item">
                    <i class="bi bi-file-medical"></i>
                    <div class="feature-title">Medical Records</div>
                </div>
                <div class="feature-item">
                    <i class="bi bi-bell"></i>
                    <div class="feature-title">Notifications</div>
                </div>
            </div>
        </div>
        
        <!-- App Version -->
        <div class="app-version">
            <p><strong>Patient Portal App</strong></p>
            <p>Version <span id="appVersion">1.2.0</span></p>
            <p style="margin-top: 12px;">© <?= date('Y') ?> <?= htmlspecialchars($hospitalDisplayName) ?></p>
            <p>All rights reserved</p>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
</body>
</html>
