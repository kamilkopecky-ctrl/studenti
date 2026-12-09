<?php
declare(strict_types=1);

function api_subject(int $sid): array
{
    $s = Db::one('SELECT * FROM subjects WHERE id = ? AND deleted_at IS NULL', [$sid]);
    if (!$s || !Access::canView($s)) json_out(['error' => 'Nemáte přístup k tomuto předmětu.'], 403);
    return $s;
}

function same_origin_check(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin && parse_url($origin, PHP_URL_HOST) !== ($_SERVER['HTTP_HOST'] ?? '') && parse_url($origin, PHP_URL_HOST) . ':' . parse_url($origin, PHP_URL_PORT) !== ($_SERVER['HTTP_HOST'] ?? '')) json_out(['error' => 'Neplatný původ požadavku.'], 403);
}

function api_me(): void
{
    $u = Access::chatUser();
    json_out(['nick' => $u['nickname'], 'avatar' => $u['avatar'], 'avatars' => Nick::AVATARS, 'teacher' => is_admin() ? teacher() + ['photo' => media_url(teacher()['avatar'])] : null]);
}

function api_nick(): void
{
    csrf_check();
    $u = Access::chatUser();
    $in = json_in();
    if (!empty($in['random'])) {
        $idx = isset($in['animal']) ? array_search($in['animal'], array_column(Nick::ANIMALS, 2), true) : null;
        [$nick, $av] = Nick::random($idx === false ? null : $idx);
        json_out(['nick' => $nick, 'avatar' => $av, 'preview' => true]);
    }
    $nick = trim((string) ($in['nick'] ?? ''));
    $av = (string) ($in['avatar'] ?? $u['avatar']);
    if (!in_array($av, Nick::AVATARS, true)) $av = $u['avatar'];
    if ($nick !== $u['nickname']) {
        if ($err = Nick::valid($nick)) json_out(['error' => $err], 422);
        if ($u['nick_changed_at'] && strtotime($u['nick_changed_at']) > time() - 600 && empty($in['first'])) json_out(['error' => 'Přezdívku jde měnit nejvýš jednou za 10 minut.'], 429);
        if (Db::val('SELECT 1 FROM chat_users WHERE nickname = ? AND id <> ?', [$nick, $u['id']])) json_out(['error' => 'Tuhle přezdívku už někdo má.'], 409);
        Db::q('UPDATE chat_users SET nickname = ?, avatar = ?, nick_changed_at = NOW() WHERE id = ?', [$nick, $av, $u['id']]);
    } else {
        Db::q('UPDATE chat_users SET avatar = ? WHERE id = ?', [$av, $u['id']]);
    }
    json_out(['nick' => $nick, 'avatar' => $av]);
}

function api_presence(): void
{
    csrf_check();
    $in = json_in();
    $sid = (int) ($in['subject'] ?? 0);
    api_subject($sid);
    $u = Access::chatUser();
    $action = (string) ($in['action'] ?? 'ping');
    if ($action === 'leave') Db::q('DELETE FROM presence WHERE subject_id = ? AND chat_user_id = ?', [$sid, $u['id']]);
    elseif ($action === 'ping' && !is_admin()) {
        Db::q('INSERT INTO presence (subject_id, chat_user_id, last_activity) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE last_activity = NOW()', [$sid, $u['id']]);
        Stats::learner($sid, (int) $u['id']);
    }
    $seen = (int) ($in['seen'] ?? 0);
    $unread = $seen > 0 ? (int) Db::val('SELECT COUNT(*) FROM chat_messages WHERE subject_id = ? AND id > ? AND deleted_at IS NULL AND (chat_user_id IS NULL OR chat_user_id <> ?)', [$sid, $seen, $u['id']]) : 0;
    json_out(['online' => Stats::onlineCount($sid), 'unread' => min($unread, 99), 'last' => (int) Db::val('SELECT MAX(id) FROM chat_messages WHERE subject_id = ?', [$sid])]);
}

