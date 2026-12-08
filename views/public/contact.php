<?php
$address      = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
$waNumber     = Settings::get('whatsapp_number', '+2348121016655');
$waDisplay    = Settings::get('whatsapp_display', '0812 101 6655');
$phoneNumber  = Settings::get('phone_number', '+2349055550267');
$phoneDisplay = Settings::get('phone_display', '0905 555 0267');
?>
<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(8, 'Contact Brentford Retro Apartments', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Contact &amp; Enquiries</h1>
    <ul class="breadcrumb-trail"><li><a href="/">Home</a></li><li>/</li><li>Contact</li></ul>
    <p class="breadcrumb-lead">Reach out to reserve your suite or plan your stay in Ungwan Rimi, Kaduna. Our team responds promptly day or night.</p>
  </div>
</section>

<section class="spad">
  <div class="container contact-grid">
    <div>
      <span style="font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);display:block;margin-bottom:8px;">Direct Hospitality Desk</span>
      <h2 style="font-size:32px;margin-bottom:14px;">We Are Here to Assist</h2>
      <p style="margin-bottom:26px;">For suite reservations and instant booking references, visit our <a href="/reservations" style="color:var(--burgundy);">Online Reservations page</a>. For general enquiries, group stays, or NDPA data requests, use the details or form here.</p>

      <div class="info-row">
        <div class="info-badge"><?= app_icon('map') ?></div>
        <div><strong>Official Address</strong><span><?= e($address) ?></span></div>
      </div>
      <div class="info-row">
        <div class="info-badge"><?= app_icon('whatsapp') ?></div>
        <div><strong>WhatsApp</strong><span><a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></span></div>
      </div>
      <div class="info-row">
        <div class="info-badge"><?= app_icon('phone') ?></div>
        <div><strong>Telephone</strong><span><a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></span></div>
      </div>
      <?php if (Settings::get('email_reservations') !== ''): ?>
      <div class="info-row">
        <div class="info-badge"><?= app_icon('mail') ?></div>
        <div><strong>Email</strong><span><a href="mailto:<?= e(Settings::get('email_reservations')) ?>"><?= e(Settings::get('email_reservations')) ?></a></span></div>
      </div>
      <?php endif; ?>
      <div class="info-row">
        <div class="info-badge"><?= app_icon('clock') ?></div>
        <div><strong>Check-in / Check-out</strong><span>Check-in from <?= e(Settings::get('checkin_time', '1:00 PM')) ?> | Check-out by <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span></div>
      </div>
    </div>

    <form class="panel" method="post" action="/contact">
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="enquiry">
      <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">
      <h2 style="font-size:25px;margin-bottom:18px;">Send an Enquiry</h2>
      <div class="form-grid">
        <div class="field"><label for="eqName">Full Name</label><input id="eqName" name="full_name" type="text" required></div>
        <div class="field"><label for="eqPhone">Telephone / WhatsApp</label><input id="eqPhone" name="phone" type="tel" required></div>
      </div>
      <div class="form-grid">
        <div class="field"><label for="eqEmail">Email (Optional)</label><input id="eqEmail" name="email" type="email"></div>
        <div class="field"><label for="eqSubject">Subject</label><input id="eqSubject" name="subject" type="text" placeholder="Corporate stay, event, general enquiry" required></div>
      </div>
      <div class="field"><label for="eqMsg">Message</label><textarea id="eqMsg" name="message" rows="4" required></textarea></div>
      <button class="gb-submit" type="submit">Submit Enquiry</button>
    </form>
  </div>
</section>
