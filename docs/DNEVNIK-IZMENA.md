# Dnevnik izmena

Jedan red po izmeni: datum, šablon/deo sajta, šta je bilo, šta je sada. Najnovije na vrhu.

| Datum | Šablon / deo | Šta je bilo | Šta je sada |
|---|---|---|---|
| 2026-11-15 | Kategorije – H1 (v4.1) | „Najbolji komedija filmovi“, „Najbolji naučna fantastika filmovi“, „Najbolji drama filmovi“, „Najbolji blog/uncategorized/nepoznato filmovi“ | Gramatički ispravno uz ključnu reč: „Najbolje komedije“, „Najbolji filmovi naučne fantastike“, „Najbolje drame“, „Najbolji trileri“, „Najbolji vesterni“, „Najbolji filmovi fantastike“, „Najbolji filmovi misterije“, „Blog o filmovima“, „Filmovi bez kategorije“, „Filmovi nepoznatog žanra“; Yoast title/opis nepromenjeni |
| 2026-11-15 | Glumci – tekstovi (v4.1) | – | Provereno: JSON = CSV (100/100 TMDb ID), svih 100 sa biografijom 150–250 reči i 3–5 zanimljivosti sa izvorom; uvoz je prvi korak posle upload-a (DEPLOY.md) |
| 2026-11-15 | /single-movie/ (stranica 16 na live-u) – nalaz | – | Filmovi NE nasleđuju Yoast robots/canonical/title te stranice (test lokalno: noindex/canonical/title na stranici → film nepromenjen). Adresu /single-movie/ zaklanja arhiva tipa „movie“ (has_archive, isti slug). Ne stavljati je na noindex; filmovima upravlja Yoast → Tipovi sadržaja → Filmovi |
| 2026-11-15 | Duplikati – nalaz | – | 535/536/537 „Undefined“ = stvarni film „Undefined“ (TMDb 1364467, 2022), uneto 3 puta, svi u movie-sitemap; 536 i 537 imaju isti slug, na adresi se prikazuje 536. Post 625 „Hitler's DNA: Blueprint of a Dictator“ (TMDb 1580194) – TMDb ga ne nalazi, stranica radi bez opisa. Polje canonical 619 → 618 radi (provereno, nije upisano) |
| 2026-11-15 | Filmovi na drugom pismu – spisak | – | 8 lokalno (551–554, 608–610, 714); read-only `tools/pz-nonlatin-titles.php` za live (sa engleskim naslovom sa TMDb-a) |
| 2026-11-14 | Kategorija – CLS | Lighthouse CLS 0,153–0,234 (kartice su rasle kad poster stigne; poster bez dimenzija) | Poster u kartici ima width/height 300×450 → CLS 0 (3 merenja); reklamna mesta netaknuta |
| 2026-11-14 | Kategorija – stari AJAX kod | Obrisan u v4.2 | Vraćen kao komentar u category-page.js (linije 114–196) sa uputstvom za vraćanje |
| 2026-11-14 | Više ili manje | Traku sa porukom prekrivala fiksna reklama (~31 px) | Traka 10 px iznad reklame na svim desktop širinama |
| 2026-11-14 | Pogodi film | U igri i ponuđenim naslovima i filmovi sa naslovom na drugom pismu | Samo latinica/ćirilica (lokalno izbačeno 8: kineski, tamilski, telugu) |
| 2026-11-14 | Pogodi film – po žanru | – | /pogodi-film/?zanr=<slug>: neograničeno zagonetki iz žanra (bez niza i liste); canonical /pogodi-film/ |
| 2026-11-14 | Filmski kviz – žanr | Samo preko linka sa kategorije | Izbor žanra na samoj stranici (komedija, akcioni, triler, naučna fantastika) |
| 2026-11-14 | Ili-Ili, Točak sreće | 2 H1 | 1 H1 (naslov rezultata i drugi naslov su H2) |
| 2026-11-14 | Brza preporuka – kategorija | Red „Ne možeš se odlučiti? koristi nasu AI pretragu“ (H2) + blok „Filmske igre“ (v4.2) | Traka „Prvo pitanje“ sa žanrom (jedini poziv) |
| 2026-11-14 | Brza preporuka – film | Traka „Ne napuštaj sajt…/Probaj Besplatno“; na dnu Ili-Ili + Više ili manje | Traka „Prvo pitanje“ sa žanrom + „nešto slično ovom filmu“; na dnu Brza preporuka + Više ili manje |
| 2026-11-14 | Brza preporuka – post | Red „Igraj: Pogodi film dana“ | Traka u sredini (pre H2 najbližeg polovini, uz 4+ H2) + završni blok sa „Pogodi film dana #N“ / niz i odbrojavanje |
| 2026-11-14 | Brza preporuka – ostalo | Dugme „Anketa“ na 404, „POČNI ODMAH“ u futeru | Traka na 404 i praznoj pretrazi; red na glumcu; dugme u zaglavlju (i telefon); futer „Brza preporuka“ |
| 2026-11-14 | Anketa | Uvek od 1. pitanja | Prihvata p1, zanr, slicno, izvor; sa p1 kreće od 2. pitanja; „Pitanje X od 6“; „Nije to? Daj drugi predlog“; canonical /anketa/ |
| 2026-11-14 | GA4 | game_* događaji | + cta_view, cta_click (placement, cta_type), anketa_result_click; game_start/complete ankete sa izvor i p1 |
| 2026-11-14 | Interni linkovi | /anketa, /ili … bez kose crte | Svi u šablonima sa kosom crtom (/anketa/, /ili/, …) |
| 2026-11-14 | Kategorija – paginacija i „Sortiraj po“ | Lista se menjala preko fetch + pushState (stranica se ne učitava iznova; na strani 2 se reklamna mesta nisu pokretala) | Obično učitavanje cele stranice; isti URL-ovi (`/page/N/?sort=…`); posle klika sva vidljiva mesta dobijaju `adsbygoogle.push` |
| 2026-11-14 | Igre – tekst (filmski kviz, pogodi film, više ili manje, anketa) | ~80 reči u HTML-u, bez pravila i linkova | Uvod, „Kako se igra“ (pravila iz koda), „Ostale filmske igre“, 2–3 linka ka listama/kategorijama (150–160 reči), renderovano na serveru |
| 2026-11-14 | Više ili manje – H1 i dugmad | „Vise ili Manje?“, „Vise“, „Pocni igru“ | „Više ili manje?“, „Više“, „Počni igru“ |
| 2026-11-14 | Igre – deljenje | – | „Podeli rezultat“ (Web Share / clipboard) sa UTM linkom; Pogodi film: kvadratići po pokušaju + broj dana, bez naslova |
| 2026-11-14 | Pogodi film dana – navika | Samo „već si odigrao“ | Niz uzastopnih dana (localStorage) i odbrojavanje do nove zagonetke (ponoć po vremenu sajta), linkovi ka drugim igrama |
| 2026-11-14 | Kategorija žanra / post – igre | – | Blok „Filmske igre“ na 1. strani kategorije (uz „Igraj {žanr} kviz“ gde postoji); na postu „Igraj: Pogodi film dana“ |
| 2026-11-14 | Filmski kviz – žanr | – | `?zanr=komedija|akcioni|triler|naucna-fantastika` filtrira filmove u kvizu; canonical ostaje /filmski-kviz/ |
| 2026-11-14 | GA4 | Samo page_view | `game_start`, `game_complete` (score, …), `game_share` (method), parametar `game_name` |
| 2026-11-14 | Blog – /blog/ | H1 „Blog“, title početne, opis kviza; /blog/page/2/ canonical na /blog/ | H1 „Blog: top liste i recenzije filmova“, title „Blog o Filmovima: Top Liste, Recenzije i Vesti - Preporuka Za Film“, sopstveni opis; svaka strana sopstveni canonical |
| 2026-11-14 | Blog – arhive top liste / recenzije / vesti | H1 „Blog“ | H1 „Top liste filmova“ / „Recenzije filmova“ / „Filmske vesti“ (Yoast title i opis nepromenjeni) |
| 2026-11-14 | Kategorija žanra | H1 „Najbolji LJubavni filmovi“; nema veze ka listama | H1 malim slovima („Najbolji ljubavni filmovi“); blok „Naše liste i recenzije“ (do 8 postova iz žanra ili koji pominju njegove filmove, samo 1. strana) |
| 2026-11-14 | Kategorija – sortiranje „Najbolje ocenjeni“ | Sirova ocena bez praga glasova (film sa par glasova na vrhu) | Ponderisana ocena (m = 300 glasova, C = 6,5); isti ?sort= i URL-ovi |
| 2026-11-14 | Post (lista/recenzija) | Title sa sufiksom „ – Kompletan Vodic“ / „ – Recenzija Filma“; potpis bez linka; bez datuma izmene | Title i og:title iz Yoast-a (jednom); potpis sa linkom ka autoru, datum objave, „Ažurirano: …“; article:modified_time; „Više iz žanra: …“ ako post ima žanr kategoriju |
| 2026-11-14 | Autor – /author/<ime>/ | Generički title, H1 „Blog“, lista svih postova | Title „{ime} – autor na Preporuka za film“, H1 = ime, biografija iz WP polja (ako postoji), postovi autora sa paginacijom; ProfilePage.mainEntity → Person |
| 2026-11-14 | /anketa/ | 7 H1 (svako pitanje) | 1 H1 („Brza preporuka za film“, vizuelno skriven), pitanja H2; izgled isti |
| 2026-11-14 | Glumac – sporni podaci | Datum/mesto izbačeni samo iz biografije | Polja pz_birth_hide / pz_birthplace_hide: sakriveno i u okviru i u Person JSON-LD (7 glumaca) |
| 2026-11-14 | Film – duplikati | – | Polje „Duplikat filma – canonical“ (pz_canonical_to): canonical na original; prazno dok se ne popuni |
| 2026-11-14 | Film – dugmad u hero delu | Trejler · Gledaj na Amazonu · Gde gledati (sidro ka sekciji ispod) | Trejler · Gde gledati (popup) · Da li je za mene? (vodi na „Za koga je ovaj film“); Amazon je u popup-u kad je film tamo dostupan |
| 2026-11-14 | Film – „Gde gledati“ | Sekcija ispod hero dela; svaki servis vodio na JustWatch/TMDB stranicu | Popup + traka „Dostupno u Srbiji“; servis vodi direktno na pretragu filma na servisu (Netflix, Prime Video, Disney+, Apple TV, Google Play, MUBI) ili na sajt servisa; Amazon kupovina/iznajmljivanje sa affiliate tagom `preporukazafi-20` (`PZFILM_PROVIDER_AFFILIATE` u movie-page.php) |
| 2026-11-14 | Film – trejler | Sekcija ispod hero dela + popup | Samo popup na dugmetu „Trejler“ (VideoObject schema ostaje) |
| 2026-11-14 | Glumac – ceo šablon | Sadržaj u jednostavnim sekcijama | Novi dizajn: zaglavlje sa zamućenom pozadinom, „Na srpskom“ ime u fontu naslova, „N godina na filmu“, navigacija, bočni panel, kartice zanimljivosti, filmografija kao cik-cak vremenska linija sa filterom |
| 2026-11-14 | Glumac – slika za deljenje (og:image) | TMDB portret 2:3 (mreže ga seku) | Generisana slika 1200×630 (portret, ime, srpsko ime), keš u uploads/pz-og/, + og:image:width/height/alt |
| 2026-11-14 | Footer – TMDB napomena | Mala, uz copyright | Puna širina, centrirano, između navigacije i copyright-a |
| 2026-11-14 | Bezbednost – AJAX `call_perplexity` (anketa, napredna preporuka) | Nonce provera, ali bez ograničenja broja zahteva; upit bez ograničenja dužine | Nonce + najviše 30 zahteva na sat po IP adresi (429 posle toga); upit duži od 20.000 znakova se odbija |
| 2026-11-14 | Bezbednost – film, „Za koga je / za koga nije“ (`pzfilm_for_who`) | Nonce, bez ograničenja po IP-u | Nonce + najviše 20 plaćenih generisanja na sat po IP-u; odgovori iz baze se ne broje |
| 2026-11-14 | Bezbednost – film, opis (`refresh_movie_description`) | Nonce, bez ograničenja po IP-u | Nonce + najviše 20 prevoda (TMDb + Perplexity) na sat po IP-u; opis iz baze se ne broji |
| 2026-11-14 | Glumac – ime i schema `alternateName` | `pz_name_sr` po naslovu srpske Wikipedije; `alternateName` = to ime latinicom i ćirilicom | `pz_name_sr` = oblik iz Google pretrage (GSC 14.10–10.11.2026) sa dijakritikom; oblik sa Wikipedije, kad se razlikuje, u novom polju `pz_name_alt_sr` i u `alternateName`. Razlika postoji samo kod Halle Berry: „Hali Beri“ (ime), „Hale Beri“ (alternateName). Ostalih 19 upita se već poklapa sa Wikipedijom |
| 2026-11-14 | Glumac – biografija (uvoz `data/glumci-sr-top100.json`) | 6 biografija je navodilo podatak oko kog se izvori ne slažu | Podatak uklonjen. Datum rođenja: Bardem (1. mart ili 1. maj 1969), Dina Istvud (11. jun ili 11. jul 1965), Dajen Abot (1. maj ili 1. januar 1945) – ostaje samo godina; Labović (17. ili 27. novembar 1962, ili 1963) – bez datuma. Mesto rođenja: Džejmi Li Kertis (Los Anđeles ili Santa Monika) i Džef Goldblum (Pitsburg ili West Homsted) – ostaje samo država. Farino je već bio bez datuma (1961 ili 1965) |
| 2026-11-14 | Film – „Gde gledati“ | Osvežavanje samo ručno (dugme „Osveži sve ponovo“) | Automatski jednom nedeljno (Action Scheduler, 03:30), samo filmovi sa podacima starijim od 7 dana, paketi od 25, pauza 0,3 s između zahteva, čekanje posle TMDb 429. Uključi/isključi u Alati → PZ SEO alati |
| 2026-11-14 | Admin – PZ SEO alati | Keš glumca (v3) se pravi pri prvoj poseti | Dugme „Popuni keš za glumce iz CSV-a“ unapred popunjava v3 keš za glumce iz `data/glumci-top100-gsc.csv` (preskače sveže i one kojih nema na sajtu) |
