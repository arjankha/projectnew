<?php
/**
 * Transfer Asset to Different Location/Department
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

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $new_department_id = $_POST['new_department_id'] ?? null;
            $new_location = $_POST['new_location'] ?? '';
            $transfer_reason = $_POST['transfer_reason'] ?? '';
            $transfer_date = $_POST['transfer_date'] ?? date('Y-m-d');

            // Get current values before update for logging
            $current_stmt = $pdo->prepare("SELECT department_id, location FROM product_items WHERE id = ?");
            $current_stmt->execute([$asset_id]);
            $current = $current_stmt->fetch();

            // Update asset location in product_items
            $update_stmt = $pdo->prepare("
                UPDATE product_items 
                SET department_id = ?, 
                    location = ?, 
                    updated_at = NOW()
                WHERE id = ? AND deleted_at IS NULL
            ");

            $result = $update_stmt->execute([
                empty($new_department_id) ? null : $new_department_id,
                $new_location,
                $asset_id
            ]);

            if ($result) {
                // Log transfer in asset_transfers table (if exists)
                try {
                    $log_stmt = $pdo->prepare("
                        INSERT INTO asset_transfers (
                            asset_id, 
                            asset_type,
                            old_department_id,
                            new_department_id, 
                            old_location,
                            new_location, 
                            transfer_reason, 
                            transfer_date, 
                            transferred_by, 
                            created_at
                        ) VALUES (?, 'product_item', ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $log_stmt->execute([
                        $asset_id,
                        $current['department_id'] ?? null,
                        empty($new_department_id) ? null : $new_department_id,
                        $current['location'] ?? '',
                        $new_location,
                        $transfer_reason,
                        $transfer_date,
                        $_SESSION['user_id'] ?? null
                    ]);
                } catch (Exception $e) {
                    // Transfer log table may not exist - that's okay
                }

                echo "<script>alert('Asset transferred successfully!'); window.location.href='view-asset.php?id=" . $asset_id . "';</script>";
                exit;
            } else {
                $error_message = 'Failed to transfer asset';
            }
        } catch (Exception $e) {
            $error_message = 'Error transferring asset: ' . $e->getMessage();
        }
    }

    // Get asset details from product_items
    $asset_stmt = $pdo->prepare("
        SELECT pi.*, 
               p.name as product_name,
               pc.name as category_name, 
               d.name as current_department_name
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.id = ? AND pi.deleted_at IS NULL
    ");
    $asset_stmt->execute([$asset_id]);
    $asset = $asset_stmt->fetch();

    if (!$asset) {
        echo "<script>alert('Asset not found'); window.location.href='index.php';</script>";
        exit;
    }

    // Get departments
    $departments_stmt = $pdo->prepare("
        SELECT id, name 
        FROM departments 
        WHERE (type = 'department' OR type IS NULL) 
        AND (status = 'active' OR status IS NULL)
        AND deleted_at IS NULL
        ORDER BY name
    ");
    $departments_stmt->execute();
    $departments = $departments_stmt->fetchAll();

    // Get transfer history
    $history = [];
    try {
        $history_stmt = $pdo->prepare("
            SELECT at.*, 
                   d_old.name as old_dept_name,
                   d_new.name as new_dept_name,
                   u.full_name as transferred_by_name
            FROM asset_transfers at
            LEFT JOIN departments d_old ON at.old_department_id = d_old.id
            LEFT JOIN departments d_new ON at.new_department_id = d_new.id
            LEFT JOIN users u ON at.transferred_by = u.id
            WHERE at.asset_id = ?
            ORDER BY at.created_at DESC
            LIMIT 10
        ");
        $history_stmt->execute([$asset_id]);
        $history = $history_stmt->fetchAll();
    } catch (Exception $e) {
        // Transfer history table may not exist
    }

} catch (Exception $e) {
    echo "<script>alert('Error: " . addslashes($e->getMessage()) . "'); window.location.href='index.php';</script>";
    exit;
}
?>

<style>
    .current-info {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 10px;
        padding: 1.5rem;
    }
    .current-info table td {
        padding: 0.5rem 0;
    }
    .type-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .type-badge.medical { background: #dc3545; color: white; }
    .type-badge.it { background: #17a2b8; color: white; }
    .type-badge.general { background: #6c757d; color: white; }
</style>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-exchange-alt me-2 text-primary"></i>Transfer Asset
        </h3>
        <h6 class="op-7 mb-2">
            Item Code: <?= htmlspecialchars($asset['item_code']) ?>
            <?php if ($asset['is_medical']): ?>
            <span class="type-badge medical">Medical</span>
            <?php elseif ($asset['is_it']): ?>
            <span class="type-badge it">IT</span>
            <?php else: ?>
            <span class="type-badge general">General</span>
            <?php endif; ?>
        </h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="view-asset.php?id=<?= $asset['id'] ?>" class="btn btn-info btn-round me-2">
            <i class="fas fa-eye me-2"></i>View Asset
        </a>
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fas fa-arrow-left me-2"></i>Back to Assets
        </a>
    </div>
</div>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?= htmlspecialchars($error_message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <!-- Current Asset Information -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-info-circle me-2"></i>Current Asset Information</div>
            </div>
            <div class="card-body">
                <div class="current-info">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <td width="40%"><strong>Item Code:</strong></td>
                            <td><?= htmlspecialchars($asset['item_code']) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Name:</strong></td>
                            <td><?= htmlspecialchars($asset['name'] ?: $asset['product_name']) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Serial Number:</strong></td>
                            <td><?= htmlspecialchars($asset['serial_number'] ?: 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td><strong>Category:</strong></td>
                            <td><?= htmlspecialchars($asset['category_name'] ?? 'Uncategorized') ?></td>
                        </tr>
                        <tr>
                            <td><strong>Current Department:</strong></td>
                            <td>
                                <span class="badge bg-primary">
                                    <?= htmlspecialchars($asset['current_department_name'] ?? 'Not Assigned') ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Current Location:</strong></td>
                            <td><?= htmlspecialchars($asset['location'] ?? 'Not Specified') ?></td>
                        </tr>
                        <tr>
                            <td><strong>Status:</strong></td>
                            <td>
                                <span class="badge bg-<?= $asset['status'] == 'deployed' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($asset['status']) ?>
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Transfer History -->
        <?php if (!empty($history)): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-history me-2"></i>Transfer History</div>
            </div>
            <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                <?php foreach ($history as $h): ?>
                <div class="d-flex align-items-start mb-3 pb-3 border-bottom">
                    <div class="me-3">
                        <i class="fas fa-exchange-alt text-primary"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between">
                            <strong><?= htmlspecialchars($h['old_dept_name'] ?? 'Unknown') ?></strong>
                            <i class="fas fa-arrow-right text-muted mx-2"></i>
                            <strong><?= htmlspecialchars($h['new_dept_name'] ?? 'Unknown') ?></strong>
                        </div>
                        <small class="text-muted">
                            <?= date('M d, Y', strtotime($h['transfer_date'])) ?>
                            <?php if ($h['transferred_by_name']): ?>
                            by <?= htmlspecialchars($h['transferred_by_name']) ?>
                            <?php endif; ?>
                        </small>
                        <?php if ($h['transfer_reason']): ?>
                        <br><small><?= htmlspecialchars($h['transfer_reason']) ?></small>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Transfer Form -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <div class="card-title text-white mb-0">
                    <i class="fas fa-exchange-alt me-2"></i>Transfer To New Location
                </div>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group mb-3">
                        <label for="new_department_id" class="form-label">
                            <i class="fas fa-building me-1"></i>New Department <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="new_department_id" name="new_department_id" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['id'] ?>" <?= $dept['id'] == $asset['department_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dept['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label for="new_location" class="form-label">
                            <i class="fas fa-map-marker-alt me-1"></i>New Location/Room
                        </label>
                        <input type="text" class="form-control" id="new_location" name="new_location" 
                               value="<?= htmlspecialchars($asset['location'] ?? '') ?>"
                               placeholder="Enter specific location (room, floor, etc.)">
                    </div>

                    <div class="form-group mb-3">
                        <label for="transfer_date" class="form-label">
                            <i class="fas fa-calendar-alt me-1"></i>Transfer Date
                        </label>
                        <input type="date" class="form-control" id="transfer_date" name="transfer_date" 
                               value="<?= date('Y-m-d') ?>">
                    </div>

                    <div class="form-group mb-3">
                        <label for="transfer_reason" class="form-label">
                            <i class="fas fa-comment me-1"></i>Transfer Reason
                        </label>
                        <textarea class="form-control" id="transfer_reason" name="transfer_reason" rows="3" 
                                  placeholder="Enter reason for transfer..."></textarea>
                    </div>

                    <div class="form-group mt-4">
                        <button type="submit" class="btn btn-primary btn-lg me-2">
                            <i class="fas fa-exchange-alt me-2"></i>Transfer Asset
                        </button>
                        <a href="view-asset.php?id=<?= $asset['id'] ?>" class="btn btn-secondary btn-lg">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
