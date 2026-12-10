<?php
declare(strict_types=1);

function admin_api(string $path): void
{
    require_admin();
    $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $len > 0 && !$_POST && !$_FILES && str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart')) {
        json_out(['error' => 'Soubor (' . round($len / 1048576) . ' MB) je větší, než hosting povoluje (post_max_size = ' . ini_get('post_max_size') . ', upload_max_filesize = ' . ini_get('upload_max_filesize') . '). Zvyšte limit v nastavení PHP u hostingu, nebo prezentaci zmenšete (PowerPoint › Soubor › Komprimovat obrázky).'], 413);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_check();
    $in = json_in();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') register_shutdown_function(['Teams', 'sweepAll']); // nový/odkrytý obsah → oznámení do Teams
    try { Staging::materialize(); } catch (RuntimeException $e) { json_out(['error' => $e->getMessage()], 422); }
    $p = explode('/', trim($path, '/'));
    $id = isset($p[1]) && ctype_digit($p[1]) ? (int) $p[1] : null;
    $act = $id !== null ? ($p[2] ?? '') : ($p[1] ?? '');
    try {
        switch ($p[0]) {
            case 'pres': api_pres($id, $act, $in, $p); break;
            case 'slide': api_slide((int) $id, $act, $in); break;
            case 'share': api_share($id, $act, $in); break;
            case 'material': case 'video': case 'link': case 'keyword': api_simple($p[0], $id, $act, $in); break;
            case 'map': api_map($id, $act, $in); break;
            case 'test': api_test($id, $act, $in); break;
            case 'chat': api_admin_chat($p, $in); break;
            case 'subject': api_subject_admin($id, $act, $in); break;
            case 'voices': api_voices($p[1] ?? '', $in); break;
            case 'outcome': api_outcome($id, $act, $in); break;
            case 'lesson': api_lesson($id, $act, $in); break;
            case 'lessonitem': api_lesson_item($id, $act, $in); break;
            case 'vy': api_vyuka($id, $act, $in); break;
            case 'qa': api_admin_qa((int) $id, $act, $in); break;
            case 'rating': api_admin_rating((int) $id, $act, $in); break;
            case 'upload':
                if (($p[1] ?? '') === 'chunk') json_out(Staging::chunk($_POST));
                if (($p[1] ?? '') === 'ftp') json_out(['ok' => true, 'files' => Staging::ftpList(array_filter(explode(',', strtolower((string) ($_GET['ext'] ?? '')))))]);
                json_out(['error' => 'Neznámá akce.'], 404);
            default: json_out(['error' => 'Neznámá akce.'], 404);
        }
    } catch (RuntimeException $e) {
        json_out(['error' => $e->getMessage()], 422);
    }
}

function subject_text(int $sid, ?int $pid = null, bool $slideMarks = false): string
{
    $sql = 'SELECT sl.plain_text, sl.comment_text, p.title, sl.sort FROM slides sl JOIN presentations p ON p.id = sl.presentation_id JOIN subject_presentation sp ON sp.presentation_id = p.id WHERE sp.subject_id = ? AND sl.hidden = 0 AND p.deleted_at IS NULL';
    $par = [$sid];
    if ($pid) { $sql .= ' AND p.id = ?'; $par[] = $pid; }
    $out = []; $last = null; $n = 0;
    foreach (Db::all($sql . ' ORDER BY sp.sort, p.id, sl.sort', $par) as $r) {
        if ($r['title'] !== $last) { $out[] = "\n## " . $r['title']; $last = $r['title']; $n = 0; }
        $n++;
        $out[] = ($slideMarks ? "[S$n] " : '') . trim($r['plain_text'] . ' ' . $r['comment_text']);
    }
    return trim(implode("\n", $out));
}

/** Podklady pro AI: prezentace (základ), lekce, videa, materiály, odkazy, pojmy, dovednosti. */
function subject_ai_context(int $sid): string
{
    $s = Db::one('SELECT name, description FROM subjects WHERE id = ?', [$sid]) ?: [];
    $out = ['PŘEDMĚT: ' . ($s['name'] ?? '') . ($s['description'] ?? '' ? ' – ' . $s['description'] : '')];
    $pres = Db::all('SELECT p.id, p.title FROM subject_presentation sp JOIN presentations p ON p.id = sp.presentation_id AND p.deleted_at IS NULL WHERE sp.subject_id = ? ORDER BY sp.sort, p.id', [$sid]);
    $budget = max(4000, intdiv(45000, max(1, count($pres))));
    foreach ($pres as $i => $p) {
        $t = subject_text($sid, (int) $p['id']);
        $out[] = "\n## PREZENTACE " . ($i + 1) . ': ' . $p['title'] . "\n" . mb_substr(preg_replace("~\n## [^\n]*\n~", "\n", "\n" . $t), 0, $budget);
    }
    $ls = Db::all('SELECT title, intro FROM lessons WHERE subject_id = ? ORDER BY sort, id', [$sid]);
    if ($ls) $out[] = "\n## LEKCE\n" . implode("\n", array_map(fn($l) => '- ' . $l['title'] . ($l['intro'] ? ': ' . mb_substr(preg_replace('~\s+~u', ' ', $l['intro']), 0, 300) : ''), $ls));
    $v = Db::all('SELECT title, description, category FROM videos WHERE subject_id = ? ORDER BY sort, id', [$sid]);
    if ($v) $out[] = "\n## VIDEA\n" . implode("\n", array_map(fn($x) => '- ' . $x['title'] . ' (' . (VIDEO_CATS[$x['category']] ?? '') . ')' . ($x['description'] ? ': ' . mb_substr($x['description'], 0, 200) : ''), $v));
    $m = subject_materials($sid);
    if ($m) $out[] = "\n## MATERIÁLY\n" . implode("\n", array_map(fn($x) => '- ' . $x['title'] . ' [' . implode(', ', array_map(fn($c) => MATERIAL_CATS[$c], mat_cats($x))) . ']' . (!empty($x['description']) ? ': ' . mb_substr($x['description'], 0, 200) : ''), $m));
    $l = Db::all('SELECT title, url FROM links WHERE subject_id = ? ORDER BY sort, id', [$sid]);
    if ($l) $out[] = "\n## ODKAZY\n" . implode("\n", array_map(fn($x) => '- ' . $x['title'] . ' (' . $x['url'] . ')', $l));
    $k = Db::all('SELECT term FROM keywords WHERE subject_id = ?', [$sid]);
    if ($k) $out[] = "\n## KLÍČOVÉ POJMY\n" . implode(', ', array_column($k, 'term'));
    $o = Db::all('SELECT text FROM outcomes WHERE subject_id = ? ORDER BY sort, id', [$sid]);
    if ($o) $out[] = "\n## CO BY MĚL STUDENT UMĚT\n" . implode("\n", array_map(fn($x) => '- ' . $x['text'], $o));
    return trim(implode("\n", $out));
}

function map_next_sort(int $sid): int
{
    return (int) Db::val('SELECT COALESCE(MAX(sort), 0) + 1 FROM concept_maps WHERE ' . ($sid ? 'subject_id = ' . $sid : 'subject_id IS NULL'));
}

function next_sort(string $table, string $col, int $val): int
{
    return (int) Db::val("SELECT COALESCE(MAX(sort), 0) + 1 FROM `$table` WHERE `$col` = ?", [$val]);
}

// ─────────────── prezentace ───────────────

