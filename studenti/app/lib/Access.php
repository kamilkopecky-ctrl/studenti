<?php
declare(strict_types=1);

/**
 * Přístup k předmětům a anonymní identita studenta.
 * Vstupní kódy platí vždy jeden akademický rok (1. září – 1. září) a správce je vidí v čitelné podobě.
 */
final class Access
{
    /** Akademický rok pro dané datum: [od, do) – např. 2026-09-01 až 2027-09-01 */
    public static function academicYear(?string $date = null): array
    {
        $t = $date ? strtotime($date) : time();
        $y = (int) date('Y', $t);
        if ((int) date('n', $t) < 9) $y--;
        return ['from' => "$y-09-01", 'to' => ($y + 1) . '-09-01', 'label' => $y . '/' . substr((string) ($y + 1), 2)];
    }

    /** kódy platné dnes pro daný předmět */
    public static function validCodes(array $s): array
    {
        if ($s['access'] === 'public') return [];
        $where = $s['access'] === 'own' ? 'subject_id = ?' : 'subject_id IS NULL';
        $p = $s['access'] === 'own' ? [(int) $s['id']] : [];
        $codes = Db::all("SELECT * FROM access_codes WHERE $where AND valid_from <= CURDATE() AND valid_to > CURDATE() ORDER BY id", $p);
        // předmět s vlastním kódem, který zatím žádný nemá → platí univerzální
        if (!$codes && $s['access'] === 'own') $codes = Db::all('SELECT * FROM access_codes WHERE subject_id IS NULL AND valid_from <= CURDATE() AND valid_to > CURDATE() ORDER BY id');
        return $codes;
    }

    public static function isLocked(array $s): bool { return $s['access'] !== 'public'; }

    /** Klíč do odkazu (?k=…), který otevře chráněný předmět bez zadávání kódu – platí jako aktuální kód. */
    public static function linkKey(array $s): ?string
    {
        if ($s['access'] === 'public') return null;
        $codes = self::validCodes($s);
        return $codes ? self::sig(end($codes)) : null;
    }

    /** V záložce Teams (iframe) musí cookies platit i „cizím“ webu – na HTTPS proto SameSite=None. */
    public static function sameSite(): string { return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'None' : 'Lax'; }

    private static function sig(array $code): string
    {
        return substr(hash_hmac('sha256', $code['id'] . '|' . $code['code'] . '|' . $code['valid_to'], (string) cfg('secret', 'x')), 0, 20);
    }

    public static function canView(array $s): bool
    {
        if (is_admin()) return true;
        if ($s['status'] !== 'published' || !empty($s['deleted_at'])) return false;
        if (isset($s['enabled']) && !(int) $s['enabled']) return false; // vypnutý předmět
        if ($s['access'] === 'public') return true;
        $codes = self::validCodes($s);
        if (!$codes) return false; // bez platného kódu je chráněný předmět zavřený
        $cookie = explode('.', (string) ($_COOKIE['pstu'] ?? ''));
        $k = (string) ($_GET['k'] ?? '');
        foreach ($codes as $c) {
            $sig = self::sig($c);
            if ($k !== '' && hash_equals($sig, $k)) { $_SESSION['unlock'][$sig] = true; return true; } // odkaz pro záložku v Teams
        }
        foreach ($codes as $c) {
            $sig = self::sig($c);
            if (!empty($_SESSION['unlock'][$sig]) || in_array($sig, $cookie, true)) { $_SESSION['unlock'][$sig] = true; return true; }
        }
        return false;
    }

    public static function tryUnlock(array $s, string $password): bool
    {
        if ($s['access'] === 'public') return true;
        $password = trim($password);
        foreach (self::validCodes($s) as $c) {
            if ($password !== '' && hash_equals(mb_strtolower($c['code']), mb_strtolower($password))) {
                $sig = self::sig($c);
                $_SESSION['unlock'][$sig] = true;
                $list = array_filter(explode('.', (string) ($_COOKIE['pstu'] ?? '')));
                $list[] = $sig;
                $list = array_slice(array_values(array_unique($list)), -12);
                // cookie vyprší s koncem akademického roku
                setcookie('pstu', implode('.', $list), ['expires' => strtotime($c['valid_to']), 'path' => base_path() . '/', 'httponly' => true, 'samesite' => self::sameSite(), 'secure' => !empty($_SERVER['HTTPS'])]);
                return true;
            }
        }
        return false;
    }

    /** čitelný náhodný kód, např. „sova-4827“ */
    public static function generateCode(): string
    {
        $w = ['sova', 'kniha', 'tabule', 'kompas', 'atlas', 'mapa', 'pero', 'lampa', 'motyl', 'hvezda', 'raketa', 'planeta', 'kaktus', 'delfin', 'jezek', 'mrak'];
        return $w[random_int(0, count($w) - 1)] . '-' . random_int(1000, 9999);
    }

    /** Anonymní student: náhodný token v cookie, v DB jen jeho hash. */
    public static function chatUser(bool $create = true): ?array
    {
        static $u = false;
        if ($u !== false && $u !== null) return $u;
        $tok = $_COOKIE['pst'] ?? '';
        if (is_string($tok) && preg_match('~^[a-f0-9]{40}$~', $tok)) {
            $u = Db::one('SELECT * FROM chat_users WHERE token_hash = ?', [hash('sha256', $tok)]);
            if ($u) return $u;
        }
        if (!$create) return null;
        $tok = bin2hex(random_bytes(20));
        [$nick, $av] = Nick::random();
        $id = Db::insert('chat_users', ['token_hash' => hash('sha256', $tok), 'nickname' => $nick, 'avatar' => $av]);
        setcookie('pst', $tok, ['expires' => time() + 365 * 86400, 'path' => base_path() . '/', 'httponly' => true, 'samesite' => self::sameSite(), 'secure' => !empty($_SERVER['HTTPS'])]);
        $_COOKIE['pst'] = $tok;
        $u = Db::one('SELECT * FROM chat_users WHERE id = ?', [$id]);
        return $u;
    }

    public static function subjectBySlug(string $slug): ?array
    {
        return Db::one('SELECT * FROM subjects WHERE slug = ? AND deleted_at IS NULL', [$slug]);
    }
}
