<div class="card">
  <div class="card-head">
    <h2>Homepage Hero Slides (100% Editable - Never Hardcoded)</h2>
    <a class="btn btn-sm btn-outline" href="/" target="_blank">Preview Live Homepage &rarr;</a>
  </div>

  <?php foreach ($heroSlides as $hs): ?>
    <div style="border:1px solid var(--line);border-radius:9px;padding:1.1rem;margin-bottom:1rem;background:var(--cream);display:grid;grid-template-columns:220px 1fr;gap:1.25rem;align-items:start;">
      <div>
        <img src="<?= e(MediaManager::url((int)$hs['media_id'], true)) ?>" alt="" style="width:100%;aspect-ratio:16/10;object-fit:cover;border-radius:7px;margin-bottom:.55rem;">
        <span class="badge <?= (int)$hs['is_active'] ? 'badge-success' : 'badge-neutral' ?>"><?= (int)$hs['is_active'] ? 'Active Slide' : 'Hidden' ?> · Order #<?= (int)$hs['sort_order'] ?></span>
      </div>
      <form method="post" action="/admin?module=homepage" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_hero_slide">
        <input type="hidden" name="id" value="<?= (int)$hs['id'] ?>">
        <div class="form-row">
          <div class="field"><label>Eyebrow</label><input type="text" name="eyebrow" value="<?= e($hs['eyebrow'] ?? '') ?>"></div>
          <div class="field"><label>Headline</label><input type="text" name="headline" value="<?= e($hs['headline']) ?>" required></div>
        </div>
        <div class="field"><label>Supporting Text</label><textarea name="subheadline" rows="2"><?= e($hs['subheadline'] ?? '') ?></textarea></div>
        <div class="form-row">
          <div class="field"><label>Primary CTA Text</label><input type="text" name="cta_primary_text" value="<?= e($hs['cta_primary_text'] ?? '') ?>"></div>
          <div class="field"><label>Primary CTA URL</label><input type="text" name="cta_primary_url" value="<?= e($hs['cta_primary_url'] ?? '') ?>"></div>
          <div class="field"><label>Secondary CTA Text</label><input type="text" name="cta_secondary_text" value="<?= e($hs['cta_secondary_text'] ?? '') ?>"></div>
          <div class="field"><label>Secondary CTA URL</label><input type="text" name="cta_secondary_url" value="<?= e($hs['cta_secondary_url'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
          <div class="field"><label>Select Hero Image from Media Library</label>
            <select name="media_id">
              <?php foreach ($allMedia as $m): ?>
                <option value="<?= (int)$m['id'] ?>" <?= (int)$hs['media_id'] === (int)$m['id'] ? 'selected' : '' ?>>#<?= (int)$m['id'] ?> - <?= e($m['title']) ?> (<?= e($m['section_tag']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>Or Upload New Hero Photo Directly</label><input type="file" name="new_hero_image" accept="image/*"></div>
          <div class="field"><label>Overlay Opacity (0.1–0.85)</label><input type="number" step="0.02" min="0.1" max="0.85" name="overlay_opacity" value="<?= e((string)$hs['overlay_opacity']) ?>"></div>
          <div class="field"><label>Order &amp; Status</label>
            <div style="display:flex;gap:.4rem;">
              <input type="number" name="sort_order" value="<?= (int)$hs['sort_order'] ?>" style="width:70px;">
              <select name="is_active"><option value="1" <?= (int)$hs['is_active'] ? 'selected' : '' ?>>Active</option><option value="0" <?= !(int)$hs['is_active'] ? 'selected' : '' ?>>Hidden</option></select>
            </div>
          </div>
        </div>
        <div style="display:flex;gap:.5rem;">
          <button class="btn btn-sm btn-primary" type="submit">Save Hero Slide</button>
          <button class="btn btn-sm btn-danger" type="submit" name="delete_slide" value="1" onclick="return confirm('Delete this hero slide?');">Delete</button>
        </div>
      </form>
    </div>
  <?php endforeach; ?>

  <details style="margin-top:1rem;border:1px dashed var(--gold);padding:1rem;border-radius:8px;">
    <summary style="cursor:pointer;font-weight:600;color:var(--burgundy);">+ Add New Hero Carousel Slide</summary>
    <form method="post" action="/admin?module=homepage" enctype="multipart/form-data" style="margin-top:.9rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_hero_slide">
      <div class="form-row">
        <div class="field"><label>Eyebrow</label><input type="text" name="eyebrow" value="Brentford Retro Apartments · Kaduna"></div>
        <div class="field"><label>Headline</label><input type="text" name="headline" required></div>
      </div>
      <div class="field"><label>Supporting Text</label><textarea name="subheadline" rows="2"></textarea></div>
      <div class="form-row">
        <div class="field"><label>Upload Hero Image</label><input type="file" name="new_hero_image" accept="image/*"></div>
        <div class="field"><label>Or Select from Media Library</label>
          <select name="media_id"><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>">#<?= (int)$m['id'] ?> - <?= e($m['title']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="field"><label>Primary Button</label><input type="text" name="cta_primary_text" value="Reserve Your Stay"></div>
        <div class="field"><label>Primary URL</label><input type="text" name="cta_primary_url" value="/reservations"></div>
      </div>
      <input type="hidden" name="is_active" value="1"><input type="hidden" name="overlay_opacity" value="0.46"><input type="hidden" name="sort_order" value="<?= count($heroSlides) + 1 ?>">
      <button class="btn btn-primary btn-sm" type="submit">Add Hero Slide</button>
    </form>
  </details>
