// v4.3: pozivi ka "Brzoj preporuci" i igrama.
//  - Traka "Prvo pitanje" (.pz-brza): izbor čipova, Poništi / Nastavi -> /anketa/?p1=...&izvor=...
//  - Završni blok (.pz-brza-end): red "Pogodi film dana" pokazuje niz i odbrojavanje ako je danas odigrano.
//  - GA4: cta_view (jednom po mestu, kad je blok >= 50% vidljiv) i cta_click; parametri placement, cta_type.
// Sve je već u HTML-u (server); JS samo menja stanje/tekst - bez pomeranja okoline.

const PF_TZ = 'Europe/Belgrade';

function ga(eventName, params) {
  try {
    if (typeof window.gtag === 'function') window.gtag('event', eventName, params);
  } catch (e) { /* merenje ne sme da pokvari stranicu */ }
}

// function ctaParams(el, extra = {}) {
//   return { placement: el.dataset.pzCta || '', cta_type: el.dataset.ctaType || 'dugme', ...extra };
// }
// v4.14 (kampanja): campaign (data-cta-campaign) i creative (data-cta-creative, redni broj slike banera) samo kad postoje.
function ctaParams(el, extra = {}) {
  const p = { placement: el.dataset.pzCta || '', cta_type: el.dataset.ctaType || 'dugme' };
  if (el.dataset.ctaCampaign) p.campaign = el.dataset.ctaCampaign;
  if (el.dataset.ctaCreative) p.creative = el.dataset.ctaCreative;
  if (el.dataset.ctaSlot) p.slot = el.dataset.ctaSlot; // v4.14.3
  return { ...p, ...extra };
}

/* ---------- GA4: cta_view / cta_click za sve [data-pz-cta] ---------- */
function initCtaTracking() {
  const blocks = Array.from(document.querySelectorAll('[data-pz-cta]'));
  if (!blocks.length) return;
  const seen = new Set();
  const markSeen = (el) => {
    // const key = el.dataset.pzCta;
    // v4.14.3: mesto sa rednim brojem (baner sponzora: data-cta-slot) šalje svoj cta_view; ostali blokovi jednom po placement-u.
    const key = el.dataset.ctaSlot ? `${el.dataset.pzCta}:${el.dataset.ctaSlot}` : el.dataset.pzCta;
    if (seen.has(key)) return;
    seen.add(key);
    ga('cta_view', ctaParams(el));
  };
  if ('IntersectionObserver' in window) {
    // v4.14: blok viši od dva ekrana (npr. Filmske premijere sa ulaznicom i TV redom na telefonu) nikad nije 50% vidljiv -
    // računa se kao viđen i kad zauzima bar pola ekrana. Ranije: if (e.isIntersecting && e.intersectionRatio >= 0.5) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((e) => {
        const halfScreen = e.rootBounds && e.intersectionRect.height >= e.rootBounds.height * 0.5;
        if (e.isIntersecting && (e.intersectionRatio >= 0.5 || halfScreen)) {
          markSeen(e.target);
          e.target.classList.add('is-in-view'); // jednokratno "zasijavanje" čipova (CSS)
          io.unobserve(e.target);
        }
      });
    }, { threshold: [0, 0.1, 0.2, 0.3, 0.4, 0.5] }); // v4.14: ranije [0.5]
    blocks.forEach((b) => io.observe(b));
  }
  // Klikovi na obične linkove u blokovima (traka šalje svoj cta_click na "Nastavi").
  blocks.forEach((b) => {
    // const links = b.matches('[data-cta-click]') ? [b] : Array.from(b.querySelectorAll('[data-cta-click]'));
    // v4.14: blok u bloku (TV red home_tv u sekciji home_premijere) - link pripada samo najbližem bloku.
    const links = b.matches('[data-cta-click]') ? [b] : Array.from(b.querySelectorAll('[data-cta-click]')).filter((a) => a.closest('[data-pz-cta]') === b);
    links.forEach((a) => {
      // a.addEventListener('click', () => ga('cta_click', ctaParams(b, { link: a.textContent.trim().slice(0, 40) })));
      // v4.13: link može da ima sopstveni data-cta-type (npr. Filmske premijere: kartica / procitaj / trejler).
      a.addEventListener('click', () => ga('cta_click', ctaParams(b, {
        link: a.textContent.replace(/\s+/g, ' ').trim().slice(0, 40),
        ...(a !== b && a.dataset.ctaType ? { cta_type: a.dataset.ctaType } : {}),
      })));
    });
  });
}

