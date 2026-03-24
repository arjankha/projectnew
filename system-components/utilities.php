<?php
/**
 * UI Components - Utilities (Dropzone, Summernote, Sortable, etc.)
 */
$pageTitle = "Utilities";
require_once '../includes/initial.php';
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h3 class="fw-bold mb-3">Utilities</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Utilities</a></li>
            </ul>
        </div>

        <!-- Dropzone File Upload -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Dropzone - File Upload</h4>
            </div>
            <div class="card-body">
                <form action="../api/upload-image.php" class="dropzone" id="myDropzone">
                    <div class="dz-message">
                        <h3>Drop files here or click to upload</h3>
                        <span class="note">(Files will be uploaded automatically)</span>
                    </div>
                </form>
                
                <pre class="bg-light p-3 rounded mt-4"><code>// HTML
&lt;form action="upload.php" class="dropzone" id="myDropzone"&gt;&lt;/form&gt;

// JavaScript
Dropzone.options.myDropzone = {
    maxFilesize: 2, // MB
    maxFiles: 5,
    acceptedFiles: 'image/*,.pdf,.doc,.docx',
    addRemoveLinks: true,
    dictRemoveFile: 'Remove',
    init: function() {
        this.on('success', function(file, response) {
            console.log('File uploaded:', response);
        });
        this.on('error', function(file, errorMessage) {
            console.log('Upload error:', errorMessage);
        });
    }
};</code></pre>
            </div>
        </div>

        <!-- Simple File Upload -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Simple File Upload (No Dropzone)</h4>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Default File Input</label>
                    <input type="file" class="form-control" id="fileInput">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Multiple Files</label>
                    <input type="file" class="form-control" multiple>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Accept specific types</label>
                    <input type="file" class="form-control" accept="image/*,.pdf">
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;input type="file" class="form-control"&gt;
&lt;input type="file" class="form-control" multiple&gt;
&lt;input type="file" class="form-control" accept="image/*,.pdf"&gt;

// AJAX file upload
var formData = new FormData();
formData.append('file', $('#fileInput')[0].files[0]);

$.ajax({
    url: 'upload.php',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    success: function(response) {
        console.log('Uploaded:', response);
    }
});</code></pre>
            </div>
        </div>

        <!-- Summernote WYSIWYG -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Summernote - WYSIWYG Editor</h4>
            </div>
            <div class="card-body">
                <textarea id="summernote" class="form-control">
                    <h2>Hello World!</h2>
                    <p>This is a <strong>rich text editor</strong> with Summernote.</p>
                    <ul>
                        <li>Easy to use</li>
                        <li>Bootstrap compatible</li>
                        <li>Full featured</li>
                    </ul>
                </textarea>
                
                <pre class="bg-light p-3 rounded mt-4"><code>// Initialize Summernote
