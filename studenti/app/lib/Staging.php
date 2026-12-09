<?php
declare(strict_types=1);

/**
 * Velké soubory bez ohledu na limit hostingu:
 *  1) prohlížeč pošle soubor po kouscích (admin/api/upload/chunk) – každý kousek je pod limitem upload_max_filesize,
 *  2) nebo se soubor nahraje přes FTP do storage/ftp/ a v administraci se jen vybere.
 * Následný požadavek pak místo souboru pošle pole „<pole>__staged“ (token) nebo „<pole>__ftp“ (název)
 * a materialize() z nich udělá běžný záznam v $_FILES – zbytek systému nic dalšího řešit nemusí.
 */
final class Staging
{
    public const MAX_TOTAL = 3 * 1024 * 1024 * 1024; // 3 GB

    public static function tmpDir(): string { return Upload::dir('tmp/upload'); }
    public static function ftpDir(): string
    {
        $d = Upload::dir('ftp');
        if (!is_file($d . '/README.txt')) @file_put_contents($d . '/README.txt', "Sem nahrajte přes FTP velké soubory (prezentace PPTX, videa MP4, PDF, zálohy ZIP),\nkteré nejdou nahrát přes prohlížeč. V administraci je pak vyberete v nabídce „Soubor z FTP“.\nPo zpracování se soubor ze složky přesune na správné místo.\n");
        return $d;
    }

    /** nejmenší z limitů PHP pro jeden požadavek (v bajtech) */
    public static function requestLimit(): int
    {
        $b = function (string $v): int {
            $v = trim($v); if ($v === '' || $v === '-1' || $v === '0') return PHP_INT_MAX;
            $n = (float) $v; $u = strtolower(substr($v, -1));
            return (int) ($n * ($u === 'g' ? 1073741824 : ($u === 'm' ? 1048576 : ($u === 'k' ? 1024 : 1))));
        };
        return min($b((string) ini_get('upload_max_filesize')), $b((string) ini_get('post_max_size')));
    }

    /** velikost kousku pro prohlížeč: max. 8 MB a pohodlně pod limitem hostingu */
    public static function chunkSize(): int
    {
        return (int) max(512 * 1024, min(8 * 1048576, (int) (self::requestLimit() * 0.7)));
    }

    public static function chunk(array $in): array
    {
        $token = (string) ($in['token'] ?? '');
        if (!preg_match('~^[a-f0-9]{16,40}$~', $token)) throw new RuntimeException('Neplatný token nahrávání.');
        $index = (int) ($in['index'] ?? -1); $total = (int) ($in['total'] ?? 0); $offset = (int) ($in['offset'] ?? 0); $size = (int) ($in['size'] ?? 0);
        if ($index < 0 || $total < 1 || $index >= $total || $size < 1) throw new RuntimeException('Neplatný kousek souboru.');
        if ($size > self::MAX_TOTAL) throw new RuntimeException('Soubor je příliš velký (max. 3 GB).');
        $f = $_FILES['chunk'] ?? null;
        if (!$f || ($err = Upload::error($f))) throw new RuntimeException($err ?? 'Chybí data.');
        if ($index === 0) self::cleanup();
        $part = self::tmpDir() . '/' . $token . '.part';
        $have = is_file($part) ? (int) filesize($part) : 0;
        if ($index === 0) $have = 0;
        if ($offset > $have) throw new RuntimeException('Chybí předchozí část souboru – zkuste nahrát znovu.');
        $fh = fopen($part, $index === 0 ? 'wb' : 'r+b');
        if (!$fh) throw new RuntimeException('Do složky storage/tmp nejde zapisovat.');
        ftruncate($fh, $offset); fseek($fh, $offset); // opakovaný kousek (po výpadku) přepíše stejné místo
        $src = fopen($f['tmp_name'], 'rb');
        stream_copy_to_stream($src, $fh);
        fclose($src); fclose($fh);
        clearstatcache(true, $part);
        if ($index < $total - 1) return ['ok' => true, 'done' => false, 'received' => (int) filesize($part)];
        if ((int) filesize($part) !== $size) { @unlink($part); throw new RuntimeException('Soubor nedorazil celý – zkuste to znovu.'); }
        $name = mb_substr(basename(str_replace('\\', '/', (string) ($in['name'] ?? 'soubor'))), 0, 200);
        rename($part, self::tmpDir() . '/' . $token . '.bin');
        file_put_contents(self::tmpDir() . '/' . $token . '.json', json_encode(['name' => $name, 'size' => $size, 't' => time()], JSON_UNESCAPED_UNICODE));
        return ['ok' => true, 'done' => true, 'token' => $token];
    }

    /** převede pole __staged / __ftp na záznamy v $_FILES */
    public static function materialize(): void
    {
        foreach ($_POST as $k => $v) {
            if (!is_string($v) || $v === '' || !preg_match('~^([A-Za-z0-9_]+)__(staged|ftp)$~', (string) $k, $m)) continue;
            $field = $m[1];
            if ($m[2] === 'staged') {
                if (!preg_match('~^[a-f0-9]{16,40}$~', $v)) continue;
                $bin = self::tmpDir() . '/' . $v . '.bin';
                $meta = json_decode((string) @file_get_contents(self::tmpDir() . '/' . $v . '.json'), true) ?: [];
                if (!is_file($bin)) throw new RuntimeException('Nahraný soubor už na serveru není – nahrajte ho prosím znovu.');
                $_FILES[$field] = ['name' => (string) ($meta['name'] ?? 'soubor'), 'type' => '', 'tmp_name' => $bin, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize($bin)];
                @unlink(self::tmpDir() . '/' . $v . '.json');
            } else {
                $name = basename(str_replace('\\', '/', $v));
                $path = self::ftpDir() . '/' . $name;
                if ($name === '' || $name[0] === '.' || !is_file($path)) throw new RuntimeException('Soubor „' . $name . '“ ve složce storage/ftp/ nenalezen.');
                $_FILES[$field] = ['name' => $name, 'type' => '', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize($path)];
            }
        }
    }

    /** soubory nahrané přes FTP (volitelně jen s danými příponami) */
    public static function ftpList(array $ext = []): array
    {
        $out = [];
        foreach (glob(self::ftpDir() . '/*') ?: [] as $p) {
            $n = basename($p);
            if (!is_file($p) || $n[0] === '.' || $n === 'README.txt') continue;
            if ($ext && !in_array(strtolower(pathinfo($n, PATHINFO_EXTENSION)), $ext, true)) continue;
            $out[] = ['name' => $n, 'size' => (int) filesize($p), 'mtime' => (int) filemtime($p)];
        }
        usort($out, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
        return $out;
    }

    /** smaže rozpracované a nepoužité kousky starší než 1 den */
    public static function cleanup(): void
    {
        foreach (glob(self::tmpDir() . '/*') ?: [] as $p) if (is_file($p) && filemtime($p) < time() - 86400) @unlink($p);
    }
}
