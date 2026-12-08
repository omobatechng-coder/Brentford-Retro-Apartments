<div class="grid-asymmetric">
  <div class="card">
    <div class="card-head"><h2>Special Offers &amp; Packages (<?= count($offers) ?>)</h2><a class="btn btn-sm btn-outline" href="/offers" target="_blank">Preview Offers</a></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Offer</th><th>Promo / Valid Until</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (empty($offers)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:1.6rem;">No special offers published yet. Create genuine hotel promotions on the right.</td></tr>
          <?php else: foreach ($offers as $of): ?>
            <tr>
              <td><strong><?= e($of['title']) ?></strong><br><small style="color:var(--muted);"><?= e($of['summary']) ?></small></td>
              <td><?= !empty($of['promo_code']) ? '<span class="badge badge-info">' . e($of['promo_code']) . '</span> ' : '' ?><small><?= e($of['valid_until'] ?: 'No expiry') ?></small></td>
              <td><span class="badge <?= (int)$of['is_active'] ? 'badge-success' : 'badge-neutral' ?>"><?= (int)$of['is_active'] ? 'Active' : 'Expired/Hidden' ?></span></td>
              <td style="display:flex;gap:.35rem;">
                <form method="post" action="/admin?module=offers">
                  <?= csrf_field() ?><input type="hidden" name="action" value="toggle_offer"><input type="hidden" name="id" value="<?= (int)$of['id'] ?>">
                  <button class="btn btn-sm btn-outline" type="submit">Toggle</button>
                </form>
                <form method="post" action="/admin?module=offers">
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete_offer"><input type="hidden" name="id" value="<?= (int)$of['id'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit">&times;</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h3>Publish Special Offer</h3></div>
    <form method="post" action="/admin?module=offers">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_offer">
      <div class="field"><label>Offer Title</label><input type="text" name="title" required></div>
      <div class="form-row">
        <div class="field"><label>Badge</label><input type="text" name="badge" placeholder="e.g. Weekend Escape"></div>
        <div class="field"><label>Promo Code (Optional)</label><input type="text" name="promo_code" placeholder="Link to Rate Rule"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Valid From</label><input type="date" name="valid_from"></div>
        <div class="field"><label>Valid Until</label><input type="date" name="valid_until"></div>
      </div>
      <div class="field"><label>Banner Photo</label>
        <select name="media_id"><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>">#<?= (int)$m['id'] ?> - <?= e($m['title']) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>Short Summary</label><input type="text" name="summary" required></div>
      <div class="field"><label>Full Details</label><textarea name="details" rows="3" required></textarea></div>
      <button class="btn btn-primary" type="submit" style="width:100%;">Publish Offer</button>
    </form>
  </div>
</div>
