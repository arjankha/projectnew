<?php
/**
 * Get In Touch Page - Social Media Links (Linktree Style)
 * Uses system theme and CSS from public folder
 */

// Include initial setup for common includes and configurations
include_once '../includes/initial.php';

// Page specific variables
$current_page = 'get-in-touch';

// Get SEO data from database
if (function_exists('generatePageSEO')) {
    $page_seo = generatePageSEO('get-in-touch');
    $page_title = $page_seo['title'] ?? 'Get In Touch';
    $page_description = $page_seo['description'] ?? 'Connect with us on social media';
    $page_keywords = $page_seo['keywords'] ?? '';
    $canonical_url = $page_seo['canonical_url'] ?? '';
    $og_title = $page_seo['og_title'] ?? $page_title;
    $og_description = $page_seo['og_description'] ?? $page_description;
    $og_image = $page_seo['og_image'] ?? '';
    $robots_meta = $page_seo['robots_meta'] ?? 'index, follow';
}

// Include header with navigation
include_once '../includes/header.php';
include_once '../includes/content_helper.php';

// Get system settings for social links and contact info  
$linktree_config = [
    'site_name' => getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital'),
    'site_tagline' => getSystemSetting('hospital_tagline', 'hospital', 'Excellence in Healthcare'),
    'hospital_logo' => getSystemSetting('hospital_logo', null, ''),
    'emergency_number' => getSystemSetting('emergency_number', 'hospital', '') ?: getSystemSetting('emergency_phone', null, '+977-021-571042'),
    'hospital_phone' => getSystemSetting('hospital_phone', 'hospital', '') ?: getSystemSetting('phone', null, '+977-021-571042'),
    'hospital_email' => getSystemSetting('hospital_email', 'hospital', '') ?: getSystemSetting('email', null, 'info@mediqbnh.com'),
    'hospital_address' => getSystemSetting('hospital_address', 'hospital', ''),
    'social_facebook' => getSystemSetting('social_facebook') ?: getSystemSetting('facebook_url'),
    'social_twitter' => getSystemSetting('social_twitter') ?: getSystemSetting('twitter_url'),
    'social_instagram' => getSystemSetting('social_instagram') ?: getSystemSetting('instagram_url'),
    'social_linkedin' => getSystemSetting('social_linkedin') ?: getSystemSetting('linkedin_url'),
    'social_youtube' => getSystemSetting('social_youtube') ?: getSystemSetting('youtube_url') ?: getSystemSetting('youtube'),
    'social_tiktok' => getSystemSetting('social_tiktok') ?: getSystemSetting('tiktok_url') ?: getSystemSetting('tiktok'),
    'social_whatsapp' => getSystemSetting('social_whatsapp') ?: getSystemSetting('whatsapp'),
    'social_viber' => getSystemSetting('social_viber') ?: getSystemSetting('viber'),
];

// ...existing code...
?>

<style>
/* Get In Touch Page Styles - Using System Theme Variables */
:root {
    --linktree-primary: var(--db-primary, #1a73e8);
    --linktree-secondary: var(--db-secondary, #ca2027);
    --linktree-accent: var(--db-accent, #1d9315);
}

.linktree-section {
    padding: 80px 0;
    background: #f8f9fa;
}

.linktree-section .container {
    max-width: 900px;
    margin: 0 auto;
    padding: 0 20px;
}

/* CTA Banner */
.cta-banner {
    text-align: center;
    padding: 40px;
    background: var(--db-primary);
    color: white;
    border-radius: 20px;
    margin-bottom: 40px;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
}

.cta-banner h2 {
    font-size: 2rem;
    margin-bottom: 15px;
    color: white;
}

.cta-banner p {
    font-size: 1.1rem;
    margin-bottom: 25px;
    opacity: 0.9;
    color: white;
}

.cta-icons {
    display: flex;
    justify-content: center;
    gap: 25px;
    font-size: 2rem;
    flex-wrap: wrap;
}

.cta-icons a {
    color: white;
    transition: transform 0.3s ease;
    display: inline-block;
}

.cta-icons a:hover {
    transform: scale(1.2);
}

/* Section Cards */
.link-card {
    background-color: white;
    border-radius: 20px;
    padding: 35px;
    margin-bottom: 30px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.link-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.12);
}

.link-card-title {
    color: var(--linktree-primary);
    font-size: 1.5rem;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 15px;
    border-bottom: 2px solid rgba(var(--primary-rgb, 35, 69, 139), 0.1);
}

.link-card-title i {
    font-size: 1.4rem;
}

/* Quick Actions Grid */
.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
}

.action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 18px 25px;
    background: var(--db-primary);
    color: white !important;
    text-decoration: none;
    border-radius: 14px;
    font-weight: 600;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.action-btn:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(var(--db-primary-rgb, 35, 69, 139), 0.3);
    color: white !important;
    text-decoration: none;
}

