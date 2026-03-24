<?php
/**
 * UI Components - Modals & Dialogs
 */
$pageTitle = "Modals & Dialogs";
require_once '../includes/initial.php';
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h3 class="fw-bold mb-3">Modals & Dialogs</h3>
            <ul class="breadcrumbs mb-3">
                <li class="nav-home"><a href="../admin/dashboard.php"><i class="icon-home"></i></a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="index.php">Components</a></li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item"><a href="#">Modals</a></li>
            </ul>
        </div>

        <!-- Bootstrap Modal -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Bootstrap Modals</h4>
            </div>
            <div class="card-body">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#basicModal">
                    Basic Modal
                </button>
                <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#largeModal">
                    Large Modal
                </button>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#smallModal">
                    Small Modal
                </button>
                <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#centeredModal">
                    Vertically Centered
                </button>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#scrollModal">
                    Scrollable Content
                </button>
                
                <pre class="bg-light p-3 rounded mt-4"><code>&lt;!-- Button trigger --&gt;
&lt;button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#myModal"&gt;
    Open Modal
&lt;/button&gt;

&lt;!-- Modal Structure --&gt;
&lt;div class="modal fade" id="myModal" tabindex="-1"&gt;
    &lt;div class="modal-dialog"&gt;
        &lt;div class="modal-content"&gt;
            &lt;div class="modal-header"&gt;
                &lt;h5 class="modal-title"&gt;Modal Title&lt;/h5&gt;
                &lt;button type="button" class="btn-close" data-bs-dismiss="modal"&gt;&lt;/button&gt;
            &lt;/div&gt;
            &lt;div class="modal-body"&gt;
                Content here...
            &lt;/div&gt;
            &lt;div class="modal-footer"&gt;
                &lt;button type="button" class="btn btn-secondary" data-bs-dismiss="modal"&gt;Close&lt;/button&gt;
                &lt;button type="button" class="btn btn-primary"&gt;Save&lt;/button&gt;
            &lt;/div&gt;
        &lt;/div&gt;
    &lt;/div&gt;
&lt;/div&gt;

&lt;!-- Size variations --&gt;
&lt;div class="modal-dialog modal-lg"&gt; &lt;!-- Large --&gt;
&lt;div class="modal-dialog modal-sm"&gt; &lt;!-- Small --&gt;
&lt;div class="modal-dialog modal-xl"&gt; &lt;!-- Extra Large --&gt;
&lt;div class="modal-dialog modal-dialog-centered"&gt; &lt;!-- Centered --&gt;
&lt;div class="modal-dialog modal-dialog-scrollable"&gt; &lt;!-- Scrollable --&gt;</code></pre>
            </div>
        </div>

        <!-- Modal with Form -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Modal with Form</h4>
            </div>
            <div class="card-body">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#formModal">
                    Open Form Modal
                </button>
                
                <pre class="bg-light p-3 rounded mt-4"><code>&lt;div class="modal fade" id="formModal" tabindex="-1"&gt;
    &lt;div class="modal-dialog"&gt;
        &lt;div class="modal-content"&gt;
            &lt;form id="modalForm"&gt;
                &lt;div class="modal-header"&gt;
                    &lt;h5 class="modal-title"&gt;Add New Item&lt;/h5&gt;
                    &lt;button type="button" class="btn-close" data-bs-dismiss="modal"&gt;&lt;/button&gt;
                &lt;/div&gt;
                &lt;div class="modal-body"&gt;
                    &lt;div class="form-group"&gt;
                        &lt;label&gt;Name&lt;/label&gt;
                        &lt;input type="text" class="form-control" name="name" required&gt;
                    &lt;/div&gt;
                &lt;/div&gt;
                &lt;div class="modal-footer"&gt;
                    &lt;button type="button" class="btn btn-secondary" data-bs-dismiss="modal"&gt;Cancel&lt;/button&gt;
                    &lt;button type="submit" class="btn btn-primary"&gt;Save&lt;/button&gt;
                &lt;/div&gt;
            &lt;/form&gt;
        &lt;/div&gt;
    &lt;/div&gt;
&lt;/div&gt;</code></pre>
            </div>
        </div>

        <!-- SweetAlert -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">SweetAlert Dialogs</h4>
                <p class="text-muted mb-0">Beautiful replacement for JavaScript's alert/confirm/prompt</p>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-primary btn-block w-100" onclick="showBasicAlert()">Basic Alert</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-success btn-block w-100" onclick="showSuccessAlert()">Success Alert</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-danger btn-block w-100" onclick="showErrorAlert()">Error Alert</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-warning btn-block w-100" onclick="showWarningAlert()">Warning Alert</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-info btn-block w-100" onclick="showInfoAlert()">Info Alert</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-secondary btn-block w-100" onclick="showConfirmAlert()">Confirm Dialog</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-dark btn-block w-100" onclick="showDeleteConfirm()">Delete Confirm</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-primary btn-block w-100" onclick="showInputAlert()">Input Dialog</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-info btn-block w-100" onclick="showLoadingAlert()">Loading State</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-success btn-block w-100" onclick="showAutoClose()">Auto Close (3s)</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-warning btn-block w-100" onclick="showHtmlContent()">HTML Content</button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-danger btn-block w-100" onclick="showCustomButtons()">Custom Buttons</button>
                    </div>
                </div>
                
                <pre class="bg-light p-3 rounded mt-4"><code>// Basic Alert
