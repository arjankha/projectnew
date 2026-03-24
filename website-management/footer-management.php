<?php
include '../includes/initial.php';

// Check permission
$hasAccess = false;

// Check if user has specific permission
if (hasPermission('website.access')) {
    $hasAccess = true;
}

// Fallback: Check if user is admin
if (!$hasAccess && isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    if ((isset($_SESSION['role_ids']) && in_array(1, $_SESSION['role_ids'])) || 
        (isset($_SESSION['username']) && $_SESSION['username'] === 'admin')) {
        $hasAccess = true;
    }
}

if (!$hasAccess) {
    header('Location: ' . url('403.php'));
    exit;
}

$pdo = getDatabaseConnection();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    try {
        if ($_POST['action'] === 'get_footer_sections') {
            $stmt = $pdo->query("SELECT * FROM website_content_sections WHERE identifier LIKE 'footer_%' ORDER BY identifier ASC");
            $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $sections]);
            
        } elseif ($_POST['action'] === 'save_footer_section') {
            // Check if section exists
            $check_stmt = $pdo->prepare("SELECT id FROM website_content_sections WHERE identifier = ?");
            $check_stmt->execute([$_POST['identifier']]);
            $existing = $check_stmt->fetch();
            
            if ($existing) {
                $stmt = $pdo->prepare("
                    UPDATE website_content_sections 
                    SET name = ?, content = ?, content_type = ?, status = ?, updated_at = NOW() 
                    WHERE identifier = ?
                ");
                $result = $stmt->execute([
                    $_POST['name'],
                    $_POST['content'],
                    $_POST['content_type'],
                    $_POST['status'],
                    $_POST['identifier']
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO website_content_sections (name, identifier, content, content_type, status, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                ");
                $result = $stmt->execute([
                    $_POST['name'],
                    $_POST['identifier'],
                    $_POST['content'],
                    $_POST['content_type'],
                    $_POST['status']
                ]);
            }
            
            echo json_encode([
                'success' => $result, 
                'message' => $result ? 'Footer section saved successfully!' : 'Failed to save footer section'
            ]);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Initialize default footer sections if they don't exist
$default_footer_sections = [
    [
        'name' => 'Footer - About Hospital',
        'identifier' => 'footer_about',
        'content' => 'Providing quality healthcare services with compassion and excellence for over 20 years.',
        'content_type' => 'html'
    ],
    [
        'name' => 'Footer - Contact Address',
        'identifier' => 'footer_address',
        'content' => '123 Medical Avenue, Healthcare City, Nepal',
        'content_type' => 'text'
    ],
    [
        'name' => 'Footer - Phone',
        'identifier' => 'footer_phone',
        'content' => '+977-1-234567',
        'content_type' => 'text'
    ],
    [
        'name' => 'Footer - Email',
        'identifier' => 'footer_email',
        'content' => 'info@medicalcenter.com',
        'content_type' => 'text'
    ],
    [
        'name' => 'Footer - Working Hours',
        'identifier' => 'footer_hours',
        'content' => 'Mon-Fri: 8AM-8PM | Sat: 8AM-6PM | Sun: 10AM-4PM',
        'content_type' => 'text'
    ],
    [
        'name' => 'Footer - Quick Links',
        'identifier' => 'footer_quick_links',
        'content' => '<ul><li><a href="/about">About Us</a></li><li><a href="#services">Services</a></li><li><a href="#doctors">Doctors</a></li><li><a href="/contact-us">Contact</a></li></ul>',
        'content_type' => 'html'
    ],
    [
        'name' => 'Footer - Copyright Text',
        'identifier' => 'footer_copyright',
        'content' => '© ' . date('Y') . ' Medical Center. All rights reserved.',
        'content_type' => 'text'
    ],
    [
        'name' => 'Footer - Social Media',
        'identifier' => 'footer_social',
        'content' => '<div class="social-links"><a href="#" class="facebook"><i class="fab fa-facebook"></i></a><a href="#" class="twitter"><i class="fab fa-twitter"></i></a><a href="#" class="linkedin"><i class="fab fa-linkedin"></i></a></div>',
        'content_type' => 'html'
    ]
];

foreach ($default_footer_sections as $section) {
    try {
        $check_stmt = $pdo->prepare("SELECT id FROM website_content_sections WHERE identifier = ?");
        $check_stmt->execute([$section['identifier']]);
        if (!$check_stmt->fetch()) {
            $stmt = $pdo->prepare("
                INSERT INTO website_content_sections (name, identifier, content, content_type, status, created_at, updated_at) 
                VALUES (?, ?, ?, ?, 'active', NOW(), NOW())
            ");
            $stmt->execute([
                $section['name'],
                $section['identifier'],
                $section['content'],
                $section['content_type']
            ]);
        }
    } catch (Exception $e) {
        // Continue even if initialization fails
    }
}

// Set page title
$pageTitle = "Footer Management";
?>
    <!-- Include TinyMCE for rich text editing -->
    <script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    <style>
        .footer-section {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
        }
        .footer-preview {
            background: #2c3e50;
            color: white;
            padding: 30px 0;
            margin-top: 20px;
        }
        .footer-preview a {
            color: #3498db;
        }
        .footer-preview a:hover {
            color: #ffffff;
        }
    </style>

    <div class="page-header">
        <h3 class="fw-bold mb-3">Footer Management</h3>
        <ul class="breadcrumbs mb-3">
            <li class="nav-home">
                <a href="<?php echo url('dashboard.php'); ?>"><i class="icon-home"></i></a>
            </li>
            <li class="separator"><i class="icon-arrow-right"></i></li>
            <li class="nav-item">
                <a href="index.php">Website Management</a>
            </li>
            <li class="separator"><i class="icon-arrow-right"></i></li>
            <li class="nav-item">Footer Management</li>
        </ul>
    </div>

    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="fas fa-layer-group me-2"></i>Footer Management</h4>
                        <div>
                            <button type="button" class="btn btn-success" onclick="saveAllFooterSections()">
                                <i class="fas fa-save"></i> Save All Changes
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h5>Footer Sections</h5>
                                <div id="footer-sections">
                                    <!-- Footer sections will be loaded here -->
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="sticky-top" style="top: 20px;">
                                    <h5>Live Preview</h5>
                                    <div id="footer-preview-container">
                                        <!-- Footer preview will be shown here -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Preview -->
        <div class="footer-preview" id="footer-live-preview">
            <div class="container">
                <div class="row">
                    <div class="col-md-4">
                        <h5>About Hospital</h5>
                        <div id="preview-footer-about">Loading...</div>
                    </div>
                    <div class="col-md-4">
                        <h5>Contact Info</h5>
                        <div id="preview-footer-contact">Loading...</div>
                    </div>
                    <div class="col-md-4">
                        <h5>Quick Links</h5>
                        <div id="preview-footer-links">Loading...</div>
                    </div>
                </div>
                <hr class="my-4">
                <div class="row">
                    <div class="col-md-6">
                        <div id="preview-footer-copyright">Loading...</div>
                    </div>
                    <div class="col-md-6 text-end">
                        <div id="preview-footer-social">Loading...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let footerSections = [];

        document.addEventListener('DOMContentLoaded', function() {
            loadFooterSections();
            initializeTinyMCE();
        });

        function initializeTinyMCE() {
            tinymce.init({
                selector: '.footer-rich-editor',
                height: 150,
                menubar: false,
                plugins: 'advlist autolink lists link charmap preview anchor searchreplace visualblocks code help',
                toolbar: 'undo redo | blocks | bold italic | alignleft aligncenter alignright | bullist numlist | link | removeformat | help',
                content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }'
            });
        }

        function loadFooterSections() {
            fetch('footer-management.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'ajax=1&action=get_footer_sections'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    footerSections = data.data;
                    displayFooterSections(footerSections);
                    updateFooterPreview(footerSections);
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function displayFooterSections(sections) {
            const container = document.getElementById('footer-sections');
            container.innerHTML = '';

            sections.forEach((section, index) => {
                const sectionDiv = document.createElement('div');
                sectionDiv.className = 'footer-section';
                sectionDiv.innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6>${section.name}</h6>
                            <small class="text-muted">ID: ${section.identifier}</small>
                            <div class="mt-2">
                                <label class="form-label small">Status:</label>
                                <select class="form-select form-select-sm" name="footer_status_${index}">
                                    <option value="active" ${section.status === 'active' ? 'selected' : ''}>Active</option>
                                    <option value="inactive" ${section.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                                </select>
                            </div>
                            <div class="mt-2">
                                <label class="form-label small">Content Type:</label>
                                <select class="form-select form-select-sm" name="footer_content_type_${index}" onchange="changeFooterContentType(${index})">
                                    <option value="text" ${section.content_type === 'text' ? 'selected' : ''}>Text</option>
                                    <option value="html" ${section.content_type === 'html' ? 'selected' : ''}>HTML</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Content:</label>
                            <div id="footer_content_input_${index}">
                                ${getFooterContentInput(section, index)}
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="footer_section_id_${index}" value="${section.id}">
                    <input type="hidden" name="footer_section_identifier_${index}" value="${section.identifier}">
                    <input type="hidden" name="footer_section_name_${index}" value="${section.name}">
                `;
                container.appendChild(sectionDiv);
            });

            // Reinitialize TinyMCE for new HTML editors
            setTimeout(() => {
                initializeTinyMCE();
            }, 100);
        }

        function getFooterContentInput(section, index) {
            switch (section.content_type) {
                case 'text':
                    return `<textarea class="form-control" name="footer_content_${index}" rows="3" onchange="updateFooterPreview()">${escapeHtml(section.content)}</textarea>`;
                case 'html':
                    return `<textarea class="form-control footer-rich-editor" name="footer_content_${index}" rows="4">${escapeHtml(section.content)}</textarea>`;
                default:
                    return `<textarea class="form-control" name="footer_content_${index}" rows="3">${escapeHtml(section.content)}</textarea>`;
            }
        }

        function changeFooterContentType(index) {
            const contentType = document.querySelector(`select[name="footer_content_type_${index}"]`).value;
            const section = footerSections[index];
            section.content_type = contentType;
            
            const inputContainer = document.getElementById(`footer_content_input_${index}`);
            inputContainer.innerHTML = getFooterContentInput(section, index);
            
            setTimeout(() => {
                initializeTinyMCE();
            }, 100);
        }

        function updateFooterPreview() {
            // Get current values and update preview
            footerSections.forEach((section, index) => {
                const contentElement = document.querySelector(`textarea[name="footer_content_${index}"]`);
                if (contentElement) {
                    const content = contentElement.value;
                    
                    // Update specific preview areas based on section identifier
                    if (section.identifier === 'footer_about') {
                        document.getElementById('preview-footer-about').innerHTML = content;
                    } else if (section.identifier.includes('footer_phone') || 
                               section.identifier.includes('footer_email') || 
                               section.identifier.includes('footer_address') ||
                               section.identifier.includes('footer_hours')) {
                        let contactInfo = '';
                        footerSections.forEach((s, i) => {
                            if (s.identifier.includes('footer_phone') || 
                                s.identifier.includes('footer_email') || 
                                s.identifier.includes('footer_address') ||
                                s.identifier.includes('footer_hours')) {
                                const elem = document.querySelector(`textarea[name="footer_content_${i}"]`);
                                if (elem && elem.value.trim()) {
                                    contactInfo += `<p>${elem.value}</p>`;
                                }
                            }
                        });
                        document.getElementById('preview-footer-contact').innerHTML = contactInfo;
                    } else if (section.identifier === 'footer_quick_links') {
                        document.getElementById('preview-footer-links').innerHTML = content;
                    } else if (section.identifier === 'footer_copyright') {
                        document.getElementById('preview-footer-copyright').innerHTML = content;
                    } else if (section.identifier === 'footer_social') {
                        document.getElementById('preview-footer-social').innerHTML = content;
                    }
                }
            });
        }

        function saveAllFooterSections() {
            // Get TinyMCE content
            tinymce.triggerSave();
            
            const promises = [];
            footerSections.forEach((section, index) => {
                const formData = new FormData();
                formData.append('ajax', '1');
                formData.append('action', 'save_footer_section');
                formData.append('identifier', document.querySelector(`input[name="footer_section_identifier_${index}"]`).value);
                formData.append('name', document.querySelector(`input[name="footer_section_name_${index}"]`).value);
                formData.append('content', document.querySelector(`textarea[name="footer_content_${index}"]`).value);
                formData.append('content_type', document.querySelector(`select[name="footer_content_type_${index}"]`).value);
                formData.append('status', document.querySelector(`select[name="footer_status_${index}"]`).value);

                promises.push(
                    fetch('footer-management.php', {
                        method: 'POST',
                        body: formData
                    }).then(response => response.json())
                );
            });

            Promise.all(promises)
                .then(results => {
                    const failed = results.filter(r => !r.success);
                    if (failed.length === 0) {
                        showAlert('success', 'All footer sections saved successfully!');
                        updateFooterPreview();
                    } else {
                        showAlert('warning', `${footerSections.length - failed.length} sections saved, ${failed.length} failed.`);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('danger', 'Save operation failed');
                });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function showAlert(type, message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.querySelector('.container-fluid').insertBefore(alertDiv, document.querySelector('.row'));
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }
    </script>