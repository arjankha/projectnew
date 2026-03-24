<?php
/**
 * UI Components - Progress & Loaders
 */
$pageTitle = "Progress & Loaders";
require_once '../includes/initial.php';
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h3 class="fw-bold mb-3">Progress & Loaders</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Progress</a></li>
            </ul>
        </div>

        <!-- Progress Bars -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Progress Bars</h4>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="mb-1">Primary (25%)</label>
                    <div class="progress">
                        <div class="progress-bar" role="progressbar" style="width: 25%">25%</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="mb-1">Success (50%)</label>
                    <div class="progress">
                        <div class="progress-bar bg-success" style="width: 50%">50%</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="mb-1">Warning (75%)</label>
                    <div class="progress">
                        <div class="progress-bar bg-warning" style="width: 75%">75%</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="mb-1">Danger (100%)</label>
                    <div class="progress">
                        <div class="progress-bar bg-danger" style="width: 100%">100%</div>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;div class="progress"&gt;
    &lt;div class="progress-bar" style="width: 25%"&gt;25%&lt;/div&gt;
&lt;/div&gt;

&lt;!-- Color variations --&gt;
progress-bar bg-success
progress-bar bg-warning
progress-bar bg-danger
progress-bar bg-info</code></pre>
            </div>
        </div>

        <!-- Progress Bar Styles -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Progress Bar Styles</h4>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="mb-1">Striped</label>
                    <div class="progress">
                        <div class="progress-bar progress-bar-striped" style="width: 50%">50%</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="mb-1">Animated Striped</label>
                    <div class="progress">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 75%">75%</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="mb-1">Thin Progress</label>
                    <div class="progress" style="height: 5px;">
                        <div class="progress-bar bg-info" style="width: 60%"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="mb-1">Multiple Bars (Stacked)</label>
                    <div class="progress">
                        <div class="progress-bar" style="width: 25%">25%</div>
                        <div class="progress-bar bg-success" style="width: 30%">30%</div>
                        <div class="progress-bar bg-warning" style="width: 20%">20%</div>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;!-- Striped --&gt;
&lt;div class="progress-bar progress-bar-striped"&gt;&lt;/div&gt;

&lt;!-- Animated --&gt;
&lt;div class="progress-bar progress-bar-striped progress-bar-animated"&gt;&lt;/div&gt;

&lt;!-- Custom height --&gt;
&lt;div class="progress" style="height: 5px;"&gt;&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Spinners -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Spinners</h4>
            </div>
            <div class="card-body">
                <h5>Border Spinners</h5>
                <div class="mb-4">
                    <div class="spinner-border text-primary me-2" role="status"></div>
                    <div class="spinner-border text-secondary me-2" role="status"></div>
                    <div class="spinner-border text-success me-2" role="status"></div>
                    <div class="spinner-border text-danger me-2" role="status"></div>
                    <div class="spinner-border text-warning me-2" role="status"></div>
                    <div class="spinner-border text-info me-2" role="status"></div>
                </div>
                
                <h5>Growing Spinners</h5>
                <div class="mb-4">
                    <div class="spinner-grow text-primary me-2" role="status"></div>
                    <div class="spinner-grow text-secondary me-2" role="status"></div>
                    <div class="spinner-grow text-success me-2" role="status"></div>
                    <div class="spinner-grow text-danger me-2" role="status"></div>
                    <div class="spinner-grow text-warning me-2" role="status"></div>
                    <div class="spinner-grow text-info me-2" role="status"></div>
                </div>
                
                <h5>Spinner Sizes</h5>
                <div class="mb-4">
                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                    <div class="spinner-border text-primary me-2" role="status"></div>
                    <div class="spinner-border text-primary me-2" style="width: 3rem; height: 3rem;" role="status"></div>
                </div>
                
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;div class="spinner-border text-primary" role="status"&gt;&lt;/div&gt;
&lt;div class="spinner-grow text-success" role="status"&gt;&lt;/div&gt;

&lt;!-- Sizes --&gt;
&lt;div class="spinner-border spinner-border-sm"&gt;&lt;/div&gt;
&lt;div class="spinner-border" style="width: 3rem; height: 3rem;"&gt;&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Loading States -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Loading States</h4>
            </div>
            <div class="card-body">
                <h5>Button Loading States</h5>
                <div class="mb-4">
                    <button class="btn btn-primary" type="button" disabled>
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        Loading...
                    </button>
                    <button class="btn btn-success" type="button" disabled>
                        <span class="spinner-grow spinner-grow-sm me-2"></span>
                        Saving...
                    </button>
                    <button class="btn btn-info" type="button" disabled>
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        Processing...
                    </button>
                </div>
                
                <h5>Card Loading State</h5>
                <div class="card mb-4" style="min-height: 150px;">
                    <div class="card-body d-flex justify-content-center align-items-center">
                        <div class="text-center">
                            <div class="spinner-border text-primary mb-2" role="status"></div>
                            <p class="mb-0">Loading data...</p>
                        </div>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;!-- Button with spinner --&gt;
&lt;button class="btn btn-primary" disabled&gt;
    &lt;span class="spinner-border spinner-border-sm me-2"&gt;&lt;/span&gt;
    Loading...
&lt;/button&gt;

