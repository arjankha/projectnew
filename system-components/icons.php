<?php
/**
 * UI Components - Icons Reference
 */
$pageTitle = "Icons";
require_once '../includes/initial.php';
?>

<div class="page-header">
            <h3 class="fw-bold mb-3">Icons</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Icons</a></li>
            </ul>
        </div>

        <!-- Icon Libraries -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Available Icon Libraries</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Library</th>
                                <th>Prefix</th>
                                <th>Example</th>
                                <th>Documentation</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Font Awesome 5</strong></td>
                                <td><code>fa, fas, far, fab</code></td>
                                <td><i class="fas fa-home"></i> <i class="far fa-user"></i> <i class="fab fa-github"></i></td>
                                <td><a href="https://fontawesome.com/v5/search" target="_blank">fontawesome.com</a></td>
                            </tr>
                            <tr>
                                <td><strong>Flaticon</strong></td>
                                <td><code>flaticon-*</code></td>
                                <td><i class="flaticon-user"></i> <i class="flaticon-home"></i></td>
                                <td>Custom icon set</td>
                            </tr>
                            <tr>
                                <td><strong>jqvmap Icons</strong></td>
                                <td><code>icon-*</code></td>
                                <td><i class="icon-home"></i> <i class="icon-user"></i></td>
                                <td>KaiAdmin icons</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Font Awesome Basic -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Font Awesome - Common Icons</h4>
            </div>
            <div class="card-body">
                <h5>Solid Icons (fas)</h5>
                <div class="row g-3 mb-4">
                    <div class="col-auto"><i class="fas fa-home fa-2x" title="fa-home"></i><br><small>home</small></div>
                    <div class="col-auto"><i class="fas fa-user fa-2x" title="fa-user"></i><br><small>user</small></div>
                    <div class="col-auto"><i class="fas fa-users fa-2x" title="fa-users"></i><br><small>users</small></div>
                    <div class="col-auto"><i class="fas fa-cog fa-2x" title="fa-cog"></i><br><small>cog</small></div>
                    <div class="col-auto"><i class="fas fa-search fa-2x" title="fa-search"></i><br><small>search</small></div>
                    <div class="col-auto"><i class="fas fa-plus fa-2x" title="fa-plus"></i><br><small>plus</small></div>
                    <div class="col-auto"><i class="fas fa-edit fa-2x" title="fa-edit"></i><br><small>edit</small></div>
                    <div class="col-auto"><i class="fas fa-trash fa-2x" title="fa-trash"></i><br><small>trash</small></div>
                    <div class="col-auto"><i class="fas fa-check fa-2x" title="fa-check"></i><br><small>check</small></div>
                    <div class="col-auto"><i class="fas fa-times fa-2x" title="fa-times"></i><br><small>times</small></div>
                    <div class="col-auto"><i class="fas fa-save fa-2x" title="fa-save"></i><br><small>save</small></div>
                    <div class="col-auto"><i class="fas fa-download fa-2x" title="fa-download"></i><br><small>download</small></div>
                    <div class="col-auto"><i class="fas fa-upload fa-2x" title="fa-upload"></i><br><small>upload</small></div>
                    <div class="col-auto"><i class="fas fa-print fa-2x" title="fa-print"></i><br><small>print</small></div>
                    <div class="col-auto"><i class="fas fa-file fa-2x" title="fa-file"></i><br><small>file</small></div>
                    <div class="col-auto"><i class="fas fa-folder fa-2x" title="fa-folder"></i><br><small>folder</small></div>
                    <div class="col-auto"><i class="fas fa-calendar fa-2x" title="fa-calendar"></i><br><small>calendar</small></div>
                    <div class="col-auto"><i class="fas fa-clock fa-2x" title="fa-clock"></i><br><small>clock</small></div>
                    <div class="col-auto"><i class="fas fa-bell fa-2x" title="fa-bell"></i><br><small>bell</small></div>
                    <div class="col-auto"><i class="fas fa-envelope fa-2x" title="fa-envelope"></i><br><small>envelope</small></div>
                </div>
                
                <h5>Regular Icons (far)</h5>
                <div class="row g-3 mb-4">
                    <div class="col-auto"><i class="far fa-user fa-2x"></i><br><small>user</small></div>
                    <div class="col-auto"><i class="far fa-bell fa-2x"></i><br><small>bell</small></div>
                    <div class="col-auto"><i class="far fa-envelope fa-2x"></i><br><small>envelope</small></div>
                    <div class="col-auto"><i class="far fa-file fa-2x"></i><br><small>file</small></div>
                    <div class="col-auto"><i class="far fa-calendar fa-2x"></i><br><small>calendar</small></div>
                    <div class="col-auto"><i class="far fa-clock fa-2x"></i><br><small>clock</small></div>
                    <div class="col-auto"><i class="far fa-comment fa-2x"></i><br><small>comment</small></div>
                    <div class="col-auto"><i class="far fa-heart fa-2x"></i><br><small>heart</small></div>
                    <div class="col-auto"><i class="far fa-star fa-2x"></i><br><small>star</small></div>
                    <div class="col-auto"><i class="far fa-trash-alt fa-2x"></i><br><small>trash-alt</small></div>
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;!-- Solid icon --&gt;
&lt;i class="fas fa-home"&gt;&lt;/i&gt;

