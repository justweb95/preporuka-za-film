# Deploy – paket v4.15.4 (lista kategorije: glavni žanr prvi; ručni glavni žanr u editoru)

**Koristi se `preporuka-za-film.v4.15.4-full.zip`** (Desktop, 3.12.2026), tag `release-v4.15.4` (= v4.15.3 + ručni glavni žanr se prenosi na kartice). Extract + Overwrite, pa WP Rocket → Očisti keš
i LiteSpeed → Purge All. Provera: `/category/ljubavni/` ne počinje Forest Gampom i Modern Times-om (oni su niže, posle filmova kojima je
ljubavni glavni žanr); `/category/akcioni/` počinje akcionim filmovima. Prelaz žanrova se ne ponavlja.

Ručna ispravka glavnog žanra (npr. Forest Gamp → Drama): Filmovi → film → u kutiji „Kategorije“ pored „Drama“ klik na **„Make primary“**
(Yoast; čekiran žanr) → Ažuriraj → očistiti keš te stranice. Ako žanr ne treba uopšte (npr. Ljubavni), odčekirati ga. Alat ga neće vratiti.

# Deploy – paket v4.15.2 (lista kategorije kao TMDB; v4.15.1 se NE postavlja)

**Koristi se `preporuka-za-film.v4.15.2-full.zip`** (Desktop, 3.12.2026), tag `release-v4.15.2`. Na live-u se ponašanje ne menja (v4.15 već
prikazuje film u svim žanrovima); jedina razlika je ispravan brojač „čeka“ u PZ SEO alati → 6. Nije hitno – može uz sledeći paket.

# Deploy – paket v4.15.1 (POVUČEN – ne postavlja se; lista kategorije samo po glavnom žanru)

**Koristi se `preporuka-za-film.v4.15.1-full.zip`** (Desktop, 3.12.2026), tag `release-v4.15.1`. Postavljanje isto (Extract + Overwrite),
pa WP Rocket → Očisti keš i LiteSpeed → Purge All. Prelaz žanrova se NE ponavlja (već je urađen). Provera: `/category/akcioni/` bez
Gospodara prstenova, `/category/avanturisticki/` sa njim; na stranici filma i dalje „Avanturistički, Fantastika, Akcioni“.

# Deploy – paket v4.15 (žanrovi filmova: do 3 kategorije + glavni žanr)

**Koristi se `preporuka-za-film.v4.15-full.zip`** (Desktop, 3.12.2026), tag `release-v4.15` = v4.14.7 + žanrovi. Postavljanje isto
(cPanel → Extract + Overwrite u folder teme). Kampanja i podešavanja se ne diraju.

Posle postavljanja novi filmovi (dugme na sajtu i „PZ Dodaj film“) odmah dobijaju do 3 žanra. Postojeći filmovi se prebacuju ručno, u paketima:

1. Alati → PZ SEO alati → **6. Žanrovi filmova**. Izabrati **10 filmova** → „Pregled (dry-run)“. Tabela: Sada / TMDB / Novo; žuti red = menja se glavni žanr.
2. „Upiši paket“ (isti 10 filmova). Otvoriti 2–3 filma iz tabele (link na ID): pored „Kategorije“ glavni žanr, u redu sa ikonicom svi žanrovi.
   Ako nešto nije u redu: **„Vrati poslednji paket“** (vraća stare kategorije tačno kako su bile) i javiti Claude-u.
3. Ostatak **automatski**: odeljak „Automatski (u pozadini)“ → „Pokreni automatski“ i **ostaviti stranicu otvorenu** – pregledač šalje
   zahtev za zahtevom (po 50 filmova) dok ne piše „Završeno“; posle TMDB limita čeka minut. Zatvaranje stranice = pauza, ponovno otvaranje
   nastavlja (status „radi“). Na live-u Action Scheduler preko WP-Cron-a nije pokrenuo nijedan paket (3.12.2026), zato pregledač. Promene glavnog žanra i greške se skupljaju u listi ispod.
   „Pauziraj“ zaustavlja, „Vrati sve“ vraća stare kategorije svim filmovima koje je alat menjao. Ako status stoji na „radi“, a broj se
   ne menja (WP-Cron ne radi), „Ručni korak“ obrađuje 100 odmah. Ručno se može i dalje po 10/50/100 (gornja forma).
4. Na kraju WP Rocket → Očisti keš, pa LiteSpeed → Purge All. Proveriti `/category/ljubavni/`: Drakula i Klisura i dalje mogu biti tu
   (TMDB ih vodi i kao ljubavne – isto kao IMDb/TMDB liste po žanru), ali im je glavni žanr Horor / Naučna fantastika.
5. Pojedinačni film: glavni žanr se menja u editoru filma (Yoast „Primarna kategorija“), kategorije čekiranjem.

# Deploy – paket v4.14.7 (samo CSS: naslov sekcije Viasat Kino u jednom redu)

**Koristi se `preporuka-za-film.v4.14.7-full.zip`** (Desktop, 2.12.2026), tag `release-v4.14.7` = v4.14.6 + `max-width: 900px` za naslov sekcije
Viasat Kino. Postavljanje isto (Extract + Overwrite), pa WP Rocket → Očisti keš i LiteSpeed → Purge All. Podešavanja i termini se ne diraju.

# Deploy – paket v4.14.6 (kampanja Viasat Kino: linkovi klijenta po mestima, potvrđeni termini)

**Koristi se SAMO `preporuka-za-film.v4.14.6-full.zip`** (Desktop, 2.12.2026) – grana `feature/seo-v4.14`, tag `release-v4.14.6`
(v4.14.5 koji je na live-u + linkovi klijenta tačno kako su poslati, bez našeg UTM-a, tekstualni link „Ceo praznični program“ u sekciji
na naslovnoj, polje „Naziv na kanalu“ za TV red). Postavljanje isto kao ispod (cPanel → Extract + Overwrite u folder teme).
U zadatku je ova dopuna nazvana „v4.14.3“, ali tag `release-v4.14.3` već postoji (rotacija banera), pa je runda **v4.14.6**.

