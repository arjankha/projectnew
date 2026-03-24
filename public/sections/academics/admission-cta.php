<?php
/**
 * Admission Info Section
 * Database-driven admission information and CTA
 */

// Get contact info from settings
$admission_phone = getSystemSetting('admission_phone', null, getSystemSetting('hospital_phone', null, '+977-1-1234567'));
$admission_email = getSystemSetting('admission_email', null, getSystemSetting('hospital_email', null, 'admissions@college.edu.np'));

// Get content from CMS
$admission_title = getAcademicsContent('academics_admission_title', 'Begin Your Medical Journey');
$admission_description = getAcademicsContent('academics_admission_description', 'Take the first step towards a rewarding career in healthcare. Join our community of future doctors, nurses, and healthcare professionals.');
$admission_open = getAcademicsContent('academics_admission_open', 'yes') === 'yes';
$admission_deadline = getAcademicsContent('academics_admission_deadline', '');
?>

<section class="acad-admission-section" id="admissions">
    <div class="container">
        <div class="acad-admission-wrapper" data-aos="fade-up">
            <div class="acad-admission-content">
                <div class="acad-admission-badge">
                    <?php if ($admission_open): ?>
                    <span class="acad-badge-open"><i class="fas fa-circle"></i> Admissions Open</span>
                    <?php else: ?>
                    <span class="acad-badge-closed"><i class="fas fa-clock"></i> Coming Soon</span>
                    <?php endif; ?>
                </div>
                
                <h2><?php echo htmlspecialchars($admission_title); ?></h2>
                <p><?php echo htmlspecialchars($admission_description); ?></p>
                
                <?php if (!empty($admission_deadline)): ?>
                <div class="acad-deadline-notice">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Application Deadline: <strong><?php echo htmlspecialchars($admission_deadline); ?></strong></span>
                </div>
                <?php endif; ?>
                
                <div class="acad-admission-steps">
                    <div class="acad-step">
                        <div class="acad-step-number">1</div>
                        <div class="acad-step-text">
                            <strong>Choose Program</strong>
                            <span>Browse our academic programs</span>
                        </div>
                    </div>
                    <div class="acad-step">
                        <div class="acad-step-number">2</div>
                        <div class="acad-step-text">
                            <strong>Apply Online</strong>
                            <span>Complete the application form</span>
                        </div>
                    </div>
                    <div class="acad-step">
                        <div class="acad-step-number">3</div>
                        <div class="acad-step-text">
                            <strong>Get Admitted</strong>
                            <span>Receive your admission letter</span>
                        </div>
                    </div>
                </div>
                
                <div class="acad-admission-actions">
                    <a href="<?php echo asset('pages/admissions.php'); ?>" class="acad-btn acad-btn-primary acad-btn-lg">
                        <i class="fas fa-file-alt"></i> Apply Now
                    </a>
                    <a href="<?php echo asset('pages/programs.php'); ?>" class="acad-btn acad-btn-outline">
                        <i class="fas fa-list"></i> View Programs
                    </a>
                </div>
            </div>
            
            <div class="acad-admission-contact">
                <h4><i class="fas fa-headset"></i> Need Assistance?</h4>
                <p>Our admissions team is here to help you with the application process.</p>
                <ul class="acad-contact-list">
                    <li>
                        <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $admission_phone); ?>">
                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($admission_phone); ?>
                        </a>
                    </li>
                    <li>
                        <a href="mailto:<?php echo htmlspecialchars($admission_email); ?>">
                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($admission_email); ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo asset('pages/contact-us.php'); ?>">
                            <i class="fas fa-comments"></i> Contact Form
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</section>
