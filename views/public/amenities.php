<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag(1, 'Amenities at Brentford Retro Apartments', '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li>Amenities</li></ul>
    <h1>Everything You Need, Done Beautifully</h1>
    <p class="lead">Executive modern amenities designed to complement the classic warmth of Brentford Retro Apartments in Ungwan Rimi, Kaduna.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="room-grid">
      <?php foreach ($amenities as $a): ?>
        <article class="room-card">
          <?php if (!empty($a['media_id'])): ?>
            <div class="room-photo"><?= MediaManager::pictureTag((int)$a['media_id'], $a['name']) ?></div>
          <?php endif; ?>
          <div class="room-body">
            <div style="display:flex;align-items:center;gap:.85rem;margin-bottom:.75rem;">
              <div class="amen-icon" style="margin:0;"><?= app_icon($a['icon_key']) ?></div>
              <h2 style="font-size:1.35rem;"><?= e($a['name']) ?></h2>
            </div>
            <p class="desc" style="margin-bottom:0;"><?= e($a['full_description'] ?: $a['short_description']) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:3rem;">
      <a class="btn btn-primary" href="/reservations">Reserve Your Suite</a>
    </div>
  </div>
</section>
