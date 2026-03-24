<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Function to darken a hex color
function darkenColor($hex, $percent) {
    $hex = str_replace('#', '', $hex);
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    $r = max(0, $r - ($r * $percent / 100));
    $g = max(0, $g - ($g * $percent / 100));
    $b = max(0, $b - ($b * $percent / 100));
    
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// Get database connection
$pdo = getDatabaseConnection();

// Get queue language setting
$queue_language = 'en'; // Default to English
try {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'queue_language'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result && $result['setting_value']) {
        $queue_language = $result['setting_value'];
        error_log("Queue language from database: " . $queue_language);
    }
} catch (Exception $e) {
    error_log("Error fetching queue language setting: " . $e->getMessage());
}
// Map language code for audio files (ne/np -> np for Nepali audio files)
$audio_language = ($queue_language === 'en') ? 'en' : 'np';
error_log("Queue language setting: " . $queue_language . ", mapped to audio language: " . $audio_language);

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

// Get service information
$default_service_id = 11;
$service_id = isset($_GET['service_id']) ? (int)$_GET['service_id'] : $default_service_id;
$service_name = isset($_GET['service_name']) ? htmlspecialchars($_GET['service_name']) : 'General Registration';

// Store service_id in JavaScript for persistence
echo "<script>
    if (window.localStorage) {
        // If service_id is in URL, update localStorage
        if (" . (isset($_GET['service_id']) ? "true" : "false") . ") {
            localStorage.setItem('lastServiceId', '$service_id');
            localStorage.setItem('lastServiceName', '" . addslashes($service_name) . "');
        } else {
            // If no service_id in URL, try to get from localStorage
            var savedServiceId = localStorage.getItem('lastServiceId');
            if (savedServiceId) {
                window.location.href = window.location.pathname + '?service_id=' + savedServiceId;
            }
        }
    }
</script>";

