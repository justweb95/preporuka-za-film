{{--
  v4.10: "pločica igre" (zajednička komponenta) - kvadrat 36×36 sa ikonicom u boji igre na providnoj pozadini iste boje,
  naziv (14 px bold) i jedan red opisa (12 px). Cela pločica je link. Na stranici igre se ne prikazuje pločica te igre.
  Koristi je panel posle igre (JS klonira <template id="pz-game-links-tpl">) i okvir igre "Kako se igra".
  Parametri: $exclude (slug igre na kojoj se nalazi), $max (podrazumevano 3).
  v4.9 verzija (dugmad sa ikonicom, bez opisa) je zamenjena; stari kod: git show release-v4.9:resources/views/partials/game-links.blade.php
--}}
@php
  $pz_all = [
    'filmski-kviz' => ['Filmski kviz', '10 pitanja o filmu po izboru', 'green', '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17h.01"/>'],
    'vise-manje' => ['Više ili manje', 'Koji film ima bolju ocenu', 'orange', '<path d="M8 4v16M8 4l-4 4M8 4l4 4M16 20V4M16 20l-4-4M16 20l4-4"/>'],
    'anketa' => ['Brza preporuka', '6 pitanja i film za večeras', 'green', '<path d="M12 3l1.8 4.7L18.5 9l-4.7 1.8L12 15.5l-1.8-4.7L5.5 9l4.7-1.3z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>'],
    'pogodi-film' => ['Pogodi film', 'Nova zagonetka svakog dana', 'orange', '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18M7 5v4M12 5v4M17 5v4"/>'],
    'ili' => ['Ili-Ili', 'Biraš između dva filma', 'green', '<path d="M7 7h11M7 7l3-3M7 7l3 3M17 17H6M17 17l-3-3M17 17l-3 3"/>'],
    'tocak-srece' => ['Točak sreće', 'Neka točak izabere film', 'orange', '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/><path d="M12 3v7M12 14v7M3 12h7M14 12h7"/>'],
  ];
  $pz_order = array_keys($pz_all);
  $pz_ex = $exclude ?? '';
  $pz_list = array_slice(array_values(array_filter($pz_order, fn($s) => $s !== $pz_ex)), 0, $max ?? 3);
@endphp
@foreach($pz_list as $pz_s)
  <a class="pz-tile" href="{{ $pz_s === 'anketa' ? pzfilm_anketa_url('igra_kraj') : pzfilm_page_url($pz_s) }}" data-game-link="{{ $pz_s }}">
    <span class="pz-tile-icon pz-tile-icon--{{ $pz_all[$pz_s][2] }}" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $pz_all[$pz_s][3] !!}</svg></span>
    <span class="pz-tile-text"><span class="pz-tile-name">{{ $pz_all[$pz_s][0] }}</span><span class="pz-tile-desc">{{ $pz_all[$pz_s][1] }}</span></span>
  </a>
@endforeach
