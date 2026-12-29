# TERMEK-EDITOR

## Tervező felület (2.2)

A `/tervezd-meg/` oldal tervezője egyetlen, mobilra és asztali gépre egyaránt tervezett felületet kapott:

- **Asztali gépen** balra az eszközök (Termék, Feltöltés, AI kép, Szöveg, Elemek, Sablonok) és a nyitott eszközpanel, középen a vászon, jobbra a kijelölt elem beállításai (Formázás / Rétegek) és a rendelési összesítő látható. A „Tervezd meg” cím és a Segítség a vászon alatt marad.
- **Tableten** az eszközpanel lebegve nyílik a vászon fölött, és hozzáadás után magától bezárul.
- **Mobilon** felül a termék (szín, méret) és a Kosárba gomb az árral, középen a vászon, alul öt fül (bekapcsolt AI-eszközökkel hat). A panelek alsó lapként nyílnak, a fülsor közben is elérhető marad, a vászon pedig a lap fölötti részre igazodik.
- A kijelölt elemhez a vászon alján gyorsmenü jelenik meg (Formázás, Másolat, Előre, Hátra, Középre, Törlés).
- A kijelölt elem jobb felső sarkán ceruza gomb is van: megnyitja a Formázás panelt, szövegnél rögtön a felirat mezőjébe ugrik.
- Mobilon a tervező a téma fejléce alatti helyet tölti ki, így a vászon alja a gyorsmenüvel görgetés nélkül is látszik a fülsor fölött.
- Ha a téma egy szülőelemen `transform`, `filter`, `will-change`, `contain` stb. tulajdonságot használ (pl. csúszó menühöz), a tervező oldalán ezek kikapcsolódnak, különben az alsó fülsor és a panelek a képernyőn kívül nyílnának meg.
- A scriptek a LiteSpeed Cache JS-minifikálásával is működnek (a `tests/minify-check.php` ellenőrzi); a MIME-típust szöveg-összehasonlítás vizsgálja, mert a `/^image\//` reguláris kifejezést a minifikáló megjegyzésnek nézte, és az egész tervező leállt.
- Hibakereséshez az oldal `?nb_debug=1` címmel megnyitva felül egy panelt mutat: verzió, betöltött termékek, fabric.js, stíluslap, gombok száma, a fülsor helye, a kikapcsolt szülő-tulajdonságok és a JavaScript-hibák. Telefonon képernyőképpel továbbítható.
- A szín- és méretválasztás közvetlenül a Termék panelen történik. Több méret esetén a vásárlónak kifejezetten választania kell; a Kosárba gomb ilyenkor megmutatja, mi hiányzik.
- A feliratot szövegmezőben lehet beírni és később szerkeszteni, ami telefonon is megbízhatóan működik.
- A Hátlap gombbal azonnal bekapcsolható a kétoldalas nyomtatás; a felár a gomb mellett látszik, és csak akkor kerül az árba, ha a hátlapon is van minta.
- Képet a vászonra húzva vagy Ctrl+V-vel is fel lehet tenni, a sablonok a panelben böngészhetők, az előnézet mód segédvonalak nélkül mutatja a terméket.
- A böngésző automatikusan megjegyzi a befejezetlen tervet, és visszatéréskor felajánlja a folytatást. Sikeres kosárba tétel után a piszkozat törlődik.
- A vászon belső mérete fix, csak a megjelenítés méreteződik, így ablakméret-változáskor vagy a mobilbillentyűzet megjelenésekor a tervben lévő elemek nem mozdulnak el.
- A stíluslap akkor is betöltődik, ha a fejlécből kimarad (oldalépítő, sablon, gyorsító bővítmény külön mobil gyorsítótárral vagy „nem használt CSS eltávolításával”): ilyenkor a shortcode a tervező elé is kiírja, és ha az oldalon mégsem érvényesül, a script maga tölti be. A CSS és JS verziója a fájl módosítási idejét is tartalmazza, így frissítés után nem marad régi példány a gyorsítótárban. A tervező gombjai a téma mobilos „teljes szélességű gomb” szabályától sem nyúlnak meg.
- A bővítmény frissítése után az első kérésnél egyszer kiürül a gyorsító bővítmények (LiteSpeed, WP Rocket, W3TC, WP Super Cache, WP Fastest Cache, SiteGround, Autoptimize, Breeze, Cache Enabler, Hummingbird, Nginx Helper) oldal-gyorsítótára, hogy ne maradjon régi, a már nem létező CSS-re hivatkozó (pl. mobil) oldalmásolat.

