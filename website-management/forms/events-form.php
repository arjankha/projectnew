<div class="alert alert-info">Events table exists. Basic form provided.</div>
<div class="row g-3">
    <div class="col-12"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" value="<?= htmlspecialchars($item['title'] ?? '') ?>" required></div>
    <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($item['description'] ?? '') ?></textarea></div>
    <div class="col-md-4"><label class="form-label">Date *</label><input type="date" name="date" class="form-control" value="<?= $item['date'] ?? '' ?>" required></div>
    <div class="col-md-4"><label class="form-label">Time</label><input type="text" name="time" class="form-control" value="<?= htmlspecialchars($item['time'] ?? '') ?>" placeholder="10:00 AM"></div>
    <div class="col-md-4"><label class="form-label">Venue</label><input type="text" name="venue" class="form-control" value="<?= htmlspecialchars($item['venue'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select"><option value="active" <?= ($item['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active</option><option value="inactive">Inactive</option></select></div>
</div>
