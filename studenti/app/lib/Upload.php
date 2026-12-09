<?php
declare(strict_types=1);

/** Ukládání nahraných souborů do storage/ s kontrolou typu a náhodnými názvy. */
final class Upload
{
    public const IMAGE = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    public const PDF = ['application/pdf' => 'pdf'];
    public const AUDIO = ['audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav', 'audio/ogg' => 'ogg', 'audio/webm' => 'webm', 'video/webm' => 'webm', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a'];
    public const VIDEO = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];
    /** 3D modely (glTF binární) */
    public const MODEL = ['model/gltf-binary' => 'glb', 'application/octet-stream' => 'glb'];
    /** dokumenty a obrázky, které jdou nahrát do Materiálů */
    public const DOCS = ['application/pdf' => 'pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx', 'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx', 'application/zip' => 'zip', 'application/msword' => 'doc', 'application/vnd.ms-powerpoint' => 'ppt', 'application/vnd.ms-excel' => 'xls', 'application/vnd.oasis.opendocument.text' => 'odt', 'application/vnd.oasis.opendocument.presentation' => 'odp', 'application/vnd.oasis.opendocument.spreadsheet' => 'ods', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    public static function dir(string $sub): string
    {
        $d = STORAGE . '/' . trim($sub, '/');
        if (!is_dir($d)) mkdir($d, 0775, true);
        return $d;
    }

    public static function error(array $f): ?string
    {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return 'Nebyl vybrán žádný soubor.';
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return 'Soubor je větší, než hosting povoluje (upload_max_filesize = ' . ini_get('upload_max_filesize') . ').';
        if ($f['error'] !== UPLOAD_ERR_OK) return 'Nahrání se nepovedlo (kód ' . $f['error'] . ').';
        return null;
    }

    public static function mime(string $path): string
    {
        $fi = new finfo(FILEINFO_MIME_TYPE);
        return (string) $fi->file($path);
    }

    /** Uloží soubor povoleného typu, vrátí relativní cestu v storage/ */
    public static function store(array $f, string $sub, array $allowed): string
    {
        if ($err = self::error($f)) throw new RuntimeException($err);
        $mime = self::mime($f['tmp_name']);
        if (!isset($allowed[$mime])) throw new RuntimeException('Nepovolený typ souboru (' . $mime . ').');
        $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        $dest = self::dir($sub) . '/' . $name;
        if (!move_uploaded_file($f['tmp_name'], $dest) && !rename($f['tmp_name'], $dest)) throw new RuntimeException('Soubor se nepodařilo uložit.');
        return trim($sub, '/') . '/' . $name;
    }

    /** Obrázek: zmenší na max. rozměr a uloží jako WebP. */
    public static function storeImage(array $f, string $sub, int $max = 1600): string
    {
        if ($err = self::error($f)) throw new RuntimeException($err);
        $mime = self::mime($f['tmp_name']);
        if (!isset(self::IMAGE[$mime])) throw new RuntimeException('Obrázek musí být JPG, PNG, WebP nebo GIF.');
        return self::saveImageData((string) file_get_contents($f['tmp_name']), $sub, $max);
    }

    /**
     * Projde strukturu GIFu: vrátí snímky s pozicí popisu obrázku, paletou a předchozím GCE (průhlednost, zpoždění).
     * @return array{ok:bool, frames:array<int,array{desc:int,pal:string,gce:?int}>}
     */
    public static function gifFrames(string $d): array
    {
        $n = strlen($d);
        if ($n < 13 || !in_array(substr($d, 0, 6), ['GIF87a', 'GIF89a'], true)) return ['ok' => false, 'frames' => []];
        $p = 13; $packed = ord($d[10]); $gct = '';
        if ($packed & 0x80) { $sz = 3 * (2 << ($packed & 7)); $gct = substr($d, 13, $sz); $p += $sz; }
        $frames = []; $gce = null;
        $skipSub = function (int $p) use ($d, $n): int { while ($p < $n) { $l = ord($d[$p]); $p++; if ($l === 0) return $p; $p += $l; } return $n; };
        while ($p < $n) {
            $b = ord($d[$p]);
            if ($b === 0x3B) return ['ok' => true, 'frames' => $frames];
            if ($b === 0x21) {
                if ($p + 1 >= $n) break;
                if (ord($d[$p + 1]) === 0xF9) { $gce = $p; }
                $p = $skipSub($p + 2);
            } elseif ($b === 0x2C) {
                if ($p + 10 > $n) break;
                $ip = ord($d[$p + 9]); $pal = $gct; $q = $p + 10;
                if ($ip & 0x80) { $sz = 3 * (2 << ($ip & 7)); $pal = substr($d, $q, $sz); $q += $sz; }
                $frames[] = ['desc' => $p, 'pal' => $pal, 'gce' => $gce];
                $gce = null;
                $p = $skipSub($q + 1); // LZW min. velikost kódu + data
            } else break;
        }
        return ['ok' => (bool) $frames, 'frames' => $frames];
    }

    public static function isAnimatedGif(string $d): bool
    {
        return strncmp($d, 'GIF8', 4) === 0 && count(self::gifFrames($d)['frames']) > 1;
    }

    /**
     * GIF: barvu (typicky bílou) nastaví jako průhlednou ve všech snímcích a každý snímek před dalším smaže,
     * aby se animace „nerozmazávala“. Jde to jen u GIFů z celých snímků bez vlastní průhlednosti –
     * optimalizované GIFy (snímek = jen změněný výřez) by se rozbily, pak vrací null.
     */
    public static function gifTransparent(string $d, array $rgb, int $tol = 6): ?string
    {
        $g = self::gifFrames($d);
        if (!$g['ok']) return null;
        $W = ord($d[6]) | (ord($d[7]) << 8); $H = ord($d[8]) | (ord($d[9]) << 8);
        foreach ($g['frames'] as $f) {
            $p = $f['desc'];
            $x = ord($d[$p + 1]) | (ord($d[$p + 2]) << 8); $y = ord($d[$p + 3]) | (ord($d[$p + 4]) << 8);
            $w = ord($d[$p + 5]) | (ord($d[$p + 6]) << 8); $h = ord($d[$p + 7]) | (ord($d[$p + 8]) << 8);
            if ($x || $y || $w !== $W || $h !== $H) return null;
            if ($f['gce'] !== null && (ord($d[$f['gce'] + 3]) & 1)) return null;
        }
        $ins = []; // pozice => vložené bajty; úpravy GCE na místě
        foreach ($g['frames'] as $f) {
            $idx = -1; $best = $tol * 3 + 1;
            for ($i = 0, $c = intdiv(strlen($f['pal']), 3); $i < $c; $i++) {
                $dd = abs(ord($f['pal'][$i * 3]) - $rgb[0]) + abs(ord($f['pal'][$i * 3 + 1]) - $rgb[1]) + abs(ord($f['pal'][$i * 3 + 2]) - $rgb[2]);
                if ($dd < $best) { $best = $dd; $idx = $i; if (!$dd) break; }
            }
            if ($idx < 0) continue;
            if ($f['gce'] !== null) {
                $pk = ord($d[$f['gce'] + 3]);
                $d[$f['gce'] + 3] = chr(($pk & ~0x1C) | 0x08 | 1); // průhlednost + smazat snímek (disposal 2)
                $d[$f['gce'] + 6] = chr($idx);
            } else {
                $ins[$f['desc']] = "\x21\xF9\x04\x09\x00\x00" . chr($idx) . "\x00";
            }
        }
        krsort($ins);
        foreach ($ins as $pos => $bytes) $d = substr($d, 0, $pos) . $bytes . substr($d, $pos);
        return 'GIF89a' . substr($d, 6);
    }

    /**
     * Animovaný GIF s průhlednou barvou poctivě: snímky se složí (podle pravidel GIFu), barva se zprůhlední
     * a uloží se znovu jako celé snímky, které se před dalším smažou. Funguje i pro optimalizované GIFy.
     * Vrací null, když je GIF moc velký nebo se nepodaří.
     */
    public static function gifRecomposite(string $d, array $rgb, int $tol = 8, int $maxPixels = 40000000): ?string
    {
        if (!function_exists('imagecreatefromstring') || strncmp($d, 'GIF8', 4) !== 0) return null;
        $n = strlen($d);
        $W = ord($d[6]) | (ord($d[7]) << 8); $H = ord($d[8]) | (ord($d[9]) << 8);
        $lsd = ord($d[10]); $p = 13; $gct = '';
        if ($lsd & 0x80) { $sz = 3 * (2 << ($lsd & 7)); $gct = substr($d, 13, $sz); $p += $sz; }
        $frames = []; $gce = null; $loop = '';
        $sub = function (int $p) use ($d, $n): int { while ($p < $n) { $l = ord($d[$p]); $p++; if ($l === 0) return $p; $p += $l; } return $n; };
        while ($p < $n) {
            $b = ord($d[$p]);
            if ($b === 0x3B) break;
            if ($b === 0x21) {
                $lab = ord($d[$p + 1]); $e = $sub($p + 2);
                if ($lab === 0xF9) $gce = ['pk' => ord($d[$p + 3]), 'delay' => ord($d[$p + 4]) | (ord($d[$p + 5]) << 8), 'ti' => ord($d[$p + 6])];
                elseif ($lab === 0xFF && substr($d, $p + 3, 11) === 'NETSCAPE2.0') $loop = substr($d, $p, $e - $p);
                $p = $e;
            } elseif ($b === 0x2C) {
                $x = ord($d[$p + 1]) | (ord($d[$p + 2]) << 8); $y = ord($d[$p + 3]) | (ord($d[$p + 4]) << 8);
                $w = ord($d[$p + 5]) | (ord($d[$p + 6]) << 8); $h = ord($d[$p + 7]) | (ord($d[$p + 8]) << 8);
                $ip = ord($d[$p + 9]); $q = $p + 10; $lct = '';
                if ($ip & 0x80) { $sz = 3 * (2 << ($ip & 7)); $lct = substr($d, $q, $sz); $q += $sz; }
                $e = $sub($q + 1);
                $frames[] = ['x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'ip' => $ip, 'lct' => $lct, 'data' => substr($d, $q, $e - $q), 'gce' => $gce];
                $gce = null; $p = $e;
            } else return null;
        }
        if (count($frames) < 2 || $W * $H * count($frames) > $maxPixels) return null;
        @set_time_limit(300);
        // „klíčová“ barva = průhledno; volíme takovou, která v žádné paletě GIFu není (alfa kanál GD se na hostinzích chová různě)
        $pals = $gct; foreach ($frames as $f) $pals .= $f['lct'];
        $key = null;
        foreach ([[1, 254, 3], [254, 1, 253], [3, 2, 254], [253, 254, 1], [7, 251, 249], [250, 6, 9]] as $k) if (strpos($pals, chr($k[0]) . chr($k[1]) . chr($k[2])) === false) { $key = $k; break; }
        if (!$key) return null;
        $canvas = imagecreatetruecolor($W, $H);
        imagealphablending($canvas, false);
        $clear = imagecolorallocate($canvas, $key[0], $key[1], $key[2]);
        imagefilledrectangle($canvas, 0, 0, $W - 1, $H - 1, $clear);
        $out = 'GIF89a' . pack('vv', $W, $H) . "\x70\x00\x00" . $loop;
        foreach ($frames as $f) {
            $g = $f['gce'] ?? ['pk' => 0, 'delay' => 10, 'ti' => 0];
            $disp = ($g['pk'] >> 2) & 7;
            // jeden snímek jako samostatný GIF → GD ho umí načíst
            $one = 'GIF89a' . pack('vv', $f['w'], $f['h']) . chr($gct !== '' ? ($lsd & 0x87) | 0x70 : 0) . "\x00\x00" . $gct
                . "\x21\xF9\x04" . chr($g['pk'] & 1) . "\x00\x00" . chr($g['ti']) . "\x00"
                . "\x2C" . pack('vvvv', 0, 0, $f['w'], $f['h']) . chr($f['ip']) . $f['lct'] . $f['data'] . "\x3B";
            $fi = @imagecreatefromstring($one);
            if (!$fi || imageistruecolor($fi)) return null;
            $ti = imagecolortransparent($fi);
            for ($i = 0, $c = imagecolorstotal($fi); $i < $c; $i++) {
                if ($i === $ti) continue;
                $col = imagecolorsforindex($fi, $i);
                if (abs($col['red'] - $rgb[0]) <= $tol && abs($col['green'] - $rgb[1]) <= $tol && abs($col['blue'] - $rgb[2]) <= $tol) imagecolorset($fi, $i, $key[0], $key[1], $key[2]);
            }
            $prev = null;
            if ($disp === 3) { $prev = imagecreatetruecolor($W, $H); imagecopy($prev, $canvas, 0, 0, 0, 0, $W, $H); }
            imagecopy($canvas, $fi, $f['x'], $f['y'], 0, 0, $f['w'], $f['h']); // průhledný index snímku GD přeskočí
            imagedestroy($fi);
            // výstupní snímek: celé plátno, průhledná = klíčová barva
            $o = imagecreatetruecolor($W, $H);
            imagecopy($o, $canvas, 0, 0, 0, 0, $W, $H);
            imagetruecolortopalette($o, false, 255);
            $tIdx = imagecolorexact($o, $key[0], $key[1], $key[2]);
            if ($tIdx < 0) $tIdx = imagecolorclosest($o, $key[0], $key[1], $key[2]);
            imagecolortransparent($o, $tIdx);
            ob_start(); imagegif($o); $enc = (string) ob_get_clean(); imagedestroy($o);
            $ep = ord($enc[10]); $q = 13; $pal = '';
            if ($ep & 0x80) { $sz = 3 * (2 << ($ep & 7)); $pal = substr($enc, 13, $sz); $q += $sz; }
            $m = strlen($enc);
            while ($q < $m && ord($enc[$q]) === 0x21) { $q += 2; while ($q < $m) { $l = ord($enc[$q]); $q++; if (!$l) break; $q += $l; } }
            if ($q >= $m || ord($enc[$q]) !== 0x2C) return null;
            $eip = ord($enc[$q + 9]);
            $q2 = $q + 10; if ($eip & 0x80) { $q2 += 3 * (2 << ($eip & 7)); $pal = substr($enc, $q + 10, $q2 - $q - 10); $ep = $eip; }
            $body = substr($enc, $q2, $m - $q2 - 1); // LZW data bez středníku
            $out .= "\x21\xF9\x04" . chr((2 << 2) | 1) . pack('v', $g['delay']) . chr($tIdx) . "\x00"
                . "\x2C" . pack('vvvv', 0, 0, $W, $H) . chr(0x80 | ($eip & 0x40) | ($ep & 7)) . $pal . $body;
            if ($disp === 2) imagefilledrectangle($canvas, $f['x'], $f['y'], $f['x'] + $f['w'] - 1, $f['y'] + $f['h'] - 1, $clear);
            elseif ($disp === 3 && $prev) { imagecopy($canvas, $prev, 0, 0, 0, 0, $W, $H); imagedestroy($prev); }
        }
        imagedestroy($canvas);
        return $out . "\x3B";
    }

    /** Obrázek (truecolor) – barvu blízkou $rgb udělá průhlednou. */
    public static function colorToAlpha($im, array $rgb, int $tol = 10)
    {
        $w = imagesx($im); $h = imagesy($im);
        if (!imageistruecolor($im)) { $t = imagecreatetruecolor($w, $h); imagealphablending($t, false); imagesavealpha($t, true); imagefill($t, 0, 0, imagecolorallocatealpha($t, 0, 0, 0, 127)); imagecopy($t, $im, 0, 0, 0, 0, $w, $h); $im = $t; }
        imagealphablending($im, false); imagesavealpha($im, true);
        $clear = imagecolorallocatealpha($im, $rgb[0], $rgb[1], $rgb[2], 127);
        for ($y = 0; $y < $h; $y++) for ($x = 0; $x < $w; $x++) {
            $c = imagecolorat($im, $x, $y);
            if (abs((($c >> 16) & 255) - $rgb[0]) <= $tol && abs((($c >> 8) & 255) - $rgb[1]) <= $tol && abs(($c & 255) - $rgb[2]) <= $tol) imagesetpixel($im, $x, $y, $clear);
        }
        return $im;
    }

    /**
     * Uloží obrázek pro web: zmenší a převede na WebP (průhlednost zůstane).
     * Animovaný GIF zůstane GIFem (jinak by přišel o animaci). $transparent = barva, která má být průhledná.
     */
    public static function saveImageData(string $data, string $sub, int $max = 1600, ?string $name = null, ?array $transparent = null): string
    {
        if (self::isAnimatedGif($data)) {
            if ($transparent) $data = self::gifTransparent($data, $transparent) ?? $data;
            $name = ($name ?? bin2hex(random_bytes(8))) . '.gif';
            file_put_contents(self::dir($sub) . '/' . $name, $data);
            return trim($sub, '/') . '/' . $name;
        }
        $name = ($name ?? bin2hex(random_bytes(8))) . '.webp';
        $dest = self::dir($sub) . '/' . $name;
        $im = @imagecreatefromstring($data);
        if (!$im) {
            // neznámý formát (např. SVG) uložíme beze změny
            $ext = str_contains(substr($data, 0, 400), '<svg') ? 'svg' : 'bin';
            $dest = substr($dest, 0, -4) . $ext; $name = substr($name, 0, -4) . $ext;
            file_put_contents($dest, $data);
            return trim($sub, '/') . '/' . $name;
        }
        $w = imagesx($im); $h = imagesy($im);
        if ($w > $max || $h > $max) {
            $r = min($max / $w, $max / $h);
            $nw = max(1, (int) round($w * $r)); $nh = max(1, (int) round($h * $r));
            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false); imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $im = $dst;
        } elseif (!imageistruecolor($im)) {
            $dst = imagecreatetruecolor($w, $h);
            imagealphablending($dst, false); imagesavealpha($dst, true);
            $tr = imagecolorallocatealpha($dst, 0, 0, 0, 127); imagefill($dst, 0, 0, $tr);
            imagecopy($dst, $im, 0, 0, 0, 0, $w, $h);
            $im = $dst;
        } else { imagesavealpha($im, true); }
        if ($transparent) $im = self::colorToAlpha($im, $transparent);
        imagewebp($im, $dest, 82);

        return trim($sub, '/') . '/' . $name;
    }

    public static function delete(?string $rel): void
    {
        if (!$rel || str_contains($rel, '..')) return;
        $f = STORAGE . '/' . $rel;
        if (is_file($f)) @unlink($f);
    }

    public static function rrmdir(string $dir): void
    {
        if (!is_dir($dir) || !str_starts_with(realpath($dir), realpath(STORAGE))) return;
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
            $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
        }
        rmdir($dir);
    }
}
