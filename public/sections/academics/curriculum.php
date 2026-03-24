<?php
/**
 * Curriculum Timeline Section
 * Shows the academic journey from Year 1 to Internship
 */

$curriculum_years = [
    ['year' => 'Year 1', 'desc' => 'Foundation Sciences'],
    ['year' => 'Year 2', 'desc' => 'Basic Clinical Integration'],
    ['year' => 'Year 3', 'desc' => 'Clinical Rotations'],
    ['year' => 'Year 4', 'desc' => 'Advanced Electives'],
    ['year' => 'Internship', 'desc' => 'Specialized Training']
];

$features = [
    'Early Clinical Exposure',
    'Simulation-Based Training',
    'Interprofessional Education',
    'Research Integration',
    'Community Immersion'
];
?>

<section id="curriculum">
    <div class="container">
        <div class="acad-section-title">
            <h2>Innovative Curriculum Structure</h2>
            <p>Our integrated, patient-centered learning journey prepares students for the complexities of modern healthcare.</p>
        </div>
        
        <div class="acad-timeline-container">
            <div class="acad-timeline">
                <?php foreach ($curriculum_years as $item): ?>
                <div class="acad-timeline-item">
                    <div class="acad-timeline-dot"></div>
                    <div class="acad-timeline-content">
                        <h4><?php echo htmlspecialchars($item['year']); ?></h4>
                        <p><?php echo htmlspecialchars($item['desc']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="acad-curriculum-features">
            <?php foreach ($features as $feature): ?>
            <div class="acad-feature-tag"><?php echo htmlspecialchars($feature); ?></div>
            <?php endforeach; ?>
        </div>
        
        <div class="acad-curriculum-actions">
            <a href="<?php echo asset('pages/programs.php'); ?>" class="acad-btn acad-btn-primary">Explore Detailed Curriculum</a>
        </div>
    </div>
</section>
