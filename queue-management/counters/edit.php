<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../config/config.php';
require_once '../../includes/session.php';

// Set temporary session for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['full_name'] = 'Administrator';
}

require_once '../../config/database.php';

// Get database connection
$pdo = getDatabaseConnection();

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Counter ID is required.";
    header("Location: index.php");
    exit();
}

$counter_id = intval($_GET['id']);

try {
    // Fetch counter details
    $stmt = $pdo->prepare("
        SELECT sc.*, qs.name as service_name, qs.service_code, qs.token_prefix
        FROM service_counters sc
        LEFT JOIN queue_services qs ON sc.service_id = qs.id
        WHERE sc.id = :id
    ");
    $stmt->execute([':id' => $counter_id]);
    $counter = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$counter) {
        $_SESSION['error'] = "Counter not found.";
        header("Location: index.php");
        exit();
    }
    
    // Fetch all active services for dropdown
    $stmt = $pdo->prepare("
        SELECT id, name, service_code, token_prefix, description
        FROM queue_services 
        WHERE status = 'active'
        ORDER BY name ASC
    ");
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    $_SESSION['error'] = "Database error occurred.";
    header("Location: index.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $counter_name = trim($_POST['counter_name']);
        $service_id = !empty($_POST['service_id']) ? intval($_POST['service_id']) : null;
        $location = trim($_POST['location']);
        $description = trim($_POST['description']);
        $status = $_POST['status'];
        
        // Validation
        if (empty($counter_name)) {
            throw new Exception("Counter name is required.");
        }
        
        if (!in_array($status, ['active', 'inactive', 'maintenance'])) {
            throw new Exception("Invalid status selected.");
        }
        
        // Update counter
        $stmt = $pdo->prepare("
            UPDATE service_counters 
            SET counter_name = :counter_name, 
                service_id = :service_id, 
                location = :location, 
                description = :description,
                status = :status,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");
        
        $result = $stmt->execute([
            ':counter_name' => $counter_name,
            ':service_id' => $service_id,
            ':location' => $location,
            ':description' => $description,
            ':status' => $status,
            ':id' => $counter_id
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Counter updated successfully!";
            header("Location: index.php");
            exit();
        } else {
            throw new Exception("Failed to update counter.");
        }
        
    } catch(Exception $e) {
        $error_message = $e->getMessage();
        error_log("Counter Update Error: " . $error_message);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Edit Counter - <?php echo APP_NAME; ?></title>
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
    
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    
    <style>
        .select2-container--bootstrap-5 .select2-dropdown {
            z-index: 9999;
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
                        <h3 class="fw-bold mb-3">Edit Counter</h3>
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
                                <a href="index.php">Counters</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Edit Counter</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Main Content Card -->
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">Edit Counter: <?php echo htmlspecialchars($counter['counter_name']); ?></div>
                                </div>
                                <div class="card-body">
                                    <!-- Display error message -->
                                    <?php if (isset($error_message)): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Edit Counter Form -->
                                    <form method="POST" action="">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="counter_name">Counter Name <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="counter_name" name="counter_name" 
                                                           value="<?php echo htmlspecialchars($counter['counter_name']); ?>" 
                                                           placeholder="Enter counter name" required>
                                                    <small class="form-text text-muted">Give a unique name to identify this counter</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="service_id">Queue Service</label>
                                                    <select class="form-control" id="service_id" name="service_id">
                                                        <option value="">Select a service (optional)</option>
                                                        <?php foreach ($services as $service): ?>
                                                            <option value="<?php echo $service['id']; ?>" 
                                                                    <?php echo ($counter['service_id'] == $service['id']) ? 'selected' : ''; ?>
                                                                    data-code="<?php echo htmlspecialchars($service['service_code']); ?>"
                                                                    data-prefix="<?php echo htmlspecialchars($service['token_prefix']); ?>"
                                                                    data-description="<?php echo htmlspecialchars($service['description'] ?? ''); ?>">
                                                                <?php echo htmlspecialchars($service['name']); ?> 
                                                                [<?php echo htmlspecialchars($service['service_code']); ?>]
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="form-text text-muted">Multiple counters can be assigned to the same service</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="location">Location</label>
                                                    <input type="text" class="form-control" id="location" name="location" 
                                                           value="<?php echo htmlspecialchars($counter['location'] ?? ''); ?>" 
                                                           placeholder="Enter counter location">
                                                    <small class="form-text text-muted">Physical location of the counter (e.g., Ground Floor, Reception)</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label for="description">Description</label>
                                                    <textarea class="form-control" id="description" name="description" rows="3" 
                                                              placeholder="Enter counter description"><?php echo htmlspecialchars($counter['description'] ?? ''); ?></textarea>
                                                    <small class="form-text text-muted">Additional details about this counter</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="status">Status <span class="text-danger">*</span></label>
                                                    <select class="form-control" id="status" name="status" required>
                                                        <option value="active" <?php echo ($counter['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                                        <option value="inactive" <?php echo ($counter['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                                        <option value="maintenance" <?php echo ($counter['status'] == 'maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                                                    </select>
                                                    <small class="form-text text-muted">Current operational status of the counter</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa fa-save"></i> Update Counter
                                            </button>
                                            <a href="index.php" class="btn btn-secondary">
                                                <i class="fa fa-arrow-left"></i> Back to List
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Info Card -->
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">Counter Information</div>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <strong>Counter ID:</strong><br>
                                        <span class="badge badge-primary"><?php echo $counter['id']; ?></span>
                                    </div>
                                    
                                    <?php if (!empty($counter['service_name'])): ?>
                                    <div class="mb-3">
                                        <strong>Current Service:</strong><br>
                                        <div class="mt-1">
                                            <strong><?php echo htmlspecialchars($counter['service_name']); ?></strong><br>
                                            <span class="badge badge-primary"><?php echo htmlspecialchars($counter['service_code']); ?></span>
                                            <span class="badge badge-info"><?php echo htmlspecialchars($counter['token_prefix']); ?></span>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <strong>Created:</strong><br>
                                        <?php echo date('M j, Y \a\t g:i A', strtotime($counter['created_at'])); ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Last Updated:</strong><br>
                                        <?php echo date('M j, Y \a\t g:i A', strtotime($counter['updated_at'])); ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Current Status:</strong><br>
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
                                    </div>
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

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- Bootstrap Notify -->
    <script src="<?php echo asset('js/plugin/bootstrap-notify/bootstrap-notify.min.js'); ?>"></script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
        $(document).ready(function() {
            // Initialize Select2 for service dropdown
            $('#service_id').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search and select a service',
                allowClear: true,
                templateResult: function(service) {
                    if (service.loading) return service.text;
                    
                    if (service.element && service.element.dataset) {
                        const code = service.element.dataset.code || '';
                        const prefix = service.element.dataset.prefix || '';
                        const description = service.element.dataset.description || '';
                        
                        return $('<div>' +
                            '<div><strong>' + service.text.split('[')[0].trim() + '</strong> <span class="badge badge-primary">' + code + '</span></div>' +
                            '<div><small class="text-muted">' + (description || 'No description') + '</small></div>' +
                            '</div>');
                    }
                    
                    return service.text;
                },
                templateSelection: function(service) {
                    return service.text;
                }
            });
        });
    </script>
</body>
</html>
