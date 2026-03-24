<?php
/**
 * Patient App - Floating Radial Navigation
 * iOS AssistiveTouch-style floating navigation button
 * Include this at the bottom of every page for consistent navigation
 * 
 * Required: $activePage (e.g., 'home', 'appointments', 'records', 'profile')
 */

$activePage = $activePage ?? '';

// Determine base path for navigation (works from patient/ folder)
$navBasePath = '';
?>
<!-- Floating Radial Navigation Styles -->
<style>
/* Hide old bottom nav styles */
.bottom-nav-old { display: none !important; }

/* Floating Navigation Container - ABOVE everything including modals */
.floating-nav-container {
    position: fixed;
    z-index: 99999 !important; /* Above all modals and overlays */
    right: 20px;
    bottom: 100px;
    transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    font-family: var(--font-family, 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif);
}

/* Main floating button */
.floating-nav-button {
    width: 48px;
    height: 48px;
    border-radius: var(--radius-lg, 14px);
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    box-shadow: 0 4px 16px rgba(15, 71, 124, 0.35);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    z-index: 10;
    -webkit-tap-highlight-color: transparent;
    touch-action: none;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
    user-select: none;
    -webkit-user-drag: none;
}

.floating-nav-button i {
    font-size: var(--icon-center, 22px);
    color: white;
    transition: transform 0.3s ease;
}

.floating-nav-button:active {
    transform: scale(0.95);
}

.floating-nav-container.expanded .floating-nav-button i {
    transform: rotate(45deg);
}

/* Radial menu items */
.radial-menu {
    position: absolute;
    bottom: 0;
    right: 0;
    pointer-events: none;
}

.floating-nav-container.expanded .radial-menu {
    pointer-events: auto;
}

