#!/usr/bin/env bash

set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN_DIR="$ROOT_DIR/wordpress/bibliaapi"
ASSETS_DIR="$ROOT_DIR/wordpress/wordpress-org-assets"
SLUG="bibliaapi"
SVN_URL="https://plugins.svn.wordpress.org/${SLUG}"
WORK_DIR="${WORK_DIR:-$ROOT_DIR/dist/wordpress-org-svn}"
EXECUTE_RELEASE="${EXECUTE_RELEASE:-false}"
RELEASE_VERSION="${RELEASE_VERSION:-}"

require_file() {
  local path="$1"
  if [[ ! -f "$path" ]]; then
    echo "Arquivo obrigatório ausente: $path" >&2
    exit 1
  fi
}

extract_version_php() {
  local version
  version="$(sed -nE "s/^ \* Version: ([0-9]+\.[0-9]+\.[0-9]+)$/\1/p" "$PLUGIN_DIR/bibliaapi.php" | head -n1)"
  echo "$version"
}

extract_version_readme() {
  local version
  version="$(sed -nE "s/^Stable tag: ([0-9]+\.[0-9]+\.[0-9]+)$/\1/p" "$PLUGIN_DIR/readme.txt" | head -n1)"
  echo "$version"
}

echo "Validando plugin WordPress.org..."
require_file "$PLUGIN_DIR/bibliaapi.php"
require_file "$PLUGIN_DIR/readme.txt"
require_file "$ASSETS_DIR/icon-128x128.png"
require_file "$ASSETS_DIR/icon-256x256.png"
require_file "$ASSETS_DIR/banner-772x250.png"
require_file "$ASSETS_DIR/banner-1544x500.png"
require_file "$ASSETS_DIR/screenshot-1.png"
require_file "$ASSETS_DIR/screenshot-2.png"
require_file "$ASSETS_DIR/screenshot-3.png"

VERSION_PHP="$(extract_version_php)"
VERSION_README="$(extract_version_readme)"
if [[ -z "$VERSION_PHP" || -z "$VERSION_README" ]]; then
  echo "Não foi possível detectar versão no plugin/readme." >&2
  exit 1
fi
if [[ "$VERSION_PHP" != "$VERSION_README" ]]; then
  echo "Version mismatch: bibliaapi.php=$VERSION_PHP readme.txt=$VERSION_README" >&2
  exit 1
fi

if [[ -n "$RELEASE_VERSION" && "$RELEASE_VERSION" != "$VERSION_PHP" ]]; then
  echo "RELEASE_VERSION ($RELEASE_VERSION) não bate com versão detectada ($VERSION_PHP)." >&2
  exit 1
fi

echo "Versão validada: $VERSION_PHP"

if [[ "$EXECUTE_RELEASE" != "true" ]]; then
  echo "Modo validação concluído (sem publicar no SVN)."
  echo "Para publicar de fato: EXECUTE_RELEASE=true WP_ORG_USERNAME=... WP_ORG_PASSWORD=... bash tools/wordpress-org-release.sh"
  exit 0
fi

: "${WP_ORG_USERNAME:?WP_ORG_USERNAME obrigatório para publicar}"
: "${WP_ORG_PASSWORD:?WP_ORG_PASSWORD obrigatório para publicar}"

rm -rf "$WORK_DIR"
mkdir -p "$WORK_DIR"
cd "$WORK_DIR"

echo "Checkout SVN: $SVN_URL"
svn checkout "$SVN_URL" repo --username "$WP_ORG_USERNAME" --password "$WP_ORG_PASSWORD" --non-interactive --trust-server-cert-failures=unknown-ca

cd repo
rm -rf trunk/*
cp -a "$PLUGIN_DIR/." trunk/
cp -a "$ASSETS_DIR/." assets/

svn add trunk/* assets/* --force >/dev/null 2>&1 || true
svn status | awk '/^\!/ {print $2}' | xargs -r svn delete

if ! svn ls "tags/$VERSION_PHP" >/dev/null 2>&1; then
  echo "Criando tag $VERSION_PHP"
  svn copy trunk "tags/$VERSION_PHP"
fi

svn commit -m "Release $VERSION_PHP" --username "$WP_ORG_USERNAME" --password "$WP_ORG_PASSWORD" --non-interactive --trust-server-cert-failures=unknown-ca
echo "Publicação WordPress.org concluída: $VERSION_PHP"

