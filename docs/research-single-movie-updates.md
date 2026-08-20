# Research: Update ideje za Single Movie stranicu (i šire)

> Datum: 2026-08-12. Vezano za: [[PROJECT-OVERVIEW.md]]. Trenutna single-movie implementacija je u
> `resources/views/pages/single-movie/sm-hero-section.blade.php` (hero + poster + rating + genre/trajanje/godina
> + opis + carousel režija/pisci + carousel glumaca + CTA dugmići + donacija). Related-content pattern koji
> već postoji i može da se recikira je `resources/views/pages/single-blog/single-blog-related-posts.blade.php`
> (swiffy-slider carousel, `get_posts` po kategoriji, `post__not_in` trenutnog posta).

## TL;DR — moja preporuka prioriteta

1. **"Za koga je / za koga nije"** kao kratke, sken-friendly liste (ne pasusi) + generisano preko AI-ja
   (već imamo Perplexity integraciju) — brzo za implementirati, direktno odgovara na tvoj zahtev.
2. **Slični filmovi** preko **TMDB `/movie/{id}/similar` i `/recommendations` endpoint-a** (ne samo iste
   kategorije) — reciklira postojeći carousel/slider pattern iz bloga, ali je pametniji izvor podataka.
3. **Anonimni "brzi glas" bez logina** (tvoja ideja) — najbolje realizovano kao **kombinacija emoji-reakcije
   ("Kakav je utisak?") + 2-3 binarna "sadrži li..." pitanja** — objašnjeno detaljno ispod, sa konkretnim
   tehničkim predlogom (nova mala tabela, IP/localStorage throttling, bez naloga).
4. **Najveća "niko to nema" ideja koju sam našao istraživanjem:** dnevna igra "Pogodi film" u Framed/Wordle
   stilu (vidi sekciju C) — realno najjači kandidat za povratne posete na CELOM sajtu, ne samo single-movie.

Ispod je sve detaljno, sa izvorima i konkretnim predlogom implementacije za svaku ideju.

---

## A) Tri tražene funkcije

### 1. "Za koga je ovaj film?"