## AI képek (2.6)

Képkészítés az OpenAI API-val. Alapból **csak az admin látja**; a vásárlóknak eszközönként kapcsolható be a **Terméktervező → AI képek → Beállítások** oldalon (kikapcsolva / csak én / bejelentkezettek / mindenki). A csapatruha-tervezőt nem érinti.

**A `/tervezd-meg/` tervező „AI kép” paneljén:**

- **Képtervezés:** egy szövegmező, a vevő leírása alapján készül egy átlátszó hátterű minta. Az idézőjelbe tett szöveg felirat lesz.
- **Portré** (17 stílus), **Vicces szerepek** (8 figura: király, űrhajós, kalóz…; emberrel és állattal is), **Rajzfilmfigura**, **Karikatúra** (címzett és alkalom választható): feltöltött fotóból vagy a terven kijelölt képből.
- **Háttér törlése:** a vevő böngészőjében fut (`assets/js/ai-cutout.js`), nem kerül pénzbe, és a fotó nem hagyja el a gépét. A kijelölt képnél a Formázás panelen is ott a gomb.
- Ha a vevő világosról sötét színre vált (vagy fordítva), a tervező felajánlja a minta átszínezését.

**AI ajándéktervező** az `/ai-ajandektervezo/` oldalon (`[nb_ai_gift]`, magától létrejön; a webhely menüjébe a Megjelenés → Menük oldalon vehető fel):

- Három út: „Segítsetek kitalálni!” (kinek, hobbi, stílus, felirat), „Leírom az ötletem!” (a szövegmodell kitölti belőle az űrlapot), „Fényképből” (karikatúra, vicces szerepek, rajzfilmfigura, portré).
- A „Pólóra teszem” átviszi a mintát a tervezőbe, ott a „Mégis másik mintát kérek” gomb hoz vissza; a válaszok és a minták megmaradnak, az új minta a régi helyére kerül.
- Védett figurát, márkát, hírességet nem rajzol (tiltólista + az OpenAI szűrője).
- Amíg nem „Mindenki” látja, az oldal `noindex`.

**Kulcs, modell, költség:**

- A kulcs sorrendje: `NB_OPENAI_API_KEY` állandó a `wp-config.php`-ban → az AI képek oldalon megadott kulcs → a Forme mockup bővítményben mentett kulcs. A böngészőbe és a beállítások mentésébe (`nb_settings`) soha nem kerül.
- Keretek: napi kép vendégnek (4) és tagnak (10), IP-címenkénti plafon, havi összkeret dollárban (50), egyszerre készülő képek száma (3). Az elkészült kép számít, a sikertelen nem.
- A feliratot a szövegmodell visszaolvassa; ha hibás, a kép egyszer magától újrakészül, a vevő keretének terhelése nélkül.
- Az Áttekintés fülön látszik a havi költség, a kérések száma és a hibák oka.

**Tárolás:** a vevő fotója a kép elkészülte után azonnal törlődik. A minták az `uploads/nb-ai/` mappában vannak, közvetlenül nem érhetők el; amelyiket a vevő a tervre teszi, az a tervvel mentődik, a többi 24 óra után törlődik (állítható). A naplóból a szövegek ugyanekkor, a vevőre utaló azonosítók 2 nap után tűnnek el, utána csak a költség marad.

