<?php
declare(strict_types=1);

/**
 * Upozornění do kanálu Microsoft Teams přes Workflows („Při přijetí požadavku webhooku odeslat do kanálu“).
 * Každý předmět má vlastní adresu webhooku. Co už bylo oznámeno, si pamatuje tabulka teams_sent,
 * takže se nic nepošle dvakrát a naplánovaný obsah se oznámí, jakmile se odkryje.
 */
final class Teams
{
    public const EVENTS = ['lesson' => 'Nová lekce', 'pres' => 'Nová prezentace', 'video' => 'Nové video', 'material' => 'Nový materiál', 'chat' => 'Nová otázka v chatu'];
    public const DEFAULT_EVENTS = 'lesson,pres,video,material';
    private static array $queue = [];
    private static bool $hooked = false;

    public static function enabled(array $s): bool { return (bool) self::hooks($s); }

    /**
     * Kanály předmětu – každý řádek jeden webhook, volitelně s názvem: „Název | https://…“.
     * @return array<int,array{name:string,url:string}>
     */
    public static function hooks($s): array
    {
        $raw = is_array($s) ? (string) ($s['teams_webhook'] ?? '') : (string) $s;
        $out = [];
        foreach (preg_split('~\R~', $raw) as $line) {
            $line = trim($line);
            if ($line === '' || !preg_match('~(https://\S+)\s*$~', $line, $m)) continue;
            $name = trim(preg_replace('~[|:\-–\s]+$~u', '', trim(substr($line, 0, -strlen($m[0])))));
            $out[] = ['name' => $name !== '' ? $name : 'kanál ' . (count($out) + 1), 'url' => $m[1]];
        }
        return $out;
    }

    /** Odeslání do všech kanálů. @return array{0:bool,1:string} ok = aspoň jeden kanál přijal */
    public static function postAll($s, array $payload): array
    {
        $ok = 0; $err = [];
        foreach (self::hooks($s) as $h) { [$o, $m] = self::post($h['url'], $payload); if ($o) $ok++; else $err[] = $h['name'] . ': ' . $m; }
        $n = count(self::hooks($s));
        if (!$n) return [false, 'Není nastavená žádná adresa webhooku.'];
        if (!$ok) return [false, implode(' · ', $err)];
        return [true, $ok === $n ? ($n > 1 ? 'Odesláno do ' . $n . ' kanálů.' : 'Odesláno.') : 'Odesláno do ' . $ok . ' z ' . $n . ' kanálů. Nepovedlo se – ' . implode(' · ', $err)];
    }
    /** automatické oznamování (jinak jen ručně tlačítkem v administraci) */
    public static function auto(array $s): bool { return self::enabled($s) && in_array('auto', explode(',', (string) ($s['teams_events'] ?? '')), true); }

    public static function events(array $s): array
    {
        return array_values(array_intersect(explode(',', (string) ($s['teams_events'] ?? self::DEFAULT_EVENTS)), array_keys(self::EVENTS)));
    }

    public static function validUrl(string $u): bool
    {
        $h = strtolower((string) parse_url($u, PHP_URL_HOST));
        return str_starts_with($u, 'https://') && $h !== '' && (bool) preg_match('~(\.logic\.azure\.com|\.powerplatform\.com|\.microsoft\.com|\.office\.com|\.office365\.com|\.cloud\.microsoft)$~', $h);
    }

    /** Adaptivní karta pro Teams. */
    public static function card(string $title, string $text, ?string $url, string $button = 'Otevřít', string $subtitle = ''): array
    {
        $body = [['type' => 'TextBlock', 'text' => $title, 'weight' => 'Bolder', 'size' => 'Medium', 'wrap' => true]];
        if ($subtitle !== '') $body[] = ['type' => 'TextBlock', 'text' => $subtitle, 'isSubtle' => true, 'spacing' => 'None', 'wrap' => true];
        if ($text !== '') $body[] = ['type' => 'TextBlock', 'text' => $text, 'wrap' => true];
        $card = ['$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json', 'type' => 'AdaptiveCard', 'version' => '1.4', 'body' => $body];
        if ($url) $card['actions'] = [['type' => 'Action.OpenUrl', 'title' => $button, 'url' => $url]];
        return ['type' => 'message', 'attachments' => [['contentType' => 'application/vnd.microsoft.card.adaptive', 'contentUrl' => null, 'content' => $card]]];
    }