&lt;!-- Regular icon --&gt;
&lt;i class="far fa-user"&gt;&lt;/i&gt;

&lt;!-- Brand icon --&gt;
&lt;i class="fab fa-github"&gt;&lt;/i&gt;</code></pre>
            </div>
        </div>

        <!-- Medical Icons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Medical & Healthcare Icons</h4>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col-auto"><i class="fas fa-hospital fa-2x"></i><br><small>hospital</small></div>
                    <div class="col-auto"><i class="fas fa-hospital-alt fa-2x"></i><br><small>hospital-alt</small></div>
                    <div class="col-auto"><i class="fas fa-clinic-medical fa-2x"></i><br><small>clinic-medical</small></div>
                    <div class="col-auto"><i class="fas fa-ambulance fa-2x"></i><br><small>ambulance</small></div>
                    <div class="col-auto"><i class="fas fa-stethoscope fa-2x"></i><br><small>stethoscope</small></div>
                    <div class="col-auto"><i class="fas fa-user-md fa-2x"></i><br><small>user-md</small></div>
                    <div class="col-auto"><i class="fas fa-user-nurse fa-2x"></i><br><small>user-nurse</small></div>
                    <div class="col-auto"><i class="fas fa-user-injured fa-2x"></i><br><small>user-injured</small></div>
                    <div class="col-auto"><i class="fas fa-procedures fa-2x"></i><br><small>procedures</small></div>
                    <div class="col-auto"><i class="fas fa-heartbeat fa-2x"></i><br><small>heartbeat</small></div>
                    <div class="col-auto"><i class="fas fa-pills fa-2x"></i><br><small>pills</small></div>
                    <div class="col-auto"><i class="fas fa-capsules fa-2x"></i><br><small>capsules</small></div>
                    <div class="col-auto"><i class="fas fa-syringe fa-2x"></i><br><small>syringe</small></div>
                    <div class="col-auto"><i class="fas fa-vial fa-2x"></i><br><small>vial</small></div>
                    <div class="col-auto"><i class="fas fa-vials fa-2x"></i><br><small>vials</small></div>
                    <div class="col-auto"><i class="fas fa-first-aid fa-2x"></i><br><small>first-aid</small></div>
                    <div class="col-auto"><i class="fas fa-medkit fa-2x"></i><br><small>medkit</small></div>
                    <div class="col-auto"><i class="fas fa-prescription fa-2x"></i><br><small>prescription</small></div>
                    <div class="col-auto"><i class="fas fa-file-medical fa-2x"></i><br><small>file-medical</small></div>
                    <div class="col-auto"><i class="fas fa-notes-medical fa-2x"></i><br><small>notes-medical</small></div>
                    <div class="col-auto"><i class="fas fa-x-ray fa-2x"></i><br><small>x-ray</small></div>
                    <div class="col-auto"><i class="fas fa-tooth fa-2x"></i><br><small>tooth</small></div>
                    <div class="col-auto"><i class="fas fa-brain fa-2x"></i><br><small>brain</small></div>
                    <div class="col-auto"><i class="fas fa-lungs fa-2x"></i><br><small>lungs</small></div>
                </div>
            </div>
        </div>

        <!-- Icon Sizes -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Icon Sizes</h4>
            </div>
            <div class="card-body">
                <i class="fas fa-home fa-xs me-2"></i> fa-xs
                <i class="fas fa-home fa-sm me-2 ms-4"></i> fa-sm
                <i class="fas fa-home me-2 ms-4"></i> (default)
                <i class="fas fa-home fa-lg me-2 ms-4"></i> fa-lg
                <i class="fas fa-home fa-2x me-2 ms-4"></i> fa-2x
                <i class="fas fa-home fa-3x me-2 ms-4"></i> fa-3x
                
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;i class="fas fa-home fa-xs"&gt;&lt;/i&gt;
&lt;i class="fas fa-home fa-sm"&gt;&lt;/i&gt;
&lt;i class="fas fa-home fa-lg"&gt;&lt;/i&gt;
&lt;i class="fas fa-home fa-2x"&gt;&lt;/i&gt;
&lt;i class="fas fa-home fa-3x"&gt;&lt;/i&gt;
&lt;i class="fas fa-home fa-4x"&gt;&lt;/i&gt;
&lt;i class="fas fa-home fa-5x"&gt;&lt;/i&gt;</code></pre>
            </div>
        </div>

        <!-- Icon Animations -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Icon Animations</h4>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-4 mb-4">
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <p class="small mt-2">fa-spin</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-circle-notch fa-spin fa-2x"></i>
                        <p class="small mt-2">fa-spin</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-sync fa-spin fa-2x"></i>
                        <p class="small mt-2">fa-spin</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-cog fa-spin fa-2x"></i>
                        <p class="small mt-2">fa-spin</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-spinner fa-pulse fa-2x"></i>
                        <p class="small mt-2">fa-pulse</p>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;i class="fas fa-spinner fa-spin"&gt;&lt;/i&gt;
