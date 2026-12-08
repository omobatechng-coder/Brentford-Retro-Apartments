<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(7, 'Amenities at Brentford Retro Apartments', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Everything You Need, Done Beautifully</h1>
    <ul class="breadcrumb-trail">
      <li><a href="/">Home</a></li><li>/</li><li>Amenities</li>
    </ul>
    <p class="breadcrumb-lead">Executive modern amenities designed to complement the classic warmth of Brentford Retro Apartments in Ungwan Rimi, Kaduna.</p>
  </div>
</section>

<section class="spad">
  <div class="container">
    <div class="services-grid" style="margin-bottom:44px;">
      <?php foreach ($amenities as $a): ?>
        <article class="service-item">
          <div class="service-icon"><?= app_icon($a['icon_key']) ?></div>
          <h3><?= e($a['name']) ?></h3>
          <p><?= e($a['full_description'] ?: $a['short_description']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;">
      <a class="btn btn-primary" href="/reservations">Reserve Your Suite</a>
    </div>
  </div>
</section>
