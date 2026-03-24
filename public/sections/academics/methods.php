<?php
/**
 * Teaching Methods Section
 * Pedagogical approaches used in the institution
 */

$methods = [
    ['icon' => 'fa-lightbulb', 'title' => 'Problem-Based Learning', 'desc' => 'Real clinical scenarios to develop critical thinking and problem-solving skills.'],
    ['icon' => 'fa-users', 'title' => 'Team-Based Learning', 'desc' => 'Collaborative case solving to enhance communication and teamwork abilities.'],
    ['icon' => 'fa-hospital-alt', 'title' => 'Simulation Medicine', 'desc' => 'High-fidelity manikin training for hands-on practice in a risk-free environment.'],
    ['icon' => 'fa-globe-americas', 'title' => 'Community Immersion', 'desc' => 'Rural and urban postings to understand diverse healthcare delivery systems.'],
    ['icon' => 'fa-laptop-medical', 'title' => 'Digital Learning Tools', 'desc' => 'VR/AR simulations, e-modules, and interactive digital resources.'],
    ['icon' => 'fa-microscope', 'title' => 'Research Integration', 'desc' => 'Mandatory research projects to cultivate scientific inquiry from early years.']
];
?>

<section class="acad-teaching-methods">
    <div class="container">
        <div class="acad-section-title">
            <h2>Our Pedagogical Approach</h2>
            <p>We employ diverse, evidence-based teaching methodologies to ensure comprehensive learning.</p>
        </div>
        
        <div class="acad-methods-grid">
            <?php foreach ($methods as $method): ?>
            <div class="acad-method-card">
                <div class="acad-method-icon"><i class="fas <?php echo $method['icon']; ?>"></i></div>
                <h3><?php echo htmlspecialchars($method['title']); ?></h3>
                <p><?php echo htmlspecialchars($method['desc']); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
