# Kampanja Viasat Kino, decembar 2026 (`viasatkino_dec2026`)

Prvi plaćeni klijent sajta. Kod je u v4.14 (`kampanje.php`), deploy koraci u `DEPLOY.md` (odeljak „Kampanja Viasat Kino“).

| # | Stavka | Gde | Period na sajtu |
|---|---|---|---|
| 1 | Sponzor žanra „akcioni“: baner 226×338 na svim mestima za karticu među filmovima (3 po strani), umesto AdSense-a | `/category/akcioni/`, sve strane i sortiranja | 1.12.2026 – 31.12.2026 (Prilagodi → „Sponzor žanra“) |
| 2 | Sekcija „Praznični blokbasteri na Viasat Kinu“ (bonus), od v4.14.1 zasebna sekcija na mestu 2, iznad „Filmske premijere“ | Naslovna | 1.12.2026 – 4.1.2027 (Prilagodi → „Filmske premijere – TV red“); film nestaje posle dana poslednjeg termina |
| 3 | Sponzorisani tekst „Šta gledati na Viasat Kinu za praznike“ (bonus), trajno | Novi post, meta box „Sponzorisano“ | od objave, trajno |
| 4 | Instagram karusel, reel, story | Instagram | van sajta |

Termini: `docs/viasatkino-dec2026-termini.json` (uvoz: Alati → PZ SEO alati → 5). Klijent je 2.12.2026 potvrdio ceo raspored:
Istrebljivač 2 (na kanalu se zove tako, ne „Istrebljivač 2049“; polje „Naziv na kanalu“, ispisuje se u TV redu, naslov i URL stranice filma ostaju)
1.1.2027 u 21:00; Krampus – ukleti Božić 23.12. u 21:00 (premijera) i 7.1.2027 u 23:35; Elizijum 2.1.2027 u 23:50; reprize 1.1., 3.1. i 4.1. ostaju.

## Linkovi klijenta po mestima (od v4.14.6, klijent poslao 2.12.2026)

Klijent prati rezultate u svom GA4 po `utm_content`. Linkovi se koriste **tačno ovako**: bez skraćivača, bez dodavanja ili brisanja parametara.
Od v4.14.6 naš kod ne dodaje UTM (stari `add_query_arg` u `kampanje.php` je zakomentarisan); link ide u HTML kroz `esc_url()`, koji `&` piše
kao `&#038;`, a pregledač ga vraća u isti link.

| Mesto | Podešavanje (Prilagodi) | Link |
| --- | --- | --- |
| Sekcija na naslovnoj (logo, „Ceo praznični program“, dugme „Poseti Viasat Kino“) | TV red → Link za sekciju na naslovnoj | `https://viasatkino.rs/filmski-odabiri?utm_source=preporukazafilm&utm_medium=display&utm_campaign=viasatkino_praznici_dec2026&utm_content=naslovna_sekcija` |
| Baner na stranama akcionih filmova (baner i dugme ispod njega) | Sponzor žanra → Link za baner | `https://viasatkino.rs/filmski-odabiri?utm_source=preporukazafilm&utm_medium=display&utm_campaign=viasatkino_praznici_dec2026&utm_content=baner_akcija` |
| Prozor „Gde gledati“ na stranicama filmova (dugme) | TV red → Link za prozor Gde gledati | `https://viasatkino.rs/filmski-odabiri?utm_source=preporukazafilm&utm_medium=display&utm_campaign=viasatkino_praznici_dec2026&utm_content=gde_gledati` |
| Sponzorisani tekst | tekst posta, Pavle upisuje ručno | `https://viasatkino.rs/filmski-odabiri?utm_source=preporukazafilm&utm_medium=sponsored&utm_campaign=viasatkino_praznici_dec2026&utm_content=sponzorisani_tekst` |

Klijentov `utm_campaign` je `viasatkino_praznici_dec2026`; naš GA4 parametar `campaign` ostaje `viasatkino_dec2026` (podaci od 1.12. idu pod njim).
Kartice filmova u sekciji na naslovnoj i dalje vode na naše stranice filmova.

Provera 2.12.2026 (lokalno, klik u pregledaču, adresa novog taba upoređena znak po znak): naslovna „Ceo praznični program“, logo i dugme =
`naslovna_sekcija` ✓; akcioni baner i dugme ispod banera = `baner_akcija` ✓; Krampus „Gde gledati“ = `gde_gledati` ✓. U HTML-u nema drugih
`utm_` parametara ka Viasat Kinu (ostali `utm_` u HTML-u su naši postojeći interni oglasi, `utm_campaign=adsense`).

