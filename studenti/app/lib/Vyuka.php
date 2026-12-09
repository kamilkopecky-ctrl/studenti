<?php
declare(strict_types=1);

/**
 * Prezenční výuka (/vyuka): lekce složené z kroků – slajdy z prezentací, hlasování, kvíz, třídění, slovní mrak.
 * Živá hodina = běh (vy_runs) s krátkým číselným kódem; studenti se připojí přes QR kód a odpovídají z mobilu.
 */
final class Vyuka
{
    public const TYPES = ['slides' => 'Slajdy', 'poll' => 'Hlasování', 'cards' => 'Výběr z karet', 'quiz' => 'Kvíz', 'sort' => 'Třídění', 'words' => 'Slovní mrak', 'reading' => 'Otázky k textu', 'rate' => 'Hodnocení hodiny', 'wall' => 'Nástěnka postřehů', 'draw' => 'Sdílená tabule', 'join' => 'Úvodní slajd s QR kódem', 'text' => 'Text', 'part' => 'Část lekce'];

    /** je web spuštěný přes samostatnou vstupní složku /vyuka? */
    public static function standalone(): bool { return defined('VYUKA'); }

    /**
     * Veřejná adresa výuky pro studenty (úvodní stránka s polem pro kód), např. https://www.kopeckykamil.cz/vyuka.
     * Přednost má nastavení v administraci; jinak ji odvodíme – u samostatné složky „vyuka“ je to vždy
     * doména + /vyuka (hosting může skript interně spouštět z jiné cesty, např. /kopeckykamil/vyuka).
     */
    public static function baseUrl(): string
    {
        $base = rtrim((string) setting('vyuka_url', ''), '/');
        if ($base !== '') return $base;
        $abs = rtrim(abs_url(''), '/');
        if (self::standalone() && preg_match('~^(https?://[^/]+)(?:/.*)?/vyuka$~i', $abs, $m)) return $m[1] . '/vyuka';
        return self::standalone() ? $abs : $abs . '/vyuka';
    }

    /** kam vede QR kód: přímo do hodiny s daným kódem */
    public static function joinUrl(string $code = ''): string
    {
        if ($code === '') return self::baseUrl();
        $base = rtrim((string) setting('vyuka_url', ''), '/');
        if ($base === '' && !self::standalone()) return rtrim(abs_url(''), '/') . '/v/' . $code;
        return self::baseUrl() . '/v/' . $code;
    }

    /** administrace výuky: samostatná adresa /vyuka/admin, když je nastavená; jinak tady */
    public static function adminUrl(): string
    {
        $b = rtrim((string) setting('vyuka_url', ''), '/');
        return $b !== '' ? $b . '/admin' : url('admin/vyuka');
    }

    /** trvalý odkaz lekce (do QR kódu v prezentaci) – vede vždy do právě běžící hodiny této lekce */
    public static function lessonToken(array $l): string
    {
        if (!empty($l['token'])) return (string) $l['token'];
        $abc = 'abcdefghjkmnpqrstuvwxyz23456789';
        do { $t = ''; for ($i = 0; $i < 6; $i++) $t .= $abc[random_int(0, strlen($abc) - 1)]; } while (Db::val('SELECT 1 FROM vy_lessons WHERE token = ?', [$t]));
        Db::update('vy_lessons', ['token' => $t], 'id = ?', [$l['id']]);
        return $t;
    }

    public static function lessonUrl(array $l): string { return self::baseUrl() . '/l/' . self::lessonToken($l); }

    public static function lesson(int $id): ?array { return Db::one('SELECT * FROM vy_lessons WHERE id = ?', [$id]); }

    /** @return array<int,array{id:int,type:string,data:array}> */
    public static function steps(int $lessonId): array
    {
        return array_map(fn($r) => ['id' => (int) $r['id'], 'type' => (string) $r['type'], 'data' => self::norm((string) $r['type'], json_decode((string) $r['data'], true) ?: [])],
            Db::all('SELECT * FROM vy_steps WHERE lesson_id = ? ORDER BY sort, id', [$lessonId]));
    }

    public static function step(int $id): ?array
    {
        $r = Db::one('SELECT * FROM vy_steps WHERE id = ?', [$id]);
        return $r ? ['id' => (int) $r['id'], 'lesson_id' => (int) $r['lesson_id'], 'type' => (string) $r['type'], 'data' => self::norm((string) $r['type'], json_decode((string) $r['data'], true) ?: [])] : null;
    }

    /** starší krok se slajdy (jedna prezentace: pres + slides) → bloky z více prezentací */
    public static function norm(string $type, array $d): array
    {
        if ($type !== 'slides') return $d;
        if (!isset($d['blocks']) || !is_array($d['blocks'])) $d['blocks'] = !empty($d['pres']) ? [['pres' => (int) $d['pres'], 'slides' => array_values(array_map('intval', (array) ($d['slides'] ?? [])))]] : [];
        unset($d['pres'], $d['slides']);
        return $d;
    }

    /** bloky slajdů kroku: [{pres, slides[]}] – prázdné slides = celá prezentace */
    public static function blocks(array $d): array
    {
        return self::norm('slides', $d)['blocks'];
    }

