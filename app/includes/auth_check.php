<?php
/**
 * Role-Based Authentication Check
 * Include this at the top of protected pages
 * 
 * Usage:
 *   require_once __DIR__ . '/../includes/auth_check.php';
 *   requireRole('patient');           // Only patients
 *   requireRole(['doctor', 'admin']); // Doctors or admins
 *   requireAnyRole();                 // Any logged in user
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) || isset($_SESSION['patient_id']);
}

/**
 * Get current user's role
 */
function getUserRole(): ?string {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Require user to have a specific role
 * Redirects to login if not authenticated or unauthorized
 * 
 * @param string|array $roles Single role or array of allowed roles
 * @param string $redirectUrl URL to redirect to on failure (default: login)
 */
function requireRole($roles, string $redirectUrl = '../auth/login.php'): void {
    if (!isLoggedIn()) {
        header('Location: ' . $redirectUrl);
        exit;
    }
    
    $userRole = getUserRole();
    $allowedRoles = is_array($roles) ? $roles : [$roles];
    
    if (!in_array($userRole, $allowedRoles)) {
        // User is logged in but wrong role - redirect to their own portal
        $portalRedirects = [
            'patient' => '../patient/dashboard.php',
            'doctor' => '../doctor/dashboard.php',
            'nurse' => '../staff/dashboard.php',
            'receptionist' => '../staff/dashboard.php',
            'admin' => '../staff/dashboard.php',
        ];
        
        $redirect = $portalRedirects[$userRole] ?? '../auth/login.php';
        header('Location: ' . $redirect);
        exit;
    }
}

/**
 * Require any logged in user (no role check)
 */
function requireAnyRole(string $redirectUrl = '../auth/login.php'): void {
    if (!isLoggedIn()) {
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Require patient role specifically
 * Shortcut for requireRole('patient')
 */
function requirePatient(): void {
    requireRole('patient');
}

/**
 * Require doctor role specifically
 */
function requireDoctor(): void {
    requireRole('doctor');
}

/**
 * Require staff role (any non-patient role)
 */
function requireStaff(): void {
    requireRole(['admin', 'doctor', 'nurse', 'receptionist', 'pharmacist', 'lab_tech']);
}

/**
 * Check if current user has specific role (without redirecting)
 */
function hasRole($roles): bool {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userRole = getUserRole();
    $allowedRoles = is_array($roles) ? $roles : [$roles];
    
    return in_array($userRole, $allowedRoles);
}

/**
 * Get current patient ID if logged in as patient
 */
function getPatientId(): ?int {
    if (hasRole('patient') && isset($_SESSION['patient_id'])) {
        return (int)$_SESSION['patient_id'];
    }
    return null;
}

/**
 * Get current user ID
 */
function getUserId(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}
