<?php
/**
 * Service Management Dashboard
 */
$pageTitle = "Service Management";
require_once '../includes/initial.php';

// Check permission
if (!hasPermission('service_groups.access')) {
    header('Location: ../403.php');
    exit();
}

$pdo = getDatabaseConnection();

// Get statistics
$divisions_stats = $pdo->query("SELECT COUNT(*) as total, SUM(status='active') as active FROM divisions")->fetch();
$groups_stats = $pdo->query("SELECT COUNT(*) as total, SUM(status='active') as active FROM service_groups")->fetch();
$services_stats = $pdo->query("SELECT COUNT(*) as total, SUM(status='active') as active, SUM(is_package=1) as packages, SUM(allow_app_booking=1) as app_enabled FROM services")->fetch();

// Get divisions with group counts
$divisions = $pdo->query("
    SELECT d.id, d.name, d.code, d.status,
           (SELECT COUNT(*) FROM service_groups WHERE division_id = d.id) as groups_count,
           (SELECT COUNT(*) FROM services s JOIN service_groups sg ON s.service_group_id = sg.id WHERE sg.division_id = d.id) as services_count
    FROM divisions d
    WHERE d.status = 'active'
    ORDER BY d.name
    LIMIT 8
")->fetchAll();

// Get recent services
$recent_services = $pdo->query("
    SELECT s.id, s.name, s.code, s.fee_amount, s.is_package, s.allow_app_booking, s.created_at,
           sg.name as group_name
    FROM services s
    LEFT JOIN service_groups sg ON s.service_group_id = sg.id
    ORDER BY s.created_at DESC
    LIMIT 5
")->fetchAll();

$default_currency = getSetting('default_currency') ?: 'NPR';
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">Service Management</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Service Management</a></li>
    </ul>
</div>

<!-- Stats Row -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Divisions</p>
                            <h4 class="card-title"><?php echo $divisions_stats['total'] ?: 0; ?></h4>
                            <small class="text-success"><?php echo $divisions_stats['active'] ?: 0; ?> active</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-layer-group"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Service Groups</p>
                            <h4 class="card-title"><?php echo $groups_stats['total'] ?: 0; ?></h4>
                            <small class="text-success"><?php echo $groups_stats['active'] ?: 0; ?> active</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-stethoscope"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Services</p>
                            <h4 class="card-title"><?php echo $services_stats['total'] ?: 0; ?></h4>
                            <small class="text-success"><?php echo $services_stats['active'] ?: 0; ?> active</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-box"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Packages</p>
                            <h4 class="card-title"><?php echo $services_stats['packages'] ?: 0; ?></h4>
                            <small class="text-primary"><i class="fas fa-mobile-alt"></i> <?php echo $services_stats['app_enabled'] ?: 0; ?> app-enabled</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Management Sections -->
<div class="row">
    <!-- Divisions -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title"><i class="fas fa-building text-primary me-2"></i>Divisions</h4>
                    <a href="divisions/add.php" class="btn btn-sm btn-primary btn-round">
                        <i class="fas fa-plus"></i>
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($divisions)): ?>
                        <div class="list-group-item text-center text-muted py-4">
                            <i class="fas fa-building fa-2x mb-2"></i>
                            <p class="mb-0">No divisions found</p>
                            <a href="divisions/add.php" class="btn btn-sm btn-primary mt-2">Add First Division</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($divisions as $div): ?>
                        <a href="service-groups/index.php?division=<?php echo $div['id']; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?php echo htmlspecialchars($div['name']); ?></strong>
                                <br><small class="text-muted"><?php echo $div['code']; ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-info"><?php echo $div['groups_count']; ?> groups</span>
                                <br><small class="text-muted"><?php echo $div['services_count']; ?> services</small>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer text-center">
                <a href="divisions/index.php" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-list me-1"></i> View All Divisions
                </a>
            </div>
        </div>
    </div>

    <!-- Service Groups -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title"><i class="fas fa-layer-group text-info me-2"></i>Service Groups</h4>
                    <a href="service-groups/add.php" class="btn btn-sm btn-info btn-round">
                        <i class="fas fa-plus"></i>
                    </a>
                </div>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    Service groups organize related services under divisions. Each group can be enabled for app booking.
                </p>
                <div class="d-grid gap-2">
                    <a href="service-groups/index.php" class="btn btn-outline-info">
                        <i class="fas fa-list me-2"></i>Manage Service Groups
                    </a>
                    <a href="service-groups/add.php" class="btn btn-info">
                        <i class="fas fa-plus me-2"></i>Add Service Group
                    </a>
                </div>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="card mt-3">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-bolt text-warning me-2"></i>Quick Links</h4>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <a href="services/index.php?is_package=1" class="list-group-item list-group-item-action">
                        <i class="fas fa-box text-success me-2"></i> View All Packages
                    </a>
                    <a href="services/index.php?app_booking=1" class="list-group-item list-group-item-action">
                        <i class="fas fa-mobile-alt text-primary me-2"></i> App-Enabled Services
                    </a>
                    <a href="services/add.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-plus text-info me-2"></i> Create New Service
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Services -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title"><i class="fas fa-stethoscope text-success me-2"></i>Services</h4>
                    <a href="services/add.php" class="btn btn-sm btn-success btn-round">
                        <i class="fas fa-plus"></i>
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($recent_services)): ?>
                        <div class="list-group-item text-center text-muted py-4">
                            <i class="fas fa-stethoscope fa-2x mb-2"></i>
                            <p class="mb-0">No services found</p>
                            <a href="services/add.php" class="btn btn-sm btn-success mt-2">Add First Service</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_services as $svc): ?>
                        <a href="services/edit.php?id=<?php echo $svc['id']; ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($svc['name']); ?></strong>
                                    <?php if ($svc['is_package']): ?>
                                        <span class="badge bg-success ms-1">Package</span>
                                    <?php endif; ?>
                                    <?php if ($svc['allow_app_booking']): ?>
                                        <span class="badge bg-primary ms-1"><i class="fas fa-mobile-alt"></i></span>
                                    <?php endif; ?>
                                    <br><small class="text-muted"><?php echo $svc['group_name'] ?: 'No group'; ?></small>
                                </div>
                                <div class="text-end">
                                    <strong><?php echo $default_currency; ?> <?php echo number_format($svc['fee_amount'], 0); ?></strong>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer text-center">
                <a href="services/index.php" class="btn btn-sm btn-outline-success">
                    <i class="fas fa-list me-1"></i> View All Services
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Hierarchy Explanation -->
<div class="row mt-3">
    <div class="col-12">
        <div class="card bg-light">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-sitemap me-2"></i>Service Hierarchy</h5>
                <div class="row text-center">
                    <div class="col-md-4">
                        <div class="p-3">
                            <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fas fa-building fa-lg"></i>
                            </div>
                            <h6 class="mt-2 mb-1">Divisions</h6>
                            <small class="text-muted">Laboratory, Radiology, Blood Bank, etc.</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3">
                            <div class="rounded-circle bg-info text-white d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fas fa-layer-group fa-lg"></i>
                            </div>
                            <h6 class="mt-2 mb-1">Service Groups</h6>
                            <small class="text-muted">Hematology, X-Ray, Blood Components, etc.</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3">
                            <div class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fas fa-stethoscope fa-lg"></i>
                            </div>
                            <h6 class="mt-2 mb-1">Services</h6>
                            <small class="text-muted">CBC, Chest X-Ray, Blood Transfusion, etc.</small>
                        </div>
                    </div>
                </div>
                <div class="text-center mt-2">
                    <i class="fas fa-arrow-right text-muted mx-3"></i>
                    <small class="text-muted">Divisions contain Service Groups, which contain individual Services or Packages</small>
                    <i class="fas fa-arrow-left text-muted mx-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>