$('#summernote').summernote({
    height: 200,
    toolbar: [
        ['style', ['style']],
        ['font', ['bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['table', ['table']],
        ['insert', ['link', 'picture']],
        ['view', ['fullscreen', 'codeview']]
    ],
    placeholder: 'Enter content here...'
});

// Get content
var content = $('#summernote').summernote('code');

// Set content
$('#summernote').summernote('code', '&lt;p&gt;New content&lt;/p&gt;');

// Disable editor
$('#summernote').summernote('disable');

// Enable editor
$('#summernote').summernote('enable');</code></pre>
            </div>
        </div>

        <!-- Sortable List -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Sortable - Drag and Drop</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Sortable List</h5>
                        <ul id="sortable-list" class="list-group">
                            <li class="list-group-item d-flex align-items-center" data-id="1">
                                <i class="fas fa-grip-vertical me-3 text-muted"></i>
                                Item 1 - Drag me
                            </li>
                            <li class="list-group-item d-flex align-items-center" data-id="2">
                                <i class="fas fa-grip-vertical me-3 text-muted"></i>
                                Item 2 - Drag me
                            </li>
                            <li class="list-group-item d-flex align-items-center" data-id="3">
                                <i class="fas fa-grip-vertical me-3 text-muted"></i>
                                Item 3 - Drag me
                            </li>
                            <li class="list-group-item d-flex align-items-center" data-id="4">
                                <i class="fas fa-grip-vertical me-3 text-muted"></i>
                                Item 4 - Drag me
                            </li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h5>Sortable Cards</h5>
                        <div id="sortable-cards">
                            <div class="card mb-2" data-id="a">
                                <div class="card-body py-2">
                                    <i class="fas fa-grip-vertical me-2 text-muted"></i>
                                    Card A
                                </div>
                            </div>
                            <div class="card mb-2" data-id="b">
                                <div class="card-body py-2">
                                    <i class="fas fa-grip-vertical me-2 text-muted"></i>
                                    Card B
                                </div>
                            </div>
                            <div class="card mb-2" data-id="c">
                                <div class="card-body py-2">
                                    <i class="fas fa-grip-vertical me-2 text-muted"></i>
                                    Card C
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded mt-4"><code>// Initialize Sortable.js
var sortable = new Sortable(document.getElementById('sortable-list'), {
    animation: 150,
    handle: '.fa-grip-vertical', // Drag handle
    ghostClass: 'bg-light',
    onEnd: function(evt) {
        // Get new order
        var order = [];
        $('#sortable-list li').each(function() {
            order.push($(this).data('id'));
        });
        
        // Save order via AJAX
        $.post('save-order.php', { order: order }, function(response) {
            console.log('Order saved');
        });
    }
});</code></pre>
            </div>
        </div>

        <!-- Clipboard.js -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Copy to Clipboard</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" id="copyInput" value="Text to copy">
                            <button class="btn btn-primary" onclick="copyToClipboard('#copyInput')">
                                <i class="fas fa-copy"></i> Copy
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <button class="btn btn-success" onclick="copyText('Hello World!')">
                            <i class="fas fa-copy"></i> Copy "Hello World!"
                        </button>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded mt-4"><code>// Copy input value to clipboard
function copyToClipboard(selector) {
    var text = $(selector).val();
    navigator.clipboard.writeText(text).then(function() {
        // Show success notification
        $.notify({ message: 'Copied to clipboard!' }, { type: 'success' });
    });
}

// Copy specific text
function copyText(text) {
    navigator.clipboard.writeText(text).then(function() {
        $.notify({ message: 'Copied: ' + text }, { type: 'success' });
    });
}</code></pre>
            </div>
        </div>

        <!-- Magnific Popup -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Magnific Popup - Image Lightbox</h4>
            </div>
            <div class="card-body">
                <div class="row g-3" id="image-gallery">
                    <div class="col-auto">
                        <a href="https://via.placeholder.com/800x600" class="popup-gallery" title="Image 1">
                            <img src="https://via.placeholder.com/150x100" class="rounded">
                        </a>
                    </div>
                    <div class="col-auto">
                        <a href="https://via.placeholder.com/800x600/28a745" class="popup-gallery" title="Image 2">
                            <img src="https://via.placeholder.com/150x100/28a745" class="rounded">
                        </a>
                    </div>
                    <div class="col-auto">
                        <a href="https://via.placeholder.com/800x600/17a2b8" class="popup-gallery" title="Image 3">
                            <img src="https://via.placeholder.com/150x100/17a2b8" class="rounded">
                        </a>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded mt-4"><code>// Image gallery
$('.popup-gallery').magnificPopup({
    type: 'image',
    gallery: {
        enabled: true
    }
});

// Single image
$('.popup-image').magnificPopup({
    type: 'image'
});

// Iframe (YouTube, etc.)
$('.popup-youtube').magnificPopup({
    type: 'iframe'
});</code></pre>
            </div>
        </div>

        <!-- QR Code Scanner -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">QR Code Scanner (html5-qrcode)</h4>
            </div>
            <div class="card-body">
                <button class="btn btn-primary" onclick="startScanner()">
                    <i class="fas fa-qrcode"></i> Start QR Scanner
                </button>
                <div id="qr-reader" style="width: 300px; display: none;" class="mt-3"></div>
                <div id="qr-result" class="alert alert-info mt-3" style="display: none;"></div>
                
                <pre class="bg-light p-3 rounded mt-4"><code>// Initialize QR Scanner
var html5QrCode = new Html5Qrcode("qr-reader");

function startScanner() {
    $('#qr-reader').show();
    html5QrCode.start(
        { facingMode: "environment" }, // Back camera
        {
            fps: 10,
            qrbox: { width: 250, height: 250 }
        },
        (decodedText, decodedResult) => {
            // Success callback
            console.log('QR Code:', decodedText);
            html5QrCode.stop();
        },
        (errorMessage) => {
            // Error callback
        }
    );
}

// Stop scanner
html5QrCode.stop();</code></pre>
            </div>
        </div>

        <!-- Date/Time Formatting -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Date/Time Formatting</h4>
            </div>
            <div class="card-body">
                <p><strong>Current Date:</strong> <span id="current-date"></span></p>
                <p><strong>Formatted:</strong> <span id="formatted-date"></span></p>
                
                <pre class="bg-light p-3 rounded mt-4"><code>// Using JavaScript Date
var date = new Date();

// Format: YYYY-MM-DD
var isoDate = date.toISOString().split('T')[0];

// Format: DD/MM/YYYY
var formatted = date.toLocaleDateString('en-GB');

// Format: Month DD, YYYY
var longFormat = date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
});

