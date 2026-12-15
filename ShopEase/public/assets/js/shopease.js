document.addEventListener('DOMContentLoaded', () => {
  // 1. CozaStore Full-Bleed Hero Slider (Vanilla JS, 100% CSP-safe)
  const heroRoot = document.querySelector('[data-coza-slider]');
  if (heroRoot) {
    const slides = Array.from(heroRoot.querySelectorAll('[data-coza-slide]'));
    const dots = Array.from(heroRoot.querySelectorAll('[data-coza-dot]'));
    const prevBtn = heroRoot.querySelector('[data-coza-prev]');
    const nextBtn = heroRoot.querySelector('[data-coza-next]');
    let activeIdx = 0;
    let timer = null;

    const showSlide = (idx) => {
      if (slides.length === 0) return;
      activeIdx = (idx + slides.length) % slides.length;
      slides.forEach((s, i) => s.classList.toggle('is-active', i === activeIdx));
      dots.forEach((d, i) => d.classList.toggle('is-active', i === activeIdx));
    };

    const restartAuto = () => {
      if (timer) clearInterval(timer);
      if (slides.length > 1) {
        timer = setInterval(() => showSlide(activeIdx + 1), 6500);
      }
    };

    if (prevBtn) {
      prevBtn.addEventListener('click', () => {
        showSlide(activeIdx - 1);
        restartAuto();
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', () => {
        showSlide(activeIdx + 1);
        restartAuto();
      });
    }
    dots.forEach((dot, i) => {
      dot.addEventListener('click', () => {
        showSlide(i);
        restartAuto();
      });
    });

    restartAuto();
  }

  // 2. CozaStore Full-Screen Search Modal
  const searchModal = document.getElementById('coza-search-modal');
  const searchOpenBtns = document.querySelectorAll('[data-open-search]');
  const searchCloseBtns = document.querySelectorAll('[data-close-search]');
  if (searchModal) {
    const searchInput = searchModal.querySelector('input[type="search"]');
    const openModal = () => {
      searchModal.classList.add('is-open');
      if (searchInput) {
        setTimeout(() => searchInput.focus(), 120);
      }
    };
    const closeModal = () => searchModal.classList.remove('is-open');

    searchOpenBtns.forEach((btn) => btn.addEventListener('click', openModal));
    searchCloseBtns.forEach((btn) => btn.addEventListener('click', closeModal));
    searchModal.addEventListener('click', (e) => {
      if (e.target === searchModal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && searchModal.classList.contains('is-open')) closeModal();
    });
  }

  // 3. Interactive category filter tabs on the landing page featured grid
  const filterButtons = document.querySelectorAll('[data-category-filter]');
  const productItems = document.querySelectorAll('[data-product-category]');
  const emptyState = document.getElementById('landing-filter-empty');

  if (filterButtons.length > 0 && productItems.length > 0) {
    filterButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const selected = btn.getAttribute('data-category-filter') || 'all';

        filterButtons.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');

        let visibleCount = 0;
        productItems.forEach((card) => {
          const itemCat = card.getAttribute('data-product-category');
          const matches = selected === 'all' || itemCat === selected;
          card.classList.toggle('d-none', !matches);
          if (matches) {
            visibleCount += 1;
          }
        });

        if (emptyState) {
          emptyState.classList.toggle('d-none', visibleCount > 0);
        }
      });
    });
  }

  // 4. Quantity stepper on product detail & cart pages
  document.querySelectorAll('[data-qty-stepper]').forEach((wrapper) => {
    const input = wrapper.querySelector('input[type="number"]');
    const minus = wrapper.querySelector('[data-qty-minus]');
    const plus = wrapper.querySelector('[data-qty-plus]');
    if (!input || !minus || !plus) {
      return;
    }

    const min = parseInt(input.getAttribute('min') || '1', 10);
    const max = parseInt(input.getAttribute('max') || '99', 10);

    minus.addEventListener('click', () => {
      const current = parseInt(input.value || '1', 10);
      input.value = String(Math.max(min, current - 1));
    });

    plus.addEventListener('click', () => {
      const current = parseInt(input.value || '1', 10);
      input.value = String(Math.min(max, current + 1));
    });
  });

  // 5. CSP-safe confirmation handler for destructive POST forms
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.getAttribute('data-confirm') || 'Lanjutkan aksi ini?';
      if (!window.confirm(message)) {
        event.preventDefault();
      }
    });
  });

  // 6. CSP-safe image preview before upload (Product Management & Payment Proof)
  document.querySelectorAll('input[type="file"][data-preview-target]').forEach((input) => {
    const selector = input.getAttribute('data-preview-target');
    const previewGrid = selector ? document.querySelector(selector) : null;
    if (!previewGrid) {
      return;
    }

    input.addEventListener('change', () => {
      previewGrid.innerHTML = '';
      const files = Array.from(input.files || []);
      if (files.length === 0) {
        previewGrid.classList.add('d-none');
        return;
      }

      previewGrid.classList.remove('d-none');
      const markPrimary = input.getAttribute('data-mark-primary') === '1';

      files.forEach((file, idx) => {
        if (!file.type.startsWith('image/')) {
          return;
        }
        const col = document.createElement('div');
        col.className = 'col-4 col-sm-3';
        const card = document.createElement('div');
        card.className = 'border rounded-3 p-1 bg-light text-center h-100';

        const img = document.createElement('img');
        img.className = 'img-fluid rounded-2 object-fit-cover w-100';
        img.style.height = '90px';
        img.alt = file.name;
        img.src = URL.createObjectURL(file);
        img.onload = () => URL.revokeObjectURL(img.src);

        const caption = document.createElement('div');
        caption.className = 'small text-truncate mt-1 text-muted';
        caption.textContent = (markPrimary && idx === 0 ? '[Utama] ' : '') + file.name;

        card.appendChild(img);
        card.appendChild(caption);
        col.appendChild(card);
        previewGrid.appendChild(col);
      });
    });
  });

  // 7. Product detail gallery thumbnail switcher
  const mainImage = document.getElementById('product-main-image');
  document.querySelectorAll('[data-gallery-thumb]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const src = btn.getAttribute('data-gallery-thumb');
      if (mainImage && src) {
        mainImage.setAttribute('src', src);
      }
    });
  });

  // 8. Checkout saved-address vs new-address toggle
  const addressRadios = document.querySelectorAll('[data-address-radio]');
  const newAddressFields = document.getElementById('new-address-fields');
  if (addressRadios.length > 0 && newAddressFields) {
    const syncAddressPanel = () => {
      const checked = document.querySelector('[data-address-radio]:checked');
      const isNew = !checked || checked.value === '0';
      newAddressFields.classList.toggle('d-none', !isNew);
      newAddressFields.querySelectorAll('[data-required-when-new]').forEach((el) => {
        el.required = isNew;
      });
    };

    addressRadios.forEach((radio) => radio.addEventListener('change', syncAddressPanel));
    syncAddressPanel();
  }
});
