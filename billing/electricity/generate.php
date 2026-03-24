<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/core/helpers.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit;
}

// Check permission for billing access
require_once '../../admin/classes/PermissionManager.php';
$pdo = getDatabaseConnection();
$permissionManager = new PermissionManager($pdo);

// Check if user has electricity generate permission
if (!$permissionManager->hasPermission($_SESSION['user_id'], 'electricity.generate')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$customer_id = isset($_GET['customer_id']) ? intval($_GET['customer_id']) : 0;
$success_message = '';
$error_message = '';

try {
    $pdo = getDatabaseConnection();
    $companies_stmt = $pdo->prepare("SELECT id, name FROM companies WHERE is_electricity_bill = 1 AND type = 'customer' ORDER BY name");
    $companies_stmt->execute();
    $companies = $companies_stmt->fetchAll();
    $meters_stmt = $pdo->prepare("SELECT * FROM customer_meters WHERE company_id = ?");
    $meters_stmt->execute([$customer_id]);
    $meters = $meters_stmt->fetchAll();
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $companies = [];
    $meters = [];
}

// Nepali months and years
$nepali_months = ['Baisakh', 'Jestha', 'Ashadh', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra'];
$current_year = (int)date('Y') + 57;
$years = range($current_year - 5, $current_year + 1);

// --- Duplicate check and insert logic ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $company_id = intval($_POST['company_id']);
        $bill_year = intval($_POST['bill_year']);
        $bill_month = $_POST['bill_month'];
        $due_date = $_POST['due_date'];
        $bill_date = $_POST['bill_date'];
        $discount = floatval($_POST['discount']);
        $status = isset($_POST['status']) ? trim($_POST['status']) : 'unpaid';
        $remarks = $_POST['remarks'];
        $meter_ids = $_POST['meter_id'];
        $previous_readings = $_POST['previous_reading'];
        $current_readings = $_POST['current_reading'];
        $units = $_POST['units'];
        $prices = $_POST['price_per_unit'];
        $totals = $_POST['total'];
        $duplicates = [];
        // Check for duplicates for each meter
        foreach ($meter_ids as $i => $meter_id) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM electricity_bill WHERE company_id = ? AND meter_id = ? AND bill_year = ? AND bill_month = ?");
            $stmt->execute([$company_id, $meter_id, $bill_year, $bill_month]);
            if ($stmt->fetchColumn() > 0) {
                // Find meter number for error message
                $meter_number = '';
                foreach ($meters as $m) {
                    if ($m['id'] == $meter_id) { $meter_number = $m['meter_number']; break; }
                }
                $duplicates[] = $meter_number ?: $meter_id;
            }
        }
        if (!empty($duplicates)) {
            $error_message = 'Duplicate bill(s) found for meter(s): ' . implode(', ', $duplicates) . ' for this year/month.';
        } else {
            // Generate a shorter sequential invoice number using settings
            $invoice_prefix = 'INV';
            $num_length = 5; // default length
            $auto_increment = true;
            try {
                $settings_query = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('invoice_prefix','invoice_number_length','auto_increment_invoice')");
                while ($row = $settings_query->fetch()) {
                    if ($row['setting_key'] == 'invoice_prefix') $invoice_prefix = $row['setting_value'] ?: 'INV';
                    if ($row['setting_key'] == 'invoice_number_length') $num_length = (int)$row['setting_value'] ?: 5;
                    if ($row['setting_key'] == 'auto_increment_invoice') $auto_increment = $row['setting_value'] == '1';
                }
            } catch (Exception $e) {}

            if ($auto_increment) {
                // Get the last numeric part
                $last_stmt = $pdo->prepare("SELECT invoice_number FROM electricity_bill WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1");
                $last_stmt->execute([$invoice_prefix . '-%']);
                $last_num = 0;
                if ($row = $last_stmt->fetch()) {
                    $parts = explode('-', $row['invoice_number']);
                    $last_part = end($parts);
                    if (is_numeric($last_part)) $last_num = intval($last_part);
                }
                $next_num = $last_num + 1;
                $invoice_number = $invoice_prefix . '-' . str_pad($next_num, $num_length, '0', STR_PAD_LEFT);
            } else {
                // fallback to timestamp short
                $invoice_number = $invoice_prefix . '-' . date('ymdHis');
            }

            // Insert all meter lines
            $current_user_id = $_SESSION['user_id'] ?? null;
            foreach ($meter_ids as $i => $meter_id) {
                $stmt = $pdo->prepare("INSERT INTO electricity_bill (company_id, meter_id, bill_year, bill_month, previous_reading, current_reading, units_consumed, price_per_unit, total_amount, due_date, status, remarks, bill_date, discount, invoice_number, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $company_id,
                    $meter_id,
                    $bill_year,
                    $bill_month,
                    floatval($previous_readings[$i]),
                    floatval($current_readings[$i]),
                    floatval($units[$i]),
                    floatval($prices[$i]),
                    floatval($totals[$i]),
                    $due_date,
                    $status,
                    $remarks,
                    $bill_date,
                    $discount,
                    $invoice_number,
                    $current_user_id
                ]);
                // Update last_reading_unit in customer_meters
                $update_stmt = $pdo->prepare("UPDATE customer_meters SET last_reading_unit = ? WHERE id = ?");
                $update_stmt->execute([floatval($current_readings[$i]), $meter_id]);
            }
            // Redirect to invoice view after successful creation
            header('Location: invoice.php?invoice_number=' . urlencode($invoice_number));
            exit;
        }
    } catch (Exception $e) {
        $error_message = 'Error: ' . $e->getMessage();
    }
}

