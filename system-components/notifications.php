<?php
/**
 * UI Components - Notifications
 */
$pageTitle = "Notifications";
require_once '../includes/initial.php';
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h3 class="fw-bold mb-3">Notifications & Alerts</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Notifications</a></li>
            </ul>
        </div>

        <!-- Bootstrap Alerts -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Bootstrap Alerts (Static)</h4>
            </div>
            <div class="card-body">
                <div class="alert alert-primary" role="alert">
                    <strong>Primary!</strong> This is a primary alert message.
                </div>
                <div class="alert alert-secondary" role="alert">
                    <strong>Secondary!</strong> This is a secondary alert message.
                </div>
                <div class="alert alert-success" role="alert">
                    <strong>Success!</strong> Record saved successfully.
                </div>
                <div class="alert alert-danger" role="alert">
                    <strong>Error!</strong> Something went wrong.
                </div>
                <div class="alert alert-warning" role="alert">
                    <strong>Warning!</strong> Please review your input.
                </div>
                <div class="alert alert-info" role="alert">
                    <strong>Info!</strong> Here's some helpful information.
                </div>
                
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;div class="alert alert-success" role="alert"&gt;
    &lt;strong&gt;Success!&lt;/strong&gt; Record saved successfully.
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Dismissible Alerts -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Dismissible Alerts</h4>
            </div>
            <div class="card-body">
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Success!</strong> This alert can be dismissed.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error!</strong> This alert can be dismissed.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;div class="alert alert-success alert-dismissible fade show" role="alert"&gt;
    &lt;strong&gt;Success!&lt;/strong&gt; Message here.
    &lt;button type="button" class="btn-close" data-bs-dismiss="alert"&gt;&lt;/button&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Alerts with Icons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Alerts with Icons</h4>
            </div>
            <div class="card-body">
                <div class="alert alert-success d-flex align-items-center" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <div>Record saved successfully!</div>
                </div>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div>An error occurred. Please try again.</div>
                </div>
                <div class="alert alert-warning d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <div>Warning! Please check your input.</div>
                </div>
                <div class="alert alert-info d-flex align-items-center" role="alert">
                    <i class="fas fa-info-circle me-2"></i>
                    <div>This is an informational message.</div>
                </div>
                
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;div class="alert alert-success d-flex align-items-center"&gt;
    &lt;i class="fas fa-check-circle me-2"&gt;&lt;/i&gt;
    &lt;div&gt;Record saved successfully!&lt;/div&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Bootstrap Notify -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Bootstrap Notify (Toast Notifications)</h4>
                <p class="text-muted mb-0">Dynamic notifications that appear and disappear</p>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-success btn-block w-100" onclick="showNotify('success')">Success Notify</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-danger btn-block w-100" onclick="showNotify('danger')">Error Notify</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-warning btn-block w-100" onclick="showNotify('warning')">Warning Notify</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-info btn-block w-100" onclick="showNotify('info')">Info Notify</button>
                    </div>
                </div>
                <hr>
                <h5>Position Variations</h5>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-primary btn-block w-100" onclick="showNotifyPosition('top', 'right')">Top Right</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-primary btn-block w-100" onclick="showNotifyPosition('top', 'left')">Top Left</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-primary btn-block w-100" onclick="showNotifyPosition('bottom', 'right')">Bottom Right</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-primary btn-block w-100" onclick="showNotifyPosition('bottom', 'left')">Bottom Left</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-primary btn-block w-100" onclick="showNotifyPosition('top', 'center')">Top Center</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-primary btn-block w-100" onclick="showNotifyPosition('bottom', 'center')">Bottom Center</button>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded mt-3"><code>// Basic Usage
$.notify({
    icon: 'fas fa-check',
    title: 'Success!',
    message: 'Record saved successfully.'
}, {
    type: 'success',      // success, danger, warning, info
    delay: 3000,          // auto close after 3 seconds
    timer: 1000,
    placement: {
        from: 'top',      // top, bottom
        align: 'right'    // left, center, right
    }
});

// Shorthand
$.notify("Record saved!", "success");
$.notify("Error occurred!", "danger");

// With icon
$.notify({
    icon: 'fas fa-bell',
    message: 'You have a new notification!'
}, {
    type: 'info',
    placement: { from: 'top', align: 'right' }
});

// Common Pattern for AJAX responses
function handleAjaxResponse(response) {
    if (response.success) {
        $.notify({
            icon: 'fas fa-check',
            message: response.message || 'Operation successful!'
        }, {
            type: 'success',
            delay: 3000,
            placement: { from: 'top', align: 'right' }
        });
    } else {
        $.notify({
            icon: 'fas fa-times',
            message: response.message || 'Operation failed!'
        }, {
            type: 'danger',
            delay: 5000,
            placement: { from: 'top', align: 'right' }
        });
    }
}</code></pre>
            </div>
        </div>

        <!-- Notify with Options -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Advanced Notify Options</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-success btn-block w-100" onclick="showNotifyWithIcon()">With Icon</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-info btn-block w-100" onclick="showNotifyWithTitle()">With Title</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-warning btn-block w-100" onclick="showNotifySticky()">Sticky (No Auto Close)</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-danger btn-block w-100" onclick="showNotifyWithUrl()">With URL</button>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded mt-3"><code>// With Icon and Title
