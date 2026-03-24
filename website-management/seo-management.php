<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check specific permission for SEO management
if (!hasPermission('website.access')) {
    header('HTTP/1.1 403 Forbidden');
    include '../403.php';
    exit;
}

// Get database connection
$pdo = getDatabaseConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_seo') {
        $page_id = (int)$_POST['page_id'];
        $seo_title = trim($_POST['seo_title'] ?? '');
        $seo_description = trim($_POST['seo_description'] ?? '');
        $seo_keywords = trim($_POST['seo_keywords'] ?? '');
        
        $stmt = $pdo->prepare("
            UPDATE website_pages 
            SET seo_title = ?, seo_description = ?, seo_keywords = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$seo_title, $seo_description, $seo_keywords, $page_id]);
        
        header("Location: seo-management.php?success=" . urlencode("SEO settings updated successfully for page ID $page_id!"));
        exit;
    }
    
    if ($action === 'bulk_update') {
        $updated = 0;
        foreach ($_POST['pages'] as $page_id => $seo_data) {
            if (!empty($seo_data['seo_title']) || !empty($seo_data['seo_description']) || !empty($seo_data['seo_keywords'])) {
                $stmt = $pdo->prepare("
                    UPDATE website_pages 
                    SET seo_title = ?, seo_description = ?, seo_keywords = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([
                    trim($seo_data['seo_title'] ?? ''),
                    trim($seo_data['seo_description'] ?? ''),
                    trim($seo_data['seo_keywords'] ?? ''),
                    (int)$page_id
                ]);
                $updated++;
            }
        }
        
        header("Location: seo-management.php?success=" . urlencode("$updated pages SEO settings updated successfully!"));
        exit;
    }
    
    if ($action === 'generate_seo') {
        $page_id = (int)$_POST['page_id'];
        
        // Get hospital name and address from database
        $settings_stmt = $pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name', 'hospital_address')");
        $settings_stmt->execute();
        $settings = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $hospital_name = $settings['hospital_name'] ?? 'Hospital';
        $hospital_location = $settings['hospital_address'] ?? '';
        // Extract city from address (usually after last comma or in parentheses)
        $location_city = '';
        if (!empty($hospital_location)) {
            if (preg_match('/,\s*([^,]+)$/', $hospital_location, $matches)) {
                $location_city = trim($matches[1]);
            } elseif (preg_match('/nepal/i', $hospital_location)) {
                $location_city = 'Nepal';
            }
        }
        
        // Get page details with content
        $stmt = $pdo->prepare("SELECT id, title, slug, page_type, excerpt, content FROM website_pages WHERE id = ?");
        $stmt->execute([$page_id]);
        $page = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($page) {
            // Get additional page content fields
            $content_stmt = $pdo->prepare("SELECT field_name, field_value FROM page_contents WHERE page_id = ?");
            $content_stmt->execute([$page_id]);
            $page_contents = $content_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            $page_type = $page['page_type'] ?? 'page';
            $title = $page['title'];
            $slug = $page['slug'];
            
            // Generate SEO based on page type
            switch ($page_type) {
                case 'department':
                    $dept_desc = $page_contents['dept_description'] ?? $page_contents['department_description'] ?? '';
                    $services = $page_contents['service_names'] ?? '';
                    
                    // SEO Title: "Cardiology Department - Expert Heart Care | Hospital Name"
                    $seo_title = $title . ' - Expert ' . str_replace(' Department', '', $title) . ' Care | ' . $hospital_name;
                    if (strlen($seo_title) > 60) {
                        $seo_title = $title . ' | ' . $hospital_name;
                    }
                    
                    // SEO Description
                    if (!empty($dept_desc)) {
                        $seo_description = substr(strip_tags($dept_desc), 0, 140);
                        $seo_description .= !empty($location_city) ? ' in ' . $location_city . '.' : '.';
                    } else {
                        $seo_description = "Expert $title providing comprehensive medical care with experienced specialists";
                        $seo_description .= !empty($location_city) ? " in $location_city." : ".";
                        $seo_description .= " Book appointment at $hospital_name.";
                    }
                    
                    // Keywords from services + department name
                    $keywords_arr = [strtolower(str_replace(' Department', '', $title))];
                    if (!empty($services)) {
                        $service_list = json_decode($services, true) ?: explode(',', $services);
                        foreach (array_slice($service_list, 0, 5) as $svc) {
                            $keywords_arr[] = strtolower(trim($svc));
                        }
                    }
                    $keywords_arr = array_merge($keywords_arr, ['department', 'specialist', 'treatment']);
                    if (!empty($location_city)) $keywords_arr[] = strtolower($location_city);
                    $keywords_arr[] = strtolower($hospital_name);
                    $keywords = implode(', ', array_unique($keywords_arr));
                    break;
                    
                case 'service':
                    $service_desc = $page_contents['service_description'] ?? '';
                    
                    // SEO Title: "Service Name - Professional Treatment | Hospital"
                    $seo_title = $title . ' - Professional Treatment | ' . $hospital_name;
                    if (strlen($seo_title) > 60) {
                        $seo_title = $title . ' | ' . $hospital_name;
                    }
                    
                    // Description
                    if (!empty($service_desc)) {
                        $seo_description = substr(strip_tags($service_desc), 0, 140);
                        $seo_description .= !empty($location_city) ? " Available at $hospital_name, $location_city." : " Available at $hospital_name.";
                    } else {
                        $seo_description = "Professional $title services with advanced technology and experienced medical staff at $hospital_name";
                        $seo_description .= !empty($location_city) ? ", $location_city." : ".";
                    }
                    
                    // Keywords
                    $keywords_arr = [strtolower($title), 'service', 'treatment', 'medical care'];
                    if (!empty($location_city)) $keywords_arr[] = strtolower($location_city);
                    $keywords_arr[] = strtolower($hospital_name);
                    $keywords = implode(', ', array_unique($keywords_arr));
                    break;
                    
                case 'doctor':
                    // Get doctor specialization if available
                    $specialization = $page_contents['specialization'] ?? $page_contents['doctor_specialization'] ?? '';
                    $qualification = $page_contents['qualification'] ?? $page_contents['doctor_qualification'] ?? '';
                    
                    // SEO Title: "Dr. Name - Cardiologist | Hospital Name"
                    $seo_title = $title;
                    if (!empty($specialization)) {
                        $seo_title .= ' - ' . $specialization;
                    }
                    $seo_title .= ' | ' . $hospital_name;
                    if (strlen($seo_title) > 60) {
                        $seo_title = $title . ' | ' . $hospital_name;
                    }
                    
                    // Description
                    $seo_description = "$title";
                    if (!empty($specialization)) {
                        $seo_description .= " is an experienced $specialization";
                    }
                    if (!empty($qualification)) {
                        $seo_description .= " ($qualification)";
                    }
                    $seo_description .= " at $hospital_name";
                    $seo_description .= !empty($location_city) ? ", $location_city." : ".";
                    $seo_description .= " Book appointment online.";
                    $seo_description = substr($seo_description, 0, 160);
                    
                    // Keywords
                    $keywords_arr = [strtolower($title)];
                    if (!empty($specialization)) $keywords_arr[] = strtolower($specialization);
                    $keywords_arr = array_merge($keywords_arr, ['doctor', 'specialist', 'appointment']);
                    if (!empty($location_city)) $keywords_arr[] = strtolower($location_city);
                    $keywords_arr[] = strtolower($hospital_name);
                    $keywords = implode(', ', array_unique($keywords_arr));
                    break;
                    
                case 'post':
                    // Blog/News post
                    $seo_title = $title . ' | ' . $hospital_name . ' News';
                    if (strlen($seo_title) > 60) {
                        $seo_title = substr($title, 0, 45) . '... | ' . $hospital_name;
                    }
                    
                    // Use excerpt or content for description
                    if (!empty($page['excerpt'])) {
                        $seo_description = substr(strip_tags($page['excerpt']), 0, 155) . '...';
                    } elseif (!empty($page['content'])) {
                        $seo_description = substr(strip_tags($page['content']), 0, 155) . '...';
                    } else {
                        $seo_description = "Read about $title and other health news from $hospital_name.";
                    }
                    
                    // Keywords from title words
                    $title_words = array_filter(explode(' ', strtolower($title)), function($w) {
                        return strlen($w) > 3 && !in_array($w, ['this', 'that', 'with', 'from', 'they', 'have', 'been', 'their']);
                    });
                    $keywords_arr = array_slice($title_words, 0, 5);
                    $keywords_arr = array_merge($keywords_arr, ['health news', 'medical article']);
                    $keywords_arr[] = strtolower($hospital_name);
                    $keywords = implode(', ', array_unique($keywords_arr));
                    break;
                    
                default: // Generic page
                    $seo_title = $title . ' | ' . $hospital_name;
                    
                    // Use excerpt, page_subtitle, or content
                    $page_subtitle = $page_contents['page_subtitle'] ?? '';
                    if (!empty($page['excerpt'])) {
                        $seo_description = substr(strip_tags($page['excerpt']), 0, 155) . '...';
                    } elseif (!empty($page_subtitle)) {
                        $seo_description = substr(strip_tags($page_subtitle), 0, 140) . " at $hospital_name.";
                    } elseif (!empty($page['content'])) {
                        $seo_description = substr(strip_tags($page['content']), 0, 140) . " | $hospital_name";
                    } else {
                        $seo_description = "Learn more about $title at $hospital_name. Quality healthcare services";
                        $seo_description .= !empty($location_city) ? " in $location_city." : ".";
                    }
                    
                    // Keywords from title
                    $title_words = array_filter(explode(' ', strtolower($title)), function($w) {
                        return strlen($w) > 3;
                    });
                    $keywords_arr = array_slice($title_words, 0, 4);
                    $keywords_arr = array_merge($keywords_arr, ['healthcare', 'hospital']);
                    if (!empty($location_city)) $keywords_arr[] = strtolower($location_city);
                    $keywords_arr[] = strtolower($hospital_name);
                    $keywords = implode(', ', array_unique($keywords_arr));
            }
            
            // Ensure description doesn't exceed 160 chars
            $seo_description = substr($seo_description, 0, 160);
            
            // Ensure title doesn't exceed 60 chars
            if (strlen($seo_title) > 60) {
                $seo_title = substr($seo_title, 0, 57) . '...';
            }
            
            $stmt = $pdo->prepare("
                UPDATE website_pages 
                SET seo_title = ?, seo_description = ?, seo_keywords = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$seo_title, $seo_description, $keywords, $page_id]);
            
            header("Location: seo-management.php?success=" . urlencode("SEO auto-generated for '{$page['title']}' ($page_type)!"));
        } else {
            header("Location: seo-management.php?error=" . urlencode("Page not found!"));
        }
        exit;
    }
    
    // Bulk generate SEO for all pages missing SEO
    if ($action === 'bulk_generate_seo') {
        // Get hospital name and address from database
        $settings_stmt = $pdo->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name', 'hospital_address')");
        $settings_stmt->execute();
        $settings = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $hospital_name = $settings['hospital_name'] ?? 'Hospital';
        $hospital_location = $settings['hospital_address'] ?? '';
        $location_city = '';
        if (!empty($hospital_location)) {
            if (preg_match('/,\s*([^,]+)$/', $hospital_location, $matches)) {
                $location_city = trim($matches[1]);
            }
        }
        
        // Get all pages missing SEO
        $stmt = $pdo->query("
            SELECT id, title, slug, page_type, excerpt, content 
            FROM website_pages 
            WHERE (seo_title IS NULL OR seo_title = '' OR seo_description IS NULL OR seo_description = '')
        ");
        $pages_to_update = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $updated_count = 0;
        foreach ($pages_to_update as $page) {
            // Get page contents
            $content_stmt = $pdo->prepare("SELECT field_name, field_value FROM page_contents WHERE page_id = ?");
            $content_stmt->execute([$page['id']]);
            $page_contents = $content_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            $page_type = $page['page_type'] ?? 'page';
            $title = $page['title'];
            
            // Generate based on type (simplified version for bulk)
            switch ($page_type) {
                case 'department':
                    $dept_desc = $page_contents['dept_description'] ?? '';
                    $seo_title = $title . ' | ' . $hospital_name;
                    $seo_description = !empty($dept_desc) 
                        ? substr(strip_tags($dept_desc), 0, 140) . (!empty($location_city) ? " in $location_city." : ".")
                        : "Expert $title providing comprehensive medical care at $hospital_name" . (!empty($location_city) ? ", $location_city." : ".");
                    $keywords = strtolower(str_replace(' Department', '', $title)) . ', department, specialist, ' . strtolower($hospital_name);
                    break;
                    
                case 'service':
                    $service_desc = $page_contents['service_description'] ?? '';
                    $seo_title = $title . ' | ' . $hospital_name;
                    $seo_description = !empty($service_desc) 
                        ? substr(strip_tags($service_desc), 0, 140) . " at $hospital_name."
                        : "Professional $title services with advanced technology at $hospital_name.";
                    $keywords = strtolower($title) . ', service, treatment, ' . strtolower($hospital_name);
                    break;
                    
                case 'doctor':
                    $specialization = $page_contents['specialization'] ?? '';
                    $seo_title = $title . (!empty($specialization) ? " - $specialization" : '') . ' | ' . $hospital_name;
                    $seo_description = "$title" . (!empty($specialization) ? " is an experienced $specialization" : " is an experienced specialist") . " at $hospital_name. Book appointment online.";
                    $keywords = strtolower($title) . ', doctor, specialist, appointment, ' . strtolower($hospital_name);
                    break;
                    
                default:
                    $seo_title = $title . ' | ' . $hospital_name;
                    $seo_description = !empty($page['excerpt']) 
                        ? substr(strip_tags($page['excerpt']), 0, 150) . '...'
                        : "Learn more about $title at $hospital_name. Quality healthcare services.";
                    $keywords = strtolower($title) . ', healthcare, hospital, ' . strtolower($hospital_name);
            }
            
            // Truncate to limits
            $seo_title = strlen($seo_title) > 60 ? substr($seo_title, 0, 57) . '...' : $seo_title;
            $seo_description = substr($seo_description, 0, 160);
            
            $update_stmt = $pdo->prepare("
                UPDATE website_pages 
                SET seo_title = ?, seo_description = ?, seo_keywords = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $update_stmt->execute([$seo_title, $seo_description, $keywords, $page['id']]);
            $updated_count++;
        }
        
        header("Location: seo-management.php?success=" . urlencode("Auto-generated SEO for $updated_count pages!"));
        exit;
    }
}

// Get filters
$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';
$seo_filter = $_GET['seo_status'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(title LIKE ? OR slug LIKE ? OR seo_title LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($type_filter)) {
    $where_conditions[] = "page_type = ?";
    $params[] = $type_filter;
}

if ($seo_filter === 'missing') {
    $where_conditions[] = "(seo_title IS NULL OR seo_title = '' OR seo_description IS NULL OR seo_description = '')";
} elseif ($seo_filter === 'complete') {
    $where_conditions[] = "(seo_title IS NOT NULL AND seo_title != '' AND seo_description IS NOT NULL AND seo_description != '')";
}

$where_clause = implode(' AND ', $where_conditions);

$stmt = $pdo->prepare("
    SELECT id, title, slug, page_type, status, seo_title, seo_description, seo_keywords, updated_at
    FROM website_pages
    WHERE $where_clause
    ORDER BY page_type, title
");
$stmt->execute($params);
$pages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_stmt = $pdo->query("
    SELECT 
        COUNT(*) as total_pages,
        SUM(CASE WHEN seo_title IS NOT NULL AND seo_title != '' THEN 1 ELSE 0 END) as has_title,
        SUM(CASE WHEN seo_description IS NOT NULL AND seo_description != '' THEN 1 ELSE 0 END) as has_description,
        SUM(CASE WHEN seo_keywords IS NOT NULL AND seo_keywords != '' THEN 1 ELSE 0 END) as has_keywords,
        SUM(CASE WHEN (seo_title IS NULL OR seo_title = '') AND (seo_description IS NULL OR seo_description = '') THEN 1 ELSE 0 END) as missing_seo
    FROM website_pages
");
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!-- Page Header -->
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h3 class="fw-bold mb-3">SEO Management</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home">
                    <a href="<?php echo url('admin/dashboard.php'); ?>">
                        <i class="fas fa-home"></i>
                    </a>
                </li>
                <li class="separator"><i class="fas fa-chevron-right"></i></li>
                <li class="nav-item"><a href="<?php echo url('website-management/'); ?>">Website Management</a></li>
                <li class="separator"><i class="fas fa-chevron-right"></i></li>
                <li class="nav-item"><a href="#">SEO Management</a></li>
            </ul>
        </div>
        <?php if ($stats['missing_seo'] > 0): ?>
        <div>
            <form method="POST" class="d-inline" onsubmit="return confirm('Auto-generate SEO for all <?php echo $stats['missing_seo']; ?> pages missing SEO data?');">
                <input type="hidden" name="action" value="bulk_generate_seo">
                <button type="submit" class="btn btn-success btn-round">
                    <i class="fas fa-magic me-1"></i> Auto-Generate All Missing SEO (<?php echo $stats['missing_seo']; ?>)
                </button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Success/Error Messages -->
<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_GET['success']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($_GET['error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<!-- SEO Statistics Cards -->
<div class="row mb-4">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-file-alt"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Pages</p>
                            <h4 class="card-title"><?php echo number_format($stats['total_pages']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">With SEO Title</p>
                            <h4 class="card-title"><?php echo number_format($stats['has_title']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-align-left"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">With Description</p>
                            <h4 class="card-title"><?php echo number_format($stats['has_description']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Missing SEO</p>
                            <h4 class="card-title"><?php echo number_format($stats['missing_seo']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search pages..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Page Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="page" <?php echo $type_filter === 'page' ? 'selected' : ''; ?>>Pages</option>
                    <option value="department" <?php echo $type_filter === 'department' ? 'selected' : ''; ?>>Departments</option>
                    <option value="service" <?php echo $type_filter === 'service' ? 'selected' : ''; ?>>Services</option>
                    <option value="doctor" <?php echo $type_filter === 'doctor' ? 'selected' : ''; ?>>Doctors</option>
                    <option value="post" <?php echo $type_filter === 'post' ? 'selected' : ''; ?>>Posts</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">SEO Status</label>
                <select name="seo_status" class="form-select">
                    <option value="">All</option>
                    <option value="missing" <?php echo $seo_filter === 'missing' ? 'selected' : ''; ?>>Missing SEO</option>
                    <option value="complete" <?php echo $seo_filter === 'complete' ? 'selected' : ''; ?>>Complete SEO</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i> Filter</button>
                <a href="seo-management.php" class="btn btn-secondary"><i class="fas fa-times me-1"></i> Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- SEO Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="card-title mb-0">Pages SEO Settings</h4>
            <span class="badge bg-secondary"><?php echo count($pages); ?> pages</span>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th style="width: 200px;">Page</th>
                        <th>SEO Title</th>
                        <th>Meta Description</th>
                        <th style="width: 150px;">Keywords</th>
                        <th style="width: 100px;">Status</th>
                        <th style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pages as $page): 
                        $has_seo = !empty($page['seo_title']) || !empty($page['seo_description']);
                        $seo_complete = !empty($page['seo_title']) && !empty($page['seo_description']);
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($page['title']); ?></strong>
                            <br><small class="text-muted">/<?php echo htmlspecialchars($page['slug']); ?></small>
                            <br><span class="badge bg-light text-dark"><?php echo ucfirst($page['page_type'] ?? 'page'); ?></span>
                        </td>
                        <td>
                            <?php if (!empty($page['seo_title'])): ?>
                                <span class="text-success"><i class="fas fa-check-circle me-1"></i></span>
                                <?php echo htmlspecialchars(substr($page['seo_title'], 0, 60)); ?>
                                <?php if (strlen($page['seo_title']) > 60): ?>...<?php endif; ?>
                                <br><small class="text-muted"><?php echo strlen($page['seo_title']); ?>/60 chars</small>
                            <?php else: ?>
                                <span class="text-danger"><i class="fas fa-times-circle me-1"></i> Not set</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($page['seo_description'])): ?>
                                <span class="text-success"><i class="fas fa-check-circle me-1"></i></span>
                                <?php echo htmlspecialchars(substr($page['seo_description'], 0, 100)); ?>
                                <?php if (strlen($page['seo_description']) > 100): ?>...<?php endif; ?>
                                <br><small class="text-muted"><?php echo strlen($page['seo_description']); ?>/160 chars</small>
                            <?php else: ?>
                                <span class="text-danger"><i class="fas fa-times-circle me-1"></i> Not set</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($page['seo_keywords'])): ?>
                                <span class="text-success"><i class="fas fa-check-circle"></i></span>
                                <small><?php echo htmlspecialchars(substr($page['seo_keywords'], 0, 30)); ?>...</small>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($seo_complete): ?>
                                <span class="badge bg-success">Complete</span>
                            <?php elseif ($has_seo): ?>
                                <span class="badge bg-warning">Partial</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Missing</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#seoModal<?php echo $page['id']; ?>">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Auto-generate SEO for this page?');">
                                <input type="hidden" name="action" value="generate_seo">
                                <input type="hidden" name="page_id" value="<?php echo $page['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success" title="Auto-generate SEO">
                                    <i class="fas fa-magic"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    
                    <!-- Edit Modal for each page -->
                    <div class="modal fade" id="seoModal<?php echo $page['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_seo">
                                    <input type="hidden" name="page_id" value="<?php echo $page['id']; ?>">
                                    
                                    <div class="modal-header">
                                        <h5 class="modal-title">
                                            <i class="fas fa-search me-2"></i>Edit SEO - <?php echo htmlspecialchars($page['title']); ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">SEO Title <small class="text-muted">(Recommended: 50-60 characters)</small></label>
                                            <input type="text" name="seo_title" class="form-control seo-title-input" 
                                                   value="<?php echo htmlspecialchars($page['seo_title'] ?? ''); ?>"
                                                   placeholder="Enter SEO title..." maxlength="70">
                                            <div class="form-text">
                                                <span class="seo-char-count">0</span>/60 characters
                                                <div class="progress mt-1" style="height: 4px;">
                                                    <div class="progress-bar seo-progress" role="progressbar" style="width: 0%"></div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Meta Description <small class="text-muted">(Recommended: 150-160 characters)</small></label>
                                            <textarea name="seo_description" class="form-control seo-desc-input" rows="3" 
                                                      placeholder="Enter meta description..." maxlength="200"><?php echo htmlspecialchars($page['seo_description'] ?? ''); ?></textarea>
                                            <div class="form-text">
                                                <span class="desc-char-count">0</span>/160 characters
                                                <div class="progress mt-1" style="height: 4px;">
                                                    <div class="progress-bar desc-progress" role="progressbar" style="width: 0%"></div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Keywords <small class="text-muted">(Comma separated)</small></label>
                                            <input type="text" name="seo_keywords" class="form-control" 
                                                   value="<?php echo htmlspecialchars($page['seo_keywords'] ?? ''); ?>"
                                                   placeholder="keyword1, keyword2, keyword3...">
                                        </div>
                                        
                                        <!-- SEO Preview -->
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <h6 class="card-title"><i class="fab fa-google me-2"></i>Google Preview</h6>
                                                <div class="seo-preview">
                                                    <div class="seo-preview-title text-primary" style="font-size: 18px;">
                                                        <?php echo htmlspecialchars($page['seo_title'] ?? $page['title']); ?>
                                                    </div>
                                                    <div class="seo-preview-url text-success" style="font-size: 14px;">
                                                        <?php echo url($page['slug']); ?>
                                                    </div>
                                                    <div class="seo-preview-desc text-muted" style="font-size: 14px;">
                                                        <?php echo htmlspecialchars($page['seo_description'] ?? 'No description set...'); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save SEO</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($pages)): ?>
        <div class="text-center py-5">
            <i class="fas fa-search fa-3x text-muted mb-3"></i>
            <p class="text-muted">No pages found matching your criteria.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.seo-preview {
    font-family: Arial, sans-serif;
    max-width: 600px;
}
.seo-preview-title {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.seo-preview-desc {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.progress-bar.bg-success { background-color: #28a745 !important; }
.progress-bar.bg-warning { background-color: #ffc107 !important; }
.progress-bar.bg-danger { background-color: #dc3545 !important; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Character counter for SEO title
    document.querySelectorAll('.seo-title-input').forEach(function(input) {
        var modal = input.closest('.modal');
        var counter = modal.querySelector('.seo-char-count');
        var progress = modal.querySelector('.seo-progress');
        var preview = modal.querySelector('.seo-preview-title');
        
        function updateCounter() {
            var len = input.value.length;
            counter.textContent = len;
            var percent = Math.min((len / 60) * 100, 100);
            progress.style.width = percent + '%';
            progress.className = 'progress-bar';
            if (len <= 50) progress.classList.add('bg-success');
            else if (len <= 60) progress.classList.add('bg-warning');
            else progress.classList.add('bg-danger');
            
            if (preview) preview.textContent = input.value || 'Page Title';
        }
        
        input.addEventListener('input', updateCounter);
        updateCounter();
    });
    
    // Character counter for meta description
    document.querySelectorAll('.seo-desc-input').forEach(function(input) {
        var modal = input.closest('.modal');
        var counter = modal.querySelector('.desc-char-count');
        var progress = modal.querySelector('.desc-progress');
        var preview = modal.querySelector('.seo-preview-desc');
        
        function updateCounter() {
            var len = input.value.length;
            counter.textContent = len;
            var percent = Math.min((len / 160) * 100, 100);
            progress.style.width = percent + '%';
            progress.className = 'progress-bar';
            if (len <= 140) progress.classList.add('bg-success');
            else if (len <= 160) progress.classList.add('bg-warning');
            else progress.classList.add('bg-danger');
            
            if (preview) preview.textContent = input.value || 'No description set...';
        }
        
        input.addEventListener('input', updateCounter);
        updateCounter();
    });
});
</script>
