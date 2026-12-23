<?php

declare(strict_types=1);

/*
 * What a change of portable-utf8 or portable-ascii costs in the packages that use them:
 *
 *   stringy         one or two methods of voku/stringy on titles in all languages, 20 for each
 *   stringy latin1  the same in ISO-8859-1, on English and German titles
 *   polyfill        voku/transliterator-polyfill on a passage of 500 characters of each language
 *
 * For ../regression/run.php --cases=consumers/cases.php and two directories of install.sh. What a pass returns is
 * compared between the two.
 */

use Stringy\Stringy;
use Voku\Transliterator\Transliterator;

require_once __DIR__ . '/../regression/texts.php';

/**
 * @return array<string, callable(): (callable(): array<int, string>)>
 */
function benchmark_cases(): array
{
    $cases = [];

    // $w: a word that is in most of the titles, $W: the same in uppercase
    $methods = [
        'at(), offsetGet()'                     => static function (Stringy $s): string { return $s->at(-1) . $s[0]; },
        'camelize()'                            => static function (Stringy $s): string { return (string) $s->camelize(); },
        'chars(), words(), lines()'             => static function (Stringy $s): string { return \implode('|', $s->chars()) . \implode('|', $s->words()) . \implode('|', $s->lines()); },
        'contains(), containsAny()'             => static function (Stringy $s, string $w, string $W): string { return ($s->contains($W, false) ? '1' : '0') . ($s->containsAny(['?', '!', $w]) ? '1' : '0'); },
        'dasherize()'                           => static function (Stringy $s): string { return (string) $s->dasherize(); },
        'first(), last()'                       => static function (Stringy $s): string { return $s->first(3) . $s->last(3); },
        'hexEncode()'                           => static function (Stringy $s): string { return (string) $s->hexEncode(); },
        'in(), ignoring case'                   => static function (Stringy $s, string $w, string $W): string { return $s->in('foo ' . $W . ' bar', false) ? '1' : '0'; },
        'isAlpha(), isBlank(), hasUpperCase()'  => static function (Stringy $s): string { return ($s->isAlpha() ? '1' : '0') . ($s->isBlank() ? '1' : '0') . ($s->hasUpperCase() ? '1' : '0'); },
        'nth()'                                 => static function (Stringy $s): string { return (string) $s->nth(2); },
        'removeLeft(), removeRight()'           => static function (Stringy $s, string $w): string { return (string) $s->removeLeft($w)->removeRight($w); },
        'replace(), ignoring case'              => static function (Stringy $s, string $w, string $W): string { return (string) $s->replace($W, '<b>' . $w . '</b>', false); },
        'replaceFirst(), replaceLast()'         => static function (Stringy $s, string $w): string { return (string) $s->replaceFirst($w, '-')->replaceLast($w, '-'); },
        'reverse()'                             => static function (Stringy $s): string { return (string) $s->reverse(); },
        'safeTruncate()'                        => static function (Stringy $s): string { return (string) $s->safeTruncate(12, '...'); },
        'shortenAfterWord()'                    => static function (Stringy $s): string { return (string) $s->shortenAfterWord(12, '...'); },
        'slugify()'                             => static function (Stringy $s): string { return (string) $s->slugify(); },
        'slugify(), with replacements'          => static function (Stringy $s): string { return (string) $s->slugify('_', 'en', ['&' => 'and', '@' => 'at']); },
        'snakeCase(), studlyCase()'             => static function (Stringy $s): string { return $s->snakeCase() . $s->studlyCase(); },
        'swapCase()'                            => static function (Stringy $s): string { return (string) $s->swapCase(); },
        'titleize()'                            => static function (Stringy $s, string $w): string { return (string) $s->titleize([$w]); },
        'toLowerCase(), toUpperCase()'          => static function (Stringy $s): string { return $s->toLowerCase() . $s->toUpperCase(); },
        'trim(), collapseWhitespace()'          => static function (Stringy $s): string { return (string) $s->trim()->collapseWhitespace(); },
        'underscored()'                         => static function (Stringy $s): string { return (string) $s->underscored(); },
        'upperCaseFirst(), lowerCaseFirst()'    => static function (Stringy $s): string { return $s->upperCaseFirst() . $s->lowerCaseFirst(); },
        'urlify()'                              => static function (Stringy $s): string { return (string) $s->urlify(); },
    ];
    foreach (['stringy', 'stringy latin1'] as $group) {
        foreach ($methods as $name => $method) {
            $cases["$group: $name"] = static function () use ($group, $method): callable {
                $latin1 = $group === 'stringy latin1'; // it has all letters of two of the texts
                $input = [];
                foreach ($latin1 ? ['en', 'de'] : \array_keys(benchmark_texts()) as $language) {
                    $titles = benchmark_titles($language, 20);
                    $words = \array_count_values(\explode(' ', \implode(' ', $titles)));
                    \arsort($words);
                    $word = (string) \key($words);
                    foreach ($titles as $title) {
                        $strings = [$title, $word, \mb_strtoupper($word, 'UTF-8')];
                        if ($latin1) {
                            $strings = \array_map(static function (string $s): string { return (string) \mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8'); }, $strings);
                        }
                        $input[] = \array_merge($strings, [$latin1 ? 'ISO-8859-1' : 'UTF-8']);
                    }
                }

                return static function () use ($input, $method): array {
                    $results = [];
                    foreach ($input as [$title, $word, $wordUppercase, $encoding]) {
                        $results[] = $method(Stringy::create($title, $encoding), $word, $wordUppercase);
                    }

                    return $results;
                };
            };
        }
    }

    $ids = [
        'Any-Lower',
        'Any-Upper',
        'Any-Title',
        'Latin-ASCII',
        'Any-Latin; Latin-ASCII; Lower()',
        'NFD; [:Nonspacing Mark:] Remove; NFC',
        'Any-Hex',
    ];
    foreach ($ids as $id) {
        $cases["polyfill: $id"] = static function () use ($id): callable {
            $texts = [];
            foreach (benchmark_texts() as $text) {
                $texts[] = \implode('', \array_slice(benchmark_chars($text), 0, 500));
            }

            return static function () use ($texts, $id): array {
                $transliterator = Transliterator::create($id);
                if (!$transliterator instanceof Transliterator) {
                    throw new \RuntimeException("Cannot create the transliterator: $id");
                }
                $results = [];
                foreach ($texts as $text) {
                    $results[] = (string) $transliterator->transliterate($text);
                }

                return $results;
            };
        };
    }

    return $cases;
}
