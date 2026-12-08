<!-- Website Pages Editor -->
<div class="card">
  <div class="card-head"><h2>Website Pages CMS (About, Privacy Policy, Terms &amp; Conditions)</h2></div>
  <?php foreach ($pages as $pg): ?>
    <details style="border:1px solid var(--line);border-radius:8px;padding:.9rem 1.1rem;margin-bottom:.8rem;background:var(--cream);">
      <summary style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;">
        <strong><?= e($pg['title']) ?></strong>
        <span style="font-size:.8rem;color:var(--muted);">/<?= e($pg['slug']) ?> · <a href="/<?= e($pg['slug']) ?>" target="_blank" onclick="event.stopPropagation();">Preview &rarr;</a></span>
      </summary>
      <form method="post" action="/admin?module=cms" style="margin-top:1rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_page">
        <input type="hidden" name="id" value="<?= (int)$pg['id'] ?>">
        <div class="form-row">
          <div class="field"><label>Page Title</label><input type="text" name="title" value="<?= e($pg['title']) ?>" required></div>
          <div class="field"><label>Subtitle</label><input type="text" name="subtitle" value="<?= e($pg['subtitle'] ?? '') ?>"></div>
          <div class="field"><label>Banner Image</label>
            <select name="hero_media_id"><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>" <?= (int)$pg['hero_media_id'] === (int)$m['id'] ? 'selected' : '' ?>>#<?= (int)$m['id'] ?> — <?= e($m['title']) ?></option><?php endforeach; ?></select>
          </div>
        </div>
        <div class="field"><label>Page Body (HTML supported)</label><textarea name="body_html" rows="8"><?= e($pg['body_html']) ?></textarea></div>
        <button class="btn btn-primary btn-sm" type="submit">Publish Page Update</button>
      </form>
    </details>
  <?php endforeach; ?>
</div>

<div class="grid-2">
  <!-- Gallery Management -->
  <div class="card">
    <div class="card-head"><h3>Photo Gallery Management</h3><a class="btn btn-sm btn-outline" href="/gallery" target="_blank">View Gallery</a></div>
    <form method="post" action="/admin?module=cms" style="margin-bottom:1.1rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_gallery_item">
      <div class="form-row">
        <div class="field"><label>Image from Media Library</label>
          <select name="media_id" required><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>">#<?= (int)$m['id'] ?> — <?= e($m['title']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="field"><label>Category</label>
          <select name="category"><option value="suites">Suites</option><option value="lobby_reception">Lobby &amp; Reception</option><option value="cafe_lounge">Café &amp; Lounge</option><option value="bathrooms">Bathrooms</option><option value="experience">Experience</option></select>
        </div>
      </div>
      <div class="field"><label>Caption</label><input type="text" name="caption" required></div>
      <button class="btn btn-dark btn-sm" type="submit">Add to Gallery</button>
    </form>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Photo</th><th>Category &amp; Caption</th><th>Remove</th></tr></thead>
        <tbody>
          <?php foreach ($gallery as $g): ?>
            <tr>
              <td><img src="<?= e(MediaManager::url((int)$g['media_id'], true)) ?>" alt="" style="width:64px;height:44px;object-fit:cover;border-radius:5px;"></td>
              <td><span class="badge badge-neutral"><?= e($g['category']) ?></span><br><small><?= e($g['caption']) ?></small></td>
              <td>
                <form method="post" action="/admin?module=cms">
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete_gallery_item"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit">&times;</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- FAQs Management -->
  <div class="card">
    <div class="card-head"><h3>FAQs Management</h3><a class="btn btn-sm btn-outline" href="/faqs" target="_blank">View FAQs</a></div>
    <form method="post" action="/admin?module=cms" style="margin-bottom:1.1rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_faq">
      <div class="form-row">
        <div class="field"><label>Category</label><input type="text" name="category" value="Reservations"></div>
        <div class="field"><label>Question</label><input type="text" name="question" required></div>
      </div>
      <div class="field"><label>Answer</label><textarea name="answer" rows="2" required></textarea></div>
      <button class="btn btn-dark btn-sm" type="submit">Add FAQ</button>
    </form>
    <?php foreach ($faqs as $fq): ?>
      <div style="border-bottom:1px solid var(--line);padding:.6rem 0;display:flex;justify-content:space-between;gap:.75rem;">
        <div><strong><?= e($fq['question']) ?></strong><div style="font-size:.8rem;color:var(--muted);"><?= e($fq['answer']) ?></div></div>
        <form method="post" action="/admin?module=cms">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete_faq"><input type="hidden" name="id" value="<?= (int)$fq['id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit">&times;</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</div>
