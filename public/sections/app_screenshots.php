<?php
/**
 * App Screenshots Gallery Section
 * Shows app interface screenshots in a carousel
 */

$screenshots_content = [];
if (isset($section['content']) && is_array($section['content'])) {
    foreach ($section['content'] as $key => $content_item) {
        if (is_array($content_item) && isset($content_item['content'])) {
            $screenshots_content[$content_item['identifier']] = $content_item['content'];
        }
    }
}

// Default content
$heading = $screenshots_content['heading'] ?? 'See It In Action';
$description = $screenshots_content['description'] ?? 'Explore our intuitive interface designed for your convenience';
$primary_color = $screenshots_content['primary_color'] ?? '#0f477c';

// Sample screenshots data
$screenshots = [
    [
        'title' => 'Dashboard',
        'desc' => 'Your personalized health hub',
        'icon' => 'bi-house'
    ],
    [
        'title' => 'Book Appointment',
        'desc' => 'Quick and easy booking',
        'icon' => 'bi-calendar-plus'
    ],
    [
        'title' => 'Find Doctors',
        'desc' => 'Search by specialty',
        'icon' => 'bi-search'
    ],
    [
        'title' => 'Medical Records',
        'desc' => 'All your health data',
        'icon' => 'bi-file-medical'
    ],
    [
        'title' => 'Profile',
        'desc' => 'Manage your information',
        'icon' => 'bi-person-circle'
    ]
];
?>

<style>
    .app-screenshots-section {
        padding: 80px 20px;
        background: white;
        overflow: hidden;
    }
    
    .app-screenshots-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .app-screenshots-header {
        text-align: center;
        margin-bottom: 60px;
    }
    
    .app-screenshots-header h2 {
        font-size: 2.5rem;
        color: #1a1a1a;
        margin-bottom: 16px;
        font-weight: 800;
    }
    
    .app-screenshots-header p {
        font-size: 1.1rem;
        color: #666;
    }
    
    .screenshots-carousel {
        display: flex;
        gap: 30px;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        scroll-behavior: smooth;
        padding: 20px 0 40px;
        -webkit-overflow-scrolling: touch;
    }
    
    .screenshots-carousel::-webkit-scrollbar {
        height: 8px;
    }
    
    .screenshots-carousel::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    
    .screenshots-carousel::-webkit-scrollbar-thumb {
        background: <?= $primary_color ?>;
        border-radius: 10px;
    }
    
    .screenshot-item {
        flex: 0 0 280px;
        scroll-snap-align: center;
        text-align: center;
    }
    
    .screenshot-phone {
        width: 280px;
        height: 560px;
        border-radius: 40px;
        border: 12px solid #1a1a1a;
        background: linear-gradient(135deg, <?= $primary_color ?> 0%, #1a3a5c 100%);
        position: relative;
        box-shadow: 0 20px 50px rgba(0,0,0,0.2);
        margin: 0 auto 20px;
        overflow: hidden;
        transition: transform 0.3s;
    }
    
    .screenshot-phone:hover {
        transform: scale(1.05);
    }
    
    .screenshot-notch {
        width: 140px;
        height: 28px;
        background: #1a1a1a;
        border-radius: 0 0 20px 20px;
        margin: 0 auto;
        position: relative;
        z-index: 2;
    }
    
    .screenshot-content {
        padding: 40px 24px;
        color: white;
        text-align: center;
    }
    
    .screenshot-icon {
        width: 80px;
        height: 80px;
        background: rgba(255,255,255,0.2);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
        font-size: 2.5rem;
    }
    
    .screenshot-content h4 {
        font-size: 1.5rem;
        margin-bottom: 12px;
        font-weight: 700;
    }
    
    .screenshot-content p {
        font-size: 1rem;
        opacity: 0.9;
    }
    
    .screenshot-label {
        text-align: center;
    }
    
    .screenshot-label h4 {
        font-size: 1.2rem;
        color: #1a1a1a;
        margin-bottom: 4px;
        font-weight: 700;
    }
    
    .screenshot-label p {
        font-size: 0.9rem;
        color: #666;
        margin: 0;
    }
    
    .carousel-nav {
        display: flex;
        justify-content: center;
        gap: 12px;
        margin-top: 20px;
    }
    
    .carousel-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #d1d5db;
        border: none;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .carousel-dot.active {
        background: <?= $primary_color ?>;
        width: 30px;
        border-radius: 5px;
    }
    
    @media (max-width: 768px) {
        .app-screenshots-section {
            padding: 50px 15px;
        }
        
        .app-screenshots-header h2 {
            font-size: 2rem;
        }
        
        .screenshot-phone {
            width: 240px;
            height: 480px;
        }
        
        .screenshot-item {
            flex: 0 0 240px;
        }
    }
</style>

<section class="app-screenshots-section">
    <div class="app-screenshots-container">
        <div class="app-screenshots-header" data-aos="fade-up">
            <h2><?= htmlspecialchars($heading) ?></h2>
            <p><?= htmlspecialchars($description) ?></p>
        </div>
        
        <div class="screenshots-carousel" id="screenshotsCarousel">
            <?php foreach ($screenshots as $screenshot): ?>
                <div class="screenshot-item">
                    <div class="screenshot-phone">
                        <div class="screenshot-notch"></div>
                        <div class="screenshot-content">
                            <div class="screenshot-icon">
                                <i class="bi <?= $screenshot['icon'] ?>"></i>
                            </div>
                            <h4><?= htmlspecialchars($screenshot['title']) ?></h4>
                            <p><?= htmlspecialchars($screenshot['desc']) ?></p>
                        </div>
                    </div>
                    <div class="screenshot-label">
                        <h4><?= htmlspecialchars($screenshot['title']) ?></h4>
                        <p><?= htmlspecialchars($screenshot['desc']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="carousel-nav">
            <?php foreach ($screenshots as $index => $screenshot): ?>
                <button class="carousel-dot <?= $index === 0 ? 'active' : '' ?>" 
                        data-index="<?= $index ?>"></button>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const carousel = document.getElementById('screenshotsCarousel');
    const dots = document.querySelectorAll('.carousel-dot');
    
    // Update active dot on scroll
    carousel.addEventListener('scroll', function() {
        const scrollPosition = carousel.scrollLeft;
        const itemWidth = carousel.querySelector('.screenshot-item').offsetWidth + 30; // width + gap
        const activeIndex = Math.round(scrollPosition / itemWidth);
        
        dots.forEach((dot, index) => {
            dot.classList.toggle('active', index === activeIndex);
        });
    });
    
    // Click dot to scroll
    dots.forEach((dot, index) => {
        dot.addEventListener('click', function() {
            const itemWidth = carousel.querySelector('.screenshot-item').offsetWidth + 30;
            carousel.scrollTo({
                left: itemWidth * index,
                behavior: 'smooth'
            });
        });
    });
});
</script>
