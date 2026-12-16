<?php

declare(strict_types=1);

/**
 * Cold start of a project: one new PHP process per run (no OPcache in the CLI), loads Composer's autoloader and
 * makes the first call of a few representative UTF8 methods; reports the median wall time per step and the peak
 * memory, and the second (warm) call in the same process.
 *
 * Usage: php footprint/coldstart.php <project-dir> [runs=21]
 *
 * The vendor directory is the "vendor-dir" of the project's composer.json (default: vendor). A call that throws (e.g.
 * emoji_encode() without the emoji data) is reported as failed, not as a timing.
 */

$project = rtrim($argv[1] ?? '', '/');
$runs = max(1, (int) ($argv[2] ?? 21));
$composerJson = $project === '' ? null : json_decode((string) @file_get_contents($project . '/composer.json'), true);
$vendorDir = $project . '/' . rtrim((string) ($composerJson['config']['vendor-dir'] ?? 'vendor'), '/');
if ($project === '' || !is_file($vendorDir . '/autoload.php')) {
    fwrite(STDERR, "Usage: php footprint/coldstart.php <project-dir> [runs] (no autoload.php in {$vendorDir})\n");
    exit(1);
}

if (getenv('FP_CHILD') === '1') {
    $steps = [];
    $t = hrtime(true);
    require $vendorDir . '/autoload.php';
    $steps['autoload'] = hrtime(true) - $t;

    $calls = [
        'strlen' => static function () { return \voku\helper\UTF8::strlen('Iñtërnâtiônàlizætiøn'); },
        'clean' => static function () { return \voku\helper\UTF8::clean("Iñtërnâtiôn\xE9àlizætiøn"); },
        'to_ascii' => static function () { return \voku\helper\UTF8::to_ascii('Iñtërnâtiônàlizætiøn Привет 日本語'); },
        'strtolower' => static function () { return \voku\helper\UTF8::strtolower('ÄÖÜ ΚΌΣΜΕ'); },
        'fix_utf8' => static function () { return \voku\helper\UTF8::fix_utf8('FÃ©dÃ©ration'); },
        'emoji_encode' => static function () { return \voku\helper\UTF8::emoji_encode('Hi 😀 👍🏼'); },
    ];
    foreach ($calls as $name => $call) {
        foreach ([$name, $name . ' (2nd)'] as $step) {
            $t = hrtime(true);
            try {
                $call();
                $steps[$step] = hrtime(true) - $t;
            } catch (\Throwable $e) {
                // e.g. emoji_encode() without the emoji data
                $steps[$step] = 'failed: ' . get_class($e);
            }
        }
    }
    $steps['peak_memory'] = memory_get_peak_usage();
    echo json_encode($steps);

    exit(0);
}

$all = [];
for ($i = 0; $i < $runs; ++$i) {
    $out = shell_exec('FP_CHILD=1 ' . escapeshellarg(PHP_BINARY) . ' -d opcache.enable_cli=0 ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($project));
    $data = json_decode((string) $out, true);
    if (!is_array($data)) {
        fwrite(STDERR, "child failed: {$out}\n");
        exit(1);
    }
    foreach ($data as $key => $value) {
        $all[$key][] = $value;
    }
}

foreach ($all as $key => $values) {
    $failed = array_filter($values, 'is_string');
    if ($failed !== []) {
        printf("%-22s failed in %d of %d runs (%s)\n", $key, count($failed), count($values), implode(', ', array_unique($failed)));

        continue;
    }

    sort($values);
    $middle = intdiv(count($values), 2);
    $median = count($values) % 2 === 1 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
    if ($key === 'peak_memory') {
        printf("%-22s %8.0f KiB\n", $key, $median / 1024);
    } else {
        printf("%-22s %8.1f us\n", $key, $median / 1000);
    }
}
