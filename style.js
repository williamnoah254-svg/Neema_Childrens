  const toggle = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.main-nav');
  const header = document.querySelector('.site-header');

  if (toggle && nav && header) {
    function setMenuOpen(isOpen) {
      nav.classList.toggle('open', isOpen);
      header.classList.toggle('menu-open', isOpen);
      toggle.setAttribute('aria-expanded', String(isOpen));
      toggle.setAttribute('aria-label', isOpen ? 'Close menu' : 'Open menu');
    }

    toggle.addEventListener('click', (event) => {
      event.stopPropagation();
      setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });

    document.addEventListener('click', (event) => {
      if (!header.contains(event.target)) setMenuOpen(false);
      if (nav.contains(event.target) && event.target.closest('a')) setMenuOpen(false);
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
        setMenuOpen(false);
        toggle.focus();
      }
    });
  }

  const galleryFilters = document.querySelectorAll('.gallery-filter-list [data-gallery-filter]');
  const galleryItems = document.querySelectorAll('.gallery-item[data-category]');
  galleryFilters.forEach((filter) => {
    filter.addEventListener('click', (event) => {
      event.preventDefault();
      const category = filter.dataset.galleryFilter;
      galleryFilters.forEach((item) => item.classList.toggle('active', item === filter));
      galleryItems.forEach((item) => {
        item.hidden = category !== 'all' && item.dataset.category !== category;
      });
    });
  });

  const galleryGrid = document.querySelector('.gallery-grid');
  if (galleryGrid) {
    const galleryLinks = Array.from(galleryGrid.querySelectorAll('.gallery-item'));
    const lightbox = document.createElement('div');
    lightbox.className = 'gallery-lightbox';
    lightbox.setAttribute('role', 'dialog');
    lightbox.setAttribute('aria-modal', 'true');
    lightbox.setAttribute('aria-label', 'Photo viewer');
    lightbox.setAttribute('aria-hidden', 'true');
    lightbox.innerHTML = `
      <button class="gallery-lightbox-close" type="button" aria-label="Close photo viewer">&times;</button>
      <button class="gallery-lightbox-prev" type="button" aria-label="Previous photo">&#10094;</button>
      <img class="gallery-lightbox-image" alt="">
      <button class="gallery-lightbox-next" type="button" aria-label="Next photo">&#10095;</button>
      <span class="gallery-lightbox-count" aria-live="polite"></span>
    `;
    document.body.appendChild(lightbox);

    const lightboxImage = lightbox.querySelector('.gallery-lightbox-image');
    const counter = lightbox.querySelector('.gallery-lightbox-count');
    const closeButton = lightbox.querySelector('.gallery-lightbox-close');
    let currentIndex = 0;
    let returnFocus = null;

    function visiblePhotos() {
      return galleryLinks.filter((link) => !link.hidden);
    }

    function showPhoto(index) {
      const photos = visiblePhotos();
      if (!photos.length) return;
      currentIndex = (index + photos.length) % photos.length;
      const image = photos[currentIndex].querySelector('img');
      lightboxImage.src = image.currentSrc || image.src;
      lightboxImage.alt = image.alt || 'Gallery photo';
      counter.textContent = `${currentIndex + 1} / ${photos.length}`;
    }

    function closeLightbox() {
      lightbox.classList.remove('open');
      lightbox.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('gallery-lightbox-open');
      lightboxImage.removeAttribute('src');
      if (returnFocus) returnFocus.focus();
    }

    galleryLinks.forEach((link) => {
      link.addEventListener('click', (event) => {
        event.preventDefault();
        const photos = visiblePhotos();
        currentIndex = photos.indexOf(link);
        returnFocus = link;
        showPhoto(currentIndex);
        lightbox.classList.add('open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.classList.add('gallery-lightbox-open');
        closeButton.focus();
      });
    });

    lightbox.querySelector('.gallery-lightbox-prev').addEventListener('click', () => showPhoto(currentIndex - 1));
    lightbox.querySelector('.gallery-lightbox-next').addEventListener('click', () => showPhoto(currentIndex + 1));
    closeButton.addEventListener('click', closeLightbox);
    let touchStartX = null;
    lightboxImage.addEventListener('pointerdown', (event) => {
      if (event.pointerType === 'touch') touchStartX = event.clientX;
    });
    lightboxImage.addEventListener('pointerup', (event) => {
      if (touchStartX === null) return;
      const swipeDistance = event.clientX - touchStartX;
      touchStartX = null;
      if (Math.abs(swipeDistance) < 48) return;
      showPhoto(currentIndex + (swipeDistance < 0 ? 1 : -1));
    });
    lightboxImage.addEventListener('pointercancel', () => { touchStartX = null; });
    lightbox.addEventListener('click', (event) => {
      if (event.target === lightbox) closeLightbox();
    });
    document.addEventListener('keydown', (event) => {
      if (!lightbox.classList.contains('open')) return;
      if (event.key === 'Escape') closeLightbox();
      if (event.key === 'ArrowLeft') showPhoto(currentIndex - 1);
      if (event.key === 'ArrowRight') showPhoto(currentIndex + 1);
    });
  }
