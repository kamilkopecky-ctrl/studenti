<?php
declare(strict_types=1);

/**
 * Převod PPTX → vlastní JSON formát slajdů.
 * Text zůstává textem (vyhledatelný, editovatelný), obrázky se vytáhnou z PPTX.
 * Pozice a velikosti jsou v % slajdu, velikost písma v bodech (pt) – prohlížeč ji přepočítá vůči výšce slajdu.
 */
final class Pptx
{
    private const NS = [
        'a' => 'http://schemas.openxmlformats.org/drawingml/2006/main',
        'p' => 'http://schemas.openxmlformats.org/presentationml/2006/main',
        'r' => 'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
        'rel' => 'http://schemas.openxmlformats.org/package/2006/relationships',
        'mc' => 'http://schemas.openxmlformats.org/markup-compatibility/2006',
    ];

    private ZipArchive $zip;
    private int $W = 12192000;
    private int $H = 6858000;
    private array $theme = [];
    private array $themeFonts = ['major' => 'Calibri', 'minor' => 'Calibri'];
    private string $mediaDir;
    private string $mediaRel;
    /** obrázky, u kterých se bílá skrývá prolnutím (animované GIFy, kde průhlednost nejde zapsat) */
    private array $blend = [];
    private array $imgCache = [];
    public array $warnings = [];
    private ?DOMElement $defaultTextStyle = null;

    /** kontext aktuálního slajdu */
    private array $clrMap = [];
    private array $rels = [];
    private string $partDir = '';
    private array $layoutDoc = [];
    private array $masterDoc = [];

    public function __construct(string $file, string $mediaRel)
    {
        $this->zip = new ZipArchive();
        if ($this->zip->open($file) !== true) throw new RuntimeException('Soubor není platné PPTX (ZIP).');
        // ochrana před „ZIP bombou“
        $total = 0;
        for ($i = 0; $i < $this->zip->numFiles; $i++) $total += (int) $this->zip->statIndex($i)['size'];
        if ($this->zip->numFiles > 20000 || $total > 1024 * 1024 * 1024) throw new RuntimeException('Soubor PPTX je po rozbalení příliš velký.');
        $this->mediaRel = trim($mediaRel, '/');
        $this->mediaDir = Upload::dir($this->mediaRel);
    }

    // ───────────────────────── XML pomocníci ─────────────────────────

