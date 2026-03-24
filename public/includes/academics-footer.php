<?php
/**
 * Academics Footer Component
 * Clean professional footer for academics/college pages
 * Uses college-specific settings from system_settings
 */

// Get college system settings
$college_name = getSystemSetting('college_name', null, 'Medical College');
$college_short_name = getSystemSetting('college_short_name', null, 'MC');
$college_tagline = getSystemSetting('college_tagline', null, 'Excellence in Medical Education');
$college_logo_white = getSystemSetting('college_logo_white', null, '');
$college_about = getSystemSetting('college_about', null, 'Shaping the future of healthcare through excellence in medical education, research, and patient care.');

// College contact info (with fallback to hospital settings)
$college_phone = getSystemSetting('college_phone', null, '') ?: getSystemSetting('hospital_phone', null, '+977-1-1234567');
$college_email = getSystemSetting('college_email', null, '') ?: getSystemSetting('hospital_email', null, 'info@medicalcollege.edu.np');
$college_address = getSystemSetting('college_address', null, '') ?: getSystemSetting('hospital_address', null, 'Kathmandu, Nepal');
$college_website = getSystemSetting('college_website', null, '');

// College social media
$college_facebook = getSystemSetting('college_facebook', null, '');
$college_instagram = getSystemSetting('college_instagram', null, '');
$college_youtube = getSystemSetting('college_youtube', null, '');

// Get site config - use college settings
$site_config = [
    'phone' => $college_phone,
    'email' => $college_email,
    'address' => $college_address,
];

// Get programs for footer
$footer_programs = [];
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("
        SELECT id, program_code FROM academic_programs 
        WHERE status = 'active' AND is_active = 1 
        ORDER BY program_type ASC LIMIT 5
    ");
    $stmt->execute();
    $footer_programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $footer_programs = [];
}
?>

<!-- Academics Footer -->
<footer class="acad-footer">
    <div class="container">
        <div class="acad-footer-container">
            <div class="acad-footer-col">
                <?php if (!empty($college_logo_white)): ?>
                <a href="<?php echo asset('pages/academics.php'); ?>" class="acad-footer-logo mb-3 d-block">
                    <img src="<?php echo url($college_logo_white); ?>" alt="<?php echo htmlspecialchars($college_name); ?>" style="max-height: 60px; width: auto;">
                </a>
                <?php else: ?>
                <h4><?php echo htmlspecialchars($college_name); ?></h4>
                <?php endif; ?>
                <p><?php echo htmlspecialchars($college_about ?: 'Shaping the future of healthcare through excellence in medical education, research, and patient care.'); ?></p>
                
                <?php if (!empty($college_facebook) || !empty($college_instagram) || !empty($college_youtube)): ?>
                <div class="acad-social-links mt-3">
                    <?php if (!empty($college_facebook)): ?>
                    <a href="<?php echo htmlspecialchars($college_facebook); ?>" target="_blank" rel="noopener" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($college_instagram)): ?>
                    <a href="<?php echo htmlspecialchars($college_instagram); ?>" target="_blank" rel="noopener" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($college_youtube)): ?>
                    <a href="<?php echo htmlspecialchars($college_youtube); ?>" target="_blank" rel="noopener" title="YouTube"><i class="fab fa-youtube"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="acad-footer-col">
                <h4>Quick Links</h4>
                <ul class="acad-footer-links">
                    <li><a href="<?php echo asset('pages/admissions.php'); ?>">Admissions</a></li>
                    <li><a href="#">Academic Calendar</a></li>
                    <li><a href="#">Student Portal</a></li>
                    <li><a href="#">Library Resources</a></li>
                    <li><a href="#">Faculty Directory</a></li>
                </ul>
            </div>
            <div class="acad-footer-col">
                <h4>Programs</h4>
                <ul class="acad-footer-links">
                    <?php if (!empty($footer_programs)): ?>
                        <?php foreach ($footer_programs as $prog): ?>
                        <li><a href="<?php echo asset('pages/program-details.php?id=' . $prog['id']); ?>"><?php echo htmlspecialchars($prog['program_code']); ?></a></li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li><a href="#">MBBS Program</a></li>
                        <li><a href="#">BDS Program</a></li>
                        <li><a href="#">Nursing Programs</a></li>
                        <li><a href="#">Postgraduate</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="acad-footer-col">
                <h4>Contact Us</h4>
                <ul class="acad-footer-links acad-footer-contact">
                    <li><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($site_config['address']); ?></li>
                    <li><i class="fas fa-phone"></i> <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $site_config['phone']); ?>"><?php echo htmlspecialchars($site_config['phone']); ?></a></li>
                    <li><i class="fas fa-envelope"></i> <a href="mailto:<?php echo htmlspecialchars($site_config['email']); ?>"><?php echo htmlspecialchars($site_config['email']); ?></a></li>
                    <?php if (!empty($college_website)): ?>
                    <li><i class="fas fa-globe"></i> <a href="<?php echo htmlspecialchars($college_website); ?>" target="_blank"><?php echo htmlspecialchars(str_replace(['https://', 'http://'], '', $college_website)); ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="acad-copyright">
            <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($college_name); ?>. All Rights Reserved.</p>
        </div>
    </div>
