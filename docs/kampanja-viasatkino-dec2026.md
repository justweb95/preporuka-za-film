# Kampanja Viasat Kino, decembar 2026 (`viasatkino_dec2026`)

Prvi plaćeni klijent sajta. Kod je u v4.14 (`kampanje.php`), deploy koraci u `DEPLOY.md` (odeljak „Kampanja Viasat Kino“).

| # | Stavka | Gde | Period na sajtu |
|---|---|---|---|
| 1 | Sponzor žanra „akcioni“: baner 226×338 na svim mestima za karticu među filmovima (3 po strani), umesto AdSense-a | `/category/akcioni/`, sve strane i sortiranja | 1.12.2026 – 31.12.2026 (Prilagodi → „Sponzor žanra“) |
| 2 | Sekcija „Praznični blokbasteri na Viasat Kinu“ (bonus), od v4.14.1 zasebna sekcija na mestu 2, iznad „Filmske premijere“ | Naslovna | 1.12.2026 – 4.1.2027 (Prilagodi → „Filmske premijere – TV red“); film nestaje posle dana poslednjeg termina |
| 3 | Sponzorisani tekst „Šta gledati na Viasat Kinu za praznike“ (bonus), trajno | Novi post, meta box „Sponzorisano“ | od objave, trajno |
| 4 | Instagram karusel, reel, story | Instagram | van sajta |

Termini: `docs/viasatkino-dec2026-termini.json` (uvoz: Alati → PZ SEO alati → 5). Sporno (čeka klijenta): Elysium 2.1. 23:50 (tabela) ili 23:00 (tekst);
Blade Runner 2049 („Istrebljivač 2“) 1.1. u 21:00 postoji samo u tekstu. Link ka stranici Viasat Kina i Instagram nalog klijent šalje naknadno;
dok link ne stigne, baner vodi na naš sponzorisani tekst (bez UTM-a), a logo u TV redu nije link.

## GA4 događaji

Isti događaji kao ostala CTA mesta na sajtu (`brza-strip.js`, bez nove skripte). Svi događaji ove kampanje imaju `campaign: viasatkino_dec2026`.

| Događaj | `placement` | `cta_type` | Ostali parametri | Kada se šalje |
|---|---|---|---|---|
| `cta_view` | `zanr_sponzor` | `baner` | `campaign`, `creative` (redni broj slike: 1–4) | **Jednom po učitavanju stranice**, kad prvi baner na strani uđe u ekran (pola banera vidljivo). Ostala dva mesta na istoj strani ne šalju novi `cta_view`. |
| `cta_click` | `zanr_sponzor` | `baner` | `campaign`, `creative`, `link` | Klik na baner (svako mesto) |
| `cta_view` | `home_tv` | `kartica` | `campaign` | Jednom po učitavanju naslovne, kad je TV red bar napola vidljiv (ili zauzima pola ekrana) |
| `cta_click` | `home_tv` | `kartica` | `campaign`, `link` | Klik na karticu filma koja vodi na stranicu filma |
| `cta_click` | `home_tv` | `procitaj` | `campaign`, `link` | Klik na karticu filma koja vodi na naš tekst (polje „Link ka tekstu“ upisano: „Pročitaj više“ / „Pročitaj recenziju“) |
| `cta_click` | `home_tv` | `logo` | `campaign`, `link` | Klik na logo/naziv sponzora (samo kad je URL sponzora upisan) |
| `cta_click` | `home_tv` | `dugme` | `campaign`, `link` | Dugme sekcije („Ceo praznični program“ / „Poseti Viasat Kino“, UTM `utm_content=naslovna_dugme`) |
| `cta_click` | `zanr_sponzor` | `dugme` | `campaign`, `creative`, `link` | Dugme ispod banera („Pogledaj program“ / „Poseti Viasat Kino“, UTM `utm_content=akcioni_dugme`) |

Bioskopski red i dalje šalje `home_premijere` (bez `campaign`); klik u TV redu se ne broji i kao `home_premijere`.
Spoljni link banera (kad se upiše URL sponzora): `utm_source=preporukazafilm&utm_medium=display&utm_campaign=viasatkino_dec2026&utm_content=akcioni_kartica`.

## Custom dimenzije (GA4 Admin → Custom definitions)

| Dimenzija | Scope | Parametar | Status |
|---|---|---|---|
| Placement | Event | `placement` | koristi se od v4.3 (proveriti da postoji) |
| CTA type | Event | `cta_type` | koristi se od v4.3 (proveriti da postoji) |
| **Kampanja** | Event | `campaign` | **napraviti pre 1.12.2026**; GA4 ne puni dimenziju unazad |
| Kreativa (opciono) | Event | `creative` | za poređenje banera ako ih bude više |

## Izveštaj posle kampanje (GA4 → Explore → Free form)

Period: 1.12.2026 – 31.12.2026 (TV red do 4.1.2027). U svim tabelama filter `campaign` exactly matches `viasatkino_dec2026`.

1. **Prikazi stranica sa banerom.** Dimenzije: `Placement`, `Page path and screen class` (opciono). Metrika: `Event count`.
   Filteri: `Event name` = `cta_view`, `Placement` = `zanr_sponzor`. Broj = koliko puta je učitana strana kategorije na kojoj je baner ušao u ekran
   (jedan događaj po učitavanju). Za „prikazi stranica sa oglasom“ bez uslova vidljivosti: `Event name` = `page_view`,
   `Page path` begins with `/category/akcioni/`, isti period (to je gornja granica; `cta_view` je viđeni prikaz).
2. **Klikovi na baner.** `Event name` = `cta_click`, `Placement` = `zanr_sponzor`; metrika `Event count` (i `Total users`).
   CTR = klikovi / prikazi iz tačke 1. Ako je URL sponzora upisan, klikovi se vide i kod klijenta po UTM-u (`utm_campaign=viasatkino_dec2026`).
3. **Klikovi na TV red.** `Event name` = `cta_click`, `Placement` = `home_tv`; dimenzija `CTA type` (kartica / procitaj / logo).
   Prikazi TV reda: `cta_view`, `Placement` = `home_tv`.
4. **Pregledi sponzorisanog teksta.** `Event name` = `page_view`, `Page path` = putanja posta; metrike `Views`, `Total users`,
   `Average engagement time`. (Post nema poseban događaj; oznaka „Sponzorisano“ je u HTML-u.)
5. **Instagram:** statistika iz Instagram Insights (karusel, reel, story), van GA4.

## Gde je šta u kodu

- `kampanje.php`: polja `pz_tv_*` (REST), `pzfilm_tv_row()`, `pzfilm_tv_badge()`, Customizer (TV red, Sponzor žanra), `pzfilm_genre_sponsor()`,
  meta box „Sponzorisano“ (`pz_sponsored`, `pz_sponsor_with`, `pz_sponsor_domain`), `rel="sponsored noopener"` na linkovima ka domenu sponzora,
  no-cache za `?_ppp=`, čišćenje keša na dan početka i dan posle kraja sponzora žanra, `pzfilm_tv_import()`.
- `resources/views/pages/home/home-premijere-tv.blade.php`, `resources/views/placements/zanr-sponzor.blade.php`,
  `resources/styles/pages/pz-v414-kampanja.css`; izmene u `home-premijere.blade.php`, `category-list.blade.php`, `single-blog-content.blade.php`, `brza-strip.js`.
