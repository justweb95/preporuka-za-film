{{--
  v4.14 (kampanja): sponzor žanra – baner 226×338 umesto AdSense kartice među filmovima (category-list.blade.php).
  Očekuje: $gs (pzfilm_genre_sponsor()), $slot (0, 1, 2… – redni broj mesta na strani), $eager (bool, prvi ekran).
  Nema <ins class="adsbygoogle"> ni klase .ad-slot, pa AdSense i ad-fallback.js ovo mesto ne diraju.
  GA4: cta_view (jednom po strani, kad baner uđe u ekran) i cta_click kroz [data-pz-cta] (brza-strip.js);
  v4.14.1: dugme ispod banera šalje cta_type "dugme" (baner "baner").
  v4.14.3: creative = "v1", "v2"… (oznaka banera), data-cta-slot = redni broj mesta na strani (cta_view jednom po mestu).
  v4.14.1: okvir .pz-sponsor-frame sa sjajem koji pulsira (CSS, samo opacity) i hover (podizanje, odsjaj).
--}}
@php
  // $gs_img = pzfilm_genre_sponsor_img($gs, $slot, $eager ?? false);
  $gs_img = pzfilm_genre_sponsor_img($gs, $slot, $eager ?? false, $index ?? null); // v4.14.3: raspored iz pzfilm_genre_sponsor_plan()
  $gs_btn = $gs['button'] ?? null;
@endphp
<article class="movie-banner-block pz-sponsor-card" data-pz-cta="zanr_sponzor" data-cta-type="baner"@if ($gs['campaign'] !== '') data-cta-campaign="{{ $gs['campaign'] }}"@endif data-cta-creative="{{ $gs_img['creative'] }}" data-cta-slot="{{ $slot + 1 }}">
  <div class="pz-sponsor-frame">
    <span class="pz-sponsor-glow" aria-hidden="true"></span>
    <div class="ad-slot-box pz-sponsor-box">
      @if ($gs['href'] !== '')
        <a class="pz-sponsor-link" href="{!! esc_url($gs['href']) !!}"@if ($gs['external']) target="_blank" rel="sponsored noopener"@endif data-cta-click>{!! $gs_img['html'] !!}</a>
      @else
        {!! $gs_img['html'] !!}
      @endif
    </div>
  </div>
  <p class="pz-ad-label">Reklama</p>
  @if ($gs_btn)
    <a class="pz-sponsor-btn" href="{!! esc_url($gs_btn['href']) !!}"@if ($gs_btn['external']) target="_blank" rel="sponsored noopener"@endif data-cta-click data-cta-type="dugme">
      {{ $gs_btn['label'] }} <span class="pz-sponsor-btn-arrow" aria-hidden="true">→</span>
    </a>
  @endif
</article>
