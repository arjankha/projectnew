<?php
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

// Get all active queue services grouped by service groups
$services_stmt = $pdo->prepare("
    SELECT 
        s.id,
        s.name,
        s.token_prefix,
        s.description,
        s.service_color,
        sg.name as service_group_name,
        COUNT(CASE WHEN qt.status = 'waiting' AND DATE(qt.issued_at) = CURDATE() THEN 1 END) as waiting_count,
        COUNT(CASE WHEN qt.status = 'serving' AND DATE(qt.issued_at) = CURDATE() THEN 1 END) as serving_count,
        COUNT(CASE WHEN qt.status = 'completed' AND DATE(qt.issued_at) = CURDATE() THEN 1 END) as completed_count
    FROM queue_services s
    LEFT JOIN service_groups sg ON s.service_group_id = sg.id
    LEFT JOIN queue_tokens qt ON s.id = qt.service_id
    WHERE s.status = 'active'
    GROUP BY s.id, s.name, s.token_prefix, s.description, s.service_color, sg.name
    ORDER BY sg.name, s.name
");
$services_stmt->execute();
$all_services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);

// Group services by service group
$grouped_services = [];
foreach ($all_services as $service) {
    $group_name = $service['service_group_name'] ?? 'Other Services';
    if (!isset($grouped_services[$group_name])) {
        $grouped_services[$group_name] = [];
    }
    $grouped_services[$group_name][] = $service;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Queue Service - <?php echo htmlspecialchars($display_hospital_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .wrapper {
            min-height: 100vh;
        }

        /* Token Window Header */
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
            gap: 5px;
        }

        .hospital-name-header {
            font-size: 2.2rem;
            font-weight: 700;
            margin: 0;
            color: #1572e8;
            letter-spacing: -0.5px;
        }

        .token-system-subtitle {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
            color: #6c757d;
            font-weight: 500;
        }

        .token-system-subtitle i {
            color: #1572e8;
        }

        .header-right {
            text-align: right;
            z-index: 2;
            position: relative;
        }

        .current-date {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: #495057;
        }

        .current-time {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
            font-family: 'Courier New', monospace;
            color: #1572e8;
        }

        .time-zone {
            font-size: 0.85rem;
            color: #6c757d;
        }

        /* Main Content */
        .main-panel {
            padding: 40px;
        }

        .main-title {
            text-align: center;
            font-size: 2.5rem;
            font-weight: bold;
            color: #1572e8;
            margin-bottom: 40px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }

        /* Service Group Styles */
        .service-group {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            border: 1px solid #e9ecef;
        }

        .service-group-header {
            background: linear-gradient(135deg, #1572e8, #0d47a1);
            color: white;
            padding: 20px 25px;
            font-weight: 600;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .service-group-header i {
            margin-right: 10px;
            font-size: 1.1rem;
        }

        .service-colors-preview {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .color-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.8);
            display: inline-block;
        }

        .color-more {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
        }

        .service-group-content {
            padding: 25px;
        }

        .service-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: none;
            border-radius: 15px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            height: 100%;
            overflow: hidden;
            margin-bottom: 20px;
            border: 2px solid transparent;
        }

        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.2);
            border-color: #1572e8;
        }

        .service-card .card-body {
            padding: 1.5rem;
            text-align: center;
        }

        .service-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: white;
            font-size: 1.5rem;
        }

        .service-name {
            font-size: 1.2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }

        .service-prefix {
            background: #e9ecef;
            color: #495057;
            padding: 0.2rem 0.6rem;
            border-radius: 15px;
            font-weight: 600;
            font-size: 0.8rem;
            display: inline-block;
            margin-bottom: 1rem;
        }

        .stats-row {
            display: flex;
            justify-content: space-around;
            margin-top: 1rem;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0;
        }

        .stat-label {
            font-size: 0.7rem;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .waiting { color: #ffc107; }
        .serving { color: #28a745; }
        .completed { color: #6c757d; }

        @media (max-width: 768px) {
            .token-window-header {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .header-left {
                flex-direction: column;
                gap: 10px;
            }

            .hospital-name-header {
                font-size: 1.5rem;
            }

            .main-panel {
                padding: 20px;
            }

            .service-group-header {
                padding: 15px 20px;
                font-size: 1.1rem;
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }

            .service-group-content {
                padding: 15px;
            }

            .service-card .card-body {
                padding: 1rem;
            }
            
            .service-icon {
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
            }
            
            .service-name {
                font-size: 1rem;
            }

            .stat-number {
                font-size: 1.2rem;
            }

            .stat-label {
                font-size: 0.6rem;
            }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Token Window Header -->
        <div class="token-window-header">
            <div class="header-left">
                <?php if ($hospital_logo): ?>
                    <img src="<?php echo '../' . htmlspecialchars($hospital_logo); ?>" alt="Hospital Logo" class="hospital-logo-header">
                <?php else: ?>
                    <div class="hospital-logo-header" style="height: 80px; width: 80px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #1572e8, #0d47a1); border-radius: 10px;">
                        <i class="fas fa-hospital fa-2x" style="color: white;"></i>
                    </div>
                <?php endif; ?>
                <div class="header-hospital-info">
                    <h1 class="hospital-name-header"><?php echo htmlspecialchars($display_hospital_name); ?></h1>
                    <div class="token-system-subtitle">
                        <i class="fas fa-tv"></i>
                        <span>Display Service Selection</span>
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
            <h1 class="main-title">
                <i class="fas fa-tv"></i> Select Queue Service for Display
            </h1>

            <div class="container-fluid">
                <?php if (!empty($grouped_services)): ?>
                    <?php foreach ($grouped_services as $group_name => $services): ?>
                        <div class="service-group">
                            <div class="service-group-header">
                                <div>
                                    <i class="fas fa-layer-group"></i> <?php echo htmlspecialchars($group_name); ?>
                                </div>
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
                                <div class="row g-3">
                                    <?php foreach ($services as $service): ?>
                                        <div class="col-lg-4 col-md-6 col-sm-6">
                                            <div class="service-card" onclick="selectService(<?php echo $service['id']; ?>, '<?php echo htmlspecialchars($service['name']); ?>')">
                                                <div class="card-body">
                                                    <div class="service-icon" style="background: linear-gradient(135deg, <?php echo $service['service_color'] ?? '#1572e8'; ?>, <?php echo adjustBrightness($service['service_color'] ?? '#1572e8', -20); ?>);">
                                                        <i class="fas fa-stethoscope"></i>
                                                    </div>
                                                    
                                                    <h3 class="service-name"><?php echo htmlspecialchars($service['name']); ?></h3>
                                                    
                                                    <div class="service-prefix">
                                                        Token: <?php echo htmlspecialchars($service['token_prefix']); ?>
                                                    </div>
                                                    
                                                    <?php if ($service['description']): ?>
                                                        <p class="text-muted mb-3" style="font-size: 0.8rem;"><?php echo htmlspecialchars($service['description']); ?></p>
                                                    <?php endif; ?>
                                                    
                                                    <div class="stats-row">
                                                        <div class="stat-item">
                                                            <div class="stat-number waiting"><?php echo $service['waiting_count']; ?></div>
                                                            <div class="stat-label">Waiting</div>
                                                        </div>
                                                        <div class="stat-item">
                                                            <div class="stat-number serving"><?php echo $service['serving_count']; ?></div>
                                                            <div class="stat-label">Serving</div>
                                                        </div>
                                                        <div class="stat-item">
                                                            <div class="stat-number completed"><?php echo $service['completed_count']; ?></div>
                                                            <div class="stat-label">Completed</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center mt-5">
                        <div class="alert alert-warning d-inline-block">
                            <i class="fas fa-exclamation-triangle"></i>
                            No active queue services found.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update current date and time
        function updateDateTime() {
            const now = new Date();
            
            // Format date
            const dateOptions = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            };
            document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', dateOptions);
            
            // Format time
            const timeOptions = { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit',
                hour12: true 
            };
            document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', timeOptions);
        }

        // Update time every second
        updateDateTime();
        setInterval(updateDateTime, 1000);

        function selectService(serviceId, serviceName) {
            // Directly redirect to polling display
            window.location.href = "polling-display.php?service_id=" + serviceId + "&service_name=" + encodeURIComponent(serviceName);
        }

        // Auto-refresh every 30 seconds to update counts
        setTimeout(function() {
            window.location.reload();
        }, 30000);
    </script>

</body>
</html>
