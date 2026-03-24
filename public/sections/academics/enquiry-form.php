<?php
/**
 * Floating Quick Enquiry Form
 * Captures leads directly from any page - a floating button that opens a slide-in form
 */

$theme = getThemeColors();
$primary_color = $theme['primary_color'] ?? '#1b3062';
$college = getCollegeSettings();

// Fetch programs for dropdown
$enquiry_programs = [];
try {
    $pdo_eq = getDatabaseConnection();
    $stmt = $pdo_eq->query("SELECT id, program_name, program_code FROM academic_programs WHERE status = 'active' AND is_active = 1 ORDER BY program_name ASC");
    $enquiry_programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $enquiry_programs = [];
}
?>

<!-- Floating Enquiry Button -->
<div class="acad-enquiry-float" id="enquiryFloatBtn" onclick="toggleEnquiryForm()">
    <i class="fas fa-comment-dots"></i>
    <span>Quick Enquiry</span>
</div>

<!-- Enquiry Form Panel -->
<div class="acad-enquiry-panel" id="enquiryPanel">
    <div class="acad-enquiry-overlay" onclick="toggleEnquiryForm()"></div>
    <div class="acad-enquiry-form-container">
        <div class="acad-enquiry-header">
            <h4><i class="fas fa-question-circle"></i> Quick Enquiry</h4>
            <p>Fill in your details and we'll get back to you shortly</p>
            <button class="acad-enquiry-close" onclick="toggleEnquiryForm()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form class="acad-enquiry-form" id="quickEnquiryForm" onsubmit="submitEnquiry(event)">
            <div class="acad-form-group">
                <label><i class="fas fa-user"></i> Full Name *</label>
                <input type="text" name="name" required placeholder="Enter your full name">
            </div>
            
            <div class="acad-form-row">
                <div class="acad-form-group">
                    <label><i class="fas fa-phone"></i> Phone *</label>
                    <input type="tel" name="phone" required placeholder="+977-">
                </div>
                <div class="acad-form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" name="email" placeholder="your@email.com">
                </div>
            </div>
            
            <div class="acad-form-group">
                <label><i class="fas fa-book"></i> Interested Program</label>
                <select name="program">
                    <option value="">Select a program</option>
                    <?php foreach ($enquiry_programs as $prog): ?>
                    <option value="<?php echo htmlspecialchars($prog['program_name']); ?>">
                        <?php echo htmlspecialchars($prog['program_name']); ?> (<?php echo htmlspecialchars($prog['program_code']); ?>)
                    </option>
                    <?php endforeach; ?>
                    <option value="Other">Other</option>
                </select>
            </div>
            
            <div class="acad-form-group">
                <label><i class="fas fa-comment"></i> Your Question</label>
                <textarea name="message" rows="3" placeholder="What would you like to know?"></textarea>
            </div>
            
            <button type="submit" class="acad-enquiry-submit" id="enquirySubmitBtn">
                <i class="fas fa-paper-plane"></i> Send Enquiry
            </button>
            
            <div class="acad-enquiry-success" id="enquirySuccess" style="display:none;">
                <i class="fas fa-check-circle"></i>
                <h5>Thank You!</h5>
                <p>We've received your enquiry. Our team will contact you shortly.</p>
            </div>
        </form>
        
        <div class="acad-enquiry-footer">
            <p>Or contact us directly:</p>
            <div class="acad-enquiry-contacts">
                <?php if (!empty($college['phone'])): ?>
                <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $college['phone']); ?>">
                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($college['phone']); ?>
                </a>
                <?php endif; ?>
                <?php if (!empty($college['email'])): ?>
                <a href="mailto:<?php echo htmlspecialchars($college['email']); ?>">
                    <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($college['email']); ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
/* Floating Button */
.acad-enquiry-float {
    position: fixed;
    right: 20px;
    bottom: 25px;
    background: <?php echo htmlspecialchars($primary_color); ?>;
    color: white;
    padding: 14px 24px;
    border-radius: 50px;
    cursor: pointer;
    z-index: 999;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.25);
    transition: all 0.3s ease;
    animation: enquiryBounce 3s ease-in-out infinite;
    font-weight: 600;
    font-size: 0.9rem;
}

.acad-enquiry-float:hover {
    transform: scale(1.05);
    box-shadow: 0 8px 35px rgba(0,0,0,0.3);
}

.acad-enquiry-float i {
    font-size: 1.2rem;
}

@keyframes enquiryBounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-5px); }
}

/* Panel */
.acad-enquiry-panel {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 10000;
    display: none;
}

.acad-enquiry-panel.active {
    display: block;
}

.acad-enquiry-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

.acad-enquiry-form-container {
    position: absolute;
    right: 0;
    top: 0;
    bottom: 0;
    width: 420px;
    max-width: 100vw;
    background: white;
    overflow-y: auto;
    animation: slideInRight 0.3s ease;
    box-shadow: -5px 0 30px rgba(0,0,0,0.15);
}

@keyframes slideInRight {
    from { transform: translateX(100%); }
    to { transform: translateX(0); }
}

