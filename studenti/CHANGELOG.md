# Seznam změn

Verze se číslují `HLAVNÍ.VEDLEJŠÍ.OPRAVA`:
- **OPRAVA** (1.1.**1**) – opravy chyb, nic nového se nemění,
- **VEDLEJŠÍ** (1.**2**.0) – nové funkce, starší zálohy jdou dál importovat,
- **HLAVNÍ** (**2**.0.0) – velké změny, před aktualizací je potřeba záloha.

Aktuální verzi vidíte v administraci vlevo dole.

## 1.64.4
- Editor slajdů: pole pro přesnou velikost písma v bodech (pt) mezi tlačítky A− a A+ – napsat číslo a Enter, nebo vybrat ze seznamu obvyklých velikostí; ukazuje aktuální velikost označeného textu („různé“, když se v poli liší).

## 1.64.3
- „Opravit z PPTX“ obnoví i řezy písma z původního souboru (např. „Encode Sans Black“) u textů, kde písmo chybí nebo zůstala jen rodina bez řezu. Ručně zvolené jiné písmo ani tloušťku nastavenou v editoru nepřepíše.

## 1.64.2
- Editor slajdů: nový výběr tloušťky (řezu) písma Thin 100 – Black 900 vedle výběru písma; funguje pro Encode Sans i další písma (Montserrat, Inter, Roboto, Open Sans, Work Sans, Poppins…). Načítají se všechny řezy písma.

## 1.64.1
- Editor slajdů: v nabídce písem je Encode Sans, Encode Sans Black (tloušťka 900) a varianty Condensed Black a Expanded Black.

## 1.64.0
- Editor slajdů: sloučení vybraných textových polí do jednoho – „⊞ sloučit do odstavce“ (řádky rozbité při převodu z PowerPointu se spojí mezerou, rozdělená slova typu „manipu-“ + „laci“ se spojí) nebo „⊞ sloučit jako odstavce“ (každé pole zůstane samostatným odstavcem). Pořadí podle čtení (shora dolů, zleva doprava), styl písma zůstává, vrátit jde přes Ctrl+Z.

## 1.63.1
- Záře kolem písmen má vlastní panel: barva, velikost, hustota, krytí, posun vodorovně a svisle (= vržený stín) a předvolby Jemná, Neon, Obrys a Stín.

## 1.63.0
- Editor slajdů: „záře“ kolem písmen textu – barva a velikost (1–10). Záře obkresluje tvar písmen, ne rámeček textu; funguje v promítání, náhledech, sdílení i živé prezentaci.

## 1.62.0
- „Prezentovat živě“ jedním klikem i z editoru prezentace a přímo z promítání (tlačítko „● Živě“ vidí jen přihlášený správce; přepne do živého režimu od aktuálního slajdu).
- Bez zakládání lekcí: rychlé živé prezentace se v seznamu lekcí nezobrazují (najdete je ve filtru „🔴 Živé prezentace“) a studentům nejsou v nabídce hodin.
- Přihlášení: když systém vyžádá přihlášení, po něm se vrátí na původní adresu (např. na promítání). Přechod z /studenti do /vyuka u „Prezentovat živě“ už nevyžaduje druhé přihlášení (krátkodobý podepsaný odkaz).
- Promítání: tlačítko „⏹ Ukončit hodinu“; u rychlé živé prezentace „⏹ Ukončit prezentaci“ ukončí celou hodinu a odpojí studenty.

## 1.61.0
- Prezentace v předmětu mají nová tlačítka „▶ Prezentovat“ (promítnutí na celou obrazovku od 1. slajdu) a „● Prezentovat živě“ (jedním klikem spustí hodinu ve Výuce v učebně s živou prezentací; lekce „🔴 Živě: …“ se založí jen poprvé a pak se znovu používá).
- Živá prezentace: na 1. slajdu je na plátně QR kód a kód hodiny, aby se studenti připojili; od 2. slajdu zmizí.

## 1.60.0
- Živá výuka: režim „🔴 Živá prezentace“ – vyučující na plátně spustí libovolnou prezentaci (nejdřív ty z lekce a předmětu) a studenti v hodině ji sledují na mobilu živě: slajd po slajdu i s prvky „po kliknutí“. Mohou se vracet k předchozím slajdům a jedním tlačítkem se vrátit k živému výkladu; slajd jde zvětšit na celou obrazovku. Prezentaci lze posouvat i z ovladače na mobilu. Ukončením se hodina vrátí tam, kde byla.

## 1.59.1
- Editor lekce: přehlednější horní část v barevných kartách – „Základní údaje“ (název, předmět, poznámka) a „Pro studenty po celou hodinu“ se dvěma sloupci Prezentace a Materiály (počty, přehledné řádky s typem a předmětem).

## 1.59.0
- Živá výuka: k lekci jde kromě prezentací připojit i konkrétní materiály, videa a odkazy z předmětů (materiály předmětu lekce jsou označené ★). Studenti je mají po celou hodinu pod tlačítkem „📎 Materiály“ – otevřou, stáhnou, přehrají – i bez kódu předmětu. Po skončení hodiny přístup k souborům zase zmizí.

## 1.58.0
- Editor slajdů: výběr více prvků najednou – tažením myší po prázdném místě (obdélník výběru), Shift/Ctrl + klik na slajdu i ve Vrstvách, Ctrl+A. Vybrané prvky jde táhnout naráz, posouvat šipkami, zarovnat (vlevo, na střed, vpravo, nahoru, doprostřed, dolů), rovnoměrně rozmístit, poslat do popředí/pozadí, duplikovat (Ctrl+D) a smazat.
- Sdílení prezentace: u každého veřejného odkazu je nově QR kód (PNG/SVG, promítnutí přes celou obrazovku) a tlačítko Otevřít; odkaz i kód pro vložení (iframe) zůstávají.

## 1.57.0
- Pojmové mapy 2.0: plynulejší vazby (oblouk, rovná, lomená čára), čárkované/tečkované čáry, tloušťka, barvy, šipky na obou koncích, popisky ve štítku; víc vazeb z jedné strany pojmu se rozprostře.
- Piktogramy v pojmech (přes 200 ikon Lucide + emoji, hledání česky), tvary pojmů: ovál, kruh, lísteček, jen text, samostatný piktogram; plná výplň a vlastní barvy.
- Editor map jako v Miru: tažení za bod na okraji pojmu propojí pojmy nebo vytvoří nový, dvojklik vytvoří pojem, Tab = podřízený pojem, Enter = sourozenec, F2 = přejmenovat, Ctrl+D = duplikovat, Ctrl+Z / Ctrl+Y = zpět / znovu, kliknutím na čáru se upravuje vazba.
- Veřejné sdílení pojmové mapy odkazem bez kódu, QR kód (PNG/SVG, promítnutí přes celou obrazovku) a kód pro vložení do článku (iframe).
- Databanka pojmových map (Administrace › Pojmové mapy): všechny mapy na jednom místě s náhledem, hledáním, duplikováním, kopírováním a přesouváním mezi předměty; mapy mohou být i bez předmětu.
- Nové sekce předmětu „Postřehy studentů“ (sdílená nástěnka s lístečky a ❤️) a „Sdílená tabule“ (kreslení, zvýrazňovač, tvary, šipky, text, guma, barvy, export PNG). Vyučující maže, zamyká a čistí.
- Živá výuka: nové aktivity „🗒️ Nástěnka postřehů“ a „🖍️ Sdílená tabule“ – studenti píšou/kreslí na mobilu, plátno se aktualizuje živě; po hodině je najdete ve výsledcích.
- Seznam předmětů v administraci je přehlednější na menších monitorech.

## 1.56.0
- Editor slajdů: u každého prvku jde nastavit „👆 po kliknutí“ – prvek se při promítání objeví až dalším krokem vpřed (šipka →, mezerník, klik, swipe), teprve pak se jde na další slajd. Pořadí 1., 2., 3. klik…; více prvků může mít stejné číslo a objeví se spolu.
- Číslo kroku je vidět na slajdu v editoru i v panelu Vrstvy; náhled slajdu (P) kroky přehrává.
- Funguje v prohlížeči prezentací, v náhledu i na plátně živé výuky. Krokem zpět se prvky zase schovají; při návratu na předchozí slajd je vidět celý. Při namluveném výkladu se prvky objevují postupně během přehrávání.

## 1.55.0
- Živá výuka: k lekci lze připojit celé prezentace (až 10), které mají studenti stále k dispozici přes tlačítko „📑 Prezentace“ – nezávisle na aktuální části hodiny (listování šipkami, swipem i klávesnicí).
- Nová aktivita „⭐ Hodnocení hodiny“: 1–10 hvězdiček + volitelný/povinný textový komentář; výsledky ukazují průměr, rozložení hodnocení a (v adminu) komentáře.

