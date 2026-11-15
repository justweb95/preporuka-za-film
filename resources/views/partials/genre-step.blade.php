{{--
  v4.9 (5): korak sa žanrom (Točak sreće, Ili-Ili) - pojavljuje se posle klika na "AI nasumični izbor" /
  "Iznenadi me", pre izbora filmova. Čipovi kao u traci "Ne znaš šta da gledaš?". JS: partials/genre-step.js.
--}}
@php $pz_gs = function_exists('pzfilm_game_genres') ? pzfilm_game_genres() : []; @endphp
<template id="pz-genre-step-tpl">
  <div class="pz-genre-step" role="dialog" aria-modal="true" aria-labelledby="pz-genre-step-title">
    <div class="pz-genre-step-box">
      <button type="button" class="pz-genre-step-close" aria-label="Zatvori izbor žanra">
        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      </button>
      <p class="pz-genre-step-kicker">Pre izbora filmova</p>
      <p class="pz-genre-step-title" id="pz-genre-step-title">Koji žanr ti je večeras do volje?</p>
      <div class="pz-genre-step-chips" role="group" aria-label="Žanr">
        @foreach($pz_gs as $g)
          <button type="button" class="pz-brza-chip" data-zanr="{{ $g['slug'] }}">{{ $g['name'] }}</button>
        @endforeach
        <button type="button" class="pz-brza-chip pz-genre-step-any" data-zanr="">Svejedno</button>
      </div>
      <p class="pz-genre-step-msg" aria-live="polite"></p>
    </div>
  </div>
</template>
