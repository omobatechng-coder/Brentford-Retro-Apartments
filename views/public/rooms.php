<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag(2, 'Suites at Brentford Retro Apartments', '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li>Suites</li></ul>
    <h1>Our Signature Suites</h1>
    <p class="lead">Four distinct accommodation categories uniting vintage elegance, warm tones, and executive modern comfort in Ungwan Rimi, Kaduna.</p>
  </div>
</section>

<div class="booking-bar-outer" style="margin-top:-1.8rem;">
  <form class="booking-bar" action="/rooms" method="get">
    <div class="bb-field">
      <label for="rmIn">Check-in</label>
      <input id="rmIn" name="check_in" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($checkIn ?: date('Y-m-d', strtotime('+1 day'))) ?>" required>
    </div>
    <div class="bb-field">
      <label for="rmOut">Check-out</label>
      <input id="rmOut" name="check_out" type="date" data-role="checkout" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($checkOut ?: date('Y-m-d', strtotime('+2 days'))) ?>" required>
    </div>
    <div class="bb-field">
      <label for="rmAdults">Adults</label>
      <select id="rmAdults" name="adults">
        <?php for ($i = 1; $i <= 4; $i++): ?>
          <option value="<?= $i ?>" <?= $adults === $i ? 'selected' : '' ?>><?= $i ?> Adult<?= $i > 1 ? 's' : '' ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="bb-field">
      <label for="rmChildren">Children</label>
      <select id="rmChildren" name="children">
        <?php for ($i = 0; $i <= 3; $i++): ?>
          <option value="<?= $i ?>" <?= $children === $i ? 'selected' : '' ?>><?= $i ?> Child<?= $i !== 1 ? 'ren' : '' ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <button class="btn btn-primary" type="submit">Filter Availability</button>
  </form>
</div>

<section class="section">
  <div class="wrap">
    <?php if ($searchResult && !$searchResult['ok']): ?>
      <div class="alert alert-error"><?= e($searchResult['error']) ?></div>
    <?php elseif ($searchResult && $searchResult['ok']): ?>
      <div class="alert alert-info">
        Showing live suite availability for <strong><?= e(format_date_human($checkIn)) ?></strong> to <strong><?= e(format_date_human($checkOut)) ?></strong> (<?= $adults + $children ?> guest(s)).
      </div>
    <?php endif; ?>

    <div class="room-grid">
      <?php
      $list = ($searchResult && $searchResult['ok']) ? $searchResult['rooms'] : array_map(fn($r) => ['category' => $r, 'available_count' => $r['unit_count'], 'pricing' => null, 'fits_guests' => true], $rooms);
      foreach ($list as $item):
        $r = $item['category'];
        $avail = (int)$item['available_count'];
        $feats = json_decode((string)$r['amenities_json'], true) ?: [];
        $pricing = $item['pricing'];
      ?>
        <article class="room-card">
          <a href="/rooms/<?= e($r['slug']) ?>" class="room-photo">
            <?= MediaManager::pictureTag((int)$r['primary_media_id'], $r['name']) ?>
            <span class="room-price-tag"><?= e(money($r['base_rate'])) ?> <small>/ night</small></span>
            <span class="room-avail-pill" style="<?= $avail > 0 ? 'color:#1E6B45;' : 'color:#9B1C22;' ?>">
              <?= $avail > 0 ? "{$avail} Available" : 'Unavailable for Dates' ?>
            </span>
          </a>
          <div class="room-body">
            <h3><a href="/rooms/<?= e($r['slug']) ?>" style="text-decoration:none;"><?= e($r['name']) ?></a></h3>
            <p class="desc"><?= e($r['short_description']) ?></p>
            <div class="room-specs">
              <span><?= e($r['bed_configuration']) ?></span>
              <span>Max <?= (int)$r['max_occupancy'] ?> Guests</span>
              <span><?= (int)$r['room_size_sqm'] ?> m&sup2;</span>
              <span><?= e($r['bathroom_facilities']) ?></span>
            </div>
            <?php if ($feats): ?>
              <ul class="feature-list">
                <?php foreach ($feats as $ft): ?><li><?= e($ft) ?></li><?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <?php if ($pricing && $pricing['ok']): ?>
              <div class="rate-summary" style="margin:.4rem 0 1.2rem;">
                <div class="rate-row"><span><?= (int)$pricing['nights'] ?> night(s) stay total</span><strong><?= e(money($pricing['total_amount'])) ?></strong></div>
                <div class="rate-row" style="border:none;font-size:.82rem;color:var(--muted);"><span>Deposit required (<?= (float)$pricing['deposit_percent'] ?>%)</span><span><?= e(money($pricing['deposit_required'])) ?></span></div>
              </div>
            <?php endif; ?>
            <div class="room-actions">
              <?php if ($avail > 0 && $item['fits_guests']): ?>
                <a class="btn btn-primary btn-sm" href="/reservations?suite=<?= (int)$r['id'] ?>&check_in=<?= e($checkIn) ?>&check_out=<?= e($checkOut) ?>&adults=<?= $adults ?>&children=<?= $children ?>">Book This Suite</a>
              <?php else: ?>
                <a class="btn btn-outline btn-sm" href="/reservations?suite=<?= (int)$r['id'] ?>">Check Other Dates</a>
              <?php endif; ?>
              <a class="btn btn-outline btn-sm" href="/rooms/<?= e($r['slug']) ?>">Full Details &amp; Gallery</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
