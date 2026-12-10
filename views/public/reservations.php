<?php
$address      = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
$waNumber     = Settings::get('whatsapp_number', '+2348121016655');
$waDisplay    = Settings::get('whatsapp_display', '0812 101 6655');
$phoneNumber  = Settings::get('phone_number', '+2349055550267');
$phoneDisplay = Settings::get('phone_display', '0905 555 0267');
$firstValidId = $selectedCatId ?: (!empty($rooms) ? (int)$rooms[0]['id'] : 1);
?>
<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(8, 'Reservations at Brentford Retro Apartments', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Reserve Your Stay</h1>
    <ul class="breadcrumb-trail">
      <li><a href="/">Home</a></li><li>/</li><li>Reservations</li>
    </ul>
    <p class="breadcrumb-lead">Complete your booking in one simple step and send your pre-filled reservation request directly to our WhatsApp desk for confirmation.</p>
  </div>
</section>

<section class="spad" style="padding-top:48px;">
  <div class="container">
    <div class="contact-grid" style="align-items:start;">
      <!-- Single General One-Step Booking Form -->
      <form class="glass-booking-card" method="post" action="/reservations" data-live-quote>
        <?= csrf_field() ?>
        <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">
        <span style="font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:4px;">Direct Booking</span>
        <h2 style="font-size:28px;margin-bottom:20px;">Book Your Suite</h2>

        <div class="field">
          <label for="bkSuite">Preferred Suite</label>
          <select id="bkSuite" name="room_category_id" required>
            <?php foreach ($rooms as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= (int)$cat['id'] === $firstValidId ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>: <?= e(money($cat['base_rate'])) ?> / night
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-grid">
          <div class="field"><label for="bkIn">Check In</label><input id="bkIn" name="check_in_date" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($checkIn) ?>" required></div>
          <div class="field"><label for="bkOut">Check Out</label><input id="bkOut" name="check_out_date" type="date" data-role="checkout" min="<?= e($checkIn) ?>" value="<?= e($checkOut) ?>" required></div>
        </div>

        <div class="form-grid">
          <div class="field"><label for="bkAdults">Adults</label>
            <select id="bkAdults" name="adults">
              <?php for ($i = 1; $i <= 4; $i++): ?><option value="<?= $i ?>" <?= $adults === $i ? 'selected' : '' ?>><?= $i ?> Adult<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?>
            </select>
          </div>
          <div class="field"><label for="bkChildren">Children</label>
            <select id="bkChildren" name="children">
              <?php for ($i = 0; $i <= 3; $i++): ?><option value="<?= $i ?>" <?= $children === $i ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
            </select>
          </div>
        </div>

        <div class="rate-summary" data-quote-output></div>

        <div class="field"><label for="bkName">Full Name</label><input id="bkName" name="full_name" type="text" placeholder="Your full name" required></div>
        <div class="form-grid">
          <div class="field"><label for="bkPhone">Telephone / WhatsApp</label><input id="bkPhone" name="phone" type="tel" placeholder="0812 000 0000" required></div>
          <div class="field"><label for="bkEmail">Email Address (Optional)</label><input id="bkEmail" name="email" type="email" placeholder="Optional"></div>
        </div>
        <div class="field"><label for="bkReq">Special Requests</label><textarea id="bkReq" name="special_requests" rows="3" placeholder="Late arrival or preferences"></textarea></div>

        <div style="font-size:13px;color:var(--muted);margin-bottom:16px;">
          By submitting, you agree to our <a href="/terms" style="color:var(--burgundy);">Booking Terms</a> and <a href="/privacy-policy" style="color:var(--burgundy);">Privacy Policy (NDPA 2023)</a>.
        </div>

        <button class="gb-submit" type="submit">Book &amp; Send via WhatsApp</button>
        <p style="font-size:12.5px;color:var(--muted);margin-top:10px;text-align:center;">Saves your booking reference and opens WhatsApp (<?= e($waDisplay) ?>) with your pre-filled reservation request.</p>
      </form>

      <!-- Direct Hospitality Desk Summary -->
      <div class="panel" style="padding:32px;">
        <span style="font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:8px;">24/7 Hospitality Desk</span>
        <h3 style="font-size:26px;margin-bottom:14px;">Instant WhatsApp Confirmation</h3>
        <p style="font-size:15px;color:var(--muted);margin-bottom:24px;">Submit your stay details once and we generate your official Booking Reference and open WhatsApp to our reservations desk (<?= e($waDisplay) ?>) with your booking request ready to send.</p>

        <div class="info-row">
          <div class="info-badge"><?= app_icon('whatsapp') ?></div>
          <div><strong>WhatsApp Reservations</strong><span><a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></span></div>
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

        <div style="margin-top:22px;padding-top:18px;border-top:1px solid var(--line);">
          <a class="primary-btn" href="/#suites">Browse All Suite Photos</a>
        </div>
      </div>
    </div>
  </div>
</section>
