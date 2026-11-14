{{--
  v4.3 (2a): traka "Prvo pitanje" - Brza preporuka. Renderovana na serveru, fiksna visina (bez CLS-a).
  Parametri: $izvor (obavezno, iz PZFILM_CTA_PLACEMENTS), $zanr (slug kategorije, opciono),
             $slicno (TMDB ID filma, opciono - samo na filmu, link "nešto slično ovom filmu").
  Naslov NIJE H tag (H1 stranice ostaje jedini; u postu ne remeti redosled H2).
  JS: resources/scripts/partials/brza-strip.js (izbor čipova, Poništi/Nastavi, GA4 cta_view/cta_click).
--}}
@php
  $pz_q1 = pzfilm_anketa_q1();
  $pz_zanr = isset($zanr) && array_key_exists($zanr, pzfilm_anketa_genre_map()) ? $zanr : '';
  $pz_base_args = array_filter(['zanr' => $pz_zanr]);
  $pz_anketa = pzfilm_anketa_url($izvor, $pz_base_args);
  $pz_slicno = !empty($slicno) ? pzfilm_anketa_url('film_vrh', array_filter(['slicno' => (int) $slicno, 'zanr' => $pz_zanr])) : '';
@endphp

<section class="pz-brza" data-pz-cta="{{ $izvor }}" data-cta-type="prvo_pitanje" data-anketa="{{ $pz_anketa }}" data-multi="{{ $pz_q1['multi'] ? '1' : '0' }}" aria-label="Brza preporuka – prvo pitanje">
  <div class="pz-brza-text">
    <p class="pz-brza-kicker">Ne znaš šta da gledaš?</p>
    <p class="pz-brza-q">{{ $pz_q1['text'] }}</p>
    @if($pz_slicno)
      <a class="pz-brza-similar" href="{{ $pz_slicno }}" data-cta-click>ili nađi nešto slično ovom filmu →</a>
    @endif
  </div>
  <div class="pz-brza-side">
    <div class="pz-brza-chips" role="group" aria-label="Izaberi odgovor">
      @foreach($pz_q1['options'] as $pz_key => $pz_opt)
        <button type="button" class="pz-brza-chip" data-p1="{{ $pz_key }}" aria-pressed="false">{{ $pz_opt['label'] }}</button>
      @endforeach
    </div>
    <div class="pz-brza-actions" aria-hidden="true">
      <button type="button" class="pz-brza-reset" tabindex="-1">✕ Poništi</button>
      <a class="pz-brza-next" href="{{ $pz_anketa }}" tabindex="-1">Nastavi →</a>
    </div>
    <noscript><a class="pz-brza-next pz-brza-next--static" href="{{ $pz_anketa }}">Pokreni Brzu preporuku →</a></noscript>
  </div>
</section>
