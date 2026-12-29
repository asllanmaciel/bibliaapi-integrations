#!/usr/bin/env bash
# Gera o zip a partir do commit atual; o git archive usa barras normais, que o WordPress exige.
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
version="$(sed -nE 's/^ \* Version: ([0-9.]+)\r?$/\1/p' wordpress/bibliaapi/bibliaapi.php)"
stable="$(sed -nE 's/^Stable tag: ([0-9.]+)\r?$/\1/p' wordpress/bibliaapi/readme.txt)"
[[ -n "$version" && "$version" == "$stable" ]] || { echo "Versões diferentes: plugin=$version readme=$stable" >&2; exit 1; }
[[ -z "$(git status --porcelain -- wordpress/bibliaapi)" ]] || { echo "Há mudanças sem commit no plugin" >&2; exit 1; }
mkdir -p dist
zip="dist/bibliaapi-wordpress-$version.zip"
git -c core.autocrlf=false archive --format=zip --prefix=bibliaapi/ -o "$zip" HEAD:wordpress/bibliaapi
sha256sum "$zip"
