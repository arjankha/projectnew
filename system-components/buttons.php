<?php
/**
 * UI Components - Buttons & Badges
 */
$pageTitle = "Buttons & Badges";
require_once '../includes/initial.php';
?>

<div class="page-header">
            <h3 class="fw-bold mb-3">Buttons & Badges</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Buttons</a></li>
            </ul>
        </div>

        <!-- Button Colors -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Button Colors</h4>
            </div>
            <div class="card-body">
                <h5>Standard Buttons</h5>
                <div class="mb-4">
                    <button class="btn btn-primary">Primary</button>
                    <button class="btn btn-secondary">Secondary</button>
                    <button class="btn btn-success">Success</button>
                    <button class="btn btn-danger">Danger</button>
                    <button class="btn btn-warning">Warning</button>
                    <button class="btn btn-info">Info</button>
                    <button class="btn btn-light">Light</button>
                    <button class="btn btn-dark">Dark</button>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;button class="btn btn-primary"&gt;Primary&lt;/button&gt;
&lt;button class="btn btn-secondary"&gt;Secondary&lt;/button&gt;
&lt;button class="btn btn-success"&gt;Success&lt;/button&gt;
&lt;button class="btn btn-danger"&gt;Danger&lt;/button&gt;
&lt;button class="btn btn-warning"&gt;Warning&lt;/button&gt;
&lt;button class="btn btn-info"&gt;Info&lt;/button&gt;</code></pre>
            </div>
        </div>

        <!-- Outline Buttons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Outline Buttons</h4>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <button class="btn btn-outline-primary">Primary</button>
                    <button class="btn btn-outline-secondary">Secondary</button>
                    <button class="btn btn-outline-success">Success</button>
                    <button class="btn btn-outline-danger">Danger</button>
                    <button class="btn btn-outline-warning">Warning</button>
                    <button class="btn btn-outline-info">Info</button>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;button class="btn btn-outline-primary"&gt;Primary&lt;/button&gt;</code></pre>
            </div>
        </div>

        <!-- Round Buttons (KaiAdmin) -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Round Buttons (KaiAdmin)</h4>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <button class="btn btn-primary btn-round">Primary</button>
                    <button class="btn btn-secondary btn-round">Secondary</button>
                    <button class="btn btn-success btn-round">Success</button>
                    <button class="btn btn-danger btn-round">Danger</button>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;button class="btn btn-primary btn-round"&gt;Primary&lt;/button&gt;</code></pre>
            </div>
        </div>

        <!-- Border Buttons (KaiAdmin) -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Border Buttons (KaiAdmin)</h4>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <button class="btn btn-border btn-primary">Primary</button>
                    <button class="btn btn-border btn-secondary">Secondary</button>
                    <button class="btn btn-border btn-success">Success</button>
                    <button class="btn btn-border btn-danger">Danger</button>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;button class="btn btn-border btn-primary"&gt;Primary&lt;/button&gt;</code></pre>
            </div>
        </div>

        <!-- Button Sizes -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Button Sizes</h4>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <button class="btn btn-primary btn-lg">Large</button>
                    <button class="btn btn-primary">Default</button>
                    <button class="btn btn-primary btn-sm">Small</button>
                    <button class="btn btn-primary btn-xs">Extra Small</button>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;button class="btn btn-primary btn-lg"&gt;Large&lt;/button&gt;
&lt;button class="btn btn-primary"&gt;Default&lt;/button&gt;
&lt;button class="btn btn-primary btn-sm"&gt;Small&lt;/button&gt;
&lt;button class="btn btn-primary btn-xs"&gt;Extra Small&lt;/button&gt;</code></pre>
            </div>
        </div>

        <!-- Buttons with Icons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Buttons with Icons</h4>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <button class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add New</button>
                    <button class="btn btn-success"><i class="fas fa-save me-2"></i>Save</button>
                    <button class="btn btn-danger"><i class="fas fa-trash me-2"></i>Delete</button>
                    <button class="btn btn-info"><i class="fas fa-edit me-2"></i>Edit</button>
                    <button class="btn btn-warning"><i class="fas fa-exclamation-triangle me-2"></i>Warning</button>
                </div>
                <div class="mb-4">
                    <button class="btn btn-primary btn-round"><i class="fas fa-plus"></i></button>
                    <button class="btn btn-success btn-round"><i class="fas fa-check"></i></button>
                    <button class="btn btn-danger btn-round"><i class="fas fa-times"></i></button>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;button class="btn btn-primary"&gt;&lt;i class="fas fa-plus me-2"&gt;&lt;/i&gt;Add New&lt;/button&gt;
&lt;button class="btn btn-primary btn-round"&gt;&lt;i class="fas fa-plus"&gt;&lt;/i&gt;&lt;/button&gt;</code></pre>
            </div>
        </div>

        <!-- Link Buttons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Link Buttons (btn-link)</h4>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <button class="btn btn-link">Link Button</button>
                    <button class="btn btn-link btn-primary">Primary Link</button>
                    <button class="btn btn-link btn-danger">Danger Link</button>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;button class="btn btn-link"&gt;Link Button&lt;/button&gt;
