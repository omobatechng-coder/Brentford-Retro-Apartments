<?php
$hotelName  = Settings::get('hotel_name', 'Brentford Retro Apartments');
$bankName   = Settings::get('bank_name');
$bankAcc    = Settings::get('bank_account_number');
$bankHolder = Settings::get('bank_account_name', $hotelName);
?>
<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(1, 'Reservation Confirmation', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Reservation Received</h1>
    <ul class="breadcrumb-trail">
      <li><a href="/">Home</a></li><li>/</li>
      <li><a href="/reservations">Reservations</a></li><li>/</li>
      <li><?= e($booking['booking_ref']) ?></li>
    </ul>
    <p class="breadcrumb-lead">Your booking record is saved under official reference <strong><?= e($booking['booking_ref']) ?></strong>.</p>
  </div>
</section>

<section class="spad">
  <div class="container-narrow">
    <div class="panel">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;padding-bottom:18px;margin-bottom:20px;border-bottom:1px solid var(--line);">
        <div>
          <span style="font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;">Official Booking Reference</span>
          <h2 style="font-size:32px;color:var(--burgundy);"><?= e($booking['booking_ref']) ?></h2>
        </div>
        <div style="text-align:right;">
          <div style="font-size:12px;text-transform:uppercase;letter-spacing:1.5px;color:var(--muted);">Booking Status</div>
          <strong style="font-size:16px;color:var(--ink);"><?= e(human_status($booking['status'])) ?></strong>
          <div style="font-size:13.5px;color:var(--muted);">Payment: <?= e(human_status($booking['payment_status'])) ?></div>
        </div>
      </div>

      <table class="sona-spec-table" style="margin-bottom:20px;">
        <tbody>
          <tr><td class="r-o">Guest Name:</td><td><?= e($booking['guest_name']) ?></td></tr>
          <tr><td class="r-o">Phone / WhatsApp:</td><td><?= e($booking['guest_phone']) ?></td></tr>
          <tr><td class="r-o">Suite Category:</td><td><?= e($booking['category_name']) ?></td></tr>
          <tr><td class="r-o">Check In:</td><td><?= e(format_date_human($booking['check_in_date'])) ?> (<?= e(Settings::get('checkin_time', '1:00 PM')) ?>)</td></tr>
          <tr><td class="r-o">Check Out:</td><td><?= e(format_date_human($booking['check_out_date'])) ?> (<?= e(Settings::get('checkout_time', '12:00 PM')) ?>)</td></tr>
          <tr><td class="r-o">Stay Duration:</td><td><?= (int)$booking['nights'] ?> night(s) | <?= (int)$booking['adults'] + (int)$booking['children'] ?> guest(s)</td></tr>
        </tbody>
      </table>

      <div class="rate-summary">
        <div class="rate-row"><span>Room Rate (<?= (int)$booking['nights'] ?> night(s) x <?= e(money($booking['nightly_rate'])) ?>)</span><span><?= e(money($booking['subtotal'])) ?></span></div>
        <?php if ((float)$booking['extra_charges'] > 0): ?>
          <div class="rate-row"><span>Additional Services</span><span><?= e(money($booking['extra_charges'])) ?></span></div>
        <?php endif; ?>
        <div class="rate-row total"><span>Total Stay Amount</span><span><?= e(money($booking['total_amount'])) ?></span></div>
      </div>

      <div style="background:rgba(233, 246, 239, 0.90);border:1px solid #B7E2CA;border-radius:12px;padding:22px;margin-top:22px;">
        <h3 style="color:#156635;font-size:21px;margin-bottom:8px;">Send Your Booking Request on WhatsApp</h3>
        <?php if (!empty($autoOpenWhatsApp)): ?>
          <p id="waRedirectNotice" style="font-size:14.5px;color:#156635;font-weight:600;margin-bottom:12px;">
            Opening WhatsApp (<?= e(Settings::get('whatsapp_display', '0812 101 6655')) ?>) with your pre-filled booking request in a moment...
            <button type="button" id="cancelWaRedirect" style="background:none;border:none;color:var(--burgundy);text-decoration:underline;cursor:pointer;font-weight:600;margin-left:8px;">Stay on this page</button>
          </p>
        <?php endif; ?>
        <p style="font-size:15px;color:#2E593F;margin-bottom:16px;">Click below if WhatsApp does not open automatically. Your complete reservation request is pre-filled for our reservations desk (<?= e(Settings::get('whatsapp_display', '0812 101 6655')) ?>).</p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
          <a id="openWhatsAppBooking" class="btn btn-whatsapp" href="<?= e($waUrl) ?>" target="_blank" rel="noopener">Open WhatsApp with Booking Request</a>
          <button type="button" class="btn btn-gold-outline btn-sm" onclick="window.print()">Print Confirmation Summary</button>
        </div>
        <details open>
          <summary style="cursor:pointer;font-size:13.5px;color:#156635;font-weight:700;">Pre-Filled WhatsApp Booking Message</summary>
          <pre style="white-space:pre-wrap;font-family:var(--font-sans);font-size:13.5px;background:#fff;border:1px solid #D3EBD9;padding:14px;border-radius:8px;margin-top:10px;color:var(--ink);"><?= e($waPreview) ?></pre>
        </details>
      </div>

      <?php if ($bankName !== '' && $bankAcc !== ''): ?>
        <div class="panel" style="margin-top:18px;padding:18px;">
          <h4 style="font-size:16px;margin-bottom:6px;">Official Bank Transfer Details</h4>
          <p style="font-size:14.5px;margin:0;">Bank: <strong><?= e($bankName) ?></strong> | Account Name: <strong><?= e($bankHolder) ?></strong> | Account Number: <strong><?= e($bankAcc) ?></strong><br>
          Quote <strong><?= e($booking['booking_ref']) ?></strong> as narration and share proof via WhatsApp (<?= e(Settings::get('whatsapp_display', '0812 101 6655')) ?>).</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if (!empty($autoOpenWhatsApp)): ?>
<script>
(function () {
  var waUrl = <?= json_encode($waUrl, JSON_UNESCAPED_SLASHES) ?>;
  var notice = document.getElementById('waRedirectNotice');
  var cancelBtn = document.getElementById('cancelWaRedirect');
  var timer = setTimeout(function () {
    window.location.href = waUrl;
  }, 1200);
  if (cancelBtn) {
    cancelBtn.addEventListener('click', function () {
      clearTimeout(timer);
      if (notice) notice.textContent = 'Automatic redirect paused. Click the green button below whenever you are ready to send via WhatsApp.';
    });
  }
})();
</script>
<?php endif; ?>
