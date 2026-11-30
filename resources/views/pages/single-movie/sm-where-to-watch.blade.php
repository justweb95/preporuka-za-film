{{--
  v4.10 (7): "Gde gledati" - prozor (desktop u sredini, telefon odozdo sa ručkom). Otvara ga kartica u hero delu
  (data-watch-open). Ceo sadržaj je u HTML-u (SEO). Podaci: TMDB watch/providers (izvor JustWatch), RS/HR/BA/ME/MK,
  osvežavaju se u pozadini (PZ SEO alati / nedeljno), nikad tokom renderovanja.
  Kartice zemalja: prava zastavica (flag-icons, MIT), naziv i broj opcija; zemlja bez ponude je prigušena ali klikabilna.
  Grupe: Uključeno u pretplatu, Besplatno uz reklame (free + ads), Iznajmi, Kupi. Pločica servisa ima data-provider-id
  i data-country (v4.11: zamena linka za affiliate bez promene izgleda). Stara verzija je u komentaru na dnu fajla.
--}}
@php
  $pz_seo = pzfilm_movie_seo(get_the_ID());
  $pz_watch = $pz_seo['watch'];
  $pz_sum = pzfilm_watch_summary($pz_watch);
  $pz_countries = PZFILM_WATCH_COUNTRIES;
  $pz_short = ['RS' => 'Srbija', 'HR' => 'Hrvatska', 'BA' => 'BiH', 'ME' => 'Crna Gora', 'MK' => 'S. Makedonija'];
  $pz_v410_groups = [
    'flatrate' => ['label' => 'Uključeno u pretplatu', 'type' => 'Pretplata', 'keys' => ['flatrate'], 'icon' => '<circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l6-3.5z"/>'],
    'free'     => ['label' => 'Besplatno uz reklame', 'type' => 'Besplatno uz reklame', 'keys' => ['free', 'ads'], 'icon' => '<rect x="3" y="5" width="18" height="12" rx="2"/><path d="M8 21h8M12 17v4"/>'],
    'rent'     => ['label' => 'Iznajmi', 'type' => 'Iznajmljivanje', 'keys' => ['rent'], 'icon' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
    'buy'      => ['label' => 'Kupi', 'type' => 'Kupovina', 'keys' => ['buy'], 'icon' => '<path d="M6 8h12l-1 12H7z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'],
  ];
  $pz_movie_title = $pz_seo['title'];
  $pz_poster = ltrim((string) get_post_meta(get_the_ID(), 'poster_path', true), '/');
  $pz_tmdb = get_post_meta(get_the_ID(), 'movie_id', true);
  // Servisi se pretražuju po originalnom naslovu (srpski naslov servisi uglavnom ne znaju).
  $pz_search_title = trim((string) get_post_meta(get_the_ID(), 'original_title', true)) ?: $pz_movie_title;
  $pz_with_offer = array_keys(array_filter($pz_sum['countries'], fn($c) => $c['count'] > 0));
  // v4.14.5 (kampanja): termini na TV-u (Viasat Kino) iznad striming ponude, samo dok traje TV red i ima termina
  $pz_tvw = function_exists('pzfilm_tv_watch_block') ? pzfilm_tv_watch_block(get_the_ID()) : null;
@endphp

<dialog class="pz-watch-modal pz-watch-modal--v410" id="gde-gledati" aria-labelledby="gde-gledati-title" data-watch-section data-watch-modal>
  <div class="pz-watch-sheet">
    <span class="pz-watch-handle" aria-hidden="true"></span>
    <button type="button" class="pz-watch-close" data-watch-close aria-label="Zatvori">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>

    <header class="pz-watch-head">
      @if($pz_poster)
        <img class="pz-watch-poster" src="https://image.tmdb.org/t/p/w154/{{ $pz_poster }}" alt="" width="64" height="96" loading="lazy" decoding="async">
      @endif
      <div>
        <p class="pz-watch-eyebrow">Legalno gledanje u regionu</p>
        <h2 id="gde-gledati-title">Gde gledati {{ $pz_movie_title }}</h2>
      </div>
    </header>

    @if($pz_tvw)
      {{-- v4.14.5 (kampanja): "Na TV-u" – kanal i sledeći termini (najviše 3), dugme sponzora. GA4: placement film_tv. --}}
      <section class="pz-watch-tv" aria-labelledby="gde-gledati-tv" data-pz-cta="film_tv" data-cta-type="dugme"@if($pz_tvw['campaign'] !== '') data-cta-campaign="{{ $pz_tvw['campaign'] }}"@endif>
        <div class="pz-watch-tv-head">
          <h3 id="gde-gledati-tv" class="pz-watch-tv-label">Na TV-u</h3>
          @if($pz_tvw['sponsored'])<span class="pz-watch-tv-sponsored">Sponzorisano</span>@endif
        </div>
        <ul class="pz-watch-tv-list">
          @foreach($pz_tvw['airings'] as $pz_i => $pz_a)
            <li class="pz-watch-tv-row{{ $pz_i === 0 ? ' is-next' : '' }}">
              <span class="pz-watch-tv-channel">{{ $pz_tvw['channel'] }}</span>
              <span class="pz-watch-tv-when">
                @if($pz_a['premiere'])<span class="pz-watch-tv-premiere">Premijera</span>@endif
                <time datetime="{{ $pz_a['datetime'] }}">{{ $pz_a['text'] }}</time>
              </span>
            </li>
          @endforeach
        </ul>
        @if($pz_tvw['cta'])
          <a class="pz-watch-tv-cta" href="{!! esc_url($pz_tvw['cta']['href']) !!}"@if($pz_tvw['cta']['external']) target="_blank" rel="sponsored noopener"@endif data-cta-click>{{ $pz_tvw['cta']['label'] }}</a>
        @endif
      </section>
      <p class="pz-watch-tv-label pz-watch-stream-label">Striming i iznajmljivanje</p>
    @endif

    <div class="pz-watch-countries" role="tablist" aria-label="Izaberi zemlju">
      @foreach($pz_countries as $cc => $country)
        @php $pz_n = $pz_sum['countries'][$cc]['count']; @endphp
        <button type="button" role="tab" class="pz-watch-country{{ $cc === 'RS' ? ' is-active' : '' }}{{ $pz_n ? '' : ' is-none' }}"
                aria-selected="{{ $cc === 'RS' ? 'true' : 'false' }}" aria-controls="gde-gledati-{{ strtolower($cc) }}"
                data-watch-country="{{ $cc }}">
          {!! pzfilm_flag($cc) !!}{{ $country['name'] }}
          @if($pz_n)<span class="pz-watch-count" aria-label="{{ $pz_n }} {{ pzfilm_plural($pz_n, 'opcija', 'opcije', 'opcija') }}">{{ $pz_n }}</span>@endif
        </button>
      @endforeach
    </div>

    <div class="pz-watch-body">
      @foreach($pz_countries as $cc => $country)
        @php
          $row = $pz_watch['providers'][$cc] ?? [];
          $link = !empty($row['link']) ? $row['link'] : 'https://www.themoviedb.org/movie/' . $pz_tmdb . '/watch?locale=' . $cc;
          $pz_has = $pz_sum['countries'][$cc]['count'] > 0;
        @endphp
        <div class="pz-watch-panel" id="gde-gledati-{{ strtolower($cc) }}" role="tabpanel" data-watch-panel="{{ $cc }}" @if($cc !== 'RS') hidden @endif>
          @if($pz_has)
            @foreach($pz_v410_groups as $g => $grp)
              @php $pz_list = []; foreach ($grp['keys'] as $k) { foreach (($row[$k] ?? []) as $pp) { $pz_list[] = $pp; } } @endphp
              @if($pz_list)
                <section class="pz-watch-group">
                  <h3 class="pz-watch-group-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $grp['icon'] !!}</svg>
                    {{ $grp['label'] }}
                  </h3>
                  <ul class="pz-watch-list">
                    @foreach($pz_list as $p)
                      <li>
                        @php $pz_href = pzfilm_provider_link($p['name'], $pz_search_title, $link); @endphp
                        <a class="pz-watch-provider" href="{{ $pz_href }}" target="_blank" rel="noopener nofollow{{ pzfilm_provider_link_is_sponsored($pz_href) ? ' sponsored' : '' }}" data-provider-id="{{ (int) ($p['id'] ?? 0) }}" data-country="{{ $cc }}">
                          @if(!empty($p['logo_path']))
                            <img src="https://image.tmdb.org/t/p/w92{{ $p['logo_path'] }}" alt="{{ $p['name'] }}" width="48" height="48" loading="lazy" decoding="async">
                          @else
                            <span class="pz-watch-provider-fallback" aria-hidden="true">{{ mb_substr($p['name'], 0, 1) }}</span>
                          @endif
                          <span class="pz-watch-provider-text">
                            <span class="pz-watch-provider-name">{{ $p['name'] }}</span>
                            <span class="pz-watch-provider-type">{{ $grp['type'] }}</span>
                          </span>
                          <svg class="pz-watch-provider-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
                        </a>
                      </li>
                    @endforeach
                  </ul>
                </section>
              @endif
            @endforeach
          @else
            <div class="pz-watch-empty">
              <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="12" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
              @if($pz_with_offer)
                <p class="pz-watch-empty-title">{{ ucfirst($country['locative']) }} trenutno nema {{ $pz_tvw ? 'striming ponude' : 'legalne ponude' }}</p>{{-- v4.14.5: uz "Na TV-u" ne piše "nema legalne ponude" --}}
                <p class="pz-watch-empty-text">Film je dostupan u ovim zemljama regiona.</p>
                <div class="pz-watch-jump">
                  @foreach($pz_with_offer as $pz_cc)
                    <button type="button" class="pz-watch-jump-btn" data-watch-jump="{{ $pz_cc }}">{!! pzfilm_flag($pz_cc) !!}{{ $pz_short[$pz_cc] }}</button>
                  @endforeach
                </div>
              @else
                <p class="pz-watch-empty-title">Trenutno nema {{ $pz_tvw ? 'striming ponude' : 'legalne ponude' }} ni u jednoj zemlji regiona.</p>
              @endif
            </div>
          @endif
        </div>
      @endforeach
    </div>

    <footer class="pz-watch-foot">
      <p>
        Podatke daje <a href="https://www.justwatch.com/" target="_blank" rel="noopener nofollow">JustWatch</a>
        preko <a href="https://www.themoviedb.org/" target="_blank" rel="noopener nofollow">TMDB</a>.
        @if($pz_watch['fetched_at'])
          Osveženo <time datetime="{{ wp_date('Y-m-d', $pz_watch['fetched_at']) }}">{{ pzfilm_sr_date(wp_date('Y-m-d', $pz_watch['fetched_at'])) }}</time>
        @endif
        Ponuda se menja, proveri kod servisa pre gledanja.
      </p>
    </footer>
  </div>
</dialog>

{{-- v4.9 verzija prozora (zamenjena u v4.10), za vraćanje skini komentar i obriši gornji blok:
{ {--
  "Gde gledati" - popup (dizajn v4). Otvara ga dugme "Gde gledati" i traka sa logoima u hero delu
  (data-watch-open). Ceo sadržaj je u HTML-u (SEO).
  Podaci: TMDB watch/providers (izvor JustWatch), podrazumevano Srbija, uz HR/BA/ME/MK.
  Podaci se osvežavaju u pozadini (PZ SEO alati / nedeljno), nikad tokom renderovanja.
--} }
@php
  $pz_seo = pzfilm_movie_seo(get_the_ID());
  $pz_watch = $pz_seo['watch'];
  $pz_countries = PZFILM_WATCH_COUNTRIES;
  $pz_groups = PZFILM_WATCH_GROUPS;
  $pz_movie_title = $pz_seo['title'];
  $pz_poster = ltrim((string) get_post_meta(get_the_ID(), 'poster_path', true), '/');
  $pz_tmdb = get_post_meta(get_the_ID(), 'movie_id', true);
  // Servisi se pretražuju po originalnom naslovu (srpski naslov servisi uglavnom ne znaju).
  $pz_search_title = trim((string) get_post_meta(get_the_ID(), 'original_title', true)) ?: $pz_movie_title;
  $pz_group_icons = [
    'flatrate' => '<path fill="currentColor" d="M21 3H3a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5v2h8v-2h5a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2Zm0 14H3V5h18v12Zm-11-2 6-4-6-4v8Z"/>',
    'free'     => '<path fill="currentColor" d="M20 6h-2.18A3 3 0 0 0 12 3.76 3 3 0 0 0 6.18 6H4a2 2 0 0 0-2 2v3h1v9h18v-9h1V8a2 2 0 0 0-2-2Zm-5-1a1 1 0 1 1 0 2h-2a1 1 0 0 1 2-2Zm-6 0a1 1 0 0 1 1 1v1H9a1 1 0 0 1 0-2Zm2 14H5v-8h6v8Zm0-10H4V8h7v1Zm8 10h-6v-8h6v8Zm1-10h-7V8h7v1Z"/>',
    'ads'      => '<path fill="currentColor" d="M18 11v2h4v-2h-4Zm-2 6.61c.96.71 2.21 1.65 3.2 2.39.4-.53.8-1.07 1.2-1.6-.99-.74-2.24-1.68-3.2-2.4-.4.54-.8 1.08-1.2 1.61ZM20.4 5.6c-.4-.53-.8-1.07-1.2-1.6-.99.74-2.24 1.68-3.2 2.4.4.53.8 1.07 1.2 1.6.96-.72 2.21-1.65 3.2-2.4ZM4 9a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h1v4h2v-4h1l5 3V6L8 9H4Zm11.5 3c0-1.33-.58-2.53-1.5-3.35v6.69c.92-.81 1.5-2.01 1.5-3.34Z"/>',
    'rent'     => '<path fill="currentColor" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16Zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7Z"/>',
    'buy'      => '<path fill="currentColor" d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM7.2 14.8h9.45a2 2 0 0 0 1.75-1.03L22 7.25 20.25 6.3 16.65 12.8H8.53L4.27 4H1v2h2l3.6 7.59L5.25 16A2 2 0 0 0 7 19h12v-2H7.42l.78-2.2Z"/>',
  ];
@endphp

<dialog class="pz-watch-modal" id="gde-gledati" aria-labelledby="gde-gledati-title" data-watch-section data-watch-modal>
  <div class="pz-watch-sheet">
    <button type="button" class="pz-watch-close" data-watch-close aria-label="Zatvori">
      <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M18.3 5.7 12 12l6.3 6.3-1.4 1.4L10.6 13.4 4.3 19.7 2.9 18.3 9.2 12 2.9 5.7 4.3 4.3l6.3 6.3 6.3-6.3 1.4 1.4Z"/></svg>
    </button>

    <header class="pz-watch-head">
      @if($pz_poster)
        <img class="pz-watch-poster" src="https://image.tmdb.org/t/p/w154/{{ $pz_poster }}" alt="" width="64" height="96" loading="lazy" decoding="async">
      @endif
      <div>
        <p class="pz-watch-eyebrow">Legalno gledanje</p>
        <h2 id="gde-gledati-title">Gde gledati {{ $pz_movie_title }}</h2>
      </div>
    </header>

    <div class="pz-watch-countries" role="tablist" aria-label="Izaberi zemlju">
      @foreach($pz_countries as $cc => $country)
        <button type="button" role="tab" class="pz-watch-country{{ $cc === 'RS' ? ' is-active' : '' }}"
                aria-selected="{{ $cc === 'RS' ? 'true' : 'false' }}" aria-controls="gde-gledati-{{ strtolower($cc) }}"
                data-watch-country="{{ $cc }}">
          <span class="pz-watch-flag" aria-hidden="true">{{ $cc }}</span>{{ $country['name'] }}
        </button>
      @endforeach
    </div>

    <div class="pz-watch-body">
      @foreach($pz_countries as $cc => $country)
        @php
          $row = $pz_watch['providers'][$cc] ?? [];
          $has = false;
          foreach (array_keys($pz_groups) as $g) { if (!empty($row[$g])) { $has = true; break; } }
          $link = !empty($row['link']) ? $row['link'] : 'https://www.themoviedb.org/movie/' . $pz_tmdb . '/watch?locale=' . $cc;
        @endphp
        <div class="pz-watch-panel" id="gde-gledati-{{ strtolower($cc) }}" role="tabpanel" data-watch-panel="{{ $cc }}" @if($cc !== 'RS') hidden @endif>
          @if($has)
            @foreach($pz_groups as $g => $label)
              @if(!empty($row[$g]))
                <section class="pz-watch-group">
                  <h3 class="pz-watch-group-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">{!! $pz_group_icons[$g] !!}</svg>
                    {{ $label }}
                  </h3>
                  <ul class="pz-watch-list">
                    @foreach($row[$g] as $p)
                      <li>
                        @php $pz_href = pzfilm_provider_link($p['name'], $pz_search_title, $link); @endphp
                        <a class="pz-watch-provider" href="{{ $pz_href }}" target="_blank" rel="noopener nofollow{{ pzfilm_provider_link_is_sponsored($pz_href) ? ' sponsored' : '' }}">
                          @if(!empty($p['logo_path']))
                            <img src="https://image.tmdb.org/t/p/w92{{ $p['logo_path'] }}" alt="" width="52" height="52" loading="lazy" decoding="async">
                          @else
                            <span class="pz-watch-provider-fallback" aria-hidden="true">{{ mb_substr($p['name'], 0, 1) }}</span>
                          @endif
                          <span class="pz-watch-provider-name">{{ $p['name'] }}</span>
                          <svg class="pz-watch-provider-arrow" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7ZM19 19H5V5h7V3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7h-2v7Z"/></svg>
                        </a>
                      </li>
                    @endforeach
                  </ul>
                </section>
              @endif
            @endforeach
          @else
            <div class="pz-watch-empty">
              <svg width="40" height="40" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21 3H3a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5v2h8v-2h5a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2Zm0 14H3V5h18v12Z"/></svg>
              <p>Trenutno nemamo podatke o legalnoj dostupnosti {{ $country['locative'] }}.</p>
              <span>Pogledaj druge zemlje iznad – ponuda se često razlikuje.</span>
            </div>
          @endif
        </div>
      @endforeach
    </div>

    <footer class="pz-watch-foot">
      <p>
        Podatke daje <a href="https://www.justwatch.com/" target="_blank" rel="noopener nofollow">JustWatch</a>
        preko <a href="https://www.themoviedb.org/" target="_blank" rel="noopener nofollow">TMDB</a>.
        @if($pz_watch['fetched_at'])
          Osveženo <time datetime="{{ wp_date('Y-m-d', $pz_watch['fetched_at']) }}">{{ wp_date('j. n. Y.', $pz_watch['fetched_at']) }}</time>
        @endif
        Ponuda se menja – proveri kod servisa pre gledanja.
      </p>
    </footer>
  </div>
</dialog>

--}}
