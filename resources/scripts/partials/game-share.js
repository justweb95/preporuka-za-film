// v4.2 (B2, B6): deljenje rezultata igre + GA4 događaji. Bez biblioteka.
//  - trackGame('game_start' | 'game_complete' | 'game_share', gameName, extra)
//  - mountShareButton(container, () => ({ game, text })) - dugme "Podeli rezultat"
//  Web Share API gde postoji, inače kopiranje u clipboard (uz poruku). Link ima UTM parametre.

import { showToast } from '@scripts/helpers/toastify-helper.js';

const GAME_SLUGS = {
  filmski_kviz: 'filmski-kviz',
  pogodi_film: 'pogodi-film',
  vise_manje: 'vise-manje',
  anketa: 'anketa',
};

/** GA4 događaj (gtag je učitan u head-u). Tiho ništa ako gtag nije dostupan (blokiran i sl.). */
export function trackGame(eventName, gameName, extra = {}) {
  try {
    if (typeof window.gtag === 'function') {
      window.gtag('event', eventName, { game_name: gameName, ...extra });
    }
  } catch (e) {
    // merenje nikad ne sme da pokvari igru
  }
}

/**
 * Link na igru sa UTM parametrima (utm_source=share&utm_medium=igra&utm_campaign=<slug>).
 * Deli se uvek sa stranice same igre, pa je osnova trenutna putanja (radi i lokalno pod /index.php/).
 */
export function gameShareUrl(gameName) {
  const target = new URL(window.location.pathname, window.location.origin);
  target.searchParams.set('utm_source', 'share');
  target.searchParams.set('utm_medium', 'igra');
  target.searchParams.set('utm_campaign', GAME_SLUGS[gameName] || gameName);
  return target.toString();
}

async function copyText(text) {
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(text);
      return true;
    }
  } catch (e) { /* pada na fallback ispod */ }
  try {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    const ok = document.execCommand('copy');
    ta.remove();
    return ok;
  } catch (e) {
    return false;
  }
}

/** Deli tekst + link. Vraća 'shared' | 'copied' | 'failed' | 'cancelled'. */
export async function shareResult(gameName, text) {
  const url = gameShareUrl(gameName);
  const full = `${text}\n${url}`;
  if (navigator.share) {
    try {
      await navigator.share({ text: full });
      trackGame('game_share', gameName, { method: 'web_share' });
      return 'shared';
    } catch (e) {
      if (e && e.name === 'AbortError') return 'cancelled';
    }
  }
  const ok = await copyText(full);
  if (ok) {
    trackGame('game_share', gameName, { method: 'clipboard' });
    try { showToast('Rezultat je kopiran - nalepi ga gde želiš.'); } catch (e) { /* bez toast-a */ }
    return 'copied';
  }
  try { showToast('Kopiranje nije uspelo.'); } catch (e) { /* bez toast-a */ }
  return 'failed';
}

/**
 * Ubacuje (ili osvežava) dugme "Podeli rezultat" na kraj kontejnera. getPayload() vraća
 * { game, text } u trenutku klika, da uvek deli poslednji rezultat.
 */
export function mountShareButton(container, getPayload, label = 'Podeli rezultat') {
  if (!container) return null;
  let btn = container.querySelector('.pz-share-btn');
  if (!btn) {
    btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pz-share-btn';
    btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M18 16.1c-.8 0-1.5.3-2 .8l-7.1-4.1c.1-.3.1-.5.1-.8s0-.5-.1-.8L16 7.1c.5.5 1.2.8 2 .8 1.7 0 3-1.3 3-3s-1.3-3-3-3-3 1.3-3 3c0 .3 0 .5.1.8L8 9.8C7.5 9.3 6.8 9 6 9c-1.7 0-3 1.3-3 3s1.3 3 3 3c.8 0 1.5-.3 2-.8l7.1 4.2c-.1.2-.1.5-.1.7 0 1.6 1.3 2.9 2.9 2.9s2.9-1.3 2.9-2.9-1.2-3-2.8-3Z"/></svg><span></span>';
    btn.addEventListener('click', async () => {
      const payload = getPayload();
      if (payload && payload.text) {
        await shareResult(payload.game, payload.text);
      }
    });
    container.appendChild(btn);
  }
  btn.querySelector('span').textContent = label;
  btn.hidden = false;
  return btn;
}
