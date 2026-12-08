<?php
$hotelName = Settings::get('hotel_name', 'Brentford Retro Apartments');
$bankName  = Settings::get('bank_name');
$bankAcc   = Settings::get('bank_account_number');
$bankHolder = Settings::get('bank_account_name', $hotelName);
$paystackReady = Settings::get('paystack_enabled', '0') === '1' && Settings::get('paystack_public_key') !== '';
?>
<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag(1, 'Reservation Confirmation', '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li><a href="/reservations">Reservations</a></li><li>/</li><li><?= e($booking['booking_ref']) ?></li></ul>
    <h1>Reservation Received</h1>
    <p class="lead">Your booking record is saved in our system under reference <strong><?= e($booking['booking_ref']) ?></strong>.</p>
  </div>
</section>

<section class="section">
  <div class="wrap-narrow">
    <div class="panel" style="margin-bottom:1.8rem;">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;padding-bottom:1.25rem;margin-bottom:1.25rem;border-bottom:1px solid var(--line);">
        <div>
          <span class="eyebrow eyebrow-dark" style="margin-bottom:.25rem;">Official Booking Reference</span>
          <h2 style="font-size:2rem;color:var(--burgundy);"><?= e($booking['booking_ref']) ?></h2>
        </div>
        <div style="text-align:right;">
          <div style="font-size:.78rem;text-transform:uppercase;letter-spacing:.12em;color:var(--muted);">Booking Status</div>
          <strong style="font-size:1rem;color:var(--walnut);"><?= e(human_status($booking['status'])) ?></strong>
          <div style="font-size:.82rem;color:var(--muted);">Payment: <?= e(human_status($booking['payment_status'])) ?></div>
        </div>
      </div>

      <div class="form-grid" style="font-size:.94rem;margin-bottom:1.4rem;">
        <div><strong>Guest Name:</strong> <?= e($booking['guest_name']) ?></div>
        <div><strong>Telephone / WhatsApp:</strong> <?= e($booking['guest_phone']) ?></div>
        <div><strong>Suite Category:</strong> <?= e($booking['category_name']) ?></div>
        <div><strong>Allocated Room:</strong> <?= !empty($booking['room_number']) ? 'Room ' . e($booking['room_number']) : 'Assigned at check-in' ?></div>
        <div><strong>Check-in:</strong> <?= e(format_date_human($booking['check_in_date'])) ?> (<?= e(Settings::get('checkin_time', '1:00 PM')) ?>)</div>
        <div><strong>Check-out:</strong> <?= e(format_date_human($booking['check_out_date'])) ?> (<?= e(Settings::get('checkout_time', '12:00 PM')) ?>)</div>
        <div><strong>Duration:</strong> <?= (int)$booking['nights'] ?> night(s)</div>
        <div><strong>Guests:</strong> <?= (int)$booking['adults'] + (int)$booking['children'] ?> guest(s)</div>
      </div>

      <div class="rate-summary">
        <div class="rate-row"><span>Room Rate (<?= (int)$booking['nights'] ?> night(s) × <?= e(money($booking['nightly_rate'])) ?>)</span><span><?= e(money($booking['subtotal'])) ?></span></div>
        <?php if ((float)$booking['discount_amount'] > 0): ?>
          <div class="rate-row" style="color:var(--success);"><span>Discount</span><span>−<?= e(money($booking['discount_amount'])) ?></span></div>
        <?php endif; ?>
        <?php if ((float)$booking['extra_charges'] > 0): ?>
          <div class="rate-row"><span>Additional Services</span><span><?= e(money($booking['extra_charges'])) ?></span></div>
        <?php endif; ?>
        <div class="rate-row total"><span>Total Stay Amount</span><span><?= e(money($booking['total_amount'])) ?></span></div>
        <div class="rate-row" style="border:none;font-size:.86rem;"><span>Verified Paid: <?= e(money($booking['amount_paid'])) ?></span><span>Outstanding Balance: <strong><?= e(money($booking['balance_due'])) ?></strong></span></div>
      </div>

      <?php if (!empty($booking['hold_expires_at']) && $booking['status'] === 'pending'): ?>
        <div class="alert alert-warning" style="margin-top:1rem;">
          <strong>Temporary Hold Active:</strong> Your suite is provisionally held until <strong><?= e(date('d M Y, g:i A', strtotime($booking['hold_expires_at']))) ?></strong> pending WhatsApp confirmation and payment verification by management.
        </div>
      <?php endif; ?>

      <!-- Integrated WhatsApp Confirmation Handoff -->
      <div style="background:#EFF8F2;border:1px solid #BCE0C8;border-radius:10px;padding:1.5rem;margin-top:1.5rem;">
        <h3 style="color:#156635;font-size:1.25rem;margin-bottom:.5rem;">Complete Your Booking via WhatsApp</h3>
        <p style="font-size:.92rem;color:#2E593F;margin-bottom:1rem;">Click below to send your complete booking details to our reservations desk (<?= e(Settings::get('whatsapp_display', '0812 101 6655')) ?>). Our team will confirm availability, provide bank transfer instructions, and issue your official confirmation.</p>
        <div style="display:flex;gap:.85rem;flex-wrap:wrap;margin-bottom:1.1rem;">
          <a id="openWhatsAppBooking" class="btn btn-whatsapp" href="<?= e($waUrl) ?>" target="_blank" rel="noopener">Send Booking Details on WhatsApp</a>
          <button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Print Confirmation Summary</button>
        </div>
        <details>
          <summary style="cursor:pointer;font-size:.84rem;color:#156635;font-weight:600;">Preview Prepared WhatsApp Message</summary>
          <pre style="white-space:pre-wrap;font-family:system-ui,sans-serif;font-size:.84rem;background:#fff;border:1px solid #D3EBD9;padding:1rem;border-radius:6px;margin-top:.65rem;color:var(--ink);"><?= e($waPreview) ?></pre>
        </details>
      </div>

      <?php if ($bankName !== '' && $bankAcc !== ''): ?>
        <div class="panel" style="margin-top:1.3rem;padding:1.25rem;background:var(--cream);">
          <h4 style="font-size:.95rem;margin-bottom:.45rem;">Official Bank Transfer Details</h4>
          <p style="font-size:.9rem;margin:0;">Bank: <strong><?= e($bankName) ?></strong> · Account Name: <strong><?= e($bankHolder) ?></strong> · Account Number: <strong><?= e($bankAcc) ?></strong><br>
          Quote <strong><?= e($booking['booking_ref']) ?></strong> as narration. Transfers are verified by management prior to confirmation.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
