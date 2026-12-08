<?php
$availRooms = ($search['ok'] ?? false) ? $search['rooms'] : [];
$firstValidId = $selectedCatId;
if (!$firstValidId) {
    foreach ($availRooms as $ar) {
        if ($ar['available_count'] > 0 && $ar['fits_guests']) {
            $firstValidId = (int)$ar['category']['id'];
            break;
        }
    }
    if (!$firstValidId && !empty($availRooms)) {
        $firstValidId = (int)$availRooms[0]['category']['id'];
    }
}
?>
<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(1, 'Reservations at Brentford Retro Apartments', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Reserve Your Stay</h1>
    <ul class="breadcrumb-trail">
      <li><a href="/">Home</a></li><li>/</li><li>Reservations</li>
    </ul>
    <p class="breadcrumb-lead">Check live suite availability, review stay pricing, generate your official Booking Reference, and complete confirmation via WhatsApp.</p>
  </div>
</section>

<section class="spad" style="padding-top:48px;">
  <div class="container">
    <?php if (!($search['ok'] ?? true)): ?>
      <div class="alert alert-error"><?= e($search['error']) ?></div>
    <?php endif; ?>

    <!-- Step 1: Live Availability Search -->
    <form class="panel" method="get" action="/reservations" style="margin-bottom:36px;">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
        <div>
          <span style="font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;">Step 1</span>
          <h2 style="font-size:24px;">Check Live Availability</h2>
        </div>
        <span style="font-size:13.5px;color:var(--muted);">Check-in from <?= e(Settings::get('checkin_time', '1:00 PM')) ?> | Check-out by <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;align-items:end;">
        <div class="field" style="margin:0;"><label for="sIn">Check In</label><input id="sIn" name="check_in" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($checkIn) ?>" required></div>
        <div class="field" style="margin:0;"><label for="sOut">Check Out</label><input id="sOut" name="check_out" type="date" data-role="checkout" min="<?= e($checkIn) ?>" value="<?= e($checkOut) ?>" required></div>
        <div class="field" style="margin:0;"><label for="sAdults">Adults</label>
          <select id="sAdults" name="adults">
            <?php for ($i = 1; $i <= 4; $i++): ?><option value="<?= $i ?>" <?= $adults === $i ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
          </select>
        </div>
        <div class="field" style="margin:0;"><label for="sChildren">Children</label>
          <select id="sChildren" name="children">
            <?php for ($i = 0; $i <= 3; $i++): ?><option value="<?= $i ?>" <?= $children === $i ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
          </select>
        </div>
        <div class="field" style="margin:0;"><label for="sPromo">Promo Code</label><input id="sPromo" name="promo" type="text" value="<?= e($promo) ?>" placeholder="Optional"></div>
        <button class="btn btn-dark" type="submit">Update Search</button>
      </div>
    </form>

    <!-- Step 2 & 3 -->
    <div class="detail-layout">
      <div>
        <span style="font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:4px;">Step 2</span>
        <h2 style="font-size:26px;margin-bottom:20px;">Available Suites for Your Dates</h2>
        <div style="display:flex;flex-direction:column;gap:18px;">
          <?php foreach ($availRooms as $item):
            $cat = $item['category'];
            $avail = (int)$item['available_count'];
            $isSel = (int)$cat['id'] === $firstValidId;
          ?>
            <div class="panel" data-suite-card="<?= (int)$cat['id'] ?>" style="padding:20px;display:grid;grid-template-columns:190px 1fr;gap:20px;align-items:center;border-color:<?= $isSel ? 'var(--gold)' : 'var(--glass-border)' ?>;">
              <div style="border-radius:10px;overflow:hidden;aspect-ratio:4/3;">
                <?= MediaManager::pictureTag((int)$cat['primary_media_id'], $cat['name']) ?>
              </div>
              <div>
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap;">
                  <h3 style="font-size:21px;"><?= e($cat['name']) ?></h3>
                  <span style="font-family:var(--font-serif);font-size:20px;color:var(--burgundy);font-weight:600;"><?= e(money($cat['base_rate'])) ?> <small style="font-family:var(--font-sans);font-size:12.5px;color:var(--muted);font-weight:400;">/ night</small></span>
                </div>
                <p style="font-size:14.5px;color:var(--muted);margin:6px 0 12px;"><?= e($cat['short_description']) ?></p>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                  <span style="font-size:13.5px;font-weight:600;color:<?= $avail > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                    <?= $avail > 0 ? "{$avail} physical unit(s) available" : 'Sold out for these dates' ?>
                    <?php if (!$item['fits_guests']): ?> | Max <?= (int)$cat['max_occupancy'] ?> guests<?php endif; ?>
                  </span>
                  <?php if ($avail > 0 && $item['fits_guests']): ?>
                    <button type="button" data-select-suite="<?= (int)$cat['id'] ?>" class="btn <?= $isSel ? 'btn-primary' : 'btn-gold-outline' ?> btn-sm"
                      onclick="const cid='<?= (int)$cat['id'] ?>'; const sel=document.getElementById('bkSuite'); sel.value=cid; sel.dispatchEvent(new Event('change')); document.getElementById('bookingFormPanel').scrollIntoView({behavior:'smooth'});">
                      <?= $isSel ? 'Selected' : 'Select Suite' ?>
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <aside id="bookingFormPanel">
        <form class="glass-booking-card" method="post" action="/reservations" data-live-quote>
          <?= csrf_field() ?>
          <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">
          <span style="font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:4px;">Step 3</span>
          <h2 style="font-size:26px;margin-bottom:18px;">Complete Reservation</h2>

          <div class="field">
            <label for="bkSuite">Preferred Suite</label>
            <select id="bkSuite" name="room_category_id" required
              onchange="const cid=this.value; document.querySelectorAll('[data-suite-card]').forEach(c=>c.style.borderColor=c.dataset.suiteCard===cid?'var(--gold)':'var(--glass-border)'); document.querySelectorAll('[data-select-suite]').forEach(b=>{const on=b.dataset.selectSuite===cid; b.classList.toggle('btn-primary',on); b.classList.toggle('btn-gold-outline',!on); b.textContent=on?'Selected':'Select Suite';});">
              <?php foreach ($availRooms as $item): $cat = $item['category']; ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (int)$cat['id'] === $firstValidId ? 'selected' : '' ?>>
                  <?= e($cat['name']) ?>: <?= e(money($cat['base_rate'])) ?>/night (<?= (int)$item['available_count'] ?> avail)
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
                <?php for ($i = 1; $i <= 4; $i++): ?><option value="<?= $i ?>" <?= $adults === $i ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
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
            <div class="field"><label for="bkEmail">Email Address</label><input id="bkEmail" name="email" type="email" placeholder="Optional"></div>
          </div>
          <div class="field"><label for="bkPromo">Promo / Corporate Code</label><input id="bkPromo" name="promo_code" type="text" value="<?= e($promo) ?>" placeholder="Optional"></div>
          <div class="field"><label for="bkReq">Special Requests</label><textarea id="bkReq" name="special_requests" rows="3" placeholder="Anniversary setup, late check-in..."></textarea></div>

          <div style="font-size:13px;color:var(--muted);margin-bottom:16px;">
            By submitting, you agree to our <a href="/terms" style="color:var(--burgundy);">Booking Terms</a> and <a href="/privacy-policy" style="color:var(--burgundy);">Privacy Policy (NDPA 2023)</a>.
          </div>

          <button class="gb-submit" type="submit">Submit Reservation</button>
        </form>
      </aside>
    </div>
  </div>
</section>
