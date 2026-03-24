    <?php if ($isSimplePage): ?>
        <!-- Close Simple Layout -->
        </div> <!-- End container-fluid -->
    <?php else: ?>
        <!-- Close Full Layout -->
                    </div> <!-- End page-inner -->
                </div> <!-- End container -->
                
                <!-- FOOTER -->
                <footer class="footer">
                    <?php include __DIR__ . '/footer.php'; ?>
                </footer>
            </div> <!-- End main-panel -->
        </div> <!-- End wrapper -->
    <?php endif; ?>

    <?php
    // Auto-display alerts if variables exist
    if (isset($message) && !empty($message)) {
        echo '<script>
        $(document).ready(function() {
            $("body").prepend(\'<div class="alert alert-success alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999;"><i class="fas fa-check-circle me-2"></i>' . addslashes(htmlspecialchars($message)) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>\');
            setTimeout(function() { $(".alert").fadeOut(); }, 5000);
        });
        </script>';
    }
    
    if (isset($error) && !empty($error)) {
        echo '<script>
        $(document).ready(function() {
            $("body").prepend(\'<div class="alert alert-danger alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999;"><i class="fas fa-exclamation-triangle me-2"></i>' . addslashes(htmlspecialchars($error)) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>\');
            setTimeout(function() { $(".alert").fadeOut(); }, 5000);
        });
        </script>';
    }
    ?>

    <!-- ALL JAVASCRIPT FILES -->
    <!-- jQuery -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <!-- Popper JS -->
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <!-- Bootstrap 5 -->
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    
    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    
    <!-- Chart.js -->
    <script src="<?php echo asset('js/plugin/chart.js/chart.min.js'); ?>"></script>
    
    <!-- jQuery Vector Maps -->
    <script src="<?php echo asset('js/plugin/jsvectormap/jsvectormap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jsvectormap/world.js'); ?>"></script>
    
    <!-- Sweet Alert -->
    <script src="<?php echo asset('js/plugin/sweetalert/sweetalert.min.js'); ?>"></script>
    
    <!-- DataTables -->
    <script src="<?php echo asset('js/plugin/datatables/datatables.min.js'); ?>"></script>
    
    <!-- Select2 -->
    <script src="<?php echo asset('js/plugin/select2/select2.min.js'); ?>"></script>
    
    <!-- Date Picker -->
    <script src="<?php echo asset('js/plugin/datepicker/bootstrap-datepicker.js'); ?>"></script>
    
    <!-- Moment.js -->
    <script src="<?php echo asset('js/plugin/moment/moment.min.js'); ?>"></script>
    
    <!-- Kaiadmin Main JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    
    <!-- Custom JS for specific pages -->
    <?php if (!empty($customJS)): ?>
        <?php foreach ($customJS as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inline JavaScript -->
    <?php if (!empty($inlineJS)): ?>
        <script><?php echo $inlineJS; ?></script>
    <?php endif; ?>
    
    <!-- Global JavaScript -->
    <script>
        $(document).ready(function() {
            // Initialize Select2 for all select elements with select2 class
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Select an option'
            });
            
            // Initialize DataTables for all tables with datatable class
            $('.datatable').DataTable({
                responsive: true,
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search records..."
                }
            });
            
            // Initialize date pickers
            $('.datepicker').datepicker({
                format: 'yyyy-mm-dd',
                autoclose: true,
                todayHighlight: true
            });
            
            // Initialize tooltips
            $('[data-bs-toggle="tooltip"]').tooltip();
            
            // Initialize popovers
            $('[data-bs-toggle="popover"]').popover();
            
            // Auto-hide alerts after 5 seconds
            setTimeout(function() {
                $('.alert').fadeOut('slow');
            }, 5000);
        });

        // Global confirmation function for delete actions
        function confirmDelete(message = 'Are you sure you want to delete this item?') {
            return confirm(message);
        }

        // Global AJAX error handler
        $(document).ajaxError(function(event, jqXHR, ajaxSettings, thrownError) {
            console.error('AJAX Error:', thrownError);
            swal('Error', 'An error occurred while processing your request. Please try again.', 'error');
        });
    </script>
</body>
</html>