<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/config.php';
require_once '../config/database.php';

// Function to adjust color brightness for gradients
function adjustBrightness($hex, $steps) {
    // Steps should be between -255 and 255. Negative = darker, positive = lighter
    $steps = max(-255, min(255, $steps));

    // Normalize into a six character long hex string
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) {
        $hex = str_repeat(substr($hex,0,1), 2).str_repeat(substr($hex,1,1), 2).str_repeat(substr($hex,2,1), 2);
    }

    // Split into three parts: R, G and B
    $color_parts = str_split($hex, 2);
    $return = '#';

    foreach ($color_parts as $color) {
        $color   = hexdec($color); // Convert to decimal
        $color   = max(0,min(255,$color + $steps)); // Adjust color
        $return .= str_pad(dechex($color), 2, '0', STR_PAD_LEFT); // Make two char hex code
    }

    return $return;
}

// Function to determine if a color is light or dark for text contrast
function isLightColor($hex) {
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) {
        $hex = str_repeat(substr($hex,0,1), 2).str_repeat(substr($hex,1,1), 2).str_repeat(substr($hex,2,1), 2);
    }
    
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    // Calculate luminance
    $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
    
    return $luminance > 0.5;
}

// Set temporary session for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['full_name'] = 'Administrator';
    $_SESSION['logged_in'] = true;
}

