# Pro studenty · Kamil Kopecký

E-learningový portál pro studenty a učitele: předměty s prezentacemi (převod z PowerPointu), namluveným výkladem, materiály, videi, odkazy, klíčovými slovy, pojmovými mapami, cvičnými testy a chatem.

Běží na subdoméně `studenti.kopeckykamil.cz`. Funguje ale i v podsložce (např. `www.kopeckykamil.cz/studenti`), adresy si systém zjistí sám.

Aktuální verze je v souboru `VERSION`, přehled změn v `CHANGELOG.md`.

## Aktualizace na novou verzi

1. V administraci stáhněte zálohu (Záloha a přenos).
2. Přes FTP přepište soubory systému novými ze ZIPu. **Nepřepisujte** složku `storage/` a soubor s konfigurací (`app/config.php` nebo `studenti-config.php`). Složku `install/` nenahrávejte.
3. Hotovo – číslo verze uvidíte v administraci vlevo dole.

## Výuka v učebně (/vyuka)

Druhá část webu pro prezenční výuku: lekce s kroky (slajdy z prezentací i vlastní slajdy, hlasování, kvíz, třídění, slovní mrak, otázky k textu), promítání na plátno a odpovědi studentů z mobilu přes QR kód. Má vlastní administraci na `…/vyuka/admin` (stejné přihlašovací údaje, jen lekce) a využívá prezentace z Pro studenty.

Zprovoznění na `www.kopeckykamil.cz/vyuka`:

1. Složku `vyuka/` ze ZIPu nahrajte **vedle** složky `studenti/` (do kořene webu, tedy `www/vyuka` vedle `www/studenti`). Obsahuje jen `index.php`, `.htaccess` a `.user.ini` – celá aplikace zůstává ve `studenti/`.
2. Nic dalšího se nastavovat nemusí – adresa `www.kopeckykamil.cz/vyuka` pak rovnou funguje.
3. V administraci › Výuka v učebně vyplňte **Adresa pro studenty**: `https://www.kopeckykamil.cz/vyuka` (kam vede QR kód).

Když složka `studenti` neleží hned vedle, zapište cestu k ní do souboru `vyuka/cesta.txt`. Bez samostatné složky funguje výuka i na `…/studenti/vyuka` (studenti se připojují na `…/studenti/v/KÓD`).

## Požadavky

- PHP **8.0 a novější** (doporučeno 8.2 nebo 8.3; celý systém je otestovaný na PHP 8.2.29 a 8.3). Rozšíření: `pdo_mysql`, `zip`, `dom`, `gd` s WebP, `mbstring`, `fileinfo`, `curl`.
- MySQL 5.7+ nebo MariaDB 10.3+, kódování `utf8mb4`.
- Apache s `mod_rewrite` (běžný webhosting).
- Limit nahrávání aspoň 100 MB kvůli velkým prezentacím. Soubor `.htaccess` ho nastavuje na 200 MB, pokud to hosting dovolí. Jinak ho zvyšte v administraci hostingu (`upload_max_filesize`, `post_max_size`).

## Instalace

1. Vytvořte prázdnou databázi (kódování `utf8mb4_czech_ci`).
2. V administraci hostingu založte subdoménu `studenti.kopeckykamil.cz` a nahrajte **obsah** složky `studenti/` ze ZIPu přímo do kořene subdomény (tak, aby `index.php` ležel hned v ní, ne v podsložce). Nezapomeňte na skryté soubory `.htaccess` a `.user.ini`.
3. Otevřete `https://studenti.kopeckykamil.cz/install/` a vyplňte:
   - přístup k databázi,
   - svůj e-mail a heslo do administrace,
   - klíče OpenAI a ElevenLabs (lze doplnit později),
   - vstupní kód pro studenty na letošní akademický rok.
4. Nechte zaškrtnuté **Založit výchozí předměty**. Vzniknou předměty s obrázky, alternativními názvy a kódy z rozvrhu.
5. Po dokončení **smažte složku `install/`** ze serveru.
6. Přihlaste se na `https://studenti.kopeckykamil.cz/admin` a nahrajte první prezentaci (Předměty › Obsah › Nahrát prezentaci).

Nepovinné: v administraci hostingu nastavte cron jednou denně na `php …/cron/maintenance.php` (cesta ke složce subdomény) (čistí staré statistiky a koš).

## Záloha a přestěhování

V administraci **Záloha a přenos**:

- **Stáhnout zálohu (ZIP)** – celá databáze a všechny nahrané soubory v jednom ZIPu. Neobsahuje hesla k databázi ani API klíče.
- **Importovat** – nahradí obsah webu obsahem zálohy. ZIP nahrajete přes prohlížeč (velký se pošle po částech), nebo přes FTP do složky `storage/import/` a vyberete ho na stránce.