/* ---------- Traka "Prvo pitanje" ---------- */
function initStrip(strip) {
  const chips = Array.from(strip.querySelectorAll('.pz-brza-chip'));
  const actions = strip.querySelector('.pz-brza-actions');
  const next = strip.querySelector('.pz-brza-next');
  const reset = strip.querySelector('.pz-brza-reset');
  const multi = strip.dataset.multi === '1';
  const base = strip.dataset.anketa;
  if (!chips.length || !actions || !next || !base) return;

  const selected = () => chips.filter((c) => c.getAttribute('aria-pressed') === 'true').map((c) => c.dataset.p1);
  const update = () => {
    const sel = selected();
    const url = new URL(base, window.location.origin);
    if (sel.length) url.searchParams.set('p1', sel.join(','));
    next.href = url.toString();
    const on = sel.length > 0;
    strip.classList.toggle('has-choice', on);
    actions.setAttribute('aria-hidden', on ? 'false' : 'true');
    [next, reset].forEach((el) => { el.tabIndex = on ? 0 : -1; });
  };

  // v4.10.1 (5): na telefonu (traka uža od 560 px) Nastavi stoji na desnom kraju reda čipova (132 px) -
  // izabrani čip se pomera tako da ostane vidljiv levo od dugmeta.
  const chipsBox = strip.querySelector('.pz-brza-chips');
  const keepChipVisible = (chip) => {
    if (!chipsBox || strip.clientWidth >= 560 || chip.getAttribute('aria-pressed') !== 'true') return;
    const reserved = 132 + 8;
    const box = chipsBox.getBoundingClientRect();
    const r = chip.getBoundingClientRect();
    const overRight = (r.right - box.left) - (chipsBox.clientWidth - reserved);
    const overLeft = r.left - box.left - 8;
    if (overRight > 0) chipsBox.scrollBy({ left: overRight, behavior: 'smooth' });
    else if (overLeft < 0) chipsBox.scrollBy({ left: overLeft, behavior: 'smooth' });
  };

  chips.forEach((chip) => {
    chip.addEventListener('click', () => {
      const pressed = chip.getAttribute('aria-pressed') === 'true';
      if (!multi) chips.forEach((c) => c.setAttribute('aria-pressed', 'false'));
      // v4.10 (6): ponovni dodir izabranog čipa poništava izbor (na telefonu nema dugmeta Poništi).
      // Ranije: chip.setAttribute('aria-pressed', pressed && multi ? 'false' : 'true');
      chip.setAttribute('aria-pressed', pressed ? 'false' : 'true');
      update();
      keepChipVisible(chip);
    });
  });
  reset.addEventListener('click', () => {
    chips.forEach((c) => c.setAttribute('aria-pressed', 'false'));
    update();
    chips[0].focus();
  });
  next.addEventListener('click', () => {
    ga('cta_click', ctaParams(strip, { answers: selected().length }));
  });
  update();
}

/* ---------- Red "Pogodi film dana" u završnom bloku ---------- */
function siteDate() {
  try {
    return new Intl.DateTimeFormat('en-CA', { timeZone: PF_TZ, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
  } catch (e) {
    return '';
  }
}
function localDate() {
  const n = new Date();
  return `${n.getFullYear()}-${String(n.getMonth() + 1).padStart(2, '0')}-${String(n.getDate()).padStart(2, '0')}`;
}
function secondsToMidnight() {
  try {
    const p = Object.fromEntries(new Intl.DateTimeFormat('en-GB', { timeZone: PF_TZ, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).formatToParts(new Date()).map((x) => [x.type, x.value]));
    return Math.max(0, 86400 - ((Number(p.hour) % 24) * 3600 + Number(p.minute) * 60 + Number(p.second)));
  } catch (e) {
    return 0;
  }
}
function hms(t) {
  return [Math.floor(t / 3600), Math.floor((t % 3600) / 60), t % 60].map((x) => String(x).padStart(2, '0')).join(':');
}

function initDailyRow(row) {
  let played = null;
  let streak = null;
  try {
    played = localStorage.getItem(`pzfilm_pf_played_${localDate()}`);
    streak = JSON.parse(localStorage.getItem('pzfilm_pf_streak') || 'null');
  } catch (e) {
    return; // storage nedostupan - ostaje tekst sa servera
  }
  if (!played) return;
  // v4.8: prazan red ispod dugmadi završnog bloka posta (rezervisana visina) - popunjava se samo posle igre
  const link = row.querySelector('.pz-daily-text') || row;
  const count = streak && streak.last === siteDate() ? streak.count : (streak && streak.count) || 1;
  const days = 'dana'; // "Niz od 1 dana", "od 5 dana" (genitiv)
  const tick = () => {
    const left = secondsToMidnight();
    link.textContent = `Niz od ${count} ${days}. Nova zagonetka za ${hms(left)}`;
  };
  tick();
  setInterval(tick, 1000);
}

export function initBrzaPreporuka() {
  document.querySelectorAll('.pz-brza').forEach(initStrip);
  document.querySelectorAll('[data-pf-daily]').forEach(initDailyRow);
  initCtaTracking();
}
