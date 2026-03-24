<?php
/**
 * Diet Types - Edit
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    $_SESSION['error_message'] = 'Invalid diet type ID.';
    header('Location: index.php');
    exit;
}

$error_message = '';
$dietType = null;

try {
    $pdo = getDatabaseConnection();
    
    // Fetch diet type
    $stmt = $pdo->prepare("SELECT * FROM diet_types WHERE id = ?");
    $stmt->execute([$id]);
    $dietType = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$dietType) {
        $_SESSION['error_message'] = 'Diet type not found.';
        header('Location: index.php');
        exit;
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $diet_name = trim($_POST['diet_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $is_chargeable = isset($_POST['is_chargeable']) ? 1 : 0;
        $charge_amount = $is_chargeable ? floatval($_POST['charge_amount'] ?? 0) : 0;
        $status = isset($_POST['status']) ? 1 : 0;
        
        if (empty($diet_name)) {
            throw new Exception('Diet name is required.');
        }
        
        // Check for duplicate (excluding current)
        $stmt = $pdo->prepare("SELECT id FROM diet_types WHERE diet_name = ? AND id != ?");
        $stmt->execute([$diet_name, $id]);
        if ($stmt->fetch()) {
            throw new Exception('A diet type with this name already exists.');
        }
        
        $stmt = $pdo->prepare("
            UPDATE diet_types 
            SET diet_name = ?, description = ?, is_chargeable = ?, charge_amount = ?, status = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $diet_name,
            $description ?: null,
            $is_chargeable,
            $charge_amount,
            $status,
            $id
        ]);
        
        $_SESSION['success_message'] = 'Diet type updated successfully.';
        header('Location: index.php');
        exit;
    }
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
}

$pageTitle = 'Edit Diet Type';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-edit me-2 text-primary"></i>Edit Diet Type
        </h3>
        <h6 class="op-7 mb-2">Update diet type: <?php echo htmlspecialchars($dietType['diet_name']); ?></h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fa fa-arrow-left me-2"></i>Back to List
        </a>
    </div>
</div>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" id="dietTypeForm">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Diet Name <span class="text-danger">*</span></label>
                        <input type="text" name="diet_name" class="form-control" required 
                               value="<?php echo htmlspecialchars($dietType['diet_name']); ?>"
                               placeholder="e.g., Diabetic Diet, Cardiac Diet">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" name="status" id="status" 
                                   <?php echo $dietType['status'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="status">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3" 
                          placeholder="Brief description of dietary restrictions and recommendations"><?php echo htmlspecialchars($dietType['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_chargeable" id="is_chargeable" 
                                   onchange="toggleChargeAmount()" <?php echo $dietType['is_chargeable'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_chargeable">
                                <i class="fas fa-rupee-sign me-1"></i>Chargeable Diet
                            </label>
                        </div>
                        <small class="text-muted">Enable if this diet type has an additional charge</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3" id="chargeAmountDiv" style="display: none;">
                        <label class="form-label">Charge Amount (Rs.)</label>
                        <div class="input-group">
                            <span class="input-group-text">Rs.</span>
                            <input type="number" name="charge_amount" id="charge_amount" class="form-control" 
                                   step="0.01" min="0" value="<?php echo number_format($dietType['charge_amount'], 2, '.', ''); ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-end gap-2">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save me-2"></i>Update Diet Type
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleChargeAmount() {
    var isChargeable = document.getElementById('is_chargeable').checked;
    document.getElementById('chargeAmountDiv').style.display = isChargeable ? 'block' : 'none';
    if (!isChargeable) {
        document.getElementById('charge_amount').value = '0';
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleChargeAmount();
});
</script>