### Odlazni klikovi (GA4 Enhanced measurement)

Uključeni: gtag.js sajta (`G-LVKSE9X06E`) sadrži `__ogt_auto_events` sa `vtp_enableOutboundClick: true` (provereno 2.12.2026).
Svaki klik na link ka drugom domenu GA4 beleži kao događaj `click` sa `link_url` (ceo link, sa `utm_content`), `link_domain`, `outbound: true`.
Zato klikovi u sponzorisanom tekstu nemaju poseban `cta_click`; broje se preko `click` / `link_url`.
Klikovi na naše tri pozicije šalju i `cta_click` i `click` (dva različita događaja, ne sabirati ih).

## GA4 događaji

Isti događaji kao ostala CTA mesta na sajtu (`brza-strip.js`, bez nove skripte). Svi događaji ove kampanje imaju `campaign: viasatkino_dec2026`.

| Događaj | `placement` | `cta_type` | Ostali parametri | Kada se šalje |
|---|---|---|---|---|
| `cta_view` | `zanr_sponzor` | `baner` | `campaign`, `creative` (`v1`, `v2`), `slot` (1–3) | **Jednom po mestu** (od v4.14.3), kad taj baner uđe u ekran (pola banera vidljivo). Strana sa 3 mesta šalje do 3 `cta_view`, svaki sa oznakom svog banera. |
| `cta_click` | `zanr_sponzor` | `baner` | `campaign`, `creative` (`v1`, `v2`), `slot`, `link` | Klik na baner (svako mesto) |
| `cta_view` | `home_tv` | `kartica` | `campaign` | Jednom po učitavanju naslovne, kad je TV red bar napola vidljiv (ili zauzima pola ekrana) |
| `cta_click` | `home_tv` | `kartica` | `campaign`, `link` | Klik na karticu filma koja vodi na stranicu filma |
| `cta_click` | `home_tv` | `procitaj` | `campaign`, `link` | Klik na karticu filma koja vodi na naš tekst (polje „Link ka tekstu“ upisano: „Pročitaj više“ / „Pročitaj recenziju“) |
| `cta_click` | `home_tv` | `logo` | `campaign`, `link` | Klik na logo/naziv sponzora (samo kad je URL sponzora upisan) |
| `cta_click` | `home_tv` | `dugme` | `campaign`, `link` | Dugme sekcije („Ceo praznični program“ na naš tekst / „Poseti Viasat Kino“ na link klijenta `naslovna_sekcija`) |
| `cta_click` | `home_tv` | `program` | `campaign`, `link` | Tekstualni link „Ceo praznični program“ u zaglavlju sekcije, desno od loga (od v4.14.6, samo kad je link upisan) |
| `cta_click` | `zanr_sponzor` | `dugme` | `campaign`, `creative`, `link` | Dugme ispod banera („Pogledaj program“ / „Poseti Viasat Kino“, link klijenta `baner_akcija`) |
| `cta_view` | `film_tv` | `dugme` | `campaign` | Prozor „Gde gledati“ na filmu sa terminom na TV-u: blok „Na TV-u“ uđe u ekran (od v4.14.5) |
| `cta_click` | `film_tv` | `dugme` | `campaign`, `link` | Dugme „Ceo praznični program“ / „Poseti Viasat Kino“ u „Gde gledati“ (link klijenta `gde_gledati`) |

Bioskopski red i dalje šalje `home_premijere` (bez `campaign`); klik u TV redu se ne broji i kao `home_premijere`.
Do v4.14.5 naš kod je dodavao svoj UTM (`utm_campaign=viasatkino_dec2026`, `utm_content=akcioni_kartica` / `akcioni_dugme` / `naslovna_dugme` / `film_gde_gledati`); od v4.14.6 se koristi samo link klijenta.

## Izveštaj za klijenta (traži: klikovi po pozicijama, page views, Instagram)

Veza našeg `placement` i klijentovog `utm_content` (isti klik se vidi kod nas kao `placement`, kod klijenta kao `utm_content`):

