    </div> <!-- End wrapper -->

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>

    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    <!-- jQuery Sparkline -->
    <script src="<?php echo asset('js/plugin/jquery.sparkline/jquery.sparkline.min.js'); ?>"></script>

    <!-- Chart Circle -->
    <script src="<?php echo asset('js/plugin/chart-circle/circles.min.js'); ?>"></script>

    <!-- Datatables -->
    <script src="<?php echo asset('js/plugin/datatables/datatables.min.js'); ?>"></script>

    <!-- Bootstrap Notify -->
    <script src="<?php echo asset('js/plugin/bootstrap-notify/bootstrap-notify.min.js'); ?>"></script>

    <!-- jQuery Vector Maps -->
    <script src="<?php echo asset('js/plugin/jsvectormap/jsvectormap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jsvectormap/world.js'); ?>"></script>

    <!-- Sweet Alert -->
    <script src="<?php echo asset('js/plugin/sweetalert/sweetalert.min.js'); ?>"></script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <!-- Additional page-specific JS can be added here -->
    <?php if (isset($additionalJS)): ?>
        <?php echo $additionalJS; ?>
    <?php endif; ?>
</body>
</html>
