{{--
  v4.10 (1, 8): zajednički završni blok "Zaigraj filmsku igru" - kraj posta (izvor blog_kraj) i kraj stranice glumca
  (izvor glumac). Kartica sa fotografijom projektora levo (~42%, preliv u boju kartice), desno naslov (običan tekst,
  ne H tag, da ne remeti H2 u postu), rečenica, zeleno "Pogodi film dana #N" (ikonica filmske trake) i narandžasto
  "Igraj Više ili manje". Red sa nizom (rezervisana visina) popunjava brza-strip.js samo ako je posetilac danas igrao.
  Telefon: fotografija gore (~170 px), dugmad pune širine. GA4: cta_view / cta_click, placement = $izvor, cta_type blok.
--}}
@php
  $pz_day = function_exists('pzfilm_pf_day_number') ? pzfilm_pf_day_number() : 0;
  $pz_izvor = $izvor ?? 'blog_kraj';
@endphp

<section class="pz-blog-end pz-play-end" data-pz-cta="{{ $pz_izvor }}" data-cta-type="blok" aria-labelledby="pz-play-end-title-{{ $pz_izvor }}">
  <div class="pz-play-end-photo">{!! pzfilm_photo('projektor', '(max-width: 760px) calc(100vw - 32px), 360px', 'pz-play-end-img') !!}</div>
  <div class="pz-play-end-body">
    <p class="pz-play-end-title" id="pz-play-end-title-{{ $pz_izvor }}">Zaigraj filmsku igru</p>
    <p class="pz-play-end-text">Pogodi film dana po zamućenom kadru ili proveri koliko znaš o ocenama filmova.</p>
    <div class="pz-play-end-btns">
      <a class="pz-btn pz-btn--green" href="{{ pzfilm_page_url('pogodi-film') }}" data-cta-click>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18M7 5v4M12 5v4M17 5v4"/></svg>
        Pogodi film dana{{ $pz_day ? ' #' . $pz_day : '' }}
      </a>
      <a class="pz-btn pz-btn--orange" href="{{ pzfilm_page_url('vise-manje') }}" data-cta-click>Igraj Više ili manje</a>
    </div>
    <p class="pz-play-end-status" data-pf-daily data-pf-day="{{ $pz_day }}"></p>
  </div>
</section>

{{-- v4.8 verzija bloka (zamenjena u v4.10), za vraćanje skini komentar i obriši gornji blok:
{ {--
  v4.8 (6): završni blok na kraju posta "Zaigraj filmsku igru" (po uzoru na blok sa dna stranice filma).
  Bez "Brze preporuke" (traka sa prvim pitanjem je već u sredini posta) i bez linkova Ili-Ili / Točak sreće.
  Dugmad: zeleno "Pogodi film dana #N" (N = današnja zagonetka, sa servera) i narandžasto "Igraj Više ili manje".
  Red ispod dugmadi ima rezervisanu visinu; JS (brza-strip.js) ga popuni samo ako je posetilac danas već igrao
  ("Niz od X dana. Nova zagonetka za HH:MM:SS"). GA4 cta_view / cta_click sa placement = $izvor (blog_kraj).
  Blok na dnu stranice filma (sm-versus-widget) je poseban i ne menja se.
--} }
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

--}}
