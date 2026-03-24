                <!-- FOOTER -->
                <footer class="footer">
                    <div class="container-fluid d-flex justify-content-between">
                        <div class="copyright">
                            © <?php echo date('Y'); ?> <?php echo defined('APP_NAME') ? APP_NAME : 'MyMediQ HMIS'; ?>. All rights reserved.
                        </div>
                        <div class="footer-links">
                            <a href="#" class="text-muted me-3">Help</a>
                            <a href="#" class="text-muted me-3">Support</a>
                            <a href="#" class="text-muted">Contact</a>
                        </div>
                    </div>
                </footer>

<!-- Core JS Files -->
<script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
<script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
<script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>

<!-- jQuery Scrollbar -->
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

<!-- Sweet Alert -->
<script src="<?php echo asset('js/plugin/sweetalert/sweetalert.min.js'); ?>"></script>

<!-- Select2 -->
<script src="<?php echo asset('js/plugin/select2/select2.full.min.js'); ?>"></script>

<!-- Bootstrap Datepicker -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>

<!-- Kaiadmin JS -->
<script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

<!-- Export Utilities (Excel, PDF, Print) -->
<script src="<?php echo asset('js/export-utils.js'); ?>"></script>

<!-- Debug and Minimal Navbar Fix (kaiadmin.min.js handles main functionality) -->
<script>
$(document).ready(function() {
    // ============ GLOBAL MODAL FIX ============
    // Move all modals to body level to prevent z-index issues
    // This is the recommended approach for Bootstrap modals in nested layouts
    $('.modal').each(function() {
        var $modal = $(this);
        // Only move if not already direct child of body
        if (!$modal.parent().is('body')) {
            $modal.appendTo('body');
        }
    });
    
    // Fix for Bootstrap modal backdrop not being removed properly
    $(document).on('hidden.bs.modal', '.modal', function () {
        var $modal = $(this);
        
        // Small delay to let Bootstrap finish its cleanup
        setTimeout(function() {
            // Remove any leftover backdrops
            if ($('.modal.show').length === 0) {
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open');
                $('body').css({
                    'padding-right': '',
                    'overflow': ''
                });
            }
        }, 150);
    });
    
    // Ensure only one backdrop exists when showing modal
    $(document).on('show.bs.modal', '.modal', function () {
        // Remove extra backdrops if they exist
        setTimeout(function() {
            var backdrops = $('.modal-backdrop');
            if (backdrops.length > 1) {
                backdrops.not(':last').remove();
            }
        }, 100);
    });
    
    // Force cleanup button (emergency) - adds ability to press ESC twice to force cleanup
    var escPressCount = 0;
    var escResetTimer;
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            escPressCount++;
            clearTimeout(escResetTimer);
            escResetTimer = setTimeout(function() { escPressCount = 0; }, 500);
            
            // Double ESC within 500ms = force cleanup
            if (escPressCount >= 2) {
                $('.modal-backdrop').remove();
                $('.modal').modal('hide').removeClass('show');
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': ''});
                escPressCount = 0;
            }
        }
    });
    // ============ END MODAL FIX ============
    
    // Debug function for testing
    window.testNavbar = function() {
        console.log('Testing navbar manually');
        // Use kaiadmin's expected classes
        $('.wrapper').toggleClass('sidebar_minimize');
        console.log('Wrapper classes:', $('.wrapper')[0]?.className || 'no wrapper');
    };
    
    // Only log debug info, don't add conflicting event handlers
    console.log('jQuery version:', $.fn.jquery);
    console.log('Toggle buttons found:', $('.toggle-sidebar').length);
    console.log('kaiadmin.min.js should handle toggle functionality');
    
    // DataTables initialization for all admin tables
    if (typeof $.fn.DataTable !== 'undefined') {
        // Check if tables exist before initializing
        if ($('#districtsTable').length) {
            $('#districtsTable').DataTable({
                responsive: true,
                pageLength: 25,
                order: [[0, 'asc']]
            });
        }
        
        if ($('#provincesTable').length) {
            $('#provincesTable').DataTable({
                responsive: true,
                pageLength: 25,
                order: [[0, 'asc']]
            });
        }
        
        if ($('#municipalitiesTable').length) {
            $('#municipalitiesTable').DataTable({
                responsive: true,
                pageLength: 25,
                order: [[2, 'asc'], [1, 'asc'], [0, 'asc']]
            });
        }
        
        if ($('#countriesTable').length) {
            $('#countriesTable').DataTable({
                responsive: true,
                pageLength: 25,
                order: [[0, 'asc']]
            });
        }
    }
    
    // Modal functionality for districts
    $('.edit-district').click(function() {
        $('#edit_id').val($(this).data('id'));
        $('#edit_name').val($(this).data('name'));
        $('#edit_province_id').val($(this).data('province-id'));
    });
    
    $('.delete-district').click(function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        
        if (confirm('Are you sure you want to delete the district "' + name + '"? This action cannot be undone and may affect related municipalities.')) {
            $('#delete_id').val(id);
            $('#deleteForm').submit();
        }
    });
    
    // Global filter functions
    window.filterByProvince = function() {
        var provinceId = document.getElementById('provinceFilter').value;
        if (provinceId) {
            window.location.href = 'districts.php?province_id=' + provinceId;
        } else {
            window.location.href = 'districts.php';
        }
    };
    
    window.filterByCountry = function() {
        var countryId = document.getElementById('countryFilter').value;
        if (countryId) {
            window.location.href = window.location.pathname + '?country_id=' + countryId;
        } else {
            window.location.href = window.location.pathname;
        }
    };
    
    window.filterByDistrict = function() {
        var districtId = document.getElementById('districtFilter').value;
        if (districtId) {
            window.location.href = 'municipalities.php?district_id=' + districtId;
        } else {
            window.location.href = 'municipalities.php';
        }
    };
});
</script>

<?php if (isset($additionalJS)): ?>
    <?php foreach ($additionalJS as $js): ?>
        <script src="<?php echo $js; ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>