| Naš `placement` | Klijentov `utm_content` | Gde je u kodu |
| --- | --- | --- |
| `home_tv` | `naslovna_sekcija` | `home-tv-kampanja.blade.php` (logo, „Ceo praznični program“, dugme; kartice filmova vode na naše stranice) |
| `zanr_sponzor` | `baner_akcija` | `placements/zanr-sponzor.blade.php` (baner i dugme ispod) |
| `film_tv` | `gde_gledati` | `pages/single-movie/sm-where-to-watch.blade.php` (dugme u bloku „Na TV-u“) |
| odlazni klik `click` sa `link_url` koji sadrži `sponzorisani_tekst` | `sponzorisani_tekst` | tekst posta (ručno) |

Šta klijent traži i kako se dobija (GA4 → Explore → Free form; period 1.12.2026 – 4.1.2027, baner do 31.12.2026):

1. **Klikovi po pozicijama (`utm_content`).**
   - Naslovna, baner, Gde gledati: Rows `Placement`, Columns `CTA type`, Values `Event count`, `Total users`.
     Filteri: `Event name` exactly matches `cta_click`, `Kampanja` exactly matches `viasatkino_dec2026`.
     Spoljni klikovi ka Viasat Kinu su `CTA type` = `logo`, `program`, `dugme` (`home_tv`); `baner`, `dugme` (`zanr_sponzor`); `dugme` (`film_tv`).
     Klikovi na kartice filmova (`kartica`, `procitaj`) vode na naše stranice i ne idu u broj klikova ka klijentu.
     Napomena: dok link nije upisan (do v4.14.6 na live-u), `dugme` je vodilo na naš sponzorisani tekst; deli se po datumu (kolona `Date`).
   - Sponzorisani tekst: Rows `Link URL`, Values `Event count`, `Total users`; filteri `Event name` exactly matches `click`,
     `Link URL` contains `sponzorisani_tekst`. (Dimenzija `Link URL` postoji u GA4 bez podešavanja, jer je deo Enhanced measurement-a.)
   - Provera sa druge strane: isti filter `Link URL` contains `naslovna_sekcija` / `baner_akcija` / `gde_gledati` daje odlazne klikove po
     poziciji i iz `click` događaja; broj treba da bude blizu `cta_click` (razlika = blokatori, otvaranje u novom tabu srednjim klikom).
2. **Page views stranica na kojima je oglas i sponzorisanog posta.** Rows `Page path and screen class`, Values `Views`, `Total users`;
   filter `Event name` exactly matches `page_view` i jedan od:
   - naslovna: `Page path` exactly matches `/` (sekcija je na naslovnoj 1.12.2026 – 4.1.2027);
   - baner: `Page path` begins with `/category/akcioni/` (1.–31.12.2026);
   - Gde gledati: `Page path` contains jedan od slugova 11 filmova iz kampanje (`/single-movie/krampus/` …), period dok film ima termin;
     viđeni prikazi samog bloka: `cta_view`, `Placement` = `film_tv`;
   - sponzorisani post: `Page path` exactly matches putanji posta; dodati `Average engagement time per active user`.
3. **Instagram insights** za svaku objavu (karusel, reel, story): doseg, prikazi, interakcije, klikovi na link (story link sticker, link u bio-u).
   Iz Instagram aplikacije ili Meta Business Suite → Insights → Sadržaj; van GA4, prepisuje se u izveštaj po objavi.

## Custom dimenzije (GA4 Admin → Custom definitions)

| Dimenzija | Scope | Parametar | Status |
|---|---|---|---|
| Placement | Event | `placement` | koristi se od v4.3 (proveriti da postoji) |
| CTA type | Event | `cta_type` | koristi se od v4.3 (proveriti da postoji) |
| **Kampanja** | Event | `campaign` | **napraviti pre 1.12.2026**; GA4 ne puni dimenziju unazad |
| **Kreativa** | Event | `creative` | **napraviti pre 1.12.2026** (od v4.14.3 se smenjuju dva banera, v1 i v2) |
| Mesto (opciono) | Event | `slot` | redni broj mesta na strani (1–3) |

## Izveštaj posle kampanje (GA4 → Explore → Free form)

Period: 1.12.2026 – 31.12.2026 (TV red do 4.1.2027). U svim tabelama filter `campaign` exactly matches `viasatkino_dec2026`.

