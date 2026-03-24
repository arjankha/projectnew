<?php
session_start();
require_once '../config/config.php';
require_once '../includes/permission_check.php';

// Check permission for reports
checkPagePermission('reports.view');

$pdo = getDatabaseConnection();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Reports - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../includes/favicon.php'; ?>

    <!-- Fonts and icons -->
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
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    
    <style>
        .report-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border-radius: 12px;
            border: none;
            cursor: pointer;
        }
        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .report-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        .icon-fonepay { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); }
        .icon-financial { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .icon-patients { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .icon-appointments { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .icon-inventory { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .icon-hr { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
        .report-category {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .page-header-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-right: 15px;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">
                            <div class="d-flex align-items-center">
                                <div class="page-header-icon">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                Reports Dashboard
                            </div>
                        </h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="<?php echo url('index.php'); ?>">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Reports</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Payment Reports Section -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="text-muted mb-3"><i class="fas fa-credit-card me-2"></i>Payment Reports</h5>
                        </div>
                        
                        <!-- FonePay Transaction Report -->
                        <div class="col-md-4 col-lg-3 mb-3">
                            <a href="fonepay-transactions.php" class="text-decoration-none">
                                <div class="card report-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="report-icon icon-fonepay">
                                                <i class="fas fa-mobile-alt"></i>
                                            </div>
                                            <div class="ms-3">
                                                <span class="report-category text-primary">Payment</span>
                                                <h6 class="mb-0 fw-bold">FonePay Transactions</h6>
                                            </div>
                                        </div>
                                        <p class="text-muted small mb-0">
                                            View all FonePay payment transactions with date filters and export options.
                                        </p>
                                    </div>
                                    <div class="card-footer bg-transparent border-0">
                                        <small class="text-primary">View Report <i class="fas fa-arrow-right ms-1"></i></small>
                                    </div>
                                </div>
                            </a>
                        </div>

                        <!-- Daily Collection Report (Placeholder) -->
                        <div class="col-md-4 col-lg-3 mb-3">
                            <div class="card report-card h-100 opacity-50">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon icon-financial">
                                            <i class="fas fa-cash-register"></i>
                                        </div>
                                        <div class="ms-3">
                                            <span class="report-category text-success">Financial</span>
                                            <h6 class="mb-0 fw-bold">Daily Collection</h6>
                                        </div>
                                    </div>
                                    <p class="text-muted small mb-0">
                                        Daily collection summary by payment method.
                                    </p>
                                </div>
                                <div class="card-footer bg-transparent border-0">
                                    <small class="text-muted"><i class="fas fa-clock me-1"></i>Coming Soon</small>
                                </div>
                            </div>
                        </div>

                        <!-- Revenue Report (Placeholder) -->
                        <div class="col-md-4 col-lg-3 mb-3">
                            <div class="card report-card h-100 opacity-50">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon icon-financial">
                                            <i class="fas fa-chart-line"></i>
                                        </div>
                                        <div class="ms-3">
                                            <span class="report-category text-success">Financial</span>
                                            <h6 class="mb-0 fw-bold">Revenue Report</h6>
                                        </div>
                                    </div>
                                    <p class="text-muted small mb-0">
                                        Monthly and yearly revenue analysis.
                                    </p>
                                </div>
                                <div class="card-footer bg-transparent border-0">
                                    <small class="text-muted"><i class="fas fa-clock me-1"></i>Coming Soon</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Patient Reports Section -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="text-muted mb-3"><i class="fas fa-users me-2"></i>Patient Reports</h5>
                        </div>
                        
                        <!-- Patient Registration Report (Placeholder) -->
                        <div class="col-md-4 col-lg-3 mb-3">
                            <div class="card report-card h-100 opacity-50">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon icon-patients">
                                            <i class="fas fa-user-plus"></i>
                                        </div>
                                        <div class="ms-3">
                                            <span class="report-category text-info">Patient</span>
                                            <h6 class="mb-0 fw-bold">Patient Registration</h6>
                                        </div>
                                    </div>
                                    <p class="text-muted small mb-0">
                                        New patient registrations by date range.
                                    </p>
                                </div>
                                <div class="card-footer bg-transparent border-0">
                                    <small class="text-muted"><i class="fas fa-clock me-1"></i>Coming Soon</small>
                                </div>
                            </div>
                        </div>

                        <!-- Appointment Report (Placeholder) -->
                        <div class="col-md-4 col-lg-3 mb-3">
                            <div class="card report-card h-100 opacity-50">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon icon-appointments">
                                            <i class="fas fa-calendar-alt"></i>
                                        </div>
                                        <div class="ms-3">
                                            <span class="report-category text-danger">Appointments</span>
                                            <h6 class="mb-0 fw-bold">Appointment Summary</h6>
                                        </div>
                                    </div>
                                    <p class="text-muted small mb-0">
                                        Appointment statistics by doctor and department.
                                    </p>
                                </div>
                                <div class="card-footer bg-transparent border-0">
                                    <small class="text-muted"><i class="fas fa-clock me-1"></i>Coming Soon</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Quick Overview</h4>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-md-3">
                                            <div class="py-3">
                                                <i class="fas fa-file-alt fa-3x text-primary mb-3"></i>
                                                <h5 class="mb-0">1</h5>
                                                <small class="text-muted">Active Reports</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="py-3">
                                                <i class="fas fa-hourglass-half fa-3x text-warning mb-3"></i>
                                                <h5 class="mb-0">5</h5>
                                                <small class="text-muted">Coming Soon</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="py-3">
                                                <i class="fas fa-download fa-3x text-success mb-3"></i>
                                                <h5 class="mb-0">CSV/Excel</h5>
                                                <small class="text-muted">Export Formats</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="py-3">
                                                <i class="fas fa-print fa-3x text-info mb-3"></i>
                                                <h5 class="mb-0">PDF</h5>
                                                <small class="text-muted">Print Ready</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
</body>
</html>
