# Regression benchmark: two states of portable-utf8 on real texts

What does a change in [voku/portable-utf8](https://github.com/voku/portable-utf8) cost, or save, in real use? This compares two checkouts, usually the base and the head of a pull request, on real texts in 12 languages. For all public methods of two versions, see [`../versions`](../versions).

| Group | What it measures |
| --- | --- |
| `request` | What a web request does with one text: clean, validate, search, shorten, escape, slug. **Look here first.** |
| `function` | 18 everyday functions, each on a passage of every text. |
| `title` | 33 functions on short strings, as in titles, names and form fields: 20 different ones of every text. Most of them are the functions that [voku/Stringy](https://github.com/voku/Stringy) calls. |
| `encoding` | 29 of them on the same kind of strings in ISO-8859-1, on the English and the German text. |
| `chr/ord` | The functions that call `UTF8::chr()` or `UTF8::ord()`, on realistic input (characters of real texts, a select box with the flags of all countries, alphabets). |
| `extreme` | Random characters, random bytes, 4096 CJK characters: the limits of a change. No real application looks like this, so do not decide by these numbers alone. |

## Where it runs

- **In every pull request of voku/portable-utf8 that changes the source**, on the oldest and the newest PHP version, through [`action.yml`](action.yml) in this folder. The result is in the job summary. It informs and never fails a pull request because of a number.
- **Here, by hand**, on nine PHP configurations: Actions → "Regression benchmark" → Run workflow, with two refs of voku/portable-utf8 (branch, tag, commit or `refs/pull/N/head`). Keep results that led to a decision in [`../results`](../results).
- **Locally**, with two checkouts after `composer install`:

```bash
php regression/run.php ../utf8-base ../portable-utf8 --callgrind
php regression/run.php ../utf8-base ../portable-utf8 --filter='^request' --repeat=9
```

What a change costs in the packages that use portable-utf8 is in [`../consumers`](../consumers): the same script with other cases (`--cases`).

In production, OPcache holds the compiled files. To measure the first pass like that, give the processes a file cache (an existing directory); without it, every process compiles them again. `file_update_protection=0` is for files that were installed less than 2 seconds ago, which OPcache would not cache:

```bash
mkdir -p build/opcache
php regression/run.php ../utf8-base ../portable-utf8 --callgrind \
    --php-args="-d opcache.enable_cli=1 -d opcache.file_cache=$PWD/build/opcache -d opcache.file_cache_only=1 -d opcache.file_update_protection=0"
```

`--callgrind` needs valgrind. With the JIT (`--php-args="-d opcache.enable_cli=1 -d opcache.jit=tracing -d opcache.jit_buffer_size=64M"`) use time only.

## How to read the numbers

- **Instructions** decide. They do not depend on the load of the machine: a checkout against itself differed by at most 1,400 instructions per case (PHP 8.3). A case counts as changed from 2 % and 3,000 instructions. They do not show CPU cache and memory effects; time does.
- **Time** on a shared CI machine varies by 30 % and more, above all for the first pass, which is a single measurement per process.
- **First pass**: a fresh process, as a request in PHP-FPM, where static caches start empty. It includes loading the data files the case needs.
- **Later pass**: the same input again. This is a long-running worker at its best, and flatters every cache: real workers see new text.
- **Retained KB**: memory that is still in use after the case, i.e. caches and loaded data.
- **Different results**: where the two sides give different results, their cost is the price of other work, so the report lists these cases with the first difference (not for `chr/ord` and `extreme`).

## Files

| File | What it does |
| --- | --- |
| `cases.php` | The cases |
| `texts.php` | Reads the texts, and makes short strings and characters of them |
| `texts/` | The texts, with source and statistics |
| `bench.php` | One process: one case with one checkout |
| `run.php` | Compares two checkouts, prints Markdown. `--cases=FILE` runs the cases of another file |
| `action.yml` | The same as a GitHub Action, for this repository and for voku/portable-utf8 |
