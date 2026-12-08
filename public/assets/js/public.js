/* ==========================================================================
   BRENTFORD RETRO APARTMENTS — Public Interactive JavaScript
   Hero Carousel, Live Availability & Rate Calculator, Lightbox, Cookie Consent
   ========================================================================== */
(function () {
  'use strict';

  // Sticky Header Shadow
  const header = document.querySelector('.site-header');
  if (header) {
    window.addEventListener('scroll', () => {
      header.classList.toggle('scrolled', window.scrollY > 24);
    }, { passive: true });
  }

  // Mobile Menu Toggle
  const toggleBtn = document.getElementById('menuToggle');
  const navLinks = document.getElementById('navLinks');
  if (toggleBtn && navLinks) {
    toggleBtn.addEventListener('click', () => {
      const open = navLinks.classList.toggle('open');
      toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    navLinks.querySelectorAll('a').forEach(a => {
      a.addEventListener('click', () => {
        navLinks.classList.remove('open');
        toggleBtn.setAttribute('aria-expanded', 'false');
      });
    });
  }

  // Hero Carousel
  const slides = Array.from(document.querySelectorAll('.hero-slide'));
  const dots = Array.from(document.querySelectorAll('.hero-dot'));
  if (slides.length > 1) {
    let idx = 0;
    const activate = (next) => {
      slides[idx].classList.remove('active');
      if (dots[idx]) dots[idx].classList.remove('active');
      idx = (next + slides.length) % slides.length;
      slides[idx].classList.add('active');
      if (dots[idx]) dots[idx].classList.add('active');
    };
    let timer = setInterval(() => activate(idx + 1), 6500);
    dots.forEach((d, i) => {
      d.addEventListener('click', () => {
        clearInterval(timer);
        activate(i);
        timer = setInterval(() => activate(idx + 1), 6500);
      });
    });
  }

  // Date Input Auto-Constraints (prevent check-out <= check-in)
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

  // Live Rate & Availability Quote Preview on Room Detail & Reservations pages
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
      const promo = form.querySelector('[name="promo_code"]')?.value || '';
      const breakfast = form.querySelector('[name="include_breakfast"]')?.checked ? '1' : '0';
      const lateCo = form.querySelector('[name="late_checkout"]')?.checked ? '1' : '0';

      if (!catId || !checkIn || !checkOut) return;
      outBox.innerHTML = '<div style="font-size:.86rem;color:#6C5F54;">Checking live room availability &amp; rate...</div>';

      try {
        const params = new URLSearchParams({
          category_id: catId, check_in: checkIn, check_out: checkOut,
          adults, children, promo_code: promo, include_breakfast: breakfast, late_checkout: lateCo
        });
        const res = await fetch('/api/quote?' + params.toString(), { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (!data.ok) {
          outBox.innerHTML = `<div class="alert alert-error" style="margin:0;">${data.error}</div>`;
          if (submitBtn) submitBtn.disabled = true;
          return;
        }
        const availBadge = data.available_count > 0
          ? `<span style="color:#1E6B45;font-weight:600;">✓ ${data.available_count} suite(s) available for your dates</span>`
          : `<span style="color:#9B1C22;font-weight:600;">✕ Fully booked for selected dates — try alternative dates</span>`;
        if (submitBtn) submitBtn.disabled = data.available_count <= 0;

        let rows = `<div style="margin-bottom:.65rem;font-size:.86rem;">${availBadge}</div>`;
        rows += `<div class="rate-row"><span>${data.nights} night(s) × ${data.avg_nightly_formatted}</span><span>${data.subtotal_formatted}</span></div>`;
        if (data.discount_amount > 0) {
          rows += `<div class="rate-row" style="color:#1E6B45;"><span>Discount Applied</span><span>−${data.discount_formatted}</span></div>`;
        }
        if (data.extra_charges > 0) {
          rows += `<div class="rate-row"><span>Additional Services / Extra Guests</span><span>${data.extra_formatted}</span></div>`;
        }
        if (data.tax_amount > 0) {
          rows += `<div class="rate-row"><span>Taxes</span><span>${data.tax_formatted}</span></div>`;
        }
        rows += `<div class="rate-row total"><span>Total Payable</span><span>${data.total_formatted}</span></div>`;
        rows += `<div style="font-size:.8rem;color:#6C5F54;margin-top:.4rem;">Deposit to secure booking (${data.deposit_percent}%): <strong>${data.deposit_formatted}</strong></div>`;
        if (data.promo_invalid) {
          rows += `<div style="font-size:.8rem;color:#9B1C22;margin-top:.35rem;">Promo code did not match an active offer.</div>`;
        }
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

  // Lightbox Full-Screen Viewer with Zoom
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
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && lb.classList.contains('open')) closeLightbox(); });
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
