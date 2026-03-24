<?php
/**
 * Food Items - Edit
 */
include '../../includes/initial.php';

if (!hasPermission('canteen.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    $_SESSION['error_message'] = 'Invalid food item ID.';
    header('Location: index.php');
    exit;
}

$error_message = '';
$foodItem = null;

try {
    $pdo = getDatabaseConnection();
    
    // Fetch food item
    $stmt = $pdo->prepare("SELECT * FROM canteen_items WHERE id = ?");
    $stmt->execute([$id]);
    $foodItem = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$foodItem) {
        $_SESSION['error_message'] = 'Food item not found.';
        header('Location: index.php');
        exit;
    }
    
    // Get categories from food_categories table and units from existing items
    $categories = $pdo->query("SELECT id, name, icon, color FROM food_categories WHERE status = 1 ORDER BY sort_order, name")->fetchAll(PDO::FETCH_ASSOC);
    $units = $pdo->query("SELECT DISTINCT unit FROM canteen_items WHERE unit IS NOT NULL AND unit != '' ORDER BY unit")->fetchAll(PDO::FETCH_COLUMN);
    
    // Default units if none exist
    $defaultUnits = ['gm', 'ml', 'piece', 'cup', 'bowl', 'plate', 'serving', 'slice', 'tbsp', 'tsp'];
    $units = array_unique(array_merge($units, $defaultUnits));
    sort($units);
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $item_name = trim($_POST['item_name'] ?? '');
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $is_vegetarian = isset($_POST['is_vegetarian']) ? 1 : 0;
        $unit = trim($_POST['unit'] ?? '');
        $calories_per_unit = !empty($_POST['calories_per_unit']) ? floatval($_POST['calories_per_unit']) : null;
        $cost_per_unit = !empty($_POST['cost_per_unit']) ? floatval($_POST['cost_per_unit']) : null;
        $status = isset($_POST['status']) ? 1 : 0;
        
        if (empty($item_name)) {
            throw new Exception('Item name is required.');
        }
        
        // Check for duplicate (excluding current)
        $stmt = $pdo->prepare("SELECT id FROM canteen_items WHERE item_name = ? AND id != ?");
        $stmt->execute([$item_name, $id]);
        if ($stmt->fetch()) {
            throw new Exception('A food item with this name already exists.');
        }
        
        // Handle image upload
        $imagePath = $foodItem['image']; // Keep existing
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../../uploads/food-items/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = $_FILES['image']['type'];
            $fileSize = $_FILES['image']['size'];
            
            if (!in_array($fileType, $allowedTypes)) {
                throw new Exception('Invalid image type. Allowed: JPG, PNG, GIF, WEBP');
            }
            if ($fileSize > 2 * 1024 * 1024) {
                throw new Exception('Image size must be less than 2MB');
            }
            
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = 'food_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $targetPath = $uploadDir . $filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                // Delete old image if exists
                if (!empty($foodItem['image']) && file_exists('../../' . $foodItem['image'])) {
                    @unlink('../../' . $foodItem['image']);
                }
                $imagePath = 'uploads/food-items/' . $filename;
            }
        }
        
        // Handle image removal
        if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
            if (!empty($foodItem['image']) && file_exists('../../' . $foodItem['image'])) {
                @unlink('../../' . $foodItem['image']);
            }
            $imagePath = null;
        }
        
        $stmt = $pdo->prepare("
            UPDATE canteen_items 
            SET item_name = ?, image = ?, category_id = ?, is_vegetarian = ?, unit = ?, calories_per_unit = ?, cost_per_unit = ?, status = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $item_name,
            $imagePath,
            $category_id,
            $is_vegetarian,
            $unit ?: null,
            $calories_per_unit,
            $cost_per_unit,
            $status,
            $id
        ]);
        
        $_SESSION['success_message'] = 'Food item updated successfully.';
        header('Location: index.php');
        exit;
    }
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
}

