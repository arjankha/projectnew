<?php
session_start();
require_once '../../config/config.php';
require_once '../../config/database.php';

// Get database connection
$pdo = getDatabaseConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $counter_name = trim($_POST['counter_name']);
    $location = trim($_POST['location']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    $service_id = $_POST['service_id'] ?? null;
    $is_edit = isset($_POST['action']) && $_POST['action'] === 'edit';
    
    $errors = [];
    
    // Validation
    if (empty($counter_name)) {
        $errors[] = "Counter name is required";
    }
    
    // Service selection is optional - multiple counters can be assigned to the same service
    // if (empty($service_id)) {
    //     $errors[] = "Service selection is required";
    // }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            if ($is_edit) {
                // Update counter
                $counter_id = $_POST['counter_id'];
                $stmt = $pdo->prepare("UPDATE service_counters SET counter_name = ?, service_id = ?, location = ?, description = ?, status = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$counter_name, $service_id, $location, $description, $status, $counter_id]);
            } else {
                // Insert counter
                $stmt = $pdo->prepare("INSERT INTO service_counters (counter_name, service_id, location, description, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$counter_name, $service_id, $location, $description, $status, $_SESSION['user_id']]);
                
                $counter_id = $pdo->lastInsertId();
            }
            
            $pdo->commit();
            
            // Return JSON response for AJAX
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => $is_edit ? 'Counter updated successfully!' : 'Counter added successfully and assigned to selected service!'
                ]);
                exit();
            } else {
                $_SESSION['success_message'] = $is_edit ? "Counter updated successfully!" : "Counter added successfully and assigned to selected service!";
                header('Location: index.php');
                exit();
            }
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Error adding counter: " . $e->getMessage();
        }
    }
    
    // Return JSON error response for AJAX
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => implode('<br>', $errors)
        ]);
        exit();
    }
}

// Fetch all queue services for mapping
$services = $pdo->query("
    SELECT qs.*, sg.name as service_group_name, d.name as department_name 
    FROM queue_services qs 
    LEFT JOIN service_groups sg ON qs.service_group_id = sg.id 
    LEFT JOIN departments d ON qs.department_id = d.id 
    ORDER BY sg.name, qs.name
")->fetchAll();

// Group services by service group
$grouped_services = [];
foreach ($services as $service) {
    $group_name = $service['service_group_name'] ?? 'Ungrouped';
    $grouped_services[$group_name][] = $service;
}

// Set page title
$pageTitle = "Add Service Counter";
?>
<!DOCTYPE html>
<html lang="en">
<?php require_once '../../includes/header.php'; ?>
<body>
    <div class="wrapper">
        <?php require_once '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php require_once '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">Add Service Counter</h3>
                            <h6 class="op-7 mb-2">Create a new counter and map it to services</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="../../admin/dashboard.php" class="btn btn-label-info btn-round me-2">Dashboard</a>
                            <a href="index.php" class="btn btn-label-info btn-round me-2">Back to Counters</a>
                        </div>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">Counter Information</div>
                                </div>
                                <div class="card-body">
                                    <form id="addCounterForm" method="POST" action="">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="counter_name">Counter Name <span class="text-danger">*</span></label>
                                                    <input
                                                        type="text"
                                                        class="form-control"
                                                        id="counter_name"
                                                        name="counter_name"
                                                        placeholder="Enter counter name"
                                                        value="<?php echo isset($_POST['counter_name']) ? htmlspecialchars($_POST['counter_name']) : ''; ?>"
                                                        required
                                                    />
                                                    <small class="form-text text-muted">Enter a unique name for this counter</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="location">Location</label>
                                                    <input
                                                        type="text"
                                                        class="form-control"
                                                        id="location"
                                                        name="location"
                                                        placeholder="Enter counter location"
                                                        value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>"
                                                    />
                                                    <small class="form-text text-muted">Physical location of the counter</small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="service_id">Select Queue Service <span class="text-danger">*</span></label>
                                                    <select class="form-control" id="service_id" name="service_id" required>
                                                        <option value="">Search and select a service</option>
                                                        <?php foreach ($services as $service): ?>
                                                            <option value="<?php echo $service['id']; ?>" 
                                                                    <?php echo (isset($_POST['service_id']) && $_POST['service_id'] == $service['id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($service['name'] . ' (' . $service['service_code'] . ')'); ?>
                                                                <?php if ($service['service_group_name']): ?>
                                                                    - <?php echo htmlspecialchars($service['service_group_name']); ?>
                                                                <?php endif; ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="form-text text-muted">Multiple counters can be assigned to the same service</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="status">Status</label>
                                                    <select class="form-control" id="status" name="status">
                                                        <option value="active" <?php echo (isset($_POST['status']) && $_POST['status'] == 'active') ? 'selected' : 'selected'; ?>>Active</option>
                                                        <option value="inactive" <?php echo (isset($_POST['status']) && $_POST['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="description">Description</label>
                                            <textarea
                                                class="form-control"
                                                id="description"
                                                name="description"
                                                rows="3"
                                                placeholder="Enter counter description (optional)"
                                            ><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                                        </div>
                                        
                                        <div class="form-group">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa fa-save"></i> Add Counter
                                            </button>
                                            <a href="index.php" class="btn btn-secondary ms-2">
                                                <i class="fa fa-times"></i> Cancel
                                            </a>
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

<?php require_once '../../includes/footer.php'; ?>
<script>
$(document).ready(function() {
    // Initialize Select2 for service dropdown
    $('#service_id').select2({
        placeholder: 'Search and select a queue service',
        allowClear: true,
        width: '100%'
    });

    // Form submission
    $('#addCounterForm').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            type: 'POST',
            url: '',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    $.notify({
                        icon: 'icon-check',
                        title: 'Success!',
                        message: response.message,
                    }, {
                        type: 'success',
                        placement: { from: "top", align: "right" },
                        time: 1000,
                        delay: 1000,
                    });
                    
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 2000);
                } else {
                    $.notify({
                        icon: 'icon-close',
                        title: 'Error!',
                        message: response.message,
                    }, {
                        type: 'danger',
                        placement: { from: "top", align: "right" },
                        time: 1000,
                        delay: 1000,
                    });
                }
            },
            error: function() {
                $.notify({
                    icon: 'icon-close',
                    title: 'Error!',
                    message: 'Something went wrong. Please try again.',
                }, {
                    type: 'danger',
                    placement: { from: "top", align: "right" },
                    time: 1000,
                    delay: 1000,
                });
            }
        });
    });
});
</script>

</body>
</html>
