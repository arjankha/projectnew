<?php
/**
 * CTA Section
 * Call-to-action with admission info and student resources
 */

$hospital_name = getSystemSetting('hospital_name') ?? 'Medical College';
?>

<section class="acad-cta-section">
    <div class="container">
        <div class="acad-cta-grid">
            <div class="acad-cta-box acad-cta-admission">
                <h3>Admission Enquiry</h3>
                <p>Interested in joining our prestigious institution? Get in touch with our admissions team.</p>
                <ul class="acad-cta-list">
                    <li><i class="fas fa-phone-alt"></i> <?php echo getSystemSetting('hospital_phone') ?? '+977-XXX-XXXXXXX'; ?></li>
                    <li><i class="fas fa-envelope"></i> <?php echo getSystemSetting('hospital_email') ?? 'admissions@example.com'; ?></li>
                    <li><i class="fas fa-clock"></i> Mon - Fri: 9:00 AM - 5:00 PM</li>
                </ul>
                <a href="?page=contact" class="acad-cta-btn">Contact Admissions</a>
            </div>
            
            <div class="acad-cta-box acad-cta-resources">
                <h3>Student Resources</h3>
                <p>Access essential resources and support services available to our students.</p>
                <div class="acad-resource-links">
                    <a href="#" class="acad-resource-link"><i class="fas fa-book"></i> Library Portal</a>
                    <a href="#" class="acad-resource-link"><i class="fas fa-laptop"></i> E-Learning Platform</a>
                    <a href="#" class="acad-resource-link"><i class="fas fa-file-alt"></i> Exam Schedule</a>
                    <a href="#" class="acad-resource-link"><i class="fas fa-calendar"></i> Academic Calendar</a>
                </div>
            </div>
        </div>
    </div>
</section>
