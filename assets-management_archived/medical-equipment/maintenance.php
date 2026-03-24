<?php
include '../../includes/initial.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        if (isset($_POST['action']) && $_POST['action'] === 'add_maintenance_cost') {
            // Debug: Log the POST data
            error_log("POST Data: " . print_r($_POST, true));
            
            // Validate required fields
            if (empty($_POST['type'])) {
                throw new Exception('Maintenance type is required');
            }
            if (empty($_POST['cost_by'])) {
                throw new Exception('Cost by is required');
            }
            if (empty($_POST['start_date'])) {
                throw new Exception('Start date is required');
            }
            if (empty($_POST['end_date'])) {
                throw new Exception('End date is required');
            }
            if (empty($_POST['total_cost'])) {
                throw new Exception('Total cost is required');
            }
            if (empty($_POST['equipment_ids']) || !is_array($_POST['equipment_ids'])) {
                throw new Exception('At least one equipment must be selected');
            }
            
            // Check if third party requires company selection
            if ($_POST['cost_by'] === 'Third Party' && empty($_POST['company_id'])) {
                throw new Exception('Company selection is required for third party maintenance');
            }
            
            // Start transaction
            $pdo->beginTransaction();
            
            
            // Set company_id based on cost_by
            $company_id = null;
            if ($_POST['cost_by'] === 'Third Party' && !empty($_POST['company_id'])) {
                $company_id = intval($_POST['company_id']);
            }
            
            // Insert maintenance cost record
            $stmt = $pdo->prepare("
                INSERT INTO maintenance_costs (company_id, type, cost_by, start_date, end_date, total_cost, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $company_id,
                $_POST['type'],
                $_POST['cost_by'],
                $_POST['start_date'],
                $_POST['end_date'],
                floatval($_POST['total_cost']),
                $_POST['notes'] ?? ''
            ]);
            
            if (!$result) {
                throw new Exception('Failed to insert maintenance cost record');
            }
            
            $maintenance_cost_id = $pdo->lastInsertId();
            
            if (!$maintenance_cost_id) {
                throw new Exception('Failed to get maintenance cost ID');
            }
            
            // Insert equipment assignments
            $stmt = $pdo->prepare("INSERT INTO maintenance_cost_equipments (maintenance_cost_id, equipment_id) VALUES (?, ?)");
            foreach ($_POST['equipment_ids'] as $equipment_id) {
                if (!empty($equipment_id)) {
                    $equipment_result = $stmt->execute([$maintenance_cost_id, intval($equipment_id)]);
                    if (!$equipment_result) {
                        throw new Exception('Failed to assign equipment to maintenance cost');
                    }
                }
            }
            
            $pdo->commit();
            $_SESSION['success_message'] = "Maintenance cost record created successfully! ID: " . $maintenance_cost_id;
            
            // Redirect to prevent form resubmission
            header('Location: maintenance.php?tab=view');
            exit;
        }
        
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        error_log("Maintenance Cost Error: " . $e->getMessage());
        header('Location: maintenance.php?tab=add');
        exit;
    }
}

// Get filter parameters
$filter_type = $_GET['filter_type'] ?? '';
$filter_cost_by = $_GET['filter_cost_by'] ?? '';
$filter_company = $_GET['filter_company'] ?? '';
$filter_equipment = $_GET['filter_equipment'] ?? '';

// Fetch data
$maintenance_costs = [];
$companies = [];
$equipments = [];

