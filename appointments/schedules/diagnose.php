<?php
echo "<h1>🔍 Appointments Module Diagnostic</h1>";
echo "<p>Testing what's not working...</p>";

// Test 1: Basic PHP and includes
echo "<h2>1. Basic PHP & File Includes</h2>";
try {
    require_once '../../config/config.php';
    echo "<p style='color: green;'>✅ Config loaded successfully</p>";
    
    require_once '../../includes/core/auth.php';
    echo "<p style='color: green;'>✅ Auth loaded successfully</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Include error: " . $e->getMessage() . "</p>";
}

// Test 2: Authentication Status
echo "<h2>2. Authentication Status</h2>";
session_start();
if (function_exists('isLoggedIn')) {
    if (isLoggedIn()) {
        echo "<p style='color: green;'>✅ User is logged in</p>";
        echo "<p>User ID: " . ($_SESSION['user_id'] ?? 'Not set') . "</p>";
        echo "<p>Username: " . ($_SESSION['username'] ?? 'Not set') . "</p>";
    } else {
        echo "<p style='color: red;'>❌ User is NOT logged in</p>";
        echo "<p>Session data: <pre>" . print_r($_SESSION, true) . "</pre></p>";
    }
} else {
    echo "<p style='color: red;'>❌ isLoggedIn function not found</p>";
}

// Test 3: Database Connection
echo "<h2>3. Database Connection</h2>";
try {
    if (function_exists('getDatabaseConnection')) {
        $pdo = getDatabaseConnection();
        echo "<p style='color: green;'>✅ Database connection successful</p>";
        
        // Test some basic queries
        $stmt = $pdo->query("SELECT COUNT(*) FROM users");
        echo "<p>Users count: " . $stmt->fetchColumn() . "</p>";
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM employees");
        echo "<p>Employees count: " . $stmt->fetchColumn() . "</p>";
        
    } else {
        echo "<p style='color: red;'>❌ getDatabaseConnection function not found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// Test 4: File Access Tests
echo "<h2>4. File Access Tests</h2>";
$testFiles = [
    '../../config/config.php',
    '../../includes/core/auth.php',
    '../../includes/sidebar.php',
    '../../includes/navbar.php', 
    '../../includes/footer.php',
    '../index.php',
    'index.php',
    'opd.php'
];

foreach ($testFiles as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✅ " . $file . " exists</p>";
    } else {
        echo "<p style='color: red;'>❌ " . $file . " missing</p>";
    }
}

// Test 5: Direct URL Tests
echo "<h2>5. Quick URL Tests</h2>";

// Dynamically construct base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_dir = dirname(dirname($_SERVER['SCRIPT_NAME'])); // Go up two levels
$base_url = $protocol . '://' . $host . $script_dir;

$testUrls = [
    'Login Page' => $base_url . '/auth/login.php',
    'Main Dashboard' => $base_url . '/index.php',
    'Appointments Dashboard' => $base_url . '/appointments/index.php',
    'Doctor Schedules' => $base_url . '/appointments/schedules/index.php',
    'OPD Schedules' => $base_url . '/appointments/schedules/opd.php'
];

echo "<ul>";
foreach ($testUrls as $name => $url) {
    echo "<li><a href='$url' target='_blank'>$name</a></li>";
}
echo "</ul>";

// Test 6: Session Debug
echo "<h2>6. Session Debug</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "Session Status: " . session_status() . " (1=disabled, 2=active)\n";
echo "Session Data:\n";
print_r($_SESSION);
echo "</pre>";

// Test 7: Error Log Check
echo "<h2>7. PHP Error Information</h2>";
echo "<p>Display Errors: " . (ini_get('display_errors') ? 'ON' : 'OFF') . "</p>";
echo "<p>Error Reporting Level: " . error_reporting() . "</p>";
echo "<p>Last PHP Error: " . (error_get_last() ? error_get_last()['message'] : 'None') . "</p>";

?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2 { border-bottom: 2px solid #333; color: #333; }
pre { background: #f5f5f5; padding: 10px; border: 1px solid #ddd; }
</style>
