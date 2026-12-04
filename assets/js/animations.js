const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function splitHeadingIntoWords(heading) {
  const rawText = (heading.textContent || '').trim().replace(/\s+/g, ' ');
  if (!rawText) {
    return [];
  }

  // Simpan teks utuh untuk screen reader agar tidak terbaca terpotong per kata.
  heading.setAttribute('aria-label', rawText);
  heading.textContent = '';

  const words = rawText.split(' ');
  const innerNodes = [];

  words.forEach((word, index) => {
    const mask = document.createElement('span');
    mask.className = 'word-mask';
    mask.setAttribute('aria-hidden', 'true');

    const inner = document.createElement('span');
    inner.className = 'word-inner';
    inner.textContent = word;

    mask.appendChild(inner);
    heading.appendChild(mask);
    innerNodes.push(inner);

    if (index < words.length - 1) {
      heading.appendChild(document.createTextNode(' '));
    }
  });

  return innerNodes;
}

function initLenisAndGsap() {
  const hasGsap = typeof window.gsap !== 'undefined' && typeof window.ScrollTrigger !== 'undefined';
  const hasLenis = typeof window.Lenis !== 'undefined';

  if (hasGsap) {
    window.gsap.registerPlugin(window.ScrollTrigger);
  }

  let lenis = null;

  if (hasLenis) {
    lenis = new window.Lenis({
      duration: 1.1,
      easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
      smoothWheel: true,
      touchMultiplier: 1.4,
    });

    if (hasGsap) {
      lenis.on('scroll', window.ScrollTrigger.update);
      window.gsap.ticker.add((time) => {
        lenis.raf(time * 1000);
      });
      window.gsap.ticker.lagSmoothing(0);
    } else {
      const raf = (time) => {
        lenis.raf(time);
        requestAnimationFrame(raf);
      };
      requestAnimationFrame(raf);
    }

    document.addEventListener('np:modal-open', () => lenis.stop());
    document.addEventListener('np:modal-close', () => lenis.start());

    const normalizePath = (pathname) => pathname.replace(/\/index\.php$/i, '/');

    document.querySelectorAll('a[href*="#"]').forEach((link) => {
      link.addEventListener('click', (event) => {
        const targetUrl = new URL(link.href, window.location.href);
        const sameOrigin = targetUrl.origin === window.location.origin;
        const samePath = normalizePath(targetUrl.pathname) === normalizePath(window.location.pathname);
        const sameSearch = targetUrl.search === window.location.search;

        // Bila query string berubah (misalnya Reset Filter menghapus ?q=...), biarkan browser memuat ulang halaman.
        if (!sameOrigin || !samePath || !sameSearch) {
          return;
        }

        const targetId = targetUrl.hash.replace(/^#/, '');
        const targetEl = targetId ? document.getElementById(targetId) : null;
        if (!targetEl) {
          return;
        }

        event.preventDefault();
        document.dispatchEvent(new CustomEvent('np:nav-target', { detail: { id: targetId } }));
        lenis.scrollTo(targetEl, { offset: -70 });
        if (history.replaceState) {
          history.replaceState(null, '', targetUrl.pathname + targetUrl.search + '#' + targetId);
        }
      });
    });
  }

  if (!hasGsap) {
    return;
  }

  document.querySelectorAll('[data-reveal-words]').forEach((heading) => {
    const mode = heading.getAttribute('data-reveal-words');
    const words = splitHeadingIntoWords(heading);
    if (!words.length) {
      return;
    }

    window.gsap.set(words, { yPercent: 105, opacity: 0 });

    if (mode === 'load') {
      window.gsap.to(words, {
        yPercent: 0,
        opacity: 1,
        duration: 0.65,
        stagger: 0.055,
        ease: 'power3.out',
        clearProps: 'transform',
      });
    } else {
      window.gsap.to(words, {
        yPercent: 0,
        opacity: 1,
        duration: 0.6,
        stagger: 0.05,
        ease: 'power3.out',
        clearProps: 'transform',
        scrollTrigger: {
          trigger: heading,
          start: 'top 88%',
          once: true,
        },
      });
    }
  });
}

async function initMotionCards() {
  const cards = Array.from(document.querySelectorAll('[data-motion-card]'));
  if (!cards.length) {
    return;
  }

  let motionApi;
  try {
    motionApi = await import('https://cdn.jsdelivr.net/npm/motion@12/+esm');
  } catch (err) {
    // Biarkan card tetap tampil normal bila CDN Motion tidak terjangkau.
    return;
  }

  const { animate, inView, hover } = motionApi;
  if (!animate || !inView || !hover) {
    return;
  }

  cards.forEach((card) => {
    const siblings = Array.from(card.parentElement ? card.parentElement.children : []).filter((el) =>
      el.hasAttribute('data-motion-card')
    );
    const colIndex = Math.max(0, siblings.indexOf(card)) % 4;
    const delay = colIndex * 0.065;

    card.style.opacity = '0';
    card.style.transform = 'translateY(22px)';

    inView(
      card,
      () => {
        // Kembalikan inline opacity ke 1 agar animasi hover WAAPI tidak pernah jatuh kembali ke 0.
        card.style.opacity = '1';
        const entrance = animate(
          card,
          { opacity: [0, 1], y: [22, 0] },
          { duration: 0.55, delay, ease: [0.22, 1, 0.36, 1] }
        );
        if (entrance && typeof entrance.then === 'function') {
          entrance.then(() => {
            card.style.opacity = '';
            card.style.transform = '';
          });
        }
      },
      { amount: 0.15 }
    );

    if (card.classList.contains('contact-card')) {
      return;
    }

    // Motion hover hanya aktif pada pointer presisi (desktop), tidak menempel di layar sentuh.
    hover(card, () => {
      card.style.opacity = '1';
      const img = card.querySelector('.dish-media img');
      animate(
        card,
        { y: -4, borderColor: '#B85D3B', boxShadow: '0 12px 26px rgba(28, 37, 54, 0.11)' },
        { duration: 0.22, ease: [0.22, 1, 0.36, 1] }
      );
      if (img) {
        animate(img, { scale: 1.04 }, { duration: 0.36, ease: [0.22, 1, 0.36, 1] });
      }

      return () => {
        animate(
          card,
          { y: 0, borderColor: '#E4E0D8', boxShadow: '0 0 0 rgba(28, 37, 54, 0)' },
          { duration: 0.24, ease: [0.22, 1, 0.36, 1] }
        );
        if (img) {
          animate(img, { scale: 1 }, { duration: 0.32, ease: [0.22, 1, 0.36, 1] });
        }
      };
    });
  });
}

function bootAnimations() {
  if (prefersReducedMotion) {
    return;
  }
  initLenisAndGsap();
  initMotionCards();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootAnimations, { once: true });
} else {
  bootAnimations();
}
