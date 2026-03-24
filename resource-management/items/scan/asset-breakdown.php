<?php
/**
 * Report Asset Breakdown
 * Uses unified products & product_items tables
 */
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/permission_check.php';

checkPagePermission('assets.view');

$pageTitle = 'Report Asset Breakdown';
$activeMenu = 'resource-management';

// Accept both 'code' (new) and 'tag' (old) parameters
$item_code = $_GET['code'] ?? $_GET['tag'] ?? '';
if (empty($item_code)) {
    $_SESSION['error_message'] = "Item code is required.";
    header('Location: ' . url('resource-management/items/scan/'));
    exit;
}

$success_message = '';
$error_message = '';
$asset = null;

try {
    $pdo = getDatabaseConnection();
    
    // Get asset from product_items
    $stmt = $pdo->prepare("
        SELECT pi.*, 
               p.name as product_name,
               p.model,
               pb.name as brand_name,
               d.name as department_name,
               f.floor_name
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN product_brands pb ON COALESCE(pi.brand_id, p.brand_id) = pb.id
        LEFT JOIN departments d ON pi.department_id = d.id
        LEFT JOIN floors f ON pi.floor_id = f.id
        WHERE pi.item_code = ? AND pi.deleted_at IS NULL
    ");
    $stmt->execute([$item_code]);
    $asset = $stmt->fetch();
    
    if (!$asset) {
        $_SESSION['error_message'] = "Asset with code {$item_code} not found.";
        header('Location: ' . url('resource-management/items/scan/'));
        exit;
    }
    
    // Pre-fill reporter info from session if logged in
    $reporter_name = $_SESSION['full_name'] ?? '';
    $reporter_email = $_SESSION['email'] ?? '';
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error loading asset: " . $e->getMessage();
    header('Location: ' . url('resource-management/items/scan/'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $reporter_name = trim($_POST['reporter_name'] ?? '');
        $reporter_email = trim($_POST['reporter_email'] ?? '');
        $priority = $_POST['priority'] ?? 'medium';
        $problem_description = trim($_POST['problem_description'] ?? '');
        
        $department = $asset['department_name'] ?? 'Unknown';
        $location = $asset['location'] ?? $asset['floor_name'] ?? $department;
        
        if (empty($reporter_name) || empty($reporter_email) || empty($problem_description)) {
            $error_message = "Please fill in all required fields.";
        } elseif (!filter_var($reporter_email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address.";
        } else {
            // Generate call number: BD-YYMMDD-XXXX
            $call_number = 'BD-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            
            // Insert into product_breakdowns
            $stmt = $pdo->prepare("
                INSERT INTO product_breakdowns (
                    call_number, item_id, asset_id, asset_tag, asset_name, 
                    reporter_name, reporter_email, department, location,
                    priority, problem_description, status, reported_at, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted', NOW(), NOW())
            ");
            
            $asset_name = $asset['name'] ?: $asset['product_name'];
            
            $result = $stmt->execute([
                $call_number,
                $asset['id'],
                $asset['id'], // asset_id same as item_id for unified system
                $asset['item_code'],
                $asset_name,
                $reporter_name,
                $reporter_email,
                $department,
                $location,
                $priority,
                $problem_description
            ]);
            
            if ($result) {
                // Update asset status to indicate breakdown
                $pdo->prepare("UPDATE product_items SET working_status = 'not_working', status = 'repair' WHERE id = ?")
                    ->execute([$asset['id']]);
                
                $success_message = "Breakdown reported successfully! Your call number is: <strong>{$call_number}</strong>";
                $_POST = [];
            } else {
                $error_message = "Failed to submit breakdown report. Please try again.";
            }
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

$asset_name = $asset['name'] ?: $asset['product_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?= asset('img/mymediq/favicon.jpeg') ?>" type="image/x-icon" />
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css') ?>" />
    <link rel="stylesheet" href="<?= asset('css/plugins.min.css') ?>" />
    <link rel="stylesheet" href="<?= asset('css/kaiadmin.min.css') ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        .asset-info-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem; }
        .asset-info-card .info-row { padding: 0.5rem 0; border-bottom: 1px solid rgba(255,255,255,0.2); }
        .asset-info-card .info-row:last-child { border-bottom: none; }
        .priority-card { border: 2px solid #dee2e6; border-radius: 10px; padding: 1rem; cursor: pointer; transition: all 0.3s; text-align: center; }
        .priority-card:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .priority-card.selected { border-color: #667eea; background: #f8f9ff; }
        .priority-card.critical { border-color: #dc3545; }
        .priority-card.critical.selected { background: #fff5f5; }
        .priority-card.high { border-color: #fd7e14; }
        .priority-card.high.selected { background: #fff8f0; }
        .priority-card.medium { border-color: #ffc107; }
        .priority-card.medium.selected { background: #fffcf0; }
        .priority-card.low { border-color: #28a745; }
        .priority-card.low.selected { background: #f0fff4; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../../includes/navbar.php'; ?>
            <div class="container">
                <div class="page-inner">
                    <div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-1">
                                <i class="fas fa-exclamation-triangle text-warning me-2"></i><?= $pageTitle ?>
                            </h3>
                            <p class="text-muted mb-0">Report an issue with this equipment</p>
                        </div>
                        <div>
                            <a href="details.php?code=<?= urlencode($item_code) ?>" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Asset
                            </a>
                        </div>
                    </div>

                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?= $success_message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-lg-8 mx-auto">
                            <!-- Asset Info Card -->
                            <div class="asset-info-card">
                                <h5 class="mb-3"><i class="fas fa-box me-2"></i>Asset Information</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <small class="opacity-75">Asset Code</small>
                                            <div class="fw-bold"><?= htmlspecialchars($asset['item_code']) ?></div>
                                        </div>
                                        <div class="info-row">
                                            <small class="opacity-75">Name</small>
                                            <div class="fw-bold"><?= htmlspecialchars($asset_name) ?></div>
                                        </div>
                                        <div class="info-row">
                                            <small class="opacity-75">Serial Number</small>
                                            <div><?= htmlspecialchars($asset['serial_number'] ?? 'N/A') ?></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <small class="opacity-75">Brand / Model</small>
                                            <div><?= htmlspecialchars(($asset['brand_name'] ?? '') . ' ' . ($asset['model'] ?? '')) ?: 'N/A' ?></div>
                                        </div>
                                        <div class="info-row">
                                            <small class="opacity-75">Department</small>
                                            <div><?= htmlspecialchars($asset['department_name'] ?? 'N/A') ?></div>
                                        </div>
                                        <div class="info-row">
                                            <small class="opacity-75">Location</small>
                                            <div><?= htmlspecialchars($asset['location'] ?? $asset['floor_name'] ?? 'N/A') ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Breakdown Form -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title mb-0"><i class="fas fa-clipboard-list me-2 text-danger"></i>Breakdown Details</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="row g-3">
                                            <!-- Reporter Info -->
                                            <div class="col-md-6">
                                                <label class="form-label">Your Name <span class="text-danger">*</span></label>
                                                <input type="text" name="reporter_name" class="form-control" required
                                                       value="<?= htmlspecialchars($_POST['reporter_name'] ?? $reporter_name) ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Your Email <span class="text-danger">*</span></label>
                                                <input type="email" name="reporter_email" class="form-control" required
                                                       value="<?= htmlspecialchars($_POST['reporter_email'] ?? $reporter_email) ?>">
                                            </div>
                                            
                                            <!-- Priority Selection -->
                                            <div class="col-12">
                                                <label class="form-label">Priority Level <span class="text-danger">*</span></label>
                                                <div class="row g-2">
                                                    <div class="col-3">
                                                        <div class="priority-card critical <?= ($_POST['priority'] ?? '') === 'critical' ? 'selected' : '' ?>" 
                                                             onclick="selectPriority('critical')">
                                                            <i class="fas fa-fire fa-2x mb-2 text-danger"></i>
                                                            <div class="fw-bold">Critical</div>
                                                            <small class="text-muted">Life-threatening</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-3">
                                                        <div class="priority-card high <?= ($_POST['priority'] ?? '') === 'high' ? 'selected' : '' ?>" 
                                                             onclick="selectPriority('high')">
                                                            <i class="fas fa-exclamation-triangle fa-2x mb-2 text-warning"></i>
                                                            <div class="fw-bold">High</div>
                                                            <small class="text-muted">Urgent issue</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-3">
                                                        <div class="priority-card medium <?= ($_POST['priority'] ?? 'medium') === 'medium' ? 'selected' : '' ?>" 
                                                             onclick="selectPriority('medium')">
                                                            <i class="fas fa-clock fa-2x mb-2 text-info"></i>
                                                            <div class="fw-bold">Medium</div>
                                                            <small class="text-muted">Normal priority</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-3">
                                                        <div class="priority-card low <?= ($_POST['priority'] ?? '') === 'low' ? 'selected' : '' ?>" 
                                                             onclick="selectPriority('low')">
                                                            <i class="fas fa-info-circle fa-2x mb-2 text-success"></i>
                                                            <div class="fw-bold">Low</div>
                                                            <small class="text-muted">When time permits</small>
                                                        </div>
                                                    </div>
                                                </div>
                                                <input type="hidden" name="priority" id="priorityInput" value="<?= htmlspecialchars($_POST['priority'] ?? 'medium') ?>" required>
                                            </div>
                                            
                                            <!-- Problem Description -->
                                            <div class="col-12">
                                                <label class="form-label">Problem Description <span class="text-danger">*</span></label>
                                                <textarea name="problem_description" class="form-control" rows="5" required
                                                          placeholder="Please describe the issue in detail. Include:&#10;- What is the problem?&#10;- When did it start?&#10;- Any error messages?&#10;- What were you doing when it occurred?"><?= htmlspecialchars($_POST['problem_description'] ?? '') ?></textarea>
                                            </div>
                                            
                                            <!-- Submit -->
                                            <div class="col-12">
                                                <hr>
                                                <button type="submit" class="btn btn-danger btn-lg w-100">
                                                    <i class="fas fa-paper-plane me-2"></i>Submit Breakdown Report
                                                </button>
                                            </div>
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
    
    <script src="<?= asset('js/core/jquery-3.7.1.min.js') ?>"></script>
    <script src="<?= asset('js/core/bootstrap.bundle.min.js') ?>"></script>
    <script>
        function selectPriority(priority) {
            document.querySelectorAll('.priority-card').forEach(card => card.classList.remove('selected'));
            document.querySelector('.priority-card.' + priority).classList.add('selected');
            document.getElementById('priorityInput').value = priority;
        }
        
        // Initialize selected priority
        document.addEventListener('DOMContentLoaded', function() {
            var currentPriority = document.getElementById('priorityInput').value || 'medium';
            selectPriority(currentPriority);
        });
    </script>
</body>
</html>