// --- UI/UX: Modern Invoice Form ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Generate Electricity Bill - <?php echo APP_NAME; ?></title>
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
    <link rel="stylesheet" href="<?php echo asset('css/fonts.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
    <style>
        .select2-container .select2-selection--single { height: 38px; }
        .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 38px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>
            <div class="container">
                <div class="page-inner">
                    <div class="page-header d-flex align-items-center justify-content-between">
                        <h3 class="fw-bold mb-3">Generate Electricity Invoice</h3>
                        <a href="index.php" class="btn btn-secondary btn-round"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
                    </div>
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger"> <?php echo $error_message; ?> </div>
                    <?php endif; ?>
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title mb-0"><i class="fas fa-file-invoice me-2"></i>Invoice Details</h4>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="invoiceForm">
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Customer</label>
                                        <select class="form-select" name="company_id" id="companySelect" required>
                                            <option value="">Select Customer</option>
                                            <?php foreach ($companies as $company): ?>
                                                <option value="<?php echo $company['id']; ?>" <?php if ($company['id'] == $customer_id) echo 'selected'; ?>><?php echo htmlspecialchars($company['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Bill Date</label>
                                        <input type="date" class="form-control" name="bill_date" value="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Due Date</label>
                                        <input type="date" class="form-control" name="due_date" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Nepali Month</label>
                                        <select class="form-select" name="bill_month" required>
                                            <option value="">Select Month</option>
                                            <?php foreach ($nepali_months as $month): ?>
                                                <option value="<?php echo $month; ?>"><?php echo $month; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Year</label>
                                        <select class="form-select" name="bill_year" required>
                                            <?php foreach ($years as $year): ?>
                                                <option value="<?php echo $year; ?>" <?php if ($year == $current_year) echo 'selected'; ?>><?php echo $year; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Discount</label>
                                        <input type="number" step="0.01" min="0" class="form-control" name="discount" id="discount" value="0">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" name="status">
                                            <option value="unpaid" selected>Unpaid</option>
                                            <option value="paid">Paid</option>
                                            <option value="partial">Partial</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Remarks</label>
                                        <input type="text" class="form-control" name="remarks" maxlength="255">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Meters / Particulars</label>
                                    <div class="table-responsive">
                                        <button type="button" class="btn btn-outline-primary btn-sm mb-2" id="addMeterBtn"><i class="fas fa-plus"></i> Add Meter</button>
                                        <table class="table table-bordered align-middle" id="meterTable">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Meter</th>
                                                    <th>Previous</th>
                                                    <th>Current</th>
                                                    <th>Units</th>
                                                    <th>Price/Unit</th>
                                                    <th>Total</th>
                                                    <th></th>
                                                </tr>
                                            </thead>
                                            <tbody id="meterRows">
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="row mb-3 justify-content-end">
                                    <div class="col-md-3">
                                        <label class="form-label">Subtotal</label>
                                        <input type="number" step="0.01" min="0" class="form-control" name="subtotal" id="subtotal" readonly>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Grand Total</label>
                                        <input type="number" step="0.01" min="0" class="form-control" name="grand_total" id="grand_total" readonly>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Generate Invoice</button>
                                    <a href="index.php" class="btn btn-secondary ms-2"><i class="fas fa-times me-2"></i>Cancel</a>
                                </div>
                            </form>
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
    $(document).ready(function() {
        // --- NEW: utility flag & helpers ---
        var meters = []; // CHANGED: declare before toggleAddBtn usage
        let metersLoaded = false; // becomes true after a successful fetch

        function toggleAddBtn() {
            $('#addMeterBtn').prop('disabled', !metersLoaded || meters.length === 0);
        }

        $('#companySelect').select2({ width: '100%' });

        function fetchMeters(companyId, callback) {
            metersLoaded = false;
            toggleAddBtn();
            if (!companyId) { callback([]); return; }
            $.get('ajax/get_meters.php', { company_id: companyId }, function(data) {
                var metersList;
                if (Array.isArray(data)) {
                    metersList = data;
                } else {
                    try { metersList = JSON.parse(data); } catch(e) { metersList = []; }
                }
                meters = metersList;
                metersLoaded = true;
                toggleAddBtn();
                callback(metersList);
            }).fail(function(){
                meters = [];
                metersLoaded = false;
                toggleAddBtn();
            });
        }

        function addMeterRow(metersList) {
            if (!metersLoaded || metersList.length === 0) { return; }
            var usedIds = [];
            $('input[name="meter_id[]"]').each(function() {
                usedIds.push($(this).val());
            });
            var meterOptions = '<option value="">Select Meter</option>';
            metersList.forEach(function(m) {
                if (usedIds.indexOf(String(m.id)) === -1) {
                    meterOptions += '<option value="'+m.id+'">'+m.meter_number+'</option>';
                }
            });
            var idx = $('#meterRows tr').length;
            var html = '<tr class="meter-row" data-idx="'+idx+'">' +
                '<td>' +
                    '<label for="meter_id_'+idx+'" class="visually-hidden">Meter</label>' +
                    '<select class="form-select meter-select" name="meter_id[]" id="meter_id_'+idx+'">'+meterOptions+'</select>' +
                '</td>' +
                '<td>' +
                    '<label for="previous_reading_'+idx+'" class="visually-hidden">Previous</label>' +
                    '<input type="number" step="0.01" min="0" class="form-control prev-reading" name="previous_reading[]" id="previous_reading_'+idx+'" readonly>' +
                '</td>' +
                '<td>' +
                    '<label for="current_reading_'+idx+'" class="visually-hidden">Current</label>' +
                    '<input type="number" step="0.01" min="0" class="form-control curr-reading" name="current_reading[]" id="current_reading_'+idx+'">' +
                '</td>' +
                '<td>' +
                    '<label for="units_'+idx+'" class="visually-hidden">Units</label>' +
                    '<input type="number" step="0.01" min="0" class="form-control units" name="units[]" id="units_'+idx+'" readonly>' +
                '</td>' +
                '<td>' +
                    '<label for="price_per_unit_'+idx+'" class="visually-hidden">Price/Unit</label>' +
                    '<input type="number" step="0.01" min="0" class="form-control price" name="price_per_unit[]" id="price_per_unit_'+idx+'" readonly>' +
                '</td>' +
                '<td>' +
                    '<label for="total_'+idx+'" class="visually-hidden">Total</label>' +
                    '<input type="number" step="0.01" min="0" class="form-control total" name="total[]" id="total_'+idx+'" readonly>' +
                '</td>' +
                '<td><button type="button" class="btn btn-danger btn-sm remove-meter-btn"><i class="fas fa-trash"></i></button></td>' +
            '</tr>';
            $('#meterRows').append(html);
            calculateTotals(); // NEW: recalc after adding
        }

        // NEW: populate rows for every meter returned
        function populateMeterRows(metersList) {
            $('#meterRows').empty();
            metersList.forEach(function(m) {
                addMeterRow(metersList); // add blank row first
                var row = $('#meterRows tr').last();
                // pre-select meter and trigger change to fill prev reading & price
                row.find('.meter-select').val(m.id).trigger('change');
            });
        }

        $('#addMeterBtn').on('click', function(e) {
            e.preventDefault();
            addMeterRow(meters);
        });

        $(document).on('click', '.remove-meter-btn', function() {
            $(this).closest('tr').remove();
            calculateTotals(); // NEW: recalc after removal
        });

        $(document).on('change', '.meter-select', function() {
            var meterId = $(this).val();
            var meter = meters.find(function(m) { return String(m.id) === String(meterId); });
            var row = $(this).closest('tr');
            var idx = row.data('idx');
            if (meter) {
                row.find('.prev-reading').val(meter.last_reading_unit);
                row.find('.price').val(meter.price_per_unit);
                row.find('.curr-reading').val('');
                row.find('.units').val('');
                row.find('.total').val('');
            } else {
                row.find('.prev-reading').val('');
                row.find('.price').val('');
                row.find('.curr-reading').val('');
                row.find('.units').val('');
                row.find('.total').val('');
            }
        });

        $(document).on('input', '.curr-reading', function() {
            var row = $(this).closest('tr');
            var prev = parseFloat(row.find('.prev-reading').val()) || 0;
            var curr = parseFloat(row.find('.curr-reading').val()) || 0;
            var price = parseFloat(row.find('.price').val()) || 0;
            var units = curr - prev;
            row.find('.units').val(units > 0 ? units : 0);
            row.find('.total').val(units > 0 ? (units * price).toFixed(2) : 0);
            calculateTotals();
        });

        function calculateTotals() {
            var subtotal = 0;
            $('.total').each(function() {
                subtotal += parseFloat($(this).val()) || 0;
            });
            $('#subtotal').val(subtotal.toFixed(2));
            var discount = parseFloat($('#discount').val()) || 0;
            var grand = subtotal - discount;
            $('#grand_total').val(grand > 0 ? grand.toFixed(2) : '0.00');
        }
        $('#discount').on('input', function() {
            calculateTotals();
        });

        // --- NEW: form validation before submit ---
        $('#invoiceForm').on('submit', function(e){
            let valid = true;
            const rows = $('#meterRows tr');
            if(rows.length === 0){
                alert('Please add at least one meter to generate the invoice.');
                valid = false;
            }
            rows.each(function(){
                const meterId = $(this).find('.meter-select').val();
                const curr = $(this).find('.curr-reading').val();
                if(!meterId){ valid = false; }
                if(curr === '' || parseFloat(curr) <= parseFloat($(this).find('.prev-reading').val())){
                    valid = false;
                }
            });
            if(!valid){
                alert('Please ensure each meter row is complete and current reading is greater than previous reading.');
                e.preventDefault();
            }
        });

        // On customer change, fetch meters and clear table
        $('#companySelect').on('change', function() {
            var companyId = $(this).val();
            fetchMeters(companyId, function(metersList) {
                populateMeterRows(metersList);
                calculateTotals(); // reset totals (all totals are zero initially)
            });
        });

        // On page load
        toggleAddBtn();
        var initialCustomerId = $('#companySelect').val();
        if (initialCustomerId) {
            fetchMeters(initialCustomerId, function(metersList) {
                populateMeterRows(metersList);
            });
        }
    });
    </script>
</body>
</html> 