function api_event(): void
{
    same_origin_check();
    $in = json_in();
    $type = preg_replace('~[^a-z_]~', '', (string) ($in['type'] ?? ''));
    $ot = preg_replace('~[^a-z_]~', '', (string) ($in['object_type'] ?? ''));
    if (!$type || !in_array($type, ['slide', 'audio', 'autoplay', 'play', 'click', 'download', 'open', 'view'], true)) json_out(['ok' => false]);
    if (is_admin()) json_out(['ok' => true]);
    $src = in_array($in['source'] ?? 'web', ['web', 'share', 'embed'], true) ? $in['source'] : 'web';
    Stats::track($type, $ot ?: null, isset($in['object_id']) ? (int) $in['object_id'] : null, isset($in['sub']) ? (int) $in['sub'] : null, isset($in['value']) ? (int) $in['value'] : null, $src);
    json_out(['ok' => true]);
}

// ───────────── chat ─────────────

function chat_payload(array $rows, ?array $me): array
{
    if (!$rows) return [];
    $ids = implode(',', array_map(fn($r) => (int) $r['id'], $rows));
    $react = [];
    foreach (Db::all("SELECT message_id, emoji, COUNT(*) n, SUM(chat_user_id = ?) mine FROM chat_reactions WHERE message_id IN ($ids) GROUP BY message_id, emoji", [$me['id'] ?? 0]) as $r) {
        $react[$r['message_id']][] = ['e' => $r['emoji'], 'n' => (int) $r['n'], 'mine' => (bool) $r['mine']];
    }
    $t = teacher();
    $out = [];
    foreach ($rows as $r) {
        $isT = $r['admin_id'] !== null;
        $m = [
            'id' => (int) $r['id'],
            'name' => $isT ? $t['name'] : $r['nickname'],
            'avatar' => $isT ? null : $r['avatar'],
            'photo' => $isT ? media_url($r['admin_avatar'] ?: $t['avatar']) : null,
            'teacher' => $isT,
            'mine' => $isT ? is_admin() && (int) $r['admin_id'] === (int) ($_SESSION['admin_id'] ?? 0) : ($me && (int) $r['chat_user_id'] === (int) $me['id'] && !is_admin()),
            'body' => $r['deleted_at'] ? null : $r['body'],
            'deleted' => (bool) $r['deleted_at'],
            'pinned' => (bool) $r['pinned'],
            'edited' => (bool) $r['edited_at'],
            'at' => date('c', strtotime($r['created_at'])),
            'reactions' => $react[$r['id']] ?? [],
            'uid' => $isT ? null : (int) $r['chat_user_id'],
        ];
        if ($r['reply_to_id']) {
            $q = Db::one('SELECT m.body, m.deleted_at, m.admin_id, u.nickname FROM chat_messages m LEFT JOIN chat_users u ON u.id = m.chat_user_id WHERE m.id = ?', [$r['reply_to_id']]);
            if ($q) $m['reply'] = ['id' => (int) $r['reply_to_id'], 'name' => $q['admin_id'] ? $t['name'] : $q['nickname'], 'body' => $q['deleted_at'] ? '(smazáno)' : mb_strimwidth($q['body'], 0, 90, '…')];
        }
        if ($r['slide_id']) {
            $sl = Db::one('SELECT sl.id, sl.presentation_id, sl.sort, p.title FROM slides sl JOIN presentations p ON p.id = sl.presentation_id WHERE sl.id = ?', [$r['slide_id']]);
            if ($sl) {
                $n = (int) Db::val('SELECT COUNT(*) FROM slides WHERE presentation_id = ? AND hidden = 0 AND sort <= ?', [$sl['presentation_id'], $sl['sort']]);
                $m['slide'] = ['pres' => (int) $sl['presentation_id'], 'n' => $n, 'title' => $sl['title']];
            }
        }
        $out[] = $m;
    }
    return $out;
}

function chat_rows(string $where, array $p, int $limit = 60): array
{
    return Db::all("SELECT m.*, u.nickname, u.avatar, a.avatar admin_avatar FROM chat_messages m LEFT JOIN chat_users u ON u.id = m.chat_user_id LEFT JOIN admins a ON a.id = m.admin_id WHERE $where ORDER BY m.id DESC LIMIT $limit", $p);
}

