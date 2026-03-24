<?php
/**
 * Portal Selection Page
 * For users who are both staff and patients
 */
session_start();
require_once '../config/database.php';
require_once '../includes/settings_helper.php';

// Check if user has dual access stored in session
if (!isset($_SESSION['dual_role_user'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user = $_SESSION['dual_role_user'];
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$primaryColor = getSetting('primary_color', '#0f477c');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Portal - <?= htmlspecialchars($hospitalDisplayName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, <?= $primaryColor ?> 0%, #1a3a5c 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            width: 100%;
        }
        
        .header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }
        
        .header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .portals {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }
        
        .portal-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .portal-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
        }
        
        .portal-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, <?= $primaryColor ?> 0%, #1a3a5c 100%);
            border-radius: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 3rem;
            color: white;
        }
        
        .portal-card h2 {
            font-size: 1.8rem;
            color: #1a1a1a;
            margin-bottom: 15px;
        }
        
        .portal-card p {
            color: #666;
            font-size: 1rem;
            margin-bottom: 25px;
            line-height: 1.6;
        }
        
        .portal-badge {
            display: inline-block;
            background: <?= $primaryColor ?>15;
            color: <?= $primaryColor ?>;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .user-info {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 20px;
            color: white;
            margin-bottom: 40px;
            text-align: center;
        }
        
        .user-info strong {
            display: block;
            font-size: 1.2rem;
            margin-bottom: 5px;
        }
        
        .logout-link {
            text-align: center;
            margin-top: 30px;
        }
        
        .logout-link a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s;
        }
        
        .logout-link a:hover {
            opacity: 1;
        }
        
        @media (max-width: 768px) {
            .portals {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Welcome, <?= htmlspecialchars($user['full_name'] ?? $user['username']) ?>!</h1>
            <p>You have access to multiple portals. Please select where you'd like to go:</p>
        </div>
        
        <div class="user-info">
            <strong><?= htmlspecialchars($user['email']) ?></strong>
            <small>Multiple Access Granted</small>
        </div>
        
        <div class="portals">
            <!-- Staff Portal -->
            <a href="select-portal-action.php?portal=staff" class="portal-card">
                <div class="portal-icon">
                    <i class="bi bi-person-badge"></i>
                </div>
                <h2>Staff Portal</h2>
                <p>Access administrative functions, manage hospital operations, and view staff dashboard</p>
                <span class="portal-badge">
                    <i class="bi bi-shield-check"></i> Staff Access
                </span>
            </a>
            
            <!-- Patient Portal -->
            <a href="select-portal-action.php?portal=patient" class="portal-card">
                <div class="portal-icon">
                    <i class="bi bi-heart-pulse"></i>
                </div>
                <h2>Patient Portal</h2>
                <p>Book appointments, view medical records, manage your health information</p>
                <span class="portal-badge">
                    <i class="bi bi-person-heart"></i> Patient Access
                </span>
            </a>
        </div>
        
        <div class="logout-link">
            <a href="../auth/logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>
</body>
</html>
