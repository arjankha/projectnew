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

// Check if user has electricity view permission
if (!$permissionManager->hasPermission($_SESSION['user_id'], 'electricity.view')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$year_filter = isset($_GET['year']) ? intval($_GET['year']) : '';
$month_filter = isset($_GET['month']) ? trim($_GET['month']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$customer_filter = isset($_GET['customer_id']) ? intval($_GET['customer_id']) : '';

try{
    $pdo = getDatabaseConnection();
    // fetch customers for dropdown
    $custStmt=$pdo->query("SELECT id,name FROM companies WHERE is_electricity_bill=1 AND type='customer' ORDER BY name");
    $customers=$custStmt->fetchAll();

    $filters=" WHERE 1=1";
    $params=[];
    if($customer_filter){$filters.=" AND company_id=?";$params[]=$customer_filter;}
    if($year_filter){$filters.=" AND bill_year=?";$params[]=$year_filter;}
    if($month_filter){$filters.=" AND bill_month=?";$params[]=$month_filter;}
    if($status_filter){$filters.=" AND eb.status=?";$params[]=$status_filter;}

    $stmt=$pdo->prepare("SELECT invoice_number, bill_year, bill_month, eb.status AS status, SUM(total_amount) AS total_amount, c.name AS customer_name
        FROM electricity_bill eb JOIN companies c ON eb.company_id=c.id $filters
        GROUP BY invoice_number, bill_year, bill_month, eb.status, customer_name ORDER BY bill_year DESC,bill_month DESC,invoice_number DESC");
    $stmt->execute($params);
    $invoices=$stmt->fetchAll();
    $grand_total=0;
    foreach($invoices as $i){$grand_total+=$i['total_amount'];}
}catch(Exception $e){
    $error_message='Database error: '.$e->getMessage();
    $invoices=[];$customers=[];
}
$months=['Baisakh','Jestha','Ashadh','Shrawan','Bhadra','Ashwin','Kartik','Mangsir','Poush','Magh','Falgun','Chaitra'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>All Electricity Invoices - <?= APP_NAME;?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../../includes/favicon.php'; ?>
    <link rel="stylesheet" href="<?= asset('css/bootstrap.min.css');?>" />
    <link rel="stylesheet" href="<?= asset('css/fonts.min.css');?>" />
    <link rel="stylesheet" href="<?= asset('css/plugins.min.css');?>" />
    <link rel="stylesheet" href="<?= asset('css/kaiadmin.min.css');?>" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
    <style>.select2-container .select2-selection--single{height:38px}.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:38px}</style>

    <!-- Fonts and icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
    <script>
        WebFont.load({
            google: { families: ["Public Sans:300,400,500,600,700"] },
            custom: {
                families: [
                    "Font Awesome 5 Solid",
                    "Font Awesome 5 Regular",
                    "Font Awesome 5 Brands",
                    "simple-line-icons",
                ],
                urls: ["<?= asset('css/fonts.min.css'); ?>"],
            },
            active: function () {
                sessionStorage.fonts = true;
            },
        });
    </script>
</head>
<body>
<div class="wrapper">
<?php include '../../includes/sidebar.php';?>
<div class="main-panel">
<?php include '../../includes/navbar.php';?>
<div class="container">
<div class="page-inner">
<div class="page-header d-flex align-items-center justify-content-between">
    <h3 class="fw-bold mb-3">All Electricity Invoices</h3>
    <a href="index.php" class="btn btn-secondary btn-round"><i class="fas fa-arrow-left me-2"></i>Back</a>
</div>
<?php if(!empty($error_message)):?>
<div class="alert alert-danger"><?= $error_message;?></div>
<?php endif;?>
<div class="card">
<div class="card-header d-flex align-items-center justify-content-between">
<h4 class="card-title mb-0"><i class="fas fa-file-invoice me-2"></i>Invoices</h4>
<button class="btn btn-secondary btn-sm print-summary-btn"><i class="fas fa-print me-1"></i>Print Summary</button>
<a href="export-invoices.php?customer_id=<?= $customer_filter;?>&year=<?= $year_filter;?>&month=<?= urlencode($month_filter);?>&status=<?= $status_filter;?>" class="btn btn-success btn-sm"><i class="fas fa-file-excel me-1"></i>Export Excel</a>
</div>
<div class="card-body">
<form class="row g-2 mb-3" id="filterForm" method="GET">
    <div class="col-md-2">
        <select class="form-select" name="customer_id">
            <option value="">All Customers</option>
            <?php foreach($customers as $c):?>
                <option value="<?= $c['id'];?>" <?php if($customer_filter==$c['id']) echo 'selected';?>><?= htmlspecialchars($c['name']);?></option>
            <?php endforeach;?>
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" name="year">
            <option value="">All Years</option>
            <?php for($y=date('Y')+57; $y>=2080; $y--):?>
                <option value="<?= $y;?>" <?php if($year_filter==$y) echo 'selected';?>><?= $y;?></option>
            <?php endfor;?>
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" name="month">
            <option value="">All Months</option>
            <?php foreach($months as $m):?>
                <option value="<?= $m;?>" <?php if($month_filter==$m) echo 'selected';?>><?= $m;?></option>
            <?php endforeach;?>
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" name="status">
            <option value="">All Status</option>
            <?php foreach(['unpaid','paid','partial'] as $st):?>
                <option value="<?= $st;?>" <?php if($status_filter==$st) echo 'selected';?>><?= ucfirst($st);?></option>
            <?php endforeach;?>
        </select>
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-primary" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
    </div>
</form>
<div class="table-responsive">
<table id="invoiceTable" class="table table-bordered align-middle table-hover">
<thead class="table-light">
<tr>
    <th>Customer</th><th>Year</th><th>Month</th><th>Invoice #</th><th>Total</th><th>Status</th><th>Print</th>
</tr>
</thead>
<tbody>
<?php foreach($invoices as $inv):?>
<tr>
    <td><?= htmlspecialchars($inv['customer_name']);?></td>
    <td><?= $inv['bill_year'];?></td>
    <td><?= $inv['bill_month'];?></td>
    <td><?= htmlspecialchars($inv['invoice_number']);?></td>
    <td><?= number_format($inv['total_amount'],2);?></td>
    <td><?= htmlspecialchars($inv['status']);?></td>
    <td><a href="invoice.php?invoice_number=<?= urlencode($inv['invoice_number']);?>" class="btn btn-sm btn-outline-primary" target="_blank"><i class="fas fa-print"></i></a></td>
</tr>
<?php endforeach;?>
</tbody>
</table>
<div class="mt-2 text-end">
    <strong>Grand Total (Displayed): Rs. <?= number_format($grand_total,2);?></strong>
</div>
</div>
</div>
</div>
</div>
</div></div></div></div>
<script src="<?= asset('js/core/jquery-3.7.1.min.js');?>"></script>
<script src="<?= asset('js/core/popper.min.js');?>"></script>
<script src="<?= asset('js/core/bootstrap.min.js');?>"></script>
<script src="<?= asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js');?>"></script>
<script src="<?= asset('js/kaiadmin.min.js');?>"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function(){
    // enhance filter selects with always-on search box
    // MyMediQ Standard Select2 - Always Searchable
    $('select.form-select').select2({
        width: '100%',
        minimumResultsForSearch: 0, // Always enable search
        placeholder: 'Search and select option',
        allowClear: true,
        language: {
            noResults: function() { return "No results found"; },
            searching: function() { return "Searching..."; }
        }
    });

    var table=$('#invoiceTable').DataTable({
        order:[[1,'desc'],[2,'desc']],
        pageLength:25,
        language:{search:'',searchPlaceholder:'Search invoices...'},
        dom:'<"row mb-3"<"col-md-6"l><"col-md-6 text-end"f>>tip'
    });
    $('.print-summary-btn').on('click',function(){
        var invoices = <?php echo json_encode($invoices);?>;
        var w=window.open('','','width=900,height=700');
        var html='<h3>All Electricity Invoices Summary</h3><table border="1" cellpadding="6" cellspacing="0" style="width:100%;border-collapse:collapse;"><thead><tr><th>Customer</th><th>Year</th><th>Month</th><th>Invoice #</th><th>Total</th><th>Status</th></tr></thead><tbody>';
        invoices.forEach(function(inv){html+='<tr><td>'+inv.customer_name+'</td><td>'+inv.bill_year+'</td><td>'+inv.bill_month+'</td><td>'+inv.invoice_number+'</td><td>'+parseFloat(inv.total_amount).toFixed(2)+'</td><td>'+inv.status+'</td></tr>';});
        html+='</tbody></table>';w.document.write(html);w.document.close();w.print();
    });
});
</script>
</body></html> 