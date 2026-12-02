document.querySelectorAll('.save-button:not(.is-saved) .heart').forEach((heart) => { heart.textContent = '♡'; });

const siteHeader = document.querySelector('.site-header');
const syncStickyHeader = () => {
  if (siteHeader) siteHeader.classList.toggle('is-scrolled', window.scrollY > 12);
};
syncStickyHeader();
window.addEventListener('scroll', syncStickyHeader, { passive: true });
document.documentElement.dataset.theme = 'dark';
localStorage.removeItem('vangames-theme');

// Bootstrap is retained for shared component support, but is not required for
// the first paint of the custom VANGAMES interface.
window.addEventListener('load', () => {
  document.querySelectorAll('link[data-deferred-stylesheet]').forEach((sheet) => {
    sheet.media = 'all';
  });
}, { once: true });

// Keep internal navigation feeling continuous without touching forms or external links.
window.requestAnimationFrame(() => document.documentElement.classList.add('page-transition-ready'));
window.addEventListener('pageshow', () => {
  // A back/forward navigation can restore the prior page from bfcache.
  // Clear the leaving state so the restored page is immediately visible.
  document.body.classList.remove('page-is-leaving');
});
document.addEventListener('click', (event) => {
  const link = event.target.closest('a[href]');
  if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  if (link.target && link.target !== '_self' || link.hasAttribute('download')) return;
  const href = link.getAttribute('href');
  if (!href || href.startsWith('#') || /^(mailto:|tel:|javascript:)/i.test(href)) return;
  const destination = new URL(link.href, window.location.href);
  if (destination.origin !== window.location.origin) return;
  if (destination.href === window.location.href || (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash)) return;
  event.preventDefault();
  if (document.body.classList.contains('page-is-leaving')) return;
  document.body.classList.remove('menu-is-open');
  document.body.classList.add('page-is-leaving');
  window.setTimeout(() => window.location.assign(destination.href), 220);
});

const showToast = (message, kind = 'success') => {
  let toast = document.querySelector('.app-toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.className = 'app-toast';
    toast.setAttribute('role', 'status');
    document.body.append(toast);
  }
  toast.textContent = message;
  toast.dataset.kind = kind;
  toast.classList.add('is-visible');
  window.clearTimeout(showToast.timeout);
  showToast.timeout = window.setTimeout(() => toast.classList.remove('is-visible'), 3200);
};

document.querySelectorAll('.success').forEach((message) => {
  showToast(message.textContent.trim());
  message.hidden = true;
});

document.addEventListener('error', (event) => {
  const image = event.target;
  if (!(image instanceof HTMLImageElement) || image.dataset.fallbackApplied) return;
  image.dataset.fallbackApplied = 'true';
  image.src = 'images/vangames-hero.png';
  image.alt = 'Game cover unavailable';
}, true);

document.querySelectorAll('.page-back').forEach((button) => {
  button.addEventListener('click', () => {
    document.body.classList.add('page-is-leaving');
    if (window.history.length > 1) {
      window.setTimeout(() => window.history.back(), 220);
      return;
    }
    window.setTimeout(() => window.location.assign(button.dataset.backFallback || 'index.php'), 220);
  });
});

const menuToggle = document.querySelector('.menu-toggle');
const sideMenu = document.querySelector('.side-menu');
const menuScrim = document.querySelector('.menu-scrim');
const menuClose = document.querySelector('.menu-close');
const setMenuOpen = (isOpen) => {
  document.body.classList.toggle('menu-is-open', isOpen);
  menuToggle?.setAttribute('aria-expanded', String(isOpen));
  menuToggle?.setAttribute('aria-label', isOpen ? 'Close menu' : 'Open menu');
  menuScrim?.setAttribute('aria-hidden', String(!isOpen));
  if (isOpen) window.setTimeout(() => sideMenu?.querySelector('a')?.focus(), 50);
};
menuToggle?.addEventListener('click', () => setMenuOpen(!document.body.classList.contains('menu-is-open')));
menuClose?.addEventListener('click', () => setMenuOpen(false));
menuScrim?.addEventListener('click', () => setMenuOpen(false));
sideMenu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setMenuOpen(false)));
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && document.body.classList.contains('menu-is-open')) {
    setMenuOpen(false);
    menuToggle?.focus();
  }
  if (event.key === 'Tab' && document.body.classList.contains('menu-is-open') && sideMenu) {
    const focusable = [...sideMenu.querySelectorAll('a, button:not([disabled])')];
    const first = focusable[0];
    const last = focusable.at(-1);
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
  }
});

