<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/token_cache.php'; // Ultra-high volume caching

// Set temporary session for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['full_name'] = 'Administrator';
}

require_once '../config/database.php';

// Get database connection
$pdo = getDatabaseConnection();

// Get hospital name and logo from system_settings
$hospital_name = APP_NAME; // Default fallback
$hospital_display_name = null;
$hospital_logo = null;
try {
    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name', 'hospital_display_name', 'hospital_logo')");
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results as $result) {
        if ($result['setting_key'] == 'hospital_name' && $result['setting_value']) {
            $hospital_name = $result['setting_value'];
        }
        if ($result['setting_key'] == 'hospital_display_name' && $result['setting_value']) {
            $hospital_display_name = $result['setting_value'];
        }
        if ($result['setting_key'] == 'hospital_logo' && $result['setting_value']) {
            $hospital_logo = $result['setting_value'];
        }
    }
} catch (Exception $e) {
    error_log("Error fetching hospital settings: " . $e->getMessage());
}

// Use display name if available, otherwise use hospital name
$display_hospital_name = $hospital_display_name ?: $hospital_name;

$token_info = null;
$print_token = false;

// Handle direct token generation when service is clicked
if (isset($_GET['service_id']) && !empty($_GET['service_id'])) {
    try {
        $service_id = intval($_GET['service_id']);
        
        $pdo->beginTransaction();
        
        // Get service details
        $stmt = $pdo->prepare("SELECT * FROM queue_services WHERE id = ? AND status = 'active'");
        $stmt->execute([$service_id]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$service) {
            throw new Exception("Selected service is not available.");
        }
        
        // Generate token number (just sequential number without prefix)
        
        // Get next token number for today for this service (ultra-high volume optimized)
        $start_time = microtime(true);
        $today_count = getTokenCountWithCache($pdo, $service_id);
        $cache_time = (microtime(true) - $start_time) * 1000;
        
        // Log performance for monitoring
        logPerformanceMetrics('token_count_query', $cache_time, [
            'service_id' => $service_id,
            'count' => $today_count,
            'cache_used' => $cache_time < 1 // If under 1ms, likely cache hit
        ]);
        
        // Check if service has a daily token limit
        if ($service['max_tokens_per_day'] !== null && $today_count >= $service['max_tokens_per_day']) {
            throw new Exception("Daily token limit of {$service['max_tokens_per_day']} has been reached for this service. Please try again tomorrow.");
        }
        
        $token_number = (string)($today_count + 1);
        
        // Insert token (no patient details required for direct generation)
        $stmt = $pdo->prepare("
            INSERT INTO queue_tokens 
            (token_number, service_id, priority, status, issued_at, created_at) 
            VALUES (?, ?, 'normal', 'waiting', NOW(), NOW())
        ");
        
        $result = $stmt->execute([
            $token_number,
            $service_id
        ]);
        
        if ($result) {
            // Update cache for ultra-high volume performance
            TokenCache::incrementTokenCount($service_id);
            
            $token_id = $pdo->lastInsertId();
            
            // Get the created token with service details and calculate estimated time
            $stmt = $pdo->prepare("
                SELECT qt.*, qs.name as service_name, qs.estimated_time as service_avg_time,
                       qs.token_prefix, sg.name as service_group_name,
                       -- Calculate estimated time based on tokens ahead using service's average time
                       GREATEST(qs.estimated_time, (
                           SELECT COUNT(*) * qs.estimated_time 
                           FROM queue_tokens qt_pending 
                           WHERE qt_pending.service_id = qs.id 
                           AND DATE(qt_pending.issued_at) = CURDATE() 
                           AND qt_pending.status IN ('waiting', 'serving')
                           AND qt_pending.id < qt.id
                       )) as estimated_time
                FROM queue_tokens qt
                JOIN queue_services qs ON qt.service_id = qs.id
                LEFT JOIN service_groups sg ON qs.service_group_id = sg.id
                WHERE qt.id = ?
            ");
            $stmt->execute([$token_id]);
            $token_info = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $pdo->commit();
            $print_token = true;
        } else {
            throw new Exception("Failed to issue token.");
        }
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Token Issue Error: " . $e->getMessage());
        $error_message = $e->getMessage();
    }
}

// Get statistics for dashboard
try {
    // Today's tokens (optimized for high volume)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM queue_tokens 
        WHERE issued_at >= CURDATE() AND issued_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    ");
    $stmt->execute();
    $today_tokens = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Waiting tokens (optimized for high volume)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM queue_tokens 
        WHERE status = 'waiting'
        AND issued_at >= CURDATE() AND issued_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    ");
    $stmt->execute();
    $waiting_tokens = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Serving tokens (optimized for high volume)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM queue_tokens 
        WHERE status = 'serving'
        AND issued_at >= CURDATE() AND issued_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    ");
    $stmt->execute();
    $serving_tokens = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Completed tokens (optimized for high volume)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM queue_tokens 
        WHERE status = 'completed'
        AND issued_at >= CURDATE() AND issued_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    ");
    $stmt->execute();
    $completed_tokens = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
} catch (Exception $e) {
    $today_tokens = $waiting_tokens = $serving_tokens = $completed_tokens = 0;
}

// Fetch all active services grouped by service group
try {
    $stmt = $pdo->prepare("
        SELECT qs.*, sg.name as service_group_name, d.name as department_name,
               COUNT(DISTINCT qt_today.id) as today_tokens,
               COUNT(DISTINCT qt_pending.id) as pending_tokens,
               -- Calculate estimated time based on pending tokens and service's average time
               (COUNT(DISTINCT qt_pending.id) * qs.estimated_time) as calculated_estimated_time
        FROM queue_services qs
        LEFT JOIN service_groups sg ON qs.service_group_id = sg.id
        LEFT JOIN departments d ON qs.department_id = d.id
        LEFT JOIN queue_tokens qt_today ON qs.id = qt_today.service_id 
            AND qt_today.issued_at >= CURDATE() 
            AND qt_today.issued_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
        LEFT JOIN queue_tokens qt_pending ON qs.id = qt_pending.service_id 
            AND qt_pending.issued_at >= CURDATE() 
            AND qt_pending.issued_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
            AND qt_pending.status IN ('waiting', 'serving')
        WHERE qs.status = 'active'
        GROUP BY qs.id, qs.service_color
        ORDER BY sg.name, qs.name
    ");
    $stmt->execute();
    $all_services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group services by service group and add calculated estimated time
    $grouped_services = [];
    foreach ($all_services as $service) {
        // Use calculated time if there are pending tokens, otherwise use service's base estimated time
        $service['display_estimated_time'] = max($service['estimated_time'], $service['calculated_estimated_time']);
        
        $group_name = $service['service_group_name'] ?? 'Other Services';
        if (!isset($grouped_services[$group_name])) {
            $grouped_services[$group_name] = [];
        }
        $grouped_services[$group_name][] = $service;
    }
    
} catch (Exception $e) {
    $grouped_services = [];
    error_log("Services Fetch Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Issue Token - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/jpeg" />

    <!-- Fonts and icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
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
        /* Token printing window styling */
        .token-window-header {
            background: #ffffff;
            color: #333;
            padding: 25px 35px;
            font-weight: bold;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        
        .token-window-header::before {
            display: none;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 25px;
            z-index: 2;
            position: relative;
        }
        
        .hospital-logo-header {
            height: 80px;
            width: auto;
            max-width: 120px;
            object-fit: contain;
            background: transparent;
            padding: 0;
            border-radius: 0;
            box-shadow: none;
            border: none;
        }
        
        .header-hospital-info {
            display: flex;
            flex-direction: column;
        }
        
        .hospital-name-header {
            font-size: 2.0 rem;
            font-weight: 600;
            margin: 0;
            color: #2c3e50;
            letter-spacing: 0.3px;
            font-family: 'Public Sans', sans-serif;
        }
        
        .token-system-subtitle {
            font-size: 1.1rem;
            font-weight: 400;
            color: #7f8c8d;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-family: 'Public Sans', sans-serif;
        }
        
        .header-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            z-index: 2;
            position: relative;
            text-align: right;
        }
        
        .current-date {
            font-size: 1.2rem;
            font-weight: 500;
            margin: 0;
            color: #34495e;
            font-family: 'Public Sans', sans-serif;
        }
        
        .current-time {
            font-size: 1.6rem;
            font-weight: 600;
            margin: 5px 0 0 0;
            color: #2c3e50;
            letter-spacing: 1px;
            font-family: 'Public Sans', sans-serif;
        }
        
        .time-zone {
            font-size: 0.9rem;
            color: #95a5a6;
            margin-top: 3px;
            font-family: 'Public Sans', sans-serif;
        }
        
        /* Fullscreen mode for touchscreen - Complete elimination of white space */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body {
            height: 100vh;
            overflow: hidden;
            background: #f4f6f9;
        }
        
        .wrapper {
            height: 100vh;
            overflow: hidden;
        }
        
        .main-panel {
            margin: 0 !important;
            width: 100% !important;
            height: 100vh;
            overflow: hidden;
            background: #f4f6f9;
        }
        
        .sidebar {
            display: none !important;
        }
        
        .navbar {
            display: none !important;
        }
        
        .page-header {
            display: none !important;
        }
        
        .footer {
            display: none !important;
        }
        
        .container {
            max-width: 100% !important;
            height: 100vh;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
        }
        
        .page-inner {
            flex: 1;
            display: flex;
            flex-direction: column;
            height: calc(100vh - 80px);
            padding: 8px 15px;
            overflow: hidden;
        }
        
        /* Compact main title - removed since header replaces it */
        .main-title {
            display: none;
        }
        
        /* Services container - fills remaining space */
        .services-container {
            flex: 1;
            overflow-y: auto;
            padding: 5px 0 15px 0;
            background: transparent;
        }
        
        /* Compact service cards with larger fonts and two-column within groups */
        .service-card {
            transition: all 0.2s ease;
            cursor: pointer;
            border: 1px solid #e9ecef;
            margin-bottom: 10px;
            min-height: 75px;
            border-radius: 6px;
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
        }
        
        .service-card:hover, .service-card:active {
            transform: scale(1.01);
            box-shadow: 0 3px 10px rgba(21, 114, 232, 0.2);
            border-color: #1572e8;
            background: linear-gradient(135deg, #1572e8 0%, #0d47a1 100%);
            color: white;
        }
        
        .service-card:hover .card-title,
        .service-card:active .card-title {
            color: white;
        }
        
        .service-card:hover .stat-item,
        .service-card:active .stat-item {
            color: rgba(255,255,255,0.9) !important;
        }
        
        /* Disabled service card styling */
        .service-card.service-disabled {
            background: #f8f9fa;
            border-color: #dee2e6;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .service-card.service-disabled:hover {
            transform: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
            border-color: #dee2e6;
            background: #f8f9fa;
            color: inherit;
        }
        
        .service-card.service-disabled .card-title {
            color: #6c757d;
        }
        
        .service-card.service-disabled .stat-item {
            color: #adb5bd !important;
        }
        
        .service-card .card-body {
            padding: 12px;
        }
        
        .service-header {
            margin-bottom: 10px;
        }
        
        .card-title {
            font-size: 1rem;
            font-weight: bold;
            margin-bottom: 0;
            line-height: 1.3;
            color: #333;
            min-height: 20px;
        }
        
        .service-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .stat-item {
            font-size: 0.85rem;
            color: #666;
            font-weight: 600;
            margin-bottom: 2px;
        }
        
        /* Service group styling for two-column layout */
        .service-group {
            margin-bottom: 12px;
            height: fit-content;
        }
        
        .service-group-header {
            background: linear-gradient(135deg, #1572e8 0%, #0d47a1 100%);
            color: white;
            padding: 12px 16px;
            border-radius: 6px 6px 0 0;
            margin-bottom: 0;
            font-weight: bold;
            font-size: 1.05rem;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .service-group-content {
            border: 1px solid #e9ecef;
            border-top: none;
            border-radius: 0 0 6px 6px;
            padding: 12px;
            background: #f8f9fa;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        /* Two-column group layout */
        .services-container .row {
            margin: 0;
        }
        
        .services-container > .row > .col-6 {
            padding-left: 8px;
            padding-right: 8px;
        }
        
        /* Two-column service layout within groups */
        .service-group-content .row {
            margin-left: -4px;
            margin-right: -4px;
        }
        
        .service-group-content .col-6 {
            padding-left: 4px;
            padding-right: 4px;
        }
        
        /* Enhanced scrollbar */
        .services-container::-webkit-scrollbar {
            width: 8px;
        }
        
        .services-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }
        
        .services-container::-webkit-scrollbar-thumb {
            background: #1572e8;
            border-radius: 4px;
        }
        
        .services-container::-webkit-scrollbar-thumb:hover {
            background: #0d47a1;
        }
        
        /* Remove any default margins */
        .row {
            margin: 0;
        }
        
        .col-md-12 {
            padding: 0;
        }
        
        /* Alert styling */
        .alert {
            margin-bottom: 10px;
            border-radius: 6px;
        }
        
        .service-group-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 10px 10px 0 0;
            margin-bottom: 0;
            font-weight: bold;
            font-size: 1.1rem;
            text-align: center;
        }
        
        .service-group-content {
            border: 2px solid #ddd;
            border-top: none;
            border-radius: 0 0 10px 10px;
            padding: 15px;
            background: #f8f9fa;
        }
        
        .card-title {
            font-size: 1rem;
            font-weight: bold;
            margin-bottom: 8px;
            line-height: 1.2;
        }
        
        .badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            margin-right: 5px;
        }
        
        .token-stats {
            font-size: 0.85rem;
            color: #666;
            font-weight: 600;
        }
        
        .service-card .card-body {
            padding: 12px;
        }
        
        /* Compact group layout */
        .service-group {
            margin-bottom: 20px;
        }
        
        /* Scrollbar styling */
        .services-container::-webkit-scrollbar {
            width: 6px;
        }
        
        .services-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }
        
        .services-container::-webkit-scrollbar-thumb {
            background: #1572e8;
            border-radius: 3px;
        }
        
        .services-container::-webkit-scrollbar-thumb:hover {
            background: #0d47a1;
        }
        
        .service-group-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px 15px 0 0;
            margin-bottom: 0;
            font-weight: bold;
            font-size: 1.4rem;
            text-align: center;
        }
        
        .service-group-content {
            border: 2px solid #ddd;
            border-top: none;
            border-radius: 0 0 15px 15px;
            padding: 30px;
            background: #f8f9fa;
        }
        
        .card-title {
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 15px;
        }
        
        .badge {
            font-size: 0.9rem;
            padding: 8px 12px;
            margin-right: 8px;
        }
        
        .main-title {
            text-align: center;
            font-size: 2.5rem;
            font-weight: bold;
            color: #1572e8;
            margin-bottom: 40px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        
        .print-section {
            display: none;
        }
        
        @media print {
            body * {
                visibility: hidden;
            }
            .print-section, .print-section * {
                visibility: visible;
            }
            .print-section {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                display: block !important;
            }
        }
        
        .print-token {
            background: white;
            border: 2px solid #333;
            padding: 30px;
            text-align: center;
            max-width: 400px;
            margin: 0 auto;
            border-radius: 10px;
        }
        
        .hospital-name {
            font-size: 1.8rem;
            font-weight: bold;
            color: #1572e8;
            margin-bottom: 20px;
            border-bottom: 2px solid #1572e8;
            padding-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .hospital-logo-print {
            height: 90px;
            width: auto;
            max-width: 1000px;
            object-fit: contain;
        }
        
        .token-number-print {
            font-size: 4rem;
            font-weight: bold;
            color: #333;
            margin: 20px 0;
        }
        
        .service-name-print {
            font-size: 1.8rem;
            font-weight: bold;
            color: #1572e8;
            margin-bottom: 15px;
        }
        
        .estimated-time {
            font-size: 1.1rem;
            color: #888;
            margin-bottom: 20px;
        }
        
        .print-footer {
            font-size: 0.9rem;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }
        
        /* Touch-friendly buttons */
        .btn {
            min-height: 45px;
            font-size: 1rem;
            border-radius: 8px;
        }
    </style>
    
    <!-- Dynamic Service Colors -->
    <style>
        /* Service Group Color Preview */
        .service-colors-preview {
            display: flex;
            align-items: center;
            gap: 3px;
            margin-left: auto;
        }
        
        .color-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,0.3);
        }
        
        .color-more {
            font-size: 0.7rem;
            color: rgba(255,255,255,0.8);
            margin-left: 2px;
        }
        
        .service-group-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        <?php
        // Generate dynamic CSS for service colors
        foreach ($all_services as $service) {
            $service_color = $service['service_color'] ?? '#1572e8';
            $service_id = $service['id'];
            
            // Create a darker shade for hover effect
            $darker_color = '#';
            for ($i = 1; $i <= 6; $i += 2) {
                $hex = substr($service_color, $i, 2);
                $decimal = hexdec($hex);
                $darker = max(0, $decimal - 30); // Darken by 30
                $darker_color .= str_pad(dechex($darker), 2, '0', STR_PAD_LEFT);
            }
            
            echo "
            .service-card[data-service-id='{$service_id}'] {
                border-left: 4px solid {$service_color};
                background: linear-gradient(45deg, {$service_color}15, {$service_color}05);
            }
            
            .service-card[data-service-id='{$service_id}']:hover {
                border-left-color: {$darker_color};
                background: linear-gradient(45deg, {$service_color}25, {$service_color}10);
                box-shadow: 0 4px 12px {$service_color}30;
            }
            
            .service-card[data-service-id='{$service_id}'] .card-title {
                color: {$darker_color};
            }
            
            .service-card[data-service-id='{$service_id}']:hover .card-title {
                color: {$darker_color};
                font-weight: 600;
            }
            
            .service-card[data-service-id='{$service_id}'] .stat-item i {
                color: {$service_color};
            }
            ";
        }
        ?>
    </style>
</head>
<body style="margin: 0; padding: 0; background: #f4f6f9;">
    <div class="wrapper">
        <!-- Token Window Header -->
        <div class="token-window-header">
            <div class="header-left">
                <?php if ($hospital_logo): ?>
                    <img src="<?php echo '../' . htmlspecialchars($hospital_logo); ?>" alt="Hospital Logo" class="hospital-logo-header">
                <?php else: ?>
                    <div class="hospital-logo-header" style="display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #1572e8, #0d47a1);">
                        <i class="fas fa-hospital fa-2x" style="color: white;"></i>
                    </div>
                <?php endif; ?>
                <div class="header-hospital-info">
                    <h1 class="hospital-name-header"><?php echo htmlspecialchars($display_hospital_name); ?></h1>
                    <div class="token-system-subtitle">
                        <i class="fas fa-ticket-alt"></i>
                        <span>Token Generation System</span>
                    </div>
                </div>
            </div>
            
            <div class="header-right">
                <div class="current-date" id="currentDate"></div>
                <div class="current-time" id="currentTime"></div>
                <div class="time-zone">Local Time</div>
            </div>
        </div>
        
        <!-- Main Panel -->
        <div class="main-panel">
            <!-- Main Content -->
            <div class="container">
                <div class="page-inner">
                    <!-- Service Groups -->
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <!-- Service Selection -->
                    <div class="services-container">
                        <div class="row">
                            <?php 
                            $group_count = 0;
                            foreach ($grouped_services as $group_name => $services): 
                                $group_count++;
                            ?>
                                <div class="col-6">
                                    <div class="service-group">
                                        <div class="service-group-header">
                                            <i class="fas fa-layer-group"></i> <?php echo htmlspecialchars($group_name); ?>
                                            <div class="service-colors-preview">
                                                <?php foreach (array_slice($services, 0, 4) as $service): ?>
                                                    <span class="color-dot" style="background-color: <?php echo $service['service_color'] ?? '#1572e8'; ?>"></span>
                                                <?php endforeach; ?>
                                                <?php if (count($services) > 4): ?>
                                                    <span class="color-more">+<?php echo count($services) - 4; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="service-group-content">
                                            <div class="row">
                                                <?php foreach ($services as $service): ?>
                                                    <div class="col-6">
                                                        <div class="service-card <?php echo ($service['max_tokens_per_day'] !== null && $service['today_tokens'] >= $service['max_tokens_per_day']) ? 'service-disabled' : ''; ?>" 
                                                             data-service-id="<?php echo $service['id']; ?>"
                                                             <?php if ($service['max_tokens_per_day'] === null || $service['today_tokens'] < $service['max_tokens_per_day']): ?>
                                                             onclick="generateToken(<?php echo $service['id']; ?>)"
                                                             <?php endif; ?>>
                                                            <div class="card-body">
                                                                <div class="service-header">
                                                                    <h6 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h6>
                                                                </div>
                                                                <div class="service-stats">
                                                                    <div class="stat-item">
                                                                        <i class="fas fa-clock"></i> <?php echo $service['display_estimated_time']; ?>m
                                                                    </div>
                                                                    <div class="stat-item">
                                                                        <i class="fas fa-list"></i> 
                                                                        <?php 
                                                                        echo $service['today_tokens'];
                                                                        if ($service['max_tokens_per_day'] !== null) {
                                                                            echo '/' . $service['max_tokens_per_day'];
                                                                            // Show warning if close to limit
                                                                            if ($service['today_tokens'] >= $service['max_tokens_per_day']) {
                                                                                echo ' <i class="fas fa-exclamation-triangle text-warning" title="Daily limit reached"></i>';
                                                                            }
                                                                        }
                                                                        ?>
                                                                    </div>
                                                                    <div class="stat-item">
                                                                        <i class="fas fa-hourglass-half"></i> <?php echo $service['pending_tokens']; ?>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Print Section (Hidden) -->
                    <?php if ($print_token && $token_info): ?>
                    <div class="print-section">
                        <div class="print-token" style="border-top: 6px solid <?php echo $token_info['service_color'] ?? '#1572e8'; ?>;">
                            <div class="hospital-name">
                                <?php if ($hospital_logo): ?>
                                    <img src="<?php echo '../' . htmlspecialchars($hospital_logo); ?>" alt="Hospital Logo" class="hospital-logo-print">
                                <?php endif; ?>
                            </div>
                            
                            <div class="service-name-print" style="color: <?php echo $token_info['service_color'] ?? '#1572e8'; ?>;">
                                <?php echo htmlspecialchars($token_info['service_name']); ?>
                            </div>
                            
                            <div class="token-number-print" style="background: linear-gradient(45deg, <?php echo $token_info['service_color'] ?? '#1572e8'; ?>, <?php echo $token_info['service_color'] ?? '#1572e8'; ?>aa);">
                                <?php echo htmlspecialchars($token_info['token_prefix'] . $token_info['token_number']); ?>
                            </div>
                            
                            <div class="estimated-time">
                                Estimated Service Time: <?php 
                                    $estimated_minutes = $token_info['estimated_time'];
                                    $service_time = date('h:i A', strtotime("+{$estimated_minutes} minutes"));
                                    echo $service_time;
                                ?>
                            </div>
                            
                            <div class="print-footer">
                                Issued on: <?php echo date('M j, Y \a\t g:i A', strtotime($token_info['issued_at'])); ?><br>
                                Please wait for your token to be called
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Footer -->
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>

    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    <!-- Bootstrap Notify -->
    <script src="<?php echo asset('js/plugin/bootstrap-notify/bootstrap-notify.min.js'); ?>"></script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
        // Update date and time
        function updateDateTime() {
            const now = new Date();
            
            // Format date
            const dateOptions = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            };
            const formattedDate = now.toLocaleDateString('en-US', dateOptions);
            
            // Format time
            const timeOptions = { 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit',
                hour12: true 
            };
            const formattedTime = now.toLocaleTimeString('en-US', timeOptions);
            
            // Update DOM elements
            document.getElementById('currentDate').textContent = formattedDate;
            document.getElementById('currentTime').textContent = formattedTime;
        }
        
        function generateToken(serviceId) {
            // Show loading state
            const card = event.currentTarget;
            const originalContent = card.innerHTML;
            card.innerHTML = '<div class="card-body text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><br><br>Generating Token...</div>';
            
            // Redirect to generate token
            window.location.href = '?service_id=' + serviceId;
        }

        function printToken() {
            window.print();
        }

        // Auto-print when token is generated and redirect back to clean URL
        <?php if ($print_token && $token_info): ?>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-print immediately
            setTimeout(function() {
                window.print();
                
                // After printing, redirect to clean URL to remove parameters
                setTimeout(function() {
                    window.location.href = window.location.pathname;
                }, 1000);
            }, 500);
        });
        <?php endif; ?>

        // Make app full screen on load for touchscreen devices
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize date and time
            updateDateTime();
            // Update every second
            setInterval(updateDateTime, 1000);
            
            // Request fullscreen on touchscreen devices
            if ('ontouchstart' in window || navigator.maxTouchPoints > 0) {
                // Check if fullscreen is available
                if (document.documentElement.requestFullscreen) {
                    document.documentElement.requestFullscreen().catch(err => {
                        console.log('Fullscreen request failed:', err);
                    });
                } else if (document.documentElement.webkitRequestFullscreen) {
                    document.documentElement.webkitRequestFullscreen().catch(err => {
                        console.log('Webkit fullscreen request failed:', err);
                    });
                } else if (document.documentElement.msRequestFullscreen) {
                    document.documentElement.msRequestFullscreen().catch(err => {
                        console.log('MS fullscreen request failed:', err);
                    });
                }
            }
        });

        // Add touch feedback for service cards
        document.addEventListener('DOMContentLoaded', function() {
            const serviceCards = document.querySelectorAll('.service-card');
            serviceCards.forEach(card => {
                card.addEventListener('touchstart', function() {
                    this.style.transform = 'scale(0.98)';
                });
                
                card.addEventListener('touchend', function() {
                    this.style.transform = 'scale(1.05)';
                });
            });
        });
    </script>
</body>
</html>
