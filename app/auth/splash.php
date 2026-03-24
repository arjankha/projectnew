<?php
/**
 * Patient App - Splash Screen
 * Brief loading screen that checks auth and redirects appropriately
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';

// Determine redirect URL based on user role/status
$redirectUrl = 'welcome.php'; // Default for non-logged in users

if (isset($_SESSION['user_role'])) {
    $role = $_SESSION['user_role'];
    
    switch ($role) {
        case 'patient':
            if (isset($_SESSION['patient_id'])) {
                $redirectUrl = '../patient/dashboard.php';
            }
            break;
            
        case 'doctor':
            $redirectUrl = '../doctor/dashboard.php';
            break;
            
        case 'nurse':
        case 'receptionist':
        case 'admin':
            $redirectUrl = '../staff/dashboard.php';
            break;
    }
} elseif (isset($_SESSION['patient_id'])) {
    // Legacy support - patient logged in without role set
    $_SESSION['user_role'] = 'patient';
    $redirectUrl = '../patient/dashboard.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../includes/auth-header.php'; ?>
<body class="auth-page splash-page">
    <!-- Background Pattern -->
    <div class="bg-pattern">
        <div class="circle"></div>
        <div class="circle"></div>
    </div>

    <!-- Splash Content -->
    <div class="splash-content">
        <div class="logo-wrapper">
            <div class="logo-ring"></div>
            <div class="logo-ring"></div>
            <div class="logo-box">
                <?php if ($hospitalLogo && file_exists(__DIR__ . '/../../' . $hospitalLogo)): ?>
                    <img src="../../<?= htmlspecialchars($hospitalLogo) ?>" alt="<?= htmlspecialchars($hospitalName) ?>">
                <?php else: ?>
                    <i class="bi bi-hospital logo-icon"></i>
                <?php endif; ?>
            </div>
        </div>

        <h1 class="hospital-name"><?= htmlspecialchars($hospitalDisplayName) ?></h1>

        <div class="loading-dots">
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
        </div>
    </div>

    <!-- Powered By Footer -->
    <div class="powered-by">
        Powered by <strong>MyMediQ HMIS</strong>
    </div>

    <?php $showPoweredBy = false; include __DIR__ . '/../includes/auth-footer.php'; ?>
    
    <script>
        // Redirect after splash animation
        setTimeout(() => {
            window.location.href = '<?= $redirectUrl ?>';
        }, 1500);
    </script>
</body>
</html>