function convert_into(int $pid, string $file, int $afterSort = -1): array
{
    @set_time_limit(600);
    @ini_set('memory_limit', '512M');
    $conv = new Pptx($file, 'pres/' . $pid);
    $r = $conv->convert();
    $shift = count($r['slides']);
    if ($afterSort >= 0) Db::q('UPDATE slides SET sort = sort + ? WHERE presentation_id = ? AND sort > ?', [$shift, $pid, $afterSort]);
    $sort = $afterSort >= 0 ? $afterSort + 1 : next_sort('slides', 'presentation_id', $pid);
    foreach ($r['slides'] as $s) {
        Db::insert('slides', [
            'presentation_id' => $pid, 'sort' => $sort++, 'data' => json_encode($s['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'plain_text' => $s['text'], 'hidden' => $s['hidden'] ? 1 : 0, 'comment_text' => $s['notes'] !== '' ? $s['notes'] : null,
        ]);
    }
    renumber_slides($pid);
    return $r;
}

/** Kopie slajdu do (jiné) prezentace – zkopíruje i obrázky, videa, obrázek slajdu a případně namluvený výklad. */
function copy_slide(array $r, int $to, int $sort, bool $withAudio = true): int
{
    $from = (int) $r['presentation_id'];
    $data = json_decode((string) $r['data'], true) ?: [];
    $fallback = $r['image_fallback']; $audio = $withAudio ? $r['audio_file'] : null;
    if ($from !== $to) {
        $map = [];
        $copy = function (string $rel) use ($from, $to, &$map): string {
            if ($rel === '' || preg_match('~^(https?:|data:|//)~i', $rel) || str_contains($rel, '..')) return $rel;
            if (isset($map[$rel])) return $map[$rel];
            $srcF = STORAGE . '/pres/' . $from . '/' . $rel;
            if (!is_file($srcF)) return $map[$rel] = $rel;
            $dst = $rel; $dstF = STORAGE . '/pres/' . $to . '/' . $dst;
            if (is_file($dstF) && md5_file($dstF) !== md5_file($srcF)) {
                $dst = (dirname($rel) !== '.' ? dirname($rel) . '/' : '') . 'k' . bin2hex(random_bytes(4)) . '-' . basename($rel);
                $dstF = STORAGE . '/pres/' . $to . '/' . $dst;
            }
            if (!is_file($dstF)) { Upload::dir(dirname('pres/' . $to . '/' . $dst)); copy($srcF, $dstF); }
            return $map[$rel] = $dst;
        };
        $walk = function (&$node) use (&$walk, $copy) {
            if (!is_array($node)) return;
            foreach ($node as $k => &$v) {
                if (is_string($v) && in_array($k, ['src', 'fillImage', 'image', 'poster'], true)) $v = $copy($v);
                elseif (is_array($v)) $walk($v);
            }
        };
        $walk($data);
        $full = function (?string $rel, string $sub) use ($from, $to): ?string {
            if (!$rel || !str_starts_with($rel, 'pres/' . $from . '/') || !is_file(STORAGE . '/' . $rel)) return $rel && str_starts_with($rel, 'pres/' . $from . '/') ? null : $rel;
            $dst = 'pres/' . $to . '/' . $sub . '/' . bin2hex(random_bytes(6)) . '.' . pathinfo($rel, PATHINFO_EXTENSION);
            Upload::dir('pres/' . $to . '/' . $sub);
            copy(STORAGE . '/' . $rel, STORAGE . '/' . $dst);
            return $dst;
        };
        $fallback = $full($fallback, 'fallback');
        $audio = $full($audio, 'audio');
    } elseif ($audio) { // ve stejné prezentaci – vlastní kopie zvuku, ať smazání jednoho slajdu nesmaže zvuk druhého
        $dst = 'pres/' . $from . '/audio/' . bin2hex(random_bytes(6)) . '.' . pathinfo($audio, PATHINFO_EXTENSION);
        if (is_file(STORAGE . '/' . $audio)) { Upload::dir('pres/' . $from . '/audio'); copy(STORAGE . '/' . $audio, STORAGE . '/' . $dst); $audio = $dst; } else $audio = null;
    }
    return Db::insert('slides', [
        'presentation_id' => $to, 'sort' => $sort, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'plain_text' => $r['plain_text'], 'comment_text' => $r['comment_text'], 'hidden' => (int) $r['hidden'],
        'image_fallback' => $fallback, 'use_fallback' => $fallback ? (int) $r['use_fallback'] : 0,
        'audio_file' => $audio, 'audio_hash' => $audio ? $r['audio_hash'] : null, 'audio_timing' => $audio ? $r['audio_timing'] : null,
    ]);
}

/** Spáruje slajdy z nového převodu PPTX se slajdy prezentace (podle textu, jinak podle pořadí). @return array<int,array> index převodu => řádek slajdu */
function match_conv_slides(array $convSlides, int $pid): array
{
    $mine = Db::all('SELECT id, sort, data, plain_text FROM slides WHERE presentation_id = ? ORDER BY sort, id', [$pid]);
    $norm = fn($t) => mb_strtolower(preg_replace('~\s+~u', ' ', trim((string) $t)));
    // otisk obrázků: názvy souborů vznikají z obsahu, takže stejný obrázek má v obou převodech stejné jméno (bez přípony)
    $imgs = function (array $data): array {
        $o = [];
        foreach ((array) ($data['elements'] ?? []) as $e) if (is_array($e) && !empty($e['src']) && empty($e['layer'])) $o[pathinfo((string) $e['src'], PATHINFO_FILENAME)] = 1;
        return $o;
    };
    $mineImgs = []; foreach ($mine as $i => $m) $mineImgs[$i] = $imgs(json_decode((string) $m['data'], true) ?: []);
    $used = []; $out = [];
    foreach ($convSlides as $k => $cs) {
        $txt = $norm($cs['text'] ?? ''); $txt2 = $norm(plain_from_data($cs['data']));
        $ci = $imgs($cs['data']);
        $best = null; $bestScore = 0;
        foreach ($mine as $i => $m) {
            if (isset($used[$m['id']])) continue;
            $mt = $norm($m['plain_text']);
            $score = 0;
            if ($txt . $txt2 !== '' && in_array($mt, [$txt, $txt2], true)) $score += 10;
            elseif ($txt !== '' && $mt !== '' && similar_text($txt, $mt) > 0.7 * max(mb_strlen($txt), mb_strlen($mt))) $score += 6;
            elseif ($txt . $txt2 === '' && $mt === '') $score += 1;
            if ($ci && $mineImgs[$i]) $score += 8 * count(array_intersect_key($ci, $mineImgs[$i])) / max(count($ci), count($mineImgs[$i]));
            if ($score > $bestScore) { $bestScore = $score; $best = $i; }
        }
        if ($best !== null && $bestScore >= 5) { $used[$mine[$best]['id']] = true; $out[$k] = $mine[$best]; }
    }
    return $out;
}

function renumber_slides(int $pid): void
{
    $i = 0;
    foreach (Db::all('SELECT id FROM slides WHERE presentation_id = ? ORDER BY sort, id', [$pid]) as $r) Db::q('UPDATE slides SET sort = ? WHERE id = ?', [$i++, $r['id']]);
}

function api_pres(?int $id, string $act, array $in, array $p): void
{
    if ($id === null && $act === 'upload') {
        $sid = (int) ($_POST['subject_id'] ?? 0);
        $f = $_FILES['file'] ?? null;
        if (!$f || ($err = Upload::error($f))) throw new RuntimeException($err ?? 'Chybí soubor.');
        $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
        if ($ext === 'ppt') throw new RuntimeException('Starý formát .ppt neumíme převést. V PowerPointu ho uložte jako .pptx.');
        if ($ext !== 'pptx') throw new RuntimeException('Nahrajte soubor PowerPoint (.pptx).');
        $title = trim((string) ($_POST['title'] ?? '')) ?: preg_replace('~^\d+[_ -]*~', '', str_replace('_', ' ', pathinfo((string) $f['name'], PATHINFO_FILENAME)));
        $pid = Db::insert('presentations', ['title' => mb_substr($title, 0, 200)]);
        $src = Upload::dir('pres/' . $pid . '/src') . '/zdroj.pptx';
        move_uploaded_file($f['tmp_name'], $src) || rename($f['tmp_name'], $src);
        try { $r = convert_into($pid, $src); }
        catch (Throwable $e) { Db::q('DELETE FROM presentations WHERE id = ?', [$pid]); Upload::rrmdir(STORAGE . '/pres/' . $pid); throw new RuntimeException('Převod se nepodařil: ' . $e->getMessage()); }
        $hasTr = (bool) array_filter((array) $r['slides'], fn($x) => !empty($x['data']['trans']));
        Db::update('presentations', ['slide_w' => $r['w'], 'slide_h' => $r['h'], 'source_file' => 'pres/' . $pid . '/src/zdroj.pptx'] + ($hasTr ? ['transition' => 'auto'] : []), 'id = ?', [$pid]);
        if ($sid) Db::insert('subject_presentation', ['subject_id' => $sid, 'presentation_id' => $pid, 'sort' => next_sort('subject_presentation', 'subject_id', $sid)]);
        json_out(['ok' => true, 'id' => $pid, 'slides' => count($r['slides']), 'warnings' => $r['warnings']]);
    }
    if ($id === null && $act === 'sort') {
        foreach ((array) ($in['ids'] ?? []) as $i => $pid) Db::q('UPDATE subject_presentation SET sort = ? WHERE subject_id = ? AND presentation_id = ?', [$i, (int) $in['subject_id'], (int) $pid]);
        json_out(['ok' => true]);
    }
    $pres = Db::one('SELECT * FROM presentations WHERE id = ?', [(int) $id]);
    if (!$pres) json_out(['error' => 'Prezentace neexistuje.'], 404);
    switch ($act) {
        case 'meta':
            $row = ['title' => mb_substr(trim((string) ($in['title'] ?? $pres['title'])), 0, 200) ?: $pres['title']];
            if (array_key_exists('description', $in)) $row['description'] = trim((string) $in['description']);
            if (array_key_exists('transition', $in)) $row['transition'] = in_array($in['transition'], ['fade', 'slide', 'cover', 'wipe', 'zoom', 'flip', 'auto'], true) ? $in['transition'] : null;
            Db::update('presentations', $row, 'id = ?', [$id]);
            json_out(['ok' => true]);
        case 'delete':
            Db::q('UPDATE presentations SET deleted_at = NOW() WHERE id = ?', [$id]);
            json_out(['ok' => true]);
        case 'restore':
            Db::q('UPDATE presentations SET deleted_at = NULL WHERE id = ?', [$id]);
            json_out(['ok' => true]);
        case 'cover': // slajd, který slouží jako náhled prezentace
            $sl = (int) ($in['slide_id'] ?? 0);
            if ($sl && !Db::val('SELECT 1 FROM slides WHERE id = ? AND presentation_id = ?', [$sl, $id])) throw new RuntimeException('Slajd nepatří k této prezentaci.');
            Db::update('presentations', ['cover_slide_id' => $sl ?: null], 'id = ?', [$id]);
            json_out(['ok' => true]);
        case 'visibility': // zobrazení prezentace v daném předmětu
            $sid = (int) ($in['subject_id'] ?? 0);
            $row = [];
            if (array_key_exists('hidden', $in)) $row['hidden'] = !empty($in['hidden']) && $in['hidden'] !== '0' ? 1 : 0;
            if (array_key_exists('visible_from', $in)) $row['visible_from'] = vis_date((string) $in['visible_from']);
            if ($row) Db::q('UPDATE subject_presentation SET ' . implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($row))) . ' WHERE subject_id = ? AND presentation_id = ?', array_merge(array_values($row), [$sid, $id]));
            json_out(['ok' => true]);
        case 'attach':
            Db::q('INSERT IGNORE INTO subject_presentation (subject_id, presentation_id, sort) VALUES (?, ?, ?)', [(int) $in['subject_id'], $id, next_sort('subject_presentation', 'subject_id', (int) $in['subject_id'])]);
            json_out(['ok' => true]);
        case 'detach':
            Db::q('DELETE FROM subject_presentation WHERE subject_id = ? AND presentation_id = ?', [(int) $in['subject_id'], $id]);
            json_out(['ok' => true]);
        case 'import':
            // vložení slajdů z dalšího PPTX za zvolený slajd
            $f = $_FILES['file'] ?? null;
            if (!$f || ($err = Upload::error($f))) throw new RuntimeException($err ?? 'Chybí soubor.');
            if (strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)) !== 'pptx') throw new RuntimeException('Nahrajte soubor .pptx.');
            $after = (int) ($_POST['after_sort'] ?? -1);
            $tmp = Upload::dir('pres/' . $id . '/src') . '/import-' . time() . '.pptx';
            move_uploaded_file($f['tmp_name'], $tmp) || rename($f['tmp_name'], $tmp);
            $r = convert_into((int) $id, $tmp, $after);
            @unlink($tmp);
            json_out(['ok' => true, 'slides' => count($r['slides']), 'warnings' => $r['warnings']]);
        case 'fallbacks':
            // věrný vzhled: obrázky stránek (např. export z Canvy – ZIP s JPG/PNG, nebo jednotlivé obrázky) se přiřadí slajdům v pořadí
            @set_time_limit(600);
            $f = $_FILES['file'] ?? null;
            if (!$f || ($err = Upload::error($f))) throw new RuntimeException($err ?? 'Chybí soubor.');
            $start = max(0, (int) ($_POST['start'] ?? 0));
            $fx = ($_POST['mode'] ?? '') === 'fx'; // jen doplnit ztracené efekty (pozadí textu), slajdy zůstanou upravitelné
            $all = Db::all('SELECT id, image_fallback, data FROM slides WHERE presentation_id = ? ORDER BY sort, id', [$id]);
            $imgs = [];
            $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
            if ($ext === 'zip') {
                $z = new ZipArchive();
                if ($z->open($f['tmp_name']) !== true) throw new RuntimeException('ZIP se nepodařilo otevřít.');
                $names = [];
                for ($i = 0; $i < $z->numFiles; $i++) { $n = (string) $z->getNameIndex($i); if (!str_starts_with(basename($n), '.') && !str_contains($n, '__MACOSX') && preg_match('~\.(jpe?g|png|webp)$~i', $n)) $names[] = $n; }
                natcasesort($names);
                foreach ($names as $n) $imgs[] = fn() => (string) $z->getFromName($n);
            } elseif (preg_match('~^(jpe?g|png|webp)$~', $ext)) {
                $tmp = $f['tmp_name']; $imgs[] = fn() => (string) file_get_contents($tmp);
            } else throw new RuntimeException('Nahrajte ZIP s obrázky stránek nebo obrázek JPG/PNG.');
            if (!$imgs) throw new RuntimeException('V ZIPu nejsou žádné obrázky JPG/PNG.');
            $done = 0; $fxFound = 0; $fxSlides = 0;
            foreach ($imgs as $k => $get) {
                $sl = $all[$start + $k] ?? null;
                if (!$sl) break;
                $bin = $get();
                $rel = Upload::saveImageData($bin, 'pres/' . $id . '/fallback', 2400);
                Upload::delete($sl['image_fallback']);
                $row = ['image_fallback' => $rel, 'use_fallback' => $fx ? 0 : 1];
                if ($fx) {
                    $r = TextFx::detect(json_decode((string) $sl['data'], true) ?: [], $bin, (int) $pres['slide_w'], (int) $pres['slide_h']);
                    if ($r['found']) { $row['data'] = json_encode($r['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); $fxFound += $r['found']; $fxSlides++; }
                }
                Db::update('slides', $row, 'id = ?', [$sl['id']]);
                $done++;
                unset($bin);
            }
            $warn = [];
            if ($start === 0 && $ext === 'zip' && count($imgs) !== count($all)) $warn[] = 'Počet obrázků (' . count($imgs) . ') nesedí s počtem slajdů (' . count($all) . ') – zkontrolujte pořadí.';
            json_out(['ok' => true, 'done' => $done, 'images' => count($imgs), 'slides' => count($all), 'fx' => $fxFound, 'fxSlides' => $fxSlides, 'warnings' => $warn]);
        case 'fallback-all':
            Db::q('UPDATE slides SET use_fallback = ? WHERE presentation_id = ? AND image_fallback IS NOT NULL', [!empty($in['on']) ? 1 : 0, $id]);
            json_out(['ok' => true]);
        case 'reconvert':
            if (!$pres['source_file'] || !is_file(STORAGE . '/' . $pres['source_file'])) throw new RuntimeException('Původní soubor PPTX už není k dispozici.');
            $old = Db::all('SELECT sort, comment_text, audio_file, audio_hash, audio_timing FROM slides WHERE presentation_id = ? ORDER BY sort', [$id]);
            Db::q('DELETE FROM slides WHERE presentation_id = ?', [$id]);
            $r = convert_into((int) $id, STORAGE . '/' . $pres['source_file']);
            // komentáře a audio zachováme podle pořadí
            foreach (Db::all('SELECT id, sort FROM slides WHERE presentation_id = ? ORDER BY sort', [$id]) as $i => $sl) if (isset($old[$i])) Db::update('slides', ['comment_text' => $old[$i]['comment_text'], 'audio_file' => $old[$i]['audio_file'], 'audio_hash' => $old[$i]['audio_hash'], 'audio_timing' => $old[$i]['audio_timing']], 'id = ?', [$sl['id']]);
            json_out(['ok' => true, 'slides' => count($r['slides']), 'warnings' => $r['warnings']]);
        case 'relines':
        case 'regifs':
        case 'repair':
            // z původního PPTX doplní, co starší převod nezvládl – čáry/šipky, animované GIFy a průhlednost obrázků; ruční úpravy zůstanou
            if (!$pres['source_file'] || !is_file(STORAGE . '/' . $pres['source_file'])) throw new RuntimeException('Původní soubor PPTX už není k dispozici – opravte slajdy ručně v editoru.');
            @set_time_limit(900); @ini_set('memory_limit', '512M');
            $tmpRel = 'tmp/fix-' . $id . '-' . bin2hex(random_bytes(4));
            $added = 0; $touched = 0; $gifs = 0;
            try {
                $conv = (new Pptx(STORAGE . '/' . $pres['source_file'], $tmpRel))->convert();
                $isLine = fn(array $e) => preg_match('~^(line|straightConnector1|bentConnector\d|curvedConnector\d)$~', (string) ($e['geom'] ?? '')) || (($e['type'] ?? '') === 'shape' && (($e['w'] ?? 1) == 0 || ($e['h'] ?? 1) == 0) && !empty($e['line']));
                $near = fn(array $a, array $b) => abs(($a['x'] ?? 0) - ($b['x'] ?? 0)) < 0.6 && abs(($a['y'] ?? 0) - ($b['y'] ?? 0)) < 0.6 && abs(($a['w'] ?? 0) - ($b['w'] ?? 0)) < 0.6 && abs(($a['h'] ?? 0) - ($b['h'] ?? 0)) < 0.6;
                foreach (match_conv_slides($conv['slides'], (int) $id) as $k => $target) {
                    $cs = $conv['slides'][$k];
                    $d = json_decode((string) $target['data'], true) ?: [];
                    $d['elements'] = $d['elements'] ?? [];
                    $n = 0;
                    if ($act === 'repair' && !empty($cs['data']['trans']) && empty($d['trans'])) { $d['trans'] = $cs['data']['trans']; $n++; $hasTr = true; }
                    foreach ((array) ($cs['data']['elements'] ?? []) as $ce) {
                        if (!is_array($ce) || !empty($ce['layer'])) continue;
                        if ($act !== 'regifs' && $isLine($ce)) {
                            $dup = false;
                            foreach ($d['elements'] as $e) if (is_array($e) && $isLine($e) && $near($e, $ce)) { $dup = true; break; }
                            if (!$dup) { $d['elements'][] = $ce; $n++; $added++; }
                        }
                        if ($act !== 'relines' && in_array($ce['type'] ?? '', ['audio', 'video'], true) && !empty($ce['src'])) {
                            // zvuk/video, které starší převod nahradil jen obrázkem
                            $done = false;
                            foreach ($d['elements'] as $e) if (is_array($e) && ($e['type'] ?? '') === $ce['type'] && $near($e, $ce)) { $done = true; break; }
                            if (!$done) {
                                foreach (array_filter([$ce['src'], $ce['poster'] ?? null]) as $f) {
                                    if (preg_match('~^https?://~i', $f)) continue;
                                    $from = STORAGE . '/' . $tmpRel . '/' . $f; $to = STORAGE . '/pres/' . $id . '/' . $f;
                                    if (is_file($from) && !is_file($to)) copy($from, $to);
                                }
                                $replaced = false;
                                foreach ($d['elements'] as $ix => $e) if (is_array($e) && ($e['type'] ?? '') === 'image' && $near($e, $ce)) { $d['elements'][$ix] = $ce; $replaced = true; break; }
                                if (!$replaced) $d['elements'][] = $ce;
                                $n++; $added++;
                            }
                            continue;
                        }
                        if ($act === 'repair' && ($ce['type'] ?? '') === 'shape' && !empty($ce['fillImage'])) {
                            // tvar vyplněný obrázkem (např. SVG ikona), který starší převod vynechal
                            $have = false;
                            foreach ($d['elements'] as $e) if (is_array($e) && in_array($e['type'] ?? '', ['shape', 'image'], true) && $near($e, $ce)) { $have = true; break; }
                            if (!$have) {
                                $from = STORAGE . '/' . $tmpRel . '/' . $ce['fillImage']; $to = STORAGE . '/pres/' . $id . '/' . $ce['fillImage'];
                                if (is_file($from)) { if (!is_file($to)) copy($from, $to); $d['elements'][] = $ce; $n++; $added++; }
                            }
                            continue;
                        }
                        if ($act === 'repair' && in_array($ce['type'] ?? '', ['text', 'shape'], true) && (!empty($ce['path']) || !empty($ce['paras']))) {
                            // vlastní tvary (custGeom) a řádkování „přesně v bodech“, které starší převod neznal
                            foreach ($d['elements'] as &$e) {
                                if (!is_array($e) || ($e['type'] ?? '') !== $ce['type'] || !$near($e, $ce)) continue;
                                $chg = false;
                                if (!empty($ce['path']) && empty($e['path'])) { $e['path'] = $ce['path']; $e['geom'] = 'cust'; $chg = true; }
                                // řezy písma (např. „Encode Sans Black“): z PPTX doplnit, kde běh písmo nemá, nebo má jen rodinu bez řezu
                                // (ručně zvolené jiné písmo ani tloušťku z editoru nepřepisujeme)
                                $fixFont = function (array &$run, string $orig) use (&$chg): void {
                                    if ($orig === '' || isset($run['w'])) return;
                                    $cur = (string) ($run['font'] ?? '');
                                    if ($cur === $orig) return;
                                    if ($cur === '' || stripos($orig, $cur . ' ') === 0) { $run['font'] = $orig; $chg = true; }
                                };
                                $origFonts = [];
                                foreach ((array) ($ce['paras'] ?? []) as $cp) foreach ((array) ($cp['runs'] ?? []) as $crun) if (!empty($crun['font'])) $origFonts[(string) $crun['font']] = 1;
                                if (!empty($ce['paras']) && !empty($e['paras'])) {
                                    $sameShape = count($ce['paras']) === count($e['paras']);
                                    foreach ($e['paras'] as $pi => &$ep) {
                                        $cr = $sameShape ? (array) ($ce['paras'][$pi]['runs'] ?? []) : [];
                                        foreach ($ep['runs'] as $ri => &$er0) {
                                            if (!is_array($er0) || ($er0['t'] ?? '') === "\n") continue;
                                            if ($cr && count($cr) === count($ep['runs']) && !empty($cr[$ri]['font'])) $fixFont($er0, (string) $cr[$ri]['font']);
                                            elseif (count($origFonts) === 1) $fixFont($er0, (string) array_key_first($origFonts)); // jedno písmo v celém poli
                                        }
                                        unset($er0);
                                    }
                                    unset($ep);
                                }
                                if (!empty($ce['paras']) && !empty($e['paras']) && count($ce['paras']) === count($e['paras'])) {
                                    foreach ($ce['paras'] as $pi => $cp) {
                                        foreach (['linePt', 'spAfter'] as $k) if (!empty($cp[$k]) && empty($e['paras'][$pi][$k])) { $e['paras'][$pi][$k] = $cp[$k]; if ($k === 'linePt') unset($e['paras'][$pi]['lineH']); $chg = true; }
                                        // proložení písma (Canva) – po bězích, když sedí jejich počet
                                        $cr = (array) ($cp['runs'] ?? []); $er = (array) ($e['paras'][$pi]['runs'] ?? []);
                                        if ($cr && count($cr) === count($er)) foreach ($cr as $ri => $crun) if (!empty($crun['spc']) && !isset($er[$ri]['spc'])) { $e['paras'][$pi]['runs'][$ri]['spc'] = $crun['spc']; $chg = true; }
                                    }
                                }
                                if ($chg) { $n++; $added++; }
                                break;
                            }
                            unset($e);
                            continue;
                        }
                        if ($act !== 'relines' && ($ce['type'] ?? '') === 'image' && !empty($ce['src'])) {
                            foreach ($d['elements'] as &$e) {
                                if (!is_array($e) || ($e['type'] ?? '') !== 'image' || !$near($e, $ce)) continue;
                                $chg = false;
                                if (($e['src'] ?? '') !== $ce['src'] && (str_ends_with($ce['src'], '.gif') || pathinfo((string) ($e['src'] ?? ''), PATHINFO_FILENAME) !== pathinfo($ce['src'], PATHINFO_FILENAME))) {
                                    $from = STORAGE . '/' . $tmpRel . '/' . $ce['src']; $to = STORAGE . '/pres/' . $id . '/' . $ce['src'];
                                    if (is_file($from)) { if (!is_file($to)) copy($from, $to); $e['src'] = $ce['src']; $chg = true; if (str_ends_with($ce['src'], '.gif')) $gifs++; }
                                }
                                if (isset($ce['opacity']) && ($e['opacity'] ?? null) !== $ce['opacity']) { $e['opacity'] = $ce['opacity']; $chg = true; }
                                if (($ce['blend'] ?? null) !== ($e['blend'] ?? null) && str_ends_with((string) $e['src'], '.gif')) { if (!empty($ce['blend'])) $e['blend'] = $ce['blend']; else unset($e['blend']); $chg = true; }
                                if ($chg) { $n++; $added++; }
                                break;
                            }
                            unset($e);
                        }
                    }
                    if ($n) { Db::update('slides', ['data' => json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)], 'id = ?', [$target['id']]); $touched++; }
                }
            } finally { Upload::rrmdir(STORAGE . '/' . $tmpRel); }
            if (!empty($hasTr) && empty($pres['transition'])) Db::update('presentations', ['transition' => 'auto'], 'id = ?', [$id]);
            json_out(['ok' => true, 'added' => $added, 'slides' => $touched, 'gifs' => $gifs]);
        case 'order':
            foreach ((array) ($in['ids'] ?? []) as $i => $sid) Db::q('UPDATE slides SET sort = ? WHERE id = ? AND presentation_id = ?', [$i, (int) $sid, $id]);
            json_out(['ok' => true]);
        case 'insert':
            // nový slajd mezi existující: za slajd s daným pořadím (-1 = na začátek)
            $after = (int) ($in['after_sort'] ?? -1);
            Db::q('UPDATE slides SET sort = sort + 1 WHERE presentation_id = ? AND sort > ?', [$id, $after]);
            $layout = (string) ($in['layout'] ?? 'title');
            $data = new_slide_data($layout);
            $nid = Db::insert('slides', ['presentation_id' => $id, 'sort' => $after + 1, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'plain_text' => '']);
            renumber_slides((int) $id);
            json_out(['ok' => true, 'slide' => slide_row((int) $nid)]);
        case 'paste':
            // vložení zkopírovaných slajdů (i z jiné prezentace) za slajd s daným pořadím; -1 = na začátek
            $after = (int) ($in['after_sort'] ?? -1);
            $src = array_values(array_filter(array_map('intval', (array) ($in['ids'] ?? []))));
            if (!$src || count($src) > 200) throw new RuntimeException('Schránka je prázdná.');
            $rows = [];
            foreach ($src as $sidx) { $r = Db::one('SELECT sl.* FROM slides sl JOIN presentations p ON p.id = sl.presentation_id AND p.deleted_at IS NULL WHERE sl.id = ?', [$sidx]); if ($r) $rows[] = $r; }
            if (!$rows) throw new RuntimeException('Zkopírované slajdy už neexistují (byly smazány).');
            Db::q('UPDATE slides SET sort = sort + ? WHERE presentation_id = ? AND sort > ?', [count($rows), $id, $after]);
            $out = [];
            foreach ($rows as $k => $r) $out[] = copy_slide($r, (int) $id, $after + 1 + $k, !array_key_exists('with_audio', $in) || !empty($in['with_audio']));
            renumber_slides((int) $id);
            json_out(['ok' => true, 'slides' => array_map('slide_row', $out)]);
        case 'pdf':
            $file = Upload::store($_FILES['file'] ?? [], 'pres/' . $id . '/src', Upload::PDF);
            Upload::delete($pres['pdf_file']);
            Db::q('UPDATE presentations SET pdf_file = ? WHERE id = ?', [$file, $id]);
            json_out(['ok' => true, 'file' => media_url($file)]);
        case 'slides':
            json_out(['slides' => array_map(fn($r) => slide_row((int) $r['id']), Db::all('SELECT id FROM slides WHERE presentation_id = ? ORDER BY sort, id', [$id]))]);
    }
    json_out(['error' => 'Neznámá akce.'], 404);
}

