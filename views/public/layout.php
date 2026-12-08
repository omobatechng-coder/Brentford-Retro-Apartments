<?php
$hotelName   = Settings::get('hotel_name', 'Brentford Retro Apartments');
$shortName   = Settings::get('hotel_short_name', 'Brentford Retro');
$subline     = Settings::get('hotel_subline', 'Retro Apartments · Kaduna');
$address     = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
$waNumber    = Settings::get('whatsapp_number', '+2348121016655');
$waDisplay   = Settings::get('whatsapp_display', '0812 101 6655');
$phoneNumber = Settings::get('phone_number', '+2349055550267');
$phoneDisplay = Settings::get('phone_display', '0905 555 0267');
$logoMediaId = (int)Settings::get('logo_media_id', '10');
$gaId        = Settings::get('ga_measurement_id', '');
$gscCode     = Settings::get('gsc_verification_code', '');

$canonicalUrl = app_url($seo['canonical_path'] ?? '/');
$ogImageUrl   = app_url(ltrim(MediaManager::url((int)($seo['og_media_id'] ?? 1)), '/'));

// Hotel + LocalBusiness JSON-LD Structured Data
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

  <!-- Typography -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Jost:wght@300;400;500;600&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/public.css?v=202612">

  <script type="application/ld+json"><?= json_encode($schemaJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <?php if ($gaId !== '' && !is_staging()): ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($gaId) ?>"></script>
  <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= e($gaId) ?>');</script>
  <?php endif; ?>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
<?php if (is_staging()): ?>
<div style="background:#681117;color:#FBF8F1;font-size:.76rem;text-align:center;padding:.38rem 1rem;letter-spacing:.06em;border-bottom:1px solid rgba(226,195,116,.35);">
  <strong>STAGING PREVIEW ENVIRONMENT</strong> · Test Data Only · Search Engine Indexing Disabled · Live Payments &amp; External Notifications Blocked
</div>
<?php endif; ?>

<div class="topbar">
  <div class="topbar-inner">
    <span><?= e($address) ?></span>
    <div class="topbar-links">
      <span>WhatsApp: <a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></span>
      <span>Call: <a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></span>
      <span>Check-in <?= e(Settings::get('checkin_time', '1:00 PM')) ?> · Check-out <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span>
    </div>
  </div>
</div>

<header class="site-header">
  <nav class="navbar" aria-label="Main navigation">
    <a class="brand" href="/">
      <span class="brand-mark"><img src="<?= e(MediaManager::url($logoMediaId, true)) ?>" alt="<?= e($hotelName) ?> logo" width="46" height="46"></span>
      <span class="brand-text">
        <strong><?= e($shortName) ?></strong>
        <span><?= e($subline) ?></span>
      </span>
    </a>

    <ul class="nav-links" id="navLinks">
      <li><a href="/" class="<?= ($pageKey ?? '') === 'home' ? 'active' : '' ?>">Home</a></li>
      <li><a href="/about" class="<?= ($pageKey ?? '') === 'about' ? 'active' : '' ?>">About</a></li>
      <li><a href="/rooms" class="<?= in_array($pageKey ?? '', ['rooms', 'room-detail'], true) ? 'active' : '' ?>">Suites</a></li>
      <li><a href="/amenities" class="<?= ($pageKey ?? '') === 'amenities' ? 'active' : '' ?>">Amenities</a></li>
      <li><a href="/cafe" class="<?= ($pageKey ?? '') === 'cafe' ? 'active' : '' ?>">Café</a></li>
      <li><a href="/gallery" class="<?= ($pageKey ?? '') === 'gallery' ? 'active' : '' ?>">Gallery</a></li>
      <li><a href="/offers" class="<?= ($pageKey ?? '') === 'offers' ? 'active' : '' ?>">Offers</a></li>
      <li><a href="/location" class="<?= ($pageKey ?? '') === 'location' ? 'active' : '' ?>">Location</a></li>
      <li><a href="/contact" class="<?= ($pageKey ?? '') === 'contact' ? 'active' : '' ?>">Contact</a></li>
    </ul>

    <div class="nav-actions">
      <a class="btn btn-primary btn-sm" href="/reservations">Book Now</a>
      <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation menu" aria-expanded="false">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
    </div>
  </nav>
</header>

<?php if (!empty($flashes)): ?>
<div class="wrap" style="padding-top:1.25rem;">
  <?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<main id="main-content">
  <?= $content ?>
</main>

<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <img src="<?= e(MediaManager::url($logoMediaId, true)) ?>" alt="<?= e($hotelName) ?>" width="64" height="64" loading="lazy">
        <h3 style="color:#fff;font-size:1.25rem;margin-bottom:.55rem;"><?= e($hotelName) ?></h3>
        <p style="font-size:.9rem;max-width:320px;line-height:1.65;"><?= e(Settings::get('footer_about')) ?></p>
      </div>
      <div>
        <h4>Explore</h4>
        <ul>
          <li><a href="/about">About Us</a></li>
          <li><a href="/rooms">Our Signature Suites</a></li>
          <li><a href="/reservations">Reservations</a></li>
          <li><a href="/amenities">Amenities</a></li>
          <li><a href="/cafe">Café &amp; Lounge</a></li>
          <li><a href="/gallery">Photo Gallery</a></li>
        </ul>
      </div>
      <div>
        <h4>Guest Information</h4>
        <ul>
          <li><a href="/offers">Special Offers</a></li>
          <li><a href="/location">Location &amp; Map</a></li>
          <li><a href="/faqs">Frequently Asked Questions</a></li>
          <li><a href="/contact">Contact &amp; Feedback</a></li>
          <li><a href="/privacy-policy">Privacy Policy (NDPA)</a></li>
          <li><a href="/terms">Booking Terms</a></li>
        </ul>
      </div>
      <div>
        <h4>Direct Contact</h4>
        <ul>
          <li><?= e($address) ?></li>
          <li>WhatsApp: <a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></li>
          <li>Telephone: <a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></li>
          <?php if (Settings::get('email_reservations') !== ''): ?>
          <li>Email: <a href="mailto:<?= e(Settings::get('email_reservations')) ?>"><?= e(Settings::get('email_reservations')) ?></a></li>
          <?php endif; ?>
          <li>Check-in: <?= e(Settings::get('checkin_time', '1:00 PM')) ?> · Check-out: <?= e(Settings::get('checkout_time', '12:00 PM')) ?></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e($hotelName) ?> · <?= e(Settings::get('city', 'Kaduna')) ?>. All rights reserved.</span>
      <span style="display:flex;gap:1.2rem;">
        <?php if (Settings::get('social_instagram') !== ''): ?><a href="<?= e(Settings::get('social_instagram')) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
        <?php if (Settings::get('social_facebook') !== ''): ?><a href="<?= e(Settings::get('social_facebook')) ?>" target="_blank" rel="noopener">Facebook</a><?php endif; ?>
        <?php if (Settings::get('social_twitter') !== ''): ?><a href="<?= e(Settings::get('social_twitter')) ?>" target="_blank" rel="noopener">X</a><?php endif; ?>
        <a href="/admin">Staff Portal</a>
      </span>
    </div>
  </div>
</footer>

<!-- Floating WhatsApp Concierge -->
<a class="wa-fab" href="https://wa.me/<?= e(wa_digits($waNumber)) ?>?text=<?= rawurlencode('Hello ' . $hotelName . ', I have an enquiry about staying with you.') ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
  <svg viewBox="0 0 24 24"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2zm5.79 14.01c-.24.68-1.42 1.3-1.97 1.38-.5.07-1.14.1-1.84-.12-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.29-5.06-4.49-.15-.2-1.21-1.61-1.21-3.07s.76-2.18 1.03-2.48c.27-.3.6-.37.8-.37h.58c.19 0 .44-.07.68.52.25.6.84 2.05.91 2.2.07.15.12.33.02.53-.1.2-.15.33-.3.5-.15.17-.31.38-.45.51-.15.15-.3.31-.13.61.17.3.77 1.27 1.65 2.06 1.14 1.01 2.1 1.33 2.4 1.48.3.15.47.13.65-.08.18-.2.75-.88.95-1.18.2-.3.4-.25.68-.15.27.1 1.74.82 2.04.97.3.15.5.22.57.35.08.13.08.73-.16 1.41z"/></svg>
</a>

<!-- Mobile Sticky Booking Bar -->
<div class="mobile-book-bar">
  <a href="tel:<?= e($phoneNumber) ?>" class="btn btn-outline-light btn-sm" style="flex:1;">Call Desk</a>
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
  <strong style="color:var(--gold-light);display:block;margin-bottom:.35rem;">Privacy &amp; Cookies (NDPA 2023)</strong>
  <p style="margin:0;line-height:1.5;">We use essential cookies for secure bookings and optional privacy-friendly analytics. <a href="/privacy-policy" style="color:var(--gold-light);">Read Privacy Policy</a>.</p>
  <div class="cookie-actions">
    <button class="btn btn-gold btn-sm" id="cookieAccept" type="button">Accept All</button>
    <button class="btn btn-outline-light btn-sm" id="cookieEssential" type="button">Essential Only</button>
  </div>
</div>

<script src="/assets/js/public.js?v=202612" defer></script>
</body>
</html>
