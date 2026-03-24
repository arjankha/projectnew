<?php
/**
 * Initial Setup - One file handles everything
 * Just include this file and everything is loaded automatically
 */

// Start session if not already started (avoid headers already sent issues)
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

// Load configuration
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/../config/config.php';
}

// Load database connection (use config version to avoid conflicts)
if (!function_exists('getDatabaseConnection')) {
    require_once __DIR__ . '/../config/database.php';
}

// Load common core files
require_once __DIR__ . '/core/auth.php';
require_once __DIR__ . '/permissions.php';
require_once __DIR__ . '/permission_check.php';
require_once __DIR__ . '/settings_helper.php';

// Add asset() function alias for backward compatibility
if (!function_exists('asset')) {
    function asset($path = '') {
        return assets($path);
    }
}

// Authentication check (unless on login/register page or public routes)
$isPublicPage = strpos($_SERVER['SCRIPT_NAME'], 'login') !== false || 
                strpos($_SERVER['SCRIPT_NAME'], 'register') !== false ||
                strpos($_SERVER['SCRIPT_NAME'], 'route.php') !== false ||
                strpos($_SERVER['SCRIPT_NAME'], 'index.php') !== false ||
                basename($_SERVER['SCRIPT_NAME']) === 'index.php';

if (!$isPublicPage) {
    if (!isLoggedIn()) {
        header('Location: ' . url('auth/login.php'));
        exit;
    }
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['user_id'] = 1;
    }
}

// Auto-detect page title from filename
$filename = basename($_SERVER['SCRIPT_NAME'], '.php');
$pageTitle = ucfirst(str_replace(['-', '_'], ' ', $filename)) . ' - ' . APP_NAME;

// Check if it's a simple page (login, etc.)
$isSimplePage = strpos($_SERVER['SCRIPT_NAME'], 'login') !== false || 
                strpos($_SERVER['SCRIPT_NAME'], 'register') !== false;

// Start output buffering to capture any content before DOCTYPE
ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo $pageTitle; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/jpeg" />

    <!-- Meta Tags -->
    <meta name="description" content="MyMediQ Hospital Management Information System" />
    <meta name="keywords" content="hospital, medical, management, HMIS, healthcare" />
    <meta name="author" content="MyMediQ Team" />

    <!-- Fonts and Icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
    <script>
        WebFont.load({
            google: { families: ["Public+Sans:300,400,500,600,700"] },
            custom: {
                families: ["Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"],
                urls: ["<?php echo asset('css/fonts.min.css'); ?>"],
            },
            active: function () {
                sessionStorage.fonts = true;
            },
        });
    </script>

    <!-- ALL CSS FILES -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/demo.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="<?php echo asset('css/select2.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/select2-bootstrap-5-theme.min.css'); ?>" />
    <!-- DataTables CSS from CDN -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" />
    <!-- Bootstrap Datepicker CSS from CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css" />
    <!-- Custom Admin Styles -->
    <link rel="stylesheet" href="<?php echo asset('css/admin-custom.css'); ?>" />
    
    <style>
        .select2-container { width: 100% !important; }
        .select2-container--bootstrap-5 .select2-selection { min-height: 38px; }
    </style>
</head>

<body>
    <?php if ($isSimplePage): ?>
        <!-- Simple Layout (Login, etc.) -->
        <div class="container-fluid">
    <?php else: ?>
        <!-- Full Layout with Sidebar and Navbar -->
        <div class="wrapper">
            <!-- SIDEBAR -->
            <div class="sidebar sidebar-fix" data-background-color="dark">
                <div class="sidebar-logo">
                    <div class="logo-header" data-background-color="dark">
                        <a href="<?php echo url('index.php'); ?>" class="logo">
                            <img src="<?php echo asset('img/mymediq/mymediqwhite.png'); ?>" alt="MyMediQ" class="navbar-brand" height="35" />
                        </a>
                        <div class="nav-toggle">
                            <button class="btn btn-toggle toggle-sidebar">
                                <i class="gg-menu-right"></i>
                            </button>
                            <button class="btn btn-toggle sidenav-toggler">
                                <i class="gg-menu-left"></i>
                            </button>
                        </div>
                        <button class="topbar-toggler more">
                            <i class="gg-more-vertical-alt"></i>
                        </button>
                    </div>
                </div>
                <div class="sidebar-wrapper scrollbar scrollbar-inner">
                    <div class="sidebar-content">
                        <?php include __DIR__ . '/sidebar.php'; ?>
                    </div>
                </div>
            </div>

            <div class="main-panel">
                <!-- NAVBAR -->
                <?php include __DIR__ . '/navbar.php'; ?>

                <div class="container">
                    <div class="page-inner">
    <?php endif; ?>