## Posle postavljanja (redom)

1. **Tri linka u podešavanja** (Izgled → Prilagodi). Lepi se ceo link, tačno kako je ispod (bez razmaka na kraju); stara polja „URL sponzora“ više ne postoje.
   - „Filmske premijere – TV red“ → **Link za sekciju na naslovnoj**:
     `https://viasatkino.rs/filmski-odabiri?utm_source=preporukazafilm&utm_medium=display&utm_campaign=viasatkino_praznici_dec2026&utm_content=naslovna_sekcija`
   - „Filmske premijere – TV red“ → **Link za prozor Gde gledati**:
     `https://viasatkino.rs/filmski-odabiri?utm_source=preporukazafilm&utm_medium=display&utm_campaign=viasatkino_praznici_dec2026&utm_content=gde_gledati`
   - „Sponzor žanra“ → **Link za baner**:
     `https://viasatkino.rs/filmski-odabiri?utm_source=preporukazafilm&utm_medium=display&utm_campaign=viasatkino_praznici_dec2026&utm_content=baner_akcija`
   - → Objavi (čuva i čisti ceo keš). Prazno polje = kao do sada (logo bez linka, dugmad na naš sponzorisani tekst).
2. **Sponzorisani tekst** (ručno, u tekstu posta): linkovi ka Viasat Kinu idu na
   `https://viasatkino.rs/filmski-odabiri?utm_source=preporukazafilm&utm_medium=sponsored&utm_campaign=viasatkino_praznici_dec2026&utm_content=sponzorisani_tekst`
   Meta box „Sponzorisano“ → Domen sponzora `viasatkino.rs` (link dobija `rel="sponsored noopener"`, adresa se ne menja).
3. **Ponovni uvoz termina.** Alati → PZ SEO alati → „5. Uvoz TV termina“ → `docs/viasatkino-dec2026-termini.json` iz ovog paketa →
   „Pregled (dry-run)“: 11 × „spremno“; kod Blade Runnera piše „naziv na kanalu „Istrebljivač 2“, 01.01.2027. 21:00“, kod Krampusa
   „23.12.2026. 21:00 (premijera), 07.01.2027. 23:35“ → „Upiši poslednji pregledani fajl“.
4. **Keš.** WP Rocket → Očisti keš, pa LiteSpeed → Purge All. Ako se čisti pojedinačno: naslovna, `/category/akcioni/` (sve strane)
   i stranice 11 filmova iz kampanje (2 pištolja, Mangupi overavaju maturu, Dobrodošli u džunglu, Krampus, Ana Karenjina, U stvari ljubav,
   Zaljubljeni Šekspir, Van Helsing, Deveruše, Blejd Raner 2049, Elizijum).
5. **Provera.** U privatnom prozoru: na naslovnoj klik na „Ceo praznični program“, na `/category/akcioni/` klik na baner, na stranici Krampusa
   „Gde gledati“ → „Poseti Viasat Kino“. Adresa u novom tabu mora da bude ista kao link iz tačke 1, znak po znak.
   Izvor stranice (Ctrl+U): `&` se vidi kao `&#038;`, to je u redu (pregledač ga vraća u `&`).

---

# Deploy – paket v4.14.5 (kampanja Viasat Kino: „Na TV-u“ u „Gde gledati“)

**Koristi se SAMO `preporuka-za-film.v4.14.5-full.zip`** (Desktop, 1.12.2026) – grana `feature/seo-v4.14`, tag `release-v4.14.5`
(v4.14.4 + blok „Na TV-u“ u prozoru „Gde gledati“, sekcija na naslovnoj bez crvene tačke i nanosa snega). Postavljanje isto kao ispod.
Posle postavljanja na live-u: Prilagodi → „Filmske premijere – TV red“ i „Sponzor žanra“ popunjeni (podešavanja nisu u zipu),
termini uvezeni (Alati → PZ SEO alati → 5, `docs/viasatkino-dec2026-termini.json`), keš obrisan.

# Deploy – paket v4.14.3 (premijerna ulaznica + kampanja Viasat Kino)

**Koristi se SAMO `preporuka-za-film.v4.14.3-full.zip`** (Desktop, 25.11.2026) – grana `feature/seo-v4.14`, tag `release-v4.14.3` (v4.14.2 + dva banera u nasumičnoj rotaciji, GA4 `creative` v1/v2)
(v4.14 + nov izgled kampanje: sekcija Viasat Kino na mestu 2 naslovne, sjaj i dugme na baneru). Zipovi `v4.14-full`, `v4.14.1-full` i `v4.14.2-full` se više ne koriste.
Sadrži sve iz v4.13, premijernu ulaznicu (opis ispod) i kampanju Viasat Kino. Stari v4.14 zip od 21.11. se više ne koristi
(stari tag je sačuvan kao `release-v4.14-ulaznica`). Postavljanje isto kao ispod (cPanel → Extract + Overwrite u folder teme).
Kampanja se sama uključuje 1.12.2026 i isključuje po datumima iz podešavanja; ništa se ne pali ručno.
Detalji kampanje, GA4 i izveštaj: `docs/kampanja-viasatkino-dec2026.md`.

## Kampanja Viasat Kino – posle postavljanja (redom)

