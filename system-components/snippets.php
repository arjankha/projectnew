<?php
/**
 * UI Components - Common Code Snippets
 */
$pageTitle = "Code Snippets";
require_once '../includes/initial.php';
?>

<div class="page-header">
            <h3 class="fw-bold mb-3">Common Code Snippets</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Snippets</a></li>
            </ul>
        </div>

        <!-- AJAX Form Submit -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">AJAX Form Submit</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Standard AJAX form submission pattern
$('#myForm').on('submit', function(e) {
    e.preventDefault();
    
    var $form = $(this);
    var $btn = $form.find('button[type="submit"]');
    var originalText = $btn.html();
    
    // Disable button and show loading
    $btn.prop('disabled', true).html('&lt;span class="spinner-border spinner-border-sm me-2"&gt;&lt;/span&gt;Saving...');
    
    $.ajax({
        url: $form.attr('action'),
        type: 'POST',
        data: $form.serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                Swal.fire('Success!', response.message, 'success');
                // Optionally reload or redirect
                // location.reload();
                // window.location.href = 'list.php';
            } else {
                Swal.fire('Error!', response.message, 'error');
            }
        },
        error: function(xhr) {
            Swal.fire('Error!', 'Something went wrong. Please try again.', 'error');
        },
        complete: function() {
            $btn.prop('disabled', false).html(originalText);
        }
    });
});</code></pre>
            </div>
        </div>

        <!-- AJAX with FormData -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">AJAX with File Upload (FormData)</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// AJAX form with file upload
$('#uploadForm').on('submit', function(e) {
    e.preventDefault();
    
    var formData = new FormData(this);
    var $btn = $(this).find('button[type="submit"]');
    
    $btn.prop('disabled', true).html('&lt;span class="spinner-border spinner-border-sm me-2"&gt;&lt;/span&gt;Uploading...');
    
    $.ajax({
        url: 'ajax/upload.php',
        type: 'POST',
        data: formData,
        processData: false,  // Required for FormData
        contentType: false,  // Required for FormData
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                Swal.fire('Success!', 'File uploaded successfully', 'success');
            } else {
                Swal.fire('Error!', response.message, 'error');
            }
        },
        error: function() {
            Swal.fire('Error!', 'Upload failed', 'error');
        },
        complete: function() {
            $btn.prop('disabled', false).html('Upload');
        }
    });
});</code></pre>
            </div>
        </div>

        <!-- Delete Confirmation -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Delete Confirmation Pattern</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Delete button handler
$(document).on('click', '.btn-delete', function(e) {
    e.preventDefault();
    var id = $(this).data('id');
    var name = $(this).data('name') || 'this item';
    
    Swal.fire({
        title: 'Are you sure?',
        text: 'You are about to delete "' + name + '". This cannot be undone!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'ajax/delete.php',
                type: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire('Deleted!', response.message, 'success');
                        // Remove row from table or reload
                        $('#row-' + id).fadeOut(function() { $(this).remove(); });
                        // Or reload DataTable: table.ajax.reload();
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error!', 'Delete failed', 'error');
                }
            });
        }
    });
});

// HTML
&lt;button class="btn btn-danger btn-sm btn-delete" data-id="123" data-name="John Doe"&gt;
    &lt;i class="fas fa-trash"&gt;&lt;/i&gt;
&lt;/button&gt;</code></pre>
            </div>
        </div>

        <!-- DataTable with AJAX -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">DataTable with Server-Side Processing</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// JavaScript
var table = $('#dataTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
        url: 'ajax/get_data.php',
        type: 'POST'
    },
    columns: [
        { data: 'id' },
        { data: 'name' },
        { data: 'email' },
        { data: 'status', render: function(data) {
            return data == 1 
                ? '&lt;span class="badge bg-success"&gt;Active&lt;/span&gt;'
                : '&lt;span class="badge bg-danger"&gt;Inactive&lt;/span&gt;';
        }},
        { data: 'actions', orderable: false, searchable: false }
    ],
    order: [[0, 'desc']]
});

// Reload table
table.ajax.reload();