**Stílusok és figurák:** az AI képek → Stílusok fülön mindegyiknek átírható a neve, a képkészítőnek szóló leírása és a mintaképe, kikapcsolható vagy törölhető, és új is felvehető. Ha egy frissítés új gyári stílust hoz, az a saját lista végére kerül; amit az admin törölt, nem jön vissza. Létező játék, film vagy márka nevét ne használd stílusnévnek.

**Felirattár:** a Témák és feliratok fülön témánként „igazolt” és „ötlet” feliratok. Az előre felvettek mind saját ötletek, nincs mögöttük piackutatás; ami beválik, átteendő az igazoltak közé, és onnantól az kerül előre.

## Rendelés és ár a fő tervezőben (2.5)

- **Darabár:** a termék ára + az egyedi nyomat díja (cm² alapú, minimummal, típus|szín szerinti saját árral) + méretfelár + kétoldalas felár. A díj minden darabra jár, a kosárban a termék egységárának része, és a tételnél „Egyedi nyomat: … Ft / db, az ár része” sorként is látszik. Külön „Egyedi nyomat” kosárdíj nincs.
- **Áfa:** a nyomat a termékkel együtt adózik. Ha a bolt bruttó árakkal dolgozik, az adminban megadott díj is bruttó.
- A tervező ugyanazt a bontást mutatja (alapár, egyedi nyomat, méretfelár, kétoldalas felár, darabár), mint amit a kosár számol; mindkettő és az admin kalkulátor is az `nb_print_fee_parts()` függvényt használja.
- **Mennyiségi kedvezmény:** a kosárban lévő aktuális darabszám számít, utólagos módosításkor is. Az azonos terv különböző méretei összeadódnak.
- **Méret:** csak a terméknél beállított méret rendelhető, ezt a szerver is ellenőrzi.
- **Nyomdai fájl:** a mockupnál beállított felbontással készül (30 cm széles felületnél 300 dpi, kb. 3540 képpont). Ha a tárhely `post_max_size` vagy `memory_limit` értéke kevés, a fájl kisebb lesz, a képpontban mért mérete az adminban a rendelésnél, a letöltő hivatkozás mellett látszik. Ajánlott: legalább 64 MB és 256 MB.
- **Képek:** a 4 MB-nál nagyobb fotót a böngésző a nyomtatáshoz elegendő méretre kódolja. A tervbe tett képek külön fájlba kerülnek (`nb_image_…`), nem az adatbázisba.
- **Hozzáférés:** vásárlói tervet csak a bejelentkezett tulajdonosa és az admin nyithat meg; a vendég a mentéskor kapott kulccsal teheti kosárba. A fájlnevek véletlenszerűek.
- **Gyorsítótár:** a tervező oldala tárolható. Ha az oldalba írt biztonsági kód lejárt, a script frisset kér az `admin-ajax.php` címről, és megismétli a kérést. A beállítások vagy egy tervezhető termék árának módosítása üríti a gyorsító bővítmények oldal-gyorsítótárát.
- **Piszkozat:** a nagy képes terv a böngésző IndexedDB-tárába kerül; ha oda sem fér be, a vevő figyelmeztetést kap.
- A 2.5 előtt mentett tervek elveszett ékezeteit a bővítmény megnyitáskor és árazáskor helyreállítja; az akkor elveszett sortörések nem állíthatók vissza.

## Csapatruha tervező (2.3)

Külön modul a `/csapatruha-tervezo/` oldalon (`[nb_team_designer]` shortcode). Az oldal automatikusan létrejön; a webhely menüjébe a Megjelenés → Menük oldalon vehető fel. Az eredeti `/tervezd-meg/` tervezőt nem érinti, a beállításait csak olvassa (termékek, színek, méretek, mockupok, kedvezménysávok).

