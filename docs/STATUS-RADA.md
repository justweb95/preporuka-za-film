# Status rada – dokle smo stigli

Poslednje ažuriranje: 15. novembar 2026. Detalji po izmenama su u `DNEVNIK-IZMENA.md`, deploy u `DEPLOY.md`,
tehničke beleške u `PROJECT-OVERVIEW.md`, izvori slika u `IMAGE-CREDITS.md`.

## Gde smo sada

| | |
|---|---|
| Poslednja završena runda | **v4.10.1** (grana `feature/seo-v4.10.1`, tag `release-v4.10.1`) |
| Paket za sledeći deploy | `C:\Users\Pavle\Desktop\preporuka-za-film.v4.10.1-full.zip` – sadrži sve od bezbednosne zakrpe do v4.10.1 |
| Na live-u (po Pavlovoj poruci) | **v4.8-full** (ide na live 15.11.2026). v4.9 + v4.10 + v4.10.1 su sledeći, poseban deploy |
| Push na GitHub | **nije rađen** ni za jednu rundu (sve je lokalno, grane i tagovi postoje lokalno) |
| Sledeći korak | Pavle pregleda v4.10.1 lokalno → deploy `v4.10.1-full` po `DEPLOY.md` (tabela „Šta ovaj deploy traži“) |

## Runde (najnovija na vrhu)

| Runda | Tag | Ukratko |
|---|---|---|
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

## Brzina (poslednje merenje, v4.8, mobilni Lighthouse, sa reklamama, medijana 3)

Početna 92, kategorija 96, film 89, post 96, glumac 92, anketa 92, blog 94. CLS svuda ≤ 0,032.
v4.9, v4.10 i v4.10.1 nisu mereni (Pavle: rezultati su dobri, ne meri se više).

## Čeka odluku / otvoreno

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
