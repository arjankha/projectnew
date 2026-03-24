<?php
$title = "Purchase Requests";
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$db = getDatabaseConnection();

// Filter parameters
$status_filter = $_GET['status'] ?? '';
$department_filter = $_GET['department'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where = ["1=1"];
$params = [];

if ($status_filter) {
    $where[] = "pr.status = ?";
    $params[] = $status_filter;
}

if ($department_filter) {
    $where[] = "pr.department_id = ?";
    $params[] = $department_filter;
}

if ($search) {
    $where[] = "(pr.request_number LIKE ? OR pr.title LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = implode(' AND ', $where);

// Count total
$count_sql = "SELECT COUNT(*) FROM purchase_requests pr WHERE $where_clause";
$stmt = $db->prepare($count_sql);
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_pages = ceil($total / $limit);

// Fetch requests
$sql = "SELECT pr.*, d.name as department_name,
               (SELECT COUNT(*) FROM purchase_request_items WHERE request_id = pr.id) as item_count
        FROM purchase_requests pr
        LEFT JOIN departments d ON pr.department_id = d.id
        WHERE $where_clause
        ORDER BY pr.created_at DESC
        LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get departments for filter
$departments = $db->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Status counts
$status_counts = [];
$status_sql = "SELECT status, COUNT(*) as cnt FROM purchase_requests GROUP BY status";
foreach ($db->query($status_sql) as $row) {
    $status_counts[$row['status']] = $row['cnt'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> - MyMedIQ</title>
    <link rel="stylesheet" href="<?= asset('bundles/libscss.bundle.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/theme.min.css') ?>">
    <style>
        .status-badge {
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 4px;
            font-weight: 500;
        }
        .status-draft { background: #e9ecef; color: #495057; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        .status-ordered { background: #cce5ff; color: #004085; }
        .status-received { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f5c6cb; color: #721c24; }
        .priority-badge {
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 3px;
        }
        .priority-low { background: #e9ecef; color: #6c757d; }
        .priority-medium { background: #fff3cd; color: #856404; }
        .priority-high { background: #ffe0b2; color: #e65100; }
        .priority-urgent { background: #ffcdd2; color: #c62828; }
        .filter-tabs .nav-link {
            color: #6c757d;
            border: none;
            padding: 8px 16px;
        }
        .filter-tabs .nav-link.active {
            color: #2196f3;
            border-bottom: 2px solid #2196f3;
            background: transparent;
        }
    </style>
</head>
<body class="font-montserrat">
    <div id="main_content">
        <?php include '../../includes/header.php'; ?>
        <?php include '../../includes/top_navbar.php'; ?>
        
        <div class="container-fluid py-4">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= url('resource-management/') ?>">Resource Management</a></li>
                    <li class="breadcrumb-item active">Purchase Requests</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Purchase Requests</h4>
                <div class="d-flex gap-2">
                    <a href="<?= url('resource-management/procurement/purchase-entry.php') ?>" class="btn btn-success">
                        <i class="fas fa-cart-plus me-1"></i> Direct Purchase Entry
                    </a>
                    <a href="<?= url('resource-management/procurement/request.php') ?>" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> New Request
                    </a>
                </div>
            </div>

            <!-- Status Tabs -->
            <ul class="nav filter-tabs mb-3">
                <li class="nav-item">
                    <a class="nav-link <?= !$status_filter ? 'active' : '' ?>" href="?">
                        All <span class="badge bg-secondary"><?= $total ?></span>
                    </a>
                </li>
                <?php 
                $statuses = ['draft', 'pending', 'approved', 'ordered', 'received', 'rejected', 'cancelled'];
                foreach ($statuses as $s): 
                    $cnt = $status_counts[$s] ?? 0;
                    if ($cnt > 0):
                ?>
                <li class="nav-item">
                    <a class="nav-link <?= $status_filter === $s ? 'active' : '' ?>" href="?status=<?= $s ?>">
                        <?= ucfirst($s) ?> <span class="badge bg-secondary"><?= $cnt ?></span>
                    </a>
                </li>
                <?php endif; endforeach; ?>
            </ul>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body py-3">
                    <form method="GET" class="row g-3 align-items-end">
                        <?php if ($status_filter): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
                        <?php endif; ?>
                        
                        <div class="col-md-3">
                            <label class="form-label">Department</label>
                            <select name="department" class="form-select">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= $department_filter == $d['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Request number or title..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="col-md-auto">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i> Filter
                            </button>
                            <a href="<?= url('resource-management/procurement/') ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i> Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Requests Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Request #</th>
                                    <th>Title</th>
                                    <th>Department</th>
                                    <th>Items</th>
                                    <th>Est. Amount</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th width="120">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                        No purchase requests found
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($requests as $r): ?>
                                <tr>
                                    <td>
                                        <a href="<?= url('resource-management/procurement/view.php?id=' . $r['id']) ?>" class="fw-bold">
                                            <?= htmlspecialchars($r['request_number']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars($r['title']) ?></td>
                                    <td><?= htmlspecialchars($r['department_name'] ?? '-') ?></td>
                                    <td><span class="badge bg-secondary"><?= $r['item_count'] ?></span></td>
                                    <td>
                                        <?php if ($r['total_estimated']): ?>
                                        Rs. <?= number_format($r['total_estimated'], 2) ?>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="priority-badge priority-<?= $r['priority'] ?>">
                                            <?= ucfirst($r['priority']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $r['status'] ?>">
                                            <?= ucfirst($r['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= url('resource-management/procurement/view.php?id=' . $r['id']) ?>" 
                                               class="btn btn-outline-primary" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if (in_array($r['status'], ['draft', 'pending'])): ?>
                                            <a href="<?= url('resource-management/procurement/edit.php?id=' . $r['id']) ?>" 
                                               class="btn btn-outline-secondary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php endif; ?>
                                            <?php if ($r['status'] === 'approved'): ?>
                                            <a href="<?= url('resource-management/procurement/grn.php?request_id=' . $r['id']) ?>" 
                                               class="btn btn-outline-success" title="Create GRN">
                                                <i class="fas fa-truck"></i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php if ($total_pages > 1): ?>
                <div class="card-footer">
                    <nav>
                        <ul class="pagination justify-content-center mb-0">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page - 1 ?>&status=<?= urlencode($status_filter) ?>&department=<?= urlencode($department_filter) ?>&search=<?= urlencode($search) ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&status=<?= urlencode($status_filter) ?>&department=<?= urlencode($department_filter) ?>&search=<?= urlencode($search) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page + 1 ?>&status=<?= urlencode($status_filter) ?>&department=<?= urlencode($department_filter) ?>&search=<?= urlencode($search) ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="<?= asset('bundles/libsjs.bundle.js') ?>"></script>
    <script src="<?= asset('js/theme.min.js') ?>"></script>
</body>
</html>
