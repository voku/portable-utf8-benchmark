<?php

declare(strict_types=1);

/**
 * Cold start of a project: one new PHP process per run (no OPcache in the CLI), loads Composer's autoloader and
 * makes the first call of a few representative UTF8 methods; reports the median wall time per step and the peak
 * memory, and the second (warm) call in the same process.
 *
 * Usage: php footprint/coldstart.php <project-dir> [runs=21]
 */

$project = rtrim($argv[1] ?? '', '/');
$runs = (int) ($argv[2] ?? 21);
if ($project === '' || !is_file($project . '/vendor/autoload.php')) {
    fwrite(STDERR, "Usage: php footprint/coldstart.php <project-dir> [runs]\n");
    exit(1);
}

if (getenv('FP_CHILD') === '1') {
    $steps = [];
    $t = hrtime(true);
    require $project . '/vendor/autoload.php';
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
        $t = hrtime(true);
        try {
            $call();
        } catch (\Throwable $e) {
            // e.g. without the emoji data
        }
        $steps[$name] = hrtime(true) - $t;
        $t = hrtime(true);
        try {
            $call();
        } catch (\Throwable $e) {
        }
        $steps[$name . ' (2nd)'] = hrtime(true) - $t;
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
    sort($values);
    $median = $values[intdiv(count($values), 2)];
    if ($key === 'peak_memory') {
        printf("%-22s %8.0f KiB\n", $key, $median / 1024);
    } else {
        printf("%-22s %8.1f us\n", $key, $median / 1000);
    }
}
