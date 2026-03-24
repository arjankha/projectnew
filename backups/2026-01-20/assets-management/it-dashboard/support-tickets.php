<?php
// assets-management/it-dashboard/support-tickets.php
session_start();
require_once '../../config/config.php';
require_once '../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$success_message = '';
$error_message = '';

// Flash messages from session
if (isset($_SESSION['flash_success'])) {
    $success_message = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error_message = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Check for setup success message
if (isset($_GET['setup']) && $_GET['setup'] === 'success') {
    $success_message = 'Support tickets system has been set up successfully!';
}

// Add date range filter variables
$default_date = date('Y-m-d');
$date_from = $_GET['date_from'] ?? $default_date;
$date_to = $_GET['date_to'] ?? $default_date;

try {
    $pdo = getDatabaseConnection();
    
    // Check if support_tickets table exists
    try {
        $table_check = $pdo->query("SHOW TABLES LIKE 'support_tickets'");
        if ($table_check->rowCount() == 0) {
            // Redirect to setup page if table doesn't exist
            header('Location: setup-support-tickets.php');
            exit;
        }
        
        // Additional check - try to query the table structure
        $pdo->query("SELECT 1 FROM support_tickets LIMIT 1");
    } catch (Exception $table_e) {
        // Table doesn't exist or has issues, redirect to setup
        header('Location: setup-support-tickets.php');
        exit;
    }
    
    // Handle ticket status updates
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ticket'])) {
        $ticket_id = $_POST['ticket_id'];

        // First, check if the ticket is already closed
        $check_stmt = $pdo->prepare("SELECT status FROM support_tickets WHERE id = ?");
        $check_stmt->execute([$ticket_id]);
        $current_ticket = $check_stmt->fetch();

        if ($current_ticket && $current_ticket['status'] === 'closed') {
            $error_message = "Cannot update a closed ticket. The ticket has already been resolved and locked.";
        } else {
            $status = $_POST['status'];
            $resolution_notes = trim($_POST['resolution_notes'] ?? '');
            $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null;
            $current_user_id = $_SESSION['user_id']; // Make sure this is set at login
            
            $response_date = !empty($_POST['response_date']) ? $_POST['response_date'] : null;
            $problem_type = trim($_POST['problem_type'] ?? '');
            $initial_diagnosis = trim($_POST['initial_diagnosis'] ?? '');
            $work_done = trim($_POST['work_done'] ?? '');
            $spare_parts_used = trim($_POST['spare_parts_used'] ?? '');
            $spare_parts_required = trim($_POST['spare_parts_required'] ?? '');
            $action_taken_if_not_solved = trim($_POST['action_taken_if_not_solved'] ?? '');
            
            $update_sql = "UPDATE support_tickets SET status = ?, assigned_to = ?, response_date = ?, problem_type = ?, initial_diagnosis = ?, work_done = ?, spare_parts_used = ?, spare_parts_required = ?, action_taken_if_not_solved = ?";
            $params = [$status, $assigned_to, $response_date, $problem_type, $initial_diagnosis, $work_done, $spare_parts_used, $spare_parts_required, $action_taken_if_not_solved];
            
            if (!empty($resolution_notes)) {
                $update_sql .= ", resolution_notes = ?";
                $params[] = $resolution_notes;
            }
            
            if ($status === 'resolved' || $status === 'closed') {
                $update_sql .= ", resolved_at = NOW(), resolved_by = ?";
                $params[] = $_SESSION['user_id'];
            }
            
            $update_sql .= ", updated_at = NOW() WHERE id = ?";
            $params[] = $ticket_id;
            
            $update_stmt = $pdo->prepare($update_sql);
            if ($update_stmt->execute($params)) {
                $success_message = "Ticket updated successfully!";
            } else {
                $error_message = "Failed to update ticket.";
            }
        }
        
        // Redirect to prevent form resubmission
        if (isset($success_message) && $success_message) {
            $_SESSION['flash_success'] = $success_message;
        }
        if (isset($error_message) && $error_message) {
            $_SESSION['flash_error'] = $error_message;
        }
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    // Handle attending a ticket
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attend_ticket'])) {
        $ticket_id = $_POST['ticket_id'];
        $attending_user_id = $_SESSION['user_id'];

        $ticket_to_notify = null;
        $user_name_to_notify = null;

        try {
            $pdo->beginTransaction();

            // Fetch attending user's name
            $user_stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
            $user_stmt->execute([$attending_user_id]);
            $attending_user = $user_stmt->fetch();
            if (!$attending_user) {
                throw new Exception("Attending user not found.");
            }
            $user_name_to_notify = $attending_user['full_name'];

            // Check if ticket is open and unassigned, and lock it
            $ticket_stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE id = ? FOR UPDATE");
            $ticket_stmt->execute([$ticket_id]);
            $ticket = $ticket_stmt->fetch();

            if ($ticket && $ticket['status'] === 'open' && empty($ticket['assigned_to'])) {
                $update_stmt = $pdo->prepare("UPDATE support_tickets SET status = 'in_progress', assigned_to = ?, response_date = NOW(), updated_at = NOW() WHERE id = ?");
                if ($update_stmt->execute([$attending_user_id, $ticket_id])) {
                    $pdo->commit();
                    $ticket_to_notify = $ticket;
                    $success_message = "You are now attending to ticket " . htmlspecialchars($ticket['ticket_number']) . ". An email will be sent to the reporter.";
                } else {
                    $pdo->rollBack();
                    $error_message = "Failed to update the ticket.";
                }
            } else {
                $pdo->rollBack();
                $error_message = "This ticket is already assigned, not open, or does not exist.";
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = "Error: " . $e->getMessage();
        }

        // Send email outside of transaction
        if ($ticket_to_notify && $user_name_to_notify) {
            sendTicketAttendedNotification($pdo, $ticket_to_notify, $user_name_to_notify);
        }
        
        // Redirect to prevent form resubmission
        if (isset($success_message) && $success_message) {
            $_SESSION['flash_success'] = $success_message;
        }
        if (isset($error_message) && $error_message) {
            $_SESSION['flash_error'] = $error_message;
        }
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    
    // Get filter parameters
    $status_filter = $_GET['status'] ?? 'open';
    $priority_filter = $_GET['priority'] ?? 'all';
    $search = trim($_GET['search'] ?? '');
    
    // Build query with filters
    $where_conditions = [];
    $query_params = [];
    
    if ($status_filter !== 'all') {
        $where_conditions[] = "st.status = ?";
        $query_params[] = $status_filter;
    }
    
    if ($priority_filter !== 'all') {
        $where_conditions[] = "st.priority = ?";
        $query_params[] = $priority_filter;
    }
    
    if (!empty($search)) {
        $where_conditions[] = "(st.ticket_number LIKE ? OR st.title LIKE ? OR st.asset_tag LIKE ? OR st.reporter_name LIKE ?)";
        $search_param = "%$search%";
        $query_params = array_merge($query_params, [$search_param, $search_param, $search_param, $search_param]);
    }
    
    if (!empty($date_from) && !empty($date_to)) {
        $where_conditions[] = "DATE(st.created_at) BETWEEN ? AND ?";
        $query_params[] = $date_from;
        $query_params[] = $date_to;
    }
    
    // Add join to assets table in the tickets query and filter for IT assets
    $where_conditions[] = "a.is_it_assets = 1";
    
    $where_clause = '';
    if (!empty($where_conditions)) {
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    }
    
    // Get tickets
    $tickets_sql = "
        SELECT st.*, u.full_name as assigned_name, ru.full_name as resolved_by_name
        FROM support_tickets st
        LEFT JOIN users u ON st.assigned_to = u.id
        LEFT JOIN users ru ON st.resolved_by = ru.id
        LEFT JOIN assets a ON st.asset_id = a.id
        $where_clause
        ORDER BY 
            CASE st.priority 
                WHEN 'Critical' THEN 1 
                WHEN 'High' THEN 2 
                WHEN 'Medium' THEN 3 
                WHEN 'Low' THEN 4 
            END,
            st.created_at DESC
    ";
    
    $tickets_stmt = $pdo->prepare($tickets_sql);
    $tickets_stmt->execute($query_params);
    $tickets = $tickets_stmt->fetchAll();
    
    // Get users for assignment dropdown
    $users_stmt = $pdo->prepare("SELECT id, full_name FROM users ORDER BY full_name");
    $users_stmt->execute();
    $users = $users_stmt->fetchAll();
    
    // Get ticket statistics (with error handling)
    $stats = ['total' => 0, 'open' => 0, 'in_progress' => 0, 'resolved' => 0, 'closed' => 0, 'critical' => 0, 'high' => 0];
    try {
        $stats_stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total,
                COUNT(CASE WHEN status = 'open' THEN 1 END) as open,
                COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress,
                COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved,
                COUNT(CASE WHEN status = 'closed' THEN 1 END) as closed,
                COUNT(CASE WHEN priority = 'Critical' THEN 1 END) as critical,
                COUNT(CASE WHEN priority = 'High' THEN 1 END) as high
            FROM support_tickets
        ");
        $stats_stmt->execute();
        $stats = $stats_stmt->fetch();
    } catch (Exception $stats_e) {
        // Redirect only if the table truly does not exist (SQLSTATE 42S02)
        if ($stats_e->getCode() === '42S02') {
            header('Location: setup-support-tickets.php');
            exit;
        }
        // Otherwise, keep default stats and continue displaying the page
    }
    
} catch (Exception $e) {
    // Redirect only if the table truly does not exist (SQLSTATE 42S02)
    if ($e->getCode() === '42S02') {
        header('Location: setup-support-tickets.php');
        exit;
    }

    // For other database errors, keep the user on the page and show an error message
    $error_message = "Database error: " . $e->getMessage();
    $tickets = [];
    $users = [];
    $stats = ['total' => 0, 'open' => 0, 'in_progress' => 0, 'resolved' => 0, 'closed' => 0, 'critical' => 0, 'high' => 0];
}

function getSmtpConfig($pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT setting_key, setting_value 
            FROM system_settings 
            WHERE setting_key IN ('smtp_host', 'smtp_port', 'smtp_security', 'smtp_username', 'smtp_password', 'smtp_from_email', 'smtp_from_name', 'smtp_enabled')
        ");
        $stmt->execute();
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        if (empty($settings['smtp_host']) || !isset($settings['smtp_enabled']) || $settings['smtp_enabled'] != '1') {
            return null;
        }
        
        return [
            'host' => $settings['smtp_host'] ?? '',
            'port' => (int)($settings['smtp_port'] ?? 587),
            'username' => $settings['smtp_username'] ?? '',
            'password' => $settings['smtp_password'] ?? '',
            'security' => $settings['smtp_security'] ?? 'tls',
            'from_email' => $settings['smtp_from_email'] ?? '',
            'from_name' => $settings['smtp_from_name'] ?? 'MyMediQ HMIS',
            'enabled' => (bool)($settings['smtp_enabled'] ?? false)
        ];
    } catch (Exception $e) {
        error_log("Error getting SMTP config: " . $e->getMessage());
        return null;
    }
}

function sendActualEmail($smtp_config, $to_email, $subject, $body_html) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $smtp_config['host'];
        $mail->Port = $smtp_config['port'];

        if (!empty($smtp_config['username'])) {
            $mail->SMTPAuth = true;
            $mail->Username = $smtp_config['username'];
            $mail->Password = $smtp_config['password'];
        } else {
            $mail->SMTPAuth = false;
        }

        if (!empty($smtp_config['security']) && in_array(strtolower($smtp_config['security']), ['tls', 'ssl'])) {
             $mail->SMTPSecure = strtolower($smtp_config['security']);
        }

        $mail->setFrom($smtp_config['from_email'], $smtp_config['from_name']);
        $mail->addAddress($to_email);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body_html;
        $mail->AltBody = strip_tags($body_html);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

function sendTicketAttendedNotification($pdo, $ticket, $attending_user_name) {
    try {
        $smtp_config = getSmtpConfig($pdo);
        if (!$smtp_config || !$smtp_config['enabled']) {
            error_log("SMTP is not configured or enabled for ticket attended notification.");
            return;
        }

        // Notify reporter
        $reporter_email = $ticket['reporter_email'];
        if (filter_var($reporter_email, FILTER_VALIDATE_EMAIL)) {
            list($subject, $body) = createTicketAttendedEmailTemplateForReporter($ticket, $attending_user_name, $ticket['reporter_name']);
            sendActualEmail($smtp_config, $reporter_email, $subject, $body);
        }

        // Notify IT staff
        $stmt = $pdo->prepare("SELECT email, full_name FROM users WHERE is_it = 1 AND active = 1 AND email IS NOT NULL AND email != ''");
        $stmt->execute();
        $it_staff = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($it_staff)) {
            error_log("No IT staff recipients found for ticket attended notification.");
            return;
        }
        
        list($subject_for_it, $body_for_it) = createTicketAttendedEmailTemplateForIT($ticket, $attending_user_name);

        foreach ($it_staff as $staff_member) {
            $subject_filled = str_replace('{recipient_name}', htmlspecialchars($staff_member['full_name']), $subject_for_it);
            $body_filled = str_replace('{recipient_name}', htmlspecialchars($staff_member['full_name']), $body_for_it);
            sendActualEmail($smtp_config, $staff_member['email'], $subject_filled, $body_filled);
        }
        
    } catch (Exception $e) {
        error_log("Ticket attended notification error: " . $e->getMessage());
    }
}

