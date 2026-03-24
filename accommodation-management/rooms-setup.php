<?php
include '../includes/initial.php';

// Check permission to manage rooms
if (!checkUserPermission('accommodation.manage_rooms')) {
    include '../403.php';
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Initialize variables
$buildings = [];
$categories = [];
$rooms = [];

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Check permission for room management actions
        if (!checkUserPermission('accommodation.manage_rooms')) {
            $_SESSION['error_message'] = 'You do not have permission to manage rooms.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add_room':
                $stmt = $pdo->prepare("
                    INSERT INTO accommodation_rooms 
                    (room_number, category_id, building_id, floor_id, capacity, status, created_at)
                    VALUES (?, ?, ?, ?, ?, 'available', NOW())
                ");
                $stmt->execute([
                    $_POST['room_number'],
                    $_POST['category_id'],
                    $_POST['building_id'],
                    $_POST['floor_id'],
                    $_POST['capacity']
                ]);
                $_SESSION['success_message'] = 'Room added successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
                
            case 'update_room':
                $stmt = $pdo->prepare("
                    UPDATE accommodation_rooms 
                    SET room_number = ?, category_id = ?, building_id = ?, floor_id = ?, capacity = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $_POST['room_number'],
                    $_POST['category_id'],
                    $_POST['building_id'],
                    $_POST['floor_id'],
                    $_POST['capacity'],
                    $_POST['status'],
                    $_POST['room_id']
                ]);
                $_SESSION['success_message'] = 'Room updated successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
                
            case 'delete_room':
                $stmt = $pdo->prepare("UPDATE accommodation_rooms SET is_active = 0 WHERE id = ?");
                $stmt->execute([$_POST['room_id']]);
                $_SESSION['success_message'] = 'Room deleted successfully!';
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
        }
    }
    
    // Fetch data
    $buildings = $pdo->query("SELECT id, name FROM buildings ORDER BY name")->fetchAll();
    $categories = $pdo->query("SELECT id, name, capacity_range FROM accommodation_categories WHERE status = 'active' ORDER BY name")->fetchAll();
    
    // Fetch rooms with related data
    $rooms = $pdo->query("
        SELECT r.*, 
               c.name as category_name,
               b.name as building_name,
               f.floor_name
        FROM accommodation_rooms r
        LEFT JOIN accommodation_categories c ON r.category_id = c.id
        LEFT JOIN buildings b ON r.building_id = b.id
        LEFT JOIN floors f ON r.floor_id = f.id
        WHERE r.is_active = 1
        ORDER BY b.name, f.floor_number, r.room_number
    ")->fetchAll();
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
}

// Set page title
$pageTitle = "Rooms Setup";
?>
<style>
    <!-- Select2 CSS -->
    @import url('<?php echo asset('css/select2.min.css'); ?>');
    @import url('<?php echo asset('css/select2-bootstrap-5-theme.min.css'); ?>');