try {
    $pdo = getDatabaseConnection();
    
    // Ensure tables exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS maintenance_costs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NULL,
            type ENUM('AMC', 'CMC') NOT NULL,
            cost_by ENUM('Own Company', 'Third Party') NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            total_cost DECIMAL(15,2) NOT NULL,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS maintenance_cost_equipments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            maintenance_cost_id INT NOT NULL,
            equipment_id INT NOT NULL,
            UNIQUE KEY unique_maintenance_equipment (maintenance_cost_id, equipment_id)
        )
    ");
    
    // Get companies
    try {
        $stmt = $pdo->query("SELECT id, name FROM companies WHERE deleted_at IS NULL ORDER BY name");
        $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e1) {
        try {
            $stmt = $pdo->query("SELECT id, name FROM companies ORDER BY name");
            $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e2) {
            // Create some default companies if none exist
            $companies = [
                ['id' => 1, 'name' => 'External Maintenance Co.'],
                ['id' => 2, 'name' => 'Equipment Services Ltd.'],
                ['id' => 3, 'name' => 'Medical Tech Solutions']
            ];
        }
    }
    
    // Get equipments
    try {
        $stmt = $pdo->query("
            SELECT e.id, e.name, e.unique_id, COALESCE(d.name, 'No Department') as department_name 
            FROM equipments e 
            LEFT JOIN departments d ON e.department = d.id 
            WHERE e.deleted_at IS NULL 
            ORDER BY e.name
        ");
        $equipments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e1) {
        try {
            $stmt = $pdo->query("
                SELECT e.id, e.name, e.unique_id, 'No Department' as department_name 
                FROM equipments e 
                ORDER BY e.name
            ");
            $equipments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e2) {
            $equipments = [];
        }
    }
    
    // Build the WHERE clause for filtering
    $where_conditions = [];
    $params = [];
    
    if (!empty($filter_type)) {
        $where_conditions[] = "mc.type = ?";
        $params[] = $filter_type;
    }
    
    if (!empty($filter_cost_by)) {
        $where_conditions[] = "mc.cost_by = ?";
        $params[] = $filter_cost_by;
    }
    
    if (!empty($filter_company)) {
        $where_conditions[] = "mc.company_id = ?";
        $params[] = $filter_company;
    }
    
    if (!empty($filter_equipment)) {
        $where_conditions[] = "EXISTS (SELECT 1 FROM maintenance_cost_equipments mce2 WHERE mce2.maintenance_cost_id = mc.id AND mce2.equipment_id = ?)";
        $params[] = $filter_equipment;
    }
    
    $where_clause = '';
    if (!empty($where_conditions)) {
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    }
    
    // Get maintenance costs with company names and filters
    try {
        $sql = "
            SELECT mc.*, 
                   CASE 
                       WHEN mc.cost_by = 'Own Company' THEN 'Our Hospital'
                       ELSE COALESCE(c.name, 'Unknown Company')
                   END as company_name,
                   COUNT(mce.equipment_id) as equipment_count,
                   GROUP_CONCAT(DISTINCT CONCAT(COALESCE(e.unique_id, ''), ' - ', COALESCE(e.name, '')) SEPARATOR ', ') as equipment_list
            FROM maintenance_costs mc
            LEFT JOIN companies c ON mc.company_id = c.id
            LEFT JOIN maintenance_cost_equipments mce ON mc.id = mce.maintenance_cost_id
            LEFT JOIN equipments e ON mce.equipment_id = e.id
            $where_clause
            GROUP BY mc.id
            ORDER BY mc.created_at DESC
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $maintenance_costs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $maintenance_costs = [];
        error_log("Error fetching maintenance costs: " . $e->getMessage());
    }
    
} catch (Exception $e) {
    $error_message = "Error loading data: " . $e->getMessage();
    error_log("Database error: " . $e->getMessage());
}

// Check for messages
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? $error_message ?? '';
if ($success_message) unset($_SESSION['success_message']);
if (isset($_SESSION['error_message'])) unset($_SESSION['error_message']);

// Determine active tab
$active_tab = $_GET['tab'] ?? 'view';

// Page title for initial.php
$page_title = 'Maintenance Management';

// Extra CSS for this page
$extra_css = '
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
';
?>

<style>
        .maintenance-section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }
        
        .radio-group {
            display: flex;
            gap: 2rem;
            margin-top: 0.5rem;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .radio-option input[type="radio"] {
            margin: 0;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .select2-container--default .select2-selection--single {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            height: 38px;
        }
        
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            min-height: 38px;
        }
        
        .maintenance-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .maintenance-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.12);
        }
        
        .type-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .type-amc { background: #e3f2fd; color: #1976d2; }
        .type-cmc { background: #f3e5f5; color: #7b1fa2; }
        
        .cost-by-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.75rem;
        }
        
        .cost-own { background: #e8f5e8; color: #2e7d32; }
        .cost-third { background: #fff3e0; color: #f57c00; }
        
        .company-badge {
            background: #e1f5fe;
            color: #0277bd;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .nav-tabs .nav-link {
            border-radius: 10px 10px 0 0;
            font-weight: 600;
        }
        
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: transparent;
        }
        
        .company-field {
            display: none;
        }
        
        .company-field.show {
            display: block;
        }
        
        .alert {
            border-radius: 8px;
            border: none;
        }
        
        .filter-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border: 1px solid #e9ecef;
        }
        
        .filter-section .form-control {
            font-size: 0.875rem;
        }
        
        .results-info {
            background: #e3f2fd;
            color: #1976d2;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
    </style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-2">
            <i class="fas fa-tools me-2 text-primary"></i>Maintenance Cost Management
        </h3>
        <p class="text-muted mb-0">Manage equipment maintenance costs, AMC and CMC contracts with companies</p>
    </div>
</div>

<!-- Success/Error Messages -->
<?php if (!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Navigation Tabs -->
                    <ul class="nav nav-tabs mb-4" id="maintenanceTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo $active_tab === 'add' ? 'active' : ''; ?>" id="add-cost-tab" data-bs-toggle="tab" data-bs-target="#add-cost" type="button" role="tab">
                                <i class="fas fa-plus me-2"></i>Add Maintenance Cost
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?php echo $active_tab === 'view' ? 'active' : ''; ?>" id="view-costs-tab" data-bs-toggle="tab" data-bs-target="#view-costs" type="button" role="tab">
                                <i class="fas fa-list me-2"></i>View Maintenance Costs
                            </button>
                        </li>
                    </ul>

                    <!-- Tab Content -->
                    <div class="tab-content" id="maintenanceTabContent">
                        <!-- View Maintenance Costs Tab -->
                        <div class="tab-pane fade <?php echo $active_tab === 'view' ? 'show active' : ''; ?>" id="view-costs" role="tabpanel">
                            <div class="maintenance-section">
                                <h4 class="mb-4">
                                    <i class="fas fa-list me-2"></i>Maintenance Cost Records
                                </h4>
                                
                                <!-- Filter Section -->
                                <div class="filter-section">
                                    <h6 class="mb-3">
                                        <i class="fas fa-filter me-2"></i>Filter Records
                                    </h6>
                                    <form method="GET" id="filterForm">
                                        <input type="hidden" name="tab" value="view">
                                        <div class="row">
                                            <div class="col-md-3 mb-3">
                                                <label for="filter_type" class="form-label">Type</label>
                                                <select class="form-select form-select-sm" id="filter_type" name="filter_type">
                                                    <option value="">All Types</option>
                                                    <option value="AMC" <?php echo $filter_type === 'AMC' ? 'selected' : ''; ?>>AMC</option>
                                                    <option value="CMC" <?php echo $filter_type === 'CMC' ? 'selected' : ''; ?>>CMC</option>
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-3 mb-3">
                                                <label for="filter_cost_by" class="form-label">Cost By</label>
                                                <select class="form-select form-select-sm" id="filter_cost_by" name="filter_cost_by">
                                                    <option value="">All</option>
                                                    <option value="Own Company" <?php echo $filter_cost_by === 'Own Company' ? 'selected' : ''; ?>>Own Company</option>
                                                    <option value="Third Party" <?php echo $filter_cost_by === 'Third Party' ? 'selected' : ''; ?>>Third Party</option>
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-3 mb-3">
                                                <label for="filter_company" class="form-label">Company</label>
                                                <select class="form-select form-select-sm" id="filter_company" name="filter_company">
                                                    <option value="">All Companies</option>
                                                    <?php foreach ($companies as $company): ?>
                                                    <option value="<?php echo $company['id']; ?>" <?php echo $filter_company == $company['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($company['name']); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-3 mb-3">
                                                <label for="filter_equipment" class="form-label">Equipment</label>
                                                <select class="form-select form-select-sm" id="filter_equipment" name="filter_equipment">
                                                    <option value="">All Equipment</option>
                                                    <?php foreach ($equipments as $equipment): ?>
                                                    <option value="<?php echo $equipment['id']; ?>" <?php echo $filter_equipment == $equipment['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($equipment['unique_id'] . ' - ' . $equipment['name']); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-12">
                                                <div class="btn-group">
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-search me-1"></i>Apply Filters
                                                    </button>
                                                    <a href="maintenance.php?tab=view" class="btn btn-outline-secondary btn-sm">
                                                        <i class="fas fa-times me-1"></i>Clear All
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                                
                                <!-- Results Info -->
                                <?php if (!empty($filter_type) || !empty($filter_cost_by) || !empty($filter_company) || !empty($filter_equipment)): ?>
                                <div class="results-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Showing <?php echo count($maintenance_costs); ?> filtered result(s)
                                    <?php if (!empty($filter_type)): ?> • Type: <?php echo $filter_type; ?><?php endif; ?>
                                    <?php if (!empty($filter_cost_by)): ?> • Cost By: <?php echo $filter_cost_by; ?><?php endif; ?>
                                    <?php if (!empty($filter_company)): ?> • Company: <?php 
                                        $selected_company = array_filter($companies, function($c) use ($filter_company) { return $c['id'] == $filter_company; });
                                        echo !empty($selected_company) ? reset($selected_company)['name'] : 'Unknown';
                                    ?><?php endif; ?>
                                    <?php if (!empty($filter_equipment)): ?> • Equipment: <?php 
                                        $selected_equipment = array_filter($equipments, function($e) use ($filter_equipment) { return $e['id'] == $filter_equipment; });
                                        echo !empty($selected_equipment) ? reset($selected_equipment)['unique_id'] . ' - ' . reset($selected_equipment)['name'] : 'Unknown';
                                    ?><?php endif; ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (empty($maintenance_costs)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-tools fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">
                                        <?php if (!empty($filter_type) || !empty($filter_cost_by) || !empty($filter_company) || !empty($filter_equipment)): ?>
                                            No Maintenance Costs Match Your Filters
                                        <?php else: ?>
                                            No Maintenance Costs Found
                                        <?php endif; ?>
                                    </h5>
                                    <p class="text-muted">
                                        <?php if (!empty($filter_type) || !empty($filter_cost_by) || !empty($filter_company) || !empty($filter_equipment)): ?>
                                            Try adjusting your filter criteria or clear all filters.
                                        <?php else: ?>
                                            Start by creating your first maintenance cost record.
                                        <?php endif; ?>
                                    </p>
                                    <div class="mt-3">
                                        <?php if (!empty($filter_type) || !empty($filter_cost_by) || !empty($filter_company) || !empty($filter_equipment)): ?>
                                        <a href="maintenance.php?tab=view" class="btn btn-outline-primary me-2">
                                            <i class="fas fa-times me-2"></i>Clear Filters
                                        </a>
                                        <?php endif; ?>
                                        <button class="btn btn-primary" onclick="$('#add-cost-tab').click()">
                                            <i class="fas fa-plus me-2"></i>Add Maintenance Cost
                                        </button>
                                    </div>
                                </div>
                                <?php else: ?>
                                
                                <div class="row">
                                    <?php foreach ($maintenance_costs as $cost): ?>
                                    <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="maintenance-card">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <span class="type-badge type-<?php echo strtolower($cost['type']); ?>">
                                                        <?php echo $cost['type']; ?>
                                                    </span>
                                                </div>
                                                <span class="cost-by-badge cost-<?php echo $cost['cost_by'] === 'Own Company' ? 'own' : 'third'; ?>">
                                                    <?php echo $cost['cost_by']; ?>
                                                </span>
                                            </div>

                                            <div class="mb-3">
                                                <span class="company-badge">
                                                    <i class="fas fa-building me-1"></i>
                                                    <?php echo htmlspecialchars($cost['company_name']); ?>
                                                </span>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <small class="text-muted">Equipment Count:</small>
                                                <span class="badge bg-info"><?php echo $cost['equipment_count']; ?> Equipment(s)</span>
                                            </div>

                                            <div class="mb-3">
                                                <small class="text-muted">Contract Duration:</small><br>
                                                <strong><?php echo date('M j, Y', strtotime($cost['start_date'])); ?></strong> to 
                                                <strong><?php echo date('M j, Y', strtotime($cost['end_date'])); ?></strong>
                                            </div>

                                            <div class="mb-3">
                                                <small class="text-muted">Total Cost:</small><br>
                                                <h4 class="text-success mb-0">₹<?php echo number_format($cost['total_cost'], 2); ?></h4>
                                            </div>

                                            <?php if ($cost['equipment_list']): ?>
                                            <div class="mb-3">
                                                <small class="text-muted">Equipment:</small><br>
                                                <small class="text-truncate d-block" title="<?php echo htmlspecialchars($cost['equipment_list']); ?>">
                                                    <?php echo htmlspecialchars(substr($cost['equipment_list'], 0, 100) . (strlen($cost['equipment_list']) > 100 ? '...' : '')); ?>
                                                </small>
                                            </div>
                                            <?php endif; ?>

                                            <div class="d-flex gap-2">
                                                <button onclick="viewDetails(<?php echo $cost['id']; ?>)" class="btn btn-info btn-sm">
                                                    <i class="fas fa-eye me-1"></i>View
                                                </button>
                                                <button onclick="editCost(<?php echo $cost['id']; ?>)" class="btn btn-warning btn-sm">
                                                    <i class="fas fa-edit me-1"></i>Edit
                                                </button>
                                                <button onclick="deleteCost(<?php echo $cost['id']; ?>)" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash me-1"></i>Delete
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Add Maintenance Cost Tab -->
                        <div class="tab-pane fade <?php echo $active_tab === 'add' ? 'show active' : ''; ?>" id="add-cost" role="tabpanel">
                            <div class="maintenance-section">
                                <h4 class="mb-4">
                                    <i class="fas fa-plus-circle me-2"></i>Create Maintenance Cost
                                </h4>
                                
                                <form method="POST" id="maintenanceCostForm">
                                    <input type="hidden" name="action" value="add_maintenance_cost">
                                    
                                    <div class="row">
                                        <!-- Maintenance Type -->
                                        <div class="col-md-6 mb-4">
                                            <label class="form-label">
                                                <i class="fas fa-cog me-2"></i>Type: <span class="text-danger">*</span>
                                            </label>
                                            <div class="radio-group">
                                                <div class="radio-option">
                                                    <input type="radio" id="type_amc" name="type" value="AMC" required>
                                                    <label for="type_amc">Annual Maintenance Cost (AMC)</label>
                                                </div>
                                                <div class="radio-option">
                                                    <input type="radio" id="type_cmc" name="type" value="CMC" required>
                                                    <label for="type_cmc">Comprehensive Maintenance Cost (CMC)</label>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cost By -->
                                        <div class="col-md-6 mb-4">
                                            <label class="form-label">
                                                <i class="fas fa-user-tie me-2"></i>Cost By: <span class="text-danger">*</span>
                                            </label>
                                            <div class="radio-group">
                                                <div class="radio-option">
                                                    <input type="radio" id="cost_own" name="cost_by" value="Own Company" required>
                                                    <label for="cost_own">Own Company</label>
                                                </div>
                                                <div class="radio-option">
                                                    <input type="radio" id="cost_third" name="cost_by" value="Third Party" required>
                                                    <label for="cost_third">Third Party</label>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Company Selection (Only for Third Party) -->
                                        <div class="col-md-12 mb-4 company-field" id="company-field">
                                            <label for="company_id" class="form-label">
                                                <i class="fas fa-building me-2"></i>Select Company <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-control" id="company_id" name="company_id">
                                                <option value="">Choose a company...</option>
                                                <?php foreach ($companies as $company): ?>
                                                <option value="<?php echo $company['id']; ?>">
                                                    <?php echo htmlspecialchars($company['name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="form-text text-muted">Select the third-party company providing maintenance service</small>
                                        </div>

                                        <!-- Equipment Selection -->
                                        <div class="col-md-12 mb-4">
                                            <label for="equipment_ids" class="form-label">
                                                <i class="fas fa-stethoscope me-2"></i>Select Equipments <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-control" id="equipment_ids" name="equipment_ids[]" multiple="multiple" required>
                                                <?php foreach ($equipments as $equipment): ?>
                                                <option value="<?php echo $equipment['id']; ?>">
                                                    <?php echo htmlspecialchars($equipment['unique_id'] . ' - ' . $equipment['name'] . ' (' . $equipment['department_name'] . ')'); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="form-text text-muted">
                                                Select multiple equipments for this maintenance contract
                                                <?php if (empty($equipments)): ?>
                                                <span class="text-danger">- No equipment found! Please add equipment first.</span>
                                                <?php endif; ?>
                                            </small>
                                        </div>

                                        <!-- Date Range -->
                                        <div class="col-md-6 mb-4">
                                            <label for="start_date" class="form-label">
                                                <i class="fas fa-calendar-alt me-2"></i>Start Date <span class="text-danger">*</span>
                                            </label>
                                            <input type="date" class="form-control" id="start_date" name="start_date" required>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label for="end_date" class="form-label">
                                                <i class="fas fa-calendar-check me-2"></i>End Date <span class="text-danger">*</span>
                                            </label>
                                            <input type="date" class="form-control" id="end_date" name="end_date" required>
                                        </div>

                                        <!-- Cost -->
                                        <div class="col-md-12 mb-4">
                                            <label for="total_cost" class="form-label">
                                                <i class="fas fa-dollar-sign me-2"></i>Enter Cost <span class="text-danger">*</span>
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text">₹</span>
                                                <input type="number" class="form-control" id="total_cost" name="total_cost" 
                                                       step="0.01" min="0" placeholder="0.00" required>
                                            </div>
                                        </div>

                                        <!-- Notes -->
                                        <div class="col-md-12 mb-4">
                                            <label for="notes" class="form-label">
                                                <i class="fas fa-sticky-note me-2"></i>Notes (Optional)
                                            </label>
                                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                                      placeholder="Additional notes about this maintenance contract..."></textarea>
                                        </div>

                                        <!-- Submit Button -->
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary" <?php echo (empty($companies) || empty($equipments)) ? 'disabled' : ''; ?>>
                                                <i class="fas fa-save me-2"></i>Create Maintenance Cost
                                            </button>
                                            <?php if (empty($companies) || empty($equipments)): ?>
                                            <small class="text-danger d-block mt-2">
                                                Please add companies and equipment before creating maintenance costs.
                                            </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        // Initialize Select2 for equipment selection in form
        $('#equipment_ids').select2({
            placeholder: 'Select equipments for maintenance',
            allowClear: true,
            width: '100%'
        });

        // Initialize Select2 for company selection in form (searchable)
        $('#company_id').select2({
            placeholder: 'Search and select a company...',
            allowClear: true,
            width: '100%'
        });

        // Initialize Select2 for filter dropdowns (searchable)
        $('#filter_company').select2({
            placeholder: 'Search companies...',
            allowClear: true,
            width: '100%'
        });

        $('#filter_equipment').select2({
            placeholder: 'Search equipment...',
            allowClear: true,
            width: '100%'
        });

        // Handle cost_by radio button changes
        $('input[name="cost_by"]').on('change', function() {
            const companyField = $('#company-field');
            const companySelect = $('#company_id');
            
            if ($(this).val() === 'Third Party') {
                companyField.addClass('show');
                companySelect.prop('required', true);
            } else {
                companyField.removeClass('show');
                companySelect.prop('required', false);
                companySelect.val('').trigger('change');
            }
        });

        // Date validation
        $('#start_date, #end_date').on('change', function() {
            const startDate = new Date($('#start_date').val());
            const endDate = new Date($('#end_date').val());
            
            if (startDate && endDate && endDate <= startDate) {
                alert('End date must be after start date');
                $('#end_date').val('');
            }
        });

        // Form validation
        $('#maintenanceCostForm').on('submit', function(e) {
            const equipmentIds = $('#equipment_ids').val();
            const costBy = $('input[name="cost_by"]:checked').val();
            const companyId = $('#company_id').val();
            
            if (!equipmentIds || equipmentIds.length === 0) {
                e.preventDefault();
                alert('Please select at least one equipment');
                return false;
            }
            
            if (costBy === 'Third Party' && !companyId) {
                e.preventDefault();
                alert('Please select a company for third party maintenance');
                return false;
            }
            
            // Show loading state
            $(this).find('button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Creating...');
        });
    });

    // Placeholder functions for action buttons
    function viewDetails(id) {
        alert('View details functionality will be implemented - ID: ' + id);
    }

    function editCost(id) {
        alert('Edit functionality will be implemented - ID: ' + id);
    }

    function deleteCost(id) {
        if (confirm('Are you sure you want to delete this maintenance cost record?')) {
            alert('Delete functionality will be implemented - ID: ' + id);
        }
    }
</script>