<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Az AI-funkciók gyári tartalma: eszközök, stílusok, témák, feliratok és promptsablonok.
 * Az adminban (Nano Banana → AI képek) mind átírható; ez csak a kiindulópont.
 */

/** Az eszközök. A 'photo' eszközök fotóból dolgoznak, a háttértörlés a vevő böngészőjében fut. */
function nb_ai_tools(){
  return [
    'design'     => ['label'=>'Képtervezés',      'note'=>'A vevő leírja, mit szeretne, és abból készül a kép.', 'photo'=>false],
    'portrait'   => ['label'=>'Portré',           'note'=>'Portré fotóból, a „portré” stílusok valamelyikében.', 'photo'=>true],
    'role'       => ['label'=>'Vicces szerepek',  'note'=>'A fotón lévő ember vagy állat egy kész figura bőrébe bújik: király, űrhajós, kalóz…', 'photo'=>true],
    'cartoon'    => ['label'=>'Rajzfilmfigura',   'note'=>'Rajzfilmfigura a feltöltött fotó alapján.', 'photo'=>true],
    'caricature' => ['label'=>'Karikatúra',       'note'=>'Vicces karikatúra fotóból.', 'photo'=>true],
    'background' => ['label'=>'Háttér törlése',   'note'=>'A vevő böngészőjében fut, nem kerül pénzbe.', 'photo'=>true],
    'gift'       => ['label'=>'AI ajándéktervező','note'=>'A külön oldal. A fényképes részében a fenti fotós eszközök jelennek meg.', 'photo'=>false],
  ];
}

function nb_ai_access_levels(){
  return ['off'=>'Senki (kikapcsolva)', 'admin'=>'Csak én (admin)', 'members'=>'Bejelentkezett vásárlók', 'everyone'=>'Mindenki'];
}

