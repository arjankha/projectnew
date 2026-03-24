<?php
/**
 * Notice Board & Downloads Section
 * Critical for current students - shows notices, circulars, and downloadable resources
 */

$theme = getThemeColors();
$primary_color = $theme['primary_color'] ?? '#1b3062';

// Try to fetch notices from database
$notices = [];
$downloads = [];
try {
    $pdo_nb = getDatabaseConnection();
    
    // Check if notices table exists and fetch recent notices
    $stmt = $pdo_nb->query("SHOW TABLES LIKE 'college_notices'");
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo_nb->query("SELECT * FROM college_notices WHERE status = 'active' ORDER BY is_important DESC, created_at DESC LIMIT 8");
        $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Check if downloads table exists
    $stmt = $pdo_nb->query("SHOW TABLES LIKE 'college_downloads'");
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo_nb->query("SELECT * FROM college_downloads WHERE status = 'active' ORDER BY sort_order ASC, created_at DESC LIMIT 6");
        $downloads = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Tables don't exist yet - use defaults
}

// Default notices if none in DB
if (empty($notices)) {
    $notices = [
        ['title' => 'Admission Open for Academic Session ' . date('Y') . '-' . (date('y')+1), 'date' => date('Y-m-d'), 'is_important' => 1, 'category' => 'Admission'],
        ['title' => 'Exam Schedule - Internal Assessment', 'date' => date('Y-m-d', strtotime('-2 days')), 'is_important' => 0, 'category' => 'Exam'],
        ['title' => 'Holiday Notice - Upcoming Festival', 'date' => date('Y-m-d', strtotime('-5 days')), 'is_important' => 0, 'category' => 'General'],
        ['title' => 'Workshop on Clinical Skills - Register Now', 'date' => date('Y-m-d', strtotime('-7 days')), 'is_important' => 0, 'category' => 'Academic'],
        ['title' => 'Library Timings Update', 'date' => date('Y-m-d', strtotime('-10 days')), 'is_important' => 0, 'category' => 'General'],
    ];
}

// Default downloads if none in DB
if (empty($downloads)) {
    $downloads = [
        ['title' => 'College Prospectus ' . date('Y'), 'icon' => 'fa-file-pdf', 'type' => 'PDF', 'size' => '5.2 MB'],
        ['title' => 'Admission Form', 'icon' => 'fa-file-pdf', 'type' => 'PDF', 'size' => '1.1 MB'],
        ['title' => 'Academic Calendar', 'icon' => 'fa-file-pdf', 'type' => 'PDF', 'size' => '0.8 MB'],
        ['title' => 'Fee Structure', 'icon' => 'fa-file-pdf', 'type' => 'PDF', 'size' => '0.5 MB'],
        ['title' => 'Scholarship Guidelines', 'icon' => 'fa-file-pdf', 'type' => 'PDF', 'size' => '0.3 MB'],
        ['title' => 'Anti-Ragging Policy', 'icon' => 'fa-file-pdf', 'type' => 'PDF', 'size' => '0.2 MB'],
    ];
}
?>

<section class="acad-noticeboard-section" id="notices">
    <div class="container">
        <div class="acad-section-title" data-aos="fade-up">
            <h2>Notice Board & Downloads</h2>
            <p>Stay updated with the latest announcements and access important documents</p>
        </div>
        
        <div class="acad-notice-grid">
            <!-- Notices Column -->
            <div class="acad-notices-col" data-aos="fade-right">
                <div class="acad-notice-card">
                    <div class="acad-notice-card-header">
                        <h3><i class="fas fa-clipboard-list"></i> Latest Notices</h3>
                        <span class="acad-notice-ticker-badge">
                            <span class="acad-ticker-dot"></span> Live
                        </span>
                    </div>
                    <div class="acad-notice-list" id="noticeScroller">
                        <?php foreach ($notices as $notice): ?>
                        <div class="acad-notice-item <?php echo !empty($notice['is_important']) ? 'acad-notice-important' : ''; ?>">
                            <div class="acad-notice-date">
                                <span class="acad-notice-day"><?php echo date('d', strtotime($notice['date'])); ?></span>
                                <span class="acad-notice-month"><?php echo date('M', strtotime($notice['date'])); ?></span>
                            </div>
                            <div class="acad-notice-detail">
                                <?php if (!empty($notice['is_important'])): ?>
                                <span class="acad-notice-label-important"><i class="fas fa-star"></i> Important</span>
                                <?php endif; ?>
                                <?php if (!empty($notice['category'])): ?>
                                <span class="acad-notice-category"><?php echo htmlspecialchars($notice['category']); ?></span>
                                <?php endif; ?>
                                <h5><?php echo htmlspecialchars($notice['title']); ?></h5>
                            </div>
                            <div class="acad-notice-arrow">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <a href="#" class="acad-notice-viewall">
                        View All Notices <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            
            <!-- Downloads Column -->
            <div class="acad-downloads-col" data-aos="fade-left">
                <div class="acad-downloads-card">
                    <div class="acad-notice-card-header">
                        <h3><i class="fas fa-download"></i> Quick Downloads</h3>
                    </div>
                    <div class="acad-download-list">
                        <?php foreach ($downloads as $dl): ?>
                        <a href="<?php echo !empty($dl['file_url']) ? htmlspecialchars($dl['file_url']) : '#'; ?>" class="acad-download-item" <?php echo !empty($dl['file_url']) ? 'target="_blank"' : ''; ?>>
                            <div class="acad-download-icon">
                                <i class="fas <?php echo $dl['icon'] ?? 'fa-file-pdf'; ?>"></i>
                            </div>
                            <div class="acad-download-info">
                                <h5><?php echo htmlspecialchars($dl['title']); ?></h5>
                                <span><?php echo htmlspecialchars(($dl['type'] ?? 'PDF') . ' • ' . ($dl['size'] ?? '')); ?></span>
                            </div>
                            <div class="acad-download-btn">
                                <i class="fas fa-cloud-download-alt"></i>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.acad-noticeboard-section {
    padding: 80px 0;
    background: #f8fafc;
}

