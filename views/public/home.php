<?php
$todayTomorrow  = date('Y-m-d', strtotime('+1 day'));
$dayAfter       = date('Y-m-d', strtotime('+2 days'));
$aboutMedia1    = (int)Settings::get('about_media_id', '8');
$aboutMedia2    = (int)Settings::get('about_secondary_media_id', '3');
$hotelName      = Settings::get('hotel_name', 'Brentford Retro Apartments');
$address        = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
$waNumber       = Settings::get('whatsapp_number', '+2348121016655');
$waDisplay      = Settings::get('whatsapp_display', '0812 101 6655');
$phoneNumber    = Settings::get('phone_number', '+2349055550267');
$phoneDisplay   = Settings::get('phone_display', '0905 555 0267');
$bgList         = !empty($heroBackgrounds) ? $heroBackgrounds : array_map(fn($s) => ['media_id' => (int)$s['media_id'], 'alt' => $s['headline']], $heroSlides);
?>

<!-- FULL-BLEED DYNAMIC REAL-PHOTO HERO SHOWCASE (Booking Form Placed Cleanly at Bottom) -->
<section class="hero-section" aria-label="Featured property showcase">
  <div class="hero-slides">
    <?php foreach ($bgList as $i => $bg): ?>
      <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>">
        <?= MediaManager::pictureTag((int)$bg['media_id'], (string)$bg['alt'], '', $i > 0) ?>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="hero-scrim"></div>

  <div class="container hero-grid">
    <div class="hero-text">
      <?php foreach ($heroSlides as $i => $slide): ?>
        <div class="hero-text-slide <?= $i === 0 ? 'active' : '' ?>">
          <?php if (!empty($slide['eyebrow'])): ?>
            <span class="hero-eyebrow"><?= e($slide['eyebrow']) ?></span>
          <?php endif; ?>
          <?php if ($i === 0): ?>
            <h1><?= e($slide['headline']) ?></h1>
          <?php else: ?>
            <div class="hero-h1"><?= e($slide['headline']) ?></div>
          <?php endif; ?>
          <?php if (!empty($slide['subheadline'])): ?>
            <p><?= e($slide['subheadline']) ?></p>
          <?php endif; ?>
          <div class="hero-links">
            <?php if (!empty($slide['cta_primary_text'])): ?>
              <a class="primary-btn primary-btn-light" href="<?= e($slide['cta_primary_url'] ?: '#suites') ?>"><?= e($slide['cta_primary_text']) ?></a>
            <?php endif; ?>
            <?php if (!empty($slide['cta_secondary_text'])): ?>
              <a class="btn btn-glass btn-sm" href="<?= e($slide['cta_secondary_url'] ?: '#book') ?>"><?= e($slide['cta_secondary_text']) ?></a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (count($bgList) > 1): ?>
    <div class="hero-dots" aria-label="Hero slide navigation">
      <?php foreach ($bgList as $i => $bg): ?>
        <button class="hero-dot <?= $i === 0 ? 'active' : '' ?>" type="button" aria-label="View photograph <?= $i + 1 ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- DYNAMICALLY ORDERED HOMEPAGE SECTIONS (100% Managed in Admin > Homepage & Media Library) -->
