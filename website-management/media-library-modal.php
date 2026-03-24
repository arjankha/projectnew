<!-- 
    Universal Media Library Modal
    Reusable component for image selection across the entire system
    Include this file in any page that needs media selection
    
    Usage:
    1. Include this file: <?php include 'path/to/media-library-modal.php'; ?>
    2. Call openUniversalMediaLibrary('inputFieldId') from your button onclick
-->

<!-- Universal Media Library Modal -->
<div class="modal fade" id="universalMediaLibrary" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-fullscreen-lg-down">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <div>
                    <h5 class="modal-title mb-0">
                        <i class="fas fa-images me-2"></i>Media Library
                    </h5>
                    <small class="opacity-75">Browse and select from existing images or upload new</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-0">
                <div class="row g-0 h-100">
                    <!-- Left Sidebar: Folders & Upload -->
                    <div class="col-lg-3 border-end bg-light" style="max-height: 70vh; overflow-y: auto;">
                        <!-- Upload Section -->
                        <div class="p-3 border-bottom bg-white">
                            <button type="button" class="btn btn-success w-100 mb-2" onclick="$('#umlUploadArea').slideToggle()">
                                <i class="fas fa-cloud-upload-alt me-2"></i>Upload New Image
                            </button>
                            
                            <div id="umlUploadArea" style="display: none;">
                                <form id="umlUploadForm" enctype="multipart/form-data" class="mt-2">
                                    <select name="folder" class="form-select form-select-sm mb-2">
                                        <option value="pages">Pages</option>
                                        <option value="hero">Hero Images</option>
                                        <option value="sections">Sections</option>
                                        <option value="facilities">Facilities</option>
                                        <option value="testimonials">Testimonials</option>
                                        <option value="news">News</option>
                                        <option value="doctors">Doctors</option>
                                        <option value="departments">Departments</option>
                                    </select>
                                    <input type="file" name="image" class="form-control form-control-sm mb-2" accept="image/*" required>
                                    <button type="submit" class="btn btn-primary btn-sm w-100">
                                        <i class="fas fa-upload me-1"></i> Upload
                                    </button>
                                    <div id="umlUploadProgress" class="mt-2" style="display: none;">
                                        <div class="progress" style="height: 4px;">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%"></div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Folder Browser -->
                        <div class="p-3">
                            <h6 class="text-muted small mb-2">BROWSE BY FOLDER</h6>
                            <div id="umlFolderList">
                                <button class="btn btn-sm btn-outline-primary w-100 mb-1 active" data-folder="" onclick="umlFilterByFolder('')">
                                    <i class="fas fa-images me-2"></i>All Images <span class="badge bg-primary" id="countAll">0</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right: Images Grid -->
                    <div class="col-lg-9">
                        <div class="p-3">
                            <!-- Search & Filter -->
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <input type="text" id="umlSearchInput" class="form-control" placeholder="Search images by filename...">
                                </div>
                                <div class="col-md-4">
                                    <select id="umlSortSelect" class="form-select">
                                        <option value="date-desc">Newest First</option>
                                        <option value="date-asc">Oldest First</option>
                                        <option value="name-asc">Name A-Z</option>
                                        <option value="name-desc">Name Z-A</option>
                                        <option value="size-desc">Largest First</option>
                                        <option value="size-asc">Smallest First</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Images Grid Container -->
                            <div id="umlImagesGrid" style="max-height: 55vh; overflow-y: auto;">
                                <div class="text-center py-5">
                                    <div class="spinner-border text-primary" role="status"></div>
                                    <p class="mt-2 text-muted">Loading images...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <div class="me-auto">
                    <span id="umlSelectedInfo" class="text-muted small"></span>
                </div>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Cancel
                </button>
                <button type="button" class="btn btn-primary" id="umlSelectBtn" disabled onclick="umlInsertSelected()">
                    <i class="fas fa-check me-1"></i> Select Image
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.uml-image-card {
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
    border: 3px solid transparent;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
}
.uml-image-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
.uml-image-card.selected {
    border-color: #0d6efd;
    box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.25);
}
.uml-image-card img {
    width: 100%;
    height: 180px;
    object-fit: cover;
}
.uml-image-info {
    padding: 10px;
    background: #f8f9fa;
}
.uml-image-name {
    font-size: 12px;
    font-weight: 500;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.uml-image-meta {
    font-size: 10px;
    color: #6c757d;
}
.uml-selected-badge {
    position: absolute;
    top: 8px;
    right: 8px;
    background: #0d6efd;
    color: white;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: none;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}
.uml-image-card.selected .uml-selected-badge {
    display: flex;
}
.uml-folder-badge {
    position: absolute;
    top: 8px;
    left: 8px;
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 10px;
}
#umlFolderList button {
    text-align: left;
    border-color: #dee2e6;
}
#umlFolderList button.active {
    background: #0d6efd;
    color: white;
    border-color: #0d6efd;
}
</style>