1. **Keš.** WP Rocket → Očisti keš, pa LiteSpeed → Purge All.
2. **Filmovi koji nedostaju.** Filmovi → Dodaj sa TMDb-a („PZ Dodaj film“), upiši TMDb ID → „Dodaj na sajt“. Spisak (TMDb ID):
   2 Guns 136400, American Pie 2105, The Rundown 10159, Krampus 287903, Anna Karenina 96724, Love Actually 508,
   Shakespeare in Love 1934, Van Helsing 7131, Bridesmaids 55721, Blade Runner 2049 335984, Elysium 68724.
   Film koji već postoji alat označava sa „Već je na sajtu“ i ne pravi ga ponovo (lokalno je postojao samo Blade Runner 2049).
   Bez SSH-a nema WP-CLI; ako ima: `wp pz-film add 136400 2105 10159 287903 96724 508 1934 7131 55721 335984 68724`.
3. **Uvoz TV termina.** Alati → PZ SEO alati → „5. Uvoz TV termina“ → izaberi `docs/viasatkino-dec2026-termini.json`
   (iz paketa ili sa Desktop-a) → „Pregled (dry-run)“: svih 11 treba da bude „spremno“, „nema na sajtu“ = korak 2 → „Upiši poslednji pregledani fajl“.
   Kad klijent potvrdi sporne termine (Elysium 23:50 ili 23:00, Blade Runner 2049 da ili ne), menja se samo fajl i uvoz se ponovi.
4. **Podešavanja** (Izgled → Prilagodi):
   - „Filmske premijere – TV red“: Naslov reda „Praznični blokbasteri na Viasat Kinu“, Podnaslov „Od 19. decembra do 3. januara, tri filma svake večeri, glavni program od 21 čas.“, Naziv sponzora „Viasat Kino“, Logo sponzora
     (kad stigne `logo-viasat-kino.png`; do tada prazno = naziv kao tekst), URL sponzora prazan dok klijent ne pošalje link,
     Datum od 2026-12-01, Datum do 2027-01-04, Oznaka kampanje `viasatkino_dec2026` → Objavi.
   - „Sponzor žanra“: Kategorija Akcioni, Naziv sponzora „Viasat Kino“ (dugme „Poseti Viasat Kino“ kad se upiše URL), Slika 1 = `C:\Users\Pavle\Downloads\tvkino-materijal\za-sajt\viasat-kino-praznicni-blokbasteri-226x338.webp`
     (WebP 24 KB, isti baner kao JPG od 99 KB) = v1, **Slika 2** = `…\za-sajt\viasat-kino-praznicni-blokbasteri-226x338-v2.webp` (WebP 19 KB) = v2, Slika 1 i 2 (2x) prazno (klijent nije poslao 452×676), URL sponzora prazan,
     Sponzorisani tekst prazno (= najnoviji post označen kao sponzorisan) ili link posta iz tačke C, Alt „Viasat Kino praznični blokbasteri“,
     Datum od 2026-12-01, Datum do 2026-12-31, Oznaka kampanje `viasatkino_dec2026` → Objavi.
   - Čuvanje u Prilagodi čisti ceo keš (WP Rocket + LiteSpeed). Kad stigne link sponzora, upisuje se u oba „URL sponzora“; baner tada sam dobija UTM.
5. **Public Post Preview** (dodatak sa wordpress.org): Dodaci → Dodaj novi → „Public Post Preview“ → Instaliraj → Aktiviraj.
   Na nacrtu posta: „Omogući javni pregled“ → link ide klijentu. Tema ove URL-ove (`?_ppp=`) ne kešira (DONOTCACHEPAGE,
   `X-LiteSpeed-Cache-Control: no-cache`, proveri: Network → zaglavlje odgovora). WP Rocket ionako ne kešira URL-ove sa nepoznatim
   parametrima; u LiteSpeed-u nije potreban dodatni izuzetak jer tema šalje no-cache.
6. **Sponzorisani tekst** (urednik, kad tekst bude spreman): novi post → meta box „Sponzorisano“ (desno): ✓ Sponzorisani tekst,
   Saradnja „u saradnji sa Viasat Kinom“, Domen sponzora (npr. domen sa linka klijenta). Oznaka ostaje trajno.
7. **GA4 pre 1.12.** Admin → Custom definitions → Create custom dimension: Event scope, parametar `campaign` (naziv „Kampanja“) **i** parametar `creative` (naziv „Kreativa“, obavezno, za poređenje banera v1/v2).
   `placement` i `cta_type` treba da već postoje; ako ne postoje, napraviti i njih. Opciono `slot` (redni broj mesta).
8. **1.12. ujutru** (posle 00:05): naslovna i `/category/akcioni/` u privatnom prozoru. Tema tog dana sama čisti ceo keš
   (WP-Cron `pzfilm_premieres_daily`, i 1.1.2027 kad baner nestaje). Ako WP-Cron ne radi: ručno WP Rocket + LiteSpeed purge 1.12. i 1.1.
   GA4 DebugView: `cta_view` `placement: zanr_sponzor`, `campaign: viasatkino_dec2026`; na naslovnoj `placement: home_tv`.

**Vraćanje kampanje bez vraćanja teme:** u Prilagodi isprazniti „Datum od“ u oba odeljka (ili kategoriju sponzora) → Objavi.

---

# Deploy – paket v4.14 (prvi zip od 21.11, samo premijerna ulaznica; opis ostaje za referencu)

**Koristi se SAMO `preporuka-za-film.v4.14-full.zip`** (Desktop) – grana `feature/seo-v4.14`, tag `release-v4.14` (iz `release-v4.13`).
Sadrži sve iz v4.13. Postavlja se **preko cPanel File Manager-a**: zip u `wp-content/themes/preporuka-za-film/` → Extract u isti folder,
Overwrite (zip nema korenski folder; NE ide kroz Izgled → Teme → Dodaj). Pre toga obrisati stari zip iz tog foldera, ako postoji.
Plugin „PZ Dodaj film“ se ne menja.

## Šta je novo u v4.14