&lt;i class="fas fa-circle-notch fa-spin"&gt;&lt;/i&gt;
&lt;i class="fas fa-sync fa-spin"&gt;&lt;/i&gt;
&lt;i class="fas fa-spinner fa-pulse"&gt;&lt;/i&gt;</code></pre>
            </div>
        </div>

        <!-- Icon Rotation -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Icon Rotation & Flip</h4>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-4 mb-4">
                    <div class="text-center">
                        <i class="fas fa-arrow-right fa-2x"></i>
                        <p class="small mt-2">Normal</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-arrow-right fa-rotate-90 fa-2x"></i>
                        <p class="small mt-2">rotate-90</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-arrow-right fa-rotate-180 fa-2x"></i>
                        <p class="small mt-2">rotate-180</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-arrow-right fa-rotate-270 fa-2x"></i>
                        <p class="small mt-2">rotate-270</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-arrow-right fa-flip-horizontal fa-2x"></i>
                        <p class="small mt-2">flip-horizontal</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-arrow-right fa-flip-vertical fa-2x"></i>
                        <p class="small mt-2">flip-vertical</p>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;i class="fas fa-arrow-right fa-rotate-90"&gt;&lt;/i&gt;
&lt;i class="fas fa-arrow-right fa-rotate-180"&gt;&lt;/i&gt;
&lt;i class="fas fa-arrow-right fa-flip-horizontal"&gt;&lt;/i&gt;</code></pre>
            </div>
        </div>

        <!-- Icon Colors -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Icon Colors</h4>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <i class="fas fa-circle fa-2x text-primary"></i>
                    <i class="fas fa-circle fa-2x text-secondary"></i>
                    <i class="fas fa-circle fa-2x text-success"></i>
                    <i class="fas fa-circle fa-2x text-danger"></i>
                    <i class="fas fa-circle fa-2x text-warning"></i>
                    <i class="fas fa-circle fa-2x text-info"></i>
                    <i class="fas fa-circle fa-2x text-muted"></i>
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;i class="fas fa-circle text-primary"&gt;&lt;/i&gt;
&lt;i class="fas fa-circle text-success"&gt;&lt;/i&gt;
&lt;i class="fas fa-circle text-danger"&gt;&lt;/i&gt;</code></pre>
            </div>
        </div>

        <!-- Icon in Buttons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Icons in Buttons</h4>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <button class="btn btn-primary me-2"><i class="fas fa-plus me-2"></i>Add New</button>
                    <button class="btn btn-success me-2"><i class="fas fa-save me-2"></i>Save</button>
                    <button class="btn btn-info me-2"><i class="fas fa-edit me-2"></i>Edit</button>
                    <button class="btn btn-danger me-2"><i class="fas fa-trash me-2"></i>Delete</button>
                    <button class="btn btn-secondary me-2"><i class="fas fa-times me-2"></i>Cancel</button>
                </div>
                
                <div class="mb-4">
                    <button class="btn btn-outline-primary me-2"><i class="fas fa-download me-2"></i>Download</button>
                    <button class="btn btn-outline-success me-2"><i class="fas fa-upload me-2"></i>Upload</button>
                    <button class="btn btn-outline-info me-2"><i class="fas fa-print me-2"></i>Print</button>
                </div>
                
                <div class="mb-4">
                    <button class="btn btn-primary btn-round me-2"><i class="fas fa-plus"></i></button>
                    <button class="btn btn-success btn-round me-2"><i class="fas fa-check"></i></button>
                    <button class="btn btn-danger btn-round me-2"><i class="fas fa-times"></i></button>
                    <button class="btn btn-info btn-round me-2"><i class="fas fa-search"></i></button>
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;button class="btn btn-primary"&gt;
    &lt;i class="fas fa-plus me-2"&gt;&lt;/i&gt;Add New
