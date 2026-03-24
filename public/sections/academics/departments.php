<?php
/**
 * Departments Section
 * Database-driven academic and clinical departments display
 */

// Department icon mapping based on name keywords
function getDepartmentIcon($name) {
    $name = strtolower($name);
    $icons = [
        'anatomy' => 'fa-bone',
        'physiology' => 'fa-heartbeat',
        'biochem' => 'fa-flask',
        'pathology' => 'fa-microscope',
        'pharmacology' => 'fa-pills',
        'microbiology' => 'fa-bacterium',
        'medicine' => 'fa-stethoscope',
        'surgery' => 'fa-scissors',
        'pediatric' => 'fa-baby',
        'obstetrics' => 'fa-female',
        'gynecology' => 'fa-female',
        'orthopedic' => 'fa-bone',
        'community' => 'fa-users',
        'cardiology' => 'fa-heart-pulse',
        'neurology' => 'fa-brain',
        'neuro' => 'fa-brain',
        'psychiatry' => 'fa-brain',
        'dermatology' => 'fa-hand-dots',
        'radiology' => 'fa-x-ray',
        'nuclear' => 'fa-radiation',
        'anesthes' => 'fa-syringe',
        'emergency' => 'fa-truck-medical',
        'critical' => 'fa-heart-circle-bolt',
        'ent' => 'fa-ear-listen',
        'ophthalmology' => 'fa-eye',
        'dental' => 'fa-tooth',
        'gastro' => 'fa-stomach',
        'nephrology' => 'fa-kidneys',
        'urology' => 'fa-droplet',
        'pulmonology' => 'fa-lungs',
        'endocrin' => 'fa-disease',
        'haematology' => 'fa-droplet',
        'oncology' => 'fa-ribbon',
        'dietetics' => 'fa-apple-whole',
        'nutrition' => 'fa-carrot',
        'physiotherapy' => 'fa-person-walking',
        'forensic' => 'fa-user-secret',
        'default' => 'fa-hospital-user'
    ];
    
    foreach ($icons as $keyword => $icon) {
        if (strpos($name, $keyword) !== false) {
            return $icon;
        }
    }
    return $icons['default'];
}

// Fetch departments from database if not already set
if (!isset($db_departments_data) || empty($db_departments_data)) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("
            SELECT id, name, short_name, is_clinical, is_ward 
            FROM departments 
            WHERE type = 'department' 
            AND status = 'active' 
            ORDER BY 
                CASE 
                    WHEN is_clinical = 1 THEN 1
                    ELSE 2
                END,
                name ASC
            LIMIT 24
        ");
        $stmt->execute();
        $db_departments_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $db_departments_data = [];
    }
}

// Categorize departments
$categorized_depts = [];
foreach ($db_departments_data as $dept) {
    $name = strtolower($dept['name']);
    // Determine category based on name patterns
    if (in_array($name, ['anatomy', 'physiology', 'biochemistry']) || 
        strpos($name, 'physiology') !== false || strpos($name, 'anatomy') !== false) {
        $category = 'preclinical';
    } elseif (strpos($name, 'pathology') !== false || 
              strpos($name, 'pharmacology') !== false || 
              strpos($name, 'microbiology') !== false ||
              strpos($name, 'community') !== false ||
              strpos($name, 'forensic') !== false) {
        $category = 'paraclinical';
    } else {
        $category = 'clinical';
    }
    
    $categorized_depts[] = [
        'id' => $dept['id'],
        'name' => ucwords(strtolower($dept['name'])),
        'short_name' => $dept['short_name'] ?? '',
        'category' => $category,
        'icon' => getDepartmentIcon($dept['name']),
        'is_clinical' => $dept['is_clinical'] ?? 0
    ];
}

$categories = [
    'all' => 'All Departments',
    'clinical' => 'Clinical',
    'paraclinical' => 'Para-Clinical',
    'preclinical' => 'Pre-Clinical'
];

$has_departments = count($categorized_depts) > 0;
?>
?>

