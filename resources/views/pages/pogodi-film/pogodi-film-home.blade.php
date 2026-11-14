<section class="pf-holder pf-home" id="pf_home">
  <div class="pf-home-layout container">

    <div class="pf-home-left">
      <p class="pf-subheading">Nova zagonetka svaki dan</p>
      <h1 class="pf-heading">Pogodi Film Dana</h1>

      <div class="pf-how-to-play">
        <div class="pf-step">
          <span class="pf-step-num">1</span>
          <p>Vidiš zamućen kadar iz filma.</p>
        </div>
        <div class="pf-step">
          <span class="pf-step-num">2</span>
          <p>Izaberi jedan od 6 ponuđenih naslova &mdash; imaš 6 pokušaja, bez kucanja.</p>
        </div>
        <div class="pf-step">
          <span class="pf-step-num">3</span>
          <p>Svaki pogrešan pokušaj otkriva novi trag i manje zamućenja.</p>
        </div>
      </div>

      <button class="pf-start-btn" type="button">Počni igru</button>
      <p class="pf-already-played" id="pf-already-played" hidden>Već si odigrao/la današnju zagonetku &mdash; vrati se sutra za novu!</p>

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
          <p class="pf-genre-title">{{ $pz_zanr_name ? 'Igraš po žanru: ' . $pz_zanr_name : 'Ili igraj po žanru – bez ograničenja' }}</p>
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
      <h3 class="pf-lb-title">Top 10 Rezultati</h3>
      <ol class="pf-leaderboard-list" id="pf-leaderboard-list"></ol>
    </div>

  </div>
</section>