<script>
// Universal Media Library JavaScript
let umlAllImages = [];
let umlFilteredImages = [];
let umlSelectedImage = null;
let umlTargetInputId = '';

function openUniversalMediaLibrary(inputId) {
    umlTargetInputId = inputId;
    umlSelectedImage = null;
    
    const modal = new bootstrap.Modal(document.getElementById('universalMediaLibrary'));
    modal.show();
    
    umlLoadAllImages();
}

function umlLoadAllImages() {
    $('#umlImagesGrid').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-2 text-muted">Loading images...</p></div>');
    
    fetch('ajax/universal-media-library.php?action=browse')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                umlAllImages = data.images;
                umlFilteredImages = data.images;
                umlRenderFolders(data.folders, data.images);
                umlRenderImages(umlFilteredImages);
                $('#countAll').text(data.total);
            } else {
                $('#umlImagesGrid').html('<div class="text-center py-5 text-danger">Failed to load images</div>');
            }
        })
        .catch(err => {
            $('#umlImagesGrid').html('<div class="text-center py-5 text-danger">Error: ' + err.message + '</div>');
        });
}

function umlRenderFolders(folders, images) {
    let html = '<button class="btn btn-sm btn-outline-primary w-100 mb-1 active" data-folder="" onclick="umlFilterByFolder(\'\')"><i class="fas fa-images me-2"></i>All Images <span class="badge bg-primary">' + images.length + '</span></button>';
    
    // Count images per folder
    const folderCounts = {};
    images.forEach(img => {
        if (!folderCounts[img.folder]) folderCounts[img.folder] = 0;
        folderCounts[img.folder]++;
    });
    
    folders.forEach(folder => {
        const count = folderCounts[folder] || 0;
        const icon = 'fas fa-folder';
        html += `<button class="btn btn-sm btn-outline-secondary w-100 mb-1" data-folder="${folder}" onclick="umlFilterByFolder('${folder}')">
            <i class="${icon} me-2"></i>${folder} <span class="badge bg-secondary">${count}</span>
        </button>`;
    });
    
    $('#umlFolderList').html(html);
}

function umlFilterByFolder(folder) {
    $('#umlFolderList button').removeClass('active');
    $(`#umlFolderList button[data-folder="${folder}"]`).addClass('active');
    
    if (folder === '') {
        umlFilteredImages = umlAllImages;
    } else {
        umlFilteredImages = umlAllImages.filter(img => img.folder === folder);
    }
    
    umlApplyFilters();
}

function umlApplyFilters() {
    let images = [...umlFilteredImages];
    
    // Search filter
    const search = $('#umlSearchInput').val().toLowerCase();
    if (search) {
        images = images.filter(img => img.name.toLowerCase().includes(search));
    }
    
    // Sort
    const sort = $('#umlSortSelect').val();
    const sortFunctions = {
        'date-desc': (a, b) => b.modified - a.modified,
        'date-asc': (a, b) => a.modified - b.modified,
        'name-asc': (a, b) => a.name.localeCompare(b.name),
        'name-desc': (a, b) => b.name.localeCompare(a.name),
        'size-desc': (a, b) => b.size - a.size,
        'size-asc': (a, b) => a.size - b.size
    };
    
    images.sort(sortFunctions[sort] || sortFunctions['date-desc']);
    
    umlRenderImages(images);
}

