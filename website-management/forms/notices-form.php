<div class="alert alert-info">These tables already exist with data. Basic form provided - customize as needed.</div>
<div class="row g-3">
    <div class="col-12"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" value="<?= htmlspecialchars($item['title'] ?? '') ?>" required></div>
    <div class="col-12"><label class="form-label">Content</label><textarea name="content" class="form-control" rows="3"><?= htmlspecialchars($item['content'] ?? '') ?></textarea></div>
    <div class="col-md-6"><label class="form-label">Date</label><input type="date" name="date" class="form-control" value="<?= $item['date'] ?? '' ?>"></div>
    <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select"><option value="active" <?= ($item['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active</option><option value="inactive">Inactive</option></select></div>
</div>
