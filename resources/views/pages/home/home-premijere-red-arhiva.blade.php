{{--
  v4.14.4: ARHIVA (ne učitava se). Red kartica za 2–5 filmova iz v4.13, zamenjen "repertoarom" u home-premijere.blade.php.
  Za vraćanje: ovaj blok umesto grane 2+ filmova (CSS .pzprem-row/.pzprem-card u pz-v413.css je i dalje učitan).
--}}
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
