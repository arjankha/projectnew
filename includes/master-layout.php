<?php
/**
 * MyMediQ Master Layout - Single File for Everything
 * 
 * This file includes ALL CSS, JS, header, footer, navbar, sidebar automatically
 * No need for separate includes - just use this one file
 * 
 * Usage:
 * $pageTitle = "Your Page Title";
 * $pageContent = "your-content.php"; // or leave empty for inline content
 * include '../../includes/master-layout.php';
 * // Your content goes here if $pageContent is not set
 * include '../../includes/master-layout-end.php';
 */

// Load configuration
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/../config/config.php';
}

// Auto-detect page title from filename if not set
if (!isset($pageTitle)) {
    $filename = basename($_SERVER['SCRIPT_NAME'], '.php');
    $pageTitle = ucfirst(str_replace(['-', '_'], ' ', $filename)) . ' - ' . APP_NAME;
}

// Set other defaults
if (!isset($skipAuth)) {
    $skipAuth = false;
}

if (!isset($isSimplePage)) {
    $isSimplePage = false;
}

if (!isset($pageContent)) {
    $pageContent = null;
}

if (!isset($customCSS)) {
    $customCSS = [];
}

if (!isset($customJS)) {
    $customJS = [];
}

// Auto-detect inline CSS and JS from the including page
if (!isset($inlineCSS)) {
    $inlineCSS = '';
}

if (!isset($inlineJS)) {
    $inlineJS = '';
}

// Auto-include common validation for forms
if (strpos(strtolower(file_get_contents($_SERVER['SCRIPT_FILENAME'])), '<form') !== false) {
    $inlineJS .= '
    // Auto password confirmation validation
    $("input[name=\"confirm_password\"]").on("input", function() {
        const confirmField = $(this);
        const newPassword = $("input[name=\"new_password\"], input[name=\"password\"]").val();
        const confirmPassword = confirmField.val();
        
        if (newPassword !== confirmPassword) {
            confirmField[0].setCustomValidity("Passwords do not match");
            confirmField.addClass("is-invalid");
        } else {
            confirmField[0].setCustomValidity("");
            confirmField.removeClass("is-invalid");
        }
    });
    
    // Auto form validation
    $("form").on("submit", function(e) {
        const form = $(this);
        const newPassword = form.find("input[name=\"new_password\"], input[name=\"password\"]").val();
        const confirmPassword = form.find("input[name=\"confirm_password\"]").val();
        
        if (newPassword && confirmPassword && newPassword !== confirmPassword) {
            e.preventDefault();
            alert("Passwords do not match");
            return false;
        }
    });';
}

// Authentication check (unless skipped)
if (!$skipAuth) {
    session_start();
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        header('Location: ' . url('auth/login.php'));
        exit;
    }
    
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['user_id'] = 1;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo $pageTitle . ' - ' . APP_NAME; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- Meta Tags -->
    <meta name="description" content="MyMediQ Hospital Management Information System" />
    <meta name="keywords" content="hospital, medical, management, HMIS, healthcare" />
    <meta name="author" content="MyMediQ Team" />

    <!-- Fonts and Icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
    <script>
        WebFont.load({
            google: { families: ["Public Sans:300,400,500,600,700"] },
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
    <!-- Core CSS -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/demo.css'); ?>" />
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <!-- Select2 -->
    <link rel="stylesheet" href="<?php echo asset('css/select2.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/select2-bootstrap-5-theme.min.css'); ?>" />
    
    <!-- DataTables -->
    <link rel="stylesheet" href="<?php echo asset('js/plugin/datatables/datatables.min.css'); ?>" />
    
    <!-- Date Picker -->
    <link rel="stylesheet" href="<?php echo asset('js/plugin/datepicker/datepicker3.css'); ?>" />
    
    <!-- Custom CSS for specific pages -->
    <?php if (!empty($customCSS)): ?>
        <?php foreach ($customCSS as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>" />
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inline CSS -->
    <?php if (!empty($inlineCSS)): ?>
        <style><?php echo $inlineCSS; ?></style>
    <?php endif; ?>
    
    <!-- Global CSS fixes -->
    <style>
        .select2-container {
            width: 100% !important;
        }
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
        }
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
                    <!-- Logo Header -->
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
                    <!-- End Logo Header -->
                </div>
                <div class="sidebar-wrapper scrollbar scrollbar-inner">
                    <div class="sidebar-content">
                        <?php include __DIR__ . '/sidebar.php'; ?>
                    </div>
                </div>
            </div>
            <!-- End Sidebar -->

            <div class="main-panel">
                <!-- NAVBAR -->
                <div class="main-header">
                    <div class="main-header-logo">
                        <!-- Logo Header -->
                        <div class="logo-header" data-background-color="dark">
                            <a href="<?php echo url('index.php'); ?>" class="logo">
                                <img src="<?php echo asset('img/mymediq/mymediqwhite.png'); ?>" alt="MyMediQ" class="navbar-brand" height="35" />
                            </a>
                            <button class="navbar-toggler sidenav-toggler ml-auto" type="button" data-toggle="collapse" data-target="collapse" aria-expanded="false" aria-label="Toggle navigation">
                                <span class="navbar-toggler-icon">
                                    <i class="icon-menu"></i>
                                </span>
                            </button>
                            <button class="topbar-toggler more">
                                <i class="icon-options-vertical"></i>
                            </button>
                        </div>
                        <!-- End Logo Header -->
                    </div>
                    <?php include __DIR__ . '/navbar.php'; ?>
                </div>
                <!-- End Navbar -->

                <div class="container">
                    <div class="page-inner">
    <?php endif; ?>

    <!-- MAIN CONTENT AREA -->
    <?php 
    if ($pageContent && file_exists($pageContent)) {
        include $pageContent;
    } elseif ($pageContent) {
        echo "<!-- Content file not found: " . $pageContent . " -->";
    }
    // If no $pageContent specified, content should be added inline after this include
    ?>