## 1.54.1 – 26. 11. 2026
- Editor slajdů: obrázky, videa a 3D modely při změně velikosti za roh **drží poměr stran** (nedeformují se). Odemknout jde tlačítkem „🔗 poměr zamčen“ v liště (platí pro daný prvek), dočasně stačí při tažení držet **Shift**.

## 1.54.0 – 26. 11. 2026
- Editor slajdů – panel **Vrstvy** (vpravo nahoře): seznam všech prvků slajdu (nahoře prvek v popředí) s ikonou a textem; kliknutím prvek vyberete i když na slajdu nejde trefit, přetažením změníte pořadí vrstev (lze vrátit Ctrl+Z).
- **Zamykání vrstev** 🔒: zamčený prvek nejde na slajdu chytit, posunout ani smazat – kliky propadnou na prvek pod ním (ideální pro pozadí a velké obrázky). Odemknete ho v panelu Vrstvy. Zámek platí jen v editoru, studenti slajd vidí beze změny.
- **Schování v editoru** 👁: prvek dočasně zmizí jen v editoru, aby šlo upravit, co je pod ním.
- **Alt + klik** na slajdu vybere další prvek pod kurzorem (opakovaně prochází prvky nad sebou).

## 1.53.2 – 26. 11. 2026
- Celá obrazovka: slajd zabírá celou výšku a ovládání (šipky, počítadlo, tlačítka i horní lišta s názvem) se schová. Ukáže se při pohybu myši, dotyku, stisku klávesy nebo přechodu na jiný slajd a po chvíli samo zmizí; když je myš nad ovládáním, zůstane. Skryje se i kurzor.

## 1.53.1 – 26. 11. 2026
- Celá obrazovka v prohlížeči prezentací: náhledy slajdů (i při volbě „dole“) a tlačítko náhledů se skryjí, slajd je opět vycentrovaný přes celou šířku.

## 1.53.0 – 26. 11. 2026
- Prohlížeč prezentací: **náhledy slajdů vlevo, pod slajdem, nebo skryté** – přepíná tlačítko „Náhledy…“ pod slajdem, volba se pamatuje. Pás náhledů pod slajdem jde posouvat a funguje i na tabletu a mobilu (kde náhledy vlevo nebyly).
- **Přechody mezi slajdy**: v editoru prezentace (nahoře „Přechod“) – prolnutí, posun, překrytí, stírání, přiblížení, otočení, nebo „podle PowerPointu“ (každý slajd použije přechod nastavený v PPTX). Směr se řídí listováním dopředu/zpět; u uživatelů s vypnutými animacemi v systému se přechody nepřehrávají. Nově nahrané PPTX s přechody mají „podle PowerPointu“ zapnuté samo, u starších je doplní „↻ Opravit z PPTX“.

## 1.52.0 – 21. 11. 2026
- Nová záložka předmětu **Nástěnka**: vyučující připíná pastelové lístečky (žlutá, růžová, modrá, zelená, fialová, oranžová) s nadpisem, textem a odkazem – novinky z médií, doporučené čtení, pokyny na příští hodinu. Důležité lze připnout nahoru (červený špendlík), lístečky jde přetahovat či posouvat šipkami, upravit i smazat. Studenti je vidí jako nástěnku s lepicí páskou, na mobilu pod sebou.
- **Pořadí menu předmětu** přímo v obsahu předmětu („↕ Pořadí menu pro studenty“): záložky jde přetáhnout nebo posunout šipkami (i na tabletu) a zapnout/vypnout. Záložky v administraci i v postranním menu se řadí stejně.

## 1.51.0 – 21. 11. 2026
- Propojení předmětů s Výukou v učebně: lekce /vyuka lze přiřadit k předmětu (pole „Předmět“ v editoru lekce). V přehledu předmětů (/studenti) je u každého předmětu tlačítko **🎓 Výuka** s počtem lekcí (nebo „Výuka +“ pro založení první lekce), stejné tlačítko je i v obsahu předmětu.
- Seznam lekcí ve /vyuka lze filtrovat podle předmětu; „Nová lekce“ ve filtru rovnou založí lekci pro daný předmět. V editoru lekce jsou prezentace jejího předmětu nahoře.
- Výsledky aktivit: grafy mají rozumnou velikost (neroztahují se přes celou obrazovku) a u hlasování a kvízu jde přepínat druh grafu – pruhy, sloupce, histogram, prstenec, koláč (volba se pamatuje).
- Lekce se řadí od nejnovější: nahoře je naposledy promítaná nebo nově založená lekce, dole nejstarší (ruční řazení odpadlo).

## 1.50.0 – 21. 11. 2026
- 3D modely: **popisky na modelu** (v editoru „📍 Popisky a animace…“ – kliknutím na místo modelu přidáte číslovaný popisek s názvem a vysvětlením, které si studenti otevřou kliknutím; popisky drží na místě i při otáčení) a **přehrávání animací** uložených v modelu (výběr animace, studenti ji mohou zastavit).
- Úvodní stránka – karty předmětů: místo počtu prezentací a testů ukazují, **kolik studentů předmět studovalo** (různí studenti podle anonymního identifikátoru; započítají se i dosavadní účastníci chatu a otázek).
- Úvodní ilustrace je na širokých monitorech zarovnaná k obsahu, ne do pravého rohu okna, a plynule se ztrácí.

## 1.49.1 – 21. 11. 2026
- Úvodní stránka: nová, klidnější úvodní ilustrace (nastaví se sama). Původní obrázek se zálohuje do storage/site/hero-puvodni-RRRRMMDD.* a v Nastavení ho lze jedním zaškrtnutím vrátit.
- Nadpis a vyhledávání na úvodní stránce už nezasahují do ilustrace; na širokých monitorech se obrázek vpravo plynule ztrácí.

## 1.49.0 – 21. 11. 2026
- E-learning – nová sekce **Hodnocení předmětu**: studenti anonymně dají 1–10 hvězdiček a mohou napsat, co se líbilo a co zlepšit; hodnocení jde později upravit (jedno na studenta). V databázi je jen anonymní otisk – nejde zjistit, kdo hodnotil.
- Administrace předmětu – záložka Hodnocení: průměr, medián, rozložení hvězdiček v grafu, komentáře (filtr, skrytí, smazání), export do CSV a smazání všech hodnocení před novým během.
- Prezentace – **3D modely (GLB)**: tlačítko „3D“ v editoru slajdu vloží interaktivní model, se kterým studenti otáčí myší či prsty a přibližují ho (na mobilu i v AR). Volitelně se sám otáčí, pozadí lze obarvit. Funguje v prohlížeči studentů, sdílení i ve /vyuka. 3D modely vložené v PowerPointu se při importu PPTX převedou automaticky.

## 1.48.0 – 21. 11. 2026
- Import PPTX: **proložení písma** (character spacing) – Canva ho používá skoro všude (záporné), bez něj se texty rozjížděly a zalamovaly jinak než v originálu. U už nahraných prezentací ho doplní tlačítko „↻ Opravit z PPTX“.
- Nový efekt textu **Pozadí textu** (zaoblený barevný pruh za každým řádkem jako v Canvě) – tlačítko **A** v liště editoru (barva, zrušení). Písmena se nepřekrývají pruhem dalšího řádku.
- „Doladit podle Canvy“ (dříve Věrný vzhled z obrázků): po nahrání obrázků stránek (ZIP z Canvy) systém sám najde texty s pozadím, které Canva do PPTX nevyexportuje, a doplní je – slajdy zůstanou **upravitelné**. Volitelně lze dál zobrazit celé slajdy jako obrázek (videa hrají přes něj).

## 1.47.0 – 21. 11. 2026
- Prezentace – **Věrný vzhled z obrázků** (tlačítko v editoru prezentace): k prezentaci nahranou z PPTX lze nahrát obrázky stránek (např. z Canvy: Sdílet → Stáhnout → JPG/PNG → ZIP). Každý slajd pak vypadá přesně jako originál (písma, efekty u textu), přitom **videa a zvuky z PPTX zůstávají funkční** – hrají přes obrázek. Jde nahrát ZIP i několik obrázků (řadí se podle názvu), případně od aktuálního slajdu. Jedním klikem lze vrátit zobrazení z PPTX nebo znovu zapnout obrázky.
- Slajdy zobrazené jako obrázek nově přehrávají svá videa a zvuky všude (prohlížeč studentů, sdílení, /vyuka – plátno i mobil).