    /** vyčistí data kroku z editoru (jen známá pole, rozumné délky) */
    public static function cleanData(string $type, array $d): array
    {
        $str = fn($v, $n = 500) => mb_substr(trim((string) $v), 0, $n);
        $img = fn($v) => preg_match('~^vyuka/[a-z0-9_/.-]+$~i', (string) $v) ? (string) $v : '';
        $o = ['title' => $str($d['title'] ?? '', 200)];
        if ($type === 'part') return $o;
        if ($type === 'wall' || $type === 'draw') return $o;
        if ($type === 'join') { $o['text'] = mb_substr(trim((string) ($d['text'] ?? '')), 0, 300); return $o; }
        if ($type === 'text') { $o['text'] = mb_substr(trim(str_replace("\r", '', (string) ($d['text'] ?? ''))), 0, 10000); $o['size'] = in_array($d['size'] ?? '', ['m', 'l', 'xl'], true) ? $d['size'] : 'l'; return $o; }
        if ($type === 'slides') {
            $o['blocks'] = [];
            foreach (array_slice(self::blocks($d), 0, 30) as $b) {
                $pid = (int) ($b['pres'] ?? 0);
                if ($pid <= 0) continue;
                $o['blocks'][] = ['pres' => $pid, 'slides' => array_values(array_unique(array_filter(array_map('intval', (array) ($b['slides'] ?? [])))))];
            }
            return $o;
        }
        $o['q'] = $str($d['q'] ?? '', 600);
        $o['image'] = $img($d['image'] ?? '');
        // kdy uvidí výsledky studenti: hned po odeslání své odpovědi (live), nebo až na pokyn vyučujícího (manual)
        $o['results'] = in_array($d['results'] ?? '', ['live', 'manual'], true) ? $d['results'] : self::defaultResults($type);
        if ($type === 'words') { $o['max'] = max(1, min(3, (int) ($d['max'] ?? 1))); return $o; }
        if ($type === 'rate') { $o['comment'] = (string) ($d['comment'] ?? 'opt') === 'off' ? 'off' : ((string) ($d['comment'] ?? 'opt') === 'req' ? 'req' : 'opt'); $o['cq'] = mb_substr(trim((string) ($d['cq'] ?? '')), 0, 200); return $o; }
        if ($type === 'reading') {
            $o['text'] = mb_substr(trim((string) ($d['text'] ?? '')), 0, 20000);
            $o['questions'] = [];
            foreach (array_slice((array) ($d['questions'] ?? []), 0, 15) as $qq) {
                $qt = $str($qq['q'] ?? '', 400);
                if ($qt === '') continue;
                $ops = [];
                foreach (array_slice((array) ($qq['options'] ?? []), 0, 8) as $op) { $t = $str($op['text'] ?? '', 200); if ($t !== '') $ops[] = ['text' => $t, 'correct' => !empty($op['correct'])]; }
                $o['questions'][] = ['q' => $qt, 'options' => $ops];
            }
            return $o;
        }
        if ($type === 'sort') {
            $o['groups'] = array_values(array_filter(array_map(fn($g) => $str($g, 80), array_slice((array) ($d['groups'] ?? []), 0, 4)), 'strlen'));
            $o['items'] = [];
            foreach (array_slice((array) ($d['items'] ?? []), 0, 30) as $it) {
                $t = $str($it['text'] ?? '', 200); $im = $img($it['image'] ?? '');
                if ($t === '' && $im === '') continue;
                $o['items'][] = ['text' => $t, 'image' => $im, 'group' => max(0, min(count($o['groups']) - 1, (int) ($it['group'] ?? 0)))];
            }
            return $o;
        }
        $o['options'] = [];
        foreach (array_slice((array) ($d['options'] ?? []), 0, $type === 'cards' ? 12 : 10) as $op) {
            $t = $str($op['text'] ?? '', 200); $im = $img($op['image'] ?? '');
            if ($t === '' && $im === '') continue;
            $x = ['text' => $t, 'image' => $im];
            if ($type === 'quiz') $x['correct'] = !empty($op['correct']);
            $o['options'][] = $x;
        }
        if ($type === 'poll' || $type === 'cards') $o['multi'] = !empty($d['multi']);
        // rozložení možností: pod sebou / ve dvou sloupcích / vedle sebe v řadě
        $o['layout'] = in_array($d['layout'] ?? '', ['list', 'cols', 'row'], true) ? $d['layout'] : ($type === 'cards' ? 'cols' : 'list');
        // druh grafu výsledků: pruhový / sloupcový / histogram / kruhový (prstenec) / koláčový
        if ($type !== 'cards') $o['chart'] = in_array($d['chart'] ?? '', ['bars', 'columns', 'histogram', 'donut', 'pie'], true) ? $d['chart'] : ($o['layout'] === 'row' ? 'columns' : 'bars');
        if ($type === 'quiz') $o['explanation'] = $str($d['explanation'] ?? '', 800);
        return $o;
    }

