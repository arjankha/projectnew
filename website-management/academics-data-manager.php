<?php
/**
 * Academics Data Manager
 * CRUD interface for Testimonials, Notices, Downloads, News, Events, Facilities, Affiliations, FAQs
 */

include '../includes/initial.php';

if (!hasPermission('website.access')) {
    header('HTTP/1.1 403 Forbidden');
    include '../403.php';
    exit;
}

$pdo = getDatabaseConnection();
$active_tab = $_GET['tab'] ?? 'testimonials';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h4 class="mb-1"><i class="fas fa-database me-2"></i>Academics Data Manager</h4>
            <p class="text-muted mb-0">Manage dynamic content for the academics page</p>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <a class="nav-link <?= $active_tab === 'testimonials' ? 'active' : '' ?>" href="?tab=testimonials">
                <i class="fas fa-quote-left me-1"></i> Testimonials
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_tab === 'facilities' ? 'active' : '' ?>" href="?tab=facilities">
                <i class="fas fa-building me-1"></i> Facilities
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_tab === 'affiliations' ? 'active' : '' ?>" href="?tab=affiliations">
                <i class="fas fa-handshake me-1"></i> Affiliations
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_tab === 'faqs' ? 'active' : '' ?>" href="?tab=faqs">
                <i class="fas fa-question-circle me-1"></i> FAQs
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_tab === 'notices' ? 'active' : '' ?>" href="?tab=notices">
                <i class="fas fa-bell me-1"></i> Notices
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_tab === 'downloads' ? 'active' : '' ?>" href="?tab=downloads">
                <i class="fas fa-download me-1"></i> Downloads
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_tab === 'news' ? 'active' : '' ?>" href="?tab=news">
                <i class="fas fa-newspaper me-1"></i> News
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_tab === 'events' ? 'active' : '' ?>" href="?tab=events">
                <i class="fas fa-calendar me-1"></i> Events
            </a>
        </li>
    </ul>

    <div id="dataContainer"></div>
</div>

<script>
const activeTab = '<?= $active_tab ?>';

// Load appropriate manager
document.addEventListener('DOMContentLoaded', function() {
    loadTabContent(activeTab);
});

