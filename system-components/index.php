<?php
/**
 * UI Components Showcase - Index
 * MyMediQ Hospital Management System
 * 
 * This page provides navigation to all UI component examples
 */

$pageTitle = "UI Components Showcase";
$hideSidebar = false;
require_once '../includes/initial.php';
?>

<div class="page-header">
            <h3 class="fw-bold mb-3">UI Components Showcase</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home">
                    <a href="../admin/dashboard.php"><i class="icon-home"></i></a>
                </li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Components</a></li>
            </ul>
        </div>

        <!-- Quick Reference Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h4 class="card-title">Available Components Reference</h4>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Note:</strong> All components below are globally available through <code>includes/initial.php</code>. 
                    No additional CSS/JS imports needed.
                </div>
                
                <h5 class="mt-4">Core Libraries</h5>
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success me-2"></i> <strong>jQuery 3.7.1</strong> - Core JavaScript library</li>
                    <li><i class="fas fa-check text-success me-2"></i> <strong>Bootstrap 5</strong> - CSS Framework</li>
                    <li><i class="fas fa-check text-success me-2"></i> <strong>KaiAdmin Theme</strong> - Admin template (kaiadmin.min.css/js)</li>
                </ul>
            </div>
        </div>

        <!-- Component Categories -->
        <div class="row">
            <!-- Buttons & Badges -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-square fa-3x text-primary"></i>
                        </div>
                        <h5 class="card-title">Buttons & Badges</h5>
                        <p class="card-text text-muted small">All button styles, sizes, badges, and labels</p>
                        <a href="buttons.php" class="btn btn-primary btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Forms -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-edit fa-3x text-info"></i>
                        </div>
                        <h5 class="card-title">Form Elements</h5>
                        <p class="card-text text-muted small">Inputs, Select2, Datepicker, Validation</p>
                        <a href="forms.php" class="btn btn-info btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Tables -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-table fa-3x text-success"></i>
                        </div>
                        <h5 class="card-title">DataTables</h5>
                        <p class="card-text text-muted small">Tables with sorting, filtering, pagination</p>
                        <a href="tables.php" class="btn btn-success btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Modals & Dialogs -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-window-restore fa-3x text-warning"></i>
                        </div>
                        <h5 class="card-title">Modals & Dialogs</h5>
                        <p class="card-text text-muted small">Bootstrap Modals, SweetAlert</p>
                        <a href="modals.php" class="btn btn-warning btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Notifications -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-bell fa-3x text-danger"></i>
                        </div>
                        <h5 class="card-title">Notifications</h5>
                        <p class="card-text text-muted small">Bootstrap Notify, Alerts, Toasts</p>
                        <a href="notifications.php" class="btn btn-danger btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-chart-bar fa-3x text-secondary"></i>
                        </div>
                        <h5 class="card-title">Charts</h5>
                        <p class="card-text text-muted small">Chart.js, Sparklines, Circle Progress</p>
                        <a href="charts.php" class="btn btn-secondary btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Cards & Panels -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-id-card fa-3x text-dark"></i>
                        </div>
                        <h5 class="card-title">Cards & Panels</h5>
                        <p class="card-text text-muted small">Card layouts, collapsible panels</p>
                        <a href="cards.php" class="btn btn-dark btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Progress & Loaders -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-spinner fa-3x text-primary"></i>
                        </div>
                        <h5 class="card-title">Progress & Loaders</h5>
                        <p class="card-text text-muted small">Progress bars, spinners, loading states</p>
                        <a href="progress.php" class="btn btn-primary btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Typography & Colors -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-palette fa-3x text-info"></i>
                        </div>
                        <h5 class="card-title">Typography & Colors</h5>
                        <p class="card-text text-muted small">Text styles, colors, icons</p>
                        <a href="typography.php" class="btn btn-info btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Icons -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-icons fa-3x text-success"></i>
                        </div>
                        <h5 class="card-title">Icons</h5>
                        <p class="card-text text-muted small">Font Awesome, Flaticon</p>
                        <a href="icons.php" class="btn btn-success btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Utilities -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-tools fa-3x text-warning"></i>
                        </div>
                        <h5 class="card-title">Utilities</h5>
                        <p class="card-text text-muted small">Dropzone, Summernote, Sortable</p>
                        <a href="utilities.php" class="btn btn-warning btn-sm">View Examples</a>
                    </div>
                </div>
            </div>

            <!-- Code Snippets -->
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-code fa-3x text-danger"></i>
                        </div>
                        <h5 class="card-title">Code Snippets</h5>
                        <p class="card-text text-muted small">Common patterns & AJAX examples</p>
                        <a href="snippets.php" class="btn btn-danger btn-sm">View Examples</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Plugin List -->
        <div class="card mt-4">
            <div class="card-header">
                <h4 class="card-title">Complete Plugin List</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>Plugin</th>
                                <th>Usage</th>
                                <th>Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Select2</strong></td>
                                <td>Searchable dropdown select boxes</td>
                                <td><code>assets/js/plugin/select2/</code></td>
                            </tr>
                            <tr>
                                <td><strong>DataTables</strong></td>
                                <td>Advanced tables with sorting, filtering, pagination</td>
                                <td><code>assets/js/plugin/datatables/</code></td>
                            </tr>
                            <tr>
                                <td><strong>SweetAlert</strong></td>
                                <td>Beautiful alert/confirmation dialogs</td>
                                <td><code>assets/js/plugin/sweetalert/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Bootstrap Notify</strong></td>
                                <td>Toast/notification messages</td>
                                <td><code>assets/js/plugin/bootstrap-notify/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Bootstrap Datepicker</strong></td>
                                <td>Date selection widget</td>
                                <td><code>assets/js/plugin/datepicker/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Chart.js</strong></td>
                                <td>Charts and graphs</td>
                                <td><code>assets/js/plugin/chart.js/</code></td>
                            </tr>
                            <tr>
                                <td><strong>jQuery Sparkline</strong></td>
                                <td>Small inline charts</td>
                                <td><code>assets/js/plugin/jquery.sparkline/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Chart Circle</strong></td>
                                <td>Circular progress indicators</td>
                                <td><code>assets/js/plugin/chart-circle/</code></td>
                            </tr>
                            <tr>
                                <td><strong>FullCalendar</strong></td>
                                <td>Calendar/scheduling component</td>
                                <td><code>assets/js/plugin/fullcalendar/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Summernote</strong></td>
                                <td>WYSIWYG rich text editor</td>
                                <td><code>assets/js/plugin/summernote/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Dropzone</strong></td>
                                <td>Drag & drop file uploads</td>
                                <td><code>assets/js/plugin/dropzone/</code></td>
                            </tr>
                            <tr>
                                <td><strong>jQuery Validate</strong></td>
                                <td>Form validation</td>
                                <td><code>assets/js/plugin/jquery.validate/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Bootstrap Toggle</strong></td>
                                <td>Toggle switches</td>
                                <td><code>assets/js/plugin/bootstrap-toggle/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Bootstrap TagsInput</strong></td>
                                <td>Tag input fields</td>
                                <td><code>assets/js/plugin/bootstrap-tagsinput/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Magnific Popup</strong></td>
                                <td>Lightbox/popup for images</td>
                                <td><code>assets/js/plugin/jquery.magnific-popup/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Owl Carousel</strong></td>
                                <td>Image/content carousel</td>
                                <td><code>assets/js/plugin/owl-carousel/</code></td>
                            </tr>
                            <tr>
                                <td><strong>Sortable.js</strong></td>
                                <td>Drag & drop sorting</td>
                                <td><code>assets/js/plugin/sortable/</code></td>
                            </tr>
                            <tr>
                                <td><strong>HTML5 QRCode</strong></td>
                                <td>QR code scanning</td>
                                <td><code>assets/js/plugin/html5-qrcode/</code></td>
                            </tr>
                            <tr>
                                <td><strong>List.js</strong></td>
                                <td>Searchable/sortable lists</td>
                                <td><code>assets/js/plugin/list.js/</code></td>
                            </tr>
                            <tr>
                                <td><strong>GMaps</strong></td>
                                <td>Google Maps integration</td>
                                <td><code>assets/js/plugin/gmaps/</code></td>
                            </tr>
                            <tr>
                                <td><strong>jsVectorMap</strong></td>
                                <td>Vector maps</td>
                                <td><code>assets/js/plugin/jsvectormap/</code></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