    /** obrázky/položky, které smí vidět student (bez správných odpovědí, dokud nejsou odhalené) */
    public static function publicStep(array $st, bool $revealed): array
    {
        $d = $st['data']; $o = ['id' => $st['id'], 'type' => $st['type'], 'title' => $d['title'] ?? '', 'q' => $d['q'] ?? '', 'image' => $d['image'] ?? '', 'layout' => $d['layout'] ?? '', 'chart' => $d['chart'] ?? ''];
        if ($st['type'] === 'poll' || $st['type'] === 'cards') { $o['options'] = array_map(fn($x) => ['text' => $x['text'], 'image' => $x['image']], $d['options'] ?? []); $o['multi'] = !empty($d['multi']); }
        if ($st['type'] === 'quiz') {
            $o['options'] = array_map(fn($x) => ['text' => $x['text'], 'image' => $x['image']] + ($revealed ? ['correct' => !empty($x['correct'])] : []), $d['options'] ?? []);
            $o['multi'] = count(array_filter($d['options'] ?? [], fn($x) => !empty($x['correct']))) > 1;
            if ($revealed) $o['explanation'] = $d['explanation'] ?? '';
        }
        if ($st['type'] === 'sort') {
            $o['groups'] = $d['groups'] ?? [];
            $o['items'] = array_map(fn($x) => ['text' => $x['text'], 'image' => $x['image']] + ($revealed ? ['group' => $x['group']] : []), $d['items'] ?? []);
        }
        if ($st['type'] === 'words') $o['max'] = (int) ($d['max'] ?? 1);
        if ($st['type'] === 'rate') { $o['comment'] = (string) ($d['comment'] ?? 'opt'); $o['cq'] = (string) ($d['cq'] ?? ''); }
        if ($st['type'] === 'reading') {
            $o['text'] = $d['text'] ?? '';
            $o['questions'] = array_map(fn($qq) => ['q' => $qq['q'], 'multi' => count(array_filter($qq['options'], fn($x) => !empty($x['correct']))) > 1,
                'options' => array_map(fn($x) => ['text' => $x['text']] + ($revealed ? ['correct' => !empty($x['correct'])] : []), $qq['options'])], $d['questions'] ?? []);
        }
        return $o;
    }

    public static function defaultResults(string $type): string { return in_array($type, ['poll', 'words', 'cards'], true) ? 'live' : 'manual'; }

    /** mají se výsledky kroku ukazovat hned (podle nastavení kroku)? */
    public static function liveResults(array $st): bool { return ($st['data']['results'] ?? self::defaultResults($st['type'])) === 'live'; }

    public static function interactive(string $type): bool { return in_array($type, ['poll', 'quiz', 'sort', 'words', 'reading', 'cards', 'rate'], true); }

    /** plochý seznam „snímků“ lekce: každý slajd zvlášť, interaktivní krok jako jeden snímek */
    public static function frames(int $lessonId, bool $withSlides = true): array
    {
        $out = [];
        $steps = self::steps($lessonId);
        $hasParts = (bool) array_filter($steps, fn($st) => $st['type'] === 'part');
        $part = 0; $ptitle = '';
        foreach ($steps as $st) {
            // části lekce: oddělovač „part“ začíná novou část; starší lekce bez částí = každý krok je samostatná část
            if ($st['type'] === 'part') { $part++; $ptitle = (string) ($st['data']['title'] ?? ''); continue; }
            if (!$hasParts) { $part++; $ptitle = ''; }
            elseif ($part === 0) $part = 1;
            $pp = ['part' => $part, 'ptitle' => $ptitle];
            if ($st['type'] !== 'slides') { $out[] = ['step' => $st['id'], 'sub' => 0, 'type' => $st['type']] + $pp; continue; }
            foreach (self::stepSlides($st, $withSlides) as $i => $sl) $out[] = ['step' => $st['id'], 'sub' => $i, 'type' => 'slide', 'slide' => $sl] + $pp;
        }
        // pořadí snímku v části (pi z pn) a počet částí
        $cnt = []; foreach ($out as $f) $cnt[$f['part']] = ($cnt[$f['part']] ?? 0) + 1;
        $seen = [];
        foreach ($out as &$f) { $seen[$f['part']] = ($seen[$f['part']] ?? 0) + 1; $f['pi'] = $seen[$f['part']]; $f['pn'] = $cnt[$f['part']]; $f['parts'] = count($cnt); }
        unset($f);
        return $out;
    }

    /** kde v lekci hodina je: snímek + část */
    public static function where(array $frames, int $stepId, int $sub): ?array
    {
        foreach ($frames as $i => $f) if ($f['step'] === $stepId && $f['sub'] === $sub) return $f + ['pos' => $i + 1];
        return null;
    }

    /** slajdy kroku „Slajdy“: vybrané (v pořadí prezentace) nebo všechny viditelné */
    public static function stepSlides(array $st, bool $full = true): array
    {
        $out = [];
        foreach (self::blocks($st['data']) as $b) {
            $pid = (int) $b['pres'];
            $p = Db::one('SELECT id, slide_w, slide_h FROM presentations WHERE id = ? AND deleted_at IS NULL', [$pid]);
            if (!$p) continue;
            $ids = array_map('intval', (array) $b['slides']);
            $rows = Db::all('SELECT id, data, image_fallback, use_fallback FROM slides WHERE presentation_id = ? AND hidden = 0 ORDER BY sort, id', [$pid]);
            if ($ids) {
                // pořadí podle výběru vyučujícího
                $byId = []; foreach ($rows as $r) $byId[(int) $r['id']] = $r;
                $rows = array_values(array_filter(array_map(fn($i) => $byId[$i] ?? null, $ids)));
            }
            foreach ($rows as $r) $out[] = ['id' => (int) $r['id'], 'pres' => $pid, 'w' => (int) $p['slide_w'], 'h' => (int) $p['slide_h']]
                + ($full ? ['data' => json_decode((string) $r['data'], true), 'fallback' => $r['use_fallback'] && $r['image_fallback'] ? media_url($r['image_fallback']) : null] : []);
        }
        return $out;
    }

