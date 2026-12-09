<?php
declare(strict_types=1);

function cfg(string $k, $default = null) { return $GLOBALS['CONFIG'][$k] ?? $default; }

function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $b = cfg('base');
        if ($b === null && defined('VYUKA')) {
            // samostatná výuka: veřejná adresa je vždy …/vyuka (hosting ji může vnitřně spouštět z jiné složky,
            // např. /kopeckykamil/vyuka) – cestu bereme z nastavené adresy pro studenty, jinak /vyuka
            $vu = '';
            try { $vu = (string) setting('vyuka_url', ''); } catch (Throwable $e) {}
            $b = $vu !== '' ? rtrim((string) parse_url($vu, PHP_URL_PATH), '/') : '/vyuka';
        }
        if ($b === null) {
            // Skutečná složka skriptu (např. /new/studenti) se může lišit od adresy v prohlížeči,
            // když hosting vnitřně přesměrovává doménu do podsložky (www.kopeckykamil.cz/studenti → /new/studenti).
            // Proto bereme tu část cesty, kterou opravdu vidí návštěvník.
            $script = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
            $uri = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
            $b = $script;
            if ($script !== '' && !str_starts_with($uri . '/', $script . '/')) {
                $segs = array_values(array_filter(explode('/', $script), 'strlen'));
                $b = '';
                for ($i = 1; $i < count($segs); $i++) {
                    $cand = '/' . implode('/', array_slice($segs, $i));
                    if (str_starts_with($uri . '/', $cand . '/')) { $b = $cand; break; }
                }
            }
        }
        $b = rtrim((string) $b, '/');
    }
    return $b;
}

function url(string $path = ''): string { return base_path() . '/' . ltrim($path, '/'); }

function abs_url(string $path = ''): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

function asset(string $path): string
{
    $f = ROOT . '/assets/' . $path;
    return url('assets/' . $path) . (is_file($f) ? '?v=' . filemtime($f) : '');
}

function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function redirect(string $to): void { header('Location: ' . (str_starts_with($to, 'http') ? $to : url($to))); exit; }

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_in(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $d = json_decode($raw, true);
    return is_array($d) ? $d : $_POST;
}

function not_found(string $msg = 'Stránka nenalezena'): void
{
    http_response_code(404);
    view('error', ['title' => $msg, 'message' => 'Zkuste se vrátit na seznam předmětů.']);
    exit;
}

function view(string $name, array $vars = [], ?string $layout = 'layout'): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP . '/views/' . $name . '.php';
    $content = ob_get_clean();
    if ($layout) { require APP . '/views/' . $layout . '.php'; }
    else { echo $content; }
}

function partial(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require APP . '/views/' . $name . '.php';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
    return $_SESSION['csrf'];
}

function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'json') || !empty($_SERVER['HTTP_X_CSRF'])) json_out(['error' => 'Neplatný bezpečnostní token, obnovte stránku.'], 419);
        http_response_code(419); exit('Neplatný bezpečnostní token. Obnovte stránku a zkuste to znovu.');
    }
}

function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}

function setting(string $k, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try { foreach (Db::all('SELECT k, v FROM settings') as $r) $cache[$r['k']] = $r['v']; } catch (Throwable $e) {}
    }
    return array_key_exists($k, $cache) && $cache[$k] !== '' && $cache[$k] !== null ? $cache[$k] : $default;
}

function set_setting(string $k, ?string $v): void
{
    Db::q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
}

function slugify(string $s): string
{
    $s = trim($s);
    if (function_exists('transliterator_transliterate')) $s = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $s);
    else $s = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $s) ?: $s);
    $s = preg_replace('~[^a-z0-9]+~', '-', $s);
    return trim($s, '-') ?: 'polozka';
}

function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }

function ip_hash(): string { return substr(hash('sha256', client_ip() . cfg('secret', 'x')), 0, 16); }