function new_slide_data(string $layout): array
{
    $t = fn($text, $size, $b, $y, $h, $align = 'left') => ['type' => 'text', 'x' => 6, 'y' => $y, 'w' => 88, 'h' => $h, 'anchor' => 't', 'pad' => [0.75, 0.67, 0.75, 0.67],
        'paras' => [['runs' => [['t' => $text, 'size' => $size, 'b' => $b, 'color' => '#0F2747']]] + ($align !== 'left' ? ['align' => $align] : [])]];
    if ($layout === 'blank') return ['bg' => ['color' => '#FFFFFF'], 'elements' => []];
    if ($layout === 'section') return ['bg' => ['color' => '#0F2747'], 'elements' => [['type' => 'text', 'x' => 8, 'y' => 35, 'w' => 84, 'h' => 30, 'anchor' => 'ctr', 'pad' => [0.75, 0.67, 0.75, 0.67], 'paras' => [['align' => 'center', 'runs' => [['t' => 'Název části', 'size' => 44, 'b' => true, 'color' => '#FFFFFF']]]]]]];
    if ($layout === 'question') return ['bg' => ['color' => '#FFF1CC'], 'elements' => [
        $t('Otázka k zamyšlení', 18, true, 10, 10),
        ['type' => 'text', 'x' => 6, 'y' => 25, 'w' => 88, 'h' => 40, 'anchor' => 'ctr', 'pad' => [0.75, 0.67, 0.75, 0.67], 'paras' => [['align' => 'center', 'runs' => [['t' => 'Napište otázku pro studenty', 'size' => 36, 'b' => true, 'color' => '#0F2747']]]]],
        ['type' => 'text', 'x' => 15, 'y' => 70, 'w' => 70, 'h' => 18, 'anchor' => 'ctr', 'fill' => '#FFFFFF', 'pad' => [1, 1, 1, 1], 'reveal' => true, 'paras' => [['align' => 'center', 'runs' => [['t' => 'Odpověď (zobrazí se po kliknutí)', 'size' => 22, 'color' => '#0F2747']]]]],
    ]];
    return ['bg' => ['color' => '#FFFFFF'], 'elements' => [
        $t('Nadpis slajdu', 40, true, 6, 16),
        ['type' => 'text', 'x' => 6, 'y' => 26, 'w' => 88, 'h' => 64, 'anchor' => 't', 'pad' => [0.75, 0.67, 0.75, 0.67], 'paras' => [
            ['bullet' => '•', 'runs' => [['t' => 'První bod', 'size' => 24, 'color' => '#0D1B2A']]],
            ['bullet' => '•', 'runs' => [['t' => 'Druhý bod', 'size' => 24, 'color' => '#0D1B2A']]],
        ]],
    ]];
}

function slide_row(int $sid): array
{
    $r = Db::one('SELECT * FROM slides WHERE id = ?', [$sid]);
    return [
        'id' => (int) $r['id'], 'sort' => (int) $r['sort'], 'data' => json_decode($r['data'], true), 'hidden' => (bool) $r['hidden'],
        'comment' => (string) $r['comment_text'], 'audio' => $r['audio_file'] ? media_url($r['audio_file']) : null,
        'audioStale' => $r['audio_file'] && $r['audio_hash'] && $r['audio_hash'] !== md5((string) $r['comment_text']),
        'fallback' => $r['image_fallback'] ? media_url($r['image_fallback']) : null, 'useFallback' => (bool) $r['use_fallback'], 'text' => (string) $r['plain_text'],
    ];
}

function plain_from_data(array $d): string
{
    $out = [];
    foreach ($d['elements'] ?? [] as $e) {
        if (!empty($e['layer'])) continue;
        foreach ($e['paras'] ?? [] as $p) { $l = trim(implode('', array_column($p['runs'] ?? [], 't'))); if ($l !== '') $out[] = $l; }
        foreach ($e['rows'] ?? [] as $row) foreach ($row as $c) foreach ($c['paras'] ?? [] as $p) { $l = trim(implode('', array_column($p['runs'] ?? [], 't'))); if ($l !== '') $out[] = $l; }
    }
    return implode("\n", $out);
}