function nb_ai_default_styles(){
  $gift = [
    ['sunset',   'Retro sunset', 'Retró naplemente stílusban: csíkos, sávozott napkorong a háttérben, meleg narancs, sárga és bordó színek, előtte a téma letisztult sziluettje, kissé koptatott, 80-as évekbeli hatás.', 0],
    ['retro',    'Retró',        'Régi reklámplakát stílusban, 60–70-es évekbeli hangulattal, kevés, kissé fakó színnel, lendületes kézzel rajzolt betűkkel és enyhén kopott nyomat hatással.', 0],
    ['szoveg',   'Szöveges',     'Szöveges póló: a felirat a főszereplő, vastag, jól olvasható, nagy betűkkel, mellette legfeljebb egy apró, a témához illő rajz.', 1],
    ['typo',     'Tipográfia',   'Tipográfiai kompozíció: a felirat szavai különböző méretű és stílusú betűkkel, díszítő vonalakkal egyetlen zárt, kiegyensúlyozott formává rendezve.', 1],
    ['karakter', 'Karakteres',   'Vidám, saját kitalálású rajzolt figura a témához illő kellékekkel és mozdulattal, vastag kontúrral, élénk, tiszta színekkel, matrica jelleggel.', 0],
    ['kepreg',   'Képregény',    'Képregény stílusban: erős fekete kontúrok, pontraszteres árnyékolás, élénk alapszínek, lendületes, robbanó hatású háttérforma.', 0],
    ['cimer',    'Embléma',      'Kerek vagy pajzs alakú embléma, mint egy régi klubjelvény: középen a téma jelképe, körülötte a felirat, két-három színnel.', 0],
    ['vonal',    'Vonalrajz',    'Finom, kézzel rajzolt vonalrajz egyetlen színnel, kitöltés nélkül, egyszerű és elegáns.', 0],
  ];
  $portrait = [
    ['akvarell',   'Akvarell',        'Lágy akvarell portré: egymásba folyó festékfoltok, látható ecsetnyomok, a szélén finom festékfröccsenések.'],
    ['olajkep',    'Olajfestmény',    'Klasszikus olajfestmény: gazdag, meleg színek, látható, vastag ecsetvonások, drámai fény.'],
    ['popart',     'Pop art',         'Pop art portré: kevés, erős, telített szín, nagy egyszínű foltok, pontraszter, vastag kontúr.'],
    ['kepreghos',  'Képregény',       'Képregényhős portré: erős fekete tus, árnyékoló vonalak, élénk színek. Saját kitalálású öltözet, létező hős jelmeze nélkül.'],
    ['ceruza',     'Ceruzarajz',      'Részletes ceruzarajz: finom árnyékolás, látható grafitvonalak, szürke árnyalatok.'],
    ['egyvonal',   'Egyvonalas rajz', 'Minimalista, egyetlen összefüggő vonallal megrajzolt portré, kitöltés nélkül.'],
    ['metszet',    'Régi metszet',    'Régi bankjegyekre emlékeztető rézmetszet: az árnyékokat csak párhuzamos és egymást keresztező finom vonalak adják.'],
    ['plakat',     'Retró plakát',    'Retró plakát: néhány egymásra nyomott, fakó színfolt, leegyszerűsített árnyékok, kopott nyomat hatás.'],
    ['stencil',    'Stencil',         'Utcai stencil: két-három egyszínű réteg, erős fény és árnyék, szórt festék és megfolyó csíkok.'],
    ['graffiti',   'Graffiti',        'Graffiti portré: élénk festékszóró színek, vastag kontúr, csillanások, festékcsíkok.'],
    ['neon',       'Neon',            'Neonfényű portré: izzó, színes fénycsövekből álló vonalak, rózsaszín, kék és lila ragyogás.'],
    ['pixel',      'Pixel art',       'Régi videójátékos pixel art: nagy, jól látható képpontok, kevés szín.'],
    ['lowpoly',    'Low poly',        'Low poly portré: az arc éles, egyszínű háromszögekből épül fel.'],
    ['papir',      'Papírkivágás',    'Rétegzett színes papírkivágás: tiszta formák, a rétegek között finom árnyék.'],
    ['reneszansz', 'Királyi portré',  'Humoros királyi portré: a főszereplő díszes, régi uralkodói öltözetben, koronával, festményszerű kidolgozással, komoly arckifejezéssel.'],
    ['figura3d',   '3D figura',       'Aranyos 3D gyurmafigura: kissé nagyobb fej, puha fények, matt gyurmaszerű felület, saját kitalálású világ.'],
    ['gengszter',  'Gengszter plakát', 'Nagyvárosi bűnügyi akciójátékok borítójára emlékeztető, saját kitalálású plakát: vastag, sötét kontúr, kemény, lépcsőzetes árnyékok, festett felületek, naplementés narancs, rózsaszín és lila színek, laza, magabiztos testtartás, mögötte egyszerű városi sziluett pálmákkal. Fegyver, valamint létező játék neve, logója, betűtípusa és szereplője nélkül.'],
  ];
  // Itt a „stílus” maga a figura, akinek a bőrébe a fotón látható ember vagy állat bújik.
  $role = [
    ['szerep-kiraly',     'Király, királynő', 'Uralkodó: nagy aranykorona, hermelingalléros piros palást, méltóságteljes, kissé nagyképű tekintet.'],
    ['szerep-urhajos',    'Űrhajós',          'Űrhajós: fehér szkafander színes gombokkal, átlátszó sisakkal, hogy az arc jól látszódjon, körülötte néhány csillag.'],
    ['szerep-kaloz',      'Kalóz',            'Kalózkapitány: nagy háromszögletű kalap, díszes kabát, arany fülbevaló, kalandvágyó tekintet.'],
    ['szerep-maffia',     'Maffiafőnök',      'Régi filmek maffiafőnöke: csíkos öltöny, puhakalap, piros virág a gomblyukban, félig lehunyt szem, mindent tudó tekintet. Fegyver és cigaretta nélkül.'],
    ['szerep-szuperhos',  'Szuperhős',        'Saját kitalálású szuperhős: színes jelmez, lobogó köpeny, egyszerű, kitalált jel a mellkason, hősies testtartás. Létező hős jelmeze, színei és jele nélkül, az arc maradjon szabadon.'],
    ['szerep-bajnok',     'Bajnok',           'Bajnok: nagy aranyérem a nyakában, babérkoszorú a fején, kupa a kezében, győztes mosoly, néhány konfetti.'],
    ['szerep-sef',        'Séf',              'Séf: magas fehér szakácssapka, fehér kabát, piros kendő, fakanál a kezében, büszke mosoly.'],
    ['szerep-rocksztar',  'Rocksztár',        'Rocksztár: bőrkabát, fejpánt, elektromos gitár, laza, színpadi testtartás, egy-két villám.'],
  ];
  $out = [];
  foreach ($gift as $row) $out[] = ['id'=>$row[0], 'name'=>$row[1], 'kind'=>'gift', 'prompt'=>$row[2], 'caption'=>$row[3], 'image'=>'', 'active'=>1];
  foreach ($portrait as $row) $out[] = ['id'=>$row[0], 'name'=>$row[1], 'kind'=>'portrait', 'prompt'=>$row[2], 'caption'=>0, 'image'=>'', 'active'=>1];
  foreach ($role as $row) $out[] = ['id'=>$row[0], 'name'=>$row[1], 'kind'=>'role', 'prompt'=>$row[2], 'caption'=>0, 'image'=>'', 'active'=>1];
  return $out;
}

