<?php
declare(strict_types=1);

/** Anonymní měření návštěvnosti bez cookies: hash IP + prohlížeče + denní sůl, která se každý den mění. */
final class Stats
{
    public static function isBot(): bool
    {
        $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
        return $ua === '' || (bool) preg_match('~bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget|python|headless~', $ua);
    }

    public static function visitor(): string
    {
        $today = date('Y-m-d');
        $salt = setting('salt_' . $today);
        if (!$salt) {
            $salt = bin2hex(random_bytes(16));
            set_setting('salt_' . $today, $salt);
            Db::q("DELETE FROM settings WHERE k LIKE 'salt\\_%' AND k <> ?", ['salt_' . $today]);
        }
        return substr(hash('sha256', $salt . client_ip() . ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 16);
    }

    public static function device(): string
    {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        if (preg_match('~iPad|Tablet|Android(?!.*Mobile)~i', $ua)) return 'tablet';
        if (preg_match('~Mobile|iPhone|Android~i', $ua)) return 'mobile';
        return 'desktop';
    }

    public static function track(string $type, ?string $objType = null, ?int $objId = null, ?int $sub = null, ?int $value = null, string $source = 'web'): void
    {
        if (self::isBot()) return;
        try {
            Db::insert('events', [
                'type' => substr($type, 0, 24), 'object_type' => $objType, 'object_id' => $objId, 'sub_id' => $sub,
                'visitor_hash' => self::visitor(), 'source' => substr($source, 0, 20), 'device' => self::device(), 'value' => $value,
            ]);
        } catch (Throwable $e) { /* statistiky nikdy nesmí shodit stránku */ }
    }

    public static function onlineMinutes(): int { return max(1, (int) setting('presence_minutes', '15')); }

    public static function onlineCount(?int $subjectId = null): int
    {
        $m = self::onlineMinutes();
        if ($subjectId) return (int) Db::val("SELECT COUNT(*) FROM presence WHERE subject_id = ? AND last_activity > NOW() - INTERVAL $m MINUTE", [$subjectId]);
        return (int) Db::val("SELECT COUNT(DISTINCT chat_user_id) FROM presence WHERE last_activity > NOW() - INTERVAL $m MINUTE");
    }

    public static function onlineBySubject(): array
    {
        $m = self::onlineMinutes();
        $r = [];
        foreach (Db::all("SELECT subject_id, COUNT(*) n FROM presence WHERE last_activity > NOW() - INTERVAL $m MINUTE GROUP BY subject_id") as $row) $r[(int) $row['subject_id']] = (int) $row['n'];
        return $r;
    }

    /** Údržba: staré události (13 měsíců) a staré záznamy přítomnosti. */
    /** student, který předmět studoval (jednou za den se aktualizuje datum poslední návštěvy) */
    public static function learner(int $subjectId, int $chatUserId): void
    {
        if ($subjectId <= 0 || $chatUserId <= 0) return;
        try { Db::q('INSERT INTO subject_learners (subject_id, chat_user_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE last_at = IF(last_at < NOW() - INTERVAL 1 DAY, NOW(), last_at)', [$subjectId, $chatUserId]); }
        catch (Throwable $e) {}
    }

    public static function cleanup(): void
    {
        Db::q('DELETE FROM events WHERE created_at < NOW() - INTERVAL 13 MONTH');
        Db::q('DELETE FROM presence WHERE last_activity < NOW() - INTERVAL 1 DAY');
    }
}
