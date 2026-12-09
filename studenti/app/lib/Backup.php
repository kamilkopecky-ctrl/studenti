<?php
declare(strict_types=1);

/**
 * Export a import celého obsahu (záloha / přestěhování na jiný hosting).
 * ZIP obsahuje: manifest.json, db/<tabulka>.jsonl (řádek = záznam) a storage/… (nahrané soubory).
 * Adresy webu se neukládají, takže import funguje na jiné doméně, subdoméně i v podsložce.
 */
final class Backup
{
    public const FORMAT = 'pro-studenty-backup';
    public const VERSION = 1;

    /** tabulky v pořadí; volitelné skupiny lze z exportu vynechat */
    public const TABLES = [
        'settings', 'admins', 'subjects', 'subject_aliases', 'subject_codes', 'access_codes',
        'presentations', 'subject_presentation', 'slides', 'materials', 'videos', 'links', 'keywords', 'outcomes', 'lessons', 'lesson_items', 'subject_material', 'teams_sent', 'vy_lessons', 'vy_steps', 'subject_questions', 'subject_ratings', 'subject_notes',
        'concept_maps', 'tests', 'questions', 'answers', 'shares',
        'chat_users', 'chat_messages', 'chat_reactions', 'chat_reports',
        'test_attempts', 'events', 'ai_log', 'vy_runs', 'vy_responses', 'vy_questions', 'vy_qvotes', 'subject_qvotes', 'subject_learners',
        'collab_boards', 'collab_items', 'collab_likes',
    ];
    public const OPTIONAL = [
        'chat' => ['chat_users', 'chat_messages', 'chat_reactions', 'chat_reports'],
        'stats' => ['events', 'test_attempts', 'ai_log', 'vy_runs', 'vy_responses', 'vy_questions', 'vy_qvotes'],
    ];
    /** složky ve storage/, které se nepřenášejí */
    private const SKIP_DIRS = ['tmp', 'import'];
    /** už komprimované formáty ukládáme bez další komprese (rychlejší) */
    private const STORE_EXT = ['webp', 'jpg', 'jpeg', 'png', 'gif', 'mp3', 'mp4', 'webm', 'm4a', 'ogg', 'pdf', 'pptx', 'docx', 'xlsx', 'zip'];

    public static function tmpDir(): string { return Upload::dir('tmp'); }
    public static function importDir(): string { return Upload::dir('import'); }

