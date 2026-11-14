# Dnevnik izmena

Jedan red po izmeni: datum, šablon/deo sajta, šta je bilo, šta je sada. Najnovije na vrhu.

| Datum | Šablon / deo | Šta je bilo | Šta je sada |
|---|---|---|---|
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
