<?php

declare(strict_types=1);

/**
 * Merges several result files of versions/run.php: the fastest "ns" per case wins (rounds of a noisy machine).
 *
 * Usage: php versions/merge.php <out.json> <in1.json> [<in2.json> ...]
 */

if ($argc < 3) {
    fwrite(STDERR, "Usage: php versions/merge.php <out.json> <in1.json> [<in2.json> ...]\n");
    exit(1);
}

$merged = null;
foreach (array_slice($argv, 2) as $file) {
    $content = @file_get_contents($file);
    $data = $content === false ? null : json_decode($content, true);
    if (!is_array($data) || $data === []) {
        fwrite(STDERR, "Not a result file of versions/run.php: {$file}\n");
        exit(1);
    }
    if ($merged === null) {
        $merged = $data;

        continue;
    }

    foreach ($data as $name => $result) {
        if (isset($result['ns'], $merged[$name]['ns']) && $result['ns'] < $merged[$name]['ns']) {
            $merged[$name]['ns'] = $result['ns'];
        }
    }
}

$json = json_encode($merged, JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
if ($json === false || file_put_contents($argv[1], $json) === false) {
    fwrite(STDERR, "Cannot write {$argv[1]}\n");
    exit(1);
}
