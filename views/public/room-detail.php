<?php
$feats = json_decode((string)$room['amenities_json'], true) ?: [];
$primaryUrl = MediaManager::url((int)($photos[0]['id'] ?? $room['primary_media_id']));
$primaryAlt = $photos[0]['alt_text'] ?? $room['name'];
$defIn  = date('Y-m-d', strtotime('+1 day'));
$defOut = date('Y-m-d', strtotime('+2 days'));
?>
<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag((int)$room['primary_media_id'], $room['name'], '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb">
      <li><a href="/">Home</a></li><li>/</li>
      <li><a href="/rooms">Suites</a></li><li>/</li>
      <li><?= e($room['name']) ?></li>
    </ul>
    <h1><?= e($room['name']) ?></h1>
    <p class="lead"><?= e($room['short_description']) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap detail-layout">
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

      <div style="margin-top:2.2rem;">
        <span class="eyebrow eyebrow-dark">Suite Overview</span>
        <h2 style="font-size:1.8rem;margin-bottom:.85rem;">About the <?= e($room['name']) ?></h2>
        <p style="color:#4A4038;margin-bottom:1.5rem;"><?= nl2br(e($room['full_description'])) ?></p>

        <div class="panel" style="padding:1.5rem;margin-bottom:1.8rem;">
          <h3 style="font-size:1.15rem;margin-bottom:1rem;">Specifications &amp; Facilities</h3>
          <div class="form-grid" style="font-size:.92rem;">
            <div><strong>Bed Configuration:</strong> <?= e($room['bed_configuration']) ?></div>
            <div><strong>Room Size:</strong> <?= (int)$room['room_size_sqm'] ?> m&sup2;</div>
            <div><strong>Maximum Occupancy:</strong> <?= (int)$room['max_occupancy'] ?> Guest(s)</div>
            <div><strong>Bathroom:</strong> <?= e($room['bathroom_facilities']) ?></div>
            <div><strong>Standard Nightly Rate:</strong> <?= e(money($room['base_rate'])) ?> / night</div>
            <?php if ($room['weekend_rate'] !== null && (float)$room['weekend_rate'] > 0): ?>
              <div><strong>Weekend Rate (Fri–Sat):</strong> <?= e(money($room['weekend_rate'])) ?> / night</div>
            <?php endif; ?>
            <div><strong>Active Units:</strong> <?= $unitCount ?> physical suite(s)</div>
            <div><strong>Check-in / Out:</strong> <?= e(Settings::get('checkin_time', '1:00 PM')) ?> / <?= e(Settings::get('checkout_time', '12:00 PM')) ?></div>
          </div>
        </div>

        <?php if ($feats): ?>
          <h3 style="font-size:1.25rem;margin-bottom:1rem;">Suite Inclusions &amp; Features</h3>
          <ul class="feature-list" style="margin-bottom:2rem;">
            <?php foreach ($feats as $ft): ?><li><?= e($ft) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>

    <aside class="sticky-book-card">
      <form class="panel" method="post" action="/reservations" data-live-quote>
        <?= csrf_field() ?>
        <input type="hidden" name="room_category_id" value="<?= (int)$room['id'] ?>">
        <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">

        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:1.2rem;border-bottom:1px solid var(--line);padding-bottom:.9rem;">
          <h3 style="font-size:1.3rem;">Reserve This Suite</h3>
          <span style="font-family:var(--font-serif);font-size:1.35rem;color:var(--burgundy);"><?= e(money($room['base_rate'])) ?> <small style="font-family:var(--font-sans);font-size:.75rem;color:var(--muted);">/ night</small></span>
        </div>

        <div class="form-grid">
          <div class="field"><label for="rdIn">Check-in</label><input id="rdIn" name="check_in_date" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($defIn) ?>" required></div>
          <div class="field"><label for="rdOut">Check-out</label><input id="rdOut" name="check_out_date" type="date" data-role="checkout" min="<?= e($defIn) ?>" value="<?= e($defOut) ?>" required></div>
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
        <div class="field"><label for="rdPromo">Promo / Corporate Code (Optional)</label><input id="rdPromo" name="promo_code" type="text" placeholder="Enter code if applicable"></div>
        <div class="field"><label for="rdReq">Special Requests</label><textarea id="rdReq" name="special_requests" rows="2" placeholder="Late arrival, preferences..."></textarea></div>

        <button class="btn btn-primary" type="submit" style="width:100%;">Submit Reservation &amp; Open WhatsApp</button>
        <p style="font-size:.78rem;color:var(--muted);margin-top:.75rem;text-align:center;">Creates your official Booking Reference immediately and prepares your WhatsApp confirmation message.</p>
      </form>
    </aside>
  </div>

  <?php if (!empty($otherRooms)): ?>
    <div class="wrap" style="margin-top:4.5rem;">
      <div class="section-head" style="margin-bottom:2rem;">
        <span class="eyebrow eyebrow-dark">Compare Suites</span>
        <h2 style="font-size:1.9rem;">Other Signature Suites</h2>
      </div>
      <div class="gallery-grid">
        <?php foreach ($otherRooms as $or): ?>
          <article class="room-card">
            <a href="/rooms/<?= e($or['slug']) ?>" class="room-photo">
              <?= MediaManager::pictureTag((int)$or['primary_media_id'], $or['name']) ?>
              <span class="room-price-tag"><?= e(money($or['base_rate'])) ?> <small>/ night</small></span>
            </a>
            <div class="room-body">
              <h3 style="font-size:1.15rem;"><a href="/rooms/<?= e($or['slug']) ?>" style="text-decoration:none;"><?= e($or['name']) ?></a></h3>
              <p class="desc" style="margin-bottom:1rem;"><?= e($or['short_description']) ?></p>
              <a class="btn btn-outline btn-sm" href="/rooms/<?= e($or['slug']) ?>">Explore Suite</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>
