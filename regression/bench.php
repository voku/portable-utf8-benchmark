<?php

declare(strict_types=1);

/*
 * One benchmark process: one case with the code of one checkout (after "composer install").
 *
 *   php bench.php <cases.php> <checkout> names          -> JSON: the names of the cases
 *   php bench.php <cases.php> <checkout> <case> time    -> JSON: first pass, best of the later passes, retained memory
 *   php bench.php <cases.php> <checkout> <case> count   -> runs the case twice, for callgrind: gc_collect_cycles() marks
 *                                                          the start of the first pass and the end of both
 *   php bench.php <cases.php> <checkout> <case> results -> JSON: the results of the first pass, each in base64
 *                                                          (serialized if not a string)
 */

if ($argc < 4) {
    \fwrite(\STDERR, "usage: php bench.php <cases.php> <checkout> names | <cases.php> <checkout> <case> time|count|results\n");
    exit(2);
}

// old releases use what new PHP versions deprecate, and give warnings that later releases do not: no text in the output
\error_reporting(\E_ALL & ~\E_DEPRECATED & ~\E_WARNING);

require $argv[2] . '/vendor/autoload.php';
require $argv[1];

$cases = benchmark_cases();

if ($argv[3] === 'names') {
    echo \json_encode(\array_keys($cases)), "\n";
    exit(0);
}

$pass = $cases[$argv[3]]();
$mode = $argv[4] ?? 'time';

if ($mode === 'results') {
    echo \json_encode(\array_map(static function ($result): string {
        return \base64_encode(\is_string($result) ? $result : \serialize($result));
    }, $pass() ?? [])), "\n";
    exit(0);
}

if ($mode === 'count') {
    \gc_disable(); // no other garbage collection than the three marks
    \gc_collect_cycles();
    $pass();
    \gc_collect_cycles();
    $pass();
    \gc_collect_cycles();
    exit(0);
}

// nanoseconds ("hrtime()" since PHP 7.3)
$now = \function_exists('hrtime')
    ? static function (): float {
        return (float) \hrtime(true);
    }
    : static function (): float {
        return \microtime(true) * 1e9;
    };

\gc_collect_cycles();
$memory = \memory_get_usage();

$start = $now();
$pass();
$first = $now() - $start;

// at least 7 later passes and at least 20 ms
$later = \INF;
$end = $now() + 2e7;
for ($i = 0; $i < 7 || $now() < $end; ++$i) {
    $start = $now();
    $pass();
    $later = \min($later, $now() - $start);
}

\gc_collect_cycles();

echo \json_encode([
    'first_us'    => \round($first / 1000, 1),
    'later_us'    => \round($later / 1000, 1),
    'retained_kb' => \round((\memory_get_usage() - $memory) / 1024),
]), "\n";
