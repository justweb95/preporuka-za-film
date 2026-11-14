# Deploy – runda „SEO šabloni v3“ (2026-11-14)

Dva paketa, ovim redom. Drugi ide tek kad je prvi proveren na live-u.

| # | Zip | Grana / tag | Sadržaj |
|---|---|---|---|
| 1 | `preporuka-za-film.v3.1-security.zip` | `fix/security` / `release-2026-11-14-security` | Samo bezbednost: TMDb token na serveru, `save_movie` i `refresh_movie_people` sa nonce-om i limitom po IP-u, limit po IP-u za Perplexity (`call_perplexity`, `pzfilm_for_who`, `refresh_movie_description`) |
| 2 | `preporuka-za-film.v3.1-full.zip` | `feature/seo-templates-v3` / `release-2026-11-14-seo-v3` | Sve iz paketa 1 + B1, B2, B3, nedeljno osvežavanje „Gde gledati“, keš glumaca, srpski tekstovi |

Zip-ovi su na Desktop-u (`C:\Users\Pavle\Desktop`). Paketi `v3-security` / `v3-full` od 14.11. u 00:59 / 03:40 su zastareli – ne koristiti ih.

## Pre deploy-a

1. Napravi rezervnu kopiju trenutne teme na live-u (preuzmi folder `wp-content/themes/preporuka-za-film`) i baze.
2. U `wp-config.php` na live-u dodaj (ako već nije) `define( 'PZ_TMDB_TOKEN', '...' );`. Bez toga tema koristi token iz `.env`, što radi, ali token treba rotirati jer je ranije bio u JS bundle-u.
3. `.env` na live-u se ne dira (nije u zip-u).

## Paket 1 – bezbednost

1. Otpakuj `v3.1-security.zip` preko teme (cPanel / FTP); fajlovi su u korenu zip-a.
2. WP Rocket → Očisti keš.
3. Provera (inkognito prozor):
   - anketa do kraja vraća 5 filmova; napredna preporuka u profilu radi;
   - stranica filma: opis i „Za koga je / nije“ se učitavaju;
   - DevTools → Network: nema zahteva ka `api.themoviedb.org` iz browsera.
4. Limit po IP-u čita `REMOTE_ADDR`. Live je danas na LiteSpeed-u bez proksija, pa je to pravi IP posetioca. Ako se kasnije uvede Cloudflare ili drugi proksi, limit treba prebaciti na pravi IP (`CF-Connecting-IP`), inače svi posetioci dele jedan limit.

## Paket 2 – sve ostalo

1. Otpakuj `v3.1-full.zip` preko teme, pa WP Rocket → Očisti keš.
2. Alati → PZ SEO alati:
   1. „1. Dopuna filmova“ → **Pokreni / nastavi**. Radi u pozadini (Alati → Scheduled Actions, grupa `pzfilm`). Ako WP-Cron ne radi, koristi „Ručni korak“.
   2. „Gde gledati – nedeljno“: status treba da bude **uključeno**, sa zakazanim sledećim prolazom (noću u 03:30). Prvi nedeljni prolaz posle dopune uglavnom ništa ne radi jer su podaci sveži.
   3. „3. Uvoz srpskih tekstova“: izaberi `data/glumci-sr-top100.json` (iz teme) → **Pregled (dry-run)** → proveri da nema grešaka → **Upiši**.
   4. „4. Keš glumaca“ → **Popuni keš za glumce iz CSV-a**.
   5. „2. Na našim listama“ → **Indeksiraj sve postove**.
3. Provera (inkognito): 3–4 stranice filmova (H1, „Gde gledati“, trejler) i glumaca (Džejson Stejtam, Hali Beri: srpsko ime, biografija, filmografija bez JS-a); view-source: jedan `<title>`, jedan canonical, JSON-LD Person ima `alternateName`.
4. Search Console: zatraži indeksiranje za 5–10 najvažnijih URL-ova glumaca.

## Posle deploy-a – duplikati filmova (samo izveštaj)

`tools/pz-suspicious-movies.php` je read-only (ništa ne briše i ne menja). Treba mu WP-CLI (cPanel → Terminal):

```
wp eval-file wp-content/themes/preporuka-za-film/tools/pz-suspicious-movies.php verify 200
```

CSV ide u `wp-content/uploads/pz-reports/`. Odluka posle pregleda – bez brisanja i bez 301.

## Vraćanje (revert)

- **Najbrže:** otpakuj rezervnu kopiju teme (korak 1 pre deploy-a) i očisti WP Rocket keš. Podaci upisani u bazu (meta polja `pz_*`, opcije `pzfilm_*`) ostaju i ne smetaju staroj temi.
- Ugasi nedeljno osvežavanje pre vraćanja (PZ SEO alati → Isključi) ili posle vraćanja obriši akcije `pzfilm_watch_weekly` u Alati → Scheduled Actions.
- **Git:** paket 2 → vrati se na tag `release-2026-11-14-security`; paket 1 → na commit pre njega (`git log release-2026-11-14-security`), pa `yarn build` i novi zip.