document.addEventListener('click', async (event) => {
  const likeButton = event.target.closest('.like-button');
  if (likeButton) {
    event.preventDefault();
    const form = likeButton.closest('form');
    if (!form) return;
    likeButton.disabled = true;
    try {
      const response = await fetch('like_toggle.php', {method: 'POST', body: new FormData(form), credentials: 'same-origin'});
      if (response.url.includes('login.php')) {
        window.location.assign(response.url);
        return;
      }
      if (!response.ok) throw new Error('Like failed');
      const result = await response.json();
      if (!result.ok) throw new Error('Like failed');
      likeButton.classList.toggle('is-liked', result.liked);
      likeButton.setAttribute('aria-pressed', String(result.liked));
      likeButton.querySelector('.like-count').textContent = String(result.like_count);
      showToast(result.liked ? 'Added to your likes.' : 'Removed from your likes.');
    } catch (error) { console.error(error); showToast('Unable to update this like. Please try again.', 'error'); }
    likeButton.disabled = false;
    return;
  }
  const button = event.target.closest('.save-button');
  if (!button) return;
  event.preventDefault();
  const form = button.closest('form');
  if (!form) return;
  button.disabled = true;
  try {
    const response = await fetch('library_toggle.php', {method: 'POST', body: new FormData(form), credentials: 'same-origin'});
    if (response.url.includes('login.php')) {
      window.location.assign(response.url);
      return;
    }
    if (!response.ok) throw new Error('Save failed');
    const result = await response.json();
    if (!result.ok) throw new Error('Save failed');
    button.classList.toggle('is-saved', result.saved);
    button.querySelector('.heart').textContent = result.saved ? '♥' : '♡';
    showToast(result.saved ? 'Saved to My Library.' : 'Removed from My Library.');
  } catch (error) { console.error(error); showToast('Unable to update your library. Please try again.', 'error'); }
  button.disabled = false;
});

document.querySelectorAll('.review-composer, .review-studio__grid').forEach((composer) => {
  const select = composer.querySelector('#game_id');
  const preview = composer.querySelector('.selected-game-preview');
  if (!select || !preview) return;
  const image = preview.querySelector('img');
  const title = preview.querySelector('strong');
  const communityRating = preview.querySelector('em');
  const syncGamePreview = () => {
    const option = select.options[select.selectedIndex];
    const path = option?.dataset.image;
    if (!path) { preview.hidden = true; return; }
    image.src = path;
    image.alt = option.text + ' cover';
    title.textContent = option.text;
    const count = Number(option.dataset.count || 0);
    communityRating.textContent = count > 0
      ? '★ ' + option.dataset.average + ' · ' + count + ' community review' + (count === 1 ? '' : 's')
      : 'No community ratings yet';
    preview.hidden = false;
  };
  select.addEventListener('change', syncGamePreview);
  syncGamePreview();
});

document.querySelectorAll('.studio-rating').forEach((picker) => {
  const updateStars = () => {
    const selected = Number(picker.querySelector('input:checked')?.value || 0);
    picker.querySelectorAll('label').forEach((label) => {
      label.classList.toggle('is-selected', Number(label.querySelector('input').value) <= selected);
    });
  };
  picker.addEventListener('change', updateStars);
  updateStars();
});

const cookieNotice = document.querySelector('.cookie-notice');
if (cookieNotice) {
  const navigation = performance.getEntriesByType('navigation')[0];
  const returnedFromLogin = new URLSearchParams(window.location.search).has('cookie_notice');
  const shouldShowCookieNotice = navigation?.type === 'reload'
    || returnedFromLogin
    || !sessionStorage.getItem('vangames_cookie_notice_seen');

  cookieNotice.hidden = !shouldShowCookieNotice;
  if (shouldShowCookieNotice) {
    sessionStorage.setItem('vangames_cookie_notice_seen', '1');
  }
  if (returnedFromLogin) {
    const url = new URL(window.location.href);
    url.searchParams.delete('cookie_notice');
    window.history.replaceState({}, '', url);
  }
  cookieNotice.querySelectorAll('[data-cookie-choice]').forEach((button) => {
    button.addEventListener('click', () => {
      const choice = button.dataset.cookieChoice;
      document.cookie = 'vangames_cookie_consent=' + choice + '; max-age=31536000; path=/; SameSite=Lax';
      cookieNotice.hidden = true;
    });
  });
}

