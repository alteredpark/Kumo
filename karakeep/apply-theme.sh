#!/bin/sh
# Kumo theme for Karakeep: compose entrypoint wrapper. Adds kumo.css, and list-icons.css if you made one, to the end of
# the app's stylesheet, and kumo.js to the end of its script runtime, each time the container starts, then starts the app as normal. https://github.com/alteredpark/Kumo
css=/kumo-theme/kumo.css icons=/kumo-theme/list-icons.css js=/kumo-theme/kumo.js
mark='Kumo theme for Karakeep'
if [ -s "$css" ]; then
  for f in $(find /app/apps/web/.next/static -name '*.css' -exec grep -l -e '--panel:' {} +); do
    [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
    [ -f "$f.kumo-orig" ] || cp -p "$f" "$f.kumo-orig"
    { cat "$f.kumo-orig"; echo; cat "$css"; [ -s "$icons" ] && { echo; cat "$icons"; }; } > "$f"
    rm -f "$f.br" "$f.gz"   # compressed copies would be served instead
    grep -q "$mark" "$f" && echo "kumo-theme: added to $f"
  done
fi
if [ -s "$js" ]; then
  for f in /app/apps/web/.next/static/chunks/turbopack-*.js; do
    [ -f "$f" ] || continue
    [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
    [ -f "$f.kumo-orig" ] || cp -p "$f" "$f.kumo-orig"
    { cat "$f.kumo-orig"; echo; cat "$js"; } > "$f"
    rm -f "$f.br" "$f.gz"
    grep -q "$mark" "$f" && echo "kumo-theme: added kumo.js to $f"
  done
fi
exec /init "$@"
