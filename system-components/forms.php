<?php
/**
 * UI Components - Form Elements
 */
$pageTitle = "Form Elements";
require_once '../includes/initial.php';
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h3 class="fw-bold mb-3">Form Elements</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Forms</a></li>
            </ul>
        </div>

        <!-- Basic Inputs -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Basic Form Inputs</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Text Input</label>
                            <input type="text" class="form-control" placeholder="Enter text">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Email Input</label>
                            <input type="email" class="form-control" placeholder="email@example.com">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" class="form-control" placeholder="Password">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Number Input</label>
                            <input type="number" class="form-control" placeholder="0">
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Textarea</label>
                            <textarea class="form-control" rows="3" placeholder="Enter description..."></textarea>
                        </div>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;div class="form-group"&gt;
    &lt;label&gt;Text Input&lt;/label&gt;
    &lt;input type="text" class="form-control" placeholder="Enter text"&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Input Sizes -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Input Sizes</h4>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>Large Input</label>
                    <input type="text" class="form-control form-control-lg" placeholder="Large input">
                </div>
                <div class="form-group">
                    <label>Default Input</label>
                    <input type="text" class="form-control" placeholder="Default input">
                </div>
                <div class="form-group">
                    <label>Small Input</label>
                    <input type="text" class="form-control form-control-sm" placeholder="Small input">
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;input type="text" class="form-control form-control-lg"&gt;
&lt;input type="text" class="form-control"&gt;
&lt;input type="text" class="form-control form-control-sm"&gt;</code></pre>
            </div>
        </div>

        <!-- Input States -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Input States</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Valid Input</label>
                            <input type="text" class="form-control is-valid" value="Valid value">
                            <div class="valid-feedback">Looks good!</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Invalid Input</label>
                            <input type="text" class="form-control is-invalid" value="Invalid">
                            <div class="invalid-feedback">Please provide a valid value.</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Disabled Input</label>
                            <input type="text" class="form-control" disabled value="Disabled">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Readonly Input</label>
                            <input type="text" class="form-control" readonly value="Readonly">
                        </div>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;input type="text" class="form-control is-valid"&gt;
&lt;input type="text" class="form-control is-invalid"&gt;
&lt;input type="text" class="form-control" disabled&gt;
&lt;input type="text" class="form-control" readonly&gt;</code></pre>
            </div>
        </div>

        <!-- Input Groups -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Input Groups</h4>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>With Icon Prefix</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control" placeholder="Username">
                    </div>
                </div>
                <div class="form-group">
                    <label>With Text Prefix</label>
                    <div class="input-group">
                        <span class="input-group-text">@</span>
                        <input type="text" class="form-control" placeholder="Username">
                    </div>
                </div>
                <div class="form-group">
                    <label>With Suffix</label>
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="Amount">
                        <span class="input-group-text">NPR</span>
                    </div>
                </div>
                <div class="form-group">
                    <label>With Button</label>
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="Search...">
                        <button class="btn btn-primary" type="button"><i class="fas fa-search"></i></button>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;div class="input-group"&gt;
    &lt;span class="input-group-text"&gt;&lt;i class="fas fa-user"&gt;&lt;/i&gt;&lt;/span&gt;
    &lt;input type="text" class="form-control" placeholder="Username"&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Select2 -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Select2 (Searchable Dropdown)</h4>
                <p class="text-muted mb-0">Searchable dropdown with filtering capability</p>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Basic Select2</label>
                            <select class="form-select select2-basic" style="width: 100%;">
                                <option value="">-- Select Option --</option>
                                <option value="1">Option 1</option>
                                <option value="2">Option 2</option>
                                <option value="3">Option 3</option>
                                <option value="4">Option 4</option>
                                <option value="5">Option 5</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Multiple Select</label>
                            <select class="form-select select2-multiple" multiple="multiple" style="width: 100%;">
                                <option value="1">Tag 1</option>
                                <option value="2">Tag 2</option>
                                <option value="3">Tag 3</option>
                                <option value="4">Tag 4</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>With Placeholder</label>
                            <select class="form-select select2-placeholder" style="width: 100%;">
                                <option></option>
                                <option value="doctor">Doctor</option>
                                <option value="nurse">Nurse</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>With Groups</label>
                            <select class="form-select select2-groups" style="width: 100%;">
                                <option></option>
                                <optgroup label="Medical Staff">
                                    <option value="1">Doctor</option>
                                    <option value="2">Nurse</option>
                                    <option value="3">Lab Technician</option>
                                </optgroup>
                                <optgroup label="Admin Staff">
                                    <option value="4">Receptionist</option>
                                    <option value="5">Accountant</option>
                                </optgroup>
                            </select>
                        </div>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded"><code>// HTML
