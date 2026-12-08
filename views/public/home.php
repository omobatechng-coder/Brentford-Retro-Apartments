<?php
$todayTomorrow = date('Y-m-d', strtotime('+1 day'));
$dayAfter      = date('Y-m-d', strtotime('+2 days'));
$aboutMediaId  = (int)Settings::get('about_media_id', '8');
$cafeMediaId   = (int)Settings::get('cafe_hero_media_id', '7');
$hotelName     = Settings::get('hotel_name', 'Brentford Retro Apartments');
$address       = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
$waNumber      = Settings::get('whatsapp_number', '+2348121016655');
$waDisplay     = Settings::get('whatsapp_display', '0812 101 6655');
$phoneNumber   = Settings::get('phone_number', '+2349055550267');
$phoneDisplay  = Settings::get('phone_display', '0905 555 0267');
?>

<!-- FULL-WIDTH PHOTOGRAPHIC HERO CAROUSEL (100% Managed in Admin > Homepage & Media Library) -->
<section class="hero-wrap" aria-label="Featured property showcase">
  <div class="hero-slides">
    <?php foreach ($heroSlides as $i => $slide): ?>
      <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>">
        <?= MediaManager::pictureTag((int)$slide['media_id'], $slide['headline'], '', $i > 0) ?>
        <div class="hero-scrim" style="opacity:<?= e((string)($slide['overlay_opacity'] ?? '0.48')) ?>;"></div>
        <div class="hero-content" style="position:absolute;inset:0;display:flex;align-items:flex-end;">
          <div class="hero-copy" style="padding-bottom:3.6rem;">
            <?php if (!empty($slide['eyebrow'])): ?>
              <span class="eyebrow"><?= e($slide['eyebrow']) ?></span>
            <?php endif; ?>
            <?php if ($i === 0): ?>
              <h1><?= e($slide['headline']) ?></h1>
            <?php else: ?>
              <h2 style="font-size:clamp(2.35rem,5.2vw,4.1rem);color:#fff;margin-bottom:1.15rem;line-height:1.1;"><?= e($slide['headline']) ?></h2>
            <?php endif; ?>
            <?php if (!empty($slide['subheadline'])): ?>
              <p><?= e($slide['subheadline']) ?></p>
            <?php endif; ?>
            <div class="hero-cta-row">
              <?php if (!empty($slide['cta_primary_text'])): ?>
                <a class="btn btn-primary" href="<?= e($slide['cta_primary_url'] ?: '/reservations') ?>"><?= e($slide['cta_primary_text']) ?></a>
              <?php endif; ?>
              <?php if (!empty($slide['cta_secondary_text'])): ?>
                <a class="btn btn-outline-light" href="<?= e($slide['cta_secondary_url'] ?: '/rooms') ?>"><?= e($slide['cta_secondary_text']) ?></a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if (count($heroSlides) > 1): ?>
    <div class="hero-controls" aria-label="Slide navigation">
      <?php foreach ($heroSlides as $i => $slide): ?>
        <button class="hero-dot <?= $i === 0 ? 'active' : '' ?>" type="button" aria-label="View slide <?= $i + 1 ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- INTEGRATED BOOKING SEARCH BAR -->
