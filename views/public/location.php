<?php
$hotelName    = Settings::get('hotel_name', 'Brentford Retro Apartments');
$address      = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
$waNumber     = Settings::get('whatsapp_number', '+2348121016655');
$waDisplay    = Settings::get('whatsapp_display', '0812 101 6655');
$phoneNumber  = Settings::get('phone_number', '+2349055550267');
$phoneDisplay = Settings::get('phone_display', '0905 555 0267');
?>
<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(8, 'Location in Ungwan Rimi, Kaduna', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Location &amp; Directions</h1>
    <ul class="breadcrumb-trail"><li><a href="/">Home</a></li><li>/</li><li>Location</li></ul>
    <p class="breadcrumb-lead"><?= e($address) ?></p>
  </div>
</section>

<section class="spad">
  <div class="container contact-grid">
    <div>
      <span style="font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:8px;">Ungwan Rimi, Kaduna State</span>
      <h2 style="font-size:32px;margin-bottom:16px;">In the Serene Heart of Ungwan Rimi</h2>
      <p style="margin-bottom:26px;">Located at <strong><?= e($address) ?></strong>, <?= e($hotelName) ?> places you in one of Kaduna's calmest residential neighbourhoods with fenced, guarded on-site parking and direct road links across Kaduna.</p>
      <div class="info-row">
        <div class="info-badge"><?= app_icon('map') ?></div>
        <div><strong>Official Address</strong><span><?= e($address) ?></span></div>
      </div>
      <div class="info-row">
        <div class="info-badge"><?= app_icon('clock') ?></div>
        <div><strong>Check-in &amp; Check-out</strong><span>Check-in from <?= e(Settings::get('checkin_time', '1:00 PM')) ?> | Check-out by <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span></div>
      </div>
      <div class="info-row">
        <div class="info-badge"><?= app_icon('whatsapp') ?></div>
        <div><strong>WhatsApp Directions Help</strong><span><a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></span></div>
      </div>
      <div class="info-row">
        <div class="info-badge"><?= app_icon('phone') ?></div>
        <div><strong>Call Reception</strong><span><a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></span></div>
      </div>
      <div style="display:flex;gap:14px;flex-wrap:wrap;margin-top:22px;align-items:center;">
        <a class="btn btn-primary btn-sm" href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($address) ?>" target="_blank" rel="noopener">Open in Google Maps</a>
        <a class="primary-btn" href="/reservations">Reserve Your Suite</a>
      </div>
    </div>
    <div>
      <iframe class="map-frame" style="height:440px;" title="Google Map for <?= e($hotelName) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
        src="https://maps.google.com/maps?q=<?= rawurlencode(Settings::get('map_embed_query', $address)) ?>&t=&z=15&ie=UTF8&iwloc=&output=embed"></iframe>
    </div>
  </div>
</section>