swal("Hello!", "This is a basic alert.", "info");

// Success Alert
swal("Success!", "Record saved successfully!", "success");

// Error Alert
swal("Error!", "Something went wrong!", "error");

// Warning Alert
swal("Warning!", "Are you sure about this?", "warning");

// Confirm Dialog
swal({
    title: "Are you sure?",
    text: "You won't be able to revert this!",
    icon: "warning",
    buttons: ["Cancel", "Yes, delete it!"],
    dangerMode: true,
}).then((willDelete) => {
    if (willDelete) {
        // Perform delete action
        swal("Deleted!", "The record has been deleted.", "success");
    }
});

// Delete Confirmation Pattern (Commonly used)
function deleteRecord(id) {
    swal({
        title: "Delete Record?",
        text: "This action cannot be undone!",
        icon: "warning",
        buttons: {
            cancel: "Cancel",
            confirm: {
                text: "Delete",
                className: "btn-danger"
            }
        },
        dangerMode: true,
    }).then((confirm) => {
        if (confirm) {
            $.ajax({
                url: 'ajax/delete.php',
                type: 'POST',
                data: { id: id },
                success: function(response) {
                    swal("Deleted!", "Record deleted successfully.", "success");
                    // Reload table or page
                    location.reload();
                },
                error: function() {
                    swal("Error!", "Failed to delete record.", "error");
                }
            });
        }
    });
}

// Input Dialog
swal({
    text: "Enter your name:",
    content: "input",
    button: {
        text: "Submit",
        closeModal: false,
    },
}).then(name => {
    if (!name) throw null;
    swal("Hello " + name + "!");
});

// Auto-close after timer
swal({
    title: "Auto close!",
    text: "This will close in 3 seconds.",
    timer: 3000,
    buttons: false
});

// With custom HTML
swal({
    title: "Custom Content",
    content: {
        element: "div",
        attributes: {
            innerHTML: "&lt;p&gt;Custom &lt;strong&gt;HTML&lt;/strong&gt; content&lt;/p&gt;"
        }
    }
});</code></pre>
            </div>
        </div>

        <!-- Common Patterns -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Common SweetAlert Patterns in This Project</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// 1. Form Submission Success
$('#myForm').on('submit', function(e) {
    e.preventDefault();
    $.ajax({
        url: 'ajax/save.php',
        type: 'POST',
        data: $(this).serialize(),
        success: function(response) {
            if (response.success) {
                swal("Success!", response.message, "success").then(() => {
                    $('#myModal').modal('hide');
                    location.reload(); // or table.ajax.reload()
                });
            } else {
                swal("Error!", response.message, "error");
            }
        },
        error: function() {
            swal("Error!", "Server error. Please try again.", "error");
        }
    });
});

// 2. Delete with AJAX
function deleteItem(id, name) {
    swal({
        title: "Delete " + name + "?",
        text: "This action cannot be undone!",
        icon: "warning",
        buttons: ["Cancel", "Delete"],
        dangerMode: true,
    }).then((willDelete) => {
        if (willDelete) {
            $.post('ajax/delete.php', { id: id }, function(response) {
                if (response.success) {
                    swal("Deleted!", response.message, "success");
                    $('#row-' + id).fadeOut();
                } else {
                    swal("Error!", response.message, "error");
                }
            }, 'json');
        }
    });
}

// 3. Status Toggle
function toggleStatus(id, currentStatus) {
    var newStatus = currentStatus === 'active' ? 'inactive' : 'active';
    var action = newStatus === 'active' ? 'activate' : 'deactivate';
    
    swal({
        title: "Change Status?",
        text: "This will " + action + " the record.",
        icon: "info",
        buttons: ["Cancel", "Confirm"],
    }).then((confirm) => {
        if (confirm) {
            $.post('ajax/toggle_status.php', { id: id, status: newStatus }, function(response) {
                if (response.success) {
                    swal("Updated!", "Status changed successfully.", "success");
                    location.reload();
                }
            }, 'json');
        }
    });
}</code></pre>
            </div>
        </div>

        <!-- JavaScript Control of Modals -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">JavaScript Control of Modals</h4>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded"><code>// Open modal via JavaScript
var myModal = new bootstrap.Modal(document.getElementById('myModal'));
myModal.show();

// Or with jQuery
$('#myModal').modal('show');

// Close modal
$('#myModal').modal('hide');

// Toggle modal
$('#myModal').modal('toggle');

// Events
$('#myModal').on('show.bs.modal', function(e) {
    console.log('Modal is about to show');
});

$('#myModal').on('shown.bs.modal', function(e) {
    console.log('Modal is now visible');
    // Focus first input
    $(this).find('input:first').focus();
});