const adminDashboard = document.querySelector('.admin-dashboard');
const notificationMenu = document.querySelector('[data-notification-menu]');
if (notificationMenu instanceof HTMLElement) {
  const notificationTrigger = notificationMenu.querySelector('.notification-trigger');
  const notificationDropdown = notificationMenu.querySelector('.notification-dropdown');
  notificationTrigger?.addEventListener('click', async () => {
    const isOpening = notificationDropdown?.hasAttribute('hidden');
    if (notificationDropdown) notificationDropdown.toggleAttribute('hidden', !isOpening);
    notificationTrigger.setAttribute('aria-expanded', isOpening ? 'true' : 'false');
    if (!isOpening || !notificationMenu.querySelector('.notification-badge')) return;
    const body = new FormData();
    body.set('csrf_token', notificationMenu.dataset.csrfToken || '');
    try {
      const response = await fetch('notification_action.php', { method: 'POST', headers: { Accept: 'application/json' }, body, credentials: 'same-origin' });
      if (!response.ok) return;
      notificationMenu.querySelector('.notification-badge')?.remove();
      notificationMenu.querySelectorAll('.notification-item.is-unread').forEach((item) => item.classList.remove('is-unread'));
      notificationMenu.querySelector('.notification-dropdown__head span')?.remove();
    } catch (_) {
      // Opening notifications remains usable if the read receipt cannot be saved.
    }
  });
  document.addEventListener('click', (event) => {
    if (!notificationMenu.contains(event.target) && notificationDropdown && !notificationDropdown.hasAttribute('hidden')) {
      notificationDropdown.setAttribute('hidden', '');
      notificationTrigger?.setAttribute('aria-expanded', 'false');
    }
  });
}

const contactForm = document.querySelector('.page-contact .contact-card');
if (contactForm instanceof HTMLFormElement) {
  contactForm.addEventListener('submit', () => {
    const submitButton = contactForm.querySelector('button[type="submit"], button:not([type])');
    if (submitButton instanceof HTMLButtonElement && contactForm.checkValidity()) {
      submitButton.disabled = true;
      submitButton.textContent = 'Sending…';
      submitButton.setAttribute('aria-busy', 'true');
    }
  });
}

if (adminDashboard) {
  const asyncActions = new Set(['delete_game', 'delete_request', 'delete_review', 'review_visibility', 'user_status', 'request_status']);

  const getAdminItem = (form) => {
    const directItem = form.closest('[data-admin-item]');
    if (directItem) return directItem;
    const id = form.querySelector('[name="id"]')?.value;
    return [...adminDashboard.querySelectorAll('[data-admin-item]')]
      .find((item) => item.querySelector('[name="id"]')?.value === id) || null;
  };

  const showAdminFeedback = (message, isError = false) => {
    let feedback = document.querySelector('.admin-async-feedback');
    if (!feedback) {
      feedback = document.createElement('p');
      feedback.className = 'admin-async-feedback';
      document.body.append(feedback);
    }
    feedback.textContent = message;
    feedback.classList.toggle('is-error', isError);
    window.setTimeout(() => feedback?.remove(), 2600);
  };

  adminDashboard.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const action = form.querySelector('[name="action"]')?.value;
    if (!asyncActions.has(action)) return;

    event.preventDefault();
    const submitButton = form.querySelector('button[type="submit"], button:not([type])');
    const originalLabel = submitButton?.textContent;
    if (submitButton) {
      submitButton.disabled = true;
      submitButton.setAttribute('aria-busy', 'true');
    }

    try {
      const response = await fetch('admin_action.php', {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: new FormData(form),
        credentials: 'same-origin',
      });
      const contentType = response.headers.get('content-type') || '';
      if (!contentType.includes('application/json')) throw new Error('Your session expired. Please sign in again.');
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || 'Unable to save the change.');

      const item = getAdminItem(form);
      if (action.startsWith('delete_')) {
        if (item) {
          item.remove();
        }
      } else if (action === 'review_visibility') {
        const visibility = form.querySelector('[name="visibility"]');
        const isHidden = visibility?.value === 'hide';
        if (visibility) visibility.value = isHidden ? 'show' : 'hide';
        if (submitButton) submitButton.textContent = isHidden ? 'Show review' : 'Hide review';
        const status = item?.querySelector('.request-status');
        if (status) status.textContent = isHidden ? 'Hidden' : 'Visible';
        item?.classList.toggle('is-hidden', isHidden);
      } else if (action === 'request_status') {
        const status = item?.querySelector('.request-status');
        const selectedStatus = form.querySelector('select[name="status"]')?.value;
        if (status && selectedStatus) status.textContent = selectedStatus;
        if (submitButton && originalLabel) {
          submitButton.textContent = 'Updated';
          window.setTimeout(() => { if (submitButton.isConnected) submitButton.textContent = originalLabel; }, 1200);
        }
      } else if (submitButton && originalLabel) {
        submitButton.textContent = 'Saved';
        window.setTimeout(() => { if (submitButton.isConnected) submitButton.textContent = originalLabel; }, 1200);
      }
      showAdminFeedback(result.message);
    } catch (error) {
      if (submitButton && originalLabel) submitButton.textContent = originalLabel;
      showAdminFeedback(error instanceof Error ? error.message : 'Unable to save the change.', true);
    } finally {
      if (submitButton?.isConnected) {
        submitButton.disabled = false;
        submitButton.removeAttribute('aria-busy');
      }
    }
  });
}

