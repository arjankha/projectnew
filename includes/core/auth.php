<?php
/**
 * Authentication and Authorization Functions
 */

function authenticateUser($username, $password) {
    try {
        $pdo = getDatabaseConnection();
        if (!$pdo) return false;
        
        // First check if we have the new database structure
        $stmt = $pdo->prepare("SHOW TABLES LIKE 'employees'");
        $stmt->execute();
        $hasEmployees = $stmt->rowCount() > 0;
        
        if ($hasEmployees) {
            // New structure with employees table
            $sql = "
                SELECT u.*, e.first_name, e.last_name, e.employee_id, e.department_id, e.position,
                       d.name as department_name
                FROM users u 
                JOIN employees e ON u.employee_id = e.id 
                JOIN departments d ON e.department_id = d.id
                WHERE (u.username = ? OR u.email = ?) 
                AND u.is_active = 1 
                AND e.status = 'Active'
            ";
        } else {
            // Old structure - direct user table
            $sql = "
                SELECT *, full_name, 
                       SUBSTRING_INDEX(full_name, ' ', 1) as first_name,
                       SUBSTRING_INDEX(full_name, ' ', -1) as last_name,
                       username as employee_id, 
                       1 as department_id, 'Admin' as position, 'Administration' as department_name
                FROM users 
                WHERE (username = ? OR email = ?) 
                AND is_active = 1
            ";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Check if account is locked (if field exists)
            if (isset($user['locked_until']) && $user['locked_until'] && strtotime($user['locked_until']) > time()) {
                return ['error' => 'Account is locked. Please try again later.'];
            }
            
            if (password_verify($password, $user['password'])) {
                // Update last login
                $updateFields = "last_login = NOW()";
                $updateParams = [];
                
                if (isset($user['last_ip'])) {
                    $updateFields .= ", last_ip = ?";
                    $updateParams[] = $_SERVER['REMOTE_ADDR'] ?? '';
                }
                
                if (isset($user['failed_login_attempts'])) {
                    $updateFields .= ", failed_login_attempts = 0, locked_until = NULL";
                }
                
                $updateParams[] = $user['id'];
                
                $updateStmt = $pdo->prepare("UPDATE users SET $updateFields WHERE id = ?");
                $updateStmt->execute($updateParams);
                
                return $user;
            } else {
                // Handle failed attempts if supported
                if (isset($user['failed_login_attempts'])) {
                    $attempts = $user['failed_login_attempts'] + 1;
                    $lockUntil = null;
                    
                    if ($attempts >= 5) {
                        $lockUntil = date('Y-m-d H:i:s', time() + 900);
                    }
                    
                    $updateStmt = $pdo->prepare("
                        UPDATE users SET 
                            failed_login_attempts = ?,
                            locked_until = ?
                        WHERE id = ?
                    ");
                    $updateStmt->execute([$attempts, $lockUntil, $user['id']]);
                    
                    if ($lockUntil) {
                        return ['error' => 'Too many failed attempts. Account locked for 15 minutes.'];
                    }
                }
            }
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Authentication error: " . $e->getMessage());
        return false;
    }
}

function loginUser($user) {
    $pdo = getDatabaseConnection();
    $roles = [];
    $permissions = [];
    
    if ($pdo) {
        try {
            // Check if role tables exist
            $stmt = $pdo->prepare("SHOW TABLES LIKE 'user_roles'");
            $stmt->execute();
            $hasRoles = $stmt->rowCount() > 0;
            
            if ($hasRoles) {
                // Get user roles
                $stmt = $pdo->prepare("
                    SELECT r.name, r.display_name 
                    FROM user_roles ur 
                    JOIN roles r ON ur.role_id = r.id 
                    WHERE ur.user_id = ?
                ");
                $stmt->execute([$user['id']]);
                $roles = $stmt->fetchAll();
                
                // Get user permissions
                $stmt = $pdo->prepare("
                    SELECT DISTINCT p.name, p.display_name, p.module
                    FROM user_roles ur 
                    JOIN role_permissions rp ON ur.role_id = rp.role_id 
                    JOIN permissions p ON rp.permission_id = p.id 
                    WHERE ur.user_id = ?
                ");
                $stmt->execute([$user['id']]);
                $permissions = $stmt->fetchAll();
            } else {
                // Default admin permissions for old structure
                $roles = [['name' => 'admin', 'display_name' => 'Administrator']];
                $permissions = [
                    ['name' => 'users.view', 'display_name' => 'View Users', 'module' => 'users'],
                    ['name' => 'users.create', 'display_name' => 'Create Users', 'module' => 'users'],
                    ['name' => 'users.edit', 'display_name' => 'Edit Users', 'module' => 'users'],
                    ['name' => 'users.delete', 'display_name' => 'Delete Users', 'module' => 'users'],
                    ['name' => 'employees.view', 'display_name' => 'View Employees', 'module' => 'employees'],
                    ['name' => 'employees.create', 'display_name' => 'Create Employees', 'module' => 'employees'],
                    ['name' => 'employees.edit', 'display_name' => 'Edit Employees', 'module' => 'employees'],
                    ['name' => 'patients.view', 'display_name' => 'View Patients', 'module' => 'patients'],
                    ['name' => 'patients.create', 'display_name' => 'Create Patients', 'module' => 'patients'],
                    ['name' => 'appointments.view', 'display_name' => 'View Appointments', 'module' => 'appointments'],
                    ['name' => 'billing.view', 'display_name' => 'View Billing', 'module' => 'billing']
                ];
            }
        } catch (Exception $e) {
            error_log("Error loading user roles: " . $e->getMessage());
            // Default permissions
            $roles = [['name' => 'admin', 'display_name' => 'Administrator']];
            $permissions = [];
        }
    }
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['employee_id'] = $user['employee_id'] ?? $user['username'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['department_id'] = $user['department_id'] ?? 1;
    $_SESSION['department_name'] = $user['department_name'] ?? 'Administration';
    $_SESSION['position'] = $user['position'] ?? 'Administrator';
    $_SESSION['roles'] = $roles;
    $_SESSION['permissions'] = $permissions;
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    
    // Create permissions array for quick lookup
    $permissionNames = array_column($permissions, 'name');
    $_SESSION['user_permissions'] = $permissionNames;
    
    // Regenerate session ID for security
    session_regenerate_id(true);
}

function logoutUser() {
    $_SESSION = array();
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        $loginPath = '';
        $currentFile = basename($_SERVER['SCRIPT_NAME']);
        $currentDir = dirname($_SERVER['SCRIPT_NAME']);
        
        if (basename($currentDir) === 'mymediq-hmis' || $currentFile === 'index.php') {
            $loginPath = 'auth/login.php';
        } else {
            $loginPath = '../auth/login.php';
        }
        
        header('Location: ' . $loginPath);
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'employee_id' => $_SESSION['employee_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'first_name' => $_SESSION['first_name'] ?? null,
        'last_name' => $_SESSION['last_name'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? null,
        'department_id' => $_SESSION['department_id'] ?? null,
        'department_name' => $_SESSION['department_name'] ?? null,
        'position' => $_SESSION['position'] ?? null,
        'roles' => $_SESSION['roles'] ?? [],
        'permissions' => $_SESSION['user_permissions'] ?? []
    ];
}

function hasRole($roleName) {
    if (!isLoggedIn()) return false;
    
    $userRoles = $_SESSION['roles'] ?? [];
    foreach ($userRoles as $role) {
        if ($role['name'] === $roleName) {
            return true;
        }
    }
    return false;
}

function hasPermission($permissionName) {
    if (!isLoggedIn()) return false;
    
    // Admin user (id=1) has all permissions
    if (($_SESSION['user_id'] ?? 0) == 1) {
        return true;
    }
    
    $permissions = $_SESSION['user_permissions'] ?? [];
    
    // If permissions are empty, try to reload them from database
    if (empty($permissions) && isset($_SESSION['user_id'])) {
        try {
            $pdo = getDatabaseConnection();
            $stmt = $pdo->prepare("
                SELECT DISTINCT p.name
                FROM user_roles ur 
                JOIN role_permissions rp ON ur.role_id = rp.role_id 
                JOIN permissions p ON rp.permission_id = p.id 
                WHERE ur.user_id = ?
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $permissions = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $_SESSION['user_permissions'] = $permissions;
        } catch (Exception $e) {
            error_log("Error loading permissions: " . $e->getMessage());
        }
    }
    
    // Direct match
    if (in_array($permissionName, $permissions)) {
        return true;
    }
    
    // Check for module-level access (e.g., if user has "admin.access", they can access "admin.users.view")
    $parts = explode('.', $permissionName);
    if (count($parts) >= 1) {
        $module = $parts[0];
        
        // Check if user has module.access permission (grants full module access)
        if (in_array($module . '.access', $permissions)) {
            return true;
        }
        
        // Check if user has wildcard permission (module.*)
        if (in_array($module . '.*', $permissions)) {
            return true;
        }
        
        // Check for parent module access (e.g., admin_menu.view -> admin.access)
        $mainModule = explode('_', $module)[0];
        if ($mainModule !== $module) {
            if (in_array($mainModule . '.access', $permissions)) {
                return true;
            }
        }
    }
    
    return false;
}

function requirePermission($permissionName) {
    if (!hasPermission($permissionName)) {
        // For now, just return true for admin users
        if (hasRole('admin') || hasRole('super_admin')) {
            return true;
        }
        header('HTTP/1.1 403 Forbidden');
        die('Access denied. You do not have permission to access this resource.');
    }
}

function canAccess($module, $action = 'view') {
    $permissionName = $module . '.' . $action;
    return hasPermission($permissionName);
}
?>