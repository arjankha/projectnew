<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/permission_check.php';

// Check if user is logged in and has permission
checkPagePermission('assets.view');

$pageTitle = 'Request Asset Loan';
$activeMenu = 'assets';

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
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error loading asset: " . $e->getMessage();
    header('Location: ' . url('assets-management/'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $borrower_name = trim($_POST['borrower_name'] ?? '');
        $borrower_email = trim($_POST['borrower_email'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $purpose = trim($_POST['purpose'] ?? '');
        $expected_return = $_POST['expected_return'] ?? '';
        
        if (empty($borrower_name) || empty($borrower_email) || empty($department) || empty($purpose) || empty($expected_return)) {
            $error_message = "All required fields must be filled.";
        } elseif (!filter_var($borrower_email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address.";
        } else {
            $loan_ref = 'AL-' . date('YmdHis');
            
            $stmt = $pdo->prepare("
                INSERT INTO equipment_loans (
                    loan_reference, asset_id, asset_tag, borrower_name, 
                    borrower_email, department, purpose, expected_return_date,
                    loan_date, status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'pending', NOW())
            ");
            
            $result = $stmt->execute([
                $loan_ref, $asset['id'], $asset['asset_tag'], $borrower_name,
                $borrower_email, $department, $purpose, $expected_return
            ]);
            
            if ($result) {
                $success_message = "Loan request submitted successfully! Reference: " . $loan_ref;
                $_POST = [];
            } else {
                $error_message = "Failed to submit loan request.";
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
                            <h3 class="fw-bold mb-3"><i class="fas fa-hand-holding me-2"></i><?php echo $pageTitle; ?></h3>
                            <h6 class="op-7 mb-2">Asset: <?php echo htmlspecialchars($asset['name']); ?> (<?php echo htmlspecialchars($asset_tag); ?>)</h6>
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
                                    <h4 class="card-title">Asset Status</h4>
                                </div>
                                <div class="card-body">
                                    <p>The current status of this asset is: <strong><?php echo htmlspecialchars($asset['status']); ?></strong></p>
                                    <?php if ($asset['status'] !== 'Active'): ?>
                                    <div class="alert alert-warning">
                                        This asset is currently not active. Loan requests may be subject to availability.
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Submit Loan Request</h4>
                                </div>
                                <div class="card-body">
                                    <?php if ($success_message): ?>
                                    <div class="alert alert-success"><?php echo $success_message; ?></div>
                                    <?php endif; ?>
                                    <?php if ($error_message): ?>
                                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                                    <?php endif; ?>

                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="borrower_name" class="form-label">Borrower Name *</label>
                                                <input type="text" class="form-control" id="borrower_name" name="borrower_name" value="<?php echo htmlspecialchars($_POST['borrower_name'] ?? $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="borrower_email" class="form-label">Email Address *</label>
                                                <input type="email" class="form-control" id="borrower_email" name="borrower_email" value="<?php echo htmlspecialchars($_POST['borrower_email'] ?? $_SESSION['user_email'] ?? $_SESSION['email'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="department" class="form-label">Borrower's Department *</label>
                                                <input type="text" class="form-control" id="department" name="department" value="<?php echo htmlspecialchars($_POST['department'] ?? $_SESSION['department_name'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="expected_return" class="form-label">Expected Return Date *</label>
                                                <input type="date" class="form-control" id="expected_return" name="expected_return" value="<?php echo htmlspecialchars($_POST['expected_return'] ?? ''); ?>" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label for="purpose" class="form-label">Purpose of Loan *</label>
                                            <textarea class="form-control" id="purpose" name="purpose" rows="4" required><?php echo htmlspecialchars($_POST['purpose'] ?? ''); ?></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary">Submit Request</button>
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
</body>
</html> 