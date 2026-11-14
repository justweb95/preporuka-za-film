{{--
  v4.2 (B1): tekst ispod igre, renderovan na serveru (Google ga čita bez JS-a). Pravila su ona koja
  stvarno važe u kodu (movie-quiz.js, higher-lower.js, games-controller.php, anketa). 150–250 reči.
  Parametar: $game = filmski-kviz | pogodi-film | vise-manje | anketa
--}}
@php
  $pz_cat = static function ($slug, $label) {
    $t = get_category_by_slug($slug);
    return $t ? ['url' => get_category_link($t->term_id), 'label' => $label] : null;
  };
  $pz_games = [
    'pogodi-film'  => ['label' => 'Pogodi film dana', 'desc' => 'nova zagonetka svakog dana, 6 pokušaja'],
    'filmski-kviz' => ['label' => 'Filmski kviz', 'desc' => '10 pitanja o filmu koji izabereš'],
    'vise-manje'   => ['label' => 'Više ili manje', 'desc' => 'koji film ima veću ocenu, više glasova ili veći budžet'],
    'anketa'       => ['label' => 'Brza preporuka', 'desc' => '6 pitanja i predlog filma za večeras'],
  ];
  $pz_top = get_category_by_slug('top-liste');
  $pz_top_link = $pz_top ? ['url' => get_category_link($pz_top->term_id), 'label' => 'Top liste filmova'] : null;

  $pz_about = [
    'filmski-kviz' => [
      'intro' => 'Filmski kviz je igra znanja za sve koji pamte detalje, poput toga ko je režirao film, ko igra glavnu ulogu, koje godine je izašao i koja replika je postala kultna. Biraš film, odgovaraš na pitanja i porediš se sa drugim igračima na listi najboljih.',
      'rules' => [
        'Izaberi jedan film sa liste; za svaki film postoji skup pitanja iz kog kviz nasumično bira 10.',
        'Na svako pitanje imaš 15 sekundi i četiri ponuđena odgovora.',
        'Tačan odgovor donosi jedan poen, a preostale sekunde se dodaju kao bonus – brži odgovor je vredniji.',
        'Ako vreme istekne, kviz se završava. Rezultat sa liste top 10 možeš da upišeš pod svojim imenom.',
      ],
      'related_title' => 'Filmovi iz kviza na našim listama',
      'related' => [$pz_cat('akcioni', 'Najbolji akcioni filmovi'), $pz_cat('triler', 'Najbolji trileri'), $pz_cat('naucna-fantastika', 'Najbolji filmovi naučne fantastike')],
    ],
    'pogodi-film' => [
      'intro' => 'Pogodi film dana je dnevna zagonetka. Svi igrači istog dana pogađaju isti film, a nova zagonetka stiže svake ponoći. Igra traje par minuta, pa je zgodna za jutarnju kafu ili pauzu, a rezultat možeš da podeliš sa prijateljima bez otkrivanja naslova.',
      'rules' => [
        'Vidiš zamućen kadar iz filma i šest ponuđenih naslova – ništa se ne kuca.',
        'Imaš šest pokušaja. Svaki pogrešan pokušaj otkriva novi trag i smanjuje zamućenje slike.',
        'Pogodak iz prvog pokušaja donosi najviše 60 poena; svaki sledeći pokušaj odnosi 10, a svaki minut razmišljanja još jedan poen (najmanje 5 za pogodak).',
        'Igra se jednom dnevno. Posle igre vidiš koliko dana zaredom igraš i koliko je ostalo do nove zagonetke.',
      ],
      'related_title' => 'Filmovi koje vredi prepoznati',
      'related' => [$pz_top_link, $pz_cat('drama', 'Najbolje drame'), $pz_cat('komedija', 'Najbolje komedije')],
    ],
    'vise-manje' => [
      'intro' => 'Više ili manje je brza igra procene za ljubitelje filmskih brojki. Na ekranu su dva filma. Za prvi znaš podatak, a za drugi treba da proceniš da li je veći ili manji. Igra traje dok ne pogrešiš, pa je svaka runda napetija od prethodne. U igri je sto poznatih filmova, od klasika do najnovijih blokbastera, pa se nijedna partija ne ponavlja.',
      'rules' => [
        'Levi film prikazuje broj glasova na IMDb-u, prosečnu IMDb ocenu ili budžet filma u dolarima.',
        'Za desni film biraš „Više“ ili „Manje“ za isti podatak.',
        'Svaki tačan odgovor donosi jedan poen, a desni film postaje novi levi.',
        'Prva greška završava igru. Najboljih deset rezultata ulazi na listu.',
      ],
      'related_title' => 'Najbolje ocenjeni filmovi',
      'related' => [$pz_top_link, $pz_cat('akcioni', 'Najbolji akcioni filmovi'), $pz_cat('naucna-fantastika', 'Najbolji filmovi naučne fantastike')],
    ],
    'anketa' => [
      'intro' => 'Brza preporuka je kratak upitnik za veče kada ne znaš šta da gledaš. Umesto beskrajnog listanja platformi, odgovoriš na šest pitanja o raspoloženju, društvu i ukusu, a mi ti predložimo filmove koji odgovaraju baš tom trenutku.',
      'rules' => [
        'Odgovori na šest pitanja o tome kakav film želiš večeras, za koju priliku, koji žanrovi te zanimaju, koliko star film tražiš, za koju publiku i da li želiš posebnu vrstu filma (po istinitoj priči, po knjizi, sa nastavcima…).',
        'Kod žanrova možeš da označiš više odgovora; ostala pitanja imaju jedan izbor.',
        'Na osnovu odgovora AI pretraga predlaže filmove, uz ocenu, opis i trejler.',
        'Ako ti predlog ne odgovara, ponovi upitnik sa drugačijim odgovorima.',
      ],
      'related_title' => 'Ako više voliš da biraš sam',
      'related' => [$pz_top_link, $pz_cat('komedija', 'Najbolje komedije'), $pz_cat('horor', 'Najbolji horor filmovi')],
    ],
  ];
  $pz_a = $pz_about[$game] ?? null;
@endphp

@if($pz_a)
  <section class="pz-game-about container" aria-label="O igri">
    <div class="pz-game-about-inner">
      <p class="pz-game-about-intro">{{ $pz_a['intro'] }}</p>

      <h2>Kako se igra</h2>
      <ol class="pz-game-about-rules">
        @foreach($pz_a['rules'] as $rule)
          <li>{{ $rule }}</li>
        @endforeach
      </ol>

      <h2>Ostale filmske igre</h2>
      <ul class="pz-game-about-links">
        @foreach($pz_games as $slug => $g)
          @if($slug !== $game)
            <li><a href="{{ ($pz_p = get_page_by_path($slug)) ? get_permalink($pz_p) : home_url('/' . $slug . '/') }}">{{ $g['label'] }}</a> – {{ $g['desc'] }}</li>
          @endif
        @endforeach
      </ul>

      @php $pz_rel = array_values(array_filter($pz_a['related'])); @endphp
      @if($pz_rel)
        <h2>{{ $pz_a['related_title'] }}</h2>
        <ul class="pz-game-about-links">
          @foreach($pz_rel as $r)
            <li><a href="{{ $r['url'] }}">{{ $r['label'] }}</a></li>
          @endforeach
        </ul>
      @endif
    </div>
  </section>
@endif