- Istaknuta kartica „Filmske premijere“ (kad je na naslovnoj samo 1 film) je „premijerna ulaznica“: pozadina filma, nakrivljen poster,
  odsečak sa datumom, odbrojavanjem i distributerom. Red sa 2–5 filmova je isti.
- Na toj kartici dugme „O filmu“ vodi na „Link ka tekstu“ (blog post), a poster i naslov na stranicu filma.
- Meta box „Bioskopska premijera“ ima dva nova polja: **Link distributera** i **Logo distributera** (dugme „Izaberi logo“ → biblioteka medija).
  Logo: vodoravni PNG/SVG sa providnom pozadinom, stoji na krem podlozi, visina 40 px (telefon 34 px). Ako logo nije izabran, a distributer je
  isti kao partner iz Customizer-a, koristi se logo partnera. Naziv distributera se piše ispod loga (oba vode na link distributera). REST: `meta.pz_cinema_distributor_url`, `meta.pz_cinema_distributor_logo` (ID slike).

## Posle postavljanja

1. WP Rocket → Očisti keš, pa LiteSpeed → Purge All.
2. Proveri da je nova verzija: `https://preporukazafilm.com/wp-content/themes/preporuka-za-film/public/manifest.json` → `css/app.<novi hash>.css`
   (isti kao u lokalnom `public/manifest.json` iz paketa).
3. Filmovi → Fokerovi → „Bioskopska premijera“: Link distributera + Logo distributera → Ažuriraj (keš naslovne se čisti sam).
4. Naslovna u privatnom prozoru: ulaznica desno (telefon: ispod), „Premijera 25 NOV · Sreda · još N dana“, logo vodi na sajt distributera
   (novi prozor); „O filmu“ otvara blog post, klik na poster/naslov stranicu filma. GA4 DebugView: `cta_click` `placement: home_premijere`, `cta_type: distributer`.

**Vraćanje:** v4.13 paket (ili backup teme) preko cPanel-a, purge keša. Nova meta polja ne smetaju v4.13.

---

# Deploy – paket v4.13

**Koristi se SAMO `preporuka-za-film.v4.13-full.zip`** (Desktop) – grana `feature/seo-v4.13`, tag `release-v4.13`
(napravljena iz `release-v4.12.1`). Paket sadrži sve iz v4.12.1 i v4.12, pa ide i ako oni još nisu postavljeni
(tada važe i napomene iz odeljaka ispod). Ide tek kad Pavle odobri izgled.

## Šta je novo u v4.13

- Sekcija „Filmske premijere“ na naslovnoj, između hero dela i „Najgledanije kategorije filmova“. Kad nijedan film nema
  aktivne datume, sekcija se ne ispisuje (naslovna je ista kao pre).
- Na ekranu za izmenu filma meta box „Bioskopska premijera“ (polja `pz_cinema_from`, `pz_cinema_to`, `pz_cinema_distributor`,
  `pz_cinema_link`, `pz_cinema_blurb`). Ista polja su u REST-u: `/wp-json/wp/v2/movies/<ID>` → `meta` (samo za prijavljene
  korisnike koji smeju da menjaju film). Editor filma ostaje klasičan.
- Partner sekcije: Izgled → Prilagodi → „Filmske premijere – partner“ (naziv, logo, URL). Prazan naziv = nema reda „U saradnji sa …“.
- WP-Cron `pzfilm_premieres_daily` svakog dana u 00:05 (Beograd) čisti keš naslovne (WP Rocket `rocket_clean_home()`,
  LiteSpeed `litespeed_purge_url`). Keš naslovne se čisti i kad se promeni neko od ovih polja ili sačuva film sa datumom „od“.

- Sjaj kartica filma u boji postera (kategorije, pretraga, profil, „Slični filmovi“ – kartice su inače iste kao pre); hover
  efekat (`pz-card-fx.css`) samo na naslovnoj: „Filmske premijere“ i „Najgledanije kategorije filmova“. Boje se računaju u pozadini (WP-Cron
  `pzfilm_poster_color_batch`, 30 filmova po prolazu, TMDb slika w92): posle deploy-a se svi filmovi sami stave u red, a dok
  film nema boju kartica ima zeleni sjaj. Za stranice iz keša boja se vidi posle sledećeg čišćenja keša.

- Kartice filma (kategorije, pretraga, profil, „Slični filmovi“) na hover se blago uvećaju (1,05), sjaj u boji postera ojača,
  naslov dobije tu boju. Okolne kartice se ne pomeraju.
- **Plugin „PZ Dodaj film“** (zaseban paket `C:\Users\Pavle\Desktop\pz-dodaj-film.zip`): Filmovi → Dodaj sa TMDb-a – upiše
  se TMDb ID, link sa themoviedb.org ili naslov, plugin povuče sve sa TMDb-a i napravi film (isti podaci kao kad film nastane iz
  ankete). Film koji već postoji se ne pravi ponovo. Radi samo uz temu v4.13+ (koristi `pzfilm_create_movie_from_tmdb()`).
  WP-CLI: `wp pz-film add 1400336 967941`. Izvor plugina je i u temi: `tools/pz-dodaj-film/`.

## Posle postavljanja

0. **Plugin (posle teme).** Plugini → Dodaj novi → Otpremi plugin → `pz-dodaj-film.zip` → Instaliraj → Aktiviraj. U meniju
   Filmovi se pojavi „Dodaj sa TMDb-a“. Fokerove (TMDb 1400336) dodaj ovde umesto koraka 3 ispod.

1. **Keš naslovne.** WP Rocket → Očisti keš, pa LiteSpeed Cache → Purge All (ako plugin nije aktivan: cPanel → LiteSpeed Web
   Cache Manager → Flush). Otvori naslovnu u privatnom prozoru: sekcije nema dok nijedan film nema datum „od“.
