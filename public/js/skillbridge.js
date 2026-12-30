/* SkillBridge UI behaviour: theme, navigation, confirmations, loading states.
   Data operations stay server-side through Laravel requests. */
(() => {
  const THEME_KEY = 'skillswap_theme'; // same key as the original frontend
  const $ = (s, p = document) => p.querySelector(s);
  const $$ = (s, p = document) => Array.from(p.querySelectorAll(s));
  let listingCarouselListenersInitialized = false;

  const toastIcons = {
    success: 'fa-circle-check',
    error: 'fa-circle-exclamation',
    warning: 'fa-triangle-exclamation',
    info: 'fa-circle-info',
  };
  const toastTypes = {
    success: 'flash-success',
    error: 'flash-error',
    warning: 'flash-warn',
    info: 'flash-info',
  };

  function dismissToast(toast) {
    if (!toast || toast.classList.contains('flash-toast--leaving')) return;
    toast.classList.add('flash-toast--leaving');
    window.setTimeout(() => toast.remove(), window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 0 : 210);
  }

  function initializeToast(toast) {
    if (toast.dataset.toastInitialized === 'true') return;
    toast.dataset.toastInitialized = 'true';
    const dismissAfter = Number(toast.dataset.dismissAfter) || 5000;
    if (!toast.hasAttribute('data-autohide')) return;

    let remaining = dismissAfter;
    let startedAt = 0;
    let timer = 0;
    const pause = () => {
      if (!timer) return;
      window.clearTimeout(timer);
      timer = 0;
      remaining -= Date.now() - startedAt;
    };
    const resume = () => {
      if (timer || remaining <= 0) return dismissToast(toast);
      startedAt = Date.now();
      timer = window.setTimeout(() => dismissToast(toast), remaining);
    };

    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('mouseleave', resume);
    toast.addEventListener('focusin', pause);
    toast.addEventListener('focusout', (event) => {
      if (!toast.contains(event.relatedTarget)) resume();
    });
    resume();
  }

  function toastStack() {
    let stack = $('[data-flash-stack]');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'flash-stack';
      stack.dataset.flashStack = '';
      stack.setAttribute('role', 'region');
      stack.setAttribute('aria-label', 'Notifications');
      document.body.append(stack);
    }
    return stack;
  }

  window.SkillBridgeToast = {
    show(message, type = 'info', options = {}) {
      if (typeof message !== 'string' || !message.trim()) return null;
      const variant = Object.prototype.hasOwnProperty.call(toastTypes, type) ? type : 'info';
      const toast = document.createElement('div');
      toast.className = `flash flash-toast ${toastTypes[variant]}`;
      toast.setAttribute('role', variant === 'error' ? 'alert' : 'status');
      toast.setAttribute('aria-live', variant === 'error' ? 'assertive' : 'polite');
      toast.setAttribute('aria-atomic', 'true');

      const icon = document.createElement('i');
      icon.className = `fa-solid ${toastIcons[variant]}`;
      icon.setAttribute('aria-hidden', 'true');
      const text = document.createElement('span');
      text.textContent = message;
      const close = document.createElement('button');
      close.className = 'flash-x';
      close.type = 'button';
      close.setAttribute('aria-label', 'Dismiss notification');
      close.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';

      if (options.autohide) {
        toast.dataset.autohide = '';
        const dismissAfter = Number(options.dismissAfter) || 5000;
        toast.dataset.dismissAfter = String(dismissAfter);
        toast.style.setProperty('--toast-duration', `${dismissAfter}ms`);
      }

      toast.append(icon, text, close);
      toastStack().append(toast);
      initializeToast(toast);
      return toast;
    },
  };

  document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;
    const close = target.closest('.flash-x');
    if (close) dismissToast(close.closest('.flash-toast'));
  });

  document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;
    const openAccountMenu = target.closest('.dashboard-header__account[open]');
    if (!openAccountMenu) {
      document.querySelectorAll('.dashboard-header__account[open]').forEach((menu) => {
        menu.removeAttribute('open');
      });
      return;
    }
    if (!openAccountMenu.contains(target)) openAccountMenu.removeAttribute('open');
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.dashboard-header__account[open]').forEach((menu) => {
      menu.removeAttribute('open');
      menu.querySelector('summary')?.focus();
    });
  });

  const store = {
    get(k) { try { return localStorage.getItem(k); } catch { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch { /* private mode */ } }
  };

  const dashboardStateKey = 'skillbridge.dashboard.state';
  const dashboardSidebarScrollKey = 'skillbridge.dashboard.sidebar';
  function readDashboardState() {
    try {
      return JSON.parse(sessionStorage.getItem(dashboardStateKey) || '{}');
    } catch {
      return {};
    }
  }

  function writeDashboardState(state) {
    try {
      sessionStorage.setItem(dashboardStateKey, JSON.stringify(state));
    } catch {
      // Storage can be unavailable in private browsing.
    }
  }

  function readDashboardSidebarScroll() {
    try {
      const saved = sessionStorage.getItem(dashboardSidebarScrollKey);
      if (saved !== null) {
        const scrollTop = Number(saved);
        if (Number.isFinite(scrollTop)) return scrollTop;
      }
    } catch {
      // Storage can be unavailable in private browsing.
    }

    const legacyScrollTop = Number(readDashboardState()[window.location.href]?.sidebar);
    return Number.isFinite(legacyScrollTop) ? legacyScrollTop : null;
  }

  function persistDashboardSidebarScroll() {
    const side = $('.side');
    if (!side) return;

    try {
      sessionStorage.setItem(dashboardSidebarScrollKey, String(side.scrollTop));
    } catch {
      // Storage can be unavailable in private browsing.
    }
  }

  function persistDashboardScroll() {
    const side = $('.side');
    const content = $('.content');
    if (!side && !content) return;

    const state = readDashboardState();
    const pageState = state[window.location.href] || {};
    if (side) persistDashboardSidebarScroll();
    state[window.location.href] = {
      ...pageState,
      window: window.scrollY,
      ...(side ? { sidebar: side.scrollTop } : {}),
      ...(content ? { content: content.scrollTop } : {}),
    };
    writeDashboardState(state);
  }

  function restoreDashboardScroll() {
    const state = readDashboardState();
    const pageState = state[window.location.href];
    const sidebarScrollTop = readDashboardSidebarScroll();
    if (!pageState && sidebarScrollTop === null) return;

    window.requestAnimationFrame(() => {
      const side = $('.side');
      const content = $('.content');
      if (side && sidebarScrollTop !== null) side.scrollTop = sidebarScrollTop;
      if (content && pageState?.content !== undefined) content.scrollTop = Number(pageState.content) || 0;
      if (pageState?.window !== undefined) window.scrollTo(0, Number(pageState.window) || 0);
    });
  }

  function rememberDashboardNavigation() {
    $('.side')?.addEventListener('scroll', persistDashboardSidebarScroll, { passive: true });
    document.querySelectorAll('.side a[href]').forEach((link) => {
      link.addEventListener('click', () => {
        persistDashboardScroll();
      });
    });
  }

  function restoreLastAuthenticatedRoute() {
    const field = $('[data-auth-return-url]');
    if (!(field instanceof HTMLInputElement)) return;
    try {
      const saved = sessionStorage.getItem('skillbridge.last_route');
      if (saved) field.value = saved;
    } catch {
      // Storage can be unavailable in private browsing.
    }
  }

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const returnField = $('input[data-auth-return-url]', form);
    if (returnField instanceof HTMLInputElement) {
      try {
        sessionStorage.removeItem('skillbridge.last_route');
      } catch {
        // Storage can be unavailable in private browsing.
      }
    }
  }, true);

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.matches('form[action$="/logout"], form[action$="/admin/logout"]')) {
      try {
        sessionStorage.setItem('skillbridge.last_route', window.location.href);
      } catch {
        // Storage can be unavailable in private browsing.
      }
    }
  }, true);

  window.addEventListener('pagehide', persistDashboardScroll);
  window.addEventListener('pageshow', restoreDashboardScroll);
  window.addEventListener('scroll', () => {
    const state = readDashboardState();
    if (state[window.location.href]) {
      state[window.location.href].window = window.scrollY;
      writeDashboardState(state);
    }
  }, { passive: true });

  /* ---------- Theme ---------- */
  function activeTheme() {
    const saved = store.get(THEME_KEY);
    const parsed = saved ? saved.replace(/"/g, '') : null;
    if (parsed === 'light' || parsed === 'dark') return parsed;
    return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  function paintThemeButtons() {
    const dark = activeTheme() === 'dark';
    $$('[data-theme-toggle]').forEach((toggle) => {
      if (!(toggle instanceof HTMLInputElement)) return;
      toggle.checked = dark;
      toggle.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
      toggle.closest('.theme-switch')?.setAttribute('title', toggle.title);
    });
  }

  function toggleTheme() {
    const next = activeTheme() === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    store.set(THEME_KEY, JSON.stringify(next));
    paintThemeButtons();
  }

  /* ---------- Lightweight scroll reveals and live-stat counters ---------- */
  function initScrollMotion() {
    const reveals = $$('[data-reveal]');
    const counters = $$('[data-count-up]');
    if (!reveals.length && !counters.length) return;

    const replayReveals = document.body.classList.contains('landing-page');
    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion || !('IntersectionObserver' in window)) {
      reveals.forEach((element) => element.classList.add('sb-revealed'));
      return;
    }

    const animateCount = (element) => {
      const end = Number(element.dataset.countUp);
      if (!Number.isSafeInteger(end) || end < 0) return;

      const start = performance.now();
      const duration = 800;
      const update = (now) => {
        const progress = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        element.textContent = String(Math.round(end * eased));
        if (progress < 1) requestAnimationFrame(update);
      };
      requestAnimationFrame(update);
    };

    const targets = [...new Set([...reveals, ...counters])];
    const observer = new IntersectionObserver((entries, currentObserver) => {
      entries.forEach((entry) => {
        const element = entry.target;
        if (element.matches('[data-reveal]')) {
          if (entry.isIntersecting) {
            element.classList.remove('sb-reveal-pending');
            element.classList.add('sb-revealed');
          } else if (replayReveals) {
            element.classList.remove('sb-revealed');
            element.classList.add('sb-reveal-pending');
          }
        }
        if (entry.isIntersecting && element.matches('[data-count-up]')) {
          animateCount(element);
        }
        if (!replayReveals || element.matches('[data-count-up]')) {
          currentObserver.unobserve(element);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });

    reveals.forEach((element) => {
      if (element.getBoundingClientRect().top >= window.innerHeight) {
        element.classList.add('sb-reveal-pending');
      } else {
        element.classList.add('sb-revealed');
      }
    });

    targets.forEach((element) => {
      const delay = Number(element.dataset.revealDelay || 0);
      if (Number.isFinite(delay) && delay > 0) {
        element.style.setProperty('--reveal-delay', `${Math.min(delay, 120)}ms`);
      }
      observer.observe(element);
    });
  }

  function initHeroArtwork() {
    const artwork = $('[data-hero-artwork]');
    if (!artwork) return;
    const stage = $('[data-hero-stage]', artwork);
    const video = $('[data-hero-video]', artwork);
    if (!stage || !(video instanceof HTMLVideoElement)) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const desktopPointer = window.matchMedia('(min-width: 1024px) and (hover: hover) and (pointer: fine)');
    let pointerX = 0;
    let pointerY = 0;
    let frameId = 0;

    const resetParallax = () => {
      pointerX = 0;
      pointerY = 0;
      if (frameId) window.cancelAnimationFrame(frameId);
      frameId = 0;
      stage.style.setProperty('--hero-parallax-x', '0px');
      stage.style.setProperty('--hero-parallax-y', '0px');
    };

    const visibilityObserver = 'IntersectionObserver' in window
      ? new IntersectionObserver(([entry]) => {
          if (entry.isIntersecting) syncMotion();
          else video.pause();
        }, { rootMargin: '160px 0px' })
      : null;

    const syncMotion = () => {
      if (reducedMotion.matches || document.hidden) {
        video.pause();
        resetParallax();
        return;
      }

      if (video.paused) {
        const playback = video.play();
        if (playback && typeof playback.catch === 'function') {
          playback.catch((error) => {
            console.error('Could not play the SkillBridge hero video.', error);
          });
        }
      }
    };

    artwork.addEventListener('pointermove', (event) => {
      if (reducedMotion.matches || !desktopPointer.matches) return;
      const bounds = artwork.getBoundingClientRect();
      if (!bounds.width || !bounds.height) return;

      pointerX = Math.max(-7, Math.min(7, ((event.clientX - bounds.left) / bounds.width - .5) * 14));
      pointerY = Math.max(-5, Math.min(5, ((event.clientY - bounds.top) / bounds.height - .5) * 10));
      if (frameId) return;

      frameId = window.requestAnimationFrame(() => {
        frameId = 0;
        stage.style.setProperty('--hero-parallax-x', `${pointerX.toFixed(2)}px`);
        stage.style.setProperty('--hero-parallax-y', `${pointerY.toFixed(2)}px`);
      });
    }, { passive: true });

    artwork.addEventListener('pointerleave', resetParallax);
    desktopPointer.addEventListener('change', () => {
      if (!desktopPointer.matches) resetParallax();
    });
    reducedMotion.addEventListener('change', syncMotion);
    document.addEventListener('visibilitychange', syncMotion);
    visibilityObserver?.observe(artwork);
    syncMotion();
  }

  function initLazyAuthVideo() {
    const video = $('[data-lazy-video]');
    if (!(video instanceof HTMLVideoElement)) return;

    const loadVideo = () => {
      if (video.querySelector('source[src]')) return;
      const source = video.querySelector('source[data-src]');
      if (!(source instanceof HTMLSourceElement)) return;
      source.src = source.dataset.src || '';
      video.load();
      video.play().catch(() => {});
    };

    if (!('IntersectionObserver' in window)) {
      loadVideo();
      return;
    }

    const observer = new IntersectionObserver((entries) => {
      if (!entries.some((entry) => entry.isIntersecting)) return;
      loadVideo();
      observer.disconnect();
    }, { rootMargin: '160px 0px' });
    observer.observe(video);
  }

  function initCategoryMarquee(track, carousel) {
    const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    let clones = [];
    let loopWidth = 0;
    let frameId = 0;
    let previousFrameTime = 0;
    let pointerInside = false;
    let focusInside = false;

    const stop = () => {
      if (frameId) window.cancelAnimationFrame(frameId);
      frameId = 0;
      previousFrameTime = 0;
    };

    const addClones = () => {
      if (motionPreference.matches || clones.length) return;
      const originals = Array.from(track.children);
      if (!originals.length) return;

      const firstOriginal = originals[0].getBoundingClientRect();
      const lastOriginal = originals[originals.length - 1].getBoundingClientRect();
      const gap = Number.parseFloat(getComputedStyle(track).columnGap) || 0;
      const cycleWidth = lastOriginal.right - firstOriginal.left + gap;
      if (cycleWidth <= 0) return;

      const cycleCount = Math.max(2, Math.ceil((track.clientWidth + cycleWidth) / cycleWidth));
      for (let cycle = 1; cycle < cycleCount; cycle += 1) {
        originals.forEach((item) => {
          const clone = item.cloneNode(true);
          clone.setAttribute('aria-hidden', 'true');
          clone.setAttribute('tabindex', '-1');
          clone.querySelectorAll('a, button, input, select, textarea, [tabindex]').forEach((element) => {
            element.setAttribute('tabindex', '-1');
          });
          track.append(clone);
          clones.push(clone);
        });
      }
    };

    const clearClones = () => {
      stop();
      clones.forEach((clone) => clone.remove());
      clones = [];
      loopWidth = 0;
      track.scrollLeft = 0;
    };

    const measureLoop = (progress = null) => {
      if (!clones.length) return false;
      const firstClone = clones[0].getBoundingClientRect();
      const firstOriginal = track.firstElementChild?.getBoundingClientRect();
      if (!firstOriginal) return false;
      const width = firstClone.left - firstOriginal.left;

      if (width <= 0) {
        clearClones();
        return false;
      }

      loopWidth = width;
      let position = loopWidth + (progress ?? 0) * loopWidth;
      const maxScroll = track.scrollWidth - track.clientWidth;
      while (position > maxScroll && position - loopWidth >= 0) {
        position -= loopWidth;
      }
      track.scrollLeft = position;
      return true;
    };

    const shouldPause = () => pointerInside || focusInside || document.hidden || motionPreference.matches;

    const animate = (time) => {
      frameId = 0;
      if (shouldPause() || !loopWidth) {
        previousFrameTime = 0;
        return;
      }

      if (previousFrameTime) {
        const elapsed = Math.min(time - previousFrameTime, 50);
        const maxScroll = track.scrollWidth - track.clientWidth;
        track.scrollLeft += elapsed * loopWidth / 30000;
        if (track.scrollLeft >= maxScroll) track.scrollLeft -= loopWidth;
        if (track.scrollLeft <= 0) track.scrollLeft += loopWidth;
      }

      previousFrameTime = time;
      frameId = window.requestAnimationFrame(animate);
    };

    const start = () => {
      if (!shouldPause() && loopWidth && !frameId) {
        frameId = window.requestAnimationFrame(animate);
      }
    };

    const refresh = () => {
      const progress = loopWidth > 0
        ? ((track.scrollLeft % loopWidth) + loopWidth) % loopWidth / loopWidth
        : null;
      clearClones();
      if (motionPreference.matches) {
        return;
      }
      addClones();
      if (measureLoop(progress)) start();
    };

    const setPointerInside = (inside) => {
      pointerInside = inside;
      if (shouldPause()) stop();
      else start();
    };
    const setFocusInside = (inside) => {
      focusInside = inside;
      if (shouldPause()) stop();
      else start();
    };

    carousel.addEventListener('pointerenter', () => setPointerInside(true));
    carousel.addEventListener('pointerleave', () => setPointerInside(false));
    carousel.addEventListener('focusin', () => setFocusInside(true));
    carousel.addEventListener('focusout', (event) => {
      if (!carousel.contains(event.relatedTarget)) setFocusInside(false);
    });
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) stop();
      else start();
    });
    window.addEventListener('resize', refresh);
    motionPreference.addEventListener('change', refresh);

    addClones();
    measureLoop();
    start();

    return {
      isActive: () => loopWidth > 0 && !motionPreference.matches,
    };
  }

  function initCategoryCarousel() {
    $$('[data-category-carousel]').forEach((carousel) => {
      const track = $('[data-category-track]', carousel);
      const previous = $('[data-category-step="-1"]', carousel);
      const next = $('[data-category-step="1"]', carousel);
      if (!track || !previous || !next) return;

      let marquee = null;
      const updateButtons = () => {
        const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
        const canScroll = maxScroll > 1;
        previous.hidden = !canScroll;
        next.hidden = !canScroll;
        if (marquee?.isActive()) {
          previous.disabled = !canScroll;
          next.disabled = !canScroll;
          return;
        }
        previous.disabled = !canScroll || track.scrollLeft <= 2;
        next.disabled = !canScroll || track.scrollLeft >= maxScroll - 1;
      };

      const scrollByPage = (direction) => {
        const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        track.scrollBy({
          left: direction * Math.max(140, track.clientWidth * 0.75),
          behavior: reducedMotion ? 'auto' : 'smooth'
        });
      };

      if (track.id === 'listingCategoryTabs') {
        marquee = initCategoryMarquee(track, carousel);
      }

      previous.addEventListener('click', () => scrollByPage(-1));
      next.addEventListener('click', () => scrollByPage(1));
      track.addEventListener('scroll', () => requestAnimationFrame(updateButtons), { passive: true });
      window.addEventListener('resize', updateButtons);
      updateButtons();
    });
  }

  function initSearchPlaceholder() {
    const input = $('[data-rotating-placeholder]');
    if (!(input instanceof HTMLInputElement)
      || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;

    const examples = [
      'Try Python programming...',
      'Try UI/UX Design...',
      'Try Video Editing...',
      'Try English conversation...'
    ];
    let index = 0;

    window.setInterval(() => {
      if (document.hidden || input.value || document.activeElement === input) return;
      input.classList.add('is-placeholder-changing');
      window.setTimeout(() => {
        if (input.value || document.activeElement === input) {
          input.classList.remove('is-placeholder-changing');
          return;
        }
        index = (index + 1) % examples.length;
        input.placeholder = examples[index];
        input.classList.remove('is-placeholder-changing');
      }, 160);
    }, 3200);
  }

  function updateListingCarousel(carousel) {
    const track = $('[data-listing-track]', carousel);
    const previous = $('[data-listing-step="-1"]', carousel);
    const next = $('[data-listing-step="1"]', carousel);
    if (!track || !previous || !next) return;

    const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
    const canScroll = maxScroll > 1;
    carousel.dataset.overflow = String(canScroll);
    previous.hidden = !canScroll;
    next.hidden = !canScroll;
    previous.disabled = !canScroll || track.scrollLeft <= 2;
    next.disabled = !canScroll || track.scrollLeft >= maxScroll - 2;
  }

  function initListingCarousels(root = document) {
    if (!listingCarouselListenersInitialized) {
      document.addEventListener('click', (event) => {
        const button = event.target instanceof Element
          ? event.target.closest('[data-listing-step]')
          : null;
        if (!(button instanceof HTMLButtonElement) || button.disabled) return;

        const carousel = button.closest('[data-listing-carousel]');
        const track = carousel && $('[data-listing-track]', carousel);
        if (!track) return;

        const direction = button.dataset.listingStep === '-1' ? -1 : 1;
        const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        track.scrollBy({
          left: direction * Math.max(160, track.clientWidth * 0.85),
          behavior: reducedMotion ? 'auto' : 'smooth'
        });
      });

      document.addEventListener('scroll', (event) => {
        const track = event.target;
        if (!(track instanceof HTMLElement) || !track.matches('[data-listing-track]')) return;
        const carousel = track.closest('[data-listing-carousel]');
        if (carousel) window.requestAnimationFrame(() => updateListingCarousel(carousel));
      }, true);

      window.addEventListener('resize', () => {
        $$('[data-listing-carousel]').forEach(updateListingCarousel);
      });
      listingCarouselListenersInitialized = true;
    }

    const carousels = root instanceof Element && root.matches('[data-listing-carousel]')
      ? [root]
      : $$('[data-listing-carousel]', root);
    carousels.forEach(updateListingCarousel);
  }

  function initLandingNavigation() {
    const nav = $('#nav[data-landing-nav]');
    if (!nav) return;

    const links = $$('[data-nav-section-link]', nav);
    const sections = $$('[data-nav-section]');
    if (!links.length || !sections.length) return;

    const setActive = (sectionName) => {
      links.forEach((link) => {
        const active = link.dataset.navSectionLink === sectionName;
        link.classList.toggle('on', active);
        if (active) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
      });
    };

    const hashTarget = sections.find((section) => section.id === window.location.hash.slice(1));
    setActive(hashTarget?.dataset.navSection || 'home');

    if (!('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
      const visibleSections = entries
        .filter((entry) => entry.isIntersecting)
        .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
      if (visibleSections.length) {
        setActive(visibleSections[0].target.dataset.navSection);
      }
    }, { rootMargin: '-96px 0px -60% 0px', threshold: 0 });

    sections.forEach((section) => observer.observe(section));
  }

  function initListingPagination() {
    const results = $('#listingResults');
    const section = $('#listings');
    if (!results || !section || !window.fetch || !window.AbortController || !window.history.pushState) return;

    let activeRequest = null;
    let hasPaginationHistory = false;
    let hasLandingSearchHistory = false;

    const syncFilterControls = (url) => {
      const params = new URL(url, window.location.href).searchParams;
      const search = params.get('q') || '';
      const category = params.get('category') || '';
      const type = params.get('type') || '';

      const homeSearch = $('#homeSkillSearch');
      const listingSearch = $('#listingSearch');
      const categorySelect = $('#listingCategory');
      const typeSelect = $('#listingType');
      const listingHeading = $('#listings h2');
      if (homeSearch) homeSearch.value = search;
      if (listingSearch) listingSearch.value = search;
      if (categorySelect) categorySelect.value = category;
      if (typeSelect) typeSelect.value = type;

      const skill = params.get('skill') || '';
      if (listingHeading && !skill) {
        listingHeading.textContent = listingHeading.dataset.defaultHeading || listingHeading.textContent;
      }

      $$('#listings .tabs a').forEach((link) => {
        const linkCategory = new URL(link.href, window.location.href).searchParams.get('category') || '';
        link.classList.toggle('on', linkCategory === category);
      });
    };

    const loadResults = async (url, { pushHistory = true, includeExplore = false } = {}) => {
      activeRequest?.abort();
      const controller = new AbortController();
      activeRequest = controller;
      results.setAttribute('aria-busy', 'true');
      const fragmentType = includeExplore ? 'landing-search' : 'listing-results';

      try {
        const response = await fetch(url, {
          headers: {
            Accept: includeExplore ? 'application/json' : 'text/html',
            'X-Requested-With': 'XMLHttpRequest',
            'X-SkillBridge-Fragment': fragmentType
          },
          signal: controller.signal
        });

        if (!response.ok) throw new Error(`Listing request failed with status ${response.status}.`);
        if (response.headers.get('X-SkillBridge-Fragment') !== fragmentType) {
          throw new Error('The server returned an unexpected listings response.');
        }

        if (activeRequest !== controller) return;
        if (includeExplore) {
          const fragments = await response.json();
          if (activeRequest !== controller) return;
          if (typeof fragments.exploreHtml !== 'string' || typeof fragments.listingResultsHtml !== 'string') {
            throw new Error('The server returned incomplete landing search results.');
          }
          const currentExplore = $('#explore');
          const parsed = new DOMParser().parseFromString(fragments.exploreHtml, 'text/html');
          const nextExplore = parsed.querySelector('#explore');
          if (!currentExplore || !nextExplore) {
            throw new Error('The server returned incomplete landing search results.');
          }
          currentExplore.innerHTML = nextExplore.innerHTML;
          results.innerHTML = fragments.listingResultsHtml;
        } else {
          const html = await response.text();
          if (activeRequest !== controller) return;
          results.innerHTML = html;
        }

        if (activeRequest !== controller) return;
        initListingCarousels(results);
        syncFilterControls(url);

        if (pushHistory) {
          const currentState = window.history.state;
          const nextState = currentState && typeof currentState === 'object'
            ? { ...currentState, listingPagination: true, landingSearch: includeExplore }
            : { listingPagination: true, landingSearch: includeExplore };
          window.history.pushState(nextState, '', url);
          hasPaginationHistory = true;
          hasLandingSearchHistory = includeExplore;
        }

        const behavior = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
        section.scrollIntoView({ behavior, block: 'start' });
      } catch (error) {
        if (error.name === 'AbortError' || activeRequest !== controller) return;

        console.error('Unable to load listing results.', error);
        let message = $('.listing-pagination-error', results);
        if (!message) {
          message = document.createElement('p');
          message.className = 'flash flash-warn listing-pagination-error';
          message.setAttribute('role', 'alert');
          results.prepend(message);
        }
        message.textContent = 'Could not load listings. Please try again.';
      } finally {
        if (activeRequest === controller) {
          activeRequest = null;
          results.setAttribute('aria-busy', 'false');
        }
      }
    };

    document.addEventListener('click', (event) => {
      const anchor = event.target instanceof Element
        ? event.target.closest('.pager--landing a, #listings .tabs a, #listings .toolbar a, .category-carousel__track a')
        : null;
      if (!(anchor instanceof HTMLAnchorElement)
        || event.defaultPrevented
        || event.button !== 0
        || event.metaKey
        || event.ctrlKey
        || event.shiftKey
        || event.altKey
        || (anchor.target && anchor.target !== '_self')
        || anchor.hasAttribute('download')) return;

      const destination = new URL(anchor.href, window.location.href);
      if (destination.origin !== window.location.origin || destination.pathname !== window.location.pathname) return;

      event.preventDefault();
      void loadResults(destination.href, { includeExplore: anchor.matches('#explore .toolbar a') });
    });

    document.addEventListener('submit', (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement)
        || !form.matches('.quick-search-form, #explore .toolbar, #listings .toolbar')
        || event.defaultPrevented) return;

      const destination = new URL(form.action, window.location.href);
      const params = new URLSearchParams();
      new FormData(form).forEach((value, key) => {
        if (typeof value === 'string' && value !== '') params.append(key, value);
      });
      destination.search = params.toString();

      event.preventDefault();
      void loadResults(destination.href, { includeExplore: form.querySelector('[name="q"]') !== null });
    });

    window.addEventListener('popstate', (event) => {
      if (!hasPaginationHistory && !event.state?.listingPagination) return;
      hasPaginationHistory = Boolean(event.state?.listingPagination);
      const includeExplore = hasLandingSearchHistory || Boolean(event.state?.landingSearch);
      hasLandingSearchHistory = Boolean(event.state?.landingSearch);
      syncFilterControls(window.location.href);
      void loadResults(window.location.href, { pushHistory: false, includeExplore });
    });
  }

  /* ---------- Confirmation dialog (replaces window.confirm) ---------- */
  function confirmDialog({ title, message, confirmLabel, danger }) {
    const dialog = $('#dlg');
    if (!dialog || typeof dialog.showModal !== 'function') {
      return Promise.resolve(window.confirm(message || title));
    }
    dialog.innerHTML = '';
    const h = document.createElement('h3');
    h.innerHTML = '<i class="fa-solid ' + (danger ? 'fa-triangle-exclamation' : 'fa-circle-question') + '"></i>';
    h.append(document.createTextNode(' ' + (title || 'Are you sure?')));
    const p = document.createElement('p');
    p.className = 'mu';
    p.textContent = message || 'Please confirm this action.';
    const actions = document.createElement('div');
    actions.className = 'form-actions';
    const cancel = document.createElement('button');
    cancel.type = 'button';
    cancel.className = 'b';
    cancel.textContent = 'Cancel';
    const ok = document.createElement('button');
    ok.type = 'button';
    ok.className = danger ? 'b b-danger' : 'b by';
    ok.textContent = confirmLabel || 'Confirm';
    actions.append(cancel, ok);
    dialog.append(h, p, actions);

    return new Promise((resolve) => {
      const done = (value) => { dialog.close(); resolve(value); };
      cancel.addEventListener('click', () => done(false), { once: true });
      ok.addEventListener('click', () => done(true), { once: true });
      dialog.addEventListener('cancel', () => resolve(false), { once: true });
      dialog.showModal();
      ok.focus();
    });
  }

  /* ---------- Forms: confirm + loading state ---------- */
  document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    if (form.dataset.confirm && form.dataset.confirmed !== '1') {
      event.preventDefault();
      const ok = await confirmDialog({
        title: form.dataset.confirmTitle,
        message: form.dataset.confirm,
        confirmLabel: form.dataset.confirmLabel,
        danger: form.dataset.danger !== undefined
      });
      if (ok) {
        form.dataset.confirmed = '1';
        if (typeof form.requestSubmit === 'function') form.requestSubmit(event.submitter || undefined);
        else form.submit();
      }
      return;
    }

    const btn = event.submitter || $('button[type="submit"]', form);
    if (form.dataset.submitting === '1') {
      event.preventDefault();
      return;
    }

    form.dataset.submitting = '1';
    if (btn instanceof HTMLButtonElement && !form.hasAttribute('data-no-loading')) {
      // Defer so the submitter's name/value is still sent.
      setTimeout(() => {
        btn.classList.add('is-loading');
        btn.setAttribute('aria-busy', 'true');
        if (!btn.querySelector('.sb-submit-loader-slot')) {
          const slot = document.createElement('span');
          slot.className = 'sb-submit-loader-slot';
          slot.setAttribute('aria-hidden', 'true');
          const scale = document.createElement('span');
          scale.className = 'sb-submit-loader-scale';
          const loader = document.createElement('span');
          loader.className = 'sb-submit-loader';
          scale.append(loader);
          slot.append(scale);
          btn.prepend(slot);
        }
        if (btn.dataset.loadingText) {
          const label = Array.from(btn.childNodes).reverse().find((node) => node.nodeType === Node.TEXT_NODE);
          if (label) {
            btn.dataset.originalLoadingLabel = label.textContent;
            label.textContent = ' ' + btn.dataset.loadingText;
          }
        }
      }, 0);
    }
    delete form.dataset.confirmed;
  });

  function initAjaxReportForms() {
    document.addEventListener('submit', async (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement)
        || !form.hasAttribute('data-ajax-report')
        || event.defaultPrevented) return;

      const status = $('[data-report-status]', form);
      if (!(status instanceof HTMLElement)) {
        console.error('Report form is missing its status message element.');
        return;
      }

      event.preventDefault();
      const submitter = event.submitter instanceof HTMLButtonElement
        ? event.submitter
        : $('button[type="submit"]', form);
      if (submitter instanceof HTMLButtonElement) submitter.disabled = true;
      status.className = 'flash';
      status.textContent = 'Sending report...';
      status.hidden = false;

      try {
        const response = await fetch(form.action, {
          method: form.method,
          body: new FormData(form),
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          }
        });
        let result;
        try {
          result = await response.json();
        } catch {
          throw new Error('The server returned an invalid response. Please try again.');
        }

        if (!response.ok) {
          const validationError = result.errors ? Object.values(result.errors).flat()[0] : null;
          throw new Error(typeof validationError === 'string'
            ? validationError
            : result.message || 'Could not send the report. Please try again.');
        }

        status.hidden = true;
        status.textContent = '';
        window.SkillBridgeToast.show(result.message || 'Report sent successfully.', 'success', {
          autohide: true,
        });
        if (submitter instanceof HTMLButtonElement) {
          submitter.textContent = 'Report sent';
          submitter.disabled = true;
        }
      } catch (error) {
        console.error('Unable to submit report form.', error);
        const message = error instanceof Error
          ? error.message
          : 'Could not send the report. Please try again.';
        status.hidden = true;
        status.textContent = '';
        window.SkillBridgeToast.show(message, 'warning');
        if (submitter instanceof HTMLButtonElement) submitter.disabled = false;
        delete form.dataset.confirmed;
      }
    });
  }

  // Restore buttons when the page is shown from the back/forward cache.
  window.addEventListener('pageshow', () => {
    $$('.is-loading').forEach((button) => {
      button.classList.remove('is-loading');
      button.removeAttribute('aria-busy');
      button.querySelector('.sb-submit-loader-slot')?.remove();
      const originalLabel = button.dataset.originalLoadingLabel;
      if (originalLabel !== undefined) {
        const label = Array.from(button.childNodes).reverse().find((node) => node.nodeType === Node.TEXT_NODE);
        if (label) label.textContent = originalLabel;
        delete button.dataset.originalLoadingLabel;
      }
    });
    $$('form[data-submitting="1"]').forEach((form) => {
      delete form.dataset.submitting;
    });
  });

  /* ---------- Clicks ---------- */
  document.addEventListener('click', (event) => {
    const t = event.target;
    if (t.closest('[data-theme-toggle]')) { toggleTheme(); return; }
    const menuToggle = t.closest('#mm');
    if (menuToggle) {
      const open = $('#nav')?.classList.toggle('o') || false;
      menuToggle.setAttribute('aria-expanded', String(open));
      return;
    }
    if (t.closest('#nav a')) {
      $('#nav')?.classList.remove('o');
      $('#mm')?.setAttribute('aria-expanded', 'false');
    }

    if (t.closest('[data-side-toggle]')) {
      const side = $('.side');
      if (!side) return;
      const sideToggle = t.closest('[data-side-toggle]');
      const open = side.classList.toggle('o');
      sideToggle.setAttribute('aria-expanded', String(open));
      sideToggle.setAttribute('aria-label', open ? 'Close dashboard menu' : 'Open dashboard menu');
      let bd = $('.side-backdrop');
      if (open && !bd) {
        bd = document.createElement('div');
        bd.className = 'side-backdrop';
        bd.addEventListener('click', () => {
          side.classList.remove('o');
          sideToggle.setAttribute('aria-expanded', 'false');
          sideToggle.setAttribute('aria-label', 'Open dashboard menu');
          bd.remove();
        });
        document.body.append(bd);
      } else if (!open && bd) bd.remove();
      return;
    }

    const flashClose = t.closest('.flash-x');
    if (flashClose) return;

    const pw = t.closest('.pw-toggle');
    if (pw) {
      const input = pw.parentElement.querySelector('input');
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      pw.innerHTML = '<i class="fa-solid ' + (show ? 'fa-eye-slash' : 'fa-eye') + '"></i>';
      pw.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      return;
    }

    const fq = t.closest('.fq');
    if (fq) {
      const item = fq.closest('.fi');
      const open = !item.classList.contains('on');
      $$('.fi').forEach((f) => { f.classList.remove('on'); $('.fq', f)?.setAttribute('aria-expanded', 'false'); });
      if (open) { item.classList.add('on'); fq.setAttribute('aria-expanded', 'true'); }
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    const nav = $('#nav');
    const menuToggle = $('#mm');
    if (nav?.classList.contains('o')) {
      nav.classList.remove('o');
      menuToggle?.setAttribute('aria-expanded', 'false');
      menuToggle?.focus();
      return;
    }

    const side = $('.side.o');
    if (!side) return;
    side.classList.remove('o');
    $('.side-backdrop')?.remove();
    const sideToggle = $('[data-side-toggle]');
    sideToggle?.setAttribute('aria-expanded', 'false');
    sideToggle?.setAttribute('aria-label', 'Open dashboard menu');
    sideToggle?.focus();
  });

  /* ---------- Small enhancements ---------- */
  function init() {
    paintThemeButtons();
    restoreLastAuthenticatedRoute();
    rememberDashboardNavigation();
    restoreDashboardScroll();
    initScrollMotion();
    initHeroArtwork();
    initLazyAuthVideo();
    initCategoryCarousel();
    initSearchPlaceholder();
    initListingCarousels();
    initLandingNavigation();
    initListingPagination();
    initAjaxReportForms();

    $$('[data-flash-stack] .flash-toast').forEach(initializeToast);

    // Preview a selected profile photo before it is saved.
    $$('[data-photo-preview]').forEach((input) => {
      if (!(input instanceof HTMLInputElement)) return;
      const preview = document.getElementById(input.dataset.photoPreview || '');
      if (!preview) return;

      const status = input.form?.querySelector('[data-photo-name]');
      const removePhoto = input.form?.querySelector('input[name="remove_photo"]');
      const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
      let previewUrl = null;

      input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) return;
        if (!allowedTypes.includes(file.type)) {
          if (status) status.textContent = 'Choose a JPG, PNG or WebP image.';
          return;
        }

        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);
        const image = new Image();
        image.src = previewUrl;
        image.alt = 'Selected profile photo preview';
        preview.replaceChildren(image);
        if (status) status.textContent = file.name;
        if (removePhoto instanceof HTMLInputElement) removePhoto.checked = false;
      });

      window.addEventListener('pagehide', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
      }, { once: true });
    });

    // Keep the latest message visible on load and when new message elements are added.
    const thread = $('.thread-body');
    if (thread) {
      const scrollToLatest = () => {
        thread.scrollTop = thread.scrollHeight;
      };
      window.requestAnimationFrame(() => {
        scrollToLatest();
      });
    }

    // Enter sends, Shift+Enter adds a new line, in the message box.
    const msg = $('.thread-form textarea');
    if (msg) {
      const form = msg.closest('[data-message-form]');
      const sendButton = form?.querySelector('button[type="submit"]');
      let submittingMessage = false;
      let activeMessageRequest = null;
      let messageRequestTimeout = null;
      let messageTimeoutExpired = false;
      const thread = $('.thread-body');

      const setMessageSubmitting = (submitting) => {
        submittingMessage = submitting;
        if (!(sendButton instanceof HTMLButtonElement)) return;
        sendButton.disabled = submitting;
        sendButton.setAttribute('aria-busy', String(submitting));
      };

      form?.addEventListener('submit', async (event) => {
        if (submittingMessage || !msg.value.trim()) {
          event.preventDefault();
          if (!msg.value.trim()) msg.focus();
          return;
        }

        event.preventDefault();
        setMessageSubmitting(true);

        const message = msg.value.trim();
        activeMessageRequest?.abort();
        activeMessageRequest = new AbortController();
        messageTimeoutExpired = false;
        window.clearTimeout(messageRequestTimeout);
        messageRequestTimeout = window.setTimeout(() => {
          messageTimeoutExpired = true;
          activeMessageRequest?.abort();
        }, 15000);
        try {
          const response = await fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            signal: activeMessageRequest.signal,
            headers: {
              Accept: 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            body: new FormData(form),
          });

          const payload = await response.json().catch(() => null);
          if (response.status === 401 || response.status === 419) {
            try {
              sessionStorage.setItem('skillbridge.last_route', window.location.href);
            } catch {
              // Storage can be unavailable in private browsing.
            }
            window.location.assign('/login');
            return;
          }

          if (!response.ok) {
            const validationMessage = payload?.errors?.message?.[0]
              || payload?.message
              || 'The message could not be sent. Please try again.';
            window.SkillBridgeToast?.show(validationMessage, 'error', { autohide: true });
            msg.value = message;
            msg.focus();
            return;
          }

          const saved = payload?.message;
          if (!saved || !thread) throw new Error('Invalid message response');

          const bubble = document.createElement('div');
          bubble.className = 'bubble me';
          bubble.id = 'latest';
          const text = document.createElement('div');
          text.className = 'txt';
          text.textContent = saved.text;
          const time = document.createElement('time');
          time.dateTime = saved.created_at;
          time.textContent = 'You · just now';
          bubble.append(text, time);
          thread.querySelector('#latest')?.removeAttribute('id');
          thread.append(bubble);
          msg.value = '';
          thread.scrollTop = thread.scrollHeight;
        } catch (error) {
          if (error instanceof DOMException && error.name === 'AbortError' && !messageTimeoutExpired) return;
          window.SkillBridgeToast?.show(
            messageTimeoutExpired
              ? 'Sending timed out. Your text has been kept; please try again.'
              : 'The message could not be sent. Your text has been kept.',
            'error',
            { autohide: true },
          );
          msg.value = message;
          msg.focus();
        } finally {
          window.clearTimeout(messageRequestTimeout);
          messageRequestTimeout = null;
          setMessageSubmitting(false);
          activeMessageRequest = null;
        }
      });

      window.addEventListener('pagehide', () => activeMessageRequest?.abort(), { once: true });

      msg.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey && msg.value.trim() && !submittingMessage) {
          e.preventDefault();
          form?.requestSubmit();
        }
      });

      window.addEventListener('pageshow', () => setMessageSubmitting(false));
    }

    // Character counters: <textarea data-count="1000">
    $$('[data-count]').forEach((el) => {
      const max = Number(el.dataset.count);
      const out = document.createElement('span');
      out.className = 'help';
      const paint = () => { out.textContent = el.value.length + ' / ' + max; };
      el.after(out);
      el.addEventListener('input', paint);
      paint();
    });

    // Auto-submit filters: <select data-autosubmit>
    $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.requestSubmit()));

    // Skill picker: filter <select data-skill-filter="#target"> by category.
    $$('[data-skill-filter]').forEach((cat) => {
      const target = $(cat.dataset.skillFilter);
      if (!target) return;
      const apply = () => {
        $$('optgroup', target).forEach((g) => { g.hidden = cat.value !== '' && g.dataset.category !== cat.value; });
        const sel = target.selectedOptions[0];
        if (sel && sel.parentElement.hidden) target.value = '';
      };
      cat.addEventListener('change', apply);
      apply();
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
