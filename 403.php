<?php
// Set proper HTTP status code
http_response_code(403);
header('HTTP/1.1 403 Forbidden');

// Start session and load basic config
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/config.php';

// Get user info if available
$user_name = $_SESSION['full_name'] ?? 'User';
$requested_url = $_SERVER['HTTP_REFERER'] ?? url('admin/dashboard.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied - <?php echo APP_NAME ?? 'MediQ HMIS'; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .error-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            text-align: center;
        }
        .error-icon {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            font-size: 3rem;
        }
        .error-title {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        .error-text {
            color: #7f8c8d;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        .btn-home {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            color: white;
            text-decoration: none;
            transition: transform 0.3s ease;
        }
        .btn-home:hover {
            transform: translateY(-2px);
            color: white;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        .user-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 2rem;
            font-size: 0.9rem;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="error-container">
                    <div class="error-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    
                    <h1 class="error-title">Access Denied</h1>
                    
                    <div class="error-text">
                        <p><strong>You don't have permission to access this page.</strong></p>
                        <p>This area requires specific permissions that haven't been assigned to your account.</p>
                        <?php if (isset($_SERVER['HTTP_REFERER'])): ?>
                        <p><small class="text-muted">Requested: <?php echo htmlspecialchars(basename($_SERVER['HTTP_REFERER'])); ?></small></p>
                        <?php endif; ?>
                    </div>

                    <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="user-info">
                        <i class="fas fa-user-circle me-2"></i>
                        Logged in as: <strong><?php echo htmlspecialchars($user_name); ?></strong>
                        <br>
                        <small>If you believe this is an error, please contact your system administrator.</small>
                    </div>
                    <?php else: ?>
                    <div class="user-info">
                        <i class="fas fa-exclamation-triangle me-2 text-warning"></i>
                        <strong>Not logged in</strong>
                        <br>
                        <small>Please log in to access this area.</small>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex gap-3 justify-content-center flex-wrap">
                        <a href="<?php echo url('index.php'); ?>" class="btn-home">
                            <i class="fas fa-home me-2"></i>Go to Dashboard
                        </a>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="javascript:history.back()" class="btn btn-outline-secondary" style="border-radius: 50px; padding: 12px 30px;">
                            <i class="fas fa-arrow-left me-2"></i>Go Back
                        </a>
                        <?php else: ?>
                        <a href="<?php echo url('auth/login.php'); ?>" class="btn btn-outline-primary" style="border-radius: 50px; padding: 12px 30px;">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mt-4">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Error Code: 403 - Forbidden
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>