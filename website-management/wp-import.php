<?php
/**
 * Standalone WordPress to MyMediQ Import Script
 * Imports departments, services, and pages from wpbmcth database to bmclive
 */

session_start();

// Database configurations
$bmclive_config = [
    'host' => 'localhost',
    'dbname' => 'bmclive',
    'username' => 'root',
    'password' => ''
];

$wpbmcth_config = [
    'host' => 'localhost',
    'dbname' => 'wpbmcth',
    'username' => 'root',
    'password' => ''
];

// Connect to databases
try {
    $socket_path = '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock';
    
    if (file_exists($socket_path)) {
        $pdo = new PDO("mysql:unix_socket={$socket_path};dbname={$bmclive_config['dbname']};charset=utf8mb4", 
            $bmclive_config['username'], $bmclive_config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        
        $wp_pdo = new PDO("mysql:unix_socket={$socket_path};dbname={$wpbmcth_config['dbname']};charset=utf8mb4", 
            $wpbmcth_config['username'], $wpbmcth_config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    } else {
        $pdo = new PDO("mysql:host={$bmclive_config['host']};dbname={$bmclive_config['dbname']};charset=utf8mb4", 
            $bmclive_config['username'], $bmclive_config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        
        $wp_pdo = new PDO("mysql:host={$wpbmcth_config['host']};dbname={$wpbmcth_config['dbname']};charset=utf8mb4", 
            $wpbmcth_config['username'], $wpbmcth_config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    }
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$messages = [];
$errors = [];

// Handle import actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'import_departments') {
        $selected = $_POST['departments'] ?? [];
        foreach ($selected as $wp_id) {
            try {
                $stmt = $wp_pdo->prepare("SELECT post_title, post_name, post_content FROM wp3k_posts WHERE ID = ?");
                $stmt->execute([$wp_id]);
                $wp_page = $stmt->fetch();
                
                if ($wp_page) {
                    $dept_name = $wp_page['post_title'];
                    $slug = $wp_page['post_name'];
                    $content = strip_tags(preg_replace('/<style[^>]*>.*?<\/style>/s', '', $wp_page['post_content']));
                    $content = trim(preg_replace('/\s+/', ' ', $content));
                    
                    $check = $pdo->prepare("SELECT id FROM website_pages WHERE slug = ?");
                    $check->execute([$slug]);
                    
                    if (!$check->fetch()) {
                        $insert = $pdo->prepare("INSERT INTO website_pages (title, slug, page_type, template, content, status, created_at) VALUES (?, ?, 'department', 'department', ?, 'active', NOW())");
                        $insert->execute([$dept_name, $slug, $content]);
                        $page_id = $pdo->lastInsertId();
                        
                        $content_stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?)");
                        $content_stmt->execute([$page_id, 'dept_name', $dept_name, 'text']);
                        if (!empty($content)) {
                            $content_stmt->execute([$page_id, 'dept_description', $content, 'textarea']);
                        }
                        $messages[] = "✓ Imported: $dept_name";
                    } else {
                        $errors[] = "⊘ Skipped (exists): $dept_name";
                    }
                }
            } catch (Exception $e) {
                $errors[] = "✗ Error: " . $e->getMessage();
            }
        }
    }
    
    if ($action === 'import_services') {
        $selected = $_POST['services'] ?? [];
        foreach ($selected as $wp_id) {
            try {
                $stmt = $wp_pdo->prepare("SELECT post_title, post_name, post_content FROM wp3k_posts WHERE ID = ?");
                $stmt->execute([$wp_id]);
                $wp_page = $stmt->fetch();
                
                if ($wp_page) {
                    $service_name = $wp_page['post_title'];
                    $slug = $wp_page['post_name'];
                    $content = strip_tags(preg_replace('/<style[^>]*>.*?<\/style>/s', '', $wp_page['post_content']));
                    $content = trim(preg_replace('/\s+/', ' ', $content));
                    
                    $check = $pdo->prepare("SELECT id FROM website_pages WHERE slug = ?");
                    $check->execute([$slug]);
                    
                    if (!$check->fetch()) {
                        $insert = $pdo->prepare("INSERT INTO website_pages (title, slug, page_type, template, content, status, created_at) VALUES (?, ?, 'service', 'service', ?, 'active', NOW())");
                        $insert->execute([$service_name, $slug, $content]);
                        $page_id = $pdo->lastInsertId();
                        
                        $content_stmt = $pdo->prepare("INSERT INTO page_contents (page_id, field_name, field_value, field_type) VALUES (?, ?, ?, ?)");
                        $content_stmt->execute([$page_id, 'service_name', $service_name, 'text']);
                        if (!empty($content)) {
                            $content_stmt->execute([$page_id, 'service_description', $content, 'textarea']);
                        }
                        $messages[] = "✓ Imported: $service_name";
                    } else {
                        $errors[] = "⊘ Skipped (exists): $service_name";
                    }
                }
            } catch (Exception $e) {
                $errors[] = "✗ Error: " . $e->getMessage();
            }
        }
    }
    
    if ($action === 'import_pages') {
        $selected = $_POST['pages'] ?? [];
        foreach ($selected as $wp_id) {
            try {
                $stmt = $wp_pdo->prepare("SELECT post_title, post_name, post_content FROM wp3k_posts WHERE ID = ?");
                $stmt->execute([$wp_id]);
                $wp_page = $stmt->fetch();
                
                if ($wp_page) {
                    $page_title = $wp_page['post_title'];
                    $slug = $wp_page['post_name'];
                    $content = strip_tags(preg_replace('/<style[^>]*>.*?<\/style>/s', '', $wp_page['post_content']));
                    $content = trim(preg_replace('/\s+/', ' ', $content));
                    
                    $check = $pdo->prepare("SELECT id FROM website_pages WHERE slug = ?");
                    $check->execute([$slug]);
                    
                    if (!$check->fetch()) {
                        $insert = $pdo->prepare("INSERT INTO website_pages (title, slug, page_type, template, content, status, created_at) VALUES (?, ?, 'page', 'default', ?, 'active', NOW())");
                        $insert->execute([$page_title, $slug, $content]);
                        $messages[] = "✓ Imported: $page_title";
                    } else {
                        $errors[] = "⊘ Skipped (exists): $page_title";
                    }
                }
            } catch (Exception $e) {
                $errors[] = "✗ Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch WordPress data
$wp_departments = $wp_pdo->query("
    SELECT p.ID, p.post_title, p.post_name 
    FROM wp3k_posts p 
    WHERE p.post_type = 'page' AND p.post_status = 'publish' 
    AND (p.post_parent = 2711 OR p.post_title LIKE 'DEPARTMENT OF%')
    ORDER BY p.post_title
")->fetchAll();

$wp_services = $wp_pdo->query("
    SELECT p.ID, p.post_title, p.post_name 
    FROM wp3k_posts p 
    LEFT JOIN wp3k_posts parent ON p.post_parent = parent.ID
    WHERE p.post_type = 'page' AND p.post_status = 'publish' 
    AND (p.post_parent = 17609 OR parent.post_parent = 17609)
    ORDER BY p.post_title
")->fetchAll();

$wp_pages = $wp_pdo->query("
    SELECT p.ID, p.post_title, p.post_name, IFNULL(parent.post_title, '-') as parent_name
    FROM wp3k_posts p 
    LEFT JOIN wp3k_posts parent ON p.post_parent = parent.ID
    WHERE p.post_type = 'page' AND p.post_status = 'publish' 
    AND p.post_parent NOT IN (2711, 17609)
    AND p.post_title NOT LIKE 'DEPARTMENT OF%'
    AND p.ID NOT IN (SELECT ID FROM wp3k_posts WHERE post_parent IN (SELECT ID FROM wp3k_posts WHERE post_parent = 17609))
    ORDER BY p.post_title
")->fetchAll();

$existing_slugs = $pdo->query("SELECT slug FROM website_pages")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WordPress Import Tool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fa; padding: 20px; }
        .card-header { font-weight: 600; }
        .scroll-list { max-height: 400px; overflow-y: auto; }
        .badge-exists { background: #6c757d; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fab fa-wordpress text-primary me-2"></i>WordPress Import Tool</h2>
                <p class="text-muted mb-0">Import from <strong>wpbmcth</strong> → <strong>bmclive</strong></p>
            </div>
            <a href="page-management.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Pages
            </a>
        </div>

        <?php if (!empty($messages)): ?>
            <div class="alert alert-success">
                <h6><i class="fas fa-check-circle me-2"></i>Import Results</h6>
                <?php foreach ($messages as $msg): ?><div><?= htmlspecialchars($msg) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-warning">
                <h6><i class="fas fa-exclamation-triangle me-2"></i>Notices</h6>
                <?php foreach ($errors as $err): ?><div><?= htmlspecialchars($err) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Departments -->
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-building me-2"></i>Departments (<?= count($wp_departments) ?>)
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="import_departments">
                            <button type="button" class="btn btn-sm btn-outline-primary mb-3" onclick="toggleAll('dept')">Select All</button>
                            <div class="scroll-list">
                                <?php foreach ($wp_departments as $dept): ?>
                                    <?php $exists = in_array($dept['post_name'], $existing_slugs); ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input dept-check" type="checkbox" name="departments[]" 
                                               value="<?= $dept['ID'] ?>" id="dept_<?= $dept['ID'] ?>" <?= $exists ? 'disabled' : '' ?>>
                                        <label class="form-check-label <?= $exists ? 'text-muted' : '' ?>" for="dept_<?= $dept['ID'] ?>">
                                            <?= htmlspecialchars($dept['post_title']) ?>
                                            <?= $exists ? '<span class="badge bg-secondary ms-1">Exists</span>' : '' ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <hr>
                            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-download me-2"></i>Import Selected</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Services -->
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-success text-white">
                        <i class="fas fa-concierge-bell me-2"></i>Services (<?= count($wp_services) ?>)
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="import_services">
                            <button type="button" class="btn btn-sm btn-outline-success mb-3" onclick="toggleAll('service')">Select All</button>
                            <div class="scroll-list">
                                <?php foreach ($wp_services as $service): ?>
                                    <?php $exists = in_array($service['post_name'], $existing_slugs); ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input service-check" type="checkbox" name="services[]" 
                                               value="<?= $service['ID'] ?>" id="service_<?= $service['ID'] ?>" <?= $exists ? 'disabled' : '' ?>>
                                        <label class="form-check-label <?= $exists ? 'text-muted' : '' ?>" for="service_<?= $service['ID'] ?>">
                                            <?= htmlspecialchars($service['post_title']) ?>
                                            <?= $exists ? '<span class="badge bg-secondary ms-1">Exists</span>' : '' ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <hr>
                            <button type="submit" class="btn btn-success w-100"><i class="fas fa-download me-2"></i>Import Selected</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- General Pages -->
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-info text-white">
                        <i class="fas fa-file-alt me-2"></i>Pages (<?= count($wp_pages) ?>)
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="import_pages">
                            <button type="button" class="btn btn-sm btn-outline-info mb-3" onclick="toggleAll('page')">Select All</button>
                            <div class="scroll-list">
                                <?php foreach ($wp_pages as $page): ?>
                                    <?php $exists = in_array($page['post_name'], $existing_slugs); ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input page-check" type="checkbox" name="pages[]" 
                                               value="<?= $page['ID'] ?>" id="page_<?= $page['ID'] ?>" <?= $exists ? 'disabled' : '' ?>>
                                        <label class="form-check-label <?= $exists ? 'text-muted' : '' ?>" for="page_<?= $page['ID'] ?>">
                                            <?= htmlspecialchars($page['post_title']) ?>
                                            <?php if ($page['parent_name'] !== '-'): ?>
                                                <small class="text-muted">(<?= htmlspecialchars($page['parent_name']) ?>)</small>
                                            <?php endif; ?>
                                            <?= $exists ? '<span class="badge bg-secondary ms-1">Exists</span>' : '' ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <hr>
                            <button type="submit" class="btn btn-info w-100"><i class="fas fa-download me-2"></i>Import Selected</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function toggleAll(type) {
        const checkboxes = document.querySelectorAll(`.${type}-check:not(:disabled)`);
        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        checkboxes.forEach(cb => cb.checked = !allChecked);
    }
    </script>
</body>
</html>