function loadTabContent(tab) {
    fetch(`ajax/academics-data-handler.php?action=list&type=${tab}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                renderTable(tab, data.items);
            }
        });
}

function renderTable(type, items) {
    const container = document.getElementById('dataContainer');
    let html = `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Manage ${type.charAt(0).toUpperCase() + type.slice(1)}</h5>
                <button class="btn btn-primary btn-sm" onclick="showAddForm('${type}')">
                    <i class="fas fa-plus me-1"></i> Add New
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>${getTableHeader(type)}</thead>
                        <tbody>`;
    
    items.forEach(item => {
        html += getTableRow(type, item);
    });
    
    html += `</tbody></table></div></div></div>`;
    container.innerHTML = html;
}

function getTableHeader(type) {
    const headers = {
        testimonials: '<tr><th>Name</th><th>Batch</th><th>Position</th><th>Rating</th><th>Status</th><th>Order</th><th>Actions</th></tr>',
        facilities: '<tr><th>Title</th><th>Icon</th><th>Status</th><th>Order</th><th>Actions</th></tr>',
        affiliations: '<tr><th>Name</th><th>Type</th><th>Status</th><th>Order</th><th>Actions</th></tr>',
        faqs: '<tr><th>Question</th><th>Category</th><th>Status</th><th>Order</th><th>Actions</th></tr>',
        notices: '<tr><th>Title</th><th>Date</th><th>Category</th><th>Important</th><th>Status</th><th>Actions</th></tr>',
        downloads: '<tr><th>Title</th><th>Type</th><th>Size</th><th>Status</th><th>Actions</th></tr>',
        news: '<tr><th>Title</th><th>Date</th><th>Category</th><th>Type</th><th>Status</th><th>Actions</th></tr>',
        events: '<tr><th>Title</th><th>Date</th><th>Time</th><th>Venue</th><th>Status</th><th>Actions</th></tr>'
    };
    return headers[type] || '<tr><th>ID</th><th>Actions</th></tr>';
}

function getTableRow(type, item) {
    const editBtn = `<button class="btn btn-sm btn-info me-1" onclick="editItem('${type}', ${item.id})"><i class="fas fa-edit"></i></button>`;
    const delBtn = `<button class="btn btn-sm btn-danger" onclick="deleteItem('${type}', ${item.id})"><i class="fas fa-trash"></i></button>`;
    
    const rows = {
        testimonials: `<tr>
            <td>${item.name}</td>
            <td>${item.batch || '-'}</td>
            <td>${item.position || '-'}</td>
            <td>${'⭐'.repeat(item.rating || 5)}</td>
            <td><span class="badge bg-${item.status === 'active' ? 'success' : 'secondary'}">${item.status}</span></td>
            <td>${item.display_order || 0}</td>
            <td>${editBtn}${delBtn}</td>
        </tr>`,
        facilities: `<tr>
            <td>${item.title}</td>
            <td><i class="${item.icon || 'fas fa-building'}"></i> ${item.icon || '-'}</td>
            <td><span class="badge bg-${item.status === 'active' ? 'success' : 'secondary'}">${item.status}</span></td>
            <td>${item.display_order || 0}</td>
            <td>${editBtn}${delBtn}</td>
        </tr>`,
        affiliations: `<tr>
            <td>${item.name}</td>
            <td><span class="badge bg-primary">${item.type}</span></td>
            <td><span class="badge bg-${item.status === 'active' ? 'success' : 'secondary'}">${item.status}</span></td>
            <td>${item.display_order || 0}</td>
            <td>${editBtn}${delBtn}</td>
        </tr>`,
        faqs: `<tr>
            <td>${item.question.substring(0, 60)}...</td>
            <td>${item.category || 'general'}</td>
            <td><span class="badge bg-${item.status === 'active' ? 'success' : 'secondary'}">${item.status}</span></td>
            <td>${item.display_order || 0}</td>
            <td>${editBtn}${delBtn}</td>
        </tr>`,
        notices: `<tr>
            <td>${item.title}</td>
            <td>${item.date || '-'}</td>
            <td>${item.category || 'general'}</td>
            <td>${item.is_important ? '<span class="badge bg-danger">Yes</span>' : '-'}</td>
            <td><span class="badge bg-${item.status === 'active' ? 'success' : 'secondary'}">${item.status}</span></td>
            <td>${editBtn}${delBtn}</td>
        </tr>`,
        downloads: `<tr>
            <td>${item.title}</td>
            <td>${item.type || 'PDF'}</td>
            <td>${item.size || '-'}</td>
            <td><span class="badge bg-${item.status === 'active' ? 'success' : 'secondary'}">${item.status}</span></td>
            <td>${editBtn}${delBtn}</td>
        </tr>`,
        news: `<tr>
            <td>${item.title}</td>
            <td>${item.date || '-'}</td>
            <td>${item.category || 'general'}</td>
            <td>${item.type || 'news'}</td>
            <td><span class="badge bg-${item.status === 'active' ? 'success' : 'secondary'}">${item.status}</span></td>
            <td>${editBtn}${delBtn}</td>
        </tr>`,
        events: `<tr>
            <td>${item.title}</td>
            <td>${item.date || '-'}</td>
            <td>${item.time || '-'}</td>
            <td>${item.venue || '-'}</td>
            <td><span class="badge bg-${item.status === 'active' ? 'success' : 'secondary'}">${item.status}</span></td>
            <td>${editBtn}${delBtn}</td>
        </tr>`
    };
    return rows[type] || `<tr><td>${item.id}</td><td>${editBtn}${delBtn}</td></tr>`;
}

function showAddForm(type) {
    // Redirect to dedicated form page
    window.location.href = `academics-data-form.php?type=${type}`;
}

function editItem(type, id) {
    window.location.href = `academics-data-form.php?type=${type}&id=${id}`;
}

function deleteItem(type, id) {
    if (!confirm('Are you sure you want to delete this item?')) return;
    
    fetch('ajax/academics-data-handler.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'delete', type, id})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            loadTabContent(type);
        } else {
            alert('Error: ' + data.message);
        }
    });
}
</script>
