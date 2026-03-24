<?php
session_start();
require_once '../../config/config.php';

$year_filter = isset($_GET['year']) ? intval($_GET['year']) : '';
$month_filter = isset($_GET['month']) ? trim($_GET['month']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$customer_filter = isset($_GET['customer_id']) ? intval($_GET['customer_id']) : '';

try{
    $pdo = getDatabaseConnection();
    $filters=" WHERE 1=1";
    $params=[];
    if($customer_filter){$filters.=" AND company_id=?";$params[]=$customer_filter;}
    if($year_filter){$filters.=" AND bill_year=?";$params[]=$year_filter;}
    if($month_filter){$filters.=" AND bill_month=?";$params[]=$month_filter;}
    if($status_filter){$filters.=" AND eb.status=?";$params[]=$status_filter;}

    $stmt=$pdo->prepare("SELECT c.name AS customer_name, invoice_number, bill_year, bill_month, eb.status AS status, SUM(total_amount) AS total_amount
        FROM electricity_bill eb JOIN companies c ON eb.company_id = c.id $filters
        GROUP BY invoice_number, bill_year, bill_month, eb.status, customer_name
        ORDER BY bill_year DESC, bill_month DESC, invoice_number DESC");
    $stmt->execute($params);
    $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
}catch(Exception $e){
    die('Database error: '.$e->getMessage());
}

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="electricity_invoices_'.date('Ymd_His').'.csv"');

$out=fopen('php://output','w');
fputcsv($out,['Customer','Year','Month','Invoice #','Total','Status']);
foreach($rows as $r){
    fputcsv($out,[
        $r['customer_name'],
        $r['bill_year'],
        $r['bill_month'],
        $r['invoice_number'],
        $r['total_amount'],
        $r['status']
    ]);
}
fclose($out);
exit; 