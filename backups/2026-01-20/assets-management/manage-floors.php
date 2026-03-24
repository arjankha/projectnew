<?php
// assets-management/manage-floors.php
include '../includes/initial.php';

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        $pdo = getDatabaseConnection();
        
        if ($action === 'add_floor') {
            $floor_name = trim($_POST['floor_name'] ?? '');
            $floor_number = $_POST['floor_number'] ?? '';
            $building = trim($_POST['building'] ?? '');
            $description = trim($_POST['description'] ?? '');
            
            if (empty($floor_name)) {
                throw new Exception('Floor name is required');
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO floors (floor_name, floor_number, building, description, is_active, created_at)
                VALUES (?, ?, ?, ?, 1, NOW())
            ");
            $stmt->execute([$floor_name, $floor_number, $building, $description]);
            
            $success_message = 'Floor added successfully!';
            
        } elseif ($action === 'add_rack') {
            $rack_name = trim($_POST['rack_name'] ?? '');
            $floor_id = $_POST['floor_id'] ?? '';
            $rack_location = trim($_POST['rack_location'] ?? '');
            $rack_capacity = $_POST['rack_capacity'] ?? 42;
            $description = trim($_POST['description'] ?? '');
            
            if (empty($rack_name) || empty($floor_id)) {
                throw new Exception('Rack name and floor are required');
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO network_racks (rack_name, floor_id, rack_location, rack_capacity, description, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, 1, NOW())
            ");
            $stmt->execute([$rack_name, $floor_id, $rack_location, $rack_capacity, $description]);
            
            $success_message = 'Network rack added successfully!';
            
        } elseif ($action === 'assign_core_switch') {
            $rack_id = $_POST['rack_id'] ?? '';
            $core_switch_id = $_POST['core_switch_id'] ?? '';
            
            if (empty($rack_id) || empty($core_switch_id)) {
                throw new Exception('Rack and core switch are required');
            }
            
            $stmt = $pdo->prepare("UPDATE network_racks SET core_switch_id = ? WHERE id = ?");
            $stmt->execute([$core_switch_id, $rack_id]);
            
            $success_message = 'Core switch assigned successfully!';
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Load data
try {
    $pdo = getDatabaseConnection();
    
    // Get floors
    $floors_stmt = $pdo->prepare("
        SELECT f.*, COUNT(nr.id) as rack_count
        FROM floors f
        LEFT JOIN network_racks nr ON f.id = nr.floor_id AND nr.is_active = 1
        WHERE f.is_active = 1
        GROUP BY f.id
        ORDER BY f.floor_number, f.floor_name
    ");
    $floors_stmt->execute();
    $floors = $floors_stmt->fetchAll();
    
    // Get racks with floor and core switch info
    $racks_stmt = $pdo->prepare("
        SELECT 
            nr.*,
            f.floor_name,
            f.building,
            a.name as core_switch_name,
            a.ip_address as core_switch_ip
        FROM network_racks nr
        LEFT JOIN floors f ON nr.floor_id = f.id
        LEFT JOIN assets a ON nr.core_switch_id = a.id
        WHERE nr.is_active = 1
        ORDER BY f.floor_number, f.floor_name, nr.rack_name
    ");
    $racks_stmt->execute();
    $racks = $racks_stmt->fetchAll();
    
    // Get available core switches (Network Switch type assets)
    $switches_stmt = $pdo->prepare("
        SELECT a.id, a.name, a.asset_tag, a.ip_address
        FROM assets a
        JOIN asset_types at ON a.type_id = at.id
        WHERE at.name = 'Network Switch' 
        AND a.status = 'Active' 
        AND a.deleted_at IS NULL
        ORDER BY a.name
    ");
    $switches_stmt->execute();
    $core_switches = $switches_stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error loading data: " . $e->getMessage();
    $floors = [];
    $racks = [];
    $core_switches = [];
}
?>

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
        .rack-item {
            background: #e3f2fd;
            border-radius: 6px;
            padding: 0.75rem;
            margin: 0.5rem 0;
            border-left: 3px solid #2196f3;
        }
        .core-switch-badge {
            background: #28a745;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
        }
        .no-switch-badge {
            background: #ffc107;
            color: #212529;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
        }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-building me-2 text-primary"></i>Manage Floors & Network Racks
                            </h3>
                            <h6 class="op-7 mb-2">Configure building floors and network infrastructure</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="index.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to Assets
                            </a>
                            <a href="it-dashboard/rack-status.php" class="btn btn-info btn-round">
                                <i class="fas fa-network-wired me-2"></i>IT Dashboard
                            </a>
                        </div>
                    </div>

                    <!-- Success/Error Messages -->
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

                    <div class="row">
                        <!-- Add Floor Form -->
                        <div class="col-md-6 mb-4">
                            <div class="card management-card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Add Floor</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="add_floor">
                                        <div class="mb-3">
                                            <label class="form-label">Floor Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="floor_name" required
                                                   placeholder="e.g., Ground Floor, First Floor">
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Floor Number</label>
                                                <input type="number" class="form-control" name="floor_number"
                                                       placeholder="0, 1, 2, etc.">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Building</label>
                                                <input type="text" class="form-control" name="building"
                                                       placeholder="Main Building, Block A">
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Description</label>
                                            <textarea class="form-control" name="description" rows="2"
                                                      placeholder="Optional description"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i>Add Floor
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Add Rack Form -->
                        <div class="col-md-6 mb-4">
                            <div class="card management-card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-server me-2"></i>Add Network Rack</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="add_rack">
                                        <div class="mb-3">
                                            <label class="form-label">Rack Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="rack_name" required
                                                   placeholder="e.g., Rack-A1, Network-Rack-01">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Floor <span class="text-danger">*</span></label>
                                            <select class="form-select" name="floor_id" required>
                                                <option value="">Select Floor</option>
                                                <?php foreach ($floors as $floor): ?>
                                                <option value="<?php echo $floor['id']; ?>">
                                                    <?php echo htmlspecialchars($floor['floor_name']); ?>
                                                    <?php if ($floor['building']): ?>
                                                    - <?php echo htmlspecialchars($floor['building']); ?>
                                                    <?php endif; ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-8 mb-3">
                                                <label class="form-label">Location</label>
                                                <input type="text" class="form-control" name="rack_location"
                                                       placeholder="e.g., Server Room, Telecom Closet">
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label">Capacity (U)</label>
                                                <input type="number" class="form-control" name="rack_capacity" value="42"
                                                       min="1" max="48">
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Description</label>
                                            <textarea class="form-control" name="description" rows="2"
                                                      placeholder="Optional description"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-plus me-2"></i>Add Rack
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Floors and Racks List -->
                    <div class="card management-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Floors & Network Racks</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($floors)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No floors configured yet. Add your first floor above.</p>
                            </div>
                            <?php else: ?>
                            <?php foreach ($floors as $floor): ?>
                            <div class="floor-item">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="mb-0">
                                        <i class="fas fa-building me-2"></i>
                                        <?php echo htmlspecialchars($floor['floor_name']); ?>
                                        <?php if ($floor['building']): ?>
                                        <small class="text-muted">- <?php echo htmlspecialchars($floor['building']); ?></small>
                                        <?php endif; ?>
                                    </h6>
                                    <span class="badge bg-primary"><?php echo $floor['rack_count']; ?> Racks</span>
                                </div>
                                
                                <!-- Racks for this floor -->
                                <?php 
                                $floor_racks = array_filter($racks, function($rack) use ($floor) {
                                    return $rack['floor_id'] == $floor['id'];
                                });
                                ?>
                                
                                <?php if (empty($floor_racks)): ?>
                                <div class="rack-item">
                                    <p class="text-muted mb-0"><em>No network racks on this floor</em></p>
                                </div>
                                <?php else: ?>
                                <?php foreach ($floor_racks as $rack): ?>
                                <div class="rack-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo htmlspecialchars($rack['rack_name']); ?></strong>
                                            <?php if ($rack['rack_location']): ?>
                                            <small class="text-muted"> - <?php echo htmlspecialchars($rack['rack_location']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($rack['core_switch_id']): ?>
                                            <span class="core-switch-badge">
                                                <i class="fas fa-network-wired me-1"></i>
                                                <?php echo htmlspecialchars($rack['core_switch_name']); ?>
                                            </span>
                                            <?php else: ?>
                                            <span class="no-switch-badge">
                                                <i class="fas fa-exclamation-triangle me-1"></i>No Core Switch
                                            </span>
                                            <?php endif; ?>
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="assignCoreSwitch(<?php echo $rack['id']; ?>, '<?php echo htmlspecialchars($rack['rack_name']); ?>')">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Assign Core Switch Modal -->
                    <div class="modal fade" id="assignSwitchModal" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" id="assignSwitchForm">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Assign Core Switch</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="action" value="assign_core_switch">
                                        <input type="hidden" name="rack_id" id="modalRackId">
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Network Rack</label>
                                            <input type="text" class="form-control" id="modalRackName" readonly>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Core Switch <span class="text-danger">*</span></label>
                                            <select class="form-select" name="core_switch_id" required>
                                                <option value="">Select Core Switch</option>
                                                <?php foreach ($core_switches as $switch): ?>
                                                <option value="<?php echo $switch['id']; ?>">
                                                    <?php echo htmlspecialchars($switch['name']); ?>
                                                    (<?php echo htmlspecialchars($switch['asset_tag']); ?>)
                                                    <?php if ($switch['ip_address']): ?>
                                                    - <?php echo htmlspecialchars($switch['ip_address']); ?>
                                                    <?php endif; ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="form-text">
                                                The core switch determines the online/offline status of the entire rack
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Assign Switch</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

<script>
    function assignCoreSwitch(rackId, rackName) {
        document.getElementById('modalRackId').value = rackId;
        document.getElementById('modalRackName').value = rackName;
        
        var modal = new bootstrap.Modal(document.getElementById('assignSwitchModal'));
        modal.show();
    }
</script>