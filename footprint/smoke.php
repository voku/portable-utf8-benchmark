<?php

declare(strict_types=1);

/**
 * Smoke test of a consumer install: loads Composer's autoloader and checks the results of representative UTF8 and
 * ASCII calls against the results of portable-utf8 6.1.2. Prints PHP's version, the extensions the library can use
 * natively and each installed package with how Composer installed it (dist or source), then one line per call.
 *
 * Usage: php footprint/smoke.php <project-dir>
 *
 * The vendor directory is the "vendor-dir" of the project's composer.json (default: vendor). A call that needs a
 * package the project's composer.json "replace"s is run and its result or exception printed, but not compared. Any
 * other call that throws or returns another result fails the smoke test (exit code 1).
 */

$project = rtrim($argv[1] ?? '', '/');
$composerJson = $project === '' ? null : json_decode((string) @file_get_contents($project . '/composer.json'), true);
$vendorDir = $project . '/' . rtrim((string) ($composerJson['config']['vendor-dir'] ?? 'vendor'), '/');
if ($project === '' || !is_file($vendorDir . '/autoload.php')) {
    fwrite(STDERR, "Usage: php footprint/smoke.php <project-dir> (no autoload.php in {$vendorDir})\n");
    exit(1);
}

require $vendorDir . '/autoload.php';

use voku\helper\ASCII;
use voku\helper\UTF8;

$extensions = [];
foreach (['mbstring', 'iconv', 'intl', 'ctype', 'json'] as $extension) {
    $extensions[] = $extension . (extension_loaded($extension) ? '' : ' (missing)');
}
printf("PHP %s (%s); extensions: %s\n", PHP_VERSION, PHP_OS, implode(', ', $extensions));

$installed = json_decode((string) file_get_contents($vendorDir . '/composer/installed.json'), true);
foreach ($installed['packages'] ?? $installed as $package) {
    printf(
        "  %-34s %-12s %-6s %s\n",
        $package['name'],
        $package['version'],
        $package['installation-source'] ?? '-',
        substr((string) ($package['source']['reference'] ?? $package['dist']['reference'] ?? ''), 0, 10)
    );
}

$replaced = array_keys($composerJson['replace'] ?? []);
$checks = [
    // [name, call, expected result, package it needs besides portable-utf8 and portable-ascii]
    ['strlen', static function () { return UTF8::strlen('Iñtërnâtiônàlizætiøn'); }, 20, null],
    ['clean', static function () { return UTF8::clean("Iñtërnâtiôn\xE9àlizætiøn"); }, 'Iñtërnâtiônàlizætiøn', null],
    ['strtolower', static function () { return UTF8::strtolower('ÄÖÜ ΚΌΣΜΕ'); }, 'äöü κόσμε', null],
    ['str_titleize', static function () { return UTF8::str_titleize('élan vital'); }, 'Élan Vital', null],
    ['fix_utf8', static function () { return UTF8::fix_utf8('FÃ©dÃ©ration'); }, 'Fédération', null],
    ['chr', static function () { return bin2hex(UTF8::chr(0x4E01)); }, 'e4b881', null],
    ['ord', static function () { return UTF8::ord('丁'); }, 19969, null],
    ['strpos', static function () { return UTF8::strpos('Iñtërnâtiônàl', 'â'); }, 6, null],
    ['utf8_decode', static function () { return bin2hex(UTF8::utf8_decode('Iñtë')); }, '49f174eb', null],
    ['normalize_msword', static function () { return UTF8::normalize_msword('„Hi“'); }, '"Hi"', null],
    ['to_ascii', static function () { return UTF8::to_ascii('Iñtërnâtiônàlizætiøn Привет 日本語'); }, 'Internationalizaetion Privet Ri Ben Yu ', 'voku/portable-ascii-mapping-data'],
    ['to_ascii (de)', static function () { return ASCII::to_ascii('Äpfel Öl Übermaß', 'de'); }, 'Aepfel Oel Uebermass', 'voku/portable-ascii-mapping-data'],
    ['to_slugify', static function () { return ASCII::to_slugify('Ελληνικά & Привет'); }, 'ellinika-privet', 'voku/portable-ascii-mapping-data'],
    ['emoji_encode', static function () { return UTF8::emoji_encode('Hi 😀 👍🏼'); }, 'Hi CHARACTER_GRINNING_FACE CHARACTER_THUMBS_UP_MEDIUM_LIGHT_SKIN_TONE', 'voku/portable-utf8-emoji-data'],
    ['emoji_decode', static function () { return UTF8::emoji_decode('Hi CHARACTER_GRINNING_FACE'); }, 'Hi 😀', 'voku/portable-utf8-emoji-data'],
];

$failed = 0;
foreach ($checks as [$name, $call, $expected, $needs]) {
    try {
        $result = $call();
        $shown = var_export($result, true);
    } catch (\Throwable $e) {
        $result = $e;
        $shown = get_class($e) . ': ' . $e->getMessage();
    }

    if ($needs !== null && in_array($needs, $replaced, true)) {
        printf("  %-16s replaced %s: %s\n", $name, $needs, $shown);
    } elseif ($result === $expected) {
        printf("  %-16s ok\n", $name);
    } else {
        ++$failed;
        printf("  %-16s FAILED: %s, expected %s\n", $name, $shown, var_export($expected, true));
    }
}

printf("%s: %d of %d checks failed\n", $failed === 0 ? 'OK' : 'FAILED', $failed, count($checks));
exit($failed === 0 ? 0 : 1);