&lt;button class="btn btn-link btn-primary"&gt;Primary Link&lt;/button&gt;</code></pre>
            </div>
        </div>

        <!-- Button Groups -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Button Groups</h4>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-primary">Left</button>
                        <button type="button" class="btn btn-primary">Middle</button>
                        <button type="button" class="btn btn-primary">Right</button>
                    </div>
                </div>
                <div class="mb-4">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-primary active">Active</button>
                        <button type="button" class="btn btn-outline-primary">Link</button>
                        <button type="button" class="btn btn-outline-primary">Link</button>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;div class="btn-group" role="group"&gt;
    &lt;button type="button" class="btn btn-primary"&gt;Left&lt;/button&gt;
    &lt;button type="button" class="btn btn-primary"&gt;Middle&lt;/button&gt;
    &lt;button type="button" class="btn btn-primary"&gt;Right&lt;/button&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Dropdown Buttons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Dropdown Buttons</h4>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <div class="dropdown d-inline-block">
                        <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            Dropdown
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#">Action</a></li>
                            <li><a class="dropdown-item" href="#">Another action</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="#">Separated link</a></li>
                        </ul>
                    </div>
                    
                    <div class="btn-group">
                        <button type="button" class="btn btn-success">Split Button</button>
                        <button type="button" class="btn btn-success dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown">
                            <span class="visually-hidden">Toggle Dropdown</span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#">Action</a></li>
                            <li><a class="dropdown-item" href="#">Another action</a></li>
                        </ul>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;div class="dropdown"&gt;
    &lt;button class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown"&gt;
        Dropdown
    &lt;/button&gt;
    &lt;ul class="dropdown-menu"&gt;
        &lt;li&gt;&lt;a class="dropdown-item" href="#"&gt;Action&lt;/a&gt;&lt;/li&gt;
    &lt;/ul&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Badges -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Badges</h4>
            </div>
            <div class="card-body">
                <h5>Standard Badges</h5>
                <div class="mb-4">
                    <span class="badge bg-primary">Primary</span>
                    <span class="badge bg-secondary">Secondary</span>
                    <span class="badge bg-success">Success</span>
                    <span class="badge bg-danger">Danger</span>
                    <span class="badge bg-warning text-dark">Warning</span>
                    <span class="badge bg-info">Info</span>
                    <span class="badge bg-light text-dark">Light</span>
                    <span class="badge bg-dark">Dark</span>
                </div>
                
                <h5>Pill Badges</h5>
                <div class="mb-4">
                    <span class="badge rounded-pill bg-primary">Primary</span>
                    <span class="badge rounded-pill bg-secondary">Secondary</span>
                    <span class="badge rounded-pill bg-success">Success</span>
                    <span class="badge rounded-pill bg-danger">Danger</span>
                </div>
                
                <h5>Badges with Numbers</h5>
                <div class="mb-4">
                    <button type="button" class="btn btn-primary">
                        Notifications <span class="badge bg-light text-dark">4</span>
                    </button>
                    <button type="button" class="btn btn-success">
                        Messages <span class="badge bg-danger">99+</span>
                    </button>
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;span class="badge bg-primary"&gt;Primary&lt;/span&gt;
&lt;span class="badge rounded-pill bg-success"&gt;Pill&lt;/span&gt;
&lt;button class="btn btn-primary"&gt;
    Notifications &lt;span class="badge bg-light text-dark"&gt;4&lt;/span&gt;
&lt;/button&gt;</code></pre>
            </div>
        </div>

        <!-- Status Badges (Common Pattern) -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Status Badges (Common Patterns)</h4>
            </div>
            <div class="card-body">
                <p>Common status patterns used throughout the system:</p>
                <div class="mb-4">
                    <span class="badge bg-success">Active</span>
                    <span class="badge bg-danger">Inactive</span>
                    <span class="badge bg-warning text-dark">Pending</span>
                    <span class="badge bg-info">Processing</span>
                    <span class="badge bg-secondary">Draft</span>
                    <span class="badge bg-primary">Approved</span>
                    <span class="badge bg-dark">Archived</span>
                </div>
                
                <div class="mb-4">
                    <span class="badge bg-success"><i class="fas fa-check me-1"></i>Paid</span>
                    <span class="badge bg-danger"><i class="fas fa-times me-1"></i>Unpaid</span>
                    <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Partial</span>
                </div>
            </div>
        </div>

        <!-- Loading Buttons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Loading Buttons</h4>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <button class="btn btn-primary" type="button" disabled>
                        <span class="spinner-border spinner-border-sm me-2" role="status"></span>
                        Loading...
                    </button>
                    <button class="btn btn-success" type="button" disabled>
                        <span class="spinner-grow spinner-grow-sm me-2" role="status"></span>
                        Saving...
                    </button>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;button class="btn btn-primary" disabled&gt;
    &lt;span class="spinner-border spinner-border-sm me-2"&gt;&lt;/span&gt;
    Loading...
&lt;/button&gt;</code></pre>
            </div>
        </div>