function api_slide(int $id, string $act, array $in): void
{
    $sl = Db::one('SELECT * FROM slides WHERE id = ?', [$id]);
    if (!$sl) json_out(['error' => 'Slajd neexistuje.'], 404);
    $pid = (int) $sl['presentation_id'];
    switch ($act) {
        case 'save':
            $row = [];
            if (isset($in['data']) && is_array($in['data'])) { $row['data'] = json_encode($in['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); $row['plain_text'] = plain_from_data($in['data']); }
            if (array_key_exists('comment', $in)) $row['comment_text'] = trim((string) $in['comment']) ?: null;
            if (array_key_exists('hidden', $in)) $row['hidden'] = $in['hidden'] ? 1 : 0;
            if (array_key_exists('useFallback', $in)) $row['use_fallback'] = $in['useFallback'] ? 1 : 0;
            if ($row) Db::update('slides', $row, 'id = ?', [$id]);
            json_out(['ok' => true, 'slide' => slide_row($id)]);
        case 'delete':
            Db::q('DELETE FROM slides WHERE id = ?', [$id]);
            Upload::delete($sl['audio_file']);
            renumber_slides($pid);
            json_out(['ok' => true]);
        case 'duplicate':
            Db::q('UPDATE slides SET sort = sort + 1 WHERE presentation_id = ? AND sort > ?', [$pid, $sl['sort']]);
            $nid = Db::insert('slides', ['presentation_id' => $pid, 'sort' => $sl['sort'] + 1, 'data' => $sl['data'], 'plain_text' => $sl['plain_text'], 'comment_text' => $sl['comment_text'], 'image_fallback' => $sl['image_fallback'], 'use_fallback' => $sl['use_fallback']]);
            renumber_slides($pid);
            json_out(['ok' => true, 'slide' => slide_row($nid)]);
        case 'ai-comment':
            $p = Db::one('SELECT title FROM presentations WHERE id = ?', [$pid]);
            $text = Ai::slideComment((string) $sl['plain_text'], (string) ($in['notes'] ?? ''), $p['title'], (string) ($in['instructions'] ?? ''));
            json_out(['ok' => true, 'comment' => $text]);
        case 'ai-fix':
            json_out(['ok' => true, 'text' => Ai::proofread((string) ($in['text'] ?? $sl['comment_text']))]);
        case 'tts':
            $text = trim((string) ($in['comment'] ?? $sl['comment_text']));
            if ($text === '') throw new RuntimeException('Slajd nemá textový komentář, není co namluvit.');
            if (!empty($in['skipFresh']) && $sl['audio_file'] && $sl['audio_hash'] === md5($text)) json_out(['ok' => true, 'skipped' => true, 'slide' => slide_row($id)]);
            @set_time_limit(240);
            $timing = null;
            $mp3 = Ai::tts($text, null, [], $timing);
            $rel = 'pres/' . $pid . '/audio/' . $id . '-' . substr(md5($text), 0, 8) . '.mp3';
            Upload::dir('pres/' . $pid . '/audio');
            file_put_contents(STORAGE . '/' . $rel, $mp3);
            if ($sl['audio_file'] && $sl['audio_file'] !== $rel) Upload::delete($sl['audio_file']);
            Db::update('slides', ['audio_file' => $rel, 'audio_hash' => md5($text), 'audio_timing' => $timing ? json_encode($timing) : null, 'comment_text' => $text], 'id = ?', [$id]);
            json_out(['ok' => true, 'slide' => slide_row($id)]);
        case 'audio':
            $rel = Upload::store($_FILES['file'] ?? [], 'pres/' . $pid . '/audio', Upload::AUDIO);
            Upload::delete($sl['audio_file']);
            Db::update('slides', ['audio_file' => $rel, 'audio_hash' => null, 'audio_timing' => null], 'id = ?', [$id]);
            json_out(['ok' => true, 'slide' => slide_row($id)]);
        case 'audio-delete':
            Upload::delete($sl['audio_file']);
            Db::update('slides', ['audio_file' => null, 'audio_hash' => null, 'audio_timing' => null], 'id = ?', [$id]);
            json_out(['ok' => true, 'slide' => slide_row($id)]);
        case 'image':
            $rel = Upload::storeImage($_FILES['file'] ?? [], 'pres/' . $pid, 1600);
            json_out(['ok' => true, 'src' => basename($rel)]);
        case 'sound':
            $rel = Upload::store($_FILES['file'] ?? [], 'pres/' . $pid, Upload::AUDIO);
            json_out(['ok' => true, 'src' => basename($rel)]);
        case 'video':
            @set_time_limit(300);
            $rel = Upload::store($_FILES['file'] ?? [], 'pres/' . $pid, Upload::VIDEO);
            json_out(['ok' => true, 'src' => basename($rel)]);
        case 'model':
            @set_time_limit(300);
            $f = $_FILES['file'] ?? [];
            if (($err = Upload::error($f))) throw new RuntimeException($err);
            if (strtolower(pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION)) !== 'glb' || (string) file_get_contents($f['tmp_name'], false, null, 0, 4) !== 'glTF') throw new RuntimeException('Nahrajte 3D model ve formátu GLB (binární glTF). Jiné formáty (OBJ, FBX, STL, glTF se složkou) převeďte např. v Blenderu nebo na gltf.report.');
            $rel = Upload::store($f, 'pres/' . $pid, Upload::MODEL);
            json_out(['ok' => true, 'src' => basename($rel)]);
        case 'fallback':
            $rel = Upload::storeImage($_FILES['file'] ?? [], 'pres/' . $pid . '/fallback', 2400);
            Upload::delete($sl['image_fallback']);
            Db::update('slides', ['image_fallback' => $rel, 'use_fallback' => 1], 'id = ?', [$id]);
            json_out(['ok' => true, 'slide' => slide_row($id)]);
    }
    json_out(['error' => 'Neznámá akce.'], 404);
}

// ─────────────── sdílení ───────────────

function api_share(?int $id, string $act, array $in): void
{
    if ($act === 'create') {
        $tok = rtrim(strtr(base64_encode(random_bytes(17)), '+/', '-_'), '=');
        $tok = substr($tok, 0, 22);
        $domains = implode(',', array_filter(array_map(fn($d) => preg_replace('~^https?://|/.*$~', '', trim($d)), explode(',', (string) ($in['domains'] ?? '')))));
        $sid = Db::insert('shares', ['token' => $tok, 'object_type' => 'presentation', 'object_id' => (int) $in['pres_id'], 'allow_audio' => !empty($in['audio']) ? 1 : 0, 'allowed_domains' => $domains ?: null, 'expires_at' => !empty($in['expires']) ? date('Y-m-d 23:59:59', strtotime((string) $in['expires'])) : null]);
        json_out(['ok' => true, 'id' => $sid, 'token' => $tok, 'url' => abs_url('s/' . $tok), 'embed' => abs_url('embed/' . $tok)]);
    }
    if ($act === 'delete') { Db::q('DELETE FROM shares WHERE id = ?', [$id]); json_out(['ok' => true]); }
    if ($act === 'toggle') { Db::q('UPDATE shares SET active = ? WHERE id = ?', [!empty($in['active']) ? 1 : 0, $id]); json_out(['ok' => true]); }
    if ($act === 'map-toggle') { // veřejný odkaz na pojmovou mapu (bez kódu) – jeden na mapu
        $mid = (int) ($in['map_id'] ?? 0); $on = !empty($in['active']) ? 1 : 0;
        if (!Db::val('SELECT 1 FROM concept_maps WHERE id = ?', [$mid])) json_out(['error' => 'Mapa neexistuje.'], 404);
        if ($on && !Db::val("SELECT 1 FROM shares WHERE object_type = 'map' AND object_id = ?", [$mid])) {
            $tok = substr(rtrim(strtr(base64_encode(random_bytes(17)), '+/', '-_'), '='), 0, 22);
            Db::insert('shares', ['token' => $tok, 'object_type' => 'map', 'object_id' => $mid, 'allow_audio' => 0]);
        } else Db::q("UPDATE shares SET active = ? WHERE object_type = 'map' AND object_id = ?", [$on, $mid]);
        $sh = Db::one("SELECT token, active FROM shares WHERE object_type = 'map' AND object_id = ? ORDER BY id LIMIT 1", [$mid]);
        json_out(['ok' => true, 'active' => $sh && (int) $sh['active'], 'url' => $sh ? abs_url('s/' . $sh['token']) : null, 'embed' => $sh ? abs_url('embed/' . $sh['token']) : null]);
    }
    if ($act === 'pres-toggle') { // všechny odkazy prezentace najednou; když žádný není a zapíná se, vytvoří se nový
        $pid = (int) ($in['pres_id'] ?? 0); $on = !empty($in['active']) ? 1 : 0;
        if ($on && !Db::val("SELECT 1 FROM shares WHERE object_type = 'presentation' AND object_id = ?", [$pid])) {
            $tok = substr(rtrim(strtr(base64_encode(random_bytes(17)), '+/', '-_'), '='), 0, 22);
            Db::insert('shares', ['token' => $tok, 'object_type' => 'presentation', 'object_id' => $pid, 'allow_audio' => 1]);
        } else Db::q("UPDATE shares SET active = ? WHERE object_type = 'presentation' AND object_id = ?", [$on, $pid]);
        $sh = Db::one("SELECT token FROM shares WHERE object_type = 'presentation' AND object_id = ? AND active = 1 ORDER BY id LIMIT 1", [$pid]);
        json_out(['ok' => true, 'url' => $sh ? abs_url('s/' . $sh['token']) : null]);
    }
    json_out(['error' => 'Neznámá akce.'], 404);
}

// ─────────────── materiály, videa, odkazy, slova ───────────────

function api_simple(string $type, ?int $id, string $act, array $in): void
{
    $table = ['material' => 'materials', 'video' => 'videos', 'link' => 'links', 'keyword' => 'keywords'][$type];
    if ($act === 'delete') {
        if ($type === 'material' && ($mm = Db::one('SELECT file, thumb FROM materials WHERE id = ?', [$id]))) { if ($mm['file']) Upload::delete($mm['file']); if ($mm['thumb']) Upload::delete($mm['thumb']); }
        if ($type === 'video' && ($v = Db::one("SELECT * FROM videos WHERE id = ? AND provider = 'file'", [$id]))) Upload::delete($v['ref']);
        Db::q("DELETE FROM `$table` WHERE id = ?", [$id]);
        json_out(['ok' => true]);
    }
    if ($act === 'sort') {
        $ssid = (int) ($in['subject_id'] ?? 0);
        foreach ((array) ($in['ids'] ?? []) as $i => $x) {
            // převzatý materiál má pořadí v daném předmětu zvlášť
            if ($type === 'material' && $ssid && Db::val('SELECT 1 FROM subject_material WHERE subject_id = ? AND material_id = ?', [$ssid, (int) $x])) Db::q('UPDATE subject_material SET sort = ? WHERE subject_id = ? AND material_id = ?', [$i, $ssid, (int) $x]);
            else Db::q("UPDATE `$table` SET sort = ? WHERE id = ?", [$i, (int) $x]);
        }
        json_out(['ok' => true]);
    }
    if ($type === 'material' && $act === 'attach') { // převzít materiál z jiného předmětu
        $ssid = (int) ($in['subject_id'] ?? 0); $ids = array_map('intval', (array) ($in['ids'] ?? [$id]));
        $n = 0;
        foreach ($ids as $mid) {
            $home = (int) Db::val('SELECT subject_id FROM materials WHERE id = ?', [$mid]);
            if (!$home || $home === $ssid) continue;
            Db::q('INSERT IGNORE INTO subject_material (subject_id, material_id, sort) VALUES (?, ?, ?)', [$ssid, $mid, 1000 + $n]); $n++;
        }
        json_out(['ok' => true, 'count' => $n]);
    }
    if ($type === 'material' && $act === 'detach') { // odebrat převzatý materiál jen z tohoto předmětu
        Db::q('DELETE FROM subject_material WHERE subject_id = ? AND material_id = ?', [(int) ($in['subject_id'] ?? 0), $id]);
        json_out(['ok' => true]);
    }
    if ($type === 'material' && $act === 'thumb') { // náhled titulní strany vykreslený v prohlížeči (PDF)
        $m = Db::one('SELECT * FROM materials WHERE id = ?', [$id]);
        if (!$m) json_out(['error' => 'Materiál neexistuje.'], 404);
        $f = $_FILES['file'] ?? null;
        if (!$f || ($err = Upload::error($f))) throw new RuntimeException($err ?? 'Chybí obrázek.');
        $rel = Upload::storeImage($f, 'materials/' . $m['subject_id'] . '/thumbs', 600);
        if ($m['thumb']) Upload::delete($m['thumb']);
        Db::update('materials', ['thumb' => $rel], 'id = ?', [$id]);
        json_out(['ok' => true, 'thumb' => media_url($rel)]);
    }
    if ($type === 'link' && $act === 'to-materials') { // odkazy na soubory → Materiály (soubory se stáhnou)
        $sid = (int) ($in['subject_id'] ?? 0); $moved = 0; $ext = 0;
        @set_time_limit(600);
        foreach (Db::all('SELECT * FROM links WHERE subject_id = ? ORDER BY sort, id', [$sid]) as $l) {
            if (!link_is_download($l['url'])) continue;
            $m = material_from_url($l['url'], $sid);
            if (!empty($m['url'])) $ext++;
            unset($m['_title'], $m['_error']);
            Db::insert('materials', $m + ['subject_id' => $sid, 'title' => $l['title'], 'description' => $l['description'], 'category' => 'other', 'sort' => next_sort('materials', 'subject_id', $sid)]);
            Db::q('DELETE FROM links WHERE id = ?', [$l['id']]);
            $moved++;
        }
        json_out(['ok' => true, 'moved' => $moved, 'external' => $ext]);
    }
    $sid = (int) ($in['subject_id'] ?? $_POST['subject_id'] ?? 0);
    if ($type === 'keyword' && $act === 'bulk') {
        $n = 0;
        foreach (preg_split('~\R~', (string) ($in['text'] ?? '')) as $line) {
            $parts = preg_split('~\s+[–—-]\s+|\t|;~u', trim($line), 2);
            if (trim($parts[0] ?? '') === '') continue;
            Db::insert('keywords', ['subject_id' => $sid, 'term' => mb_substr(trim($parts[0]), 0, 160), 'definition' => trim($parts[1] ?? '') ?: null]); $n++;
        }
        json_out(['ok' => true, 'count' => $n]);
    }
    if ($type === 'keyword' && $act === 'ai') {
        $text = subject_text($sid);
        if (mb_strlen($text) < 100) throw new RuntimeException('Předmět zatím nemá dost textu v prezentacích.');
        json_out(['ok' => true, 'keywords' => Ai::keywords($text, (int) ($in['count'] ?? 15))]);
    }
    if ($act !== 'save') json_out(['error' => 'Neznámá akce.'], 404);
    $row = [];
    switch ($type) {
        case 'material':
            $has = fn(string $k) => array_key_exists($k, $_POST) || array_key_exists($k, $in);
            $get = fn(string $k) => trim((string) ($_POST[$k] ?? $in[$k] ?? ''));
            $sid = (int) ($_POST['subject_id'] ?? $sid);
            $row = [];
            if (!$id || $has('title')) $row['title'] = $get('title');
            if (!$id || $has('description')) $row['description'] = $get('description') ?: null;
            if (!$id || $has('category')) { // jeden i víc druhů: pole category[] nebo „a,b“
                $cv = $_POST['category'] ?? $in['category'] ?? '';
                $row['category'] = implode(',', mat_cats(is_array($cv) ? implode(',', $cv) : (string) $cv));
            }
            if ($id) $sid = (int) Db::val('SELECT subject_id FROM materials WHERE id = ?', [$id]); // soubor patří „domovskému“ předmětu (i když se upravuje z převzatého)
            $old = $id ? Db::one('SELECT file, thumb FROM materials WHERE id = ?', [$id]) : null;
            if (!empty($_FILES['file']['tmp_name'])) {
                $f = $_FILES['file'];
                $row['file'] = Upload::store($f, 'materials/' . $sid, Upload::DOCS);
                $row['orig_name'] = mb_substr((string) $f['name'], 0, 255);
                $row['size'] = (int) filesize(STORAGE . '/' . $row['file']);
                $row['url'] = null;
                $row['thumb'] = material_image_thumb($row['file'], $sid);
                if (isset($row['title']) && $row['title'] === '') $row['title'] = pathinfo((string) $f['name'], PATHINFO_FILENAME);
            } elseif ($get('url') !== '') {
                $url = $get('url');
                if (!preg_match('~^https?://\S+$~i', $url)) throw new RuntimeException('Zadejte celou adresu souboru (https://…).');
                $m = material_from_url($url, $sid);
                $row = array_merge($row, $m);
                if (isset($row['title']) && $row['title'] === '') $row['title'] = $m['_title'];
                unset($row['_title'], $row['_error']);
            } elseif (!$id) throw new RuntimeException('Vyberte soubor, nebo vložte adresu ke stažení.');
            if ($old && isset($row['file']) && $old['file'] && $old['file'] !== $row['file']) Upload::delete($old['file']);
            if ($old && array_key_exists('thumb', $row) && $old['thumb'] && $old['thumb'] !== $row['thumb']) Upload::delete($old['thumb']);
            if (isset($row['title']) && $row['title'] === '') $row['title'] = 'Materiál';
            break;
        case 'video':
            $url = trim((string) ($_POST['url'] ?? $in['url'] ?? ''));
            // při úpravě měníme jen poslané údaje (např. jen název nebo jen druh)
            $has = fn(string $k) => array_key_exists($k, $_POST) || array_key_exists($k, $in);
            $get = fn(string $k) => trim((string) ($_POST[$k] ?? $in[$k] ?? ''));
            $row = [];
            if (!$id || $has('title')) $row['title'] = $get('title');
            if (!$id || $has('description')) $row['description'] = $get('description') ?: null;
            if (!$id || $has('category')) $row['category'] = isset(VIDEO_CATS[$get('category')]) ? $get('category') : 'other';
            if ($has('hidden')) $row['hidden'] = in_array($get('hidden'), ['1', 'true', 'on'], true) ? 1 : 0;
            if ($has('visible_from')) $row['visible_from'] = vis_date($get('visible_from'));
            if (!empty($_FILES['file']['tmp_name'])) { $row['provider'] = 'file'; $row['ref'] = Upload::store($_FILES['file'], 'videos/' . $sid, Upload::VIDEO); }
            elseif ($url !== '') {
                if (!preg_match('~^https?://~i', $url)) throw new RuntimeException('Zadejte celou adresu videa (https://…).');
                $row['provider'] = youtube_id($url) ? 'youtube' : (vimeo_id($url) ? 'vimeo' : 'url'); $row['ref'] = $url;
            } elseif (!$id) throw new RuntimeException('Vložte odkaz na video nebo nahrajte MP4.');
            if (isset($row['title']) && $row['title'] === '') $row['title'] = 'Video';
            $sid = (int) ($_POST['subject_id'] ?? $sid);
            break;
        case 'link':
            if ($id && !array_key_exists('url', $in)) { // úprava jen názvu / popisu / druhu
                $row = [];
                if (array_key_exists('category', $in)) $row['category'] = isset(LINK_CATS[$in['category']]) ? $in['category'] : 'web';
                if (array_key_exists('title', $in) && trim((string) $in['title']) !== '') $row['title'] = trim((string) $in['title']);
                if (array_key_exists('description', $in)) $row['description'] = trim((string) $in['description']) ?: null;
                break;
            }
            $url = trim((string) ($in['url'] ?? ''));
            if (!preg_match('~^https?://[^\s]+$~i', $url)) throw new RuntimeException('Zadejte platnou adresu začínající https://');
            if (!$id && link_is_download($url)) { // soubor ke stažení patří do Materiálů
                $m = material_from_url($url, $sid);
                $t = trim((string) ($in['title'] ?? '')) ?: $m['_title']; unset($m['_title'], $m['_error']);
                $mid = Db::insert('materials', $m + ['subject_id' => $sid, 'title' => mb_substr($t, 0, 200), 'description' => trim((string) ($in['description'] ?? '')) ?: null, 'category' => 'other', 'sort' => next_sort('materials', 'subject_id', $sid)]);
                json_out(['ok' => true, 'id' => $mid, 'moved' => 'material', 'external' => !empty($m['url'])]);
            }
            $row = ['url' => $url, 'title' => trim((string) ($in['title'] ?? '')) ?: (string) parse_url($url, PHP_URL_HOST), 'description' => trim((string) ($in['description'] ?? '')) ?: null];
            $cat = (string) ($in['category'] ?? '');
            $row['category'] = isset(LINK_CATS[$cat]) ? $cat : (link_is_download($url) ? 'download' : 'web');
            break;
        case 'keyword':
            $row = ['term' => trim((string) ($in['term'] ?? '')), 'definition' => trim((string) ($in['definition'] ?? '')) ?: null];
            if ($row['term'] === '') throw new RuntimeException('Vyplňte pojem.');
            break;
    }
    if ($id) { if ($row) Db::update($table, $row, 'id = ?', [$id]); }
    else {
        $row['subject_id'] = $sid;
        if ($type !== 'keyword') $row['sort'] = next_sort($table, 'subject_id', $sid);
        $id = Db::insert($table, $row);
    }
    json_out(['ok' => true, 'id' => $id]);
}

// ─────────────── pojmové mapy ───────────────

/** převod JSON Canvas (OrgPad, Obsidian) na náš formát – ověří a očistí */
function normalize_canvas(array $d): array
{
    $nodes = []; $ids = [];
    foreach ((array) ($d['nodes'] ?? []) as $n) {
        if (!is_array($n) || !isset($n['id'])) continue;
        $type = in_array($n['type'] ?? 'text', ['text', 'file', 'link', 'group'], true) ? $n['type'] : 'text';
        $node = ['id' => mb_substr((string) $n['id'], 0, 64), 'type' => $type, 'x' => (int) round((float) ($n['x'] ?? 0)), 'y' => (int) round((float) ($n['y'] ?? 0)), 'width' => max(40, (int) round((float) ($n['width'] ?? 220))), 'height' => max(30, (int) round((float) ($n['height'] ?? 70)))];
        if (!empty($n['fixed'])) $node['fixed'] = 1;
        foreach (['text', 'file', 'url', 'label', 'color', 'image', 'video'] as $k) if (isset($n[$k]) && is_scalar($n[$k])) $node[$k] = mb_substr((string) $n[$k], 0, 5000);
        if (isset($node['url']) && !preg_match('~^https?://~i', $node['url'])) unset($node['url']);
        if (isset($node['video']) && !preg_match('~^https?://~i', $node['video'])) unset($node['video']);
        // obrázek: webová adresa, nebo soubor nahraný k mapě (maps/…)
        if (isset($node['image']) && !preg_match('~^(https?://|maps/[A-Za-z0-9_/.-]+$)~i', $node['image'])) unset($node['image']);
        if (isset($node['image']) && str_contains($node['image'], '..')) unset($node['image']);
        // vzhled (1.57): tvar, výplň, piktogram
        if (isset($n['shape']) && in_array($n['shape'], ['pill', 'circle', 'note', 'plain', 'icon'], true)) $node['shape'] = $n['shape'];
        if (isset($n['fill']) && in_array($n['fill'], ['solid', 'none'], true)) $node['fill'] = $n['fill'];
        if (isset($n['icon']) && is_string($n['icon']) && preg_match('~^(l:[a-z0-9-]{1,40}|[^<>&"\'\\\\]{1,16})$~u', $n['icon'])) $node['icon'] = $n['icon'];
        if (isset($n['iconPos']) && $n['iconPos'] === 'top') $node['iconPos'] = 'top';
        if (isset($node['color']) && !preg_match('~^([1-6]|#[0-9a-fA-F]{3,8})$~', $node['color'])) unset($node['color']);
        $nodes[] = $node; $ids[$node['id']] = true;
    }
    $edges = [];
    foreach ((array) ($d['edges'] ?? []) as $e) {
        if (!is_array($e) || !isset($ids[$e['fromNode'] ?? ''], $ids[$e['toNode'] ?? ''])) continue;
        $edge = ['id' => mb_substr((string) ($e['id'] ?? uniqid('e')), 0, 64), 'fromNode' => (string) $e['fromNode'], 'toNode' => (string) $e['toNode']];
        foreach (['fromSide', 'toSide', 'fromEnd', 'toEnd', 'label', 'color'] as $k) if (isset($e[$k]) && is_scalar($e[$k])) $edge[$k] = mb_substr((string) $e[$k], 0, 300);
        if (isset($e['shape']) && in_array($e['shape'], ['straight', 'elbow'], true)) $edge['shape'] = $e['shape'];
        if (isset($e['dash']) && in_array($e['dash'], ['dash', 'dot'], true)) $edge['dash'] = $e['dash'];
        if (isset($e['width']) && in_array((int) $e['width'], [1, 3], true)) $edge['width'] = (int) $e['width'];
        if (isset($edge['color']) && !preg_match('~^([1-6]|#[0-9a-fA-F]{3,8})$~', $edge['color'])) unset($edge['color']);
        $edges[] = $edge;
    }
    return ['nodes' => $nodes, 'edges' => $edges];
}

/**
 * Najde v buňkách mapy videa, dokumenty a odkazy, které jde převzít do předmětu.
 * Hledá v uzlech typu link/file, v polích video/image i v textu (markdown odkazy i holé adresy).
 */
function map_assets(array $m): array
{
    $d = json_decode((string) $m['data'], true) ?: [];
    $sid = (int) $m['subject_id'];
    $have = [];
    foreach (Db::all('SELECT ref u FROM videos WHERE subject_id = ? UNION SELECT url FROM links WHERE subject_id = ?', [$sid, $sid]) as $r) $have[map_url_key($r['u'])] = true;
    foreach (Db::all('SELECT description FROM materials WHERE subject_id = ?', [$sid]) as $r) if (preg_match('~zdroj: (\S+)~', (string) $r['description'], $mm)) $have[map_url_key($mm[1])] = true;
    $out = []; $seen = [];
    $add = function (string $url, string $label, string $node) use (&$out, &$seen, $have) {
        $url = rtrim(trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, "UTF-8")), '.,;)');
        if (!preg_match('~^https?://~i', $url)) return;
        $k = map_url_key($url);
        if (isset($seen[$k])) return;
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        if (preg_match('~\.(png|jpe?g|webp|gif|svg|avif)$~', $path)) return; // obrázky zůstávají v mapě
        if (youtube_id($url) || vimeo_id($url) || preg_match('~\.(mp4|webm|mov|ogv)$~', $path)) $kind = 'video';
        elseif (preg_match('~\.(pdf|docx?|pptx?|xlsx?|odt|odp|ods|zip)$~', $path) || preg_match('~(drive|docs)\.google\.com/.+/(file|document|presentation)/d/~', $url)) $kind = 'material';
        else $kind = 'link';
        $seen[$k] = true;
        $title = trim(preg_replace('~[#*_`>\[\]]~', '', $label));
        if ($title === '' || preg_match('~^https?://~', $title)) {
            $title = $kind === 'link' ? (string) preg_replace('~^www\.~', '', (string) parse_url($url, PHP_URL_HOST)) : urldecode(pathinfo($path, PATHINFO_FILENAME));
            if ($kind !== 'link' && $node !== '') $title = $node;
            elseif ($kind === 'video' && !preg_match('~\.(mp4|webm|mov|ogv)$~', $path)) $title = youtube_id($url) ? 'Video z YouTube' : 'Video z Vimea';
        }
        $out[] = ['key' => substr(md5($k), 0, 12), 'kind' => $kind, 'url' => $url, 'title' => mb_substr($title ?: $url, 0, 200), 'node' => mb_substr($node, 0, 60), 'exists' => isset($have[$k])];
    };
    foreach ((array) ($d['nodes'] ?? []) as $n) {
        if (($n['type'] ?? '') === 'group') continue;
        $text = (string) ($n['text'] ?? '');
        $first = trim((string) strtok($text, "\n"));
        $nodeTitle = trim(preg_replace(['~!\[[^\]]*\]\([^)]*\)~', '~\[([^\]]*)\]\([^)]*\)~', '~https?://\S+~', '~[#*_`>]~'], ['', '$1', '', ''], $first));
        if (!empty($n['video'])) $add((string) $n['video'], $nodeTitle, $nodeTitle);
        if (($n['type'] ?? '') === 'link' && !empty($n['url'])) $add((string) $n['url'], $nodeTitle, $nodeTitle);
        if (($n['type'] ?? '') === 'file' && !empty($n['file'])) $add((string) $n['file'], $nodeTitle, $nodeTitle);
        // markdown odkazy [text](url) – mimo obrázky
        if (preg_match_all('~(?<!!)\[([^\]]*)\]\((https?://[^)\s]+)\)~', $text, $mm, PREG_SET_ORDER)) foreach ($mm as $x) $add($x[2], $x[1], $nodeTitle);
        // holé adresy a HTML odkazy
        $plain = preg_replace('~!?\[[^\]]*\]\([^)]*\)~', ' ', $text);
        if (preg_match_all('~(?:href|src)=["\'](https?://[^"\']+)["\']~i', $plain, $mm)) foreach ($mm[1] as $u) $add($u, '', $nodeTitle);
        if (preg_match_all('~(?<!["\'=(])https?://[^\s<>"\')\]]+~i', $plain, $mm)) foreach ($mm[0] as $u) $add($u, '', $nodeTitle);
    }
    return $out;
}