$('#myModal').on('hide.bs.modal', function(e) {
    console.log('Modal is about to hide');
});

$('#myModal').on('hidden.bs.modal', function(e) {
    console.log('Modal is now hidden');
    // Reset form
    $(this).find('form')[0].reset();
});

// Pass data to modal
$('#editBtn').on('click', function() {
    var id = $(this).data('id');
    var name = $(this).data('name');
    
    $('#editModal').find('#edit_id').val(id);
    $('#editModal').find('#edit_name').val(name);
    $('#editModal').modal('show');
});</code></pre>
            </div>
        </div>

    </div>
</div>

<!-- Basic Modal -->
<div class="modal fade" id="basicModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Basic Modal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>This is a basic modal dialog. Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary">Save changes</button>
            </div>
        </div>
    </div>
</div>

<!-- Large Modal -->
<div class="modal fade" id="largeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Large Modal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>This is a large modal. Use <code>modal-lg</code> class.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Small Modal -->
<div class="modal fade" id="smallModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Small Modal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Small modal with <code>modal-sm</code> class.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Centered Modal -->
<div class="modal fade" id="centeredModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Vertically Centered</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>This modal is vertically centered using <code>modal-dialog-centered</code>.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Scrollable Modal -->
<div class="modal fade" id="scrollModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Scrollable Content</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>This is a scrollable modal using <code>modal-dialog-scrollable</code>.</p>
                <?php for($i=0; $i<20; $i++): ?>
                <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p>
                <?php endfor; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Form Modal -->
<div class="modal fade" id="formModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="modalForm">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" name="email">
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <select class="form-select" name="department">
                            <option value="">Select...</option>
                            <option value="1">Cardiology</option>
                            <option value="2">Neurology</option>
                            <option value="3">Pediatrics</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// SweetAlert Functions
function showBasicAlert() {
    swal("Hello!", "This is a basic alert message.", "info");
}

function showSuccessAlert() {
    swal("Success!", "Your action was completed successfully!", "success");
}

function showErrorAlert() {
    swal("Error!", "Something went wrong. Please try again.", "error");
}

function showWarningAlert() {
    swal("Warning!", "Please proceed with caution.", "warning");
}

function showInfoAlert() {
    swal({
        title: "Information",
        text: "Here is some helpful information for you.",
        icon: "info",
        button: "Got it!"
    });
}

function showConfirmAlert() {
    swal({
        title: "Are you sure?",
        text: "Do you want to proceed with this action?",
        icon: "warning",
        buttons: ["Cancel", "Yes, proceed!"],
    }).then((willProceed) => {
        if (willProceed) {
            swal("Done!", "Action completed successfully!", "success");
        } else {
            swal("Cancelled", "Action was cancelled.", "info");
        }
    });
}

function showDeleteConfirm() {
    swal({
        title: "Delete Record?",
        text: "This action cannot be undone!",
        icon: "warning",
        buttons: {
            cancel: {
                text: "Cancel",
                value: false,
                visible: true,
            },
            confirm: {
                text: "Delete",
                value: true,
            }
        },
        dangerMode: true,
    }).then((willDelete) => {
        if (willDelete) {
            swal("Deleted!", "The record has been deleted.", "success");
        }
    });
}

function showInputAlert() {
    swal({
        text: "Enter your email address:",
        content: "input",
        button: {
            text: "Submit",
            closeModal: false,
        },
    }).then((value) => {
        if (value) {
            swal("Submitted!", "Email: " + value, "success");
        } else {
            swal.close();
        }
    });
}

function showLoadingAlert() {
    swal({
        title: "Processing...",
        text: "Please wait while we process your request.",
        icon: "info",
        buttons: false,
        closeOnClickOutside: false,
        closeOnEsc: false,
    });
    
    // Simulate async operation
    setTimeout(function() {
        swal("Done!", "Processing complete!", "success");
    }, 2000);
}

function showAutoClose() {
    swal({
        title: "Auto Close",
        text: "This alert will close automatically in 3 seconds.",
        icon: "info",
        timer: 3000,
        buttons: false
    });
}

function showHtmlContent() {
    var div = document.createElement("div");
    div.innerHTML = "<p>This is <strong>HTML</strong> content!</p><p class='text-danger'>With colored text.</p>";
    
    swal({
        title: "HTML Content",
        content: div,
        icon: "info"
    });
}

function showCustomButtons() {
    swal({
        title: "Choose an option",
        text: "What would you like to do?",
        icon: "info",
        buttons: {
            cancel: "Cancel",
            edit: {
                text: "Edit",
                value: "edit",
            },
            delete: {
                text: "Delete",
                value: "delete",
                className: "btn-danger"
            }
        },
    }).then((value) => {
        switch (value) {
            case "edit":
                swal("You chose to edit!");
                break;
            case "delete":
                swal("You chose to delete!");
                break;
            default:
                swal("Cancelled");
        }
    });
}

// Form Modal reset on close
$('#formModal').on('hidden.bs.modal', function() {
    $(this).find('form')[0].reset();
});
</script>

