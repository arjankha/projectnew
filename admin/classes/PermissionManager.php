<?php
class PermissionManager {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getMenuForUser($userId) {
        // Check session cache first - with cache version for invalidation
        $cacheKey = "menu_user_{$userId}";
        $cacheVersion = "menu_cache_v4"; // Increment this to invalidate all caches
        
        if (isset($_SESSION[$cacheKey]) && 
            isset($_SESSION[$cacheKey . '_version']) && 
            $_SESSION[$cacheKey . '_version'] === $cacheVersion &&
            isset($_SESSION[$cacheKey . '_expires']) && 
            $_SESSION[$cacheKey . '_expires'] > time()) {
            return $_SESSION[$cacheKey];
        }
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT m.id, m.name, m.display_name, m.url, m.icon, m.parent_id, m.sort_order
                FROM menu_items m
                LEFT JOIN permissions p ON m.permission_required = p.name
                LEFT JOIN role_permissions rp ON p.id = rp.permission_id
                LEFT JOIN user_roles ur ON rp.role_id = ur.role_id
                WHERE (ur.user_id = ? OR ? = 1 OR m.permission_required IS NULL OR m.permission_required = '')
                  AND m.is_active = 1
                ORDER BY m.parent_id, m.sort_order
            ");
            $stmt->execute([$userId, $userId]);
            $menu = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Cache in session for 1 hour
            $_SESSION[$cacheKey] = $menu;
            $_SESSION[$cacheKey . '_expires'] = time() + 3600;
            $_SESSION[$cacheKey . '_version'] = $cacheVersion;
            
            return $menu;
        } catch (Exception $e) {
            // If tables don't exist yet, return basic menu
            $basicMenu = [
                ['id' => 1, 'name' => 'dashboard', 'display_name' => 'Dashboard', 'url' => 'admin/dashboard.php', 'icon' => 'fas fa-tachometer-alt', 'parent_id' => null, 'sort_order' => 1],
                ['id' => 2, 'name' => 'medical_equipment', 'display_name' => 'Medical Equipment', 'url' => 'assets-management/medical-equipment/index.php', 'icon' => 'fas fa-stethoscope', 'parent_id' => null, 'sort_order' => 2],
                ['id' => 3, 'name' => 'admin', 'display_name' => 'Administration', 'url' => 'admin/users/index.php', 'icon' => 'fas fa-cogs', 'parent_id' => null, 'sort_order' => 3]
            ];
            $_SESSION[$cacheKey] = $basicMenu;
            $_SESSION[$cacheKey . '_version'] = $cacheVersion;
            return $basicMenu;
        }
    }
    
    public function hasPermission($userId, $permission) {
        // Allow user_id = 1 (admin) to access everything
        if ($userId == 1) {
            return true;
        }
        
        // Check session cache first - with version check
        $cacheKey = "permissions_user_{$userId}";
        $cacheVersion = "perm_cache_v4"; // Must match loadUserPermissions version
        
        if (!isset($_SESSION[$cacheKey]) || 
            !isset($_SESSION[$cacheKey . '_expires']) || 
            $_SESSION[$cacheKey . '_expires'] <= time() ||
            !isset($_SESSION[$cacheKey . '_version']) ||
            $_SESSION[$cacheKey . '_version'] !== $cacheVersion) {
            // Load all user permissions and cache them
            $this->loadUserPermissions($userId);
        }
        
        $userPermissions = $_SESSION[$cacheKey] ?? [];
        
        // Direct match
        if (in_array($permission, $userPermissions)) {
            return true;
        }
        
        // Check for module-level access (e.g., if user has "admin.access", they can access "admin.users.view")
        $parts = explode('.', $permission);
        if (count($parts) >= 2) {
            $module = $parts[0];
            
            // Check if user has module.access permission
            if (in_array($module . '.access', $userPermissions)) {
                return true;
            }
            
            // Check if user has wildcard permission (module.*)
            if (in_array($module . '.*', $userPermissions)) {
                return true;
            }
        }
        
        return false;
    }
    
    private function loadUserPermissions($userId) {
        $cacheKey = "permissions_user_{$userId}";
        $cacheVersion = "perm_cache_v4"; // Increment to invalidate cache
        
        try {
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT p.name 
                FROM user_roles ur
                JOIN role_permissions rp ON ur.role_id = rp.role_id
                JOIN permissions p ON rp.permission_id = p.id
                WHERE ur.user_id = ?
            ");
            $stmt->execute([$userId]);
            $permissions = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Cache permissions in session for 1 hour
            $_SESSION[$cacheKey] = $permissions;
            $_SESSION[$cacheKey . '_expires'] = time() + 3600;
            $_SESSION[$cacheKey . '_version'] = $cacheVersion;
            
        } catch (Exception $e) {
            $_SESSION[$cacheKey] = [];
            $_SESSION[$cacheKey . '_expires'] = time() + 3600;
            $_SESSION[$cacheKey . '_version'] = $cacheVersion;
        }
    }
    
    public function clearUserCache($userId) {
        // Clear cached permissions and menu when roles change
        unset($_SESSION["permissions_user_{$userId}"]);
        unset($_SESSION["permissions_user_{$userId}_expires"]);
        unset($_SESSION["menu_user_{$userId}"]);
        unset($_SESSION["menu_user_{$userId}_expires"]);
    }
}
?>