// Header auto-hide na skrol: sakrij header kad se skroluje na dole (dobija se
// dodatni prostor na ekranu), pokazi ga cim korisnik krene da skroluje na
// gore. Radi identicno na desktopu i mobilnom - .header-main je position:
// sticky u oba slucaja, ovde samo dodajemo/uklanjamo klasu koja ga translate-uje
// van ekrana preko CSS transition-a (vidi header.css).

const header = document.querySelector('.header-main');

if (header) {
  const HIDE_THRESHOLD = header.offsetHeight; // ne sakrivaj dok je vrh stranice jos u prikazu
  const SCROLL_DELTA = 6; // ignorisi sitno "drhtanje" skrola (trackpad/mobile bounce)

  let lastScrollY = window.scrollY;
  let ticking = false;

  const isBurgerMenuOpen = () =>
    document.querySelector('.burger-menu-content')?.classList.contains('burger-active');

  const updateHeaderVisibility = () => {
    const currentScrollY = window.scrollY;
    const delta = currentScrollY - lastScrollY;

    if (isBurgerMenuOpen()) {
      // Mobilni meni je otvoren - header uvek ostaje vidljiv dok se ne zatvori.
      header.classList.remove('header-hidden');
    } else if (currentScrollY <= HIDE_THRESHOLD) {
      // Blizu vrha stranice - header uvek vidljiv.
      header.classList.remove('header-hidden');
    } else if (delta > SCROLL_DELTA) {
      // Skrol na dole - sakrij.
      header.classList.add('header-hidden');
    } else if (delta < -SCROLL_DELTA) {
      // Skrol na gore - pokazi.
      header.classList.remove('header-hidden');
    }

    lastScrollY = currentScrollY;
    ticking = false;
  };

  window.addEventListener(
    'scroll',
    () => {
      if (!ticking) {
        window.requestAnimationFrame(updateHeaderVisibility);
        ticking = true;
      }
    },
    { passive: true }
  );
}
