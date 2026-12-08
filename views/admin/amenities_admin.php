<div class="card">
  <div class="card-head">
    <h2>Hotel Amenities Management (<?= count($amenities) ?>)</h2>
    <a class="btn btn-sm btn-outline" href="/amenities" target="_blank">Preview Amenities Page &rarr;</a>
  </div>
  <?php foreach ($amenities as $a): ?>
    <form method="post" action="/admin?module=amenities" style="border-bottom:1px solid var(--line);padding:.9rem 0;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_amenity">
      <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
      <div class="form-row">
        <div class="field"><label>Name</label><input type="text" name="name" value="<?= e($a['name']) ?>" required></div>
        <div class="field"><label>Icon</label>
          <select name="icon_key">
            <?php foreach (['concierge','wifi','cafe','climate','parking','housekeeping','power','star'] as $ik): ?>
              <option value="<?= e($ik) ?>" <?= $a['icon_key'] === $ik ? 'selected' : '' ?>><?= e(ucfirst($ik)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>Photo</label>
          <select name="media_id"><option value="">None</option><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>" <?= (int)$a['media_id'] === (int)$m['id'] ? 'selected' : '' ?>>#<?= (int)$m['id'] ?> - <?= e($m['title']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="field"><label>Order / Status / Verified</label>
          <div style="display:flex;gap:.35rem;align-items:center;">
            <input type="number" name="sort_order" value="<?= (int)$a['sort_order'] ?>" style="width:60px;">
            <select name="is_active"><option value="1" <?= (int)$a['is_active'] ? 'selected' : '' ?>>Active</option><option value="0" <?= !(int)$a['is_active'] ? 'selected' : '' ?>>Hidden</option></select>
            <select name="is_verified"><option value="1" <?= (int)$a['is_verified'] ? 'selected' : '' ?>>Verified</option><option value="0" <?= !(int)$a['is_verified'] ? 'selected' : '' ?>>Needs Verify</option></select>
          </div>
        </div>
      </div>
      <div class="field"><label>Short Description</label><input type="text" name="short_description" value="<?= e($a['short_description']) ?>" required></div>
      <div style="display:flex;gap:.45rem;">
        <button class="btn btn-sm btn-primary" type="submit">Save Amenity</button>
        <button class="btn btn-sm btn-danger" type="submit" name="delete_amenity" value="1" onclick="return confirm('Remove this amenity?');">Delete</button>
      </div>
    </form>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-head"><h3>Add New Amenity</h3></div>
  <form method="post" action="/admin?module=amenities">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_amenity">
    <div class="form-row">
      <div class="field"><label>Amenity Name</label><input type="text" name="name" required></div>
      <div class="field"><label>Icon</label>
        <select name="icon_key"><option value="star">Star</option><option value="concierge">Concierge</option><option value="wifi">Wi-Fi</option><option value="cafe">Café</option><option value="climate">Climate</option><option value="parking">Parking</option><option value="housekeeping">Housekeeping</option><option value="power">Power</option></select>
      </div>
      <div class="field"><label>Photo (Optional)</label>
        <select name="media_id"><option value="">None</option><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>">#<?= (int)$m['id'] ?> - <?= e($m['title']) ?></option><?php endforeach; ?></select>
      </div>
    </div>
    <div class="field"><label>Description</label><input type="text" name="short_description" required></div>
    <input type="hidden" name="is_active" value="1"><input type="hidden" name="is_verified" value="1"><input type="hidden" name="sort_order" value="<?= count($amenities) + 1 ?>">
    <button class="btn btn-dark btn-sm" type="submit">+ Add Amenity</button>
  </form>
</div>