<div class="booking-bar-outer">
  <form class="booking-bar" action="/reservations" method="get" aria-label="Check suite availability">
    <div class="bb-field">
      <label for="hbCheckIn">Check-in Date</label>
      <input id="hbCheckIn" name="check_in" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($todayTomorrow) ?>" required>
    </div>
    <div class="bb-field">
      <label for="hbCheckOut">Check-out Date</label>
      <input id="hbCheckOut" name="check_out" type="date" data-role="checkout" min="<?= e($todayTomorrow) ?>" value="<?= e($dayAfter) ?>" required>
    </div>
    <div class="bb-field">
      <label for="hbGuests">Guests</label>
      <select id="hbGuests" name="adults">
        <option value="1">1 Guest</option>
        <option value="2" selected>2 Guests</option>
        <option value="3">3 Guests</option>
        <option value="4">4 Guests</option>
      </select>
    </div>
    <div class="bb-field">
      <label for="hbSuite">Preferred Suite</label>
      <select id="hbSuite" name="suite">
        <option value="">All Available Suites</option>
        <?php foreach ($rooms as $r): ?>
          <option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?> (<?= e(money($r['base_rate'])) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Check Availability</button>
  </form>
</div>

<!-- DYNAMICALLY ORDERED HOMEPAGE SECTIONS (Editable & Reorderable in Admin > Homepage) -->
<?php foreach ($sections as $sec): ?>
  <?php $key = $sec['section_key']; ?>

  <?php if ($sec['section_type'] === 'custom'): ?>
    <section class="section">
      <div class="wrap">
        <div class="<?= !empty($sec['media_id']) ? 'split-grid' : 'wrap-narrow' ?>">
          <div class="story-text">
            <?php if (!empty($sec['eyebrow'])): ?><span class="eyebrow eyebrow-dark"><?= e($sec['eyebrow']) ?></span><?php endif; ?>
            <h2><?= e($sec['heading']) ?></h2>
            <?php if (!empty($sec['subheading'])): ?><p><?= e($sec['subheading']) ?></p><?php endif; ?>
            <div><?= safe_html((string)$sec['body_html']) ?></div>
            <?php if (!empty($sec['cta_text']) && !empty($sec['cta_url'])): ?>
              <div style="margin-top:1.5rem;"><a class="btn btn-primary" href="<?= e($sec['cta_url']) ?>"><?= e($sec['cta_text']) ?></a></div>
            <?php endif; ?>
          </div>
          <?php if (!empty($sec['media_id'])): ?>
            <div class="split-media"><?= MediaManager::pictureTag((int)$sec['media_id'], $sec['heading']) ?></div>
          <?php endif; ?>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'about'): ?>
    <section class="section" id="about">
      <div class="wrap split-grid">
        <div class="story-text">
          <span class="eyebrow eyebrow-dark"><?= e($sec['eyebrow'] ?: Settings::get('homepage_story_eyebrow', 'Our Story')) ?></span>
          <h2><?= e($sec['heading'] ?: Settings::get('homepage_story_heading', 'A Retro Soul, A Modern Heart')) ?></h2>
          <?php foreach (explode("\n\n", Settings::get('homepage_story_body')) as $para): ?>
            <?php if (trim($para) !== ''): ?><p><?= e(trim($para)) ?></p><?php endif; ?>
          <?php endforeach; ?>
          <div class="story-quote">“<?= e(Settings::get('homepage_about_quote', 'Old-world warmth, new-world comfort. Brentford is not just a place to stay — it is a place to remember.')) ?>”</div>
          <p class="signature"><?= e(Settings::get('homepage_story_signature', '— The Brentford Experience')) ?></p>
          <a class="btn btn-outline" href="/about">Discover Our Story</a>
        </div>
        <div class="split-media">
          <?= MediaManager::pictureTag($aboutMediaId, 'Reception at ' . $hotelName) ?>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'rooms'): ?>
    <section class="section section-dark" id="suites">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow"><?= e($sec['eyebrow'] ?: 'Accommodation') ?></span>
          <h2><?= e($sec['heading'] ?: 'Our Signature Suites') ?></h2>
          <?php if (!empty($sec['subheading'])): ?><p><?= e($sec['subheading']) ?></p><?php endif; ?>
          <div class="hairline"></div>
        </div>
        <div class="room-grid">
          <?php foreach ($rooms as $r):
            $feats = json_decode((string)$r['amenities_json'], true) ?: [];
          ?>
            <article class="room-card">
              <a href="/rooms/<?= e($r['slug']) ?>" class="room-photo" aria-label="View <?= e($r['name']) ?>">
                <?= MediaManager::pictureTag((int)$r['primary_media_id'], $r['name']) ?>
                <span class="room-price-tag"><?= e(money($r['base_rate'])) ?> <small>/ night</small></span>
              </a>
              <div class="room-body">
                <h3><a href="/rooms/<?= e($r['slug']) ?>" style="text-decoration:none;"><?= e($r['name']) ?></a></h3>
                <p class="desc"><?= e($r['short_description']) ?></p>
                <div class="room-specs">
                  <span><?= e($r['bed_configuration']) ?></span>
                  <span>Up to <?= (int)$r['max_occupancy'] ?> Guests</span>
                  <span><?= (int)$r['room_size_sqm'] ?> m&sup2;</span>
                </div>
                <?php if ($feats): ?>
                  <ul class="feature-list">
                    <?php foreach (array_slice($feats, 0, 4) as $ft): ?>
                      <li><?= e($ft) ?></li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
                <div class="room-actions">
                  <a class="btn btn-primary btn-sm" href="/reservations?suite=<?= (int)$r['id'] ?>">Reserve Suite</a>
                  <a class="btn btn-outline-light btn-sm" href="/rooms/<?= e($r['slug']) ?>">Suite Details</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'amenities'): ?>
    <section class="section" id="amenities">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow eyebrow-dark"><?= e($sec['eyebrow'] ?: 'Executive Modern Amenities') ?></span>
          <h2><?= e($sec['heading'] ?: 'Everything You Need, Done Beautifully') ?></h2>
          <?php if (!empty($sec['subheading'])): ?><p><?= e($sec['subheading']) ?></p><?php endif; ?>
          <div class="hairline"></div>
        </div>
        <div class="amen-grid">
          <?php foreach ($amenities as $a): ?>
            <div class="amen-card">
              <div class="amen-icon"><?= app_icon($a['icon_key']) ?></div>
              <h3><?= e($a['name']) ?></h3>
              <p><?= e($a['short_description']) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'cafe'): ?>
    <section class="section section-cream" id="cafe">
      <div class="wrap split-grid reverse">
        <div class="story-text">
          <span class="eyebrow eyebrow-dark"><?= e($sec['eyebrow'] ?: 'In-House Café & Lounge') ?></span>
          <h2><?= e($sec['heading'] ?: 'Brentford Café & Lounge') ?></h2>
          <p><?= e(Settings::get('cafe_intro', 'In-house café serving continental breakfast, coffee and light meals daily.')) ?></p>
          <p style="font-size:.9rem;color:var(--muted);"><strong>Service Hours:</strong> <?= e(Settings::get('cafe_hours')) ?></p>
          <div style="margin-top:1.5rem;display:flex;gap:.8rem;flex-wrap:wrap;">
            <a class="btn btn-dark" href="/cafe">Explore Café &amp; Menu</a>
            <a class="btn btn-outline" href="/reservations">Book a Stay</a>
          </div>
        </div>
        <div class="split-media">
          <?= MediaManager::pictureTag($cafeMediaId, 'In-House Café at ' . $hotelName) ?>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'gallery' && !empty($gallery)): ?>
    <section class="section" id="gallery">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow eyebrow-dark"><?= e($sec['eyebrow'] ?: 'The Brentford Experience') ?></span>
          <h2><?= e($sec['heading'] ?: 'Inside ' . $hotelName) ?></h2>
          <?php if (!empty($sec['subheading'])): ?><p><?= e($sec['subheading']) ?></p><?php endif; ?>
          <div class="hairline"></div>
        </div>
        <div class="gallery-grid">
          <?php foreach ($gallery as $g): $fullUrl = MediaManager::url((int)$g['media_id']); ?>
            <div class="gallery-item" data-lightbox-src="<?= e($fullUrl) ?>" data-lightbox-caption="<?= e($g['caption'] ?: $g['title']) ?>" tabindex="0" role="button" aria-label="Enlarge <?= e($g['caption'] ?: $g['title']) ?>">
              <?= MediaManager::pictureTag((int)$g['media_id'], $g['alt_text'] ?: $g['caption']) ?>
              <?php if (!empty($g['caption'])): ?>
                <div class="gallery-caption"><?= e($g['caption']) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <div style="text-align:center;margin-top:2.2rem;">
          <a class="btn btn-outline" href="/gallery">View Full Photo Gallery</a>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'quote_banner'): ?>
    <section class="quote-banner">
      <div class="wrap">
        <blockquote>“<?= e(Settings::get('homepage_quote', $sec['heading'])) ?>”</blockquote>
        <p class="attr"><?= e($hotelName) ?> · <?= e(Settings::get('city', 'Kaduna')) ?></p>
        <a class="btn btn-gold" href="/reservations">Reserve Your Suite</a>
      </div>
    </section>

  <?php elseif ($key === 'offers' && !empty($offers)): ?>
    <section class="section section-cream" id="offers">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow eyebrow-dark"><?= e($sec['eyebrow'] ?: 'Packages & Privileges') ?></span>
          <h2><?= e($sec['heading'] ?: 'Special Offers') ?></h2>
          <div class="hairline"></div>
        </div>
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
                <div class="room-actions">
                  <a class="btn btn-primary btn-sm" href="/reservations<?= !empty($of['promo_code']) ? '?promo=' . rawurlencode($of['promo_code']) : '' ?>">Book With Offer</a>
                  <a class="btn btn-outline btn-sm" href="/offers">Details</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'testimonials'): ?>
    <section class="section" id="testimonials">
      <div class="wrap">
        <div class="section-head">
          <span class="eyebrow eyebrow-dark"><?= e($sec['eyebrow'] ?: 'Verified Guest Voices') ?></span>
          <h2><?= e($sec['heading'] ?: 'Guest Experiences') ?></h2>
          <div class="hairline"></div>
        </div>
        <?php if (!empty($testimonials)): ?>
          <div class="room-grid">
            <?php foreach ($testimonials as $t): ?>
              <div class="panel">
                <div style="color:var(--gold);margin-bottom:.6rem;letter-spacing:.15em;"><?= str_repeat('★', (int)$t['rating']) ?></div>
                <p style="font-family:var(--font-editorial);font-style:italic;font-size:1.2rem;color:var(--walnut);margin-bottom:1rem;">“<?= e($t['message']) ?>”</p>
                <div style="font-size:.82rem;color:var(--muted);"><strong><?= e($t['guest_name']) ?></strong> · Verified Stay</div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="panel" style="max-width:700px;margin:0 auto;text-align:center;">
            <p style="font-family:var(--font-editorial);font-style:italic;font-size:1.25rem;color:var(--walnut);margin-bottom:1rem;">We publish only genuine testimonials from verified <?= e($hotelName) ?> guests.</p>
            <p style="color:var(--muted);font-size:.92rem;margin-bottom:1.3rem;">Recently stayed with us in Ungwan Rimi, Kaduna? Share your experience using your booking reference.</p>
            <a class="btn btn-outline btn-sm" href="/contact#feedback">Submit Verified Guest Feedback</a>
          </div>
        <?php endif; ?>
      </div>
    </section>

  <?php elseif ($key === 'location'): ?>
    <section class="section section-cream" id="location">
      <div class="wrap contact-grid">
        <div>
          <span class="eyebrow eyebrow-dark"><?= e($sec['eyebrow'] ?: 'Ungwan Rimi · Kaduna') ?></span>
          <h2 style="font-size:clamp(1.8rem,3.2vw,2.5rem);margin-bottom:1rem;"><?= e($sec['heading'] ?: 'Find Us in Kaduna') ?></h2>
          <p style="color:var(--muted);margin-bottom:1.5rem;">Located in the serene, distinguished residential neighbourhood of Ungwan Rimi with convenient access across Kaduna.</p>
          <div class="info-row">
            <div class="info-badge">⚑</div>
            <div><strong>Official Address</strong><span><?= e($address) ?></span></div>
          </div>
          <div class="info-row">
            <div class="info-badge">✆</div>
            <div><strong>WhatsApp Reservations</strong><span><a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></span></div>
          </div>
          <div class="info-row">
            <div class="info-badge">☎</div>
            <div><strong>Direct Telephone</strong><span><a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></span></div>
          </div>
          <div class="info-row">
            <div class="info-badge">◷</div>
            <div><strong>Check-in &amp; Check-out</strong><span>Check-in from <?= e(Settings::get('checkin_time', '1:00 PM')) ?> · Check-out by <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span></div>
          </div>
          <a class="btn btn-dark btn-sm" href="/location">View Directions &amp; Area Guide</a>
        </div>
        <div>
          <iframe class="map-frame" title="Map to <?= e($hotelName) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
            src="https://maps.google.com/maps?q=<?= rawurlencode(Settings::get('map_embed_query', $address)) ?>&t=&z=15&ie=UTF8&iwloc=&output=embed"></iframe>
        </div>
      </div>
    </section>

  <?php elseif ($key === 'contact_cta'): ?>
    <section class="section" id="book">
      <div class="wrap">
        <div class="panel" style="display:grid;grid-template-columns:1.1fr .9fr;gap:2.5rem;align-items:center;">
          <div>
            <span class="eyebrow eyebrow-dark"><?= e($sec['eyebrow'] ?: 'Reservations') ?></span>
            <h2 style="font-size:clamp(1.7rem,3vw,2.3rem);margin-bottom:.75rem;"><?= e($sec['heading'] ?: 'Book Your Stay') ?></h2>
            <p style="color:var(--muted);margin-bottom:1.4rem;"><?= e($sec['subheading'] ?: 'Reach out to reserve your suite, or plan an event. Our team responds promptly — day or night.') ?></p>
            <div style="display:flex;gap:.8rem;flex-wrap:wrap;">
              <a class="btn btn-primary" href="/reservations">Check Live Availability</a>
              <a class="btn btn-whatsapp" href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener">WhatsApp <?= e($waDisplay) ?></a>
            </div>
          </div>
          <div>
            <?php if (!empty($faqs)): ?>
              <h3 style="font-size:1.15rem;margin-bottom:.85rem;">Quick Guest Questions</h3>
              <div class="faq-list">
                <?php foreach (array_slice($faqs, 0, 3) as $fq): ?>
                  <details class="faq-item">
                    <summary style="padding:.85rem 1.1rem;font-size:.96rem;"><?= e($fq['question']) ?></summary>
                    <div class="faq-answer" style="padding:0 1.1rem 1rem;font-size:.88rem;"><?= e($fq['answer']) ?></div>
                  </details>
                <?php endforeach; ?>
              </div>
              <div style="margin-top:.85rem;"><a href="/faqs" style="font-size:.84rem;color:var(--burgundy);text-decoration:none;">View all FAQs &rarr;</a></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>
<?php endforeach; ?>
