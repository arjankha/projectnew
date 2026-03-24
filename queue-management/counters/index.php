<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../config/config.php';
require_once '../../includes/session.php';

// Check if user is logged in
//if (!isset($_SESSION['user_id'])) {
//    header('Location: ../../auth/login.php');
//    exit;
//}

// Set temporary session for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['full_name'] = 'Administrator';
}

require_once '../../config/database.php';

// Get database connection
$pdo = getDatabaseConnection();

try {

    // Get statistics
    $total_counters_query = "SELECT COUNT(*) as count FROM service_counters";
    $stmt = $pdo->prepare($total_counters_query);
    $stmt->execute();
    $total_counters = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    $active_counters_query = "SELECT COUNT(*) as count FROM service_counters WHERE status = 'active'";
    $stmt = $pdo->prepare($active_counters_query);
    $stmt->execute();
    $active_counters = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    $assigned_counters_query = "SELECT COUNT(*) as count FROM service_counters WHERE service_id IS NOT NULL";
    $stmt = $pdo->prepare($assigned_counters_query);
    $stmt->execute();
    $assigned_counters = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    $total_services_query = "SELECT COUNT(*) as count FROM queue_services WHERE status = 'active'";
    $stmt = $pdo->prepare($total_services_query);
    $stmt->execute();
    $total_services = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Handle status toggle
    if (isset($_POST['toggle_status'])) {
        $counter_id = $_POST['counter_id'];
        $current_status = $_POST['current_status'];
        $new_status = ($current_status === 'active') ? 'inactive' : 'active';
        
        $stmt = $pdo->prepare("UPDATE service_counters SET status = :status WHERE id = :id");
        if ($stmt->execute([':status' => $new_status, ':id' => $counter_id])) {
            $_SESSION['success'] = "Counter status updated successfully!";
        } else {
            $_SESSION['error'] = "Failed to update counter status.";
        }
        
        header("Location: index.php");
        exit();
    }

    // Handle delete counter
    if (isset($_POST['delete_counter'])) {
        $counter_id = $_POST['counter_id'];
        
        $stmt = $pdo->prepare("DELETE FROM service_counters WHERE id = :id");
        if ($stmt->execute([':id' => $counter_id])) {
            $_SESSION['success'] = "Counter deleted successfully!";
        } else {
            $_SESSION['error'] = "Failed to delete counter.";
        }
        
        header("Location: index.php");
        exit();
    }

    // Fetch all counters with their assigned services
    $query = "SELECT 
                sc.*,
                qs.name as service_name,
                qs.service_code,
                qs.token_prefix,
                qs.description as service_description
              FROM service_counters sc
              LEFT JOIN queue_services qs ON sc.service_id = qs.id
              ORDER BY sc.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $counters = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $exception) {
    error_log("Database Error: " . $exception->getMessage());
    $_SESSION['error'] = "Database connection failed.";
    $counters = [];
    $total_counters = 0;
    $active_counters = 0;
    $assigned_counters = 0;
    $total_services = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Counter Management - <?php echo APP_NAME; ?></title>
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
        .select2-container--default .select2-dropdown {
            z-index: 9999;
        }
        .empty-state {
            text-align: center;
            padding: 3rem 0;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include '../../includes/sidebar.php'; ?>

        <!-- Main Panel -->
        <div class="main-panel">
            <!-- Navbar -->
            <?php include '../../includes/navbar.php'; ?>

            <!-- Main Content -->
            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Counter Management</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="../../index.php">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="../index.php">Queue Management</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Counters</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row">
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-desktop"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Total Counters</p>
                                                <h4 class="card-title"><?php echo $total_counters; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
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
                                                <p class="card-category">Active Counters</p>
                                                <h4 class="card-title"><?php echo $active_counters; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                                <i class="fas fa-link"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Assigned Counters</p>
                                                <h4 class="card-title"><?php echo $assigned_counters; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-3">
                            <div class="card card-stats card-round">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-warning bubble-shadow-small">
                                                <i class="fas fa-cogs"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ml-3 ml-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Available Services</p>
                                                <h4 class="card-title"><?php echo $total_services; ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Content Card -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">Counter Management</h4>
                                        <a href="add.php" class="btn btn-primary btn-round ml-auto">
                                            <i class="fa fa-plus"></i>
                                            Add Counter
                                        </a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <!-- Display messages -->
                                    <?php if (isset($_SESSION['success'])): ?>
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <strong>Success!</strong> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (isset($_SESSION['error'])): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <strong>Error!</strong> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <!-- No counters found -->
                                    <?php if (count($counters) == 0): ?>
                                        <div class="empty-state">
                                            <i class="fas fa-desktop fa-3x text-muted mb-3"></i>
                                            <h5>No Counters Found</h5>
                                            <p class="text-muted">Start by adding your first service counter.</p>
                                            <a href="add.php" class="btn btn-primary">Add Counter</a>
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table id="countersTable" class="display table table-striped table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Counter Name</th>
                                                        <th>Assigned Service</th>
                                                        <th>Location</th>
                                                        <th>Status</th>
                                                        <th>Created</th>
                                                        <th style="width: 10%">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($counters as $counter): ?>
                                                        <tr>
                                                            <td><?php echo $counter['id']; ?></td>
                                                            <td>
                                                                <strong><?php echo htmlspecialchars($counter['counter_name']); ?></strong>
                                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($counter['description'] ?? '', 0, 50)) . (strlen($counter['description'] ?? '') > 50 ? '...' : ''); ?></small>
                                                            </td>
                                                            <td>
                                                                <?php if (!empty($counter['service_name'])): ?>
                                                                    <div>
                                                                        <strong><?php echo htmlspecialchars($counter['service_name']); ?></strong>
                                                                        <br><span class="badge badge-primary"><?php echo htmlspecialchars($counter['service_code']); ?></span>
                                                                        <span class="badge badge-info"><?php echo htmlspecialchars($counter['token_prefix']); ?></span>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <span class="text-muted">No service assigned</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td>
                                                                <?php if (!empty($counter['location'])): ?>
                                                                    <span class="badge badge-secondary"><?php echo htmlspecialchars($counter['location']); ?></span>
                                                                <?php else: ?>
                                                                    <span class="text-muted">-</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td>
                                                                <?php 
                                                                $status_color = match($counter['status']) {
                                                                    'active' => 'success',
                                                                    'inactive' => 'secondary',
                                                                    'maintenance' => 'warning',
                                                                    default => 'secondary'
                                                                };
                                                                ?>
                                                                <span class="badge badge-<?php echo $status_color; ?>">
                                                                    <?php echo ucfirst($counter['status']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo date('M j, Y', strtotime($counter['created_at'])); ?></td>
                                                            <td>
                                                                <div class="form-button-action">
                                                                    <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                                            onclick="editCounter(<?php echo $counter['id']; ?>)" 
                                                                            data-original-title="Edit">
                                                                        <i class="fa fa-edit"></i>
                                                                    </button>
                                                                    <form style="display: inline;" method="POST" onsubmit="return confirm('Are you sure you want to delete this counter?');">
                                                                        <input type="hidden" name="counter_id" value="<?php echo $counter['id']; ?>">
                                                                        <button type="submit" name="delete_counter" class="btn btn-link btn-danger" 
                                                                                data-original-title="Delete">
                                                                            <i class="fa fa-times"></i>
                                                                        </button>
                                                                    </form>
                                                                    <form style="display: inline;" method="POST">
                                                                        <input type="hidden" name="counter_id" value="<?php echo $counter['id']; ?>">
                                                                        <input type="hidden" name="current_status" value="<?php echo $counter['status']; ?>">
                                                                        <button type="submit" name="toggle_status" 
                                                                                class="btn btn-link <?php echo $counter['status'] === 'active' ? 'btn-warning' : 'btn-success'; ?>" 
                                                                                data-original-title="<?php echo $counter['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                                                            <i class="fa <?php echo $counter['status'] === 'active' ? 'fa-pause' : 'fa-play'; ?>"></i>
                                                                        </button>
                                                                    </form>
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
            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>

    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    <!-- Chart JS -->
    <script src="<?php echo asset('js/plugin/chart.js/chart.min.js'); ?>"></script>

    <!-- jQuery Sparkline -->
    <script src="<?php echo asset('js/plugin/jquery.sparkline/jquery.sparkline.min.js'); ?>"></script>

    <!-- Chart Circle -->
    <script src="<?php echo asset('js/plugin/chart-circle/circles.min.js'); ?>"></script>

    <!-- Datatables -->
    <script src="<?php echo asset('js/plugin/datatables/datatables.min.js'); ?>"></script>

    <!-- Bootstrap Notify -->
    <script src="<?php echo asset('js/plugin/bootstrap-notify/bootstrap-notify.min.js'); ?>"></script>

    <!-- jQuery Vector Maps -->
    <script src="<?php echo asset('js/plugin/jsvectormap/jsvectormap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jsvectormap/world.js'); ?>"></script>

    <!-- Sweet Alert -->
    <script src="<?php echo asset('js/plugin/sweetalert/sweetalert.min.js'); ?>"></script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#countersTable').DataTable({
                pageLength: 25,
                responsive: true
            });
        });

        function editCounter(counterId) {
            window.location.href = 'edit.php?id=' + counterId;
        }
    </script>
</body>
</html>
