<!-- PWA Install Prompt -->
<div class="install-prompt" id="installPrompt" style="display: none;">
    <div class="install-content">
        <div class="install-icon">
            <i class="bi bi-download"></i>
        </div>
        <div class="install-text">
            <h4>Install App</h4>
            <p>Install <?= htmlspecialchars($hospitalDisplayName ?? 'our app') ?> on your home screen for quick access</p>
        </div>
        <button class="install-btn" id="installBtn">
            <i class="bi bi-plus-lg"></i>
            Install
        </button>
        <button class="install-close" id="installClose">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
</div>

<!-- iOS Install Instructions Modal -->
<div class="ios-install-modal" id="iosInstallModal">
    <div class="ios-install-content">
        <button class="modal-close-btn" onclick="closeIOSModal()">
            <i class="bi bi-x-lg"></i>
        </button>
        <div class="ios-install-header">
            <i class="bi bi-phone"></i>
            <h3>Install on iPhone/iPad</h3>
        </div>
        <div class="ios-install-steps">
            <div class="ios-step">
                <span class="step-number">1</span>
                <div class="step-content">
                    <p>Tap the <strong>Share</strong> button <i class="bi bi-box-arrow-up"></i> at the bottom of Safari</p>
                </div>
            </div>
            <div class="ios-step">
                <span class="step-number">2</span>
                <div class="step-content">
                    <p>Scroll down and tap <strong>"Add to Home Screen"</strong> <i class="bi bi-plus-square"></i></p>
                </div>
            </div>
            <div class="ios-step">
                <span class="step-number">3</span>
                <div class="step-content">
                    <p>Tap <strong>"Add"</strong> in the top right corner</p>
                </div>
            </div>
        </div>
        <button class="ios-got-it-btn" onclick="closeIOSModal()">Got it!</button>
    </div>
</div>

<style>
/* Install Prompt Banner */
.install-prompt {
    position: fixed;
    bottom: calc(20px + env(safe-area-inset-bottom));
    left: 12px;
    right: 12px;
    z-index: 1000;
    animation: slideUp 0.3s ease;
}

@keyframes slideUp {
    from {
        transform: translateY(100%);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.install-content {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    border-radius: 16px;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
}

.install-icon {
    width: 44px;
    height: 44px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.3rem;
    flex-shrink: 0;
}

.install-text {
    flex: 1;
    min-width: 0;
}

.install-text h4 {
    margin: 0 0 2px;
    color: white;
    font-size: 0.95rem;
    font-weight: 700;
}

.install-text p {
    margin: 0;
    color: rgba(255, 255, 255, 0.85);
    font-size: 0.75rem;
    line-height: 1.3;
}

.install-btn {
    background: white;
    color: var(--primary);
    border: none;
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    flex-shrink: 0;
    transition: all 0.2s;
}

.install-btn:active {
    transform: scale(0.95);
}

.install-close {
    width: 32px;
    height: 32px;
    background: rgba(255, 255, 255, 0.15);
    border: none;
    border-radius: 8px;
    color: white;
    font-size: 0.9rem;
    cursor: pointer;
    flex-shrink: 0;
    transition: all 0.2s;
}

.install-close:active {
    transform: scale(0.95);
}

/* iOS Install Modal */
.ios-install-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.6);
    z-index: 9999;
    display: none;
    align-items: flex-end;
    justify-content: center;
}

.ios-install-modal.show {
    display: flex;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.ios-install-content {
    background: white;
    border-radius: 24px 24px 0 0;
    width: 100%;
    max-width: 500px;
    padding: 24px;
    position: relative;
    animation: slideUpModal 0.3s ease;
}

@keyframes slideUpModal {
    from { transform: translateY(100%); }
    to { transform: translateY(0); }
}

.modal-close-btn {
    position: absolute;
    top: 16px;
    right: 16px;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #f3f4f6;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #6b7280;
}

.ios-install-header {
    text-align: center;
    margin-bottom: 24px;
}

.ios-install-header i {
    font-size: 3rem;
    color: var(--primary);
    margin-bottom: 8px;
}

.ios-install-header h3 {
    margin: 0;
    font-size: 1.3rem;
    color: #1f2937;
}

.ios-install-steps {
    margin-bottom: 24px;
}

.ios-step {
    display: flex;
    gap: 16px;
    margin-bottom: 20px;
    align-items: flex-start;
}

.ios-step:last-child {
    margin-bottom: 0;
}

.step-number {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--primary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    flex-shrink: 0;
}

.step-content p {
    margin: 0;
    color: #4b5563;
    font-size: 0.95rem;
    line-height: 1.5;
}

.step-content strong {
    color: #1f2937;
}

.step-content i {
    color: var(--primary);
    font-size: 1.1rem;
    vertical-align: middle;
}

.ios-got-it-btn {
    width: 100%;
    padding: 14px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
}
</style>

<script>
// PWA Install Prompt Logic
let deferredPrompt;
const installPrompt = document.getElementById('installPrompt');
const installBtn = document.getElementById('installBtn');
const installClose = document.getElementById('installClose');
const iosModal = document.getElementById('iosInstallModal');

// Check if already installed
const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

// Detect iOS
const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;

// Don't show if already installed
if (isStandalone) {
    console.log('App is already installed');
} else {
    // Check if user has dismissed the prompt before
    const installDismissed = localStorage.getItem('pwa_install_dismissed');
    
    if (!installDismissed) {
        if (isIOS) {
            // Show iOS-specific prompt after 3 seconds
            setTimeout(() => {
                iosModal.classList.add('show');
            }, 3000);
        } else {
            // Listen for beforeinstallprompt event (Android/Chrome)
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                deferredPrompt = e;
                
                // Show install prompt after 3 seconds
                setTimeout(() => {
                    installPrompt.style.display = 'block';
                }, 3000);
            });
        }
    }
}

// Install button click
if (installBtn) {
    installBtn.addEventListener('click', async () => {
        if (!deferredPrompt) {
            return;
        }
        
        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;
        
        if (outcome === 'accepted') {
            console.log('User accepted the install prompt');
        }
        
        deferredPrompt = null;
        installPrompt.style.display = 'none';
    });
}

// Close button click
if (installClose) {
    installClose.addEventListener('click', () => {
        installPrompt.style.display = 'none';
        localStorage.setItem('pwa_install_dismissed', 'true');
    });
}

// Close iOS modal
function closeIOSModal() {
    iosModal.classList.remove('show');
    localStorage.setItem('pwa_install_dismissed', 'true');
}

// Close iOS modal when clicking outside
if (iosModal) {
    iosModal.addEventListener('click', (e) => {
        if (e.target === iosModal) {
            closeIOSModal();
        }
    });
}
</script>
