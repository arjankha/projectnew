<?php
/**
 * UI Components - Cards & Panels
 */
$pageTitle = "Cards & Panels";
require_once '../includes/initial.php';
?>

<div class="page-header">
            <h3 class="fw-bold mb-3">Cards & Panels</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Cards</a></li>
            </ul>
        </div>

        <!-- Basic Card -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Basic Card</h4>
                    </div>
                    <div class="card-body">
                        <p>This is a basic card with header and body. Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Card with Footer</h4>
                    </div>
                    <div class="card-body">
                        <p>This card has a footer section for actions.</p>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-primary btn-sm">Save</button>
                        <button class="btn btn-secondary btn-sm">Cancel</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <pre class="bg-light p-3 rounded mb-0"><code>&lt;div class="card"&gt;
    &lt;div class="card-header"&gt;
        &lt;h4 class="card-title"&gt;Card Title&lt;/h4&gt;
    &lt;/div&gt;
    &lt;div class="card-body"&gt;
        Content here...
    &lt;/div&gt;
    &lt;div class="card-footer"&gt;
        Footer content...
    &lt;/div&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Card with Actions -->
        <div class="card">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">Card with Action Buttons</div>
                    <div class="card-tools">
                        <button class="btn btn-info btn-sm"><i class="fas fa-plus"></i> Add</button>
                        <button class="btn btn-success btn-sm"><i class="fas fa-sync"></i></button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <p>Use <code>card-head-row</code> and <code>card-tools</code> for action buttons in header.</p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <pre class="bg-light p-3 rounded mb-0"><code>&lt;div class="card-header"&gt;
    &lt;div class="card-head-row"&gt;
        &lt;div class="card-title"&gt;Title&lt;/div&gt;
        &lt;div class="card-tools"&gt;
            &lt;button class="btn btn-info btn-sm"&gt;Add&lt;/button&gt;
        &lt;/div&gt;
    &lt;/div&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Collapsible Card -->
        <div class="card">
            <div class="card-header">
                <div class="card-head-row card-tools-still-right">
                    <h4 class="card-title">Collapsible Card</h4>
                    <div class="card-tools">
                        <button class="btn btn-icon btn-link btn-sm" data-bs-toggle="collapse" data-bs-target="#collapseCard1">
                            <i class="fas fa-angle-down"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="collapse show" id="collapseCard1">
                <div class="card-body">
                    <p>This content can be collapsed. Click the arrow to toggle.</p>
                </div>
            </div>
        </div>

        <!-- Stat Cards -->
        <h4 class="mt-4 mb-3">Stat/Info Cards</h4>
        <div class="row">
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-primary bubble-shadow-small">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Patients</p>
                                    <h4 class="card-title">1,294</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-success bubble-shadow-small">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Appointments</p>
                                    <h4 class="card-title">350</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-bed"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Admissions</p>
                                    <h4 class="card-title">78</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-danger bubble-shadow-small">
                                    <i class="fas fa-ambulance"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Emergency</p>
                                    <h4 class="card-title">12</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <pre class="bg-light p-3 rounded mb-0"><code>&lt;div class="card card-stats card-round"&gt;
    &lt;div class="card-body"&gt;
        &lt;div class="row align-items-center"&gt;
            &lt;div class="col-icon"&gt;
                &lt;div class="icon-big text-center icon-primary bubble-shadow-small"&gt;
                    &lt;i class="fas fa-users"&gt;&lt;/i&gt;
                &lt;/div&gt;
            &lt;/div&gt;
            &lt;div class="col col-stats ms-3 ms-sm-0"&gt;
                &lt;div class="numbers"&gt;
                    &lt;p class="card-category"&gt;Patients&lt;/p&gt;
                    &lt;h4 class="card-title"&gt;1,294&lt;/h4&gt;
                &lt;/div&gt;
            &lt;/div&gt;
        &lt;/div&gt;
    &lt;/div&gt;
&lt;/div&gt;

