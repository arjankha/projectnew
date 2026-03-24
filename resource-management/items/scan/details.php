<?php
/**
 * Asset Details (from QR Scan)
 * Uses unified products & product_items tables
 */
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/permission_check.php';

checkPagePermission('assets.view');

$pageTitle = 'Asset Details';
$activeMenu = 'assets-management';

// Accept both 'code' (new) and 'tag' (old) parameters for backwards compatibility
$item_code = $_GET['code'] ?? $_GET['tag'] ?? null;
if (!$item_code) {
    $_SESSION['error_message'] = "No item code provided.";
    header('Location: ' . url('resource-management/items/scan/'));
    exit;
}

$asset = null;

try {
    $pdo = getDatabaseConnection();
    
    // Get asset details from product_items
    $stmt = $pdo->prepare("
        SELECT pi.*, 
               p.name as product_name,
               p.model,
               pb.name as brand_name,
               pc.name as category_name, 
               d.name as department_name 
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN product_brands pb ON COALESCE(pi.brand_id, p.brand_id) = pb.id
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        LEFT JOIN departments d ON pi.department_id = d.id 
        WHERE pi.item_code = ? AND pi.deleted_at IS NULL
    ");
    $stmt->execute([$item_code]);
    $asset = $stmt->fetch();
    
    if (!$asset) {
        $_SESSION['error_message'] = "Asset with code {$item_code} not found.";
        header('Location: ' . url('resource-management/items/scan/'));
        exit;
    }
    
    $asset_id = $asset['id'];
    $breakdowns = [];
    $tickets = [];

    // Get asset breakdowns from product_breakdowns
    try {
        $stmt = $pdo->prepare("SELECT * FROM product_breakdowns WHERE item_id = ? ORDER BY reported_at DESC LIMIT 10");
        $stmt->execute([$asset_id]);
        $breakdowns = $stmt->fetchAll();
    } catch (Exception $e) {
        // Table may not exist
    }

    // If it's an IT asset, get support tickets
    if ($asset['is_it']) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE asset_id = ? ORDER BY created_at DESC");
            $stmt->execute([$asset_id]);
            $tickets = $stmt->fetchAll();
        } catch (Exception $e) {
            // Table may not exist
        }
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
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/fonts.min.css'); ?>" />
    <style>
        .type-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .type-badge.medical { background: #dc3545; color: white; }
        .type-badge.it { background: #17a2b8; color: white; }
        .type-badge.general { background: #6c757d; color: white; }
    </style>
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
                            <h3 class="fw-bold mb-3">Asset Details</h3>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="asset-breakdown.php?code=<?php echo urlencode($item_code); ?>" class="btn btn-danger btn-round">
                                <i class="fas fa-exclamation-triangle me-2"></i>Report Breakdown
                            </a>
                            <a href="../../maintenance/create.php?item_id=<?php echo $asset['id']; ?>" class="btn btn-warning btn-round">
                                <i class="fas fa-tools me-2"></i>Log Maintenance
                            </a>
                            <?php if ($asset['is_medical']): ?>
                            <a href="../../calibrations/create.php?item_id=<?php echo $asset['id']; ?>" class="btn btn-success btn-round">
                                <i class="fas fa-microscope me-2"></i>Add Calibration
                            </a>
                            <?php endif; ?>
                            <a href="asset-loan.php?code=<?php echo urlencode($item_code); ?>" class="btn btn-info btn-round">
                                <i class="fas fa-hand-holding me-2"></i>Request Loan
                            </a>
                            <?php if ($asset['is_it']): ?>
                            <a href="create-ticket.php?code=<?php echo urlencode($item_code); ?>" class="btn btn-primary btn-round">
                                <i class="fas fa-headset me-2"></i>Support Ticket
                            </a>
                            <?php endif; ?>
                            <a href="index.php" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back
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
                                            <?php echo htmlspecialchars($asset['name'] ?: $asset['product_name']); ?> 
                                            (<span class="text-muted"><?php echo htmlspecialchars($asset['item_code']); ?></span>)
                                        </h4>
                                        <div class="ms-auto">
                                            <!-- Asset Type Badge -->
                                            <?php if ($asset['is_medical']): ?>
                                            <span class="type-badge medical me-2">
                                                <i class="fas fa-heartbeat me-1"></i>Medical
                                            </span>
                                            <?php elseif ($asset['is_it']): ?>
                                            <span class="type-badge it me-2">
                                                <i class="fas fa-laptop me-1"></i>IT
                                            </span>
                                            <?php else: ?>
                                            <span class="type-badge general me-2">
                                                <i class="fas fa-building me-1"></i>General
                                            </span>
                                            <?php endif; ?>
                                            
                                            <!-- Status Badge -->
                                            <span class="badge bg-<?php 
                                                echo match($asset['status']) {
                                                    'deployed' => 'success',
                                                    'maintenance', 'repair' => 'warning',
                                                    'disposed' => 'danger',
                                                    'in_stock' => 'info',
                                                    default => 'secondary'
                                                };
                                            ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $asset['status'] ?? 'Unknown')); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h5><i class="fas fa-info-circle text-primary"></i> Basic Information</h5>
                                            <table class="table table-sm table-striped">
                                                <tr><th>Item Code</th><td><?php echo htmlspecialchars($asset['item_code']); ?></td></tr>
                                                <tr><th>Category</th><td><?php echo htmlspecialchars($asset['category_name'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Brand</th><td><?php echo htmlspecialchars($asset['brand_name'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Model</th><td><?php echo htmlspecialchars($asset['model'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Serial Number</th><td><?php echo htmlspecialchars($asset['serial_number'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Condition</th><td>
                                                    <span class="badge bg-<?php 
                                                        echo match($asset['condition_status'] ?? '') {
                                                            'excellent' => 'success',
                                                            'good' => 'info',
                                                            'fair' => 'warning',
                                                            'poor', 'damaged' => 'danger',
                                                            default => 'secondary'
                                                        };
                                                    ?>"><?php echo ucfirst($asset['condition_status'] ?? 'N/A'); ?></span>
                                                </td></tr>
                                                <tr><th>Working Status</th><td>
                                                    <span class="badge bg-<?php echo ($asset['working_status'] ?? '') == 'working' ? 'success' : 'danger'; ?>">
                                                        <?php echo ucfirst($asset['working_status'] ?? 'N/A'); ?>
                                                    </span>
                                                </td></tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <h5><i class="fas fa-calendar-alt text-success"></i> Dates & Warranty</h5>
                                            <table class="table table-sm table-striped">
                                                <tr><th>Purchase Date</th><td><?php echo $asset['purchase_date'] ? date('M d, Y', strtotime($asset['purchase_date'])) : 'N/A'; ?></td></tr>
                                                <tr><th>Warranty Expiry</th><td>
                                                    <?php if ($asset['warranty_end_date']): ?>
                                                        <?php 
                                                        $warranty_date = strtotime($asset['warranty_end_date']);
                                                        $is_expired = $warranty_date < time();
                                                        ?>
                                                        <span class="<?php echo $is_expired ? 'text-danger' : ''; ?>">
                                                            <?php echo date('M d, Y', $warranty_date); ?>
                                                            <?php if ($is_expired): ?><span class="badge bg-danger ms-1">Expired</span><?php endif; ?>
                                                        </span>
                                                    <?php else: ?>N/A<?php endif; ?>
                                                </td></tr>
                                                <?php if ($asset['is_medical']): ?>
                                                <tr><th>Calibration Due</th><td>
                                                    <?php if ($asset['calibration_due_date']): ?>
                                                        <?php 
                                                        $cal_date = strtotime($asset['calibration_due_date']);
                                                        $is_overdue = $cal_date < time();
                                                        ?>
                                                        <span class="<?php echo $is_overdue ? 'text-danger' : ''; ?>">
                                                            <?php echo date('M d, Y', $cal_date); ?>
                                                            <?php if ($is_overdue): ?><span class="badge bg-danger ms-1">Overdue</span><?php endif; ?>
                                                        </span>
                                                    <?php else: ?>N/A<?php endif; ?>
                                                </td></tr>
                                                <?php endif; ?>
                                                <tr><th>AMC Status</th><td>
                                                    <span class="badge bg-<?php echo ($asset['amc_status'] ?? '') == 'active' ? 'success' : 'secondary'; ?>">
                                                        <?php echo ucfirst($asset['amc_status'] ?? 'N/A'); ?>
                                                    </span>
                                                    <?php if ($asset['amc_end_date']): ?>
                                                    <small class="text-muted ms-1">(until <?php echo date('M d, Y', strtotime($asset['amc_end_date'])); ?>)</small>
                                                    <?php endif; ?>
                                                </td></tr>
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
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <h5><i class="fas fa-dollar-sign text-warning"></i> Financial</h5>
                                            <table class="table table-sm table-striped">
                                                <tr><th>Purchase Price</th><td>Rs. <?php echo number_format($asset['purchase_price'] ?? 0, 2); ?></td></tr>
                                            </table>
                                        </div>
                                    </div>
                                    
                                    <?php if ($asset['is_it']): ?>
                                    <hr>
                                    <div class="row">
                                        <div class="col-12">
                                            <h5><i class="fas fa-network-wired text-primary"></i> IT Configuration</h5>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <table class="table table-sm table-striped">
                                                        <tr><th>IP Address</th><td><?php echo htmlspecialchars($asset['ip_address'] ?? 'N/A'); ?></td></tr>
                                                        <tr><th>MAC Address</th><td><?php echo htmlspecialchars($asset['mac_address'] ?? 'N/A'); ?></td></tr>
                                                        <tr><th>Hostname</th><td><?php echo htmlspecialchars($asset['hostname'] ?? 'N/A'); ?></td></tr>
                                                    </table>
                                                </div>
                                                <div class="col-md-6">
                                                    <table class="table table-sm table-striped">
                                                        <tr><th>Network Segment</th><td><?php echo htmlspecialchars($asset['network_segment'] ?? 'N/A'); ?></td></tr>
                                                        <tr><th>VLAN</th><td><?php echo htmlspecialchars($asset['vlan_id'] ?? 'N/A'); ?></td></tr>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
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

                                        <?php if ($asset['is_it']): ?>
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
                                                                <thead><tr><th>Ticket #</th><th>Title</th><th>Date</th><th>Status</th></tr></thead>
                                                                <tbody>
                                                                <?php foreach($tickets as $ticket): ?>
                                                                    <tr>
                                                                        <td><?php echo htmlspecialchars($ticket['ticket_number']); ?></td>
                                                                        <td><?php echo htmlspecialchars($ticket['title']); ?></td>
                                                                        <td><?php echo date('d M, Y', strtotime($ticket['created_at'])); ?></td>
                                                                        <td><span class="badge bg-info"><?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?></span></td>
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
                                    
                                    <?php if (!empty($asset['notes'])): ?>
                                    <hr>
                                    <div class="row">
                                        <div class="col-12">
                                            <h5><i class="fas fa-sticky-note text-muted"></i> Notes</h5>
                                            <p><?php echo nl2br(htmlspecialchars($asset['notes'])); ?></p>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php include '../../../includes/footer.php'; ?>
        </div>
    </div>

    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
</body>
</html>
