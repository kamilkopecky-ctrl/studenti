<?php
/** Výchozí předměty prof. Kamila Kopeckého (spouští instalátor). Proměnné: $pdo, $root */
$seedDir = __DIR__ . '/seed';
@mkdir($root . '/storage/site', 0775, true);
@mkdir($root . '/storage/subjects', 0775, true);
foreach (['hero.webp', 'kamil-kopecky.webp'] as $f) @copy("$seedDir/$f", "$root/storage/site/$f");

$subjects = [
    ['Mediální výchova', 'medialni-vychova', 'Jak fungují média, dezinformace a manipulace – a jak to všechno učit ve škole.', 'blue', 'medialni-vychova.webp',
        ['Mediální gramotnost', 'Výchova k médiím'], ['KČJ/MK1@', 'KČJ/KMK1@', 'KČJ/WZMVY']],
    ['Rizika internetové komunikace pro učitele', 'rizika-internetove-komunikace', 'Kyberšikana, kybergrooming, sexting, sextortion a prevence rizikového chování ve třídě.', 'coral', 'rizika-internetove-komunikace.webp',
        ['Rizika online komunikace', 'E-Bezpečí'], ['KČJ/ROKU@', 'KČJ/KEBB@', 'KČJ/KOKU@', 'KČJ/KEBE@', 'KČJ/RKO@', 'KČJ/RIK@', 'KČJ/EBB@', 'KČJ/RKU@']],
    ['Moderní výukové prostředky', 'moderni-vyukove-prostredky', 'Digitální technologie, interaktivní tabule, robotika a 3D tisk ve výuce.', 'mint', 'moderni-vyukove-prostredky.webp',
        ['Moderní technologie pro učitele', 'Digitální technologie ve výuce'], []],
    ['Umělá inteligence v práci učitele', 'umela-inteligence-v-praci-ucitele', 'Jak AI využít při přípravě i výuce – a kde jsou její limity a rizika.', 'sun', 'umela-inteligence.webp',
        ['AI ve vzdělávání', 'AI pro učitele'], []],
    ['Specifika moderní komunikace pro učitele', 'specifika-moderni-komunikace', 'Komunikace se žáky, rodiči a kolegy v digitálním prostředí.', 'blue', null,
        ['Moderní komunikace'], ['KČJ/KSMK@']],
    ['Fonetika a fonologie', 'fonetika-a-fonologie', 'Zvuková stránka češtiny: hlásky, fonémy, výslovnost a prozodie.', 'mint', null,
        ['Fonetika'], ['KČJ/WFOFY']],
];
$si = $pdo->prepare('INSERT INTO subjects (slug, name, description, image, color, access, status, sort) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
$sa = $pdo->prepare('INSERT INTO subject_aliases (subject_id, name, sort) VALUES (?, ?, ?)');
$sc = $pdo->prepare('INSERT INTO subject_codes (subject_id, code, sort) VALUES (?, ?, ?)');
foreach ($subjects as $i => [$name, $slug, $desc, $color, $img, $aliases, $codes]) {
    $imgPath = null;
    if ($img && is_file("$seedDir/$img")) { copy("$seedDir/$img", "$root/storage/subjects/$img"); $imgPath = "subjects/$img"; }
    $si->execute([$slug, $name, $desc, $imgPath, $color, 'global', 'published', $i]);
    $id = (int) $pdo->lastInsertId();
    foreach ($aliases as $k => $a) $sa->execute([$id, $a, $k]);
    foreach ($codes as $k => $c) $sc->execute([$id, $c, $k]);
}