function map_url_key(string $u): string
{
    if ($y = youtube_id($u)) return 'yt:' . $y;
    if ($v = vimeo_id($u)) return 'vimeo:' . $v;
    return strtolower(rtrim((string) preg_replace('~^https?://(www\.)?~i', '', trim($u)), '/'));
}

/**
 * Materiál z webové adresy: soubor se stáhne a uloží; když to nejde (stránka to nedovolí),
 * vznikne materiál s odkazem na původní adresu. Vrací sloupce pro tabulku materials (+ _title).
 */
function material_from_url(string $url, int $sid): array
{
    $name = urldecode(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_FILENAME)) ?: (string) parse_url($url, PHP_URL_HOST);
    $title = mb_substr(trim(preg_replace('~[-_]+~', ' ', $name)), 0, 200);
    try {
        [$rel, $orig, $size] = fetch_remote_document($url, 'materials/' . $sid);
        return ['file' => $rel, 'url' => null, 'orig_name' => $orig, 'size' => $size, 'thumb' => material_image_thumb($rel, $sid), '_title' => $title];
    } catch (Throwable $e) {
        return ['file' => '', 'url' => mb_substr($url, 0, 500), 'orig_name' => basename((string) parse_url($url, PHP_URL_PATH)) ?: null, 'size' => 0, 'thumb' => null, '_title' => $title, '_error' => $e->getMessage()];
    }
}

/** u obrázků rovnou zmenšený náhled (PDF vykreslí prohlížeč v administraci) */
function material_image_thumb(string $rel, int $sid): ?string
{
    if (!preg_match('~\.(jpe?g|png|webp|gif)$~i', $rel) || !is_file(STORAGE . '/' . $rel)) return null;
    try { return Upload::saveImageData((string) file_get_contents(STORAGE . '/' . $rel), 'materials/' . $sid . '/thumbs', 600); } catch (Throwable $e) { return null; }
}

/** Stáhne dokument z internetu do storage (max. 60 MB). Vrací [cesta, původní název, velikost]. */
function fetch_remote_document(string $url, string $dir): array
{
    if (preg_match('~(?:drive|docs)\.google\.com/(?:file|document|presentation)/d/([A-Za-z0-9_-]+)~', $url, $g)) {
        $url = str_contains($url, '/document/') ? "https://docs.google.com/document/d/{$g[1]}/export?format=pdf"
            : (str_contains($url, '/presentation/') ? "https://docs.google.com/presentation/d/{$g[1]}/export/pdf" : "https://drive.google.com/uc?export=download&id={$g[1]}");
    }
    $host = (string) parse_url($url, PHP_URL_HOST);
    $ip = gethostbyname($host);
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) throw new RuntimeException('adresa není veřejná');
    $tmp = tempnam(sys_get_temp_dir(), 'pstdl');
    $fh = fopen($tmp, 'wb');
    $ch = curl_init($url);
    $max = 60 * 1048576;
    curl_setopt_array($ch, [
        CURLOPT_FILE => $fh, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_TIMEOUT => 120, CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'ProStudenty/' . APP_VERSION,
        CURLOPT_NOPROGRESS => false, CURLOPT_PROGRESSFUNCTION => fn($c, $dt, $d) => $d > $max ? 1 : 0,
    ]);
    $ok = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $eff = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $err = curl_error($ch);
    fclose($fh);
    if (!$ok || $code >= 400) { @unlink($tmp); throw new RuntimeException($err ?: 'HTTP ' . $code); }
    $allowed = Upload::DOCS;
    $mime = Upload::mime($tmp);
    $ext = $allowed[$mime] ?? null;
    if ($mime === 'application/zip' && preg_match('~\.(docx|pptx|xlsx)$~i', (string) parse_url($eff ?: $url, PHP_URL_PATH), $em)) $ext = strtolower($em[1]);
    if (!$ext) { @unlink($tmp); throw new RuntimeException('není to dokument (' . $mime . ')'); }
    Upload::dir($dir);
    $orig = urldecode(basename((string) parse_url($eff ?: $url, PHP_URL_PATH))) ?: 'dokument';
    if (!preg_match('~\.' . $ext . '$~i', $orig)) $orig = pathinfo($orig, PATHINFO_FILENAME) . '.' . $ext;
    $rel = $dir . '/' . bin2hex(random_bytes(8)) . '.' . $ext;
    rename($tmp, STORAGE . '/' . $rel);
    @chmod(STORAGE . '/' . $rel, 0644);
    return [$rel, mb_substr($orig, 0, 255), (int) filesize(STORAGE . '/' . $rel)];
}

/** jednoduché automatické rozložení (pro AI návrh) */
function layout_map(array $nodes, array $edges): array
{
    $adj = []; foreach ($edges as $e) { $adj[$e['from']][] = $e['to']; $adj[$e['to']][] = $e['from']; }
    $deg = array_map('count', $adj);
    arsort($deg);
    $root = array_key_first($deg) ?? ($nodes[0]['id'] ?? null);
    $level = [$root => 0]; $q = [$root];
    while ($q) { $c = array_shift($q); foreach ($adj[$c] ?? [] as $n) if (!isset($level[$n])) { $level[$n] = $level[$c] + 1; $q[] = $n; } }
    foreach ($nodes as $n) if (!isset($level[$n['id']])) $level[$n['id']] = 3;
    $rings = [];
    foreach ($level as $nid => $l) $rings[$l][] = $nid;
    $pos = [];
    foreach ($rings as $l => $list) {
        $r = $l * 330; $cnt = count($list);
        foreach ($list as $i => $nid) { $a = 2 * M_PI * $i / max(1, $cnt) + $l * 0.4; $pos[$nid] = [(int) round(cos($a) * $r * 1.35) - 120, (int) round(sin($a) * $r) - 40]; }
    }
    $out = ['nodes' => [], 'edges' => []];
    foreach ($nodes as $n) {
        $p = $pos[$n['id']] ?? [0, 0];
        $text = $n['text'] . (!empty($n['note']) ? "\n" . $n['note'] : '');
        $out['nodes'][] = ['id' => $n['id'], 'type' => 'text', 'x' => $p[0], 'y' => $p[1], 'width' => 240, 'height' => !empty($n['note']) ? 110 : 60, 'text' => $text] + ($n['id'] === $root ? ['color' => '3'] : []);
    }
    foreach ($edges as $i => $e) $out['edges'][] = ['id' => 'e' . $i, 'fromNode' => $e['from'], 'toNode' => $e['to'], 'label' => $e['label'] ?? '', 'toEnd' => 'arrow'];
    return $out;
}

