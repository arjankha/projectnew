<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/config.php';
require_once '../includes/session.php';

// Set temporary session for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['full_name'] = 'Administrator';
}

require_once '../config/database.php';

// Get database connection
$pdo = getDatabaseConnection();

try {
    // Get statistics
    $today = date('Y-m-d');
    
    // Today's tokens
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM queue_tokens 
        WHERE DATE(issued_at) = ?
    ");
    $stmt->execute([$today]);
    $today_tokens = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Status counts
    $status_counts = [];
    $statuses = ['waiting', 'called', 'serving', 'completed', 'cancelled', 'no_show'];
    
    foreach ($statuses as $status) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM queue_tokens 
            WHERE status = ? AND DATE(issued_at) = ?
        ");
        $stmt->execute([$status, $today]);
        $status_counts[$status] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    // Get filter parameters
    $filter_date = $_GET['date'] ?? $today;
    $filter_status = $_GET['status'] ?? '';
    $filter_service = $_GET['service'] ?? '';
    
    // Build query with filters
    $where_conditions = ["DATE(qt.issued_at) = ?"];
    $params = [$filter_date];
    
    if (!empty($filter_status)) {
        $where_conditions[] = "qt.status = ?";
        $params[] = $filter_status;
    }
    
    if (!empty($filter_service)) {
        $where_conditions[] = "qt.service_id = ?";
        $params[] = $filter_service;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Fetch tokens with filters
    $stmt = $pdo->prepare("
        SELECT qt.*, 
               qs.name as service_name, 
               qs.service_code, 
               qs.token_prefix,
               sc.counter_name,
               u.full_name as served_by_name
        FROM queue_tokens qt
        LEFT JOIN queue_services qs ON qt.service_id = qs.id
        LEFT JOIN service_counters sc ON qt.counter_id = sc.id
        LEFT JOIN users u ON qt.served_by = u.id
        WHERE {$where_clause}
        ORDER BY qt.issued_at DESC
    ");
    $stmt->execute($params);
    $tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get services for filter dropdown
    $stmt = $pdo->prepare("
        SELECT id, name, service_code 
        FROM queue_services 
        WHERE status = 'active' 
        ORDER BY name
    ");
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(Exception $e) {
    error_log("Token Management Error: " . $e->getMessage());
    $today_tokens = 0;
    $status_counts = array_fill_keys(['waiting', 'called', 'serving', 'completed', 'cancelled', 'no_show'], 0);
    $tokens = [];
    $services = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Token Management - <?php echo APP_NAME; ?></title>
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
        .status-badge {
            font-size: 0.75rem;
            padding: 0.3rem 0.6rem;
        }
        .filter-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .priority-badge {
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include '../includes/sidebar.php'; ?>

        <!-- Main Panel -->
        <div class="main-panel">
            <!-- Navbar -->
            <?php include '../includes/navbar.php'; ?>

            <!-- Main Content -->
            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Token Management</h3>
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
                                <a href="index.php">Queue Management</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Token Management</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row">
                        <div class="col-sm-6 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-ticket-alt"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Total</p>
                                                <h4 class="card-title"><?php echo $today_tokens; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-warning bubble-shadow-small">
                                                <i class="fas fa-hourglass-half"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Waiting</p>
                                                <h4 class="card-title"><?php echo $status_counts['waiting']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                                <i class="fas fa-user-clock"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Serving</p>
                                                <h4 class="card-title"><?php echo $status_counts['serving']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Completed</p>
                                                <h4 class="card-title"><?php echo $status_counts['completed']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-danger bubble-shadow-small">
                                                <i class="fas fa-times-circle"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Cancelled</p>
                                                <h4 class="card-title"><?php echo $status_counts['cancelled']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                                <i class="fas fa-user-slash"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">No Show</p>
                                                <h4 class="card-title"><?php echo $status_counts['no_show']; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="filter-card">
                                <form method="GET" action="">
                                    <div class="row align-items-end">
                                        <div class="col-md-3">
                                            <label for="date">Date</label>
                                            <input type="date" class="form-control" id="date" name="date" 
                                                   value="<?php echo htmlspecialchars($filter_date); ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label for="status">Status</label>
                                            <select class="form-control" id="status" name="status">
                                                <option value="">All Statuses</option>
                                                <option value="waiting" <?php echo ($filter_status == 'waiting') ? 'selected' : ''; ?>>Waiting</option>
                                                <option value="called" <?php echo ($filter_status == 'called') ? 'selected' : ''; ?>>Called</option>
                                                <option value="serving" <?php echo ($filter_status == 'serving') ? 'selected' : ''; ?>>Serving</option>
                                                <option value="completed" <?php echo ($filter_status == 'completed') ? 'selected' : ''; ?>>Completed</option>
                                                <option value="cancelled" <?php echo ($filter_status == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                                <option value="no_show" <?php echo ($filter_status == 'no_show') ? 'selected' : ''; ?>>No Show</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="service">Service</label>
                                            <select class="form-control" id="service" name="service">
                                                <option value="">All Services</option>
                                                <?php foreach ($services as $service): ?>
                                                    <option value="<?php echo $service['id']; ?>" 
                                                            <?php echo ($filter_service == $service['id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($service['name']); ?> (<?php echo htmlspecialchars($service['service_code']); ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa fa-filter"></i> Filter
                                            </button>
                                            <a href="?" class="btn btn-secondary">
                                                <i class="fa fa-refresh"></i> Reset
                                            </a>
                                            <a href="issue-token-improved.php" class="btn btn-success">
                                                <i class="fa fa-plus"></i> Issue Token
                                            </a>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Tokens Table -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">
                                            Tokens for <?php echo date('M j, Y', strtotime($filter_date)); ?>
                                        </h4>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <?php if (count($tokens) == 0): ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                                            <h5>No Tokens Found</h5>
                                            <p class="text-muted">No tokens match your current filters.</p>
                                            <a href="issue-token-improved.php" class="btn btn-primary">Issue First Token</a>
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table id="tokensTable" class="display table table-striped table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Token #</th>
                                                        <th>Patient</th>
                                                        <th>Service</th>
                                                        <th>Priority</th>
                                                        <th>Status</th>
                                                        <th>Counter</th>
                                                        <th>Issued At</th>
                                                        <th>Wait Time</th>
                                                        <th style="width: 10%">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($tokens as $token): ?>
                                                        <tr>
                                                            <td>
                                                                <strong><?php echo htmlspecialchars($token['token_number']); ?></strong>
                                                            </td>
                                                            <td>
                                                                <strong><?php echo htmlspecialchars($token['patient_name']); ?></strong>
                                                                <?php if (!empty($token['patient_phone'])): ?>
                                                                    <br><small class="text-muted"><?php echo htmlspecialchars($token['patient_phone']); ?></small>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td>
                                                                <strong><?php echo htmlspecialchars($token['service_name']); ?></strong>
                                                                <br><span class="badge badge-primary"><?php echo htmlspecialchars($token['service_code']); ?></span>
                                                            </td>
                                                            <td>
                                                                <?php 
                                                                $priority_colors = [
                                                                    'normal' => 'primary',
                                                                    'urgent' => 'warning', 
                                                                    'emergency' => 'danger'
                                                                ];
                                                                $priority_color = $priority_colors[$token['priority']] ?? 'primary';
                                                                ?>
                                                                <span class="badge badge-<?php echo $priority_color; ?> priority-badge">
                                                                    <?php echo strtoupper($token['priority']); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <?php 
                                                                $status_colors = [
                                                                    'waiting' => 'warning',
                                                                    'called' => 'info',
                                                                    'serving' => 'primary',
                                                                    'completed' => 'success',
                                                                    'cancelled' => 'danger',
                                                                    'no_show' => 'secondary'
                                                                ];
                                                                $status_color = $status_colors[$token['status']] ?? 'secondary';
                                                                ?>
                                                                <span class="badge badge-<?php echo $status_color; ?> status-badge">
                                                                    <?php echo ucfirst(str_replace('_', ' ', $token['status'])); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <?php if (!empty($token['counter_name'])): ?>
                                                                    <span class="badge badge-secondary"><?php echo htmlspecialchars($token['counter_name']); ?></span>
                                                                <?php else: ?>
                                                                    <span class="text-muted">-</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td><?php echo date('g:i A', strtotime($token['issued_at'])); ?></td>
                                                            <td>
                                                                <?php 
                                                                $wait_minutes = $token['waiting_time'];
                                                                if ($wait_minutes > 0) {
                                                                    echo $wait_minutes . ' min';
                                                                } else {
                                                                    $issued_time = strtotime($token['issued_at']);
                                                                    $current_time = time();
                                                                    $wait_minutes = floor(($current_time - $issued_time) / 60);
                                                                    echo $wait_minutes . ' min';
                                                                }
                                                                ?>
                                                            </td>
                                                            <td>
                                                                <div class="form-button-action">
                                                                    <?php if ($token['status'] == 'waiting'): ?>
                                                                        <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                                                onclick="callToken(<?php echo $token['id']; ?>)" 
                                                                                data-original-title="Call Token">
                                                                            <i class="fa fa-bell"></i>
                                                                        </button>
                                                                    <?php endif; ?>
                                                                    
                                                                    <button type="button" class="btn btn-link btn-info btn-lg" 
                                                                            onclick="viewToken(<?php echo $token['id']; ?>)" 
                                                                            data-original-title="View Details">
                                                                        <i class="fa fa-eye"></i>
                                                                    </button>
                                                                    
                                                                    <?php if (in_array($token['status'], ['waiting', 'called'])): ?>
                                                                        <button type="button" class="btn btn-link btn-danger" 
                                                                                onclick="cancelToken(<?php echo $token['id']; ?>)" 
                                                                                data-original-title="Cancel Token">
                                                                            <i class="fa fa-times"></i>
                                                                        </button>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>

    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    <!-- Datatables -->
    <script src="<?php echo asset('js/plugin/datatables/datatables.min.js'); ?>"></script>

    <!-- Bootstrap Notify -->
    <script src="<?php echo asset('js/plugin/bootstrap-notify/bootstrap-notify.min.js'); ?>"></script>

    <!-- Sweet Alert -->
    <script src="<?php echo asset('js/plugin/sweetalert/sweetalert.min.js'); ?>"></script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#tokensTable').DataTable({
                pageLength: 25,
                responsive: true,
                order: [[6, 'desc']] // Sort by issued time, newest first
            });
        });

        function callToken(tokenId) {
            // Implementation for calling token
            swal({
                title: "Call Token?",
                text: "This will notify the patient to proceed to the counter.",
                icon: "info",
                buttons: ["Cancel", "Call Token"],
                dangerMode: false,
            }).then((willCall) => {
                if (willCall) {
                    // Add AJAX call to update token status to 'called'
                    location.reload();
                }
            });
        }

        function viewToken(tokenId) {
            // Implementation for viewing token details
            window.open('token-details.php?id=' + tokenId, '_blank', 'width=600,height=700');
        }

        function cancelToken(tokenId) {
            swal({
                title: "Cancel Token?",
                text: "This action cannot be undone.",
                icon: "warning",
                buttons: ["No", "Yes, Cancel"],
                dangerMode: true,
            }).then((willCancel) => {
                if (willCancel) {
                    // Add AJAX call to update token status to 'cancelled'
                    location.reload();
                }
            });
        }
    </script>
</body>
</html>
