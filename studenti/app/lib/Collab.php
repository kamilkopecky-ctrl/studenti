<?php
declare(strict_types=1);

/**
 * Sdílená nástěnka postřehů („wall“) a sdílená tabule na kreslení („draw“).
 * Nástěnka/tabule patří buď předmětu (subject_id), nebo aktivitě v živé výuce (run_id + step_id).
 * Synchronizace: každá změna dostane pořadové číslo (seq) tabule; klienti se ptají „co je nového od seq X“.
 */
final class Collab
{
    public const KINDS = ['wall', 'draw'];
    public const NOTE_COLORS = ['y', 'p', 'b', 'g', 'o', 'v'];
    private const DRAW_TOOLS = ['pen', 'hl', 'line', 'arrow', 'rect', 'ell', 'text'];

    /** identita pisatele (cookie, platí rok) – pro mazání vlastních příspěvků a lajky */
    public static function owner(): string
    {
        $v = (string) ($_COOKIE['pst_cb'] ?? '');
        if (!preg_match('~^[a-f0-9]{32}$~', $v)) {
            $v = bin2hex(random_bytes(16));
            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            if (!headers_sent()) setcookie('pst_cb', $v, ['expires' => time() + 86400 * 365, 'path' => base_path() . '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
            $_COOKIE['pst_cb'] = $v;
        }
        return $v;
    }

    public static function subjectBoard(int $sid, string $kind): int
    {
        $id = (int) Db::val('SELECT id FROM collab_boards WHERE subject_id = ? AND kind = ? ORDER BY id LIMIT 1', [$sid, $kind]);
        return $id ?: Db::insert('collab_boards', ['kind' => $kind, 'subject_id' => $sid]);
    }

    public static function runBoard(int $runId, int $stepId, string $kind): int
    {
        $id = (int) Db::val('SELECT id FROM collab_boards WHERE run_id = ? AND step_id = ? ORDER BY id LIMIT 1', [$runId, $stepId]);
        return $id ?: Db::insert('collab_boards', ['kind' => $kind, 'run_id' => $runId, 'step_id' => $stepId]);
    }

    /** tabule + oprávnění: [board, canWrite, isMod]; jinak 403/404 */
    public static function access(int $id, bool $write = false): array
    {
        $b = Db::one('SELECT * FROM collab_boards WHERE id = ?', [$id]);
        if (!$b) json_out(['error' => 'Tabule neexistuje.'], 404);
        $mod = is_admin();
        $ok = $mod; $live = true;
        if (!$ok && $b['subject_id']) {
            $s = Db::one('SELECT * FROM subjects WHERE id = ?', [$b['subject_id']]);
            $ok = $s && (int) $s['enabled'] && Access::canView($s);
        } elseif (!$ok && $b['run_id']) {
            $r = Db::one('SELECT * FROM vy_runs WHERE id = ?', [$b['run_id']]);
            $ok = (bool) $r;
            $live = $r && !$r['ended_at'] && strtotime((string) $r['started_at']) > time() - 12 * 3600;
        }
        if (!$ok) json_out(['error' => 'K této tabuli nemáte přístup.'], 403);
        $can = $mod || ($live && !(int) $b['locked']);
        if ($write && !$can) json_out(['error' => (int) $b['locked'] ? 'Vyučující tabuli zamkl – teď do ní nejde psát.' : 'Hodina už skončila.'], 409);
        return [$b, $can, $mod];
    }

    private static function bump(int $boardId): int
    {
        Db::q('UPDATE collab_boards SET seq = LAST_INSERT_ID(seq + 1) WHERE id = ?', [$boardId]);
        return (int) Db::val('SELECT LAST_INSERT_ID()');
    }

    public static function state(int $id, int $since): array
    {
        [$b, $can, $mod] = self::access($id);
        $me = self::owner();
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        $rows = Db::all('SELECT * FROM collab_items WHERE board_id = ? AND seq > ?' . ($since ? '' : ' AND deleted = 0') . ' ORDER BY seq LIMIT 3000', [$id, $since]);
        $liked = [];
        if ($b['kind'] === 'wall' && $rows) {
            $ids = implode(',', array_map(fn($r) => (int) $r['id'], $rows));
            foreach (Db::all("SELECT item_id FROM collab_likes WHERE owner = ? AND item_id IN ($ids)", [$me]) as $l) $liked[(int) $l['item_id']] = true;
        }
        $items = [];
        foreach ($rows as $r) {
            if ((int) $r['deleted']) { $items[] = ['id' => (int) $r['id'], 'del' => 1]; continue; }
            $items[] = ['id' => (int) $r['id'], 'k' => $r['kind'], 'd' => json_decode((string) $r['data'], true), 'a' => (string) ($r['author'] ?? ''), 'mine' => $r['owner'] === $me,
                'likes' => (int) $r['likes'], 'liked' => isset($liked[(int) $r['id']]), 't' => strtotime((string) $r['created_at'])];
        }
        return ['id' => (int) $b['id'], 'kind' => $b['kind'], 'seq' => (int) $b['seq'], 'locked' => (bool) (int) $b['locked'], 'can' => $can, 'mod' => $mod, 'items' => $items];
    }

    public static function act(int $id, string $act, array $in): array
    {
        csrf_check();
        $me = self::owner();
        if ($act === 'lock' || $act === 'clear') {
            [$b, , $mod] = self::access($id);
            if (!$mod) json_out(['error' => 'Jen pro vyučujícího.'], 403);
            if ($act === 'lock') { Db::q('UPDATE collab_boards SET locked = ? WHERE id = ?', [!empty($in['locked']) ? 1 : 0, $id]); self::bump($id); }
            else { $seq = self::bump($id); Db::q('UPDATE collab_items SET deleted = 1, seq = ? WHERE board_id = ? AND deleted = 0', [$seq, $id]); }
            return ['ok' => true];
        }
        [$b, , $mod] = self::access($id, true);
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        if ($act === 'add') {
            [$kind, $data] = self::clean($b['kind'], $in);
            // brzda proti zahlcení
            $recent = (int) Db::val('SELECT COUNT(*) FROM collab_items WHERE board_id = ? AND owner = ? AND created_at > NOW() - INTERVAL 10 SECOND', [$id, $me]);
            if (!$mod && $recent >= ($b['kind'] === 'wall' ? 4 : 60)) json_out(['error' => 'Zpomalte prosím – zkuste to za pár vteřin.'], 429);
            $total = (int) Db::val('SELECT COUNT(*) FROM collab_items WHERE board_id = ? AND deleted = 0', [$id]);
            if ($total >= ($b['kind'] === 'wall' ? 800 : 4000)) json_out(['error' => 'Tabule je plná. Vyučující ji může vyčistit.'], 409);
            $author = mb_substr(trim(preg_replace('~\s+~u', ' ', (string) ($in['author'] ?? ''))), 0, 40) ?: null;
            if ($mod && !$author) $author = 'Vyučující';
            $seq = self::bump($id);
            $iid = Db::insert('collab_items', ['board_id' => $id, 'seq' => $seq, 'kind' => $kind, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'author' => $author, 'owner' => $me]);
            return ['ok' => true, 'id' => $iid, 'seq' => $seq];
        }
        $iid = (int) ($in['id'] ?? 0);
        $it = Db::one('SELECT * FROM collab_items WHERE id = ? AND board_id = ? AND deleted = 0', [$iid, $id]);
        if ($act === 'del') {
            $ids = array_slice(array_map('intval', (array) ($in['ids'] ?? [$iid])), 0, 200);
            $n = 0;
            foreach ($ids as $x) {
                $r = Db::one('SELECT owner FROM collab_items WHERE id = ? AND board_id = ? AND deleted = 0', [$x, $id]);
                if (!$r || (!$mod && $r['owner'] !== $me)) continue;
                Db::q('UPDATE collab_items SET deleted = 1, seq = ? WHERE id = ?', [self::bump($id), $x]); $n++;
            }
            if (!$n && count($ids) === 1) json_out(['error' => 'Smazat můžete jen svůj příspěvek.'], 403);
            return ['ok' => true, 'n' => $n];
        }
        if (!$it) json_out(['error' => 'Příspěvek už neexistuje.'], 404);
        if ($act === 'like' && $b['kind'] === 'wall') {
            $had = (bool) Db::val('SELECT 1 FROM collab_likes WHERE item_id = ? AND owner = ?', [$iid, $me]);
            if ($had) Db::q('DELETE FROM collab_likes WHERE item_id = ? AND owner = ?', [$iid, $me]);
            else Db::q('INSERT IGNORE INTO collab_likes (item_id, owner) VALUES (?, ?)', [$iid, $me]);
            Db::q('UPDATE collab_items SET likes = (SELECT COUNT(*) FROM collab_likes WHERE item_id = ?), seq = ? WHERE id = ?', [$iid, self::bump($id), $iid]);
            return ['ok' => true, 'liked' => !$had];
        }
        if ($act === 'move' && $b['kind'] === 'draw') { // posun prvku (jen vlastní / vyučující)
            if (!$mod && $it['owner'] !== $me) json_out(['error' => 'Posunout můžete jen svůj prvek.'], 403);
            $d = json_decode((string) $it['data'], true) ?: [];
            $dx = max(-3000, min(3000, (int) ($in['dx'] ?? 0))); $dy = max(-3000, min(3000, (int) ($in['dy'] ?? 0)));
            foreach ($d['p'] as $i => $v) $d['p'][$i] = $v + ($i % 2 ? $dy : $dx);
            Db::q('UPDATE collab_items SET data = ?, seq = ? WHERE id = ?', [json_encode($d, JSON_UNESCAPED_UNICODE), self::bump($id), $iid]);
            return ['ok' => true];
        }
        json_out(['error' => 'Neznámá akce.'], 404);
    }

    /** kontrola a očištění obsahu příspěvku */
    private static function clean(string $boardKind, array $in): array
    {
        $d = (array) ($in['d'] ?? []);
        if ($boardKind === 'wall') {
            $t = trim(str_replace("\r", '', mb_substr((string) ($d['t'] ?? ''), 0, 600)));
            $t = preg_replace("~\n{3,}~", "\n\n", $t);
            if ($t === '') json_out(['error' => 'Napište nejdřív text.'], 422);
            $c = in_array($d['c'] ?? '', self::NOTE_COLORS, true) ? $d['c'] : 'y';
            return ['note', ['t' => $t, 'c' => $c]];
        }
        $tool = in_array($d['tool'] ?? '', self::DRAW_TOOLS, true) ? $d['tool'] : 'pen';
        $c = preg_match('~^#[0-9a-fA-F]{6}$~', (string) ($d['c'] ?? '')) ? strtoupper((string) $d['c']) : '#0F2747';
        $w = max(1, min(48, (int) ($d['w'] ?? 4)));
        $p = array_slice(array_values((array) ($d['p'] ?? [])), 0, 8000);
        $p = array_map(fn($v) => max(-500, min(2100, (int) round((float) $v))), $p);
        if (count($p) % 2) array_pop($p);
        if (count($p) < 2) json_out(['error' => 'Prázdný tah.'], 422);
        $o = ['tool' => $tool, 'c' => $c, 'w' => $w, 'p' => $p];
        if ($tool === 'text') {
            $o['s'] = mb_substr(trim((string) ($d['s'] ?? '')), 0, 300);
            if ($o['s'] === '') json_out(['error' => 'Prázdný text.'], 422);
            $o['p'] = array_slice($p, 0, 2);
        } elseif ($tool !== 'pen' && $tool !== 'hl') $o['p'] = array_slice($p, 0, 4);
        if (!empty($d['f']) && in_array($tool, ['rect', 'ell'], true)) $o['f'] = 1; // vyplněný tvar
        return ['stroke', $o];
    }
}
