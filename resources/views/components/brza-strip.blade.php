{{--
  v4.10 (6): traka "Ne znaš šta da gledaš?" kao filmska traka. Gore i dole trake sa perforacijama (samo CSS,
  pz-brza.css - bez zahteva i bez DOM elementa po perforaciji). Sredina je podeljena kao kadrovi linijama od 3 px:
  pre izbora jedna linija (pitanje | čipovi uz desnu ivicu), posle izbora još jedna (čipovi | Poništi i Nastavi).
  Ponašanje kao u v4.6/v4.7: fiksna visina, rezervisano mesto za dugmad, čipovi klize preko transform-a.
  Telefon: Nastavi gore desno (rezervisano 112×34), bez Poništi - izbor se poništava ponovnim dodirom čipa.
  Parametri: $izvor (obavezno), $zanr (slug kategorije, opciono), $slicno (TMDB ID filma - samo na filmu,
  link "ili nađi nešto slično ovom filmu"). JS: resources/scripts/partials/brza-strip.js.
--}}
@php
  $pz_q1 = pzfilm_anketa_q1();
  $pz_zanr = isset($zanr) && array_key_exists($zanr, pzfilm_anketa_genre_map()) ? $zanr : '';
  $pz_anketa = pzfilm_anketa_url($izvor, array_filter(['zanr' => $pz_zanr]));
  $pz_slicno = !empty($slicno) ? pzfilm_anketa_url($izvor, array_filter(['slicno' => (int) $slicno, 'zanr' => $pz_zanr])) : '';
@endphp

<section class="pz-brza pz-brza--film" data-pz-cta="{{ $izvor }}" data-cta-type="prvo_pitanje" data-anketa="{{ $pz_anketa }}" data-multi="{{ $pz_q1['multi'] ? '1' : '0' }}" aria-label="Brza preporuka, prvo pitanje">
  <div class="pz-brza-frame">
    <span class="pz-brza-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11h16v8a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"/><path d="M4 11l-.6-3.2a1 1 0 0 1 .8-1.2l13.7-2.5a1 1 0 0 1 1.2.8L19.6 8"/><path d="M8.6 6.1l2.2 3.2M13.6 5.2l2.2 3.2"/></svg></span>
    <div class="pz-brza-text">
      <p class="pz-brza-kicker">Ne znaš šta da gledaš?</p>
      <p class="pz-brza-q">{{ $pz_q1['text_ti'] }}</p>
      @if($pz_slicno)<a class="pz-brza-similar" href="{{ $pz_slicno }}" data-cta-click>ili nađi nešto slično ovom filmu</a>@endif
    </div>
    <span class="pz-brza-cut pz-brza-cut--1" aria-hidden="true"></span>
    <div class="pz-brza-chips" role="group" aria-label="Izaberi odgovor">
      @foreach($pz_q1['options'] as $pz_key => $pz_opt)
        <button type="button" class="pz-brza-chip" data-p1="{{ $pz_key }}" aria-pressed="false"><svg class="pz-brza-check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>{{ $pz_opt['label'] }}</button>
      @endforeach
    </div>
    <span class="pz-brza-cut pz-brza-cut--2" aria-hidden="true"></span>
    <div class="pz-brza-actions" aria-hidden="true">
      <button type="button" class="pz-brza-reset" tabindex="-1">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        <span>Poništi</span>
      </button>
      <a class="pz-brza-next" href="{{ $pz_anketa }}" tabindex="-1">
        <span>Nastavi</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
    </div>
  </div>
  <noscript><a class="pz-brza-next pz-brza-next--static" href="{{ $pz_anketa }}">Pokreni Brzu preporuku</a></noscript>
</section>

{{-- v4.7 markup trake (zamenjen u v4.10), za vraćanje skini komentar i obriši gornji blok:
{ {--
  v4.3 (2a) / v4.5: traka "Prvo pitanje" - Brza preporuka. Renderovana na serveru, rezervisana visina (bez CLS-a).
  Parametri: $izvor (obavezno, iz PZFILM_CTA_PLACEMENTS), $zanr (slug kategorije, opciono).
  v4.5: tri zone u jednom redu na desktopu (tekst | čipovi | Poništi i Nastavi), pitanje u obliku sa "ti",
  SVG ikonice; link "nešto slično ovom filmu" se više ne prikazuje (anketa i dalje prihvata ?slicno=).
  Naslov NIJE H tag. Klasa pz-brza izoluje traku od stilova teksta posta (reset u pz-brza.css).
  JS: resources/scripts/partials/brza-strip.js (izbor čipova, Poništi/Nastavi, GA4 cta_view/cta_click).
--} }
@php
  $pz_q1 = pzfilm_anketa_q1();
  $pz_zanr = isset($zanr) && array_key_exists($zanr, pzfilm_anketa_genre_map()) ? $zanr : '';
  $pz_anketa = pzfilm_anketa_url($izvor, array_filter(['zanr' => $pz_zanr]));
@endphp

<section class="pz-brza pz-brza--a" data-pz-cta="{{ $izvor }}" data-cta-type="prvo_pitanje" data-anketa="{{ $pz_anketa }}" data-multi="{{ $pz_q1['multi'] ? '1' : '0' }}" aria-label="Brza preporuka, prvo pitanje">
  <div class="pz-brza-text">
    <p class="pz-brza-kicker">Ne znaš šta da gledaš?</p>
    <p class="pz-brza-q">{{ $pz_q1['text_ti'] }}</p>
  </div>
  <div class="pz-brza-chips" role="group" aria-label="Izaberi odgovor">
    @foreach($pz_q1['options'] as $pz_key => $pz_opt)
      <button type="button" class="pz-brza-chip" data-p1="{{ $pz_key }}" aria-pressed="false">{{ $pz_opt['label'] }}</button>
    @endforeach
  </div>
  <div class="pz-brza-actions" aria-hidden="true">
    <button type="button" class="pz-brza-reset" tabindex="-1">
      <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      <span>Poništi</span>
    </button>
    <a class="pz-brza-next" href="{{ $pz_anketa }}" tabindex="-1">
      <span>Nastavi</span>
      <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </a>
  </div>
  <noscript><a class="pz-brza-next pz-brza-next--static" href="{{ $pz_anketa }}">Pokreni Brzu preporuku</a></noscript>
</section>

--}}
