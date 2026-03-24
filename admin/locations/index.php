<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/core/auth.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header("Location: ../../auth/login.php");
    exit();
}

$pageTitle = "Location Management";
$currentPage = "administration";

// Get statistics
$pdo = getDatabaseConnection();

// Get countries count
$stmt = $pdo->query("SELECT COUNT(*) as total FROM countries");
$countries_stats = $stmt->fetch();

// Get provinces count
$stmt = $pdo->query("SELECT COUNT(*) as total FROM provinces");
$provinces_stats = $stmt->fetch();

// Get districts count
$stmt = $pdo->query("SELECT COUNT(*) as total FROM districts");
$districts_stats = $stmt->fetch();

// Get municipalities count
$stmt = $pdo->query("SELECT COUNT(*) as total FROM municipalities");
$municipalities_stats = $stmt->fetch();

// Get recent activities (last 10 location changes)
$stmt = $pdo->query("
    SELECT 'Country' as type, name, created_at, is_active FROM countries 
    UNION ALL
    SELECT 'Province' as type, province_name as name, NULL as created_at, 1 as is_active FROM provinces
    UNION ALL
    SELECT 'District' as type, district_name as name, NULL as created_at, 1 as is_active FROM districts
    UNION ALL
    SELECT 'Municipality' as type, municipality_name as name, NULL as created_at, 1 as is_active FROM municipalities
    ORDER BY created_at DESC LIMIT 10
");
$recent_activities = $stmt->fetchAll();

// Get location hierarchy overview
$stmt = $pdo->query("
    SELECT 
        c.name as country_name,
        COUNT(DISTINCT p.province_id) as provinces_count,
        COUNT(DISTINCT d.district_id) as districts_count,
        COUNT(DISTINCT m.municipality_id) as municipalities_count
    FROM countries c
    LEFT JOIN provinces p ON c.id = p.country_id
    LEFT JOIN districts d ON p.province_id = d.province_id
    LEFT JOIN municipalities m ON d.district_id = m.district_id
    GROUP BY c.id, c.name
    ORDER BY c.name
");
$location_hierarchy = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - MyMediQ</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/kaiadmin.min.css">
</head>
<body>

<div class="container-fluid">
    <div class="page-inner">
        <!-- Page Header -->
        <div class="page-header">
            <h3 class="fw-bold mb-3">Location Management Dashboard</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home">
                    <a href="../../index.php">
                        <i class="icon-home"></i>
                    </a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="../index.php">Administration</a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="#">Location Setup</a>
                </li>
            </ul>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
            <?php if (hasPermission('countries_view')): ?>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-primary bubble-shadow-small">
                                    <i class="fas fa-globe"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Countries</p>
                                    <h4 class="card-title"><?php echo $countries_stats['active']; ?>/<?php echo $countries_stats['total']; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (hasPermission('states_view')): ?>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-info bubble-shadow-small">
                                    <i class="fas fa-map"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Provinces</p>
                                    <h4 class="card-title"><?php echo $provinces_stats['total']; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Districts</p>
                                    <h4 class="card-title"><?php echo $districts_stats['total']; ?></h4>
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
                                    <i class="fas fa-city"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Municipalities</p>
                                    <h4 class="card-title"><?php echo $municipalities_stats['total']; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Quick Actions</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <a href="countries.php" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-globe mb-2"></i><br>
                                    Manage Countries
                                </a>
                            </div>

                            <div class="col-md-3 mb-3">
                                <a href="provinces.php" class="btn btn-info btn-lg w-100">
                                    <i class="fas fa-map mb-2"></i><br>
                                    Manage Provinces
                                </a>
                            </div>

                            <div class="col-md-3 mb-3">
                                <a href="districts.php" class="btn btn-warning btn-lg w-100">
                                    <i class="fas fa-map-marker-alt mb-2"></i><br>
                                    Manage Districts
                                </a>
                            </div>

                            <div class="col-md-3 mb-3">
                                <a href="municipalities.php" class="btn btn-success btn-lg w-100">
                                    <i class="fas fa-city mb-2"></i><br>
                                    Manage Municipalities
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Location Hierarchy Overview -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Location Hierarchy Overview</h4>
                    </div>
                    <div class="card-body">
                        <?php if (empty($location_hierarchy)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-map-marked-alt fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Location Data Available</h5>
                                <p class="text-muted">Start by adding countries, then states and municipalities.</p>
                                <?php if (hasPermission('countries_manage')): ?>
                                    <a href="countries.php" class="btn btn-primary">Add Countries</a>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Country</th>
                                            <th>Provinces</th>
                                            <th>Municipalities</th>
                                            <th>Mapped Counters</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($location_hierarchy as $country): ?>
                                            <tr>
                                                <td>
                                                    <i class="fas fa-globe me-2 text-primary"></i>
                                                    <strong><?php echo htmlspecialchars($country['country_name']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge badge-info"><?php echo $country['states_count']; ?> states</span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-warning"><?php echo $country['municipalities_count']; ?> municipalities</span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-success"><?php echo $country['counters_count']; ?> counters</span>
                                                </td>
                                                <td>
                                                    <?php if (hasPermission('states_view')): ?>
                                                        <a href="provinces.php?country_id=<?php echo array_search($country['country_name'], array_column($location_hierarchy, 'country_name')) + 1; ?>" 
                                                           class="btn btn-sm btn-outline-primary">View Details</a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Recent Activities</h4>
                    </div>
                    <div class="card-body pb-0">
                        <?php if (empty($recent_activities)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-history fa-2x text-muted mb-2"></i>
                                <p class="text-muted">No recent activities</p>
                            </div>
                        <?php else: ?>
                            <div class="d-flex">
                                <ul class="nav nav-pills nav-secondary nav-pills-no-bd" id="pills-tab" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" id="pills-today" data-bs-toggle="pill" href="#pills-timeline" role="tab" aria-selected="true">Timeline</a>
                                    </li>
                                </ul>
                            </div>
                            <div class="tab-content mt-2 mb-3" id="pills-tabContent">
                                <div class="tab-pane fade show active" id="pills-timeline" role="tabpanel">
                                    <?php foreach ($recent_activities as $activity): ?>
                                        <div class="d-flex">
                                            <div class="flex-shrink-0">
                                                <?php
                                                $icon = 'fa-plus';
                                                $color = 'text-success';
                                                switch ($activity['type']) {
                                                    case 'Country':
                                                        $icon = 'fa-globe';
                                                        $color = 'text-primary';
                                                        break;
                                                    case 'State':
                                                        $icon = 'fa-map';
                                                        $color = 'text-info';
                                                        break;
                                                    case 'Municipality':
                                                        $icon = 'fa-city';
                                                        $color = 'text-warning';
                                                        break;
                                                }
                                                ?>
                                                <i class="fas <?php echo $icon; ?> <?php echo $color; ?>"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($activity['name']); ?></h6>
                                                <p class="text-muted mb-1">
                                                    <small>
                                                        <?php echo $activity['type']; ?> added
                                                        <?php if (!$activity['is_active']): ?>
                                                            <span class="badge badge-danger ms-1">Inactive</span>
                                                        <?php endif; ?>
                                                    </small>
                                                </p>
                                                <p class="text-muted mb-2"><small><?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?></small></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Help Section -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Location Management Guide</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6><i class="fas fa-info-circle text-primary"></i> Getting Started</h6>
                                <ol>
                                    <li>Start by adding <strong>Countries</strong> where your organization operates</li>
                                    <li>Add <strong>Provinces</strong> within each country</li>
                                    <li>Add <strong>Municipalities</strong> (cities, districts, etc.) within each state</li>
                                    <li>Map your <strong>Service Counters</strong> to specific locations</li>
                                </ol>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-lightbulb text-warning"></i> Best Practices</h6>
                                <ul>
                                    <li>Use standard geographical names and codes</li>
                                    <li>Keep location hierarchy consistent</li>
                                    <li>Map counters to the most specific location possible</li>
                                    <li>Regularly review and update location data</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/core/jquery-3.7.1.min.js"></script>
<script src="../../assets/js/core/bootstrap.min.js"></script>
<script src="../../assets/js/plugin/datatables/datatables.min.js"></script>
</body>
</html>


