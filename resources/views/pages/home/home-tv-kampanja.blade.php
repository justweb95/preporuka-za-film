{{--
  v4.14.1 (kampanja): plaćeni TV red kao zasebna sekcija odmah ispod hero dela (mesto 2 na naslovnoj),
  "Filmske premijere" (bioskopi) ide ispod nje. Ranije je TV red bio u sekciji premijera (home-premijere-tv.blade.php, ne koristi se).
  Podaci: pzfilm_tv_row() (kampanje.php). Ništa se ne ispisuje van perioda iz podešavanja ili bez filmova sa terminom.
  Izgled kao TV vodič: plakat (2:3, contain) sa hover efektom kao "Najgledanije kategorije" (pz-card-fx.css), ispod red programa
  (vreme, dan, linija sa tačkom; "Danas"/"Noćas" sa tačkom koja pulsira), naslov, žanr, kanal. Samo CSS, bez nove skripte.
  GA4: cta_view/cta_click kroz [data-pz-cta] (brza-strip.js): placement home_tv, cta_type kartica | procitaj | logo | dugme | program (v4.14.6), campaign.
--}}
@php
  $tvk = function_exists('pzfilm_tv_row') ? pzfilm_tv_row() : null;
@endphp

@if ($tvk)
  @php
    $tvk_sponsor = $tvk['sponsor'];
    $tvk_logo = pzfilm_tv_sponsor_logo($tvk_sponsor);
    $tvk_cta = $tvk['cta'];
  @endphp
  <section class="home-tvk" aria-labelledby="home-tvk-title" data-pz-cta="home_tv" data-cta-type="kartica"@if ($tvk['campaign'] !== '') data-cta-campaign="{{ $tvk['campaign'] }}"@endif>
    <div class="home-tvk-snow" aria-hidden="true"></div>
    {{-- v4.14.2: sitne pahuljice (padaju i njišu se) i sneg koji se skuplja na dnu sekcije (najviše 26 px) --}}
    <div class="home-tvk-flakes" aria-hidden="true"></div>
    {{-- v4.14.5: sneg na dnu sekcije isključen --}}
    {{-- <div class="home-tvk-drift" aria-hidden="true"></div> --}}
    <div class="container home-tvk-holder">
      <header class="home-tvk-head">
        {{-- v4.14.6: tekstualni link "Ceo praznični program" (link za sekciju na naslovnoj) desno od oznake i loga;
             na telefonu ispod naslova i podnaslova (raspored u CSS-u, bez skripte, mesto je u HTML-u od početka = CLS 0) --}}
        <div class="home-tvk-intro{{ $tvk['program'] !== '' ? ' has-program' : '' }}">
          <div class="home-tvk-eyebrow">
            @if ($tvk['sponsored'])
              <span class="home-tvk-label">Sponzorisano</span>
            @endif
            @if ($tvk_sponsor)
              @if ($tvk_sponsor['url'])
                <a class="home-tvk-brand" href="{!! esc_url($tvk_sponsor['url']) !!}" target="_blank" rel="sponsored noopener" data-cta-click data-cta-type="logo">
              @else
                <span class="home-tvk-brand">
              @endif
                {{-- v4.14.5: crvena tačka koja pulsira izbačena --}}
                {{-- <span class="home-tvk-brand-dot" aria-hidden="true"></span> --}}
                @if ($tvk_logo)
                  {!! $tvk_logo !!}
                @else
                  <span class="home-tvk-brand-name">{{ $tvk_sponsor['name'] }}</span>
                @endif
              @if ($tvk_sponsor['url'])
                </a>
              @else
                </span>
              @endif
            @endif
          </div>
          @if ($tvk['program'] !== '')
            <a class="home-tvk-program" href="{!! esc_url($tvk['program']) !!}" target="_blank" rel="sponsored noopener" data-cta-click data-cta-type="program">Ceo praznični program <span class="home-tvk-program-arrow" aria-hidden="true">→</span></a>
          @endif
          <h2 id="home-tvk-title" class="home-tvk-title">{{ $tvk['title'] }}</h2>
          @if ($tvk['subtitle'] !== '')
            <p class="home-tvk-sub">{{ $tvk['subtitle'] }}</p>
          @endif
        </div>
        @if ($tvk_cta)
          <a class="home-tvk-cta" href="{!! esc_url($tvk_cta['href']) !!}"@if ($tvk_cta['external']) target="_blank" rel="sponsored noopener"@endif data-cta-click data-cta-type="dugme">
            <span>{{ $tvk_cta['label'] }}</span>
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="M5 12h13M13 6l6 6-6 6"/></svg>
          </a>
        @endif
      </header>

      <ol class="home-tvk-row pzfx-group" aria-label="Program">
        @foreach ($tvk['items'] as $m)
          @php $m_poster = pzfilm_premiere_poster_attrs($m['poster'], '(max-width: 600px) 160px, (max-width: 900px) 180px, 240px'); @endphp
          <li class="tvk-card pzfx{{ $m['badge_now'] ? ' is-live' : '' }}{{ $m['premiere'] ? ' is-premiere' : '' }}"{!! pzfilm_poster_glow_style($m['id']) !!}>
            <a class="tvk-link pzfx-link" href="{!! esc_url($m['url']) !!}" data-cta-click data-cta-type="{{ $m['cta_type'] }}">
              <span class="tvk-poster pzfx-poster">
                <img src="{{ esc_url($m_poster['src']) }}"
                  @if ($m_poster['srcset']) srcset="{{ esc_attr($m_poster['srcset']) }}" sizes="{{ esc_attr($m_poster['sizes']) }}" @endif
                  alt="{{ $m['title'] }} poster" width="342" height="513" loading="lazy" decoding="async">
                @if ($m['premiere'])
                  <span class="tvk-ribbon">Premijera</span>
                @endif
                <span class="pzfx-cta" aria-hidden="true">{{ $m['label'] }} <span class="pzfx-cta-arrow">→</span></span>
              </span>
              <span class="tvk-slot">
                <time class="tvk-when" datetime="{{ $m['next'] }}" aria-label="{{ $m['badge'] }}">
                  <span class="tvk-day">{{ $m['day'] }}</span>
                  <span class="tvk-time">{{ $m['time'] }}</span>
                </time>
              </span>
              <h3 class="tvk-title pzfx-title">{{ $m['title'] }}</h3>
              <span class="tvk-meta">{{ $m['genre'] }}@if ($m['channel'] !== '')<span class="tvk-channel">{{ $m['channel'] }}</span>@endif</span>
            </a>
          </li>
        @endforeach
      </ol>
    </div>
  </section>
@endif
