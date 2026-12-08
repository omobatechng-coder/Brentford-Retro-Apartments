<?php
$hotelName = Settings::get('hotel_name', 'Brentford Retro Apartments');
$heroId = (int)($page['hero_media_id'] ?? Settings::get('about_media_id', '8'));
?>
<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag($heroId, $hotelName, '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li>About Us</li></ul>
    <h1><?= e($page['title'] ?? 'A Retro Soul, A Modern Heart') ?></h1>
    <p class="lead"><?= e($page['subtitle'] ?? 'Vintage Elegance, Modern Comfort — Kaduna, Nigeria') ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap split-grid">
    <div class="story-text">
      <span class="eyebrow eyebrow-dark">Our Story</span>
      <div><?= safe_html((string)($page['body_html'] ?? '')) ?></div>
      <div style="margin-top:1.8rem;display:flex;gap:.85rem;flex-wrap:wrap;">
        <a class="btn btn-primary" href="/rooms">Explore Our Suites</a>
        <a class="btn btn-outline" href="/reservations">Book Your Stay</a>
      </div>
    </div>
    <div class="split-media">
      <?= MediaManager::pictureTag($heroId, 'Reception at ' . $hotelName) ?>
    </div>
  </div>
</section>

<section class="section section-cream">
  <div class="wrap">
    <div class="section-head">
      <span class="eyebrow eyebrow-dark">The Brentford Experience</span>
      <h2>Classic Charm, Executive Hospitality</h2>
      <div class="hairline"></div>
    </div>
    <div class="gallery-grid">
      <div class="panel">
        <h3 style="margin-bottom:.55rem;">Vintage Elegance</h3>
        <p style="font-size:.92rem;color:var(--muted);">Rich tones, ornate detailing, curated retro furnishings, and warm ambient lighting throughout every space.</p>
      </div>
      <div class="panel">
        <h3 style="margin-bottom:.55rem;">Executive Comfort</h3>
        <p style="font-size:.92rem;color:var(--muted);">High-speed Wi-Fi, plush bedding, full air conditioning, uninterrupted power backup, and dedicated workspaces.</p>
      </div>
      <div class="panel">
        <h3 style="margin-bottom:.55rem;">Serene Ungwan Rimi Location</h3>
        <p style="font-size:.92rem;color:var(--muted);">Situated at <?= e(Settings::get('official_address')) ?> with fenced, guarded on-site parking.</p>
      </div>
    </div>
  </div>
</section>
