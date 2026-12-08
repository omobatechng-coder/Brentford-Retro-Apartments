<div class="card">
  <div class="card-head">
    <h2>Café &amp; Lounge Presentation &amp; Hours</h2>
    <a class="btn btn-sm btn-outline" href="/cafe" target="_blank">Preview Public Café Page &rarr;</a>
  </div>
  <form method="post" action="/admin?module=cafe">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_cafe_settings">
    <div class="form-row">
      <div class="field"><label>Opening Hours</label><input type="text" name="cafe_hours" value="<?= e(Settings::get('cafe_hours')) ?>"></div>
      <div class="field"><label>Café Hero Photograph</label>
        <select name="cafe_hero_media_id"><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>" <?= (int)Settings::get('cafe_hero_media_id') === (int)$m['id'] ? 'selected' : '' ?>>#<?= (int)$m['id'] ?> — <?= e($m['title']) ?></option><?php endforeach; ?></select>
      </div>
    </div>
    <div class="field"><label>Café Description</label><textarea name="cafe_intro" rows="2"><?= e(Settings::get('cafe_intro')) ?></textarea></div>
    <button class="btn btn-primary btn-sm" type="submit">Update Café Settings</button>
  </form>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h3>Menu Categories</h3></div>
    <form method="post" action="/admin?module=cafe" style="margin-bottom:1rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_cafe_category">
      <div class="form-row">
        <div class="field"><label>Category Name</label><input type="text" name="name" placeholder="e.g. Signature Coffee" required></div>
        <div class="field"><label>Description</label><input type="text" name="description"></div>
      </div>
      <button class="btn btn-dark btn-sm" type="submit">+ Add Menu Category</button>
    </form>
    <?php foreach ($categories as $c): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;padding:.55rem 0;border-bottom:1px solid var(--line);">
        <div><strong><?= e($c['name']) ?></strong><br><small style="color:var(--muted);"><?= e($c['description'] ?: '') ?></small></div>
        <form method="post" action="/admin?module=cafe">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete_cafe_category"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit">Delete</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <div class="card-head"><h3>Add Food / Beverage Menu Item</h3></div>
    <form method="post" action="/admin?module=cafe">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_cafe_item">
      <div class="form-row">
        <div class="field"><label>Category</label>
          <select name="category_id" required><?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="field"><label>Item Name</label><input type="text" name="name" required></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Price (₦)</label><input type="number" step="0.01" name="price" required></div>
        <div class="field"><label>Photo (Optional)</label>
          <select name="media_id"><option value="">None</option><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>">#<?= (int)$m['id'] ?> — <?= e($m['title']) ?></option><?php endforeach; ?></select>
        </div>
      </div>
      <div class="field"><label>Description</label><input type="text" name="description"></div>
      <label style="display:flex;align-items:center;gap:.45rem;font-size:.82rem;margin-bottom:.75rem;">
        <input type="checkbox" name="is_daily_special" value="1"> Highlight as Daily Special
      </label>
      <button class="btn btn-primary btn-sm" type="submit">Add Menu Item</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-head"><h3>Published &amp; Unavailable Café Items (<?= count($items) ?>)</h3></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Item</th><th>Category</th><th>Price</th><th>Special</th><th>Available</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:1.4rem;">No menu items published yet. Add verified café offerings above (note: menu CMS is separate from optional café POS).</td></tr>
        <?php else: foreach ($items as $it): ?>
          <tr>
            <td><strong><?= e($it['name']) ?></strong><br><small style="color:var(--muted);"><?= e($it['description'] ?: '') ?></small></td>
            <td><?= e($it['category_name']) ?></td>
            <td><strong><?= e(money($it['price'])) ?></strong></td>
            <td><?= (int)$it['is_daily_special'] ? '<span class="badge badge-warning">Daily Special</span>' : '—' ?></td>
            <td><span class="badge <?= (int)$it['is_available'] ? 'badge-success' : 'badge-danger' ?>"><?= (int)$it['is_available'] ? 'Available' : 'Sold Out' ?></span></td>
            <td style="display:flex;gap:.35rem;">
              <form method="post" action="/admin?module=cafe">
                <?= csrf_field() ?><input type="hidden" name="action" value="toggle_cafe_item"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                <button class="btn btn-sm btn-outline" type="submit">Toggle Avail</button>
              </form>
              <form method="post" action="/admin?module=cafe">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete_cafe_item"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">&times;</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
