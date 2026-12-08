<section class="breadcrumb-section">
  <div class="breadcrumb-bg"><?= MediaManager::pictureTag(13, 'Photo Gallery', '', false) ?></div>
  <div class="breadcrumb-scrim"></div>
  <div class="container breadcrumb-inner">
    <h1>Photo Gallery</h1>
    <ul class="breadcrumb-trail"><li><a href="/">Home</a></li><li>/</li><li>Gallery</li></ul>
    <p class="breadcrumb-lead">Explore our signature suites, reception, cafe lounge, and timeless vintage-luxury interiors at Brentford Retro Apartments.</p>
  </div>
</section>

<section class="spad">
  <div class="container">
    <div class="filter-tabs" role="tablist" aria-label="Filter photographs by category">
      <button class="filter-tab active" data-filter="all" type="button">All Photographs</button>
      <button class="filter-tab" data-filter="suites" type="button">Suites</button>
      <button class="filter-tab" data-filter="lobby_reception" type="button">Lobby &amp; Reception</button>
      <button class="filter-tab" data-filter="cafe_lounge" type="button">Cafe &amp; Lounge</button>
      <button class="filter-tab" data-filter="bathrooms" type="button">Bathrooms</button>
      <button class="filter-tab" data-filter="experience" type="button">Experience</button>
    </div>

    <?php if (!empty($items)): ?>
      <div class="gallery-grid">
        <?php foreach ($items as $g): $fullUrl = MediaManager::url((int)$g['media_id']); ?>
          <div class="gallery-item" data-category="<?= e($g['category']) ?>" data-lightbox-src="<?= e($fullUrl) ?>" data-lightbox-caption="<?= e($g['caption'] ?: $g['title']) ?>" tabindex="0" role="button">
            <?= MediaManager::pictureTag((int)$g['media_id'], $g['alt_text'] ?: ($g['caption'] ?: $g['title'])) ?>
            <?php if (!empty($g['caption'])): ?>
              <div class="gallery-caption"><?= e($g['caption']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="panel" style="text-align:center;">No gallery photographs published yet. Administrators can upload and organize photos from the Media Library.</div>
    <?php endif; ?>
  </div>
</section>