    private static function prepareLimits(): void
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');
        ignore_user_abort(true);
    }

    /** @param array{chat?:bool,stats?:bool} $opt  @return string cesta k vytvořenému ZIPu */
    public static function export(array $opt = []): string
    {
        self::prepareLimits();
        foreach (glob(self::tmpDir() . '/export-*.zip') ?: [] as $old) if (filemtime($old) < time() - 3600) @unlink($old);
        $file = self::tmpDir() . '/export-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Nepodařilo se vytvořit soubor zálohy (zkontrolujte zápis do storage/).');

        $skipTables = [];
        foreach (self::OPTIONAL as $k => $tables) if (empty($opt[$k])) $skipTables = array_merge($skipTables, $tables);
        $counts = []; $tmpFiles = [];
        $pfx = Db::prefix();
        $existing = [];
        foreach (Db::pdo()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $n) { // jen tabulky tohoto systému (s jeho předponou)
            $n = (string) $n;
            if ($pfx === '') $existing[] = $n; elseif (str_starts_with($n, $pfx)) $existing[] = substr($n, strlen($pfx));
        }
        foreach (self::TABLES as $t) {
            if (in_array($t, $skipTables, true) || !in_array($t, $existing, true)) continue;
            $tmp = self::tmpDir() . '/' . $t . '-' . bin2hex(random_bytes(3)) . '.jsonl';
            $fh = fopen($tmp, 'wb');
            $n = 0;
            $st = Db::pdo()->query("SELECT * FROM `$t`", PDO::FETCH_ASSOC);
            foreach ($st as $row) {
                if ($t === 'settings' && str_starts_with((string) $row['k'], 'salt_')) continue;
                fwrite($fh, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
                $n++;
            }
            fclose($fh);
            $zip->addFile($tmp, 'db/' . $t . '.jsonl');
            $counts[$t] = $n;
            $tmpFiles[] = $tmp;
        }

        $files = 0; $bytes = 0;
        $base = realpath(STORAGE);
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (!$f->isFile()) continue;
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($base) + 1));
            $top = explode('/', $rel)[0];
            if (in_array($top, self::SKIP_DIRS, true) || $rel === 'installed.lock') continue;
            $name = 'storage/' . $rel;
            $zip->addFile($f->getPathname(), $name);
            if (in_array(strtolower($f->getExtension()), self::STORE_EXT, true)) $zip->setCompressionName($name, ZipArchive::CM_STORE);
            $files++; $bytes += $f->getSize();
        }

        $manifest = [
            'format' => self::FORMAT, 'version' => self::VERSION, 'app_version' => APP_VERSION, 'created' => date('c'),
            'source' => ($_SERVER['HTTP_HOST'] ?? 'cli') . base_path(), 'php' => PHP_VERSION,
            'tables' => $counts, 'files' => $files, 'bytes' => $bytes,
            'include' => ['chat' => !empty($opt['chat']), 'stats' => !empty($opt['stats'])],
        ];
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('CTI-ME.txt', "Záloha portálu Pro studenty (Kamil Kopecký), verze systému " . APP_VERSION . ", z " . date('j. n. Y H:i') . ".\nNahrajte ji v administraci: Záloha a přenos › Importovat.\nObsahuje databázi (složka db/) a nahrané soubory (složka storage/). Neobsahuje hesla k databázi ani API klíče.\n");
        if (!$zip->close()) throw new RuntimeException('Zápis zálohy se nepodařil (málo místa na disku?).');
        foreach ($tmpFiles as $t) @unlink($t);
        return $file;
    }

    /** základní informace o ZIPu (bez importu) */
    public static function inspect(string $file): array
    {
        $zip = new ZipArchive();
        if ($zip->open($file) !== true) throw new RuntimeException('Soubor není platný ZIP.');
        $m = json_decode((string) $zip->getFromName('manifest.json'), true);
        $zip->close();
        if (!is_array($m) || ($m['format'] ?? '') !== self::FORMAT) throw new RuntimeException('Tohle není záloha portálu Pro studenty (chybí manifest.json).');
        if ((int) ($m['version'] ?? 0) > self::VERSION || (isset($m['app_version']) && (int) explode('.', (string) $m['app_version'])[0] > (int) explode('.', APP_VERSION)[0])) {
            throw new RuntimeException('Záloha pochází z novější verze systému (' . ($m['app_version'] ?? '?') . ', tady běží ' . APP_VERSION . '). Nejdřív systém aktualizujte.');
        }
        return $m;
    }

    /**
     * Nahradí obsah webu obsahem zálohy.
     * @param string $currentAdminEmail  správce, který import spouští – zůstane mu přístup i když v záloze není
     * @return array{tables:array,files:int,manifest:array}
     */
    public static function import(string $file, string $currentAdminEmail = ''): array
    {
        self::prepareLimits();
        $manifest = self::inspect($file);
        $keepAdmin = $currentAdminEmail !== '' ? Db::one('SELECT name, email, password_hash, avatar FROM admins WHERE email = ?', [$currentAdminEmail]) : null;

        $zip = new ZipArchive();
        if ($zip->open($file) !== true) throw new RuntimeException('Soubor není platný ZIP.');

        // 1) soubory – nejdřív, aby po importu databáze nic nechybělo
        $files = 0;
        $base = realpath(STORAGE);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (!str_starts_with($name, 'storage/') || str_ends_with($name, '/')) continue;
            $rel = substr($name, 8);
            if ($rel === '' || str_contains($rel, '..') || str_contains($rel, "\0") || str_starts_with($rel, '/') || !preg_match('~^[A-Za-z0-9_./ -]+$~', $rel)) continue;
            $top = explode('/', $rel)[0];
            if (in_array($top, self::SKIP_DIRS, true)) continue;
            $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
            if (in_array($ext, ['php', 'phtml', 'phar', 'php7', 'php8', 'cgi', 'pl', 'sh'], true)) continue;
            $dest = $base . '/' . $rel;
            if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0775, true);
            $in = $zip->getStream($name);
            if (!$in) continue;
            $out = fopen($dest, 'wb');
            stream_copy_to_stream($in, $out);
            fclose($out); fclose($in);
            $files++;
        }

        // 2) databáze
        $pdo = Db::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $counts = [];
        try {
            $present = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                if (preg_match('~^db/([a-z_]+)\.jsonl$~', (string) $zip->getNameIndex($i), $m)) $present[] = $m[1];
            }
            foreach (self::TABLES as $t) {
                if (!in_array($t, $present, true)) continue;
                $cols = array_column(Db::all("SHOW COLUMNS FROM `$t`"), 'Field');
                $pdo->exec("DELETE FROM `$t`");
                $in = $zip->getStream('db/' . $t . '.jsonl');
                $batch = []; $n = 0; $useCols = null;
                $flush = function () use (&$batch, &$useCols, $t, $pdo) {
                    if (!$batch) return;
                    $ph = '(' . implode(',', array_fill(0, count($useCols), '?')) . ')';
                    $sql = "INSERT INTO `$t` (`" . implode('`,`', $useCols) . '`) VALUES ' . implode(',', array_fill(0, count($batch), $ph));
                    $vals = [];
                    foreach ($batch as $r) foreach ($useCols as $c) $vals[] = $r[$c] ?? null;
                    $pdo->prepare($sql)->execute($vals);
                    $batch = [];
                };
                while (($line = fgets($in)) !== false) {
                    $row = json_decode($line, true);
                    if (!is_array($row)) continue;
                    if ($useCols === null) $useCols = array_values(array_intersect(array_keys($row), $cols));
                    if (!$useCols) break;
                    $batch[] = $row; $n++;
                    if (count($batch) >= 300) $flush();
                }
                $flush();
                fclose($in);
                $counts[$t] = $n;
            }
            // správce, který import spustil, si ponechá přístup
            if ($keepAdmin && !Db::val('SELECT 1 FROM admins WHERE email = ?', [$keepAdmin['email']])) Db::insert('admins', $keepAdmin);
            // statistiky a chat, které nebyly v záloze, se vyprázdní, aby neodkazovaly na neexistující obsah
            foreach (self::OPTIONAL as $tables) foreach ($tables as $t) if (!in_array($t, $present, true)) $pdo->exec("DELETE FROM `$t`");
            $pdo->exec('DELETE FROM presence');
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            $zip->close();
        }
        return ['tables' => $counts, 'files' => $files, 'manifest' => $manifest];
    }

    /** ZIPy čekající ve storage/import (nahrané přes FTP) */
    public static function pending(): array
    {
        $out = [];
        foreach (glob(self::importDir() . '/*.zip') ?: [] as $f) $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        usort($out, fn($a, $b) => $b['time'] <=> $a['time']);
        return $out;
    }

    public static function stats(): array
    {
        $bytes = 0; $files = 0;
        $base = realpath(STORAGE);
        if ($base) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)) as $f) {
            if (!$f->isFile()) continue;
            $top = explode('/', str_replace('\\', '/', substr($f->getPathname(), strlen($base) + 1)))[0];
            if (in_array($top, self::SKIP_DIRS, true)) continue;
            $files++; $bytes += $f->getSize();
        }
        return ['files' => $files, 'bytes' => $bytes, 'events' => (int) Db::val('SELECT COUNT(*) FROM events'), 'chat' => (int) Db::val('SELECT COUNT(*) FROM chat_messages')];
    }
}
