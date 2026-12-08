<div class="grid-2" style="margin-bottom:1.25rem;">
  <div class="card">
    <div class="card-head"><h2>Google Analytics, Search Console &amp; Technical SEO</h2></div>
    <form method="post" action="/admin?module=seo">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_seo_integrations">
      <div class="field"><label>Google Analytics 4 Measurement ID</label><input type="text" name="ga_measurement_id" value="<?= e(Settings::get('ga_measurement_id')) ?>" placeholder="G-XXXXXXXXXX"></div>
      <div class="field"><label>Google Search Console Verification Meta Code</label><input type="text" name="gsc_verification_code" value="<?= e(Settings::get('gsc_verification_code')) ?>" placeholder="Paste verification token"></div>
      <div class="field"><label>Google Business / Review Link</label><input type="url" name="google_review_url" value="<?= e(Settings::get('google_review_url')) ?>" placeholder="https://g.page/r/..."></div>
      <button class="btn btn-primary btn-sm" type="submit">Save SEO Integrations</button>
    </form>
    <div style="margin-top:1rem;padding-top:.85rem;border-top:1px solid var(--line);display:flex;gap:.75rem;flex-wrap:wrap;font-size:.82rem;">
      <a class="btn btn-sm btn-outline" href="/sitemap.xml" target="_blank">Inspect /sitemap.xml &rarr;</a>
      <a class="btn btn-sm btn-outline" href="/robots.txt" target="_blank">Inspect /robots.txt &rarr;</a>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>Location, Standardised Address &amp; Google Maps</h2></div>
    <form method="post" action="/admin?module=seo">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_location">
      <div class="field"><label>Standardised Official Address (used across Nav, Footer, Invoices &amp; Schema)</label><input type="text" name="official_address" value="<?= e(Settings::get('official_address')) ?>" required></div>
      <div class="field"><label>Google Maps Search Query</label><input type="text" name="map_embed_query" value="<?= e(Settings::get('map_embed_query')) ?>"></div>
      <div class="form-row">
        <div class="field"><label>Latitude</label><input type="text" name="map_lat" value="<?= e(Settings::get('map_lat')) ?>"></div>
        <div class="field"><label>Longitude</label><input type="text" name="map_lng" value="<?= e(Settings::get('map_lng')) ?>"></div>
      </div>
      <button class="btn btn-dark btn-sm" type="submit">Save Location &amp; Map</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>Per-Page Meta Titles, Descriptions &amp; Open Graph</h2></div>
  <?php foreach ($seoPages as $sp): ?>
    <form method="post" action="/admin?module=seo" style="border-bottom:1px solid var(--line);padding:.9rem 0;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_page_seo">
      <input type="hidden" name="id" value="<?= (int)$sp['id'] ?>">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem;">
        <strong>Page: <code><?= e($sp['page_key']) ?></code> (<?= e($sp['canonical_path']) ?>)</strong>
        <button class="btn btn-sm btn-primary" type="submit">Save Page SEO</button>
      </div>
      <div class="form-row">
        <div class="field"><label>Meta Title</label><input type="text" name="meta_title" value="<?= e($sp['meta_title']) ?>" required></div>
        <div class="field"><label>Open Graph Share Image</label>
          <select name="og_media_id"><?php foreach ($allMedia as $m): ?><option value="<?= (int)$m['id'] ?>" <?= (int)$sp['og_media_id'] === (int)$m['id'] ? 'selected' : '' ?>>#<?= (int)$m['id'] ?> — <?= e($m['title']) ?></option><?php endforeach; ?></select>
        </div>
      </div>
      <div class="field" style="margin-bottom:0;"><label>Meta Description</label><textarea name="meta_description" rows="2" required><?= e($sp['meta_description']) ?></textarea></div>
    </form>
  <?php endforeach; ?>
</div>
