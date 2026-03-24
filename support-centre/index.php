<?php
/**
 * Support Centre Dashboard
 */
include '../includes/initial.php';

$pdo = getDatabaseConnection();

if (!hasPermission('admin.access')) {
    http_response_code(403);
    include '../403.php';
    exit;
}

// Get stats
$enquiry_stats = $pdo->query("
    SELECT 
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'contacted' THEN 1 ELSE 0 END) as contacted,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today,
        COUNT(*) as total
    FROM contact_enquiries
")->fetch(PDO::FETCH_ASSOC);

// Get recent enquiries
$recent_enquiries = $pdo->query("
    SELECT ce.*, d.name as department_name
    FROM contact_enquiries ce
    LEFT JOIN departments d ON ce.department_id = d.id
    ORDER BY ce.created_at DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Support Centre';
?>

<style>
.dashboard-card {
    border-radius: 15px;
    border: none;
    box-shadow: 0 2px 15px rgba(0,0,0,0.08);
    transition: transform 0.2s;
}
.dashboard-card:hover {
    transform: translateY(-3px);
}
.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}
.stat-icon.pending { background: #fef3c7; color: #f59e0b; }
.stat-icon.contacted { background: #dbeafe; color: #3b82f6; }
.stat-icon.completed { background: #d1fae5; color: #10b981; }
.stat-icon.today { background: #e0e7ff; color: #6366f1; }

.quick-link {
    display: flex;
    align-items: center;
    padding: 15px 20px;
    background: #fff;
    border-radius: 10px;
    border: 1px solid #e5e7eb;
    text-decoration: none;
    color: inherit;
    transition: all 0.2s;
}
.quick-link:hover {
    border-color: var(--primary);
    background: #f8fafc;
    color: inherit;
}
.quick-link i {
    font-size: 24px;
    margin-right: 15px;
    color: var(--primary);
}

.status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
}
.status-pending { background: #fef3c7; color: #92400e; }
.status-contacted { background: #dbeafe; color: #1e40af; }
.status-completed { background: #d1fae5; color: #065f46; }
.status-cancelled { background: #fee2e2; color: #991b1b; }
</style>

<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1"><i class="fas fa-headset text-primary me-2"></i>Support Centre</h4>
                    <p class="text-muted mb-0">Manage all patient support and enquiry services</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card dashboard-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon pending me-3">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <h3 class="mb-0"><?php echo $enquiry_stats['pending'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Pending Enquiries</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon contacted me-3">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div>
                        <h3 class="mb-0"><?php echo $enquiry_stats['contacted'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Contacted</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon completed me-3">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div>
                        <h3 class="mb-0"><?php echo $enquiry_stats['completed'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Completed</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card">
                <div class="card-body d-flex align-items-center">
                    <div class="stat-icon today me-3">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div>
                        <h3 class="mb-0"><?php echo $enquiry_stats['today'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Today's Enquiries</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Quick Links -->
        <div class="col-md-4">
            <div class="card dashboard-card">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0"><i class="fas fa-link me-2"></i>Quick Links</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="contact-enquiry/" class="quick-link">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <strong>Contact Enquiries</strong>
                                <br><small class="text-muted">Manage website contact requests</small>
                            </div>
                        </a>
                        <!-- Future modules can be added here -->
                        <!--
                        <a href="feedback/" class="quick-link">
                            <i class="fas fa-comments"></i>
                            <div>
                                <strong>Patient Feedback</strong>
                                <br><small class="text-muted">View patient feedback & reviews</small>
                            </div>
                        </a>
                        <a href="complaints/" class="quick-link">
                            <i class="fas fa-exclamation-circle"></i>
                            <div>
                                <strong>Complaints</strong>
                                <br><small class="text-muted">Handle patient complaints</small>
                            </div>
                        </a>
                        -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Enquiries -->
        <div class="col-md-8">
            <div class="card dashboard-card">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Contact Enquiries</h5>
                    <a href="contact-enquiry/" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recent_enquiries)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No enquiries yet</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Contact</th>
                                    <th>Department</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_enquiries as $enquiry): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($enquiry['name']); ?></strong>
                                    </td>
                                    <td>
                                        <i class="fas fa-phone text-success me-1"></i>
                                        <?php echo htmlspecialchars($enquiry['phone']); ?>
                                    </td>
                                    <td>
                                        <?php echo $enquiry['department_name'] ?: '<span class="text-muted">General</span>'; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $enquiry['status']; ?>">
                                            <?php echo ucfirst($enquiry['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo date('M d, h:i A', strtotime($enquiry['created_at'])); ?></small>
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
    </div>
</div>

