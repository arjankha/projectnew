<?php
/**
 * Placements & Career Outcomes Section
 * Shows career statistics, placement records, and where alumni work
 * DATABASE DRIVEN via website_content_sections
 */

$theme = getThemeColors();
$primary_color = $theme['primary_color'] ?? '#1b3062';

// Get section header content
$placements_title = getAcademicsContent('academics_placements_title', 'Placements & Career Outcomes');
$placements_description = getAcademicsContent('academics_placements_description', 'Our graduates are making a difference in healthcare across the globe');

// Get placement stats from CMS
$placement_rate = getAcademicsContent('academics_placement_rate', '95');
$alumni_worldwide = getAcademicsContent('academics_alumni_worldwide', '5000');
$partner_hospitals = getAcademicsContent('academics_partner_hospitals', '50');
$avg_salary = getAcademicsContent('academics_avg_salary', '');

// Get career paths from website_content_sections using numbered pattern
$career_paths = [];
for ($i = 1; $i <= 6; $i++) {
    $title = getAcademicsContent("academics_career{$i}_title", '');
    if (!empty($title)) {
        $career_paths[] = [
            'icon' => getAcademicsContent("academics_career{$i}_icon", 'fa-briefcase'),
            'title' => $title,
            'desc' => getAcademicsContent("academics_career{$i}_description", '')
        ];
    }
}

// Where our alumni work
$alumni_workplaces = [
    'Government Hospitals',
    'Private Medical Centers', 
    'Teaching Hospitals',
    'WHO & UN Agencies',
    'International Hospitals',
    'NGOs & INGOs',
    'Research Institutions',
    'Armed Forces Medical'
];
?>

<section class="acad-placements-section" id="placements">
    <div class="container">
        <div class="acad-section-title" data-aos="fade-up">
            <h2>Placements & Career Outcomes</h2>
            <p>Our graduates are making a difference in healthcare across the globe</p>
        </div>
        
        <!-- Placement Stats Bar -->
        <div class="acad-placement-stats" data-aos="fade-up" data-aos-delay="100">
            <div class="acad-placement-stat-item">
                <div class="acad-placement-stat-number" data-target="<?php echo $placement_rate; ?>" data-suffix="%">0%</div>
                <div class="acad-placement-stat-label">Graduate Employment Rate</div>
            </div>
            <div class="acad-placement-stat-divider"></div>
            <div class="acad-placement-stat-item">
                <div class="acad-placement-stat-number" data-target="<?php echo $alumni_worldwide; ?>" data-suffix="+">0+</div>
                <div class="acad-placement-stat-label">Alumni Worldwide</div>
            </div>
            <div class="acad-placement-stat-divider"></div>
            <div class="acad-placement-stat-item">
                <div class="acad-placement-stat-number" data-target="<?php echo $partner_hospitals; ?>" data-suffix="+">0+</div>
                <div class="acad-placement-stat-label">Partner Hospitals</div>
            </div>
            <?php if (!empty($avg_salary)): ?>
            <div class="acad-placement-stat-divider"></div>
            <div class="acad-placement-stat-item">
                <div class="acad-placement-stat-number"><?php echo htmlspecialchars($avg_salary); ?></div>
                <div class="acad-placement-stat-label">Avg. Starting Package</div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Career Paths Grid -->
        <div class="acad-career-grid">
            <?php $delay = 0; foreach ($career_paths as $path): ?>
            <div class="acad-career-card" data-aos="fade-up" data-aos-delay="<?php echo $delay; ?>">
                <div class="acad-career-icon">
                    <i class="fas <?php echo $path['icon']; ?>"></i>
                </div>
                <h4><?php echo htmlspecialchars($path['title']); ?></h4>
                <p><?php echo htmlspecialchars($path['desc']); ?></p>
            </div>
            <?php $delay += 80; endforeach; ?>
        </div>
        
        <!-- Where alumni work -->
        <div class="acad-alumni-workplaces" data-aos="fade-up">
            <h4><i class="fas fa-map-marker-alt"></i> Where Our Alumni Work</h4>
            <div class="acad-workplace-tags">
                <?php foreach ($alumni_workplaces as $place): ?>
                <span class="acad-workplace-tag"><?php echo htmlspecialchars($place); ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<style>
