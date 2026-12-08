/* ==========================================================================
   BRENTFORD RETRO APARTMENTS - Admin Dashboard Interactive JS
   Sidebar drawer, live upload preview, drag-and-drop media reordering
   ========================================================================== */
(function () {
  'use strict';

  // Mobile sidebar drawer
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('adminSidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', (e) => {
      if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    });
  }

  // Multi-image upload live preview before publishing
  const multiInput = document.getElementById('multiMediaInput');
  const previewBox = document.getElementById('uploadPreviewGrid');
  if (multiInput && previewBox) {
    multiInput.addEventListener('change', () => {
      previewBox.innerHTML = '';
      Array.from(multiInput.files || []).forEach(file => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
          const item = document.createElement('div');
          item.style.cssText = 'border:1px solid #E6DDD0;border-radius:8px;overflow:hidden;background:#fff;padding:.4rem;text-align:center;';
          item.innerHTML = `<img src="${ev.target.result}" style="width:100%;height:96px;object-fit:cover;border-radius:5px;margin-bottom:.35rem;"><div style="font-size:.72rem;color:#6C5F54;word-break:break-all;">${file.name} (${Math.round(file.size/1024)} KB)</div>`;
          previewBox.appendChild(item);
        };
        reader.readAsDataURL(file);
      });
    });
  }

  // Drag-and-drop Media Reordering
  const mediaGrid = document.getElementById('sortableMediaGrid');
  if (mediaGrid) {
    let dragged = null;
    mediaGrid.querySelectorAll('.media-card').forEach(card => {
      card.setAttribute('draggable', 'true');
      card.addEventListener('dragstart', () => {
        dragged = card;
        card.classList.add('dragging');
      });
      card.addEventListener('dragend', () => {
        card.classList.remove('dragging');
        dragged = null;
        // Persist new order to server
        const ids = Array.from(mediaGrid.querySelectorAll('.media-card')).map(c => c.getAttribute('data-media-id'));
        const csrf = mediaGrid.getAttribute('data-csrf') || '';
        const fd = new FormData();
        fd.append('_csrf', csrf);
        fd.append('action', 'reorder_media');
        fd.append('order_ids', ids.join(','));
        fetch('/admin?module=media', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
          .then(r => r.json())
          .then(d => {
            const st = document.getElementById('reorderStatus');
            if (st && d.ok) {
              st.textContent = '✓ Image display order saved';
              st.style.display = 'inline-block';
              setTimeout(() => { st.style.display = 'none'; }, 2500);
            }
          }).catch(() => {});
      });
      card.addEventListener('dragover', (e) => {
        e.preventDefault();
        if (!dragged || dragged === card) return;
        const rect = card.getBoundingClientRect();
        const after = (e.clientY - rect.top) > (rect.height / 2);
        if (after) {
          card.after(dragged);
        } else {
          card.before(dragged);
        }
      });
    });
  }
})();
