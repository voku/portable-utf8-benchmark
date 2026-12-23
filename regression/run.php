<?php

declare(strict_types=1);

/*
 * Compares two checkouts of portable-utf8 (each after "composer install") on the cases of cases.php. With --cases, any
 * two directories with a vendor/autoload.php on the cases of another file, e.g. ../consumers/cases.php.
 *
 *   php run.php <base checkout> <head checkout> [--filter=regex] [--callgrind] [--repeat=3] [--jobs=N] \
 *       [--threshold=2] [--php-args="-d opcache.enable_cli=1 ..."] [--json=out.json] [--cases=cases.php]
 *
 * Every measurement is a fresh process:
 *   first pass   empty static caches, as in a new request in PHP-FPM
 *   later pass   the same input again, as in a long-running worker: the best case for a cache
 *
 * --callgrind counts CPU instructions (needs valgrind). The process runs the case twice and calls gc_collect_cycles()
 * before, between and after; callgrind writes its count at each of these calls, so one process gives both numbers.
 * The counts do not depend on the load of the machine, so these processes run in parallel (--jobs).
 * --repeat times the case in that many processes, one after the other, and keeps the median; --repeat=0 turns it off.
 *
 * Prints Markdown: the geometric mean per group, the cases that changed by at least --threshold percent, the cases
 * with different results, all cases.
 */

$options = ['filter' => '', 'repeat' => '3', 'jobs' => '', 'threshold' => '2', 'php-args' => '', 'json' => '', 'cases' => __DIR__ . '/cases.php'];
$callgrind = false;
$checkouts = [];
foreach (\array_slice($argv, 1) as $arg) {
    if ($arg === '--callgrind') {
        $callgrind = true;
    } elseif (\preg_match('/^--([a-z-]+)=(.*)$/s', $arg, $m) === 1 && isset($options[$m[1]])) {
        $options[$m[1]] = $m[2];
    } elseif (\is_file($arg . '/vendor/autoload.php')) {
        $checkouts[] = (string) \realpath($arg);
    } else {
        \fwrite(\STDERR, "Unknown option, or a checkout without vendor/autoload.php: $arg\n");
        exit(2);
    }
}
$repeat = (int) $options['repeat'];
if (\count($checkouts) !== 2 || (!$callgrind && $repeat < 1)) {
    \fwrite(\STDERR, "usage: php run.php <base checkout> <head checkout> [--callgrind] [--repeat=3] [...]\n");
    exit(2);
}
$jobs = \max(1, (int) ($options['jobs'] !== '' ? $options['jobs'] : \trim((string) \shell_exec('nproc'))));

$casesFile = \realpath($options['cases']);
if ($casesFile === false) {
    \fwrite(\STDERR, "No such file: {$options['cases']}\n");
    exit(2);
}

$php = \escapeshellarg(\PHP_BINARY) . ' ' . $options['php-args'] . ' ' . \escapeshellarg(__DIR__ . '/bench.php') . ' '
    . \escapeshellarg($casesFile) . ' ';

/**
 * Runs shell commands, at most $jobs at a time.
 *
 * @param array<string, string> $commands
 *
 * @return array<string, string> the output (stdout and stderr) of each command
 */
function run_commands(array $commands, int $jobs): array
{
    $outputs = [];
    $running = [];
    while ($commands !== [] || $running !== []) {
        while ($commands !== [] && \count($running) < $jobs) {
            $key = (string) \key($commands);
            $file = \tmpfile();
            if ($file === false) {
                throw new \RuntimeException('Cannot create a temporary file');
            }
            $process = \proc_open('exec ' . $commands[$key], [1 => $file, 2 => $file], $pipes);
            if ($process === false) {
                throw new \RuntimeException('Cannot start: ' . $commands[$key]);
            }
            $running[$key] = [$process, $file, $commands[$key]];
            unset($commands[$key]);
        }
        \usleep(5000);
        foreach ($running as $key => [$process, $file, $command]) {
            $status = \proc_get_status($process);
            if ($status['running']) {
                continue;
            }
            \proc_close($process);
            \rewind($file);
            $outputs[$key] = (string) \stream_get_contents($file);
            unset($running[$key]);
            if ($status['exitcode'] !== 0) {
                throw new \RuntimeException("Failed: $command\n" . $outputs[$key]);
            }
        }
    }

    return $outputs;
}

$names = \json_decode((string) \shell_exec($php . \escapeshellarg($checkouts[1]) . ' names'), true);
if (!\is_array($names)) {
    throw new \RuntimeException('Cannot read the names of the cases');
}
if ($options['filter'] !== '') {
    $names = \array_values(\preg_grep('~' . \str_replace('~', '\~', $options['filter']) . '~u', $names) ?: []);
}
if ($names === []) {
    throw new \RuntimeException('No case matches the filter');
}

