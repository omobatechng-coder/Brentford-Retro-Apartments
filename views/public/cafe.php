<?php
$cafeHero = (int)Settings::get('cafe_hero_media_id', '7');
$totalMenuItems = 0;
foreach ($byCat as $arr) { $totalMenuItems += count($arr); }
?>
<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag($cafeHero, 'Brentford Cafe and Lounge', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Brentford Cafe &amp; Lounge</h1>
    <ul class="breadcrumb-trail"><li><a href="/">Home</a></li><li>/</li><li>Cafe &amp; Lounge</li></ul>
    <p class="breadcrumb-lead"><?= e(Settings::get('cafe_intro', 'In-house cafe serving continental breakfast, coffee and light meals daily.')) ?></p>
  </div>
</section>

<section class="spad">
  <div class="container about-grid" style="margin-bottom:56px;">
    <div>
      <span style="font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:8px;">Dining &amp; Refreshments</span>
      <h2 style="font-size:clamp(1.85rem,3.2vw,2.5rem);margin-bottom:16px;">An Intimate Lounge for Morning Coffee and Quiet Evenings</h2>
      <p style="margin-bottom:20px;"><?= e(Settings::get('cafe_intro')) ?></p>
      <div class="panel" style="padding:18px 20px;">
        <strong style="display:block;font-size:12px;letter-spacing:1.6px;text-transform:uppercase;color:var(--burgundy);margin-bottom:4px;">Service Hours</strong>
        <span><?= e(Settings::get('cafe_hours')) ?></span>
      </div>
    </div>
    <div class="about-pic-frame" style="aspect-ratio:16/10;"><?= MediaManager::pictureTag($cafeHero, 'In-House Cafe interior') ?></div>
  </div>

  <?php if (!empty($cafePhotos)): ?>
    <div class="container" style="margin-bottom:56px;">
      <div class="section-title" style="margin-bottom:30px;">
        <span>Inside Our Lounge</span>
        <h2>Cafe &amp; Dining Spaces</h2>
      </div>
      <div class="gallery-grid">
        <?php foreach ($cafePhotos as $cp): $fullUrl = MediaManager::url((int)$cp['id']); ?>
          <div class="gallery-item" data-lightbox-src="<?= e($fullUrl) ?>" data-lightbox-caption="<?= e($cp['title'] ?: 'Brentford Cafe') ?>" tabindex="0" role="button" aria-label="View <?= e($cp['title'] ?: 'Brentford Cafe') ?>">
            <?= MediaManager::pictureTag((int)$cp['id'], $cp['alt_text'] ?: $cp['title']) ?>
            <?php if (!empty($cp['title'])): ?>
              <div class="gallery-caption"><?= e($cp['title']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!empty($specials)): ?>
    <div class="container" style="margin-bottom:56px;">
      <div class="section-title" style="margin-bottom:32px;">
        <span>Kitchen Highlights</span>
        <h2>Today's Specials</h2>
      </div>
      <div class="gallery-grid">
        <?php foreach ($specials as $sp): ?>
          <div class="panel">
            <?php if (!empty($sp['media_id'])): ?>
              <div style="border-radius:10px;overflow:hidden;aspect-ratio:16/10;margin-bottom:14px;"><?= MediaManager::pictureTag((int)$sp['media_id'], $sp['name']) ?></div>
            <?php endif; ?>
            <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;">
              <h3 style="font-size:19px;"><?= e($sp['name']) ?></h3>
              <strong style="color:var(--burgundy);"><?= e(money($sp['price'])) ?></strong>
            </div>
            <?php if (!empty($sp['description'])): ?><p style="font-size:14.5px;color:var(--muted);margin-top:6px;"><?= e($sp['description']) ?></p><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="container">
    <?php if ($totalMenuItems > 0): ?>
      <div class="section-title" style="margin-bottom:36px;">
        <span>Our Menu</span>
        <h2>Cafe &amp; Lounge Menu</h2>
      </div>
      <div class="rooms-boxed-grid">
        <?php foreach ($categories as $cat): $list = $byCat[(int)$cat['id']] ?? []; if (!$list) continue; ?>
          <div class="panel">
            <h3 style="font-size:22px;color:var(--burgundy);margin-bottom:6px;"><?= e($cat['name']) ?></h3>
            <?php if (!empty($cat['description'])): ?><p style="font-size:14px;color:var(--muted);margin-bottom:16px;"><?= e($cat['description']) ?></p><?php endif; ?>
            <?php foreach ($list as $it): ?>
              <div style="padding:12px 0;border-bottom:1px dashed var(--line);display:flex;justify-content:space-between;gap:14px;">
                <div>
                  <strong style="display:block;font-size:15.5px;color:var(--ink);"><?= e($it['name']) ?></strong>
                  <?php if (!empty($it['description'])): ?><span style="font-size:13.5px;color:var(--muted);"><?= e($it['description']) ?></span><?php endif; ?>
                </div>
                <strong style="color:var(--ink);white-space:nowrap;"><?= e(money($it['price'])) ?></strong>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="panel" style="max-width:740px;margin:0 auto;text-align:center;">
        <h3 style="font-size:23px;margin-bottom:10px;">Daily Menu Available at Reception &amp; Lounge</h3>
        <p style="color:var(--muted);margin-bottom:20px;">Our in-house cafe serves continental breakfast, freshly brewed coffee, and light meals daily. Management publishes seasonal menu items directly from the hotel portal, or you may ask our front desk for today's offerings.</p>
        <a class="btn btn-whatsapp btn-sm" href="https://wa.me/<?= e(wa_digits(Settings::get('whatsapp_number', '+2348121016655'))) ?>?text=<?= rawurlencode('Hello Brentford Retro Apartments, could you share today\'s Cafe menu?') ?>" target="_blank" rel="noopener">Enquire via WhatsApp</a>
      </div>
    <?php endif; ?>
  </div>
</section>