function api_map(?int $id, string $act, array $in): void
{
    if ($act === 'create' || $act === 'import') {
        $sid = (int) ($in['subject_id'] ?? $_POST['subject_id'] ?? 0);
        $data = ['nodes' => [['id' => 'n1', 'type' => 'text', 'x' => 0, 'y' => 0, 'width' => 240, 'height' => 70, 'text' => 'Ústřední pojem', 'color' => '3']], 'edges' => []];
        $title = trim((string) ($in['title'] ?? $_POST['title'] ?? '')) ?: 'Pojmová mapa';
        $source = 'own';
        if ($act === 'import') {
            $f = $_FILES['file'] ?? null;
            if (!$f || ($err = Upload::error($f))) throw new RuntimeException($err ?? 'Chybí soubor.');
            $raw = (string) file_get_contents($f['tmp_name']);
            $j = json_decode($raw, true);
            if (!is_array($j) || !isset($j['nodes'])) {
                if (str_starts_with(ltrim($raw), '{:') || str_contains($raw, ':orgpage')) throw new RuntimeException('Tohle je interní formát OrgPadu (EDN). V OrgPadu prosím zvolte export „JSON Canvas“.');
                throw new RuntimeException('Soubor není ve formátu JSON Canvas. V OrgPadu použijte Export › JSON Canvas.');
            }
            $data = normalize_canvas($j);
            if (!$data['nodes']) throw new RuntimeException('Mapa neobsahuje žádné pojmy.');
            $source = 'orgpad';
            if (!trim((string) ($_POST['title'] ?? ''))) $title = pathinfo((string) $f['name'], PATHINFO_FILENAME);
        }
        $mid = Db::insert('concept_maps', ['subject_id' => $sid ?: null, 'title' => mb_substr($title, 0, 200), 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'source' => $source, 'sort' => map_next_sort($sid)]);
        $assets = $source === 'orgpad' ? count(map_assets(['data' => json_encode($data), 'subject_id' => $sid])) : 0;
        json_out(['ok' => true, 'id' => $mid, 'nodes' => count($data['nodes']), 'assets' => $assets]);
    }
    $m = Db::one('SELECT * FROM concept_maps WHERE id = ?', [(int) $id]);
    if (!$m) json_out(['error' => 'Mapa neexistuje.'], 404);
    switch ($act) {
        case 'save':
            $row = [];
            if (isset($in['data'])) $row['data'] = json_encode(normalize_canvas((array) $in['data']), JSON_UNESCAPED_UNICODE);
            if (isset($in['title'])) $row['title'] = mb_substr(trim((string) $in['title']), 0, 200) ?: $m['title'];
            if ($row) Db::update('concept_maps', $row, 'id = ?', [$id]);
            json_out(['ok' => true]);
        case 'delete':
            Db::q('DELETE FROM concept_maps WHERE id = ?', [$id]);
            Db::q("DELETE FROM shares WHERE object_type = 'map' AND object_id = ?", [$id]);
            if (is_dir(STORAGE . '/maps/' . (int) $id)) Upload::rrmdir(STORAGE . '/maps/' . (int) $id);
            json_out(['ok' => true]);
        case 'duplicate': // kopie mapy (i s obrázky) – do stejného předmětu, jiného předmětu, nebo do databanky (0)
            $to = array_key_exists('subject_id', $in) ? (int) $in['subject_id'] : (int) $m['subject_id'];
            if ($to && !Db::val('SELECT 1 FROM subjects WHERE id = ?', [$to])) json_out(['error' => 'Předmět neexistuje.'], 404);
            $title = trim((string) ($in['title'] ?? '')) ?: ($to === (int) $m['subject_id'] ? $m['title'] . ' (kopie)' : $m['title']);
            $nid = Db::insert('concept_maps', ['subject_id' => $to ?: null, 'title' => mb_substr($title, 0, 200), 'data' => $m['data'], 'source' => $m['source'], 'sort' => map_next_sort($to)]);
            $src = STORAGE . '/maps/' . (int) $id;
            if (is_dir($src)) {
                $dst = STORAGE . '/maps/' . $nid; @mkdir($dst, 0775, true);
                foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $f) {
                    $rel = substr($f->getPathname(), strlen($src) + 1);
                    if ($f->isDir()) @mkdir($dst . '/' . $rel, 0775, true); else @copy($f->getPathname(), $dst . '/' . $rel);
                }
                Db::q('UPDATE concept_maps SET data = ? WHERE id = ?', [str_replace('"maps\/' . (int) $id . '\/', '"maps\/' . $nid . '\/', str_replace('"maps/' . (int) $id . '/', '"maps/' . $nid . '/', (string) $m['data'])), $nid]);
            }
            json_out(['ok' => true, 'id' => $nid, 'url' => url('admin/mapa/' . $nid)]);
        case 'move': // přesun do jiného předmětu / do databanky
            $to = (int) ($in['subject_id'] ?? 0);
            if ($to && !Db::val('SELECT 1 FROM subjects WHERE id = ?', [$to])) json_out(['error' => 'Předmět neexistuje.'], 404);
            Db::q('UPDATE concept_maps SET subject_id = ?, sort = ? WHERE id = ?', [$to ?: null, map_next_sort($to), $id]);
            json_out(['ok' => true]);
        case 'image':
            $f = $_FILES['file'] ?? null;
            if (!$f || ($err = Upload::error($f))) throw new RuntimeException($err ?? 'Chybí soubor.');
            json_out(['ok' => true, 'path' => Upload::storeImage($f, 'maps/' . $id, 1400)]);
        case 'assets':
            $items = map_assets($m);
            json_out(['ok' => true, 'items' => array_map(fn($i) => array_diff_key($i, ['_raw' => 1]), $items)]);
        case 'assets-import':
            @set_time_limit(300);
            $want = array_flip(array_map('strval', (array) ($in['keys'] ?? [])));
            $titles = (array) ($in['titles'] ?? []);
            $sid = (int) $m['subject_id'];
            $added = ['video' => 0, 'material' => 0, 'link' => 0]; $fallback = 0; $errors = [];
            foreach (map_assets($m) as $it) {
                if (!isset($want[$it['key']])) continue;
                $title = mb_substr(trim((string) ($titles[$it['key']] ?? '')) ?: $it['title'], 0, 200);
                $desc = 'Z pojmové mapy „' . $m['title'] . '“';
                if ($it['kind'] === 'video') {
                    $prov = youtube_id($it['url']) ? 'youtube' : (vimeo_id($it['url']) ? 'vimeo' : 'url');
                    Db::insert('videos', ['subject_id' => $sid, 'title' => $title, 'description' => $desc, 'provider' => $prov, 'ref' => $it['url'], 'sort' => next_sort('videos', 'subject_id', $sid)]);
                    $added['video']++;
                } elseif ($it['kind'] === 'material') {
                    $m = material_from_url($it['url'], $sid);
                    if (!empty($m['url'])) { $fallback++; $errors[] = $title . ': ' . ($m['_error'] ?? 'nestaženo'); }
                    unset($m['_title'], $m['_error']);
                    Db::insert('materials', $m + ['subject_id' => $sid, 'title' => $title, 'description' => $desc . ' · zdroj: ' . $it['url'], 'sort' => next_sort('materials', 'subject_id', $sid)]);
                    $added['material']++;
                } else {
                    Db::insert('links', ['subject_id' => $sid, 'category' => link_is_download($it['url']) ? 'download' : 'web', 'url' => mb_substr($it['url'], 0, 500), 'title' => $title, 'description' => $desc, 'sort' => next_sort('links', 'subject_id', $sid)]);
                    $added['link']++;
                }
            }
            json_out(['ok' => true, 'added' => $added, 'fallback' => $fallback, 'errors' => $errors]);
        case 'export':
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . slugify($m['title']) . '.canvas"');
            // video a obrázek vrátíme i do textu buňky, aby je přečetly i jiné nástroje (OrgPad, Obsidian)
            $d = json_decode((string) $m['data'], true) ?: ['nodes' => [], 'edges' => []];
            foreach ($d['nodes'] as &$n) {
                $t = (string) ($n['text'] ?? '');
                if (!empty($n['video']) && !str_contains($t, (string) $n['video']) && !(youtube_id((string) $n['video']) && str_contains($t, (string) youtube_id((string) $n['video'])))) $t .= "\n[](" . $n['video'] . ')';
                if (!empty($n['image'])) { $img = preg_match('~^https?://~', $n['image']) ? $n['image'] : abs_url('media/' . $n['image']); if (!str_contains($t, $img)) $t .= "\n![](" . $img . ')'; }
                if ($t !== (string) ($n['text'] ?? '')) $n['text'] = ltrim($t, "\n");
            }
            unset($n);
            echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            exit;
        case 'ai':
            $text = subject_text((int) $m['subject_id'], !empty($in['pres_id']) ? (int) $in['pres_id'] : null);
            if (mb_strlen($text) < 100) throw new RuntimeException('Předmět zatím nemá dost textu v prezentacích.');
            $j = Ai::conceptMap($text);
            $nodes = array_values(array_filter((array) ($j['nodes'] ?? []), fn($n) => !empty($n['id']) && !empty($n['text'])));
            $edges = array_values(array_filter((array) ($j['edges'] ?? []), fn($e) => !empty($e['from']) && !empty($e['to'])));
            json_out(['ok' => true, 'data' => layout_map($nodes, $edges)]);
    }
    json_out(['error' => 'Neznámá akce.'], 404);
}

// ─────────────── testy ───────────────

function api_test(?int $id, string $act, array $in): void
{
    if ($act === 'create') {
        $sid = (int) ($in['subject_id'] ?? 0);
        $tid = Db::insert('tests', ['subject_id' => $sid, 'title' => mb_substr(trim((string) ($in['title'] ?? '')) ?: 'Cvičný test', 0, 200), 'sort' => next_sort('tests', 'subject_id', $sid)]);
        json_out(['ok' => true, 'id' => $tid]);
    }
    $t = Db::one('SELECT * FROM tests WHERE id = ?', [(int) $id]);
    if (!$t) json_out(['error' => 'Test neexistuje.'], 404);
    switch ($act) {
        case 'save':
            Db::update('tests', ['title' => mb_substr(trim((string) ($in['title'] ?? $t['title'])), 0, 200) ?: $t['title'], 'description' => trim((string) ($in['description'] ?? '')) ?: null, 'shuffle' => !empty($in['shuffle']) ? 1 : 0, 'pick_count' => max(0, (int) ($in['pick_count'] ?? 0))], 'id = ?', [$id]);
            if (isset($in['questions']) && is_array($in['questions'])) {
                Db::pdo()->beginTransaction();
                $keep = []; $ids = [];
                foreach (array_values($in['questions']) as $i => $q) {
                    $ids[$i] = null;
                    $type = in_array($q['type'] ?? '', ['single', 'multi', 'truefalse', 'text', 'ai', 'sort'], true) ? $q['type'] : 'single';
                    $cats = $type === 'sort' ? array_values(array_slice(array_map(fn($c) => mb_substr(trim((string) $c), 0, 80), (array) ($q['cats'] ?? [])), 0, 4)) : [];
                    $row = ['test_id' => $id, 'type' => $type, 'text' => trim((string) ($q['text'] ?? '')), 'explanation' => trim((string) ($q['explanation'] ?? '')) ?: null, 'answer_text' => $type === 'text' ? trim((string) ($q['answer_text'] ?? '')) : null, 'rubric' => $type === 'ai' ? (trim(str_replace("\r", '', (string) ($q['rubric'] ?? ''))) ?: null) : null, 'cats' => $cats ? json_encode($cats, JSON_UNESCAPED_UNICODE) : null, 'image' => test_img($id, $q['image'] ?? null), 'sort' => $i];
                    if ($row['text'] === '' && !$row['image']) continue;
                    $qid = !empty($q['id']) && Db::val('SELECT 1 FROM questions WHERE id = ? AND test_id = ?', [(int) $q['id'], $id]) ? (int) $q['id'] : 0;
                    if ($qid) Db::update('questions', $row, 'id = ?', [$qid]); else $qid = Db::insert('questions', $row);
                    $keep[] = $qid; $ids[$i] = $qid;
                    Db::q('DELETE FROM answers WHERE question_id = ?', [$qid]);
                    if (!in_array($type, ['text', 'ai'], true)) foreach (array_values((array) ($q['answers'] ?? [])) as $k => $a) {
                        $aimg = test_img($id, $a['image'] ?? null);
                        if (trim((string) ($a['text'] ?? '')) === '' && !$aimg) continue;
                        // u třídicí otázky je v „correct“ číslo skupiny (0, 1, 2, 3)
                        $corr = $type === 'sort' ? max(0, min(max(0, count($cats) - 1), (int) ($a['group'] ?? 0))) : (!empty($a['correct']) ? 1 : 0);
                        Db::insert('answers', ['question_id' => $qid, 'text' => mb_substr(trim((string) ($a['text'] ?? '')), 0, 500), 'image' => $aimg, 'correct' => $corr, 'sort' => $k]);
                    }
                }
                Db::q('DELETE FROM questions WHERE test_id = ?' . ($keep ? ' AND id NOT IN (' . implode(',', $keep) . ')' : ''), [$id]);
                Db::pdo()->commit();
                json_out(['ok' => true, 'ids' => $ids]);
            }
            json_out(['ok' => true]);
        case 'delete':
            Db::q('DELETE FROM tests WHERE id = ?', [$id]);
            Upload::rrmdir(STORAGE . '/tests/' . $id);
            json_out(['ok' => true]);
        case 'image':
            $rel = Upload::storeImage($_FILES['file'] ?? [], 'tests/' . $id, 1400);
            json_out(['ok' => true, 'path' => $rel, 'url' => media_url($rel)]);
        case 'ai-review':
            $qs = array_values(array_filter((array) ($in['questions'] ?? []), 'is_array'));
            if (!$qs) throw new RuntimeException('Test zatím nemá otázky.');
            @set_time_limit(240);
            json_out(['ok' => true] + Ai::reviewTest((string) $t['title'], $qs, subject_text((int) $t['subject_id']), (string) ($in['level'] ?? 'normal')));
        case 'ai-explain':
            $q = (array) ($in['question'] ?? []);
            if (mb_strlen(trim((string) ($q['text'] ?? ''))) < 5) throw new RuntimeException('Nejdřív napište zadání otázky.');
            @set_time_limit(90);
            $pid = (int) Db::val('SELECT presentation_id FROM subject_presentation WHERE subject_id = ? ORDER BY sort LIMIT 1', [$t['subject_id']]);
            // čísla slajdů [S12] jen u první prezentace – na ni vede odkaz „Zopakovat na slajdu“ u studentů
            $ctx = $pid ? subject_text((int) $t['subject_id'], $pid, true) . "\n\n(Další prezentace – bez čísel slajdů:)\n" . mb_substr(str_replace(subject_text((int) $t['subject_id'], $pid), '', subject_text((int) $t['subject_id'])), 0, 15000) : subject_text((int) $t['subject_id']);
            json_out(['ok' => true, 'explanation' => Ai::explain($q, $ctx)]);
        case 'ai-discuss':
            $qs = array_values(array_filter((array) ($in['questions'] ?? []), 'is_array'));
            $msgs = array_values(array_filter((array) ($in['messages'] ?? []), 'is_array'));
            if (!$msgs) throw new RuntimeException('Napište, s čím nesouhlasíte.');
            @set_time_limit(120);
            json_out(['ok' => true, 'reply' => Ai::reviewDiscuss((string) $t['title'], $qs, (array) ($in['review'] ?? []), $msgs, subject_text((int) $t['subject_id']))]);
        case 'ai-sort':
            $q = trim((string) ($in['text'] ?? ''));
            $cats = array_values(array_filter(array_map(fn($c) => trim((string) $c), (array) ($in['cats'] ?? []))));
            if (count($cats) < 2) throw new RuntimeException('Nejdřív pojmenujte aspoň dvě skupiny (např. Fakta a Názory).');
            @set_time_limit(120);
            json_out(['ok' => true, 'items' => Ai::sortItems($q, $cats, max(4, min(12, (int) ($in['count'] ?? 6))), subject_text((int) $t['subject_id']))]);
        case 'ai-answers':
        case 'ai-rubric':
            $q = trim((string) ($in['text'] ?? ''));
            if (mb_strlen($q) < 5) throw new RuntimeException('Nejdřív napište zadání otázky.');
            $ctx = subject_text((int) $t['subject_id']);
            @set_time_limit(120);
            if ($act === 'ai-rubric') json_out(['ok' => true, 'rubric' => Ai::rubric($q, $ctx)]);
            $keep = array_values(array_filter(array_map(fn($x) => trim((string) $x), (array) ($in['keep'] ?? []))));
            $type = ($in['type'] ?? '') === 'multi' ? 'multi' : 'single';
            json_out(['ok' => true] + Ai::answers($q, $type, max(2, min(6, (int) ($in['count'] ?? 4))), $ctx, $keep));
        case 'ai':
            $text = subject_text((int) $t['subject_id'], !empty($in['pres_id']) ? (int) $in['pres_id'] : null, true);
            if (mb_strlen($text) < 100) throw new RuntimeException('Předmět zatím nemá dost textu v prezentacích.');
            $qs = Ai::test($text, max(3, min(30, (int) ($in['count'] ?? 10))));
            $out = [];
            foreach ($qs as $q) {
                $type = in_array($q['type'] ?? '', ['single', 'multi', 'truefalse'], true) ? $q['type'] : 'single';
                $expl = (string) ($q['explanation'] ?? '');
                if (!empty($q['slide'])) $expl .= ' [S' . (int) $q['slide'] . ']';
                $out[] = ['type' => $type, 'text' => (string) ($q['text'] ?? ''), 'explanation' => trim($expl), 'answers' => array_map(fn($a) => ['text' => (string) ($a['text'] ?? ''), 'correct' => !empty($a['correct'])], (array) ($q['answers'] ?? []))];
            }
            json_out(['ok' => true, 'questions' => $out]);
    }
    json_out(['error' => 'Neznámá akce.'], 404);
}