2. **Provera WP-Cron zadatka.** Otvori bilo koji film u adminu (Filmovi → izmeni) → meta box „Bioskopska premijera“, red
   „Keš naslovne (WP-Cron pzfilm_premieres_daily) sledeće čišćenje DD.MM.GGGG. 00:05“. Ako piše „nije zakazano“, otvori
   bilo koju stranicu sajta (zadatak se zakazuje na prvom učitavanju) i proveri ponovo. Sa SSH-om:
   `wp cron event list --hook=pzfilm_premieres_daily` (next_run_gmt 23:05 zimi, 22:05 leti; recurrence 1 day).
   Posle prvog izvršavanja u istom redu „poslednje …“ treba da piše `wp-rocket` i/ili `litespeed`.
3. **Film „Fokerovi – Stiže snajka“ (TMDb 1400336), ako ga nema na sajtu.** Admin nema dugme za dodavanje filma po TMDb ID-ju;
   filmovi nastaju samo kroz postojeću AJAX akciju `save_movie` (istu koju koristi anketa). Koraci:
   a) proveri Filmovi → pretraga „Fokerovi“ (ili „Focker“);
   b) ako ga nema, otvori naslovnu sajta, F12 → Console, i pokreni
   `fetch(pzfilm_globals.ajaxurl,{method:'POST',body:new URLSearchParams({action:'save_movie',tmdb_id:'1400336',nonce:pzfilm_globals.nonce})}).then(r=>r.json()).then(console.log)`;
   odgovor `success: true` i `post_url` (lokalno je tako napravljen `/single-movie/fokerovi-stize-snajka/`);
   c) u adminu na tom filmu popuni „Bioskopska premijera“ (od 25.11.2026., distributer, kratak opis) ili preko REST-a (korak 4).
4. **Popunjavanje polja preko REST-a (Claude u pregledaču, prijavljen kao admin).** Na bilo kojoj stranici sajta, u Console:
   `fetch('/wp-admin/admin-ajax.php?action=rest-nonce').then(r=>r.text()).then(n=>fetch('/wp-json/wp/v2/movies/<ID>',{method:'POST',headers:{'Content-Type':'application/json','X-WP-Nonce':n},body:JSON.stringify({meta:{pz_cinema_from:'2026-11-25',pz_cinema_distributor:'…',pz_cinema_blurb:'…'}})})).then(r=>r.json()).then(d=>console.log(d.meta))`
   Datum je `GGGG-MM-DD`; neispravan datum se upisuje kao prazan, opis se seče na 220 znakova. Posle upisa keš naslovne se čisti sam.
5. **Boje postera (posle 30–60 min, posle prvih poseta).** SSH: `wp option get pzfilm_poster_color_queue --format=count` treba da
   pada ka 0; `wp cron event list --hook=pzfilm_poster_color_batch` postoji dok red nije prazan. Kad red bude prazan, još jednom
   WP Rocket → Očisti keš (kategorije iz keša dobijaju boje). Bez SSH-a: otvori `/category/akcioni/` – sjaj oko kartica treba
   da bude u boji postera (npr. Matriks zeleno, Početak plavo, Top Gan narandžasto), ne svuda zelen.
6. Naslovna: tačno jedan `<h1>`, canonical `https://preporukazafilm.com/`; sekcija „Filmske premijere“ sa filmom; klik na
   „Pogledaj trejler“ otvara stranicu filma sa otvorenim trejlerom (`#trejler`). GA4 → DebugView: `cta_click` sa
   `placement: home_premijere` i `cta_type` kartica / procitaj / trejler.

**Vraćanje:** otpakuj backup teme, purge keša. Meta polja `pz_cinema_*`, theme_mod `pz_prem_partner_*` i opcija
`pzfilm_premieres_last_purge` ne smetaju staroj temi; zakazani `pzfilm_premieres_daily` se briše pri promeni teme, a sa
starom temom (ista tema, stariji kod) ostaje bez handlera i ne radi ništa.

---

# Deploy – paket v4.12.1 (prethodna runda)

**Koristi se SAMO `preporuka-za-film.v4.12.1-full.zip`** (Desktop) – grana `feature/seo-v4.12.1`, tag `release-v4.12.1`.
Paket sadrži sve iz v4.12 (i sve ranije), pa ide i ako v4.12 još nije postavljen. Ako v4.12 nije postavljen, važe i sve
napomene iz odeljka v4.12 ispod (paket zamenjuje Pavlove ručne CSS izmene).

## Šta je novo u v4.12.1

- Sekcija „Koji glumac ti je draži?“ na stranici glumca usklađena sa referencom `KojiGlumacDrazi.html` (klase `.pz-duel`, `.pz-actor`).
- Pozadina je fotografija sedišta: `resources/images/photos/pzf-sedista-1200.webp` i `pzf-sedista-800.webp` (lazy, srcset, prazan alt).
- Fotografija reflektora iz v4.12 (`pzf-reflektori-*.webp`) i CSS snopovi/šum su izbačeni. Ako je na serveru ostao folder
  `public/images/photos/` sa starim fajlovima, `pzf-reflektori-*` se mogu obrisati (ništa ih ne koristi).
- Glasanje, čuvanje glasova, URL-ovi, schema i `og:image` (slika 1200×630) se ne menjaju. Stranica filma je ista.

## Posle postavljanja

1. Obriši keš (plugin za keš i CDN/Cloudflare ako postoji), da se učita nov `app.*.css` i `app.*.js`.
2. Otvori jednog glumca sa sekcijom glasanja: vidi se fotografija sedišta, dve kartice, zeleni krug „ILI“.
3. Klikni „Izaberi“: oznaka „Tvoj izbor“, procenti, red „Glasalo je N posetilaca.“.
4. Otvori jedan film: „Koji film bi radije gledao?“ izgleda kao pre.

---

# Deploy – paket v4.12 (prethodna runda)