const syncScrollbarWidth = () => {
  document.documentElement.style.setProperty('--vangames-scrollbar-width', `${Math.max(0, window.innerWidth - document.documentElement.clientWidth)}px`);
};
syncScrollbarWidth();
window.addEventListener('resize', syncScrollbarWidth, { passive: true });

const featuredHero = document.querySelector('.hero--gameplay');
const heroThemeButtons = document.querySelectorAll('[data-hero-theme]');
if (featuredHero && heroThemeButtons.length) {
  const heroVideo = featuredHero.querySelector('.hero__video');
  const pubgDuration = 8500;
  let pubgTimer;
  let heroVideoRequested = false;
  let heroVideoLoadPromise;

  const loadHeroVideo = () => {
    if (!heroVideo) return Promise.resolve(null);
    if (heroVideoRequested) return heroVideoLoadPromise;

    const source = heroVideo.querySelector('source[data-src]');
    if (!source) return Promise.resolve(heroVideo);

    heroVideoRequested = true;
    source.src = source.dataset.src;
    source.removeAttribute('data-src');
    heroVideo.load();

    heroVideoLoadPromise = new Promise((resolve) => {
      heroVideo.addEventListener('canplay', () => resolve(heroVideo), { once: true });
    });
    return heroVideoLoadPromise;
  };

  const showHeroTheme = (theme, restartVideo = true) => {
    const isPubg = theme === 'pubg';
    window.clearTimeout(pubgTimer);
    featuredHero.classList.toggle('is-pubg-theme', isPubg);
    heroThemeButtons.forEach((item) => {
      const active = item.dataset.heroTheme === theme;
      item.classList.toggle('is-active', active);
      item.setAttribute('aria-pressed', String(active));
    });

    if (isPubg) {
      heroVideo?.pause();
      pubgTimer = window.setTimeout(() => showHeroTheme('lien-quan'), pubgDuration);
      return;
    }

    if (heroVideo && restartVideo) {
      loadHeroVideo().then((video) => {
        if (!video || featuredHero.classList.contains('is-pubg-theme')) return;
        video.currentTime = 0;
        video.play().catch(() => {});
      });
    }
  };

  heroVideo?.addEventListener('ended', () => showHeroTheme('pubg'));
  heroThemeButtons.forEach((button) => {
    button.addEventListener('click', () => {
      showHeroTheme(button.dataset.heroTheme);
    });
  });

  showHeroTheme('lien-quan', false);
  if (heroVideo) {
    const startHeroVideo = () => heroVideo.play().catch(() => {});
    if (heroVideo.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) {
      startHeroVideo();
    } else {
      heroVideo.addEventListener('canplay', startHeroVideo, { once: true });
    }
  }
}