    private function load(string $path): ?DOMDocument
    {
        $xml = $this->zip->getFromName($path);
        if ($xml === false) return null;
        $d = new DOMDocument();
        // bez externích entit (ochrana XXE), bez síťového přístupu
        if (!@$d->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE)) return null;
        return $d;
    }

    private function xp(DOMDocument $d): DOMXPath
    {
        $x = new DOMXPath($d);
        foreach (self::NS as $k => $v) $x->registerNamespace($k, $v);
        return $x;
    }

    private static function child(?DOMElement $el, string $ns, string $name): ?DOMElement
    {
        if (!$el) return null;
        foreach ($el->childNodes as $c) if ($c instanceof DOMElement && $c->localName === $name && $c->namespaceURI === self::NS[$ns]) return $c;
        return null;
    }

    private static function children(?DOMElement $el, string $ns = '', string $name = ''): array
    {
        $r = [];
        if (!$el) return $r;
        foreach ($el->childNodes as $c) {
            if (!$c instanceof DOMElement) continue;
            if ($name && $c->localName !== $name) continue;
            if ($ns && $c->namespaceURI !== self::NS[$ns]) continue;
            $r[] = $c;
        }
        return $r;
    }

    private static function path(?DOMElement $el, string ...$steps): ?DOMElement
    {
        foreach ($steps as $s) { [$ns, $n] = explode(':', $s); $el = self::child($el, $ns, $n); if (!$el) return null; }
        return $el;
    }

    private function relsFor(string $part): array
    {
        $dir = dirname($part);
        $relPath = $dir . '/_rels/' . basename($part) . '.rels';
        $d = $this->load($relPath);
        $out = [];
        if (!$d) return $out;
        foreach ($d->getElementsByTagNameNS(self::NS['rel'], 'Relationship') as $r) {
            $t = $r->getAttribute('Target');
            $ext = $r->getAttribute('TargetMode') === 'External';
            $out[$r->getAttribute('Id')] = ['target' => $ext ? $t : self::normPath($dir . '/' . $t), 'external' => $ext, 'type' => basename($r->getAttribute('Type'))];
        }
        return $out;
    }

    private static function normPath(string $p): string
    {
        $parts = [];
        foreach (explode('/', $p) as $seg) {
            if ($seg === '' || $seg === '.') continue;
            if ($seg === '..') array_pop($parts); else $parts[] = $seg;
        }
        return implode('/', $parts);
    }

    // ───────────────────────── barvy ─────────────────────────

    private function loadTheme(string $masterPath): void
    {
        $rels = $this->relsFor($masterPath);
        foreach ($rels as $r) {
            if ($r['type'] !== 'theme') continue;
            $d = $this->load($r['target']);
            if (!$d) continue;
            $x = $this->xp($d);
            $this->theme = [];
            foreach (['dk1', 'lt1', 'dk2', 'lt2', 'accent1', 'accent2', 'accent3', 'accent4', 'accent5', 'accent6', 'hlink', 'folHlink'] as $n) {
                $el = $x->query("//a:clrScheme/a:$n/*")->item(0);
                if ($el instanceof DOMElement) $this->theme[$n] = strtoupper($el->getAttribute('lastClr') ?: $el->getAttribute('val'));
            }
            $mj = $x->query('//a:fontScheme/a:majorFont/a:latin')->item(0);
            $mn = $x->query('//a:fontScheme/a:minorFont/a:latin')->item(0);
            if ($mj instanceof DOMElement) $this->themeFonts['major'] = $mj->getAttribute('typeface');
            if ($mn instanceof DOMElement) $this->themeFonts['minor'] = $mn->getAttribute('typeface');
        }
    }

    /** element obsahující barvu (a:solidFill, a:fontRef …) → '#RRGGBB' nebo null */
    private function color(?DOMElement $holder): ?string
    {
        if (!$holder) return null;
        foreach (self::children($holder, 'a') as $c) {
            $hex = null;
            switch ($c->localName) {
                case 'srgbClr': $hex = $c->getAttribute('val'); break;
                case 'sysClr': $hex = $c->getAttribute('lastClr') ?: ($c->getAttribute('val') === 'window' ? 'FFFFFF' : '000000'); break;
                case 'prstClr': $hex = ['black' => '000000', 'white' => 'FFFFFF', 'red' => 'FF0000', 'blue' => '0000FF', 'green' => '008000', 'yellow' => 'FFFF00', 'gray' => '808080'][$c->getAttribute('val')] ?? '000000'; break;
                case 'schemeClr':
                    $v = $c->getAttribute('val');
                    if ($v === 'phClr') return null;
                    $v = $this->clrMap[$v] ?? $v;
                    $hex = $this->theme[$v] ?? null; break;
                case 'scrgbClr':
                    $hex = sprintf('%02X%02X%02X', (int) ($c->getAttribute('r') / 100000 * 255), (int) ($c->getAttribute('g') / 100000 * 255), (int) ($c->getAttribute('b') / 100000 * 255)); break;
                default: continue 2;
            }
            if (!$hex) return null;
            return $this->applyMods(strtoupper($hex), $c);
        }
        return null;
    }

    private function applyMods(string $hex, DOMElement $c): string
    {
        $r = hexdec(substr($hex, 0, 2)); $g = hexdec(substr($hex, 2, 2)); $b = hexdec(substr($hex, 4, 2));
        $alpha = null;
        foreach (self::children($c, 'a') as $m) {
            $v = (int) $m->getAttribute('val') / 100000;
            switch ($m->localName) {
                case 'lumMod': [$h, $s, $l] = self::rgb2hsl($r, $g, $b); [$r, $g, $b] = self::hsl2rgb($h, $s, min(1, $l * $v)); break;
                case 'lumOff': [$h, $s, $l] = self::rgb2hsl($r, $g, $b); [$r, $g, $b] = self::hsl2rgb($h, $s, min(1, $l + $v)); break;
                case 'tint': $r = (int) round($r + (255 - $r) * (1 - $v)); $g = (int) round($g + (255 - $g) * (1 - $v)); $b = (int) round($b + (255 - $b) * (1 - $v)); break;
                case 'shade': $r = (int) round($r * $v); $g = (int) round($g * $v); $b = (int) round($b * $v); break;
                case 'alpha': $alpha = $v; break;
            }
        }
        $out = sprintf('#%02X%02X%02X', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
        if ($alpha !== null && $alpha < 0.99) $out .= sprintf('%02X', (int) round($alpha * 255));
        return $out;
    }

    private static function rgb2hsl(int $r, int $g, int $b): array
    {
        $r /= 255; $g /= 255; $b /= 255;
        $max = max($r, $g, $b); $min = min($r, $g, $b); $l = ($max + $min) / 2;
        if ($max == $min) return [0, 0, $l];
        $d = $max - $min; $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        $h = $max == $r ? ($g - $b) / $d + ($g < $b ? 6 : 0) : ($max == $g ? ($b - $r) / $d + 2 : ($r - $g) / $d + 4);
        return [$h / 6, $s, $l];
    }

    private static function hsl2rgb(float $h, float $s, float $l): array
    {
        if ($s == 0) { $v = (int) round($l * 255); return [$v, $v, $v]; }
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s; $p = 2 * $l - $q;
        $f = function ($t) use ($p, $q) { if ($t < 0) $t += 1; if ($t > 1) $t -= 1; if ($t < 1 / 6) return $p + ($q - $p) * 6 * $t; if ($t < 1 / 2) return $q; if ($t < 2 / 3) return $p + ($q - $p) * (2 / 3 - $t) * 6; return $p; };
        return [(int) round($f($h + 1 / 3) * 255), (int) round($f($h) * 255), (int) round($f($h - 1 / 3) * 255)];
    }

    /** výplň z spPr; vrací ['color'=>..] | ['image'=>..] | ['none'=>true] | null (neurčeno) */
    private function fill(?DOMElement $spPr): ?array
    {
        if (!$spPr) return null;
        if (self::child($spPr, 'a', 'noFill')) return ['none' => true];
        if ($sf = self::child($spPr, 'a', 'solidFill')) { $c = $this->color($sf); return $c ? ['color' => $c] : null; }
        if ($gf = self::child($spPr, 'a', 'gradFill')) {
            $stops = [];
            foreach (self::children(self::child($gf, 'a', 'gsLst'), 'a', 'gs') as $gs) { $c = $this->color($gs); if ($c) $stops[] = [$c, (int) $gs->getAttribute('pos') / 1000]; }
            if ($stops) {
                $lin = self::child($gf, 'a', 'lin');
                $ang = $lin ? ((int) $lin->getAttribute('ang') / 60000 + 90) : 180;
                return ['color' => $stops[0][0], 'gradient' => 'linear-gradient(' . round($ang) . 'deg,' . implode(',', array_map(fn($s) => $s[0] . ' ' . round($s[1]) . '%', $stops)) . ')'];
            }
        }
        if ($bf = self::child($spPr, 'a', 'blipFill')) { $src = $this->blip($bf); return $src ? ['image' => $src] : null; }
        return null;
    }

    private function styleFill(?DOMElement $sp): ?array
    {
        $ref = self::path($sp, 'p:style', 'a:fillRef');
        if (!$ref || $ref->getAttribute('idx') === '0') return null;
        $c = $this->color($ref);
        return $c ? ['color' => $c] : null;
    }

    private function line(?DOMElement $spPr, ?DOMElement $sp, bool $isLine = false): ?array
    {
        $ln = self::child($spPr, 'a', 'ln');
        if ($ln && self::child($ln, 'a', 'noFill')) return null;
        $c = $ln ? $this->color(self::child($ln, 'a', 'solidFill')) : null;
        if (!$c && $ln && ($gf = self::child($ln, 'a', 'gradFill'))) $c = $this->color(self::path($gf, 'a:gsLst', 'a:gs'));
        if (!$c) {
            // barva z motivu (p:style/a:lnRef) – u čar a spojnic vždy, u tvarů jen když nemají vlastní tloušťku bez barvy
            $ref = self::path($sp, 'p:style', 'a:lnRef');
            if ($ref && $ref->getAttribute('idx') !== '0' && ($isLine || !($ln && $ln->hasAttribute('w')))) $c = $this->color($ref);
        }
        if (!$c && $isLine) $c = '#000000';
        if (!$c) return null;
        $w = $ln && $ln->hasAttribute('w') ? (int) $ln->getAttribute('w') / 12700 : 0.75;
        $dash = $ln ? self::child($ln, 'a', 'prstDash') : null;
        $out = ['color' => $c, 'w' => round($w, 2)];
        if ($dash && $dash->getAttribute('val') !== 'solid') $out['dash'] = in_array($dash->getAttribute('val'), ['dot', 'sysDot'], true) ? 'dot' : 'dash';
        if ($ln && ($t = self::child($ln, 'a', 'tailEnd')) && $t->getAttribute('type') && $t->getAttribute('type') !== 'none') { $out['arrowEnd'] = true; if (in_array($t->getAttribute('w'), ['sm', 'lg'], true)) $out['arrowSize'] = $t->getAttribute('w'); }
        if ($ln && ($h = self::child($ln, 'a', 'headEnd')) && $h->getAttribute('type') && $h->getAttribute('type') !== 'none') { $out['arrowStart'] = true; if (empty($out['arrowSize']) && in_array($h->getAttribute('w'), ['sm', 'lg'], true)) $out['arrowSize'] = $h->getAttribute('w'); }
        return $out;
    }

    // ───────────────────────── obrázky ─────────────────────────

    private function blip(DOMElement $blipFill): ?string
    {
        $b = self::child($blipFill, 'a', 'blip');
        if (!$b) return null;
        $id = $b->getAttributeNS(self::NS['r'], 'embed');
        if (!$id || empty($this->rels[$id])) {
            // jen SVG bez náhradního obrázku (a:extLst › asvg:svgBlip)
            $svg = (new DOMXPath($b->ownerDocument))->query('.//*[local-name()="svgBlip"]', $b)->item(0);
            $sid = $svg instanceof DOMElement ? $svg->getAttributeNS(self::NS['r'], 'embed') : '';
            if (!$sid || empty($this->rels[$sid])) return null;
            $id = $sid;
        }
        // „Nastavit průhlednou barvu“ v PowerPointu (a:clrChange → průhledná)
        $tr = null;
        if (($cc = self::child($b, 'a', 'clrChange')) && ($to = self::child($cc, 'a', 'clrTo'))) {
            $toEl = null; foreach ($to->childNodes as $x) if ($x instanceof DOMElement) { $toEl = $x; break; }
            $a = $toEl ? self::child($toEl, 'a', 'alpha') : null;
            if ($a && (int) $a->getAttribute('val') < 50000 && ($from = $this->color(self::child($cc, 'a', 'clrFrom')))) {
                $h = ltrim($from, '#'); $tr = [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))];
            }
        }
        return $this->media($this->rels[$id]['target'], $tr);
    }

    /** průhlednost obrázku z PowerPointu (a:alphaModFix) → 0–1, nebo null */
    private static function blipOpacity(DOMElement $blipFill): ?float
    {
        $b = self::child($blipFill, 'a', 'blip');
        $a = $b ? self::child($b, 'a', 'alphaModFix') : null;
        if (!$a || !$a->hasAttribute('amt')) return null;
        $v = (int) $a->getAttribute('amt') / 100000;
        return $v < 0.995 ? round(max(0, $v), 3) : null;
    }

    private function media(string $target, ?array $transparent = null): ?string
    {
        $ck = $target . ($transparent ? '#' . implode(',', $transparent) : '');
        if (array_key_exists($ck, $this->imgCache)) return $this->imgCache[$ck];
        $res = $this->mediaRaw($target, $transparent);
        return $this->imgCache[$ck] = $res;
    }

    private function mediaRaw(string $target, ?array $transparent): ?string
    {
        $data = $this->zip->getFromName($target);
        if ($data === false) return null;
        $ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
        if (in_array($ext, ['emf', 'wmf', 'tif', 'tiff'], true)) {
            $this->warnings[] = 'Obrázek ve formátu ' . strtoupper($ext) . ' nejde na webu zobrazit (' . basename($target) . '). Nahraďte ho v editoru.';
            return null;
        }
        if ($ext === 'svg') {
            $name = substr(md5($data), 0, 12) . '.svg';
            // SVG očistíme od skriptů
            $data = preg_replace('~<script.*?</script>|\son\w+="[^"]*"~is', '', $data);
            file_put_contents($this->mediaDir . '/' . $name, $data);
            return $name;
        }
        if (in_array($ext, ['mp4', 'm4v', 'mov', 'mp3', 'wav', 'm4a'], true)) return null;
        if ($transparent && Upload::isAnimatedGif($data)) {
            // animovaný GIF: průhlednost zapíšeme do souboru, jen když to animaci nerozbije; jinak bílou „schová“ prolnutí na slajdu
            $fixed = Upload::gifTransparent($data, $transparent) ?? Upload::gifRecomposite($data, $transparent);
            if ($fixed === null) {
                // světlé pozadí zmizí při „násobení“, tmavé (černé) při „závoji“ – animace zůstane nedotčená
                if (min($transparent) >= 225) $this->blend[substr(md5($data), 0, 12) . '.gif'] = 'multiply';
                elseif (max($transparent) <= 40) $this->blend[substr(md5($data), 0, 12) . '.gif'] = 'screen';
                return basename(Upload::saveImageData($data, $this->mediaRel, 1600, substr(md5($data), 0, 12)));
            }
            $name = substr(md5($data . 'tr4' . implode(',', $transparent)), 0, 12) . '.gif';
            file_put_contents($this->mediaDir . '/' . $name, $fixed);
            return $name;
        }
        $rel = Upload::saveImageData($data, $this->mediaRel, 1600, substr(md5($data . ($transparent ? implode(',', $transparent) : '')), 0, 12), $transparent);
        return basename($rel);
    }

    // ───────────────────────── text ─────────────────────────

    /** sloučí vlastnosti úrovně odstavce z řetězce lstStyle (od nejsilnějšího) */
    private function levelProps(array $styles, int $lvl): array
    {
        $out = [];
        foreach (array_reverse($styles) as $st) {
            if (!$st) continue;
            $p = self::child($st, 'a', 'lvl' . ($lvl + 1) . 'pPr');
            if (!$p) continue;
            $out = array_replace($out, $this->pPrProps($p));
        }
        return $out;
    }

    /**
     * Vlastní tvar (a:custGeom) → SVG cesta v souřadnicích cesty (w × h), která se roztáhne na rozměr tvaru.
     * Podporuje moveTo, lnTo, cubicBezTo, quadBezTo, arcTo a close.
     */
    private function custPath(DOMElement $cg): ?array
    {
        $x = new DOMXPath($cg->ownerDocument);
        $paths = $x->query('./*[local-name()="pathLst"]/*[local-name()="path"]', $cg);
        if (!$paths->length) return null;
        $W = 0; $H = 0; $d = []; $fillNone = true;
        foreach ($paths as $pth) {
            /** @var DOMElement $pth */
            $pw = (float) ($pth->getAttribute('w') ?: 0); $ph = (float) ($pth->getAttribute('h') ?: 0);
            if (!$W && $pw) { $W = $pw; $H = $ph; }
            $sx = ($pw && $W) ? $W / $pw : 1; $sy = ($ph && $H) ? $H / $ph : 1;
            if ($pth->getAttribute('fill') !== 'none') $fillNone = false;
            $cx = 0.0; $cy = 0.0;
            $pt = function (DOMElement $n) use ($x, $sx, $sy): array {
                $r = [];
                foreach ($x->query('./*[local-name()="pt"]', $n) as $q) $r[] = [(float) $q->getAttribute('x') * $sx, (float) $q->getAttribute('y') * $sy];
                return $r;
            };
            $f = fn($v) => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
            foreach ($pth->childNodes as $c) {
                if (!$c instanceof DOMElement) continue;
                switch ($c->localName) {
                    case 'moveTo': case 'lnTo':
                        $p = $pt($c); if (!$p) break;
                        [$cx, $cy] = $p[0]; $d[] = ($c->localName === 'moveTo' ? 'M' : 'L') . $f($cx) . ' ' . $f($cy); break;
                    case 'cubicBezTo': case 'quadBezTo':
                        $p = $pt($c); if (!$p) break;
                        $d[] = ($c->localName === 'cubicBezTo' ? 'C' : 'Q') . implode(' ', array_map(fn($q) => $f($q[0]) . ' ' . $f($q[1]), $p));
                        [$cx, $cy] = end($p); break;
                    case 'arcTo':
                        $wr = (float) $c->getAttribute('wR') * $sx; $hr = (float) $c->getAttribute('hR') * $sy;
                        $st = (float) $c->getAttribute('stAng') / 60000; $sw = (float) $c->getAttribute('swAng') / 60000;
                        if ($wr <= 0 || $hr <= 0 || !$sw) break;
                        // úhly v DrawingML jsou „vizuální“ – převedeme na parametr elipsy
                        $par = function ($deg) use ($wr, $hr) { $a = deg2rad($deg); return atan2($wr * sin($a), $hr * cos($a)); };
                        $t1 = $par($st); $t2 = $par($st + $sw);
                        $ox = $cx - $wr * cos($t1); $oy = $cy - $hr * sin($t1);
                        $ex = $ox + $wr * cos($t2); $ey = $oy + $hr * sin($t2);
                        if (abs($sw) >= 360) { // celá elipsa = dva oblouky
                            $mx = $ox - $wr * cos($t1); $my = $oy - $hr * sin($t1);
                            $d[] = 'A' . $f($wr) . ' ' . $f($hr) . ' 0 0 ' . ($sw > 0 ? 1 : 0) . ' ' . $f($mx) . ' ' . $f($my);
                        }
                        $d[] = 'A' . $f($wr) . ' ' . $f($hr) . ' 0 ' . (abs($sw) % 360 > 180 ? 1 : 0) . ' ' . ($sw > 0 ? 1 : 0) . ' ' . $f($ex) . ' ' . $f($ey);
                        $cx = $ex; $cy = $ey; break;
                    case 'close': $d[] = 'Z'; break;
                }
            }
        }
        if (!$d || $W <= 0 || $H <= 0) return null;
        // obyčejný obdélník (časté u obrázků z Canvy) – stačí běžný tvar
        if (preg_match('~^M[\d.]+ [\d.]+( L[\d.]+ [\d.]+){3,4} Z$~', implode(' ', $d))) {
            $pts = []; preg_match_all('~([\d.]+) ([\d.]+)~', implode(' ', $d), $mm, PREG_SET_ORDER);
            $rect = true;
            foreach ($mm as $p) { $px = (float) $p[1]; $py = (float) $p[2]; if (!((abs($px) < 2 || abs($px - $W) < 2) && (abs($py) < 2 || abs($py - $H) < 2))) { $rect = false; break; } }
            if ($rect) return null;
        }
        $o = ['w' => round($W), 'h' => round($H), 'd' => implode(' ', $d)];
        if ($fillNone) $o['noFill'] = true;
        return $o;
    }

    private function pPrProps(DOMElement $p): array
    {
        $o = [];
        if ($p->hasAttribute('algn')) $o['align'] = $p->getAttribute('algn');
        if ($p->hasAttribute('marL')) $o['marL'] = (int) $p->getAttribute('marL');
        if ($p->hasAttribute('indent')) $o['indent'] = (int) $p->getAttribute('indent');
        if (self::child($p, 'a', 'buNone')) $o['bullet'] = null;
        elseif ($bc = self::child($p, 'a', 'buChar')) $o['bullet'] = $bc->getAttribute('char') ?: '•';
        elseif (self::child($p, 'a', 'buAutoNum')) $o['bullet'] = '#';
        if ($bcl = self::child($p, 'a', 'buClr')) $o['buColor'] = $this->color($bcl);
        // řádkování: násobek (spcPct) nebo přesně v bodech (spcPts) – jedno ruší druhé
        if ($ls = self::path($p, 'a:lnSpc', 'a:spcPct')) { $o['lineH'] = (int) $ls->getAttribute('val') / 100000; $o['linePt'] = 0; }
        elseif ($ls = self::path($p, 'a:lnSpc', 'a:spcPts')) { $o['linePt'] = (int) $ls->getAttribute('val') / 100; $o['lineH'] = 0; }
        if ($sb = self::path($p, 'a:spcBef', 'a:spcPts')) $o['spBefore'] = (int) $sb->getAttribute('val') / 100;
        if ($sa = self::path($p, 'a:spcAft', 'a:spcPts')) $o['spAfter'] = (int) $sa->getAttribute('val') / 100;
        if ($d = self::child($p, 'a', 'defRPr')) $o = array_replace($o, $this->rPrProps($d));
        return $o;
    }

    private function rPrProps(DOMElement $r): array
    {
        $o = [];
        if ($r->hasAttribute('sz')) $o['size'] = (int) $r->getAttribute('sz') / 100;
        if ($r->hasAttribute('b')) $o['b'] = in_array($r->getAttribute('b'), ['1', 'true'], true);
        if ($r->hasAttribute('i')) $o['i'] = in_array($r->getAttribute('i'), ['1', 'true'], true);
        if ($r->hasAttribute('u')) $o['u'] = $r->getAttribute('u') !== 'none';
        if ($r->hasAttribute('strike')) $o['s'] = $r->getAttribute('strike') !== 'noStrike';
        if ($r->hasAttribute('cap')) $o['caps'] = $r->getAttribute('cap') === 'all';
        if ($r->hasAttribute('baseline')) $o['baseline'] = (int) $r->getAttribute('baseline') / 1000;
        if ($r->hasAttribute('spc') && (int) $r->getAttribute('spc') !== 0) $o['spc'] = (int) $r->getAttribute('spc') / 100; // proložení písma v bodech (Canva: záporné)
        if ($c = $this->color(self::child($r, 'a', 'solidFill'))) $o['color'] = $c;
        if ($hl = self::child($r, 'a', 'highlight')) { $c = $this->color($hl); if ($c) $o['hl'] = $c; }
        if ($l = self::child($r, 'a', 'latin')) {
            $tf = $l->getAttribute('typeface');
            if ($tf === '+mj-lt') $tf = $this->themeFonts['major']; elseif ($tf === '+mn-lt') $tf = $this->themeFonts['minor'];
            if ($tf) $o['font'] = $tf;
        }
        return $o;
    }

    private function link(?DOMElement $rPr): ?string
    {
        $h = self::child($rPr, 'a', 'hlinkClick');
        if (!$h) return null;
        $id = $h->getAttributeNS(self::NS['r'], 'id');
        $action = $h->getAttribute('action');
        if ($id && isset($this->rels[$id])) {
            $r = $this->rels[$id];
            if ($r['external']) return preg_match('~^(https?:|mailto:)~i', $r['target']) ? $r['target'] : null;
            if (preg_match('~slide(\d+)\.xml$~', $r['target'], $m)) return '#slide:' . $m[1];
        }
        if (str_contains($action, 'nextslide')) return '#next';
        if (str_contains($action, 'previousslide')) return '#prev';
        if (str_contains($action, 'firstslide')) return '#first';
        return null;
    }

    /** txBody → odstavce */
    private function textBody(DOMElement $txBody, array $styles, ?string $defColor, float $fontScale): array
    {
        $paras = [];
        $listStyle = self::child($txBody, 'a', 'lstStyle');
        $chain = array_merge([$listStyle], $styles);
        $num = [];
        foreach (self::children($txBody, 'a', 'p') as $p) {
            $pPr = self::child($p, 'a', 'pPr');
            $lvl = $pPr && $pPr->hasAttribute('lvl') ? (int) $pPr->getAttribute('lvl') : 0;
            $base = $this->levelProps($chain, $lvl);
            if ($pPr) $base = array_replace($base, $this->pPrProps($pPr));
            $runs = [];
            foreach (self::children($p, 'a') as $r) {
                if ($r->localName === 'br') { $runs[] = ['t' => "\n"]; continue; }
                if (!in_array($r->localName, ['r', 'fld'], true)) continue;
                $t = self::child($r, 'a', 't');
                $text = $t ? $t->textContent : '';
                if ($text === '') continue;
                $rPr = self::child($r, 'a', 'rPr');
                $inh = array_intersect_key($base, array_flip(['size', 'b', 'i', 'u', 's', 'caps', 'color', 'font', 'baseline', 'hl', 'spc']));
                // barva písma ze stylu tvaru (fontRef) má přednost před zděděnými výchozími styly
                if ($defColor) $inh['color'] = $defColor;
                if ($pPr && ($pd = self::child($pPr, 'a', 'defRPr')) && ($pc = $this->color(self::child($pd, 'a', 'solidFill')))) $inh['color'] = $pc;
                $props = array_replace($inh, $rPr ? $this->rPrProps($rPr) : []);
                if (isset($props['size'])) $props['size'] = round($props['size'] * $fontScale, 1);
                if (!empty($props['caps'])) { $text = mb_strtoupper($text); unset($props['caps']); }
                if ($lk = $this->link($rPr)) $props['link'] = $lk;
                $run = ['t' => $text] + array_filter($props, fn($v) => $v !== null && $v !== false);
                $runs[] = $run;
            }
            $endSize = null;
            if ($e = self::child($p, 'a', 'endParaRPr')) { $ep = $this->rPrProps($e); $endSize = $ep['size'] ?? null; }
            $para = ['runs' => $runs];
            $al = $base['align'] ?? 'l';
            if ($al !== 'l') $para['align'] = ['ctr' => 'center', 'r' => 'right', 'just' => 'justify', 'dist' => 'justify'][$al] ?? 'left';
            if ($lvl) $para['lvl'] = $lvl;
            $bullet = $base['bullet'] ?? null;
            if ($bullet && $runs) {
                if ($bullet === '#') { $num[$lvl] = ($num[$lvl] ?? 0) + 1; $bullet = $num[$lvl] . '.'; }
                $para['bullet'] = $bullet;
                if (!empty($base['buColor'])) $para['buColor'] = $base['buColor'];
            }
            if (isset($base['marL'])) $para['marL'] = round($base['marL'] / $this->W * 100, 2);
            if (isset($base['indent'])) $para['indent'] = round($base['indent'] / $this->W * 100, 2);
            if (!empty($base['lineH'])) $para['lineH'] = round($base['lineH'], 2);
            if (!empty($base['linePt'])) $para['linePt'] = round($base['linePt'] * $fontScale, 2);
            if (!empty($base['spAfter'])) $para['spAfter'] = round($base['spAfter'] * $fontScale, 1);
            if (!empty($base['spBefore'])) $para['spBefore'] = round($base['spBefore'] * $fontScale, 1);
            if (!$runs) $para['empty'] = round(($endSize ?? $base['size'] ?? 18) * $fontScale, 1);
            $paras[] = $para;
        }
        // odstraníme prázdné odstavce na konci
        while ($paras && !empty(end($paras)['empty'])) array_pop($paras);
        return $paras;
    }

    private function bodyPr(?DOMElement $txBody, array $inherited): array
    {
        $bp = self::child($txBody, 'a', 'bodyPr');
        $o = $inherited;
        foreach ([$bp] as $b) {
            if (!$b) continue;
            if ($b->hasAttribute('anchor')) $o['anchor'] = $b->getAttribute('anchor');
            foreach (['lIns' => 0, 'tIns' => 1, 'rIns' => 2, 'bIns' => 3] as $k => $i) if ($b->hasAttribute($k)) $o['ins'][$i] = (int) $b->getAttribute($k);
            if ($na = self::child($b, 'a', 'normAutofit')) $o['scale'] = $na->hasAttribute('fontScale') ? (int) $na->getAttribute('fontScale') / 100000 : 1;
            if ($b->hasAttribute('wrap')) $o['wrap'] = $b->getAttribute('wrap') !== 'none';
            if ($b->hasAttribute('vert') && $b->getAttribute('vert') !== 'horz') $o['vert'] = $b->getAttribute('vert');
        }
        return $o;
    }

    // ───────────────────────── předlohy a zástupné symboly ─────────────────────────

    private function phKey(?DOMElement $sp): ?array
    {
        $ph = null;
        foreach (['p:nvSpPr', 'p:nvPicPr', 'p:nvGraphicFramePr'] as $nv) {
            $ph = self::path($sp, $nv, 'p:nvPr', 'p:ph');
            if ($ph) break;
        }
        if (!$ph) return null;
        return ['type' => $ph->getAttribute('type') ?: 'body', 'idx' => $ph->getAttribute('idx')];
    }

    private function findPh(array $doc, array $key): ?DOMElement
    {
        if (empty($doc['phs'])) return null;
        if ($key['idx'] !== '') foreach ($doc['phs'] as $p) if ($p['idx'] === $key['idx'] && $key['idx'] !== '0') return $p['el'];
        $t = $key['type'];
        $alias = ['ctrTitle' => 'title', 'subTitle' => 'body', 'obj' => 'body'];
        foreach ($doc['phs'] as $p) if ($p['type'] === $t) return $p['el'];
        foreach ($doc['phs'] as $p) if (($alias[$p['type']] ?? $p['type']) === ($alias[$t] ?? $t)) return $p['el'];
        return null;
    }

    private function indexDoc(string $part): array
    {
        $d = $this->load($part);
        if (!$d) return [];
        $root = $d->documentElement;
        $tree = self::path($root, 'p:cSld', 'p:spTree');
        $phs = [];
        foreach ((new DOMXPath($d))->query('.//*[local-name()="ph"]', $tree) as $ph) {
            $sp = $ph->parentNode->parentNode->parentNode;
            $phs[] = ['type' => $ph->getAttribute('type') ?: 'body', 'idx' => $ph->getAttribute('idx'), 'el' => $sp];
        }
        return ['doc' => $d, 'root' => $root, 'tree' => $tree, 'phs' => $phs, 'part' => $part, 'rels' => $this->relsFor($part)];
    }

    private function txStyle(string $phType): ?DOMElement
    {
        $tx = self::path($this->masterDoc['root'] ?? null, 'p:txStyles');
        if (!$tx) return null;
        if (in_array($phType, ['title', 'ctrTitle'], true)) return self::child($tx, 'p', 'titleStyle');
        if (in_array($phType, ['body', 'subTitle', 'obj'], true)) return self::child($tx, 'p', 'bodyStyle');
        return self::child($tx, 'p', 'otherStyle');
    }

    // ───────────────────────── tvary ─────────────────────────

    private function xfrm(?DOMElement $el): ?array
    {
        if (!$el) return null;
        $off = self::child($el, 'a', 'off'); $ext = self::child($el, 'a', 'ext');
        if (!$off || !$ext) return null;
        return [
            'x' => (int) $off->getAttribute('x'), 'y' => (int) $off->getAttribute('y'),
            'w' => (int) $ext->getAttribute('cx'), 'h' => (int) $ext->getAttribute('cy'),
            'rot' => (int) $el->getAttribute('rot') / 60000,
            'flipH' => $el->getAttribute('flipH') === '1', 'flipV' => $el->getAttribute('flipV') === '1',
        ];
    }

    private function box(array $xf, array $t): array
    {
        // transformace skupin: [ox, oy, sx, sy]
        $x = $t[0] + $xf['x'] * $t[2]; $y = $t[1] + $xf['y'] * $t[3];
        $w = $xf['w'] * $t[2]; $h = $xf['h'] * $t[3];
        $b = ['x' => round($x / $this->W * 100, 3), 'y' => round($y / $this->H * 100, 3), 'w' => round($w / $this->W * 100, 3), 'h' => round($h / $this->H * 100, 3)];
        if (abs($xf['rot']) > 0.01) $b['rot'] = round($xf['rot'], 2);
        if ($xf['flipH']) $b['flipH'] = true;
        if ($xf['flipV']) $b['flipV'] = true;
        return $b;
    }

    /** projde strom tvarů a vrátí prvky */
    private function walk(DOMElement $tree, array $t, string $layer, array &$out, array &$text): void
    {
        foreach (self::children($tree) as $el) {
            $name = $el->localName;
            if ($name === 'AlternateContent') {
                $fb = self::child($el, 'mc', 'Fallback') ?: self::child($el, 'mc', 'Choice');
                // 3D model z PowerPointu (am3d:model3d): náhled z Fallbacku + soubor GLB → interaktivní 3D prvek
                $glb = null;
                if ($layer === 'slide' && ($ch = self::child($el, 'mc', 'Choice'))) {
                    foreach ($ch->getElementsByTagNameNS('*', 'model3d') as $m3) {
                        $rid = $m3->getAttributeNS(self::NS['r'], 'embed');
                        if ($rid && !empty($this->rels[$rid]) && empty($this->rels[$rid]['external'])) {
                            $data = $this->zip->getFromName((string) $this->rels[$rid]['target']);
                            if ($data !== false && strncmp($data, 'glTF', 4) === 0) { $glb = substr(md5($data), 0, 12) . '.glb'; if (!is_file($this->mediaDir . '/' . $glb)) file_put_contents($this->mediaDir . '/' . $glb, $data); }
                        }
                        break;
                    }
                }
                $n0 = count($out);
                if ($fb) $this->walk($fb, $t, $layer, $out, $text);
                if ($glb) {
                    $prev = $out[$n0] ?? null;
                    if ($prev && isset($prev['x'])) $out[$n0] = ['type' => 'model', 'src' => $glb, 'rotate' => true] + array_intersect_key($prev, array_flip(['x', 'y', 'w', 'h'])) + (!empty($prev['src']) && ($prev['type'] ?? '') === 'image' ? ['poster' => $prev['src']] : []);
                }
                continue;
            }
            if ($name === 'grpSp') {
                $gx = self::path($el, 'p:grpSpPr', 'a:xfrm');
                if (!$gx) { $this->walk($el, $t, $layer, $out, $text); continue; }
                $off = self::child($gx, 'a', 'off'); $ext = self::child($gx, 'a', 'ext');
                $cOff = self::child($gx, 'a', 'chOff'); $cExt = self::child($gx, 'a', 'chExt');
                if (!$off || !$ext || !$cOff || !$cExt) { $this->walk($el, $t, $layer, $out, $text); continue; }
                $cw = max(1, (int) $cExt->getAttribute('cx')); $ch = max(1, (int) $cExt->getAttribute('cy'));
                $sx = $t[2] * (int) $ext->getAttribute('cx') / $cw; $sy = $t[3] * (int) $ext->getAttribute('cy') / $ch;
                $ox = $t[0] + $t[2] * (int) $off->getAttribute('x') - $sx * (int) $cOff->getAttribute('x');
                $oy = $t[1] + $t[3] * (int) $off->getAttribute('y') - $sy * (int) $cOff->getAttribute('y');
                $this->walk($el, [$ox, $oy, $sx, $sy], $layer, $out, $text);
                continue;
            }
            try {
                if ($name === 'sp' || $name === 'cxnSp') $this->shape($el, $t, $layer, $out, $text);
                elseif ($name === 'pic') $this->picture($el, $t, $layer, $out);
                elseif ($name === 'graphicFrame') $this->frame($el, $t, $layer, $out, $text);
            } catch (Throwable $e) {
                $this->warnings[] = 'Část slajdu se nepodařilo převést: ' . $e->getMessage();
            }
        }
    }

    private function shape(DOMElement $sp, array $t, string $layer, array &$out, array &$text): void
    {
        $key = $this->phKey($sp);
        // na předloze a rozvržení zobrazujeme jen ne-zástupné tvary (logo, dekorace)
        if ($layer !== 'slide' && $key) return;
        $layoutPh = $key ? $this->findPh($this->layoutDoc, $key) : null;
        $masterPh = $key ? $this->findPh($this->masterDoc, $key) : null;

        $spPr = self::child($sp, 'p', 'spPr');
        $xf = $this->xfrm(self::child($spPr, 'a', 'xfrm'))
            ?? $this->xfrm(self::path($layoutPh, 'p:spPr', 'a:xfrm'))
            ?? $this->xfrm(self::path($masterPh, 'p:spPr', 'a:xfrm'));
        if (!$xf) return;

        $geomEl = self::child($spPr, 'a', 'prstGeom');
        $geom = $geomEl ? $geomEl->getAttribute('prstGeom') ?: $geomEl->getAttribute('prst') : ($sp->localName === 'cxnSp' ? 'line' : 'rect');
        $fill = $this->fill($spPr) ?? $this->fill(self::child($layoutPh, 'p', 'spPr')) ?? $this->styleFill($sp);
        $isLine = $sp->localName === 'cxnSp' || preg_match('~^(line|straightConnector1|bentConnector\d|curvedConnector\d)$~', (string) $geom);
        $line = $this->line($spPr, $sp, (bool) $isLine);
        $el = $this->box($xf, $t);
        $el['geom'] = $geom;
        if (!$geomEl && ($cg = self::child($spPr, 'a', 'custGeom')) && ($cp = $this->custPath($cg))) { $el['geom'] = 'cust'; $el['path'] = $cp; }
        if ($geom === 'roundRect' && $geomEl) {
            $adj = 16667;
            foreach ((new DOMXPath($geomEl->ownerDocument))->query('.//*[local-name()="gd"]', $geomEl) as $gd) if (preg_match('~val (\d+)~', $gd->getAttribute('fmla'), $m)) $adj = (int) $m[1];
            $el['radius'] = round($adj / 100000 * min($xf['w'], $xf['h']) / $this->H * 100, 3);
        }
        if ($fill && empty($fill['none'])) {
            if (isset($fill['image'])) $el['fillImage'] = $fill['image'];
            else { $el['fill'] = $fill['color']; if (!empty($fill['gradient'])) $el['gradient'] = $fill['gradient']; }
        }
        if ($line) $el['line'] = $line;

        $txBody = self::child($sp, 'p', 'txBody');
        $paras = [];
        if ($txBody) {
            $styles = [];
            if ($layoutPh) $styles[] = self::path($layoutPh, 'p:txBody', 'a:lstStyle');
            if ($masterPh) $styles[] = self::path($masterPh, 'p:txBody', 'a:lstStyle');
            $styles[] = $this->txStyle($key ? $key['type'] : 'other');
            if (!$key) $styles[] = $this->defaultTextStyle;
            $bp = [];
            foreach ([$masterPh, $layoutPh] as $inh) if ($inh) $bp = $this->bodyPr(self::child($inh, 'p', 'txBody'), $bp);
            $bp = $this->bodyPr($txBody, $bp);
            $defColor = $this->color(self::path($sp, 'p:style', 'a:fontRef'));
            $paras = $this->textBody($txBody, $styles, $defColor, (float) ($bp['scale'] ?? 1));
            $hasText = false;
            foreach ($paras as $p) {
                $line = implode('', array_column($p['runs'], 't'));
                if (trim($line) !== '') { $hasText = true; $text[] = trim($line); }
            }
            if ($hasText) {
                $el['paras'] = $paras;
                $el['anchor'] = $bp['anchor'] ?? ($key && in_array($key['type'], ['title', 'ctrTitle'], true) ? 'ctr' : 't');
                $ins = $bp['ins'] ?? [];
                $el['pad'] = [
                    round(($ins[0] ?? 91440) / $this->W * 100, 3), round(($ins[1] ?? 45720) / $this->H * 100, 3),
                    round(($ins[2] ?? 91440) / $this->W * 100, 3), round(($ins[3] ?? 45720) / $this->H * 100, 3),
                ];
                if (isset($bp['wrap']) && !$bp['wrap']) $el['nowrap'] = true;
                if (!empty($bp['vert'])) $el['vert'] = $bp['vert'];
            }
        }
        if (empty($el['paras']) && empty($el['fill']) && empty($el['line']) && empty($el['fillImage'])) return;
        $el['type'] = empty($el['paras']) ? 'shape' : 'text';
        if ($layer !== 'slide') $el['layer'] = $layer;
        $out[] = $el;
    }

    private function picture(DOMElement $pic, array $t, string $layer, array &$out): void
    {
        $key = $this->phKey($pic);
        $spPr = self::child($pic, 'p', 'spPr');
        $xf = $this->xfrm(self::child($spPr, 'a', 'xfrm'));
        if (!$xf && $key) {
            $ph = $this->findPh($this->layoutDoc, $key) ?? $this->findPh($this->masterDoc, $key);
            $xf = $this->xfrm(self::path($ph, 'p:spPr', 'a:xfrm'));
        }
        if (!$xf) return;
        $bf = self::child($pic, 'p', 'blipFill');
        if (!$bf) return;
        $src = $this->blip($bf);
        $el = $this->box($xf, $t);
        if (!$src && $layer === 'slide' && ($media0 = $this->pictureMedia($pic))) { // médium s ikonou, kterou web neumí (EMF) – bez náhledu
            $el['type'] = $media0['kind']; $el['src'] = $media0['src'];
            foreach (['autoplay' => 'autoplay', 'hide' => 'hideIcon', 'loop' => 'loop'] as $k => $v) if (!empty($media0[$k])) $el[$v] = true;
            $out[] = $el; return;
        }
        if (!$src) { $el['type'] = 'missing'; $out[] = $el; return; }
        $el['type'] = 'image';
        $el['src'] = $src;
        if (($op = self::blipOpacity($bf)) !== null) $el['opacity'] = $op;
        if (isset($this->blend[$src])) $el['blend'] = $this->blend[$src];
        if ($sr = self::child($bf, 'a', 'srcRect')) {
            $c = array_map(fn($k) => (int) $sr->getAttribute($k) / 100000, ['l', 't', 'r', 'b']);
            if (array_sum(array_map('abs', $c)) > 0.0001) $el['crop'] = array_map(fn($v) => round($v, 4), $c);
        }
        $geom = self::child($spPr, 'a', 'prstGeom');
        if ($geom && $geom->getAttribute('prst') === 'ellipse') $el['geom'] = 'ellipse';
        if ($geom && $geom->getAttribute('prst') === 'roundRect') $el['radius'] = round(0.16667 * min($xf['w'], $xf['h']) / $this->H * 100, 3);
        if ($line = $this->line($spPr, $pic)) $el['line'] = $line;
        $alt = self::path($pic, 'p:nvPicPr', 'p:cNvPr');
        if ($alt && $alt->getAttribute('descr')) $el['alt'] = mb_substr($alt->getAttribute('descr'), 0, 300);
        if ($layer === 'slide' && ($media = $this->pictureMedia($pic))) {
            // zvuk / video vložené do slajdu: obrázek slouží jako ikona / náhled
            $el = ['type' => $media['kind'], 'src' => $media['src']] + array_intersect_key($el, array_flip(['x', 'y', 'w', 'h', 'rot', 'flipH', 'flipV']));
            if ($src) $el['poster'] = $src;
            if (!empty($media['autoplay'])) $el['autoplay'] = true;
            if (!empty($media['hide'])) $el['hideIcon'] = true;
            if (!empty($media['loop'])) $el['loop'] = true;
        }
        if ($layer !== 'slide') $el['layer'] = $layer;
        $out[] = $el;
    }

    /** Zvuk nebo video u obrázku (p:pic s a:audioFile / a:videoFile / p14:media). */
    private function pictureMedia(DOMElement $pic): ?array
    {
        $nv = self::path($pic, 'p:nvPicPr', 'p:nvPr');
        if (!$nv) return null;
        $x = new DOMXPath($pic->ownerDocument);
        $kind = null; $rid = null;
        foreach ($x->query('./*[local-name()="audioFile" or local-name()="wavAudioFile" or local-name()="videoFile" or local-name()="quickTimeFile"]', $nv) as $mf) {
            $kind = $mf->localName === 'videoFile' || $mf->localName === 'quickTimeFile' ? 'video' : 'audio';
            $rid = $mf->getAttributeNS(self::NS['r'], 'link') ?: $mf->getAttributeNS(self::NS['r'], 'embed');
        }
        foreach ($x->query('.//*[local-name()="media"]', $nv) as $m) { $e = $m->getAttributeNS(self::NS['r'], 'embed'); if ($e) $rid = $e; }
        if (!$rid || empty($this->rels[$rid])) return null;
        $rel = $this->rels[$rid];
        $target = (string) $rel['target'];
        $ext = strtolower(pathinfo(parse_url($target, PHP_URL_PATH) ?: $target, PATHINFO_EXTENSION));
        if (!$kind) $kind = in_array($ext, ['mp3', 'wav', 'm4a', 'aac', 'ogg', 'wma', 'mid', 'midi'], true) ? 'audio' : 'video';
        if (!empty($rel['external'])) {
            if (!preg_match('~^https?://~i', $target)) { $this->warnings[] = 'Zvuk/video odkazuje na soubor v počítači (' . basename($target) . ') – nahrajte ho do slajdu v editoru.'; return null; }
            $src = $target;
        } else {
            $data = $this->zip->getFromName($target);
            if ($data === false || $data === '') return null;
            if (in_array($ext, ['wma', 'wmv', 'avi', 'mid', 'midi'], true)) { $this->warnings[] = 'Zvuk/video ve formátu ' . strtoupper($ext) . ' prohlížeče neumí přehrát (' . basename($target) . '). Převeďte ho na MP3/MP4 a vložte v editoru.'; return null; }
            if (strlen($data) > 200 * 1048576) { $this->warnings[] = 'Video ' . basename($target) . ' je příliš velké (' . round(strlen($data) / 1048576) . ' MB) – vložte ho raději odkazem (YouTube).'; return null; }
            $src = substr(md5($data), 0, 12) . '.' . ($ext ?: ($kind === 'audio' ? 'mp3' : 'mp4'));
            if (!is_file($this->mediaDir . '/' . $src)) file_put_contents($this->mediaDir . '/' . $src, $data);
        }
        // spuštění a skrytí ikony podle časování v PowerPointu
        $id = (string) ($x->query('./p:nvPicPr/p:cNvPr', $pic)->item(0)?->getAttribute('id') ?? '');
        $auto = false; $hide = false; $loop = false;
        if ($id !== '' && $this->slideRoot) {
            $tx = $this->xp($this->slideRoot->ownerDocument);
            foreach ($tx->query('//p:timing//p:cTn[@presetClass="mediacall"][.//p:spTgt[@spid="' . $id . '"]]') as $c) if (in_array($c->getAttribute('nodeType'), ['afterEffect', 'withEffect'], true)) $auto = true;
            foreach ($tx->query('//p:timing//p:audio | //p:timing//p:video') as $mn) {
                $tgt = $tx->query('.//p:spTgt', $mn)->item(0);
                if (!$tgt instanceof DOMElement || $tgt->getAttribute('spid') !== $id) continue;
                $cm = $tx->query('./p:cMediaNode', $mn)->item(0);
                if ($cm instanceof DOMElement && $cm->getAttribute('showWhenStopped') === '0') $hide = true;
                $ctn = $cm instanceof DOMElement ? $tx->query('./p:cTn', $cm)->item(0) : null;
                if ($ctn instanceof DOMElement && $ctn->getAttribute('repeatCount') === 'indefinite') $loop = true;
            }
        }
        return ['kind' => $kind, 'src' => $src, 'autoplay' => $auto, 'hide' => $hide && $auto, 'loop' => $loop];
    }

    private function frame(DOMElement $gf, array $t, string $layer, array &$out, array &$text): void
    {
        $xf = $this->xfrm(self::child($gf, 'p', 'xfrm'));
        if (!$xf) return;
        $gd = self::path($gf, 'a:graphic', 'a:graphicData');
        if (!$gd) return;
        $tbl = self::child($gd, 'a', 'tbl');
        if ($tbl) {
            $el = $this->box($xf, $t);
            $el['type'] = 'table';
            $grid = self::children(self::child($tbl, 'a', 'tblGrid'), 'a', 'gridCol');
            $tw = array_sum(array_map(fn($g) => (int) $g->getAttribute('w'), $grid)) ?: 1;
            $el['cols'] = array_map(fn($g) => round((int) $g->getAttribute('w') / $tw * 100, 2), $grid);
            $rows = [];
            $rowH = [];
            foreach (self::children($tbl, 'a', 'tr') as $tr) {
                $rowH[] = (int) $tr->getAttribute('h');
                $cells = [];
                foreach (self::children($tr, 'a', 'tc') as $tc) {
                    if ($tc->getAttribute('hMerge') === '1' || $tc->getAttribute('vMerge') === '1') { $cells[] = ['skip' => true]; continue; }
                    $cell = [];
                    if ($tc->hasAttribute('gridSpan')) $cell['span'] = (int) $tc->getAttribute('gridSpan');
                    if ($tc->hasAttribute('rowSpan')) $cell['rspan'] = (int) $tc->getAttribute('rowSpan');
                    $tcPr = self::child($tc, 'a', 'tcPr');
                    if ($f = $this->fill($tcPr)) if (!empty($f['color'])) $cell['fill'] = $f['color'];
                    $tx = self::child($tc, 'a', 'txBody');
                    if ($tx) {
                        $cell['paras'] = $this->textBody($tx, [$this->txStyle('other'), $this->defaultTextStyle], null, 1);
                        foreach ($cell['paras'] as $p) { $l = trim(implode('', array_column($p['runs'], 't'))); if ($l !== '') $text[] = $l; }
                    }
                    $cells[] = $cell;
                }
                $rows[] = $cells;
            }
            $th = array_sum($rowH) ?: 1;
            $el['rowH'] = array_map(fn($h) => round($h / $th * 100, 2), $rowH);
            $el['rows'] = $rows;
            $tblPr = self::child($tbl, 'a', 'tblPr');
            if ($tblPr && $tblPr->getAttribute('firstRow') === '1') $el['headRow'] = true;
            if ($tblPr && $tblPr->getAttribute('bandRow') === '1') $el['banded'] = true;
            $out[] = $el;
            return;
        }
        // graf / SmartArt: zkusíme předvykreslenou kresbu, jinak zástupný rámeček
        $uri = $gd->getAttribute('uri');
        if (str_contains($uri, 'diagram')) {
            $rel = null;
            foreach (self::children($gd) as $c) if ($c->localName === 'relIds') $rel = $c->getAttributeNS(self::NS['r'], 'dm');
            $drawing = null;
            if ($rel && isset($this->rels[$rel])) {
                foreach ($this->rels as $r) if (str_contains($r['target'], 'diagrams/drawing')) { $drawing = $r['target']; }
            }
            if ($drawing && ($d = $this->load($drawing))) {
                $tree = (new DOMXPath($d))->query('//*[local-name()="spTree"]')->item(0);
                if ($tree instanceof DOMElement) {
                    $sx = $xf['w'] ? 1 : 1;
                    $tt = [$t[0] + $xf['x'] * $t[2], $t[1] + $xf['y'] * $t[3], $t[2] * $sx, $t[3] * $sx];
                    // kresba SmartArtu má souřadnice relativní k rámečku
                    $this->walkDsp($tree, $tt, $out, $text);
                    return;
                }
            }
        }
        $el = $this->box($xf, $t);
        $el['type'] = 'missing';
        $el['label'] = str_contains($uri, 'chart') ? 'Graf' : 'Objekt';
        $this->warnings[] = ($el['label'] === 'Graf' ? 'Graf' : 'Vložený objekt') . ' nejde převést jako text – nahraďte ho v editoru obrázkem.';
        $out[] = $el;
    }

    /** SmartArt (dsp:sp) – stejné jako sp, jen jiný jmenný prostor */
    private function walkDsp(DOMElement $tree, array $t, array &$out, array &$text): void
    {
        foreach ($tree->childNodes as $sp) {
            if (!$sp instanceof DOMElement) continue;
            if ($sp->localName === 'grpSp') { $this->walkDsp($sp, $t, $out, $text); continue; }
            if ($sp->localName !== 'sp') continue;
            $x = new DOMXPath($sp->ownerDocument);
            $xfEl = $x->query('./*[local-name()="spPr"]/*[local-name()="xfrm"]', $sp)->item(0);
            $xf = $this->xfrm($xfEl instanceof DOMElement ? $xfEl : null);
            if (!$xf) continue;
            $spPr = $x->query('./*[local-name()="spPr"]', $sp)->item(0);
            $el = $this->box($xf, $t);
            $geomEl = $x->query('./*[local-name()="prstGeom"]', $spPr)->item(0);
            $el['geom'] = $geomEl instanceof DOMElement ? $geomEl->getAttribute('prst') : 'rect';
            $fill = $spPr instanceof DOMElement ? $this->fill($spPr) : null;
            if ($fill && !empty($fill['color'])) $el['fill'] = $fill['color'];
            if ($spPr instanceof DOMElement && ($ln = $this->line($spPr, null))) $el['line'] = $ln;
            $tx = $x->query('./*[local-name()="txBody"]', $sp)->item(0);
            if ($tx instanceof DOMElement) {
                $paras = $this->textBody($tx, [$this->txStyle('other')], null, 1);
                $has = false;
                foreach ($paras as $p) { $l = trim(implode('', array_column($p['runs'], 't'))); if ($l !== '') { $has = true; $text[] = $l; } }
                if ($has) { $el['paras'] = $paras; $el['anchor'] = 'ctr'; $el['pad'] = [0.5, 0.5, 0.5, 0.5]; }
            }
            if (empty($el['paras']) && empty($el['fill']) && empty($el['line'])) continue;
            $el['type'] = empty($el['paras']) ? 'shape' : 'text';
            $out[] = $el;
        }
    }

    /** přechod slajdu z PowerPointu → jeden z efektů prohlížeče */
    private function transition(): ?string
    {
        foreach ($this->slideRoot->getElementsByTagNameNS('*', 'transition') as $t) {
            foreach ($t->childNodes as $c) {
                if (!$c instanceof DOMElement || in_array($c->localName, ['sndAc', 'extLst'], true)) continue;
                $n = strtolower($c->localName);
                if (in_array($n, ['push', 'pull', 'reveal', 'pan', 'conveyor', 'switch', 'ferris'], true)) return 'slide';
                if (in_array($n, ['cover', 'flythrough'], true)) return 'cover';
                if (in_array($n, ['wipe', 'split', 'randombar', 'strips', 'blinds', 'checker', 'comb', 'wheel', 'wedge', 'circle', 'diamond', 'plus', 'shred', 'ripple', 'honeycomb', 'glitter'], true)) return 'wipe';
                if (in_array($n, ['zoom', 'newsflash', 'warp', 'vortex', 'flash', 'prism'], true)) return 'zoom';
                if (in_array($n, ['flip', 'cube', 'box', 'rotate', 'doors', 'window', 'gallery', 'orbit', 'curtains', 'wind', 'pagecurldouble', 'pagecurlsingle', 'airplane', 'origami', 'fracture', 'crush', 'peeloff'], true)) return 'flip';
                return 'fade';
            }
        }
        return null;
    }

    private function background(): ?array
    {
        foreach ([['root' => null], $this->layoutDoc, $this->masterDoc] as $i => $doc) {
            $root = $i === 0 ? $this->slideRoot : ($doc['root'] ?? null);
            $bg = self::path($root, 'p:cSld', 'p:bg');
            if (!$bg) continue;
            $savedRels = $this->rels;
            if ($i > 0) $this->rels = $doc['rels'];
            $res = null;
            if ($bgPr = self::child($bg, 'p', 'bgPr')) {
                $f = $this->fill($bgPr);
                if ($f && !empty($f['image'])) $res = ['image' => $f['image']];
                elseif ($f && !empty($f['color'])) $res = ['color' => substr($f['color'], 0, 7)] + (!empty($f['gradient']) ? ['gradient' => $f['gradient']] : []);
            } elseif ($ref = self::child($bg, 'p', 'bgRef')) {
                $c = $this->color($ref);
                if ($c) $res = ['color' => substr($c, 0, 7)];
            }
            $this->rels = $savedRels;
            if ($res) return $res;
        }
        return null;
    }

    private ?DOMElement $slideRoot = null;

    // ───────────────────────── hlavní převod ─────────────────────────

    /** @return array{w:int,h:int,slides:array,warnings:array} */
    public function convert(?callable $progress = null): array
    {
        $pres = $this->load('ppt/presentation.xml');
        if (!$pres) throw new RuntimeException('V souboru chybí ppt/presentation.xml – nejde o prezentaci PowerPoint.');
        $px = $this->xp($pres);
        $sz = $px->query('/p:presentation/p:sldSz')->item(0);
        if ($sz instanceof DOMElement) { $this->W = (int) $sz->getAttribute('cx'); $this->H = (int) $sz->getAttribute('cy'); }
        $dts = $px->query('/p:presentation/p:defaultTextStyle')->item(0);
        $this->defaultTextStyle = $dts instanceof DOMElement ? $dts : null;
        $presRels = $this->relsFor('ppt/presentation.xml');
        $order = [];
        foreach ($px->query('/p:presentation/p:sldIdLst/p:sldId') as $sid) {
            $rid = $sid->getAttributeNS(self::NS['r'], 'id');
            if (isset($presRels[$rid])) $order[] = $presRels[$rid]['target'];
        }
        $slides = [];
        $layouts = []; $masters = [];
        $n = count($order);
        foreach ($order as $i => $part) {
            if ($progress) $progress($i + 1, $n);
            $d = $this->load($part);
            if (!$d) continue;
            $this->slideRoot = $d->documentElement;
            $this->rels = $this->relsFor($part);
            $layoutPart = null;
            foreach ($this->rels as $r) if ($r['type'] === 'slideLayout') $layoutPart = $r['target'];
            $this->layoutDoc = $layoutPart ? ($layouts[$layoutPart] ??= $this->indexDoc($layoutPart)) : [];
            $masterPart = null;
            foreach ($this->layoutDoc['rels'] ?? [] as $r) if ($r['type'] === 'slideMaster') $masterPart = $r['target'];
            if ($masterPart && !isset($masters[$masterPart])) {
                $masters[$masterPart] = $this->indexDoc($masterPart);
                $this->loadTheme($masterPart);
            }
            $this->masterDoc = $masterPart ? $masters[$masterPart] : [];
            // mapa barev
            $this->clrMap = ['bg1' => 'lt1', 'tx1' => 'dk1', 'bg2' => 'lt2', 'tx2' => 'dk2'];
            $cm = self::child($this->masterDoc['root'] ?? null, 'p', 'clrMap');
            if ($cm) foreach ($cm->attributes as $a) $this->clrMap[$a->name] = $a->value;
            $ov = self::path($this->slideRoot, 'p:clrMapOvr', 'a:overrideClrMapping');
            if ($ov) foreach ($ov->attributes as $a) $this->clrMap[$a->name] = $a->value;

            $els = []; $text = [];
            $showMaster = $this->slideRoot->getAttribute('showMasterSp') !== '0';
            $layoutShowMaster = ($this->layoutDoc['root'] ?? null) instanceof DOMElement ? $this->layoutDoc['root']->getAttribute('showMasterSp') !== '0' : true;
            $slideRels = $this->rels;
            $dummy = [];
            if ($showMaster && $layoutShowMaster && !empty($this->masterDoc['tree'])) { $this->rels = $this->masterDoc['rels']; $this->walk($this->masterDoc['tree'], [0, 0, 1, 1], 'master', $els, $dummy); }
            if ($showMaster && !empty($this->layoutDoc['tree'])) { $this->rels = $this->layoutDoc['rels']; $this->walk($this->layoutDoc['tree'], [0, 0, 1, 1], 'layout', $els, $dummy); }
            $this->rels = $slideRels;
            $bg = $this->background();
            $tree = self::path($this->slideRoot, 'p:cSld', 'p:spTree');
            if ($tree) $this->walk($tree, [0, 0, 1, 1], 'slide', $els, $text);

            // poznámky přednášejícího
            $notes = '';
            foreach ($slideRels as $r) if ($r['type'] === 'notesSlide') {
                $nd = $this->load($r['target']);
                if ($nd) {
                    $nx = $this->xp($nd);
                    foreach ($nx->query('//p:sp[.//p:ph[@type="body"]]//a:p') as $p) $notes .= trim($p->textContent) . "\n";
                }
            }
            $plain = trim(preg_replace("~[ \t]+~", ' ', implode("\n", $text)));
            $hidden = $this->slideRoot->getAttribute('show') === '0';
            $sd = ['bg' => $bg, 'elements' => $els];
            if ($tr = $this->transition()) $sd['trans'] = $tr;
            $slides[] = ['data' => $sd, 'text' => $plain, 'notes' => trim($notes), 'hidden' => $hidden];
        }
        $this->zip->close();
        return ['w' => $this->W, 'h' => $this->H, 'slides' => $slides, 'warnings' => array_values(array_unique($this->warnings))];
    }
}
