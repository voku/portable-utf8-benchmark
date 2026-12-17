# Composer install baselines: `--prefer-dist` and `--prefer-source` (2026-12-17)

Reproducible consumer installs for voku/portable-utf8#270 (S0) and the 7.0.0 release check (voku/portable-utf8#275).
No tag, no release.

> **Update:** 7.0.0 and portable-ascii 3.0.0 are released. The three candidate projects below are replaced by
> `7.0.0` and `7.0.0-replaced`, locked to the tags: see [the release installs](2026-12-17-7.0.0-release-install.md).
> The commands and lockfiles of the candidate projects are in the git history (commit 504f4a5).

## Projects and lockfiles

Each project is a `composer.json` and a committed `composer.lock` under [`footprint/projects/`](../footprint/projects),
locked with `composer update --no-dev` (Composer 2.8.12, PHP 8.3.6):

| project | voku/portable-utf8 | voku/portable-ascii | data packages |
|---|---|---|---|
| `6.1.2` | 6.1.2 (latest tag) | 2.1.1 | - |
| `7.0.0-candidate` | `master` dbac4f3 | 2.1.1 | portable-utf8-emoji-data 1.1.0 |
| `7.0.0-candidate-ascii-3` | `master` dbac4f3 | `master` 0fa1983 as 3.0.0 | emoji-data 1.1.0, portable-ascii-mapping-data 1.0.0 |
| `7.0.0-candidate-ascii-3-replaced` | `master` dbac4f3 | `master` 0fa1983 as 3.0.0 | both `replace`d with `*` |

All four lock the same Symfony polyfills: iconv v1.43.0, intl-grapheme v1.44.1, intl-normalizer v1.43.0,
mbstring v1.44.1 and php72 v1.31.0 (an empty metapackage, nothing installed). These polyfill versions need
PHP >= 7.2, so the lockfiles install on PHP 7.2 and later; portable-utf8 itself still allows PHP 7.1, for which
Composer would resolve older polyfills. PHP 7.1 is not covered here.

portable-ascii 3.0.0 is not tagged and its `master` has no branch alias, so the two `ascii-3` projects alias the
commit inline (`dev-master#0fa1983… as 3.0.0`). Once 7.0.0 and 3.0.0 are tagged, the candidate projects should
require the tags and be locked again.

```bash
footprint/install.sh 7.0.0-candidate dist   /tmp/fp/candidate-dist
footprint/install.sh 7.0.0-candidate source /tmp/fp/candidate-source
php footprint/measure.php /tmp/fp/candidate-dist
php footprint/measure.php /tmp/fp/candidate-source --as-installed
php footprint/smoke.php   /tmp/fp/candidate-source
```

## Environment

