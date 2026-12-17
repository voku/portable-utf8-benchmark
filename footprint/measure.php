<?php

declare(strict_types=1);

/**
 * Measures what Composer installed for each package of a vendor directory, and the vendor directory as a whole.
 *
 * Default ("--prefer-dist" equivalent): a package that Composer installed from source (a git clone) is measured as
 * "git archive" of its installed commit, which is what a GitHub dist zip contains (the "export-ignore" paths of
 * .gitattributes are left out, and so is the .git directory). A package installed from dist is measured as it is.
 *
 * --as-installed: every package is measured as it is on disk, a git clone with its .git directory and the
 * "export-ignore" paths; use it for a "--prefer-source" install.
 *
 * Usage: php footprint/measure.php <project-dir> [--as-installed] [--json]
 *
 * The vendor directory is the "vendor-dir" of the project's composer.json (default: vendor).
 *
 * Reports per package, their sum ("packages") and the whole vendor directory ("vendor dir": the packages plus
 * Composer's autoloader and metadata): files, logical bytes (sum of file sizes), allocated bytes (4 KiB blocks per
 * file, as on ext4) and the size of a zip of the files (deflate, like a Composer dist zip).
 */

if ($argc < 2) {
    fwrite(STDERR, "Usage: php footprint/measure.php <project-dir> [--as-installed] [--json]\n");
    exit(1);
}

$project = rtrim($argv[1], '/');
$json = in_array('--json', $argv, true);
$asInstalled = in_array('--as-installed', $argv, true);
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
        if (!$file->isFile()) {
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

function run(string $command): void
{
    exec($command, $out, $code);
    if ($code !== 0) {
        fwrite(STDERR, "Failed: {$command}\n");
        exit(1);
    }
}

// Default: a copy of the vendor directory in which each git clone is replaced by "git archive" of its commit.
$measureVendor = $vendorDir;
if (!$asInstalled) {
    $measureVendor = sys_get_temp_dir() . '/fp_' . md5($vendorDir . microtime());
    run('cp -a ' . escapeshellarg($vendorDir) . ' ' . escapeshellarg($measureVendor));
}

$rows = [];
$total = ['files' => 0, 'bytes' => 0, 'allocated' => 0, 'zip' => 0];
foreach ($packages as $package) {
    $dir = $measureVendor . '/' . $package['name'];
    if (!is_dir($dir)) {
        continue;
    }

    $how = 'dist';
    if (is_dir($dir . '/.git')) {
        $how = 'git clone';
        if (!$asInstalled) {
            $how = 'git archive';
            $tmp = escapeshellarg($dir);
            run("mv {$tmp} {$tmp}.git-clone && mkdir {$tmp} && git -C {$tmp}.git-clone archive --format=tar HEAD | tar -x -C {$tmp} && rm -rf {$tmp}.git-clone");
        }
    }

    $m = measureDirectory($dir);
    $rows[] = ['package' => $package['name'], 'version' => $package['version'], 'measured_as' => $how] + $m;
    foreach ($total as $key => $value) {
        $total[$key] += $m[$key];
    }
}

$vendor = measureDirectory($measureVendor);
if (!$asInstalled) {
    run('rm -rf ' . escapeshellarg($measureVendor));
}

if ($json) {
    echo json_encode(['packages' => $rows, 'total' => $total, 'vendor_dir' => $vendor], JSON_PRETTY_PRINT), "\n";

    exit(0);
}

$format = "| %-34s | %-12s | %-11s | %5s | %9s | %9s | %8s |\n";
printf($format, 'package', 'version', 'measured as', 'files', 'bytes', 'allocated', 'zip');
printf("|%s|%s|%s|%s|%s|%s|%s|\n", str_repeat('-', 36), str_repeat('-', 14), str_repeat('-', 13), str_repeat('-', 7), str_repeat('-', 11), str_repeat('-', 11), str_repeat('-', 10));
foreach ($rows as $row) {
    printf($format, $row['package'], $row['version'], $row['measured_as'], $row['files'], $row['bytes'], $row['allocated'], $row['zip']);
}
printf($format, '**packages**', '', '', $total['files'], $total['bytes'], $total['allocated'], $total['zip']);
printf($format, '**vendor dir**', '', '', $vendor['files'], $vendor['bytes'], $vendor['allocated'], $vendor['zip']);
