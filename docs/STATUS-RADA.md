# Status rada – dokle smo stigli

Poslednje ažuriranje: 3. decembar 2026. Detalji po izmenama su u `DNEVNIK-IZMENA.md`, deploy u `DEPLOY.md`,
tehničke beleške u `PROJECT-OVERVIEW.md`, izvori slika u `IMAGE-CREDITS.md`.

## Gde smo sada

| | |
|---|---|
| Poslednja završena runda | **v4.15** (do 3 žanra po filmu + glavni žanr; alat PZ SEO alati → 6; lokalno svih 155 filmova obrađeno) – čeka postavljanje na live i prelaz filmova u paketima. Pre toga: **v4.14.6** (linkovi klijenta po mestima bez našeg UTM-a, „Ceo praznični program“ u sekciji na naslovnoj, „Naziv na kanalu“, potvrđeni termini; grana `feature/seo-v4.14`, tag `release-v4.14.6`) – čeka Pavlovo odobrenje, pa odmah na live (kampanja traje) |
| Paket za sledeći deploy | `C:\Users\Pavle\Desktop\preporuka-za-film.v4.15.4-full.zip` (v4.15 + glavni žanr prvi na listi kategorije + ručni glavni žanr se prenosi na kartice + brojač; v4.15.1 NE postavljati). Raniji: `preporuka-za-film.v4.14.7-full.zip` (v4.14.5 + v4.14.6 + v4.14.7); posle postavljanja tri linka u Prilagodi, ponovni uvoz termina, keš (`DEPLOY.md`, vrh) |
| Na live-u | **v4.14.5-full** (1.12.2026): kampanja Viasat Kino aktivna (Prilagodi popunjen, termini uvezeni, baneri v1/v2) + plugin „PZ Dodaj film“ |
| Push na GitHub | grana `feature/seo-v4.15` i tagovi `release-v4.15`, `release-v4.15.1`, `release-v4.15.2`, `release-v4.15.3`, `release-v4.15.4` na `origin` (3.12.2026); ranije `feature/seo-v4.14` sa `release-v4.14.6/7`; `main` nije diran |
| Sledeći korak | v4.14.6 je postavljen na live (2.12.2026); postaviti v4.14.7 (naslov u jednom redu), upisati tri linka u Prilagodi (polja su na live-u, 13:24 bila prazna) i proveriti live; izveštaj za klijenta po `kampanja-viasatkino-dec2026.md` (odeljak „Izveštaj za klijenta“) |

## Runde (najnovija na vrhu)

