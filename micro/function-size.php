<?php

declare(strict_types=1);

/*
 * Size and complexity of functions in each given source file: lines of code (without blank lines and comments),
 * decision points (if, elseif, ?:, ??, &&, ||, the cyclomatic complexity is that plus 1) and static variables (state
 * that stays in the process).
 *
 *   php micro/function-size.php chr,ord base=/path/to/base/src/voku/helper/UTF8.php head=/path/to/head/src/voku/helper/UTF8.php
 */

$functions = \explode(',', $argv[1] ?? '');
$files = [];
foreach (\array_slice($argv, 2) as $arg) {
    if (\preg_match('/^([\w-]+)=(.+)$/', $arg, $m) === 1) {
        $files[$m[1]] = $m[2];
    }
}
if ($functions === [''] || $files === []) {
    \fwrite(\STDERR, "usage: php function-size.php <function,function,...> name=path/to/file.php ...\n");
    exit(2);
}

/**
 * @return array<int, array{0: int|null, 1: string, 2: int}> the tokens without white space and comments: type, text, line
 */
function code_tokens(string $source): array
{
    $tokens = [];
    $line = 1;
    foreach (\token_get_all($source) as $token) {
        $type = \is_array($token) ? $token[0] : null;
        $text = \is_array($token) ? $token[1] : $token;
        if (!\in_array($type, [\T_WHITESPACE, \T_COMMENT, \T_DOC_COMMENT], true)) {
            $tokens[] = [$type, $text, $line];
        }
        $line += \substr_count($text, "\n");
    }

    return $tokens;
}

/**
 * @return array{lines: int, decisions: int, statics: int}
 */
function measure_function(string $source, string $function): array
{
    $tokens = code_tokens($source);
    $count = \count($tokens);
    for ($i = 0; $i < $count; ++$i) {
        if ($tokens[$i][0] === \T_FUNCTION) {
            $name = $tokens[$i + 1][1] === '&' ? $tokens[$i + 2][1] : $tokens[$i + 1][1];
            if ($name === $function) {
                break;
            }
        }
    }
    if ($i >= $count) {
        throw new \RuntimeException("Function $function() not found");
    }
    while ($i < $count && $tokens[$i][1] !== '{' && $tokens[$i][1] !== ';') {
        ++$i;
    }
    if ($i >= $count || $tokens[$i][1] !== '{') {
        throw new \RuntimeException("Function $function() has no body");
    }

    $decisionTypes = [\T_IF, \T_ELSEIF, \T_COALESCE, \T_BOOLEAN_AND, \T_BOOLEAN_OR, \T_LOGICAL_AND, \T_LOGICAL_OR];
    $braces = 0;
    $lines = [];
    $decisions = 0;
    $statics = 0;
    $static = null; // inside "static $a = ..., $b;": the depth of brackets
    for (; $i < $count; ++$i) {
        [$type, $text, $line] = $tokens[$i];
        for ($l = $line; $l <= $line + \substr_count($text, "\n"); ++$l) {
            $lines[$l] = true;
        }

        if (($type === null && $text === '{') || $type === \T_CURLY_OPEN || $type === \T_DOLLAR_OPEN_CURLY_BRACES) {
            ++$braces;
        } elseif ($type === null && $text === '}' && --$braces === 0) {
            break;
        }

        if (\in_array($type, $decisionTypes, true) || ($type === null && $text === '?')) {
            ++$decisions;
        }

        if ($type === \T_STATIC && $tokens[$i + 1][0] === \T_VARIABLE) {
            $static = 0;
            ++$statics;
        } elseif ($static !== null && $type === null) {
            if ($text === ';') {
                $static = null;
            } elseif ($text === '(' || $text === '[') {
                ++$static;
            } elseif ($text === ')' || $text === ']') {
                --$static;
            } elseif ($text === ',' && $static === 0) {
                ++$statics;
            }
        }
    }

    return ['lines' => \count($lines), 'decisions' => $decisions, 'statics' => $statics];
}

echo "| implementation | function | lines of code | decision points | static variables |\n";
echo "| --- | --- | ---: | ---: | ---: |\n";
foreach ($files as $label => $file) {
    $source = \file_get_contents($file);
    if ($source === false) {
        throw new \RuntimeException("Cannot read source file: $file");
    }
    foreach ($functions as $function) {
        $m = measure_function($source, $function);
        echo "| $label | $function() | {$m['lines']} | {$m['decisions']} | {$m['statics']} |\n";
    }
}
