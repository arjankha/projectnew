<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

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

$success_message = '';
$error_message = '';

try {
    $pdo = getDatabaseConnection();
    
    // Optimized query: Get companies with their meter count in single query
    $companies_stmt = $pdo->prepare("
        SELECT c.id, c.name, COUNT(cm.id) as meter_count
        FROM companies c 
        LEFT JOIN customer_meters cm ON c.id = cm.company_id 
        WHERE c.is_electricity_bill = 1 AND c.type = 'customer' AND c.deleted_at IS NULL
        GROUP BY c.id, c.name 
        ORDER BY c.name
    ");
    $companies_stmt->execute();
    $companies = $companies_stmt->fetchAll();
    
    // Optimized query: Get only needed meter columns
    $meters_stmt = $pdo->prepare("
        SELECT company_id, meter_number, price_per_unit, last_reading_unit 
        FROM customer_meters 
        ORDER BY company_id, meter_number
    ");
    $meters_stmt->execute();
    $all_meters = $meters_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $companies = [];
    $all_meters = [];
}
// Group meters by company_id
$meters_by_company = [];
foreach ($all_meters as $meter) {
    $meters_by_company[$meter['company_id']][] = $meter;
}
?>

<!-- Page Content -->

                    <div class="page-header d-flex align-items-center justify-content-between">
                        <h3 class="fw-bold mb-3">Electricity Bill Customers</h3>
                        <div class="btn-group">
                            <a href="generate.php" class="btn btn-primary"><i class="fas fa-file-invoice me-1"></i>Generate Invoice</a>
                            <a href="view-invoices.php" class="btn btn-info"><i class="fas fa-list me-1"></i>View Invoices</a>
                            <a href="cash_collection.php" class="btn btn-success"><i class="fas fa-cash-register me-1"></i>Cash Collection</a>
                        </div>
                    </div>
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger"> <?php echo $error_message; ?> </div>
                    <?php endif; ?>
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title mb-0"><i class="fas fa-bolt me-2"></i>Customer List</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="customerTable" class="table table-bordered align-middle table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Customer Name</th>
                                            <th>Meters</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($companies as $company): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($company['name']); ?></td>
                                            <td>
                                                <?php if (!empty($meters_by_company[$company['id']])): ?>
                                                    <ul class="mb-0 ps-3">
                                                        <?php foreach ($meters_by_company[$company['id']] as $meter): ?>
                                                            <li><?php echo htmlspecialchars($meter['meter_number']); ?></li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                <?php else: ?>
                                                    <span class="text-muted">No meters</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="history.php?customer_id=<?php echo $company['id']; ?>" class="btn btn-info btn-sm ms-1"><i class="fas fa-history me-1"></i>Billing History</a>
                                                <button class="btn btn-secondary btn-sm ms-1 print-summary-btn" data-company-id="<?php echo $company['id']; ?>" data-company-name="<?php echo htmlspecialchars($company['name']); ?>"><i class="fas fa-print me-1"></i>Print Summary</button>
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
    <!-- Optimized JS Bundles -->
    <?php 
    require_once '../../includes/core/AssetManager.php';
    loadOptimizedJS('core');  // Combined jQuery + Bootstrap + core plugins
    loadOptimizedJS('plugins'); // Combined plugins including notifications
    loadOptimizedJS('datatables'); // DataTables for this page
    initLazyLoading(); // Initialize lazy loading
    ?>
    
    <script>
    $(document).ready(function() {
        $('#customerTable').DataTable({
            "pageLength": 25,
            "responsive": true,
            "order": [[ 0, "asc" ]],
            "language": {
                "search": "Search customers:",
                "lengthMenu": "Show _MENU_ customers per page",
                "info": "Showing _START_ to _END_ of _TOTAL_ customers"
            }
        });
    });
    </script> 