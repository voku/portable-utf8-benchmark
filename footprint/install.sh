#!/usr/bin/env bash
# Installs a committed consumer project of footprint/projects/ from its lockfile, without dev dependencies.
#
# Usage: footprint/install.sh <project> <dist|source> <target-dir>
#
# <project> is a directory name under footprint/projects/ (e.g. 6.1.2). <target-dir> must not exist yet; it gets the
# project's composer.json and composer.lock and the vendor directory of "composer install --prefer-<dist|source>".
set -euo pipefail

if [ $# -ne 3 ] || { [ "$2" != dist ] && [ "$2" != source ]; }; then
    echo "Usage: $0 <project> <dist|source> <target-dir>" >&2
    exit 1
fi

project_dir="$(cd "$(dirname "$0")" && pwd)/projects/$1"
if [ ! -f "$project_dir/composer.lock" ]; then
    echo "No $project_dir/composer.lock" >&2
    exit 1
fi
if [ -e "$3" ]; then
    echo "$3 exists already" >&2
    exit 1
fi

mkdir -p "$3"
cp "$project_dir/composer.json" "$project_dir/composer.lock" "$3/"
cd "$3"
composer install --no-dev --prefer-"$2" --no-interaction --no-progress --no-plugins --no-scripts
