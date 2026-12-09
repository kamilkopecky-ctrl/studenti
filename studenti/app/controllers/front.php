<?php
declare(strict_types=1);

const SECTIONS = [
    'board' => 'Nástěnka', 'lessons' => 'Lekce', 'pres' => 'Prezentace', 'files' => 'Materiály', 'videos' => 'Videa', 'links' => 'Odkazy',
    'keys' => 'Klíčová slova', 'maps' => 'Pojmové mapy', 'tests' => 'Cvičné testy',
    'syllabus' => 'Sylabus', 'outcomes' => 'Co bych měl/a umět', 'qa' => 'Otázky a odpovědi', 'rating' => 'Hodnocení předmětu', 'wall' => 'Postřehy studentů', 'draw' => 'Sdílená tabule', 'chat' => 'Chat',
];

function subject_extras(array $ids): array
{
    $out = [];
    foreach ($ids as $id) $out[$id] = ['aliases' => [], 'codes' => [], 'pres' => 0, 'tests' => 0, 'files' => 0, 'learners' => 0];
    if (!$ids) return $out;
    $in = implode(',', array_map('intval', $ids));
    foreach (Db::all("SELECT subject_id, name FROM subject_aliases WHERE subject_id IN ($in) ORDER BY sort, id") as $r) $out[$r['subject_id']]['aliases'][] = $r['name'];
    foreach (Db::all("SELECT subject_id, code, note FROM subject_codes WHERE subject_id IN ($in) ORDER BY sort, id") as $r) $out[$r['subject_id']]['codes'][] = $r;
    foreach (Db::all("SELECT sp.subject_id, COUNT(*) n FROM subject_presentation sp JOIN presentations p ON p.id = sp.presentation_id AND p.deleted_at IS NULL WHERE " . vis_sql('sp', true) . " AND sp.subject_id IN ($in) GROUP BY sp.subject_id") as $r) $out[$r['subject_id']]['pres'] = (int) $r['n'];
    try { foreach (Db::all("SELECT subject_id, COUNT(*) n FROM subject_learners WHERE subject_id IN ($in) GROUP BY subject_id") as $r) $out[$r['subject_id']]['learners'] = (int) $r['n']; } catch (Throwable $e) {}
    foreach (Db::all("SELECT subject_id, COUNT(*) n FROM tests WHERE subject_id IN ($in) GROUP BY subject_id") as $r) $out[$r['subject_id']]['tests'] = (int) $r['n'];
    foreach (Db::all("SELECT subject_id, COUNT(*) n FROM (SELECT subject_id, id FROM materials WHERE subject_id IN ($in) UNION SELECT subject_id, material_id FROM subject_material WHERE subject_id IN ($in)) x GROUP BY subject_id") as $r) $out[$r['subject_id']]['files'] = (int) $r['n'];
    return $out;
}

/** dekorativní „síť pojmů“ pro předmět bez obrázku */
function constellation(int $seed): string
{
    $x = $seed * 9301 + 49297;
    $rnd = function () use (&$x) { $x = ($x * 9301 + 49297) % 233280; return $x / 233280; };
    $pts = [];
    for ($i = 0; $i < 9; $i++) $pts[] = [150 + $rnd() * 165, 18 + $rnd() * 100];
    $lines = '';
    for ($i = 1; $i < 9; $i++) { $b = $pts[(int) floor($rnd() * $i)]; $lines .= sprintf('M%.1f %.1fL%.1f %.1f', $pts[$i][0], $pts[$i][1], $b[0], $b[1]); }
    $dots = '';
    for ($i = 1; $i < 9; $i++) $dots .= sprintf('<circle cx="%.1f" cy="%.1f" r="%s"/>', $pts[$i][0], $pts[$i][1], $i % 3 === 0 ? '5' : '3.5');
    return '<svg aria-hidden="true" viewBox="0 0 330 158" preserveAspectRatio="xMaxYMid slice" fill="none"><path d="' . $lines . '" stroke="currentColor" stroke-opacity=".35" stroke-width="1.5"/><g fill="currentColor">' . $dots . '</g><circle cx="' . round($pts[0][0], 1) . '" cy="' . round($pts[0][1], 1) . '" r="9" fill="#FFC940" stroke="currentColor" stroke-width="2"/></svg>';
}