$.notify({
    icon: 'fas fa-bell',
    title: 'Notification',
    message: 'You have new updates!'
}, {
    type: 'info',
    delay: 5000
});

// Sticky (no auto close)
$.notify({
    message: 'This notification stays until dismissed.'
}, {
    type: 'warning',
    delay: 0  // 0 = no auto close
});

// With URL
$.notify({
    icon: 'fas fa-link',
    message: 'Click to view details',
    url: '/admin/dashboard.php',
    target: '_blank'
}, {
    type: 'info'
});</code></pre>
            </div>
        </div>

        <!-- Common Notification Patterns -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Common Notification Patterns</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// 1. Reusable notification function
function notify(message, type = 'info', icon = null) {
    var icons = {
        'success': 'fas fa-check',
        'danger': 'fas fa-times',
        'warning': 'fas fa-exclamation-triangle',
        'info': 'fas fa-info-circle'
    };
    
    $.notify({
        icon: icon || icons[type],
        message: message
    }, {
        type: type,
        delay: 3000,
        placement: { from: 'top', align: 'right' }
    });
}

// Usage
notify('Record saved!', 'success');
notify('Something went wrong!', 'danger');

// 2. AJAX Success/Error Handler
$.ajax({
    url: 'api/save.php',
    type: 'POST',
    data: formData,
    success: function(response) {
        if (response.success) {
            notify(response.message, 'success');
            // Additional actions like reload table, close modal
        } else {
            notify(response.message || 'Operation failed', 'danger');
        }
    },
    error: function(xhr, status, error) {
        notify('Server error: ' + error, 'danger');
    }
});

// 3. Form validation notification
$('#myForm').validate({
    submitHandler: function(form) {
        // Form is valid, submit via AJAX
    },
    invalidHandler: function(event, validator) {
        var errors = validator.numberOfInvalids();
        notify('Please correct ' + errors + ' error(s) in the form.', 'warning');
    }
});

// 4. Session-based notifications (PHP + JS)
// PHP: $_SESSION['notify'] = ['type' => 'success', 'message' => 'Saved!'];
// On page load:
<?php if(isset($_SESSION['notify'])): ?>
$(document).ready(function() {
    notify('<?php echo $_SESSION['notify']['message']; ?>', '<?php echo $_SESSION['notify']['type']; ?>');
});
<?php unset($_SESSION['notify']); endif; ?></code></pre>
            </div>
        </div>

    </div>
</div>

<script>
// Basic Notify
function showNotify(type) {
    var icons = {
        'success': 'fas fa-check',
        'danger': 'fas fa-times',
        'warning': 'fas fa-exclamation-triangle',
        'info': 'fas fa-info-circle'
    };
    var messages = {
        'success': 'Operation completed successfully!',
        'danger': 'An error occurred!',
        'warning': 'Warning! Please review.',
        'info': 'Here is some information.'
    };
    
    $.notify({
        icon: icons[type],
        message: messages[type]
    }, {
        type: type,
        delay: 3000,
        placement: { from: 'top', align: 'right' }
    });
}

// Position Notify
function showNotifyPosition(from, align) {
    $.notify({
        message: 'Position: ' + from + ' ' + align
    }, {
        type: 'primary',
        delay: 3000,
        placement: { from: from, align: align }
    });
}

// With Icon
function showNotifyWithIcon() {
    $.notify({
        icon: 'fas fa-bell',
        message: 'You have a new notification!'
    }, {
        type: 'success',
        delay: 3000,
        placement: { from: 'top', align: 'right' }
    });
}

// With Title
function showNotifyWithTitle() {
    $.notify({
        icon: 'fas fa-info-circle',
        title: '<strong>Important Notice</strong>',
        message: 'Please check your pending tasks.'
    }, {
        type: 'info',
        delay: 4000,
        placement: { from: 'top', align: 'right' }
    });
}

// Sticky
function showNotifySticky() {
    $.notify({
        icon: 'fas fa-exclamation-triangle',
        message: 'This notification stays until you close it!'
    }, {
        type: 'warning',
        delay: 0, // 0 = no auto close
        placement: { from: 'top', align: 'right' }
    });
}

// With URL
function showNotifyWithUrl() {
    $.notify({
        icon: 'fas fa-external-link-alt',
        message: 'Click here to go to Dashboard'
    }, {
        type: 'info',
        delay: 5000,
        url: '../admin/dashboard.php',
        placement: { from: 'top', align: 'right' }
    });
}
</script>

