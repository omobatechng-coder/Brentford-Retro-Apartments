<?php
$address      = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
$waNumber     = Settings::get('whatsapp_number', '+2348121016655');
$waDisplay    = Settings::get('whatsapp_display', '0812 101 6655');
$phoneNumber  = Settings::get('phone_number', '+2349055550267');
$phoneDisplay = Settings::get('phone_display', '0905 555 0267');
?>
<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag(8, 'Contact Brentford Retro Apartments', '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li>Contact</li></ul>
    <h1>Contact &amp; Enquiries</h1>
    <p class="lead">Reach out to reserve your suite, plan an event, or share guest feedback. Our team responds promptly — day or night.</p>
  </div>
</section>

<section class="section">
  <div class="wrap contact-grid">
    <div>
      <span class="eyebrow eyebrow-dark">Direct Hospitality Desk</span>
      <h2 style="font-size:2rem;margin-bottom:1rem;">We Are Here to Assist</h2>
      <p style="color:var(--muted);margin-bottom:1.6rem;">For live suite availability and instant booking references, visit our <a href="/reservations" style="color:var(--burgundy);">Online Reservations page</a>. For general enquiries, group stays, or NDPA data requests, use the details or form here.</p>

      <div class="info-row">
        <div class="info-badge">⚑</div>
        <div><strong>Official Address</strong><span><?= e($address) ?></span></div>
      </div>
      <div class="info-row">
        <div class="info-badge">✆</div>
        <div><strong>WhatsApp</strong><span><a href="https://wa.me/<?= e(wa_digits($waNumber)) ?>" target="_blank" rel="noopener"><?= e($waDisplay) ?></a></span></div>
      </div>
      <div class="info-row">
        <div class="info-badge">☎</div>
        <div><strong>Telephone</strong><span><a href="tel:<?= e($phoneNumber) ?>"><?= e($phoneDisplay) ?></a></span></div>
      </div>
      <?php if (Settings::get('email_reservations') !== ''): ?>
      <div class="info-row">
        <div class="info-badge">✉</div>
        <div><strong>Email</strong><span><a href="mailto:<?= e(Settings::get('email_reservations')) ?>"><?= e(Settings::get('email_reservations')) ?></a></span></div>
      </div>
      <?php endif; ?>
      <div class="info-row">
        <div class="info-badge">◷</div>
        <div><strong>Check-in / Check-out</strong><span>Check-in from <?= e(Settings::get('checkin_time', '1:00 PM')) ?> · Check-out by <?= e(Settings::get('checkout_time', '12:00 PM')) ?></span></div>
      </div>
    </div>

    <form class="panel" method="post" action="/contact">
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="enquiry">
      <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">
      <h2 style="font-size:1.5rem;margin-bottom:1.2rem;">Send an Enquiry</h2>
      <div class="form-grid">
        <div class="field"><label for="eqName">Full Name</label><input id="eqName" name="full_name" type="text" required></div>
        <div class="field"><label for="eqPhone">Telephone / WhatsApp</label><input id="eqPhone" name="phone" type="tel" required></div>
      </div>
      <div class="form-grid">
        <div class="field"><label for="eqEmail">Email (Optional)</label><input id="eqEmail" name="email" type="email"></div>
        <div class="field"><label for="eqSubject">Subject</label><input id="eqSubject" name="subject" type="text" placeholder="Corporate stay, event, general enquiry" required></div>
      </div>
      <div class="field"><label for="eqMsg">Message</label><textarea id="eqMsg" name="message" rows="4" required></textarea></div>
      <button class="btn btn-primary" type="submit" style="width:100%;">Submit Enquiry</button>
    </form>
  </div>
</section>

<!-- Guest Feedback, Verified Reviews & Complaints Section -->
<section class="section section-cream" id="feedback">
  <div class="wrap-narrow">
    <div class="section-head" style="margin-bottom:2rem;">
      <span class="eyebrow eyebrow-dark">Guest Reputation &amp; Care</span>
      <h2>Share Guest Feedback or Lodge a Concern</h2>
      <p>Stayed with us recently? Enter your booking reference to verify your stay for publication as a verified testimonial, or report any service concern directly to management.</p>
      <div class="hairline"></div>
    </div>
    <form class="panel" method="post" action="/contact">
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="feedback">
      <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">
      <div class="form-grid">
        <div class="field"><label for="fbName">Your Full Name</label><input id="fbName" name="guest_name" type="text" required></div>
        <div class="field"><label for="fbRef">Booking Reference (Optional for Verification)</label><input id="fbRef" name="booking_ref" type="text" placeholder="e.g. BRA-2026-0001"></div>
      </div>
      <div class="form-grid">
        <div class="field"><label for="fbPhone">Phone (Optional)</label><input id="fbPhone" name="guest_phone" type="tel"></div>
        <div class="field"><label for="fbEmail">Email (Optional)</label><input id="fbEmail" name="guest_email" type="email"></div>
      </div>
      <div class="form-grid">
        <div class="field"><label for="fbType">Feedback Category</label>
          <select id="fbType" name="feedback_type">
            <option value="review">Stay Review / Testimonial</option>
            <option value="suggestion">Suggestion</option>
            <option value="complaint">Service Complaint (Private Resolution)</option>
          </select>
        </div>
        <div class="field"><label for="fbRating">Rating (1–5)</label>
          <select id="fbRating" name="rating">
            <option value="5">5 — Exceptional</option>
            <option value="4">4 — Very Good</option>
            <option value="3">3 — Satisfactory</option>
            <option value="2">2 — Needs Improvement</option>
            <option value="1">1 — Poor</option>
          </select>
        </div>
      </div>
      <div class="field"><label for="fbSubject">Subject</label><input id="fbSubject" name="subject" type="text" placeholder="Summary of your feedback"></div>
      <div class="field"><label for="fbMsg">Your Experience / Details</label><textarea id="fbMsg" name="message" rows="4" required></textarea></div>
      <button class="btn btn-dark" type="submit" style="width:100%;">Submit Guest Feedback</button>
    </form>
  </div>
</section>