1. **Prikazi stranica sa banerom.** Od v4.14.3 `cta_view` se šalje po mestu (do 3 po strani), pa se stranice broje preko `page_view`:
   `Event name` = `page_view`, `Page path` begins with `/category/akcioni/`, period 1.–31.12.2026 (sve strane kategorije u tom periodu imaju
   samo banere Viasat Kina). Metrika `Event count` = prikazi stranica sa oglasom, `Total users` = posetioci.
   **Viđeni prikazi banera:** `Event name` = `cta_view`, `Placement` = `zanr_sponzor`, metrika `Event count` (jedan po baneru koji je ušao u ekran).
2. **Klikovi na baner.** `Event name` = `cta_click`, `Placement` = `zanr_sponzor`; metrika `Event count` (i `Total users`).
   CTR = klikovi / prikazi iz tačke 1. Ako je URL sponzora upisan, klikovi se vide i kod klijenta po UTM-u (`utm_campaign=viasatkino_dec2026`).
2a. **Poređenje banera (v1 i v2).** Explore → Free form. Redovi: dimenzija `Kreativa` (`creative`). Vrednosti: `Event count`.
   Filteri: `Placement` = `zanr_sponzor`, `Kampanja` = `viasatkino_dec2026`. Dodati kolonu `Event name` (ili dve tabele: `cta_view` i `cta_click`).
   CTR po baneru = `cta_click` / `cta_view` za isti `creative`. Kad se upiše URL sponzora, isto se vidi i kod klijenta preko UTM-a, ali UTM ne razlikuje banere.
3. **Klikovi na TV red.** `Event name` = `cta_click`, `Placement` = `home_tv`; dimenzija `CTA type` (kartica / procitaj / logo).
   Prikazi TV reda: `cta_view`, `Placement` = `home_tv`.
4. **Pregledi sponzorisanog teksta.** `Event name` = `page_view`, `Page path` = putanja posta; metrike `Views`, `Total users`,
   `Average engagement time`. (Post nema poseban događaj; oznaka „Sponzorisano“ je u HTML-u.)
5. **Instagram:** statistika iz Instagram Insights (karusel, reel, story), van GA4.

## Gde je šta u kodu

- v4.14.5: `pzfilm_tv_watch_block()` (kampanje.php) → blok „Na TV-u“ u `pages/single-movie/sm-where-to-watch.blade.php`; na filmu ništa ne treba dodavati osim termina (uvoz).

- `kampanje.php`: polja `pz_tv_*` (REST), `pzfilm_tv_row()`, `pzfilm_tv_badge()`, Customizer (TV red, Sponzor žanra), `pzfilm_genre_sponsor()`,
  meta box „Sponzorisano“ (`pz_sponsored`, `pz_sponsor_with`, `pz_sponsor_domain`), `rel="sponsored noopener"` na linkovima ka domenu sponzora,
  no-cache za `?_ppp=`, čišćenje keša na dan početka i dan posle kraja sponzora žanra, `pzfilm_tv_import()`.
- `resources/views/pages/home/home-premijere-tv.blade.php`, `resources/views/placements/zanr-sponzor.blade.php`,
  `resources/styles/pages/pz-v414-kampanja.css`; izmene u `home-premijere.blade.php`, `category-list.blade.php`, `single-blog-content.blade.php`, `brza-strip.js`.

## Rotacija banera (v4.14.3)

- U „Sponzor žanra“ su dva banera: Slika 1 = v1 (`KINO-Holiday Blockbusters_Banner-226x338`), Slika 2 = v2 (`…-V2`). Alt isti za oba.
- Raspored se bira na serveru pri generisanju strane (`pzfilm_genre_sponsor_plan()`): nasumično, ali na strani sa 2+ mesta uvek bar dva različita
  banera (3 mesta = 2 + 1). Jedan baner u podešavanju = isti na svim mestima.
- **Koliko dugo stoji jedan raspored:** dok se keš te strane ne obnovi. WP Rocket podrazumevano briše keš stranica posle 10 sati
  (WP Rocket → Napredna pravila / Cache lifespan; proveriti vrednost na live-u), a stranu kategorije briše i kad se objavi ili izmeni film ili post
  iz te kategorije. LiteSpeed Cache podrazumevano drži javne stranice 7 dana (Cache → TTL → Default Public Cache TTL 604800), osim kad
  ga WP Rocket/tema ili izmena posta očiste. Tema čisti ceo keš 1.12. i 1.1. i pri čuvanju u Prilagodi. Ako na live-u radi samo LiteSpeed
  sa podrazumevanim TTL-om, raspored po strani može da stoji i nedelju dana; za češću promenu smanjiti TTL (npr. 36000 = 10 h).
