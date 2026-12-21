#!/bin/sh
# Kumo theme for Music Assistant: compose entrypoint wrapper. Adds kumo.css to the end of the app's stylesheet each time the
# container starts, then starts the app as normal. https://github.com/alteredpark/Kumo
css=/kumo-theme/kumo.css
mark='Kumo theme for Music Assistant'
if [ -s "$css" ]; then
  for f in $(find /app/venv/lib/python3*/site-packages/music_assistant_frontend/assets -name '*.css' -exec grep -l 'sidebar-ring' {} +); do
    [ -w "$f" ] || { echo "kumo-theme: cannot write $f" >&2; continue; }
    [ -f "$f.kumo-orig" ] || cp -p "$f" "$f.kumo-orig"
    { cat "$f.kumo-orig"; echo; cat "$css"; } > "$f"
    rm -f "$f.br" "$f.gz"   # compressed copies would be served instead
    grep -q "$mark" "$f" && echo "kumo-theme: added to $f"
  done
fi
[ $# -gt 0 ] || set -- --data-dir /data --cache-dir /data/.cache
exec /usr/bin/tini -s -- /usr/local/bin/entrypoint.sh "$@"
