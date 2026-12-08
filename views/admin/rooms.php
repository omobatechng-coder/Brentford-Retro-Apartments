<div class="card">
  <div class="card-head">
    <h2>Room Categories &amp; Pricing (<?= count($categories) ?>)</h2>
    <a class="btn btn-sm btn-outline" href="/rooms" target="_blank">Preview Public Suites Page &rarr;</a>
  </div>

  <?php foreach ($categories as $cat):
    $feats = json_decode((string)$cat['amenities_json'], true) ?: [];
    $catPhotos = $photosByCat[(int)$cat['id']] ?? [];
    $catUnits  = $unitsByCat[(int)$cat['id']] ?? [];
  ?>
  <details style="border:1px solid var(--line);border-radius:9px;margin-bottom:1rem;background:var(--cream);" <?= (int)($_GET['open_cat'] ?? 0) === (int)$cat['id'] ? 'open' : '' ?>>
    <summary style="padding:1rem 1.2rem;cursor:pointer;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;">
      <div style="display:flex;align-items:center;gap:.9rem;">
        <img src="<?= e(MediaManager::url((int)$cat['primary_media_id'], true)) ?>" alt="" style="width:68px;height:48px;object-fit:cover;border-radius:6px;">
        <div>
          <strong style="font-size:1.05rem;"><?= e($cat['name']) ?></strong>
          <span class="badge <?= (int)$cat['is_published'] ? 'badge-success' : 'badge-neutral' ?>"><?= (int)$cat['is_published'] ? 'Published' : 'Hidden' ?></span>
          <div style="font-size:.8rem;color:var(--muted);">Rate: <strong><?= e(money($cat['base_rate'])) ?>/night</strong> · <?= count($catUnits) ?> physical unit(s) · <?= count($catPhotos) ?> photo(s)</div>
        </div>
      </div>
      <div style="display:flex;gap:.45rem;">
        <a class="btn btn-sm btn-outline" href="/rooms/<?= e($cat['slug']) ?>" target="_blank" onclick="event.stopPropagation();">Preview Suite</a>
      </div>
    </summary>

    <div style="padding:1.25rem;background:#fff;border-top:1px solid var(--line);border-radius:0 0 9px 9px;">
      <?php if (!empty($cat['verification_notes'])): ?>
        <div class="alert alert-warning" style="padding:.6rem .9rem;font-size:.82rem;"><strong>Management Verification Flag:</strong> <?= e($cat['verification_notes']) ?> (clear the verification note below once confirmed).</div>
      <?php endif; ?>

      <form method="post" action="/admin?module=rooms" style="margin-bottom:1.4rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_category">
        <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
        <div class="form-row">
          <div class="field"><label>Category Name</label><input type="text" name="name" value="<?= e($cat['name']) ?>" required></div>
          <div class="field"><label>Code</label><input type="text" name="code" value="<?= e($cat['code']) ?>" required></div>
          <div class="field"><label>Standard Nightly Rate (₦)</label><input type="number" step="0.01" name="base_rate" value="<?= e((string)$cat['base_rate']) ?>" required></div>
          <div class="field"><label>Weekend Rate (Optional ₦)</label><input type="number" step="0.01" name="weekend_rate" value="<?= e((string)($cat['weekend_rate'] ?? '')) ?>"></div>
        </div>
        <div class="form-row">
          <div class="field"><label>Max Occupancy</label><input type="number" name="max_occupancy" min="1" max="10" value="<?= (int)$cat['max_occupancy'] ?>"></div>
          <div class="field"><label>Bed Configuration</label><input type="text" name="bed_configuration" value="<?= e($cat['bed_configuration']) ?>"></div>
          <div class="field"><label>Room Size (m²)</label><input type="number" name="room_size_sqm" value="<?= (int)$cat['room_size_sqm'] ?>"></div>
          <div class="field"><label>Deposit %</label><input type="number" step="0.5" name="deposit_percent" value="<?= e((string)$cat['deposit_percent']) ?>"></div>
        </div>
        <div class="form-row">
          <div class="field"><label>Extra Guest Fee (₦/night)</label><input type="number" step="0.01" name="extra_guest_fee" value="<?= e((string)$cat['extra_guest_fee']) ?>"></div>
          <div class="field"><label>Breakfast Add-on Rate (₦)</label><input type="number" step="0.01" name="breakfast_rate" value="<?= e((string)$cat['breakfast_rate']) ?>"></div>
          <div class="field"><label>Late Check-Out Fee (₦)</label><input type="number" step="0.01" name="late_checkout_fee" value="<?= e((string)$cat['late_checkout_fee']) ?>"></div>
          <div class="field"><label>Published Status</label>
            <select name="is_published"><option value="1" <?= (int)$cat['is_published'] === 1 ? 'selected' : '' ?>>Published</option><option value="0" <?= (int)$cat['is_published'] === 0 ? 'selected' : '' ?>>Hidden / Draft</option></select>
          </div>
        </div>
        <div class="field"><label>Bathroom Facilities</label><input type="text" name="bathroom_facilities" value="<?= e($cat['bathroom_facilities']) ?>"></div>
        <div class="field"><label>Short Description</label><input type="text" name="short_description" value="<?= e($cat['short_description']) ?>" required></div>
        <div class="field"><label>Full Description</label><textarea name="full_description" rows="3" required><?= e($cat['full_description']) ?></textarea></div>
        <div class="field"><label>Suite Features / Inclusions (one per line)</label><textarea name="amenities_lines" rows="4"><?= e(implode("\n", $feats)) ?></textarea></div>
        <div class="field"><label>Pre-Launch Verification Note (leave blank once verified)</label><input type="text" name="verification_notes" value="<?= e($cat['verification_notes'] ?? '') ?>"></div>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
          <button class="btn btn-primary btn-sm" type="submit">Save Suite Changes</button>
        </div>
      </form>

      <!-- Room Photo Gallery Manager -->
      <div style="border-top:1px solid var(--line);padding-top:1rem;margin-bottom:1.2rem;">
        <h4 style="font-size:.95rem;margin-bottom:.75rem;">Suite Photographs (<?= count($catPhotos) ?>)</h4>
        <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-bottom:.9rem;">
          <?php foreach ($catPhotos as $cp): ?>
            <div style="width:150px;border:1px solid <?= (int)$cp['is_primary'] ? 'var(--gold)' : 'var(--line)' ?>;border-radius:7px;overflow:hidden;background:var(--cream);">
              <img src="<?= e(MediaManager::url((int)$cp['media_id'], true)) ?>" alt="" style="width:100%;height:95px;object-fit:cover;">
              <div style="padding:.45rem;display:flex;gap:.3rem;justify-content:space-between;align-items:center;">
                <?php if ((int)$cp['is_primary']): ?>
                  <span class="badge badge-success">Primary</span>
                <?php else: ?>
                  <form method="post" action="/admin?module=rooms" style="display:inline;">
                    <?= csrf_field() ?><input type="hidden" name="action" value="set_primary_room_photo">
                    <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>"><input type="hidden" name="media_id" value="<?= (int)$cp['media_id'] ?>">
                    <button class="btn btn-sm btn-outline" type="submit" style="padding:.2rem .4rem;font-size:.7rem;">Make Primary</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="/admin?module=rooms" style="display:inline;">
                  <?= csrf_field() ?><input type="hidden" name="action" value="remove_room_photo">
                  <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>"><input type="hidden" name="media_id" value="<?= (int)$cp['media_id'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit" style="padding:.2rem .4rem;font-size:.7rem;">&times;</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
          <form method="post" action="/admin?module=rooms" enctype="multipart/form-data" style="display:flex;gap:.5rem;align-items:flex-end;flex-wrap:wrap;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_room_photos">
            <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
            <div><label style="font-size:.72rem;display:block;color:var(--muted);">Upload New Photo(s)</label><input type="file" name="photos[]" accept="image/*" multiple required></div>
            <button class="btn btn-sm btn-dark" type="submit">Upload &amp; Attach</button>
          </form>
          <form method="post" action="/admin?module=rooms" style="display:flex;gap:.5rem;align-items:flex-end;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="attach_existing_photo">
            <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
            <div><label style="font-size:.72rem;display:block;color:var(--muted);">Or Pick from Media Library</label>
              <select name="media_id" style="padding:.35rem .5rem;border:1px solid var(--line);border-radius:5px;">
                <?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>">#<?= (int)$m['id'] ?> - <?= e($m['title']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <button class="btn btn-sm btn-outline" type="submit">Attach</button>
          </form>
        </div>
      </div>

      <!-- Physical Room Units for this Category -->
      <div style="border-top:1px solid var(--line);padding-top:1rem;">
        <h4 style="font-size:.95rem;margin-bottom:.65rem;">Physical Room Units in <?= e($cat['name']) ?> (<?= count($catUnits) ?>)</h4>
        <div class="table-wrap" style="margin-bottom:.9rem;">
          <table class="data-table">
            <thead><tr><th>Room No</th><th>Floor</th><th>Operational Status</th><th>Bookable</th><th>Notes</th><th>Delete</th></tr></thead>
            <tbody>
              <?php foreach ($catUnits as $u): ?>
                <tr>
                  <td><strong><?= e($u['room_number']) ?></strong></td>
                  <td><?= e($u['floor_label']) ?></td>
                  <td><span class="badge <?= status_badge_class($u['status']) ?>"><?= e(human_status($u['status'])) ?></span></td>
                  <td><?= (int)$u['is_bookable'] ? 'Yes' : 'Closed' ?></td>
                  <td><?= e($u['notes'] ?: '-') ?></td>
                  <td>
                    <form method="post" action="/admin?module=rooms" onsubmit="return confirm('Remove physical room <?= e($u['room_number']) ?>?');">
                      <?= csrf_field() ?><input type="hidden" name="action" value="delete_unit"><input type="hidden" name="unit_id" value="<?= (int)$u['id'] ?>">
                      <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <form method="post" action="/admin?module=rooms" style="display:flex;gap:.55rem;flex-wrap:wrap;align-items:flex-end;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_unit">
          <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
          <div><label style="font-size:.72rem;display:block;">Room Number</label><input type="text" name="room_number" placeholder="e.g. 104" required style="padding:.4rem .6rem;border:1px solid var(--line);border-radius:5px;width:110px;"></div>
          <div><label style="font-size:.72rem;display:block;">Floor</label><input type="text" name="floor_label" value="Floor 1" style="padding:.4rem .6rem;border:1px solid var(--line);border-radius:5px;width:120px;"></div>
          <div><label style="font-size:.72rem;display:block;">Notes</label><input type="text" name="notes" placeholder="Optional" style="padding:.4rem .6rem;border:1px solid var(--line);border-radius:5px;width:180px;"></div>
          <button class="btn btn-sm btn-dark" type="submit">+ Add Physical Unit</button>
        </form>
      </div>
    </div>
  </details>
  <?php endforeach; ?>
</div>

<!-- Add New Room Category -->
<div class="card">
  <div class="card-head"><h3>Add New Room Category</h3></div>
  <form method="post" action="/admin?module=rooms">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_category">
    <div class="form-row">
      <div class="field"><label>Category Name</label><input type="text" name="name" placeholder="e.g. Ambassador Suite" required></div>
      <div class="field"><label>Code</label><input type="text" name="code" placeholder="AMB" required></div>
      <div class="field"><label>Nightly Rate (₦)</label><input type="number" step="0.01" name="base_rate" required></div>
      <div class="field"><label>Max Guests</label><input type="number" name="max_occupancy" value="2" min="1"></div>
    </div>
    <div class="form-row">
      <div class="field"><label>Bed Configuration</label><input type="text" name="bed_configuration" value="King bed"></div>
      <div class="field"><label>Size (m²)</label><input type="number" name="room_size_sqm" value="40"></div>
      <div class="field"><label>Bathroom</label><input type="text" name="bathroom_facilities" value="En-suite bathroom"></div>
      <div class="field"><label>Primary Photo</label>
        <select name="primary_media_id">
          <?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>">#<?= (int)$m['id'] ?> - <?= e($m['title']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="field"><label>Short Description</label><input type="text" name="short_description" required></div>
    <div class="field"><label>Full Description</label><textarea name="full_description" rows="2" required></textarea></div>
    <div class="field"><label>Features (one per line)</label><textarea name="amenities_lines" rows="3"></textarea></div>
    <button class="btn btn-primary" type="submit">Create Room Category</button>
  </form>
</div>
