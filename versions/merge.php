<?php

declare(strict_types=1);

/**
 * Merges several result files of versions/run.php: the fastest "ns" per case wins (rounds of a noisy machine).
 *
 * Usage: php versions/merge.php <out.json> <in1.json> [<in2.json> ...]
 */

$merged = null;
foreach (array_slice($argv, 2) as $file) {
    $data = json_decode((string) file_get_contents($file), true);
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

file_put_contents($argv[1], json_encode($merged, JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE));
