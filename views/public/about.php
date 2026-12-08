<?php
$hotelName   = Settings::get('hotel_name', 'Brentford Retro Apartments');
$heroId      = (int)($page['hero_media_id'] ?? Settings::get('about_media_id', '8'));
$aboutPhoto2 = (int)Settings::get('about_secondary_media_id', '2');
?>
<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag($heroId, $hotelName, '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1><?= e($page['title'] ?? 'A Retro Soul, A Modern Heart') ?></h1>
    <ul class="breadcrumb-trail">
      <li><a href="/">Home</a></li><li>/</li><li>About Us</li>
    </ul>
    <p class="breadcrumb-lead"><?= e($page['subtitle'] ?? 'Vintage Elegance, Modern Comfort in Kaduna, Nigeria') ?></p>
  </div>
</section>

<section class="spad">
  <div class="container about-grid">
    <div>
      <span style="font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:10px;">Our Story</span>
      <div style="font-size:16px;line-height:1.8;"><?= safe_html((string)($page['body_html'] ?? '')) ?></div>
      <div style="margin-top:26px;display:flex;gap:22px;align-items:center;flex-wrap:wrap;">
        <a class="btn btn-primary" href="/rooms">Explore Our Suites</a>
        <a class="primary-btn" href="/reservations">Book Your Stay</a>
      </div>
    </div>
    <div class="about-dual-pics">
      <div class="about-pic-frame"><?= MediaManager::pictureTag($heroId, 'Reception at ' . $hotelName) ?></div>
      <div class="about-pic-frame"><?= MediaManager::pictureTag($aboutPhoto2, 'Classic Suite at ' . $hotelName) ?></div>
    </div>
  </div>
</section>

<section class="spad spad-cream">
  <div class="container">
    <div class="section-title">
      <span>The Brentford Experience</span>
      <h2>Classic Charm, Executive Hospitality</h2>
    </div>
    <div class="services-grid">
      <div class="panel">
        <h3 style="font-size:21px;margin-bottom:10px;">Vintage Elegance</h3>
        <p style="font-size:15px;">Rich tones, ornate detailing, curated retro furnishings, and warm ambient lighting throughout every space.</p>
      </div>
      <div class="panel">
        <h3 style="font-size:21px;margin-bottom:10px;">Executive Comfort</h3>
        <p style="font-size:15px;">High-speed Wi-Fi, plush bedding, full air conditioning, uninterrupted power backup, and dedicated workspaces.</p>
      </div>
      <div class="panel">
        <h3 style="font-size:21px;margin-bottom:10px;">Ungwan Rimi Location</h3>
        <p style="font-size:15px;">Situated at <?= e(Settings::get('official_address')) ?> with fenced, guarded on-site parking.</p>
      </div>
    </div>
  </div>
</section>
