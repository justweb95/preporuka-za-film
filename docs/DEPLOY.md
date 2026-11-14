# Deploy – jedan paket v4.3 (posle Pavlovog pregleda na lokalu)

> ⚠️ **PAKET NE SADRŽI v4.1.** Grana, commit-ovi i zip v4.1 ne postoje u ovom okruženju (tražene 15.11.2026:
> git grane/istorija, ~/, Desktop, Downloads). Tačke iz v4.1 koje nisu u ovom paketu: gramatika H1 kategorija
> („Najbolji komedija filmovi“), provera stranice /single-movie/, duplikati 535–537 i post 625, uvoz tekstova
> glumaca kao prvi korak. (Dupli H1 na igrama i CLS kategorije su rešeni u v4.3.)

Jedan paket sadrži sve: bezbednost (tačka 0), B1–B3, dorade v3.1 i v4.

| Zip | Grana / tag | Napomena |
|---|---|---|
| `preporuka-za-film.v4.3-full.zip` (Desktop) | `feature/seo-v4.3` / `release-v4.3` | Jedini paket za deploy: security + B1–B3 + v3.1 + v4 + v4.2 + v4.3. Ako je `v3.1-security.zip` već na live-u, ovaj ga samo nadograđuje. |

Stari paketi (`v3-*`, `v3.1-*`, `v4-full`, **`v4.2-full`**) su zastareli – ne koristiti ih; `v4.2-full` se ne deploy-uje posebno.

## Redosled

1. **Backup.** Preuzmi ceo folder `wp-content/themes/preporuka-za-film` sa live-a (zip) i izvezi bazu (cPanel → phpMyAdmin → Export, ili backup alat hostinga). Bez ovoga ne kreći.
2. **Token.** U `wp-config.php` dodaj (ako već nije), iznad `/* That's all, stop editing! */`:
   `define( 'PZ_TMDB_TOKEN', '...' );` – novi TMDb token (stari je bio u JS bundle-u, treba ga rotirati na themoviedb.org).
3. **Upload.** Otpakuj `v4.3-full.zip` preko teme (cPanel → File Manager → Upload → Extract u `wp-content/themes/preporuka-za-film/`, prepiši postojeće). `.env` se ne dira (nije u zip-u).
4. **Keš.** WP Rocket → Očisti keš, pa LiteSpeed Cache → Purge All (ako je plugin aktivan; inače cPanel → LiteSpeed Web Cache Manager → Flush).
5. **Alati → PZ SEO alati** (redom):
   1. „1. Dopuna filmova“ → **Pokreni / nastavi** (radi u pozadini; Alati → Scheduled Actions, grupa `pzfilm`).
   2. „2. Na našim listama“ → **Indeksiraj sve postove** (potrebno i za blokove „Naše liste i recenzije“ na kategorijama).
   3. „3. Uvoz srpskih tekstova“ – tek kad Pavle odobri `docs/pregled-tekstova-glumaca.md`: izaberi `data/glumci-sr-top100.json` iz teme → **Pregled (dry-run)** → bez grešaka → **Upiši**. Uvoz upisuje i sakrivanje spornih podataka (7 glumaca).
   4. „4. Keš glumaca“ → **Popuni keš za glumce iz CSV-a**.
   5. „Gde gledati – nedeljno“: status **uključeno**, zakazan sledeći prolaz.
6. **Provera** (inkognito, lista ispod). Ako nešto ne valja → vraćanje.
7. **Duplikati filmova** (posle provere): `wp eval-file wp-content/themes/preporuka-za-film/tools/pz-suspicious-movies.php verify 200` (read-only; CSV u `wp-content/uploads/pz-reports/`). Za potvrđene duplikate u adminu filma, polje „Duplikat filma – canonical“ = ID originala. Bez brisanja, bez 301, bez noindex-a.
8. Search Console: zatraži indeksiranje za /blog/, 2–3 kategorije i 5 glumaca.

