# Multiactiv Skin Diagnostics - Finalna Checklista

## 1. Sta je implementirano

- Samostalan plugin `multiactiv-skin-diagnostics`.
- Admin ekran "Dijagnostika koze" za unos upitnika.
- Pitanja i odgovori kroz custom admin UI, bez ACF-a.
- Single choice i multiple choice pitanja.
- Pravila po odgovoru:
  - WooCommerce kategorije
  - WooCommerce atributi/termini kroz SelectWoo
  - prioritet odgovora
  - enabled status
- Frontend upitnik sa intro ekranom, progress barom, navigacijom i selected state-om.
- AJAX submit odgovora.
- Token za rezultat.
- Posebna result stranica.
- WooCommerce/Luchiana shop-like product grid.
- Sidebar/filteri i mobile filter UI kroz postojeci WooCommerce/FiboFilters kontekst.
- Preporuke dolaze dinamicki iz WooCommerce proizvoda, bez hardkodovanih product cardova.

## 2. Shortcode-ovi

Na stranicu upitnika:

```text
[skin_diagnostics]
```

Preporucena stranica:

```text
/diagnostika-koze/
```

Fallback result shortcode:

```text
[skin_diagnostics_results]
```

Glavni tok koristi tokenizovani result URL, npr:

```text
/diagnostika-koze/rezultati/?sd_result=TOKEN
```

## 3. Admin podesavanja

Obavezno popuniti:

- pitanja
- tekst pitanja
- tip odgovora: jedan odgovor / vise odgovora
- odgovore po pitanju
- pravila za odgovore:
  - barem kategorija ili atribut/termin gdje ima smisla
- URL stranice rezultata:
  - preporuka: `/diagnostika-koze/rezultati/`
- naslov rezultata:
  - npr. "Vasi preporuceni proizvodi"
- limit proizvoda
- limit kandidata

Poželjno popuniti:

- intro naslov
- intro opis
- tekst Start dugmeta
- poruku kada nema rezultata


## 4. Admin opcije i cemu sluze

### Podesavanja uvoda

- **Uvodni naslov** - naslov koji se prikazuje na prvom intro ekranu upitnika, prije pitanja.
- **Uvodni opis** - kratak tekst ispod uvodnog naslova. Služi da objasni korisniku sta dobija popunjavanjem testa.
- **Tekst dugmeta za pocetak** - tekst na Start dugmetu koje pokrece upitnik.

### Podesavanja rezultata

- **URL stranice rezultata** - stranica na koju se korisnik preusmjerava nakon zavrsetka upitnika. Preporuka je `/diagnostika-koze/rezultati/`.
- **Naslov rezultata** - H1 naslov koji se prikazuje na result stranici, npr. "Vasi preporuceni proizvodi".
- **Poruka kada nema rezultata** - tekst koji se prikazuje ako recommendation engine ne pronadje proizvode za izabrane odgovore.
- **Broj proizvoda** - maksimalan broj proizvoda koji se prikazuje korisniku kao rezultat.
- **Limit kandidata** - maksimalan broj WooCommerce proizvoda koji ulazi u prvi krug pretrage prije scoring/rangiranja. Veci broj daje siri izbor, ali moze biti sporiji na velikom katalogu.
- **Rezervne preporuke ukljucene** - opcija za fallback preporuke ako nema dovoljno rezultata. Trenutno je dio strukture podesavanja i ostavljena je za prosirenja.
- **Prikazi cenu** - kontrolise da li se cijena proizvoda prikazuje u WooCommerce gridu rezultata.
- **Prikazi dugme za dodavanje u korpu** - kontrolise da li se u product cardu prikazuje add-to-cart dugme, ako ga tema/WooCommerce loop podrzava.

### Opcije pitanja

