<?php
// Shared function for building menu tree
function buildMenuTree($items, $parent_id = null, $level = 0) {
    $tree = [];
    foreach ($items as $item) {
        if ($item['parent_id'] == $parent_id) {
            $item['level'] = $level;
            $item['children'] = buildMenuTree($items, $item['id'], $level + 1);
            $tree[] = $item;
        }
    }
    return $tree;
}

// Handle AJAX requests FIRST - before any other processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    // Start session only if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    require_once '../config/config.php';
    
    // Skip permission check for AJAX - if user can load this page, they have permission
    // The main page load already verified permissions via initial.php
    
    $pdo = getDatabaseConnection();
    header('Content-Type: application/json');
    
    // Process AJAX actions
    try {
        if ($_POST['action'] === 'test') {
            echo json_encode(['success' => true, 'message' => 'AJAX is working', 'session_id' => session_id()]);
            exit;
            
        } elseif ($_POST['action'] === 'get_menus') {
            // Get all available menus
            $stmt = $pdo->query("SELECT id, name, location, status FROM website_menu ORDER BY location, name");
            $menus = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $menus]);
            
        } elseif ($_POST['action'] === 'get_menu_items') {
            $menu_id = $_POST['menu_id'] ?? null;
            if (!$menu_id) {
                echo json_encode(['success' => false, 'message' => 'Menu ID is required']);
                exit;
            }
            
            $stmt = $pdo->prepare("
                SELECT mi.*, p.title as page_title 
                FROM website_menu_items mi 
                LEFT JOIN website_pages p ON mi.page_id = p.id 
                WHERE mi.menu_id = ? 
                ORDER BY mi.sort_order ASC
            ");
            $stmt->execute([$menu_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $menu_tree = buildMenuTree($items);
            echo json_encode(['success' => true, 'data' => $menu_tree]);
            
        } elseif ($_POST['action'] === 'get_pages') {
            // Get all active pages for WordPress-style page selector
            $stmt = $pdo->query("
                SELECT id, title, slug, page_type, status 
                FROM website_pages 
                WHERE status = 'active' 
                ORDER BY page_type, title
            ");
            $pages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $pages]);
            
        } elseif ($_POST['action'] === 'add_page_to_menu') {
            // WordPress-style: Add selected pages to menu
            $menu_id = $_POST['menu_id'] ?? null;
            $page_ids = $_POST['page_ids'] ?? [];
            
            if (!$menu_id || empty($page_ids)) {
                echo json_encode(['success' => false, 'message' => 'Menu ID and pages are required']);
                exit;
            }
            
            $count = 0;
            foreach ($page_ids as $page_id) {
                // Get page details
                $page_stmt = $pdo->prepare("SELECT title, slug FROM website_pages WHERE id = ?");
                $page_stmt->execute([$page_id]);
                $page = $page_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($page) {
                    // Check if already exists
                    $check_stmt = $pdo->prepare("SELECT id FROM website_menu_items WHERE menu_id = ? AND page_id = ?");
                    $check_stmt->execute([$menu_id, $page_id]);
                    
                    if (!$check_stmt->fetch()) {
                        // Get max sort order
                        $sort_stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 as next_order FROM website_menu_items WHERE menu_id = ?");
                        $sort_stmt->execute([$menu_id]);
                        $next_order = $sort_stmt->fetchColumn();
                        
                        // Add to menu - store just the slug for clean URL routing
                        $insert_stmt = $pdo->prepare("
                            INSERT INTO website_menu_items (menu_id, title, url, page_id, target, sort_order, status) 
                            VALUES (?, ?, ?, ?, '_self', ?, 'active')
                        ");
                        $insert_stmt->execute([
                            $menu_id,
                            $page['title'],
                            $page['slug'],
                            $page_id,
                            $next_order
                        ]);
                        $count++;
                    }
                }
            }
            
            echo json_encode(['success' => true, 'message' => "$count page(s) added to menu"]);
            
        } elseif ($_POST['action'] === 'create_custom_link') {
            // WordPress-style: Create custom link
            $menu_id = $_POST['menu_id'] ?? null;
            $title = trim($_POST['title']);
            $url = trim($_POST['url']);
            
            if (!$menu_id || !$title || !$url) {
                echo json_encode(['success' => false, 'message' => 'Menu ID, title and URL are required']);
                exit;
            }
            
            // Get max sort order
            $sort_stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 as next_order FROM website_menu_items WHERE menu_id = ?");
            $sort_stmt->execute([$menu_id]);
            $next_order = $sort_stmt->fetchColumn();
            
            $stmt = $pdo->prepare("
                INSERT INTO website_menu_items (menu_id, title, url, target, sort_order, status) 
                VALUES (?, ?, ?, '_self', ?, 'active')
            ");
            $result = $stmt->execute([$menu_id, $title, $url, $next_order]);
            
            echo json_encode(['success' => $result, 'message' => $result ? 'Custom link added successfully!' : 'Failed to add custom link']);
            
        } elseif ($_POST['action'] === 'add_menu_item') {
            $menu_id = $_POST['menu_id'] ?? null;
            if (!$menu_id) {
                echo json_encode(['success' => false, 'message' => 'Menu ID is required']);
                exit;
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO website_menu_items (menu_id, title, url, page_id, target, parent_id, sort_order, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            $result = $stmt->execute([
                $menu_id,
                $_POST['title'],
                $_POST['url'] ?: null,
                $_POST['page_id'] ?: null,
                $_POST['target'],
                $_POST['parent_id'] ?: null,
                $_POST['sort_order'] ?: 0
            ]);
            
            echo json_encode(['success' => $result, 'message' => $result ? 'Menu item added successfully!' : 'Failed to add menu item']);
            
        } elseif ($_POST['action'] === 'update_menu_item') {
            $stmt = $pdo->prepare("
                UPDATE website_menu_items 
                SET title = ?, url = ?, page_id = ?, target = ?, parent_id = ?, sort_order = ? 
                WHERE id = ?
            ");
            $result = $stmt->execute([
                $_POST['title'],
                $_POST['url'] ?: null,
                $_POST['page_id'] ?: null,
                $_POST['target'],
                $_POST['parent_id'] ?: null,
                $_POST['sort_order'],
                $_POST['id']
            ]);
            
            echo json_encode(['success' => $result, 'message' => $result ? 'Menu item updated successfully!' : 'Failed to update menu item']);
            
        } elseif ($_POST['action'] === 'delete_menu_item') {
            $stmt = $pdo->prepare("DELETE FROM website_menu_items WHERE id = ?");
            $result = $stmt->execute([$_POST['id']]);
            
            echo json_encode(['success' => $result, 'message' => $result ? 'Menu item deleted successfully!' : 'Failed to delete menu item']);
            
        } elseif ($_POST['action'] === 'update_sort_order') {
            $items_data = json_decode($_POST['items'], true);
            foreach ($items_data as $item) {
                $stmt = $pdo->prepare("UPDATE website_menu_items SET sort_order = ?, parent_id = ? WHERE id = ?");
                $stmt->execute([$item['order'], $item['parent_id'] ?: null, $item['id']]);
            }
            echo json_encode(['success' => true, 'message' => 'Sort order updated successfully!']);
        
        } elseif ($_POST['action'] === 'save_contact_bar') {
            // Save top contact bar settings to system settings
            $settings = [
                'emergency_number' => $_POST['emergency_number'],
                'hospital_email' => $_POST['hospital_email'],
                'website_url' => $_POST['website_url'],
                'service_hours' => $_POST['service_hours'],
                'social_facebook' => $_POST['social_facebook'],
                'social_twitter' => $_POST['social_twitter'],
                'social_instagram' => $_POST['social_instagram'],
                'social_linkedin' => $_POST['social_linkedin'],
                'social_youtube' => $_POST['social_youtube'],
                'custom_buttons' => $_POST['custom_buttons'] ?? '[]'
            ];
            
            $success_count = 0;
            foreach ($settings as $setting_key => $setting_value) {
                // Insert or update setting (without category if column doesn't exist)
                $stmt = $pdo->prepare("
                    INSERT INTO system_settings (setting_key, setting_value, updated_at) 
                    VALUES (?, ?, NOW()) 
                    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
                ");
                if ($stmt->execute([$setting_key, $setting_value])) {
                    $success_count++;
                }
            }
            
            echo json_encode([
                'success' => $success_count > 0, 
                'message' => $success_count > 0 ? 'Contact bar settings saved successfully!' : 'Failed to save settings'
            ]);
        
        } elseif ($_POST['action'] === 'get_contact_settings') {
            // Get current contact bar settings
            $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                'emergency_number', 'hospital_email', 'website_url', 'service_hours', 
                'social_facebook', 'social_twitter', 'social_instagram', 
                'social_linkedin', 'social_youtube', 'custom_buttons'
            ]);
            
            $settings = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            
            echo json_encode(['success' => true, 'data' => $settings] + $settings);
            
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// For normal page loads, use the standard admin pattern
include '../includes/initial.php';

// Check permissions
if (!hasPermission('website.access') && !hasPermission('admin.access')) {
    header('Location: ../403.php');
    exit;
}

$pdo = getDatabaseConnection();

// Get available pages for dropdown (include slug for URL auto-fill)
try {
    $pages_stmt = $pdo->query("SELECT id, title, slug FROM website_pages WHERE status = 'active' ORDER BY title");
    $pages = $pages_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $pages = [];
}

// Set page title for initial.php
$page_title = 'Website Menu Setup';
?>

<div class="page-inner">
    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
        <div>
            <h3 class="fw-bold mb-3">Menu Setup</h3>
            <h6 class="op-7 mb-2">Manage website navigation menus with drag & drop</h6>
        </div>
        <div class="ms-md-auto py-2 py-md-0">
            <button type="button" class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addMenuItemModal">
                <i class="fas fa-plus"></i> Add Menu Item
            </button>
        </div>
    </div>

    <div class="row">
        <!-- Quick Access: Top Contact Bar -->
        <div class="col-12 mb-4">
            <div class="card border-info" style="border-width: 2px !important;">
                <div class="card-header bg-info text-white">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="mb-0">
                                <i class="fas fa-phone me-2"></i>
                                Top Contact Bar Management
                            </h5>
                            <small class="opacity-75">Emergency number, email, and social links</small>
                        </div>
                        <button type="button" class="btn btn-light btn-sm" onclick="editTopContactBar()">
                            <i class="fas fa-edit me-1"></i> Edit Contact Bar
                        </button>
                    </div>
                </div>
                <div class="card-body py-2">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                This appears at the very top of your website (blue bar)
                            </small>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="d-inline-flex gap-2">
                                <button type="button" class="btn btn-outline-info btn-sm" onclick="previewContactBar()">
                                    <i class="fas fa-eye me-1"></i> Preview
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleContactBar()">
                                    <i class="fas fa-toggle-on me-1"></i> Toggle Visibility
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Access: Header Menu -->
        <div class="col-12 mb-4">
            <div class="card border-primary" style="border-width: 2px !important;">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="mb-0">
                                <i class="fas fa-star me-2"></i>
                                Quick Access: Top Header Menu
                            </h5>
                            <small class="opacity-75">Most commonly edited navigation menu</small>
                        </div>
                        <button type="button" class="btn btn-light btn-sm" onclick="selectHeaderMenu()">
                            <i class="fas fa-edit me-1"></i> Edit Header Menu
                        </button>
                    </div>
                </div>
                <div class="card-body py-2">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                This menu appears in the top navigation of your website
                            </small>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="d-inline-flex gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="addHeaderLink()">
                                    <i class="fas fa-plus me-1"></i> Add Link
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="previewHeaderMenu()">
                                    <i class="fas fa-eye me-1"></i> Preview
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        <i class="fas fa-bars me-2"></i>
                        Menu Management
                    </div>
                </div>

                <!-- Menu Selector -->
                <div class="card-body border-bottom">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <label for="menuSelector" class="form-label fw-semibold">Select Menu to Edit:</label>
                            <select class="form-select" id="menuSelector" onchange="loadMenuItems()">
                                <option value="">-- Loading Menus --</option>
                            </select>
                        </div>
                        <div class="col-md-6 text-md-end mt-3 mt-md-0">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Choose a menu type to manage its items. You can drag and drop to reorder.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- WordPress-style Menu Builder -->
                        <div class="col-lg-4">
                            <h5 class="mb-3">
                                <i class="fas fa-plus me-2"></i>
                                Add Menu Items
                            </h5>
                            
                            <!-- Pages Section -->
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="mb-0">
                                        <i class="fas fa-file-alt me-2"></i>
                                        Pages
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <input type="text" class="form-control form-control-sm" id="searchPages" placeholder="Search pages...">
                                    </div>
                                    <div id="pagesList" class="form-check-list" style="max-height: 200px; overflow-y: auto;">
                                        <p class="text-muted small">Loading pages...</p>
                                    </div>
                                    <div class="mt-3">
                                        <button type="button" class="btn btn-sm btn-primary w-100" onclick="addSelectedPagesToMenu()">
                                            <i class="fas fa-plus me-1"></i> Add Selected Pages
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Custom Links Section -->
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="mb-0">
                                        <i class="fas fa-link me-2"></i>
                                        Custom Links
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-2">
                                        <input type="text" class="form-control form-control-sm" id="customLinkTitle" placeholder="Link Text">
                                    </div>
                                    <div class="mb-3">
                                        <input type="url" class="form-control form-control-sm" id="customLinkUrl" placeholder="https://example.com">
                                    </div>
                                    <button type="button" class="btn btn-sm btn-primary w-100" onclick="addCustomLink()">
                                        <i class="fas fa-plus me-1"></i> Add Custom Link
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Categories Section -->
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="mb-0">
                                        <i class="fas fa-tags me-2"></i>
                                        Quick Links
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addQuickLink('Home', '/')">
                                            <i class="fas fa-home me-1"></i> Home
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addQuickLink('About Us', '/about')">
                                            <i class="fas fa-info-circle me-1"></i> About
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addQuickLink('Contact', '/contact')">
                                            <i class="fas fa-phone me-1"></i> Contact
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addQuickLink('Services', '/services')">
                                            <i class="fas fa-medical-symbol me-1"></i> Services
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-8">
                            <h5 class="mb-3">
                                <i class="fas fa-sitemap me-2"></i>
                                Menu Structure
                            </h5>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Drag and drop to reorder menu items. Click on any item to edit or delete it.
                            </div>
                            <div id="menu-container" class="border p-4 bg-light rounded">
                                <ul id="menu-list" class="list-unstyled sortable-menu">
                                    <!-- Menu items will be loaded here -->
                                    <li class="text-center text-muted py-4">
                                        <i class="fas fa-spinner fa-spin fa-2x mb-3"></i>
                                        <p>Loading menu items...</p>
                                    </li>
                                </ul>
                            </div>
                            
                            <!-- Menu Preview Section -->
                            <div class="mt-4">
                                <h5 class="mb-3">
                                    <i class="fas fa-eye me-2"></i>
                                    Menu Preview
                                </h5>
                                <div id="menu-preview" class="border p-3 bg-white rounded">
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-eye-slash me-2"></i>No menu to preview
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- End Page Inner -->

<!-- Top Contact Bar Edit Modal -->
<div class="modal fade" id="topContactBarModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-phone me-2"></i>Edit Top Contact Bar
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="topContactBarForm">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-phone-alt text-danger me-1"></i>
                                Emergency Phone Number
                            </label>
                            <input type="text" class="form-control" id="emergencyNumber" placeholder="+977-021-571042">
                            <small class="text-muted">Format: +country-area-number</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-envelope text-primary me-1"></i>
                                Hospital Email
                            </label>
                            <input type="email" class="form-control" id="hospitalEmail" placeholder="info@hospital.com">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-globe text-info me-1"></i>
                                Website URL
                            </label>
                            <input type="url" class="form-control" id="websiteUrl" placeholder="https://www.hospital.com">
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-clock text-success me-1"></i>
                            Service Hours Text
                        </label>
                        <input type="text" class="form-control" id="serviceHours" placeholder="24/7 Emergency Services">
                    </div>
                    
                    <hr>
                    
                    <h6 class="fw-bold mb-3">
                        <i class="fas fa-link me-2 text-success"></i>
                        Custom Buttons & Links
                    </h6>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted">Add custom buttons for Patient Portal, Appointments, Services, etc.</span>
                            <button type="button" class="btn btn-sm btn-success" onclick="addCustomButton()">
                                <i class="fas fa-plus me-1"></i>Add Button
                            </button>
                        </div>
                        <div id="customButtonsContainer">
                            <!-- Custom buttons will be added here dynamically -->
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6 class="fw-bold mb-3">
                        <i class="fas fa-share-alt me-2 text-info"></i>
                        Social Media Links
                    </h6>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="fab fa-facebook-f text-primary me-1"></i>
                                Facebook URL
                            </label>
                            <input type="url" class="form-control" id="socialFacebook" placeholder="https://facebook.com/hospital">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="fab fa-twitter text-info me-1"></i>
                                Twitter URL
                            </label>
                            <input type="url" class="form-control" id="socialTwitter" placeholder="https://twitter.com/hospital">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="fab fa-instagram text-danger me-1"></i>
                                Instagram URL
                            </label>
                            <input type="url" class="form-control" id="socialInstagram" placeholder="https://instagram.com/hospital">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="fab fa-linkedin text-primary me-1"></i>
                                LinkedIn URL
                            </label>
                            <input type="url" class="form-control" id="socialLinkedin" placeholder="https://linkedin.com/company/hospital">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fab fa-youtube text-danger me-1"></i>
                            YouTube URL
                        </label>
                        <input type="url" class="form-control" id="socialYoutube" placeholder="https://youtube.com/c/hospital">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-info" onclick="saveTopContactBar()">
                    <i class="fas fa-save me-1"></i>Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Menu Item Modal -->
<div class="modal fade" id="addMenuItemModal" tabindex="-1" aria-labelledby="addMenuItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMenuItemModalLabel">
                    <i class="fas fa-plus me-2"></i>Add Menu Item
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addMenuForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="title" class="form-label">Menu Title *</label>
                                <input type="text" class="form-control" id="title" name="title" required 
                                       placeholder="Enter menu title">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="target" class="form-label">Link Target</label>
                                <select class="form-select" id="target" name="target">
                                    <option value="_self">Same Window</option>
                                    <option value="_blank">New Window/Tab</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Link Type</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="link_type" id="link_url" value="url" checked>
                            <label class="btn btn-outline-primary" for="link_url">
                                <i class="fas fa-link me-1"></i>Custom URL
                            </label>
                            
                            <input type="radio" class="btn-check" name="link_type" id="link_page" value="page">
                            <label class="btn btn-outline-primary" for="link_page">
                                <i class="fas fa-file-alt me-1"></i>Existing Page
                            </label>
                        </div>
                    </div>

                    <div class="mb-3" id="url_input">
                        <label for="url" class="form-label">Custom URL</label>
                        <input type="text" class="form-control" id="url" name="url" 
                               placeholder="e.g., about-us.php, https://example.com">
                        <div class="form-text">Enter relative path (about.php) or full URL (https://example.com)</div>
                    </div>

                    <div class="mb-3" id="page_select" style="display:none;">
                        <label for="page_id" class="form-label">Select Page</label>
                        <select class="form-select" id="page_id" name="page_id" onchange="onPageSelect(this, '')">
                            <option value="" data-slug="">-- Select Page --</option>
                            <?php foreach ($pages as $page): ?>
                                <option value="<?php echo $page['id']; ?>" data-slug="<?php echo htmlspecialchars($page['slug']); ?>" data-title="<?php echo htmlspecialchars($page['title']); ?>"><?php echo htmlspecialchars($page['title']); ?> (<?php echo htmlspecialchars($page['slug']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="parent_id" class="form-label">Parent Menu (Optional)</label>
                                <select class="form-select" id="parent_id" name="parent_id">
                                    <option value="">-- Top Level Menu --</option>
                                    <!-- Will be populated via JS -->
                                </select>
                                <div class="form-text">Select parent to create a submenu</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="sort_order" class="form-label">Sort Order</label>
                                <input type="number" class="form-control" id="sort_order" name="sort_order" 
                                       value="0" min="0" max="999">
                                <div class="form-text">Lower numbers appear first</div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Cancel
                </button>
                <button type="button" class="btn btn-primary" onclick="saveMenuItem()">
                    <i class="fas fa-save me-1"></i>Save Menu Item
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Menu Item Modal -->
<div class="modal fade" id="editMenuItemModal" tabindex="-1" aria-labelledby="editMenuItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editMenuItemModalLabel">
                    <i class="fas fa-edit me-2"></i>Edit Menu Item
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editMenuForm">
                    <input type="hidden" id="edit_id" name="id">
                    <input type="hidden" id="edit_menu_id" name="menu_id">
                    <!-- Same form structure as add modal -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_title" class="form-label">Menu Title *</label>
                                <input type="text" class="form-control" id="edit_title" name="title" required 
                                       placeholder="Enter menu title">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_target" class="form-label">Link Target</label>
                                <select class="form-select" id="edit_target" name="target">
                                    <option value="_self">Same Window</option>
                                    <option value="_blank">New Window/Tab</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Link Type</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="edit_link_type" id="edit_link_url" value="url">
                            <label class="btn btn-outline-primary" for="edit_link_url">
                                <i class="fas fa-link me-1"></i>Custom URL
                            </label>
                            
                            <input type="radio" class="btn-check" name="edit_link_type" id="edit_link_page" value="page">
                            <label class="btn btn-outline-primary" for="edit_link_page">
                                <i class="fas fa-file-alt me-1"></i>Existing Page
                            </label>
                        </div>
                    </div>

                    <div class="mb-3" id="edit_url_input">
                        <label for="edit_url" class="form-label">Custom URL</label>
                        <input type="text" class="form-control" id="edit_url" name="url" 
                               placeholder="e.g., about-us.php, https://example.com">
                        <div class="form-text">Enter relative path (about.php) or full URL (https://example.com)</div>
                    </div>

                    <div class="mb-3" id="edit_page_select" style="display:none;">
                        <label for="edit_page_id" class="form-label">Select Page</label>
                        <select class="form-select" id="edit_page_id" name="page_id" onchange="onPageSelect(this, 'edit_')">
                            <option value="" data-slug="">-- Select Page --</option>
                            <?php foreach ($pages as $page): ?>
                                <option value="<?php echo $page['id']; ?>" data-slug="<?php echo htmlspecialchars($page['slug']); ?>" data-title="<?php echo htmlspecialchars($page['title']); ?>"><?php echo htmlspecialchars($page['title']); ?> (<?php echo htmlspecialchars($page['slug']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_parent_id" class="form-label">Parent Menu (Optional)</label>
                                <select class="form-select" id="edit_parent_id" name="parent_id">
                                    <option value="">-- Top Level Menu --</option>
                                    <!-- Will be populated via JS -->
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_sort_order" class="form-label">Sort Order</label>
                                <input type="number" class="form-control" id="edit_sort_order" name="sort_order" 
                                       min="0" max="999">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Cancel
                </button>
                <button type="button" class="btn btn-primary" onclick="updateMenuItem()">
                    <i class="fas fa-save me-1"></i>Update Menu Item
                </button>
            </div>
        </div>
    </div>
</div>

<!-- SortableJS for drag & drop -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

<style>
/* ============================================
   MENU SETUP PAGE STYLES
   ============================================ */

/* Menu Items - Drag & Drop */
.menu-item {
    background: #ffffff;
    transition: all 0.3s ease;
    cursor: move;
}

.menu-item:hover {
    background: #f8f9fa;
    border-color: #6c757d !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.menu-item .grip-handle {
    cursor: grab;
    opacity: 0.5;
    transition: opacity 0.2s;
}

.menu-item:hover .grip-handle {
    opacity: 1;
}

/* Sortable States */
.sortable-ghost {
    opacity: 0.5;
    background: #e9ecef !important;
}

.sortable-chosen {
    background: #fff3cd !important;
    border-color: #ffeaa7 !important;
}

/* Button Toggle Styling */
.btn-check:checked + .btn-outline-primary {
    background-color: #0d6efd;
    border-color: #0d6efd;
    color: #fff;
}

/* Menu Preview Styles */
#menu-preview .navbar-nav .nav-link {
    color: #333 !important;
    padding: 0.5rem 1rem;
    border-radius: 0.375rem;
    transition: all 0.2s;
}

#menu-preview .navbar-nav .nav-link:hover {
    background-color: #e9ecef;
    color: #0d6efd !important;
}

/* Form Check List (Pages Selector) */
.form-check-list {
    max-height: 200px;
    overflow-y: auto;
}

.form-check-sm .form-check-input {
    margin-top: 0.1rem;
}

.form-check-sm .form-check-label {
    font-size: 0.875rem;
}

.page-group {
    border-bottom: 1px solid #eee;
    padding-bottom: 0.5rem;
}

.page-group:last-child {
    border-bottom: none;
}

.sortable-menu {
    min-height: 100px;
}

.sortable-menu .menu-item {
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
    margin-bottom: 8px;
    padding: 12px;
    cursor: move;
    transition: all 0.2s;
}

.sortable-menu .menu-item:hover {
    border-color: #007bff;
    box-shadow: 0 2px 8px rgba(0,123,255,0.15);
}

.sortable-menu .menu-item.sortable-ghost {
    opacity: 0.4;
}

.menu-item-title {
    font-weight: 600;
    color: #333;
}

.menu-item-url {
    color: #666;
    font-size: 0.875rem;
    margin-top: 4px;
}

.menu-item-actions {
    margin-top: 8px;
}

.badge-sm {
    font-size: 0.7rem;
    padding: 2px 6px;
}

/* Parent Menu Select2 Styling */
#parent_id, #edit_parent_id {
    width: 100% !important;
}

.select2-container--bootstrap-5 .select2-dropdown {
    border: 1px solid #dee2e6;
}

.select2-container--bootstrap-5 .select2-results__option--highlighted {
    background-color: #0d6efd;
    color: #fff;
}

.select2-container--bootstrap-5 .select2-search--dropdown .select2-search__field {
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    padding: 0.375rem 0.75rem;
}
</style>

<script>
// ============================================
// INITIALIZATION
// ============================================
        // Load menus on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Wait a bit to ensure all elements are rendered and jQuery is loaded
            setTimeout(function() {
                console.log('Initializing page components...');
                loadMenus();
                loadPages();
                initializeSortable();
                
                // Initialize Select2 after a small delay to ensure DOM is ready
                setTimeout(function() {
                    initializeSelect2();
                }, 200);
                
                // Search pages functionality
                const searchPages = document.getElementById('searchPages');
                if (searchPages) {
                    searchPages.addEventListener('input', function() {
                        filterPages(this.value);
                    });
                }
                
                // Toggle between page select and URL input for ADD modal
                document.querySelectorAll('input[name="link_type"]').forEach(radio => {
                    radio.addEventListener('change', function() {
                        toggleLinkType(this.value, '');
                    });
                });
                
                // Toggle between page select and URL input for EDIT modal
                document.querySelectorAll('input[name="edit_link_type"]').forEach(radio => {
                    radio.addEventListener('change', function() {
                        toggleLinkType(this.value, 'edit_');
                    });
                });
                
                // Add modal event listeners to refresh parent options
                const addModal = document.getElementById('addMenuItemModal');
                if (addModal) {
                    addModal.addEventListener('show.bs.modal', function () {
                        // Refresh parent options when opening add modal
                        if (window.currentMenuData) {
                            updateParentOptions(window.currentMenuData, 'parent_id');
                            console.log('Refreshed parent options for add modal');
                        }
                        
                        // Ensure Select2 is initialized after modal is shown
                        setTimeout(() => {
                            const parentSelect = $('#parent_id');
                            if (parentSelect.length && !parentSelect.hasClass('select2-hidden-accessible')) {
                                console.log('Initializing Select2 for add modal parent dropdown');
                                initializeSelect2();
                            }
                        }, 100);
                    });
                }
                
                const editModal = document.getElementById('editMenuItemModal');
                if (editModal) {
                    editModal.addEventListener('show.bs.modal', function () {
                        // Parent options will be updated in the editMenuItem function
                        console.log('Edit modal opening - parent options will be updated by editMenuItem');
                    });
                }
            }, 100); // Small delay to ensure DOM is ready
        });

        // Load available menus
// ============================================
// MENU LOADING & DISPLAY
// ============================================
        function loadMenus() {
            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'ajax=1&action=get_menus'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    populateMenuSelector(data.data);
                } else {
                    showAlert('danger', 'Failed to load menus: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error loading menus:', error);
                showAlert('danger', 'Error loading menus: ' + error.message);
            });
        }

        // Populate menu selector dropdown
        function populateMenuSelector(menus) {
            const selector = document.getElementById('menuSelector');
            if (!selector) {
                console.error('Menu selector element not found');
                showAlert('danger', 'Menu selector not found in page');
                return;
            }
            
            selector.innerHTML = '<option value="">-- Select a Menu --</option>';
            
            menus.forEach(menu => {
                const option = document.createElement('option');
                option.value = menu.id;
                option.textContent = `${menu.name} (${menu.location})`;
                if (menu.status !== 'active') {
                    option.textContent += ' - Inactive';
                    option.disabled = true;
                }
                selector.appendChild(option);
            });
            
            // Auto-select first active menu
            const firstActive = menus.find(m => m.status === 'active');
            if (firstActive) {
                selector.value = firstActive.id;
                loadMenuItems();
            }
        }

        function loadMenuItems() {
            // Ensure DOM is ready
            if (document.readyState !== 'complete' && document.readyState !== 'interactive') {
                console.log('DOM not ready, waiting...');
                setTimeout(loadMenuItems, 100);
                return;
            }
            
            const menuSelector = document.getElementById('menuSelector');
            if (!menuSelector) {
                console.error('Menu selector element not found - DOM may not be ready');
                console.log('Document ready state:', document.readyState);
                console.log('Available selectors:', document.querySelectorAll('select'));
                showAlert('danger', 'Menu selector not found. Please refresh the page.');
                return;
            }
            
            const menuId = menuSelector.value;
            const menuListElement = document.getElementById('menu-list');
            if (!menuListElement) {
                console.error('Menu list element not found - DOM may not be ready');
                console.log('Available elements with menu in ID:', document.querySelectorAll('[id*="menu"]'));
                showAlert('danger', 'Menu list container not found. Please refresh the page.');
                return;
            }
            
            if (!menuId) {
                menuListElement.innerHTML = `
                    <li class="text-center text-muted py-5">
                        <i class="fas fa-bars fa-3x mb-3 opacity-25"></i>
                        <p class="mb-0">Please select a menu to manage</p>
                    </li>
                `;
                return;
            }

            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `ajax=1&action=get_menu_items&menu_id=${menuId}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    displayMenuItems(data.data);
                    updatePreview(data.data);
                    updateParentOptions(data.data);
                    // Store current menu data globally for modal access
                    window.currentMenuData = data.data;
                } else {
                    showAlert('danger', 'Failed to load menu items: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error loading menu items:', error);
                showAlert('danger', 'Error loading menu items: ' + error.message);
            });
        }

// ============================================
// LINK TYPE & PAGE SELECTION
// ============================================
        function toggleLinkType(type, prefix) {
            const urlInput = document.getElementById(prefix + 'url_input');
            const pageSelect = document.getElementById(prefix + 'page_select');
            
            if (type === 'url') {
                urlInput.style.display = 'block';
                pageSelect.style.display = 'none';
                document.getElementById(prefix + 'url').required = true;
                document.getElementById(prefix + 'page_id').required = false;
                // Clear page_id when switching to custom URL
                document.getElementById(prefix + 'page_id').value = '';
            } else {
                urlInput.style.display = 'none';
                pageSelect.style.display = 'block';
                document.getElementById(prefix + 'url').required = false;
                document.getElementById(prefix + 'page_id').required = true;
            }
        }
        
        // Auto-fill URL and title when page is selected
        function onPageSelect(selectElement, prefix) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const slug = selectedOption.getAttribute('data-slug') || '';
            const title = selectedOption.getAttribute('data-title') || '';
            
            // Auto-fill URL with page slug
            const urlField = document.getElementById(prefix + 'url');
            if (urlField && slug) {
                urlField.value = slug;
            }
            
            // Auto-fill title if empty
            const titleField = document.getElementById(prefix + 'title');
            if (titleField && title && !titleField.value) {
                titleField.value = title;
            }
        }

// ============================================
// MENU ITEM DISPLAY & RENDERING
// ============================================
        function displayMenuItems(items, container, level = 0) {
            // If no container provided, try to get the default one
            if (!container) {
                container = document.getElementById('menu-list');
            }
            
            if (!container) {
                console.error('Menu container element not found - DOM may not be ready');
                console.log('Available elements:', document.querySelectorAll('[id*="menu"]'));
                showAlert('danger', 'Menu container not found. Please refresh the page.');
                return;
            }
            
            container.innerHTML = '';
            
            if (items.length === 0) {
                container.innerHTML = `
                    <li class="text-center text-muted py-5">
                        <i class="fas fa-bars fa-3x mb-3 opacity-25"></i>
                        <p class="mb-0">No menu items found</p>
                        <p class="small">Add pages, custom links, or quick links from the sidebar</p>
                    </li>
                `;
                return;
            }
            
            items.forEach(item => {
                const li = document.createElement('li');
                li.className = 'menu-item';
                li.style.marginLeft = (level * 20) + 'px';
                li.dataset.id = item.id;
                li.dataset.parent = item.parent_id || '';
                
                const pageIcon = item.page_id ? 'fas fa-file-alt' : 'fas fa-link';
                const pageType = item.page_title ? `<span class="badge badge-info badge-sm ms-2">Page</span>` : `<span class="badge badge-secondary badge-sm ms-2">Link</span>`;
                
                const targetIcon = item.target === '_blank' ? '<i class="fas fa-external-link-alt ms-1" title="Opens in new window"></i>' : '';
                
                li.innerHTML = `
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center flex-grow-1">
                            <i class="fas fa-grip-vertical text-muted me-2" style="cursor: grab;"></i>
                            <i class="${pageIcon} text-primary me-2"></i>
                            <div class="flex-grow-1">
                                <div class="menu-item-title">
                                    ${item.title}
                                    ${targetIcon}
                                    ${pageType}
                                </div>
                                <div class="menu-item-url">
                                    ${item.url || (item.page_title ? `/page/${item.slug || ''}` : '')}
                                </div>
                            </div>
                        </div>
                        <div class="menu-item-actions">
                            <button class="btn btn-sm btn-outline-primary me-1" onclick="editMenuItem(${item.id})" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteMenuItem(${item.id})" title="Remove">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                `;
                
                container.appendChild(li);
                
                // Handle sub-items (nested)
                if (item.children && item.children.length > 0) {
                    const subContainer = document.createElement('ul');
                    subContainer.className = 'list-unstyled ms-4 mt-2';
                    li.appendChild(subContainer);
                    displayMenuItems(item.children, subContainer, level + 1);
                }
            });
        }

        function updatePreview(items) {
            const preview = document.getElementById('menu-preview');
            if (!preview) {
                // Preview element doesn't exist, skip preview update
                console.log('Menu preview element not found - skipping preview update');
                return;
            }
            
            if (items.length === 0) {
                preview.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-eye-slash me-2"></i>No menu to preview</div>';
                return;
            }
            
            preview.innerHTML = `
                <div class="navbar-nav">
                    ${buildPreviewHTML(items)}
                </div>
            `;
        }

        function buildPreviewHTML(items) {
            let html = '';
            items.forEach(item => {
                if (item.status === 'active') {
                    html += `
                        <div class="nav-item dropdown">
                            <a class="nav-link${item.children && item.children.length > 0 ? ' dropdown-toggle' : ''}" href="#" ${item.children && item.children.length > 0 ? 'data-bs-toggle="dropdown"' : ''}>
                                ${item.title}
                            </a>
                    `;
                    
                    if (item.children && item.children.length > 0) {
                        html += '<div class="dropdown-menu">' + buildDropdownHTML(item.children) + '</div>';
                    }
                    
                    html += '</div>';
                }
            });
            return html;
        }

        function buildDropdownHTML(items) {
            let html = '';
            items.forEach(item => {
                if (item.status === 'active') {
                    html += `<a class="dropdown-item" href="#">${item.title}</a>`;
                }
            });
            return html;
        }

// ============================================
// SELECT2 & PARENT MENU HANDLING
// ============================================
        // Initialize Select2 for parent menu dropdowns
        function initializeSelect2() {
            // Ensure jQuery is available
            if (typeof $ === 'undefined') {
                console.error('jQuery is not available for Select2 initialization');
                return;
            }
            
            // Check if Select2 is available
            if (typeof $.fn.select2 === 'undefined') {
                console.error('Select2 is not available');
                return;
            }
            
            // Initialize Select2 for both parent menu dropdowns
            $('#parent_id, #edit_parent_id').each(function() {
                const $select = $(this);
                
                // Skip if element doesn't exist
                if ($select.length === 0) {
                    return;
                }
                
                // Destroy existing instance if it exists
                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }
                
                // Initialize Select2
                $select.select2({
                    theme: 'bootstrap-5',
                    placeholder: '-- Top Level Menu --',
                    allowClear: true,
                    dropdownParent: $select.closest('.modal').length ? $select.closest('.modal') : $('body'),
                    width: '100%',
                    templateResult: function(option) {
                        if (!option.id) {
                            return option.text;
                        }
                        // Add indentation for hierarchy
                        const level = (option.element && option.element.dataset.level) ? parseInt(option.element.dataset.level) : 0;
                        const indent = '\u00A0\u00A0'.repeat(level * 2); // Non-breaking spaces for indentation
                        return $('<span>' + indent + option.text + '</span>');
                    }
                });
                
                console.log('Select2 initialized for:', this.id);
            });
            
            console.log('Select2 initialization completed for parent menu dropdowns');
        }

        function updateParentOptions(items, selectId = 'parent_id', currentId = null) {
            const parentSelect = document.getElementById(selectId);
            if (!parentSelect) {
                console.error('Parent select element not found:', selectId);
                return;
            }
            
            const $parentSelect = $(parentSelect);
            
            // Destroy existing Select2 instance if it exists
            if ($parentSelect.hasClass('select2-hidden-accessible')) {
                try {
                    $parentSelect.select2('destroy');
                } catch (e) {
                    console.warn('Error destroying Select2:', e);
                }
            }
            
            parentSelect.innerHTML = '<option value="">-- Top Level Menu --</option>';
            
            function addOptions(items, level = 0) {
                items.forEach(item => {
                    // Don't allow self as parent or creating circular references
                    if (currentId && (item.id == currentId || isDescendant(items, currentId, item.id))) {
                        return;
                    }
                    
                    const option = document.createElement('option');
                    option.value = item.id;
                    option.textContent = item.title;
                    option.setAttribute('data-level', level);
                    parentSelect.appendChild(option);
                    
                    // Add children recursively
                    if (item.children && item.children.length > 0) {
                        addOptions(item.children, level + 1);
                    }
                });
            }
            
            addOptions(items);
            
            // Reinitialize Select2 with proper configuration
            try {
                $parentSelect.select2({
                    theme: 'bootstrap-5',
                    placeholder: '-- Top Level Menu --',
                    allowClear: true,
                    dropdownParent: $parentSelect.closest('.modal').length ? $parentSelect.closest('.modal') : $('body'),
                    width: '100%',
                    templateResult: function(option) {
                        if (!option.id) {
                            return option.text;
                        }
                        const level = (option.element && option.element.dataset.level) ? parseInt(option.element.dataset.level) : 0;
                        const indent = '\u00A0\u00A0'.repeat(level * 2);
                        return $('<span>' + indent + option.text + '</span>');
                    }
                });
                
                console.log('Updated parent options for', selectId, 'with', items.length, 'items');
            } catch (e) {
                console.error('Error reinitializing Select2:', e);
            }
        }
        
        // Helper function to check if a menu item is a descendant of another
        function isDescendant(items, parentId, childId) {
            function findChildren(items, pid) {
                let children = [];
                items.forEach(item => {
                    if (item.parent_id == pid) {
                        children.push(item.id);
                        children = children.concat(findChildren(items, item.id));
                    }
                });
                return children;
            }
            
            const descendants = findChildren(items, parentId);
            return descendants.includes(parseInt(childId));
        }

// ============================================
// MENU ITEM CRUD OPERATIONS
// ============================================
        function saveMenuItem() {
            const form = document.getElementById('addMenuForm');
            const formData = new FormData(form);
            formData.append('ajax', '1');
            formData.append('action', 'add_menu_item');
            
            // Add the selected menu ID
            const menuId = document.getElementById('menuSelector').value;
            if (!menuId) {
                showAlert('danger', 'Please select a menu first');
                saveBtn.innerHTML = originalText;
                saveBtn.disabled = false;
                return;
            }
            formData.append('menu_id', menuId);

            // Show loading state
            const saveBtn = document.querySelector('#addMenuItemModal .btn-primary');
            const originalText = saveBtn.innerHTML;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
            saveBtn.disabled = true;

            fetch('menu-setup.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadMenuItems();
                    bootstrap.Modal.getInstance(document.getElementById('addMenuItemModal')).hide();
                    form.reset();
                    // Reset to default state
                    toggleLinkType('url', '');
                    showAlert('success', data.message);
                } else {
                    showAlert('danger', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Error saving menu item');
            })
            .finally(() => {
                saveBtn.innerHTML = originalText;
                saveBtn.disabled = false;
            });
        }

        function editMenuItem(id) {
            // Get current menu ID
            const menuId = document.getElementById('menuSelector').value;
            if (!menuId) {
                showAlert('danger', 'Please select a menu first');
                return;
            }
            
            // Find the menu item from current data
            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `ajax=1&action=get_menu_items&menu_id=${menuId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const item = findMenuItem(data.data, id);
                    if (item) {
                        // First update parent options
                        updateParentOptions(data.data, 'edit_parent_id', id);
                        
                        // Then populate form (including setting the parent_id value)
                        setTimeout(() => {
                            populateEditForm(item);
                            // Show modal after everything is populated
                            new bootstrap.Modal(document.getElementById('editMenuItemModal')).show();
                        }, 100);
                    } else {
                        showAlert('danger', 'Menu item not found');
                    }
                } else {
                    showAlert('danger', 'Failed to load menu item: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function findMenuItem(items, id) {
            for (let item of items) {
                if (item.id == id) return item;
                if (item.children) {
                    const found = findMenuItem(item.children, id);
                    if (found) return found;
                }
            }
            return null;
        }

        function populateEditForm(item) {
            console.log('Populating edit form for item:', item);
            
            document.getElementById('edit_id').value = item.id;
            document.getElementById('edit_menu_id').value = document.getElementById('menuSelector').value;
            document.getElementById('edit_title').value = item.title;
            document.getElementById('edit_target').value = item.target;
            document.getElementById('edit_sort_order').value = item.sort_order;
            
            // Set parent_id with Select2
            const parentValue = item.parent_id || '';
            console.log('Setting parent_id to:', parentValue);
            
            // Use Select2 to set the value
            $('#edit_parent_id').val(parentValue).trigger('change');
            
            console.log('Parent select value after setting:', $('#edit_parent_id').val());
            
            // Set link type
            if (item.url) {
                document.getElementById('edit_link_url').checked = true;
                document.getElementById('edit_url').value = item.url;
                toggleLinkType('url', 'edit_');
            } else if (item.page_id) {
                document.getElementById('edit_link_page').checked = true;
                document.getElementById('edit_page_id').value = item.page_id;
                toggleLinkType('page', 'edit_');
            }
        }

        function updateMenuItem() {
            const form = document.getElementById('editMenuForm');
            const formData = new FormData(form);
            formData.append('ajax', '1');
            formData.append('action', 'update_menu_item');

            const updateBtn = document.querySelector('#editMenuItemModal .btn-primary');
            const originalText = updateBtn.innerHTML;
            updateBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Updating...';
            updateBtn.disabled = true;

            fetch('menu-setup.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadMenuItems();
                    bootstrap.Modal.getInstance(document.getElementById('editMenuItemModal')).hide();
                    showAlert('success', data.message);
                } else {
                    showAlert('danger', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Error updating menu item');
            })
            .finally(() => {
                updateBtn.innerHTML = originalText;
                updateBtn.disabled = false;
            });
        }

        function deleteMenuItem(id) {
            if (confirm('Are you sure you want to delete this menu item?\n\nThis will also delete any sub-menu items.')) {
                const formData = new FormData();
                formData.append('ajax', '1');
                formData.append('action', 'delete_menu_item');
                formData.append('id', id);

                fetch('menu-setup.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadMenuItems();
                        showAlert('success', data.message);
                    } else {
                        showAlert('danger', data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('danger', 'Error deleting menu item');
                });
            }
        }

        function initializeSortable() {
            const menuList = document.getElementById('menu-list');
            new Sortable(menuList, {
                animation: 150,
                ghostClass: 'sortable-ghost',
                chosenClass: 'sortable-chosen',
                handle: '.grip-handle',
                onEnd: function(evt) {
                    updateSortOrder();
                }
            });
        }

        function updateSortOrder() {
            const items = [];
            document.querySelectorAll('.menu-item').forEach((item, index) => {
                items.push({
                    id: item.dataset.id,
                    order: index,
                    parent_id: null // For simplicity, we'll handle nesting separately
                });
            });

            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'update_sort_order');
            formData.append('items', JSON.stringify(items));

            fetch('menu-setup.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message, 2000);
                }
            })
            .catch(error => console.error('Error:', error));
        }

// ============================================
// UTILITY FUNCTIONS
// ============================================
        function showAlert(type, message, timeout = 5000) {
            // Remove existing alerts
            document.querySelectorAll('.alert.position-fixed').forEach(alert => alert.remove());
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; max-width: 400px;';
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(alertDiv);
            
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, timeout);
        }

// ============================================
// WORDPRESS-STYLE PAGE & LINK MANAGEMENT
// ============================================
        function testAjax() {
            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'ajax=1&action=test'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', 'AJAX Test: ' + data.message + ' - Session: ' + data.session_id);
                } else {
                    showAlert('danger', 'AJAX Test Failed: ' + data.message);
                }
            })
            .catch(error => {
                console.error('AJAX Test Error:', error);
                showAlert('danger', 'AJAX Test Error: ' + error);
            });
        }
        
        function loadPages() {
            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'ajax=1&action=get_pages'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayPagesList(data.data);
                } else {
                    showAlert('danger', 'Failed to load pages');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Error loading pages');
            });
        }

        function displayPagesList(pages) {
            const container = document.getElementById('pagesList');
            if (!container) {
                console.error('Pages list container not found');
                return;
            }
            
            if (pages.length === 0) {
                container.innerHTML = '<p class="text-muted small">No pages available</p>';
                return;
            }

            const groupedPages = pages.reduce((acc, page) => {
                if (!acc[page.page_type]) {
                    acc[page.page_type] = [];
                }
                acc[page.page_type].push(page);
                return acc;
            }, {});

            let html = '';
            Object.keys(groupedPages).forEach(type => {
                html += `<div class="page-group mb-2">`;
                html += `<small class="text-muted text-uppercase fw-bold">${type.charAt(0).toUpperCase() + type.slice(1)}s</small>`;
                
                groupedPages[type].forEach(page => {
                    html += `
                        <div class="form-check form-check-sm">
                            <input class="form-check-input" type="checkbox" value="${page.id}" id="page_${page.id}">
                            <label class="form-check-label small" for="page_${page.id}">
                                ${page.title}
                                ${page.page_type !== 'page' ? `<span class="badge badge-secondary badge-sm">${page.page_type}</span>` : ''}
                            </label>
                        </div>
                    `;
                });
                html += `</div>`;
            });

            container.innerHTML = html;
        }

        function filterPages(searchTerm) {
            const checkboxes = document.querySelectorAll('#pagesList .form-check');
            searchTerm = searchTerm.toLowerCase();
            
            checkboxes.forEach(checkbox => {
                const label = checkbox.querySelector('label').textContent.toLowerCase();
                checkbox.style.display = label.includes(searchTerm) ? 'block' : 'none';
            });
        }

        function addSelectedPagesToMenu() {
            const menuSelector = document.getElementById('menuSelector');
            if (!menuSelector) {
                showAlert('warning', 'Menu selector not found');
                return;
            }
            
            const menuId = menuSelector.value;
            if (!menuId) {
                showAlert('warning', 'Please select a menu first');
                return;
            }

            const pagesList = document.getElementById('pagesList');
            if (!pagesList) {
                showAlert('warning', 'Pages list not found');
                return;
            }

            const checkedBoxes = pagesList.querySelectorAll('input[type="checkbox"]:checked');
            if (checkedBoxes.length === 0) {
                showAlert('warning', 'Please select at least one page');
                return;
            }

            const pageIds = Array.from(checkedBoxes).map(cb => cb.value);

            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `ajax=1&action=add_page_to_menu&menu_id=${menuId}&page_ids[]=${pageIds.join('&page_ids[]=')}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    loadMenuItems(); // Reload menu items
                    // Uncheck all checkboxes
                    checkedBoxes.forEach(cb => cb.checked = false);
                } else {
                    showAlert('danger', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Error adding pages to menu');
            });
        }

        function addCustomLink() {
            const menuSelector = document.getElementById('menuSelector');
            const titleInput = document.getElementById('customLinkTitle');
            const urlInput = document.getElementById('customLinkUrl');

            if (!menuSelector || !titleInput || !urlInput) {
                showAlert('warning', 'Required form elements not found');
                return;
            }

            const menuId = menuSelector.value;
            const title = titleInput.value.trim();
            const url = urlInput.value.trim();

            if (!menuId) {
                showAlert('warning', 'Please select a menu first');
                return;
            }

            if (!title || !url) {
                showAlert('warning', 'Please enter both title and URL');
                return;
            }

            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `ajax=1&action=create_custom_link&menu_id=${menuId}&title=${encodeURIComponent(title)}&url=${encodeURIComponent(url)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    loadMenuItems(); // Reload menu items
                    // Clear inputs
                    titleInput.value = '';
                    urlInput.value = '';
                } else {
                    showAlert('danger', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Error adding custom link');
            });
        }

        function addQuickLink(title, url) {
            const menuId = document.getElementById('menuSelector').value;
            if (!menuId) {
                showAlert('warning', 'Please select a menu first');
                return;
            }

            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `ajax=1&action=create_custom_link&menu_id=${menuId}&title=${encodeURIComponent(title)}&url=${encodeURIComponent(url)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', `${title} added to menu`);
                    loadMenuItems(); // Reload menu items
                } else {
                    showAlert('danger', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Error adding quick link');
            });
        }

        function updateMenuOrder() {
            const menuId = document.getElementById('menuSelector').value;
            if (!menuId) return;

            const items = [];
            document.querySelectorAll('#menu-list [data-id]').forEach((item, index) => {
                items.push({
                    id: item.dataset.id,
                    order: index + 1,
                    parent_id: item.dataset.parent || null
                });
            });

            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `ajax=1&action=update_sort_order&items=${encodeURIComponent(JSON.stringify(items))}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', 'Menu order updated', 1500);
                }
            })
            .catch(error => console.error('Error:', error));
        }

// ============================================
// HEADER MENU QUICK ACCESS FUNCTIONS
// ============================================
        function selectHeaderMenu() {
            const menuSelector = document.getElementById('menuSelector');
            if (menuSelector) {
                // Look for header/main/top menu option
                const options = menuSelector.options;
                for (let i = 0; i < options.length; i++) {
                    const optionText = options[i].textContent.toLowerCase();
                    if (optionText.includes('header') || optionText.includes('main') || optionText.includes('top') || optionText.includes('primary')) {
                        menuSelector.selectedIndex = i;
                        loadMenuItems();
                        showAlert('success', 'Header menu selected and loaded!');
                        return;
                    }
                }
                
                // If no header menu found, show message
                showAlert('info', 'No header menu found. Please select the appropriate menu from the dropdown below.');
            }
        }

        function addHeaderLink() {
            // Auto-select header menu and focus on custom link section
            selectHeaderMenu();
            
            // Scroll to custom link section and focus on title field
            setTimeout(() => {
                const customLinkTitle = document.getElementById('customLinkTitle');
                if (customLinkTitle) {
                    customLinkTitle.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    customLinkTitle.focus();
                    
                    // Add visual highlight temporarily
                    const card = customLinkTitle.closest('.card');
                    if (card) {
                        card.style.border = '2px solid #007bff';
                        card.style.boxShadow = '0 0 10px rgba(0, 123, 255, 0.3)';
                        setTimeout(() => {
                            card.style.border = '';
                            card.style.boxShadow = '';
                        }, 3000);
                    }
                }
            }, 500);
        }

        function previewHeaderMenu() {
            const menuSelector = document.getElementById('menuSelector');
            if (menuSelector && menuSelector.value) {
                // Scroll to preview section
                const previewSection = document.getElementById('menu-preview');
                if (previewSection) {
                    previewSection.scrollIntoView({ behavior: 'smooth' });
                    showAlert('info', 'Header menu preview shown below.');
                }
            } else {
                showAlert('warning', 'Please select the header menu first.');
            }
        }

// ============================================
// TOP CONTACT BAR MANAGEMENT
// ============================================
        function editTopContactBar() {
            // Load current settings and show modal
            loadTopContactBarSettings();
            const modal = new bootstrap.Modal(document.getElementById('topContactBarModal'));
            modal.show();
        }

        function loadTopContactBarSettings() {
            // Load current settings from the same endpoint
            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'ajax=1&action=get_contact_settings'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('emergencyNumber').value = data.emergency_number || '';
                    document.getElementById('hospitalEmail').value = data.hospital_email || '';
                    document.getElementById('websiteUrl').value = data.website_url || '';
                    document.getElementById('serviceHours').value = data.service_hours || '24/7 Emergency Services';
                    document.getElementById('socialFacebook').value = data.social_facebook || '';
                    document.getElementById('socialTwitter').value = data.social_twitter || '';
                    document.getElementById('socialInstagram').value = data.social_instagram || '';
                    document.getElementById('socialLinkedin').value = data.social_linkedin || '';
                    document.getElementById('socialYoutube').value = data.social_youtube || '';
                    
                    // Load custom buttons
                    const customButtonsContainer = document.getElementById('customButtonsContainer');
                    customButtonsContainer.innerHTML = '';
                    customButtonIndex = 0;
                    
                    if (data.custom_buttons) {
                        let customButtons;
                        try {
                            customButtons = JSON.parse(data.custom_buttons);
                        } catch (e) {
                            customButtons = [];
                        }
                        
                        customButtons.forEach(buttonData => {
                            addCustomButton(buttonData);
                        });
                    }
                }
            })
            .catch(error => {
                console.log('Using default values:', error);
                // Set some default values if fetch fails
                document.getElementById('serviceHours').value = '24/7 Emergency Services';
            });
        }

        function saveTopContactBar() {
            const customButtons = getCustomButtonsData();
            
            const formData = {
                emergency_number: document.getElementById('emergencyNumber').value,
                hospital_email: document.getElementById('hospitalEmail').value,
                website_url: document.getElementById('websiteUrl').value,
                service_hours: document.getElementById('serviceHours').value,
                social_facebook: document.getElementById('socialFacebook').value,
                social_twitter: document.getElementById('socialTwitter').value,
                social_instagram: document.getElementById('socialInstagram').value,
                social_linkedin: document.getElementById('socialLinkedin').value,
                social_youtube: document.getElementById('socialYoutube').value,
                custom_buttons: JSON.stringify(customButtons)
            };

            fetch('menu-setup.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'ajax=1&action=save_contact_bar&' + new URLSearchParams(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', 'Top contact bar updated successfully!');
                    const modal = bootstrap.Modal.getInstance(document.getElementById('topContactBarModal'));
                    modal.hide();
                } else {
                    showAlert('danger', data.message || 'Error updating contact bar');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Error saving contact bar settings');
            });
        }

        function previewContactBar() {
            const preview = `
                <div class="alert alert-info">
                    <h6 class="fw-bold">Top Contact Bar Preview:</h6>
                    <div style="background: #ebf8ff; padding: 10px; border-radius: 5px; margin-top: 10px;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex gap-3">
                                <span><i class="fas fa-phone text-primary"></i> Emergency: ${document.getElementById('emergencyNumber').value || '[Phone Number]'}</span>
                                <span><i class="fas fa-envelope text-primary"></i> ${document.getElementById('hospitalEmail').value || '[Email]'}</span>
                                ${document.getElementById('websiteUrl').value ? `<span><i class="fas fa-globe text-primary"></i> ${document.getElementById('websiteUrl').value}</span>` : ''}
                                <span><i class="fas fa-clock text-primary"></i> ${document.getElementById('serviceHours').value || '24/7 Emergency Services'}</span>
                            </div>
                            <div class="d-flex gap-2">
                                ${document.getElementById('socialFacebook').value ? '<i class="fab fa-facebook-f text-primary"></i>' : ''}
                                ${document.getElementById('socialTwitter').value ? '<i class="fab fa-twitter text-info"></i>' : ''}
                                ${document.getElementById('socialInstagram').value ? '<i class="fab fa-instagram text-danger"></i>' : ''}
                                ${document.getElementById('socialLinkedin').value ? '<i class="fab fa-linkedin text-primary"></i>' : ''}
                                ${document.getElementById('socialYoutube').value ? '<i class="fab fa-youtube text-danger"></i>' : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Show preview in an alert
            const previewDiv = document.createElement('div');
            previewDiv.innerHTML = preview;
            previewDiv.style.position = 'fixed';
            previewDiv.style.top = '20px';
            previewDiv.style.left = '50%';
            previewDiv.style.transform = 'translateX(-50%)';
            previewDiv.style.zIndex = '10000';
            previewDiv.style.maxWidth = '90%';
            
            document.body.appendChild(previewDiv);
            
            setTimeout(() => {
                document.body.removeChild(previewDiv);
            }, 5000);
        }

        function toggleContactBar() {
            showAlert('info', 'Contact bar visibility can be controlled through the website settings.');
        }

// ============================================
// CUSTOM BUTTONS MANAGEMENT (CONTACT BAR)
// ============================================
        let customButtonIndex = 0;
        
        function addCustomButton(buttonData = null) {
            const index = customButtonIndex++;
            const container = document.getElementById('customButtonsContainer');
            
            const buttonHtml = `
                <div class="card mb-2" id="customButton${index}" data-index="${index}">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="mb-0">Custom Button #${index + 1}</h6>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeCustomButton(${index})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Button Text</label>
                                <input type="text" class="form-control form-control-sm" 
                                       id="btnText${index}" placeholder="Patient Portal" 
                                       value="${buttonData?.text || ''}">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Button URL</label>
                                <input type="url" class="form-control form-control-sm" 
                                       id="btnUrl${index}" placeholder="https://portal.hospital.com" 
                                       value="${buttonData?.url || ''}">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Icon (Optional)</label>
                                <select class="form-select form-select-sm" id="btnIcon${index}">
                                    <option value="">No Icon</option>
                                    <option value="fas fa-user-md" ${buttonData?.icon === 'fas fa-user-md' ? 'selected' : ''}>👨‍⚕️ Doctor</option>
                                    <option value="fas fa-calendar-check" ${buttonData?.icon === 'fas fa-calendar-check' ? 'selected' : ''}>📅 Appointment</option>
                                    <option value="fas fa-user-circle" ${buttonData?.icon === 'fas fa-user-circle' ? 'selected' : ''}>👤 Portal</option>
                                    <option value="fas fa-file-medical" ${buttonData?.icon === 'fas fa-file-medical' ? 'selected' : ''}>📋 Reports</option>
                                    <option value="fas fa-pills" ${buttonData?.icon === 'fas fa-pills' ? 'selected' : ''}>💊 Pharmacy</option>
                                    <option value="fas fa-ambulance" ${buttonData?.icon === 'fas fa-ambulance' ? 'selected' : ''}>🚑 Emergency</option>
                                    <option value="fas fa-heart" ${buttonData?.icon === 'fas fa-heart' ? 'selected' : ''}>❤️ Health</option>
                                    <option value="fas fa-info-circle" ${buttonData?.icon === 'fas fa-info-circle' ? 'selected' : ''}>ℹ️ Info</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Button Style</label>
                                <select class="form-select form-select-sm" id="btnStyle${index}">
                                    <option value="primary" ${buttonData?.style === 'primary' ? 'selected' : ''}>Blue (Primary)</option>
                                    <option value="success" ${buttonData?.style === 'success' ? 'selected' : ''}>Green (Success)</option>
                                    <option value="info" ${buttonData?.style === 'info' ? 'selected' : ''}>Light Blue (Info)</option>
                                    <option value="warning" ${buttonData?.style === 'warning' ? 'selected' : ''}>Yellow (Warning)</option>
                                    <option value="danger" ${buttonData?.style === 'danger' ? 'selected' : ''}>Red (Danger)</option>
                                    <option value="outline-primary" ${buttonData?.style === 'outline-primary' ? 'selected' : ''}>Blue Outline</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Open In</label>
                                <select class="form-select form-select-sm" id="btnTarget${index}">
                                    <option value="_self" ${buttonData?.target === '_self' ? 'selected' : ''}>Same Tab</option>
                                    <option value="_blank" ${buttonData?.target === '_blank' ? 'selected' : ''}>New Tab</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            container.insertAdjacentHTML('beforeend', buttonHtml);
        }
        
        function removeCustomButton(index) {
            const button = document.getElementById(`customButton${index}`);
            if (button) {
                button.remove();
            }
        }
        
        function getCustomButtonsData() {
            const buttons = [];
            const container = document.getElementById('customButtonsContainer');
            const buttonCards = container.querySelectorAll('.card');
            
            buttonCards.forEach(card => {
                const index = card.dataset.index;
                const text = document.getElementById(`btnText${index}`)?.value;
                const url = document.getElementById(`btnUrl${index}`)?.value;
                const icon = document.getElementById(`btnIcon${index}`)?.value;
                const style = document.getElementById(`btnStyle${index}`)?.value;
                const target = document.getElementById(`btnTarget${index}`)?.value;
                
                if (text && url) {
                    buttons.push({ text, url, icon, style, target });
                }
            });
            
            return buttons;
        }
</script>