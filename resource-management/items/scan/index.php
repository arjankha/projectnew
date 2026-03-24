<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/permission_check.php';
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Check if user is logged in and has permission
checkPagePermission('assets.view');

$pageTitle = "Search Asset";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/fonts.min.css'); ?>" />

</head>
<body>
    <div class="wrapper">
        <?php include '../../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../../includes/navbar.php'; ?>
            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3"><?php echo $pageTitle; ?></h3>
                        <ul class="breadcrumbs mb-3">
							<li class="nav-home">
								<a href="<?php echo url('admin/dashboard.php'); ?>">
									<i class="icon-home"></i>
								</a>
							</li>
							<li class="separator">
								<i class="icon-arrow-right"></i>
							</li>
							<li class="nav-item">
								<a href="#">Search</a>
							</li>
						</ul>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8 mx-auto">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Find Asset Details</h4>
                                </div>
                                <div class="card-body text-center">
                                    <p class="card-category mb-4">Enter the Asset Tag of the asset or scan a QR code.</p>
                                    
                                    <form action="<?php echo url('resource-management/items/scan/details.php'); ?>" method="GET">
                                        <div class="input-group mb-3">
                                            <input type="text" class="form-control" name="code" placeholder="Enter Item Code (e.g., MED-001, IT-001)..." required>
                                            <button class="btn btn-primary" type="submit">
                                                <i class="fa fa-search"></i> Search
                                            </button>
                                        </div>
                                    </form>

                                    <div class="mb-3">
                                        <span class="text-muted">OR</span>
                                    </div>
                                    
                                    <button id="start-scan-btn" class="btn btn-outline-primary">
                                        <i class="fas fa-qrcode"></i> Scan QR Code
                                    </button>
                                    
                                    <div id="qr-reader" class="mt-3" style="width: 100%; max-width: 500px; margin: auto; display: none;"></div>
                                    <div id="qr-scan-result" class="mt-3"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
            <?php include '../../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    
    <!-- QR Scanner JS -->
    <script src="<?php echo asset('js/plugin/html5-qrcode/html5-qrcode.min.js'); ?>"></script>
    <script>
        $(document).ready(function() {
            console.log("Page ready. QR Scanner script loaded.");
            
            // Check if html5-qrcode library is loaded
            if (typeof Html5Qrcode === 'undefined') {
                console.error("Html5Qrcode library is not loaded!");
                $('#qr-scan-result').html(`<div class="alert alert-danger">Error: QR Scanner library failed to load.</div>`);
                return;
            }

            const html5QrCode = new Html5Qrcode("qr-reader");
            console.log("Html5Qrcode instance created.");

            function onScanSuccess(decodedText, decodedResult) {
                console.log(`Scan successful: ${decodedText}`);
                html5QrCode.stop().then(ignore => {
                    $('#qr-scan-result').html(`<div class="alert alert-success">Scan successful! Redirecting...</div>`);
                    window.location.href = `<?php echo url('resource-management/items/scan/details.php'); ?>?tag=${decodedText}`;
                }).catch(err => {
                    console.error("Failed to stop scanning.", err);
                    // Still redirect even if stopping failed
                    window.location.href = `<?php echo url('resource-management/items/scan/details.php'); ?>?tag=${decodedText}`;
                });
            }

            function onScanFailure(error) { 
                // This function is called frequently. 
                // We can add a counter to log only occasionally if needed for debugging.
                // console.log(`Scan failure: ${error}`);
            }

            $('#start-scan-btn').on('click', function() {
                console.log("Scan button clicked.");
                $(this).hide();
                $('#qr-reader').show();

                const config = { fps: 10, qrbox: { width: 250, height: 250 } };
                
                console.log("Attempting to start QR code scanner...");
                html5QrCode.start({ facingMode: "environment" }, config, onScanSuccess, onScanFailure)
                    .catch(err => {
                        console.error("Unable to start scanning.", err);
                        let errorMsg = "Could not start camera. Please ensure permissions are granted.";
                        if (window.location.protocol !== 'https:' && window.location.hostname !== 'localhost') {
                            errorMsg += "<br><small><strong>Note:</strong> Camera access requires a secure connection (HTTPS) or localhost.</small>";
                        }
                        $('#qr-scan-result').html(`<div class="alert alert-danger">${errorMsg}</div>`);
                    });
            });
        });
    </script>
</body>
</html> 