    /** nový kód hodiny (6 číslic, mezi běžícími hodinami jedinečný) */
    public static function newCode(): string
    {
        for ($i = 0; $i < 50; $i++) {
            $c = (string) random_int(100000, 999999);
            if (!Db::val('SELECT 1 FROM vy_runs WHERE code = ? AND ended_at IS NULL', [$c]) && !Db::val('SELECT 1 FROM vy_lessons WHERE code = ?', [$c])) return $c;
        }
        throw new RuntimeException('Nepodařilo se vytvořit kód hodiny.');
    }

    /** běžící hodina podle kódu (staré neukončené hodiny po 12 hodinách vyprší) */
    public static function runByCode(string $code): ?array
    {
        return Db::one('SELECT * FROM vy_runs WHERE code = ? AND ended_at IS NULL AND started_at > NOW() - INTERVAL 12 HOUR ORDER BY id DESC LIMIT 1', [$code]);
    }

    /** kód lekce – stejný pro všechny její hodiny (vyučující ho může přepsat) */
    public static function lessonCode(array $l): string
    {
        if (!empty($l['code']) && preg_match('~^\d{6}$~', (string) $l['code'])) return (string) $l['code'];
        $c = self::newCode();
        Db::update('vy_lessons', ['code' => $c], 'id = ?', [$l['id']]);
        return $c;
    }

    /** nastaví vlastní kód lekce (6 číslic, nesmí ho mít jiná lekce); přenese ho i do běžící hodiny */
    public static function setLessonCode(int $lessonId, string $code): string
    {
        $code = preg_replace('~\D~', '', $code);
        if (!preg_match('~^\d{6}$~', $code)) throw new RuntimeException('Kód musí mít přesně 6 číslic.');
        if (Db::val('SELECT 1 FROM vy_lessons WHERE code = ? AND id <> ?', [$code, $lessonId])) throw new RuntimeException('Tento kód už má jiná lekce – zvolte jiný.');
        if (Db::val('SELECT 1 FROM vy_runs WHERE code = ? AND lesson_id <> ? AND ended_at IS NULL AND started_at > NOW() - INTERVAL 12 HOUR', [$code, $lessonId])) throw new RuntimeException('Tento kód právě používá jiná běžící hodina.');
        Db::update('vy_lessons', ['code' => $code], 'id = ?', [$lessonId]);
        Db::q('UPDATE vy_runs SET code = ?, ver = ver + 1 WHERE lesson_id = ? AND ended_at IS NULL', [$code, $lessonId]);
        return $code;
    }

    /** spustí hodinu lekce (nebo vrátí už běžící) – na prvním kroku */
    public static function startRun(int $lessonId): array
    {
        if ($run = self::activeRun($lessonId)) return $run;
        $frames = self::frames($lessonId, false);
        $fs = !empty($frames[0]['step']) ? self::step((int) $frames[0]['step']) : null;
        $l = self::lesson($lessonId);
        $rid = Db::insert('vy_runs', ['lesson_id' => $lessonId, 'code' => self::lessonCode($l), 'step_id' => $frames[0]['step'] ?? null, 'sub' => $frames[0]['sub'] ?? 0, 'phase' => 'open', 'ver' => 1,
            'show_results' => $fs && self::interactive($fs['type']) && self::liveResults($fs) ? 1 : 0]);
        return Db::one('SELECT * FROM vy_runs WHERE id = ?', [$rid]);
    }

    public static function activeRun(int $lessonId): ?array
    {
        $run = Db::one('SELECT * FROM vy_runs WHERE lesson_id = ? AND ended_at IS NULL AND started_at > NOW() - INTERVAL 12 HOUR ORDER BY id DESC LIMIT 1', [$lessonId]);
        // běžící hodina má vždy kód své lekce (hodiny spuštěné před zavedením kódu lekce se srovnají)
        if ($run && ($lc = (string) Db::val('SELECT code FROM vy_lessons WHERE id = ?', [$lessonId])) !== '' && $lc !== $run['code']
            && !Db::val('SELECT 1 FROM vy_runs WHERE code = ? AND id <> ? AND ended_at IS NULL AND started_at > NOW() - INTERVAL 12 HOUR', [$lc, $run['id']])) {
            Db::q('UPDATE vy_runs SET code = ?, ver = ver + 1 WHERE id = ?', [$lc, $run['id']]);
            $run['code'] = $lc;
        }
        return $run;
    }

    public static function bump(int $runId, array $set = []): void
    {
        $set['ver'] = (int) Db::val('SELECT ver FROM vy_runs WHERE id = ?', [$runId]) + 1;
        Db::update('vy_runs', $set, 'id = ?', [$runId]);
    }