.action-btn.emergency-btn {
    background: var(--db-secondary, #dc3545);
}

.action-btn.emergency-btn:hover {
    box-shadow: 0 12px 25px rgba(220, 53, 69, 0.4);
}

.action-btn.whatsapp-btn {
    background: #25d366;
}

.action-btn.whatsapp-btn:hover {
    box-shadow: 0 12px 25px rgba(37, 211, 102, 0.4);
}

/* Contact Info Grid */
.contact-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 25px;
}

.contact-box {
    display: flex;
    align-items: flex-start;
    gap: 18px;
    padding: 5px 0;
}

.contact-box-icon {
    width: 55px;
    height: 55px;
    background: rgba(var(--db-primary-rgb, 35, 69, 139), 0.1);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--linktree-primary);
    font-size: 1.5rem;
    flex-shrink: 0;
}

.contact-box-info h4 {
    font-size: 1.1rem;
    margin-bottom: 6px;
    color: #333;
    font-weight: 600;
}

.contact-box-info p {
    color: #666;
    font-size: 1rem;
    margin: 0;
    line-height: 1.5;
}

.contact-box-info a {
    color: var(--linktree-primary);
    text-decoration: none;
    transition: color 0.3s ease;
}

.contact-box-info a:hover {
    color: var(--linktree-secondary);
    text-decoration: underline;
}

