<?php

declare(strict_types=1);

/**
 * Runs every case of versions/cases.php against one installed voku/portable-utf8 and writes the results as JSON.
 *
 * Per case: the fastest of 7 samples (each long enough for >= 5 ms) in ns per call, the median, the first call,
 * an md5 of the serialized result (to find changed output) and the number of PHP warnings/notices.
 *
 * Usage: php versions/run.php <vendor/autoload.php> <out.json> [case-name regex]
 */

if ($argc < 3) {
    fwrite(STDERR, "Usage: php versions/run.php <vendor/autoload.php> <out.json> [case-name regex]\n");
    exit(1);
}

error_reporting(E_ALL);
require $argv[1];

use voku\helper\UTF8;

$cases = require __DIR__ . '/cases.php';
$filter = $argv[3] ?? null;
$warnings = 0;
set_error_handler(static function () use (&$warnings) {
    ++$warnings;

    return true;
});

$results = [];
foreach ($cases as $name => [$method, $args]) {
    if ($filter !== null && !preg_match($filter, $name)) {
        continue;
    }

    if (!method_exists(UTF8::class, $method)) {
        $results[$name] = ['skip' => 'missing'];

        continue;
    }

    $callable = [UTF8::class, $method];
    $warnings = 0;
    try {
        $start = hrtime(true);
        $out = $callable(...$args);
        $first = hrtime(true) - $start;
    } catch (Throwable $e) {
        $results[$name] = ['error' => get_class($e) . ': ' . $e->getMessage()];

        continue;
    }
    $warningsOfFirstCall = $warnings;

    $result = [
        'hash' => md5(serialize($out)),
        'out' => is_scalar($out) ? substr((string) $out, 0, 120) : substr((string) json_encode($out, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE), 0, 120),
        'warn' => $warningsOfFirstCall,
        'first' => $first,
    ];

    // a call that takes longer than 0.2 s is measured only once (some methods are O(n^2) without mbstring)
    if ($first > 2e8) {
        $results[$name] = ['ns' => $first, 'med' => $first] + $result;

        continue;
    }

    // calibrate: one sample takes >= 5 ms
    $n = 1;
    while (true) {
        $start = hrtime(true);
        for ($i = 0; $i < $n; ++$i) {
            $callable(...$args);
        }
        if (hrtime(true) - $start > 5e6 || $n >= 1 << 20) {
            break;
        }
        $n *= 2;
    }

    $samples = [];
    for ($sample = 0; $sample < 7; ++$sample) {
        $start = hrtime(true);
        for ($i = 0; $i < $n; ++$i) {
            $callable(...$args);
        }
        $samples[] = (hrtime(true) - $start) / $n;
    }
    sort($samples);

    $results[$name] = ['ns' => $samples[0], 'med' => $samples[3]] + $result;
}

$json = json_encode($results, JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
if ($json === false || file_put_contents($argv[2], $json) === false) {
    fwrite(STDERR, "Cannot write {$argv[2]}\n");
    exit(1);
}
echo count($results), " cases\n";