&lt;/button&gt;

&lt;!-- Icon only button --&gt;
&lt;button class="btn btn-primary btn-round"&gt;
    &lt;i class="fas fa-plus"&gt;&lt;/i&gt;
&lt;/button&gt;</code></pre>
            </div>
        </div>

        <!-- Action Icons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Common Action Icons</h4>
            </div>
            <div class="card-body">
                <h5>CRUD Operations</h5>
                <div class="row g-3 mb-4">
                    <div class="col-auto"><i class="fas fa-plus fa-2x text-success"></i><br><small>Create</small></div>
                    <div class="col-auto"><i class="fas fa-eye fa-2x text-info"></i><br><small>View</small></div>
                    <div class="col-auto"><i class="fas fa-edit fa-2x text-warning"></i><br><small>Edit</small></div>
                    <div class="col-auto"><i class="fas fa-trash fa-2x text-danger"></i><br><small>Delete</small></div>
                    <div class="col-auto"><i class="fas fa-copy fa-2x text-secondary"></i><br><small>Copy</small></div>
                    <div class="col-auto"><i class="fas fa-save fa-2x text-primary"></i><br><small>Save</small></div>
                </div>
                
                <h5>Navigation</h5>
                <div class="row g-3 mb-4">
                    <div class="col-auto"><i class="fas fa-chevron-left fa-2x"></i><br><small>Back</small></div>
                    <div class="col-auto"><i class="fas fa-chevron-right fa-2x"></i><br><small>Forward</small></div>
                    <div class="col-auto"><i class="fas fa-chevron-up fa-2x"></i><br><small>Up</small></div>
                    <div class="col-auto"><i class="fas fa-chevron-down fa-2x"></i><br><small>Down</small></div>
                    <div class="col-auto"><i class="fas fa-expand fa-2x"></i><br><small>Expand</small></div>
                    <div class="col-auto"><i class="fas fa-compress fa-2x"></i><br><small>Compress</small></div>
                </div>
                
                <h5>Status</h5>
                <div class="row g-3 mb-4">
                    <div class="col-auto"><i class="fas fa-check-circle fa-2x text-success"></i><br><small>Success</small></div>
                    <div class="col-auto"><i class="fas fa-times-circle fa-2x text-danger"></i><br><small>Error</small></div>
                    <div class="col-auto"><i class="fas fa-exclamation-circle fa-2x text-warning"></i><br><small>Warning</small></div>
                    <div class="col-auto"><i class="fas fa-info-circle fa-2x text-info"></i><br><small>Info</small></div>
                    <div class="col-auto"><i class="fas fa-question-circle fa-2x text-muted"></i><br><small>Help</small></div>
                    <div class="col-auto"><i class="fas fa-ban fa-2x text-danger"></i><br><small>Blocked</small></div>
                </div>
            </div>
        </div>

        <!-- KaiAdmin Simple Line Icons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">KaiAdmin Icons (icon-*)</h4>
            </div>
            <div class="card-body">
                <p>The theme includes Simple Line Icons with the <code>icon-</code> prefix:</p>
                <div class="row g-3 mb-4">
                    <div class="col-auto"><i class="icon-home fa-2x"></i><br><small>icon-home</small></div>
                    <div class="col-auto"><i class="icon-user fa-2x"></i><br><small>icon-user</small></div>
                    <div class="col-auto"><i class="icon-settings fa-2x"></i><br><small>icon-settings</small></div>
                    <div class="col-auto"><i class="icon-arrow-right fa-2x"></i><br><small>icon-arrow-right</small></div>
                    <div class="col-auto"><i class="icon-bell fa-2x"></i><br><small>icon-bell</small></div>
                    <div class="col-auto"><i class="icon-envelope fa-2x"></i><br><small>icon-envelope</small></div>
                    <div class="col-auto"><i class="icon-calendar fa-2x"></i><br><small>icon-calendar</small></div>
                    <div class="col-auto"><i class="icon-chart fa-2x"></i><br><small>icon-chart</small></div>
                    <div class="col-auto"><i class="icon-docs fa-2x"></i><br><small>icon-docs</small></div>
                    <div class="col-auto"><i class="icon-plus fa-2x"></i><br><small>icon-plus</small></div>
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;i class="icon-home"&gt;&lt;/i&gt;
&lt;i class="icon-user"&gt;&lt;/i&gt;
&lt;i class="icon-settings"&gt;&lt;/i&gt;</code></pre>
            </div>
        </div>

        <!-- Stacked Icons -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Stacked Icons</h4>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-4 mb-4">
                    <span class="fa-stack fa-2x">
                        <i class="fas fa-circle fa-stack-2x text-primary"></i>
                        <i class="fas fa-user fa-stack-1x fa-inverse"></i>
                    </span>
                    
                    <span class="fa-stack fa-2x">
                        <i class="fas fa-square fa-stack-2x text-success"></i>
                        <i class="fas fa-terminal fa-stack-1x fa-inverse"></i>
                    </span>
                    
                    <span class="fa-stack fa-2x">
                        <i class="fas fa-circle fa-stack-2x text-danger"></i>
                        <i class="fas fa-times fa-stack-1x fa-inverse"></i>
                    </span>
                    
                    <span class="fa-stack fa-2x">
                        <i class="fas fa-camera fa-stack-1x"></i>
                        <i class="fas fa-ban fa-stack-2x text-danger" style="opacity: 0.8;"></i>
                    </span>
                </div>
                
                <pre class="bg-light p-3 rounded"><code>&lt;span class="fa-stack fa-2x"&gt;
    &lt;i class="fas fa-circle fa-stack-2x text-primary"&gt;&lt;/i&gt;
    &lt;i class="fas fa-user fa-stack-1x fa-inverse"&gt;&lt;/i&gt;
&lt;/span&gt;</code></pre>
            </div>
        </div>