/** A stílusok fajtái: melyik eszköz melyikből választ. */
function nb_ai_style_kinds(){
  return ['gift'=>'gift', 'portrait'=>'portrait', 'role'=>'role'];
}

/** Változatonként a később hozzáadott gyári stílusok: a már elmentett listához is odakerülnek, egyszer. */
const NB_AI_STYLES_REV = 2;
function nb_ai_styles_added_since($rev){
  $added = [2=>['gengszter','szerep-kiraly','szerep-urhajos','szerep-kaloz','szerep-maffia','szerep-szuperhos','szerep-bajnok','szerep-sef','szerep-rocksztar']];
  $ids = [];
  foreach ($added as $version => $list) if ($version > $rev) $ids = array_merge($ids, $list);
  return $ids;
}

/** Kinek készül | hogyan szólítjuk a feliratban ({ki}); ha a második üres, a {ki}-t tartalmazó feliratokat nem ajánljuk. */
function nb_ai_default_recipients(){
  return "Anyának | Anya\nApának | Apa\nMamának | Mama\nPapának | Papa\nDédinek | Dédi\nFeleségnek |\nFérjnek |\nA szerelmemnek |\nTesónak |\nGyereknek |\nKeresztanyának | Keresztanya\nKeresztapának | Keresztapa\nPárnak, házasoknak |\nBarátnak, barátnőnek |\nKollégának |\nFőnöknek | A főnök\nMagamnak |";
}

function nb_ai_default_occasions(){
  return "Születésnapra\nNévnapra\nKarácsonyra\nHúsvétra\nBallagásra\nValentin-napra\nAnyák napjára\nApák napjára\nEsküvőre, évfordulóra\nLegény- vagy lánybúcsúra\nNyugdíjazásra\nHalloweenre";
}

/**
 * Témák: név, csoport, feliratok. Az „ideas” feliratok mögött nincs piackutatás; az igazoltakat
 * az admin írja át a „verified” listába. A {ki} helyére a megajándékozott megszólítása kerül.
 */
