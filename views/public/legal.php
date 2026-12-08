<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(8, $page['title'] ?? 'Policy', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1><?= e($page['title'] ?? 'Hotel Policy') ?></h1>
    <ul class="breadcrumb-trail"><li><a href="/">Home</a></li><li>/</li><li><?= e($page['title'] ?? 'Policy') ?></li></ul>
    <p class="breadcrumb-lead"><?= e($page['subtitle'] ?? '') ?></p>
  </div>
</section>

<section class="spad">
  <div class="container-narrow">
    <div class="panel" style="line-height:1.85;">
      <?= safe_html((string)($page['body_html'] ?? '')) ?>
      <hr style="border:none;border-top:1px solid var(--line);margin:28px 0 18px;">
      <p style="font-size:13.5px;color:var(--muted);">Last updated: <?= e(!empty($page['updated_at']) ? date('d M Y', strtotime($page['updated_at'])) : date('d M Y')) ?> | <?= e(Settings::get('hotel_name', 'Brentford Retro Apartments')) ?>, <?= e(Settings::get('official_address')) ?></p>
    </div>
  </div>
</section>
