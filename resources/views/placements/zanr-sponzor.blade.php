{{--
  v4.14 (kampanja): sponzor žanra – baner 226×338 umesto AdSense kartice među filmovima (category-list.blade.php).
  Očekuje: $gs (pzfilm_genre_sponsor()), $slot (0, 1, 2… – redni broj mesta na strani), $eager (bool, prvi ekran).
  Nema <ins class="adsbygoogle"> ni klase .ad-slot, pa AdSense i ad-fallback.js ovo mesto ne diraju.
  GA4: cta_view (jednom po strani, kad baner uđe u ekran) i cta_click kroz [data-pz-cta] (brza-strip.js).
--}}
@php
  $gs_img = pzfilm_genre_sponsor_img($gs, $slot, $eager ?? false);
@endphp
<article class="movie-banner-block pz-sponsor-card" data-pz-cta="zanr_sponzor" data-cta-type="baner"@if ($gs['campaign'] !== '') data-cta-campaign="{{ $gs['campaign'] }}"@endif data-cta-creative="{{ $gs_img['n'] }}">
  <div class="ad-slot-box pz-sponsor-box">
    @if ($gs['href'] !== '')
      <a class="pz-sponsor-link" href="{!! esc_url($gs['href']) !!}"@if ($gs['external']) target="_blank" rel="sponsored noopener"@endif data-cta-click>{!! $gs_img['html'] !!}</a>
    @else
      {!! $gs_img['html'] !!}
    @endif
  </div>
  <p class="pz-ad-label">Reklama</p>
</article>