function nb_ai_default_topics(){
  $hobby = [
    'Horgászat'      => ['{ki} horgászni ment', 'Kapásra várok', 'Ma is harapnak', 'A tóparton vagyok elérhető'],
    'Grillezés'      => ['{ki} ma grillez', 'Grillmester szolgálatban', 'Nyugi, ez csak füst', 'A parázs az én terepem'],
    'Kertészkedés'   => ['{ki} a kertben van', 'Kapálok, tehát vagyok', 'Nálam minden megterem', 'Kertben a helyem'],
    'Túrázás'        => ['{ki} túrázni ment', 'Hív a hegy', 'Még egy csúcs belefér', 'Hétvégén a hegyen'],
    'Videójáték'     => ['{ki} éppen játszik', 'Még egy kör, és megyek', 'Ezt nem lehet szüneteltetni', 'Újraéledés folyamatban'],
    'Zene, gitár'    => ['{ki} ma is zenél', 'Hangosabban szeretem', 'Zene nélkül nem megy', 'Hat húr, egy szív'],
    'Kutyák'         => ['{ki} kutyát sétáltat', 'A kutyám a főnök', 'Kutyával kerek a világ', 'Gazdi főállásban'],
    'Macskák'        => ['A macska engedélyével', 'Nálunk a macska dönt', 'Dorombolásra kapható', 'Macskával kerek a világ'],
    'Motorozás'      => ['{ki} motorozni ment', 'Két kerék, egy szív', 'Csak még egy kört', 'Benzin helyett szabadság'],
    'Autók, szerelés'=> ['{ki} a garázsban van', 'Garázsban a helyem', 'Megszerelem, csak idő kell', 'Olajos kéz, boldog szív'],
    'Foci'           => ['{ki} meccsen van', 'Ma is gólra játszom', 'Harmadik félidőre termett', 'Kilencven perc szabadság'],
    'Kerékpározás'   => ['{ki} tekerni ment', 'Még húsz kilométer', 'Lánccal a világ körül', 'Tekerek, tehát vagyok'],
    'Futás'          => ['{ki} futni ment', 'Lassan, de futok', 'Még egy kör belefér', 'Futok a gondjaim elől'],
    'Edzés'          => ['{ki} edzeni ment', 'Még egy ismétlés', 'Holnap izomláz', 'Vas és akarat'],
    'Főzés, sütés'   => ['{ki} konyhája', 'Szeretettel főzve', 'Kóstolni szigorúan kötelező', 'Itt én keverem'],
    'Kávé'           => ['Előbb kávé, aztán világ', 'Kávéval működöm', 'Még egy csésze, és ember vagyok', 'Ne szólj hozzám kávé előtt'],
    'Sör, borozás'   => ['Egészségünkre', 'Kóstolómester', 'Csak egyet, mondta tegnap is', 'Jó társaság, jó korty'],
    'Olvasás'        => ['Még egy fejezet', 'Könyvmoly szolgálatban', 'Olvasok, kérlek várj', 'Ezer könyv, egy élet'],
    'Kézimunka'      => ['{ki} műhelye', 'Még egy sor, és kész', 'Kézzel, szívvel', 'Fonal mindig kell'],
    'Barkácsolás'    => ['{ki} megoldja', 'Kétszer mérek, egyszer vágok', 'Van hozzá szerszámom', 'Majd én megcsinálom'],
    'Vadászat'       => ['{ki} a lesen van', 'Hajnalban a lesen', 'Az erdő hív', 'Csendben, türelemmel'],
    'Utazás'         => ['{ki} úton van', 'Bepakoltam, mehetünk', 'Következő megálló: bárhol', 'Útlevél a zsebben'],
    'Balaton, nyár'  => ['{ki} a Balatonon van', 'Lángos, napfény, Balaton', 'Nyáron a parton', 'Partközelben a legjobb'],
  ];
  $job = [
    'Buszsofőr'      => ['{ki} buszt vezet', 'Nyugi, buszsofőr vagyok', 'A világ legjobb buszsofőrje', 'Végállomásig együtt'],
    'Kamionsofőr'    => ['{ki} úton van', 'Nyugi, kamionos vagyok', 'Az út az otthonom', 'Kilométerekben mérem'],
    'Tűzoltó'        => ['{ki} tüzet olt', 'Nyugi, tűzoltó vagyok', 'A világ legjobb tűzoltója', 'Ha baj van, jövök'],
    'Tanár'          => ['{ki} ma is tanít', 'Nyugi, tanár vagyok', 'Nagyszünetre várok', 'Piros tollal, szeretettel'],
    'Óvónő, dajka'   => ['Nyugi, óvónő vagyok', 'Huszonöt gyerekem van', 'Homokozóból jelentem', 'A világ legjobb óvónője'],
    'Ápoló'          => ['Nyugi, ápoló vagyok', 'A világ legjobb ápolója', 'Éjszakás és mosolyog', 'Szívvel ápolok'],
    'Orvos'          => ['Nyugi, orvos vagyok', 'A világ legjobb doktora', 'Mosolyt írok fel', 'Rendelési időn kívül'],
    'Mentős'         => ['Nyugi, mentős vagyok', 'Szirénával érkezem', 'A világ legjobb mentőse', 'Percek alatt ott vagyok'],
    'Rendőr'         => ['Nyugi, rendőr vagyok', 'Szolgálatban a család', 'A világ legjobb rendőre', 'Ma pihenőnapos vagyok'],
    'Szakács, séf'   => ['Nyugi, szakács vagyok', 'Itt én keverem', 'A világ legjobb szakácsa', 'Megkóstoltam, jó lett'],
    'Fodrász'        => ['Nyugi, fodrász vagyok', 'Csak a végéből vágok', 'A világ legjobb fodrásza', 'Ollóval alkotok'],
    'Villanyszerelő' => ['Nyugi, villanyszerelő vagyok', 'Nálam megvan a szikra', 'A világ legjobb villanyszerelője', 'Feszültség alatt is nyugodt'],
    'Autószerelő'    => ['Nyugi, autószerelő vagyok', 'Hallom, mi a baja', 'A világ legjobb autószerelője', 'Motorháztető alatt otthon'],
    'Asztalos'       => ['Nyugi, asztalos vagyok', 'Kétszer mérek, egyszer vágok', 'A világ legjobb asztalosa', 'Fából vaskarikát is'],
    'Kőműves'        => ['Nyugi, kőműves vagyok', 'Téglánként építem', 'A világ legjobb kőművese', 'Függőben a dolog'],
    'Programozó'     => ['Nyugi, programozó vagyok', 'Nálam működik', 'Kávéból kódot', 'Ez nem hiba, ez funkció'],
    'Könyvelő'       => ['Nyugi, könyvelő vagyok', 'Nálam stimmel', 'A világ legjobb könyvelője', 'Tizedesre pontosan'],
    'Eladó'          => ['Nyugi, eladó vagyok', 'Miben segíthetek?', 'A világ legjobb eladója', 'Mosoly minden vásárláshoz'],
    'Gazda, traktoros'=> ['{ki} traktorral van', 'Nyugi, gazda vagyok', 'Föld, eső, traktor', 'Aratás után pihenek'],
    'Nyugdíjas'      => ['Nyugi, nyugdíjas vagyok', 'Nekem minden nap szombat', 'Hivatalosan is ráérek', 'Nem érek rá, nyugdíjas vagyok'],
  ];
  $out = [];
  foreach (['Hobbi'=>$hobby, 'Munka'=>$job] as $group => $list) {
    foreach ($list as $name => $ideas) $out[] = ['name'=>$name, 'group'=>$group, 'verified'=>'', 'ideas'=>implode("\n", $ideas), 'active'=>1];
  }
  return $out;
}

