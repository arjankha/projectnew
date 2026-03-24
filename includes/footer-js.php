<!--   Core JS Files   -->
<script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
<script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
<script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
<script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

<!-- Chart JS -->
<script src="<?php echo asset('js/plugin/chart.js/chart.min.js'); ?>"></script>

<!-- jQuery Sparkline -->
<script src="<?php echo asset('js/plugin/jquery.sparkline/jquery.sparkline.min.js'); ?>"></script>

<!-- Chart Circle -->
<script src="<?php echo asset('js/plugin/chart-circle/circles.min.js'); ?>"></script>

<!-- Datatables -->
<script src="<?php echo asset('js/plugin/datatables/datatables.min.js'); ?>"></script>

<!-- Bootstrap Notify -->
<script src="<?php echo asset('js/plugin/bootstrap-notify/bootstrap-notify.min.js'); ?>"></script>

<!-- Kaiadmin JS -->
<script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

<script>
// Global navbar and sidebar functionality - included on all admin pages
$(document).ready(function() {
    // Initialize Bootstrap dropdowns
    var dropdownElementList = [].slice.call(document.querySelectorAll('[data-bs-toggle="dropdown"]'));
    var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
        return new bootstrap.Dropdown(dropdownToggleEl);
    });
    
    // Fix navbar dropdown z-index issues
    $('.navbar-nav .dropdown').on('show.bs.dropdown', function () {
        $(this).find('.dropdown-menu').first().stop(true, true).fadeIn();
    });
    
    $('.navbar-nav .dropdown').on('hide.bs.dropdown', function () {
        $(this).find('.dropdown-menu').first().stop(true, true).fadeOut();
    });
    
    // Ensure clicks work on navbar items
    $('.navbar-nav a').off('click.prevent').on('click.prevent', function(e) {
        if ($(this).attr('data-bs-toggle') === 'dropdown') {
            e.preventDefault();
            $(this).dropdown('toggle');
        } else if ($(this).attr('href') && $(this).attr('href') !== '#') {
            window.location.href = $(this).attr('href');
        }
    });
    
    // Handle notification clicks
    $('.notif-box a').on('click', function(e) {
        if ($(this).attr('href') && $(this).attr('href') !== '#') {
            window.location.href = $(this).attr('href');
        }
    });
    
    // Initialize sidebar menu collapse with better event handling
    $('.nav-collapse').on('shown.bs.collapse', function() {
        $(this).parent().addClass('submenu-open');
    });
    
    $('.nav-collapse').on('hidden.bs.collapse', function() {
        $(this).parent().removeClass('submenu-open');
    });
    
    // Prevent sidebar collapse when clicking on sub-menu items
    $('.nav-collapse .nav li a.sub-menu-link').on('click', function(e) {
        // Don't prevent default - allow normal navigation
        // But stop event from bubbling up to parent collapse handlers
        e.stopPropagation();
    });
    
    // Prevent clicking on sub-menu container from collapsing
    $('.nav-collapse').on('click', function(e) {
        e.stopPropagation();
    });
    
    // Handle main menu toggle clicks properly
    $('.sidebar .nav-item > a[data-bs-toggle="collapse"]').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const target = $(this).attr('href');
        const $target = $(target);
        
        // Close other open menus
        $('.nav-collapse.show').not($target).collapse('hide');
        
        // Toggle current menu
        $target.collapse('toggle');
    });
    
    // Auto-close mobile sidebar when clicking outside (but not on menu items)
    $(document).on('click', function(e) {
        if ($(window).width() < 992) {
            if (!$(e.target).closest('.sidebar, .sidenav-toggler, .nav-collapse').length) {
                $('body').removeClass('sidebar-show');
            }
        }
    });
    
    // Remove the problematic event handler that was causing issues
    // The sidebar menu behavior is now handled by the improved collapse handlers above
});

// Global functions for common admin operations
function showNotification(message, type = 'info') {
    $.notify({
        message: message
    }, {
        type: type,
        delay: 3000,
        placement: {
            from: 'top',
            align: 'right'
        }
    });
}

function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return confirm(message);
}
</script>

<?php if (isset($additionalJS)): ?>
    <?php foreach ($additionalJS as $js): ?>
        <script src="<?php echo $js; ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>