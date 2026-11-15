{{--
  v4.9 (7): obaveštenje iznad zaglavlja, na svim stranicama, do datuma PZFILM_OBAVESTENJE_DO (posle se ne prikazuje).
  Renderovano na serveru, fiksne visine. Ko je traku zatvorio (localStorage pz_obavestenje_zatvoreno = verzija),
  dobija klasu pz-obav-zatvoreno na <html> iz inline skripta u <head> PRE prikaza - nema pomeranja sadržaja.
  Zatvaranje: partials/obavestenje.js (GA4 obavestenje_zatvoreno).
--}}
@if(function_exists('pzfilm_obavestenje_aktivno') && pzfilm_obavestenje_aktivno())
  <div class="pz-obav" id="pz-obav" role="region" aria-label="Obaveštenje" data-pz-obav="{{ PZFILM_OBAVESTENJE_VERZIJA }}">
    <p class="pz-obav-text">
      <span class="pz-obav-dot" aria-hidden="true"></span>
      {{-- v4.10 (5): na telefonu kraći tekst, da stane u jedan red (visina 40 px na svim širinama) --}}
      <span class="pz-obav-long">Sajt je upravo osvežen. Novi izgled stranica filmova i glumaca, Brza preporuka i nove igre. Ako primetiš grešku, <a href="{{ pzfilm_page_url('kontakt') }}">javi nam</a>.</span>
      <span class="pz-obav-short">Sajt je osvežen. Ako primetiš grešku, <a href="{{ pzfilm_page_url('kontakt') }}">javi nam</a>.</span>
    </p>
    <button type="button" class="pz-obav-close" aria-label="Zatvori obaveštenje">
      <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
    </button>
  </div>
@endif
