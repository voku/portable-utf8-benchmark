<?php

declare(strict_types=1);

/**
 * Compares two result files of versions/run.php (or versions/merge.php).
 *
 * Usage: php versions/compare.php <old.json> <new.json> [threshold=1.3]
 *
 * Lists the cases that are slower / faster by at least the threshold factor, the geometric mean of new/old over all
 * cases, cases whose result or number of warnings differs, and cases that only one version has.
 */

$old = json_decode((string) file_get_contents($argv[1]), true);
$new = json_decode((string) file_get_contents($argv[2]), true);
$threshold = (float) ($argv[3] ?? 1.3);

$ratios = [];
$diffs = [];
foreach ($old as $name => $a) {
    $b = $new[$name] ?? null;
    if ($b === null) {
        continue;
    }

    if (isset($a['error']) || isset($b['error']) || isset($a['skip']) || isset($b['skip'])) {
        printf("only one version / error: %s: %s | %s\n", $name, $a['error'] ?? $a['skip'] ?? 'ok', $b['error'] ?? $b['skip'] ?? 'ok');

        continue;
    }

    $ratios[$name] = $b['ns'] / max($a['ns'], 1);
    if ($a['hash'] !== $b['hash']) {
        $diffs[$name] = [$a['out'], $b['out']];
    }
    if ($a['warn'] !== $b['warn']) {
        printf("warnings %s: %d -> %d\n", $name, $a['warn'], $b['warn']);
    }
}

arsort($ratios);
echo "Slower (new/old >= {$threshold}):\n";
foreach ($ratios as $name => $ratio) {
    if ($ratio >= $threshold) {
        printf("  %-42s %11.0f ns -> %11.0f ns  x%.2f\n", $name, $old[$name]['ns'], $new[$name]['ns'], $ratio);
    }
}

echo 'Faster (new/old <= ' . round(1 / $threshold, 2) . "):\n";
foreach (array_reverse($ratios, true) as $name => $ratio) {
    if ($ratio <= 1 / $threshold) {
        printf("  %-42s %11.0f ns -> %11.0f ns  x%.2f\n", $name, $old[$name]['ns'], $new[$name]['ns'], $ratio);
    }
}

if ($ratios !== []) {
    printf("Geometric mean new/old over %d cases: %.3f\n", count($ratios), exp(array_sum(array_map('log', $ratios)) / count($ratios)));
}

echo 'Different results: ' . count($diffs) . "\n";
foreach ($diffs as $name => [$a, $b]) {
    echo "  {$name}\n    old: " . json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n    new: " . json_encode($b, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
}