function createTicketAttendedEmailTemplateForReporter($ticket, $attending_user_name, $recipient_name) {
    $subject = "Update on your IT Support Ticket [" . htmlspecialchars($ticket['ticket_number']) . "]";
    $ticket_url = BASE_URL . "/public_view/asset-view.php?tag=" . urlencode($ticket['asset_tag']);
    
    $body = "
        <div style='font-family: Arial, sans-serif; color: #333; max-width: 600px; margin: auto; border: 1px solid #ddd; border-radius: 10px; overflow: hidden;'>
            <div style='background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; padding: 20px; text-align: center;'>
                <h2 style='margin: 0;'>IT Support Ticket Update</h2>
            </div>
            <div style='padding: 20px;'>
                <p>Hello " . htmlspecialchars($recipient_name) . ",</p>
                <p>This is an update on your support ticket regarding the asset <strong>" . htmlspecialchars($ticket['asset_name']) . "</strong> (Tag: " . htmlspecialchars($ticket['asset_tag']) . ").</p>
                <p>Our IT support staff, <strong>" . htmlspecialchars($attending_user_name) . "</strong>, is now attending to your request.</p>
                <p>The ticket status has been updated to 'In Progress'. We will keep you updated on the progress.</p>
                <div style='background: #f8f9fa; border: 1px solid #ddd; padding: 15px; border-radius: 5px; margin-bottom: 20px;'>
                    <h4 style='margin-top: 0; color: #007bff;'>Ticket Details</h4>
                    <p><strong>Ticket Number:</strong> " . htmlspecialchars($ticket['ticket_number']) . "</p>
                    <p><strong>Title:</strong> " . htmlspecialchars($ticket['title']) . "</p>
                </div>
                <div style='text-align: center;'>
                     <a href='" . $ticket_url . "' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>View Ticket / Asset Details</a>
                </div>
            </div>
            <div style='background: #f8f9fa; padding: 10px; text-align: center; font-size: 12px; color: #666;'>
                This is an automated notification from " . APP_NAME . ".
            </div>
        </div>
    ";
    
    return [$subject, $body];
}

