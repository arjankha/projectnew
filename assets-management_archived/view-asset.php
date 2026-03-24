<?php
/**
 * View Asset Details
 * Uses unified products & product_items tables
 */
include '../includes/initial.php';

$asset_id = $_GET['id'] ?? 0;

if (!$asset_id) {
    echo "<script>alert('Invalid asset ID'); window.location.href='index.php';</script>";
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get asset details from product_items
    $asset_stmt = $pdo->prepare("
        SELECT pi.*, 
               p.name as product_name, p.product_code, p.description as product_description,
               pc.name as category_name, pc.color as category_color,
               d.name as department_name,
               f.name as floor_name,
               u.full_name as assigned_user_name
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        LEFT JOIN departments d ON pi.department_id = d.id
        LEFT JOIN floors f ON pi.floor_id = f.id
        LEFT JOIN users u ON pi.assigned_to = u.id
        WHERE pi.id = ? AND pi.deleted_at IS NULL
    ");
    $asset_stmt->execute([$asset_id]);
    $asset = $asset_stmt->fetch();
    
    if (!$asset) {
        echo "<script>alert('Asset not found'); window.location.href='index.php';</script>";
        exit;
    }
    
} catch (Exception $e) {
    echo "<script>alert('Error: " . addslashes($e->getMessage()) . "'); window.location.href='index.php';</script>";
    exit;
}
?>

<style>
    .info-card {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 1.5rem;
        margin-bottom: 1rem;
    }
    .info-label {
        font-weight: 600;
        color: #6c757d;
        font-size: 0.85rem;
        text-transform: uppercase;
    }
    .info-value {
        font-size: 1rem;
        color: #212529;
    }
    .type-badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
        border-radius: 8px;
    }
    .status-card {
        border-radius: 15px;
        padding: 1.5rem;
    }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-eye me-2 text-primary"></i>View Asset
        </h3>
        <h6 class="op-7 mb-2">
            Asset Code: <strong><?php echo htmlspecialchars($asset['item_code']); ?></strong>
            <?php if ($asset['is_medical']): ?>
            <span class="badge bg-danger ms-2">Medical</span>
            <?php endif; ?>
            <?php if ($asset['is_it']): ?>
            <span class="badge bg-info ms-2">IT</span>
            <?php endif; ?>
        </h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round me-2">
            <i class="fas fa-arrow-left me-2"></i>Back to Assets
        </a>
        <a href="edit-asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-warning btn-round me-2">
            <i class="fas fa-edit me-2"></i>Edit
        </a>
        <a href="qrcode-asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-info btn-round">
            <i class="fas fa-qrcode me-2"></i>QR Code
        </a>
    </div>
</div>

