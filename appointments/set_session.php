<?php
session_start();

// Manually set session for testing
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['first_name'] = 'System';
$_SESSION['last_name'] = 'Administrator';
$_SESSION['full_name'] = 'System Administrator';
$_SESSION['department_id'] = 1;
$_SESSION['position'] = 'Admin';
$_SESSION['department_name'] = 'Administration';
$_SESSION['is_active'] = 1;

echo "<h2>Session Set for Testing</h2>";
echo "<p>✓ User session manually created for testing appointments module</p>";
echo "<p>Session data: <pre>" . print_r($_SESSION, true) . "</pre>";
echo "<p><a href='index.php'>Go to Appointments Module</a></p>";
echo "<p><a href='test.php'>Test Authentication</a></p>";
?>
