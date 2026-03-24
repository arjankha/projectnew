<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/permission_check.php';

// Check if user is logged in and has permission
checkPagePermission('assets.view');

$pageTitle = 'Asset Details';
$activeMenu = 'assets-management';

$asset_tag = $_GET['tag'] ?? null;
if (!$asset_tag) {
    $_SESSION['error_message'] = "No asset tag provided.";
    header('Location: ' . url('assets-management/scan/'));
    exit;
}

$asset = null;

try {
    $pdo = getDatabaseConnection();
    
    // Get asset details
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as category_name, t.name as type_name, d.name as department_name 
        FROM assets a
        LEFT JOIN asset_categories c ON a.category_id = c.id
        LEFT JOIN asset_types t ON a.type_id = t.id
        LEFT JOIN departments d ON a.department_id = d.id 
        WHERE a.asset_tag = ? AND a.deleted_at IS NULL
    ");
    $stmt->execute([$asset_tag]);
    $asset = $stmt->fetch();
    
    if (!$asset) {
        $_SESSION['error_message'] = "Asset with tag {$asset_tag} not found.";
        header('Location: ' . url('assets-management/scan/'));
        exit;
    }
    
    $asset_id = $asset['id'];
    $breakdowns = [];
    $tickets = [];

    // Get asset breakdowns
    $stmt = $pdo->prepare("SELECT * FROM asset_breakdowns WHERE asset_id = ? ORDER BY reported_at DESC");
    $stmt->execute([$asset_id]);
    $breakdowns = $stmt->fetchAll();

    // If it's an IT asset, get support tickets
    if ($asset['is_it_assets']) {
        $stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE asset_id = ? ORDER BY created_at DESC");
        $stmt->execute([$asset_id]);
        $tickets = $stmt->fetchAll();
    }
    
} catch (Exception $e) {
    $error_message = "Error loading asset data: " . $e->getMessage();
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
    <link rel="stylesheet" href="<?php echo asset('css/fonts.min.css'); ?>" />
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
                            <h3 class="fw-bold mb-3">Asset Details</h3>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="asset-breakdown.php?tag=<?php echo urlencode($asset_tag); ?>" class="btn btn-warning btn-round">
                                <i class="fas fa-exclamation-triangle me-2"></i>Report Breakdown
                            </a>
                            <a href="asset-loan.php?tag=<?php echo urlencode($asset_tag); ?>" class="btn btn-info btn-round">
                                <i class="fas fa-hand-holding me-2"></i>Request Loan
                            </a>
                             <?php if ($asset['is_it_assets'] == 1): ?>
                            <a href="create-ticket.php?tag=<?php echo urlencode($asset_tag); ?>" class="btn btn-primary btn-round">
                                <i class="fas fa-headset me-2"></i>Create Support Ticket
                            </a>
                            <?php endif; ?>
                            <a href="index.php" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Search
                            </a>
                        </div>
                    </div>

                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <?php else: ?>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">
                                            <i class="fas fa-box"></i> 
                                            <?php echo htmlspecialchars($asset['name']); ?> 
                                            (<span class="text-muted"><?php echo htmlspecialchars($asset['asset_tag']); ?></span>)
                                        </h4>
                                        <div class="ms-auto">
                                            <span class="badge bg-<?php 
                                                echo match($asset['status']) {
                                                    'Active' => 'success',
                                                    'Under Maintenance' => 'warning',
                                                    'Retired' => 'secondary',
                                                    'Disposed' => 'danger',
                                                    default => 'info'
                                                };
                                            ?>">
                                                <?php echo htmlspecialchars($asset['status'] ?? 'Unknown'); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h5><i class="fas fa-info-circle text-primary"></i> Basic Information</h5>
                                            <table class="table table-sm table-striped">
                                                <tr><th>Category</th><td><?php echo htmlspecialchars($asset['category_name'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Type</th><td><?php echo htmlspecialchars($asset['type_name'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Brand</th><td><?php echo htmlspecialchars($asset['brand'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Model</th><td><?php echo htmlspecialchars($asset['model'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Serial Number</th><td><?php echo htmlspecialchars($asset['serial_number'] ?? 'N/A'); ?></td></tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <h5><i class="fas fa-calendar-alt text-success"></i> Dates & Warranty</h5>
                                            <table class="table table-sm table-striped">
                                                <tr><th>Purchase Date</th><td><?php echo $asset['purchase_date'] ? date('M d, Y', strtotime($asset['purchase_date'])) : 'N/A'; ?></td></tr>
                                                <tr><th>Warranty Expiry</th><td><?php echo $asset['warranty_expiry'] ? date('M d, Y', strtotime($asset['warranty_expiry'])) : 'N/A'; ?></td></tr>
                                                <tr><th>Last Maintenance</th><td><?php echo $asset['last_maintenance'] ? date('M d, Y', strtotime($asset['last_maintenance'])) : 'N/A'; ?></td></tr>
                                                <tr><th>Next Maintenance</th><td><?php echo $asset['next_maintenance'] ? date('M d, Y', strtotime($asset['next_maintenance'])) : 'N/A'; ?></td></tr>
                                            </table>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h5><i class="fas fa-map-marker-alt text-info"></i> Location</h5>
                                            <table class="table table-sm table-striped">
                                                <tr><th>Department</th><td><?php echo htmlspecialchars($asset['department_name'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Location</th><td><?php echo htmlspecialchars($asset['location'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Room No</th><td><?php echo htmlspecialchars($asset['room_no'] ?? 'N/A'); ?></td></tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <h5><i class="fas fa-dollar-sign text-warning"></i> Financial</h5>
                                            <table class="table table-sm table-striped">
                                                <tr><th>Purchase Price</th><td><?php echo number_format($asset['purchase_price'] ?? 0, 2); ?></td></tr>
                                                <tr><th>Asset Value</th><td><?php echo number_format($asset['asset_value'] ?? 0, 2); ?></td></tr>
                                                <tr><th>Depreciation Rate</th><td><?php echo ($asset['depreciation_rate'] ?? 0) . '%'; ?></td></tr>
                                                <tr><th>Salvage Value</th><td><?php echo number_format($asset['salvage_value'] ?? 0, 2); ?></td></tr>
                                            </table>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <!-- Breakdown History -->
                                        <div class="col-lg-6">
                                            <div class="card">
                                                <div class="card-header"><h4 class="card-title"><i class="fas fa-exclamation-triangle text-danger"></i> Breakdown History</h4></div>
                                                <div class="card-body">
                                                    <?php if (empty($breakdowns)): ?>
                                                        <p class="text-muted text-center">No breakdown history found.</p>
                                                    <?php else: ?>
                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-hover">
                                                                <thead><tr><th>Call #</th><th>Reported On</th><th>Status</th><th>Priority</th></tr></thead>
                                                                <tbody>
                                                                <?php foreach($breakdowns as $report): ?>
                                                                    <tr>
                                                                        <td><?php echo htmlspecialchars($report['call_number']); ?></td>
                                                                        <td><?php echo date('d M, Y H:i', strtotime($report['reported_at'])); ?></td>
                                                                        <td><span class="badge bg-info"><?php echo ucfirst(str_replace('_', ' ', $report['status'])); ?></span></td>
                                                                        <td>
                                                                            <?php
                                                                                $priority_color = match(strtolower($report['priority'])) {
                                                                                    'critical' => 'danger',
                                                                                    'high' => 'warning',
                                                                                    'medium' => 'info',
                                                                                    'low' => 'success',
                                                                                    default => 'secondary'
                                                                                };
                                                                            ?>
                                                                            <span class="badge bg-<?php echo $priority_color; ?>"><?php echo ucfirst($report['priority']); ?></span>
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

                                        <?php if ($asset['is_it_assets']): ?>
                                        <!-- Support Tickets -->
                                        <div class="col-lg-6">
                                            <div class="card">
                                                <div class="card-header"><h4 class="card-title"><i class="fas fa-ticket-alt text-primary"></i> Support Tickets</h4></div>
                                                <div class="card-body">
                                                    <?php if (empty($tickets)): ?>
                                                        <p class="text-muted text-center">No support tickets found.</p>
                                                    <?php else: ?>
                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-hover">
                                                                <thead><tr><th>Ticket #</th><th>Title</th><th>Date</th><th>Status</th><th>Priority</th></tr></thead>
                                                                <tbody>
                                                                <?php foreach($tickets as $ticket): ?>
                                                                    <tr>
                                                                        <td><?php echo htmlspecialchars($ticket['ticket_number']); ?></td>
                                                                        <td><?php echo htmlspecialchars($ticket['title']); ?></td>
                                                                        <td><?php echo date('d M, Y', strtotime($ticket['created_at'])); ?></td>
                                                                        <td><span class="badge bg-info"><?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?></span></td>
                                                                        <td>
                                                                            <?php
                                                                                $priority_color = match(strtolower($ticket['priority'])) {
                                                                                    'critical' => 'danger',
                                                                                    'high' => 'warning',
                                                                                    'medium' => 'info',
                                                                                    'low' => 'success',
                                                                                    default => 'secondary'
                                                                                };
                                                                            ?>
                                                                            <span class="badge bg-<?php echo $priority_color; ?>"><?php echo ucfirst($ticket['priority']); ?></span>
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
                                        <?php endif; ?>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-12">
                                            <h5><i class="fas fa-sticky-note text-muted"></i> Notes</h5>
                                            <p><?php echo nl2br(htmlspecialchars($asset['notes'] ?? 'No notes available.')); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php include '../../includes/footer.php'; ?>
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