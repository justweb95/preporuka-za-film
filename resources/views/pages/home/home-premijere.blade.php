{{--
  v4.13: "Filmske premijere" (između home-hero i home-category-subhero).
  Podaci: pzfilm_premieres() u premijere.php (polja pz_cinema_* na filmu, Europe/Belgrade).
  0 filmova: ništa se ne ispisuje; 1 film: istaknuta kartica; 2–5: red kartica (telefon: skrol u stranu).
  Bez JavaScript-a za prikaz; GA4 cta_click ide kroz postojeći [data-pz-cta] (brza-strip.js).
--}}
@php
  $pz_prem = pzfilm_premieres();
  $pz_prem_partner = pzfilm_premiere_partner();
@endphp

@if (!empty($pz_prem))
  <section class="home-premijere" aria-labelledby="home-premijere-title" data-pz-cta="home_premijere" data-cta-type="kartica">
    <div class="container home-premijere-holder">
      <div class="home-premijere-header">
        <h2 id="home-premijere-title">Filmske premijere</h2>
        <p>Filmovi koji stižu i oni koji su upravo u bioskopima.</p>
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

      @if (count($pz_prem) === 1)
        {{-- Jedan film: istaknuta kartica --}}
        @php
          $f = $pz_prem[0];
          $f_poster = pzfilm_premiere_poster_attrs($f['poster'], '(max-width: 600px) 200px, 260px');
          $f_trailer = pzfilm_premiere_trailer_url($f['id']);
          $f_logo = ($f['distributor'] !== '' && $pz_prem_partner && pzfilm_premiere_same_name($f['distributor'], $pz_prem_partner['name']))
            ? pzfilm_premiere_partner_logo($pz_prem_partner, 50) : '';
        @endphp
        <article class="pzprem-feature">
          <a class="pzprem-feature-poster" href="{{ esc_url($f['url']) }}" data-cta-click data-cta-type="kartica" tabindex="-1" aria-hidden="true">
            <img src="{{ esc_url($f_poster['src']) }}"
              @if ($f_poster['srcset']) srcset="{{ esc_attr($f_poster['srcset']) }}" sizes="{{ esc_attr($f_poster['sizes']) }}" @endif
              alt="{{ $f['title'] }} poster" width="342" height="513" loading="lazy" decoding="async">
          </a>
          <div class="pzprem-feature-body">
            <span class="pzprem-badge {{ $f['upcoming'] ? 'is-soon' : 'is-now' }}">{{ $f['badge_long'] }}</span>
            <h3 class="pzprem-feature-title"><a href="{{ esc_url($f['url']) }}" data-cta-click data-cta-type="kartica">{{ $f['title'] }}</a></h3>
            <p class="pzprem-feature-cast">{{ pzfilm_premiere_cast_line($f) }}</p>
            @php $f_blurb = pzfilm_premiere_blurb($f['id']); @endphp
            @if ($f_blurb !== '')
              <p class="pzprem-feature-blurb">{{ $f_blurb }}</p>
            @endif
            <div class="pzprem-feature-actions">
              <a class="pzprem-btn pzprem-btn--primary" href="{{ esc_url($f['url']) }}" data-cta-click data-cta-type="procitaj">{{ $f['label'] }}</a>
              @if ($f_trailer)
                <a class="pzprem-btn pzprem-btn--ghost" href="{{ esc_url($f_trailer) }}" data-cta-click data-cta-type="trejler">Pogledaj trejler</a>
              @endif
            </div>
            @if ($f['distributor'] !== '')
              <p class="pzprem-distributor">
                @if ($f_logo)<span class="pzprem-distributor-logo">{!! $f_logo !!}</span>@endif
                <span>U bioskope donosi <strong>{{ $f['distributor'] }}</strong></span>
              </p>
            @endif
          </div>
        </article>
      @else
        {{-- 2–5 filmova: red kartica --}}
        <div class="pzprem-row pzfx-group">
          @foreach ($pz_prem as $m)
            @php $m_poster = pzfilm_premiere_poster_attrs($m['poster'], '(max-width: 600px) 150px, (max-width: 900px) 170px, 240px'); @endphp
            {{-- v4.13 (Pavle): bez dugmeta ispod filma - cela kartica je link (hover animacija u pz-v413.css).
            <article class="pzprem-card{{ $m['featured'] ? ' is-first-soon' : '' }}">
              <a class="pzprem-card-link" href="{{ esc_url($m['url']) }}" data-cta-click data-cta-type="kartica">
                <span class="pzprem-card-poster">
                  <img ...>
                  <span class="pzprem-badge ...">{{ $m['badge'] }}</span>
                </span>
                <h3 class="pzprem-card-title">{{ $m['title'] }}</h3>
              </a>
              <p class="pzprem-card-meta">{{ $m['genre'] }}, {{ $m['distributor'] }}</p>
              <a class="pzprem-card-more" href="{{ esc_url($m['url']) }}" data-cta-click data-cta-type="procitaj">{{ $m['label'] }} →</a>
            </article>
            --}}
            {{-- v4.13: prva verzija hover-a (pilula "O filmu" na plakatu, klase pzprem-card-cta*) zamenjena zajedničkim efektom pz-card-fx.css
            <article class="pzprem-card{ { $m['featured'] ? ' is-first-soon' : '' } }">
              <a class="pzprem-card-link" href="{ { esc_url($m['url']) } }" data-cta-click data-cta-type="kartica">
                <span class="pzprem-card-poster">
                  <img src="{ { esc_url($m_poster['src']) } }"
                    @if ($m_poster['srcset']) srcset="{ { esc_attr($m_poster['srcset']) } }" sizes="{ { esc_attr($m_poster['sizes']) } }" @endif
                    alt="{ { $m['title'] } } poster" width="342" height="513" loading="lazy" decoding="async">
                  <span class="pzprem-badge { { $m['upcoming'] ? 'is-soon' : 'is-now' } }">{ { $m['badge'] } }</span>
                  <span class="pzprem-card-cta" aria-hidden="true"><span class="pzprem-card-cta-pill">{ { $m['label'] } } <span class="pzprem-card-cta-arrow">→</span></span></span>
                </span>
                <h3 class="pzprem-card-title">{ { $m['title'] } }</h3>
                <span class="pzprem-card-meta">{ { $m['genre'] } }@if ($m['distributor'] !== ''), { { $m['distributor'] } }@endif</span>
              </a>
            </article>
            --}}
            <article class="pzprem-card pzfx{{ $m['featured'] ? ' is-first-soon pzfx--soon' : '' }}"{!! pzfilm_poster_glow_style($m['id']) !!}>
              <a class="pzprem-card-link pzfx-link" href="{{ esc_url($m['url']) }}" data-cta-click data-cta-type="kartica">
                <span class="pzprem-card-poster pzfx-poster">
                  <img src="{{ esc_url($m_poster['src']) }}"
                    @if ($m_poster['srcset']) srcset="{{ esc_attr($m_poster['srcset']) }}" sizes="{{ esc_attr($m_poster['sizes']) }}" @endif
                    alt="{{ $m['title'] }} poster" width="342" height="513" loading="lazy" decoding="async">
                  <span class="pzprem-badge {{ $m['upcoming'] ? 'is-soon' : 'is-now' }}">{{ $m['badge'] }}</span>
                  <span class="pzfx-cta" aria-hidden="true">{{ $m['label'] }} <span class="pzfx-cta-arrow">→</span></span>
                </span>
                <h3 class="pzprem-card-title pzfx-title">{{ $m['title'] }}</h3>
                <span class="pzprem-card-meta">{{ $m['genre'] }}@if ($m['distributor'] !== ''), {{ $m['distributor'] }}@endif</span>
              </a>
            </article>
          @endforeach
        </div>
      @endif
    </div>
  </section>
@endif
