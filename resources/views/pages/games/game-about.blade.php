{{--
  v4.2 (B1) / v4.9 (1): okvir ispod igre - uvod, "Kako se igra" (pravila koja stvarno važe u kodu), ostale igre
  i povezane liste. Renderovan na serveru (Google ga čita bez JS-a).
  v4.9: vidi se samo na početnom ekranu igre. Kad igra počne, JS igre dodaje klasu pz-game-started na <body>
  i okvir se sakriva (CSS u pz-games.css); vraća se tek na novom početnom ekranu. Anketa više nema okvir.
  Parametar: $game = filmski-kviz | pogodi-film | vise-manje | ili | tocak-srece
--}}
@php
  $pz_cat = static function ($slug, $label) {
    $t = get_category_by_slug($slug);
    return $t ? ['url' => get_category_link($t->term_id), 'label' => $label] : null;
  };
  $pz_games = [
    'pogodi-film'  => ['label' => 'Pogodi film dana', 'desc' => 'nova zagonetka svakog dana, 15 sekundi po pokušaju'],
    'filmski-kviz' => ['label' => 'Filmski kviz', 'desc' => '10 pitanja o filmu koji izabereš'],
    'vise-manje'   => ['label' => 'Više ili manje', 'desc' => 'koji film ima veću ocenu, više glasova ili veći budžet'],
    'ili'          => ['label' => 'Ili-Ili', 'desc' => 'biraš između dva filma dok ne ostane jedan'],
    'tocak-srece'  => ['label' => 'Točak sreće', 'desc' => 'neka točak izabere film za večeras'],
    'anketa'       => ['label' => 'Brza preporuka', 'desc' => '6 pitanja i predlog filma za večeras'],
  ];
  $pz_top = get_category_by_slug('top-liste');
  $pz_top_link = $pz_top ? ['url' => get_category_link($pz_top->term_id), 'label' => 'Top liste filmova'] : null;

  $pz_about = [
    'filmski-kviz' => [
      'intro' => 'Filmski kviz je igra znanja za sve koji pamte detalje, poput toga ko je režirao film, ko igra glavnu ulogu, koje godine je izašao i koja replika je postala kultna. Biraš film, odgovaraš na pitanja i porediš se sa drugim igračima na listi najboljih.',
      'rules' => [
        'Izaberi film sa liste ili žanr; za svaki film postoji skup pitanja iz kog kviz nasumično bira 10.',
        'Na svako pitanje imaš 15 sekundi i četiri ponuđena odgovora.',
        'Tačan odgovor donosi jedan poen, a preostale sekunde se dodaju kao bonus, pa je brži odgovor vredniji.',
        'Ako vreme istekne, kviz se završava. Rezultat sa liste top 10 možeš da upišeš pod svojim imenom.',
      ],
      'related_title' => 'Filmovi iz kviza na našim listama',
      'related' => [$pz_cat('akcioni', 'Najbolji akcioni filmovi'), $pz_cat('triler', 'Najbolji trileri'), $pz_cat('naucna-fantastika', 'Najbolji filmovi naučne fantastike')],
    ],
    'pogodi-film' => [
      'intro' => 'Pogodi film dana je dnevna zagonetka. Svi igrači istog dana pogađaju isti film, a nova zagonetka stiže svake ponoći. Igra traje par minuta, a rezultat možeš da podeliš sa prijateljima bez otkrivanja naslova.',
      'rules' => [
        'Vidiš zamućen kadar iz filma i šest ponuđenih naslova, ništa se ne kuca. Svaki pokušaj traje 15 sekundi.',
        'Imaš šest pokušaja. Promašaj ili isteklo vreme otkriva novi trag i smanjuje zamućenje slike.',
        'Pogodak iz prvog pokušaja donosi 60 poena, iz drugog 50 i tako do 10, plus sekunde koje su ti ostale u tom pokušaju (najviše 75).',
        'Na dnevnu i nedeljnu listu ulazi samo prva igra dana. Pri istom broju poena bolji je onaj sa kraćim vremenom.',
        'U nizu po žanru imaš 3 života i 3 pokušaja po zagonetki (30, 20 ili 10 poena plus sekunde). Promašena zagonetka odnosi život, a najbolji niz u nedelji ide na listu žanra.',
      ],
      'related_title' => 'Filmovi koje vredi prepoznati',
      'related' => [$pz_top_link, $pz_cat('drama', 'Najbolje drame'), $pz_cat('komedija', 'Najbolje komedije')],
    ],
    'vise-manje' => [
      'intro' => 'Više ili manje je brza igra procene za ljubitelje filmskih brojki. Na ekranu su dva filma. Za prvi znaš podatak, a za drugi treba da proceniš da li je veći ili manji. Igra traje dok ne pogrešiš, pa je svaka runda napetija od prethodne.',
      'rules' => [
        'Levi film prikazuje broj glasova na IMDb-u, prosečnu IMDb ocenu ili budžet filma u dolarima.',
        'Za desni film biraš „Više“ ili „Manje“ za isti podatak.',
        'Svaki tačan odgovor donosi jedan poen, a desni film postaje novi levi.',
        'Prva greška završava igru. Najboljih deset rezultata ulazi na listu.',
      ],
      'related_title' => 'Najbolje ocenjeni filmovi',
      'related' => [$pz_top_link, $pz_cat('akcioni', 'Najbolji akcioni filmovi'), $pz_cat('naucna-fantastika', 'Najbolji filmovi naučne fantastike')],
    ],
    'ili' => [
      'intro' => 'Ili-Ili je igra eliminacije za veče kada se ne možeš odlučiti. Od pet filmova u svakom krugu biraš jedan od dva, a pobednik ide dalje dok ne ostane film za večeras.',
      'rules' => [
        'Izaberi „Iznenadi me“ (pa žanr ili „Svejedno“) ili sam dodaj pet filmova.',
        'Na ekranu su dva filma, klikneš na onaj koji ti se više sviđa.',
        'Izabrani film ostaje, a umesto drugog dolazi sledeći sa liste.',
        'Posle četiri izbora ostaje pobednik, uz opis, ocenu i trejler.',
      ],
      'related_title' => 'Ako više voliš da biraš sam',
      'related' => [$pz_top_link, $pz_cat('komedija', 'Najbolje komedije'), $pz_cat('horor', 'Najbolji horor filmovi')],
    ],
    'tocak-srece' => [
      'intro' => 'Točak sreće je za trenutak kada si izbor već suzio, ali ne možeš da presečeš. Na točak staviš do šest filmova, zavrtiš ga i za par sekundi znaš šta gledaš večeras.',
      'rules' => [
        'Dodaj filmove sam ili klikni „AI nasumični izbor“, pa izaberi žanr ili „Svejedno“.',
        'Točak prima najviše šest filmova, svaki zauzima jedno polje.',
        'Klikni da zavrtiš točak. Film na kom se točak zaustavi je izbor za večeras.',
        'Uz izabrani film dobijaš opis, ocenu i trejler.',
      ],
      'related_title' => 'Ako više voliš da biraš sam',
      'related' => [$pz_top_link, $pz_cat('drama', 'Najbolje drame'), $pz_cat('akcioni', 'Najbolji akcioni filmovi')],
    ],
  ];
  $pz_a = $pz_about[$game] ?? null;