// PHP date formatting in JavaScript (for existing dates)
function formatDate(dateString, format) {
    var date = new Date(dateString);
    // Return formatted string
}

// Nepali Date (BS) - use nepali-date-converter
// See: https://github.com/AshishYadav/nepali-date-converter</code></pre>
            </div>
        </div>

        <!-- Number Formatting -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Number Formatting</h4>
            </div>
            <div class="card-body">
                <p><strong>Currency:</strong> <span id="currency-demo">Rs. 1,234,567.89</span></p>
                <p><strong>Percent:</strong> <span id="percent-demo">45.67%</span></p>
                
                <pre class="bg-light p-3 rounded mt-4"><code>// Format as currency
function formatCurrency(amount) {
    return 'Rs. ' + parseFloat(amount).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// Format as Nepali number
function formatNepaliNumber(num) {
    return num.toLocaleString('en-IN');
}

// Format as percentage
function formatPercent(value) {
    return value.toFixed(2) + '%';
}

// Round to decimal places
function roundTo(num, decimals) {
    return Math.round(num * Math.pow(10, decimals)) / Math.pow(10, decimals);
}</code></pre>
            </div>
        </div>

        <!-- List.js -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">List.js - Search & Sort</h4>
            </div>
            <div class="card-body">
                <div id="listjs-demo">
                    <input class="search form-control mb-3" placeholder="Search...">
                    <ul class="list list-group">
                        <li class="list-group-item"><span class="name">John Doe</span></li>
                        <li class="list-group-item"><span class="name">Jane Smith</span></li>
                        <li class="list-group-item"><span class="name">Bob Wilson</span></li>
                        <li class="list-group-item"><span class="name">Alice Brown</span></li>
                    </ul>
                </div>
                
                <pre class="bg-light p-3 rounded mt-4"><code>// Initialize List.js
var options = {
    valueNames: ['name', 'email', 'department'],
    searchClass: 'search',
    listClass: 'list'
};

var userList = new List('listjs-demo', options);

// Add item
userList.add({ name: 'New User', email: 'user@test.com' });

// Sort
userList.sort('name', { order: 'asc' });

// Filter
userList.filter(function(item) {
    return item.values().name.startsWith('J');
});</code></pre>
            </div>
        </div>

    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize Dropzone
    if (typeof Dropzone !== 'undefined') {
        Dropzone.autoDiscover = false;
        if ($('#myDropzone').length) {
            new Dropzone('#myDropzone', {
                maxFilesize: 2,
                maxFiles: 5,
                acceptedFiles: 'image/*,.pdf',
                addRemoveLinks: true
            });
        }
    }
    
    // Initialize Summernote
    if (typeof $.fn.summernote !== 'undefined') {
        $('#summernote').summernote({
            height: 200,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link', 'picture']],
                ['view', ['fullscreen', 'codeview']]
            ]
        });
    }
    
    // Initialize Sortable
    if (typeof Sortable !== 'undefined') {
        new Sortable(document.getElementById('sortable-list'), {
            animation: 150,
            ghostClass: 'bg-light'
        });
        new Sortable(document.getElementById('sortable-cards'), {
            animation: 150,
            ghostClass: 'bg-light'
        });
    }
    
    // Initialize Magnific Popup
    if (typeof $.fn.magnificPopup !== 'undefined') {
        $('.popup-gallery').magnificPopup({
            type: 'image',
            gallery: { enabled: true }
        });
    }
    
    // Initialize List.js
    if (typeof List !== 'undefined') {
        new List('listjs-demo', {
            valueNames: ['name'],
            searchClass: 'search',
            listClass: 'list'
        });
    }
    
    // Date demo
    var now = new Date();
    $('#current-date').text(now.toISOString());
    $('#formatted-date').text(now.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    }));
});

function copyToClipboard(selector) {
    var text = $(selector).val();
    navigator.clipboard.writeText(text).then(function() {
        if (typeof $.notify !== 'undefined') {
            $.notify({ message: 'Copied to clipboard!' }, { type: 'success' });
        } else {
            alert('Copied!');
        }
    });
}

function copyText(text) {
    navigator.clipboard.writeText(text).then(function() {
        if (typeof $.notify !== 'undefined') {
            $.notify({ message: 'Copied: ' + text }, { type: 'success' });
        } else {
            alert('Copied!');
        }
    });
}

function startScanner() {
    $('#qr-reader').show();
    $('#qr-result').show().text('QR Scanner would start here (requires camera permission and HTTPS)');
}
</script>

