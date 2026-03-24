<?php
/**
 * Patient App - Welcome Screen
 * Modern animated welcome screen for new users
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['patient_id'])) {
    header('Location: ../patient/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../includes/auth-header.php'; ?>
<body class="auth-page welcome-page">
    <!-- Background Pattern -->
    <div class="bg-pattern">
        <div class="circle"></div>
        <div class="circle"></div>
        <div class="circle"></div>
    </div>

    <!-- Main Content -->
    <div class="welcome-container">
        <div class="logo-wrapper">
            <div class="logo-ring"></div>
            <div class="logo-ring"></div>
            <div class="logo-box">
                <?php if ($hospitalLogo && file_exists(__DIR__ . '/../../' . $hospitalLogo)): ?>
                    <img src="../../<?= htmlspecialchars($hospitalLogo) ?>" alt="<?= htmlspecialchars($hospitalName) ?>">
                <?php else: ?>
                    <i class="bi bi-hospital"></i>
                <?php endif; ?>
            </div>
        </div>

        <h1 class="welcome-title"><?= htmlspecialchars($hospitalDisplayName) ?></h1>
        <p class="welcome-tagline"><?= htmlspecialchars($hospitalTagline) ?></p>
    </div>

    <!-- Bottom Actions -->
    <div class="welcome-bottom">
        <p class="section-label">New Patient?</p>
        <a href="signup.php" class="btn-get-started">
            Get Started
            <i class="bi bi-arrow-right"></i>
        </a>
        
        <p class="section-label">Already have an account?</p>
        <a href="login.php" class="btn-signin">
            Sign In
            <i class="bi bi-box-arrow-in-right"></i>
        </a>
        
        <!-- Emergency SOS Link -->
        <a href="../patient/sos.php" class="sos-link">
            <i class="bi bi-exclamation-triangle-fill"></i>
            Emergency SOS
        </a>
        
        <div class="powered-by">
            Powered by <strong>MyMediQ HMIS</strong>
        </div>
    </div>

    <?php $showPoweredBy = false; include __DIR__ . '/../includes/auth-footer.php'; ?>
</body>
</html>