| Runda | Tag | Ukratko |
|---|---|---|
| v4.15.4 | `release-v4.15.4` | Ručni glavni žanr u editoru (Yoast „Primarna kategorija“) se posle čuvanja prenosi i na oznaku žanra na karticama (`genres`) |
| v4.15.3 | `release-v4.15.3` | Lista kategorije: prvo filmovi kojima je to glavni žanr, pa ostali (Forest Gamp više nije 1. u „Ljubavni“); film i dalje u svim žanrovima |
| v4.15.2 | `release-v4.15.2` | Lista kategorije opet kao TMDB (svi žanrovi filma) – Pavlova odluka 3.12.; v4.15.1 nije postavljan; ostaje popravka brojača |
| v4.15.1 | `release-v4.15.1` | Lista kategorije i Pogodi film po žanru: film samo u glavnom žanru (Pavlova odluka 3.12.: Gospodar prstenova samo u Avanturističkim); brojač „čeka“ |
| v4.15 | `release-v4.15` | Žanrovi: do 3 kategorije po filmu sa TMDB-a + glavni žanr (pravilo u `movie-genres.php`), Yoast primarna kategorija; hero, schema, igre, anketa, premijere koriste glavni; alat za postojeće filmove (PZ SEO alati → 6 / `wp pz genres`) sa pregledom i vraćanjem paketa |
| v4.14.7 | `release-v4.14.7` | Naslov sekcije Viasat Kino `max-width` 820 → 900 px (jedan red na desktopu) |
| v4.14.6 | `release-v4.14.6` | Kampanja: linkovi klijenta po mestima (naslovna, baner, Gde gledati) tačno kako su poslati, bez našeg UTM-a; tekstualni link „Ceo praznični program“ (GA4 `program`); polje „Naziv na kanalu“ (Istrebljivač 2); potvrđeni termini (Krampus i 7.1., Elizijum 23:50). U zadatku nazvano „v4.14.3“ (tag već postojao) |
| v4.14.5 | `release-v4.14.5` | Kampanja: „Na TV-u“ (Viasat Kino, termini, „Sponzorisano“, dugme) u prozoru „Gde gledati“ na filmu, GA4 `film_tv`; sekcija na naslovnoj bez crvene tačke i nanosa snega, veći naziv/logo sponzora |
| v4.14.4 | `release-v4.14.4` | „Filmske premijere“ za 2+ filmova bez karusela: 2 filma = dve manje ulaznice; 3–5 = ulaznica za prvi film + „Takođe na repertoaru“ (manje ulaznice sa odsečkom, raspored po širini kartice – container query); telefon jedno ispod drugog. 1 film bez izmena. Stari red kartica: `home-premijere-red-arhiva.blade.php` (ne učitava se). CSS `pz-v414-repertoar.css` |
| v4.14.3 | `release-v4.14.3` | Dva banera Viasat Kina (v1, v2) u nasumičnoj rotaciji, nikad svi isti na strani; GA4 `creative` v1/v2 i `slot`, `cta_view` po mestu |
| v4.14.2 | `release-v4.14.2` | Sekcija Viasat Kino: sitne pahuljice uz tačkice, nanos snega na dnu (najviše 26 px) |
| v4.14.1 | `release-v4.14.1` | Kampanja: sekcija Viasat Kino zasebno na mestu 2 naslovne (TV vodič, sneg, pulsiranje, hover, dugme sponzora), baner na kategoriji sa zlatnim okvirom, sjajem koji pulsira i dugmetom; animacije tek kad blok uđe u ekran |
| v4.14 kampanja | `release-v4.14` | Kampanja Viasat Kino: TV red u „Filmske premijere“ (`pz_tv_*`, uvoz termina), sponzor žanra „akcioni“ (baner 226×338 na svim mestima, bez AdSense-a), oznaka sponzorisanog posta + `rel=sponsored`, no-cache za Public Post Preview, GA4 `home_tv` / `zanr_sponzor` + `campaign` |
| v4.14 | `release-v4.14-ulaznica` | Istaknuta kartica „Filmske premijere“ kao premijerna ulaznica (pozadina filma, nakrivljen poster, odsečak sa datumom, odbrojavanjem i distributerom); polja Link i Logo distributera |
| v4.13 | `release-v4.13` | Plugin „PZ Dodaj film“ (TMDb ID/link/naslov → film u bazi, zaseban zip); sjaj kartica filma u boji postera + blago uvećanje na hover; hover efekat (traka „O filmu →“, prsten, senka ostalih) na naslovnoj za premijere i kategorije; „Filmske premijere“ na naslovnoj (0 filmova bez sekcije, 1 istaknuta kartica, 2–5 red); meta box „Bioskopska premijera“ + REST (`pz_cinema_*`); partner u Customizer-u; WP-Cron 00:05 čisti keš naslovne (WP Rocket, LiteSpeed); GA4 `cta_click` `home_premijere`; „Pogledaj trejler“ → `#trejler` otvara trejler na filmu |
| v4.12 | `release-v4.12` | Pavlove ručne CSS izmene u izvornom kodu; fotografija glumca kao featured image (spoljni TMDb URL, Yoast `#primaryimage`); `&#8211;` u naslovima ispravljen; slike sa potpisom u postu ne izlaze iz kolone; „Koji glumac ti je draži?“ nov izgled sa reflektorima; „Gde gledati“ samo kao prozor + GA4 `watch_open` |
| v4.12.1 | `release-v4.12.1` | „Koji glumac ti je draži?“ usklađen sa referencom KojiGlumacDrazi.html: fotografija sedišta (Jacob Mejicanos) umesto reflektora, jedan preliv, kartice 3:4 contain, zeleni „ILI“, stanje posle glasanja po referenci |
| v4.10.1 | `release-v4.10.1` | Traka se raspoređuje po širini trake (container query), čipovi se ne seku od 600 px naviše; traka na telefonu 166 px, Nastavi na kraju reda čipova; Pogodi film: panel samo odmah posle igre, naslov filma se ne čuva, panel preko cele širine, lista do 10 mesta, imena max 20 znakova bez linkova, brisanje upisa u adminu (Alati → Liste najboljih (igre)); Više ili manje: panel preko tamne pozadine iznad reklame; glumac: pločica „Na našem sajtu“ |
| v4.10 | `release-v4.10` | Vizuelni redizajn po Design predlozima (`C:\Users\Pavle\Downloads\pzf-dizajn-v410\`): blok „Zaigraj filmsku igru“ (projektor) na kraju posta i glumca, panel posle igre sa pločicama, okvir igre (sala), dno filma (publika), obaveštenje, traka kao filmska traka, Gde gledati sa zastavicama i brojem opcija, glumac Ukratko i Karijera u brojkama (rolna), ispravka broja filmova i najčešćeg žanra |
| v4.9 | `release-v4.9` | Igre: okvir „Kako se igra“ samo na početnom ekranu, panel posle igre, Pogodi film tajmer 15 s + bodovi na serveru + dnevna/nedeljna lista (tabela `pzfilm_pf_results`, kolačić `pz_pid`), niz po žanru (3 života), korak sa žanrom na Točku i Ili-Ili, 12 novih filmova u kvizu (NOVO), obaveštenje iznad zaglavlja (do 15.12.2026) |
| v4.8 | `release-v4.8` | Igre bez „Kako se igra“, anketa bez „Pitanje X od 6“, slika futera 438→15 KB, potpis autora u jednom redu, datumi „7. aprila 2026.“ i „N min čitanja“ svuda, završni blok posta, „Naši blogovi o …“ 3 kartice, prava oznaka Top liste/Recenzije/Vesti |
| v4.7 | `release-v4.7` | Pozadine sekcija iz v4.6 povučene, traka varijanta A, „Nastavi“ zelena sa belim slovima, TMDB red u futeru |
| v4.6 | `release-v4.6` | Unbounded font 259→58 KB (subset) + rezervni font bez pomeranja, gtag vraćen, block CSS samo gde treba, nazivi žanrova iz jedne mape, „LJubavni“ normalizacija, dve tačke uklonjene, autori (inicijali, fotografija, 404 bez postova), link „Kako biramo filmove“ |
| v4.5 | `release-v4.5` | Traka (tri zone), dugme u zaglavlju isključeno, bez „:“ i „·“, „Naši blogovi o …“, rezervni predlog ankete, brzina (slike, LCP, srcset) |
| v4.4 | `release-v4.4` | v4.1 tačke: uvoz tekstova glumaca, gramatički H1 kategorija, provera /single-movie/, duplikati, nazivi na drugom pismu |
| v4.3 | `release-v4.3` | Brza preporuka (trake, završni blok, GA4), v4.2 ostatak |
| v4.2 / v4 / v3.1 | `release-2026-11-14-v4`, `release-2026-11-14-seo-v3` | Kategorije, igre, blog arhive, autori, glumci, bezbednost (tačka 0, TMDB token) |

## Brzina

v4.13 (lokalno, mobilni, medijana 3, pre → posle): naslovna 92 → 92 (sa 4 filma), kategorija 96 → 96 (sjaj u boji postera). CLS 0,004 i pre i posle (hero traka, ne nova sekcija).

v4.12 (lokalno, produkcioni build, mobilni, medijana 3, pre → posle): glumac 91 → 91, film 80 → 89 (veliki šum), post 96 → 95. CLS ≤ 0,029.

### Poslednje puno merenje (v4.8, mobilni Lighthouse, sa reklamama, medijana 3)

Početna 92, kategorija 96, film 89, post 96, glumac 92, anketa 92, blog 94. CLS svuda ≤ 0,032.
v4.9, v4.10 i v4.10.1 nisu mereni (Pavle: rezultati su dobri, ne meri se više).

## Čeka odluku / otvoreno

- v4.15 žanrovi na live-u: prelaz završen 3.12.2026 19:30 (2560 filmova, 398 promena glavnog žanra, 2 filma nisu na TMDB-u, npr. #3141).
  Paket v4.15.1 se NE postavlja; sledeći je `preporuka-za-film.v4.15.4-full.zip` + keš. Zatim ručno: Forest Gamp → glavni Drama.
- Žanrovi – 3.12.2026: film u svim svojim žanrovima (kao TMDB), a na listi kategorije prvo oni kojima je to glavni žanr (v4.15.3,
  posle Pavlove primedbe: Forest Gamp 1. u „Ljubavni“). Opcija za kasnije: vizuelni razdelnik „Imaju i elemente žanra“ između grupa
  (treba CSS za nepun red). Ako i dalje smeta: samo glavni žanr u listi (`pzfilm_primary_genre_meta_query()`, kao v4.15.1).
- Žanrovi – TMDB API nema „glavni žanr“ (samo lista `genres`, redosled unosa); IMDb/OMDb/Wikidata takođe ne. Sporne filmove (npr. Forest
  Gamp: TMDB Komedija → IMDb Drama) ispravlja Pavle ručno: editor filma → Kategorije → „Make primary“ (Yoast) na željenom žanru → Ažuriraj.
- Žanrovi – posle prelaza na live-u proći listu 398 promena glavnog žanra (PZ SEO alati → 6) i ručno ispraviti sporne (Yoast „Primarna
  kategorija“); 2 filma nisu na TMDB-u (npr. #3141) – proveriti da li su ispravno uvezeni. Pravilo glavnog žanra je
  namerno uzdržano; sporni lokalni primeri: Bekstvo iz Šošenka i Kum → Krimi (IMDb: Drama), Poslednji akcioni heroj → Fantastika (TMDB prvi).
  Glavni žanr pojedinačnog filma se menja ručno u editoru (Yoast „Primarna kategorija“). „Ona“ (2013) na live-u proveriti – možda uvezen pogrešan film.

- Kampanja: linkovi i termini stigli 2.12.2026 (v4.14.6). I dalje fale logo `logo-viasat-kino.png` (do tada naziv kao tekst) i Instagram nalog.
  Varijante banera 1–4 nisu stigle (rotacija v1/v2 radi).
- Kampanja (v4.14.6, Pavlova odluka): termin Krampusa 7.1.2027 se vidi i na sajtu dok traje TV period (do 4.1.): u „Gde gledati“ kao drugi termin
  (do 23.12.), pa kao jedini (24.12.–4.1.); na naslovnoj se Krampus vraća u TV red oko 3.1. sa „Čet 7. jan. u 23:35“.
  Ako treba da se vidi samo u sponzorisanom tekstu: termini posle „Datum do“ se ne prikazuju (mala izmena u `pzfilm_tv_item()` i `pzfilm_tv_watch_block()`).
- Kampanja: American Pie je na sajtu „Mangupi overavaju maturu“ (TMDb srpski naslov), klijent piše „Američka pita“ – promena naslova filma u adminu je Pavlova odluka (URL ostaje).
- Kampanja: plakati iz materijala se ne koriste u kartici (kartice koriste TMDb poster kao bioskopski red: 2:3, srcset); mogu u sponzorisani tekst.
- Lokalno: sponzorisani post „Šta gledati na Viasat Kinu za praznike“ (ID 31531, samo za lokalni pregled; obrisati posle odobrenja). Kategorija akcioni ima dva filma sa kineskim naslovom („功夫“, „醉拳二“) – vidi se na snimcima za klijenta; `tools/pz-nonlatin-titles.php`.
- Lokalno: `wp-content/mu-plugins/pz-test-datum.php` (lažni datum za pregled) i lokalni podaci kampanje ostaju dok Pavle ne odobri; posle obrisati mu-plugin.

- v4.14: logo distributera na live-u još nije izabran; logo i naziv se prikazuju zajedno (logo iznad naziva).
- v4.14 (Pavle): dugme na istaknutoj kartici je uvek „O filmu“ → blog post (Link ka tekstu); poster i naslov → stranica filma. U redu 2–5 filmova cela kartica i dalje vodi na Link ka tekstu (ako je upisan).
- v4.13: imena glumaca u redu „Komedija sa …“ su u instrumentalu iz srpskog imena (`pz_name_sr`) ako ga glumac ima, inače iz TMDb imena („Benom Stillerom“). Za Fokerove na live-u proveriti tekst posle upisa.
- v4.13: TMDb plakati su samo JPG (nema WebP na image.tmdb.org); srcset w185/w342/w500.

- v4.12: referentni dizajn `pzf-dizajn-v412/KojiGlumacDrazi.html` nije bio na disku – „Koji glumac ti je draži?“ je urađen po tekstu zadatka; uskladiti kad Pavle pošalje fajl.
- v4.12: og:image glumca ostaje slika za deljenje 1200×630 (sadrži fotografiju); ako Pavle hoće čist TMDb portret – jedna izmena u app.blade.php.
- Stranica filma: prazna traka procenata se vidi pre glasanja u „Koji film bi radije gledao?“ (postojeće stanje i na live-u; nije dirano jer stranica filma ostaje ista).

- Dva title-a u ručnoj SEO listi (app.blade.php) su gramatički loša: „Najbolji Triler Filmovi…“, „Najbolji Naucna Fantastika Filmovi…“ – Pavle šalje tekst u formatu Trenutno/Novo.
- „Nastavi“ i zeleno dugme su `--Green` sa belim slovima (kontrast 2,39:1) – Pavlova odluka, ostaje.
- Admin posle deploy-a (Claude u pregledaču): kategoriju „LJubavni“ preimenovati u „Ljubavni“ (slug ostaje); objaviti `/kako-biramo-filmove/` posle odobrenja; fotografije autora (Korisnici → Fotografija autora).
- Na live-u proveriti oznaku posta „Najbolji sci-fi filmovi“ (lokalno je samo u Vestima; Yoast primarna kategorija na live-u).
- v4.11 (najavljeno): affiliate linkovi u „Gde gledati“ – pločice već imaju `data-provider-id` i `data-country`.
- „Zanimanje“ glumca dobija scenario/produkciju tek posle osvežavanja keša glumaca sa TMDB-a (PZ SEO alati → Keš glumaca).
- WP Rocket „Delay JavaScript execution“ za AdSense – ne uključuje se.

## Lokalno okruženje (podsetnik)

- Sajt: `http://localhost/preporuka-za-film/index.php/<slug>/`
- Build: `yarn build` (dev server ugasiti pre merenja i paketa); paket: zip iz foldera teme sa standardnim `-x` izuzecima, kopija na Desktop.
- Test podaci koje sam pravio su obrisani (liste najboljih, privremeni keš blokova); lokalno fale neke slike u `uploads` (404 na postu – nije greška teme).