// PHP (ajax/get_data.php)
$draw = $_POST['draw'];
$start = $_POST['start'];
$length = $_POST['length'];
$search = $_POST['search']['value'];
$orderCol = $_POST['order'][0]['column'];
$orderDir = $_POST['order'][0]['dir'];

// Query with pagination
$sql = "SELECT * FROM users WHERE name LIKE ? LIMIT ?, ?";
$stmt = $pdo->prepare($sql);
$stmt->execute(["%$search%", $start, $length]);

echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $totalRecords,
    'recordsFiltered' => $filteredRecords,
    'data' => $results
]);</code></pre>
            </div>
        </div>

        <!-- Select2 AJAX -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Select2 with AJAX Search</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// JavaScript
$('#patientSelect').select2({
    theme: 'bootstrap-5',
    placeholder: 'Search patient...',
    allowClear: true,
    minimumInputLength: 2,
    ajax: {
        url: 'ajax/search_patients.php',
        dataType: 'json',
        delay: 300,
        data: function(params) {
            return {
                search: params.term,
                page: params.page || 1
            };
        },
        processResults: function(data, params) {
            params.page = params.page || 1;
            return {
                results: data.results,
                pagination: {
                    more: data.pagination.more
                }
            };
        }
    }
});

// PHP (ajax/search_patients.php)
$search = $_GET['search'] ?? '';
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$sql = "SELECT id, CONCAT(first_name, ' ', last_name) as text 
        FROM patients 
        WHERE first_name LIKE ? OR last_name LIKE ? 
        LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
$stmt->execute(["%$search%", "%$search%", $limit + 1, $offset]);
$results = $stmt->fetchAll();

$hasMore = count($results) > $limit;
if ($hasMore) array_pop($results);

echo json_encode([
    'results' => $results,
    'pagination' => ['more' => $hasMore]
]);</code></pre>
            </div>
        </div>

        <!-- Modal Form Pattern -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Modal Form (Add/Edit)</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Open modal for Add
$('#btnAdd').click(function() {
    $('#modalForm')[0].reset();
    $('#modalForm').attr('action', 'ajax/add.php');
    $('#modalTitle').text('Add New Item');
    $('#itemModal').modal('show');
});

// Open modal for Edit
$(document).on('click', '.btn-edit', function() {
    var id = $(this).data('id');
    
    // Load data
    $.get('ajax/get_item.php', { id: id }, function(data) {
        $('#modalForm').attr('action', 'ajax/edit.php');
        $('#modalTitle').text('Edit Item');
        $('#item_id').val(data.id);
        $('#item_name').val(data.name);
        $('#item_status').val(data.status);
        $('#itemModal').modal('show');
    }, 'json');
});

// Submit modal form
$('#modalForm').on('submit', function(e) {
    e.preventDefault();
    var $btn = $(this).find('button[type="submit"]');
    
    $btn.prop('disabled', true).html('&lt;span class="spinner-border spinner-border-sm"&gt;&lt;/span&gt;');
    
    $.ajax({
        url: $(this).attr('action'),
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#itemModal').modal('hide');
                Swal.fire('Success!', response.message, 'success');
                table.ajax.reload(); // Reload DataTable
            } else {
                Swal.fire('Error!', response.message, 'error');
            }
        },
        complete: function() {
            $btn.prop('disabled', false).html('Save');
        }
    });
});</code></pre>
            </div>
        </div>

        <!-- PHP AJAX Handler -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">PHP AJAX Handler Template</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>&lt;?php
// ajax/save.php
require_once '../../includes/initial.php';

header('Content-Type: application/json');