@endphp

@if($pz_a)
  {{-- v4.10 (3): kartica sa fotografijom sale levo (~36%), desno "Kako se igra", koraci u krugovima, "Ostale filmske
       igre" kao tri pločice i povezane liste kao zaobljena dugmad sa ivicom. Vidljiva samo na početnom ekranu (v4.9). --}}
  <section class="pz-game-about container" aria-label="O igri" data-game-about>
    <div class="pz-game-about-card">
      <div class="pz-game-about-photo">{!! pzfilm_photo('sala', '(max-width: 760px) calc(100vw - 32px), 400px', 'pz-game-about-img') !!}</div>
      <div class="pz-game-about-inner">
        <h2>Kako se igra</h2>
        <p class="pz-game-about-intro">{{ $pz_a['intro'] }}</p>
        <ol class="pz-game-about-rules">
          @foreach($pz_a['rules'] as $i => $rule)
            <li><span class="pz-step-num" aria-hidden="true">{{ $i + 1 }}</span><span>{{ $rule }}</span></li>
          @endforeach
        </ol>

        <p class="pz-game-about-sub">Ostale filmske igre</p>
        <div class="pz-tiles">@include('partials.game-links', ['exclude' => $game])</div>

        @php $pz_rel = array_values(array_filter($pz_a['related'])); @endphp
        @if($pz_rel)
          <div class="pz-game-about-related">
            <span class="pz-game-about-related-label">{{ $pz_a['related_title'] }}</span>
            @foreach($pz_rel as $r)
              <a class="pz-chip-link" href="{{ $r['url'] }}">{{ $r['label'] }}</a>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  </section>
@endif

{{-- v4.9 izgled okvira (zamenjen u v4.10), za vraćanje skini komentar i obriši gornji blok:
@if($pz_a)
  <section class="pz-game-about container" aria-label="O igri" data-game-about>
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
            <li><a href="{{ $slug === 'anketa' ? pzfilm_anketa_url() : pzfilm_page_url($slug) }}">{{ $g['label'] }}</a> – {{ $g['desc'] }}</li>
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

--}}
