<?php
$hotelName = Settings::get('hotel_name', 'Brentford Retro Apartments');
$address   = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
$waNumber  = Settings::get('whatsapp_number', '+2348121016655');
$waDisplay = Settings::get('whatsapp_display', '0812 101 6655');
$phoneNumber  = Settings::get('phone_number', '+2349055550267');
$phoneDisplay = Settings::get('phone_display', '0905 555 0267');
?>
<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag(8, 'Location in Ungwan Rimi, Kaduna', '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li>Location</li></ul>
    <h1>Location &amp; Directions</h1>
    <p class="lead"><?= e($address) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap contact-grid">
    <div>
      <span class="eyebrow eyebrow-dark">Ungwan Rimi · Kaduna State</span>
      <h2 style="font-size:2rem;margin-bottom:1rem;">In the Serene Heart of Ungwan Rimi</h2>
      <p style="color:var(--muted);margin-bottom:1.6rem;">Located at <strong><?= e($address) ?></strong>, <?= e($hotelName) ?> places you in one of Kaduna's calmest, most respected residential neighbourhoods with fenced, guarded on-site parking and effortless road links across Kaduna.</p>
      <div class="info-row">
        <div class="info-badge">⚑</div>
        <div><strong>Official Address</strong><span><?= e($address) ?></span></div>
      </div>
      <div class="info-row">
        <div class="info-badge">◷</div>
        <div><strong>Check-in &amp; Check-out</strong><span>Check-in from <?= e(Settings::get('checkin_time', '1:00 PM')) ?> · Check-out by <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span></div>
      </div>
      <div class="info-row">
        <div class="info-badge">✆</div>
        <div><strong>WhatsApp Directions Help</strong><span><a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></span></div>
      </div>
      <div class="info-row">
        <div class="info-badge">☎</div>
        <div><strong>Call Reception</strong><span><a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></span></div>
      </div>
      <div style="display:flex;gap:.8rem;flex-wrap:wrap;margin-top:1.4rem;">
        <a class="btn btn-primary btn-sm" href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($address) ?>" target="_blank" rel="noopener">Open in Google Maps</a>
        <a class="btn btn-outline btn-sm" href="/reservations">Reserve Your Suite</a>
      </div>
    </div>
    <div>
      <iframe class="map-frame" style="height:440px;" title="Google Map for <?= e($hotelName) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
        src="https://maps.google.com/maps?q=<?= rawurlencode(Settings::get('map_embed_query', $address)) ?>&t=&z=15&ie=UTF8&iwloc=&output=embed"></iframe>
    </div>
  </div>
</section>