</style>

                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Rooms Setup</h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="<?php echo url('admin/dashboard.php'); ?>"><i class="icon-home"></i></a>
                            </li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">Accommodation Management</li>
                            <li class="separator"><i class="icon-arrow-right"></i></li>
                            <li class="nav-item">Rooms Setup</li>
                        </ul>
                    </div>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title mb-0"><i class="fas fa-door-open me-2"></i>Rooms</h4>
                                        <?php if (checkUserPermission('accommodation.manage_rooms')): ?>
                                        <button class="btn btn-primary btn-round ms-auto" data-bs-toggle="modal" data-bs-target="#addRoomModal">
                                            <i class="fa fa-plus me-2"></i>Add Room
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <!-- Filters Section -->
                                    <div class="card mb-3">
                                        <div class="card-header">
                                            <h5 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Search & Filter</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <label class="form-label">Filter by Building</label>
                                                    <select id="filterBuilding" class="form-select filter-select2">
                                                        <option value="">All Buildings</option>
                                                        <?php foreach ($buildings as $building): ?>
                                                            <option value="<?= htmlspecialchars($building['name']) ?>"><?= htmlspecialchars($building['name']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Filter by Floor</label>
                                                    <select id="filterFloor" class="form-select filter-select2">
                                                        <option value="">All Floors</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Filter by Category</label>
                                                    <select id="filterCategory" class="form-select filter-select2">
                                                        <option value="">All Categories</option>
                                                        <?php foreach ($categories as $cat): ?>
                                                            <option value="<?= htmlspecialchars($cat['name']) ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Filter by Status</label>
                                                    <select id="filterStatus" class="form-select filter-select2">
                                                        <option value="">All Status</option>
                                                        <option value="Available">Available</option>
                                                        <option value="Occupied">Occupied</option>
                                                        <option value="Maintenance">Maintenance</option>
                                                        <option value="Reserved">Reserved</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row mt-3">
                                                <div class="col-12">
                                                    <button type="button" id="clearFilters" class="btn btn-outline-secondary">
                                                        <i class="fas fa-eraser me-1"></i>Clear All Filters
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="table-responsive">
                                        <table id="roomsTable" class="display table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Room Number</th>
                                                    <th>Category</th>
                                                    <th>Building</th>
                                                    <th>Floor</th>
                                                    <th>Capacity</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($rooms as $room): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($room['room_number']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($room['category_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($room['building_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($room['floor_name']); ?></td>
                                                    <td><span class="badge bg-info"><?php echo $room['capacity']; ?> person(s)</span></td>
                                                    <td>
                                                        <?php
                                                        $status_badges = [
                                                            'available' => 'success',
                                                            'occupied' => 'warning',
                                                            'maintenance' => 'danger',
                                                            'reserved' => 'info'
                                                        ];
                                                        $badge_class = $status_badges[$room['status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?php echo $badge_class; ?>">
                                                            <?php echo ucfirst($room['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if (checkUserPermission('accommodation.manage_rooms')): ?>
                                                        <button class="btn btn-sm btn-primary" 
                                                                onclick='editRoom(<?php echo json_encode($room); ?>)'
                                                                data-bs-toggle="modal" data-bs-target="#editRoomModal">
                                                            <i class="fa fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" 
                                                                onclick="deleteRoom(<?php echo $room['id']; ?>, '<?php echo htmlspecialchars($room['room_number']); ?>')">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                        <?php endif; ?>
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

    <!-- Add Room Modal -->
    <div class="modal fade" id="addRoomModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-door-open me-2"></i>Add Room</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_room">
                        
                        <div class="mb-3">
                            <label class="form-label">Room Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="room_number" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" id="add_category_id" class="form-select select2" required onchange="loadCategoryCapacity('add')">
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" data-capacity="<?= $cat['capacity_range'] ?? '' ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Building <span class="text-danger">*</span></label>
                            <select name="building_id" id="add_building" class="form-select select2" required>
                                <option value="">-- Select Building --</option>
                                <?php foreach ($buildings as $building): ?>
                                    <option value="<?= $building['id'] ?>"><?= htmlspecialchars($building['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Floor <span class="text-danger">*</span></label>
                            <select name="floor_id" id="add_floor" class="form-select select2" required>
                                <option value="">-- Select Floor --</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Capacity <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="capacity" id="add_capacity" min="1" required>
                            <small class="text-muted">Auto-filled from category, can be modified</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Room</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Room Modal -->
    <div class="modal fade" id="editRoomModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Room</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_room">
                        <input type="hidden" name="room_id" id="edit_room_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Room Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="room_number" id="edit_room_number" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" id="edit_category" class="form-select select2" required onchange="loadCategoryCapacity('edit')">
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" data-capacity="<?= $cat['capacity_range'] ?? '' ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Building <span class="text-danger">*</span></label>
                            <select name="building_id" id="edit_building" class="form-select select2" required>
                                <option value="">-- Select Building --</option>
                                <?php foreach ($buildings as $building): ?>
                                    <option value="<?= $building['id'] ?>"><?= htmlspecialchars($building['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Floor <span class="text-danger">*</span></label>
                            <select name="floor_id" id="edit_floor" class="form-select select2" required>
                                <option value="">-- Select Floor --</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Capacity <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="capacity" id="edit_capacity" min="1" required>
                            <small class="text-muted">Auto-filled from category, can be modified</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="available">Available</option>
                                <option value="occupied">Occupied</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="reserved">Reserved</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Room</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Form -->
    <form id="deleteRoomForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_room">
        <input type="hidden" name="room_id" id="delete_room_id">
    </form>

    <!-- Page-specific JavaScript (runs after jQuery is loaded via footer.php) -->
    <script>
    // Wait for jQuery to be loaded (footer.php handles core scripts)
    document.addEventListener('DOMContentLoaded', function() {
        // Check if jQuery is loaded, if not wait a bit
        var checkJQuery = setInterval(function() {
            if (typeof jQuery !== 'undefined') {
                clearInterval(checkJQuery);
                initRoomsSetup();
            }
        }, 50);
    });
    
    function initRoomsSetup() {
        var $ = jQuery;
        // Initialize DataTable
        var roomsTable = $('#roomsTable').DataTable({
            pageLength: 10,
            order: [[2, 'asc'], [3, 'asc'], [0, 'asc']],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search rooms..."
            }
        });
        
        // Initialize Select2 for filters
        setTimeout(function() {
            $('#filterBuilding').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
            
            $('#filterFloor').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
            
            $('#filterCategory').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
            
            $('#filterStatus').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
        }, 100);
        
        // Building filter change - load floors for that building
        $('#filterBuilding').on('change', function() {
            var buildingName = $(this).val();
            
            if (buildingName) {
                // Find building ID by name
                var buildingId = null;
                <?php foreach ($buildings as $building): ?>
                if ('<?= htmlspecialchars($building['name']) ?>' === buildingName) {
                    buildingId = <?= $building['id'] ?>;
                }
                <?php endforeach; ?>
                
                if (buildingId) {
                    // Load floors for this building
                    $.ajax({
                        url: '../admin/floors/get_building_floors.php',
                        method: 'GET',
                        data: { building_id: buildingId },
                        dataType: 'json',
                        success: function(response) {
                            var floorFilter = $('#filterFloor');
                            floorFilter.html('<option value="">All Floors</option>');
                            if (response.success && response.floors) {
                                response.floors.forEach(function(floor) {
                                    floorFilter.append('<option value="' + floor.floor_name + '">' + floor.floor_name + '</option>');
                                });
                            }
                            // Reinitialize Select2 for floor filter
                            floorFilter.select2('destroy').select2({
                                theme: 'bootstrap-5',
                                width: '100%'
                            });
                        }
                    });
                }
            } else {
                $('#filterFloor').html('<option value="">All Floors</option>').select2('destroy').select2({
                    theme: 'bootstrap-5',
                    width: '100%'
                });
            }
            
            roomsTable.draw();
        });
        
        // Floor filter
        $('#filterFloor').on('change', function() {
            roomsTable.draw();
        });
        
        // Category filter
        $('#filterCategory').on('change', function() {
            roomsTable.draw();
        });
        
        // Status filter
        $('#filterStatus').on('change', function() {
            roomsTable.draw();
        });
        
        // Clear filters button
        $('#clearFilters').on('click', function() {
            $('#filterBuilding').val('').trigger('change');
            $('#filterFloor').val('').trigger('change'); 
            $('#filterCategory').val('').trigger('change');
            $('#filterStatus').val('').trigger('change');
            roomsTable.draw();
        });
        
        // Custom filtering function
        $.fn.dataTable.ext.search.push(
            function(settings, data, dataIndex) {
                if (settings.nTable.id !== 'roomsTable') {
                    return true;
                }
                
                var filterBuilding = $('#filterBuilding').val();
                var filterFloor = $('#filterFloor').val();
                var filterCategory = $('#filterCategory').val();
                var filterStatus = $('#filterStatus').val();
                
                var building = data[2] || ''; // Building column
                var floor = data[3] || ''; // Floor column
                var category = data[1] || ''; // Category column
                var status = data[5] || ''; // Status column
                
                // Remove HTML tags for comparison
                building = building.replace(/<[^>]*>/g, '').trim();
                floor = floor.replace(/<[^>]*>/g, '').trim();
                category = category.replace(/<[^>]*>/g, '').trim();
                status = status.replace(/<[^>]*>/g, '').trim();
                
                if (filterBuilding && building !== filterBuilding) {
                    return false;
                }
                
                if (filterFloor && floor !== filterFloor) {
                    return false;
                }
                
                if (filterCategory && category !== filterCategory) {
                    return false;
                }
                
                if (filterStatus && status !== filterStatus) {
                    return false;
                }
                
                return true;
            }
        );
        
        // Initialize Select2 in modals - must destroy first then reinitialize with dropdownParent
        $('#addRoomModal, #editRoomModal').on('shown.bs.modal', function() {
            var modal = $(this);
            modal.find('.select2').each(function() {
                var $el = $(this);
                // Destroy existing Select2 instance if any
                if ($el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
                // Reinitialize with dropdownParent set to modal for proper search functionality
                $el.select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    dropdownParent: modal.find('.modal-content')
                });
            });
        });
        
        // Clean up Select2 when modal closes
        $('#addRoomModal, #editRoomModal').on('hidden.bs.modal', function() {
            $(this).find('.select2').each(function() {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2('destroy');
                }
            });
        });
        
        // Load floors when building changes - Add Modal (use select2:select for Select2 elements)
        $(document).on('change', '#add_building', function() {
            loadFloors($(this).val(), '#add_floor', '#addRoomModal');
        });
        
        // Load floors when building changes - Edit Modal
        $(document).on('change', '#edit_building', function() {
            loadFloors($(this).val(), '#edit_floor', '#editRoomModal');
        });
    } // End initRoomsSetup()
    
    function loadFloors(buildingId, targetSelect, modalId) {
        var $ = jQuery;
        var $target = $(targetSelect);
        var $modal = $(modalId);
        
        // Destroy Select2 on target before modifying
        if ($target.hasClass('select2-hidden-accessible')) {
            $target.select2('destroy');
        }
        
        if (!buildingId) {
            $target.html('<option value="">-- Select Floor --</option>');
            // Reinitialize Select2
            $target.select2({
                theme: 'bootstrap-5',
                width: '100%',
                dropdownParent: $modal.find('.modal-content')
            });
            return;
        }
        
        // Show loading state
        $target.html('<option value="">Loading floors...</option>');
        
        $.ajax({
            url: '../admin/floors/get_building_floors.php',
            method: 'GET',
            data: { building_id: buildingId },
            dataType: 'json',
            success: function(response) {
                var options = '<option value="">-- Select Floor --</option>';
                if (response.success && response.floors && response.floors.length > 0) {
                    response.floors.forEach(function(floor) {
                        options += '<option value="' + floor.id + '">' + floor.floor_name + '</option>';
                    });
                } else {
                    options = '<option value="">No floors found for this building</option>';
                }
                $target.html(options);
                
                // Reinitialize Select2 after updating options
                $target.select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    dropdownParent: $modal.find('.modal-content')
                });
            },
            error: function() {
                $target.html('<option value="">Error loading floors</option>');
                $target.select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    dropdownParent: $modal.find('.modal-content')
                });
            }
        });
    }
    
    function loadCategoryCapacity(formType) {
        var $ = jQuery;
        // Handle different ID naming between add and edit forms
        var categorySelect = formType === 'add' ? $('#add_category_id') : $('#edit_category');
        var selectedOption = categorySelect.find('option:selected');
        var capacity = selectedOption.data('capacity');
        
        if (capacity) {
            $('#' + formType + '_capacity').val(capacity);
        }
    }
    
    function editRoom(room) {
        var $ = jQuery;
        $('#edit_room_id').val(room.id);
        $('#edit_room_number').val(room.room_number);
        $('#edit_capacity').val(room.capacity);
        $('#edit_status').val(room.status);
        
        // Set category (use val and trigger for Select2)
        $('#edit_category').val(room.category_id);
        if ($('#edit_category').hasClass('select2-hidden-accessible')) {
            $('#edit_category').trigger('change.select2');
        }
        
        // Set building and load floors
        $('#edit_building').val(room.building_id);
        if ($('#edit_building').hasClass('select2-hidden-accessible')) {
            $('#edit_building').trigger('change.select2');
        }
        
        // Load floors and set selected floor after AJAX completes
        if (room.building_id) {
            var $target = $('#edit_floor');
            var $modal = $('#editRoomModal');
            
            // Destroy Select2 on target before modifying
            if ($target.hasClass('select2-hidden-accessible')) {
                $target.select2('destroy');
            }
            
            $.ajax({
                url: '../admin/floors/get_building_floors.php',
                method: 'GET',
                data: { building_id: room.building_id },
                dataType: 'json',
                success: function(response) {
                    var options = '<option value="">-- Select Floor --</option>';
                    if (response.success && response.floors && response.floors.length > 0) {
                        response.floors.forEach(function(floor) {
                            var selected = (floor.id == room.floor_id) ? ' selected' : '';
                            options += '<option value="' + floor.id + '"' + selected + '>' + floor.floor_name + '</option>';
                        });
                    }
                    $target.html(options);
                    
                    // Reinitialize Select2
                    $target.select2({
                        theme: 'bootstrap-5',
                        width: '100%',
                        dropdownParent: $modal.find('.modal-content')
                    });
                }
            });
        }
    }
    
    function deleteRoom(roomId, roomNumber) {
        var $ = jQuery;
        if (confirm('Are you sure you want to delete room "' + roomNumber + '"?')) {
            $('#delete_room_id').val(roomId);
            $('#deleteRoomForm').submit();
        }
    }
    </script>