/** obrázek otázky/odpovědi – jen soubor z adresáře tohoto testu */
function test_img(int $tid, $v): ?string
{
    $v = trim((string) $v);
    if ($v === '' || !preg_match('~^tests/' . $tid . '/[a-f0-9]{16}\.(webp|gif)$~', $v) || !is_file(STORAGE . '/' . $v)) return null;
    return $v;
}

// ─────────────── chat (moderace) ───────────────

function api_admin_chat(array $p, array $in): void
{
    $act = $p[1] ?? ''; $id = (int) ($p[2] ?? 0);
    switch ($act) {
        case 'pin':
            $m = Db::one('SELECT * FROM chat_messages WHERE id = ?', [$id]);
            if (!$m) json_out(['error' => 'Zpráva neexistuje.'], 404);
            if (!$m['pinned']) Db::q('UPDATE chat_messages SET pinned = 0 WHERE subject_id = ?', [$m['subject_id']]);
            Db::q('UPDATE chat_messages SET pinned = ? WHERE id = ?', [$m['pinned'] ? 0 : 1, $id]);
            json_out(['ok' => true]);
        case 'mute':
            $h = max(0, min(24 * 365, (int) ($in['hours'] ?? 24)));
            Db::q('UPDATE chat_users SET muted_until = ? WHERE id = ?', [$h ? date('Y-m-d H:i:s', time() + $h * 3600) : null, $id]);
            json_out(['ok' => true]);
        case 'resolve':
            Db::q('UPDATE chat_reports SET resolved = 1 WHERE id = ?', [$id]);
            json_out(['ok' => true]);
        case 'lock':
            Db::q('UPDATE subjects SET chat_locked = ? WHERE id = ?', [!empty($in['locked']) ? 1 : 0, $id]);
            json_out(['ok' => true]);
        case 'clear':
            Db::q('DELETE FROM chat_messages WHERE subject_id = ?', [$id]);
            json_out(['ok' => true]);
    }
    json_out(['error' => 'Neznámá akce.'], 404);
}

