<?php
$todayTomorrow  = date('Y-m-d', strtotime('+1 day'));
$dayAfter       = date('Y-m-d', strtotime('+2 days'));
$aboutMedia1    = (int)Settings::get('about_media_id', '8');
$aboutMedia2    = (int)Settings::get('about_secondary_media_id', '2');
$hotelName      = Settings::get('hotel_name', 'Brentford Retro Apartments');
$address        = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
$waNumber       = Settings::get('whatsapp_number', '+2348121016655');
$waDisplay      = Settings::get('whatsapp_display', '0812 101 6655');
$phoneNumber    = Settings::get('phone_number', '+2349055550267');
$phoneDisplay   = Settings::get('phone_display', '0905 555 0267');
?>

<!-- SONA HERO SECTION: Full-Bleed Image Slider + Floating Apple Glass Booking Card -->
<section class="hero-section" aria-label="Featured property showcase">
  <div class="hero-slides">
    <?php foreach ($heroSlides as $i => $slide): ?>
      <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>">
        <?= MediaManager::pictureTag((int)$slide['media_id'], $slide['headline'], '', $i > 0) ?>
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
              <a class="primary-btn primary-btn-light" href="<?= e($slide['cta_primary_url'] ?: '/rooms') ?>"><?= e($slide['cta_primary_text']) ?></a>
            <?php endif; ?>
            <?php if (!empty($slide['cta_secondary_text'])): ?>
              <a class="btn btn-glass btn-sm" href="<?= e($slide['cta_secondary_url'] ?: '/reservations') ?>"><?= e($slide['cta_secondary_text']) ?></a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Sona Right-Side Booking Card with Apple Liquid Glassmorphism -->
    <div class="glass-booking-card">
      <h2>Booking Your Stay</h2>
      <form action="/reservations" method="get" aria-label="Check suite availability">
        <div class="gb-field">
          <label for="hbCheckIn">Check In:</label>
          <input id="hbCheckIn" name="check_in" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($todayTomorrow) ?>" required>
        </div>
        <div class="gb-field">
          <label for="hbCheckOut">Check Out:</label>
          <input id="hbCheckOut" name="check_out" type="date" data-role="checkout" min="<?= e($todayTomorrow) ?>" value="<?= e($dayAfter) ?>" required>
        </div>
        <div class="gb-field">
          <label for="hbGuests">Guests:</label>
          <select id="hbGuests" name="adults">
            <option value="1">1 Adult</option>
            <option value="2" selected>2 Adults</option>
            <option value="3">3 Adults</option>
            <option value="4">4 Adults</option>
          </select>
        </div>
        <div class="gb-field">
          <label for="hbSuite">Preferred Suite:</label>
          <select id="hbSuite" name="suite">
            <option value="">All Available Suites</option>
            <?php foreach ($rooms as $r): ?>
              <option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?> (<?= e(money($r['base_rate'])) ?>/night)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="gb-submit" type="submit">Check Availability</button>
      </form>
    </div>
  </div>

  <?php if (count($heroSlides) > 1): ?>
    <div class="hero-dots" aria-label="Hero slide navigation">
      <?php foreach ($heroSlides as $i => $slide): ?>
        <button class="hero-dot <?= $i === 0 ? 'active' : '' ?>" type="button" aria-label="View slide <?= $i + 1 ?>"></button>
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
    <!-- Sona About Us: 2-Column Split with Dual Portrait Photographs -->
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
            <?= MediaManager::pictureTag($aboutMedia2, 'Vintage suite interior at ' . $hotelName) ?>
          </div>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'amenities'): ?>
    <!-- Sona Services / Amenities: 3-Column Frosted Glass Grid with Minimal Line Icons -->
    <section class="spad services-section" id="amenities">
      <div class="container">
        <div class="section-title">
          <span><?= e($sec['eyebrow'] ?: 'Executive Modern Amenities') ?></span>
          <h2><?= e($sec['heading'] ?: 'Everything You Need, Done Beautifully') ?></h2>
          <?php if (!empty($sec['subheading'])): ?><p><?= e($sec['subheading']) ?></p><?php endif; ?>
        </div>
        <div class="services-grid">
          <?php foreach ($amenities as $a): ?>
            <article class="service-item">
              <div class="service-icon"><?= app_icon($a['icon_key']) ?></div>
              <h3><?= e($a['name']) ?></h3>
              <p><?= e($a['short_description']) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'rooms'): ?>
    <!-- Sona Full-Width 4-Column Edge-to-Edge Room Showcase with Frosted Glass Hover Reveal -->
    <section class="spad" id="suites" style="padding-top:40px;">
      <div class="container">
        <div class="section-title">
          <span><?= e($sec['eyebrow'] ?: 'Accommodation') ?></span>
          <h2><?= e($sec['heading'] ?: 'Our Signature Suites') ?></h2>
          <?php if (!empty($sec['subheading'])): ?><p><?= e($sec['subheading']) ?></p><?php endif; ?>
        </div>
      </div>
      <div class="hp-room-section">
        <div class="hp-room-grid">
          <?php foreach ($rooms as $r):
            $feats = json_decode((string)$r['amenities_json'], true) ?: [];
            $servicesSummary = implode(', ', array_slice($feats, 0, 3));
          ?>
            <article class="hp-room-item">
              <div class="hp-room-bg">
                <?= MediaManager::pictureTag((int)$r['primary_media_id'], $r['name']) ?>
              </div>
              <div class="hp-room-scrim"></div>
              <div class="hr-glass-panel">
                <h3><?= e($r['name']) ?></h3>
                <div class="hr-price"><?= e(money($r['base_rate'])) ?> <span>/ per night</span></div>
                <div class="hr-details-reveal">
                  <table class="hr-spec-table">
                    <tbody>
                      <tr><td class="r-o">Size:</td><td><?= (int)$r['room_size_sqm'] ?> sqm</td></tr>
                      <tr><td class="r-o">Capacity:</td><td>Max <?= (int)$r['max_occupancy'] ?> guests</td></tr>
                      <tr><td class="r-o">Bed:</td><td><?= e($r['bed_configuration']) ?></td></tr>
                      <?php if ($servicesSummary !== ''): ?>
                        <tr><td class="r-o">Features:</td><td><?= e($servicesSummary) ?></td></tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                  <div class="hr-actions">
                    <a class="primary-btn primary-btn-light" href="/rooms/<?= e($r['slug']) ?>">More Details</a>
                    <a class="btn btn-primary btn-sm" href="/reservations?suite=<?= (int)$r['id'] ?>">Reserve</a>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'testimonials'): ?>
    <!-- Sona Centered Testimonials Band -->
    <section class="spad testimonial-section" id="testimonials">
      <div class="container">
        <div class="section-title">
          <span><?= e($sec['eyebrow'] ?: 'Verified Guest Voices') ?></span>
          <h2><?= e($sec['heading'] ?: 'What Our Guests Say') ?></h2>
        </div>
        <?php if (!empty($testimonials)): ?>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:24px;">
            <?php foreach ($testimonials as $t): ?>
              <div class="testimonial-glass" style="padding:32px 28px;">
                <p class="quote">"<?= e($t['message']) ?>"</p>
                <div class="testimonial-author"><?= e($t['guest_name']) ?> (<?= (int)$t['rating'] ?>/5 Verified Stay)</div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="testimonial-glass">
            <p class="quote">"<?= e(Settings::get('homepage_quote', 'Step into a world where every detail whispers elegance and every comfort answers modern life.')) ?>"</p>
            <p style="font-size:15px;color:var(--muted);margin-bottom:22px;">We publish only genuine testimonials from verified <?= e($hotelName) ?> stays. Stayed with us recently in Ungwan Rimi, Kaduna? Share your verified review using your booking reference.</p>
            <a class="primary-btn" href="/contact#feedback">Share Verified Feedback</a>
          </div>
        <?php endif; ?>
      </div>
    </section>

  <?php elseif ($key === 'gallery' && !empty($gallery)): ?>
    <!-- Sona Asymmetric 2-Row Editorial Photo Grid (Row 1: 3 Cards; Row 2: Wide 2/3 + 1/3 Card) -->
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

  <?php elseif ($key === 'offers' && !empty($offers)): ?>
    <section class="spad spad-cream" id="offers">
      <div class="container">
        <div class="section-title">
          <span><?= e($sec['eyebrow'] ?: 'Packages & Privileges') ?></span>
          <h2><?= e($sec['heading'] ?: 'Special Offers') ?></h2>
        </div>
        <div class="rooms-boxed-grid">
          <?php foreach ($offers as $of): ?>
            <article class="room-boxed-card">
              <div class="room-boxed-photo">
                <?= MediaManager::pictureTag((int)$of['media_id'], $of['title']) ?>
                <?php if (!empty($of['badge'])): ?><span class="room-avail-badge"><?= e($of['badge']) ?></span><?php endif; ?>
              </div>
              <div class="room-boxed-body">
                <h3><?= e($of['title']) ?></h3>
                <p style="margin-bottom:20px;"><?= e($of['summary']) ?></p>
                <div style="margin-top:auto;display:flex;gap:14px;align-items:center;">
                  <a class="btn btn-primary btn-sm" href="/reservations<?= !empty($of['promo_code']) ? '?promo=' . rawurlencode($of['promo_code']) : '' ?>">Book With Offer</a>
                  <a class="primary-btn" href="/offers">Details</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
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
    <section class="spad" id="book">
      <div class="container">
        <div class="panel contact-grid" style="align-items:center;">
          <div>
            <span style="font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:8px;"><?= e($sec['eyebrow'] ?: 'Reservations') ?></span>
            <h2 style="font-size:clamp(1.8rem,3vw,2.35rem);margin-bottom:12px;"><?= e($sec['heading'] ?: 'Book Your Stay') ?></h2>
            <p style="margin-bottom:22px;"><?= e($sec['subheading'] ?: 'Reach out to reserve your suite or plan an event. Our team responds promptly day or night.') ?></p>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
              <a class="btn btn-primary" href="/reservations">Check Live Availability</a>
              <a class="btn btn-whatsapp" href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener">WhatsApp <?= e($waDisplay) ?></a>
            </div>
          </div>
          <div>
            <?php if (!empty($faqs)): ?>
              <h3 style="font-size:20px;margin-bottom:14px;">Quick Guest Questions</h3>
              <div class="faq-list">
                <?php foreach (array_slice($faqs, 0, 3) as $fq): ?>
                  <details class="faq-item">
                    <summary style="padding:14px 18px;font-size:16px;"><?= e($fq['question']) ?></summary>
                    <div class="faq-answer" style="padding:0 18px 14px;font-size:14.5px;"><?= e($fq['answer']) ?></div>
                  </details>
                <?php endforeach; ?>
              </div>
              <div style="margin-top:14px;"><a class="primary-btn" href="/faqs">View All FAQs</a></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>
<?php endforeach; ?>