PHP 8.3.6 (NTS, CLI), Linux x86_64, Composer 2.8.12, git 2.43.0. In this sandbox only the dist zips of
voku/portable-utf8, voku/portable-ascii and voku/portable-utf8-emoji-data could be downloaded. For the Symfony
polyfills and voku/portable-ascii-mapping-data, `--prefer-dist` fell back to a git clone ("Could not authenticate
against github.com"). `measure.php` therefore measures those clones as `git archive` of the locked commit, which is
what a GitHub dist zip contains. The dist numbers below are the dist contents, not what this sandbox downloaded.

## Installed footprint

"packages" is the sum of the package directories. "vendor dir" also counts Composer's autoloader and metadata
(`vendor/autoload.php`, `vendor/composer/`: 13 files, about 67–73 KB). "allocated" is 4 KiB blocks per file, as on
ext4. "zip" is a deflate zip of the files.

### `--prefer-dist` (`measure.php`)

| project | packages | files | bytes | allocated | zip | vendor dir bytes | vendor dir zip |
|---|---|---|---|---|---|---|---|
| 6.1.2 | 6 | 313 | 3,475,168 | 4,075,520 | 897,255 | 3,542,318 | 925,368 |
| 7.0.0 candidate | 7 | 316 | 3,450,786 | 4,063,232 | 911,486 | 3,521,000 | 940,280 |
| 7.0.0 candidate + ascii 3 | 8 | 323 | 3,539,928 | 4,222,976 | 938,862 | 3,612,965 | 973,251 |
| 7.0.0 candidate + ascii 3, data replaced | 6 | 117 | 2,865,940 | 3,043,328 | 758,112 | 2,933,810 | 778,497 |

voku/portable-utf8 on its own: 6.1.2 has 19 files, 925,827 bytes and a 163,894-byte zip. The candidate has 12 files,
557,183 bytes and a 106,568-byte zip, plus 344,262 bytes in portable-utf8-emoji-data. The 6.1.2 row matches
the 2026-12-16 measurement exactly. The candidate rows differ slightly from 2026-12-16 because `master` moved from
5a1ee55 to dbac4f3.

### `--prefer-source` (`measure.php --as-installed`)

Every package is a full git clone: the whole history in `.git` and the paths that `.gitattributes` export-ignores
(`tests/`, `build/`, …).

| project | packages | files | bytes | allocated | zip | vendor dir bytes | vendor dir zip |
|---|---|---|---|---|---|---|---|
| 6.1.2 | 6 | 652 | 32,553,083 | 34,144,256 | 17,634,259 | 32,620,237 | 17,677,671 |
| 7.0.0 candidate | 7 | 711 | 33,233,951 | 34,992,128 | 17,920,287 | 33,304,171 | 17,967,364 |
| 7.0.0 candidate + ascii 3 | 8 | 777 | 33,867,070 | 35,864,576 | 18,289,235 | 33,940,113 | 18,345,251 |
| 7.0.0 candidate + ascii 3, data replaced | 6 | 494 | 32,481,283 | 33,730,560 | 17,632,316 | 32,549,157 | 17,669,486 |

A source install is about 9–11 times the size of a dist install. voku/portable-utf8 alone accounts for about 26 MB
of it:

| voku/portable-utf8, source install | commits | `.git` | `tests/` | `build/` | everything else |
|---|---|---|---|---|---|
| 6.1.2 | 1,561 | 11,090,046 | 13,997,553 (95 files) | 9,807 | 962,432 (41 files) |
| 7.0.0 candidate | 1,666 | 11,091,199 | 14,057,759 (107 files) | 38,195 | 827,544 (38 files) |

Shrinking the mapping data changes little in a source install. The git history and the test fixtures dominate it,
and neither reaches a dist install.

## Smoke test

`footprint/smoke.php` loads the install's autoloader and checks 15 calls against the results of 6.1.2: `strlen`,
`clean`, `strtolower`, `str_titleize`, `fix_utf8`, `chr`, `ord`, `strpos`, `utf8_decode`, `normalize_msword`,
`UTF8::to_ascii`, `ASCII::to_ascii(…, 'de')`, `ASCII::to_slugify`, `emoji_encode` and `emoji_decode`. A call that
needs a package the project replaces is printed but not compared.

All 8 installs (4 projects × dist/source) passed with 0 of 15 checks failed in all 4 configurations:

| PHP | extensions | result |
|---|---|---|
| 8.3.6 | mbstring, iconv, intl | 8 of 8 OK |
| 8.3.6 `-n` | none of mbstring, iconv, intl, ctype (polyfills only) | 8 of 8 OK |
| 7.4.33 (Docker) | mbstring, iconv, no intl | 8 of 8 OK |
| 8.5.13 (Docker) | mbstring, iconv, no intl | 8 of 8 OK |

In the `replaced` project:

- `emoji_encode()` and `emoji_decode()` throw `RuntimeException: UTF8::emoji_encode() and UTF8::emoji_decode() need
  the package "voku/portable-utf8-emoji-data".`
- `to_ascii('… 日本語')` gives a different transliteration for CJK, depending on the extensions:
  - with intl: `ri ben yu`;
  - without intl: `???`;
  - with the mapping data: `Ri Ben Yu `.
- The Latin, Greek and Cyrillic checks give the same results as with the data.