function page_home(): void
{
    $subjects = Db::all("SELECT * FROM subjects WHERE deleted_at IS NULL AND status = 'published' ORDER BY sort, name");
    $extras = subject_extras(array_column($subjects, 'id'));
    $online = Stats::onlineBySubject();
    Stats::track('view', 'home');
    view('home', [
        'bmc' => true, // Buy me a coffee jen na úvodní stránce
        'subjects' => $subjects, 'extras' => $extras, 'online' => $online,
        'onlineTotal' => Stats::onlineCount(),
        'hero' => setting('hero_image', 'site/hero.webp'),
        'title' => '', 'bodyClass' => 'home',
    ]);
}

function page_search(): void
{
    $q = trim((string) ($_GET['q'] ?? ''));
    $results = [];
    if (mb_strlen($q) >= 2) {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $rows = Db::all("SELECT sl.id, sl.sort, sl.plain_text, p.id pid, p.title, s.slug, s.name sname, s.id sid, s.access, s.password_hash, s.status, s.deleted_at
            FROM slides sl JOIN presentations p ON p.id = sl.presentation_id AND p.deleted_at IS NULL
            JOIN subject_presentation sp ON sp.presentation_id = p.id AND " . vis_sql('sp') . " JOIN subjects s ON s.id = sp.subject_id AND s.deleted_at IS NULL AND s.status = 'published' AND s.enabled = 1
            WHERE sl.hidden = 0 AND (sl.plain_text LIKE ? OR sl.comment_text LIKE ?) ORDER BY s.sort, p.id, sl.sort LIMIT 80", [$like, $like]);
        foreach ($rows as $r) {
            $pos = mb_stripos((string) $r['plain_text'], $q);
            $start = max(0, ($pos === false ? 0 : $pos) - 60);
            $snip = mb_substr((string) $r['plain_text'], $start, 180);
            $num = (int) Db::val('SELECT COUNT(*) FROM slides WHERE presentation_id = ? AND hidden = 0 AND sort <= ?', [$r['pid'], $r['sort']]);
            $results[] = $r + ['snip' => $snip, 'num' => $num, 'locked' => !Access::canView($r)];
        }
        Stats::track('search', null, null, null, count($results));
    }
    view('search', ['q' => $q, 'results' => $results, 'title' => 'Hledání', 'noindex' => true]);
}

function load_subject(string $slug): array
{
    $s = Access::subjectBySlug($slug);
    if (!$s || ($s['status'] !== 'published' && !is_admin())) not_found('Předmět nenalezen');
    if (!(int) ($s['enabled'] ?? 1) && !is_admin()) {
        http_response_code(403);
        view('error', ['title' => $s['name'], 'message' => 'Tento předmět je teď vypnutý. Až ho zase zapnu, najdete tu všechny materiály.', 'noindex' => true]);
        exit;
    }
    return $s;
}

function page_unlock(string $slug): void
{
    csrf_check();
    $s = load_subject($slug);
    if (too_many_attempts('unlock')) { flash('Příliš mnoho pokusů. Zkuste to za 15 minut.', 'err'); redirect('p/' . $slug); }
    if (Access::tryUnlock($s, (string) ($_POST['heslo'] ?? ''))) {
        Stats::track('unlock', 'subject', (int) $s['id']);
        $to = (string) ($_POST['next'] ?? '');
        redirect(preg_match('~^p/[a-z0-9-]+(/[a-z0-9/-]*)?(\?[\w=&-]*)?$~', $to) ? $to : 'p/' . $slug);
    }
    note_attempt('unlock');
    flash('Kód nesouhlasí, nebo už neplatí. Zkuste to znovu.', 'err');
    redirect('p/' . $slug . (!empty($_POST['next']) ? '?next=' . rawurlencode((string) $_POST['next']) : ''));
}

function gate(array $s, string $next = ''): void
{
    view('gate', ['s' => $s, 'next' => $next ?: ('p/' . $s['slug']), 'title' => $s['name'], 'noindex' => true]);
    exit;
}

function page_subject(string $slug): void
{
    $s = load_subject($slug);
    $x = subject_extras([(int) $s['id']])[$s['id']];
    if (!Access::canView($s)) gate($s, (string) ($_GET['next'] ?? ''));
    $enabled = array_values(array_filter(explode(',', $s['sections']), fn($k) => isset(SECTIONS[$k])));
    if (!$s['chat_enabled']) $enabled = array_values(array_diff($enabled, ['chat']));
    $sid = (int) $s['id'];
    $data = [
        'pres' => Db::all('SELECT p.*, (SELECT COUNT(*) FROM slides WHERE presentation_id = p.id AND hidden = 0) n, (SELECT COUNT(*) FROM slides WHERE presentation_id = p.id AND hidden = 0 AND audio_file IS NOT NULL) na, COALESCE((SELECT c.id FROM slides c WHERE c.id = p.cover_slide_id AND c.presentation_id = p.id AND c.hidden = 0), (SELECT id FROM slides WHERE presentation_id = p.id AND hidden = 0 ORDER BY sort LIMIT 1)) first_slide FROM subject_presentation sp JOIN presentations p ON p.id = sp.presentation_id AND p.deleted_at IS NULL WHERE sp.subject_id = ? AND ' . vis_sql('sp') . ' ORDER BY sp.sort, p.id', [$sid]),
        'files' => subject_materials($sid),
        'videos' => Db::all('SELECT * FROM videos v WHERE subject_id = ? AND ' . vis_sql('v') . ' ORDER BY sort, id', [$sid]),
        'links' => Db::all('SELECT * FROM links WHERE subject_id = ? ORDER BY sort, id', [$sid]),
        'keys' => Db::all('SELECT * FROM keywords WHERE subject_id = ? ORDER BY term COLLATE utf8mb4_czech_ci', [$sid]),
        'maps' => Db::all('SELECT id, title, source, data FROM concept_maps WHERE subject_id = ? ORDER BY sort, id', [$sid]),
        'tests' => Db::all('SELECT t.*, (SELECT COUNT(*) FROM questions WHERE test_id = t.id) nq FROM tests t WHERE subject_id = ? ORDER BY sort, id', [$sid]),
        'syllabus' => trim((string) ($s['syllabus'] ?? '')) !== '' ? [$s['syllabus']] : [],
        'outcomes' => Db::all('SELECT * FROM outcomes WHERE subject_id = ? ORDER BY sort, id', [$sid]),
        'lessons' => Db::all('SELECT l.*, (SELECT COUNT(*) FROM lesson_items WHERE lesson_id = l.id) ni FROM lessons l WHERE subject_id = ? AND published = 1 ORDER BY sort, id', [$sid]),
        'board' => subject_notes($sid),
    ];
    $counts = [];
    foreach ($enabled as $k) $counts[$k] = $k === 'chat' ? null : ($k === 'qa' ? CourseQa::publicCount($sid) : (in_array($k, ['rating', 'wall', 'draw'], true) ? null : count($data[$k] ?? [])));
    // prázdné sekce studentovi neukazujeme
    $tabs = array_values(array_filter($enabled, fn($k) => in_array($k, ['chat', 'qa', 'rating', 'wall', 'draw'], true) || $counts[$k] > 0));
    $tab = (string) ($_GET['tab'] ?? '');
    if (!in_array($tab, $tabs, true)) $tab = $tabs[0] ?? 'pres';
    // náhledy prvních slajdů
    $thumbs = [];
    foreach ($data['pres'] as $p) if ($p['first_slide']) $thumbs[$p['id']] = Db::one('SELECT data, image_fallback, use_fallback FROM slides WHERE id = ?', [$p['first_slide']]);
    Stats::track('view', 'subject', $sid, null, null);
    if (!is_admin() && ($lu = Access::chatUser(false))) Stats::learner($sid, (int) $lu['id']);
    if (Teams::auto($s)) Teams::sweep($s); // naplánovaný obsah, který se mezitím odkryl
    $collab = in_array($tab, Collab::KINDS, true) ? ['id' => Collab::subjectBoard($sid, $tab), 'nick' => (string) ((Access::chatUser(false) ?: [])['nickname'] ?? '')] : null;
    view('subject', [
        'collab' => $collab, 's' => $s, 'x' => $x, 'tabs' => $tabs, 'tab' => $tab, 'counts' => $counts, 'data' => $data, 'thumbs' => $thumbs,
        'online' => Stats::onlineCount($sid), 'title' => $s['name'], 'metaDesc' => (string) $s['description'],
        'ogImage' => $s['image'] ? abs_url('media/' . $s['image']) : null,
    ]);
}

function presentation_in_subject(int $pid, int $sid): ?array
{
    return Db::one('SELECT p.* FROM presentations p JOIN subject_presentation sp ON sp.presentation_id = p.id WHERE p.id = ? AND sp.subject_id = ? AND p.deleted_at IS NULL AND ' . vis_sql('sp'), [$pid, $sid]);
}

function slides_payload(int $pid, bool $withAudio = true): array
{
    $rows = Db::all('SELECT id, data, image_fallback, use_fallback, comment_text, audio_file, audio_hash, audio_timing, plain_text FROM slides WHERE presentation_id = ? AND hidden = 0 ORDER BY sort, id', [$pid]);
    return array_map(fn($r) => [
        'id' => (int) $r['id'],
        'data' => json_decode($r['data'], true),
        'fallback' => $r['use_fallback'] && $r['image_fallback'] ? media_url($r['image_fallback']) : null,
        'comment' => (string) $r['comment_text'],
        'audio' => $withAudio && $r['audio_file'] ? media_url($r['audio_file']) : null,
        // časy slov jen když komentář odpovídá nahrávce
        'timing' => $withAudio && $r['audio_timing'] && $r['audio_hash'] === md5(trim((string) $r['comment_text'])) ? json_decode($r['audio_timing'], true) : null,
        'text' => mb_substr((string) $r['plain_text'], 0, 400),
    ], $rows);
}

function page_viewer(string $slug, string $pid): void
{
    $s = load_subject($slug);
    if (!Access::canView($s)) gate($s, "p/$slug/prezentace/$pid");
    $p = presentation_in_subject((int) $pid, (int) $s['id']);
    if (!$p) not_found('Prezentace nenalezena');
    Stats::track('view', 'presentation', (int) $p['id']);
    view('viewer', [
        's' => $s, 'p' => $p, 'slides' => slides_payload((int) $p['id']), 'mode' => 'web',
        'title' => $p['title'] . ' · ' . $s['name'], 'bodyClass' => 'viewer-page', 'online' => Stats::onlineCount((int) $s['id']),
        'keywords' => [],
    ]);
}

function page_map(string $slug, string $id): void
{
    $s = load_subject($slug);
    if (!Access::canView($s)) gate($s, "p/$slug/mapa/$id");
    $m = Db::one('SELECT * FROM concept_maps WHERE id = ? AND subject_id = ?', [(int) $id, $s['id']]);
    if (!$m) not_found('Mapa nenalezena');
    Stats::track('view', 'map', (int) $m['id']);
    view('map', ['s' => $s, 'm' => $m, 'title' => $m['title'] . ' · ' . $s['name']]);
}

function page_lesson(string $slug, string $id): void
{
    $s = load_subject($slug);
    if (!Access::canView($s)) gate($s, "p/$slug/lekce/$id");
    $all = Db::all('SELECT id, title FROM lessons WHERE subject_id = ? AND (published = 1 OR ?) ORDER BY sort, id', [$s['id'], is_admin() ? 1 : 0]);
    $ids = array_map('intval', array_column($all, 'id'));
    $pos = array_search((int) $id, $ids, true);
    if ($pos === false) not_found('Lekce nenalezena');
    $l = Db::one('SELECT * FROM lessons WHERE id = ?', [(int) $id]);
    Stats::track('view', 'lesson', (int) $l['id']);
    view('lesson', [
        's' => $s, 'l' => $l, 'num' => $pos + 1, 'items' => lesson_items((int) $l['id']),
        'prev' => $all[$pos - 1] ?? null, 'next' => $all[$pos + 1] ?? null, 'count' => count($all),
        'online' => Stats::onlineCount((int) $s['id']), 'title' => $l['title'] . ' · ' . $s['name'],
    ]);
}

function page_test(string $slug, string $id): void
{
    $s = load_subject($slug);
    if (!Access::canView($s)) gate($s, "p/$slug/test/$id");
    $t = Db::one('SELECT * FROM tests WHERE id = ? AND subject_id = ?', [(int) $id, $s['id']]);
    if (!$t) not_found('Test nenalezen');
    $qs = Db::all('SELECT id, type, text, image, cats FROM questions WHERE test_id = ? ORDER BY sort, id', [$t['id']]);
    if ($t['shuffle']) shuffle($qs);
    if ($t['pick_count'] > 0) $qs = array_slice($qs, 0, (int) $t['pick_count']);
    foreach ($qs as &$q) {
        $q['answers'] = in_array($q['type'], ['text', 'ai'], true) ? [] : Db::all('SELECT id, text, image FROM answers WHERE question_id = ? ORDER BY sort, id', [$q['id']]);
        if ($q['type'] !== 'truefalse') shuffle($q['answers']); // možnosti vždy náhodně – pořadí správné odpovědi se nedá naučit
    }
    unset($q);
    Stats::track('start', 'test', (int) $t['id']);
    view('test', ['s' => $s, 't' => $t, 'qs' => $qs, 'title' => $t['title'] . ' · ' . $s['name']]);
}

function page_chat(string $slug): void
{
    $s = load_subject($slug);
    if (!Access::canView($s)) gate($s, "p/$slug/chat");
    if (!$s['chat_enabled']) not_found('Chat je u tohoto předmětu vypnutý');
    view('chat_page', ['s' => $s, 'title' => 'Chat · ' . $s['name'], 'online' => Stats::onlineCount((int) $s['id'])]);
}

function share_by_token(string $token): array
{
    $sh = Db::one('SELECT * FROM shares WHERE token = ?', [$token]);
    if (!$sh || ($sh['expires_at'] && strtotime($sh['expires_at']) < time())) not_found('Odkaz už neplatí');
    if (isset($sh['active']) && !(int) $sh['active'] && !is_admin()) not_found($sh['object_type'] === 'map' ? 'Sdílení této mapy je teď vypnuté' : 'Sdílení této prezentace je teď vypnuté');
    return $sh;
}

function page_share(string $token, bool $embed = false): void
{
    $sh = share_by_token($token);
    if ($sh['object_type'] === 'map') {
        $m = Db::one('SELECT * FROM concept_maps WHERE id = ?', [(int) $sh['object_id']]);
        if (!$m) not_found('Mapa už neexistuje');
        Stats::track('view', 'map', (int) $m['id'], null, null, $embed ? 'embed' : 'share');
        if ($embed) header('Content-Security-Policy: frame-ancestors *');
        view('map_share', ['m' => $m, 'token' => $token, 'embed' => $embed, 'title' => $m['title'], 'bodyClass' => $embed ? 'embed-body map-embed-body' : '', 'noFooter' => $embed, 'noBmc' => $embed, 'metaDesc' => 'Pojmová mapa: ' . $m['title']]);
        return;
    }
    if ($sh['object_type'] !== 'presentation') not_found();
    $p = Db::one('SELECT * FROM presentations WHERE id = ? AND deleted_at IS NULL', [$sh['object_id']]);
    if (!$p) not_found('Prezentace už neexistuje');
    $src = $embed ? 'embed' : 'share';
    $_SESSION['share_pres'][(int) $p['id']] = true;
    if ($embed) {
        $ref = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_HOST) ?: '';
        Stats::track('view', 'presentation', (int) $p['id'], null, null, 'embed');
        $domains = array_filter(array_map('trim', explode(',', (string) $sh['allowed_domains'])));
        header('Content-Security-Policy: frame-ancestors ' . ($domains ? "'self' " . implode(' ', array_map(fn($d) => 'https://' . $d . ' https://*.' . $d, $domains)) : '*'));
    } else {
        Stats::track('view', 'presentation', (int) $p['id'], null, null, 'share');
    }
    $slides = slides_payload((int) $p['id'], (bool) $sh['allow_audio']);
    view($embed ? 'embed' : 'viewer', [
        'p' => $p, 's' => null, 'slides' => $slides, 'mode' => $src, 'token' => $token,
        'title' => $p['title'], 'bodyClass' => $embed ? 'embed-body' : 'viewer-page', 'keywords' => [],
        'noFooter' => $embed, 'noBmc' => $embed,
    ]);
}

