<?php
// Include content helper if not already included
if (!function_exists('getContent')) {
    include_once 'content_helper.php';
}
if (!function_exists('getSystemSetting')) {
    include_once 'config/config.php';
}
?>
    <footer class="footer ftco-section">
      <div class="container">
        <div class="row mb-5">
          <div class="col-md-3">
            <div class="ftco-footer-widget mb-4">
              <?php 
              // Use white logo for dark footer background, fallback to regular logo
              $hospital_logo_white = getSystemSetting('hospital_logo_white');
              $hospital_logo = getSystemSetting('hospital_logo');
              $footer_logo = !empty($hospital_logo_white) ? $hospital_logo_white : $hospital_logo;
              
              if (!empty($footer_logo) && file_exists('../' . $footer_logo)): ?>
                <img src="<?php echo asset($footer_logo); ?>" alt="<?php echo getSystemSetting('hospital_name', null, 'Hospital'); ?>" style="height: 60px; width: auto; margin-bottom: 15px;">
              <?php endif; ?>
              <h2 class="ftco-heading-2"><?php echo getSystemSetting('hospital_name'); ?></h2>
              <?php if (getSystemSetting('hospital_tagline')): ?>
              <p><?php echo getSystemSetting('hospital_tagline'); ?></p>
              <?php endif; ?>
            </div>
            <ul class="ftco-footer-social list-unstyled float-md-left float-lft ">
              <?php if (getSystemSetting('social_twitter')): ?>
              <li class="ftco-animate"><a href="<?php echo getSystemSetting('social_twitter'); ?>" target="_blank"><span class="icon-twitter"></span></a></li>
              <?php endif; ?>
              <?php if (getSystemSetting('social_facebook')): ?>
              <li class="ftco-animate"><a href="<?php echo getSystemSetting('social_facebook'); ?>" target="_blank"><span class="icon-facebook"></span></a></li>
              <?php endif; ?>
              <?php if (getSystemSetting('social_instagram')): ?>
              <li class="ftco-animate"><a href="<?php echo getSystemSetting('social_instagram'); ?>" target="_blank"><span class="icon-instagram"></span></a></li>
              <?php endif; ?>
              <?php if (getSystemSetting('social_linkedin')): ?>
              <li class="ftco-animate"><a href="<?php echo getSystemSetting('social_linkedin'); ?>" target="_blank"><span class="icon-linkedin"></span></a></li>
              <?php endif; ?>
              <?php if (getSystemSetting('social_youtube')): ?>
              <li class="ftco-animate"><a href="<?php echo getSystemSetting('social_youtube'); ?>" target="_blank"><span class="icon-youtube"></span></a></li>
              <?php endif; ?>
            </ul>
          </div>
          <div class="col-md-2">
            <div class="ftco-footer-widget mb-4 ml-md-5">
              <h2 class="ftco-heading-2">Footer Links</h2>
              <ul class="list-unstyled">
                <?php
                $footer_menu = getMenuItems(5); // Get footer menu items (menu_id = 5)
                foreach ($footer_menu as $item) {
                    $url = generateMenuUrl($item);
                    echo '<li><a href="' . htmlspecialchars($url) . '" class="py-2 d-block">' . htmlspecialchars($item['title']) . '</a></li>';
                }
                ?>
              </ul>
            </div>
          </div>
          <div class="col-md-4 pr-md-4">
            <div class="ftco-footer-widget mb-4">
              <h2 class="ftco-heading-2">Contact Information</h2>
              <div class="block-23 mb-3">
                <ul>
                  <?php if (getSystemSetting('hospital_address')): ?>
                  <li><span class="icon icon-map-marker"></span><span class="text"><?php echo getSystemSetting('hospital_address'); ?></span></li>
                  <?php endif; ?>
                  <?php if (getSystemSetting('hospital_phone')): ?>
                  <li><a href="tel:<?php echo getSystemSetting('hospital_phone'); ?>"><span class="icon icon-phone"></span><span class="text"><?php echo getSystemSetting('hospital_phone'); ?></span></a></li>
                  <?php endif; ?>
                  <?php if (getSystemSetting('emergency_number')): ?>
                  <li><a href="tel:<?php echo getSystemSetting('emergency_number'); ?>"><span class="icon icon-phone"></span><span class="text">Emergency: <?php echo getSystemSetting('emergency_number'); ?></span></a></li>
                  <?php endif; ?>
                  <?php if (getSystemSetting('hospital_email')): ?>
                  <li><a href="mailto:<?php echo getSystemSetting('hospital_email'); ?>"><span class="icon icon-envelope"></span><span class="text"><?php echo getSystemSetting('hospital_email'); ?></span></a></li>
                  <?php endif; ?>
                </ul>
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="ftco-footer-widget mb-4">
            	<h2 class="ftco-heading-2">Working Hours</h2>
            	<div class="block-23 mb-3">
	              <ul>
	                <?php if (getSystemSetting('hospital_opd_hours')): ?>
	                <li><span class="icon icon-clock-o"></span><span class="text">OPD: <?php echo getSystemSetting('hospital_opd_hours'); ?></span></li>
	                <?php endif; ?>
	                <?php if (getSystemSetting('hospital_emergency_hours')): ?>
	                <li><span class="icon icon-heartbeat"></span><span class="text">Emergency: <?php echo getSystemSetting('hospital_emergency_hours'); ?></span></li>
	                <?php endif; ?>
	                <?php if (getSystemSetting('hospital_lab_hours')): ?>
	                <li><span class="icon icon-flask"></span><span class="text">Lab: <?php echo getSystemSetting('hospital_lab_hours'); ?></span></li>
	                <?php endif; ?>
	              </ul>
	            </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-12 text-center">
            <p>&copy; <?php echo date('Y'); ?> <?php echo getSystemSetting('hospital_name', null, 'Hospital'); ?> | Powered by <?php echo getSystemSetting('app_name', null, 'MediQ System'); ?>. All Rights Reserved.</p>
          </div>
        </div>
      </div>
    </footer>
    
    <!-- Modal for Appointment -->
    <div class="modal fade" id="modalRequest" tabindex="-1" role="dialog" aria-labelledby="modalRequestLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h4 class="modal-title" id="modalRequestLabel"><?= getContent('appointment_modal_title') ?: 'Appointment'; ?></h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <form action="book-appointment.php" method="POST">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <input type="text" name="first_name" class="form-control" placeholder="<?= getContent('form_first_name_placeholder') ?: 'First Name'; ?>" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <input type="text" name="last_name" class="form-control" placeholder="<?= getContent('form_last_name_placeholder') ?: 'Last Name'; ?>" required>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <input type="email" name="email" class="form-control" placeholder="<?= getContent('form_email_placeholder') ?: 'Email'; ?>" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <input type="tel" name="phone" class="form-control" placeholder="<?= getContent('form_phone_placeholder') ?: 'Phone'; ?>" required>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <input type="text" name="appointment_date" class="form-control appointment_date" placeholder="<?= getContent('form_date_placeholder') ?: 'Date'; ?>" required>
                  </div>    
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <input type="text" name="appointment_time" class="form-control appointment_time" placeholder="<?= getContent('form_time_placeholder') ?: 'Time'; ?>" required>
                  </div>
                </div>
              </div>
              <div class="form-group">
                <textarea name="message" class="form-control" cols="30" rows="4" placeholder="<?= getContent('form_message_placeholder') ?: 'Message'; ?>"></textarea>
              </div>
              <div class="form-group">
                <input type="submit" value="<?= getContent('form_submit_text') ?: 'Make an Appointment'; ?>" class="btn btn-primary">
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- JavaScript files -->
    <script src="<?php echo asset('js/jquery.min.js'); ?>"></script>
    <script src="<?php echo asset('js/jquery-migrate-3.0.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/jquery.easing.1.3.js'); ?>"></script>
    <script src="<?php echo asset('js/jquery.waypoints.min.js'); ?>"></script>
    <script src="<?php echo asset('js/jquery.stellar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/owl.carousel.min.js'); ?>"></script>
    <script src="<?php echo asset('js/jquery.magnific-popup.min.js'); ?>"></script>
    <script src="<?php echo asset('js/aos.js'); ?>"></script>
    <script src="<?php echo asset('js/jquery.animateNumber.min.js'); ?>"></script>
    <script src="<?php echo asset('js/bootstrap-datepicker.js'); ?>"></script>
    <script src="<?php echo asset('js/jquery.timepicker.min.js'); ?>"></script>
    <script src="<?php echo asset('js/scrollax.min.js'); ?>"></script>
    <script src="<?php echo asset('js/main.js'); ?>"></script>
    
    <?php
    // Include additional JavaScript if defined
    if (isset($additional_js)) {
        foreach ($additional_js as $js_file) {
            echo '<script src="' . $js_file . '"></script>' . "\n";
        }
    }
    ?>
    
  </body>
</html>