#!/usr/bin/env bash
# Copy the generated frog site (site/dist) next to the landing page on frogs.shadowkite.io.
# No --delete: the landing page's own files in /var/www/frogs must stay.
# Usage: php site/generate.php && site/deploy.sh
set -euo pipefail

HOST=root@188.166.116.164
PORT=60000
DIR=/var/www/frogs
DIST="$(dirname "$0")/dist"

if [[ ! -f "$DIST/sitemap.xml" ]]; then
    echo "No complete site in $DIST: run php site/generate.php first." >&2
    exit 1
fi

rsync -az -e "ssh -p $PORT" "$DIST/" "$HOST:$DIR/"
ssh -p "$PORT" "$HOST" "chown -R \$(stat -c %U:%G $DIR) $DIR"
echo "Deployed $(find "$DIST" -name index.html | wc -l) pages to https://frogs.shadowkite.io"
