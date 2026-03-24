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

<!-- Kaiadmin JS -->
<script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

<?php if (isset($additionalJS)): ?>
    <?php foreach ($additionalJS as $js): ?>
        <script src="<?php echo $js; ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