function umlRenderImages(images) {
    if (images.length === 0) {
        $('#umlImagesGrid').html('<div class="text-center py-5"><i class="fas fa-image fa-3x text-muted mb-3"></i><p class="text-muted">No images found</p></div>');
        return;
    }
    
    let html = '<div class="row g-3">';
    images.forEach(img => {
        const sizeKB = (img.size / 1024).toFixed(1);
        const date = new Date(img.modified * 1000).toLocaleDateString();
        html += `
            <div class="col-md-3 col-sm-4 col-6">
                <div class="uml-image-card" data-url="${img.url}" onclick="umlSelectImage(this, '${img.url}', '${img.name}', '${img.folder}')">
                    <div class="uml-selected-badge"><i class="fas fa-check"></i></div>
                    <div class="uml-folder-badge">${img.folder || 'root'}</div>
                    <img src="${img.url}" alt="${img.name}" loading="lazy">
                    <div class="uml-image-info">
                        <div class="uml-image-name" title="${img.name}">${img.name}</div>
                        <div class="uml-image-meta">${sizeKB} KB • ${img.type} • ${date}</div>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    $('#umlImagesGrid').html(html);
}

function umlSelectImage(element, url, name, folder) {
    $('.uml-image-card').removeClass('selected');
    $(element).addClass('selected');
    umlSelectedImage = {url, name, folder};
    $('#umlSelectBtn').prop('disabled', false);
    $('#umlSelectedInfo').html(`<i class="fas fa-check-circle text-success me-1"></i> Selected: <strong>${name}</strong> from ${folder}`);
}

function umlInsertSelected() {
    if (umlSelectedImage && umlTargetInputId) {
        const input = document.getElementById(umlTargetInputId);
        if (input) {
            input.value = umlSelectedImage.url;
            
            // Trigger change event
            $(input).trigger('change');
            
            // Update preview if exists
            const container = $(input).closest('.col-12, .col-md-6, .col-md-4');
            let preview = container.find('.mt-2 img');
            if (preview.length === 0) {
                container.append(`<div class="mt-2"><img src="${umlSelectedImage.url}" class="img-thumbnail" style="max-height: 100px;" alt="Preview"></div>`);
            } else {
                preview.attr('src', umlSelectedImage.url);
            }
        }
        
        bootstrap.Modal.getInstance(document.getElementById('universalMediaLibrary')).hide();
    }
}

// Wait for jQuery to be ready before binding events
(function waitForjQuery() {
    if (typeof $ !== 'undefined' && typeof jQuery !== 'undefined') {
        // jQuery is loaded, bind events
        $(document).ready(function() {
            // Search and sort event handlers
            $('#umlSearchInput').on('keyup', function() {
                clearTimeout(this.searchTimeout);
                this.searchTimeout = setTimeout(() => umlApplyFilters(), 300);
            });

            $('#umlSortSelect').on('change', function() {
                umlApplyFilters();
            });

            // Upload form handler
            $('#umlUploadForm').on('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                $('#umlUploadProgress').show();
                $('.progress-bar').css('width', '0%');
                
                $.ajax({
                    url: 'upload-image.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    xhr: function() {
                        const xhr = new window.XMLHttpRequest();
                        xhr.upload.addEventListener('progress', function(e) {
                            if (e.lengthComputable) {
                                const percent = (e.loaded / e.total) * 100;
                                $('.progress-bar').css('width', percent + '%');
                            }
                        });
                        return xhr;
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#umlUploadProgress').hide();
                            $('#umlUploadForm')[0].reset();
                            $('#umlUploadArea').slideUp();
                            umlLoadAllImages();
                            
                            // Show success toast
                            const toast = $('<div class="alert alert-success alert-dismissible position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 9999;"><i class="fas fa-check-circle me-2"></i>Image uploaded successfully!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>');
                            $('body').append(toast);
                            setTimeout(() => toast.fadeOut(() => toast.remove()), 3000);
                        } else {
                            alert('Upload failed: ' + response.message);
                            $('#umlUploadProgress').hide();
                        }
                    },
                    error: function() {
                        alert('Upload failed. Please try again.');
                        $('#umlUploadProgress').hide();
                    }
                });
            });
        });
    } else {
        // jQuery not loaded yet, wait and try again
        setTimeout(waitForjQuery, 50);
    }
})();
</script>
