#!/usr/bin/env bash
# Compares two versions of voku/portable-utf8 method by method, with all extensions, without mbstring and without
# mbstring/iconv/intl (the Symfony polyfills), in alternating rounds (the fastest round per case counts).
#
# Usage: versions/compare-versions.sh <old-constraint> <new-path-or-constraint> [rounds=3] [workdir=build/versions]
#   e.g. versions/compare-versions.sh 6.1.2 ../portable-utf8
#
# A path installs that checkout (as a copy, version 7.0.0); anything else is a Composer constraint. Both projects get
# the same versions of the other packages where the constraints allow it. Results: <workdir>/<config>.txt
set -euo pipefail

OLD="$1"
NEW="$2"
ROUNDS="${3:-3}"
WORK="${4:-build/versions}"
HERE="$(cd "$(dirname "$0")" && pwd)"
PHP="${PHP:-php}"
mkdir -p "$WORK"
WORK="$(cd "$WORK" && pwd)"

project() { # <dir> <constraint-or-path>
    mkdir -p "$1"
    if [ -d "$2" ]; then
        printf '{"repositories":[{"type":"path","url":"%s","options":{"symlink":false,"versions":{"voku/portable-utf8":"7.0.0"}}}],"require":{"voku/portable-utf8":"7.0.0"}}\n' "$(cd "$2" && pwd)" > "$1/composer.json"
    else
        printf '{"require":{"voku/portable-utf8":"%s"}}\n' "$2" > "$1/composer.json"
    fi
    (cd "$1" && composer update --prefer-dist --no-dev --no-interaction --quiet)
}

project "$WORK/old" "$OLD"
project "$WORK/new" "$NEW"

EXT_DIR="$($PHP -r 'echo ini_get("extension_dir");')"
ext() { # load a shared extension only if it is not compiled in
    for e in "$@"; do
        if [ -f "$EXT_DIR/$e.so" ]; then printf -- '-d extension=%s ' "$e"; fi
    done
}

declare -A CONFIG
CONFIG[full]="-n $(ext ctype fileinfo iconv intl mbstring)"
CONFIG[without-mbstring]="-n $(ext ctype fileinfo iconv intl)"
CONFIG[polyfills-only]="-n $(ext ctype fileinfo)"

for config in full without-mbstring polyfills-only; do
    for i in $(seq 1 "$ROUNDS"); do
        # shellcheck disable=SC2086
        $PHP ${CONFIG[$config]} -d memory_limit=1G "$HERE/run.php" "$WORK/old/vendor/autoload.php" "$WORK/$config.old.$i.json" > /dev/null
        # shellcheck disable=SC2086
        $PHP ${CONFIG[$config]} -d memory_limit=1G "$HERE/run.php" "$WORK/new/vendor/autoload.php" "$WORK/$config.new.$i.json" > /dev/null
    done
    $PHP "$HERE/merge.php" "$WORK/$config.old.json" "$WORK"/"$config".old.*.json
    $PHP "$HERE/merge.php" "$WORK/$config.new.json" "$WORK"/"$config".new.*.json
    $PHP "$HERE/compare.php" "$WORK/$config.old.json" "$WORK/$config.new.json" | tee "$WORK/$config.txt"
done
