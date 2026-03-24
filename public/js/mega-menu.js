// Mega Menu Implementation
class MegaMenuHandler {
    constructor() {
        this.init();
    }

    init() {
        this.attachEventListeners();
        this.handleMobileResponsive();
        this.addKeyboardNavigation();
    }

    attachEventListeners() {
        // Handle hover events for dropdown menus
        const navItems = document.querySelectorAll('.nav-item');
        
        navItems.forEach(item => {
            const dropdown = item.querySelector('.dropdown');
            const subDropdowns = item.querySelectorAll('.sub-dropdown');
            
            if (dropdown || subDropdowns.length > 0) {
                // Mouse enter
                item.addEventListener('mouseenter', () => {
                    this.showDropdown(item);
                });

                // Mouse leave
                item.addEventListener('mouseleave', () => {
                    this.hideDropdown(item);
                });

                // Handle sub-dropdown items
                const dropdownItems = item.querySelectorAll('.dropdown-item.has-children');
                dropdownItems.forEach(dropdownItem => {
                    dropdownItem.addEventListener('mouseenter', () => {
                        this.showSubDropdown(dropdownItem);
                    });

                    dropdownItem.addEventListener('mouseleave', () => {
                        this.hideSubDropdown(dropdownItem);
                    });
                });
            }
        });

        // Handle click events for better mobile support
        const mobileNavItems = document.querySelectorAll('.nav-item > a');
        mobileNavItems.forEach(link => {
            if (link.nextElementSibling && link.nextElementSibling.classList.contains('dropdown')) {
                link.addEventListener('click', (e) => {
                    if (window.innerWidth <= 768) {
                        e.preventDefault();
                        this.toggleMobileDropdown(link.parentNode);
                    }
                });
            }
        });
    }

    showDropdown(navItem) {
        const dropdown = navItem.querySelector('.dropdown');
        if (dropdown) {
            // Hide all other dropdowns first
            this.hideAllDropdowns();
            
            dropdown.style.opacity = '1';
            dropdown.style.visibility = 'visible';
            dropdown.style.transform = 'translateY(0)';
            navItem.classList.add('dropdown-active');
        }
    }

    hideDropdown(navItem) {
        const dropdown = navItem.querySelector('.dropdown');
        if (dropdown) {
            dropdown.style.opacity = '0';
            dropdown.style.visibility = 'hidden';
            dropdown.style.transform = 'translateY(20px)';
            navItem.classList.remove('dropdown-active');
        }
    }

    hideAllDropdowns() {
        const allDropdowns = document.querySelectorAll('.dropdown');
        const allNavItems = document.querySelectorAll('.nav-item');
        
        allDropdowns.forEach(dropdown => {
            dropdown.style.opacity = '0';
            dropdown.style.visibility = 'hidden';
            dropdown.style.transform = 'translateY(20px)';
        });

        allNavItems.forEach(item => {
            item.classList.remove('dropdown-active');
        });
    }

    showSubDropdown(dropdownItem) {
        const subDropdown = dropdownItem.querySelector('.sub-dropdown');
        if (subDropdown) {
            subDropdown.style.opacity = '1';
            subDropdown.style.visibility = 'visible';
            subDropdown.style.transform = 'translateX(0)';
        }
    }

    hideSubDropdown(dropdownItem) {
        const subDropdown = dropdownItem.querySelector('.sub-dropdown');
        if (subDropdown) {
            subDropdown.style.opacity = '0';
            subDropdown.style.visibility = 'hidden';
            subDropdown.style.transform = 'translateX(-20px)';
        }
    }

    toggleMobileDropdown(navItem) {
        const dropdown = navItem.querySelector('.dropdown');
        if (dropdown) {
            const isVisible = dropdown.style.visibility === 'visible' || 
                             dropdown.classList.contains('mobile-active');
            
            if (isVisible) {
                this.hideMobileDropdown(navItem);
            } else {
                this.showMobileDropdown(navItem);
            }
        }
    }

