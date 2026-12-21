<?php

declare(strict_types=1);

/*
 * The benchmark cases, in four groups:
 *
 *   request   what a web request does with one text: clean, validate, search, shorten, escape, build a slug
 *   function  one everyday function on the texts of all languages
 *   chr/ord   the functions that call UTF8::chr() or UTF8::ord(), on realistic input
 *   extreme   input that real applications hardly have: the limits of a change, not its typical effect
 *
 * Each case is a function that builds the input and returns the pass to measure. Only the input of the selected case
 * is built. All input is fixed or comes from a seeded generator, so every run and every PHP version gets the same.
 */

use voku\helper\UTF8;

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

/**
 * @return array<string, callable(): (callable(): void)>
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

            return static function () use ($text, $lines, $title, $word): void {
                // the form input
                $title = UTF8::ucfirst(UTF8::trim(UTF8::clean($title, true, true)));
                $text = UTF8::clean($text, true, true);
                UTF8::strlen($title);
                UTF8::strlen($text);
                UTF8::to_ascii(UTF8::strtolower($title));
                // the page: a teaser and the escaped paragraphs, a search word in each
                UTF8::htmlspecialchars(UTF8::str_limit_after_word($text, 160));
                foreach ($lines as $line) {
                    UTF8::stripos($line, $word);
                    UTF8::htmlspecialchars($line);
                }
            };
        };
    }

    $functions = [
        'clean()'                => static function (string $s): void { UTF8::clean($s); },
        'filter()'               => static function (string $s): void { UTF8::filter($s); },
        'html_encode()'          => static function (string $s): void { UTF8::html_encode($s); },
        'html_entity_decode()'   => static function (string $s): void { UTF8::html_entity_decode('<p class="text">' . $s . ' &ndash; &quot;Tom &amp; J&eacute;r&ocirc;me&quot; &#8364;&nbsp;20</p>'); },
        'is_utf8()'              => static function (string $s): void { UTF8::is_utf8($s); },
        'str_limit_after_word()' => static function (string $s): void { UTF8::str_limit_after_word($s, 160); },
        'str_split()'            => static function (string $s): void { UTF8::str_split($s); },
        'str_titleize()'         => static function (string $s): void { UTF8::str_titleize($s); },
        'str_to_words()'         => static function (string $s): void { UTF8::str_to_words($s); },
        'strlen()'               => static function (string $s): void { UTF8::strlen($s); },
        'strrev()'               => static function (string $s): void { UTF8::strrev($s); },
        'strtolower()'           => static function (string $s): void { UTF8::strtolower($s); },
        'strtoupper()'           => static function (string $s): void { UTF8::strtoupper($s); },
        'substr()'               => static function (string $s): void { UTF8::substr($s, 10, 160); },
        'to_ascii()'             => static function (string $s): void { UTF8::to_ascii($s); },
        'to_utf8()'              => static function (string $s): void { UTF8::to_utf8($s); },
        'ucwords()'              => static function (string $s): void { UTF8::ucwords($s); },
        'wordwrap()'             => static function (string $s): void { UTF8::wordwrap($s, 75, "\n", true); },
    ];
    foreach ($functions as $name => $function) {
        $cases["function: $name"] = static function () use ($function): callable {
            // 13 texts of 13 languages, about 500 characters each, as separate calls
            $texts = [];
            foreach (benchmark_texts() as $text) {
                $texts[] = \implode('', \array_slice(benchmark_chars($text), 0, 500));
            }

            return static function () use ($texts, $function): void {
                foreach ($texts as $text) {
                    $function($text);
                }
            };
        };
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