</div>

<!-- Homepage Brand Story & Section Order/Visibility Manager -->
<div class="grid-2">
  <div class="card">
    <div class="card-head"><h3>Homepage Sections Order, Headings &amp; Visibility</h3></div>
    <?php foreach ($sections as $sec): ?>
      <form method="post" action="/admin?module=homepage" style="border-bottom:1px solid var(--line);padding:.75rem 0;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_section">
        <input type="hidden" name="id" value="<?= (int)$sec['id'] ?>">
        <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin-bottom:.4rem;">
          <span class="badge <?= $sec['section_type'] === 'custom' ? 'badge-info' : 'badge-neutral' ?>"><?= e($sec['section_key']) ?></span>
          <input type="number" name="sort_order" value="<?= (int)$sec['sort_order'] ?>" style="width:64px;padding:.3rem;border:1px solid var(--line);border-radius:5px;" title="Display Order">
          <input type="text" name="heading" value="<?= e($sec['heading']) ?>" style="flex:1;min-width:180px;padding:.32rem .5rem;border:1px solid var(--line);border-radius:5px;">
          <select name="is_published" style="padding:.32rem;border:1px solid var(--line);border-radius:5px;font-size:.8rem;">
            <option value="1" <?= (int)$sec['is_published'] ? 'selected' : '' ?>>Published</option>
            <option value="0" <?= !(int)$sec['is_published'] ? 'selected' : '' ?>>Hidden</option>
          </select>
          <button class="btn btn-sm btn-outline" type="submit">Save</button>
        </div>
        <input type="text" name="subheading" value="<?= e($sec['subheading'] ?? '') ?>" placeholder="Subheading / Intro" style="width:100%;padding:.28rem .5rem;border:1px solid var(--line);border-radius:5px;font-size:.8rem;color:var(--muted);">
      </form>
    <?php endforeach; ?>
  </div>

  <div>
    <div class="card">
      <div class="card-head"><h3>Homepage Story, Quote &amp; Images</h3></div>
      <form method="post" action="/admin?module=homepage">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_homepage_copy">
        <div class="field"><label>About Section Heading</label><input type="text" name="homepage_story_heading" value="<?= e(Settings::get('homepage_story_heading')) ?>"></div>
        <div class="field"><label>About Story Copy (separate paragraphs with blank line)</label><textarea name="homepage_story_body" rows="5"><?= e(Settings::get('homepage_story_body')) ?></textarea></div>
        <div class="field"><label>About Card Quote</label><input type="text" name="homepage_about_quote" value="<?= e(Settings::get('homepage_about_quote')) ?>"></div>
        <div class="field"><label>Full-Width Banner Quote</label><input type="text" name="homepage_quote" value="<?= e(Settings::get('homepage_quote')) ?>"></div>
        <div class="form-row">
          <div class="field"><label>About Section Photo 1</label>
            <select name="about_media_id"><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>" <?= (int)Settings::get('about_media_id') === (int)$m['id'] ? 'selected' : '' ?>>#<?= (int)$m['id'] ?>: <?= e($m['title']) ?></option><?php endforeach; ?></select>
          </div>
          <div class="field"><label>About Section Photo 2</label>
            <select name="about_secondary_media_id"><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>" <?= (int)Settings::get('about_secondary_media_id', '2') === (int)$m['id'] ? 'selected' : '' ?>>#<?= (int)$m['id'] ?>: <?= e($m['title']) ?></option><?php endforeach; ?></select>
          </div>
          <div class="field"><label>Brand Logo Asset</label>
            <select name="logo_media_id"><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>" <?= (int)Settings::get('logo_media_id') === (int)$m['id'] ? 'selected' : '' ?>>#<?= (int)$m['id'] ?>: <?= e($m['title']) ?></option><?php endforeach; ?></select>
          </div>
        </div>
        <button class="btn btn-primary btn-sm" type="submit">Update Homepage Copy &amp; Visuals</button>
      </form>
    </div>

    <div class="card">
      <div class="card-head"><h3>Create Custom Homepage Section</h3></div>
      <form method="post" action="/admin?module=homepage">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_custom_section">
        <div class="form-row">
          <div class="field"><label>Eyebrow</label><input type="text" name="eyebrow" placeholder="e.g. Executive Events"></div>
          <div class="field"><label>Heading</label><input type="text" name="heading" required></div>
        </div>
        <div class="field"><label>Content</label><textarea name="body_html" rows="3" required></textarea></div>
        <div class="form-row">
          <div class="field"><label>Optional Image</label>
            <select name="media_id"><option value="">None</option><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>">#<?= (int)$m['id'] ?> - <?= e($m['title']) ?></option><?php endforeach; ?></select>
          </div>
          <div class="field"><label>Button Text</label><input type="text" name="cta_text" placeholder="Optional"></div>
          <div class="field"><label>Button URL</label><input type="text" name="cta_url" placeholder="/contact"></div>
        </div>
        <button class="btn btn-dark btn-sm" type="submit">+ Add Section to Homepage</button>
      </form>
    </div>
  </div>
</div>