// Get service prefix and scroll text from database
$service_prefix = '';
$service_scroll_text = '';
$service_color = '#1572e8'; // Default color
try {
    $stmt = $pdo->prepare("SELECT token_prefix, scroll_text, service_color FROM queue_services WHERE id = ?");
    $stmt->execute([$service_id]);
    $service_data = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($service_data) {
        if ($service_data['token_prefix']) {
            $service_prefix = $service_data['token_prefix'];
        }
        if ($service_data['scroll_text']) {
            $service_scroll_text = $service_data['scroll_text'];
        }
        if ($service_data['service_color']) {
            $service_color = $service_data['service_color'];
        }
    }
} catch (Exception $e) {
    error_log("Error fetching service data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="#ffffff">
    <meta name="android-app-capable" content="yes">
    <title>Queue Display - <?php echo htmlspecialchars($display_hospital_name); ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        * {
            -webkit-backface-visibility: hidden;
            backface-visibility: hidden;
            -webkit-transform: translateZ(0);
            transform: translateZ(0);
        }
        
        body {
            background: linear-gradient(135deg, #f4f6f9 0%, #e9ecef 100%);
            font-family: 'Inter', 'Segoe UI', 'Roboto', -apple-system, BlinkMacSystemFont, sans-serif;
            margin: 0;
            padding: 0;
            height: 100vh;
            overflow: hidden;
            color: #333;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
            font-weight: 500;
            -webkit-text-size-adjust: none;
            text-size-adjust: none;
        }
        
        /* Android TV Specific Optimizations */
        @media screen and (min-width: 1920px) and (max-width: 3839px) and (-webkit-device-pixel-ratio: 1) {
            body {
                font-size: 20px;
            }
            
            .token-number-large {
                font-size: clamp(8rem, 16vw, 12rem) !important;
            }
            
            .counter-name-large {
                font-size: clamp(3rem, 6vw, 4rem) !important;
            }
        }
        
        /* Base TV Display Optimizations */
        @media screen and (min-width: 1280px) and (max-width: 1919px) { /* 32" TV (1366x768 or 1920x1080) */
            body {
                font-size: 16px;
            }
            .token-number-large {
                font-size: clamp(6rem, 12vw, 8rem) !important;
            }
            .service-name-title {
                font-size: clamp(2.5rem, 4vw, 3.5rem) !important;
            }
            .counter-name-large {
                font-size: clamp(2rem, 3vw, 2.5rem) !important;
            }
            /* "Now Serving" text */
            .current-token-card > div:nth-child(2) {
                font-size: 2rem !important;
                margin-bottom: 20px !important;
            }
        }

        /* 43" TV Specific Layout */
        @media screen and (min-width: 1920px) and (max-width: 3839px) {
            body {
                font-size: 18px;
            }
            
            /* Header adjustments */
            .token-window-header {
                height: 100px;
                padding: 15px 40px;
            }
            
            .hospital-name-header {
                font-size: 2.2rem;
            }
            
            .token-system-subtitle {
                font-size: 1.1rem;
            }
            
            .current-time {
                font-size: 1.8rem;
            }
            
            /* Main content layout */
            .left-side {
                top: 100px;
                height: calc(100% - 100px);
                padding: 40px;
            }
            
            .right-side {
                top: 100px;
                height: calc(100% - 100px);
                padding: 30px;
            }
            
            /* Current token display */
            .current-token-card {
                padding: 50px;
            }
            
            .token-number-large {
                font-size: clamp(8rem, 14vw, 11rem);
                line-height: 1.1;
                margin: 30px 0;
            }
            
            .service-name-title {
                font-size: clamp(2.8rem, 4.5vw, 3.8rem) !important;
                margin-bottom: 25px !important;
            }
            
            .counter-name-large {
                font-size: clamp(2.5rem, 4vw, 3.5rem);
                margin-top: 25px;
            }
            
            /* Recent calls section */
            .recent-calls-grid {
                gap: 25px;
                padding: 25px;
            }
            
            .recent-call-square {
                min-height: 140px;
                padding: 20px;
            }
            
            .recent-token-square {
                font-size: clamp(2.2rem, 3.5vw, 3rem);
                margin-bottom: 12px;
            }
            
            .recent-counter-square {
                font-size: clamp(1.1rem, 1.8vw, 1.4rem);
                line-height: 1.3;
            }
            
            /* Info bar */
            .info-bar {
                font-size: 1.4rem;
                padding: 15px 0;
            }
        }

        /* 43" TV Specific Optimizations */
        @media screen and (min-width: 1920px) and (max-width: 3839px) { /* 43" TVs (1920x1080 or 2K) */
            body {
                font-size: 18px;
            }
            .token-number-large {
                font-size: clamp(7rem, 13vw, 10rem);
                line-height: 1.1;
                margin: 30px 0;
            }
            .service-name-title {
                font-size: clamp(2.8rem, 4.5vw, 3.8rem) !important;
            }
            .counter-name-large {
                font-size: clamp(2.5rem, 4vw, 3.5rem);
            }
            /* Token announcement popup adjustments */
            .token-announcement {
                width: min(1000px, 65vw);
                padding: min(25px, 5vh);
            }
            .token-call {
                font-size: min(100px, 13vw);
                padding: min(25px, 3vh) 0;
            }
            .counter-call {
                font-size: min(40px, 5vw);
                padding: min(15px, 2vh) 0;
            }
            .announcement-content i {
                font-size: min(60px, 8vw);
            }
        }

        @media screen and (min-width: 3840px) { /* 4K and above */
            body {
                font-size: 36px;
            }
            .token-number-large {
                font-size: clamp(16rem, 25vw, 32rem);
            }
            .service-name-title {
                font-size: clamp(5rem, 10vw, 9rem) !important;
            }
        }

        /* TV-specific optimizations */
        @media screen and (min-width: 1280px) { /* 32" TV and up */
            .token-number-large, .recent-token-square {
                text-shadow: 0 4px 12px rgba(0,0,0,0.3);
                letter-spacing: 0.02em;
            }
            
            .service-name-title, .counter-name-large, .recent-counter-square {
                text-shadow: 0 2px 8px rgba(0,0,0,0.25);
                letter-spacing: 0.01em;
            }
        }
        
        /* Prevent screen burn-in */
        /* Enhanced anti-burn-in animations */
        @keyframes subtle-move {
            0% { transform: translateY(0) translateX(0); opacity: 1; }
            25% { transform: translateY(2px) translateX(1px); opacity: 0.98; }
            50% { transform: translateY(3px) translateX(0); opacity: 0.96; }
            75% { transform: translateY(1px) translateX(-1px); opacity: 0.98; }
            100% { transform: translateY(0) translateX(0); opacity: 1; }
        }

        /* Screen saver effect for long idle periods */
        @keyframes screen-saver {
            0%, 100% { filter: brightness(1) contrast(1); }
            50% { filter: brightness(0.95) contrast(0.98); }
        }

        .current-token-card {
            animation: screen-saver 180s infinite;
        }
        .left-side {
            position: absolute;
            width: calc(65%);
            height: calc(100% - 80px);
            left: 0;
            top: 80px;
            background: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: min(40px, 4vh);
        }
        .right-side {
            position: absolute;
            width: calc(35%);
            height: calc(100% - 80px);
            right: 0;
            top: 80px;
            background: white;
            display: flex;
            flex-direction: column;
            justify-content: flex-end; /* Changed to align content to bottom */
            align-items: stretch;
            padding: min(30px, 3vh);
            animation: subtle-move 180s infinite alternate reverse;
            overflow: hidden; /* Prevent scrolling */
        }
        
        /* Optimize layout for 43" TV */
        @media screen and (min-width: 1920px) and (max-width: 3839px) {
            .left-side {
                width: calc(70%);
                padding: 50px;
            }
            .right-side {
                width: calc(30%);
                padding: 40px;
            }
        }
        
        /* TV-specific aspect ratio optimizations */
        @media screen and (min-aspect-ratio: 16/9) {
            .left-side {
                width: calc(65%);
                padding: min(50px, 5vh);
            }
            .right-side {
                width: calc(35%);
            }
        }
        
        /* MyMediQ Theme Colors - Dynamic based on service color */
        :root {
            --service-color: <?php echo $service_color; ?>;
            --service-color-dark: <?php echo darkenColor($service_color, 20); ?>;
        }
        .primary-bg { background: linear-gradient(135deg, var(--service-color), var(--service-color-dark)); }
        .primary-color { color: var(--service-color); }
        .text-primary-custom { color: var(--service-color); }
        
        /* Current Token Display - Enhanced for visibility */
        .current-token-card {
            background: linear-gradient(135deg, var(--service-color), var(--service-color-dark));
            border-radius: 20px;
            padding: 60px 40px;
            text-align: center;
            color: white;
            width: 100%;
            height: calc(100% - 40px);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            box-shadow: 0 15px 40px rgba(21, 114, 232, 0.4);
        }
        .token-number-large {
            font-size: clamp(8rem, 15vw, 16rem); /* Responsive font size */
            font-weight: bold;
            font-family: 'Inter', 'Segoe UI', 'Roboto', -apple-system, BlinkMacSystemFont, sans-serif;
            text-shadow: 3px 3px 6px rgba(0,0,0,0.4);
            margin: 40px 0;
            line-height: 1;
        }
        .counter-name-large {
            font-size: 4rem;
            font-weight: 600;
            margin-top: 20px;
            opacity: 0.95;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        /* Recent Calls Section - Square Grid Layout */
        .recent-calls-card {
            background: white;
            border-radius: 12px;
            padding: 12px;
            width: 100%;
            max-height: 90vh; /* Limit maximum height */
            box-shadow: 0 4px 15px rgba(21, 114, 232, 0.1);
            border: 2px solid #f0f4ff;
            display: flex;
            flex-direction: column;
            margin-bottom: 60px; /* Add space for info bar */
        }

        .recent-calls-list {
            display: flex;
            flex-direction: column;
            gap: 8px; /* Reduced gap to fit better */
            padding: 12px;
            overflow: hidden; /* Prevent scrolling */
        }

        .recent-call-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border: 2px solid var(--service-color);
            border-radius: 8px;
            padding: 15px; /* Reduced padding */
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 70px; /* Fixed height */
            margin-bottom: 8px; /* Add space between items */
        }

        .recent-call-row:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(21, 114, 232, 0.15);
        }

        .recent-token {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 2.2rem; /* Increased size */
            color: var(--service-color);
            min-width: 100px;
            text-align: center;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }

        .recent-arrow {
            color: var(--service-color);
            margin: 0 20px;
            opacity: 0.7;
            font-size: 1.5rem; /* Increased size */
        }

        .recent-counter {
            font-size: 1.8rem; /* Significantly increased size */
            color: #495057;
            font-weight: 600;
            flex-grow: 1;
            text-align: left;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }

        /* TV Display Optimizations */
        @media screen and (min-width: 1920px) {
            .recent-token {
                font-size: 2.8rem;
                min-width: 120px;
            }
            .recent-counter {
                font-size: 2.4rem;
            }
            .recent-call-row {
                padding: 25px 30px;
                min-height: 100px;
            }
            .recent-arrow {
                margin: 0 25px;
                font-size: 1.8rem;
            }
        }

        /* Statistics Card Styles */
        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 12px;
            width: 100%;
            box-shadow: 0 4px 15px rgba(21, 114, 232, 0.1);
            border: 2px solid #f0f4ff;
            display: flex;
            flex-direction: column;
        }

        .stats-header {
            background: linear-gradient(135deg, var(--service-color), var(--service-color-dark));
            color: white;
            margin: -12px -12px 12px -12px;
            padding: 8px 12px;
            border-radius: 10px 10px 0 0;
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            padding: 15px;
        }

        .stat-item {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border: 2px solid var(--service-color);
            border-radius: 8px;
            padding: 15px 10px;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(21, 114, 232, 0.15);
        }

        .stat-icon {
            color: var(--service-color);
            font-size: 1.8rem;
            margin-bottom: 10px;
        }

        .stat-value {
            font-family: 'Inter', sans-serif;
            font-weight: bold;
            font-size: clamp(1.8rem, 3vw, 2.2rem);
            color: var(--service-color);
            margin-bottom: 5px;
            line-height: 1;
        }

        .stat-label {
            color: #6c757d;
            font-size: clamp(0.9rem, 1.5vw, 1.1rem);
            font-weight: 600;
            text-align: center;
            line-height: 1.2;
        }

        /* 43" TV optimization for stats */
        @media screen and (min-width: 1920px) and (max-width: 3839px) {
            .stats-card {
                padding: 15px;
            }
            
            .stats-header {
                padding: 12px 15px;
                font-size: 1.3rem;
            }
            
            .stats-grid {
                gap: 20px;
                padding: 20px;
            }
            
            .stat-item {
                padding: 20px 15px;
            }
            
            .stat-icon {
                font-size: 2.2rem;
                margin-bottom: 15px;
            }
            
            .stat-value {
                font-size: clamp(2.2rem, 3.5vw, 2.8rem);
            }
            
            .stat-label {
                font-size: clamp(1.1rem, 1.8vw, 1.3rem);
            }
        }
        .recent-calls-header {
            background: linear-gradient(135deg, var(--service-color), var(--service-color-dark));
            color: white;
            margin: -12px -12px 12px -12px;
            padding: 8px 12px;
            border-radius: 10px 10px 0 0;
            font-size: 1.1rem;
            font-weight: 600;
        }
        .recent-calls-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            grid-template-rows: repeat(3, 1fr);
            gap: 20px;
            padding: 20px 15px;
            flex: 1;
            align-content: stretch;
            height: calc(100% - 60px); /* Account for header */
        }
        .recent-call-square {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border: 2px solid var(--service-color);
            border-radius: 8px;
            padding: 12px 10px;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100px; /* Reduced height */
            max-height: 120px; /* Added max height */
        }
        .recent-call-square:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(21, 114, 232, 0.15);
        }
        .recent-token-square {
            font-family: 'Inter', 'Segoe UI', 'Roboto', -apple-system, BlinkMacSystemFont, sans-serif;
            font-weight: bold;
            font-size: clamp(1.8rem, 3vw, 2.2rem); /* Further reduced size */
            color: var(--service-color);
            margin-bottom: 8px; /* Reduced margin */
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
            line-height: 1;
        }
        .recent-counter-square {
            color: #6c757d;
            font-size: clamp(0.9rem, 1.5vw, 1.2rem); /* Further reduced size */
            font-weight: 600;
            text-align: center;
            line-height: 1.1; /* Tighter line height */
            text-shadow: 0 1px 1px rgba(0,0,0,0.1);
        }
        
        /* Right side grid layout */
        .recent-calls-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            grid-template-rows: repeat(3, minmax(100px, auto));
            gap: 12px; /* Reduced gap */
            padding: 12px; /* Reduced padding */
            width: 100%;
            height: auto; /* Allow natural height */
        }

        .recent-call-item {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            border: 2px solid #f0f0f0;
            transition: transform 0.2s ease;
        }

        .recent-call-item:hover {
            transform: translateY(-2px);
            border-color: var(--service-color);
        }

        .recent-token {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--service-color);
            margin-bottom: 8px;
            line-height: 1;
        }

        .recent-counter {
            font-size: 1.2rem;
            color: #444;
            font-weight: 600;
        }
        .table tbody tr:nth-child(even) {
            background-color: #fafafa;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        /* Token number formatting */
        .table td.token-number {
            font-weight: 700;
            color: var(--service-color);
            font-size: 1.3rem;
        }
        .table td.counter-name {
            font-weight: 600;
        }
        .table td.call-time {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Info bar */
        .info-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 50px; /* Fixed height */
            background: linear-gradient(135deg, var(--service-color), var(--service-color-dark));
            color: white;
            font-size: 1.2em;
            font-weight: bold;
            white-space: nowrap;
            overflow: hidden;
            padding: 10px 0;
            z-index: 999;
            display: flex;
            align-items: center;
        }
        .scroll-text {
            display: inline-block;
            padding-left: 100%;
            animation: scroll 35s linear infinite;
        }
        @keyframes scroll {
            0% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }
        
        /* Status indicator - Hidden */
        .status-indicator {
            display: none;
            position: fixed;
            top: 10px;
            right: 10px;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            z-index: 1000;
            font-weight: 500;
        }
        .connected { background: #28a745; color: white; }
        .loading { background: #ffc107; color: black; }
        .error { background: #dc3545; color: white; }
        
        .bold { font-weight: bold; }

        /* Hospital Header Styles */
        .token-window-header {
            background: #ffffff;
            color: #333;
            padding: 10px 20px; /* Reduced padding */
            font-weight: bold;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            overflow: hidden;
            height: 80px; /* Fixed height for better space management */
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
            z-index: 2;
            position: relative;
        }

        .hospital-logo-header {
            height: 60px;
            width: auto;
            max-width: 100px;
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
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
            color: var(--service-color);
            letter-spacing: -0.5px;
        }

        .token-system-subtitle {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 500;
        }

        .token-system-subtitle i {
            color: var(--service-color);
        }

        .header-right {
            text-align: right;
            z-index: 2;
            position: relative;
        }

        .current-date {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: #495057;
        }

        .current-time {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            font-family: 'Inter', 'Segoe UI', 'Roboto', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--service-color);
        }

        .time-zone {
            font-size: 0.8rem;
            color: #6c757d;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .service-name-title {
                font-size: 4rem !important;
            }
            
            .recent-token-square {
                font-size: 3.8rem;
            }
            
            .recent-counter-square {
                font-size: 1.4rem;
            }
            
            .recent-call-square {
                min-height: 200px;
                padding: 30px;
            }
        }
        
        @media (max-width: 992px) {
            .service-name-title {
                font-size: 3.5rem !important;
            }
            
            .recent-calls-grid {
                grid-template-columns: repeat(2, 1fr);
                grid-template-rows: repeat(3, 1fr);
                gap: 15px;
            }
            
            .recent-token-square {
                font-size: 3.2rem;
            }
            
            .recent-counter-square {
                font-size: 1.3rem;
            }
            
            .recent-call-square {
                min-height: 180px;
                padding: 25px;
            }
            
            .stats-container {
                grid-template-columns: repeat(3, 1fr);
                grid-template-rows: repeat(2, 1fr);
                gap: 12px;
            }
        }
        
        @media (max-width: 768px) {
            .token-window-header {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
            }
            
            .left-side {
                top: 140px;
                height: calc(100% - 140px);
            }
            
            .right-side {
                top: 140px;
                height: calc(100% - 140px);
            }
            
            .recent-calls-grid {
                grid-template-columns: repeat(2, 1fr);
                grid-template-rows: repeat(3, 1fr);
                gap: 12px;
            }
            
            .header-left {
                gap: 15px;
            }
            
            .hospital-logo-header {
                height: 50px;
                max-width: 80px;
            }
            
            .hospital-name-header {
                font-size: 1.5rem;
            }
            
            .current-time {
                font-size: 1.3rem;
            }
            
            .service-name-title {
                font-size: 3rem !important;
            }
            
            .token-number-large {
                font-size: 8rem;
            }
            
            .counter-name-large {
                font-size: 2.5rem;
            }
            
            .recent-calls-grid {
                grid-template-columns: repeat(2, 1fr);
                grid-template-rows: repeat(2, 1fr);
                gap: 15px;
            }
            
            .recent-token-square {
                font-size: 2.8rem;
            }
            
            .recent-counter-square {
                font-size: 1.1rem;
            }
            
            .recent-call-square {
                min-height: 160px;
                padding: 20px;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            
            .stat-number {
                font-size: 2rem;
            }
        }
        
        @media (max-width: 576px) {
            .service-name-title {
                font-size: 2.5rem !important;
            }
            
            .token-number-large {
                font-size: 6rem;
            }
            
            .counter-name-large {
                font-size: 2rem;
            }
            
            .recent-token-square {
                font-size: 2.2rem;
            }
            
            .recent-counter-square {
                font-size: 1rem;
            }
            
            .recent-call-square {
                min-height: 140px;
                padding: 15px;
            }
            
            .recent-calls-grid {
                gap: 12px;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }
            
            .stat-number {
                font-size: 1.8rem;
            }
            
            .stat-label {
                font-size: 0.8rem;
            }
        }
        
        @media (max-width: 400px) {
            .service-name-title {
                font-size: 2rem !important;
            }
            
            .token-number-large {
                font-size: 5rem;
            }
            
            .counter-name-large {
                font-size: 1.5rem;
            }
            
            .recent-token-square {
                font-size: 1.8rem;
            }
            
            .recent-counter-square {
                font-size: 0.9rem;
            }
            
            .recent-call-square {
                min-height: 120px;
                padding: 12px;
            }
            
            .stats-container {
                grid-template-columns: repeat(1, 1fr);
                gap: 6px;
            }
        }

        /* Token Announcement Popup Styles - Enhanced Responsive Design */
        .token-announcement {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: var(--service-color);
            color: white;
            padding: clamp(20px, 5vh, 60px);
            border-radius: clamp(20px, 3.5vh, 40px);
            border: clamp(3px, 0.4vh, 6px) solid white;
            outline: clamp(3px, 0.4vh, 6px) solid var(--service-color);
            outline-offset: clamp(3px, 0.4vh, 6px);
            z-index: 1000;
            animation: announceSlide 0.8s ease-out;
            width: clamp(300px, 80vw, 1200px); /* More responsive width */
            min-height: clamp(200px, 40vh, 600px); /* Minimum height */
            max-height: 90vh; /* Increased max height */
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: clamp(10px, 2.5vh, 30px);
            box-sizing: border-box;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
            /* Enhanced Responsive Layout for Different Screen Sizes */
            @media screen and (min-width: 1920px) and (max-width: 3839px) {
                .token-announcement {
                    padding: clamp(40px, 6vh, 80px);
                    width: clamp(800px, 70vw, 1400px);
                    border-radius: clamp(25px, 3vh, 45px);
                    min-height: clamp(300px, 50vh, 800px);
                }
                
                .token-call {
                    font-size: clamp(60px, 11vw, 120px);
                    padding: clamp(20px, 2.5vh, 40px) 0;
                }
                
                .service-call {
                    font-size: clamp(28px, 4vw, 42px);
                    padding: clamp(15px, 2vh, 30px);
                }
                
                .counter-call {
                    font-size: clamp(32px, 4.5vw, 48px);
                    padding: clamp(15px, 1.5vh, 25px) 0;
                }
                
                .announcement-content i {
                    font-size: clamp(40px, 6vw, 60px);
                    margin: clamp(10px, 1.5vh, 20px) 0;
                }
                
                .announcement-content {
                    gap: clamp(15px, 2vh, 30px);
                }
            }
            
            /* Mobile and Small Screens */
            @media screen and (max-width: 768px) {
                .token-announcement {
                    width: 90vw;
                    min-height: auto;
                    padding: clamp(15px, 4vh, 30px);
                }
                
                .token-call {
                    font-size: clamp(40px, 8vw, 60px);
                    padding: clamp(10px, 2vh, 20px) 0;
                }
                
                .service-call {
                    font-size: clamp(18px, 3.5vw, 24px);
                    padding: clamp(8px, 1.5vh, 15px);
                }
                
                .counter-call {
                    font-size: clamp(24px, 4vw, 32px);
                    padding: clamp(8px, 1.5vh, 15px) 0;
                }
            }
            
            /* Large 4K Screens */
            @media screen and (min-width: 3840px) {
                .token-announcement {
                    width: clamp(1200px, 50vw, 2000px);
                    min-height: clamp(400px, 40vh, 1000px);
                    padding: clamp(60px, 5vh, 100px);
                }
                
                .token-call {
                    font-size: clamp(80px, 8vw, 160px);
                }
                
                .service-call {
                    font-size: clamp(36px, 3vw, 56px);
                }
                
                .counter-call {
                    font-size: clamp(40px, 3.5vw, 64px);
                }
            }        /* Extra large screens (4K TVs) */
        @media screen and (min-width: 3840px) {
            .token-announcement {
                padding: min(100px, 10vh);
                width: min(1800px, 60vw);
            }
        }

        .announcement-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: clamp(15px, 2.5vh, 30px);
            width: 100%;
            padding: clamp(15px, 2.5vh, 30px);
            box-sizing: border-box;
            background: rgba(255,255,255,0.1);
            border-radius: clamp(15px, 2vh, 25px);
            border: clamp(2px, 0.3vh, 4px) solid rgba(255,255,255,0.3);
        }

        .announcement-content i {
            font-size: clamp(2.5rem, 4vw, 3.5rem);
            color: rgba(255,255,255,0.9);
            animation: announcePulse 2s infinite;
            margin: clamp(10px, 1.5vh, 20px) 0;
        }

        .token-line {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 15px;
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 15px;
            animation: fadeInScale 0.5s ease-out;
        }

        .token-line span {
            display: block;
            font-size: 1.2rem;
            color: #666;
            margin-bottom: -5px;
        }

        .service-call {
            font-size: clamp(24px, 3.5vw, 32px);
            font-weight: 600;
            color: rgba(255,255,255,0.95);
            width: 100%;
            text-align: center;
            padding: clamp(10px, 1.5vh, 20px);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .token-call {
            font-size: clamp(60px, 11vw, 110px);
            font-weight: 800;
            color: white;
            line-height: 1;
            width: 100%;
            padding: clamp(15px, 2vh, 25px) 0;
            animation: tokenPulse 2s infinite;
            display: flex;
            justify-content: center;
            align-items: center;
            box-sizing: border-box;
        }

        .counter-call {
            font-size: clamp(32px, 5vw, 48px);
            font-weight: 600;
            color: white;
            padding: clamp(15px, 2vh, 25px) clamp(20px, 3vw, 40px);
            margin-top: clamp(15px, 2vh, 30px);
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            border: clamp(1px, 0.2vh, 3px) solid rgba(255,255,255,0.2);
            border-radius: clamp(12px, 1.5vh, 20px);
            background: rgba(255,255,255,0.05);
            box-sizing: border-box;
        }

        @keyframes glowText {
            0%, 100% { text-shadow: 0 0 20px var(--service-color); }
            50% { text-shadow: 0 0 40px var(--service-color), 0 0 80px var(--service-color); }
        }

        @keyframes tokenPulse {
            0%, 100% { transform: scale(1); filter: brightness(1); }
            50% { transform: scale(1.05); filter: brightness(1.2); }
        }

        @keyframes fadeInScale {
            0% { transform: scale(0.9); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }

        @keyframes announcePulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.15);
            }
        }

        /* Responsive adjustments for mobile */
        @media (max-width: 1200px) {
            .token-announcement {
                width: 60vw;
                padding: 30px;
            }
            
            .announcement-content {
                gap: 20px;
            }
            
            .announcement-content i {
                font-size: 4rem;
            }
            
            .token-call {
                font-size: clamp(4rem, 12vw, 8rem);
                padding: 20px 0;
            }
            
            .counter-call {
                font-size: clamp(2rem, 4vw, 3rem);
                padding: 15px 0;
            }
        }

        @media (max-width: 768px) {
            .token-announcement {
                width: 85vw;
                height: 75vh;
                padding: 40px 50px;
                border-radius: 30px;
            }
            
            .announcement-content {
                flex-direction: column;
                gap: 30px;
            }
            
            .announcement-content i {
                font-size: 5rem;
            }
            
            .announcement-text {
                min-width: auto;
                gap: 20px;
            }
            
            .token-call {
                font-size: 4.5rem;
            }
            
            .counter-call {
                font-size: 2.2rem;
            }
        }

        @media (max-width: 480px) {
            .token-announcement {
                width: 90vw;
                height: 80vh;
                padding: 30px 40px;
                border-radius: 25px;
            }
            
            .token-call {
                font-size: 3.5rem;
            }
            
            .counter-call {
                font-size: 1.8rem;
            }
            
            .announcement-content i {
                font-size: 4rem;
            }
        }

        @keyframes announceSlide {
            0% {
                opacity: 0;
                transform: translate(-50%, -60%) scale(0.7) rotateY(20deg);
                filter: blur(8px);
            }
            50% {
                opacity: 0.8;
                transform: translate(-50%, -50%) scale(1.05) rotateY(0deg);
                filter: blur(2px);
            }
            100% {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1) rotateY(0deg);
                filter: blur(0px);
            }
        }

        @keyframes announcePulse {
            0%, 100% {
                transform: scale(1) rotate(0deg);
                opacity: 1;
            }
            25% {
                transform: scale(1.15) rotate(-3deg);
                opacity: 0.9;
            }
            50% {
                transform: scale(1.2) rotate(0deg);
                opacity: 0.8;
            }
            75% {
                transform: scale(1.15) rotate(3deg);
                opacity: 0.9;
            }
        }
    </style>
</head>

<body>
    <!-- Hospital Header -->
    <div class="token-window-header">
        <div class="header-left">
            <?php if ($hospital_logo): ?>
                <img src="<?php echo '../' . htmlspecialchars($hospital_logo); ?>" alt="Hospital Logo" class="hospital-logo-header">
            <?php else: ?>
                <div class="hospital-logo-header" style="height: 60px; width: 60px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, var(--service-color), var(--service-color-dark)); border-radius: 10px;">
                    <i class="fas fa-hospital fa-2x" style="color: white;"></i>
                </div>
            <?php endif; ?>
            <div class="header-hospital-info">
                <h1 class="hospital-name-header"><?php echo htmlspecialchars($display_hospital_name); ?></h1>
                <div class="token-system-subtitle">
                    <i class="fas fa-tv"></i>
                    <span><?php echo htmlspecialchars(APP_NAME); ?></span>
                </div>
            </div>
        </div>
        
        <div class="header-right">
            <div class="current-date" id="currentDate"></div>
            <div class="current-time" id="currentTime"></div>
        </div>
    </div>

    <div id="status" class="status-indicator loading">Loading...</div>

    <!-- Left side - Current Token Display -->
    <div class="left-side" style="position: relative; z-index: 1;">
        <!-- Current Token Display -->
        <div class="current-token-card">
            <h2 class="service-name-title" style="margin: 0 0 20px 0; font-size: 5rem; font-weight: bold; opacity: 1; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); color: white;"><?php echo $service_name; ?></h2>
            <div style="font-size: 3.5rem; font-weight: 700; margin-bottom: 30px; color: white; text-transform: uppercase; letter-spacing: 0.05em; text-shadow: 2px 2px 4px rgba(0,0,0,0.3);">Now Serving</div>
            <div class="token-number-large" id="currentToken" style="position: relative; z-index: 2;">---</div>
            <div class="counter-name-large" id="currentCounter" style="font-size: clamp(3rem, 5vw, 4.5rem); position: relative; z-index: 2;">Please Wait</div>
        </div>
    </div>

    <!-- Right side - Recently Called Tokens and Stats -->
    <div class="right-side">
        <!-- Recently Called Tokens -->
        <div class="recent-calls-card">
            <div class="recent-calls-header">
                <i class="fas fa-history"></i> Recently Called (Last 6)
            </div>
            <div id="recentCallsRight">
                <div style="text-align: center; color: #6c757d; padding: 20px;">
                    <i class="fas fa-clock fa-2x mb-3"></i>
                    <p>No recent calls</p>
                </div>
            </div>
        </div>

        </div>

    <!-- Full-width bottom scrolling info bar -->
    <div class="info-bar" style="position: fixed; bottom: 0; left: 0; right: 0; width: 100%; background: var(--service-color); color: white; padding: 15px 0; z-index: 99999; box-shadow: 0 -2px 10px rgba(0,0,0,0.2); overflow: hidden;">
        <div class="scroll-text" style="display: inline-block; white-space: nowrap; font-size: 1.2rem; font-weight: 500; padding-left: 100%; animation: scrollText 30s linear infinite;">
            <?php 
            if (!empty($service_scroll_text)) {
                echo htmlspecialchars($service_scroll_text) . " &nbsp;&nbsp;&nbsp;&nbsp; ";
            } else {
                echo "Welcome to MyMediQ Hospital Management System - Your health is our priority - Please wait for your token to be called - For any assistance, please contact the reception desk &nbsp;&nbsp;&nbsp;&nbsp; ";
            }
            ?>
        </div>
    </div>

    <style>
        @keyframes scrollText {
            0% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }
        .info-bar {
            overflow: hidden;
            margin-bottom: 0;
        }
        .scroll-text {
            display: inline-block;
            animation-timing-function: linear;
            animation-iteration-count: infinite;
        }
        /* Add margin to main content to prevent overlap */
        .left-side, .right-side {
            margin-bottom: 60px;
        }
    </style>

    <script>
        // Android TV detection
        const isAndroidTV = navigator.userAgent.toLowerCase().indexOf('android') > -1;
        const POLLING_INTERVAL = isAndroidTV ? 2000 : 6000; // 2 seconds for Android
        const MAX_RETRIES = 3;
        let retryCount = 0;
        let lastUpdateTime = Date.now();
        const memoryCleanupInterval = 300000; // 5 minutes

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

        $(document).ready(function() {
            // Configure AJAX for Android
            $.ajaxSetup({
                cache: false,
                timeout: 3000, // Shorter timeout for Android
                headers: {
                    'Cache-Control': 'no-cache, no-store, must-revalidate',
                    'Pragma': 'no-cache',
                    'Expires': '0'
                }
            });

            var currentQueue = '';
            var lastCalledAt = null; // Track when token was last called for re-announcements
            var speechEnabled = true; // Always enabled now
            var audioActivated = false; // Track if user has interacted with page for audio
            var lastAnnouncedToken = null; // Store last announced token
            const serviceId = <?php echo $service_id; ?>; // Get service ID from PHP
            const servicePrefix = '<?php echo $service_prefix; ?>'; // Get service prefix from PHP

            // Queue language is set from PHP variable
            let queueLanguage = '<?php echo $queue_language; ?>'; // Use PHP variable
            
            // Audio files configuration
            const audioConfig = {
                baseUrl: '../token_sfx/',
                // Language selection (can be switched between 'en' and 'np')
                language: '<?php echo $audio_language; ?>', // Use mapped language code for audio files
                // Sound effects
                effects: {
                    chime: 'chime.wav'
                },
                // Get token audio file path
                getTokenAudioPath: function(tokenNumber, lang = this.language) {
                    return `token_${tokenNumber}_${lang}.mp3`; // Use token number as is for correct file matching
                },
                // Function to change language
                setLanguage: function(lang) {
                    if (['en', 'np'].includes(lang)) {
                        this.language = lang;
                        console.log(`Audio language set to: ${lang}`);
                    }
                },
                // Function to change volume (0.0 to 1.0)
                setVolume: function(level) {
                    this.volume = Math.max(0, Math.min(1, level));
                    console.log(`Audio volume set to: ${this.volume}`);
                },
                // Default volume
                volume: 1.0
            };

            // Function to play audio files in sequence
            async function playAudioSequence(audioFiles) {
                for (const audioFile of audioFiles) {
                    try {
                        const audio = new Audio(audioConfig.baseUrl + audioFile);
                        await new Promise((resolve, reject) => {
                            audio.onended = resolve;
                            audio.onerror = reject;
                            audio.play().catch(reject);
                        });
                        // Small pause between audio files
                        await new Promise(resolve => setTimeout(resolve, 100));
                    } catch (error) {
                        console.error('Error playing audio:', error);
                    }
                }
            }

            // Format token number (remove leading zeros)
            function formatTokenNumber(token) {
                if (!token) return token;
                // Remove leading zeros but keep single zero
                return token.replace(/^0+(\d)/, '$1');
            }

            // Initialize speech synthesis
            function initializeSpeech() {
                if ('speechSynthesis' in window) {
                    // Load available voices
                    speechSynthesis.onvoiceschanged = function() {
                        const voices = speechSynthesis.getVoices();
                        // Prefer English voices
                        speechConfig.voice = voices.find(voice => 
                            voice.lang.includes('en') && !voice.name.includes('Google')
                        ) || voices[0];
                        console.log('Speech initialized with voice:', speechConfig.voice?.name || 'Default');
                    };
                } else {
                    console.warn('Speech synthesis not supported in this browser');
                    speechEnabled = false;
                }
            }

            // Activate audio context on user interaction
            function activateAudio() {
                if (!audioActivated) {
                    console.log('Attempting to activate audio...');
                    
                    // Try to create and activate audio context
                    try {
                        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                        console.log('Audio context state:', audioContext.state);
                        
                        if (audioContext.state === 'suspended') {
                            audioContext.resume().then(() => {
                                console.log('Audio context activated successfully');
                                audioActivated = true;
                                // Remove activation overlay if it exists
                                const overlay = document.getElementById('audioActivationOverlay');
                                if (overlay) {
                                    overlay.style.animation = 'slideOut 0.3s ease-in forwards';
                                    setTimeout(() => overlay.remove(), 300);
                                }
                                // Test audio with a very quiet beep
                                testAudioActivation();
                            }).catch(error => {
                                console.log('Audio context activation failed:', error);
                            });
                        } else if (audioContext.state === 'running') {
                            audioActivated = true;
                            console.log('Audio context already running');
                            testAudioActivation();
                        }
                    } catch (error) {
                        console.log('Audio activation failed:', error);
                    }
                    
                    // Also initialize speech synthesis aggressively
                    if ('speechSynthesis' in window) {
                        try {
                            speechSynthesis.cancel();
                            // Create a silent test utterance to initialize
                            const testUtterance = new SpeechSynthesisUtterance('test');
                            testUtterance.volume = 0;
                            testUtterance.rate = 10; // Very fast
                            speechSynthesis.speak(testUtterance);
                            setTimeout(() => speechSynthesis.cancel(), 10);
                            audioActivated = true;
                            console.log('Speech synthesis activated');
                        } catch (error) {
                            console.log('Speech synthesis activation failed:', error);
                        }
                    }
                }
            }

            // Test if audio activation worked with a quiet sound
            function testAudioActivation() {
                try {
                    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                    const oscillator = audioContext.createOscillator();
                    const gainNode = audioContext.createGain();
                    
                    oscillator.connect(gainNode);
                    gainNode.connect(audioContext.destination);
                    
                    oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
                    oscillator.type = 'sine';
                    
                    gainNode.gain.setValueAtTime(0, audioContext.currentTime);
                    gainNode.gain.linearRampToValueAtTime(0.05, audioContext.currentTime + 0.01); // Very quiet
                    gainNode.gain.exponentialRampToValueAtTime(0.001, audioContext.currentTime + 0.1);
                    
                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.1);
                    
                    console.log('Audio activation test completed');
                } catch (error) {
                    console.log('Audio test failed:', error);
                }
            }

            // Create audio activation overlay for fresh page loads
            function createAudioActivationOverlay() {
                const overlay = document.createElement('div');
                overlay.id = 'audioActivationOverlay';
                overlay.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: var(--service-color);
                    color: white;
                    padding: 20px 25px;
                    border-radius: 12px;
                    z-index: 99999;
                    font-family: 'Inter', sans-serif;
                    cursor: pointer;
                    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
                    animation: slideIn 0.5s ease-out;
                    max-width: 300px;
                    font-size: 14px;
                `;
                overlay.innerHTML = `
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-volume-up" style="font-size: 1.5rem;"></i>
                        <div>
                            <div style="font-weight: 600; margin-bottom: 4px;">Audio Ready</div>
                            <div style="opacity: 0.9; font-size: 12px;">Click to enable announcements</div>
                        </div>
                        <i class="fas fa-times" style="margin-left: 10px; opacity: 0.7; cursor: pointer;" onclick="this.parentElement.parentElement.remove()"></i>
                    </div>
                `;
                
                // Add animation styles
                const style = document.createElement('style');
                style.textContent = `
                    @keyframes slideIn {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                `;
                document.head.appendChild(style);
                
                overlay.addEventListener('click', () => {
                    activateAudio();
                    overlay.remove();
                });
                
                document.body.appendChild(overlay);
                
                // Auto-remove after 15 seconds
                setTimeout(() => {
                    if (overlay.parentNode) {
                        overlay.remove();
                    }
                }, 15000);
            }

            // Check if audio activation is needed (for fresh page loads)
            function checkAudioActivation() {
                // Try to activate audio immediately - navigation counts as user interaction
                try {
                    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                    if (audioContext.state === 'running') {
                        audioActivated = true;
                        console.log('Audio context already running');
                        return;
                    } else if (audioContext.state === 'suspended') {
                        // Try to resume immediately since page navigation is user interaction
                        audioContext.resume().then(() => {
                            audioActivated = true;
                            console.log('Audio activated on page load');
                        }).catch(error => {
                            console.log('Auto-activation failed:', error);
                        });
                    }
                } catch (error) {
                    console.log('Audio context check failed:', error);
                }

                // Also try to initialize speech synthesis immediately
                if ('speechSynthesis' in window) {
                    try {
                        // Test if speech synthesis works immediately
                        const testUtterance = new SpeechSynthesisUtterance('');
                        testUtterance.volume = 0; // Silent test
                        speechSynthesis.speak(testUtterance);
                        speechSynthesis.cancel(); // Cancel immediately
                        audioActivated = true;
                        console.log('Speech synthesis activated on page load');
                    } catch (error) {
                        console.log('Speech synthesis auto-activation failed:', error);
                    }
                }

                // Add multiple interaction listeners as backup
                const activateOnInteraction = () => {
                    activateAudio();
                    // Remove listeners after first activation
                    document.removeEventListener('click', activateOnInteraction);
                    document.removeEventListener('keydown', activateOnInteraction);
                    document.removeEventListener('touchstart', activateOnInteraction);
                    document.removeEventListener('mousemove', activateOnInteraction);
                    document.removeEventListener('scroll', activateOnInteraction);
                    document.removeEventListener('mousedown', activateOnInteraction);
                    document.removeEventListener('touchend', activateOnInteraction);
                };

                document.addEventListener('click', activateOnInteraction);
                document.addEventListener('keydown', activateOnInteraction);
                document.addEventListener('touchstart', activateOnInteraction);
                document.addEventListener('mousemove', activateOnInteraction);
                document.addEventListener('scroll', activateOnInteraction);
                document.addEventListener('mousedown', activateOnInteraction);
                document.addEventListener('touchend', activateOnInteraction);
                
                // Also listen for window focus and page visibility changes
                window.addEventListener('focus', activateOnInteraction);
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden && !audioActivated) {
                        activateOnInteraction();
                    }
                });
                
                // Show notification only if audio is still not activated after 5 seconds
                setTimeout(() => {
                    if (!audioActivated) {
                        console.log('Audio still not activated, showing notification');
                        createAudioActivationOverlay();
                    }
                }, 5000);
            }

            // Play notification bell sound
            function playBellSound() {
                console.log('Playing bell sound...');
                
                try {
                    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                    
                    // Create three oscillators for a more attention-grabbing sound
                    const createTone = (frequency, startTime, duration, type = 'sine') => {
                        const oscillator = audioContext.createOscillator();
                        const gainNode = audioContext.createGain();
                        
                        oscillator.connect(gainNode);
                        gainNode.connect(audioContext.destination);
                        
                        oscillator.type = type;
                        oscillator.frequency.setValueAtTime(frequency, startTime);
                        
                        gainNode.gain.setValueAtTime(0, startTime);
                        gainNode.gain.linearRampToValueAtTime(0.5, startTime + 0.1);
                        gainNode.gain.exponentialRampToValueAtTime(0.01, startTime + duration);
                        
                        oscillator.start(startTime);
                        oscillator.stop(startTime + duration);
                        
                        console.log(`Playing tone: ${frequency}Hz at ${startTime}s`);
                    };
                    
                    const now = audioContext.currentTime;
                    
                    // Play a sequence of tones
                    createTone(1000, now, 0.2, 'square');      // High pitch alert
                    createTone(800, now + 0.2, 0.2, 'square'); // Medium pitch
                    createTone(600, now + 0.4, 0.3, 'sine');   // Low pitch ending
                    
                    console.log('Bell sound sequence started');
                } catch (error) {
                    console.error('Bell sound failed:', error);
                    
                    // Fallback to a simple beep using the Audio API
                    try {
                        const beep = new Audio("data:audio/wav;base64,//uQRAAAAWMSLwUIYAAsYkXgoQwAEaYLWfkWgAI0wWs/ItAAAGDgYtAgAyN+QWaAAihwMWm4G8QQRDiMcCBcH3Cc+CDv/7xA4Tvh9Rz/y8QADBwMWgQAZG/ILNAARQ4GLTcDeIIIhxGOBAuD7hOfBB3/94gcJ3w+o5/5eIAIAAAVwWgQAVQ2ORaIQwEMAJiDg95G4nQL7mQVWI6GwRcfsZAcsKkJvxgxEjzFUgfHoSQ9Qq7KNwqHwuB13MA4a1q/DmBrHgPcmjiGoh//EwC5nGPEmS4RcfkVKOhJf+WOgoxJclFz3kgn//dBA+ya1GhurNn8zb//9NNutNuhz31f////9vt///z+IdAEAAAK4LQIAKobHItEIYCGAExBwe8jcToF9zIKrEdDYIuP2MgOWFSE34wYiR5iqQPj0JIeoVdlG4VD4XA67mAcNa1fhzA1jwHuTRxDUQ//iYBczjHiTJcIuPyKlHQkv/LHQUYkuSi57yQT//uggfZNajQ3Vmz+Zt//+mm3Wm3Q576v////+32///5/EOgAAADVghQAAAAA//uQZAUAB1WI0PZugAAAAAoQwAAAEk3nRd2qAAAAACiDgAAAAAAABCqEEQRLCgwpBGMlJkIz8jKhGvj4k6jzRnqasNKIeoh5gI7BJaC1A1AoNBjJgbyApVS4IDlZgDU5WUAxEKDNmmALHzZp0Fkz1FMTmGFl1FMEyodIavcCAUHDWrKAIA4aa2oCgILEBupZgHvAhEBcZ6joQBxS76AgccrFlczBvKLC0QI2cBoCFvfTDAo7eoOQInqDPBtvrDEZBNYN5xwNwxQRfw8ZQ5wQVLvO8OYU+mHvFLlDh05Mdg7BT6YrRPpCBznMB2r//xKJjyyOh+cImr2/4doscwD6neZjuZR4AgAABYAAAABy1xcdQtxYBYYZdifkUDgzzXaXn98Z0oi9ILU5mBjFANmRwlVJ3/6jYDAmxaiDG3/6xjQQCCKkRb/6kg/wW+kSJ5//rLobkLSiKmqP/0ikJuDaSaSf/6JiLYLEYnW/+kXg1WRVJL/9EmQ1YZIsv/6Qzwy5qk7/+tEU0nkls3/zIUMPKNX/6yZLf+kFgAfgGyLFAUwY//uQZAUABcd5UiNPVXAAAApAAAAAE0VZQKw9ISAAACgAAAAAVQIygIElVrFkBS+Jhi+EAuu+lKAkYUEIsmEAEoMeDmCETMvfSHTGkF5RWH7kz/ESHWPAq/kcCRhqBtMdokPdM7vil7RG98A2sc7zO6ZvTdM7pmOUAZTnJW+NXxqmd41dqJ6mLTXxrPpnV8avaIf5SvL7pndPvPpndJR9Kuu8fePvuiuhorgWjp7Mf/PRjxcFCPDkW31srioCExivv9lcwKEaHsf/7ow2Fl1T/9RkXgEhYElAoCLFtMArxwivDJJ+bR1HTKJdlEoTELCIqgEwVGSQ+hIm0NbK8WXcTEI0UPoa2NbG4y2K00JEWbZavJXkYaqo9CRHS55FcZTjKEk3NKoCYUnSQ0rWxrZbFKbKIhOKPZe1cJKzZSaQrIyULHDZmV5K4xySsDRKWOruanGtjLJXFEmwaIbDLX0hIPBUQPVFVkQkDoUNfSoDgQGKPekoxeGzA4DUvnn4bxzcZrtJyipKfPNy5w+9lnXwgqsiyHNeSVpemw4bWb9psYeq//uQZBoABQt4yMVxYAIAAAkQoAAAHvYpL5m6AAgAACXDAAAAD59jblTirQe9upFsmZbpMudy7Lz1X1DYsxOOSWpfPqNX2WqktK0DMvuGwlbNj44TleLPQ+Gsfb+GOWOKJoIrWb3cIMeeON6lz2umTqMXV8Mj30yWPpjoSa9ujK8SyeJP5y5mOW1D6hvLepeveEAEDo0mgCRClOEgANv3B9a6fikgUSu/DmAMATrGx7nng5p5iimPNZsfQLYB2sDLIkzRKZOHGAaUyDcpFBSLG9MCQALgAIgQs2YunOszLSAyQYPVC2YdGGeHD2dTdJk1pAHGAWDjnkcLKFymS3RQZTInzySoBwMG0QueC3gMsCEYxUqlrcxK6k1LQQcsmyYeQPdC2YfuGPASCBkcVMQQqpVJshui1tkXQJQV0OXGAZMXSOEEBRirXbVRQW7ugq7IM7rPWSZyDlM3IuNEkxzCOJ0ny2ThNkyRai1b6ev//3dzNGzNb//4uAvHT5sURcZCFcuKLhOFs8mLAAEAt4UWAAIABAAAAAB4qbHo0tIjVkUU//uQZAwABfSFz3ZqQAAAAAngwAAAE1HjMp2qAAAAACZDgAAAD5UkTE1UgZEUExqYynN1qZvqIOREEFmBcJQkwdxiFtw0qEOkGYfRDifBui9MQg4QAHAqWtAWHoCxu1Yf4VfWLPIM2mHDFsbQEVGwyqQoQcwnfHeIkNt9YnkiaS1oizycqJrx4KOQjahZxWbcZgztj2c49nKmkId44S71j0c8eV9yDK6uPRzx5X18eDvjvQ6yKo9ZSS6l//8elePK/Lf//IInrOF/FvDoADYAGBMGb7FtErm5MXMlmPAJQVgWta7Zx2go+8xJ0UiCb8LHHdftWyLJE0QIAIsI+UbXu67dZMjmgDGCGl1H+vpF4NSDckSIkk7Vd+sxEhBQMRU8j/12UIRhzSaUdQ+rQU5kGeFxm+hb1oh6pWWmv3uvmReDl0UnvtapVaIzo1jZbf/pD6ElLqSX+rUmOQNpJFa/r+sa4e/pBlAABoAAAAA3CUgShLdGIxsY7AUABPRrgCABdDuQ5GC7DqPQCgbbJUAoRSUj+NIEig0YfyWUho1VBBBA//uQZB4ABZx5zfMakeAAAAmwAAAAF5F3P0w9GtAAACfAAAAAwLhMDmAYWMgVEG1U0FIGCBgXBXAtfMH10000EEEEEECUBYln03TTTdNBDZopopYvrTTdNa325mImNg3TTPV9q3pmY0xoO6bv3r00y+IDGid/9aaaZTGMuj9mpu9Mpio1dXrr5HERTZSmqU36A3CumzN/9Robv/Xx4v9ijkSRSNLQhAWumap82WRSBUqXStV/YcS+XVLnSS+WLDroqArFkMEsAS+eWmrUzrO0oEmE40RlMZ5+ODIkAyKAGUwZ3mVKmcamcJnMW26MRPgUw6j+LkhyHGVGYjSUUKNpuJUQoOIAyDvEyG8S5yfK6dhZc0Tx1KI/gviKL6qvvFs1+bWtaz58uUNnryq6kt5RzOCkPWlVqVX2a/EEBUdU1KrXLf40GoiiFXK///qpoiDXrOgqDR38JB0bw7SoL+ZB9o1RCkQjQ2CBYZKd/+VJxZRRZlqSkKiws0WFxUyCwsKiMy7hUVFhIaCrNQsKkTIsLivwKKigsj8XYlwt/WKi2N4d//uQRCSAAjURNIHpMZBGYiaQPSYyAAABLAAAAAAAACWAAAAApUF/Mg+0aohSIRobBAsMlO//Kk4soosy1JSFRYWaLC4qZBYWFRGZdwqKiwkNBVmoWFSJkWFxX4FFRQWR+LsS4W/rFRb/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////VEFHAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAU291bmRib3kuZGUAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAMjAwNGh0dHA6Ly93d3cuc291bmRib3kuZGUAAAAAAAAAACU=");
                        beep.volume = 1.0;
                        beep.play().catch(e => console.error('Fallback beep failed:', e));
                    } catch (e) {
                        console.error('All audio playback attempts failed');
                    }
                }
            }

            // Announce token and counter - With token number audio
            async function announceToken(tokenNumber, counterName, calledAt = null) {
                try {
                    // Play chime sound first
                    const chime = new Audio(audioConfig.baseUrl + audioConfig.effects.chime);
                    chime.volume = audioConfig.volume;
                    await chime.play().catch(e => console.error('Chime play failed:', e));

                    // Small delay after chime
                    await new Promise(resolve => setTimeout(resolve, 500));

                    // Get the token audio file path
                    const tokenAudioFile = audioConfig.getTokenAudioPath(tokenNumber);
                    
                    // Play token number audio
                    const tokenAudio = new Audio(audioConfig.baseUrl + tokenAudioFile);
                    tokenAudio.volume = audioConfig.volume;
                    await tokenAudio.play().catch(e => console.error('Token audio play failed:', e));

                    // Show visual announcement immediately after starting audio
                    showTokenAnnouncement(tokenNumber, counterName);
                } catch (error) {
                    console.error('Announcement error:', error);
                    // Still try to show visual feedback even if audio fails
                    showTokenAnnouncement(tokenNumber, counterName);
                }
            }

            // Show visual token announcement
            function showTokenAnnouncement(tokenNumber, counterName) {
                // Get the service name from the page
                const serviceName = document.querySelector('.service-name-title')?.textContent || '';

                // Remove any existing announcements first
                const existingAnnouncements = document.querySelectorAll('.token-announcement');
                existingAnnouncements.forEach(announcement => {
                    if (announcement.parentNode) {
                        announcement.parentNode.removeChild(announcement);
                    }
                });

                // Create announcement popup
                const announcement = document.createElement('div');
                announcement.className = 'token-announcement';
                announcement.innerHTML = `
                    <div class="announcement-content">
                        <i class="fas fa-bullhorn"></i>
                        <div class="service-call">${serviceName}</div>
                        <div class="token-call">${tokenNumber}</div>
                        <div class="counter-call">${counterName}</div>
                    </div>
                `;
                
                document.body.appendChild(announcement);
                
                // Add click to dismiss functionality
                announcement.addEventListener('click', function() {
                    if (announcement.parentNode) {
                        announcement.style.animation = 'announceSlide 0.3s reverse';
                        setTimeout(() => {
                            if (announcement.parentNode) {
                                announcement.parentNode.removeChild(announcement);
                            }
                        }, 300);
                    }
                });
                
                // Optimized animation handling for Android
                const removeDelay = isAndroidTV ? 6000 : 8000; // Shorter time for Android
                setTimeout(() => {
                    if (announcement.parentNode) {
                        announcement.style.animation = 'announceSlide 0.3s reverse';
                        requestAnimationFrame(() => {
                            setTimeout(() => {
                                if (announcement.parentNode) {
                                    announcement.parentNode.removeChild(announcement);
                                }
                            }, 300);
                        });
                    }
                }, removeDelay);
            }

            // Initialize speech system
            initializeSpeech();
            
            // Create audio activation overlay for TV display
            function createTVAudioActivation() {
                // Create a full-screen overlay that requires user interaction
                const overlay = document.createElement('div');
                overlay.style.cssText = `
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0,0,0,0.8);
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    z-index: 99999;
                    cursor: pointer;
                `;
                
                // Add message
                const message = document.createElement('div');
                message.style.cssText = `
                    background: var(--service-color);
                    color: white;
                    padding: 40px;
                    border-radius: 20px;
                    text-align: center;
                    font-size: 24px;
                    max-width: 80%;
                `;
                message.innerHTML = `
                    <i class="fas fa-volume-up" style="font-size: 48px; margin-bottom: 20px;"></i>
                    <p>Touch anywhere on the screen to enable audio announcements</p>
                `;
                
                overlay.appendChild(message);
                document.body.appendChild(overlay);
                
                // Handle click/touch
                overlay.addEventListener('click', function() {
                    // Try to activate audio
                    try {
                        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                        audioContext.resume();
                        
                        const silentAudio = new Audio("data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA");
                        silentAudio.play().catch(console.error);
                        
                        audioActivated = true;
                        console.log('Audio activated by user interaction');
                        
                        // Store activation state
                        if (window.localStorage) {
                            localStorage.setItem('audioActivated', 'true');
                            localStorage.setItem('audioActivationTime', Date.now());
                        }
                    } catch (error) {
                        console.error('Audio activation failed:', error);
                    }
                    
                    // Remove overlay with animation
                    overlay.style.transition = 'opacity 0.3s';
                    overlay.style.opacity = '0';
                    setTimeout(() => overlay.remove(), 300);
                });
            }

            // Check if we need to show the audio activation overlay
            if (!audioActivated) {
                // Check if we have a stored activation that's less than 24 hours old
                const lastActivation = localStorage.getItem('audioActivationTime');
                const now = Date.now();
                if (!lastActivation || (now - parseInt(lastActivation)) > 24 * 60 * 60 * 1000) {
                    // Show activation overlay if no recent activation
                    createTVAudioActivation();
                } else {
                    // Restore activation state
                    audioActivated = true;
                }
            }

            function updateStatus(status, message) {
                const statusEl = document.getElementById('status');
                statusEl.className = `status-indicator ${status}`;
                statusEl.textContent = message;
            }

            function updateRecentCalls(recentCalls) {
                const containerRight = document.getElementById('recentCallsRight');
                
                if (recentCalls.length === 0) {
                    containerRight.innerHTML = `
                        <div style="text-align: center; color: #6c757d; padding: 20px;">
                            <i class="fas fa-clock fa-2x mb-3"></i>
                            <p>No recent calls</p>
                        </div>
                    `;
                } else {
                    const callsHtml = `
                        <div class="recent-calls-list">
                            ${recentCalls.slice(0, 6).map(call => {
                                // Remove leading zeros but keep single zero
                                const tokenNumber = call.token_number.replace(/^0+(\d)/, '$1');
                                // Display token number without prefix
                                return `
                                    <div class="recent-call-row">
                                        <div class="recent-token">${tokenNumber}</div>
                                        <div class="recent-arrow"><i class="fas fa-arrow-right"></i></div>
                                        <div class="recent-counter">${call.counter_name}</div>
                                    </div>
                                `;
                            }).join('')}
                        </div>
                    `;
                    
                    containerRight.innerHTML = callsHtml;
                }
            }

            // Function to update display data
            function updateDisplayData() {
                // Memory cleanup for Android
                if (Date.now() - lastUpdateTime > memoryCleanupInterval) {
                    window.announcedTokens = [];
                    if (window.gc) window.gc();
                    lastUpdateTime = Date.now();
                }
                
                $.ajax({
                    url: 'ajax-tokens.php?service_id=' + serviceId + '&t=' + Date.now(),
                    method: "GET",
                    dataType: "json",
                    timeout: 5000,
                    cache: false,
                    headers: {
                        'Cache-Control': 'no-cache, no-store, must-revalidate',
                        'Pragma': 'no-cache',
                        'Expires': '0'
                    },
                    success: function(resp) {
                        pollFailCount = 0; // Reset fail counter on success
                        if (resp.success) {
                            // Update recent calls
                            if (resp.recent_calls) {
                                updateRecentCalls(resp.recent_calls);
                            }
                            
                            // Update statistics
                            if (resp.statistics) {
                                $('#totalServed').text(resp.statistics.total_served || 0);
                                $('#avgWaitTime').text(resp.statistics.avg_wait_time || 0);
                                $('#activeTokens').text(resp.statistics.active_tokens || 0);
                            }

                            // Update current serving token(s) - Handle multiple simultaneous calls
                            if (resp.serving && resp.serving.length > 0) {
                                // Process all serving tokens for announcements
                                resp.serving.forEach((servingToken, index) => {
                                    // Remove leading zeros but keep single zero
                                    const tokenNumber = servingToken.token_number.replace(/^0+(\d)/, '$1');
                                    // Display token number without prefix
                                    const displayToken = tokenNumber;
                                    const counterName = servingToken.counter_name || ('Counter ' + servingToken.counter_id);
                                    const calledAt = servingToken.called_at;

                                    // Check if this specific token needs announcement
                                    const announceKey = `${displayToken}-${counterName}-${calledAt}`;
                                    
                                    // Initialize or clean up tracking array
                                    if (!window.announcedTokens) {
                                        window.announcedTokens = [];
                                    }
                                    
                                    // Clean up old announcements (older than 5 minutes)
                                    window.announcedTokens = window.announcedTokens.filter(announced => 
                                        (Date.now() - announced.timestamp) < 5 * 60 * 1000
                                    );
                                    
                                    const alreadyAnnounced = window.announcedTokens.some(announced => 
                                        announced.key === announceKey && 
                                        (Date.now() - announced.timestamp) < 5 * 60 * 1000 // Prevent re-announcement within 5 minutes
                                    );
                                    
                                    if (!alreadyAnnounced) {
                                        // New token or re-announcement detected
                                        console.log(`New token call detected: ${displayToken} at ${counterName}`);
                                        console.log(`Audio config: Language=${audioConfig.language}, Base URL=${audioConfig.baseUrl}`);
                                        console.log(`Expected audio file: ${audioConfig.getTokenAudioPath(displayToken)}`);
                                        window.tokenCallInProgress = true; // Set flag for token call

                                        // Pre-load the audio file to check if it exists
                                        const audioPath = audioConfig.baseUrl + audioConfig.getTokenAudioPath(displayToken);
                                        const audio = new Audio(audioPath);
                                        
                                        audio.addEventListener('canplaythrough', () => {
                                            console.log(`Audio file loaded successfully: ${audioPath}`);
                                            // Add delay based on index to avoid overlapping announcements
                                            const announcementDelay = 500 + (index * 8000); // 8 seconds between announcements
                                            
                                            setTimeout(() => {
                                                announceToken(displayToken, counterName, calledAt);
                                            }, announcementDelay);
                                        });

                                        audio.addEventListener('error', (e) => {
                                            console.error(`Error loading audio file: ${audioPath}`, e);
                                            // Still show visual announcement even if audio fails
                                            const announcementDelay = 500 + (index * 8000);
                                            setTimeout(() => {
                                                showTokenAnnouncement(displayToken, counterName);
                                            }, announcementDelay);
                                        });
                                        
                                        // Track this announcement
                                        window.announcedTokens.push({
                                            key: announceKey,
                                            timestamp: Date.now()
                                        });
                                        
                                        // Clean up old announcements (older than 30 minutes)
                                        window.announcedTokens = window.announcedTokens.filter(announced => 
                                            Date.now() - announced.timestamp < 30 * 60 * 1000
                                        );
                                    }
                                });

                                // Display the most recently called token as the primary display
                                const latestToken = resp.serving[0];
                                // Remove leading zeros but keep single zero
                                const newQueue = latestToken.token_number.replace(/^0+(\d)/, '$1');
                                // Display token number without prefix
                                const displayToken = newQueue;
                                const newCounter = latestToken.counter_name || ('Counter ' + latestToken.counter_id);
                                const newCalledAt = latestToken.called_at;

                                // Update current display with the latest token
                                const currentTokenEl = $('#currentToken');
                                const currentCounterEl = $('#currentCounter');
                                
                                // Debug log for token updates
                                console.log('Updating display - Current:', currentTokenEl.text(), 'New:', displayToken);
                                
                                // Only update if changed to prevent unnecessary DOM updates
                                if (currentTokenEl.text() !== displayToken) {
                                    console.log('Token number changed, updating display');
                                    currentTokenEl.text(displayToken);
                                }
                                if (currentCounterEl.text() !== newCounter) {
                                    console.log('Counter changed, updating display');
                                    currentCounterEl.text(newCounter);
                                }
                                
                                currentQueue = newQueue;
                                lastCalledAt = newCalledAt;
                                
                                // Show multiple serving tokens in status if more than one
                                if (resp.serving.length > 1) {
                                    updateStatus('connected', `Live - ${resp.serving.length} tokens serving - ` + new Date().toLocaleTimeString());
                                } else {
                                    updateStatus('connected', 'Live - ' + new Date().toLocaleTimeString());
                                }
                            } else {
                                // No tokens being served
                                $('#currentToken').text('---');
                                $('#currentCounter').text('Please Wait');
                                
                                currentQueue = '---';
                                lastCalledAt = null;
                                updateStatus('connected', 'No serving - ' + new Date().toLocaleTimeString());
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('AJAX Error:', error);
                        pollFailCount++;
                        
                        if (pollFailCount >= MAX_POLL_FAILS) {
                            updateStatus('error', 'Connection Lost - Reconnecting...');
                            // Force page reload after multiple failures
                            setTimeout(() => location.reload(), 5000);
                        } else {
                            updateStatus('error', 'Connection Error - Retrying...');
                        }
                    }
                });
            }
            
            // Set up periodic polling (every 2 seconds)
            setInterval(updateDisplayData, 6000);
            
            // Initial load
            updateDisplayData();
            updateStatus('loading', 'Loading...');
        });
    </script>
</body>
</html>
