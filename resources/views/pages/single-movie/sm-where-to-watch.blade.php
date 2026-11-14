{{--
  B2: "Gde gledati" - TMDB watch/providers (izvor podataka: JustWatch), podrazumevano Srbija, uz
  izbor HR/BA/ME/MK. Svih 5 zemalja je u HTML-u (bez JS-a vidi se Srbija); mali JS samo prebacuje.
  Podaci se osvežavaju kroz "PZ SEO alati" (Action Scheduler), nikad tokom renderovanja.
--}}
@php
  $pz_seo = pzfilm_movie_seo(get_the_ID());
  $pz_watch = $pz_seo['watch'];
  $pz_countries = PZFILM_WATCH_COUNTRIES;
  $pz_groups = PZFILM_WATCH_GROUPS;
  $pz_movie_title = $pz_seo['title'];
@endphp

<section class="sm-watch-section pz-reveal" id="gde-gledati" aria-labelledby="gde-gledati-title" data-watch-section>
  <div class="container sm-watch-holder">
    <div class="sm-watch-header">
      <h2 id="gde-gledati-title">Gde gledati {{ $pz_movie_title }}</h2>
      <div class="sm-watch-countries" role="tablist" aria-label="Izaberi zemlju">
        @foreach($pz_countries as $cc => $country)
          <button type="button" role="tab" class="sm-watch-country{{ $cc === 'RS' ? ' is-active' : '' }}"
                  aria-selected="{{ $cc === 'RS' ? 'true' : 'false' }}" aria-controls="gde-gledati-{{ strtolower($cc) }}"
                  data-watch-country="{{ $cc }}">{{ $cc === 'RS' ? 'Srbija' : $country['name'] }}</button>
        @endforeach
      </div>
    </div>

    @foreach($pz_countries as $cc => $country)
      @php
        $row = $pz_watch['providers'][$cc] ?? [];
        $has = false;
        foreach (array_keys($pz_groups) as $g) { if (!empty($row[$g])) { $has = true; break; } }
      @endphp
      <div class="sm-watch-panel" id="gde-gledati-{{ strtolower($cc) }}" role="tabpanel" data-watch-panel="{{ $cc }}" @if($cc !== 'RS') hidden @endif>
        @if($has)
          <div class="sm-watch-groups">
            @foreach($pz_groups as $g => $label)
              @if(!empty($row[$g]))
                <div class="sm-watch-group">
                  <h3 class="sm-watch-group-title">{{ $label }}</h3>
                  <ul class="sm-watch-list">
                    @foreach($row[$g] as $p)
                      <li class="sm-watch-provider">
                        <a href="{{ $row['link'] ?: 'https://www.themoviedb.org/movie/' . get_post_meta(get_the_ID(), 'movie_id', true) . '/watch?locale=' . $cc }}" target="_blank" rel="noopener nofollow">
                          @if(!empty($p['logo_path']))
                            <img src="https://media.themoviedb.org/t/p/w92{{ $p['logo_path'] }}" alt="" width="46" height="46" loading="lazy" decoding="async">
                          @endif
                          <span>{{ $p['name'] }}</span>
                        </a>
                      </li>
                    @endforeach
                  </ul>
                </div>
              @endif
            @endforeach
          </div>
        @else
          <p class="sm-watch-empty">Trenutno nemamo podatke o legalnoj dostupnosti {{ $country['locative'] }}.</p>
        @endif
      </div>
    @endforeach

    <p class="sm-watch-source">
      Podaci o dostupnosti:
      <a href="https://www.justwatch.com/" target="_blank" rel="noopener nofollow">JustWatch</a>
      (preko <a href="https://www.themoviedb.org/" target="_blank" rel="noopener nofollow">TMDB</a>).
      @if($pz_watch['fetched_at'])
        Osveženo: <time datetime="{{ wp_date('Y-m-d', $pz_watch['fetched_at']) }}">{{ wp_date('j. n. Y.', $pz_watch['fetched_at']) }}</time>
      @endif
      Ponuda se menja; proveri kod servisa pre gledanja.
    </p>
  </div>
</section>
