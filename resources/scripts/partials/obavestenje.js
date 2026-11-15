// v4.9 (7): zatvaranje obaveštenja iznad zaglavlja - pamti se u localStorage (verzija poruke), GA4 obavestenje_zatvoreno.
// Sakrivanje pri sledećem učitavanju radi inline skript u <head> (klasa pz-obav-zatvoreno na <html>), pre prikaza.
export function initObavestenje() {
  const bar = document.getElementById('pz-obav');
  if (!bar) return;
  bar.querySelector('.pz-obav-close')?.addEventListener('click', () => {
    try { localStorage.setItem('pz_obavestenje_zatvoreno', bar.dataset.pzObav || 'v1'); } catch (e) { /* bez storage-a */ }
    document.documentElement.classList.add('pz-obav-zatvoreno');
    try {
      if (typeof window.gtag === 'function') window.gtag('event', 'obavestenje_zatvoreno', { verzija: bar.dataset.pzObav || 'v1' });
    } catch (e) { /* merenje ne sme da pokvari stranicu */ }
  });
}