&lt;select class="form-select" id="mySelect" style="width: 100%;"&gt;
    &lt;option value=""&gt;Select...&lt;/option&gt;
    &lt;option value="1"&gt;Option 1&lt;/option&gt;
&lt;/select&gt;

// JavaScript
$('#mySelect').select2({
    theme: 'bootstrap-5',
    placeholder: 'Select an option',
    allowClear: true
});

// Multiple Select
$('#multiSelect').select2({
    theme: 'bootstrap-5',
    multiple: true
});</code></pre>
            </div>
        </div>

        <!-- Bootstrap Datepicker -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Bootstrap Datepicker</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Basic Date</label>
                            <input type="text" class="form-control datepicker-basic" placeholder="Select date">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>With Input Group</label>
                            <div class="input-group">
                                <input type="text" class="form-control datepicker-icon" placeholder="Select date">
                                <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Format: YYYY-MM-DD</label>
                            <input type="text" class="form-control datepicker-format" placeholder="YYYY-MM-DD">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Month Picker</label>
                            <input type="text" class="form-control datepicker-month" placeholder="Select month">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Date Range (Start)</label>
                            <input type="text" class="form-control datepicker-range-start" placeholder="From">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Date Range (End)</label>
                            <input type="text" class="form-control datepicker-range-end" placeholder="To">
                        </div>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded"><code>// Basic datepicker
$('.datepicker').datepicker({
    format: 'yyyy-mm-dd',
    autoclose: true,
    todayHighlight: true
});

// Month picker
$('.month-picker').datepicker({
    format: 'yyyy-mm',
    minViewMode: 'months',
    autoclose: true
});</code></pre>
            </div>
        </div>

        <!-- Checkboxes & Radios -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Checkboxes & Radio Buttons</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Checkboxes</h5>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="check1" checked>
                            <label class="form-check-label" for="check1">Default checkbox</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="check2">
                            <label class="form-check-label" for="check2">Unchecked checkbox</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="check3" disabled>
                            <label class="form-check-label" for="check3">Disabled checkbox</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h5>Radio Buttons</h5>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="radio1" id="radio1" checked>
                            <label class="form-check-label" for="radio1">Option 1</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="radio1" id="radio2">
                            <label class="form-check-label" for="radio2">Option 2</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="radio1" id="radio3" disabled>
                            <label class="form-check-label" for="radio3">Disabled option</label>
                        </div>
                    </div>
                </div>
                <hr>
                <h5>Inline Checkboxes</h5>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" id="inlineCheck1" checked>
                    <label class="form-check-label" for="inlineCheck1">Option 1</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" id="inlineCheck2">
                    <label class="form-check-label" for="inlineCheck2">Option 2</label>
                </div>
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;div class="form-check"&gt;
    &lt;input class="form-check-input" type="checkbox" id="check1" checked&gt;
    &lt;label class="form-check-label" for="check1"&gt;Checkbox&lt;/label&gt;
&lt;/div&gt;

&lt;div class="form-check form-check-inline"&gt;
    &lt;input class="form-check-input" type="checkbox" id="check1"&gt;
    &lt;label class="form-check-label" for="check1"&gt;Inline&lt;/label&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Bootstrap Toggle -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Bootstrap Toggle (Switch)</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <label class="d-block mb-2">Basic Toggle</label>
                        <input type="checkbox" data-toggle="toggle" checked>
                    </div>
                    <div class="col-md-4">
                        <label class="d-block mb-2">With Labels</label>
                        <input type="checkbox" data-toggle="toggle" data-on="Active" data-off="Inactive" checked>
                    </div>
                    <div class="col-md-4">
                        <label class="d-block mb-2">Colored Toggle</label>
                        <input type="checkbox" data-toggle="toggle" data-onstyle="success" data-offstyle="danger" checked>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-md-4">
                        <label class="d-block mb-2">Small Toggle</label>
                        <input type="checkbox" data-toggle="toggle" data-size="sm" checked>
                    </div>
                    <div class="col-md-4">
                        <label class="d-block mb-2">Large Toggle</label>
                        <input type="checkbox" data-toggle="toggle" data-size="lg" checked>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;input type="checkbox" data-toggle="toggle" checked&gt;