&lt;!-- Centered loading in container --&gt;
&lt;div class="d-flex justify-content-center align-items-center" style="min-height: 200px;"&gt;
    &lt;div class="spinner-border"&gt;&lt;/div&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Loading Overlay -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Loading Overlay Pattern</h4>
            </div>
            <div class="card-body">
                <button class="btn btn-primary" onclick="showLoadingOverlay()">Show Loading Overlay</button>
                <button class="btn btn-secondary" onclick="showTableLoading()">Show Table Loading</button>
                
                <div id="demo-container" class="position-relative mt-4 p-4 border rounded" style="min-height: 200px;">
                    <p>This is the content area. Click the button to see loading overlay.</p>
                    <table class="table table-bordered">
                        <thead><tr><th>Name</th><th>Status</th></tr></thead>
                        <tbody>
                            <tr><td>Item 1</td><td>Active</td></tr>
                            <tr><td>Item 2</td><td>Pending</td></tr>
                        </tbody>
                    </table>
                </div>
                
                <pre class="bg-light p-3 rounded mt-3"><code>// Show loading overlay on a container
function showLoading(container) {
    var overlay = $('&lt;div class="loading-overlay"&gt;' +
        '&lt;div class="spinner-border text-primary"&gt;&lt;/div&gt;' +
        '&lt;/div&gt;');
    $(container).css('position', 'relative').append(overlay);
}

// Hide loading overlay
function hideLoading(container) {
    $(container).find('.loading-overlay').remove();
}

// CSS for overlay
.loading-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.8);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

// Usage with AJAX
$('#loadBtn').click(function() {
    showLoading('#myContainer');
    $.ajax({
        url: 'api/data.php',
        success: function(data) {
            // Process data
        },
        complete: function() {
            hideLoading('#myContainer');
        }
    });
});</code></pre>
            </div>
        </div>

        <!-- Page Loading -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Full Page Loading</h4>
            </div>
            <div class="card-body">
                <button class="btn btn-primary" onclick="showFullPageLoading()">Show Full Page Loading (3s)</button>
                
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;!-- Full page loading overlay --&gt;
&lt;div id="page-loading" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; 
     background: rgba(255,255,255,0.9); z-index: 9999; display: flex; 
     justify-content: center; align-items: center;"&gt;
    &lt;div class="text-center"&gt;
        &lt;div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;"&gt;&lt;/div&gt;
        &lt;p&gt;Loading, please wait...&lt;/p&gt;
    &lt;/div&gt;
&lt;/div&gt;

// Show/hide functions
function showPageLoading() {
    $('#page-loading').show();
}

function hidePageLoading() {
    $('#page-loading').fadeOut();
}</code></pre>
            </div>
        </div>

        <!-- Skeleton Loading -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Skeleton Loading (Placeholder)</h4>
            </div>
            <div class="card-body">
                <p>Use Bootstrap's placeholder classes for skeleton loading:</p>
                
                <div class="card mb-3" style="max-width: 400px;">
                    <div class="card-body">
                        <h5 class="card-title placeholder-glow">
                            <span class="placeholder col-6"></span>
                        </h5>
                        <p class="card-text placeholder-glow">
                            <span class="placeholder col-7"></span>
                            <span class="placeholder col-4"></span>
                            <span class="placeholder col-4"></span>
                            <span class="placeholder col-6"></span>
                            <span class="placeholder col-8"></span>
                        </p>
                        <a class="btn btn-primary disabled placeholder col-4" aria-disabled="true"></a>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;p class="placeholder-glow"&gt;
    &lt;span class="placeholder col-6"&gt;&lt;/span&gt;
&lt;/p&gt;

&lt;!-- Animated wave effect --&gt;
&lt;p class="placeholder-wave"&gt;
    &lt;span class="placeholder col-6"&gt;&lt;/span&gt;
&lt;/p&gt;

&lt;!-- Colored placeholders --&gt;
&lt;span class="placeholder bg-primary"&gt;&lt;/span&gt;
&lt;span class="placeholder bg-success"&gt;&lt;/span&gt;</code></pre>
            </div>
        </div>

    </div>
</div>

<style>
.loading-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.8);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}
</style>

<script>
function showLoadingOverlay() {
    var container = $('#demo-container');
    var overlay = $('<div class="loading-overlay"><div class="spinner-border text-primary"></div></div>');
    container.append(overlay);
    
    setTimeout(function() {
        overlay.fadeOut(function() { $(this).remove(); });
    }, 2000);
}

function showTableLoading() {
    var container = $('#demo-container');
    var overlay = $('<div class="loading-overlay"><div class="text-center"><div class="spinner-border text-primary mb-2"></div><p>Loading data...</p></div></div>');
    container.append(overlay);
    
    setTimeout(function() {
        overlay.fadeOut(function() { $(this).remove(); });
    }, 2000);
}

function showFullPageLoading() {
    var overlay = $('<div id="fullpage-loading" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255,255,255,0.9); z-index: 9999; display: flex; justify-content: center; align-items: center;">' +
        '<div class="text-center">' +
        '<div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;"></div>' +
        '<p>Loading, please wait...</p>' +
        '</div></div>');
    $('body').append(overlay);
    
    setTimeout(function() {
        overlay.fadeOut(function() { $(this).remove(); });
    }, 3000);
}
</script>