$results = [];

// Where the two checkouts give different results, their cost does not compare like with like. This comes first, as it
// runs every case once: with opcache.file_cache in --php-args, the measurements below find all files in that cache.
$commands = [];
foreach ($names as $i => $name) {
    foreach ($checkouts as $side => $checkout) {
        $commands["$i-$side"] = $php . \escapeshellarg($checkout) . ' ' . \escapeshellarg($name) . ' results';
    }
}
$outputs = run_commands($commands, $jobs);
$differences = [];
foreach ($names as $i => $name) {
    $values = [];
    foreach ([0, 1] as $side) {
        $encoded = \json_decode($outputs["$i-$side"], true);
        if (!\is_array($encoded)) {
            throw new \RuntimeException("Unexpected output of $name:\n" . $outputs["$i-$side"]);
        }
        $values[$side] = \array_map('base64_decode', $encoded);
    }
    $all = $values[0] + $values[1]; // a checkout can give more results than the other one
    foreach ($all as $k => $value) {
        if (($values[0][$k] ?? null) !== ($values[1][$k] ?? null)) {
            $differences[$name][] = [$values[0][$k] ?? null, $values[1][$k] ?? null];
        }
    }
    $results[$name]['different_results'] = [\count($differences[$name] ?? []), \count($all)];
}

if ($callgrind) {
    $dir = \sys_get_temp_dir() . '/portable-utf8-regression-' . \getmypid();
    if (!\mkdir($dir, 0700)) {
        throw new \RuntimeException("Cannot create the directory: $dir");
    }
    $commands = [];
    foreach ($names as $i => $name) {
        foreach ($checkouts as $side => $checkout) {
            $commands["$i-$side"] = 'valgrind --tool=callgrind --dump-before=zend_gc_collect_cycles --dump-after=zend_gc_collect_cycles --callgrind-out-file='
                . \escapeshellarg("$dir/$i-$side") . ' ' . $php . \escapeshellarg($checkout) . ' ' . \escapeshellarg($name) . ' count';
        }
    }
    $outputs = run_commands($commands, $jobs);
    foreach ($names as $i => $name) {
        foreach ([0, 1] as $side) {
            // a dump before and after each of the three marks: 3 is the first pass, 5 the second; 2, 4 and 6 are the
            // garbage collection itself
            if (!\is_file("$dir/$i-$side.6") || \is_file("$dir/$i-$side.7")) {
                throw new \RuntimeException("Not six callgrind dumps for $name:\n" . $outputs["$i-$side"]);
            }
            foreach (['first_instructions' => 3, 'later_instructions' => 5] as $key => $dump) {
                if (\preg_match('/^totals: (\d+)/m', (string) \file_get_contents("$dir/$i-$side.$dump"), $m) !== 1) {
                    throw new \RuntimeException("No instruction count for $name:\n" . $outputs["$i-$side"]);
                }
                $results[$name][$key][$side] = (int) $m[1];
            }
        }
    }
    \array_map('unlink', \glob("$dir/*") ?: []);
    \rmdir($dir);
}

if ($repeat > 0) {
    foreach ($names as $name) {
        $runs = [];
        for ($r = 0; $r < $repeat; ++$r) {
            // alternate the order, so that a slow phase of the machine does not hit one side only
            foreach ($r % 2 === 0 ? [0, 1] : [1, 0] as $side) {
                $output = run_commands(['time' => $php . \escapeshellarg($checkouts[$side]) . ' ' . \escapeshellarg($name) . ' time'], 1)['time'];
                $run = \json_decode($output, true);
                if (!\is_array($run)) {
                    throw new \RuntimeException("Unexpected output of $name:\n$output");
                }
                $runs[$side][] = $run;
            }
        }
        foreach (['first_us', 'later_us', 'retained_kb'] as $key) {
            foreach ([0, 1] as $side) {
                $values = \array_column($runs[$side], $key);
                \sort($values);
                $middle = \intdiv(\count($values), 2);
                $results[$name][$key][$side] = \count($values) % 2 === 1
                    ? $values[$middle]
                    : \round(($values[$middle - 1] + $values[$middle]) / 2, 1);
            }
        }
    }
}

// report
$metrics = [];
if ($callgrind) {
    $metrics += ['first_instructions' => 'first pass, instructions', 'later_instructions' => 'later pass, instructions'];
}
if ($repeat > 0) {
    $metrics += ['first_us' => 'first pass, µs', 'later_us' => 'later pass, µs'];
}
// what decides that a case changed: instructions if there are any, time otherwise
$deciding = \array_slice(\array_keys($metrics), 0, 2);