- **Tekst pitanja** - glavni naslov pitanja koji korisnik vidi na frontendu.
- **Opis pitanja** - opcioni dodatni tekst ispod naslova pitanja. Ako je prazan, na frontendu se ne prikazuje nikakav prazan prostor.
- **Tip odgovora** - definise da li korisnik moze izabrati jedan odgovor ili vise odgovora.
- **Pitanje aktivno** - ako je iskljuceno, pitanje se ne prikazuje na frontendu.
- **Redosled pitanja** - mijenja se dugmadima `Pomeri iznad` i `Pomeri ispod` unutar otvorenog pitanja.
- **Obrisi pitanje** - uklanja pitanje i sve njegove odgovore iz upitnika.

### Opcije odgovora

- **Tekst odgovora** - tekst opcije koju korisnik bira na frontendu.
- **Odgovor aktivan** - ako je iskljuceno, odgovor se ne prikazuje korisniku.
- **WooCommerce kategorije** - product_cat kategorije koje taj odgovor dodaje u kriterijume preporuke.
- **WooCommerce atributi** - `pa_*` atributi i termini koje taj odgovor dodaje u kriterijume preporuke.
- **Prioritet odgovora** - tezina odgovora u scoring modelu. Veci prioritet daje veci znacaj pravilima iz tog odgovora.
- **Redosled odgovora** - mijenja se dugmadima `Pomeri iznad` i `Pomeri ispod` unutar otvorenog odgovora.
- **Obrisi odgovor** - uklanja odgovor i njegova pravila.

## 5. Tok funkcionisanja

Korisnik otvara stranicu sa `[skin_diagnostics]`.

Klikne `Start`, prolazi kroz pitanja i bira odgovore. JS vodi racuna o single/multiple izboru, progressu, dugmadima i validaciji da pitanje ima odgovor.

Na kraju klikne `Prikazi rezultate`. Frontend salje AJAX request sa izabranim odgovorima i nonce zastitom.

PHP validira odgovore prema sacuvanom upitniku, gradi kriterijume iz pravila odgovora, pronalazi WooCommerce proizvode preko kategorija i atributa, zatim ih rangira scoring modelom.

Rezultat se cuva u kratkotrajni token. Korisnik se preusmjerava na result URL sa `sd_result` tokenom.

Result page ucitava token, dobija preporucene product ID-jeve i renderuje ih kroz WooCommerce loop/template, sto omogucava Luchiana shop grid izgled, product cardove, cijene, linkove i filter/sidebar kontekst.

## 6. Obavezno testirati prije produkcije

Admin:

- dodavanje pitanja
- uredjivanje pitanja
- collapse/expand pitanja i odgovora
- single/multiple tip pitanja
- cuvanje kategorija
- cuvanje SelectWoo atributa
- refresh poslije save-a
- mobile admin bez horizontalnog overflow-a

Frontend:

- intro prikazuje samo Start
- pitanje ne moze dalje bez odgovora
- single choice bira jedan odgovor
- multiple choice bira vise odgovora
- selected state je jasno vidljiv
- progress bar radi
- mobile prikaz upitnika

Result:

- token validan
- token istekao/nepostojeci
- proizvodi se prikazuju u WooCommerce gridu
- filteri na desktopu
- filteri na mobile-u
- klik na proizvod
- cijena i add-to-cart ponasanje prema podesavanjima

## 7. Poznata ogranicenja

- Nema analitike rezultata.
- Nema email slanja rezultata.
- Nema istorije dijagnostika po korisniku.
- Nema marketing boost pravila.
- Nema custom sort logike unutar recommendation engine-a.
- Scoring je trenutno baziran na kategorijama, atributima i prioritetu odgovora.
- Product scoring koristi kandidat pool limit, sto je dobro za sada, ali moze kasnije dobiti batch optimizaciju za velike kataloge.
- Result token je kratkotrajan i nije trajni zapis rezultata.

## 8. v1.1 / kasnije

- Sortiranje preporucenih proizvoda unutar result seta.
- Analitika odgovora i konverzija.
- Email slanje rezultata.
- Cuvanje istorije dijagnostika.
- Vise razlicitih upitnika/dijagnostika.
- Marketing boost pravila.
- Napredniji scoring model.
- Batch optimizacija `Product_Scorer` logike.
- Import/export upitnika.
- Preview mode u adminu.

