<?php
declare(strict_types=1);

if (PHP_VERSION_ID < 80000) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    exit('<h1>Je potřeba PHP 8.0 nebo novější</h1><p>Na serveru běží PHP ' . PHP_VERSION . '. V administraci webhostingu přepněte verzi PHP na 8.2 nebo 8.3.</p>');
}

require __DIR__ . '/app/bootstrap.php';
require APP . '/controllers/front.php';
require APP . '/controllers/api.php';
require APP . '/controllers/admin.php';
require APP . '/controllers/admin_api.php';
require APP . '/controllers/vyuka.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_path();
if ($base !== '' && str_starts_with($uri, $base)) $uri = substr($uri, strlen($base));
$uri = '/' . trim(rawurldecode($uri), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Kdo smí web zobrazit v rámečku: studentské stránky i Microsoft Teams (záložka „Web“), administrace jen sama sebe.
// CSP frame-ancestors má v prohlížečích přednost před případným X-Frame-Options od hostingu.
header_remove('X-Frame-Options');
header('Content-Security-Policy: frame-ancestors ' . (str_starts_with($uri, '/admin')
    ? "'self'"
    : "'self' https://teams.microsoft.com https://*.teams.microsoft.com https://teams.cloud.microsoft https://*.cloud.microsoft https://teams.live.com https://*.office.com https://*.office365.com https://*.microsoft365.com https://*.sharepoint.com https://*.skype.com"));

$routes = [
    // student
    ['GET', '#^/$#', 'page_home'],
    ['GET', '#^/hledat$#', 'page_search'],
    ['GET', '#^/p/([a-z0-9-]+)$#', 'page_subject'],
    ['POST', '#^/p/([a-z0-9-]+)/vstup$#', 'page_unlock'],
    ['GET', '#^/p/([a-z0-9-]+)/prezentace/(\d+)$#', 'page_viewer'],
    ['GET', '#^/p/([a-z0-9-]+)/mapa/(\d+)$#', 'page_map'],
    ['GET', '#^/p/([a-z0-9-]+)/test/(\d+)$#', 'page_test'],
    ['GET', '#^/p/([a-z0-9-]+)/lekce/(\d+)$#', 'page_lesson'],
    ['GET', '#^/p/([a-z0-9-]+)/chat$#', 'page_chat'],
    ['GET', '#^/s/([A-Za-z0-9_-]{22})$#', 'page_share'],
    ['GET', '#^/embed/([A-Za-z0-9_-]{22})$#', 'page_embed'],
    ['GET', '#^/media/(.+)$#', 'serve_media'],
    // API pro studenty
    ['GET', '#^/api/me$#', 'api_me'],
    ['POST', '#^/api/me/prezdivka$#', 'api_nick'],
    ['POST', '#^/api/presence$#', 'api_presence'],
    ['POST', '#^/api/event$#', 'api_event'],
    ['GET', '#^/api/chat/(\d+)$#', 'api_chat_list'],
    ['POST', '#^/api/chat/(\d+)$#', 'api_chat_send'],
    ['POST', '#^/api/chat/zprava/(\d+)/(reakce|nahlasit|smazat|upravit)$#', 'api_chat_action'],
    ['POST', '#^/api/test/(\d+)$#', 'api_test_submit'],
    ['GET', '#^/api/otazky/(\d+)$#', 'api_qa_list'],
    ['GET', '#^/api/hodnoceni/(\d+)$#', 'api_rating_get'],
    ['POST', '#^/api/hodnoceni/(\d+)$#', 'api_rating_save'],
    ['POST', '#^/api/otazky/(\d+)$#', 'api_qa_ask'],
    ['POST', '#^/api/otazky/(\d+)/(\d+)/hlas$#', 'api_qa_vote'],
    // admin
    ['GET', '#^/admin/login$#', 'admin_login_form'],
    ['POST', '#^/admin/login$#', 'admin_login'],
    ['POST', '#^/admin/logout$#', 'admin_logout'],
    ['GET', '#^/admin$#', 'admin_dashboard'],
    ['GET', '#^/admin/predmety$#', 'admin_subjects'],
    ['GET', '#^/admin/predmet/(new|\d+)$#', 'admin_subject_edit'],
    ['POST', '#^/admin/predmet/(new|\d+)$#', 'admin_subject_save'],
    ['POST', '#^/admin/predmet/(\d+)/smazat$#', 'admin_subject_delete'],
    ['GET', '#^/admin/predmet/(\d+)/obsah$#', 'admin_subject_content'],
    ['GET', '#^/admin/prezentace/(\d+)$#', 'admin_pres_editor'],
    ['GET', '#^/admin/mapa/(\d+)$#', 'admin_map_editor'],
    ['GET', '#^/admin/mapa/(\d+)/nahled$#', 'admin_map_preview'],
    ['GET', '#^/admin/mapy$#', 'admin_maps'],
    ['GET', '#^/admin/test/(\d+)$#', 'admin_test_editor'],
    ['GET', '#^/admin/lekce/(\d+)$#', 'admin_lesson_editor'],
    ['GET', '#^/admin/chat$#', 'admin_chat'],
    ['GET', '#^/admin/statistiky$#', 'admin_stats'],
    ['GET', '#^/admin/nastaveni$#', 'admin_settings'],
    ['POST', '#^/admin/nastaveni$#', 'admin_settings_save'],
    ['GET', '#^/admin/kos$#', 'admin_trash'],
    ['GET', '#^/admin/zaloha$#', 'admin_backup'],
    ['POST', '#^/admin/zaloha/export$#', 'admin_backup_export'],
    ['POST', '#^/admin/zaloha/import$#', 'admin_backup_import'],
    ['GET', '#^/admin/vyuka$#', 'admin_vyuka'],
    ['GET', '#^/admin/vyuka/(\d+)$#', 'admin_vyuka_edit'],
    ['GET', '#^/admin/vyuka/(\d+)/promitat$#', 'admin_vyuka_present'],
    ['GET', '#^/admin/prezentace/(\d+)/zive$#', 'admin_pres_live'],
    ['GET', '#^/admin/vyuka/(\d+)/vysledky$#', 'admin_vyuka_results'],
    ['GET', '#^/admin/vyuka/(\d+)/ovladac$#', 'admin_vyuka_remote'],
    ['GET', '#^/admin/vyuka/(\d+)/otazky$#', 'admin_vyuka_qa'],
    ['POST', '#^/admin/api/(.+)$#', 'admin_api'],
    ['GET', '#^/admin/api/(.+)$#', 'admin_api'],
    // prezenční výuka – připojení studentů (QR kód)
    ['GET', '#^/vyuka$#', 'vyuka_home'],
    ['GET', '#^/v$#', 'vyuka_home'],
    ['GET', '#^/v/(\d{6})$#', 'vyuka_join'],
    ['GET', '#^/l/([a-z0-9]{6,12})$#', 'vyuka_lesson_link'],
    ['GET', '#^/api/l/([a-z0-9]{6,12})$#', 'api_vy_lesson_link'],
    ['GET', '#^/api/v/(\d{6})$#', 'api_vy_state'],
    ['POST', '#^/api/v/(\d{6})$#', 'api_vy_answer'],
    ['GET', '#^/api/v/(\d{6})/otazky$#', 'api_vy_questions'],
    ['GET', '#^/api/v/(\d{6})/slajdy$#', 'api_vy_part_slides'],
    ['GET', '#^/api/v/(\d{6})/prezentace/(\d+)$#', 'api_vy_lesson_pres'],
    ['POST', '#^/api/v/(\d{6})/otazky$#', 'api_vy_ask'],
    ['POST', '#^/api/v/(\d{6})/otazky/(\d+)/hlas$#', 'api_vy_qvote'],
    ['GET', '#^/api/collab/(\d+)$#', 'api_collab_state'],
    ['POST', '#^/api/collab/(\d+)/(add|del|like|lock|clear|move)$#', 'api_collab_act'],
    ['GET', '#^/api/collab/v/(\d{6})/(\d+)$#', 'api_collab_vy'],
];

// Samostatná vstupní složka /vyuka (viz složka vyuka/ v balíčku): jen výuka, administrace a soubory –
// studentské stránky předmětů tu nejsou. Styly a skripty posíláme z aplikace.
if (defined('VYUKA')) {
    // přišlo to přes vnitřní cestu hostingu (např. /kopeckykamil/vyuka/…)? → přesměrovat na veřejnou adresu /vyuka/…
    $rawPath = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
    if ($method === 'GET' && $base !== '' && !str_starts_with($rawPath . '/', $base . '/') && preg_match('~^/.+?' . preg_quote($base, '~') . '(/.*)?$~', $rawPath, $vm)) {
        $qs = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
        header('Location: ' . $base . ($vm[1] ?? '/') . ($qs !== '' ? '?' . $qs : ''), true, 301);
        exit;
    }
    if (preg_match('~^/.+?' . preg_quote($base, '~') . '(/.*)?$~', $rawPath, $vm2) && !str_starts_with($rawPath . '/', $base . '/')) $uri = '/' . trim($vm2[1] ?? '', '/');
    $routes = array_values(array_filter($routes, fn($r) => preg_match('~^\#\^/(admin/(login|logout|vyuka|prezentace|api)|media|v\b|l/|api/v/|api/l/|api/collab/|vyuka)~', $r[1])));
    array_unshift($routes, ['GET', '#^/$#', 'vyuka_home'], ['GET', '#^/assets/(.+)$#', 'serve_asset'], ['GET', '#^/admin$#', 'admin_vyuka']);
}

try {
    // po nahrání nové verze upravíme databázi hned při první návštěvě (i studenta), ne až v administraci
    // selhání úpravy databáze nesmí shodit celý web – zapíše se a zkusí znovu příště
    try { run_migrations(); } catch (PDOException $me) {
        if (in_array((int) ($me->errorInfo[1] ?? 0), [1044, 1045, 1049, 2002, 2005, 2006], true) || str_contains($me->getMessage(), '[2002]')) throw $me;
        error_log('[studenti] migrace: ' . $me->getMessage());
        try { @file_put_contents(STORAGE . '/last-error.txt', date('c') . " migrace\n" . $me->getMessage() . "\n"); } catch (Throwable $x) {}
    }
    foreach ($routes as [$m, $re, $fn]) {
        if ($m === $method && preg_match($re, $uri, $mm)) {
            array_shift($mm);
            $fn(...$mm);
            exit;
        }
    }
    not_found();
} catch (Throwable $e) {
    // chybí sloupec/tabulka (nedokončená úprava databáze) → doplnit úpravy výuky a zkusit stránku znovu
    if ($e instanceof PDOException && preg_match('~42S22|42S02|Unknown column|doesn.t exist~i', $e->getMessage()) && empty($_GET['_db'])) {
        try { run_migrations('1.32.9'); } catch (Throwable $re) { error_log('[studenti] oprava databáze: ' . $re->getMessage()); }
        if ($method === 'GET' && !str_starts_with($uri, '/api') && !str_starts_with($uri, '/admin/api')) {
            $u = (string) ($_SERVER['REQUEST_URI'] ?? '/');
            header('Location: ' . $u . (str_contains($u, '?') ? '&' : '?') . '_db=1', true, 302);
            exit;
        }
    }
    error_log('[studenti] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (str_starts_with($uri, '/api') || str_starts_with($uri, '/admin/api')) json_out(['error' => cfg('debug') ? $e->getMessage() : 'Na serveru nastala chyba.'], 500);
    http_response_code(500);
    // podrobnosti vidí jen přihlášený správce (nebo při zapnutém debug), studenti obecnou hlášku
    $showDetail = cfg('debug') || (function_exists('is_admin') && (static function () { try { return is_admin(); } catch (Throwable $x) { return false; } })());
    $msg = $showDetail ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')' : error_hint($e);
    try { @file_put_contents(STORAGE . '/last-error.txt', date('c') . ' ' . $uri . "\n" . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n"); } catch (Throwable $e3) {}
    try { view('error', ['title' => 'Na serveru nastala chyba', 'message' => $msg]); } catch (Throwable $e2) { echo e($msg); }
}


/** Srozumitelná nápověda k chybě, která neprozradí citlivé údaje (vidí ji i návštěvník). */
function error_hint(Throwable $e): string
{
    $m = $e->getMessage();
    $code = $e instanceof PDOException ? (string) ($e->errorInfo[1] ?? $e->getCode()) : '';
    if (preg_match('~\[(2002|2005|2006)\]~', $m) || in_array($code, ['2002', '2005', '2006'], true)) return 'Nepodařilo se spojit s databázovým serverem. Zkontrolujte v konfiguraci (app/config.php) adresu serveru databáze – u hostingu bývá jiná než „localhost“. (DB-SPOJENI)';
    if (str_contains($m, '[1045]') || $code === '1045') return 'Databáze odmítla přihlášení – v konfiguraci (app/config.php) nesedí uživatel nebo heslo k databázi. (DB-HESLO)';
    if (str_contains($m, '[1044]') || $code === '1044') return 'Uživatel databáze nemá přístup k zadané databázi. (DB-PRAVA)';
    if (str_contains($m, '[1049]') || $code === '1049') return 'Zadaná databáze neexistuje – zkontrolujte název databáze v konfiguraci (app/config.php). (DB-NAZEV)';
    if (str_contains($m, '42S02') || $code === '1146') return 'V databázi chybí tabulky systému. Spusťte instalaci (/install/) nebo naimportujte zálohu. (DB-TABULKY)';
    if (str_contains($m, '42S22') || $code === '1054') return 'Tabulky v databázi nemají sloupce, které systém čeká – buď je databáze ze starší verze, nebo ji sdílíte s jiným webem, který má tabulky se stejnými názvy (pak systém nainstalujte znovu s předponou tabulek „pst_“). Podrobnosti jsou v souboru storage/last-error.txt. (DB-VERZE)';
    if (stripos($m, 'permission denied') !== false || stripos($m, 'failed to open stream') !== false) return 'Server nemůže zapisovat do složky storage/ – nastavte jí přes FTP práva pro zápis (775 nebo 777). (SOUBORY-PRAVA)';
    if (stripos($m, 'Call to undefined function') !== false || stripos($m, 'Class "') !== false && stripos($m, 'not found') !== false) return 'Na serveru chybí rozšíření PHP (' . (preg_match('~(?:function|Class ")\s*([A-Za-z_\\\\]+)~', $m, $mm) ? $mm[1] : '?') . '). Zapněte ho v nastavení PHP u hostingu. (PHP-ROZSIRENI)';
    return 'Zkuste to prosím za chvíli znovu. Podrobnosti jsou v souboru storage/last-error.txt.';
}
