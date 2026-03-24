<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

$asset_id = $_GET['id'] ?? 0;

if (!$asset_id) {
    echo "<script>alert('Invalid asset ID'); window.location.href='index.php';</script>";
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get asset details
    $asset_stmt = $pdo->prepare("
        SELECT a.*, ac.name as category_name, ac.color as category_color,
               at.name as asset_type, d.name as department_name
        FROM assets a
        LEFT JOIN asset_categories ac ON a.category_id = ac.id
        LEFT JOIN asset_types at ON a.type_id = at.id
        LEFT JOIN departments d ON a.department_id = d.id
        WHERE a.id = ? AND a.deleted_at IS NULL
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

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-eye me-2 text-primary"></i>View Asset
                            </h3>
                            <h6 class="op-7 mb-2">Asset Tag: <?php echo htmlspecialchars($asset['asset_tag']); ?></h6>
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
                        <div class="col-md-12">
                            <!-- Asset Details Card -->
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-info-circle me-2"></i>Asset Information
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Asset Tag:</strong></td>
                                                    <td><?php echo htmlspecialchars($asset['asset_tag']); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Name:</strong></td>
                                                    <td><?php echo htmlspecialchars($asset['name']); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Category:</strong></td>
                                                    <td>
                                                        <?php if ($asset['category_name']): ?>
                                                        <span class="badge" style="background-color: <?php echo $asset['category_color']; ?>; color: white;">
                                                            <?php echo htmlspecialchars($asset['category_name']); ?>
                                                        </span>
                                                        <?php else: ?>
                                                        N/A
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Type:</strong></td>
                                                    <td><?php echo htmlspecialchars($asset['asset_type'] ?? 'N/A'); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Brand:</strong></td>
                                                    <td><?php echo htmlspecialchars($asset['brand'] ?? 'N/A'); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Model:</strong></td>
                                                    <td><?php echo htmlspecialchars($asset['model'] ?? 'N/A'); ?></td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Serial Number:</strong></td>
                                                    <td><?php echo htmlspecialchars($asset['serial_number'] ?? 'N/A'); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Status:</strong></td>
                                                    <td>
                                                        <?php
                                                        $status_colors = [
                                                            'Active' => 'success',
                                                            'Inactive' => 'secondary',
                                                            'Under Maintenance' => 'warning',
                                                            'Retired' => 'danger'
                                                        ];
                                                        $status_color = $status_colors[$asset['status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?php echo $status_color; ?>">
                                                            <?php echo htmlspecialchars($asset['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Department:</strong></td>
                                                    <td><?php echo htmlspecialchars($asset['department_name'] ?? 'N/A'); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Room Number:</strong></td>
                                                    <td><?php echo htmlspecialchars($asset['room_no'] ?? 'N/A'); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Location:</strong></td>
                                                    <td><?php echo htmlspecialchars($asset['location'] ?? 'N/A'); ?></td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>