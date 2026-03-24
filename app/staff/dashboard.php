<?php
/**
 * Staff Portal - Dashboard
 * Placeholder - To be implemented
 */
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Require staff role
requireStaff();

$hospitalDisplayName = getSetting('hospital_display_name', 'Hospital');
$primaryColor = getSetting('primary_color', '#0f477c');
$userRole = getUserRole();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - <?= htmlspecialchars($hospitalDisplayName) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #f8fafc; 
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .placeholder {
            text-align: center;
            padding: 40px;
        }
        .placeholder i {
            font-size: 80px;
            color: <?= $primaryColor ?>;
            margin-bottom: 20px;
        }
        .placeholder h1 {
            font-size: 24px;
            color: #1a1a2e;
            margin-bottom: 10px;
        }
        .placeholder p {
            color: #64748b;
            margin-bottom: 5px;
        }
        .placeholder .role {
            color: <?= $primaryColor ?>;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .placeholder a {
            color: <?= $primaryColor ?>;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="placeholder">
        <i class="bi bi-people"></i>
        <h1>Staff Portal</h1>
        <p>Coming Soon</p>
        <p class="role">Role: <?= ucfirst(htmlspecialchars($userRole)) ?></p>
        <a href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </div>
</body>
</html>
