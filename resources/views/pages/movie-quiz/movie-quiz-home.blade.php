<section class="higher-lower-holder higher-lower-home movie-quiz-home" id="movie_quiz_home">
  <div class="hl-home-layout container">

    <div class="hl-home-left">
      <p class="higher-lower-subheading">Filmski duel znanja</p>
      <h1 class="higher-lower-heading">Filmski kviz</h1>

      <div class="hl-how-to-play">
        <div class="hl-step">
          <span class="hl-step-num">1</span>
          <p>Izaberi film iz liste ispod i pokreni kviz.</p>
        </div>
        <div class="hl-step">
          <span class="hl-step-num">2</span>
          <p>U jednoj partiji dobijas 10 nasumicnih pitanja od ukupno 30.</p>
        </div>
        <div class="hl-step">
          <span class="hl-step-num">3</span>
          <p>Imas 15 sekundi po pitanju. Poeni su tacni odgovori + bonus vreme.</p>
        </div>
      </div>
    </div>

    <div class="hl-home-right">
      <h3 class="hl-lb-title">Top 10 Rezultati</h3>
      <ol class="hl-leaderboard-list" id="movie-quiz-leaderboard"></ol>
    </div>

  </div>
</section>

<section class="movie-quiz-holder movie-quiz-home-content" id="movie_quiz_cards_section">
  <div class="container">
    <article class="movie-quiz-left-panel movie-quiz-cards-panel">
      {{-- v4.3 (1f): kviz po žanru - samo žanrovi koji imaju pitanja u data/movie-quiz.js; canonical /filmski-kviz/ --}}
      @php
        $pz_quiz_genres = ['horor' => 'Horor', 'drama' => 'Drama', 'komedija' => 'Komedija', 'akcioni' => 'Akcioni', 'triler' => 'Triler', 'naucna-fantastika' => 'Naučna fantastika'];
        $pz_zanr = isset($_GET['zanr']) ? sanitize_key(wp_unslash($_GET['zanr'])) : '';
        $pz_base = get_permalink();
      @endphp
      <div class="pf-genre-picker mq-genre-picker">
        <p class="pf-genre-title">Kviz po žanru</p>
        <ul class="pf-genre-chips">
          <li><a class="pf-genre-chip{{ isset($pz_quiz_genres[$pz_zanr]) ? '' : ' is-active' }}" href="{{ $pz_base }}">Svi filmovi</a></li>
          @foreach($pz_quiz_genres as $slug => $label)
            <li><a class="pf-genre-chip{{ $slug === $pz_zanr ? ' is-active' : '' }}" href="{{ add_query_arg('zanr', $slug, $pz_base) }}" @if($slug === $pz_zanr) aria-current="true" @endif>{{ $label }}</a></li>
          @endforeach
        </ul>
      </div>
      <h3>Izaberi film</h3>
      <div class="movie-quiz-cards" id="movie-quiz-cards"></div>
    </article>
  </div>
</section>