- **Típusválasztó:** munkaruha / céges ruha vagy csapatmez / sportpóló. A felső címke, a cím, a bevezető szöveg és a két kártya címe, leírása az adminból szerkeszthető, és a kártyák alá teljes szélességű nagy kép tehető (opcionális címmel és leírással). A `?mode=work` vagy `?mode=sport` paraméterrel közvetlenül indítható, a `nb_product` és `nb_type` paraméter előválasztja a terméket.
- **Termék és alapszín:** az előnézet a választott szín mockupján látszik, elöl és hátul. A színminták alatt a vevő azt is olvassa, hogy később további színeket adhat a rendeléshez.
- **Logó és saját kép:** a „Logó feltöltése” képet a logós segédsablonok teszik a helyére; a „Saját kép feltöltése” bármilyen képet vagy fotót az aktuális oldal közepére tesz, szabadon mozgatható, és a logót nem cseréli le.
- **Elhelyezési segédsablonok:** egy kattintással a jó helyre és mm-ben megadott méretre kerül a logó, felirat vagy szám (pl. bal mell logó 9×9 cm, hát szám 25 cm, csapatmezen hát csapatnév is). Ugyanarra a sablonra újra kattintva a már elhelyezett elem jelölődik ki. Utána minden elem szabadon mozgatható és méretezhető; a nyomtatási felületből nem lóghat ki. Munkaruhán a felirat legfeljebb 3 soros lehet (pl. cégnév), csapatmezen egysoros.
- **Több termék egy rendelésben:** a terv a fő terméken (1. csempe) készül; a „+ Másik szín vagy termék” lenyílóban előbb a termék választható (színpöttyökkel és a választható színek számával), arra kattintva a lista a termék színeire vált („‹ Vissza” a termékekhez); így másik termék (pl. gyerekpóló) színe is hozzáadható, saját méretekkel. Ha csak egy termék van, a színek rögtön látszanak. Egy sorra kattintva a vászon azt a terméket mutatja: a terv arányosan ugyanott van, ami elfér, eredeti méretben, ami nem, arányosan kisebben; ez csak előnézet, a szerkesztés a fő terméken történik. Névsornál soronként választható a termék. Minden termék a saját ársávjaival számol, de a sávot a termékek együttes darabszáma adja. A nyomdai fájl (és a névfájlok) termékenként, a termék nyomtatási felületén készülnek.
- **Színek × méretek:** színenként egy sor, méretenként darabszám. Újabb szín lenyíló listából adható hozzá, a név előtt színpöttyel (az adminban beállított korlátig); a darabszámok összeadódnak.
- **Névsor:** ha a tervben névsorból jövő felirat van (pl. „Hát név”), a 3. csempe a Névsor, a 4. a színek, méretek, darabszám; különben a 3. csempe a darabszám. A névsorban darabonként egy sor. Csapatmeznél név és szám párban (a névmezőbe egyben is beírható, pl. „Kaci 5”), munkaruhánál csak név. A darabszám a névsorból adódik (a 4. csempe színenként és méretenként összesíti); név nélküli darab is felvehető üres sorral. Ha előbb darabszámokat adott meg a vevő, a névsor megjelenésekor ennyi üres sor jön létre a méretekkel és színekkel; ha a névmezők kikerülnek a tervből, a névsor darabszámai visszakerülnek a darabszám-táblázatba. Egy sorra kattintva a ruhán az a név (és szám) látszik. Csapatmeznél figyelmeztet, ha egy színen belül egy szám többször szerepel.
- **Névsorból jövő feliratok:** a kijelölt feliratnál választható a tartalom: „Mindenkinél ugyanaz”, „Név a névsorból” vagy (csapatmeznél) „Szám a névsorból”. Ha a kiválasztott sorban még nincs adat, a mintaszöveg a valódi színével látszik (a vászon alján jelezve, hogy csak minta), de nyomdai fájlba és előnézetbe nem kerül. A csapatmez „Hát név”, „Hát szám” és „Jobb mell szám”, valamint a munkaruha „Jobb mell felirat” sablonja alapból a névsorból kap szöveget (az adminban sablononként állítható). A közös nyomdai fájl ezek nélkül készül, a nevek és számok darabonként külön, ugyanakkora átlátszó PNG-be kerülnek; ezek a rendelés tételénél tölthetők le.
- **Ársávok:** a darabárak táblázata (egy- és kétoldalas, méretfelár) a munkaterület jobb oldalán legfelül, az 1. csempe fölött látszik.
- **Ár:** termékenként és mennyiségi sávonként megadott darabár, a nyomtatással együtt (egyoldalas). Ha elöl és hátul is van minta, a sávhoz tartozó kétoldalas felár adódik hozzá. Méretenként felár adható (pl. 3XL, 4XL), és opcionálisan név/szám felár. A sávot a rendelés teljes darabszáma adja (minden szín és méret együtt); a vevő az ársávokat táblázatban látja, kiemelve a saját sávját, és azt, hány darabbal olcsóbb a következő. Külön nyomatár sehol nem jelenik meg. A kosárban a szerver ugyanígy, a beállításokból számol (darabszám-módosításkor is). A százalékos mennyiségi kedvezmény erre a modulra nem vonatkozik.
- **Figyelmeztetések:** ha egy felirat beleolvad valamelyik rendelt színbe, vagy a logó felbontása kevés a választott mérethez.
- **Kosárba:** egy kattintással; a nyomdai PNG oldalanként egyszer készül (300 dpi, legfeljebb 3600 px széles), az előnézet színenként. Minden szín–méret páros külön kosársor; a kosárban és a rendelésben a „Nyomtatás: egyoldalas / kétoldalas” látszik, a nyomatok mérete csak az adminban (gyártáshoz).
- **Piszkozat:** a böngésző megjegyzi a befejezetlen tervet, és visszatéréskor felajánlja a folytatást.

