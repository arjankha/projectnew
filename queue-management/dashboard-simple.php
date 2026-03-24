<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/config.php';
require_once '../config/database.php';

// Set temporary session for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['full_name'] = 'Administrator';
    $_SESSION['logged_in'] = true;
}

// Get database connection
try {
    $pdo = getDatabaseConnection();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// If this is an AJAX request for dashboard data
if (isset($_GET['ajax']) && $_GET['ajax'] === 'dashboard_data') {
    header('Content-Type: application/json');
    
    try {
        $dashboard_data = [];
        
        // Get basic statistics
        $stats = [];
        
        // Total services
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_services WHERE status = 'active'");
        $stmt->execute();
        $stats['active_services'] = $stmt->fetchColumn();
        
        // Total counters (check if table exists first)
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM service_counters WHERE status = 'active'");
            $stmt->execute();
            $stats['active_counters'] = $stmt->fetchColumn();
        } catch (Exception $e) {
            $stats['active_counters'] = 0;
        }
        
        // Today's tokens
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE DATE(issued_at) = CURDATE()");
        $stmt->execute();
        $stats['today_tokens'] = $stmt->fetchColumn();
        
        // Waiting tokens (only today's tokens)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'waiting' AND DATE(issued_at) = CURDATE()");
        $stmt->execute();
        $stats['waiting_tokens'] = $stmt->fetchColumn();
        
        // Currently serving (only today's tokens)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'serving' AND DATE(issued_at) = CURDATE()");
        $stmt->execute();
        $stats['serving_tokens'] = $stmt->fetchColumn();
        
        // Served tokens today
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'completed' AND DATE(completed_at) = CURDATE()");
        $stmt->execute();
        $stats['served_today'] = $stmt->fetchColumn();
        
        // Average waiting time (in minutes)
        $stmt = $pdo->prepare("
            SELECT AVG(COALESCE(waiting_time, TIMESTAMPDIFF(MINUTE, issued_at, called_at))) as avg_wait
            FROM queue_tokens 
            WHERE DATE(issued_at) = CURDATE() AND called_at IS NOT NULL
        ");
        $stmt->execute();
        $avg_wait = $stmt->fetchColumn();
        $stats['avg_wait_time'] = $avg_wait ? round($avg_wait, 1) : 0;
        
        // Average service time
        $stmt = $pdo->prepare("
            SELECT AVG(COALESCE(service_time, TIMESTAMPDIFF(MINUTE, called_at, completed_at))) as avg_service
            FROM queue_tokens 
            WHERE DATE(issued_at) = CURDATE() AND completed_at IS NOT NULL
        ");
        $stmt->execute();
        $avg_service = $stmt->fetchColumn();
        $stats['avg_service_time'] = $avg_service ? round($avg_service, 1) : 0;
        
        // Service performance with daily limits
        $stmt = $pdo->prepare("
            SELECT qs.id, qs.name, qs.token_prefix, qs.max_tokens_per_day,
                   COUNT(qt.id) as total_tokens,
                   SUM(CASE WHEN qt.status = 'waiting' THEN 1 ELSE 0 END) as waiting_count,
                   SUM(CASE WHEN qt.status = 'serving' THEN 1 ELSE 0 END) as serving_count,
                   SUM(CASE WHEN qt.status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                   AVG(COALESCE(qt.waiting_time, TIMESTAMPDIFF(MINUTE, qt.issued_at, qt.called_at))) as avg_wait_time,
                   AVG(COALESCE(qt.service_time, TIMESTAMPDIFF(MINUTE, qt.called_at, qt.completed_at))) as avg_service_time
            FROM queue_services qs
            LEFT JOIN queue_tokens qt ON qs.id = qt.service_id AND DATE(qt.issued_at) = CURDATE()
            WHERE qs.status = 'active'
            GROUP BY qs.id, qs.name, qs.token_prefix, qs.max_tokens_per_day
            ORDER BY total_tokens DESC
        ");
        $stmt->execute();
        $service_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Recent activity
        $stmt = $pdo->prepare("
            SELECT qt.token_number, qt.status, qt.issued_at, qt.called_at, qt.completed_at,
                   qs.name as service_name, qs.token_prefix
            FROM queue_tokens qt
            JOIN queue_services qs ON qt.service_id = qs.id
            WHERE DATE(qt.issued_at) = CURDATE()
            ORDER BY qt.updated_at DESC
            LIMIT 10
        ");
        $stmt->execute();
        $recent_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Hourly distribution for today
        $stmt = $pdo->prepare("
            SELECT HOUR(issued_at) as hour, COUNT(*) as count
            FROM queue_tokens 
            WHERE DATE(issued_at) = CURDATE()
            GROUP BY HOUR(issued_at)
            ORDER BY hour
        ");
        $stmt->execute();
        $hourly_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Prepare response
        $dashboard_data = [
            'stats' => $stats,
            'service_performance' => $service_performance,
            'recent_activity' => $recent_activity,
            'hourly_data' => $hourly_data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        echo json_encode($dashboard_data);
        exit();
        
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}

// Get initial dashboard statistics for page load
try {
    $stats = [];
    
    // Total services
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_services WHERE status = 'active'");
    $stmt->execute();
    $stats['active_services'] = $stmt->fetchColumn();
    
    // Total counters
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM service_counters WHERE status = 'active'");
        $stmt->execute();
        $stats['active_counters'] = $stmt->fetchColumn();
    } catch (Exception $e) {
        $stats['active_counters'] = 0;
    }
    
    // Today's tokens
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE DATE(issued_at) = CURDATE()");
    $stmt->execute();
    $stats['today_tokens'] = $stmt->fetchColumn();
    
    
    // Waiting tokens (only today's tokens)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'waiting' AND DATE(issued_at) = CURDATE()");
    $stmt->execute();
    $stats['waiting_tokens'] = $stmt->fetchColumn();
    
    // Currently serving (only today's tokens)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'serving' AND DATE(issued_at) = CURDATE()");
    $stmt->execute();
    $stats['serving_tokens'] = $stmt->fetchColumn();    // Served tokens today
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'completed' AND DATE(completed_at) = CURDATE()");
    $stmt->execute();
    $stats['served_today'] = $stmt->fetchColumn();
    
    // Average waiting time (in minutes)
    $stmt = $pdo->prepare("
        SELECT AVG(COALESCE(waiting_time, TIMESTAMPDIFF(MINUTE, issued_at, called_at))) as avg_wait
        FROM queue_tokens 
        WHERE DATE(issued_at) = CURDATE() AND called_at IS NOT NULL
    ");
    $stmt->execute();
    $avg_wait = $stmt->fetchColumn();
    $stats['avg_wait_time'] = $avg_wait ? round($avg_wait, 1) : 0;
    
    // Average service time
    $stmt = $pdo->prepare("
        SELECT AVG(COALESCE(service_time, TIMESTAMPDIFF(MINUTE, called_at, completed_at))) as avg_service
        FROM queue_tokens 
        WHERE DATE(issued_at) = CURDATE() AND completed_at IS NOT NULL
    ");
    $stmt->execute();
    $avg_service = $stmt->fetchColumn();
    $stats['avg_service_time'] = $avg_service ? round($avg_service, 1) : 0;
    
} catch (Exception $e) {
    echo "Error loading dashboard data: " . $e->getMessage();
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Queue Management Dashboard - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/jpeg" />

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
        .stat-card {
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .real-time-indicator {
            position: absolute;
            top: 10px;
            right: 15px;
            width: 8px;
            height: 8px;
            background: #28a745;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        .quick-action-btn {
            padding: 12px 20px;
            border-radius: 25px;
            border: none;
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 5px;
        }
        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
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
                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">
                            Queue Management Dashboard
                            <div class="real-time-indicator" title="Real-time updates active"></div>
                        </h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="../index.php">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Queue Management</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Dashboard</a>
                            </li>
                        </ul>
                        <div class="text-muted small">
                            <i class="fas fa-clock"></i> Last updated: <span id="lastUpdated"><?php echo date('H:i:s'); ?></span>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">
                                        <i class="fas fa-bolt text-warning"></i> Quick Actions
                                    </h5>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="issue-token.php" class="btn btn-primary quick-action-btn">
                                            <i class="fas fa-ticket-alt me-2"></i>Issue Token
                                        </a>
                                        <a href="call-token.php" class="btn btn-success quick-action-btn">
                                            <i class="fas fa-microphone me-2"></i>Call Token
                                        </a>
                                        <a href="services/" class="btn btn-info quick-action-btn">
                                            <i class="fas fa-cogs me-2"></i>Manage Services
                                        </a>
                                        <a href="counters/" class="btn btn-warning quick-action-btn">
                                            <i class="fas fa-desktop me-2"></i>Manage Counters
                                        </a>
                                        <a href="service-display.php" class="btn btn-secondary quick-action-btn" target="_blank">
                                            <i class="fas fa-tv me-2"></i>Display Screen
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Enhanced Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-cogs"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Active Services</p>
                                                <h4 class="card-title" id="activeServices"><?php echo $stats['active_services']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                                <i class="fas fa-desktop"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Active Counters</p>
                                                <h4 class="card-title" id="activeCounters"><?php echo $stats['active_counters']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                                <i class="fas fa-ticket-alt"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Today's Tokens</p>
                                                <h4 class="card-title" id="todayTokens"><?php echo $stats['today_tokens']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-warning bubble-shadow-small">
                                                <i class="fas fa-clock"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Waiting Now</p>
                                                <h4 class="card-title" id="waitingTokens"><?php echo $stats['waiting_tokens']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-danger bubble-shadow-small">
                                                <i class="fas fa-user-friends"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Currently Serving</p>
                                                <h4 class="card-title" id="servingTokens"><?php echo $stats['serving_tokens']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                                <i class="fas fa-check"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Served Today</p>
                                                <h4 class="card-title" id="servedToday"><?php echo $stats['served_today']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                                <i class="fas fa-stopwatch"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Avg Wait Time</p>
                                                <h4 class="card-title" id="avgWaitTime"><?php echo $stats['avg_wait_time']; ?> min</h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-tachometer-alt"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Avg Service Time</p>
                                                <h4 class="card-title" id="avgServiceTime"><?php echo $stats['avg_service_time']; ?> min</h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Enhanced Content Sections -->
                    <div class="row">
                        <!-- Service Performance with Daily Limits -->
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-chart-line text-primary"></i> 
                                        Service Performance & Daily Limits
                                    </div>
                                </div>
                                <div class="card-body" id="servicePerformanceContainer">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Service</th>
                                                    <th>Daily Usage</th>
                                                    <th>Queue Status</th>
                                                    <th>Performance</th>
                                                </tr>
                                            </thead>
                                            <tbody id="servicePerformanceTable">
                                                <tr>
                                                    <td colspan="4" class="text-center">
                                                        <i class="fas fa-spinner fa-spin"></i> Loading...
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Hourly Distribution Chart -->
                            <div class="card mt-3">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-clock text-info"></i> 
                                        Token Distribution Today
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div style="position: relative; height: 300px;">
                                        <canvas id="hourlyChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column: Recent Activity -->
                        <div class="col-md-4">
                            <!-- Recent Activity -->
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-history text-warning"></i> 
                                        Recent Activity
                                    </div>
                                </div>
                                <div class="card-body pb-0" id="recentActivityContainer">
                                    <div class="text-center">
                                        <i class="fas fa-spinner fa-spin"></i> Loading...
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

    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Bootstrap Notify -->
    <script src="<?php echo asset('js/plugin/bootstrap-notify/bootstrap-notify.min.js'); ?>"></script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
    // Global variables
    let hourlyChart;
    let lastUpdateTime = new Date();

    // Initialize dashboard
    $(document).ready(function() {
        console.log('Dashboard initializing...');
        initializeHourlyChart();
        updateDashboard();
        
        // Set up auto-refresh every 15 seconds
        setInterval(updateDashboard, 15000);
        
        // Update last updated time every second
        setInterval(updateLastUpdatedTime, 1000);
    });

    // Initialize hourly distribution chart
    function initializeHourlyChart() {
        console.log('Initializing hourly chart...');
        const ctx = document.getElementById('hourlyChart').getContext('2d');
        
        hourlyChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['6AM', '7AM', '8AM', '9AM', '10AM', '11AM', '12PM', '1PM', '2PM', '3PM', '4PM', '5PM'],
                datasets: [{
                    label: 'Tokens Issued',
                    data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
                    backgroundColor: 'rgba(21, 114, 232, 0.8)',
                    borderColor: 'rgba(21, 114, 232, 1)',
                    borderWidth: 1,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // Update entire dashboard with AJAX
    function updateDashboard() {
        console.log('Updating dashboard...');
        $.ajax({
            url: 'dashboard-simple.php?ajax=dashboard_data',
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                console.log('Dashboard data received:', data);
                if (data.error) {
                    console.error('Dashboard error:', data.error);
                    return;
                }
                
                updateStatistics(data.stats);
                updateServicePerformance(data.service_performance);
                updateRecentActivity(data.recent_activity);
                updateHourlyChart(data.hourly_data);
                
                lastUpdateTime = new Date();
                $('#lastUpdated').text(new Date().toLocaleTimeString());
            },
            error: function(xhr, status, error) {
                console.error('Failed to update dashboard:', error);
            }
        });
    }

    // Update statistics cards
    function updateStatistics(stats) {
        $('#activeServices').text(stats.active_services);
        $('#activeCounters').text(stats.active_counters);
        $('#todayTokens').text(stats.today_tokens);
        $('#waitingTokens').text(stats.waiting_tokens);
        $('#servingTokens').text(stats.serving_tokens);
        $('#servedToday').text(stats.served_today);
        $('#avgWaitTime').text(stats.avg_wait_time + ' min');
        $('#avgServiceTime').text(stats.avg_service_time + ' min');
    }

    // Update service performance table
    function updateServicePerformance(services) {
        let html = '';
        
        if (services.length === 0) {
            html = '<tr><td colspan="4" class="text-center text-muted">No service activity today.</td></tr>';
        } else {
            services.forEach(function(service) {
                const limitReached = service.max_tokens_per_day && service.total_tokens >= service.max_tokens_per_day;
                const limitWarning = service.max_tokens_per_day && service.total_tokens >= (service.max_tokens_per_day * 0.8);
                
                let limitHtml = '';
                if (service.max_tokens_per_day) {
                    const percentage = (service.total_tokens / service.max_tokens_per_day) * 100;
                    const progressClass = percentage >= 100 ? 'bg-danger' : 
                                        percentage >= 80 ? 'bg-warning' : 'bg-success';
                    
                    limitHtml = `
                        <div class="small">
                            ${service.total_tokens}/${service.max_tokens_per_day} tokens
                            <div class="progress" style="height: 6px; margin-top: 5px;">
                                <div class="progress-bar ${progressClass}" style="width: ${Math.min(percentage, 100)}%"></div>
                            </div>
                        </div>
                    `;
                } else {
                    limitHtml = `<div class="small">${service.total_tokens} tokens<br><span class="text-muted">Unlimited</span></div>`;
                }
                
                const queueStatus = `
                    <div class="small">
                        <span class="badge badge-warning">${service.waiting_count} waiting</span>
                        <span class="badge badge-danger">${service.serving_count} serving</span>
                        <span class="badge badge-success">${service.completed_count} done</span>
                    </div>
                `;
                
                const performance = `
                    <div class="small">
                        Wait: ${service.avg_wait_time ? Math.round(service.avg_wait_time * 10) / 10 + 'm' : '-'}<br>
                        Service: ${service.avg_service_time ? Math.round(service.avg_service_time * 10) / 10 + 'm' : '-'}
                    </div>
                `;
                
                html += `
                    <tr ${limitReached ? 'class="table-danger"' : (limitWarning ? 'class="table-warning"' : '')}>
                        <td>
                            <strong>${service.name}</strong><br>
                            <small class="text-muted">${service.token_prefix}</small>
                            ${limitReached ? '<i class="fas fa-exclamation-triangle text-danger ms-1" title="Daily limit reached"></i>' : ''}
                        </td>
                        <td>${limitHtml}</td>
                        <td>${queueStatus}</td>
                        <td>${performance}</td>
                    </tr>
                `;
            });
        }
        
        $('#servicePerformanceTable').html(html);
    }

    // Update recent activity
    function updateRecentActivity(activities) {
        let html = '';
        
        if (activities.length === 0) {
            html = '<div class="text-center text-muted">No recent activity.</div>';
        } else {
            activities.slice(0, 8).forEach(function(activity) {
                const statusColor = activity.status === 'completed' ? 'success' : 
                                  activity.status === 'serving' ? 'danger' : 
                                  activity.status === 'called' ? 'warning' : 'primary';
                
                const timeAgo = getTimeAgo(activity.issued_at);
                
                html += `
                    <div class="d-flex align-items-center pb-3">
                        <div class="avatar avatar-sm">
                            <span class="avatar-title bg-${statusColor}">${activity.token_prefix}</span>
                        </div>
                        <div class="flex-1 ms-3">
                            <h6 class="fw-semibold mb-1">
                                ${activity.token_prefix}${activity.token_number}
                                <span class="badge badge-${statusColor} ms-1">${activity.status}</span>
                            </h6>
                            <p class="text-muted mb-0 small">
                                ${activity.service_name}
                            </p>
                            <p class="text-muted mb-0 small">${timeAgo}</p>
                        </div>
                    </div>
                `;
            });
        }
        
        $('#recentActivityContainer').html(html);
    }

    // Update hourly chart
    function updateHourlyChart(hourlyData) {
        // Create array for all hours (6 AM to 5 PM)
        const hours = Array.from({length: 12}, (_, i) => i + 6);
        const data = hours.map(hour => {
            const found = hourlyData.find(item => parseInt(item.hour) === hour);
            return found ? found.count : 0;
        });
        
        hourlyChart.data.datasets[0].data = data;
        hourlyChart.update('none');
    }

    // Helper function to get time ago
    function getTimeAgo(dateString) {
        const now = new Date();
        const date = new Date(dateString);
        const diff = Math.floor((now - date) / 1000);
        
        if (diff < 60) return 'Just now';
        if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
        if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
        return Math.floor(diff / 86400) + 'd ago';
    }

    // Update last updated time display
    function updateLastUpdatedTime() {
        const now = new Date();
        const diff = Math.floor((now - lastUpdateTime) / 1000);
        
        if (diff < 60) {
            $('#lastUpdated').text(`${Math.max(0, diff)}s ago`);
        } else {
            $('#lastUpdated').text(lastUpdateTime.toLocaleTimeString());
        }
    }
    </script>
</body>
</html>