/**
 * Promptsablonok. A {…} jelek helyére a vevő válaszai kerülnek; az a sor, amelyikben minden jel
 * üres maradt, kimarad. A „kozos” minden kép végére odakerül.
 */
function nb_ai_default_prompts(){
  return [
    'gift' => "Készíts egyedi, pólóra nyomtatható ajándékgrafikát.\nStílus: {stilus}\nTéma: {tema}.\nAkinek készül: {kinek}.\nAlkalom: {alkalom}.\nA vásárló külön kérése: {keres}.\n{felirat}",
    'design' => "Készíts egyedi, pólóra nyomtatható grafikát a vásárló leírása alapján.\nA vásárló leírása: {leiras}\n{felirat}",
    'portrait' => "Rajzold át a feltöltött fotón látható főszereplőt (embert, embereket vagy állatot) pólóra nyomtatható portrévá.\nStílus: {stilus}\nAz arc maradjon felismerhető: őrizd meg az arcvonásokat, a hajat, a szakállt, a szemüveget és a jellegzetes részleteket. A fotó hátterét hagyd el.\nA vásárló külön kérése: {keres}.\n{felirat}",
    'cartoon' => "Rajzold át a feltöltött fotón látható főszereplőt (embert, embereket vagy állatot) vidám, saját kitalálású rajzfilmfigurává, pólóra nyomtatható grafikának.\nTiszta kontúr, élénk színek, barátságos arckifejezés, teljes alak vagy mellkép, ahogy a fotóhoz illik.\nMaradjon felismerhető: őrizd meg az arcvonásokat, a hajat, a szemüveget, a ruha jellegét. A fotó hátterét hagyd el.\nTéma: {tema}.\nA vásárló külön kérése: {keres}.\n{felirat}",
    'role' => "Rajzold át a feltöltött fotón látható főszereplőt (embert, embereket vagy állatot) vicces, pólóra nyomtatható figurává, aki ebbe a szerepbe bújt.\nSzerep: {stilus}\nAz arc maradjon felismerhető: őrizd meg az arcvonásokat, a hajat, a szakállt, a szemüveget, állatnál a fajtát, a szőr színét és mintáját. Ha állat van a fotón, állat maradjon, csak a szerep ruháját viselje. A saját ruha helyére a szerep ruhája kerüljön.\nRajzolt stílus: vastag, tiszta kontúr, élénk színek, mellkép vagy félalak. Legyen humoros, de soha ne sértő vagy gúnyos. A fotó hátterét hagyd el.\nA vásárló külön kérése: {keres}.\n{felirat}",
    'caricature' => "Készíts a feltöltött fotón látható főszereplőről vicces, szerethető karikatúrát, pólóra nyomtatható grafikának.\nNagy fej, kisebb test, kedvesen eltúlzott jellegzetes vonások, élénk színek. Legyen humoros, de soha ne sértő vagy gúnyos.\nMaradjon felismerhető. A fotó hátterét hagyd el.\nA jelenet témája: {tema}.\nAkinek készül: {kinek}.\nAlkalom: {alkalom}.\nA vásárló külön kérése: {keres}.\n{felirat}",
    'recolor' => "Ez egy kész pólógrafika. Készítsd el ugyanezt {polo_rovid} pólóra: a rajz, az elrendezés, az arányok és a felirat betűről betűre maradjon ugyanaz, csak azoknak a betűknek, vonalaknak és felületeknek a színét igazítsd, amelyek azon a pólón nem látszanának jól.",
    'kozos' => "{polo}\nEgyetlen, középre rendezett, önálló grafika legyen, teljesen átlátszó háttérrel, a széleken üres margóval. Ne rajzolj pólót, embert pólóban, keretet, alátétlapot, árnyékot a kép alá vagy vízjelet. A formák legyenek tiszták és jól nyomtathatók.\nNe használj létező rajzfilm-, film- vagy játékfigurát, márkát, logót, klubcímert vagy híres embert.",
  ];
}

function nb_ai_default_blocked_words(){
  return "disney\nmickey\npixar\nmarvel\nbatman\nsuperman\npókember\nspider-man\nhulk\nstar wars\nharry potter\npokemon\npokémon\npikachu\nminecraft\nfortnite\nroblox\ngta\ngrand theft auto\nhello kitty\nlabubu\nspongebob\nspongyabob\nadidas\nnike\npuma\ngucci\nfradi\nferencváros\nújpest fc\nreal madrid\nbarcelona fc\nbmw\nmercedes\naudi\nferrari\nharley\ncoca-cola\nred bull";
}
