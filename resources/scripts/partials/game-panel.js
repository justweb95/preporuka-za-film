// v4.9 (2): zajednički panel posle igre - kartica sa glavnim dugmetom "Podeli rezultat", naslovom
// ("Dok čekaš sledeću zagonetku" na Pogodi film, "Igraj još" na ostalim igrama) i 2-3 dugmeta ka drugim
// igrama (server ih renderuje u <template id="pz-game-links-tpl"> sa ispravnim linkovima).
//
// renderGamePanel(host, { game, title, lines: [{ cls, text }], share: () => ({ game, text }), extra })
//  - host: element u koji se panel dodaje (na kraj); postojeći panel se osvežava
//  - lines: redovi statusa (rezultat, niz, odbrojavanje); element sa cls se može kasnije menjati
//  - extra: opciono dugme pre deljenja ({ label, onClick }), npr. "Sledeća zagonetka"
import { mountShareButton } from '@scripts/partials/game-share.js';

export function renderGamePanel(host, opts = {}) {
  if (!host) return null;
  let panel = host.querySelector('.pz-game-panel');
  if (!panel) {
    panel = document.createElement('div');
    panel.className = 'pz-game-panel';
    panel.innerHTML = `
      <div class="pz-game-panel-status"></div>
      <div class="pz-game-panel-actions"></div>
      <p class="pz-game-panel-title"></p>
      <div class="pz-game-panel-games"></div>`;
    const tpl = document.getElementById('pz-game-links-tpl');
    if (tpl) panel.querySelector('.pz-game-panel-games').appendChild(tpl.content.cloneNode(true));
    host.appendChild(panel);
  }
  const status = panel.querySelector('.pz-game-panel-status');
  status.innerHTML = '';
  (opts.lines || []).forEach((l) => {
    if (!l || (!l.text && !l.keep)) return;
    const p = document.createElement('p');
    p.className = `pz-game-panel-line ${l.cls || ''}`.trim();
    p.textContent = l.text || '';
    status.appendChild(p);
  });
  status.hidden = !status.children.length;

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
  if (opts.share) mountShareButton(actions, opts.share);

  panel.querySelector('.pz-game-panel-title').textContent = opts.title || 'Igraj još';
  panel.hidden = false;
  return panel;
}

export function removeGamePanel(host) {
  host?.querySelector('.pz-game-panel')?.remove();
}
