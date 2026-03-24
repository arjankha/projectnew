<?php
/**
 * Patient App - Reusable Header Include
 * Include this at the top of every page for consistent styling
 * 
 * Required: $pageTitle, $primaryColor (optional), $hospitalDisplayName (optional)
 */

// Get settings if not already loaded
if (!function_exists('getSetting')) {
    require_once __DIR__ . '/../../includes/settings_helper.php';
}

// Default values
$primaryColor = $primaryColor ?? getSetting('primary_color', '#0f477c');
$hospitalDisplayName = $hospitalDisplayName ?? getSetting('hospital_display_name', getSetting('hospital_name', 'Hospital'));
$hospitalFavicon = $hospitalFavicon ?? getSetting('hospital_favicon', '');
$pageTitle = $pageTitle ?? $hospitalDisplayName;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="<?= htmlspecialchars($primaryColor) ?>">
    <!-- Android PWA -->
    <meta name="mobile-web-app-capable" content="yes">
    <!-- iOS PWA -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($hospitalDisplayName) ?>">
    
    <title><?= htmlspecialchars($pageTitle) ?> - <?= htmlspecialchars($hospitalDisplayName) ?></title>
    
    <link rel="manifest" href="../manifest.php">
    <?php if ($hospitalFavicon): ?>
        <link rel="icon" href="<?= htmlspecialchars('../../' . $hospitalFavicon) ?>" type="image/<?= pathinfo($hospitalFavicon, PATHINFO_EXTENSION) ?>">
    <?php endif; ?>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <?php
    // Determine current page
    $currentPage = basename($_SERVER['PHP_SELF'], '.php');
    
    // Pages that have been fully migrated to modular CSS
    $migratedPages = ['dashboard', 'appointments', 'profile', 'doctors', 'records', 'departments', 'book-slot', 'booking-payment', 'booking-success', 'fonepay-qr', 'doctor-details', 'packages', 'package-details'];
    $isMigrated = in_array($currentPage, $migratedPages);
    
    // Page-specific CSS map (can be array for multiple CSS files)
    $pageCssMap = [
        'dashboard' => 'pages/dashboard.css',
        'appointments' => 'pages/appointments.css',
        'profile' => 'pages/profile.css',
        'doctors' => 'pages/doctors.css',
        'records' => 'pages/records.css',
        'departments' => 'pages/departments.css',
        'book-slot' => 'pages/booking.css',
        'booking-payment' => 'pages/booking.css',
        'booking-success' => 'pages/booking.css',
        'fonepay-qr' => 'pages/booking.css',
        'doctor-details' => ['pages/doctors.css', 'pages/booking.css'],
        'packages' => 'pages/packages.css',
        'package-details' => 'pages/package-details.css',
    ];
    
    // Page-specific JS map
    $pageJsMap = [
        'book-slot' => 'booking.js',
        'booking-payment' => 'booking.js',
        'booking-success' => 'booking.js',
        'fonepay-qr' => 'booking.js',
        'doctor-details' => 'booking.js',
    ];
    
    // Cache buster for development
    $cacheBuster = '?v=' . time();
    ?>
    
    <!-- Legacy CSS (loaded first, will be overridden by modular CSS) -->
    <link href="../css/app.css<?= $cacheBuster ?>" rel="stylesheet">
    
    <!-- Modular CSS - Base (always loaded, overrides legacy) -->
    <link href="../css/base.css<?= $cacheBuster ?>" rel="stylesheet">
    <link href="../css/components.css<?= $cacheBuster ?>" rel="stylesheet">
    <link href="../css/navigation.css<?= $cacheBuster ?>" rel="stylesheet">
    <link href="../css/modals.css<?= $cacheBuster ?>" rel="stylesheet">
    
    <?php if (isset($pageCssMap[$currentPage])): ?>
    <!-- Page-specific CSS -->
    <?php 
    $cssFiles = is_array($pageCssMap[$currentPage]) ? $pageCssMap[$currentPage] : [$pageCssMap[$currentPage]];
    foreach ($cssFiles as $cssFile): 
    ?>
    <link href="../css/<?= $cssFile ?><?= $cacheBuster ?>" rel="stylesheet">
    <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- CSS Variables Override -->
    <style>
        :root {
            --primary: <?= htmlspecialchars($primaryColor) ?>;
            --primary-light: <?= htmlspecialchars($primaryColor) ?>15;
            --primary-dark: <?= htmlspecialchars($primaryColor) ?>dd;
            --primary-color: <?= htmlspecialchars($primaryColor) ?>; /* Legacy support */
        }
    </style>
    
    <!-- Touch Handler for Mobile (loads first) -->
    <script src="../js/touch-handler.js<?= $cacheBuster ?>"></script>
    
    <!-- Capacitor Native Bridge (for Android/iOS app) -->
    <script src="../js/capacitor-native.js<?= $cacheBuster ?>"></script>
    
    <?php if (isset($pageJsMap[$currentPage])): ?>
    <!-- Page-specific JavaScript -->
    <script src="../js/<?= $pageJsMap[$currentPage] ?>" defer></script>
    <?php endif; ?>
