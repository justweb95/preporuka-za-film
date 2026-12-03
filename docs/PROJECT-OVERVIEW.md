# Preporuka Za Film — Podsetnik o projektu

> Ovaj fajl je "onboarding" dokument koji sam napisao nakon upoznavanja sa celim kodom teme,
> da se proces upoznavanja ne bi ponavljao iz sesije u sesiju. Ažuriraj ga kad god se arhitektura
> promeni (novi CPT, nova AJAX konvencija, nova igra, promena stacka...).
>
> Datum poslednjeg upoznavanja: **2026-08-12**. Grana u radu: `staging`.

## 1. Šta je ovo

`preporukazafilm.com` — WordPress sajt na srpskom za preporuke filmova. Korisnik odgovara na
pitanja (anketa) ili igra mini-igre, a sajt mu na osnovu TMDB (The Movie Database) API-ja i
AI servisa (Perplexity, ranije/dodatno OpenAI) predlaže filmove. Ima i korisničke profile,
omiljene/odgledane filmove, notifikacije, blog i kategorije filmova.

Repo koji vidiš JE **WordPress tema** (`wp-content/themes/preporuka-za-film`), ne ceo WP install.
Root sajta je `/var/www/html/preporuka-za-film/`.

## 2. Tech stack

- **WordPress** tema bazirana na **Roots Sage 6** (vidi `README.md`, `composer.json`).
- **Acorn** (Roots) — daje Laravel kontejner/servise unutar WP-a (`\Roots\bootloader()`).
- **Laravel Blade** za templating — `resources/views/**/*.blade.php`.
- **Bud.js** (`bud.config.js`) — webpack-bazirani bundler/dev-server (roots/bud). Public path:
  `/wp-content/themes/preporuka-za-film/public/`. Dev server: `localhost:4000`, proxy: `localhost/preporuka-za-film`.
- **Tailwind CSS** je instaliran (`@roots/bud-tailwindcss`) ali se **u praksi skoro i ne koristi** —
  `resources/styles/app.css` ima `@tailwind` direktive zakomentarisane. Stilovi su pisani ručno,
  plain/nested CSS (postcss-nesting), ne Tailwind utility klase. Ne pretpostavljaj Tailwind klase u markupu.
- **Plain vanilla JavaScript** (ES moduli, `import`/`export`), BEZ frontend frameworka
  (nema React/Vue u `resources/scripts`, iako `react` postoji u `node_modules` kao tranzitivna zavisnost bud/ink alata).
- Composer paketi: `roots/acorn`, plus u `vendor/`: Illuminate komponente, Carbon, Guzzle,
  PHPMailer (preko `phpmailer_init` hook-a) itd.
- NPM zavisnosti od interesa: `canvas-confetti`, `openai`, `swiffy-slider` (carousel/slider), `toastify-js` (toast notifikacije).

## 3. Arhitektura — dva sloja PHP koda

**Bitno: postoje DVA paralelna PHP sloja, ne budi iznenađen mešavinom stilova.**

