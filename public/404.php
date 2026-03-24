<?php
// Set proper HTTP status code
http_response_code(404);
header('HTTP/1.1 404 Not Found');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only load config if not already loaded (check for a constant that config defines)
if (!defined('APP_NAME')) {
    $configPath = dirname(__DIR__) . '/config/config.php';
    if (file_exists($configPath)) {
        require_once $configPath;
    }
}

// Get user info if available
$user_name = $_SESSION['full_name'] ?? 'User';
$requested_url = $_SERVER['REQUEST_URI'] ?? '';

// Helper function if not defined (fallback)
if (!function_exists('url')) {
    function url($path) {
        return '/' . ltrim($path, '/');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found - <?php echo defined('APP_NAME') ? APP_NAME : 'MediQ HMIS'; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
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
            background: linear-gradient(135deg, #f093fb, #f5576c);
            border-radius: 50%;
            width: 120px;
            height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            font-size: 3rem;
            color: white;
        }
        .error-title {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 1rem;
            font-size: 2.5rem;
        }
        .error-code {
            color: #e74c3c;
            font-size: 4rem;
            font-weight: 900;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        .error-text {
            color: #7f8c8d;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        .btn-home {
            background: linear-gradient(135deg, #f093fb, #f5576c);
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
            background: rgba(52, 152, 219, 0.1);
            border-left: 4px solid #3498db;
            padding: 1rem;
            margin: 1.5rem 0;
            border-radius: 8px;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="error-container">
                    <div class="error-code">404</div>
                    
                    <div class="error-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    
                    <h1 class="error-title">Page Not Found</h1>
                    
                    <div class="error-text">
                        <p><strong>The page you're looking for doesn't exist.</strong></p>
                        <p>It may have been moved, deleted, or you entered the wrong URL.</p>
                        <?php if (!empty($requested_url)): ?>
                        <p><small class="text-muted">Requested: <code><?php echo htmlspecialchars($requested_url); ?></code></small></p>
                        <?php endif; ?>
                    </div>

                    <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="user-info">
                        <i class="fas fa-user-circle me-2"></i>
                        Logged in as: <strong><?php echo htmlspecialchars($user_name); ?></strong>
                        <br>
                        <small>You can navigate to other areas using the menu or the buttons below.</small>
                    </div>
                    <?php else: ?>
                    <div class="user-info">
                        <i class="fas fa-info-circle me-2 text-info"></i>
                        <strong>Not logged in</strong>
                        <br>
                        <small>Some pages may require authentication to access.</small>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex gap-3 justify-content-center flex-wrap">
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="<?php echo url('admin/dashboard.php'); ?>" class="btn-home">
                            <i class="fas fa-home me-2"></i>Go to Dashboard
                        </a>
                        <?php else: ?>
                        <a href="<?php echo url('index.php'); ?>" class="btn-home">
                            <i class="fas fa-home me-2"></i>Go to Home
                        </a>
                        <?php endif; ?>
                        
                        <a href="javascript:history.back()" class="btn btn-outline-secondary" style="border-radius: 50px; padding: 12px 30px;">
                            <i class="fas fa-arrow-left me-2"></i>Go Back
                        </a>
                        
                        <?php if (!isset($_SESSION['user_id'])): ?>
                        <a href="<?php echo url('auth/login.php'); ?>" class="btn btn-outline-primary" style="border-radius: 50px; padding: 12px 30px;">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mt-4">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Error Code: 404 - Not Found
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
