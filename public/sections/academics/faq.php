<?php
/**
 * FAQ Section - DATABASE DRIVEN via website_content_sections
 * Common questions about the medical college
 */

$theme = getThemeColors();
$primary_color = $theme['primary_color'] ?? '#1b3062';
$college = getCollegeSettings();
$college_name = $college['name'] ?? 'Medical College';

// Get FAQs from website_content_sections using numbered pattern
$faqs = [];
for ($i = 1; $i <= 8; $i++) {
    $question = getAcademicsContent("academics_faq{$i}_question", '');
    if (!empty($question)) {
        $faqs[] = [
            'question' => $question,
            'answer' => getAcademicsContent("academics_faq{$i}_answer", '')
        ];
    }
}
?>

<section class="acad-faq" id="faq">
    <div class="container">
        <div class="acad-faq-wrapper">
            <!-- Left: Contact Info -->
            <div class="acad-faq-contact" data-aos="fade-right">
                <div class="acad-section-badge">
                    <i class="fas fa-question-circle"></i> Have Questions?
                </div>
                <h2>Frequently Asked <span style="color: <?php echo htmlspecialchars($primary_color); ?>">Questions</span></h2>
                <p>Find answers to common questions about admissions, academics, and campus life at <?php echo htmlspecialchars($college_name); ?>.</p>
                
                <div class="acad-faq-contact-box">
                    <h4>Still have questions?</h4>
                    <p>Our admission team is here to help you with any queries.</p>
                    
                    <div class="acad-faq-contact-item">
                        <div class="acad-faq-contact-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div>
                            <span>Admission Helpline</span>
                            <strong><?php echo htmlspecialchars($college['phone'] ?: 'Contact Us'); ?></strong>
                        </div>
                    </div>
                    
                    <div class="acad-faq-contact-item">
                        <div class="acad-faq-contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <span>Email Us</span>
                            <strong><?php echo htmlspecialchars($college['email'] ?: 'Contact Us'); ?></strong>
                        </div>
                    </div>
                    
                    <div class="acad-faq-contact-item">
                        <div class="acad-faq-contact-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <span>Office Hours</span>
                            <strong>Mon - Sat: 9:00 AM - 5:00 PM</strong>
                        </div>
                    </div>
                    
                    <a href="<?php echo asset('pages/contact.php'); ?>" class="acad-btn acad-btn-primary acad-btn-block">
                        <i class="fas fa-comments"></i> Contact Us
                    </a>
                </div>
            </div>
            
            <!-- Right: FAQ Accordion -->
            <div class="acad-faq-list" data-aos="fade-left">
                <?php foreach ($faqs as $index => $faq): ?>
                <div class="acad-faq-item" data-category="<?php echo $faq['category']; ?>">
                    <button class="acad-faq-question" aria-expanded="false">
                        <span class="acad-faq-number"><?php echo str_pad($index + 1, 2, '0', STR_PAD_LEFT); ?></span>
                        <span class="acad-faq-text"><?php echo htmlspecialchars($faq['question']); ?></span>
                        <span class="acad-faq-toggle">
                            <i class="fas fa-plus"></i>
                        </span>
                    </button>
                    <div class="acad-faq-answer">
                        <div class="acad-faq-answer-content">
                            <p><?php echo htmlspecialchars($faq['answer']); ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<style>
/* FAQ Section Styles */
.acad-faq {
    padding: 100px 0;
    background: linear-gradient(180deg, #f8f9fa 0%, #ffffff 100%);
}

.acad-faq-wrapper {
    display: grid;
    grid-template-columns: 360px 1fr;
    gap: 50px;
    align-items: start;
}

.acad-faq-contact h2 {
    font-size: 2rem;
    font-weight: 700;
    color: var(--acad-dark, #2D3748);
    margin-bottom: 14px;
    line-height: 1.3;
}

.acad-faq-contact > p {
    color: var(--acad-gray, #718096);
    font-size: 0.95rem;
    line-height: 1.7;
    margin-bottom: 28px;
}

.acad-faq-contact-box {
    background: #ffffff;
    border: 1px solid rgba(0, 0, 0, 0.06);
    border-radius: 14px;
    padding: 28px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
}

.acad-faq-contact-box h4 {
    font-size: 1.05rem;
    font-weight: 600;
    color: var(--acad-dark, #2D3748);
    margin-bottom: 6px;
}

.acad-faq-contact-box > p {
    color: var(--acad-gray, #718096);
    font-size: 0.875rem;
    margin-bottom: 24px;
}

.acad-faq-contact-item {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 18px;
}

.acad-faq-contact-icon {
    width: 42px;
    height: 42px;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?>, #004080);
    color: white;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    flex-shrink: 0;
}

.acad-faq-contact-item span {
    display: block;
    font-size: 0.75rem;
    color: var(--acad-gray, #718096);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.acad-faq-contact-item strong {
    display: block;
    font-size: 0.9rem;
    color: var(--acad-dark, #2D3748);
}

.acad-faq-contact-box .acad-btn {
    margin-top: 8px;
}

/* FAQ Accordion */
.acad-faq-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.acad-faq-item {
    background: #fff;
    border: 1px solid rgba(0, 0, 0, 0.06);
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
}

.acad-faq-item:hover {
    border-color: <?php echo htmlspecialchars($primary_color); ?>;
}

.acad-faq-item.active {
    border-color: <?php echo htmlspecialchars($primary_color); ?>;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.06);
}

.acad-faq-question {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px 20px;
    background: none;
    border: none;
    cursor: pointer;
    text-align: left;
    transition: background 0.3s ease;
}

.acad-faq-question:hover {
    background: #f8f9fa;
}

.acad-faq-number {
    font-size: 0.85rem;
    font-weight: 700;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    opacity: 0.5;
}

.acad-faq-text {
    flex: 1;
    font-size: 1rem;
    font-weight: 600;
    color: #1a1a2e;
}

.acad-faq-toggle {
    width: 30px;
    height: 30px;
    background: #f0f0f0;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    font-size: 0.8rem;
    transition: all 0.3s ease;
}

.acad-faq-item.active .acad-faq-toggle {
    background: <?php echo htmlspecialchars($primary_color); ?>;
    color: white;
    transform: rotate(45deg);
}

.acad-faq-answer {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s ease;
}

.acad-faq-item.active .acad-faq-answer {
    max-height: 300px;
}

.acad-faq-answer-content {
    padding: 0 20px 20px;
    padding-left: 55px;
}

.acad-faq-answer-content p {
    color: #666;
    font-size: 0.95rem;
    line-height: 1.7;
    margin: 0;
}

@media (max-width: 991px) {
    .acad-faq-wrapper {
        grid-template-columns: 1fr;
        gap: 40px;
    }
}

@media (max-width: 576px) {
    .acad-faq-contact h2 {
        font-size: 1.8rem;
    }
    
    .acad-faq-question {
        padding: 15px;
    }
    
    .acad-faq-answer-content {
        padding-left: 15px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const faqItems = document.querySelectorAll('.acad-faq-item');
    
    faqItems.forEach(item => {
        const question = item.querySelector('.acad-faq-question');
        
        question.addEventListener('click', () => {
            const isActive = item.classList.contains('active');
            
            // Close all items
            faqItems.forEach(i => i.classList.remove('active'));
            
            // Open clicked item if it wasn't active
            if (!isActive) {
                item.classList.add('active');
            }
        });
    });
});
</script>
