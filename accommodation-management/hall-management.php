<?php
include '../includes/initial.php';

// Check for AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add_hall') {
            $hall_name = $_POST['hall_name'];
            $capacity = $_POST['capacity'];
            $location = $_POST['location'];
            $floor_id = $_POST['floor_id'] ?? null;
            $description = $_POST['description'] ?? '';
            $hourly_rate = !empty($_POST['hourly_rate']) ? (float)$_POST['hourly_rate'] : 0.00;
            $daily_rate = !empty($_POST['daily_rate']) ? (float)$_POST['daily_rate'] : 0.00;
            $amenities = $_POST['amenities'] ?? '';
            
            // Handle image upload
            $cover_photo = null;
            if (isset($_FILES['cover_photo']) && $_FILES['cover_photo']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/halls/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['cover_photo']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $file_name = 'hall_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
                    $upload_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['cover_photo']['tmp_name'], $upload_path)) {
                        $cover_photo = 'uploads/halls/' . $file_name;
                    }
                }
            }
            
            $sql = "INSERT INTO accommodation_halls 
                    (hall_name, capacity, location, floor_id, description, hourly_rate, daily_rate, amenities, cover_photo, status, created_by, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$hall_name, $capacity, $location, $floor_id, $description, $hourly_rate, $daily_rate, $amenities, $cover_photo, $_SESSION['user_id']]);
            
            echo json_encode(['success' => true, 'message' => 'Hall added successfully!']);
            exit;
        }
        
        if ($action === 'update_hall') {
            $hall_id = $_POST['hall_id'];
            $hall_name = $_POST['hall_name'];
            $capacity = $_POST['capacity'];
            $location = $_POST['location'];
            $floor_id = $_POST['floor_id'] ?? null;
            $description = $_POST['description'] ?? '';
            $hourly_rate = !empty($_POST['hourly_rate']) ? (float)$_POST['hourly_rate'] : 0.00;
            $daily_rate = !empty($_POST['daily_rate']) ? (float)$_POST['daily_rate'] : 0.00;
            $amenities = $_POST['amenities'] ?? '';
            $status = $_POST['status'] ?? 'active';
            
            // Handle image upload
            $cover_photo_update = '';
            if (isset($_FILES['cover_photo']) && $_FILES['cover_photo']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/halls/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['cover_photo']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $file_name = 'hall_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
                    $upload_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['cover_photo']['tmp_name'], $upload_path)) {
                        $new_cover_photo = 'uploads/halls/' . $file_name;
                        $cover_photo_update = ', cover_photo = ?';
                    }
                }
            }
            
            $sql = "UPDATE accommodation_halls 
                    SET hall_name = ?, capacity = ?, location = ?, floor_id = ?, description = ?, 
                        hourly_rate = ?, daily_rate = ?, amenities = ?, status = ?, updated_by = ?, updated_at = NOW()" 
                    . $cover_photo_update . " WHERE id = ?";
            
            $params = [$hall_name, $capacity, $location, $floor_id, $description, $hourly_rate, $daily_rate, $amenities, $status, $_SESSION['user_id']];
            if ($cover_photo_update) {
                $params[] = $new_cover_photo;
            }
            $params[] = $hall_id;
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            echo json_encode(['success' => true, 'message' => 'Hall updated successfully!']);
            exit;
        }
        
        if ($action === 'delete_hall') {
            $hall_id = $_POST['hall_id'];
            
            // Check if hall has any bookings
            $check_sql = "SELECT COUNT(*) FROM accommodation_hall_bookings WHERE hall_id = ?";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([$hall_id]);
            $booking_count = $check_stmt->fetchColumn();
            
            if ($booking_count > 0) {
                echo json_encode(['success' => false, 'message' => 'Cannot delete hall with existing bookings. Set status to inactive instead.']);
                exit;
            }
            
            $sql = "DELETE FROM accommodation_halls WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$hall_id]);
            
            echo json_encode(['success' => true, 'message' => 'Hall deleted successfully!']);
            exit;
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

// Get all halls
try {
    $sql = "SELECT h.*, f.floor_name, b.name as building_name 
            FROM accommodation_halls h
            LEFT JOIN floors f ON h.floor_id = f.id
            LEFT JOIN buildings b ON f.building_id = b.id
            ORDER BY h.hall_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $halls = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get buildings for dropdown
    $buildings_sql = "SELECT id, name as building_name FROM buildings ORDER BY name";
    $buildings_stmt = $pdo->prepare($buildings_sql);
    $buildings_stmt->execute();
    $buildings = $buildings_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get floors for dropdown
    $floors_sql = "SELECT f.id, f.floor_name, b.name as building_name, f.building_id 
                   FROM floors f 
                   LEFT JOIN buildings b ON f.building_id = b.id 
                   WHERE f.is_active = 1 ORDER BY b.name, f.floor_name";
    $floors_stmt = $pdo->prepare($floors_sql);
    $floors_stmt->execute();
    $floors = $floors_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $halls = [];
    $floors = [];
}

// Set page title
$pageTitle = "Hall Management - " . APP_NAME;
?>
<style>
    .amenities-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .amenity-tag {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 15px;
        padding: 5px 12px;
        font-size: 0.875rem;
        color: #495057;
    }
    .form-button-action .btn {
        padding: 4px 8px;
        margin: 0 2px;
    }
    .table td {
        vertical-align: middle;
    }
</style>

                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Hall Management</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="../index.php">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="index.php">Accommodation</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Hall Management</a>
                            </li>
                        </ul>
                    </div>

                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($_SESSION['success_message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php unset($_SESSION['success_message']); ?>
                    <?php endif; ?>

                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Filter Section -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Search & Filter</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="form-label">Building</label>
                                            <select id="buildingFilter" class="form-control">
                                                <option value="">All Buildings</option>
                                                <?php foreach ($buildings as $building): ?>
                                                    <option value="<?php echo htmlspecialchars($building['building_name']); ?>">
                                                        <?php echo htmlspecialchars($building['building_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Floor</label>
                                            <select id="floorFilter" class="form-control">
                                                <option value="">All Floors</option>
                                                <?php foreach ($floors as $floor): ?>
                                                    <option value="<?php echo htmlspecialchars($floor['floor_name']); ?>">
                                                        <?php echo htmlspecialchars($floor['building_name'] . ' - ' . $floor['floor_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Status</label>
                                            <select id="statusFilter" class="form-control">
                                                <option value="">All Status</option>
                                                <option value="active">Active</option>
                                                <option value="inactive">Inactive</option>
                                                <option value="maintenance">Maintenance</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Search Amenities</label>
                                            <input type="text" id="amenitiesSearch" class="form-control" placeholder="Search amenities...">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">Hall Management</h4>
                                        <button class="btn btn-primary btn-round ms-auto" onclick="openAddHallModal()">
                                            <i class="fa fa-plus"></i> Add Hall
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="hallsTable" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Hall Name</th>
                                                    <th>Location</th>
                                                    <th>Building</th>
                                                    <th>Floor</th>
                                                    <th>Capacity</th>
                                                    <th>Hourly Rate</th>
                                                    <th>Daily Rate</th>
                                                    <th>Status</th>
                                                    <th style="width: 15%">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($halls as $hall): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($hall['hall_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($hall['location']); ?></td>
                                                        <td><?php echo htmlspecialchars($hall['building_name'] ?? 'N/A'); ?></td>
                                                        <td><?php echo htmlspecialchars($hall['floor_name'] ?? 'N/A'); ?></td>
                                                        <td><?php echo $hall['capacity']; ?> people</td>
                                                        <td>Rs. <?php echo number_format($hall['hourly_rate'], 2); ?></td>
                                                        <td>Rs. <?php echo number_format($hall['daily_rate'], 2); ?></td>
                                                        <td>
                                                            <span class="badge badge-<?php echo $hall['status'] === 'active' ? 'success' : ($hall['status'] === 'maintenance' ? 'warning' : 'danger'); ?>">
                                                                <?php echo ucfirst($hall['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="form-button-action">
                                                                <?php if (!empty($hall['amenities'])): ?>
                                                                    <button type="button" class="btn btn-link btn-info btn-sm" 
                                                                            onclick="showAmenities('<?php echo htmlspecialchars($hall['hall_name']); ?>', '<?php echo htmlspecialchars($hall['amenities']); ?>')" 
                                                                            title="View Amenities">
                                                                        <i class="fa fa-list"></i>
                                                                    </button>
                                                                <?php endif; ?>
                                                                <button type="button" class="btn btn-link btn-primary btn-sm" 
                                                                        onclick="editHall(<?php echo htmlspecialchars(json_encode($hall)); ?>)" 
                                                                        title="Edit Hall">
                                                                    <i class="fa fa-edit"></i>
                                                                </button>
                                                                <button type="button" class="btn btn-link btn-danger btn-sm" 
                                                                        onclick="deleteHall(<?php echo $hall['id']; ?>)" 
                                                                        title="Delete Hall">
                                                                    <i class="fa fa-times"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

    <!-- Hall Modal -->
    <div class="modal fade" id="hallModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="hallModalTitle">Add Hall</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="hallForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label for="hall_name">Hall Name <span class="required-asterisk">*</span></label>
                                    <input type="text" class="form-control" id="hall_name" name="hall_name" required>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label for="hourly_rate">Hourly Rate (Rs.)</label>
                                    <input type="number" class="form-control" id="hourly_rate" name="hourly_rate" min="0" step="0.01" value="0" placeholder="0.00">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label for="location">Location <span class="required-asterisk">*</span></label>
                                    <input type="text" class="form-control" id="location" name="location" required>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label for="building_id">Building</label>
                                    <select class="form-control" id="building_id" name="building_id">
                                        <option value="">Select Building</option>
                                        <?php foreach ($buildings as $building): ?>
                                            <option value="<?php echo $building['id']; ?>">
                                                <?php echo htmlspecialchars($building['building_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label for="floor_id">Floor</label>
                                    <select class="form-control" id="floor_id" name="floor_id">
                                        <option value="">Select Building First</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label for="capacity">Capacity <span class="required-asterisk">*</span></label>
                                    <input type="number" class="form-control" id="capacity" name="capacity" min="1" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label for="daily_rate">Daily Rate (Rs.)</label>
                                    <input type="number" class="form-control" id="daily_rate" name="daily_rate" min="0" step="0.01" value="0" placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-6">
                                <!-- Empty column for spacing -->
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="amenities">Amenities</label>
                            <input type="text" class="form-control" id="amenities" name="amenities" placeholder="e.g., Projector, AC, WiFi, Sound System">
                        </div>
                        <div class="form-group">
                            <label for="cover_photo">Cover Photo</label>
                            <input type="file" class="form-control" id="cover_photo" name="cover_photo" accept="image/*">
                            <small class="form-text text-muted">Upload a cover photo for this hall (JPG, PNG, GIF - Max 5MB)</small>
                            <div id="current_image_preview" style="display: none; margin-top: 10px;">
                                <label class="form-label">Current Image:</label>
                                <img id="current_image" src="" alt="Current Hall Image" class="img-thumbnail" style="max-width: 200px; height: auto;">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        <div class="form-group" id="statusGroup" style="display: none;">
                            <label for="status">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="maintenance">Under Maintenance</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <input type="hidden" id="hall_id" name="hall_id">
                        <input type="hidden" id="action" name="action" value="add_hall">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Hall</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Amenities Modal -->
    <div class="modal fade" id="amenitiesModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="amenitiesModalTitle">Hall Amenities</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="amenitiesList" class="amenities-list">
                        <!-- Amenities will be populated here -->
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Amenities Modal -->
    <div class="modal fade" id="amenitiesModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="amenitiesModalTitle">Hall Amenities</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="amenitiesList" class="amenities-list">
                        <!-- Amenities will be populated here -->
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let hallsTable;
        let floorsData = <?php echo json_encode($floors); ?>;
        
        $(document).ready(function() {
            // Initialize DataTable
            hallsTable = $('#hallsTable').DataTable({
                responsive: true,
                pageLength: 25,
                order: [[0, 'asc']],
                columnDefs: [
                    { targets: [8], orderable: false } // Actions column
                ],
                language: {
                    search: "Search halls:",
                    lengthMenu: "Show _MENU_ halls per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ halls"
                }
            });
            
            // Custom filtering
            $('#buildingFilter, #floorFilter, #statusFilter').change(function() {
                applyFilters();
            });
            
            $('#amenitiesSearch').keyup(function() {
                applyFilters();
            });
            
            // Building selection change event
            $('#building_id').change(function() {
                const buildingId = $(this).val();
                const floorSelect = $('#floor_id');
                
                // Clear floor options
                floorSelect.empty();
                floorSelect.append('<option value="">Select Floor</option>');
                
                if (buildingId) {
                    // Filter floors by building
                    const buildingFloors = floorsData.filter(floor => floor.building_id == buildingId);
                    
                    buildingFloors.forEach(function(floor) {
                        floorSelect.append('<option value="' + floor.id + '">' + floor.floor_name + '</option>');
                    });
                } else {
                    floorSelect.html('<option value="">Select Building First</option>');
                }
            });
        });
        
        function applyFilters() {
            const buildingFilter = $('#buildingFilter').val();
            const floorFilter = $('#floorFilter').val();
            const statusFilter = $('#statusFilter').val();
            const amenitiesSearch = $('#amenitiesSearch').val().toLowerCase();
            
            hallsTable.rows().every(function() {
                const data = this.data();
                let show = true;
                
                // Building filter
                if (buildingFilter && !data[2].includes(buildingFilter)) {
                    show = false;
                }
                
                // Floor filter
                if (floorFilter && !data[3].includes(floorFilter)) {
                    show = false;
                }
                
                // Status filter
                if (statusFilter && !data[7].toLowerCase().includes(statusFilter.toLowerCase())) {
                    show = false;
                }
                
                // Amenities search - search in the original data
                if (amenitiesSearch) {
                    const row = this.node();
                    const amenitiesBtn = $(row).find('[onclick*="showAmenities"]');
                    let amenitiesText = '';
                    if (amenitiesBtn.length > 0) {
                        const onclick = amenitiesBtn.attr('onclick');
                        const match = onclick.match(/showAmenities\([^,]+,\s*'([^']+)'\)/);
                        if (match) {
                            amenitiesText = match[1].toLowerCase();
                        }
                    }
                    if (!amenitiesText.includes(amenitiesSearch)) {
                        show = false;
                    }
                }
                
                if (show) {
                    this.nodes().to$().show();
                } else {
                    this.nodes().to$().hide();
                }
            });
            
            hallsTable.draw(false);
        }
        
        function showAmenities(hallName, amenitiesString) {
            $('#amenitiesModalTitle').text(hallName + ' - Amenities');
            
            const amenitiesList = $('#amenitiesList');
            amenitiesList.empty();
            
            if (amenitiesString && amenitiesString.trim() !== '') {
                const amenities = amenitiesString.split(',').map(item => item.trim());
                
                amenities.forEach(function(amenity) {
                    if (amenity) {
                        amenitiesList.append('<span class="amenity-tag">' + amenity + '</span>');
                    }
                });
            } else {
                amenitiesList.append('<p class="text-muted">No amenities listed</p>');
            }
            
            $('#amenitiesModal').modal('show');
        }

        function openAddHallModal() {
            $('#hallModalTitle').text('Add Hall');
            $('#hallForm')[0].reset();
            $('#hall_id').val('');
            $('#building_id').val('');
            $('#floor_id').html('<option value="">Select Building First</option>');
            $('#action').val('add_hall');
            $('#statusGroup').hide();
            $('#current_image_preview').hide();
            $('#hallModal').modal('show');
        }

        function editHall(hall) {
            $('#hallModalTitle').text('Edit Hall');
            $('#hall_id').val(hall.id);
            $('#hall_name').val(hall.hall_name);
            $('#capacity').val(hall.capacity);
            $('#location').val(hall.location);
            $('#hourly_rate').val(hall.hourly_rate);
            $('#daily_rate').val(hall.daily_rate);
            $('#amenities').val(hall.amenities);
            $('#description').val(hall.description);
            $('#status').val(hall.status);
            $('#action').val('update_hall');
            $('#statusGroup').show();
            
            // Show current image if exists
            if (hall.cover_photo) {
                $('#current_image').attr('src', '../' + hall.cover_photo);
                $('#current_image_preview').show();
            } else {
                $('#current_image_preview').hide();
            }
            
            // Set building and floor
            if (hall.floor_id) {
                const floor = floorsData.find(f => f.id == hall.floor_id);
                if (floor) {
                    $('#building_id').val(floor.building_id);
                    // Trigger building change to populate floors
                    $('#building_id').trigger('change');
                    // Set floor after a short delay to ensure floors are populated
                    setTimeout(function() {
                        $('#floor_id').val(hall.floor_id);
                    }, 100);
                }
            } else {
                $('#building_id').val('');
                $('#floor_id').html('<option value="">Select Building First</option>');
            }
            
            $('#hallModal').modal('show');
        }

        function deleteHall(hallId) {
            if (confirm('Are you sure you want to delete this hall? This action cannot be undone.')) {
                $.post('hall-management.php', {
                    action: 'delete_hall',
                    hall_id: hallId
                }, function(response) {
                    if (response.success) {
                        alert(response.message);
                        location.reload();
                    } else {
                        alert(response.message);
                    }
                }, 'json');
            }
        }

        $('#hallForm').submit(function(e) {
            e.preventDefault();
            
            // Validate and clean up decimal values
            var hourlyRate = $('#hourly_rate').val().trim();
            var dailyRate = $('#daily_rate').val().trim();
            
            if (hourlyRate === '' || isNaN(hourlyRate)) {
                $('#hourly_rate').val('0');
            }
            if (dailyRate === '' || isNaN(dailyRate)) {
                $('#daily_rate').val('0');
            }
            
            // Create FormData object to handle file upload
            var formData = new FormData(this);
            
            $.ajax({
                url: 'hall-management.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        location.reload();
                    } else {
                        alert(response.message);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Error submitting form: ' + error);
                }
            });
        });
    </script>
