{{--
  v4.2 (B4): "Filmske igre" na prvoj strani kategorije žanra, ispod "Naše liste i recenzije".
  Renderovano na serveru, obični linkovi, rezervisana visina (min-height u CSS-u). Link na kviz po
  žanru samo za žanrove koji postoje u data/movie-quiz.js (B5).
--}}
@php
  $pz_term = get_queried_object();
  $pz_paged = max(1, (int) get_query_var('paged'));
  $pz_url = static fn($slug) => ($p = get_page_by_path($slug)) ? get_permalink($p) : home_url('/' . $slug . '/');
  $pz_quiz_genres = ['komedija' => 'komedija', 'akcioni' => 'akcioni', 'triler' => 'triler', 'naucna-fantastika' => 'sci-fi'];
@endphp

@if($pz_term instanceof WP_Term && $pz_paged === 1)
  <section class="pz-cat-games container" aria-labelledby="pz-cat-games-title">
    <h2 id="pz-cat-games-title">Filmske igre</h2>
    <div class="pz-cat-games-grid">
      <a class="pz-cat-games-daily" href="{{ $pz_url('pogodi-film') }}">
        <span class="pz-cat-games-badge">Nova svaki dan</span>
        <span class="pz-cat-games-title">Pogodi film dana</span>
        <span class="pz-cat-games-text">Zamućen kadar, šest ponuđenih naslova i šest pokušaja. Koliko dana zaredom možeš da pogodiš?</span>
        <span class="pz-cat-games-cta">Igraj danas →</span>
      </a>
      <ul class="pz-cat-games-list">
        @if(isset($pz_quiz_genres[$pz_term->slug]))
          <li><a href="{{ add_query_arg('zanr', $pz_term->slug, $pz_url('filmski-kviz')) }}">Igraj {{ $pz_quiz_genres[$pz_term->slug] }} kviz</a></li>
        @endif
        <li><a href="{{ $pz_url('filmski-kviz') }}">Filmski kviz</a> – 10 pitanja, 15 sekundi po pitanju</li>
        <li><a href="{{ $pz_url('vise-manje') }}">Više ili manje</a> – ocena, glasovi ili budžet?</li>
        <li><a href="{{ $pz_url('anketa') }}">Brza preporuka</a> – 6 pitanja i film za večeras</li>
      </ul>
    </div>
  </section>
@endif
