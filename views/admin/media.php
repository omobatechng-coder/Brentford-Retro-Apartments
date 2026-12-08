<div class="card">
  <div class="card-head">
    <h2>Upload New Images to Central Media Library</h2>
    <span style="font-size:.8rem;color:var(--muted);">Auto-optimizes JPEG/PNG, generates WebP &amp; thumbnails · Max 8 MB per file</span>
  </div>
  <form method="post" action="/admin?module=media" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="upload_media">
    <div class="form-row">
      <div class="field"><label>Select Image File(s) - Multiple Supported</label><input id="multiMediaInput" type="file" name="files[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required></div>
      <div class="field"><label>Assign Section Tag</label>
        <select name="section_tag">
          <option value="hero">Homepage Hero</option>
          <option value="rooms">Rooms &amp; Suites</option>
          <option value="cafe">Café &amp; Lounge</option>
          <option value="reception">Reception &amp; Lobby</option>
          <option value="bathrooms">Bathrooms</option>
          <option value="amenities">Amenities</option>
          <option value="offers">Special Offers / Banners</option>
          <option value="gallery">General Gallery</option>
          <option value="brand">Brand / Logo</option>
        </select>
      </div>
      <div class="field"><label>Default Title (Optional)</label><input type="text" name="title" placeholder="Auto-filled from filename if blank"></div>
      <div class="field"><label>SEO Alt Text (Optional)</label><input type="text" name="alt_text" placeholder="Descriptive accessibility ALT text"></div>
    </div>
    <div id="uploadPreviewGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.75rem;margin-bottom:1rem;"></div>
    <button class="btn btn-primary" type="submit">Upload &amp; Optimize Images</button>
  </form>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Managed Media Library (<?= count($mediaItems) ?> Assets)</h2>
      <small style="color:var(--muted);">Drag &amp; drop cards to reorder · Use <strong>Replace File</strong> to swap any photo across the entire website instantly without broken links.</small>
    </div>
    <div style="display:flex;gap:.5rem;align-items:center;">
      <span id="reorderStatus" class="badge badge-success" style="display:none;"></span>
      <form method="get" action="/admin" style="display:flex;gap:.4rem;">
        <input type="hidden" name="module" value="media">
        <select name="tag" onchange="this.form.submit()" style="padding:.4rem .6rem;border:1px solid var(--line);border-radius:6px;font-size:.82rem;">
          <option value="">All Sections</option>
          <?php foreach (['hero','rooms','cafe','reception','bathrooms','amenities','offers','gallery','brand','general'] as $tg): ?>
            <option value="<?= e($tg) ?>" <?= $tagFilter === $tg ? 'selected' : '' ?>><?= e(ucfirst($tg)) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
  </div>

  <div class="media-grid" id="sortableMediaGrid" data-csrf="<?= e(csrf_token()) ?>">
    <?php foreach ($mediaItems as $m): ?>
      <div class="media-card" data-media-id="<?= (int)$m['id'] ?>">
        <div class="media-thumb">
          <img src="<?= e(MediaManager::url((int)$m['id'], true)) ?>" alt="<?= e($m['alt_text']) ?>" style="object-position:<?= (int)$m['focal_x'] ?>% <?= (int)$m['focal_y'] ?>%;">
          <span class="badge <?= (int)$m['is_visible'] ? 'badge-success' : 'badge-neutral' ?>" style="position:absolute;top:8px;left:8px;">#<?= (int)$m['id'] ?> · <?= e($m['section_tag']) ?></span>
        </div>
        <div class="media-meta">
          <form method="post" action="/admin?module=media">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_media_meta">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <input type="text" name="title" value="<?= e($m['title']) ?>" placeholder="Title" style="width:100%;padding:.35rem .45rem;border:1px solid var(--line);border-radius:5px;font-size:.8rem;margin-bottom:.35rem;font-weight:600;">
            <input type="text" name="alt_text" value="<?= e($m['alt_text']) ?>" placeholder="SEO ALT text" style="width:100%;padding:.32rem .45rem;border:1px solid var(--line);border-radius:5px;font-size:.76rem;margin-bottom:.35rem;">
            <div style="display:flex;gap:.35rem;margin-bottom:.35rem;">
              <select name="section_tag" style="flex:1;padding:.3rem;border:1px solid var(--line);border-radius:5px;font-size:.75rem;">
                <?php foreach (['hero','rooms','cafe','reception','bathrooms','amenities','offers','gallery','brand','general'] as $tg): ?>
                  <option value="<?= e($tg) ?>" <?= $m['section_tag'] === $tg ? 'selected' : '' ?>><?= e($tg) ?></option>
                <?php endforeach; ?>
              </select>
              <input type="number" name="focal_x" min="0" max="100" value="<?= (int)$m['focal_x'] ?>" title="Focal X %" style="width:52px;padding:.3rem;border:1px solid var(--line);border-radius:5px;font-size:.74rem;">
              <input type="number" name="focal_y" min="0" max="100" value="<?= (int)$m['focal_y'] ?>" title="Focal Y %" style="width:52px;padding:.3rem;border:1px solid var(--line);border-radius:5px;font-size:.74rem;">
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:.74rem;color:var(--muted);margin-bottom:.45rem;">
              <label><input type="checkbox" name="is_visible" value="1" <?= (int)$m['is_visible'] ? 'checked' : '' ?>> Visible</label>
              <span><?= (int)$m['width'] ?>×<?= (int)$m['height'] ?> · <?= round((int)$m['file_size']/1024) ?>KB</span>
            </div>
            <button class="btn btn-sm btn-outline" type="submit" style="width:100%;">Save Metadata</button>
          </form>

          <!-- In-place File Replacement (Zero Broken Links) -->
          <form method="post" action="/admin?module=media" enctype="multipart/form-data" style="border-top:1px dashed var(--line);padding-top:.45rem;display:flex;gap:.35rem;align-items:center;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="replace_media">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <input type="file" name="replacement_file" accept="image/*" required style="font-size:.7rem;width:130px;">
            <button class="btn btn-sm btn-dark" type="submit" style="padding:.25rem .5rem;font-size:.72rem;">Replace</button>
          </form>

          <form method="post" action="/admin?module=media" onsubmit="return confirm('Safely delete this image? Referenced sections fall back cleanly without broken links.');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_media">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit" style="width:100%;">Delete Image</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
