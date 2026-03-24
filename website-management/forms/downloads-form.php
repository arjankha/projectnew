<div class="alert alert-info">Downloads table exists. Basic form provided.</div>
<div class="row g-3">
    <div class="col-12"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" value="<?= htmlspecialchars($item['title'] ?? '') ?>" required></div>
    <div class="col-12"><label class="form-label">File URL *</label><input type="text" name="file_url" class="form-control" value="<?= htmlspecialchars($item['file_url'] ?? '') ?>" required></div>
    <div class="col-md-4"><label class="form-label">Type</label><input type="text" name="type" class="form-control" value="<?= htmlspecialchars($item['type'] ?? 'PDF') ?>"></div>
    <div class="col-md-4"><label class="form-label">Size</label><input type="text" name="size" class="form-control" value="<?= htmlspecialchars($item['size'] ?? '') ?>" placeholder="e.g. 2.5 MB"></div>
    <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><option value="active" <?= ($item['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active</option><option value="inactive">Inactive</option></select></div>
</div>
