<?php
/**
 * App Portal Selection Page
 * For users who have multiple roles (patient, doctor, staff)
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once '../../config/database.php';
require_once '../../includes/settings_helper.php';

// Check if user has dual access stored in session
if (!isset($_SESSION['dual_role_user'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['dual_role_user'];
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$primaryColor = getSetting('primary_color', '#0f477c');

// Determine available portals
$portals = [];

// Check for patient access
if (!empty($user['patient_db_id'])) {
    $portals[] = [
        'type' => 'patient',
        'title' => 'Patient Portal',
        'description' => 'Book appointments, view medical records, manage your health information',
        'icon' => 'bi-heart-pulse',
        'badge' => 'Patient Access',
        'url' => 'select-portal-action.php?portal=patient'
    ];
}

// Check for doctor access (if doctor record exists)
// You can add doctor check here if needed
// if ($user['is_doctor']) { ... }

// Check for staff access (non-patient role)
if (!empty($user['role_name']) && $user['role_name'] !== 'patient') {
    $portals[] = [
        'type' => 'staff',
        'title' => 'Staff Portal',
        'description' => 'Access staff dashboard, manage tasks, and hospital operations',
        'icon' => 'bi-person-badge',
        'badge' => 'Staff Access',
        'url' => 'select-portal-action.php?portal=staff'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="<?= htmlspecialchars($primaryColor) ?>">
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
            padding: 16px;
        }
        
        .container {
            max-width: 500px;
            width: 100%;
        }
        
        .header {
            text-align: center;
            color: white;
            margin-bottom: 24px;
        }
        
        .header h1 {
            font-size: 1.3rem;
            margin-bottom: 8px;
            font-weight: 700;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 0.9rem;
        }
        
        .portals {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .portal-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.3s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .portal-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        }
        
        .portal-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, <?= $primaryColor ?> 0%, #1a3a5c 100%);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            flex-shrink: 0;
        }
        
        .portal-content {
            flex: 1;
        }
        
        .portal-card h2 {
            font-size: 1.1rem;
            color: #1a1a1a;
            margin-bottom: 4px;
            font-weight: 700;
        }
        
        .portal-card p {
            color: #666;
            font-size: 0.8rem;
            margin: 0;
            line-height: 1.4;
        }
        
        .portal-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: <?= $primaryColor ?>15;
            color: <?= $primaryColor ?>;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 6px;
        }
        
        .portal-badge i {
            font-size: 0.75rem;
        }
        
        .user-info {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 12px 16px;
            color: white;
            margin-bottom: 24px;
            text-align: center;
        }
        
        .user-info strong {
            display: block;
            font-size: 1rem;
            margin-bottom: 2px;
        }
        
        .user-info small {
            opacity: 0.9;
            font-size: 0.8rem;
        }
        
        .logout-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .logout-link a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .logout-link a:hover {
            opacity: 1;
        }
        
        @media (max-width: 768px) {
            .header h1 {
                font-size: 1.2rem;
            }
            
            .portal-card {
                padding: 16px;
            }
            
            .portal-icon {
                width: 48px;
                height: 48px;
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Welcome, <?= htmlspecialchars($user['full_name'] ?? $user['patient_name'] ?? $user['username']) ?>!</h1>
            <p>You have multiple access. Select your portal:</p>
        </div>
        
        <div class="user-info">
            <strong><?= htmlspecialchars($user['email'] ?? $user['phone']) ?></strong>
            <small>Multiple Access Granted</small>
        </div>
        
        <div class="portals">
            <?php foreach ($portals as $portal): ?>
                <a href="<?= $portal['url'] ?>" class="portal-card">
                    <div class="portal-icon">
                        <i class="<?= $portal['icon'] ?>"></i>
                    </div>
                    <div class="portal-content">
                        <h2><?= $portal['title'] ?></h2>
                        <p><?= $portal['description'] ?></p>
                        <span class="portal-badge">
                            <i class="bi bi-shield-check"></i> <?= $portal['badge'] ?>
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        
        <div class="logout-link">
            <a href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>
</body>
</html>
