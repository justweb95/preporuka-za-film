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
 *    data-ad-state="filled" i fallback banner se sklanja. Ako fill nikad ne
 *    stigne (blokiran AdSense, nema fill, nema slot ID), ostaje fallback.
 */

const SLOT_SELECTOR = '.ad-slot';
const IFRAME_GRACE = 6000;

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

  return null; // jos ceka odgovor — data-ad-status je jedini merodavan izvor
}

/*
 * Krajnja nuzda: AdSense nije postavio data-ad-status ni posle IFRAME_GRACE ms,
 * a u slotu stoji iframe sa ozbiljnom visinom. Tek tada ga smatramo popunjenim.
 *
 * Ovo NAMERNO nije deo readState(): AdSense ubaci iframe PRE nego sto odluci
 * ima li oglasa, pa je ranija verzija koja je odmah gledala iframe proglasavala
 * slot popunjenim, sakrivala fallback i gasila observer — a kad bi Google posle
 * javio "unfilled", niko vise nije slusao. Ostajala je prazna kutija bez oglasa
 * i bez fallback-a.
 */
function looksFilledLate(slot) {
  const ins = slot.querySelector('ins.adsbygoogle');

  if (!ins || ins.getAttribute('data-ad-status')) {
    return false;
  }

  const frame = ins.querySelector('iframe');

  return Boolean(frame && frame.clientHeight > 50);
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
    }

    return state === 'filled';
  };

  if (settle()) {
    return;
  }

  // Observer se gasi TEK kad je slot popunjen — nikad po tajmeru.
  //
  // Ranije je posle 3s gasio sam sebe i zakivao stanje na fallback. AdSense ume
  // da popuni slot i znatno kasnije (spora mreza, tek otvorena sekcija igre,
  // lazy fill), a kod card/infeed formata fallback je APSOLUTNI sloj PREKO
  // reklame — pa bi kasni fill ostao nevidljiv: oglas posluzen i naplacen kao
  // impresija, a korisnik ga ne vidi. Fallback je ionako podrazumevano stanje
  // preko CSS-a, pa tajmer nista nije ni dobijao.
  const observer = new MutationObserver(() => {
    if (settle()) {
      observer.disconnect();
    }
  });

  observer.observe(ins, {
    attributes: true,
    attributeFilter: ['data-ad-status'],
    childList: true,
    subtree: true,
  });

  // Observer i dalje radi posle ovoga — ako Google kasnije javi pravo stanje,
  // ono nadjacava ovu procenu.
  window.setTimeout(() => {
    if (!slot.dataset.adState && looksFilledLate(slot)) {
      slot.dataset.adState = 'filled';
    }
  }, IFRAME_GRACE);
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
