{{--
  v4.8 (6): završni blok na kraju posta "Zaigraj filmsku igru" (po uzoru na blok sa dna stranice filma).
  Bez "Brze preporuke" (traka sa prvim pitanjem je već u sredini posta) i bez linkova Ili-Ili / Točak sreće.
  Dugmad: zeleno "Pogodi film dana #N" (N = današnja zagonetka, sa servera) i narandžasto "Igraj Više ili manje".
  Red ispod dugmadi ima rezervisanu visinu; JS (brza-strip.js) ga popuni samo ako je posetilac danas već igrao
  ("Niz od X dana. Nova zagonetka za HH:MM:SS"). GA4 cta_view / cta_click sa placement = $izvor (blog_kraj).
  Blok na dnu stranice filma (sm-versus-widget) je poseban i ne menja se.
--}}
@php
  $pz_day = function_exists('pzfilm_pf_day_number') ? pzfilm_pf_day_number() : 0;
@endphp

<section class="pz-blog-end" data-pz-cta="{{ $izvor }}" data-cta-type="blok" aria-labelledby="pz-blog-end-title">
  <h2 class="pz-blog-end-title" id="pz-blog-end-title">Zaigraj filmsku igru</h2>
  <p class="pz-blog-end-text">Pogodi film dana po zamućenom kadru ili proveri koliko znaš o ocenama filmova.</p>
  <div class="pz-blog-end-btns">
    <a class="pz-blog-end-btn" href="{{ pzfilm_page_url('pogodi-film') }}" data-cta-click>Pogodi film dana{{ $pz_day ? ' #' . $pz_day : '' }}</a>
    <a class="pz-blog-end-btn pz-blog-end-btn--alt" href="{{ pzfilm_page_url('vise-manje') }}" data-cta-click>Igraj Više ili manje</a>
  </div>
  <p class="pz-blog-end-status" data-pf-daily data-pf-day="{{ $pz_day }}"></p>
</section>