function page_embed(string $token): void { page_share($token, true); }

/** soubory ze storage/ s kontrolou přístupu */
function serve_media(string $path): void
{
    if (str_contains($path, '..') || !preg_match('~^[a-z0-9_/.-]+$~i', $path)) not_found();
    $file = STORAGE . '/' . $path;
    if (!is_file($file)) { http_response_code(404); exit; }
    $parts = explode('/', $path);
    $allowed = true;
    if (!is_admin()) {
        if ($parts[0] === 'pres' && isset($parts[1])) $allowed = media_presentation_allowed((int) $parts[1]);
        elseif ($parts[0] === 'materials' && isset($parts[1])) {
            // materiál může být ve více předmětech – stačí přístup do kteréhokoli z nich
            $mid = Db::val('SELECT id FROM materials WHERE file = ? OR thumb = ?', [$path, $path]);
            $sids = [(int) $parts[1]];
            if ($mid) foreach (Db::all('SELECT subject_id FROM subject_material WHERE material_id = ?', [$mid]) as $r) $sids[] = (int) $r['subject_id'];
            $allowed = false;
            foreach (array_unique($sids) as $x) { $s = Db::one('SELECT * FROM subjects WHERE id = ?', [$x]); if ($s && Access::canView($s)) { $allowed = true; break; } }
            if (!$allowed && $mid && Vyuka::resInLiveRun('m' . $mid)) $allowed = true; // materiál nasdílený v právě běžící živé výuce
            if ($allowed && $mid && Db::val('SELECT 1 FROM materials WHERE id = ? AND file = ?', [$mid, $path])) {
                if (!isset($_SERVER['HTTP_RANGE'])) Stats::track(isset($_GET['dl']) ? 'download' : 'open', 'material', (int) $mid);
            }
        } elseif ($parts[0] === 'videos' && isset($parts[1])) {
            $s = Db::one('SELECT * FROM subjects WHERE id = ?', [(int) $parts[1]]);
            $allowed = $s && Access::canView($s);
            if (!$allowed && ($vid = Db::val("SELECT id FROM videos WHERE provider = 'file' AND ref = ?", [$path])) && Vyuka::resInLiveRun('v' . $vid)) $allowed = true;
        } elseif (!in_array($parts[0], ['subjects', 'site', 'maps', 'vyuka'], true)) $allowed = false;
    }
    if (!$allowed) { http_response_code(403); exit('Přístup odepřen.'); }
    $mime = Upload::mime($file);
    if (str_ends_with($file, '.glb')) $mime = 'model/gltf-binary';
    if ($mime === 'image/svg+xml' || str_ends_with($file, '.svg')) { $mime = 'image/svg+xml'; header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'"); }
    $size = filesize($file);
    $mtime = filemtime($file);
    $etag = '"' . dechex($mtime) . '-' . dechex($size) . '"';
    header('Content-Type: ' . $mime);
    header('Cache-Control: ' . (in_array($parts[0], ['subjects', 'site'], true) ? 'public, max-age=2592000' : 'private, max-age=86400'));
    header('ETag: ' . $etag);
    header('Accept-Ranges: bytes');
    header('X-Content-Type-Options: nosniff');
    if ($parts[0] === 'materials') {
        $orig = Db::val('SELECT orig_name FROM materials WHERE file = ?', [$path]) ?: basename($file);
        header('Content-Disposition: ' . (isset($_GET['dl']) ? 'attachment' : 'inline') . "; filename*=UTF-8''" . rawurlencode((string) $orig));
    }
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
    // podpora Range (přetáčení audia a videa)
    if (isset($_SERVER['HTTP_RANGE']) && preg_match('~bytes=(\d*)-(\d*)~', $_SERVER['HTTP_RANGE'], $m)) {
        $start = $m[1] === '' ? max(0, $size - (int) $m[2]) : (int) $m[1];
        $end = $m[2] === '' || $m[1] === '' ? $size - 1 : min((int) $m[2], $size - 1);
        if ($start > $end || $start >= $size) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
        header('Content-Length: ' . ($end - $start + 1));
        $fh = fopen($file, 'rb'); fseek($fh, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($fh)) { $chunk = fread($fh, min(65536, $left)); echo $chunk; $left -= strlen($chunk); flush(); }
        fclose($fh);
        exit;
    }
    header('Content-Length: ' . $size);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    readfile($file);
    exit;
}

function media_presentation_allowed(int $pid): bool
{
    foreach (Db::all('SELECT s.* FROM subjects s JOIN subject_presentation sp ON sp.subject_id = s.id WHERE sp.presentation_id = ?', [$pid]) as $s) {
        if (Access::canView($s)) return true;
    }
    // sdílený odkaz / embed: referer z naší stránky se sdíleným tokenem
    $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    if (preg_match('~/(?:s|embed)/([A-Za-z0-9_-]{22})~', $ref, $m)) {
        $sh = Db::one("SELECT * FROM shares WHERE token = ? AND object_type = 'presentation' AND object_id = ?", [$m[1], $pid]);
        if ($sh && (!$sh['expires_at'] || strtotime($sh['expires_at']) > time())) return true;
    }
    if (!empty($_SESSION['share_pres'][$pid])) return true;
    if (Vyuka::presInLiveRun($pid)) return true; // slajd právě promítaný v učebně (mobily studentů)
    return false;
}

/** lístečky nástěnky předmětu (připnuté nahoře, pak podle pořadí) */
function subject_notes(int $sid): array
{
    try { return Db::all('SELECT * FROM subject_notes WHERE subject_id = ? ORDER BY pinned DESC, sort, id DESC', [$sid]); } catch (Throwable $e) { return []; }
}