**Šta sam istraživanjem zaključio:** Ne postoji jedan dominantan "industrijski standard" pod tim tačnim
imenom — velike platforme (IMDb, RT, JustWatch) i dalje pretežno oslanjaju se na žanr + sinopsis + cast
([Smashing Magazine](https://www.smashingmagazine.com/2009/02/movie-website-designs-examples-and-current-practices/),
[FilmGrail](https://filmgrail.com/blog/user-friendly-cinema-website-design/)). Ono što JESTE trend i raste
su **"vibe"/mood-orijentisani opisi** — sajtovi kao **Cinemetrica** (8 "taste dial" osa: Austere↔Opulent,
Light↔Heavy, Slow↔Propulsive, Earnest↔Ironic...), **Moodflix** (6 emocionalnih slajdera koji uživo re-sortiraju
katalog) i **Taranify** (mood quiz → AI preporuka) pokazuju da ljudi bolje reaguju na "vibe" jezik nego na
suvoparan sinopsis (izvori: [Cinemetrica](https://cinemetrica.net/), [Moodflix](https://moodflix.org/),
[Taranify](https://www.taranify.com/)).

**Konkretan predlog:**
- Kratak blok od **3-5 bullet-a**, ne pasus — svaki bullet počinje sa "Ako..." ili "Voliš li...":
  - "Ako voliš spore, atmosferične trilere sa puno napetosti bez akcije."
  - "Ako ti je bitna gluma više od specijalnih efekata."
  - "Ako ti ne smeta otvoren kraj koji ostavlja prostor za tumačenje."
- Generisati automatski preko postojećeg Perplexity AJAX proxy-ja (`pzfilm_call_perplexity` u
  `functions.php`, dodato ovaj mesec) na osnovu naslova + žanra + opisa filma, sa fiksnim promptom koji
  traži TAČNO ovaj format (kratko, bez spojlera). Keširati rezultat u post meta (npr. `for_who_yes`) da se
  ne poziva API svaki put — isti pattern kao `tmdb_people_cache`.
- Vizuelno: chip/tag stil (kao dugmići, ne tekst pasus) je čitljiviji i brže se skenira — uklapa se u
  postojeći dizajn-jezik sajta (već imaš chip-ove za žanr/trajanje/godinu u hero sekciji).

### 2. "Za koga NIJE ovaj film?"

Ovo se prirodno nadovezuje na **content warning** koncept koji je u ekspanziji na svim streaming platformama
— Netflix prikazuje red malih ikonica za potencijalne "trigere", a treće strane kao **ClearPlay** filtriraju
sadržaj po tipu (nasilje, jezik, itd.) — potražnja za granularnim, ne-binarnim upozorenjima "eksplodirala je"
kako se broj striming servisa i sadržaja uvećava (izvor:
[YourActivation](https://www.youractivation.com/parental-controls-for-movie-streaming-services-what-you-need-to-know/),
[TasteRay](https://www.tasteray.com/articles/movie-content-warnings)).

Najbolji konkretan presedan koji sam našao: **DoesTheDogDie.com** — sajt posvećen isključivo
crowdsourced "emocionalnim spojlerima" (da li pas umire, da li ima scene nasilja nad životinjama, da li je
kraj tužan...) — korisnici glasaju Da/Ne po pitanju, bez naloga, i to je jedini sadržaj sajta, a opstaje
godinama jer rešava realan problem (izvor: [doesthedogdie.com](https://www.doesthedogdie.com/),
[DatingAdvice](https://www.datingadvice.com/for-women/does-the-dog-die-offers-emotional-spoilers-for-movies)).

**Konkretan predlog:**
- Isti bullet format kao "za koga je", ali fokusiran na **realna odvraćanja bez spojlera**:
  - "Ako ti treba brz tempo i akcija — ovo je sporiji film."
  - "Ako ne podnosiš otvorene krajeve."
  - "Ako ti je bitan happy end — ovaj film ide u drugom pravcu." *(bez otkrivanja šta se tačno desi)*
- Generisati AI-jem uz "za koga je" u istom pozivu (jedan prompt, dva niza u JSON odgovoru — jeftinije od
  dva odvojena API poziva, koristi već postojeći `response_format: json_schema` pattern iz
  `pzfilm_call_perplexity`).
- **Nadogradnja (faza 2, veći poduhvat):** par crowdsourced binarnih pitanja ispod ("Sadrži scene nasilja
  nad životinjama?", "Ima tužan kraj?") gde korisnici glasaju Da/Ne bez naloga — vidi sekciju B2 ispod, jer
  se ovo tehnički poklapa sa tvojom "glasanje po ID-u" idejom.

### 3. Slični filmovi

Reciklirati postojeći `single-blog-related-posts.blade.php` carousel pattern (swiffy-slider, isti CSS/JS
skeleton) — **ali promeniti izvor podataka**:

- **Trenutni pattern za blog** koristi `get_posts` po deljenoj WP kategoriji — za filmove bi to značilo
  "isti žanr", što je plitko (npr. svi akcioni filmovi bi se preporučivali međusobno bez obzira na kvalitet
  sličnosti).
- **Bolji izvor:** TMDB već ima `/movie/{movie_id}/similar` i `/movie/{movie_id}/recommendations`
  endpoint-e (obračunavaju sličnost po žanru+cast+ključnim rečima+korisničkom ponašanju na TMDB-u — mnogo
  pametnije od "ista kategorija"). Pošto već postoji `movie_id` (TMDB ID) u post meta i cela TMDB fetch
  infrastruktura u `movie_controler.php` (helperi tipa `pzfilm_fetch_tmdb_movie_credits_en`), dodavanje
  `pzfilm_fetch_tmdb_similar_movies($tmdb_movie_id)` je prirodan nastavak istog pattern-a.
- Prikazuj samo filmove koji **već postoje kao `movie` CPT na sajtu** (preko
  `pzfilm_find_movie_post_id_by_tmdb_id`, funkcija već postoji u `movie_controler.php:724`) — ako TMDB
  predloži film koji još nije na sajtu, ili ga preskoči ili (ambicioznije) ga lenjo kreiraj na isti način
  kao `pz_person` cache (`pzfilm_maybe_populate_person_cache` pattern) — ali to ostavi za kasnije, prvo
  pokrij samo filmove koji već postoje kod tebe da ne udaraš previše na TMDB rate limit.
- Fallback ako TMDB similar ne vrati ništa (retko, ali moguće): vrati se na trenutni "ista kategorija"
  pristup kao safety net.
- Keširaj rezultat u post meta (`tmdb_similar_cache`, sa TTL/verzijom kao ostali TMDB cache-evi) da se ne
  poziva API pri svakom pregledu stranice.

---

## B) Inovativne ideje (diferencijacija — "niko to nema")

Rangirano po odnosu **uticaj / trud za implementaciju**, sa konkretnim tehničkim putem oslonjenim na ono
što već postoji u kodu.

### B1. Vibe/mood profil filma (vizuelni "taste dial")

Umesto (ili pored) tekstualnog "za koga je/nije", dodaj **vizuelni prikaz 4-6 osobina filma** kao horizontalne
trake ili mali radar/spider dijagram: **Tempo** (sporo↔brzo), **Emotivna težina** (lagano↔teško),
**Napetost/triler faktor**, **Humor**, **Kompleksnost radnje**, **Nasilje/eksplicitnost**. Direktno
inspirisano Cinemetrica "taste dials" i Moodflix slajderima (izvori gore) — ali koliko sam istražio, **nijedan
regionalni (balkanski/srpski) sajt za preporuke filmova ovo nema** — to bi bio realan diferencijator, ne
samo "još jedna feature".

- Implementacija: AI (Perplexity) generiše 1-5 skor po osi u istom pozivu kao "za koga je/nije" (jedan JSON
  schema poziv, 3 stvari odjednom — jeftino i brzo). Keširaš u post meta.
- Vizuelno: 4-6 tankih traka sa popunjenošću (kao equalizer/EQ bars) — uklapa se u postojeći "brand" izgled
  (zelena/narandžasta paleta koju već koristiš). Ovo je i **super "shareable"** — ljudi vole da screenshot-uju
  ovakve vizuale (isti razlog zašto Framed/Wordle rezultati kruže po Twitteru/Redditu).
- Ovo praktično POSTAJE vizuelni sažetak tačaka 1 i 2 — manje teksta za čitanje, brže razumevanje, i
  vizuelno se ističe od svih konkurentskih sajtova koji imaju samo tekst.

### B2. Anonimni "brzi glas" bez logina (tvoja ideja, konkretizovana)

Tvoja ideja — slider/dugme koje NIJE obavezujuće, ne kupi podatke o osobi, samo glasanje po ID-u filma —
najbolje mapira na **dva već dokazana UX pattern-a** koje sam našao istraživanjem:

1. **Emoji reakcija bar** ("Kakav je utisak?" 🔥 😍 😐 😴 🤢) — jedan klik, odmah se vidi agregatni rezultat
   zajednice (npr. "62% kaže 🔥"). Istraživanja pokazuju da emoji reakcije mogu podići engagement za ~25%
   (izvor: [ShareThis](https://sharethis.com/platform/reaction-buttons/),
   [Qode Interactive](https://qodeinteractive.com/magazine/how-to-add-wordpress-reaction-buttons/)). Ovo je
   suštinski "lakša", brža verzija zvezdica koje već imaš na komentarima — razlika je što ne traži login niti
   pisanje komentara, pa je bar za red veličine niži prag za učešće.
2. **Binarno glasanje po pitanju** (DoesTheDogDie stil) — "Sadrži li ovaj film [X]? Da/Ne" — direktno se
   nadovezuje na "za koga nije" sekciju (B... odnosno tačka A2 gore) i daje **community-verified** podatak
   umesto samo AI-generisanog teksta, što dugoročno gradi poverenje i vraća ljude da provere/glasaju.

- **Tehnička implementacija (bez naloga, anonimno):**
  - Nova mala tabela po uzoru na `wp_pzfilm_game_scores` (isti `dbDelta` pattern iz `games-controller.php`),
    npr. `wp_pzfilm_movie_reactions`: `movie_id`, `reaction_type` (npr. `vibe_fire`/`vibe_meh`/`vibe_sleepy`
    ili `warning_sad_ending`), `voter_hash`, `created_at`.
  - `voter_hash` = hash IP-a + User-Agent (ili bolje: nasumičan UUID upisan u `localStorage`/cookie na prvi
    dolazak na sajt) — sprečava duplo glasanje bez ikakvog naloga/login-a, isti pristup koji koriste poll
    widget-i bez backend naloga (izvor: [JSONHost/Medium primer](https://medium.com/@jsonhost.com/build-a-live-poll-widget-for-any-website-without-backend-2489fc02c5dd)).
  - AJAX handler prati identičnu konvenciju kao ostatak sajta (`wp_ajax_pzfilm_movie_react` +
    `wp_ajax_nopriv_...`, nonce `pzfilm_global_nonce`).
  - UI: rezultat (%) se odmah prikaže posle glasa (optimistic UI), bez reload-a — isti fetch+URLSearchParams
    pattern kao `single-movie-card.js`.

### B3. "Poklapanje sa tvojim ukusom" (samo za ulogovane)

Već imaš **naprednu preporuku/upitnik** u `moj-profil` (`advance-questions/*`, `advance_search_counter` meta,
AI poziv) koji gradi profil ukusa korisnika. Trenutno se taj profil koristi SAMO unutar toka preporuke.
**Predlog:** na svakoj single-movie stranici, za ulogovanog korisnika koji je makar jednom prošao anketu/
napredno pretraživanje, prikaži mali badge: *"Ovaj film se 82% poklapa sa tvojim ukusom"* — jednostavan
match-score (npr. overlap žanrova + raspon godine + slični filmovi koje je već lajkovao/gledao iz
`favorite_movies`/`already_watched` meta). Ovo je jeftino za implementirati (svi podaci već postoje u user
meta) i vezuje postojeću ličnu personalizaciju za svaki film na sajtu, ne samo za rezultat ankete —
niko od domaćih sajtova ovo nema jer niko od njih nema ni tvoju anketu/profil infrastrukturu.

---

## C) Ideje za DRUGE stranice (igre / interaktivni sadržaj) — najjača otkrića

Pitao si me da istražim šire, van single-movie, šta ljude najviše zadržava na sajtu i vraća ih nazad.
Ovo je najjači nalaz istraživanja:

### C1. Dnevna igra "Pogodi film" — Framed/Wordle format ⭐ najjača preporuka

**Framed** (framed.wtf) je dnevna igra: jedan filmski kadar (zamućen/isečen), 6 pokušaja, svaki pogrešan
pokušaj otkriva novi kadar. Novi film svaki dan, deljivi rezultat (zeleni kvadratići kao Wordle).
**Preko 1 milion igrača dnevno** (izvor:
[Tom's Guide](https://www.tomsguide.com/news/framed-is-the-must-play-wordle-alternative-for-movie-buffs),
[IndieWire](https://www.indiewire.com/features/general/framed-wordle-movie-guessing-game-screenshot-1234710890/)).
Ovaj format je toliko uspešan da postoje i klonovi (Flickle i drugi).

**Zašto je ovo relevantno za tebe konkretno:**
- Već imaš **skoro sve infrastrukture potrebne**: TMDB slike (poster/backdrop), `wp_pzfilm_game_scores`
  tabelu sa leaderboard-om, `games-controller.php` AJAX pattern, i već imaš 4 slična igra-koncepta
  (`movie-quiz`, `higher-lower`, `hot-or-not`, `wheel-of-fortune`) — dakle tim već zna da gradi ovakve stvari.
- Dnevni format (za razliku od tvog trenutnog kviza koji je "igraj kad hoćeš") je psihološki mnogo jači za
  **povratne posete**: istraživanja pokazuju da dnevni "streak" mehanizmi (Duolingo, Wordle) podižu
  angažman za 40-71%, a korisnici sa 7+ dana niza su 2.3x skloniji da se vrate svaki dan (izvor:
  [Orizon](https://www.orizon.co/blog/duolingos-gamification-secrets),
  [Trophy.so](https://trophy.so/blog/streaks-gamification-case-study),
  [AppStorys](https://appstorys.com/blog-Streaks-Milestones-Habit-Gamification)).
- **Konkretan predlog:** "Pogodi film dana" — svaki dan (server-side, deterministički seed po datumu, ne
  random da ne bude drugačije za svakog) izaberi jedan `movie` CPT film, prikaži zamućen/uvećan isečak
  postera ili backdrop-a preko CSS `filter: blur()` + `background-position` trikova (ne treba ni image
  processing servis — može čisto CSS/JS na klijentu), korisnik kuca naslov, sistem nudi autocomplete sa
  postojećih filmova na sajtu. 5-6 pokušaja, svaki sledeći otkriva malo više slike/daje hint (godina, žanr,
  glumac). Rezultat ide u `wp_pzfilm_game_scores` (isto polje `game_key` npr. `daily-guess`) +
  **novi streak counter u user meta** (`daily_guess_streak`) za ulogovane, sa localStorage fallback-om za
  goste (kao favorite_movies pattern koji već imaš).
- Deljiv rezultat (kopiraj u clipboard emoji-grid kao Wordle: 🟥🟥🟨🟩) — besplatan viralni marketing, ljudi
  sami dele na Instagram/WhatsApp storyje.

### C2. Streak/niz mehanika kao krovni sistem preko svih igara

Umesto da svaka igra (kviz, higher-lower, hot-or-not) ima izolovan leaderboard, dodaj **jedinstven "dnevni
niz"** koncept koji prati BILO KOJU dnevnu aktivnost (odigrana bar jedna igra danas = niz se produžava).
Ovo je jeftina nadogradnja nad postojećom `wp_pzfilm_game_scores` tabelom + user meta, a psihološki efekat
(prema istraživanju gore) je nesrazmerno veliki u odnosu na trud.

### C3. Mini-igra kao "ugrađeni widget" na single-movie stranici

Cross-link prilika koju trenutno gubiš: igre su izolovane na svojim stranicama (`/vise-manje`,
`/filmski-kviz`...), niko sa single-movie stranice ne zna da postoje. Predlog: mali embed widget na dnu
single-movie stranice — npr. "Misliš li da je ovaj film bolje ocenjen od [random film]?" (mini verzija
Higher-or-Lower igre, jedan klik, odmah rezultat + CTA "Igraj punu igru →"). Ovo direktno povećava
otkrivenost postojećih igara bez novog razvoja sadržaja — samo nova prezentacija postojeće logike.

### C4. Emoji reakcije i na blog postovima

Isti B2 mehanizam (bez naloga, anonimno, po ID-u) može ići i na blog članke — jeftina nadogradnja pošto se
gradi isti sistem jednom, samo se `post_type` parametrizuje.

---

## Odluke iz razgovora sa korisnikom (2026-08-12, runda 2)

- **"Pogodi film dana" ide u sekciju Igre**, ne na single-movie stranicu — samostalna igra kao Kviz/Više-manje,
  sa "NOVO" bedžom u meniju. Vidi C1-implementacija ispod.
- **Anonimno "vibe" glasanje (emoji reakcije) je ZAMENJENO** idejom korisnika: **binarno poređenje "Da li bi
  radije gledao OVAJ film ili [sličan film]?"** — pairwise preferencija umesto generičkog raspoloženja,
  podaci se čuvaju i koriste za poboljšanje preporuka. Vidi B2-v2 ispod (zamenjuje raniji B2).
- Content-warning crowd-glasanje (deo starog B2, "sadrži li nasilje/tužan kraj") ostaje kao odvojena,
  niže-prioritetna ideja — nije zamenjena, samo nije deo trenutnog fokusa.

### C1 — implementacija "Pogodi film dana" u Igre sekciji

Prati IDENTIČAN pattern kao postojeće igre:
- Novi root template `template-pogodi-film.blade.php` (ili slično ime), WP stranica sa tim template-om,
  slug npr. `/pogodi-film`.
- `resources/views/pages/pogodi-film/` — home/game/rezultat blade partiali (kao `higher-lower/*`).
- `resources/scripts/pages/pogodi-film.js` + `resources/styles/pages/pogodi-film.css`, dodati u
  `app.js` routes objekat (isti pattern kao `/vise-manje`, `/filmski-kviz`) i u `app.css` `@import`.
- `game_key = 'daily-guess'` u postojećoj `wp_pzfilm_game_scores` tabeli (ista tabela, nova vrednost
  kolone, bez menjanja šeme) — leaderboard handleri u `games-controller.php` već rade generički po
  `game_key`, samo se prosledi novi.
- **Header meni** (`resources/views/partials/header.blade.php`) — dodati treću stavku u "Igre"
  mega-dropdown (desktop i burger meni verzija) pored "Više ili manje" i "Filmski kviz", sa malim
  `<span class="badge-new">Novo</span>` — čisto CSS, bez nove infrastrukture. Skloniti bedž ručno posle
  par nedelja kad više nije "novo".
- Server-side: seed dana (npr. `date('Y-m-d')` hash → deterministički izbor `movie` CPT-a) da svi
  posetioci istog dana dobiju isti film — bez potrebe za cron-om, računa se on-demand pri prvom pristupu
  tog dana i keš u `wp_options` (transient, TTL do ponoći).

### B2-v2 — "Da li bi radije gledao OVAJ ili [sličan film]?" (zamenjuje generičko vibe glasanje)

Ovo je suštinski **ista vizuelna komponenta koju već imaš u Ili-Ili igri** — `.hon-option-card` VS layout
(`hot-or-not-game.blade.php`, `pages/hot-or-not.js`) — samo bez elimination-tournament logike (5 rundi),
nego JEDNO poređenje po pregledu stranice. Preporuka: **binarno (1 na 1), ne 3-4 filma odjednom.**

**Zašto binarno, ne 3-4 opcije:**
- *UX:* jedan klik, nula razmišljanja — tačno filozofija koju si postavio za ceo ovaj set feature-a ("brzo
  se čita, ne napinje"). Lineup od 3-4 filma pretvara ovo u mini-kviz sa biranjem favorita, sporije se
  odlučuje, veći pad učešća (drop-off).
- *Kvalitet podatka:* par-na-par poređenje ("A pobeđuje B") je čist, dobro poznat signal za rangiranje
  (isti princip kao ELO/Bradley-Terry rangiranje, ili "implicit feedback" u preporučivačkim sistemima).
  "Izabrao je omiljeni od 4 nepovezane opcije" je mnogo šumovitiji signal — teže ga je iskoristiti agregatno.
- *Trud:* reciklira postojeći VS-card vizuelni pattern, ne treba nov dizajn — samo ukloni elimination/
  progress logiku iz `hot-or-not.js` i ostavi samo jedan par + zapis rezultata.

**Odakle dolazi "protivnički" film:** iz iste liste kao TMDB "slični filmovi" (tačka A3/#2 iz prve runde
istraživanja) — nasumično izaberi jedan iz tog seta. Ovo znači da se **A3 (slični filmovi) i B2-v2 (A/B
poređenje) prirodno implementiraju ZAJEDNO, kao jedan update** — dele isti izvor podataka (TMDB similar),
samo je jedno prikaz (carousel), a drugo interakcija (glasanje).

**Šta se čuva i kako se koristi:**
- Nova mala tabela (isti `dbDelta` pattern kao `wp_pzfilm_game_scores`), npr. `wp_pzfilm_movie_pairwise_votes`:
  `movie_a_id`, `movie_b_id`, `winner_id`, `voter_id` (WP user ID ako je ulogovan, inače NULL),
  `voter_hash` (anonimni identifikator — IP+UA hash ili localStorage UUID, isti pristup kao ranije
  predloženo), `created_at`.
- **Kratkoročna upotreba (odmah vidljiva vrednost):** posle glasa, prikaži agregatni rezultat ("68%
  posetilaca bi radije gledalo ovaj film") — mala trenutna nagrada za korisnika da je glasao (isti UX
  princip kao emoji-reakcija bar, samo je pitanje specifičnije i korisnije).
- **Dugoročna upotreba (pravi cilj):** agregiraj win-rate po filmu i **koristi ga da re-rangiraš "slične
  filmove" carousel** — umesto da se sličan film prikazuje samo po TMDB redosledu, sortiraj/istakni po
  tome šta STVARNI posetioci tvog sajta biraju. Ovo vremenom postaje signal koji nijedan konkurent nema
  (specifičan za tvoju publiku, ne generički TMDB "similar"), i postaje sve bolji što više glasova
  sakupiš — pravi "flywheel" efekat.
- Za ulogovane korisnike, isti podaci mogu kasnije da hrane B3 ("% poklapanja sa ukusom") ideju iz prve
  runde istraživanja — dodatni razlog da se ID glasa čuva i za ulogovane, ne samo anonimno.
- Prikazuj JEDNO poređenje po poseti stranice (nasumično iz similar seta) — ne pokušavaj da sakupiš vote
  za SVE moguće parove odjednom; prirodna rotacija kroz posete vremenom pokrije sve parove bez zamora
  korisnika.

## Runda 3 — finalne odluke i tehnička specifikacija (2026-08-12)

### Pogodi film — scoreboard + SEO

- **Scoreboard/leaderboard:** koristi identičan mehanizam kao ostale igre — `pzfilm_get_game_leaderboard_handler`
  u `games-controller.php` već je generički po `game_key`, samo prosledi `game_key = 'daily-guess'`. Nema
  novog koda za leaderboard, samo nova UI sekcija u rezultat-blade-u (kao kod higher-lower/movie-quiz).
- **Predloženi URL slug:** `/pogodi-film` — kratko, isti stil kao postojeći (`/vise-manje`, `/ili`,
  `/tocak-srece`, `/filmski-kviz`), "dana" ide u H1/title, ne mora u slug.
- **DIJAGNOZA zašto se TRENUTNO nijedna igra/kviz ne rangira na Google-u** (bitno, ovo objašnjava problem
  pre nego što ga rešimo za novu stranicu): u `resources/views/layouts/app.blade.php` (linije ~16-360) SEO
  blok (title/meta description) ima posebnu granu SAMO za: home, kategoriju, `is_singular('movie')`,
  `is_singular('pz_person')`, `is_singular('post')`, `is_search()`. **Sve ostale stranice — uključujući SVE
  4 postojeće igre, anketu, o-nama, kontakt, moj-profil — padaju na isti default:**
  `$meta_title = get_bloginfo('name') . ' - Preporuke Za Filmove'` i ista default opis rečenica
  ("Trazite film za veceras?..."). To znači da `/vise-manje`, `/ili`, `/tocak-srece`, `/filmski-kviz` (i
  još desetak drugih stranica) trenutno imaju **IDENTIČAN `<title>` i meta description tag** — klasičan
  duplicate-content SEO problem, dodatno pogoršan time što je stvarni tekstualni sadržaj tih stranica tanak
  (uglavnom JS-render-ovana igra, malo teksta u početnom HTML-u).
- **Predlog rešenja (uraditi za sve 4 postojeće igre I za novu, u okviru ovog update-a):** dodati eksplicitne
  `is_page('vise-manje')`, `is_page('ili')`, `is_page('tocak-srece')`, `is_page('filmski-kviz')`,
  `is_page('pogodi-film')` grane u SEO bloku, svaka sa **jedinstvenim** title-om i opisom fokusiranim na
  ključne reči (npr. za novu: "Pogodi Film Dana — Dnevna Filmska Igra | Preporuka Za Film" /
  "Pogodi koji je film u pitanju iz zamućenog kadra! Nova igra svaki dan, izazovi prijatelje i osvoji mesto
  na top listi."). Ovo je nizak trud (kopija istog if/elseif pattern-a koji već postoji za `is_singular('movie')`)
  a direktno rešava dijagnostikovan problem.

### A/B "koji bi radije gledao" — feedback + internal linking

- Posle klika, prikaži **procenat odmah** (npr. "62% posetilaca bi radije gledalo ovaj film") — optimistic
  UI, bez reload-a, isti fetch pattern kao ostatak sajta.
- Ispod rezultata, dugme **"Pogledaj film"** — vodi na **single-movie stranicu POBEDNIKA na NAŠEM sajtu**
  (interni link, ne spoljni streaming servis) — ako je izabran sličan film koji korisnik nije trenutno
  gledao, ovo ga vodi dublje u katalog umesto da napusti sajt. Ovo direktno servisira i "duže sesije" i
  interno linkovanje (SEO plus — interni linkovi pomažu Google-u da indeksira i rangira dublje stranice sajta).
- **Cross-link ka igrama:** dodati mali teaser/banner na single-movie stranici (ispod A/B widgeta ili u
  blizini "sličnih filmova") koji vodi ka sekciji igara — npr. "Misliš da znaš filmove? Testiraj se →" sa
  linkom na `/filmski-kviz` ili novu `/pogodi-film`. Ovo je čista interna-linking prilika koja trenutno ne
  postoji (igre su danas izolovana destinacija, niko sa single-movie stranice ne zna da postoje).

### Za koga je / Za koga nije — sadržaj i dizajn spec

- **Dužina:** ~200 reči teksta po sekciji + bullet-point sažetak iznad/pored (ko hoće čita pasus, ko neće
  samo pogleda bullete).
- **Dizajn bulleta — POSTOJEĆA komponenta za reciklažu:** `resources/views/pages/home/home-pros.blade.php`
  već ima TAČNO ovaj vizuelni jezik — kružna ikonica sa licem, crveni radijalni gradijent (`#FF7C7C` →
  `#DB202C`) za "loše" stavke (sekcija "Standardna pretraga") i zeleni radijalni gradijent (`#29DD95` →
  `#0DB571`) za "dobre" stavke (sekcija "Naša AI preporuka"). Ovo je component koji korisnik opisuje kao
  "smajli zeleni/crveni" — koristi identičan SVG/CSS stil: zeleni krug-lice za "Za koga JE" bullete, crveni
  krug-lice za "Za koga NIJE" bullete. Nema novog dizajna, samo nova instanca postojećeg patterna.
- **Dodatna vrednost sadržaja:** ova dva bloka × ~200 reči × broj filmova na sajtu = značajna količina
  jedinstvenog, ne-TMDB teksta po stranici. Ovo direktno adresira i SEO problem (originalan sadržaj umesto
  samo prevedenog TMDB opisa) i AdSense problem koji je korisnik naveo (Google trenutno odbija reklame zbog
  "malo sopstvenog sadržaja") — dve ptice, jedan kamen.

### Kako popuniti sadržaj — provera postojećeg mehanizma + predlog

Korisnik je opisao pattern: default/sentinel tekst → provera da li se poklapa sa sentinel-om → ako da,
pozovi AI i sačuvaj u bazu → sledeći put čitaj iz baze. **Ovaj pattern VEĆ POSTOJI u kodu, tačno ovako, za
opis filma:**

- `refresh_movie_description()` (`movie_controler.php:336`) — proverava da li `post_content` === sentinel
  `'Opis filma trenutno nije dostupan'`. Ako NIJE sentinel → vraća sadržaj iz baze odmah (`source: 'database'`),
  bez ijednog API poziva. Ako JESTE sentinel → fetch-uje TMDB engleski opis, prevodi preko Perplexity-ja
  (`pzfilm_translate_movie_overview_to_serbian`), snima preko `wp_update_post`, vraća tekst. Ima i
  rate-limit cooldown zaštitu (post meta `..._rate_limited_until`) da ne mlati API kad je već poznato da je
  limitiran.
- Okidač je **client-side, u `single-movie.js` (`loadMissingMovieDescription`)**: na load stranice JS
  proveri da li DOM tekst opisa === fallback konstanta; ako da, zove gornji AJAX i zameni tekst kad stigne
  odgovor.

**Da li mogu tako da uradim i za "za koga je/nije"? Tehnički da — ali predlažem JEDNU izmenu, i to baš zbog
SEO cilja koji si postavio u ovom istom razgovoru:**

Za opis filma, ovaj client-side-AJAX-posle-load pattern retko se i aktivira u praksi, jer `post_content`
je već popunjen ODMAH pri kreiranju filma (iz `overview` polja koje stiže iz AI-preporuke toka —
`save_movie()` ga upisuje direktno pri `wp_insert_post`). `refresh_movie_description` je bekap za redak
slučaj kad taj podatak nedostaje. **Za "za koga je/nije" ne postoji ekvivalentan izvor podataka pri
kreiranju filma — ovo je 100% AI-generisan sadržaj koji NE postoji ni za jedan film dok se prvi put ne
generiše.** To znači da bi, ako kopiramo IDENTIČAN client-side-posle-load pattern, **baš SVAKA nova
single-movie stranica** (uključujući onu koju prvi put pokupi Google-ov crawler) u početnom, server-render-
ovanom HTML-u imala placeholder tekst ("Trenutno nemamo podataka"), a stvarni sadržaj bi se pojavio tek
posle JS round-trip-a. S obzirom da je tvoj eksplicitan cilj ovog kruga izmena bolje rangiranje na Google-u,
ne bih ponovio isti obrazac koji (u kombinaciji sa duplikat meta title/description problemom iznad)
verovatno doprinosi tome da ti se trenutno ništa ne rangira.

**Predlog (ista DB-keš/sentinel logika, samo drugi trenutak okidanja):**

1. **Glavna putanja — generisanje ODMAH pri kreiranju filma, asinhrono, server-side:** zakači se na
   postojeći `save_post_movie` hook (već se koristi u `functions.php:199` za `our_recommendations` meta) i
   zakaži `wp_schedule_single_event(time() + 5, 'pzfilm_generate_for_who', [$post_id])` — WP-Cron event koji
   par sekundi kasnije (van korisnikovog request-response ciklusa, dakle ne usporava anketu/preporuku dok
   korisnik čeka svoj rezultat) pozove Perplexity (jedan JSON-schema poziv koji vrati i "za koga je" i
   "za koga nije" i bullet-e odjednom — jeftinije i konzistentnije nego dva poziva) i snimi u post meta
   (`for_who_yes`, `for_who_no`, plus bullet nizovi). Do trenutka kad IKO (čovek ili Google bot) stvarno
   otvori tu single-movie stranicu, sadržaj je vrlo verovatno već u bazi.
2. **Sigurnosna mreža — provera pri server-side render-u (PHP, u `sm-hero-section.blade.php`, isto mesto
   gde se već računa `$content`):** ako meta i dalje prazna/sentinel (cron još nije stigao, ili je film
   postojao pre ove funkcionalnosti), pozovi Perplexity **sinhrono, pre nego što se HTML pošalje** —
   zaštićeno kratkim transient lock-om (`set_transient('pzfilm_forwho_lock_' . $movie_id, 1, 30)`) da dva
   posetioca iste sasvim nove stranice u istih 30s ne pokrenu API poziv dvaput. Ovim je garantovano da
   stvarni sadržaj UVEK postoji u prvom HTML odgovoru — nikad "prazna kutija koja se puni posle".
3. Rezultat: identičan UX kao što si opisao (keš u bazi, ne pitaj AI ponovo ako već postoji), samo je
   momenat generisanja pomeren sa "prvi klijent posle load-a" na "odmah pri kreiranju filma (async), sa
   server-side fallback-om" — čime se izbegava rizik da Google prvi put vidi praznu kutiju.

## Implementation log (2026-08-12, runda 4 — kodiranje počelo)

Status po zadatku (task tracker #1-6):

1. ✅ **SEO fix za igre** — gotovo i verifikovano uživo (curl na lokalnu WP instalu preko WP-CLI/Apache).
   - `resources/views/layouts/app.blade.php`: jedinstven title/description za `/vise-manje`, `/ili`,
     `/tocak-srece`, `/filmski-kviz`, i pripremljeno za `/pogodi-film`.
   - **Usput otkrivena 2 sitewide bag-a koja su verovatno glavni razlog nultog rangiranja:**
     (a) DUPLI `<title>` tag na SVAKOJ stranici sajta (theme support `title-tag` je terao WP da doda
     svoj generički title pored custom-a) — popravljeno u `app/setup.php` (uklonjen
     `add_theme_support('title-tag')`). (b) Dupli `<link rel="canonical">` (WP-ov default
     `rel_canonical()` pored custom-a) — popravljeno (`remove_action('wp_head', 'rel_canonical')`).
     (c) **NEPROVERENO na produkciji, ali kritično:** lokalna test baza ima
     `blog_public = 0` ("Discourage search engines...") što dodaje `<meta name="robots"
     content="noindex, nofollow">` na svaku stranicu — korisnik treba HITNO da proveri
     Settings → Reading na pravom sajtu.
2. ✅ **TMDB "slični filmovi" backend** — `pzfilm_fetch_tmdb_similar_movies()` u `movie_controler.php`
   (TMDB `/recommendations` + `/similar`, filtrirano na filmove koji postoje na sajtu preko
   `pzfilm_find_movie_post_id_by_tmdb_id`, transient keš 12h/3h). Testirano uživo: "Dina" → "Dina:
   Drugi deo" korektno pronađeno; "Kum"/"Mračni vitez" vraćaju 0 (mali katalog od 138 filmova, TMDB
   poziv i dalje ispravno radi, samo nema preklapanja).
3. ✅ **Slični filmovi carousel** — `resources/views/pages/single-movie/sm-similar-movies.blade.php`
   (swiffy-slider, isti header/nav pattern kao `single-blog-related-posts.blade.php`), učitava se
   AJAX-om posle page load-a (akcija `pzfilm_similar_movies` u `movie_controler.php`, fallback na
   `pzfilm_get_same_category_similar_movies` kad TMDB nema preklapanja). Reciklira postojeći
   `app/Template/single-card-template.php` (isti template kao profil tabovi). **VAŽNO: uključeno je u
   `resources/views/single.blade.php` (stvarni template za `is_singular('movie')`), NE u
   `template-single-movie.blade.php`** (ta datoteka je nepovezana WP Page sa istim imenom slug-a,
   trenutno neaktivna/nekorišćena za CPT stranice filma — laka zamka, pazi na ovo ubuduće).
   - **Usput nađen i popravljen pravi bag:** `app/Template/single-card-template.php` nije radio
     `ltrim()` na `poster_path` (za razliku od `partials/single-movie-card.blade.php` koji to već
     radi ispravno) — filmovi čiji je `poster_path` sačuvan sa vodećom kosom crtom su imali
     POKVARENU sliku postera (dupli `//` u URL-u) svuda gde se taj template koristi preko AJAX-a:
     profil tabovi (favoriti/odgledano/skorašnje preporuke) I sad moj novi "slični filmovi" widget.
     Popravljeno jednim redom, verifikovano uživo (pre/posle).
4. ✅ **A/B "koji bi radije gledao"** — nova tabela `wp_pzfilm_movie_versus_votes` (dbDelta),
   `pzfilm_versus_matchup`/`pzfilm_versus_vote` AJAX (movie_controler.php), protivnik dolazi iz
   istog "slični filmovi" seta. Binarno (1v1), bez naloga (voter token u localStorage, fallback
   IP+UA hash), procenat odmah posle glasa, dugme "Pogledaj pobednika" (interni link), teaser link
   ka `/ili` igri. Testirano uživo: glasanje, dedup (isti par + isti glasač ne duplira), keširan
   rezultat pri sledećoj poseti iste stranice od istog glasača.
5. ✅ **Za koga je / Za koga nije** — `pzfilm_generate_for_who_content()` (jedan Perplexity JSON
   schema poziv, oba teksta + bulleti odjednom), keš u post meta `pzfilm_for_who_cache`. Frontend:
   `sm-for-who.blade.php`, bullet ikonice reciklirane iz `home-pros.blade.php` (zeleno/crveno lice).
   **Generisanje ide isključivo client-side posle page load-a (isti obrazac kao
   `refresh_movie_description`)** — ovo je eksplicitna odluka korisnika (odbio predlog sa
   WP-Cron pred-generisanjem), obrazloženje: nakon ~mesec dana će se dovoljan procenat kataloga
   popuniti organskim posetama da sadržaj bude dovoljan za AdSense prijavu, a u praksi se svaki
   novokreiran film odmah i poseti (kroz tok preporuke) pa kašnjenje nije realan problem.
   Testirano uživo: hladan start (~8s, Perplexity poziv, visok kvalitet teksta bez spojlera),
   topao keš (0.2s, čita iz baze), sledeći page-load prikazuje pravi tekst server-side (ne default).
6. ✅ **Pogodi film dana** — nova WP stranica `/pogodi-film` (`template-pogodi-film.blade.php`),
   deterministički dnevni izbor filma (`crc32(datum) % broj_filmova`, keš u transient-u do ponoći),
   zamućena TMDB slika (CSS blur, progresivno smanjivanje po pokušaju), autocomplete pretraga po
   naslovu (`pzfilm_daily_guess_search`, direktan `post_title LIKE` upit), 6 pokušaja sa progresivnim
   tragovima (godina/žanr/trajanje/režija/slogan), identitet filma se NIKAD ne šalje klijentu pre
   pogotka ili isteka pokušaja. Bodovanje i leaderboard **potpuno recikliraju postojeću**
   `wp_pzfilm_game_scores` infrastrukturu (`pzfilm_save_game_score_handler`/
   `pzfilm_get_game_leaderboard_handler` iz `games-controller.php`) sa `game_key = 'pogodi_film_dana'`
   — nula novog koda za scoring. Header nav (desktop mega-dropdown + mobile burger) dobio treću
   stavku "Igre" sa "Novo" bedžom (`.badge-new`, generička klasa za buduću ponovnu upotrebu).
   Anti-replay je samo client-side (localStorage "odigrano danas" po datumu) - poznato ograničenje,
   isti nivo poverenja kao ostale igre na sajtu (nijedna nema server-side anti-cheat).
   Testirano uživo kompletno: kreirana prava WP stranica preko WP-CLI, ceo tok (start → pogrešan
   pokušaj → tačan pokušaj → čuvanje rezultata → leaderboard) proveren pravim HTTP pozivima,
   SEO title/description iz Task 1 sada aktivan i potvrđen na pravoj stranici.

**Svih 6 zadataka je gotovo.** Finalni regresioni sweep (curl na sve tipove stranica: home, sve 5
igara, kategorija, blog, 2 single-movie stranice, statična stranica) — svuda HTTP 200, nula fatalnih
grešaka. Sve promene testirane uživo na lokalnoj WP instali (WP-CLI + Apache dostupni u ovom
okruženju) — `php -l` na svaki izmenjeni PHP fajl, `yarn build` za JS/CSS, i stvarni HTTP pozivi
(curl) na renderovane stranice i AJAX endpoint-e, ne samo statička provera koda. Nista jos nije
komitovano na git (staging grana) — čeka korisnikov pregled.

**Šta korisnik treba ručno da uradi na produkciji/staging-u (ne može se uraditi iz ovog repo-a):**
- Kreirati WP stranicu sa slug-om `pogodi-film`, template "Pogodi Film Igra Template", status
  Objavljeno (isto što sam ja uradio preko WP-CLI lokalno za test — na pravom sajtu se to radi
  kroz wp-admin → Stranice → Dodaj novu).
- Proveriti Settings → Reading → "Discourage search engines from indexing this site" (mora biti
  ISKLJUČENO na produkciji) — vidi napomenu u Task 1 log-u gore, ovo ostaje najvažnija stavka.
- Pokrenuti `yarn build` (ili deploy proces koji to radi) da se `public/` folder ažurira sa novim
  JS/CSS fajlovima pre nego što promene odu live.

## Prioritizacija za razgovor o "3 update-a"

Ne moraš sve ovo da uradiš odjednom — ovo je meni-šta-je-realno, poređano po **trud/efekat**:

| # | Ideja | Trud | Očekivani efekat | Zavisi od |
|---|---|---|---|---|
| 1 | Za koga je / nije (tekst, AI-generisano) | Nizak | Srednji (bolji conversion na anketu/CTA) | Perplexity proxy (već postoji) |
| 2 | Slični filmovi (TMDB similar + reciklirani carousel) | Nizak-srednji | Srednji-visok (interno linkovanje, duže sesije) | postojeći TMDB fetch pattern |
| 3 | Vibe/mood profil (vizuelni EQ bars) | Nizak-srednji | Visok (diferencijacija, "shareable") | isti AI poziv kao #1 |
| 4 | Anonimni brzi glas (emoji + da/ne) | Srednji | Visok (engagement, poverenje, povratne posete) | nova mala tabela |
| 5 | Dnevna igra "Pogodi film" | Srednje-visok | Vrlo visok (najjači retention mehanizam koji sam našao) | postojeća games infra |
| 6 | % poklapanja sa ukusom | Nizak (podaci već postoje) | Srednji (samo za ulogovane) | postojeći profil/anketa podaci |
| 7 | Streak sistem preko svih igara | Nizak-srednji | Visok, ali tek posle #5/postojećih igara | user meta |
| 8 | Mini-widget igre na single-movie | Nizak | Srednji (cross-linking) | postojeće igre |

Moj predlog redosleda ako biraš "3 update-a": **#1+#3 zajedno (isti AI poziv, pišu se skupa) kao jedan
update, #2 kao drugi update, i #5 (dnevna igra) kao treći, najambiciozniji i najviše diferencira sajt od
konkurencije.** Ali ovo je tvoj poziv — javi šta biraš pa pravimo plan implementacije za svaki.

## Izvori

- [Cinemetrica — Film in 38 Dimensions](https://cinemetrica.net/)
- [Moodflix](https://moodflix.org/)
- [Taranify](https://www.taranify.com/)
- [TasteRay — movie content warnings 2026](https://www.tasteray.com/articles/movie-content-warnings)
- [Does The Dog Die](https://www.doesthedogdie.com/)
- [DatingAdvice — Does The Dog Die overview](https://www.datingadvice.com/for-women/does-the-dog-die-offers-emotional-spoilers-for-movies)
- [ShareThis — reaction buttons engagement](https://sharethis.com/platform/reaction-buttons/)
- [JSONHost — no-backend live poll widget pattern](https://medium.com/@jsonhost.com/build-a-live-poll-widget-for-any-website-without-backend-2489fc02c5dd)
- [Tom's Guide — Framed](https://www.tomsguide.com/news/framed-is-the-must-play-wordle-alternative-for-movie-buffs)
- [IndieWire — Framed](https://www.indiewire.com/features/general/framed-wordle-movie-guessing-game-screenshot-1234710890/)
- [Orizon — Duolingo streak/XP engagement data](https://www.orizon.co/blog/duolingos-gamification-secrets)
- [Trophy.so — streak gamification case study](https://trophy.so/blog/streaks-gamification-case-study)
- [AppStorys — streaks & milestones](https://appstorys.com/blog-Streaks-Milestones-Habit-Gamification)
- [YourActivation — parental controls / content warnings on streaming](https://www.youractivation.com/parental-controls-for-movie-streaming-services-what-you-need-to-know/)
