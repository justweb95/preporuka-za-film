@extends('layouts.app')

{{--
  B3: stranica glumca (v3). Sve je renderovano na serveru (SEO); JS samo dodaje "prikaži još",
  izbor u glasanju i fade-in sekcija ispod prvog ekrana. Podaci: person-page.php -> pzfilm_person_view().
  Redosled: zaglavlje, uvod, biografija (sr), zanimljivosti, poznat po, filmografija, brojke,
  partneri, glasanje, naše liste, izvori. Blok "Najbrža besplatna preporuka za film" je u footer-u.
--}}

@section('content')
  @php
    $person = get_post();
    $v = pzfilm_person_view($person->ID);
    $d = $v['d'];
    $fem = 1 === (int) $v['gender'];
    $dept_label = PZFILM_DEPARTMENTS[$v['dept']] ?? ($v['dept'] ? $v['dept'] : 'Gluma');
    $filmography = $v['main'];
    $visible_rows = 24;
    $section_label = $v['is_director'] && !empty($v['directed']) ? 'Režija' : 'Gluma';
  @endphp

  <article class="container pz-person-page pz-person-v3" data-person-id="{{ $person->ID }}">
    {{-- Zaglavlje (bez animacija) --}}
    <header class="pz-person-hero">
      <div class="pz-person-photo">
        @if($v['image'])
          <img src="{{ $v['image'] }}" alt="{{ $v['name'] }}" width="300" height="450" fetchpriority="high" decoding="async">
        @else
          <div class="pz-person-photo-fallback" aria-hidden="true">{{ mb_substr(trim($v['name'] ?: '?'), 0, 1) }}</div>
        @endif
      </div>

      <div class="pz-person-head">
        <h1 class="pz-person-title">
          {{ $v['name'] }}@if($v['name_sr'])<span class="pz-person-title-sr"> · {{ $v['name_sr'] }}</span>@endif
        </h1>

        <dl class="pz-person-facts">
          <div class="pz-person-fact">
            <dt class="pz-person-fact-label">Poznat{{ $fem ? 'a' : '' }} po</dt>
            <dd class="pz-person-fact-value">{{ $dept_label }}</dd>
          </div>
          @if(!empty($d['birthday']))
            <div class="pz-person-fact">
              <dt class="pz-person-fact-label">Datum rođenja</dt>
              <dd class="pz-person-fact-value"><time datetime="{{ $d['birthday'] }}">{{ pzfilm_sr_date($d['birthday']) }}</time></dd>
            </div>
          @endif
          @if(!empty($d['place_of_birth']))
            <div class="pz-person-fact">
              <dt class="pz-person-fact-label">Mesto rođenja</dt>
              <dd class="pz-person-fact-value">{{ $d['place_of_birth'] }}</dd>
            </div>
          @endif
          @if(!empty($d['deathday']))
            <div class="pz-person-fact">
              <dt class="pz-person-fact-label">Datum smrti</dt>
              <dd class="pz-person-fact-value"><time datetime="{{ $d['deathday'] }}">{{ pzfilm_sr_date($d['deathday']) }}</time></dd>
            </div>
          @endif
          @if($v['career'])
            <div class="pz-person-fact">
              <dt class="pz-person-fact-label">Godine karijere</dt>
              <dd class="pz-person-fact-value">{{ $v['career'] }}</dd>
            </div>
          @endif
          @if(!empty($v['stats']['count']))
            <div class="pz-person-fact">
              <dt class="pz-person-fact-label">Broj filmova</dt>
              <dd class="pz-person-fact-value">{{ $v['stats']['count'] }}</dd>
            </div>
          @endif
        </dl>

        <p class="pz-person-intro">{{ $v['intro'] }}</p>
      </div>
    </header>

    {{-- Biografija (samo srpski tekst iz pz_bio_sr) --}}
    @if($v['bio_sr'])
      <section class="pz-person-section pz-reveal" aria-labelledby="pz-bio">
        <h2 class="pz-person-h2" id="pz-bio">Biografija</h2>
        <div class="pz-person-bio-sr">
          @foreach(preg_split('/\n\s*\n/', pzfilm_annotate_sr_titles($v['bio_sr'], array_merge($v['acting'], $v['directed']))) as $para)
            @if(trim($para) !== '')<p>{{ trim($para) }}</p>@endif
          @endforeach
        </div>
      </section>
    @endif

    {{-- Zanimljivosti --}}
    @if(!empty($v['trivia']))
      <section class="pz-person-section pz-reveal" aria-labelledby="pz-trivia">
        <h2 class="pz-person-h2" id="pz-trivia">Zanimljivosti</h2>
        <ol class="pz-person-trivia">
          @foreach($v['trivia'] as $i => $t)
            <li>
              <span>{{ pzfilm_annotate_sr_titles($t['text'], array_merge($v['acting'], $v['directed'])) }}</span>
              <a class="pz-person-source-link" href="{{ $t['url'] }}" target="_blank" rel="noopener nofollow">Izvor [{{ $i + 1 }}]</a>
            </li>
          @endforeach
        </ol>
      </section>
    @endif

    {{-- Poznat po --}}
    @if(!empty($v['known_for']))
      <section class="pz-person-section pz-reveal" aria-labelledby="pz-known">
        <h2 class="pz-person-h2" id="pz-known">Poznat{{ $fem ? 'a' : '' }} po</h2>
        <ul class="pz-person-movies pz-person-known">
          @foreach($v['known_for'] as $m)
            <li>
              @if($m['permalink'])<a class="pz-person-movie-card" href="{{ $m['permalink'] }}">@else<div class="pz-person-movie-card pz-person-movie-card--plain">@endif
                <span class="pz-person-movie-poster">
                  @if(!empty($m['poster_url']))
                    <img src="{{ $m['poster_url'] }}" alt="{{ $m['title'] }}" width="300" height="450" loading="lazy" decoding="async">
                  @endif
                </span>
                <span class="pz-person-movie-body">
                  <span class="pz-person-movie-title">{{ $m['title'] }}@if(!empty($m['title_sr']) && mb_strtolower($m['title_sr']) !== mb_strtolower($m['title'])) <span class="pz-person-movie-sr">({{ $m['title_sr'] }})</span>@endif</span>
                  <span class="pz-person-movie-meta">{{ $m['year'] }}@if(!empty($m['character'])) · {{ $m['character'] }}@endif</span>
                </span>
              @if($m['permalink'])</a>@else</div>@endif
            </li>
          @endforeach
        </ul>
      </section>
    @endif

    {{-- Filmografija (server-side, po godinama) --}}
    <section class="pz-person-section pz-reveal" aria-labelledby="pz-filmography" data-person-filmography-section data-person-id="{{ $person->ID }}" @if(!empty($filmography)) data-server-rendered="1" @endif>
      <h2 class="pz-person-h2" id="pz-filmography">Filmografija</h2>
      @if(!empty($filmography))
        <p class="pz-person-muted">{{ $section_label }} · {{ count($filmography) }} {{ count($filmography) % 10 === 1 && count($filmography) % 100 !== 11 ? 'film' : 'filmova' }}, od najnovijeg</p>
        <table class="pz-filmography" id="pz-filmography-table">
          <thead><tr><th scope="col">Godina</th><th scope="col">Film</th><th scope="col">{{ $section_label === 'Režija' ? 'Posao' : 'Uloga' }}</th></tr></thead>
          <tbody>
            @foreach($filmography as $i => $m)
              <tr @if($i >= $visible_rows) class="pz-row-more" @endif>
                <td class="pz-filmography-year">{{ $m['year'] ?: '—' }}</td>
                <td class="pz-filmography-title">
                  @if($m['permalink'])
                    <a href="{{ $m['permalink'] }}">{{ $m['title'] }}</a>@if(!empty($m['title_sr']) && mb_strtolower($m['title_sr']) !== mb_strtolower($m['title'])) <span class="pz-person-movie-sr">({{ $m['title_sr'] }})</span>@endif
                  @else
                    {{ $m['title'] }}
                  @endif
                </td>
                <td class="pz-filmography-role">{{ $section_label === 'Režija' ? 'Režija' : ($m['character'] ?? '') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
        <noscript><style>.pz-person-v3 .pz-filmography .pz-row-more { display: table-row; }</style></noscript>
        @if(count($filmography) > $visible_rows)
          <button type="button" class="pz-show-more" data-show-more aria-controls="pz-filmography-table" aria-expanded="false" data-more-label="Prikaži celu filmografiju ({{ count($filmography) }})" data-less-label="Prikaži manje" hidden>Prikaži celu filmografiju ({{ count($filmography) }})</button>
        @endif
      @else
        <div class="pz-person-movies" data-person-filmography>
          <p class="pz-person-bio">Filmografija se priprema.</p>
        </div>
      @endif
    </section>

    {{-- Karijera u brojkama --}}
    @php $s = $v['stats']; @endphp
    @if(!empty($s['first']) || !empty($s['best']) || !empty($s['top_genre']) || !empty($s['on_site']))
      <section class="pz-person-section pz-reveal" aria-labelledby="pz-numbers">
        <h2 class="pz-person-h2" id="pz-numbers">Karijera u brojkama</h2>
        <dl class="pz-person-numbers">
          @if(!empty($s['first']))
            <div><dt>Prvi film</dt><dd>@if(!empty($s['first']['permalink']))<a href="{{ $s['first']['permalink'] }}">{{ $s['first']['title'] }}</a>@else{{ $s['first']['title'] }}@endif <span>({{ $s['first']['year'] }})</span></dd></div>
          @endif
          @if(!empty($s['best']))
            <div><dt>Najbolje ocenjen film</dt><dd>@if(!empty($s['best']['permalink']))<a href="{{ $s['best']['permalink'] }}">{{ $s['best']['title'] }}</a>@else{{ $s['best']['title'] }}@endif <span>({{ number_format((float) $s['best']['vote_average'], 1, ',', '') }}/10 na TMDB-u)</span></dd></div>
          @endif
          @if(!empty($s['top_genre']))
            <div><dt>Najčešći žanr</dt><dd>{{ $s['top_genre'] }}</dd></div>
          @endif
          <div><dt>Filmova na našem sajtu</dt><dd>{{ (int) $s['on_site'] }}</dd></div>
        </dl>
      </section>
    @endif

    {{-- Najčešći partneri na ekranu --}}
    @if(!empty($v['partners']))
      <section class="pz-person-section pz-reveal" aria-labelledby="pz-partners">
        <h2 class="pz-person-h2" id="pz-partners">Najčešći partneri na ekranu</h2>
        <ul class="pz-person-partners">
          @foreach($v['partners'] as $p)
            <li>
              <a class="pz-partner-card" href="{{ $p['url'] }}">
                <span class="pz-partner-photo">
                  @if($p['image'])<img src="{{ $p['image'] }}" alt="" width="138" height="175" loading="lazy" decoding="async">@else<span aria-hidden="true">{{ mb_substr($p['name'], 0, 1) }}</span>@endif
                </span>
                <span class="pz-partner-name">{{ $p['name'] }}</span>
                <span class="pz-partner-count">{{ $p['count'] }} {{ ($p['count'] % 10 >= 2 && $p['count'] % 10 <= 4 && ($p['count'] % 100 < 12 || $p['count'] % 100 > 14)) ? 'zajednička filma' : 'zajedničkih filmova' }} na sajtu</span>
              </a>
            </li>
          @endforeach
        </ul>
      </section>
    @endif

    {{-- Koji glumac ti je draži? (isti vizuelni jezik i ista tabela glasova kao za filmove) --}}
    @if(count($v['partners']) >= 2)
      @php $pa = $v['partners'][0]; $pb = $v['partners'][1]; @endphp
      <section class="sm-versus-section pz-person-versus pz-reveal" data-person-versus data-a="{{ $pa['post_id'] }}" data-b="{{ $pb['post_id'] }}" aria-labelledby="pz-versus">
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

    {{-- Na našim listama i recenzijama --}}
    @if(!empty($v['list_posts']))
      <section class="pz-person-section pz-reveal" aria-labelledby="pz-lists">
        <h2 class="pz-person-h2" id="pz-lists">Na našim listama i recenzijama</h2>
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

    {{-- Izvori --}}
    <section class="pz-person-section pz-person-sources" aria-labelledby="pz-sources">
      <h2 class="pz-person-h2" id="pz-sources">Izvori</h2>
      <ul>
        @if($v['tmdb_id'])
          <li><a href="https://www.themoviedb.org/person/{{ $v['tmdb_id'] }}" target="_blank" rel="noopener nofollow">Profil na TMDB-u</a></li>
        @endif
        @if(!empty($d['imdb_id']))
          <li><a href="https://www.imdb.com/name/{{ $d['imdb_id'] }}/" target="_blank" rel="noopener nofollow">Profil na IMDb-u</a></li>
        @endif
        @foreach($v['trivia'] as $i => $t)
          <li>[{{ $i + 1 }}] <a href="{{ $t['url'] }}" target="_blank" rel="noopener nofollow">{{ preg_replace('~^https?://(www\.)?~', '', strtok($t['url'], '?')) }}</a></li>
        @endforeach
      </ul>
      <p class="pz-person-muted">
        Podaci o filmografiji, datumu i mestu rođenja i fotografija: TMDB. This product uses the TMDB API but is not endorsed or certified by TMDB.
        @if($v['sr_updated']) Tekst na srpskom ažuriran: <time datetime="{{ $v['sr_updated'] }}">{{ pzfilm_sr_date($v['sr_updated']) }}</time>@endif
      </p>
    </section>
  </article>
@endsection
