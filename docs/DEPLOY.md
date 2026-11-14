# Deploy – jedan paket v4.5

Jedan paket, jedan deploy: bezbednost (tačka 0), B1–B3, v3.1, v4, v4.1 (urađen u v4.4), v4.2, v4.3, v4.4, v4.5.

| Zip | Grana / tag | Napomena |
|---|---|---|
| `preporuka-za-film.v4.5-full.zip` (Desktop) | `feature/seo-v4.5` / `release-v4.5` | Jedini paket. Ako je `v3.1-security.zip` već na live-u, ovaj ga samo nadograđuje. |

Svi stariji paketi (`v3-*`, `v3.1-*`, `v4-full`, `v4.2-full`, `v4.3-full`, `v4.4-full`) su zastareli – ne koristiti ih.

## Redosled

1. **Backup.** Preuzmi ceo folder `wp-content/themes/preporuka-za-film` sa live-a (zip) i izvezi bazu (cPanel → phpMyAdmin → Export, ili backup alat hostinga). Bez ovoga ne kreći.
2. **Token (pre upload-a).** U `wp-config.php`, iznad `/* That's all, stop editing! */`, dodaj (ako već nije):
   `define( 'PZ_TMDB_TOKEN', '...' );` – novi TMDb token (stari je bio u JS bundle-u; rotirati ga na themoviedb.org).
3. **Upload.** Otpakuj `v4.5-full.zip` preko teme (cPanel → File Manager → Upload → Extract u `wp-content/themes/preporuka-za-film/`, prepiši postojeće). `.env` se ne dira (nije u zip-u).
4. **Uvoz tekstova glumaca – prvi korak posle upload-a.** (Tekstovi su za pregled u `docs/pregled-tekstova-glumaca.md`.)
   - Admin: Alati → PZ SEO alati → „3. Uvoz srpskih tekstova“ → izaberi `data/glumci-sr-top100.json` (iz teme, preuzmi ga prvo na računar) → **Pregled (dry-run)** → mora pisati „ukupno 100, sa greškom 0“ → **Upiši poslednji pregledani fajl**.
   - Ili WP-CLI (cPanel → Terminal, u korenu sajta):
     `wp pz import-sr wp-content/themes/preporuka-za-film/data/glumci-sr-top100.json` (dry-run), pa isto sa `--yes`.
   - Uvoz upisuje i sakrivanje spornih podataka za 7 glumaca. Glumci kojih nema na sajtu se preskaču.
5. **Keš.** WP Rocket → Očisti keš, pa LiteSpeed Cache → Purge All (ako plugin nije aktivan: cPanel → LiteSpeed Web Cache Manager → Flush).
6. **Provera uvoza na live-u** (inkognito):
   - `/glumac/jason-statham-976/` – H1 „Jason Statham“, ispod „NA SRPSKOM Džejson Stejtam“; biografija počinje „Džejson Stejtam je engleski glumac…“; 4 zanimljivosti sa izvorom.
   - `/glumac/russell-crowe-934/` – „Rasel Krou“, srpska biografija i zanimljivosti.
   - `/glumac/halle-berry-4587/` – „Hali Beri“; u view-source JSON-LD `alternateName` sadrži „Hali Beri“ i „Hale Beri“.
7. **Alati → PZ SEO alati** (redom):
   1. „4. Keš glumaca“ → **Popuni keš za glumce iz CSV-a** (top 100).
   2. „1. Dopuna filmova“ → **Pokreni / nastavi** (u pozadini; Alati → Scheduled Actions, grupa `pzfilm`).
   3. „2. Na našim listama“ → **Indeksiraj sve postove** (potrebno za blok „Naše liste i recenzije“ na kategorijama).
   4. „Gde gledati – nedeljno“: status **uključeno**, zakazan sledeći prolaz.
8. **Provera 10 URL-ova** (lista ispod). Ako nešto ne valja → vraćanje.
9. **Posle provere (samo podaci, ništa se ne briše):**
   - Duplikati: `wp eval-file wp-content/themes/preporuka-za-film/tools/pz-suspicious-movies.php verify 200`; za potvrđene, u adminu filma polje „Duplikat filma – canonical“ = ID originala (npr. Južni Vetar 2: 619 → 618). Bez brisanja, bez 301, bez noindex-a.
   - Naslovi na drugom pismu: `wp eval-file wp-content/themes/preporuka-za-film/tools/pz-nonlatin-titles.php tmdb` (CSV u `wp-content/uploads/pz-reports/`).
   - Search Console: zatraži indeksiranje za /blog/, 2–3 kategorije i 5 glumaca.