// Get database connection
try {
    $pdo = getDatabaseConnection();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle date filtering
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : 'today';

// Set date range based on filter type
switch ($filter_type) {
    case 'yesterday':
        $date_from = $date_to = date('Y-m-d', strtotime('-1 day'));
        break;
    case 'last_7_days':
        $date_from = date('Y-m-d', strtotime('-7 days'));
        $date_to = date('Y-m-d');
        break;
    case 'last_30_days':
        $date_from = date('Y-m-d', strtotime('-30 days'));
        $date_to = date('Y-m-d');
        break;
    case 'this_month':
        $date_from = date('Y-m-01');
        $date_to = date('Y-m-d');
        break;
    case 'last_month':
        $date_from = date('Y-m-01', strtotime('first day of last month'));
        $date_to = date('Y-m-t', strtotime('last day of last month'));
        break;
    case 'custom':
        // Use provided dates
        break;
    default: // today
        $date_from = $date_to = date('Y-m-d');
        break;
}

// If this is an AJAX request for dashboard data
if (isset($_GET['ajax']) && $_GET['ajax'] === 'dashboard_data') {
    header('Content-Type: application/json');
    
    // Handle date filtering for AJAX requests
    $ajax_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d');
    $ajax_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
    $ajax_filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : 'today';

    // Set date range based on filter type for AJAX
    switch ($ajax_filter_type) {
        case 'yesterday':
            $ajax_date_from = $ajax_date_to = date('Y-m-d', strtotime('-1 day'));
            break;
        case 'last_7_days':
            $ajax_date_from = date('Y-m-d', strtotime('-7 days'));
            $ajax_date_to = date('Y-m-d');
            break;
        case 'last_30_days':
            $ajax_date_from = date('Y-m-d', strtotime('-30 days'));
            $ajax_date_to = date('Y-m-d');
            break;
        case 'this_month':
            $ajax_date_from = date('Y-m-01');
            $ajax_date_to = date('Y-m-d');
            break;
        case 'last_month':
            $ajax_date_from = date('Y-m-01', strtotime('first day of last month'));
            $ajax_date_to = date('Y-m-t', strtotime('last day of last month'));
            break;
        case 'custom':
            // Use provided dates
            break;
        default: // today
            $ajax_date_from = $ajax_date_to = date('Y-m-d');
            break;
    }
    
    try {
        $dashboard_data = [];
        
        // Get basic statistics with date filtering
        $stats = [];
        
        // Total services
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_services WHERE status = 'active'");
        $stmt->execute();
        $stats['active_services'] = $stmt->fetchColumn();
        
        // Total counters (check if table exists first)
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM service_counters WHERE status = 'active'");
            $stmt->execute();
            $stats['active_counters'] = $stmt->fetchColumn();
        } catch (Exception $e) {
            $stats['active_counters'] = 0;
        }
        
        // Period tokens (filtered by date range)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE DATE(issued_at) BETWEEN ? AND ?");
        $stmt->execute([$ajax_date_from, $ajax_date_to]);
        $stats['period_tokens'] = $stmt->fetchColumn();
        
        // Previous period tokens for comparison
        $days_diff = max(1, (strtotime($ajax_date_to) - strtotime($ajax_date_from)) / 86400 + 1);
        $prev_date_from = date('Y-m-d', strtotime($ajax_date_from . " -{$days_diff} days"));
        $prev_date_to = date('Y-m-d', strtotime($ajax_date_to . " -{$days_diff} days"));
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE DATE(issued_at) BETWEEN ? AND ?");
        $stmt->execute([$prev_date_from, $prev_date_to]);
        $stats['prev_period_tokens'] = $stmt->fetchColumn();
        
        // Calculate percentage change
        $stats['tokens_change'] = $stats['prev_period_tokens'] > 0 ? 
            round((($stats['period_tokens'] - $stats['prev_period_tokens']) / $stats['prev_period_tokens']) * 100, 1) : 0;
        
        // Waiting tokens (only today's active tokens)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'waiting' AND DATE(issued_at) = CURDATE()");
        $stmt->execute();
        $stats['waiting_tokens'] = $stmt->fetchColumn();
        
        // Currently serving (only today's active tokens)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'serving' AND DATE(issued_at) = CURDATE()");
        $stmt->execute();
        $stats['serving_tokens'] = $stmt->fetchColumn();
        
        // Served tokens in period
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'completed' AND DATE(completed_at) BETWEEN ? AND ?");
        $stmt->execute([$ajax_date_from, $ajax_date_to]);
        $stats['served_period'] = $stmt->fetchColumn();
        
        // Previous period served for comparison
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'completed' AND DATE(completed_at) BETWEEN ? AND ?");
        $stmt->execute([$prev_date_from, $prev_date_to]);
        $stats['prev_served_period'] = $stmt->fetchColumn();
        
        $stats['served_change'] = $stats['prev_served_period'] > 0 ? 
            round((($stats['served_period'] - $stats['prev_served_period']) / $stats['prev_served_period']) * 100, 1) : 0;
        
        // Average waiting time (in minutes) for period
        $stmt = $pdo->prepare("
            SELECT AVG(COALESCE(waiting_time, TIMESTAMPDIFF(MINUTE, issued_at, called_at))) as avg_wait
            FROM queue_tokens 
            WHERE DATE(issued_at) BETWEEN ? AND ? AND called_at IS NOT NULL
        ");
        $stmt->execute([$ajax_date_from, $ajax_date_to]);
        $avg_wait = $stmt->fetchColumn();
        $stats['avg_wait_time'] = $avg_wait ? round($avg_wait, 1) : 0;
        
        // Previous period average wait time
        $stmt = $pdo->prepare("
            SELECT AVG(COALESCE(waiting_time, TIMESTAMPDIFF(MINUTE, issued_at, called_at))) as avg_wait
            FROM queue_tokens 
            WHERE DATE(issued_at) BETWEEN ? AND ? AND called_at IS NOT NULL
        ");
        $stmt->execute([$prev_date_from, $prev_date_to]);
        $prev_avg_wait = $stmt->fetchColumn();
        $stats['prev_avg_wait_time'] = $prev_avg_wait ? round($prev_avg_wait, 1) : 0;
        
        $stats['wait_time_change'] = $stats['prev_avg_wait_time'] > 0 ? 
            round((($stats['avg_wait_time'] - $stats['prev_avg_wait_time']) / $stats['prev_avg_wait_time']) * 100, 1) : 0;
        
        // Average service time for period
        $stmt = $pdo->prepare("
            SELECT AVG(COALESCE(service_time, TIMESTAMPDIFF(MINUTE, called_at, completed_at))) as avg_service
            FROM queue_tokens 
            WHERE DATE(issued_at) BETWEEN ? AND ? AND completed_at IS NOT NULL
        ");
        $stmt->execute([$ajax_date_from, $ajax_date_to]);
        $avg_service = $stmt->fetchColumn();
        $stats['avg_service_time'] = $avg_service ? round($avg_service, 1) : 0;
        
        // Previous period average service time
        $stmt = $pdo->prepare("
            SELECT AVG(COALESCE(service_time, TIMESTAMPDIFF(MINUTE, called_at, completed_at))) as avg_service
            FROM queue_tokens 
            WHERE DATE(issued_at) BETWEEN ? AND ? AND completed_at IS NOT NULL
        ");
        $stmt->execute([$prev_date_from, $prev_date_to]);
        $prev_avg_service = $stmt->fetchColumn();
        $stats['prev_avg_service_time'] = $prev_avg_service ? round($prev_avg_service, 1) : 0;
        
        $stats['service_time_change'] = $stats['prev_avg_service_time'] > 0 ? 
            round((($stats['avg_service_time'] - $stats['prev_avg_service_time']) / $stats['prev_avg_service_time']) * 100, 1) : 0;
        
        // Additional advanced statistics
        
        // No-show rate
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_tokens,
                SUM(CASE WHEN status = 'expired' OR status = 'cancelled' THEN 1 ELSE 0 END) as no_shows
            FROM queue_tokens 
            WHERE DATE(issued_at) BETWEEN ? AND ?
        ");
        $stmt->execute([$ajax_date_from, $ajax_date_to]);
        $no_show_data = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['no_show_rate'] = $no_show_data['total_tokens'] > 0 ? 
            round(($no_show_data['no_shows'] / $no_show_data['total_tokens']) * 100, 1) : 0;
        
        // Service efficiency (completed vs issued)
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_issued,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as total_completed
            FROM queue_tokens 
            WHERE DATE(issued_at) BETWEEN ? AND ?
        ");
        $stmt->execute([$ajax_date_from, $ajax_date_to]);
        $efficiency_data = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['service_efficiency'] = $efficiency_data['total_issued'] > 0 ? 
            round(($efficiency_data['total_completed'] / $efficiency_data['total_issued']) * 100, 1) : 0;
        
        // Peak hour analysis
        $stmt = $pdo->prepare("
            SELECT HOUR(issued_at) as hour, COUNT(*) as count
            FROM queue_tokens 
            WHERE DATE(issued_at) BETWEEN ? AND ?
            GROUP BY HOUR(issued_at)
            ORDER BY count DESC
            LIMIT 1
        ");
        $stmt->execute([$ajax_date_from, $ajax_date_to]);
        $peak_hour_data = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['peak_hour'] = $peak_hour_data ? $peak_hour_data['hour'] : 0;
        $stats['peak_hour_count'] = $peak_hour_data ? $peak_hour_data['count'] : 0;
        
        // Service performance with daily limits (filtered)
        $stmt = $pdo->prepare("
            SELECT qs.id, qs.name, qs.token_prefix, qs.max_tokens_per_day, qs.service_color,
                   sg.name as service_group_name,
                   COUNT(qt.id) as total_tokens,
                   SUM(CASE WHEN qt.status = 'waiting' THEN 1 ELSE 0 END) as waiting_count,
                   SUM(CASE WHEN qt.status = 'serving' THEN 1 ELSE 0 END) as serving_count,
                   SUM(CASE WHEN qt.status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                   AVG(COALESCE(qt.waiting_time, TIMESTAMPDIFF(MINUTE, qt.issued_at, qt.called_at))) as avg_wait_time,
                   AVG(COALESCE(qt.service_time, TIMESTAMPDIFF(MINUTE, qt.called_at, qt.completed_at))) as avg_service_time,
                   (SELECT COUNT(DISTINCT sc1.id) 
                    FROM service_counters sc1 
                    LEFT JOIN queue_tokens qt1 ON sc1.id = qt1.counter_id AND qt1.status = 'serving'
                    WHERE sc1.service_id = qs.id AND qt1.id IS NOT NULL) as serving_counters,
                   (SELECT COUNT(DISTINCT sc2.id) 
                    FROM service_counters sc2 
                    WHERE sc2.service_id = qs.id) as total_assigned_counters
            FROM queue_services qs
            LEFT JOIN service_groups sg ON qs.service_group_id = sg.id
            LEFT JOIN queue_tokens qt ON qs.id = qt.service_id AND DATE(qt.issued_at) BETWEEN ? AND ?
            WHERE qs.status = 'active'
            GROUP BY qs.id, qs.name, qs.token_prefix, qs.max_tokens_per_day, qs.service_color, sg.name
            ORDER BY total_tokens DESC
        ");
        $stmt->execute([$ajax_date_from, $ajax_date_to]);
        $service_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Recent activity (filtered)
        $stmt = $pdo->prepare("
            SELECT qt.token_number, qt.status, qt.issued_at, qt.called_at, qt.completed_at,
                   qs.name as service_name, qs.token_prefix, qs.service_color,
                   sc.counter_name
            FROM queue_tokens qt
            JOIN queue_services qs ON qt.service_id = qs.id
            LEFT JOIN service_counters sc ON qt.counter_id = sc.id
            WHERE DATE(qt.issued_at) BETWEEN ? AND ?
            ORDER BY qt.updated_at DESC
            LIMIT 10
        ");
        $stmt->execute([$ajax_date_from, $ajax_date_to]);
        $recent_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Counter status (check if table exists first)
        $counter_status = [];
        try {
            $stmt = $pdo->prepare("
                SELECT sc.id, sc.counter_name, sc.status,
                       COUNT(DISTINCT qt.id) as today_served,
                       MAX(qt.updated_at) as last_activity,
                       GROUP_CONCAT(DISTINCT qs.name SEPARATOR ', ') as service_names,
                       (SELECT qs2.service_color FROM queue_services qs2 
                        JOIN queue_tokens qt2 ON qs2.id = qt2.service_id 
                        WHERE qt2.counter_id = sc.id AND qt2.status = 'serving' 
                        LIMIT 1) as service_color,
                       (SELECT CONCAT(qt3.token_prefix, qt3.token_number) 
                        FROM queue_tokens qt3 
                        WHERE qt3.counter_id = sc.id AND qt3.status = 'serving' 
                        LIMIT 1) as current_token
                FROM service_counters sc
                LEFT JOIN queue_tokens qt ON sc.id = qt.counter_id AND DATE(qt.updated_at) = CURDATE()
                LEFT JOIN queue_services qs ON qt.service_id = qs.id
                WHERE sc.status = 'active'
                GROUP BY sc.id, sc.counter_name, sc.status
                ORDER BY today_served DESC
            ");
            $stmt->execute();
            $counter_status = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $counter_status = [];
        }
        
        // Hourly distribution for the filtered period
        $stmt = $pdo->prepare("
            SELECT HOUR(issued_at) as hour, COUNT(*) as count
            FROM queue_tokens 
            WHERE DATE(issued_at) BETWEEN ? AND ?
            GROUP BY HOUR(issued_at)
            ORDER BY hour
        ");
        $stmt->execute([$ajax_date_from, $ajax_date_to]);
        $hourly_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Prepare response
        $dashboard_data = [
            'stats' => $stats,
            'service_performance' => $service_performance,
            'recent_activity' => $recent_activity,
            'counter_status' => $counter_status,
            'hourly_data' => $hourly_data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        echo json_encode($dashboard_data);
        exit();
        
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}

// Get initial dashboard statistics for page load
try {
    $stats = [];
    
    // Total services
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_services WHERE status = 'active'");
    $stmt->execute();
    $stats['active_services'] = $stmt->fetchColumn();
    
    // Total counters
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM service_counters WHERE status = 'active'");
        $stmt->execute();
        $stats['active_counters'] = $stmt->fetchColumn();
    } catch (Exception $e) {
        $stats['active_counters'] = 0;
    }
    
    // Period tokens (using the same logic as AJAX for consistency)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE DATE(issued_at) BETWEEN ? AND ?");
    $stmt->execute([$date_from, $date_to]);
    $stats['period_tokens'] = $stmt->fetchColumn();
    
    // Previous period tokens for comparison
    $days_diff = max(1, (strtotime($date_to) - strtotime($date_from)) / 86400 + 1);
    $prev_date_from = date('Y-m-d', strtotime($date_from . " -{$days_diff} days"));
    $prev_date_to = date('Y-m-d', strtotime($date_to . " -{$days_diff} days"));
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE DATE(issued_at) BETWEEN ? AND ?");
    $stmt->execute([$prev_date_from, $prev_date_to]);
    $stats['prev_period_tokens'] = $stmt->fetchColumn();
    
    // Calculate percentage change
    $stats['tokens_change'] = $stats['prev_period_tokens'] > 0 ? 
        round((($stats['period_tokens'] - $stats['prev_period_tokens']) / $stats['prev_period_tokens']) * 100, 1) : 0;
    
    // Waiting tokens
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'waiting'");
    $stmt->execute();
    $stats['waiting_tokens'] = $stmt->fetchColumn();
    
    // Currently serving
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'serving'");
    $stmt->execute();
    $stats['serving_tokens'] = $stmt->fetchColumn();
    
    // Served tokens in period
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'completed' AND DATE(completed_at) BETWEEN ? AND ?");
    $stmt->execute([$date_from, $date_to]);
    $stats['served_period'] = $stmt->fetchColumn();
    
    // Previous period served for comparison
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_tokens WHERE status = 'completed' AND DATE(completed_at) BETWEEN ? AND ?");
    $stmt->execute([$prev_date_from, $prev_date_to]);
    $stats['prev_served_period'] = $stmt->fetchColumn();
    
    $stats['served_change'] = $stats['prev_served_period'] > 0 ? 
        round((($stats['served_period'] - $stats['prev_served_period']) / $stats['prev_served_period']) * 100, 1) : 0;
    
    // Average waiting time (in minutes) for period
    $stmt = $pdo->prepare("
        SELECT AVG(COALESCE(waiting_time, TIMESTAMPDIFF(MINUTE, issued_at, called_at))) as avg_wait
        FROM queue_tokens 
        WHERE DATE(issued_at) BETWEEN ? AND ? AND called_at IS NOT NULL
    ");
    $stmt->execute([$date_from, $date_to]);
    $avg_wait = $stmt->fetchColumn();
    $stats['avg_wait_time'] = $avg_wait ? round($avg_wait, 1) : 0;
    
    // Previous period average wait time
    $stmt = $pdo->prepare("
        SELECT AVG(COALESCE(waiting_time, TIMESTAMPDIFF(MINUTE, issued_at, called_at))) as avg_wait
        FROM queue_tokens 
        WHERE DATE(issued_at) BETWEEN ? AND ? AND called_at IS NOT NULL
    ");
    $stmt->execute([$prev_date_from, $prev_date_to]);
    $prev_avg_wait = $stmt->fetchColumn();
    $stats['prev_avg_wait_time'] = $prev_avg_wait ? round($prev_avg_wait, 1) : 0;
    
    $stats['wait_time_change'] = $stats['prev_avg_wait_time'] > 0 ? 
        round((($stats['avg_wait_time'] - $stats['prev_avg_wait_time']) / $stats['prev_avg_wait_time']) * 100, 1) : 0;
    
    // Average service time for period
    $stmt = $pdo->prepare("
        SELECT AVG(COALESCE(service_time, TIMESTAMPDIFF(MINUTE, called_at, completed_at))) as avg_service
        FROM queue_tokens 
        WHERE DATE(issued_at) BETWEEN ? AND ? AND completed_at IS NOT NULL
    ");
    $stmt->execute([$date_from, $date_to]);
    $avg_service = $stmt->fetchColumn();
    $stats['avg_service_time'] = $avg_service ? round($avg_service, 1) : 0;
    
    // Previous period average service time
    $stmt = $pdo->prepare("
        SELECT AVG(COALESCE(service_time, TIMESTAMPDIFF(MINUTE, called_at, completed_at))) as avg_service
        FROM queue_tokens 
        WHERE DATE(issued_at) BETWEEN ? AND ? AND completed_at IS NOT NULL
    ");
    $stmt->execute([$prev_date_from, $prev_date_to]);
    $prev_avg_service = $stmt->fetchColumn();
    $stats['prev_avg_service_time'] = $prev_avg_service ? round($prev_avg_service, 1) : 0;
    
    $stats['service_time_change'] = $stats['prev_avg_service_time'] > 0 ? 
        round((($stats['avg_service_time'] - $stats['prev_avg_service_time']) / $stats['prev_avg_service_time']) * 100, 1) : 0;
    
    // Additional advanced statistics
    
    // No-show rate
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_tokens,
            SUM(CASE WHEN status = 'expired' OR status = 'cancelled' THEN 1 ELSE 0 END) as no_shows
        FROM queue_tokens 
        WHERE DATE(issued_at) BETWEEN ? AND ?
    ");
    $stmt->execute([$date_from, $date_to]);
    $no_show_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['no_show_rate'] = $no_show_data['total_tokens'] > 0 ? 
        round(($no_show_data['no_shows'] / $no_show_data['total_tokens']) * 100, 1) : 0;
    
    // Service efficiency (completed vs issued)
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_issued,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as total_completed
        FROM queue_tokens 
        WHERE DATE(issued_at) BETWEEN ? AND ?
    ");
    $stmt->execute([$date_from, $date_to]);
    $efficiency_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['service_efficiency'] = $efficiency_data['total_issued'] > 0 ? 
        round(($efficiency_data['total_completed'] / $efficiency_data['total_issued']) * 100, 1) : 0;
    
    // Peak hour analysis
    $stmt = $pdo->prepare("
        SELECT HOUR(issued_at) as hour, COUNT(*) as count
        FROM queue_tokens 
        WHERE DATE(issued_at) BETWEEN ? AND ?
        GROUP BY HOUR(issued_at)
        ORDER BY count DESC
        LIMIT 1
    ");
    $stmt->execute([$date_from, $date_to]);
    $peak_hour_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['peak_hour'] = $peak_hour_data ? $peak_hour_data['hour'] : 0;
    $stats['peak_hour_count'] = $peak_hour_data ? $peak_hour_data['count'] : 0;
    
} catch (Exception $e) {
    echo "Error loading dashboard data: " . $e->getMessage();
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Queue Management Dashboard - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/jpeg" />

    <!-- Fonts and icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        .stat-card {
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        /* Service-colored elements */
        .service-row {
            transition: all 0.3s ease;
        }
        .service-row:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .service-color-badge {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .service-limit-progress {
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 5px;
        }

        .service-limit-bar {
            height: 100%;
            transition: all 0.3s ease;
            border-radius: 4px;
        }

        .real-time-indicator {
            position: absolute;
            top: 10px;
            right: 15px;
            width: 8px;
            height: 8px;
            background: #28a745;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        .quick-action-btn {
            padding: 12px 20px;
            border-radius: 25px;
            border: none;
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 5px;
        }
        .limit-progress {
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 5px;
        }
        .limit-progress-bar {
            height: 100%;
            transition: width 0.3s ease;
        }
        .limit-ok { background: #28a745; }
        .limit-warning { background: #ffc107; }
        .limit-danger { background: #dc3545; }
        .activity-item {
            border-left: 3px solid #1572e8;
            padding-left: 15px;
            margin-bottom: 15px;
            transition: all 0.2s ease;
        }
        .activity-item:hover {
            background: #f8f9fa;
            border-radius: 5px;
            padding: 10px 15px;
            margin-left: -10px;
        }
        .filter-btn.active {
            background: #1572e8 !important;
            border-color: #1572e8 !important;
            color: white !important;
            box-shadow: 0 2px 8px rgba(21, 114, 232, 0.3);
        }
        .btn-group .filter-btn {
            border-radius: 0;
            transition: all 0.2s ease;
        }
        .btn-group .filter-btn:first-child {
            border-top-left-radius: 6px;
            border-bottom-left-radius: 6px;
        }
        .btn-group .filter-btn:last-child {
            border-top-right-radius: 6px;
            border-bottom-right-radius: 6px;
        }
        .btn-group .filter-btn:hover {
            background: #e9ecef;
            border-color: #adb5bd;
        }
        #customDateRange input[type="date"] {
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 5px 8px;
            font-size: 13px;
        }
        #customDateRange input[type="date"]:focus {
            border-color: #1572e8;
            box-shadow: 0 0 0 2px rgba(21, 114, 232, 0.2);
        }
        .trend-indicator {
            font-size: 0.75rem;
            font-weight: 600;
        }
        .trend-up {
            color: #28a745;
        }
        .trend-down {
            color: #dc3545;
        }
        .trend-neutral {
            color: #6c757d;
        }
        .chart-container {
            position: relative;
            height: 250px;
            margin-bottom: 15px;
        }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .kpi-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #1572e8;
        }
        .kpi-value {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1572e8;
        }
        .kpi-label {
            font-size: 0.85rem;
            color: #6c757d;
            margin-bottom: 5px;
        }

        /* Service color integration for stats cards */
        .stat-card.service-themed {
            border-left: 4px solid var(--service-color);
        }

        .stat-card.service-themed .icon-big {
            background: linear-gradient(135deg, var(--service-color), var(--service-color-dark)) !important;
        }

        /* Activity items with service colors */
        .activity-item.service-themed {
            border-left-color: var(--service-color);
        }

        .activity-item.service-themed .avatar-title {
            background: var(--service-color) !important;
            font-weight: 600;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }

        /* Counter status with service colors */
        .counter-status.service-themed {
            border-left: 3px solid var(--service-color);
            transition: all 0.2s ease;
        }
        
        .counter-status.service-themed:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        /* Service color badge for tables */
        .service-color-badge {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }
        
        /* Service limit progress with service colors */
        .service-limit-progress {
            width: 100%;
            height: 4px;
            background: #e9ecef;
            border-radius: 2px;
            overflow: hidden;
            margin-top: 2px;
        }
        
        .service-limit-bar {
            height: 100%;
            border-radius: 2px;
            transition: width 0.3s ease;
        }
        
        /* Service row enhancements */
        .service-row {
            transition: all 0.2s ease;
        }
        
        .service-row:hover {
            background: rgba(var(--service-color-rgb, 21, 114, 232), 0.05);
            transform: translateX(2px);
        }

        /* Text contrast helpers */
        .text-contrast-light {
            color: #ffffff !important;
        }
        .text-contrast-dark {
            color: #2c3e50 !important;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">
                            Queue Management Dashboard
                            <div class="real-time-indicator" title="Real-time updates active"></div>
                        </h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="../index.php">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Queue Management</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Dashboard</a>
                            </li>
                        </ul>
                        
                        <!-- Compact Date Filter Bar -->
                        <div class="d-flex justify-content-between align-items-center mt-3 mb-2">
                            <div class="d-flex align-items-center gap-3">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button class="btn btn-outline-secondary filter-btn" data-filter="today">Today</button>
                                    <button class="btn btn-outline-secondary filter-btn" data-filter="yesterday">Yesterday</button>
                                    <button class="btn btn-outline-secondary filter-btn" data-filter="last_7_days">7 Days</button>
                                    <button class="btn btn-outline-secondary filter-btn" data-filter="this_month">This Month</button>
                                    <button class="btn btn-outline-secondary filter-btn" data-filter="custom"><i class="fas fa-calendar-alt"></i></button>
                                </div>
                                
                                <div id="customDateRange" class="d-flex align-items-center gap-2" style="display: none;">
                                    <input type="date" class="form-control form-control-sm" id="dateFrom" value="<?php echo $date_from; ?>" style="width: 140px;">
                                    <span class="text-muted">to</span>
                                    <input type="date" class="form-control form-control-sm" id="dateTo" value="<?php echo $date_to; ?>" style="width: 140px;">
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-center gap-3 text-muted small">
                                <span><i class="fas fa-calendar-check"></i> <?php echo date('M j', strtotime($date_from)) . ($date_from !== $date_to ? ' - ' . date('M j, Y', strtotime($date_to)) : ', ' . date('Y', strtotime($date_to))); ?></span>
                                <span><i class="fas fa-sync-alt"></i> <span id="lastUpdated"><?php echo date('H:i:s'); ?></span></span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">
                                        <i class="fas fa-bolt text-warning"></i> Quick Actions
                                    </h5>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="issue-token.php" class="btn btn-primary quick-action-btn">
                                            <i class="fas fa-ticket-alt me-2"></i>Issue Token
                                        </a>
                                        <a href="call-token.php" class="btn btn-success quick-action-btn">
                                            <i class="fas fa-microphone me-2"></i>Call Token
                                        </a>
                                        <a href="services/" class="btn btn-info quick-action-btn">
                                            <i class="fas fa-cogs me-2"></i>Manage Services
                                        </a>
                                        <a href="counters/" class="btn btn-warning quick-action-btn">
                                            <i class="fas fa-desktop me-2"></i>Manage Counters
                                        </a>
                                        <a href="service-display.php" class="btn btn-secondary quick-action-btn" target="_blank">
                                            <i class="fas fa-tv me-2"></i>Display Screen
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Enhanced Statistics Cards with Trends -->
                    <div class="row mb-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-ticket-alt"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Tokens Issued</p>
                                                <h4 class="card-title d-flex align-items-center">
                                                    <span id="periodTokens"><?php echo $stats['period_tokens'] ?? 0; ?></span>
                                                    <span class="trend-indicator ms-2" id="tokensChange"></span>
                                                </h4>
                                                <p class="card-text small text-muted" id="tokensComparison"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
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
                                                <h4 class="card-title d-flex align-items-center">
                                                    <span id="servedPeriod"><?php echo $stats['served_period'] ?? 0; ?></span>
                                                    <span class="trend-indicator ms-2" id="servedChange"></span>
                                                </h4>
                                                <p class="card-text small text-muted" id="servedComparison"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-warning bubble-shadow-small">
                                                <i class="fas fa-clock"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Waiting Now</p>
                                                <h4 class="card-title" id="waitingTokens"><?php echo $stats['waiting_tokens']; ?></h4>
                                                <p class="card-text small text-muted">Real-time count</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-danger bubble-shadow-small">
                                                <i class="fas fa-user-friends"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Currently Serving</p>
                                                <h4 class="card-title" id="servingTokens"><?php echo $stats['serving_tokens']; ?></h4>
                                                <p class="card-text small text-muted">Active now</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                                <i class="fas fa-stopwatch"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Avg Wait Time</p>
                                                <h4 class="card-title d-flex align-items-center">
                                                    <span id="avgWaitTime"><?php echo $stats['avg_wait_time']; ?> min</span>
                                                    <span class="trend-indicator ms-2" id="waitTimeChange"></span>
                                                </h4>
                                                <p class="card-text small text-muted" id="waitTimeComparison"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                                <i class="fas fa-tachometer-alt"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Avg Service Time</p>
                                                <h4 class="card-title d-flex align-items-center">
                                                    <span id="avgServiceTime"><?php echo $stats['avg_service_time']; ?> min</span>
                                                    <span class="trend-indicator ms-2" id="serviceTimeChange"></span>
                                                </h4>
                                                <p class="card-text small text-muted" id="serviceTimeComparison"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                                <i class="fas fa-percentage"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">Service Efficiency</p>
                                                <h4 class="card-title" id="serviceEfficiency"><?php echo $stats['service_efficiency'] ?? 0; ?>%</h4>
                                                <p class="card-text small text-muted">Completion rate</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-stats card-round stat-card">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-icon">
                                            <div class="icon-big text-center icon-warning bubble-shadow-small">
                                                <i class="fas fa-user-times"></i>
                                            </div>
                                        </div>
                                        <div class="col col-stats ms-3 ms-sm-0">
                                            <div class="numbers">
                                                <p class="card-category">No-Show Rate</p>
                                                <h4 class="card-title" id="noShowRate"><?php echo $stats['no_show_rate'] ?? 0; ?>%</h4>
                                                <p class="card-text small text-muted">Cancelled/expired</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Enhanced Content Sections -->
                    <div class="row">
                        <!-- Main Analytics Column -->
                        <div class="col-md-8">
                            <!-- Service Performance with Daily Limits -->
                            <div class="card mb-3">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-chart-line text-primary"></i> 
                                        Service Performance & Daily Limits
                                    </div>
                                </div>
                                <div class="card-body" id="servicePerformanceContainer">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Service</th>
                                                    <th>Daily Usage</th>
                                                    <th>Serving</th>
                                                    <th>Queue Status</th>
                                                    <th>Performance</th>
                                                </tr>
                                            </thead>
                                            <tbody id="servicePerformanceTable">
                                                <tr>
                                                    <td colspan="5" class="text-center">
                                                        <i class="fas fa-spinner fa-spin"></i> Loading...
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Peak Hours Analysis -->
                            <div class="card mb-3">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-clock text-info"></i> 
                                        Peak Hours Analysis
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <div class="kpi-item">
                                                <div class="kpi-label">Peak Hour</div>
                                                <div class="kpi-value" id="peakHourDisplay">-</div>
                                                <div class="small text-muted" id="peakHourCount">-</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="kpi-item">
                                                <div class="kpi-label">Average Hourly Volume</div>
                                                <div class="kpi-value" id="avgHourlyVolume">-</div>
                                                <div class="small text-muted">tokens per hour</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="chart-container">
                                        <canvas id="hourlyChart"></canvas>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Service Comparison Charts -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card mb-3">
                                        <div class="card-header">
                                            <div class="card-title">
                                                <i class="fas fa-chart-pie text-success"></i> 
                                                Service Distribution
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="chart-container">
                                                <canvas id="serviceDistributionChart"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card mb-3">
                                        <div class="card-header">
                                            <div class="card-title">
                                                <i class="fas fa-chart-bar text-warning"></i> 
                                                Counter Performance
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="chart-container">
                                                <canvas id="counterPerformanceChart"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Trends Over Time -->
                            <div class="card mb-3">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-chart-area text-danger"></i> 
                                        Performance Trends
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="trendsChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column: Recent Activity & Counter Status -->
                        <div class="col-md-4">
                            <!-- Counter Status -->
                            <div class="card mb-3">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-desktop text-success"></i> 
                                        Counter Status
                                    </div>
                                </div>
                                <div class="card-body pb-0" id="counterStatusContainer">
                                    <div class="text-center">
                                        <i class="fas fa-spinner fa-spin"></i> Loading...
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Recent Activity -->
                            <div class="card mb-3">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-history text-warning"></i> 
                                        Recent Activity
                                    </div>
                                </div>
                                <div class="card-body pb-0" id="recentActivityContainer">
                                    <div class="text-center">
                                        <i class="fas fa-spinner fa-spin"></i> Loading...
                                    </div>
                                </div>
                            </div>
                            
                            <!-- System Alerts -->
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="fas fa-exclamation-triangle text-danger"></i> 
                                        System Alerts
                                    </div>
                                </div>
                                <div class="card-body pb-0" id="systemAlertsContainer">
                                    <div id="alertsList">
                                        <div class="alert alert-success">
                                            <i class="fas fa-check-circle me-2"></i>All systems operating normally.
                                        </div>
                                    </div>
                                </div>
                            </div>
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

    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Bootstrap Notify -->
    <script src="<?php echo asset('js/plugin/bootstrap-notify/bootstrap-notify.min.js'); ?>"></script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
    // Global variables
    let hourlyChart, serviceDistributionChart, counterPerformanceChart, trendsChart;
    let lastUpdateTime = new Date();
    let currentFilter = '<?php echo $filter_type; ?>';
    let customDateFrom = '<?php echo $date_from; ?>';
    let customDateTo = '<?php echo $date_to; ?>';

    // Initialize dashboard
    $(document).ready(function() {
        console.log('Enhanced Dashboard initializing...');
        console.log('Current filter:', currentFilter);
        console.log('Date range:', customDateFrom, 'to', customDateTo);
        
        // Set active filter button and show custom range if needed
        $('.filter-btn[data-filter="<?php echo $filter_type; ?>"]').addClass('active');
        if ('<?php echo $filter_type; ?>' === 'custom') {
            $('#customDateRange').fadeIn(200);
        }
        
        initializeCharts();
        updateDashboard();
        
        // Set up auto-refresh every 15 seconds
        setInterval(updateDashboard, 15000);
        
        // Update last updated time every second
        setInterval(updateLastUpdatedTime, 1000);
        
        // Date filter event handlers
        $('.filter-btn').click(function() {
            const filter = $(this).data('filter');
            $('.filter-btn').removeClass('active');
            $(this).addClass('active');
            
            if (filter === 'custom') {
                $('#customDateRange').fadeIn(200);
                return;
            } else {
                $('#customDateRange').fadeOut(200);
                applyDateFilter(filter);
            }
        });
        
        // Custom date range handlers
        $('#dateFrom, #dateTo').change(function() {
            if ($('.filter-btn[data-filter="custom"]').hasClass('active')) {
                customDateFrom = $('#dateFrom').val();
                customDateTo = $('#dateTo').val();
                applyDateFilter('custom');
            }
        });
    });

    // Apply date filter and reload dashboard
    function applyDateFilter(filter) {
        currentFilter = filter;
        
        let params = new URLSearchParams();
        params.append('filter_type', filter);
        
        if (filter === 'custom') {
            params.append('date_from', customDateFrom);
            params.append('date_to', customDateTo);
        }
        
        // Reload page with new filter
        window.location.href = window.location.pathname + '?' + params.toString();
    }

    // Initialize all charts
    function initializeCharts() {
        console.log('Initializing charts...');
        initializeHourlyChart();
        initializeServiceDistributionChart();
        initializeCounterPerformanceChart();
        initializeTrendsChart();
    }

    // Initialize hourly distribution chart
    function initializeHourlyChart() {
        const ctx = document.getElementById('hourlyChart').getContext('2d');
        
        hourlyChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['6AM', '7AM', '8AM', '9AM', '10AM', '11AM', '12PM', '1PM', '2PM', '3PM', '4PM', '5PM'],
                datasets: [{
                    label: 'Tokens Issued',
                    data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
                    backgroundColor: 'rgba(21, 114, 232, 0.1)',
                    borderColor: 'rgba(21, 114, 232, 1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // Initialize service distribution pie chart
    function initializeServiceDistributionChart() {
        const ctx = document.getElementById('serviceDistributionChart').getContext('2d');
        
        serviceDistributionChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: [],
                datasets: [{
                    data: [],
                    backgroundColor: [
                        '#1572e8', '#28a745', '#ffc107', '#dc3545', 
                        '#6f42c1', '#20c997', '#fd7e14', '#e83e8c'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            }
        });
    }

    // Initialize counter performance bar chart
    function initializeCounterPerformanceChart() {
        const ctx = document.getElementById('counterPerformanceChart').getContext('2d');
        
        counterPerformanceChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [{
                    label: 'Tokens Served',
                    data: [],
                    backgroundColor: 'rgba(40, 167, 69, 0.8)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

    // Initialize trends line chart
    function initializeTrendsChart() {
        const ctx = document.getElementById('trendsChart').getContext('2d');
        
        trendsChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [
                    {
                        label: 'Tokens Issued',
                        data: [],
                        borderColor: '#1572e8',
                        backgroundColor: 'rgba(21, 114, 232, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Tokens Completed',
                        data: [],
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Avg Wait Time (min)',
                        data: [],
                        borderColor: '#ffc107',
                        backgroundColor: 'rgba(255, 193, 7, 0.1)',
                        yAxisID: 'y1',
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                }
            }
        });
    }

    // Update entire dashboard with AJAX
    function updateDashboard() {
        console.log('Updating enhanced dashboard...');
        
        let params = new URLSearchParams();
        params.append('ajax', 'dashboard_data');
        params.append('filter_type', currentFilter);
        
        if (currentFilter === 'custom') {
            params.append('date_from', customDateFrom);
            params.append('date_to', customDateTo);
        }
        
        $.ajax({
            url: 'index.php?' + params.toString(),
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                console.log('Enhanced dashboard data received:', data);
                if (data.error) {
                    console.error('Dashboard error:', data.error);
                    return;
                }
                
                updateStatistics(data.stats);
                updateServicePerformance(data.service_performance);
                updateRecentActivity(data.recent_activity);
                updateCounterStatus(data.counter_status);
                updateAllCharts(data);
                updateSystemAlerts(data);
                
                lastUpdateTime = new Date();
                $('#lastUpdated').text(new Date().toLocaleTimeString());
            },
            error: function(xhr, status, error) {
                console.error('Failed to update dashboard:', error);
            }
        });
    }

    // Update statistics cards with trends
    function updateStatistics(stats) {
        // Update main values
        $('#periodTokens').text(stats.period_tokens || 0);
        $('#servedPeriod').text(stats.served_period || 0);
        $('#waitingTokens').text(stats.waiting_tokens || 0);
        $('#servingTokens').text(stats.serving_tokens || 0);
        $('#avgWaitTime').text((stats.avg_wait_time || 0) + ' min');
        $('#avgServiceTime').text((stats.avg_service_time || 0) + ' min');
        $('#serviceEfficiency').text((stats.service_efficiency || 0) + '%');
        $('#noShowRate').text((stats.no_show_rate || 0) + '%');
        
        // Update trend indicators
        updateTrendIndicator('#tokensChange', '#tokensComparison', stats.tokens_change, 'vs previous period');
        updateTrendIndicator('#servedChange', '#servedComparison', stats.served_change, 'vs previous period');
        updateTrendIndicator('#waitTimeChange', '#waitTimeComparison', stats.wait_time_change, 'vs previous period', true);
        updateTrendIndicator('#serviceTimeChange', '#serviceTimeComparison', stats.service_time_change, 'vs previous period', true);
        
        // Update peak hour display
        if (stats.peak_hour !== undefined) {
            const hour = stats.peak_hour;
            const period = hour >= 12 ? 'PM' : 'AM';
            const displayHour = hour === 0 ? 12 : (hour > 12 ? hour - 12 : hour);
            $('#peakHourDisplay').text(`${displayHour}:00 ${period}`);
            $('#peakHourCount').text(`${stats.peak_hour_count || 0} tokens`);
        }
    }

    // Update trend indicator helper
    function updateTrendIndicator(indicatorId, comparisonId, change, suffix, reverse = false) {
        const $indicator = $(indicatorId);
        const $comparison = $(comparisonId);
        
        if (change === 0) {
            $indicator.html('<i class="fas fa-minus trend-neutral"></i>');
            $comparison.text(`No change ${suffix}`);
        } else {
            const isPositive = reverse ? change < 0 : change > 0;
            const icon = change > 0 ? 'fas fa-arrow-up' : 'fas fa-arrow-down';
            const colorClass = isPositive ? 'trend-up' : 'trend-down';
            
            $indicator.html(`<i class="${icon} ${colorClass}"></i> ${Math.abs(change)}%`);
            $comparison.text(`${Math.abs(change)}% ${change > 0 ? 'increase' : 'decrease'} ${suffix}`);
        }
    }

    // Color utility functions for JavaScript
    function isLightColor(hex) {
        if (!hex || hex === '#' || hex.length < 4) return false;
        const color = hex.replace('#', '');
        const r = parseInt(color.substr(0, 2), 16);
        const g = parseInt(color.substr(2, 2), 16);
        const b = parseInt(color.substr(4, 2), 16);
        const brightness = (r * 0.299 + g * 0.587 + b * 0.114);
        return brightness > 127;
    }
    
    function adjustBrightnessJS(hex, percent) {
        if (!hex || hex === '#' || hex.length < 4) return '#1572e8';
        
        // Remove # if present
        hex = hex.replace('#', '');
        
        // Parse RGB values
        const r = Math.max(0, Math.min(255, parseInt(hex.substr(0, 2), 16) + (255 * percent / 100)));
        const g = Math.max(0, Math.min(255, parseInt(hex.substr(2, 2), 16) + (255 * percent / 100)));
        const b = Math.max(0, Math.min(255, parseInt(hex.substr(4, 2), 16) + (255 * percent / 100)));
        
        // Convert back to hex
        const rHex = Math.round(r).toString(16).padStart(2, '0');
        const gHex = Math.round(g).toString(16).padStart(2, '0');
        const bHex = Math.round(b).toString(16).padStart(2, '0');
        
        return '#' + rHex + gHex + bHex;
    }

    // Update all charts
    function updateAllCharts(data) {
        updateHourlyChart(data.hourly_data);
        updateServiceDistributionChart(data.service_performance);
        updateCounterPerformanceChart(data.counter_status);
        // Note: trends chart would need historical data from backend
    }

    // Update service distribution chart
    function updateServiceDistributionChart(services) {
        const labels = [];
        const data = [];
        const colors = [];
        
        services.forEach(service => {
            if (service.total_tokens > 0) {
                labels.push(service.name);
                data.push(service.total_tokens);
                colors.push(service.service_color || '#1572e8');
            }
        });
        
        serviceDistributionChart.data.labels = labels;
        serviceDistributionChart.data.datasets[0].data = data;
        serviceDistributionChart.data.datasets[0].backgroundColor = colors;
        serviceDistributionChart.update('none');
    }

    // Update counter performance chart
    function updateCounterPerformanceChart(counters) {
        const labels = [];
        const data = [];
        const colors = [];
        
        counters.forEach(counter => {
            labels.push(counter.counter_name);
            data.push(counter.today_served || 0);
            
            // Use service color if available, otherwise use default colors
            if (counter.service_color) {
                colors.push(counter.service_color);
            } else {
                const defaultColors = [
                    '#1572e8', '#ff6384', '#36a2eb', '#4bc0c0', '#9966ff', 
                    '#ff9f40', '#ffcd56', '#c9cbcf', '#4bc0c0', '#ff6384'
                ];
                colors.push(defaultColors[labels.length % defaultColors.length]);
            }
        });
        
        counterPerformanceChart.data.labels = labels;
        counterPerformanceChart.data.datasets[0].data = data;
        counterPerformanceChart.data.datasets[0].backgroundColor = colors;
        counterPerformanceChart.data.datasets[0].borderColor = colors.map(color => adjustBrightnessJS(color, -20));
        counterPerformanceChart.update('none');
    }

    // Update service performance table
    function updateServicePerformance(services) {
        let html = '';
        
        if (services.length === 0) {
            html = '<tr><td colspan="5" class="text-center text-muted">No service activity today.</td></tr>';
        } else {
            services.forEach(function(service) {
                const limitReached = service.max_tokens_per_day && service.total_tokens >= service.max_tokens_per_day;
                const limitWarning = service.max_tokens_per_day && service.total_tokens >= (service.max_tokens_per_day * 0.8);
                const serviceColor = service.service_color || '#1572e8';
                const textColor = isLightColor(serviceColor) ? '#2c3e50' : '#ffffff';
                
                let limitHtml = '';
                if (service.max_tokens_per_day) {
                    const percentage = (service.total_tokens / service.max_tokens_per_day) * 100;
                    
                    limitHtml = `
                        <div class="small">
                            ${service.total_tokens}/${service.max_tokens_per_day} tokens
                            <div class="service-limit-progress">
                                <div class="service-limit-bar" style="width: ${Math.min(percentage, 100)}%; background: ${serviceColor};"></div>
                            </div>
                        </div>
                    `;
                } else {
                    limitHtml = `<div class="small">${service.total_tokens} tokens<br><span class="text-muted">Unlimited</span></div>`;
                }
                
                const counterInfo = `
                    <div class="small">
                        <span class="badge" style="background: ${serviceColor}; color: ${textColor};">${service.serving_counters || 0}/${service.total_assigned_counters || 0}</span><br>
                        <span class="text-muted">serving</span>
                    </div>
                `;
                
                const queueStatus = `
                    <div class="small">
                        <span class="badge badge-warning">${service.waiting_count} waiting</span>
                        <span class="badge" style="background: ${serviceColor}; color: ${textColor};">${service.serving_count} serving</span>
                        <span class="badge badge-success">${service.completed_count} done</span>
                    </div>
                `;
                
                const performance = `
                    <div class="small">
                        Wait: ${service.avg_wait_time ? Math.round(service.avg_wait_time * 10) / 10 + 'm' : '-'}<br>
                        Service: ${service.avg_service_time ? Math.round(service.avg_service_time * 10) / 10 + 'm' : '-'}
                    </div>
                `;
                
                html += `
                    <tr class="service-row ${limitReached ? 'table-danger' : (limitWarning ? 'table-warning' : '')}"
                        style="--service-color: ${serviceColor}; --service-color-dark: ${adjustBrightnessJS(serviceColor, -20)};">
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="service-color-badge" style="background: ${serviceColor};"></span>
                                <div>
                                    <strong>${service.name}</strong><br>
                                    <small class="text-muted">${service.token_prefix}</small>
                                    ${service.service_group_name ? '<br><small class="text-info">' + service.service_group_name + '</small>' : ''}
                                    ${limitReached ? '<i class="fas fa-exclamation-triangle text-danger ms-1" title="Daily limit reached"></i>' : ''}
                                </div>
                            </div>
                        </td>
                        <td>${limitHtml}</td>
                        <td>${counterInfo}</td>
                        <td>${queueStatus}</td>
                        <td>${performance}</td>
                    </tr>
                `;
            });
        }
        
        $('#servicePerformanceTable').html(html);
    }

    // Update recent activity
    function updateRecentActivity(activities) {
        let html = '';
        
        if (activities.length === 0) {
            html = '<div class="text-center text-muted">No recent activity.</div>';
        } else {
            activities.slice(0, 8).forEach(function(activity) {
                const serviceColor = activity.service_color || '#1572e8';
                const textColor = isLightColor(serviceColor) ? '#2c3e50' : '#ffffff';
                
                const statusIcons = {
                    'completed': 'fas fa-check-circle',
                    'serving': 'fas fa-user-clock',
                    'called': 'fas fa-bell',
                    'waiting': 'fas fa-clock'
                };
                
                const statusIcon = statusIcons[activity.status] || 'fas fa-circle';
                const timeAgo = getTimeAgo(activity.issued_at);
                
                html += `
                    <div class="activity-item" style="--service-color: ${serviceColor};">
                        <div class="d-flex align-items-center">
                            <div class="avatar avatar-sm">
                                <span class="avatar-title" style="background: ${serviceColor}; color: ${textColor};">
                                    ${activity.token_prefix}
                                </span>
                            </div>
                            <div class="flex-1 ms-3">
                                <h6 class="fw-semibold mb-1">
                                    <span style="color: ${serviceColor};">${activity.token_prefix}${activity.token_number}</span>
                                    <i class="${statusIcon} ms-1" style="color: ${serviceColor};" title="${activity.status}"></i>
                                </h6>
                                <p class="text-muted mb-0 small">
                                    ${activity.service_name}
                                    ${activity.counter_name ? `<span class="ms-2 text-info">@ ${activity.counter_name}</span>` : ''}
                                </p>
                                <p class="text-muted mb-0 small">${timeAgo}</p>
                            </div>
                        </div>
                    </div>
                `;
            });
        }
        
        $('#recentActivityContainer').html(html);
    }

    // Update counter status
    function updateCounterStatus(counters) {
        let html = '';
        
        if (counters.length === 0) {
            html = '<div class="text-center text-muted">No active counters.</div>';
        } else {
            counters.forEach(function(counter) {
                const isActive = counter.last_activity && 
                               (new Date() - new Date(counter.last_activity)) < 300000; // 5 minutes
                
                const statusClass = isActive ? 'status-active' : 'status-idle';
                const statusText = isActive ? 'Active' : 'Idle';
                const statusColor = isActive ? 'success' : 'warning';
                
                // Use service color if available (get first service color)
                const serviceColor = counter.service_color || '#1572e8';
                const textColor = isLightColor(serviceColor) ? '#2c3e50' : '#ffffff';
                
                html += `
                    <div class="counter-status service-themed d-flex align-items-center justify-content-between mb-3 p-2 border rounded"
                         style="--service-color: ${serviceColor}; border-color: ${adjustBrightnessJS(serviceColor, 20)} !important;">
                        <div>
                            <div class="fw-semibold">
                                <span class="badge badge-${statusColor} me-2">${statusText}</span>
                                ${counter.counter_name}
                            </div>
                            <div class="small text-muted">
                                ${counter.service_names ? counter.service_names : 'No services assigned'}
                                ${counter.current_token ? `<br><strong style="color: ${serviceColor};">Currently: ${counter.current_token}</strong>` : ''}
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold" style="color: ${serviceColor};">${counter.today_served}</div>
                            <div class="small text-muted">served today</div>
                        </div>
                    </div>
                `;
            });
        }
        
        $('#counterStatusContainer').html(html);
    }

    // Update system alerts
    function updateSystemAlerts(dashboardData) {
        let alerts = [];
        
        // Check for services reaching daily limits
        dashboardData.service_performance.forEach(function(service) {
            if (service.max_tokens_per_day) {
                const percentage = (service.total_tokens / service.max_tokens_per_day) * 100;
                
                if (percentage >= 100) {
                    alerts.push({
                        type: 'danger',
                        icon: 'fas fa-ban',
                        title: 'Daily Limit Reached',
                        message: `${service.name} has reached its daily limit of ${service.max_tokens_per_day} tokens.`
                    });
                } else if (percentage >= 90) {
                    alerts.push({
                        type: 'warning',
                        icon: 'fas fa-exclamation-triangle',
                        title: 'Approaching Daily Limit',
                        message: `${service.name} is at ${Math.round(percentage)}% of its daily limit.`
                    });
                }
            }
        });
        
        // Check for long wait times
        if (dashboardData.stats.avg_wait_time > 30) {
            alerts.push({
                type: 'warning',
                icon: 'fas fa-clock',
                title: 'Long Wait Times',
                message: `Average wait time is ${dashboardData.stats.avg_wait_time} minutes.`
            });
        }
        
        // Check for high queue volume
        if (dashboardData.stats.waiting_tokens > 20) {
            alerts.push({
                type: 'info',
                icon: 'fas fa-users',
                title: 'High Queue Volume',
                message: `${dashboardData.stats.waiting_tokens} customers are currently waiting.`
            });
        }
        
        let html = '';
        if (alerts.length === 0) {
            html = '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>All systems operating normally.</div>';
        } else {
            alerts.forEach(function(alert) {
                html += `
                    <div class="alert alert-${alert.type} mb-2">
                        <i class="${alert.icon} me-2"></i>
                        <strong>${alert.title}:</strong> ${alert.message}
                    </div>
                `;
            });
        }
        
        $('#alertsList').html(html);
    }

    // Update hourly chart
    function updateHourlyChart(hourlyData) {
        // Create array for all hours (6 AM to 5 PM)
        const hours = Array.from({length: 12}, (_, i) => i + 6);
        const data = hours.map(hour => {
            const found = hourlyData.find(item => parseInt(item.hour) === hour);
            return found ? found.count : 0;
        });
        
        // Create dynamic colors based on token volume
        const maxValue = Math.max(...data);
        const colors = data.map(value => {
            if (value === 0) return '#e9ecef';
            const intensity = value / maxValue;
            if (intensity > 0.8) return '#dc3545'; // High volume - red
            if (intensity > 0.6) return '#fd7e14'; // Medium-high - orange
            if (intensity > 0.4) return '#ffc107'; // Medium - yellow
            if (intensity > 0.2) return '#28a745'; // Low-medium - green
            return '#17a2b8'; // Low volume - blue
        });
        
        hourlyChart.data.datasets[0].data = data;
        hourlyChart.data.datasets[0].backgroundColor = colors;
        hourlyChart.data.datasets[0].borderColor = colors.map(color => adjustBrightnessJS(color, -20));
        hourlyChart.update('none');
    }

    // Helper function to get time ago
    function getTimeAgo(dateString) {
        const now = new Date();
        const date = new Date(dateString);
        const diff = Math.floor((now - date) / 1000);
        
        if (diff < 60) return 'Just now';
        if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
        if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
        return Math.floor(diff / 86400) + 'd ago';
    }

    // Update last updated time display
    function updateLastUpdatedTime() {
        const now = new Date();
        const diff = Math.floor((now - lastUpdateTime) / 1000);
        
        if (diff < 60) {
            $('#lastUpdated').text(`${Math.max(0, diff)}s ago`);
        } else {
            $('#lastUpdated').text(lastUpdateTime.toLocaleTimeString());
        }
    }
    </script>
</body>
</html>