.acad-notice-grid {
    display: grid;
    grid-template-columns: 1.3fr 1fr;
    gap: 30px;
}

.acad-notice-card,
.acad-downloads-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
    border: 1px solid #e2e8f0;
    overflow: hidden;
}

.acad-notice-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 25px;
    border-bottom: 1px solid #f1f5f9;
    background: #fafbfc;
}

.acad-notice-card-header h3 {
    font-size: 1.1rem;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
}

.acad-notice-card-header h3 i {
    color: <?php echo htmlspecialchars($primary_color); ?>;
    margin-right: 8px;
}

.acad-notice-ticker-badge {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.8rem;
    font-weight: 600;
    color: #16a34a;
    background: #f0fdf4;
    padding: 4px 12px;
    border-radius: 50px;
}

.acad-ticker-dot {
    width: 8px;
    height: 8px;
    background: #16a34a;
    border-radius: 50%;
    animation: tickerPulse 1.5s ease-in-out infinite;
}

@keyframes tickerPulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.4; transform: scale(0.8); }
}

.acad-notice-list {
    max-height: 400px;
    overflow-y: auto;
    padding: 10px 0;
}

.acad-notice-list::-webkit-scrollbar {
    width: 4px;
}

.acad-notice-list::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}

.acad-notice-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 25px;
    border-bottom: 1px solid #f8fafc;
    cursor: pointer;
    transition: all 0.2s ease;
}

.acad-notice-item:hover {
    background: #f8fafc;
}

.acad-notice-item.acad-notice-important {
    background: #fffbeb;
    border-left: 3px solid #f59e0b;
}

.acad-notice-date {
    min-width: 50px;
    text-align: center;
    background: <?php echo htmlspecialchars($primary_color); ?>10;
    border-radius: 10px;
    padding: 8px 5px;
}

.acad-notice-day {
    display: block;
    font-size: 1.3rem;
    font-weight: 800;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    line-height: 1;
}

.acad-notice-month {
    display: block;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    color: #64748b;
    margin-top: 2px;
}

.acad-notice-detail {
    flex: 1;
}

.acad-notice-label-important {
    display: inline-block;
    font-size: 0.7rem;
    font-weight: 700;
    color: #f59e0b;
    margin-bottom: 3px;
}

.acad-notice-label-important i {
    font-size: 0.6rem;
}

.acad-notice-category {
    display: inline-block;
    font-size: 0.7rem;
    font-weight: 600;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    background: <?php echo htmlspecialchars($primary_color); ?>12;
    padding: 2px 8px;
    border-radius: 4px;
    margin-bottom: 4px;
    margin-left: 5px;
}

.acad-notice-detail h5 {
    font-size: 0.92rem;
    font-weight: 600;
    color: #334155;
    margin: 0;
    line-height: 1.4;
}

.acad-notice-arrow {
    color: #cbd5e1;
    font-size: 0.8rem;
}

.acad-notice-viewall {
    display: block;
    text-align: center;
    padding: 15px;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    font-weight: 600;
    font-size: 0.9rem;
    text-decoration: none;
    border-top: 1px solid #f1f5f9;
    transition: all 0.3s ease;
}

.acad-notice-viewall:hover {
    background: <?php echo htmlspecialchars($primary_color); ?>08;
}

/* Downloads */
.acad-download-list {
    padding: 10px 0;
}

.acad-download-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 14px 25px;
    text-decoration: none;
    border-bottom: 1px solid #f8fafc;
    transition: all 0.2s ease;
}

.acad-download-item:hover {
    background: #f8fafc;
}

.acad-download-icon {
    width: 42px;
    height: 42px;
    background: #fef2f2;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #dc2626;
    font-size: 1.1rem;
    flex-shrink: 0;
}

.acad-download-info {
    flex: 1;
}

.acad-download-info h5 {
    font-size: 0.9rem;
    font-weight: 600;
    color: #334155;
    margin: 0 0 2px 0;
}

.acad-download-info span {
    font-size: 0.78rem;
    color: #94a3b8;
}

.acad-download-btn {
    width: 35px;
    height: 35px;
    background: <?php echo htmlspecialchars($primary_color); ?>10;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.acad-download-item:hover .acad-download-btn {
    background: <?php echo htmlspecialchars($primary_color); ?>;
    color: white;
}

@media (max-width: 768px) {
    .acad-notice-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 576px) {
    .acad-noticeboard-section {
        padding: 35px 0;
    }
    .acad-notice-card-header {
        padding: 15px;
    }
    .acad-notice-card-header h4 {
        font-size: 1rem;
    }
    .acad-notice-item {
        padding: 12px 15px;
        gap: 10px;
    }
    .acad-notice-day {
        font-size: 1.1rem;
    }
    .acad-notice-detail h5 {
        font-size: 0.85rem;
    }
    .acad-notice-detail p {
        font-size: 0.75rem;
    }
    .acad-download-item {
        padding: 12px 15px;
    }
    .acad-download-item span {
        font-size: 0.82rem;
    }
}
</style>