</head>

<!-- Toast Notification (App-wide) -->
<div class="toast-notification" id="toastNotification">
    <div class="toast-icon"><i class="bi bi-check-lg"></i></div>
    <div class="toast-message"></div>
</div>

<!-- Alert Modal (App-wide) -->
<div class="alert-modal-overlay" id="alertModal">
    <div class="alert-modal">
        <div class="alert-modal-icon">
            <i class="bi bi-exclamation-circle"></i>
        </div>
        <div class="alert-modal-content">
            <h3 class="alert-modal-title">Alert</h3>
            <p class="alert-modal-message">Message goes here</p>
        </div>
        <button class="alert-modal-btn" onclick="closeAlertModal()">OK</button>
    </div>
</div>

<style>
.alert-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}
.alert-modal-overlay.show {
    opacity: 1;
    visibility: visible;
}
.alert-modal {
    background: white;
    border-radius: 16px;
    width: 100%;
    max-width: 320px;
    text-align: center;
    padding: 24px 20px 20px;
    transform: scale(0.9);
    transition: transform 0.3s ease;
}
.alert-modal-overlay.show .alert-modal {
    transform: scale(1);
}
.alert-modal-icon {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    background: #fef2f2;
}
.alert-modal-icon i {
    font-size: 1.75rem;
    color: #dc2626;
}
.alert-modal-overlay.warning .alert-modal-icon {
    background: #fffbeb;
}
.alert-modal-overlay.warning .alert-modal-icon i {
    color: #f59e0b;
}
.alert-modal-overlay.info .alert-modal-icon {
    background: #eff6ff;
}
.alert-modal-overlay.info .alert-modal-icon i {
    color: var(--primary);
}
.alert-modal-overlay.success .alert-modal-icon {
    background: #f0fdf4;
}
.alert-modal-overlay.success .alert-modal-icon i {
    color: #22c55e;
}
.alert-modal-title {
    margin: 0 0 8px;
    font-size: 1.1rem;
    font-weight: 700;
    color: #1f2937;
}
.alert-modal-message {
    margin: 0 0 20px;
    font-size: 0.9rem;
    color: #6b7280;
    line-height: 1.5;
}
.alert-modal-btn {
    width: 100%;
    padding: 12px;
    border: none;
    border-radius: 10px;
    background: var(--primary);
    color: white;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
}
</style>

<script>
// Global Toast Notification Function
function showToast(message, type = 'success', duration = 3000) {
    const toast = document.getElementById('toastNotification');
    if (!toast) return;
    
    const icon = toast.querySelector('.toast-icon i');
    const messageEl = toast.querySelector('.toast-message');
    
    // Set icon based on type
    const icons = {
        success: 'bi-check-lg',
        error: 'bi-exclamation-triangle',
        warning: 'bi-exclamation-circle',
        info: 'bi-info-circle'
    };
    icon.className = 'bi ' + (icons[type] || icons.success);
    
    // Set message
    messageEl.textContent = message;
    
    // Set type class
    toast.className = 'toast-notification ' + type;
    
    // Show toast
    setTimeout(() => toast.classList.add('show'), 10);
    
    // Hide after duration
    setTimeout(() => {
        toast.classList.remove('show');
    }, duration);
}

// Global Alert Modal Function
function showAlertModal(message, title = 'Alert', type = 'error') {
    const modal = document.getElementById('alertModal');
    if (!modal) return;
    
    const icon = modal.querySelector('.alert-modal-icon i');
    const titleEl = modal.querySelector('.alert-modal-title');
    const messageEl = modal.querySelector('.alert-modal-message');
    
    // Set icon based on type
    const icons = {
        success: 'bi-check-circle',
        error: 'bi-exclamation-circle',
        warning: 'bi-exclamation-triangle',
        info: 'bi-info-circle'
    };
    icon.className = 'bi ' + (icons[type] || icons.error);
    
    // Set content
    titleEl.textContent = title;
    messageEl.textContent = message;
    
    // Set type class
    modal.className = 'alert-modal-overlay ' + type;
    
    // Show modal
    setTimeout(() => modal.classList.add('show'), 10);
}

function closeAlertModal() {
    const modal = document.getElementById('alertModal');
    if (modal) modal.classList.remove('show');
}