<?php
// Register shutdown function to handle closing tags and scripts
register_shutdown_function('closeMyMediQLayout');

function closeMyMediQLayout() {
    global $isSimplePage, $message, $error;
    
    // Skip HTML output for AJAX requests
    if (!empty($GLOBALS['AJAX_REQUEST'])) {
        return;
    }
    
    // Get buffered content
    $content = ob_get_clean();
    
    // Close layout
    if ($isSimplePage) {
        echo $content . "\n</div> <!-- End container-fluid -->";
    } else {
        echo $content . "\n                    </div>\n                </div>";
        include __DIR__ . '/footer.php';
        echo "\n            </div>\n        </div>";
    }
    
    // Auto-display alerts
    if (isset($message) && !empty($message)) {
        echo '<script>
        $(document).ready(function() {
            $("body").prepend(\'<div class="alert alert-success alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999;"><i class="fas fa-check-circle me-2"></i>' . addslashes(htmlspecialchars($message)) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>\');
            setTimeout(function() { $(".alert").fadeOut(); }, 5000);
        });
        </script>';
    }
    
    if (isset($error) && !empty($error)) {
        echo '<script>
        $(document).ready(function() {
            $("body").prepend(\'<div class="alert alert-danger alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999;"><i class="fas fa-exclamation-triangle me-2"></i>' . addslashes(htmlspecialchars($error)) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>\');
            setTimeout(function() { $(".alert").fadeOut(); }, 5000);
        });
        </script>';
    }

    // Output the common scripts
    echo '
    <script>
        $(document).ready(function() {
            // Initialize Select2 for all select2 classes
            $(\'.select2, .select2-filter\').select2({
                theme: \'bootstrap-5\',
                width: \'100%\',
                placeholder: $(this).data(\'placeholder\') || \'Select an option\',
                allowClear: true
            });
            
            // Initialize DataTables
            $(\'.datatable\').DataTable({
                responsive: true,
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]]
            });
            
            // Initialize date pickers
            $(\'.datepicker\').datepicker({
                format: \'yyyy-mm-dd\',
                autoclose: true,
                todayHighlight: true
            });
            
            // Auto form validation
            $(\'input[name="confirm_password"]\').on(\'input\', function() {
                const confirmField = $(this);
                const newPassword = $(\'input[name="new_password"], input[name="password"]\').val();
                const confirmPassword = confirmField.val();
                
                if (newPassword !== confirmPassword) {
                    confirmField[0].setCustomValidity(\'Passwords do not match\');
                    confirmField.addClass(\'is-invalid\');
                } else {
                    confirmField[0].setCustomValidity(\'\');
                    confirmField.removeClass(\'is-invalid\');
                }
            });
            
            $(\'form\').on(\'submit\', function(e) {
                const form = $(this);
                const newPassword = form.find(\'input[name="new_password"], input[name="password"]\').val();
                const confirmPassword = form.find(\'input[name="confirm_password"]\').val();
                
                if (newPassword && confirmPassword && newPassword !== confirmPassword) {
                    e.preventDefault();
                    alert(\'Passwords do not match\');
                    return false;
                }
            });
            
            // Initialize tooltips
            $(\'[data-bs-toggle="tooltip"]\').tooltip();
            $(\'[data-bs-toggle="popover"]\').popover();
        });
    </script>
</body>
</html>';
}
?>