<?php

declare(strict_types=1);

/*
 * The input of the cases: real texts (texts/README.md), and characters and short strings of them.
 */

/**
 * @return array<string, string> language => text (texts/README.md: source and character statistics)
 */
function benchmark_texts(): array
{
    $texts = [];
    foreach (['en', 'de', 'fr', 'pl', 'vi', 'el', 'ru', 'ar', 'hi', 'zh', 'ja', 'ko', 'chat'] as $language) {
        $text = \file_get_contents(__DIR__ . '/texts/' . $language . '.txt');
        if ($text === false) {
            throw new \RuntimeException("Cannot read the text: $language");
        }
        $texts[$language] = $text;
    }

    return $texts;
}

/**
 * Short, different strings as in titles and form fields: 1 to 5 words of the text, or 2 to 10 characters of a text
 * without spaces.
 *
 * @return string[]
 */
function benchmark_titles(string $language, int $count): array
{
    $text = benchmark_texts()[$language];
    $withSpaces = !\in_array($language, ['zh', 'ja'], true);
    $parts = $withSpaces
        ? \preg_split('/\s+/u', \trim($text))
        : benchmark_chars((string) \preg_replace('/\s+/u', '', $text));
    if ($parts === false) {
        throw new \RuntimeException("Cannot split the text: $language");
    }

    $titles = [];
    for ($i = 0, $offset = 0; \count($titles) < $count; ++$i) {
        $title = '';
        for ($j = ($i % 5 + 1) * ($withSpaces ? 1 : 2); $j > 0; --$j) {
            $title .= ($withSpaces && $title !== '' ? ' ' : '') . $parts[$offset++ % \count($parts)];
        }
        $titles[$title] = $title;
    }

    return \array_values($titles);
}

/**
 * @return string[]
 */
function benchmark_chars(string $text): array
{
    $chars = \preg_split('//u', $text, -1, \PREG_SPLIT_NO_EMPTY);
    if ($chars === false) {
        throw new \RuntimeException('The text is not valid UTF-8');
    }

    return $chars;
}
