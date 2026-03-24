<?php
/**
 * App Download Section - Split Layout with Phone Mockup
 * Promotes patient mobile app installation
 */

$app_content = [];
if (isset($section['content']) && is_array($section['content'])) {
    foreach ($section['content'] as $key => $content_item) {
        if (is_array($content_item) && isset($content_item['content'])) {
            $app_content[$content_item['identifier']] = $content_item['content'];
        } elseif (is_array($content_item)) {
            $app_content[$key] = $content_item;
        }
    }
}

// Default content
$heading = $app_content['heading'] ?? 'Your Health, In Your Pocket';
$description = $app_content['description'] ?? 'Access hospital services anytime, anywhere with our mobile app.';
// Get base URL dynamically
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base_path = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
$app_url = $protocol . $host . $base_path . '/app/patient/dashboard.php';
$install_url = $protocol . $host . $base_path . '/app/install.php';

// Features list
$features = [
    $app_content['feature1'] ?? '📅 Book and manage appointments instantly',
    $app_content['feature2'] ?? '💊 View test results and prescriptions',
    $app_content['feature3'] ?? '📊 Track your complete health records',
    $app_content['feature4'] ?? '🔔 Receive smart appointment reminders',
    $app_content['feature5'] ?? '💳 Pay bills online securely',
    $app_content['feature6'] ?? 'Find and connect with doctors',
    $app_content['feature7'] ?? 'Access emergency contact instantly',
    $app_content['feature8'] ?? '100% Mobile-friendly interface'
];

// Images
$qr_code_image = $app_content['qr_code_image'] ?? null;
$phone_frame_image = $app_content['phone_frame_image'] ?? $base_path . '/uploads/default/mobile view.png';
$phone_screen_image = $app_content['phone_screen_image'] ?? $base_path . '/uploads/default/app dashboard.png';

// Generate QR code URL dynamically - links to install page
$qr_code_url = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($install_url);

// Theme colors - match hospital theme
$primary_color = '#23458b';
$secondary_color = '#ca2027';
$accent_color = '#23a2e1';
?>