## Provera posle deploy-a (10 URL-ova)

U view-source za svaki: tačno jedan `<title>`, jedan `<h1>`, jedan `rel="canonical"` (na samu stranicu), jedan `og:title`.

| # | URL | Šta gledati |
|---|---|---|
| 1 | `/` | radi kao pre |
| 2 | `/blog/` | H1 „Blog: top liste i recenzije filmova“, title „Blog o Filmovima: Top Liste, Recenzije i Vesti - Preporuka Za Film“ |
| 3 | `/category/blog/top-liste/` | H1 „Top liste filmova“, Yoast title nepromenjen |
| 4 | `/category/blog/recenzije/` | H1 „Recenzije filmova“, postovi i paginacija (`/page/2/` ima svoj canonical) |
| 5 | `/category/horor/` | H1 „Najbolji horor filmovi“, blok „Naše liste i recenzije“, novi poredak „Najbolje ocenjeni“ |
| 6 | jedna top lista (npr. „Najbolji trileri 2026“) | title bez „ – Kompletan Vodic“, potpis sa linkom ka autoru, „Ažurirano“, „Više iz žanra“ |
| 7 | `/author/luka_seo/` | H1 = ime, title „… – autor na Preporuka za film“, canonical na samu stranicu |
| 8 | `/anketa/` | jedan H1, kviz radi do kraja |
| 9 | `/single-movie/<film>/` | Trejler, Gde gledati (popup se zatvara), Da li je za mene?; linkovi servisa |
| 10 | `/glumac/jason-statham-976/` | novi dizajn; deljenje linka na Viber/Facebook pokazuje sliku 1200×630 |

Provere za v4.2 i v4.3:

| # | URL | Šta gledati |
|---|---|---|
| 11 | `/category/akcioni/` → strana 2 i „Sortiraj po“ | stranica se učitava iznova; URL kao ranije (`/page/2/?sort=…`) |
| 12 | `/category/akcioni/` | ispod H1 traka „Ne znaš šta da gledaš?“; klik na čip → „Poništi“ / „Nastavi“; Nastavi → `/anketa/?zanr=akcioni&izvor=kategorija_vrh&p1=…`, anketa od 2. pitanja |
| 13 | film | traka u hero delu (+ „nešto slično ovom filmu“); na dnu „Brza preporuka“ + „Više ili manje“ |
| 14 | post sa 4+ H2 | traka u sredini teksta; na kraju blok sa „Igraj: Pogodi film dana #N“ |
| 15 | `/pogodi-film/?zanr=horor`, `/filmski-kviz/` (izbor žanra), `/vise-manje/` (traka iznad reklame) | rade; canonical na osnovni URL |
| 16 | zaglavlje (desktop i telefon) | dugme „Brza preporuka“ |
| 17 | GA4 → DebugView | `cta_view`, `cta_click` (placement, cta_type), `game_start/complete` (izvor, p1), `anketa_result_click` |

Dodatno: `/sitemap_index.xml` i `/robots.txt` kao pre deploy-a; nijedan stari URL ne preusmerava.

## Vraćanje (jedan korak)

Otpakuj backup teme iz koraka 1 preko foldera teme, pa očisti WP Rocket i LiteSpeed keš. Podaci upisani u bazu (`pz_*` meta, opcije `pzfilm_*`) ne smetaju staroj temi. (Opciono: PZ SEO alati → „Gde gledati – nedeljno“ → Isključi pre vraćanja, da ne ostanu zakazane akcije.)

Git: tag `release-v4.3` (grana `feature/seo-v4.3`); prethodna stanja: `release-2026-11-14-v4`, `release-2026-11-14-seo-v3`. v4.2/v4.3 ne upisuju ništa u bazu osim keša (transienti `pzfilm_guess_*`); niz dana i viđene zagonetke su u localStorage posetioca.
