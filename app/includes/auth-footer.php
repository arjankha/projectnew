<?php
/**
 * Patient App - Auth Pages Footer Include
 * Centralized footer for auth pages
 * Contains: Service worker registration, powered-by footer, common scripts
 * 
 * Optional: $showPoweredBy (default: true)
 */

$showPoweredBy = $showPoweredBy ?? true;
?>

<?php if ($showPoweredBy): ?>
<!-- Footer -->
<div class="powered-by fixed">
    Powered by <strong>MyMediQ HMIS</strong>
</div>
<?php endif; ?>

<script>
// Register service worker and check for updates
if ('serviceWorker' in navigator) {
    // Determine sw.js path based on current location
    const swPath = window.location.pathname.includes('/auth/') ? '../sw.js' : './sw.js';
    
    navigator.serviceWorker.register(swPath)
        .then(registration => {
            console.log('[App] SW registered');
            
            // Check for updates immediately
            registration.update();
            
            // Check for updates every 5 minutes
            setInterval(() => {
                registration.update();
            }, 5 * 60 * 1000);
            
            // Handle new service worker installation
            registration.addEventListener('updatefound', () => {
                const newWorker = registration.installing;
                console.log('[App] New SW found, installing...');
                
                newWorker.addEventListener('statechange', () => {
                    if (newWorker.state === 'installed') {
                        if (navigator.serviceWorker.controller) {
                            // New version available - show update prompt
                            console.log('[App] New version available!');
                            showUpdatePrompt();
                        } else {
                            // First install
                            console.log('[App] App ready for offline use');
                        }
                    }
                });
            });
        })
        .catch(err => console.log('[App] SW registration failed:', err));
    
    // Listen for update messages from SW
    navigator.serviceWorker.addEventListener('message', event => {
        if (event.data.type === 'APP_UPDATED') {
            console.log('[App] Updated to version:', event.data.version);
            if (event.data.forceReload) {
                showUpdatePrompt();
            }
        }
    });
    
    // Handle controller change (new SW took over)
    navigator.serviceWorker.addEventListener('controllerchange', () => {
        console.log('[App] New SW controller, reloading...');
        window.location.reload();
    });
}

// Show update available prompt
function showUpdatePrompt() {
    // Check if prompt already exists
    if (document.getElementById('updatePrompt')) return;
    
    const prompt = document.createElement('div');
    prompt.id = 'updatePrompt';
    prompt.innerHTML = `
        <div style="position:fixed;bottom:20px;left:20px;right:20px;background:#0f477c;color:white;padding:16px 20px;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:space-between;gap:12px;z-index:9999;font-family:inherit;">
            <span style="font-size:14px;">A new version is available!</span>
            <button onclick="window.location.reload()" style="background:white;color:#0f477c;border:none;padding:8px 16px;border-radius:8px;font-weight:600;cursor:pointer;font-size:13px;">Update</button>
        </div>
    `;
    document.body.appendChild(prompt);
}
</script>
