<?php
/**
 * Popup Component - Display active popups on website homepage only
 * Include this file in public/includes/footer.php
 */

// Only show popup on homepage
$current_page = basename($_SERVER['PHP_SELF']);
$request_uri = rtrim($_SERVER['REQUEST_URI'], '/');
$is_homepage = ($current_page === 'index.php' || $request_uri === '' || $request_uri === '/public' || $request_uri === '/mymediqbnh' || $request_uri === '/mymediqbnh/public');

if (!$is_homepage) {
    return;
}

// Get active popup
function getActivePopup() {
    try {
        $pdo = getDatabaseConnection();
        $today = date('Y-m-d');
        
        $stmt = $pdo->prepare("
            SELECT * FROM website_popups 
            WHERE is_active = 1 
            AND (start_date IS NULL OR start_date <= ?)
            AND (end_date IS NULL OR end_date >= ?)
            ORDER BY id DESC 
            LIMIT 1
        ");
        $stmt->execute([$today, $today]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }
}

$popup = getActivePopup();

if ($popup):
?>
<!-- Website Popup -->
<div id="sitePopup" class="site-popup-overlay active">
    <div class="site-popup-container">
        <button type="button" class="site-popup-close" onclick="closePopup()">&times;</button>
        
        <?php if ($popup['image_path']): ?>
        <div class="site-popup-image">
            <img src="<?php echo url($popup['image_path']); ?>" alt="<?php echo htmlspecialchars($popup['title']); ?>">
        </div>
        <?php endif; ?>
        
        <?php if ($popup['button_text'] && $popup['button_url']): ?>
        <div class="site-popup-content">
            <a href="<?php echo htmlspecialchars($popup['button_url']); ?>" class="site-popup-btn">
                <?php echo htmlspecialchars($popup['button_text']); ?>
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.site-popup-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 99999;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}
.site-popup-overlay.active {
    opacity: 1;
    visibility: visible;
}
.site-popup-container {
    background: #fff;
    border-radius: 12px;
    max-width: 500px;
    width: 90%;
    position: relative;
    transform: scale(0.8);
    transition: transform 0.3s ease;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}
.site-popup-overlay.active .site-popup-container {
    transform: scale(1);
}
.site-popup-close {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 32px;
    height: 32px;
    background: rgba(0,0,0,0.5);
    color: #fff;
    border: none;
    border-radius: 50%;
    font-size: 20px;
    cursor: pointer;
    z-index: 10;
    line-height: 1;
    transition: background 0.3s;
}
.site-popup-close:hover {
    background: rgba(0,0,0,0.8);
}
.site-popup-image img {
    width: 100%;
    display: block;
}
.site-popup-content {
    padding: 20px;
    text-align: center;
}
.site-popup-content h3 {
    margin: 0 0 15px;
    color: #333;
    font-size: 1.3rem;
}
.site-popup-btn {
    display: inline-block;
    padding: 12px 30px;
    background: var(--db-primary, #23458b);
    color: #fff !important;
    text-decoration: none;
    border-radius: 25px;
    font-weight: 600;
    transition: all 0.3s;
}
.site-popup-btn:hover {
    background: var(--db-secondary, #1a3469);
    transform: translateY(-2px);
}
</style>

<script>
function closePopup() {
    document.getElementById('sitePopup').classList.remove('active');
}

// Close on overlay click
document.getElementById('sitePopup').addEventListener('click', function(e) {
    if (e.target === this) {
        closePopup();
    }
});

// Close on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePopup();
    }
});
</script>
<?php endif; ?>
