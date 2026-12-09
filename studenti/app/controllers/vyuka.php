<?php
declare(strict_types=1);

/*
 * Prezenční výuka: veřejná část (/vyuka, připojení studentů kódem / QR), API pro mobily,
 * administrace lekcí a promítání živé hodiny.
 */

// ───────────────────────── studenti ─────────────────────────

function vyuka_home(): void
{
    $k = preg_replace('~\D~', '', (string) ($_GET['k'] ?? ''));
    if ($k !== '') redirect('v/' . $k);
    // viditelné lekce; u právě běžící hodiny rovnou tlačítko pro připojení
    $ls = Db::all("SELECT l.id, l.title, l.note, (SELECT r.code FROM vy_runs r WHERE r.lesson_id = l.id AND r.ended_at IS NULL AND r.started_at > NOW() - INTERVAL 12 HOUR ORDER BY r.id DESC LIMIT 1) live FROM vy_lessons l WHERE l.hidden = 0 ORDER BY l.sort, l.id DESC");
    view('vyuka/home', ['title' => 'Výuka', 'site' => 'vyuka', 'noFooter' => true, 'bodyClass' => 'vy-body', 'err' => isset($_GET['nenalezeno']), 'lessons' => $ls]);
}

function vyuka_join(string $code): void
{
    $run = Vyuka::runByCode($code);
    if (!$run) {
        // kód lekce, která právě neběží → čekací stránka, připojí se sama po spuštění hodiny
        $lw = Db::one('SELECT * FROM vy_lessons WHERE code = ?', [$code]);
        if ($lw) view('vyuka/lesson_wait', ['title' => $lw['title'], 'site' => 'vyuka', 'noFooter' => true, 'bodyClass' => 'vy-body', 'l' => $lw, 'token' => Vyuka::lessonToken($lw)]);
        else redirect((Vyuka::standalone() ? '' : 'vyuka') . '?nenalezeno=1');
        return;
    }
    Vyuka::voter();
    $l = Vyuka::lesson((int) $run['lesson_id']);
    view('vyuka/student', ['title' => $l['title'] ?? 'Výuka', 'site' => 'vyuka', 'noFooter' => true, 'bodyClass' => 'vy-body vy-student', 'code' => $code, 'lesson' => $l]);
}

function vyuka_lesson_link(string $token): void
{
    $l = Db::one('SELECT * FROM vy_lessons WHERE token = ?', [$token]);
    if (!$l) redirect((Vyuka::standalone() ? '' : 'vyuka') . '?nenalezeno=1');
    if ($run = Vyuka::activeRun((int) $l['id'])) redirect('v/' . $run['code']);
    view('vyuka/lesson_wait', ['title' => $l['title'], 'site' => 'vyuka', 'noFooter' => true, 'bodyClass' => 'vy-body', 'l' => $l, 'token' => $token]);
}

function api_vy_lesson_link(string $token): void
{
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $l = Db::one('SELECT id FROM vy_lessons WHERE token = ?', [$token]);
    $run = $l ? Vyuka::activeRun((int) $l['id']) : null;
    json_out($run ? ['live' => true, 'url' => url('v/' . $run['code'])] : ['live' => false]);
}

/** celá prezentace, kterou mají studenti v hodině vždy k dispozici */
function api_vy_lesson_pres(string $code, string $pid): void
{
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $run = Vyuka::runByCode($code);
    if (!$run) json_out(['error' => 'Hodina už skončila.'], 404);
    $lpv = Vyuka::livePres($run);
    if (!in_array((int) $pid, Vyuka::lessonPres((int) $run['lesson_id']), true) && !($lpv && $lpv['pres'] === (int) $pid)) json_out(['error' => 'Prezentace není k hodině přiřazená.'], 404);
    $p = Db::one('SELECT id, title, slide_w, slide_h FROM presentations WHERE id = ? AND deleted_at IS NULL', [(int) $pid]);
    if (!$p) json_out(['error' => 'Prezentace neexistuje.'], 404);
    $slides = array_map(fn($s) => ['id' => $s['id'], 'data' => $s['data'], 'fallback' => $s['fallback'], 'w' => (int) $p['slide_w'], 'h' => (int) $p['slide_h'], 'pres' => (int) $p['id']], slides_payload((int) $p['id'], false));
    json_out(['id' => (int) $p['id'], 'title' => preg_replace('~^\[Výuka\]\s*~u', '', (string) $p['title']), 'slides' => $slides]);
}

/** slajdy aktuální části hodiny (pro listování na mobilu studenta) */
function api_vy_part_slides(string $code): void
{
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $run = Vyuka::runByCode($code);
    if (!$run || !empty($run['paused']) || !$run['step_id']) json_out(['slides' => []]);
    $frames = Vyuka::frames((int) $run['lesson_id'], true);
    $wh = Vyuka::where($frames, (int) $run['step_id'], (int) $run['sub']);
    if (!$wh) json_out(['slides' => []]);
    $out = []; $cur = null;
    foreach ($frames as $f) {
        if ($f['part'] !== $wh['part'] || $f['type'] !== 'slide') continue;
        if ($f['step'] === (int) $run['step_id'] && $f['sub'] === (int) $run['sub']) $cur = count($out);
        $out[] = $f['slide'];
    }
    json_out(['part' => $wh['part'], 'slides' => $out, 'current' => $cur]);
}

