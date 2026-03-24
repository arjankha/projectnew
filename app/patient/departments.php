<?php
/**
 * Patient App - Departments List Page
 */
require_once __DIR__ . "/../includes/session-init.php";

// Check authentication
if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
require_once __DIR__ . '/../includes/department-icons.php';

$pdo = getDatabaseConnection();

// Get hospital settings
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalFavicon = getSetting('hospital_favicon', '');
$primaryColor = getSetting('primary_color', '#0f477c');

// Get all active clinical departments with doctor count
$stmt = $pdo->query("
    SELECT 
        d.id,
        d.name,
        d.short_name,
        d.email,
        COUNT(DISTINCT e.id) as doctor_count
    FROM departments d
    LEFT JOIN employees e ON d.id = e.department_id 
        AND e.employment_status IN ('active', 'probation') 
        AND e.is_doctor = 1
    WHERE d.status = 'active' 
        AND d.deleted_at IS NULL 
        AND d.is_clinical = 1
    GROUP BY d.id, d.name, d.short_name, d.email
    ORDER BY d.name ASC
");
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set page variables for includes
$pageTitle = "Departments";
$activePage = "departments";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body>
    <!-- Header -->
    <header class="page-header">
        <div class="header-top">
            <a href="dashboard.php" class="header-back">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1 class="header-title">Departments</h1>
            <div class="header-action" style="visibility: hidden;"><i class="bi bi-plus"></i></div>
        </div>
    </header>
    
    <!-- Content -->
    <div class="content-container">
        <!-- Search Box -->
        <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="text" id="searchInput" placeholder="Search departments..." onkeyup="filterDepartments()">
        </div>
        
        <!-- Departments Grid -->
        <div class="departments-grid" id="departmentsGrid">
            <?php if (empty($departments)): ?>
                <div class="empty-state">
                    <i class="bi bi-hospital"></i>
                    <h3>No Departments</h3>
                    <p>No departments are currently available.</p>
                </div>
            <?php else: ?>
                <?php foreach ($departments as $dept): ?>
                    <a href="doctors.php?department=<?= $dept['id'] ?>" class="department-card" data-name="<?= htmlspecialchars(strtolower($dept['name'])) ?>">
                        <div class="department-header">
                            <div class="department-icon">
                                <i class="<?= getDepartmentIcon($dept['name']) ?>"></i>
                            </div>
                            <div class="department-info">
                                <div class="department-name"><?= htmlspecialchars($dept['name']) ?></div>
                                <div class="department-meta">
                                    <i class="bi bi-people"></i>
                                    <span><?= $dept['doctor_count'] ?> <?= $dept['doctor_count'] == 1 ? 'Doctor' : 'Doctors' ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="department-footer">
                            <div class="view-doctors-btn">
                                <span>View Doctors</span>
                                <i class="bi bi-arrow-right"></i>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- No Results Message -->
        <div class="empty-state" id="noResults" style="display: none;">
            <i class="bi bi-search"></i>
            <h3>No Results Found</h3>
            <p>No departments match your search.</p>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
    
    <script>
        function filterDepartments() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.department-card');
            const noResults = document.getElementById('noResults');
            let visibleCount = 0;
            
            cards.forEach(card => {
                const name = card.dataset.name;
                if (name.includes(searchInput)) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Show/hide no results message
            noResults.style.display = visibleCount === 0 && searchInput !== '' ? 'block' : 'none';
        }
    </script>
</body>
</html>
