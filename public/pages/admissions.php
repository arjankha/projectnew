<?php
/**
 * Admissions Page
 * Admissions information and inquiry form
 * Using centralized college layout
 */

// Include centralized college setup
include_once '../includes/college-initial.php';

// Page specific variables
$current_page = 'admissions';

// Get selected program if passed
$selected_program_id = isset($_GET['program']) ? intval($_GET['program']) : 0;
$selected_program = null;

// Get SEO data
$page_seo = generatePageSEO('admissions');
$page_title = $page_seo['title'] ?: 'Admissions - ' . $college['name'];
$page_description = $page_seo['description'] ?: 'Apply for our medical education programs. Start your journey in healthcare today.';
$page_keywords = $page_seo['keywords'] ?: 'admissions, apply, medical college, enrollment';
$canonical_url = $page_seo['canonical_url'];
$og_title = $page_seo['og_title'];
$og_description = $page_seo['og_description'];
$og_image = $page_seo['og_image'];
$robots_meta = $page_seo['robots_meta'];

// Start college layout
startCollegeLayout();
include_once '../includes/content_helper.php';

// Get programs for dropdown
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query("
        SELECT id, program_name, program_type, duration_years 
        FROM academic_programs 
        WHERE status = 'active' AND is_active = 1 
        ORDER BY program_name ASC
    ");
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get selected program details
    if ($selected_program_id > 0) {
        foreach ($programs as $prog) {
            if ($prog['id'] == $selected_program_id) {
                $selected_program = $prog;
                break;
            }
        }
    }
} catch (Exception $e) {
    error_log("Admissions page error: " . $e->getMessage());
    $programs = [];
}

// Get theme colors
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#0056A3';
$accent_color = $theme_colors['accent_color'] ?? '#00A89D';

// Hero Configuration
$hero_config = [
    'badge_icon' => 'fas fa-user-graduate',
    'badge_text' => 'Join Our Community',
    'title' => 'Admissions',
    'subtitle' => 'Begin your journey in medical education. Applications are now open for the upcoming academic session.'
];

// Include Hero Component
include_once '../includes/components/hero-section.php';
?>

<style>
:root {
    --primary-blue: <?= $primary_color ?>;
    --medical-teal: <?= $accent_color ?>;
    --dark-gray: #2D3748;
    --medium-gray: #718096;
    --light-gray: #F8F9FA;
    --white: #FFFFFF;
    --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
    --border-radius: 8px;
}

/* Breadcrumb */
.breadcrumb-section {
    background: var(--white);
    padding: 20px 0;
    border-bottom: 1px solid #e2e8f0;
}

.breadcrumb {
    display: flex;
    align-items: center;
    gap: 10px;
    list-style: none;
    margin: 0;
    padding: 0;
}

.breadcrumb li {
    display: flex;
    align-items: center;
    gap: 10px;
}

.breadcrumb a {
    color: var(--primary-blue);
    text-decoration: none;
}

.breadcrumb a:hover {
    text-decoration: underline;
}

.breadcrumb li:last-child {
    color: var(--medium-gray);
}

/* Admission Steps */
.steps-section {
    padding: 80px 0;
    background: var(--light-gray);
}

.section-title {
    text-align: center;
    margin-bottom: 50px;
}

.section-title h2 {
    font-size: 2.5rem;
    color: var(--primary-blue);
    position: relative;
    display: inline-block;
    margin-bottom: 0;
}

.section-title h2::after {
    content: '';
    position: absolute;
    width: 60px;
    height: 4px;
    background-color: var(--medical-teal);
    bottom: -12px;
    left: 50%;
    transform: translateX(-50%);
    border-radius: 2px;
}

.section-title p {
    font-size: 1.1rem;
    color: var(--medium-gray);
    max-width: 700px;
    margin: 25px auto 0;
}

.steps-container {
    display: flex;
    justify-content: space-between;
    max-width: 1000px;
    margin: 0 auto;
    position: relative;
}

.steps-container::before {
    content: '';
    position: absolute;
    top: 40px;
    left: 10%;
    right: 10%;
    height: 4px;
    background: #e2e8f0;
    z-index: 1;
}

