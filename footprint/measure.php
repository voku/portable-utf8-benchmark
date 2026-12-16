<?php

declare(strict_types=1);

/**
 * Measures what Composer installs for each package of a vendor directory, as a "--prefer-dist" install has it.
 *
 * A package that Composer installed from source (a git clone) is measured as "git archive" of its installed commit,
 * which is what a GitHub dist zip contains (the "export-ignore" paths of .gitattributes are left out). A package
 * installed from dist is measured as it is.
 *
 * Usage: php footprint/measure.php <project-dir> [--json]
 *
 * The vendor directory is the "vendor-dir" of the project's composer.json (default: vendor).
 *
 * Reports per package and in total: files, logical bytes (sum of file sizes), allocated bytes (4 KiB blocks per file,
 * as on ext4) and the size of a zip of the files (deflate, like a Composer dist zip).
 */

if ($argc < 2) {
    fwrite(STDERR, "Usage: php footprint/measure.php <project-dir> [--json]\n");
    exit(1);
}

$project = rtrim($argv[1], '/');
$json = in_array('--json', $argv, true);
$composerJson = json_decode((string) @file_get_contents($project . '/composer.json'), true);
$vendorDir = $project . '/' . rtrim((string) ($composerJson['config']['vendor-dir'] ?? 'vendor'), '/');
$installedFile = $vendorDir . '/composer/installed.json';
if (!is_file($installedFile)) {
    fwrite(STDERR, "No {$installedFile}\n");
    exit(1);
}

$installed = json_decode((string) file_get_contents($installedFile), true);
$packages = $installed['packages'] ?? $installed;

/**
 * @return array{files: int, bytes: int, allocated: int, zip: int}
 */
function measureDirectory(string $dir): array
{
    $tmpZip = tempnam(sys_get_temp_dir(), 'fp') . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        fwrite(STDERR, "Cannot create {$tmpZip}\n");
        exit(1);
    }

    $files = 0;
    $bytes = 0;
    $allocated = 0;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        /** @var SplFileInfo $file */
        if (!$file->isFile() || strpos($file->getPathname(), '/.git/') !== false) {
            continue;
        }

        ++$files;
        $size = $file->getSize();
        $bytes += $size;
        $allocated += (int) (ceil($size / 4096) * 4096);
        if (!$zip->addFile($file->getPathname(), substr($file->getPathname(), strlen($dir) + 1))) {
            fwrite(STDERR, "Cannot add {$file->getPathname()} to {$tmpZip}\n");
            exit(1);
        }
    }

    if (!$zip->close()) {
        fwrite(STDERR, "Cannot write {$tmpZip}: {$zip->getStatusString()}\n");
        exit(1);
    }
    $zipSize = 0;
    if ($files > 0) {
        clearstatcache(true, $tmpZip);
        $zipSize = filesize($tmpZip);
        if ($zipSize === false || $zipSize === 0) {
            fwrite(STDERR, "Cannot read the size of {$tmpZip}\n");
            exit(1);
        }
    }
    @unlink($tmpZip);

    return ['files' => $files, 'bytes' => $bytes, 'allocated' => $allocated, 'zip' => $zipSize];
}

$rows = [];
$total = ['files' => 0, 'bytes' => 0, 'allocated' => 0, 'zip' => 0];
foreach ($packages as $package) {
    $dir = $vendorDir . '/' . $package['name'];
    if (!is_dir($dir)) {
        continue;
    }

    $how = 'dist';
    $measureDir = $dir;
    $tmp = null;
    if (is_dir($dir . '/.git')) {
        // dist equivalent: "git archive" of the installed commit
        $how = 'git archive';
        $tmp = sys_get_temp_dir() . '/fp_' . md5($dir . microtime());
        mkdir($tmp);
        exec('git -C ' . escapeshellarg($dir) . ' archive --format=tar HEAD | tar -x -C ' . escapeshellarg($tmp), $out, $code);
        if ($code !== 0) {
            fwrite(STDERR, "git archive failed for {$package['name']}\n");
            exit(1);
        }
        $measureDir = $tmp;
    }

    $m = measureDirectory($measureDir);
    if ($tmp !== null) {
        exec('rm -rf ' . escapeshellarg($tmp));
    }

    $rows[] = ['package' => $package['name'], 'version' => $package['version'], 'measured_as' => $how] + $m;
    foreach ($total as $key => $value) {
        $total[$key] += $m[$key];
    }
}

if ($json) {
    echo json_encode(['packages' => $rows, 'total' => $total], JSON_PRETTY_PRINT), "\n";

    exit(0);
}

printf("| %-34s | %-8s | %5s | %9s | %9s | %8s |\n", 'package', 'version', 'files', 'bytes', 'allocated', 'zip');
printf("|%s|%s|%s|%s|%s|%s|\n", str_repeat('-', 36), str_repeat('-', 10), str_repeat('-', 7), str_repeat('-', 11), str_repeat('-', 11), str_repeat('-', 10));
foreach ($rows as $row) {
    printf("| %-34s | %-8s | %5d | %9d | %9d | %8d |\n", $row['package'], $row['version'], $row['files'], $row['bytes'], $row['allocated'], $row['zip']);
}
printf("| %-34s | %-8s | %5d | %9d | %9d | %8d |\n", '**total**', '', $total['files'], $total['bytes'], $total['allocated'], $total['zip']);