function createTicketAttendedEmailTemplateForIT($ticket, $attending_user_name) {
    $subject = "Ticket [" . htmlspecialchars($ticket['ticket_number']) . "] has been assigned to " . htmlspecialchars($attending_user_name);
    $ticket_url = BASE_URL . "/assets-management/it-dashboard/support-tickets.php?search=" . urlencode($ticket['ticket_number']);
    
    $body = "
        <div style='font-family: Arial, sans-serif; color: #333; max-width: 600px; margin: auto; border: 1px solid #ddd; border-radius: 10px; overflow: hidden;'>
            <div style='background: linear-gradient(135deg, #6c757d 0%, #343a40 100%); color: white; padding: 20px; text-align: center;'>
                <h2 style='margin: 0;'>IT Ticket Assignment Notification</h2>
            </div>
            <div style='padding: 20px;'>
                <p>Hello {recipient_name},</p>
                <p>This is an automated notification to inform you that the support ticket <strong>" . htmlspecialchars($ticket['ticket_number']) . "</strong> has been assigned.</p>
                <p><strong>" . htmlspecialchars($attending_user_name) . "</strong> has taken ownership of this ticket and will be handling it.</p>
                <table style='width: 100%; border-collapse: collapse; margin-bottom: 20px;'>
                    <tr style='background: #f8f9fa;'><td style='padding: 10px; border: 1px solid #ddd; font-weight: bold;'>Ticket Number:</td><td style='padding: 10px; border: 1px solid #ddd;'>" . htmlspecialchars($ticket['ticket_number']) . "</td></tr>
                    <tr><td style='padding: 10px; border: 1px solid #ddd; font-weight: bold;'>Title:</td><td style='padding: 10px; border: 1px solid #ddd;'>" . htmlspecialchars($ticket['title']) . "</td></tr>
                    <tr style='background: #f8f9fa;'><td style='padding: 10px; border: 1px solid #ddd; font-weight: bold;'>Assigned To:</td><td style='padding: 10px; border: 1px solid #ddd;'>" . htmlspecialchars($attending_user_name) . "</td></tr>
                    <tr><td style='padding: 10px; border: 1px solid #ddd; font-weight: bold;'>Reporter:</td><td style='padding: 10px; border: 1px solid #ddd;'>" . htmlspecialchars($ticket['reporter_name']) . "</td></tr>
                </table>
                <div style='text-align: center;'>
                     <a href='" . $ticket_url . "' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>View Ticket in Dashboard</a>
                </div>
            </div>
            <div style='background: #f8f9fa; padding: 10px; text-align: center; font-size: 12px; color: #666;'>
                This is an automated notification from " . APP_NAME . ".
            </div>
        </div>
    ";
    
    return [$subject, $body];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Tickets - IT Dashboard</title>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo url('assets/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('assets/css/plugins.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('assets/css/kaiadmin.min.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }
        .stats-card .stats-icon {
            font-size: 1.5rem;
            opacity: 0.7;
        }
        .stats-card .stats-number {
            font-size: 1.1rem;
            font-weight: bold;
            margin: 0.25rem 0;
        }
        .stats-card .stats-label {
            opacity: 0.8;
            font-size: 0.8rem;
        }
        .ticket-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
            overflow: hidden;
            transition: transform 0.2s ease;
        }
        .ticket-card:hover {
            transform: translateY(-2px);
        }
        .ticket-header {
            padding: 1rem;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
        .ticket-body {
            padding: 1rem;
        }
        .ticket-number {
            font-weight: bold;
            color: #007bff;
            font-size: 1.1rem;
        }
        .ticket-title {
            font-weight: 600;
            color: #333;
            margin: 0.5rem 0;
        }
        .priority-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .priority-critical { background: #f8d7da; color: #721c24; }
        .priority-high { background: #fff3cd; color: #856404; }
        .priority-medium { background: #d1ecf1; color: #0c5460; }
        .priority-low { background: #d4edda; color: #155724; }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-open { background: #fff3cd; color: #856404; }
        .status-in_progress { background: #d1ecf1; color: #0c5460; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-closed { background: #e2e3e5; color: #6c757d; }
        .filter-section {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .ticket-meta {
            font-size: 0.9rem;
            color: #666;
            margin-top: 0.5rem;
        }
        .ticket-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        .modal-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Include sidebar -->
        <?php include '../../includes/sidebar.php'; ?>
        
        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-headset me-2 text-primary"></i>Support Tickets
                            </h3>
                            <h6 class="op-7 mb-2">Manage IT support requests and incidents</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="index.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                            </a>
                            <button class="btn btn-info btn-round" onclick="window.print()">
                                <i class="fas fa-print me-2"></i>Print Report
                            </button>
                        </div>
                    </div>

                    <!-- Success/Error Messages -->
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                            <div class="stats-card text-center">
                                <div class="stats-icon">
                                    <i class="fas fa-ticket-alt"></i>
                                </div>
                                <div class="stats-number"><?php echo $stats['total']; ?></div>
                                <div class="stats-label">Total Tickets</div>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                            <div class="stats-card text-center" style="background: linear-gradient(135deg, #ffc107 0%, #ff8f00 100%);">
                                <div class="stats-icon">
                                    <i class="fas fa-folder-open"></i>
                                </div>
                                <div class="stats-number"><?php echo $stats['open']; ?></div>
                                <div class="stats-label">Open</div>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                            <div class="stats-card text-center" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);">
                                <div class="stats-icon">
                                    <i class="fas fa-cog"></i>
                                </div>
                                <div class="stats-number"><?php echo $stats['in_progress']; ?></div>
                                <div class="stats-label">In Progress</div>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                            <div class="stats-card text-center" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                                <div class="stats-icon">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="stats-number"><?php echo $stats['resolved']; ?></div>
                                <div class="stats-label">Resolved</div>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                            <div class="stats-card text-center" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);">
                                <div class="stats-icon">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div class="stats-number"><?php echo $stats['critical']; ?></div>
                                <div class="stats-label">Critical</div>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                            <div class="stats-card text-center" style="background: linear-gradient(135deg, #fd7e14 0%, #e55a00 100%);">
                                <div class="stats-icon">
                                    <i class="fas fa-arrow-up"></i>
                                </div>
                                <div class="stats-number"><?php echo $stats['high']; ?></div>
                                <div class="stats-label">High Priority</div>
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="filter-section">
                        <form method="GET" action="">
                            <div class="row align-items-end">
                                <div class="col-md-2 mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-control" id="status" name="status">
                                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                        <option value="open" <?php echo $status_filter === 'open' ? 'selected' : ''; ?>>Open</option>
                                        <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                        <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-control" id="priority" name="priority">
                                        <option value="all" <?php echo $priority_filter === 'all' ? 'selected' : ''; ?>>All Priorities</option>
                                        <option value="Critical" <?php echo $priority_filter === 'Critical' ? 'selected' : ''; ?>>Critical</option>
                                        <option value="High" <?php echo $priority_filter === 'High' ? 'selected' : ''; ?>>High</option>
                                        <option value="Medium" <?php echo $priority_filter === 'Medium' ? 'selected' : ''; ?>>Medium</option>
                                        <option value="Low" <?php echo $priority_filter === 'Low' ? 'selected' : ''; ?>>Low</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="search" class="form-label">Search</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?php echo htmlspecialchars($search); ?>" 
                                           placeholder="Search by ticket number, title, asset tag, or reporter">
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label">From Date</label>
                                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label">To Date</label>
                                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                                </div>
                                <div class="col-md-1 mb-3">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-search me-2"></i>Filter
                                    </button>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-success" onclick="exportTickets('excel')">
                                        <i class="fas fa-file-excel me-2"></i>Export Excel
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Tickets List -->
                    <div class="row">
                        <?php if (empty($tickets)): ?>
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center py-5">
                                    <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No support tickets found</h5>
                                    <p class="text-muted">No tickets match your current filters.</p>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <?php foreach ($tickets as $ticket): ?>
                        <div class="col-lg-6 col-md-12 mb-3">
                            <div class="ticket-card">
                                <div class="ticket-header">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="ticket-number"><?php echo htmlspecialchars($ticket['ticket_number']); ?></div>
                                            <div class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></div>
                                        </div>
                                        <div class="text-end">
                                            <span class="priority-badge priority-<?php echo strtolower($ticket['priority']); ?>">
                                                <?php echo htmlspecialchars($ticket['priority']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="ticket-body">
                                    <div class="row mb-2">
                                        <div class="col-sm-6">
                                            <strong>Asset:</strong> <?php echo htmlspecialchars($ticket['asset_tag'] ?: 'N/A'); ?>
                                        </div>
                                        <div class="col-sm-6">
                                            <strong>Reporter:</strong> <?php echo htmlspecialchars($ticket['reporter_name']); ?>
                                        </div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-sm-6">
                                            <strong>Status:</strong> 
                                            <span class="status-badge status-<?php echo $ticket['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                            </span>
                                        </div>
                                        <div class="col-sm-6">
                                            <strong>Assigned to:</strong> <?php echo htmlspecialchars($ticket['assigned_name'] ?: 'Unassigned'); ?>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <strong>Description:</strong><br>
                                        <div style="max-height: 60px; overflow: hidden;">
                                            <?php echo nl2br(htmlspecialchars(substr($ticket['description'], 0, 150))); ?>
                                            <?php if (strlen($ticket['description']) > 150): ?>...<?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="ticket-meta">
                                        <i class="fas fa-clock me-1"></i>
                                        Created: <?php echo date('M j, Y g:i A', strtotime($ticket['created_at'])); ?>
                                        <?php if ($ticket['resolved_at']): ?>
                                        <br><i class="fas fa-check me-1"></i>
                                        Resolved: <?php echo date('M j, Y g:i A', strtotime($ticket['resolved_at'])); ?>
                                        <?php if ($ticket['resolved_by_name']): ?>
                                            <br><i class="fas fa-user-check me-1"></i>
                                            Resolved By: <?php echo htmlspecialchars($ticket['resolved_by_name']); ?>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ticket-actions">
                                        <?php if ($ticket['status'] === 'open' && empty($ticket['assigned_to'])): ?>
                                        <form method="POST" action="" style="display:inline;">
                                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                            <button type="submit" name="attend_ticket" class="btn btn-sm btn-success">
                                                <i class="fas fa-user-check me-1"></i> Attend Ticket
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-primary" onclick="editTicket(<?php echo $ticket['id']; ?>)">
                                            <i class="fas fa-edit me-1"></i>Update
                                        </button>
                                        <button class="btn btn-sm btn-info" onclick="viewTicketDetails(<?php echo $ticket['id']; ?>)">
                                            <i class="fas fa-eye me-1"></i>View Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Ticket Modal -->
    <div class="modal fade" id="editTicketModal" tabindex="-1" aria-labelledby="editTicketModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editTicketModalLabel">
                        <i class="fas fa-edit me-2"></i>Update Support Ticket
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body" id="editTicketContent">
                        <!-- Content will be loaded via JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_ticket" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Ticket
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Details Modal -->
    <div class="modal fade" id="viewDetailsModal" tabindex="-1" aria-labelledby="viewDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewDetailsModalLabel">
                        <i class="fas fa-eye me-2"></i>Ticket Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="viewDetailsContent">
                    <!-- Content will be loaded via JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Files -->
    <script src="<?php echo url('assets/js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo url('assets/js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo url('assets/js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo url('assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo url('assets/js/kaiadmin.min.js'); ?>"></script>

    <script>
        const tickets = <?php echo json_encode($tickets); ?>;
        const users = <?php echo json_encode($users); ?>;

        function editTicket(ticketId) {
            const ticket = tickets.find(t => t.id == ticketId);
            if (!ticket) return;

            let usersOptions = '<option value="">Unassigned</option>';
            users.forEach(user => {
                const selected = ticket.assigned_to == user.id ? 'selected' : '';
                usersOptions += `<option value="${user.id}" ${selected}>${user.full_name}</option>`;
            });

            const content = `
                <input type="hidden" name="ticket_id" value="${ticket.id}">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Response Date</label>
                        <input type="datetime-local" class="form-control" name="response_date" value="${ticket.response_date ? ticket.response_date.replace(' ', 'T') : ''}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Call Status *</label>
                        <select class="form-control" name="status" required>
                            <option value="open" ${ticket.status === 'open' ? 'selected' : ''}>Open</option>
                            <option value="in_progress" ${ticket.status === 'in_progress' ? 'selected' : ''}>In Progress</option>
                            <option value="resolved" ${ticket.status === 'resolved' ? 'selected' : ''}>Resolved</option>
                            <option value="closed" ${ticket.status === 'closed' ? 'selected' : ''}>Closed</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Problem Type</label>
                        <input type="text" class="form-control" name="problem_type" value="${ticket.problem_type || ''}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Initial Diagnosis</label>
                        <textarea class="form-control" name="initial_diagnosis" rows="2">${ticket.initial_diagnosis || ''}</textarea>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Work Done</label>
                    <textarea class="form-control" name="work_done" rows="2">${ticket.work_done || ''}</textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Spare Parts Used</label>
                        <textarea class="form-control" name="spare_parts_used" rows="2">${ticket.spare_parts_used || ''}</textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Spare Parts Required</label>
                        <textarea class="form-control" name="spare_parts_required" rows="2">${ticket.spare_parts_required || ''}</textarea>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Action Taken (If Not Solved)</label>
                    <textarea class="form-control" name="action_taken_if_not_solved" rows="2">${ticket.action_taken_if_not_solved || ''}</textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Assign To</label>
                        <select class="form-control" name="assigned_to">
                            ${usersOptions}
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Priority</label>
                        <input type="text" class="form-control" value="${ticket.priority}" readonly>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Title</label>
                    <input type="text" class="form-control" value="${ticket.title}" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" rows="3" readonly>${ticket.description}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Resolution Notes</label>
                    <textarea class="form-control" name="resolution_notes" rows="3" 
                              placeholder="Add resolution notes...">${ticket.resolution_notes || ''}</textarea>
                </div>
            `;

            document.getElementById('editTicketContent').innerHTML = content;
            
            const updateButton = document.querySelector('#editTicketModal button[name="update_ticket"]');
            const modalBody = document.getElementById('editTicketContent');

            if (ticket.status === 'closed') {
                updateButton.disabled = true;
                updateButton.innerHTML = '<i class="fas fa-lock me-2"></i> Ticket Closed';
                
                // Disable all form fields within the modal body
                const formElements = modalBody.querySelectorAll('input, select, textarea');
                formElements.forEach(el => {
                    if (el.type !== 'hidden') {
                        el.disabled = true;
                    }
                });
            } else {
                updateButton.disabled = false;
                updateButton.innerHTML = '<i class="fas fa-save me-2"></i> Update Ticket';
            }

            new bootstrap.Modal(document.getElementById('editTicketModal')).show();
        }

        function viewTicketDetails(ticketId) {
            const ticket = tickets.find(t => t.id == ticketId);
            if (!ticket) return;

            const assignedName = ticket.assigned_name || 'Unassigned';
            const resolvedDate = ticket.resolved_at 
                ? new Date(ticket.resolved_at).toLocaleString() 
                : 'Not resolved';

            const content = `
                <div class="row">
                    <div class="col-md-6">
                        <h6><i class="fas fa-ticket-alt me-2"></i>Ticket Information</h6>
                        <table class="table table-borderless">
                            <tr><td><strong>Ticket Number:</strong></td><td>${ticket.ticket_number}</td></tr>
                            <tr><td><strong>Title:</strong></td><td>${ticket.title}</td></tr>
                            <tr><td><strong>Priority:</strong></td><td><span class="priority-badge priority-${ticket.priority.toLowerCase()}">${ticket.priority}</span></td></tr>
                            <tr><td><strong>Status:</strong></td><td><span class="status-badge status-${ticket.status}">${ticket.status.replace('_', ' ')}</span></td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="fas fa-info-circle me-2"></i>Details</h6>
                        <table class="table table-borderless">
                            <tr><td><strong>Asset Tag:</strong></td><td>${ticket.asset_tag || 'N/A'}</td></tr>
                            <tr><td><strong>Asset Name:</strong></td><td>${ticket.asset_name || 'N/A'}</td></tr>
                            <tr><td><strong>Department:</strong></td><td>${ticket.department || 'N/A'}</td></tr>
                            <tr><td><strong>Assigned To:</strong></td><td>${assignedName}</td></tr>
                        </table>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-6">
                        <h6><i class="fas fa-user me-2"></i>Reporter Information</h6>
                        <table class="table table-borderless">
                            <tr><td><strong>Name:</strong></td><td>${ticket.reporter_name}</td></tr>
                            <tr><td><strong>Email:</strong></td><td><a href="mailto:${ticket.reporter_email}">${ticket.reporter_email}</a></td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="fas fa-clock me-2"></i>Timeline</h6>
                        <table class="table table-borderless">
                            <tr><td><strong>Created:</strong></td><td>${new Date(ticket.created_at).toLocaleString()}</td></tr>
                            <tr><td><strong>Updated:</strong></td><td>${new Date(ticket.updated_at).toLocaleString()}</td></tr>
                            <tr><td><strong>Resolved:</strong></td><td>${resolvedDate}</td></tr>
                        </table>
                    </div>
                </div>
                <div class="mt-3">
                    <h6><i class="fas fa-file-text me-2"></i>Description</h6>
                    <div class="p-3 bg-light rounded">
                        ${ticket.description.replace(/\n/g, '<br>')}
                    </div>
                </div>
                ${ticket.resolution_notes ? `
                <div class="mt-3">
                    <h6><i class="fas fa-check-circle me-2"></i>Resolution Notes</h6>
                    <div class="p-3 bg-success bg-opacity-10 rounded">
                        ${ticket.resolution_notes.replace(/\n/g, '<br>')}
                    </div>
                </div>
                ` : ''}
            `;

            document.getElementById('viewDetailsContent').innerHTML = content;
            new bootstrap.Modal(document.getElementById('viewDetailsModal')).show();
        }

        function exportTickets(format) {
            // Gather filtered tickets from the page (or via AJAX if needed)
            // For Excel: use SheetJS or build CSV and trigger download
            // For PDF: use window.print() or jsPDF
            if (format === 'excel') {
                let csv = 'Ticket Number,Title,Status,Priority,Assigned To,Response Date,Problem Type,Initial Diagnosis,Work Done,Spare Parts Used,Spare Parts Required,Action Taken\n';
                tickets.forEach(ticket => {
                    csv += `"${ticket.ticket_number}","${ticket.title}","${ticket.status}","${ticket.priority}","${ticket.assigned_name}","${ticket.response_date || ''}","${ticket.problem_type || ''}","${ticket.initial_diagnosis || ''}","${ticket.work_done || ''}","${ticket.spare_parts_used || ''}","${ticket.spare_parts_required || ''}","${ticket.action_taken_if_not_solved || ''}"
`;
                });
                const blob = new Blob([csv], { type: 'text/csv' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'support-tickets-' + new Date().toISOString().split('T')[0] + '.csv';
                a.click();
                window.URL.revokeObjectURL(url);
            } else if (format === 'pdf') {
                window.print();
            }
        }
    </script>
</body>
</html>
