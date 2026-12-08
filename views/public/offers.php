<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(6, 'Special Offers', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Special Offers &amp; Packages</h1>
    <ul class="breadcrumb-trail"><li><a href="/">Home</a></li><li>/</li><li>Special Offers</li></ul>
    <p class="breadcrumb-lead">Direct booking privileges, corporate packages, and seasonal promotions published by Brentford Retro Apartments management.</p>
  </div>
</section>

<section class="spad">
  <div class="container">
    <?php if (!empty($offers)): ?>
      <div class="rooms-boxed-grid">
        <?php foreach ($offers as $of): ?>
          <article class="room-boxed-card">
            <div class="room-boxed-photo">
              <?= MediaManager::pictureTag((int)$of['media_id'], $of['title']) ?>
              <?php if (!empty($of['badge'])): ?><span class="room-avail-badge"><?= e($of['badge']) ?></span><?php endif; ?>
            </div>
            <div class="room-boxed-body">
              <h3><?= e($of['title']) ?></h3>
              <p style="margin-bottom:10px;"><?= e($of['summary']) ?></p>
              <p style="font-size:14.5px;color:var(--muted);margin-bottom:16px;"><?= nl2br(e($of['details'])) ?></p>
              <table class="sona-spec-table">
                <tbody>
                  <?php if (!empty($of['discount_label'])): ?><tr><td class="r-o">Privilege:</td><td><strong><?= e($of['discount_label']) ?></strong></td></tr><?php endif; ?>
                  <?php if (!empty($of['promo_code'])): ?><tr><td class="r-o">Promo Code:</td><td><strong><?= e($of['promo_code']) ?></strong></td></tr><?php endif; ?>
                  <?php if (!empty($of['valid_until'])): ?><tr><td class="r-o">Valid Until:</td><td><?= e(format_date_human($of['valid_until'])) ?></td></tr><?php endif; ?>
                </tbody>
              </table>
              <div style="margin-top:auto;">
                <a class="btn btn-primary btn-sm" href="/reservations<?= !empty($of['promo_code']) ? '?promo=' . rawurlencode($of['promo_code']) : '' ?>">Book This Offer</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="panel" style="max-width:740px;margin:0 auto;text-align:center;">
        <span style="font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:8px;">Direct Reservations</span>
        <h2 style="font-size:28px;margin-bottom:12px;">Corporate &amp; Extended-Stay Enquiries</h2>
        <p style="color:var(--muted);margin-bottom:24px;">Seasonal packages and promotional offers will appear here whenever published by management. Planning a multi-night corporate or family stay in Kaduna? Contact our reservations desk directly for tailored assistance.</p>
        <div style="display:flex;justify-content:center;gap:14px;flex-wrap:wrap;">
          <a class="btn btn-primary" href="/reservations">Check Suite Availability</a>
          <a class="btn btn-whatsapp" href="https://wa.me/<?= e(wa_digits(Settings::get('whatsapp_number', '+2348121016655'))) ?>?text=<?= rawurlencode('Hello Brentford Retro Apartments, I would like to enquire about group or extended-stay rates.') ?>" target="_blank" rel="noopener">Enquire via WhatsApp</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
