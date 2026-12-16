<?php

declare(strict_types=1);

/*
 * A byte-table lookup (`self::$ORD[$byte]`, portable-utf8 6.x) vs. PHP's `\ord()` (7.0.0, voku/portable-utf8#271),
 * in the two-byte decode step of `UTF8::utf8_decode()`.
 *
 *   php micro/ord-table-vs-ord.php [rounds=7] [pairs=500000]
 *   php -d opcache.enable_cli=1 -d opcache.opt_debug_level=0x10000 micro/ord-table-vs-ord.php 1 1   # opcodes
 *
 * Needs no Composer install. Prints the fastest of the alternating rounds per variant.
 */

final class OrdTableVsOrd
{
    /**
     * @var array<string, int>
     */
    public static $ORD = [];

    public static function table(string $str): int
    {
        $sum = 0;
        $length = \strlen($str);
        for ($i = 0; $i + 1 < $length; $i += 2) {
            $c = (self::$ORD[$str[$i] & "\x1F"] << 6) | self::$ORD[$str[$i + 1] & "\x3F"];
            $sum += $c;
        }

        return $sum;
    }

    public static function native(string $str): int
    {
        $sum = 0;
        $length = \strlen($str);
        for ($i = 0; $i + 1 < $length; $i += 2) {
            $c = (\ord($str[$i] & "\x1F") << 6) | \ord($str[$i + 1] & "\x3F");
            $sum += $c;
        }

        return $sum;
    }
}

// the same table as portable-utf8 6.x `src/voku/helper/data/ord.php`
for ($byte = 0; $byte < 256; ++$byte) {
    OrdTableVsOrd::$ORD[\chr($byte)] = $byte;
}

$rounds = \max(1, (int) ($argv[1] ?? 7));
$pairs = \max(1, (int) ($argv[2] ?? 500000));
$str = \str_repeat("\xC3\xA4", $pairs); // "ä"

if (OrdTableVsOrd::table($str) !== OrdTableVsOrd::native($str)) {
    \fwrite(\STDERR, "different results\n");
    exit(1);
}

$best = ['table' => \INF, 'native' => \INF];
for ($round = 0; $round < $rounds; ++$round) {
    foreach (\array_keys($best) as $variant) {
        $start = \hrtime(true);
        OrdTableVsOrd::$variant($str);
        $best[$variant] = \min($best[$variant], (\hrtime(true) - $start) / 1e6);
    }
}

\printf(
    "PHP %s, opcache.enable_cli=%s, opcache.jit=%s, %d lookups, best of %d\n"
    . "self::\$ORD[...]  %8.1f ms\n"
    . "\\ord(...)        %8.1f ms\n"
    . "native / table   %8.2f\n",
    \PHP_VERSION,
    \ini_get('opcache.enable_cli') ?: '0',
    \ini_get('opcache.jit') ?: '-',
    2 * $pairs,
    $rounds,
    $best['table'],
    $best['native'],
    $best['native'] / $best['table']
);
