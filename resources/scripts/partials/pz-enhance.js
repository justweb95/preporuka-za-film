// B2/B3: mala poboljšanja za stranice filma i glumca. Sav sadržaj je već u HTML-u (SEO);
// ovde samo: izbor zemlje u "Gde gledati", trejler na klik, "prikaži još" i fade-in pri skrolovanju.
// Ništa u vrhu stranice (H1, glavna slika) se ne animira; poštuje se prefers-reduced-motion.

function initWatchCountries(root = document) {
  root.querySelectorAll('[data-watch-section]').forEach((section) => {
    const tabs = Array.from(section.querySelectorAll('[data-watch-country]'));
    const panels = Array.from(section.querySelectorAll('[data-watch-panel]'));
    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const cc = tab.dataset.watchCountry;
        tabs.forEach((t) => {
          const on = t === tab;
          t.classList.toggle('is-active', on);
          t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        panels.forEach((p) => { p.hidden = p.dataset.watchPanel !== cc; });
      });
    });
    // v4.10 (7): dugmad sa zastavicama u praznom stanju prebacuju na zemlju koja ima ponudu
    section.querySelectorAll('[data-watch-jump]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const tab = tabs.find((t) => t.dataset.watchCountry === btn.dataset.watchJump);
        if (tab) { tab.click(); tab.focus(); }
      });
    });
  });
}

function initTrailerFacade(root = document) {
  root.querySelectorAll('[data-trailer-facade]').forEach((frame) => {
    const btn = frame.querySelector('button');
    if (!btn) return;
    btn.addEventListener('click', () => {
      const iframe = document.createElement('iframe');
      iframe.src = frame.dataset.embed;
      iframe.title = btn.getAttribute('aria-label') || 'Video';
      iframe.allow = 'autoplay; encrypted-media; picture-in-picture';
      iframe.allowFullscreen = true;
      iframe.width = '480';
      iframe.height = '270';
      frame.replaceChildren(iframe);
    }, { once: true });
  });
}

function initShowMore(root = document) {
  root.querySelectorAll('[data-show-more]').forEach((btn) => {
    const target = document.getElementById(btn.getAttribute('aria-controls'));
    if (!target) return;
    btn.hidden = false;
    btn.addEventListener('click', () => {
      const expanded = target.classList.toggle('is-expanded');
      btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      btn.textContent = expanded ? (btn.dataset.lessLabel || 'Prikaži manje') : (btn.dataset.moreLabel || 'Prikaži još');
    });
  });
}

function initReveal(root = document) {
  const items = Array.from(root.querySelectorAll('.pz-reveal'));
  if (!items.length) return;
  const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce || !('IntersectionObserver' in window)) return;
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      if (e.isIntersecting) {
        e.target.classList.add('is-visible');
        io.unobserve(e.target);
      }
    });
  }, { rootMargin: '0px 0px -10% 0px' });
  items.forEach((el) => {
    // Samo ono što je ispod prvog ekrana - vidljivo se nikad ne sakriva (bez treptanja i CLS-a).
    if (el.getBoundingClientRect().top > window.innerHeight) {
      el.classList.add('pz-reveal-armed');
      io.observe(el);
    }
  });
}

// "Gde gledati" popup: dugme i traka u hero delu (data-watch-open) otvaraju <dialog>.
function initWatchModal(root = document) {
  const modal = root.querySelector('[data-watch-modal]');
  if (!modal || typeof modal.showModal !== 'function') return;
  const close = () => { if (modal.open) modal.close(); };
  // v4.10 (10): fokus ostaje u prozoru (showModal), a posle zatvaranja se vraća na dugme koje ga je otvorilo.
  let opener = null;
  modal.addEventListener('close', () => { opener?.focus?.(); opener = null; });
  // Posle zatvaranja (X, klik van prozora, Esc) skloni #gde-gledati iz adrese.
  modal.addEventListener('close', () => {
    if (window.location.hash === '#gde-gledati') {
      history.replaceState(null, '', window.location.pathname + window.location.search);
    }
  });
  // v4.12 (5): GA4 watch_open pri otvaranju prozora, po obrascu cta_click (parametar placement).
  const track = (placement) => {
    try {
      if (typeof window.gtag === 'function') window.gtag('event', 'watch_open', { placement });
    } catch (e) { /* merenje ne sme da pokvari stranicu */ }
  };
  root.querySelectorAll('[data-watch-open]').forEach((el) => {
    el.addEventListener('click', (e) => {
      e.preventDefault();
      opener = el;
      modal.showModal();
      track(el.dataset.watchPlacement || 'film');
    });
  });
  modal.querySelector('[data-watch-close]')?.addEventListener('click', close);
  modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
  if (window.location.hash === '#gde-gledati') { modal.showModal(); track('url_hash'); }
}

export function initPzEnhance(root = document) {
  initWatchModal(root);
  initWatchCountries(root);
  initTrailerFacade(root);
  initShowMore(root);
  initReveal(root);
}
