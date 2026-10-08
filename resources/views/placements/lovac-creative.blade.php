{{--
  Fallback kreativa (Lovac na oglase) — prikazuje se dok AdSense ne popuni slot.
  Ocekuje: $format (vertical|horizontal|mobile|card|infeed), $ad_slot.
--}}
@php
  $lovac = pzf_lovac_creative($format, $ad_slot ?? '');
@endphp

<a class="lovac-creative ad-slot-fallback"
  href="{{ $lovac['href'] }}"
  target="_blank"
  rel="sponsored noopener"
  data-lovac-variant="{{ $lovac['variant'] }}">
  <img src="{{ $lovac['src'] }}"
    alt="Lovac na oglase — aplikacija koja ti prva javi kad izađe novi oglas"
    loading="lazy"
    decoding="async">
</a>