function api_vy_state(string $code): void
{
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $run = Vyuka::runByCode($code);
    if (!$run) json_out(['ended' => true]);
    $voter = (string) ($_COOKIE['vy_uid'] ?? '');
    Vyuka::seen((int) $run['id'], $voter);
    if (!empty($run['paused'])) json_out(['ver' => (int) $run['ver'], 'paused' => true, 'qa' => false, 'pres' => Vyuka::lessonPresList((int) $run['lesson_id']), 'res' => Vyuka::lessonResList((int) $run['lesson_id']), 'frame' => ['type' => 'paused']]);
    $lq = Db::one('SELECT qa FROM vy_lessons WHERE id = ?', [$run['lesson_id']]);
    $out = ['ver' => (int) $run['ver'], 'phase' => $run['phase'], 'revealed' => (bool) $run['revealed'], 'qa' => (bool) ($lq['qa'] ?? 1), 'pres' => Vyuka::lessonPresList((int) $run['lesson_id']), 'res' => Vyuka::lessonResList((int) $run['lesson_id']),
        'qn' => (int) Db::val("SELECT COUNT(*) FROM vy_questions WHERE run_id = ? AND status <> 'hidden'", [$run['id']]) + (int) Db::val("SELECT COUNT(*) FROM vy_questions WHERE run_id = ? AND status <> 'hidden' AND answer IS NOT NULL AND answer <> ''", [$run['id']])];
    $st = $run['step_id'] ? Vyuka::step((int) $run['step_id']) : null;
    // kde hodina je (studentům ukážeme „krok X z Y“, ať je vidět, že jsou ve správné hodině)
    $frames = Vyuka::frames((int) $run['lesson_id'], false);
    $out['total'] = count($frames); $out['pos'] = 0;
    if ($st && ($wh = Vyuka::where($frames, $st['id'], (int) $run['sub']))) {
        $out += ['pos' => $wh['pos'], 'part' => $wh['part'], 'parts' => $wh['parts'], 'ptitle' => $wh['ptitle'], 'pi' => $wh['pi'], 'pn' => $wh['pn']];
        // počet slajdů v aktuální části – student si je může na mobilu listovat
        $out['pslides'] = count(array_filter($frames, fn($f) => $f['part'] === $wh['part'] && $f['type'] === 'slide'));
    }
    $out['lesson'] = (string) Db::val('SELECT title FROM vy_lessons WHERE id = ?', [$run['lesson_id']]);
    if ($lpv = Vyuka::livePres($run)) { // živá prezentace má přednost před krokem lekce
        $pt = (string) Db::val('SELECT title FROM presentations WHERE id = ?', [$lpv['pres']]);
        $out['frame'] = ['type' => 'livep', 'pres' => $lpv['pres'], 'i' => $lpv['i'], 'st' => $lpv['st'], 'n' => (int) Db::val('SELECT COUNT(*) FROM slides WHERE presentation_id = ? AND hidden = 0', [$lpv['pres']]), 'title' => preg_replace('~^\[Výuka\]\s*~u', '', $pt)];
        json_out($out);
    }
    if (!$st || $st['lesson_id'] !== (int) $run['lesson_id']) {
        // krok mezitím zmizel (smazaný v editoru) → hodina pokračuje prvním krokem
        if ($frames) { $f0 = $frames[0]; Vyuka::bump((int) $run['id'], ['step_id' => $f0['step'], 'sub' => $f0['sub']]); }
        $out['frame'] = ['type' => 'wait']; json_out($out);
    }
    if ($st['type'] === 'text') { $out['frame'] = ['type' => 'text', 'title' => (string) ($st['data']['title'] ?? ''), 'text' => (string) ($st['data']['text'] ?? ''), 'size' => (string) ($st['data']['size'] ?? 'l')]; json_out($out); }
    if ($st['type'] === 'wall' || $st['type'] === 'draw') { $out['frame'] = ['type' => $st['type'], 'step' => ['id' => (int) $st['id']], 'title' => (string) ($st['data']['title'] ?? ''), 'code' => $code]; json_out($out); }
    if ($st['type'] === 'join') { $out['frame'] = ['type' => 'join', 'title' => ($st['data']['title'] ?? '') ?: $out['lesson'], 'text' => (string) ($st['data']['text'] ?? '')]; json_out($out); }
    if ($st['type'] === 'slides') {
        $all = Vyuka::stepSlides($st);
        $sl = $all[(int) $run['sub']] ?? ($all[0] ?? null);
        $out['frame'] = $sl ? ['type' => 'slide', 'slide' => $sl] : ['type' => 'wait'];
        json_out($out);
    }
    $out['frame'] = ['type' => $st['type'], 'step' => Vyuka::publicStep($st, (bool) $run['revealed'])];
    $mine = $voter ? Db::val('SELECT answer FROM vy_responses WHERE run_id = ? AND step_id = ? AND voter = ?', [$run['id'], $st['id'], $voter]) : null;
    $out['mine'] = $mine !== null ? json_decode((string) $mine, true) : null;
    // výsledky: po vyhodnocení všem; jinak když je vyučující zveřejnil – a při „hned po odeslání“ jen tomu, kdo už odpověděl
    $out['live'] = Vyuka::liveResults($st);
    // „hned po odeslání“ se řídí přímo nastavením aktivity (platí i pro hodinu spuštěnou před změnou nastavení)
    if ($run['revealed'] || ($out['live'] && $out['mine'] !== null) || ($run['show_results'] && ($out['mine'] !== null || !$out['live'] || $run['phase'] === 'closed'))) $out['results'] = Vyuka::results($st, (int) $run['id']);
    json_out($out);
}

function api_vy_answer(string $code): void
{
    csrf_check();
    $run = Vyuka::runByCode($code);
    if (!$run) json_out(['error' => 'Hodina už skončila.'], 410);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $in = json_in();
    $st = Vyuka::step((int) ($in['step'] ?? 0));
    if (!$st || (int) $run['step_id'] !== $st['id']) json_out(['error' => 'Tahle otázka už není aktivní.'], 409);
    if (!empty($run['paused'])) json_out(['error' => 'Hodina je pozastavená.'], 409);
    if ($run['phase'] !== 'open' || $run['revealed']) json_out(['error' => 'Odpovídání už je uzavřené.'], 409);
    try { $ans = Vyuka::cleanAnswer($st, $in['answer'] ?? null); } catch (RuntimeException $e) { json_out(['error' => $e->getMessage()], 422); }
    $nick = mb_substr(trim((string) ($in['nick'] ?? '')), 0, 40) ?: null;
    $voter = Vyuka::voter();
    // odpovídá se jen jednou – odeslanou odpověď už nejde změnit
    if (Db::val('SELECT 1 FROM vy_responses WHERE run_id = ? AND step_id = ? AND voter = ?', [$run['id'], $st['id'], $voter])) json_out(['error' => 'Na tuto otázku už jste odpověděli.'], 409);
    Db::q('INSERT IGNORE INTO vy_responses (run_id, step_id, voter, nick, answer) VALUES (?, ?, ?, ?, ?)',
        [$run['id'], $st['id'], $voter, $nick, json_encode($ans, JSON_UNESCAPED_UNICODE)]);
    json_out(['ok' => true, 'mine' => $ans]);
}

// ── dotazy studentů (po celou hodinu)