Beállítások: **Terméktervező → Csapatruha tervező** (típusválasztó szövegei és nagy képe, termékek, mennyiségi sávok, termékenként a sávok egyoldalas darabára és kétoldalas felára, méretfelár, minimum darabszám, színek és névsorsorok száma, név/szám felár, segédsablonok és hogy melyik a névsorból kap szöveget). Ha egy terméknek nincs ára megadva, átmenetileg a WooCommerce-ár és a tervező kétoldalas felára számol. A `/csapatpolo/` oldal gombjai erre a modulra mutatnak.

Az eredeti tervezőben a százalékos mennyiségi kedvezmény a termék és a hozzá tartozó egyedi nyomat együttes árára jár.

**Új tervezhető termék** (Terméktervező → Termékek, legfelül „＋ Új termék”, vagy az Áttekintés gyors műveleteiből): egy lépésben létrehoz egy egyszerű WooCommerce terméket (név, alapár, méretek; alapból rejtve a bolt listáiból), felveszi a tervező termékei közé, és a megadott tervezői típust hozzá köti (új típust is felvesz). Utána a megnyíló oldalon csak a mockupokat kell a színekhez rendelni. A termék színei a típus színei (Típusok és színek). Egy Csapatruha tervező termékhez a Csapatruha tervező oldalon is fel kell venni, és megadni a sávárait. A termék és típus hiányának okát a Csapatruha tervező oldal Termékek részének táblázata mutatja.

Árak röviden: a fő tervezőben darabonként a WooCommerce termék ára (alapár) + a nyomtatási díj (cm² alapú, minimum, kétoldalas felár) + a termékenkénti méretfelár, ebből jön le a mennyiségi kedvezmény. A csapattervezőben a Csapatruha tervező oldalon megadott sávár számít (nyomással együtt); a WooCommerce-ár csak akkor, ha ott nincs ár.

## Admin felület (2.4)

