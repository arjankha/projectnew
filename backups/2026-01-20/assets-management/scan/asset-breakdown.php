<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/permission_check.php';

// Check if user is logged in and has permission
checkPagePermission('assets.view');

$pageTitle = 'Report Asset Issue';
$activeMenu = 'assets-management';

$asset_tag = $_GET['tag'] ?? '';
if (empty($asset_tag)) {
    $_SESSION['error_message'] = "Asset tag is required.";
    header('Location: ' . url('assets-management/'));
    exit;
}

$success_message = '';
$error_message = '';

try {
    $pdo = getDatabaseConnection();
    $asset_stmt = $pdo->prepare("SELECT * FROM assets WHERE asset_tag = ? AND deleted_at IS NULL");
    $asset_stmt->execute([$asset_tag]);
    $asset = $asset_stmt->fetch();
    
    if (!$asset) {
        $_SESSION['error_message'] = "Asset with tag {$asset_tag} not found.";
        header('Location: ' . url('assets-management/'));
        exit;
    }
    
    $department_name = null;
    if (!empty($asset['department_id'])) {
        $dept_stmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
        $dept_stmt->execute([$asset['department_id']]);
        $dept_result = $dept_stmt->fetch();
        if ($dept_result) {
            $department_name = $dept_result['name'];
        }
    }
    
    // Get users for reporter dropdown
    $users_stmt = $pdo->query("SELECT id, full_name, email FROM users WHERE is_active = 1 ORDER BY full_name");
    $users = $users_stmt->fetchAll();
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error loading asset: " . $e->getMessage();
    header('Location: ' . url('assets-management/'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $reporter_name = trim($_POST['reporter_name'] ?? '');
        $reporter_email = trim($_POST['reporter_email'] ?? '');
        $priority = $_POST['priority'] ?? '';
        $problem_description = trim($_POST['problem_description'] ?? '');
        
        $department = $department_name ?? 'Unknown';
        $location = $asset['location'] ?? $department_name ?? 'Unknown';
        
        if (empty($reporter_name) || empty($reporter_email) || empty($priority) || empty($problem_description)) {
            $error_message = "All required fields must be filled.";
        } elseif (!filter_var($reporter_email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address.";
        } else {
            // Generate shorter, unique call number
            $call_number = 'AB-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            
            $stmt = $pdo->prepare("
                INSERT INTO asset_breakdowns (
                    call_number, asset_id, asset_tag, asset_name, 
                    reporter_name, reporter_email, department, location,
                    priority, problem_description, status, reported_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted', NOW())
            ");
            
            $result = $stmt->execute([
                $call_number, $asset['id'], $asset_tag, $asset['name'],
                $reporter_name, $reporter_email, $department, $location,
                $priority, $problem_description
            ]);
            
            if ($result) {
                $success_message = "Asset breakdown report submitted successfully! Call Number: " . $call_number;
                $_POST = [];
            } else {
                $error_message = "Failed to submit breakdown report. Please try again.";
            }
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>
            <div class="container">
                <div class="page-inner">
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $pageTitle; ?></h3>
                            <h6 class="op-7 mb-2">Asset: <?php echo htmlspecialchars($asset['name']); ?></h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="details.php?tag=<?php echo urlencode($asset_tag); ?>" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Asset Details
                            </a>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8 mx-auto">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Asset Information</h4>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6"><strong>Asset Tag:</strong> <?php echo htmlspecialchars($asset_tag); ?></div>
                                        <div class="col-md-6"><strong>Department:</strong> <?php echo htmlspecialchars($department_name ?? 'N/A'); ?></div>
                                        <div class="col-md-6"><strong>Location:</strong> <?php echo htmlspecialchars($asset['location'] ?? 'N/A'); ?></div>
                                        <div class="col-md-6"><strong>Model:</strong> <?php echo htmlspecialchars($asset['model'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Submit Breakdown Report</h4>
                                </div>
                                <div class="card-body">
                                    <?php if ($success_message): ?>
                                    <div class="alert alert-success"><?php echo $success_message; ?></div>
                                    <?php endif; ?>
                                    <?php if ($error_message): ?>
                                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                                    <?php endif; ?>

                                    <form method="POST">
                                        <div class="mb-3">
                                            <label for="reporter_user_id" class="form-label"><i class="fas fa-user-check me-2"></i>Select Reporter (optional)</label>
                                            <select class="form-control" id="reporter_user_id">
                                                <option value="" data-name="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>" data-email="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>">-- Current User --</option>
                                                <?php foreach ($users as $user): ?>
                                                    <option value="<?php echo $user['id']; ?>" data-name="<?php echo htmlspecialchars($user['full_name']); ?>" data-email="<?php echo htmlspecialchars($user['email']); ?>">
                                                        <?php echo htmlspecialchars($user['full_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="form-text text-muted">Select a user to auto-fill their details below.</small>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="reporter_name" class="form-label">Reporter Name *</label>
                                                <input type="text" class="form-control" id="reporter_name" name="reporter_name" value="<?php echo htmlspecialchars($_POST['reporter_name'] ?? $_SESSION['user_name'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="reporter_email" class="form-label">Email Address *</label>
                                                <input type="email" class="form-control" id="reporter_email" name="reporter_email" value="<?php echo htmlspecialchars($_POST['reporter_email'] ?? $_SESSION['user_email'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label for="priority" class="form-label">Priority *</label>
                                            <select class="form-control" id="priority" name="priority" required>
                                                <option value="">Select Priority Level</option>
                                                <option value="critical" <?php echo ($_POST['priority'] ?? '') === 'critical' ? 'selected' : ''; ?>>Critical</option>
                                                <option value="high" <?php echo ($_POST['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option>
                                                <option value="medium" <?php echo ($_POST['priority'] ?? '') === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                                <option value="low" <?php echo ($_POST['priority'] ?? '') === 'low' ? 'selected' : ''; ?>>Low</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label for="problem_description" class="form-label">Problem Description *</label>
                                            <textarea class="form-control" id="problem_description" name="problem_description" rows="5" required><?php echo htmlspecialchars($_POST['problem_description'] ?? ''); ?></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-danger">Submit Report</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>
    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    <script>
        document.getElementById('reporter_user_id').addEventListener('change', function() {
            var selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                document.getElementById('reporter_name').value = selectedOption.getAttribute('data-name');
                document.getElementById('reporter_email').value = selectedOption.getAttribute('data-email');
            } else {
                // handles the case where "-- Current User --" is re-selected.
                 document.getElementById('reporter_name').value = this.options[0].getAttribute('data-name');
                 document.getElementById('reporter_email').value = this.options[0].getAttribute('data-email');
            }
        });
    </script>
</body>
</html> 