try {
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    // Get and validate input
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($name)) {
        throw new Exception('Name is required');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email address');
    }
    
    // Insert/Update database
    $stmt = $conn->prepare("INSERT INTO users (name, email) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $email);
    
    if (!$stmt->execute()) {
        throw new Exception('Database error: ' . $stmt->error);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Saved successfully',
        'id' => $stmt->insert_id
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}</code></pre>
            </div>
        </div>

        <!-- Status Toggle -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Status Toggle Pattern</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Toggle status with Bootstrap Toggle
$(document).on('change', '.status-toggle', function() {
    var $toggle = $(this);
    var id = $toggle.data('id');
    var status = $toggle.prop('checked') ? 1 : 0;
    
    $.ajax({
        url: 'ajax/toggle_status.php',
        type: 'POST',
        data: { id: id, status: status },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $.notify({ message: 'Status updated' }, { type: 'success' });
            } else {
                // Revert toggle on error
                $toggle.prop('checked', !status);
                $.notify({ message: response.message }, { type: 'danger' });
            }
        },
        error: function() {
            $toggle.prop('checked', !status);
            $.notify({ message: 'Error updating status' }, { type: 'danger' });
        }
    });
});

// HTML
&lt;input type="checkbox" class="status-toggle" data-id="123" 
       data-toggle="toggle" data-size="sm" 
       data-on="Active" data-off="Inactive" checked&gt;</code></pre>
            </div>
        </div>

        <!-- Dependent Dropdowns -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Dependent/Cascading Dropdowns</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// When parent dropdown changes, load child options
$('#province').on('change', function() {
    var provinceId = $(this).val();
    var $district = $('#district');
    
    if (!provinceId) {
        $district.html('&lt;option value=""&gt;Select Province First&lt;/option&gt;').prop('disabled', true);
        return;
    }
    
    $district.html('&lt;option value=""&gt;Loading...&lt;/option&gt;').prop('disabled', true);
    
    $.ajax({
        url: 'ajax/get_districts.php',
        type: 'GET',
        data: { province_id: provinceId },
        dataType: 'json',
        success: function(data) {
            var options = '&lt;option value=""&gt;Select District&lt;/option&gt;';
            $.each(data, function(i, item) {
                options += '&lt;option value="' + item.id + '"&gt;' + item.name + '&lt;/option&gt;';
            });
            $district.html(options).prop('disabled', false);
            
            // Trigger Select2 refresh if using Select2
            if ($district.hasClass('select2-hidden-accessible')) {
                $district.trigger('change.select2');
            }
        }
    });
});

// With Select2
$('#province').on('select2:select', function() {
    // Same logic
});</code></pre>
            </div>
        </div>

        <!-- Print Pattern -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Print Content</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Print specific content
function printContent(elementId) {
    var content = document.getElementById(elementId).innerHTML;
    var printWindow = window.open('', '_blank');
    
    printWindow.document.write('&lt;!DOCTYPE html&gt;');
    printWindow.document.write('&lt;html&gt;&lt;head&gt;&lt;title&gt;Print&lt;/title&gt;');
    printWindow.document.write('&lt;link rel="stylesheet" href="assets/css/bootstrap.min.css"&gt;');
    printWindow.document.write('&lt;style&gt;@media print { .no-print { display: none; } }&lt;/style&gt;');
    printWindow.document.write('&lt;/head&gt;&lt;body&gt;');
    printWindow.document.write(content);
    printWindow.document.write('&lt;/body&gt;&lt;/html&gt;');
    
    printWindow.document.close();
    printWindow.onload = function() {
        printWindow.print();
        printWindow.close();
    };
}

// HTML
&lt;button onclick="printContent('invoice-content')" class="btn btn-info"&gt;
    &lt;i class="fas fa-print"&gt;&lt;/i&gt; Print
&lt;/button&gt;

&lt;div id="invoice-content"&gt;
    &lt;!-- Content to print --&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Export to Excel -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Export Table to Excel</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Using DataTables Buttons
$('#dataTable').DataTable({
    dom: 'Bfrtip',
    buttons: [
        {
            extend: 'excel',
            text: '&lt;i class="fas fa-file-excel"&gt;&lt;/i&gt; Excel',
            className: 'btn btn-success btn-sm',
            exportOptions: {
                columns: ':not(.no-export)' // Exclude columns with class 'no-export'
            }
        },
        {
            extend: 'pdf',
            text: '&lt;i class="fas fa-file-pdf"&gt;&lt;/i&gt; PDF',
            className: 'btn btn-danger btn-sm'
        },
        {
            extend: 'print',
            text: '&lt;i class="fas fa-print"&gt;&lt;/i&gt; Print',
            className: 'btn btn-info btn-sm'
        }
    ]
});

