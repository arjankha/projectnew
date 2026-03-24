<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Title *</label>
        <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($item['title'] ?? '') ?>" required>
    </div>
    <div class="col-12">
        <label class="form-label">Description *</label>
        <textarea name="description" class="form-control" rows="3" required><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Icon (FontAwesome class)</label>
        <input type="text" name="icon" class="form-control" value="<?= htmlspecialchars($item['icon'] ?? 'fas fa-building') ?>" placeholder="fas fa-building">
    </div>
    <div class="col-md-6">
        <label class="form-label">Image URL</label>
        <input type="text" name="image" class="form-control" value="<?= htmlspecialchars($item['image'] ?? '') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Display Order</label>
        <input type="number" name="display_order" class="form-control" value="<?= $item['display_order'] ?? 0 ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            <option value="active" <?= ($item['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($item['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
    </div>
</div>
