<?php
/**
 * Contact Enquiry Management - Support Centre
 * Handles all contact enquiries from website
 */
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

if (!hasPermission('admin.access')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

// Handle status update
if (isset($_POST['update_status'])) {
    $enquiry_id = (int)$_POST['enquiry_id'];
    $new_status = $_POST['new_status'];
    $notes = trim($_POST['notes'] ?? '');
    
    // Prepare update based on status
    $updates = ['status' => $new_status];
    
    if ($new_status == 'contacted') {
        $updates['contacted_notes'] = $notes;
        $updates['contacted_at'] = 'NOW()';
    } elseif ($new_status == 'completed') {
        $updates['completed_notes'] = $notes;
        $updates['completed_at'] = 'NOW()';
        // Ensure contacted_at is set if not already
        $updates['contacted_at'] = 'COALESCE(contacted_at, NOW())';
    }
    
    // Build query
    $sql = "UPDATE contact_enquiries SET ";
    $params = [];
    foreach ($updates as $field => $value) {
        if ($value === 'NOW()' || strpos($value, 'COALESCE') === 0) {
            $sql .= "$field = $value, ";
        } else {
            $sql .= "$field = ?, ";
            $params[] = $value;
        }
    }
    $sql = rtrim($sql, ', ') . " WHERE id = ?";
    $params[] = $enquiry_id;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    header('Location: index.php?msg=updated');
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM contact_enquiries WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: index.php?msg=deleted');
    exit;
}

// Filters
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

$where = "1=1";
$params = [];

if ($status_filter) {
    $where .= " AND ce.status = ?";
    $params[] = $status_filter;
}

if ($date_filter) {
    $where .= " AND DATE(ce.created_at) = ?";
    $params[] = $date_filter;
}

if ($search) {
    $where .= " AND (ce.name LIKE ? OR ce.phone LIKE ? OR ce.email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

// Get contact enquiries
$stmt = $pdo->prepare("
    SELECT ce.*, d.name as department_name,
           ce.contacted_notes, ce.contacted_at,
           ce.completed_notes, ce.completed_at
    FROM contact_enquiries ce
    LEFT JOIN departments d ON ce.department_id = d.id
    WHERE $where
    ORDER BY 
        CASE ce.status 
            WHEN 'pending' THEN 1 
            WHEN 'contacted' THEN 2 
            WHEN 'completed' THEN 3 
            WHEN 'cancelled' THEN 4 
        END,
        ce.created_at DESC
");
$stmt->execute($params);
$enquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$stats = $pdo->query("
    SELECT 
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'contacted' THEN 1 ELSE 0 END) as contacted,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        COUNT(*) as total
    FROM contact_enquiries
")->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'Contact Enquiries';
?>

<style>
/* Status Badges - Custom colors for enquiry statuses */
.status-badge {
    padding: 0.375rem 0.875rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.025em;
}
.status-pending { background: #fef3c7; color: #92400e; }
.status-contacted { background: #dbeafe; color: #1e40af; }
.status-completed { background: #d1fae5; color: #065f46; }
.status-cancelled { background: #fee2e2; color: #991b1b; }

/* Urgent row highlighting */
tr.urgent {
    border-left: 4px solid #ef4444;
    background: #fef2f2;
}

/* Contact actions button group */
.contact-actions {
    display: flex;
    gap: 0.375rem;
}
.contact-actions .btn {
    width: 32px;
    height: 32px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>

<!-- Page Header -->
<div class="page-header">
    <h3 class="fw-bold mb-3">Contact Enquiries</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="../../admin/dashboard.php"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="../index.php">Support Centre</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Contact Enquiries</a></li>
    </ul>
</div>

    <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php 
        switch($_GET['msg']) {
            case 'updated': echo 'Enquiry status updated successfully.'; break;
            case 'deleted': echo 'Enquiry deleted successfully.'; break;
        }
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

        <!-- Stats Cards -->
        <div class="row">
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Pending</p>
                                    <h4 class="card-title"><?php echo $stats['pending'] ?? 0; ?></h4>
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
                                    <i class="fas fa-phone"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Contacted</p>
                                    <h4 class="card-title"><?php echo $stats['contacted'] ?? 0; ?></h4>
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
                                    <i class="fas fa-check"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Completed</p>
                                    <h4 class="card-title"><?php echo $stats['completed'] ?? 0; ?></h4>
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
                                <div class="icon-big text-center icon-danger bubble-shadow-small">
                                    <i class="fas fa-times"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Cancelled</p>
                                    <h4 class="card-title"><?php echo $stats['cancelled'] ?? 0; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filter Enquiries</h4>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Name, phone, email..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="contacted" <?php echo $status_filter == 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="<?php echo $date_filter; ?>">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-filter me-1"></i>Filter
                        </button>
                        <a href="index.php" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Enquiries List -->
        <div class="card">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">All Enquiries (<?php echo count($enquiries); ?>)</div>
                    <div class="card-tools">
                        <a href="../index.php" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left me-1"></i>Back
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($enquiries)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-4x text-muted mb-3 d-block"></i>
                    <h5 class="text-secondary">No Enquiries Found</h5>
                    <p class="text-muted">No contact enquiries match your filter criteria.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Patient Details</th>
                                <th>Contact Info</th>
                                <th>Department</th>
                                <th>Preferred Time</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th width="120">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($enquiries as $enquiry): 
                            $is_urgent = ($enquiry['status'] == 'pending' && strtotime($enquiry['created_at']) < strtotime('-24 hours'));
                        ?>
                        <tr class="enquiry-row <?php echo $is_urgent ? 'urgent' : ''; ?>">
                            <td>
                                <strong><?php echo htmlspecialchars($enquiry['name']); ?></strong>
                                <?php if ($is_urgent): ?>
                                <span class="badge bg-danger ms-1" title="Pending over 24 hours">!</span>
                                <?php endif; ?>
                                <?php if ($enquiry['message']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($enquiry['message'], 0, 50)); ?><?php echo strlen($enquiry['message']) > 50 ? '...' : ''; ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="tel:<?php echo $enquiry['phone']; ?>" class="text-decoration-none">
                                    <i class="fas fa-phone text-success me-1"></i><?php echo htmlspecialchars($enquiry['phone']); ?>
                                </a>
                                <?php if ($enquiry['email']): ?>
                                <br><small><a href="mailto:<?php echo $enquiry['email']; ?>"><i class="fas fa-envelope text-muted me-1"></i><?php echo htmlspecialchars($enquiry['email']); ?></a></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo $enquiry['department_name'] ? htmlspecialchars($enquiry['department_name']) : '<span class="text-muted">General</span>'; ?>
                            </td>
                            <td>
                                <?php echo $enquiry['preferred_time'] ? htmlspecialchars($enquiry['preferred_time']) : '<span class="text-muted">Anytime</span>'; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $enquiry['status']; ?>">
                                    <?php echo ucfirst($enquiry['status']); ?>
                                </span>
                            </td>
                            <td>
                                <small>
                                    <?php echo date('M d, Y', strtotime($enquiry['created_at'])); ?>
                                    <br><?php echo date('h:i A', strtotime($enquiry['created_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <div class="contact-actions">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $enquiry['id']; ?>" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="tel:<?php echo $enquiry['phone']; ?>" class="btn btn-sm btn-outline-success" title="Call">
                                        <i class="fas fa-phone"></i>
                                    </a>
                                    <a href="?delete=<?php echo $enquiry['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this enquiry?')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Modals - Outside the table -->
        <?php foreach ($enquiries as $enquiry): ?>
        <div class="modal fade" id="viewModal<?php echo $enquiry['id']; ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="fas fa-envelope me-2"></i>Contact Enquiry Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3"><i class="fas fa-user me-1"></i>Contact Information</h6>
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td width="120"><strong>Name:</strong></td>
                                        <td><?php echo htmlspecialchars($enquiry['name']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Phone:</strong></td>
                                        <td>
                                            <a href="tel:<?php echo $enquiry['phone']; ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($enquiry['phone']); ?>
                                            </a>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td>
                                            <?php if ($enquiry['email']): ?>
                                            <a href="mailto:<?php echo $enquiry['email']; ?>"><?php echo htmlspecialchars($enquiry['email']); ?></a>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Department:</strong></td>
                                        <td><?php echo $enquiry['department_name'] ?: '<span class="text-muted">General</span>'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Preferred Time:</strong></td>
                                        <td><?php echo $enquiry['preferred_time'] ?: '<span class="text-muted">Anytime</span>'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Submitted:</strong></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($enquiry['created_at'])); ?></td>
                                    </tr>
                                    <?php if ($enquiry['contacted_at']): ?>
                                    <tr>
                                        <td><strong>Contacted:</strong></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($enquiry['contacted_at'])); ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3"><i class="fas fa-comment me-1"></i>Notes History</h6>
                                
                                <!-- Initial Message -->
                                <div class="mb-3">
                                    <strong class="d-block mb-1">Initial Message:</strong>
                                    <div class="p-2 bg-light rounded" style="min-height: 60px;">
                                        <?php echo $enquiry['message'] ? nl2br(htmlspecialchars($enquiry['message'])) : '<em class="text-muted">No message</em>'; ?>
                                    </div>
                                    <small class="text-muted"><i class="fas fa-clock me-1"></i><?php echo date('M d, Y h:i A', strtotime($enquiry['created_at'])); ?></small>
                                </div>
                                
                                <!-- Contacted Notes -->
                                <?php if ($enquiry['contacted_notes'] || $enquiry['status'] != 'pending'): ?>
                                <div class="mb-3">
                                    <strong class="d-block mb-1">Contacted Notes:</strong>
                                    <div class="p-2 bg-info bg-opacity-10 rounded" style="min-height: 60px;">
                                        <?php echo $enquiry['contacted_notes'] ? nl2br(htmlspecialchars($enquiry['contacted_notes'])) : '<em class="text-muted">No notes yet</em>'; ?>
                                    </div>
                                    <?php if ($enquiry['contacted_at']): ?>
                                    <small class="text-muted"><i class="fas fa-clock me-1"></i><?php echo date('M d, Y h:i A', strtotime($enquiry['contacted_at'])); ?></small>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Completed Notes -->
                                <?php if ($enquiry['completed_notes'] || $enquiry['status'] == 'completed'): ?>
                                <div class="mb-3">
                                    <strong class="d-block mb-1">Completed Notes:</strong>
                                    <div class="p-2 bg-success bg-opacity-10 rounded" style="min-height: 60px;">
                                        <?php echo $enquiry['completed_notes'] ? nl2br(htmlspecialchars($enquiry['completed_notes'])) : '<em class="text-muted">No notes yet</em>'; ?>
                                    </div>
                                    <?php if ($enquiry['completed_at']): ?>
                                    <small class="text-muted"><i class="fas fa-clock me-1"></i><?php echo date('M d, Y h:i A', strtotime($enquiry['completed_at'])); ?></small>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <form method="POST">
                            <input type="hidden" name="enquiry_id" value="<?php echo $enquiry['id']; ?>">
                            <div class="row">
                                <div class="col-md-4">
                                    <label class="form-label"><i class="fas fa-flag me-1"></i>Update Status</label>
                                    <select name="new_status" class="form-select">
                                        <option value="pending" <?php echo $enquiry['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="contacted" <?php echo $enquiry['status'] == 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                                        <option value="completed" <?php echo $enquiry['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo $enquiry['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label"><i class="fas fa-sticky-note me-1"></i>
                                        <span class="status-label">
                                            <?php 
                                            if ($enquiry['status'] == 'pending') echo 'Notes (will be saved when status changed)';
                                            elseif ($enquiry['status'] == 'contacted') echo 'Contacted Notes';
                                            elseif ($enquiry['status'] == 'completed') echo 'Completed Notes';
                                            else echo 'Notes';
                                            ?>
                                        </span>
                                    </label>
                                    <textarea name="notes" class="form-control" rows="3" placeholder="Add notes for this status..."><?php 
                                        if ($enquiry['status'] == 'contacted') echo htmlspecialchars($enquiry['contacted_notes'] ?? '');
                                        elseif ($enquiry['status'] == 'completed') echo htmlspecialchars($enquiry['completed_notes'] ?? '');
                                        else echo htmlspecialchars($enquiry['notes'] ?? '');
                                    ?></textarea>
                                    <small class="text-muted">Notes will be timestamped automatically when you update the status.</small>
                                </div>
                            </div>
                            <div class="mt-3 text-end">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" name="update_status" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>Update Status
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>