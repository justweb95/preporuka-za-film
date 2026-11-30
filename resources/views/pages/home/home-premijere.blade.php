{{--
  v4.13: "Filmske premijere" (između home-hero i home-category-subhero).
  Podaci: pzfilm_premieres() u premijere.php (polja pz_cinema_* na filmu, Europe/Belgrade).
  0 filmova: ništa se ne ispisuje; 1 film: istaknuta kartica (ulaznica); v4.14.4: 2 filma: dve manje ulaznice;
  3–5: ulaznica + "repertoar" (ranije 2–5: red kartica, telefon: skrol u stranu).
  Bez JavaScript-a za prikaz; GA4 cta_click ide kroz postojeći [data-pz-cta] (brza-strip.js).
--}}
@php
  $pz_prem = pzfilm_premieres();
  $pz_prem_partner = pzfilm_premiere_partner();
  // v4.14 (kampanja): TV red ispod bioskopskih filmova (null van perioda iz podešavanja ili bez filmova sa terminom).
  // $pz_tv = function_exists('pzfilm_tv_row') ? pzfilm_tv_row() : null;
  // v4.14.1: TV red je zasebna sekcija iznad ove (pages/home/home-tv-kampanja.blade.php, mesto 2 na naslovnoj),
  // pa je ovde uvek null: sekcija je opet samo za bioskope (ostala TV grananja ispod ostaju za slučaj vraćanja).
  $pz_tv = null;
  // v4.14.4: 1 film = ulaznica; 2 filma = dve manje ulaznice jedna pored druge; 3–5 = ulaznica za prvi film
  // (najbliža premijera ili najnoviji u bioskopima) + "repertoar" manjih ulaznica ispod. Ranije: 2–5 = red kartica.
  $pz_prem_n = count($pz_prem);
  $pz_lead = ($pz_prem_n === 1 || $pz_prem_n >= 3) ? $pz_prem[0] : null;
  $pz_minis = $pz_lead ? array_slice($pz_prem, 1) : $pz_prem;
@endphp

