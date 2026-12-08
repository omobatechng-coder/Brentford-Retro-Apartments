<?php
$hotelName    = Settings::get('hotel_name', 'Brentford Retro Apartments');
$shortName    = Settings::get('hotel_short_name', 'Brentford Retro');
$subline      = Settings::get('hotel_subline', 'Retro Apartments | Kaduna');
$address      = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
$waNumber     = Settings::get('whatsapp_number', '+2348121016655');
$waDisplay    = Settings::get('whatsapp_display', '0812 101 6655');
$phoneNumber  = Settings::get('phone_number', '+2349055550267');
$phoneDisplay = Settings::get('phone_display', '0905 555 0267');
$logoMediaId  = (int)Settings::get('logo_media_id', '10');
$gaId         = Settings::get('ga_measurement_id', '');
$gscCode      = Settings::get('gsc_verification_code', '');

$canonicalUrl = app_url($seo['canonical_path'] ?? '/');
$ogImageUrl   = app_url(ltrim(MediaManager::url((int)($seo['og_media_id'] ?? 1)), '/'));

$schemaJson = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Hotel',
    'name'        => $hotelName,
    'description' => $seo['meta_description'] ?? Settings::get('footer_about', ''),
    'url'         => app_url('/'),
    'telephone'   => $phoneNumber,
    'image'       => $ogImageUrl,
    'priceRange'  => '₦70,000 - ₦200,000',
    'checkinTime' => Settings::get('checkin_time', '1:00 PM'),
    'checkoutTime'=> Settings::get('checkout_time', '12:00 PM'),
    'address'     => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => 'House 1, Queen Amina Road, Ungwan Rimi',
        'addressLocality' => Settings::get('city', 'Kaduna'),
        'addressRegion'   => Settings::get('state', 'Kaduna State'),
        'addressCountry'  => 'NG',
    ],
    'geo' => [
        '@type'     => 'GeoCoordinates',
        'latitude'  => (float)Settings::get('map_lat', '10.5264'),
        'longitude' => (float)Settings::get('map_lng', '7.4560'),
    ],
];
$expKeys = ['amenities', 'cafe', 'gallery', 'offers', 'location', 'faqs'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($seo['meta_title'] ?? $hotelName) ?></title>
  <meta name="description" content="<?= e($seo['meta_description'] ?? '') ?>">
  <meta name="robots" content="<?= is_staging() ? 'noindex, nofollow' : e($seo['robots_directive'] ?? 'index, follow') ?>">
  <link rel="canonical" href="<?= e($canonicalUrl) ?>">
  <link rel="icon" href="<?= e(MediaManager::url($logoMediaId, true)) ?>" type="image/jpeg">

  <!-- Open Graph & Social Previews -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e($hotelName) ?>">
  <meta property="og:title" content="<?= e(($seo['og_title'] ?? '') ?: ($seo['meta_title'] ?? $hotelName)) ?>">
  <meta property="og:description" content="<?= e(($seo['og_description'] ?? '') ?: ($seo['meta_description'] ?? '')) ?>">
  <meta property="og:url" content="<?= e($canonicalUrl) ?>">
  <meta property="og:image" content="<?= e($ogImageUrl) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <?php if ($gscCode !== '' && !is_staging()): ?>
  <meta name="google-site-verification" content="<?= e($gscCode) ?>">
  <?php endif; ?>

  <!-- Typography: Sona Editorial Pair (Lora Serif + Cabin Sans) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cabin:wght@400;500;600;700&family=Lora:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('/assets/css/public.css')) ?>">

  <script type="application/ld+json"><?= json_encode($schemaJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <?php if ($gaId !== '' && !is_staging()): ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($gaId) ?>"></script>
  <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= e($gaId) ?>');</script>
  <?php endif; ?>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>

<?php if (is_staging()): ?>
<div style="background:#6C1319;color:#FCF9F4;font-size:12px;text-align:center;padding:6px 16px;letter-spacing:.06em;border-bottom:1px solid rgba(223,190,111,.35);">
  <strong>STAGING PREVIEW ENVIRONMENT</strong> | Test Data Only | Search Indexing Disabled | Live Payments &amp; External Notifications Blocked
</div>
<?php endif; ?>

<!-- Mobile Offcanvas Navigation Drawer (Sona Pattern + Apple Glass) -->
<div class="offcanvas-overlay" id="offcanvasOverlay"></div>
<aside class="offcanvas-drawer" id="offcanvasDrawer" aria-label="Mobile navigation">
  <div class="offcanvas-head">
    <a class="brand" href="/">
      <span class="brand-mark"><img src="<?= e(MediaManager::url($logoMediaId, false)) ?>" alt="<?= e($hotelName) ?>" width="60" height="45"></span>
      <span class="brand-wordmark" style="font-size:19px;"><?= e($shortName) ?><span class="dot">.</span></span>
    </a>
    <button class="offcanvas-close" id="offcanvasClose" type="button" aria-label="Close navigation menu">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 6L6 18M6 6l12 12"/></svg>
    </button>
  </div>

  <a class="btn btn-primary" href="/reservations" style="width:100%;margin-bottom:20px;">Booking Now</a>

  <ul class="offcanvas-nav">
    <li><a href="/">Home</a></li>
    <li><a href="/rooms">Our Suites</a></li>
    <li><a href="/about">About Us</a></li>
    <li><a href="/amenities">Amenities</a></li>
    <li><a href="/cafe">Cafe &amp; Lounge</a></li>
    <li><a href="/gallery">Photo Gallery</a></li>
    <li><a href="/offers">Special Offers</a></li>
    <li><a href="/location">Location &amp; Map</a></li>
    <li><a href="/faqs">FAQs</a></li>
    <li><a href="/contact">Contact</a></li>
  </ul>

  <div class="offcanvas-contact">
    <div><span class="ic" style="color:var(--gold);margin-right:6px;"><?= app_icon('phone') ?></span><a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></div>
    <div><span class="ic" style="color:var(--gold);margin-right:6px;"><?= app_icon('whatsapp') ?></span><a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener">WhatsApp <?= e($waDisplay) ?></a></div>
    <div><span class="ic" style="color:var(--gold);margin-right:6px;"><?= app_icon('map') ?></span><?= e($address) ?></div>
    <div><span class="ic" style="color:var(--gold);margin-right:6px;"><?= app_icon('clock') ?></span>Check-in <?= e(Settings::get('checkin_time', '1:00 PM')) ?> | Check-out <?= e(Settings::get('checkout_time', '12:00 PM')) ?></div>
  </div>
</aside>

<!-- Two-Tier Frosted Glass Header (Sona Layout) -->
<header class="site-header">
  <div class="top-nav">
    <div class="container top-nav-inner">
      <ul class="tn-left">
        <li>
          <span class="ic"><?= app_icon('phone') ?></span>
          <a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a>
        </li>
        <li>
          <span class="ic"><?= app_icon('whatsapp') ?></span>
          <a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener">WhatsApp <?= e($waDisplay) ?></a>
        </li>
        <li>
          <span class="ic"><?= app_icon('map') ?></span>
          <span>House 1, Queen Amina Road, Ungwan Rimi, Kaduna</span>
        </li>
      </ul>
      <div class="tn-right">
        <span class="tn-hours">Check-in <?= e(Settings::get('checkin_time', '1:00 PM')) ?> | Check-out <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span>
        <a class="bk-btn" href="/reservations">Booking Now</a>
      </div>
    </div>
  </div>

  <div class="menu-item">
    <div class="container menu-inner">
      <a class="brand" href="/">
        <span class="brand-mark"><img src="<?= e(MediaManager::url($logoMediaId, false)) ?>" alt="<?= e($hotelName) ?> logo" width="60" height="45"></span>
        <span>
          <span class="brand-wordmark"><?= e($shortName) ?><span class="dot">.</span></span>
          <span class="brand-sub"><?= e($subline) ?></span>
        </span>
      </a>

      <nav class="mainmenu" aria-label="Main navigation">
        <ul class="nav-links" id="navLinks">
          <li><a href="/" class="<?= ($pageKey ?? '') === 'home' ? 'active' : '' ?>">Home</a></li>
          <li><a href="/rooms" class="<?= in_array($pageKey ?? '', ['rooms', 'room-detail'], true) ? 'active' : '' ?>">Suites</a></li>
          <li><a href="/about" class="<?= ($pageKey ?? '') === 'about' ? 'active' : '' ?>">About Us</a></li>
          <li class="has-dropdown">
            <a href="/amenities" class="<?= in_array($pageKey ?? '', $expKeys, true) ? 'active' : '' ?>">
              Experience
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
            </a>
            <ul class="nav-dropdown">
              <li><a href="/amenities">Executive Amenities</a></li>
              <li><a href="/cafe">Cafe &amp; Lounge</a></li>
              <li><a href="/gallery">Photo Gallery</a></li>
              <li><a href="/offers">Special Offers</a></li>
              <li><a href="/location">Location &amp; Map</a></li>
              <li><a href="/faqs">FAQs</a></li>
            </ul>
          </li>
          <li><a href="/reservations" class="<?= ($pageKey ?? '') === 'reservations' ? 'active' : '' ?>">Reservations</a></li>
          <li><a href="/contact" class="<?= ($pageKey ?? '') === 'contact' ? 'active' : '' ?>">Contact</a></li>
        </ul>
      </nav>

      <button class="canvas-open" id="menuToggle" type="button" aria-label="Open navigation menu" aria-expanded="false">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
    </div>
  </div>
</header>

<?php if (!empty($flashes)): ?>
<div class="container" style="padding-top:20px;">
  <?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<main id="main-content">
  <?= $content ?>
</main>

<!-- Sona 3-Column Dark Charcoal-Walnut Footer -->
<footer class="footer-section">
  <div class="container footer-main">
    <div class="footer-grid">
      <div class="footer-brand">
        <img src="<?= e(MediaManager::url($logoMediaId, false)) ?>" alt="<?= e($hotelName) ?>" width="96" height="72" loading="lazy">
        <h3><?= e($hotelName) ?></h3>
        <p style="font-size:14.5px;max-width:340px;line-height:1.7;margin-bottom:18px;"><?= e(Settings::get('footer_about')) ?></p>
        <div style="display:flex;gap:14px;font-size:13.5px;">
          <?php if (Settings::get('social_instagram') !== ''): ?><a href="<?= e(Settings::get('social_instagram')) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
          <?php if (Settings::get('social_facebook') !== ''): ?><a href="<?= e(Settings::get('social_facebook')) ?>" target="_blank" rel="noopener">Facebook</a><?php endif; ?>
          <?php if (Settings::get('social_twitter') !== ''): ?><a href="<?= e(Settings::get('social_twitter')) ?>" target="_blank" rel="noopener">X</a><?php endif; ?>
        </div>
      </div>

      <div>
        <h4>Contact Us</h4>
        <ul>
          <li><?= e($address) ?></li>
          <li>Telephone: <a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></li>
          <li>WhatsApp: <a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></li>
          <?php if (Settings::get('email_reservations') !== ''): ?>
          <li>Email: <a href="mailto:<?= e(Settings::get('email_reservations')) ?>"><?= e(Settings::get('email_reservations')) ?></a></li>
          <?php endif; ?>
          <li>Check-in: <?= e(Settings::get('checkin_time', '1:00 PM')) ?> | Check-out: <?= e(Settings::get('checkout_time', '12:00 PM')) ?></li>
        </ul>
      </div>

      <div>
        <h4>Explore &amp; Reserve</h4>
        <ul>
          <li><a href="/rooms">Our Signature Suites</a></li>
          <li><a href="/reservations">Online Reservations</a></li>
          <li><a href="/amenities">Executive Amenities</a></li>
          <li><a href="/cafe">In-House Cafe &amp; Lounge</a></li>
          <li><a href="/gallery">Photo Gallery</a></li>
          <li><a href="/location">Location &amp; Directions</a></li>
        </ul>
      </div>
    </div>
  </div>

  <div class="copyright-option">
    <div class="container copyright-inner">
      <ul class="copyright-links">
        <li><a href="/contact">Contact</a></li>
        <li><a href="/faqs">FAQs</a></li>
        <li><a href="/terms">Booking Terms</a></li>
        <li><a href="/privacy-policy">Privacy Policy (NDPA)</a></li>
        <li><a href="/admin">Staff Portal</a></li>
      </ul>
      <div>&copy; <?= date('Y') ?> <?= e($hotelName) ?>, <?= e(Settings::get('city', 'Kaduna')) ?>. All rights reserved.</div>
    </div>
  </div>
</footer>

<!-- Floating WhatsApp Direct Contact -->
<a class="wa-fab" href="https://wa.me/<?= e(wa_digits($waNumber)) ?>?text=<?= rawurlencode('Hello ' . $hotelName . ', I have an enquiry about staying with you.') ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
  <?= app_icon('whatsapp') ?>
</a>

<!-- Mobile Sticky Booking Bar -->
<div class="mobile-book-bar">
  <a href="tel:<?= e($phoneNumber) ?>" class="btn btn-glass btn-sm" style="flex:1;">Call Desk</a>
  <a href="/reservations" class="btn btn-primary btn-sm" style="flex:1.4;">Book Your Suite</a>
</div>

<!-- Full-Screen Lightbox -->
<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Image viewer">
  <button class="lightbox-close" id="lightboxClose" type="button" aria-label="Close viewer">&times;</button>
  <img id="lightboxImg" src="" alt="">
  <div class="lightbox-cap" id="lightboxCap"></div>
</div>

<!-- NDPA 2023 Cookie Consent -->
<div class="cookie-bar" id="cookieBar" role="region" aria-label="Privacy and cookie preferences">
  <strong style="color:var(--gold-light);display:block;margin-bottom:6px;">Privacy &amp; Cookies (NDPA 2023)</strong>
  <p style="margin:0;line-height:1.5;">We use essential cookies for secure bookings and optional privacy-friendly analytics. <a href="/privacy-policy" style="color:var(--gold-light);">Read Privacy Policy</a>.</p>
  <div class="cookie-actions">
    <button class="btn btn-primary btn-sm" id="cookieAccept" type="button">Accept All</button>
    <button class="btn btn-glass btn-sm" id="cookieEssential" type="button">Essential Only</button>
  </div>
</div>

<script src="<?= e(asset_url('/assets/js/public.js')) ?>" defer></script>
</body>
</html>
