<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/permission_check.php';
checkPagePermission('assets.view');

$pageTitle = 'Create Support Ticket';
$activeMenu = 'assets-management';

$asset_tag = $_GET['tag'] ?? '';
if (empty($asset_tag)) {
    $_SESSION['error_message'] = "Asset tag is required.";
    header('Location: ' . url('assets-management/'));
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("SELECT * FROM assets_v WHERE asset_tag = ? AND is_it_assets = 1");
    $stmt->execute([$asset_tag]);
    $asset = $stmt->fetch();
    
    if (!$asset) {
        $_SESSION['error_message'] = "IT Asset not found or specified asset is not an IT asset.";
        header('Location: ' . url('assets-management/'));
        exit;
    }
    
    // Get department name
    $department_name = 'N/A';
    if (!empty($asset['department_id'])) {
        $dept_stmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
        $dept_stmt->execute([$asset['department_id']]);
        $dept_result = $dept_stmt->fetch();
        if ($dept_result) {
            $department_name = $dept_result['name'];
        }
    }
    
    // Use session for user info
    $reporter_name_prefill = $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? '';
    $reporter_email_prefill = $_SESSION['user_email'] ?? $_SESSION['email'] ?? '';

} catch (Exception $e) {
    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
    header('Location: ' . url('assets-management/'));
    exit;
}

// Handle support ticket creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_ticket'])) {
    try {
        $ticket_title = trim($_POST['ticket_title'] ?? '');
        $ticket_description = trim($_POST['ticket_description'] ?? '');
        $reporter_name = trim($_POST['reporter_name'] ?? '');
        $reporter_email = trim($_POST['reporter_email'] ?? '');
        $priority = $_POST['priority'] ?? 'Medium';
        
        if (empty($ticket_title) || empty($ticket_description) || empty($reporter_name) || empty($reporter_email)) {
            throw new Exception('All fields are required.');
        }
        
        if (!filter_var($reporter_email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }
        
        $ticket_number = 'IT-' . substr(time(), -4) . '-' . substr(strtoupper(md5($asset_tag . time())), 0, 4);
        
        $ticket_stmt = $pdo->prepare("
            INSERT INTO support_tickets (
                ticket_number, asset_id, asset_tag, asset_name,
                title, description, reporter_name, reporter_email,
                priority, status, department, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', ?, NOW())
        ");
        
        $result = $ticket_stmt->execute([
            $ticket_number,
            $asset['id'],
            $asset_tag,
            $asset['name'],
            $ticket_title,
            $ticket_description,
            $reporter_name,
            $reporter_email,
            $priority,
            $department_name
        ]);
        
        if ($result) {
            // Optionally send notification here
            $_SESSION['success_message'] = "Support ticket created successfully! <strong>Ticket Number: " . $ticket_number . "</strong>";
            header('Location: ' . url('resource-management/items/scan/details.php?tag=' . urlencode($asset_tag)));
            exit;
        } else {
            $_SESSION['error_message'] = "Failed to create support ticket. Please try again.";
        }
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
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
        <?php include '../../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../../includes/navbar.php'; ?>
            <div class="container">
                <div class="page-inner">
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3"><?php echo $pageTitle; ?></h3>
                            <h5 class="op-7 mb-2">For Asset: <?php echo htmlspecialchars($asset['name']) . ' (' . htmlspecialchars($asset['asset_tag']) . ')'; ?></h5>
                        </div>
                         <div class="ms-md-auto py-2 py-md-0">
                            <a href="<?php echo url('resource-management/items/scan/details.php?tag=' . urlencode($asset_tag)); ?>" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Asset Details
                            </a>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8 mx-auto">
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">Please fill out the form to create a ticket</div>
                                </div>
                                <div class="card-body">
                                     <form method="POST" action="">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="reporter_name" class="form-label">Your Name *</label>
                                                <input type="text" class="form-control" id="reporter_name" name="reporter_name" 
                                                       value="<?php echo htmlspecialchars($_POST['reporter_name'] ?? $reporter_name_prefill); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="reporter_email" class="form-label">Email Address *</label>
                                                <input type="email" class="form-control" id="reporter_email" name="reporter_email" 
                                                       value="<?php echo htmlspecialchars($_POST['reporter_email'] ?? $reporter_email_prefill); ?>" required>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-8 mb-3">
                                                <label for="ticket_title" class="form-label">Ticket Title *</label>
                                                <input type="text" class="form-control" id="ticket_title" name="ticket_title" 
                                                       value="<?php echo htmlspecialchars($_POST['ticket_title'] ?? ''); ?>" 
                                                       placeholder="Brief description of the issue" required>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label for="priority" class="form-label">Priority *</label>
                                                <select class="form-control" id="priority" name="priority" required>
                                                    <option value="Low" <?php echo ($_POST['priority'] ?? '') === 'Low' ? 'selected' : ''; ?>>Low</option>
                                                    <option value="Medium" <?php echo !isset($_POST['priority']) || ($_POST['priority'] == 'Medium') ? 'selected' : ''; ?>>Medium</option>
                                                    <option value="High" <?php echo ($_POST['priority'] ?? '') === 'High' ? 'selected' : ''; ?>>High</option>
                                                    <option value="Critical" <?php echo ($_POST['priority'] ?? '') === 'Critical' ? 'selected' : ''; ?>>Critical</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="ticket_description" class="form-label">Detailed Description *</label>
                                            <textarea class="form-control" id="ticket_description" name="ticket_description" rows="5" required 
                                                      placeholder="Provide detailed information about the issue."><?php echo htmlspecialchars($_POST['ticket_description'] ?? ''); ?></textarea>
                                        </div>
                                        
                                        <div class="text-end">
                                            <button type="submit" name="create_ticket" class="btn btn-primary">
                                                <i class="fas fa-ticket-alt me-2"></i>Create Ticket
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php include '../../../includes/footer.php'; ?>
        </div>
    </div>
    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    <script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    
    <?php include '../../../includes/flash_messages.php'; ?>
</body>
</html> 