function api_chat_list(string $sid): void
{
    $s = api_subject((int) $sid);
    if (!$s['chat_enabled'] && !is_admin()) json_out(['error' => 'Chat je vypnutý.'], 403);
    $me = Access::chatUser();
    $after = (int) ($_GET['after'] ?? 0);
    $before = (int) ($_GET['before'] ?? 0);
    $since = (string) ($_GET['since'] ?? '');
    $now = Db::val('SELECT NOW()');
    if ($before) $rows = chat_rows('m.subject_id = ? AND m.id < ?', [$s['id'], $before], 40);
    elseif ($after) {
        $rows = chat_rows('m.subject_id = ? AND (m.id > ? OR m.updated_at >= ?)', [$s['id'], $after, preg_match('~^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$~', $since) ? $since : $now], 200);
    } else $rows = chat_rows('m.subject_id = ?', [$s['id']], 60);
    $rows = array_reverse($rows);
    $pinned = Db::one('SELECT id, body FROM chat_messages WHERE subject_id = ? AND pinned = 1 AND deleted_at IS NULL ORDER BY id DESC LIMIT 1', [$s['id']]);
    $m = Stats::onlineMinutes();
    $online = Db::all("SELECT u.nickname, u.avatar FROM presence p JOIN chat_users u ON u.id = p.chat_user_id WHERE p.subject_id = ? AND p.last_activity > NOW() - INTERVAL $m MINUTE ORDER BY p.last_activity DESC LIMIT 60", [$s['id']]);
    json_out([
        'messages' => chat_payload($rows, $me), 'now' => $now, 'pinned' => $pinned ? ['id' => (int) $pinned['id'], 'body' => $pinned['body']] : null,
        'online' => $online, 'locked' => (bool) $s['chat_locked'], 'me' => ['nick' => $me['nickname'], 'avatar' => $me['avatar'], 'id' => (int) $me['id'], 'muted' => $me['muted_until'] && strtotime($me['muted_until']) > time()],
        'teacher' => is_admin(), 'more' => !$after && count($rows) >= 60,
    ]);
}

function api_chat_send(string $sid): void
{
    csrf_check();
    $s = api_subject((int) $sid);
    if (!$s['chat_enabled']) json_out(['error' => 'Chat je vypnutý.'], 403);
    $in = json_in();
    $body = trim(str_replace("\r", '', (string) ($in['body'] ?? '')));
    if ($body === '' || mb_strlen($body) > 1000) json_out(['error' => 'Zpráva musí mít 1 až 1000 znaků.'], 422);
    $row = ['subject_id' => (int) $s['id'], 'body' => $body];
    if (!empty($in['reply_to']) && Db::val('SELECT 1 FROM chat_messages WHERE id = ? AND subject_id = ?', [(int) $in['reply_to'], $s['id']])) $row['reply_to_id'] = (int) $in['reply_to'];
    if (!empty($in['slide_id']) && Db::val('SELECT 1 FROM slides sl JOIN subject_presentation sp ON sp.presentation_id = sl.presentation_id WHERE sl.id = ? AND sp.subject_id = ?', [(int) $in['slide_id'], $s['id']])) $row['slide_id'] = (int) $in['slide_id'];
    if (is_admin()) {
        $row['admin_id'] = (int) $_SESSION['admin_id'];
    } else {
        if ($s['chat_locked']) json_out(['error' => 'Chat je teď uzamčený, jde jen číst.'], 403);
        $u = Access::chatUser();
        if ($u['muted_until'] && strtotime($u['muted_until']) > time()) json_out(['error' => 'Psaní máte dočasně pozastavené učitelem.'], 403);
        $slow = max(3, (int) setting('chat_slowmode', '3'));
        if (Db::val("SELECT 1 FROM chat_messages WHERE chat_user_id = ? AND created_at > NOW() - INTERVAL $slow SECOND", [$u['id']])) json_out(['error' => 'Pomaleji, prosím – další zprávu můžete poslat za pár sekund.'], 429);
        if ((int) Db::val('SELECT COUNT(*) FROM chat_messages WHERE chat_user_id = ? AND created_at > NOW() - INTERVAL 5 MINUTE', [$u['id']]) >= 20) json_out(['error' => 'Poslali jste hodně zpráv. Zkuste to za chvíli.'], 429);
        if (Moderation::isBad($body)) json_out(['error' => 'Zpráva obsahuje nevhodné výrazy. Upravte ji prosím.'], 422);
        $row['chat_user_id'] = (int) $u['id'];
        Db::q('INSERT INTO presence (subject_id, chat_user_id, last_activity) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE last_activity = NOW()', [$s['id'], $u['id']]);
    }
    $id = Db::insert('chat_messages', $row);
    if (!is_admin() && Teams::auto($s)) Teams::notify($s, 'chat', (int) $id, '💬 Nová otázka v chatu', mb_strimwidth($body, 0, 400, '…'), 'p/' . $s['slug'] . '?tab=chat', 'Odpovědět v chatu');
    json_out(['ok' => true, 'id' => $id]);
}