.acad-placements-section {
    padding: 80px 0;
    background: white;
}

.acad-placement-stats {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 40px;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?> 0%, <?php echo adjustBrightness($primary_color, 30); ?> 100%);
    border-radius: 16px;
    padding: 35px 50px;
    margin-bottom: 50px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
}

.acad-placement-stat-item {
    text-align: center;
    flex: 1;
}

.acad-placement-stat-number {
    font-size: 2.5rem;
    font-weight: 800;
    color: white;
    line-height: 1.2;
}

.acad-placement-stat-label {
    font-size: 0.9rem;
    color: rgba(255,255,255,0.85);
    margin-top: 5px;
}

.acad-placement-stat-divider {
    width: 1px;
    height: 50px;
    background: rgba(255,255,255,0.2);
}

.acad-career-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 40px;
}

.acad-career-card {
    background: #f8fafc;
    border-radius: 14px;
    padding: 30px;
    transition: all 0.3s ease;
    border: 1px solid #e2e8f0;
}

.acad-career-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    border-color: <?php echo htmlspecialchars($primary_color); ?>;
}

.acad-career-icon {
    width: 55px;
    height: 55px;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?>15, <?php echo htmlspecialchars($primary_color); ?>25);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
    font-size: 1.4rem;
    color: <?php echo htmlspecialchars($primary_color); ?>;
}

.acad-career-card h4 {
    font-size: 1.1rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 8px;
}

.acad-career-card p {
    font-size: 0.9rem;
    color: #64748b;
    line-height: 1.6;
    margin: 0;
}

.acad-alumni-workplaces {
    background: #f8fafc;
    border-radius: 14px;
    padding: 30px;
    text-align: center;
    border: 1px solid #e2e8f0;
}

.acad-alumni-workplaces h4 {
    font-size: 1.1rem;
    color: #333;
    margin-bottom: 18px;
}

.acad-alumni-workplaces h4 i {
    color: <?php echo htmlspecialchars($primary_color); ?>;
    margin-right: 8px;
}

.acad-workplace-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    justify-content: center;
}

.acad-workplace-tag {
    background: white;
    border: 1px solid #e2e8f0;
    padding: 8px 20px;
    border-radius: 50px;
    font-size: 0.88rem;
    color: #475569;
    transition: all 0.3s ease;
}

.acad-workplace-tag:hover {
    background: <?php echo htmlspecialchars($primary_color); ?>;
    color: white;
    border-color: <?php echo htmlspecialchars($primary_color); ?>;
}

@media (max-width: 992px) {
    .acad-career-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }
}

@media (max-width: 768px) {
    .acad-placement-stats {
        flex-direction: column;
        gap: 20px;
        padding: 25px 20px;
    }
    .acad-placement-stat-divider {
        width: 50px;
        height: 1px;
    }
    .acad-career-grid {
        grid-template-columns: 1fr;
    }
    .acad-placement-stat-number {
        font-size: 2rem;
    }
    .acad-alumni-workplaces {
        padding: 20px;
    }
}

@media (max-width: 576px) {
    .acad-placements-section {
        padding: 35px 0;
    }
    .acad-placement-stat-number {
        font-size: 1.6rem;
    }
    .acad-placement-stat-label {
        font-size: 0.8rem;
    }
    .acad-career-card {
        padding: 20px;
    }
    .acad-career-card h4 {
        font-size: 1rem;
    }
    .acad-career-card p {
        font-size: 0.85rem;
    }
    .acad-workplace-tag {
        padding: 6px 14px;
        font-size: 0.8rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const placementNums = document.querySelectorAll('.acad-placement-stat-number[data-target]');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el = entry.target;
                const target = parseInt(el.dataset.target);
                const suffix = el.dataset.suffix || '';
                const duration = 2000;
                const increment = target / (duration / 16);
                let current = 0;
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        el.textContent = target + suffix;
                        clearInterval(timer);
                    } else {
                        el.textContent = Math.floor(current) + suffix;
                    }
                }, 16);
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.5 });
    placementNums.forEach(num => observer.observe(num));
});
</script>
