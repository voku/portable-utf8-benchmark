#!/usr/bin/env bash
# Installs voku/stringy and voku/transliterator-polyfill with their dependencies, for ../regression/run.php.
#
# Usage: consumers/install.sh <target-dir> [<package>=<constraint-or-path> ...]
#   e.g. consumers/install.sh build/consumers/base
#        consumers/install.sh build/consumers/head portable-ascii=../portable-ascii portable-utf8=../portable-utf8
#
# Packages (all of voku): stringy, transliterator-polyfill, portable-utf8, portable-ascii. Without an argument, a
# package gets its newest release that fits the others. A path installs that checkout as a symlink, in a version that
# every constraint of the same major version accepts.
set -euo pipefail

TARGET="$1"
shift

declare -A VERSION
VERSION[stringy]='*'
VERSION[transliterator-polyfill]='*'
VERSION[portable-utf8]='*'
VERSION[portable-ascii]='*'

repositories=''
for argument in "$@"; do
    package="${argument%%=*}"
    value="${argument#*=}"
    if [ -z "${VERSION[$package]+x}" ] || [ "$package" = "$argument" ] || [ -z "$value" ]; then
        echo "Unknown package, or no value: $argument" >&2
        exit 2
    fi
    if [ -d "$value" ]; then
        path="$(cd "$value" && pwd)"
        # the newest version in the changelog gives the major version (and the minor version of 0.x)
        newest="$(grep -m 1 -oE '^#+ \[?v?[0-9]+\.[0-9]+\.[0-9]+' "$path/CHANGELOG.md" | grep -oE '[0-9]+\.[0-9]+\.[0-9]+')"
        case "$newest" in
            0.*) value="${newest%.*}.9999" ;;
            *) value="${newest%%.*}.9999.0" ;;
        esac
        url="$(php -r 'echo json_encode($argv[1], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);' -- "$path")"
        repositories+="$(printf '{"type":"path","url":%s,"options":{"symlink":true,"versions":{"voku/%s":"%s"}}},' "$url" "$package" "$value")"
    fi
    VERSION[$package]="$value"
done

if [[ "$repositories" != *'"voku/transliterator-polyfill"'* ]]; then
    # it is not on packagist.org
    repositories+='{"type":"vcs","url":"https://github.com/voku/transliterator-polyfill","no-api":true},'
fi

mkdir -p "$TARGET"
rm -rf "$TARGET/vendor" "$TARGET/composer.lock"
{
    printf '{"repositories":[%s],"require":{' "${repositories%,}"
    separator=''
    for package in stringy transliterator-polyfill portable-utf8 portable-ascii; do
        printf '%s"voku/%s":"%s"' "$separator" "$package" "${VERSION[$package]}"
        separator=','
    done
    printf '}}\n'
} > "$TARGET/composer.json"

(cd "$TARGET" && composer update --prefer-dist --no-dev --no-interaction --quiet --optimize-autoloader)
(cd "$TARGET" && composer show --no-dev 'voku/*' | sed -E 's/ +/ /g' | cut -d ' ' -f 1,2)
