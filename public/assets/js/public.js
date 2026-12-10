/* ==========================================================================
   BRENTFORD RETRO APARTMENTS: Public Interactive Script
   Hero Slider, Offcanvas Mobile Drawer, Live Quote API, Gallery & Lightbox
   ========================================================================== */
(function () {
  'use strict';

  // Sticky Header Shadow
  const header = document.querySelector('.site-header');
  if (header) {
    window.addEventListener('scroll', () => {
      header.classList.toggle('scrolled', window.scrollY > 20);
    }, { passive: true });
  }

  // Sona Mobile Slide-Out Offcanvas Drawer
  const openBtn = document.getElementById('menuToggle');
  const closeBtn = document.getElementById('offcanvasClose');
  const drawer = document.getElementById('offcanvasDrawer');
  const overlay = document.getElementById('offcanvasOverlay');

  const setDrawer = (open) => {
    if (!drawer || !overlay) return;
    drawer.classList.toggle('open', open);
    overlay.classList.toggle('open', open);
    if (openBtn) openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    document.body.style.overflow = open ? 'hidden' : '';
  };

  if (openBtn) openBtn.addEventListener('click', () => setDrawer(true));
  if (closeBtn) closeBtn.addEventListener('click', () => setDrawer(false));
  if (overlay) overlay.addEventListener('click', () => setDrawer(false));
  if (drawer) {
    drawer.querySelectorAll('a').forEach(a => a.addEventListener('click', () => setDrawer(false)));
  }

  // Hero Image + Text Slider (Dynamically Interchanges Across All Uploaded Real Photos)
  const bgSlides = Array.from(document.querySelectorAll('.hero-slide'));
  const textSlides = Array.from(document.querySelectorAll('.hero-text-slide'));
  const dots = Array.from(document.querySelectorAll('.hero-dot'));
  if (bgSlides.length > 1) {
    let idx = 0;
    const activate = (next) => {
      bgSlides[idx].classList.remove('active');
      if (textSlides.length) textSlides[idx % textSlides.length].classList.remove('active');
      if (dots[idx]) dots[idx].classList.remove('active');
      idx = (next + bgSlides.length) % bgSlides.length;
      bgSlides[idx].classList.add('active');
      if (textSlides.length) textSlides[idx % textSlides.length].classList.add('active');
      if (dots[idx]) dots[idx].classList.add('active');
    };
    let timer = setInterval(() => activate(idx + 1), 5000);
    dots.forEach((d, i) => {
      d.addEventListener('click', () => {
        clearInterval(timer);
        activate(i);
        timer = setInterval(() => activate(idx + 1), 5000);
      });
    });
  }

  // Date Input Auto-Constraints
  document.querySelectorAll('input[data-role="checkin"]').forEach(inEl => {
    const form = inEl.closest('form');
    const outEl = form ? form.querySelector('input[data-role="checkout"]') : null;
    if (!outEl) return;
    inEl.addEventListener('change', () => {
      if (!inEl.value) return;
      const d = new Date(inEl.value + 'T00:00:00');
      d.setDate(d.getDate() + 1);
      const minOut = d.toISOString().slice(0, 10);
      outEl.min = minOut;
      if (!outEl.value || outEl.value <= inEl.value) {
        outEl.value = minOut;
      }
      outEl.dispatchEvent(new Event('change'));
    });
  });

  // Live Rate & Availability Quote Preview
  const quoteForms = document.querySelectorAll('[data-live-quote]');
  quoteForms.forEach(form => {
    const outBox = form.querySelector('[data-quote-output]');
    const submitBtn = form.querySelector('button[type="submit"]');
    if (!outBox) return;

    const refreshQuote = async () => {
      const catId = form.querySelector('[name="room_category_id"]')?.value || '';
      const checkIn = form.querySelector('[name="check_in_date"]')?.value || '';
      const checkOut = form.querySelector('[name="check_out_date"]')?.value || '';
      const adults = form.querySelector('[name="adults"]')?.value || '1';
      const children = form.querySelector('[name="children"]')?.value || '0';
      const breakfast = form.querySelector('[name="include_breakfast"]')?.checked ? '1' : '0';
      const lateCo = form.querySelector('[name="late_checkout"]')?.checked ? '1' : '0';

      if (!catId || !checkIn || !checkOut) return;
      outBox.innerHTML = '<div style="font-size:.86rem;color:#786E65;">Checking suite availability and rate...</div>';

      try {
        const params = new URLSearchParams({
          category_id: catId, check_in: checkIn, check_out: checkOut,
          adults, children, include_breakfast: breakfast, late_checkout: lateCo
        });
        const res = await fetch('/api/quote?' + params.toString(), { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (!data.ok) {
          outBox.innerHTML = `<div class="alert alert-error" style="margin:0;">${data.error}</div>`;
          if (submitBtn) submitBtn.disabled = true;
          return;
        }
        const isAvailable = !!data.available;
        const availBadge = isAvailable
          ? `<span style="color:#1E6B45;font-weight:700;">Available for your selected dates</span>`
          : `<span style="color:#9B1C22;font-weight:700;">Unavailable for selected dates. Please try alternative dates.</span>`;
        if (submitBtn) submitBtn.disabled = !isAvailable;

        let rows = `<div style="margin-bottom:.65rem;font-size:.86rem;">${availBadge}</div>`;
        rows += `<div class="rate-row"><span>${data.nights} night(s) x ${data.avg_nightly_formatted}</span><span>${data.subtotal_formatted}</span></div>`;
        if (data.extra_charges > 0) {
          rows += `<div class="rate-row"><span>Additional Services / Extra Guests</span><span>${data.extra_formatted}</span></div>`;
        }
        if (data.tax_amount > 0) {
          rows += `<div class="rate-row"><span>Taxes</span><span>${data.tax_formatted}</span></div>`;
        }
        rows += `<div class="rate-row total"><span>Total Payable</span><span>${data.total_formatted}</span></div>`;
        outBox.innerHTML = rows;
      } catch (err) {
        outBox.innerHTML = '<div style="font-size:.84rem;color:#9B1C22;">Unable to fetch live quote. Please submit or refresh.</div>';
      }
    };

    form.querySelectorAll('input, select').forEach(el => {
      el.addEventListener('change', refreshQuote);
    });
    refreshQuote();
  });

  // Gallery Filter Tabs
  const filterTabs = document.querySelectorAll('.filter-tab');
  const galleryCards = document.querySelectorAll('.gallery-item[data-category]');
  filterTabs.forEach(tab => {
    tab.addEventListener('click', () => {
      filterTabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      const cat = tab.getAttribute('data-filter');
      galleryCards.forEach(card => {
        card.style.display = (cat === 'all' || card.getAttribute('data-category') === cat) ? '' : 'none';
      });
    });
  });

  // Full-Screen Lightbox with Zoom
  const lb = document.getElementById('lightbox');
  const lbImg = document.getElementById('lightboxImg');
  const lbCap = document.getElementById('lightboxCap');
  const lbClose = document.getElementById('lightboxClose');
  if (lb && lbImg) {
    const openLightbox = (src, cap) => {
      lbImg.src = src;
      lbImg.classList.remove('zoomed');
      if (lbCap) lbCap.textContent = cap || '';
      lb.classList.add('open');
      document.body.style.overflow = 'hidden';
    };
    const closeLightbox = () => {
      lb.classList.remove('open');
      document.body.style.overflow = '';
    };
    document.querySelectorAll('[data-lightbox-src]').forEach(el => {
      el.addEventListener('click', () => {
        openLightbox(el.getAttribute('data-lightbox-src'), el.getAttribute('data-lightbox-caption'));
      });
    });
    lbImg.addEventListener('click', () => lbImg.classList.toggle('zoomed'));
    if (lbClose) lbClose.addEventListener('click', closeLightbox);
    lb.addEventListener('click', (e) => { if (e.target === lb) closeLightbox(); });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        if (lb.classList.contains('open')) closeLightbox();
        setDrawer(false);
      }
    });
  }

  // Room Detail Thumbnail Switcher
  const mainDetailImg = document.getElementById('detailMainImg');
  const mainDetailWrap = document.getElementById('detailMainWrap');
  document.querySelectorAll('.detail-thumb').forEach(thumb => {
    thumb.addEventListener('click', () => {
      document.querySelectorAll('.detail-thumb').forEach(t => t.classList.remove('active'));
      thumb.classList.add('active');
      const src = thumb.getAttribute('data-full-src');
      const alt = thumb.getAttribute('data-alt') || '';
      if (mainDetailImg && src) {
        mainDetailImg.src = src;
        mainDetailImg.alt = alt;
        if (mainDetailWrap) {
          mainDetailWrap.setAttribute('data-lightbox-src', src);
          mainDetailWrap.setAttribute('data-lightbox-caption', alt);
        }
      }
    });
  });

  // All-In-One Inline Suite Photo Gallery Cards (Homepage & Suites Page)
  document.querySelectorAll('.suite-gallery-card').forEach(card => {
    const mainImg = card.querySelector('.suite-stage-img');
    const stageWrap = card.querySelector('.suite-stage');
    const counterEl = card.querySelector('.suite-photo-count');
    const thumbs = Array.from(card.querySelectorAll('.suite-thumb-btn'));
    const prevBtn = card.querySelector('.suite-nav-prev');
    const nextBtn = card.querySelector('.suite-nav-next');
    if (!mainImg || thumbs.length === 0) return;

    let current = 0;
    const showIndex = (nextIdx) => {
      current = (nextIdx + thumbs.length) % thumbs.length;
      const btn = thumbs[current];
      const src = btn.getAttribute('data-full-src') || '';
      const cap = btn.getAttribute('data-caption') || '';
      if (src) {
        mainImg.src = src;
        mainImg.alt = cap;
        if (stageWrap) {
          stageWrap.setAttribute('data-lightbox-src', src);
          stageWrap.setAttribute('data-lightbox-caption', cap);
        }
      }
      thumbs.forEach((t, i) => t.classList.toggle('active', i === current));
      if (counterEl) counterEl.textContent = `${current + 1} / ${thumbs.length}`;
    };

    thumbs.forEach((t, i) => {
      t.addEventListener('click', (e) => {
        e.stopPropagation();
        showIndex(i);
      });
    });
    if (prevBtn) {
      prevBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        showIndex(current - 1);
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        showIndex(current + 1);
      });
    }
  });

  // One-Click "Reserve This Suite" -> Selects Suite in Bottom Booking Form & Scrolls Smoothly
  document.querySelectorAll('[data-book-suite]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      const suiteId = btn.getAttribute('data-book-suite');
      const selectEl = document.getElementById('homeBookSuite');
      const bookSec = document.getElementById('book');
      if (suiteId && selectEl && bookSec) {
        e.preventDefault();
        selectEl.value = suiteId;
        selectEl.dispatchEvent(new Event('change'));
        bookSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

  // NDPA 2023 Cookie Consent Banner
  const cookieBar = document.getElementById('cookieBar');
  if (cookieBar && !localStorage.getItem('brentford_cookie_consent')) {
    setTimeout(() => cookieBar.classList.add('show'), 900);
    const acceptBtn = document.getElementById('cookieAccept');
    const essentialBtn = document.getElementById('cookieEssential');
    const saveChoice = (val) => {
      localStorage.setItem('brentford_cookie_consent', val);
      cookieBar.classList.remove('show');
    };
    if (acceptBtn) acceptBtn.addEventListener('click', () => saveChoice('all'));
    if (essentialBtn) essentialBtn.addEventListener('click', () => saveChoice('essential'));
  }
})();
