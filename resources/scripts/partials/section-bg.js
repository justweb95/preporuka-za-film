/**
 * v4.6 (2): pozadinske slike sekcija ispod pregiba. Sekcija ima data-pz-bg="<ime>"; CSS sliku učitava tek
 * kad sekcija dobije klasu pz-bg-in, a klasa se dodaje kad je sekcija ~400 px od ekrana. Iznad pregiba
 * nema ovih slika, pa ne utiču na LCP.
 */
export function initSectionBackgrounds() {
  const els = document.querySelectorAll('[data-pz-bg]');
  if (!els.length) return;
  if (!('IntersectionObserver' in window)) {
    els.forEach((el) => el.classList.add('pz-bg-in'));
    return;
  }
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      if (e.isIntersecting) {
        e.target.classList.add('pz-bg-in');
        io.unobserve(e.target);
      }
    });
  }, { rootMargin: '400px 0px' });
  els.forEach((el) => io.observe(el));
}