## 1.46.1 – 10. 11. 2026
- Výuka – mobil studenta: když je v části lekce víc slajdů, student si je může listovat šipkami ‹ › nebo potažením prstem (počítadlo „Slajd 2 / 3“). Když odlistuje jinam, než je plátno, slajd se orámuje a objeví se tlačítko „↩ Zpět na slajd z plátna“; při posunu vyučujícího se mobil vrátí k aktuálnímu slajdu.
- U textu a aktivit v části se slajdy je tlačítko „🖼️ Slajdy této části (N)“ – otevře listování slajdy v okně (např. při hlasování se lze podívat zpět na zadání).

## 1.46.0 – 9. 11. 2026
- Výuka – **části lekce s více prvky**: lekce se skládá z částí a každá část může obsahovat libovolný počet prvků (např. 3 slajdy + hlasování, text + hlasování). Prvek do části se přidá menu „+ Přidat do části…“, celou část lze přejmenovat, posunout, duplikovat i smazat; prvky lze šipkami přesouvat i mezi částmi. Starší lekce se otevřou tak, že každý dosavadní krok je samostatná část.
- Při promítání jdou prvky části za sebou; plátno, ovladač, mobil studentů i přehled lekcí ukazují „Část 2/5 · 3/4“ a název části. Seznam kroků na plátně i v ovladači je rozdělený podle částí (klik na část = skok na její začátek).
- Nový prvek **📝 Text**: nadpis a text (odstavce, odrážky, **tučně**) ve třech velikostech písma – na plátně i na mobilu.
- Prvek Slajdy může obsahovat slajdy z **více prezentací** a vlastní slajdy; promítají se v pořadí, v jakém je vyberete (číslo #1, #2… na náhledu).

## 1.45.0 – 5. 11. 2026
- E-learning – nová sekce **Otázky a odpovědi** u každého předmětu: studenti se ptají vyučujícího (pod přezdívkou z chatu, nebo anonymně), otázky ostatních podporují 👍 (řazení podle počtu hlasů, hlasovat lze jednou, ne pro vlastní otázku) a vyhledávají v nich.
- Vyučující v administraci předmětu (záložka Otázky a odpovědi, číslo = nezodpovězené otázky) vidí statistiku, filtruje, odpovídá textem a rozhoduje zaškrtnutím **Trvale ponechat v kurzu**, zda otázka s odpovědí zůstane v kurzu pro všechny. Bez zaškrtnutí vidí odpověď jen autor otázky. Otázky lze zamítnout, vrátit i smazat.
- Sekce se u stávajících předmětů zapne sama; vypnout ji lze v údajích předmětu (Sekce). Otázky jsou součástí zálohy.
- Databáze: tabulky subject_questions a subject_qvotes (doplní se automaticky).

## 1.44.0 – 5. 11. 2026
- Výuka – **textové odpovědi na otázky studentů**: na záložce Otázky a odpovědi (tlačítko „✍️ Odpovědět textem“) i v ovladači může vyučující na otázku odpovědět textem; otázka se označí jako zodpovězená. Odpověď vidí všichni studenti v okně „💬 Zeptat se“ pod otázkou (tlačítko na mobilu ukáže upozornění), na plátně v panelu otázek a při zobrazení otázky na plátně i s odpovědí. Odpověď lze upravit.
- Databáze: sloupec vy_questions.answer (doplní se automaticky).

## 1.43.6 – 4. 11. 2026
- Výuka – oprava sloupcového grafu a histogramu: sloupce s delším (víceřádkovým) popiskem byly posunuté nahoru. Teď stojí všechny na stejné základně a popisky jsou až pod osou (plátno, mobil, ovladač i výsledky lekce); histogram má osu přímo pod sloupci.

## 1.43.5 – 3. 11. 2026
- Výuka – plátno: počet odpovědí nad bočním QR kódem bez ikony, velkým číslem a s odstupem od QR kódu.

## 1.43.4 – 3. 11. 2026
- Výuka – plátno: počet odpovědí u aktivity je nenápadně nad bočním QR kódem (👥 5 odpovědí). Výrazný štítek u grafů z verze 1.43.3 je pryč; na mobilu zůstává počet v řádku „Celkové výsledky“.

## 1.43.2 – 3. 11. 2026
- Výuka: kód na úvodním slajdu (plátno), v QR okně i v běžící hodině je vždy stejný jako kód lekce – i u hodin spuštěných před zavedením kódu lekce a po ručním přepsání kódu (plátno se samo obnoví).
- Stažený slajd s QR kódem (PNG pro PowerPoint) obsahuje i velký kód lekce a adresu, kde ho zadat.

## 1.43.1 – 3. 11. 2026
- Oprava chyby „Unknown column 'code'“: úpravy databáze se teď provádějí vždy vzestupně podle verzí, jedna nepovedená úprava nezastaví ostatní a zkusí se znovu. Když přesto nějaký sloupec nebo tabulka chybí, systém úpravy výuky sám doplní a stránku načte znovu.

## 1.43.0 – 3. 11. 2026
- Výuka: **kód patří lekci, ne hodině** – každá lekce má svůj stálý šestimístný kód, který platí pro všechny její hodiny (i po ukončení a novém spuštění). Kód je vidět v seznamu lekcí a v QR okně.
- Kód lze **ručně přepsat** v editoru lekce (panel QR kódu → „Kód lekce“, 6 číslic, nesmí ho mít jiná lekce). Změna platí hned i pro běžící hodinu – plátno se samo obnoví.
- Kdo zadá kód lekce, která právě neběží, počká na čekací stránce a připojí se sám, jakmile hodinu spustíte.
- Databáze: sloupec vy_lessons.code (doplní se automaticky).

## 1.42.1 – 3. 11. 2026
- Výuka: po ukončení hodiny jde hned **spustit novou** – v seznamu lekcí tlačítko „▶ Spustit hodinu“ (spustí bez otevření plátna) a „📽️ Spustit a promítat“, na plátně po ukončení „▶ Spustit hodinu znovu“, v ovladači také. Nová hodina má nový kód, výsledky předchozí zůstanou uložené.
- Administrace výuky na mobilu: větší tlačítka a přepínače (min. 46 px), karty lekcí s tlačítky ve dvou sloupcích, řízení hodiny velkými tlačítky, posuvné záložky a filtry, kroky lekce a otázky studentů přizpůsobené úzké obrazovce.

## 1.42.0 – 3. 11. 2026
- Výuka – nová záložka lekce **💬 Otázky a odpovědi**: přehled otázek studentů (živě u běžící hodiny, jinak z vybrané proběhlé hodiny), statistika celkem / zodpovězeno / zbývá / zamítnuto s ukazatelem průběhu, filtr a akce Na plátno, Zodpovězeno, Zamítnout, Vrátit. Lekce má nahoře záložky Úpravy lekce · Výsledky aktivit · Otázky a odpovědi.
- Výuka – **přehlednější seznam lekcí**: každá lekce jako karta – nahoře název, stav a viditelnost; u běžící hodiny živý přehled a vedle něj řízení (Zpět, Další, Pozastavit, Ukončit); dole akce (Promítat, Upravit, Výsledky, Otázky s počtem nezodpovězených, QR, Ovladač) a vpravo Duplikovat a Smazat.

## 1.41.0 – 3. 11. 2026
- Výuka – **duplikování lekce** (tlačítko „Duplikovat“ v seznamu lekcí i v editoru lekce, s volbou názvu kopie): vznikne samostatná kopie se všemi kroky, obrázky a vlastními slajdy – úpravy kopie neovlivní originál. Výsledky a otázky studentů se nekopírují, kopie má vlastní QR odkaz a je zatím skrytá.
- Smazáním lekce se její vlastní slajdy přesunou do koše.

## 1.40.0 – 3. 11. 2026
- Výuka – mobil studenta: po odeslání odpovědi zmizí tlačítka možností a ukáže se rovnou **celkový výsledek s vyznačenou vlastní volbou** („vaše volba“). Dokud vyučující výsledky nezveřejní, vidí student jen svou odeslanou odpověď. Platí pro hlasování, kvíz, výběr z karet a slovní mrak.
- Výuka – **druh grafu výsledků** u hlasování a kvízu: pruhový, sloupcový, histogram, kruhový (prstenec s celkovým počtem uprostřed) a koláčový – na plátně, na mobilu, v ovladači i ve výsledcích lekce.

## 1.39.0 – 3. 11. 2026
- Výuka – mobil studenta: výsledky se už nemíchají s tlačítky odpovědí – ukazují se zvlášť pod hlasováním v rámečku **„Celkové výsledky“** (s počtem odpovědí). Platí pro hlasování, kvíz, výběr z karet, třídění, slovní mrak i otázky k textu.
- Výuka: **světlý a tmavý režim** – přepínač na mobilu studenta, na úvodní stránce výuky, v ovladači i na liště promítání (plátno s aktivitami v tmavém provedení). Výchozí je podle nastavení zařízení, volba se pamatuje.

## 1.38.2 – 3. 11. 2026
- Výuka – mobil studenta: u úvodního slajdu s QR kódem se místo obecného „Sledujte plátno“ ukáže „Jste připojeni“ s názvem lekce a informací, že hodina začíná. Dole na každé obrazovce je nově „název lekce · krok X z Y“, takže je hned vidět, že mobil ukazuje totéž co plátno.
- Výuka: když se krok, na kterém hodina stojí, mezitím smaže nebo změní (např. ubude vybraných slajdů), hodina místo prázdné obrazovky pokračuje prvním krokem / prvním slajdem.

## 1.38.1 – 3. 11. 2026
- Výuka › seznam lekcí: u běžící hodiny tlačítka **‹ Zpět** a **Další ›** – posouvají hodinu (plátno i mobily) přímo ze seznamu.
- Výuka › seznam lekcí: u každé lekce tlačítko **▦ QR** – lightbox s QR kódem pro připojení (trvalý odkaz lekce), kódem běžící hodiny, kopírováním odkazu a zobrazením přes celou obrazovku.
- Úvodní slajd s QR kódem se v přehledu hodiny už neukazuje jako „odpovídá se · 0 odpovědí“.

## 1.38.0 – 3. 11. 2026
- Výuka – **úvodní slajd s QR kódem**: nový krok „📲 Úvodní slajd s QR“ (každá nová lekce ho má jako první) – na plátně velký QR kód, název lekce, adresa a kód hodiny.
- Výuka – **QR kód lekce do vlastní prezentace**: každá lekce má trvalý odkaz (…/vyuka/l/xxxxxx), který vede vždy do právě běžící hodiny. Kdo ho otevře před začátkem, počká a připojí se sám, jakmile začnete promítat. V editoru lekce: kopírování odkazu, stažení celého slajdu 16:9 (PNG pro PowerPoint) nebo samotného QR kódu.
- Databáze: sloupec vy_lessons.token (doplní se automaticky).

## 1.37.0 – 3. 11. 2026
- Výuka › seznam lekcí: u běžící hodiny živý přehled, co se právě děje – krok (např. „Krok 5 z 12 · 📊 Hlasování: …“ nebo „výklad – slajd 3 z 20“), fáze otázky (odpovídá se / uzavřeno / vyhodnoceno) a počet odpovědí, kolik studentů má hodinu otevřenou, nezodpovězené otázky studentů, otázka na plátně, kód a délka hodiny. Obnovuje se samo každé 4 sekundy.
- Databáze: tabulka vy_seen (doplní se automaticky).

## 1.36.0 – 3. 11. 2026
- Výuka – **otázky studentů po celou hodinu**: na mobilu je stále tlačítko „💬 Zeptat se“; otázku lze poslat anonymně nebo s přezdívkou a otázky spolužáků podpořit 👍.
  - Vyučující má na plátně (tlačítko 💬 Otázky, klávesa O) i v ovladači seznam otázek seřazený podle podpory: zobrazit otázku velce na plátně, ✓ označit jako zodpovězenou, ✗ zamítnout (spolužáci ji neuvidí, autor vidí „zamítnuto“), ↺ vrátit.
  - Statistika: zodpovězeno / zbývá / zamítnuto – v panelu, v ovladači i ve výsledcích lekce.
  - V editoru lekce přepínač „💬 dotazy studentů“ (zapnuto/vypnuto).
- Výuka – **pozastavení hodiny**: ⏸ Pozastavit / ▶ Pokračovat na liště promítání, v ovladači i v seznamu lekcí (tam i ⏹ Ukončit). Kód hodiny zůstává platný, studenti mezitím vidí „Hodina je pozastavená“.
- Výuka – **rozložení odpovědí** u hlasování, kvízu a výběru z karet: pod sebou, ve dvou sloupcích, nebo vedle sebe v řadě (na plátně jako sloupcový graf).
- Tlačítko „Uzavřít“ u otázky se jmenuje „🔒 Uzavřít odpovídání“, aby se nepletlo s pozastavením hodiny.
- Databáze: tabulky vy_questions, vy_qvotes; sloupce vy_lessons.qa, vy_runs.q_shown a paused (doplní se automaticky).

## 1.35.1 – 3. 11. 2026
- Výuka: volba „Výsledky uvidí studenti hned po odeslání odpovědi“ teď platí vždy – i když jste ji změnili během už spuštěné hodiny nebo hodina začala dřív, než aktivita existovala.

## 1.35.0 – 3. 11. 2026
- Výuka › Výsledky: u každé aktivity tlačítko **Smazat data této aktivity** (všechny odpovědi ze všech hodin) a dole **Smazat všechna data lekce**.
- Promítání: zřetelné tlačítka **‹ Zpět** a **Další ›** na liště a velké šipky po stranách plátna (zobrazí se při pohybu myši); zpět jde i šipkou ← na klávesnici a v ovladači. Mobily studentů se vrátí spolu s plátnem.

## 1.34.3 – 3. 11. 2026
- Výuka: student nejdřív vybere odpověď a pak ji potvrdí tlačítkem **Odeslat odpověď**. Odeslanou odpověď už nejde změnit (ani opakovaným odesláním) – na každou otázku jedna odpověď. Vyučující může odpovědi na krok smazat tlačítkem ↺ a nechat odpovídat znovu.

## 1.34.2 – 3. 11. 2026
- Výuka: studenti po naskenování QR kódu viděli jen „Sledujte plátno“, i když byla na plátně otázka – stalo se, když se promítání poprvé otevřelo ještě u prázdné lekce. Promítání teď při otevření vždy sjednotí plátno a mobily.
- Výuka: administrace a odkazy už nepřesměrovávají na vnitřní cestu hostingu (/kopeckykamil/vyuka) – vše vede na www.kopeckykamil.cz/vyuka.
- Výuka: v seznamu lekcí návod „Jak probíhá hodina?“; srozumitelnější čekací obrazovka u studentů.

## 1.34.1 – 3. 11. 2026
- Náhledy slajdů (vlevo v editoru i v prohlížeči prezentace) odpovídají skutečným slajdům: dřív přebíraly styl tlačítka, ve kterém jsou – texty bez vlastního zarovnání se centrovaly a písmo se lišilo.

## 1.34.0 – 3. 11. 2026
- **Zpráva studentům** (předmět › Microsoft Teams): vlastní zpráva, např. zrušená výuka nebo změna místnosti – rychlé šablony, volba „Důležité“ (v Teams výrazná červená karta), výběr kanálů, odeslání i do dalších předmětů najednou.
- Zprávu lze zároveň vyvěsit jako **oznámení nahoře na stránce předmětu** (do konce dneška, zítřka nebo na týden); vidí ho studenti i před zadáním vstupního kódu. Stáhnout jde jedním tlačítkem.
- Databáze: sloupce subjects.notice a notice_until (doplní se automaticky).

## 1.33.2 – 3. 11. 2026
- Převod PPTX: obrázky vložené jako výplň tvaru (časté u prezentací z Canvy) se znovu zobrazují – od verze 1.32.0 zůstávaly prázdné.
- Převod PPTX: obrázky jen ve formátu SVG (bez náhradního PNG, např. ikona gamepadu) se převádějí.
- „↻ Opravit z PPTX“ doplní do starších prezentací chybějící SVG obrázky.

## 1.33.1 – 3. 11. 2026
- Výuka: adresa pro studenty se ukazuje jako úvodní stránka výuky (www.kopeckykamil.cz/vyuka) a správně se zjistí i na hostingu, který složku interně spouští z jiné cesty (např. /kopeckykamil/vyuka). QR kód vede rovnou do hodiny (…/vyuka/v/kód).

## 1.33.0 – 3. 11. 2026
- Nová část **Výuka v učebně** (/vyuka) pro prezenční výuku, spravovaná v administraci (menu „Výuka v učebně“):
  - lekce lze zakládat, řadit, duplikovat, skrývat (skrytá se neukazuje na úvodní stránce výuky, promítat jde dál),
  - kroky lekce: slajdy z prezentací Pro studenty (celé nebo vybrané slajdy), vlastní slajdy (upravují se v editoru slajdů), hlasování, kvíz (bez soutěže), třídění do 2–4 skupin, slovní mrak a otázky k textu (výběr z možností i otevřené odpovědi); obrázky u otázek i odpovědí,
  - promítání: slajdy přes celou obrazovku, u aktivit QR kód s kódem hodiny, živé výsledky (grafy, třídění, slovní mrak), uzavření odpovídání, vyhodnocení se správnými odpověďmi, ovládání klávesnicí,
  - studenti na mobilu: připojení přes QR kód nebo šestimístný kód, hlasování a třídění anonymně, u kvízu přezdívka; po vyhodnocení vidí správné odpovědi a výsledky,
  - výsledky každé hodiny zůstanou uložené (Výsledky u lekce).
  - **ovladač pro mobil/tablet vyučujícího** (🎛️ Ovladač): přepínání kroků, uzavření odpovídání, zobrazení výsledků a vyhodnocení – plátno se řídí podle něj; QR kód s ovladačem najdete i na liště promítání,
  - u každé aktivity nastavení, kdy studenti uvidí výsledky: **hned po odeslání odpovědi**, nebo **až na pokyn vyučujícího**,
  - aktivita **Výběr z karet**: studenti vybírají z karet (obrázek, text nebo obojí), na plátně se karty seřadí podle počtu výběrů,
  - **samostatná administrace výuky** na /vyuka/admin (jen lekce); v administraci Pro studenty je na ni jen odkaz „Výuka v učebně ↗“.
- Samostatná vstupní složka `vyuka/` pro adresu www.kopeckykamil.cz/vyuka (viz README).
- Editor slajdů umí otevřít konkrétní slajd (adresa s ?slajd=…).
- Databáze: nové tabulky vy_lessons, vy_steps, vy_runs, vy_responses (doplní se automaticky). Záloha je obsahuje.

## 1.32.0 – 1. 11. 2026
- Převod PPTX: řádkování nastavené „přesně v bodech“ (časté u prezentací z Gammy, Canvy apod.) se už přenáší – víceřádkové nadpisy se nepřekrývají s textem pod nimi. Přenáší se i mezera za odstavcem.
- Řádky textu s jiným písmem (např. Montserrat) se už neroztahují.
- Převod PPTX: vlastní tvary (custGeom) se kreslí ve skutečném tvaru – např. oranžový proužek u rámečku s poznámkou už nepřekryje celý rámeček i s textem.
- „↻ Opravit z PPTX“ opraví řádkování a vlastní tvary i v již převedených prezentacích (ruční úpravy zůstanou).

## 1.31.0 – 1. 11. 2026
- Zvuky a videa vložená do slajdů PowerPointu se při převodu převádějí: zvuk se na slajdu ukáže jako ikona (stejná jako v PowerPointu), klik ji přehraje/zastaví a během přehrávání ikona jemně pulzuje. Přenáší se i nastavení „spustit automaticky“, „skrýt během prezentace“ a „opakovat“. Video se převede jako přehrávatelné video s náhledem.
- Editor slajdů: nové tlačítko „Zvuk“ (nahrání MP3/WAV/M4A/OGG) a u vybraného zvuku přepínače „▶ automaticky“ a „👁 ikona“ (skrytí ikony, jen při automatickém přehrání).
- „↻ Opravit z PPTX“ doplní do již převedených prezentací chybějící zvuky a videa (nahradí jejich dosavadní statický obrázek).
- Zvuk, video ani odkaz u okraje slajdu už „nespolkne“ zóna pro listování – klik na ně funguje.
- Nepodporované formáty (WMA, WMV, AVI, MIDI) se nepřevedou a převod na ně upozorní.

## 1.30.0 – 1. 11. 2026
- Veřejné sdílení prezentací mimo kurz jde zapnout a vypnout: v seznamu prezentací předmětu přepínač „🌐 sdíleno veřejně / nesdíleno mimo kurz“ (při zapnutí se odkaz rovnou zkopíruje), v editoru u každého odkazu přepínač „sdílení zapnuto/vypnuto“. Vypnutý odkaz (i vložený embed) nefunguje, po zapnutí funguje zase stejný odkaz.
- Tlačítko v editoru ukazuje stav „Sdíleno veřejně“.
- Databáze: sloupec shares.active (doplní se automaticky).

## 1.29.1 – 1. 11. 2026
- Testy: u každé otázky tlačítko „✨ Navrhnout vysvětlení“ – AI napíše krátké vysvětlení správné odpovědi pro studenty (u všech typů otázek), podle prezentací předmětu a případně s odkazem na slajd [S12].

## 1.29.0 – 1. 11. 2026
- Kontrola testu AI (admin): volba přísnosti – mírná (jen skutečné chyby), běžná (výchozí, už bez hnidopišství), důkladná.
- Diskuse s AI o kontrole: u každé výtky „💬 Nesouhlasím / diskutovat“ a chat pod výsledky. AI zná test, svou kontrolu i prezentace předmětu; když máte pravdu, výtku stáhne, jinak vysvětlí nebo navrhne lepší znění.

## 1.28.0 – 1. 11. 2026
- Nový typ otázky „⇄ Třídění do skupin“: 2–4 skupiny (např. Fakta × Názory) a položky (text i obrázek), které studenti přetáhnou – nebo na mobilu ťuknou a ťuknou na skupinu – do správné skupiny. Po vyhodnocení se u špatně zařazených ukáže, kam patří. Položky umí navrhnout AI.
- „Kontrola testu AI“ v editoru testu: AI projde všechny otázky a vypíše chyby, upozornění a tipy (špatně označené odpovědi, víc správných, nejasné zadání, nápověda ve znění, překlepy, nesoulad s prezentacemi) s návrhem opravy a odkazem na otázku.
- Databáze: typ otázky „sort“ a sloupec questions.cats (doplní se automaticky).

## 1.27.0 – 1. 11. 2026
- Testy: u otázky s výběrem tlačítko „✨ Navrhnout odpovědi AI“ – k zadání navrhne 3–6 možností (jedna správná, u typu „více správných“ 2–3), věrohodné špatné odpovědi a vysvětlení. Už napsané možnosti zachová a doplní zbytek. Vychází z prezentací předmětu.
- Nový typ otázky „✨ Otevřená – hodnotí AI“: student napíše odpověď vlastními slovy, AI ji porovná se vzorovou odpovědí (kterou umí i navrhnout), řekne správně/špatně a napíše krátkou zpětnou vazbu. Když AI není dostupná, student uvidí vzorovou odpověď.
- Možnosti odpovědí se studentům míchají vždy náhodně (u ano/ne ne) – pořadí správných odpovědí se nedá naučit. Volba v testu teď míchá jen pořadí otázek.
- Databáze: typ otázky „ai“ a sloupec questions.rubric (doplní se automaticky).

## 1.26.1 – 31. 10. 2026
- Mobil: záložky předmětu jsou vidět všechny najednou jako dlaždice (zalomené do řádků) – dřív byly vidět jen první tři a zbytek se musel posouvat.
- Widget Buy me a coffee jen na úvodní stránce (/studenti), v předmětech, prezentacích a lekcích už není.

## 1.26.0 – 31. 10. 2026
- Teams: jeden předmět může posílat do více kanálů a týmů najednou – adresy webhooků po řádcích, volitelně s názvem („Název | https://…“). Oznámení i zkušební zpráva jdou do všech; když některý kanál selže, administrace řekne který.
- Návod v administraci podle toho, jak to funguje na UP (aplikace Pracovní postupy → Šablony → „Send webhook alerts to a channel“).

## 1.25.2 – 31. 10. 2026
- Widget Buy me a coffee bez vyskakovací bubliny se zprávou – zůstává jen tlačítko.

## 1.25.1 – 31. 10. 2026
- Oprava záložky „Web“ v Microsoft Teams („web odmítl připojení“): hosting/nadřazený web posílal zákaz zobrazení v rámečku (X-Frame-Options). Aplikace ho teď ruší a sama povoluje zobrazení jen v Teams a na webech Microsoftu (CSP frame-ancestors); administrace se v cizím rámečku zobrazit nedá.

## 1.25.0 – 31. 10. 2026
- Návštěvnost: přehled Dnes / Včera / Za období / Celkem (od prvního měření) – návštěvy i zobrazení.
- Graf návštěvnosti v čase (návštěvy a zobrazení) s popiskem po najetí myší; po dnech, u roku po týdnech, u dlouhého období po měsících. Nové období „vše“.
- Filtr na předmět (stránka předmětu, jeho prezentace, lekce, testy a mapy).

## 1.24.0 – 31. 10. 2026
- Administrace: v levém menu se pod „Předměty“ rozbalí právě otevřený předmět – Údaje předmětu a všechny části obsahu (Úvodní slovo … Microsoft Teams). Zvýrazní se i při úpravě lekce, prezentace, testu nebo mapy.

## 1.23.2 – 31. 10. 2026
- Záložky obsahu předmětu v adminu (a záložky předmětu u studentů) se na počítači zalomí do dalšího řádku – žádná se neschová za okraj.
- V hlavičce obsahu předmětu nové tlačítko „Teams“ s počtem novinek k oznámení.

## 1.23.1 – 31. 10. 2026
- Teams: oznamování je nově ruční (výchozí) – v záložce „Microsoft Teams“ je přehled novinek, které studenti vidí a ještě nebyly oznámeny; vyberete, co poslat, připíšete vzkaz a jedním klikem odešlete jednu zprávu se seznamem a odkazy. „Neoznamovat vybrané“ je skryje bez odeslání. Automatické oznamování jde zapnout zaškrtnutím.
- V Teams jde poslat i samotný vzkaz studentům (bez novinek).

## 1.23.0 – 31. 10. 2026
- Microsoft Teams (nová záložka v obsahu předmětu):
  - Upozornění do kanálu týmu přes Workflows webhook: nová lekce, prezentace, video, materiál (i naplánované – oznámí se, jakmile se odkryjí), volitelně otázky z chatu. Každá věc se oznámí jen jednou; co studenti vidí už při zapnutí, se neoznamuje. Tlačítko „Poslat zkušební zprávu“.
  - Předmět jako záložka „Web“ v týmu: připravený odkaz, u předmětů s kódem i s klíčem, aby studenti v Teams nemuseli kód zadávat.
- Přihlášení studentů funguje i uvnitř Teams (cookies na HTTPS se SameSite=None).
- Databáze: sloupce subjects.teams_* a tabulka teams_sent (doplní se automaticky).

## 1.22.3 – 31. 10. 2026
- „↻ Opravit z PPTX“: spolehlivé párování slajdů i po smazání nebo vložení slajdů – podle textu a podle obrázků (dřív se po smazání prvního slajdu mohly slajdy spárovat posunutě a oprava se k některým nedostala).

## 1.22.2 – 31. 10. 2026
- Oprava animovaných GIFů s průhlednou černou (jiskry): na některých hostinzích se snímky slévaly do sebe nebo se objevil zelený obdélník – knihovna GD tam jinak zachází s průhledností. Skládání snímků teď průhlednost (alfa kanál) vůbec nepoužívá, takže výsledek je všude stejný. Stačí znovu „↻ Opravit z PPTX“.

## 1.22.1 – 31. 10. 2026
- Animované GIFy s průhlednou barvou (bílou i černou) jsou teď opravdu průhledné i u „optimalizovaných“ GIFů: snímky se poskládají, barva se zprůhlední a uloží se jako celé snímky – nic se nerozmazává a pod GIFem je vidět slajd. Vyzkoušeno na prezentaci Kybergrooming (jiskřičky, hvězdičky).
- Oprava: prolnutí (záložní řešení pro obří GIFy) se na webu neaplikovalo.
- Už nahrané prezentace: v editoru jednou klikněte na „↻ Opravit z PPTX“.

## 1.22.0 – 31. 10. 2026
- Oprava: animované GIFy s průhlednou barvou z PowerPointu se „rozmazávaly“ (předchozí snímky nezmizely). Průhlednost se teď zapisuje jen tak, aby se každý snímek před dalším smazal; u GIFů, kde to nejde, zůstane původní animace a bílé pozadí se na slajdu skryje prolnutím. Už nahrané prezentace opraví znovu tlačítko „↻ Opravit z PPTX“.
- Editor slajdů: tlačítka Zpět / Znovu (Ctrl+Z, Ctrl+Y) – pro každý slajd zvlášť, až 100 kroků.
- Tvary: menu Tvar ▾ – obdélník a elipsa s výplní nebo jen obrys. U vybraného prvku nově „bez výplně“ (⊘), barva a tloušťka obrysu (i bez obrysu).
- Oprava: tlačítko „Náhled slajdu“ v editoru opět funguje.

## 1.21.0 – 31. 10. 2026
- Úvodní slovo k celému předmětu (i bez lekcí): v adminu nová první záložka obsahu „Úvodní slovo“ s náhledem a tlačítkem „Navrhnout AI“ podle obsahu předmětu. Studenti ho vidí nahoře na stránce předmětu s fotkou a podpisem – při příchodu rozbalené, na dalších záložkách sbalené (jde rozbalit).
- Databáze: sloupec subjects.welcome (doplní se automaticky).

## 1.20.0 – 31. 10. 2026
- Animované GIFy zůstávají animované – při převodu PPTX i při nahrání obrázku do slajdu nebo do testu (dřív se z nich stal statický obrázek).
- Průhlednost obrázků z PowerPointu: „Nastavit průhlednou barvu“ (typicky bílé pozadí loga nebo GIFu) i průhlednost obrázku se převádí. U animovaných GIFů se průhledná barva nastaví ve všech snímcích, animace zůstane. Pořadí vrstev odpovídá PowerPointu.
- Tlačítko v editoru prezentace „↻ Opravit z PPTX“ (dřív „Doplnit šipky“): z původního souboru doplní chybějící čáry a šipky, rozpohybuje animované GIFy a obnoví průhlednost obrázků. Ruční úpravy, komentáře i výklad zůstanou.

## 1.19.1 – 31. 10. 2026
- AI sylabus je stručný: krátký úvod a „Co budeme v kurzu řešit“ – seznam témat podle prezentací s jednou větou. Cíle, postup, podmínky ani literaturu nepíše, pokud o ně požádáte v Zadání pro AI.

## 1.19.0 – 31. 10. 2026
- Sylabus: tlačítko „Navrhnout sylabus AI“ – AI napíše sylabus hlavně podle prezentací předmětu, doplní videa, materiály, odkazy, lekce, pojmy a dovednosti (anotace, cíle, výsledky učení, témata, studijní materiály, postup studia, podmínky). Literaturu ani podmínky si nevymýšlí. Volitelné „Zadání pro AI“ (kredity, zakončení, bloky…). Návrh jde před uložením upravit.
- Lekce: nová první část „Úvodní slovo“ s fotkou vyučujícího a podpisem. V editoru lekce je nahoře, s tlačítkem „Navrhnout AI“ podle obsahu lekce.
- Databáze: sloupec lessons.welcome (doplní se automaticky).

## 1.18.0 – 30. 10. 2026
- Editor prezentace: tlačítko „Náhled slajdu“ pod plátnem (nebo klávesa P) – slajd ve velkém, přesně jak ho uvidí studenti: videa jdou přehrát, fungují odkazy i odkrývání, pod slajdem je namluvený výklad a komentář. Šipkami ←/→ se listuje, po zavření editor zůstane na posledním prohlíženém slajdu.
- Nahraná videa (MP4) ukazují v editoru první snímek místo černého obdélníku.

## 1.17.1 – 30. 10. 2026
- Vložení videa na slajd: místo nejasného okna prohlížeče přehledný dialog se dvěma volbami – „Nahrát video z počítače“ a „Vložit odkaz“ (YouTube, Vimeo, MP4). Při nahrávání se ukazuje název a velikost souboru.

## 1.17.0 – 30. 10. 2026
- Editor slajdů: nové prvky Čára a Šipka. Konce jdou chytit a táhnout (Shift = úhel po 15°), čára se posouvá tažením. Nástroje: barva, tloušťka (0,75–12 pt), plná/čárkovaná/tečkovaná, šipka na začátku/konci, velikost hrotu, prohození směru.
- Převod PPTX: opraveno vynechávání spojnic a šipek, které mají barvu z motivu (typicky „Přímá spojnice se šipkou“ s vlastní tloušťkou). Nově se převádí i čárkování/tečkování, velikost hrotu a další typy spojnic.
- Tlačítko „↗ Doplnit šipky z PPTX“ v editoru prezentace: z původního souboru doplní jen chybějící čáry a šipky, ruční úpravy slajdů zůstanou.
- Čáry se vykreslují ve skutečném poměru stran – tloušťka i hroty šipek odpovídají PowerPointu.

## 1.16.2 – 30. 10. 2026
- Klíčová slova se už nevyznačují v textu slajdů prezentací (zůstávají v záložce Klíčová slova).

## 1.16.1 – 30. 10. 2026
- Oprava: přehrávač namluveného výkladu v prohlížeči prezentace (rychlost přetékala z panelu, tlačítko přehrát bylo zmáčknuté). Nově: tlačítko, posuvník s časem pod ním a rychlost vpravo – na počítači i mobilu.

## 1.16.0 – 30. 10. 2026
- Editor prezentace: kopírování slajdů do schránky (tlačítko 📋 u slajdu nebo Ctrl+C; se Shiftem se přidávají další slajdy) a vložení kamkoli – tlačítkem „Vložit“ v liště schránky, Ctrl+V, nebo přes „+ vložit slajd“ → „Vložit ze schránky“.
- Vkládat jde i do jiné prezentace (schránka platí v celém prohlížeči, i v jiné záložce). S slajdem se zkopírují obrázky, videa, obrázek slajdu, komentář i namluvený výklad.

## 1.15.1 – 30. 10. 2026
- Widget „Buy me a coffee“ (kopeckyk) na všech veřejných stránkách – ne v administraci a ne ve vložených (embed) prezentacích. Kde je tlačítko Chat, posune se widget nad něj, aby se nepřekrývaly.

## 1.15.0 – 30. 10. 2026
- Prohlížeč prezentace: při přehrávání namluveného výkladu se v komentáři ke slajdu zvýrazňuje právě čtené slovo (přečtený text tmavý, zbytek ztlumený). Kliknutím na slovo se výklad přetočí na to místo. Zvýrazňování jde vypnout zaškrtávátkem u komentáře.
- Nově namluvené slajdy (tlačítko Namluvit) si ukládají přesné časy slov z ElevenLabs; u starších nahrávek a vlastních MP3 se poloha odhaduje podle délky slov a pauz za interpunkcí.
- Databáze: sloupec slides.audio_timing (doplní se automaticky).

## 1.14.0 – 30. 10. 2026
- Testy: nová otázka se přidává formulářem (typ otázky, zadání, možnosti se zaškrtnutím správné, vysvětlení) a hned se uloží.
- Obrázky v testech: k zadání otázky i ke každé možnosti (možnost může být jen obrázek, jen text, nebo obojí). Obrázek k zadání jde vložit i ze schránky (Ctrl+V).
- Studenti vidí obrázkové možnosti jako dlaždice; obrázek k zadání se dá otevřít ve větší velikosti.
- U existujících otázek jde změnit i typ; hromadné vložení z textu zůstává jako rozbalovací část.
- Databáze: sloupce questions.image a answers.image (doplní se automaticky).

## 1.13.0 – 30. 10. 2026
- Komentář ke slajdu: nové tlačítko „Opravit pravopis“ – AI opraví jen překlepy, pravopis, diakritiku a interpunkci; změny se ukážou zvýrazněně (škrtnuté/doplněné) a použijí se až po potvrzení.
- „Zadání pro AI“: vlastní upřesnění pro Navrhnout AI (délka, tykání, příklady, styl…), rychlé volby jedním klikem; zadání se pamatuje pro každou prezentaci.

## 1.12.0 – 30. 10. 2026
- Základní literatura v lekcích: v editoru lekce jde každou položku (materiál, prezentaci, video, odkaz, mapu, test) označit hvězdičkou a zase odznačit.
- Studenti vidí na začátku lekce rámeček „Základní literatura“ s odkazy na označené kroky a samotné kroky jsou zvýrazněné štítkem.
- Databáze: nový sloupec lesson_items.featured (doplní se automaticky).

## 1.11.1 – 30. 10. 2026
- Úprava materiálu (tlačítko Upravit) obsahuje i zaškrtávací políčka druhů – materiál jde zařadit třeba zároveň pro učitele i pro rodiče.
- V seznamu materiálů se u více druhů ukazuje první druh a „+N“, celý výčet po najetí myší.

## 1.11.0 – 30. 10. 2026
- Rozvržení stránek podle e-bezpeci.cz / kopeckykamil.cz: širší obsah (max. 1440 px), plynulé okraje, ilustrace v hlavičce ukotvená vpravo s přechodem.
- Klíčová slova u studentů jako barevné dlaždice s ikonou ve více sloupcích (na mobilu pod sebou), hledání funguje dál.
- Admin: klíčová slova a „Co bych měl/a umět“ jdou upravit (tlačítko Upravit), ne jen smazat. Upravit jde nyní vše: lekce, prezentace, materiály, videa, odkazy, pojmy, mapy, testy, výstupy i předměty.

## 1.10.0 – 30. 10. 2026
- **Sdílení materiálů mezi předměty**: v Materiálech je „Převzít materiál z jiného předmětu“ (s hledáním). Převzatý materiál je stejný soubor – úpravy (název, soubor, druh) se projeví ve všech předmětech. V každém předmětu má vlastní pořadí; v převzatém předmětu ho jde jen odebrat (v původním zůstane). Studenti si ho stáhnou s přístupem do kteréhokoli z předmětů. Převzaté materiály jdou vkládat i do lekcí.

## 1.9.2 – 30. 10. 2026
- **Úprava materiálů, videí a odkazů** přímo v seznamu (tlačítko Upravit): název, popis, výměna souboru nebo nové stažení z adresy; u videí změna odkazu nebo nahrání nového MP4; u odkazů adresa, název a popis. Po výměně PDF se znovu vytvoří náhled titulní strany.

## 1.9.1 – 30. 10. 2026
- Materiál může patřit do **více druhů zároveň** (např. příručka pro učitele i rodiče) – zobrazí se ve všech zvolených skupinách s poznámkou „také: …“. Druhy se zaškrtávají při přidání i v řádku materiálu.

## 1.9.0 – 30. 10. 2026
- Nové: **Lekce** – předmět může mít libovolně lekcí. Každá má **průvodce studiem** (text s formátováním) a obsah v pořadí, v jakém ho má student projít: prezentace, materiály, videa, odkazy, pojmové mapy, cvičné testy a textové pokyny/úkoly. Ke každé položce jde připsat pokyn („projděte slajdy 1–20“). Lekce jde zveřejnit/skrýt, duplikovat a řadit; student si lekci odškrtne jako prostudovanou a přejde na další.
- Nové: **prezentace a videa jde studentům zapínat a vypínat** a také **naplánovat zveřejnění** na konkrétní datum a čas – obsah se odhalí sám v průběhu semestru. Skrytý obsah se nezobrazí ani v lekcích a hledání.
- Nové: **náhledový slajd prezentace** – v editoru jde zvolit, který slajd se ukazuje jako náhled (v seznamu prezentací i v lekcích).
- Výraznější nadpisy skupin u videí a materiálů (Videopřednášky, Vzdělávací animace…).

## 1.8.0 – 30. 10. 2026
- **Materiály podle druhu**: Příručky pro učitele, Příručky pro rodiče, Odborné monografie, Výzkumné zprávy, Přehledové a pracovní listy, Letáčky a skládačky, Ostatní. Druh se volí při přidání i přepnutím v řádku, pořadí šipkami.
- **Náhled titulní strany** u PDF a obrázků (PDF vykreslí prohlížeč v administraci pomocí pdf.js, obrázky zmenší server). Studenti vidí materiály jako karty s náhledem.
- **Materiál z webové adresy**: stačí vložit odkaz na soubor – systém ho stáhne a uloží. Když to zdrojový web nedovolí, materiál zůstane jako odkaz.
- **Odkazy jsou jen webové stránky**: adresa souboru (PDF, Word…) vložená do Odkazů se automaticky stáhne do Materiálů; dřívější odkazy na soubory přesunete jedním tlačítkem.
- **Pojmové mapy**: úzké buňky, které se natahovaly do výšky, se samy rozšíří; přehnaně vysoké prázdné buňky se zmenší. Velikost buňky jde měnit tažením za roh (ručně nastavenou velikost automatika nemění) a tlačítkem „Velikost podle textu“ jde vše přepočítat.
- **Editor slajdů**: výběr písma – písma použitá v prezentaci jdou převzít na jiný slajd (plus několik dalších písem).
- **Videa na slajdech**: tlačítko Video vloží YouTube, Vimeo nebo MP4 (odkaz nebo nahraný soubor, i velký). Studenti video přehrají kliknutím přímo na slajdu.

## 1.7.2 – 30. 10. 2026
- Oprava: v editoru prezentace se slajd na velkých monitorech a vysokých rozlišeních vždy vejde celý na výšku obrazovky (dřív přetékal přes spodní okraj). Velikost se přizpůsobí i při změně velikosti okna.

## 1.7.1 – 30. 10. 2026
- Oprava: web funguje i pod doménou, kterou hosting vnitřně přesměrovává do podsložky (např. www.kopeckykamil.cz/studenti → /new/studenti). Odkazy, přihlášení i soubory se teď řídí adresou, kterou vidí návštěvník; stejná instalace jde zároveň i pod new.e-bezpeci.cz/studenti. (Ruční přepsání: `'base' => '/studenti'` v konfiguraci.)

## 1.7.0 – 29. 10. 2026
- Nové: **předpona tabulek** (např. `pst_`) – systém může bezpečně sdílet databázi s jiným webem. Instalátor ji nabízí (výchozí `pst_`) a odmítne instalaci, když by se tabulky pomíchaly s cizími. V konfiguraci jde o položku `'prefix'` v části `db`.
- Záloha a import pracují jen s tabulkami tohoto systému (s jeho předponou); cizí tabulky ve stejné databázi nechají být.
- Stávající instalace bez předpony fungují beze změny.

## 1.6.1 – 29. 10. 2026
- Chybová stránka místo obecného „Na serveru nastala chyba“ řekne, co je špatně (spojení s databází, heslo, název databáze, chybějící tabulky, práva ke složce storage, chybějící rozšíření PHP) – bez citlivých údajů.
- Nepovedená automatická úprava databáze už neshodí celý web; zapíše se do `storage/last-error.txt` a zkusí se znovu.
- Ověřeno na PHP 8.2.29.

## 1.6.0 – 29. 10. 2026
- **Velké soubory bez ohledu na limit hostingu**: prezentace, videa, PDF i zálohy větší než `upload_max_filesize` posílá prohlížeč automaticky po částech (cca 3–8 MB), server je složí. Při výpadku spojení se část zkusí poslat znovu. Ověřeno na 67MB prezentaci při limitu 4 MB.
- **Nahrávání přes FTP**: soubory nahrané do složky `storage/ftp/` jde vybrat v nabídce „nebo soubor nahraný přes FTP“ u prezentací, materiálů a videí. Po zpracování se soubor ze složky přesune na správné místo.
- Nedokončené části nahrávání se samy mažou po 24 hodinách.

## 1.5.2 – 29. 10. 2026
- Nové ilustrace předmětů Mediální výchova, Rizika internetové komunikace pro učitele a Umělá inteligence v práci učitele (opravené displeje zařízení). Nahradí se samy, pokud má předmět původní výchozí obrázek; vlastní nahrané obrázky zůstanou.

## 1.5.1 – 29. 10. 2026
- Oprava: po nahrání nové verze se databáze upraví hned při první návštěvě webu (dřív až po otevření administrace – do té doby mohly stránky předmětů hlásit „Na serveru nastala chyba“).
- Při chybě vidí přihlášený správce její podrobnosti; poslední chyba se zapisuje i do souboru `storage/last-error.txt` (dostupný přes FTP).

## 1.5.0 – 29. 10. 2026
- Nové sekce předmětu: **Sylabus** (text s jednoduchým formátováním a živým náhledem) a **Co bych měl/a umět** – samostatné dovednosti spojené do témat, u každé volitelný odkaz „Kde to najdu“ (prezentace i na konkrétní slajd, mapa, test, video, materiál). Studenti si dovednosti odškrtávají a vidí ukazatel, kolik už umí.
- **Videa se třídí** na Videopřednášky / Vzdělávací animace / Ostatní, **odkazy** na Webové stránky / Materiály ke stažení (u nových odkazů se druh pozná z adresy).
- **Řazení šipkami ▲▼** ve všech seznamech administrace (předměty, prezentace, materiály, videa, odkazy, dovednosti) – funguje i na tabletu a mobilu, kde přetahování nejde.
- **Rychlé přidání otázek do testu** – vložíte text, správnou odpověď označíte `*`, ostatní `-`; test se uloží sám. Tlačítko pro otázku se 4 odpověďmi (jedna správná). Testy se vyhodnocují na konci.
- Pojmové mapy: buňky se přizpůsobí textu (nic se neusekne), obsah je zarovnaný vlevo, dlouhé adresy se zkracují na čitelný odkaz, u buněk s videem se skryje adresa videa (export ji zachová).
- **Responzivita**: administrace má na mobilu a tabletu skládací menu, upravené formuláře, editor testu a mapy; studentská část má kompaktní záhlaví, nástroje mapy, aktivní záložku vždy na očích.
- Oprava: úprava názvu videa nebo odkazu kliknutím už nesmaže jeho popis.

## 1.4.0 – 29. 10. 2026
- Nové: **aktivní odkazy ve slajdech** – tlačítko 🔗 v editoru. Při psaní udělá odkaz z označeného textu, jinak z celého prvku (obrázek, tvar, rámeček). Kromě webových adres jde odkázat i na jiný slajd prezentace (další, předchozí, slajd č. …). Studentům se webové odkazy otevřou v nové kartě. Odkazy z PowerPointu fungují dál.
- Videa v přehledu se spolehlivě přehrají přímo na stránce (YouTube včetně odkazů typu shorts/live/youtu.be, Vimeo, MP4, Dailymotion); pod každým je záložní odkaz „Otevřít na YouTube/Vimeu“ pro videa, která autor zakázal vkládat na jiné weby. Videa jde spustit i klávesnicí.
- Videa v pojmové mapě: stejné přehrávání a záložní odkaz.
- Oprava: přehrávač YouTube dostává správný referrer (jinak hlásí „chyba 153“).
- Odznaky v záhlaví (připojeno, přezdívka, Odpojit se, režim) mají tmavé pozadí a jsou čitelné i nad světlou ilustrací.

## 1.3.0 – 29. 10. 2026
- Nové: **model a nastavení hlasu ElevenLabs** v Nastavení – výběr modelu (Eleven v4, v4 Turbo, v3, Multilingual v2 … seznam se načítá z účtu), posuvníky stabilita, podobnost hlasu, výraznost stylu, rychlost řeči a zesílení hlasu.
- „Vyzkoušet česky“ použije právě nastavené (i neuložené) hodnoty, takže jde hned porovnat.
- „Namluvit vše“ umí přenamluvit i hotové slajdy novým hlasem či nastavením.
- Když nový model nezná některý parametr, systém požadavek automaticky zjednoduší a zkusí znovu.

## 1.2.0 – 29. 10. 2026
- Nové: **výběr hlasu ElevenLabs** – seznam hlasů se načítá z klíče v konfiguraci (vlastní/naklonované hlasy nahoře), s přehráním ukázky a tlačítkem „Vyzkoušet česky“. Hlas jde vybrat v Nastavení i přímo v editoru prezentace pod tlačítkem Namluvit; volba se uloží hned.
- Komentář ke slajdu se tlačítkem **Namluvit** převede na mluvené slovo (bez vybraného hlasu systém upozorní a nabídne výběr).
- Nové: předměty jde **zapnout a vypnout** (přepínač v seznamu předmětů i ve formuláři). Vypnutý předmět studenti vidí v seznamu šedě, nedá se otevřít ani v něm hledat.
- Nové: buňky pojmové mapy umí **text, obrázek a video** (YouTube, Vimeo, MP4). Video se přehraje v panelu po kliknutí, obrázek jde nahrát nebo vložit adresou.
- Nové: **převzetí obsahu z pojmové mapy do předmětu** – systém v buňkách najde videa, PDF/dokumenty a odkazy, vy vyberete, co chcete, a potvrdíte import (dokumenty se stáhnou na server do Materiálů). Po importu z OrgPadu se nabídne automaticky.
- Nové: student vidí svou **přezdívku a obrázek v záhlaví** všech stránek předmětu; kliknutím je změní.
- Databáze: nový sloupec `subjects.enabled` (doplní se sám při otevření administrace).

## 1.1.1 – 29. 10. 2026
- Pojmové mapy z OrgPadu jsou čitelné: pojmy se zvětší podle textu, mapa se rozloží bez překryvů, hlavní pojmy jsou zvýrazněné a úvodní pohled se přiblíží na hlavní pojem.
- Náhledy slajdů (miniatury, mobil) vypadají přesně jako velký slajd.
- V administraci se u prezentací zobrazuje první slajd.
- Oprava: přepínač světlého a tmavého režimu v administraci.
- Záhlaví prohlížeče prezentací je zarovnané s prezentací.

## 1.1.0 – 29. 10. 2026
- Nové: **Záloha a přenos** v administraci – export celého obsahu do jednoho ZIPu a import (z prohlížeče nebo přes FTP ze složky `storage/import/`).
- Nové: číslo verze v administraci a v zálohách, soubory `VERSION` a `CHANGELOG.md`.
- Nové: automatické úpravy databáze při aktualizaci (stačí přepsat soubory systému).

## 1.0.3 – 29. 10. 2026
- Ověřená kompatibilita s PHP 8.0–8.4, odstraněné funkce zastaralé v PHP 8.5.

## 1.0.2 – 29. 10. 2026
- Návod pro provoz na subdoméně `studenti.kopeckykamil.cz`.

## 1.0.1 – 29. 10. 2026
- Oprava chyby 500 na sdíleném hostingu (`.htaccess` bez `Options` a `php_value`, limity PHP v `.user.ini`).
- Hláška, když na serveru běží PHP starší než 8.0.

## 1.0.0 – 29. 10. 2026
- První verze: předměty s alternativními názvy a kódy, vstupní kódy na akademický rok, převod PowerPointu, prohlížeč s výkladem, editor slajdů, AI (OpenAI, ElevenLabs), pojmové mapy s importem z OrgPadu, cvičné testy, chat s přezdívkami, počet připojených, sdílení a embed, návštěvnost, světlý/tmavý režim.
