<section class="pf-game" id="pf_game" hidden>
  {{-- Mobilni slot iznad igre, van .pf-game-layout (flex red). --}}
  <div class="ad-mobile-slot container">
    @include('placements.mobile-inline')
  </div>

  <div class="pf-game-layout container">

    @include('placements.vertical-600-300', ['ad_slot' => 'pogodi-film-sidebar'])

    <div class="pf-game-holder">

      <div class="pf-top-actions">
        <button class="pf-back-home-btn" type="button">
          <svg width="20" height="16" viewBox="0 0 20 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M5 7L1 11M1 11L5 15M1 11H14C16.7614 11 19 8.76142 19 6C19 3.23858 16.7614 1 14 1H9" stroke="#F57C36" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </button>
        <p class="pf-attempts-counter">Pokušaj <strong id="pf-attempt-current">1</strong> od <span id="pf-attempt-max">6</span></p>
        {{-- v4.9 (4): niz po žanru - životi i bodovi --}}
        <div class="pf-run-info" id="pf-run-info" hidden>
          <span class="pf-lives" id="pf-lives" role="img" aria-label="Preostalo života 3"></span>
          <span class="pf-run-score" id="pf-run-score"></span>
        </div>
      </div>

      {{-- v4.9 (3): tajmer od 15 s po pokušaju --}}
      <div class="pf-timer" id="pf-timer" aria-live="off">
        <span class="pf-timer-text" id="pf-timer-text">15 s</span>
        <span class="pf-timer-track"><span class="pf-timer-bar" id="pf-timer-bar"></span></span>
      </div>

      <div class="pf-image-holder" oncontextmenu="return false;">
        <div id="pf-image" class="pf-image" role="img" aria-label="Zamućen kadar iz filma - pogodi naslov"></div>
      </div>

      <div class="pf-guess-holder">
        <div class="pf-options-grid" id="pf-options-grid"></div>

        <ul class="pf-hints-list" id="pf-hints-list"></ul>

        <div class="pf-feedback" id="pf-feedback"></div>
      </div>

    </div>

    @include('placements.vertical-600-300', ['ad_slot' => 'pogodi-film-sidebar'])

  </div>
  {{-- v4.10.1 (2): panel posle igre - preko cele širine sadržaja, ispod kolona igre (popunjava pogodi-film.js) --}}
  <div class="pf-after-host container" id="pf-after-host"></div>
</section>
