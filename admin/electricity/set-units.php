<?php
session_start();
require_once '../../config/config.php';

$success_message = '';
$error_message = '';

try {
    $pdo = getDatabaseConnection();

    // Handle AJAX: Fetch, Add, Update, Delete meter
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_meter_action'])) {
        $action = $_POST['ajax_meter_action'];
        if ($action === 'fetch') {
            $company_id = intval($_POST['company_id']);
            $meters_stmt = $pdo->prepare("SELECT * FROM customer_meters WHERE company_id = ?");
            $meters_stmt->execute([$company_id]);
            $meters = $meters_stmt->fetchAll();
            ob_start();
            ?>
            <table class="table meter-table table-bordered align-middle table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Meter Number</th>
                        <th>Price Per Unit</th>
                        <th>Last Reading Unit</th>
                        <th>Action</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($meters)): ?>
                        <?php foreach ($meters as $meter): ?>
                        <tr data-meter-id="<?php echo $meter['id']; ?>">
                            <td><?php echo htmlspecialchars($meter['meter_number']); ?></td>
                            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm price-input" value="<?php echo htmlspecialchars($meter['price_per_unit']); ?>"></td>
                            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm reading-input" value="<?php echo htmlspecialchars($meter['last_reading_unit']); ?>"></td>
                            <td>
                                <button type="button" class="btn btn-primary btn-sm update-meter-btn"><i class="fas fa-save me-1"></i>Update</button>
                                <button type="button" class="btn btn-danger btn-sm delete-meter-btn ms-1"><i class="fas fa-trash"></i></button>
                            </td>
                            <td class="update-status"></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <!-- Add Meter Row -->
                    <tr class="add-meter-row">
                        <td><input type="text" class="form-control form-control-sm meter-number-input" placeholder="Meter #" required></td>
                        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm add-price-input" placeholder="0.00" required></td>
                        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm add-reading-input" placeholder="0.00" required></td>
                        <td colspan="2">
                            <button type="button" class="btn btn-success btn-sm add-meter-btn"><i class="fas fa-plus me-1"></i>Add Meter</button>
                            <span class="add-status ms-2"></span>
                        </td>
                    </tr>
                </tbody>
            </table>
            <?php
            echo ob_get_clean();
            exit;
        } elseif ($action === 'add') {
            $company_id = intval($_POST['company_id']);
            $meter_number = trim($_POST['meter_number']);
            $price_per_unit = floatval($_POST['price_per_unit']);
            $last_reading_unit = floatval($_POST['last_reading_unit']);
            try {
                $insert_stmt = $pdo->prepare("INSERT INTO customer_meters (company_id, meter_number, price_per_unit, last_reading_unit) VALUES (?, ?, ?, ?)");
                $insert_stmt->execute([$company_id, $meter_number, $price_per_unit, $last_reading_unit]);
                echo json_encode(['success' => true, 'message' => 'Meter added successfully.']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit;
        } elseif ($action === 'update') {
            $meter_id = intval($_POST['meter_id']);
            $price_per_unit = floatval($_POST['price_per_unit']);
            $last_reading_unit = floatval($_POST['last_reading_unit']);
            try {
                $update_stmt = $pdo->prepare("UPDATE customer_meters SET price_per_unit = ?, last_reading_unit = ?, updated_at = NOW() WHERE id = ?");
                $update_stmt->execute([$price_per_unit, $last_reading_unit, $meter_id]);
                echo json_encode(['success' => true, 'message' => 'Meter updated successfully.']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit;
        } elseif ($action === 'delete') {
            $meter_id = intval($_POST['meter_id']);
            try {
                $delete_stmt = $pdo->prepare("DELETE FROM customer_meters WHERE id = ?");
                $delete_stmt->execute([$meter_id]);
                echo json_encode(['success' => true, 'message' => 'Meter deleted successfully.']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit;
        }
    }

    // Fetch all customer companies
    $companies_stmt = $pdo->prepare("SELECT id, name FROM companies WHERE type = 'customer' and is_electricity_bill=1 ORDER BY name");
    $companies_stmt->execute();
    $companies = $companies_stmt->fetchAll();

} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $companies = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Set Electricity Units - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../../includes/favicon.php'; ?>

    <!-- Fonts and icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
    <script>
        WebFont.load({
            google: { families: ["Public Sans:300,400,500,600,700"] },
            custom: {
                families: ["Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"],
                urls: ["<?php echo asset('css/fonts.min.css'); ?>"],
            },
            active: function () {
                sessionStorage.fonts = true;
            },
        });
    </script>

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        .dataTables_filter label { font-weight: 500; }
        .dataTables_wrapper .dataTables_paginate .paginate_button { padding: 0.2em 0.8em; }
        .update-status { min-width: 120px; }
        .card-title { font-weight: 600; }
        .meter-table { background: #f8f9fa; border-radius: 8px; margin-bottom: 1.5rem; }
        .meter-table th, .meter-table td { vertical-align: middle; }
        .add-meter-row input { max-width: 120px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include '../../includes/sidebar.php'; ?>
        <!-- End Sidebar -->
       
        <div class="main-panel">
        <?php include '../../includes/navbar.php'; ?>
            <!-- End Navbar -->
            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">Set Electricity Units for Customers</h3>
                    </div>
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger"> <?php echo $error_message; ?> </div>
                    <?php endif; ?>
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><i class="fas fa-bolt me-2"></i>Customer List</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="customerTable" class="table table-bordered align-middle table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Customer Name</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($companies as $company): ?>
                                        <tr data-company-id="<?php echo $company['id']; ?>">
                                            <td><?php echo htmlspecialchars($company['name']); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-info btn-sm view-meters-btn" data-company-id="<?php echo $company['id']; ?>" data-company-name="<?php echo htmlspecialchars($company['name']); ?>">
                                                    <i class="fas fa-bolt me-1"></i>Add/View Meters
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- Modal for Meter Details -->
                    <div class="modal fade" id="meterModal" tabindex="-1" aria-labelledby="meterModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="meterModalLabel"><i class="fas fa-bolt me-2"></i>Meter Details for <span id="modalCustomerName"></span></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body" id="meterModalBody">
                                    <!-- Meter table will be loaded here -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
   <!-- Core JS Files -->
   <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
    $(document).ready(function() {
        $('#customerTable').DataTable({
            "order": [],
            "pageLength": 25
        });
        // Show meter modal and load meters via AJAX - using event delegation
        $(document).on('click', '.view-meters-btn', function() {
            var company_id = $(this).data('company-id');
            var company_name = $(this).data('company-name');
            $('#modalCustomerName').text(company_name);
            $('#meterModalBody').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>');
            $('#meterModal').modal('show');
            $.post('', { ajax_meter_action: 'fetch', company_id: company_id }, function(resp) {
                $('#meterModalBody').html(resp);
                attachMeterHandlers(company_id);
            });
        });
        function attachMeterHandlers(company_id) {
            // Add Meter - using event delegation
            $(document).off('click', '.add-meter-btn').on('click', '.add-meter-btn', function() {
                var row = $(this).closest('tr');
                var meter_number = row.find('.meter-number-input').val();
                var price_per_unit = row.find('.add-price-input').val();
                var last_reading_unit = row.find('.add-reading-input').val();
                var statusSpan = row.find('.add-status');
                statusSpan.html('<span class="text-info"><i class="fas fa-spinner fa-spin"></i> Adding...</span>');
                $.post('', {
                    ajax_meter_action: 'add',
                    company_id: company_id,
                    meter_number: meter_number,
                    price_per_unit: price_per_unit,
                    last_reading_unit: last_reading_unit
                }, function(resp) {
                    try {
                        var data = JSON.parse(resp);
                        if (data.success) {
                            statusSpan.html('<span class="text-success"><i class="fas fa-check-circle"></i> ' + data.message + '</span>');
                            setTimeout(function(){ $('.view-meters-btn[data-company-id="'+company_id+'"').click(); }, 800);
                        } else {
                            statusSpan.html('<span class="text-danger"><i class="fas fa-times-circle"></i> ' + data.message + '</span>');
                        }
                    } catch (e) {
                        statusSpan.html('<span class="text-danger">Unexpected error</span>');
                    }
                });
            });
            // Update Meter - using event delegation
            $(document).off('click', '.update-meter-btn').on('click', '.update-meter-btn', function() {
                var row = $(this).closest('tr');
                var meter_id = row.data('meter-id');
                var price_per_unit = row.find('.price-input').val();
                var last_reading_unit = row.find('.reading-input').val();
                var statusCell = row.find('.update-status');
                statusCell.html('<span class="text-info"><i class="fas fa-spinner fa-spin"></i> Updating...</span>');
                $.post('', {
                    ajax_meter_action: 'update',
                    meter_id: meter_id,
                    price_per_unit: price_per_unit,
                    last_reading_unit: last_reading_unit
                }, function(resp) {
                    try {
                        var data = JSON.parse(resp);
                        if (data.success) {
                            statusCell.html('<span class="text-success"><i class="fas fa-check-circle"></i> ' + data.message + '</span>');
                        } else {
                            statusCell.html('<span class="text-danger"><i class="fas fa-times-circle"></i> ' + data.message + '</span>');
                        }
                    } catch (e) {
                        statusCell.html('<span class="text-danger">Unexpected error</span>');
                    }
                });
            });
            // Delete Meter - using event delegation
            $(document).off('click', '.delete-meter-btn').on('click', '.delete-meter-btn', function() {
                if (!confirm('Are you sure you want to delete this meter?')) return;
                var row = $(this).closest('tr');
                var meter_id = row.data('meter-id');
                var statusCell = row.find('.update-status');
                statusCell.html('<span class="text-info"><i class="fas fa-spinner fa-spin"></i> Deleting...</span>');
                $.post('', {
                    ajax_meter_action: 'delete',
                    meter_id: meter_id
                }, function(resp) {
                    try {
                        var data = JSON.parse(resp);
                        if (data.success) {
                            statusCell.html('<span class="text-success"><i class="fas fa-check-circle"></i> ' + data.message + '</span>');
                            setTimeout(function(){ $('.view-meters-btn[data-company-id="'+company_id+'"').click(); }, 800);
                        } else {
                            statusCell.html('<span class="text-danger"><i class="fas fa-times-circle"></i> ' + data.message + '</span>');
                        }
                    } catch (e) {
                        statusCell.html('<span class="text-danger">Unexpected error</span>');
                    }
                });
            });
        }
    });
    </script>
</body>
</html>