function too_many_attempts(string $kind, int $max = 10, int $minutes = 15): bool
{
    Db::q('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
    $n = (int) Db::val('SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND kind = ? AND created_at > NOW() - INTERVAL ' . $minutes . ' MINUTE', [ip_hash(), $kind]);
    return $n >= $max;
}

function note_attempt(string $kind): void { Db::insert('login_attempts', ['ip_hash' => ip_hash(), 'kind' => $kind]); }

function is_admin(): bool { return !empty($_SESSION['admin_id']); }

function admin(): ?array
{
    static $a = false;
    if ($a === false) $a = is_admin() ? Db::one('SELECT id, name, email, avatar FROM admins WHERE id = ?', [$_SESSION['admin_id']]) : null;
    return $a;
}

function require_admin(): void
{
    if (!is_admin()) {
        if (isset($_GET['sso']) && sso_login((string) $_GET['sso'])) {
            // přihlášeno předávacím odkazem z druhé části systému – stejná adresa bez tokenu
            $u = preg_replace('~([?&])sso=[^&]*&?~', '$1', (string) $_SERVER['REQUEST_URI']);
            header('Location: ' . rtrim($u, '?&')); exit;
        }
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'json')) json_out(['error' => 'Nejste přihlášeni.'], 401);
        // po přihlášení se vrátit sem (třeba na promítání živé prezentace)
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') $_SESSION['after_login'] = (string) $_SERVER['REQUEST_URI'];
        redirect('admin/login');
    }
}

/** krátkodobý podepsaný token pro přechod přihlášeného správce mezi /studenti a /vyuka (různé cookies) */
function sso_token(): string
{
    $p = (int) ($_SESSION['admin_id'] ?? 0) . '.' . (time() + 120) . '.' . bin2hex(random_bytes(6));
    return $p . '.' . substr(hash_hmac('sha256', 'sso|' . $p, (string) cfg('secret', '')), 0, 40);
}

function sso_login(string $t): bool
{
    $x = explode('.', $t);
    if (count($x) !== 4 || (string) cfg('secret', '') === '') return false;
    [$aid, $exp, $nonce, $sig] = $x;
    if (!ctype_digit($aid) || !ctype_digit($exp) || (int) $exp < time() || (int) $exp > time() + 300) return false;
    if (!hash_equals(substr(hash_hmac('sha256', 'sso|' . $aid . '.' . $exp . '.' . $nonce, (string) cfg('secret', '')), 0, 40), $sig)) return false;
    if (!Db::val('SELECT 1 FROM admins WHERE id = ?', [(int) $aid])) return false;
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $aid;
    return true;
}

function format_bytes(int $b): string
{
    if ($b >= 1048576) return number_format($b / 1048576, 1, ',', ' ') . ' MB';
    if ($b >= 1024) return round($b / 1024) . ' kB';
    return $b . ' B';
}

function cz_plural(int $n, string $one, string $few, string $many): string
{
    return $n === 1 ? $one : (($n >= 2 && $n <= 4) ? $few : $many);
}

function media_url(?string $path): string { return $path ? url('media/' . $path) : ''; }

/** Záložky obsahu předmětu v administraci (horní lišta i levé menu). */
/** záložky obsahu předmětu v administraci v pořadí menu předmětu */
function admin_subject_tabs_for(array $s): array
{
    $all = admin_subject_tabs();
    $order = array_values(array_filter(explode(',', (string) ($s['sections'] ?? '')), fn($k) => isset($all[$k])));
    $out = ['welcome' => $all['welcome']];
    foreach ($order as $k) $out[$k] = $all[$k];
    foreach ($all as $k => $l) if (!isset($out[$k])) $out[$k] = $l;
    return $out;
}

function admin_subject_tabs(): array
{
    return ['welcome' => 'Úvodní slovo', 'board' => 'Nástěnka', 'lessons' => 'Lekce', 'pres' => 'Prezentace', 'files' => 'Materiály', 'videos' => 'Videa', 'links' => 'Odkazy', 'keys' => 'Klíčová slova', 'maps' => 'Pojmové mapy', 'tests' => 'Cvičné testy', 'syllabus' => 'Sylabus', 'outcomes' => 'Co bych měl/a umět', 'qa' => 'Otázky a odpovědi', 'rating' => 'Hodnocení', 'teams' => 'Microsoft Teams'];
}

