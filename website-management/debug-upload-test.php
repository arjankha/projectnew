<?php
/**
 * Session & Upload Debug Test
 * Check if session is working and test upload
 */
session_start();

// Debug information
$sessionInfo = [
    'session_id' => session_id(),
    'user_id' => $_SESSION['user_id'] ?? null,
    'session_vars' => array_keys($_SESSION),
    'is_logged_in' => isset($_SESSION['user_id'])
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session & Upload Debug</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <!-- Session Status -->
                <div class="card mb-4">
                    <div class="card-header <?= $sessionInfo['is_logged_in'] ? 'bg-success' : 'bg-danger' ?> text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-user-circle me-2"></i>Session Status
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($sessionInfo['is_logged_in']): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>You are logged in!
                            </div>
                            <table class="table table-sm">
                                <tr>
                                    <th>User ID:</th>
                                    <td><?= $sessionInfo['user_id'] ?></td>
                                </tr>
                                <tr>
                                    <th>Session ID:</th>
                                    <td><code><?= $sessionInfo['session_id'] ?></code></td>
                                </tr>
                                <tr>
                                    <th>Session Variables:</th>
                                    <td><?= implode(', ', $sessionInfo['session_vars']) ?></td>
                                </tr>
                            </table>
                        <?php else: ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>You are NOT logged in!
                            </div>
                            <p>Upload will fail because upload-image.php requires authentication.</p>
                            <a href="../admin/index.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                            </a>
                            <button class="btn btn-warning" onclick="fakeLogin()">
                                <i class="fas fa-user-secret me-2"></i>Fake Login (Test Only)
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upload Test -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-upload me-2"></i>Upload Test</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$sessionInfo['is_logged_in']): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-info-circle me-2"></i>Login first before testing upload
                            </div>
                        <?php endif; ?>
                        
                        <form id="debugUploadForm" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Select Folder</label>
                                <select name="folder" class="form-select">
                                    <option value="pages">Pages</option>
                                    <option value="hero">Hero Images</option>
                                    <option value="sections">Sections</option>
                                    <option value="facilities">Facilities</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Select Image</label>
                                <input type="file" name="image" class="form-control" accept="image/*" required>
                            </div>
                            
                            <div class="progress mb-3" id="progressBar" style="display: none;">
                                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary" <?= !$sessionInfo['is_logged_in'] ? 'disabled' : '' ?>>
                                <i class="fas fa-upload me-2"></i>Test Upload
                            </button>
                        </form>
                        
                        <div id="result" class="mt-3"></div>
                    </div>
                </div>

                <!-- Debug Log -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h6 class="mb-0">Debug Log</h6>
                    </div>
                    <div class="card-body">
                        <div id="debugLog" style="max-height: 300px; overflow-y: auto; font-family: monospace; font-size: 12px;">
                            <div class="text-muted">Waiting for upload test...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function log(message, type = 'info') {
        const colors = {
            info: '#0d6efd',
            success: '#198754',
            error: '#dc3545',
            warning: '#ffc107'
        };
        const timestamp = new Date().toLocaleTimeString();
        $('#debugLog').append(`<div style="color: ${colors[type]}; margin-bottom: 5px;">[${timestamp}] ${message}</div>`);
        $('#debugLog').scrollTop($('#debugLog')[0].scrollHeight);
    }

    function fakeLogin() {
        $.post('debug-fake-login.php', function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Failed to create fake session');
            }
        });
    }

    $('#debugUploadForm').on('submit', function(e) {
        e.preventDefault();
        
        log('Starting upload test...', 'info');
        
        const formData = new FormData(this);
        const file = $('input[name="image"]')[0].files[0];
        const folder = $('select[name="folder"]').val();
        
        log(`File: ${file.name} (${(file.size / 1024).toFixed(2)} KB)`, 'info');
        log(`Folder: ${folder}`, 'info');
        log(`Upload URL: upload-image.php`, 'info');
        
        $('#progressBar').show();
        $('.progress-bar').css('width', '0%');
        $('#result').html('');
        
        $.ajax({
            url: 'upload-image.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                const xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable) {
                        const percent = (e.loaded / e.total) * 100;
                        $('.progress-bar').css('width', percent + '%');
                        $('.progress-bar').text(Math.round(percent) + '%');
                        log(`Upload progress: ${Math.round(percent)}%`, 'info');
                    }
                });
                return xhr;
            },
            success: function(response) {
                $('#progressBar').hide();
                log('Server responded successfully', 'success');
                log('Response: ' + JSON.stringify(response, null, 2), 'info');
                
                if (response.success) {
                    log('✓ Upload successful!', 'success');
                    
                    $('#result').html(`
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>Upload successful!
                            <hr>
                            <strong>URL:</strong> <code>${response.url}</code><br>
                            <strong>Filename:</strong> ${response.filename}<br>
                            <strong>Size:</strong> ${(response.size / 1024).toFixed(2)} KB<br>
                            <img src="${response.url}" style="max-width: 300px; margin-top: 10px;" class="img-thumbnail">
                        </div>
                    `);
                } else {
                    log('✗ Upload failed: ' + response.message, 'error');
                    
                    $('#result').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i><strong>Error:</strong> ${response.message}
                        </div>
                    `);
                }
            },
            error: function(xhr, status, error) {
                $('#progressBar').hide();
                log('✗ AJAX request failed!', 'error');
                log(`HTTP Status: ${xhr.status}`, 'error');
                log(`Error: ${error}`, 'error');
                log(`Response Text: ${xhr.responseText}`, 'error');
                
                $('#result').html(`
                    <div class="alert alert-danger">
                        <strong>HTTP Error:</strong> ${xhr.status}<br>
                        <strong>Status:</strong> ${status}<br>
                        <strong>Error:</strong> ${error}<br>
                        <strong>Response:</strong> <pre>${xhr.responseText}</pre>
                    </div>
                `);
            }
        });
    });

    log('Page loaded. Session status: <?= $sessionInfo['is_logged_in'] ? 'LOGGED IN' : 'NOT LOGGED IN' ?>', '<?= $sessionInfo['is_logged_in'] ? 'success' : 'warning' ?>');
    </script>
</body>
</html>