</footer>

<!-- Academics Page Scripts -->
<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize AOS animations
    AOS.init({
        duration: 800,
        easing: 'ease-out-cubic',
        once: true,
        offset: 50,
        disable: window.innerWidth < 768 ? 'phone' : false
    });
    
    // Mobile menu toggle
    const mobileBtn = document.getElementById('acadMobileMenuBtn');
    const navMenu = document.getElementById('acadNavMenu');
    const header = document.querySelector('.acad-header');
    
    if (mobileBtn && navMenu) {
        // Toggle menu
        mobileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            navMenu.classList.toggle('active');
            document.body.classList.toggle('menu-open');
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-bars');
            icon.classList.toggle('fa-times');
        });
        
        // Close menu when clicking a nav link
        navMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function() {
                navMenu.classList.remove('active');
                document.body.classList.remove('menu-open');
                const icon = mobileBtn.querySelector('i');
                icon.classList.add('fa-bars');
                icon.classList.remove('fa-times');
            });
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (navMenu.classList.contains('active') && 
                !navMenu.contains(e.target) && 
                !mobileBtn.contains(e.target)) {
                navMenu.classList.remove('active');
                document.body.classList.remove('menu-open');
                const icon = mobileBtn.querySelector('i');
                icon.classList.add('fa-bars');
                icon.classList.remove('fa-times');
            }
        });
        
        // Close menu on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && navMenu.classList.contains('active')) {
                navMenu.classList.remove('active');
                document.body.classList.remove('menu-open');
                const icon = mobileBtn.querySelector('i');
                icon.classList.add('fa-bars');
                icon.classList.remove('fa-times');
            }
        });
    }
    
    // Header scroll effect
    if (header) {
        let lastScroll = 0;
        window.addEventListener('scroll', function() {
            const currentScroll = window.pageYOffset;
            
            if (currentScroll > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
            
            lastScroll = currentScroll;
        });
    }
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href !== '#') {
                e.preventDefault();
                const target = document.querySelector(href);
                if (target) {
                    const headerOffset = 80;
                    const elementPosition = target.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - headerOffset;
                    window.scrollTo({ top: offsetPosition, behavior: 'smooth' });
                }
            }
        });
    });
    
    // Counter animation for stats section
    const observerOptions = { threshold: 0.3, rootMargin: '0px' };
    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.querySelectorAll('.acad-stat-count').forEach(counter => {
                    const target = parseInt(counter.dataset.target);
                    const suffix = counter.dataset.suffix || '';
                    if (!isNaN(target) && target > 0) {
                        let current = 0;
                        const duration = 2000;
                        const increment = target / (duration / 20);
                        const timer = setInterval(() => {
                            current += increment;
                            if (current >= target) {
                                counter.innerText = target.toLocaleString() + suffix;
                                clearInterval(timer);
                            } else {
                                counter.innerText = Math.floor(current).toLocaleString();
                            }
                        }, 20);
                    }
                });
                counterObserver.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    const statsSection = document.querySelector('.acad-stats');
    if (statsSection) counterObserver.observe(statsSection);
    
    // Department filter functionality
    document.querySelectorAll('.acad-filter-btn').forEach(button => {
        button.addEventListener('click', function() {
            document.querySelectorAll('.acad-filter-btn').forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            const filter = this.dataset.filter;
            document.querySelectorAll('.acad-dept-card').forEach(card => {
                if (filter === 'all') {
                    card.style.display = 'block';
                    card.style.opacity = '1';
                } else {
                    if (card.dataset.category === filter) {
                        card.style.display = 'block';
                        setTimeout(() => card.style.opacity = '1', 50);
                    } else {
                        card.style.opacity = '0';
                        setTimeout(() => card.style.display = 'none', 300);
                    }
                }
            });
        });
    });
    
    // Program tabs functionality
    const programTabs = document.querySelectorAll('.acad-tab-btn');
    const programCards = document.querySelectorAll('.acad-program-card');
    
    programTabs.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Update active tab
            programTabs.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            const selectedTab = this.getAttribute('data-tab');
            
            // Filter cards
            programCards.forEach(card => {
                const cardType = card.getAttribute('data-type');
                
                if (selectedTab === 'all' || cardType === selectedTab) {
                    card.style.display = 'block';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });
    
    // Video Modal Functionality
    const videoTriggers = document.querySelectorAll('.acad-video-trigger');
    
    if (videoTriggers.length > 0) {
        // Create video modal if not exists
        if (!document.getElementById('acad-video-modal')) {
            const modalHTML = `
                <div id="acad-video-modal" class="acad-video-modal">
                    <div class="acad-video-modal-overlay"></div>
                    <div class="acad-video-modal-content">
                        <button class="acad-video-modal-close">&times;</button>
                        <div class="acad-video-modal-wrapper">
                            <iframe id="acad-video-iframe" src="" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                        </div>
                    </div>
                </div>
            `;
            document.body.insertAdjacentHTML('beforeend', modalHTML);
            
            // Add modal styles
            const modalStyles = `
                <style>
                    .acad-video-modal {
                        position: fixed;
                        top: 0;
                        left: 0;
                        right: 0;
                        bottom: 0;
                        z-index: 9999;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        opacity: 0;
                        visibility: hidden;
                        transition: all 0.3s ease;
                    }
                    .acad-video-modal.active {
                        opacity: 1;
                        visibility: visible;
                    }
                    .acad-video-modal-overlay {
                        position: absolute;
                        top: 0;
                        left: 0;
                        right: 0;
                        bottom: 0;
                        background: rgba(0, 0, 0, 0.9);
                    }
                    .acad-video-modal-content {
                        position: relative;
                        width: 90%;
                        max-width: 900px;
                        transform: scale(0.8);
                        transition: transform 0.3s ease;
                    }
                    .acad-video-modal.active .acad-video-modal-content {
                        transform: scale(1);
                    }
                    .acad-video-modal-close {
                        position: absolute;
                        top: -50px;
                        right: 0;
                        width: 40px;
                        height: 40px;
                        background: rgba(255, 255, 255, 0.1);
                        border: none;
                        color: white;
                        font-size: 2rem;
                        cursor: pointer;
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        transition: all 0.3s ease;
                    }
                    .acad-video-modal-close:hover {
                        background: rgba(255, 255, 255, 0.2);
                        transform: rotate(90deg);
                    }
                    .acad-video-modal-wrapper {
                        position: relative;
                        padding-bottom: 56.25%;
                        height: 0;
                        border-radius: 12px;
                        overflow: hidden;
                        box-shadow: 0 25px 80px rgba(0, 0, 0, 0.5);
                    }
                    .acad-video-modal-wrapper iframe {
                        position: absolute;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                    }
                </style>
            `;
            document.head.insertAdjacentHTML('beforeend', modalStyles);
        }
        
        const modal = document.getElementById('acad-video-modal');
        const iframe = document.getElementById('acad-video-iframe');
        const closeBtn = modal.querySelector('.acad-video-modal-close');
        const overlay = modal.querySelector('.acad-video-modal-overlay');
        
        videoTriggers.forEach(trigger => {
            trigger.addEventListener('click', function(e) {
                e.preventDefault();
                const videoUrl = this.dataset.video;
                if (videoUrl) {
                    iframe.src = videoUrl + '?autoplay=1';
                    modal.classList.add('active');
                    document.body.style.overflow = 'hidden';
                }
            });
        });
        
        function closeModal() {
            modal.classList.remove('active');
            iframe.src = '';
            document.body.style.overflow = '';
        }
        
        closeBtn.addEventListener('click', closeModal);
        overlay.addEventListener('click', closeModal);
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.classList.contains('active')) {
                closeModal();
            }
        });
    }
});
</script>
</body>
</html>