&lt;input type="checkbox" data-toggle="toggle" data-on="Yes" data-off="No"&gt;
&lt;input type="checkbox" data-toggle="toggle" data-onstyle="success" data-offstyle="danger"&gt;
&lt;input type="checkbox" data-toggle="toggle" data-size="sm"&gt;</code></pre>
            </div>
        </div>

        <!-- Bootstrap Form Switch (Native) -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Bootstrap 5 Form Switch (Native)</h4>
            </div>
            <div class="card-body">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="switch1" checked>
                    <label class="form-check-label" for="switch1">Default switch checkbox</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="switch2">
                    <label class="form-check-label" for="switch2">Unchecked switch</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="switch3" disabled checked>
                    <label class="form-check-label" for="switch3">Disabled switch</label>
                </div>
                <pre class="bg-light p-3 rounded mt-3"><code>&lt;div class="form-check form-switch"&gt;
    &lt;input class="form-check-input" type="checkbox" id="switch1" checked&gt;
    &lt;label class="form-check-label" for="switch1"&gt;Switch&lt;/label&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Tags Input -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Bootstrap TagsInput</h4>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>Enter Tags (press Enter or comma to add)</label>
                    <input type="text" class="form-control" id="tagsinput" data-role="tagsinput" value="Tag1,Tag2,Tag3">
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;input type="text" data-role="tagsinput" value="Tag1,Tag2"&gt;

// Or initialize with JavaScript
$('#tags').tagsinput({
    maxTags: 5,
    trimValue: true
});</code></pre>
            </div>
        </div>

        <!-- File Input -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">File Inputs</h4>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>Default File Input</label>
                    <input class="form-control" type="file">
                </div>
                <div class="form-group">
                    <label>Multiple Files</label>
                    <input class="form-control" type="file" multiple>
                </div>
                <div class="form-group">
                    <label>Custom File Button</label>
                    <div class="input-group">
                        <input type="file" class="form-control" id="customFile">
                        <label class="input-group-text" for="customFile">Browse</label>
                    </div>
                </div>
                <pre class="bg-light p-3 rounded"><code>&lt;input class="form-control" type="file"&gt;
&lt;input class="form-control" type="file" multiple&gt;</code></pre>
            </div>
        </div>

        <!-- Form Validation -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">jQuery Validate (Form Validation)</h4>
            </div>
            <div class="card-body">
                <form id="validationForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Required Field <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="required_field" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Min Length (5 chars)</label>
                                <input type="text" class="form-control" name="min_field" minlength="5">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Number (1-100)</label>
                                <input type="number" class="form-control" name="number_field" min="1" max="100">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Validate & Submit</button>
                </form>
                <pre class="bg-light p-3 rounded mt-3"><code>// Initialize validation
$('#validationForm').validate({
    rules: {
        required_field: { required: true },
        email: { required: true, email: true },
        min_field: { minlength: 5 },
        number_field: { min: 1, max: 100 }
    },
    messages: {
        required_field: 'This field is required',
        email: 'Please enter a valid email'
    },
    errorElement: 'span',
    errorClass: 'text-danger small'
});</code></pre>
            </div>
        </div>

    </div>
</div>

<script>
$(document).ready(function() {
    // Select2 Initializations
    $('.select2-basic').select2({
        theme: 'bootstrap-5'
    });
    
    $('.select2-multiple').select2({
        theme: 'bootstrap-5'
    });
    
    $('.select2-placeholder').select2({
        theme: 'bootstrap-5',
        placeholder: 'Select a role...',
        allowClear: true
    });
    
    $('.select2-groups').select2({
        theme: 'bootstrap-5',
        placeholder: 'Select staff type...',
        allowClear: true
    });
    
    // Datepicker Initializations
    $('.datepicker-basic').datepicker({
        format: 'dd/mm/yyyy',
        autoclose: true,
        todayHighlight: true
    });
    
    $('.datepicker-icon').datepicker({
        format: 'dd/mm/yyyy',
        autoclose: true,
        todayHighlight: true
    });
    
    $('.datepicker-format').datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true
    });
    
    $('.datepicker-month').datepicker({
        format: 'yyyy-mm',
        minViewMode: 'months',
        autoclose: true
    });
    
    // Date Range
    var startDate = $('.datepicker-range-start').datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true
    }).on('changeDate', function(e) {
        endDate.datepicker('setStartDate', e.date);
    });
    
    var endDate = $('.datepicker-range-end').datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true
    }).on('changeDate', function(e) {
        startDate.datepicker('setEndDate', e.date);
    });
    
    // Form Validation
    $('#validationForm').validate({
        errorElement: 'span',
        errorClass: 'text-danger small',
        highlight: function(element) {
            $(element).addClass('is-invalid');
        },
        unhighlight: function(element) {
            $(element).removeClass('is-invalid');
        }
    });
});
</script>