**Ide POSLE v4.10.1 (na live-u od 16.11.2026. oko 01:00). Koristi se SAMO `preporuka-za-film.v4.12-full.zip`** (Desktop) – grana `feature/seo-v4.12`, tag `release-v4.12`. Paket sadrži sve od bezbednosne zakrpe do v4.12.

## Važno: paket zamenjuje Pavlove ručne CSS izmene

Posle deploy-a v4.10.1 Pavle je direktno u CSS fajl teme na serveru dodao pravila za `.sm-versus-holder`, `.sm-versus-card-poster`,
`figure` / `figcaption` / `figure img` u postu i `.sm-watch-card { display: none !important }`. Zip prepisuje taj fajl (novi CSS ima nov naziv
sa hash-om), a ista pravila su sada u izvornom kodu:

| Ručna izmena na live-u | Gde je sada |
|---|---|
| `.sm-versus-section .sm-versus-holder { margin: 0 auto }` | `resources/styles/pages/single-movie.css` (izvorno pravilo) |
| `.sm-versus-card-poster { object-fit: contain; border: none }` | `single-movie.css` (izvorno pravilo) |
| `figure { width: 100% !important }`, `figure img { max-width: 100%; height: auto }` | filter `img_caption_shortcode_width` (functions.php) + `pz-v412.css`, bez `!important` |
| `figcaption { display: none }` | `pz-v412.css`, samo u tekstu posta |
| `.sm-watch-card { display: none !important }` | kartica se više ne ispisuje u HTML-u (`sm-hero-section.blade.php`) |

**Provera da se ništa nije vratilo na staro** (posle purge-a keša):
1. Stranica filma, sekcija „Koji film bi radije gledao?“: centrirana, posteri nisu razvučeni, bez ivice.
2. Stranica filma, hero: NEMA kartice „Gde gledati“ ispod dugmadi; dugme „Gde gledati“ otvara prozor sa zastavicama i JustWatch atribucijom (desktop i telefon).
3. Post sa potpisom slike (npr. `/2026/11/03/igre-gladi-redosled-filmova/`, `/2026/10/20/najbolji-ljubavni-filmovi-2026-top-10/`): slika ne izlazi iz kolone ni na telefonu, potpis se ne vidi. View-source: `<figure … class="wp-caption alignnone">` bez `style="width: …"`.
4. Verity post (`/2026/09/29/verity-film-sve-sto-znamo-pre-premijere/`): 5 slika u koloni, bez razvlačenja.
5. U CSS fajlu na serveru više nema Pavlovih ručnih pravila (fajl je novi; stari se ne koristi).

## Šta ovaj deploy traži

| Stavka | Šta uraditi |
|---|---|
| Baza | ništa – nema novih tabela ni opcija |
| Fotografije glumaca | ništa – slika je spoljni TMDb URL (kao poster filma), nema preuzimanja ni WP-CLI posla; važi odmah za sve glumce sa fotografijom |
| Keš | obavezno: WP Rocket → Očisti keš, pa LiteSpeed Cache → Purge All (ako plugin nije aktivan: cPanel → LiteSpeed Web Cache Manager → Flush) |
| Search Console | po želji: zatraži indeksiranje za 3–5 glumaca (nova slika u schemi) |

## Redosled

1. Backup teme (zip foldera sa live-a). Baza se ne menja, ali backup ne škodi.
2. cPanel → File Manager → Upload `preporuka-za-film.v4.12-full.zip` → Extract u `wp-content/themes/preporuka-za-film/` (prepiši). `.env` se ne dira.
3. Purge keša (WP Rocket, pa LiteSpeed).
4. Provera „da se ništa nije vratilo“ (gore) i tabela ispod.

| URL | Šta gledati |
|---|---|
| `/glumac/jason-statham-976/` | view-source: jedan `og:image` (slika za deljenje 1200×630), `twitter:card` = `summary_large_image`, jedan JSON-LD blok sa `"primaryImageOfPage"` i `ImageObject` `#primaryimage`; portret u vrhu ima `srcset` i `fetchpriority="high"` |
| glumac bez fotografije | nema `#primaryimage`, `og:image` = podrazumevana slika sajta |
| `/glumac/tom-hardy-2524/` | „Na našim listama i recenzijama“ bez `&#8211;`; „Koji glumac ti je draži?“ nov izgled sa reflektorima, „ILI“ između, „N zajedničkih filmova“; posle glasanja „Tvoj izbor“ i „Glasalo je N posetilaca“ |
| `/single-movie/<film>/` | „Koji film bi radije gledao?“ isto kao pre; GA4 DebugView: klik na „Gde gledati“ → `watch_open` sa `placement` = `film_hero` |

**Vraćanje:** otpakuj backup teme preko foldera, purge keša. (Tada se vraćaju i problemi koje su Pavlove ručne izmene krile – ručne izmene bi trebalo ponovo dodati.)

---

# (arhiva) Deploy – paket v4.10.1 (v4.9 + v4.10 + v4.10.1)

**Ovaj deploy ide POSLE v4.8 (v4.8-full je već na live-u). Koristi se SAMO `preporuka-za-film.v4.10.1-full.zip`** – sadrži sve od bezbednosne zakrpe do v4.10.1 (i v4.9 i v4.10). Svi stariji paketi (`v3-*`, `v3.1-*`, `v4-full`, `v4.2-full`, `v4.3-full`, `v4.4-full`, `v4.5-full`, `v4.6-full`, `v4.7-full`, `v4.8-full`, `v4.10-full`) su zastareli za ovaj deploy – ne koristiti ih. Paket sadrži sve: bezbednost (tačka 0), B1–B3, v3.1, v4, v4.1–v4.10.