function api_chat_action(string $mid, string $action): void
{
    csrf_check();
    $m = Db::one('SELECT * FROM chat_messages WHERE id = ?', [(int) $mid]);
    if (!$m) json_out(['error' => 'Zpráva neexistuje.'], 404);
    api_subject((int) $m['subject_id']);
    $u = Access::chatUser();
    $in = json_in();
    $mine = !is_admin() && (int) $m['chat_user_id'] === (int) $u['id'];
    switch ($action) {
        case 'reakce':
            $e = (string) ($in['emoji'] ?? '');
            if (!in_array($e, ['👍', '❤️', '😂', '🤔', '✅', '🙌', '😮', '👏'], true)) json_out(['error' => 'Neznámá reakce.'], 422);
            if (Db::val('SELECT 1 FROM chat_reactions WHERE message_id = ? AND chat_user_id = ? AND emoji = ?', [$m['id'], $u['id'], $e])) Db::q('DELETE FROM chat_reactions WHERE message_id = ? AND chat_user_id = ? AND emoji = ?', [$m['id'], $u['id'], $e]);
            else Db::insert('chat_reactions', ['message_id' => $m['id'], 'chat_user_id' => $u['id'], 'emoji' => $e]);
            Db::q('UPDATE chat_messages SET updated_at = NOW() WHERE id = ?', [$m['id']]);
            break;
        case 'nahlasit':
            if (!Db::val('SELECT 1 FROM chat_reports WHERE message_id = ? AND chat_user_id = ?', [$m['id'], $u['id']])) Db::insert('chat_reports', ['message_id' => $m['id'], 'chat_user_id' => $u['id']]);
            break;
        case 'smazat':
            if (!$mine && !is_admin()) json_out(['error' => 'Tuto zprávu nemůžete smazat.'], 403);
            Db::q('UPDATE chat_messages SET deleted_at = NOW(), pinned = 0 WHERE id = ?', [$m['id']]);
            break;
        case 'upravit':
            $body = trim((string) ($in['body'] ?? ''));
            if (!$mine && !(is_admin() && $m['admin_id'])) json_out(['error' => 'Tuto zprávu nemůžete upravit.'], 403);
            if (!is_admin() && strtotime($m['created_at']) < time() - 300) json_out(['error' => 'Zprávu jde upravit jen 5 minut po odeslání.'], 403);
            if ($body === '' || mb_strlen($body) > 1000) json_out(['error' => 'Zpráva musí mít 1 až 1000 znaků.'], 422);
            if (!is_admin() && Moderation::isBad($body)) json_out(['error' => 'Zpráva obsahuje nevhodné výrazy.'], 422);
            Db::q('UPDATE chat_messages SET body = ?, edited_at = NOW() WHERE id = ?', [$body, $m['id']]);
            break;
    }
    json_out(['ok' => true]);
}

// ───────────── testy ─────────────

