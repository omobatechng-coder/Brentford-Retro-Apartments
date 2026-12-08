<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(2, 'Suites at Brentford Retro Apartments', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Our Signature Suites</h1>
    <ul class="breadcrumb-trail">
      <li><a href="/">Home</a></li><li>/</li><li>Suites</li>
    </ul>
    <p class="breadcrumb-lead">Four distinct accommodation categories uniting vintage elegance, warm tones, and executive modern comfort in Ungwan Rimi, Kaduna.</p>
  </div>
</section>

<section class="spad" style="padding-top:44px;">
  <div class="container">
    <!-- Frosted Glass Live Availability Filter -->
    <form class="panel" action="/rooms" method="get" style="margin-bottom:36px;padding:22px 24px;">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;align-items:end;">
        <div class="field" style="margin:0;">
          <label for="rmIn">Check In</label>
          <input id="rmIn" name="check_in" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($checkIn ?: date('Y-m-d', strtotime('+1 day'))) ?>" required>
        </div>
        <div class="field" style="margin:0;">
          <label for="rmOut">Check Out</label>
          <input id="rmOut" name="check_out" type="date" data-role="checkout" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($checkOut ?: date('Y-m-d', strtotime('+2 days'))) ?>" required>
        </div>
        <div class="field" style="margin:0;">
          <label for="rmAdults">Adults</label>
          <select id="rmAdults" name="adults">
            <?php for ($i = 1; $i <= 4; $i++): ?>
              <option value="<?= $i ?>" <?= $adults === $i ? 'selected' : '' ?>><?= $i ?> Adult<?= $i > 1 ? 's' : '' ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="field" style="margin:0;">
          <label for="rmChildren">Children</label>
          <select id="rmChildren" name="children">
            <?php for ($i = 0; $i <= 3; $i++): ?>
              <option value="<?= $i ?>" <?= $children === $i ? 'selected' : '' ?>><?= $i ?> Child<?= $i !== 1 ? 'ren' : '' ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <button class="btn btn-primary" type="submit">Check Availability</button>
      </div>
    </form>

    <?php if ($searchResult && !$searchResult['ok']): ?>
      <div class="alert alert-error"><?= e($searchResult['error']) ?></div>
    <?php elseif ($searchResult && $searchResult['ok']): ?>
      <div class="alert alert-info">
        Showing live suite availability for <strong><?= e(format_date_human($checkIn)) ?></strong> to <strong><?= e(format_date_human($checkOut)) ?></strong> (<?= $adults + $children ?> guest(s)).
      </div>
    <?php endif; ?>

    <!-- Sona Boxed Glass Room Cards with 4-Row Spec Tables -->
    <div class="rooms-boxed-grid">
      <?php
      $list = ($searchResult && $searchResult['ok']) ? $searchResult['rooms'] : array_map(fn($r) => ['category' => $r, 'available_count' => $r['unit_count'], 'pricing' => null, 'fits_guests' => true], $rooms);
      foreach ($list as $item):
        $r = $item['category'];
        $avail = (int)$item['available_count'];
        $feats = json_decode((string)$r['amenities_json'], true) ?: [];
        $pricing = $item['pricing'];
      ?>
        <article class="room-boxed-card">
          <a href="/rooms/<?= e($r['slug']) ?>" class="room-boxed-photo">
            <?= MediaManager::pictureTag((int)$r['primary_media_id'], $r['name']) ?>
            <span class="room-avail-badge" style="color:<?= $avail > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
              <?= $avail > 0 ? "{$avail} Available" : 'Unavailable for Dates' ?>
            </span>
          </a>
          <div class="room-boxed-body">
            <h3><a href="/rooms/<?= e($r['slug']) ?>" style="text-decoration:none;"><?= e($r['name']) ?></a></h3>
            <div class="room-boxed-price"><?= e(money($r['base_rate'])) ?> <span>/ per night</span></div>
            <p style="font-size:15px;margin-bottom:10px;"><?= e($r['short_description']) ?></p>

            <table class="sona-spec-table">
              <tbody>
                <tr><td class="r-o">Size:</td><td><?= (int)$r['room_size_sqm'] ?> sqm</td></tr>
                <tr><td class="r-o">Capacity:</td><td>Max <?= (int)$r['max_occupancy'] ?> guests</td></tr>
                <tr><td class="r-o">Bed:</td><td><?= e($r['bed_configuration']) ?></td></tr>
                <tr><td class="r-o">Inclusions:</td><td><?= e(implode(', ', $feats)) ?></td></tr>
              </tbody>
            </table>

            <?php if ($pricing && $pricing['ok']): ?>
              <div class="rate-summary" style="margin:0 0 18px;">
                <div class="rate-row"><span><?= (int)$pricing['nights'] ?> night(s) stay total</span><strong><?= e(money($pricing['total_amount'])) ?></strong></div>
                <div class="rate-row" style="border:none;font-size:13px;color:var(--muted);"><span>Deposit required (<?= (float)$pricing['deposit_percent'] ?>%)</span><span><?= e(money($pricing['deposit_required'])) ?></span></div>
              </div>
            <?php endif; ?>

            <div style="margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">
              <a class="primary-btn" href="/rooms/<?= e($r['slug']) ?>">More Details</a>
              <?php if ($avail > 0 && $item['fits_guests']): ?>
                <a class="btn btn-primary btn-sm" href="/reservations?suite=<?= (int)$r['id'] ?>&check_in=<?= e($checkIn) ?>&check_out=<?= e($checkOut) ?>&adults=<?= $adults ?>&children=<?= $children ?>">Book This Suite</a>
              <?php else: ?>
                <a class="btn btn-gold-outline btn-sm" href="/reservations?suite=<?= (int)$r['id'] ?>">Check Other Dates</a>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