| Zip | Grana / tag |
|---|---|
| `preporuka-za-film.v4.10.1-full.zip` (Desktop) | `feature/seo-v4.10.1` / `release-v4.10.1` (sadrži `release-v4.10` i `release-v4.9`) |

## Šta ovaj deploy traži (sažetak)

| Stavka | Šta uraditi | Napomena |
|---|---|---|
| Tabela `{prefix}pzfilm_pf_results` | ništa ručno | Pravi se sama jednom pri prvom učitavanju posle upload-a (provera preko opcije `pzfilm_pf_results_version` = 1.0.0, ne pravi se ponovo). Provera: phpMyAdmin, tabela postoji. |
| Kolačić `pz_pid` | ništa ručno | Postavlja ga samo AJAX poziv kad posetilac pokrene Pogodi film (HttpOnly, 1 godina). Stranice ga ne postavljaju, pa keš stranica (WP Rocket, LiteSpeed) radi kao do sada; ne dodavati ga u izuzetke keša. AJAX (admin-ajax.php) se ionako ne kešira. |
| Uvoz tekstova glumaca | samo ako NIJE urađen sa v4.8 | Korak 4 ispod (dry-run, pa upis). Ako je urađen sa v4.8, preskoči. |
| `PZ_TMDB_TOKEN` | samo ako nije već u wp-config.php | Korak 2. |
| Keš | obavezno posle upload-a | WP Rocket → Očisti keš, LiteSpeed → Purge All (korak 5). Novi CSS/JS imaju nove nazive fajlova (hash), pa stari keš ne smeta, ali HTML stranica mora da se osveži. |
| Keš top 100 glumaca | preporučeno | Korak 6 – posle osvežavanja keša glumaca „Zanimanje“ dobija i scenario/produkciju, a brojke i žanr se računaju po novim pravilima. |
| Moderacija imena | po potrebi | Alati → Liste najboljih (igre): brisanje pojedinačnog upisa. |

## Baza (v4.9)

Nova tabela `{prefix}pzfilm_pf_results` (liste najboljih za Pogodi film: dnevna, nedeljna, niz po žanru) pravi se SAMA pri prvom
učitavanju sajta posle upload-a (opcija `pzfilm_pf_results_version` = 1.0.0). Postojeća tabela `pzfilm_game_scores` se ne menja
(kviz i Više ili manje je i dalje koriste; stara lista „Pogodi film“ u njoj ostaje, ali se više ne prikazuje). Ništa se ne briše.
Novi kolačić `pz_pid` (anonimni ID igrača, HttpOnly, 1 godina) služi samo da se na listu upiše prva igra dana.

## Konačan redosled

1. **Backup teme i baze.** Preuzmi ceo folder `wp-content/themes/preporuka-za-film` sa live-a (zip) i izvezi bazu (cPanel → phpMyAdmin → Export, ili backup alat hostinga). Bez ovoga ne kreći.
2. **`PZ_TMDB_TOKEN` u `wp-config.php`.** Iznad `/* That's all, stop editing! */` dodaj (ako već nije): `define( 'PZ_TMDB_TOKEN', '...' );` – novi TMDb token (stari je bio u JS bundle-u; rotirati ga na themoviedb.org).
3. **Upload paketa.** cPanel → File Manager → Upload `v4.10.1-full.zip` → Extract u `wp-content/themes/preporuka-za-film/` (prepiši postojeće). `.env` se ne dira (nije u zip-u).
4. **Uvoz tekstova glumaca.** Alati → PZ SEO alati → „3. Uvoz srpskih tekstova“ → `data/glumci-sr-top100.json` (iz teme) → **Pregled (dry-run)** → mora pisati „ukupno 100, sa greškom 0“ → **Upiši poslednji pregledani fajl**. (WP-CLI: `wp pz import-sr wp-content/themes/preporuka-za-film/data/glumci-sr-top100.json`, pa isto sa `--yes`.) Provera: `/glumac/jason-statham-976/` – „NA SRPSKOM Džejson Stejtam“, srpska biografija.
5. **Purge keša.** WP Rocket → Očisti keš, pa LiteSpeed Cache → Purge All (ako plugin nije aktivan: cPanel → LiteSpeed Web Cache Manager → Flush).
6. **Keš top 100 glumaca.** Alati → PZ SEO alati → „4. Keš glumaca“ → **Popuni keš za glumce iz CSV-a**.
7. **Provera 10 URL-ova** (tabela ispod). Ako nešto ne valja → korak 8.
8. **Vraćanje u jednom koraku** (samo ako treba) – vidi dole.

**Posle uspešne provere (nije hitno, ništa se ne briše):** PZ SEO alati → „1. Dopuna filmova“ → Pokreni; „2. Na našim listama“ → Indeksiraj sve postove; „Gde gledati – nedeljno“ uključeno. Search Console: zatraži indeksiranje za /blog/, 2–3 kategorije i 5 glumaca. Duplikati i naslovi na drugom pismu: alati u `tools/` (v4.4).

**U adminu posle deploy-a (Claude u pregledaču):** Članci (Posts) → Kategorije → „LJubavni“ (ID 13 lokalno) → naziv „Ljubavni“, slug `ljubavni` ostaje. Stranica `/kako-biramo-filmove/` se objavljuje tek posle Pavlovog odobrenja; link u futeru se tada sam pojavi. Fotografije autora: Korisnici → Pavle Pesic / Luka Lazarevic → „Fotografija autora“.

**Ne stavljati na noindex:** stranicu „Single Movie“ (ID 16 na live-u) – vidi nalaz u DNEVNIK-IZMENA (v4.4); a pogotovo Yoast → Tipovi sadržaja → Filmovi.

**Traka:** pozadina „filmska traka“ (varijanta A, Pavle izabrao u v4.7); „Nastavi“ zelena boja sajta, bela slova.