## Sdílená databáze (předpona tabulek)
Pokud je v databázi i jiný web (např. E-Bezpečí), nainstalujte systém s **předponou tabulek** (instalátor nabízí `pst_`).
Všechny tabulky pak mají tvar `pst_subjects`, `pst_settings`… a s cizími tabulkami se nepomíchají. Záloha i import pracují jen s tabulkami s touto předponou.

## Velké soubory a limit hostingu
Soubory větší než limit hostingu (`upload_max_filesize`) posílá administrace automaticky po částech – nic se nastavovat nemusí.
Alternativně je nahrajte přes FTP do složky `storage/ftp/` (vytvoří se sama) a v administraci je vyberte v nabídce
„nebo soubor nahraný přes FTP“ (prezentace, materiály, videa).

Přestěhování na jiný hosting: na starém webu stáhnout zálohu → na novém nainstalovat systém (bez výchozích předmětů) → přihlásit se a zálohu importovat. Adresy se přizpůsobí nové doméně samy. Studenti zadají vstupní kód znovu.

## Kde je co

| Složka | Obsah |
| --- | --- |
| `index.php`, `.htaccess` | vstupní bod a pěkné adresy |
| `app/` | PHP kód (zvenku nepřístupný) |
| `app/lib/Pptx.php` | převod PPTX → slajdy (text zůstává textem) |
| `assets/` | styly, skripty, vykreslování slajdů |
| `storage/` | nahrané soubory (zvenku nepřístupné, soubory vydává PHP s kontrolou přístupu) |
| `install/` | instalátor a výchozí data |

Konfigurace je v `app/config.php` nebo bezpečněji o složku výš v `studenti-config.php`. Jsou v ní hesla a API klíče, nikomu ji neposílejte.

## Hlavní funkce

- **Vstupní kódy** platí vždy jeden akademický rok (1. 9. – 1. 9.). Univerzální kód nastavíte v Nastavení, vlastní kód předmětu v jeho údajích. Kódy jsou v administraci vidět v čitelné podobě.
- **Převod PowerPointu**: text, odrážky, barvy, písma, obrázky, tvary, tabulky, skupiny, SmartArt, odkazy a poznámky přednášejícího (ty se nabídnou jako komentáře). Grafy a staré obrázky EMF se zobrazí jako zástupný rámeček – v editoru je nahradíte obrázkem, nebo celý slajd přepnete na „Zobrazit jako obrázek“.
- **Editor slajdů**: vkládání slajdu kamkoli mezi existující (tlačítko „+ vložit slajd“ mezi náhledy), vložení slajdů z dalšího PPTX za aktuální slajd, přetahování pořadí, duplikace, skrytí, úpravy textu přímo na slajdu, obrázky, tvary a interaktivní prvek „Odkrýt“ (odpověď se ukáže po kliknutí).
- **Výklad**: komentář ke slajdu, návrh od AI (OpenAI), namluvení přes ElevenLabs (jednotlivě nebo celé prezentace), vlastní MP3 nebo nahrávka z mikrofonu. Studenti mají režim „Přehrát s výkladem“.
- **Pojmové mapy**: vlastní editor, import z OrgPadu (Export › JSON Canvas), návrh od AI, export zpět.
- **Cvičné testy**: 4 typy otázek, náhodné pořadí, výběr N otázek, návrh od AI, statistika úspěšnosti otázek.
- **Chat k předmětu**: anonymní vtipné přezdívky s avatary zvířátek (Unavená Veverka, Vtipný Dinosaurus…), odpovědi, reakce, emoji, odkazy, „zeptat se k tomuto slajdu“, moderace (mazání, připnutí, ztlumení, uzamčení, nahlášené zprávy).
- **Kdo je připojen**: počet připojených studentů u předmětu; po 15 minutách nečinnosti (nastavitelné) nebo tlačítkem „Odpojit se“ je student odpojen.
- **Sdílení a embed**: veřejný odkaz i kód pro vložení (např. do Moodlu), volitelně s omezením na domény a datem platnosti.
- **Návštěvnost** bez cookies a bez ukládání IP adres: zobrazení, návštěvníci, zdroje, zařízení, „kam studenti v prezentaci došli“, stažení materiálů, výsledky testů, export CSV.
- Světlý/tmavý režim, plně responzivní (mobil, tablet, projektor), přístupnost (klávesnice, čtečky).

## Klávesové zkratky

Prohlížeč: ←/→ listování, F celá obrazovka, Home/End první/poslední slajd.
Editor: ←/→ jiný slajd, šipky posun prvku, Delete smazání prvku, Ctrl+D duplikace prvku, Esc zrušení výběru.
