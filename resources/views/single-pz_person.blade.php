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
    // v4.10 (8): ista lista kao "Karijera u brojkama" (objavljeni filmovi, bez pojavljivanja kao sebe). Ranije: $v['main']
    $filmography = $v['filmography'] ?? $v['main'];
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
          @if(pzfilm_person_photo_path($person->ID))
            {{-- v4.12 (1): ista slika kao featured image (filter), alt "Ime (srpsko ime)", srcset w185/w300/h632; LCP kandidat: bez lazy.
            <img src="{{ $v['image'] }}" alt="{{ $v['name'] }}" width="300" height="450" fetchpriority="high" decoding="async"> --}}
            {!! get_the_post_thumbnail($person->ID, 'large', ['class' => 'pzp-portrait-img', 'width' => 300, 'height' => 450, 'src' => pzfilm_person_photo_url($person->ID, 'w300'), 'sizes' => '(max-width: 720px) 180px, 280px', 'loading' => false, 'fetchpriority' => 'high', 'decoding' => 'async']) !!}
          @elseif($v['image'])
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
          {{-- v4.10 (8): Ukratko - naslov Unbounded 16 px, svaki red sa pločicom 34 px, oznakom i vrednošću --}}
          @php
            $pz_occ = pzfilm_person_occupation($v);
            $pz_age_now = null; $pz_age_death = null;
            try {
              if (!empty($d['birthday'])) {
                $pz_b = new DateTime($d['birthday']);
                if (!empty($d['deathday'])) { $pz_age_death = $pz_b->diff(new DateTime($d['deathday']))->y; }
                else { $pz_age_now = $pz_b->diff(new DateTime('now', wp_timezone()))->y; }
              }
            } catch (Exception $e) {}
            $pz_place = pzfilm_place_of_birth_sr($d['place_of_birth'] ?? '');
            $pz_career_years = !empty($s['first']['year']) ? (int) ((!empty($d['deathday']) && !empty($s['last']['year'])) ? $s['last']['year'] : wp_date('Y')) - (int) $s['first']['year'] : 0;
          @endphp
          <div class="pzp-card pzp-facts-card pzp-facts-v410">
            <h2 class="pzp-h3">Ukratko</h2>
            <dl class="pzp-facts">
              <div><span class="pzp-fact-ico" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><dt>Zanimanje</dt><dd>{{ $pz_occ ?: $dept_label }}</dd></div>
              @if(!empty($d['birthday']))
                <div><span class="pzp-fact-ico" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h16M5 20v-7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v7"/><path d="M5 15.5c1.2 0 1.8-1 3.5-1s2.3 1 3.5 1 1.8-1 3.5-1 2.3 1 3.5 1"/><path d="M12 12V9M12 6v.01"/></svg></span><dt>Datum rođenja</dt><dd><time datetime="{{ $d['birthday'] }}">{{ pzfilm_sr_date($d['birthday']) }}</time>@if($pz_age_now !== null)<span class="pzp-badge">{{ $pz_age_now }} {{ $age_word($pz_age_now) }}</span>@endif</dd></div>
              @endif
              @if(empty($d['birthday']) && !empty($d['birth_year']))
                <div><span class="pzp-fact-ico" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h16M5 20v-7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v7"/><path d="M5 15.5c1.2 0 1.8-1 3.5-1s2.3 1 3.5 1 1.8-1 3.5-1 2.3 1 3.5 1"/><path d="M12 12V9M12 6v.01"/></svg></span><dt>Godina rođenja</dt><dd>{{ $d['birth_year'] }}.</dd></div>
              @endif
              @if(!empty($d['deathday']))
                <div><span class="pzp-fact-ico" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></span><dt>{{ $fem ? 'Preminula' : ((int) $v['gender'] === 2 ? 'Preminuo' : 'Datum smrti') }}</dt><dd><time datetime="{{ $d['deathday'] }}">{{ pzfilm_sr_date($d['deathday']) }}</time>@if($pz_age_death !== null)<span class="pzp-badge">{{ $pz_age_death }} {{ $age_word($pz_age_death) }}</span>@endif</dd></div>
              @endif
              @if($pz_place)
                <div><span class="pzp-fact-ico" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span><dt>Mesto rođenja</dt><dd>{{ $pz_place }}</dd></div>
              @endif
              @if($v['career'])
                <div><span class="pzp-fact-ico" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></span><dt>Karijera</dt><dd>{{ $v['career'] }}@if($pz_career_years >= 1)<span class="pzp-badge">{{ $pz_career_years }} {{ $age_word($pz_career_years) }}</span>@endif</dd></div>
              @endif
            </dl>
          </div>

          @if(!empty($s['count']))
            {{-- v4.10 (8): Karijera u brojkama - fotografija filmske rolne u zaglavlju, dve pločice sa brojevima, redovi kao pločice --}}
            @php
              $pz_ours = array_values(array_filter($filmography, static fn($m) => !empty($m['permalink'])));
              $pz_on = count($pz_ours);
              $pz_genre_url = !empty($s['top_genre_id']) ? pzfilm_tmdb_genre_category_url($s['top_genre_id']) : '';
              $pz_t = static fn($m) => !empty($m['title_sr']) ? $m['title_sr'] : ($m['title'] ?? '');
            @endphp
            <section class="pzp-card pzp-numbers-card pzp-numbers-v410" aria-labelledby="pz-numbers">
              <div class="pzp-numbers-photo">
                {!! pzfilm_photo('rolna', '340px', 'pzp-numbers-img') !!}
                <h2 class="pzp-h3" id="pz-numbers">Karijera u brojkama</h2>
              </div>
              <div class="pzp-numbers-body">
                <div class="pzp-num-tiles">
                  <div class="pzp-num-tile"><span class="pzp-num">{{ $s['count'] }}</span><span class="pzp-num-label">{{ pzfilm_plural($s['count'], 'film', 'filma', 'filmova') }} u karijeri</span></div>
                  {{-- v4.10.1 (6): samo broj i "Na našem sajtu" (bez spiska filmova i bez reči film/filma/filmova) --}}
                  <div class="pzp-num-tile">
                    <span class="pzp-num">{{ $pz_on }}</span>
                    <span class="pzp-num-label">Na našem sajtu</span>
                  </div>
                  {{-- v4.10 verzija pločice:
                  <div class="pzp-num-tile">
                    <span class="pzp-num">{{ $pz_on }}</span>
                    <span class="pzp-num-label">{{ pzfilm_plural($pz_on, 'film', 'filma', 'filmova') }} na našem sajtu</span>
                    @if($pz_on >= 1 && $pz_on <= 3)
                      <span class="pzp-num-links">@foreach($pz_ours as $pz_m)<a href="{{ $pz_m['permalink'] }}">{{ $pz_t($pz_m) }}</a>@endforeach</span>
                    @elseif($pz_on > 3)
                      <a class="pzp-num-links" href="#pz-filmography">Pogledaj u filmografiji</a>
                    @endif
                  </div>
                  --}}
                </div>
                <div class="pzp-num-rows">
                  @if(!empty($s['first']))
                    @php $pz_first_url = $s['first']['permalink'] ?? ''; @endphp
                    {!! $pz_first_url ? '<a class="pzp-num-row" href="' . esc_url($pz_first_url) . '">' : '<div class="pzp-num-row">' !!}
                      <span class="pzp-fact-ico" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 21V4"/><path d="M5 4h12l-2.5 4L17 12H5"/></svg></span>
                      <span class="pzp-num-row-text"><span class="pzp-num-row-label">Prvi film</span><span class="pzp-num-row-value">{{ $pz_t($s['first']) }}<span class="pzp-num-year"> ({{ $s['first']['year'] }})</span></span></span>
                      @if($pz_first_url)<span class="pzp-num-chev"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></span>@endif
                    {!! $pz_first_url ? '</a>' : '</div>' !!}
                  @endif
                  @if(!empty($s['best']))
                    @php $pz_best_url = $s['best']['permalink'] ?? ''; @endphp
                    {!! $pz_best_url ? '<a class="pzp-num-row" href="' . esc_url($pz_best_url) . '">' : '<div class="pzp-num-row">' !!}
                      <span class="pzp-fact-ico" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/></svg></span>
                      <span class="pzp-num-row-text"><span class="pzp-num-row-label">Najbolje ocenjen</span><span class="pzp-num-row-value">{{ $pz_t($s['best']) }} <span class="pzp-rating">★ {{ number_format((float) $s['best']['vote_average'], 1, ',', '') }}</span></span></span>
                      @if($pz_best_url)<span class="pzp-num-chev"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></span>@endif
                    {!! $pz_best_url ? '</a>' : '</div>' !!}
                  @endif
                  @if(!empty($s['top_genre']))
                    {!! $pz_genre_url ? '<a class="pzp-num-row" href="' . esc_url($pz_genre_url) . '">' : '<div class="pzp-num-row">' !!}
                      <span class="pzp-fact-ico" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg></span>
                      <span class="pzp-num-row-text"><span class="pzp-num-row-label">Najčešći žanr</span><span class="pzp-num-row-value">{{ $s['top_genre'] }}</span></span>
                      @if($pz_genre_url)<span class="pzp-num-chev"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></span>@endif
                    {!! $pz_genre_url ? '</a>' : '</div>' !!}
                  @endif
                </div>
              </div>
            </section>
          @endif

          {{-- v4.9 Ukratko i Karijera (zamenjeno u v4.10):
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
          --}}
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

      {{-- v4.10 (8): umesto reda "Voliš filmove sa …?" isti završni blok kao na kraju posta (placement glumac, cta_type blok).
      <p class="pzp-brza-line" data-pz-cta="glumac" data-cta-type="dugme">
        Voliš filmove sa { { $v['name_sr'] ?: $v['name'] } }? <a href="{ { pzfilm_anketa_url('glumac') } }" data-cta-click>Brza preporuka ti nalazi sledeći →</a>
      </p>
      --}}
      <div class="pzp-play-end-wrap">@include('components.brza-end', ['izvor' => 'glumac'])</div>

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

      {{-- ============ Glasanje: "Koji glumac ti je draži?" ============
           v4.12.1: usklađeno sa referencom KojiGlumacDrazi.html (Pavle). Samo stranica glumca (klasa .pz-duel); stranica
           filma ("Koji film bi radije gledao?", sm-versus-widget) ostaje ista. Glasanje i čuvanje glasova se ne menjaju
           (isti AJAX pzfilm_person_versus_vote, iste data-* oznake i .sm-versus-card-inner za single-person.js).
           Verzija iz v4.12 (.pzv, reflektori) i verzija iz v4.11 su u komentarima ispod. --}}
      @if(count($v['partners']) >= 2)
        @php
          $pa = $v['partners'][0]; $pb = $v['partners'][1];
          $pzd_plural = static fn($n, $one, $few, $many) => ($n % 10 === 1 && $n % 100 !== 11) ? $one : (($n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 12 || $n % 100 > 14)) ? $few : $many);
          $pzd_bg = [800 => asset('images/photos/pzf-sedista-800.webp')->uri(), 1200 => asset('images/photos/pzf-sedista-1200.webp')->uri()];
          $pzd_reel = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4"/></svg>';
        @endphp
        <section class="pz-duel pz-reveal" data-person-versus data-a="{{ $pa['post_id'] }}" data-b="{{ $pb['post_id'] }}" aria-labelledby="pz-versus">
          <!-- Foto: "A large empty auditorium", Jacob Mejicanos, Unsplash (IM6t12LL7KM) -->
          <img class="pz-duel__bg" src="{{ $pzd_bg[800] }}" srcset="{{ $pzd_bg[800] }} 800w, {{ $pzd_bg[1200] }} 1200w" sizes="100vw" width="1200" height="800" alt="" loading="lazy" decoding="async">
          <h2 class="pz-duel__title" id="pz-versus">Koji glumac ti je draži?</h2>
          <p class="pz-duel__lead">Dva glumca s kojima <strong>{{ $v['name'] }}</strong> najčešće deli ekran. Glasaj jednim klikom, bez registracije.</p>
          <div class="pz-duel__stage">
            @foreach([$pa, $pb] as $idx => $p)
              @php
                $pzd_src = pzfilm_person_photo_url($p['post_id'], 'w300');
                $pzd_srcset = $pzd_src ? pzfilm_person_photo_srcset($p['post_id']) : '';
                if (!$pzd_src) { $pzd_src = $p['image']; }
                $pzd_alt = $p['name'] . ($p['name_sr'] && mb_strtolower($p['name_sr']) !== mb_strtolower($p['name']) ? ' (' . $p['name_sr'] . ')' : '');
                $pzd_n = (int) ($p['count'] ?? 0);
              @endphp
              @if($idx === 1)<div class="pz-duel__or" aria-hidden="true">ILI</div>@endif
              <article class="pz-actor">
                <a class="pz-actor__link sm-versus-card-inner" href="{{ $p['url'] }}" data-vote-id="{{ $p['post_id'] }}">
                  <span class="pz-badge" data-pzv-mine hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12l5 5L20 7"/></svg>Tvoj izbor</span>
                  <span class="pz-actor__photo">
                    @if($pzd_src)
                      <img class="pz-actor__fill" src="{{ $pzd_src }}" @if($pzd_srcset) srcset="{{ $pzd_srcset }}" sizes="(max-width: 520px) 46vw, 230px" @endif width="300" height="450" alt="" aria-hidden="true" loading="lazy" decoding="async">
                      <img class="pz-actor__img" src="{{ $pzd_src }}" @if($pzd_srcset) srcset="{{ $pzd_srcset }}" sizes="(max-width: 520px) 46vw, 230px" @endif width="300" height="450" alt="{{ $pzd_alt }}" loading="lazy" decoding="async">
                    @else
                      <span class="pz-actor__initial" aria-hidden="true">{{ mb_substr(trim($p['name'] ?: '?'), 0, 1) }}</span>
                    @endif
                  </span>
                  <div class="pz-actor__info">
                  <h3 class="pz-actor__name">{{ $p['name'] }}</h3>
                  @if($p['name_sr'] && mb_strtolower($p['name_sr']) !== mb_strtolower($p['name']))<p class="pz-actor__sr" lang="sr">{{ $p['name_sr'] }}</p>@endif
                  @if($pzd_n > 0)
                    <span class="pz-actor__shared">{!! $pzd_reel !!}<span class="pz-actor__shared-long">{{ $pzd_n }} {{ $pzd_plural($pzd_n, 'zajednički film', 'zajednička filma', 'zajedničkih filmova') }}</span><span class="pz-actor__shared-short">{{ $pzd_n }} {{ $pzd_plural($pzd_n, 'film', 'filma', 'filmova') }}</span></span>
                  @endif
                  </div>
                  <span class="pz-result" data-versus-percent hidden>
                    <span class="pz-result__top"><span class="pz-result__pct" data-versus-percent-text></span><span class="pz-result__lbl">glasova</span></span>
                    <span class="pz-result__bar"><span data-versus-percent-bar></span></span>
                  </span>
                  <span class="pz-duel__btn" data-versus-choose-btn>Izaberi</span>
                </a>
              </article>
            @endforeach
          </div>
          <p class="pz-duel__foot" data-pzv-foot hidden><span data-pzv-total></span> <a href="#pz-filmography"><span class="pz-duel__foot-long">Pogledaj zajedničke filmove</span><span class="pz-duel__foot-short">Zajednički filmovi</span></a></p>
        </section>
      @endif
      {{-- v4.12 (zamenjeno u v4.12.1, pozadina reflektora i CSS snopovi izbačeni):
      @if(count($v['partners']) >= 2)
        @php
          $pa = $v['partners'][0]; $pb = $v['partners'][1];
          $pzv_shared = static fn($n) => $n . ' ' . (($n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 12 || $n % 100 > 14)) ? 'zajednička filma' : (($n % 10 === 1 && $n % 100 !== 11) ? 'zajednički film' : 'zajedničkih filmova'));
          $pzv_bg = [600 => asset('images/photos/pzf-reflektori-600.webp')->uri(), 1200 => asset('images/photos/pzf-reflektori-1200.webp')->uri()];
        @endphp
        <section class="pzv pz-reveal" data-person-versus data-a="{{ $pa['post_id'] }}" data-b="{{ $pb['post_id'] }}" aria-labelledby="pz-versus">
          <div class="pzv-bg" aria-hidden="true">
            <!-- Foto: Liana S, Unsplash (Z4dBIqRR9j0) -->
            <img class="pzv-bg-photo" src="{{ $pzv_bg[600] }}" srcset="{{ $pzv_bg[600] }} 600w, {{ $pzv_bg[1200] }} 1200w" sizes="(max-width: 600px) 100vw, 900px" width="1200" height="801" alt="" loading="lazy" decoding="async">
            <span class="pzv-bg-shade"></span>
            <span class="pzv-beam pzv-beam--a"></span>
            <span class="pzv-beam pzv-beam--b"></span>
          </div>
          <div class="pzv-inner">
            <h2 class="pzv-title" id="pz-versus">Koji glumac ti je draži?</h2>
            <p class="pzv-lead">Dva glumca s kojima {{ $v['name'] }} najčešće deli ekran. Glasaj jednim klikom, bez registracije.</p>
            <div class="pzv-duel">
              @foreach([$pa, $pb] as $idx => $p)
                @php
                  $pzv_src = pzfilm_person_photo_url($p['post_id'], 'w300');
                  $pzv_srcset = $pzv_src ? pzfilm_person_photo_srcset($p['post_id']) : '';
                  if (!$pzv_src) { $pzv_src = $p['image']; }
                  $pzv_alt = $p['name'] . ($p['name_sr'] && mb_strtolower($p['name_sr']) !== mb_strtolower($p['name']) ? ' (' . $p['name_sr'] . ')' : '');
                @endphp
                <article class="pzv-card">
                  <a class="pzv-card-inner sm-versus-card-inner" href="{{ $p['url'] }}" data-vote-id="{{ $p['post_id'] }}">
                    <span class="pzv-frame">
                      @if($pzv_src)
                        <img class="pzv-frame-blur" src="{{ $pzv_src }}" @if($pzv_srcset) srcset="{{ $pzv_srcset }}" sizes="(max-width: 600px) 46vw, 230px" @endif width="300" height="450" alt="" aria-hidden="true" loading="lazy" decoding="async">
                        <img class="pzv-frame-img" src="{{ $pzv_src }}" @if($pzv_srcset) srcset="{{ $pzv_srcset }}" sizes="(max-width: 600px) 46vw, 230px" @endif width="300" height="450" alt="{{ $pzv_alt }}" loading="lazy" decoding="async">
                      @else
                        <span class="pzv-frame-fallback" aria-hidden="true">{{ mb_substr(trim($p['name'] ?: '?'), 0, 1) }}</span>
                      @endif
                      @if(!empty($p['count']))<span class="pzv-shared">{{ $pzv_shared((int) $p['count']) }}</span>@endif
                      <span class="pzv-mine" data-pzv-mine hidden>Tvoj izbor</span>
                    </span>
                    <span class="pzv-names">
                      <h3 class="pzv-name">{{ $p['name'] }}</h3>
                      @if($p['name_sr'])<span class="pzv-name-sr" lang="sr">{{ $p['name_sr'] }}</span>@endif
                    </span>
                    <span class="pzv-percent" data-versus-percent hidden>
                      <span class="pzv-percent-bar" data-versus-percent-bar></span>
                      <span class="pzv-percent-text" data-versus-percent-text></span>
                    </span>
                    <span class="pzv-btn" data-versus-choose-btn>Izaberi</span>
                  </a>
                </article>
              @endforeach
              <div class="pzv-or" aria-hidden="true"><span>ILI</span></div>
            </div>
            <p class="pzv-total" data-pzv-total hidden></p>
          </div>
        </section>
      @endif
      --}}
      {{-- v4.11 i ranije (zamenjeno u v4.12):
      { {-- ============ Glasanje (isti vizuelni jezik i tabela glasova kao za filmove) ============ --} }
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
      --}}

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
                  <span class="sm-lists-title">{{ pzfilm_plain_title($pid) }}</span>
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