    /** anonymní identita studenta (cookie) */
    public static function voter(): string
    {
        $v = (string) ($_COOKIE['vy_uid'] ?? '');
        if (!preg_match('~^[a-f0-9]{16}$~', $v)) {
            $v = bin2hex(random_bytes(8));
            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            setcookie('vy_uid', $v, ['expires' => time() + 86400 * 365, 'path' => base_path() . '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
            $_COOKIE['vy_uid'] = $v;
        }
        return $v;
    }

    /** ověří a normalizuje odpověď studenta; vrací JSON k uložení */
    public static function cleanAnswer(array $st, $a): array
    {
        $d = $st['data'];
        switch ($st['type']) {
            case 'poll':
            case 'cards':
            case 'quiz':
                $n = count($d['options'] ?? []);
                $sel = array_values(array_unique(array_filter(array_map('intval', (array) $a), fn($i) => $i >= 0 && $i < $n)));
                $multi = $st['type'] !== 'quiz' ? !empty($d['multi']) : count(array_filter($d['options'] ?? [], fn($x) => !empty($x['correct']))) > 1;
                if (!$sel) throw new RuntimeException('Vyberte odpověď.');
                if (!$multi) $sel = [$sel[0]];
                sort($sel);
                return $sel;
            case 'sort':
                $n = count($d['items'] ?? []); $g = count($d['groups'] ?? []);
                $out = [];
                foreach ((array) $a as $i => $grp) { $i = (int) $i; $grp = (int) $grp; if ($i >= 0 && $i < $n && $grp >= 0 && $grp < $g) $out[$i] = $grp; }
                if (count($out) < $n) throw new RuntimeException('Zařaďte všechny položky.');
                ksort($out);
                return $out;
            case 'reading':
                $out = [];
                foreach ($d['questions'] ?? [] as $i => $qq) {
                    $v = ((array) $a)[$i] ?? ((array) $a)[(string) $i] ?? null;
                    if ($qq['options']) {
                        $n = count($qq['options']);
                        $sel = array_values(array_unique(array_filter(array_map('intval', (array) $v), fn($x) => $x >= 0 && $x < $n && $v !== null)));
                        if (!$sel) throw new RuntimeException('Odpovězte na otázku č. ' . ($i + 1) . '.');
                        if (count(array_filter($qq['options'], fn($x) => !empty($x['correct']))) <= 1) $sel = [$sel[0]];
                        sort($sel); $out[$i] = $sel;
                    } else {
                        $t = trim(mb_substr((string) (is_array($v) ? '' : $v), 0, 500));
                        if ($t === '') throw new RuntimeException('Odpovězte na otázku č. ' . ($i + 1) . '.');
                        $out[$i] = $t;
                    }
                }
                return $out;
            case 'rate':
                $stars = (int) (is_array($a) ? ($a['s'] ?? 0) : 0);
                if ($stars < 1 || $stars > 10) throw new RuntimeException('Vyberte počet hvězdiček (1–10).');
                $t = trim(str_replace("\r", '', mb_substr((string) ($a['t'] ?? ''), 0, 1000)));
                if (($d['comment'] ?? 'opt') === 'req' && $t === '') throw new RuntimeException('Napište prosím i krátký komentář.');
                return ['s' => $stars, 't' => ($d['comment'] ?? 'opt') === 'off' ? '' : $t];
            case 'words':
                $max = (int) ($d['max'] ?? 1);
                $w = [];
                foreach (array_slice((array) $a, 0, $max) as $x) { $x = trim(preg_replace('~\s+~u', ' ', mb_substr((string) $x, 0, 40))); if ($x !== '') $w[] = $x; }
                if (!$w) throw new RuntimeException('Napište odpověď.');
                return $w;
        }
        throw new RuntimeException('Na tento krok se neodpovídá.');
    }

    /** souhrn odpovědí na krok v dané hodině */
    public static function results(array $st, int $runId): array
    {
        $rows = Db::all('SELECT answer, nick FROM vy_responses WHERE run_id = ? AND step_id = ?', [$runId, $st['id']]);
        $d = $st['data']; $n = count($rows);
        $res = ['n' => $n];
        if (in_array($st['type'], ['poll', 'quiz', 'cards'], true)) {
            $c = array_fill(0, count($d['options'] ?? []), 0); $ok = 0;
            $correct = [];
            foreach ($d['options'] ?? [] as $i => $x) if (!empty($x['correct'])) $correct[] = $i;
            foreach ($rows as $r) {
                $a = (array) json_decode((string) $r['answer'], true);
                foreach ($a as $i) if (isset($c[$i])) $c[$i]++;
                if ($st['type'] === 'quiz') { $aa = array_map('intval', $a); sort($aa); if ($aa === $correct) $ok++; }
            }
            $res['counts'] = $c;
            if ($st['type'] === 'quiz') { $res['ok'] = $ok; $res['correct'] = $correct; }
        } elseif ($st['type'] === 'sort') {
            $items = $d['items'] ?? []; $g = count($d['groups'] ?? []);
            $per = array_map(fn() => array_fill(0, $g, 0), $items); $allOk = 0;
            foreach ($rows as $r) {
                $a = (array) json_decode((string) $r['answer'], true); $good = true;
                foreach ($items as $i => $it) { $x = $a[$i] ?? $a[(string) $i] ?? null; if ($x !== null && isset($per[$i][(int) $x])) $per[$i][(int) $x]++; if ((int) $x !== (int) $it['group']) $good = false; }
                if ($good) $allOk++;
            }
            $res['items'] = $per; $res['ok'] = $allOk;
        } elseif ($st['type'] === 'reading') {
            $qs = [];
            foreach ($d['questions'] ?? [] as $i => $qq) {
                $correct = []; foreach ($qq['options'] as $k => $x) if (!empty($x['correct'])) $correct[] = $k;
                $qs[$i] = $qq['options'] ? ['counts' => array_fill(0, count($qq['options']), 0), 'ok' => 0, 'correct' => $correct] : ['texts' => []];
            }
            foreach ($rows as $r) {
                $a = (array) json_decode((string) $r['answer'], true);
                foreach ($qs as $i => &$q) {
                    $v = $a[$i] ?? null;
                    if ($v === null) continue;
                    if (isset($q['counts'])) { $vv = array_map('intval', (array) $v); foreach ($vv as $k) if (isset($q['counts'][$k])) $q['counts'][$k]++; sort($vv); if ($vv === $q['correct']) $q['ok']++; }
                    elseif (count($q['texts']) < 60) $q['texts'][] = (string) $v;
                }
                unset($q);
            }
            $res['questions'] = $qs;
        } elseif ($st['type'] === 'rate') {
            $h = array_fill(1, 10, 0); $sum = 0; $texts = [];
            foreach ($rows as $r) {
                $a = json_decode((string) $r['answer'], true) ?: [];
                $k = (int) ($a['s'] ?? 0); if ($k < 1 || $k > 10) continue;
                $h[$k]++; $sum += $k;
                if (trim((string) ($a['t'] ?? '')) !== '' && count($texts) < 200) $texts[] = ['s' => $k, 't' => (string) $a['t']];
            }
            $n = array_sum($h);
            $res['hist'] = array_values($h); $res['avg'] = $n ? round($sum / $n, 2) : 0; $res['texts'] = array_reverse($texts);
        } elseif ($st['type'] === 'words') {
            $w = [];
            foreach ($rows as $r) foreach ((array) json_decode((string) $r['answer'], true) as $x) {
                $k = mb_strtolower(trim((string) $x));
                if ($k === '') continue;
                if (!isset($w[$k])) $w[$k] = ['t' => (string) $x, 'n' => 0];
                $w[$k]['n']++;
            }
            usort($w, fn($a, $b) => $b['n'] <=> $a['n']);
            $res['words'] = array_slice(array_values($w), 0, 80);
        }
        return $res;
    }

    /** student má stránku hodiny otevřenou (zápis nejvýš jednou za 20 s) */
    public static function seen(int $runId, string $voter): void
    {
        if (!preg_match('~^[a-f0-9]{16}$~', $voter)) return;
        try { Db::q('INSERT INTO vy_seen (run_id, voter, seen_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE seen_at = IF(seen_at < NOW() - INTERVAL 20 SECOND, NOW(), seen_at)', [$runId, $voter]); } catch (Throwable $e) {}
    }

    /** přehled běžící hodiny pro administraci: kde se právě je a co se děje */
    public static function liveSummary(array $run): array
    {
        $frames = self::frames((int) $run['lesson_id'], false);
        $wh = self::where($frames, (int) $run['step_id'], (int) $run['sub']);
        $pos = $wh['pos'] ?? 0;
        $st = $run['step_id'] ? self::step((int) $run['step_id']) : null;
        $what = '—'; $phase = '';
        if ($st && ($st['type'] === 'wall' || $st['type'] === 'draw')) $what = ($st['type'] === 'wall' ? '🗒️ ' : '🖍️ ') . self::TYPES[$st['type']] . (($st['data']['title'] ?? '') !== '' ? ': ' . mb_strimwidth((string) $st['data']['title'], 0, 60, '…') : '');
        elseif ($st && $st['type'] === 'text') $what = '📝 text' . (($st['data']['title'] ?? '') !== '' ? ': ' . mb_strimwidth((string) $st['data']['title'], 0, 60, '…') : '');
        elseif ($st && $st['type'] === 'slides') { $what = '🖼️ výklad – slajd ' . ((int) $run['sub'] + 1) . ' z ' . count(self::stepSlides($st, false)); }
        elseif ($st && !self::interactive($st['type'])) { $what = '📲 ' . (self::TYPES[$st['type']] ?? ''); }
        elseif ($st) {
            $what = (['poll' => '📊', 'cards' => '🃏', 'quiz' => '❓', 'sort' => '🗂️', 'words' => '☁️', 'reading' => '📖', 'rate' => '⭐', 'join' => '📲'][$st['type']] ?? '') . ' ' . (self::TYPES[$st['type']] ?? '') . ': ' . mb_strimwidth((string) (($st['data']['title'] ?? '') ?: ($st['data']['q'] ?? '')), 0, 70, '…');
            $n = (int) Db::val('SELECT COUNT(*) FROM vy_responses WHERE run_id = ? AND step_id = ?', [$run['id'], $st['id']]);
            $phase = $run['revealed'] ? 'vyhodnoceno' : ($run['phase'] === 'open' ? 'odpovídá se' : 'odpovídání uzavřeno');
            $phase .= ' · ' . $n . ' ' . ($n === 1 ? 'odpověď' : ($n >= 2 && $n <= 4 ? 'odpovědi' : 'odpovědí'));
        }
        $online = (int) Db::val('SELECT COUNT(*) FROM vy_seen WHERE run_id = ? AND seen_at > NOW() - INTERVAL 45 SECOND', [$run['id']]);
        $qOpen = (int) Db::val("SELECT COUNT(*) FROM vy_questions WHERE run_id = ? AND status = 'new'", [$run['id']]);
        $mins = max(0, (int) round((time() - strtotime((string) $run['started_at'])) / 60));
        if ($wh && $what !== '—') $what = 'Část ' . $wh['part'] . '/' . $wh['parts'] . ($wh['ptitle'] !== '' ? ' „' . mb_strimwidth($wh['ptitle'], 0, 40, '…') . '“' : '') . ($wh['pn'] > 1 ? ' (' . $wh['pi'] . '/' . $wh['pn'] . ')' : '') . ' · ' . $what;
        return ['paused' => (bool) ($run['paused'] ?? 0), 'pos' => $pos, 'total' => count($frames), 'part' => $wh['part'] ?? 0, 'parts' => $frames ? $frames[0]['parts'] : 0, 'what' => $what, 'phase' => $phase, 'online' => $online,
            'qopen' => $qOpen, 'code' => $run['code'], 'mins' => $mins, 'shown' => (bool) ($run['q_shown'] ?? 0)];
    }

    /** dotazy studentů v hodině (pro studenty jen nezamítnuté), seřazené: zobrazený, nezodpovězené podle hlasů, zodpovězené */
    public static function questions(int $runId, bool $admin = false, string $voter = ''): array
    {
        $rows = Db::all('SELECT q.*, ' . ($voter !== '' ? '(SELECT 1 FROM vy_qvotes v WHERE v.question_id = q.id AND v.voter = ?)' : 'NULL') . ' mine_vote FROM vy_questions q WHERE q.run_id = ?' . ($admin ? '' : " AND (q.status <> 'hidden'" . ($voter !== '' ? ' OR q.voter = ?' : '') . ')') . " ORDER BY q.status <> 'new', q.votes DESC, q.id DESC", $voter !== '' ? ($admin ? [$voter, $runId] : [$voter, $runId, $voter]) : [$runId]);
        return array_map(fn($r) => ['id' => (int) $r['id'], 'text' => (string) $r['text'], 'nick' => (string) ($r['nick'] ?? ''), 'votes' => (int) $r['votes'], 'status' => (string) $r['status'],
            'time' => date('H:i', strtotime((string) $r['created_at'])), 'voted' => (bool) $r['mine_vote'], 'mine' => $voter !== '' && $r['voter'] === $voter, 'answer' => (string) ($r['answer'] ?? '')], $rows);
    }

    /** smí student vidět média této prezentace? (je v právě běžící hodině) */
    /** prezentace, které mají studenti v hodině vždy k dispozici */
    public static function lessonPres(int $lessonId): array
    {
        try { $v = (string) Db::val('SELECT pres_ids FROM vy_lessons WHERE id = ?', [$lessonId]); } catch (Throwable $e) { return []; }
        return array_values(array_filter(array_map('intval', explode(',', $v))));
    }

    public static function lessonPresList(int $lessonId): array
    {
        $ids = self::lessonPres($lessonId);
        if (!$ids) return [];
        $rows = Db::all('SELECT p.id, p.title, (SELECT COUNT(*) FROM slides s WHERE s.presentation_id = p.id AND s.hidden = 0) n FROM presentations p WHERE p.deleted_at IS NULL AND p.id IN (' . implode(',', $ids) . ')');
        $by = []; foreach ($rows as $r) $by[(int) $r['id']] = ['id' => (int) $r['id'], 'title' => preg_replace('~^\[Výuka\]\s*~u', '', (string) $r['title']), 'n' => (int) $r['n']];
        return array_values(array_filter(array_map(fn($i) => $by[$i] ?? null, $ids)));
    }

    /** materiály, videa a odkazy dostupné studentům po celou hodinu: tokeny „m12“, „v3“, „l7“ */
    public static function lessonRes(int $lessonId): array
    {
        try { $v = (string) Db::val('SELECT res_ids FROM vy_lessons WHERE id = ?', [$lessonId]); } catch (Throwable $e) { return []; }
        return array_values(array_filter(explode(',', $v), fn($t) => (bool) preg_match('~^[mvl]\d+$~', $t)));
    }

    public static function lessonResList(int $lessonId): array
    {
        $tok = self::lessonRes($lessonId);
        if (!$tok) return [];
        $ids = ['m' => [], 'v' => [], 'l' => []];
        foreach ($tok as $t) $ids[$t[0]][] = (int) substr($t, 1);
        $by = [];
        if ($ids['m']) foreach (Db::all('SELECT * FROM materials WHERE id IN (' . implode(',', $ids['m']) . ')') as $r) {
            $file = (string) ($r['file'] ?? '');
            $by['m' . $r['id']] = ['k' => 'm', 'id' => (int) $r['id'], 'title' => (string) $r['title'], 'desc' => mb_strimwidth(trim((string) ($r['description'] ?? '')), 0, 160, '…'),
                'url' => $file !== '' ? media_url($file) : (string) $r['url'], 'ext' => strtoupper(pathinfo($file !== '' ? ($r['orig_name'] ?: $file) : (string) parse_url((string) $r['url'], PHP_URL_PATH), PATHINFO_EXTENSION)),
                'size' => (int) ($r['size'] ?? 0), 'thumb' => $r['thumb'] ? media_url((string) $r['thumb']) : null, 'ext_link' => $file === ''];
        }
        if ($ids['v']) foreach (Db::all('SELECT * FROM videos WHERE id IN (' . implode(',', $ids['v']) . ')') as $r) {
            $pl = video_player((string) $r['provider'], (string) $r['ref']);
            $by['v' . $r['id']] = ['k' => 'v', 'id' => (int) $r['id'], 'title' => (string) $r['title'], 'desc' => mb_strimwidth(trim((string) ($r['description'] ?? '')), 0, 160, '…'),
                'url' => $pl['watch'], 'play' => $pl['type'] === 'iframe' || $pl['type'] === 'file' ? $pl['src'] : null, 'ptype' => $pl['type'], 'thumb' => $pl['thumb'] ?: null];
        }
        if ($ids['l']) foreach (Db::all('SELECT * FROM links WHERE id IN (' . implode(',', $ids['l']) . ')') as $r) {
            $by['l' . $r['id']] = ['k' => 'l', 'id' => (int) $r['id'], 'title' => (string) ($r['title'] ?: parse_url((string) $r['url'], PHP_URL_HOST)), 'desc' => mb_strimwidth(trim((string) ($r['description'] ?? '')), 0, 160, '…'),
                'url' => (string) $r['url'], 'host' => (string) parse_url((string) $r['url'], PHP_URL_HOST)];
        }
        return array_values(array_filter(array_map(fn($t) => $by[$t] ?? null, $tok)));
    }

    /** je materiál/video součástí právě běžící hodiny? (pak ho studenti smí stáhnout i bez kódu předmětu) */
    public static function resInLiveRun(string $token): bool
    {
        foreach (Db::all('SELECT DISTINCT lesson_id FROM vy_runs WHERE ended_at IS NULL AND started_at > NOW() - INTERVAL 12 HOUR') as $r)
            if (in_array($token, self::lessonRes((int) $r['lesson_id']), true)) return true;
        return false;
    }

    /** živá prezentace v hodině: [pres, slajd, krok] nebo null */
    public static function livePres(array $run): ?array
    {
        $v = (string) ($run['livep'] ?? '');
        if (!preg_match('~^(\d+):(\d+):(\d+)$~', $v, $m)) return null;
        return ['pres' => (int) $m[1], 'i' => (int) $m[2], 'st' => (int) $m[3]];
    }

    /** počet kroků „po kliknutí“ na slajdu (stejně jako SlideRender: různá čísla step > 0, mimo „odhalit“) */
    public static function slideStepCount(string $json): int
    {
        $d = json_decode($json, true) ?: [];
        $k = [];
        foreach ((array) ($d['elements'] ?? []) as $e) if (is_array($e) && (int) ($e['step'] ?? 0) > 0 && empty($e['reveal'])) $k[(int) $e['step']] = 1;
        return count($k);
    }

    /** posun živé prezentace o krok vpřed/vzad (kroky „po kliknutí“, pak slajdy) */
    public static function livePresMove(array $lp, int $dir): array
    {
        $sl = Db::all('SELECT data FROM slides WHERE presentation_id = ? AND hidden = 0 ORDER BY sort, id', [$lp['pres']]);
        $n = count($sl); if (!$n) return $lp;
        $i = max(0, min($n - 1, $lp['i'])); $st = $lp['st'];
        $cnt = self::slideStepCount((string) $sl[$i]['data']);
        if ($dir > 0) { if ($st < $cnt) $st++; elseif ($i < $n - 1) { $i++; $st = 0; } }
        else { if ($st > 0) $st--; elseif ($i > 0) { $i--; $st = self::slideStepCount((string) $sl[$i]['data']); } }
        return ['pres' => $lp['pres'], 'i' => $i, 'st' => $st];
    }

    public static function presInLiveRun(int $pid): bool
    {
        foreach (Db::all("SELECT DISTINCT lesson_id FROM vy_runs WHERE ended_at IS NULL AND started_at > NOW() - INTERVAL 12 HOUR AND livep LIKE ?", [$pid . ':%']) as $r) return true;
        foreach (Db::all('SELECT DISTINCT lesson_id FROM vy_runs WHERE ended_at IS NULL AND started_at > NOW() - INTERVAL 12 HOUR') as $r) {
            if (in_array($pid, self::lessonPres((int) $r['lesson_id']), true)) return true;
            foreach (self::steps((int) $r['lesson_id']) as $st) if ($st['type'] === 'slides') foreach (self::blocks($st['data']) as $b) if ((int) $b['pres'] === $pid) return true;
        }
        return false;
    }
}