.radial-item {
    position: absolute;
    width: 44px;
    height: 44px;
    border-radius: var(--radius-lg, 14px);
    background: var(--white, #ffffff);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
    opacity: 0;
    transform: scale(0);
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    text-decoration: none;
    -webkit-tap-highlight-color: transparent;
}

.radial-item i {
    color: var(--primary);
    font-size: var(--icon-nav, 20px);
}

.radial-item span {
    font-size: var(--font-size-2xs, 9px);
    color: var(--text-muted);
    font-weight: 600;
    margin-top: 1px;
    line-height: 1;
}

.radial-item:hover,
.radial-item:active {
    transform: scale(1.1) !important;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.radial-item:hover i,
.radial-item:hover span,
.radial-item:active i,
.radial-item:active span {
    color: white;
}

.radial-item.active {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.radial-item.active i,
.radial-item.active span {
    color: white;
}

/* Expanded state - items fan out in organized arc */
.floating-nav-container.expanded .radial-item {
    opacity: 1;
    transform: scale(1);
}

/* Organized arc layout - much wider spacing */
.floating-nav-container.expanded .radial-item:nth-child(1) { 
    /* Straight up */
    bottom: 65px; 
    right: 0; 
    transition-delay: 0s; 
}
.floating-nav-container.expanded .radial-item:nth-child(2) { 
    bottom: 115px; 
    right: 0; 
    transition-delay: 0.04s; 
}
.floating-nav-container.expanded .radial-item:nth-child(3) { 
    bottom: 165px; 
    right: 0; 
    transition-delay: 0.08s; 
}
.floating-nav-container.expanded .radial-item:nth-child(4) { 
    bottom: 215px; 
    right: 0; 
    transition-delay: 0.12s; 
}
.floating-nav-container.expanded .radial-item:nth-child(5) { 
    bottom: 265px; 
    right: 0; 
    transition-delay: 0.16s; 
}

/* Drag indicator */
.floating-nav-dragging {
    opacity: 0.8;
}

/* Position indicator during drag - hidden */
.float-position-indicator {
    display: none !important;
}
</style>

<!-- Floating Radial Navigation -->
<div class="floating-nav-container" id="floatingNav">
    <!-- Radial menu items -->
    <div class="radial-menu" id="floatingMenu">
        <a href="<?= $navBasePath ?>dashboard.php" class="radial-item <?= $activePage === 'home' ? 'active' : '' ?>">
            <i class="bi bi-house<?= $activePage === 'home' ? '-fill' : '' ?>"></i>
            <span>Home</span>
        </a>
        <a href="<?= $navBasePath ?>appointments.php" class="radial-item <?= $activePage === 'appointments' ? 'active' : '' ?>">
            <i class="bi bi-calendar<?= $activePage === 'appointments' ? '-fill' : '' ?>"></i>
            <span>Appts</span>
        </a>
        <a href="<?= $navBasePath ?>doctors.php" class="radial-item <?= $activePage === 'doctors' ? 'active' : '' ?>">
            <i class="bi bi-person-badge<?= $activePage === 'doctors' ? '-fill' : '' ?>"></i>
            <span>Doctors</span>
        </a>
        <a href="<?= $navBasePath ?>records.php" class="radial-item <?= $activePage === 'records' ? 'active' : '' ?>">
            <i class="bi bi-folder<?= $activePage === 'records' ? '-fill' : '' ?>"></i>
            <span>Records</span>
        </a>
        <a href="<?= $navBasePath ?>profile.php" class="radial-item <?= $activePage === 'profile' ? 'active' : '' ?>">
            <i class="bi bi-person<?= $activePage === 'profile' ? '-fill' : '' ?>"></i>
            <span>Profile</span>
        </a>
    </div>

    <!-- Main button -->
    <div class="floating-nav-button" id="floatingButton">
        <i class="bi bi-grid-3x3-gap-fill"></i>
    </div>
</div>

<!-- Floating Navigation Script -->
<script>
(function() {
    const floatingNav = document.getElementById('floatingNav');
    const floatingButton = document.getElementById('floatingButton');
    
    if (!floatingNav || !floatingButton) return;
    
    let isDragging = false;
    let isExpanded = false;
    let startX, startY, initialX, initialY;
    let dragThreshold = 10;
    let hasMoved = false;
    let wasDragging = false;

    // Load saved position from localStorage
    function loadPosition() {
        const saved = localStorage.getItem('floatingNavPosition');
        if (saved) {
            const pos = JSON.parse(saved);
            floatingNav.style.right = 'auto';
            floatingNav.style.bottom = 'auto';
            floatingNav.style.left = pos.left + 'px';
            floatingNav.style.top = pos.top + 'px';
        }
    }

    // Save position to localStorage
    function savePosition() {
        const rect = floatingNav.getBoundingClientRect();
        localStorage.setItem('floatingNavPosition', JSON.stringify({
            left: rect.left,
            top: rect.top
        }));
    }

    // Touch start
    floatingButton.addEventListener('touchstart', (e) => {
        const touch = e.touches[0];
        startX = touch.clientX;
        startY = touch.clientY;
        
        const rect = floatingNav.getBoundingClientRect();
        initialX = rect.left;
        initialY = rect.top;
        
        isDragging = false;
        hasMoved = false;
        
        if (!isExpanded) {
            floatingNav.style.transition = 'none';
        }
    }, { passive: true });

    // Touch move
    floatingButton.addEventListener('touchmove', (e) => {
        if (isExpanded) return;
        
        const touch = e.touches[0];
        const deltaX = Math.abs(touch.clientX - startX);
        const deltaY = Math.abs(touch.clientY - startY);
        
        if (!isDragging && (deltaX > dragThreshold || deltaY > dragThreshold)) {
            isDragging = true;
            floatingNav.classList.add('floating-nav-dragging');
        }
        
        if (isDragging) {
            hasMoved = true;
            const moveX = touch.clientX - startX;
            const moveY = touch.clientY - startY;
            
            // Calculate new position with bounds checking
            const windowWidth = window.innerWidth;
            const windowHeight = window.innerHeight;
            const margin = 10;
            const btnSize = 48;
            
            let newX = Math.max(margin, Math.min(initialX + moveX, windowWidth - btnSize - margin));
            let newY = Math.max(margin, Math.min(initialY + moveY, windowHeight - btnSize - margin));
            
            floatingNav.style.right = 'auto';
            floatingNav.style.bottom = 'auto';
            floatingNav.style.left = newX + 'px';
            floatingNav.style.top = newY + 'px';
            
            e.preventDefault();
        }
    }, { passive: false });

    // Touch end
    floatingButton.addEventListener('touchend', (e) => {
        floatingNav.classList.remove('floating-nav-dragging');
        
        if (isDragging && hasMoved) {
            ensureWithinBounds();
            savePosition();
            wasDragging = true;
        }
        
        isDragging = false;
        hasMoved = false;
        startX = null;
        startY = null;
        
        floatingNav.style.transition = 'all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
    });

    // Mouse events (for desktop)
    floatingButton.addEventListener('mousedown', (e) => {
        startX = e.clientX;
        startY = e.clientY;
        
        const rect = floatingNav.getBoundingClientRect();
        initialX = rect.left;
        initialY = rect.top;
        
        isDragging = false;
        hasMoved = false;
        
        if (!isExpanded) {
            floatingNav.style.transition = 'none';
        }
    });

    document.addEventListener('mousemove', (e) => {
        if (isExpanded || !startX) return;
        
        const deltaX = Math.abs(e.clientX - startX);
        const deltaY = Math.abs(e.clientY - startY);
        
        if (!isDragging && (deltaX > dragThreshold || deltaY > dragThreshold)) {
            isDragging = true;
            floatingNav.classList.add('floating-nav-dragging');
        }
        
        if (isDragging) {
            hasMoved = true;
            const moveX = e.clientX - startX;
            const moveY = e.clientY - startY;
            
            // Calculate new position with bounds checking
            const windowWidth = window.innerWidth;
            const windowHeight = window.innerHeight;
            const margin = 10;
            const btnSize = 48;
            
            let newX = Math.max(margin, Math.min(initialX + moveX, windowWidth - btnSize - margin));
            let newY = Math.max(margin, Math.min(initialY + moveY, windowHeight - btnSize - margin));
            
            floatingNav.style.right = 'auto';
            floatingNav.style.bottom = 'auto';
            floatingNav.style.left = newX + 'px';
            floatingNav.style.top = newY + 'px';
        }
    });

    document.addEventListener('mouseup', (e) => {
        floatingNav.classList.remove('floating-nav-dragging');
        
        if (isDragging && hasMoved) {
            ensureWithinBounds();
            savePosition();
            wasDragging = true;
        }
        isDragging = false;
        hasMoved = false;
        startX = null;
        
        floatingNav.style.transition = 'all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
    });

    // Keep within screen bounds
    function ensureWithinBounds() {
        const rect = floatingNav.getBoundingClientRect();
        const windowWidth = window.innerWidth;
        const windowHeight = window.innerHeight;
        const margin = 10;
        
        let newLeft = rect.left;
        let newTop = rect.top;
        
        if (rect.left < margin) {
            newLeft = margin;
        } else if (rect.right > windowWidth - margin) {
            newLeft = windowWidth - rect.width - margin;
        }
        
        if (rect.top < margin) {
            newTop = margin;
        } else if (rect.bottom > windowHeight - margin) {
            newTop = windowHeight - rect.height - margin;
        }
        
        floatingNav.style.left = newLeft + 'px';
        floatingNav.style.top = newTop + 'px';
        floatingNav.style.right = 'auto';
        floatingNav.style.bottom = 'auto';
    }

    // Toggle menu
    function toggleMenu() {
        isExpanded = !isExpanded;
        floatingNav.classList.toggle('expanded', isExpanded);
    }

    // Close menu
    function closeMenu() {
        isExpanded = false;
        floatingNav.classList.remove('expanded');
    }

    // Click handler for toggle
    floatingButton.addEventListener('click', (e) => {
        if (wasDragging) {
            wasDragging = false;
        } else {
            toggleMenu();
        }
        e.stopPropagation();
    });

    // Close on outside click
    document.addEventListener('click', (e) => {
        if (isExpanded && !floatingNav.contains(e.target)) {
            closeMenu();
        }
    });

    // Handle window resize
    window.addEventListener('resize', ensureWithinBounds);

    // Initialize
    loadPosition();
})();
</script>
