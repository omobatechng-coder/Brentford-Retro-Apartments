<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(3, 'Suites at Brentford Retro Apartments', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Our Signature Suites</h1>
    <ul class="breadcrumb-trail">
      <li><a href="/">Home</a></li><li>/</li><li>Suites</li>
    </ul>
    <p class="breadcrumb-lead">Four one-bedroom accommodation tiers uniting vintage elegance, warm tones, and executive modern comfort in Ungwan Rimi, Kaduna.</p>
  </div>
</section>

<section class="spad">
  <div class="container">
    <div class="suites-showcase-grid">
      <?php foreach ($rooms as $r):
        $photos = $roomPhotosByCat[(int)$r['id']] ?? [];
        if (empty($photos)) {
            $photos = [[
                'id'       => (int)$r['primary_media_id'],
                'title'    => $r['name'],
                'alt_text' => $r['name'],
            ]];
        }
        $firstUrl = MediaManager::url((int)$photos[0]['id']);
        $firstCap = $photos[0]['alt_text'] ?: $r['name'];
      ?>
        <article class="suite-gallery-card">
          <div class="suite-stage" data-lightbox-src="<?= e($firstUrl) ?>" data-lightbox-caption="<?= e($firstCap) ?>">
            <img class="suite-stage-img" src="<?= e($firstUrl) ?>" alt="<?= e($firstCap) ?>" loading="lazy">
            <?php if (count($photos) > 1): ?>
              <button type="button" class="suite-nav-btn suite-nav-prev" aria-label="Previous photo of <?= e($r['name']) ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
              </button>
              <button type="button" class="suite-nav-btn suite-nav-next" aria-label="Next photo of <?= e($r['name']) ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
              </button>
              <span class="suite-photo-count">1 / <?= count($photos) ?></span>
            <?php endif; ?>
          </div>

          <?php if (count($photos) > 1): ?>
            <div class="suite-thumb-strip" role="list" aria-label="<?= e($r['name']) ?> photographs">
              <?php foreach ($photos as $pIdx => $p):
                $fullSrc = MediaManager::url((int)$p['id']);
                $thumbSrc = MediaManager::url((int)$p['id'], true);
                $pCap = $p['title'] ?: $r['name'];
              ?>
                <button type="button" class="suite-thumb-btn <?= $pIdx === 0 ? 'active' : '' ?>"
                  data-full-src="<?= e($fullSrc) ?>"
                  data-caption="<?= e($pCap) ?>"
                  aria-label="View <?= e($pCap) ?>">
                  <img src="<?= e($thumbSrc) ?>" alt="<?= e($pCap) ?>" loading="lazy">
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <div class="suite-card-body">
            <div class="suite-card-head">
              <h3><?= e($r['name']) ?></h3>
              <div class="suite-card-price"><?= e(money($r['base_rate'])) ?> <span>/ night</span></div>
            </div>
            <p><?= e($r['short_description']) ?></p>
            <div class="suite-card-actions">
              <a class="btn btn-primary btn-sm" href="/reservations?suite=<?= (int)$r['id'] ?>">Book This Suite</a>
              <a class="primary-btn" href="/rooms/<?= e($r['slug']) ?>">Full Page View</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
