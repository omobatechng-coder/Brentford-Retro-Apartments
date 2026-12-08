<?php
$cafeHero = (int)Settings::get('cafe_hero_media_id', '7');
$totalMenuItems = 0;
foreach ($byCat as $arr) { $totalMenuItems += count($arr); }
?>
<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag($cafeHero, 'Brentford Café & Lounge', '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li>Café &amp; Lounge</li></ul>
    <h1>Brentford Café &amp; Lounge</h1>
    <p class="lead"><?= e(Settings::get('cafe_intro', 'In-house café serving continental breakfast, coffee and light meals daily.')) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap split-grid" style="margin-bottom:3.5rem;">
    <div class="story-text">
      <span class="eyebrow eyebrow-dark">Dining &amp; Refreshments</span>
      <h2>An Intimate Lounge for Morning Coffee &amp; Quiet Evenings</h2>
      <p><?= e(Settings::get('cafe_intro')) ?></p>
      <div class="panel" style="padding:1.25rem;background:var(--cream);margin-top:1.25rem;">
        <strong style="display:block;font-size:.76rem;letter-spacing:.15em;text-transform:uppercase;color:var(--burgundy);margin-bottom:.35rem;">Opening Hours</strong>
        <span><?= e(Settings::get('cafe_hours')) ?></span>
      </div>
    </div>
    <div class="split-media"><?= MediaManager::pictureTag($cafeHero, 'In-House Café interior') ?></div>
  </div>

  <?php if (!empty($specials)): ?>
    <div class="wrap" style="margin-bottom:3.5rem;">
      <div class="section-head" style="margin-bottom:2rem;">
        <span class="eyebrow eyebrow-dark">Chef Highlights</span>
        <h2>Today's Specials</h2>
        <div class="hairline"></div>
      </div>
      <div class="gallery-grid">
        <?php foreach ($specials as $sp): ?>
          <div class="panel">
            <?php if (!empty($sp['media_id'])): ?>
              <div style="border-radius:8px;overflow:hidden;aspect-ratio:16/10;margin-bottom:1rem;"><?= MediaManager::pictureTag((int)$sp['media_id'], $sp['name']) ?></div>
            <?php endif; ?>
            <div style="display:flex;justify-content:space-between;align-items:baseline;gap:.5rem;">
              <h3 style="font-size:1.15rem;"><?= e($sp['name']) ?></h3>
              <strong style="color:var(--burgundy);"><?= e(money($sp['price'])) ?></strong>
            </div>
            <?php if (!empty($sp['description'])): ?><p style="font-size:.88rem;color:var(--muted);margin-top:.4rem;"><?= e($sp['description']) ?></p><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="wrap">
    <?php if ($totalMenuItems > 0): ?>
      <div class="section-head" style="margin-bottom:2.2rem;">
        <span class="eyebrow eyebrow-dark">Our Menu</span>
        <h2>Café &amp; Lounge Menu</h2>
        <div class="hairline"></div>
      </div>
      <div class="room-grid">
        <?php foreach ($categories as $cat): $list = $byCat[(int)$cat['id']] ?? []; if (!$list) continue; ?>
          <div class="panel">
            <h3 style="font-size:1.35rem;color:var(--burgundy);margin-bottom:.35rem;"><?= e($cat['name']) ?></h3>
            <?php if (!empty($cat['description'])): ?><p style="font-size:.86rem;color:var(--muted);margin-bottom:1.1rem;"><?= e($cat['description']) ?></p><?php endif; ?>
            <?php foreach ($list as $it): ?>
              <div style="padding:.85rem 0;border-bottom:1px dashed var(--line);display:flex;justify-content:space-between;gap:1rem;">
                <div>
                  <strong style="display:block;font-size:.98rem;"><?= e($it['name']) ?></strong>
                  <?php if (!empty($it['description'])): ?><span style="font-size:.84rem;color:var(--muted);"><?= e($it['description']) ?></span><?php endif; ?>
                </div>
                <strong style="color:var(--walnut);white-space:nowrap;"><?= e(money($it['price'])) ?></strong>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="panel" style="max-width:740px;margin:0 auto;text-align:center;">
        <h3 style="font-size:1.35rem;margin-bottom:.6rem;">Daily Menu Available at Reception &amp; Lounge</h3>
        <p style="color:var(--muted);margin-bottom:1.25rem;">Our in-house café serves continental breakfast, freshly brewed coffee, and light meals daily. Management publishes seasonal menu items directly from the hotel portal — or ask our front desk for today's offerings.</p>
        <a class="btn btn-whatsapp btn-sm" href="https://wa.me/<?= e(wa_digits(Settings::get('whatsapp_number', '+2348121016655'))) ?>?text=<?= rawurlencode('Hello Brentford Retro Apartments, could you share today\'s Café menu?') ?>" target="_blank" rel="noopener">Enquire via WhatsApp</a>
      </div>
    <?php endif; ?>
  </div>
</section>
