<?php

declare(strict_types=1);

/**
 * Benchmark cases for versions/run.php: name => [UTF8 method, arguments].
 *
 * Inputs: a = short ASCII, u = short UTF-8, A/U = ~2 KB of them, h/H = HTML, b/B = invalid UTF-8, M = mojibake,
 * W = Windows-1252, e/E = emoji. Methods that a version does not have are reported as missing.
 *
 * @return array<string, array{0: string, 1: array<int, mixed>}>
 */
$ascii = 'The quick brown fox jumps over the lazy dog. ';
$utf8 = 'Iñtërnâtiônàlizætiøn – Κόσμε – Привет мир – 日本語のテキスト ';
$emoji = 'Hello 😀 world 👍🏼 family 👨‍👩‍👧 flag 🇩🇪 ';
$longA = str_repeat($ascii, 50);           // ~2.2 KB
$longU = str_repeat($utf8, 30);            // ~2.4 KB
$longE = str_repeat($emoji, 40);
$html = '<p class="x">Iñtërnâtiônàlizætiøn &amp; &lt;b&gt; &eacute; &#8364;</p> ';
$longH = str_repeat($html, 40);
$broken = "Iñtërnâtiôn\xA0\xE9àliz\xC3\x28ætiøn\xF0\x28\x8C\x28 ";
$longB = str_repeat($broken, 60);
$moji = str_repeat('FÃ©dÃ©ration Camerounaise de Football TÃœV ', 40);
$w1252 = str_repeat("Caf\xE9 \x93quoted\x94 \x80 ", 40);

