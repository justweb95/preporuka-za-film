{{--
  v4.3 (2b): završni blok "Ne možeš da se odlučiš?" - primarno "Brza preporuka", sekundarno "Više ili manje".
  Parametri: $izvor (film_dno | blog_kraj), $daily (bool - red "Igraj: Pogodi film dana #N", samo na kraju posta).
  Red sa zagonetkom je renderovan na serveru (rezervisana visina); JS (brza-strip.js) samo menja tekst
  ako je posetilac danas već igrao (niz + odbrojavanje).
--}}
@php
  $pz_daily = !empty($daily);
  $pz_day = function_exists('pzfilm_pf_day_number') ? pzfilm_pf_day_number() : 0;
@endphp

<section class="pz-brza-end" data-pz-cta="{{ $izvor }}" data-cta-type="blok" aria-label="Ne možeš da se odlučiš?">
  <p class="pz-brza-end-title">Ne možeš da se odlučiš?</p>
  <div class="pz-brza-end-btns">
    <a class="pz-btn-primary" href="{{ pzfilm_anketa_url($izvor) }}" data-cta-click>Brza preporuka</a>
    <a class="pz-btn-secondary" href="{{ pzfilm_page_url('vise-manje') }}" data-cta-click>Više ili manje</a>
  </div>
  @if($pz_daily)
    <p class="pz-brza-end-daily" data-pf-daily data-pf-day="{{ $pz_day }}">
      <a href="{{ pzfilm_page_url('pogodi-film') }}" data-cta-click><span class="pz-daily-text">🎬 Igraj Pogodi film dana #{{ $pz_day }}</span><svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
    </p>
    <p class="pz-brza-end-more"><a href="{{ pzfilm_page_url('ili') }}">Ili-Ili</a> <a href="{{ pzfilm_page_url('tocak-srece') }}">Točak sreće</a></p>
  @endif
</section>