**Ne stavljati na noindex:** stranicu „Single Movie“ (ID 16 na live-u) – vidi nalaz u DNEVNIK-IZMENA (v4.4); a pogotovo Yoast → Tipovi sadržaja → Filmovi, koji važi za sve filmove.

## Provera posle deploy-a (10 URL-ova)

U view-source za svaki: tačno jedan `<title>`, jedan `<h1>`, jedan `rel="canonical"`, jedan `og:title`.

| # | URL | Šta gledati |
|---|---|---|
| 1 | `/` | radi kao pre; u zaglavlju NEMA dugmeta „Brza preporuka“ (meni „Preporuke“ → „Brza preporuka“ postoji); fontovi i slike se učitavaju (Network: nema 404 za /fonts/) |
| 2 | `/blog/` | H1 „Top liste i recenzije filmova“; ispod podnaslova traka „Ne znaš šta da gledaš?“; kartice imaju sliku sa srcset |
| 3 | `/category/blog/recenzije/` | H1 „Recenzije filmova“; `/page/2/` ima svoj canonical |
| 4 | `/category/komedija/` | H1 „Najbolje komedije“; ispod traka „Ne znaš šta da gledaš?“ → klik na čip → „Nastavi“ vodi na `/anketa/?zanr=komedija&izvor=kategorija_vrh&p1=…` (anketa od 2. pitanja); strana 2 i „Sortiraj po“ učitavaju stranicu iznova |
| 5 | `/category/horor/` | H1 „Najbolji horor filmovi“, blok „Naši blogovi o horor filmovima“ (karusel kad ima više od 2 posta), poredak „Najbolje ocenjeni“ |
| 6 | jedna top lista (npr. „Najbolji trileri 2026“) | title bez „ – Kompletan Vodic“; potpis sa linkom ka autoru, „Ažurirano“; traka u sredini teksta; na kraju „Ne možeš da se odlučiš?“ + „Igraj Pogodi film dana #N“ |
| 7 | `/author/luka_seo/` | H1 = ime, title „… – autor na Preporuka za film“ |
| 8 | `/single-movie/<film>/` | traka u hero delu (bez linka „nešto slično“); Trejler / Gde gledati (popup se zatvara) / Da li je za mene?; na dnu „Brza preporuka“ + „Više ili manje“ |
| 9 | `/glumac/halle-berry-4587/` | novi dizajn, srpski tekst; deljenje linka pokazuje sliku 1200×630; posle filmografije red „Voliš filmove sa Hali Beri?“ |
| 10 | `/pogodi-film/` i `/pogodi-film/?zanr=horor` | dnevna zagonetka + „Igraj po žanru“; canonical `/pogodi-film/`; posle igre „Podeli rezultat“ |

Dodatno: `/sitemap_index.xml` i `/robots.txt` kao pre deploy-a; nijedan stari URL ne preusmerava; GA4 → DebugView: `cta_view`, `cta_click`, `game_start`, `game_complete`, `game_share`, `anketa_result_click`.

**PageSpeed posle deploy-a:** /category/akcioni/ i /single-movie/verity/ (mobilni). Očekivano (lokalno merenje): kategorija CLS oko 0,05 (bilo 0,26), LCP upola manji nego sada. CrUX (stvarni korisnici) se osvežava 28 dana.

## Vraćanje (jedan korak)

Otpakuj backup teme iz koraka 1 preko foldera teme, pa očisti WP Rocket i LiteSpeed keš. Podaci upisani u bazu (`pz_*` meta, opcije `pzfilm_*`, transienti `pzfilm_guess_*`) ne smetaju staroj temi. (Opciono: PZ SEO alati → „Gde gledati – nedeljno“ → Isključi pre vraćanja.)

Git: tag `release-v4.5` (grana `feature/seo-v4.5`); prethodni tagovi `release-v4.4`, `release-v4.3`, `release-2026-11-14-v4`, `release-2026-11-14-seo-v3`.
