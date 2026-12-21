# The texts

Real text in 12 languages and a short chat. `en` to `ko` are the first 30 paragraphs (preamble and first articles) of the Universal Declaration of Human Rights, one paragraph per line, taken from the npm package [`udhr`](https://github.com/wooorm/udhr) 6.0.0 (MIT, from the "UDHR in Unicode" project). `chat.txt` was written for this benchmark.

| file | characters | non-ASCII | distinct characters |
| --- | ---: | ---: | ---: |
| `ar.txt` | 2654 | 81 % | 52 |
| `chat.txt` | 920 | 7 % | 112 |
| `de.txt` | 3995 | 1 % | 66 |
| `el.txt` | 4232 | 83 % | 66 |
| `en.txt` | 3593 | 0 % | 56 |
| `fr.txt` | 4067 | 4 % | 56 |
| `hi.txt` | 3466 | 80 % | 74 |
| `ja.txt` | 1401 | 98 % | 301 |
| `ko.txt` | 1556 | 71 % | 234 |
| `pl.txt` | 3793 | 6 % | 69 |
| `ru.txt` | 3877 | 84 % | 62 |
| `vi.txt` | 4274 | 28 % | 61 |
| `zh.txt` | 964 | 94 % | 289 |

These numbers decide what a cache or a fast path for ASCII is worth, so do not replace the texts by a constructed string. The former input of the `chr()`/`ord()` benchmark was one sentence in six scripts, repeated 40 times: 56 % non-ASCII, but only 70 distinct characters. No real text looks like that, and it favoured a cache.