function api_test_submit(string $tid): void
{
    csrf_check();
    $t = Db::one('SELECT * FROM tests WHERE id = ?', [(int) $tid]);
    if (!$t) json_out(['error' => 'Test neexistuje.'], 404);
    $s = api_subject((int) $t['subject_id']);
    $in = json_in();
    $given = is_array($in['answers'] ?? null) ? $in['answers'] : [];
    $qids = array_map('intval', array_keys($given));
    $asked = array_map('intval', (array) ($in['asked'] ?? $qids));
    if (!$asked) json_out(['error' => 'Žádné odpovědi.'], 422);
    $in_ = implode(',', array_map('intval', $asked));
    $qs = Db::all("SELECT * FROM questions WHERE test_id = ? AND id IN ($in_)", [$t['id']]);
    if (array_filter($qs, fn($q) => $q['type'] === 'ai')) @set_time_limit(180);
    $res = []; $score = 0; $detail = [];
    foreach ($qs as $q) {
        $g = $given[$q['id']] ?? $given[(string) $q['id']] ?? null;
        $correctIds = array_map('intval', array_column(Db::all('SELECT id FROM answers WHERE question_id = ? AND correct = 1', [$q['id']]), 'id'));
        $fb = null; $aiScore = null;
        if ($q['type'] === 'ai') {
            $g = trim((string) $g);
            if ($g === '') $ok = false;
            else {
                try { $r = Ai::grade((string) $q['text'], (string) ($q['rubric'] ?? ''), $g); $ok = $r['ok']; $fb = $r['feedback']; $aiScore = $r['score']; }
                catch (Throwable $e) { $ok = false; $fb = 'Odpověď se teď nepodařilo vyhodnotit (AI není dostupná). Porovnejte ji prosím se vzorovou odpovědí.'; }
            }
        } elseif ($q['type'] === 'sort') {
            $map = []; foreach (Db::all('SELECT id, correct FROM answers WHERE question_id = ?', [$q['id']]) as $a) $map[(int) $a['id']] = (int) $a['correct'];
            $gm = is_array($g) ? $g : [];
            $hit = 0; foreach ($map as $aid => $grp) if (isset($gm[$aid]) && (int) $gm[$aid] === $grp) $hit++;
            $ok = $map && $hit === count($map);
            $correctIds = $map; // id položky → správná skupina
            $fb = $map ? 'Správně zařazeno ' . $hit . ' z ' . count($map) . '.' : null;
        } elseif ($q['type'] === 'text') {
            $norm = fn($x) => mb_strtolower(trim(preg_replace('~\s+~u', ' ', (string) $x)));
            $variants = array_map($norm, explode('|', (string) $q['answer_text']));
            $ok = $g !== null && in_array($norm($g), $variants, true);
        } else {
            $gi = array_map('intval', (array) $g); sort($gi); $ci = $correctIds; sort($ci);
            $ok = $gi && $gi === $ci;
        }
        if ($ok) $score++;
        $detail[$q['id']] = $ok ? 1 : 0;
        $slideLink = null;
        if (preg_match('~\[S(\d+)\]~', (string) $q['explanation'], $mm)) $slideLink = (int) $mm[1];
        $res[$q['id']] = ['ok' => $ok, 'correct' => $correctIds, 'feedback' => $fb, 'aiScore' => $aiScore, 'model' => $q['type'] === 'ai' && !$ok && $q['rubric'] ? (string) $q['rubric'] : null, 'text' => $q['type'] === 'text' ? explode('|', (string) $q['answer_text'])[0] : null, 'explanation' => trim(preg_replace('~\[S\d+\]~', '', (string) $q['explanation'])), 'slide' => $slideLink];
    }
    if (!is_admin()) Db::insert('test_attempts', ['test_id' => $t['id'], 'visitor_hash' => Stats::visitor(), 'score' => $score, 'total' => count($qs), 'detail' => json_encode($detail)]);
    Stats::track('finish', 'test', (int) $t['id'], null, count($qs) ? (int) round($score / count($qs) * 100) : 0);
    json_out(['score' => $score, 'total' => count($qs), 'results' => $res]);
}

/* ---------- Otázky a odpovědi v kurzu ---------- */
function api_qa_subject(int $sid): array
{
    $s = api_subject($sid);
    if (!in_array('qa', explode(',', (string) $s['sections']), true) && !is_admin()) json_out(['error' => 'Otázky jsou v tomto předmětu vypnuté.'], 403);
    return $s;
}

function api_qa_list(string $sid): void
{
    $s = api_qa_subject((int) $sid);
    $me = Access::chatUser(false);
    json_out(['questions' => CourseQa::list((int) $s['id'], $me ? (int) $me['id'] : null), 'nick' => $me['nickname'] ?? null]);
}

