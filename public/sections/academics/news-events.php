<?php
/**
 * News & Events Section
 * Latest updates from the medical college
 */

$theme = getThemeColors();
$primary_color = $theme['primary_color'] ?? '#1b3062';
$college = getCollegeSettings();

// Try to load news from database
$news = [];
$upcoming_events = [];
try {
    $pdo_ne = getDatabaseConnection();
    
    // Try college_news table
    $stmt = $pdo_ne->query("SELECT * FROM college_news WHERE status = 'active' ORDER BY date DESC LIMIT 3");
    $db_news = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($db_news)) {
        foreach ($db_news as $n) {
            $news[] = [
                'type' => $n['type'] ?? 'news',
                'date' => $n['date'] ?? $n['created_at'],
                'title' => $n['title'],
                'excerpt' => $n['excerpt'] ?? substr(strip_tags($n['content'] ?? ''), 0, 120) . '...',
                'image' => $n['image'] ?? '',
                'category' => $n['category'] ?? 'News'
            ];
        }
    }
    
    // Try college_events table
    $stmt = $pdo_ne->query("SELECT * FROM college_events WHERE status = 'active' AND date >= CURDATE() ORDER BY date ASC LIMIT 4");
    $db_events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($db_events)) {
        foreach ($db_events as $e) {
            $upcoming_events[] = [
                'date' => $e['date'],
                'title' => $e['title'],
                'time' => $e['time'] ?? '',
                'venue' => $e['venue'] ?? ''
            ];
        }
    }
} catch (Exception $e) {
    // Tables may not exist
}

// Fallback placeholder data only if DB empty
if (empty($news)) {
    $news = [
        [
            'type' => 'news',
            'date' => date('Y-m-d'),
            'title' => 'Welcome to ' . ($college['name'] ?? 'Our Medical College'),
            'excerpt' => 'Stay tuned for the latest news and updates from our institution.',
            'image' => '',
            'category' => 'Announcement'
        ]
    ];
}

if (empty($upcoming_events)) {
    $upcoming_events = [
        [
            'date' => date('Y-m-d', strtotime('+7 days')),
            'title' => 'Upcoming events will be posted here',
            'time' => '',
            'venue' => 'Campus'
        ]
    ];
}

function formatNewsDate($date) {
    return date('M d, Y', strtotime($date));
}

function getEventDay($date) {
    return date('d', strtotime($date));
}

function getEventMonth($date) {
    return date('M', strtotime($date));
}
?>

<section class="acad-news-events" id="news">
    <div class="container">
        <div class="acad-section-header text-center" data-aos="fade-up">
            <div class="acad-section-badge">
                <i class="fas fa-newspaper"></i> Stay Updated
            </div>
            <h2>News & <span style="color: <?php echo htmlspecialchars($primary_color); ?>">Events</span></h2>
            <p>Stay informed about the latest happenings, achievements, and upcoming events at our institution.</p>
        </div>
        
        <div class="acad-news-grid">
            <!-- Main News Column -->
            <div class="acad-news-main" data-aos="fade-right">
                <?php foreach ($news as $index => $item): ?>
                <div class="acad-news-card <?php echo $index === 0 ? 'acad-news-featured' : ''; ?>">
                    <?php if ($index === 0 && !empty($item['image'])): ?>
                    <div class="acad-news-image">
                        <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                        <span class="acad-news-category"><?php echo htmlspecialchars($item['category']); ?></span>
                    </div>
                    <?php elseif ($index === 0): ?>
                    <div class="acad-news-image acad-news-image-placeholder">
                        <i class="fas fa-<?php echo $item['type'] === 'event' ? 'calendar-alt' : 'newspaper'; ?>"></i>
                        <span class="acad-news-category"><?php echo htmlspecialchars($item['category']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="acad-news-content">
                        <div class="acad-news-meta">
                            <span class="acad-news-type <?php echo $item['type']; ?>">
                                <i class="fas fa-<?php echo $item['type'] === 'event' ? 'calendar-alt' : 'newspaper'; ?>"></i>
                                <?php echo ucfirst($item['type']); ?>
                            </span>
                            <span class="acad-news-date">
                                <i class="fas fa-clock"></i>
                                <?php echo formatNewsDate($item['date']); ?>
                            </span>
                        </div>
                        <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                        <p><?php echo htmlspecialchars($item['excerpt']); ?></p>
                        <a href="#" class="acad-news-link">Read More <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Events Sidebar -->
            <div class="acad-events-sidebar" data-aos="fade-left">
                <div class="acad-events-widget">
                    <h3><i class="fas fa-calendar-check"></i> Upcoming Events</h3>
                    <div class="acad-events-list">
                        <?php foreach ($upcoming_events as $event): ?>
                        <div class="acad-event-item">
                            <div class="acad-event-date">
                                <span class="acad-event-day"><?php echo getEventDay($event['date']); ?></span>
                                <span class="acad-event-month"><?php echo getEventMonth($event['date']); ?></span>
                            </div>
                            <div class="acad-event-details">
                                <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                                <div class="acad-event-info">
                                    <span><i class="fas fa-clock"></i> <?php echo htmlspecialchars($event['time']); ?></span>
                                    <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['venue']); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <a href="#" class="acad-btn acad-btn-block acad-btn-outline">
                        View All Events <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <!-- Newsletter Signup -->
                <div class="acad-newsletter-widget">
                    <div class="acad-newsletter-icon">
                        <i class="fas fa-envelope-open-text"></i>
                    </div>
                    <h4>Subscribe to Newsletter</h4>
                    <p>Get the latest updates delivered to your inbox</p>
                    <form class="acad-newsletter-form">
                        <input type="email" placeholder="Enter your email" required>
                        <button type="submit"><i class="fas fa-paper-plane"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* News & Events Section Styles */
