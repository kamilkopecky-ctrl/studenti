<?php
declare(strict_types=1);

function aview(string $name, array $vars = []): void
{
    run_migrations();
    $vars['adminCss'] = true;
    $vars['noFooter'] = true;
    $vars['noindex'] = true;
    $vars['bodyClass'] = 'admin';
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP . '/views/admin/' . $name . '.php';
    $inner = ob_get_clean();
    $vars['content'] = (function () use ($inner, $vars) { extract($vars, EXTR_SKIP); ob_start(); require APP . '/views/admin/_shell.php'; return ob_get_clean(); })();
    view('_raw', $vars, null);
}

function admin_login_form(): void
{
    if (is_admin()) redirect('admin');
    view('admin/login', ['title' => 'Přihlášení', 'adminCss' => true, 'noFooter' => true, 'noindex' => true]);
}

function admin_login(): void
{
    csrf_check();
    if (too_many_attempts('admin', 8, 15)) { flash('Příliš mnoho pokusů. Zkuste to za 15 minut.', 'err'); redirect('admin/login'); }
    $a = Db::one('SELECT * FROM admins WHERE email = ?', [trim((string) ($_POST['email'] ?? ''))]);
    if ($a && password_verify((string) ($_POST['password'] ?? ''), $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $a['id'];
        if (password_needs_rehash($a['password_hash'], PASSWORD_DEFAULT)) Db::q('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash((string) $_POST['password'], PASSWORD_DEFAULT), $a['id']]);
        $back = (string) ($_SESSION['after_login'] ?? ''); unset($_SESSION['after_login']);
        if ($back !== '' && str_starts_with($back, base_path() . '/') && !str_contains($back, '//') && !str_contains($back, '/admin/login')) { header('Location: ' . $back); exit; }
        redirect(Vyuka::standalone() ? 'admin/vyuka' : 'admin');
    }
    note_attempt('admin');
    flash('E-mail nebo heslo nesouhlasí.', 'err');
    redirect('admin/login');
}

function admin_logout(): void
{
    csrf_check();
    $_SESSION = [];
    session_destroy();
    redirect('admin/login');
}

function admin_dashboard(): void
{
    require_admin();
    Stats::cleanup();
    $d30 = 'created_at > NOW() - INTERVAL 30 DAY';
    $stats = [
        'visits30' => (int) Db::val("SELECT COUNT(*) FROM events WHERE type = 'view' AND $d30"),
        'uniq30' => (int) Db::val("SELECT COUNT(DISTINCT visitor_hash, DATE(created_at)) FROM events WHERE $d30"),
        'online' => Stats::onlineCount(),
        'downloads30' => (int) Db::val("SELECT COUNT(*) FROM events WHERE type = 'download' AND $d30"),
        'tests30' => (int) Db::val("SELECT COUNT(*) FROM test_attempts WHERE $d30"),
        'chat30' => (int) Db::val("SELECT COUNT(*) FROM chat_messages WHERE $d30"),
    ];
    $daily = Db::all("SELECT DATE(created_at) d, COUNT(*) n, COUNT(DISTINCT visitor_hash) u FROM events WHERE type = 'view' AND $d30 GROUP BY DATE(created_at) ORDER BY d");
    $topPres = Db::all("SELECT p.id, p.title, COUNT(*) n FROM events e JOIN presentations p ON p.id = e.object_id WHERE e.type = 'view' AND e.object_type = 'presentation' AND e.$d30 GROUP BY p.id ORDER BY n DESC LIMIT 6");
    $reports = (int) Db::val('SELECT COUNT(*) FROM chat_reports WHERE resolved = 0');
    $subjects = Db::all('SELECT id, name, slug, status, enabled FROM subjects WHERE deleted_at IS NULL ORDER BY sort, name');
    $ai = Db::all("SELECT service, SUM(units) u, COUNT(*) n FROM ai_log WHERE created_at > DATE_FORMAT(NOW(), '%Y-%m-01') GROUP BY service");
    aview('dashboard', compact('stats', 'daily', 'topPres', 'reports', 'subjects', 'ai') + ['title' => 'Přehled', 'nav' => 'dash']);
}

function admin_subjects(): void
{
    require_admin();
    $subjects = Db::all('SELECT * FROM subjects WHERE deleted_at IS NULL ORDER BY sort, name');
    $extras = subject_extras(array_column($subjects, 'id'));
    $vyN = [];
    try { foreach (Db::all('SELECT subject_id, COUNT(*) n FROM vy_lessons WHERE subject_id IS NOT NULL AND quick = 0 GROUP BY subject_id') as $r) $vyN[(int) $r['subject_id']] = (int) $r['n']; } catch (Throwable $e) {}
    aview('subjects', ['vyN' => $vyN, 'subjects' => $subjects, 'extras' => $extras, 'title' => 'Předměty', 'nav' => 'subjects', 'online' => Stats::onlineBySubject()]);
}

function admin_subject_edit(string $id): void
{
    require_admin();
    $s = $id === 'new' ? ['id' => null, 'name' => '', 'slug' => '', 'description' => '', 'image' => null, 'color' => 'blue', 'access' => 'public', 'status' => 'published', 'enabled' => 1, 'chat_enabled' => 1, 'chat_locked' => 0, 'sections' => 'board,lessons,pres,files,videos,links,keys,maps,tests,syllabus,outcomes,qa,rating,chat', 'password_hash' => null]
        : Db::one('SELECT * FROM subjects WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
    if (!$s) not_found();
    $aliases = $s['id'] ? Db::all('SELECT * FROM subject_aliases WHERE subject_id = ? ORDER BY sort, id', [$s['id']]) : [];
    $codes = $s['id'] ? Db::all('SELECT * FROM subject_codes WHERE subject_id = ? ORDER BY sort, id', [$s['id']]) : [];
    $ownCodes = $s['id'] ? Db::all('SELECT * FROM access_codes WHERE subject_id = ? ORDER BY valid_from DESC', [$s['id']]) : [];
    aview('subject_edit', ['s' => $s, 'aliases' => $aliases, 'codes' => $codes, 'ownCodes' => $ownCodes, 'title' => $s['id'] ? 'Upravit předmět' : 'Nový předmět', 'nav' => 'subjects']);
}

function admin_subject_save(string $id): void
{
    require_admin();
    csrf_check();
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') { flash('Vyplňte název předmětu.', 'err'); redirect('admin/predmet/' . $id); }
    $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name);
    $base = $slug; $i = 2;
    while (Db::val('SELECT 1 FROM subjects WHERE slug = ? AND id <> ?', [$slug, $id === 'new' ? 0 : (int) $id])) $slug = $base . '-' . $i++;
    $sections = array_values(array_intersect(array_keys(SECTIONS), (array) ($_POST['sections'] ?? [])));
    $order = array_filter(explode(',', (string) ($_POST['sections_order'] ?? '')));
    if ($order) { $sections = array_values(array_unique(array_merge(array_intersect($order, $sections), $sections))); }
    $row = [
        'name' => $name, 'slug' => $slug, 'description' => trim((string) ($_POST['description'] ?? '')),
        'color' => in_array($_POST['color'] ?? '', ['blue', 'mint', 'sun', 'coral'], true) ? $_POST['color'] : 'blue',
        'access' => in_array($_POST['access'] ?? '', ['public', 'global', 'own'], true) ? $_POST['access'] : 'public',
        'status' => ($_POST['status'] ?? '') === 'draft' ? 'draft' : 'published',
        'enabled' => !empty($_POST['enabled']) ? 1 : 0,
        'chat_enabled' => !empty($_POST['chat_enabled']) ? 1 : 0, 'chat_locked' => !empty($_POST['chat_locked']) ? 1 : 0,
        'sections' => implode(',', $sections),
    ];
    if ($id === 'new') {
        $row['sort'] = (int) Db::val('SELECT COALESCE(MAX(sort), 0) + 1 FROM subjects');
        $sid = Db::insert('subjects', $row);
    } else {
        $sid = (int) $id;
        Db::update('subjects', $row, 'id = ?', [$sid]);
    }
    // vlastní vstupní kód předmětu pro zvolený akademický rok (viditelný v adminu)
    $ownCode = trim((string) ($_POST['own_code'] ?? ''));
    if ($row['access'] === 'own' && $ownCode !== '') {
        $ay = Access::academicYear((string) ($_POST['own_year'] ?? '') ?: null);
        Db::q('DELETE FROM access_codes WHERE subject_id = ? AND valid_from = ?', [$sid, $ay['from']]);
        Db::insert('access_codes', ['subject_id' => $sid, 'code' => mb_substr($ownCode, 0, 60), 'valid_from' => $ay['from'], 'valid_to' => $ay['to']]);
    }
    if ($row['access'] === 'own' && !Db::val('SELECT 1 FROM access_codes WHERE subject_id = ? AND valid_to > CURDATE()', [$sid])) flash('Předmět má mít vlastní kód, ale žádný platný nemá – zatím platí univerzální kód.', 'warn');
    if ($row['access'] !== 'public' && !Db::val('SELECT 1 FROM access_codes WHERE valid_from <= CURDATE() AND valid_to > CURDATE()')) flash('Pozor: pro letošní akademický rok není nastavený žádný vstupní kód (Nastavení › Vstupní kódy).', 'warn');
    // obrázek (oříznutý v prohlížeči, nebo nahraný)
    if (!empty($_FILES['image']['tmp_name'])) {
        try {
            $old = Db::val('SELECT image FROM subjects WHERE id = ?', [$sid]);
            $img = Upload::storeImage($_FILES['image'], 'subjects', 1600);
            Db::q('UPDATE subjects SET image = ? WHERE id = ?', [$img, $sid]);
            if ($old && !str_starts_with((string) $old, 'site/')) Upload::delete($old);
        } catch (Throwable $e) { flash('Obrázek: ' . $e->getMessage(), 'err'); }
    } elseif (!empty($_POST['remove_image'])) {
        Upload::delete(Db::val('SELECT image FROM subjects WHERE id = ?', [$sid]));
        Db::q('UPDATE subjects SET image = NULL WHERE id = ?', [$sid]);
    }
    // alternativní názvy a kódy
    Db::q('DELETE FROM subject_aliases WHERE subject_id = ?', [$sid]);
    foreach (array_values(array_filter(array_map('trim', (array) ($_POST['aliases'] ?? [])))) as $k => $a) Db::insert('subject_aliases', ['subject_id' => $sid, 'name' => mb_substr($a, 0, 200), 'sort' => $k]);
    Db::q('DELETE FROM subject_codes WHERE subject_id = ?', [$sid]);
    $notes = (array) ($_POST['code_notes'] ?? []);
    foreach ((array) ($_POST['codes'] ?? []) as $k => $c) {
        $c = trim((string) $c);
        if ($c !== '') Db::insert('subject_codes', ['subject_id' => $sid, 'code' => mb_substr($c, 0, 60), 'note' => mb_substr(trim((string) ($notes[$k] ?? '')), 0, 160) ?: null, 'sort' => (int) $k]);
    }
    flash('Předmět uložen.');
    redirect($id === 'new' ? 'admin/predmet/' . $sid . '/obsah' : 'admin/predmet/' . $sid);
}

function admin_subject_delete(string $id): void
{
    require_admin();
    csrf_check();
    Db::q('UPDATE subjects SET deleted_at = NOW() WHERE id = ?', [(int) $id]);
    flash('Předmět je v koši. Obnovit ho můžete do 30 dnů.');
    redirect('admin/predmety');
}

function admin_subject_content(string $id): void
{
    require_admin();
    $s = Db::one('SELECT * FROM subjects WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
    if (!$s) not_found();
    $sid = (int) $s['id'];
    $data = [
        'pres' => Db::all('SELECT p.*, sp.sort, sp.hidden, sp.visible_from, (SELECT COUNT(*) FROM slides WHERE presentation_id = p.id) n, (SELECT COUNT(*) FROM slides WHERE presentation_id = p.id AND audio_file IS NOT NULL) na, COALESCE((SELECT c.id FROM slides c WHERE c.id = p.cover_slide_id AND c.presentation_id = p.id AND c.hidden = 0), (SELECT id FROM slides WHERE presentation_id = p.id AND hidden = 0 ORDER BY sort LIMIT 1)) first_slide FROM subject_presentation sp JOIN presentations p ON p.id = sp.presentation_id AND p.deleted_at IS NULL WHERE sp.subject_id = ? ORDER BY sp.sort, p.id', [$sid]),
        'files' => subject_materials($sid),
        'videos' => Db::all('SELECT * FROM videos WHERE subject_id = ? ORDER BY sort, id', [$sid]),
        'links' => Db::all('SELECT * FROM links WHERE subject_id = ? ORDER BY sort, id', [$sid]),
        'keys' => Db::all('SELECT * FROM keywords WHERE subject_id = ? ORDER BY term', [$sid]),
        'maps' => Db::all('SELECT id, title, source, LENGTH(data) len FROM concept_maps WHERE subject_id = ? ORDER BY sort, id', [$sid]),
        'tests' => Db::all('SELECT t.*, (SELECT COUNT(*) FROM questions WHERE test_id = t.id) nq FROM tests t WHERE subject_id = ? ORDER BY sort, id', [$sid]),
        'syllabus' => trim((string) ($s['syllabus'] ?? '')) !== '' ? [$s['syllabus']] : [],
        'outcomes' => Db::all('SELECT * FROM outcomes WHERE subject_id = ? ORDER BY sort, id', [$sid]),
        'lessons' => Db::all('SELECT l.*, (SELECT COUNT(*) FROM lesson_items WHERE lesson_id = l.id) ni FROM lessons l WHERE subject_id = ? ORDER BY sort, id', [$sid]),
    ];
    $thumbs = [];
    foreach ($data['pres'] as $p) if (!empty($p['first_slide'])) $thumbs[$p['id']] = Db::one('SELECT data, image_fallback, use_fallback FROM slides WHERE id = ?', [$p['first_slide']]);
    $otherPres = Db::all('SELECT id, title FROM presentations WHERE deleted_at IS NULL AND id NOT IN (SELECT presentation_id FROM subject_presentation WHERE subject_id = ?) ORDER BY title', [$sid]);
    $tab = (string) ($_GET['tab'] ?? ($data['lessons'] ? 'lessons' : 'pres'));
    $data['welcome'] = trim((string) ($s['welcome'] ?? '')) !== '' ? [1] : [];
    $data['teams'] = Teams::enabled($s) ? [1] : [];
    $data['qa'] = array_fill(0, CourseQa::newCount($sid), 1);
    $data['board'] = subject_notes($sid);
    $data['rating'] = array_fill(0, (int) Db::val('SELECT COUNT(*) FROM subject_ratings WHERE subject_id = ?', [$sid]), 1);
    if ((!isset(SECTIONS[$tab]) && !in_array($tab, ['welcome', 'teams'], true)) || $tab === 'chat') $tab = 'pres';
    $shares = [];
    foreach (Db::all("SELECT * FROM shares WHERE object_type = 'presentation'") as $sh) $shares[$sh['object_id']][] = $sh;
    $otherMats = $tab === 'files' ? Db::all('SELECT m.id, m.title, m.file, m.url, s.name sname FROM materials m JOIN subjects s ON s.id = m.subject_id AND s.deleted_at IS NULL WHERE m.subject_id <> ? AND m.id NOT IN (SELECT material_id FROM subject_material WHERE subject_id = ?) ORDER BY s.sort, s.id, m.sort, m.id', [$sid, $sid]) : [];
    aview('subject_content', ['s' => $s, 'data' => $data, 'thumbs' => $thumbs, 'tab' => $tab, 'otherPres' => $otherPres, 'otherMats' => $otherMats, 'shares' => $shares, 'title' => $s['name'], 'nav' => 'subjects']);
}

function admin_pres_editor(string $id): void
{
    require_admin();
    $p = Db::one('SELECT * FROM presentations WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
    if (!$p) not_found();
    $slides = Db::all('SELECT id, sort, data, image_fallback, use_fallback, hidden, comment_text, audio_file, audio_hash, plain_text FROM slides WHERE presentation_id = ? ORDER BY sort, id', [$p['id']]);
    $subj = Db::one('SELECT s.* FROM subjects s JOIN subject_presentation sp ON sp.subject_id = s.id WHERE sp.presentation_id = ? ORDER BY s.id LIMIT 1', [$p['id']]);
    $shares = Db::all("SELECT * FROM shares WHERE object_type = 'presentation' AND object_id = ?", [$p['id']]);
    aview('pres_editor', ['p' => $p, 'slides' => $slides, 'subj' => $subj, 'shares' => $shares, 'title' => $p['title'], 'nav' => Vyuka::standalone() ? 'vyuka' : 'subjects', 'wide' => true]);
}

function admin_map_editor(string $id): void
{
    require_admin();
    $m = Db::one('SELECT * FROM concept_maps WHERE id = ?', [(int) $id]);
    if (!$m) not_found();
    $s = Db::one('SELECT * FROM subjects WHERE id = ?', [$m['subject_id']]) ?: ['id' => 0, 'name' => 'Databanka map', 'slug' => null];
    $keywords = Db::all('SELECT term, definition FROM keywords WHERE subject_id = ?', [$s['id']]);
    $share = Db::one("SELECT token, active FROM shares WHERE object_type = 'map' AND object_id = ? ORDER BY id LIMIT 1", [(int) $m['id']]);
    aview('map_editor', ['m' => $m, 's' => $s, 'keywords' => $keywords, 'share' => $share, 'title' => $m['title'], 'nav' => 'subjects', 'wide' => true]);
}

/** databanka pojmových map: všechny mapy ze všech předmětů + mapy bez předmětu */
function admin_maps(): void
{
    require_admin();
    $maps = Db::all('SELECT m.id, m.title, m.source, m.subject_id, m.data, m.updated_at, s.name subject, s.slug, (SELECT sh.active FROM shares sh WHERE sh.object_type = \'map\' AND sh.object_id = m.id ORDER BY sh.id LIMIT 1) shared
        FROM concept_maps m LEFT JOIN subjects s ON s.id = m.subject_id ORDER BY m.updated_at IS NULL, m.updated_at DESC, m.id DESC');
    $subjects = Db::all('SELECT id, name FROM subjects WHERE deleted_at IS NULL ORDER BY sort, id');
    aview('maps', ['maps' => $maps, 'subjects' => $subjects, 'target' => (int) ($_GET['do'] ?? 0), 'title' => 'Pojmové mapy', 'nav' => 'maps']);
}

function admin_map_preview(string $id): void
{
    require_admin();
    $m = Db::one('SELECT * FROM concept_maps WHERE id = ?', [(int) $id]);
    if (!$m) not_found();
    view('map_share', ['m' => $m, 'token' => '', 'embed' => false, 'title' => $m['title'], 'noindex' => true]);
}

/** malý náhled mapy jako SVG (obdélníčky pojmů a čáry vazeb) */
function map_thumb_svg(string $json): string
{
    $d = json_decode($json, true) ?: [];
    $ns = array_values(array_filter((array) ($d['nodes'] ?? []), fn($n) => is_array($n) && isset($n['x'], $n['y'])));
    if (!$ns) return '<svg viewBox="0 0 160 100" class="mt-svg"></svg>';
    $x1 = min(array_map(fn($n) => (float) $n['x'], $ns)); $y1 = min(array_map(fn($n) => (float) $n['y'], $ns));
    $x2 = max(array_map(fn($n) => (float) $n['x'] + (float) ($n['width'] ?? 100), $ns)); $y2 = max(array_map(fn($n) => (float) $n['y'] + (float) ($n['height'] ?? 50), $ns));
    $w = max(1, $x2 - $x1); $h = max(1, $y2 - $y1); $pad = max($w, $h) * 0.04;
    $vb = round($x1 - $pad) . ' ' . round($y1 - $pad) . ' ' . round($w + 2 * $pad) . ' ' . round($h + 2 * $pad);
    $col = ['1' => '#E5484D', '2' => '#F28C28', '3' => '#E0B000', '4' => '#2E9E5B', '5' => '#18A0C8', '6' => '#7B4CC2'];
    $by = []; foreach ($ns as $n) $by[$n['id'] ?? ''] = $n;
    $o = '<svg viewBox="' . $vb . '" class="mt-svg" preserveAspectRatio="xMidYMid meet" aria-hidden="true">';
    $sw = max($w, $h) / 160;
    foreach ((array) ($d['edges'] ?? []) as $e) {
        $a = $by[$e['fromNode'] ?? ''] ?? null; $b = $by[$e['toNode'] ?? ''] ?? null; if (!$a || !$b) continue;
        $o .= '<line x1="' . round($a['x'] + ($a['width'] ?? 0) / 2) . '" y1="' . round($a['y'] + ($a['height'] ?? 0) / 2) . '" x2="' . round($b['x'] + ($b['width'] ?? 0) / 2) . '" y2="' . round($b['y'] + ($b['height'] ?? 0) / 2) . '" stroke="#9AA6B8" stroke-width="' . round($sw * 1.2, 2) . '"/>';
    }
    foreach ($ns as $n) {
        $c = $col[(string) ($n['color'] ?? '')] ?? (preg_match('~^#[0-9a-fA-F]{3,8}$~', (string) ($n['color'] ?? '')) ? $n['color'] : '#5B6576');
        $g = ($n['type'] ?? '') === 'group';
        $r = ($n['shape'] ?? '') === 'circle' ? 9999 : 8;
        $o .= '<rect x="' . round($n['x']) . '" y="' . round($n['y']) . '" width="' . round($n['width'] ?? 100) . '" height="' . round($n['height'] ?? 50) . '" rx="' . min($r, round(($n['height'] ?? 50) / 2)) . '" fill="' . ($g ? 'none' : e((string) $c)) . '" fill-opacity="' . ($g ? '0' : '.22') . '" stroke="' . e((string) $c) . '" stroke-width="' . round($sw * 1.5, 2) . '"' . ($g ? ' stroke-dasharray="' . round($sw * 4) . '"' : '') . '/>';
    }
    return $o . '</svg>';
}

function admin_test_editor(string $id): void
{
    require_admin();
    $t = Db::one('SELECT * FROM tests WHERE id = ?', [(int) $id]);
    if (!$t) not_found();
    $s = Db::one('SELECT * FROM subjects WHERE id = ?', [$t['subject_id']]);
    $qs = Db::all('SELECT * FROM questions WHERE test_id = ? ORDER BY sort, id', [$t['id']]);
    foreach ($qs as &$q) $q['answers'] = Db::all('SELECT * FROM answers WHERE question_id = ? ORDER BY sort, id', [$q['id']]);
    unset($q);
    $stats = [];
    foreach (Db::all('SELECT detail FROM test_attempts WHERE test_id = ?', [$t['id']]) as $a) foreach ((array) json_decode((string) $a['detail'], true) as $qid => $ok) { $stats[$qid]['n'] = ($stats[$qid]['n'] ?? 0) + 1; $stats[$qid]['ok'] = ($stats[$qid]['ok'] ?? 0) + (int) $ok; }
    $attempts = Db::one('SELECT COUNT(*) n, AVG(score / NULLIF(total, 0)) avg FROM test_attempts WHERE test_id = ?', [$t['id']]);
    $presList = Db::all('SELECT p.id, p.title FROM presentations p JOIN subject_presentation sp ON sp.presentation_id = p.id WHERE sp.subject_id = ? AND p.deleted_at IS NULL', [$s['id']]);
    aview('test_editor', ['t' => $t, 's' => $s, 'qs' => $qs, 'stats' => $stats, 'attempts' => $attempts, 'presList' => $presList, 'title' => $t['title'], 'nav' => 'subjects']);
}

function admin_chat(): void
{
    require_admin();
    $subjects = Db::all('SELECT s.*, (SELECT COUNT(*) FROM chat_messages m WHERE m.subject_id = s.id AND m.deleted_at IS NULL) n, (SELECT MAX(id) FROM chat_messages m WHERE m.subject_id = s.id) last FROM subjects s WHERE s.deleted_at IS NULL ORDER BY s.sort, s.name');
    $sid = (int) ($_GET['s'] ?? ($subjects[0]['id'] ?? 0));
    $cur = null;
    foreach ($subjects as $x) if ((int) $x['id'] === $sid) $cur = $x;
    $reports = Db::all('SELECT r.id, r.created_at, m.id mid, m.body, m.subject_id, s.name sname, u.nickname FROM chat_reports r JOIN chat_messages m ON m.id = r.message_id JOIN subjects s ON s.id = m.subject_id LEFT JOIN chat_users u ON u.id = m.chat_user_id WHERE r.resolved = 0 AND m.deleted_at IS NULL ORDER BY r.id DESC LIMIT 50');
    aview('chat', ['subjects' => $subjects, 'cur' => $cur, 'reports' => $reports, 'title' => 'Chaty', 'nav' => 'chat']);
}

function admin_stats(): void
{
    require_admin();
    $all = ($_GET['dni'] ?? '') === 'vse';
    $days = $all ? 0 : max(7, min(365, (int) ($_GET['dni'] ?? 30)));
    $first = Db::val("SELECT MIN(created_at) FROM events WHERE type = 'view'");
    $span = $first ? max(1, (int) ceil((time() - strtotime((string) $first)) / 86400) + 1) : 1;
    if ($all) $days = max(7, $span);
    $w = "created_at > NOW() - INTERVAL $days DAY";
    // filtr na předmět: stránka předmětu + jeho prezentace, lekce, testy, mapy
    $fsid = (int) ($_GET['predmet'] ?? 0);
    $sf = $fsid ? " AND ((object_type = 'subject' AND object_id = $fsid) OR (object_type = 'presentation' AND object_id IN (SELECT presentation_id FROM subject_presentation WHERE subject_id = $fsid)) OR (object_type = 'lesson' AND object_id IN (SELECT id FROM lessons WHERE subject_id = $fsid)) OR (object_type = 'map' AND object_id IN (SELECT id FROM concept_maps WHERE subject_id = $fsid)) OR (object_type = 'test' AND object_id IN (SELECT id FROM tests WHERE subject_id = $fsid)))" : '';
    $kpi = function (string $cond) use ($sf) {
        $r = Db::one("SELECT COUNT(*) n, COUNT(DISTINCT visitor_hash) u FROM events WHERE type = 'view' AND $cond$sf");
        return ['n' => (int) ($r['n'] ?? 0), 'u' => (int) ($r['u'] ?? 0)];
    };
    $kToday = $kpi('created_at >= CURDATE()');
    $kYday = $kpi('created_at >= CURDATE() - INTERVAL 1 DAY AND created_at < CURDATE()');
    $sumDaily = fn(string $cond) => (int) Db::val("SELECT COALESCE(SUM(u), 0) FROM (SELECT COUNT(DISTINCT visitor_hash) u FROM events WHERE type = 'view' AND $cond$sf GROUP BY DATE(created_at)) x");
    $kPeriod = ['n' => (int) Db::val("SELECT COUNT(*) FROM events WHERE type = 'view' AND $w$sf"), 'u' => $sumDaily($w)];
    $kAll = ['n' => (int) Db::val("SELECT COUNT(*) FROM events WHERE type = 'view'$sf"), 'u' => $sumDaily('1=1')];
    // průběh v čase: dny (do 92 dní), týdny (do ~1,5 roku), jinak měsíce; dny bez návštěv jako nula
    $gran = $days <= 92 ? 'day' : ($days <= 550 ? 'week' : 'month');
    $byDay = [];
    foreach (Db::all("SELECT DATE(created_at) d, COUNT(*) n, COUNT(DISTINCT visitor_hash) u FROM events WHERE type = 'view' AND $w$sf GROUP BY DATE(created_at)") as $r) $byDay[$r['d']] = $r;
    $series = [];
    for ($t = strtotime('today -' . ($days - 1) . ' days'); $t <= strtotime('today'); $t += 86400) {
        $d = date('Y-m-d', $t);
        $key = $gran === 'day' ? $d : ($gran === 'week' ? date('Y-m-d', strtotime('monday this week', $t)) : date('Y-m-01', $t));
        if (!isset($series[$key])) $series[$key] = ['d' => $key, 'n' => 0, 'u' => 0];
        $series[$key]['n'] += (int) ($byDay[$d]['n'] ?? 0); $series[$key]['u'] += (int) ($byDay[$d]['u'] ?? 0);
    }
    $series = array_values($series);
    $subjAll = Db::all('SELECT id, name FROM subjects WHERE deleted_at IS NULL ORDER BY sort, name');
    $daily = Db::all("SELECT DATE(created_at) d, COUNT(*) n, COUNT(DISTINCT visitor_hash) u FROM events WHERE type = 'view' AND $w$sf GROUP BY DATE(created_at) ORDER BY d");
    $bySubject = Db::all("SELECT s.name, COUNT(*) n, COUNT(DISTINCT e.visitor_hash) u FROM events e JOIN subjects s ON s.id = e.object_id WHERE e.type = 'view' AND e.object_type = 'subject' AND e.$w GROUP BY s.id ORDER BY n DESC");
    $byPres = Db::all("SELECT p.id, p.title, COUNT(*) n, COUNT(DISTINCT e.visitor_hash) u FROM events e JOIN presentations p ON p.id = e.object_id WHERE e.type = 'view' AND e.object_type = 'presentation' AND e.$w GROUP BY p.id ORDER BY n DESC LIMIT 20");
    $bySource = Db::all("SELECT source, COUNT(*) n FROM events WHERE type = 'view' AND $w GROUP BY source");
    $byDevice = Db::all("SELECT device, COUNT(DISTINCT visitor_hash, DATE(created_at)) n FROM events WHERE $w GROUP BY device");
    $downloads = Db::all("SELECT m.title, COUNT(*) n FROM events e JOIN materials m ON m.id = e.object_id WHERE e.type IN ('download','open') AND e.object_type = 'material' AND e.$w GROUP BY m.id ORDER BY n DESC LIMIT 15");
    $tests = Db::all("SELECT t.title, COUNT(*) n, ROUND(AVG(a.score / NULLIF(a.total, 0)) * 100) pct FROM test_attempts a JOIN tests t ON t.id = a.test_id WHERE a.$w GROUP BY t.id ORDER BY n DESC");
    $pid = (int) ($_GET['p'] ?? ($byPres[0]['id'] ?? 0));
    $slideStats = [];
    if ($pid) {
        $slides = Db::all('SELECT id, sort FROM slides WHERE presentation_id = ? AND hidden = 0 ORDER BY sort, id', [$pid]);
        $agg = [];
        foreach (Db::all("SELECT sub_id, COUNT(DISTINCT visitor_hash) u, ROUND(AVG(value)) t FROM events WHERE type = 'slide' AND object_type = 'presentation' AND object_id = ? AND $w GROUP BY sub_id", [$pid]) as $r) $agg[$r['sub_id']] = $r;
        foreach ($slides as $i => $sl) $slideStats[] = ['n' => $i + 1, 'u' => (int) ($agg[$sl['id']]['u'] ?? 0), 't' => (int) ($agg[$sl['id']]['t'] ?? 0)];
    }
    $peak = Db::val("SELECT MAX(c) FROM (SELECT COUNT(DISTINCT visitor_hash) c FROM events WHERE $w GROUP BY DATE(created_at), HOUR(created_at)) x");
    if (($_GET['export'] ?? '') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="navstevnost.csv"');
        $o = fopen('php://output', 'w');
        fwrite($o, "\xEF\xBB\xBF");
        fputcsv($o, ['den', 'zobrazení', 'unikátní návštěvníci'], ';', '"', '\\');
        foreach ($daily as $r) fputcsv($o, [$r['d'], $r['n'], $r['u']], ';', '"', '\\');
        exit;
    }
    $presAll = Db::all('SELECT id, title FROM presentations WHERE deleted_at IS NULL ORDER BY title');
    aview('stats', compact('all', 'first', 'fsid', 'subjAll', 'kToday', 'kYday', 'kPeriod', 'kAll', 'series', 'gran', 'days', 'daily', 'bySubject', 'byPres', 'bySource', 'byDevice', 'downloads', 'tests', 'slideStats', 'pid', 'presAll', 'peak') + ['title' => 'Návštěvnost', 'nav' => 'stats']);
}

function admin_settings(): void
{
    require_admin();
    $voices = [];
    $voiceErr = null;
    // seznam hlasů načítá stránka sama na pozadí (admin/api/voices)
    $codes = Db::all('SELECT * FROM access_codes WHERE subject_id IS NULL ORDER BY valid_from DESC, id');
    $ownCodes = Db::all('SELECT c.*, s.name sname FROM access_codes c JOIN subjects s ON s.id = c.subject_id WHERE s.deleted_at IS NULL ORDER BY c.valid_from DESC, s.name');
    $ay = Access::academicYear();
    $years = [Access::academicYear(), Access::academicYear(date('Y-m-d', strtotime($ay['to'] . ' +1 day')))];
    aview('settings', ['title' => 'Nastavení', 'nav' => 'settings', 'voices' => $voices, 'voiceErr' => $voiceErr, 'codes' => $codes, 'ownCodes' => $ownCodes, 'years' => $years, 'admins' => Db::all('SELECT id, name, email FROM admins ORDER BY id')]);
}

function admin_settings_save(): void
{
    require_admin();
    csrf_check();
    $keys = ['teacher_name', 'teacher_title', 'teacher_short', 'hero_chip', 'hero_lead', 'openai_model', 'eleven_voice_id', 'eleven_model', 'eleven_stability', 'eleven_similarity', 'eleven_style', 'eleven_speed', 'pronunciation', 'nick_adjectives', 'chat_badwords', 'presence_minutes', 'chat_slowmode', 'notify_email'];
    foreach ($keys as $k) if (array_key_exists($k, $_POST)) set_setting($k, trim((string) $_POST[$k]));
    set_setting('google_fonts', !empty($_POST['google_fonts']) ? '1' : '0');
    if (array_key_exists('eleven_model', $_POST)) set_setting('eleven_boost', !empty($_POST['eleven_boost']) ? '1' : '0');
    // univerzální vstupní kódy po akademických letech
    foreach ((array) ($_POST['codes'] ?? []) as $cid => $code) {
        $code = trim((string) $code);
        if ($code === '') Db::q('DELETE FROM access_codes WHERE id = ? AND subject_id IS NULL', [(int) $cid]);
        else Db::q('UPDATE access_codes SET code = ? WHERE id = ? AND subject_id IS NULL', [mb_substr($code, 0, 60), (int) $cid]);
    }
    if (($nc = trim((string) ($_POST['new_code'] ?? ''))) !== '') {
        $ay = Access::academicYear((string) ($_POST['new_code_year'] ?? '') ?: null);
        Db::insert('access_codes', ['subject_id' => null, 'code' => mb_substr($nc, 0, 60), 'valid_from' => $ay['from'], 'valid_to' => $ay['to']]);
        flash('Vstupní kód pro rok ' . $ay['label'] . ' přidán.');
    }
    if (!empty($_POST['hero_restore']) && ($hb = setting('hero_image_backup')) && is_file(STORAGE . '/' . $hb)) {
        // výměna: aktuální ilustrace se stane zálohou, záloha se vrátí
        $curHero = (string) setting('hero_image', 'site/hero.webp');
        set_setting('hero_image', $hb);
        if ($curHero !== $hb && is_file(STORAGE . '/' . $curHero)) set_setting('hero_image_backup', $curHero);
        flash('Původní úvodní ilustrace vrácena (nová zůstala jako záloha).');
    }
    foreach (['teacher_avatar' => 400, 'hero_image' => 2000] as $k => $max) {
        if (!empty($_FILES[$k]['tmp_name'])) {
            try { set_setting($k, Upload::storeImage($_FILES[$k], 'site', $max)); } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
        }
    }
    if (($np = (string) ($_POST['new_password'] ?? '')) !== '') {
        if (mb_strlen($np) < 10) flash('Nové heslo do administrace musí mít aspoň 10 znaků.', 'err');
        else { Db::q('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($np, PASSWORD_DEFAULT), $_SESSION['admin_id']]); flash('Heslo do administrace změněno.'); }
    }
    if (!empty($_POST['add_admin_email']) && !empty($_POST['add_admin_password'])) {
        if (mb_strlen((string) $_POST['add_admin_password']) < 10) flash('Heslo nového správce musí mít aspoň 10 znaků.', 'err');
        else {
            try { Db::insert('admins', ['name' => trim((string) ($_POST['add_admin_name'] ?? 'Správce')), 'email' => trim((string) $_POST['add_admin_email']), 'password_hash' => password_hash((string) $_POST['add_admin_password'], PASSWORD_DEFAULT)]); flash('Správce přidán.'); }
            catch (Throwable $e) { flash('Správce s tímto e-mailem už existuje.', 'err'); }
        }
    }
    flash('Nastavení uloženo.');
    redirect('admin/nastaveni');
}

function admin_trash(): void
{
    require_admin();
    Db::q('DELETE FROM subjects WHERE deleted_at < NOW() - INTERVAL 30 DAY');
    foreach (Db::all('SELECT id FROM presentations WHERE deleted_at < NOW() - INTERVAL 30 DAY') as $p) { Upload::rrmdir(STORAGE . '/pres/' . $p['id']); Db::q('DELETE FROM presentations WHERE id = ?', [$p['id']]); }
    aview('trash', ['title' => 'Koš', 'nav' => 'trash',
        'subjects' => Db::all('SELECT id, name, deleted_at FROM subjects WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'),
        'pres' => Db::all('SELECT id, title, deleted_at FROM presentations WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')]);
}

// ─────────────── záloha a přenos ───────────────

function admin_backup(): void
{
    require_admin();
    aview('backup', ['title' => 'Záloha a přenos', 'nav' => 'backup', 'pending' => Backup::pending(), 'st' => Backup::stats(),
        'limit' => ini_get('upload_max_filesize'), 'importDir' => 'storage/import/']);
}

function admin_backup_export(): void
{
    require_admin();
    csrf_check();
    session_write_close();
    try {
        $file = Backup::export(['chat' => !empty($_POST['chat']), 'stats' => !empty($_POST['stats'])]);
    } catch (Throwable $e) {
        session_start(); flash('Export se nepodařil: ' . $e->getMessage(), 'err'); redirect('admin/zaloha');
    }
    $host = preg_replace('~[^a-z0-9.-]~i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'web'));
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="pro-studenty-zaloha-' . $host . '-' . date('Y-m-d') . '.zip"');
    header('Content-Length: ' . filesize($file));
    header('Cache-Control: no-store');
    readfile($file);
    @unlink($file);
    exit;
}

function admin_backup_import(): void
{
    require_admin();
    $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($len > 0 && !$_POST && !$_FILES) { flash('Soubor je větší, než hosting dovolí nahrát přes prohlížeč (limit ' . ini_get('upload_max_filesize') . '). Nahrajte ZIP přes FTP do složky storage/import/ a importujte ho odtud.', 'err'); redirect('admin/zaloha'); }
    csrf_check();
    try { Staging::materialize(); } catch (RuntimeException $e) { flash($e->getMessage(), 'err'); redirect('admin/zaloha'); }
    if (($_POST['confirm'] ?? '') !== 'NAHRADIT') { flash('Pro potvrzení napište do políčka slovo NAHRADIT.', 'err'); redirect('admin/zaloha'); }
    $file = null; $uploaded = false;
    if (!empty($_FILES['file']['tmp_name'])) {
        if ($err = Upload::error($_FILES['file'])) { flash($err, 'err'); redirect('admin/zaloha'); }
        $file = Backup::importDir() . '/upload-' . bin2hex(random_bytes(4)) . '.zip';
        move_uploaded_file($_FILES['file']['tmp_name'], $file) || rename($_FILES['file']['tmp_name'], $file);
        $uploaded = true;
    } elseif (!empty($_POST['pending'])) {
        $name = basename((string) $_POST['pending']);
        $file = Backup::importDir() . '/' . $name;
        if (!preg_match('~\.zip$~i', $name) || !is_file($file)) { flash('Soubor ve složce storage/import/ nenalezen.', 'err'); redirect('admin/zaloha'); }
    } else { flash('Vyberte ZIP se zálohou.', 'err'); redirect('admin/zaloha'); }
    $email = (string) (admin()['email'] ?? '');
    try {
        $r = Backup::import($file, $email);
    } catch (Throwable $e) {
        if ($uploaded) @unlink($file);
        flash('Import se nepodařil: ' . $e->getMessage(), 'err'); redirect('admin/zaloha');
    }
    if ($uploaded || !empty($_POST['delete_after'])) @unlink($file);
    // přihlášení správce po výměně tabulky admins
    $id = Db::val('SELECT id FROM admins WHERE email = ?', [$email]);
    if ($id) $_SESSION['admin_id'] = (int) $id;
    $subj = (int) ($r['tables']['subjects'] ?? 0); $pres = (int) ($r['tables']['presentations'] ?? 0);
    flash('Import hotový: ' . $subj . ' předmětů, ' . $pres . ' prezentací, ' . $r['files'] . ' souborů (záloha z ' . date('j. n. Y H:i', strtotime($r['manifest']['created'])) . (isset($r['manifest']['app_version']) ? ', verze ' . $r['manifest']['app_version'] : '') . ').');
    redirect('admin/zaloha');
}


function admin_lesson_editor(string $id): void
{
    require_admin();
    $l = Db::one('SELECT * FROM lessons WHERE id = ?', [(int) $id]);
    if (!$l) not_found();
    $s = Db::one('SELECT * FROM subjects WHERE id = ?', [$l['subject_id']]);
    $all = Db::all('SELECT id FROM lessons WHERE subject_id = ? ORDER BY sort, id', [$s['id']]);
    $num = array_search((int) $l['id'], array_map('intval', array_column($all, 'id')), true);
    aview('lesson_editor', ['l' => $l, 's' => $s, 'num' => $num === false ? 1 : $num + 1, 'items' => lesson_items((int) $l['id'], true), 'sources' => lesson_sources((int) $s['id']), 'title' => $l['title'], 'nav' => 'subjects']);
}