- Egységes kártyás megjelenés minden oldalon, a Csapatruha tervező oldalon is: szakasznavigáció (Típusválasztó, Termékek, Árak, Egyéb, Segédsablonok), termékenkénti árkártyák „Árazva / Nincs ár” jelzéssel, alul rögzített mentéssáv, mentetlen módosítás figyelmeztetéssel.
- Áttekintés: gyors műveletek (új termék, mockup, színek, csapattervező).
- Termékek: a kártyákon látszik a típus és hogy hány mockup hiányzik; üres mockup mátrixnál útmutató a színek beállításához.
- Menü: a Csapatruha tervező az Árazás után, a Sablon feltöltő a Sablonok után.
- Gyorsabb betöltés: a fabric.js és a médiatár csak a Mockup könyvtárban töltődik be; az admin CSS/JS verziója a fájl módosítási idejét is tartalmazza, így frissítés után nem marad régi a böngésző gyorsítótárában.
- Mockup szerkesztő: a mockup a dobozhoz méretezve, egyben látszik; a nyomtatási felület húzása után nem dob hibát.

## Tervező megjelenése

A Terméktervező → Megjelenés oldalon a teljes tervezői felület színvilága és lekerekítése állítható. A módosítások élő miniatűr előnézetben láthatók, az alapértékek visszaállítása pedig csak a mezőket és az előnézetet módosítja; a tartós alkalmazáshoz külön mentés szükséges. A beállítások a meglévő termék-, mockup- és árazási konfigurációtól függetlenül, az `appearance` kulcs alatt tárolódnak.

## Főoldali Gutenberg-blokk

A bővítmény az **„Egyedi terméktervező – főoldali blokk”** nevű dinamikus blokkot adja a Gutenberg szerkesztőhöz.

- A kártyák a Terméktervező beállításaiban saját kezűleg felvitt terméktípusokból épülnek fel.
- A blokk oldalsávjában minden terméktípus külön megjeleníthető vagy elrejthető.
- A sötét alapszín, a kártyák háttérszíne és a kiemelő szín a blokk oldalsávjában állítható.
- A csapatruházati részhez átlátszó hátterű kabala-PNG tölthető fel, bal vagy jobb oldali elhelyezéssel.
- A csapatruházati kabala mérete csúszkával állítható.
- Külön kabala-PNG helyezhető a termékválasztó címe mellé, saját pozíció- és méretbeállítással.
- Külön beállítható az összes megjelenő csempe száma, valamint az egy sorba kerülő csempék száma PC-n és mobilon.
- A terméktípusok kompakt mockupképpel jelennek meg.
- A termékválasztó címkéjének, főcímének, leírásának, a csempék címeinek és kisebb szövegeinek színe és betűmérete külön állítható.
- A csapatruházati címke, főcím és leírás színe és betűmérete szintén külön szerkeszthető.
- A csapatoknak, cégeknek és munkaruházathoz szóló ajánlati rész külön kapcsolható.
- A címsorok és marketingszövegek közvetlenül a blokkszerkesztőben módosíthatók.
- A kártyák a kiválasztott terméktípust és a hozzá rendelt WooCommerce-terméket előtöltve nyitják meg a `/tervezd-meg/` oldalt.

## Csapatpóló landing oldal

A bővítmény automatikusan létrehozza az **„Egyedi csapatpóló és logózott munkaruha”** oldalt a `/csapatpolo/` címen. Az oldal a `[nb_teamwear]` shortcode-dal működik, és dinamikusan megjeleníti:

- az adminban beállított mennyiségi kedvezményszinteket;
- a felvitt, tervezhető terméktípusokat;
- az egyes típusokhoz tartozó mockupokat és közvetlen tervezőlinkeket.

A főoldali Gutenberg-blokk csapatruházati gombja alapértelmezetten erre az oldalra mutat.

A csapatpóló oldal Gutenbergben **„Csapatpóló landing oldal”** blokként szerkeszthető. Az oldalsávban négy szín, valamint három külön kabala-PNG állítható be:

1. nyitó szekció;
2. kedvezmények melletti pozíció;
3. záró felhívás.