$percent = static function (float $ratio): string {
    return \sprintf('%+.1f %%', ($ratio - 1) * 100);
};
$ratio = static function (array $pair): float {
    return $pair[0] > 0 && $pair[1] > 0 ? $pair[1] / $pair[0] : 1.0;
};
$table = static function (array $names) use ($results, $metrics, $percent, $ratio, $repeat): string {
    $lines = ['| case |', '| --- |'];
    foreach ($metrics as $title) {
        $lines[0] .= " $title: base | head | change |";
        $lines[1] .= ' ---: | ---: | ---: |';
    }
    if ($repeat > 0) {
        $lines[0] .= ' retained KB: base | head |';
        $lines[1] .= ' ---: | ---: |';
    }
    foreach ($names as $name) {
        $line = "| $name |";
        foreach (\array_keys($metrics) as $key) {
            $pair = $results[$name][$key];
            $line .= " $pair[0] | $pair[1] | " . $percent($ratio($pair)) . ' |';
        }
        if ($repeat > 0) {
            $line .= ' ' . \implode(' | ', $results[$name]['retained_kb']) . ' |';
        }
        $lines[] = $line;
    }

    return \implode("\n", $lines) . "\n";
};

$groups = [];
$changed = [];
foreach ($results as $name => $result) {
    $groups[\explode(':', $name)[0]][] = $name;
    $change = 0.0;
    foreach ($deciding as $key) {
        // the same code differs by up to about 1000 instructions between two processes: no change of a tiny case
        if (!$callgrind || \abs($result[$key][1] - $result[$key][0]) >= 3000) {
            $change = \max($change, \abs($ratio($result[$key]) - 1) * 100);
        }
    }
    if ($change >= (float) $options['threshold']) {
        $changed[$name] = $change;
    }
}
\arsort($changed);

echo "Geometric mean of the change, head against base (below 0: head needs less):\n\n";
echo '| group | cases | ', \implode(' | ', $metrics), " |\n| --- | ---: |", \str_repeat(' ---: |', \count($metrics)), "\n";
foreach ($groups as $group => $members) {
    echo "| $group | ", \count($members), ' |';
    foreach (\array_keys($metrics) as $key) {
        $sum = 0.0;
        foreach ($members as $name) {
            $sum += \log($ratio($results[$name][$key]));
        }
        echo ' ', $percent(\exp($sum / \count($members))), ' |';
    }
    echo "\n";
}

echo "\n", \count($changed), ' of ', \count($results), " cases changed by at least {$options['threshold']} % ("
    . ($callgrind ? 'instructions' : 'time') . "), the largest change first:\n\n";
if ($changed !== []) {
    echo $table(\array_keys($changed)), "\n";
}
if ($differences !== []) {
    echo \count($differences), " cases give different results, with the first difference of each:\n\n",
        "| case | different results | base | head |\n| --- | ---: | --- | --- |\n";
    // the first differing byte with some text around it; what is not printable ASCII is escaped
    $excerpt = static function (?string $value, int $position): string {
        if ($value === null) {
            return '(missing)'; // without backticks, so it is not the text "(missing)"
        }
        $part = \addcslashes(\substr($value, \max(0, $position - 20), 40), "\0..\37\177..\377\\");

        return '`` ' . \str_replace(['|', '`'], ['\\|', "'"], $part) . ' ``';
    };
    $text = static function (?string $serialized): ?string {
        $value = $serialized === null ? null : \unserialize($serialized, ['allowed_classes' => false]);

        return \is_string($value) ? $value : $serialized;
    };
    foreach ($differences as $name => $pairs) {
        [$base, $head] = \array_map($text, $pairs[0]);
        if ($base === $head) { // only the types differ
            [$base, $head] = $pairs[0];
        }
        $position = \strspn((string) $base ^ (string) $head, "\0");
        echo "| $name | ", \count($pairs), ' of ', $results[$name]['different_results'][1], ' | ',
            $excerpt($base, $position), ' | ', $excerpt($head, $position), " |\n";
    }
    echo "\n";
}
echo "<details><summary>All cases</summary>\n\n", $table(\array_keys($results)), "\n</details>\n";

if ($options['json'] !== '') {
    $written = \file_put_contents($options['json'], \json_encode(
        ['php' => \PHP_VERSION, 'php_args' => $options['php-args'], 'results' => $results],
        \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
    ) . "\n");
    if ($written === false) {
        throw new \RuntimeException("Cannot write the results: {$options['json']}");
    }
}