function teacher(): array
{
    return [
        'name' => setting('teacher_name', 'Kamil Kopecký'),
        'title' => setting('teacher_title', 'prof. Mgr. Kamil Kopecký, Ph.D.'),
        'avatar' => setting('teacher_avatar', 'site/kamil-kopecky.webp'),
    ];
}

function youtube_id(string $url): ?string
{
    if (preg_match('~(?:youtu\.be/|[?&]v=|/embed/|/shorts/|/live/|/v/|/e/)([A-Za-z0-9_-]{11})~', $url, $m)) return $m[1];
    return null;
}

/**
 * Jak přehrát video: iframe (YouTube/Vimeo), přímý soubor, nebo jen odkaz na web zdroje.
 * Vrací ['type' => iframe|file|link, 'src' => …, 'thumb' => …, 'watch' => adresa pro otevření na webu].
 */
function video_player(string $provider, string $ref): array
{
    $t = youtube_id($ref) ? 'youtube' : (vimeo_id($ref) ? 'vimeo' : $provider);
    if ($provider === 'file') return ['type' => 'file', 'src' => media_url($ref), 'thumb' => '', 'watch' => media_url($ref)];
    if ($t === 'youtube' && ($y = youtube_id($ref))) {
        $start = preg_match('~[?&#]t=(\d+)~', $ref, $m) ? '&start=' . $m[1] : '';
        return ['type' => 'iframe', 'src' => 'https://www.youtube-nocookie.com/embed/' . $y . '?autoplay=1&rel=0&playsinline=1' . $start, 'thumb' => 'https://i.ytimg.com/vi/' . $y . '/hqdefault.jpg', 'watch' => 'https://www.youtube.com/watch?v=' . $y];
    }
    if ($t === 'vimeo' && ($v = vimeo_id($ref))) {
        $h = preg_match('~vimeo\.com/\d+/([0-9a-f]{6,})~', $ref, $m) ? '&h=' . $m[1] : '';
        return ['type' => 'iframe', 'src' => 'https://player.vimeo.com/video/' . $v . '?autoplay=1&dnt=1' . $h, 'thumb' => 'https://vumbnail.com/' . $v . '.jpg', 'watch' => 'https://vimeo.com/' . $v];
    }
    if (preg_match('~\.(mp4|webm|ogv|mov)(\?|#|$)~i', $ref)) return ['type' => 'file', 'src' => $ref, 'thumb' => '', 'watch' => $ref];
    if (preg_match('~(?:player\.)?(?:dailymotion\.com/video/|dai\.ly/)([a-z0-9]+)~i', $ref, $m)) return ['type' => 'iframe', 'src' => 'https://www.dailymotion.com/embed/video/' . $m[1] . '?autoplay=1', 'thumb' => '', 'watch' => $ref];
    return ['type' => 'link', 'src' => $ref, 'thumb' => '', 'watch' => $ref];
}

/** Druhy videí v předmětu (pořadí = pořadí skupin na stránce). */
const VIDEO_CATS = ['lecture' => 'Videopřednášky', 'animation' => 'Vzdělávací animace', 'other' => 'Ostatní'];
/** Druhy materiálů ke stažení. */
const MATERIAL_CATS = ['teachers' => 'Příručky pro učitele', 'parents' => 'Příručky pro rodiče', 'monographs' => 'Odborné monografie', 'research' => 'Výzkumné zprávy', 'sheets' => 'Přehledové a pracovní listy', 'leaflets' => 'Letáčky a skládačky', 'other' => 'Ostatní materiály'];

/** Druhy odkazů v předmětu. */
const LINK_CATS = ['web' => 'Webové stránky', 'download' => 'Materiály ke stažení'];

function link_is_download(string $url): bool
{
    return (bool) preg_match('~\.(pdf|docx?|pptx?|xlsx?|odt|odp|ods|zip)([?#].*)?$~i', (string) parse_url($url, PHP_URL_PATH));
}