{{-- v4.14 (kampanja): sekcija se ispisuje i kad postoji samo TV red; home_premijere (GA4) samo kad ima bioskopskih filmova.
@if (!empty($pz_prem))
  <section class="home-premijere" aria-labelledby="home-premijere-title" data-pz-cta="home_premijere" data-cta-type="kartica">
--}}
@if (!empty($pz_prem) || $pz_tv)
  <section class="home-premijere{{ $pz_tv ? ' has-tv' : '' }}{{ empty($pz_prem) ? ' is-tv-only' : '' }}" aria-labelledby="home-premijere-title"@if (!empty($pz_prem)) data-pz-cta="home_premijere" data-cta-type="kartica"@endif>
    <div class="container home-premijere-holder">
      <div class="home-premijere-header">
        <h2 id="home-premijere-title">Filmske premijere</h2>
        {{-- <p>Filmovi koji stižu i oni koji su upravo u bioskopima.</p> (v4.14: drugi tekst kad postoji TV red) --}}
        <p>{{ $pz_tv ? 'Filmovi koji stižu u bioskope i na TV.' : 'Filmovi koji stižu i oni koji su upravo u bioskopima.' }}</p>
        @if ($pz_prem_partner)
          @php $pz_prem_plogo = pzfilm_premiere_partner_logo($pz_prem_partner, 28); @endphp
          @if ($pz_prem_partner['url'])
            <a class="pzprem-partner" href="{{ esc_url($pz_prem_partner['url']) }}" target="_blank" rel="sponsored noopener">
          @else
            <span class="pzprem-partner">
          @endif
            @if ($pz_prem_plogo)<span class="pzprem-partner-logo">{!! $pz_prem_plogo !!}</span>@endif
            <span>U saradnji sa <strong>{{ $pz_prem_partner['name'] }}</strong></span>
          @if ($pz_prem_partner['url'])
            </a>
          @else
            </span>
          @endif
        @endif
      </div>

      @if ($pz_lead)
        {{-- v4.13 istaknuta kartica (poster + tekst + red "U bioskope donosi") zamenjena u v4.14 "premijernom ulaznicom":
             pozadina filma, nakrivljen poster, odsečak sa datumom, odbrojavanjem i distributerom (logo + link). --}}
        @php
          $f = $pz_lead;
          $f_poster = pzfilm_premiere_poster_attrs($f['poster'], '(max-width: 600px) 180px, 240px');
          $f_bg = pzfilm_premiere_backdrop_attrs($f['id']);
          $f_trailer = pzfilm_premiere_trailer_url($f['id']);
          $f_ticket = pzfilm_premiere_ticket($f);
          $f_dist = pzfilm_premiere_distributor($f, $pz_prem_partner, 40);
          $f_blurb = pzfilm_premiere_blurb($f['id']);
        @endphp
        <article class="pzprem-feature pzprem-ticket{{ $pz_minis ? ' has-rep' : '' }} {{ $f['upcoming'] ? 'is-soon' : 'is-now' }}"{!! pzfilm_poster_glow_style($f['id'], '--pzprem-tint') !!}>
          @if ($f_bg)
            <img class="pzprem-ticket-bg" src="{{ esc_url($f_bg['src']) }}" srcset="{{ esc_attr($f_bg['srcset']) }}"
              sizes="(max-width: 900px) 100vw, 1280px" alt="" width="1280" height="720" loading="lazy" decoding="async" aria-hidden="true">
          @endif

          <div class="pzprem-ticket-main">
            <a class="pzprem-feature-poster" href="{{ esc_url($f['movie_url']) }}" data-cta-click data-cta-type="kartica" tabindex="-1" aria-hidden="true">
              <img src="{{ esc_url($f_poster['src']) }}"
                @if ($f_poster['srcset']) srcset="{{ esc_attr($f_poster['srcset']) }}" sizes="{{ esc_attr($f_poster['sizes']) }}" @endif
                alt="{{ $f['title'] }} poster" width="342" height="513" loading="lazy" decoding="async">
            </a>
            <div class="pzprem-feature-body">
              <span class="pzprem-ticket-eyebrow">{{ $f['upcoming'] ? 'Uskoro u bioskopima' : 'Sada u bioskopima' }}</span>
              <h3 class="pzprem-feature-title"><a href="{{ esc_url($f['movie_url']) }}" data-cta-click data-cta-type="kartica">{{ $f['title'] }}</a></h3>
              <p class="pzprem-feature-cast">{{ pzfilm_premiere_cast_line($f) }}</p>
              @if ($f_blurb !== '')
                <p class="pzprem-feature-blurb">{{ $f_blurb }}</p>
              @endif
              <div class="pzprem-feature-actions">
                {{-- v4.14 (Pavle): dugme "O filmu" vodi na "Link ka tekstu" (blog post), ako je upisan; poster i naslov vode na stranicu filma. --}}
                <a class="pzprem-btn pzprem-btn--primary" href="{{ esc_url($f['url']) }}" data-cta-click data-cta-type="procitaj">O filmu</a>
                @if ($f_trailer)
                  <a class="pzprem-btn pzprem-btn--ghost" href="{{ esc_url($f_trailer) }}" data-cta-click data-cta-type="trejler">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5.5v13l11-6.5z"/></svg>
                    Pogledaj trejler
                  </a>
                @endif
              </div>
            </div>
          </div>

          <div class="pzprem-stub">
            <span class="pzprem-stub-kicker">{{ $f_ticket['kicker'] }}</span>
            <time class="pzprem-stub-date" datetime="{{ $f_ticket['datetime'] }}">
              <span class="pzprem-stub-day">{{ $f_ticket['day'] }}</span>
              <span class="pzprem-stub-month">{{ $f_ticket['month'] }}</span>
            </time>
            <span class="pzprem-stub-weekday">{{ $f_ticket['weekday'] }}</span>
            <span class="pzprem-stub-count">{{ $f_ticket['count'] }}</span>
            @if ($f_dist)
              <div class="pzprem-stub-dist">
                <span class="pzprem-stub-dist-label">U bioskope donosi</span>
                @if ($f_dist['url'])
                  <a class="pzprem-stub-dist-name" href="{{ esc_url($f_dist['url']) }}" target="_blank" rel="sponsored noopener" data-cta-click data-cta-type="distributer">
                @else
                  <span class="pzprem-stub-dist-name">
                @endif
                  {{-- v4.14 (Pavle): logo i naziv zajedno (ranije logo ILI naziv) --}}
                  @if ($f_dist['logo'])
                    <span class="pzprem-stub-logo">{!! $f_dist['logo'] !!}</span>
                  @endif
                  @if ($f_dist['name'] !== '')
                    <strong>{{ $f_dist['name'] }}</strong>
                  @endif
                @if ($f_dist['url'])
                  </a>
                @else
                  </span>
                @endif
              </div>
            @endif
            <span class="pzprem-stub-code" aria-hidden="true"></span>
          </div>
        </article>
      @endif

      @if (!empty($pz_minis))
        {{-- v4.14.4: "repertoar" - manje ulaznice (poster, naslov, odsečak sa datumom). Cela kartica je link (Link ka tekstu),
             kao u starom redu kartica (arhiva: home-premijere-red-arhiva.blade.php). Bez karusela: svi filmovi su vidljivi. --}}
        @if ($pz_lead)
          <p class="pzprem-rep-label"><span>Takođe na repertoaru</span></p>
        @endif
        <ul class="pzprem-rep pzprem-rep--n{{ count($pz_minis) }}{{ $pz_lead ? '' : ' is-pair' }}" role="list">
          @foreach ($pz_minis as $m)
            @php
              $m_poster = pzfilm_premiere_poster_attrs($m['poster'], $pz_lead ? '(max-width: 600px) 92px, 110px' : '(max-width: 600px) 92px, 160px');
              $m_ticket = pzfilm_premiere_ticket($m);
              $m_bg = pzfilm_premiere_backdrop_attrs($m['id']);
            @endphp
            <li class="pzprem-mini {{ $m['upcoming'] ? 'is-soon' : 'is-now' }}"{!! pzfilm_poster_glow_style($m['id'], '--pzprem-tint') !!}>
              <a class="pzprem-mini-link" href="{{ esc_url($m['url']) }}" data-cta-click data-cta-type="kartica">
                <div class="pzprem-mini-main">
                  @if ($m_bg)
                    <img class="pzprem-mini-bg" src="{{ esc_url(str_replace('/w780/', '/w300/', $m_bg['src'])) }}"
                      srcset="{{ esc_attr(str_replace('/w780/', '/w300/', $m_bg['src'])) }} 300w, {{ esc_attr($m_bg['src']) }} 780w"
                      sizes="(max-width: 600px) 300px, 640px" alt="" width="780" height="439" loading="lazy" decoding="async" aria-hidden="true">
                  @endif
                  <span class="pzprem-mini-poster">
                    <img src="{{ esc_url($m_poster['src']) }}"
                      @if ($m_poster['srcset']) srcset="{{ esc_attr($m_poster['srcset']) }}" sizes="{{ esc_attr($m_poster['sizes']) }}" @endif
                      alt="{{ $m['title'] }} poster" width="342" height="513" loading="lazy" decoding="async">
                  </span>
                  <div class="pzprem-mini-body">
                    <span class="pzprem-mini-eyebrow">{{ $m['upcoming'] ? 'Uskoro u bioskopima' : 'Sada u bioskopima' }}</span>
                    <h3 class="pzprem-mini-title">{{ $m['title'] }}</h3>
                    <span class="pzprem-mini-meta">{{ $m['genre'] }}@if ($m['distributor'] !== '')<span class="pzprem-mini-dist">, {{ $m['distributor'] }}</span>@endif</span>
                    <span class="pzprem-mini-more" aria-hidden="true">{{ $m['label'] }} <span class="pzprem-mini-arrow">→</span></span>
                  </div>
                </div>
                <div class="pzprem-mini-stub">
                  <span class="pzprem-mini-kicker">{{ $m_ticket['kicker'] }}</span>
                  <time class="pzprem-mini-date" datetime="{{ $m_ticket['datetime'] }}">
                    <span class="pzprem-mini-day">{{ $m_ticket['day'] }}</span>
                    <span class="pzprem-mini-month">{{ $m_ticket['month'] }}</span>
                  </time>
                  <span class="pzprem-mini-count">{{ $m_ticket['count'] }}</span>
                </div>
              </a>
            </li>
          @endforeach
        </ul>
      @endif

      @if ($pz_tv)
        @include('pages.home.home-premijere-tv', ['tv' => $pz_tv])
      @endif
    </div>
  </section>
@endif