<?php foreach ($sections as $sec): ?>
  <?php $key = $sec['section_key']; ?>

  <?php if ($sec['section_type'] === 'custom'): ?>
    <section class="spad">
      <div class="container">
        <div class="<?= !empty($sec['media_id']) ? 'about-grid' : 'container-narrow' ?>">
          <div>
            <?php if (!empty($sec['eyebrow'])): ?><span style="font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:8px;"><?= e($sec['eyebrow']) ?></span><?php endif; ?>
            <h2 style="font-size:clamp(1.9rem,3.2vw,2.5rem);margin-bottom:16px;"><?= e($sec['heading']) ?></h2>
            <?php if (!empty($sec['subheading'])): ?><p style="margin-bottom:14px;"><?= e($sec['subheading']) ?></p><?php endif; ?>
            <div><?= safe_html((string)$sec['body_html']) ?></div>
            <?php if (!empty($sec['cta_text']) && !empty($sec['cta_url'])): ?>
              <div style="margin-top:24px;"><a class="primary-btn" href="<?= e($sec['cta_url']) ?>"><?= e($sec['cta_text']) ?></a></div>
            <?php endif; ?>
          </div>
          <?php if (!empty($sec['media_id'])): ?>
            <div class="about-pic-frame" style="aspect-ratio:4/3;"><?= MediaManager::pictureTag((int)$sec['media_id'], $sec['heading']) ?></div>
          <?php endif; ?>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'about'): ?>
    <!-- About Us: 2-Column Split with Dual Real Photographs -->
    <section class="spad" id="about">
      <div class="container about-grid">
        <div class="about-text">
          <div class="section-title">
            <span><?= e($sec['eyebrow'] ?: Settings::get('homepage_story_eyebrow', 'Our Story')) ?></span>
            <h2><?= e($sec['heading'] ?: Settings::get('homepage_story_heading', 'A Retro Soul, A Modern Heart')) ?></h2>
          </div>
          <?php foreach (explode("\n\n", Settings::get('homepage_story_body')) as $para): ?>
            <?php if (trim($para) !== ''): ?><p><?= e(trim($para)) ?></p><?php endif; ?>
          <?php endforeach; ?>
          <div class="about-quote-glass">
            "<?= e(Settings::get('homepage_about_quote', 'Old-world warmth, new-world comfort. Brentford is not just a place to stay. It is a place to remember.')) ?>"
          </div>
          <a class="primary-btn" href="/about">Read More</a>
        </div>
        <div class="about-dual-pics">
          <div class="about-pic-frame">
            <?= MediaManager::pictureTag($aboutMedia1, 'Reception at ' . $hotelName) ?>
          </div>
          <div class="about-pic-frame">
            <?= MediaManager::pictureTag($aboutMedia2, 'Suite interior at ' . $hotelName) ?>
          </div>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'amenities'): ?>
    <!-- Services / Amenities: 3-Column Frosted Glass Grid with Minimal Line Icons -->
    <section class="spad services-section" id="amenities">
      <div class="container">
        <div class="section-title">
          <span><?= e($sec['eyebrow'] ?: 'What We Offer') ?></span>
          <h2><?= e($sec['heading'] ?: 'Everything You Need, Done Beautifully') ?></h2>
          <?php if (!empty($sec['subheading'])): ?><p><?= e($sec['subheading']) ?></p><?php endif; ?>
        </div>
        <div class="services-grid">
          <?php foreach ($amenities as $am): ?>
            <article class="service-item">
              <div class="service-icon"><?= app_icon((string)$am['icon_key']) ?></div>
              <h3><?= e($am['name']) ?></h3>
              <p><?= e($am['short_description']) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
        <div style="text-align:center;margin-top:38px;">
          <a class="primary-btn" href="/amenities">Explore All Facilities</a>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'rooms'): ?>
    <!-- All-In-One Interactive Suite Galleries Right on the Main Page (No Size/Capacity/Bed/Features Clutter) -->
    <section class="spad spad-cream" id="suites">
      <div class="container">
        <div class="section-title">
          <span><?= e($sec['eyebrow'] ?: 'Accommodation') ?></span>
          <h2><?= e($sec['heading'] ?: 'Our Signature Suites') ?></h2>
          <?php if (!empty($sec['subheading'])): ?><p><?= e($sec['subheading']) ?></p><?php endif; ?>
        </div>

        <div class="suites-showcase-grid">
          <?php foreach ($rooms as $r):
            $photos = $roomPhotosByCat[(int)$r['id']] ?? [];
            if (empty($photos)) {
                $photos = [[
                    'id'       => (int)$r['primary_media_id'],
                    'title'    => $r['name'],
                    'alt_text' => $r['name'],
                ]];
            }
            $firstUrl = MediaManager::url((int)$photos[0]['id']);
            $firstCap = $photos[0]['alt_text'] ?: $r['name'];
          ?>
            <article class="suite-gallery-card">
              <div class="suite-stage" data-lightbox-src="<?= e($firstUrl) ?>" data-lightbox-caption="<?= e($firstCap) ?>">
                <img class="suite-stage-img" src="<?= e($firstUrl) ?>" alt="<?= e($firstCap) ?>" loading="lazy">
                <?php if (count($photos) > 1): ?>
                  <button type="button" class="suite-nav-btn suite-nav-prev" aria-label="Previous photo of <?= e($r['name']) ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
                  </button>
                  <button type="button" class="suite-nav-btn suite-nav-next" aria-label="Next photo of <?= e($r['name']) ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
                  </button>
                  <span class="suite-photo-count">1 / <?= count($photos) ?></span>
                <?php endif; ?>
              </div>

              <?php if (count($photos) > 1): ?>
                <div class="suite-thumb-strip" role="list" aria-label="<?= e($r['name']) ?> photographs">
                  <?php foreach ($photos as $pIdx => $p):
                    $fullSrc = MediaManager::url((int)$p['id']);
                    $thumbSrc = MediaManager::url((int)$p['id'], true);
                    $pCap = $p['title'] ?: $r['name'];
                  ?>
                    <button type="button" class="suite-thumb-btn <?= $pIdx === 0 ? 'active' : '' ?>"
                      data-full-src="<?= e($fullSrc) ?>"
                      data-caption="<?= e($pCap) ?>"
                      aria-label="View <?= e($pCap) ?>">
                      <img src="<?= e($thumbSrc) ?>" alt="<?= e($pCap) ?>" loading="lazy">
                    </button>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <div class="suite-card-body">
                <div class="suite-card-head">
                  <h3><?= e($r['name']) ?></h3>
                  <div class="suite-card-price"><?= e(money($r['base_rate'])) ?> <span>/ night</span></div>
                </div>
                <p><?= e($r['short_description']) ?></p>
                <div class="suite-card-actions">
                  <a class="btn btn-primary btn-sm" href="#book" data-book-suite="<?= (int)$r['id'] ?>">Book This Suite</a>
                  <a class="primary-btn" href="/rooms/<?= e($r['slug']) ?>">Full Page View</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'gallery' && !empty($gallery)): ?>
    <!-- Asymmetric 2-Row Editorial Photo Grid -->
    <section class="spad" id="gallery">
      <div class="container">
        <div class="section-title">
          <span><?= e($sec['eyebrow'] ?: 'The Brentford Experience') ?></span>
          <h2><?= e($sec['heading'] ?: 'Spaces, Cafe & Interiors') ?></h2>
          <?php if (!empty($sec['subheading'])): ?><p><?= e($sec['subheading']) ?></p><?php endif; ?>
        </div>
        <div class="editorial-grid">
          <?php
          $catLabels = [
              'suites'          => 'Suites',
              'lobby_reception' => 'Reception',
              'cafe_lounge'     => 'In-House Cafe',
              'bathrooms'       => 'Suite Bath',
              'experience'      => 'Experience',
          ];
          foreach (array_slice($gallery, 0, 5) as $idx => $g):
            $fullUrl = MediaManager::url((int)$g['media_id']);
            $isWide = ($idx === 3);
            $tagLabel = $catLabels[$g['category']] ?? 'Property';
          ?>
            <div class="ed-card <?= $isWide ? 'wide' : '' ?>" data-lightbox-src="<?= e($fullUrl) ?>" data-lightbox-caption="<?= e($g['caption'] ?: $g['title']) ?>" tabindex="0" role="button" aria-label="View <?= e($g['caption'] ?: $g['title']) ?>">
              <?= MediaManager::pictureTag((int)$g['media_id'], $g['alt_text'] ?: $g['caption']) ?>
              <div class="ed-scrim"></div>
              <div class="ed-caption">
                <span class="ed-tag"><?= e($tagLabel) ?></span>
                <h3><?= e($g['caption'] ?: $g['title']) ?></h3>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div style="text-align:center;margin-top:36px;display:flex;justify-content:center;gap:28px;flex-wrap:wrap;">
          <a class="primary-btn" href="/gallery">View Full Gallery</a>
          <a class="primary-btn" href="/cafe">Explore Cafe &amp; Lounge</a>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'location'): ?>
    <section class="spad spad-cream" id="location">
      <div class="container contact-grid">
        <div>
          <span style="font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:10px;"><?= e($sec['eyebrow'] ?: 'Ungwan Rimi, Kaduna') ?></span>
          <h2 style="font-size:clamp(1.9rem,3.2vw,2.5rem);margin-bottom:16px;"><?= e($sec['heading'] ?: 'Find Us in Kaduna') ?></h2>
          <p style="margin-bottom:24px;">Located in the serene neighbourhood of Ungwan Rimi with fenced, guarded on-site parking and direct access across Kaduna.</p>
          <div class="info-row">
            <div class="info-badge"><?= app_icon('map') ?></div>
            <div><strong>Official Address</strong><span><?= e($address) ?></span></div>
          </div>
          <div class="info-row">
            <div class="info-badge"><?= app_icon('whatsapp') ?></div>
            <div><strong>WhatsApp Reservations</strong><span><a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></span></div>
          </div>
          <div class="info-row">
            <div class="info-badge"><?= app_icon('phone') ?></div>
            <div><strong>Direct Telephone</strong><span><a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></span></div>
          </div>
          <div class="info-row">
            <div class="info-badge"><?= app_icon('clock') ?></div>
            <div><strong>Check-in &amp; Check-out</strong><span>Check-in from <?= e(Settings::get('checkin_time', '1:00 PM')) ?> | Check-out by <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span></div>
          </div>
          <a class="primary-btn" href="/location" style="margin-top:8px;">Directions &amp; Area Map</a>
        </div>
        <div>
          <iframe class="map-frame" title="Google Map for <?= e($hotelName) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
            src="https://maps.google.com/maps?q=<?= rawurlencode(Settings::get('map_embed_query', $address)) ?>&t=&z=15&ie=UTF8&iwloc=&output=embed"></iframe>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'contact_cta'): ?>
    <!-- SINGLE GENERAL ONE-STEP BOOKING FORM AT THE BOTTOM -> SENDS STRAIGHT TO WHATSAPP -->
    <section class="spad" id="book">
      <div class="container">
        <div class="section-title" style="margin-bottom:40px;">
          <span><?= e($sec['eyebrow'] ?: 'Direct Reservations') ?></span>
          <h2><?= e($sec['heading'] ?: 'Book Your Stay') ?></h2>
          <p><?= e($sec['subheading'] ?: 'Complete your reservation request below in one simple step and send it straight to our WhatsApp desk for confirmation.') ?></p>
        </div>

        <div class="contact-grid" style="align-items:start;">
          <form class="glass-booking-card" method="post" action="/reservations" data-live-quote>
            <?= csrf_field() ?>
            <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">

            <div class="field">
              <label for="homeBookSuite">Preferred Suite</label>
              <select id="homeBookSuite" name="room_category_id" required>
                <?php foreach ($rooms as $r): ?>
                  <option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?>: <?= e(money($r['base_rate'])) ?> / night</option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-grid">
              <div class="field"><label for="hbIn">Check In</label><input id="hbIn" name="check_in_date" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($todayTomorrow) ?>" required></div>
              <div class="field"><label for="hbOut">Check Out</label><input id="hbOut" name="check_out_date" type="date" data-role="checkout" min="<?= e($todayTomorrow) ?>" value="<?= e($dayAfter) ?>" required></div>
            </div>

            <div class="form-grid">
              <div class="field"><label for="hbAdults">Adults</label>
                <select id="hbAdults" name="adults">
                  <option value="1">1 Adult</option>
                  <option value="2" selected>2 Adults</option>
                  <option value="3">3 Adults</option>
                  <option value="4">4 Adults</option>
                </select>
              </div>
              <div class="field"><label for="hbChildren">Children</label>
                <select id="hbChildren" name="children">
                  <option value="0" selected>0</option>
                  <option value="1">1</option>
                  <option value="2">2</option>
                  <option value="3">3</option>
                </select>
              </div>
            </div>

            <div class="rate-summary" data-quote-output></div>

            <div class="field"><label for="hbName">Full Name</label><input id="hbName" name="full_name" type="text" placeholder="Your full name" required></div>
            <div class="form-grid">
              <div class="field"><label for="hbPhone">Telephone / WhatsApp</label><input id="hbPhone" name="phone" type="tel" placeholder="0812 000 0000" required></div>
              <div class="field"><label for="hbEmail">Email Address (Optional)</label><input id="hbEmail" name="email" type="email" placeholder="Optional"></div>
            </div>
            <div class="field"><label for="hbReq">Special Requests</label><textarea id="hbReq" name="special_requests" rows="2" placeholder="Late arrival or preferences"></textarea></div>

            <button class="gb-submit" type="submit">Book &amp; Send via WhatsApp</button>
            <p style="font-size:12.5px;color:var(--muted);margin-top:10px;text-align:center;">Saves your booking reference and opens WhatsApp (<?= e($waDisplay) ?>) with your pre-filled reservation request.</p>
          </form>

          <div class="panel" style="padding:32px;">
            <span style="font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:8px;">24/7 Hospitality Desk</span>
            <h3 style="font-size:26px;margin-bottom:14px;">Instant WhatsApp Confirmation</h3>
            <p style="font-size:15px;color:var(--muted);margin-bottom:24px;">Every booking request submitted here generates an official Booking Reference and opens WhatsApp directly to our reservations desk so our team can confirm your suite right away.</p>
            <div class="info-row">
              <div class="info-badge"><?= app_icon('whatsapp') ?></div>
              <div><strong>WhatsApp Desk</strong><span><a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></span></div>
            </div>
            <div class="info-row">
              <div class="info-badge"><?= app_icon('phone') ?></div>
              <div><strong>Direct Telephone</strong><span><a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></span></div>
            </div>
            <div class="info-row">
              <div class="info-badge"><?= app_icon('map') ?></div>
              <div><strong>Official Address</strong><span><?= e($address) ?></span></div>
            </div>
            <div class="info-row">
              <div class="info-badge"><?= app_icon('clock') ?></div>
              <div><strong>Check-in &amp; Check-out</strong><span>Check-in from <?= e(Settings::get('checkin_time', '1:00 PM')) ?> | Check-out by <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span></div>
            </div>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>
<?php endforeach; ?>
