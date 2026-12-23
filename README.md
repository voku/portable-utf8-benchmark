# portable-utf8-benchmark

Benchmarks and measurements for [voku/portable-utf8](https://github.com/voku/portable-utf8).

## `run_benchmarks.php`: portable-utf8 vs. patchwork/utf8

```bash
composer install
composer bench        # table
composer bench:json   # build/benchmark-results.json (CI uploads it)
```

## `versions/`: two versions of portable-utf8, method by method

`versions/compare-versions.sh` installs two versions (a Composer constraint, or a path to a checkout) and runs
every case of `versions/cases.php` (about 600 calls of public `UTF8` methods: short/long ASCII, UTF-8, HTML,
invalid UTF-8, mojibake, Windows-1252, emoji) with both, in alternating rounds, in three PHP configurations:

- `full`: ctype, fileinfo, iconv, intl, mbstring
- `without-mbstring`: ctype, fileinfo, iconv, intl (the mbstring polyfill)
- `polyfills-only`: ctype, fileinfo (the mbstring, iconv and intl polyfills)

```bash
versions/compare-versions.sh 6.1.2 ../portable-utf8        # 3 rounds, results in build/versions/<config>.txt
versions/compare-versions.sh 6.1.2 ../portable-utf8 5 /tmp/cmp
```

Per case and version, `versions/run.php` keeps the fastest of 7 samples (each at least 5 ms), the first call, an
md5 of the result and the number of warnings; `versions/merge.php` keeps the fastest round, and
`versions/compare.php` lists the cases that are slower or faster by a factor (default 1.3), the geometric mean, and
every case whose result or number of warnings differs. A call that takes longer than 0.2 s is measured once.

Each run installs both projects afresh and merges only its own rounds. A configuration whose loaded extensions do not
match its list above (e.g. `full` on a PHP without intl) is skipped with a message instead of being measured with a
polyfill. `run.php`, `merge.php` and `compare.php` exit with an error for a result file that cannot be read, parsed or
written; `compare.php` also lists the cases that only one version has.

Shared CI runners and cloud machines are noisy: a single round of the same version against itself showed
differences of up to ±50% for calls under 1 µs. Compare the fastest of several rounds, and treat differences
below about 1.3x for sub-microsecond calls as noise.

## `regression/`: a change of portable-utf8 on real texts

What a change costs in real use: the base and the head of a pull request on real texts in 12 languages, as CPU
instructions (callgrind, independent of the load of the machine) and time. Pull requests of voku/portable-utf8 run
it through [`regression/action.yml`](regression/action.yml); the workflow "Regression benchmark" here runs it by
hand on nine PHP configurations. See [`regression/README.md`](regression/README.md).

```bash
php regression/run.php ../utf8-base ../portable-utf8 --callgrind
```

## `consumers/`: what a change costs in the packages that use it

[voku/stringy](https://github.com/voku/Stringy) and
[voku/transliterator-polyfill](https://github.com/voku/transliterator-polyfill) leave their work to portable-utf8 and
portable-ascii. `consumers/install.sh` installs both with a version or a checkout of each package, and
`regression/run.php` compares two such directories on `consumers/cases.php`: 26 cases of Stringy methods on short
strings, in all languages and again in ISO-8859-1, and 7 transliterators.

```bash
consumers/install.sh build/consumers/base                  # the newest releases
consumers/install.sh build/consumers/head portable-utf8=../portable-utf8 portable-ascii=../portable-ascii
php regression/run.php build/consumers/base build/consumers/head --cases=consumers/cases.php --callgrind --repeat=0
```

A path is a symlink to the checkout, so the next run measures what you changed. With `stringy=../Stringy` or
`transliterator-polyfill=../transliterator-polyfill`, it compares their changes, too. The first pass of
`Any-Latin` compiles the rules of ICU and takes some minutes with callgrind; `--filter='^stringy'` leaves it out.

## `footprint/`: what Composer installs

```bash
footprint/install.sh <project> <dist|source> <target-dir>  # composer install --no-dev of a committed lockfile
php footprint/measure.php <project-dir> [--as-installed]   # per package and vendor dir: files, bytes, allocated bytes (4 KiB blocks), zip size
php footprint/smoke.php <project-dir>                      # autoload + 15 calls checked against the results of 6.1.2
php footprint/coldstart.php <project-dir>                  # new PHP process per run: autoloader + first and second call
```

`footprint/projects/` holds consumer projects with a committed `composer.lock` each (6.1.2, 7.0.0 with
portable-ascii 3.0.0, and the same with the data packages `replace`d). `install.sh` copies one
of them to `<target-dir>` and installs it with `--prefer-dist` or `--prefer-source`.

The scripts read the project's `vendor-dir` from its `composer.json` (default `vendor`).

- `coldstart.php` reports a call that throws (e.g. `emoji_encode()` without the emoji data) as failed, not as a
  timing.
- `smoke.php` prints the result of a call that needs a package the project replaces, but does not compare it. Any
  other wrong result or exception makes it exit with 1.
- `measure.php` measures a package that Composer installed from source (a git clone) as `git archive` of the
  installed commit, which is what a GitHub dist zip contains (without the `export-ignore` paths). With
  `--as-installed` it measures every package as it is on disk, `.git` and test files included: use that for a
  `--prefer-source` install.

## `micro/`: single code paths

```bash
php micro/ord-table-vs-ord.php [rounds=7] [pairs=500000]
```

`ord-table-vs-ord.php` compares the byte-table lookup of portable-utf8 6.x (`self::$ORD[$byte]`, from
`data/ord.php`) with PHP's `\ord()` (7.0.0, voku/portable-utf8#271) in the two-byte decode step of `utf8_decode()`.
It needs no Composer install. With `-d opcache.enable_cli=1 -d opcache.opt_debug_level=0x10000` PHP also prints
the opcodes of both loops.

`function-size.php` prints lines of code, decision points and static variables of functions in several versions of a
file, to compare the complexity of two implementations:

```bash
php micro/function-size.php chr,ord base=../utf8-base/src/voku/helper/UTF8.php head=../portable-utf8/src/voku/helper/UTF8.php
```

## Results: other encodings in 7.2.0 and Stringy 8.3.0 (2026-12-23)

[`results/2026-12-23-7.2.0-encodings.md`](results/2026-12-23-7.2.0-encodings.md): what the right result for encodings
other than UTF-8 costs, and that UTF-8 does not pay for it.

## Results: 7.1.7, Stringy and the transliterator polyfill (2026-12-22)

[`results/2026-12-22-7.1.7-and-consumers.md`](results/2026-12-22-7.1.7-and-consumers.md): what the consumers leave to
portable-utf8, the fixes for it, and what both cost.

## Results: 6.1.2 vs. the 7.0.0 candidate (2026-12-16)

The full write-up is in [`results/2026-12-16-7.0.0-candidate.md`](results/2026-12-16-7.0.0-candidate.md).
The `--prefer-dist`/`--prefer-source` baselines with lockfiles and the smoke test are in
[`results/2026-12-17-install-baselines.md`](results/2026-12-17-install-baselines.md).
The final check of `master` dbac4f3 before the 7.0.0 tag is in
[`results/2026-12-17-7.0.0-final.md`](results/2026-12-17-7.0.0-final.md).
The installs of the released 7.0.0 (with portable-ascii 3.0.0), locked to the tags, are in
[`results/2026-12-17-7.0.0-release-install.md`](results/2026-12-17-7.0.0-release-install.md).
