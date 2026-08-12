{{--
  "Koji bi radije gledao?" - jedno A/B poredjenje trenutnog filma i nasumicnog slicnog filma.
  Protivnik i procenti idu preko AJAX-a (pzfilm_versus_matchup / pzfilm_versus_vote), isti
  "ucitaj posle page load-a" pattern kao ostatak stranice. Vizuelno reciklira VS-card jezik iz
  Ili-Ili igre (hot-or-not-game.blade.php / hot-or-not.css), samo bez elimination-turnira - jedno
  poredjenje po poseti stranice.
--}}
<section class="sm-versus-section" data-versus-widget hidden aria-label="Koji bi radije gledao">
  <div class="sm-for-who-orbs sm-versus-orbs" aria-hidden="true">
    <span class="sm-for-who-orb sm-for-who-orb--1 sm-versus-orb--green"></span>
    <span class="sm-for-who-orb sm-for-who-orb--2 sm-versus-orb--orange"></span>
    <span class="sm-for-who-orb sm-for-who-orb--3 sm-versus-orb--green"></span>
  </div>

  <div class="sm-versus-holder container">
    <div class="sm-versus-header">
      <h2>Koji film bi radije gledao?</h2>
      <p>Glasaj i vidi šta bira zajednica – bez registracije, jedan klik.</p>
    </div>

    <div class="sm-versus-game-holder">
      <article class="sm-versus-card sm-versus-card--current" data-versus-card="current"></article>
      <div class="sm-versus-devider"><span>ILI</span></div>
      <article class="sm-versus-card sm-versus-card--opponent" data-versus-card="opponent"></article>
    </div>

    <div class="sm-versus-cta" data-versus-cta hidden>
      <a href="#" class="sm-versus-cta-btn" data-versus-cta-link>Pogledaj pobednika</a>
    </div>

    <div class="sm-versus-games-teaser">
      <p class="sm-versus-games-teaser-title">Ne možeš da se odlučiš? Neka odluči igra!</p>
      <p class="sm-versus-games-teaser-text">Dva brza načina da za par sekundi nađeš savršen film za večeras.</p>
      <div class="sm-versus-games-teaser-actions">
        <a href="{{ home_url() }}/ili" class="sm-versus-games-teaser-btn">Igraj Ili-Ili</a>
        <a href="{{ home_url() }}/vise-manje" class="sm-versus-games-teaser-btn sm-versus-games-teaser-btn--alt">Igraj Više ili Manje</a>
      </div>
    </div>
  </div>
</section>
