<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        if (isset($_POST['template_id']) && $_POST['template_id']) {
            // Update existing template
            $stmt = $pdo->prepare("
                UPDATE email_templates 
                SET subject = ?, body = ?, variables = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['subject'],
                $_POST['body'],
                $_POST['variables'],
                $_POST['template_id']
            ]);
            $_SESSION['success_message'] = "Email template updated successfully!";
        } else {
            // Create new template
            $stmt = $pdo->prepare("
                INSERT INTO email_templates (name, subject, body, variables, created_at, updated_at) 
                VALUES (?, ?, ?, ?, NOW(), NOW())
            ");
            $stmt->execute([
                $_POST['name'],
                $_POST['subject'],
                $_POST['body'],
                $_POST['variables']
            ]);
            $_SESSION['success_message'] = "Email template created successfully!";
        }
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error saving template: " . $e->getMessage();
    }
    
    header('Location: email-templates.php');
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("DELETE FROM email_templates WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $_SESSION['success_message'] = "Email template deleted successfully!";
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error deleting template: " . $e->getMessage();
    }
    header('Location: email-templates.php');
    exit;
}

// Fetch templates
$templates = [];
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query("SELECT * FROM email_templates ORDER BY name");
    $templates = $stmt->fetchAll();
} catch (Exception $e) {
    $error_message = "Error loading templates: " . $e->getMessage();
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
if ($success_message) unset($_SESSION['success_message']);
if ($error_message) unset($_SESSION['error_message']);
?>
<div class="page-header">
                        <h3 class="fw-bold mb-3">
                            <i class="fas fa-file-alt me-2 text-primary"></i>Email Templates
                        </h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="<?php echo url('dashboard.php'); ?>">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Administration</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Email Templates</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Messages -->
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-triangle me-2"></i>Error!</strong> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-8">
                            <!-- Templates List -->
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">
                                            <i class="fas fa-list me-2"></i>Email Templates
                                        </h4>
                                        <div class="ms-auto">
                                            <button class="btn btn-primary btn-sm" onclick="newTemplate()">
                                                <i class="fas fa-plus me-1"></i>New Template
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Template Name</th>
                                                    <th>Subject</th>
                                                    <th>Variables</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($templates)): ?>
                                                <tr>
                                                    <td colspan="4" class="text-center py-4">
                                                        <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                                                        <h5 class="text-muted">No email templates found</h5>
                                                        <p class="text-muted">Create your first email template to get started</p>
                                                        <button class="btn btn-primary" onclick="newTemplate()">
                                                            <i class="fas fa-plus me-2"></i>Create First Template
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php else: ?>
                                                <?php foreach ($templates as $template): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($template['name']); ?></strong>
                                                    </td>
                                                    <td><?php echo htmlspecialchars(substr($template['subject'], 0, 50)); ?>...</td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <?php 
                                                            $vars = explode(',', $template['variables']);
                                                            echo count($vars) . ' variables';
                                                            ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-info btn-sm" onclick="editTemplate(<?php echo $template['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-warning btn-sm" onclick="previewTemplate(<?php echo $template['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-danger btn-sm" onclick="deleteTemplate(<?php echo $template['id']; ?>, '<?php echo htmlspecialchars($template['name']); ?>')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <!-- Template Editor -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title" id="editorTitle">
                                        <i class="fas fa-edit me-2"></i>Template Editor
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST" id="templateForm">
                                        <input type="hidden" id="template_id" name="template_id">
                                        
                                        <div class="form-group">
                                            <label for="name">Template Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="name" name="name" required>
                                        </div>

                                        <div class="form-group">
                                            <label for="subject">Email Subject <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="subject" name="subject" required>
                                            <small class="text-muted">Use {{variable_name}} for dynamic content</small>
                                        </div>

                                        <div class="form-group">
                                            <label for="body">Email Body <span class="text-danger">*</span></label>
                                            <textarea class="form-control" id="body" name="body" rows="8" required></textarea>
                                            <small class="text-muted">HTML supported. Use {{variable_name}} for dynamic content</small>
                                        </div>

                                        <div class="form-group">
                                            <label for="variables">Available Variables</label>
                                            <textarea class="form-control" id="variables" name="variables" rows="3" 
                                                      placeholder="variable1,variable2,variable3"></textarea>
                                            <small class="text-muted">Comma-separated list of variables this template uses</small>
                                        </div>

                                        <div class="form-group mt-3">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Save Template
                                            </button>
                                            <button type="button" class="btn btn-secondary ms-2" onclick="clearForm()">
                                                <i class="fas fa-times me-2"></i>Cancel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Available Variables Help -->
                            <div class="card mt-3">
                                <div class="card-header">
                                    <h5 class="card-title">
                                        <i class="fas fa-info-circle me-2"></i>Common Variables
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <small>
                                        <strong>Breakdown Notifications:</strong><br>
                                        {{breakdown_id}}, {{equipment_name}}, {{equipment_id}}, {{department}}, {{severity}}, {{issue_description}}, {{reported_by}}, {{reported_date}}, {{location}}, {{hospital_name}}, {{view_url}}
                                        
                                        <hr>
                                        
                                        <strong>General:</strong><br>
                                        {{user_name}}, {{date}}, {{time}}, {{hospital_name}}, {{contact_email}}
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
<script>
        const templates = <?php echo json_encode($templates); ?>;

        function newTemplate() {
            clearForm();
            document.getElementById('editorTitle').innerHTML = '<i class="fas fa-plus me-2"></i>New Template';
        }

        function editTemplate(id) {
            const template = templates.find(t => t.id == id);
            if (template) {
                document.getElementById('template_id').value = template.id;
                document.getElementById('name').value = template.name;
                document.getElementById('subject').value = template.subject;
                document.getElementById('body').value = template.body;
                document.getElementById('variables').value = template.variables;
                document.getElementById('editorTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit: ' + template.name;
            }
        }

        function clearForm() {
            document.getElementById('templateForm').reset();
            document.getElementById('template_id').value = '';
            document.getElementById('editorTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Template Editor';
        }

        function deleteTemplate(id, name) {
            if (confirm('Are you sure you want to delete the template "' + name + '"?')) {
                window.location.href = 'email-templates.php?delete=' + id;
            }
        }

        function previewTemplate(id) {
            const template = templates.find(t => t.id == id);
            if (template) {
                const previewWindow = window.open('', '_blank', 'width=800,height=600');
                previewWindow.document.write(`
                    <html>
                    <head>
                        <title>Email Template Preview: ${template.name}</title>
                        <style>
                            body { font-family: Arial, sans-serif; margin: 20px; }
                            .header { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
                            .content { border: 1px solid #ddd; padding: 20px; border-radius: 5px; }
                        </style>
                    </head>
                    <body>
                        <div class="header">
                            <h2>Template: ${template.name}</h2>
                            <p><strong>Subject:</strong> ${template.subject}</p>
                            <p><small>Variables: ${template.variables}</small></p>
                        </div>
                        <div class="content">
                            ${template.body}
                        </div>
                    </body>
                    </html>
                `);
            }
        }
</script>