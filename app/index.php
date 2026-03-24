<?php
/**
 * Patient App - Role-Based Router
 * Routes users to appropriate portal based on their role
 */
session_start();

// Always show splash screen first
header('Location: auth/splash.php');
exit;
