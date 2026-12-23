<?php

declare(strict_types=1);

/*
 * The benchmark cases, in six groups:
 *
 *   request   what a web request does with one text: clean, validate, search, shorten, escape, build a slug
 *   function  one everyday function on the texts of all languages
 *   title     one function on short strings: titles, names, form fields, in all languages
 *   encoding  the same with strings in ISO-8859-1
 *   chr/ord   the functions that call UTF8::chr() or UTF8::ord(), on realistic input
 *   extreme   input that real applications hardly have: the limits of a change, not its typical effect
 *
 * Each case is a function that builds the input and returns the pass to measure. Only the input of the selected case
 * is built. All input is fixed or comes from a seeded generator, so every run and every PHP version gets the same.
 * What a pass returns is compared between the two checkouts (nothing is returned: not compared).
 */

use voku\helper\UTF8;

require_once __DIR__ . '/texts.php';

/**
 * @return array<string, callable(): (callable(): (array<int, mixed>|void))>
 */
function benchmark_cases(): array
{
    $cases = [];

    foreach (['en', 'de', 'ru', 'ar', 'hi', 'zh', 'chat'] as $language) {
        $cases["request: $language"] = static function () use ($language): callable {
            $text = benchmark_texts()[$language];
            $lines = \explode("\n", \trim($text));
            $title = $lines[0];
            $word = UTF8::substr($lines[2], 3, 6);

            return static function () use ($text, $lines, $title, $word): array {
                // the form input
                $title = UTF8::ucfirst(UTF8::trim(UTF8::clean($title, true, true)));
                $text = UTF8::clean($text, true, true);
                UTF8::strlen($title);
                UTF8::strlen($text);
                // the page: a teaser and the escaped paragraphs, a search word in each
                $results = [
                    $title,
                    $text,
                    UTF8::to_ascii(UTF8::strtolower($title)),
                    UTF8::htmlspecialchars(UTF8::str_limit_after_word($text, 160)),
                ];
                foreach ($lines as $line) {
                    $results[] = UTF8::stripos($line, $word);
                    $results[] = UTF8::htmlspecialchars($line);
                }

                return $results;
            };
        };
    }

    $functions = [
        'clean()'                => static function (string $s) { return UTF8::clean($s); },
        'filter()'               => static function (string $s) { return UTF8::filter($s); },
        'html_encode()'          => static function (string $s) { return UTF8::html_encode($s); },
        'html_entity_decode()'   => static function (string $s) { return UTF8::html_entity_decode('<p class="text">' . $s . ' &ndash; &quot;Tom &amp; J&eacute;r&ocirc;me&quot; &#8364;&nbsp;20</p>'); },
        'is_utf8()'              => static function (string $s) { return UTF8::is_utf8($s); },
        'str_limit_after_word()' => static function (string $s) { return UTF8::str_limit_after_word($s, 160); },
        'str_split()'            => static function (string $s) { return UTF8::str_split($s); },
        'str_titleize()'         => static function (string $s) { return UTF8::str_titleize($s); },
        'str_to_words()'         => static function (string $s) { return UTF8::str_to_words($s); },
        'strlen()'               => static function (string $s) { return UTF8::strlen($s); },
        'strrev()'               => static function (string $s) { return UTF8::strrev($s); },
        'strtolower()'           => static function (string $s) { return UTF8::strtolower($s); },
        'strtoupper()'           => static function (string $s) { return UTF8::strtoupper($s); },
        'substr()'               => static function (string $s) { return UTF8::substr($s, 10, 160); },
        'to_ascii()'             => static function (string $s) { return UTF8::to_ascii($s); },
        'to_utf8()'              => static function (string $s) { return UTF8::to_utf8($s); },
        'ucwords()'              => static function (string $s) { return UTF8::ucwords($s); },
        'wordwrap()'             => static function (string $s) { return UTF8::wordwrap($s, 75, "\n", true); },
    ];
    foreach ($functions as $name => $function) {
        $cases["function: $name"] = static function () use ($function): callable {
            // 13 texts of 13 languages, about 500 characters each, as separate calls
            $texts = [];
            foreach (benchmark_texts() as $text) {
                $texts[] = \implode('', \array_slice(benchmark_chars($text), 0, 500));
            }

            return static function () use ($texts, $function): array {
                $results = [];
                foreach ($texts as $text) {
                    $results[] = $function($text);
                }

                return $results;
            };
        };
    }

    // $e: the encoding of the strings, $w: a word that is in most of the titles, $W: the same in uppercase
    $functions = [
        'collapse_whitespace()'                  => static function (string $s, string $w, string $W, string $e) { return UTF8::collapse_whitespace(" $s  $s", $e); },
        'extract_text()'                         => static function (string $s, string $w, string $W, string $e) { return UTF8::extract_text($s, $w, 20, '...', $e); },
        'has_lowercase(), has_uppercase()'       => static function (string $s, string $w, string $W, string $e) { return (UTF8::has_lowercase($s, $e) ? '1' : '0') . (UTF8::has_uppercase($s, $e) ? '1' : '0'); },
        'is_alpha(), is_blank()'                 => static function (string $s, string $w, string $W, string $e) { return (UTF8::is_alpha($s, $e) ? '1' : '0') . (UTF8::is_blank($s, $e) ? '1' : '0'); },
        'lcfirst()'                              => static function (string $s, string $w, string $W, string $e) { return UTF8::lcfirst($s, $e); },
        'lcwords()'                              => static function (string $s, string $w, string $W, string $e) { return UTF8::lcwords($s, [$w], '', $e); },
        'remove_left(), remove_right()'          => static function (string $s, string $w, string $W, string $e) { return UTF8::remove_left(UTF8::remove_right($s, $w, $e), $w, $e); },
        'str_camelize()'                         => static function (string $s, string $w, string $W, string $e) { return UTF8::str_camelize($s, $e); },
        'str_dasherize()'                        => static function (string $s, string $w, string $W, string $e) { return UTF8::str_dasherize($s, $e); },
        'str_isubstr_after_first_separator()'    => static function (string $s, string $w, string $W, string $e) { return UTF8::str_isubstr_after_first_separator($s, $W, $e); },
        'str_limit()'                            => static function (string $s, string $w, string $W, string $e) { return UTF8::str_limit($s, 10, '...', $e); },
        'str_limit_after_word()'                 => static function (string $s, string $w, string $W, string $e) { return UTF8::str_limit_after_word($s, 10, '...', $e); },
        'str_offset_get()'                       => static function (string $s, string $w, string $W, string $e) { return UTF8::str_offset_get($s, 0, $e) . UTF8::str_offset_get($s, -1, $e); },
        'str_snakeize()'                         => static function (string $s, string $w, string $W, string $e) { return UTF8::str_snakeize($s, $e); },
        'str_split()'                            => static function (string $s, string $w, string $W, string $e) { return \implode('|', UTF8::str_split($s, 1, false, true, $e)); },
        'str_titleize()'                         => static function (string $s, string $w, string $W, string $e) { return UTF8::str_titleize($s, [$w], $e); },
        'str_titleize_for_humans()'              => static function (string $s, string $w, string $W, string $e) { return UTF8::str_titleize_for_humans($s, [$w], $e); },
        'str_to_lines(), str_to_words()'         => static function (string $s, string $w, string $W, string $e) { return \implode('|', UTF8::str_to_lines($s, false, null, $e)) . \implode('|', UTF8::str_to_words($s, '', false, null, $e)); },
        'str_truncate_safe()'                    => static function (string $s, string $w, string $W, string $e) { return UTF8::str_truncate_safe($s, 10, '...', $e); },
        'strrev()'                               => static function (string $s, string $w, string $W, string $e) { return UTF8::strrev($s, $e); },
        'strspn(), strcspn()'                    => static function (string $s, string $w, string $W, string $e) { return UTF8::strspn($s, $w, 0, null, $e) + UTF8::strcspn($s, $w, 0, null, $e); },
        'strtocasefold()'                        => static function (string $s, string $w, string $W, string $e) { return UTF8::strtocasefold($s, true, false, $e); },
        'strtolower(), strtoupper()'             => static function (string $s, string $w, string $W, string $e) { return UTF8::strtolower($s, $e) . UTF8::strtoupper($s, $e); },
        'substr(), negative length'              => static function (string $s, string $w, string $W, string $e) { return UTF8::substr($s, 1, -1, $e); },
        'substr_count_simple(), ignoring case'   => static function (string $s, string $w, string $W, string $e) { return UTF8::substr_count_simple($s, $W, false, $e); },
        'swapCase()'                             => static function (string $s, string $w, string $W, string $e) { return UTF8::swapCase($s, $e); },
        'trim()'                                 => static function (string $s, string $w, string $W, string $e) { return UTF8::trim(" $s ", null, $e); },
        'ucfirst()'                              => static function (string $s, string $w, string $W, string $e) { return UTF8::ucfirst($s, $e); },
        'ucwords(), with exceptions'             => static function (string $s, string $w, string $W, string $e) { return UTF8::ucwords($s, [$w], '', $e); },
    ];
    // no "$encoding" parameter
    $functionsOnlyUtf8 = [
        'str_contains_all(), ignoring case'      => static function (string $s, string $w, string $W) { return UTF8::str_contains_all($s, [$W, ' '], false); },
        'str_contains_any()'                     => static function (string $s, string $w) { return UTF8::str_contains_any($s, ['?', '!', $w]); },
        'str_replace_first(), str_replace_last()' => static function (string $s, string $w) { return UTF8::str_replace_first($w, '-', UTF8::str_replace_last($w, '-', $s)); },
        'str_ireplace()'                         => static function (string $s, string $w, string $W) { return UTF8::str_ireplace($W, '<b>' . $w . '</b>', $s); },
    ];
    foreach (['title' => $functions + $functionsOnlyUtf8, 'encoding' => $functions] as $group => $groupFunctions) {
        foreach ($groupFunctions as $name => $function) {
            $cases["$group: $name"] = static function () use ($group, $function): callable {
                // 20 titles of each text; ISO-8859-1 has all letters of two of them
                $input = [];
                foreach ($group === 'encoding' ? ['en', 'de'] : \array_keys(benchmark_texts()) as $language) {
                    $titles = benchmark_titles($language, 20);
                    $words = \array_count_values(\explode(' ', \implode(' ', $titles)));
                    \arsort($words);
                    $word = (string) \key($words);
                    foreach ($titles as $title) {
                        $strings = [$title, $word, \mb_strtoupper($word, 'UTF-8')];
                        $input[] = $group === 'encoding'
                            ? \array_merge(\array_map(static function (string $s): string { return (string) \mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8'); }, $strings), ['ISO-8859-1'])
                            : \array_merge($strings, ['UTF-8']);
                    }
                }

                return static function () use ($input, $function): array {
                    $results = [];
                    foreach ($input as [$title, $word, $wordUppercase, $encoding]) {
                        $results[] = $function($title, $word, $wordUppercase, $encoding);
                    }

                    return $results;
                };
            };
        }
    }

    foreach (['de', 'ru', 'zh'] as $language) {
        $cases["chr/ord: ord(), each character of the text, $language"] = static function () use ($language): callable {
            $chars = benchmark_chars(benchmark_texts()[$language]);

            return static function () use ($chars): void {
                foreach ($chars as $char) {
                    UTF8::ord($char);
                }
            };
        };
        $cases["chr/ord: chr(), each character of the text, $language"] = static function () use ($language): callable {
            $codePoints = [];
            foreach (benchmark_chars(benchmark_texts()[$language]) as $char) {
                $codePoints[] = (int) \mb_ord($char, 'UTF-8');
            }

            return static function () use ($codePoints): void {
                foreach ($codePoints as $codePoint) {
                    UTF8::chr($codePoint);
                }
            };
        };
    }
    $cases['chr/ord: to_utf8(), JSON escapes ("\u00fc"), ru'] = static function (): callable {
        $escaped = (string) \json_encode(benchmark_texts()['ru']);

        return static function () use ($escaped): void {
            UTF8::to_utf8($escaped);
        };
    };
    $cases['chr/ord: single_chr_html_encode(), each character of the text, ru'] = static function (): callable {
        $chars = benchmark_chars(benchmark_texts()['ru']);

        return static function () use ($chars): void {
            foreach ($chars as $char) {
                UTF8::single_chr_html_encode($char);
            }
        };
    };
    $cases['chr/ord: codepoints(array) and string(), ja'] = static function (): callable {
        $chars = benchmark_chars(benchmark_texts()['ja']);

        return static function () use ($chars): void {
            UTF8::string(UTF8::codepoints($chars));
        };
    };
    $cases['chr/ord: emoji_from_country_code(), a select box of 249 countries'] = static function (): callable {
        $countries = \str_split(
            'ADAEAFAGAIALAMAOAQARASATAUAWAXAZBABBBDBEBFBGBHBIBJBLBMBNBOBQBRBSBTBVBWBYBZCACCCDCFCGCHCICKCLCMCNCOCRCUCVCW'
            . 'CXCYCZDEDJDKDMDODZECEEEGEHERESETFIFJFKFMFOFRGAGBGDGEGFGGGHGIGLGMGNGPGQGRGSGTGUGWGYHKHMHNHRHTHUIDIEILIMINIO'
            . 'IQIRISITJEJMJOJPKEKGKHKIKMKNKPKRKWKYKZLALBLCLILKLRLSLTLULVLYMAMCMDMEMFMGMHMKMLMMMNMOMPMQMRMSMTMUMVMWMXMYMZ'
            . 'NANCNENFNGNINLNONPNRNUNZOMPAPEPFPGPHPKPLPMPNPRPSPTPWPYQARERORSRURWSASBSCSDSESGSHSISJSKSLSMSNSOSRSSSTSVSXSY'
            . 'SZTCTDTFTGTHTJTKTLTMTNTOTRTTTVTWTZUAUGUMUSUYUZVAVCVEVGVIVNVUWFWSYEYTZAZMZW',
            2
        );

        return static function () use ($countries): void {
            foreach ($countries as $country) {
                UTF8::emoji_from_country_code($country);
            }
        };
    };
    $cases['chr/ord: range(), the Greek and Cyrillic alphabets'] = static function (): callable {
        return static function (): void {
            UTF8::range('α', 'ω');
            UTF8::range('А', 'я');
        };
    };
    $cases['chr/ord: strpos() with a code point, each line of the texts'] = static function (): callable {
        $lines = \explode("\n", \implode('', benchmark_texts()));

        return static function () use ($lines): void {
            foreach ($lines as $line) {
                UTF8::strpos($line, 0x2C);
                UTF8::strpos($line, 0x3002);
            }
        };
    };

    $cases['extreme: ord(), 20000 random characters'] = static function (): callable {
        \mt_srand(42);
        $chars = [];
        for ($i = 0; $i < 20000; ++$i) {
            $chars[] = \mb_chr(\mt_rand(0x80, 0xD7FF), 'UTF-8');
        }

        return static function () use ($chars): void {
            foreach ($chars as $char) {
                UTF8::ord($char);
            }
        };
    };
    $cases['extreme: chr(), 20000 random code points'] = static function (): callable {
        \mt_srand(42);
        $codePoints = [];
        for ($i = 0; $i < 20000; ++$i) {
            $codePoints[] = \mt_rand(0x80, 0xD7FF);
        }

        return static function () use ($codePoints): void {
            foreach ($codePoints as $codePoint) {
                UTF8::chr($codePoint);
            }
        };
    };
    $cases['extreme: ord(), 20000 strings of random bytes'] = static function (): callable {
        \mt_srand(42);
        $malformed = [];
        for ($i = 0; $i < 20000; ++$i) {
            $bytes = '';
            for ($j = \mt_rand(1, 4); $j > 0; --$j) {
                $bytes .= \chr(\mt_rand(0x80, 0xFF));
            }
            $malformed[] = $bytes;
        }

        return static function () use ($malformed): void {
            foreach ($malformed as $bytes) {
                UTF8::ord($bytes);
            }
        };
    };
    $cases['extreme: range(), 4096 CJK characters'] = static function (): callable {
        return static function (): void {
            UTF8::range(0x4E00, 0x5DFF);
        };
    };

    return $cases;
}
