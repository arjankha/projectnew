<?php
// Ensure config is loaded for BASE_URL and url() function
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/config.php';
}

require_once __DIR__ . '/../admin/classes/PermissionManager.php';

// Get current page for active menu detection
$currentPage = basename($_SERVER['REQUEST_URI']);
$currentDir = dirname($_SERVER['REQUEST_URI']);
$currentPath = trim($currentDir . '/' . $currentPage, '/');

$menuItems = [];
$menuTree = [];

if (isset($_SESSION['user_id'])) {
    try {
        $pdo = getDatabaseConnection();
        $permissionManager = new PermissionManager($pdo);
        $menuItems = $permissionManager->getMenuForUser($_SESSION['user_id']);
        
        // Organize menu items by parent
        foreach ($menuItems as $item) {
            if ($item['parent_id'] === null) {
                $menuTree[$item['id']] = $item;
                $menuTree[$item['id']]['children'] = [];
            }
        }
        
        foreach ($menuItems as $item) {
            if ($item['parent_id'] !== null && isset($menuTree[$item['parent_id']])) {
                $menuTree[$item['parent_id']]['children'][] = $item;
            }
        }
    } catch (Exception $e) {
        error_log("Sidebar menu error: " . $e->getMessage());
        // Fallback to basic menu if database fails
        $menuTree = [];
    }
}

/**
 * Check if current page matches menu item URL
 */
if (!function_exists('isMenuActive')) {
    function isMenuActive($menuUrl, $currentPath) {
    // Remove any fragments and query parameters
    $menuUrl = strtok($menuUrl, '#');
    $menuUrl = strtok($menuUrl, '?');
    $menuUrl = trim($menuUrl, '/');
    
    // Exact match
    if ($menuUrl === $currentPath) {
        return true;
    }
    
    // Check if current path starts with menu URL (for directory matches)
    if (!empty($menuUrl) && $menuUrl !== '#' && strpos($currentPath, $menuUrl) === 0) {
        return true;
    }
    
    return false;
}
}

/**
 * Check if parent menu should be expanded (has active child)
 */
if (!function_exists('hasActiveChild')) {
    function hasActiveChild($children, $currentPath) {
    foreach ($children as $child) {
        if (isMenuActive($child['url'], $currentPath)) {
            return true;
        }
    }
    return false;
}
}
?>

<div class="sidebar" data-background-color="dark">
    <div class="sidebar-logo">
        <div class="logo-header" data-background-color="dark">
            <a href="<?php echo url('admin/dashboard.php'); ?>" class="logo">
                <!-- Logo for expanded sidebar only -->
                <img src="<?php echo asset('img/mymediq/mymediqwhite.png'); ?>" 
                     alt="MyMediQ HMIS" 
                     class="navbar-brand sidebar-logo-expanded" 
                     height="25" 
                     style="max-width: 120px;" />
            </a>
            <div class="nav-toggle">
                <button class="btn btn-toggle toggle-sidebar">
                    <i class="gg-menu-right"></i>
                </button>
                <button class="btn btn-toggle sidenav-toggler">
                    <i class="gg-menu-left"></i>
                </button>
            </div>
            <button class="topbar-toggler more">
                <i class="gg-more-vertical-alt"></i>
            </button>
        </div>
    </div>
    <div class="sidebar-wrapper scrollbar scrollbar-inner">
        <div class="sidebar-content">
            <ul class="nav nav-secondary">
                <?php if (isset($menuTree) && !empty($menuTree)): ?>
                    <?php foreach ($menuTree as $menuItem): ?>
                        <?php 
                        $isParentActive = !empty($menuItem['children']) ? hasActiveChild($menuItem['children'], $currentPath) : isMenuActive($menuItem['url'], $currentPath);
                        $isExpanded = $isParentActive ? 'show' : '';
                        $parentActiveClass = $isParentActive ? 'active' : '';
                        ?>
                        
                        <?php if (empty($menuItem['children'])): ?>
                            <!-- Single menu item -->
                            <li class="nav-item <?php echo isMenuActive($menuItem['url'], $currentPath) ? 'active' : ''; ?>">
                                <a href="<?php echo url($menuItem['url']); ?>" 
                                   class="<?php echo isMenuActive($menuItem['url'], $currentPath) ? 'active' : ''; ?>"
                                   data-bs-toggle="tooltip" 
                                   data-bs-placement="right" 
                                   title="<?php echo htmlspecialchars($menuItem['display_name']); ?>">
                                    <i class="<?php echo $menuItem['icon'] ?: 'fas fa-circle'; ?>"></i>
                                    <p><?php echo htmlspecialchars($menuItem['display_name']); ?></p>
                                    <?php if ($menuItem['name'] === 'dashboard'): ?>
                                        <span class="badge badge-success">Home</span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php else: ?>
                            <!-- Menu with submenu -->
                            <li class="nav-item <?php echo $parentActiveClass; ?>">
                                <a data-bs-toggle="collapse" 
                                   href="#<?php echo $menuItem['name']; ?>" 
                                   role="button" 
                                   aria-expanded="<?php echo $isParentActive ? 'true' : 'false'; ?>" 
                                   aria-controls="<?php echo $menuItem['name']; ?>"
                                   class="<?php echo $parentActiveClass; ?>"
                                   data-bs-toggle="tooltip" 
                                   data-bs-placement="right" 
                                   title="<?php echo htmlspecialchars($menuItem['display_name']); ?>">
                                    <i class="<?php echo $menuItem['icon'] ?: 'fas fa-folder'; ?>"></i>
                                    <p><?php echo htmlspecialchars($menuItem['display_name']); ?></p>
                                    <span class="caret"></span>
                                </a>
                                <div class="collapse <?php echo $isExpanded; ?>" id="<?php echo $menuItem['name']; ?>" data-bs-parent="#sidebar">
                                    <ul class="nav nav-collapse">
                                        <?php foreach ($menuItem['children'] as $child): ?>
                                            <?php $isChildActive = isMenuActive($child['url'], $currentPath); ?>
                                            <li class="<?php echo $isChildActive ? 'active' : ''; ?>">
                                                <a href="<?php echo url($child['url']); ?>" 
                                                   class="sub-menu-link <?php echo $isChildActive ? 'active' : ''; ?>"
                                                   data-bs-toggle="tooltip" 
                                                   data-bs-placement="right" 
                                                   title="<?php echo htmlspecialchars($child['display_name']); ?>">
                                                    <span class="sub-item"><?php echo htmlspecialchars($child['display_name']); ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- No menu available -->
                    <li class="nav-item">
                        <div class="text-center text-white-50 p-3">
                            <i class="fas fa-exclamation-triangle mb-2"></i>
                            <p class="small mb-0">No menu items available</p>
                            <p class="small">Please contact administrator</p>
                        </div>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>


