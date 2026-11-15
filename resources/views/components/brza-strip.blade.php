{{--
  v4.3 (2a) / v4.5: traka "Prvo pitanje" - Brza preporuka. Renderovana na serveru, rezervisana visina (bez CLS-a).
  Parametri: $izvor (obavezno, iz PZFILM_CTA_PLACEMENTS), $zanr (slug kategorije, opciono).
  v4.5: tri zone u jednom redu na desktopu (tekst | čipovi | Poništi i Nastavi), pitanje u obliku sa "ti",
  SVG ikonice; link "nešto slično ovom filmu" se više ne prikazuje (anketa i dalje prihvata ?slicno=).
  Naslov NIJE H tag. Klasa pz-brza izoluje traku od stilova teksta posta (reset u pz-brza.css).
  JS: resources/scripts/partials/brza-strip.js (izbor čipova, Poništi/Nastavi, GA4 cta_view/cta_click).
--}}
@php
  $pz_q1 = pzfilm_anketa_q1();
  $pz_zanr = isset($zanr) && array_key_exists($zanr, pzfilm_anketa_genre_map()) ? $zanr : '';
  $pz_anketa = pzfilm_anketa_url($izvor, array_filter(['zanr' => $pz_zanr]));
  $pz_bg = pzfilm_brza_variant(); // v4.6: pozadina A (filmska traka) ili B (tačkice)
@endphp

<section class="pz-brza pz-brza--{{ $pz_bg }}" data-pz-cta="{{ $izvor }}" data-cta-type="prvo_pitanje" data-anketa="{{ $pz_anketa }}" data-multi="{{ $pz_q1['multi'] ? '1' : '0' }}" aria-label="Brza preporuka, prvo pitanje">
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
