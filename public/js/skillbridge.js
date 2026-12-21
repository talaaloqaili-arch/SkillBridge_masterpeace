/* SkillBridge UI behaviour: theme, navigation, confirmations, loading states.
   All data operations happen server-side through Laravel forms. */
(() => {
  const THEME_KEY = 'skillswap_theme'; // same key as the original frontend
  const $ = (s, p = document) => p.querySelector(s);
  const $$ = (s, p = document) => Array.from(p.querySelectorAll(s));

  const store = {
    get(k) { try { return localStorage.getItem(k); } catch { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch { /* private mode */ } }
  };

  /* ---------- Theme ---------- */
  function activeTheme() {
    const saved = store.get(THEME_KEY);
    const parsed = saved ? saved.replace(/"/g, '') : null;
    if (parsed === 'light' || parsed === 'dark') return parsed;
    return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  function paintThemeButtons() {
    const dark = activeTheme() === 'dark';
    $$('[data-theme-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', String(dark));
      btn.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
      btn.setAttribute('aria-label', btn.title);
      btn.innerHTML = '<i class="fa-solid ' + (dark ? 'fa-sun' : 'fa-moon') + '"></i>';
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
        if (!entry.isIntersecting) return;
        const element = entry.target;
        if (element.matches('[data-reveal]')) {
          element.classList.remove('sb-reveal-pending');
          element.classList.add('sb-revealed');
        }
        if (element.matches('[data-count-up]')) animateCount(element);
        currentObserver.unobserve(element);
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
      const open = side.classList.toggle('o');
      let bd = $('.side-backdrop');
      if (open && !bd) {
        bd = document.createElement('div');
        bd.className = 'side-backdrop';
        bd.addEventListener('click', () => { side.classList.remove('o'); bd.remove(); });
        document.body.append(bd);
      } else if (!open && bd) bd.remove();
      return;
    }

    const flashClose = t.closest('.flash-x');
    if (flashClose) { flashClose.closest('.flash')?.remove(); return; }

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

  /* ---------- Small enhancements ---------- */
  function init() {
    paintThemeButtons();
    initScrollMotion();
    initLandingNavigation();

    // Auto-dismiss success flashes.
    $$('.flash-success[data-autohide]').forEach((f) => setTimeout(() => f.remove(), 6000));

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

    // Scroll chat threads to the newest message.
    const thread = $('.thread-body');
    if (thread) thread.scrollTop = thread.scrollHeight;

    // Enter sends, Shift+Enter adds a new line, in the message box.
    const msg = $('.thread-form textarea');
    if (msg) {
      msg.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey && msg.value.trim()) {
          e.preventDefault();
          msg.form.requestSubmit();
        }
      });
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