<section class="acad-departments" id="departments">
    <div class="container">
        <div class="acad-section-title" data-aos="fade-up">
            <h2>Academic & Clinical Departments</h2>
            <p>Our institution comprises <?php echo count($categorized_depts); ?> specialized departments staffed by experienced faculty members delivering comprehensive medical education.</p>
        </div>
        
        <?php if ($has_departments): ?>
        <div class="acad-filter-buttons" data-aos="fade-up" data-aos-delay="100">
            <?php foreach ($categories as $key => $label): 
                $count = $key === 'all' ? count($categorized_depts) : count(array_filter($categorized_depts, fn($d) => $d['category'] === $key));
                if ($count == 0 && $key !== 'all') continue;
            ?>
            <button class="acad-filter-btn<?php echo $key === 'all' ? ' active' : ''; ?>" data-filter="<?php echo $key; ?>">
                <?php echo htmlspecialchars($label); ?>
                <span class="acad-filter-count">(<?php echo $count; ?>)</span>
            </button>
            <?php endforeach; ?>
        </div>
        
        <div class="acad-dept-grid">
            <?php 
            $delay = 0;
            foreach ($categorized_depts as $dept): 
            ?>
            <div class="acad-dept-card" 
                 data-category="<?php echo htmlspecialchars($dept['category']); ?>"
                 data-aos="fade-up" 
                 data-aos-delay="<?php echo $delay; ?>">
                <div class="acad-dept-icon"><i class="fas <?php echo $dept['icon']; ?>"></i></div>
                <h3><?php echo htmlspecialchars($dept['name']); ?></h3>
                <?php if (!empty($dept['short_name'])): ?>
                <p class="acad-dept-short"><?php echo htmlspecialchars($dept['short_name']); ?></p>
                <?php endif; ?>
                <span class="acad-dept-tag"><?php echo htmlspecialchars($categories[$dept['category']] ?? ucfirst($dept['category'])); ?></span>
                <?php if ($dept['is_clinical']): ?>
                <span class="acad-dept-clinical-badge"><i class="fas fa-hospital"></i> Clinical</span>
                <?php endif; ?>
            </div>
            <?php 
                $delay += 30;
                if ($delay > 200) $delay = 0;
            endforeach; 
            ?>
        </div>
        
        <div class="acad-dept-more" data-aos="fade-up">
            <a href="<?php echo asset('pages/departments.php'); ?>" class="acad-btn acad-btn-outline">
                <i class="fas fa-building-columns"></i> View All Departments
            </a>
        </div>
        
        <?php else: ?>
        <!-- Default departments if database is empty -->
        <div class="acad-dept-grid">
            <?php 
            $default_depts = [
                ['name' => 'Anatomy', 'category' => 'preclinical', 'icon' => 'fa-bone'],
                ['name' => 'Physiology', 'category' => 'preclinical', 'icon' => 'fa-heartbeat'],
                ['name' => 'Biochemistry', 'category' => 'preclinical', 'icon' => 'fa-flask'],
                ['name' => 'Pathology', 'category' => 'paraclinical', 'icon' => 'fa-microscope'],
                ['name' => 'Pharmacology', 'category' => 'paraclinical', 'icon' => 'fa-pills'],
                ['name' => 'Microbiology', 'category' => 'paraclinical', 'icon' => 'fa-bacterium'],
                ['name' => 'Internal Medicine', 'category' => 'clinical', 'icon' => 'fa-stethoscope'],
                ['name' => 'General Surgery', 'category' => 'clinical', 'icon' => 'fa-scissors'],
            ];
            foreach ($default_depts as $dept): 
            ?>
            <div class="acad-dept-card" data-category="<?php echo $dept['category']; ?>" data-aos="fade-up">
                <div class="acad-dept-icon"><i class="fas <?php echo $dept['icon']; ?>"></i></div>
                <h3><?php echo $dept['name']; ?></h3>
                <span class="acad-dept-tag"><?php echo $categories[$dept['category']]; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
