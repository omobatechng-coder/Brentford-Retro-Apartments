<?php
$feats = json_decode((string)$room['amenities_json'], true) ?: [];
$primaryUrl = MediaManager::url((int)($photos[0]['id'] ?? $room['primary_media_id']));
$primaryAlt = $photos[0]['alt_text'] ?? $room['name'];
$defIn  = date('Y-m-d', strtotime('+1 day'));
$defOut = date('Y-m-d', strtotime('+2 days'));
?>
<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag((int)$room['primary_media_id'], $room['name'], '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1><?= e($room['name']) ?></h1>
    <ul class="breadcrumb-trail">
      <li><a href="/">Home</a></li><li>/</li>
      <li><a href="/rooms">Suites</a></li><li>/</li>
      <li><?= e($room['name']) ?></li>
    </ul>
  </div>
</section>

<section class="spad">
  <div class="container detail-layout">
    <!-- Left Column (Sona Room Details Layout) -->
    <div>
      <div class="detail-main-img" id="detailMainWrap" data-lightbox-src="<?= e($primaryUrl) ?>" data-lightbox-caption="<?= e($primaryAlt) ?>">
        <img id="detailMainImg" src="<?= e($primaryUrl) ?>" alt="<?= e($primaryAlt) ?>">
      </div>
      <?php if (count($photos) > 1): ?>
        <div class="detail-thumbs" role="list">
          <?php foreach ($photos as $idx => $p): $full = MediaManager::url((int)$p['id']); $th = MediaManager::url((int)$p['id'], true); ?>
            <button type="button" class="detail-thumb <?= $idx === 0 ? 'active' : '' ?>" data-full-src="<?= e($full) ?>" data-alt="<?= e($p['alt_text'] ?: $room['name']) ?>" aria-label="View photograph <?= $idx + 1 ?>">
              <img src="<?= e($th) ?>" alt="<?= e($p['alt_text'] ?: $room['name']) ?>" loading="lazy">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div style="margin-top:32px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:14px;margin-bottom:14px;">
          <h2 style="font-size:32px;"><?= e($room['name']) ?></h2>
          <div class="room-boxed-price" style="margin:0;"><?= e(money($room['base_rate'])) ?> <span>/ per night</span></div>
        </div>

        <table class="sona-spec-table" style="max-width:560px;margin-bottom:24px;">
          <tbody>
            <tr><td class="r-o">Size:</td><td><?= (int)$room['room_size_sqm'] ?> sqm</td></tr>
            <tr><td class="r-o">Capacity:</td><td>Max <?= (int)$room['max_occupancy'] ?> guests</td></tr>
            <tr><td class="r-o">Bed:</td><td><?= e($room['bed_configuration']) ?></td></tr>
            <tr><td class="r-o">Bathroom:</td><td><?= e($room['bathroom_facilities']) ?></td></tr>
            <tr><td class="r-o">Inclusions:</td><td><?= e(implode(', ', $feats)) ?></td></tr>
            <?php if ($room['weekend_rate'] !== null && (float)$room['weekend_rate'] > 0): ?>
              <tr><td class="r-o">Weekend Rate:</td><td><?= e(money($room['weekend_rate'])) ?> / night</td></tr>
            <?php endif; ?>
            <tr><td class="r-o">Units Active:</td><td><?= $unitCount ?> physical suite(s)</td></tr>
            <tr><td class="r-o">Check-in / Out:</td><td><?= e(Settings::get('checkin_time', '1:00 PM')) ?> / <?= e(Settings::get('checkout_time', '12:00 PM')) ?></td></tr>
          </tbody>
        </table>

        <p style="font-size:16px;line-height:1.78;color:var(--body);"><?= nl2br(e($room['full_description'])) ?></p>
      </div>
    </div>

    <!-- Right Column (Sona Sticky Frosted Glass Booking Form) -->
    <aside class="sticky-book-card">
      <form class="glass-booking-card" method="post" action="/reservations" data-live-quote>
        <?= csrf_field() ?>
        <input type="hidden" name="room_category_id" value="<?= (int)$room['id'] ?>">
        <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">

        <h2 style="font-size:26px;margin-bottom:20px;">Your Reservation</h2>

        <div class="form-grid">
          <div class="field"><label for="rdIn">Check In</label><input id="rdIn" name="check_in_date" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($defIn) ?>" required></div>
          <div class="field"><label for="rdOut">Check Out</label><input id="rdOut" name="check_out_date" type="date" data-role="checkout" min="<?= e($defIn) ?>" value="<?= e($defOut) ?>" required></div>
        </div>
        <div class="form-grid">
          <div class="field"><label for="rdAdults">Adults</label>
            <select id="rdAdults" name="adults">
              <?php for ($i = 1; $i <= (int)$room['max_occupancy']; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?> Adult<?= $i > 1 ? 's' : '' ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="field"><label for="rdChildren">Children</label>
            <select id="rdChildren" name="children">
              <?php for ($i = 0; $i <= max(0, (int)$room['max_occupancy'] - 1); $i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>
        </div>

        <div class="rate-summary" data-quote-output></div>

        <div class="field"><label for="rdName">Full Name</label><input id="rdName" name="full_name" type="text" placeholder="Your full name" required></div>
        <div class="form-grid">
          <div class="field"><label for="rdPhone">Phone / WhatsApp</label><input id="rdPhone" name="phone" type="tel" placeholder="0812 000 0000" required></div>
          <div class="field"><label for="rdEmail">Email (Optional)</label><input id="rdEmail" name="email" type="email" placeholder="you@example.com"></div>
        </div>
        <div class="field"><label for="rdPromo">Promo Code (Optional)</label><input id="rdPromo" name="promo_code" type="text" placeholder="Optional"></div>
        <div class="field"><label for="rdReq">Special Requests</label><textarea id="rdReq" name="special_requests" rows="2" placeholder="Late arrival or preferences"></textarea></div>

        <button class="gb-submit" type="submit">Submit Reservation</button>
        <p style="font-size:12.5px;color:var(--muted);margin-top:10px;text-align:center;">Creates your Booking Reference and opens your pre-filled WhatsApp confirmation.</p>
      </form>
    </aside>
  </div>

  <?php if (!empty($otherRooms)): ?>
    <div class="container" style="margin-top:72px;">
      <div class="section-title" style="margin-bottom:32px;">
        <span>Compare Accommodation</span>
        <h2>Other Signature Suites</h2>
      </div>
      <div class="gallery-grid">
        <?php foreach ($otherRooms as $or): ?>
          <article class="room-boxed-card">
            <a href="/rooms/<?= e($or['slug']) ?>" class="room-boxed-photo">
              <?= MediaManager::pictureTag((int)$or['primary_media_id'], $or['name']) ?>
            </a>
            <div class="room-boxed-body" style="padding:20px 22px;">
              <h3 style="font-size:21px;"><a href="/rooms/<?= e($or['slug']) ?>" style="text-decoration:none;"><?= e($or['name']) ?></a></h3>
              <div class="room-boxed-price" style="font-size:22px;margin-bottom:10px;"><?= e(money($or['base_rate'])) ?> <span>/ night</span></div>
              <p style="font-size:14.5px;margin-bottom:16px;"><?= e($or['short_description']) ?></p>
              <a class="primary-btn" href="/rooms/<?= e($or['slug']) ?>" style="margin-top:auto;">More Details</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>
