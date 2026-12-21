# `chr()`/`ord()` without a UTF-8 cache, on real texts (2026-12-21)

The question of voku/portable-utf8#342: is the UTF-8 cache of `UTF8::chr()` and `UTF8::ord()` worth keeping?

- Base: `0efa3597` (master, bounded cache). Head: `086ea61a` (voku/portable-utf8#342, no UTF-8 cache).
- Source: [run 50903074369](https://github.com/voku/portable-utf8-benchmark/actions/runs/50903074369), nine PHP configurations, `regression/` at 3f302af.
- The earlier results on constructed input: [`2026-12-19-chr-ord-constructed-input.md`](2026-12-19-chr-ord-constructed-input.md).

**Result: no cache.**

- **Real use does not change.** The `request` and `function` cases do not call `chr()` or `ord()` per character. They need the same instructions (±0.0 % for requests) and the same time.
- **The functions that do call them** are on average 4 to 25 % faster in the first pass, which is what a web request pays. When the same input comes again, they are 6 to 18 % slower without the JIT and 8 % faster with it.
- **The largest cost** is 0.04 µs per character (Chinese text, `chr()`/`ord()` in a loop, same text again) and 0.13 µs per flag.
- **Memory:** up to 0.6 MB per process less in the extreme cases, 1 to 51 KB in the realistic ones.

## CPU instructions, first pass (a new request)

Change in percent, below 0: the pull request needs less.

| | 7.1 | 7.4 | 7.4 no intl | 8.0 | 8.2 | 8.4 | 8.4 no intl | 8.5 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| **request**, geometric mean | **+0.0** | **+0.0** | **+0.0** | **+0.0** | **+0.0** | **-0.0** | **+0.0** | **+0.0** |
| **function**, geometric mean | **+0.2** | **-0.2** | **-0.0** | **-0.3** | **+0.4** | **+0.0** | **-0.1** | **+0.0** |
| **chr/ord**, geometric mean | **-0.6** | **-4.3** | **-10.7** | **-1.6** | **+0.6** | **+2.4** | **-4.4** | **+3.3** |
| **extreme**, geometric mean | **-48.6** | **-54.7** | **-63.4** | **-51.4** | **-45.5** | **-43.4** | **-55.9** | **-42.1** |
| request: en | +0.0 | +0.0 | +0.0 | -0.0 | +0.0 | -0.0 | +0.0 | +0.0 |
| request: de | +0.0 | +0.0 | -0.0 | +0.0 | +0.0 | -0.0 | +0.0 | -0.0 |
| request: ru | -0.0 | +0.0 | -0.0 | +0.0 | +0.0 | -0.0 | +0.0 | -0.0 |
| request: ar | -0.0 | +0.0 | +0.0 | -0.0 | +0.0 | -0.0 | +0.0 | +0.0 |
| request: hi | -0.0 | +0.0 | +0.0 | +0.0 | -0.0 | -0.0 | +0.0 | +0.0 |
| request: zh | -0.0 | -0.0 | +0.0 | +0.0 | -0.0 | -0.0 | -0.0 | +0.0 |
| request: chat | +0.0 | -0.0 | +0.0 | +0.0 | +0.0 | -0.0 | -0.0 | -0.0 |
| chr/ord: ord(), each character of the text, de | -27.4 | -11.5 | -11.8 | -12.2 | -9.9 | -9.7 | -9.9 | -9.1 |
| chr/ord: chr(), each character of the text, de | -10.0 | -22.1 | -22.0 | -21.6 | -20.6 | -20.2 | -20.2 | -19.6 |
| chr/ord: ord(), each character of the text, ru | +9.8 | +11.8 | +8.7 | +13.1 | +12.3 | +12.9 | +10.7 | +14.0 |
| chr/ord: chr(), each character of the text, ru | +31.4 | +17.5 | +17.6 | +18.8 | +21.3 | +24.9 | +24.6 | +25.9 |
| chr/ord: ord(), each character of the text, zh | +1.6 | -4.9 | -40.6 | +1.8 | +3.8 | +5.4 | -27.1 | +7.0 |
| chr/ord: chr(), each character of the text, zh | +14.6 | -1.0 | -7.6 | +4.8 | +14.3 | +20.4 | +4.5 | +22.2 |
| chr/ord: to_utf8(), JSON escapes ("\u00fc"), ru | +7.3 | +5.4 | +5.4 | +5.5 | +5.8 | +6.6 | +6.6 | +6.9 |
| chr/ord: single_chr_html_encode(), each character of the text, ru | +5.2 | +5.6 | +4.1 | +6.3 | +5.7 | +5.8 | +4.8 | +6.2 |
| chr/ord: codepoints(array) and string(), ja | +17.9 | +8.3 | -12.1 | +13.0 | +17.0 | +19.8 | +0.5 | +21.5 |
| chr/ord: emoji_from_country_code(), a select box of 249 countries | +18.0 | +23.0 | +21.2 | +23.9 | +28.0 | +30.2 | +28.0 | +31.2 |
| chr/ord: range(), the Greek and Cyrillic alphabets | -48.4 | -54.5 | -55.7 | -49.7 | -48.0 | -46.2 | -50.6 | -45.4 |
| chr/ord: strpos() with a code point, each line of the texts | +4.2 | +3.2 | +3.2 | +5.6 | +7.0 | +8.9 | +8.8 | +8.9 |
| extreme: ord(), 20000 random characters | -34.2 | -42.5 | -71.3 | -36.6 | -34.4 | -32.8 | -62.4 | -31.8 |
| extreme: chr(), 20000 random code points | -32.0 | -43.3 | -48.9 | -37.8 | -32.2 | -28.2 | -42.8 | -27.1 |
| extreme: ord(), 20000 strings of random bytes | -75.7 | -77.0 | -75.9 | -76.8 | -70.2 | -69.8 | -68.7 | -68.4 |
| extreme: range(), 4096 CJK characters | -35.7 | -43.9 | -49.4 | -39.0 | -33.3 | -29.6 | -43.9 | -28.7 |

## CPU instructions, the same input again (a long-running worker, the best case for a cache)

Change in percent, below 0: the pull request needs less.

| | 7.1 | 7.4 | 7.4 no intl | 8.0 | 8.2 | 8.4 | 8.4 no intl | 8.5 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| **request**, geometric mean | **-0.0** | **+0.1** | **+0.1** | **+0.0** | **+0.1** | **-0.0** | **+0.2** | **+0.0** |
| **function**, geometric mean | **-0.2** | **-0.2** | **-0.3** | **+0.2** | **-0.7** | **-0.1** | **+0.1** | **-0.0** |
| **chr/ord**, geometric mean | **+20.7** | **+18.4** | **+18.6** | **+19.3** | **+21.2** | **+22.8** | **+22.7** | **+24.0** |
| **extreme**, geometric mean | **-3.3** | **-11.6** | **-27.8** | **-7.2** | **-2.0** | **+1.0** | **-17.9** | **+2.2** |
| request: en | -0.0 | -0.3 | +0.1 | -0.0 | +0.1 | +0.0 | +0.2 | -0.3 |
| request: de | -0.0 | -0.1 | +0.2 | -0.3 | +0.1 | +0.1 | +0.0 | +0.4 |
| request: ru | +0.0 | +0.1 | +0.1 | +0.2 | +0.1 | +0.3 | -0.3 | -0.2 |
| request: ar | +0.0 | +0.2 | +0.1 | +0.2 | -0.1 | +0.0 | +0.2 | -0.2 |
| request: hi | +0.0 | -0.0 | +0.1 | +0.0 | +0.1 | +0.2 | +0.1 | -0.1 |
| request: zh | +0.1 | +0.2 | -0.2 | +0.1 | -0.0 | -0.2 | +0.4 | -0.3 |
| request: chat | -0.1 | +0.6 | +0.1 | +0.0 | +0.1 | -0.5 | +0.7 | +0.8 |
| chr/ord: ord(), each character of the text, de | -24.0 | -9.2 | -9.3 | -10.1 | -8.0 | -7.6 | -7.7 | -7.1 |
| chr/ord: chr(), each character of the text, de | -7.4 | -20.0 | -20.0 | -19.7 | -18.6 | -18.2 | -18.0 | -17.8 |
| chr/ord: ord(), each character of the text, ru | +14.8 | +19.2 | +19.2 | +20.6 | +19.2 | +19.7 | +19.6 | +21.0 |
| chr/ord: chr(), each character of the text, ru | +35.3 | +21.0 | +21.0 | +22.0 | +24.2 | +28.0 | +27.8 | +28.8 |
| chr/ord: ord(), each character of the text, zh | +53.0 | +56.2 | +55.6 | +59.2 | +59.1 | +59.8 | +59.7 | +62.2 |
| chr/ord: chr(), each character of the text, zh | +88.0 | +67.3 | +67.5 | +70.1 | +83.1 | +90.0 | +90.6 | +91.0 |
| chr/ord: to_utf8(), JSON escapes ("\u00fc"), ru | +8.0 | +6.3 | +6.2 | +6.3 | +6.6 | +7.4 | +7.4 | +7.7 |
| chr/ord: single_chr_html_encode(), each character of the text, ru | +7.6 | +8.8 | +8.8 | +9.4 | +8.6 | +8.5 | +8.5 | +9.0 |
| chr/ord: codepoints(array) and string(), ja | +55.6 | +47.6 | +47.6 | +48.6 | +51.6 | +53.8 | +53.8 | +57.1 |
| chr/ord: emoji_from_country_code(), a select box of 249 countries | +22.9 | +29.8 | +29.8 | +30.8 | +34.3 | +36.9 | +36.5 | +38.1 |
| chr/ord: range(), the Greek and Cyrillic alphabets | +30.9 | +21.0 | +23.8 | +20.3 | +23.1 | +25.4 | +23.8 | +29.1 |
| chr/ord: strpos() with a code point, each line of the texts | +4.3 | +3.3 | +3.3 | +5.9 | +7.1 | +8.8 | +8.8 | +9.1 |
| extreme: ord(), 20000 random characters | -33.2 | -41.3 | -71.0 | -35.1 | -32.9 | -31.2 | -61.9 | -30.2 |
| extreme: chr(), 20000 random code points | -31.9 | -43.2 | -48.8 | -37.7 | -32.0 | -28.0 | -42.6 | -26.9 |
| extreme: ord(), 20000 strings of random bytes | +11.2 | +19.3 | +19.3 | +19.8 | +22.1 | +22.7 | +22.7 | +23.9 |
| extreme: range(), 4096 CJK characters | +73.1 | +53.8 | +53.2 | +53.5 | +65.7 | +71.1 | +69.5 | +72.7 |

## Time, first pass

Change in percent, below 0: the pull request needs less.

| | 7.1 | 7.4 | 7.4 no intl | 8.0 | 8.2 | 8.4 | 8.4 no intl | 8.4 JIT | 8.5 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| **request**, geometric mean | **-0.7** | **-0.3** | **-0.6** | **-0.2** | **+0.2** | **+0.7** | **+0.3** | **+0.5** | **+0.2** |
| **function**, geometric mean | **+0.9** | **+0.5** | **+0.2** | **+1.1** | **-0.6** | **-1.2** | **-0.2** | **-0.5** | **+0.3** |
| **chr/ord**, geometric mean | **-8.3** | **-13.6** | **-21.6** | **-12.4** | **-12.7** | **-10.7** | **-19.4** | **-24.6** | **-3.6** |
| **extreme**, geometric mean | **-56.1** | **-65.4** | **-71.0** | **-64.3** | **-60.0** | **-56.0** | **-65.6** | **-53.8** | **-50.8** |

## Time, the same input again

Change in percent, below 0: the pull request needs less.

| | 7.1 | 7.4 | 7.4 no intl | 8.0 | 8.2 | 8.4 | 8.4 no intl | 8.4 JIT | 8.5 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| **request**, geometric mean | **-0.0** | **+0.0** | **-0.0** | **-0.0** | **+0.2** | **-0.2** | **-0.1** | **+0.6** | **-0.1** |
| **function**, geometric mean | **-0.4** | **+0.1** | **-0.1** | **+0.2** | **-0.1** | **-0.1** | **+0.1** | **-0.1** | **+0.1** |
| **chr/ord**, geometric mean | **+13.6** | **+6.9** | **+5.7** | **+9.1** | **+8.6** | **+8.0** | **+6.3** | **-8.0** | **+17.6** |
| **extreme**, geometric mean | **-14.3** | **-22.5** | **-37.6** | **-21.4** | **-18.4** | **-13.1** | **-32.7** | **-32.4** | **-6.2** |

## Memory that stays in the process, KB (PHP 8.5)

| case | base | pull request |
| --- | ---: | ---: |
| chr/ord: ord(), each character of the text, de | 9 | 0 |
| chr/ord: chr(), each character of the text, de | 9 | 0 |
| chr/ord: ord(), each character of the text, ru | 3 | 0 |
| chr/ord: chr(), each character of the text, ru | 5 | 0 |
| chr/ord: ord(), each character of the text, zh | 21 | 0 |
| chr/ord: chr(), each character of the text, zh | 30 | 0 |
| chr/ord: to_utf8(), JSON escapes ("\u00fc"), ru | 5 | 0 |
| chr/ord: single_chr_html_encode(), each character of the text, ru | 3 | 0 |
| chr/ord: codepoints(array) and string(), ja | 51 | 0 |
| chr/ord: emoji_from_country_code(), a select box of 249 countries | 5 | 0 |
| chr/ord: range(), the Greek and Cyrillic alphabets | 12 | 0 |
| chr/ord: strpos() with a code point, each line of the texts | 1 | 0 |
| extreme: ord(), 20000 random characters | 321 | 0 |
| extreme: chr(), 20000 random code points | 456 | 0 |
| extreme: ord(), 20000 strings of random bytes | 641 | 0 |
| extreme: range(), 4096 CJK characters | 289 | 0 |
