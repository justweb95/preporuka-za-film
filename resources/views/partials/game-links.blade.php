{{--
  v4.9 (2): dugmad ka drugim igrama (sa ikonicom, bez podvučenog teksta). Koristi ih panel posle igre
  (JS klonira <template id="pz-game-links-tpl">). Parametri: $exclude (slug igre na kojoj se nalazi), $max (podrazumevano 3).
--}}
@php
  $pz_all = [
    'pogodi-film' => ['Pogodi film dana', '<path d="M4 5h16v14H4zM4 9h16M8 5v4M16 5v4" />'],
    'filmski-kviz' => ['Filmski kviz', '<path d="M9.1 9a3 3 0 1 1 4.2 2.7c-.8.4-1.3 1.1-1.3 2v.3M12 17.5v.01" /><circle cx="12" cy="12" r="9" />'],
    'vise-manje' => ['Više ili manje', '<path d="M8 4v16M4 8l4-4 4 4M16 20V4M12 16l4 4 4-4" />'],
    'anketa' => ['Brza preporuka', '<path d="M13 2 4 14h7l-1 8 9-12h-7z" />'],
    'ili' => ['Ili-Ili', '<path d="M7 7h10M7 7l3-3M7 7l3 3M17 17H7M17 17l-3-3M17 17l-3 3" />'],
    'tocak-srece' => ['Točak sreće', '<circle cx="12" cy="12" r="9" /><path d="M12 3v18M3 12h18M5.6 5.6l12.8 12.8M18.4 5.6 5.6 18.4" />'],
  ];
  $pz_order = ['pogodi-film', 'filmski-kviz', 'vise-manje', 'anketa', 'ili', 'tocak-srece'];
  $pz_ex = $exclude ?? '';
  $pz_list = array_slice(array_values(array_filter($pz_order, fn($s) => $s !== $pz_ex)), 0, $max ?? 3);
@endphp
@foreach($pz_list as $pz_s)
  <a class="pz-game-link" href="{{ $pz_s === 'anketa' ? pzfilm_anketa_url('igra_kraj') : pzfilm_page_url($pz_s) }}" data-game-link="{{ $pz_s }}">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $pz_all[$pz_s][1] !!}</svg>
    <span>{{ $pz_all[$pz_s][0] }}</span>
  </a>
@endforeach