/* Social Links */
.social-links-list {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.social-link-item {
    display: flex;
    align-items: center;
    padding: 20px 28px;
    background-color: #f8f9fa;
    border-radius: 14px;
    text-decoration: none;
    color: #333;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.social-link-item:hover {
    background-color: rgba(var(--primary-rgb, 35, 69, 139), 0.05);
    transform: translateX(8px);
    border-color: var(--linktree-primary);
    text-decoration: none;
    color: #333;
}

.social-link-icon {
    width: 55px;
    height: 55px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    margin-right: 22px;
    color: white;
    flex-shrink: 0;
    transition: transform 0.3s ease;
}

.social-link-item:hover .social-link-icon {
    transform: scale(1.1);
}

.social-link-icon.facebook { background-color: #1877f2; }
.social-link-icon.instagram { background: #c13584; }
.social-link-icon.linkedin { background-color: #0a66c2; }
.social-link-icon.tiktok { background-color: #000000; }
.social-link-icon.twitter { background-color: #1da1f2; }
.social-link-icon.youtube { background-color: #ff0000; }
.social-link-icon.whatsapp { background-color: #25d366; }
.social-link-icon.viber { background-color: #7360f2; }

.social-link-text h4 {
    font-size: 1.2rem;
    margin-bottom: 5px;
    font-weight: 600;
    color: #333;
}

.social-link-text p {
    color: #666;
    font-size: 0.95rem;
    margin: 0;
}

/* Bottom CTA */
.bottom-cta {
    text-align: center;
    padding: 40px;
    background: #f8f9fa;
    border-radius: 20px;
    margin-top: 20px;
}

.bottom-cta p {
    font-size: 1.1rem;
    color: #666;
    margin-bottom: 10px;
}

.bottom-cta .highlight {
    color: var(--linktree-primary);
    font-weight: 700;
}

.bottom-cta .heart {
    color: var(--linktree-secondary);
}

/* Responsive */
@media (max-width: 768px) {
    .linktree-section {
        padding: 60px 0;
    }
    
    .cta-banner {
        padding: 30px 20px;
    }
    
    .cta-banner h2 {
        font-size: 1.6rem;
    }
    
    .link-card {
        padding: 25px 20px;
    }
    
    .social-link-item {
        padding: 18px 20px;
    }
    
    .contact-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .quick-actions-grid {
        grid-template-columns: 1fr;
    }
    
    .social-link-item {
        flex-direction: column;
        text-align: center;
        padding: 25px 20px;
    }
    
    .social-link-icon {
        margin-right: 0;
        margin-bottom: 15px;
    }
    
    .cta-icons {
        gap: 18px;
        font-size: 1.8rem;
    }
}
</style>

<!-- Linktree Style Content Section -->
<section class="linktree-section">
    <div class="container">
        
        <!-- Social Media Links Section - First -->
        <div class="link-card">
            <h3 class="link-card-title"><i class="fas fa-share-alt"></i> Connect With Us</h3>
            <div class="social-links-list">
                <?php if (!empty($linktree_config['social_facebook'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_facebook']); ?>" target="_blank" class="social-link-item">
                    <div class="social-link-icon facebook">
                        <i class="fab fa-facebook-f"></i>
                    </div>
                    <div class="social-link-text">
                        <h4>Facebook Page</h4>
                        <p>Follow our main page for updates and announcements</p>
                    </div>
                </a>
                <?php endif; ?>
                
                <?php if (!empty($linktree_config['social_instagram'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_instagram']); ?>" target="_blank" class="social-link-item">
                    <div class="social-link-icon instagram">
                        <i class="fab fa-instagram"></i>
                    </div>
                    <div class="social-link-text">
                        <h4>Instagram</h4>
                        <p>Follow for health tips and stories</p>
                    </div>
                </a>
                <?php endif; ?>
                
                <?php if (!empty($linktree_config['social_linkedin'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_linkedin']); ?>" target="_blank" class="social-link-item">
                    <div class="social-link-icon linkedin">
                        <i class="fab fa-linkedin-in"></i>
                    </div>
                    <div class="social-link-text">
                        <h4>LinkedIn</h4>
                        <p>Connect with us professionally and see career opportunities</p>
                    </div>
                </a>
                <?php endif; ?>
                
                <?php if (!empty($linktree_config['social_tiktok'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_tiktok']); ?>" target="_blank" class="social-link-item">
                    <div class="social-link-icon tiktok">
                        <i class="fab fa-tiktok"></i>
                    </div>
                    <div class="social-link-text">
                        <h4>TikTok</h4>
                        <p>Short health videos and updates</p>
                    </div>
                </a>
                <?php endif; ?>
                
                <?php if (!empty($linktree_config['social_youtube'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_youtube']); ?>" target="_blank" class="social-link-item">
                    <div class="social-link-icon youtube">
                        <i class="fab fa-youtube"></i>
                    </div>
                    <div class="social-link-text">
                        <h4>YouTube</h4>
                        <p>Watch our health education videos</p>
                    </div>
                </a>
                <?php endif; ?>
                
                <?php if (!empty($linktree_config['social_twitter'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_twitter']); ?>" target="_blank" class="social-link-item">
                    <div class="social-link-icon twitter">
                        <i class="fab fa-twitter"></i>
                    </div>
                    <div class="social-link-text">
                        <h4>Twitter</h4>
                        <p>Latest news and health updates</p>
                    </div>
                </a>
                <?php endif; ?>
                
                <?php if (!empty($linktree_config['social_whatsapp'])): ?>
                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $linktree_config['social_whatsapp']); ?>" target="_blank" class="social-link-item">
                    <div class="social-link-icon whatsapp">
                        <i class="fab fa-whatsapp"></i>
                    </div>
                    <div class="social-link-text">
                        <h4>WhatsApp</h4>
                        <p>Chat with us directly for inquiries</p>
                    </div>
                </a>
                <?php endif; ?>
                
                <?php if (!empty($linktree_config['social_viber'])): ?>
                <a href="viber://chat?number=<?php echo preg_replace('/[^0-9]/', '', $linktree_config['social_viber']); ?>" class="social-link-item">
                    <div class="social-link-icon viber">
                        <i class="fab fa-viber"></i>
                    </div>
                    <div class="social-link-text">
                        <h4>Viber</h4>
                        <p>Message us on Viber</p>
                    </div>
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Call to Action Banner - Second -->
        <div class="cta-banner">
            <h2><i class="fas fa-heart me-2"></i> Like, Follow & Share!</h2>
            <p>Help us reach more people in need of quality healthcare services.</p>
            <div class="cta-icons">
                <?php if (!empty($linktree_config['social_facebook'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_facebook']); ?>" target="_blank" title="Facebook"><i class="fab fa-facebook"></i></a>
                <?php endif; ?>
                <?php if (!empty($linktree_config['social_instagram'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_instagram']); ?>" target="_blank" title="Instagram"><i class="fab fa-instagram"></i></a>
                <?php endif; ?>
                <?php if (!empty($linktree_config['social_linkedin'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_linkedin']); ?>" target="_blank" title="LinkedIn"><i class="fab fa-linkedin"></i></a>
                <?php endif; ?>
                <?php if (!empty($linktree_config['social_tiktok'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_tiktok']); ?>" target="_blank" title="TikTok"><i class="fab fa-tiktok"></i></a>
                <?php endif; ?>
                <?php if (!empty($linktree_config['social_youtube'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_youtube']); ?>" target="_blank" title="YouTube"><i class="fab fa-youtube"></i></a>
                <?php endif; ?>
                <?php if (!empty($linktree_config['social_twitter'])): ?>
                <a href="<?php echo htmlspecialchars($linktree_config['social_twitter']); ?>" target="_blank" title="Twitter"><i class="fab fa-twitter"></i></a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions Section - Third -->
        <div class="link-card">
            <h3 class="link-card-title"><i class="fas fa-bolt"></i> Quick Actions</h3>
            <div class="quick-actions-grid">
                <?php if (!empty($linktree_config['emergency_number'])): ?>
                <a href="tel:<?php echo htmlspecialchars($linktree_config['emergency_number']); ?>" class="action-btn emergency-btn">
                    <i class="fas fa-phone-volume"></i> Emergency Call
                </a>
                <?php endif; ?>
                
                <a href="<?php echo url('find-doctors'); ?>" class="action-btn">
                    <i class="fas fa-calendar-check"></i> Book Appointment
                </a>
                
                <?php if (!empty($linktree_config['social_whatsapp'])): ?>
                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $linktree_config['social_whatsapp']); ?>" target="_blank" class="action-btn whatsapp-btn">
                    <i class="fab fa-whatsapp"></i> WhatsApp
                </a>
                <?php endif; ?>
                
                <a href="<?php echo url('contact-us'); ?>" class="action-btn">
                    <i class="fas fa-envelope"></i> Contact Form
                </a>
            </div>
        </div>
        
        <!-- Contact Information Section - Fourth -->
        <div class="link-card">
            <h3 class="link-card-title"><i class="fas fa-address-card"></i> Contact Information</h3>
            <div class="contact-grid">
                <?php if (!empty($linktree_config['hospital_phone'])): ?>
                <div class="contact-box">
                    <div class="contact-box-icon">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div class="contact-box-info">
                        <h4>Phone</h4>
                        <p><a href="tel:<?php echo htmlspecialchars($linktree_config['hospital_phone']); ?>"><?php echo htmlspecialchars($linktree_config['hospital_phone']); ?></a></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($linktree_config['emergency_number'])): ?>
                <div class="contact-box">
                    <div class="contact-box-icon">
                        <i class="fas fa-ambulance"></i>
                    </div>
                    <div class="contact-box-info">
                        <h4>Emergency</h4>
                        <p><a href="tel:<?php echo htmlspecialchars($linktree_config['emergency_number']); ?>"><?php echo htmlspecialchars($linktree_config['emergency_number']); ?></a></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($linktree_config['hospital_email'])): ?>
                <div class="contact-box">
                    <div class="contact-box-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="contact-box-info">
                        <h4>Email</h4>
                        <p><a href="mailto:<?php echo htmlspecialchars($linktree_config['hospital_email']); ?>"><?php echo htmlspecialchars($linktree_config['hospital_email']); ?></a></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($linktree_config['hospital_address'])): ?>
                <div class="contact-box">
                    <div class="contact-box-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="contact-box-info">
                        <h4>Address</h4>
                        <p><a href="https://maps.google.com/?q=<?php echo urlencode($linktree_config['hospital_address']); ?>" target="_blank"><?php echo htmlspecialchars($linktree_config['hospital_address']); ?></a></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- ...existing code... -->
        
    </div>
</section>

<?php
// Include modern footer
include_once '../includes/footer.php';
?>
