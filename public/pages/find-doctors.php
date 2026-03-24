<?php
/**
 * Find Doctors Page - Search & Filter Doctors
 * Professional doctor search with sidebar checkbox filters
 */

// Include initial setup
include_once '../includes/initial.php';

// Page specific variables
$current_page = 'find-doctors';
$page_title = 'Find a Doctor - ' . getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
$page_description = 'Search and find the right doctor for your healthcare needs.';

// Include header
include_once '../includes/header.php';
include_once '../includes/content_helper.php';

// Fetch filter data - Only clinical departments
try {
    $pdo = getDatabaseConnection();
    // Only fetch clinical departments (is_clinical = 1)
    $stmt = $pdo->query("SELECT id, name FROM departments WHERE is_clinical = 1 AND status = 'active' AND deleted_at IS NULL ORDER BY name");
    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->query("SELECT id, name FROM medical_specializations ORDER BY name");
    $specializations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $departments = [];
    $specializations = [];
}

// Handle filters
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$selected_departments = isset($_GET['dept']) ? (array)$_GET['dept'] : [];
$selected_specializations = isset($_GET['spec']) ? (array)$_GET['spec'] : [];
$gender = isset($_GET['gender']) ? trim($_GET['gender']) : '';
$page_num = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 9;
$offset = ($page_num - 1) * $per_page;

// Sanitize arrays
$selected_departments = array_map('intval', $selected_departments);
$selected_specializations = array_map('intval', $selected_specializations);

// Build query
try {
    $where = ["e.status = 'active'", "e.is_doctor = 1"];
    $params = [];
    
    if (!empty($search_query)) {
        $where[] = "(e.first_name LIKE ? OR e.last_name LIKE ? OR CONCAT(e.first_name, ' ', e.last_name) LIKE ?)";
        $params = array_merge($params, ["%{$search_query}%", "%{$search_query}%", "%{$search_query}%"]);
    }
    if (!empty($selected_departments)) {
        $placeholders = implode(',', array_fill(0, count($selected_departments), '?'));
        $where[] = "e.department_id IN ({$placeholders})";
        $params = array_merge($params, $selected_departments);
    }
    if (!empty($selected_specializations)) {
        $spec_conditions = [];
        foreach ($selected_specializations as $spec_id) {
            $spec_conditions[] = "FIND_IN_SET(?, e.medical_specialization) > 0";
            $params[] = $spec_id;
        }
        $where[] = "(" . implode(' OR ', $spec_conditions) . ")";
    }
    if (!empty($gender) && in_array($gender, ['male', 'female'])) {
        $where[] = "e.gender = ?";
        $params[] = $gender;
    }
    
    $where_clause = implode(' AND ', $where);
    
    // Count total
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees e WHERE {$where_clause}");
    $stmt->execute($params);
    $total_doctors = $stmt->fetchColumn();
    $total_pages = ceil($total_doctors / $per_page);
    
    // Fetch doctors - Sort by those with upcoming schedules first
    $sql = "SELECT e.id, e.slug, e.salutation, e.first_name, e.middle_name, e.last_name, e.full_name, e.position, e.profile_picture, 
                   e.email, e.phone, e.gender, e.medical_license_number, e.highest_education,
                   d.name as department_name,
                   GROUP_CONCAT(DISTINCT ms.name SEPARATOR ', ') as specializations,
                   COALESCE(sc.schedule_count, 0) as schedule_count
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN medical_specializations ms ON FIND_IN_SET(ms.id, e.medical_specialization) > 0
            LEFT JOIN (
                SELECT doctor_id, COUNT(*) as schedule_count 
                FROM doctor_schedules 
                WHERE status = 'active' AND schedule_date >= CURDATE()
                GROUP BY doctor_id
            ) sc ON sc.doctor_id = e.id
            WHERE {$where_clause}
            GROUP BY e.id, sc.schedule_count
            ORDER BY sc.schedule_count DESC, e.first_name, e.last_name
            LIMIT {$per_page} OFFSET {$offset}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $doctors = [];
    $total_doctors = 0;
    $total_pages = 0;
}

$hospital_name = getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');

// Check if any filters are active
$has_filters = !empty($search_query) || !empty($selected_departments) || !empty($selected_specializations) || !empty($gender);

