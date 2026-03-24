<?php
/**
 * MyMediq BNH - Modern Medical Footer Template
 * Professional healthcare design
 * Version: 2.0
 */

// Include popup component
include_once __DIR__ . '/components/popup.php';
?>

<!-- Footer External CSS -->
<link rel="stylesheet" href="<?php echo asset('css/footer.css'); ?>?v=<?php echo time(); ?>">

<!-- Footer CSS Variables - Dynamic Theme Colors -->
<style>
:root {
    --footer-primary: <?php echo getSystemSetting('theme_primary_color', null, '#0f477c'); ?>;
    --footer-secondary: <?php echo getSystemSetting('secondary_color', null, '#ca2027'); ?>;
    --footer-accent: <?php echo getSystemSetting('accent_color', null, '#23a2e1'); ?>;
}
</style>

    <!-- ===== MODERN MEDICAL FOOTER ===== -->
    <footer class="footer">
        
        <!-- Emergency Strip -->
        <?php 
        $emergency_phone = getSystemSetting('emergency_phone') ?: getSystemSetting('hospital_phone');
        if ($emergency_phone): 
        ?>
        <div class="footer-emergency-strip">
            <div class="container">
                <div class="emergency-item">
                    <i class="fas fa-ambulance"></i>
                    <span>24/7 Emergency:</span>
                    <a href="tel:<?php echo $emergency_phone; ?>"><?php echo $emergency_phone; ?></a>
                </div>
                <div class="emergency-item">
                    <i class="fas fa-clock"></i>
                    <span>We're here for you around the clock</span>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Footer Main Content -->
        <div class="footer-main">
            <div class="footer-container">
                <div class="footer-grid">
                    
                    <!-- Brand Column -->
                    <div class="footer-brand">
                        <?php 
                        // Use white logo for dark footer background, fallback to regular logo
                        $hospital_logo_white = getSystemSetting('hospital_logo_white');
                        $hospital_logo = getSystemSetting('hospital_logo');
                        $footer_logo = !empty($hospital_logo_white) ? $hospital_logo_white : $hospital_logo;
                        
                        if (!empty($footer_logo)): ?>
                            <img src="<?php echo asset($footer_logo); ?>" alt="<?php echo getSystemSetting('hospital_name'); ?>" class="footer-logo">
                        <?php else: ?>
                            <h3 class="footer-brand-name"><?php echo getSystemSetting('hospital_name', null, 'MyMediq Hospital'); ?></h3>
                        <?php endif; ?>
                        
                        <?php if (getSystemSetting('hospital_tagline')): ?>
                        <p class="footer-tagline"><?php echo getSystemSetting('hospital_tagline'); ?></p>
                        <?php endif; ?>
                        
                        <p>Providing exceptional healthcare services with compassion and cutting-edge medical technology.</p>
                    </div>
                    
                    <!-- Quick Links Column -->
                    <div class="footer-column">
                        <h4>Quick Links</h4>
                        <ul class="footer-links">
                            <?php 
                            $footer_menu = getMenuItems(5);
                            if (!empty($footer_menu)) {
                                foreach ($footer_menu as $menu_item): 
                                    if (is_null($menu_item['parent_id'])): 
                            ?>
                                    <li>
                                        <a href="<?php echo htmlspecialchars($menu_item['url'] ?: '#'); ?>">
                                            <?php echo htmlspecialchars($menu_item['title']); ?>
                                        </a>
                                    </li>
                            <?php 
                                    endif;
                                endforeach; 
                            } else {
                                // Default links if no menu
                                $default_links = ['About Us', 'Our Doctors', 'Departments', 'Services', 'Contact Us'];
                                foreach ($default_links as $link):
                            ?>
                                    <li><a href="<?php echo url(strtolower(str_replace(' ', '-', $link))); ?>"><?php echo $link; ?></a></li>
                            <?php endforeach; } ?>
                        </ul>
                    </div>
                    
                    <!-- Online Services Column -->
                    <div class="footer-column">
                        <h4>Online Services</h4>
                        <ul class="footer-links">
                            <li><a href="<?php echo url('find-doctors'); ?>">Book Appointment</a></li>
                            <li><a href="<?php echo url('online-reports'); ?>">Lab Reports</a></li>
                            <li><a href="<?php echo url('contact-us'); ?>">Contact Us</a></li>
                        </ul>
                    </div>
                    
                    <!-- Contact Column -->
                    <div class="footer-column">
                        <h4>Contact Us</h4>
                        <div class="contact-info">
                            
                            <?php if (getSystemSetting('hospital_address')): ?>
                            <div class="contact-item">
                                <p><?php echo getSystemSetting('hospital_address'); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (getSystemSetting('hospital_phone')): ?>
                            <div class="contact-item">
                                <a href="tel:<?php echo getSystemSetting('hospital_phone'); ?>"><?php echo getSystemSetting('hospital_phone'); ?></a>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (getSystemSetting('hospital_email')): ?>
                            <div class="contact-item">
                                <a href="mailto:<?php echo getSystemSetting('hospital_email'); ?>"><?php echo getSystemSetting('hospital_email'); ?></a>
                            </div>
                            <?php endif; ?>
                            
                        </div>
                        
                        <!-- Social Links -->
                        <?php 
                        $hasSocialMedia = getSystemSetting('social_facebook') || 
                                         getSystemSetting('social_twitter') || 
                                         getSystemSetting('social_instagram') || 
                                         getSystemSetting('social_linkedin') || 
                                         getSystemSetting('social_youtube');
                        if ($hasSocialMedia): 
                        ?>
                        <div class="footer-social-section">
                            <div class="social-links" style="display: flex !important; flex-direction: row !important; flex-wrap: wrap !important; gap: 10px !important; align-items: center !important; justify-content: flex-start !important;">
                                <?php if (getSystemSetting('social_facebook')): ?>
                                <a href="<?php echo getSystemSetting('social_facebook'); ?>" target="_blank" class="social-link facebook" title="Facebook">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (getSystemSetting('social_twitter')): ?>
                                <a href="<?php echo getSystemSetting('social_twitter'); ?>" target="_blank" class="social-link twitter" title="Twitter">
                                    <i class="fab fa-twitter"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (getSystemSetting('social_instagram')): ?>
                                <a href="<?php echo getSystemSetting('social_instagram'); ?>" target="_blank" class="social-link instagram" title="Instagram">
                                    <i class="fab fa-instagram"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (getSystemSetting('social_linkedin')): ?>
                                <a href="<?php echo getSystemSetting('social_linkedin'); ?>" target="_blank" class="social-link linkedin" title="LinkedIn">
                                    <i class="fab fa-linkedin-in"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (getSystemSetting('social_youtube')): ?>
                                <a href="<?php echo getSystemSetting('social_youtube'); ?>" target="_blank" class="social-link youtube" title="YouTube">
                                    <i class="fab fa-youtube"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                </div>
            </div>
        </div>
        
        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="footer-container">
                <div class="footer-bottom-content">
                    <p class="footer-copyright">
                        &copy; <?php echo date('Y'); ?> <strong><?php echo getSystemSetting('hospital_name', null, 'MyMediq Hospital'); ?></strong>. All Rights Reserved.<br>
                        Powered by <?php echo defined('APP_NAME') ? APP_NAME : 'MyMediQ HMIS'; ?>.
                    </p>
                    <div class="footer-bottom-links">
                        <a href="<?php echo url('privacy-policy'); ?>">Privacy Policy</a>
                        <a href="<?php echo url('terms-conditions'); ?>">Terms of Service</a>
                        <a href="<?php echo url('sitemap'); ?>">Sitemap</a>
                    </div>
                </div>
            </div>
        </div>
        
    </footer>
    
    <!-- Back to Top Button -->
    <button class="back-to-top" id="backToTop" title="Back to Top">
        <i class="fas fa-chevron-up"></i>
    </button>

    <!-- JavaScript -->
    <script src="<?php echo asset('js/jquery.min.js'); ?>?v=<?php echo time(); ?>"></script>
    
    <!-- Homepage specific jQuery-dependent scripts -->
    <?php if (basename($_SERVER['REQUEST_URI']) === '/' || basename($_SERVER['PHP_SELF']) === 'index.php'): ?>
    <script src="<?php echo asset('js/aos.js'); ?>?v=<?php echo time(); ?>"></script>
    <script src="<?php echo asset('js/modern-hero-slider.js'); ?>?v=<?php echo time(); ?>"></script>
    <?php endif; ?>
    
    <!-- General scripts -->
    <script src="<?php echo asset('js/popper.min.js'); ?>?v=<?php echo time(); ?>"></script>
    <script src="<?php echo asset('js/bootstrap.min.js'); ?>?v=<?php echo time(); ?>"></script>
    <script src="<?php echo asset('js/application.js'); ?>?v=<?php echo time(); ?>"></script>
    
    <!-- Back to Top Button Script -->
    <script>
    (function() {
        const backToTop = document.getElementById('backToTop');
        if (backToTop) {
            // Show/hide button based on scroll position
            window.addEventListener('scroll', function() {
                if (window.pageYOffset > 300) {
                    backToTop.classList.add('visible');
                } else {
                    backToTop.classList.remove('visible');
                }
            });
            
            // Smooth scroll to top on click
            backToTop.addEventListener('click', function() {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        }
    })();
    </script>

</body>
</html>