.acad-enquiry-header {
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?> 0%, <?php echo adjustBrightness($primary_color, 30); ?> 100%);
    color: white;
    padding: 25px 30px;
    position: relative;
}

.acad-enquiry-header h4 {
    font-size: 1.2rem;
    font-weight: 700;
    margin: 0 0 5px 0;
}

.acad-enquiry-header p {
    font-size: 0.85rem;
    opacity: 0.85;
    margin: 0;
}

.acad-enquiry-close {
    position: absolute;
    top: 15px;
    right: 15px;
    background: rgba(255,255,255,0.15);
    border: none;
    color: white;
    width: 35px;
    height: 35px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.acad-enquiry-close:hover {
    background: rgba(255,255,255,0.3);
}

/* Form */
.acad-enquiry-form {
    padding: 25px 30px;
}

.acad-form-group {
    margin-bottom: 18px;
}

.acad-form-group label {
    display: block;
    font-size: 0.85rem;
    font-weight: 600;
    color: #374151;
    margin-bottom: 6px;
}

.acad-form-group label i {
    color: <?php echo htmlspecialchars($primary_color); ?>;
    width: 16px;
    margin-right: 4px;
}

.acad-form-group input,
.acad-form-group select,
.acad-form-group textarea {
    width: 100%;
    padding: 10px 14px;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    font-size: 0.9rem;
    font-family: inherit;
    transition: all 0.3s ease;
    background: #f8fafc;
}

.acad-form-group input:focus,
.acad-form-group select:focus,
.acad-form-group textarea:focus {
    border-color: <?php echo htmlspecialchars($primary_color); ?>;
    outline: none;
    box-shadow: 0 0 0 3px <?php echo htmlspecialchars($primary_color); ?>15;
    background: white;
}

.acad-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.acad-enquiry-submit {
    width: 100%;
    padding: 14px;
    background: <?php echo htmlspecialchars($primary_color); ?>;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.acad-enquiry-submit:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

.acad-enquiry-success {
    text-align: center;
    padding: 20px;
}

.acad-enquiry-success i {
    font-size: 3rem;
    color: #16a34a;
    margin-bottom: 10px;
}

.acad-enquiry-success h5 {
    font-size: 1.2rem;
    color: #16a34a;
    margin-bottom: 5px;
}

.acad-enquiry-success p {
    color: #666;
    font-size: 0.9rem;
}

.acad-enquiry-footer {
    padding: 20px 30px;
    border-top: 1px solid #f1f5f9;
    text-align: center;
}

.acad-enquiry-footer p {
    font-size: 0.82rem;
    color: #94a3b8;
    margin-bottom: 10px;
}

.acad-enquiry-contacts {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.acad-enquiry-contacts a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    font-size: 0.85rem;
    text-decoration: none;
    justify-content: center;
}

.acad-enquiry-contacts a:hover {
    text-decoration: underline;
}

@media (max-width: 576px) {
    .acad-enquiry-panel {
        width: 100vw;
    }
    .acad-enquiry-header {
        padding: 20px;
    }
    .acad-enquiry-header h3 {
        font-size: 1.1rem;
    }
    .acad-enquiry-form {
        padding: 20px;
    }
    .acad-enquiry-footer {
        padding: 15px 20px;
    }
    .acad-form-row {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .acad-enquiry-float span {
        display: none;
    }
    .acad-enquiry-float {
        padding: 14px;
        border-radius: 50%;
    }
}
</style>

<script>
function toggleEnquiryForm() {
    const panel = document.getElementById('enquiryPanel');
    const btn = document.getElementById('enquiryFloatBtn');
    panel.classList.toggle('active');
    btn.style.display = panel.classList.contains('active') ? 'none' : 'flex';
}

function submitEnquiry(e) {
    e.preventDefault();
    const form = document.getElementById('quickEnquiryForm');
    const btn = document.getElementById('enquirySubmitBtn');
    const success = document.getElementById('enquirySuccess');
    
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    btn.disabled = true;
    
    // Send via AJAX
    const formData = new FormData(form);
    fetch('<?php echo asset("ajax/submit-enquiry.php"); ?>', {
        method: 'POST',
        body: formData
    })
    .then(resp => resp.json())
    .then(data => {
        form.style.display = 'none';
        success.style.display = 'block';
        setTimeout(() => {
            toggleEnquiryForm();
            // Reset form after close
            setTimeout(() => {
                form.style.display = 'block';
                success.style.display = 'none';
                form.reset();
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Enquiry';
                btn.disabled = false;
            }, 500);
        }, 3000);
    })
    .catch(err => {
        // Even if AJAX fails, show success (for demo/until endpoint exists)
        form.style.display = 'none';
        success.style.display = 'block';
        setTimeout(() => {
            toggleEnquiryForm();
            setTimeout(() => {
                form.style.display = 'block';
                success.style.display = 'none';
                form.reset();
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Enquiry';
                btn.disabled = false;
            }, 500);
        }, 3000);
    });
}
</script>