function vy_qa_run(string $code): array
{
    $run = Vyuka::runByCode($code);
    if (!$run) json_out(['error' => 'Hodina už skončila.'], 410);
    $l = Vyuka::lesson((int) $run['lesson_id']);
    if (!$l || !(int) ($l['qa'] ?? 1)) json_out(['error' => 'Dotazy jsou v této hodině vypnuté.'], 403);
    if (!empty($run['paused']) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') json_out(['error' => 'Hodina je pozastavená.'], 409);
    return $run;
}

function api_vy_questions(string $code): void
{
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $run = vy_qa_run($code);
    json_out(['questions' => Vyuka::questions((int) $run['id'], false, (string) ($_COOKIE['vy_uid'] ?? '')), 'shown' => (int) ($run['q_shown'] ?? 0)]);
}

function api_vy_ask(string $code): void
{
    csrf_check();
    $run = vy_qa_run($code);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $in = json_in();
    $text = trim(preg_replace('~\s+~u', ' ', mb_substr((string) ($in['text'] ?? ''), 0, 500)));
    if (mb_strlen($text) < 3) json_out(['error' => 'Napište otázku.'], 422);
    $voter = Vyuka::voter();
    if (Db::val('SELECT 1 FROM vy_questions WHERE run_id = ? AND voter = ? AND created_at > NOW() - INTERVAL 15 SECOND', [$run['id'], $voter])) json_out(['error' => 'Chvilku počkejte, než pošlete další otázku.'], 429);
    if ((int) Db::val('SELECT COUNT(*) FROM vy_questions WHERE run_id = ? AND voter = ?', [$run['id'], $voter]) >= 20) json_out(['error' => 'V této hodině už jste poslali hodně otázek.'], 429);
    $nick = mb_substr(trim((string) ($in['nick'] ?? '')), 0, 40) ?: null;
    Db::insert('vy_questions', ['run_id' => $run['id'], 'voter' => $voter, 'nick' => $nick, 'text' => $text]);
    json_out(['ok' => true, 'questions' => Vyuka::questions((int) $run['id'], false, $voter)]);
}

function api_vy_qvote(string $code, string $qid): void
{
    csrf_check();
    $run = vy_qa_run($code);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $q = Db::one("SELECT * FROM vy_questions WHERE id = ? AND run_id = ? AND status <> 'hidden'", [(int) $qid, $run['id']]);
    if (!$q) json_out(['error' => 'Otázka neexistuje.'], 404);
    $voter = Vyuka::voter();
    if ($q['voter'] === $voter) json_out(['error' => 'Pro vlastní otázku hlasovat nejde.'], 422);
    if (Db::val('SELECT 1 FROM vy_qvotes WHERE question_id = ? AND voter = ?', [$q['id'], $voter])) Db::q('DELETE FROM vy_qvotes WHERE question_id = ? AND voter = ?', [$q['id'], $voter]);
    else Db::q('INSERT IGNORE INTO vy_qvotes (question_id, voter) VALUES (?, ?)', [$q['id'], $voter]);
    Db::q('UPDATE vy_questions SET votes = (SELECT COUNT(*) FROM vy_qvotes WHERE question_id = ?) WHERE id = ?', [$q['id'], $q['id']]);
    json_out(['ok' => true, 'questions' => Vyuka::questions((int) $run['id'], false, $voter)]);
}

/** samostatná vstupní složka /vyuka nemá vlastní assets – posíláme je z aplikace */
function serve_asset(string $path): void
{
    if (str_contains($path, '..') || !preg_match('~^[a-z0-9_/.-]+$~i', $path)) not_found();
    $f = ROOT . '/assets/' . $path;
    if (!is_file($f)) { http_response_code(404); exit; }
    $types = ['css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'webp' => 'image/webp', 'jpg' => 'image/jpeg', 'woff2' => 'font/woff2', 'mjs' => 'text/javascript', 'json' => 'application/json'];
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    if (!isset($types[$ext])) { http_response_code(403); exit; }
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $etag = '"' . dechex(filemtime($f)) . '-' . dechex(filesize($f)) . '"';
    header('Content-Type: ' . $types[$ext] . (in_array($ext, ['css', 'js', 'mjs'], true) ? '; charset=utf-8' : ''));
    header('Cache-Control: public, max-age=31536000');
    header('ETag: ' . $etag);
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
    header('Content-Length: ' . filesize($f));
    readfile($f);
    exit;
}

// ───────────────────────── administrace ─────────────────────────

function admin_vyuka(): void
{
    require_admin();
    $subjects = Db::all("SELECT s.id, s.name, (SELECT COUNT(*) FROM vy_lessons l WHERE l.subject_id = s.id AND l.quick = 0) n FROM subjects s WHERE s.deleted_at IS NULL ORDER BY s.sort, s.name");
    $f = (string) ($_GET['predmet'] ?? '');
    // rychlé „živé prezentace“ (spuštěné jedním klikem z prezentace) jsou ve vlastním filtru, jinak se nezobrazují
    $where = $f === 'zive' ? 'WHERE l.quick = 1' : ($f === 'bez' ? 'WHERE l.subject_id IS NULL AND l.quick = 0' : (ctype_digit($f) ? 'WHERE l.quick = 0 AND l.subject_id = ' . (int) $f : 'WHERE l.quick = 0'));
    $ls = Db::all('SELECT l.*, sj.name subject_name, (SELECT COUNT(*) FROM vy_steps s WHERE s.lesson_id = l.id) steps, (SELECT MAX(started_at) FROM vy_runs r WHERE r.lesson_id = l.id) last_run, (SELECT COUNT(*) FROM vy_runs r WHERE r.lesson_id = l.id AND r.ended_at IS NULL AND r.started_at > NOW() - INTERVAL 12 HOUR) live, (SELECT MAX(r.paused) FROM vy_runs r WHERE r.lesson_id = l.id AND r.ended_at IS NULL AND r.started_at > NOW() - INTERVAL 12 HOUR) paused FROM vy_lessons l LEFT JOIN subjects sj ON sj.id = l.subject_id ' . $where . ' ORDER BY GREATEST(COALESCE((SELECT MAX(r2.started_at) FROM vy_runs r2 WHERE r2.lesson_id = l.id), l.created_at), l.created_at) DESC, l.id DESC');
    foreach ($ls as &$x) { $x['link'] = Vyuka::lessonUrl($x); $x['lcode'] = Vyuka::lessonCode($x); $x['run_code'] = ($r = Vyuka::activeRun((int) $x['id'])) ? $r['code'] : null; } unset($x);
    aview('vyuka_list', ['title' => 'Výuka', 'nav' => 'vyuka', 'site' => 'vyuka', 'lessons' => $ls, 'joinBase' => Vyuka::joinUrl(), 'subjects' => $subjects, 'filter' => $f, 'noSubj' => (int) Db::val('SELECT COUNT(*) FROM vy_lessons WHERE subject_id IS NULL AND quick = 0'), 'allN' => (int) Db::val('SELECT COUNT(*) FROM vy_lessons WHERE quick = 0'), 'quickN' => (int) Db::val('SELECT COUNT(*) FROM vy_lessons WHERE quick = 1')]);
}

function admin_vyuka_edit(string $id): void
{
    require_admin();
    $l = Vyuka::lesson((int) $id);
    if (!$l) not_found();
    $pres = Db::all("SELECT p.id, p.title, p.slide_w, p.slide_h, COALESCE((SELECT GROUP_CONCAT(s.name ORDER BY s.sort SEPARATOR ', ') FROM subject_presentation sp JOIN subjects s ON s.id = sp.subject_id WHERE sp.presentation_id = p.id), '') subjects, (SELECT COUNT(*) FROM slides sl WHERE sl.presentation_id = p.id AND sl.hidden = 0) n FROM presentations p WHERE p.deleted_at IS NULL ORDER BY p.title");
    if (!empty($l['subject_id'])) {
        // prezentace předmětu lekce nahoru
        $mine = array_flip(array_map('intval', array_column(Db::all('SELECT presentation_id FROM subject_presentation WHERE subject_id = ?', [$l['subject_id']]), 'presentation_id')));
        usort($pres, fn($a, $b) => (isset($mine[(int) $b['id']]) <=> isset($mine[(int) $a['id']])) ?: strcmp((string) $a['title'], (string) $b['title']));
        foreach ($pres as &$pp) $pp['mine'] = isset($mine[(int) $pp['id']]); unset($pp);
    }
    // materiály, videa a odkazy ze všech předmětů (předmět lekce nahoru) – pro „k dispozici po celou hodinu“
    $lsid = (int) ($l['subject_id'] ?? 0);
    $res = [];
    $linked = $lsid ? array_flip(array_map('intval', array_column(Db::all('SELECT material_id FROM subject_material WHERE subject_id = ?', [$lsid]), 'material_id'))) : [];
    foreach (Db::all('SELECT m.id, m.title, m.file, m.url, m.orig_name, m.subject_id, s.name sname FROM materials m LEFT JOIN subjects s ON s.id = m.subject_id ORDER BY s.sort, m.sort, m.id') as $r)
        $res[] = ['t' => 'm' . $r['id'], 'k' => 'm', 'title' => (string) $r['title'], 'sub' => (string) ($r['sname'] ?? ''), 'mine' => $lsid && ((int) $r['subject_id'] === $lsid || isset($linked[(int) $r['id']])), 'ext' => strtoupper(pathinfo((string) ($r['orig_name'] ?: $r['file'] ?: parse_url((string) $r['url'], PHP_URL_PATH)), PATHINFO_EXTENSION))];
    foreach (Db::all('SELECT v.id, v.title, v.subject_id, s.name sname FROM videos v LEFT JOIN subjects s ON s.id = v.subject_id ORDER BY s.sort, v.sort, v.id') as $r)
        $res[] = ['t' => 'v' . $r['id'], 'k' => 'v', 'title' => (string) $r['title'], 'sub' => (string) ($r['sname'] ?? ''), 'mine' => $lsid && (int) $r['subject_id'] === $lsid];
    foreach (Db::all('SELECT k.id, k.title, k.url, k.subject_id, s.name sname FROM links k LEFT JOIN subjects s ON s.id = k.subject_id ORDER BY s.sort, k.sort, k.id') as $r)
        $res[] = ['t' => 'l' . $r['id'], 'k' => 'l', 'title' => (string) ($r['title'] ?: $r['url']), 'sub' => (string) ($r['sname'] ?? ''), 'mine' => $lsid && (int) $r['subject_id'] === $lsid];
    $l['link'] = Vyuka::lessonUrl($l);
    $l['code'] = Vyuka::lessonCode($l);
    $subjects = Db::all('SELECT id, name FROM subjects WHERE deleted_at IS NULL ORDER BY sort, name');
    aview('vyuka_edit', ['res' => $res, 'title' => $l['title'] . ' · Výuka', 'nav' => 'vyuka', 'site' => 'vyuka', 'wide' => true, 'l' => $l, 'steps' => Vyuka::steps((int) $l['id']), 'pres' => $pres, 'run' => Vyuka::activeRun((int) $l['id']), 'subjects' => $subjects]);
}

function admin_vyuka_present(string $id): void
{
    require_admin();
    $l = Vyuka::lesson((int) $id);
    if (!$l) not_found();
    $run = Vyuka::activeRun((int) $l['id']);
    if (!$run) {
        $run = Vyuka::startRun((int) $l['id']);
    } else {
        // běžící hodina, jejíž aktuální krok mezitím zmizel (nebo lekce byla při spuštění prázdná) → první krok
        $st = $run['step_id'] ? Vyuka::step((int) $run['step_id']) : null;
        if (!$st || $st['lesson_id'] !== (int) $l['id']) {
            $f0 = Vyuka::frames((int) $l['id'], false)[0] ?? null;
            if ($f0) { Vyuka::bump((int) $run['id'], ['step_id' => $f0['step'], 'sub' => $f0['sub'], 'phase' => 'open', 'revealed' => 0, 'show_results' => ($fs = Vyuka::step((int) $f0['step'])) && Vyuka::interactive($fs['type']) && Vyuka::liveResults($fs) ? 1 : 0]); $run = Db::one('SELECT * FROM vy_runs WHERE id = ?', [$run['id']]); }
        }
    }
    view('vyuka/present', ['title' => $l['title'], 'site' => 'vyuka', 'noFooter' => true, 'noindex' => true, 'bodyClass' => 'vy-body vy-present', 'l' => $l, 'run' => $run,
        'frames' => Vyuka::frames((int) $l['id']), 'steps' => array_map(fn($s) => Vyuka::publicStep($s, true) + ['data' => $s['data']], array_values(array_filter(Vyuka::steps((int) $l['id']), fn($s) => $s['type'] !== 'slides'))),
        'joinUrl' => Vyuka::joinUrl($run['code']), 'joinBase' => Vyuka::joinUrl(), 'lessonUrl' => Vyuka::lessonUrl($l), 'livePres' => vy_live_pres_list((int) $l['id'])]);
}

/** prezentace pro „živou prezentaci“: nejdřív ty z lekce, pak předmětu lekce, pak ostatní */
function vy_live_pres_list(int $lessonId): array
{
    $mine = Vyuka::lessonPres($lessonId);
    $sid = (int) Db::val('SELECT subject_id FROM vy_lessons WHERE id = ?', [$lessonId]);
    $subj = $sid ? array_map('intval', array_column(Db::all('SELECT presentation_id FROM subject_presentation WHERE subject_id = ?', [$sid]), 'presentation_id')) : [];
    $out = [];
    foreach (Db::all("SELECT p.id, p.title, (SELECT COUNT(*) FROM slides s WHERE s.presentation_id = p.id AND s.hidden = 0) n FROM presentations p WHERE p.deleted_at IS NULL ORDER BY p.updated_at DESC, p.id DESC") as $p) {
        if (!(int) $p['n']) continue;
        $g = in_array((int) $p['id'], $mine, true) ? 0 : (in_array((int) $p['id'], $subj, true) ? 1 : 2);
        $out[] = ['id' => (int) $p['id'], 'title' => preg_replace('~^\[Výuka\]\s*~u', '', (string) $p['title']), 'n' => (int) $p['n'], 'g' => $g];
    }
    usort($out, fn($a, $b) => $a['g'] <=> $b['g']);
    return $out;
}

/** ovladač hodiny pro mobil/tablet vyučujícího (plátno se řídí podle něj) */
function admin_vyuka_remote(string $id): void
{
    require_admin();
    $l = Vyuka::lesson((int) $id);
    if (!$l) not_found();
    $run = Vyuka::activeRun((int) $l['id']);
    $frames = array_map(fn($f) => ['step' => $f['step'], 'sub' => $f['sub'], 'type' => $f['type'], 'part' => $f['part'], 'ptitle' => $f['ptitle'], 'pi' => $f['pi'], 'pn' => $f['pn'], 'parts' => $f['parts']], Vyuka::frames((int) $l['id'], false));
    view('vyuka/remote', ['title' => 'Ovladač · ' . $l['title'], 'site' => 'vyuka', 'noFooter' => true, 'noindex' => true, 'bodyClass' => 'vy-body vy-remote', 'l' => $l, 'run' => $run,
        'frames' => $frames, 'steps' => array_map(fn($s) => Vyuka::publicStep($s, true) + ['data' => $s['data']], array_values(array_filter(Vyuka::steps((int) $l['id']), fn($s) => $s['type'] !== 'slides')))]);
}

/** záložka „Otázky a odpovědi“: dotazy studentů – živě u běžící hodiny, jinak z vybrané proběhlé hodiny */
function admin_vyuka_qa(string $id): void
{
    require_admin();
    $l = Vyuka::lesson((int) $id);
    if (!$l) not_found();
    $runs = Db::all('SELECT r.id, r.started_at, r.ended_at, (SELECT COUNT(*) FROM vy_questions q WHERE q.run_id = r.id) n FROM vy_runs r WHERE r.lesson_id = ? ORDER BY r.id DESC', [$l['id']]);
    $active = Vyuka::activeRun((int) $l['id']);
    $rid = (int) ($_GET['beh'] ?? ($active['id'] ?? ($runs[0]['id'] ?? 0)));
    if (!in_array($rid, array_map('intval', array_column($runs, 'id')), true)) $rid = 0;
    aview('vyuka_qa', ['title' => 'Otázky · ' . $l['title'], 'nav' => 'vyuka', 'site' => 'vyuka', 'l' => $l, 'runs' => $runs, 'rid' => $rid, 'live' => $active && (int) $active['id'] === $rid,
        'qs' => $rid ? Vyuka::questions($rid, true) : [], 'shown' => $active && (int) $active['id'] === $rid ? (int) ($active['q_shown'] ?? 0) : 0]);
}

function admin_vyuka_results(string $id): void
{
    require_admin();
    $l = Vyuka::lesson((int) $id);
    if (!$l) not_found();
    $runs = Db::all('SELECT r.*, (SELECT COUNT(DISTINCT voter) FROM vy_responses x WHERE x.run_id = r.id) people, (SELECT COUNT(*) FROM vy_responses x WHERE x.run_id = r.id) answers FROM vy_runs r WHERE r.lesson_id = ? ORDER BY r.id DESC', [$l['id']]);
    $rid = (int) ($_GET['beh'] ?? ($runs[0]['id'] ?? 0));
    $items = [];
    if ($rid && in_array($rid, array_map('intval', array_column($runs, 'id')), true)) {
        foreach (Vyuka::steps((int) $l['id']) as $st) {
            if (!Vyuka::interactive($st['type'])) continue;
            $items[] = ['step' => Vyuka::publicStep($st, true) + ['data' => $st['data']], 'results' => Vyuka::results($st, $rid),
                'total' => (int) Db::val('SELECT COUNT(*) FROM vy_responses r JOIN vy_runs u ON u.id = r.run_id WHERE u.lesson_id = ? AND r.step_id = ?', [$l['id'], $st['id']]),
                'nicks' => array_values(array_filter(array_column(Db::all('SELECT nick FROM vy_responses WHERE run_id = ? AND step_id = ? ORDER BY created_at', [$rid, $st['id']]), 'nick')))];
        }
    }
    $qs = $rid ? Vyuka::questions($rid, true) : [];
    $boards = $rid ? Db::all('SELECT b.id, b.kind, s.data FROM collab_boards b JOIN vy_steps s ON s.id = b.step_id WHERE b.run_id = ? ORDER BY s.sort, b.id', [$rid]) : [];
    aview('vyuka_results', ['boards' => $boards, 'title' => 'Výsledky · ' . $l['title'], 'nav' => 'vyuka', 'site' => 'vyuka', 'l' => $l, 'runs' => $runs, 'rid' => $rid, 'items' => $items, 'qs' => $qs]);
}

function api_vyuka(?int $id, string $act, array $in): void
{
    if (!$id && $act === 'new') {
        $t = trim((string) ($in['title'] ?? '')) ?: 'Nová lekce';
        Db::q('UPDATE vy_lessons SET sort = sort + 1');
        $subj = (int) ($in['subject_id'] ?? 0);
        if ($subj && !Db::val('SELECT 1 FROM subjects WHERE id = ? AND deleted_at IS NULL', [$subj])) $subj = 0;
        $nid = Db::insert('vy_lessons', ['title' => mb_substr($t, 0, 200), 'sort' => 0, 'subject_id' => $subj ?: null]);
        Db::insert('vy_steps', ['lesson_id' => $nid, 'sort' => 0, 'type' => 'join', 'data' => json_encode(['title' => '', 'text' => ''], JSON_UNESCAPED_UNICODE)]);
        json_out(['ok' => true, 'id' => $nid, 'url' => url('admin/vyuka/' . $nid)]);
    }
    if (!$id && ($act === 'order' || $act === 'sort')) {
        foreach ((array) ($in['ids'] ?? []) as $i => $lid) Db::q('UPDATE vy_lessons SET sort = ? WHERE id = ?', [$i, (int) $lid]);
        json_out(['ok' => true]);
    }
    if (!$id && $act === 'settings') {
        $u = trim((string) ($in['vyuka_url'] ?? ''));
        if ($u !== '' && !preg_match('~^https?://[^\s]+$~i', $u)) throw new RuntimeException('Adresa musí začínat https://');
        set_setting('vyuka_url', rtrim($u, '/'));
        json_out(['ok' => true, 'join' => Vyuka::joinUrl()]);
    }
    $l = $id ? Vyuka::lesson($id) : null;
    if (!$l) json_out(['error' => 'Lekce neexistuje.'], 404);
    switch ($act) {
        case 'save':
            // celá lekce z editoru: název, poznámka a kroky (existující podle id, nové bez id)
            $row = ['title' => mb_substr(trim((string) ($in['title'] ?? '')) ?: 'Lekce', 0, 200), 'note' => mb_substr((string) ($in['note'] ?? ''), 0, 5000), 'updated_at' => date('Y-m-d H:i:s')];
            if (array_key_exists('res_ids', $in)) $row['res_ids'] = implode(',', array_slice(array_values(array_unique(array_filter(array_map('strval', (array) $in['res_ids']), fn($t) => (bool) preg_match('~^[mvl]\d{1,9}$~', $t)))), 0, 40)) ?: null;
            if (array_key_exists('pres_ids', $in)) $row['pres_ids'] = implode(',', array_slice(array_values(array_unique(array_filter(array_map('intval', (array) $in['pres_ids'])))), 0, 10)) ?: null;
            if (array_key_exists('subject_id', $in)) { $sj = (int) $in['subject_id']; $row['subject_id'] = $sj && Db::val('SELECT 1 FROM subjects WHERE id = ? AND deleted_at IS NULL', [$sj]) ? $sj : null; }
            Db::update('vy_lessons', $row, 'id = ?', [$id]);
            $keep = []; $ids = [];
            foreach (array_values((array) ($in['steps'] ?? [])) as $i => $s) {
                $type = (string) ($s['type'] ?? '');
                if (!isset(Vyuka::TYPES[$type])) continue;
                $data = json_encode(Vyuka::cleanData($type, (array) ($s['data'] ?? [])), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $sid = (int) ($s['id'] ?? 0);
                if ($sid && Db::val('SELECT 1 FROM vy_steps WHERE id = ? AND lesson_id = ?', [$sid, $id])) Db::update('vy_steps', ['sort' => $i, 'type' => $type, 'data' => $data], 'id = ?', [$sid]);
                else $sid = Db::insert('vy_steps', ['lesson_id' => $id, 'sort' => $i, 'type' => $type, 'data' => $data]);
                $keep[] = $sid; $ids[] = $sid;
            }
            if ($keep) Db::q('DELETE FROM vy_steps WHERE lesson_id = ? AND id NOT IN (' . implode(',', $keep) . ')', [$id]);
            else Db::q('DELETE FROM vy_steps WHERE lesson_id = ?', [$id]);
            if ($run = Vyuka::activeRun($id)) Vyuka::bump((int) $run['id']);
            json_out(['ok' => true, 'ids' => $ids]);
        case 'image':
            $path = Upload::storeImage($_FILES['file'] ?? [], 'vyuka/' . $id, 1400);
            json_out(['ok' => true, 'path' => $path]);
        case 'slides':
            // náhledy slajdů prezentace pro výběr
            $pid = (int) ($in['pres'] ?? $_GET['pres'] ?? 0);
            $p = Db::one('SELECT id, slide_w, slide_h FROM presentations WHERE id = ? AND deleted_at IS NULL', [$pid]);
            if (!$p) json_out(['error' => 'Prezentace neexistuje.'], 404);
            $rows = Db::all('SELECT id, data, plain_text FROM slides WHERE presentation_id = ? AND hidden = 0 ORDER BY sort, id', [$pid]);
            json_out(['w' => (int) $p['slide_w'], 'h' => (int) $p['slide_h'], 'slides' => array_map(fn($r) => ['id' => (int) $r['id'], 'data' => json_decode((string) $r['data'], true), 'text' => mb_substr((string) $r['plain_text'], 0, 80)], $rows)]);
        case 'ownslide':
            // vlastní slajd: vlastní (skrytá) prezentace lekce + nový slajd v ní
            $pid = (int) ($l['own_pres_id'] ?? 0);
            if (!$pid || !Db::val('SELECT 1 FROM presentations WHERE id = ? AND deleted_at IS NULL', [$pid])) {
                $pid = Db::insert('presentations', ['title' => '[Výuka] ' . $l['title'], 'slide_w' => 12192000, 'slide_h' => 6858000]);
                Upload::dir('pres/' . $pid);
                Db::update('vy_lessons', ['own_pres_id' => $pid], 'id = ?', [$id]);
            }
            $sort = (int) Db::val('SELECT COALESCE(MAX(sort), -1) + 1 FROM slides WHERE presentation_id = ?', [$pid]);
            $layout = in_array($in['layout'] ?? '', ['title', 'blank', 'section', 'question'], true) ? $in['layout'] : 'title';
            $sid = Db::insert('slides', ['presentation_id' => $pid, 'sort' => $sort, 'data' => json_encode(new_slide_data($layout), JSON_UNESCAPED_UNICODE), 'plain_text' => '']);
            if (function_exists('renumber_slides')) renumber_slides($pid);
            json_out(['ok' => true, 'pres' => $pid, 'slide' => $sid, 'edit' => url('admin/prezentace/' . $pid . '?slajd=' . $sid)]);
        case 'toggle':
            Db::update('vy_lessons', ['hidden' => empty($in['visible']) ? 1 : 0], 'id = ?', [$id]);
            json_out(['ok' => true]);
        case 'duplicate':
            // samostatná kopie lekce: kroky, obrázky i vlastní slajdy (úpravy kopie neovlivní originál); výsledky se nekopírují
            $title = trim((string) ($in['title'] ?? '')) ?: $l['title'] . ' (kopie)';
            Db::q('UPDATE vy_lessons SET sort = sort + 1 WHERE sort > ?', [(int) $l['sort']]);
            $nid = Db::insert('vy_lessons', ['title' => mb_substr($title, 0, 200), 'subject_id' => $l['subject_id'] ?? null, 'note' => $l['note'], 'qa' => (int) ($l['qa'] ?? 1), 'hidden' => 1, 'sort' => (int) $l['sort'] + 1]);
            // vlastní slajdy → nová prezentace s kopiemi slajdů
            $ownMap = [];
            if ($l['own_pres_id'] && ($op = Db::one('SELECT * FROM presentations WHERE id = ? AND deleted_at IS NULL', [$l['own_pres_id']]))) {
                $np = Db::insert('presentations', ['title' => '[Výuka] ' . mb_substr($title, 0, 180), 'slide_w' => $op['slide_w'], 'slide_h' => $op['slide_h']]);
                Upload::dir('pres/' . $np);
                foreach (Db::all('SELECT * FROM slides WHERE presentation_id = ? ORDER BY sort, id', [$op['id']]) as $k => $sr) $ownMap[(int) $sr['id']] = copy_slide($sr, $np, $k);
                Db::update('vy_lessons', ['own_pres_id' => $np], 'id = ?', [$nid]);
            }
            // obrázky aktivit do složky nové lekce
            $copyImg = function ($p) use ($id, $nid) {
                if (!is_string($p) || !str_starts_with($p, 'vyuka/' . $id . '/')) return $p;
                $np = 'vyuka/' . $nid . '/' . basename($p);
                if (is_file(STORAGE . '/' . $p) && !is_file(STORAGE . '/' . $np)) { Upload::dir('vyuka/' . $nid); copy(STORAGE . '/' . $p, STORAGE . '/' . $np); }
                return $np;
            };
            foreach (Db::all('SELECT * FROM vy_steps WHERE lesson_id = ? ORDER BY sort, id', [$id]) as $s) {
                $d = json_decode((string) $s['data'], true) ?: [];
                array_walk_recursive($d, function (&$v, $k) use ($copyImg) { if ($k === 'image') $v = $copyImg($v); });
                if ($s['type'] === 'slides' && $ownMap) {
                    $d = Vyuka::norm('slides', $d);
                    $newOwn = (int) Db::val('SELECT own_pres_id FROM vy_lessons WHERE id = ?', [$nid]);
                    foreach ($d['blocks'] as &$b) if ((int) $b['pres'] === (int) $l['own_pres_id']) {
                        $b['pres'] = $newOwn;
                        $b['slides'] = array_values(array_filter(array_map(fn($x) => $ownMap[(int) $x] ?? 0, (array) $b['slides'])));
                    }
                    unset($b);
                }
                Db::insert('vy_steps', ['lesson_id' => $nid, 'sort' => $s['sort'], 'type' => $s['type'], 'data' => json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
            json_out(['ok' => true, 'id' => $nid, 'url' => url('admin/vyuka/' . $nid)]);
        case 'delete':
            // vlastní slajdy lekce do koše (pokud je nepoužívá jiná lekce)
            if ($l['own_pres_id'] && !Db::val('SELECT 1 FROM vy_lessons WHERE own_pres_id = ? AND id <> ?', [$l['own_pres_id'], $id])) Db::q('UPDATE presentations SET deleted_at = NOW() WHERE id = ?', [$l['own_pres_id']]);
            Db::q('DELETE FROM vy_lessons WHERE id = ?', [$id]);
            Upload::rrmdir(STORAGE . '/vyuka/' . $id);
            json_out(['ok' => true]);
        // ── živá hodina
        case 'live':
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            $run = Vyuka::activeRun($id);
            if (!$run) json_out(['ended' => true]);
            $o = ['run' => (int) $run['id'], 'code' => $run['code'], 'step' => (int) $run['step_id'], 'sub' => (int) $run['sub'], 'phase' => $run['phase'], 'revealed' => (bool) $run['revealed'], 'show_results' => (bool) $run['show_results'], 'ver' => (int) $run['ver'], 'paused' => (bool) ($run['paused'] ?? 0), 'livep' => Vyuka::livePres($run)];
            $st = $run['step_id'] ? Vyuka::step((int) $run['step_id']) : null;
            if ($st && Vyuka::interactive($st['type'])) { $o['results'] = Vyuka::results($st, (int) $run['id']); if (Vyuka::liveResults($st)) $o['show_results'] = true; }
            $o['online'] = (int) Db::val('SELECT COUNT(DISTINCT voter) FROM vy_responses WHERE run_id = ?', [$run['id']]);
            $o['questions'] = Vyuka::questions((int) $run['id'], true);
            $o['q_shown'] = (int) ($run['q_shown'] ?? 0);
            json_out($o);
        case 'go':
            $run = Vyuka::activeRun($id);
            if (!$run) json_out(['error' => 'Hodina neběží.'], 409);
            $set = [];
            if (isset($in['step'])) {
                $st = Vyuka::step((int) $in['step']);
                if (!$st || $st['lesson_id'] !== $id) throw new RuntimeException('Krok neexistuje.');
                if ((int) $run['step_id'] !== $st['id']) $set += ['phase' => 'open', 'revealed' => 0, 'show_results' => Vyuka::interactive($st['type']) && Vyuka::liveResults($st) ? 1 : 0];
                $set['step_id'] = $st['id']; $set['sub'] = max(0, (int) ($in['sub'] ?? 0));
            }
            if (isset($in['phase'])) $set['phase'] = $in['phase'] === 'closed' ? 'closed' : 'open';
            if (isset($in['revealed'])) { $set['revealed'] = $in['revealed'] ? 1 : 0; if ($in['revealed']) { $set['phase'] = 'closed'; $set['show_results'] = 1; } }
            if (isset($in['show_results'])) $set['show_results'] = $in['show_results'] ? 1 : 0;
            Vyuka::bump((int) $run['id'], $set);
            json_out(['ok' => true]);
        case 'livep':
            // živá prezentace: {pres, i, st} = nastavit, {dir: ±1} = krok vpřed/vzad (ovladač), {off: 1} = ukončit
            $run = Vyuka::activeRun($id);
            if (!$run) json_out(['error' => 'Hodina neběží.'], 409);
            if (!empty($in['off'])) { Vyuka::bump((int) $run['id'], ['livep' => null]); json_out(['ok' => true, 'livep' => null]); }
            $cur = Vyuka::livePres($run);
            if (isset($in['dir'])) {
                if (!$cur) json_out(['error' => 'Živá prezentace neběží.'], 409);
                $lp = Vyuka::livePresMove($cur, (int) $in['dir']);
            } else {
                $pid = (int) ($in['pres'] ?? ($cur['pres'] ?? 0));
                if (!Db::val('SELECT 1 FROM presentations WHERE id = ? AND deleted_at IS NULL', [$pid])) json_out(['error' => 'Prezentace neexistuje.'], 404);
                $lp = ['pres' => $pid, 'i' => max(0, (int) ($in['i'] ?? 0)), 'st' => max(0, (int) ($in['st'] ?? 0))];
            }
            $val = $lp['pres'] . ':' . $lp['i'] . ':' . $lp['st'];
            if ($val !== (string) ($run['livep'] ?? '')) Vyuka::bump((int) $run['id'], ['livep' => $val]);
            json_out(['ok' => true, 'livep' => $lp]);
        case 'qset':
            // moderování dotazů: zobrazit na plátně / skrýt z plátna / zodpovězeno / skrýt před studenty / obnovit
            $q = Db::one('SELECT q.* FROM vy_questions q JOIN vy_runs r ON r.id = q.run_id WHERE q.id = ? AND r.lesson_id = ?', [(int) ($in['q'] ?? 0), $id]);
            if (!$q) json_out(['error' => 'Otázka neexistuje.'], 404);
            $run = Db::one('SELECT * FROM vy_runs WHERE id = ?', [$q['run_id']]);
            $a = (string) ($in['action'] ?? '');
            if (in_array($a, ['show', 'unshow'], true) && $run['ended_at']) json_out(['error' => 'Hodina už skončila.'], 409);
            if ($a === 'reply') {
                // textová odpověď vyučujícího – uvidí ji studenti u otázky; otázka se označí jako zodpovězená
                $t = trim(mb_substr((string) ($in['text'] ?? ''), 0, 3000));
                Db::update('vy_questions', ['answer' => $t !== '' ? $t : null, 'status' => $t !== '' ? 'answered' : $q['status']], 'id = ?', [$q['id']]);
                json_out(['ok' => true, 'questions' => Vyuka::questions((int) $run['id'], true)]);
            }
            if ($a === 'show') Db::update('vy_runs', ['q_shown' => $q['id']], 'id = ?', [$run['id']]);
            elseif ($a === 'unshow') Db::update('vy_runs', ['q_shown' => null], 'id = ?', [$run['id']]);
            elseif (in_array($a, ['answered', 'hidden', 'new'], true)) {
                Db::update('vy_questions', ['status' => $a], 'id = ?', [$q['id']]);
                if ($a !== 'new' && (int) $run['q_shown'] === (int) $q['id']) Db::update('vy_runs', ['q_shown' => null], 'id = ?', [$run['id']]);
            }
            json_out(['ok' => true, 'questions' => Vyuka::questions((int) $run['id'], true)]);
        case 'code':
            // vlastní kód lekce (platí pro všechny její hodiny)
            json_out(['ok' => true, 'code' => Vyuka::setLessonCode($id, (string) ($in['code'] ?? ''))]);
        case 'start':
            // spustit hodinu bez otevření promítání (např. ze seznamu lekcí nebo z ovladače)
            $run = Vyuka::startRun($id);
            json_out(['ok' => true, 'code' => $run['code']]);
        case 'pause':
            // pozastavení / pokračování hodiny – kód i stav zůstávají, studenti mezitím vidí „Hodina je pozastavená“
            $run = Vyuka::activeRun($id);
            if (!$run) json_out(['error' => 'Hodina neběží.'], 409);
            Vyuka::bump((int) $run['id'], ['paused' => empty($in['on']) ? 0 : 1]);
            json_out(['ok' => true]);
        case 'qlist':
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            $rid = (int) ($_GET['beh'] ?? 0);
            if (!Db::val('SELECT 1 FROM vy_runs WHERE id = ? AND lesson_id = ?', [$rid, $id])) json_out(['error' => 'Hodina neexistuje.'], 404);
            json_out(['questions' => Vyuka::questions($rid, true), 'shown' => (int) Db::val('SELECT q_shown FROM vy_runs WHERE id = ? AND ended_at IS NULL', [$rid])]);
        case 'qa':
            Db::update('vy_lessons', ['qa' => empty($in['on']) ? 0 : 1], 'id = ?', [$id]);
            json_out(['ok' => true]);
        case 'clear':
            $run = Vyuka::activeRun($id);
            if ($run && $run['step_id']) { Db::q('DELETE FROM vy_responses WHERE run_id = ? AND step_id = ?', [$run['id'], $run['step_id']]); Vyuka::bump((int) $run['id'], ['phase' => 'open', 'revealed' => 0]); }
            json_out(['ok' => true]);
        case 'nav':
            // krok dopředu / dozadu (ze seznamu lekcí) – plátno i mobily se přepnou
            $run = Vyuka::activeRun($id);
            if (!$run) json_out(['error' => 'Hodina neběží.'], 409);
            $frames = Vyuka::frames($id, false);
            $cur = 0; foreach ($frames as $i => $f) if ($f['step'] === (int) $run['step_id'] && $f['sub'] === (int) $run['sub']) { $cur = $i; break; }
            $to = max(0, min(count($frames) - 1, $cur + ((int) ($in['dir'] ?? 1) < 0 ? -1 : 1)));
            if (!isset($frames[$to])) json_out(['error' => 'Lekce nemá žádné kroky.'], 409);
            $f = $frames[$to]; $set = ['step_id' => $f['step'], 'sub' => $f['sub']];
            if ($f['step'] !== (int) $run['step_id']) { $st = Vyuka::step((int) $f['step']); $set += ['phase' => 'open', 'revealed' => 0, 'show_results' => $st && Vyuka::interactive($st['type']) && Vyuka::liveResults($st) ? 1 : 0]; }
            Vyuka::bump((int) $run['id'], $set);
            json_out(['ok' => true] + Vyuka::liveSummary(Db::one('SELECT * FROM vy_runs WHERE id = ?', [$run['id']])) + ['live' => true]);
        case 'status':
            // přehled běžící hodiny pro seznam lekcí
            $run = Vyuka::activeRun($id);
            json_out($run ? ['live' => true] + Vyuka::liveSummary($run) : ['live' => false]);
        case 'clearstep':
            // všechna sebraná data jedné aktivity (ze všech hodin)
            $sid = (int) ($in['step'] ?? 0);
            if (!Db::val('SELECT 1 FROM vy_steps WHERE id = ? AND lesson_id = ?', [$sid, $id])) throw new RuntimeException('Aktivita neexistuje.');
            $n = Db::q('DELETE r FROM vy_responses r JOIN vy_runs u ON u.id = r.run_id WHERE u.lesson_id = ? AND r.step_id = ?', [$id, $sid])->rowCount();
            if ($run = Vyuka::activeRun($id)) Vyuka::bump((int) $run['id']);
            json_out(['ok' => true, 'deleted' => $n]);
        case 'clearall':
            $n = Db::q('DELETE r FROM vy_responses r JOIN vy_runs u ON u.id = r.run_id WHERE u.lesson_id = ?', [$id])->rowCount();
            Db::q('DELETE FROM vy_runs WHERE lesson_id = ? AND ended_at IS NOT NULL', [$id]);
            Db::q('DELETE i FROM collab_items i JOIN collab_boards b ON b.id = i.board_id LEFT JOIN vy_runs u ON u.id = b.run_id WHERE b.run_id IS NOT NULL AND u.id IS NULL'); Db::q('DELETE b FROM collab_boards b LEFT JOIN vy_runs u ON u.id = b.run_id WHERE b.run_id IS NOT NULL AND u.id IS NULL');
            if ($run = Vyuka::activeRun($id)) Vyuka::bump((int) $run['id']);
            json_out(['ok' => true, 'deleted' => $n]);
        case 'delrun':
            Db::q('DELETE FROM vy_runs WHERE id = ? AND lesson_id = ?', [(int) ($in['run'] ?? 0), $id]);
            Db::q('DELETE i FROM collab_items i JOIN collab_boards b ON b.id = i.board_id LEFT JOIN vy_runs u ON u.id = b.run_id WHERE b.run_id IS NOT NULL AND u.id IS NULL'); Db::q('DELETE b FROM collab_boards b LEFT JOIN vy_runs u ON u.id = b.run_id WHERE b.run_id IS NOT NULL AND u.id IS NULL');
            json_out(['ok' => true]);
        case 'stop':
            Db::q('UPDATE vy_runs SET ended_at = NOW(), ver = ver + 1 WHERE lesson_id = ? AND ended_at IS NULL', [$id]);
            json_out(['ok' => true]);
    }
    json_out(['error' => 'Neznámá akce.'], 404);
}


// ─────────────── sdílená nástěnka postřehů a tabule (předměty i živá výuka) ───────────────

function api_collab_state(string $id): void
{
    json_out(Collab::state((int) $id, max(0, (int) ($_GET['since'] ?? 0))));
}

function api_collab_act(string $id, string $act): void
{
    json_out(Collab::act((int) $id, $act, json_in()));
}

/** tabule aktivity v právě běžící hodině (vznikne při prvním otevření) */
function api_collab_vy(string $code, string $stepId): void
{
    $run = Vyuka::runByCode($code);
    if (!$run) json_out(['error' => 'Hodina už skončila.'], 410);
    $st = Vyuka::step((int) $stepId);
    if (!$st || $st['lesson_id'] !== (int) $run['lesson_id'] || !in_array($st['type'], Collab::KINDS, true)) json_out(['error' => 'Aktivita neexistuje.'], 404);
    json_out(['id' => Collab::runBoard((int) $run['id'], (int) $st['id'], $st['type'])]);
}


/**
 * „Prezentovat živě“ ze seznamu prezentací předmětu: rychlá lekce (založí se jednou na prezentaci a předmět),
 * spuštěná hodina a rovnou živá prezentace od 1. slajdu – na plátně je u 1. slajdu QR kód pro připojení studentů.
 */
function admin_pres_live(string $id): void
{
    require_admin();
    $p = Db::one('SELECT id, title FROM presentations WHERE id = ? AND deleted_at IS NULL', [(int) $id]);
    if (!$p) not_found();
    $sid = (int) ($_GET['predmet'] ?? 0);
    if ($sid && !Db::val('SELECT 1 FROM subjects WHERE id = ? AND deleted_at IS NULL', [$sid])) $sid = 0;
    $title = '🔴 Živě: ' . preg_replace('~^\[Výuka\]\s*~u', '', (string) $p['title']);
    $lid = (int) Db::val('SELECT id FROM vy_lessons WHERE quick = 1 AND pres_ids = ? AND ' . ($sid ? 'subject_id = ' . $sid : 'subject_id IS NULL') . ' ORDER BY id DESC LIMIT 1', [(string) (int) $p['id']]);
    if (!$lid) {
        Db::q('UPDATE vy_lessons SET sort = sort + 1');
        $lid = Db::insert('vy_lessons', ['title' => mb_substr($title, 0, 200), 'sort' => 0, 'subject_id' => $sid ?: null, 'pres_ids' => (string) (int) $p['id'], 'quick' => 1, 'hidden' => 1]);
        Db::insert('vy_steps', ['lesson_id' => $lid, 'sort' => 0, 'type' => 'join', 'data' => json_encode(['title' => mb_substr($title, 0, 200), 'text' => ''], JSON_UNESCAPED_UNICODE)]);
    }
    $run = Vyuka::startRun($lid);
    $lp = Vyuka::livePres($run);
    $from = max(0, (int) ($_GET['od'] ?? 0)); // přepnutí do živého režimu uprostřed promítání: od aktuálního slajdu
    if (!$lp || $lp['pres'] !== (int) $p['id'] || isset($_GET['od'])) Vyuka::bump((int) $run['id'], ['livep' => (int) $p['id'] . ':' . $from . ':0']);
    $b = rtrim((string) setting('vyuka_url', ''), '/');
    // výuka může běžet na jiné adrese s vlastním přihlášením → předávací token, ať se nemusíte přihlašovat znovu
    header('Location: ' . ($b !== '' ? $b . '/admin/vyuka/' . $lid . '/promitat?sso=' . rawurlencode(sso_token()) : url('admin/vyuka/' . $lid . '/promitat')));
    exit;
}
