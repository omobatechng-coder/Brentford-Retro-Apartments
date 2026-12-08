<section class="page-hero">
  <div class="page-hero-bg"><?= MediaManager::pictureTag(1, 'FAQs', '', false) ?></div>
  <div class="page-hero-scrim"></div>
  <div class="page-hero-inner">
    <ul class="breadcrumb"><li><a href="/">Home</a></li><li>/</li><li>FAQs</li></ul>
    <h1>Frequently Asked Questions</h1>
    <p class="lead">Everything you need to know before your stay at Brentford Retro Apartments, Ungwan Rimi, Kaduna.</p>
  </div>
</section>

<section class="section">
  <div class="wrap-narrow">
    <div class="faq-list">
      <?php foreach ($faqs as $i => $fq): ?>
        <details class="faq-item" <?= $i === 0 ? 'open' : '' ?>>
          <summary><?= e($fq['question']) ?></summary>
          <div class="faq-answer"><?= nl2br(e($fq['answer'])) ?></div>
        </details>
      <?php endforeach; ?>
    </div>
    <div class="panel" style="margin-top:2.5rem;text-align:center;">
      <h3 style="margin-bottom:.5rem;">Still have a question?</h3>
      <p style="color:var(--muted);margin-bottom:1.2rem;">Our front desk team is ready to assist via WhatsApp or telephone.</p>
      <div style="display:flex;justify-content:center;gap:.8rem;flex-wrap:wrap;">
        <a class="btn btn-primary btn-sm" href="/contact">Contact Us</a>
        <a class="btn btn-whatsapp btn-sm" href="https://wa.me/<?= e(wa_digits(Settings::get('whatsapp_number', '+2348121016655'))) ?>" target="_blank" rel="noopener">WhatsApp <?= e(Settings::get('whatsapp_display', '0812 101 6655')) ?></a>
      </div>
    </div>
  </div>
</section>