function vimeo_id(string $url): ?string
{
    if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) return $m[1];
    return null;
}

function icon(string $name, int $size = 20): string
{
    static $p = [
        'refresh' => '<path d="M20 11a8 8 0 0 0-14.3-4.9L4 8"/><path d="M4 3v5h5"/><path d="M4 13a8 8 0 0 0 14.3 4.9L20 16"/><path d="M20 21v-5h-5"/>',
        'power' => '<path d="M12 3v8"/><path d="M6.4 6.6a8 8 0 1 0 11.2 0"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'arrow-left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'chev-left' => '<path d="m15 18-6-6 6-6"/>',
        'chev-right' => '<path d="m9 18 6-6-6-6"/>',
        'play' => '<path d="M7 4v16l13-8z" fill="currentColor" stroke="none"/>',
        'pause' => '<path d="M7 4h4v16H7zM14 4h4v16h-4z" fill="currentColor" stroke="none"/>',
        'headphones' => '<path d="M3 14v-2a9 9 0 0 1 18 0v2"/><rect x="3" y="14" width="4" height="7" rx="1.5"/><rect x="17" y="14" width="4" height="7" rx="1.5"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
        'link' => '<path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/>',
        'check' => '<rect x="3" y="3" width="18" height="18" rx="4"/><path d="m8 12 3 3 5-6"/>',
        'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-6.4A8 8 0 1 1 21 12z"/>',
        'logout' => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H3"/>',
        'expand' => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'send' => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
        'smile' => '<circle cx="12" cy="12" r="9"/><path d="M8 14a4.5 4.5 0 0 0 8 0M9 9.5h.01M15 9.5h.01"/>',
        'pin' => '<path d="M12 17v5M9 3h6l-1 6 4 4H6l4-4z"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'edit' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13 7 4 4"/>',
        'copy' => '<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6C3.8 8.4 2 12 2 12s3.5 7 10 7a9.6 9.6 0 0 0 4.4-1.1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'sparkle' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/>',
        'mic' => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
        'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/>',
        'slides' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M12 16v4M8 20h8"/>',
        'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/>',
        'video' => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10 5-3v10l-5-3"/>',
        'tag' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'map' => '<circle cx="12" cy="5" r="2.5"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="19" r="2.5"/><path d="M11 7.3 6.2 16.8M13 7.3l4.8 9.5M7.5 19h9"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
        'drag' => '<circle cx="9" cy="6" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="18" r="1"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'upload' => '<path d="M12 15V3M7 8l5-5 5 5M4 21h16"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
        'text' => '<path d="M4 7V4h16v3M9 20h6M12 4v16"/>',
        'zoom-in' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M11 8v6M8 11h6"/>',
        'zoom-out' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M8 11h6"/>',
        'reply' => '<path d="M9 14 4 9l5-5"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/>',
        'flag' => '<path d="M4 22V4M4 4h13l-2 4 2 4H4"/>',
        'volume' => '<path d="M11 5 6 9H2v6h4l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/>',
    ];
    $d = $p[$name] ?? '';
    return '<svg class="ic" aria-hidden="true" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';
}