<style>
    .app-download-section {
        padding: 100px 20px;
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        position: relative;
        overflow: hidden;
    }
    
    /* Floating Background Elements */
    .app-floating-elements {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        overflow: hidden;
        pointer-events: none;
        z-index: 0;
    }
    
    .app-floating-shape {
        position: absolute;
        opacity: 0.08;
        border-radius: 50%;
    }
    
    .app-shape-1 {
        width: 120px;
        height: 120px;
        background: linear-gradient(135deg, <?= $primary_color ?>, <?= $accent_color ?>);
        top: 10%;
        left: 5%;
        animation: appFloat 20s infinite ease-in-out;
    }
    
    .app-shape-2 {
        width: 90px;
        height: 90px;
        background: linear-gradient(135deg, <?= $accent_color ?>, <?= $primary_color ?>);
        top: 60%;
        right: 8%;
        animation: appFloatReverse 15s infinite ease-in-out;
    }
    
    .app-shape-3 {
        width: 70px;
        height: 70px;
        background: <?= $secondary_color ?>;
        top: 30%;
        right: 15%;
        animation: appFloat 18s infinite ease-in-out 2s;
    }
    
    .app-shape-4 {
        width: 100px;
        height: 100px;
        background: linear-gradient(135deg, <?= $primary_color ?>, <?= $accent_color ?>);
        bottom: 15%;
        left: 12%;
        animation: appFloatReverse 22s infinite ease-in-out 1s;
    }
    
    @keyframes appFloat {
        0%, 100% { transform: translate(0, 0) rotate(0deg); }
        25% { transform: translate(10px, -20px) rotate(5deg); }
        50% { transform: translate(-5px, -10px) rotate(-5deg); }
        75% { transform: translate(-15px, 5px) rotate(3deg); }
    }
    
    @keyframes appFloatReverse {
        0%, 100% { transform: translate(0, 0) rotate(0deg); }
        25% { transform: translate(-10px, 20px) rotate(-5deg); }
        50% { transform: translate(5px, 10px) rotate(5deg); }
        75% { transform: translate(15px, -5px) rotate(-3deg); }
    }
    
    .app-download-container {
        max-width: 1200px;
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }
    
    .app-split-layout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 80px;
        align-items: center;
        background: #ffffff;
        border-radius: 24px;
        padding: 70px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.08);
        position: relative;
        overflow: hidden;
    }
    
    .app-split-layout::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 40%;
        height: 100%;
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        z-index: 0;
    }
    
    .app-content {
        position: relative;
        z-index: 1;
    }
    
    .app-content h2 {
        font-size: 3rem;
        font-weight: 900;
        background: linear-gradient(135deg, <?= $primary_color ?> 0%, <?= $accent_color ?> 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 20px;
        line-height: 1.1;
        letter-spacing: -1px;
    }
    
    .app-content h2 span {
        display: inline-block;
    }
    
    .app-content p {
        color: #475569;
        font-size: 1.15rem;
        line-height: 1.7;
        margin-bottom: 35px;
        font-weight: 400;
    }
    
    .app-stats {
        display: flex;
        gap: 20px;
        margin-bottom: 35px;
    }
    
    .app-stat-item {
        flex: 1;
        text-align: center;
        padding: 20px;
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
        position: relative;
    }
    
    .app-stat-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(35, 69, 139, 0.15);
        border-color: <?= $primary_color ?>;
    }
    
    .app-stat-value {
        font-size: 2.5rem;
        font-weight: 900;
        background: linear-gradient(135deg, <?= $primary_color ?> 0%, <?= $accent_color ?> 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 6px;
    }
    
    .app-stat-label {
        font-size: 0.9rem;
        color: #64748b;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .app-features-list {
        list-style: none;
        padding: 0;
        margin: 0 0 40px 0;
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    
    .app-features-list li {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        font-size: 0.9rem;
        color: #334155;
        background: #f8fafc;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .app-features-list li:hover {
        background: #f0f9ff;
        transform: translateX(3px);
    }
    
    .app-features-list li i {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        min-width: 24px;
        background: linear-gradient(135deg, <?= $primary_color ?>, <?= $accent_color ?>);
        color: white;
        border-radius: 6px;
        font-size: 0.7rem;
        flex-shrink: 0;
    }
    
    .app-download-actions {
        display: flex;
        gap: 20px;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .app-install-btn {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        background: linear-gradient(135deg, <?= $primary_color ?> 0%, <?= $accent_color ?> 100%);
        color: white;
        padding: 18px 40px;
        border-radius: 12px;
        text-decoration: none;
        font-weight: 700;
        font-size: 1.15rem;
        transition: all 0.3s ease;
        box-shadow: 0 8px 20px rgba(35, 69, 139, 0.3);
        position: relative;
        overflow: hidden;
    }
    
    .app-install-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.5s;
    }
    
    .app-install-btn:hover::before {
        left: 100%;
    }
    
    .app-install-btn:hover {
        background: linear-gradient(135deg, <?= $accent_color ?> 0%, <?= $primary_color ?> 100%);
        transform: translateY(-2px);
        box-shadow: 0 12px 30px rgba(35, 69, 139, 0.4);
        color: white;
    }
    
    .app-install-btn i {
        font-size: 1.3rem;
    }
    
    .app-qr-box {
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(10px);
        padding: 20px;
        border-radius: 20px;
        text-align: center;
        border: 2px solid rgba(102, 126, 234, 0.2);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }
    
    .app-qr-box:hover {
        border-color: #667eea;
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.2);
        transform: translateY(-5px) rotate(2deg);
    }
    
    .app-qr-placeholder {
        width: 110px;
        height: 110px;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px auto;
        overflow: hidden;
        position: relative;
    }
    
    .app-qr-placeholder::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, transparent, rgba(102, 126, 234, 0.1), transparent);
        animation: shimmer 3s infinite;
    }
    
    @keyframes shimmer {
        0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
        100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
    }
    
    .app-qr-placeholder i {
        font-size: 3rem;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        position: relative;
        z-index: 1;
    }
    
    .app-qr-placeholder img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        position: relative;
        z-index: 1;
    }
    
    .app-qr-box small {
        font-size: 0.9rem;
        color: #64748b;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .app-phone-mockup {
        position: relative;
        text-align: center;
        z-index: 1;
    }
    
    .phone-device {
        width: 300px;
        height: 600px;
        margin: 0 auto;
        position: relative;
        transition: transform 0.3s ease;
    }
    
    .phone-device:hover {
        transform: translateY(-10px);
    }
    
    .phone-frame {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
        position: relative;
        z-index: 2;
        pointer-events: none;
        filter: drop-shadow(0 30px 70px rgba(0,0,0,0.2));
    }
    
    .phone-device:hover .phone-frame {
        filter: drop-shadow(0 35px 80px rgba(0,0,0,0.25));
    }
    
    .phone-screen-wrapper {
        position: absolute;
        top: 7%;
        left: 9.2%;
        right: 9.2%;
        bottom: 7%;
        overflow: hidden;
        z-index: 1;
        border-radius: 29px;
    }
    
    .phone-screen-image {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: cover;
        object-position: top center;
        animation: smoothScroll 20s ease-in-out infinite;
    }
    
    @keyframes smoothScroll {
        0%, 15% {
            object-position: top center;
        }
        45%, 55% {
            object-position: bottom center;
        }
        85%, 100% {
            object-position: top center;
        }
    }
    
    .phone-screen-content {
        padding: 30px 24px;
        color: white;
        text-align: left;
    }
    
    .phone-screen-content h3 {
        font-size: 1.3rem;
        margin-bottom: 12px;
        font-weight: 700;
    }
    
    .phone-screen-content p {
        font-size: 0.85rem;
        opacity: 0.9;
        margin: 0;
    }
    
    .phone-app-icon {
        width: 60px;
        height: 60px;
        background: rgba(255,255,255,0.2);
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
        font-size: 2rem;
    }
    
    /* Responsive - Tablet Landscape */
    @media (max-width: 992px) {
        .app-split-layout {
            grid-template-columns: 1fr;
            gap: 40px;
            padding: 40px 30px;
        }
        
        .app-split-layout::before {
            display: none;
        }
        
        .app-content {
            text-align: center;
        }
        
        .app-content h2 {
            font-size: 2.2rem;
        }
        
        .app-content p {
            font-size: 1.1rem;
        }
        
        .app-stats {
            justify-content: center;
        }
        
        .app-features-list {
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .app-download-actions {
            justify-content: center;
        }
        
        .app-phone-mockup {
            order: -1;
        }
        
        .phone-device {
            width: 240px;
            height: 480px;
        }
    }
    
    /* Responsive - Tablet Portrait */
    @media (max-width: 768px) {
        .app-download-section {
            padding: 70px 15px;
        }
        
        .app-split-layout {
            padding: 35px 25px;
            gap: 35px;
        }
        
        .app-content h2 {
            font-size: 1.9rem;
        }
        
        .app-content p {
            font-size: 1rem;
            margin-bottom: 25px;
        }
        
        .app-stats {
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .app-stat-item {
            padding: 15px 12px;
        }
        
        .app-stat-value {
            font-size: 2rem;
        }
        
        .app-stat-label {
            font-size: 0.8rem;
        }
        
        .app-features-list {
            grid-template-columns: 1fr;
            gap: 8px;
            margin-bottom: 30px;
        }
        
        .app-features-list li {
            padding: 10px 12px;
            font-size: 0.85rem;
        }
        
        .app-install-btn {
            padding: 15px 30px;
            font-size: 1rem;
        }
        
        .app-qr-box {
            padding: 15px;
        }
        
        .app-qr-placeholder {
            width: 90px;
            height: 90px;
        }
        
        .phone-device {
            width: 200px;
            height: 400px;
        }
        
        .phone-screen-wrapper {
            border-radius: 20px;
        }
        
        /* Hide floating shapes on tablet */
        .app-floating-shape {
            display: none;
        }
    }
    
    /* Responsive - Mobile */
    @media (max-width: 576px) {
        .app-download-section {
            padding: 50px 10px;
        }
        
        .app-split-layout {
            padding: 25px 18px;
            gap: 30px;
            border-radius: 18px;
        }
        
        .app-content h2 {
            font-size: 1.6rem;
            line-height: 1.2;
        }
        
        .app-content p {
            font-size: 0.95rem;
            margin-bottom: 20px;
        }
        
        .app-stats {
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .app-stat-item {
            flex: 1 1 calc(33.33% - 10px);
            min-width: 90px;
            padding: 12px 8px;
            border-radius: 12px;
        }
        
        .app-stat-value {
            font-size: 1.6rem;
        }
        
        .app-stat-label {
            font-size: 0.7rem;
        }
        
        .app-features-list li {
            padding: 10px;
            font-size: 0.82rem;
        }
        
        .app-features-list li i {
            width: 20px;
            height: 20px;
            min-width: 20px;
            font-size: 0.6rem;
        }
        
        .app-download-actions {
            flex-direction: column;
            width: 100%;
            gap: 15px;
        }
        
        .app-install-btn {
            width: 100%;
            justify-content: center;
            padding: 14px 25px;
            font-size: 1rem;
            border-radius: 10px;
        }
        
        .app-qr-box {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            padding: 15px 20px;
            border-radius: 12px;
        }
        
        .app-qr-placeholder {
            width: 70px;
            height: 70px;
            margin: 0;
            border-radius: 10px;
        }
        
        .app-qr-box small {
            font-size: 0.8rem;
        }
        
        .phone-device {
            width: 180px;
            height: 360px;
        }
        
        .phone-screen-wrapper {
            border-radius: 16px;
        }
    }
    
    /* Responsive - Small Mobile */
    @media (max-width: 480px) {
        .app-download-section {
            padding: 40px 8px;
        }
        
        .app-split-layout {
            padding: 20px 15px;
            border-radius: 16px;
        }
        
        .app-content h2 {
            font-size: 1.4rem;
        }
        
        .app-content p {
            font-size: 0.9rem;
        }
        
        .app-stat-item {
            padding: 10px 6px;
        }
        
        .app-stat-value {
            font-size: 1.4rem;
        }
        
        .app-stat-label {
            font-size: 0.65rem;
            letter-spacing: 0;
        }
        
        .app-features-list li {
            padding: 8px 10px;
            font-size: 0.78rem;
        }
        
        .app-install-btn {
            padding: 12px 20px;
            font-size: 0.95rem;
        }
        
        .app-install-btn i {
            font-size: 1.1rem;
        }
        
        .phone-device {
            width: 160px;
            height: 320px;
        }
        
        .phone-screen-wrapper {
            border-radius: 14px;
            top: 8%;
            bottom: 8%;
        }
    }
    
    /* Responsive - Extra Small Mobile */
    @media (max-width: 375px) {
        .app-split-layout {
            padding: 18px 12px;
        }
        
        .app-content h2 {
            font-size: 1.25rem;
        }
        
        .app-stats {
            flex-direction: column;
            align-items: stretch;
        }
        
        .app-stat-item {
            flex: 1;
            padding: 12px;
        }
        
        .app-stat-value {
            font-size: 1.5rem;
        }
        
        .app-stat-label {
            font-size: 0.7rem;
        }
        
        .phone-device {
            width: 140px;
            height: 280px;
        }
    }
</style>

<section class="app-download-section">
    <!-- Floating Background Elements -->
    <div class="app-floating-elements">
        <div class="app-floating-shape app-shape-1"></div>
        <div class="app-floating-shape app-shape-2"></div>
        <div class="app-floating-shape app-shape-3"></div>
        <div class="app-floating-shape app-shape-4"></div>
    </div>
    
    <div class="app-download-container">
        <div class="app-split-layout" data-aos="fade-up">
            <div class="app-content">
                <h2><?= htmlspecialchars($heading) ?> <span>📱</span></h2>
                <p><?= htmlspecialchars($description) ?></p>
                
                <div class="app-stats">
                    <div class="app-stat-item">
                        <div class="app-stat-value">50K+</div>
                        <div class="app-stat-label">Downloads</div>
                    </div>
                    <div class="app-stat-item">
                        <div class="app-stat-value">4.8</div>
                        <div class="app-stat-label">Rating</div>
                    </div>
                    <div class="app-stat-item">
                        <div class="app-stat-value">24/7</div>
                        <div class="app-stat-label">Support</div>
                    </div>
                </div>
                
                <ul class="app-features-list">
                    <?php foreach ($features as $feature): ?>
                        <li>
                            <i class="fas fa-check"></i>
                            <?= htmlspecialchars($feature) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                
                <div class="app-download-actions">
                    <button type="button" class="app-install-btn" id="pwaInstallBtn" onclick="handleInstallClick()">
                        <i class="bi bi-download"></i>
                        Install Now
                    </button>
                    
                    <div class="app-qr-box">
                        <div class="app-qr-placeholder">
                            <img src="<?= htmlspecialchars($qr_code_url) ?>" alt="QR Code - Scan to Install">
                        </div>
                        <small>Scan to Install</small>
                    </div>
                </div>
            </div>
            
            <div class="app-phone-mockup" data-aos="fade-left" data-aos-delay="200">
                <div class="phone-device">
                    <div class="phone-screen-wrapper">
                        <img src="<?= htmlspecialchars($phone_screen_image) ?>" alt="App Dashboard Screenshot" class="phone-screen-image">
                    </div>
                    <img src="<?= htmlspecialchars($phone_frame_image) ?>" alt="Mobile Phone" class="phone-frame">
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Register Service Worker and setup PWA from landing page
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('<?= $base_path ?>/app/sw.js', { scope: '<?= $base_path ?>/app/' })
        .then(reg => console.log('SW registered for PWA'))
        .catch(err => console.log('SW registration failed:', err));
}

// Add manifest link dynamically if not present
if (!document.querySelector('link[rel="manifest"]')) {
    const manifestLink = document.createElement('link');
    manifestLink.rel = 'manifest';
    manifestLink.href = '<?= $base_path ?>/app/manifest.php';
    document.head.appendChild(manifestLink);
}

// PWA Install Prompt Handler
let deferredPrompt = null;

// Capture the install prompt event (Chrome/Edge/Android)
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    console.log('PWA install prompt ready');
});

function handleInstallClick() {
    // Check if we have the deferred prompt (Chrome/Android)
    if (deferredPrompt) {
        // Directly trigger native install prompt
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then((choiceResult) => {
            if (choiceResult.outcome === 'accepted') {
                console.log('User accepted PWA install');
            }
            deferredPrompt = null;
        });
    } 
    // iOS Safari - no API available, must show instructions
    else if (/iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream) {
        // For iOS, redirect to app page where they can add to home screen
        alert('To install on iPhone/iPad:\n\n1. Tap the Share button (⬆️) at the bottom\n2. Scroll and tap "Add to Home Screen"\n3. Tap "Add" to confirm');
        window.location.href = '<?= $app_url ?>';
    }
    // Desktop or unsupported - go to install page
    else {
        window.location.href = '<?= $install_url ?>';
    }
}

// Check if already installed
window.addEventListener('appinstalled', () => {
    console.log('PWA was installed');
    deferredPrompt = null;
});
</script>
