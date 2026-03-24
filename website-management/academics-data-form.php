<?php
/**
 * Data Form for Academics Data Manager
 * Add/Edit forms for all content types
 */

include '../includes/initial.php';

if (!hasPermission('website.access')) {
    header('HTTP/1.1 403 Forbidden');
    include '../403.php';
    exit;
}

$pdo = getDatabaseConnection();
$type = $_GET['type'] ?? 'testimonials';
$id = $_GET['id'] ?? 0;

$tables = [
    'testimonials' => 'college_testimonials',
    'facilities' => 'college_facilities',
    'affiliations' => 'college_affiliations',
    'faqs' => 'college_faqs',
    'notices' => 'college_notices',
    'downloads' => 'college_downloads',
    'news' => 'college_news',
    'events' => 'college_events'
];

$table = $tables[$type] ?? 'college_testimonials';
$item = null;

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
}

$title = $id > 0 ? "Edit " . ucfirst($type) : "Add " . ucfirst($type);
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><?= $title ?></h5>
                </div>
                <div class="card-body">
                    <form id="dataForm">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="type" value="<?= $type ?>">
                        
                        <?php include __DIR__ . "/forms/{$type}-form.php"; ?>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Save
                            </button>
                            <a href="academics-data-manager.php?tab=<?= $type ?>" class="btn btn-secondary">
                                <i class="fas fa-times me-1"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('dataForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    data.action = 'save';
    
    fetch('ajax/academics-data-handler.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(resp => {
        if (resp.success) {
            window.location.href = 'academics-data-manager.php?tab=<?= $type ?>';
        } else {
            alert('Error: ' + resp.message);
        }
    });
});
</script>
