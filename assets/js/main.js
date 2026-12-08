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

    if (sections.length) {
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

  // Komponen pemotong foto profil 1:1 bersama (dipakai di register.php dan user/profil.php).
  const createAvatarCropper = (fotoEl, errorId, setErrorFn, options) => {
    const opts = options || {};
    const previewWrap = document.getElementById('fotoPreviewWrap');
    const previewImg = opts.previewImgEl || document.getElementById('fotoPreviewImg');
    const previewName = document.getElementById('fotoPreviewName');
    const previewClear = document.getElementById('fotoPreviewClear');
    const fotoReCropBtn = document.getElementById('fotoReCropBtn');

    const cropBackdrop = document.getElementById('cropModalBackdrop');
    const cropCanvas = document.getElementById('cropCanvas');
    const cropZoomRange = document.getElementById('cropZoomRange');
    const cropZoomValue = document.getElementById('cropZoomValue');
    const cropApplyBtn = document.getElementById('cropApplyBtn');
    const cropResetBtn = document.getElementById('cropResetBtn');
    const cropCancelBtn = document.getElementById('cropCancelBtn');
    const cropModalClose = document.getElementById('cropModalClose');

    let activePreviewUrl = null;
    let originalCropImg = null;
    let originalFileInfo = null;
    let hasAppliedCrop = false;
    let cropPendingNewFile = false;
    let cropLastTrigger = null;

    const cropState = {
      zoom: 1,
      offsetX: 0,
      offsetY: 0,
      dragging: false,
      pointerId: null,
      startX: 0,
      startY: 0,
      startOffsetX: 0,
      startOffsetY: 0,
    };

    const hidePhotoPreview = () => {
      if (activePreviewUrl) {
        URL.revokeObjectURL(activePreviewUrl);
        activePreviewUrl = null;
      }
      if (previewWrap) previewWrap.hidden = true;
      if (!opts.previewImgEl && previewImg) {
        previewImg.removeAttribute('src');
      }
      if (previewName) previewName.textContent = '';
      hasAppliedCrop = false;
      if (typeof opts.onCleared === 'function') opts.onCleared();
    };

    const showPhotoPreview = (blobOrFile, displayName) => {
      if (activePreviewUrl) URL.revokeObjectURL(activePreviewUrl);
      activePreviewUrl = URL.createObjectURL(blobOrFile);
      if (previewImg) {
        previewImg.src = activePreviewUrl;
        previewImg.hidden = false;
      }
      if (previewName) {
        previewName.textContent =
          displayName + ' (' + Math.max(1, Math.round(blobOrFile.size / 1024)) + ' KB)';
      }
      if (previewWrap) previewWrap.hidden = false;
    };

    const clampCropOffsets = () => {
      if (!originalCropImg || !cropCanvas) return;
      const size = cropCanvas.width;
      const baseScale = Math.max(size / originalCropImg.naturalWidth, size / originalCropImg.naturalHeight);
      const drawW = originalCropImg.naturalWidth * baseScale * cropState.zoom;
      const drawH = originalCropImg.naturalHeight * baseScale * cropState.zoom;
      const maxX = Math.max(0, (drawW - size) / 2);
      const maxY = Math.max(0, (drawH - size) / 2);
      cropState.offsetX = Math.max(-maxX, Math.min(maxX, cropState.offsetX));
      cropState.offsetY = Math.max(-maxY, Math.min(maxY, cropState.offsetY));
    };

    const drawCropCanvas = () => {
      if (!originalCropImg || !cropCanvas) return;
      const ctx = cropCanvas.getContext('2d');
      if (!ctx) return;

      clampCropOffsets();
      const size = cropCanvas.width;
      const baseScale = Math.max(size / originalCropImg.naturalWidth, size / originalCropImg.naturalHeight);
      const drawW = originalCropImg.naturalWidth * baseScale * cropState.zoom;
      const drawH = originalCropImg.naturalHeight * baseScale * cropState.zoom;
      const drawX = (size - drawW) / 2 + cropState.offsetX;
      const drawY = (size - drawH) / 2 + cropState.offsetY;

      ctx.clearRect(0, 0, size, size);
      ctx.drawImage(originalCropImg, drawX, drawY, drawW, drawH);

      ctx.save();
      ctx.fillStyle = 'rgba(28, 37, 54, 0.56)';
      ctx.beginPath();
      ctx.rect(0, 0, size, size);
      ctx.arc(size / 2, size / 2, size / 2 - 10, 0, Math.PI * 2, true);
      ctx.fill('evenodd');

      ctx.strokeStyle = '#FFFFFF';
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.arc(size / 2, size / 2, size / 2 - 10, 0, Math.PI * 2);
      ctx.stroke();
      ctx.restore();
    };

    const resetCropTransform = () => {
      cropState.zoom = 1;
      cropState.offsetX = 0;
      cropState.offsetY = 0;
      if (cropZoomRange) cropZoomRange.value = '1';
      if (cropZoomValue) cropZoomValue.textContent = '100%';
      drawCropCanvas();
    };

    const openCropModal = (isNewSelection, triggerEl) => {
      if (!cropBackdrop || !originalCropImg) return;
      cropPendingNewFile = isNewSelection;
      cropLastTrigger = triggerEl || document.activeElement;
      if (isNewSelection) {
        resetCropTransform();
      } else {
        drawCropCanvas();
      }
      cropBackdrop.hidden = false;
      document.body.style.overflow = 'hidden';
      document.dispatchEvent(new CustomEvent('np:modal-open'));
      if (cropApplyBtn) cropApplyBtn.focus();
    };

    const closeCropModal = (cancelled) => {
      if (!cropBackdrop || cropBackdrop.hidden) return;
      cropBackdrop.hidden = true;
      document.body.style.overflow = '';
      document.dispatchEvent(new CustomEvent('np:modal-close'));

      if (cancelled && cropPendingNewFile && !hasAppliedCrop) {
        if (fotoEl) fotoEl.value = '';
        originalCropImg = null;
        originalFileInfo = null;
        hidePhotoPreview();
      }

      if (cropLastTrigger && typeof cropLastTrigger.focus === 'function') {
        cropLastTrigger.focus();
      }
    };

    if (cropCanvas) {
      cropCanvas.addEventListener('pointerdown', (event) => {
        cropState.dragging = true;
        cropState.pointerId = event.pointerId;
        cropState.startX = event.clientX;
        cropState.startY = event.clientY;
        cropState.startOffsetX = cropState.offsetX;
        cropState.startOffsetY = cropState.offsetY;
        cropCanvas.setPointerCapture(event.pointerId);
      });

      cropCanvas.addEventListener('pointermove', (event) => {
        if (!cropState.dragging || event.pointerId !== cropState.pointerId) return;
        const rect = cropCanvas.getBoundingClientRect();
        const scaleRatio = rect.width > 0 ? cropCanvas.width / rect.width : 1;
        cropState.offsetX = cropState.startOffsetX + (event.clientX - cropState.startX) * scaleRatio;
        cropState.offsetY = cropState.startOffsetY + (event.clientY - cropState.startY) * scaleRatio;
        drawCropCanvas();
      });

      const stopDrag = (event) => {
        if (cropState.dragging && event.pointerId === cropState.pointerId) {
          cropState.dragging = false;
          cropState.pointerId = null;
        }
      };

      cropCanvas.addEventListener('pointerup', stopDrag);
      cropCanvas.addEventListener('pointercancel', stopDrag);

      cropCanvas.addEventListener('keydown', (event) => {
        const step = 10;
        if (event.key === 'ArrowLeft') {
          event.preventDefault();
          cropState.offsetX -= step;
          drawCropCanvas();
        } else if (event.key === 'ArrowRight') {
          event.preventDefault();
          cropState.offsetX += step;
          drawCropCanvas();
        } else if (event.key === 'ArrowUp') {
          event.preventDefault();
          cropState.offsetY -= step;
          drawCropCanvas();
        } else if (event.key === 'ArrowDown') {
          event.preventDefault();
          cropState.offsetY += step;
          drawCropCanvas();
        }
      });
    }

    if (cropZoomRange) {
      cropZoomRange.addEventListener('input', () => {
        cropState.zoom = parseFloat(cropZoomRange.value) || 1;
        if (cropZoomValue) cropZoomValue.textContent = Math.round(cropState.zoom * 100) + '%';
        drawCropCanvas();
      });
    }

    if (cropResetBtn) cropResetBtn.addEventListener('click', resetCropTransform);
    if (cropCancelBtn) cropCancelBtn.addEventListener('click', () => closeCropModal(true));
    if (cropModalClose) cropModalClose.addEventListener('click', () => closeCropModal(true));

    if (cropBackdrop) {
      cropBackdrop.addEventListener('click', (event) => {
        if (event.target === cropBackdrop) closeCropModal(true);
      });

      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !cropBackdrop.hidden) closeCropModal(true);
      });
    }

    if (cropApplyBtn) {
      cropApplyBtn.addEventListener('click', () => {
        if (!originalCropImg || !cropCanvas || !fotoEl) {
          closeCropModal(false);
          return;
        }

        const outSize = 400;
        const outCanvas = document.createElement('canvas');
        outCanvas.width = outSize;
        outCanvas.height = outSize;
        const outCtx = outCanvas.getContext('2d');
        if (!outCtx) {
          closeCropModal(false);
          return;
        }

        clampCropOffsets();
        const stageSize = cropCanvas.width;
        const factor = outSize / stageSize;
        const baseScale = Math.max(stageSize / originalCropImg.naturalWidth, stageSize / originalCropImg.naturalHeight);
        const drawW = originalCropImg.naturalWidth * baseScale * cropState.zoom * factor;
        const drawH = originalCropImg.naturalHeight * baseScale * cropState.zoom * factor;
        const drawX = (outSize - drawW) / 2 + cropState.offsetX * factor;
        const drawY = (outSize - drawH) / 2 + cropState.offsetY * factor;

        outCtx.fillStyle = '#FFFFFF';
        outCtx.fillRect(0, 0, outSize, outSize);
        outCtx.drawImage(originalCropImg, drawX, drawY, drawW, drawH);

        const mime = originalFileInfo && originalFileInfo.type === 'image/png' ? 'image/png' : 'image/jpeg';
        const ext = mime === 'image/png' ? '.png' : '.jpg';
        const baseName = originalFileInfo ? originalFileInfo.baseName : 'foto-profil';

        outCanvas.toBlob(
          (blob) => {
            if (!blob) {
              closeCropModal(true);
              return;
            }
            const croppedFile = new File([blob], baseName + ext, {
              type: mime,
              lastModified: Date.now(),
            });

            if (typeof DataTransfer !== 'undefined') {
              const dt = new DataTransfer();
              dt.items.add(croppedFile);
              fotoEl.files = dt.files;
            }

            hasAppliedCrop = true;
            setErrorFn(fotoEl, errorId, '');
            showPhotoPreview(croppedFile, croppedFile.name);
            if (typeof opts.onApplied === 'function') opts.onApplied(croppedFile);
            closeCropModal(false);
          },
          mime,
          0.9
        );
      });
    }

    if (fotoReCropBtn) {
      fotoReCropBtn.addEventListener('click', () => {
        if (originalCropImg) openCropModal(false, fotoReCropBtn);
      });
    }

    if (previewClear && fotoEl) {
      previewClear.addEventListener('click', () => {
        fotoEl.value = '';
        originalCropImg = null;
        originalFileInfo = null;
        hidePhotoPreview();
        setErrorFn(fotoEl, errorId, '');
      });
    }

    const validateFoto = (shouldOpenCropper = false) => {
      if (!fotoEl || !fotoEl.files || fotoEl.files.length === 0) {
        setErrorFn(fotoEl, errorId, '');
        hidePhotoPreview();
        originalCropImg = null;
        originalFileInfo = null;
        return true;
      }

      const file = fotoEl.files[0];
      const allowedTypes = ['image/jpeg', 'image/pjpeg', 'image/png'];
      const lowerName = (file.name || '').toLowerCase();
      const hasAllowedExt = lowerName.endsWith('.jpg') || lowerName.endsWith('.jpeg') || lowerName.endsWith('.png');
      const hasAllowedMime = file.type === '' || allowedTypes.includes(file.type);

      if (!hasAllowedMime || !hasAllowedExt) {
        hidePhotoPreview();
        originalCropImg = null;
        originalFileInfo = null;
        setErrorFn(fotoEl, errorId, 'Format foto harus JPG atau PNG (file PDF atau format lain ditolak).');
        return false;
      }

      if (file.size > 2 * 1024 * 1024) {
        hidePhotoPreview();
        originalCropImg = null;
        originalFileInfo = null;
        setErrorFn(fotoEl, errorId, 'Ukuran foto maksimal 2 MB.');
        return false;
      }

      setErrorFn(fotoEl, errorId, '');

      if (shouldOpenCropper && cropBackdrop && cropCanvas) {
        const tempUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
          URL.revokeObjectURL(tempUrl);
          originalCropImg = img;
          originalFileInfo = {
            type: file.type,
            baseName: (file.name || 'foto-profil').replace(/\.[^.]+$/, ''),
          };
          hasAppliedCrop = false;
          openCropModal(true, fotoEl);
        };
        img.onerror = () => {
          URL.revokeObjectURL(tempUrl);
          setErrorFn(fotoEl, errorId, 'File gambar tidak dapat dibaca. Pilih foto JPG atau PNG lain.');
        };
        img.src = tempUrl;
      } else if (!hasAppliedCrop) {
        showPhotoPreview(file, file.name);
      }

      return true;
    };

    if (fotoEl) {
      fotoEl.addEventListener('change', () => validateFoto(true));
    }

    return { validateFoto };
  };

  // Validasi sisi klien, preview foto, show/hide password, dan refresh captcha untuk Register (FR-07).
  const registerForm = document.getElementById('registerForm');
  const registerSubmitBtn = document.getElementById('registerSubmitBtn');
  if (registerForm && registerSubmitBtn) {
    const namaEl = document.getElementById('reg_nama');
    const usernameEl = document.getElementById('reg_username');
    const alamatEl = document.getElementById('reg_alamat');
    const telpEl = document.getElementById('reg_telp');
    const emailEl = document.getElementById('reg_email');
    const passEl = document.getElementById('reg_password');
    const passConfirmEl = document.getElementById('reg_password_confirm');
    const fotoEl = document.getElementById('reg_foto');
    const captchaEl = document.getElementById('reg_captcha');
    const captchaImg = document.getElementById('captchaImg');
    const captchaRefreshBtn = document.getElementById('captchaRefreshBtn');

    const setRegError = (input, errorId, message) => {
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

    const validateRegNama = () => {
      const val = (namaEl ? namaEl.value : '').trim();
      if (!val) {
        setRegError(namaEl, 'reg_nama_err', 'Nama wajib diisi.');
        return false;
      }
      if (!/^[\p{L}\s]{2,100}$/u.test(val)) {
        setRegError(namaEl, 'reg_nama_err', 'Nama hanya boleh berisi huruf dan spasi (2 sampai 100 karakter).');
        return false;
      }
      setRegError(namaEl, 'reg_nama_err', '');
      return true;
    };

    const validateRegUsername = () => {
      const val = (usernameEl ? usernameEl.value : '').trim();
      if (!val) {
        setRegError(usernameEl, 'reg_username_err', 'Username wajib diisi.');
        return false;
      }
      if (!/^[A-Za-z0-9_]{4,20}$/.test(val)) {
        setRegError(
          usernameEl,
          'reg_username_err',
          'Username harus 4 sampai 20 karakter (huruf, angka, atau underscore).'
        );
        return false;
      }
      setRegError(usernameEl, 'reg_username_err', '');
      return true;
    };

    const validateRegAlamat = () => {
      const val = (alamatEl ? alamatEl.value : '').trim();
      if (!val) {
        setRegError(alamatEl, 'reg_alamat_err', 'Kota / domisili wajib diisi.');
        return false;
      }
      if (val.length < 3) {
        setRegError(alamatEl, 'reg_alamat_err', 'Kota / domisili terlalu singkat, tulis minimal 3 karakter.');
        return false;
      }
      setRegError(alamatEl, 'reg_alamat_err', '');
      return true;
    };

    const validateRegTelp = () => {
      const val = (telpEl ? telpEl.value : '').trim().replace(/[\s-]+/g, '');
      if (!val) {
        setRegError(telpEl, 'reg_telp_err', 'Nomor telepon wajib diisi.');
        return false;
      }
      if (!/^(08|\+62)[0-9]{8,11}$/.test(val)) {
        setRegError(
          telpEl,
          'reg_telp_err',
          'Nomor telepon harus diawali 08 atau +62 dengan total 10 sampai 13 digit angka.'
        );
        return false;
      }
      setRegError(telpEl, 'reg_telp_err', '');
      return true;
    };

    const validateRegEmail = () => {
      const val = (emailEl ? emailEl.value : '').trim();
      if (!val) {
        setRegError(emailEl, 'reg_email_err', 'Email wajib diisi.');
        return false;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val) || val.length > 150) {
        setRegError(emailEl, 'reg_email_err', 'Format email tidak valid (contoh: nama@domain.com).');
        return false;
      }
      setRegError(emailEl, 'reg_email_err', '');
      return true;
    };

    const validateRegPassword = () => {
      const val = passEl ? passEl.value : '';
      if (!val) {
        setRegError(passEl, 'reg_password_err', 'Password wajib diisi.');
        return false;
      }
      if (val.length < 8) {
        setRegError(passEl, 'reg_password_err', 'Password minimal terdiri dari 8 karakter.');
        return false;
      }
      setRegError(passEl, 'reg_password_err', '');
      return true;
    };

    const validateRegPasswordConfirm = () => {
      const pass1 = passEl ? passEl.value : '';
      const pass2 = passConfirmEl ? passConfirmEl.value : '';
      if (!pass2) {
        setRegError(passConfirmEl, 'reg_password_confirm_err', 'Konfirmasi password wajib diisi.');
        return false;
      }
      if (pass1 !== pass2) {
        setRegError(passConfirmEl, 'reg_password_confirm_err', 'Konfirmasi password tidak sama dengan password.');
        return false;
      }
      setRegError(passConfirmEl, 'reg_password_confirm_err', '');
      return true;
    };

    const validateRegCaptcha = () => {
      const val = (captchaEl ? captchaEl.value : '').trim();
      if (!val) {
        setRegError(captchaEl, 'reg_captcha_err', 'Kode captcha wajib diisi.');
        return false;
      }
      if (val.length !== 5) {
        setRegError(captchaEl, 'reg_captcha_err', 'Masukkan 5 karakter kode captcha.');
        return false;
      }
      setRegError(captchaEl, 'reg_captcha_err', '');
      return true;
    };

    const regCropper = createAvatarCropper(fotoEl, 'reg_foto_err', setRegError);

    if (captchaRefreshBtn && captchaImg) {
      captchaRefreshBtn.addEventListener('click', () => {
        captchaImg.src = 'captcha.php?t=' + Date.now();
        if (captchaEl) {
          captchaEl.value = '';
          captchaEl.focus();
        }
        setRegError(captchaEl, 'reg_captcha_err', '');
      });
    }

    if (namaEl) namaEl.addEventListener('input', validateRegNama);
    if (usernameEl) usernameEl.addEventListener('input', validateRegUsername);
    if (alamatEl) alamatEl.addEventListener('input', validateRegAlamat);
    if (telpEl) telpEl.addEventListener('input', validateRegTelp);
    if (emailEl) emailEl.addEventListener('input', validateRegEmail);
    if (passEl) {
      passEl.addEventListener('input', () => {
        validateRegPassword();
        if (passConfirmEl && passConfirmEl.value) {
          validateRegPasswordConfirm();
        }
      });
    }
    if (passConfirmEl) passConfirmEl.addEventListener('input', validateRegPasswordConfirm);
    if (captchaEl) captchaEl.addEventListener('input', validateRegCaptcha);

    window.addEventListener('pageshow', () => {
      registerSubmitBtn.disabled = false;
      registerSubmitBtn.removeAttribute('aria-busy');
      registerSubmitBtn.textContent = 'Daftar Akun';
    });

    registerForm.addEventListener('submit', (event) => {
      const checks = [
        { ok: validateRegNama(), el: namaEl },
        { ok: validateRegUsername(), el: usernameEl },
        { ok: validateRegAlamat(), el: alamatEl },
        { ok: validateRegTelp(), el: telpEl },
        { ok: validateRegEmail(), el: emailEl },
        { ok: validateRegPassword(), el: passEl },
        { ok: validateRegPasswordConfirm(), el: passConfirmEl },
        { ok: regCropper.validateFoto(false), el: fotoEl },
        { ok: validateRegCaptcha(), el: captchaEl },
      ];

      const firstBad = checks.find((item) => !item.ok);
      if (firstBad) {
        event.preventDefault();
        if (firstBad.el) {
          firstBad.el.focus();
        }
        return;
      }

      registerSubmitBtn.disabled = true;
      registerSubmitBtn.setAttribute('aria-busy', 'true');
      registerSubmitBtn.textContent = 'Mendaftarkan akun...';
    });
  }

  // Toggle tampil/sembunyikan password global (berlaku di register.php, login.php, dan ganti password).
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-toggle-password');
      const input = targetId ? document.getElementById(targetId) : null;
      if (!input) {
        return;
      }
      const reveal = input.type === 'password';
      input.type = reveal ? 'text' : 'password';
      btn.setAttribute('aria-pressed', String(reveal));
      btn.setAttribute(
        'aria-label',
        reveal
          ? btn.getAttribute('data-label-hide') || 'Sembunyikan password'
          : btn.getAttribute('data-label-show') || 'Tampilkan password'
      );

      const openIcon = btn.querySelector('.eye-icon--open');
      const closedIcon = btn.querySelector('.eye-icon--closed');
      if (openIcon) openIcon.toggleAttribute('hidden', !reveal);
      if (closedIcon) closedIcon.toggleAttribute('hidden', reveal);
    });
  });

  // Validasi sisi klien formulir Login (FR-08).
  const loginForm = document.getElementById('loginForm');
  const loginSubmitBtn = document.getElementById('loginSubmitBtn');
  if (loginForm && loginSubmitBtn) {
    const loginEmailEl = document.getElementById('login_email');
    const loginPassEl = document.getElementById('login_password');

    const setLoginError = (input, errorId, message) => {
      const errEl = document.getElementById(errorId);
      if (errEl) errEl.textContent = message;
      if (input) {
        input.classList.toggle('is-invalid', Boolean(message));
        if (message) {
          input.setAttribute('aria-invalid', 'true');
        } else {
          input.removeAttribute('aria-invalid');
        }
      }
    };

    const validateLoginEmail = () => {
      const val = (loginEmailEl ? loginEmailEl.value : '').trim();
      if (!val) {
        setLoginError(loginEmailEl, 'login_email_err', 'Email wajib diisi.');
        return false;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val)) {
        setLoginError(loginEmailEl, 'login_email_err', 'Masukkan alamat email yang valid.');
        return false;
      }
      setLoginError(loginEmailEl, 'login_email_err', '');
      return true;
    };

    const validateLoginPass = () => {
      const val = loginPassEl ? loginPassEl.value : '';
      if (!val) {
        setLoginError(loginPassEl, 'login_password_err', 'Password wajib diisi.');
        return false;
      }
      setLoginError(loginPassEl, 'login_password_err', '');
      return true;
    };

    if (loginEmailEl) loginEmailEl.addEventListener('input', validateLoginEmail);
    if (loginPassEl) loginPassEl.addEventListener('input', validateLoginPass);

    window.addEventListener('pageshow', () => {
      loginSubmitBtn.disabled = false;
      loginSubmitBtn.removeAttribute('aria-busy');
      loginSubmitBtn.textContent = 'Masuk';
    });

    loginForm.addEventListener('submit', (event) => {
      const okEmail = validateLoginEmail();
      const okPass = validateLoginPass();
      if (!okEmail || !okPass) {
        event.preventDefault();
        const firstBad = !okEmail ? loginEmailEl : loginPassEl;
        if (firstBad) firstBad.focus();
        return;
      }

      loginSubmitBtn.disabled = true;
      loginSubmitBtn.setAttribute('aria-busy', 'true');
      loginSubmitBtn.textContent = 'Memeriksa akun...';
    });
  }

  // Helper validasi field dan validasi file gambar JPG/PNG maksimal 2 MB untuk form User & Admin.
  const setFormFieldError = (input, errorId, message) => {
    const errEl = errorId ? document.getElementById(errorId) : null;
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

  const validateImageFile = (input, errorId, required) => {
    const files = input && input.files ? Array.from(input.files) : [];
    const maxFiles = Math.max(1, parseInt((input && input.getAttribute('data-max-files')) || '1', 10));

    if (!files.length) {
      if (required) {
        setFormFieldError(
          input,
          errorId,
          maxFiles > 1
            ? 'Foto makanan wajib diunggah (1 sampai ' + maxFiles + ' foto JPG/PNG, maksimal 2 MB per foto).'
            : 'Foto makanan wajib diunggah (JPG atau PNG, maksimal 2 MB).'
        );
        return false;
      }
      setFormFieldError(input, errorId, '');
      return true;
    }

    if (files.length > maxFiles) {
      setFormFieldError(input, errorId, 'Maksimal ' + maxFiles + ' foto dapat dipilih sekaligus.');
      return false;
    }

    const allowedTypes = ['image/jpeg', 'image/pjpeg', 'image/png'];
    for (const file of files) {
      const lowerName = (file.name || '').toLowerCase();
      const validExt = /\.(jpe?g|png)$/.test(lowerName);
      const validMime = file.type === '' || allowedTypes.includes(file.type);
      if (!validMime || !validExt) {
        setFormFieldError(input, errorId, 'Format "' + file.name + '" harus JPG atau PNG.');
        return false;
      }
      if (file.size > 2 * 1024 * 1024) {
        setFormFieldError(input, errorId, 'Ukuran "' + file.name + '" melebihi batas maksimal 2 MB.');
        return false;
      }
    }

    setFormFieldError(input, errorId, '');
    return true;
  };

  // Preview otomatis sebelum upload (mendukung tunggal maupun banyak foto sekaligus).
  document.querySelectorAll('input[type="file"][data-image-preview]').forEach((fileInput) => {
    const previewId = fileInput.getAttribute('data-image-preview');
    const previewBox = previewId ? document.getElementById(previewId) : null;
    const errId = (fileInput.getAttribute('aria-describedby') || '')
      .split(/\s+/)
      .find((id) => id.endsWith('_err'));

    let objectUrls = [];

    const clearUrls = () => {
      objectUrls.forEach((url) => URL.revokeObjectURL(url));
      objectUrls = [];
    };

    fileInput.addEventListener('change', () => {
      clearUrls();

      const files = fileInput.files ? Array.from(fileInput.files) : [];
      if (!files.length) {
        if (previewBox) {
          previewBox.hidden = true;
          if (previewBox.classList.contains('upload-preview-grid')) {
            previewBox.innerHTML = '';
          }
        }
        setFormFieldError(fileInput, errId, '');
        return;
      }

      if (!validateImageFile(fileInput, errId, false)) {
        if (previewBox) {
          previewBox.hidden = true;
          if (previewBox.classList.contains('upload-preview-grid')) {
            previewBox.innerHTML = '';
          }
        }
        return;
      }

      if (!previewBox) return;

      if (previewBox.classList.contains('upload-preview-grid')) {
        previewBox.innerHTML = '';
        files.forEach((file, idx) => {
          const url = URL.createObjectURL(file);
          objectUrls.push(url);

          const tile = document.createElement('div');
          tile.className = 'upload-preview-tile';

          const img = document.createElement('img');
          img.src = url;
          img.alt = 'Pratinjau ' + file.name;
          img.width = 110;
          img.height = 82;

          const caption = document.createElement('span');
          caption.className = 'upload-preview-tile-name';
          caption.textContent = (idx + 1) + '. ' + file.name + ' (' + Math.max(1, Math.round(file.size / 1024)) + ' KB)';

          tile.appendChild(img);
          tile.appendChild(caption);
          previewBox.appendChild(tile);
        });
        previewBox.hidden = false;
      } else {
        const img = previewBox.querySelector('img');
        const nameEl = previewBox.querySelector('.upload-preview-name');
        const url = URL.createObjectURL(files[0]);
        objectUrls.push(url);
        if (img) img.src = url;
        if (nameEl) nameEl.textContent = files[0].name;
        previewBox.hidden = false;
      }
    });
  });

  // Validasi form Edit Profil (FR-11).
  const profileEditForm = document.getElementById('profileEditForm');
  const profileSubmitBtn = document.getElementById('profileSubmitBtn');
  if (profileEditForm && profileSubmitBtn) {
    const namaEl = document.getElementById('prof_nama');
    const telpEl = document.getElementById('prof_telp');
    const alamatEl = document.getElementById('prof_alamat');
    const fotoEl = document.getElementById('prof_foto');
    const hapusFotoEl = document.getElementById('prof_hapus_foto');
    const avatarCurrent = document.getElementById('profileAvatarCurrent');
    const avatarFallback = document.getElementById('profileAvatarFallback');
    const originalAvatarSrc = avatarCurrent ? avatarCurrent.getAttribute('data-original-src') || '' : '';

    const avatarMenuToggle = document.getElementById('avatarMenuToggle');
    const avatarActionMenu = document.getElementById('avatarActionMenu');
    const avatarChooseBtn = document.getElementById('avatarChooseBtn');
    const avatarRemoveBtn = document.getElementById('avatarRemoveBtn');
    const avatarRemoveNotice = document.getElementById('avatarRemoveNotice');
    const avatarUndoRemoveBtn = document.getElementById('avatarUndoRemoveBtn');
    const avatarPickerWrap = avatarMenuToggle ? avatarMenuToggle.closest('.avatar-picker-wrap') : null;

    let hasStagedAvatar = false;

    const syncRemoveOptionVisibility = () => {
      if (!avatarRemoveBtn) return;
      const markedRemoved = Boolean(hapusFotoEl && hapusFotoEl.value === '1');
      const hasVisiblePhoto = hasStagedAvatar || (Boolean(originalAvatarSrc) && !markedRemoved);
      avatarRemoveBtn.hidden = !hasVisiblePhoto;
    };

    const closeAvatarMenu = () => {
      if (!avatarActionMenu || !avatarMenuToggle) return;
      avatarActionMenu.hidden = true;
      avatarMenuToggle.setAttribute('aria-expanded', 'false');
    };

    const openAvatarMenu = () => {
      if (!avatarActionMenu || !avatarMenuToggle) return;
      syncRemoveOptionVisibility();
      avatarActionMenu.hidden = false;
      avatarMenuToggle.setAttribute('aria-expanded', 'true');
      if (avatarChooseBtn) avatarChooseBtn.focus();
    };

    const restoreSavedAvatar = () => {
      hasStagedAvatar = false;
      const markedRemoved = Boolean(hapusFotoEl && hapusFotoEl.value === '1');
      if (avatarCurrent) {
        if (originalAvatarSrc && !markedRemoved) {
          avatarCurrent.src = originalAvatarSrc;
          avatarCurrent.hidden = false;
        } else {
          avatarCurrent.hidden = true;
        }
      }
      if (avatarFallback) {
        avatarFallback.hidden = Boolean(originalAvatarSrc && !markedRemoved);
      }
      if (avatarRemoveNotice) {
        avatarRemoveNotice.hidden = !(Boolean(originalAvatarSrc) && markedRemoved);
      }
      syncRemoveOptionVisibility();
    };

    const profileCropper = createAvatarCropper(fotoEl, 'prof_foto_err', setFormFieldError, {
      previewImgEl: avatarCurrent,
      onApplied: () => {
        hasStagedAvatar = true;
        if (hapusFotoEl) hapusFotoEl.value = '0';
        if (avatarRemoveNotice) avatarRemoveNotice.hidden = true;
        if (avatarFallback) avatarFallback.hidden = true;
        syncRemoveOptionVisibility();
      },
      onCleared: restoreSavedAvatar,
    });

    if (avatarMenuToggle && avatarActionMenu) {
      avatarMenuToggle.addEventListener('click', () => {
        if (avatarActionMenu.hidden) {
          openAvatarMenu();
        } else {
          closeAvatarMenu();
        }
      });

      document.addEventListener('click', (event) => {
        if (!avatarActionMenu.hidden && avatarPickerWrap && !avatarPickerWrap.contains(event.target)) {
          closeAvatarMenu();
        }
      });

      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !avatarActionMenu.hidden) {
          closeAvatarMenu();
          avatarMenuToggle.focus();
        }
      });
    }

    if (avatarChooseBtn && fotoEl) {
      avatarChooseBtn.addEventListener('click', () => {
        closeAvatarMenu();
        fotoEl.click();
      });
    }

    if (avatarRemoveBtn) {
      avatarRemoveBtn.addEventListener('click', () => {
        closeAvatarMenu();
        if (fotoEl) fotoEl.value = '';
        hasStagedAvatar = false;
        const previewWrap = document.getElementById('fotoPreviewWrap');
        if (previewWrap) previewWrap.hidden = true;
        if (hapusFotoEl) {
          hapusFotoEl.value = originalAvatarSrc ? '1' : '0';
        }
        setFormFieldError(fotoEl, 'prof_foto_err', '');
        restoreSavedAvatar();
      });
    }

    if (avatarUndoRemoveBtn) {
      avatarUndoRemoveBtn.addEventListener('click', () => {
        if (hapusFotoEl) hapusFotoEl.value = '0';
        restoreSavedAvatar();
      });
    }

    const checkNama = () => {
      const val = (namaEl ? namaEl.value : '').trim();
      if (!val) {
        setFormFieldError(namaEl, 'prof_nama_err', 'Nama lengkap wajib diisi.');
        return false;
      }
      if (!/^[\p{L}\s]{2,100}$/u.test(val)) {
        setFormFieldError(namaEl, 'prof_nama_err', 'Nama hanya boleh berisi huruf dan spasi (2 sampai 100 karakter).');
        return false;
      }
      setFormFieldError(namaEl, 'prof_nama_err', '');
      return true;
    };

    const checkTelp = () => {
      const val = (telpEl ? telpEl.value : '').trim().replace(/[\s-]+/g, '');
      if (!val) {
        setFormFieldError(telpEl, 'prof_telp_err', 'Nomor telepon wajib diisi.');
        return false;
      }
      if (!/^(08|\+62)[0-9]{8,11}$/.test(val)) {
        setFormFieldError(telpEl, 'prof_telp_err', 'Nomor telepon harus diawali 08 atau +62 dengan total 10 sampai 13 digit angka.');
        return false;
      }
      setFormFieldError(telpEl, 'prof_telp_err', '');
      return true;
    };

    const checkAlamat = () => {
      const val = (alamatEl ? alamatEl.value : '').trim();
      if (!val) {
        setFormFieldError(alamatEl, 'prof_alamat_err', 'Kota / domisili wajib diisi.');
        return false;
      }
      if (val.length < 3) {
        setFormFieldError(alamatEl, 'prof_alamat_err', 'Kota / domisili minimal terdiri dari 3 karakter.');
        return false;
      }
      setFormFieldError(alamatEl, 'prof_alamat_err', '');
      return true;
    };

    if (namaEl) namaEl.addEventListener('input', checkNama);
    if (telpEl) telpEl.addEventListener('input', checkTelp);
    if (alamatEl) alamatEl.addEventListener('input', checkAlamat);

    window.addEventListener('pageshow', () => {
      profileSubmitBtn.disabled = false;
      profileSubmitBtn.removeAttribute('aria-busy');
      profileSubmitBtn.textContent = 'Simpan Perubahan Profil';
    });

    profileEditForm.addEventListener('submit', (event) => {
      const checks = [
        [checkNama(), namaEl],
        [checkTelp(), telpEl],
        [checkAlamat(), alamatEl],
        [profileCropper.validateFoto(false), fotoEl],
      ];
      const firstFail = checks.find(([ok]) => !ok);
      if (firstFail) {
        event.preventDefault();
        if (firstFail[1]) firstFail[1].focus();
        return;
      }
      profileSubmitBtn.disabled = true;
      profileSubmitBtn.setAttribute('aria-busy', 'true');
      profileSubmitBtn.textContent = 'Menyimpan profil...';
    });
  }

  // Validasi form Ganti Password (FR-11).
  const passwordChangeForm = document.getElementById('passwordChangeForm');
  const passwordSubmitBtn = document.getElementById('passwordSubmitBtn');
  if (passwordChangeForm && passwordSubmitBtn) {
    const oldEl = document.getElementById('pw_lama');
    const newEl = document.getElementById('pw_baru');
    const confEl = document.getElementById('pw_konfirmasi');

    const checkOld = () => {
      if (!(oldEl ? oldEl.value : '')) {
        setFormFieldError(oldEl, 'pw_lama_err', 'Password lama wajib diisi.');
        return false;
      }
      setFormFieldError(oldEl, 'pw_lama_err', '');
      return true;
    };

    const checkNew = () => {
      const val = newEl ? newEl.value : '';
      if (!val) {
        setFormFieldError(newEl, 'pw_baru_err', 'Password baru wajib diisi.');
        return false;
      }
      if (val.length < 8) {
        setFormFieldError(newEl, 'pw_baru_err', 'Password baru minimal terdiri dari 8 karakter.');
        return false;
      }
      setFormFieldError(newEl, 'pw_baru_err', '');
      return true;
    };

    const checkConf = () => {
      const val = confEl ? confEl.value : '';
      if (!val) {
        setFormFieldError(confEl, 'pw_konfirmasi_err', 'Konfirmasi password baru wajib diisi.');
        return false;
      }
      if (val !== (newEl ? newEl.value : '')) {
        setFormFieldError(confEl, 'pw_konfirmasi_err', 'Konfirmasi password baru tidak sama dengan password baru.');
        return false;
      }
      setFormFieldError(confEl, 'pw_konfirmasi_err', '');
      return true;
    };

    if (oldEl) oldEl.addEventListener('input', checkOld);
    if (newEl) {
      newEl.addEventListener('input', () => {
        checkNew();
        if (confEl && confEl.value) checkConf();
      });
    }
    if (confEl) confEl.addEventListener('input', checkConf);

    window.addEventListener('pageshow', () => {
      passwordSubmitBtn.disabled = false;
      passwordSubmitBtn.removeAttribute('aria-busy');
      passwordSubmitBtn.textContent = 'Perbarui Password';
    });

    passwordChangeForm.addEventListener('submit', (event) => {
      const checks = [
        [checkOld(), oldEl],
        [checkNew(), newEl],
        [checkConf(), confEl],
      ];
      const firstFail = checks.find(([ok]) => !ok);
      if (firstFail) {
        event.preventDefault();
        if (firstFail[1]) firstFail[1].focus();
        return;
      }
      passwordSubmitBtn.disabled = true;
      passwordSubmitBtn.setAttribute('aria-busy', 'true');
      passwordSubmitBtn.textContent = 'Memperbarui password...';
    });
  }

  // Validasi form Galeri User (FR-12).
  const userGalleryForm = document.getElementById('userGalleryForm');
  const gallerySubmitBtn = document.getElementById('gallerySubmitBtn');
  if (userGalleryForm && gallerySubmitBtn) {
    const isCreate = userGalleryForm.getAttribute('data-mode') !== 'edit';
    const namaEl = document.getElementById('gal_nama');
    const daerahEl = document.getElementById('gal_daerah');
    const katEl = document.getElementById('gal_kategori');
    const fotoEl = document.getElementById('gal_foto');
    const defaultLabel = gallerySubmitBtn.textContent || 'Simpan';

    const checkGalNama = () => {
      const val = (namaEl ? namaEl.value : '').trim();
      if (!val) {
        setFormFieldError(namaEl, 'gal_nama_err', 'Nama makanan wajib diisi.');
        return false;
      }
      if (val.length < 2 || val.length > 150) {
        setFormFieldError(namaEl, 'gal_nama_err', 'Nama makanan harus 2 sampai 150 karakter.');
        return false;
      }
      setFormFieldError(namaEl, 'gal_nama_err', '');
      return true;
    };

    const checkGalDaerah = () => {
      if (!(daerahEl ? daerahEl.value : '').trim()) {
        setFormFieldError(daerahEl, 'gal_daerah_err', 'Silakan pilih daerah asal.');
        return false;
      }
      setFormFieldError(daerahEl, 'gal_daerah_err', '');
      return true;
    };

    const checkGalKat = () => {
      if (!(katEl ? katEl.value : '').trim()) {
        setFormFieldError(katEl, 'gal_kategori_err', 'Silakan pilih jenis makanan.');
        return false;
      }
      setFormFieldError(katEl, 'gal_kategori_err', '');
      return true;
    };

    if (namaEl) namaEl.addEventListener('input', checkGalNama);
    if (daerahEl) daerahEl.addEventListener('change', checkGalDaerah);
    if (katEl) katEl.addEventListener('change', checkGalKat);

    window.addEventListener('pageshow', () => {
      gallerySubmitBtn.disabled = false;
      gallerySubmitBtn.removeAttribute('aria-busy');
      gallerySubmitBtn.textContent = defaultLabel;
    });

    userGalleryForm.addEventListener('submit', (event) => {
      const checks = [
        [checkGalNama(), namaEl],
        [checkGalDaerah(), daerahEl],
        [checkGalKat(), katEl],
        [validateImageFile(fotoEl, 'gal_foto_err', isCreate), fotoEl],
      ];
      const firstFail = checks.find(([ok]) => !ok);
      if (firstFail) {
        event.preventDefault();
        if (firstFail[1]) firstFail[1].focus();
        return;
      }
      gallerySubmitBtn.disabled = true;
      gallerySubmitBtn.setAttribute('aria-busy', 'true');
      gallerySubmitBtn.textContent = 'Menyimpan foto...';
    });
  }

  // Validasi form Artikel Resep User sesuai PRD Bagian 6.2 (FR-13).
  const userArticleForm = document.getElementById('userArticleForm');
  const articleSubmitBtn = document.getElementById('articleSubmitBtn');
  if (userArticleForm && articleSubmitBtn) {
    const judulEl = document.getElementById('art_judul');
    const daerahEl = document.getElementById('art_daerah');
    const katEl = document.getElementById('art_kategori');
    const asalEl = document.getElementById('art_asal_usul');
    const asalCountEl = document.getElementById('asalUsulCount');
    const naraEl = document.getElementById('art_narasumber');
    const porsiEl = document.getElementById('art_porsi');
    const waktuEl = document.getElementById('art_waktu');
    const bahanEl = document.getElementById('art_bahan');
    const langkahEl = document.getElementById('art_langkah');
    const gambarEl = document.getElementById('art_gambar');
    const defaultLabel = articleSubmitBtn.textContent || 'Simpan Resep';

    const nonEmptyLines = (text) =>
      String(text || '')
        .split(/\r\n|\r|\n/)
        .map((line) => line.trim())
        .filter(Boolean);

    const checkJudul = () => {
      const val = (judulEl ? judulEl.value : '').trim();
      if (!val) {
        setFormFieldError(judulEl, 'art_judul_err', 'Judul resep wajib diisi.');
        return false;
      }
      if (val.length > 150) {
        setFormFieldError(judulEl, 'art_judul_err', 'Judul resep maksimal 150 karakter.');
        return false;
      }
      setFormFieldError(judulEl, 'art_judul_err', '');
      return true;
    };

    const checkDaerah = () => {
      if (!(daerahEl ? daerahEl.value : '').trim()) {
        setFormFieldError(daerahEl, 'art_daerah_err', 'Silakan pilih daerah asal.');
        return false;
      }
      setFormFieldError(daerahEl, 'art_daerah_err', '');
      return true;
    };

    const checkKat = () => {
      if (!(katEl ? katEl.value : '').trim()) {
        setFormFieldError(katEl, 'art_kategori_err', 'Silakan pilih jenis makanan.');
        return false;
      }
      setFormFieldError(katEl, 'art_kategori_err', '');
      return true;
    };

    const checkAsal = () => {
      const val = (asalEl ? asalEl.value : '').trim();
      if (asalCountEl) {
        asalCountEl.textContent = String(val.length);
      }
      if (!val) {
        setFormFieldError(asalEl, 'art_asal_usul_err', 'Cerita asal-usul hidangan wajib diisi.');
        return false;
      }
      if (val.length < 100) {
        setFormFieldError(asalEl, 'art_asal_usul_err', 'Cerita asal-usul minimal 100 karakter (saat ini ' + val.length + ' karakter).');
        return false;
      }
      setFormFieldError(asalEl, 'art_asal_usul_err', '');
      return true;
    };

    const checkNarasumber = () => {
      const val = (naraEl ? naraEl.value : '').trim();
      if (!val) {
        setFormFieldError(naraEl, 'art_narasumber_err', 'Narasumber resep wajib diisi.');
        return false;
      }
      if (val.length > 150) {
        setFormFieldError(naraEl, 'art_narasumber_err', 'Narasumber maksimal 150 karakter.');
        return false;
      }
      setFormFieldError(naraEl, 'art_narasumber_err', '');
      return true;
    };

    const checkPositiveInt = (input, errId, label, maxVal) => {
      const raw = (input ? input.value : '').trim();
      const num = Number(raw);
      if (!raw || !Number.isInteger(num) || num < 1 || num > maxVal) {
        setFormFieldError(input, errId, label + ' harus berupa angka bulat positif (1 sampai ' + maxVal + ').');
        return false;
      }
      setFormFieldError(input, errId, '');
      return true;
    };

    const checkBahan = () => {
      if (nonEmptyLines(bahanEl ? bahanEl.value : '').length === 0) {
        setFormFieldError(bahanEl, 'art_bahan_err', 'Daftar bahan wajib diisi (minimal satu item per baris).');
        return false;
      }
      setFormFieldError(bahanEl, 'art_bahan_err', '');
      return true;
    };

    const checkLangkah = () => {
      if (nonEmptyLines(langkahEl ? langkahEl.value : '').length === 0) {
        setFormFieldError(langkahEl, 'art_langkah_err', 'Langkah memasak wajib diisi (minimal satu langkah per baris).');
        return false;
      }
      setFormFieldError(langkahEl, 'art_langkah_err', '');
      return true;
    };

    if (judulEl) judulEl.addEventListener('input', checkJudul);
    if (daerahEl) daerahEl.addEventListener('change', checkDaerah);
    if (katEl) katEl.addEventListener('change', checkKat);
    if (asalEl) asalEl.addEventListener('input', checkAsal);
    if (naraEl) naraEl.addEventListener('input', checkNarasumber);
    if (porsiEl) porsiEl.addEventListener('input', () => checkPositiveInt(porsiEl, 'art_porsi_err', 'Jumlah porsi', 200));
    if (waktuEl) waktuEl.addEventListener('input', () => checkPositiveInt(waktuEl, 'art_waktu_err', 'Waktu memasak', 1440));
    if (bahanEl) bahanEl.addEventListener('input', checkBahan);
    if (langkahEl) langkahEl.addEventListener('input', checkLangkah);

    window.addEventListener('pageshow', () => {
      articleSubmitBtn.disabled = false;
      articleSubmitBtn.removeAttribute('aria-busy');
      articleSubmitBtn.textContent = defaultLabel;
    });

    userArticleForm.addEventListener('submit', (event) => {
      const checks = [
        [checkJudul(), judulEl],
        [checkDaerah(), daerahEl],
        [checkKat(), katEl],
        [checkAsal(), asalEl],
        [checkNarasumber(), naraEl],
        [checkPositiveInt(porsiEl, 'art_porsi_err', 'Jumlah porsi', 200), porsiEl],
        [checkPositiveInt(waktuEl, 'art_waktu_err', 'Waktu memasak', 1440), waktuEl],
        [checkBahan(), bahanEl],
        [checkLangkah(), langkahEl],
        [validateImageFile(gambarEl, 'art_gambar_err', false), gambarEl],
      ];
      const firstFail = checks.find(([ok]) => !ok);
      if (firstFail) {
        event.preventDefault();
        if (firstFail[1]) firstFail[1].focus();
        return;
      }
      articleSubmitBtn.disabled = true;
      articleSubmitBtn.setAttribute('aria-busy', 'true');
      articleSubmitBtn.textContent = 'Menyimpan resep...';
    });
  }

  // Tombol tutup dan auto-hide 4,5 detik untuk seluruh banner alert sukses.
  document.querySelectorAll('.alert-banner--success').forEach((banner) => {
    const contentWrap = document.createElement('div');
    contentWrap.className = 'alert-banner-content';
    while (banner.firstChild) {
      contentWrap.appendChild(banner.firstChild);
    }

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'alert-close-btn';
    closeBtn.setAttribute('aria-label', 'Tutup pemberitahuan');
    closeBtn.innerHTML = '&times;';

    banner.classList.add('alert-banner--dismissible');
    banner.appendChild(contentWrap);
    banner.appendChild(closeBtn);

    let dismissTimer = null;
    let dismissed = false;

    const dismissBanner = () => {
      if (dismissed) return;
      dismissed = true;
      if (dismissTimer !== null) {
        window.clearTimeout(dismissTimer);
        dismissTimer = null;
      }
      banner.classList.add('is-dismissing');
      window.setTimeout(() => {
        banner.remove();
      }, 280);
    };

    const scheduleDismiss = () => {
      if (dismissed) return;
      if (dismissTimer !== null) window.clearTimeout(dismissTimer);
      dismissTimer = window.setTimeout(dismissBanner, 4500);
    };

    closeBtn.addEventListener('click', dismissBanner);
    banner.addEventListener('mouseenter', () => {
      if (dismissTimer !== null) {
        window.clearTimeout(dismissTimer);
        dismissTimer = null;
      }
    });
    banner.addEventListener('mouseleave', scheduleDismiss);
    banner.addEventListener('focusin', () => {
      if (dismissTimer !== null) {
        window.clearTimeout(dismissTimer);
        dismissTimer = null;
      }
    });
    banner.addEventListener('focusout', (event) => {
      if (!banner.contains(event.relatedTarget)) {
        scheduleDismiss();
      }
    });

    scheduleDismiss();
  });

  // Penghitung jumlah porsi otomatis untuk daftar bahan resep (FR-34).
  const portionScaler = document.querySelector('[data-portion-scaler]');
  if (portionScaler) {
    const basePortions = Math.max(1, parseInt(portionScaler.getAttribute('data-base-portions') || '1', 10));
    let currentPortions = basePortions;

    const decBtn = portionScaler.querySelector('[data-portion-dec]');
    const incBtn = portionScaler.querySelector('[data-portion-inc]');
    const resetBtn = portionScaler.querySelector('[data-portion-reset]');
    const outputEl = document.getElementById('portionCurrentVal');
    const specPorsiEl = document.getElementById('specPorsiValue');
    const ingredientNodes = Array.from(portionScaler.querySelectorAll('.ingredient-text[data-base-text]'));

    const formatQty = (value) => {
      const rounded = Math.round(value * 100) / 100;
      if (Math.abs(rounded - Math.round(rounded)) < 0.01) {
        return String(Math.round(rounded));
      }
      return rounded.toFixed(2).replace(/0+$/, '').replace(/\.$/, '').replace('.', ',');
    };

    const scaleIngredientText = (baseText, factor) => {
      if (Math.abs(factor - 1) < 0.0001) {
        return baseText;
      }

      // Tangani awalan kata "Setengah " (0,5) agar ikut terhitung otomatis.
      const normalized = baseText.replace(/^Setengah\b/i, '0,5');

      return normalized.replace(/(^|[\s(])(\d+\/\d+|\d+(?:[.,]\d+)?)(?=\s|$|[a-zA-Z])/g, (match, prefix, numToken) => {
        let numeric = 0;
        if (numToken.includes('/')) {
          const parts = numToken.split('/');
          const top = parseFloat(parts[0]);
          const bot = parseFloat(parts[1]);
          if (!bot || Number.isNaN(top) || Number.isNaN(bot)) return match;
          numeric = top / bot;
        } else {
          numeric = parseFloat(numToken.replace(',', '.'));
          if (Number.isNaN(numeric)) return match;
        }
        return prefix + formatQty(numeric * factor);
      });
    };

    const renderScaledPortions = () => {
      const factor = currentPortions / basePortions;
      if (outputEl) outputEl.textContent = String(currentPortions);
      if (specPorsiEl) specPorsiEl.textContent = currentPortions + ' porsi';
      if (decBtn) decBtn.disabled = currentPortions <= 1;
      if (incBtn) incBtn.disabled = currentPortions >= 100;
      if (resetBtn) resetBtn.hidden = currentPortions === basePortions;

      ingredientNodes.forEach((node) => {
        const baseText = node.getAttribute('data-base-text') || '';
        node.textContent = scaleIngredientText(baseText, factor);
      });
    };

    if (decBtn) {
      decBtn.addEventListener('click', () => {
        if (currentPortions > 1) {
          currentPortions -= 1;
          renderScaledPortions();
        }
      });
    }

    if (incBtn) {
      incBtn.addEventListener('click', () => {
        if (currentPortions < 100) {
          currentPortions += 1;
          renderScaledPortions();
        }
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        currentPortions = basePortions;
        renderScaledPortions();
      });
    }

    renderScaledPortions();
  }

  // Validasi form komentar dan rating pada Detail Artikel (FR-30).
  const commentForm = document.getElementById('commentForm');
  const commentSubmitBtn = document.getElementById('commentSubmitBtn');
  if (commentForm && commentSubmitBtn) {
    const textEl = document.getElementById('comment_text');

    const checkCommentText = () => {
      const val = (textEl ? textEl.value : '').trim();
      if (!val) {
        setFormFieldError(textEl, 'comment_text_err', 'Komentar wajib diisi.');
        return false;
      }
      if (val.length < 5) {
        setFormFieldError(textEl, 'comment_text_err', 'Komentar minimal terdiri dari 5 karakter.');
        return false;
      }
      setFormFieldError(textEl, 'comment_text_err', '');
      return true;
    };

    if (textEl) textEl.addEventListener('input', checkCommentText);

    window.addEventListener('pageshow', () => {
      commentSubmitBtn.disabled = false;
      commentSubmitBtn.removeAttribute('aria-busy');
      commentSubmitBtn.textContent = 'Kirim Ulasan';
    });

    commentForm.addEventListener('submit', (event) => {
      if (!checkCommentText()) {
        event.preventDefault();
        if (textEl) textEl.focus();
        return;
      }
      commentSubmitBtn.disabled = true;
      commentSubmitBtn.setAttribute('aria-busy', 'true');
      commentSubmitBtn.textContent = 'Mengirim ulasan...';
    });
  }

  // Konfirmasi hapus menggunakan SweetAlert2 dengan fallback aman jika CDN tidak aktif (FR-14).
  document.querySelectorAll('form[data-confirm-delete]').forEach((delForm) => {
    delForm.addEventListener('submit', (event) => {
      if (delForm.dataset.confirmed === 'true') {
        return;
      }
      event.preventDefault();
      const message = delForm.getAttribute('data-confirm-delete') || 'Yakin ingin menghapus data ini?';

      if (typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
        window.Swal.fire({
          title: 'Konfirmasi Hapus',
          text: message,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Ya, Hapus',
          cancelButtonText: 'Batal',
          confirmButtonColor: '#B33A2B',
          cancelButtonColor: '#1C2536',
          reverseButtons: true,
        }).then((result) => {
          if (result.isConfirmed) {
            delForm.dataset.confirmed = 'true';
            HTMLFormElement.prototype.submit.call(delForm);
          }
        });
      } else if (window.confirm(message)) {
        delForm.dataset.confirmed = 'true';
        HTMLFormElement.prototype.submit.call(delForm);
      }
    });
  });

  // Konfirmasi sebelum keluar akun menggunakan SweetAlert2 dengan fallback aman.
  document.querySelectorAll('a[data-confirm-logout]').forEach((logoutLink) => {
    logoutLink.addEventListener('click', (event) => {
      event.preventDefault();
      const targetHref = logoutLink.getAttribute('href');
      if (!targetHref) {
        return;
      }
      const message = logoutLink.getAttribute('data-confirm-logout') || 'Yakin ingin keluar dari akun Anda?';

      if (typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
        window.Swal.fire({
          title: 'Keluar dari Akun?',
          text: message,
          icon: 'question',
          showCancelButton: true,
          confirmButtonText: 'Ya, Keluar',
          cancelButtonText: 'Batal',
          confirmButtonColor: '#9A492B',
          cancelButtonColor: '#1C2536',
          reverseButtons: true,
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.href = targetHref;
          }
        });
      } else if (window.confirm(message)) {
        window.location.href = targetHref;
      }
    });
  });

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
        const images =
          Array.isArray(data.images) && data.images.length
            ? data.images
            : data.imageUrl
            ? [data.imageUrl]
            : [];

        let mediaHtml = '';
        if (images.length > 0) {
          const thumbsHtml =
            images.length > 1
              ? '<div class="recipe-thumbs-strip" role="tablist" aria-label="Pilih foto album">' +
                images
                  .map(
                    (url, idx) =>
                      '<button type="button" class="recipe-thumb-btn' +
                      (idx === 0 ? ' is-active' : '') +
                      '" data-modal-thumb="' +
                      idx +
                      '" aria-label="Foto ' +
                      (idx + 1) +
                      '" aria-current="' +
                      (idx === 0 ? 'true' : 'false') +
                      '"><img src="' +
                      escapeHtml(url) +
                      '" alt="" width="84" height="58"></button>'
                  )
                  .join('') +
                '</div>'
              : '';

          const navHtml =
            images.length > 1
              ? '<button type="button" class="np-slider-arrow np-slider-arrow--prev" data-modal-prev aria-label="Foto sebelumnya">' +
                '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button>' +
                '<button type="button" class="np-slider-arrow np-slider-arrow--next" data-modal-next aria-label="Foto berikutnya">' +
                '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button>'
              : '';

          mediaHtml =
            '<div class="np-slider-stage">' +
            '<div class="dish-media dish-media--square"><img id="modalGalleryMainImg" src="' +
            escapeHtml(images[0]) +
            '" alt="' +
            escapeHtml(data.nama) +
            '" width="680" height="510"></div>' +
            navHtml +
            '</div>' +
            thumbsHtml;
        } else {
          mediaHtml =
            '<div class="dish-media dish-media--square"><div class="dish-media-placeholder">' +
            '<span class="placeholder-region">' + escapeHtml(data.daerah) + '</span>' +
            '<div><p class="placeholder-dish">' + escapeHtml(data.nama) + '</p>' +
            '<p class="placeholder-note">Foto belum diunggah ke folder uploads/gallery</p></div>' +
            '</div></div>';
        }

        const html =
          mediaHtml +
          '<div class="tag-row" style="margin-top:1rem;">' +
          '<span class="region-badge">' + escapeHtml(data.daerah) + '</span>' +
          '<span class="category-tag">' + escapeHtml(data.kategori) + '</span>' +
          (images.length > 1 ? '<span class="category-tag">' + images.length + ' foto</span>' : '') +
          '</div>' +
          '<p style="margin-top:0.75rem;">' + escapeHtml(data.deskripsi) + '</p>' +
          '<p class="meta-line" style="margin-bottom:0;">' +
          '<span><strong>Kontributor:</strong> ' + escapeHtml(data.penulis) + '</span>' +
          '<span><strong>Diunggah:</strong> ' + escapeHtml(data.tanggal) + '</span>' +
          '</p>';

        openModal(data.nama || 'Foto Galeri', html, button);

        if (images.length > 1) {
          let activeIdx = 0;
          const mainImg = modalBody.querySelector('#modalGalleryMainImg');
          const thumbBtns = Array.from(modalBody.querySelectorAll('[data-modal-thumb]'));
          const prevBtn = modalBody.querySelector('[data-modal-prev]');
          const nextBtn = modalBody.querySelector('[data-modal-next]');

          const showIdx = (idx) => {
            activeIdx = ((idx % images.length) + images.length) % images.length;
            if (mainImg) mainImg.src = images[activeIdx];
            thumbBtns.forEach((btn, i) => {
              const isAct = i === activeIdx;
              btn.classList.toggle('is-active', isAct);
              btn.setAttribute('aria-current', isAct ? 'true' : 'false');
            });
          };

          thumbBtns.forEach((btn, i) => btn.addEventListener('click', () => showIdx(i)));
          if (prevBtn) prevBtn.addEventListener('click', () => showIdx(activeIdx - 1));
          if (nextBtn) nextBtn.addEventListener('click', () => showIdx(activeIdx + 1));
        }
      } catch (err) {
        openModal('Gagal Memuat Foto', '<p>Data foto galeri tidak dapat dibaca saat ini.</p>', button);
      }
    });
  });
})();
