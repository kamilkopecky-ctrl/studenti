<?php
declare(strict_types=1);

/** Vtipné přezdívky typu „Unavená Veverka“, „Vtipný Dinosaurus“. */
final class Nick
{
    /** zvíře => [název, rod (f/m/n), avatar] */
    public const ANIMALS = [
        ['Veverka', 'f', 'veverka'], ['Dinosaurus', 'm', 'dinosaurus'], ['Sova', 'f', 'sova'], ['Liška', 'f', 'liska'],
        ['Panda', 'f', 'panda'], ['Ježek', 'm', 'jezek'], ['Tučňák', 'm', 'tucnak'], ['Zajíc', 'm', 'zajic'],
        ['Kočka', 'f', 'kocka'], ['Lenochod', 'm', 'lenochod'], ['Žirafa', 'f', 'zirafa'], ['Medvěd', 'm', 'medved'],
    ];

    /** přídavné jméno v mužském rodě (tvar -ý), ženský se odvodí (-á) */
    public const ADJECTIVES = [
        'Unavený', 'Vtipný', 'Zamyšlený', 'Rychlý', 'Ospalý', 'Zvědavý', 'Veselý', 'Roztržitý', 'Statečný', 'Moudrý',
        'Hladový', 'Nadšený', 'Tajemný', 'Klidný', 'Usměvavý', 'Pilný', 'Nebojácný', 'Zasněný', 'Bystrý', 'Kreativní',
    ];

    public const AVATARS = ['veverka', 'dinosaurus', 'sova', 'liska', 'panda', 'jezek', 'tucnak', 'zajic', 'kocka', 'lenochod', 'zirafa', 'medved'];

    public static function adjectives(): array
    {
        $custom = setting('nick_adjectives');
        if ($custom) {
            $l = array_values(array_filter(array_map('trim', preg_split('~[\r\n,]+~', $custom))));
            if ($l) return $l;
        }
        return self::ADJECTIVES;
    }

    public static function inflect(string $adj, string $gender): string
    {
        if ($gender === 'f' && mb_substr($adj, -1) === 'ý') return mb_substr($adj, 0, -1) . 'á';
        if ($gender === 'n' && mb_substr($adj, -1) === 'ý') return mb_substr($adj, 0, -1) . 'é';
        return $adj;
    }

    /** @return array{0:string,1:string} [přezdívka, avatar] */
    public static function random(?int $animalIndex = null): array
    {
        $adj = self::adjectives();
        for ($i = 0; $i < 20; $i++) {
            $a = self::ANIMALS[$animalIndex ?? random_int(0, count(self::ANIMALS) - 1)];
            $nick = self::inflect($adj[random_int(0, count($adj) - 1)], $a[1]) . ' ' . $a[0];
            if (!Db::val('SELECT 1 FROM chat_users WHERE nickname = ? LIMIT 1', [$nick])) return [$nick, $a[2]];
        }
        return [$nick . ' ' . random_int(2, 99), $a[2]];
    }

    public static function valid(string $nick): ?string
    {
        $nick = trim(preg_replace('~\s+~u', ' ', $nick));
        $len = mb_strlen($nick);
        if ($len < 2 || $len > 24) return 'Přezdívka musí mít 2–24 znaků.';
        if (!preg_match('~^[\p{L}\p{N} ._-]+$~u', $nick)) return 'Použijte jen písmena, číslice, mezery, tečku, pomlčku nebo podtržítko.';
        if (Moderation::isBad($nick)) return 'Tuhle přezdívku zvolit nejde.';
        if (mb_stripos($nick, 'učitel') !== false || mb_stripos($nick, 'kopeck') !== false || mb_stripos($nick, 'admin') !== false) return 'Tuhle přezdívku zvolit nejde.';
        return null;
    }
}

final class Moderation
{
    private const WORDS = ['kurva', 'kurvo', 'píča', 'pica', 'čurák', 'curak', 'kokot', 'debil', 'zmrd', 'mrdat', 'jebat', 'hovno', 'prdel', 'buzna', 'cikán', 'negr', 'kretén', 'idiot', 'fuck', 'shit'];

    public static function words(): array
    {
        $extra = setting('chat_badwords');
        $l = self::WORDS;
        if ($extra) $l = array_merge($l, array_filter(array_map('trim', preg_split('~[\r\n,]+~', $extra))));
        return $l;
    }

    public static function isBad(string $text): bool
    {
        $t = mb_strtolower($text);
        foreach (self::words() as $w) {
            if ($w !== '' && preg_match('~(^|[^\p{L}])' . preg_quote(mb_strtolower($w), '~') . '~u', $t)) return true;
        }
        return false;
    }
}