    showMobileDropdown(navItem) {
        const dropdown = navItem.querySelector('.dropdown');
        if (dropdown) {
            // Hide all other mobile dropdowns
            this.hideAllMobileDropdowns();
            
            dropdown.classList.add('mobile-active');
            dropdown.style.display = 'block';
            dropdown.style.position = 'static';
            dropdown.style.opacity = '1';
            dropdown.style.visibility = 'visible';
            dropdown.style.transform = 'none';
            dropdown.style.boxShadow = 'none';
            dropdown.style.background = '#f8f9fa';
            dropdown.style.marginTop = '10px';
            dropdown.style.borderRadius = '8px';
        }
    }

    hideMobileDropdown(navItem) {
        const dropdown = navItem.querySelector('.dropdown');
        if (dropdown) {
            dropdown.classList.remove('mobile-active');
            dropdown.style.display = '';
            dropdown.style.position = '';
            dropdown.style.opacity = '';
            dropdown.style.visibility = '';
            dropdown.style.transform = '';
            dropdown.style.boxShadow = '';
            dropdown.style.background = '';
            dropdown.style.marginTop = '';
            dropdown.style.borderRadius = '';
        }
    }

    hideAllMobileDropdowns() {
        const allDropdowns = document.querySelectorAll('.dropdown.mobile-active');
        allDropdowns.forEach(dropdown => {
            dropdown.classList.remove('mobile-active');
            dropdown.style.display = '';
            dropdown.style.position = '';
            dropdown.style.opacity = '';
            dropdown.style.visibility = '';
            dropdown.style.transform = '';
            dropdown.style.boxShadow = '';
            dropdown.style.background = '';
            dropdown.style.marginTop = '';
            dropdown.style.borderRadius = '';
        });
    }

    handleMobileResponsive() {
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                // Reset mobile dropdowns when switching to desktop
                this.hideAllMobileDropdowns();
            } else {
                // Hide desktop dropdowns when switching to mobile
                this.hideAllDropdowns();
            }
        });
    }

    addKeyboardNavigation() {
        const navItems = document.querySelectorAll('.nav-item a');
        
        navItems.forEach(link => {
            link.addEventListener('keydown', (e) => {
                const navItem = link.closest('.nav-item');
                const dropdown = navItem.querySelector('.dropdown');
                
                switch(e.key) {
                    case 'Enter':
                    case 'Space':
                        if (dropdown) {
                            e.preventDefault();
                            this.toggleMobileDropdown(navItem);
                        }
                        break;
                    case 'Escape':
                        this.hideAllDropdowns();
                        this.hideAllMobileDropdowns();
                        break;
                    case 'ArrowDown':
                        if (dropdown) {
                            e.preventDefault();
                            const firstDropdownLink = dropdown.querySelector('a');
                            if (firstDropdownLink) {
                                firstDropdownLink.focus();
                            }
                        }
                        break;
                }
            });
        });

        // Handle dropdown item navigation
        const dropdownItems = document.querySelectorAll('.dropdown-item');
        dropdownItems.forEach(item => {
            item.addEventListener('keydown', (e) => {
                switch(e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        const nextItem = item.nextElementSibling;
                        if (nextItem) {
                            nextItem.focus();
                        }
                        break;
                    case 'ArrowUp':
                        e.preventDefault();
                        const prevItem = item.previousElementSibling;
                        if (prevItem) {
                            prevItem.focus();
                        }
                        break;
                    case 'Escape':
                        this.hideAllDropdowns();
                        this.hideAllMobileDropdowns();
                        // Return focus to parent nav item
                        const parentNavItem = item.closest('.nav-item').querySelector('a');
                        if (parentNavItem) {
                            parentNavItem.focus();
                        }
                        break;
                }
            });
        });
    }
}

// Initialize mega menu when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new MegaMenuHandler();
});

// Close dropdowns when clicking outside
document.addEventListener('click', (e) => {
    if (!e.target.closest('.nav-container')) {
        const megaMenu = window.megaMenuInstance || new MegaMenuHandler();
        megaMenu.hideAllDropdowns();
        megaMenu.hideAllMobileDropdowns();
    }
});