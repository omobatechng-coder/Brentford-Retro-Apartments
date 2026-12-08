<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag(1, $page['title'] ?? 'Policy', '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li><?= e($page['title'] ?? 'Policy') ?></li></ul>
    <h1><?= e($page['title'] ?? 'Hotel Policy') ?></h1>
    <p class="lead"><?= e($page['subtitle'] ?? '') ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap-narrow">
    <div class="panel" style="line-height:1.85;">
      <?= safe_html((string)($page['body_html'] ?? '')) ?>
      <hr style="border:none;border-top:1px solid var(--line);margin:2rem 0 1.2rem;">
      <p style="font-size:.84rem;color:var(--muted);">Last updated: <?= e(!empty($page['updated_at']) ? date('d M Y', strtotime($page['updated_at'])) : date('d M Y')) ?> · <?= e(Settings::get('hotel_name', 'Brentford Retro Apartments')) ?>, <?= e(Settings::get('official_address')) ?></p>
    </div>
  </div>
</section>