.step-item {
    flex: 1;
    text-align: center;
    position: relative;
    z-index: 2;
}

.step-circle {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: var(--white);
    border: 4px solid var(--primary-blue);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    transition: all 0.3s ease;
}

.step-circle i {
    font-size: 1.8rem;
    color: var(--primary-blue);
}

.step-item:hover .step-circle {
    background: var(--primary-blue);
}

.step-item:hover .step-circle i {
    color: var(--white);
}

.step-number {
    position: absolute;
    top: -10px;
    right: calc(50% - 50px);
    width: 30px;
    height: 30px;
    background: var(--medical-teal);
    color: var(--white);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.9rem;
}

.step-item h4 {
    color: var(--dark-gray);
    margin-bottom: 10px;
}

.step-item p {
    color: var(--medium-gray);
    font-size: 0.9rem;
    max-width: 180px;
    margin: 0 auto;
}

/* Main Content */
.admissions-content {
    padding: 80px 0;
    background: var(--white);
}

.content-grid {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 50px;
}

/* Information Cards */
.info-cards {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.info-card {
    background: var(--light-gray);
    border-radius: var(--border-radius);
    padding: 30px;
    border-left: 4px solid var(--primary-blue);
}

.info-card h3 {
    color: var(--primary-blue);
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.info-card p {
    color: var(--dark-gray);
    line-height: 1.7;
    margin-bottom: 15px;
}

.info-card ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.info-card ul li {
    padding: 8px 0 8px 25px;
    position: relative;
    color: var(--dark-gray);
}

.info-card ul li::before {
    content: '\f00c';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    position: absolute;
    left: 0;
    color: var(--medical-teal);
}

.timeline-card {
    border-left-color: var(--medical-teal);
}

.timeline-list {
    margin-top: 15px;
}

.timeline-item {
    display: flex;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #e2e8f0;
}

.timeline-item:last-child {
    border-bottom: none;
}

.timeline-date {
    min-width: 120px;
    font-weight: 700;
    color: var(--primary-blue);
}

.timeline-event {
    color: var(--dark-gray);
}

/* Application Form */
.form-card {
    background: var(--white);
    border-radius: var(--border-radius);
    padding: 35px;
    box-shadow: var(--shadow-lg);
    border: 1px solid #e2e8f0;
    position: sticky;
    top: 100px;
}

.form-card h3 {
    color: var(--primary-blue);
    margin-bottom: 5px;
}

.form-subtitle {
    color: var(--medium-gray);
    margin-bottom: 25px;
    font-size: 0.95rem;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: var(--dark-gray);
    font-weight: 600;
    font-size: 0.9rem;
}

.form-group label span {
    color: #e53e3e;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e2e8f0;
    border-radius: var(--border-radius);
    font-family: 'Nunito', sans-serif;
    font-size: 1rem;
    transition: all 0.3s ease;
    box-sizing: border-box;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 3px rgba(0, 86, 163, 0.1);
}

.form-control::placeholder {
    color: #a0aec0;
}

select.form-control {
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23718096' d='M10.3 3.3L6 7.6 1.7 3.3c-.4-.4-1-.4-1.4 0s-.4 1 0 1.4l5 5c.2.2.4.3.7.3s.5-.1.7-.3l5-5c.4-.4.4-1 0-1.4s-1-.4-1.4 0z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 15px center;
    padding-right: 40px;
}

textarea.form-control {
    resize: vertical;
    min-height: 100px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.btn-submit {
    width: 100%;
    padding: 15px;
    background: linear-gradient(135deg, var(--primary-blue), var(--medical-teal));
    color: var(--white);
    border: none;
    border-radius: var(--border-radius);
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-family: 'Nunito', sans-serif;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(0, 86, 163, 0.3);
}

.form-note {
    text-align: center;
    margin-top: 15px;
    color: var(--medium-gray);
    font-size: 0.85rem;
}

/* FAQ Section */
.faq-section {
    padding: 80px 0;
    background: var(--light-gray);
}

.faq-container {
    max-width: 800px;
    margin: 0 auto;
}

.faq-item {
    background: var(--white);
    border-radius: var(--border-radius);
    margin-bottom: 15px;
    box-shadow: var(--shadow);
    overflow: hidden;
}

.faq-question {
    padding: 20px 25px;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 600;
    color: var(--dark-gray);
    transition: all 0.3s ease;
}

.faq-question:hover {
    color: var(--primary-blue);
}

.faq-question i {
    transition: transform 0.3s ease;
}

.faq-item.active .faq-question i {
    transform: rotate(180deg);
}

.faq-answer {
    padding: 0 25px;
    max-height: 0;
    overflow: hidden;
    transition: all 0.3s ease;
}

.faq-item.active .faq-answer {
    padding: 0 25px 20px;
    max-height: 500px;
}

.faq-answer p {
    color: var(--medium-gray);
    line-height: 1.7;
    margin: 0;
}

/* CTA Section */
.cta-section {
    padding: 80px 0;
    background: linear-gradient(135deg, var(--primary-blue), var(--medical-teal));
    color: var(--white);
    text-align: center;
}

.cta-section h2 {
    font-size: 2.2rem;
    margin-bottom: 15px;
}

.cta-section p {
    font-size: 1.1rem;
    opacity: 0.9;
    margin-bottom: 30px;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
}

.cta-buttons {
    display: flex;
    justify-content: center;
    gap: 15px;
    flex-wrap: wrap;
}

.cta-buttons .btn {
    padding: 15px 35px;
    border-radius: var(--border-radius);
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-white {
    background: var(--white);
    color: var(--primary-blue);
}

.btn-white:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

.btn-outline-white {
    background: transparent;
    border: 2px solid var(--white);
    color: var(--white);
}

.btn-outline-white:hover {
    background: var(--white);
    color: var(--primary-blue);
}

/* Responsive */
@media (max-width: 1024px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
    .form-card {
        position: static;
    }
}

@media (max-width: 768px) {
    .steps-container {
        flex-direction: column;
        gap: 40px;
    }
    .steps-container::before {
        display: none;
    }
    .form-row {
        grid-template-columns: 1fr;
    }
    .section-title h2 {
        font-size: 2rem;
    }
}
</style>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <ul class="breadcrumb">
            <li><a href="<?= asset('') ?>">Home</a> <i class="fas fa-chevron-right" style="font-size: 0.7rem; color: #cbd5e1;"></i></li>
            <li><a href="<?= asset('pages/academics.php') ?>">Academics</a> <i class="fas fa-chevron-right" style="font-size: 0.7rem; color: #cbd5e1;"></i></li>
            <li>Admissions</li>
        </ul>
    </div>
</section>

<!-- Admission Steps -->
<section class="steps-section">
    <div class="container">
        <div class="section-title">
            <h2>Admission Process</h2>
            <p>Follow these simple steps to begin your journey with us.</p>
        </div>
        
        <div class="steps-container">
            <div class="step-item" data-aos="fade-up">
                <span class="step-number">1</span>
                <div class="step-circle">
                    <i class="fas fa-edit"></i>
                </div>
                <h4>Apply Online</h4>
                <p>Fill out the inquiry form with your details</p>
            </div>
            
            <div class="step-item" data-aos="fade-up" data-aos-delay="100">
                <span class="step-number">2</span>
                <div class="step-circle">
                    <i class="fas fa-file-alt"></i>
                </div>
                <h4>Submit Documents</h4>
                <p>Provide required academic credentials</p>
            </div>
            
            <div class="step-item" data-aos="fade-up" data-aos-delay="200">
                <span class="step-number">3</span>
                <div class="step-circle">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <h4>Entrance Exam</h4>
                <p>Appear for the entrance examination</p>
            </div>
            
            <div class="step-item" data-aos="fade-up" data-aos-delay="300">
                <span class="step-number">4</span>
                <div class="step-circle">
                    <i class="fas fa-user-check"></i>
                </div>
                <h4>Get Enrolled</h4>
                <p>Complete enrollment formalities</p>
            </div>
        </div>
    </div>
</section>

<!-- Main Content -->
<section class="admissions-content">
    <div class="container">
        <div class="content-grid">
            <!-- Information Cards -->
            <div class="info-cards">
                <div class="info-card" data-aos="fade-up">
                    <h3><i class="fas fa-file-alt"></i> Required Documents</h3>
                    <p>Please prepare the following documents for your application:</p>
                    <ul>
                        <li>Completed application form with recent photograph</li>
                        <li>Academic transcripts (10th and 12th grade marksheets)</li>
                        <li>Entrance exam score card</li>
                        <li>Transfer/Migration certificate from previous institution</li>
                        <li>Character certificate from previous institution</li>
                        <li>Birth certificate or passport</li>
                        <li>Citizenship/ID proof</li>
                        <li>Medical fitness certificate</li>
                    </ul>
                </div>
                
                <div class="info-card" data-aos="fade-up" data-aos-delay="100">
                    <h3><i class="fas fa-user-check"></i> Eligibility Criteria</h3>
                    <p>General eligibility requirements for our programs:</p>
                    <ul>
                        <li>Completed higher secondary education (10+2) with Science stream</li>
                        <li>Minimum 50% aggregate in Physics, Chemistry, and Biology</li>
                        <li>Valid entrance examination score</li>
                        <li>Age requirement as per university/council regulations</li>
                        <li>Category-specific relaxations as per government norms</li>
                    </ul>
                </div>
                
                <div class="info-card timeline-card" data-aos="fade-up" data-aos-delay="200">
                    <h3><i class="fas fa-calendar-alt"></i> Important Dates</h3>
                    <div class="timeline-list">
                        <div class="timeline-item">
                            <span class="timeline-date">Jan - Mar</span>
                            <span class="timeline-event">Application Period Opens</span>
                        </div>
                        <div class="timeline-item">
                            <span class="timeline-date">April</span>
                            <span class="timeline-event">Entrance Examination</span>
                        </div>
                        <div class="timeline-item">
                            <span class="timeline-date">May - June</span>
                            <span class="timeline-event">Result Announcement & Counseling</span>
                        </div>
                        <div class="timeline-item">
                            <span class="timeline-date">July</span>
                            <span class="timeline-event">Admission & Enrollment</span>
                        </div>
                        <div class="timeline-item">
                            <span class="timeline-date">August</span>
                            <span class="timeline-event">Classes Commence</span>
                        </div>
                    </div>
                </div>
                
                <div class="info-card" data-aos="fade-up" data-aos-delay="300">
                    <h3><i class="fas fa-hand-holding-usd"></i> Fee Structure & Scholarships</h3>
                    <p>We offer various scholarships and financial aid options:</p>
                    <ul>
                        <li>Merit-based scholarships for top performers</li>
                        <li>Need-based financial assistance</li>
                        <li>Government scholarship schemes</li>
                        <li>Easy installment payment options</li>
                        <li>Education loan assistance</li>
                    </ul>
                    <p style="margin-top: 15px;">Contact our admissions office for detailed fee structure.</p>
                </div>
            </div>
            
            <!-- Application Form -->
            <div class="form-card" data-aos="fade-left">
                <h3>Inquiry Form</h3>
                <p class="form-subtitle">Fill in your details and we'll get back to you shortly.</p>
                
                <form id="admissionForm" action="<?= asset('api/admission-inquiry.php') ?>" method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name <span>*</span></label>
                            <input type="text" id="first_name" name="first_name" class="form-control" placeholder="First name" required>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name <span>*</span></label>
                            <input type="text" id="last_name" name="last_name" class="form-control" placeholder="Last name" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address <span>*</span></label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="your@email.com" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number <span>*</span></label>
                        <input type="tel" id="phone" name="phone" class="form-control" placeholder="+977-XXXXXXXXXX" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="program">Program of Interest <span>*</span></label>
                        <select id="program" name="program" class="form-control" required>
                            <option value="">Select a program</option>
                            <?php foreach ($programs as $prog): ?>
                            <option value="<?= $prog['id'] ?>" <?= $selected_program_id == $prog['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($prog['program_name']) ?> (<?= htmlspecialchars($prog['program_type']) ?>)
                            </option>
                            <?php endforeach; ?>
                            <?php if (empty($programs)): ?>
                            <option value="general">General Inquiry</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="qualification">Highest Qualification</label>
                        <select id="qualification" name="qualification" class="form-control">
                            <option value="">Select qualification</option>
                            <option value="10th">10th Grade</option>
                            <option value="12th">12th Grade / +2</option>
                            <option value="bachelors">Bachelor's Degree</option>
                            <option value="masters">Master's Degree</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Your Message</label>
                        <textarea id="message" name="message" class="form-control" placeholder="Any specific questions or requirements..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Submit Inquiry
                    </button>
                    
                    <p class="form-note">By submitting, you agree to our privacy policy.</p>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="faq-section">
    <div class="container">
        <div class="section-title">
            <h2>Frequently Asked Questions</h2>
            <p>Find answers to common questions about admissions.</p>
        </div>
        
        <div class="faq-container">
            <div class="faq-item" data-aos="fade-up">
                <div class="faq-question">
                    <span>What are the entrance exam requirements?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Candidates must have a valid score in the national entrance examination conducted by the respective regulatory body. The specific exam and minimum score requirements vary by program. Please check the program-specific eligibility criteria or contact our admissions office for details.</p>
                </div>
            </div>
            
            <div class="faq-item" data-aos="fade-up" data-aos-delay="50">
                <div class="faq-question">
                    <span>When does the admission process start?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>The admission process typically begins in January each year with application submissions. The entrance exams are usually conducted in April-May, followed by counseling and enrollment in June-July. Classes commence in August.</p>
                </div>
            </div>
            
            <div class="faq-item" data-aos="fade-up" data-aos-delay="100">
                <div class="faq-question">
                    <span>Are scholarships available?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Yes, we offer various scholarships including merit-based scholarships for top performers, need-based financial assistance, and government scholarship schemes. Students can also avail education loans through partner banks with favorable terms.</p>
                </div>
            </div>
            
            <div class="faq-item" data-aos="fade-up" data-aos-delay="150">
                <div class="faq-question">
                    <span>Is hostel accommodation available?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Yes, we provide separate hostel facilities for boys and girls with all modern amenities. The hostels are located within the campus and offer a safe, conducive environment for studies. Hostel allocation is done on a first-come, first-served basis.</p>
                </div>
            </div>
            
            <div class="faq-item" data-aos="fade-up" data-aos-delay="200">
                <div class="faq-question">
                    <span>What is the fee payment schedule?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Fees can be paid on a yearly or semester basis. We also offer installment options for those who need flexible payment plans. Contact our accounts department for detailed information about fees and payment options.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <h2>Need More Information?</h2>
        <p>Our admissions team is here to help you with any questions about the application process.</p>
        <div class="cta-buttons">
            <a href="tel:+977-XX-XXXXXXX" class="btn btn-white"><i class="fas fa-phone"></i> Call Us</a>
            <a href="<?= asset('pages/contact-us.php') ?>" class="btn btn-outline-white">Contact Us</a>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // FAQ Toggle
    const faqItems = document.querySelectorAll('.faq-item');
    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');
        question.addEventListener('click', () => {
            // Close other items
            faqItems.forEach(other => {
                if (other !== item) {
                    other.classList.remove('active');
                }
            });
            // Toggle current
            item.classList.toggle('active');
        });
    });
    
    // Form submission
    const form = document.getElementById('admissionForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Simple validation
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#e53e3e';
                } else {
                    field.style.borderColor = '#e2e8f0';
                }
            });
            
            if (isValid) {
                // Show loading state
                const btn = form.querySelector('.btn-submit');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
                btn.disabled = true;
                
                // Simulate submission (replace with actual AJAX call)
                setTimeout(() => {
                    btn.innerHTML = '<i class="fas fa-check"></i> Submitted Successfully!';
                    btn.style.background = '#48bb78';
                    
                    // Reset after delay
                    setTimeout(() => {
                        form.reset();
                        btn.innerHTML = originalText;
                        btn.style.background = '';
                        btn.disabled = false;
                    }, 3000);
                }, 1500);
            }
        });
    }
});
</script>

<?php
// End college layout
endCollegeLayout();
?>
