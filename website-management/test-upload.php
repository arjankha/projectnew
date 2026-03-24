<?php
/**
 * Simple Upload Test
 * Visit this page to test if the upload functionality is working
 */
session_start();

// Create a test session for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Fake login for testing
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-6 mx-auto">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-upload me-2"></i>Upload Test</h5>
                    </div>
                    <div class="card-body">
                        <form id="testUploadForm" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Select Folder</label>
                                <select name="folder" class="form-select" required>
                                    <option value="pages">Pages</option>
                                    <option value="hero">Hero Images</option>
                                    <option value="sections">Sections</option>
                                    <option value="facilities">Facilities</option>
                                    <option value="testimonials">Testimonials</option>
                                    <option value="news">News</option>
                                    <option value="doctors">Doctors</option>
                                    <option value="departments">Departments</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Select Image</label>
                                <input type="file" name="image" class="form-control" accept="image/*" required>
                            </div>
                            
                            <div class="progress mb-3" id="progressBar" style="display: none;">
                                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload me-2"></i>Upload Test
                            </button>
                        </form>
                        
                        <div id="result" class="mt-3"></div>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h6 class="mb-0">Test Results</h6>
                    </div>
                    <div class="card-body">
                        <div id="testResults">
                            <p class="text-muted">Upload an image to see results...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $('#testUploadForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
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
                    }
                });
                return xhr;
            },
            success: function(response) {
                $('#progressBar').hide();
                console.log('Response:', response);
                
                if (response.success) {
                    $('#result').html(`
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>Upload successful!
                        </div>
                    `);
                    
                    $('#testResults').html(`
                        <table class="table table-sm">
                            <tr>
                                <th>Status:</th>
                                <td><span class="badge bg-success">SUCCESS</span></td>
                            </tr>
                            <tr>
                                <th>URL:</th>
                                <td><code>${response.url}</code></td>
                            </tr>
                            <tr>
                                <th>Filename:</th>
                                <td>${response.filename}</td>
                            </tr>
                            <tr>
                                <th>Size:</th>
                                <td>${(response.size / 1024).toFixed(2)} KB</td>
                            </tr>
                            <tr>
                                <th>Type:</th>
                                <td>${response.type}</td>
                            </tr>
                            <tr>
                                <th>Preview:</th>
                                <td><img src="${response.url}" style="max-width: 200px; height: auto;" class="img-thumbnail"></td>
                            </tr>
                        </table>
                    `);
                } else {
                    $('#result').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>${response.message}
                        </div>
                    `);
                    $('#testResults').html(`
                        <div class="alert alert-danger">
                            <strong>Error:</strong> ${response.message}
                        </div>
                    `);
                }
            },
            error: function(xhr, status, error) {
                $('#progressBar').hide();
                $('#result').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-times-circle me-2"></i>Upload failed: ${error}
                    </div>
                `);
                $('#testResults').html(`
                    <div class="alert alert-danger">
                        <strong>HTTP Error:</strong> ${xhr.status} - ${error}<br>
                        <strong>Response:</strong> ${xhr.responseText}
                    </div>
                `);
            }
        });
    });
    </script>
</body>
</html>
