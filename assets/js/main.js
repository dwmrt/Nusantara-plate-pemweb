'use strict';

(function () {
  const navToggle = document.getElementById('navToggle');
  const primaryNav = document.getElementById('primaryNav');

  if (navToggle && primaryNav) {
    const closeNav = () => {
      primaryNav.classList.remove('is-open');
      navToggle.setAttribute('aria-expanded', 'false');
    };

    navToggle.addEventListener('click', () => {
      const expanded = navToggle.getAttribute('aria-expanded') === 'true';
      primaryNav.classList.toggle('is-open', !expanded);
      navToggle.setAttribute('aria-expanded', String(!expanded));
    });

    primaryNav.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', closeNav);
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && primaryNav.classList.contains('is-open')) {
        closeNav();
        navToggle.focus();
      }
    });
  }

  // Tangani form pencarian agar tidak pernah membekukan tombol saat filter tidak berubah.
  const searchForm = document.getElementById('berandaSearchForm');
  const searchBtn = document.getElementById('berandaSearchBtn');
  if (searchForm && searchBtn) {
    const resetSearchBtn = () => {
      searchBtn.disabled = false;
      searchBtn.removeAttribute('aria-busy');
      searchBtn.textContent = 'Cari Resep';
    };

    window.addEventListener('pageshow', resetSearchBtn);

    searchForm.addEventListener('submit', (event) => {
      const formData = new FormData(searchForm);
      const nextParams = new URLSearchParams();
      ['q', 'daerah', 'kategori'].forEach((key) => {
        const val = String(formData.get(key) || '').trim();
        if (val !== '') {
          nextParams.set(key, val);
        }
      });

      const currentParams = new URLSearchParams(window.location.search);
      const isSameFilter = ['q', 'daerah', 'kategori'].every(
        (key) => (currentParams.get(key) || '').trim() === (nextParams.get(key) || '')
      );

      event.preventDefault();

      if (isSameFilter) {
        const target = document.getElementById('resep-terbaru');
        if (target) {
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        document.dispatchEvent(new CustomEvent('np:nav-target', { detail: { id: 'resep-terbaru' } }));
        return;
      }

      searchBtn.disabled = true;
      searchBtn.setAttribute('aria-busy', 'true');
      searchBtn.textContent = 'Memuat resep...';

      const queryString = nextParams.toString();
      const targetUrl = 'index.php' + (queryString ? '?' + queryString : '') + '#resep-terbaru';
      window.location.assign(targetUrl);
    });
  }

  // Sinkronkan class aktif navbar berdasarkan klik menu, hash URL, dan posisi scroll.
  const navLinks = Array.from(document.querySelectorAll('#primaryNav .nav-link-item[href*="#"]'));
  if (navLinks.length) {
    const sections = [];
    const linkById = new Map();

    navLinks.forEach((link) => {
      const href = link.getAttribute('href') || '';
      const hashIndex = href.indexOf('#');
      if (hashIndex === -1) {
        return;
      }
      const id = href.slice(hashIndex + 1);
      const section = id ? document.getElementById(id) : null;
      if (section) {
        sections.push({ id, el: section });
        linkById.set(id, link);
      }
    });

    const setActiveNav = (activeId) => {
      if (!activeId || !linkById.has(activeId)) {
        return;
      }
      navLinks.forEach((link) => {
        const isMatch = link === linkById.get(activeId);
        link.classList.toggle('is-active', isMatch);
        if (isMatch) {
          link.setAttribute('aria-current', 'location');
        } else {
          link.removeAttribute('aria-current');
        }
      });
    };

    let clickLockUntil = 0;

    const syncFromScroll = () => {
      if (Date.now() < clickLockUntil || !sections.length) {
        return;
      }

      const scrollBottom = window.scrollY + window.innerHeight;
      const docHeight = document.documentElement.scrollHeight;
      if (scrollBottom >= docHeight - 24) {
        setActiveNav(sections[sections.length - 1].id);
        return;
      }

      const probeY = window.scrollY + 120;
      let currentId = sections[0].id;

      for (const item of sections) {
        const top = item.el.getBoundingClientRect().top + window.scrollY;
        if (top <= probeY) {
          currentId = item.id;
        }
      }

      setActiveNav(currentId);
    };

    const syncFromHash = () => {
      const hashId = window.location.hash.replace(/^#/, '');
      if (hashId && linkById.has(hashId)) {
        clickLockUntil = Date.now() + 700;
        setActiveNav(hashId);
        return true;
      }
      return false;
    };

    navLinks.forEach((link) => {
      link.addEventListener('click', () => {
        const href = link.getAttribute('href') || '';
        const hashIndex = href.indexOf('#');
        const id = hashIndex !== -1 ? href.slice(hashIndex + 1) : '';
        if (id && linkById.has(id)) {
          clickLockUntil = Date.now() + 950;
          setActiveNav(id);
        }
      });
    });

    document.addEventListener('np:nav-target', (event) => {
      const id = event.detail && event.detail.id;
      if (id && linkById.has(id)) {
        clickLockUntil = Date.now() + 950;
        setActiveNav(id);
      }
    });

    let scrollTicking = false;
    window.addEventListener(
      'scroll',
      () => {
        if (scrollTicking) {
          return;
        }
        scrollTicking = true;
        window.requestAnimationFrame(() => {
          syncFromScroll();
          scrollTicking = false;
        });
      },
      { passive: true }
    );

    window.addEventListener('hashchange', syncFromHash);

    if (!syncFromHash()) {
      syncFromScroll();
    }
  }

  // Validasi sisi klien formulir Contact Us sebelum dikirim ke server (FR-06).
  const contactForm = document.getElementById('contactForm');
  const contactSubmitBtn = document.getElementById('contactSubmitBtn');
  if (contactForm && contactSubmitBtn) {
    const namaInput = document.getElementById('contact_nama');
    const emailInput = document.getElementById('contact_email');
    const pesanInput = document.getElementById('contact_pesan');

    const setFieldError = (input, errorId, message) => {
      const errEl = document.getElementById(errorId);
      if (errEl) {
        errEl.textContent = message;
      }
      if (input) {
        input.classList.toggle('is-invalid', Boolean(message));
        if (message) {
          input.setAttribute('aria-invalid', 'true');
        } else {
          input.removeAttribute('aria-invalid');
        }
      }
    };

    const validateNama = () => {
      const val = (namaInput ? namaInput.value : '').trim();
      if (!val) {
        setFieldError(namaInput, 'contact_nama_err', 'Nama wajib diisi.');
        return false;
      }
      if (!/^[\p{L}\s]{2,100}$/u.test(val)) {
        setFieldError(
          namaInput,
          'contact_nama_err',
          'Nama hanya boleh berisi huruf dan spasi (2 sampai 100 karakter).'
        );
        return false;
      }
      setFieldError(namaInput, 'contact_nama_err', '');
      return true;
    };

    const validateEmail = () => {
      const val = (emailInput ? emailInput.value : '').trim();
      if (!val) {
        setFieldError(emailInput, 'contact_email_err', 'Email wajib diisi.');
        return false;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val) || val.length > 150) {
        setFieldError(emailInput, 'contact_email_err', 'Masukkan alamat email yang valid.');
        return false;
      }
      setFieldError(emailInput, 'contact_email_err', '');
      return true;
    };

    const validatePesan = () => {
      const val = (pesanInput ? pesanInput.value : '').trim();
      if (!val) {
        setFieldError(pesanInput, 'contact_pesan_err', 'Pesan wajib diisi.');
        return false;
      }
      if (val.length < 10) {
        setFieldError(pesanInput, 'contact_pesan_err', 'Pesan minimal terdiri dari 10 karakter.');
        return false;
      }
      setFieldError(pesanInput, 'contact_pesan_err', '');
      return true;
    };

    if (namaInput) {
      namaInput.addEventListener('input', validateNama);
    }
    if (emailInput) {
      emailInput.addEventListener('input', validateEmail);
    }
    if (pesanInput) {
      pesanInput.addEventListener('input', validatePesan);
    }

    contactForm.addEventListener('submit', (event) => {
      const okNama = validateNama();
      const okEmail = validateEmail();
      const okPesan = validatePesan();

      if (!okNama || !okEmail || !okPesan) {
        event.preventDefault();
        const firstInvalid = !okNama ? namaInput : !okEmail ? emailInput : pesanInput;
        if (firstInvalid) {
          firstInvalid.focus();
        }
        return;
      }

      contactSubmitBtn.disabled = true;
      contactSubmitBtn.setAttribute('aria-busy', 'true');
      contactSubmitBtn.textContent = 'Mengirim pesan...';
    });
  }

  // Animasi fade-in ringan per section via IntersectionObserver saat di-scroll.
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const revealSections = Array.from(document.querySelectorAll('[data-reveal-section]'));
  if (!reducedMotion && revealSections.length && 'IntersectionObserver' in window) {
    const sectionObserver = new IntersectionObserver(
      (entries, obs) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            obs.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.08, rootMargin: '0px 0px -40px 0px' }
    );

    revealSections.forEach((section) => {
      section.classList.add('is-reveal-ready');
      sectionObserver.observe(section);
    });
  }

  // Slider otomatis Vanilla JS (4,5 detik, pause on hover/fokus, panah, dan indikator titik).
  document.querySelectorAll('[data-np-slider]').forEach((sliderEl) => {
    const track = sliderEl.querySelector('.np-slider-track');
    const slides = Array.from(sliderEl.querySelectorAll('.np-slide'));
    const prevBtn = sliderEl.querySelector('[data-slider-prev]');
    const nextBtn = sliderEl.querySelector('[data-slider-next]');
    const dots = Array.from(sliderEl.querySelectorAll('[data-slider-dot]'));

    if (!track || slides.length <= 1) {
      return;
    }

    const intervalMs = Math.max(2000, parseInt(sliderEl.getAttribute('data-interval') || '4500', 10));
    let currentIndex = 0;
    let timerId = null;
    let isHovered = false;
    let isFocused = false;
    let isModalOpen = false;

    const goToSlide = (targetIndex) => {
      const total = slides.length;
      currentIndex = ((targetIndex % total) + total) % total;
      track.style.transform = 'translateX(-' + currentIndex * 100 + '%)';

      dots.forEach((dot, idx) => {
        const active = idx === currentIndex;
        dot.classList.toggle('is-active', active);
        dot.setAttribute('aria-current', active ? 'true' : 'false');
      });
    };

    const stopTimer = () => {
      if (timerId !== null) {
        window.clearInterval(timerId);
        timerId = null;
      }
    };

    const startTimer = () => {
      stopTimer();
      if (reducedMotion || isHovered || isFocused || isModalOpen || document.hidden) {
        return;
      }
      timerId = window.setInterval(() => {
        goToSlide(currentIndex + 1);
      }, intervalMs);
    };

    if (prevBtn) {
      prevBtn.addEventListener('click', () => {
        goToSlide(currentIndex - 1);
        startTimer();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', () => {
        goToSlide(currentIndex + 1);
        startTimer();
      });
    }

    dots.forEach((dot, idx) => {
      dot.addEventListener('click', () => {
        goToSlide(idx);
        startTimer();
      });
    });

    sliderEl.addEventListener('mouseenter', () => {
      isHovered = true;
      stopTimer();
    });

    sliderEl.addEventListener('mouseleave', () => {
      isHovered = false;
      startTimer();
    });

    sliderEl.addEventListener('focusin', () => {
      isFocused = true;
      stopTimer();
    });

    sliderEl.addEventListener('focusout', (event) => {
      if (!sliderEl.contains(event.relatedTarget)) {
        isFocused = false;
        startTimer();
      }
    });

    sliderEl.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowLeft') {
        event.preventDefault();
        goToSlide(currentIndex - 1);
        startTimer();
      } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        goToSlide(currentIndex + 1);
        startTimer();
      }
    });

    document.addEventListener('np:modal-open', () => {
      isModalOpen = true;
      stopTimer();
    });

    document.addEventListener('np:modal-close', () => {
      isModalOpen = false;
      startTimer();
    });

    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        stopTimer();
      } else {
        startTimer();
      }
    });

    goToSlide(0);
    startTimer();
  });

  // Modal pratinjau resep dan galeri yang dapat ditutup dengan tombol, backdrop, atau Escape.
  const modalBackdrop = document.getElementById('detailModalBackdrop');
  const modalTitle = document.getElementById('detailModalTitle');
  const modalBody = document.getElementById('detailModalBody');
  const modalCloseBtn = document.getElementById('detailModalClose');

  if (!modalBackdrop || !modalTitle || !modalBody || !modalCloseBtn) {
    return;
  }

  let lastTrigger = null;

  const escapeHtml = (value) => {
    const div = document.createElement('div');
    div.textContent = value == null ? '' : String(value);
    return div.innerHTML;
  };

  const openModal = (title, htmlContent, triggerEl) => {
    lastTrigger = triggerEl || document.activeElement;
    modalTitle.textContent = title;
    modalBody.innerHTML = htmlContent;
    modalBackdrop.hidden = false;
    document.body.style.overflow = 'hidden';
    document.dispatchEvent(new CustomEvent('np:modal-open'));
    modalCloseBtn.focus();
  };

  const closeModal = () => {
    modalBackdrop.hidden = true;
    document.body.style.overflow = '';
    document.dispatchEvent(new CustomEvent('np:modal-close'));
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  };

  modalCloseBtn.addEventListener('click', closeModal);

  modalBackdrop.addEventListener('click', (event) => {
    if (event.target === modalBackdrop) {
      closeModal();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !modalBackdrop.hidden) {
      closeModal();
    }
  });

  document.querySelectorAll('[data-recipe-trigger]').forEach((button) => {
    button.addEventListener('click', () => {
      const payloadId = button.getAttribute('data-recipe-trigger');
      const scriptEl = payloadId ? document.getElementById(payloadId) : null;
      if (!scriptEl) {
        return;
      }

      try {
        const data = JSON.parse(scriptEl.textContent || '{}');
        const bahanItems = (data.bahan || [])
          .map((item) => '<li>' + escapeHtml(item) + '</li>')
          .join('');
        const langkahItems = (data.langkah || [])
          .map((step) => '<li>' + escapeHtml(step) + '</li>')
          .join('');

        const mediaHtml = data.imageUrl
          ? '<div class="dish-media"><img src="' +
            escapeHtml(data.imageUrl) +
            '" alt="' +
            escapeHtml(data.judul) +
            '" width="680" height="425"></div>'
          : '<div class="dish-media"><div class="dish-media-placeholder">' +
            '<span class="placeholder-region">' + escapeHtml(data.daerah) + '</span>' +
            '<div><p class="placeholder-dish">' + escapeHtml(data.judul) + '</p>' +
            '<p class="placeholder-note">Foto belum diunggah ke folder uploads/articles</p></div>' +
            '</div></div>';

        const html =
          mediaHtml +
          '<div class="tag-row" style="margin-top:1rem;">' +
          '<span class="region-badge">' + escapeHtml(data.daerah) + '</span>' +
          '<span class="category-tag">' + escapeHtml(data.kategori) + '</span>' +
          '</div>' +
          '<div class="recipe-specs">' +
          '<div><span class="spec-label">Porsi</span><span class="spec-value">' + escapeHtml(data.porsi) + ' porsi</span></div>' +
          '<div><span class="spec-label">Waktu Masak</span><span class="spec-value">' + escapeHtml(data.waktu) + '</span></div>' +
          '<div><span class="spec-label">Kesulitan</span><span class="spec-value">' + escapeHtml(data.kesulitan) + '</span></div>' +
          '<div><span class="spec-label">Dilihat</span><span class="spec-value">' + escapeHtml(data.views) + ' kali</span></div>' +
          '</div>' +
          '<h3 class="modal-section-heading">Cerita Asal-Usul</h3>' +
          '<p>' + escapeHtml(data.asalUsul) + '</p>' +
          '<h3 class="modal-section-heading">Daftar Bahan</h3>' +
          '<ul class="modal-list">' + bahanItems + '</ul>' +
          '<h3 class="modal-section-heading">Langkah Memasak</h3>' +
          '<ol class="modal-list">' + langkahItems + '</ol>' +
          '<p class="meta-line" style="margin-top:1.25rem;margin-bottom:0;">' +
          '<span><strong>Narasumber:</strong> ' + escapeHtml(data.narasumber) + '</span>' +
          '<span><strong>Ditulis oleh:</strong> ' + escapeHtml(data.penulis) + '</span>' +
          '<span><strong>Tanggal:</strong> ' + escapeHtml(data.tanggal) + '</span>' +
          '</p>';

        openModal(data.judul || 'Detail Resep', html, button);
      } catch (err) {
        openModal('Gagal Memuat Resep', '<p>Data resep tidak dapat dibaca saat ini.</p>', button);
      }
    });
  });

  document.querySelectorAll('[data-gallery-trigger]').forEach((button) => {
    button.addEventListener('click', () => {
      const payloadId = button.getAttribute('data-gallery-trigger');
      const scriptEl = payloadId ? document.getElementById(payloadId) : null;
      if (!scriptEl) {
        return;
      }

      try {
        const data = JSON.parse(scriptEl.textContent || '{}');
        const mediaHtml = data.imageUrl
          ? '<div class="dish-media dish-media--square"><img src="' +
            escapeHtml(data.imageUrl) +
            '" alt="' +
            escapeHtml(data.nama) +
            '" width="680" height="510"></div>'
          : '<div class="dish-media dish-media--square"><div class="dish-media-placeholder">' +
            '<span class="placeholder-region">' + escapeHtml(data.daerah) + '</span>' +
            '<div><p class="placeholder-dish">' + escapeHtml(data.nama) + '</p>' +
            '<p class="placeholder-note">Foto belum diunggah ke folder uploads/gallery</p></div>' +
            '</div></div>';

        const html =
          mediaHtml +
          '<div class="tag-row" style="margin-top:1rem;">' +
          '<span class="region-badge">' + escapeHtml(data.daerah) + '</span>' +
          '<span class="category-tag">' + escapeHtml(data.kategori) + '</span>' +
          '</div>' +
          '<p style="margin-top:0.75rem;">' + escapeHtml(data.deskripsi) + '</p>' +
          '<p class="meta-line" style="margin-bottom:0;">' +
          '<span><strong>Kontributor:</strong> ' + escapeHtml(data.penulis) + '</span>' +
          '<span><strong>Diunggah:</strong> ' + escapeHtml(data.tanggal) + '</span>' +
          '</p>';

        openModal(data.nama || 'Foto Galeri', html, button);
      } catch (err) {
        openModal('Gagal Memuat Foto', '<p>Data foto galeri tidak dapat dibaca saat ini.</p>', button);
      }
    });
  });
})();
