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
<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag(1, 'Reservations at Brentford Retro Apartments', '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li>Reservations</li></ul>
    <h1>Reserve Your Stay</h1>
    <p class="lead">Check live suite availability, review exact stay pricing, generate your official Booking Reference, and complete confirmation directly via WhatsApp.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <?php if (!($search['ok'] ?? true)): ?>
      <div class="alert alert-error"><?= e($search['error']) ?></div>
    <?php endif; ?>

    <!-- Step 1: Date & Guest Availability Search -->
    <form class="panel" method="get" action="/reservations" style="margin-bottom:2.4rem;">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.2rem;">
        <div>
          <span class="eyebrow eyebrow-dark" style="margin-bottom:.25rem;">Step 1</span>
          <h2 style="font-size:1.5rem;">Check Live Availability</h2>
        </div>
        <span style="font-size:.84rem;color:var(--muted);">Check-in from <?= e(Settings::get('checkin_time', '1:00 PM')) ?> · Check-out by <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;align-items:end;">
        <div class="field" style="margin:0;"><label for="sIn">Check-in Date</label><input id="sIn" name="check_in" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($checkIn) ?>" required></div>
        <div class="field" style="margin:0;"><label for="sOut">Check-out Date</label><input id="sOut" name="check_out" type="date" data-role="checkout" min="<?= e($checkIn) ?>" value="<?= e($checkOut) ?>" required></div>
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

    <!-- Step 2 & 3: Available Suites + Complete Booking Form -->
    <div class="detail-layout">
      <div>
        <span class="eyebrow eyebrow-dark">Step 2</span>
        <h2 style="font-size:1.65rem;margin-bottom:1.25rem;">Available Suites for Your Dates</h2>
        <div style="display:flex;flex-direction:column;gap:1.25rem;">
          <?php foreach ($availRooms as $item):
            $cat = $item['category'];
            $avail = (int)$item['available_count'];
            $pricing = $item['pricing'];
            $isSel = (int)$cat['id'] === $firstValidId;
          ?>
            <div class="panel" data-suite-card="<?= (int)$cat['id'] ?>" style="padding:1.35rem;display:grid;grid-template-columns:200px 1fr;gap:1.35rem;align-items:center;border-color:<?= $isSel ? 'var(--gold)' : 'var(--line)' ?>;">
              <div style="border-radius:8px;overflow:hidden;aspect-ratio:4/3;">
                <?= MediaManager::pictureTag((int)$cat['primary_media_id'], $cat['name']) ?>
              </div>
              <div>
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;flex-wrap:wrap;">
                  <h3 style="font-size:1.25rem;"><?= e($cat['name']) ?></h3>
                  <span style="font-family:var(--font-serif);font-size:1.15rem;color:var(--burgundy);"><?= e(money($cat['base_rate'])) ?> <small style="font-family:var(--font-sans);font-size:.74rem;color:var(--muted);">/ night</small></span>
                </div>
                <p style="font-size:.88rem;color:var(--muted);margin:.4rem 0 .7rem;"><?= e($cat['short_description']) ?></p>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;">
                  <span style="font-size:.82rem;font-weight:600;color:<?= $avail > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                    <?= $avail > 0 ? "✓ {$avail} physical unit(s) available" : '✕ Sold out for these dates' ?>
                    <?php if (!$item['fits_guests']): ?> · Max <?= (int)$cat['max_occupancy'] ?> guests<?php endif; ?>
                  </span>
                  <?php if ($avail > 0 && $item['fits_guests']): ?>
                    <button type="button" data-select-suite="<?= (int)$cat['id'] ?>" class="btn <?= $isSel ? 'btn-primary' : 'btn-outline' ?> btn-sm"
                      onclick="const cid='<?= (int)$cat['id'] ?>'; const sel=document.getElementById('bkSuite'); sel.value=cid; sel.dispatchEvent(new Event('change')); document.querySelectorAll('[data-suite-card]').forEach(c=>c.style.borderColor=c.dataset.suiteCard===cid?'var(--gold)':'var(--line)'); document.querySelectorAll('[data-select-suite]').forEach(b=>{const on=b.dataset.selectSuite===cid; b.classList.toggle('btn-primary',on); b.classList.toggle('btn-outline',!on); b.textContent=on?'Selected':'Select Suite';}); document.getElementById('bookingFormPanel').scrollIntoView({behavior:'smooth'});">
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
        <form class="panel" method="post" action="/reservations" data-live-quote>
          <?= csrf_field() ?>
          <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">
          <span class="eyebrow eyebrow-dark">Step 3</span>
          <h2 style="font-size:1.55rem;margin-bottom:1.1rem;">Complete Reservation</h2>

          <div class="field">
            <label for="bkSuite">Preferred Suite</label>
            <select id="bkSuite" name="room_category_id" required
              onchange="const cid=this.value; document.querySelectorAll('[data-suite-card]').forEach(c=>c.style.borderColor=c.dataset.suiteCard===cid?'var(--gold)':'var(--line)'); document.querySelectorAll('[data-select-suite]').forEach(b=>{const on=b.dataset.selectSuite===cid; b.classList.toggle('btn-primary',on); b.classList.toggle('btn-outline',!on); b.textContent=on?'Selected':'Select Suite';});">
              <?php foreach ($availRooms as $item): $cat = $item['category']; ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (int)$cat['id'] === $firstValidId ? 'selected' : '' ?>>
                  <?= e($cat['name']) ?> — <?= e(money($cat['base_rate'])) ?>/night (<?= (int)$item['available_count'] ?> avail)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-grid">
            <div class="field"><label for="bkIn">Check-in</label><input id="bkIn" name="check_in_date" type="date" data-role="checkin" min="<?= date('Y-m-d') ?>" value="<?= e($checkIn) ?>" required></div>
            <div class="field"><label for="bkOut">Check-out</label><input id="bkOut" name="check_out_date" type="date" data-role="checkout" min="<?= e($checkIn) ?>" value="<?= e($checkOut) ?>" required></div>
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

          <div style="font-size:.8rem;color:var(--muted);margin-bottom:1.1rem;">
            By submitting, you agree to our <a href="/terms" style="color:var(--burgundy);">Booking Terms</a> and <a href="/privacy-policy" style="color:var(--burgundy);">Privacy Policy (NDPA 2023)</a>.
          </div>

          <button class="btn btn-primary" type="submit" style="width:100%;">Submit Reservation</button>
        </form>
      </aside>
    </div>
  </div>
</section>