$pageTitle = 'Edit Food Item';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-edit me-2 text-primary"></i>Edit Food Item
        </h3>
        <h6 class="op-7 mb-2">Update food item: <?php echo htmlspecialchars($foodItem['item_name']); ?></h6>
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
        <form method="POST" id="foodItemForm" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Food Image</label>
                        <div class="text-center p-3 border rounded mb-2" style="background: #f8f9fa;">
                            <?php if (!empty($foodItem['image'])): ?>
                            <img src="<?php echo url($foodItem['image']); ?>" id="imagePreview" 
                                 style="max-width: 120px; max-height: 100px; border-radius: 8px;" alt="Food">
                            <?php else: ?>
                            <div id="imagePreview" style="width: 120px; height: 100px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                                <i class="fas fa-utensils fa-2x text-white"></i>
                            </div>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="image" id="imageInput" class="form-control form-control-sm" accept="image/*">
                        <small class="text-muted">Max 2MB (jpg, png, webp)</small>
                        <?php if (!empty($foodItem['image'])): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image">
                            <label class="form-check-label text-danger" for="remove_image"><small>Remove image</small></label>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-9">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Item Name <span class="text-danger">*</span></label>
                                <input type="text" name="item_name" class="form-control" required 
                                       value="<?php echo htmlspecialchars($foodItem['item_name']); ?>"
                                       placeholder="e.g., Rice, Dal, Chapati">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Category <a href="../categories/create.php" class="small text-primary ms-1"><i class="fas fa-plus"></i> Add new</a></label>
                                <select name="category_id" id="categorySelect" class="form-select">
                                    <option value="">Select category...</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo ($foodItem['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" name="status" id="status" 
                                           <?php echo $foodItem['status'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="status">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Unit</label>
                                <select name="unit" id="unitSelect" class="form-select">
                                    <option value="">Select or type...</option>
                                    <?php foreach ($units as $u): ?>
                                    <option value="<?php echo htmlspecialchars($u); ?>" <?php echo ($foodItem['unit'] ?? '') === $u ? 'selected' : ''; ?>><?php echo htmlspecialchars($u); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Calories/Unit</label>
                                <div class="input-group">
                                    <input type="number" name="calories_per_unit" class="form-control" 
                                           step="0.01" min="0" 
                                           value="<?php echo $foodItem['calories_per_unit'] ? number_format($foodItem['calories_per_unit'], 2, '.', '') : ''; ?>"
                                           placeholder="1.30">
                                    <span class="input-group-text">cal</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Cost/Unit</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rs.</span>
                                    <input type="number" name="cost_per_unit" class="form-control" 
                                           step="0.01" min="0" 
                                           value="<?php echo $foodItem['cost_per_unit'] ? number_format($foodItem['cost_per_unit'], 2, '.', '') : ''; ?>"
                                           placeholder="0.05">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Type</label>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" name="is_vegetarian" id="is_vegetarian" 
                                           <?php echo ($foodItem['is_vegetarian'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_vegetarian"><span class="badge bg-success">V</span> Veg</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-end gap-2">
                <a href="index.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save me-2"></i>Update Food Item
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function waitForJQuery() {
    if (typeof window.jQuery !== 'undefined' && typeof window.jQuery.fn.select2 !== 'undefined') {
        initForm();
    } else {
        setTimeout(waitForJQuery, 50);
    }
})();

function initForm() {
    var $ = window.jQuery;
    
    // Category (fixed list from food_categories table)
    $('#categorySelect').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Select category...',
        allowClear: true
    });
    
    // Unit with tags (quick add)
    $('#unitSelect').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Select or type...',
        tags: true,
        createTag: function(params) {
            var term = $.trim(params.term);
            if (term === '') return null;
            return { id: term, text: term, newTag: true };
        }
    });
}

document.getElementById('imageInput').addEventListener('change', function(e) {
    var file = e.target.files[0];
    if (file) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var preview = document.getElementById('imagePreview');
            if (preview.tagName === 'IMG') {
                preview.src = e.target.result;
            } else {
                preview.innerHTML = '';
                preview.style.background = 'none';
                var img = document.createElement('img');
                img.src = e.target.result;
                img.style.cssText = 'max-width: 120px; max-height: 100px; border-radius: 8px;';
                preview.appendChild(img);
            }
        }
        reader.readAsDataURL(file);
    }
});
</script>