<div class="row">
    <!-- Main Info -->
    <div class="col-md-8">
        <!-- Basic Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Basic Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Asset Code</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['item_code']); ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Asset Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['name'] ?: $asset['product_name'] ?: 'N/A'); ?></div>
                    </div>
                    <?php if ($asset['product_name']): ?>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Product</div>
                        <div class="info-value">
                            <?php echo htmlspecialchars($asset['product_name']); ?>
                            <?php if ($asset['product_code']): ?>
                            <small class="text-muted">(<?= $asset['product_code'] ?>)</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Category</div>
                        <div class="info-value">
                            <?php if ($asset['category_name']): ?>
                            <span class="badge" style="background-color: <?= $asset['category_color'] ?: '#6c757d' ?>">
                                <?php echo htmlspecialchars($asset['category_name']); ?>
                            </span>
                            <?php else: ?>
                            N/A
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="info-label">Brand</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['brand'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="info-label">Model</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['model'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="info-label">Serial Number</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['serial_number'] ?: 'N/A'); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Location Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-map-marker-alt me-2"></i>Location & Assignment</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="info-label">Department</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['department_name'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="info-label">Floor</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['floor_name'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="info-label">Room No.</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['room_no'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Location Details</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['location_details'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Assigned To</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['assigned_user_name'] ?: 'Not Assigned'); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Financial Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-dollar-sign me-2"></i>Financial Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="info-label">Purchase Date</div>
                        <div class="info-value"><?php echo $asset['purchase_date'] ? date('M d, Y', strtotime($asset['purchase_date'])) : 'N/A'; ?></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="info-label">Purchase Price</div>
                        <div class="info-value"><?php echo $asset['purchase_price'] ? 'Rs. ' . number_format($asset['purchase_price'], 2) : 'N/A'; ?></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="info-label">Warranty End</div>
                        <div class="info-value">
                            <?php if ($asset['warranty_end_date']): ?>
                            <?= date('M d, Y', strtotime($asset['warranty_end_date'])) ?>
                            <?php 
                            $warranty_days = (strtotime($asset['warranty_end_date']) - time()) / 86400;
                            if ($warranty_days < 0): ?>
                            <span class="badge bg-danger ms-1">Expired</span>
                            <?php elseif ($warranty_days < 30): ?>
                            <span class="badge bg-warning ms-1">Expiring Soon</span>
                            <?php endif; ?>
                            <?php else: ?>
                            N/A
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="info-label">Invoice Number</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['invoice_number'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Supplier</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['supplier'] ?: 'N/A'); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if ($asset['is_it']): ?>
        <!-- IT Configuration -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0"><i class="fas fa-network-wired me-2"></i>IT Configuration</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="info-label">IP Address</div>
                        <div class="info-value"><code><?php echo htmlspecialchars($asset['ip_address'] ?: 'N/A'); ?></code></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="info-label">MAC Address</div>
                        <div class="info-value"><code><?php echo htmlspecialchars($asset['mac_address'] ?: 'N/A'); ?></code></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="info-label">Hostname</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['hostname'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="info-label">Network Segment</div>
                        <div class="info-value"><?php echo htmlspecialchars($asset['network_segment'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="info-label">Ping Monitoring</div>
                        <div class="info-value">
                            <?php if ($asset['ping_enabled']): ?>
                            <span class="badge bg-success">Enabled</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Disabled</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($asset['last_ping_status']): ?>
                    <div class="col-md-3 mb-3">
                        <div class="info-label">Last Ping Status</div>
                        <div class="info-value">
                            <?php
                            $ping_colors = ['online' => 'success', 'offline' => 'danger', 'unknown' => 'secondary'];
                            $ping_color = $ping_colors[$asset['last_ping_status']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $ping_color ?>"><?= ucfirst($asset['last_ping_status']) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($asset['is_medical']): ?>
        <!-- Medical Equipment -->
        <div class="card mb-4">
            <div class="card-header bg-danger text-white">
                <h5 class="card-title mb-0"><i class="fas fa-heartbeat me-2"></i>Medical Equipment Details</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="info-label">Calibration Due</div>
                        <div class="info-value">
                            <?php if ($asset['calibration_due_date']): ?>
                            <?= date('M d, Y', strtotime($asset['calibration_due_date'])) ?>
                            <?php 
                            $cal_days = (strtotime($asset['calibration_due_date']) - time()) / 86400;
                            if ($cal_days < 0): ?>
                            <span class="badge bg-danger ms-1">Overdue</span>
                            <?php elseif ($cal_days < 30): ?>
                            <span class="badge bg-warning ms-1">Due Soon</span>
                            <?php endif; ?>
                            <?php else: ?>
                            N/A
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="info-label">Last Calibration</div>
                        <div class="info-value"><?php echo $asset['last_calibration_date'] ? date('M d, Y', strtotime($asset['last_calibration_date'])) : 'N/A'; ?></div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="info-label">Critical Equipment</div>
                        <div class="info-value">
                            <?php if ($asset['is_critical']): ?>
                            <span class="badge bg-danger"><i class="fas fa-exclamation-triangle me-1"></i>Critical</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">No</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Notes -->
        <?php if ($asset['notes']): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-sticky-note me-2"></i>Notes</h5>
            </div>
            <div class="card-body">
                <?php echo nl2br(htmlspecialchars($asset['notes'])); ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Sidebar -->
    <div class="col-md-4">
        <!-- Status Card -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="mb-3">Status</h5>
                <?php
                $status_colors = [
                    'deployed' => 'success',
                    'in_stock' => 'info',
                    'maintenance' => 'warning',
                    'repair' => 'orange',
                    'disposed' => 'danger',
                    'lost' => 'dark'
                ];
                $status_color = $status_colors[$asset['status']] ?? 'secondary';
                ?>
                <div class="status-card bg-<?= $status_color ?> text-white text-center mb-3">
                    <i class="fas fa-circle fa-2x mb-2"></i>
                    <h4><?= ucfirst(str_replace('_', ' ', $asset['status'])) ?></h4>
                </div>
                
                <div class="row text-center">
                    <div class="col-6">
                        <div class="info-label">Condition</div>
                        <span class="badge bg-<?= ['excellent'=>'success','good'=>'primary','fair'=>'warning','poor'=>'danger','damaged'=>'dark'][$asset['condition_status']] ?? 'secondary' ?>">
                            <?= ucfirst($asset['condition_status'] ?? 'N/A') ?>
                        </span>
                    </div>
                    <div class="col-6">
                        <div class="info-label">Working</div>
                        <span class="badge bg-<?= ['working'=>'success','not_working'=>'danger','partial'=>'warning'][$asset['working_status']] ?? 'secondary' ?>">
                            <?= ucfirst(str_replace('_', ' ', $asset['working_status'] ?? 'N/A')) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- AMC Status -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-file-contract me-2"></i>AMC Status</h5>
            </div>
            <div class="card-body">
                <?php
                $amc_colors = ['active' => 'success', 'expired' => 'danger', 'none' => 'secondary'];
                $amc_color = $amc_colors[$asset['amc_status']] ?? 'secondary';
                ?>
                <div class="text-center mb-3">
                    <span class="badge bg-<?= $amc_color ?> fs-6"><?= ucfirst($asset['amc_status'] ?? 'None') ?></span>
                </div>
                <?php if ($asset['amc_end_date']): ?>
                <div class="info-label">AMC End Date</div>
                <div class="info-value"><?= date('M d, Y', strtotime($asset['amc_end_date'])) ?></div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Asset Type -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-tags me-2"></i>Asset Type</h5>
            </div>
            <div class="card-body">
                <?php if ($asset['is_medical']): ?>
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-heartbeat text-danger me-2 fa-lg"></i>
                    <span>Medical Equipment</span>
                </div>
                <?php endif; ?>
                <?php if ($asset['is_it']): ?>
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-laptop text-info me-2 fa-lg"></i>
                    <span>IT Equipment</span>
                </div>
                <?php endif; ?>
                <?php if ($asset['is_fixed_asset']): ?>
                <div class="d-flex align-items-center mb-2">
                    <i class="fas fa-building text-secondary me-2 fa-lg"></i>
                    <span>Fixed Asset</span>
                </div>
                <?php endif; ?>
                <?php if (!$asset['is_medical'] && !$asset['is_it'] && !$asset['is_fixed_asset']): ?>
                <span class="text-muted">Not specified</span>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Timestamps -->
        <div class="card">
            <div class="card-body">
                <div class="info-label">Created</div>
                <div class="info-value mb-2"><?= date('M d, Y H:i', strtotime($asset['created_at'])) ?></div>
                <div class="info-label">Last Updated</div>
                <div class="info-value"><?= date('M d, Y H:i', strtotime($asset['updated_at'])) ?></div>
            </div>
        </div>
    </div>
</div>