/** Spustí čekající úpravy databáze (viz app/migrations.php). */
function run_migrations(?string $from = null): void
{
    $cur = $from ?? (string) setting('db_version', '1.0.0');
    if ($from === null && version_compare($cur, APP_VERSION, '>=')) return;
    // úpravy podle verzí vzestupně; jedna nepovedená úprava nezastaví ostatní (zkusí se znovu při dalším načtení)
    $all = require APP . '/migrations.php';
    uksort($all, 'version_compare');
    $done = []; $failed = [];
    foreach ($all as $ver => $sqls) {
        if (version_compare($ver, $cur, '<=') || version_compare($ver, APP_VERSION, '>')) continue;
        foreach ($sqls as $sql) {
            if (is_callable($sql)) { try { $sql(); } catch (Throwable $e) { error_log('[studenti] migrace ' . $ver . ': ' . $e->getMessage()); } continue; }
            try { Db::pdo()->exec($sql); }
            catch (Throwable $e) {
                if (preg_match('~Duplicate column|already exists|Duplicate key~i', $e->getMessage())) continue;
                if ($e instanceof PDOException && in_array((int) ($e->errorInfo[1] ?? 0), [1044, 1045, 1049, 2002, 2005, 2006], true)) throw $e;
                $failed[] = $ver . ': ' . $e->getMessage();
            }
        }
        $done[] = $ver;
    }
    if ($failed) {
        error_log('[studenti] migrace: ' . implode(' | ', $failed));
        try { @file_put_contents(STORAGE . '/last-error.txt', date('c') . " migrace\n" . implode("\n", $failed) . "\n"); } catch (Throwable $x) {}
        return; // verzi databáze nezvyšujeme – nepovedené úpravy se zkusí znovu
    }
    if ($from === null || version_compare((string) setting('db_version', '1.0.0'), APP_VERSION, '<')) set_setting('db_version', APP_VERSION);
    if ($done && $from === null && session_status() === PHP_SESSION_ACTIVE && is_admin()) flash('Databáze aktualizována na verzi ' . APP_VERSION . '.');
}


/**
 * Jednoduché formátování textu (sylabus): # nadpis, - odrážka, 1. číslování, **tučně**, *kurzíva*,
 * [text](adresa) a holé adresy. Vše ostatní se escapuje.
 */
function simple_md(string $text): string
{
    $inline = function (string $t): string {
        $t = e($t);
        $t = preg_replace('~\*\*(.+?)\*\*~u', '<strong>$1</strong>', $t);
        $t = preg_replace('~(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])~u', '<em>$1</em>', $t);
        $t = preg_replace_callback('~\[([^\]]+)\]\((https?://[^)\s]+|/[^)\s]*)\)~u', fn($m) => '<a href="' . $m[2] . '" target="_blank" rel="noopener">' . $m[1] . '</a>', $t);
        $t = preg_replace_callback('~(?<!["=>])\b(https?://[^\s<]+)~u', fn($m) => '<a href="' . $m[1] . '" target="_blank" rel="noopener">' . preg_replace('~^https?://(www\.)?~', '', $m[1]) . '</a>', $t);
        return $t;
    };
    $out = []; $list = null; $para = [];
    $flushP = function () use (&$para, &$out, $inline) { if ($para) { $out[] = '<p>' . implode('<br>', array_map($inline, $para)) . '</p>'; $para = []; } };
    $flushL = function () use (&$list, &$out) { if ($list) { $out[] = '<' . $list[0] . '>' . implode('', $list[1]) . '</' . $list[0] . '>'; $list = null; } };
    foreach (preg_split('~\R~u', $text) as $line) {
        $l = rtrim($line);
        if (trim($l) === '') { $flushP(); $flushL(); continue; }
        if (preg_match('~^(#{1,3})\s+(.+)$~u', $l, $m)) { $flushP(); $flushL(); $h = min(4, strlen($m[1]) + 1); $out[] = "<h$h>" . $inline($m[2]) . "</h$h>"; continue; }
        if (preg_match('~^\s*[-*•–]\s+(.+)$~u', $l, $m)) { $flushP(); if (!$list || $list[0] !== 'ul') { $flushL(); $list = ['ul', []]; } $list[1][] = '<li>' . $inline($m[1]) . '</li>'; continue; }
        if (preg_match('~^\s*\d+[.)]\s+(.+)$~u', $l, $m)) { $flushP(); if (!$list || $list[0] !== 'ol') { $flushL(); $list = ['ol', []]; } $list[1][] = '<li>' . $inline($m[1]) . '</li>'; continue; }
        $flushL(); $para[] = trim($l);
    }
    $flushP(); $flushL();
    return implode("\n", $out);
}