.acad-news-events {
    padding: 100px 0;
    background: linear-gradient(180deg, #f8f9fa 0%, #ffffff 100%);
}

.acad-news-grid {
    display: grid;
    grid-template-columns: 1.8fr 1fr;
    gap: 35px;
}

.acad-news-main {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.acad-news-card {
    background: white;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
    transition: all 0.3s ease;
    border: 1px solid rgba(0, 0, 0, 0.04);
}

.acad-news-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.08);
    border-color: transparent;
}

.acad-news-featured {
    display: grid;
    grid-template-columns: 1fr 1fr;
}

.acad-news-featured .acad-news-image {
    height: 100%;
    min-height: 260px;
}

.acad-news-image {
    position: relative;
    height: 180px;
    overflow: hidden;
}

.acad-news-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.acad-news-card:hover .acad-news-image img {
    transform: scale(1.08);
}

.acad-news-category {
    position: absolute;
    top: 14px;
    left: 14px;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?>, #004080);
    color: white;
    padding: 5px 14px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.3px;
}

.acad-news-content {
    padding: 24px;
}

.acad-news-meta {
    display: flex;
    gap: 18px;
    margin-bottom: 12px;
    font-size: 0.8rem;
}

.acad-news-type {
    color: <?php echo htmlspecialchars($primary_color); ?>;
    font-weight: 600;
}

.acad-news-type.event {
    color: var(--acad-secondary, #00A89D);
}

.acad-news-type i,
.acad-news-date i {
    margin-right: 5px;
}

.acad-news-date {
    color: #888;
}

.acad-news-content h3 {
    font-size: 1.25rem;
    font-weight: 700;
    color: #1a1a2e;
    margin-bottom: 10px;
    line-height: 1.4;
}

.acad-news-content p {
    color: #666;
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: 15px;
}

.acad-news-link {
    color: <?php echo htmlspecialchars($primary_color); ?>;
    font-weight: 600;
    font-size: 0.9rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: gap 0.3s ease;
}

.acad-news-link:hover {
    gap: 12px;
}

/* Events Sidebar */
.acad-events-sidebar {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.acad-events-widget {
    background: white;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
}

.acad-events-widget h3 {
    font-size: 1.2rem;
    font-weight: 700;
    color: #1a1a2e;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.acad-events-widget h3 i {
    color: <?php echo htmlspecialchars($primary_color); ?>;
}

.acad-events-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-bottom: 20px;
}

.acad-event-item {
    display: flex;
    gap: 15px;
    padding: 12px;
    background: #f8f9fa;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.acad-event-item:hover {
    background: rgba(27, 48, 98, 0.05);
}

.acad-event-date {
    width: 55px;
    height: 55px;
    background: <?php echo htmlspecialchars($primary_color); ?>;
    color: white;
    border-radius: 10px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.acad-event-day {
    font-size: 1.4rem;
    font-weight: 700;
    line-height: 1;
}

.acad-event-month {
    font-size: 0.7rem;
    text-transform: uppercase;
    opacity: 0.9;
}

.acad-event-details h4 {
    font-size: 0.95rem;
    font-weight: 600;
    color: #1a1a2e;
    margin-bottom: 5px;
    line-height: 1.3;
}

.acad-event-info {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    font-size: 0.8rem;
    color: #888;
}

.acad-event-info i {
    margin-right: 4px;
    color: <?php echo htmlspecialchars($primary_color); ?>;
}

.acad-btn-block {
    display: block;
    text-align: center;
}

/* Newsletter Widget */
.acad-newsletter-widget {
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?> 0%, <?php echo adjustBrightness($primary_color, 30); ?> 100%);
    border-radius: 16px;
    padding: 30px;
    text-align: center;
    color: white;
}

.acad-newsletter-icon {
    width: 60px;
    height: 60px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
    font-size: 1.5rem;
}

.acad-newsletter-widget h4 {
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 8px;
}

.acad-newsletter-widget p {
    font-size: 0.9rem;
    opacity: 0.9;
    margin-bottom: 20px;
}

.acad-newsletter-form {
    display: flex;
    gap: 10px;
}

.acad-newsletter-form input {
    flex: 1;
    padding: 12px 15px;
    border: none;
    border-radius: 8px;
    font-size: 0.9rem;
}

.acad-newsletter-form button {
    width: 45px;
    background: white;
    border: none;
    border-radius: 8px;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    cursor: pointer;
    transition: all 0.3s ease;
}

.acad-newsletter-form button:hover {
    background: rgba(255, 255, 255, 0.9);
    transform: translateX(3px);
}

@media (max-width: 991px) {
    .acad-news-grid {
        grid-template-columns: 1fr;
    }
    
    .acad-news-featured {
        grid-template-columns: 1fr;
    }
    
    .acad-news-featured .acad-news-image {
        min-height: 200px;
    }
}

@media (max-width: 576px) {
    .acad-news-meta {
        flex-direction: column;
        gap: 8px;
    }
}
</style>
