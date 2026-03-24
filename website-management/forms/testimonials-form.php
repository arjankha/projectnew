<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Name *</label>
        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($item['name'] ?? '') ?>" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Batch</label>
        <input type="text" name="batch" class="form-control" value="<?= htmlspecialchars($item['batch'] ?? '') ?>" placeholder="e.g. MBBS 2020">
    </div>
    <div class="col-md-6">
        <label class="form-label">Position</label>
        <input type="text" name="position" class="form-control" value="<?= htmlspecialchars($item['position'] ?? '') ?>" placeholder="e.g. Medical Officer">
    </div>
    <div class="col-md-6">
        <label class="form-label">Photo URL</label>
        <input type="text" name="photo" class="form-control" value="<?= htmlspecialchars($item['photo'] ?? '') ?>">
    </div>
    <div class="col-12">
        <label class="form-label">Testimonial *</label>
        <textarea name="testimonial" class="form-control" rows="4" required><?= htmlspecialchars($item['testimonial'] ?? '') ?></textarea>
    </div>
    <div class="col-md-4">
        <label class="form-label">Rating</label>
        <select name="rating" class="form-select">
            <?php for($i=5; $i>=1; $i--): ?>
            <option value="<?=$i?>" <?= ($item['rating'] ?? 5) == $i ? 'selected' : '' ?>><?=$i?> Stars</option>
            <?php endfor; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Display Order</label>
        <input type="number" name="display_order" class="form-control" value="<?= $item['display_order'] ?? 0 ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            <option value="active" <?= ($item['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($item['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
    </div>
</div>
