<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Name *</label>
        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($item['name'] ?? '') ?>" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Type *</label>
        <select name="type" class="form-select" required>
            <option value="accreditation" <?= ($item['type'] ?? 'accreditation') == 'accreditation' ? 'selected' : '' ?>>Accreditation</option>
            <option value="partner" <?= ($item['type'] ?? '') == 'partner' ? 'selected' : '' ?>>Partner</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Logo URL</label>
        <input type="text" name="logo" class="form-control" value="<?= htmlspecialchars($item['logo'] ?? '') ?>">
    </div>
    <div class="col-12">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Website URL</label>
        <input type="url" name="website_url" class="form-control" value="<?= htmlspecialchars($item['website_url'] ?? '') ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Display Order</label>
        <input type="number" name="display_order" class="form-control" value="<?= $item['display_order'] ?? 0 ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            <option value="active" <?= ($item['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($item['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
    </div>
</div>