/** Kam může vést odkaz „kde to najdu“ u výstupu z učení – obsah předmětu. */
function outcome_targets(array $s): array
{
    $sid = (int) $s['id']; $sl = $s['slug']; $t = [];
    foreach (Db::all('SELECT id, title FROM lessons WHERE subject_id = ? ORDER BY sort, id', [$sid]) as $i => $l) $t['Lekce']['p/' . $sl . '/lekce/' . $l['id']] = 'Lekce ' . ($i + 1) . ': ' . $l['title'];
    foreach (Db::all('SELECT p.id, p.title FROM subject_presentation sp JOIN presentations p ON p.id = sp.presentation_id AND p.deleted_at IS NULL WHERE sp.subject_id = ? ORDER BY sp.sort', [$sid]) as $p) $t['Prezentace']['p/' . $sl . '/prezentace/' . $p['id']] = $p['title'];
    foreach (Db::all('SELECT id, title FROM concept_maps WHERE subject_id = ? ORDER BY sort, id', [$sid]) as $m) $t['Pojmové mapy']['p/' . $sl . '/mapa/' . $m['id']] = $m['title'];
    foreach (Db::all('SELECT id, title FROM tests WHERE subject_id = ? ORDER BY sort, id', [$sid]) as $x) $t['Cvičné testy']['p/' . $sl . '/test/' . $x['id']] = $x['title'];
    foreach (Db::all('SELECT id, title FROM videos WHERE subject_id = ? ORDER BY sort, id', [$sid]) as $v) $t['Videa']['p/' . $sl . '?tab=videos#video-' . $v['id']] = $v['title'];
    foreach (subject_materials($sid) as $f) $t['Materiály']['p/' . $sl . '?tab=files#file-' . $f['id']] = $f['title'];
    return $t;
}

/** adresa odkazu výstupu: interní cesta (p/…) nebo celá webová adresa */
function outcome_href(?string $link): ?string
{
    if (!$link) return null;
    if (preg_match('~^https?://~i', $link)) return $link;
    if (preg_match('~^p/[a-z0-9-]+~', $link)) return url($link);
    return null;
}


/** Druhy položek lekce (pořadí = nabídka v administraci). */
const LESSON_TYPES = ['text' => 'Text / pokyny', 'pres' => 'Prezentace', 'material' => 'Materiál', 'video' => 'Video', 'link' => 'Odkaz', 'map' => 'Pojmová mapa', 'test' => 'Cvičný test'];

/** Položky lekce i s daty z obsahu předmětu (smazaný obsah se vynechá, v administraci se označí). */
function lesson_items(int $lessonId, bool $keepMissing = false): array
{
    $out = [];
    $lsid = (int) Db::val('SELECT subject_id FROM lessons WHERE id = ?', [$lessonId]);
    foreach (Db::all('SELECT * FROM lesson_items WHERE lesson_id = ? ORDER BY sort, id', [$lessonId]) as $it) {
        $ref = null; $rid = (int) $it['ref_id'];
        switch ($it['type']) {
            case 'pres':
                $ref = Db::one('SELECT p.*, (SELECT COUNT(*) FROM slides WHERE presentation_id = p.id AND hidden = 0) n, (SELECT COUNT(*) FROM slides WHERE presentation_id = p.id AND hidden = 0 AND audio_file IS NOT NULL) na FROM presentations p WHERE p.id = ? AND p.deleted_at IS NULL', [$rid]);
                if ($ref && !$keepMissing && !Db::val('SELECT 1 FROM subject_presentation sp WHERE sp.presentation_id = ? AND sp.subject_id = ? AND ' . vis_sql('sp'), [$rid, $lsid])) $ref = null; // zatím skrytá
                if ($ref) $ref['thumb'] = Db::one('SELECT data, image_fallback, use_fallback FROM slides WHERE presentation_id = ? AND hidden = 0 ORDER BY (id = ?) DESC, sort LIMIT 1', [$rid, (int) ($ref['cover_slide_id'] ?? 0)]);
                break;
            case 'material': $ref = Db::one('SELECT * FROM materials WHERE id = ?', [$rid]); break;
            case 'video': $ref = Db::one('SELECT * FROM videos v WHERE id = ?' . ($keepMissing ? '' : ' AND ' . vis_sql('v')), [$rid]); break;
            case 'link': $ref = Db::one('SELECT * FROM links WHERE id = ?', [$rid]); break;
            case 'map': $ref = Db::one('SELECT id, title, data FROM concept_maps WHERE id = ?', [$rid]); break;
            case 'test': $ref = Db::one('SELECT t.*, (SELECT COUNT(*) FROM questions WHERE test_id = t.id) nq FROM tests t WHERE t.id = ?', [$rid]); break;
            case 'text': $ref = []; break;
        }
        if ($ref === null && !$keepMissing) continue;
        $it['ref'] = $ref;
        $out[] = $it;
    }
    return $out;
}