// Icon color classes: icon-primary, icon-success, icon-warning, icon-danger, icon-info</code></pre>
            </div>
        </div>

        <!-- Simple Stat Cards -->
        <h4 class="mt-4 mb-3">Simple Stat Cards</h4>
        <div class="row">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h3 class="mb-0">1,294</h3>
                        <p class="mb-0">Total Patients</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h3 class="mb-0">350</h3>
                        <p class="mb-0">Appointments</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning">
                    <div class="card-body">
                        <h3 class="mb-0">78</h3>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <h3 class="mb-0">12</h3>
                        <p class="mb-0">Critical</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Variations -->
        <h4 class="mt-4 mb-3">Card Style Variations</h4>
        <div class="row">
            <div class="col-md-4">
                <div class="card card-round">
                    <div class="card-body">
                        <h5>Rounded Card</h5>
                        <p>Use <code>card-round</code> class.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-primary">
                    <div class="card-body">
                        <h5>Border Card</h5>
                        <p>Use <code>border-primary</code> class.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-lg">
                    <div class="card-body">
                        <h5>Shadow Card</h5>
                        <p>Use <code>shadow-lg</code> class.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accordion -->
        <h4 class="mt-4 mb-3">Accordion (Collapsible Panels)</h4>
        <div class="accordion" id="accordionExample">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne">
                        Accordion Item #1
                    </button>
                </h2>
                <div id="collapseOne" class="accordion-collapse collapse show" data-bs-parent="#accordionExample">
                    <div class="accordion-body">
                        <strong>This is the first item's accordion body.</strong> Lorem ipsum dolor sit amet.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo">
                        Accordion Item #2
                    </button>
                </h2>
                <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#accordionExample">
                    <div class="accordion-body">
                        <strong>This is the second item's accordion body.</strong> Lorem ipsum dolor sit amet.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree">
                        Accordion Item #3
                    </button>
                </h2>
                <div id="collapseThree" class="accordion-collapse collapse" data-bs-parent="#accordionExample">
                    <div class="accordion-body">
                        <strong>This is the third item's accordion body.</strong> Lorem ipsum dolor sit amet.
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body">
                <pre class="bg-light p-3 rounded mb-0"><code>&lt;div class="accordion" id="accordionExample"&gt;
    &lt;div class="accordion-item"&gt;
        &lt;h2 class="accordion-header"&gt;
            &lt;button class="accordion-button" data-bs-toggle="collapse" data-bs-target="#collapseOne"&gt;
                Item #1
            &lt;/button&gt;
        &lt;/h2&gt;
        &lt;div id="collapseOne" class="accordion-collapse collapse show" data-bs-parent="#accordionExample"&gt;
            &lt;div class="accordion-body"&gt;
                Content...
            &lt;/div&gt;
        &lt;/div&gt;
    &lt;/div&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Tabs -->
        <h4 class="mt-4 mb-3">Tabs</h4>
        <div class="card">
            <div class="card-body">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#tab1">Tab 1</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tab2">Tab 2</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tab3">Tab 3</a>
                    </li>
                </ul>
                <div class="tab-content mt-3">
                    <div class="tab-pane fade show active" id="tab1">
                        <p>Content for Tab 1. Lorem ipsum dolor sit amet.</p>
                    </div>
                    <div class="tab-pane fade" id="tab2">
                        <p>Content for Tab 2. Lorem ipsum dolor sit amet.</p>
                    </div>
                    <div class="tab-pane fade" id="tab3">
                        <p>Content for Tab 3. Lorem ipsum dolor sit amet.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pills -->
        <h4 class="mt-4 mb-3">Pills Navigation</h4>
        <div class="card">
            <div class="card-body">
                <ul class="nav nav-pills mb-3" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="pill" href="#pill1">Pill 1</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="pill" href="#pill2">Pill 2</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="pill" href="#pill3">Pill 3</a>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="pill1">
                        <p>Content for Pill 1.</p>
                    </div>
                    <div class="tab-pane fade" id="pill2">
                        <p>Content for Pill 2.</p>
                    </div>
                    <div class="tab-pane fade" id="pill3">
                        <p>Content for Pill 3.</p>
                    </div>
                </div>
            </div>
        </div>

