<section class="pf-holder pf-home" id="pf_home">
  <div class="pf-home-layout container">

    <div class="pf-home-left">
      <p class="pf-subheading">Nova zagonetka svaki dan</p>
      <h1 class="pf-heading">Pogodi Film Dana</h1>

      <div class="pf-how-to-play">
        <div class="pf-step">
          <span class="pf-step-num">1</span>
          <p>Vidiš zamućen kadar iz filma i imaš 15 sekundi po pokušaju.</p>
        </div>
        <div class="pf-step">
          <span class="pf-step-num">2</span>
          <p>Biraš jedan od 6 ponuđenih naslova, a svaki promašaj otkriva novi trag.</p>
        </div>
        <div class="pf-step">
          <span class="pf-step-num">3</span>
          <p>Što ranije pogodiš i što ti ostane više sekundi, to više poena.</p>
        </div>
      </div>

      <button class="pf-start-btn" type="button">Počni igru</button>
      <p class="pf-already-played" id="pf-already-played" hidden>Već si odigrao današnju zagonetku. Vrati se sutra za novu.</p>

      {{-- v4.3 (1g): "Igraj po žanru" - neograničeno zagonetki iz izabranog žanra (?zanr=, canonical /pogodi-film/). --}}
      @php
        $pz_genres = function_exists('pzfilm_guess_genres') ? pzfilm_guess_genres() : [];
        $pz_zanr = isset($_GET['zanr']) ? sanitize_key(wp_unslash($_GET['zanr'])) : '';
        $pz_zanr_name = '';
        foreach ($pz_genres as $g) { if ($g['slug'] === $pz_zanr) { $pz_zanr_name = $g['name']; } }
        $pz_base = get_permalink();
      @endphp
      @if(!empty($pz_genres))
        <div class="pf-genre-picker" id="pf-genre-picker" data-zanr="{{ $pz_zanr_name ? $pz_zanr : '' }}" data-zanr-name="{{ $pz_zanr_name }}">
          <p class="pf-genre-title">{{ $pz_zanr_name ? 'Niz po žanru ' . $pz_zanr_name . ', 3 života, 3 pokušaja po zagonetki' : 'Ili igraj niz po žanru, dok imaš živote' }}</p>
          <ul class="pf-genre-chips">
            @foreach($pz_genres as $g)
              <li><a class="pf-genre-chip{{ $g['slug'] === $pz_zanr ? ' is-active' : '' }}" href="{{ add_query_arg('zanr', $g['slug'], $pz_base) }}" @if($g['slug'] === $pz_zanr) aria-current="true" @endif>{{ $g['name'] }}</a></li>
            @endforeach
            @if($pz_zanr_name)
              <li><a class="pf-genre-chip pf-genre-chip--daily" href="{{ $pz_base }}">← Zagonetka dana</a></li>
            @endif
          </ul>
        </div>
      @endif
    </div>

    <div class="pf-home-right">
      {{-- v4.9 (3, 4): dnevna i nedeljna lista (dnevna zagonetka) ili nedeljna lista niza za izabrani žanr --}}
      <h3 class="pf-lb-title">{{ $pz_zanr_name ? 'Najbolji niz ove nedelje, ' . $pz_zanr_name : 'Najbolji igrači' }}</h3>
      @unless($pz_zanr_name)
        <div class="pf-lb-tabs" role="group" aria-label="Lista najboljih">
          <button type="button" class="pf-lb-tab" data-pf-lb="daily" aria-pressed="true">Danas</button>
          <button type="button" class="pf-lb-tab" data-pf-lb="weekly" aria-pressed="false">Ove nedelje</button>
        </div>
      @endunless
      <ol class="pf-leaderboard-list" id="pf-leaderboard-list"></ol>
      <p class="pf-lb-note" id="pf-lb-note" aria-live="polite"></p>
    </div>

  </div>
</section>
