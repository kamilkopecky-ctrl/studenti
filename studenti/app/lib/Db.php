<?php
declare(strict_types=1);

/**
 * PDO s volitelnou předponou tabulek (config db.prefix, např. „pst_“) – kvůli sdílené databázi
 * s jiným systémem. SQL v aplikaci píše holé názvy tabulek, předpona se doplní automaticky
 * za FROM / JOIN / INTO / UPDATE / TABLE / REFERENCES.
 */
class PrefixPdo extends PDO
{
    public const TABLES = ['settings', 'admins', 'subjects', 'subject_aliases', 'subject_codes', 'presentations', 'subject_presentation', 'slides', 'materials', 'videos', 'links', 'keywords', 'concept_maps', 'tests', 'questions', 'answers', 'test_attempts', 'shares', 'chat_users', 'chat_messages', 'chat_reactions', 'chat_reports', 'presence', 'events', 'login_attempts', 'ai_log', 'access_codes', 'outcomes', 'lessons', 'lesson_items', 'subject_material', 'teams_sent', 'vy_lessons', 'vy_steps', 'vy_runs', 'vy_responses', 'vy_questions', 'vy_qvotes', 'vy_seen', 'subject_questions', 'subject_qvotes', 'subject_ratings', 'subject_learners', 'subject_notes', 'collab_boards', 'collab_items', 'collab_likes'];
    public string $prefix = '';

    public static function rewrite(string $sql, string $prefix): string
    {
        if ($prefix === '') return $sql;
        static $re = null;
        $re ??= '~\b(FROM|JOIN|INTO|UPDATE|TABLE(?:\s+IF\s+(?:NOT\s+)?EXISTS)?|REFERENCES)(\s+)(`?)(' . implode('|', self::TABLES) . ')(`?)(?![\w.])~i';
        return (string) preg_replace($re, '$1$2$3' . $prefix . '$4$5', $sql);
    }
    public function exec(string $statement): int|false { return parent::exec(self::rewrite($statement, $this->prefix)); }
    public function prepare(string $query, array $options = []): PDOStatement|false { return parent::prepare(self::rewrite($query, $this->prefix), $options); }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $query = self::rewrite($query, $this->prefix);
        return $fetchMode === null ? parent::query($query) : parent::query($query, $fetchMode, ...$fetchModeArgs);
    }
}

final class Db
{
    /** předpona tabulek z konfigurace (prázdná = bez předpony) */
    public static function prefix(): string { return preg_replace('~[^a-z0-9_]~i', '', (string) ($GLOBALS['CONFIG']['db']['prefix'] ?? '')); }

    private static ?PrefixPdo $pdo = null;

    public static function pdo(): PrefixPdo
    {
        if (!self::$pdo) {
            $c = $GLOBALS['CONFIG']['db'] ?? [];
            self::$pdo = new PrefixPdo($c['dsn'] ?? '', $c['user'] ?? '', $c['pass'] ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$pdo->prefix = self::prefix();
            self::$pdo->exec("SET NAMES utf8mb4, time_zone = '" . date('P') . "'");
        }
        return self::$pdo;
    }

    public static function q(string $sql, array $p = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($p);
        return $st;
    }

    public static function all(string $sql, array $p = []): array { return self::q($sql, $p)->fetchAll(); }
    public static function one(string $sql, array $p = []): ?array { $r = self::q($sql, $p)->fetch(); return $r ?: null; }
    public static function val(string $sql, array $p = []) { $r = self::q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

    public static function insert(string $table, array $row): int
    {
        $cols = array_keys($row);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        self::q($sql, array_values($row));
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $row, string $where, array $wp = []): void
    {
        $set = implode(',', array_map(fn($c) => "`$c` = ?", array_keys($row)));
        self::q("UPDATE `$table` SET $set WHERE $where", array_merge(array_values($row), $wp));
    }
}
