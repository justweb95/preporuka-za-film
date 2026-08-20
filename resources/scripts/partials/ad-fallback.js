/**
 * AdSense lifecycle za .ad-slot mesta.
 *
 * Dve stvari:
 *
 * 1) PUSH — Googleov standardni inline `push({})` ovde ne radi, jer vecina
 *    reklamnih mesta zivi u sekcijama koje startuju kao `hidden` (pf_game,
 *    movie_quiz_game, higher_lower_game, game_results). Push na skriven
 *    element sirine 0 znaci "availableWidth=0" i slot trajno ostaje prazan.
 *    Zato cekamo preko ResizeObserver-a da <ins> stvarno dobije dimenzije
 *    pa tek onda pushujemo — tacno jednom po elementu.
 *
 * 2) FALLBACK — svaki .ad-slot pocinje u fallback stanju (placements/ad-slot.css).
 *    Kad AdSense javi data-ad-status="filled", slot prelazi u
 *    data-ad-state="filled" i fallback banner se sklanja. Ako do FILL_TIMEOUT
 *    nista ne stigne (blokiran AdSense, nema fill, nema slot ID), ostaje fallback.
 */

const FILL_TIMEOUT = 3000;
const SLOT_SELECTOR = '.ad-slot';

/**
 * Pushuj <ins> cim ima nenultu sirinu. Vraca true ako je push obavljen.
 */
function pushAd(ins) {
  if (ins.dataset.adPushed === '1') {
    return true;
  }

  if (!ins.offsetWidth) {
    return false;
  }

  ins.dataset.adPushed = '1';

  try {
    (window.adsbygoogle = window.adsbygoogle || []).push({});
  } catch (error) {
    console.error('AdSense push nije uspeo:', error);
  }

  return true;
}

/**
 * Sacekaj da <ins> dobije dimenzije (npr. kad se otvori sekcija igre) pa pushuj.
 */
function schedulePush(ins) {
  if (pushAd(ins)) {
    return;
  }

  if (typeof ResizeObserver !== 'function') {
    return;
  }

  const observer = new ResizeObserver(() => {
    if (pushAd(ins)) {
      observer.disconnect();
    }
  });

  observer.observe(ins);
}

function readState(slot) {
  const ins = slot.querySelector('ins.adsbygoogle');

  if (!ins) {
    return 'fallback';
  }

  const status = ins.getAttribute('data-ad-status');

  if (status === 'filled') {
    return 'filled';
  }

  if (status === 'unfilled') {
    return 'fallback';
  }

  return null; // jos ceka odgovor
}

function watchSlot(slot) {
  if (slot.dataset.adWatched === '1') {
    return;
  }
  slot.dataset.adWatched = '1';

  const ins = slot.querySelector('ins.adsbygoogle');

  if (!ins) {
    slot.dataset.adState = 'fallback';
    return;
  }

  schedulePush(ins);

  const settle = () => {
    const state = readState(slot);

    if (state) {
      slot.dataset.adState = state;
      return true;
    }

    return false;
  };

  if (settle()) {
    return;
  }

  const observer = new MutationObserver(() => {
    if (settle()) {
      observer.disconnect();
    }
  });

  observer.observe(ins, {
    attributes: true,
    attributeFilter: ['data-ad-status'],
  });

  // Odbrojavanje krece tek od trenutka kad je slot stvarno pushovan,
  // da skrivene sekcije ne bi istekle u fallback pre nego sto se otvore.
  const startTimeout = () => {
    if (ins.dataset.adPushed !== '1') {
      window.setTimeout(startTimeout, 500);
      return;
    }

    window.setTimeout(() => {
      observer.disconnect();

      if (!slot.dataset.adState) {
        slot.dataset.adState = 'fallback';
      }
    }, FILL_TIMEOUT);
  };

  startTimeout();
}

/**
 * Pokreni na svim slotovima u datom kontejneru.
 * Zovi rucno posle AJAX renderovanja (npr. paginacija kategorija).
 */
export function initAdFallback(root = document) {
  root.querySelectorAll(SLOT_SELECTOR).forEach(watchSlot);
}

initAdFallback();

window.initAdFallback = initAdFallback;