// Mobile PWA Helper Functions
(function() {
    'use strict';
    
    let scrollPosition = 0;
    
    // Lock body scroll when modal opens
    window.lockBodyScroll = function() {
        scrollPosition = window.pageYOffset;
        document.body.classList.add('modal-open');
        document.body.style.top = `-${scrollPosition}px`;
    };
    
    // Unlock body scroll when modal closes
    window.unlockBodyScroll = function() {
        document.body.classList.remove('modal-open');
        document.body.style.top = '';
        window.scrollTo(0, scrollPosition);
    };
    
    // Show modal with proper scroll handling
    window.showAppModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        lockBodyScroll();
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
    };
    
    // Hide modal with proper scroll handling
    window.hideAppModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        const openModals = document.querySelectorAll('.app-modal-overlay.show, .modal-backdrop.show');
        if (openModals.length === 0) {
            unlockBodyScroll();
        }
    };
    
    // Close modal when clicking backdrop
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('app-modal-overlay') || 
            e.target.classList.contains('modal-backdrop')) {
            const modalId = e.target.id;
            if (modalId) hideAppModal(modalId);
        }
    });
    
    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModal = document.querySelector('.app-modal-overlay.show, .modal-backdrop.show');
            if (openModal) hideAppModal(openModal.id);
        }
    });
    
    // Prevent iOS rubber-band scrolling on modal
    document.addEventListener('touchmove', function(e) {
        if (document.body.classList.contains('modal-open')) {
            const modalBody = e.target.closest('.app-modal-body, .modal-body');
            if (!modalBody) e.preventDefault();
        }
    }, { passive: false });
    
    // Fix iOS viewport height on resize
    function setViewportHeight() {
        const vh = window.innerHeight * 0.01;
        document.documentElement.style.setProperty('--vh', `${vh}px`);
    }
    setViewportHeight();
    window.addEventListener('resize', setViewportHeight);
    window.addEventListener('orientationchange', () => setTimeout(setViewportHeight, 100));
    
    // Initialize modal handlers on page load
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-modal-close]').forEach(btn => {
            btn.addEventListener('click', function() {
                const modalId = this.closest('.app-modal-overlay, .modal-backdrop')?.id;
                if (modalId) hideAppModal(modalId);
            });
        });
        
        document.querySelectorAll('[data-modal-open]').forEach(btn => {
            btn.addEventListener('click', function() {
                const modalId = this.dataset.modalOpen;
                if (modalId) showAppModal(modalId);
            });
        });
    });
    
    console.log('[PWA] Mobile helpers loaded');
})();

// Service Worker Registration (all patient pages)
(function() {
    if ('serviceWorker' in navigator) {
        // Determine sw.js path based on current location
        const swPath = window.location.pathname.includes('/patient/') ? '../sw.js' : './sw.js';
        
        navigator.serviceWorker.register(swPath)
            .then(registration => {
                console.log('[PWA] SW registered');
                
                // Check for updates immediately
                registration.update();
                
                // Check for updates every 5 minutes
                setInterval(() => registration.update(), 5 * 60 * 1000);
                
                // Handle new service worker installation
                registration.addEventListener('updatefound', () => {
                    const newWorker = registration.installing;
                    console.log('[PWA] New SW found, installing...');
                    
                    newWorker.addEventListener('statechange', () => {
                        if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                            console.log('[PWA] New version available!');
                            window.showPWAUpdatePrompt && window.showPWAUpdatePrompt();
                        }
                    });
                });
            })
            .catch(err => console.log('[PWA] SW registration failed:', err));
        
        // Listen for update messages from SW
        navigator.serviceWorker.addEventListener('message', event => {
            if (event.data.type === 'APP_UPDATED') {
                console.log('[PWA] Updated to version:', event.data.version);
                window.showPWAUpdatePrompt && window.showPWAUpdatePrompt();
            }
        });
        
        // Handle controller change (new SW took over)
        navigator.serviceWorker.addEventListener('controllerchange', () => {
            console.log('[PWA] New SW took control, reloading...');
            window.location.reload();
        });
    }
    
    // Global function to show update prompt
    window.showPWAUpdatePrompt = function() {
        if (document.getElementById('pwaUpdatePrompt')) return;
        
        const prompt = document.createElement('div');
        prompt.id = 'pwaUpdatePrompt';
        prompt.innerHTML = `
            <div style="position:fixed;bottom:calc(100px + env(safe-area-inset-bottom));left:20px;right:20px;
                        background:#0f477c;color:white;padding:14px 18px;border-radius:12px;
                        display:flex;align-items:center;justify-content:space-between;gap:12px;
                        box-shadow:0 4px 20px rgba(0,0,0,0.3);z-index:9999;font-family:inherit;">
                <span style="font-size:13px;"><i class="bi bi-arrow-repeat" style="margin-right:8px;"></i>Update available</span>
                <button onclick="window.location.reload()" style="background:white;color:#0f477c;border:none;
                        padding:8px 14px;border-radius:8px;font-weight:600;cursor:pointer;font-size:12px;">Update</button>
            </div>
        `;
        document.body.appendChild(prompt);
    };
})();
</script>