/** obsah předmětu, který jde vložit do lekce: [typ => [id => název]] */
function lesson_sources(int $sid): array
{
    return [
        'pres' => array_column(Db::all('SELECT p.id, p.title FROM subject_presentation sp JOIN presentations p ON p.id = sp.presentation_id AND p.deleted_at IS NULL WHERE sp.subject_id = ? ORDER BY sp.sort, p.id', [$sid]), 'title', 'id'),
        'material' => array_column(subject_materials($sid), 'title', 'id'),
        'video' => array_column(Db::all('SELECT id, title FROM videos WHERE subject_id = ? ORDER BY sort, id', [$sid]), 'title', 'id'),
        'link' => array_column(Db::all('SELECT id, title FROM links WHERE subject_id = ? ORDER BY sort, id', [$sid]), 'title', 'id'),
        'map' => array_column(Db::all('SELECT id, title FROM concept_maps WHERE subject_id = ? ORDER BY sort, id', [$sid]), 'title', 'id'),
        'test' => array_column(Db::all('SELECT id, title FROM tests WHERE subject_id = ? ORDER BY sort, id', [$sid]), 'title', 'id'),
    ];
}


/** SQL podmínka „vidí to studenti“ pro tabulku s alias $a (sloupce hidden, visible_from); správce vidí vše. */
function vis_sql(string $a, bool $forAdminToo = false): string
{
    if (!$forAdminToo && is_admin()) return '1=1';
    return "($a.hidden = 0 AND ($a.visible_from IS NULL OR $a.visible_from <= NOW()))";
}

/** je položka studentům skrytá? (pro popisky v administraci) */
function vis_state(array $r): ?string
{
    if (!empty($r['hidden'])) return 'skryto';
    if (!empty($r['visible_from']) && strtotime((string) $r['visible_from']) > time()) return 'zobrazí se ' . date('j. n. Y H:i', strtotime((string) $r['visible_from']));
    return null;
}


/** Druhy materiálu – může jich mít víc (např. příručka pro učitele i rodiče), uloženo jako „teachers,parents“. */
function mat_cats($m): array
{
    $raw = is_array($m) ? (string) ($m['category'] ?? '') : (string) $m;
    $c = array_values(array_filter(array_map('trim', explode(',', $raw)), fn($x) => isset(MATERIAL_CATS[$x])));
    return $c ?: ['other'];
}


/**
 * Materiály předmětu: vlastní (materials.subject_id) i převzaté z jiných předmětů (subject_material).
 * Jeden materiál tak může být ve více předmětech zároveň – úpravy se projeví všude.
 */
function subject_materials(int $sid): array
{
    return Db::all('SELECT m.*, (m.subject_id <> ?) AS shared, hs.name AS home_name, COALESCE(sm.sort, m.sort) AS ssort,
        (SELECT COUNT(*) FROM subject_material x WHERE x.material_id = m.id) AS linked
        FROM materials m LEFT JOIN subject_material sm ON sm.material_id = m.id AND sm.subject_id = ? LEFT JOIN subjects hs ON hs.id = m.subject_id
        WHERE m.subject_id = ? OR sm.subject_id IS NOT NULL ORDER BY ssort, m.id', [$sid, $sid, $sid]);
}
