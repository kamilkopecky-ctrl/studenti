<?php
/**
 * Doplnění efektů, které se při exportu do PPTX ztratí (hlavně Canva: „pozadí textu“ – zaoblený pruh za řádky).
 * Porovná textová pole slajdu s obrázkem stejné stránky (export JPG/PNG) a kde je za textem barevný pruh,
 * nastaví prvku tbg = {c, x, y, r}. Slajd zůstává upravitelný.
 */
final class TextFx
{
    /** @return array{data:array, found:int} */
    public static function detect(array $data, string $imgData, int $slideW, int $slideH): array
    {
        $found = 0;
        $im = @imagecreatefromstring($imgData);
        if (!$im) return ['data' => $data, 'found' => 0];
        $iw = imagesx($im); $ih = imagesy($im);
        $bgc = !empty($data['bg']['image']) || !empty($data['bg']['gradient']) ? null : self::hex2rgb((string) ($data['bg']['color'] ?? '#FFFFFF'));
        $hPt = $slideH / 12700;              // výška slajdu v bodech
        $pxPt = $ih / max(1, $hPt);           // pixelů obrázku na 1 pt
        foreach ($data['elements'] ?? [] as $k => $e) {
            if (($e['type'] ?? '') !== 'text' || !empty($e['tbg']) || !empty($e['fill']) || !empty($e['gradient']) || !empty($e['rot'])) continue;
            $paras = array_values(array_filter((array) ($e['paras'] ?? []), fn($p) => trim(implode('', array_column((array) ($p['runs'] ?? []), 't'))) !== ''));
            if (!$paras) continue;
            $size = 18; foreach ((array) $paras[0]['runs'] as $r) if (!empty($r['size'])) { $size = (float) $r['size']; break; }
            $fpx = $size * $pxPt;
            if ($fpx < 8) continue;
            $L = (float) $e['x'] * $iw / 100; $T = (float) $e['y'] * $ih / 100;
            $W = (float) $e['w'] * $iw / 100; $H = (float) $e['h'] * $ih / 100;
            $align = (string) ($paras[0]['align'] ?? 'left');
            $sides = $align === 'right' ? ['r'] : ($align === 'center' ? ['l', 'r'] : ['l']);
            $best = null;
            foreach ($sides as $side) {
                $res = self::probe($im, $iw, $ih, $L, $T, $W, $H, $fpx, $side);
                if ($res && (!$best || $res['share'] > $best['share'])) $best = $res;
            }
            if (!$best) continue;
            if ($bgc && self::dist($bgc, $best["rgb"]) < 12) continue; // barva pozadí slajdu není pruh
            $text = strtoupper((string) ($paras[0]['runs'][0]['color'] ?? '#000000'));
            if (self::dist(self::hex2rgb($text), $best['rgb']) < 40) continue; // „pruh“ v barvě písma = zachycené písmeno
            $padEm = max(0.12, min(0.6, $best['ext'] / $fpx));
            $data['elements'][$k]['tbg'] = ['c' => self::rgb2hex($best['rgb']), 'x' => round($padEm, 3), 'y' => 0.1, 'r' => 0.3];
            $found++;
        }
        imagedestroy($im);
        return ['data' => $data, 'found' => $found];
    }

    /** Pruh za textem: barva těsně vně textového pole se liší od okolí dál od pole a je souvislá. */
    private static function probe($im, int $iw, int $ih, float $L, float $T, float $W, float $H, float $fpx, string $side): ?array
    {
        $y0 = (int) max(0, $T + $fpx * 0.15); $y1 = (int) min($ih - 1, $T + $H - $fpx * 0.15);
        if ($y1 - $y0 < 4) return null;
        $edge = $side === 'l' ? $L : $L + $W;
        $dir = $side === 'l' ? -1 : 1;
        $near = []; $far = [];
        $nearOff = max(3, (int) round($fpx * 0.08)); $farOff = (int) round($fpx * 1.4);
        $step = max(1, (int) (($y1 - $y0) / 60));
        for ($y = $y0; $y <= $y1; $y += $step) {
            $xn = (int) round($edge + $dir * $nearOff); $xf = (int) round($edge + $dir * $farOff);
            if ($xn < 0 || $xn >= $iw) return null;
            $near[] = self::px($im, $xn, $y);
            if ($xf >= 0 && $xf < $iw) $far[] = self::px($im, $xf, $y);
        }
        if (!$near) return null;
        // nejčastější barva u hrany pole
        $bins = [];
        foreach ($near as $c) { $q = ($c[0] >> 3) . ',' . ($c[1] >> 3) . ',' . ($c[2] >> 3); $bins[$q][] = $c; }
        uasort($bins, fn($a, $b) => count($b) <=> count($a));
        $top = reset($bins);
        $share = count($top) / count($near);
        if ($share < 0.3 || count($top) < 3) return null;
        $rgb = [0, 0, 0]; foreach ($top as $c) for ($i = 0; $i < 3; $i++) $rgb[$i] += $c[$i];
        $rgb = array_map(fn($v) => (int) round($v / count($top)), $rgb);
        // okolí: na stejné výšce dál od pole – pruh musí mít jinou barvu
        $same = 0; foreach ($far as $c) if (self::dist($c, $rgb) < 14) $same++;
        if ($far && $same / count($far) > 0.5) return null;
        // jak daleko pruh vně pole sahá (vodorovné odsazení)
        $ys = []; foreach ($near as $i => $c) if (self::dist($c, $rgb) < 14) $ys[] = $y0 + $i * $step;
        // (měří se od vzorkovací čáry ven – u hrany pole může být okraj písmene)
        $ext = 0;
        foreach (array_slice($ys, (int) (count($ys) / 4), 5) as $ym) {
            $e = $nearOff;
            for ($d = $nearOff + 1; $d < $fpx; $d++) {
                $x = (int) round($edge + $dir * $d);
                if ($x < 0 || $x >= $iw || self::dist(self::px($im, $x, $ym), $rgb) >= 14) break;
                $e = $d;
            }
            $ext = max($ext, $e);
        }
        if ($ext < 2) return null;
        return ['rgb' => $rgb, 'share' => $share, 'ext' => $ext];
    }

    private static function px($im, int $x, int $y): array
    {
        $c = imagecolorat($im, $x, $y);
        return [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
    }
    private static function dist(array $a, array $b): float { return sqrt(($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2 + ($a[2] - $b[2]) ** 2); }
    private static function hex2rgb(string $h): array { $h = ltrim($h, '#'); return [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))]; }
    private static function rgb2hex(array $c): string { return sprintf('#%02X%02X%02X', $c[0], $c[1], $c[2]); }
}