function api_qa_ask(string $sid): void
{
    csrf_check();
    same_origin_check();
    $s = api_qa_subject((int) $sid);
    $in = json_in();
    $text = trim(preg_replace('~[ \t]+~u', ' ', str_replace("\r", '', mb_substr((string) ($in['text'] ?? ''), 0, 1000))));
    if (mb_strlen($text) < 5) json_out(['error' => 'Napište prosím celou otázku.'], 422);
    $me = Access::chatUser();
    if ($me['muted_until'] && strtotime($me['muted_until']) > time()) json_out(['error' => 'Máte dočasně zakázáno psát.'], 403);
    if (Db::val('SELECT 1 FROM subject_questions WHERE chat_user_id = ? AND created_at > NOW() - INTERVAL 20 SECOND', [$me['id']])) json_out(['error' => 'Chvilku počkejte, než pošlete další otázku.'], 429);
    if ((int) Db::val('SELECT COUNT(*) FROM subject_questions WHERE chat_user_id = ? AND created_at > NOW() - INTERVAL 1 DAY', [$me['id']]) >= 20) json_out(['error' => 'Dnes už jste poslali hodně otázek, zkuste to zítra.'], 429);
    if (Db::val("SELECT 1 FROM subject_questions WHERE subject_id = ? AND text = ? AND status <> 'hidden'", [$s['id'], $text])) json_out(['error' => 'Stejná otázka už tu je – stačí jí dát 👍.'], 422);
    $nick = !empty($in['anon']) ? null : $me['nickname'];
    Db::insert('subject_questions', ['subject_id' => $s['id'], 'chat_user_id' => $me['id'], 'nick' => $nick, 'text' => $text]);
    json_out(['ok' => true, 'questions' => CourseQa::list((int) $s['id'], (int) $me['id'])]);
}

function api_qa_vote(string $sid, string $qid): void
{
    csrf_check();
    same_origin_check();
    $s = api_qa_subject((int) $sid);
    $q = Db::one("SELECT * FROM subject_questions WHERE id = ? AND subject_id = ? AND (status = 'new' OR (status = 'answered' AND pinned = 1))", [(int) $qid, $s['id']]);
    if (!$q) json_out(['error' => 'Otázka neexistuje.'], 404);
    $me = Access::chatUser();
    if ((int) $q['chat_user_id'] === (int) $me['id']) json_out(['error' => 'Pro vlastní otázku hlasovat nejde.'], 422);
    if (Db::val('SELECT 1 FROM subject_qvotes WHERE question_id = ? AND chat_user_id = ?', [$q['id'], $me['id']])) Db::q('DELETE FROM subject_qvotes WHERE question_id = ? AND chat_user_id = ?', [$q['id'], $me['id']]);
    else Db::q('INSERT IGNORE INTO subject_qvotes (question_id, chat_user_id) VALUES (?, ?)', [$q['id'], $me['id']]);
    Db::q('UPDATE subject_questions SET votes = (SELECT COUNT(*) FROM subject_qvotes WHERE question_id = ?) WHERE id = ?', [$q['id'], $q['id']]);
    json_out(['ok' => true, 'questions' => CourseQa::list((int) $s['id'], (int) $me['id'])]);
}

/* ---------- Anonymní hodnocení předmětu ---------- */
function rating_voter(int $sid): string
{
    // v databázi jen otisk – z hodnocení nejde zjistit, kdo ho psal (ani podle cookie)
    return hash('sha256', $sid . '|' . Vyuka::voter() . '|' . (string) cfg('secret', 'pst'));
}

function api_rating_get(string $sid): void
{
    $s = api_subject((int) $sid);
    $r = Db::one('SELECT stars, good, improve, updated_at, created_at FROM subject_ratings WHERE subject_id = ? AND voter = ?', [$s['id'], rating_voter((int) $s['id'])]);
    json_out(['mine' => $r ? ['stars' => (int) $r['stars'], 'good' => (string) $r['good'], 'improve' => (string) $r['improve'], 'at' => $r['updated_at'] ?: $r['created_at']] : null]);
}

function api_rating_save(string $sid): void
{
    csrf_check();
    same_origin_check();
    $s = api_subject((int) $sid);
    if (!in_array('rating', explode(',', (string) $s['sections']), true)) json_out(['error' => 'Hodnocení je v tomto předmětu vypnuté.'], 403);
    $in = json_in();
    $stars = (int) ($in['stars'] ?? 0);
    if ($stars < 1 || $stars > 10) json_out(['error' => 'Vyberte počet hvězdiček (1–10).'], 422);
    $clean = fn($t) => ($t = trim(str_replace("\r", '', mb_substr((string) $t, 0, 3000)))) === '' ? null : $t;
    $v = rating_voter((int) $s['id']);
    Db::q('INSERT INTO subject_ratings (subject_id, voter, stars, good, improve) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE stars = VALUES(stars), good = VALUES(good), improve = VALUES(improve), updated_at = NOW(), hidden = 0',
        [$s['id'], $v, $stars, $clean($in['good'] ?? ''), $clean($in['improve'] ?? '')]);
    json_out(['ok' => true]);
}
