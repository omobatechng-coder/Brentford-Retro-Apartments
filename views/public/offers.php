<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag(6, 'Special Offers', '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li>Special Offers</li></ul>
    <h1>Special Offers &amp; Packages</h1>
    <p class="lead">Direct booking privileges, corporate packages, and seasonal promotions published by Brentford Retro Apartments management.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <?php if (!empty($offers)): ?>
      <div class="room-grid">
        <?php foreach ($offers as $of): ?>
          <article class="room-card">
            <div class="room-photo">
              <?= MediaManager::pictureTag((int)$of['media_id'], $of['title']) ?>
              <?php if (!empty($of['badge'])): ?><span class="room-avail-pill"><?= e($of['badge']) ?></span><?php endif; ?>
            </div>
            <div class="room-body">
              <h3><?= e($of['title']) ?></h3>
              <p class="desc"><?= e($of['summary']) ?></p>
              <p style="font-size:.9rem;color:#4A4038;margin-bottom:1.1rem;"><?= nl2br(e($of['details'])) ?></p>
              <div class="room-specs">
                <?php if (!empty($of['discount_label'])): ?><span><strong><?= e($of['discount_label']) ?></strong></span><?php endif; ?>
                <?php if (!empty($of['promo_code'])): ?><span>Promo Code: <strong><?= e($of['promo_code']) ?></strong></span><?php endif; ?>
                <?php if (!empty($of['valid_until'])): ?><span>Valid until <?= e(format_date_human($of['valid_until'])) ?></span><?php endif; ?>
              </div>
              <div class="room-actions">
                <a class="btn btn-primary btn-sm" href="/reservations<?= !empty($of['promo_code']) ? '?promo=' . rawurlencode($of['promo_code']) : '' ?>">Book This Offer</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="panel" style="max-width:740px;margin:0 auto;text-align:center;">
        <span class="eyebrow eyebrow-dark">Direct Reservations</span>
        <h2 style="font-size:1.75rem;margin-bottom:.75rem;">Corporate &amp; Extended-Stay Enquiries</h2>
        <p style="color:var(--muted);margin-bottom:1.5rem;">Seasonal packages and promotional offers will appear here whenever published by management. Planning a multi-night corporate or family stay in Kaduna? Contact our reservations desk directly for tailored assistance.</p>
        <div style="display:flex;justify-content:center;gap:.85rem;flex-wrap:wrap;">
          <a class="btn btn-primary" href="/reservations">Check Suite Availability</a>
          <a class="btn btn-whatsapp" href="https://wa.me/<?= e(wa_digits(Settings::get('whatsapp_number', '+2348121016655'))) ?>?text=<?= rawurlencode('Hello Brentford Retro Apartments, I would like to enquire about group or extended-stay rates.') ?>" target="_blank" rel="noopener">Enquire via WhatsApp</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
