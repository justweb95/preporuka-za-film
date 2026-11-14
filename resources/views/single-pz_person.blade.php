@extends('layouts.app')

{{--
  Stranica glumca (dizajn v4, 2026-11-14). Sav sadržaj je renderovan na serveru (SEO); JS samo dodaje
  "prikaži još", filter filmografije, aktivnu stavku u navigaciji i glasanje. Podaci: person-page.php ->
  pzfilm_person_view(). Klase imaju prefiks pzp- (stari single-person-page.css se ne primenjuje).
--}}

@section('content')
  @php
    $person = get_post();
    $v = pzfilm_person_view($person->ID);
    $d = $v['d'];
    $fem = 1 === (int) $v['gender'];
    $dept_label = PZFILM_DEPARTMENTS[$v['dept']] ?? ($v['dept'] ? $v['dept'] : 'Gluma');
    $filmography = $v['main'];
    $visible_rows = 20;
    $section_label = $v['is_director'] && !empty($v['directed']) ? 'Režija' : 'Gluma';
    $annot = array_merge($v['acting'], $v['directed']);
    $s = $v['stats'];

    // Godine (živ: do danas; preminuo: u trenutku smrti).
    $age = null;
    if (!empty($d['birthday'])) {
      try {
        $end = !empty($d['deathday']) ? new DateTime($d['deathday']) : new DateTime('now', wp_timezone());
        $age = (new DateTime($d['birthday']))->diff($end)->y;
      } catch (Exception $e) { $age = null; }
    }
    $age_word = static fn($n) => ($n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 12 || $n % 100 > 14)) ? 'godine' : 'godina';

    // Zamućena pozadina zaglavlja: poster najpoznatijeg filma (ili portret).
    $hero_bg = '';
    foreach ($v['known_for'] as $kf) {
      // v4.5: zamućeno - mala slika (w154) je dovoljna, a to je LCP element
      if (!empty($kf['poster_path'])) { $hero_bg = 'https://image.tmdb.org/t/p/w154' . $kf['poster_path']; break; }
    }
    if (!$hero_bg && $v['image']) { $hero_bg = $v['image']; }

    // Zaglavlje: umesto "aktivna 1991–danas" - koliko godina je na filmu (ili raspon ako je karijera završena).
    $career_line = '';
    if (!empty($s['first']['year'])) {
      $first_y = (int) $s['first']['year'];
      $last_y = !empty($s['last']['year']) ? (int) $s['last']['year'] : 0;
      $ended = !empty($d['deathday']) || ($last_y && $last_y < (int) wp_date('Y') - 5);
      if ($ended && $last_y) {
        $career_line = 'na filmu ' . $first_y . '–' . $last_y;
      } else {
        $yrs = (int) wp_date('Y') - $first_y;
        $career_line = $yrs >= 2 ? $yrs . ' ' . $age_word($yrs) . ' na filmu' : 'na filmu od ' . $first_y . '.';
      }
    }
    $on_site_count = count(array_filter($filmography, static fn($m) => !empty($m['permalink'])));
    $film_word = static fn($n) => ($n % 10 === 1 && $n % 100 !== 11) ? 'film' : 'filmova';

    $nav = [];
    if ($v['bio_sr']) { $nav['pz-bio'] = 'Biografija'; }
    if (!empty($v['trivia'])) { $nav['pz-trivia'] = 'Zanimljivosti'; }
    if (!empty($v['known_for'])) { $nav['pz-known'] = 'Poznat' . ($fem ? 'a' : '') . ' po'; }
    $nav['pz-filmography'] = 'Filmografija';
    if (!empty($v['partners'])) { $nav['pz-partners'] = 'Partneri'; }
  @endphp

  <article class="pzp" data-person-id="{{ $person->ID }}">

    {{-- ============ Zaglavlje ============ --}}
    <header class="pzp-hero">
      @if($hero_bg)
        <div class="pzp-hero-bg" aria-hidden="true" style="background-image:url('{{ esc_url($hero_bg) }}')"></div>
      @endif
      <div class="container pzp-hero-inner">
        <div class="pzp-portrait">
          @if($v['image'])
            <img src="{{ $v['image'] }}" alt="{{ $v['name'] }}" width="300" height="450" fetchpriority="high" decoding="async">
          @else
            <span class="pzp-portrait-fallback" aria-hidden="true">{{ mb_substr(trim($v['name'] ?: '?'), 0, 1) }}</span>
          @endif
        </div>

        <div class="pzp-hero-text">
          <p class="pzp-eyebrow">
            <span class="pzp-eyebrow-dot" aria-hidden="true"></span>
            <span>{{ $v['role_word'] ? ucfirst($v['role_word']) : $dept_label }}</span>@if($career_line)<span class="pzp-eyebrow-sep" aria-hidden="true"></span><span>{{ $career_line }}</span>@endif
          </p>
          <h1 class="pzp-name">{{ $v['name'] }}</h1>
          @if($v['name_sr'])
            <p class="pzp-name-sr">
              <span class="pzp-name-sr-label">Na srpskom</span>
              <span class="pzp-name-sr-text" lang="sr">{{ $v['name_sr'] }}</span>
            </p>
          @endif

          <ul class="pzp-chips" aria-label="Osnovni podaci">
            @if(!empty($d['birthday']))
              <li class="pzp-chip">
                <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2Zm0 16H5V10h14v10Z"/></svg>
                <span><time datetime="{{ $d['birthday'] }}">{{ pzfilm_sr_date($d['birthday']) }}</time>@if($age !== null && empty($d['deathday'])) <em>({{ $age }} {{ $age_word($age) }})</em>@endif</span>
              </li>
            @endif
            @if(!empty($d['deathday']))
              <li class="pzp-chip">
                <span>† <time datetime="{{ $d['deathday'] }}">{{ pzfilm_sr_date($d['deathday']) }}</time>@if($age !== null) <em>({{ $age }} {{ $age_word($age) }})</em>@endif</span>
              </li>
            @endif
            @if(!empty($d['place_of_birth']))
              <li class="pzp-chip">
                <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>
                <span>{{ $d['place_of_birth'] }}</span>
              </li>
            @endif
            @if(!empty($s['count']))
              <li class="pzp-chip">
                <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M18 4l2 4h-3l-2-4h-2l2 4h-3l-2-4H8l2 4H7L5 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V4h-4Z"/></svg>
                <span>{{ $s['count'] }} {{ $film_word((int) $s['count']) }}</span>
              </li>
            @endif
          </ul>

          <p class="pzp-intro">{{ $v['intro'] }}</p>

          <div class="pzp-hero-cta">
            <a class="pzp-btn pzp-btn--primary" href="#pz-filmography">
              <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 6h16v2H4V6Zm0 5h16v2H4v-2Zm0 5h10v2H4v-2Z"/></svg>
              Filmografija
            </a>
            @if($v['bio_sr'])
              <a class="pzp-btn" href="#pz-bio">Biografija</a>
            @endif
          </div>
        </div>
      </div>
    </header>

    {{-- ============ Navigacija kroz stranicu ============ --}}
    <nav class="pzp-nav" aria-label="Sadržaj stranice" data-pzp-nav>
      <div class="container pzp-nav-inner">
        @foreach($nav as $id => $label)
          <a href="#{{ $id }}" class="pzp-nav-link" data-pzp-nav-link>{{ $label }}</a>
        @endforeach
      </div>
    </nav>

    <div class="container pzp-body">

      {{-- ============ Biografija + bočni panel ============ --}}
      <div class="pzp-layout">
        <div class="pzp-main">
          @if($v['bio_sr'])
            <section class="pzp-card pzp-bio pz-reveal" id="pz-bio" aria-labelledby="pz-bio-h">
              <h2 class="pzp-h2" id="pz-bio-h"><span class="pzp-h2-mark" aria-hidden="true"></span>Biografija</h2>
              <div class="pzp-bio-text">
                @foreach(preg_split('/\n\s*\n/', pzfilm_annotate_sr_titles($v['bio_sr'], $annot)) as $para)
                  @if(trim($para) !== '')<p>{{ trim($para) }}</p>@endif
                @endforeach
              </div>
            </section>
          @endif

          @if(!empty($v['trivia']))
            <section class="pzp-trivia-wrap pz-reveal" id="pz-trivia" aria-labelledby="pz-trivia-h">
              <h2 class="pzp-h2" id="pz-trivia-h"><span class="pzp-h2-mark" aria-hidden="true"></span>Zanimljivosti</h2>
              <ol class="pzp-trivia">
                @foreach($v['trivia'] as $i => $t)
                  <li class="pzp-trivia-item">
                    <span class="pzp-trivia-num" aria-hidden="true">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <p>{{ pzfilm_annotate_sr_titles($t['text'], $annot) }}</p>
                    <a class="pzp-source" href="{{ $t['url'] }}" target="_blank" rel="noopener nofollow">
                      Izvor {{ preg_replace('~^https?://(www\.)?([^/]+).*$~', '$2', $t['url']) }}
                    </a>
                  </li>
                @endforeach
              </ol>
            </section>
          @endif
        </div>

        <aside class="pzp-aside">
          <div class="pzp-card pzp-facts-card">
            <h2 class="pzp-h3">Ukratko</h2>
            <dl class="pzp-facts">
              <div><dt>Poznat{{ $fem ? 'a' : '' }} po</dt><dd>{{ $dept_label }}</dd></div>
              @if(!empty($d['birthday']))
                <div><dt>Datum rođenja</dt><dd><time datetime="{{ $d['birthday'] }}">{{ pzfilm_sr_date($d['birthday']) }}</time></dd></div>
              @endif
              @if(empty($d['birthday']) && !empty($d['birth_year']))
                <div><dt>Godina rođenja</dt><dd>{{ $d['birth_year'] }}.</dd></div>
              @endif
              @if(!empty($d['place_of_birth']))
                <div><dt>Mesto rođenja</dt><dd>{{ $d['place_of_birth'] }}</dd></div>
              @endif
              @if(!empty($d['deathday']))
                <div><dt>Datum smrti</dt><dd><time datetime="{{ $d['deathday'] }}">{{ pzfilm_sr_date($d['deathday']) }}</time></dd></div>
              @endif
              @if($v['career'])
                <div><dt>Godine karijere</dt><dd>{{ $v['career'] }}</dd></div>
              @endif
            </dl>
          </div>

          @if(!empty($s['first']) || !empty($s['best']) || !empty($s['top_genre']) || !empty($s['on_site']))
            <section class="pzp-card pzp-numbers-card" aria-labelledby="pz-numbers">
              <h2 class="pzp-h3" id="pz-numbers">Karijera u brojkama</h2>
              <dl class="pzp-numbers">
                @if(!empty($s['count']))
                  <div class="pzp-number pzp-number--big"><dt>Filmova</dt><dd>{{ $s['count'] }}</dd></div>
                @endif
                <div class="pzp-number pzp-number--big"><dt>Na našem sajtu</dt><dd>{{ (int) $s['on_site'] }}</dd></div>
                @if(!empty($s['first']))
                  <div class="pzp-number"><dt>Prvi film</dt><dd>@if(!empty($s['first']['permalink']))<a href="{{ $s['first']['permalink'] }}">{{ $s['first']['title'] }}</a>@else{{ $s['first']['title'] }}@endif <span>{{ $s['first']['year'] }}</span></dd></div>
                @endif
                @if(!empty($s['best']))
                  <div class="pzp-number"><dt>Najbolje ocenjen</dt><dd>@if(!empty($s['best']['permalink']))<a href="{{ $s['best']['permalink'] }}">{{ $s['best']['title'] }}</a>@else{{ $s['best']['title'] }}@endif <span class="pzp-rating">★ {{ number_format((float) $s['best']['vote_average'], 1, ',', '') }}</span></dd></div>
                @endif
                @if(!empty($s['top_genre']))
                  <div class="pzp-number"><dt>Najčešći žanr</dt><dd>{{ $s['top_genre'] }}</dd></div>
                @endif
              </dl>
            </section>
          @endif
        </aside>
      </div>

      {{-- ============ Poznat po ============ --}}
      @if(!empty($v['known_for']))
        <section class="pzp-section pz-reveal" id="pz-known" aria-labelledby="pz-known-h">
          <h2 class="pzp-h2" id="pz-known-h"><span class="pzp-h2-mark" aria-hidden="true"></span>Poznat{{ $fem ? 'a' : '' }} po</h2>
          <ul class="pzp-known">
            @foreach($v['known_for'] as $m)
              <li>
                @if($m['permalink'])<a class="pzp-movie" href="{{ $m['permalink'] }}">@else<div class="pzp-movie pzp-movie--plain">@endif
                  <span class="pzp-movie-poster">
                    @if(!empty($m['poster_url']))
                      <img src="{{ $m['poster_url'] }}" alt="{{ $m['title'] }}" width="300" height="450" loading="lazy" decoding="async">
                    @endif
                    @if(!empty($m['vote_average']))
                      <span class="pzp-movie-rating">★ {{ number_format((float) $m['vote_average'], 1, ',', '') }}</span>
                    @endif
                    @if($m['permalink'])<span class="pzp-movie-badge">Na sajtu</span>@endif
                  </span>
                  <span class="pzp-movie-body">
                    <span class="pzp-movie-title">{{ $m['title'] }}</span>
                    @if(!empty($m['title_sr']) && mb_strtolower($m['title_sr']) !== mb_strtolower($m['title']))
                      <span class="pzp-movie-sr">{{ $m['title_sr'] }}</span>
                    @endif
                    <span class="pzp-movie-meta">{{ $m['year'] }}@if(!empty($m['character'])), kao {{ $m['character'] }}@endif</span>
                  </span>
                @if($m['permalink'])</a>@else</div>@endif
              </li>
            @endforeach
          </ul>
        </section>
      @endif

      {{-- ============ Filmografija ============ --}}
      <section class="pzp-section pz-reveal" id="pz-filmography" aria-labelledby="pz-filmography-h" data-person-filmography-section data-person-id="{{ $person->ID }}" @if(!empty($filmography)) data-server-rendered="1" @endif>
        <div class="pzp-section-head">
          <h2 class="pzp-h2" id="pz-filmography-h"><span class="pzp-h2-mark" aria-hidden="true"></span>Filmografija</h2>
          @if(!empty($filmography))
            <div class="pzp-filter" role="group" aria-label="Prikaz filmografije">
              <button type="button" class="pzp-filter-btn is-active" data-pzp-filter="all" aria-pressed="true">Svi ({{ count($filmography) }})</button>
              @if($on_site_count)
                <button type="button" class="pzp-filter-btn" data-pzp-filter="site" aria-pressed="false">Na našem sajtu ({{ $on_site_count }})</button>
              @endif
            </div>
          @endif
        </div>

        @if(!empty($filmography))
          <p class="pzp-muted">{{ $section_label }}, {{ count($filmography) }} {{ $film_word(count($filmography)) }}, od najnovijeg</p>
          <ol class="pzp-timeline" id="pz-filmography-list" data-pzp-timeline>
            @php $prev_year = null; @endphp
            @foreach($filmography as $i => $m)
              @php $yr = $m['year'] ?: '—'; @endphp
              <li class="pzp-tl-row {{ $i % 2 ? 'is-right' : 'is-left' }}{{ $i >= $visible_rows ? ' pz-row-more' : '' }}{{ $m['permalink'] ? ' is-on-site' : '' }}">
                <span class="pzp-tl-year{{ $yr === $prev_year ? ' is-repeat' : '' }}"><span>{{ $yr }}</span></span>
                <article class="pzp-tl-card">
                  <span class="pzp-tl-poster">
                    @if(!empty($m['poster_path']))
                      <img src="https://image.tmdb.org/t/p/w185{{ $m['poster_path'] }}" alt="{{ $m['title'] }}" width="96" height="144" loading="lazy" decoding="async">
                    @else
                      <span class="pzp-tl-poster-empty" aria-hidden="true">{{ mb_substr($m['title'], 0, 1) }}</span>
                    @endif
                  </span>
                  <span class="pzp-tl-text">
                    <span class="pzp-tl-meta">
                      <span class="pzp-tl-year-inline">{{ $yr }}</span>
                      @if(!empty($m['vote_average']) && !empty($m['vote_count']) && $m['vote_count'] >= 20)<span class="pzp-tl-rating">★ {{ number_format((float) $m['vote_average'], 1, ',', '') }}</span>@endif
                      @if($m['permalink'])<span class="pzp-tl-badge">Na sajtu</span>@endif
                    </span>
                    <h3 class="pzp-tl-title">
                      @if($m['permalink'])<a href="{{ $m['permalink'] }}">{{ $m['title'] }}</a>@else{{ $m['title'] }}@endif
                    </h3>
                    @if(!empty($m['title_sr']) && mb_strtolower($m['title_sr']) !== mb_strtolower($m['title']))
                      <span class="pzp-tl-sr">{{ $m['title_sr'] }}</span>
                    @endif
                    <span class="pzp-tl-role">{{ $section_label === 'Režija' ? 'Režija' : ($m['character'] ? 'kao ' . $m['character'] : 'Uloga nije navedena') }}</span>
                  </span>
                </article>
              </li>
              @php $prev_year = $yr; @endphp
            @endforeach
          </ol>
          <noscript><style>.pzp-timeline .pz-row-more { display: grid !important; }</style></noscript>
          @if(count($filmography) > $visible_rows)
            <div class="pzp-more-wrap">
              <button type="button" class="pzp-btn pzp-btn--outline" data-show-more aria-controls="pz-filmography-list" aria-expanded="false" data-more-label="Prikaži celu filmografiju ({{ count($filmography) }})" data-less-label="Prikaži manje" hidden>Prikaži celu filmografiju ({{ count($filmography) }})</button>
            </div>
          @endif
        @else
          <div class="pzp-card" data-person-filmography>
            <p class="pzp-muted">Filmografija se priprema.</p>
          </div>
        @endif
      </section>

      {{-- v4.3 (glumac): jedan red posle filmografije --}}
      <p class="pzp-brza-line" data-pz-cta="glumac" data-cta-type="dugme">
        Voliš filmove sa {{ $v['name_sr'] ?: $v['name'] }}? <a href="{{ pzfilm_anketa_url('glumac') }}" data-cta-click>Brza preporuka ti nalazi sledeći →</a>
      </p>

      {{-- ============ Partneri ============ --}}
      @if(!empty($v['partners']))
        <section class="pzp-section pz-reveal" id="pz-partners" aria-labelledby="pz-partners-h">
          <h2 class="pzp-h2" id="pz-partners-h"><span class="pzp-h2-mark" aria-hidden="true"></span>Najčešći partneri na ekranu</h2>
          <ul class="pzp-partners">
            @foreach($v['partners'] as $p)
              <li>
                <a class="pzp-partner" href="{{ $p['url'] }}">
                  <span class="pzp-partner-photo">
                    @if($p['image'])<img src="{{ $p['image'] }}" alt="" width="138" height="175" loading="lazy" decoding="async">@else<span aria-hidden="true">{{ mb_substr($p['name'], 0, 1) }}</span>@endif
                  </span>
                  <span class="pzp-partner-name">{{ $p['name'] }}</span>
                  <span class="pzp-partner-count">{{ $p['count'] }} {{ ($p['count'] % 10 >= 2 && $p['count'] % 10 <= 4 && ($p['count'] % 100 < 12 || $p['count'] % 100 > 14)) ? 'zajednička filma' : 'zajedničkih filmova' }}</span>
                </a>
              </li>
            @endforeach
          </ul>
        </section>
      @endif

      {{-- ============ Glasanje (isti vizuelni jezik i tabela glasova kao za filmove) ============ --}}
      @if(count($v['partners']) >= 2)
        @php $pa = $v['partners'][0]; $pb = $v['partners'][1]; @endphp
        <section class="sm-versus-section pzp-versus pz-reveal" data-person-versus data-a="{{ $pa['post_id'] }}" data-b="{{ $pb['post_id'] }}" aria-labelledby="pz-versus">
          <div class="sm-versus-holder">
            <div class="sm-versus-header">
              <h2 id="pz-versus">Koji glumac ti je draži?</h2>
              <p>Dva glumca s kojima {{ $v['name'] }} najčešće deli ekran. Glasaj jednim klikom, bez registracije.</p>
            </div>
            <div class="sm-versus-game-holder">
              @foreach([$pa, $pb] as $idx => $p)
                @if($idx === 1)<div class="sm-versus-devider"><span>ILI</span></div>@endif
                <article class="sm-versus-card">
                  <a class="sm-versus-card-inner" href="{{ $p['url'] }}" data-vote-id="{{ $p['post_id'] }}">
                    @if($p['image'])<img class="sm-versus-card-poster" src="{{ $p['image'] }}" alt="{{ $p['name'] }}" width="138" height="175" loading="lazy" decoding="async">@endif
                    <h3 class="sm-versus-card-title">{{ $p['name'] }}</h3>
                    <p class="sm-versus-card-year">{{ $p['name_sr'] }}</p>
                    <span class="sm-versus-card-percent" data-versus-percent hidden>
                      <span class="sm-versus-card-percent-bar" data-versus-percent-bar></span>
                      <span class="sm-versus-card-percent-text" data-versus-percent-text></span>
                    </span>
                    <span class="sm-versus-choose-btn" data-versus-choose-btn>Izaberi</span>
                  </a>
                </article>
              @endforeach
            </div>
          </div>
        </section>
      @endif

      {{-- ============ Naše liste ============ --}}
      @if(!empty($v['list_posts']))
        <section class="pzp-section pz-reveal" aria-labelledby="pz-lists">
          <h2 class="pzp-h2" id="pz-lists"><span class="pzp-h2-mark" aria-hidden="true"></span>Na našim listama i recenzijama</h2>
          <ul class="sm-lists-grid">
            @foreach($v['list_posts'] as $pid)
              @php $cat = get_the_category($pid); @endphp
              <li>
                <a class="sm-lists-card" href="{{ get_permalink($pid) }}">
                  @if(has_post_thumbnail($pid)){!! get_the_post_thumbnail($pid, 'medium', ['loading' => 'lazy', 'decoding' => 'async', 'alt' => '']) !!}@endif
                  <span class="sm-lists-meta">{{ $cat ? $cat[0]->name : 'Blog' }}</span>
                  <span class="sm-lists-title">{{ get_the_title($pid) }}</span>
                </a>
              </li>
            @endforeach
          </ul>
        </section>
      @endif

      {{-- ============ Izvori ============ --}}
      <section class="pzp-sources" aria-labelledby="pz-sources">
        <h2 class="pzp-h3" id="pz-sources">Izvori</h2>
        <ul>
          @if($v['tmdb_id'])
            <li><a href="https://www.themoviedb.org/person/{{ $v['tmdb_id'] }}" target="_blank" rel="noopener nofollow">TMDB profil</a></li>
          @endif
          @if(!empty($d['imdb_id']))
            <li><a href="https://www.imdb.com/name/{{ $d['imdb_id'] }}/" target="_blank" rel="noopener nofollow">IMDb profil</a></li>
          @endif
          @foreach($v['trivia'] as $i => $t)
            <li><a href="{{ $t['url'] }}" target="_blank" rel="noopener nofollow">[{{ $i + 1 }}] {{ preg_replace('~^https?://(www\.)?~', '', strtok($t['url'], '?')) }}</a></li>
          @endforeach
        </ul>
        <p class="pzp-muted">
          Podatke o filmografiji, datumu i mestu rođenja i fotografiju daje TMDB. This product uses the TMDB API but is not endorsed or certified by TMDB.
          @if($v['sr_updated']) Tekst na srpskom ažuriran <time datetime="{{ $v['sr_updated'] }}">{{ pzfilm_sr_date($v['sr_updated']) }}</time>.@endif
        </p>
      </section>
    </div>
  </article>
@endsection
