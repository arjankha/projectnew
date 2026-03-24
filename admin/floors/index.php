<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_building':
                    $name = trim($_POST['name']);
                    if (empty($name)) {
                        throw new Exception('Building name is required');
                    }
                    
                    $image_path = null;
                    
                    // Handle image upload
                    if (isset($_FILES['building_image']) && $_FILES['building_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                        // Check for upload errors
                        switch ($_FILES['building_image']['error']) {
                            case UPLOAD_ERR_OK:
                                break;
                            case UPLOAD_ERR_INI_SIZE:
                            case UPLOAD_ERR_FORM_SIZE:
                                throw new Exception('File size too large. Maximum allowed size is ' . ini_get('upload_max_filesize') . '.');
                            case UPLOAD_ERR_PARTIAL:
                                throw new Exception('File upload was interrupted. Please try again.');
                            case UPLOAD_ERR_NO_TMP_DIR:
                                throw new Exception('Server error: No temporary upload directory.');
                            case UPLOAD_ERR_CANT_WRITE:
                                throw new Exception('Server error: Cannot write file to disk.');
                            case UPLOAD_ERR_EXTENSION:
                                throw new Exception('Server error: Upload blocked by PHP extension.');
                            default:
                                throw new Exception('Unknown upload error occurred.');
                        }
                        
                        $upload_dir = __DIR__ . '/../../uploads/buildings_new/';
                        
                        // Check if upload directory exists and create if needed
                        if (!is_dir($upload_dir)) {
                            if (!mkdir($upload_dir, 0755, true)) {
                                throw new Exception('Failed to create upload directory.');
                            }
                        }
                        
                        // Check if directory is writable
                        if (!is_writable($upload_dir)) {
                            throw new Exception('Upload directory is not writable. Check permissions.');
                        }
                        
                        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                        $max_size = 2 * 1024 * 1024; // 2MB
                        
                        $file = $_FILES['building_image'];
                        $file_type = $file['type'];
                        $file_size = $file['size'];
                        $file_tmp = $file['tmp_name'];
                        
                        if (!in_array($file_type, $allowed_types)) {
                            throw new Exception('Invalid file type. Please upload JPEG, PNG, GIF, or WebP images only.');
                        }
                        
                        if ($file_size > $max_size) {
                            throw new Exception('File size too large. Maximum 2MB allowed.');
                        }
                        
                        // Generate unique filename
                        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                        $filename = 'building_' . time() . '_' . uniqid() . '.' . $extension;
                        $new_image_path = 'uploads/buildings_new/' . $filename;
                        $full_path = $upload_dir . $filename;
                        
                        if (!move_uploaded_file($file_tmp, $full_path)) {
                            $error = error_get_last();
                            throw new Exception('Failed to upload image. Error: ' . ($error ? $error['message'] : 'Unknown error'));
                        }
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO buildings (name, image, created_at) 
                        VALUES (?, ?, NOW())
                    ");
                    $stmt->execute([$name, $image_path]);
                    $_SESSION['success_message'] = "Building added successfully!";
                    break;
                
                case 'update_building':
                    $name = trim($_POST['name']);
                    $building_id = $_POST['building_id'];
                    
                    if (empty($name)) {
                        throw new Exception('Building name is required');
                    }
                    
                    // Get current building data
                    $stmt = $pdo->prepare("SELECT image FROM buildings WHERE id = ?");
                    $stmt->execute([$building_id]);
                    $current_building = $stmt->fetch();
                    
                    if (!$current_building) {
                        throw new Exception('Building not found');
                    }
                    
                    $image_path = $current_building['image']; // Keep existing image by default
                    
                    // Handle new image upload
                    if (isset($_FILES['building_image']) && $_FILES['building_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                        // Check for upload errors
                        switch ($_FILES['building_image']['error']) {
                            case UPLOAD_ERR_OK:
                                break;
                            case UPLOAD_ERR_INI_SIZE:
                            case UPLOAD_ERR_FORM_SIZE:
                                throw new Exception('File size too large. Maximum allowed size is ' . ini_get('upload_max_filesize') . '.');
                            case UPLOAD_ERR_PARTIAL:
                                throw new Exception('File upload was interrupted. Please try again.');
                            case UPLOAD_ERR_NO_TMP_DIR:
                                throw new Exception('Server error: No temporary upload directory.');
                            case UPLOAD_ERR_CANT_WRITE:
                                throw new Exception('Server error: Cannot write file to disk.');
                            case UPLOAD_ERR_EXTENSION:
                                throw new Exception('Server error: Upload blocked by PHP extension.');
                            default:
                                throw new Exception('Unknown upload error occurred.');
                        }
                        
                        $upload_dir = __DIR__ . '/../../uploads/buildings_new/';
                        
                        // Check if upload directory exists and create if needed
                        if (!is_dir($upload_dir)) {
                            if (!mkdir($upload_dir, 0755, true)) {
                                throw new Exception('Failed to create upload directory.');
                            }
                        }
                        
                        // Check if directory is writable
                        if (!is_writable($upload_dir)) {
                            throw new Exception('Upload directory is not writable. Check permissions.');
                        }
                        
                        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                        $max_size = 2 * 1024 * 1024; // 2MB (matches PHP upload_max_filesize)
                        
                        $file = $_FILES['building_image'];
                        $file_type = $file['type'];
                        $file_size = $file['size'];
                        $file_tmp = $file['tmp_name'];
                        
                        if (!in_array($file_type, $allowed_types)) {
                            throw new Exception('Invalid file type. Please upload JPEG, PNG, GIF, or WebP images only.');
                        }
                        
                        if ($file_size > $max_size) {
                            throw new Exception('File size too large. Maximum 2MB allowed.');
                        }
                        
                        // Generate unique filename
                        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                        $filename = 'building_' . time() . '_' . uniqid() . '.' . $extension;
                        $new_image_path = 'uploads/buildings_new/' . $filename;
                        $full_path = $upload_dir . $filename;
                        
                        if (move_uploaded_file($file_tmp, $full_path)) {
                            // Delete old image if it exists
                            if ($image_path && file_exists(__DIR__ . '/../../' . $image_path)) {
                                unlink(__DIR__ . '/../../' . $image_path);
                            }
                            $image_path = $new_image_path;
                        } else {
                            $error = error_get_last();
                            throw new Exception('Failed to upload image. Error: ' . ($error ? $error['message'] : 'Unknown error'));
                        }
                    }
                    
                    $stmt = $pdo->prepare("
                        UPDATE buildings 
                        SET name = ?, image = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $image_path, $building_id]);
                    $_SESSION['success_message'] = "Building updated successfully!";
                    break;
                
                case 'delete_building':
                    // Check if building has floors first
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM floors WHERE building_id = ? AND is_active = 1");
                    $stmt->execute([$_POST['building_id']]);
                    $floor_count = $stmt->fetchColumn();
                    
                    if ($floor_count > 0) {
                        $_SESSION['error_message'] = "Cannot delete building. It has $floor_count active floors.";
                    } else {
                        // Get building image to delete
                        $stmt = $pdo->prepare("SELECT image FROM buildings WHERE id = ?");
                        $stmt->execute([$_POST['building_id']]);
                        $building = $stmt->fetch();
                        
                        // Delete the building
                        $stmt = $pdo->prepare("DELETE FROM buildings WHERE id = ?");
                        $stmt->execute([$_POST['building_id']]);
                        
                        // Delete the image file if it exists
                        if ($building && $building['image'] && file_exists(__DIR__ . '/../../' . $building['image'])) {
                            unlink(__DIR__ . '/../../' . $building['image']);
                        }
                        
                        $_SESSION['success_message'] = "Building deleted successfully!";
                    }
                    break;
                
                case 'add_floor':
                    $floor_name = trim($_POST['floor_name']);
                    // Handle floor_number properly - allow 0, convert empty string to null
                    $floor_number = isset($_POST['floor_number']) && $_POST['floor_number'] !== '' ? intval($_POST['floor_number']) : null;
                    $building_id = !empty($_POST['building_id']) ? intval($_POST['building_id']) : null;
                    
                    if (empty($floor_name)) {
                        throw new Exception('Floor name is required');
                    }
                    
                    if (empty($building_id)) {
                        throw new Exception('Building is required');
                    }
                    
                    // Validate building exists
                    $stmt = $pdo->prepare("SELECT id FROM buildings WHERE id = ?");
                    $stmt->execute([$building_id]);
                    if (!$stmt->fetchColumn()) {
                        throw new Exception('Invalid building selected');
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO floors (floor_name, floor_number, building_id, is_active, created_at)
                        VALUES (?, ?, ?, 1, NOW())
                    ");
                    $stmt->execute([$floor_name, $floor_number, $building_id]);
                    $_SESSION['success_message'] = 'Floor added successfully!';
                    break;
                
                case 'update_floor':
                    // Handle floor_number properly - allow 0, convert empty string to null
                    $floor_number = isset($_POST['floor_number']) && $_POST['floor_number'] !== '' ? intval($_POST['floor_number']) : null;
                    
                    $building_id = !empty($_POST['building_id']) ? intval($_POST['building_id']) : null;
                    
                    if (empty($building_id)) {
                        throw new Exception('Building is required');
                    }
                    
                    // Validate building exists
                    $stmt = $pdo->prepare("SELECT id FROM buildings WHERE id = ?");
                    $stmt->execute([$building_id]);
                    if (!$stmt->fetchColumn()) {
                        throw new Exception('Invalid building selected');
                    }
                    
                    $stmt = $pdo->prepare("
                        UPDATE floors 
                        SET floor_name = ?, floor_number = ?, building_id = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $_POST['floor_name'], 
                        $floor_number, 
                        $building_id,
                        $_POST['floor_id']
                    ]);
                    $_SESSION['success_message'] = "Floor updated successfully!";
                    break;
                
                case 'delete_floor':
                    $stmt = $pdo->prepare("UPDATE floors SET is_active = 0 WHERE id = ?");
                    $stmt->execute([$_POST['floor_id']]);
                    $_SESSION['success_message'] = "Floor deleted successfully!";
                    break;
            }
        }
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header('Location: index.php');
        exit;
    }
}