function api_subject_admin(?int $id, string $act, array $in): void
{
    if ($act === 'sections') {
        // pořadí a zapnutí záložek menu předmětu (přetažením v obsahu předmětu)
        $order = array_values(array_unique(array_filter((array) ($in['order'] ?? []), fn($k) => isset(SECTIONS[$k]))));
        $on = array_flip(array_filter((array) ($in['on'] ?? []), fn($k) => isset(SECTIONS[$k])));
        $secs = array_values(array_filter($order, fn($k) => isset($on[$k])));
        Db::q('UPDATE subjects SET sections = ? WHERE id = ?', [implode(',', $secs), $id]);
        json_out(['ok' => true]);
    }
    if ($act === 'note-save' || $act === 'note-delete' || $act === 'note-sort' || $act === 'note-pin') {
        $nid = (int) ($in['id'] ?? 0);
        if ($act === 'note-delete') { Db::q('DELETE FROM subject_notes WHERE id = ? AND subject_id = ?', [$nid, $id]); json_out(['ok' => true]); }
        if ($act === 'note-sort') { foreach ((array) ($in['ids'] ?? []) as $i => $x) Db::q('UPDATE subject_notes SET sort = ? WHERE id = ? AND subject_id = ?', [$i, (int) $x, $id]); json_out(['ok' => true]); }
        if ($act === 'note-pin') { Db::q('UPDATE subject_notes SET pinned = ? WHERE id = ? AND subject_id = ?', [!empty($in['pinned']) ? 1 : 0, $nid, $id]); json_out(['ok' => true]); }
        $title = trim(mb_substr((string) ($in['title'] ?? ''), 0, 200));
        $body = trim(str_replace("\r", '', mb_substr((string) ($in['body'] ?? ''), 0, 4000)));
        $url = trim(mb_substr((string) ($in['url'] ?? ''), 0, 1000));
        if ($url !== '' && !preg_match('~^https?://~i', $url)) $url = 'https://' . $url;
        if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) json_out(['error' => 'Odkaz nevypadá jako webová adresa.'], 422);
        if ($title === '' && $body === '' && $url === '') json_out(['error' => 'Lísteček je prázdný – napište aspoň nadpis nebo text.'], 422);
        $color = in_array($in['color'] ?? '', ['yellow', 'pink', 'blue', 'green', 'purple', 'orange'], true) ? $in['color'] : 'yellow';
        $row = ['title' => $title, 'body' => $body ?: null, 'url' => $url ?: null, 'color' => $color, 'pinned' => !empty($in['pinned']) ? 1 : 0];
        if ($nid && Db::val('SELECT 1 FROM subject_notes WHERE id = ? AND subject_id = ?', [$nid, $id])) Db::update('subject_notes', $row + ['updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$nid]);
        else { Db::q('UPDATE subject_notes SET sort = sort + 1 WHERE subject_id = ?', [$id]); $nid = Db::insert('subject_notes', $row + ['subject_id' => $id, 'sort' => 0]); }
        json_out(['ok' => true, 'id' => $nid]);
    }
    if ($act === 'sort') {
        foreach ((array) ($in['ids'] ?? []) as $i => $x) Db::q('UPDATE subjects SET sort = ? WHERE id = ?', [$i, (int) $x]);
        json_out(['ok' => true]);
    }
    if ($act === 'toggle') {
        $on = !empty($in['enabled']) ? 1 : 0;
        Db::q('UPDATE subjects SET enabled = ? WHERE id = ?', [$on, $id]);
        json_out(['ok' => true, 'enabled' => $on]);
    }
    if ($act === 'restore') { Db::q('UPDATE subjects SET deleted_at = NULL WHERE id = ?', [$id]); json_out(['ok' => true]); }
    if ($act === 'duplicate') {
        $s = Db::one('SELECT * FROM subjects WHERE id = ?', [$id]);
        unset($s['id'], $s['created_at'], $s['updated_at']);
        $s['name'] .= ' (kopie)'; $s['slug'] = slugify($s['name']) . '-' . substr(bin2hex(random_bytes(2)), 0, 4); $s['status'] = 'draft';
        $nid = Db::insert('subjects', $s);
        foreach (['subject_aliases' => ['name', 'sort'], 'subject_codes' => ['code', 'note', 'sort']] as $t => $cols) foreach (Db::all("SELECT * FROM $t WHERE subject_id = ?", [$id]) as $r) Db::insert($t, ['subject_id' => $nid] + array_intersect_key($r, array_flip($cols)));
        foreach (Db::all('SELECT * FROM subject_presentation WHERE subject_id = ?', [$id]) as $r) Db::insert('subject_presentation', ['subject_id' => $nid, 'presentation_id' => $r['presentation_id'], 'sort' => $r['sort']]);
        json_out(['ok' => true, 'id' => $nid]);
    }
    if ($act === 'code') {
        json_out(['ok' => true, 'code' => Access::generateCode()]);
    }
    if ($act === 'teams') {
        $s = Db::one('SELECT * FROM subjects WHERE id = ?', [$id]);
        if (!$s) json_out(['error' => 'Předmět neexistuje.'], 404);
        $url = trim(str_replace("\r", '', (string) ($in['webhook'] ?? '')));
        foreach (preg_split('~\n~', $url) as $ln) if (trim($ln) !== '' && !Teams::hooks($ln)) throw new RuntimeException('Řádek „' . mb_strimwidth(trim($ln), 0, 60, '…') . '“ neobsahuje adresu začínající https://.');
        foreach (Teams::hooks($url) as $h) if (!Teams::validUrl($h['url'])) throw new RuntimeException('Adresa u „' . $h['name'] . '“ nevypadá jako webhook z Teams. Zkopírujte celou adresu z pracovního postupu – obsahuje powerplatform.com nebo logic.azure.com.');
        $ev = array_values(array_intersect((array) ($in['events'] ?? []), array_keys(Teams::EVENTS)));
        if (!empty($in['auto'])) $ev[] = 'auto';
        $wasOn = Teams::enabled($s);
        Db::q('UPDATE subjects SET teams_webhook = ?, teams_events = ?, teams_base = ? WHERE id = ?', [$url !== '' ? $url : null, implode(',', $ev), rtrim(abs_url(''), '/'), $id]);
        if ($url !== '' && (!$wasOn || !empty($in['seed']))) Teams::seed((int) $id); // stávající obsah neoznamovat
        json_out(['ok' => true]);
    }
    if ($act === 'teams-send' || $act === 'teams-skip') {
        $s = Db::one('SELECT * FROM subjects WHERE id = ?', [$id]);
        if (!$s || !Teams::enabled($s)) throw new RuntimeException('Nejdřív nastavte adresu webhooku z Teams.');
        $keys = array_map('strval', (array) ($in['items'] ?? []));
        if ($act === 'teams-skip') { Teams::mark((int) $id, $keys); json_out(['ok' => true]); }
        [$ok, $msg] = Teams::announce($s, $keys, (string) ($in['message'] ?? ''));
        if (!$ok) throw new RuntimeException($msg);
        json_out(['ok' => true, 'msg' => $msg]);
    }
    if ($act === 'teams-message') {
        // vlastní zpráva studentům: do Teams (vybrané kanály, případně i další předměty) a/nebo jako oznámení na stránce předmětu
        $title = trim((string) ($in['title'] ?? '')); $text = trim((string) ($in['text'] ?? ''));
        if ($title === '' && $text === '') throw new RuntimeException('Napište text zprávy.');
        $until = match ((string) ($in['notice'] ?? '')) { 'today' => date('Y-m-d 23:59:59'), 'tomorrow' => date('Y-m-d 23:59:59', strtotime('+1 day')), 'week' => date('Y-m-d 23:59:59', strtotime('+7 days')), default => null };
        $ids = array_values(array_unique(array_merge([(int) $id], array_map('intval', (array) ($in['also'] ?? [])))));
        $out = []; $okAny = false; $teams = !empty($in['teams']);
        foreach ($ids as $sid2) {
            $s2 = Db::one('SELECT * FROM subjects WHERE id = ?', [$sid2]);
            if (!$s2) continue;
            if ($until) Db::q('UPDATE subjects SET notice = ?, notice_until = ? WHERE id = ?', [json_encode(['title' => mb_substr($title, 0, 200), 'text' => mb_substr($text, 0, 3000), 'urgent' => !empty($in['urgent'])], JSON_UNESCAPED_UNICODE), $until, $sid2]);
            if ($teams && Teams::enabled($s2)) {
                [$ok, $msg] = Teams::message($s2, $title, $text, !empty($in['urgent']), $sid2 === (int) $id ? (array) ($in['hooks'] ?? []) : []);
                $out[] = $s2['name'] . ': ' . ($ok ? $msg : '❌ ' . $msg);
                if ($ok) $okAny = true;
            } elseif ($until) { $okAny = true; }
        }
        if ($until) $okAny = true;
        if (!$okAny) throw new RuntimeException($out ? implode(' · ', $out) : 'Zvolte, kam zprávu poslat (Teams nebo stránka předmětu).');
        json_out(['ok' => true, 'msg' => ($out ? implode(' · ', $out) : 'Oznámení zveřejněno.') . ($until ? ' Oznámení na stránce předmětu do ' . date('j. n. H:i', strtotime($until)) . '.' : '')]);
    }
    if ($act === 'notice-off') {
        Db::q('UPDATE subjects SET notice = NULL, notice_until = NULL WHERE id = ?', [$id]);
        json_out(['ok' => true]);
    }
    if ($act === 'teams-test') {
        $s = Db::one('SELECT * FROM subjects WHERE id = ?', [$id]);
        $url = trim((string) ($in['webhook'] ?? '')) ?: (string) ($s['teams_webhook'] ?? '');
        if (!Teams::hooks($url)) throw new RuntimeException('Nejdřív vložte adresu webhooku.');
        foreach (Teams::hooks($url) as $h) if (!Teams::validUrl($h['url'])) throw new RuntimeException('Adresa u „' . $h['name'] . '“ nevypadá jako webhook z Teams.');
        [$ok, $msg] = Teams::postAll($url, Teams::card('👋 Zkušební zpráva z „Pro studenty“', 'Propojení funguje. Sem budou chodit upozornění na nové lekce, prezentace, videa a materiály předmětu.', abs_url('p/' . $s['slug']), 'Otevřít předmět', (string) $s['name']));
        if (!$ok) throw new RuntimeException($msg);
        json_out(['ok' => true, 'msg' => $msg]);
    }
    if ($act === 'welcome') {
        $t = trim(str_replace("\r", '', (string) ($in['welcome'] ?? '')));
        Db::q('UPDATE subjects SET welcome = ? WHERE id = ?', [$t !== '' ? $t : null, $id]);
        json_out(['ok' => true]);
    }
    if ($act === 'ai-welcome') {
        $s = Db::one('SELECT name FROM subjects WHERE id = ?', [$id]);
        if (!$s) json_out(['error' => 'Předmět neexistuje.'], 404);
        $ctx = subject_ai_context((int) $id);
        if (mb_strlen($ctx) < 100) throw new RuntimeException('V předmětu je zatím málo obsahu, ze kterého by AI vycházela.');
        @set_time_limit(180);
        json_out(['ok' => true, 'welcome' => Ai::lessonWelcome((string) $s['name'], '', mb_substr($ctx, 0, 30000), (string) ($in['instructions'] ?? ''))]);
    }
    if ($act === 'ai-syllabus') {
        $s = Db::one('SELECT * FROM subjects WHERE id = ?', [$id]);
        if (!$s) json_out(['error' => 'Předmět neexistuje.'], 404);
        $ctx = subject_ai_context((int) $id);
        if (mb_strlen($ctx) < 200) throw new RuntimeException('V předmětu je zatím málo podkladů – nahrajte nejdřív prezentace.');
        @set_time_limit(240);
        json_out(['ok' => true, 'syllabus' => Ai::syllabus((string) $s['name'], $ctx, (string) ($in['instructions'] ?? ''))]);
    }
    if ($act === 'syllabus') {
        $txt = trim(str_replace("\r", '', (string) ($in['syllabus'] ?? '')));
        Db::q('UPDATE subjects SET syllabus = ? WHERE id = ?', [$txt !== '' ? $txt : null, $id]);
        json_out(['ok' => true, 'html' => simple_md($txt)]);
    }
    if ($act === 'md-preview') json_out(['ok' => true, 'html' => simple_md((string) ($in['text'] ?? ''))]);
    json_out(['error' => 'Neznámá akce.'], 404);
}

/**
 * Hlasy ElevenLabs: GET admin/api/voices = seznam pro klíč z konfigurace,
 * POST admin/api/voices/select {voice_id} = uložit hlas,
 * POST admin/api/voices/try {voice_id} = krátká česká ukázka (MP3 v base64).
 */
function api_voices(string $act, array $in): void
{
    if (!Ai::elevenKey()) json_out(['error' => 'V konfiguraci chybí klíč ElevenLabs (elevenlabs_key).', 'nokey' => true], 422);
    if ($act === 'models') json_out(['ok' => true, 'current' => (string) setting('eleven_model', 'eleven_multilingual_v2'), 'models' => Ai::models(!empty($_GET['fresh']))]);
    if ($act === '' || $act === 'list') {
        json_out(['ok' => true, 'current' => (string) setting('eleven_voice_id', ''), 'voices' => Ai::voices(!empty($_GET['fresh']))]);
    }
    $vid = trim((string) ($in['voice_id'] ?? ''));
    if ($vid !== '' && !preg_match('~^[A-Za-z0-9_-]{6,64}$~', $vid)) throw new RuntimeException('Neplatné ID hlasu.');
    if ($act === 'select') {
        set_setting('eleven_voice_id', $vid);
        $name = '';
        try { foreach (Ai::voices() as $v) if ($v['id'] === $vid) $name = $v['name']; } catch (Throwable $e) { /* název není nutný */ }
        json_out(['ok' => true, 'current' => $vid, 'name' => $name]);
    }
    if ($act === 'try') {
        if ($vid === '') throw new RuntimeException('Vyberte hlas.');
        $text = trim((string) ($in['text'] ?? '')) ?: 'Dobrý den, vítejte u výkladu ke slajdu. Takhle bude znít komentář k prezentaci.';
        $text = mb_substr($text, 0, 300);
        @set_time_limit(90);
        json_out(['ok' => true, 'audio' => 'data:audio/mpeg;base64,' . base64_encode(Ai::tts($text, $vid, (array) ($in['opts'] ?? [])))]);
    }
    json_out(['error' => 'Neznámá akce.'], 404);
}


// ─────────────── co bych měl/a umět (výstupy z učení) ───────────────

function api_outcome(?int $id, string $act, array $in): void
{
    $clean = function ($v, int $max) { $v = trim((string) $v); return $v === '' ? null : mb_substr($v, 0, $max); };
    $link = function ($v) {
        $v = trim((string) $v);
        if ($v === '') return null;
        if (preg_match('~^p/[a-z0-9-]+[a-z0-9/?=&#_-]*$~i', $v) || preg_match('~^https?://\S+$~i', $v)) return mb_substr($v, 0, 500);
        if (preg_match('~^www\.\S+$~i', $v)) return 'https://' . $v;
        throw new RuntimeException('Odkaz musí být webová adresa (https://…) nebo vybraný obsah předmětu.');
    };
    if ($act === 'sort') {
        foreach ((array) ($in['ids'] ?? []) as $i => $x) Db::q('UPDATE outcomes SET sort = ? WHERE id = ?', [$i, (int) $x]);
        json_out(['ok' => true]);
    }
    if ($act === 'bulk') { // řádky; „# Téma“ začne novou skupinu
        $sid = (int) ($in['subject_id'] ?? 0); $topic = $clean($in['topic'] ?? '', 200); $n = 0;
        $sort = next_sort('outcomes', 'subject_id', $sid);
        foreach (preg_split('~\R~u', (string) ($in['text'] ?? '')) as $l) {
            $l = trim($l);
            if ($l === '') continue;
            if (preg_match('~^#+\s*(.+)$~u', $l, $m)) { $topic = mb_substr(trim($m[1]), 0, 200); continue; }
            $l = preg_replace('~^([-*•–]|\d+[.)])\s*~u', '', $l);
            if ($l === '') continue;
            Db::insert('outcomes', ['subject_id' => $sid, 'topic' => $topic, 'text' => mb_substr($l, 0, 600), 'sort' => $sort++]); $n++;
        }
        json_out(['ok' => true, 'count' => $n]);
    }
    if ($act === 'delete') { Db::q('DELETE FROM outcomes WHERE id = ?', [$id]); json_out(['ok' => true]); }
    if ($act !== 'save') json_out(['error' => 'Neznámá akce.'], 404);
    $row = [];
    if (!$id || array_key_exists('text', $in)) { $row['text'] = $clean($in['text'] ?? '', 600); if (!$row['text']) throw new RuntimeException('Napište, co by měl student umět.'); }
    if (!$id || array_key_exists('topic', $in)) $row['topic'] = $clean($in['topic'] ?? '', 200);
    if (!$id || array_key_exists('link', $in)) {
        $l = $link($in['link'] ?? '');
        if ($l && !empty($in['slide']) && str_contains($l, '/prezentace/') && ctype_digit((string) $in['slide'])) $l .= '#' . (int) $in['slide'];
        $row['link'] = $l;
    }
    if ($id) { if ($row) Db::update('outcomes', $row, 'id = ?', [$id]); json_out(['ok' => true, 'id' => $id]); }
    $sid = (int) ($in['subject_id'] ?? 0);
    $row['subject_id'] = $sid; $row['sort'] = next_sort('outcomes', 'subject_id', $sid);
    json_out(['ok' => true, 'id' => Db::insert('outcomes', $row)]);
}


// ─────────────── lekce ───────────────

function api_lesson(?int $id, string $act, array $in): void
{
    if ($act === 'create') {
        $sid = (int) ($in['subject_id'] ?? 0);
        $title = mb_substr(trim((string) ($in['title'] ?? '')), 0, 200);
        if ($title === '') throw new RuntimeException('Napište název lekce.');
        $lid = Db::insert('lessons', ['subject_id' => $sid, 'title' => $title, 'sort' => next_sort('lessons', 'subject_id', $sid)]);
        json_out(['ok' => true, 'id' => $lid]);
    }
    if ($act === 'sort') {
        foreach ((array) ($in['ids'] ?? []) as $i => $x) Db::q('UPDATE lessons SET sort = ? WHERE id = ?', [$i, (int) $x]);
        json_out(['ok' => true]);
    }
    $l = Db::one('SELECT * FROM lessons WHERE id = ?', [(int) $id]);
    if (!$l) json_out(['error' => 'Lekce neexistuje.'], 404);
    switch ($act) {
        case 'save':
            $row = [];
            if (array_key_exists('title', $in)) { $row['title'] = mb_substr(trim((string) $in['title']), 0, 200) ?: $l['title']; }
            if (array_key_exists('intro', $in)) { $t = trim(str_replace("\r", '', (string) $in['intro'])); $row['intro'] = $t !== '' ? $t : null; }
            if (array_key_exists('welcome', $in)) { $t = trim(str_replace("\r", '', (string) $in['welcome'])); $row['welcome'] = $t !== '' ? $t : null; }
            if (array_key_exists('published', $in)) $row['published'] = !empty($in['published']) && $in['published'] !== '0' ? 1 : 0;
            if ($row) Db::update('lessons', $row, 'id = ?', [$l['id']]);
            json_out(['ok' => true, 'html' => array_key_exists('intro', $in) ? simple_md((string) ($row['intro'] ?? '')) : null]);
        case 'ai-welcome':
            $s = Db::one('SELECT name FROM subjects WHERE id = ?', [$l['subject_id']]);
            $parts = [];
            if ($l['intro']) $parts[] = "Průvodce studiem:\n" . $l['intro'];
            foreach (lesson_items((int) $l['id']) as $it) {
                if ($it['type'] === 'text') { $parts[] = trim(($it['title'] ? $it['title'] . ': ' : '') . (string) $it['body']); continue; }
                $r = $it['ref']; if (!$r) continue;
                $parts[] = (LESSON_TYPES[$it['type']] ?? $it['type']) . ': ' . ($r['title'] ?? '') . ($it['body'] ? ' – ' . $it['body'] : '');
                if ($it['type'] === 'pres') $parts[] = mb_substr(subject_text((int) $l['subject_id'], (int) $r['id']), 0, 12000);
            }
            if (!$parts) throw new RuntimeException('Lekce je zatím prázdná – přidejte do ní obsah, ať má AI z čeho vycházet.');
            @set_time_limit(180);
            json_out(['ok' => true, 'welcome' => Ai::lessonWelcome((string) $s['name'], (string) $l['title'], implode("\n\n", $parts), (string) ($in['instructions'] ?? ''))]);
        case 'delete':
            Db::q('DELETE FROM lessons WHERE id = ?', [$l['id']]);
            json_out(['ok' => true]);
        case 'duplicate':
            $nid = Db::insert('lessons', ['subject_id' => $l['subject_id'], 'title' => mb_substr($l['title'] . ' (kopie)', 0, 200), 'intro' => $l['intro'], 'welcome' => $l['welcome'] ?? null, 'published' => 0, 'sort' => next_sort('lessons', 'subject_id', (int) $l['subject_id'])]);
            foreach (Db::all('SELECT * FROM lesson_items WHERE lesson_id = ? ORDER BY sort, id', [$l['id']]) as $it) Db::insert('lesson_items', ['lesson_id' => $nid, 'type' => $it['type'], 'ref_id' => $it['ref_id'], 'title' => $it['title'], 'body' => $it['body'], 'featured' => (int) ($it['featured'] ?? 0), 'sort' => $it['sort']]);
            json_out(['ok' => true, 'id' => $nid]);
        case 'add': // přidání položky
            $type = (string) ($in['type'] ?? '');
            if (!isset(LESSON_TYPES[$type])) throw new RuntimeException('Neznámý druh položky.');
            $ref = null;
            if ($type !== 'text') {
                $ref = (int) ($in['ref_id'] ?? 0);
                if (!isset(lesson_sources((int) $l['subject_id'])[$type][$ref])) throw new RuntimeException('Vyberte, co se má do lekce vložit.');
            }
            $title = mb_substr(trim((string) ($in['title'] ?? '')), 0, 200) ?: null;
            $body = trim(str_replace("\r", '', (string) ($in['body'] ?? ''))) ?: null;
            if ($type === 'text' && !$title && !$body) throw new RuntimeException('Napište text.');
            $iid = Db::insert('lesson_items', ['lesson_id' => $l['id'], 'type' => $type, 'ref_id' => $ref, 'title' => $title, 'body' => $body, 'sort' => next_sort('lesson_items', 'lesson_id', (int) $l['id'])]);
            json_out(['ok' => true, 'id' => $iid]);
    }
    json_out(['error' => 'Neznámá akce.'], 404);
}

function api_lesson_item(?int $id, string $act, array $in): void
{
    if ($act === 'sort') {
        foreach ((array) ($in['ids'] ?? []) as $i => $x) Db::q('UPDATE lesson_items SET sort = ? WHERE id = ?', [$i, (int) $x]);
        json_out(['ok' => true]);
    }
    $it = Db::one('SELECT * FROM lesson_items WHERE id = ?', [(int) $id]);
    if (!$it) json_out(['error' => 'Položka neexistuje.'], 404);
    if ($act === 'delete') { Db::q('DELETE FROM lesson_items WHERE id = ?', [$it['id']]); json_out(['ok' => true]); }
    if ($act === 'save') {
        $row = [];
        if (array_key_exists('title', $in)) $row['title'] = mb_substr(trim((string) $in['title']), 0, 200) ?: null;
        if (array_key_exists('body', $in)) $row['body'] = trim(str_replace("\r", '', (string) $in['body'])) ?: null;
        if (array_key_exists('featured', $in)) $row['featured'] = !empty($in['featured']) && $it['type'] !== 'text' ? 1 : 0;
        if ($row) Db::update('lesson_items', $row, 'id = ?', [$it['id']]);
        json_out(['ok' => true]);
    }
    json_out(['error' => 'Neznámá akce.'], 404);
}


/** datum zveřejnění z formuláře (YYYY-MM-DD nebo YYYY-MM-DDTHH:MM) → DATETIME, prázdné = hned */
function vis_date(string $v): ?string
{
    $v = trim($v);
    if ($v === '') return null;
    $t = strtotime(str_replace('T', ' ', $v));
    if (!$t) throw new RuntimeException('Neplatné datum zveřejnění.');
    return date('Y-m-d H:i:s', $t);
}

/** Otázky v kurzu: /admin/api/qa/{subjectId}[/list|reply|pin|status|delete] */
function api_admin_qa(int $sid, string $act, array $in): void
{
    if (!Db::val('SELECT 1 FROM subjects WHERE id = ?', [$sid])) json_out(['error' => 'Předmět neexistuje.'], 404);
    $qid = (int) ($in['id'] ?? 0);
    $q = $qid ? Db::one('SELECT * FROM subject_questions WHERE id = ? AND subject_id = ?', [$qid, $sid]) : null;
    if ($act !== '' && $act !== 'list' && !$q) json_out(['error' => 'Otázka neexistuje.'], 404);
    switch ($act) {
        case '': case 'list': break;
        case 'reply':
            $ans = trim(str_replace("\r", '', mb_substr((string) ($in['answer'] ?? ''), 0, 5000)));
            $pin = array_key_exists('pinned', $in) ? (int) (bool) $in['pinned'] : (int) $q['pinned'];
            if ($ans === '') Db::q("UPDATE subject_questions SET answer = NULL, pinned = ?, status = IF(status = 'answered', 'new', status), answered_at = NULL WHERE id = ?", [$pin, $q['id']]);
            else Db::q("UPDATE subject_questions SET answer = ?, pinned = ?, status = 'answered', answered_at = COALESCE(answered_at, NOW()) WHERE id = ?", [$ans, $pin, $q['id']]);
            break;
        case 'pin': Db::q('UPDATE subject_questions SET pinned = ? WHERE id = ?', [(int) (bool) ($in['pinned'] ?? 0), $q['id']]); break;
        case 'edit':
            $t = trim(preg_replace('~[ \t]+~u', ' ', mb_substr((string) ($in['text'] ?? ''), 0, 1000)));
            if (mb_strlen($t) < 3) json_out(['error' => 'Otázka je příliš krátká.'], 422);
            Db::q('UPDATE subject_questions SET text = ? WHERE id = ?', [$t, $q['id']]);
            break;
        case 'status':
            $st = (string) ($in['status'] ?? '');
            if (!in_array($st, CourseQa::STATUSES, true)) json_out(['error' => 'Neplatný stav.'], 422);
            Db::q('UPDATE subject_questions SET status = ?, pinned = IF(? = \'answered\', pinned, 0), answered_at = IF(? = \'answered\', COALESCE(answered_at, NOW()), answered_at) WHERE id = ?', [$st, $st, $st, $q['id']]);
            break;
        case 'delete': Db::q('DELETE FROM subject_questions WHERE id = ?', [$q['id']]); break;
        default: json_out(['error' => 'Neznámá akce.'], 404);
    }
    json_out(['ok' => true, 'questions' => CourseQa::list($sid, null, true), 'stats' => CourseQa::stats($sid)]);
}

/** Hodnocení předmětu: /admin/api/rating/{subjectId}[/list|hide|delete] */
function api_admin_rating(int $sid, string $act, array $in): void
{
    if (!Db::val('SELECT 1 FROM subjects WHERE id = ?', [$sid])) json_out(['error' => 'Předmět neexistuje.'], 404);
    $rid = (int) ($in['id'] ?? 0);
    if ($act === 'hide') Db::q('UPDATE subject_ratings SET hidden = ? WHERE id = ? AND subject_id = ?', [!empty($in['hidden']) ? 1 : 0, $rid, $sid]);
    elseif ($act === 'delete') Db::q('DELETE FROM subject_ratings WHERE id = ? AND subject_id = ?', [$rid, $sid]);
    elseif ($act === 'clear') Db::q('DELETE FROM subject_ratings WHERE subject_id = ?', [$sid]);
    elseif ($act !== '' && $act !== 'list') json_out(['error' => 'Neznámá akce.'], 404);
    $rows = Db::all('SELECT id, stars, good, improve, hidden, COALESCE(updated_at, created_at) at FROM subject_ratings WHERE subject_id = ? ORDER BY COALESCE(updated_at, created_at) DESC', [$sid]);
    json_out(['ok' => true, 'ratings' => array_map(fn($r) => ['id' => (int) $r['id'], 'stars' => (int) $r['stars'], 'good' => (string) $r['good'], 'improve' => (string) $r['improve'], 'hidden' => (bool) $r['hidden'], 'at' => $r['at']], $rows)]);
}