$c = [];
$add = function ($name, $method, array $args) use (&$c) { $c[$name] = [$method, $args]; };
foreach (['a' => $ascii, 'u' => $utf8, 'A' => $longA, 'U' => $longU] as $k => $s) {
    $add("strlen/$k", 'strlen', [$s]);
    $add("substr/$k", 'substr', [$s, 3, 20]);
    $add("strpos/$k", 'strpos', [$s, 'lazy']);
    $add("stripos/$k", 'stripos', [$s, 'LAZY']);
    $add("strrpos/$k", 'strrpos', [$s, 'o']);
    $add("strripos/$k", 'strripos', [$s, 'O']);
    $add("strtolower/$k", 'strtolower', [$s]);
    $add("strtoupper/$k", 'strtoupper', [$s]);
    $add("ucfirst/$k", 'ucfirst', [$s]);
    $add("ucwords/$k", 'ucwords', [$s]);
    $add("lcfirst/$k", 'lcfirst', [$s]);
    $add("titlecase/$k", 'titlecase', [$s]);
    $add("strtocasefold/$k", 'strtocasefold', [$s]);
    $add("str_split/$k", 'str_split', [$s]);
    $add("chars/$k", 'chars', [$s]);
    $add("is_utf8/$k", 'is_utf8', [$s]);
    $add("is_ascii/$k", 'is_ascii', [$s]);
    $add("clean/$k", 'clean', [$s]);
    $add("cleanup/$k", 'cleanup', [$s]);
    $add("to_utf8/$k", 'to_utf8', [$s]);
    $add("fix_utf8/$k", 'fix_utf8', [$s]);
    $add("to_ascii/$k", 'to_ascii', [$s]);
    $add("trim/$k", 'trim', ["  $s  "]);
    $add("ltrim/$k", 'ltrim', ["  $s"]);
    $add("rtrim/$k", 'rtrim', ["$s  "]);
    $add("strrev/$k", 'strrev', [$s]);
    $add("str_pad/$k", 'str_pad', [$s, 2 * strlen($s), '·']);
    $add("wordwrap/$k", 'wordwrap', [$s, 20, "\n", true]);
    $add("str_word_count/$k", 'str_word_count', [$s]);
    $add("str_to_words/$k", 'str_to_words', [$s]);
    $add("strwidth/$k", 'strwidth', [$s]);
    $add("substr_count/$k", 'substr_count', [$s, 'o']);
    $add("str_limit/$k", 'str_limit', [$s, 30]);
    $add("str_limit_after_word/$k", 'str_limit_after_word', [$s, 30]);
    $add("str_truncate_safe/$k", 'str_truncate_safe', [$s, 30, '…']);
    $add("words_limit/$k", 'words_limit', [$s, 5]);
    $add("normalize_whitespace/$k", 'normalize_whitespace', [$s]);
    $add("remove_invisible_characters/$k", 'remove_invisible_characters', [$s]);
    $add("str_slice/$k", 'str_slice', [$s, 2, 12]);
    $add("str_camelize/$k", 'str_camelize', [$s]);
    $add("str_snakeize/$k", 'str_snakeize', [$s]);
    $add("str_dasherize/$k", 'str_dasherize', [$s]);
    $add("str_titleize/$k", 'str_titleize', [$s]);
    $add("str_humanize/$k", 'str_humanize', [$s]);
    $add("swapCase/$k", 'swapCase', [$s]);
    $add("count_chars/$k", 'count_chars', [$s]);
    $add("codepoints/$k", 'codepoints', [$s]);
    $add("htmlentities/$k", 'htmlentities', [$s]);
    $add("htmlspecialchars/$k", 'htmlspecialchars', [$s]);
    $add("html_encode/$k", 'html_encode', [$s]);
    $add("utf8_decode/$k", 'utf8_decode', [$s]);
    $add("to_iso8859/$k", 'to_iso8859', [$s]);
    $add("encode_latin1/$k", 'encode', ['ISO-8859-1', $s]);
    $add("max_chr_width/$k", 'max_chr_width', [$s]);
    $add("chr_size_list/$k", 'chr_size_list', [$s]);
    $add("is_binary/$k", 'is_binary', [$s]);
    $add("is_utf16/$k", 'is_utf16', [$s]);
    $add("is_utf32/$k", 'is_utf32', [$s]);
    $add("str_detect_encoding/$k", 'str_detect_encoding', [$s]);
    $add("strip_tags/$k", 'strip_tags', [$s]);
    $add("remove_bom/$k", 'remove_bom', ["\xEF\xBB\xBF" . $s]);
    $add("replace_diamond_question_mark/$k", 'replace_diamond_question_mark', [$s, '']);
    $add("str_replace_first/$k", 'str_replace_first', ['o', '0', $s]);
    $add("str_replace_last/$k", 'str_replace_last', ['o', '0', $s]);
    $add("str_ireplace/$k", 'str_ireplace', ['O', '0', $s]);
    $add("str_contains/$k", 'str_contains', [$s, 'dog']);
    $add("str_starts_with/$k", 'str_starts_with', [$s, 'The']);
    $add("str_istarts_with/$k", 'str_istarts_with', [$s, 'the']);
    $add("str_iends_with/$k", 'str_iends_with', [$s, 'DOG. ']);
    $add("strcasecmp/$k", 'strcasecmp', [$s, strtoupper($s)]);
    $add("strnatcasecmp/$k", 'strnatcasecmp', [$s, strtoupper($s)]);
    $add("str_longest_common_prefix/$k", 'str_longest_common_prefix', [$s, $s . 'x']);
    $add("str_longest_common_suffix/$k", 'str_longest_common_suffix', [$s, 'x' . $s]);
    $add("access/$k", 'access', [$s, 10]);
    $add("first_char/$k", 'first_char', [$s, 3]);
    $add("str_last_char/$k", 'str_last_char', [$s, 3]);
    $add("strstr/$k", 'strstr', [$s, 'o']);
    $add("stristr/$k", 'stristr', [$s, 'O']);
    $add("strrchr/$k", 'strrchr', [$s, 'o']);
    $add("str_sort/$k", 'str_sort', [$s]);
    $add("str_obfuscate/$k", 'str_obfuscate', [$s, 0.0]);
    $add("is_html/$k", 'is_html', [$s]);
    $add("remove_html/$k", 'remove_html', [$s]);
    $add("str_capitalize_name/$k", 'str_capitalize_name', [$s]);
    $add("to_filename/$k", 'to_filename', [$s]);
    $add("css_identifier/$k", 'css_identifier', [$s]);
    $add("collapse_whitespace/$k", 'collapse_whitespace', [$s]);
    $add("strip_whitespace/$k", 'strip_whitespace', [$s]);
    $add("is_alpha/$k", 'is_alpha', [$s]);
    $add("is_printable/$k", 'is_printable', [$s]);
    $add("is_punctuation/$k", 'is_punctuation', [$s]);
    $add("has_lowercase/$k", 'has_lowercase', [$s]);
    $add("is_lowercase/$k", 'is_lowercase', [$s]);
    $add("str_pad_both/$k", 'str_pad_both', [$s, 2 * strlen($s)]);
    $add("substr_replace/$k", 'substr_replace', [$s, 'XX', 3, 5]);
    $add("strcspn/$k", 'strcspn', [$s, 'z']);
    $add("strspn/$k", 'strspn', [$s, 'TheIñ']);
    $add("chunk_split/$k", 'chunk_split', [$s, 10]);
    $add("ucwords_exc/$k", 'ucwords', [$s, ['the']]);
    $add("str_insert/$k", 'str_insert', [$s, 'X', 5]);
    $add("between/$k", 'between', [$s, 'q', 'z']);
    $add("str_to_lines/$k", 'str_to_lines', [$s]);
    $add("str_split_pattern/$k", 'str_split_pattern', [$s, '\s']);
    $add("rawurldecode/$k", 'rawurldecode', [$s]);
    $add("urldecode/$k", 'urldecode', [$s]);
    $add("html_entity_decode/$k", 'html_entity_decode', [$s]);
    $add("extract_text/$k", 'extract_text', [$s, 'fox']);
    $add("replace_invalid_utf8/$k", 'replace_invalid_utf8', [$s]);
}
foreach (['h' => $html, 'H' => $longH] as $k => $s) {
    $add("html_entity_decode/$k", 'html_entity_decode', [$s]);
    $add("to_utf8_html/$k", 'to_utf8', [$s, true]);
    $add("strip_tags/$k", 'strip_tags', [$s]);
    $add("is_html/$k", 'is_html', [$s]);
    $add("html_escape/$k", 'html_escape', [$s]);
    $add("remove_html/$k", 'remove_html', [$s]);
    $add("html_stripe_empty_tags/$k", 'html_stripe_empty_tags', [$s]);
    $add("rawurldecode/$k", 'rawurldecode', [rawurlencode($s)]);
    $add("urldecode/$k", 'urldecode', [urlencode($s)]);
}
foreach (['b' => $broken, 'B' => $longB, 'M' => $moji, 'W' => $w1252] as $k => $s) {
    $add("clean/$k", 'clean', [$s]);
    $add("clean_all/$k", 'clean', [$s, true, true, true]);
    $add("cleanup/$k", 'cleanup', [$s]);
    $add("to_utf8/$k", 'to_utf8', [$s]);
    $add("fix_utf8/$k", 'fix_utf8', [$s]);
    $add("fix_simple_utf8/$k", 'fix_simple_utf8', [$s]);
    $add("is_utf8/$k", 'is_utf8', [$s]);
    $add("replace_diamond_question_mark/$k", 'replace_diamond_question_mark', [$s, '?']);
    $add("strlen_clean/$k", 'strlen', [$s, 'UTF-8', true]);
    $add("utf8_encode/$k", 'utf8_encode', [$s]);
    $add("to_iso8859/$k", 'to_iso8859', [$s]);
    $add("encode/$k", 'encode', ['UTF-8', $s]);
    $add("str_detect_encoding/$k", 'str_detect_encoding', [$s]);
    $add("replace_invalid_utf8/$k", 'replace_invalid_utf8', [$s]);
    $add("is_binary/$k", 'is_binary', [$s]);
}
foreach (['e' => $emoji, 'E' => $longE] as $k => $s) {
    $add("emoji_encode/$k", 'emoji_encode', [$s]);
    $add("emoji_encode_rev/$k", 'emoji_encode', [$s, true]);
    $add("emoji_decode/$k", 'emoji_decode', [':grinning_face:' . $s]);
    $add("strrev/$k", 'strrev', [$s]);
    $add("strlen/$k", 'strlen', [$s]);
    $add("str_split/$k", 'str_split', [$s]);
    $add("is_html/$k", 'is_html', [$s]);
    $add("strwidth/$k", 'strwidth', [$s]);
    $add("to_ascii/$k", 'to_ascii', [$s]);
}
try {
    $add('emoji_decode_rev/E', 'emoji_decode', [\voku\helper\UTF8::emoji_encode($longE, true), true]);
} catch (\Throwable $e) {
    // e.g. without the emoji data
}
foreach ([65, 228, 8364, 128512] as $cp) {
    $add("chr/$cp", 'chr', [$cp]);
    $add("ord/$cp", 'ord', [mb_chr($cp, 'UTF-8')]);
    $add("chr_to_decimal/$cp", 'chr_to_decimal', [mb_chr($cp, 'UTF-8')]);
    $add("int_to_hex/$cp", 'int_to_hex', [$cp]);
    $add("single_chr_html_encode/$cp", 'single_chr_html_encode', [mb_chr($cp, 'UTF-8')]);
    $add("getCharDirection/$cp", 'getCharDirection', [mb_chr($cp, 'UTF-8')]);
}
$add('chr/latin1-enc', 'chr', [233, 'ISO-8859-1']);
$add('ord/latin1-enc', 'ord', ["\xE9", 'ISO-8859-1']);
$add('hex_to_chr', 'hex_to_chr', ['U+00e9']);
$add('decimal_to_chr', 'decimal_to_chr', [233]);
$add('string', 'string', [[0x49, 0xF1, 0x74]]);
$add('range', 'range', ['a', 'z']);
$add('range_u', 'range', ['α', 'ω']);
$add('normalize_encoding', 'normalize_encoding', ['latin1']);
$add('normalize_encoding2', 'normalize_encoding', ['WINDOWS-1252']);
$add('normalize_encoding3', 'normalize_encoding', ['utf8']);
$add('emoji_from_country_code', 'emoji_from_country_code', ['DE']);
$add('is_json', 'is_json', ['{"a":"Iñtër","b":[1,2,3]}']);
$add('json_decode', 'json_decode', ['{"a":"Iñtër","b":[1,2,3]}', true]);
$add('is_base64', 'is_base64', [base64_encode($utf8)]);
$add('is_serialized', 'is_serialized', [serialize([$utf8])]);
$add('is_url', 'is_url', ['https://example.com/a?b=c']);
$add('to_boolean', 'to_boolean', ['yes']);
$add('to_int', 'to_int', ['42']);
$add('filter', 'filter', [$utf8]);
$add('filter_var', 'filter_var', [$utf8]);
$add('whitespace_table', 'whitespace_table', []);
$add('ws', 'ws', []);
$add('str_titleize_for_humans', 'str_titleize_for_humans', ['the quick brown fox and the lazy dog']);
$add('levenshtein', 'levenshtein', ['kitten Iñtër', 'sitting Iñtër']);
$add('str_longest_common_substring', 'str_longest_common_substring', [$utf8, 'xx' . $utf8 . 'yy']);
$add('str_truncate', 'str_truncate', [$utf8, 20, '…']);
$add('strncasecmp', 'strncasecmp', [$utf8, mb_strtoupper($utf8), 10]);
$add('substr_compare', 'substr_compare', [$utf8, 'tër', 3, 3]);
$add('strtolower_lang_tr', 'strtolower', ['İSTANBUL', 'UTF-8', false, 'tr']);
$add('strtoupper_lang_tr', 'strtoupper', ['istanbul', 'UTF-8', false, 'tr']);
$add('ucfirst_keep', 'ucfirst', ['ǆungla', 'UTF-8', false, null, true]);
$add('to_ascii_strict', 'to_ascii', [$utf8, '?', true]);
$add('to_ascii_long_strict', 'to_ascii', [$longU, '?', true]);
$add('get_file_type', 'get_file_type', ["\x89PNG\r\n\x1a\n" . str_repeat("\0", 20)]);
$add('decode_mimeheader', 'decode_mimeheader', ['=?UTF-8?B?SW7DsXTDq3I=?=']);
$add('str_to_binary', 'str_to_binary', ['Iñtër']);
$add('binary_to_str', 'binary_to_str', ['0100100111000011101100010111010011000011101010110111001']);
$add('str_offset_get', 'str_offset_get', [$utf8, 5]);
$add('getUrlParamFromArray', 'getUrlParamFromArray', ['a[b]', ['a' => ['b' => 1]]]);
$add('getSupportInfo', 'getSupportInfo', ['mbstring']);
$add('callback', 'callback', ['strtoupper', $utf8]);
$add('chr_map', 'chr_map', ['strtoupper', $utf8]);
$add('str_word_count_fmt1', 'str_word_count', [$longU, 1]);
$add('strtr', 'strtr', [$longU, 'ñë', 'ne']);
$add('str_pad_left', 'str_pad_left', [$utf8, 100, '·']);
$add('str_split_len3', 'str_split', [$longU, 3]);
$add('substr_neg', 'substr', [$longU, -20]);
$add('substr_count_simple_ci', 'substr_count_simple', [$longU, 'ПРИВЕТ', false]);
$add('str_contains_any_ci', 'str_contains_any', [$longU, ['ПРИВЕТ', 'zzz'], false]);
$add('remove_duplicates', 'remove_duplicates', ['a  b   c    d']);
$add('normalize_line_ending', 'normalize_line_ending', [str_repeat("a\r\nb\rc\n", 100)]);
$add('normalize_msword', 'normalize_msword', [str_repeat('«foo» „bar“ ‘baz’ … — ', 50)]);
$add('tabs_to_spaces', 'tabs_to_spaces', [str_repeat("\ta\tb", 50)]);
$add('wordwrap_per_line', 'wordwrap_per_line', [$longU, 40]);
$add('str_obfuscate_half', 'str_obfuscate', [$utf8, 0.5]); // random output
return $c;
