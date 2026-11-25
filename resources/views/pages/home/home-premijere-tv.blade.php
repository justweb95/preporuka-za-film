{{--
  NE KORISTI SE od v4.14.1 (zamenjen sekcijom home-tv-kampanja.blade.php); ostaje za slučaj vraćanja.
  v4.14 (kampanja): TV red u sekciji "Filmske premijere", ispod bioskopskih filmova (ili sam, kad bioskopskih nema).
  Podaci: pzfilm_tv_row() u kampanje.php ($tv). Ista kartica kao bioskopski red (plakat 2:3 contain, naslov, žanr),
  bez okvira "prvog koji stiže", ispod žanra kanal. Bez JavaScript-a za prikaz; GA4 cta_view/cta_click kroz
  postojeći [data-pz-cta] (brza-strip.js), placement home_tv, parametar campaign iz data-cta-campaign.
--}}
@php
  $tv_sponsor = $tv['sponsor'];
  $tv_logo = pzfilm_tv_sponsor_logo($tv_sponsor);
@endphp
<div class="pzprem-tv" data-pz-cta="home_tv" data-cta-type="kartica"@if ($tv['campaign'] !== '') data-cta-campaign="{{ $tv['campaign'] }}"@endif>
  <div class="pzprem-tv-head">
    <h3 class="pzprem-tv-title">{{ $tv['title'] }}</h3>
    @if ($tv_sponsor || $tv['sponsored'])
      <div class="pzprem-tv-sponsor">
        @if ($tv_sponsor)
          @if ($tv_sponsor['url'])
            <a class="pzprem-tv-brand" href="{!! esc_url($tv_sponsor['url']) !!}" target="_blank" rel="sponsored noopener" data-cta-click data-cta-type="logo">
          @else
            <span class="pzprem-tv-brand">
          @endif
            @if ($tv_logo)
              {!! $tv_logo !!}
            @else
              {{-- dok logo nije upisan: naziv sponzora kao tekst --}}
              <span class="pzprem-tv-brand-name">{{ $tv_sponsor['name'] }}</span>
            @endif
          @if ($tv_sponsor['url'])
            </a>
          @else
            </span>
          @endif
        @endif
        @if ($tv['sponsored'])
          <span class="pzprem-tv-label">Sponzorisano</span>
        @endif
      </div>
    @endif
  </div>

  <div class="pzprem-row pzprem-row--tv pzfx-group">
    @foreach ($tv['items'] as $m)
      @php $m_poster = pzfilm_premiere_poster_attrs($m['poster'], '(max-width: 600px) 150px, (max-width: 900px) 170px, 240px'); @endphp
      <article class="pzprem-card pzprem-card--tv pzfx"{!! pzfilm_poster_glow_style($m['id']) !!}>
        <a class="pzprem-card-link pzfx-link" href="{!! esc_url($m['url']) !!}" data-cta-click data-cta-type="{{ $m['cta_type'] }}">
          <span class="pzprem-card-poster pzfx-poster">
            <img src="{{ esc_url($m_poster['src']) }}"
              @if ($m_poster['srcset']) srcset="{{ esc_attr($m_poster['srcset']) }}" sizes="{{ esc_attr($m_poster['sizes']) }}" @endif
              alt="{{ $m['title'] }} poster" width="342" height="513" loading="lazy" decoding="async">
            <time class="pzprem-badge pzprem-badge--tv {{ $m['badge_now'] ? 'is-now' : 'is-soon' }}" datetime="{{ $m['next'] }}">{{ $m['badge'] }}</time>
            <span class="pzfx-cta" aria-hidden="true">{{ $m['label'] }} <span class="pzfx-cta-arrow">→</span></span>
          </span>
          <h4 class="pzprem-card-title pzfx-title">{{ $m['title'] }}</h4>
          <span class="pzprem-card-meta">{{ $m['genre'] }}</span>
          @if ($m['channel'] !== '')
            <span class="pzprem-card-channel">{{ $m['channel'] }}</span>
          @endif
        </a>
      </article>
    @endforeach
  </div>
</div>