// Hero Section Configuration
$hero_config = [
    'badge_icon' => 'fas fa-user-md',
    'badge_text' => $total_doctors . ' Doctors Available',
    'title' => getContent('find_doctors_hero_title', 'Find Your Doctor'),
    'subtitle' => getContent('find_doctors_hero_subtitle', 'Search our network of qualified healthcare professionals. Find the right specialist for your medical needs.')
];

// Include Hero Component
include_once '../includes/components/hero-section.php';
?>

<style>
/* Find Doctors Page Styles */

/* Main Content Area */
.doctors-page-content {
    padding: 40px 0 80px;
    background: #f8f9fa;
}

/* Search Bar Section */
.search-bar-section {
    background: white;
    padding: 25px 30px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
    margin-bottom: 30px;
}
.search-bar-section .search-input-wrapper {
    position: relative;
}
.search-bar-section .search-input-wrapper i {
    position: absolute;
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    color: #adb5bd;
    font-size: 18px;
}
.search-bar-section input[type="text"] {
    width: 100%;
    padding: 16px 20px 16px 55px;
    border: 2px solid #e9ecef;
    border-radius: 12px;
    font-size: 16px;
    transition: all 0.3s;
}
.search-bar-section input[type="text"]:focus {
    outline: none;
    border-color: var(--db-primary, #23458b);
    box-shadow: 0 0 0 4px rgba(35, 69, 139, 0.1);
}
.search-bar-section input[type="text"]::placeholder {
    color: #adb5bd;
}
.btn-search-main {
    background: var(--db-primary, #23458b);
    color: white;
    padding: 16px 35px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 16px;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s;
}
.btn-search-main:hover {
    background: var(--db-primary-dark, #1a3366);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(35, 69, 139, 0.3);
}

/* Filter Sidebar */
.filter-sidebar {
    background: white;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
    position: sticky;
    top: 100px;
}
.filter-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 20px;
    margin-bottom: 20px;
    border-bottom: 2px solid #f1f3f4;
}
.filter-header h5 {
    font-size: 1.1rem;
    font-weight: 700;
    color: #2d3436;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.filter-header h5 i {
    color: var(--db-primary, #23458b);
}
.clear-all-btn {
    color: var(--db-secondary, #ca2027);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 5px;
}
.clear-all-btn:hover {
    text-decoration: underline;
    color: var(--db-secondary, #ca2027);
}

/* Filter Groups */
.filter-group {
    margin-bottom: 25px;
}
.filter-group-title {
    font-weight: 700;
    color: #2d3436;
    font-size: 14px;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.filter-group-title i {
    color: var(--db-primary, #23458b);
    width: 18px;
}

/* Filter Search Input */
.filter-search-input {
    position: relative;
    margin-bottom: 12px;
}
.filter-search-input i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #adb5bd;
    font-size: 14px;
}
.filter-search-input input {
    width: 100%;
    padding: 10px 12px 10px 36px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 13px;
    transition: all 0.3s;
}
.filter-search-input input:focus {
    outline: none;
    border-color: var(--db-primary, #23458b);
    box-shadow: 0 0 0 3px rgba(35, 69, 139, 0.1);
}
.filter-search-input input::placeholder {
    color: #adb5bd;
}

/* Checkbox List */
.checkbox-list {
    max-height: 220px;
    overflow-y: auto;
    padding-right: 10px;
}
.checkbox-list::-webkit-scrollbar {
    width: 5px;
}
.checkbox-list::-webkit-scrollbar-track {
    background: #f1f3f4;
    border-radius: 10px;
}
.checkbox-list::-webkit-scrollbar-thumb {
    background: var(--db-primary, #23458b);
    border-radius: 10px;
}
.checkbox-item {
    display: flex;
    align-items: center;
    padding: 10px 12px;
    margin-bottom: 6px;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s;
    background: #f8f9fa;
}
.checkbox-item:hover {
    background: rgba(35, 69, 139, 0.08);
}
.checkbox-item.checked {
    background: rgba(35, 69, 139, 0.12);
    border-left: 3px solid var(--db-primary, #23458b);
}
.checkbox-item input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin-right: 12px;
    accent-color: var(--db-primary, #23458b);
    cursor: pointer;
    flex-shrink: 0;
}
.checkbox-item label {
    margin: 0;
    font-size: 14px;
    color: #495057;
    cursor: pointer;
    flex: 1;
    font-weight: 500;
}
.checkbox-item.checked label {
    color: var(--db-primary, #23458b);
    font-weight: 600;
}

/* Gender Radio */
.gender-radio-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.gender-radio {
    display: flex;
    align-items: center;
    padding: 10px 12px;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s;
    background: #f8f9fa;
}
.gender-radio:hover {
    background: rgba(35, 69, 139, 0.08);
}
.gender-radio.selected {
    background: rgba(35, 69, 139, 0.12);
    border-left: 3px solid var(--db-primary, #23458b);
}
.gender-radio input[type="radio"] {
    width: 18px;
    height: 18px;
    margin-right: 12px;
    accent-color: var(--db-primary, #23458b);
    cursor: pointer;
}
.gender-radio label {
    margin: 0;
    font-size: 14px;
    color: #495057;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}
.gender-radio.selected label {
    color: var(--db-primary, #23458b);
    font-weight: 600;
}
.gender-radio label i {
    width: 16px;
    color: var(--db-primary, #23458b);
}

/* Apply Filters Button */
.btn-apply-filters {
    width: 100%;
    background: var(--db-primary, #23458b);
    color: white;
    padding: 14px 25px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 15px;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s;
    margin-top: 20px;
}
.btn-apply-filters:hover {
    background: var(--db-primary-dark, #1a3366);
    color: white;
    transform: translateY(-2px);
}

/* Results Section */
.results-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}
.results-header h4 {
    font-size: 1.4rem;
    font-weight: 700;
    color: #2d3436;
    margin: 0;
}
.results-count {
    background: var(--db-primary, #23458b);
    color: white;
    padding: 8px 18px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 600;
}

/* Doctor Cards Grid */
.doctors-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

/* Pagination */
.pagination-wrapper {
    margin-top: 40px;
    display: flex;
    justify-content: center;
}
.pagination {
    display: flex;
    gap: 8px;
    list-style: none;
    padding: 0;
    margin: 0;
}
.pagination .page-item .page-link {
    border: none;
    border-radius: 10px;
    padding: 10px 16px;
    color: #636e72;
    font-weight: 600;
    background: white;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    transition: all 0.3s;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
}
.pagination .page-item.active .page-link {
    background: var(--db-primary, #23458b);
    color: white;
}
.pagination .page-item .page-link:hover {
    background: var(--db-primary, #23458b);
    color: white;
}

/* No Results */
.no-results {
    text-align: center;
    padding: 60px 30px;
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
}
.no-results .icon-wrap {
    width: 100px;
    height: 100px;
    background: #f8f9fa;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 25px;
}
.no-results .icon-wrap i {
    font-size: 3rem;
    color: #dfe6e9;
}
.no-results h4 {
    font-size: 1.4rem;
    color: #2d3436;
    margin-bottom: 10px;
}
.no-results p {
    color: #636e72;
    margin-bottom: 20px;
}

/* Mobile Toggle */
.mobile-filter-btn {
    display: none;
    width: 100%;
    background: var(--db-primary, #23458b);
    color: white;
    padding: 14px 25px;
    border-radius: 12px;
    font-weight: 600;
    border: none;
    margin-bottom: 20px;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

/* Responsive */
@media (max-width: 1199px) {
    .doctors-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 991px) {
    .mobile-filter-btn {
        display: flex;
    }
    .filter-sidebar {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1050;
        border-radius: 0;
        overflow-y: auto;
        padding: 20px;
    }
    .filter-sidebar.show {
        display: block;
    }
    .close-mobile-filter {
        display: block;
        position: absolute;
        top: 15px;
        right: 20px;
        font-size: 28px;
        color: #636e72;
        background: none;
        border: none;
        cursor: pointer;
    }
}
@media (max-width: 767px) {
    .doctors-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    .search-bar-section {
        padding: 15px;
        margin-bottom: 20px;
    }
    .search-bar-section .row {
        gap: 15px;
    }
    .doctors-page-content {
        padding: 20px 0 40px;
    }
}
</style>

<!-- Main Content -->
<section class="doctors-page-content">
    <div class="container">
        <!-- Search Bar at Top -->
        <div class="search-bar-section">
            <form method="GET" action="" id="searchForm">
                <!-- Preserve other filters -->
                <?php foreach ($selected_departments as $dept_id): ?>
                <input type="hidden" name="dept[]" value="<?php echo $dept_id; ?>">
                <?php endforeach; ?>
                <?php foreach ($selected_specializations as $spec_id): ?>
                <input type="hidden" name="spec[]" value="<?php echo $spec_id; ?>">
                <?php endforeach; ?>
                <?php if ($gender): ?>
                <input type="hidden" name="gender" value="<?php echo htmlspecialchars($gender); ?>">
                <?php endif; ?>
                
                <div class="row align-items-center">
                    <div class="col-12">
                        <div class="search-input-wrapper">
                            <i class="fas fa-search"></i>
                            <input type="text" name="q" id="doctorSearchInput" placeholder="Search doctors by name..." 
                                   value="<?php echo htmlspecialchars($search_query); ?>" autocomplete="off">
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="row">
            <!-- Left Sidebar - Filters -->
            <div class="col-lg-3">
                <!-- Mobile Toggle -->
                <button class="mobile-filter-btn" type="button" onclick="toggleMobileFilter()">
                    <i class="fas fa-filter"></i> Filter Options
                </button>
                
                <div class="filter-sidebar" id="filterSidebar">
                    <button class="close-mobile-filter d-lg-none" onclick="toggleMobileFilter()">&times;</button>
                    
                    <form method="GET" action="" id="filterForm">
                        <!-- Preserve search query -->
                        <?php if ($search_query): ?>
                        <input type="hidden" name="q" value="<?php echo htmlspecialchars($search_query); ?>">
                        <?php endif; ?>
                        
                        <div class="filter-header">
                            <h5><i class="fas fa-sliders-h"></i> Filters</h5>
                            <?php if ($has_filters): ?>
                            <a href="<?php echo url('find-doctors'); ?>" class="clear-all-btn">
                                <i class="fas fa-times"></i> Clear All
                            </a>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Departments -->
                        <div class="filter-group">
                            <div class="filter-group-title">
                                <i class="fas fa-hospital"></i> Departments
                            </div>
                            <div class="filter-search-input">
                                <i class="fas fa-search"></i>
                                <input type="text" id="deptSearch" placeholder="Search departments..." autocomplete="off">
                            </div>
                            <div class="checkbox-list" id="deptList">
                                <?php foreach ($departments as $dept): 
                                    $is_checked = in_array($dept['id'], $selected_departments);
                                ?>
                                <div class="checkbox-item <?php echo $is_checked ? 'checked' : ''; ?>">
                                    <input type="checkbox" name="dept[]" id="dept_<?php echo $dept['id']; ?>" 
                                           value="<?php echo $dept['id']; ?>" <?php echo $is_checked ? 'checked' : ''; ?>>
                                    <label for="dept_<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Specializations -->
                        <div class="filter-group">
                            <div class="filter-group-title">
                                <i class="fas fa-stethoscope"></i> Specializations
                            </div>
                            <div class="filter-search-input">
                                <i class="fas fa-search"></i>
                                <input type="text" id="specSearch" placeholder="Search specializations..." autocomplete="off">
                            </div>
                            <div class="checkbox-list" id="specList">
                                <?php foreach ($specializations as $spec): 
                                    $is_checked = in_array($spec['id'], $selected_specializations);
                                ?>
                                <div class="checkbox-item <?php echo $is_checked ? 'checked' : ''; ?>">
                                    <input type="checkbox" name="spec[]" id="spec_<?php echo $spec['id']; ?>" 
                                           value="<?php echo $spec['id']; ?>" <?php echo $is_checked ? 'checked' : ''; ?>>
                                    <label for="spec_<?php echo $spec['id']; ?>"><?php echo htmlspecialchars($spec['name']); ?></label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Gender -->
                        <div class="filter-group">
                            <div class="filter-group-title">
                                <i class="fas fa-venus-mars"></i> Gender
                            </div>
                            <div class="gender-radio-group">
                                <div class="gender-radio <?php echo empty($gender) ? 'selected' : ''; ?>">
                                    <input type="radio" name="gender" id="gender_all" value="" 
                                           <?php echo empty($gender) ? 'checked' : ''; ?>>
                                    <label for="gender_all"><i class="fas fa-users"></i> All</label>
                                </div>
                                <div class="gender-radio <?php echo $gender == 'male' ? 'selected' : ''; ?>">
                                    <input type="radio" name="gender" id="gender_male" value="male" 
                                           <?php echo $gender == 'male' ? 'checked' : ''; ?>>
                                    <label for="gender_male"><i class="fas fa-mars"></i> Male</label>
                                </div>
                                <div class="gender-radio <?php echo $gender == 'female' ? 'selected' : ''; ?>">
                                    <input type="radio" name="gender" id="gender_female" value="female" 
                                           <?php echo $gender == 'female' ? 'checked' : ''; ?>>
                                    <label for="gender_female"><i class="fas fa-venus"></i> Female</label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Right - Doctor Cards -->
            <div class="col-lg-9">
                <!-- Results Header -->
                <div class="results-header">
                    <h4>Our Medical Specialists</h4>
                    <span class="results-count" id="resultsCount">
                        <i class="fas fa-user-md me-1"></i> <?php echo $total_doctors; ?> Doctor<?php echo $total_doctors != 1 ? 's' : ''; ?>
                    </span>
                </div>
                
                <!-- Doctors Grid -->
                <div class="doctors-grid" id="doctorsGrid" <?php echo empty($doctors) ? 'style="display:none"' : ''; ?>>
                    <?php foreach ($doctors as $doctor): 
                        $profile_image = !empty($doctor['profile_picture']) ? asset($doctor['profile_picture']) : '';
                        $salutation = !empty($doctor['salutation']) ? $doctor['salutation'] . ' ' : '';
                        $full_name = $salutation . ($doctor['full_name'] ?? trim($doctor['first_name'] . ' ' . ($doctor['middle_name'] ?? '') . ' ' . $doctor['last_name']));
                        $specialties = !empty($doctor['specializations']) ? explode(', ', $doctor['specializations']) : [];
                        $profile_url = url('doctor/' . (!empty($doctor['slug']) ? $doctor['slug'] : $doctor['id']));
                    ?>
                    <a href="<?php echo $profile_url; ?>" class="doctor-card">
                        <div class="doctor-card-image">
                            <?php if ($profile_image): ?>
                            <img src="<?php echo htmlspecialchars($profile_image); ?>" alt="<?php echo htmlspecialchars($full_name); ?>">
                            <?php else: ?>
                            <i class="fas fa-user-md placeholder-icon"></i>
                            <?php endif; ?>
                        </div>
                        <div class="doctor-card-content">
                            <h5 class="doctor-name"><?php echo htmlspecialchars($full_name); ?></h5>
                            <?php if (!empty($doctor['position'])): ?>
                            <div class="doctor-position"><?php echo htmlspecialchars($doctor['position']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($doctor['department_name'])): ?>
                            <div class="doctor-department">
                                <i class="fas fa-hospital"></i> <?php echo htmlspecialchars($doctor['department_name']); ?>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($doctor['highest_education'])): ?>
                            <div class="doctor-education">
                                <i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($doctor['highest_education']); ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="doctor-specialties">
                                <?php foreach (array_slice($specialties, 0, 2) as $spec): ?>
                                <span class="specialty-badge"><?php echo htmlspecialchars($spec); ?></span>
                                <?php endforeach; ?>
                                <?php if (count($specialties) > 2): ?>
                                <span class="specialty-badge">+<?php echo count($specialties) - 2; ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="doctor-card-actions">
                                <span class="btn-book" onclick="event.preventDefault(); window.location.href='<?php echo url('available-slots?doctor_id=' . $doctor['id']); ?>'">
                                    <i class="fas fa-calendar-check"></i> Book Appointment
                                </span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                
                <!-- No Results -->
                <div class="no-results" id="noResults" <?php echo !empty($doctors) ? 'style="display:none"' : ''; ?>>
                    <div class="icon-wrap">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <h4>No Doctors Found</h4>
                    <p>We couldn't find any doctors matching your criteria. Try adjusting your filters.</p>
                    <a href="<?php echo url('find-doctors'); ?>" class="btn-search-main" style="display: inline-flex;">
                        <i class="fas fa-redo"></i> Clear Filters
                    </a>
                </div>
                
                <!-- Pagination -->
                <div class="pagination-wrapper" id="paginationWrapper">
                <?php if ($total_pages > 1): ?>
                    <ul class="pagination">
                        <?php if ($page_num > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page_num - 1])); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php 
                        $start = max(1, $page_num - 2);
                        $end = min($total_pages, $page_num + 2);
                        for ($i = $start; $i <= $end; $i++): ?>
                        <li class="page-item <?php echo $i == $page_num ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page_num < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page_num + 1])); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Mobile filter toggle
function toggleMobileFilter() {
    const sidebar = document.getElementById('filterSidebar');
    sidebar.classList.toggle('show');
    document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
}

// Update checkbox item styling on change
document.querySelectorAll('.checkbox-item input[type="checkbox"]').forEach(function(checkbox) {
    checkbox.addEventListener('change', function() {
        this.closest('.checkbox-item').classList.toggle('checked', this.checked);
        filterDoctors(); // AJAX filter
    });
});

// Update radio styling on change
document.querySelectorAll('.gender-radio input[type="radio"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.gender-radio').forEach(function(item) {
            item.classList.remove('selected');
        });
        if (this.checked) {
            this.closest('.gender-radio').classList.add('selected');
        }
        filterDoctors(); // AJAX filter
    });
});

// Filter function for checkbox lists (local filter within sidebar)
function filterCheckboxList(inputId, listId) {
    const searchInput = document.getElementById(inputId);
    const listContainer = document.getElementById(listId);
    
    if (searchInput && listContainer) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const items = listContainer.querySelectorAll('.checkbox-item');
            
            items.forEach(function(item) {
                const label = item.querySelector('label');
                const text = label ? label.textContent.toLowerCase() : '';
                
                if (searchTerm === '' || text.includes(searchTerm)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }
}

// Initialize search filters
filterCheckboxList('deptSearch', 'deptList');
filterCheckboxList('specSearch', 'specList');

// AJAX Doctor Search
let debounceTimer;
const doctorSearchInput = document.getElementById('doctorSearchInput');
const doctorsGrid = document.getElementById('doctorsGrid');
const noResults = document.getElementById('noResults');
const resultsCount = document.getElementById('resultsCount');
const paginationWrapper = document.getElementById('paginationWrapper');

// Debounced search on input
if (doctorSearchInput) {
    doctorSearchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(filterDoctors, 300);
    });
}

// Add change event to checkboxes
document.querySelectorAll('input[name="dept[]"], input[name="spec[]"]').forEach(cb => {
    cb.addEventListener('change', function() {
        // Update visual state of checkbox item
        this.closest('.checkbox-item')?.classList.toggle('checked', this.checked);
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(filterDoctors, 300);
    });
});

// Add change event to gender radios
document.querySelectorAll('input[name="gender"]').forEach(radio => {
    radio.addEventListener('change', function() {
        // Update visual state
        document.querySelectorAll('.gender-radio').forEach(gr => gr.classList.remove('selected'));
        this.closest('.gender-radio')?.classList.add('selected');
        filterDoctors();
    });
});

function getSelectedFilters() {
    const departments = [];
    const specializations = [];
    
    document.querySelectorAll('input[name="dept[]"]:checked').forEach(cb => {
        departments.push(cb.value);
    });
    
    document.querySelectorAll('input[name="spec[]"]:checked').forEach(cb => {
        specializations.push(cb.value);
    });
    
    const genderRadio = document.querySelector('input[name="gender"]:checked');
    const gender = genderRadio ? genderRadio.value : '';
    
    const searchQuery = doctorSearchInput ? doctorSearchInput.value : '';
    
    return { departments, specializations, gender, q: searchQuery };
}

function filterDoctors(page = 1) {
    const filters = getSelectedFilters();
    
    // Build query string
    let params = new URLSearchParams();
    if (filters.q) params.append('q', filters.q);
    filters.departments.forEach(d => params.append('dept[]', d));
    filters.specializations.forEach(s => params.append('spec[]', s));
    if (filters.gender) params.append('gender', filters.gender);
    params.append('page', page);
    
    // Show loading state
    if (noResults) noResults.style.display = 'none';
    if (doctorsGrid) {
        doctorsGrid.style.display = '';
        doctorsGrid.innerHTML = '<div class="text-center py-5" style="grid-column: 1/-1;"><i class="fas fa-spinner fa-spin fa-2x" style="color: var(--db-primary);"></i><p class="mt-3">Loading doctors...</p></div>';
    }
    
    // AJAX request
    fetch('<?php echo asset("pages/ajax/search-doctors.php"); ?>?' + params.toString())
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderDoctors(data.doctors, data.total, data.total_pages, data.current_page);
                // Update URL without reload
                const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
                history.replaceState(null, '', newUrl);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (doctorsGrid) {
                doctorsGrid.innerHTML = '<div class="text-center py-5"><p class="text-danger">Failed to load doctors. Please try again.</p></div>';
            }
        });
}

function renderDoctors(doctors, total, totalPages, currentPage) {
    // Update count
    if (resultsCount) {
        resultsCount.innerHTML = '<i class="fas fa-user-md me-1"></i> ' + total + ' Doctor' + (total !== 1 ? 's' : '');
    }
    
    if (!doctorsGrid) return;
    
    if (doctors.length === 0) {
        doctorsGrid.style.display = 'none';
        if (noResults) noResults.style.display = 'block';
        if (paginationWrapper) paginationWrapper.innerHTML = '';
        return;
    }
    
    // Show grid, hide no results
    doctorsGrid.style.display = '';
    if (noResults) noResults.style.display = 'none';
    
    let html = '';
    doctors.forEach(doctor => {
        const specialtiesHtml = doctor.specialties.slice(0, 2).map(s => 
            `<span class="specialty-badge">${escapeHtml(s)}</span>`
        ).join('');
        const moreSpecialties = doctor.specialties.length > 2 ? 
            `<span class="specialty-badge">+${doctor.specialties.length - 2}</span>` : '';
        
        html += `
            <a href="${doctor.profile_url}" class="doctor-card">
                <div class="doctor-card-image">
                    ${doctor.profile_image ? 
                        `<img src="${escapeHtml(doctor.profile_image)}" alt="${escapeHtml(doctor.name)}">` : 
                        '<i class="fas fa-user-md placeholder-icon"></i>'}
                </div>
                <div class="doctor-card-content">
                    <h5 class="doctor-name">${escapeHtml(doctor.name)}</h5>
                    ${doctor.position ? `<div class="doctor-position">${escapeHtml(doctor.position)}</div>` : ''}
                    ${doctor.department ? `<div class="doctor-department"><i class="fas fa-hospital"></i> ${escapeHtml(doctor.department)}</div>` : ''}
                    ${doctor.highest_education ? `<div class="doctor-education"><i class="fas fa-graduation-cap"></i> ${escapeHtml(doctor.highest_education)}</div>` : ''}
                    <div class="doctor-specialties">${specialtiesHtml}${moreSpecialties}</div>
                    <div class="doctor-card-actions">
                        <span class="btn-book" onclick="event.preventDefault(); window.location.href='${doctor.book_url}'">
                            <i class="fas fa-calendar-check"></i> Book Appointment
                        </span>
                    </div>
                </div>
            </a>
        `;
    });
    
    doctorsGrid.innerHTML = html;
    
    // Render pagination
    if (paginationWrapper && totalPages > 1) {
        let paginationHtml = '<ul class="pagination">';
        
        if (currentPage > 1) {
            paginationHtml += `<li class="page-item"><a class="page-link" href="#" onclick="filterDoctors(${currentPage - 1}); return false;"><i class="fas fa-chevron-left"></i></a></li>`;
        }
        
        const start = Math.max(1, currentPage - 2);
        const end = Math.min(totalPages, currentPage + 2);
        
        for (let i = start; i <= end; i++) {
            paginationHtml += `<li class="page-item ${i === currentPage ? 'active' : ''}"><a class="page-link" href="#" onclick="filterDoctors(${i}); return false;">${i}</a></li>`;
        }
        
        if (currentPage < totalPages) {
            paginationHtml += `<li class="page-item"><a class="page-link" href="#" onclick="filterDoctors(${currentPage + 1}); return false;"><i class="fas fa-chevron-right"></i></a></li>`;
        }
        
        paginationHtml += '</ul>';
        paginationWrapper.innerHTML = paginationHtml;
    } else if (paginationWrapper) {
        paginationWrapper.innerHTML = '';
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php include_once '../includes/footer.php'; ?>