// PHP Export (for large data)
// export.php
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="export_' . date('Y-m-d') . '.xls"');

echo "&lt;table border='1'&gt;";
echo "&lt;tr&gt;&lt;th&gt;ID&lt;/th&gt;&lt;th&gt;Name&lt;/th&gt;&lt;th&gt;Email&lt;/th&gt;&lt;/tr&gt;";
while ($row = $result->fetch_assoc()) {
    echo "&lt;tr&gt;&lt;td&gt;{$row['id']}&lt;/td&gt;&lt;td&gt;{$row['name']}&lt;/td&gt;&lt;td&gt;{$row['email']}&lt;/td&gt;&lt;/tr&gt;";
}
echo "&lt;/table&gt;";</code></pre>
            </div>
        </div>

        <!-- Form Validation -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">jQuery Validate Setup</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Initialize jQuery Validate
$('#myForm').validate({
    rules: {
        name: {
            required: true,
            minlength: 2
        },
        email: {
            required: true,
            email: true
        },
        phone: {
            required: true,
            digits: true,
            minlength: 10,
            maxlength: 10
        },
        password: {
            required: true,
            minlength: 8
        },
        confirm_password: {
            required: true,
            equalTo: '#password'
        }
    },
    messages: {
        name: {
            required: 'Please enter name',
            minlength: 'Name must be at least 2 characters'
        },
        email: {
            required: 'Please enter email',
            email: 'Please enter valid email'
        }
    },
    errorElement: 'span',
    errorClass: 'text-danger small',
    errorPlacement: function(error, element) {
        error.insertAfter(element);
    },
    highlight: function(element) {
        $(element).addClass('is-invalid');
    },
    unhighlight: function(element) {
        $(element).removeClass('is-invalid');
    },
    submitHandler: function(form) {
        // Form is valid, submit via AJAX
        // $(form).submit();
    }
});</code></pre>
            </div>
        </div>

        <!-- Page Header Template -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Standard Page Header</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>&lt;div class="page-header"&gt;
    &lt;h3 class="fw-bold mb-3"&gt;Page Title&lt;/h3&gt;
    &lt;ul class="breadcrumbs mb-3"&gt;
        &lt;li class="nav-home"&gt;
            &lt;a href="dashboard.php"&gt;&lt;i class="icon-home"&gt;&lt;/i&gt;&lt;/a&gt;
        &lt;/li&gt;
        &lt;li class="separator"&gt;&lt;i class="icon-arrow-right"&gt;&lt;/i&gt;&lt;/li&gt;
        &lt;li class="nav-item"&gt;&lt;a href="list.php"&gt;Module&lt;/a&gt;&lt;/li&gt;
        &lt;li class="separator"&gt;&lt;i class="icon-arrow-right"&gt;&lt;/i&gt;&lt;/li&gt;
        &lt;li class="nav-item"&gt;&lt;a href="#"&gt;Current Page&lt;/a&gt;&lt;/li&gt;
    &lt;/ul&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- Card with Actions -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Card with Header Actions</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>&lt;div class="card"&gt;
    &lt;div class="card-header"&gt;
        &lt;div class="d-flex justify-content-between align-items-center"&gt;
            &lt;h4 class="card-title mb-0"&gt;Card Title&lt;/h4&gt;
            &lt;div&gt;
                &lt;button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addModal"&gt;
                    &lt;i class="fas fa-plus"&gt;&lt;/i&gt; Add New
                &lt;/button&gt;
                &lt;button class="btn btn-success btn-sm"&gt;
                    &lt;i class="fas fa-file-excel"&gt;&lt;/i&gt; Export
                &lt;/button&gt;
            &lt;/div&gt;
        &lt;/div&gt;
    &lt;/div&gt;
    &lt;div class="card-body"&gt;
        &lt;!-- Content --&gt;
    &lt;/div&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

