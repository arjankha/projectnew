<?php
/**
 * App Features Showcase Section
 * Showcases key app features with icons and descriptions
 */

$features_content = [];
if (isset($section['content']) && is_array($section['content'])) {
    foreach ($section['content'] as $key => $content_item) {
        if (is_array($content_item) && isset($content_item['content'])) {
            $features_content[$content_item['identifier']] = $content_item['content'];
        }
    }
}

// Default content
$heading = $features_content['heading'] ?? 'Powerful Features';
$description = $features_content['description'] ?? 'Everything you need to manage your health in one app';
$primary_color = $features_content['primary_color'] ?? '#0f477c';

// Features array
$app_features = [
    [
        'icon' => 'bi-calendar-check',
        'title' => 'Easy Appointments',
        'desc' => 'Book, reschedule, or cancel appointments with just a few taps',
        'color' => '#3b82f6'
    ],
    [
        'icon' => 'bi-file-medical',
        'title' => 'Medical Records',
        'desc' => 'Access your complete health history, test results, and prescriptions anytime',
        'color' => '#10b981'
    ],
    [
        'icon' => 'bi-credit-card',
        'title' => 'Online Payments',
        'desc' => 'Pay bills securely with multiple payment options',
        'color' => '#f59e0b'
    ],
    [
        'icon' => 'bi-bell',
        'title' => 'Smart Reminders',
        'desc' => 'Get notified about upcoming appointments and medication schedules',
        'color' => '#8b5cf6'
    ],
    [
        'icon' => 'bi-chat-dots',
        'title' => 'Quick Support',
        'desc' => 'Instant access to customer support and FAQs',
        'color' => '#ec4899'
    ],
    [
        'icon' => 'bi-shield-check',
        'title' => 'Secure & Private',
        'desc' => 'Your data is encrypted and protected with industry-standard security',
        'color' => '#ef4444'
    ]
];
?>

<style>
    .app-features-showcase {
        padding: 80px 20px;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    }
    
    .app-features-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .app-features-header {
        text-align: center;
        margin-bottom: 60px;
    }
    
    .app-features-header h2 {
        font-size: 2.5rem;
        color: #1a1a1a;
        margin-bottom: 16px;
        font-weight: 800;
    }
    
    .app-features-header p {
        font-size: 1.1rem;
        color: #666;
        max-width: 600px;
        margin: 0 auto;
    }
    
    .app-features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 30px;
    }
    
    .app-feature-card {
        background: white;
        padding: 40px 30px;
        border-radius: 20px;
        text-align: center;
        transition: all 0.3s;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        position: relative;
        overflow: hidden;
    }
    
    .app-feature-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--feature-color);
        transform: scaleX(0);
        transition: transform 0.3s;
    }
    
    .app-feature-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 30px rgba(0,0,0,0.12);
    }
    
    .app-feature-card:hover::before {
        transform: scaleX(1);
    }
    
    .app-feature-icon {
        width: 80px;
        height: 80px;
        border-radius: 20px;
        background: var(--feature-bg);
        color: var(--feature-color);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
        font-size: 2rem;
        transition: all 0.3s;
    }
    
    .app-feature-card:hover .app-feature-icon {
        transform: scale(1.1) rotate(5deg);
    }
    
    .app-feature-card h3 {
        font-size: 1.4rem;
        color: #1a1a1a;
        margin-bottom: 12px;
        font-weight: 700;
    }
    
    .app-feature-card p {
        color: #666;
        font-size: 1rem;
        line-height: 1.6;
        margin: 0;
    }
    
    @media (max-width: 768px) {
        .app-features-showcase {
            padding: 50px 15px;
        }
        
        .app-features-header h2 {
            font-size: 2rem;
        }
        
        .app-features-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="app-features-showcase">
    <div class="app-features-container">
        <div class="app-features-header" data-aos="fade-up">
            <h2><?= htmlspecialchars($heading) ?></h2>
            <p><?= htmlspecialchars($description) ?></p>
        </div>
        
        <div class="app-features-grid">
            <?php foreach ($app_features as $index => $feature): ?>
                <div class="app-feature-card" 
                     data-aos="fade-up" 
                     data-aos-delay="<?= $index * 100 ?>"
                     style="--feature-color: <?= $feature['color'] ?>; --feature-bg: <?= $feature['color'] ?>20;">
                    <div class="app-feature-icon">
                        <i class="bi <?= $feature['icon'] ?>"></i>
                    </div>
                    <h3><?= htmlspecialchars($feature['title']) ?></h3>
                    <p><?= htmlspecialchars($feature['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
// Insert new sections into the database
$insert_sections_query = "
INSERT INTO website_sections (page, identifier, name, display_order, is_active) VALUES
('home', 'app_features_showcase', 'App Features Showcase', 50, 1),
('home', 'app_screenshots', 'App Screenshots', 51, 1);
";

// Execute the query (assuming $db is your database connection)
// mysqli_query($db, $insert_sections_query);
?>