    /** Odeslání hned (test z administrace). @return array{0:bool,1:string} */
    public static function post(string $webhook, array $payload): array
    {
        if (!self::validUrl($webhook)) return [false, 'Adresa nevypadá jako webhook z Teams (Workflows).'];
        if (!function_exists('curl_init')) return [false, 'Na serveru chybí rozšíření PHP cURL.'];
        $ch = curl_init($webhook);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8,
        ]);
        $res = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch);
        curl_close($ch);
        if ($res === false) return [false, 'Spojení s Teams se nezdařilo: ' . $err];
        if ($code >= 400) return [false, 'Teams odpověděl chybou ' . $code . ': ' . mb_substr(strip_tags((string) $res), 0, 200)];
        return [true, 'Odesláno'];
    }

    /** Zařadí oznámení (odešle se až po odpovědi uživateli) – jen jednou pro daný obsah. */
    public static function notify(array $s, string $kind, int $refId, string $title, string $text, string $path, string $button = 'Otevřít'): void
    {
        if (!self::enabled($s) || !in_array($kind, self::events($s), true)) return;
        try { $ins = Db::q('INSERT IGNORE INTO teams_sent (subject_id, kind, ref_id) VALUES (?, ?, ?)', [$s['id'], $kind, $refId])->rowCount(); }
        catch (Throwable $e) { return; }
        if (!$ins) return;
        $base = rtrim((string) ($s['teams_base'] ?? ''), '/') ?: rtrim(abs_url(''), '/');
        foreach (self::hooks($s) as $h) self::$queue[] = [$h['url'], self::card($title, $text, $base . '/' . ltrim($path, '/'), $button, $s['name'])];
        if (!self::$hooked) {
            self::$hooked = true;
            register_shutdown_function(function () {
                if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
                foreach (self::$queue as [$url, $payload]) { try { self::post($url, $payload); } catch (Throwable $e) {} }
            });
        }
    }

    /** Co je teď vidět studentům (pro oznámení i pro „už oznámeno“ při zapnutí). */
    public static function visible(int $sid): array
    {
        $out = [];
        foreach (Db::all('SELECT id, title, intro FROM lessons WHERE subject_id = ? AND published = 1', [$sid]) as $r) $out[] = ['lesson', (int) $r['id'], $r['title'], mb_strimwidth(trim(preg_replace('~[#*_`>\[\]]|\(https?://[^)]*\)|\s+~u', ' ', (string) $r['intro'])), 0, 220, '…'), 'lekce/' . $r['id']];
        foreach (Db::all('SELECT p.id, p.title, p.description FROM subject_presentation sp JOIN presentations p ON p.id = sp.presentation_id AND p.deleted_at IS NULL WHERE sp.subject_id = ? AND ' . vis_sql('sp'), [$sid]) as $r) $out[] = ['pres', (int) $r['id'], $r['title'], (string) ($r['description'] ?? ''), 'prezentace/' . $r['id']];
        foreach (Db::all('SELECT id, title, description FROM videos v WHERE subject_id = ? AND ' . vis_sql('v'), [$sid]) as $r) $out[] = ['video', (int) $r['id'], $r['title'], (string) ($r['description'] ?? ''), '?tab=videos'];
        foreach (subject_materials($sid) as $r) $out[] = ['material', (int) $r['id'], $r['title'], (string) ($r['description'] ?? ''), '?tab=files'];
        return $out;
    }

    /** Oznámí nově viditelný obsah předmětu (nový, zveřejněný nebo odkrytý podle plánu). */
    public static function sweep(array $s): void
    {
        if (!self::auto($s)) return;
        $lbl = ['lesson' => '🎓 Nová lekce', 'pres' => '📊 Nová prezentace', 'video' => '🎬 Nové video', 'material' => '📄 Nový materiál'];
        $btn = ['lesson' => 'Otevřít lekci', 'pres' => 'Otevřít prezentaci', 'video' => 'Přehrát video', 'material' => 'Otevřít materiály'];
        foreach (self::visible((int) $s['id']) as [$k, $id, $title, $desc, $path]) {
            self::notify($s, $k, $id, $lbl[$k] . ': ' . $title, mb_strimwidth(trim($desc), 0, 300, '…'), 'p/' . $s['slug'] . (str_starts_with($path, '?') ? $path : '/' . $path), $btn[$k]);
        }
    }

    /** Všechny předměty s napojením na Teams (volá se po úpravách v administraci). */
    public static function sweepAll(): void
    {
        try { foreach (Db::all("SELECT * FROM subjects WHERE teams_webhook IS NOT NULL AND teams_webhook <> '' AND deleted_at IS NULL AND status = 'published'") as $s) if (!isset($s['enabled']) || (int) $s['enabled']) self::sweep($s); }
        catch (Throwable $e) {}
    }

    public const KIND_LBL = ['lesson' => 'Lekce', 'pres' => 'Prezentace', 'video' => 'Video', 'material' => 'Materiál'];

    /** Viditelný obsah, který ještě nebyl oznámen. */
    public static function pending(array $s): array
    {
        $sent = [];
        foreach (Db::all('SELECT kind, ref_id FROM teams_sent WHERE subject_id = ?', [$s['id']]) as $r) $sent[$r['kind'] . ':' . $r['ref_id']] = 1;
        return array_values(array_filter(self::visible((int) $s['id']), fn($v) => !isset($sent[$v[0] . ':' . $v[1]])));
    }

    /** Ruční oznámení: jedna karta se seznamem vybraných novinek a vlastním vzkazem. @return array{0:bool,1:string} */
    public static function announce(array $s, array $keys, string $message): array
    {
        $base = rtrim((string) ($s['teams_base'] ?? ''), '/') ?: rtrim(abs_url(''), '/');
        $pick = [];
        foreach (self::visible((int) $s['id']) as $v) if (in_array($v[0] . ':' . $v[1], $keys, true)) $pick[] = $v;
        $message = trim(mb_substr($message, 0, 2000));
        if (!$pick && $message === '') return [false, 'Vyberte, co oznámit, nebo napište vzkaz.'];
        $body = [['type' => 'TextBlock', 'text' => $pick ? '📣 Novinky v předmětu' : '📣 Vzkaz k předmětu', 'weight' => 'Bolder', 'size' => 'Medium', 'wrap' => true],
                 ['type' => 'TextBlock', 'text' => (string) $s['name'], 'isSubtle' => true, 'spacing' => 'None', 'wrap' => true]];
        if ($message !== '') $body[] = ['type' => 'TextBlock', 'text' => $message, 'wrap' => true];
        foreach ($pick as [$k, $id, $title, $desc, $path]) {
            $url = $base . '/p/' . $s['slug'] . (str_starts_with($path, '?') ? $path : '/' . $path);
            $body[] = ['type' => 'TextBlock', 'text' => '• **' . self::KIND_LBL[$k] . ':** [' . str_replace([']', '['], ['', ''], $title) . '](' . $url . ')', 'wrap' => true, 'spacing' => 'Small'];
        }
        $card = ['$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json', 'type' => 'AdaptiveCard', 'version' => '1.4', 'body' => $body,
                 'actions' => [['type' => 'Action.OpenUrl', 'title' => 'Otevřít předmět', 'url' => $base . '/p/' . $s['slug']]]];
        [$ok, $msg] = self::postAll($s, ['type' => 'message', 'attachments' => [['contentType' => 'application/vnd.microsoft.card.adaptive', 'contentUrl' => null, 'content' => $card]]]);
        if ($ok) self::mark((int) $s['id'], array_map(fn($v) => $v[0] . ':' . $v[1], $pick));
        return [$ok, $msg];
    }

    /**
     * Vlastní zpráva studentům (např. zrušená výuka) – do vybraných kanálů předmětu.
     * $urgent = výrazná červená karta. $only = indexy kanálů (prázdné = všechny). @return array{0:bool,1:string}
     */
    public static function message(array $s, string $title, string $text, bool $urgent, array $only = []): array
    {
        $base = rtrim((string) ($s['teams_base'] ?? ''), '/') ?: rtrim(abs_url(''), '/');
        $title = trim(mb_substr($title, 0, 200)); $text = trim(mb_substr($text, 0, 3000));
        if ($title === '' && $text === '') return [false, 'Napište text zprávy.'];
        $inner = [];
        if ($title !== '') $inner[] = ['type' => 'TextBlock', 'text' => ($urgent ? '⚠️ ' : '📣 ') . $title, 'weight' => 'Bolder', 'size' => 'Large', 'wrap' => true, 'color' => $urgent ? 'Attention' : 'Default'];
        $inner[] = ['type' => 'TextBlock', 'text' => (string) $s['name'], 'isSubtle' => true, 'spacing' => 'None', 'wrap' => true];
        if ($text !== '') $inner[] = ['type' => 'TextBlock', 'text' => $text, 'wrap' => true];
        $body = [['type' => 'Container', 'style' => $urgent ? 'attention' : 'emphasis', 'bleed' => true, 'items' => $inner]];
        $card = ['$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json', 'type' => 'AdaptiveCard', 'version' => '1.4', 'body' => $body,
                 'actions' => [['type' => 'Action.OpenUrl', 'title' => 'Otevřít předmět', 'url' => $base . '/p/' . $s['slug']]]];
        $payload = ['type' => 'message', 'attachments' => [['contentType' => 'application/vnd.microsoft.card.adaptive', 'contentUrl' => null, 'content' => $card]]];
        $hooks = self::hooks($s);
        if ($only) { $sel = []; foreach ($only as $i) if (isset($hooks[(int) $i])) $sel[] = $hooks[(int) $i]['name'] . ' | ' . $hooks[(int) $i]['url']; if (!$sel) return [false, 'Vyberte aspoň jeden kanál.']; return self::postAll(implode("\n", $sel), $payload); }
        return self::postAll($s, $payload);
    }

    /** Označí položky jako oznámené (bez odeslání). */
    public static function mark(int $sid, array $keys): void
    {
        foreach ($keys as $k) { [$kind, $id] = array_pad(explode(':', (string) $k, 2), 2, 0); if (isset(self::KIND_LBL[$kind])) Db::q('INSERT IGNORE INTO teams_sent (subject_id, kind, ref_id) VALUES (?, ?, ?)', [$sid, $kind, (int) $id]); }
    }

    /** Při zapnutí: to, co už studenti vidí, se neoznamuje (jen nové věci). */
    public static function seed(int $sid): void
    {
        foreach (self::visible($sid) as [$k, $id]) Db::q('INSERT IGNORE INTO teams_sent (subject_id, kind, ref_id) VALUES (?, ?, ?)', [$sid, $k, $id]);
    }
}