**Za ovaj deploy (posle v4.8) su dovoljni koraci 1, 3, 5 i 7** – token i uvoz tekstova glumaca su već urađeni sa v4.8.
Tabela `pzfilm_pf_results` se pravi sama (vidi „Baza (v4.9)“).

## Provera posle deploy-a (10 URL-ova)

U view-source za svaki: tačno jedan `<title>`, jedan `<h1>`, jedan `rel="canonical"`, jedan `og:title`.

| # | URL | Šta gledati |
|---|---|---|
| 1 | `/` | radi kao pre; futer: slika iza celog futera (i iza „Najbrža besplatna preporuka za film“), TMDB logo levo i tekst desno; u zaglavlju NEMA dugmeta „Brza preporuka“ (meni „Preporuke“ → „Brza preporuka“ postoji); fontovi i slike se učitavaju (Network: nema 404 za /fonts/) |
| 2 | `/blog/` | H1 „Top liste i recenzije filmova“; traka „Ne znaš šta da gledaš?“; filter „Kategorija“ / „Sve kategorije“; kartice „7. aprila 2026.“ i „6 min čitanja“ (bez kose crte), oznaka Top liste / Recenzije / Vesti prema stvarnoj kategoriji posta |
| 3 | `/category/blog/recenzije/` | H1 „Recenzije filmova“; `/page/2/` ima svoj canonical |
| 4 | `/category/komedija/` | H1 „Najbolje komedije“; traka: čipovi uz desnu ivicu, klik na čip → čipovi se pomere ulevo, pojave se „Poništi“ i „Nastavi“ (bela slova) → „Nastavi“ vodi na `/anketa/?zanr=komedija&izvor=kategorija_vrh&p1=…` (anketa od 2. pitanja); strana 2 i „Sortiraj po“ učitavaju stranicu iznova |
| 5 | `/category/horor/` | H1 „Najbolji horor filmovi“, breadcrumb „Horor filmovi“, blok „Naši blogovi o horor filmovima“ (3 kartice u redu, strelice tek od 4 posta, izvod u dva reda), poredak „Najbolje ocenjeni“; `/category/ljubavni/` piše „Ljubavni“ (ne „LJubavni“) |
| 6 | jedna top lista (npr. „Najbolji trileri 2026“) | potpis u JEDNOM redu na desktopu: krug + ime, jedan datum („Ažurirano 18. maja 2026.“ ili datum objave), „N min čitanja“, deljenje desno; u view-source i dalje `article:modified_time` i oba datuma u JSON-LD; traka u sredini teksta; na kraju blok „Zaigraj filmsku igru“ sa dugmićima „Pogodi film dana #N“ (zeleno) i „Igraj Više ili manje“ (narandžasto), bez „Brze preporuke“ |
| 7 | `/author/luka_seo/` | H1 = ime, krug sa inicijalima „LL“ (dok nema fotografije); `/author/adminfilm/` vraća 404 |
| 8 | `/single-movie/<film>/` | traka u hero delu (bez linka „nešto slično“); Trejler / Gde gledati (popup se zatvara) / Da li je za mene?; na dnu „Brza preporuka“ + „Više ili manje“ |
| 9 | `/glumac/halle-berry-4587/` | novi dizajn, srpski tekst; deljenje linka pokazuje sliku 1200×630; posle filmografije red „Voliš filmove sa Hali Beri?“ |
| 10 | `/pogodi-film/` i `/pogodi-film/?zanr=horor` | dnevna zagonetka + „Igraj po žanru“; canonical `/pogodi-film/`; posle igre „Podeli rezultat“; ispod igre NEMA „Kako se igra“ (isto na /filmski-kviz/, /vise-manje/, /anketa/); u anketi nema teksta „Pitanje 1 od 6“ |

**v4.9 / v4.10 – dodatno:** obaveštenje iznad zaglavlja (✕ zatvara, posle osvežavanja ne vraća se); traka „Ne znaš šta da gledaš?“ kao filmska traka; na filmu kartica „Gde gledati“ sa zastavicom i prozor sa zastavicama i brojem opcija; na dnu filma fotografija publike; na kraju posta i glumca „Zaigraj filmsku igru“ sa fotografijom projektora; `/pogodi-film/`: tajmer 15 s, liste „Danas“ i „Ove nedelje“, okvir „Kako se igra“ sa fotografijom sale samo na početnom ekranu; `/glumac/halle-berry-4587/`: „Glumica i rediteljka“, isti broj filmova u „Karijera u brojkama“ i na dugmetu filmografije, žanr Drama.

Dodatno: `/sitemap_index.xml` i `/robots.txt` kao pre deploy-a; nijedan stari URL ne preusmerava; GA4 → DebugView: `cta_view`, `cta_click`, `game_start`, `game_complete`, `game_share`, `anketa_result_click`.

**PageSpeed posle deploy-a:** /category/akcioni/ i /single-movie/verity/ (mobilni). Network: font `Unbounded-latin.*.woff2` oko 58 KB (ne 259 KB), nema `global-styles` u `<head>`. CrUX (stvarni korisnici) se osvežava 28 dana.

## Vraćanje (jedan korak)

Otpakuj backup teme iz koraka 1 preko foldera teme, pa očisti WP Rocket i LiteSpeed keš. Podaci upisani u bazu (`pz_*` meta, opcije `pzfilm_*`, transienti `pzfilm_guess_*`) ne smetaju staroj temi. (Opciono: PZ SEO alati → „Gde gledati – nedeljno“ → Isključi pre vraćanja.)

Git: tag `release-v4.10.1` (grana `feature/seo-v4.10.1`); prethodni tagovi `release-v4.10`, `release-v4.9`, `release-v4.8`, `release-v4.7`, `release-v4.6`, `release-v4.5`, `release-v4.4`, `release-v4.3`, `release-2026-11-14-v4`, `release-2026-11-14-seo-v3`.
