// v4.10 (2): panel posle igre (isti na svim igrama, bez fotografije):
//  - rezultat: levo naslov ("Tačno. Film je bio „Anora“.") i red sa pokušajem/vremenom, desno veliki broj poena;
//  - red sa nizom dana i odbrojavanjem, desno zeleno "Podeli rezultat" (i opciono dugme pre njega, npr. "Sledeća zagonetka");
//  - "Dok čekaš sledeću zagonetku" (Pogodi film) ili "Igraj još" i tri pločice igre (server ih renderuje u
//    <template id="pz-game-links-tpl">, partials/game-links.blade.php).
// v4.9 verzija (kartica sa redovima teksta) je u git istoriji: release-v4.9, resources/scripts/partials/game-panel.js.
//
// renderGamePanel(host, { heading, sub, points, pointsLabel, streak, countdown, share, extra, title })
//  - countdown: true = element .pz-gp-countdown za odbrojavanje (popunjava pozivalac)
import { mountShareButton } from '@scripts/partials/game-share.js';

export function renderGamePanel(host, opts = {}) {
  if (!host) return null;
  let panel = host.querySelector('.pz-game-panel');
  if (!panel) {
    panel = document.createElement('div');
    panel.className = 'pz-game-panel';
    panel.innerHTML = `
      <div class="pz-gp-head">
        <div class="pz-gp-head-text"><p class="pz-gp-heading"></p><p class="pz-gp-sub"></p></div>
        <div class="pz-gp-points"><span class="pz-gp-num"></span><span class="pz-gp-unit"></span></div>
      </div>
      <div class="pz-gp-row">
        <div class="pz-gp-row-text"><span class="pz-gp-streak"></span><span class="pz-gp-countdown" aria-live="off"></span></div>
        <div class="pz-game-panel-actions"></div>
      </div>
      <div class="pz-gp-more">
        <p class="pz-game-panel-title"></p>
        <div class="pz-game-panel-games pz-tiles"></div>
      </div>`;
    const tpl = document.getElementById('pz-game-links-tpl');
    if (tpl) panel.querySelector('.pz-game-panel-games').appendChild(tpl.content.cloneNode(true));
    host.appendChild(panel);
  }
  const set = (sel, text) => {
    const el = panel.querySelector(sel);
    el.textContent = text || '';
    el.hidden = !text;
  };
  set('.pz-gp-heading', opts.heading);
  set('.pz-gp-sub', opts.sub);
  const hasPoints = opts.points !== undefined && opts.points !== null && opts.points !== '';
  panel.querySelector('.pz-gp-points').hidden = !hasPoints;
  if (hasPoints) {
    panel.querySelector('.pz-gp-num').textContent = String(opts.points);
    panel.querySelector('.pz-gp-unit').textContent = opts.pointsLabel || 'poena';
  }
  panel.querySelector('.pz-gp-head').hidden = !opts.heading && !hasPoints;
  set('.pz-gp-streak', opts.streak);
  const cd = panel.querySelector('.pz-gp-countdown');
  cd.hidden = !opts.countdown;
  if (!opts.countdown) cd.textContent = '';

  const actions = panel.querySelector('.pz-game-panel-actions');
  actions.querySelector('.pz-game-panel-extra')?.remove();
  if (opts.extra) {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'pz-game-panel-extra';
    b.textContent = opts.extra.label;
    b.addEventListener('click', opts.extra.onClick);
    actions.prepend(b);
  }
  if (opts.share) {
    const btn = mountShareButton(actions, opts.share);
    // ikonica deljenja iz predloga (linija 2 px)
    if (btn && !btn.dataset.v410) {
      btn.dataset.v410 = '1';
      const svg = btn.querySelector('svg');
      if (svg) svg.outerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>';
    }
  } else {
    actions.querySelector('.pz-share-btn')?.setAttribute('hidden', '');
  }
  const row = panel.querySelector('.pz-gp-row');
  row.hidden = !opts.streak && !opts.countdown && !opts.share && !opts.extra;
  // v4.10.1 (4): bez niza i odbrojavanja nema prazne kutije - ostaje samo dugme
  row.classList.toggle('pz-gp-row--plain', !opts.streak && !opts.countdown);
  panel.querySelector('.pz-gp-row-text').hidden = !opts.streak && !opts.countdown;

  // v4.10.1 (4): dugme za zatvaranje u gornjem desnom uglu (40 px, SVG ✕), npr. preko igre Više ili manje
  let closeBtn = panel.querySelector('.pz-gp-close');
  if (opts.onClose && !closeBtn) {
    closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'pz-gp-close';
    closeBtn.setAttribute('aria-label', 'Zatvori');
    closeBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';
    panel.prepend(closeBtn);
  }
  if (closeBtn) {
    closeBtn.hidden = !opts.onClose;
    closeBtn.onclick = opts.onClose || null;
  }
  panel.classList.toggle('pz-game-panel--closable', Boolean(opts.onClose));

  panel.querySelector('.pz-game-panel-title').textContent = opts.title || 'Igraj još';
  panel.hidden = false;
  return panel;
}

export function removeGamePanel(host) {
  host?.querySelector('.pz-game-panel')?.remove();
}