// Fetch buildings and floors
$buildings = [];
$floors = [];
try {
    $pdo = getDatabaseConnection();
    
    // Get buildings
    $stmt = $pdo->query("SELECT id, name, image, created_at, updated_at FROM buildings ORDER BY name");
    $buildings = $stmt->fetchAll();
    
    // Get floors with rack count and building info
    $stmt = $pdo->query("
        SELECT f.id, f.floor_name, f.floor_number, f.building_id, f.is_active, f.created_at,
               b.id as building_id_check,
               b.name as building_name,
               COALESCE(COUNT(nr.id), 0) as rack_count
        FROM floors f
        LEFT JOIN buildings b ON f.building_id = b.id
        LEFT JOIN network_racks nr ON f.id = nr.floor_id AND nr.is_active = 1
        WHERE f.is_active = 1
        GROUP BY f.id, f.floor_name, f.floor_number, f.building_id, f.is_active, f.created_at, b.id, b.name
        ORDER BY 
            b.name,
            f.floor_number ASC,
            f.floor_name ASC
    ");
    $floors = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
}
?>

<!-- Select2 CSS for searchable dropdowns -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<!-- DataTables CSS -->
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css"/>

<style>
    .management-card {
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }
    .management-card:hover {
        transform: translateY(-2px);
    }
    .floor-item {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1rem;
        border-left: 4px solid #007bff;
    }
    .building-item {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1rem;
        border-left: 4px solid #28a745;
    }
</style>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-building me-2 text-primary"></i>Floors & Buildings Management
        </h3>
        <h6 class="op-7 mb-2">Manage building floors and infrastructure</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <button class="btn btn-success btn-round me-2" data-bs-toggle="modal" data-bs-target="#addBuildingModal">
            <i class="fa fa-plus me-2"></i>Add Building
        </button>
        <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addFloorModal">
            <i class="fa fa-layer-group me-2"></i>Add Floor
        </button>
    </div>
</div>

<!-- Messages -->
<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Buildings and Floors -->
<div class="row">
    <!-- Buildings List -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title mb-0"><i class="fas fa-building me-2"></i>Buildings</h4>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="buildingsTable" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Building Name</th>
                                                    <th>Image</th>
                                                    <th>Total Floors</th>
                                                    <th>Created Date</th>
                                                    <th style="width: 200px;">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (!empty($buildings)): ?>
                                                    <?php foreach ($buildings as $building): ?>
                                                    <?php 
                                                    $building_floors = array_filter($floors, function($f) use ($building) { 
                                                        return $f['building_id'] == $building['id']; 
                                                    });
                                                    $floor_count = count($building_floors);
                                                    ?>
                                                    <tr>
                                                        <td>
                                                            <strong><i class="fas fa-building me-2 text-primary"></i><?php echo htmlspecialchars($building['name']); ?></strong>
                                                        </td>
                                                        <td>
                                                            <?php if (!empty($building['image'])): ?>
                                                                <img src="../../<?php echo htmlspecialchars($building['image']); ?>" alt="Building Image" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;" class="img-thumbnail">
                                                            <?php else: ?>
                                                                <div class="text-muted" style="width: 60px; height: 60px; border: 2px dashed #ddd; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                                                    No Image
                                                                </div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-info"><?php echo $floor_count; ?> floor<?php echo $floor_count != 1 ? 's' : ''; ?></span>
                                                        </td>
                                                        <td>
                                                            <small class="text-muted"><?php echo date('M j, Y', strtotime($building['created_at'])); ?></small>
                                                        </td>
                                                        <td>
                                                            <button class="btn btn-sm btn-success me-1" 
                                                                    onclick="viewFloors(<?php echo $building['id']; ?>, '<?php echo htmlspecialchars($building['name']); ?>')"
                                                                    title="View Floors">
                                                                <i class="fas fa-layer-group me-1"></i>View Floors
                                                            </button>
                                                            <button class="btn btn-sm btn-primary me-1" 
                                                                    onclick="editBuilding(<?php echo htmlspecialchars(json_encode($building)); ?>)"
                                                                    data-bs-toggle="modal" data-bs-target="#editBuildingModal"
                                                                    title="Edit Building">
                                                                <i class="fa fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-danger" 
                                                                    onclick="deleteBuilding(<?php echo $building['id']; ?>, '<?php echo htmlspecialchars($building['name']); ?>')"
                                                                    title="Delete Building">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Floors Section (Hidden by default, shown when viewing building floors) -->
                    <div class="row mt-4" id="floorsSection" style="display: none;">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <button class="btn btn-sm btn-secondary me-3" onclick="hideFloors()">
                                            <i class="fas fa-arrow-left me-1"></i>Back to Buildings
                                        </button>
                                        <h4 class="card-title mb-0">
                                            <i class="fas fa-layer-group me-2"></i>Floors in <span id="currentBuildingName" class="text-primary"></span>
                                        </h4>
                                        <button class="btn btn-primary btn-round ms-auto" onclick="openAddFloorModal()" data-bs-toggle="modal" data-bs-target="#addFloorModal">
                                            <i class="fa fa-plus me-2"></i>Add Floor
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="floorsTable" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Floor Name</th>
                                                    <th>Floor Number</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody id="floorsTableBody">
                                                <!-- Floors will be dynamically loaded here -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Building Modal -->
    <div class="modal fade" id="addBuildingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-city me-2"></i>Add Building</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_building">
                        
                        <div class="mb-3">
                            <label class="form-label">Building Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required placeholder="e.g., Main Building, North Wing">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Building Image</label>
                            <input type="file" class="form-control" name="building_image" accept="image/*">
                            <div class="form-text">Supported formats: JPEG, PNG, GIF, WebP. Maximum size: 2MB</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Building</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Building Modal -->
    <div class="modal fade" id="editBuildingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Building</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_building">
                        <input type="hidden" name="building_id" id="edit_building_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Building Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="edit_building_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Current Image</label>
                            <div id="current_building_image_preview" class="mb-2"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Update Building Image</label>
                            <input type="file" class="form-control" name="building_image" accept="image/*">
                            <div class="form-text">Supported formats: JPEG, PNG, GIF, WebP. Maximum size: 2MB. Leave empty to keep current image.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Building</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Floor Modal -->
    <div class="modal fade" id="addFloorModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-layer-group me-2"></i>Add Floor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_floor">
                        
                        <div class="mb-3">
                            <label class="form-label">Floor Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="floor_name" required placeholder="e.g., Ground Floor, First Floor">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Floor Number</label>
                            <input type="number" class="form-control" name="floor_number" placeholder="0, 1, 2, etc.">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Building <span class="text-danger">*</span></label>
                            <select name="building_id" id="add_building_id" class="form-select" required>
                                <option value="">-- Select Building --</option>
                                <?php foreach ($buildings as $building): ?>
                                    <option value="<?= $building['id'] ?>"><?= htmlspecialchars($building['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Floor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Floor Modal -->
    <div class="modal fade" id="editFloorModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Floor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_floor">
                        <input type="hidden" name="floor_id" id="edit_floor_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Floor Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="floor_name" id="edit_floor_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Floor Number</label>
                            <input type="number" class="form-control" name="floor_number" id="edit_floor_number">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Building <span class="text-danger">*</span></label>
                            <select name="building_id" class="form-select" id="edit_floor_building" required>
                                <option value="">-- Select Building --</option>
                                <?php foreach ($buildings as $building): ?>
                                    <option value="<?= $building['id'] ?>"><?= htmlspecialchars($building['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Floor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Hidden delete forms -->
    <form id="deleteBuildingForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_building">
        <input type="hidden" name="building_id" id="delete_building_id">
    </form>

    <form id="deleteFloorForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_floor">
        <input type="hidden" name="floor_id" id="delete_floor_id">
    </form>

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <!-- DataTables JS -->
    <script type="text/javascript" src="<?php echo asset('js/plugin/datatables/datatables.min.js'); ?>"></script>

    <script>
    var currentBuildingId = null;
    var floorsTable = null;

    $(document).ready(function() {
        // Initialize DataTables - Buildings
        $('#buildingsTable').DataTable({
            pageLength: 10,
            order: [[0, 'asc']],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search buildings..."
            }
        });
        
        // Initialize Select2 for building dropdown in add modal
        $('#addFloorModal').on('shown.bs.modal', function() {
            $('#add_building_id').select2({
                theme: 'bootstrap-5',
                placeholder: '-- Select Building --',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#addFloorModal .modal-body')
            });
        });
        
        // Initialize Select2 for building dropdown in edit modal
        $('#editFloorModal').on('shown.bs.modal', function() {
            $('#edit_floor_building').select2({
                theme: 'bootstrap-5',
                placeholder: '-- Select Building --',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#editFloorModal .modal-body')
            });
        });
    });

    function viewFloors(buildingId, buildingName) {
        currentBuildingId = buildingId;
        $('#currentBuildingName').text(buildingName);
        
        // Destroy existing DataTable first if it exists
        if (floorsTable) {
            floorsTable.destroy();
            floorsTable = null;
        }
        
        // Clear the table body
        $('#floorsTableBody').empty();
        
        // Load floors for this building
        $.ajax({
            url: 'get_building_floors.php',
            method: 'GET',
            data: { building_id: buildingId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    var tbody = $('#floorsTableBody');
                    tbody.empty();
                    
                    if (response.floors && response.floors.length > 0) {
                        response.floors.forEach(function(floor) {
                            var row = '<tr>' +
                                '<td><strong>' + escapeHtml(floor.floor_name) + '</strong></td>' +
                                '<td>' + (floor.floor_number !== null && floor.floor_number !== undefined ? '<span class="badge bg-info">#' + floor.floor_number + '</span>' : '<span class="text-muted">-</span>') + '</td>' +
                                '<td>' +
                                    '<button class="btn btn-sm btn-primary me-1" onclick=\'editFloor(' + JSON.stringify(floor) + ')\' data-bs-toggle="modal" data-bs-target="#editFloorModal" title="Edit Floor">' +
                                        '<i class="fa fa-edit"></i>' +
                                    '</button>' +
                                    '<button class="btn btn-sm btn-danger" onclick="deleteFloor(' + floor.id + ', \'' + escapeHtml(floor.floor_name) + '\')" title="Delete Floor">' +
                                        '<i class="fa fa-trash"></i>' +
                                    '</button>' +
                                '</td>' +
                            '</tr>';
                            tbody.append(row);
                        });
                    } else {
                        tbody.html('<tr><td colspan="3" class="text-center text-muted">No floors found for this building</td></tr>');
                    }
                    
                    // Only initialize DataTable if there are floors
                    if (response.floors && response.floors.length > 0) {
                        floorsTable = $('#floorsTable').DataTable({
                            pageLength: 10,
                            order: [[1, 'asc']], // Order by floor number column (index 1)
                            columns: [
                                { title: "Floor Name" },
                                { title: "Floor Number" },
                                { title: "Actions", orderable: false }
                            ],
                            language: {
                                search: "_INPUT_",
                                searchPlaceholder: "Search floors..."
                            }
                        });
                    }
                    
                    // Show floors section
                    $('#floorsSection').slideDown();
                    
                    // Scroll to floors section
                    $('html, body').animate({
                        scrollTop: $('#floorsSection').offset().top - 100
                    }, 500);
                } else {
                    alert('Error: ' + (response.message || 'Failed to load floors'));
                }
            },
            error: function() {
                alert('Error loading floors. Please try again.');
            }
        });
    }

    function hideFloors() {
        $('#floorsSection').slideUp();
        currentBuildingId = null;
    }

    function openAddFloorModal() {
        // Pre-fill building field with current building
        if (currentBuildingId) {
            setTimeout(function() {
                $('#add_building_id').val(currentBuildingId).trigger('change');
            }, 200);
        }
    }

    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    // Building functions
    function editBuilding(building) {
        document.getElementById('edit_building_id').value = building.id;
        document.getElementById('edit_building_name').value = building.name;
        
        // Show current image preview
        const imagePreview = document.getElementById('current_building_image_preview');
        if (building.image) {
            imagePreview.innerHTML = '<img src="../../' + building.image + '" alt="Current Building Image" style="max-width: 200px; height: auto; border-radius: 8px;" class="img-thumbnail">';
        } else {
            imagePreview.innerHTML = '<div class="text-muted p-3" style="border: 2px dashed #ddd; border-radius: 8px; text-align: center;">No current image</div>';
        }
    }

    function deleteBuilding(buildingId, buildingName) {
        if (confirm('Are you sure you want to delete "' + buildingName + '"?\n\nNote: Buildings with floors cannot be deleted.')) {
            document.getElementById('delete_building_id').value = buildingId;
            document.getElementById('deleteBuildingForm').submit();
        }
    }

    // Floor functions
    function editFloor(floor) {
        document.getElementById('edit_floor_id').value = floor.id;
        document.getElementById('edit_floor_name').value = floor.floor_name;
        document.getElementById('edit_floor_number').value = floor.floor_number || '';
        
        // Set building value
        setTimeout(function() {
            $('#edit_floor_building').val(floor.building_id).trigger('change');
        }, 200);
    }

    function deleteFloor(floorId, floorName) {
        if (confirm('Are you sure you want to delete floor "' + floorName + '"?')) {
            document.getElementById('delete_floor_id').value = floorId;
            document.getElementById('deleteFloorForm').submit();
        }
    }
    </script>
