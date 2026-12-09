<?php
/*
 * Výuka v učebně (kopeckykamil.cz/vyuka) – samostatná vstupní složka.
 * Celá aplikace (databáze, administrace, prezentace) je ve složce „studenti“; tady se jen spouští
 * v režimu výuky. Když složka „studenti“ neleží hned vedle této složky, zapište cestu k ní
 * do souboru cesta.txt (např. /data/web/virtuals/12345/virtual/www/new/studenti).
 */
declare(strict_types=1);
define('VYUKA', true);
$app = is_file(__DIR__ . '/cesta.txt') ? trim((string) file_get_contents(__DIR__ . '/cesta.txt')) : dirname(__DIR__) . '/studenti';
if (!is_file($app . '/index.php')) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    exit('<h1>Nenalezena aplikace „studenti“</h1><p>Složka <code>' . htmlspecialchars($app) . '</code> neexistuje. Zapište správnou cestu do souboru <code>vyuka/cesta.txt</code>.</p>');
}
chdir($app);
require $app . '/index.php';
