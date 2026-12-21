#!/bin/sh
# Kumo theme for Paperless-ngx: compose entrypoint wrapper. Appends kumo.css to every frontend styles.css
# (from a pristine copy, so restarts and CSS edits never stack), drops the pre-compressed copies so the plain file is
# served, then hands over to the image's own /init. A failure here never stops Paperless from starting.
css=/kumo-theme/kumo.css
if [ -r "$css" ]; then
  for f in /usr/src/paperless/static/frontend/*/styles.css; do
    [ -f "$f.orig" ] || cp -p "$f" "$f.orig"
    cat "$f.orig" "$css" > "$f" && rm -f "$f.br" "$f.gz"
  done || true
fi
exec /init "$@"