1. **"Sage" sloj** (namespaced, PSR-4 `App\` → `app/`) — standardni Sage kod:
   - `app/setup.php`, `app/filters.php` — theme setup, meniji, sidebar-i (klasičan Sage kod, malo dirano).
   - `app/Providers/ThemeServiceProvider.php` — prazan boilerplate, samo zove `parent::`.
   - `app/View/Composers/*.php` — Blade view composeri (`App`, `Post`, `Comments`) — standard Sage,
     mapiraju se na view-ove preko `protected static $views`.
   - `app/Controllers/*.php` — **custom** klase (nisu Sage-generated), `namespace App\Controllers`:
     - `NotificationManager` — CRUD nad custom tabelom `wp_user_notifications`.
     - `ProfileManager` — čitanje/pisanje user meta profila.
     - `RecentRecommendationsController` — statički helperi za dohvat "moje preporuke / omiljeni / odgledano" (čita user meta pa `get_posts` po `movie` CPT).

2. **"Legacy/custom" sloj** — ogromni **ne-namespaced** PHP fajlovi u **root-u teme** (ne u `app/`),
   ručno uključeni iz `functions.php` preko `require_once get_template_directory() . '/xxx.php'`:
   - `movie_controler.php` (~1540 linija) — najveći fajl. Registruje `movie` CPT, AJAX handlere za čuvanje
     filma sa TMDB-a, TMDB fetch helpere (poster/cast/crew/person), Google Translate helper za biografije
     glumaca (cirilica→latinica, detekcija jezika, prevod na srpski), `pz_person` (glumci) cache logiku.
   - `auth-controller.php` (~455 linija) — custom login/register/reset password preko AJAX-a (ne standardni
     WP login forma), Google OAuth token login, "manual activation" flag za korisnike (admin ručno aktivira nalog).
   - `profile-controller.php` (~1300 linija) — SVE AJAX rute za "Moj profil": favorit/odgledano filmovi,
     napredna preporuka (AI upitnik), promena passworda/emaila/avatara, notifikacije, brisanje naloga, tab-ovi
     (favorites/recent/already-watched) koji se AJAX-om re-renderuju server-side (`load_*_tab` handleri vraćaju HTML).
   - `games-controller.php` (~188 linija) — kreira custom tabelu `wp_pzfilm_game_scores` (leaderboard) preko `dbDelta`,
     AJAX za čuvanje/dohvat rezultata igara (Više-manje, Kviz, Toćak sreće, Ili-Ili).
   - Sve funkcije u ovom sloju su **globalne funkcije bez namespace-a**, imenovanje: snake_case, često
     sa prefiksom `pzfilm_` za novije funkcije (npr. `pzfilm_call_perplexity`).

   `functions.php` je glavni ulaz: učitava Composer autoload, boot-uje Acorn, uključuje `app/setup.php` +
   `app/filters.php`, `.env` (Dotenv), pa ručno `require_once` sva 4 legacy fajla, pa dodaje još gomilu
   ad-hoc hookova direktno u sebi (star rating na komentarima, CORS za AJAX, SEO/meta helperi, Perplexity AI
   AJAX proxy, notifikacije za novi blog post, auto alt-text za slike).

**Konvencija koju treba pratiti:** novi feature koji se tiče filmova/glumaca ide u `movie_controler.php`,
auth ide u `auth-controller.php`, profil/AJAX vezan za korisnika ide u `profile-controller.php`, igre u
`games-controller.php`. "Pravi" OOP kod (namespaced) ide u `app/Controllers/`. `functions.php` je za sitne,
globalne WP hookove koji ne pripadaju nigde drugde.

## 4. AJAX konvencija (VAŽNO za svaki novi endpoint)

Skoro sve je urađeno preko `admin-ajax.php`, ne REST API-ja:

```php
add_action('wp_ajax_ime_akcije', 'handler_funkcija');
add_action('wp_ajax_nopriv_ime_akcije', 'handler_funkcija'); // ako i gosti smeju
function handler_funkcija() {
    // nonce provera (nije 100% konzistentna kroz ceo kod, ali novi kod je noniziran)
    if (!isset($_POST['nonce']) || !wp_verify_nonce(...)) wp_send_json_error('Invalid request', 403);
    // sanitizacija inputa (sanitize_text_field, intval, wp_unslash...)
    // ... logika ...
    wp_send_json_success($data); // ili wp_send_json_error($msg, $code)
}
```

Frontend (JS) zove `fetch(pzfilm_globals.ajaxurl, { method: 'POST', body: new URLSearchParams({action: '...', ...}) })`
ili stariji `movieAjax.ajax_url` / `ajax_object.ajaxurl` (localize-ovani po različitim skriptama — nema
jedinstvenog imena globalne JS promenljive, pazi koja se koristi gde):
- `pzfilm_globals` (nonce: `pzfilm_global_nonce`) — enqueue-uje se globalno za sve stranice (`functions.php:322`).
- `movieAjax` (nonce: `movie_nonce`) — samo uz `home-js` (`movie_controler.php:60`).
- `ajax_object` (nonce: `google_token_login_nonce`) — samo uz `profile-main` skriptu.

Kod pisanja novog AJAX handlera: koristi `pzfilm_globals.ajaxurl` + `pzfilm_global_nonce` osim ako se
nadovezuješ na postojeći specifičniji sistem.

## 5. Custom Post Types & taksonomije

- `movie` (registrovan u `movie_controler.php:53`) — glavni CPT za filmove. `supports`: title, editor,
  author, thumbnail, excerpt, custom-fields, comments. Ima sopstvene kategorije (standardni WP `category`
  taxonomy se deli sa `post`-ovima — vidi `modify_category_and_blog_archive()` u `functions.php` koja
  meša `movie` i `post` u iste kategorije/arhive).
- `pz_person` (registrovan u `functions.php:74`, labela "Glumci/Glumac") — glumci/reditelji/pisci,
  slug `/glumac/`. Podaci se keširaju u post meta `tmdb_person_cache` (kompleksan array: details + filmografija),
  popunjava se lenjo preko `pzfilm_maybe_populate_person_cache()` na `template_redirect`.
- Standardni WP `post` (blog) i `page` se i dalje koriste (blog, "template-*.blade.php" stranice).

Bitni post meta ključevi na `movie` CPT: `movie_id` (TMDB ID), `poster_path`, `backdrop_path`,
`release_date`, `vote_average`, `vote_count`, `genres`, `imdb_rating`, `movie_rating`, `our_recommendations`
("true"/"false" string, ne bool!).

## 6. Custom DB tabele (van standardnog WP schema-e)

- `wp_user_notifications` — koristi je `App\Controllers\NotificationManager`. Kolone: id, user_id
  (NULL = broadcast svima), type, link, title, message, icon, is_seen, created_at, expires_at.
- `wp_pzfilm_game_scores` — kreirana/migrirana u `games-controller.php` preko `dbDelta`, verzionisana
  preko `option` `pzfilm_game_scores_table_version` (trenutno `1.1.0`). Kolone: id, game_key, player_name,
  movie_title, score, created_at.

## 7. Korisnički profil / meta

Korisnički podaci se drže kao **WP user meta**, ne posebna tabela. Ključevi (vidi `ProfileManager.php`,
`RecentRecommendationsController.php`, `profile-controller.php`):
`profile_image`, `tier`, `favorite_movies` (JSON niz WP post ID-jeva), `already_watched` (JSON niz),
`recommendations_history` (JSON niz TMDB/movie_id vrednosti — **pažnja, koristi drugačiji ID prostor od
favorite/already_watched koji čuvaju WP post ID!**), `notifications_enabled`, `notifications_list`,
`advanced_search_counter`.

Stranica "Moj profil" (`template-my-profile.blade.php` → `moj-profil` WP page slug) se renderuje BEZ
headera/footera (vidi `layouts/app.blade.php:420,431` — eksplicitno isključeni preko `is_page('moj-profil')`).
Tab-ovi unutar profila (favorites/recent/already-watched) se učitavaju kroz AJAX koji vraća gotov HTML
(server-side render, ne JSON+client template) — `load_favorites_tab`, `load_recent_recommendations_tab`,
`load_already_watched_tab` u `profile-controller.php`.

## 8. Auth sistem

Custom, ne standardni WP login flow (mada `wp-login.php` link i dalje postoji u headeru kao fallback):
- Registracija/login/reset password idu kroz AJAX (`custom_register_user`, `custom_login_handler`,
  `custom_lost_password`, `custom_reset_password` u `auth-controller.php`).
- Google OAuth: `google_token_login` AJAX akcija, koristi `GOOGLE_CLIENT_ID`/`GOOGLE_CLIENT_SECRET` iz `.env`.
- "Manual activation" — admin polje na user profilu (`show_user_profile`/`edit_user_profile` hook) koje
  blokira login dok admin ručno ne aktivira nalog (`wp_authenticate_user` filter na `auth-controller.php:69`).

## 9. Frontend JS arhitektura

`resources/scripts/app.js` je jedini entry point (Bud/webpack). Radi **ručni client-side "routing" preko
`window.location.pathname`** — nema pravog SPA routera:

```js
const routes = { '/anketa': () => import('./pages/anketa.js'), '/moj-profil': () => {...}, ... };
for (const [path, loader] of Object.entries(routes)) {
  if (window.location.pathname.includes(path)) await loader();
}
```

Znači: **stranice se raspoznaju po URL slug-u u putanji**, ne po telu/klasi. Kad dodaješ novu stranicu sa
sopstvenim JS-om, dodaj granu u `routes` objekat u `app.js` (ili poseban `if` posle, kao za home page koja
nema `/home` u putanji nego se detektuje preko `document.querySelector('.home-hero')`).

Path alias-i (`jsconfig.json`, koriste se i u JS importima i u Blade preko `@asset(...)`, `@script`, itd.):
`@scripts/*` → `resources/scripts/*`, `@styles/*` → `resources/styles/*`, `@images/*`, `@fonts/*`.

Organizacija foldera unutar `resources/scripts/`:
- `pages/` — po jedan fajl po "stranici/feature-u" (home, anketa=upitnik, single-movie, single-person,
  category-page, single-blog, hot-or-not, wheel-of-fortune, higher-lower, movie-quiz).
- `partials/` — deljene komponente kroz više stranica (header/burger meni, search, single-movie-card
  (like/watched dugmići), tmdbControler.js, openAiControler.js/Perplexity poziv iz browsera preko AJAX proxy-ja).
- `profile/` — sve za `/moj-profil` (navigacija, notifikacije, user-settings, advance-recommendation).
- `helpers/` — generički helperi (toast, session-storage, scroll-to-top, leaderboard, decrease-advance-counter).
- `filters/` — `button.filter.js` (filter/sort dugmići u profilu, `window.initMovieFilterSort`).
- `data/` — statički JS podaci (`higher-lower-movies.js`, `movie-quiz.js`) — pitanja/setovi za igre.

Stil: plain ES moduli, `export function ...` + na kraju često `window.imeFunkcije = imeFunkcije` da bi
inline `onclick="..."` u Blade markupu mogao da ih pozove (mešavina modernog i "starinskog" pristupa —
očekuj oba u istom fajlu). AJAX pozivi su `fetch()` + `URLSearchParams`, ne `jQuery.ajax` (jQuery se ne koristi).

## 10. CSS arhitektura

`resources/styles/app.css` je samo lista `@import url(...)` (NE Tailwind `@import`, klasičan CSS import,
redosled je bitan zbog specifičnosti/override-a). Podfolderi:
- `global/` — varijable (`variables.css`), fontovi, animacije, helper klase (`class.css`).
- `layouts/` — header, footer, notification, question-progress, single-movie-card, game rezultati/popup —
  komponente koje se pojavljuju na više stranica.
- `pages/` — po jedan CSS fajl po stranici (isto mapiranje kao `scripts/pages/`).
- `profile/`, `placements/` (reklamni baneri/plasmani, npr. `horizontal-980-250`, `vertical-600-300`).

Sintaksa: **nested CSS** (native CSS nesting, kompajlira se preko `postcss-nesting`/Bud presetEnv), BEM-ish
ali ne strogo (`.sm-hero-section .sm-hero-holder .sm-navigation`), inline `!important` na pojedinim mestima,
boje su često hardkodovane hex (`#EDFEEC`, `#18BF7C`, `#22374A` su brand boje koje se vraćaju kroz ceo sajt) —
delimično i CSS custom properties u `global/variables.css`. Font: "Red Hat Display" (telo) + "Unbounded"
(vidi `resources/fonts/`).

## 11. SEO / meta tagovi

Sav SEO (title, meta description, Open Graph, Twitter Card, canonical, JSON-LD schema.org) se generiše
ručno u PHP-u direktno u `resources/views/layouts/app.blade.php` (linije ~16–410), grananjem po tipu
stranice (`is_front_page`, `is_category`, `is_singular('movie')`, `is_singular('pz_person')`,
`is_singular('post')`, `is_search`, `is_page([...])` za igre + anketu). **ISPRAVKA 2026-11-14: na live-u
JESTE aktivan Yoast SEO 25.5 (i WP Rocket page cache)**; lokalno je Yoast instaliran 2026-11-14. Podela
izvora tagova je u `seo-controller.php` (vidi rundu "SEO šabloni v3" na dnu). Kategorije filmova imaju hardkodovan SEO title/description rečnik (`$category_seo` niz, slug →
title/description) — ako se doda nova kategorija filma, po želji dodati i ovde radi boljeg SEO-a. Isti
obrazac (`$game_seo` niz, slug → title/description, matchuje se preko `get_queried_object()->post_name`)
pokriva igre (`vise-manje`, `ili`, `tocak-srece`, `filmski-kviz`, `pogodi-film`) i od 2026-08-21 i
`anketa` (Brza preporuka) — videti rundu izmena na dnu ovog fajla za detalje i istoriju šta je bilo
prazno/generičko pre te runde.

## 12. Integracije / eksterni servisi (`.env` ključevi — vrednosti NISU u ovom fajlu)

- `PUBLIC_TMDB_API_KEY` — The Movie Database API (filmovi, glumci, postere).
- `PUBLIC_PERPLEXITY_API_KEY` (ili `PERPLEXITY_API_KEY`) — AI preporuke filmova (model `sonar`),
  proxy-ovano kroz `pzfilm_call_perplexity()` u `functions.php` (WIP, vidi sekciju 13).
- `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` — Google OAuth login.
- `PHP_MAILER_USERNAME` / `PHP_MAILER_PASSWORD` — SMTP preko `mail.preporukazafilm.com:465`, koristi se
  za sve WP mejlove (`phpmailer_init` hook, `functions.php`).
- `GIT_TOKEN`, `PUBLIC_PRODUCTION` — postoje u `.env`, svrha nije istražena u detalje.
- `openai` npm paket je instaliran i `resources/scripts/partials/openAiControler.js` postoji, ali AI
  preporuke trenutno idu preko **Perplexity**, ne OpenAI-ja direktno (proveri git diff pre nego što
  pretpostaviš da je OpenAI još uvek u upotrebi — fajl je trenutno u izmeni, vidi sekciju 13).

## 13. Trenutno stanje branch-a (staging) — WIP u trenutku pisanja ovog dokumenta

**Ažurirano 2026-08-21:** radno stablo je čisto (`git status` clean), sve izmene su komitovane.
Branch `staging` je 5 komita ispred `origin/staging` (**nije pushovano** na kraju sesije 2026-08-21 —
proveri `git status`/`git log origin/staging..staging` pre nastavka rada, i pitaj korisnika da li da se
pushuje). Za listu tih 5 komita vidi rundu izmena na dnu ovog fajla ("SEO tekst + 3 vizuelna bug-a,
2026-08-21").

Ranija beleška (2026-08-12, verovatno zastarela — nije pronađen odgovarajući commit sa "perplexity" u
poruci do 2026-08-21, pa je ili odbačena ili je ušla u neki kasniji commit bez pominjanja u poruci):
aktivan rad je bio na dodavanju `pzfilm_call_perplexity` AJAX proxy-ja (Perplexity API, model `sonar`) kao
zamena/dopuna za direktan OpenAI poziv iz `resources/scripts/partials/openAiControler.js`. Ako se vratiš
na AI-preporuka flow i nešto deluje nedovršeno, proveri da li `pzfilm_call_perplexity` uopšte postoji u
`functions.php` pre nego što pretpostaviš da je gotovo.

## 14. Šta NIJE istraženo do detalja (ako zatreba, produbiti)

- `movie_controler.php` linije ~150–1540 su samo skenirane po imenima funkcija (grep), ne pročitane liniju
  po liniju — sadrži TMDB fetch/translate/cache logiku za glumce (velika i kompleksna, ~500+ linija).
  Pre nego što se nešto menja u TMDB/prevod pipeline-u za glumce, pročitati taj deo detaljno.
  Ključne funkcije: `pzfilm_fetch_tmdb_movie_credits_en`, `pzfilm_fetch_tmdb_person_details_en`,
  `pzfilm_google_translate_request`, `pzfilm_translate_biography_to_serbian`, `pzfilm_build_person_cache`,
  `pzfilm_maybe_populate_person_cache` (pokreće se na `template_redirect`).
- Sve `resources/views/pages/**` (igre, ankete/upitnik, blog) — struktura fajlova je mapirana (vidi listing
  ispod), ali sadržaj svakog blade fajla nije pojedinačno čitan.
- `app/Template/single-card-template.php` — nije pročitan.
- Tačna svrha `GIT_TOKEN` i `PUBLIC_PRODUCTION` env varijabli.
- Da li se WordPress core/plugins nalaze van ovog repo-a (verovatno da — ovo je samo tema) — nisu istraženi.

## 15. Kompletan spisak stranica/feature-a (za brzu orijentaciju)

Sekcije sajta (svaka ima Blade template `template-*.blade.php` + odgovarajući `pages/*` JS+CSS parove):
- **Home** (`template-home.blade.php`) — hero, "zašto mi", kategorije, "sistem" sekcija.
- **Anketa / brza preporuka** (`/anketa`, `template-questionnaire-holder.blade.php`) — 6 pitanja pa rezultat,
  koristi `session-storage.js`, `question-progress.js`, AI poziv za finalnu preporuku.
- **Moj profil** (`/moj-profil`) — tabovi: favoriti, odgledano, skorašnje preporuke, napredna pretraga
  (duži AI upitnik sa ~15 pod-pitanja u `pages/my-profile/advance-questions/`), podešavanja naloga.
- **Igre** (svaka ima home/game/popup/rezultat Blade + JS + CSS):
  - *Ili-Ili* (`/ili`, "hot-or-not") — poređenje dva filma.
  - *Točak sreće* (`/tocak-srece`, "wheel-of-fortune") — spin igra sa custom listom filmova.
  - *Više ili manje* (`/vise-manje`, "higher-lower") — pogađanje rejtinga.
  - *Filmski kviz* (`/filmski-kviz`, "movie-quiz") — kviz sa skorom, leaderboard preko `wp_pzfilm_game_scores`.
- **Single movie** (`/single-movie/...`) — detalji filma, komentari sa star rating sistemom (custom, vidi
  `functions.php` sekcija "Star Reviews"), like/watched dugmići.
- **Single person / glumac** (`/glumac/...`) — TMDB biografija (prevedena), filmografija (lenjo popunjena AJAX-om).
- **Blog** (`/blog`, kategorije "vesti"/"recenzije"/"top-liste") — standardni WP `post`-ovi, mešani sa `movie`
  CPT u kategorijama (vidi `modify_category_and_blog_archive` u `functions.php`).
- **Kategorije filmova** (`/category/{slug}`) — 20-ak žanrova, svaki sa hardkodovanim SEO tekstom.
- **Statične**: O nama, Kontakt, Comming soon, 404, Search, Privacy policy, Login.

## 16. Konvencije koje treba poštovati kad se dodaje novi kod

- Jezik sajta i sadržaja (stringovi ka korisniku, nazivi kategorija, poruke) je **srpski** (ćirilica se
  eksplicitno konvertuje/izbegava — vidi `pzfilm_cyrillic_to_latin`), koristi latinicu bez dijakritika
  gde je moguće ili sa dijakriticima kao u postojećem kodu (č/ć/ž/š/đ se koriste u markupu).
  Uskladi se sa postojećim frazama.
- Novi AJAX handler → prati šablon iz sekcije 4, koristi `pzfilm_` prefiks za nove globalne funkcije.
- Novi post meta / user meta ključevi → proveri sekcije 5 i 7 da ne dupliraš postojeći koncept pod
  drugim imenom.
- Novi JS za novu stranicu → dodaj u `routes` u `app.js`, fajl u `resources/scripts/pages/`, prati
  postojeći stil (plain fetch, `window.xyz = xyz` export za inline handlere ako treba).
- Novi CSS → poseban fajl u odgovarajućem podfolderu `resources/styles/`, pa dodaj `@import` u `app.css`
  na odgovarajuće mesto (redosled utiče na cascade).
- Ne pretpostavljaj Tailwind utility klase — ovaj projekat ih efektivno ne koristi.
- Sekcija "Trenutno stanje" (13) i "Nije istraženo" (14) ažuriraj kad god se stanje promeni.

---

## Sledeći koraci (dogovoreno sa korisnikom, 2026-08-12)

1. **Research** — urađeno, vidi [`docs/research-single-movie-updates.md`](./research-single-movie-updates.md).
2. **"Tri update-a" su prerasla u 6 implementiranih feature-a**, svi gotovi i testirani uživo istog
   dana (detaljan implementation log u research fajlu): SEO fix za igre + 2 sitewide bug-a (dupli
   title/canonical tag), TMDB "slični filmovi", "koji bi radije gledao" A/B glasanje, "za koga
   je/nije" AI sekcije, i nova dnevna igra "Pogodi film". **Korisnik mora ručno da kreira WP
   stranicu za `/pogodi-film` na produkciji/staging-u** (template "Pogodi Film Igra Template") —
   vidi kraj research fajla za tačan spisak ručnih koraka. Ništa od ovoga nije komitovano na git.

## Nove komponente dodate u ovoj rundi (2026-08-12) — ažuriraj ostatak dokumenta ako se dalje granaju

- **Nove DB tabele:** `wp_pzfilm_movie_versus_votes` (A/B glasanje, pored postojeće
  `wp_user_notifications` i `wp_pzfilm_game_scores` iz sekcije 6).
- **Novi post meta na `movie` CPT:** `pzfilm_for_who_cache` (array: for_text/for_bullets/not_text/
  not_bullets/generated_at), `pzfilm_for_who_rate_limited_until`, `tmdb_similar_cache` (transient,
  ne post meta - keš ključ `pzfilm_tmdb_similar_onsite_{tmdb_id}`).
  `tmdb_movie_description_rate_limited_until` je postojao i ranije.
- **Nove AJAX akcije** (sve `pzfilm_global_nonce`, `wp_ajax_*` + `wp_ajax_nopriv_*`):
  `pzfilm_similar_movies`, `pzfilm_versus_matchup`, `pzfilm_versus_vote`, `pzfilm_for_who`,
  `pzfilm_daily_guess_start`, `pzfilm_daily_guess_verify`, `pzfilm_daily_guess_search` (sve u
  `movie_controler.php` osim poslednje 3 koje su u `games-controller.php`).
  `pzfilm_save_game_score`/`pzfilm_get_game_leaderboard` (postojali ranije, generički po
  `game_key`) se sad koriste i za `game_key = 'pogodi_film_dana'`.
- **Nova single-movie sekcija-fajlovi:** `resources/views/pages/single-movie/sm-for-who.blade.php`,
  `sm-versus-widget.blade.php`, `sm-similar-movies.blade.php` — uključeni u
  `resources/views/single.blade.php` (STVARNI template za `is_singular('movie')` — **ne**
  `template-single-movie.blade.php`, koji je nepovezana/neaktivna WP Page sa istim slug-om, laka
  zamka za buduće izmene).
- **Nova igra:** `/pogodi-film` — `template-pogodi-film.blade.php` + `resources/views/pages/pogodi-film/*`
  + `resources/scripts/pages/pogodi-film.js` + `resources/styles/pages/pogodi-film.css`. Prati identičan
  3-fajl home/game/score-popup pattern kao `higher-lower`. Reciklira `game-leaderboard.js` helper
  bez izmena.
- `app/setup.php`: `add_theme_support('title-tag')` je UKLONJEN (bio je uzrok duplog `<title>` taga
  sajt-wide) i dodat `remove_action('wp_head', 'rel_canonical')` (duplirao je custom canonical).
  Ako neko ubuduce vrati title-tag support "za svaki slučaj", to će ponovo pokvariti SEO.

## Runda izmena na "Pogodi film" (2026-08-13)

Korisnik je tražio 5 poboljšanja igre, sve implementirano isti dan (ništa komitovano):

1. **Originalna mega-meni slika** - `header.blade.php` je ranije pozajmljivao `vise_manje.webp`
   za `/pogodi-film` link. Canva MCP nije bio povezan u ovoj sesiji (`MCP server "claude.ai Canva"
   is not connected`), pa je napravljena ručna SVG grafika `resources/images/home/pogodi_film.svg`
   (lupa nad zamućenim mozaik-kadrom + neon "?", isti brand stil kao ostale igre) kao original
   zamena. **Kad Canva MCP bude povezan, razmisliti o zameni ovim AI-generisanom, fotografskijom
   verzijom** (ostale sestrinske slike - `vise_manje.webp`/`filmski_kviz.webp` - su AI-generisane,
   ne ručne SVG ilustracije).
   - Napomena o SVG filterima: `feGaussianBlur`/glow filter regioni MORAJU biti
     `filterUnits="userSpaceOnUse"` sa apsolutnim koordinatama - probni render sa pomerenim
     `viewBox` (simulacija CSS `object-fit: cover` crop-a) je pokazao da procentualni
     (`objectBoundingBox`) regioni izazivaju librsvg glitch (glow "curi" na pogrešnu poziciju).
     U pravoj produkciji ovo NE utiče (browser crop-uje već rasterizovanu sliku), ali je bezbednije
     ostaviti `userSpaceOnUse` regione ako se fajl dalje menja.
2. **Bodovanje** - `games-controller.php`: `pzfilm_daily_guess_start_handler` sad generiše
   sesijski token (`bin2hex(random_bytes(16))`), čuva `post_id`/`start` timestamp/`attempts` u
   transient-u `pzfilm_pf_sess_{token}` (2h TTL). `pzfilm_daily_guess_verify_handler` računa broj
   pokušaja i proteklo vreme **server-side** (klijent se ne veruje). Formula:
   `score = max(5, (70 - pokusaj*10) - min(proteklih_minuta, 50))`.
3. **6 ponuđenih odgovora** - `pzfilm_daily_guess_pick_options()` (novo u `games-controller.php`)
   vraća tačan odgovor + 5 distraktora (prvo iz istog žanra, fallback nasumično), promešano.
   `pzfilm_daily_guess_search_handler` (stari autocomplete endpoint) je **uklonjen** - više ne
   postoji kucanje.
4. **Blur interakcija - PAŽNJA, menjano više puta u istoj rundi:** korisnik je prvobitno tražio
   drag-to-reveal ("uhvati sliku misem, povuci u stranu, blur nestane"), pa je implementirano;
   zatim je EKSPLICITNO odbačeno ("ne sme da drag/touch/lupa ikad odblurira sliku") jer to ubija
   svrhu igre. **Finalno ponašanje: slika se NIKAD ne odmaglјuje klikom/drag/touch/hover-om.**
   Blur (`BLUR_START_PX = 26`, `.pf-image` u `pogodi-film.css`) opada **isključivo** kroz
   `reduceBlur()` u `pogodi-film.js`, pozvano samo posle pogrešnog pokušaja (linearno,
   `BLUR_START_PX / maxAttempts` po pokušaju). Nema nikakve pointer/touch logike na slici.
   Ako neko ubuduće ponovo predloži "peek on hover/drag" za ovu igru - **proveri sa korisnikom
   prvo**, već je odbačeno jednom.
5. **"Pogledaj film na sajtu" CTA box** - **uklonjen u potpunosti** (poster + link), na korisnikov
   izričit zahtev ("Taj box se gasi"). Otkrivanje naslova filma na kraju igre sad ide samo kroz
   tekstualnu poruku u `#pf-feedback` (npr. "Tačno! Bravo! Film je bio "X". Osvojio/la si N poena.").
   Tačan odgovor se dodatno vizuelno ističe (`.is-correct` klasa) među 6 ponuđenih dugmića.
6. **Bug fix (nije bio deo originalnog zahteva, primećen usput):** `resources/styles/layouts/
   game-score-popup.css` je deljen CSS fajl za sve igre (higher-lower, movie-quiz, pogodi-film)
   sa top-10-skor popup-om, ali je selektor za boju/hover dugmadi bio hardkodovan po ID-ju
   (`#hl-save-score`, `#movie-quiz-save-score`...) i **nije uključivao `#pf-save-score`/
   `#pf-cancel-score`** - ta dugmad su ostajala bez pozadinske boje (beo tekst na providnoj
   pozadini, izgledala nevidljivo/neklikabilno). Dodati ID-jevi u postojeći selektor. **Ako se doda
   nova igra sa istim popup markupom, ne zaboraviti dodati njene ID-jeve ovde.**

Izmenjeni/dodati fajlovi ove runde: `games-controller.php`, `resources/scripts/pages/pogodi-film.js`,
`resources/views/pages/pogodi-film/pogodi-film-game.blade.php`,
`resources/views/pages/pogodi-film/pogodi-film-home.blade.php`,
`resources/styles/pages/pogodi-film.css`, `resources/views/partials/header.blade.php`,
`resources/images/home/pogodi_film.svg` (nov fajl). Build (`yarn build`) prolazi čisto.

## Runda izmena: SEO tekst + 3 vizuelna bug-a (2026-08-21)

Sesija je krenula od punog SEO audita (kategorije + Home/anketa/4 igre + single glumac), pa je korisnik
naručio konkretne tekstualne izmene i usput prijavio 3 nezavisna vizuelna bug-a. Svih **5 komita ove
runde nije pushovano** na kraju sesije — proveri `git log origin/staging..staging` pre nastavka.

1. **SEO copywriting prolaz na `$category_seo`/`$game_seo` (`app.blade.php`)** — commit
   `293ff03`. Korisnik je doneo gotov spisak novih title/description tekstova (verovatno iz GSC/CTR
   analize, spomenuti "impresije"/"CTR" u zahtevu) za 13 kategorija (horor, ljubavni, triler, misterija,
   ratni, crtani, istorijski, krimi, vestern, dokumentarni, muzicki, fantastika, porodicni, nepoznato) +
   dodato 5 NOVIH `$category_seo` unosa za kategorije koje su ranije padale na generički fallback (`vesti`,
   `top-liste`, `recenzije`, `blog`, `uncategorized`) + osvežen tekst za svih 5 igara + **dodata `anketa`
   (Brza preporuka, ID 11) u `$game_seo` mehanizam** (ranije nije imala sopstvenu granu uopšte, padala je
   na sajt-wide default). `akcioni`/`avanturisticki`/`komedija`/`naucna-fantastika`/`drama`/Home namerno
   NISU dirani (već iznad 7% CTR po korisniku).
2. **Single glumac (`pz_person`) meta title/description (`app.blade.php`, isti commit)** — glumci
   RANIJE NISU IMALI `$meta_title` granu uopšte (sajt-wide default za svih ~545 glumaca), a
   `$meta_description` je zavisio od `tmdb_person_cache` koji se puni lenjo tek na prvu posetu stranici —
   proverom baze utvrđeno da je cache postojao za samo 9/545 glumaca, ostali su dobijali slab fallback.
   Sad: title = `{Ime} - Biografija, Filmovi i Uloge | Preporuka Za Film`, description = ime + prvih
   ~25 reči bio-a (isti trim(25 reči)+cutoff(157 karaktera) obrazac kao svuda drugde), ili bogatiji fallback
   kad bio-a nema. Usput fiksiran i `$og_title` koji se nikad nije postavljao za ovaj post type.
3. **Home hero karusel — preklapanje slika (commit `0f191bc`)** — `.movie-card-holder` prikazuje 12
   slika (4 odmah + 8 lenjo ubačeno preko `home.js` radi CWV), ali `animation-delay`/`translateX` formula u
   `home-page.css` je bila hardkodovana za 9 slotova. Sa 45s trajanjem animacije, delay za slike 10-12 je
   (po modulu 45s) ispadao IDENTIČAN delay-u slika 1-3 → ti parovi su se crtali tačno jedan preko drugog.
   Fix: formula prepravljena da računa razmak za 12 slotova (desktop + mobilni media query).
4. **Bela pruga na dnu `/anketa` (commit `342f505`)** — `questionnaire.css` pretpostavlja header od 92px
   (`min-height: calc(100svh - 92px)`), ali `.site-notice` traka koju je ta visina računala je trenutno
   zakomentarisana u `header.blade.php` pa je stvarni header niži. Kako anketa nema footer, taj višak je
   ostajao kao gola bela `<body>` pozadina (html/body NIKAD nisu imali `background-color` definisan bilo
   gde na sajtu). Fix: `background-color: var(--Background)` dodat na `html, body` u `variables.css` —
   namerno opšti safety-net, ne zakrpa samo tog jednog broja.
5. **Header auto-hide na skrol (commit `e9ce9e2`)** — nov fajl
   `resources/scripts/partials/header-scroll.js` (uvezen u `app.js` pored `burger.js`/`mega-header.js`,
   uvek se učitava). Prati smer skrola (rAF throttled), toggle-uje `.header-hidden` na `.header-main`
   (CSS: `transform: translateY(-100%)`, ne `display`, da `position: sticky` layout ostane netaknut bez
   skoka sadržaja). Ne sakriva header blizu vrha stranice niti dok je mobilni burger meni otvoren
   (proverava `.burger-active` klasu). Radi identično desktop/mobile.
6. **Gap na rezultatima igara i dalje "zgnječen" na desktopu (commit `b96457d`) — DVA nezavisna
   bug-a u ISTOJ ranijoj popravci, oba sad rešena:**
   - `.results-and-banner-holder` je `.container` (max-width: 1280px) — nikad ne raste preko toga bez
     obzira na širinu ekrana. Dva ad banera od 300px + 40px gap-ova UVEK pojedu 640px od tog fiksnog
     budžeta, pa je `.game-result-data-holder` (poster+tekst na Ili-Ili/Točak sreće rezultatima,
     `game-result-component.blade.php`) stešnjen na ~640px za SVAKI ekran ≥~1348px, ne samo u uskoj
     tranziciji. Prethodna popravka (commit `48520f5`, 2026-08-21 ranije istog dana) je smanjeni gap
     (48px→12px) skopirala na `(min-width: 1281px) and (max-width: 1350px)` pod pogrešnom pretpostavkom
     da "iznad 1350px raspored već diše" — strukturno ne može, container je već na max-width-u.
     Fix: gornja granica media query-ja uklonjena (`min-width: 1281px` bez `max-width`).
   - **I NEZAVISNO OD TOGA**, bazno pravilo (`.hot-or-not-holder .game-result-holder#game-results
     .game-result-data-holder { gap: 48px }`) ima `#game-results` ID u selektoru pa mu je specifičnost
     (1,3,0) — viša od override-a (0,2,0) koji ID nema. Zbog toga override NIKAD nije pobeđivao, bez
     obzira na širinu opsega u media query-ju — ni originalna popravka ni prvi pokušaj u ovoj rundi nisu
     vizuelno "hvatali" iz ovog razloga. Dodat `!important` da override stvarno pobedi (komentar u kodu
     objašnjava zašto, da ga neko slučajno ne obriše kao "suvišan").
   - Ovaj isti `.hot-or-not-holder`/`game-result-component.blade.php` par se koristi i za `wheel-of-fortune`
     (Točak sreće) — fix pokriva obe igre, ne samo Ili-Ili.

**Za dalje:** korisnik je najavio da nastavlja SEO copywriting prolaz (verovatno preostale
kategorije/stranice) u sledećoj sesiji. Build (`yarn build`) prolazi čisto posle svake izmene ove runde.
Nijedan komit nije pushovan.

## Reklame — fallback na Lovac na oglase (2026-10-06)

- Kad AdSense ne popuni slot, umesto "Postanite partner" banera prikazuje se kreativa za
  Lovac na oglase (`placements/lovac-creative.blade.php`) koja vodi na **Google Play**
  (`com.paki_dev.marketmonitorapp`), link sa UTM-om
  `utm_source=preporukazafilm&utm_medium=banner&utm_campaign=adsense-fallback&utm_content=<slot>-<varijanta>`
  direktno u URL-u (Play Console) i isto to URL-enkodovano u `referrer` (Install Referrer API).
- Slike: `resources/images/lovac/` (v2 "neon" set, 2x velicina). A/B varijante po formatu i URL su u
  `ads-controller.php` (`pzf_lovac_variants()`, `PZF_LOVAC_URL`). Posle testa izbaci gubitnika iz niza.
- Ispod svakog mesta je link "Reklamirajte se kod nas" → `/kontakt` (`placements/advertise-link.blade.php`),
  vidljiv i kad AdSense popuni slot. U overlay reklamama u igrama (Movie Quiz, Higher/Lower) je sakriven.
- Svaki placement sada ima `.ad-slot-box` koji drzi velicinu (300x600, 980x250 razmera, 480x200 razmera,
  226x338, blog in-feed); `<ins>` i kreativa su apsolutni unutar nje.
- Ispravljeno uz put: prazan/nepopunjen `<ins>` je stajao preko fallback-a (z-index 2) i gutao klik.
  Sada `.ad-slot:not([data-ad-state='filled']) .adsbygoogle { pointer-events: none }` (ad-slot.css).
- Stari tekstualni fallback ("Vaša reklama!" / "Postanite partner", `mailto:` linkovi) je uklonjen iz svih
  placement-a, kao i mrtvo `.ad-placeholder` pravilo u category-page.css. Pozadinske slike
  `horizontal-980-250.png` i `vertical-banner-background.*` vise ne koriste placement-i.
- Izvor kreativa (Pavle): `C:\Users\Pavle\Downloads\lovac-kreative-v2\lovac-kreative` (web-neon, web-noc,
  instagram, izvor/ sa render.py). v1 folder je zastareo.

**Status (2026-10-07): spremno, NIJE komitovano ni deployovano.** Proveren je rad na svih 12 slotova
(desktop + mobilni, i overlay-i u igrama), klik vodi na Lovac, build je svez.
**Blokira deploy:** Google Play stranica aplikacije
(`play.google.com/store/apps/details?id=com.paki_dev.marketmonitorapp`) vraca 404, a na svim kreativama
stoji bedz "Get it on Google Play" — sme da stoji samo uz javno dostupnu aplikaciju. Deploy tek kad app
bude javna (ili zameniti kreative verzijom bez bedza). Tada: commit → `yarn build` → deploy zip.

**Lokalno testiranje:** stranice su pod `/index.php/<slug>/` (permalink struktura je PATHINFO), npr.
`http://localhost/preporuka-za-film/index.php/blog/`, `/index.php/category/akcioni/`. Bez `/index.php/` → 404.
`.htaccess` nije potreban.


## Runda "SEO šabloni v3" (2026-11-14) — grane `fix/security` i `feature/seo-templates-v3`

- **Tačka 0 (bezbednost)** — `tmdb-service.php`: TMDB token samo na serveru (konstanta `PZ_TMDB_TOKEN`
  u wp-config.php, fallback .env), `pzfilm_tmdb_get()` (keš + zajednički cooldown posle 429),
  `pzfilm_rate_limit()` po IP-u, AJAX proxy `pzfilm_tmdb_movie`. `save_movie` prima samo TMDB ID + nonce.
  Frontend (`tmdbControler.js`) više ne zove api.themoviedb.org. `tools/pz-suspicious-movies.php` (read-only).
- **B1** — `seo-controller.php`: Yoast = canonical + robots (+ schema graf, rel prev/next); tema = title,
  description, OG, Twitter, Movie/Person čvor u Yoast grafu (`wpseo_schema_graph`). Ručne Yoast vrednosti
  (post/page/kategorija/početna) imaju prednost. Bez Yoast-a tema ispisuje sve sama.
- **B2** — `movie-page.php` (`pzfilm_movie_seo()`, watch/providers, video, indeks post↔film),
  `admin-tools.php` (Alati → PZ SEO alati: dopuna filmova kroz Action Scheduler, indeks pominjanja,
  uvoz srpskih tekstova; WP-CLI `wp pz backfill-movies|index-mentions|import-sr`). Action Scheduler je
  u `vendor/woocommerce/action-scheduler` (composer). Nove sekcije: `sm-where-to-watch`, `sm-trailer`,
  `sm-on-our-lists`. Novi meta: `original_title`, `original_language`, `pz_watch_providers`,
  `pz_watch_fetched_at`, `video_is_trailer`, `pz_backfill_done`, `pz_backfill_error`; na postu
  `pz_mentioned_movies`.
- **B3** — `person-page.php` (`pzfilm_person_view()`, keš v3, partneri, glasanje `pzfilm_person_versus_vote`
  u istoj tabeli `wp_pzfilm_movie_versus_votes`, meta box, `pzfilm_sr_import()`). Google prevod biografija
  pri poseti je ugašen (`pzfilm_maybe_populate_person_cache` se uklanja sa `template_redirect`). Nova polja:
  `pz_name_sr`, `pz_bio_sr`, `pz_trivia_sr`, `pz_meta_desc_sr`, `pz_sr_updated`.
- Zajednički JS `resources/scripts/partials/pz-enhance.js`, CSS `resources/styles/pages/pz-v3.css`.
- **Lokalno:** Bud `setPublicPath` je apsolutan za live (`/wp-content/...`), pa lokalno dinamički JS chunk-ovi
  daju 404 (u Playwright testovima se preusmeravaju). `.env` ima CRLF kraj reda — Python skripte moraju da
  skinu `\r`.
- **Srpski tekstovi za top 100 glumaca:** `data/glumci-sr-top100.json` (izvori: engleska Wikipedija i TMDb,
  transkripcija po naslovima srpske Wikipedije). Uvoz: Alati → PZ SEO alati (dry-run pa upis) ili
  `wp pz import-sr <fajl> [--yes]`. Srpski naslov filma u zagradi dodaje se pri prikazu
  (`pzfilm_annotate_sr_titles`), upisani tekst se ne menja.
- **CRLF:** `functions.php`, `tmdbControler.js`, `footer/single/video-popup.blade.php` imaju CRLF krajeve redova.
  Python `open()` ih tiho pretvara u LF - posle izmene skriptom vrati CRLF (`sed -i 's/\r$//; s/$/\r/'`).
- **Release tagovi:** `release-2026-11-14-security` (samo tačka 0), `release-2026-11-14-seo-v3` (sve).
- **Dopuna pre deploy-a (2026-11-14, posle podne):**
  - Limit po IP-u (`pzfilm_rate_limit_or_die`) i na Perplexity endpoint-ima: `call_perplexity` 30/h
    (+ upit do 20.000 znakova), `pzfilm_for_who` i `refresh_movie_description` 20/h, broje se samo
    plaćeni pozivi. Urađeno na `fix/security`, spojeno u `feature/seo-templates-v3`.
  - Ime glumca: `pz_name_sr` = oblik iz GSC pretrage; novo polje `pz_name_alt_sr` (niz) = drugi oblici
    (npr. srpska Wikipedija) → samo u schema `alternateName` (latinica + ćirilica). Meta box + uvoz.
  - Pravilo za biografije: činjenica oko koje se izvori (TMDb, engleska Wikipedija, Wikidata) ne slažu
    ne ide u biografiju. Spisak izbačenih podataka: `docs/DNEVNIK-IZMENA.md`.
  - `admin-tools.php`: nedeljno osvežavanje „Gde gledati“ (`pzfilm_watch_weekly` → paketi
    `pzfilm_watch_refresh_batch`, opcije `pzfilm_watch_auto`, `pzfilm_watch_state`, meta
    `pz_watch_checked_at`) i popunjavanje v3 keša glumaca iz `data/glumci-top100-gsc.csv`
    (`pzfilm_person_prewarm_batch`, opcija `pzfilm_prewarm_state`).
  - Deploy postupak: `docs/DEPLOY.md`. Dnevnik izmena: `docs/DNEVNIK-IZMENA.md`.

## Runda v4 (2026-11-14) — grana `feature/seo-v4`, tag `release-2026-11-14-v4`

- Blog arhive i autori idu kroz `index.blade.php`: kategorija žanra (parent 0) → `category-*`; autor →
  `pages/author/author-archive.blade.php` (glavni upit); ostalo → `pages/blog/*`. /blog/ je WP stranica 244
  (`template-blog`, sopstveni upit, 6 po strani; `seo-controller.php` daje canonical po strani).
- Klasteri: `pzfilm_category_cluster_posts()` (movie-page.php), keš `pzfilm_cluster_{term}_{ver}`, verzija
  `pzfilm_cluster_ver` raste na `save_post_post`. Partial `pages/category/category-clusters.blade.php`.
- Title posta: vrednost iz `YoastSEO()->meta->for_current_page()` (title, open_graph_title), tema ispisuje jednom.
- Novi meta: `pz_birth_hide` (year|all), `pz_birthplace_hide` (glumac), `pz_canonical_to` (film).
- Sortiranje kategorije: ponderisana ocena u `category-list.blade.php`.
- Deploy: `docs/DEPLOY.md`. Pregled tekstova glumaca: `docs/pregled-tekstova-glumaca.md`.

## Runda v4.2 (2026-11-14) — grana `feature/seo-v4.2` (drugi deploy, posle odobrenja igara)

- Kategorije: `category-page.js` više ne menja listu preko fetch/pushState - paginacija i sortiranje su
  obično učitavanje stranice (AdSense pokreće sva mesta na novoj strani).
- Igre: zajednički `partials/game-share.js` (deljenje + GA4 `game_start|game_complete|game_share`),
  tekst ispod igre `pages/games/game-about.blade.php`, blok `pages/category/category-games.blade.php`.
- Pogodi film: niz dana u localStorage `pzfilm_pf_streak`, dan #1 = 2026-08-13, odbrojavanje do ponoći
  (Europe/Belgrade). Filmski kviz: `?zanr=<slug>` (komedija, akcioni, triler, naucna-fantastika).
- Stilovi: `resources/styles/pages/pz-games.css`.

## Runda v4.3 (2026-11-15) — grana `feature/seo-v4.3`, jedan deploy (v4.1 NIJE pronađen)

- `brza-preporuka.php`: `pzfilm_anketa_q1()` (prvo pitanje ankete - jedini izvor), `pzfilm_anketa_url()`,
  `pzfilm_page_url()` (linkovi sa kosom crtom), `pzfilm_pf_day_number()`, `pzfilm_insert_mid_strip()`,
  `PZFILM_CTA_PLACEMENTS`. Komponente: `components/brza-strip.blade.php` (2a), `components/brza-end.blade.php` (2b).
  JS: `partials/brza-strip.js` (globalno iz app.js). CSS: `pages/pz-brza.css`.
- Anketa: parametri p1 (id odgovora 1. pitanja), zanr (mapa `pzfilm_anketa_genre_map()`), slicno (TMDB ID filma sa
  sajta -> red u AI upitu), izvor. Kontekst u `#pz-anketa-ctx`.
- Pogodi film: `pzfilm_guess_pool()`, `pzfilm_guess_title_ok()` (samo latinica/ćirilica), `pzfilm_guess_genres()`,
  endpoint `pzfilm_genre_guess_start` (limit 300/h po IP-u).
- CLS kategorije: poster u `partials/single-movie-card.blade.php` ima width/height.
- **Važno za merenja:** `yarn dev` prepisuje `public/` dev build-om (CSS se ubacuje JS-om) - pre Lighthouse-a ili
  zip-a ugasiti dev server i pokrenuti `yarn build`.

## Runda v4.4 (2026-11-15) — grana `feature/seo-v4.4`, jedan paket (v4.1 urađen ovde)

- H1 kategorija: mapa slug → H1 u `pages/category/category-hero.blade.php` (nova kategorija: stari obrazac).
- `tools/pz-nonlatin-titles.php` (read-only): filmovi čiji naslov nije latinica/ćirilica.
- Tip `movie` ima `has_archive` sa slug-om `single-movie`, pa arhiva zaklanja WP stranicu „Single Movie“ na /single-movie/.

## Runda v4.5 (2026-11-15) — grana `feature/seo-v4.5`

- Bud `setPublicPath('auto')`: CSS url() relativni (fontovi i slike rade i lokalno pod /preporuka-za-film/).
  JS chunk-ovi i dalje uzimaju putanju iz `public-path.js`. Lokalna merenja sada liče na live (fontovi se učitavaju).
- `partials/blog-card.blade.php` - zajednička kartica posta (/blog/, autor, kategorija "Naši blogovi o …").
- `pzfilm_movie_weighted_score()` (brza-preporuka.php) - jedina formula za "Najbolje ocenjeni"; koristi je i
  rezervni predlog ankete (`pzfilm_anketa_fallback` AJAX).
- TMDb slike: uvek `image.tmdb.org` (media.themoviedb.org preusmerava). gtag.js se učitava posle `load`.
- Unbounded font je 259 KB (variable, sva pisma) - najveći preostali teret za LCP; subset preporučen.

## Runda v4.6 (2026-11-15) — grana `feature/seo-v4.6`, poslednja pre deploy-a

- Fontovi: `Unbounded-latin.woff2` (58 KB, Latin + Latin Ext-A + navodnici/crte, težine 400–900) i
  `Unbounded-cyrillic.woff2` (22 KB, unicode-range). Pravljeni alatom `subset-font` (npm, harfbuzz) iz
  `Unbounded-VariableFont_wght.ttf` – alat nije u temi. Rezervni fontovi `Unbounded Fallback` (Arial) i
  `Unbounded Fallback R` (Roboto) sa size-adjust/ascent/descent; svi `font-family: 'Unbounded'` ih imaju u nizu.
- `pzfilm_genre_names()` / `pzfilm_genre_best()` / `pzfilm_genre_plural()` (functions.php) – jedina mapa naziva žanrova.
  `pzfilm_fix_digraphs()` + filter `get_term` (frontend i AJAX) – „LJubavni“ → „Ljubavni“.
- `authors.php` – `pzfilm_author_avatar()`, meta `pz_author_photo`, Person.image, 404 za autora bez postova.
- Block CSS (wp-block-library, global-styles) samo na stranicama sa blokovima (WP 7 štampa global-styles u
  wp_footer i prebacuje u head – zato se uklanja i akcija `wp_footer`).

## Runda v4.7 (2026-11-15) — grana `feature/seo-v4.7`

- Pozadine sekcija iz v4.6 povučene (nema pz-sections.css, section-bg.js ni slika sections/).
- Futer: `.footer-top` (reklama + CTA, obična pozadina) i `.footer-bottom` (slika footer-background.webp).
- Traka: samo pozadina `.pz-brza--a`; „Nastavi“ = var(--Green), bela slova.

## Runda v4.8 (2026-11-15) — grana `feature/seo-v4.8`

- Datumi: `get_serbian_post_date($id, 'published'|'modified')` -> „7. aprila 2026.“ (preko `pzfilm_sr_date`).
  Vreme čitanja: `pzfilm_read_minutes()` / `pzfilm_read_time_label()` (movie_controler.php).
- Oznaka vrste teksta: `pzfilm_post_type_category()` (functions.php) – kartice, hero posta, related, „Na našim listama“.
- Završni blok posta: `components/brza-end.blade.php` (klase `.pz-blog-end*`), placement `blog_kraj`.
- `game-about.blade.php` više nema pravila igre; anketa nema `#pz-progress-label`.

## Runde v4.9 i v4.10 (2026-11-15) — grane `feature/seo-v4.9`, `feature/seo-v4.10`

- Pogodi film: `pogodi-film-v49.php` (tajmer, bodovi na serveru, tabela `pzfilm_pf_results`, kolačić `pz_pid`, niz po žanru).
- Igre: `partials/game-links.blade.php` (pločica igre), `partials/game-panel.js` (panel posle igre), `partials/genre-step.js`
  (korak sa žanrom na Točku/Ili-Ili), `pages/games/game-about.blade.php` (okvir, samo početni ekran: klasa `pz-game-started`).
- Kviz: `MOVIE_DATA_V49` u `data/movie-quiz.js`, pitanja iz podataka (`factQuestions()`), oznaka NOVO 30 dana.
- Obaveštenje: `partials/obavestenje.blade.php`, konstante `PZFILM_OBAVESTENJE_DO` / `_VERZIJA` (brza-preporuka.php).
- v4.10 CSS: `pz-v410.css`; traka u `pz-brza.css` (stari CSS trake u `pz-brza-v47-arhiva.css`, ne učitava se).
- Fotografije: `pzfilm_photo()` (brza-preporuka.php), `resources/images/photos/`; zastavice `pzfilm_flag()` (movie-page.php).
- Gde gledati: `pzfilm_watch_summary()`, `pzfilm_plural()` (movie-page.php).
- Glumac: `pzfilm_person_film_list()`, `pzfilm_person_film_stats()`, `pzfilm_person_occupation()`, `pzfilm_place_of_birth_sr()` (person-page.php).
- Zamenjeni Blade blokovi su zakomentarisani u istom fajlu (traži „zamenjen u v4.10“).

## v4.12 (16.11.2026)

- Fotografija glumca = featured image preko filtera (person-page.php): `pzfilm_person_photo_url($id, 'w185'|'w300'|'h632'|'original')`,
  `pzfilm_person_photo_srcset()`, `pzfilm_person_photo_alt()`; `has_post_thumbnail` i `post_thumbnail_html` filteri. Nema `_thumbnail_id`;
  `get_the_post_thumbnail_url()` za glumca vraća false (WP jezgro) – koristiti `pzfilm_person_photo_url()`.
- Yoast graf glumca: ImageObject `{url}#primaryimage` (filter `wpseo_schema_graph`, prioritet 25).
- `pzfilm_plain_title($post)` (functions.php) – naslov bez HTML entiteta za Blade `{{ }}`.
- `img_caption_shortcode_width` → 0; CSS za slike u postu i „Koji glumac ti je draži?“ (`.pzv`) u `resources/styles/pages/pz-v412.css`.
- GA4 `watch_open` (pz-enhance.js, `data-watch-placement`).

## v4.13 (21.11.2026.)

- `premijere.php`: sekcija „Filmske premijere“. `pzfilm_premieres()` (lista, Europe/Belgrade, filter `pzfilm_premiere_today` samo za testove),
  `pzfilm_premiere_item()`, `pzfilm_premiere_link()` (natpis dugmeta), `pzfilm_premiere_cast_line()` + `pzfilm_sr_instrumental()` (instrumental imena),
  `pzfilm_premiere_partner()` (theme_mod `pz_prem_partner_name|logo|url`), `pzfilm_premieres_purge_home()` (WP Rocket + LiteSpeed).
- Meta na `movie`: `pz_cinema_from`, `pz_cinema_to` (prazno = od + 28 dana), `pz_cinema_distributor`, `pz_cinema_link`, `pz_cinema_blurb` (220).
  `register_post_meta` sa `show_in_rest`; tip `movie` sada ima `show_in_rest` (filter `register_post_type_args`), blok editor isključen za film.
- WP-Cron `pzfilm_premieres_daily` (00:05 Beograd, daily, ispravka posle DST); opcija `pzfilm_premieres_last_purge`.
- Partial `pages/home/home-premijere.blade.php`, CSS `pages/pz-v413.css`. GA4: link sa sopstvenim `data-cta-type` u `[data-pz-cta]` bloku (brza-strip.js).
- `single-movie.js`: `#trejler` u URL-u otvara prozor sa trejlerom.
- Filmovi se prave samo kroz AJAX `save_movie` (tmdb_id + javni nonce); admin nema dugme za to.
- Hover kartica na naslovnoj: `resources/styles/pages/pz-card-fx.css` (klase `.pzfx`, `.pzfx-link`, `.pzfx-poster`, `.pzfx-cta`, `.pzfx-title`,
  `.pzfx--soon`, grupa `.pzfx-group` za senku ostalih). Koriste ga „Filmske premijere“ i `home-sub-hero-categories.blade.php` (boja sjaja
  kategorije je upisana u nizu, `'glow'`, izračunata sa `pzfilm_image_glow_color()`). Kartice filma (`partials/single-movie-card`,
  `app/Template/single-card-template.php`) NEMAJU hover efekat (probano pa vraćeno) – samo `--pz-poster-glow` za boju drop-shadow-a.
- `poster-color.php`: `pzfilm_poster_color()` / `pzfilm_poster_glow_style($id, $var)` (style="--pzfx-glow" ili "--pz-poster-glow"), `pzfilm_image_glow_color($gd)`, meta `pz_poster_color` = "#rrggbb|poster_path",
  red `pzfilm_poster_color_queue`, WP-Cron `pzfilm_poster_color_batch`, opcija `pzfilm_poster_color_seeded`. Prva verzija hover-a: `pz-v413-hover-arhiva.css` (ne učitava se).
- `pzfilm_create_movie_from_tmdb( $tmdb_id, $author_id )` (movie_controler.php): jedino mesto koje pravi `movie` post sa TMDb-a; vraća
  `['post_id','created']` ili WP_Error (`tmdb_not_found`, `tmdb_error`, `invalid_movie`, `insert_failed`). Koriste ga `save_movie` (anketa) i
  plugin „PZ Dodaj film“ (`wp-content/plugins/pz-dodaj-film/`, kopija u `tools/pz-dodaj-film/`; meni Filmovi → Dodaj sa TMDb-a, WP-CLI `wp pz-film add`).

## v4.14 (21.11.2026.)

- Istaknuta kartica „Filmske premijere“ (1 film) = „premijerna ulaznica“: markup u `home-premijere.blade.php` (`.pzprem-ticket`,
  `.pzprem-ticket-bg`, `.pzprem-ticket-main`, `.pzprem-stub*`), CSS `resources/styles/pages/pz-v414.css`. Stara kartica: `pz-v413-feature-arhiva.css` (ne učitava se).
  `--pzprem-tint` = boja postera (`pzfilm_poster_glow_style($id, '--pzprem-tint')`).
- `premijere.php`: nova polja `pz_cinema_distributor_url` (url) i `pz_cinema_distributor_logo` (ID slike, tip sanitizacije `image`:
  `wp_attachment_is_image`, inače prazno; u REST-u string). Izbor loga u meta box-u: `wp_enqueue_media()` + inline skripta na `media-editor`.
- Istaknuta kartica: poster i naslov → `movie_url` (stranica filma), dugme „O filmu“ (uvek taj natpis) → `url` (`pz_cinema_link` ili film).
- `pzfilm_premiere_item()` sada vraća i `movie_url`, `today`, `days_left`, `distributor_url`, `distributor_logo`.
- `pzfilm_premiere_ticket($item)` (kicker, dan, mesec, dan u nedelji, odbrojavanje), `pzfilm_sr_days_word($n)` (dan/dana),
  `pzfilm_premiere_distributor($item, $partner, $h)` (polja filma, pa partner ako je isti naziv; logo i naziv zajedno, alt loga prazan kad postoji naziv – regex, jer filter na sajtu prazan alt menja naslovom stranice), `pzfilm_premiere_backdrop_attrs($id)`.
- Odbrojavanje zavisi od dana: keš naslovne čisti WP-Cron `pzfilm_premieres_daily` u 00:05 (v4.13), pa natpis ne zastareva.

## v4.14 – kampanja Viasat Kino (25.11.2026.)

- `kampanje.php` (require u functions.php posle premijere.php): plaćene kampanje, sve po datumima iz Customizer-a (`pzfilm_premiere_today()`, filter samo za testove).
  - TV red: meta na `movie` `pz_tv_channel`, `pz_tv_airings` (JSON `[{"start":"…+01:00","pz_tv_premiere":bool}]`), `pz_tv_link`, `pz_tv_blurb`, `pz_tv_sponsored` ("1"); REST kao `pz_cinema_*`.
    `pzfilm_tv_row()`, `pzfilm_tv_item()`, `pzfilm_tv_badge()` (termin pre 06:00 = noć prethodnog dana), theme_mod `pz_tv_row_*`. Partial `pages/home/home-premijere-tv.blade.php`.
  - Sponzor žanra: theme_mod `pz_gs_*` (kategorija, slike 1–4 + 2x, URL, interni link, alt, od, do, kampanja), `pzfilm_genre_sponsor($term)`, `pzfilm_genre_sponsor_img()`,
    partial `placements/zanr-sponzor.blade.php` (bez `.ad-slot`, pa ga ad-fallback.js ne dira).
  - Post: `pz_sponsored`, `pz_sponsor_with`, `pz_sponsor_domain`, `pzfilm_sponsored_label()`, `pzfilm_sponsored_rel()` (WP_HTML_Tag_Processor, the_content 99).
  - Keš: `?_ppp=` → DONOTCACHEPAGE + LiteSpeed no-cache; `pzfilm_campaign_purge_all()` na dan početka / dan posle kraja sponzora i pri čuvanju u Prilagodi.
  - Uvoz: `pzfilm_tv_import()`, `pzfilm_tv_parse_csv()`; PZ SEO alati → 5; `wp pz import-tv <fajl> [--yes]`.
- `brza-strip.js`: `ctaParams()` dodaje `campaign`/`creative` iz `data-cta-campaign`/`data-cta-creative`; link pripada najbližem `[data-pz-cta]`; `cta_view` i za visoke blokove.
- CSS `pages/pz-v414-kampanja.css`. Dokumentacija kampanje: `docs/kampanja-viasatkino-dec2026.md`.
- Lokalno testiranje datuma: `wp-content/mu-plugins/pz-test-datum.php` (NIJE u temi): kolačić ili `?pz_test_today=YYYY-MM-DD`.
- Blade: URL sa query stringom u href ide kao `{!! esc_url(...) !!}` (sa `{{ }}` se `&#038;` escapuje dvaput).

## v4.14.1 – kampanja, nov izgled (25.11.2026.)

- Naslovna: `pages/home/home-tv-kampanja.blade.php` (sekcija `.home-tvk`, mesto 2 u `template-home.blade.php`); u `home-premijere.blade.php` je `$pz_tv = null`
  (stari partial `home-premijere-tv.blade.php` se ne koristi). Klase kartica `.tvk-*` + `pzfx` (pz-card-fx.css).
- `pzfilm_campaign_cta($url, $name, $campaign, $utm_content, $internal_label, $internal_url)` – dugme sponzora (spoljni sa UTM-om ili naš sponzorisani tekst).
  Novi theme_mod: `pz_tv_row_subtitle`, `pz_gs_name`. `pzfilm_tv_badge()` vraća i `day`/`time`, item ima `premiere`.
- Animacije kampanje (pz-v414-kampanja.css) su pauzirane dok blok nema klasu `is-in-view` (dodaje je posmatrač GA4 u brza-strip.js) – zbog TBT-a.

## v4.15 – žanrovi filmova (3.12.2026.)

- `movie-genres.php`: `pzfilm_tmdb_genre_map()` (TMDB ID → slug/naziv; 10770 „TV film“ se preskače), `pzfilm_pick_movie_genres()` (do 3, glavni prvi),
  `pzfilm_movie_set_genres()` (kategorije + `_yoast_wpseo_primary_category` + `genres` + `genres_all`; nežanrovske kategorije filma ostaju),
  `pzfilm_movie_genre_terms()` / `pzfilm_movie_primary_genre()` – **koristiti umesto `get_the_category($id)[0]` za film** (WP vraća kategorije po abecedi).
- Pravilo glavnog žanra: Crtani/Dokumentarni uvek; prvi TMDB Ljubavni/Drama/Porodični + ima Horor/Naučna fantastika/Akcioni/Vestern/Triler/Krimi → taj; inače prvi TMDB.
  Ratni namerno nije „jak“ (Openhajmer bi postao ratni).
- Uvoz: `pzfilm_tmdb_movie_payload()` vraća `genres` (naziv glavnog) i `genre_ids`; `pzfilm_create_movie_from_tmdb()` zove `pzfilm_movie_set_genres()`.
- Prelaz postojećih: `pzfilm_genres_run($n, $write)` (filmovi bez `_pz_genres_v`, po ID-ju), `pzfilm_genres_rollback()` (poslednji paket iz opcije
  `pzfilm_genres_last_batch`; stare vrednosti u `_pz_cats_before`, `_pz_genres_before`, `_pz_primary_before`). Admin: PZ SEO alati → 6.
  Automatski: `pzfilm_genres_auto_start()` / `_stop()` / `_batch()` (Action Scheduler hook `pzfilm_genres_auto_batch`, 100 po paketu,
  stanje `pzfilm_genres_auto`, dnevnik promena glavnog žanra `pzfilm_genres_log`), „Vrati sve“ = `pzfilm_genres_rollback_all()`.
  Glavni pokretač je pregledač: AJAX `pzfilm_genres_step` (50 filmova po zahtevu) dok je PZ SEO alati otvoren; zaključavanje `pzfilm_genres_lock`.
  Razlog: na live-u WP-Cron nije pokrenuo nijedan AS paket.
  WP-CLI: `wp pz genres --limit=10 [--yes] [--undo] [--undo-all]`. `_pz_genres_v = skip` = nema TMDB ID-ja ili film nije na TMDB-u.
- Lista kategorije i Pogodi film po žanru: film u **svim** svojim žanrovima, kao TMDB/IMDb (v4.15.2, Pavlova odluka; v4.15.1 je kratko
  imao samo glavni žanr preko `pzfilm_primary_genre_meta_query()` – funkcija ostaje, nigde se ne koristi).
  v4.15.4: `save_post` (100) sinhronizuje `genres`/`genres_all` sa ručnim izborom u editoru (Yoast primarna kategorija).
  v4.15.3: `category-list.blade.php` sortira prvo po `primary` (glavni žanr = ova kategorija ili nema upisan glavni), pa po izabranom sortiranju.

